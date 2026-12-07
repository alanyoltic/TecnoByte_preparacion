<?php

namespace App\Livewire\Preparacion\Inventario;

use App\Models\Almacen;
use App\Models\Cargador;
use App\Models\DespachoVentasEquipo;
use App\Models\Equipo;
use App\Models\EquipoAuditoria;
use App\Models\GarantiaCliente;
use App\Models\Lote;
use App\Models\TransferenciaDetalle;
use App\Models\User;
use App\Models\VentaDetalle;
use App\Services\EquipoTraceService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['pageTitle' => 'Papelera de Equipos'])]
class PapeleraEquipos extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $search = '';

    public string $filtroLote = 'todos';

    public int $perPage = 25;

    public array $selected = [];

    public bool $selectPage = false;

    // Modal de detalle
    public ?Equipo $equipoDetalle = null;

    public ?EquipoAuditoria $auditoriaPapeleraDetalle = null;

    // Modal de restauración individual o masiva
    public bool $modalRestaurar = false;

    public ?int $equipoRestaurarId = null;

    public bool $esRestaurarMasivo = false;

    // Modal de eliminación definitiva (individual, selección o vaciar todo)
    public bool $modalEliminarDefinitivo = false;

    public string $modoEliminacion = 'individual'; // individual | seleccion | vaciar

    public ?int $equipoEliminarId = null;

    public string $motivoDefinitivo = '';

    public function mount(): void
    {
        $this->autorizarAcceso();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatingFiltroLote(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedSelectPage($value): void
    {
        if ($value) {
            $this->selected = $this->equiposQuery()
                ->paginate($this->perPage)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selected = [];
        }
    }

    public function resetSelection(): void
    {
        $this->selected = [];
        $this->selectPage = false;
    }

    public function verDetalle(int $equipoId): void
    {
        $this->autorizarAcceso();

        $this->equipoDetalle = Equipo::onlyTrashed()
            ->with(['loteModelo.lote.proveedor', 'almacen', 'registradoPor', 'clasificacionPuntos', 'gpus', 'baterias', 'monitor'])
            ->findOrFail($equipoId);

        $this->auditoriaPapeleraDetalle = EquipoAuditoria::query()
            ->where('equipo_id', $equipoId)
            ->where('accion', 'ENVIADO_A_PAPELERA')
            ->latest('id')
            ->first();
    }

    public function cerrarDetalle(): void
    {
        $this->equipoDetalle = null;
        $this->auditoriaPapeleraDetalle = null;
    }

    // ══════════════════════════════════════════════════════════════════════
    // RESTAURAR EQUIPOS
    // ══════════════════════════════════════════════════════════════════════

    public function abrirModalRestaurar(?int $equipoId = null): void
    {
        $this->autorizarAcceso();

        if ($equipoId !== null) {
            $this->equipoRestaurarId = $equipoId;
            $this->esRestaurarMasivo = false;
        } else {
            if (empty($this->selected)) {
                return;
            }
            $this->equipoRestaurarId = null;
            $this->esRestaurarMasivo = true;
        }

        $this->modalRestaurar = true;
    }

    public function cerrarModalRestaurar(): void
    {
        $this->modalRestaurar = false;
        $this->equipoRestaurarId = null;
        $this->esRestaurarMasivo = false;
    }

    public function confirmarRestaurar(EquipoTraceService $traceService): void
    {
        $this->autorizarAcceso();

        $ids = $this->esRestaurarMasivo
            ? array_map('intval', $this->selected)
            : ($this->equipoRestaurarId ? [$this->equipoRestaurarId] : []);

        if (empty($ids)) {
            $this->cerrarModalRestaurar();

            return;
        }

        $restaurados = 0;
        $errores = [];

        foreach ($ids as $id) {
            try {
                DB::transaction(function () use ($id, $traceService) {
                    $equipo = Equipo::onlyTrashed()->lockForUpdate()->find($id);
                    if (! $equipo) {
                        throw new \RuntimeException("Equipo #{$id} no encontrado en papelera.");
                    }

                    $serie = trim((string) $equipo->numero_serie);
                    if ($serie !== '') {
                        $duplicado = Equipo::query()
                            ->whereNull('deleted_at')
                            ->whereRaw('UPPER(TRIM(numero_serie)) = ?', [strtoupper($serie)])
                            ->where('id', '!=', $equipo->id)
                            ->exists();

                        if ($duplicado) {
                            throw new \RuntimeException("Ya existe otro equipo activo con la serie {$serie}.");
                        }
                    }

                    $cicloAnterior = $equipo->estatus_ciclo;
                    $areaAnterior = $equipo->estatus_area;

                    $equipo->restore();
                    $equipo->update([
                        'estatus_ciclo' => Equipo::CICLO_PREPARACION,
                        'estatus_area' => Equipo::AREA_SIN_ASIGNAR,
                        'almacen_id' => Almacen::PREPARACION,
                    ]);

                    $traceService->registrarAuditoria(
                        $equipo,
                        'RESTAURADO_DE_PAPELERA',
                        'Equipo restaurado desde Papelera hacia Almacén de Preparación (Sin asignar).',
                        [
                            'estatus_ciclo_anterior' => $cicloAnterior,
                            'estatus_area_anterior' => $areaAnterior,
                        ]
                    );
                });

                $restaurados++;
            } catch (\Throwable $e) {
                $errores[] = $e->getMessage();
            }
        }

        $this->resetSelection();
        $this->cerrarModalRestaurar();

        if (! empty($errores)) {
            $msg = "Se restauraron {$restaurados} equipo(s). Avisos: ".implode(' | ', array_slice($errores, 0, 3));
            $this->dispatch('toast', type: $restaurados > 0 ? 'warning' : 'error', message: $msg);

            return;
        }

        $this->dispatch('toast', type: 'success', message: "Se restauraron {$restaurados} equipo(s) correctamente hacia Preparación.");
    }

    // ══════════════════════════════════════════════════════════════════════
    // ELIMINACIÓN DEFINITIVA (LIBERA SERIE Y ESPACIO)
    // ══════════════════════════════════════════════════════════════════════

    public function abrirModalEliminarIndividual(int $equipoId): void
    {
        $this->autorizarAcceso();
        $this->modoEliminacion = 'individual';
        $this->equipoEliminarId = $equipoId;
        $this->motivoDefinitivo = '';
        $this->resetValidation();
        $this->modalEliminarDefinitivo = true;
    }

    public function abrirModalEliminarSeleccion(): void
    {
        $this->autorizarAcceso();
        if (empty($this->selected)) {
            return;
        }

        $this->modoEliminacion = 'seleccion';
        $this->equipoEliminarId = null;
        $this->motivoDefinitivo = '';
        $this->resetValidation();
        $this->modalEliminarDefinitivo = true;
    }

    public function abrirModalVaciarPapelera(): void
    {
        $this->autorizarAcceso();
        if (Equipo::onlyTrashed()->count() === 0) {
            return;
        }

        $this->modoEliminacion = 'vaciar';
        $this->equipoEliminarId = null;
        $this->motivoDefinitivo = '';
        $this->resetValidation();
        $this->modalEliminarDefinitivo = true;
    }

    public function cerrarModalEliminarDefinitivo(): void
    {
        $this->modalEliminarDefinitivo = false;
        $this->equipoEliminarId = null;
        $this->motivoDefinitivo = '';
        $this->resetValidation();
    }

    public function confirmarEliminarDefinitivo(EquipoTraceService $traceService): void
    {
        $this->autorizarAcceso();

        $motivo = trim($this->motivoDefinitivo);
        if (mb_strlen($motivo) < 5) {
            $this->addError('motivoDefinitivo', 'Indica un motivo de al menos 5 caracteres (ej. Liberar número de serie).');

            return;
        }

        $ids = match ($this->modoEliminacion) {
            'individual' => $this->equipoEliminarId ? [$this->equipoEliminarId] : [],
            'seleccion' => array_map('intval', $this->selected),
            'vaciar' => Equipo::onlyTrashed()->pluck('id')->all(),
            default => [],
        };

        if (empty($ids)) {
            $this->cerrarModalEliminarDefinitivo();

            return;
        }

        $eliminados = 0;
        $bloqueados = [];

        foreach ($ids as $id) {
            try {
                DB::transaction(function () use ($id, $traceService, $motivo) {
                    $equipo = Equipo::onlyTrashed()->lockForUpdate()->find($id);
                    if (! $equipo) {
                        return;
                    }

                    $this->eliminarDefinitivamenteEquipo($equipo, $traceService, $motivo);
                });

                $eliminados++;
            } catch (\Throwable $e) {
                $bloqueados[] = $e->getMessage();
            }
        }

        $this->resetSelection();
        $this->cerrarModalEliminarDefinitivo();

        if (! empty($bloqueados)) {
            $msg = "Eliminados definitivamente: {$eliminados}. No se pudieron borrar ".count($bloqueados).' por historial vinculado: '.implode(' | ', array_slice($bloqueados, 0, 2));
            $this->dispatch('toast', type: $eliminados > 0 ? 'warning' : 'error', message: $msg);

            return;
        }

        $this->dispatch('toast', type: 'success', message: "Se eliminaron definitivamente {$eliminados} equipo(s). Los números de serie quedaron libres.");
    }

    private function eliminarDefinitivamenteEquipo(Equipo $equipo, EquipoTraceService $traceService, string $motivo): void
    {
        $identificador = $equipo->numero_serie ?: "ID #{$equipo->id}";

        if (VentaDetalle::where('vendible_type', Equipo::class)->where('vendible_id', $equipo->id)->exists()) {
            throw new \RuntimeException("{$identificador} tiene una venta registrada");
        }
        if (DespachoVentasEquipo::where('equipo_id', $equipo->id)->exists()) {
            throw new \RuntimeException("{$identificador} tiene un despacho a Ventas");
        }
        if (GarantiaCliente::where('equipo_id', $equipo->id)->exists()) {
            throw new \RuntimeException("{$identificador} tiene una garantía de cliente");
        }
        if (DB::table('garantias_externas')->where('equipo_id', $equipo->id)->exists()) {
            throw new \RuntimeException("{$identificador} tiene una garantía externa histórica");
        }
        if (TransferenciaDetalle::where('movible_type', Equipo::class)->where('movible_id', $equipo->id)->exists()) {
            throw new \RuntimeException("{$identificador} tiene una transferencia registrada");
        }

        $snapshot = $traceService->crearSnapshotEliminacion(
            $equipo,
            "Eliminación definitiva desde Papelera: {$motivo}"
        );

        // Liberar cualquier reserva de piezas apartadas/surtidas antes de eliminar en cascada
        \App\Models\SolicitudPieza::liberarReservasDeEquipo($equipo->id);

        // Desvincular cargador si quedara apuntando al equipo
        Cargador::where('equipo_id', $equipo->id)->update(['equipo_id' => null]);

        // Limpiar tablas hijas (incluyendo equipo_auditorias que tiene FK NO ACTION)
        $equipo->gpus()->delete();
        $equipo->baterias()->delete();
        $equipo->monitor()->delete();
        EquipoAuditoria::where('equipo_id', $equipo->id)->delete();

        $equipo->forceDelete();

        $traceService->marcarEliminacionConfirmada($snapshot);
    }

    // ══════════════════════════════════════════════════════════════════════
    // CONSULTAS Y RENDER
    // ══════════════════════════════════════════════════════════════════════

    protected function equiposQuery()
    {
        $search = trim($this->search);

        return Equipo::onlyTrashed()
            ->with(['loteModelo.lote.proveedor', 'almacen'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('numero_serie', 'like', "%{$search}%")
                        ->orWhere('marca', 'like', "%{$search}%")
                        ->orWhere('modelo', 'like', "%{$search}%")
                        ->orWhere('tipo_equipo', 'like', "%{$search}%");

                    if (is_numeric($search)) {
                        $sub->orWhere('id', (int) $search);
                    }
                });
            })
            ->when($this->filtroLote !== 'todos', function ($q) {
                $loteId = (int) $this->filtroLote;
                $q->whereHas('loteModelo', fn ($lm) => $lm->where('lote_id', $loteId));
            })
            ->orderByDesc('deleted_at');
    }

    public function render()
    {
        $this->autorizarAcceso();

        $lotes = Lote::query()
            ->whereHas('modelosRecibidos.equipos', fn ($q) => $q->onlyTrashed())
            ->orderByDesc('fecha_llegada')
            ->get(['id', 'nombre_lote', 'fecha_llegada']);

        if ($this->filtroLote !== 'todos' && ! $lotes->contains('id', (int) $this->filtroLote)) {
            $this->filtroLote = 'todos';
            $this->resetPage();
        }

        $equipos = $this->equiposQuery()->paginate($this->perPage);
        $equipoIds = $equipos->pluck('id')->all();

        // Precargar última auditoría ENVIADO_A_PAPELERA de los equipos en página
        $auditorias = collect();
        $usuariosMap = collect();
        if (! empty($equipoIds)) {
            $auditorias = EquipoAuditoria::query()
                ->whereIn('equipo_id', $equipoIds)
                ->where('accion', 'ENVIADO_A_PAPELERA')
                ->orderByDesc('id')
                ->get()
                ->unique('equipo_id')
                ->keyBy('equipo_id');

            $userIds = $auditorias->pluck('user_id')->filter()->unique()->all();
            if (! empty($userIds)) {
                $usuariosMap = User::withoutGlobalScopes()
                    ->whereIn('id', $userIds)
                    ->get(['id', 'nombre', 'apellido_paterno'])
                    ->keyBy('id');
            }
        }

        $stats = [
            'total' => Equipo::onlyTrashed()->count(),
            'con_serie' => Equipo::onlyTrashed()->whereNotNull('numero_serie')->whereRaw("TRIM(numero_serie) != ''")->count(),
            'proximos_vencer' => Equipo::onlyTrashed()
                ->where('deleted_at', '<=', now()->subDays(23))
                ->where('deleted_at', '>', now()->subDays(30))
                ->count(),
            'vencidos_30d' => Equipo::onlyTrashed()->where('deleted_at', '<=', now()->subDays(30))->count(),
        ];

        return view('livewire.preparacion.inventario.papelera-equipos', [
            'equipos' => $equipos,
            'lotes' => $lotes,
            'auditorias' => $auditorias,
            'usuariosMap' => $usuariosMap,
            'stats' => $stats,
        ]);
    }

    private function autorizarAcceso(): void
    {
        $user = auth()->user();
        $roleSlug = strtolower((string) ($user?->role?->slug ?? ''));
        $rolesPermitidos = ['ceo', 'admin_sistema', 'sistemas', 'gerente', 'gerente_area', 'lider'];

        abort_unless(
            $user
            && in_array($roleSlug, $rolesPermitidos, true)
            && ($user->tienePermiso('prep.equipos.eliminar') || $user->tienePermiso('prep.inventario.gestion') || in_array($roleSlug, ['ceo', 'admin_sistema', 'sistemas'], true)),
            403,
            'No tienes permiso para acceder a la Papelera de Equipos.'
        );
    }
}
