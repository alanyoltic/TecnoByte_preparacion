<?php

namespace App\Livewire\Inventario;

use App\Models\SolicitudPieza;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['pageTitle' => 'Mis Solicitudes de Piezas'])]
class SolicitudesPiezas extends Component
{
    use WithPagination;

    public string $filtroEstatus = 'PENDIENTE';

    public string $busqueda = '';

    public bool $esTecnico = false;

    public bool $modalConfirmar = false;

    public ?SolicitudPieza $solicitudSeleccionada = null;

    public ?int $paqueteEquipoId = null;

    public array $piezasFallidasIds = [];

    public bool $funciono = true;

    public string $notasConfirmacion = '';

    public bool $modalEliminar = false;

    public ?int $eliminarSolicitudId = null;

    protected $queryString = ['filtroEstatus', 'busqueda'];

    public function mount(): void
    {
        $this->autorizarSolicitudes();

        $roleSlug = strtolower((string) (auth()->user()?->role?->slug ?? ''));
        $this->esTecnico = ($roleSlug === 'tecnico');
    }

    public function render()
    {
        $this->autorizarSolicitudes();

        $authId = auth()->id();

        $solicitudes = SolicitudPieza::query()
            ->with([
                'catalogoPieza',
                'inventarioPieza.almacen',
                'respondidaPor',
                'reasignadoA',
                'solicitadoPor',
                'asignacionEquipo.equipo',
                'equipo',
                'intentos.asignadoA',
                'intentos.inventarioPieza.almacen',
                'intentos.asignadoPor',
            ])
            ->where(function ($q) use ($authId) {
                $q->where('solicitado_por_id', $authId)
                    ->orWhere('reasignado_a_id', $authId);
            })
            ->when($this->filtroEstatus !== 'TODAS', function ($q) use ($authId) {
                match ($this->filtroEstatus) {
                    // Tecnico tabs
                    'POR_RESTOCK' => $q->whereIn('estatus', [SolicitudPieza::PENDIENTE_COMPRA, SolicitudPieza::COMPRADA, SolicitudPieza::APARTADA])
                        ->where(fn ($q2) => $q2->whereNull('reasignado_a_id')->orWhereColumn('reasignado_a_id', 'solicitado_por_id')),
                    'EN_CALIDAD' => $q->where('estatus', SolicitudPieza::CONFIRMADA)->where('funciono', true),
                    'FINALIZADO_TEC' => $q->where(fn ($q2) => $q2->where('estatus', SolicitudPieza::CANCELADA)
                        ->orWhere(fn ($q3) => $q3->where('estatus', SolicitudPieza::CONFIRMADA)->where('funciono', false))
                        ->orWhere(fn ($q4) => $q4->whereNotNull('reasignado_a_id')
                            ->whereColumn('reasignado_a_id', '!=', 'solicitado_por_id')
                            ->where('solicitado_por_id', $authId))
                    ),
                    'REQUIERE_REASIGNACION' => $q->where('estatus', SolicitudPieza::REQUIERE_REASIGNACION),
                    // Standard status filter (for lider tabs and tecnico PENDIENTE/SURTIDA_INVENTARIO)
                    default => $q->where('estatus', $this->filtroEstatus)
                        ->when(
                            $this->esTecnico && ! in_array($this->filtroEstatus, [SolicitudPieza::CONFIRMADA, SolicitudPieza::CANCELADA]),
                            fn ($q2) => $q2->where(fn ($q3) => $q3->whereNull('reasignado_a_id')->orWhereColumn('reasignado_a_id', 'solicitado_por_id'))
                        ),
                };
            })
            ->when($this->busqueda, function ($q) {
                $q->where(function ($sq) {
                    $sq->whereHas('catalogoPieza', fn ($c) => $c->where('nombre', 'like', '%'.$this->busqueda.'%')
                    )
                        ->orWhere('descripcion_libre', 'like', '%'.$this->busqueda.'%')
                        ->orWhere('categoria_solicitada', 'like', '%'.$this->busqueda.'%')
                        ->orWhere('detalle_solicitado', 'like', '%'.$this->busqueda.'%')
                        ->orWhereHas('equipo', function ($e) {
                            $bId = is_numeric(trim($this->busqueda)) ? (int) trim($this->busqueda) : -1;
                            $e->where('numero_serie', 'like', '%'.$this->busqueda.'%')
                                ->orWhere('modelo', 'like', '%'.$this->busqueda.'%')
                                ->orWhere('id', $bId);
                        })
                        ->orWhereHas('asignacionEquipo.equipo', function ($e) {
                            $bId = is_numeric(trim($this->busqueda)) ? (int) trim($this->busqueda) : -1;
                            $e->where('numero_serie', 'like', '%'.$this->busqueda.'%')
                                ->orWhere('modelo', 'like', '%'.$this->busqueda.'%')
                                ->orWhere('id', $bId);
                        });
                });
            })
            ->orderByRaw("FIELD(estatus, 'SURTIDA_INVENTARIO', 'COMPRADA', 'APARTADA', 'PENDIENTE', 'REQUIERE_REASIGNACION', 'PENDIENTE_COMPRA', 'CONFIRMADA', 'CANCELADA')")
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // ── Contadores ────────────────────────────────────────────────────────
        $base = SolicitudPieza::where(function ($q) use ($authId) {
            $q->where('solicitado_por_id', $authId)
                ->orWhere('reasignado_a_id', $authId);
        });

        // Delegadas: creadas por mí pero asignadas a otro
        $delegadasCount = (clone $base)
            ->where('solicitado_por_id', $authId)
            ->whereNotNull('reasignado_a_id')
            ->whereColumn('reasignado_a_id', '!=', 'solicitado_por_id')
            ->count();

        // Base sin delegadas (para tabs que no las incluyen)
        $baseSinDel = (clone $base)->where(fn ($q) => $q->whereNull('reasignado_a_id')
            ->orWhereColumn('reasignado_a_id', 'solicitado_por_id')
        );

        $contadores = [
            // Tecnico
            'por_confirmar' => (clone $baseSinDel)->where('estatus', SolicitudPieza::PENDIENTE)->count(),
            'restock' => (clone $baseSinDel)->whereIn('estatus', [SolicitudPieza::PENDIENTE_COMPRA, SolicitudPieza::COMPRADA, SolicitudPieza::APARTADA])->count(),
            'lista' => (clone $baseSinDel)->where('estatus', SolicitudPieza::SURTIDA_INVENTARIO)->count(),
            'en_calidad' => (clone $base)->where('estatus', SolicitudPieza::CONFIRMADA)->where('funciono', true)->count(),
            'reasignacion' => (clone $base)->where('estatus', SolicitudPieza::REQUIERE_REASIGNACION)->count(),
            'finalizado_tec' => (clone $base)->where(fn ($q) => $q->where('estatus', SolicitudPieza::CANCELADA)
                ->orWhere(fn ($q2) => $q2->where('estatus', SolicitudPieza::CONFIRMADA)->where('funciono', false))
            )->count() + $delegadasCount,
            // Lider (tabs)
            'pendientes' => (clone $base)->where('estatus', SolicitudPieza::PENDIENTE)->count(),
            'apartadas' => (clone $base)->where('estatus', SolicitudPieza::APARTADA)->count(),
            'surtidas' => (clone $base)->where('estatus', SolicitudPieza::SURTIDA_INVENTARIO)->count(),
            'pendientes_compra' => (clone $base)->where('estatus', SolicitudPieza::PENDIENTE_COMPRA)->count(),
            'compradas' => (clone $base)->where('estatus', SolicitudPieza::COMPRADA)->count(),
            'confirmadas' => (clone $base)->where('estatus', SolicitudPieza::CONFIRMADA)->count(),
            'canceladas' => (clone $base)->where('estatus', SolicitudPieza::CANCELADA)->count(),
            // Todos
            'todas' => (clone $base)->count(),
        ];

        return view('livewire.inventario.solicitudes-piezas', compact('solicitudes', 'contadores'));
    }

