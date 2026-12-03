<?php

namespace App\Services;

use App\Models\Almacen;
use App\Models\Asignacion;
use App\Models\CompraInventario;
use App\Models\Equipo;
use App\Models\EquipoAuditoria;
use App\Models\Lote;
use App\Models\LoteModeloRecibido;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LoteAjusteService
{
    public const MARCADOR_NOTA = '[AJUSTE LOTE ';

    /**
     * Estrictamente solo el Gerente de Preparación puede ajustar cantidades de un lote.
     */
    public static function puedeAjustar(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $rolSlug = strtolower((string) optional($user->role)->slug);
        $deptoClave = strtoupper((string) optional($user->departamento)->clave);

        return in_array($rolSlug, ['gerente', 'gerente_area'], true)
            && $deptoClave === 'PREPARACION';
    }

    /**
     * Extrae únicamente las líneas de notas generadas por ajustes de lote.
     *
     * @return array<int, string>
     */
    public static function extraerNotasAjuste(?string $notas): array
    {
        if (! $notas) {
            return [];
        }

        $lineas = preg_split('/\r\n|\r|\n/', $notas) ?: [];
        $ajustes = [];

        foreach ($lineas as $linea) {
            $limpia = trim($linea);
            if ($limpia !== '' && str_starts_with($limpia, self::MARCADOR_NOTA)) {
                $ajustes[] = $limpia;
            }
        }

        return $ajustes;
    }

    public static function tieneAjustes(?string $notas): bool
    {
        return ! empty(self::extraerNotasAjuste($notas));
    }

    /**
     * Construye el resumen por modelo para mostrar en el modal de ajuste.
     *
     * @return array<int, array<string, mixed>>
     */
    public function obtenerResumenParaAjuste(Lote $lote): array
    {
        $lote->loadMissing(['modelosRecibidos.catalogoEquipo', 'compraInventario.items']);

        $resumen = [];

        foreach ($lote->modelosRecibidos as $lm) {
            $metricas = $this->calcularMetricasModelo($lm);

            $resumen[] = [
                'id' => $lm->id,
                'catalogo_equipo_id' => $lm->catalogo_equipo_id,
                'marca' => $lm->marca ?: ($lm->catalogoEquipo?->marca ?: 'Genérica'),
                'modelo' => $lm->modelo ?: ($lm->catalogoEquipo?->modelo ?: 'Genérico'),
                'cantidad_actual' => (int) $lm->cantidad_recibida,
                'valor_unitario' => (float) ($lm->valor_unitario ?? 0),
                'subtotal_actual' => round((int) $lm->cantidad_recibida * (float) ($lm->valor_unitario ?? 0), 2),
                'equipos_registrados' => $metricas['equipos_registrados'],
                'equipos_protegidos' => $metricas['equipos_protegidos'],
                'slots_reservados' => $metricas['slots_reservados'],
                'removibles_sin_serie' => $metricas['removibles_sin_serie'],
                'removibles_con_serie' => $metricas['removibles_con_serie'],
                'cupo_sin_registrar_libre' => $metricas['cupo_sin_registrar_libre'],
                'cantidad_minima' => $metricas['cantidad_minima'],
            ];
        }

        return $resumen;
    }

    /**
     * Aplica el ajuste de cantidades sobre los modelos existentes del lote,
     * sincroniza registros físicos SIN_ASIGNAR y registra una nota en la OC
     * SIN alterar los montos ni partidas de la Orden de Compra.
     *
     * @param  array<int|string, int|string>  $nuevasCantidades  [lote_modelo_id => nueva_cantidad]
     * @return array<string, mixed>
     */
    public function aplicarAjuste(Lote $lote, array $nuevasCantidades, string $motivo, User $usuario): array
    {
        if (! self::puedeAjustar($usuario)) {
            throw new AuthorizationException('Solo el Gerente de Preparación puede ajustar cantidades de un lote.');
        }

        $motivoLimpio = trim(preg_replace('/\s+/', ' ', $motivo) ?? '');
        if (mb_strlen($motivoLimpio) < 5) {
            throw new RuntimeException('Debes escribir un motivo descriptivo (mínimo 5 caracteres).');
        }

        if (in_array($lote->estatus, ['PENDIENTE_ENTREGA', 'VENTAS_DIRECTO'], true)) {
            throw new RuntimeException('Este lote no está disponible para ajuste de cantidades en Preparación.');
        }

        return DB::transaction(function () use ($lote, $nuevasCantidades, $motivoLimpio, $usuario) {
            $loteLock = Lote::with(['modelosRecibidos.catalogoEquipo', 'compraInventario.items'])
                ->lockForUpdate()
                ->findOrFail($lote->id);

            if ($loteLock->modelosRecibidos->isEmpty()) {
                throw new RuntimeException('El lote no tiene modelos de equipos registrados para ajustar.');
            }

            $compra = $loteLock->compra_inventario_id
                ? CompraInventario::lockForUpdate()->find($loteLock->compra_inventario_id)
                : null;

            $moneda = $compra?->moneda ?: 'MXN';
            $movimientoService = app(EquipoMovimientoService::class);

            $totalAnterior = 0.0;
            $totalNuevo = 0.0;
            $unidadesAntes = 0;
            $unidadesDespues = 0;
            $cambios = [];

            foreach ($loteLock->modelosRecibidos as $lm) {
                $lmLock = LoteModeloRecibido::lockForUpdate()->findOrFail($lm->id);

                $cantidadAnterior = (int) $lmLock->cantidad_recibida;
                $valorUnitario = (float) ($lmLock->valor_unitario ?? 0);

                $rawNueva = $nuevasCantidades[$lmLock->id] ?? $nuevasCantidades[(string) $lmLock->id] ?? $cantidadAnterior;
                if (! is_numeric($rawNueva) || (int) $rawNueva < 0) {
                    throw new RuntimeException("Cantidad inválida para {$lmLock->marca} {$lmLock->modelo}.");
                }
                $nuevaCantidad = (int) $rawNueva;

                $totalAnterior += $cantidadAnterior * $valorUnitario;
                $totalNuevo += $nuevaCantidad * $valorUnitario;
                $unidadesAntes += $cantidadAnterior;
                $unidadesDespues += $nuevaCantidad;

                if ($nuevaCantidad === $cantidadAnterior) {
                    continue;
                }

                $metricas = $this->calcularMetricasModelo($lmLock);
                $minimoPermitido = $metricas['cantidad_minima'];

                if ($nuevaCantidad < $minimoPermitido) {
                    throw new RuntimeException(
                        "No puedes reducir {$lmLock->marca} {$lmLock->modelo} a {$nuevaCantidad} unidad(es): ya hay {$minimoPermitido} unidad(es) asignadas, en proceso o reservadas."
                    );
                }

                // 1) Actualizar cantidad del modelo en el lote (valor_unitario permanece intacto)
                $lmLock->cantidad_recibida = $nuevaCantidad;
                $lmLock->save();

                $delta = $nuevaCantidad - $cantidadAnterior;

                // 2) Sincronizar registros físicos en la tabla equipos
                if ($delta > 0) {
                    $contexto = $this->resolverContextoAltaEquipo($loteLock, $lmLock, $compra, $usuario);
                    $almacenDestino = $contexto['almacen'];

                    for ($i = 0; $i < $delta; $i++) {
                        $equipo = Equipo::create([
                            'numero_serie' => null,
                            'lote_modelo_id' => $lmLock->id,
                            'catalogo_equipo_id' => $lmLock->catalogo_equipo_id,
                            'clasificacion_puntos_id' => $contexto['clasificacion_puntos_id'],
                            'proveedor_id' => $loteLock->proveedor_id,
                            'marca' => $lmLock->marca ?: ($lmLock->catalogoEquipo?->marca ?: 'GENÉRICA'),
                            'modelo' => $lmLock->modelo ?: ($lmLock->catalogoEquipo?->modelo ?: 'GENÉRICO'),
                            'tipo_equipo' => $contexto['tipo_equipo'],
                            'sucursal_id' => $contexto['sucursal_id'],
                            'estatus_ciclo' => Equipo::CICLO_PREPARACION,
                            'estatus_area' => Equipo::AREA_SIN_ASIGNAR,
                            'almacen_id' => $contexto['almacen_id'],
                            'registrado_por_user_id' => $usuario->id,
                        ]);

                        if ($almacenDestino) {
                            $movimientoService->abrirEstanciaInicial(
                                $equipo,
                                $almacenDestino,
                                'AJUSTE',
                                "Alta por ajuste de lote {$loteLock->nombre_lote}: {$motivoLimpio}"
                            );
                        }
                    }
                } else {
                    // Reducción: solo eliminar excedente físico que siga SIN_ASIGNAR y libre
                    $excedenteFisico = max(0, $metricas['equipos_registrados'] - $nuevaCantidad);

                    if ($excedenteFisico > 0) {
                        $removibles = $this->queryEquiposRemovibles($lmLock->id)
                            ->orderByRaw("CASE WHEN numero_serie IS NULL OR TRIM(numero_serie) = '' THEN 0 ELSE 1 END ASC")
                            ->orderByDesc('id')
                            ->limit($excedenteFisico)
                            ->lockForUpdate()
                            ->get();

                        if ($removibles->count() < $excedenteFisico) {
                            throw new RuntimeException(
                                "No hay suficientes unidades libres (SIN_ASIGNAR) de {$lmLock->marca} {$lmLock->modelo} para reducir {$excedenteFisico} unidad(es)."
                            );
                        }

                        foreach ($removibles as $equipoLibre) {
                            EquipoAuditoria::where('equipo_id', $equipoLibre->id)->delete();
                            $equipoLibre->forceDelete();
                        }
                    }
                }

                $cambios[] = [
                    'lote_modelo_id' => $lmLock->id,
                    'nombre' => trim("{$lmLock->marca} {$lmLock->modelo}"),
                    'antes' => $cantidadAnterior,
                    'despues' => $nuevaCantidad,
                    'delta' => $delta,
                    'valor_unitario' => $valorUnitario,
                    'delta_monetario' => round($delta * $valorUnitario, 2),
                ];
            }

            if (empty($cambios)) {
                throw new RuntimeException('No se realizaron cambios en las cantidades del lote.');
            }

            $totalAnterior = round($totalAnterior, 2);
            $totalNuevo = round($totalNuevo, 2);
            $diferenciaMonetaria = round($totalNuevo - $totalAnterior, 2);

            $detalleCambios = collect($cambios)->map(function (array $c) use ($moneda) {
                $signo = $c['delta_monetario'] >= 0 ? '+' : '-';
                $monto = number_format(abs($c['delta_monetario']), 2);

                return "{$c['nombre']}: {$c['antes']} → {$c['despues']} uds ({$signo}\${$monto} {$moneda})";
            })->implode('; ');

            $signoNeto = $diferenciaMonetaria >= 0 ? '+' : '-';
            $montoNeto = number_format(abs($diferenciaMonetaria), 2);
            $fechaStr = now()->format('d/m/Y H:i');
            $autor = $usuario->name ?: $usuario->email;

            $notaAjuste = self::MARCADOR_NOTA."{$fechaStr} · {$autor}]: {$detalleCambios} | "
                .'Valor lote: $'.number_format($totalAnterior, 2).' → $'.number_format($totalNuevo, 2)." {$moneda} "
                ."({$signoNeto}\${$montoNeto} {$moneda}). Motivo: {$motivoLimpio}";

            // 3) Dejar nota de auditoría en la Orden de Compra SIN modificar sus montos ni partidas
            if ($compra) {
                $notasExistentes = trim((string) ($compra->notas ?? ''));
                $compra->notas = $notasExistentes !== ''
                    ? $notasExistentes."\n".$notaAjuste
                    : $notaAjuste;
                $compra->save();
            }

            logger()->info('Ajuste de cantidades de lote aplicado', [
                'lote_id' => $loteLock->id,
                'compra_inventario_id' => $compra?->id,
                'usuario_id' => $usuario->id,
                'unidades_antes' => $unidadesAntes,
                'unidades_despues' => $unidadesDespues,
                'total_anterior' => $totalAnterior,
                'total_nuevo' => $totalNuevo,
                'diferencia_monetaria' => $diferenciaMonetaria,
                'motivo' => $motivoLimpio,
            ]);

            return [
                'cambios' => $cambios,
                'unidades_antes' => $unidadesAntes,
                'unidades_despues' => $unidadesDespues,
                'total_anterior' => $totalAnterior,
                'total_nuevo' => $totalNuevo,
                'diferencia_monetaria' => $diferenciaMonetaria,
                'moneda' => $moneda,
                'nota' => $notaAjuste,
                'tiene_oc' => (bool) $compra,
            ];
        });
    }

    /**
     * Calcula cuántas unidades están protegidas vs libres para un modelo de lote.
     *
     * @return array<string, int>
     */
    private function calcularMetricasModelo(LoteModeloRecibido $lm): array
    {
        $equiposRegistrados = Equipo::where('lote_modelo_id', $lm->id)
            ->whereNull('deleted_at')
            ->count();

        $removiblesBase = $this->queryEquiposRemovibles($lm->id);

        $removiblesSinSerie = (clone $removiblesBase)
            ->where(function ($q) {
                $q->whereNull('numero_serie')
                    ->orWhereRaw("TRIM(numero_serie) = ''");
            })
            ->count();

        $removiblesConSerie = (clone $removiblesBase)
            ->whereNotNull('numero_serie')
            ->whereRaw("TRIM(numero_serie) <> ''")
            ->count();

        $totalRemovibles = $removiblesSinSerie + $removiblesConSerie;
        $equiposProtegidos = max(0, $equiposRegistrados - $totalRemovibles);

        $slotsReservados = (int) Asignacion::where('lote_modelo_id', $lm->id)
            ->whereIn('estatus', [Asignacion::PENDIENTE, Asignacion::EN_PROCESO])
            ->whereNull('deleted_at')
            ->get()
            ->sum(fn (Asignacion $a) => max((int) $a->cantidad - $a->equipos()->count(), 0));

        $cupoSinRegistrarLibre = max((int) $lm->cantidad_recibida - $equiposRegistrados - $slotsReservados, 0);
        $cantidadMinima = $equiposProtegidos + $slotsReservados;

        return [
            'equipos_registrados' => $equiposRegistrados,
            'equipos_protegidos' => $equiposProtegidos,
            'slots_reservados' => $slotsReservados,
            'removibles_sin_serie' => $removiblesSinSerie,
            'removibles_con_serie' => $removiblesConSerie,
            'cupo_sin_registrar_libre' => $cupoSinRegistrarLibre,
            'cantidad_minima' => $cantidadMinima,
        ];
    }

    /**
     * Equipos físicos del modelo que siguen completamente libres (SIN_ASIGNAR y sin vínculos).
     */
    private function queryEquiposRemovibles(int $loteModeloId): Builder
    {
        return Equipo::query()
            ->where('lote_modelo_id', $loteModeloId)
            ->whereNull('deleted_at')
            ->where('estatus_area', Equipo::AREA_SIN_ASIGNAR)
            ->where('estatus_ciclo', Equipo::CICLO_PREPARACION)
            ->whereDoesntHave('asignacionEquipos')
            ->whereDoesntHave('solicitudesPiezas')
            ->whereDoesntHave('validacionesCalidad')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('despacho_ventas_equipos')
                    ->whereColumn('despacho_ventas_equipos.equipo_id', 'equipos.id');
            })
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('garantias_clientes')
                    ->whereColumn('garantias_clientes.equipo_id', 'equipos.id');
            })
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('garantias_externas')
                    ->whereColumn('garantias_externas.equipo_id', 'equipos.id');
            });
    }

    /**
     * Resuelve almacén, sucursal y clasificación coherentes para los equipos agregados.
     *
     * @return array<string, mixed>
     */
    private function resolverContextoAltaEquipo(
        Lote $lote,
        LoteModeloRecibido $lm,
        ?CompraInventario $compra,
        User $usuario
    ): array {
        $equipoReferencia = Equipo::where('lote_modelo_id', $lm->id)
            ->whereNull('deleted_at')
            ->first();

        $itemOC = $compra?->items
            ?->first(fn ($i) => (int) $i->catalogo_equipo_id === (int) $lm->catalogo_equipo_id);

        $almacenId = $equipoReferencia?->almacen_id
            ?? $itemOC?->almacen_id
            ?? Almacen::PREPARACION;

        $almacen = $almacenId ? Almacen::find($almacenId) : null;

        $sucursalId = $equipoReferencia?->sucursal_id
            ?? $almacen?->sucursal_id
            ?? $lote->sucursal_id
            ?? $usuario->sucursal_id
            ?? 1;

        $tipoEquipo = $equipoReferencia?->tipo_equipo
            ?: ($lm->catalogoEquipo?->tipo_equipo ?: 'Laptop');

        $clasificacionPuntosId = $lm->clasificacion_puntos_id
            ?? $equipoReferencia?->clasificacion_puntos_id
            ?? $lm->catalogoEquipo?->clasificacion_puntos_id;

        return [
            'almacen_id' => $almacen?->id ?? $almacenId,
            'almacen' => $almacen,
            'sucursal_id' => $sucursalId,
            'tipo_equipo' => $tipoEquipo,
            'clasificacion_puntos_id' => $clasificacionPuntosId,
        ];
    }
}
