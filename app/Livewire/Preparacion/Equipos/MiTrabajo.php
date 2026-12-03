<?php

namespace App\Livewire\Preparacion\Equipos;

use App\Livewire\Concerns\EquipoPortMaps;
use App\Livewire\Preparacion\Forms\EquipoForm;
use App\Models\Almacen;
use App\Models\Asignacion;
use App\Models\AsignacionEquipo;
use App\Models\CatalogoPieza;
use App\Models\ClasificacionPuntos;
use App\Models\Equipo;
use App\Models\EquipoBateria;
use App\Models\EquipoGpu;
use App\Models\EquipoMonitor;
use App\Models\PuntoTecnico;
use App\Models\SolicitudPieza;
use App\Models\GarantiaProveedor;
use App\Services\EquipoMovimientoService;
use App\Services\EquipoTraceService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['pageTitle' => 'Mi Trabajo'])]
class MiTrabajo extends Component
{
    // ── Vista activa ──────────────────────────────────────────────────────
    // 'lista' | 'equipos' | 'caracteristicas' | 'terminar' | 'confirmar_pieza'
    public string $vista = 'lista';

    // ── Navegación ────────────────────────────────────────────────────────
    public ?int $asignacionId = null;

    public ?int $asignacionEquipoId = null;

    public ?int $solicitudPiezaId = null;

    // ── Form Object (mismo que RegistrarEquipo) ───────────────────────────
    public EquipoForm $form;

    // ── Si el equipo ya está terminado (solo lectura) ─────────────────────
    public bool $equipoTerminado = false;

    public bool $usaListadoPiezas = false;

    // ── Fase 1: iniciar equipos (múltiples series) ────────────────────────
    public array $series = [''];

    public string $errorSerie = '';

    // ── Fase 3: terminar ──────────────────────────────────────────────────
    public string $camino = 'COMPLETADO';

    public string $notasTerminar = '';

    public ?int $catalogoPiezaId = null;  // pieza seleccionada del catálogo (modo stock)

    public int $cantidadPieza = 1;     // cantidad que necesita

    // ── Plantillas ────────────────────────────────────────────────────────
    public ?string $equipoPlantillaId = '';
    public array $opcionesPlantilla = [];
    public bool $tieneEquiposPrevios = false;

    public string $busquedaPieza = '';    // búsqueda en tiempo real

    public string $filtroCategoriaPieza = '';    // filtro por categoría

    public string $descripcionPiezaLibre = '';    // descripción libre (modo sin stock)

    public string $fuentePieza = 'stock'; // 'stock' | 'libre'

    public string $categoriaPiezaLibre = '';    // categoría seleccionada (modo sin stock)

    public bool $requiereCableBateria = false; // checkbox para cable de batería

    /** Lista dinámica de piezas dañadas seleccionadas para un equipo (multi-pieza híbrida) */
    public array $piezasSolicitadas = [];

    /** Equipo y piezas fallidas marcadas al confirmar instalación en paquete */
    public ?int $piezaEquipoId = null;

    public array $piezasFallidasIds = [];

    // ── Búsqueda de equipo por serie ─────────────────────────────────────
    public string $busquedaSerie = '';

    // ── Error general ─────────────────────────────────────────────────────
    public string $error = '';

    // ── Garantía externa (captura al terminar) ───────────────────────────
    /** Descripción del defecto detectado (requerido, mín 10 chars) */
    public string $garantiaDefecto = '';

    // ── Modal eliminar registro ────────────────────────────────────────────
    public bool $modalEliminar = false;

    public ?int $eliminarAeId = null;

    // ── Catálogos UI (igual que RegistrarEquipo) ──────────────────────────
    public array $monitorEntradasOptions = [
        'HDMI', 'Mini HDMI', 'VGA', 'DVI',
        'DisplayPort', 'Mini DisplayPort',
        'USB 2.0', 'USB 3.0', 'USB 3.1', 'USB 3.2', 'USB-C',
    ];

    // ══════════════════════════════════════════════════════════════════════
    // LIFECYCLE
    // ══════════════════════════════════════════════════════════════════════

    public function mount(): void
    {
        $this->autorizarTrabajo();
        $this->definirModoListadoPiezas();
        $this->setDefaultsEnForm();
    }

    private function autorizarTrabajo(): void
    {
        $user = auth()->user();
        $roleSlug = strtolower((string) ($user?->role?->slug ?? ''));

        abort_unless(
            $user?->tienePermiso('prep.equipos.ver') && in_array($roleSlug, ['lider', 'tecnico', 'gerente'], true),
            403
        );
    }

    private function definirModoListadoPiezas(): void
    {
        $user = auth()->user();
        $roleSlug = strtolower((string) ($user?->role?->slug ?? ''));

        $this->usaListadoPiezas = (bool) ($user?->tienePermiso('prep.equipos.editar'))
            && in_array($roleSlug, ['lider', 'gerente'], true);
    }

    private function setDefaultsEnForm(): void
    {
        $f = $this->form;
        $f->estatus_area = 'EN_PROCESO';
        $f->almacenamiento_secundario_capacidad = $f->almacenamiento_secundario_capacidad ?: 'N/A';
        $f->almacenamiento_secundario_tipo = $f->almacenamiento_secundario_tipo ?: 'N/A';
        $f->teclado_idioma = $f->teclado_idioma ?: 'N/A';
        $f->bateria_tiene = $f->bateria_tiene ?? true;
        $f->bateria2_tiene = $f->bateria2_tiene ?? false;
        $f->ethernet_tiene = (bool) ($f->ethernet_tiene ?? false);
        $f->ethernet_es_gigabit = (bool) ($f->ethernet_es_gigabit ?? false);
        $f->puertos_usb ??= [];
        $f->puertos_video ??= [];
        $f->lectores ??= [];
        $f->slots_almacenamiento ??= [];
        $f->monitor_entradas_rows ??= [];
        $f->gpu_integrada_tiene = (bool) ($f->gpu_integrada_tiene ?? false);
        $f->gpu_dedicada_tiene = (bool) ($f->gpu_dedicada_tiene ?? false);
        $f->gpu_integrada_vram_unidad = $f->gpu_integrada_vram_unidad ?: 'GB';
        $f->gpu_dedicada_vram_unidad = $f->gpu_dedicada_vram_unidad ?: 'GB';
        $f->monitor_incluido = $f->monitor_incluido ?: 'NO';
    }

    // ══════════════════════════════════════════════════════════════════════
    // COMPUTED
    // ══════════════════════════════════════════════════════════════════════

    #[Computed]
    public function asignaciones()
    {
        $asignaciones = Asignacion::with(['loteModelo.lote', 'equipos'])
            ->delTecnico(Auth::id())
            ->whereIn('estatus', [Asignacion::PENDIENTE, Asignacion::EN_PROCESO])
            ->orderByDesc('fecha_asignacion')
            ->get();

        return $asignaciones->filter(function ($asig) {
            // Auto-completar si ya alcanzó el 100% y excluirla de la vista de activas
            if ($asig->revisarYCompletar()) {
                return false;
            }

            return true;
        })->values();
    }

    #[Computed]
    public function estadisticasMes()
    {
        $periodo = now()->format('Y-m');
        $puntos = PuntoTecnico::where('tecnico_id', Auth::id())
            ->where('periodo', $periodo)->get();

        return [
            'total' => $puntos->count(),
            'calidad' => $puntos->where('rol_en_equipo', PuntoTecnico::COMPLETO)->count(),
            'piezas' => $puntos->where('rol_en_equipo', PuntoTecnico::PIEZA_PENDIENTE)->count(),
            'termino_pieza' => $puntos->where('rol_en_equipo', PuntoTecnico::PIEZA_INSTALADA)->count(),
            'garantia' => $puntos->where('rol_en_equipo', PuntoTecnico::GARANTIA)->count(),
            'despiece' => $puntos->where('rol_en_equipo', PuntoTecnico::DESPIECE)->count(),
            'puntos' => round($puntos->where('estatus', PuntoTecnico::ESTATUS_APROBADO)->sum('puntos_final'), 2),
            'puntos_en_revision' => round($puntos->where('estatus', PuntoTecnico::ESTATUS_EN_REVISION)->sum('puntos_final'), 2),
        ];
    }

    #[Computed]
    public function asignacionActual(): ?Asignacion
    {
        if (! $this->asignacionId) {
            return null;
        }

        return Asignacion::with(['loteModelo.lote', 'equipos.equipo'])->find($this->asignacionId);
    }

    #[Computed]
    public function solicitudesPieza()
    {
        return SolicitudPieza::where('reasignado_a_id', Auth::id())
            ->where('estatus', SolicitudPieza::SURTIDA_INVENTARIO)
            ->with(['equipo', 'catalogoPieza', 'inventarioPieza.almacen'])
            ->orderBy('reasignada_en', 'desc')
            ->get();
    }

    #[Computed]
    public function solicitudesPiezaAgrupadas()
    {
        return $this->solicitudesPieza->groupBy(fn ($s) => $s->equipo_id ?: ('ae_'.$s->asignacion_equipo_id));
    }

    #[Computed]
    public function solicitudPiezaActual(): ?SolicitudPieza
    {
        if (! $this->solicitudPiezaId) {
            return null;
        }

        return SolicitudPieza::with(['equipo', 'catalogoPieza', 'inventarioPieza.almacen'])->find($this->solicitudPiezaId);
    }

    #[Computed]
    public function solicitudesPaqueteActual()
    {
        if ($this->piezaEquipoId) {
            return SolicitudPieza::where('equipo_id', $this->piezaEquipoId)
                ->where('reasignado_a_id', Auth::id())
                ->where('estatus', SolicitudPieza::SURTIDA_INVENTARIO)
                ->with(['equipo', 'catalogoPieza', 'inventarioPieza.almacen'])
                ->orderBy('id')
                ->get();
        }

        return $this->solicitudPiezaActual ? collect([$this->solicitudPiezaActual]) : collect();
    }

    #[Computed]
    public function catalogoPiezas()
    {
        // No devolver nada si no hay filtro activo (evita listar todo el catálogo)
        if (empty($this->filtroCategoriaPieza) && mb_strlen(trim($this->busquedaPieza)) < 2) {
            return collect();
        }

        return CatalogoPieza::activos()
            ->select(['id', 'nombre', 'categoria', 'especificacion'])
            ->withSum('inventarioDisponible as stock_disponible', 'cantidad_disponible')
            ->when($this->filtroCategoriaPieza, fn ($q) => $q->where('categoria', $this->filtroCategoriaPieza)
            )
            ->when($this->busquedaPieza, fn ($q) => $q->where('nombre', 'like', '%'.$this->busquedaPieza.'%')
            )
            ->orderBy('nombre')
            ->get();
    }

    #[Computed]
    public function categoriasDisponibles()
    {
        return CatalogoPieza::activos()
            ->select('categoria')
            ->distinct()
            ->orderBy('categoria')
            ->pluck('categoria');
    }

    #[Computed]
    public function categoriasParaSolicitud()
    {
        return collect(CatalogoPieza::CATEGORIAS);
    }

    #[Computed]
    public function equipoActual(): ?AsignacionEquipo
    {
        if (! $this->asignacionEquipoId) {
            return null;
        }

        return AsignacionEquipo::with('equipo')->find($this->asignacionEquipoId);
    }

    public function getPantallaIntegradaProperty(): bool
    {
        return $this->isLaptopLikeTipo($this->form->tipo_equipo ?? null);
    }

    public function getPantallaExternaProperty(): bool
    {
        return $this->isPcLikeTipo($this->form->tipo_equipo ?? null);
    }

    // ══════════════════════════════════════════════════════════════════════
    // NAVEGACIÓN
    // ══════════════════════════════════════════════════════════════════════

    public function verEquipos(int $asignacionId): void
    {
        $this->autorizarTrabajo();

        $this->asignacionId = $asignacionId;
        $this->series = [''];
        $this->errorSerie = '';
        $this->error = '';
        $this->vista = 'equipos';
        unset($this->asignacionActual);
    }

