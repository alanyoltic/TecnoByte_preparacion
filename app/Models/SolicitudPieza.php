<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class SolicitudPieza extends Model
{
    protected $table = 'solicitudes_piezas';

    protected $fillable = [
        'asignacion_equipo_id',
        'equipo_id',
        'solicitado_por_id',
        'catalogo_pieza_id',
        'descripcion_libre',
        'categoria_solicitada',
        'detalle_solicitado',
        'cantidad',
        'requiere_cable_bateria',
        'estatus',
        'inventario_pieza_id',
        'compra_inventario_item_id',
        'respondida_por_id',
        'respondida_en',
        'notas_respuesta',
        'puntos_override',
        'reasignado_a_id',
        'reasignada_en',
        'iniciada_instalacion_en',
        'instalada',
        'funciono',
        'confirmada_en',
        'notas_confirmacion',
    ];

    protected $casts = [
        'respondida_en' => 'datetime',
        'reasignada_en' => 'datetime',
        'iniciada_instalacion_en' => 'datetime',
        'confirmada_en' => 'datetime',
        'instalada' => 'boolean',
        'funciono' => 'boolean',
        'cantidad' => 'integer',
        'requiere_cable_bateria' => 'boolean',
    ];

    const PENDIENTE = 'PENDIENTE';

    const APARTADA = 'APARTADA';

    const SURTIDA_INVENTARIO = 'SURTIDA_INVENTARIO';

    const PENDIENTE_COMPRA = 'PENDIENTE_COMPRA';

    const COMPRADA = 'COMPRADA';

    const CANCELADA = 'CANCELADA';

    const CONFIRMADA = 'CONFIRMADA';

    const REQUIERE_REASIGNACION = 'REQUIERE_REASIGNACION';

    const ESTATUS_ACTIVOS = [
        self::PENDIENTE,
        self::APARTADA,
        self::PENDIENTE_COMPRA,
        self::COMPRADA,
        self::SURTIDA_INVENTARIO,
        self::REQUIERE_REASIGNACION,
    ];

    /**
     * Relaciones existentes
     */
    public function asignacionEquipo(): BelongsTo
    {
        return $this->belongsTo(AsignacionEquipo::class, 'asignacion_equipo_id');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function solicitadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por_id')->withoutGlobalScopes();
    }

    public function catalogoPieza(): BelongsTo
    {
        return $this->belongsTo(CatalogoPieza::class, 'catalogo_pieza_id')->withTrashed();
    }

    public function inventarioPieza(): BelongsTo
    {
        return $this->belongsTo(InventarioPieza::class, 'inventario_pieza_id');
    }

    public function compraItem(): BelongsTo
    {
        return $this->belongsTo(CompraInventarioItem::class, 'compra_inventario_item_id');
    }

    public function respondidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'respondida_por_id')->withoutGlobalScopes();
    }

    public function reasignadoA(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reasignado_a_id')->withoutGlobalScopes();
    }

    public function intentos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SolicitudPiezaIntento::class, 'solicitud_pieza_id')->orderBy('numero_intento');
    }

    public function intentoActual(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SolicitudPiezaIntento::class, 'solicitud_pieza_id')->latestOfMany('numero_intento');
    }

    /** Minutos que tardó la instalación (inicio → confirmación). */
    public function minutosInstalacion(): int
    {
        if (! $this->iniciada_instalacion_en) {
            return 0;
        }
        $fin = $this->confirmada_en ?? now();

        return (int) $this->iniciada_instalacion_en->diffInMinutes($fin);
    }

    public function fueIniciada(): bool
    {
        return $this->iniciada_instalacion_en !== null;
    }

    /**
     * Scopes existentes
     */
    public function scopePendientes($query)
    {
        return $query->where('estatus', self::PENDIENTE);
    }

    public function scopePendientesCompra($query)
    {
        return $query->where('estatus', self::PENDIENTE_COMPRA);
    }

    /**
     * Nuevos Scopes
     */
    public function scopeSurtidas($query)
    {
        return $query->where('estatus', self::SURTIDA_INVENTARIO);
    }

    public function scopeConfirmadas($query)
    {
        return $query->where('estatus', self::CONFIRMADA);
    }

    public function scopePendientesConfirmacion($query)
    {
        return $query->where('estatus', self::SURTIDA_INVENTARIO)
            ->where('instalada', false);
    }

    public function scopeDelTecnico($query, $tecnicoId)
    {
        return $query->where('solicitado_por_id', $tecnicoId);
    }

    public function scopeActivas($query)
    {
        return $query->whereIn('estatus', self::ESTATUS_ACTIVOS);
    }

    /**
     * Métodos existentes
     */
    public function estaResuelta(): bool
    {
        return in_array($this->estatus, [
            self::SURTIDA_INVENTARIO,
            self::COMPRADA,
            self::CANCELADA,
            self::CONFIRMADA,
        ]);
    }

    public function getNombrePiezaAttribute(): string
    {
        return $this->catalogoPieza?->nombre ?? $this->descripcion_libre ?? 'Sin descripción';
    }

    public static function formatearDescripcionSolicitada(?string $categoria, ?string $detalle): ?string
    {
        $categoria = trim((string) $categoria);
        $detalle = trim((string) $detalle);

        if ($categoria === '' && $detalle === '') {
            return null;
        }

        if ($categoria === '') {
            return $detalle;
        }

        if ($detalle === '') {
            return $categoria;
        }

        return $categoria.' — '.$detalle;
    }

    public static function parsearDescripcionLibre(?string $descripcion): array
    {
        $descripcion = trim((string) $descripcion);

        if ($descripcion === '') {
            return ['categoria' => null, 'detalle' => null];
        }

        if (preg_match('/^\[(.+?)\]\s*(.*)$/u', $descripcion, $matches) === 1) {
            return [
                'categoria' => trim((string) ($matches[1] ?? '')) ?: null,
                'detalle' => trim((string) ($matches[2] ?? '')) ?: null,
            ];
        }

        $partes = preg_split('/\s+[—–-]\s+/u', $descripcion, 2);

        if (is_array($partes) && count($partes) === 2) {
            return [
                'categoria' => trim((string) ($partes[0] ?? '')) ?: null,
                'detalle' => trim((string) ($partes[1] ?? '')) ?: null,
            ];
        }

        return [
            'categoria' => trim($descripcion) ?: null,
            'detalle' => null,
        ];
    }

    public function getCategoriaSolicitadaTextoAttribute(): ?string
    {
        $categoria = trim((string) ($this->attributes['categoria_solicitada'] ?? ''));

        if ($categoria !== '') {
            return $categoria;
        }

        return static::parsearDescripcionLibre($this->attributes['descripcion_libre'] ?? null)['categoria'];
    }

    public function getDetalleSolicitadoTextoAttribute(): ?string
    {
        $detalle = trim((string) ($this->attributes['detalle_solicitado'] ?? ''));

        if ($detalle !== '') {
            return $detalle;
        }

        return static::parsearDescripcionLibre($this->attributes['descripcion_libre'] ?? null)['detalle'];
    }

    public function getDescripcionSolicitadaAttribute(): ?string
    {
        $descripcion = static::formatearDescripcionSolicitada(
            $this->categoria_solicitada_texto,
            $this->detalle_solicitado_texto
        );

        if ($descripcion !== null) {
            return $descripcion;
        }

        $legacy = trim((string) ($this->attributes['descripcion_libre'] ?? ''));

        return $legacy !== '' ? $legacy : null;
    }

    public function getTituloSolicitudAttribute(): string
    {
        return $this->catalogoPieza?->nombre
            ?? $this->descripcion_solicitada
            ?? $this->descripcion_libre
            ?? 'Sin descripción';
    }

    public static function labelsEstatus(): array
    {
        return [
            self::PENDIENTE => 'Pendiente',
            self::APARTADA => 'Apartada (en espera)',
            self::SURTIDA_INVENTARIO => 'Surtida del Inventario',
            self::PENDIENTE_COMPRA => 'Pendiente de Compra',
            self::COMPRADA => 'Comprada (en almacén)',
            self::CANCELADA => 'Cancelada',
            self::CONFIRMADA => 'Instalada y Confirmada',
            self::REQUIERE_REASIGNACION => 'Reasignación pendiente',
        ];
    }

    /**
     * Describe el punto exacto del ciclo de abastecimiento/compra sin ambigüedad.
     */
    public function etapaCompraInfo(): array
    {
        if ($this->estatus === self::APARTADA) {
            return [
                'clave' => 'APARTADA',
                'label' => 'Apartada en almacén',
                'folio' => null,
            ];
        }

        if ($this->estatus === self::COMPRADA) {
            return [
                'clave' => 'COMPRADA_EN_ALMACEN',
                'label' => $this->inventario_pieza_id
                    ? 'Recibida y apartada (sin asignar)'
                    : 'Comprada (sin inventario asignado)',
                'folio' => $this->compraItem?->compra?->folio
                    ?? ($this->compraItem?->compra_inventario_id ? 'OC-'.$this->compraItem->compra_inventario_id : null),
            ];
        }

        if ($this->estatus === self::PENDIENTE_COMPRA) {
            $compra = $this->compraItem?->compra;
            if (! $compra) {
                return [
                    'clave' => 'POR_GENERAR_OC',
                    'label' => 'Por generar Orden de Compra',
                    'folio' => null,
                ];
            }

            $folio = $compra->folio ?: ('OC-'.$compra->id);

            return match ($compra->estatus) {
                'PENDIENTE_GERENTE', 'PENDIENTE_CEO' => [
                    'clave' => 'EN_AUTORIZACION',
                    'label' => "En autorización ({$folio})",
                    'folio' => $folio,
                ],
                'APROBADA' => [
                    'clave' => 'EN_CAMINO',
                    'label' => "Comprada — En camino ({$folio})",
                    'folio' => $folio,
                ],
                'RECIBIDA' => [
                    'clave' => 'OC_RECIBIDA',
                    'label' => "OC recibida ({$folio})",
                    'folio' => $folio,
                ],
                default => [
                    'clave' => 'OC_CERRADA',
                    'label' => "OC {$compra->estatus} ({$folio})",
                    'folio' => $folio,
                ],
            };
        }

        return [
            'clave' => $this->estatus,
            'label' => self::labelsEstatus()[$this->estatus] ?? $this->estatus,
            'folio' => null,
        ];
    }

    /**
     * Indica si la solicitud ya tiene una entrada de inventario apartada y lista para asignarse en paquete.
     */
    public function estaListaParaPaquete(): bool
    {
        return in_array($this->estatus, [self::APARTADA, self::COMPRADA], true)
            && ! empty($this->inventario_pieza_id);
    }

    /**
     * Verificar si puede ser gestionada por gerente
     */
    public function puedeSerGestionada(): bool
    {
        return in_array($this->estatus, [self::PENDIENTE, self::REQUIERE_REASIGNACION], true);
    }

    public function puedeApartarse(): bool
    {
        return in_array($this->estatus, [
            self::PENDIENTE,
            self::PENDIENTE_COMPRA,
            self::COMPRADA,
            self::REQUIERE_REASIGNACION,
        ], true);
    }

    public function puedeReportarError(): bool
    {
        return in_array($this->estatus, self::ESTATUS_ACTIVOS, true);
    }

    public function puedeSerSurtidaDesdeInventario(): bool
    {
        return in_array($this->estatus, [
            self::PENDIENTE,
            self::APARTADA,
            self::PENDIENTE_COMPRA,
            self::COMPRADA,
            self::REQUIERE_REASIGNACION,
        ], true);
    }

    public function puedeCancelarse(): bool
    {
        return in_array($this->estatus, self::ESTATUS_ACTIVOS, true);
    }

    /**
     * Verificar si puede ser confirmada por técnico
     */
    public function puedeSerConfirmada(): bool
    {
        return $this->estatus === self::SURTIDA_INVENTARIO && ! $this->instalada;
    }

    /**
     * Descuenta unidades disponibles y las mueve a reservadas bajo bloqueo pesimista.
     */
    private function reservarUnidadesInventario(int $inventarioPiezaId): InventarioPieza
    {
        $pieza = InventarioPieza::lockForUpdate()->findOrFail($inventarioPiezaId);
        $cantidad = max(1, (int) $this->cantidad);

        if ($pieza->cantidad_disponible < $cantidad) {
            throw new \Exception(
                "Stock insuficiente: se necesitan {$cantidad} unidad(es) pero solo hay {$pieza->cantidad_disponible} disponible(s)."
            );
        }

        $pieza->decrement('cantidad_disponible', $cantidad);
        $pieza->increment('cantidad_reservada', $cantidad);
        $pieza->actualizarEstatus();

        return $pieza;
    }

    /**
     * Libera unidades previamente reservadas hacia 'disponible', 'usada' o 'baja'.
     */
    private function liberarReservaActual(string $destino = 'disponible'): void
    {
        if (! $this->inventario_pieza_id) {
            return;
        }

        $pieza = InventarioPieza::lockForUpdate()->find($this->inventario_pieza_id);
        $cantidad = max(1, (int) $this->cantidad);

        if (! $pieza || $pieza->cantidad_reservada <= 0) {
            return;
        }

        $mover = min($cantidad, (int) $pieza->cantidad_reservada);
        $pieza->decrement('cantidad_reservada', $mover);

        match ($destino) {
            'usada' => $pieza->increment('cantidad_usada', $mover),
            'baja' => $pieza->increment('cantidad_baja', $mover),
            default => $pieza->increment('cantidad_disponible', $mover),
        };

        if ($destino === 'usada') {
            $equipoId = $this->equipo_id ?? $this->asignacionEquipo?->equipo_id;
            if ($equipoId && $pieza->cantidad_inicial === $cantidad) {
                $pieza->update(['equipo_destino_id' => $equipoId]);
            }
        }

        $pieza->actualizarEstatus();
    }

    /**
     * Libera cualquier unidad reservada en inventario_piezas para solicitudes del equipo
     * antes de enviarlo a papelera, eliminarlo definitivamente o resetear una asignación.
     */
    public static function liberarReservasDeEquipo(int $equipoId, ?int $asignacionEquipoId = null): int
    {
        $query = static::query()->lockForUpdate();

        if ($equipoId > 0 && $asignacionEquipoId) {
            $query->where(function ($q) use ($equipoId, $asignacionEquipoId) {
                $q->where('equipo_id', $equipoId)
                    ->orWhere('asignacion_equipo_id', $asignacionEquipoId);
            });
        } elseif ($equipoId > 0) {
            $query->where('equipo_id', $equipoId);
        } elseif ($asignacionEquipoId) {
            $query->where('asignacion_equipo_id', $asignacionEquipoId);
        } else {
            return 0;
        }

        $solicitudes = $query
            ->whereNotNull('inventario_pieza_id')
            ->whereIn('estatus', [
                self::APARTADA,
                self::COMPRADA,
                self::SURTIDA_INVENTARIO,
            ])
            ->get();

        $liberadas = 0;
        foreach ($solicitudes as $sol) {
            $sol->liberarReservaActual('disponible');
            $sol->update([
                'inventario_pieza_id' => null,
                'compra_inventario_item_id' => null,
            ]);
            $liberadas++;
        }

        return $liberadas;
    }

    /**
     * Aparta una pieza disponible en inventario para este equipo sin liberarla aún al técnico.
     */
    public function apartarDeInventario(int $inventarioPiezaId, int $gerenteId, ?string $notas = null): void
    {
        DB::transaction(function () use ($inventarioPiezaId, $gerenteId, $notas) {
            $sol = static::lockForUpdate()->findOrFail($this->id);

            if (! $sol->puedeApartarse() && $sol->estatus !== self::APARTADA) {
                throw new \Exception('Esta solicitud no se encuentra en un estado válido para apartar inventario.');
            }

            // Si cambia de entrada de inventario desde otra reserva previa, devolver primero
            if ($sol->inventario_pieza_id && (int) $sol->inventario_pieza_id !== $inventarioPiezaId) {
                $sol->liberarReservaActual('disponible');
                $sol->reservarUnidadesInventario($inventarioPiezaId);
            } elseif (! $sol->inventario_pieza_id) {
                $sol->reservarUnidadesInventario($inventarioPiezaId);
            }

            $sol->update([
                'inventario_pieza_id' => $inventarioPiezaId,
                'estatus' => self::APARTADA,
                'respondida_por_id' => $gerenteId,
                'respondida_en' => now(),
                'notas_respuesta' => $notas ?? $sol->notas_respuesta,
            ]);

            $this->refresh();
        });
    }

    /**
     * Surtir pieza del inventario (flujo directo para equipo de 1 sola pieza,
     * o si ya tiene todas las demás piezas del equipo listas).
     */
    public function surtirDeInventario(int $inventarioPiezaId, int $gerenteId, ?string $notas = null, ?int $tecnicoReasignadoId = null, ?float $puntosOverride = null): void
    {
        DB::transaction(function () use ($inventarioPiezaId, $gerenteId, $notas, $tecnicoReasignadoId, $puntosOverride) {
            $sol = static::lockForUpdate()->findOrFail($this->id);
            $equipoId = $sol->equipo_id ?? $sol->asignacionEquipo?->equipo_id;

            if ($equipoId) {
                $otrasNoListas = static::query()
                    ->where('equipo_id', $equipoId)
                    ->where('id', '!=', $sol->id)
                    ->whereIn('estatus', self::ESTATUS_ACTIVOS)
                    ->get()
                    ->filter(fn (self $otra) => ! $otra->estaListaParaPaquete() && $otra->estatus !== self::SURTIDA_INVENTARIO);

                if ($otrasNoListas->isNotEmpty()) {
                    throw new \Exception(
                        'Este equipo tiene otras piezas pendientes por llegar o apartar. Aparta primero esta pieza para bloquearla y asigna el paquete completo cuando todas estén listas.'
                    );
                }
            }

            // Reservar solo si no estaba ya reservada en esa misma entrada de inventario
            if ($sol->inventario_pieza_id && (int) $sol->inventario_pieza_id !== $inventarioPiezaId) {
                $sol->liberarReservaActual('disponible');
                $sol->reservarUnidadesInventario($inventarioPiezaId);
            } elseif (! $sol->inventario_pieza_id) {
                $sol->reservarUnidadesInventario($inventarioPiezaId);
            }

            $sol->update([
                'inventario_pieza_id' => $inventarioPiezaId,
                'estatus' => self::SURTIDA_INVENTARIO,
                'respondida_por_id' => $gerenteId,
                'respondida_en' => now(),
                'notas_respuesta' => $notas,
                'puntos_override' => $puntosOverride > 0 ? $puntosOverride : null,
                'reasignado_a_id' => $tecnicoReasignadoId,
                'reasignada_en' => $tecnicoReasignadoId ? now() : null,
                'iniciada_instalacion_en' => null,
                'funciono' => null,
                'confirmada_en' => null,
                'notas_confirmacion' => null,
                'instalada' => false,
            ]);

            $numeroIntento = $sol->intentos()->count() + 1;
            $sol->intentos()->create([
                'numero_intento' => $numeroIntento,
                'inventario_pieza_id' => $inventarioPiezaId,
                'asignado_a_id' => $tecnicoReasignadoId ?? $sol->solicitado_por_id,
                'asignado_por_id' => $gerenteId,
                'asignado_en' => now(),
                'puntos_override' => $puntosOverride > 0 ? $puntosOverride : null,
                'notas_asignacion' => $notas,
            ]);

            $this->refresh();
        });
    }

    /**
     * Asigna todas las piezas listas (APARTADA / COMPRADA con inventario) de un equipo
     * al mismo técnico y con una sola puntuación para instalación conjunta.
     */
    public static function asignarPaqueteEquipo(int $equipoId, int $gerenteId, int $tecnicoId, float $puntosOverride, ?string $notas = null): int
    {
        if ($puntosOverride <= 0) {
            throw new \Exception('Debes definir una puntuación mayor a 0 para asignar el paquete.');
        }

        return DB::transaction(function () use ($equipoId, $gerenteId, $tecnicoId, $puntosOverride, $notas) {
            $activas = static::query()
                ->where('equipo_id', $equipoId)
                ->whereIn('estatus', self::ESTATUS_ACTIVOS)
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            if ($activas->isEmpty()) {
                throw new \Exception('Este equipo no tiene solicitudes activas por asignar.');
            }

            $noListas = $activas->filter(
                fn (self $s) => ! $s->estaListaParaPaquete() && $s->estatus !== self::SURTIDA_INVENTARIO
            );

            if ($noListas->isNotEmpty()) {
                $nombres = $noListas->map(fn (self $s) => $s->titulo_solicitud)->implode(', ');
                throw new \Exception("Todavía faltan piezas por apartar o recibir para este equipo: {$nombres}.");
            }

            $porAsignar = $activas->filter(fn (self $s) => $s->estaListaParaPaquete());
            if ($porAsignar->isEmpty()) {
                throw new \Exception('Las piezas de este equipo ya fueron asignadas al técnico.');
            }

            $ahora = now();
            foreach ($porAsignar as $sol) {
                $sol->update([
                    'estatus' => self::SURTIDA_INVENTARIO,
                    'respondida_por_id' => $gerenteId,
                    'respondida_en' => $ahora,
                    'notas_respuesta' => $notas ?: $sol->notas_respuesta,
                    'puntos_override' => $puntosOverride,
                    'reasignado_a_id' => $tecnicoId,
                    'reasignada_en' => $ahora,
                    'iniciada_instalacion_en' => null,
                    'funciono' => null,
                    'confirmada_en' => null,
                    'notas_confirmacion' => null,
                    'instalada' => false,
                ]);

                $numeroIntento = $sol->intentos()->count() + 1;
                $sol->intentos()->create([
                    'numero_intento' => $numeroIntento,
                    'inventario_pieza_id' => $sol->inventario_pieza_id,
                    'asignado_a_id' => $tecnicoId,
                    'asignado_por_id' => $gerenteId,
                    'asignado_en' => $ahora,
                    'puntos_override' => $puntosOverride,
                    'notas_asignacion' => $notas,
                ]);
            }

            return $porAsignar->count();
        });
    }

    /**
     * Reporta que una pieza comprada o apartada fue incorrecta: libera la reserva sana
     * de inventario, desliga la OC anterior y deja la solicitud lista para reasignar/repedir.
     */
    public function marcarErrorReasignar(int $gerenteId, string $motivo): void
    {
        $motivoLimpio = trim($motivo);
        if ($motivoLimpio === '') {
            throw new \Exception('Debes indicar el motivo del error o corrección.');
        }

        DB::transaction(function () use ($gerenteId, $motivoLimpio) {
            $sol = static::lockForUpdate()->findOrFail($this->id);

            if (! $sol->puedeReportarError()) {
                throw new \Exception('Esta solicitud ya fue cerrada y no puede reasignarse.');
            }

            $sol->liberarReservaActual('disponible');

            $notaExistente = trim((string) $sol->notas_respuesta);
            $notaNueva = ($notaExistente !== '' ? $notaExistente.' | ' : '')."[ERROR / REASIGNAR] {$motivoLimpio}";

            $sol->update([
                'estatus' => self::REQUIERE_REASIGNACION,
                'inventario_pieza_id' => null,
                'compra_inventario_item_id' => null,
                'respondida_por_id' => $gerenteId,
                'respondida_en' => now(),
                'notas_respuesta' => $notaNueva,
                'puntos_override' => null,
                'reasignado_a_id' => null,
                'reasignada_en' => null,
                'iniciada_instalacion_en' => null,
                'instalada' => false,
                'funciono' => null,
                'confirmada_en' => null,
                'notas_confirmacion' => null,
            ]);

            $this->refresh();
        });
    }

    /**
     * Marcar como pendiente de compra
     */
    public function marcarPendienteCompra(int $gerenteId, ?string $notas = null, ?int $compraItemId = null): void
    {
        DB::transaction(function () use ($gerenteId, $notas, $compraItemId) {
            $sol = static::lockForUpdate()->findOrFail($this->id);

            if ($sol->inventario_pieza_id && in_array($sol->estatus, [self::APARTADA, self::COMPRADA, self::SURTIDA_INVENTARIO], true)) {
                $sol->liberarReservaActual('disponible');
            }

            $sol->update([
                'estatus' => self::PENDIENTE_COMPRA,
                'inventario_pieza_id' => null,
                'compra_inventario_item_id' => $compraItemId ?? $sol->compra_inventario_item_id,
                'respondida_por_id' => $gerenteId,
                'respondida_en' => now(),
                'notas_respuesta' => $notas ?? $sol->notas_respuesta,
            ]);

            $this->refresh();
        });
    }

    public function marcarComoComprada(int $gerenteId, ?string $notas = null, ?int $inventarioPiezaId = null): void
    {
        DB::transaction(function () use ($gerenteId, $notas, $inventarioPiezaId) {
            $sol = static::lockForUpdate()->findOrFail($this->id);

            if ($inventarioPiezaId !== null) {
                if ($sol->inventario_pieza_id && (int) $sol->inventario_pieza_id !== $inventarioPiezaId) {
                    $sol->liberarReservaActual('disponible');
                    $sol->reservarUnidadesInventario($inventarioPiezaId);
                } elseif (! $sol->inventario_pieza_id) {
                    $sol->reservarUnidadesInventario($inventarioPiezaId);
                }
            }

            $sol->update([
                'estatus' => self::COMPRADA,
                'inventario_pieza_id' => $inventarioPiezaId ?? $sol->inventario_pieza_id,
                'respondida_por_id' => $gerenteId,
                'respondida_en' => now(),
                'notas_respuesta' => $notas ?? $sol->notas_respuesta,
            ]);

            $this->refresh();
        });
    }

    /**
     * Cancelar solicitud individual (bloqueada si el equipo tiene otras piezas solicitadas).
     */
    public function cancelar(int $gerenteId, string $motivo): void
    {
        DB::transaction(function () use ($gerenteId, $motivo) {
            $sol = static::lockForUpdate()->findOrFail($this->id);
            $equipoId = $sol->equipo_id ?? $sol->asignacionEquipo?->equipo_id;

            if ($equipoId) {
                $otrasNoCanceladas = static::query()
                    ->where('equipo_id', $equipoId)
                    ->where('id', '!=', $sol->id)
                    ->where('estatus', '!=', self::CANCELADA)
                    ->count();

                if ($otrasNoCanceladas > 0) {
                    throw new \Exception(
                        'No se puede cancelar solo una pieza del equipo. Usa "Cancelar paquete" para cancelar todas las del equipo, o "Error / Reasignar" si compraron o apartaron una pieza equivocada.'
                    );
                }
            }

            $sol->liberarReservaActual('disponible');

            $sol->update([
                'estatus' => self::CANCELADA,
                'inventario_pieza_id' => null,
                'compra_inventario_item_id' => null,
                'respondida_por_id' => $gerenteId,
                'respondida_en' => now(),
                'notas_respuesta' => $motivo,
            ]);

            if ($equipoId) {
                static::devolverEquipoAPreparacionPorCancelacion($equipoId, $motivo);
            }

            $this->refresh();
        });
    }

    /**
     * Cancela todas las solicitudes de un equipo en bloque, devuelve reservas al inventario
     * y regresa el equipo a SIN_ASIGNAR en Almacén de Preparación.
     */
    public static function cancelarPaqueteEquipo(int $equipoId, int $gerenteId, string $motivo): int
    {
        $motivoLimpio = trim($motivo);
        if ($motivoLimpio === '') {
            throw new \Exception('Debes indicar el motivo de cancelación del paquete.');
        }

        return DB::transaction(function () use ($equipoId, $gerenteId, $motivoLimpio) {
            $solicitudes = static::query()
                ->where('equipo_id', $equipoId)
                ->where('estatus', '!=', self::CANCELADA)
                ->lockForUpdate()
                ->get();

            if ($solicitudes->isEmpty()) {
                return 0;
            }

            $yaConfirmadas = $solicitudes->contains(fn (self $s) => $s->estatus === self::CONFIRMADA && $s->funciono === true);
            if ($yaConfirmadas) {
                throw new \Exception(
                    'Este equipo ya tiene piezas instaladas y confirmadas. Usa "Error / Reasignar" sobre la pieza que falta en lugar de cancelar.'
                );
            }

            $ahora = now();
            foreach ($solicitudes as $sol) {
                $sol->liberarReservaActual('disponible');
                $sol->update([
                    'estatus' => self::CANCELADA,
                    'inventario_pieza_id' => null,
                    'compra_inventario_item_id' => null,
                    'respondida_por_id' => $gerenteId,
                    'respondida_en' => $ahora,
                    'notas_respuesta' => $motivoLimpio,
                ]);
            }

            static::devolverEquipoAPreparacionPorCancelacion($equipoId, $motivoLimpio);

            return $solicitudes->count();
        });
    }

    public static function devolverEquipoAPreparacionPorCancelacion(int $equipoId, string $motivo): void
    {
        $equipo = Equipo::lockForUpdate()->find($equipoId);
        if (! $equipo || $equipo->estatus_area !== Equipo::AREA_PENDIENTE_PIEZA) {
            return;
        }

        $equipo->update([
            'estatus_ciclo' => Equipo::CICLO_PREPARACION,
            'estatus_area' => Equipo::AREA_SIN_ASIGNAR,
        ]);

        $almacenPrep = Almacen::find(Almacen::PREPARACION);
        if ($almacenPrep && (int) $equipo->almacen_id !== Almacen::PREPARACION) {
            app(\App\Services\EquipoMovimientoService::class)->mover(
                $equipo,
                $almacenPrep,
                'ASIGNACION',
                "Solicitudes de piezas canceladas: {$motivo}"
            );
        } else {
            $equipo->update(['almacen_id' => Almacen::PREPARACION]);
        }

        app(\App\Services\EquipoTraceService::class)->registrarAuditoria(
            $equipo,
            'SOLICITUD_PIEZA_CANCELADA',
            $motivo
        );
    }

    /**
     * Confirmar instalación (técnico - método legado directo).
     */
    public function confirmarInstalacion(bool $funciono, ?string $notas = null): void
    {
        DB::transaction(function () use ($funciono, $notas) {
            $this->update([
                'estatus' => self::CONFIRMADA,
                'instalada' => true,
                'funciono' => $funciono,
                'confirmada_en' => now(),
                'notas_confirmacion' => $notas,
            ]);

            $this->liberarReservaActual($funciono ? 'usada' : 'baja');
        });
    }

    /**
     * Inicia la instalación simultánea de todas las piezas SURTIDA_INVENTARIO
     * asignadas al técnico para un mismo equipo.
     */
    public static function iniciarPaqueteEquipo(int $equipoId, int $tecnicoId): int
    {
        return DB::transaction(function () use ($equipoId, $tecnicoId) {
            $solicitudes = static::query()
                ->where('equipo_id', $equipoId)
                ->where('reasignado_a_id', $tecnicoId)
                ->where('estatus', self::SURTIDA_INVENTARIO)
                ->lockForUpdate()
                ->get();

            $ahora = now();
            $iniciadas = 0;

            foreach ($solicitudes as $sol) {
                if (! $sol->iniciada_instalacion_en) {
                    $sol->update(['iniciada_instalacion_en' => $ahora]);
                    $iniciadas++;
                }
            }

            return $iniciadas;
        });
    }

    /**
     * Confirma la instalación del paquete de piezas de un equipo.
     * - Las no fallidas pasan a CONFIRMADA (usadas).
     * - Si alguna falló ($fallidasIds), solo esas pasan a REQUIERE_REASIGNACION (baja).
     * - Solo cuando NO queden solicitudes activas pendientes en ese equipo,
     *   registra la única puntuación de la asignación y pasa el equipo a Calidad.
     */
    public static function finalizarInstalacionPaquete(int $equipoId, int $tecnicoId, array $fallidasIds = [], ?string $notas = null): array
    {
        $fallidasSet = array_flip(array_map('intval', $fallidasIds));

        return DB::transaction(function () use ($equipoId, $tecnicoId, $fallidasSet, $notas) {
            $ahora = now();

            $solicitudes = static::query()
                ->where('equipo_id', $equipoId)
                ->where('reasignado_a_id', $tecnicoId)
                ->where('estatus', self::SURTIDA_INVENTARIO)
                ->with(['intentoActual', 'asignacionEquipo'])
                ->lockForUpdate()
                ->get();

            if ($solicitudes->isEmpty()) {
                throw new \Exception('No hay piezas surtidas asignadas a tu usuario para este equipo.');
            }

            $asignacionEquipoId = null;
            $puntosOverride = 0.0;

            foreach ($solicitudes as $sol) {
                if (! $sol->iniciada_instalacion_en) {
                    $sol->update(['iniciada_instalacion_en' => $ahora]);
                    $sol->refresh();
                }

                $funciono = ! isset($fallidasSet[(int) $sol->id]);
                $intento = $sol->intentoActual;
                if ($intento) {
                    $intento->update([
                        'iniciada_instalacion_en' => $sol->iniciada_instalacion_en,
                        'confirmada_en' => $ahora,
                        'funciono' => $funciono,
                        'notas_confirmacion' => $notas,
                    ]);
                }

                if ($sol->asignacion_equipo_id) {
                    $asignacionEquipoId = (int) $sol->asignacion_equipo_id;
                }
                if ($intento && (float) $intento->puntos_override > $puntosOverride) {
                    $puntosOverride = (float) $intento->puntos_override;
                } elseif ((float) $sol->puntos_override > $puntosOverride) {
                    $puntosOverride = (float) $sol->puntos_override;
                }

                if ($funciono) {
                    $sol->update([
                        'estatus' => self::CONFIRMADA,
                        'instalada' => true,
                        'funciono' => true,
                        'confirmada_en' => $ahora,
                        'notas_confirmacion' => $notas,
                    ]);
                    $sol->liberarReservaActual('usada');
                } else {
                    $sol->liberarReservaActual('baja');
                    $sol->update([
                        'estatus' => self::REQUIERE_REASIGNACION,
                        'inventario_pieza_id' => null,
                        'compra_inventario_item_id' => null,
                        'respondida_por_id' => null,
                        'respondida_en' => null,
                        'notas_respuesta' => $notas ?: null,
                        'puntos_override' => null,
                        'reasignado_a_id' => null,
                        'reasignada_en' => null,
                        'iniciada_instalacion_en' => null,
                        'instalada' => false,
                        'funciono' => null,
                        'confirmada_en' => null,
                        'notas_confirmacion' => null,
                    ]);
                }
            }

            return static::resolverAvanceEquipoSiSinPendientes(
                $equipoId,
                $tecnicoId,
                $asignacionEquipoId,
                $puntosOverride
            );
        });
    }

    public function finalizarInstalacionPorTecnico(int $tecnicoId, bool $funciono, ?string $notas = null): void
    {
        DB::transaction(function () use ($tecnicoId, $funciono, $notas) {
            $ahora = now();

            if (! $this->iniciada_instalacion_en) {
                $this->update(['iniciada_instalacion_en' => $ahora]);
                $this->refresh();
            }

            $intento = $this->intentoActual;
            if ($intento) {
                $intento->update([
                    'iniciada_instalacion_en' => $this->iniciada_instalacion_en,
                    'confirmada_en' => $ahora,
                    'funciono' => $funciono,
                    'notas_confirmacion' => $notas,
                ]);
            }

            $equipoId = (int) ($this->equipo_id ?? $this->asignacionEquipo?->equipo_id ?? 0);
            $puntos = (float) ($intento?->puntos_override ?? $this->puntos_override ?? 0);

            if ($funciono) {
                $this->update([
                    'estatus' => self::CONFIRMADA,
                    'instalada' => true,
                    'funciono' => true,
                    'confirmada_en' => $ahora,
                    'notas_confirmacion' => $notas,
                ]);
                $this->liberarReservaActual('usada');

                if ($equipoId > 0) {
                    static::resolverAvanceEquipoSiSinPendientes(
                        $equipoId,
                        $tecnicoId,
                        $this->asignacion_equipo_id,
                        $puntos
                    );
                }
            } else {
                $this->liberarReservaActual('baja');

                $this->update([
                    'estatus' => self::REQUIERE_REASIGNACION,
                    'inventario_pieza_id' => null,
                    'compra_inventario_item_id' => null,
                    'respondida_por_id' => null,
                    'respondida_en' => null,
                    'notas_respuesta' => null,
                    'puntos_override' => null,
                    'reasignado_a_id' => null,
                    'reasignada_en' => null,
                    'iniciada_instalacion_en' => null,
                    'instalada' => false,
                    'funciono' => null,
                    'confirmada_en' => null,
                    'notas_confirmacion' => null,
                ]);
            }
        });
    }

    /**
     * Avanza el equipo a Calidad y registra una sola puntuación cuando ya no quedan
     * solicitudes activas pendientes por instalar para ese equipo.
     */
    public static function resolverAvanceEquipoSiSinPendientes(int $equipoId, int $tecnicoId, ?int $asignacionEquipoId = null, float $puntosOverride = 0.0): array
    {
        $restantesActivas = static::query()
            ->where('equipo_id', $equipoId)
            ->whereIn('estatus', self::ESTATUS_ACTIVOS)
            ->lockForUpdate()
            ->count();

        if ($restantesActivas > 0) {
            return [
                'paso_a_calidad' => false,
                'pendientes_restantes' => $restantesActivas,
            ];
        }

        $equipo = Equipo::lockForUpdate()->find($equipoId);
        if (! $equipo) {
            return ['paso_a_calidad' => false, 'pendientes_restantes' => 0];
        }

        if (! $equipo->tieneNumeroSerie()) {
            throw new \Exception("El equipo #{$equipo->id} no tiene número de serie capturado y no puede pasar a Calidad.");
        }

        $equipo->update([
            'estatus_ciclo' => 'CALIDAD',
            'estatus_area' => 'EN_CALIDAD',
        ]);

        $almacenCalidad = Almacen::find(Almacen::CALIDAD);
        if ($almacenCalidad && (int) $equipo->almacen_id !== Almacen::CALIDAD) {
            app(\App\Services\EquipoMovimientoService::class)->mover(
                $equipo,
                $almacenCalidad,
                'FINALIZAR_TECNICO',
                'Piezas instaladas con éxito: enviado a Calidad'
            );
        } else {
            $equipo->update(['almacen_id' => Almacen::CALIDAD]);
        }

        if ($asignacionEquipoId && $puntosOverride > 0) {
            PuntoTecnico::registrar(
                tecnicoId: $tecnicoId,
                asignacionEquipoId: $asignacionEquipoId,
                rol: PuntoTecnico::PIEZA_COMPLETADA,
                puntosBase: $puntosOverride,
                clasificacionId: null,
            );
        }

        if ($asignacionEquipoId) {
            $ae = AsignacionEquipo::where('id', $asignacionEquipoId)
                ->where('camino', AsignacionEquipo::PIEZA_PENDIENTE)
                ->first();

            if ($ae) {
                $ae->update(['camino' => AsignacionEquipo::EN_CALIDAD]);
                $ae->asignacion?->revisarYCompletar();
            }
        }

        return [
            'paso_a_calidad' => true,
            'pendientes_restantes' => 0,
        ];
    }

    /**
     * Obtener color del badge según estado
     */
    public function getBadgeColorAttribute(): string
    {
        return match ($this->estatus) {
            self::PENDIENTE => 'yellow',
            self::APARTADA => 'indigo',
            self::SURTIDA_INVENTARIO => 'blue',
            self::PENDIENTE_COMPRA => 'orange',
            self::COMPRADA => 'purple',
            self::CONFIRMADA => 'green',
            self::CANCELADA => 'red',
            self::REQUIERE_REASIGNACION => 'rose',
            default => 'gray',
        };
    }

    /**
     * Obtener ícono según estado
     */
    public function getIconoEstadoAttribute(): string
    {
        return match ($this->estatus) {
            self::PENDIENTE => '⏳',
            self::APARTADA => '📌',
            self::SURTIDA_INVENTARIO => '📦',
            self::PENDIENTE_COMPRA => '🛒',
            self::COMPRADA => '✅',
            self::CONFIRMADA => '✓',
            self::CANCELADA => '✗',
            self::REQUIERE_REASIGNACION => '↩',
            default => '•',
        };
    }

    /**
     * Verificar si está en flujo de compra
     */
    public function esCompra(): bool
    {
        return in_array($this->estatus, [
            self::PENDIENTE_COMPRA,
            self::COMPRADA,
        ]);
    }

    /**
     * Obtener equipo (compatibilidad con ambos sistemas)
     */
    public function getEquipoRelacionadoAttribute(): ?Equipo
    {
        return $this->equipo ?? $this->asignacionEquipo?->equipo;
    }

    /**
     * Obtener técnico solicitante
     */
    public function getTecnicoAttribute(): ?User
    {
        return $this->solicitadoPor;
    }

    /**
     * Obtener gerente que respondió
     */
    public function getGerenteAttribute(): ?User
    {
        return $this->respondidaPor;
    }
}
