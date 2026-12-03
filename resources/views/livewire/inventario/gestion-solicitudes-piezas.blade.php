<div>
    <x-tb-background>
        <div class="relative z-10 w-full px-4 sm:px-6 lg:px-8 pt-6 pb-10 space-y-6">

        <x-toast />

        <x-topbar
            title="Gestión de Solicitudes · Gerente"
            chip="Vista activa"
            description="Administra las solicitudes de piezas de los técnicos"
        />

        {{-- Alertas --}}
        @if (session()->has('success'))
            <div class="rounded-xl bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4 flex items-center gap-3">
                <svg class="w-5 h-5 text-green-600 dark:text-green-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <p class="text-sm font-medium text-green-800 dark:text-green-200">{{ session('success') }}</p>
            </div>
        @endif

        @if (session()->has('error'))
            <div class="rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4 flex items-center gap-3">
                <svg class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <p class="text-sm font-medium text-red-800 dark:text-red-200">{{ session('error') }}</p>
            </div>
        @endif

        @if (session()->has('warning'))
            <div class="rounded-xl bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 p-4 flex items-center gap-3">
                <svg class="w-5 h-5 text-yellow-600 dark:text-yellow-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
                <p class="text-sm font-medium text-yellow-800 dark:text-yellow-200">{{ session('warning') }}</p>
            </div>
        @endif

        @php
            $estatusUnificadoOptions = [
                ['value' => 'ACTIVAS',           'label' => 'Todas las activas',                  'count' => $contadores['activas']],
                ['value' => 'ETAPA_POR_REVISAR', 'label' => '1. Por revisar',                     'count' => $contadores['etapa_por_revisar']],
                ['value' => 'ETAPA_EN_COMPRA',   'label' => '2. En compra (OC)',                  'count' => $contadores['etapa_en_compra']],
                ['value' => 'ETAPA_LISTAS',      'label' => '3. Listas para asignar',             'count' => $contadores['etapa_listas']],
                ['value' => 'ETAPA_EN_TALLER',   'label' => '4. En taller',                       'count' => $contadores['etapa_en_taller']],
                ['value' => 'CERRADAS',          'label' => 'Cerradas (Terminadas + Canceladas)', 'count' => $contadores['cerradas']],
                ['value' => 'CONFIRMADA',        'label' => 'Terminadas',                         'count' => $contadores['confirmadas']],
                ['value' => 'CANCELADA',         'label' => 'Canceladas',                         'count' => $contadores['canceladas']],
                ['value' => 'TODOS',             'label' => 'Todas',                              'count' => null],
            ];

            $etiquetaFiltroEstatus = [
                'ACTIVAS'           => 'Todas las activas',
                'ETAPA_POR_REVISAR' => '1. Por revisar',
                'ETAPA_EN_COMPRA'   => '2. En compra (OC)',
                'ETAPA_LISTAS'      => '3. Listas para asignar',
                'ETAPA_EN_TALLER'   => '4. En taller',
                'CERRADAS'          => 'Cerradas (Terminadas + Canceladas)',
                'CONFIRMADA'        => 'Terminadas',
                'CANCELADA'         => 'Canceladas',
                'TODOS'             => 'Todas',
            ][$filtroEstatus] ?? $filtroEstatus;

            $cardsEtapasGlobal = [
                ['key' => 'ETAPA_POR_REVISAR', 'num' => '1', 'label' => 'Por revisar',         'count' => $contadores['etapa_por_revisar'], 'accent' => 'amber'],
                ['key' => 'ETAPA_EN_COMPRA',   'num' => '2', 'label' => 'En compra (OC)',      'count' => $contadores['etapa_en_compra'],   'accent' => 'indigo'],
                ['key' => 'ETAPA_LISTAS',      'num' => '3', 'label' => 'Listas para asignar', 'count' => $contadores['etapa_listas'],      'accent' => 'emerald'],
                ['key' => 'ETAPA_EN_TALLER',   'num' => '4', 'label' => 'En taller',           'count' => $contadores['etapa_en_taller'],   'accent' => 'blue'],
                ['key' => 'CONFIRMADA',        'num' => '✓', 'label' => 'Terminadas',          'count' => $contadores['confirmadas'],       'accent' => 'teal'],
                ['key' => 'CANCELADA',         'num' => '✕', 'label' => 'Canceladas',          'count' => $contadores['canceladas'],        'accent' => 'rose'],
            ];

            $tabPorModeloActivo = in_array($tabVista, ['por_modelo', 'detalle_modelo'], true);
            $tabCerradasActivo = $tabVista === 'cerradas';
            $tabHistorialActivo = $tabVista === 'historial_compras';
        @endphp

        {{-- Navegación principal de 3 pestañas --}}
        <div class="rounded-2xl bg-white/80 dark:bg-slate-950/75 border border-slate-200/80 dark:border-white/10 backdrop-blur-xl shadow-md shadow-slate-900/10 dark:shadow-lg dark:shadow-slate-900/30 p-2">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    wire:click="cambiarTab('por_modelo')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold transition-all {{ $tabPorModeloActivo
                        ? 'bg-[#FF9521] text-slate-950 shadow-md shadow-[#FF9521]/25'
                        : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/80' }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1" />
                        <rect x="14" y="3" width="7" height="7" rx="1" />
                        <rect x="3" y="14" width="7" height="7" rx="1" />
                        <rect x="14" y="14" width="7" height="7" rx="1" />
                    </svg>
                    <span>Por Modelo</span>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $tabPorModeloActivo
                        ? 'bg-slate-950/15 text-slate-950'
                        : 'bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                        {{ $contadores['activas'] }}
                    </span>
                </button>

                <button
                    type="button"
                    wire:click="cambiarTab('cerradas')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold transition-all {{ $tabCerradasActivo
                        ? 'bg-[#FF9521] text-slate-950 shadow-md shadow-[#FF9521]/25'
                        : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/80' }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    <span>Historial solicitudes</span>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $tabCerradasActivo
                        ? 'bg-slate-950/15 text-slate-950'
                        : 'bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                        {{ $contadores['cerradas'] }}
                    </span>
                </button>

                <button
                    type="button"
                    wire:click="cambiarTab('historial_compras')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold transition-all {{ $tabHistorialActivo
                        ? 'bg-[#FF9521] text-slate-950 shadow-md shadow-[#FF9521]/25'
                        : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/80' }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Historial de compras</span>
                </button>
            </div>
        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- PESTAÑA 1: RESUMEN POR MODELO                                     --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        @if($tabVista === 'por_modelo')
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-slate-50 tracking-tight">
                        Resumen de piezas requeridas por modelo
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-0.5">
                        {{ count($resumenModelos['modelos']) }} modelo(s) · {{ $resumenModelos['total_equipos_filtrados'] }} equipo(s) · {{ $resumenModelos['total_solicitudes_filtradas'] }} solicitud(es)
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        wire:click="toggleFiltros"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-all {{ $mostrarFiltros || $filtrosActivosCount > 0
                            ? 'bg-slate-900 dark:bg-slate-800 border-[#FF9521]/70 text-[#FF9521] shadow-md'
                            : 'bg-white/85 dark:bg-slate-900/80 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#FF9521]/50' }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filtros avanzados</span>
                        @if($filtrosActivosCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FF9521] text-slate-950">
                                {{ $filtrosActivosCount }}
                            </span>
                        @endif
                    </button>

                    <button
                        type="button"
                        wire:click="cambiarTab('historial_compras')"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-white/85 dark:bg-slate-900/80 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#FF9521]/50 transition-all"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Ver historial de compras</span>
                    </button>
                </div>
            </div>

            {{-- 4 Etapas + Terminadas y Canceladas clicables --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                @foreach($cardsEtapasGlobal as $et)
                    @php
                        $etActiva = $filtroEstatus === $et['key'];
                        $dotClass = match($et['accent']) {
                            'amber'   => 'bg-amber-400 text-slate-950',
                            'indigo'  => 'bg-indigo-500 text-white',
                            'emerald' => 'bg-emerald-500 text-slate-950',
                            'blue'    => 'bg-blue-500 text-white',
                            'teal'    => 'bg-teal-500 text-slate-950',
                            'rose'    => 'bg-rose-500 text-white',
                        };
                    @endphp
                    <button
                        type="button"
                        wire:click="seleccionarEtapa('{{ $et['key'] }}')"
                        class="text-left rounded-2xl px-3 py-2.5 bg-white/85 dark:bg-slate-900/85 border transition-all shadow-sm hover:-translate-y-0.5 {{ $etActiva
                            ? 'border-[#FF9521] ring-2 ring-[#FF9521]/40 bg-amber-50/70 dark:bg-slate-900'
                            : 'border-slate-200/80 dark:border-slate-700/80 hover:border-[#FF9521]/50' }}"
                    >
                        <div class="flex items-center justify-between gap-1.5">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="w-5 h-5 rounded-full text-[11px] font-bold inline-flex items-center justify-center shrink-0 {{ $dotClass }}">{{ $et['num'] }}</span>
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $et['label'] }}</span>
                            </div>
                            <span class="font-mono text-base font-extrabold {{ $etActiva ? 'text-[#FF9521]' : 'text-slate-900 dark:text-white' }}">
                                {{ $et['count'] }}
                            </span>
                        </div>
                    </button>
                @endforeach
            </div>

            {{-- Panel colapsable de filtros avanzados (Por Modelo) --}}
            @if($mostrarFiltros)
                <div class="rounded-2xl bg-white/85 dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-700/80 backdrop-blur-xl shadow-xl p-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Búsqueda rápida</label>
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="busqueda"
                                placeholder="Modelo, marca, serie, pieza o técnico..."
                                class="w-full px-3.5 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Etapa / Estatus</label>
                            <select
                                wire:model.live="filtroEstatus"
                                class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]"
                            >
                                @foreach($estatusUnificadoOptions as $option)
                                    <option value="{{ $option['value'] }}">
                                        {{ $option['label'] }}{{ $option['count'] !== null ? ' (' . $option['count'] . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Marca</label>
                            <select
                                wire:model.live="filtroMarca"
                                class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]"
                            >
                                <option value="TODAS">Todas las marcas</option>
                                @foreach($marcasDisponibles as $marcaOp)
                                    <option value="{{ $marcaOp }}">{{ $marcaOp }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Categoría requerida</label>
                            <select
                                wire:model.live="filtroCategoria"
                                class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]"
                            >
                                <option value="TODAS">Todas las categorías</option>
                                @foreach($categoriasDisponibles as $catOp)
                                    <option value="{{ $catOp }}">{{ $catOp }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pieza (catálogo)</label>
                            <select
                                wire:model.live="filtroPieza"
                                class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]"
                            >
                                <option value="TODOS">Todas las piezas</option>
                                @foreach($piezas as $p)
                                    <option value="{{ $p['id'] }}">
                                        {{ $p['categoria'] ? $p['categoria'] . ' — ' : '' }}{{ $p['nombre'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Técnico</label>
                            <select
                                wire:model.live="filtroTecnico"
                                class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]"
                            >
                                <option value="TODOS">Todos los técnicos</option>
                                @foreach($tecnicos as $tec)
                                    <option value="{{ $tec['id'] }}">
                                        {{ $tec['nombre'] }} {{ $tec['apellido_paterno'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Ordenar modelos por</label>
                            <select
                                wire:model.live="ordenModelos"
                                class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]"
                            >
                                <option value="equipos_desc">Más equipos</option>
                                <option value="equipos_asc">Menos equipos</option>
                                <option value="piezas_desc">Más piezas requeridas</option>
                                <option value="modelo_asc">Modelo (A-Z)</option>
                                <option value="marca_asc">Marca (A-Z)</option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <button
                                type="button"
                                wire:click="limpiarFiltros"
                                class="w-full px-3.5 py-2 rounded-xl text-sm font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                            >
                                Limpiar filtros
                            </button>
                        </div>
                    </div>
                </div>
            @elseif($filtrosActivosCount > 0)
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Filtros activos (se heredarán al abrir detalle):</span>
                    @if($filtroEstatus !== 'ACTIVAS')
                        <span class="px-2.5 py-1 rounded-full bg-[#FF9521]/15 text-[#FF9521] border border-[#FF9521]/30 font-semibold">Etapa: {{ $etiquetaFiltroEstatus }}</span>
                    @endif
                    @if($filtroMarca !== 'TODAS')
                        <span class="px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Marca: {{ $filtroMarca }}</span>
                    @endif
                    @if($filtroCategoria !== 'TODAS')
                        <span class="px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Categoría: {{ $filtroCategoria }}</span>
                    @endif
                    @if($filtroPieza !== 'TODOS')
                        <span class="px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Pieza filtrada</span>
                    @endif
                    @if($filtroTecnico !== 'TODOS')
                        <span class="px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Técnico filtrado</span>
                    @endif
                    @if(trim($busqueda) !== '')
                        <span class="px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">“{{ $busqueda }}”</span>
                    @endif
                    <button type="button" wire:click="limpiarFiltros" class="text-rose-600 dark:text-rose-400 hover:underline font-semibold ml-1">
                        Limpiar
                    </button>
                </div>
            @endif

            {{-- Tabla agrupada por modelo --}}
            <div class="rounded-2xl bg-white/85 dark:bg-slate-950/80 border border-slate-200/80 dark:border-white/10 backdrop-blur-xl dark:backdrop-blur-2xl shadow-md shadow-slate-900/10 dark:shadow-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-[820px] w-full text-sm text-left">
                        <thead class="bg-slate-100/90 dark:bg-slate-900/90 border-b border-slate-200 dark:border-slate-800/80">
                            <tr>
                                <th class="px-5 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Modelo</th>
                                <th class="px-5 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Marca</th>
                                <th class="px-5 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Equipos</th>
                                <th class="px-5 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Piezas requeridas</th>
                                <th class="px-5 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800/80">
                            @forelse($resumenModelos['modelos'] as $mod)
                                @php
                                    $pctBar = $resumenModelos['max_equipos'] > 0
                                        ? max(8, (int) round(($mod['equipos_count'] / $resumenModelos['max_equipos']) * 100))
                                        : 100;
                                    $catsVisibles = array_slice($mod['categorias'], 0, 3);
                                    $catsRestantes = max(0, count($mod['categorias']) - 3);
                                @endphp
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition-colors">
                                    <td class="px-5 py-4">
                                        <div class="font-semibold text-slate-900 dark:text-slate-50">
                                            {{ $mod['modelo'] }}
                                        </div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                            {{ $mod['solicitudes_count'] }} solicitud(es) · {{ $mod['unidades_total'] }} pieza(s)
                                            @if($mod['listas_count'] > 0)
                                                · <span class="text-emerald-600 dark:text-emerald-400 font-medium">{{ $mod['listas_count'] }} lista(s)</span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-5 py-4 text-slate-600 dark:text-slate-300 font-medium">
                                        {{ $mod['marca'] }}
                                    </td>

                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <span class="font-mono font-bold text-slate-900 dark:text-slate-100 min-w-[28px]">
                                                {{ $mod['equipos_count'] }}
                                            </span>
                                            <div class="w-24 h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                                <div class="h-full rounded-full bg-[#FF9521]" style="width: {{ $pctBar }}%"></div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach($catsVisibles as $idx => $catInfo)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold {{ $idx === 0
                                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/35 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-700/50'
                                                    : 'bg-amber-100 text-amber-800 dark:bg-amber-900/35 dark:text-amber-300 border border-amber-200/80 dark:border-amber-700/50' }}">
                                                    <span>{{ $catInfo['nombre'] }}</span>
                                                    <span class="font-mono font-bold">×{{ $catInfo['total'] }}</span>
                                                </span>
                                            @endforeach
                                            @if($catsRestantes > 0)
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-slate-200/80 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                                    +{{ $catsRestantes }} más
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            wire:click="verDetalleModelo(@js($mod['marca']), @js($mod['modelo']))"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-900 dark:bg-slate-800 hover:bg-[#FF9521] hover:text-slate-950 text-white border border-slate-700 hover:border-[#FF9521] shadow-sm transition-all"
                                        >
                                            <span>Ver detalle</span>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-16 text-center">
                                        <svg class="w-14 h-14 mx-auto text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                        </svg>
                                        <p class="mt-3 text-sm font-medium text-slate-500 dark:text-slate-400">
                                            No hay modelos con solicitudes que coincidan con los filtros actuales.
                                        </p>
                                        @if($filtrosActivosCount > 0)
                                            <button type="button" wire:click="limpiarFiltros" class="mt-3 px-3.5 py-1.5 rounded-lg bg-[#FF9521] text-slate-950 text-xs font-bold">
                                                Limpiar filtros
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- VISTA DRILL-DOWN: DETALLE DEL MODELO (CON FILTROS HEREDADOS)       --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        @if($tabVista === 'detalle_modelo')
            <div class="space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <button
                        type="button"
                        wire:click="volverAResumen"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:text-[#FF9521] dark:hover:text-[#FF9521] transition-colors"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span>Resumen de piezas requeridas</span>
                    </button>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-slate-50 tracking-tight">
                                {{ $detalleModelo }}
                            </h2>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                {{ $detalleMarca }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-0.5">
                            {{ $detalleResumen['total_equipos'] }} equipo(s) · {{ $detalleResumen['total_solicitudes'] }} solicitud(es) con los filtros actuales
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            wire:click="toggleFiltros"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-all {{ $mostrarFiltros || $filtrosActivosCount > 0
                                ? 'bg-slate-900 dark:bg-slate-800 border-[#FF9521]/70 text-[#FF9521] shadow-md'
                                : 'bg-white/85 dark:bg-slate-900/80 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#FF9521]/50' }}"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            <span>Filtros avanzados</span>
                            @if($filtrosActivosCount > 0)
                                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FF9521] text-slate-950">
                                    {{ $filtrosActivosCount }}
                                </span>
                            @endif
                        </button>

                        <button
                            type="button"
                            wire:click="cambiarTab('historial_compras')"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-white/85 dark:bg-slate-900/80 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#FF9521]/50 transition-all"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Historial de compras</span>
                        </button>
                    </div>
                </div>

                {{-- 4 Etapas + Terminadas y Canceladas para este modelo --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                    @php
                        $etModelo = $detalleResumen['etapas'] ?? ['por_revisar' => 0, 'en_compra' => 0, 'listas' => 0, 'en_taller' => 0, 'confirmadas' => 0, 'canceladas' => 0];
                        $cardsEtapasModelo = [
                            ['key' => 'ETAPA_POR_REVISAR', 'num' => '1', 'label' => 'Por revisar',         'count' => $etModelo['por_revisar'] ?? 0, 'accent' => 'amber'],
                            ['key' => 'ETAPA_EN_COMPRA',   'num' => '2', 'label' => 'En compra (OC)',      'count' => $etModelo['en_compra'] ?? 0,   'accent' => 'indigo'],
                            ['key' => 'ETAPA_LISTAS',      'num' => '3', 'label' => 'Listas para asignar', 'count' => $etModelo['listas'] ?? 0,      'accent' => 'emerald'],
                            ['key' => 'ETAPA_EN_TALLER',   'num' => '4', 'label' => 'En taller',           'count' => $etModelo['en_taller'] ?? 0,   'accent' => 'blue'],
                            ['key' => 'CONFIRMADA',        'num' => '✓', 'label' => 'Terminadas',          'count' => $etModelo['confirmadas'] ?? 0, 'accent' => 'teal'],
                            ['key' => 'CANCELADA',         'num' => '✕', 'label' => 'Canceladas',          'count' => $etModelo['canceladas'] ?? 0,  'accent' => 'rose'],
                        ];
                    @endphp
                    @foreach($cardsEtapasModelo as $et)
                        @php
                            $etActiva = $filtroEstatus === $et['key'];
                            $dotClass = match($et['accent']) {
                                'amber'   => 'bg-amber-400 text-slate-950',
                                'indigo'  => 'bg-indigo-500 text-white',
                                'emerald' => 'bg-emerald-500 text-slate-950',
                                'blue'    => 'bg-blue-500 text-white',
                                'teal'    => 'bg-teal-500 text-slate-950',
                                'rose'    => 'bg-rose-500 text-white',
                            };
                        @endphp
                        <button
                            type="button"
                            wire:click="seleccionarEtapa('{{ $et['key'] }}')"
                            class="text-left rounded-2xl px-3 py-2.5 bg-white/85 dark:bg-slate-900/85 border transition-all shadow-sm hover:-translate-y-0.5 {{ $etActiva
                                ? 'border-[#FF9521] ring-2 ring-[#FF9521]/40 bg-amber-50/70 dark:bg-slate-900'
                                : 'border-slate-200/80 dark:border-slate-700/80 hover:border-[#FF9521]/50' }}"
                        >
                            <div class="flex items-center justify-between gap-1.5">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="w-5 h-5 rounded-full text-[11px] font-bold inline-flex items-center justify-center shrink-0 {{ $dotClass }}">{{ $et['num'] }}</span>
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $et['label'] }}</span>
                                </div>
                                <span class="font-mono text-base font-extrabold {{ $etActiva ? 'text-[#FF9521]' : 'text-slate-900 dark:text-white' }}">
                                    {{ $et['count'] }}
                                </span>
                            </div>
                        </button>
                    @endforeach
                </div>

                {{-- Panel de filtros dentro del detalle (heredados y modificables en vivo) --}}
                @if($mostrarFiltros)
                    <div class="rounded-2xl bg-white/85 dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-700/80 backdrop-blur-xl shadow-xl p-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Etapa / Estatus</label>
                                <select wire:model.live="filtroEstatus" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                                    @foreach($estatusUnificadoOptions as $option)
                                        <option value="{{ $option['value'] }}">
                                            {{ $option['label'] }}{{ $option['count'] !== null ? ' (' . $option['count'] . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Categoría</label>
                                <select wire:model.live="filtroCategoria" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                                    <option value="TODAS">Todas</option>
                                    @foreach($categoriasDisponibles as $catOp)
                                        <option value="{{ $catOp }}">{{ $catOp }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pieza</label>
                                <select wire:model.live="filtroPieza" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                                    <option value="TODOS">Todas</option>
                                    @foreach($piezas as $p)
                                        <option value="{{ $p['id'] }}">{{ $p['categoria'] ? $p['categoria'] . ' — ' : '' }}{{ $p['nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Técnico</label>
                                <select wire:model.live="filtroTecnico" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                                    <option value="TODOS">Todos</option>
                                    @foreach($tecnicos as $tec)
                                        <option value="{{ $tec['id'] }}">{{ $tec['nombre'] }} {{ $tec['apellido_paterno'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Búsqueda</label>
                                <input type="text" wire:model.live.debounce.300ms="busqueda" placeholder="Serie, pieza, técnico..." class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                            </div>

                            <div class="flex items-end">
                                <button type="button" wire:click="limpiarFiltros" class="w-full px-3 py-2 rounded-xl text-sm font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                    Limpiar
                                </button>
                            </div>
                        </div>
                    </div>
                @elseif($filtrosActivosCount > 0)
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-slate-500 dark:text-slate-400 font-medium">Filtros aplicados:</span>
                        @if($filtroEstatus !== 'ACTIVAS')
                            <span class="px-2.5 py-1 rounded-full bg-[#FF9521]/15 text-[#FF9521] border border-[#FF9521]/30 font-semibold">Etapa: {{ $etiquetaFiltroEstatus }}</span>
                        @endif
                        @if($filtroCategoria !== 'TODAS')
                            <span class="px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Categoría: {{ $filtroCategoria }}</span>
                        @endif
                        @if($filtroPieza !== 'TODOS')
                            <span class="px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Pieza filtrada</span>
                        @endif
                        @if($filtroTecnico !== 'TODOS')
                            <span class="px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">Técnico filtrado</span>
                        @endif
                        @if(trim($busqueda) !== '')
                            <span class="px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold">“{{ $busqueda }}”</span>
                        @endif
                        <button type="button" wire:click="toggleFiltros" class="text-[#FF9521] hover:underline font-semibold ml-1">Cambiar filtros</button>
                        <button type="button" wire:click="limpiarFiltros" class="text-rose-600 dark:text-rose-400 hover:underline font-semibold">Limpiar</button>
                    </div>
                @endif

                {{-- Tarjetas resumen por categoría del modelo (clic para filtrar categoría) --}}
                @if(count($detalleResumen['tarjetas']) > 0)
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                        @foreach($detalleResumen['tarjetas'] as $tarjeta)
                            @php
                                $catActiva = $filtroCategoria === $tarjeta['categoria'];
                            @endphp
                            <button
                                type="button"
                                wire:click="filtrarCategoriaDetalle(@js($tarjeta['categoria']))"
                                class="text-left rounded-2xl p-4 bg-white/85 dark:bg-slate-900/85 border transition-all shadow-sm hover:-translate-y-0.5 {{ $catActiva
                                    ? 'border-[#FF9521] ring-2 ring-[#FF9521]/40'
                                    : 'border-slate-200/80 dark:border-slate-700/80 hover:border-[#FF9521]/50' }}"
                            >
                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 truncate">
                                    {{ $tarjeta['categoria'] }}
                                </div>
                                <div class="text-2xl font-bold font-mono text-slate-900 dark:text-white mt-1">
                                    {{ $tarjeta['total'] }}
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 flex flex-wrap gap-x-2 gap-y-0.5">
                                    @if(($tarjeta['por_revisar'] ?? 0) > 0)
                                        <span class="text-amber-600 dark:text-amber-400 font-medium">{{ $tarjeta['por_revisar'] }} revisar</span>
                                    @endif
                                    @if(($tarjeta['en_compra'] ?? 0) > 0)
                                        <span class="text-indigo-600 dark:text-indigo-400 font-medium">{{ $tarjeta['en_compra'] }} en OC</span>
                                    @endif
                                    @if(($tarjeta['listas'] ?? 0) > 0)
                                        <span class="text-emerald-600 dark:text-emerald-400 font-medium">{{ $tarjeta['listas'] }} lista(s)</span>
                                    @endif
                                    @if(($tarjeta['en_taller'] ?? 0) > 0)
                                        <span class="text-blue-600 dark:text-blue-400 font-medium">{{ $tarjeta['en_taller'] }} taller</span>
                                    @endif
                                    @if(($tarjeta['cerradas'] ?? 0) > 0)
                                        <span class="text-slate-500 dark:text-slate-400 font-medium">{{ $tarjeta['cerradas'] }} cerr.</span>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- PESTAÑA 2: HISTORIAL DE SOLICITUDES (LISTA COMPLETA + MISMOS FILTROS) --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        @if($tabVista === 'cerradas')
            {{-- 4 Etapas + Terminadas y Canceladas clicables (igual que Por Modelo) --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                @foreach($cardsEtapasGlobal as $et)
                    @php
                        $etActiva = $filtroEstatus === $et['key'];
                        $dotClass = match($et['accent']) {
                            'amber'   => 'bg-amber-400 text-slate-950',
                            'indigo'  => 'bg-indigo-500 text-white',
                            'emerald' => 'bg-emerald-500 text-slate-950',
                            'blue'    => 'bg-blue-500 text-white',
                            'teal'    => 'bg-teal-500 text-slate-950',
                            'rose'    => 'bg-rose-500 text-white',
                        };
                    @endphp
                    <button
                        type="button"
                        wire:click="seleccionarEtapa('{{ $et['key'] }}')"
                        class="text-left rounded-2xl px-3 py-2.5 bg-white/85 dark:bg-slate-900/85 border transition-all shadow-sm hover:-translate-y-0.5 {{ $etActiva
                            ? 'border-[#FF9521] ring-2 ring-[#FF9521]/40 bg-amber-50/70 dark:bg-slate-900'
                            : 'border-slate-200/80 dark:border-slate-700/80 hover:border-[#FF9521]/50' }}"
                    >
                        <div class="flex items-center justify-between gap-1.5">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="w-5 h-5 rounded-full text-[11px] font-bold inline-flex items-center justify-center shrink-0 {{ $dotClass }}">{{ $et['num'] }}</span>
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $et['label'] }}</span>
                            </div>
                            <span class="font-mono text-base font-extrabold {{ $etActiva ? 'text-[#FF9521]' : 'text-slate-900 dark:text-white' }}">
                                {{ $et['count'] }}
                            </span>
                        </div>
                    </button>
                @endforeach
            </div>

            <div class="rounded-2xl bg-white/80 dark:bg-slate-950/75 border border-slate-200/80 dark:border-white/10 backdrop-blur-xl shadow-md shadow-slate-900/10 dark:shadow-lg dark:shadow-slate-900/30">
                <div class="px-5 py-4 border-b border-slate-200/60 dark:border-slate-800/80 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base sm:text-lg font-semibold text-slate-900 dark:text-slate-100">
                            Historial de solicitudes (lista completa)
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400">
                            Al entrar muestra Terminadas y Canceladas; usa las tarjetas o filtros para ver cualquier etapa en lista plana.
                        </p>
                    </div>
                    @if($filtrosActivosCount > 0)
                        <button type="button" wire:click="limpiarFiltros" class="self-start sm:self-auto px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                            Restablecer filtros
                        </button>
                    @endif
                </div>

                <div class="px-5 py-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Etapa / Estatus</label>
                        <select wire:model.live="filtroEstatus" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-900/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                            @foreach($estatusUnificadoOptions as $option)
                                <option value="{{ $option['value'] }}">
                                    {{ $option['label'] }}{{ $option['count'] !== null ? ' (' . $option['count'] . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Marca</label>
                        <select wire:model.live="filtroMarca" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-900/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                            <option value="TODAS">Todas</option>
                            @foreach($marcasDisponibles as $marcaOp)
                                <option value="{{ $marcaOp }}">{{ $marcaOp }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Categoría</label>
                        <select wire:model.live="filtroCategoria" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-900/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                            <option value="TODAS">Todas</option>
                            @foreach($categoriasDisponibles as $catOp)
                                <option value="{{ $catOp }}">{{ $catOp }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Técnico</label>
                        <select wire:model.live="filtroTecnico" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-900/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                            <option value="TODOS">Todos</option>
                            @foreach($tecnicos as $tec)
                                <option value="{{ $tec['id'] }}">{{ $tec['nombre'] }} {{ $tec['apellido_paterno'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pieza</label>
                        <select wire:model.live="filtroPieza" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-900/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                            <option value="TODOS">Todas</option>
                            @foreach($piezas as $p)
                                <option value="{{ $p['id'] }}">{{ $p['categoria'] ? $p['categoria'] . ' — ' : '' }}{{ $p['nombre'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Búsqueda rápida</label>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="busqueda"
                            placeholder="Técnico, serie, modelo..."
                            class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-900/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]"
                        >
                    </div>
                </div>
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- TABLA OPERATIVA COMPARTIDA (DETALLE DEL MODELO + HISTORIAL SOL.)  --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        @if(in_array($tabVista, ['detalle_modelo', 'cerradas'], true) && $solicitudes !== null)
            <div class="rounded-2xl bg-white/80 dark:bg-slate-950/80 border border-slate-200/80 dark:border-white/10 backdrop-blur-xl dark:backdrop-blur-2xl shadow-md shadow-slate-900/10 dark:shadow-lg dark:shadow-slate-900/30 overflow-hidden">
                {{-- Barra de conteo y acciones masivas --}}
                <div class="px-5 py-3.5 border-b border-slate-200/60 dark:border-slate-800/80 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                        Mostrando
                        <span class="font-bold text-slate-900 dark:text-slate-50">{{ $solicitudes->total() }}</span>
                        solicitud(es)
                        @if(trim($busqueda) !== '')
                            para “<span class="font-semibold">{{ $busqueda }}</span>”
                        @endif
                    </p>

                    <div class="flex flex-wrap items-center gap-2">
                        @if(count($selected) > 0)
                            <span class="inline-block px-2.5 py-1 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 font-semibold text-xs">
                                {{ count($selected) }} seleccionada(s)
                            </span>
                            @if(($resumenSeleccion['sin_identificar'] ?? 0) > 0)
                                <span class="inline-block px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300 font-semibold text-xs">
                                    {{ $resumenSeleccion['sin_identificar'] }} sin identificar
                                </span>
                            @endif
                            @if(($resumenSeleccion['para_procesar'] ?? 0) > 0)
                                <button type="button" wire:click="abrirModalProcesarSeleccion"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#FF9521] hover:bg-amber-500 text-slate-950 text-xs font-bold shadow-md transition-colors">
                                    Procesar selección · Apartar / OC ({{ $resumenSeleccion['para_procesar'] }})
                                </button>
                            @endif
                            @if(($resumenSeleccion['equipos_listos_asignar'] ?? 0) > 0 && ($resumenSeleccion['equipos_no_listos'] ?? 0) === 0)
                                <button type="button" wire:click="abrirModalAsignarLote"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold shadow-md transition-colors">
                                    Asignar a técnico ({{ $resumenSeleccion['equipos_listos_asignar'] }} eq.)
                                </button>
                            @endif
                        @endif
                        <button type="button" wire:click="exportarSeleccion" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-900 dark:bg-slate-800 text-white text-xs font-medium shadow-md hover:bg-slate-800 dark:hover:bg-slate-700 border border-slate-700 transition-colors">
                            Exportar
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-[1280px] w-full text-sm sm:text-base text-left">
                        <thead class="bg-slate-100 border-b border-slate-200 dark:bg-slate-950/90 dark:border-slate-800/80">
                            <tr>
                                <th class="px-4 py-3">
                                    <input type="checkbox" wire:model.live="selectPage" class="h-4 w-4 text-blue-600 rounded border-slate-300">
                                </th>
                                <th class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">Solicitud</th>
                                <th class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">Equipo</th>
                                <th class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">Técnico</th>
                                <th class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">Fechas</th>
                                <th class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">Estado</th>
                                <th class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap text-right">Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($solicitudes as $solicitud)
                                @php
                                    $equipo = $solicitud->equipo ?? $solicitud->asignacionEquipo?->equipo;
                                    $eqIdRow = $solicitud->equipo_id ?: $solicitud->asignacionEquipo?->equipo_id;
                                    $resumenEq = $eqIdRow ? ($equipoResumenMap[$eqIdRow] ?? null) : null;
                                    $tecnico = $solicitud->solicitadoPor;
                                    $reasignado = $solicitud->reasignadoA;
                                    $pieza = $solicitud->catalogoPieza;
                                    $intentoNum = $solicitud->intentos->count();
                                    $etapaInfo = $solicitud->etapaCompraInfo();
                                    $catIdRow = $solicitud->catalogo_pieza_id;
                                    $stockDispCat = $catIdRow ? (int) ($radarStock[$catIdRow] ?? 0) : null;
                                    $enOcCat = $catIdRow ? (int) ($radarEnOc[$catIdRow] ?? 0) : null;

                                    $cantReqRow = max(1, (int) ($solicitud->cantidad ?? 1));
                                    $hayStockSuficiente = $catIdRow && ($stockDispCat ?? 0) >= $cantReqRow;
                                    $esMultipieza = $resumenEq && $resumenEq['total_activas'] > 1;
                                    $paqueteCompleto = (bool) ($resumenEq['paquete_completo'] ?? false);
                                    $enOcLigada = $solicitud->estatus === 'PENDIENTE_COMPRA' && ! empty($solicitud->compra_inventario_item_id);

                                    if ($solicitud->estatus === 'CONFIRMADA') {
                                        if ($solicitud->funciono) {
                                            $badgeColor = 'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:border-emerald-700/50';
                                            $labelEstatus = 'Confirmada (En calidad)';
                                        } else {
                                            $badgeColor = 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-900/30 dark:text-rose-400 dark:border-rose-700/50';
                                            $labelEstatus = 'Pieza fallida';
                                        }
                                    } elseif ($solicitud->estatus === 'REQUIERE_REASIGNACION') {
                                        $badgeColor = 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-900/30 dark:text-rose-300 dark:border-rose-700/50';
                                        $labelEstatus = 'Falló pieza · reasignar';
                                    } elseif ($enOcLigada) {
                                        $badgeColor = 'bg-indigo-100 text-indigo-700 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-300 dark:border-indigo-700/50';
                                        $labelEstatus = 'En compra (OC)';
                                    } elseif ($solicitud->estatus === 'APARTADA' || $solicitud->estatus === 'COMPRADA') {
                                        if ($paqueteCompleto) {
                                            $badgeColor = 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700/50';
                                            $labelEstatus = 'Lista para asignar';
                                        } else {
                                            $badgeColor = 'bg-cyan-100 text-cyan-800 border-cyan-200 dark:bg-cyan-900/30 dark:text-cyan-300 dark:border-cyan-700/50';
                                            $labelEstatus = 'Apartada';
                                        }
                                    } else {
                                        $badgeColor = match($solicitud->estatus) {
                                            'PENDIENTE'          => 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-300 dark:border-yellow-700/50',
                                            'PENDIENTE_COMPRA'   => 'bg-orange-100 text-orange-800 border-orange-200 dark:bg-orange-900/30 dark:text-orange-300 dark:border-orange-700/50',
                                            'SURTIDA_INVENTARIO' => 'bg-blue-100 text-blue-700 border-blue-200 dark:bg-blue-900/30 dark:text-blue-300 dark:border-blue-700/50',
                                            'CANCELADA'          => 'bg-red-100 text-red-700 border-red-200 dark:bg-red-900/30 dark:text-red-400 dark:border-red-700/50',
                                            default              => 'bg-slate-100 text-slate-600 border-slate-200',
                                        };
                                        $labelEstatus = match($solicitud->estatus) {
                                            'PENDIENTE'          => 'Por revisar',
                                            'PENDIENTE_COMPRA'   => 'Por revisar (sin OC)',
                                            'SURTIDA_INVENTARIO' => 'En taller',
                                            'CANCELADA'          => 'Cancelada',
                                            default              => \App\Models\SolicitudPieza::labelsEstatus()[$solicitud->estatus] ?? $solicitud->estatus,
                                        };
                                    }
                                @endphp

                                <tr class="border-b border-slate-200 dark:border-slate-800/80 hover:bg-white/60 dark:hover:bg-slate-800/60 transition-colors">
                                    <td class="px-4 py-4 align-top w-12">
                                        <input type="checkbox" wire:model.live="selected" value="{{ $solicitud->id }}" class="h-4 w-4 text-blue-600 rounded border-slate-300">
                                    </td>
                                    <td class="px-4 py-4 align-top">
                                        <div class="space-y-2">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h3 class="font-semibold text-slate-900 dark:text-slate-50">
                                                    {{ $solicitud->titulo_solicitud }}
                                                </h3>
                                                @if(($solicitud->cantidad ?? 1) > 1)
                                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">
                                                        ×{{ $solicitud->cantidad }}
                                                    </span>
                                                @endif
                                                @if($intentoNum > 0)
                                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                        {{ $intentoNum }} intento(s)
                                                    </span>
                                                @endif
                                                @if(!$solicitud->catalogo_pieza_id && $solicitud->puedeReportarError())
                                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">
                                                        Sin identificar
                                                    </span>
                                                @endif
                                            </div>

                                            @if($pieza)
                                                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                                                    <span class="font-medium text-slate-700 dark:text-slate-300">Pieza:</span>
                                                    {{ $pieza->categoria }} — {{ $pieza->nombre }}
                                                </p>
                                                @if(!in_array($solicitud->estatus, ['CONFIRMADA', 'CANCELADA'], true))
                                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                                        <span class="px-2 py-0.5 rounded-md {{ $stockDispCat > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                                            Stock libre: {{ $stockDispCat }}
                                                        </span>
                                                        @if($enOcCat > 0)
                                                            <span class="px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300 font-semibold">
                                                                En OC activa: {{ $enOcCat }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif
                                            @elseif(!$solicitud->catalogo_pieza_id && ($solicitud->categoria_solicitada_texto || $solicitud->detalle_solicitado_texto))
                                                <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 space-y-0.5">
                                                    @if($solicitud->categoria_solicitada_texto)
                                                        <p><span class="font-medium text-slate-700 dark:text-slate-300">Categoría:</span> {{ $solicitud->categoria_solicitada_texto }}</p>
                                                    @endif
                                                    @if($solicitud->detalle_solicitado_texto)
                                                        <p><span class="font-medium text-slate-700 dark:text-slate-300">Detalle:</span> {{ $solicitud->detalle_solicitado_texto }}</p>
                                                    @endif
                                                </div>
                                            @endif

                                            @if($solicitud->notas_respuesta)
                                                <p class="text-xs sm:text-sm text-indigo-600 dark:text-indigo-300">
                                                    <span class="font-medium">Notas:</span> {{ $solicitud->notas_respuesta }}
                                                </p>
                                            @endif

                                            @if($solicitud->requiere_cable_bateria)
                                                <div class="flex items-center gap-1.5 mt-2">
                                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">
                                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                                            <path d="M8 2a1 1 0 011 1v1h2V3a1 1 0 112 0v1h2V3a1 1 0 112 0v14a2 2 0 01-2 2H4a2 2 0 01-2-2V3a1 1 0 011-1h2V2a1 1 0 011-1zm6 2H6v12h8V4z"/>
                                                        </svg>
                                                        +Cable
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-4 py-4 align-top">
                                        <div class="space-y-1">
                                            @if($equipo)
                                                <p class="font-mono text-sm text-slate-900 dark:text-slate-50">
                                                    {{ $equipo->numero_serie }}
                                                </p>
                                                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                                                    {{ $equipo->marca }} {{ $equipo->modelo }}
                                                </p>
                                            @else
                                                <span class="text-slate-400">Sin equipo</span>
                                            @endif

                                            @if($solicitud->inventarioPieza)
                                                <p class="text-xs text-emerald-600 dark:text-emerald-300">
                                                    Inventario #{{ $solicitud->inventarioPieza->id }} ({{ $solicitud->inventarioPieza->almacen?->nombre ?? 'Almacén' }})
                                                </p>
                                            @endif

                                            @if($resumenEq && $resumenEq['total_activas'] > 1)
                                                <div class="pt-1 flex flex-wrap items-center gap-1.5">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $resumenEq['paquete_completo'] ? 'bg-[#FF9521]/20 text-[#FF9521] border border-[#FF9521]/40' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                                        Paquete: {{ $resumenEq['listas'] }}/{{ $resumenEq['total_activas'] }} listas
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-4 py-4 align-top">
                                        <div class="space-y-1">
                                            @if($tecnico)
                                                <p class="font-medium text-slate-900 dark:text-slate-50">
                                                    {{ $tecnico->nombre }} {{ $tecnico->apellido_paterno }}
                                                </p>
                                            @endif
                                            @if($reasignado && $reasignado->id !== $tecnico?->id)
                                                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                                                    Reasignado a: {{ $reasignado->nombre }} {{ $reasignado->apellido_paterno }}
                                                </p>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-4 py-4 align-top whitespace-nowrap">
                                        <div class="space-y-1 text-xs sm:text-sm text-slate-600 dark:text-slate-400">
                                            <p>
                                                <span class="font-medium text-slate-700 dark:text-slate-300">Solicitada:</span>
                                                {{ $solicitud->created_at->format('d/m/Y H:i') }}
                                            </p>
                                            <p>
                                                <span class="font-medium text-slate-700 dark:text-slate-300">Respondida:</span>
                                                {{ $solicitud->respondida_en ? $solicitud->respondida_en->format('d/m/Y H:i') : 'Pendiente' }}
                                            </p>
                                        </div>
                                    </td>

                                    <td class="px-4 py-4 align-top whitespace-nowrap">
                                        <div class="space-y-1">
                                            <span class="inline-flex px-3 py-1 rounded-full text-xs sm:text-sm border font-semibold {{ $badgeColor }}">
                                                {{ $labelEstatus }}
                                            </span>
                                            @if(($solicitud->estatus === 'APARTADA' || $solicitud->estatus === 'COMPRADA') && ! $paqueteCompleto && ! empty($resumenEq['esperando_texto']))
                                                <p class="text-[11px] font-semibold {{ ($resumenEq['esperando_en_oc'] ?? false) ? 'text-indigo-600 dark:text-indigo-300' : 'text-amber-600 dark:text-amber-300' }} max-w-[230px] whitespace-normal">
                                                    Esperando: {{ $resumenEq['esperando_texto'] }}
                                                </p>
                                            @elseif(in_array($etapaInfo['clave'], ['POR_GENERAR_OC', 'EN_AUTORIZACION', 'EN_CAMINO', 'OC_RECIBIDA', 'COMPRADA_EN_ALMACEN', 'APARTADA'], true))
                                                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                                    {{ $etapaInfo['label'] }}
                                                </p>
                                            @endif
                                            @if($solicitud->estatus === 'COMPRADA' && !$solicitud->inventario_pieza_id)
                                                <p class="text-[11px] font-semibold text-amber-500">
                                                    Sin lote ligado — usa "Apartar de inventario"
                                                </p>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-4 py-4 align-top text-right whitespace-nowrap">
                                        @php
                                            $puedeApartar = $solicitud->puedeApartarse();
                                            $puedeSurtir = $solicitud->puedeSerSurtidaDesdeInventario();
                                            $puedeIdentificar = ! $solicitud->catalogo_pieza_id && $solicitud->puedeReportarError();
                                            $puedeGenerarOc = $solicitud->catalogo_pieza_id
                                                && empty($solicitud->compra_inventario_item_id)
                                                && in_array($solicitud->estatus, ['PENDIENTE', 'PENDIENTE_COMPRA', 'REQUIERE_REASIGNACION'], true);
                                            $puedeCambiarCatalogo = (bool) $solicitud->catalogo_pieza_id && $solicitud->puedeReportarError();
                                            $puedeError = $solicitud->puedeReportarError();
                                            $puedeCancelar = $solicitud->puedeCancelarse();

                                            // Determinar la ÚNICA acción principal según la etapa de la solicitud
                                            $accionPrincipal = null; // ['tipo' => 'btn'|'info', ...]
                                            if (in_array($solicitud->estatus, ['CONFIRMADA', 'CANCELADA'], true)) {
                                                $accionPrincipal = null;
                                            } elseif ($solicitud->estatus === 'SURTIDA_INVENTARIO') {
                                                $tecInstalando = $reasignado ?: $tecnico;
                                                $accionPrincipal = [
                                                    'tipo' => 'info',
                                                    'texto' => $tecInstalando ? 'Con '.$tecInstalando->nombre : 'En taller',
                                                    'clase' => 'bg-blue-500/10 text-blue-600 dark:text-blue-300 border-blue-500/30',
                                                ];
                                            } elseif ($enOcLigada) {
                                                $ocRef = $solicitud->compraItem?->compra;
                                                $ocLabel = $ocRef?->folio ?: ($ocRef ? 'OC #'.$ocRef->id : 'OC');
                                                $ocSub = $ocRef?->estatus === 'APROBADA' ? 'En camino' : 'Esperando CEO';
                                                $accionPrincipal = [
                                                    'tipo' => 'info',
                                                    'texto' => $ocLabel.' · '.$ocSub,
                                                    'clase' => 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 border-indigo-500/30',
                                                ];
                                            } elseif ($solicitud->estatus === 'APARTADA' || $solicitud->estatus === 'COMPRADA') {
                                                if ($solicitud->estatus === 'COMPRADA' && ! $solicitud->inventario_pieza_id) {
                                                    $accionPrincipal = [
                                                        'tipo' => 'btn',
                                                        'texto' => 'Apartar stock',
                                                        'wire' => "abrirModalApartar({$solicitud->id})",
                                                        'clase' => 'bg-cyan-600 hover:bg-cyan-500 text-white',
                                                    ];
                                                } elseif ($paqueteCompleto) {
                                                    $accionPrincipal = [
                                                        'tipo' => 'btn',
                                                        'texto' => 'Asignar a técnico',
                                                        'wire' => ($esMultipieza && $eqIdRow)
                                                            ? "abrirModalPaqueteEquipo({$eqIdRow})"
                                                            : "abrirModalSurtir({$solicitud->id})",
                                                        'clase' => 'bg-[#FF9521] hover:bg-amber-500 text-slate-950 font-bold',
                                                    ];
                                                } else {
                                                    $faltan = $resumenEq ? max(1, $resumenEq['total_activas'] - $resumenEq['listas']) : 1;
                                                    $esperaOc = (bool) ($resumenEq['esperando_en_oc'] ?? false);
                                                    $accionPrincipal = [
                                                        'tipo' => 'info',
                                                        'texto' => $esperaOc ? "Esperando compra ({$faltan})" : "Esperando {$faltan} pieza(s)",
                                                        'clase' => $esperaOc
                                                            ? 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border-indigo-500/30'
                                                            : 'bg-cyan-500/10 text-cyan-700 dark:text-cyan-300 border-cyan-500/30',
                                                    ];
                                                }
                                            } else {
                                                // Etapa 1: Por revisar
                                                if ($puedeIdentificar) {
                                                    $accionPrincipal = [
                                                        'tipo' => 'btn',
                                                        'texto' => 'Identificar pieza',
                                                        'wire' => "abrirModalHomologar({$solicitud->id})",
                                                        'clase' => 'bg-indigo-600 hover:bg-indigo-500 text-white',
                                                    ];
                                                } elseif ($hayStockSuficiente && $esMultipieza && $puedeApartar) {
                                                    $accionPrincipal = [
                                                        'tipo' => 'btn',
                                                        'texto' => 'Apartar stock',
                                                        'wire' => "abrirModalApartar({$solicitud->id})",
                                                        'clase' => 'bg-cyan-600 hover:bg-cyan-500 text-white',
                                                    ];
                                                } elseif ($hayStockSuficiente && ! $esMultipieza && $puedeSurtir) {
                                                    $accionPrincipal = [
                                                        'tipo' => 'btn',
                                                        'texto' => 'Asignar a técnico',
                                                        'wire' => "abrirModalSurtir({$solicitud->id})",
                                                        'clase' => 'bg-[#FF9521] hover:bg-amber-500 text-slate-950 font-bold',
                                                    ];
                                                } elseif ($puedeGenerarOc) {
                                                    $accionPrincipal = [
                                                        'tipo' => 'btn',
                                                        'texto' => 'Pedir en OC',
                                                        'wire' => "abrirModalGenerarOC({$solicitud->id})",
                                                        'clase' => 'bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold',
                                                    ];
                                                }
                                            }

                                            // Opciones secundarias (solo excepciones, dentro de ⋯)
                                            $secSoloApartar = $puedeApartar && $hayStockSuficiente && ! $esMultipieza
                                                && (($accionPrincipal['texto'] ?? '') !== 'Apartar stock');
                                            $secPedirOcAlt = $puedeGenerarOc && $hayStockSuficiente
                                                && (($accionPrincipal['texto'] ?? '') !== 'Pedir en OC');
                                            $tieneSecundarias = $secSoloApartar || $secPedirOcAlt || $puedeCambiarCatalogo || $puedeError || $puedeCancelar;
                                        @endphp

                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @if($accionPrincipal && $accionPrincipal['tipo'] === 'btn')
                                                <button
                                                    type="button"
                                                    wire:click="{{ $accionPrincipal['wire'] }}"
                                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold shadow-sm transition-colors {{ $accionPrincipal['clase'] }}"
                                                >
                                                    {{ $accionPrincipal['texto'] }}
                                                </button>
                                            @elseif($accionPrincipal && $accionPrincipal['tipo'] === 'info')
                                                <span class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold border {{ $accionPrincipal['clase'] }}">
                                                    {{ $accionPrincipal['texto'] }}
                                                </span>
                                            @elseif(!$tieneSecundarias)
                                                <span class="text-xs text-slate-400 dark:text-slate-500">—</span>
                                            @endif

                                            @if($tieneSecundarias)
                                                <x-dropdown align="right" width="56" contentClasses="py-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
                                                    <x-slot name="trigger">
                                                        <button
                                                            type="button"
                                                            title="Más opciones"
                                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 transition-colors"
                                                        >
                                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                                <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z" />
                                                            </svg>
                                                        </button>
                                                    </x-slot>

                                                    <x-slot name="content">
                                                        @if($secSoloApartar)
                                                            <button
                                                                type="button"
                                                                wire:click="abrirModalApartar({{ $solicitud->id }})"
                                                                class="block w-full px-4 py-2 text-left text-xs sm:text-sm text-cyan-700 dark:text-cyan-300 hover:bg-cyan-50 dark:hover:bg-cyan-900/20 transition-colors"
                                                            >
                                                                Solo apartar stock
                                                            </button>
                                                        @endif

                                                        @if($secPedirOcAlt)
                                                            <button
                                                                type="button"
                                                                wire:click="abrirModalGenerarOC({{ $solicitud->id }})"
                                                                class="block w-full px-4 py-2 text-left text-xs sm:text-sm text-[#FF9521] hover:bg-amber-50 dark:hover:bg-amber-900/20 transition-colors"
                                                            >
                                                                Pedir en OC en su lugar
                                                            </button>
                                                        @endif

                                                        @if($puedeCambiarCatalogo)
                                                            <button
                                                                type="button"
                                                                wire:click="abrirModalHomologar({{ $solicitud->id }})"
                                                                class="block w-full px-4 py-2 text-left text-xs sm:text-sm text-indigo-700 dark:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-colors"
                                                            >
                                                                Cambiar pieza de catálogo
                                                            </button>
                                                        @endif

                                                        @if($puedeError)
                                                            <button
                                                                type="button"
                                                                wire:click="abrirModalErrorReasignar({{ $solicitud->id }})"
                                                                class="block w-full px-4 py-2 text-left text-xs sm:text-sm text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-900/20 transition-colors"
                                                            >
                                                                Reportar error / Reasignar
                                                            </button>
                                                        @endif

                                                        @if($puedeCancelar)
                                                            <button
                                                                type="button"
                                                                wire:click="abrirModalCancelar({{ $solicitud->id }})"
                                                                class="block w-full px-4 py-2 text-left text-xs sm:text-sm text-slate-700 dark:text-slate-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-700 dark:hover:text-red-300 transition-colors"
                                                            >
                                                                Cancelar {{ $esMultipieza ? 'paquete' : 'solicitud' }}
                                                            </button>
                                                        @endif
                                                    </x-slot>
                                                </x-dropdown>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-16 text-center">
                                        <svg class="w-16 h-16 mx-auto text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                        </svg>
                                        <p class="mt-4 text-slate-500 dark:text-slate-400">No hay solicitudes para mostrar</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-4 py-4 border-t border-slate-200 dark:border-slate-800">
                    {{ $solicitudes->links() }}
                </div>
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- PESTAÑA 3: HISTORIAL DE COMPRAS DE PIEZAS (ÓRDENES DE COMPRA)     --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        @if($tabVista === 'historial_compras')
            @php
                $kpisHist = $historialCompras['kpis'];
                $itemsHist = $historialCompras['items'];
            @endphp

            <div class="space-y-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-slate-50 tracking-tight">
                            Historial de compras de piezas
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-0.5">
                            Partidas de refacciones registradas en Órdenes de Compra (OC)
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            wire:click="toggleFiltrosHistorial"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-all {{ $mostrarFiltrosHistorial || $filtrosHistorialActivosCount > 0
                                ? 'bg-slate-900 dark:bg-slate-800 border-[#FF9521]/70 text-[#FF9521] shadow-md'
                                : 'bg-white/85 dark:bg-slate-900/80 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#FF9521]/50' }}"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            <span>Filtros avanzados</span>
                            @if($filtrosHistorialActivosCount > 0)
                                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FF9521] text-slate-950">
                                    {{ $filtrosHistorialActivosCount }}
                                </span>
                            @endif
                        </button>
                    </div>
                </div>

                @if($mostrarFiltrosHistorial)
                    <div class="rounded-2xl bg-white/85 dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-700/80 backdrop-blur-xl shadow-xl p-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Buscar</label>
                                <input type="text" wire:model.live.debounce.300ms="histBusqueda" placeholder="Folio OC, pieza, proveedor, #solicitud..." class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Proveedor</label>
                                <select wire:model.live="histProveedorId" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                                    <option value="TODOS">Todos los proveedores</option>
                                    @foreach($proveedoresOc as $prov)
                                        <option value="{{ $prov->id }}">{{ $prov->nombre_empresa }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Estatus OC</label>
                                <select wire:model.live="histEstatusOc" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                                    <option value="TODOS">Todos</option>
                                    <option value="PENDIENTE_GERENTE">Pendiente Gerente</option>
                                    <option value="PENDIENTE_CEO">Pendiente CEO</option>
                                    <option value="APROBADA">Aprobada (En camino)</option>
                                    <option value="RECIBIDA">Recibida</option>
                                    <option value="RECHAZADA">Rechazada</option>
                                    <option value="CANCELADA">Cancelada</option>
                                </select>
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Moneda</label>
                                <select wire:model.live="histMoneda" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                                    <option value="TODAS">Todas</option>
                                    <option value="MXN">MXN</option>
                                    <option value="USD">USD</option>
                                </select>
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Fecha desde</label>
                                <input type="date" wire:model.live="histDesde" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Fecha hasta</label>
                                <input type="date" wire:model.live="histHasta" class="w-full px-3 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                            </div>

                            <div class="flex flex-col gap-1">
                                <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total MXN (mín / máx)</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="number" step="0.01" wire:model.live.debounce.400ms="histCostoMin" placeholder="Mín" class="w-full px-2.5 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                                    <input type="number" step="0.01" wire:model.live.debounce.400ms="histCostoMax" placeholder="Máx" class="w-full px-2.5 py-2 text-sm rounded-xl bg-white dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-[#FF9521]">
                                </div>
                            </div>

                            <div class="flex items-end">
                                <button type="button" wire:click="limpiarFiltrosHistorial" class="w-full px-3 py-2 rounded-xl text-sm font-semibold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                    Limpiar filtros
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 4 KPIs de Historial de Compras --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="rounded-2xl p-4 bg-white/85 dark:bg-slate-900/85 border border-slate-200/80 dark:border-slate-700/80 shadow-md">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            {{ $filtrosHistorialActivosCount > 0 ? 'Gasto filtrado (MXN)' : 'Gasto registrado (MXN)' }}
                        </div>
                        <div class="text-2xl font-bold font-mono text-slate-900 dark:text-white mt-1.5">
                            ${{ number_format($kpisHist['gasto_mxn'], 2) }}
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            {{ $kpisHist['ocs_count'] }} orden(es) de compra
                        </div>
                    </div>

                    <div class="rounded-2xl p-4 bg-white/85 dark:bg-slate-900/85 border border-slate-200/80 dark:border-slate-700/80 shadow-md">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Partidas registradas
                        </div>
                        <div class="text-2xl font-bold font-mono text-slate-900 dark:text-white mt-1.5">
                            {{ $kpisHist['compras_count'] }}
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            partidas de piezas en OC
                        </div>
                    </div>

                    <div class="rounded-2xl p-4 bg-white/85 dark:bg-slate-900/85 border border-slate-200/80 dark:border-slate-700/80 shadow-md">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Solicitudes sin OC
                        </div>
                        <div class="text-2xl font-bold font-mono text-[#FF9521] mt-1.5">
                            {{ $kpisHist['piezas_sin_comprar'] }}
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            activas pendientes de comprar
                        </div>
                    </div>

                    <div class="rounded-2xl p-4 bg-white/85 dark:bg-slate-900/85 border border-slate-200/80 dark:border-slate-700/80 shadow-md">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Proveedor más usado
                        </div>
                        <div class="text-lg font-bold text-slate-900 dark:text-white mt-1.5 truncate" title="{{ $kpisHist['proveedor_top'] ?? '—' }}">
                            {{ $kpisHist['proveedor_top'] ?? '—' }}
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            {{ $kpisHist['proveedor_top'] ? $kpisHist['proveedor_top_count'] . ' partida(s)' : 'Sin registros' }}
                        </div>
                    </div>
                </div>

                {{-- Tabla de compras reales de piezas --}}
                <div class="rounded-2xl bg-white/85 dark:bg-slate-950/80 border border-slate-200/80 dark:border-white/10 backdrop-blur-xl shadow-md dark:shadow-2xl overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-[980px] w-full text-sm text-left">
                            <thead class="bg-slate-100/90 dark:bg-slate-900/90 border-b border-slate-200 dark:border-slate-800/80">
                                <tr>
                                    <th class="px-4 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Fecha</th>
                                    <th class="px-4 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Folio OC</th>
                                    <th class="px-4 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pieza</th>
                                    <th class="px-4 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Proveedor</th>
                                    <th class="px-4 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Estatus OC</th>
                                    <th class="px-4 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Costo unit.</th>
                                    <th class="px-4 py-3.5 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Total (MXN)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800/80">
                                @forelse($itemsHist as $item)
                                    @php
                                        $compra = $item->compra;
                                        $moneda = $compra?->moneda ?: 'MXN';
                                        $tc = $moneda === 'USD' ? (float) ($compra?->tipo_cambio ?: 1) : 1.0;
                                        $unitOrig = (float) ($item->precio_unitario ?? 0);
                                        $totalMxn = $unitOrig * (int) $item->cantidad * $tc;

                                        $ocBadge = match($compra?->estatus) {
                                            'RECIBIDA'          => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300 border-emerald-200 dark:border-emerald-700/50',
                                            'APROBADA'          => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300 border-blue-200 dark:border-blue-700/50',
                                            'PENDIENTE_CEO'     => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300 border-amber-200 dark:border-amber-700/50',
                                            'PENDIENTE_GERENTE' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300 border-yellow-200 dark:border-yellow-700/50',
                                            'CANCELADA', 'RECHAZADA' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-300 border-rose-200 dark:border-rose-700/50',
                                            default             => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition-colors">
                                        <td class="px-4 py-3.5 whitespace-nowrap font-mono text-xs text-slate-600 dark:text-slate-300">
                                            {{ $compra?->fecha_compra?->format('d/m/Y') ?? $item->created_at?->format('d/m/Y') }}
                                        </td>

                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <span class="font-mono font-semibold text-slate-900 dark:text-slate-100">
                                                {{ $compra?->folio ?: ('OC #' . $compra?->id) }}
                                            </span>
                                            @if($item->almacen)
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                                    {{ $item->almacen->nombre }}
                                                </div>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3.5">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-semibold text-slate-900 dark:text-slate-50">
                                                    {{ $item->catalogoPieza?->nombre ?? 'Pieza #' . $item->catalogo_pieza_id }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-[#FF9521]/20 text-[#FF9521]">
                                                    ×{{ $item->cantidad }}
                                                </span>
                                            </div>
                                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                                @if($item->catalogoPieza?->categoria)
                                                    <span>{{ $item->catalogoPieza->categoria }}</span>
                                                @endif
                                                @if($item->solicitudesPiezas->isNotEmpty())
                                                    <span class="text-indigo-600 dark:text-indigo-300 font-medium">
                                                        Sol.: {{ $item->solicitudesPiezas->pluck('id')->map(fn($id) => '#'.$id)->implode(', ') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>

                                        <td class="px-4 py-3.5 text-slate-700 dark:text-slate-300">
                                            {{ $compra?->proveedor?->nombre_empresa ?? 'Sin proveedor' }}
                                        </td>

                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold border {{ $ocBadge }}">
                                                {{ str_replace('_', ' ', $compra?->estatus ?? 'N/A') }}
                                            </span>
                                        </td>

                                        <td class="px-4 py-3.5 whitespace-nowrap text-right font-mono text-xs sm:text-sm text-slate-700 dark:text-slate-200">
                                            ${{ number_format($unitOrig, 2) }} <span class="text-[11px] text-slate-400">{{ $moneda }}</span>
                                            @if($moneda === 'USD')
                                                <div class="text-[10px] text-slate-400">TC {{ number_format($tc, 2) }}</div>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3.5 whitespace-nowrap text-right font-mono font-bold text-slate-900 dark:text-white">
                                            ${{ number_format($totalMxn, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-16 text-center">
                                            <p class="text-sm text-slate-500 dark:text-slate-400">
                                                No hay compras de piezas registradas que coincidan con los filtros.
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($itemsHist)
                        <div class="px-4 py-4 border-t border-slate-200 dark:border-slate-800">
                            {{ $itemsHist->links() }}
                        </div>
                    @endif
                </div>
            </div>
        @endif

    </div>

    {{-- Modal: Reasignar o Apartar con pieza --}}
    @if($modalSurtir)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
              wire:click.self="cerrarModales">
            <div class="w-full max-w-lg rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl">

                <div class="p-6 border-b border-slate-700">
                    <h3 class="text-xl font-bold text-white">
                        {{ $modoInventarioModal === 'apartar' ? 'Apartar pieza de inventario' : 'Surtir y asignar pieza' }}
                    </h3>
                    <p class="text-sm text-slate-400 mt-1">
                        {{ $modoInventarioModal === 'apartar'
                            ? 'Reserva las unidades en inventario para este equipo mientras llegan las piezas restantes.'
                            : 'Selecciona la entrada de inventario y el técnico que instalará la pieza.' }}
                    </p>
                </div>

                <div class="p-6 space-y-4">
                    {{-- Info del equipo/solicitud --}}
                    @if($solicitudSeleccionada)
                        <div class="p-3 rounded-xl bg-slate-800/80 border border-slate-700 text-sm text-slate-300 space-y-1">
                            <p><span class="font-medium text-white">Pieza solicitada:</span> {{ $solicitudSeleccionada->titulo_solicitud }}</p>
                            @if(($solicitudSeleccionada->cantidad ?? 1) > 1)
                                <p class="flex items-center gap-1">
                                    <span class="font-medium text-white">Cantidad requerida:</span>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-900/40 text-amber-300 text-xs font-bold">
                                        {{ $solicitudSeleccionada->cantidad }} unidades
                                    </span>
                                </p>
                            @endif
                            @if($solicitudSeleccionada->requiere_cable_bateria)
                                <p class="flex items-center gap-1">
                                    <span class="font-medium text-white">Accesorios:</span>
                                    <span class="px-2 py-0.5 rounded-full bg-rose-900/40 text-rose-300 text-xs font-medium flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M8 2a1 1 0 011 1v1h2V3a1 1 0 112 0v1h2V3a1 1 0 112 0v14a2 2 0 01-2 2H4a2 2 0 01-2-2V3a1 1 0 011-1h2V2a1 1 0 011-1zm6 2H6v12h8V4z"/></svg>
                                        +Cable
                                    </span>
                                </p>
                            @endif
                            @php $eq = $solicitudSeleccionada->equipo ?? $solicitudSeleccionada->asignacionEquipo?->equipo; @endphp
                            @if($eq)
                                <p><span class="font-medium text-white">Equipo:</span> {{ $eq->numero_serie }} — {{ $eq->marca }} {{ $eq->modelo }}</p>
                            @endif
                            @if($solicitudSeleccionada->solicitadoPor)
                                <p><span class="font-medium text-white">Solicitó:</span>
                                   {{ $solicitudSeleccionada->solicitadoPor->nombre }}
                                   {{ $solicitudSeleccionada->solicitadoPor->apellido_paterno }}</p>
                            @endif
                        </div>
                    @endif

                    {{-- Seleccionar pieza --}}
                    @if($modoInventarioModal !== 'apartar' && $solicitudSeleccionada?->inventario_pieza_id)
                        <div class="p-3 rounded-xl bg-cyan-950/60 border border-cyan-700/60 text-xs sm:text-sm text-cyan-200">
                            Esta solicitud ya tiene apartada la entrada de inventario <strong>#{{ $solicitudSeleccionada->inventario_pieza_id }}</strong>.
                            Puedes conservar ese apartado directamente o elegir otro lote con stock si está disponible abajo.
                        </div>
                    @endif

                    @if($piezasDisponibles && count($piezasDisponibles) > 0)
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">
                                Entrada de stock @if($modoInventarioModal === 'apartar' || !$solicitudSeleccionada?->inventario_pieza_id)<span class="text-red-400">*</span>@endif
                            </label>
                            @if(!$solicitudSeleccionada?->catalogo_pieza_id)
                                @php
                                    $catInferida = $solicitudSeleccionada->categoria_solicitada_texto !== 'Otro'
                                        ? $solicitudSeleccionada->categoria_solicitada_texto
                                        : null;
                                @endphp
                                <p class="text-xs text-amber-400 mb-2">
                                    Solicitud libre —
                                    @if($catInferida)
                                        mostrando stock de categoría <strong>{{ $catInferida }}</strong>.
                                    @else
                                        elige la pieza que mejor corresponda al pedido del técnico.
                                    @endif
                                </p>
                            @endif
                            <select wire:model="piezaSeleccionada"
                                    class="w-full px-4 py-2.5 rounded-xl bg-slate-800
                                           border border-slate-700
                                           text-slate-100
                                           focus:ring-2 focus:ring-[#FF9521] focus:border-transparent text-sm">
                                <option value="">-- Selecciona una entrada --</option>
                                @foreach($piezasDisponibles as $pieza)
                                    <option value="{{ $pieza->id }}">
                                        @if($pieza->catalogoPieza)
                                            [{{ $pieza->catalogoPieza->categoria }}] {{ $pieza->catalogoPieza->nombre }} —
                                        @endif
                                        {{ $pieza->almacen->nombre ?? 'Sin almacén' }}
                                        · {{ $pieza->cantidad_disponible }} disp.
                                        @if($pieza->numero_serie) · S/N: {{ $pieza->numero_serie }} @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('piezaSeleccionada')
                                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    @elseif($modoInventarioModal === 'apartar' || !$solicitudSeleccionada?->inventario_pieza_id)
                        <div class="p-3 rounded-xl bg-yellow-900/20 border border-yellow-800 text-sm text-yellow-300">
                            @php $cantReq = $solicitudSeleccionada?->cantidad ?? 1; @endphp
                            @if($cantReq > 1)
                                No hay stock con suficientes unidades disponibles (se necesitan <strong>{{ $cantReq }}</strong>).
                            @else
                                No hay stock disponible en inventario.
                            @endif
                            Registra o genera una Orden de Compra primero.
                        </div>
                    @endif

                    @if($modoInventarioModal !== 'apartar')
                        {{-- Seleccionar técnico que instalará --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">
                                Técnico que instalará la pieza <span class="text-red-400">*</span>
                            </label>
                            <select wire:model="tecnicoReasignadoId"
                                    class="w-full px-4 py-2.5 rounded-xl bg-slate-800
                                           border border-slate-700
                                           text-slate-100
                                           focus:ring-2 focus:ring-[#FF9521] focus:border-transparent text-sm">
                                <option value="">-- Selecciona un técnico --</option>
                                @foreach($tecnicos as $tec)
                                    <option value="{{ $tec['id'] }}">
                                        {{ $tec['nombre'] }} {{ $tec['apellido_paterno'] }}
                                    </option>
                                @endforeach
                            </select>
                            @error('tecnicoReasignadoId')
                                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Puntos para el técnico --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">
                                Puntos para el técnico <span class="text-red-400">*</span>
                            </label>
                            <p class="text-xs text-slate-400 mb-2">
                                Define cuántos puntos recibirá el técnico al instalar esta pieza correctamente.
                            </p>
                            <input type="number" wire:model="puntosOverride"
                                   min="0.01" step="0.01"
                                   placeholder="Ej: 1.5"
                                   class="w-full px-4 py-2.5 rounded-xl bg-slate-800
                                          border border-slate-700
                                          text-slate-100
                                          placeholder:text-slate-400
                                          focus:ring-2 focus:ring-[#FF9521] focus:border-transparent text-sm" />
                            @error('puntosOverride')
                                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    {{-- Notas --}}
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">
                            Notas (opcional)
                        </label>
                        <textarea wire:model="notasRespuesta" rows="2"
                                  placeholder="Observaciones..."
                                  class="w-full px-4 py-2.5 rounded-xl bg-slate-800
                                         border border-slate-700
                                         text-slate-100
                                         placeholder:text-slate-400
                                         focus:ring-2 focus:ring-[#FF9521] focus:border-transparent text-sm"></textarea>
                    </div>
                </div>

                <div class="p-6 border-t border-slate-700 flex gap-3 justify-end">
                    <button wire:click="cerrarModales"
                            class="px-4 py-2 rounded-lg bg-slate-800
                                   text-slate-300 hover:bg-slate-700 text-sm transition-all">
                        Cancelar
                    </button>
                    <button wire:click="surtirDeInventario"
                            @if((!$piezasDisponibles || count($piezasDisponibles) === 0) && !($modoInventarioModal !== 'apartar' && $solicitudSeleccionada?->inventario_pieza_id)) disabled @endif
                            class="px-6 py-2 rounded-lg bg-[#FF9521] hover:bg-amber-500
                                   text-slate-950 font-semibold shadow-lg text-sm transition-all
                                   disabled:opacity-40 disabled:cursor-not-allowed">
                        {{ $modoInventarioModal === 'apartar' ? 'Apartar para equipo' : 'Surtir y asignar' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Pendiente de Compra --}}
    @if($modalCompra)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
             wire:click.self="cerrarModales">
            <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 shadow-2xl">

                <div class="p-6 border-b border-slate-200 dark:border-slate-700">
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white">Pendiente de Compra</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">La pieza se gestionará por compra</p>
                </div>

                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                            Notas (opcional)
                        </label>
                        <textarea wire:model="notasRespuesta" rows="3"
                                  placeholder="Ej: Se solicitará al proveedor..."
                                  class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800
                                         border border-slate-200 dark:border-slate-700
                                         text-slate-900 dark:text-slate-100
                                         placeholder:text-slate-400
                                         focus:ring-2 focus:ring-orange-500 focus:border-transparent text-sm"></textarea>
                    </div>
                </div>

                <div class="p-6 border-t border-slate-200 dark:border-slate-700 flex gap-3 justify-end">
                    <button wire:click="cerrarModales"
                            class="px-4 py-2 rounded-lg bg-slate-100 dark:bg-slate-800
                                   text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 text-sm transition-all">
                        Cancelar
                    </button>
                    <button wire:click="marcarPendienteCompra"
                            class="px-6 py-2 rounded-lg bg-orange-500 hover:bg-orange-600
                                   text-white font-medium shadow-lg shadow-orange-500/30 text-sm transition-all">
                        Confirmar
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Cancelar --}}
    @if($modalCancelar)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
             wire:click.self="cerrarModales">
            <div class="w-full max-w-md rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl">

                <div class="p-6 border-b border-slate-700">
                    <h3 class="text-xl font-bold text-white">
                        {{ $cancelarEquipoPiezasCount > 1 ? 'Cancelar paquete completo del equipo' : 'Cancelar Solicitud' }}
                    </h3>
                    <p class="text-sm text-slate-400 mt-1">Esta acción no se puede deshacer</p>
                </div>

                <div class="p-6 space-y-4">
                    @if($cancelarEquipoPiezasCount > 1)
                        <div class="p-3 rounded-xl bg-red-950/60 border border-red-700/60 text-xs sm:text-sm text-red-200">
                            Este equipo tiene <strong>{{ $cancelarEquipoPiezasCount }} piezas solicitadas</strong>.
                            Por regla del sistema no se puede cancelar una sola pieza: al confirmar se cancelarán <strong>todas</strong>,
                            se liberarán las apartadas y el equipo regresará a Preparación.
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">
                            Motivo de cancelación <span class="text-red-400">*</span>
                        </label>
                        <textarea wire:model="motivoCancelacion" rows="4"
                                  placeholder="Explica por qué se cancela esta solicitud..."
                                  class="w-full px-4 py-2.5 rounded-xl bg-slate-800
                                         border border-slate-700
                                         text-slate-100
                                         placeholder:text-slate-400
                                         focus:ring-2 focus:ring-red-500 focus:border-transparent text-sm"></textarea>
                        @error('motivoCancelacion')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="p-6 border-t border-slate-700 flex gap-3 justify-end">
                    <button wire:click="cerrarModales"
                            class="px-4 py-2 rounded-lg bg-slate-800
                                   text-slate-300 hover:bg-slate-700 text-sm transition-all">
                        Volver
                    </button>
                    <button wire:click="cancelarSolicitud"
                            class="px-6 py-2 rounded-lg bg-red-600 hover:bg-red-500
                                   text-white font-medium shadow-lg shadow-red-500/30 text-sm transition-all">
                        {{ $cancelarEquipoPiezasCount > 1 ? 'Cancelar todo el paquete' : 'Cancelar Solicitud' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Asignar Paquete Completo de un Equipo --}}
    @if($modalPaqueteEquipo)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             wire:click.self="cerrarModales">
            <div class="w-full max-w-xl rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl">
                <div class="p-6 border-b border-slate-700">
                    <h3 class="text-xl font-bold text-white">Asignar Paquete de Piezas</h3>
                    <p class="text-sm text-slate-400 mt-1">
                        Todas las piezas de este equipo están listas y se asignarán juntas a un técnico con una sola puntuación.
                    </p>
                </div>

                <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Piezas incluidas ({{ count($paquetePiezas) }})</p>
                        @foreach($paquetePiezas as $item)
                            <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-slate-800/80 border border-slate-700 text-sm text-slate-200">
                                <div>
                                    <p class="font-semibold text-white">{{ $item['titulo'] }} <span class="text-amber-400">×{{ $item['cantidad'] }}</span></p>
                                    <p class="text-xs text-slate-400">Inv #{{ $item['inventario_id'] ?? '-' }} · {{ $item['almacen'] ?? 'Almacén' }}</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[11px] bg-emerald-900/40 text-emerald-300 border border-emerald-700/50">Lista</span>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">
                            Técnico que instalará todas las piezas <span class="text-red-400">*</span>
                        </label>
                        <select wire:model="tecnicoReasignadoId"
                                class="w-full px-4 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 focus:ring-2 focus:ring-[#FF9521] text-sm">
                            <option value="">-- Selecciona un técnico --</option>
                            @foreach($tecnicos as $tec)
                                <option value="{{ $tec['id'] }}">{{ $tec['nombre'] }} {{ $tec['apellido_paterno'] }}</option>
                            @endforeach
                        </select>
                        @error('tecnicoReasignadoId') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-1">
                            Puntuación única del paquete <span class="text-red-400">*</span>
                        </label>
                        <input type="number" wire:model="puntosOverride" min="0.01" step="0.01" placeholder="Ej: 2.0"
                               class="w-full px-4 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 focus:ring-2 focus:ring-[#FF9521] text-sm" />
                        @error('puntosOverride') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Notas para el técnico (opcional)</label>
                        <textarea wire:model="notasRespuesta" rows="2" placeholder="Indicaciones de instalación..."
                                  class="w-full px-4 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 focus:ring-2 focus:ring-[#FF9521] text-sm"></textarea>
                    </div>
                </div>

                <div class="p-6 border-t border-slate-700 flex justify-end gap-3">
                    <button wire:click="cerrarModales" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 text-sm">Cancelar</button>
                    <button wire:click="confirmarAsignarPaqueteEquipo" class="px-6 py-2 rounded-lg bg-[#FF9521] hover:bg-amber-500 text-slate-950 font-bold text-sm shadow-lg">
                        Asignar paquete completo
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Asignar en Lote varios Equipos Seleccionados --}}
    @if($modalAsignarLote)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             wire:click.self="cerrarModales">
            <div class="w-full max-w-2xl rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl">
                <div class="p-6 border-b border-slate-700">
                    <h3 class="text-xl font-bold text-white">Asignar en lote ({{ count($loteEquiposAsignar) }} equipo(s))</h3>
                    <p class="text-sm text-slate-400 mt-1">
                        Se asignarán todos los paquetes listos de los equipos seleccionados al mismo técnico en una sola acción.
                    </p>
                </div>

                <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
                    <div class="p-3.5 rounded-xl bg-[#FF9521]/15 border border-[#FF9521]/50 text-sm text-amber-200 flex items-start gap-2.5">
                        <span class="text-[#FF9521] font-bold text-base leading-none">⚠</span>
                        <div>
                            <p class="font-bold text-[#FF9521]">Esta puntuación aplicará para todos los equipos seleccionados</p>
                            <p class="text-xs text-slate-300 mt-0.5">
                                Sin importar marca, modelo ni cuántas piezas lleve cada equipo, todos recibirán exactamente la puntuación que indiques abajo al instalarse.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Equipos incluidos ({{ count($loteEquiposAsignar) }})</p>
                        <div class="space-y-1.5 max-h-44 overflow-y-auto pr-1">
                            @foreach($loteEquiposAsignar as $eqItem)
                                <div class="px-3 py-2 rounded-xl bg-slate-800/80 border border-slate-700 flex items-center justify-between gap-3 text-xs sm:text-sm">
                                    <div class="min-w-0">
                                        <p class="font-mono font-semibold text-white truncate">
                                            {{ $eqItem['serie'] }}
                                            @if($eqItem['modelo'])
                                                <span class="font-sans font-normal text-slate-400">— {{ $eqItem['modelo'] }}</span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-slate-400 truncate">{{ $eqItem['piezas_resumen'] }}</p>
                                    </div>
                                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-900/40 text-emerald-300 border border-emerald-700/50">
                                        {{ $eqItem['piezas_count'] }} pza(s)
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">
                            Técnico que instalará los equipos <span class="text-red-400">*</span>
                        </label>
                        <select wire:model="tecnicoReasignadoId"
                                class="w-full px-4 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 focus:ring-2 focus:ring-[#FF9521] text-sm">
                            <option value="">-- Selecciona un técnico --</option>
                            @foreach($tecnicos as $tec)
                                <option value="{{ $tec['id'] }}">{{ $tec['nombre'] }} {{ $tec['apellido_paterno'] }}</option>
                            @endforeach
                        </select>
                        @error('tecnicoReasignadoId') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-1">
                            Puntuación para cada equipo seleccionado <span class="text-red-400">*</span>
                        </label>
                        <input type="number" wire:model="puntosOverride" min="0.01" step="0.01" placeholder="Ej: 1.5"
                               class="w-full px-4 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 focus:ring-2 focus:ring-[#FF9521] text-sm" />
                        @error('puntosOverride') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Notas (opcional)</label>
                        <textarea wire:model="notasRespuesta" rows="2" placeholder="Indicaciones generales de instalación..."
                                  class="w-full px-4 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 focus:ring-2 focus:ring-[#FF9521] text-sm"></textarea>
                    </div>
                </div>

                <div class="p-6 border-t border-slate-700 flex justify-end gap-3">
                    <button wire:click="cerrarModales" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 text-sm">Cancelar</button>
                    <button wire:click="confirmarAsignarLote" class="px-6 py-2 rounded-lg bg-[#FF9521] hover:bg-amber-500 text-slate-950 font-bold text-sm shadow-lg">
                        Confirmar asignación en lote
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Identificar Pieza Libre con Catálogo --}}
    @if($modalHomologar)
        @php
            $homologarTieneStock = ! $homologarCrearNuevo
                && $homologarCatalogoId
                && ($homologarStockSeleccionado ?? 0) >= $homologarCantidadRequerida;
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             wire:click.self="cerrarModales">
            <div class="w-full max-w-lg rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl">
                <div class="p-6 border-b border-slate-700">
                    <h3 class="text-xl font-bold text-white">Identificar pieza solicitada</h3>
                    <p class="text-sm text-slate-400 mt-1">Elige la pieza oficial del catálogo o regístrala como nueva para revisar stock o generar su Orden de Compra.</p>
                </div>

                <div class="p-6 space-y-4">
                    @if($homologarTextoTecnico)
                        <div class="p-3.5 rounded-xl bg-slate-800/80 border border-slate-700 text-xs sm:text-sm text-slate-200">
                            <span class="block text-[11px] uppercase tracking-wider font-semibold text-slate-400 mb-1">El técnico escribió:</span>
                            <span class="font-medium text-white">{{ $homologarTextoTecnico }}</span>
                            @if($homologarCantidadRequerida > 1)
                                <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-bold bg-[#FF9521]/20 text-[#FF9521]">×{{ $homologarCantidadRequerida }}</span>
                            @endif
                        </div>
                    @endif

                    <label class="flex items-center gap-2 text-sm text-slate-200 cursor-pointer">
                        <input type="checkbox" wire:model.live="homologarCrearNuevo" class="rounded bg-slate-800 border-slate-600 text-[#FF9521] focus:ring-[#FF9521]">
                        <span>Es una pieza nueva (dar de alta en el catálogo)</span>
                    </label>

                    @if($homologarCrearNuevo)
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Nombre oficial en catálogo <span class="text-red-400">*</span></label>
                                <input type="text" wire:model="homologarNuevoNombre" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]" />
                                @error('homologarNuevoNombre') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Categoría <span class="text-red-400">*</span></label>
                                <select wire:model="homologarNuevaCategoria" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]">
                                    @foreach($categoriasCatalogo as $catOpt)
                                        <option value="{{ $catOpt }}">{{ $catOpt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Especificación (opcional)</label>
                                <input type="text" wire:model="homologarNuevaEspec" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]" />
                            </div>
                        </div>
                    @else
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-slate-300">Pieza existente del catálogo <span class="text-red-400">*</span></label>
                            <select wire:model.live="homologarCatalogoId" class="w-full px-4 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]">
                                <option value="">-- Selecciona del catálogo --</option>
                                @foreach($piezas as $p)
                                    <option value="{{ $p['id'] }}">[{{ $p['categoria'] }}] {{ $p['nombre'] }}</option>
                                @endforeach
                            </select>
                            @error('homologarCatalogoId') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror

                            @if($homologarStockSeleccionado !== null)
                                <div class="flex items-center justify-between px-3 py-2 rounded-xl border text-xs font-semibold {{ $homologarTieneStock
                                    ? 'bg-emerald-900/25 border-emerald-700/60 text-emerald-300'
                                    : 'bg-amber-900/25 border-amber-700/60 text-amber-300' }}">
                                    <span>Stock libre en almacén:</span>
                                    <span class="font-mono text-sm">
                                        {{ $homologarStockSeleccionado }} disp.
                                        {{ $homologarTieneStock ? '(alcanza)' : '(requiere compra)' }}
                                    </span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="p-6 border-t border-slate-700 flex flex-wrap justify-end gap-2">
                    <button type="button" wire:click="cerrarModales" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 text-sm">
                        Cancelar
                    </button>
                    <button type="button" wire:click="guardarHomologacion('solo_guardar')" class="px-4 py-2 rounded-lg bg-slate-700 hover:bg-slate-600 text-white font-semibold text-sm">
                        Solo guardar
                    </button>
                    @if($homologarTieneStock)
                        @if($homologarEquipoTieneVarias)
                            <button type="button" wire:click="guardarHomologacion('apartar')" class="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-sm">
                                Guardar y apartar
                            </button>
                        @else
                            <button type="button" wire:click="guardarHomologacion('asignar')" class="px-4 py-2 rounded-lg bg-[#FF9521] hover:bg-amber-500 text-slate-950 font-bold text-sm">
                                Guardar y asignar
                            </button>
                        @endif
                    @else
                        <button type="button" wire:click="guardarHomologacion('generar_oc')" class="px-4 py-2 rounded-lg bg-[#FF9521] hover:bg-amber-500 text-slate-950 font-bold text-sm">
                            Guardar y generar OC
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Generar Orden de Compra Directa --}}
    @if($modalGenerarOC)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             wire:click.self="cerrarModales">
            <div class="w-full max-w-3xl rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl">
                <div class="p-6 border-b border-slate-700">
                    <h3 class="text-xl font-bold text-white">Generar Orden de Compra desde Solicitudes</h3>
                    <p class="text-sm text-slate-400 mt-1">Se creará una OC formal y al recibirla en Centro de Recepción se apartarán estas solicitudes automáticamente.</p>
                </div>

                <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Proveedor <span class="text-red-400">*</span></label>
                            <select wire:model="ocProveedorId" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]">
                                <option value="">-- Selecciona proveedor --</option>
                                @foreach($proveedoresOc as $prov)
                                    <option value="{{ $prov->id }}">{{ $prov->nombre_empresa }}</option>
                                @endforeach
                            </select>
                            @error('ocProveedorId') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Almacén receptor <span class="text-red-400">*</span></label>
                            <select wire:model="ocAlmacenId" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]">
                                <option value="">-- Selecciona almacén --</option>
                                @foreach($almacenesOc as $alm)
                                    <option value="{{ $alm->id }}">{{ $alm->nombre }}</option>
                                @endforeach
                            </select>
                            @error('ocAlmacenId') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Fecha compra <span class="text-red-400">*</span></label>
                            <input type="date" wire:model="ocFechaCompra" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]" />
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Folio / Factura <span class="text-red-400">*</span></label>
                                <input type="text" wire:model="ocFolio" placeholder="Ej. F-1024" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]" />
                                @error('ocFolio') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">IVA</label>
                                <select wire:model="ocTipoIva" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]">
                                    <option value="INCLUIDO">IVA Incluido</option>
                                    <option value="MAS_IVA">+ 16% IVA</option>
                                    <option value="EXENTO">Exento</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Partidas agrupadas (puedes pedir extra para stock)</p>
                        @foreach($ocItems as $idx => $item)
                            <div class="p-3 rounded-xl bg-slate-800/80 border border-slate-700 grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                                <div class="md:col-span-6">
                                    <p class="text-sm font-semibold text-white">{{ $item['nombre'] }}</p>
                                    <div class="flex flex-wrap gap-2 mt-1 text-[11px]">
                                        <span class="text-slate-400">Solicitudes: #{{ implode(', #', $item['solicitud_ids']) }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-900/40 text-emerald-300">Stock libre: {{ $item['stock_actual'] }}</span>
                                        @if($item['en_oc'] > 0)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-900/40 text-amber-300 font-semibold">⚠ En OC activa: {{ $item['en_oc'] }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="md:col-span-3">
                                    <label class="block text-[11px] text-slate-400 mb-1">Cant. (mín {{ $item['cantidad_solicitada'] }})</label>
                                    <input type="number" min="{{ $item['cantidad_solicitada'] }}" wire:model="ocItems.{{ $idx }}.cantidad"
                                           class="w-full px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]" />
                                    @error("ocItems.{$idx}.cantidad") <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                                <div class="md:col-span-3">
                                    <label class="block text-[11px] text-slate-400 mb-1">Precio unit. MXN</label>
                                    <input type="number" min="0" step="0.01" wire:model="ocItems.{{ $idx }}.precio"
                                           class="w-full px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]" />
                                    @error("ocItems.{$idx}.precio") <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Notas de la OC</label>
                        <textarea wire:model="ocNotas" rows="2" placeholder="Observaciones..." class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]"></textarea>
                    </div>
                </div>

                <div class="p-6 border-t border-slate-700 flex justify-end gap-3">
                    <button wire:click="cerrarModales" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 text-sm">Cancelar</button>
                    <button wire:click="generarOrdenCompraDesdeSolicitudes" class="px-6 py-2 rounded-lg bg-[#FF9521] hover:bg-amber-500 text-slate-950 font-bold text-sm shadow-lg">
                        Crear Orden de Compra
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Unificado: Procesar Selección (Apartar stock + Generar OCs por proveedor + Excel automático) --}}
    @if($modalProcesarSeleccion)
        @php
            $proveedoresMapModal = $proveedoresOc->pluck('nombre_empresa', 'id')->toArray();
            $resumenPorProveedor = [];
            foreach ($procOcItems as $pItem) {
                $pid = ! empty($pItem['proveedor_id']) ? (int) $pItem['proveedor_id'] : 0;
                if ($pid > 0) {
                    if (! isset($resumenPorProveedor[$pid])) {
                        $resumenPorProveedor[$pid] = [
                            'nombre' => $proveedoresMapModal[$pid] ?? ('Proveedor #' . $pid),
                            'partidas' => 0,
                            'subtotal_base' => 0.0,
                        ];
                    }
                    $resumenPorProveedor[$pid]['partidas']++;
                    $resumenPorProveedor[$pid]['subtotal_base'] += ((float) ($pItem['cantidad'] ?? 0) * (float) ($pItem['precio'] ?? 0));
                }
            }
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             wire:click.self="cerrarModales">
            <div class="w-full max-w-4xl rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl">
                <div class="p-6 border-b border-slate-700 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-white">Procesar selección: Apartado de stock y Orden(es) de Compra</h3>
                        <p class="text-sm text-slate-400 mt-1">
                            El sistema separó automáticamente lo que alcanza en almacén y lo que requiere compra. Al confirmar se procesará todo de golpe y se descargará el Excel resumen.
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2 text-xs font-bold">
                        @if(count($procSinIdentificarItems) > 0)
                            <span class="px-2.5 py-1 rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-500/40">
                                {{ count($procSinIdentificarItems) }} sin identificar
                            </span>
                        @endif
                        <span class="px-2.5 py-1 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                            {{ count($procApartarItems) }} a apartar
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-[#FF9521]/20 text-[#FF9521] border border-[#FF9521]/30">
                            {{ count($procOcItems) }} partida(s) a comprar
                        </span>
                    </div>
                </div>

                <div class="p-6 space-y-6 max-h-[72vh] overflow-y-auto">
                    {{-- APARTADO 0: PIEZAS LIBRES SIN IDENTIFICAR (SOLO SI HAY EN LA SELECCIÓN) --}}
                    @if(!empty($procSinIdentificarItems))
                        <div class="rounded-xl bg-slate-950/80 border border-indigo-500/50 overflow-hidden">
                            <div class="px-4 py-3 bg-indigo-950/50 border-b border-indigo-500/40 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-bold text-indigo-300">
                                        0. Piezas sin identificar ({{ count($procSinIdentificarItems) }}) — Clasifícalas primero
                                    </h4>
                                    <p class="text-[11px] text-slate-300">
                                        Elige a qué pieza del catálogo corresponden o márcalas como nueva. Al presionar "Identificar y recalcular" se acomodarán solas en Apartar o Comprar.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="identificarYRecalcularProcesamiento"
                                    class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow-md transition-colors"
                                >
                                    Identificar y recalcular
                                </button>
                            </div>

                            <div class="p-4 space-y-3">
                                @foreach($procSinIdentificarItems as $sIdx => $sinItem)
                                    <div class="p-3 rounded-xl bg-slate-900 border border-slate-700/80 space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="text-xs">
                                                <span class="font-bold text-white">{{ $sinItem['texto_tecnico'] }}</span>
                                                @if(($sinItem['cantidad'] ?? 1) > 1)
                                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-[#FF9521]/20 text-[#FF9521] font-bold">×{{ $sinItem['cantidad'] }}</span>
                                                @endif
                                                <span class="ml-2 text-slate-400">
                                                    {{ $sinItem['marca'] }} {{ $sinItem['modelo'] }} · <span class="font-mono">{{ $sinItem['serie'] }}</span>
                                                </span>
                                            </div>
                                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-300 cursor-pointer shrink-0">
                                                <input type="checkbox" wire:model.live="procSinIdentificarItems.{{ $sIdx }}.crear_nuevo"
                                                       class="rounded bg-slate-800 border-slate-600 text-[#FF9521] focus:ring-[#FF9521]">
                                                <span>Dar de alta como nueva</span>
                                            </label>
                                        </div>

                                        @if(!empty($sinItem['crear_nuevo']))
                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                                <div class="sm:col-span-2">
                                                    <input type="text"
                                                           wire:model="procSinIdentificarItems.{{ $sIdx }}.nuevo_nombre"
                                                           placeholder="Nombre oficial en catálogo..."
                                                           class="w-full px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-[#FF9521]" />
                                                    @error("procSinIdentificarItems.{$sIdx}.nuevo_nombre") <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                                </div>
                                                <div>
                                                    <select wire:model="procSinIdentificarItems.{{ $sIdx }}.nueva_categoria"
                                                            class="w-full px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-[#FF9521]">
                                                        @foreach($categoriasCatalogo as $catOpt)
                                                            <option value="{{ $catOpt }}">{{ $catOpt }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        @else
                                            <div>
                                                <select wire:model="procSinIdentificarItems.{{ $sIdx }}.catalogo_pieza_id"
                                                        class="w-full px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-[#FF9521]">
                                                    <option value="">-- Selecciona pieza existente del catálogo --</option>
                                                    @foreach($piezas as $p)
                                                        <option value="{{ $p['id'] }}">[{{ $p['categoria'] }}] {{ $p['nombre'] }}</option>
                                                    @endforeach
                                                </select>
                                                @error("procSinIdentificarItems.{$sIdx}.catalogo_pieza_id") <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- APARTADO 1: CON STOCK EN ALMACÉN --}}
                    <div class="rounded-xl bg-slate-950/70 border border-cyan-800/50 overflow-hidden">
                        <div class="px-4 py-3 bg-cyan-950/40 border-b border-cyan-800/40 flex items-center justify-between">
                            <h4 class="text-sm font-bold text-cyan-300">
                                1. Con stock en almacén — Se apartarán automáticamente ({{ count($procApartarItems) }})
                            </h4>
                            <span class="text-[11px] text-cyan-400/80">Reserva inmediata FIFO / almacén</span>
                        </div>

                        @if(empty($procApartarItems))
                            <p class="px-4 py-3 text-xs text-slate-400">
                                Ninguna de las piezas seleccionadas tiene stock disponible en almacén; todas pasaron al apartado de compra.
                            </p>
                        @else
                            <div class="overflow-x-auto max-h-48">
                                <table class="w-full text-xs text-left text-slate-200">
                                    <thead class="bg-slate-900/90 text-slate-400 uppercase">
                                        <tr>
                                            <th class="px-4 py-2">Equipo / Modelo</th>
                                            <th class="px-4 py-2">Serie</th>
                                            <th class="px-4 py-2">Pieza</th>
                                            <th class="px-4 py-2 text-center">Cant.</th>
                                            <th class="px-4 py-2">Almacén origen</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-800">
                                        @foreach($procApartarItems as $ap)
                                            <tr>
                                                <td class="px-4 py-2 font-medium text-white">{{ $ap['marca'] }} {{ $ap['modelo'] }}</td>
                                                <td class="px-4 py-2 font-mono text-slate-300">{{ $ap['serie'] }}</td>
                                                <td class="px-4 py-2 text-cyan-200">{{ $ap['pieza'] }}</td>
                                                <td class="px-4 py-2 text-center font-mono font-bold">×{{ $ap['cantidad'] }}</td>
                                                <td class="px-4 py-2 text-slate-400">{{ $ap['almacen_nombre'] }} (#{{ $ap['inventario_id'] }})</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    {{-- APARTADO 2: SIN STOCK — ORDEN(ES) DE COMPRA --}}
                    <div class="rounded-xl bg-slate-950/70 border border-slate-700 overflow-hidden">
                        <div class="px-4 py-3 bg-amber-950/30 border-b border-slate-700 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold text-[#FF9521]">
                                    2. Sin stock suficiente — Datos para Orden(es) de Compra ({{ count($procOcItems) }} partida(s))
                                </h4>
                                <p class="text-[11px] text-slate-400">
                                    Si eliges distintos proveedores por pieza, el sistema creará automáticamente una OC independiente para cada proveedor.
                                </p>
                            </div>
                        </div>

                        @if(empty($procOcItems))
                            <p class="px-4 py-4 text-xs text-emerald-300">
                                Todas las solicitudes seleccionadas alcanzan con el stock actual en almacén. No es necesario generar Orden de Compra.
                            </p>
                        @else
                            <div class="p-4 space-y-4">
                                {{-- Datos generales de recepción, fecha, moneda e IVA --}}
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                                    <div class="lg:col-span-2">
                                        <label class="block text-xs font-medium text-slate-300 mb-1">Almacén receptor <span class="text-red-400">*</span></label>
                                        <select wire:model="procAlmacenId" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]">
                                            <option value="">-- Selecciona almacén --</option>
                                            @foreach($almacenesOc as $alm)
                                                <option value="{{ $alm->id }}">{{ $alm->nombre }}</option>
                                            @endforeach
                                        </select>
                                        @error('procAlmacenId') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-300 mb-1">Fecha compra <span class="text-red-400">*</span></label>
                                        <input type="date" wire:model="procFechaCompra" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]" />
                                        @error('procFechaCompra') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-300 mb-1">IVA</label>
                                        <select wire:model.live="procTipoIva" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]">
                                            <option value="INCLUIDO">IVA Incluido</option>
                                            <option value="MAS_IVA">+ 16% IVA</option>
                                            <option value="EXENTO">Exento</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-300 mb-1">Moneda</label>
                                        <select wire:model.live="procMoneda" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]">
                                            <option value="MXN">MXN</option>
                                            <option value="USD">USD</option>
                                        </select>
                                    </div>
                                </div>

                                @if($procMoneda === 'USD')
                                    <div class="max-w-xs">
                                        <label class="block text-xs font-medium text-slate-300 mb-1">Tipo de cambio (MXN por USD) <span class="text-red-400">*</span></label>
                                        <input type="number" step="0.01" min="0.01" wire:model="procTipoCambio" placeholder="Ej. 20.15" class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]" />
                                        @error('procTipoCambio') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                    </div>
                                @endif

                                {{-- Atajo para aplicar mismo proveedor a todas --}}
                                <div class="p-3 rounded-xl bg-slate-900 border border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <span class="text-xs text-slate-300 font-medium">
                                        Atajo opcional: aplicar un mismo proveedor a todas las partidas (puedes cambiar cualquiera individualmente abajo):
                                    </span>
                                    <select wire:model.live="procProveedorGlobalId" class="sm:w-72 px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-slate-100 text-xs focus:ring-2 focus:ring-[#FF9521]">
                                        <option value="">-- Elegir por partida --</option>
                                        @foreach($proveedoresOc as $prov)
                                            <option value="{{ $prov->id }}">{{ $prov->nombre_empresa }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Partidas agrupadas por pieza con proveedor individual obligatorio --}}
                                <div class="space-y-2.5">
                                    @foreach($procOcItems as $idx => $item)
                                        <div class="p-3.5 rounded-xl bg-slate-900 border border-slate-700/80 grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
                                            <div class="lg:col-span-4">
                                                <p class="text-sm font-semibold text-white">{{ $item['nombre'] }}</p>
                                                @if(!empty($item['modelos_resumen']))
                                                    <p class="text-[11px] text-slate-400 mt-0.5">Modelos: {{ $item['modelos_resumen'] }}</p>
                                                @endif
                                                <div class="flex flex-wrap gap-1.5 mt-1 text-[11px]">
                                                    <span class="text-slate-400">Sol.: #{{ implode(', #', $item['solicitud_ids']) }}</span>
                                                    @if(($item['en_oc'] ?? 0) > 0)
                                                        <span class="px-1.5 py-0.5 rounded bg-amber-900/40 text-amber-300 font-semibold">En OC activa: {{ $item['en_oc'] }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="lg:col-span-4">
                                                <label class="block text-[11px] text-slate-400 mb-1">Proveedor <span class="text-red-400">*</span></label>
                                                <select wire:model.live="procOcItems.{{ $idx }}.proveedor_id"
                                                        class="w-full px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-[#FF9521]">
                                                    <option value="">-- Selecciona proveedor --</option>
                                                    @foreach($proveedoresOc as $prov)
                                                        <option value="{{ $prov->id }}">{{ $prov->nombre_empresa }}</option>
                                                    @endforeach
                                                </select>
                                                @error("procOcItems.{$idx}.proveedor_id") <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                            </div>

                                            <div class="lg:col-span-2">
                                                <label class="block text-[11px] text-slate-400 mb-1">Cant. (mín {{ $item['cantidad_solicitada'] }})</label>
                                                <input type="number" min="{{ $item['cantidad_solicitada'] }}" wire:model.live="procOcItems.{{ $idx }}.cantidad"
                                                       class="w-full px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]" />
                                                @error("procOcItems.{$idx}.cantidad") <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                            </div>

                                            <div class="lg:col-span-2">
                                                <label class="block text-[11px] text-slate-400 mb-1">Costo unit. ({{ $procMoneda }}) <span class="text-red-400">*</span></label>
                                                <input type="number" min="0" step="0.01" wire:model.live="procOcItems.{{ $idx }}.precio"
                                                       class="w-full px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]" />
                                                @error("procOcItems.{$idx}.precio") <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Folios y resumen automático de OCs a crear por cada proveedor seleccionado --}}
                                @if(!empty($resumenPorProveedor))
                                    <div class="p-3.5 rounded-xl bg-slate-900/90 border border-[#FF9521]/30 space-y-2.5">
                                        <p class="text-xs font-bold uppercase tracking-wider text-[#FF9521]">
                                            Se generará(n) {{ count($resumenPorProveedor) }} Orden(es) de Compra:
                                        </p>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            @foreach($resumenPorProveedor as $pid => $infoProv)
                                                @php
                                                    $base = $infoProv['subtotal_base'];
                                                    $totalOcPreview = $procTipoIva === 'MAS_IVA' ? round($base * 1.16, 2) : round($base, 2);
                                                @endphp
                                                <div class="p-3 rounded-lg bg-slate-950 border border-slate-800 flex flex-col gap-2">
                                                    <div class="flex items-center justify-between text-xs">
                                                        <span class="font-bold text-white truncate">{{ $infoProv['nombre'] }} ({{ $infoProv['partidas'] }} part.)</span>
                                                        <span class="font-mono font-bold text-[#FF9521]">${{ number_format($totalOcPreview, 2) }} {{ $procMoneda }}</span>
                                                    </div>
                                                    <div>
                                                        <label class="block text-[11px] font-medium text-slate-300 mb-1">Folio / Factura <span class="text-red-400">*</span></label>
                                                        <input type="text"
                                                               wire:model="procFoliosPorProveedor.{{ $pid }}"
                                                               placeholder="Obligatorio — Ej. F-1024"
                                                               class="w-full px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-slate-200 text-xs focus:ring-2 focus:ring-[#FF9521]" />
                                                        @error("procFoliosPorProveedor.{$pid}") <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <div>
                                    <label class="block text-xs font-medium text-slate-300 mb-1">Notas para la(s) OC (opcional)</label>
                                    <textarea wire:model="procNotas" rows="2" placeholder="Observaciones..." class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]"></textarea>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="p-6 border-t border-slate-700 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs {{ !empty($procSinIdentificarItems) ? 'text-indigo-300 font-semibold' : 'text-slate-400' }}">
                        @if(!empty($procSinIdentificarItems))
                            Primero completa el Apartado 0 ("Identificar y recalcular") para habilitar la confirmación.
                        @else
                            Al confirmar se descargará automáticamente el Excel con los 2 bloques en una misma hoja.
                        @endif
                    </span>
                    <div class="flex items-center gap-3">
                        <button type="button" wire:click="cerrarModales" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 text-sm">
                            Cancelar
                        </button>
                        <button
                            type="button"
                            wire:click="confirmarProcesarSeleccion"
                            @disabled(!empty($procSinIdentificarItems))
                            class="px-6 py-2.5 rounded-lg bg-[#FF9521] hover:bg-amber-500 disabled:opacity-40 disabled:cursor-not-allowed text-slate-950 font-bold text-sm shadow-lg"
                        >
                            Confirmar y descargar Excel
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Reportar Error / Reasignar --}}
    @if($modalErrorReasignar)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
             wire:click.self="cerrarModales">
            <div class="w-full max-w-md rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl">
                <div class="p-6 border-b border-slate-700">
                    <h3 class="text-xl font-bold text-white">Reportar Error / Reasignar</h3>
                    <p class="text-sm text-slate-400 mt-1">Libera cualquier apartado erróneo o vínculo de OC para volver a elegir o pedir la pieza correcta.</p>
                </div>

                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Motivo del error <span class="text-red-400">*</span></label>
                        <textarea wire:model="motivoErrorReasignar" rows="3" placeholder="Ej: Se apartó o compró el modelo incorrecto..."
                                  class="w-full px-4 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-slate-100 text-sm focus:ring-2 focus:ring-[#FF9521]"></textarea>
                        @error('motivoErrorReasignar') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="p-6 border-t border-slate-700 flex justify-end gap-3">
                    <button wire:click="cerrarModales" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 text-sm">Cancelar</button>
                    <button wire:click="confirmarErrorReasignar" class="px-6 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 text-white font-semibold text-sm shadow-lg">
                        Liberar y reasignar
                    </button>
                </div>
            </div>
        </div>
    @endif

        </div>
    </x-tb-background>
</div>