    public function verCaracteristicas(int $asignacionEquipoId): void
    {
        $this->autorizarTrabajo();

        $ae = AsignacionEquipo::with('equipo')->find($asignacionEquipoId);
        $equipo = $ae?->equipo;
        if (! $equipo) {
            return;
        }

        $this->asignacionEquipoId = $asignacionEquipoId;
        $this->equipoTerminado = $ae->camino !== AsignacionEquipo::EN_PROCESO;

        // ── Plantillas ────────────────────────────────────────────────────────
        $this->tieneEquiposPrevios = \App\Models\Equipo::where('registrado_por_user_id', Auth::id())
            ->where('id', '!=', $equipo->id)
            ->exists();
        
        if ($equipo->lote_modelo_id) {
            $this->opcionesPlantilla = \App\Models\Equipo::where('registrado_por_user_id', Auth::id())
                ->where('lote_modelo_id', $equipo->lote_modelo_id)
                ->where('id', '!=', $equipo->id)
                ->orderBy('id', 'desc')
                ->get(['id', 'numero_serie', 'marca', 'modelo'])
                ->toArray();
        }

        // ── Reset COMPLETO antes de cargar el nuevo equipo ────────────────
        // Evita que datos del equipo anterior persistan en pantalla
        $this->resetFormParaEquipo();

        // Cargar datos del equipo en el form (columnas de la tabla equipos)
        $this->form->fillFromModel($equipo);

        // Pre-llenar campos de solo lectura
        $this->form->numero_serie = $equipo->numero_serie;
        $this->form->marca = $equipo->marca;
        $this->form->modelo = $equipo->modelo;
        $this->form->lote_modelo_id = $equipo->lote_modelo_id;

        // Reconstruir filas UI (puertos, lectores, slots) desde columnas DB
        $this->reconstructUiArraysFromModel($equipo);

        // Reconstruir checks de detalles desde texto guardado en DB
        $est = $this->parseChecksText((string) ($equipo->detalles_esteticos ?? ''));
        $this->form->detalles_esteticos_checks = $est['checks'];
        $this->form->detalles_esteticos_otro = $est['otro'];

        $fun = $this->parseChecksText((string) ($equipo->detalles_funcionamiento ?? ''));
        $this->form->detalles_funcionamiento_checks = $fun['checks'];
        $this->form->detalles_funcionamiento_otro = $fun['otro'];

        // Cargar GPU desde equipo_gpus
        $gpuInt = EquipoGpu::where('equipo_id', $equipo->id)->where('tipo', 'INTEGRADA')->first();
        $gpuDed = EquipoGpu::where('equipo_id', $equipo->id)->where('tipo', 'DEDICADA')->first();

        $this->form->gpu_integrada_tiene = (bool) $gpuInt;
        $this->form->gpu_integrada_marca = $gpuInt?->marca;
        $this->form->gpu_integrada_modelo = $gpuInt?->modelo;
        $this->form->gpu_integrada_vram = $gpuInt?->vram;
        $this->form->gpu_integrada_vram_unidad = $gpuInt?->vram_unidad ?: 'GB';

        $this->form->gpu_dedicada_tiene = (bool) $gpuDed;
        $this->form->gpu_dedicada_marca = $gpuDed?->marca;
        $this->form->gpu_dedicada_modelo = $gpuDed?->modelo;
        $this->form->gpu_dedicada_vram = $gpuDed?->vram;
        $this->form->gpu_dedicada_vram_unidad = $gpuDed?->vram_unidad ?: 'GB';

        // Cargar batería
        $baterias = EquipoBateria::where('equipo_id', $equipo->id)->get();
        $bat1 = $baterias->first();
        $bat2 = $baterias->skip(1)->first();
        $this->form->bateria_tiene = $bat1 ? true : (bool) $equipo->bateria_tiene;
        $this->form->bateria1_tipo = $bat1?->tipo;
        $this->form->bateria1_salud = $bat1?->salud_percent;
        $this->form->bateria2_tiene = (bool) $bat2;
        $this->form->bateria2_tipo = $bat2?->tipo;
        $this->form->bateria2_salud = $bat2?->salud_percent;

        // Cargar monitor (los campos ya están en null por resetFormParaEquipo)
        $monitor = EquipoMonitor::where('equipo_id', $equipo->id)->first();
        if ($monitor) {
            $this->form->monitor_incluido = $monitor->incluido ? 'SI' : 'NO';
            $this->form->monitor_pulgadas = $monitor->pulgadas;
            $this->form->monitor_resolucion = $monitor->resolucion;
            $this->form->pantalla_pulgadas = $monitor->pulgadas;
            $this->form->pantalla_resolucion = $monitor->resolucion;
            $this->form->pantalla_es_touch = (bool) $monitor->es_touch;
            // Reconstruir filas de entradas del monitor
            $this->form->monitor_entradas_rows = $this->reconstructMonitorEntradas($monitor);
        }

        $this->setDefaultsEnForm();

        // Reconstruir ram_sin_slots (campo UI puro, no existe en DB)
        // Debe ser true solo cuando la RAM es soldada y no hay slots físicos
        $this->form->ram_sin_slots = (bool) $this->form->ram_es_soldada
            && ($this->form->ram_slots_totales === '0' || $this->form->ram_slots_totales === 0);

        $this->error = '';
        $this->vista = 'caracteristicas';
        unset($this->equipoActual);
    }

    public function aplicarPlantilla(): void
    {
        if (empty($this->equipoPlantillaId) || ! $this->asignacionEquipoId) {
            return;
        }

        $ae = AsignacionEquipo::with('equipo')->find($this->asignacionEquipoId);
        $equipoOriginal = $ae?->equipo;

        if (! $equipoOriginal) {
            return;
        }

        $ultimoEquipo = null;

        if ($this->equipoPlantillaId === 'ultimo') {
            $ultimoEquipo = Equipo::where('registrado_por_user_id', Auth::id())
                ->where('id', '!=', $equipoOriginal->id)
                ->latest('id')
                ->first();
        } else {
            $ultimoEquipo = Equipo::where('registrado_por_user_id', Auth::id())
                ->find($this->equipoPlantillaId);
        }

        if (! $ultimoEquipo) {
            $this->dispatch('toast', type: 'error', message: 'No se encontró el equipo seleccionado.');
            $this->equipoPlantillaId = '';
            return;
        }

        // Respaldar campos únicos del equipo actual que NO deben sobrescribirse
        $snapshotActual = $this->form->all();

        // Llenamos el form con la plantilla
        $this->form->fillFromModel($ultimoEquipo);
        
        // Restauramos los valores específicos del equipo editado
        $this->form->numero_serie = $snapshotActual['numero_serie'] ?? '';
        $this->form->lote_id = $snapshotActual['lote_id'] ?? null;
        $this->form->lote_modelo_id = $snapshotActual['lote_modelo_id'] ?? null;
        $this->form->catalogo_equipo_id = $snapshotActual['catalogo_equipo_id'] ?? null;
        $this->form->marca = $snapshotActual['marca'] ?? '';
        $this->form->modelo = $snapshotActual['modelo'] ?? '';
        $this->form->proveedor_id = $snapshotActual['proveedor_id'] ?? null;
        $this->form->estatus_area = $snapshotActual['estatus_area'] ?? '';

        // Reconstruir filas UI (puertos, lectores, slots) desde la plantilla
        $this->reconstructUiArraysFromModel($ultimoEquipo);

        // Reconstruir checks de detalles
        $est = $this->parseChecksText((string) ($ultimoEquipo->detalles_esteticos ?? ''));
        $this->form->detalles_esteticos_checks = $est['checks'];
        $this->form->detalles_esteticos_otro = $est['otro'];

        $fun = $this->parseChecksText((string) ($ultimoEquipo->detalles_funcionamiento ?? ''));
        $this->form->detalles_funcionamiento_checks = $fun['checks'];
        $this->form->detalles_funcionamiento_otro = $fun['otro'];

        // Cargar GPU
        $gpuInt = EquipoGpu::where('equipo_id', $ultimoEquipo->id)->where('tipo', 'INTEGRADA')->first();
        $gpuDed = EquipoGpu::where('equipo_id', $ultimoEquipo->id)->where('tipo', 'DEDICADA')->first();

        $this->form->gpu_integrada_tiene = (bool) $gpuInt;
        $this->form->gpu_integrada_marca = $gpuInt?->marca;
        $this->form->gpu_integrada_modelo = $gpuInt?->modelo;
        $this->form->gpu_integrada_vram = $gpuInt?->vram;
        $this->form->gpu_integrada_vram_unidad = $gpuInt?->vram_unidad ?: 'GB';

        $this->form->gpu_dedicada_tiene = (bool) $gpuDed;
        $this->form->gpu_dedicada_marca = $gpuDed?->marca;
        $this->form->gpu_dedicada_modelo = $gpuDed?->modelo;
        $this->form->gpu_dedicada_vram = $gpuDed?->vram;
        $this->form->gpu_dedicada_vram_unidad = $gpuDed?->vram_unidad ?: 'GB';

        // Cargar batería
        $baterias = EquipoBateria::where('equipo_id', $ultimoEquipo->id)->get();
        $bat1 = $baterias->first();
        $bat2 = $baterias->skip(1)->first();
        $this->form->bateria_tiene = $bat1 ? true : (bool) $ultimoEquipo->bateria_tiene;
        $this->form->bateria1_tipo = $bat1?->tipo;
        $this->form->bateria1_salud = $bat1?->salud_percent;
        $this->form->bateria2_tiene = (bool) $bat2;
        $this->form->bateria2_tipo = $bat2?->tipo;
        $this->form->bateria2_salud = $bat2?->salud_percent;

        // Cargar monitor
        $monitor = EquipoMonitor::where('equipo_id', $ultimoEquipo->id)->first();
        if ($monitor) {
            $this->form->monitor_incluido = $monitor->incluido ? 'SI' : 'NO';
            $this->form->monitor_pulgadas = $monitor->pulgadas;
            $this->form->monitor_resolucion = $monitor->resolucion;
            $this->form->pantalla_pulgadas = $monitor->pulgadas;
            $this->form->pantalla_resolucion = $monitor->resolucion;
            $this->form->pantalla_es_touch = (bool) $monitor->es_touch;
            $this->form->monitor_entradas_rows = $this->reconstructMonitorEntradas($monitor);
        } else {
            $this->form->monitor_incluido = 'NO';
            $this->form->monitor_pulgadas = null;
            $this->form->monitor_resolucion = null;
            $this->form->pantalla_pulgadas = null;
            $this->form->pantalla_resolucion = null;
            $this->form->pantalla_es_touch = false;
            $this->form->monitor_entradas_rows = [];
        }

        $this->setDefaultsEnForm();

        $this->form->ram_sin_slots = (bool) $this->form->ram_es_soldada
            && ($this->form->ram_slots_totales === '0' || $this->form->ram_slots_totales === 0);

        $this->dispatch('toast', type: 'success', message: 'Características rellenadas desde la plantilla.');
        $this->equipoPlantillaId = ''; // Reset the dropdown
    }

    public function verTerminar(int $asignacionEquipoId): void
    {
        $this->autorizarTrabajo();

        // Auto-guardar características si venimos de esa vista con el mismo equipo
        if ($this->vista === 'caracteristicas' && $this->asignacionEquipoId === $asignacionEquipoId) {
            $this->guardarAvanceSilencioso();
        }

        $this->asignacionEquipoId = $asignacionEquipoId;
        $this->camino = 'COMPLETADO';
        $this->notasTerminar = '';
        $this->catalogoPiezaId = null;
        $this->cantidadPieza = 1;
        $this->busquedaPieza = '';
        $this->filtroCategoriaPieza = '';
        $this->descripcionPiezaLibre = '';
        $this->fuentePieza = 'stock';
        $this->categoriaPiezaLibre = '';
        $this->requiereCableBateria = false;
        $this->piezasSolicitadas = [];
        $this->error = '';
        $this->vista = 'terminar';
    }

    public function cambiarFuentePieza(string $fuente): void
    {
        $this->fuentePieza = $fuente;
        $this->catalogoPiezaId = null;
        $this->busquedaPieza = '';
        $this->filtroCategoriaPieza = '';
        $this->categoriaPiezaLibre = '';
        $this->descripcionPiezaLibre = '';
        $this->cantidadPieza = 1;
        $this->requiereCableBateria = false;
        $this->error = '';
    }

