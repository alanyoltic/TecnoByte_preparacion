<?php

namespace App\Livewire\Inventario;

use App\Exports\ResumenProcesamientoPiezasExport;
use App\Exports\SolicitudesPiezasExport;
use App\Models\Almacen;
use App\Models\CatalogoPieza;
use App\Models\CompraInventario;
use App\Models\CompraInventarioItem;
use App\Models\Equipo;
use App\Models\InventarioPieza;
use App\Models\Proveedor;
use App\Models\SolicitudPieza;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class GestionSolicitudesPiezas extends Component
{
    use WithPagination;

    // Navegación de 3 pestañas + vista detalle de modelo
    public string $tabVista = 'por_modelo'; // 'por_modelo' | 'detalle_modelo' | 'cerradas' | 'historial_compras'

    public ?string $detalleMarca = null;

    public ?string $detalleModelo = null;

    public bool $mostrarFiltros = false;

    public bool $mostrarFiltrosHistorial = false;

    public string $filtroEstatus = 'ACTIVAS';

    public string $filtroMarca = 'TODAS';

    public string $filtroCategoria = 'TODAS';

    public string $filtroTecnico = 'TODOS';

    public string $busqueda = '';

    public string $ordenModelos = 'equipos_desc';

    // Filtros Pestaña 3: Historial de compras (OCs de piezas)
    public string $histBusqueda = '';

    public string $histProveedorId = 'TODOS';

    public string $histEstatusOc = 'TODOS';

    public string $histMoneda = 'TODAS';

    public string $histDesde = '';

    public string $histHasta = '';

    public string $histCostoMin = '';

    public string $histCostoMax = '';

    // Modal Surtir / Apartar individual
    public bool $modalSurtir = false;

    public string $modoInventarioModal = 'surtir'; // 'surtir' | 'apartar'

    public ?SolicitudPieza $solicitudSeleccionada = null;

    public $piezasDisponibles = [];

    public ?int $piezaSeleccionada = null;

    public string $notasRespuesta = '';

    public ?float $puntosOverride = null;

    public ?int $tecnicoReasignadoId = null;

    public array $tecnicos = [];

    public string $filtroPieza = 'TODOS';

    public array $piezas = [];

    public array $marcasDisponibles = [];

    public array $categoriasDisponibles = [];

    // Selección masiva
    public array $selected = [];

    public bool $selectPage = false;

    public bool $modalCompra = false;

    public bool $modalCancelar = false;

    public string $motivoCancelacion = '';

    public int $cancelarEquipoPiezasCount = 0;

    // Modal Asignar Paquete Completo de un Equipo
    public bool $modalPaqueteEquipo = false;

    public ?int $paqueteEquipoId = null;

    public array $paquetePiezas = [];

    // Modal Asignación Masiva en Lote (varios equipos seleccionados)
    public bool $modalAsignarLote = false;

    public array $loteEquiposAsignar = [];

    // Modal Homologar / Identificar pieza libre con Catálogo
    public bool $modalHomologar = false;

    public ?int $homologarSolicitudId = null;

    public ?int $homologarCatalogoId = null;

    public bool $homologarCrearNuevo = false;

    public string $homologarNuevoNombre = '';

    public string $homologarNuevaCategoria = 'Otro';

    public string $homologarNuevaEspec = '';

    public ?string $homologarTextoTecnico = null;

    public int $homologarCantidadRequerida = 1;

    public bool $homologarEquipoTieneVarias = false;

    // Modal Generar Orden de Compra desde solicitudes (individual)
    public bool $modalGenerarOC = false;

    public ?int $ocProveedorId = null;

    public ?int $ocAlmacenId = null;

    public string $ocFechaCompra = '';

    public string $ocFolio = '';

    public string $ocTipoIva = 'INCLUIDO';

    public string $ocNotas = '';

    public array $ocItems = []; // [['catalogo_pieza_id', 'nombre', 'cantidad_solicitada', 'cantidad', 'precio', 'solicitud_ids', 'stock_actual', 'en_oc']]

    // Modal Unificado: Procesar Selección (Apartar stock + Generar OCs por proveedor + Excel automático)
    public bool $modalProcesarSeleccion = false;

    public array $procSeleccionIds = [];

    public array $procSinIdentificarItems = [];

    public array $procApartarItems = [];

    public array $procOcItems = [];

    public ?int $procProveedorGlobalId = null;

    public array $procFoliosPorProveedor = [];

    public ?int $procAlmacenId = null;

    public string $procFechaCompra = '';

    public string $procTipoIva = 'INCLUIDO';

    public string $procMoneda = 'MXN';

    public ?float $procTipoCambio = null;

    public string $procNotas = '';

    // Modal Reportar Error / Reasignar
    public bool $modalErrorReasignar = false;

    public ?int $errorSolicitudId = null;

    public string $motivoErrorReasignar = '';

    protected $queryString = [
        'tabVista' => ['except' => 'por_modelo'],
        'detalleMarca' => ['except' => null],
        'detalleModelo' => ['except' => null],
        'filtroEstatus' => ['except' => 'ACTIVAS'],
        'filtroMarca' => ['except' => 'TODAS'],
        'filtroCategoria' => ['except' => 'TODAS'],
        'filtroTecnico' => ['except' => 'TODOS'],
        'filtroPieza' => ['except' => 'TODOS'],
        'busqueda' => ['except' => ''],
        'ordenModelos' => ['except' => 'equipos_desc'],
    ];

    public function mount(): void
    {
        $this->autorizarGestion();
        $this->tecnicos = $this->cargarTecnicos();
        $this->piezas = CatalogoPieza::activos()->orderBy('categoria')->orderBy('nombre')->get(['id', 'nombre', 'categoria'])->toArray();
        $this->marcasDisponibles = $this->cargarMarcasDisponibles();
        $this->categoriasDisponibles = $this->cargarCategoriasDisponibles();
        $this->ocFechaCompra = now()->toDateString();

        // Si llegan por URL a detalle_modelo sin modelo válido, regresar a por_modelo
        if ($this->tabVista === 'detalle_modelo' && ($this->detalleModelo === null || $this->detalleMarca === null)) {
            $this->tabVista = 'por_modelo';
        }
    }

    public function render()
    {
        $this->autorizarGestion();

        $contadores = [
            'activas' => SolicitudPieza::whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS)->count(),
            'cerradas' => SolicitudPieza::whereIn('estatus', [SolicitudPieza::CONFIRMADA, SolicitudPieza::CANCELADA])->count(),
            'etapa_por_revisar' => SolicitudPieza::where(function ($q) {
                $q->whereIn('estatus', [SolicitudPieza::PENDIENTE, SolicitudPieza::REQUIERE_REASIGNACION])
                    ->orWhere(fn ($q2) => $q2->where('estatus', SolicitudPieza::PENDIENTE_COMPRA)->whereNull('compra_inventario_item_id'));
            })->count(),
            'etapa_en_compra' => SolicitudPieza::where('estatus', SolicitudPieza::PENDIENTE_COMPRA)
                ->whereNotNull('compra_inventario_item_id')
                ->count(),
            'etapa_listas' => SolicitudPieza::whereIn('estatus', [SolicitudPieza::APARTADA, SolicitudPieza::COMPRADA])->count(),
            'etapa_en_taller' => SolicitudPieza::where('estatus', SolicitudPieza::SURTIDA_INVENTARIO)->count(),
            'confirmadas' => SolicitudPieza::where('estatus', SolicitudPieza::CONFIRMADA)->count(),
            'pendientes' => SolicitudPieza::where('estatus', SolicitudPieza::PENDIENTE)->count(),
            'apartadas' => SolicitudPieza::where('estatus', SolicitudPieza::APARTADA)->count(),
            'surtidas' => SolicitudPieza::where('estatus', SolicitudPieza::SURTIDA_INVENTARIO)->count(),
            'pendientes_compra' => SolicitudPieza::where('estatus', SolicitudPieza::PENDIENTE_COMPRA)->count(),
            'por_generar_oc' => SolicitudPieza::where('estatus', SolicitudPieza::PENDIENTE_COMPRA)->whereNull('compra_inventario_item_id')->count(),
            'en_camino_oc' => SolicitudPieza::where('estatus', SolicitudPieza::PENDIENTE_COMPRA)
                ->whereNotNull('compra_inventario_item_id')
                ->whereHas('compraItem.compra', fn ($c) => $c->where('estatus', 'APROBADA'))
                ->count(),
            'compradas' => SolicitudPieza::where('estatus', SolicitudPieza::COMPRADA)->count(),
            'en_calidad' => SolicitudPieza::where('estatus', SolicitudPieza::CONFIRMADA)->where('funciono', true)->count(),
            'terminados' => SolicitudPieza::where('estatus', SolicitudPieza::CONFIRMADA)->where('funciono', true)->count(),
            'fallo_pieza' => SolicitudPieza::where('estatus', SolicitudPieza::REQUIERE_REASIGNACION)->count(),
            'canceladas' => SolicitudPieza::where('estatus', SolicitudPieza::CANCELADA)->count(),
        ];

        $necesitaTablaSolicitudes = in_array($this->tabVista, ['detalle_modelo', 'cerradas'], true);
        $solicitudes = $necesitaTablaSolicitudes
            ? $this->solicitudesQuery()->paginate(15)
            : null;

        // Mapas optimizados para la página actual (cero N+1)
        $equipoResumenMap = [];
        $radarStock = [];
        $radarEnOc = [];

        if ($solicitudes !== null) {
            $equipoIdsPagina = $solicitudes->getCollection()
                ->map(fn ($s) => $s->equipo_id ?: $s->asignacionEquipo?->equipo_id)
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (! empty($equipoIdsPagina)) {
                $activasPorEquipo = SolicitudPieza::query()
                    ->with(['catalogoPieza:id,nombre,categoria', 'compraItem.compra:id,folio,estatus'])
                    ->whereIn('equipo_id', $equipoIdsPagina)
                    ->whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS)
                    ->get([
                        'id',
                        'equipo_id',
                        'catalogo_pieza_id',
                        'categoria_solicitada',
                        'detalle_solicitado',
                        'descripcion_libre',
                        'estatus',
                        'inventario_pieza_id',
                        'compra_inventario_item_id',
                    ])
                    ->groupBy('equipo_id');

                foreach ($activasPorEquipo as $eqId => $lista) {
                    $totalAct = $lista->count();
                    $listasCount = $lista->filter(fn (SolicitudPieza $x) => $x->estaListaParaPaquete())->count();

                    $esperandoLista = [];
                    $esperandoEnOc = false;
                    foreach ($lista as $itemSib) {
                        if ($itemSib->estaListaParaPaquete() || $itemSib->estatus === SolicitudPieza::SURTIDA_INVENTARIO) {
                            continue;
                        }
                        $nombreCorto = $itemSib->catalogoPieza?->nombre ?: ($itemSib->categoria_solicitada_texto ?: $itemSib->titulo_solicitud);
                        if ($itemSib->estatus === SolicitudPieza::PENDIENTE_COMPRA && $itemSib->compra_inventario_item_id) {
                            $esperandoEnOc = true;
                            $ocSib = $itemSib->compraItem?->compra;
                            $ocRef = $ocSib?->folio ?: ($ocSib ? 'OC #'.$ocSib->id : 'en OC');
                            $esperandoLista[] = "{$nombreCorto} ({$ocRef})";
                        } else {
                            $esperandoLista[] = "{$nombreCorto} (Por revisar)";
                        }
                    }

                    $equipoResumenMap[(int) $eqId] = [
                        'total_activas' => $totalAct,
                        'listas' => $listasCount,
                        'paquete_completo' => $totalAct > 0 && $listasCount === $totalAct,
                        'esperando_en_oc' => $esperandoEnOc,
                        'esperando_texto' => ! empty($esperandoLista)
                            ? implode(', ', array_slice($esperandoLista, 0, 2)).(count($esperandoLista) > 2 ? '…' : '')
                            : null,
                    ];
                }
            }

            $catalogoIdsPagina = $solicitudes->getCollection()
                ->pluck('catalogo_pieza_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (! empty($catalogoIdsPagina)) {
                $radarStock = InventarioPieza::whereIn('catalogo_pieza_id', $catalogoIdsPagina)
                    ->where('cantidad_disponible', '>', 0)
                    ->selectRaw('catalogo_pieza_id, SUM(cantidad_disponible) as total')
                    ->groupBy('catalogo_pieza_id')
                    ->pluck('total', 'catalogo_pieza_id')
                    ->toArray();

                $radarEnOc = CompraInventarioItem::whereIn('catalogo_pieza_id', $catalogoIdsPagina)
                    ->whereHas('compra', fn ($c) => $c->whereIn('estatus', ['PENDIENTE_GERENTE', 'PENDIENTE_CEO', 'APROBADA']))
                    ->selectRaw('catalogo_pieza_id, SUM(cantidad) as total')
                    ->groupBy('catalogo_pieza_id')
                    ->pluck('total', 'catalogo_pieza_id')
                    ->toArray();
            }
        }

        $resumenModelos = $this->tabVista === 'por_modelo'
            ? $this->construirResumenModelos()
            : [
                'modelos' => [],
                'max_equipos' => 1,
                'total_equipos_filtrados' => 0,
                'total_solicitudes_filtradas' => 0,
            ];

        $detalleResumen = $this->tabVista === 'detalle_modelo'
            ? $this->construirResumenDetalleModelo()
            : [
                'tarjetas' => [],
                'total_equipos' => 0,
                'total_solicitudes' => 0,
                'etapas' => [
                    'por_revisar' => 0,
                    'en_compra' => 0,
                    'listas' => 0,
                    'en_taller' => 0,
                    'confirmadas' => 0,
                    'canceladas' => 0,
                ],
            ];

        $resumenSeleccion = (! empty($this->selected) && $necesitaTablaSolicitudes)
            ? $this->construirResumenSeleccion()
            : [
                'total' => 0,
                'para_procesar' => 0,
                'para_apartar' => 0,
                'para_oc' => 0,
                'equipos_listos_asignar' => 0,
                'equipos_no_listos' => 0,
                'sin_identificar' => 0,
            ];

        $homologarStockSeleccionado = ($this->modalHomologar && ! $this->homologarCrearNuevo && $this->homologarCatalogoId)
            ? (int) InventarioPieza::where('catalogo_pieza_id', (int) $this->homologarCatalogoId)
                ->where('cantidad_disponible', '>', 0)
                ->sum('cantidad_disponible')
            : null;

        $historialCompras = $this->tabVista === 'historial_compras'
            ? $this->construirHistorialCompras()
            : [
                'items' => null,
                'kpis' => [
                    'gasto_mxn' => 0.0,
                    'compras_count' => 0,
                    'ocs_count' => 0,
                    'piezas_sin_comprar' => 0,
                    'proveedor_top' => null,
                    'proveedor_top_count' => 0,
                ],
            ];

        $proveedoresOc = ($this->modalGenerarOC || $this->modalProcesarSeleccion || $this->tabVista === 'historial_compras')
            ? Proveedor::orderBy('nombre_empresa')->get(['id', 'nombre_empresa'])
            : collect();

        $almacenesOc = ($this->modalGenerarOC || $this->modalProcesarSeleccion)
            ? Almacen::where('activo', true)
                ->where(fn ($q) => $q->where('departamento_id', 1)->orWhereIn('clave', ['PIEZAS_PEND', 'PREPARACION', 'CEDIS']))
                ->orderBy('nombre')
                ->get(['id', 'nombre'])
            : collect();

        return view('livewire.inventario.gestion-solicitudes-piezas', [
            'solicitudes' => $solicitudes,
            'contadores' => $contadores,
            'equipoResumenMap' => $equipoResumenMap,
            'radarStock' => $radarStock,
            'radarEnOc' => $radarEnOc,
            'resumenModelos' => $resumenModelos,
            'detalleResumen' => $detalleResumen,
            'resumenSeleccion' => $resumenSeleccion,
            'homologarStockSeleccionado' => $homologarStockSeleccionado,
            'historialCompras' => $historialCompras,
            'filtrosActivosCount' => $this->contarFiltrosActivos(),
            'filtrosHistorialActivosCount' => $this->contarFiltrosHistorialActivos(),
            'proveedoresOc' => $proveedoresOc,
            'almacenesOc' => $almacenesOc,
            'categoriasCatalogo' => CatalogoPieza::CATEGORIAS,
        ])->layout('layouts.app');
    }

    // ══════════════════════════════════════════════════════════════════════
    // SURTIR O APARTAR STOCK DE INVENTARIO
    // ══════════════════════════════════════════════════════════════════════

    public function abrirModalApartar(int $solicitudId): void
    {
        $this->prepararModalInventario($solicitudId, 'apartar');
    }

    public function abrirModalSurtir(int $solicitudId): void
    {
        $this->prepararModalInventario($solicitudId, 'surtir');
    }

    private function prepararModalInventario(int $solicitudId, string $modo): void
    {
        $this->solicitudSeleccionada = SolicitudPieza::with([
            'catalogoPieza',
            'asignacionEquipo.equipo',
            'equipo',
            'solicitadoPor',
        ])->findOrFail($solicitudId);

        if ($modo === 'apartar') {
            if (! $this->solicitudSeleccionada->puedeApartarse() && $this->solicitudSeleccionada->estatus !== SolicitudPieza::APARTADA) {
                $this->dispatch('toast', type: 'error', message: 'Esta solicitud no se puede apartar en su estado actual.');

                return;
            }
        } elseif (! $this->solicitudSeleccionada->puedeSerSurtidaDesdeInventario()) {
            $this->dispatch('toast', type: 'error', message: 'Esta solicitud ya no puede surtirse desde inventario.');

            return;
        }

        // Si el equipo tiene más piezas que todavía faltan por llegar/apartar y eligió "surtir", cambiar automáticamente a "apartar"
        if ($modo === 'surtir' && $this->equipoTieneOtrasPiezasNoListas($this->solicitudSeleccionada)) {
            $modo = 'apartar';
        }

        $this->modoInventarioModal = $modo;
        $this->cargarPiezasDisponiblesPara($this->solicitudSeleccionada);

        $this->tecnicos = $this->cargarTecnicos();
        $this->tecnicoReasignadoId = $this->solicitudSeleccionada->reasignado_a_id
            ?: $this->solicitudSeleccionada->solicitado_por_id;

        $this->notasRespuesta = '';
        $this->modalSurtir = true;
    }

    private function cargarPiezasDisponiblesPara(SolicitudPieza $solicitud): void
    {
        $cantidadRequerida = max(1, (int) $solicitud->cantidad);

        if ($solicitud->catalogo_pieza_id) {
            $this->piezasDisponibles = InventarioPieza::where('catalogo_pieza_id', $solicitud->catalogo_pieza_id)
                ->where('cantidad_disponible', '>=', $cantidadRequerida)
                ->with(['almacen', 'catalogoPieza', 'compraItem.compra.proveedor', 'equipoOrigen'])
                ->get();
        } else {
            $categoriaInferida = $solicitud->categoria_solicitada_texto !== 'Otro'
                ? $solicitud->categoria_solicitada_texto
                : null;
            if ($categoriaInferida && ! CatalogoPieza::where('categoria', $categoriaInferida)->exists()) {
                $categoriaInferida = null;
            }

            $this->piezasDisponibles = InventarioPieza::where('cantidad_disponible', '>=', $cantidadRequerida)
                ->when($categoriaInferida, fn ($q) => $q->whereHas('catalogoPieza', fn ($q2) => $q2->where('categoria', $categoriaInferida)))
                ->with(['almacen', 'catalogoPieza', 'compraItem.compra.proveedor', 'equipoOrigen'])
                ->orderBy('catalogo_pieza_id')
                ->get();
        }

        $this->piezaSeleccionada = $this->piezasDisponibles->isNotEmpty()
            ? (int) $this->piezasDisponibles->first()->id
            : null;
    }

    private function equipoTieneOtrasPiezasNoListas(SolicitudPieza $solicitud): bool
    {
        $equipoId = $solicitud->equipo_id ?? $solicitud->asignacionEquipo?->equipo_id;
        if (! $equipoId) {
            return false;
        }

        return SolicitudPieza::query()
            ->where('equipo_id', $equipoId)
            ->where('id', '!=', $solicitud->id)
            ->whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS)
            ->get()
            ->contains(fn (SolicitudPieza $otra) => ! $otra->estaListaParaPaquete() && $otra->estatus !== SolicitudPieza::SURTIDA_INVENTARIO);
    }

    public function surtirDeInventario(): void
    {
        if (! $this->solicitudSeleccionada) {
            return;
        }

        if ($this->modoInventarioModal === 'apartar') {
            $this->validate([
                'piezaSeleccionada' => 'required|exists:inventario_piezas,id',
                'notasRespuesta' => 'nullable|string|max:500',
            ]);

            try {
                $this->solicitudSeleccionada->apartarDeInventario(
                    (int) $this->piezaSeleccionada,
                    auth()->id(),
                    $this->notasRespuesta ?: null
                );

                $this->dispatch('toast', type: 'success', message: 'Pieza apartada para este equipo. Ningún otro equipo podrá consumirla.');
                $this->cerrarModales();
            } catch (\Throwable $e) {
                $this->dispatch('toast', type: 'error', message: 'Error al apartar: '.$e->getMessage());
            }

            return;
        }

        // Si ya venía COMPRADA/APARTADA con inventario_pieza_id reservado, permitir conservarlo sin exigir nueva entrada disponible
        $invId = $this->piezaSeleccionada ?: $this->solicitudSeleccionada->inventario_pieza_id;
        if (! $invId) {
            $this->addError('piezaSeleccionada', 'Selecciona una entrada de inventario.');

            return;
        }

        $this->validate([
            'puntosOverride' => 'required|numeric|min:0.01',
            'tecnicoReasignadoId' => 'required|exists:users,id',
            'notasRespuesta' => 'nullable|string|max:500',
        ], [
            'puntosOverride.required' => 'Debes definir los puntos que recibirá el técnico por instalar la pieza.',
            'puntosOverride.min' => 'Los puntos deben ser mayor a 0.',
            'tecnicoReasignadoId.required' => 'Debes seleccionar a quien se reasigna la instalación.',
        ]);

        try {
            $this->solicitudSeleccionada->surtirDeInventario(
                (int) $invId,
                auth()->id(),
                $this->notasRespuesta ?: null,
                $this->tecnicoReasignadoId,
                $this->puntosOverride > 0 ? (float) $this->puntosOverride : null,
            );

            $this->dispatch('toast', type: 'success', message: 'Pieza asignada correctamente. El técnico ya puede instalarla.');
            $this->cerrarModales();
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: 'Error al surtir: '.$e->getMessage());
        }
    }

    /**
     * Aparta automáticamente en lote las solicitudes seleccionadas que tengan catálogo y existencia suficiente.
     */
    public function apartarSeleccionadasEnLote(): void
    {
        $this->autorizarGestion();

        if (empty($this->selected)) {
            $this->dispatch('toast', type: 'warning', message: 'Selecciona al menos una solicitud primero.');

            return;
        }

        $solicitudes = SolicitudPieza::whereIn('id', $this->selected)->orderBy('id')->get();
        $apartadas = 0;
        $omitidas = 0;

        foreach ($solicitudes as $sol) {
            if (! $sol->puedeApartarse() || ! $sol->catalogo_pieza_id) {
                $omitidas++;
                continue;
            }

            $necesaria = max(1, (int) $sol->cantidad);
            $inv = InventarioPieza::where('catalogo_pieza_id', $sol->catalogo_pieza_id)
                ->where('cantidad_disponible', '>=', $necesaria)
                ->orderBy('fecha_ingreso')
                ->orderBy('id')
                ->first();

            if (! $inv) {
                $omitidas++;
                continue;
            }

            try {
                $sol->apartarDeInventario($inv->id, auth()->id(), 'Apartado masivo automático');
                $apartadas++;
            } catch (\Throwable $e) {
                $omitidas++;
            }
        }

        $this->resetSelection();
        $this->dispatch(
            'toast',
            type: $apartadas > 0 ? 'success' : 'warning',
            message: "Apartadas: {$apartadas}. Omitidas (sin catálogo o sin stock): {$omitidas}."
        );
    }

    // ══════════════════════════════════════════════════════════════════════
    // ASIGNAR PAQUETE COMPLETO DE UN EQUIPO
    // ══════════════════════════════════════════════════════════════════════

    public function abrirModalPaqueteEquipo(int $equipoId): void
    {
        $this->autorizarGestion();

        $solicitudes = SolicitudPieza::with(['catalogoPieza', 'inventarioPieza.almacen', 'solicitadoPor', 'equipo'])
            ->where('equipo_id', $equipoId)
            ->whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS)
            ->orderBy('id')
            ->get();

        if ($solicitudes->isEmpty()) {
            $this->dispatch('toast', type: 'error', message: 'Este equipo no tiene solicitudes activas.');

            return;
        }

        $noListas = $solicitudes->filter(fn (SolicitudPieza $s) => ! $s->estaListaParaPaquete());
        if ($noListas->isNotEmpty()) {
            $this->dispatch('toast', type: 'error', message: 'Aún hay piezas sin apartar o por llegar en este equipo.');

            return;
        }

        $this->paqueteEquipoId = $equipoId;
        $this->paquetePiezas = $solicitudes->map(fn (SolicitudPieza $s) => [
            'id' => $s->id,
            'titulo' => $s->titulo_solicitud,
            'cantidad' => $s->cantidad,
            'inventario_id' => $s->inventario_pieza_id,
            'almacen' => $s->inventarioPieza?->almacen?->nombre,
        ])->all();

        $this->tecnicos = $this->cargarTecnicos();
        $this->tecnicoReasignadoId = $solicitudes->first()?->solicitado_por_id;
        $this->puntosOverride = null;
        $this->notasRespuesta = '';
        $this->modalPaqueteEquipo = true;
    }

    public function confirmarAsignarPaqueteEquipo(): void
    {
        $this->autorizarGestion();

        if (! $this->paqueteEquipoId) {
            return;
        }

        $this->validate([
            'tecnicoReasignadoId' => 'required|exists:users,id',
            'puntosOverride' => 'required|numeric|min:0.01',
            'notasRespuesta' => 'nullable|string|max:500',
        ], [
            'tecnicoReasignadoId.required' => 'Selecciona al técnico que instalará el paquete.',
            'puntosOverride.required' => 'Define la puntuación única para esta asignación.',
        ]);

        try {
            $asignadas = SolicitudPieza::asignarPaqueteEquipo(
                $this->paqueteEquipoId,
                auth()->id(),
                (int) $this->tecnicoReasignadoId,
                (float) $this->puntosOverride,
                $this->notasRespuesta ?: null
            );

            $this->dispatch('toast', type: 'success', message: "Se asignaron {$asignadas} pieza(s) juntas al técnico para instalarlas de una sola vez.");
            $this->cerrarModales();
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // ASIGNAR EN LOTE VARIOS EQUIPOS SELECCIONADOS
    // ══════════════════════════════════════════════════════════════════════

    public function abrirModalAsignarLote(): void
    {
        $this->autorizarGestion();

        $ids = array_map('intval', $this->selected);
        if (empty($ids)) {
            $this->dispatch('toast', type: 'warning', message: 'Selecciona al menos una solicitud lista para asignar en lote.');

            return;
        }

        $seleccionadas = SolicitudPieza::with(['equipo', 'asignacionEquipo.equipo'])
            ->whereIn('id', $ids)
            ->get();

        $equipoIds = $seleccionadas
            ->map(fn (SolicitudPieza $s) => (int) ($s->equipo_id ?: $s->asignacionEquipo?->equipo_id ?: 0))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if (empty($equipoIds)) {
            $this->dispatch('toast', type: 'error', message: 'No se encontraron equipos válidos en la selección.');

            return;
        }

        $activasPorEquipo = SolicitudPieza::with(['equipo', 'catalogoPieza', 'inventarioPieza.almacen'])
            ->whereIn('equipo_id', $equipoIds)
            ->whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS)
            ->orderBy('id')
            ->get()
            ->groupBy('equipo_id');

        $equiposListos = [];
        $equiposNoListos = [];

        foreach ($equipoIds as $eqId) {
            $lista = $activasPorEquipo->get($eqId, collect());
            $eq = $lista->first()?->equipo ?? \App\Models\Equipo::find($eqId);
            $etiqueta = $eq ? trim(($eq->numero_serie ?: "ID #{$eqId}").' ('.$eq->marca.' '.$eq->modelo.')') : "Equipo #{$eqId}";

            if ($lista->isEmpty()) {
                $equiposNoListos[] = $etiqueta.' — sin piezas activas';
                continue;
            }

            $todasListas = $lista->every(fn (SolicitudPieza $s) => $s->estaListaParaPaquete());
            if (! $todasListas) {
                $equiposNoListos[] = $etiqueta;
                continue;
            }

            $equiposListos[] = [
                'equipo_id' => $eqId,
                'serie' => $eq?->numero_serie ?: "ID #{$eqId}",
                'modelo' => trim(($eq?->marca ?? '').' '.($eq?->modelo ?? '')),
                'piezas_count' => $lista->count(),
                'piezas_resumen' => $lista->map(fn (SolicitudPieza $s) => $s->titulo_solicitud.($s->cantidad > 1 ? " ×{$s->cantidad}" : ''))->implode(', '),
            ];
        }

        if (! empty($equiposNoListos)) {
            $this->dispatch(
                'toast',
                type: 'error',
                message: 'Solo se pueden asignar en lote equipos que ya tengan TODAS sus piezas apartadas/recibidas. Incompletos o ya asignados: '.implode(' | ', array_slice($equiposNoListos, 0, 3))
            );

            return;
        }

        $this->loteEquiposAsignar = $equiposListos;
        $this->tecnicos = $this->cargarTecnicos();
        $this->tecnicoReasignadoId = null;
        $this->puntosOverride = null;
        $this->notasRespuesta = '';
        $this->modalAsignarLote = true;
    }

    public function confirmarAsignarLote(): void
    {
        $this->autorizarGestion();

        if (empty($this->loteEquiposAsignar)) {
            return;
        }

        $this->validate([
            'tecnicoReasignadoId' => 'required|exists:users,id',
            'puntosOverride' => 'required|numeric|min:0.01',
            'notasRespuesta' => 'nullable|string|max:500',
        ], [
            'tecnicoReasignadoId.required' => 'Selecciona al técnico que instalará los equipos seleccionados.',
            'puntosOverride.required' => 'Define la puntuación que aplicará para todos los equipos seleccionados.',
            'puntosOverride.min' => 'Los puntos deben ser mayor a 0.',
        ]);

        try {
            $totalEquipos = 0;
            $totalPiezas = 0;
            $puntosAplicados = (float) $this->puntosOverride;

            DB::transaction(function () use (&$totalEquipos, &$totalPiezas, $puntosAplicados) {
                foreach ($this->loteEquiposAsignar as $itemEq) {
                    $asignadas = SolicitudPieza::asignarPaqueteEquipo(
                        (int) $itemEq['equipo_id'],
                        auth()->id(),
                        (int) $this->tecnicoReasignadoId,
                        $puntosAplicados,
                        $this->notasRespuesta ?: null
                    );
                    $totalEquipos++;
                    $totalPiezas += $asignadas;
                }
            });

            $this->resetSelection();
            $this->cerrarModales();
            $this->dispatch('toast', type: 'success', message: "Se asignaron {$totalEquipos} equipo(s) ({$totalPiezas} pieza(s)) con {$puntosAplicados} pts por equipo.");
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: 'Error al asignar en lote: '.$e->getMessage());
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // HOMOLOGAR PIEZA LIBRE CON CATÁLOGO
    // ══════════════════════════════════════════════════════════════════════

    public function abrirModalHomologar(int $solicitudId): void
    {
        $this->autorizarGestion();

        $sol = SolicitudPieza::with(['equipo', 'asignacionEquipo.equipo'])->findOrFail($solicitudId);
        $this->homologarSolicitudId = $sol->id;
        $this->homologarCatalogoId = $sol->catalogo_pieza_id;
        $this->homologarCrearNuevo = false;
        $this->homologarNuevoNombre = $sol->detalle_solicitado_texto ?: $sol->titulo_solicitud;
        $this->homologarNuevaCategoria = in_array($sol->categoria_solicitada_texto, CatalogoPieza::CATEGORIAS, true)
            ? $sol->categoria_solicitada_texto
            : 'Otro';
        $this->homologarNuevaEspec = $sol->detalle_solicitado_texto ?? '';

        $eq = $sol->equipo ?? $sol->asignacionEquipo?->equipo;
        $eqLabel = $eq ? trim(($eq->marca ?? '').' '.($eq->modelo ?? '').($eq->numero_serie ? ' · '.$eq->numero_serie : '')) : null;
        $this->homologarTextoTecnico = trim(
            ($sol->categoria_solicitada_texto ? '['.$sol->categoria_solicitada_texto.'] ' : '').
            ($sol->detalle_solicitado_texto ?: $sol->titulo_solicitud).
            ($eqLabel ? ' — '.$eqLabel : '')
        );
        $this->homologarCantidadRequerida = max(1, (int) ($sol->cantidad ?? 1));

        $eqId = $sol->equipo_id ?: $sol->asignacionEquipo?->equipo_id;
        $this->homologarEquipoTieneVarias = $eqId
            ? SolicitudPieza::where('equipo_id', $eqId)->whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS)->count() > 1
            : false;

        $this->piezas = CatalogoPieza::activos()->orderBy('categoria')->orderBy('nombre')->get(['id', 'nombre', 'categoria'])->toArray();
        $this->modalHomologar = true;
    }

    public function guardarHomologacion(string $siguienteAccion = 'solo_guardar'): void
    {
        $this->autorizarGestion();

        if (! $this->homologarSolicitudId) {
            return;
        }

        $sol = SolicitudPieza::findOrFail($this->homologarSolicitudId);

        if ($this->homologarCrearNuevo) {
            $this->validate([
                'homologarNuevoNombre' => 'required|string|max:180',
                'homologarNuevaCategoria' => 'required|string|max:60',
                'homologarNuevaEspec' => 'nullable|string|max:255',
            ]);

            $pieza = CatalogoPieza::create([
                'nombre' => trim($this->homologarNuevoNombre),
                'categoria' => $this->homologarNuevaCategoria,
                'especificacion' => trim($this->homologarNuevaEspec) ?: null,
                'requiere_serie' => false,
                'activo' => true,
            ]);

            $catalogoId = $pieza->id;
        } else {
            $this->validate([
                'homologarCatalogoId' => 'required|exists:catalogo_piezas,id',
            ]);
            $catalogoId = (int) $this->homologarCatalogoId;
        }

        $sol->update(['catalogo_pieza_id' => $catalogoId]);
        $solId = (int) $sol->id;
        $this->piezas = CatalogoPieza::activos()->orderBy('categoria')->orderBy('nombre')->get(['id', 'nombre', 'categoria'])->toArray();

        $this->cerrarModales();

        if ($siguienteAccion === 'generar_oc') {
            $this->abrirModalGenerarOC($solId);

            return;
        }

        if ($siguienteAccion === 'apartar') {
            $this->abrirModalApartar($solId);

            return;
        }

        if ($siguienteAccion === 'asignar') {
            $this->abrirModalSurtir($solId);

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Pieza identificada y vinculada al Catálogo.');
    }

    // ══════════════════════════════════════════════════════════════════════
    // GENERAR ORDEN DE COMPRA DIRECTA DESDE SOLICITUDES
    // ══════════════════════════════════════════════════════════════════════

    public function abrirModalCompra(int $solicitudId): void
    {
        $this->solicitudSeleccionada = SolicitudPieza::findOrFail($solicitudId);

        if (! $this->solicitudSeleccionada->puedeSerGestionada() && $this->solicitudSeleccionada->estatus !== SolicitudPieza::PENDIENTE_COMPRA) {
            $this->dispatch('toast', type: 'error', message: 'Esta solicitud ya fue procesada.');

            return;
        }

        if ($this->solicitudSeleccionada->compra_inventario_item_id) {
            $this->dispatch('toast', type: 'warning', message: 'Esta solicitud ya está ligada a una Orden de Compra.');

            return;
        }

        $this->notasRespuesta = '';
        $this->modalCompra = true;
    }

    public function marcarPendienteCompra(): void
    {
        $this->validate([
            'notasRespuesta' => 'nullable|string|max:500',
        ]);

        try {
            $this->solicitudSeleccionada?->marcarPendienteCompra(
                auth()->id(),
                $this->notasRespuesta ?: null
            );

            $this->dispatch('toast', type: 'success', message: 'Solicitud marcada como pendiente de compra.');
            $this->cerrarModales();
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: 'Error: '.$e->getMessage());
        }
    }

    public function abrirModalGenerarOC(?int $solicitudId = null): void
    {
        $this->autorizarGestion();

        $ids = $solicitudId ? [$solicitudId] : array_map('intval', $this->selected);
        if (empty($ids)) {
            $this->dispatch('toast', type: 'warning', message: 'Selecciona al menos una solicitud para generar su Orden de Compra.');

            return;
        }

        $solicitudes = SolicitudPieza::with('catalogoPieza')
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        $esElegibleOc = fn (SolicitudPieza $s) => ! empty($s->catalogo_pieza_id)
            && empty($s->compra_inventario_item_id)
            && in_array($s->estatus, [
                SolicitudPieza::PENDIENTE,
                SolicitudPieza::PENDIENTE_COMPRA,
                SolicitudPieza::REQUIERE_REASIGNACION,
            ], true);

        if ($solicitudId !== null) {
            $unica = $solicitudes->first();
            if (! $unica || empty($unica->catalogo_pieza_id)) {
                $this->dispatch('toast', type: 'error', message: 'Esta solicitud está sin identificar. Usa primero "Identificar pieza".');

                return;
            }
            if (! empty($unica->compra_inventario_item_id)) {
                $this->dispatch('toast', type: 'warning', message: 'Esta solicitud ya tiene una Orden de Compra asignada.');

                return;
            }
            if (! $esElegibleOc($unica)) {
                $this->dispatch('toast', type: 'error', message: 'Solo se pueden enviar a Orden de Compra solicitudes por revisar.');

                return;
            }
        } else {
            $elegibles = $solicitudes->filter($esElegibleOc)->values();
            if ($elegibles->isEmpty()) {
                if ($solicitudes->contains(fn (SolicitudPieza $s) => empty($s->catalogo_pieza_id))) {
                    $this->dispatch('toast', type: 'error', message: 'Las solicitudes seleccionadas están sin identificar. Usa primero "Identificar pieza".');
                } elseif ($solicitudes->contains(fn (SolicitudPieza $s) => ! empty($s->compra_inventario_item_id))) {
                    $this->dispatch('toast', type: 'warning', message: 'Las solicitudes seleccionadas ya tienen una Orden de Compra asignada.');
                } else {
                    $this->dispatch('toast', type: 'error', message: 'Ninguna de las solicitudes seleccionadas está pendiente por comprar.');
                }

                return;
            }
            $solicitudes = $elegibles;
        }

        $agrupadas = $solicitudes->groupBy('catalogo_pieza_id');
        $catalogoIds = $agrupadas->keys()->all();

        $stockMap = InventarioPieza::whereIn('catalogo_pieza_id', $catalogoIds)
            ->where('cantidad_disponible', '>', 0)
            ->selectRaw('catalogo_pieza_id, SUM(cantidad_disponible) as total')
            ->groupBy('catalogo_pieza_id')
            ->pluck('total', 'catalogo_pieza_id')
            ->toArray();

        $enOcMap = CompraInventarioItem::whereIn('catalogo_pieza_id', $catalogoIds)
            ->whereHas('compra', fn ($c) => $c->whereIn('estatus', ['PENDIENTE_GERENTE', 'PENDIENTE_CEO', 'APROBADA']))
            ->selectRaw('catalogo_pieza_id, SUM(cantidad) as total')
            ->groupBy('catalogo_pieza_id')
            ->pluck('total', 'catalogo_pieza_id')
            ->toArray();

        $this->ocItems = [];
        foreach ($agrupadas as $catId => $lista) {
            $cat = $lista->first()->catalogoPieza;
            $cantSol = (int) $lista->sum('cantidad');

            $this->ocItems[] = [
                'catalogo_pieza_id' => (int) $catId,
                'nombre' => ($cat?->categoria ? "[{$cat->categoria}] " : '').($cat?->nombre ?? "Pieza #{$catId}"),
                'cantidad_solicitada' => $cantSol,
                'cantidad' => $cantSol, // puede pedir unidades adicionales para stock si gusta
                'precio' => 0,
                'solicitud_ids' => $lista->pluck('id')->all(),
                'stock_actual' => (int) ($stockMap[$catId] ?? 0),
                'en_oc' => (int) ($enOcMap[$catId] ?? 0),
            ];
        }

        $almacenDefault = Almacen::where('activo', true)
            ->where('clave', 'PIEZAS_PEND')
            ->value('id')
            ?? Almacen::where('activo', true)->where('departamento_id', 1)->value('id');

        $this->ocProveedorId = null;
        $this->ocAlmacenId = $almacenDefault;
        $this->ocFechaCompra = now()->toDateString();
        $this->ocFolio = '';
        $this->ocTipoIva = 'INCLUIDO';
        $this->ocNotas = '';
        $this->modalGenerarOC = true;
    }

    public function generarOrdenCompraDesdeSolicitudes(): void
    {
        $this->autorizarGestion();

        $this->ocFolio = trim($this->ocFolio);

        $this->validate([
            'ocProveedorId' => 'required|exists:proveedores,id',
            'ocAlmacenId' => 'required|exists:almacenes,id',
            'ocFechaCompra' => 'required|date',
            'ocFolio' => 'required|string|max:100',
            'ocTipoIva' => 'required|in:INCLUIDO,MAS_IVA,EXENTO',
            'ocItems' => 'required|array|min:1',
            'ocItems.*.cantidad' => 'required|integer|min:1',
            'ocItems.*.precio' => 'required|numeric|min:0',
        ], [
            'ocProveedorId.required' => 'Selecciona un proveedor.',
            'ocAlmacenId.required' => 'Selecciona el almacén receptor de Preparación.',
            'ocFolio.required' => 'El folio / factura es obligatorio para generar la Orden de Compra.',
        ]);

        foreach ($this->ocItems as $it) {
            if ((int) $it['cantidad'] < (int) $it['cantidad_solicitada']) {
                $this->dispatch('toast', type: 'error', message: "La cantidad a comprar de '{$it['nombre']}' no puede ser menor a la solicitada ({$it['cantidad_solicitada']}).");

                return;
            }
        }

        try {
            $compra = DB::transaction(function () {
                $sub = 0.0;
                foreach ($this->ocItems as $it) {
                    $sub += ((float) $it['cantidad'] * (float) $it['precio']);
                }

                if ($this->ocTipoIva === 'MAS_IVA') {
                    $iva = round($sub * 0.16, 2);
                    $total = round($sub + $iva, 2);
                    $subtotalFinal = round($sub, 2);
                } elseif ($this->ocTipoIva === 'INCLUIDO') {
                    $total = round($sub, 2);
                    $subtotalFinal = round($sub / 1.16, 2);
                    $iva = round($total - $subtotalFinal, 2);
                } else {
                    $iva = 0.0;
                    $total = round($sub, 2);
                    $subtotalFinal = round($sub, 2);
                }

                $esGerente = auth()->user()?->tienePermiso('prep.compras.aprobar_gerente')
                    || auth()->user()?->tienePermiso('prep.compras.aprobar_ceo');
                $estatusOC = $esGerente ? 'PENDIENTE_CEO' : 'PENDIENTE_GERENTE';

                $compra = CompraInventario::create([
                    'proveedor_id' => $this->ocProveedorId,
                    'fecha_compra' => $this->ocFechaCompra,
                    'folio' => trim($this->ocFolio) ?: null,
                    'notas' => trim($this->ocNotas) ?: 'Orden generada desde Gestión de Solicitudes de Piezas.',
                    'subtotal' => $subtotalFinal,
                    'iva' => $iva,
                    'total' => $total,
                    'tipo_iva' => $this->ocTipoIva,
                    'moneda' => 'MXN',
                    'registrado_por_id' => auth()->id(),
                    'area' => CompraInventario::AREA_PREPARACION,
                    'estatus' => $estatusOC,
                ]);

                $folioOC = $compra->folio ?: ('OC-'.$compra->id);

                foreach ($this->ocItems as $it) {
                    $solIds = array_map('intval', $it['solicitud_ids']);
                    $solicitudesLocked = SolicitudPieza::whereIn('id', $solIds)->lockForUpdate()->get();

                    foreach ($solicitudesLocked as $sol) {
                        if ($sol->compra_inventario_item_id) {
                            throw new \RuntimeException("La solicitud #{$sol->id} ya tiene una Orden de Compra asignada.");
                        }
                    }

                    $compraItem = CompraInventarioItem::create([
                        'compra_inventario_id' => $compra->id,
                        'catalogo_pieza_id' => (int) $it['catalogo_pieza_id'],
                        'cantidad' => (int) $it['cantidad'],
                        'precio_unitario' => (float) $it['precio'],
                        'almacen_id' => (int) $this->ocAlmacenId,
                        'notas' => 'Solicitudes: #'.implode(', #', $solIds),
                    ]);

                    foreach ($solicitudesLocked as $sol) {
                        $sol->marcarPendienteCompra(
                            auth()->id(),
                            "Incluida en {$folioOC}",
                            $compraItem->id
                        );
                    }
                }

                return $compra;
            });

            $this->resetSelection();
            $this->cerrarModales();
            $this->dispatch('toast', type: 'success', message: 'Orden de Compra #'.$compra->id.' generada y vinculada a las solicitudes.');
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: 'Error al generar OC: '.$e->getMessage());
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // PROCESAMIENTO UNIFICADO DE SELECCIÓN (APARTAR STOCK + OCs POR PROVEEDOR + EXCEL)
    // ══════════════════════════════════════════════════════════════════════

    public function abrirModalProcesarSeleccion(): void
    {
        $this->autorizarGestion();

        $ids = array_values(array_filter(array_map('intval', $this->selected)));
        if (empty($ids)) {
            $this->dispatch('toast', type: 'warning', message: 'Selecciona al menos una solicitud para procesarla.');

            return;
        }

        if (! $this->cargarDatosProcesarSeleccion($ids, true)) {
            return;
        }

        $this->modalProcesarSeleccion = true;
    }

    protected function cargarDatosProcesarSeleccion(array $ids, bool $resetCabecera = true): bool
    {
        $solicitudes = SolicitudPieza::with(['catalogoPieza', 'equipo', 'asignacionEquipo.equipo', 'solicitadoPor'])
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        $esPorRevisar = fn (SolicitudPieza $s) => empty($s->compra_inventario_item_id)
            && in_array($s->estatus, [
                SolicitudPieza::PENDIENTE,
                SolicitudPieza::PENDIENTE_COMPRA,
                SolicitudPieza::REQUIERE_REASIGNACION,
            ], true);

        $porRevisar = $solicitudes->filter($esPorRevisar)->values();
        if ($porRevisar->isEmpty()) {
            if ($solicitudes->contains(fn (SolicitudPieza $s) => ! empty($s->compra_inventario_item_id))) {
                $this->dispatch('toast', type: 'warning', message: 'Las solicitudes seleccionadas ya están ligadas a una Orden de Compra.');
            } else {
                $this->dispatch('toast', type: 'error', message: 'Ninguna de las solicitudes seleccionadas está en etapa Por revisar.');
            }

            return false;
        }

        $this->procSeleccionIds = $porRevisar->pluck('id')->map(fn ($id) => (int) $id)->all();

        $sinIdentificar = $porRevisar->filter(fn (SolicitudPieza $s) => empty($s->catalogo_pieza_id))->values();
        $elegibles = $porRevisar->filter(fn (SolicitudPieza $s) => ! empty($s->catalogo_pieza_id))->values();

        // Apartado 0: Piezas libres sin identificar
        $this->procSinIdentificarItems = [];
        foreach ($sinIdentificar as $solLibre) {
            $eqL = $solLibre->equipo ?? $solLibre->asignacionEquipo?->equipo;
            $catTxt = $solLibre->categoria_solicitada_texto;
            $detTxt = $solLibre->detalle_solicitado_texto;
            $this->procSinIdentificarItems[] = [
                'solicitud_id' => (int) $solLibre->id,
                'marca' => $eqL?->marca ?? 'Sin marca',
                'modelo' => $eqL?->modelo ?? 'Sin modelo',
                'serie' => $eqL?->numero_serie ?? 'S/N',
                'texto_tecnico' => trim(($catTxt ? "[{$catTxt}] " : '').($detTxt ?: $solLibre->titulo_solicitud)),
                'cantidad' => max(1, (int) ($solLibre->cantidad ?? 1)),
                'crear_nuevo' => false,
                'catalogo_pieza_id' => null,
                'nuevo_nombre' => $detTxt ?: $solLibre->titulo_solicitud,
                'nueva_categoria' => in_array($catTxt, CatalogoPieza::CATEGORIAS, true) ? $catTxt : 'Otro',
            ];
        }

        if ($sinIdentificar->isNotEmpty()) {
            $this->piezas = CatalogoPieza::activos()->orderBy('categoria')->orderBy('nombre')->get(['id', 'nombre', 'categoria'])->toArray();
        }

        // Conservar valores ya capturados en OC (proveedor/precio/cantidad) si estamos recalculando
        $prevOcMap = [];
        if (! $resetCabecera) {
            foreach ($this->procOcItems as $prev) {
                $prevOcMap[(int) $prev['catalogo_pieza_id']] = $prev;
            }
        }

        $catalogoIds = $elegibles->pluck('catalogo_pieza_id')->unique()->values()->all();

        // Entradas reales con existencia para simular el corte exacto (FIFO) entre Apartar vs Comprar
        $entradasInventario = ! empty($catalogoIds)
            ? InventarioPieza::with('almacen:id,nombre')
                ->whereIn('catalogo_pieza_id', $catalogoIds)
                ->where('cantidad_disponible', '>', 0)
                ->orderBy('fecha_ingreso')
                ->orderBy('id')
                ->get()
            : collect();

        $entradasPorCat = [];
        $virtualDisp = [];
        foreach ($entradasInventario as $ent) {
            $entradasPorCat[(int) $ent->catalogo_pieza_id][] = $ent;
            $virtualDisp[(int) $ent->id] = (int) $ent->cantidad_disponible;
        }

        $enOcMap = ! empty($catalogoIds)
            ? CompraInventarioItem::whereIn('catalogo_pieza_id', $catalogoIds)
                ->whereHas('compra', fn ($c) => $c->whereIn('estatus', ['PENDIENTE_GERENTE', 'PENDIENTE_CEO', 'APROBADA']))
                ->selectRaw('catalogo_pieza_id, SUM(cantidad) as total')
                ->groupBy('catalogo_pieza_id')
                ->pluck('total', 'catalogo_pieza_id')
                ->toArray()
            : [];

        $this->procApartarItems = [];
        $faltantesPorCat = [];

        foreach ($elegibles as $sol) {
            $catId = (int) $sol->catalogo_pieza_id;
            $cantReq = max(1, (int) ($sol->cantidad ?? 1));
            $eq = $sol->equipo ?? $sol->asignacionEquipo?->equipo;
            $tec = $sol->solicitadoPor;
            $piezaTxt = ($sol->catalogoPieza?->categoria ? '['.$sol->catalogoPieza->categoria.'] ' : '').($sol->catalogoPieza?->nombre ?? "Pieza #{$catId}");

            $entradaAsignada = null;
            if ($sol->puedeApartarse() && ! empty($entradasPorCat[$catId])) {
                foreach ($entradasPorCat[$catId] as $candidata) {
                    if (($virtualDisp[(int) $candidata->id] ?? 0) >= $cantReq) {
                        $entradaAsignada = $candidata;
                        $virtualDisp[(int) $candidata->id] -= $cantReq;
                        break;
                    }
                }
            }

            if ($entradaAsignada !== null) {
                $this->procApartarItems[] = [
                    'solicitud_id' => (int) $sol->id,
                    'catalogo_pieza_id' => $catId,
                    'inventario_id' => (int) $entradaAsignada->id,
                    'almacen_nombre' => $entradaAsignada->almacen?->nombre ?? 'Almacén',
                    'marca' => $eq?->marca ?? 'Sin marca',
                    'modelo' => $eq?->modelo ?? 'Sin modelo',
                    'serie' => $eq?->numero_serie ?? 'S/N',
                    'pieza' => $piezaTxt,
                    'cantidad' => $cantReq,
                    'tecnico' => trim(($tec?->nombre ?? '').' '.($tec?->apellido_paterno ?? '')),
                ];
            } else {
                $faltantesPorCat[$catId][] = $sol;
            }
        }

        $this->procOcItems = [];
        foreach ($faltantesPorCat as $catId => $listaFaltantes) {
            $first = $listaFaltantes[0];
            $cat = $first->catalogoPieza;
            $cantSol = 0;
            $modelosSet = [];
            $solIds = [];

            foreach ($listaFaltantes as $sf) {
                $cantSol += max(1, (int) ($sf->cantidad ?? 1));
                $solIds[] = (int) $sf->id;
                $eqF = $sf->equipo ?? $sf->asignacionEquipo?->equipo;
                if ($eqF) {
                    $modTxt = trim(($eqF->marca ?? '').' '.($eqF->modelo ?? ''));
                    if ($modTxt !== '') {
                        $modelosSet[$modTxt] = ($modelosSet[$modTxt] ?? 0) + 1;
                    }
                }
            }

            $modelosPartes = [];
            foreach ($modelosSet as $mNom => $mCnt) {
                $modelosPartes[] = $mCnt > 1 ? "{$mNom} ({$mCnt})" : $mNom;
            }

            $prev = $prevOcMap[(int) $catId] ?? null;

            $this->procOcItems[] = [
                'catalogo_pieza_id' => (int) $catId,
                'nombre' => ($cat?->categoria ? "[{$cat->categoria}] " : '').($cat?->nombre ?? "Pieza #{$catId}"),
                'cantidad_solicitada' => $cantSol,
                'cantidad' => $prev ? max($cantSol, (int) $prev['cantidad']) : $cantSol,
                'proveedor_id' => $prev['proveedor_id'] ?? ($this->procProveedorGlobalId ?: null),
                'precio' => $prev['precio'] ?? 0,
                'solicitud_ids' => $solIds,
                'modelos_resumen' => implode(', ', $modelosPartes),
                'en_oc' => (int) ($enOcMap[$catId] ?? 0),
            ];
        }

        if ($resetCabecera) {
            $almacenDefault = Almacen::where('activo', true)
                ->where('clave', 'PIEZAS_PEND')
                ->value('id')
                ?? Almacen::where('activo', true)->where('departamento_id', 1)->value('id');

            $this->procProveedorGlobalId = null;
            $this->procFoliosPorProveedor = [];
            $this->procAlmacenId = $almacenDefault;
            $this->procFechaCompra = now()->toDateString();
            $this->procTipoIva = 'INCLUIDO';
            $this->procMoneda = 'MXN';
            $this->procTipoCambio = null;
            $this->procNotas = '';
        }

        return true;
    }

    public function identificarYRecalcularProcesamiento(): void
    {
        $this->autorizarGestion();

        if (empty($this->procSinIdentificarItems)) {
            return;
        }

        $rules = [];
        $messages = [];
        foreach ($this->procSinIdentificarItems as $idx => $item) {
            if (! empty($item['crear_nuevo'])) {
                $rules["procSinIdentificarItems.{$idx}.nuevo_nombre"] = 'required|string|max:180';
                $rules["procSinIdentificarItems.{$idx}.nueva_categoria"] = 'required|string|max:60';
                $messages["procSinIdentificarItems.{$idx}.nuevo_nombre.required"] = 'Escribe el nombre oficial para dar de alta la pieza.';
            } else {
                $rules["procSinIdentificarItems.{$idx}.catalogo_pieza_id"] = 'required|exists:catalogo_piezas,id';
                $messages["procSinIdentificarItems.{$idx}.catalogo_pieza_id.required"] = 'Elige una pieza del catálogo o marca "Nueva".';
            }
        }

        $this->validate($rules, $messages);

        $identificadas = 0;
        DB::transaction(function () use (&$identificadas) {
            foreach ($this->procSinIdentificarItems as $item) {
                if (! empty($item['crear_nuevo'])) {
                    $pieza = CatalogoPieza::firstOrCreate(
                        [
                            'nombre' => trim((string) $item['nuevo_nombre']),
                            'categoria' => (string) $item['nueva_categoria'],
                        ],
                        [
                            'requiere_serie' => false,
                            'activo' => true,
                        ]
                    );
                    $catalogoId = (int) $pieza->id;
                } else {
                    $catalogoId = (int) $item['catalogo_pieza_id'];
                }

                $sol = SolicitudPieza::lockForUpdate()->find((int) $item['solicitud_id']);
                if ($sol && empty($sol->catalogo_pieza_id)) {
                    $sol->update(['catalogo_pieza_id' => $catalogoId]);
                    $identificadas++;
                }
            }
        });

        $this->piezas = CatalogoPieza::activos()->orderBy('categoria')->orderBy('nombre')->get(['id', 'nombre', 'categoria'])->toArray();
        $this->cargarDatosProcesarSeleccion($this->procSeleccionIds, false);

        $this->dispatch('toast', type: 'success', message: "{$identificadas} pieza(s) identificada(s) y clasificadas automáticamente en Apartado / Compra.");
    }

    public function updatedProcProveedorGlobalId($value): void
    {
        $provId = $value ? (int) $value : null;
        foreach ($this->procOcItems as $idx => $item) {
            $this->procOcItems[$idx]['proveedor_id'] = $provId;
        }
    }

    public function confirmarProcesarSeleccion()
    {
        $this->autorizarGestion();

        if (! empty($this->procSinIdentificarItems)) {
            $this->dispatch('toast', type: 'warning', message: 'Primero identifica las piezas del Apartado 0 usando "Identificar y recalcular".');

            return null;
        }

        if (empty($this->procApartarItems) && empty($this->procOcItems)) {
            $this->dispatch('toast', type: 'warning', message: 'No hay partidas para procesar.');

            return null;
        }

        if (! empty($this->procOcItems)) {
            $rules = [
                'procAlmacenId' => 'required|exists:almacenes,id',
                'procFechaCompra' => 'required|date',
                'procTipoIva' => 'required|in:INCLUIDO,MAS_IVA,EXENTO',
                'procMoneda' => 'required|in:MXN,USD',
                'procOcItems' => 'required|array|min:1',
                'procOcItems.*.proveedor_id' => 'required|exists:proveedores,id',
                'procOcItems.*.cantidad' => 'required|integer|min:1',
                'procOcItems.*.precio' => 'required|numeric|min:0',
            ];
            $messages = [
                'procAlmacenId.required' => 'Selecciona el almacén receptor.',
                'procFechaCompra.required' => 'Indica la fecha de compra.',
                'procOcItems.*.proveedor_id.required' => 'Selecciona el proveedor para cada pieza a comprar.',
                'procOcItems.*.precio.required' => 'Indica el costo unitario de cada pieza.',
                'procTipoCambio.required' => 'Indica el tipo de cambio para compras en USD.',
            ];
            if ($this->procMoneda === 'USD') {
                $rules['procTipoCambio'] = 'required|numeric|min:0.01';
            }

            $provIdsUnicos = collect($this->procOcItems)
                ->pluck('proveedor_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            foreach ($provIdsUnicos as $pid) {
                $this->procFoliosPorProveedor[$pid] = trim((string) ($this->procFoliosPorProveedor[$pid] ?? ''));
                $rules["procFoliosPorProveedor.{$pid}"] = 'required|string|max:100';
                $messages["procFoliosPorProveedor.{$pid}.required"] = 'El folio / factura es obligatorio para generar la OC de este proveedor.';
            }

            $this->validate($rules, $messages);

            foreach ($this->procOcItems as $it) {
                if ((int) $it['cantidad'] < (int) $it['cantidad_solicitada']) {
                    $this->dispatch('toast', type: 'error', message: "La cantidad a comprar de '{$it['nombre']}' no puede ser menor a la solicitada ({$it['cantidad_solicitada']}).");

                    return null;
                }
            }
        }

        try {
            $filasCompraExcel = [];
            $filasApartadasExcel = [];
            $apartadasCount = 0;
            $ocsCreadasIds = [];

            DB::transaction(function () use (&$filasCompraExcel, &$filasApartadasExcel, &$apartadasCount, &$ocsCreadasIds) {
                // 1) Apartar stock disponible en almacén
                foreach ($this->procApartarItems as $apItem) {
                    $sol = SolicitudPieza::with(['equipo', 'asignacionEquipo.equipo', 'catalogoPieza', 'solicitadoPor'])
                        ->lockForUpdate()
                        ->find((int) $apItem['solicitud_id']);

                    if (! $sol || ! $sol->puedeApartarse()) {
                        throw new \RuntimeException('La solicitud #'.($apItem['solicitud_id'] ?? '?').' ya cambió de estatus. Vuelve a abrir el procesamiento.');
                    }

                    $cantReq = max(1, (int) ($sol->cantidad ?? 1));
                    $inv = InventarioPieza::with('almacen:id,nombre')
                        ->where('id', (int) $apItem['inventario_id'])
                        ->where('cantidad_disponible', '>=', $cantReq)
                        ->lockForUpdate()
                        ->first();

                    if (! $inv) {
                        $inv = InventarioPieza::with('almacen:id,nombre')
                            ->where('catalogo_pieza_id', (int) $sol->catalogo_pieza_id)
                            ->where('cantidad_disponible', '>=', $cantReq)
                            ->orderBy('fecha_ingreso')
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->first();
                    }

                    if (! $inv) {
                        throw new \RuntimeException("El stock de '{$apItem['pieza']}' cambió mientras confirmabas. Reabre Procesar selección para recalcular.");
                    }

                    $sol->apartarDeInventario($inv->id, auth()->id(), 'Apartado en procesamiento unificado');
                    $apartadasCount++;

                    $eq = $sol->equipo ?? $sol->asignacionEquipo?->equipo;
                    $tec = $sol->solicitadoPor;
                    $filasApartadasExcel[] = [
                        'almacen' => $inv->almacen?->nombre ?? 'Almacén',
                        'inventario_id' => $inv->id,
                        'marca' => $eq?->marca ?? '',
                        'modelo' => $eq?->modelo ?? '',
                        'serie' => $eq?->numero_serie ?? '',
                        'pieza' => ($sol->catalogoPieza?->categoria ? $sol->catalogoPieza->categoria.' — ' : '').($sol->catalogoPieza?->nombre ?? $sol->titulo_solicitud),
                        'cantidad' => $cantReq,
                        'tecnico' => trim(($tec?->nombre ?? '').' '.($tec?->apellido_paterno ?? '')),
                    ];
                }

                // 2) Crear 1 Orden de Compra por cada proveedor elegido
                if (! empty($this->procOcItems)) {
                    $esGerente = auth()->user()?->tienePermiso('prep.compras.aprobar_gerente')
                        || auth()->user()?->tienePermiso('prep.compras.aprobar_ceo');
                    $estatusOC = $esGerente ? 'PENDIENTE_CEO' : 'PENDIENTE_GERENTE';

                    $almacenDestinoNombre = Almacen::where('id', (int) $this->procAlmacenId)->value('nombre') ?? 'Almacén';
                    $porProveedor = collect($this->procOcItems)->groupBy(fn ($row) => (int) $row['proveedor_id']);
                    $proveedoresNombres = Proveedor::whereIn('id', $porProveedor->keys()->all())
                        ->pluck('nombre_empresa', 'id')
                        ->toArray();

                    foreach ($porProveedor as $provId => $partidasProv) {
                        $sub = 0.0;
                        foreach ($partidasProv as $it) {
                            $sub += ((float) $it['cantidad'] * (float) $it['precio']);
                        }

                        if ($this->procTipoIva === 'MAS_IVA') {
                            $iva = round($sub * 0.16, 2);
                            $total = round($sub + $iva, 2);
                            $subtotalFinal = round($sub, 2);
                        } elseif ($this->procTipoIva === 'INCLUIDO') {
                            $total = round($sub, 2);
                            $subtotalFinal = round($sub / 1.16, 2);
                            $iva = round($total - $subtotalFinal, 2);
                        } else {
                            $iva = 0.0;
                            $total = round($sub, 2);
                            $subtotalFinal = round($sub, 2);
                        }

                        $folioProv = trim((string) ($this->procFoliosPorProveedor[$provId] ?? '')) ?: null;

                        $compra = CompraInventario::create([
                            'proveedor_id' => (int) $provId,
                            'fecha_compra' => $this->procFechaCompra,
                            'folio' => $folioProv,
                            'notas' => trim($this->procNotas) ?: 'Orden generada desde Gestión de Solicitudes de Piezas.',
                            'subtotal' => $subtotalFinal,
                            'iva' => $iva,
                            'total' => $total,
                            'tipo_iva' => $this->procTipoIva,
                            'moneda' => $this->procMoneda,
                            'tipo_cambio' => $this->procMoneda === 'USD' ? (float) $this->procTipoCambio : null,
                            'registrado_por_id' => auth()->id(),
                            'area' => CompraInventario::AREA_PREPARACION,
                            'estatus' => $estatusOC,
                        ]);

                        $ocsCreadasIds[] = $compra->id;
                        $folioOC = $compra->folio ?: ('OC-'.$compra->id);
                        $provNombre = $proveedoresNombres[$provId] ?? ('Proveedor #'.$provId);

                        foreach ($partidasProv as $it) {
                            $solIds = array_map('intval', $it['solicitud_ids']);
                            $solicitudesLocked = SolicitudPieza::with(['equipo', 'asignacionEquipo.equipo', 'catalogoPieza'])
                                ->whereIn('id', $solIds)
                                ->lockForUpdate()
                                ->get();

                            foreach ($solicitudesLocked as $sol) {
                                if ($sol->compra_inventario_item_id) {
                                    throw new \RuntimeException("La solicitud #{$sol->id} ya tiene una Orden de Compra asignada.");
                                }
                            }

                            $compraItem = CompraInventarioItem::create([
                                'compra_inventario_id' => $compra->id,
                                'catalogo_pieza_id' => (int) $it['catalogo_pieza_id'],
                                'cantidad' => (int) $it['cantidad'],
                                'precio_unitario' => (float) $it['precio'],
                                'almacen_id' => (int) $this->procAlmacenId,
                                'notas' => 'Solicitudes: #'.implode(', #', $solIds),
                            ]);

                            foreach ($solicitudesLocked as $sol) {
                                $sol->marcarPendienteCompra(
                                    auth()->id(),
                                    "Incluida en {$folioOC}",
                                    $compraItem->id
                                );

                                $eq = $sol->equipo ?? $sol->asignacionEquipo?->equipo;
                                $filasCompraExcel[] = [
                                    'oc_folio' => $folioOC,
                                    'proveedor' => $provNombre,
                                    'fecha_compra' => $this->procFechaCompra,
                                    'marca' => $eq?->marca ?? '',
                                    'modelo' => $eq?->modelo ?? '',
                                    'serie' => $eq?->numero_serie ?? '',
                                    'pieza' => ($sol->catalogoPieza?->categoria ? $sol->catalogoPieza->categoria.' — ' : '').($sol->catalogoPieza?->nombre ?? $it['nombre']),
                                    'cantidad' => max(1, (int) ($sol->cantidad ?? 1)),
                                    'costo_unitario' => (float) $it['precio'],
                                    'moneda' => $this->procMoneda,
                                    'almacen' => $almacenDestinoNombre,
                                ];
                            }

                            $excedente = (int) $it['cantidad'] - (int) $it['cantidad_solicitada'];
                            if ($excedente > 0) {
                                $filasCompraExcel[] = [
                                    'oc_folio' => $folioOC,
                                    'proveedor' => $provNombre,
                                    'fecha_compra' => $this->procFechaCompra,
                                    'marca' => '—',
                                    'modelo' => 'Stock libre adicional',
                                    'serie' => '—',
                                    'pieza' => $it['nombre'],
                                    'cantidad' => $excedente,
                                    'costo_unitario' => (float) $it['precio'],
                                    'moneda' => $this->procMoneda,
                                    'almacen' => $almacenDestinoNombre,
                                ];
                            }
                        }
                    }
                }
            });

            $this->resetSelection();
            $this->cerrarModales();

            $partesMsg = [];
            if ($apartadasCount > 0) {
                $partesMsg[] = "{$apartadasCount} pieza(s) apartada(s) de stock";
            }
            if (! empty($ocsCreadasIds)) {
                $partesMsg[] = count($ocsCreadasIds).' OC generada(s) (#'.implode(', #', $ocsCreadasIds).')';
            }
            $this->dispatch('toast', type: 'success', message: 'Procesamiento completado: '.implode(' y ', $partesMsg).'. Descargando resumen Excel...');

            $fileName = 'pendientes_compra_y_apartados_'.now()->format('Ymd_His').'.xlsx';

            return Excel::download(new ResumenProcesamientoPiezasExport($filasCompraExcel, $filasApartadasExcel), $fileName);
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: 'Error al procesar selección: '.$e->getMessage());

            return null;
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // REPORTAR ERROR / REASIGNAR PIEZA EQUIVOCADA
    // ══════════════════════════════════════════════════════════════════════

    public function abrirModalErrorReasignar(int $solicitudId): void
    {
        $this->autorizarGestion();

        $sol = SolicitudPieza::findOrFail($solicitudId);
        if (! $sol->puedeReportarError()) {
            $this->dispatch('toast', type: 'error', message: 'Esta solicitud ya no permite reportar error.');

            return;
        }

        $this->errorSolicitudId = $sol->id;
        $this->motivoErrorReasignar = '';
        $this->modalErrorReasignar = true;
    }

    public function confirmarErrorReasignar(): void
    {
        $this->autorizarGestion();

        $this->validate([
            'motivoErrorReasignar' => 'required|string|min:5|max:500',
        ]);

        try {
            $sol = SolicitudPieza::findOrFail($this->errorSolicitudId);
            $sol->marcarErrorReasignar(auth()->id(), $this->motivoErrorReasignar);

            $this->dispatch('toast', type: 'success', message: 'Se registró el error y se liberó la reserva anterior para poder asignar o pedir la pieza correcta.');
            $this->cerrarModales();
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // CANCELAR (SOLO PAQUETE COMPLETO DEL EQUIPO)
    // ══════════════════════════════════════════════════════════════════════

    public function abrirModalCancelar(int $solicitudId): void
    {
        $this->solicitudSeleccionada = SolicitudPieza::findOrFail($solicitudId);

        if (! $this->solicitudSeleccionada->puedeCancelarse()) {
            $this->dispatch('toast', type: 'error', message: 'Esta solicitud ya no puede cancelarse.');

            return;
        }

        $equipoId = $this->solicitudSeleccionada->equipo_id ?? $this->solicitudSeleccionada->asignacionEquipo?->equipo_id;
        $this->cancelarEquipoPiezasCount = $equipoId
            ? SolicitudPieza::where('equipo_id', $equipoId)->where('estatus', '!=', SolicitudPieza::CANCELADA)->count()
            : 1;

        $this->motivoCancelacion = '';
        $this->modalCancelar = true;
    }

    public function cancelarSolicitud(): void
    {
        $this->validate([
            'motivoCancelacion' => 'required|string|max:500',
        ]);

        if (! $this->solicitudSeleccionada) {
            return;
        }

        try {
            $equipoId = $this->solicitudSeleccionada->equipo_id ?? $this->solicitudSeleccionada->asignacionEquipo?->equipo_id;

            if ($equipoId && $this->cancelarEquipoPiezasCount > 1) {
                $canceladas = SolicitudPieza::cancelarPaqueteEquipo(
                    $equipoId,
                    auth()->id(),
                    $this->motivoCancelacion
                );
                $this->dispatch('toast', type: 'success', message: "Se cancelaron las {$canceladas} piezas del equipo y el equipo regresó a Preparación (SIN_ASIGNAR).");
            } else {
                $this->solicitudSeleccionada->cancelar(
                    auth()->id(),
                    $this->motivoCancelacion
                );
                $this->dispatch('toast', type: 'success', message: 'Solicitud cancelada correctamente.');
            }

            $this->cerrarModales();
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', message: 'Error: '.$e->getMessage());
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // NAVEGACIÓN DE PESTAÑAS, FILTROS Y UTILIDADES
    // ══════════════════════════════════════════════════════════════════════

    public function cambiarTab(string $tab): void
    {
        if (! in_array($tab, ['por_modelo', 'cerradas', 'historial_compras'], true)) {
            return;
        }

        $tabAnterior = $this->tabVista;
        $this->tabVista = $tab;
        $this->detalleMarca = null;
        $this->detalleModelo = null;
        $this->resetSelection();

        if ($tab === 'cerradas') {
            $this->filtroEstatus = 'CERRADAS';
            $this->resetPage();
        } elseif ($tab === 'por_modelo') {
            if ($tabAnterior === 'cerradas' && $this->filtroEstatus === 'CERRADAS') {
                $this->filtroEstatus = 'ACTIVAS';
            }
            $this->resetPage();
        } elseif ($tab === 'historial_compras') {
            $this->resetPage('histPage');
        }
    }

    public function verDetalleModelo(string $marca, string $modelo): void
    {
        $this->detalleMarca = $marca;
        $this->detalleModelo = $modelo;
        $this->tabVista = 'detalle_modelo';
        $this->resetSelection();
        $this->resetPage();
    }

    public function volverAResumen(): void
    {
        $this->tabVista = 'por_modelo';
        $this->detalleMarca = null;
        $this->detalleModelo = null;
        $this->resetSelection();
        $this->resetPage();
    }

    public function toggleFiltros(): void
    {
        $this->mostrarFiltros = ! $this->mostrarFiltros;
    }

    public function toggleFiltrosHistorial(): void
    {
        $this->mostrarFiltrosHistorial = ! $this->mostrarFiltrosHistorial;
    }

    public function filtrarCategoriaDetalle(string $categoria): void
    {
        $this->filtroCategoria = $this->filtroCategoria === $categoria ? 'TODAS' : $categoria;
        $this->resetPage();
        $this->resetSelection();
    }

    public function limpiarFiltros(): void
    {
        $this->filtroEstatus = $this->tabVista === 'cerradas' ? 'CERRADAS' : 'ACTIVAS';
        $this->filtroMarca = 'TODAS';
        $this->filtroCategoria = 'TODAS';
        $this->filtroTecnico = 'TODOS';
        $this->filtroPieza = 'TODOS';
        $this->busqueda = '';
        $this->ordenModelos = 'equipos_desc';
        $this->resetPage();
        $this->resetSelection();
    }

    public function limpiarFiltrosHistorial(): void
    {
        $this->histBusqueda = '';
        $this->histProveedorId = 'TODOS';
        $this->histEstatusOc = 'TODOS';
        $this->histMoneda = 'TODAS';
        $this->histDesde = '';
        $this->histHasta = '';
        $this->histCostoMin = '';
        $this->histCostoMax = '';
        $this->resetPage('histPage');
    }

    public function seleccionarEtapa(string $etapa): void
    {
        if (! in_array($etapa, ['ACTIVAS', 'CERRADAS', 'ETAPA_POR_REVISAR', 'ETAPA_EN_COMPRA', 'ETAPA_LISTAS', 'ETAPA_EN_TALLER', 'CONFIRMADA', 'CANCELADA'], true)) {
            return;
        }

        $defaultTab = $this->tabVista === 'cerradas' ? 'CERRADAS' : 'ACTIVAS';
        $this->filtroEstatus = $this->filtroEstatus === $etapa ? $defaultTab : $etapa;
        $this->resetPage();
        $this->resetSelection();
    }

    public function cambiarFiltro(string $estatus): void
    {
        $this->filtroEstatus = $estatus;
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedFiltroEstatus(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedFiltroMarca(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedFiltroCategoria(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedFiltroTecnico(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedFiltroPieza(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedOrdenModelos(): void
    {
        $this->resetPage();
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatingHistBusqueda(): void
    {
        $this->resetPage('histPage');
    }

    public function updatedHistProveedorId(): void
    {
        $this->resetPage('histPage');
    }

    public function updatedHistEstatusOc(): void
    {
        $this->resetPage('histPage');
    }

    public function updatedHistMoneda(): void
    {
        $this->resetPage('histPage');
    }

    public function updatedHistDesde(): void
    {
        $this->resetPage('histPage');
    }

    public function updatedHistHasta(): void
    {
        $this->resetPage('histPage');
    }

    public function updatedHistCostoMin(): void
    {
        $this->resetPage('histPage');
    }

    public function updatedHistCostoMax(): void
    {
        $this->resetPage('histPage');
    }

    public function cerrarModales(): void
    {
        $this->modalSurtir = false;
        $this->modalCompra = false;
        $this->modalCancelar = false;
        $this->modalPaqueteEquipo = false;
        $this->modalAsignarLote = false;
        $this->modalHomologar = false;
        $this->modalGenerarOC = false;
        $this->modalProcesarSeleccion = false;
        $this->modalErrorReasignar = false;
        $this->reset([
            'solicitudSeleccionada',
            'piezaSeleccionada',
            'notasRespuesta',
            'puntosOverride',
            'motivoCancelacion',
            'cancelarEquipoPiezasCount',
            'piezasDisponibles',
            'tecnicoReasignadoId',
            'paqueteEquipoId',
            'paquetePiezas',
            'loteEquiposAsignar',
            'homologarSolicitudId',
            'homologarCatalogoId',
            'homologarCrearNuevo',
            'homologarNuevoNombre',
            'homologarNuevaEspec',
            'homologarTextoTecnico',
            'ocProveedorId',
            'ocFolio',
            'ocNotas',
            'ocItems',
            'procSeleccionIds',
            'procSinIdentificarItems',
            'procApartarItems',
            'procOcItems',
            'procProveedorGlobalId',
            'procFoliosPorProveedor',
            'procTipoCambio',
            'procNotas',
            'errorSolicitudId',
            'motivoErrorReasignar',
        ]);
        $this->modoInventarioModal = 'surtir';
        $this->homologarNuevaCategoria = 'Otro';
        $this->homologarCantidadRequerida = 1;
        $this->homologarEquipoTieneVarias = false;
        $this->ocTipoIva = 'INCLUIDO';
        $this->ocFechaCompra = now()->toDateString();
        $this->procTipoIva = 'INCLUIDO';
        $this->procMoneda = 'MXN';
        $this->procFechaCompra = now()->toDateString();
    }

    protected function aplicarFiltrosSolicitudes($query, bool $aplicarDetalleModelo = true, bool $aplicarEstatus = true)
    {
        return $query
            ->when($this->filtroTecnico !== 'TODOS', function ($query) {
                $query->where('solicitado_por_id', (int) $this->filtroTecnico);
            })
            ->when($this->filtroPieza !== 'TODOS', function ($query) {
                $query->where('catalogo_pieza_id', (int) $this->filtroPieza);
            })
            ->when($this->filtroMarca !== 'TODAS' && ! ($aplicarDetalleModelo && $this->tabVista === 'detalle_modelo'), function ($query) {
                $this->aplicarFiltroAtributoEquipo($query, 'marca', $this->filtroMarca, 'Sin marca');
            })
            ->when($this->filtroCategoria !== 'TODAS', function ($query) {
                $cat = $this->filtroCategoria;
                $query->where(function ($q) use ($cat) {
                    $q->whereHas('catalogoPieza', fn ($cp) => $cp->where('categoria', $cat))
                        ->orWhere(function ($q2) use ($cat) {
                            $q2->whereNull('catalogo_pieza_id')
                                ->where(function ($q3) use ($cat) {
                                    $q3->where('categoria_solicitada', $cat)
                                        ->orWhere('descripcion_libre', 'like', '['.$cat.']%')
                                        ->orWhere('descripcion_libre', 'like', $cat.' —%')
                                        ->orWhere('descripcion_libre', 'like', $cat.' -%')
                                        ->orWhere('descripcion_libre', $cat);

                                    if ($cat === 'Otro') {
                                        $q3->orWhere(function ($q4) {
                                            $q4->where(fn ($x) => $x->whereNull('categoria_solicitada')->orWhere('categoria_solicitada', ''))
                                                ->where(fn ($x) => $x->whereNull('descripcion_libre')->orWhere('descripcion_libre', ''));
                                        });
                                    }
                                });
                        });
                });
            })
            ->when($aplicarDetalleModelo && $this->tabVista === 'detalle_modelo' && $this->detalleMarca !== null && $this->detalleModelo !== null, function ($query) {
                $this->aplicarFiltroAtributoEquipo($query, 'marca', $this->detalleMarca, 'Sin marca');
                $this->aplicarFiltroAtributoEquipo($query, 'modelo', $this->detalleModelo, 'Sin modelo');
            })
            ->when($aplicarEstatus && $this->filtroEstatus !== 'TODOS', function ($query) {
                match ($this->filtroEstatus) {
                    'ACTIVAS' => $query->whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS),
                    'CERRADAS' => $query->whereIn('estatus', [SolicitudPieza::CONFIRMADA, SolicitudPieza::CANCELADA]),
                    'ETAPA_POR_REVISAR' => $query->where(function ($q) {
                        $q->whereIn('estatus', [SolicitudPieza::PENDIENTE, SolicitudPieza::REQUIERE_REASIGNACION])
                            ->orWhere(fn ($q2) => $q2->where('estatus', SolicitudPieza::PENDIENTE_COMPRA)->whereNull('compra_inventario_item_id'));
                    }),
                    'ETAPA_EN_COMPRA' => $query->where('estatus', SolicitudPieza::PENDIENTE_COMPRA)
                        ->whereNotNull('compra_inventario_item_id'),
                    'ETAPA_LISTAS' => $query->whereIn('estatus', [SolicitudPieza::APARTADA, SolicitudPieza::COMPRADA]),
                    'ETAPA_EN_TALLER' => $query->where('estatus', SolicitudPieza::SURTIDA_INVENTARIO),
                    'EN_CALIDAD' => $query->where('estatus', SolicitudPieza::CONFIRMADA)->where('funciono', true),
                    'FALLO_PIEZA' => $query->where('estatus', SolicitudPieza::REQUIERE_REASIGNACION),
                    'TERMINADOS' => $query->where('estatus', SolicitudPieza::CONFIRMADA)->where('funciono', true),
                    'POR_GENERAR_OC' => $query->where('estatus', SolicitudPieza::PENDIENTE_COMPRA)->whereNull('compra_inventario_item_id'),
                    'EN_CAMINO_OC' => $query->where('estatus', SolicitudPieza::PENDIENTE_COMPRA)
                        ->whereNotNull('compra_inventario_item_id')
                        ->whereHas('compraItem.compra', fn ($c) => $c->where('estatus', 'APROBADA')),
                    default => $query->where('estatus', $this->filtroEstatus),
                };
            })
            ->when(trim($this->busqueda) !== '', function ($query) {
                $term = trim($this->busqueda);
                $query->where(function ($q) use ($term) {
                    $bId = is_numeric($term) ? (int) $term : -1;
                    $q->whereHas('asignacionEquipo.equipo', function ($eq) use ($bId, $term) {
                        $eq->where('numero_serie', 'like', '%'.$term.'%')
                            ->orWhere('marca', 'like', '%'.$term.'%')
                            ->orWhere('modelo', 'like', '%'.$term.'%')
                            ->orWhere('id', $bId);
                    })
                        ->orWhereHas('equipo', function ($eq) use ($bId, $term) {
                            $eq->where('numero_serie', 'like', '%'.$term.'%')
                                ->orWhere('marca', 'like', '%'.$term.'%')
                                ->orWhere('modelo', 'like', '%'.$term.'%')
                                ->orWhere('id', $bId);
                        })
                        ->orWhereHas('solicitadoPor', function ($tec) use ($term) {
                            $tec->where('nombre', 'like', '%'.$term.'%')
                                ->orWhere('apellido_paterno', 'like', '%'.$term.'%');
                        })
                        ->orWhereHas('catalogoPieza', function ($cat) use ($term) {
                            $cat->where('nombre', 'like', '%'.$term.'%')
                                ->orWhere('categoria', 'like', '%'.$term.'%');
                        })
                        ->orWhere('descripcion_libre', 'like', '%'.$term.'%')
                        ->orWhere('categoria_solicitada', 'like', '%'.$term.'%')
                        ->orWhere('detalle_solicitado', 'like', '%'.$term.'%');
                });
            });
    }

    protected function aplicarFiltroAtributoEquipo($query, string $columna, string $valor, string $valorVacio): void
    {
        if ($valor === $valorVacio) {
            $query->where(function ($q) use ($columna) {
                $q->whereHas('equipo', fn ($eq) => $eq->whereNull($columna)->orWhere($columna, ''))
                    ->orWhere(function ($q2) use ($columna) {
                        $q2->whereNull('equipo_id')
                            ->whereHas('asignacionEquipo.equipo', fn ($eq) => $eq->whereNull($columna)->orWhere($columna, ''));
                    })
                    ->orWhere(fn ($q3) => $q3->whereNull('equipo_id')->whereNull('asignacion_equipo_id'));
            });

            return;
        }

        $query->where(function ($q) use ($columna, $valor) {
            $q->whereHas('equipo', fn ($eq) => $eq->where($columna, $valor))
                ->orWhere(function ($q2) use ($columna, $valor) {
                    $q2->whereNull('equipo_id')
                        ->whereHas('asignacionEquipo.equipo', fn ($eq) => $eq->where($columna, $valor));
                });
        });
    }

    protected function solicitudesQuery(bool $aplicarDetalleModelo = true)
    {
        $query = SolicitudPieza::query()->with([
            'asignacionEquipo.equipo',
            'equipo',
            'catalogoPieza',
            'solicitadoPor',
            'reasignadoA',
            'inventarioPieza.almacen',
            'compraItem.compra.proveedor',
            'respondidaPor',
            'intentos.asignadoA',
            'intentos.inventarioPieza.almacen',
            'intentos.asignadoPor',
        ]);

        return $this->aplicarFiltrosSolicitudes($query, $aplicarDetalleModelo)
            ->orderByRaw("FIELD(estatus, 'REQUIERE_REASIGNACION', 'PENDIENTE', 'PENDIENTE_COMPRA', 'APARTADA', 'COMPRADA', 'SURTIDA_INVENTARIO', 'CONFIRMADA', 'CANCELADA')")
            ->orderBy('created_at', 'desc');
    }

    protected function construirResumenModelos(): array
    {
        $filas = $this->aplicarFiltrosSolicitudes(
            SolicitudPieza::query()->with([
                'equipo:id,marca,modelo',
                'asignacionEquipo:id,equipo_id',
                'asignacionEquipo.equipo:id,marca,modelo',
                'catalogoPieza:id,nombre,categoria',
            ]),
            false
        )->get([
            'id',
            'equipo_id',
            'asignacion_equipo_id',
            'catalogo_pieza_id',
            'categoria_solicitada',
            'descripcion_libre',
            'cantidad',
            'estatus',
            'inventario_pieza_id',
            'compra_inventario_item_id',
        ]);

        $grupos = [];
        $equiposGlobales = [];

        foreach ($filas as $sol) {
            $eq = $sol->equipo ?? $sol->asignacionEquipo?->equipo;
            $marca = trim((string) ($eq?->marca ?? ''));
            $modelo = trim((string) ($eq?->modelo ?? ''));
            $marca = $marca !== '' ? $marca : 'Sin marca';
            $modelo = $modelo !== '' ? $modelo : 'Sin modelo';
            $eqKey = $eq?->id ? 'eq-'.$eq->id : 'sol-'.$sol->id;
            $equiposGlobales[$eqKey] = true;

            $grupoKey = mb_strtolower($marca).'|||'.mb_strtolower($modelo);
            if (! isset($grupos[$grupoKey])) {
                $grupos[$grupoKey] = [
                    'marca' => $marca,
                    'modelo' => $modelo,
                    'equipos_map' => [],
                    'solicitudes_count' => 0,
                    'unidades_total' => 0,
                    'categorias' => [],
                    'listas_count' => 0,
                ];
            }

            $cant = max(1, (int) ($sol->cantidad ?? 1));
            $grupos[$grupoKey]['equipos_map'][$eqKey] = true;
            $grupos[$grupoKey]['solicitudes_count']++;
            $grupos[$grupoKey]['unidades_total'] += $cant;
            if ($sol->estaListaParaPaquete()) {
                $grupos[$grupoKey]['listas_count']++;
            }

            $cat = $this->resolverCategoriaSolicitud($sol);
            if (! isset($grupos[$grupoKey]['categorias'][$cat])) {
                $grupos[$grupoKey]['categorias'][$cat] = ['nombre' => $cat, 'total' => 0];
            }
            $grupos[$grupoKey]['categorias'][$cat]['total'] += $cant;
        }

        $modelos = [];
        $maxEquipos = 1;

        foreach ($grupos as $g) {
            $equiposCount = count($g['equipos_map']);
            if ($equiposCount > $maxEquipos) {
                $maxEquipos = $equiposCount;
            }

            $cats = array_values($g['categorias']);
            usort($cats, function ($a, $b) {
                if ($b['total'] !== $a['total']) {
                    return $b['total'] <=> $a['total'];
                }

                return strcmp($a['nombre'], $b['nombre']);
            });

            $modelos[] = [
                'marca' => $g['marca'],
                'modelo' => $g['modelo'],
                'equipos_count' => $equiposCount,
                'solicitudes_count' => $g['solicitudes_count'],
                'unidades_total' => $g['unidades_total'],
                'listas_count' => $g['listas_count'],
                'categorias' => $cats,
            ];
        }

        usort($modelos, function ($a, $b) {
            return match ($this->ordenModelos) {
                'equipos_asc' => ($a['equipos_count'] <=> $b['equipos_count']) ?: strcmp($a['modelo'], $b['modelo']),
                'piezas_desc' => ($b['unidades_total'] <=> $a['unidades_total']) ?: ($b['equipos_count'] <=> $a['equipos_count']),
                'modelo_asc' => strcmp($a['modelo'], $b['modelo']),
                'marca_asc' => strcmp($a['marca'], $b['marca']) ?: strcmp($a['modelo'], $b['modelo']),
                default => ($b['equipos_count'] <=> $a['equipos_count']) ?: ($b['unidades_total'] <=> $a['unidades_total']) ?: strcmp($a['modelo'], $b['modelo']),
            };
        });

        return [
            'modelos' => $modelos,
            'max_equipos' => $maxEquipos,
            'total_equipos_filtrados' => count($equiposGlobales),
            'total_solicitudes_filtradas' => $filas->count(),
        ];
    }

    protected function construirResumenDetalleModelo(): array
    {
        $filas = $this->aplicarFiltrosSolicitudes(
            SolicitudPieza::query()->with([
                'catalogoPieza:id,categoria',
                'asignacionEquipo:id,equipo_id',
            ]),
            true,
            true
        )->get([
            'id',
            'equipo_id',
            'asignacion_equipo_id',
            'catalogo_pieza_id',
            'categoria_solicitada',
            'descripcion_libre',
            'cantidad',
            'estatus',
            'inventario_pieza_id',
            'compra_inventario_item_id',
        ]);

        // Conteo por etapa + terminadas/canceladas para el modelo actual (conservando filtros de categoría/pieza/técnico/búsqueda)
        $filasEtapas = $this->aplicarFiltrosSolicitudes(
            SolicitudPieza::query(),
            true,
            false
        )->get(['id', 'estatus', 'compra_inventario_item_id']);

        $etapas = [
            'por_revisar' => 0,
            'en_compra' => 0,
            'listas' => 0,
            'en_taller' => 0,
            'confirmadas' => 0,
            'canceladas' => 0,
        ];

        foreach ($filasEtapas as $fe) {
            if (in_array($fe->estatus, [SolicitudPieza::PENDIENTE, SolicitudPieza::REQUIERE_REASIGNACION], true)
                || ($fe->estatus === SolicitudPieza::PENDIENTE_COMPRA && empty($fe->compra_inventario_item_id))) {
                $etapas['por_revisar']++;
            } elseif ($fe->estatus === SolicitudPieza::PENDIENTE_COMPRA && ! empty($fe->compra_inventario_item_id)) {
                $etapas['en_compra']++;
            } elseif (in_array($fe->estatus, [SolicitudPieza::APARTADA, SolicitudPieza::COMPRADA], true)) {
                $etapas['listas']++;
            } elseif ($fe->estatus === SolicitudPieza::SURTIDA_INVENTARIO) {
                $etapas['en_taller']++;
            } elseif ($fe->estatus === SolicitudPieza::CONFIRMADA) {
                $etapas['confirmadas']++;
            } elseif ($fe->estatus === SolicitudPieza::CANCELADA) {
                $etapas['canceladas']++;
            }
        }

        $equiposSet = [];
        $tarjetas = [];

        foreach ($filas as $sol) {
            $eqId = $sol->equipo_id ?: $sol->asignacionEquipo?->equipo_id;
            $equiposSet[$eqId ? 'eq-'.$eqId : 'sol-'.$sol->id] = true;

            $cat = $this->resolverCategoriaSolicitud($sol);
            if (! isset($tarjetas[$cat])) {
                $tarjetas[$cat] = [
                    'categoria' => $cat,
                    'total' => 0,
                    'por_revisar' => 0,
                    'en_compra' => 0,
                    'listas' => 0,
                    'en_taller' => 0,
                    'cerradas' => 0,
                ];
            }

            $cant = max(1, (int) ($sol->cantidad ?? 1));
            $tarjetas[$cat]['total'] += $cant;

            if (in_array($sol->estatus, [SolicitudPieza::PENDIENTE, SolicitudPieza::REQUIERE_REASIGNACION], true)
                || ($sol->estatus === SolicitudPieza::PENDIENTE_COMPRA && empty($sol->compra_inventario_item_id))) {
                $tarjetas[$cat]['por_revisar'] += $cant;
            } elseif ($sol->estatus === SolicitudPieza::PENDIENTE_COMPRA && ! empty($sol->compra_inventario_item_id)) {
                $tarjetas[$cat]['en_compra'] += $cant;
            } elseif (in_array($sol->estatus, [SolicitudPieza::APARTADA, SolicitudPieza::COMPRADA], true)) {
                $tarjetas[$cat]['listas'] += $cant;
            } elseif ($sol->estatus === SolicitudPieza::SURTIDA_INVENTARIO) {
                $tarjetas[$cat]['en_taller'] += $cant;
            } else {
                $tarjetas[$cat]['cerradas'] += $cant;
            }
        }

        $lista = array_values($tarjetas);
        usort($lista, fn ($a, $b) => ($b['total'] <=> $a['total']) ?: strcmp($a['categoria'], $b['categoria']));

        return [
            'tarjetas' => $lista,
            'total_equipos' => count($equiposSet),
            'total_solicitudes' => $filas->count(),
            'etapas' => $etapas,
        ];
    }

    protected function construirResumenSeleccion(): array
    {
        $ids = array_values(array_filter(array_map('intval', $this->selected)));
        if (empty($ids)) {
            return [
                'total' => 0,
                'para_procesar' => 0,
                'para_apartar' => 0,
                'para_oc' => 0,
                'equipos_listos_asignar' => 0,
                'equipos_no_listos' => 0,
                'sin_identificar' => 0,
            ];
        }

        $filas = SolicitudPieza::with('asignacionEquipo:id,equipo_id')
            ->whereIn('id', $ids)
            ->get(['id', 'equipo_id', 'asignacion_equipo_id', 'catalogo_pieza_id', 'cantidad', 'estatus', 'inventario_pieza_id', 'compra_inventario_item_id']);

        $catIds = $filas->pluck('catalogo_pieza_id')->filter()->unique()->values()->all();
        $stockMap = ! empty($catIds)
            ? InventarioPieza::whereIn('catalogo_pieza_id', $catIds)
                ->where('cantidad_disponible', '>', 0)
                ->selectRaw('catalogo_pieza_id, SUM(cantidad_disponible) as total')
                ->groupBy('catalogo_pieza_id')
                ->pluck('total', 'catalogo_pieza_id')
                ->toArray()
            : [];

        $paraApartar = 0;
        $paraOc = 0;
        $paraProcesar = 0;
        $sinIdentificar = 0;
        $equipoIds = [];

        foreach ($filas as $sol) {
            $eqId = (int) ($sol->equipo_id ?: ($sol->asignacionEquipo?->equipo_id ?? 0));
            if ($eqId > 0) {
                $equipoIds[$eqId] = true;
            }

            $esPorRevisarRow = empty($sol->compra_inventario_item_id)
                && in_array($sol->estatus, [SolicitudPieza::PENDIENTE, SolicitudPieza::PENDIENTE_COMPRA, SolicitudPieza::REQUIERE_REASIGNACION], true);

            if ($esPorRevisarRow) {
                $paraProcesar++;
            }

            if (empty($sol->catalogo_pieza_id) && in_array($sol->estatus, SolicitudPieza::ESTATUS_ACTIVOS, true)) {
                $sinIdentificar++;
            }

            $stockDisp = $sol->catalogo_pieza_id ? (int) ($stockMap[$sol->catalogo_pieza_id] ?? 0) : 0;
            $cantReq = max(1, (int) ($sol->cantidad ?? 1));

            if ($sol->puedeApartarse() && $sol->catalogo_pieza_id && $stockDisp >= $cantReq) {
                $paraApartar++;
            }

            if ($sol->catalogo_pieza_id && $esPorRevisarRow) {
                $paraOc++;
            }
        }

        $equiposListos = 0;
        $equiposNoListos = 0;
        if (! empty($equipoIds)) {
            $eqKeys = array_keys($equipoIds);
            $activasPorEq = SolicitudPieza::whereIn('equipo_id', $eqKeys)
                ->whereIn('estatus', SolicitudPieza::ESTATUS_ACTIVOS)
                ->get(['id', 'equipo_id', 'estatus', 'inventario_pieza_id'])
                ->groupBy('equipo_id');

            foreach ($eqKeys as $eqId) {
                $lista = $activasPorEq->get($eqId, collect());
                if ($lista->isNotEmpty() && $lista->every(fn (SolicitudPieza $s) => $s->estaListaParaPaquete())) {
                    $equiposListos++;
                } else {
                    $equiposNoListos++;
                }
            }
        }

        return [
            'total' => $filas->count(),
            'para_procesar' => $paraProcesar,
            'para_apartar' => $paraApartar,
            'para_oc' => $paraOc,
            'equipos_listos_asignar' => $equiposListos,
            'equipos_no_listos' => $equiposNoListos,
            'sin_identificar' => $sinIdentificar,
        ];
    }

    protected function construirHistorialCompras(): array
    {
        $mxnExpr = "compras_inventario_items.cantidad * COALESCE(compras_inventario_items.precio_unitario, 0) * CASE WHEN compras_inventario.moneda = 'USD' THEN COALESCE(compras_inventario.tipo_cambio, 1) ELSE 1 END";

        $baseQuery = CompraInventarioItem::query()
            ->join('compras_inventario', 'compras_inventario.id', '=', 'compras_inventario_items.compra_inventario_id')
            ->whereNotNull('compras_inventario_items.catalogo_pieza_id')
            ->when(trim($this->histBusqueda) !== '', function ($query) {
                $term = trim($this->histBusqueda);
                $bId = is_numeric($term) ? (int) $term : -1;
                $query->where(function ($q) use ($term, $bId) {
                    $q->where('compras_inventario.folio', 'like', '%'.$term.'%')
                        ->orWhere('compras_inventario.id', $bId)
                        ->orWhere('compras_inventario_items.notas', 'like', '%'.$term.'%')
                        ->orWhereHas('catalogoPieza', fn ($cp) => $cp->where('nombre', 'like', '%'.$term.'%')->orWhere('categoria', 'like', '%'.$term.'%'))
                        ->orWhereHas('compra.proveedor', fn ($p) => $p->where('nombre_empresa', 'like', '%'.$term.'%'))
                        ->orWhereHas('solicitudesPiezas', fn ($sp) => $sp->where('id', $bId));
                });
            })
            ->when($this->histProveedorId !== 'TODOS', fn ($q) => $q->where('compras_inventario.proveedor_id', (int) $this->histProveedorId))
            ->when($this->histEstatusOc !== 'TODOS', fn ($q) => $q->where('compras_inventario.estatus', $this->histEstatusOc))
            ->when($this->histMoneda !== 'TODAS', fn ($q) => $q->where('compras_inventario.moneda', $this->histMoneda))
            ->when($this->histDesde !== '', fn ($q) => $q->whereDate('compras_inventario.fecha_compra', '>=', $this->histDesde))
            ->when($this->histHasta !== '', fn ($q) => $q->whereDate('compras_inventario.fecha_compra', '<=', $this->histHasta))
            ->when(is_numeric($this->histCostoMin), fn ($q) => $q->whereRaw("({$mxnExpr}) >= ?", [(float) $this->histCostoMin]))
            ->when(is_numeric($this->histCostoMax), fn ($q) => $q->whereRaw("({$mxnExpr}) <= ?", [(float) $this->histCostoMax]));

        $statsRows = (clone $baseQuery)
            ->leftJoin('proveedores', 'proveedores.id', '=', 'compras_inventario.proveedor_id')
            ->selectRaw("
                compras_inventario.id as compra_id,
                compras_inventario.estatus as compra_estatus,
                COALESCE(proveedores.nombre_empresa, 'Sin proveedor') as proveedor_nombre,
                ({$mxnExpr}) as total_mxn
            ")
            ->get();

        $gastoMxn = 0.0;
        $ocsMap = [];
        $provCounts = [];
        $incluirCanceladasEnGasto = in_array($this->histEstatusOc, ['CANCELADA', 'RECHAZADA'], true);

        foreach ($statsRows as $r) {
            $ocsMap[$r->compra_id] = true;
            $provCounts[$r->proveedor_nombre] = ($provCounts[$r->proveedor_nombre] ?? 0) + 1;
            if ($incluirCanceladasEnGasto || ! in_array($r->compra_estatus, ['CANCELADA', 'RECHAZADA'], true)) {
                $gastoMxn += (float) $r->total_mxn;
            }
        }

        arsort($provCounts);
        $provTop = array_key_first($provCounts);
        $provTopCount = $provTop !== null ? $provCounts[$provTop] : 0;

        $piezasSinComprar = SolicitudPieza::query()
            ->whereIn('estatus', [SolicitudPieza::PENDIENTE, SolicitudPieza::PENDIENTE_COMPRA, SolicitudPieza::REQUIERE_REASIGNACION])
            ->whereNull('compra_inventario_item_id')
            ->count();

        $items = (clone $baseQuery)
            ->with([
                'compra.proveedor',
                'catalogoPieza',
                'almacen',
                'solicitudesPiezas:id,compra_inventario_item_id,equipo_id,estatus',
                'solicitudesPiezas.equipo:id,marca,modelo,numero_serie',
            ])
            ->select('compras_inventario_items.*')
            ->orderByDesc('compras_inventario.fecha_compra')
            ->orderByDesc('compras_inventario_items.id')
            ->paginate(15, ['compras_inventario_items.*'], 'histPage');

        return [
            'items' => $items,
            'kpis' => [
                'gasto_mxn' => $gastoMxn,
                'compras_count' => $statsRows->count(),
                'ocs_count' => count($ocsMap),
                'piezas_sin_comprar' => $piezasSinComprar,
                'proveedor_top' => $provTop,
                'proveedor_top_count' => $provTopCount,
            ],
        ];
    }

    protected function resolverCategoriaSolicitud(SolicitudPieza $solicitud): string
    {
        $cat = trim((string) ($solicitud->catalogoPieza?->categoria ?: $solicitud->categoria_solicitada_texto ?: ''));

        return $cat !== '' ? $cat : 'Otro';
    }

    protected function contarFiltrosActivos(): int
    {
        $estatusDefault = $this->tabVista === 'cerradas' ? 'CERRADAS' : 'ACTIVAS';
        $count = 0;

        if ($this->filtroEstatus !== $estatusDefault) {
            $count++;
        }
        if ($this->filtroMarca !== 'TODAS' && $this->tabVista !== 'detalle_modelo') {
            $count++;
        }
        if ($this->filtroCategoria !== 'TODAS') {
            $count++;
        }
        if ($this->filtroTecnico !== 'TODOS') {
            $count++;
        }
        if ($this->filtroPieza !== 'TODOS') {
            $count++;
        }
        if (trim($this->busqueda) !== '') {
            $count++;
        }

        return $count;
    }

    protected function contarFiltrosHistorialActivos(): int
    {
        $count = 0;

        if (trim($this->histBusqueda) !== '') {
            $count++;
        }
        if ($this->histProveedorId !== 'TODOS') {
            $count++;
        }
        if ($this->histEstatusOc !== 'TODOS') {
            $count++;
        }
        if ($this->histMoneda !== 'TODAS') {
            $count++;
        }
        if ($this->histDesde !== '') {
            $count++;
        }
        if ($this->histHasta !== '') {
            $count++;
        }
        if ($this->histCostoMin !== '') {
            $count++;
        }
        if ($this->histCostoMax !== '') {
            $count++;
        }

        return $count;
    }

    public function updatedSelectPage($value): void
    {
        if ($value) {
            $idsPagina = $this->solicitudesQuery()
                ->clone()
                ->paginate(15, pageName: 'page', page: $this->getPage())
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();

            $this->selected = $idsPagina;
        } else {
            $this->selected = [];
        }
    }

    public function resetSelection(): void
    {
        $this->selected = [];
        $this->selectPage = false;
    }

    public function exportarSeleccion()
    {
        $this->autorizarGestion();

        $query = $this->solicitudesQuery();

        if (! empty($this->selected)) {
            $query->whereIn('id', $this->selected);
        }

        $solicitudes = $query->get();

        $fileName = 'solicitudes_piezas_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new SolicitudesPiezasExport($solicitudes), $fileName);
    }

    private function autorizarGestion(): void
    {
        abort_unless(auth()->user()?->tienePermiso('prep.inventario.gestion'), 403);
    }

    private function cargarMarcasDisponibles(): array
    {
        return Equipo::query()
            ->where(function ($q) {
                $q->whereIn('id', SolicitudPieza::query()->whereNotNull('equipo_id')->select('equipo_id'))
                    ->orWhereIn('id', function ($sub) {
                        $sub->select('equipo_id')
                            ->from('asignacion_equipos')
                            ->whereIn('id', SolicitudPieza::query()->whereNotNull('asignacion_equipo_id')->select('asignacion_equipo_id'));
                    });
            })
            ->whereNotNull('marca')
            ->where('marca', '!=', '')
            ->distinct()
            ->orderBy('marca')
            ->pluck('marca')
            ->values()
            ->all();
    }

    private function cargarCategoriasDisponibles(): array
    {
        $custom = SolicitudPieza::query()
            ->whereNotNull('categoria_solicitada')
            ->where('categoria_solicitada', '!=', '')
            ->distinct()
            ->pluck('categoria_solicitada')
            ->all();

        $todas = array_values(array_unique(array_merge(CatalogoPieza::CATEGORIAS, $custom)));
        sort($todas, SORT_NATURAL | SORT_FLAG_CASE);

        return $todas;
    }

    private function cargarTecnicos(): array
    {
        return User::where(function ($q) {
            $q->whereHas('role', fn ($r) => $r->where('slug', 'tecnico'))
                ->where('is_active', true);
        })
            ->orWhere(function ($q) {
                $q->whereHas('role', fn ($r) => $r->where('slug', 'lider'))
                    ->where('is_active', true)
                    ->whereHas('liderModoTecnico', fn ($lmt) => $lmt->where('es_tecnico', true));
            })
            ->orWhere(function ($q) {
                $q->whereHas('role', fn ($r) => $r->where('slug', 'lider'))
                    ->where('is_active', true)
                    ->whereHas('solicitudesPiezas');
            })
            ->distinct()
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'apellido_paterno'])
            ->toArray();
    }
}