    public function cambiarFiltro(string $estatus): void
    {
        $this->filtroEstatus = $estatus;
        $this->resetPage();
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function abrirModalEliminar(int $id): void
    {
        if (! $this->puedeEliminarSolicitudes()) {
            $this->dispatch('toast', type: 'error', message: 'Solo el Gerente o Líder de Área puede eliminar solicitudes.');

            return;
        }

        $solicitud = SolicitudPieza::findOrFail($id);

        if ((int) $solicitud->solicitado_por_id !== (int) auth()->id()) {
            $this->dispatch('toast', type: 'error', message: 'Solo quien creo la solicitud puede eliminarla.');

            return;
        }

        if ($solicitud->estatus !== SolicitudPieza::PENDIENTE) {
            $this->dispatch('toast', type: 'error', message: 'Solo se pueden eliminar solicitudes que aun esten pendientes.');

            return;
        }

        $this->eliminarSolicitudId = $id;
        $this->modalEliminar = true;
    }

    public function confirmarEliminar(): void
    {
        if (! $this->puedeEliminarSolicitudes()) {
            $this->dispatch('toast', type: 'error', message: 'Solo el Gerente o Líder de Área puede eliminar solicitudes.');
            $this->cerrarModalEliminar();

            return;
        }

        if (! $this->eliminarSolicitudId) {
            return;
        }

        $solicitud = SolicitudPieza::findOrFail($this->eliminarSolicitudId);

        if ((int) $solicitud->solicitado_por_id !== (int) auth()->id()
            || $solicitud->estatus !== SolicitudPieza::PENDIENTE) {
            $this->dispatch('toast', type: 'error', message: 'No se puede eliminar esta solicitud.');
            $this->cerrarModalEliminar();

            return;
        }

        $regresoAPrep = false;
        \Illuminate\Support\Facades\DB::transaction(function () use ($solicitud, &$regresoAPrep) {
            $equipoId = (int) ($solicitud->equipo_id ?: $solicitud->asignacionEquipo?->equipo_id ?: 0);
            $solicitud->delete();

            if ($equipoId > 0) {
                $restantes = SolicitudPieza::where('equipo_id', $equipoId)
                    ->where('estatus', '!=', SolicitudPieza::CANCELADA)
                    ->count();

                if ($restantes === 0) {
                    SolicitudPieza::devolverEquipoAPreparacionPorCancelacion(
                        $equipoId,
                        'Última solicitud pendiente eliminada por líder/gerente'
                    );
                    $regresoAPrep = true;
                }
            }
        });

        $this->dispatch(
            'toast',
            type: 'success',
            message: $regresoAPrep
                ? 'Solicitud eliminada. Como era la última pieza del equipo, el equipo regresó a Preparación (SIN_ASIGNAR).'
                : 'Solicitud eliminada. Las demás piezas del equipo siguen activas.'
        );
        $this->cerrarModalEliminar();
    }

    public function cerrarModalEliminar(): void
    {
        $this->modalEliminar = false;
        $this->eliminarSolicitudId = null;
    }

    #[Computed]
    public function solicitudesPaqueteModal()
    {
        $eqId = $this->paqueteEquipoId;
        if (! $eqId) {
            return collect();
        }

        return SolicitudPieza::with(['catalogoPieza', 'inventarioPieza.almacen'])
            ->where('equipo_id', $eqId)
            ->where('reasignado_a_id', auth()->id())
            ->where('estatus', SolicitudPieza::SURTIDA_INVENTARIO)
            ->orderBy('id')
            ->get();
    }

    public function abrirConfirmar(int $id): void
    {
        $solicitud = SolicitudPieza::with(['inventarioPieza.almacen', 'equipo', 'asignacionEquipo.equipo'])
            ->findOrFail($id);

        if (! $this->esResponsableDeSolicitud($solicitud)) {
            $this->dispatch('toast', type: 'error', message: 'Solo el tecnico responsable puede gestionar esta instalacion.');

            return;
        }

        if ($solicitud->estatus !== SolicitudPieza::SURTIDA_INVENTARIO) {
            $this->dispatch('toast', type: 'error', message: 'La pieza aun no esta lista para instalar.');

            return;
        }

        $eqId = (int) ($solicitud->equipo_id ?: $solicitud->asignacionEquipo?->equipo_id ?: 0);

        $this->solicitudSeleccionada = $solicitud;
        $this->paqueteEquipoId = $eqId > 0 ? $eqId : null;
        $this->piezasFallidasIds = [];
        $this->funciono = true;
        $this->notasConfirmacion = '';
        $this->modalConfirmar = true;
    }

    public function iniciarDesdeModal(): void
    {
        if (! $this->solicitudSeleccionada) {
            return;
        }

        if (! $this->esResponsableDeSolicitud($this->solicitudSeleccionada)) {
            $this->dispatch('toast', type: 'error', message: 'No tienes permiso.');

            return;
        }

        $eqId = (int) ($this->paqueteEquipoId ?: $this->solicitudSeleccionada->equipo_id ?: $this->solicitudSeleccionada->asignacionEquipo?->equipo_id ?: 0);
        if ($eqId > 0 && $this->solicitudesPaqueteModal->count() > 1) {
            SolicitudPieza::iniciarPaqueteEquipo($eqId, (int) auth()->id());
        } else {
            $this->solicitudSeleccionada->update(['iniciada_instalacion_en' => now()]);
        }

        $this->solicitudSeleccionada = $this->solicitudSeleccionada->fresh(['inventarioPieza.almacen', 'equipo', 'asignacionEquipo.equipo']);
    }

    public function confirmarConResultado(bool $funciono): void
    {
        if (! $this->solicitudSeleccionada || ! $this->esResponsableDeSolicitud($this->solicitudSeleccionada)) {
            $this->dispatch('toast', type: 'error', message: 'No tienes permiso para cerrar esta solicitud.');
            $this->cerrarModal();

            return;
        }

        $eqId = (int) ($this->paqueteEquipoId ?: $this->solicitudSeleccionada->equipo_id ?: $this->solicitudSeleccionada->asignacionEquipo?->equipo_id ?: 0);
        $paquete = $this->solicitudesPaqueteModal;
        $notas = trim($this->notasConfirmacion) ?: null;

        try {
            if ($eqId > 0 && $paquete->count() > 1) {
                $fallidas = $funciono
                    ? []
                    : (! empty($this->piezasFallidasIds)
                        ? array_map('intval', $this->piezasFallidasIds)
                        : $paquete->pluck('id')->all());

                $res = SolicitudPieza::finalizarInstalacionPaquete(
                    $eqId,
                    (int) auth()->id(),
                    $fallidas,
                    $notas
                );

                if (! empty($res['paso_a_calidad'])) {
                    $this->dispatch('toast', type: 'success', message: 'Instalacion confirmada. Todas las piezas quedaron listas y el equipo paso a Calidad.');
                } elseif (count($fallidas) > 0) {
                    $this->dispatch('toast', type: 'warning', message: 'Resultado registrado. Las piezas marcadas con falla volvieron al gerente para reasignacion.');
                } else {
                    $this->dispatch('toast', type: 'info', message: 'Piezas confirmadas. El equipo aun tiene otras piezas pendientes antes de pasar a Calidad.');
                }
            } else {
                $this->solicitudSeleccionada->finalizarInstalacionPorTecnico(
                    auth()->id(),
                    $funciono,
                    $notas
                );

                if ($funciono) {
                    $restantes = $eqId > 0
                        ? SolicitudPieza::where('equipo_id', $eqId)->whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS)->count()
                        : 0;
                    $msg = $restantes === 0
                        ? 'Instalacion confirmada. El equipo volvio al flujo de calidad.'
                        : "Pieza confirmada. Aun quedan {$restantes} pieza(s) pendiente(s) en este equipo.";
                    $this->dispatch('toast', type: $restantes === 0 ? 'success' : 'info', message: $msg);
                } else {
                    $this->dispatch('toast', type: 'warning', message: 'Se registro la falla. El gerente asignara una nueva pieza para reintentar.');
                }
            }

            $this->cerrarModal();
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: 'Error al confirmar: '.$e->getMessage());
        }
    }

    public function confirmarInstalacion(): void
    {
        $this->confirmarConResultado($this->funciono);
    }

    public function cerrarModal(): void
    {
        $this->modalConfirmar = false;
        $this->solicitudSeleccionada = null;
        $this->paqueteEquipoId = null;
        $this->piezasFallidasIds = [];
        $this->funciono = true;
        $this->notasConfirmacion = '';
    }

    private function autorizarSolicitudes(): void
    {
        $user = auth()->user();
        $roleSlug = strtolower((string) ($user?->role?->slug ?? ''));

        abort_unless(
            $user?->tienePermiso('prep.equipos.ver') && in_array($roleSlug, ['lider', 'tecnico'], true),
            403
        );
    }

    private function puedeEliminarSolicitudes(): bool
    {
        $roleSlug = strtolower((string) (auth()->user()?->role?->slug ?? ''));

        return in_array($roleSlug, ['gerente', 'lider', 'ceo', 'admin', 'admin_sistema'], true);
    }

    private function esResponsableDeSolicitud(SolicitudPieza $solicitud): bool
    {
        $responsableId = $solicitud->reasignado_a_id ?: $solicitud->solicitado_por_id;

        return (int) $responsableId === (int) auth()->id();
    }
}