    public function agregarPiezaALista(): void
    {
        $this->error = '';

        $item = $this->construirItemPiezaActual();
        if (! $item) {
            return;
        }

        if ($item['modo'] === 'catalogo') {
            foreach ($this->piezasSolicitadas as $idx => $existente) {
                if (($existente['catalogo_pieza_id'] ?? null) === $item['catalogo_pieza_id']) {
                    $this->piezasSolicitadas[$idx]['cantidad'] = min(99, (int) $existente['cantidad'] + $item['cantidad']);
                    $this->limpiarSelectorPiezaActual();
                    $this->dispatch('toast', type: 'info', message: 'Cantidad sumada a la pieza ya listada.');

                    return;
                }
            }
        }

        $this->piezasSolicitadas[] = $item;
        $this->limpiarSelectorPiezaActual();
    }

    public function quitarPiezaDeLista(int $index): void
    {
        unset($this->piezasSolicitadas[$index]);
        $this->piezasSolicitadas = array_values($this->piezasSolicitadas);
    }

    private function construirItemPiezaActual(): ?array
    {
        $cantidad = (int) $this->cantidadPieza;
        if ($cantidad < 1 || $cantidad > 99) {
            $this->error = 'La cantidad debe ser entre 1 y 99.';

            return null;
        }

        if ($this->fuentePieza === 'stock') {
            if (! $this->catalogoPiezaId) {
                $this->error = 'Selecciona una pieza del catálogo.';

                return null;
            }

            $pieza = CatalogoPieza::find($this->catalogoPiezaId);
            if (! $pieza) {
                $this->error = 'La pieza seleccionada no existe en el catálogo.';

                return null;
            }

            return [
                'modo' => 'catalogo',
                'catalogo_pieza_id' => $pieza->id,
                'nombre' => $pieza->nombre,
                'categoria' => $pieza->categoria,
                'especificacion' => $pieza->especificacion,
                'detalle_libre' => null,
                'cantidad' => $cantidad,
                'requiere_cable_bateria' => (bool) ($pieza->categoria === 'Batería' && $this->requiereCableBateria),
                'stock_disponible' => $pieza->stockDisponible(),
            ];
        }

        $cat = trim($this->categoriaPiezaLibre);
        if ($cat === '') {
            $this->error = 'Indica la categoría de la pieza que se necesita.';

            return null;
        }

        $detalle = trim($this->descripcionPiezaLibre) ?: null;

        return [
            'modo' => 'libre',
            'catalogo_pieza_id' => null,
            'nombre' => SolicitudPieza::formatearDescripcionSolicitada($cat, $detalle) ?? $cat,
            'categoria' => $cat,
            'especificacion' => $detalle,
            'detalle_libre' => $detalle,
            'cantidad' => $cantidad,
            'requiere_cable_bateria' => (bool) ($cat === 'Batería' && $this->requiereCableBateria),
            'stock_disponible' => 0,
        ];
    }

    private function limpiarSelectorPiezaActual(): void
    {
        $this->catalogoPiezaId = null;
        $this->busquedaPieza = '';
        $this->filtroCategoriaPieza = '';
        $this->categoriaPiezaLibre = '';
        $this->descripcionPiezaLibre = '';
        $this->cantidadPieza = 1;
        $this->requiereCableBateria = false;
    }

    public function abrirModalEliminar(int $asignacionEquipoId): void
    {
        $this->eliminarAeId = $asignacionEquipoId;
        $this->modalEliminar = true;
    }

    public function iniciarEquipoPendiente(int $asignacionEquipoId): void
    {
        $this->autorizarTrabajo();

        $ae = AsignacionEquipo::with('equipo')->find($asignacionEquipoId);

        if (! $ae || ! in_array($ae->camino, [AsignacionEquipo::PENDIENTE, AsignacionEquipo::PRE_ASIGNADO])) {
            return;
        }

        // Verificar que la asignación pertenece al técnico autenticado
        $asignacion = $ae->asignacion;
        if (! $asignacion || $asignacion->tecnico_id !== Auth::id()) {
            return;
        }

        if (! $ae->equipo || ! $ae->equipo->tieneNumeroSerie()) {
            $this->dispatch('toast', type: 'error', message: 'Este equipo es de lote ciego sin serie capturada. Escanea su número de serie físico en la caja de "Iniciar equipos" arriba.');

            return;
        }

        DB::transaction(function () use ($ae) {
            $ae->update([
                'camino' => AsignacionEquipo::EN_PROCESO,
                'inicio_en' => now(),
            ]);
            $ae->equipo?->update(['estatus_area' => Equipo::AREA_EN_PROCESO]);
        });

        unset($this->asignacionActual, $this->asignaciones);
        $this->dispatch('toast', type: 'success', message: 'Equipo iniciado. Ya puedes registrar sus características.');
    }

    public function eliminarAsignacionEquipo(int $asignacionEquipoId): void
    {
        $this->autorizarTrabajo();

        $ae = AsignacionEquipo::with(['equipo', 'solicitudesPiezas'])->find($asignacionEquipoId);

        if (! $ae || ! in_array($ae->camino, [AsignacionEquipo::PENDIENTE, AsignacionEquipo::PRE_ASIGNADO, AsignacionEquipo::EN_PROCESO])) {
            $this->dispatch('toast', type: 'error', message: 'Solo se pueden eliminar registros activos.');

            return;
        }

        $equipo = $ae->equipo;

        try {
            DB::transaction(function () use ($ae) {
                // Liberar cualquier reserva de inventario (APARTADA, COMPRADA o SURTIDA_INVENTARIO)
                SolicitudPieza::liberarReservasDeEquipo((int) $ae->equipo_id, (int) $ae->id);

                \App\Models\PuntoTecnico::where('asignacion_equipo_id', $ae->id)->delete();
                \App\Models\SolicitudPieza::where('asignacion_equipo_id', $ae->id)->delete();

                $equipo = $ae->equipo;

                if ($ae->pre_asignado) {
                    // Equipo con serie pre-asignada: resetear sin borrar el equipo ni el AE.
                    // El técnico lo verá de nuevo como "Por iniciar".
                    $ae->update([
                        'camino' => AsignacionEquipo::PENDIENTE,
                        'inicio_en' => null,
                        'fin_en' => null,
                        'notas' => null,
                    ]);

                    if ($equipo) {
                        // Borrar datos relacionados (no cascadean al no eliminar el equipo)
                        \App\Models\EquipoBateria::where('equipo_id', $equipo->id)->delete();
                        \App\Models\EquipoMonitor::where('equipo_id', $equipo->id)->delete();
                        \App\Models\EquipoGpu::where('equipo_id', $equipo->id)->delete();

                        // Limpiar todas las características del equipo
                        $equipo->update($this->camposCaracteristicasVacios() + [
                            'estatus_area' => Equipo::AREA_ASIGNADO,
                        ]);
                    }
                } else {
                    // Equipo escaneado manualmente: borrado lógico
                    $ae->delete();

                    if ($equipo) {
                        if (! $equipo->trashed()) {
                            $traceService = app(\App\Services\EquipoTraceService::class);
                            $traceService->registrarAuditoria($equipo, 'ENVIADO_A_PAPELERA', 'Eliminación manual desde Mi Trabajo');
                        }
                        $equipo->delete();
                    }
                }
            });
        } catch (\Throwable $e) {
            throw $e;
        }

        $this->modalEliminar = false;
        $this->eliminarAeId = null;
        unset($this->asignaciones, $this->asignacionActual);

        $mensaje = $ae->pre_asignado
            ? 'Registro borrado. El equipo sigue en tu lista para que lo inicies de nuevo.'
            : 'Registro eliminado. El cupo sigue disponible en la asignación.';
        $this->dispatch('toast', type: 'success', message: $mensaje);
    }

    private function camposCaracteristicasVacios(): array
    {
        return [
            'tipo_equipo' => null, 'sistema_operativo' => null, 'area_tienda' => null,
            'procesador_modelo' => null, 'procesador_frecuencia' => null,
            'procesador_generacion' => null, 'procesador_nucleos' => null,
            'ram_total' => null, 'ram_tipo' => null, 'ram_es_soldada' => false,
            'ram_slots_totales' => null, 'ram_expansion_max' => null, 'ram_cantidad_soldada' => null,
            'almacenamiento_principal_capacidad' => null, 'almacenamiento_principal_tipo' => null,
            'almacenamiento_secundario_capacidad' => 'N/A', 'almacenamiento_secundario_tipo' => 'N/A',
            'slots_alm_ssd' => null, 'slots_alm_m2' => null, 'slots_alm_m2_micro' => null,
            'slots_alm_hdd' => null, 'slots_alm_msata' => null,
            'ethernet_tiene' => false, 'ethernet_es_gigabit' => false,
            'puertos_conectividad' => null, 'dispositivos_entrada' => null,
            'puertos_hdmi' => null, 'puertos_mini_hdmi' => null, 'puertos_vga' => null,
            'puertos_dvi' => null, 'puertos_displayport' => null, 'puertos_mini_dp' => null,
            'puertos_usb_2' => null, 'puertos_usb_30' => null, 'puertos_usb_31' => null,
            'puertos_usb_32' => null, 'puertos_usb_c' => null,
            'lectores_sd' => null, 'lectores_microsd' => null, 'lectores_sc' => null,
            'lectores_esata' => null, 'lectores_sim' => null,
            'bateria_tiene' => false, 'teclado_idioma' => 'N/A',
            'notas_generales' => null, 'detalles_esteticos' => null, 'detalles_funcionamiento' => null,
        ];
    }

    public function volverALista(): void
    {
        $this->vista = 'lista';
        $this->asignacionId = null;
        $this->asignacionEquipoId = null;
        $this->error = '';
        $this->busquedaSerie = '';
        unset($this->asignaciones, $this->asignacionActual);
    }

    public function volverAEquipos(): void
    {
        $this->vista = 'equipos';
        $this->asignacionEquipoId = null;
        $this->error = '';
        $this->requiereCableBateria = false;
        unset($this->asignacionActual, $this->asignaciones);
    }

    public function volverACaracteristicas(): void
    {
        $this->vista = 'caracteristicas';
        $this->error = '';
    }

    public function verConfirmarPieza(int $solicitudId): void
    {
        $this->autorizarTrabajo();

        $solicitud = SolicitudPieza::where('id', $solicitudId)
            ->where('reasignado_a_id', Auth::id())
            ->where('estatus', SolicitudPieza::SURTIDA_INVENTARIO)
            ->first();

        if (! $solicitud) {
            return;
        }

        $this->solicitudPiezaId = $solicitudId;
        $this->piezaEquipoId = $solicitud->equipo_id ?: null;
        $this->piezasFallidasIds = [];
        $this->error = '';
        $this->vista = 'confirmar_pieza';
        unset($this->solicitudPiezaActual, $this->solicitudesPieza, $this->solicitudesPaqueteActual);
    }

    public function verConfirmarPaqueteEquipo(int $equipoId): void
    {
        $this->autorizarTrabajo();

        $primera = SolicitudPieza::where('equipo_id', $equipoId)
            ->where('reasignado_a_id', Auth::id())
            ->where('estatus', SolicitudPieza::SURTIDA_INVENTARIO)
            ->orderBy('id')
            ->first();

        if (! $primera) {
            return;
        }

        $this->solicitudPiezaId = $primera->id;
        $this->piezaEquipoId = $equipoId;
        $this->piezasFallidasIds = [];
        $this->error = '';
        $this->vista = 'confirmar_pieza';
        unset($this->solicitudPiezaActual, $this->solicitudesPieza, $this->solicitudesPaqueteActual);
    }

    public function iniciarInstalacionPieza(): void
    {
        $this->autorizarTrabajo();

        if ($this->piezaEquipoId) {
            $iniciadas = SolicitudPieza::iniciarPaqueteEquipo($this->piezaEquipoId, Auth::id());
            if ($iniciadas === 0) {
                return;
            }
        } else {
            $solicitud = SolicitudPieza::where('id', $this->solicitudPiezaId)
                ->where('reasignado_a_id', Auth::id())
                ->where('estatus', SolicitudPieza::SURTIDA_INVENTARIO)
                ->whereNull('iniciada_instalacion_en')
                ->first();

            if (! $solicitud) {
                return;
            }

            $solicitud->update(['iniciada_instalacion_en' => now()]);
        }

        // Volver a la lista para que el técnico pueda trabajar en otros equipos
        $this->solicitudPiezaId = null;
        $this->piezaEquipoId = null;
        $this->piezasFallidasIds = [];
        $this->vista = 'lista';
        unset($this->solicitudPiezaActual, $this->solicitudesPieza, $this->solicitudesPaqueteActual);
        $this->dispatch('toast', type: 'success', message: 'Instalación iniciada. Cuando termines, vuelve aquí para confirmar el resultado.');
    }

    public function confirmarInstalacionPieza(bool $funciono): void
    {
        $this->autorizarTrabajo();

        $paquete = $this->solicitudesPaqueteActual;
        if ($paquete->isEmpty()) {
            return;
        }

        if ($paquete->contains(fn ($s) => ! $s->fueIniciada())) {
            $this->dispatch('toast', type: 'error', message: 'Debes iniciar la instalación antes de confirmar.');

            return;
        }

        try {
            if ($this->piezaEquipoId && $paquete->count() > 1) {
                $fallidas = $funciono ? [] : array_map('intval', $this->piezasFallidasIds);
                if (! $funciono && empty($fallidas)) {
                    $fallidas = $paquete->pluck('id')->all();
                }

                $res = SolicitudPieza::finalizarInstalacionPaquete($this->piezaEquipoId, Auth::id(), $fallidas, null);

                $mensaje = ($res['paso_a_calidad'] ?? false)
                    ? 'Todas las piezas quedaron instaladas. El equipo pasó a Calidad y se registraron tus puntos.'
                    : 'Confirmación registrada. Quedan '.$res['pendientes_restantes'].' pieza(s) pendiente(s) por resolver.';

                $this->dispatch('toast', type: ($res['paso_a_calidad'] ?? false) ? 'success' : 'warning', message: $mensaje);
            } else {
                $solicitud = $paquete->first();
                $solicitud->finalizarInstalacionPorTecnico(Auth::id(), $funciono, null);

                $pendientes = $solicitud->equipo_id
                    ? SolicitudPieza::where('equipo_id', $solicitud->equipo_id)->whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS)->count()
                    : 0;

                if ($funciono) {
                    $mensaje = $pendientes > 0
                        ? "Pieza confirmada. Aún quedan {$pendientes} pieza(s) pendiente(s) en este equipo antes de Calidad."
                        : 'Pieza instalada. El equipo pasó a Calidad y se registraron tus puntos.';
                } else {
                    $mensaje = 'La pieza no funcionó. El encargado recibirá una alerta para asignarte otra pieza.';
                }

                $this->dispatch('toast', type: $funciono ? 'success' : 'warning', message: $mensaje);
            }
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: 'Error: '.$e->getMessage());
        }

        $this->solicitudPiezaId = null;
        $this->piezaEquipoId = null;
        $this->piezasFallidasIds = [];
        $this->vista = 'lista';
        unset($this->solicitudesPieza, $this->solicitudPiezaActual, $this->solicitudesPaqueteActual);
    }

    public function volverDesdePieza(): void
    {
        $this->solicitudPiezaId = null;
        $this->piezaEquipoId = null;
        $this->piezasFallidasIds = [];
        $this->vista = 'lista';
        unset($this->solicitudesPieza, $this->solicitudPiezaActual, $this->solicitudesPaqueteActual);
    }

    // ══════════════════════════════════════════════════════════════════════
    // FASE 1: INICIAR EQUIPOS
    // ══════════════════════════════════════════════════════════════════════

    public function agregarSerie(): void
    {
        $this->series[] = '';
    }

    public function quitarSerie(int $index): void
    {
        if (count($this->series) > 1) {
            array_splice($this->series, $index, 1);
            $this->series = array_values($this->series);
        }
    }

    public function iniciarEquipos(): void
    {
        $this->autorizarTrabajo();

        $this->errorSerie = '';
        $asignacion = $this->asignacionActual;

        $seriesLimpias = array_values(array_filter(
            array_map('trim', $this->series), fn ($s) => $s !== ''
        ));

        if (empty($seriesLimpias)) {
            $this->errorSerie = 'Debes ingresar al menos un número de serie.';

            return;
        }

        $aeSinSerie = $asignacion->equipos()
            ->whereIn('camino', [AsignacionEquipo::PENDIENTE, AsignacionEquipo::PRE_ASIGNADO])
            ->whereHas('equipo', function ($q) {
                $q->whereNull('numero_serie')->orWhereRaw("TRIM(numero_serie) = ''");
            })
            ->get();

        $slotsLibres = max($asignacion->cantidad - $asignacion->equipos()->count(), 0);
        $disponibles = $slotsLibres + $aeSinSerie->count();

        if (count($seriesLimpias) > $disponibles) {
            $this->errorSerie = "Solo puedes iniciar {$disponibles} equipo(s) más en esta asignación.";

            return;
        }

        if (count($seriesLimpias) !== count(array_unique($seriesLimpias))) {
            $this->errorSerie = 'Hay números de serie duplicados en la lista.';

            return;
        }

        $loteModelo = $asignacion->loteModelo()->with(['lote', 'catalogoEquipo'])->first();
        $clasificacionLoteId = $loteModelo?->clasificacion_puntos_id 
            ?: $loteModelo?->catalogoEquipo?->clasificacion_puntos_id;

        if ($clasificacionLoteId && $loteModelo && ! $loteModelo->clasificacion_puntos_id) {
            $loteModelo->update(['clasificacion_puntos_id' => $clasificacionLoteId]);
        }
        $errores = [];

        $almacenPreparacion = Almacen::find(Almacen::PREPARACION);

        foreach ($seriesLimpias as $serie) {
            $yaEnEsta = AsignacionEquipo::where('asignacion_id', $asignacion->id)
                ->whereHas('equipo', fn ($q) => $q->where('numero_serie', $serie))
                ->exists();

            if ($yaEnEsta) {
                $errores[] = "{$serie}: ya fue escaneado.";

                continue;
            }

            $equipo = Equipo::withTrashed()->where('numero_serie', $serie)->first();

            if ($equipo) {
                if ($equipo->trashed()) {
                    $equipo->restore();
                    // Limpiar datos técnicos viejos al restaurarlo para que inicie limpio
                    $equipo->update($this->camposCaracteristicasVacios() + [
                        'notas_generales' => null,
                        'detalles_esteticos' => null,
                        'detalles_funcionamiento' => null,
                        'estatus_area' => Equipo::AREA_SIN_ASIGNAR,
                    ]);
                    \App\Models\EquipoBateria::where('equipo_id', $equipo->id)->delete();
                    \App\Models\EquipoMonitor::where('equipo_id', $equipo->id)->delete();
                    \App\Models\EquipoGpu::where('equipo_id', $equipo->id)->delete();
                }

                if ($equipo->lote_modelo_id !== $asignacion->lote_modelo_id) {
                    $errores[] = "{$serie}: pertenece a un modelo diferente.";

                    continue;
                }
                $enOtra = AsignacionEquipo::where('equipo_id', $equipo->id)
                    ->whereIn('camino', [AsignacionEquipo::PENDIENTE, AsignacionEquipo::PRE_ASIGNADO, AsignacionEquipo::EN_PROCESO])
                    ->whereHas('asignacion', fn ($q) => $q->where('id', '!=', $asignacion->id)
                        ->whereIn('estatus', [Asignacion::PENDIENTE, Asignacion::EN_PROCESO])
                    )->exists();
                    
                $estatusPermitidos = [Equipo::AREA_SIN_ASIGNAR, Equipo::AREA_EN_ESPERA, Equipo::AREA_ASIGNADO];
                $esInvalido = !in_array($equipo->estatus_area, $estatusPermitidos);

                if ($enOtra || $esInvalido) {
                    $this->dispatch('preguntar-gemelo', serie: $serie);
                    $errores[] = "{$serie}: Posible equipo gemelo (ya finalizado o en uso).";
                    continue;
                }

                // Si ya está en ESTA asignación con esta serie
                $aeEnEsta = AsignacionEquipo::where('equipo_id', $equipo->id)
                    ->where('asignacion_id', $asignacion->id)
                    ->first();

                if ($aeEnEsta) {
                    if ($aeEnEsta->camino === AsignacionEquipo::EN_PROCESO) {
                        $errores[] = "{$serie}: ya está en proceso.";
                        continue;
                    }
                    $aeEnEsta->update([
                        'camino' => AsignacionEquipo::EN_PROCESO,
                        'inicio_en' => now(),
                    ]);
                    $equipo->update([
                        'estatus_ciclo' => 'PREPARACION',
                        'estatus_area' => Equipo::AREA_EN_PROCESO,
                        'registrado_por_user_id' => Auth::id(),
                    ]);
                } else {
                    $aeReutilizar = $aeSinSerie->shift();
                    if ($aeReutilizar) {
                        $equipoViejo = $aeReutilizar->equipo;
                        $aeReutilizar->update([
                            'equipo_id' => $equipo->id,
                            'camino' => AsignacionEquipo::EN_PROCESO,
                            'inicio_en' => now(),
                        ]);
                        $equipo->update([
                            'estatus_ciclo' => 'PREPARACION',
                            'estatus_area' => Equipo::AREA_EN_PROCESO,
                            'registrado_por_user_id' => Auth::id(),
                        ]);
                        if ($equipoViejo && $equipoViejo->id !== $equipo->id && empty(trim((string) $equipoViejo->numero_serie))) {
                            $equipoViejo->delete();
                        }
                    } else {
                        AsignacionEquipo::create([
                            'asignacion_id' => $asignacion->id,
                            'equipo_id' => $equipo->id,
                            'inicio_en' => now(),
                            'camino' => AsignacionEquipo::EN_PROCESO,
                        ]);
                        $equipo->update([
                            'estatus_ciclo' => 'PREPARACION',
                            'estatus_area' => Equipo::AREA_EN_PROCESO,
                            'registrado_por_user_id' => Auth::id(),
                        ]);
                    }
                }
            } else {
                // NO existe equipo con esta serie en la BD.
                // 1) ¿Hay un AsignacionEquipo en esta asignación esperando serie?
                $aeReutilizar = $aeSinSerie->shift();

                if ($aeReutilizar && $aeReutilizar->equipo && empty(trim((string) $aeReutilizar->equipo->numero_serie))) {
                    $equipo = $aeReutilizar->equipo;
                    $equipo->update([
                        'numero_serie' => $serie,
                        'estatus_ciclo' => 'PREPARACION',
                        'estatus_area' => Equipo::AREA_EN_PROCESO,
                        'registrado_por_user_id' => Auth::id(),
                    ]);
                    $aeReutilizar->update([
                        'camino' => AsignacionEquipo::EN_PROCESO,
                        'inicio_en' => now(),
                    ]);
                } else {
                    // 2) ¿Hay algún equipo en el lote en SIN_ASIGNAR con serie NULL libre?
                    $equipoLoteSinSerie = Equipo::where('lote_modelo_id', $asignacion->lote_modelo_id)
                        ->whereNull('deleted_at')
                        ->where('estatus_area', Equipo::AREA_SIN_ASIGNAR)
                        ->where(function ($q) {
                            $q->whereNull('numero_serie')->orWhereRaw("TRIM(numero_serie) = ''");
                        })
                        ->first();

                    if ($equipoLoteSinSerie) {
                        $equipo = $equipoLoteSinSerie;
                        $equipo->update([
                            'numero_serie' => $serie,
                            'estatus_ciclo' => 'PREPARACION',
                            'estatus_area' => Equipo::AREA_EN_PROCESO,
                            'registrado_por_user_id' => Auth::id(),
                        ]);
                        AsignacionEquipo::create([
                            'asignacion_id' => $asignacion->id,
                            'equipo_id' => $equipo->id,
                            'inicio_en' => now(),
                            'camino' => AsignacionEquipo::EN_PROCESO,
                        ]);
                    } else {
                        // 3) Solo crear nuevo si el lote aún tiene cupo no registrado
                        $registradosTotal = Equipo::where('lote_modelo_id', $asignacion->lote_modelo_id)->whereNull('deleted_at')->count();
                        $cantidadRecibidaLote = (int) ($loteModelo->cantidad_recibida ?? 0);

                        if ($registradosTotal >= $cantidadRecibidaLote) {
                            $errores[] = "{$serie}: El lote ya tiene todos sus equipos registrados ({$registradosTotal} de {$cantidadRecibidaLote}). No se pueden agregar más.";
                            continue;
                        }

                        $equipo = Equipo::create([
                            'numero_serie' => $serie,
                            'lote_modelo_id' => $asignacion->lote_modelo_id,
                            'catalogo_equipo_id' => $loteModelo?->catalogo_equipo_id,
                            'clasificacion_puntos_id' => $clasificacionLoteId,
                            'marca' => $loteModelo->marca ?? null,
                            'modelo' => $loteModelo->modelo ?? '',
                            'estatus_ciclo' => 'PREPARACION',
                            'estatus_area' => 'EN_PROCESO',
                            'registrado_por_user_id' => Auth::id(),
                            'proveedor_id' => $loteModelo->lote->proveedor_id ?? null,
                            'almacen_id' => Almacen::PREPARACION,
                            'sucursal_id' => Auth::user()->sucursal_id ?? 1,
                        ]);

                        if ($almacenPreparacion) {
                            app(EquipoMovimientoService::class)->abrirEstanciaInicial(
                                $equipo,
                                $almacenPreparacion,
                                'ALTA_MANUAL',
                                'Alta desde Mi Trabajo al iniciar equipo'
                            );
                        }

                        AsignacionEquipo::create([
                            'asignacion_id' => $asignacion->id,
                            'equipo_id' => $equipo->id,
                            'inicio_en' => now(),
                            'camino' => AsignacionEquipo::EN_PROCESO,
                        ]);
                    }
                }
            }

            if ($equipo && ! $equipo->clasificacion_puntos_id && $clasificacionLoteId) {
                $equipo->update(['clasificacion_puntos_id' => $clasificacionLoteId]);
            }
        }

        $asignacion->update(['estatus' => Asignacion::EN_PROCESO]);

        if (! empty($errores)) {
            $this->errorSerie = implode(' | ', $errores);
        } else {
            $this->series = [''];
            $this->dispatch('toast', type: 'success', message: count($seriesLimpias).' equipo(s) iniciado(s).');
        }

        unset($this->asignacionActual);
    }

    // ══════════════════════════════════════════════════════════════════════
    // FASE 2: GUARDAR CARACTERÍSTICAS (BORRADOR)
    // ══════════════════════════════════════════════════════════════════════

    public function guardarAvance(): void
    {
        $this->autorizarTrabajo();
        $this->ejecutarGuardadoCaracteristicas();
        $this->dispatch('toast', type: 'success', title: 'Avance guardado', message: 'Los datos del equipo se guardaron.');
    }

    private function guardarAvanceSilencioso(): void
    {
        $this->ejecutarGuardadoCaracteristicas();
    }

    private function ejecutarGuardadoCaracteristicas(): void
    {
        $ae = $this->equipoActual;
        $equipo = $ae?->equipo;
        if (! $equipo) {
            return;
        }

        try {
            $f = $this->form;

            // Pre-procesamiento igual que RegistrarEquipo
            $f->detalles_esteticos = $this->buildChecksText($f->detalles_esteticos_checks ?? [], $f->detalles_esteticos_otro);
            $f->detalles_funcionamiento = $this->buildChecksText($f->detalles_funcionamiento_checks ?? [], $f->detalles_funcionamiento_otro);
            $f->puertos_conectividad = $this->truncate($f->puertos_conectividad, 255);
            $f->dispositivos_entrada = $this->truncate($f->dispositivos_entrada, 255);

            $this->mapSlotsToDbColumns();
            $this->applyAggregatesToEquipoColumns();

            DB::transaction(function () use ($equipo) {
                $f = $this->form;

                $data = [
                    'numero_serie' => ! empty(trim((string) $f->numero_serie)) ? strtoupper(trim((string) $f->numero_serie)) : $equipo->numero_serie,
                    'tipo_equipo' => $f->tipo_equipo ?: null,
                    'sistema_operativo' => $f->sistema_operativo ?: null,
                    'area_tienda' => $f->area_tienda ?: null,
                    'procesador_modelo' => $f->procesador_modelo ?: null,
                    'procesador_frecuencia' => $f->procesador_frecuencia ?: null,
                    'procesador_generacion' => $f->procesador_generacion ?: null,
                    'procesador_nucleos' => $f->procesador_nucleos ?: null,
                    'ram_total' => $f->ram_total ?: null,
                    'ram_tipo' => $f->ram_tipo ?: null,
                    'ram_es_soldada' => (bool) $f->ram_es_soldada,
                    'ram_slots_totales' => $f->ram_slots_totales ?: null,
                    'ram_expansion_max' => $f->ram_expansion_max ?: null,
                    'ram_cantidad_soldada' => $f->ram_cantidad_soldada ?: null,
                    'almacenamiento_principal_capacidad' => $f->almacenamiento_principal_capacidad ?: null,
                    'almacenamiento_principal_tipo' => $f->almacenamiento_principal_tipo ?: null,
                    'almacenamiento_secundario_capacidad' => $f->almacenamiento_secundario_capacidad ?: 'N/A',
                    'almacenamiento_secundario_tipo' => $f->almacenamiento_secundario_tipo ?: 'N/A',
                    'slots_alm_ssd' => $f->slots_alm_ssd,
                    'slots_alm_m2' => $f->slots_alm_m2,
                    'slots_alm_m2_micro' => $f->slots_alm_m2_micro,
                    'slots_alm_hdd' => $f->slots_alm_hdd,
                    'slots_alm_msata' => $f->slots_alm_msata,
                    'ethernet_tiene' => (bool) $f->ethernet_tiene,
                    'ethernet_es_gigabit' => (bool) $f->ethernet_es_gigabit,
                    'puertos_conectividad' => $f->puertos_conectividad,
                    'dispositivos_entrada' => $f->dispositivos_entrada,
                    'puertos_hdmi' => $f->puertos_hdmi,
                    'puertos_mini_hdmi' => $f->puertos_mini_hdmi,
                    'puertos_vga' => $f->puertos_vga,
                    'puertos_dvi' => $f->puertos_dvi,
                    'puertos_displayport' => $f->puertos_displayport,
                    'puertos_mini_dp' => $f->puertos_mini_dp,
                    'puertos_usb_2' => $f->puertos_usb_2,
                    'puertos_usb_30' => $f->puertos_usb_30,
                    'puertos_usb_31' => $f->puertos_usb_31,
                    'puertos_usb_32' => $f->puertos_usb_32,
                    'puertos_usb_c' => $f->puertos_usb_c,
                    'lectores_sd' => $f->lectores_sd,
                    'lectores_microsd' => $f->lectores_microsd,
                    'lectores_sc' => $f->lectores_sc,
                    'lectores_esata' => $f->lectores_esata,
                    'lectores_sim' => $f->lectores_sim,
                    'bateria_tiene' => (bool) $f->bateria_tiene,
                    'teclado_idioma' => $f->teclado_idioma ?: 'N/A',
                    'notas_generales' => $f->notas_generales ?: null,
                    'detalles_esteticos' => $f->detalles_esteticos ?: null,
                    'detalles_funcionamiento' => $f->detalles_funcionamiento ?: null,
                ];

                $equipo->update($data);

                $this->guardarBaterias($equipo->id);
                $this->guardarMonitor($equipo->id);
                $this->guardarGpus($equipo->id);
            });
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', title: 'Error al guardar', message: $e->getMessage());
            \Log::error('guardarAvance error: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // FASE 3: TERMINAR EQUIPO
    // ══════════════════════════════════════════════════════════════════════

    public function terminarEquipo(): void
    {
        $this->autorizarTrabajo();

        $this->error = '';

        $itemsPiezas = [];
        if ($this->camino === 'PIEZA_PENDIENTE') {
            $itemsPiezas = $this->piezasSolicitadas;

            // Si dejó una pieza seleccionada en el formulario sin pulsar "Agregar", incorporarla automáticamente
            $tieneSeleccionActiva = ($this->fuentePieza === 'stock' && $this->catalogoPiezaId)
                || ($this->fuentePieza === 'libre' && trim($this->categoriaPiezaLibre) !== '');

            if ($tieneSeleccionActiva) {
                $actual = $this->construirItemPiezaActual();
                if (! $actual) {
                    return;
                }

                $duplicadoEnLista = false;
                if ($actual['modo'] === 'catalogo') {
                    foreach ($itemsPiezas as $idx => $ex) {
                        if (($ex['catalogo_pieza_id'] ?? null) === $actual['catalogo_pieza_id']) {
                            $itemsPiezas[$idx]['cantidad'] = min(99, (int) $ex['cantidad'] + $actual['cantidad']);
                            $duplicadoEnLista = true;
                            break;
                        }
                    }
                }
                if (! $duplicadoEnLista) {
                    $itemsPiezas[] = $actual;
                }
            }

            if (empty($itemsPiezas)) {
                $this->error = 'Selecciona o agrega al menos una pieza dañada antes de terminar el equipo.';

                return;
            }
        }

        if ($this->camino === 'GARANTIA_EXTERNA') {
            if (mb_strlen(trim($this->garantiaDefecto)) < 10) {
                $this->error = 'Describe el defecto detectado (mínimo 10 caracteres).';
                return;
            }
        }

        if ($this->camino === 'DESPIECE' && empty(trim($this->notasTerminar))) {
            $this->error = 'Escribe el motivo por el que va a despiece.';

            return;
        }

        $ae = AsignacionEquipo::with(['asignacion', 'equipo'])->find($this->asignacionEquipoId);
        $equipo = $ae?->equipo;
        if (! $ae || ! $equipo) {
            return;
        }

        if (! $equipo->tieneNumeroSerie()) {
            $this->error = 'Debes capturar y guardar el número de serie del equipo antes de enviarlo a cualquier área o proceso.';

            return;
        }

        if ($this->camino !== 'PIEZA_PENDIENTE') {
            $solicitudesActivas = SolicitudPieza::where('equipo_id', $equipo->id)
                ->whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS)
                ->count();

            if ($solicitudesActivas > 0) {
                $this->error = "Este equipo todavía tiene {$solicitudesActivas} solicitud(es) de pieza activa(s). Primero deben instalarse o cancelarse desde Gestión de Solicitudes.";

                return;
            }
        }

        [$estatusCiclo, $estatusArea, $almacenId] = match ($this->camino) {
            'COMPLETADO'     => ['CALIDAD',     'EN_CALIDAD',        Almacen::CALIDAD],
            'PIEZA_PENDIENTE'=> ['PREPARACION', 'PENDIENTE_PIEZA',   Almacen::PIEZAS_PENDIENTES],
            'GARANTIA_EXTERNA'=> ['PREPARACION','PENDIENTE_GARANTIA',Almacen::GARANTIAS_EXTERNAS],
            'DESPIECE'       => ['SCRAP',       'PENDIENTE_DESARME', Almacen::SCRAP],
            default          => ['PREPARACION', 'EN_PROCESO',        Almacen::PREPARACION],
        };

        try {
            DB::transaction(function () use ($ae, $equipo, $estatusCiclo, $estatusArea, $almacenId, $itemsPiezas) {
                // COMPLETADO en UI → EN_CALIDAD en DB (espera validación de calidad)
                $caminoDB = $this->camino === 'COMPLETADO'
                    ? AsignacionEquipo::EN_CALIDAD
                    : $this->camino;

                $ae->update(['fin_en' => now(), 'camino' => $caminoDB, 'notas' => $this->notasTerminar ?: null]);
                $equipo->update([
                    'estatus_ciclo' => $estatusCiclo,
                    'estatus_area' => $estatusArea,
                ]);

                // Sincronizar almacén y estancia física
                $almacenDestino = Almacen::find($almacenId);
                if ($almacenDestino && $equipo->almacen_id != $almacenId) {
                    app(\App\Services\EquipoMovimientoService::class)->mover(
                        $equipo,
                        $almacenDestino,
                        'FINALIZAR_TECNICO',
                        'Fin de trabajo por técnico (' . $this->camino . ')'
                    );
                } else {
                    $equipo->update(['almacen_id' => $almacenId]);
                }

                // Crear registro de garantía externa con todos los datos de auditoría
                if ($this->camino === 'GARANTIA_EXTERNA') {
                    // Obtener el proveedor del lote (el mismo del equipo original)
                    $proveedorId = $equipo->loteModelo?->lote?->proveedor_id ?? $equipo->proveedor_id;

                    GarantiaProveedor::create([
                        'equipo_id'            => $equipo->id,
                        'proveedor_id'         => $proveedorId,
                        'asignacion_equipo_id' => $ae->id,
                        'reportado_por_id'     => Auth::id(),
                        'descripcion_defecto'  => trim($this->garantiaDefecto),
                        'fecha_envio'          => null,
                        'estatus'              => GarantiaProveedor::PENDIENTE,
                    ]);
                }

                if ($this->camino === 'PIEZA_PENDIENTE') {
                    foreach ($itemsPiezas as $itemPieza) {
                        $isCatalogo = ($itemPieza['modo'] ?? '') === 'catalogo' && ! empty($itemPieza['catalogo_pieza_id']);
                        $catalogoId = $isCatalogo ? (int) $itemPieza['catalogo_pieza_id'] : null;
                        $categoriaSolicitada = $isCatalogo ? null : (trim((string) ($itemPieza['categoria'] ?? '')) ?: null);
                        $detalleSolicitado = $isCatalogo ? null : (trim((string) ($itemPieza['detalle_libre'] ?? '')) ?: null);
                        $descLibre = $isCatalogo
                            ? null
                            : SolicitudPieza::formatearDescripcionSolicitada($categoriaSolicitada, $detalleSolicitado);
                        $cantidadItem = max(1, (int) ($itemPieza['cantidad'] ?? 1));
                        $cableItem = (bool) ($itemPieza['requiere_cable_bateria'] ?? false);

                        // Evitar duplicar exactamente la misma pieza ya activa en el mismo equipo
                        $solicitudExistente = null;
                        if ($catalogoId) {
                            $solicitudExistente = SolicitudPieza::query()
                                ->where('equipo_id', $ae->equipo_id)
                                ->where('catalogo_pieza_id', $catalogoId)
                                ->activas()
                                ->lockForUpdate()
                                ->first();
                        }

                        if ($solicitudExistente) {
                            if (in_array($solicitudExistente->estatus, [
                                SolicitudPieza::PENDIENTE,
                                SolicitudPieza::PENDIENTE_COMPRA,
                                SolicitudPieza::REQUIERE_REASIGNACION,
                            ], true)) {
                                $solicitudExistente->update([
                                    'asignacion_equipo_id' => $ae->id,
                                    'solicitado_por_id' => Auth::id(),
                                    'cantidad' => min(99, (int) $solicitudExistente->cantidad + $cantidadItem),
                                    'requiere_cable_bateria' => $solicitudExistente->requiere_cable_bateria || $cableItem,
                                ]);
                            }
                            continue;
                        }

                        SolicitudPieza::create([
                            'asignacion_equipo_id' => $ae->id,
                            'equipo_id' => $ae->equipo_id,
                            'solicitado_por_id' => Auth::id(),
                            'catalogo_pieza_id' => $catalogoId,
                            'descripcion_libre' => $descLibre,
                            'categoria_solicitada' => $categoriaSolicitada,
                            'detalle_solicitado' => $detalleSolicitado,
                            'cantidad' => $cantidadItem,
                            'requiere_cable_bateria' => $cableItem,
                            'estatus' => SolicitudPieza::PENDIENTE,
                        ]);
                    }
                }

                $clasificacionId = $equipo->clasificacion_puntos_id;
                if (! $clasificacionId) {
                    $clasificacionId = (int) ($equipo->loteModelo()->value('clasificacion_puntos_id') ?? 0);

                    // Si no está en loteModelo, buscarlo en el catálogo de equipos
                    if (! $clasificacionId) {
                        $catalogoId = $equipo->catalogo_equipo_id 
                            ?: $equipo->loteModelo()?->value('catalogo_equipo_id');
                        if ($catalogoId) {
                            $clasificacionId = (int) (\App\Models\CatalogoEquipo::where('id', $catalogoId)->value('clasificacion_puntos_id') ?? 0);
                        }
                    }

                    if ($clasificacionId > 0) {
                        $equipo->update(['clasificacion_puntos_id' => $clasificacionId]);

                        if ($equipo->lote_modelo_id) {
                            \App\Models\LoteModeloRecibido::where('id', $equipo->lote_modelo_id)
                                ->whereNull('clasificacion_puntos_id')
                                ->update(['clasificacion_puntos_id' => $clasificacionId]);
                        }
                    }
                }

                if (! $clasificacionId) {
                    throw new \RuntimeException('PUNTOS_LOTE_FALTANTES');
                }

                $clasificacion = ClasificacionPuntos::find($clasificacionId);
                if (! $clasificacion) {
                    throw new \RuntimeException('PUNTOS_LOTE_FALTANTES');
                }

                $puntosBase = (float) $clasificacion->puntos_base;

                $rol = match ($this->camino) {
                    'PIEZA_PENDIENTE'  => PuntoTecnico::PIEZA_PENDIENTE,
                    'GARANTIA_EXTERNA' => PuntoTecnico::GARANTIA,
                    'DESPIECE'         => PuntoTecnico::DESPIECE,
                    default            => PuntoTecnico::COMPLETO,
                };

                $asignacion = $ae->asignacion;
                $notasUpper = strtoupper($asignacion->notas ?? '');
                $esRetrabajoSinPuntos = str_contains($notasUpper, 'RETRABAJO') || str_contains($notasUpper, 'SIN PUNTOS');

                if (! $esRetrabajoSinPuntos) {
                    $aprobarInmediato = in_array($this->camino, ['DESPIECE', 'GARANTIA_EXTERNA', 'PIEZA_PENDIENTE'], true);

                    PuntoTecnico::registrar(
                        tecnicoId: Auth::id(),
                        asignacionEquipoId: $ae->id,
                        rol: $rol,
                        puntosBase: (float) $puntosBase,
                        clasificacionId: $clasificacionId,
                        periodoOrigen: null,
                        aprobarInmediato: $aprobarInmediato,
                    );
                }
                $asignacion->revisarYCompletar();
            });
        } catch (\Throwable $e) {
            if ($e instanceof \RuntimeException && $e->getMessage() === 'PUNTOS_LOTE_FALTANTES') {
                $this->guardarAvanceSilencioso();
                $this->dispatch(
                    'toast',
                    type: 'error',
                    title: 'No se puede terminar',
                    message: 'No hay puntuación configurada para este equipo. Dile a tu líder/gerente que actualice la puntuación; tu avance ya fue guardado.'
                );

                return;
            }

            $this->dispatch('toast', type: 'error', title: 'Error', message: 'No se pudo terminar el equipo: '.$e->getMessage());
            \Log::error('terminarEquipo error: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return;
        }

        $asigModel = $ae->asignacion?->fresh();
        if ($asigModel && $asigModel->estatus === Asignacion::ENTREGADO) {
            $this->volverALista();
            $this->dispatch('toast', type: 'success', title: '¡Asignación terminada!', message: 'Todos los equipos de la asignación fueron completados.');
        } else {
            $this->dispatch('toast', type: 'success', title: 'Equipo terminado', message: 'El equipo fue marcado como terminado.');
            unset($this->asignacionActual);
            $this->volverAEquipos();
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // MÉTODOS DEL FORM (copiados de RegistrarEquipo)
    // ══════════════════════════════════════════════════════════════════════

    public function addPuertoUsb(): void
    {
        $this->form->puertos_usb[] = ['tipo' => '', 'cantidad' => 1];
    }

    public function removePuertoUsb($i): void
    {
        $this->unsetIndex($this->form->puertos_usb, $i);
    }

    public function addPuertoVideo(): void
    {
        $this->form->puertos_video[] = ['tipo' => '', 'cantidad' => 1];
    }

    public function removePuertoVideo($i): void
    {
        $this->unsetIndex($this->form->puertos_video, $i);
    }

    public function addLector(): void
    {
        $this->form->lectores[] = ['tipo' => '', 'cantidad' => 1];
    }

    public function removeLector($i): void
    {
        $this->unsetIndex($this->form->lectores, $i);
    }

    public function addSlotAlmacenamiento(): void
    {
        $this->form->slots_almacenamiento[] = ['tipo' => '', 'cantidad' => null];
    }

    public function removeSlotAlmacenamiento($i): void
    {
        $this->unsetIndex($this->form->slots_almacenamiento, $i);
    }

    public function addMonitorEntrada(): void
    {
        $this->form->monitor_entradas_rows[] = ['tipo' => '', 'cantidad' => 1];
    }

    public function removeMonitorEntrada($i): void
    {
        $this->unsetIndex($this->form->monitor_entradas_rows, $i);
    }

    public function updatedFormEthernetTiene($value): void
    {
        if (! (bool) $value) {
            $this->form->ethernet_es_gigabit = false;
        }
    }

    public function updatedFormMonitorIncluido($value): void
    {
        if ($value !== 'SI') {
            $this->form->monitor_pulgadas = null;
            $this->form->monitor_resolucion = null;
            $this->form->monitor_entradas_rows = [];
        }
    }

    public function updatedFormTipoEquipo($value): void
    {
        $tipo = strtoupper(trim((string) $value));
        if (in_array($tipo, ['LAPTOP', '2 EN 1', 'ALL IN ONE', 'TABLET', 'GAMER'], true)) {
            $this->form->monitor_incluido = null;
            $this->form->monitor_pulgadas = null;
            $this->form->monitor_resolucion = null;
            $this->form->monitor_entradas_rows = [];
        }
        if (in_array($tipo, ['ESCRITORIO', 'MICRO PC'], true)) {
            $this->form->pantalla_pulgadas = null;
            $this->form->pantalla_resolucion = null;
            $this->form->pantalla_es_touch = false;
        }
    }

    public function updatedFormGpuIntegradaTiene(): void
    {
        if ($this->isLaptopLikeTipo($this->form->tipo_equipo)) {
            $this->form->gpu_integrada_tiene = true;

            return;
        }
        if (! $this->form->gpu_integrada_tiene) {
            $this->form->gpu_integrada_marca = null;
            $this->form->gpu_integrada_modelo = null;
            $this->form->gpu_integrada_vram = null;
        }
    }

    public function updatedFormGpuDedicadaTiene(): void
    {
        if (! $this->form->gpu_dedicada_tiene) {
            $this->form->gpu_dedicada_marca = null;
            $this->form->gpu_dedicada_modelo = null;
            $this->form->gpu_dedicada_vram = null;
            $this->form->gpu_dedicada_vram_unidad = 'GB';
        }
    }

    public function updatedFormGpuIntegradaMarcaMode($value): void
    {
        if ($value === 'MANUAL' && in_array($this->form->gpu_integrada_marca, ['INTEL', 'AMD', 'NVIDIA'], true)) {
            $this->form->gpu_integrada_marca = '';
        }
    }

    public function updatedFormGpuDedicadaMarcaMode($value): void
    {
        if ($value === 'MANUAL' && in_array($this->form->gpu_dedicada_marca, ['INTEL', 'AMD', 'NVIDIA'], true)) {
            $this->form->gpu_dedicada_marca = '';
        }
    }

    public function updatedFormRamEsSoldada($value): void
    {
        if (! $value) {
            $this->form->ram_cantidad_soldada = '';
            $this->form->ram_sin_slots = false;
            if ($this->form->ram_slots_totales === '0' || $this->form->ram_slots_totales === 0) {
                $this->form->ram_slots_totales = '';
            }
            if ($this->form->ram_expansion_max === '0 GB') {
                $this->form->ram_expansion_max = '';
            }
        }
    }

    public function updatedFormRamSinSlots($value): void
    {
        if ($value && ! $this->form->ram_es_soldada) {
            $this->form->ram_sin_slots = false;

            return;
        }
        if ($value) {
            $this->form->ram_slots_totales = '0';
            $this->form->ram_expansion_max = '0 GB';

            return;
        }
        if ($this->form->ram_slots_totales === '0' || $this->form->ram_slots_totales === 0) {
            $this->form->ram_slots_totales = '';
        }
        if ($this->form->ram_expansion_max === '0 GB') {
            $this->form->ram_expansion_max = '';
        }
    }

    public function updatedFormRamSlotsTotales($value): void
    {
        $isZero = ($value === '0' || $value === 0);
        if ($isZero && ! $this->form->ram_es_soldada) {
            $this->form->ram_slots_totales = '';
            $this->form->ram_sin_slots = false;
            $this->form->ram_expansion_max = '';

            return;
        }
        $this->form->ram_sin_slots = $isZero;
        if ($isZero) {
            $this->form->ram_expansion_max = '0 GB';
        } elseif ($this->form->ram_expansion_max === '0 GB') {
            $this->form->ram_expansion_max = '';
        }
    }

    public function updatedFormRamExpansionMax($value): void
    {
        if ($value === '0 GB' && ! $this->form->ram_es_soldada) {
            $this->form->ram_expansion_max = '';

            return;
        }
        if ($value === '0 GB') {
            $this->form->ram_slots_totales = '0';
            $this->form->ram_sin_slots = true;

            return;
        }
        if (($this->form->ram_slots_totales === '0' || $this->form->ram_slots_totales === 0) && ! $this->form->ram_sin_slots) {
            $this->form->ram_slots_totales = '';
        }
    }

    public function updatedFormBateriaTiene($value): void
    {
        if (! $value) {
            $this->form->bateria1_tipo = null;
            $this->form->bateria1_salud = null;
        }
    }

    public function updatedFormBateria2Tiene($value): void
    {
        if (! $value) {
            $this->form->bateria2_tipo = null;
            $this->form->bateria2_salud = null;
        }
    }

    public function updatedFiltroCategoriaPieza($value): void
    {
        // Resetear checkbox de cable cuando cambia de categoría
        // Solo lo mantiene si la nueva categoría es Batería
        if ($value !== 'Batería') {
            $this->requiereCableBateria = false;
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // HELPERS PRIVADOS (copiados de RegistrarEquipo)
    // ══════════════════════════════════════════════════════════════════════

    private function unsetIndex(array &$arr, $i): void
    {
        if (! isset($arr[$i])) {
            return;
        }
        unset($arr[$i]);
        $arr = array_values($arr);
    }

    private function tipoKey(?string $v): string
    {
        $v = mb_strtolower(trim((string) $v));

        return preg_replace('/\s+/', ' ', $v);
    }

    private function isLaptopLikeTipo(?string $tipo): bool
    {
        return in_array($this->tipoKey($tipo), ['laptop', '2 en 1', 'all in one', 'tablet', 'gamer'], true)
            || in_array(trim((string) $tipo), ['LAPTOP', '2 EN 1', 'ALL IN ONE', 'TABLET', 'GAMER'], true);
    }

    private function isPcLikeTipo(?string $tipo): bool
    {
        return in_array($this->tipoKey($tipo), ['escritorio', 'micro pc'], true)
            || in_array(trim((string) $tipo), ['ESCRITORIO', 'MICRO PC'], true);
    }

    private function guardarBaterias(int $equipoId): void
    {
        $f = $this->form;

        $existentes = EquipoBateria::where('equipo_id', $equipoId)
            ->orderBy('id')
            ->get()
            ->values();

        if (! $f->bateria_tiene) {
            if ($existentes->isNotEmpty()) {
                EquipoBateria::where('equipo_id', $equipoId)->delete();
            }

            return;
        }

        // BATERÍA 1
        if ($f->bateria1_tipo) {
            if (isset($existentes[0])) {
                $existentes[0]->update([
                    'tipo' => $f->bateria1_tipo,
                    'salud_percent' => $f->bateria1_salud ?: null,
                    'notas' => null,
                ]);
            } else {
                EquipoBateria::create([
                    'equipo_id' => $equipoId,
                    'tipo' => $f->bateria1_tipo,
                    'salud_percent' => $f->bateria1_salud ?: null,
                    'notas' => null,
                ]);
            }
        } else {
            if (isset($existentes[0])) {
                $existentes[0]->delete();
            }
        }

        // BATERÍA 2
        $quiereBateria2 = (bool) $f->bateria2_tiene && (bool) $f->bateria2_tipo;

        if ($quiereBateria2) {
            if (isset($existentes[1])) {
                $existentes[1]->update([
                    'tipo' => $f->bateria2_tipo,
                    'salud_percent' => $f->bateria2_salud ?: null,
                    'notas' => null,
                ]);
            } else {
                EquipoBateria::create([
                    'equipo_id' => $equipoId,
                    'tipo' => $f->bateria2_tipo,
                    'salud_percent' => $f->bateria2_salud ?: null,
                    'notas' => null,
                ]);
            }
        } else {
            if (isset($existentes[1])) {
                $existentes[1]->delete();
            }
        }

        // Limpiar excedentes por registros viejos
        if ($existentes->count() > 2) {
            EquipoBateria::where('equipo_id', $equipoId)
                ->whereNotIn('id', $existentes->take(2)->pluck('id'))
                ->delete();
        }
    }

    private function guardarMonitor(int $equipoId): void
    {
        $f = $this->form;
        if ($this->pantallaIntegrada) {
            EquipoMonitor::updateOrCreate(['equipo_id' => $equipoId], [
                'origen_pantalla' => 'INTEGRADA', 'incluido' => 1,
                'pulgadas' => $f->pantalla_pulgadas ?: null,
                'resolucion' => $f->pantalla_resolucion ?: null,
                'tipo_panel' => $f->pantalla_tipo ?: null,
                'es_touch' => (int) ((bool) $f->pantalla_es_touch),
            ] + $this->monitorInputsPayload([]));

            return;
        }
        if (! $this->pantallaExterna) {
            return;
        }
        if ($f->monitor_incluido !== 'SI') {
            EquipoMonitor::updateOrCreate(['equipo_id' => $equipoId], ['origen_pantalla' => 'EXTERNA', 'incluido' => 0, 'pulgadas' => null, 'resolucion' => null, 'tipo_panel' => null, 'es_touch' => 0] + $this->monitorInputsPayload([]));

            return;
        }
        $counts = $this->aggregateCounters($f->monitor_entradas_rows ?? [], 'tipo', 'cantidad');
        EquipoMonitor::updateOrCreate(['equipo_id' => $equipoId], [
            'origen_pantalla' => 'EXTERNA', 'incluido' => 1,
            'pulgadas' => $f->monitor_pulgadas ?: null,
            'resolucion' => $f->monitor_resolucion ?: null,
            'tipo_panel' => $f->monitor_tipo_panel ?: null,
            'es_touch' => (int) ((bool) $f->monitor_es_touch),
            'detalles_esteticos_checks' => $this->truncate($f->monitor_detalles_esteticos_checks ?: null, 255),
            'detalles_esteticos_otro' => $this->truncate($f->monitor_detalles_esteticos_otro ?: null, 255),
            'detalles_funcionamiento_checks' => $this->truncate($f->monitor_detalles_funcionamiento_checks ?: null, 255),
            'detalles_funcionamiento_otro' => $this->truncate($f->monitor_detalles_funcionamiento_otro ?: null, 255),
        ] + $this->monitorInputsPayload($counts));
    }

    private function guardarGpus(int $equipoId): void
    {
        $f = $this->form;
        $esLaptopLike = $this->isLaptopLikeTipo($f->tipo_equipo);

        // INTEGRADA — actualiza si existe, crea si no; borra solo si ya no aplica
        $debeTenerIntegrada = (bool) $f->gpu_integrada_tiene || $esLaptopLike;

        if ($debeTenerIntegrada) {
            EquipoGpu::updateOrCreate(
                ['equipo_id' => $equipoId, 'tipo' => 'INTEGRADA'],
                [
                    'activo' => 1,
                    'marca' => $f->gpu_integrada_marca ?: null,
                    'modelo' => $f->gpu_integrada_modelo ?: null,
                    'vram' => filled($f->gpu_integrada_vram) ? (int) $f->gpu_integrada_vram : null,
                    'vram_unidad' => filled($f->gpu_integrada_vram) ? ($f->gpu_integrada_vram_unidad ?: 'GB') : null,
                    'notas' => null,
                ]
            );
        } else {
            EquipoGpu::where('equipo_id', $equipoId)->where('tipo', 'INTEGRADA')->delete();
        }

        // DEDICADA — igual
        if ((bool) $f->gpu_dedicada_tiene) {
            EquipoGpu::updateOrCreate(
                ['equipo_id' => $equipoId, 'tipo' => 'DEDICADA'],
                [
                    'activo' => 1,
                    'marca' => $f->gpu_dedicada_marca ?: null,
                    'modelo' => $f->gpu_dedicada_modelo ?: null,
                    'vram' => filled($f->gpu_dedicada_vram) ? (int) $f->gpu_dedicada_vram : null,
                    'vram_unidad' => filled($f->gpu_dedicada_vram) ? ($f->gpu_dedicada_vram_unidad ?: 'GB') : null,
                    'notas' => null,
                ]
            );
        } else {
            EquipoGpu::where('equipo_id', $equipoId)->where('tipo', 'DEDICADA')->delete();
        }
    }

    private function monitorInputsPayload(array $countsByLabel): array
    {
        $payload = [];
        foreach (EquipoPortMaps::MAP_MONITOR_IN as $label => $col) {
            $qty = (int) ($countsByLabel[$label] ?? 0);
            $payload[$col] = $qty > 0 ? $qty : null;
        }

        return $payload;
    }

    /**
     * Reset completo de los campos del form que NO vienen de equipo->toArray().
     * Debe llamarse siempre antes de cargar un nuevo equipo para evitar residuos.
     */
    private function resetFormParaEquipo(): void
    {
        $f = $this->form;
        // Arrays UI (nunca están en equipos->toArray, requieren reset explícito)
        $f->puertos_usb = [];
        $f->puertos_video = [];
        $f->lectores = [];
        $f->slots_almacenamiento = [];
        $f->monitor_entradas_rows = [];
        // Chips de detalles
        $f->detalles_esteticos_checks = [];
        $f->detalles_esteticos_otro = null;
        $f->detalles_funcionamiento_checks = [];
        $f->detalles_funcionamiento_otro = null;
        // GPU
        $f->gpu_integrada_tiene = false;
        $f->gpu_integrada_marca = null;
        $f->gpu_integrada_modelo = null;
        $f->gpu_integrada_vram = null;
        $f->gpu_integrada_vram_unidad = 'GB';
        $f->gpu_dedicada_tiene = false;
        $f->gpu_dedicada_marca = null;
        $f->gpu_dedicada_modelo = null;
        $f->gpu_dedicada_vram = null;
        $f->gpu_dedicada_vram_unidad = 'GB';
        $f->gpu_integrada_marca_mode = 'LISTA';
        $f->gpu_dedicada_marca_mode = 'LISTA';
        // Batería
        $f->bateria_tiene = true;
        $f->bateria1_tipo = null;
        $f->bateria1_salud = null;
        $f->bateria2_tiene = false;
        $f->bateria2_tipo = null;
        $f->bateria2_salud = null;
        // Monitor / pantalla
        $f->monitor_incluido = 'NO';
        $f->monitor_pulgadas = null;
        $f->monitor_resolucion = null;
        $f->monitor_es_touch = false;
        $f->monitor_tipo_panel = null;
        $f->monitor_detalles_esteticos_checks = '';
        $f->monitor_detalles_esteticos_otro = '';
        $f->monitor_detalles_funcionamiento_checks = '';
        $f->monitor_detalles_funcionamiento_otro = '';
        $f->pantalla_pulgadas = null;
        $f->pantalla_resolucion = null;
        $f->pantalla_es_touch = false;
        $f->pantalla_tipo = null;
    }

    /**
     * Reconstruye los arrays UI de puertos/lectores/slots desde las columnas
     * de la tabla equipos. Así el técnico ve los datos ya guardados al editar.
     */
    private function reconstructUiArraysFromModel(Equipo $equipo): void
    {
        $f = $this->form;

        $f->puertos_usb = [];
        foreach (EquipoPortMaps::MAP_USB as $label => $col) {
            $val = (int) ($equipo->{$col} ?? 0);
            if ($val > 0) {
                $f->puertos_usb[] = ['tipo' => $label, 'cantidad' => $val];
            }
        }

        $f->puertos_video = [];
        foreach (EquipoPortMaps::MAP_VIDEO as $label => $col) {
            $val = (int) ($equipo->{$col} ?? 0);
            if ($val > 0) {
                $f->puertos_video[] = ['tipo' => $label, 'cantidad' => $val];
            }
        }

        $f->lectores = [];
        foreach (EquipoPortMaps::MAP_LECTORES as $label => $col) {
            $val = (int) ($equipo->{$col} ?? 0);
            if ($val > 0) {
                $f->lectores[] = ['tipo' => $label, 'cantidad' => $val];
            }
        }

        $f->slots_almacenamiento = [];
        foreach (EquipoPortMaps::MAP_SLOTS as $label => $col) {
            $val = (int) ($equipo->{$col} ?? 0);
            if ($val > 0) {
                $f->slots_almacenamiento[] = ['tipo' => $label, 'cantidad' => $val];
            }
        }
    }

    /**
     * Reconstruye los arrays UI de entradas del monitor desde las columnas
     * del modelo EquipoMonitor.
     */
    private function reconstructMonitorEntradas(EquipoMonitor $monitor): array
    {
        $rows = [];
        foreach (EquipoPortMaps::MAP_MONITOR_IN as $label => $col) {
            $val = (int) ($monitor->{$col} ?? 0);
            if ($val > 0) {
                $rows[] = ['tipo' => $label, 'cantidad' => $val];
            }
        }

        return $rows;
    }

    /**
     * Parsea el texto guardado en detalles_esteticos / detalles_funcionamiento
     * y lo convierte de vuelta a checks[] + otro para mostrar los chips en la UI.
     * Formato esperado: "CHECK1, CHECK2 | Otro: descripcion"
     */
    private function parseChecksText(string $text): array
    {
        if ($text === '') {
            return ['checks' => [], 'otro' => null];
        }

        $otro = null;
        if (str_contains($text, ' | Otro: ')) {
            [$checksPart, $otro] = explode(' | Otro: ', $text, 2);
        } else {
            $checksPart = $text;
        }

        $checks = $checksPart !== ''
            ? array_values(array_filter(array_map('trim', explode(', ', $checksPart))))
            : [];

        return ['checks' => $checks, 'otro' => $otro ?: null];
    }

    private function applyAggregatesToEquipoColumns(): void
    {
        $f = $this->form;

        // Null-reset todas las columnas primero (igual que mapSlotsToDbColumns con slots)
        // Así si el técnico elimina un puerto, el cambio se persiste correctamente
        foreach (EquipoPortMaps::MAP_USB as $col) {
            $f->{$col} = null;
        }
        foreach (EquipoPortMaps::MAP_VIDEO as $col) {
            $f->{$col} = null;
        }
        foreach (EquipoPortMaps::MAP_LECTORES as $col) {
            $f->{$col} = null;
        }

        foreach ($this->aggregateCounters($f->puertos_usb ?? [], 'tipo', 'cantidad') as $label => $count) {
            if (isset(EquipoPortMaps::MAP_USB[$label]) && $count > 0) {
                $f->{EquipoPortMaps::MAP_USB[$label]} = (string) $count;
            }
        }
        foreach ($this->aggregateCounters($f->puertos_video ?? [], 'tipo', 'cantidad') as $label => $count) {
            if (isset(EquipoPortMaps::MAP_VIDEO[$label]) && $count > 0) {
                $f->{EquipoPortMaps::MAP_VIDEO[$label]} = (string) $count;
            }
        }
        foreach ($this->aggregateCounters($f->lectores ?? [], 'tipo', 'cantidad') as $label => $count) {
            if (isset(EquipoPortMaps::MAP_LECTORES[$label]) && $count > 0) {
                $f->{EquipoPortMaps::MAP_LECTORES[$label]} = (string) $count;
            }
        }
    }

    private function aggregateCounters(array $rows, string $keyField, ?string $qtyField): array
    {
        $counts = [];
        foreach ($rows as $row) {
            $k = trim((string) ($row[$keyField] ?? ''));
            if ($k === '') {
                continue;
            }
            $qty = $qtyField ? max((int) ($row[$qtyField] ?? 1), 1) : 1;
            $counts[$k] = ($counts[$k] ?? 0) + $qty;
        }

        return $counts;
    }

    private function applyMapCountsToEquipo(array $countsByLabel, array $map): void
    {
        $f = $this->form;
        foreach ($countsByLabel as $label => $count) {
            if (! isset($map[$label])) {
                continue;
            }
            $col = $map[$label];
            if ($f->{$col} === null) {
                $f->{$col} = (string) $count;
            }
        }
    }

    private function mapSlotsToDbColumns(): void
    {
        $f = $this->form;
        $f->slots_alm_ssd = $f->slots_alm_m2 = $f->slots_alm_m2_micro = $f->slots_alm_hdd = $f->slots_alm_msata = null;
        foreach (($f->slots_almacenamiento ?? []) as $row) {
            $tipo = trim((string) ($row['tipo'] ?? ''));
            if ($tipo === '' || ! isset(EquipoPortMaps::MAP_SLOTS[$tipo])) {
                continue;
            }
            $cant = $row['cantidad'] ?? null;
            $valor = (is_numeric($cant) && (int) $cant > 0) ? (string) ((int) $cant) : null;
            $f->{EquipoPortMaps::MAP_SLOTS[$tipo]} = $valor;
        }
    }

    private function buildChecksText(array $checks, ?string $otro): string
    {
        $checks = $checks ?? [];
        if (in_array('N/A', $checks, true)) {
            $checks = ['N/A'];
            $otro = null;
        }
        $txt = implode(', ', $checks);
        if (! empty($otro)) {
            $txt .= ($txt ? ' | ' : '').'Otro: '.$otro;
        }

        return $txt;
    }

    private function truncate($value, int $max)
    {
        if ($value === null) {
            return null;
        }
        $value = (string) $value;

        return mb_strlen($value) > $max ? mb_substr($value, 0, $max) : $value;
    }

    // ══════════════════════════════════════════════════════════════════════
    // GEMELOS
    // ══════════════════════════════════════════════════════════════════════

    public function registrarGemelo(string $serie): void
    {
        $this->autorizarTrabajo();
        
        $asignacion = $this->asignacionActual;
        if (!$asignacion) return;

        $user = auth()->user();
        $iniciales = strtoupper(substr($user->nombre ?? '', 0, 1) . substr($user->apellido_paterno ?? '', 0, 1));
        
        $nuevoSerie = $iniciales . $serie;

        $yaExiste = Equipo::withTrashed()->where('numero_serie', $nuevoSerie)->exists();
        if ($yaExiste) {
            $this->dispatch('toast', type: 'error', message: "El gemelo {$nuevoSerie} ya fue registrado previamente.");
            return;
        }

        $loteModelo = $asignacion->loteModelo()->with(['lote', 'catalogoEquipo'])->first();
        $clasificacionLoteId = $loteModelo?->clasificacion_puntos_id 
            ?: $loteModelo?->catalogoEquipo?->clasificacion_puntos_id;

        DB::transaction(function () use ($nuevoSerie, $asignacion, $loteModelo, $clasificacionLoteId) {
            // Buscar si hay un equipo en la asignación con serie NULL esperando captura
            $aeSinSerie = AsignacionEquipo::where('asignacion_id', $asignacion->id)
                ->whereIn('camino', [AsignacionEquipo::PENDIENTE, AsignacionEquipo::PRE_ASIGNADO])
                ->whereHas('equipo', function ($q) {
                    $q->whereNull('numero_serie')->orWhereRaw("TRIM(numero_serie) = ''");
                })
                ->first();

            if ($aeSinSerie && $aeSinSerie->equipo) {
                $gemelo = $aeSinSerie->equipo;
                $gemelo->update([
                    'numero_serie' => $nuevoSerie,
                    'estatus_ciclo' => 'PREPARACION',
                    'estatus_area' => Equipo::AREA_EN_PROCESO,
                    'registrado_por_user_id' => Auth::id(),
                ]);
                $aeSinSerie->update([
                    'camino' => AsignacionEquipo::EN_PROCESO,
                    'inicio_en' => now(),
                ]);
            } else {
                $gemelo = Equipo::create([
                    'numero_serie' => $nuevoSerie,
                    'lote_modelo_id' => $asignacion->lote_modelo_id,
                    'catalogo_equipo_id' => $loteModelo?->catalogo_equipo_id,
                    'clasificacion_puntos_id' => $clasificacionLoteId,
                    'marca' => $loteModelo->marca ?? null,
                    'modelo' => $loteModelo->modelo ?? '',
                    'estatus_ciclo' => 'PREPARACION',
                    'estatus_area' => Equipo::AREA_EN_PROCESO,
                    'registrado_por_user_id' => Auth::id(),
                    'proveedor_id' => $loteModelo->lote->proveedor_id ?? null,
                    'almacen_id' => Almacen::PREPARACION,
                    'sucursal_id' => Auth::user()->sucursal_id ?? 1,
                ]);

                AsignacionEquipo::create([
                    'asignacion_id' => $asignacion->id,
                    'equipo_id' => $gemelo->id,
                    'inicio_en' => now(),
                    'camino' => AsignacionEquipo::EN_PROCESO,
                ]);
            }
            
            if ($asignacion->estatus === Asignacion::PENDIENTE) {
                $asignacion->update(['estatus' => Asignacion::EN_PROCESO]);
            }
        });

        $this->series = [''];
        $this->dispatch('toast', type: 'success', message: "Equipo gemelo {$nuevoSerie} registrado e iniciado correctamente.");
        
        // Refresh component state
        unset($this->asignaciones);
    }

    // ══════════════════════════════════════════════════════════════════════
    // RENDER
    // ══════════════════════════════════════════════════════════════════════

    public function render()
    {
        return view('livewire.preparacion.equipos.mi-trabajo', [
            'tipo_equipo' => $this->form->tipo_equipo ?? null,
            'catalogoPiezas' => $this->catalogoPiezas,
            'categoriasDisponibles' => $this->categoriasDisponibles,
            'categoriasParaSolicitud' => $this->categoriasParaSolicitud,
            'detallesFuncionamientoCatalogo' => [
                'CAMARA NO FUNCIONA', 'NO FUNCIONA ENTRADA DE ETHERNET',
                'NO FUNCIONA 1 PUERTO USB', 'NO FUNCIONAN 2 PUERTOS USB',
                'NO FUNCIONA HDMI', 'NO FUNCIONA DISPLAY PORT', 'NO FUNCIONA MINI DISPLAY PORT',
                'NO FUNCIONA MINI HDMI', 'NO FUNCIONA VGA', 'NO FUNCIONA DVI',
                'FALLA ENTRADA TIPO-C', 'FALLA PLUG DE AUDIO',
                'RETROILUMINADO DE TECLADO NO FUNCIONA', 'TRACKPOINT NO FUNCIONA',
                'NO FUNCIONA BARRA DE DESPLAZAMIENTO', 'NO FUNCIONA LECTOR DE DISCO',
                'NO FUNCIONA SD', 'LIGERA DISTORCION BOCINA DERECHA',
                'LIGERA DISTORCION BOCINA IZQUIERDA', 'NO FUNCIONA MICROFONO',
                'NO FUNCIONA CLICS SUPERIORES', 'NO CUENTA CON PLUMA TOUCH ORIGINAL',
                'CONTRASEÑA EN BIOS',
            ],
        ]);
    }
}
