<div>
<x-tb-background>
    <div class="relative z-10 w-full px-4 sm:px-6 lg:px-8 pt-6 pb-10 space-y-6">

        <x-toast />

        {{-- ══════════════════════════════════════════════════════════ --}}
        {{-- TOPBAR DINÁMICO                                           --}}
        {{-- ══════════════════════════════════════════════════════════ --}}
        @if($vista === 'lista')
            <x-topbar
                title="Mi Trabajo"
                chip="Preparación · Mis Asignaciones"
                description="Tus equipos asignados y estadísticas del mes."
            />
        @elseif($vista === 'equipos')
            <x-topbar
                title="{{ $this->asignacionActual?->loteModelo?->marca }} {{ $this->asignacionActual?->loteModelo?->modelo }}"
                chip="Lote {{ $this->asignacionActual?->loteModelo?->lote?->nombre_lote }}"
                description="{{ $this->asignacionActual?->equipos?->whereNotIn('camino',[\App\Models\AsignacionEquipo::PENDIENTE,\App\Models\AsignacionEquipo::PRE_ASIGNADO])?->count() ?? 0 }} / {{ $this->asignacionActual?->cantidad }} equipos iniciados"
            >
                <x-slot name="right">
                    <button wire:click="volverALista"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl
                               bg-white/80 dark:bg-slate-900/60 border border-slate-300/70 dark:border-slate-700
                               text-xs font-medium text-slate-700 dark:text-slate-200
                               hover:bg-slate-100 dark:hover:bg-slate-800/80 transition">
                        ← Mis asignaciones
                    </button>
                </x-slot>
            </x-topbar>
        @elseif($vista === 'caracteristicas')
            <x-topbar
                title="Características del equipo"
                chip="{{ $this->equipoActual?->equipo?->numero_serie ?: 'S/N Pendiente' }}"
                description="Llena los datos del equipo. Puedes guardar el avance en cualquier momento."
            >
                <x-slot name="right">
                    <button wire:click="volverAEquipos"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl
                               bg-white/80 dark:bg-slate-900/60 border border-slate-300/70 dark:border-slate-700
                               text-xs font-medium text-slate-700 dark:text-slate-200
                               hover:bg-slate-100 dark:hover:bg-slate-800/80 transition">
                        ← Volver
                    </button>
                </x-slot>
            </x-topbar>
        @elseif($vista === 'terminar')
            <x-topbar
                title="Terminar equipo"
                chip="{{ $this->equipoActual?->equipo?->numero_serie ?: 'S/N Pendiente' }}"
                description="Indica el resultado final del equipo."
            >
                <x-slot name="right">
                    <button wire:click="volverACaracteristicas"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl
                               bg-white/80 dark:bg-slate-900/60 border border-slate-300/70 dark:border-slate-700
                               text-xs font-medium text-slate-700 dark:text-slate-200
                               hover:bg-slate-100 dark:hover:bg-slate-800/80 transition">
                        ← Características
                    </button>
                </x-slot>
            </x-topbar>
        @elseif($vista === 'confirmar_pieza')
            <x-topbar
                title="Instalar pieza"
                chip="{{ $this->solicitudPiezaActual?->titulo_solicitud }}"
                description="Confirma si la pieza funcionó o no."
            >
                <x-slot name="right">
                    <button wire:click="volverDesdePieza"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl
                               bg-white/80 dark:bg-slate-900/60 border border-slate-300/70 dark:border-slate-700
                               text-xs font-medium text-slate-700 dark:text-slate-200
                               hover:bg-slate-100 dark:hover:bg-slate-800/80 transition">
                        ← Mi trabajo
                    </button>
                </x-slot>
            </x-topbar>
        @endif


        {{-- ══════════════════════════════════════════════════════════ --}}
        {{-- VISTA 1: LISTA DE ASIGNACIONES                            --}}
        {{-- ══════════════════════════════════════════════════════════ --}}
        @if($vista === 'lista')

            @php
                $stats       = $this->estadisticasMes;
                $totalAsig   = $this->asignaciones->count();
                $totalEq     = $this->asignaciones->sum('cantidad');
                $completados = $this->asignaciones->sum(fn($a) => $a->equipos->whereNotIn('camino',['PENDIENTE','PRE_ASIGNADO','EN_PROCESO'])->count());
                $enProceso   = $this->asignaciones->sum(fn($a) => $a->equipos->where('camino','EN_PROCESO')->count());
            @endphp

            {{-- MÉTRICAS DEL MES --}}
            <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60
                        border border-slate-200/80 dark:border-white/10
                        backdrop-blur-xl dark:backdrop-blur-2xl
                        shadow-md shadow-slate-900/10 dark:shadow-slate-900/30
                        px-5 py-4">
                <div class="flex items-center gap-2 mb-4">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        Mis estadísticas — {{ now()->translatedFormat('F Y') }}
                    </span>
                    <div class="h-px flex-1 bg-gradient-to-r from-slate-300/70 dark:from-slate-700/70 to-transparent"></div>
                </div>
                <div class="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-7 gap-3">
                    <div class="text-center">
                        <p class="text-2xl font-bold text-slate-900 dark:text-slate-50">{{ $stats['total'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Terminados</p>
                    </div>
                    <div class="text-center">
                        <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $stats['calidad'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Calidad</p>
                    </div>
                    <div class="text-center">
                        <p class="text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $stats['piezas'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pieza pendiente</p>
                    </div>
                    <div class="text-center">
                        <p class="text-2xl font-bold text-sky-600 dark:text-sky-400">{{ $stats['termino_pieza'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Piezas correctas</p>
                    </div>
                    <div class="text-center">
                        <p class="text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $stats['garantia'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Garantia</p>
                    </div>
                    <div class="text-center">
                        <p class="text-2xl font-bold text-slate-600 dark:text-slate-400">{{ $stats['despiece'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Despiece</p>
                    </div>
                    <div class="text-center">
                        <p class="text-2xl font-bold text-[#FF9521]">{{ $stats['puntos'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Puntos aprobados</p>
                        @if(($stats['puntos_en_revision'] ?? 0) > 0)
                            <span class="inline-block mt-0.5 text-[10px] font-medium text-blue-500 dark:text-blue-400">
                                +{{ $stats['puntos_en_revision'] }} en revisión
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- TARJETAS ASIGNACIONES --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60 border border-slate-200/80 dark:border-white/10
                            backdrop-blur-xl px-4 py-3 shadow-md hover:-translate-y-1 transition-all duration-300
                            hover:shadow-lg hover:shadow-sky-500/20 dark:hover:shadow-sky-500/25">
                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wide">Asignaciones</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-50">{{ $totalAsig }}</p>
                </div>
                <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60 border border-slate-200/80 dark:border-white/10
                            backdrop-blur-xl px-4 py-3 shadow-md hover:-translate-y-1 transition-all duration-300
                            hover:shadow-lg hover:shadow-indigo-500/20">
                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wide">Total equipos</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-50">{{ $totalEq }}</p>
                </div>
                <div class="rounded-2xl bg-blue-50/90 dark:bg-blue-950/40 border border-blue-200/80 dark:border-blue-500/70
                            backdrop-blur-xl px-4 py-3 shadow-md hover:-translate-y-1 transition-all duration-300
                            hover:shadow-lg hover:shadow-blue-500/40">
                    <p class="text-xs font-semibold text-blue-700 dark:text-blue-200 uppercase tracking-wide">En proceso</p>
                    <p class="mt-2 text-2xl font-bold text-blue-800 dark:text-blue-100">{{ $enProceso }}</p>
                </div>
                <div class="rounded-2xl bg-emerald-50/90 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-500/70
                            backdrop-blur-xl px-4 py-3 shadow-md hover:-translate-y-1 transition-all duration-300
                            hover:shadow-lg hover:shadow-emerald-500/40">
                    <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-200 uppercase tracking-wide">Completados</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-800 dark:text-emerald-100">{{ $completados }}</p>
                </div>
            </div>

            {{-- SIN ASIGNACIONES --}}
            @if($this->asignaciones->isEmpty())
                <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60 border border-slate-200/80 dark:border-white/10
                            backdrop-blur-xl px-6 py-16 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-slate-100 dark:bg-slate-800/60
                                flex items-center justify-center mx-auto mb-4 border border-slate-200/80 dark:border-white/10">
                        <svg class="w-7 h-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Sin asignaciones activas</p>
                    <p class="text-xs text-slate-400 mt-1">Tu líder o gerente aún no te ha asignado equipos.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach($this->asignaciones as $asignacion)
                        @php
                            $pendientesTodosA   = $asignacion->equipos->whereIn('camino', ['PENDIENTE', 'PRE_ASIGNADO']);
                            $pendientesSinSerA  = $pendientesTodosA->filter(fn ($ae) => empty(trim((string) $ae->equipo?->numero_serie)))->count();
                            $pendienteA         = $pendientesTodosA->count() - $pendientesSinSerA;
                            $enProcesoA         = $asignacion->equipos->where('camino','EN_PROCESO')->count();
                            $completadosA       = $asignacion->equipos->whereNotIn('camino',['PENDIENTE','PRE_ASIGNADO','EN_PROCESO'])->count();
                            $piezasA            = $asignacion->equipos->where('camino','PIEZA_PENDIENTE')->count();
                            $garantiaA          = $asignacion->equipos->whereIn('camino',['GARANTIA_INTERNA','GARANTIA_EXTERNA'])->count();
                            $sinIniciar         = max($asignacion->cantidad - $asignacion->equipos->count(), 0) + $pendientesSinSerA;
                            $pct                = $asignacion->cantidad > 0 ? round(($completadosA / $asignacion->cantidad) * 100) : 0;
                        @endphp

                        <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60
                                    border border-slate-200/80 dark:border-white/10
                                    backdrop-blur-xl dark:backdrop-blur-2xl
                                    shadow-md shadow-slate-900/10 dark:shadow-slate-900/30
                                    px-5 py-5 space-y-4
                                    transition-all duration-300 hover:-translate-y-1
                                    hover:shadow-lg hover:shadow-indigo-500/20 dark:hover:shadow-indigo-500/25
                                    hover:border-indigo-400/50 dark:hover:border-indigo-400/30">

                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-50">
                                        {{ $asignacion->loteModelo->marca ?? '' }} {{ $asignacion->loteModelo->modelo ?? '—' }}
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        Lote: <span class="font-medium text-slate-700 dark:text-slate-200">
                                            {{ $asignacion->loteModelo->lote->nombre_lote ?? '—' }}
                                        </span>
                                        · {{ $asignacion->fecha_asignacion->format('d/m/Y') }}
                                    </p>
                                </div>
                                <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full
                                             text-[0.65rem] font-semibold
                                             {{ $asignacion->estatus === 'PENDIENTE'
                                                 ? 'bg-amber-500/10 text-amber-600 dark:text-amber-300 border border-amber-400/40'
                                                 : 'bg-blue-500/10 text-blue-600 dark:text-blue-300 border border-blue-400/40' }}">
                                    {{ $asignacion->label_estatus }}
                                </span>
                            </div>

                            {{-- Desglose --}}
                            <div class="grid grid-cols-4 gap-2">
                                <div class="rounded-xl bg-slate-100/80 dark:bg-slate-800/50
                                            border border-slate-200/60 dark:border-slate-700/50 px-3 py-2 text-center">
                                    <p class="text-[0.6rem] font-semibold text-slate-500 uppercase tracking-wide">Por escanear</p>
                                    <p class="text-lg font-bold text-slate-700 dark:text-slate-200 mt-0.5">{{ $sinIniciar }}</p>
                                </div>
                                <div class="rounded-xl px-3 py-2 text-center
                                            {{ $pendienteA > 0
                                                ? 'bg-amber-50/80 dark:bg-amber-900/20 border border-amber-300/50 dark:border-amber-600/40'
                                                : 'bg-slate-100/80 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/50' }}">
                                    <p class="text-[0.6rem] font-semibold uppercase tracking-wide
                                              {{ $pendienteA > 0 ? 'text-amber-600 dark:text-amber-300' : 'text-slate-500' }}">
                                        Por iniciar
                                    </p>
                                    <p class="text-lg font-bold mt-0.5 {{ $pendienteA > 0 ? 'text-amber-700 dark:text-amber-200' : 'text-slate-700 dark:text-slate-200' }}">
                                        {{ $pendienteA }}
                                    </p>
                                </div>
                                <div class="rounded-xl px-3 py-2 text-center
                                            {{ $enProcesoA > 0
                                                ? 'bg-blue-50/80 dark:bg-blue-900/20 border border-blue-300/50 dark:border-blue-600/40'
                                                : 'bg-slate-100/80 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/50' }}">
                                    <p class="text-[0.6rem] font-semibold uppercase tracking-wide
                                              {{ $enProcesoA > 0 ? 'text-blue-600 dark:text-blue-300' : 'text-slate-500' }}">
                                        En proceso
                                    </p>
                                    <div class="flex items-center justify-center gap-1 mt-0.5">
                                        @if($enProcesoA > 0)
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span>
                                        @endif
                                        <p class="text-lg font-bold {{ $enProcesoA > 0 ? 'text-blue-700 dark:text-blue-200' : 'text-slate-700 dark:text-slate-200' }}">
                                            {{ $enProcesoA }}
                                        </p>
                                    </div>
                                </div>
                                <div class="rounded-xl px-3 py-2 text-center
                                            {{ $completadosA > 0
                                                ? 'bg-emerald-50/80 dark:bg-emerald-900/20 border border-emerald-300/50 dark:border-emerald-600/40'
                                                : 'bg-slate-100/80 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/50' }}">
                                    <p class="text-[0.6rem] font-semibold uppercase tracking-wide
                                              {{ $completadosA > 0 ? 'text-emerald-600 dark:text-emerald-300' : 'text-slate-500' }}">
                                        Terminados
                                    </p>
                                    <p class="text-lg font-bold mt-0.5
                                              {{ $completadosA > 0 ? 'text-emerald-700 dark:text-emerald-200' : 'text-slate-700 dark:text-slate-200' }}">
                                        {{ $completadosA }}
                                    </p>
                                </div>
                            </div>

                            @if($piezasA > 0 || $garantiaA > 0)
                                <div class="flex items-center gap-2 flex-wrap">
                                    @if($piezasA > 0)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[0.65rem] font-semibold
                                                     bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300
                                                     border border-amber-300/50">
                                            🔧 {{ $piezasA }} pieza(s)
                                        </span>
                                    @endif
                                    @if($garantiaA > 0)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[0.65rem] font-semibold
                                                     bg-rose-100 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300
                                                     border border-rose-300/50">
                                            ⚠️ {{ $garantiaA }} garantía(s)
                                        </span>
                                    @endif
                                </div>
                            @endif

                            <div class="space-y-1.5">
                                <div class="flex justify-between text-xs text-slate-500 dark:text-slate-400">
                                    <span>{{ $completadosA }} de {{ $asignacion->cantidad }} terminados</span>
                                    <span class="font-bold text-slate-700 dark:text-slate-200">{{ $pct }}%</span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-800">
                                    <div class="h-full rounded-full bg-gradient-to-r from-[#1E3A8A] to-[#3B82F6] transition-all duration-500"
                                         style="width: {{ $pct }}%"></div>
                                </div>
                            </div>

                            {{-- Nota del gerente/líder --}}
                            @if($asignacion->notas)
                                <div class="flex items-start gap-2 rounded-xl bg-amber-50/80 dark:bg-amber-900/20
                                            border border-amber-200/70 dark:border-amber-600/30 px-3 py-2">
                                    <svg class="w-3.5 h-3.5 mt-0.5 shrink-0 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <p class="text-xs text-amber-700 dark:text-amber-300 leading-relaxed">
                                        {{ $asignacion->notas }}
                                    </p>
                                </div>
                            @endif

                            <button wire:click="verEquipos({{ $asignacion->id }})"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5
                                       text-xs font-semibold
                                       bg-gradient-to-r from-[#1E3A8A] via-[#3B82F6] to-[#2563EB]
                                       text-white shadow-md shadow-blue-800/40
                                       hover:shadow-blue-500/60 hover:-translate-y-0.5 transition-all duration-200">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                Ver equipos
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- ── PIEZAS PENDIENTES DE INSTALAR ──────────────────────── --}}
            @if($this->solicitudesPiezaAgrupadas->isNotEmpty())
                <div class="rounded-2xl border border-amber-400/60 dark:border-amber-500/40
                            bg-amber-50/80 dark:bg-amber-950/30 backdrop-blur-xl
                            shadow-md shadow-amber-900/10 px-5 py-5 space-y-3">

                    <div class="flex items-center gap-2">
                        <span class="text-amber-600 dark:text-amber-400 text-base">🔧</span>
                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300 uppercase tracking-wide">
                            Piezas pendientes de instalar
                        </p>
                        <span class="ml-auto px-2 py-0.5 rounded-full text-xs font-bold
                                     bg-amber-500 text-white shadow-sm shadow-amber-500/40">
                            {{ $this->solicitudesPieza->count() }}
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @foreach($this->solicitudesPiezaAgrupadas as $grupo)
                            @php
                                $primera = $grupo->first();
                                $eq      = $primera->equipo;
                                $enCurso = $grupo->contains(fn ($item) => $item->fueIniciada());
                                $primeraIniciada = $grupo->first(fn ($item) => $item->fueIniciada());
                            @endphp
                            <div class="flex items-center justify-between gap-3 flex-wrap
                                        rounded-xl bg-white/70 dark:bg-slate-900/50
                                        border {{ $enCurso ? 'border-sky-300/60 dark:border-sky-600/40' : 'border-amber-200/60 dark:border-amber-700/30' }}
                                        px-4 py-3">
                                <div class="flex-1 min-w-0 space-y-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if($eq)
                                            <p class="text-sm font-bold text-slate-900 dark:text-slate-50">
                                                {{ $eq->numero_serie }} — {{ $eq->marca }} {{ $eq->modelo }}
                                            </p>
                                        @endif
                                        @if($grupo->count() > 1)
                                            <span class="px-2 py-0.5 rounded-full text-[0.65rem] font-bold bg-[#FF9521]/20 text-[#FF9521] border border-[#FF9521]/30">
                                                Paquete · {{ $grupo->count() }} piezas
                                            </span>
                                        @endif
                                        @if($enCurso)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full
                                                         text-[0.6rem] font-bold
                                                         bg-sky-100 dark:bg-sky-900/30 text-sky-700 dark:text-sky-300
                                                         border border-sky-300/50">
                                                <span class="w-1.5 h-1.5 rounded-full bg-sky-400 animate-pulse"></span>
                                                En curso
                                            </span>
                                        @endif
                                    </div>

                                    <ul class="space-y-0.5 text-xs text-slate-600 dark:text-slate-300">
                                        @foreach($grupo as $sp)
                                            <li class="flex items-center gap-2 flex-wrap">
                                                <span class="font-semibold">
                                                    • {{ $sp->titulo_solicitud }}
                                                    @if(($sp->cantidad ?? 1) > 1) (×{{ $sp->cantidad }}) @endif
                                                </span>
                                                @if($sp->inventarioPieza)
                                                    <span class="text-slate-400">
                                                        (Almacén #{{ $sp->inventarioPieza->id }}@if($sp->inventarioPieza->numero_serie) · S/N {{ $sp->inventarioPieza->numero_serie }}@endif)
                                                    </span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>

                                    @if($enCurso && $primeraIniciada)
                                        <p class="text-xs text-sky-600 dark:text-sky-400 font-medium">
                                            Iniciada {{ $primeraIniciada->iniciada_instalacion_en?->diffForHumans() }}
                                        </p>
                                    @endif
                                </div>
                                <button wire:click="{{ $eq ? 'verConfirmarPaqueteEquipo('.$eq->id.')' : 'verConfirmarPieza('.$primera->id.')' }}"
                                        class="shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg
                                               text-white text-xs font-semibold shadow-md transition-all
                                               {{ $enCurso
                                                   ? 'bg-sky-500 hover:bg-sky-600 shadow-sky-500/40'
                                                   : 'bg-amber-500 hover:bg-amber-600 shadow-amber-500/40' }}">
                                    {{ $enCurso ? 'Confirmar resultado' : 'Iniciar instalación' }}
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        {{-- ══════════════════════════════════════════════════════════ --}}
        {{-- VISTA 2: EQUIPOS DE LA ASIGNACIÓN                         --}}
        {{-- ══════════════════════════════════════════════════════════ --}}
        @elseif($vista === 'equipos')
            @php $a = $this->asignacionActual; @endphp

            <div class="space-y-4">

                @php
                    $pendientesTodos = $a?->equipos->whereIn('camino', [\App\Models\AsignacionEquipo::PENDIENTE, \App\Models\AsignacionEquipo::PRE_ASIGNADO]) ?? collect();
                    $pendientes = $pendientesTodos->filter(fn ($ae) => ! empty(trim((string) $ae->equipo?->numero_serie)));
                    $aeSinSerieCount = $pendientesTodos->count() - $pendientes->count();
                    $slotsLibresCount = max(($a?->cantidad ?? 0) - ($a?->equipos?->count() ?? 0), 0);
                    $puedeEscanear = ($slotsLibresCount + $aeSinSerieCount) > 0;
                @endphp

                {{-- Iniciar equipos --}}
                @if($puedeEscanear)
                    <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60
                                border border-slate-200/80 dark:border-white/10
                                backdrop-blur-xl dark:backdrop-blur-2xl
                                shadow-md shadow-slate-900/10 dark:shadow-slate-900/30
                                px-5 py-5 space-y-4">

                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Iniciar equipos
                            </span>
                            <div class="h-px flex-1 bg-gradient-to-r from-slate-300/70 dark:from-slate-700/70 to-transparent"></div>
                            <button wire:click="agregarSerie"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium
                                       bg-white/80 dark:bg-slate-900/60 border border-slate-300/70 dark:border-slate-700
                                       text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                + Agregar serie
                            </button>
                        </div>

                        @if($errorSerie)
                            <div class="rounded-xl border border-rose-500/40 bg-rose-50/80 dark:bg-rose-950/30
                                        px-4 py-3 text-sm text-rose-700 dark:text-rose-300">
                                {{ $errorSerie }}
                            </div>
                        @endif

                        <div class="space-y-2">
                            @foreach($series as $index => $serie)
                                <div class="flex gap-2 items-center" wire:key="serie-{{ $index }}">
                                    <span class="text-xs text-slate-400 w-5 text-right shrink-0">{{ $index + 1 }}</span>
                                    <input
                                        type="text"
                                        wire:model="series.{{ $index }}"
                                        placeholder="Número de serie..."
                                        class="flex-1 rounded-xl px-4 py-2.5 text-sm
                                               bg-white/70 dark:bg-slate-900/40
                                               border border-slate-300/80 dark:border-slate-700
                                               text-slate-900 dark:text-slate-100
                                               placeholder:text-slate-400
                                               focus:ring-2 focus:ring-[#FF9521] focus:border-[#FF9521] outline-none transition"
                                    >
                                    @if(count($series) > 1)
                                        <button wire:click="quitarSerie({{ $index }})"
                                            class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-900/20
                                                   border border-rose-300/50 text-rose-500
                                                   flex items-center justify-center
                                                   hover:bg-rose-100 transition shrink-0">
                                            ✕
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="flex justify-between items-center">
                            <p class="text-[0.65rem] text-slate-400 dark:text-slate-500">
                                Puedes agregar múltiples series a la vez. Máximo {{ $slotsLibresCount + $aeSinSerieCount }} más.
                            </p>
                            <button wire:click="iniciarEquipos"
                                wire:loading.attr="disabled"
                                wire:target="iniciarEquipos"
                                class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold
                                       bg-gradient-to-r from-[#1E3A8A] via-[#3B82F6] to-[#2563EB]
                                       text-white shadow-md shadow-blue-800/40
                                       hover:shadow-blue-500/60 hover:-translate-y-0.5
                                       disabled:opacity-60 transition-all duration-200">
                                <span wire:loading.remove wire:target="iniciarEquipos">Iniciar equipos</span>
                                <span wire:loading wire:target="iniciarEquipos">Iniciando...</span>
                            </button>
                        </div>
                    </div>
                @else
                    @if($pendientes->isNotEmpty())
                        <div class="rounded-xl border border-amber-400/40 bg-amber-50/80 dark:bg-amber-950/20
                                    px-4 py-3 text-xs font-medium text-amber-700 dark:text-amber-300
                                    flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            Todas las series están registradas. Inicia los equipos de abajo para comenzar a trabajar.
                        </div>
                    @else
                        <div class="rounded-xl border border-emerald-400/40 bg-emerald-50/80 dark:bg-emerald-950/20
                                    px-4 py-3 text-xs font-medium text-emerald-700 dark:text-emerald-300
                                    flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            Todos los equipos de esta asignación han sido iniciados.
                        </div>
                    @endif
                @endif

                {{-- Equipos por iniciar (pre-asignados con serie) --}}
                @if($pendientes->isNotEmpty())
                    <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60
                                border border-amber-300/60 dark:border-amber-500/30
                                backdrop-blur-xl dark:backdrop-blur-2xl
                                shadow-md shadow-slate-900/10 dark:shadow-slate-900/30
                                px-5 py-5 space-y-3">

                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-amber-600 dark:text-amber-400">
                                Por iniciar · {{ $pendientes->count() }}
                            </span>
                            <div class="h-px flex-1 bg-gradient-to-r from-amber-300/50 to-transparent"></div>
                        </div>

                        <p class="text-[0.65rem] text-slate-500 dark:text-slate-400">
                            Estos equipos fueron pre-asignados a tu mesa con su número de serie. Presiona Iniciar para comenzar a trabajarlos.
                        </p>

                        <div class="space-y-2">
                            @foreach($pendientes as $ae)
                                <div class="flex items-center justify-between gap-3 rounded-xl px-4 py-2.5
                                            bg-amber-50/80 dark:bg-amber-950/20
                                            border border-amber-200/50 dark:border-amber-700/30">
                                    <div class="min-w-0">
                                        <p class="text-sm font-mono font-medium text-slate-800 dark:text-slate-100 truncate">
                                            {{ $ae->equipo->numero_serie }}
                                        </p>
                                        <p class="text-[0.65rem] text-slate-400">
                                            {{ $ae->equipo?->marca }} {{ $ae->equipo?->modelo }}
                                        </p>
                                    </div>
                                    <div class="shrink-0">
                                        <button wire:click="iniciarEquipoPendiente({{ $ae->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="iniciarEquipoPendiente({{ $ae->id }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl
                                                   text-xs font-semibold
                                                   bg-gradient-to-r from-amber-500 to-amber-600 text-white shadow
                                                   hover:shadow-amber-500/40 hover:-translate-y-0.5
                                                   disabled:opacity-60 transition-all duration-200">
                                            <span wire:loading.remove wire:target="iniciarEquipoPendiente({{ $ae->id }})">Iniciar</span>
                                            <span wire:loading wire:target="iniciarEquipoPendiente({{ $ae->id }})">...</span>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Lista de equipos iniciados --}}
                @if($a?->equipos->whereNotIn('camino',[\App\Models\AsignacionEquipo::PENDIENTE,\App\Models\AsignacionEquipo::PRE_ASIGNADO])->count() > 0)

                    {{-- Buscador por serie --}}
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">🔍</span>
                        <input
                            wire:model.live.debounce.200ms="busquedaSerie"
                            type="text"
                            placeholder="Buscar equipo por número de serie..."
                            class="w-full pl-9 pr-4 py-2.5 text-sm rounded-xl
                                   bg-white/70 dark:bg-slate-900/40
                                   border border-slate-300/80 dark:border-slate-700
                                   text-slate-900 dark:text-slate-100
                                   placeholder:text-slate-400
                                   focus:ring-2 focus:ring-[#FF9521] focus:border-[#FF9521] outline-none">
                    </div>

                    @php $iniciados = $a->equipos->whereNotIn('camino',[\App\Models\AsignacionEquipo::PENDIENTE,\App\Models\AsignacionEquipo::PRE_ASIGNADO]); @endphp
                    @if($iniciados->isNotEmpty())
                    <div class="rounded-2xl bg-white/80 dark:bg-slate-950/80
                                border border-slate-200/80 dark:border-white/10
                                backdrop-blur-xl dark:backdrop-blur-2xl
                                shadow-md shadow-slate-900/10 dark:shadow-slate-900/30 overflow-hidden">

                        <div class="px-5 py-3 border-b border-slate-200/60 dark:border-slate-800/80 flex items-center justify-between gap-4 flex-wrap">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                Equipos iniciados · {{ $iniciados->count() }} de {{ $a->cantidad }}
                            </p>
                            {{-- Leyenda de estados --}}
                            <div class="flex items-center gap-3 flex-wrap">
                                <span class="flex items-center gap-1.5 text-[10px] text-slate-400 dark:text-slate-500">
                                    <span class="w-2 h-2 rounded-full bg-blue-400 animate-pulse inline-block"></span>Recién iniciado
                                </span>
                                <span class="flex items-center gap-1.5 text-[10px] text-slate-400 dark:text-slate-500">
                                    <span class="w-2 h-2 rounded-full bg-teal-400 inline-block"></span>Con avance
                                </span>
                                <span class="flex items-center gap-1.5 text-[10px] text-slate-400 dark:text-slate-500">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400 inline-block"></span>Terminado
                                </span>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-200/60 dark:divide-slate-800/60">
                            @foreach($a->equipos->filter(fn($ae) =>
                                !in_array($ae->camino, [\App\Models\AsignacionEquipo::PENDIENTE, \App\Models\AsignacionEquipo::PRE_ASIGNADO]) &&
                                (!$busquedaSerie || str_contains(strtolower($ae->equipo?->numero_serie ?? ''), strtolower($busquedaSerie)))
                            )->sortBy(function($ae) {
                                $terminado = !in_array($ae->camino, [\App\Models\AsignacionEquipo::EN_PROCESO, \App\Models\AsignacionEquipo::PENDIENTE, \App\Models\AsignacionEquipo::PRE_ASIGNADO]);
                                return [$terminado ? 1 : 0, -$ae->id];
                            }) as $ae)
                                @php
                                    $terminado = !in_array($ae->camino, [\App\Models\AsignacionEquipo::EN_PROCESO, \App\Models\AsignacionEquipo::PENDIENTE, \App\Models\AsignacionEquipo::PRE_ASIGNADO]);
                                    $eq        = $ae->equipo;
                                    $tieneAvance = !$terminado && (
                                        filled($eq?->procesador_modelo) ||
                                        filled($eq?->ram_total) ||
                                        filled($eq?->sistema_operativo) ||
                                        filled($eq?->almacenamiento_principal_capacidad) ||
                                        filled($eq?->notas_generales) ||
                                        filled($eq?->detalles_esteticos) ||
                                        filled($eq?->detalles_funcionamiento)
                                    );
                                    $destino   = match($ae->camino) {
                                        'EN_CALIDAD'       => ['label' => 'Calidad',      'color' => 'emerald'],
                                        'COMPLETADO'       => ['label' => 'Calidad',      'color' => 'emerald'],
                                        'PIEZA_PENDIENTE'  => ['label' => 'Pieza pend.',  'color' => 'amber'],
                                        'GARANTIA_INTERNA' => ['label' => 'Gar. Interna', 'color' => 'rose'],
                                        'GARANTIA_EXTERNA' => ['label' => 'Gar. Externa', 'color' => 'rose'],
                                        'DESPIECE'         => ['label' => 'Despiece',     'color' => 'slate'],
                                        default            => null,
                                    };
                                @endphp

                                <div class="px-5 py-3 flex flex-col gap-3 transition-colors
                                            {{ $tieneAvance
                                                ? 'bg-teal-50/40 dark:bg-teal-900/10 hover:bg-teal-50/70 dark:hover:bg-teal-900/20'
                                                : 'hover:bg-slate-50/60 dark:hover:bg-slate-800/20' }}">
                                    <div class="flex items-center justify-between gap-4">
                                        <div class="flex items-center gap-3">
                                            {{-- Dot de estado --}}
                                            @if($terminado)
                                                <div class="w-2.5 h-2.5 rounded-full shrink-0
                                                    {{ match($ae->camino) {
                                                        'EN_CALIDAD'                        => 'bg-emerald-400',
                                                        'COMPLETADO'                        => 'bg-emerald-400',
                                                        'PIEZA_PENDIENTE'                   => 'bg-amber-400',
                                                        'GARANTIA_INTERNA','GARANTIA_EXTERNA'=> 'bg-rose-400',
                                                        default                             => 'bg-slate-400',
                                                    } }}"></div>
                                            @elseif($tieneAvance)
                                                {{-- En proceso y ya tiene datos guardados --}}
                                                <div class="w-2.5 h-2.5 rounded-full shrink-0 bg-teal-400"></div>
                                            @else
                                                {{-- Recién iniciado, sin datos --}}
                                                <div class="w-2.5 h-2.5 rounded-full shrink-0 bg-blue-400 animate-pulse"></div>
                                            @endif

                                            <div>
                                                <p class="text-sm font-semibold font-mono text-slate-900 dark:text-slate-50">
                                                    {{ $eq?->numero_serie ?: 'S/N Pendiente' }}
                                                </p>
                                                <div class="flex items-center gap-2 mt-0.5">
                                                    @if($terminado && $destino)
                                                        <span class="text-xs font-semibold text-{{ $destino['color'] }}-600 dark:text-{{ $destino['color'] }}-400">
                                                            ✓ Terminado → {{ $destino['label'] }}
                                                        </span>
                                                    @elseif(!$terminado && $ae->num_rechazos > 0)
                                                        <span class="text-xs font-medium text-red-600 dark:text-red-400">Rechazado por Calidad</span>
                                                    @elseif($tieneAvance)
                                                        <span class="text-xs font-medium text-teal-600 dark:text-teal-400">En proceso</span>
                                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md
                                                                     bg-teal-100 dark:bg-teal-900/40
                                                                     text-teal-700 dark:text-teal-300
                                                                     text-[10px] font-semibold leading-none">
                                                            <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                            </svg>
                                                            Con avance
                                                        </span>
                                                    @else
                                                        <span class="text-xs text-blue-500 dark:text-blue-400">Recién iniciado</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Acciones --}}
                                        <div class="flex items-center gap-2 shrink-0">
                                        {{-- Características siempre disponible --}}
                                        <button wire:click="verCaracteristicas({{ $ae->id }})"
                                            class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5
                                                   bg-white/80 dark:bg-slate-900/60
                                                   border border-slate-300/70 dark:border-slate-700
                                                   text-xs font-medium text-slate-700 dark:text-slate-200
                                                   hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                            📋 Características
                                        </button>

                                        @if(!$terminado)
                                            {{-- Terminar --}}
                                            <button wire:click="verTerminar({{ $ae->id }})"
                                                class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5
                                                       bg-gradient-to-r from-[#1E3A8A] to-[#3B82F6]
                                                       text-white text-xs font-semibold
                                                       shadow-md shadow-blue-800/30
                                                       hover:shadow-blue-500/50 hover:-translate-y-0.5 transition-all duration-200">
                                                Terminar
                                            </button>

                                            {{-- Eliminar registro --}}
                                            <button
                                                wire:click="abrirModalEliminar({{ $ae->id }})"
                                                class="inline-flex items-center justify-center rounded-xl w-8 h-8
                                                       bg-white/80 dark:bg-slate-900/60
                                                       border border-rose-300/60 dark:border-rose-700/50
                                                       text-rose-500 dark:text-rose-400
                                                       hover:bg-rose-50 dark:hover:bg-rose-900/20
                                                       hover:border-rose-400 transition"
                                                title="Eliminar registro">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                    </div>

                                    @if(!$terminado && $ae->num_rechazos > 0)
                                        @php
                                            $motivoRechazo = \App\Models\ValidacionCalidad::where('asignacion_equipo_id', $ae->id)
                                                ->where('estado', \App\Models\ValidacionCalidad::RECHAZADO)
                                                ->latest()
                                                ->value('motivo');
                                        @endphp
                                        <div class="rounded-xl border border-red-300/50 bg-red-50/80 px-4 py-3 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-300 shadow-sm">
                                            <strong>⚠️ Equipo rechazado por Calidad:</strong> {{ $motivoRechazo ?? 'Por favor, revisa el equipo nuevamente.' }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif {{-- iniciados --}}
                @endif
            </div>


        {{-- ══════════════════════════════════════════════════════════ --}}
        {{-- VISTA 3: CARACTERÍSTICAS (BORRADOR / SOLO LECTURA)        --}}
        {{-- ══════════════════════════════════════════════════════════ --}}
        @elseif($vista === 'caracteristicas')
            @php $ae = $this->equipoActual; @endphp

            {{-- Banner solo lectura --}}
            @if($equipoTerminado)
                <div class="rounded-xl border border-emerald-400/40
                            bg-emerald-50/80 dark:bg-emerald-950/20
                            px-4 py-3 flex items-center gap-3 mb-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 shrink-0"></span>
                    <div>
                        <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-300">
                            Equipo terminado — solo lectura
                        </p>
                        <p class="text-xs text-emerald-600/70 dark:text-emerald-400/70 mt-0.5">
                            Puedes consultar los datos pero no editarlos.
                        </p>
                    </div>
                </div>
            @endif

            {{-- Info del equipo --}}
            <div class="rounded-xl border border-slate-200/80 dark:border-slate-700/60
                        bg-slate-50/80 dark:bg-slate-900/40 px-4 py-3 mb-4
                        flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-50">
                        {{ $ae?->equipo?->marca }} {{ $ae?->equipo?->modelo }}
                    </p>
                    <p class="text-xs text-slate-400 font-mono">{{ $ae?->equipo?->numero_serie }}</p>
                </div>
                <span class="text-xs px-2.5 py-1 rounded-full font-semibold
                             {{ $equipoTerminado
                                 ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border border-emerald-300/50'
                                 : 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 border border-blue-300/50' }}">
                    {{ $equipoTerminado ? '✓ Terminado' : 'Borrador' }}
                </span>
            </div>

            @php $allowedEmails = ['soporte@tecnobytemx.com', 'prueba@prueba.com', 'tamara.trejo@tecnobytemx.com']; @endphp
            @if(! $equipoTerminado && $tieneEquiposPrevios)
            <div class="rounded-xl border border-blue-200/60 dark:border-blue-400/20
                        bg-blue-50/70 dark:bg-blue-900/20 px-4 py-3 mb-4
                        flex flex-col sm:flex-row items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-blue-900 dark:text-blue-100">
                        Rellenar características
                    </p>
                    <p class="text-xs text-blue-700 dark:text-blue-300">
                        Usa un equipo anterior como plantilla para autocompletar este formulario.
                    </p>
                </div>
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <select 
                        x-data="{ isAllowed: @js(auth()->user() && in_array(auth()->user()->email, $allowedEmails)) }"
                        x-on:change="
                            if (!isAllowed && $el.value !== '') {
                                if (!confirm('⚠️ ADVERTENCIA: Estás usando una plantilla.\n\nDebes verificar 2 VECES que todos los datos coincidan exactamente con el equipo físico antes de guardar.\n\n¿Entendido?')) {
                                    $el.value = '';
                                    return;
                                }
                            }
                            $wire.set('equipoPlantillaId', $el.value);
                            $wire.aplicarPlantilla();
                        "
                        class="block w-full sm:w-64 rounded-md border-0 py-1.5 pl-3 pr-10 text-slate-900 dark:text-slate-100 ring-1 ring-inset ring-slate-300 dark:ring-slate-700 focus:ring-2 focus:ring-blue-600 sm:text-sm sm:leading-6 bg-white dark:bg-slate-900"
                        wire:loading.attr="disabled"
                    >
                        <option value="">-- Seleccionar equipo --</option>
                        <option value="ultimo">Último equipo subido</option>
                        @if(count($opcionesPlantilla) > 0)
                            <optgroup label="De la misma asignación">
                            @foreach($opcionesPlantilla as $eq)
                                <option value="{{ $eq['id'] }}">Serie: {{ $eq['numero_serie'] }} - {{ $eq['marca'] }}</option>
                            @endforeach
                            </optgroup>
                        @endif
                    </select>
                    <div wire:loading wire:target="aplicarPlantilla" class="ml-2">
                        <svg class="animate-spin h-4 w-4 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            @endif

            {{-- ── Datos fijos (siempre solo lectura) ────────────────────────────── --}}
            <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60
                        border border-slate-200/80 dark:border-white/10
                        backdrop-blur-xl dark:backdrop-blur-2xl
                        shadow-md shadow-slate-900/10 dark:shadow-slate-900/30
                        px-5 py-4 space-y-3">

                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                        Datos del equipo
                    </span>
                    <div class="h-px flex-1 bg-gradient-to-r from-slate-300/70 dark:from-slate-700/70 to-transparent"></div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    @php $eq = $this->equipoActual?->equipo; $lm = $this->asignacionActual?->loteModelo; @endphp

                    <div class="space-y-1">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Número de serie</p>
                        <p class="text-sm font-semibold font-mono text-slate-900 dark:text-slate-50">
                            {{ $eq?->numero_serie ?? '—' }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Marca</p>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-50">
                            {{ $eq?->marca ?? $lm?->marca ?? '—' }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Modelo</p>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-50">
                            {{ $eq?->modelo ?? $lm?->modelo ?? '—' }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Lote</p>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-50">
                            {{ $lm?->lote?->nombre_lote ?? '—' }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- ── Formulario de características (bloqueado si terminado) ───────────── --}}
            <div class="{{ $equipoTerminado ? 'pointer-events-none opacity-70 select-none' : '' }}">
                <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60
                            border border-slate-200/80 dark:border-white/10
                            backdrop-blur-xl dark:backdrop-blur-2xl
                            shadow-md shadow-slate-900/10 dark:shadow-slate-900/30
                            px-5 py-6 space-y-8 text-slate-900 dark:text-slate-100">

                    @include('livewire.preparacion.equipos._form', [
                        'mode'                   => 'mi-trabajo',
                        'form'                   => $form,
                        'proveedores'            => [],
                        'lotes'                  => [],
                        'modelosLote'            => [],
                        'lotesTerminadosIds'     => [],
                        'monitorEntradasOptions' => $monitorEntradasOptions,
                    ])

                </div>
            </div>

            {{-- Botones (siempre clickeables) --}}
            <div class="flex items-center justify-between mt-4">
                <button wire:click="volverAEquipos"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium
                           border border-slate-300/80 dark:border-slate-700
                           bg-white/60 dark:bg-slate-900/40 text-slate-600 dark:text-slate-300
                           hover:bg-slate-100 dark:hover:bg-slate-800 transition-all duration-200">
                    ← Volver
                </button>
                @if(!$equipoTerminado)
                    <div class="flex items-center gap-3">
                        <button wire:click="guardarAvance"
                            wire:loading.attr="disabled" wire:target="guardarAvance"
                            class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold
                                   border border-slate-300/80 dark:border-slate-600
                                   bg-white/80 dark:bg-slate-900/60 text-slate-700 dark:text-slate-200
                                   hover:bg-slate-100 dark:hover:bg-slate-800
                                   disabled:opacity-60 transition-all duration-200">
                            <span wire:loading.remove wire:target="guardarAvance">💾 Guardar avance</span>
                            <span wire:loading wire:target="guardarAvance">Guardando...</span>
                        </button>
                        <button wire:click="verTerminar({{ $this->asignacionEquipoId }})"
                            class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold
                                   bg-gradient-to-r from-[#1E3A8A] via-[#3B82F6] to-[#2563EB]
                                   text-white shadow-md shadow-blue-800/40
                                   hover:shadow-blue-500/60 hover:-translate-y-0.5 transition-all duration-200">
                            Terminar equipo →
                        </button>
                    </div>
                @endif
            </div>

        {{-- ══════════════════════════════════════════════════════════ --}}
        {{-- VISTA 4: TERMINAR EQUIPO                                  --}}
        {{-- ══════════════════════════════════════════════════════════ --}}
        @elseif($vista === 'terminar')

            @if($error)
                <div class="rounded-xl border border-rose-500/40 bg-rose-50/80 dark:bg-rose-950/30
                            px-4 py-3 text-sm text-rose-700 dark:text-rose-300">
                    {{ $error }}
                </div>
            @endif

            <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60
                        border border-slate-200/80 dark:border-white/10
                        backdrop-blur-xl dark:backdrop-blur-2xl
                        shadow-md shadow-slate-900/10 dark:shadow-slate-900/30
                        px-5 py-6 space-y-6">

                {{-- Info equipo --}}
                <div class="rounded-xl border border-slate-200/80 dark:border-slate-700/60
                            bg-slate-50/80 dark:bg-slate-900/40 px-4 py-3">
                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-50">
                        {{ $this->equipoActual?->equipo?->marca }}
                        {{ $this->equipoActual?->equipo?->modelo }}
                    </p>
                    <p class="text-xs font-mono text-slate-400">
                        {{ $this->equipoActual?->equipo?->numero_serie ?: 'S/N Pendiente' }}
                    </p>
                </div>

                {{-- ¿A dónde va el equipo? --}}
                <div class="space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            ¿A dónde va el equipo?
                        </span>
                        <div class="h-px flex-1 bg-gradient-to-r from-slate-300/70 dark:from-slate-700/70 to-transparent"></div>
                    </div>
                    <p class="text-xs text-slate-400 dark:text-slate-500">
                        Independientemente de la opción, tu trabajo en este equipo quedará como <strong class="text-slate-600 dark:text-slate-300">terminado</strong>.
                    </p>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
                        @foreach([
                            ['value' => 'COMPLETADO',       'label' => 'Listo',          'desc' => 'Pasa a calidad.',              'emoji' => '✅', 'active_color' => 'border-emerald-400 bg-emerald-50/80 dark:bg-emerald-900/20', 'active_text' => 'text-emerald-700 dark:text-emerald-300'],
                            ['value' => 'PIEZA_PENDIENTE',  'label' => 'Falta una pieza','desc' => 'Necesita una pieza.',          'emoji' => '🔧', 'active_color' => 'border-amber-400 bg-amber-50/80 dark:bg-amber-900/20',   'active_text' => 'text-amber-700 dark:text-amber-300'],
                            ['value' => 'GARANTIA_EXTERNA', 'label' => 'Garantía',       'desc' => 'Se envía al proveedor.',       'emoji' => '⚠️', 'active_color' => 'border-rose-400 bg-rose-50/80 dark:bg-rose-900/20',     'active_text' => 'text-rose-700 dark:text-rose-300'],
                            ['value' => 'DESPIECE',         'label' => 'Para despiece',  'desc' => 'Va a scrap / desarmado.',      'emoji' => '🗑️', 'active_color' => 'border-slate-500 bg-slate-100/80 dark:bg-slate-700/40', 'active_text' => 'text-slate-700 dark:text-slate-200'],
                        ] as $opcion)
                            <button type="button"
                                wire:click="$set('camino', '{{ $opcion['value'] }}')"
                                @class([
                                    'rounded-xl border px-3 py-3 text-left transition-all duration-200',
                                    $opcion['active_color'] . ' shadow-sm'  => $camino === $opcion['value'],
                                    'border-slate-300/80 dark:border-slate-700 bg-white/60 dark:bg-slate-900/40 hover:border-slate-400 dark:hover:border-slate-600' => $camino !== $opcion['value'],
                                ])>
                                <span class="block text-xl mb-1.5 leading-none">{{ $opcion['emoji'] }}</span>
                                <p @class([
                                    'text-sm font-semibold leading-tight',
                                    $opcion['active_text'] => $camino === $opcion['value'],
                                    'text-slate-800 dark:text-slate-100' => $camino !== $opcion['value'],
                                ])>
                                    {{ $opcion['label'] }}
                                </p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-tight">{{ $opcion['desc'] }}</p>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Si garantía externa: capturar proveedor y defecto --}}
                @if($camino === 'GARANTIA_EXTERNA')
                    <div class="rounded-xl border border-rose-300/60 bg-rose-50/40 dark:bg-rose-900/10 px-4 py-4 space-y-4">
                        <div class="flex items-center gap-2">
                            <span class="text-lg leading-none">⚠️</span>
                            <span class="text-xs font-semibold uppercase tracking-wide text-rose-600 dark:text-rose-400">
                                Garantía externa — datos de envío al proveedor
                            </span>
                            <div class="h-px flex-1 bg-rose-200/60 dark:bg-rose-700/30"></div>
                        </div>

                        {{-- Descripción del defecto --}}
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Defecto detectado <span class="text-red-500">*</span>
                            </label>
                            <textarea wire:model="garantiaDefecto" rows="3"
                                placeholder="Ej. No enciende, daño en puerto USB, pantalla con líneas..."
                                class="w-full rounded-xl px-3 py-2 text-sm bg-white/70 dark:bg-slate-900/40
                                       border border-slate-300/80 dark:border-slate-700 text-slate-900 dark:text-slate-100
                                       focus:ring-2 focus:ring-rose-400 outline-none resize-none"></textarea>
                            <p class="text-[0.65rem] text-slate-400 dark:text-slate-500">
                                Mínimo 10 caracteres. Este defecto quedará registrado en el historial del equipo.
                            </p>
                        </div>

                        @if($error && $camino === 'GARANTIA_EXTERNA')
                            <p class="text-xs text-rose-500">{{ $error }}</p>
                        @endif
                    </div>
                @endif

                {{-- Motivo despiece --}}
                @if($camino === 'DESPIECE')
                    <div class="rounded-xl border border-slate-400/30 bg-slate-100/60 dark:bg-slate-700/20 px-4 py-4 space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="text-lg leading-none">🗑️</span>
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">
                                Motivo de despiece
                            </span>
                            <div class="h-px flex-1 bg-slate-300/40"></div>
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                ¿Por qué va a despiece? <span class="text-red-500">*</span>
                            </label>
                            <textarea wire:model="notasTerminar" rows="3"
                                placeholder="Ej. Daño físico irreparable en la tarjeta madre, no enciende y no tiene arreglo viable..."
                                class="w-full rounded-xl px-3 py-2 text-sm bg-white/70 dark:bg-slate-900/40
                                       border border-slate-300/80 dark:border-slate-700 text-slate-900 dark:text-slate-100
                                       focus:ring-2 focus:ring-slate-400 outline-none resize-none"></textarea>
                            <p class="text-[0.65rem] text-slate-400 dark:text-slate-500">
                                Este motivo quedará registrado en el historial del equipo.
                            </p>
                        </div>
                        @if($error && $camino === 'DESPIECE')
                            <p class="text-xs text-rose-500">{{ $error }}</p>
                        @endif
                    </div>
                @endif

                {{-- Pieza faltante (soporte multi-pieza e híbrido) --}}
                @if($camino === 'PIEZA_PENDIENTE')
                    <div class="rounded-xl border border-amber-400/30 bg-amber-50/60 dark:bg-amber-900/10 px-4 py-4 space-y-4">

                        {{-- Título --}}
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-amber-600 dark:text-amber-400">
                                Piezas dañadas / faltantes ({{ count($piezasSolicitadas) }})
                            </span>
                            <div class="h-px flex-1 bg-amber-300/40"></div>
                        </div>

                        {{-- Lista de piezas ya agregadas a este equipo --}}
                        @if(count($piezasSolicitadas) > 0)
                            <div class="space-y-2 rounded-xl border border-slate-700/60 bg-slate-900/90 p-3 shadow-2xl">
                                <p class="text-[0.7rem] font-bold uppercase tracking-wider text-[#FF9521]">
                                    Piezas en esta solicitud
                                </p>
                                @foreach($piezasSolicitadas as $idx => $pItem)
                                    <div wire:key="sol-p-{{ $idx }}" class="flex items-center justify-between gap-2 rounded-lg bg-slate-950/70 border border-slate-700/70 px-3 py-2 text-xs text-slate-200">
                                        <div class="min-w-0 flex-1 space-y-0.5">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-bold text-white">{{ $pItem['nombre'] }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-slate-800 text-[#FF9521] font-bold">
                                                    ×{{ $pItem['cantidad'] }}
                                                </span>
                                                @if($pItem['modo'] === 'catalogo')
                                                    @if(($pItem['stock_disponible'] ?? 0) >= $pItem['cantidad'])
                                                        <span class="px-2 py-0.5 rounded-full text-[0.65rem] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                                            Catálogo · {{ $pItem['stock_disponible'] }} en stock
                                                        </span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded-full text-[0.65rem] font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                                            Catálogo · Sin stock suficiente (compra)
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full text-[0.65rem] font-semibold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                                        Descripción manual (fuera de catálogo)
                                                    </span>
                                                @endif
                                                @if(!empty($pItem['requiere_cable_bateria']))
                                                    <span class="px-1.5 py-0.5 rounded bg-rose-500/20 text-rose-300 text-[0.65rem]">+Cable</span>
                                                @endif
                                            </div>
                                            @if(!empty($pItem['especificacion']))
                                                <p class="text-[0.7rem] text-slate-400">{{ $pItem['especificacion'] }}</p>
                                            @endif
                                        </div>
                                        <button type="button"
                                                wire:click="quitarPiezaDeLista({{ $idx }})"
                                                class="px-2 py-1 rounded-md text-rose-400 hover:bg-rose-500/20 font-semibold">
                                            Quitar
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Paso 1: Catálogo unificado vs Descripción manual --}}
                        <div class="space-y-2">
                            <p class="text-xs text-slate-600 dark:text-slate-400 font-medium">
                                Busca primero en el catálogo (tenga o no stock hoy). Usa descripción manual solo si no existe dada de alta:
                            </p>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button"
                                    wire:click="cambiarFuentePieza('stock')"
                                    @class([
                                        'flex flex-col items-center gap-1 rounded-xl border-2 px-3 py-3 text-sm font-semibold transition-all duration-150',
                                        'border-emerald-400 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 ring-2 ring-emerald-300/50' => $fuentePieza === 'stock',
                                        'border-slate-300/60 dark:border-slate-700 bg-white/60 dark:bg-slate-800/40 text-slate-600 dark:text-slate-400 hover:border-emerald-300 hover:bg-emerald-50/50' => $fuentePieza !== 'stock',
                                    ])>
                                    <span class="text-lg leading-none">🔎</span>
                                    <span>Buscar en catálogo</span>
                                    <span class="text-[0.65rem] font-normal opacity-70">Con stock o por pedir</span>
                                </button>
                                <button type="button"
                                    wire:click="cambiarFuentePieza('libre')"
                                    @class([
                                        'flex flex-col items-center gap-1 rounded-xl border-2 px-3 py-3 text-sm font-semibold transition-all duration-150',
                                        'border-rose-400 bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300 ring-2 ring-rose-300/50' => $fuentePieza === 'libre',
                                        'border-slate-300/60 dark:border-slate-700 bg-white/60 dark:bg-slate-800/40 text-slate-600 dark:text-slate-400 hover:border-rose-300 hover:bg-rose-50/50' => $fuentePieza !== 'libre',
                                    ])>
                                    <span class="text-lg leading-none">📝</span>
                                    <span>No está en catálogo</span>
                                    <span class="text-[0.65rem] font-normal opacity-70">Describir manualmente</span>
                                </button>
                            </div>
                        </div>

                        {{-- Formulario modo CATÁLOGO --}}
                        @if($fuentePieza === 'stock')
                            <div class="space-y-4 border-t border-emerald-300/30 dark:border-emerald-700/30 pt-3">

                                {{-- Pieza ya seleccionada: mostrar tarjeta y botón agregar a lista --}}
                                @if($catalogoPiezaId)
                                    @php
                                        $piezaSel = \App\Models\CatalogoPieza::find($catalogoPiezaId);
                                        $stockSel = $piezaSel ? $piezaSel->stockDisponible() : 0;
                                    @endphp
                                    <div class="rounded-xl border border-emerald-400/50 bg-emerald-50/80 dark:bg-emerald-900/20 px-4 py-3 space-y-3">
                                        <div class="flex items-start gap-3">
                                            <span class="text-emerald-500 dark:text-emerald-400 text-lg mt-0.5 shrink-0">✓</span>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-200 leading-tight">
                                                    {{ $piezaSel?->nombre ?? 'ID '.$catalogoPiezaId }}
                                                </p>
                                                @if($piezaSel?->especificacion)
                                                    <p class="text-xs text-emerald-600 dark:text-emerald-400 mt-0.5">
                                                        {{ $piezaSel->especificacion }}
                                                    </p>
                                                @endif
                                                <div class="flex items-center gap-2 flex-wrap mt-1">
                                                    @if($piezaSel?->categoria)
                                                        <span class="inline-block text-[0.65rem] px-1.5 py-0.5 rounded-md bg-emerald-200/60 dark:bg-emerald-800/40 text-emerald-700 dark:text-emerald-300">
                                                            {{ $piezaSel->categoria }}
                                                        </span>
                                                    @endif
                                                    <span class="inline-block text-[0.65rem] px-1.5 py-0.5 rounded-md font-semibold {{ $stockSel > 0 ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/20 text-amber-700 dark:text-amber-300' }}">
                                                        {{ $stockSel > 0 ? "{$stockSel} disp. en almacén" : 'Sin stock (se solicitará compra)' }}
                                                    </span>
                                                </div>
                                            </div>
                                            <button type="button"
                                                wire:click="$set('catalogoPiezaId', null)"
                                                class="shrink-0 text-slate-400 hover:text-rose-500 transition-colors text-xs underline">
                                                Cambiar
                                            </button>
                                        </div>

                                        @include('livewire.preparacion.equipos._cantidad-pieza-selector')

                                        @if($piezaSel?->categoria === 'Batería')
                                            <div class="flex items-center gap-3 pt-2 border-t border-emerald-200/50 dark:border-emerald-800/30">
                                                <input type="checkbox" wire:model="requiereCableBateria" id="cable-bateria-stock"
                                                    class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-2 focus:ring-emerald-500 cursor-pointer">
                                                <label for="cable-bateria-stock" class="text-xs font-medium text-slate-600 dark:text-slate-300 cursor-pointer">
                                                    También se necesita cable para la batería
                                                </label>
                                            </div>
                                        @endif

                                        <div class="pt-1 flex justify-end">
                                            <button type="button"
                                                    wire:click="agregarPiezaALista"
                                                    class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold bg-[#FF9521] hover:bg-amber-500 text-slate-950 shadow-md transition">
                                                + Agregar pieza y buscar otra
                                            </button>
                                        </div>
                                    </div>

                                @else
                                    @if($usaListadoPiezas)
                                        @php
                                            $puedeListar = $filtroCategoriaPieza || mb_strlen(trim($busquedaPieza)) >= 2;
                                        @endphp

                                        <div class="space-y-4">
                                            <div class="rounded-2xl bg-white/80 dark:bg-slate-950/70
                                                        border border-slate-200/80 dark:border-white/10
                                                        backdrop-blur-xl dark:backdrop-blur-2xl
                                                        shadow-md shadow-slate-900/10 dark:shadow-slate-900/30">
                                                <div class="px-4 py-3 border-b border-slate-200/60 dark:border-slate-800/80 flex items-center justify-between">
                                                    <div>
                                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                                            Filtros de piezas
                                                        </p>
                                                        <p class="text-[0.7rem] text-slate-500 dark:text-slate-400">
                                                            Selecciona una categoría o busca por nombre
                                                        </p>
                                                    </div>
                                                    <button type="button"
                                                        wire:click="$set('filtroCategoriaPieza', ''); $set('busquedaPieza', '')"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[0.7rem] font-semibold
                                                               bg-slate-100/80 dark:bg-slate-900/80 text-slate-700 dark:text-slate-100
                                                               border border-slate-300/70 dark:border-slate-700/80
                                                               hover:bg-slate-200/80 dark:hover:bg-slate-800 transition-colors">
                                                        Limpiar
                                                    </button>
                                                </div>

                                                <div class="px-4 py-3 space-y-3">
                                                    <div class="flex flex-wrap gap-2 max-h-24 overflow-y-auto pr-1">
                                                        @foreach($categoriasDisponibles as $cat)
                                                            <button type="button"
                                                                wire:click="$set('filtroCategoriaPieza', '{{ $cat }}')"
                                                                @class([
                                                                    'px-3 py-1.5 rounded-full text-xs font-medium border transition-all duration-150',
                                                                    'bg-emerald-500 border-emerald-500 text-white shadow-sm' => $filtroCategoriaPieza === $cat,
                                                                    'bg-white/70 dark:bg-slate-800/60 border-slate-300/70 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:border-emerald-400 hover:text-emerald-600 dark:hover:text-emerald-400' => $filtroCategoriaPieza !== $cat,
                                                                ])>
                                                                {{ $cat }}
                                                            </button>
                                                        @endforeach
                                                    </div>

                                                    <div class="relative">
                                                        <input type="text" wire:model.live.debounce.300ms="busquedaPieza"
                                                            placeholder="Ej. RAM, SSD, Batería..."
                                                            class="w-full rounded-xl pl-8 pr-3 py-2 text-sm bg-white/70 dark:bg-slate-900/40
                                                                   border border-slate-300/80 dark:border-slate-700 text-slate-900 dark:text-slate-100
                                                                   focus:ring-2 focus:ring-emerald-400 outline-none">
                                                        <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none">
                                                            &#128269;
                                                        </span>
                                                        @if($busquedaPieza)
                                                            <button type="button" wire:click="$set('busquedaPieza', '')"
                                                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-sm">
                                                                &times;
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="rounded-2xl bg-white/80 dark:bg-slate-950/80
                                                        border border-slate-200/80 dark:border-white/10
                                                        backdrop-blur-xl dark:backdrop-blur-2xl
                                                        shadow-md shadow-slate-900/10 dark:shadow-slate-900/30">
                                                <div class="overflow-x-auto max-h-64 overflow-y-auto">
                                                    <table class="min-w-full text-sm text-left">
                                                        <thead class="bg-slate-100 border-b border-slate-200 dark:bg-slate-950/90 dark:border-slate-800/80">
                                                            <tr>
                                                                <th class="px-4 py-2 font-semibold text-slate-700 dark:text-slate-300">Pieza</th>
                                                                <th class="px-4 py-2 font-semibold text-slate-700 dark:text-slate-300">Categoría</th>
                                                                <th class="px-4 py-2 font-semibold text-slate-700 dark:text-slate-300">Especificación</th>
                                                                <th class="px-4 py-2 font-semibold text-slate-700 dark:text-slate-300 text-right">Acción</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @if($puedeListar)
                                                                @forelse($catalogoPiezas as $pieza)
                                                                    <tr class="border-b border-slate-200/70 dark:border-slate-800/70 hover:bg-white/60 dark:hover:bg-slate-800/60 transition-colors">
                                                                        <td class="px-4 py-2 text-slate-900 dark:text-slate-50 font-medium">
                                                                            {{ $pieza->nombre }}
                                                                            <span class="ml-1.5 inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold {{ ((int) ($pieza->stock_disponible ?? 0)) > 0 ? 'bg-emerald-500/15 text-emerald-500' : 'bg-amber-500/15 text-amber-500' }}">
                                                                                {{ (int) ($pieza->stock_disponible ?? 0) }} disp.
                                                                            </span>
                                                                        </td>
                                                                        <td class="px-4 py-2 text-slate-600 dark:text-slate-300">
                                                                            {{ $pieza->categoria }}
                                                                        </td>
                                                                        <td class="px-4 py-2 text-slate-500 dark:text-slate-400">
                                                                            {{ $pieza->especificacion ?? '—' }}
                                                                        </td>
                                                                        <td class="px-4 py-2 text-right">
                                                                            <button type="button"
                                                                                wire:click="$set('catalogoPiezaId', {{ $pieza->id }})"
                                                                                class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold
                                                                                       bg-emerald-500/10 text-emerald-600 dark:text-emerald-300
                                                                                       border border-emerald-400/40 hover:bg-emerald-500/20 transition">
                                                                                Elegir
                                                                            </button>
                                                                        </td>
                                                                    </tr>
                                                                @empty
                                                                    <tr>
                                                                        <td colspan="4" class="px-4 py-6 text-center text-xs text-slate-400 italic">
                                                                            Sin resultados. Intenta con otro término o ajusta el filtro.
                                                                        </td>
                                                                    </tr>
                                                                @endforelse
                                                            @else
                                                                <tr>
                                                                    <td colspan="4" class="px-4 py-6 text-center text-xs text-slate-400 italic">
                                                                        Selecciona una categoría o escribe al menos 2 letras para ver piezas.
                                                                    </td>
                                                                </tr>
                                                            @endif
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        {{-- Paso 1: chips de categoría --}}
                                        <div class="space-y-2">
                                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                                1. Elige la categoría:
                                            </p>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($categoriasDisponibles as $cat)
                                                    <button type="button"
                                                        wire:click="$set('filtroCategoriaPieza', '{{ $cat }}')"
                                                        @class([
                                                            'px-3 py-1.5 rounded-full text-xs font-medium border transition-all duration-150',
                                                            'bg-emerald-500 border-emerald-500 text-white shadow-sm' => $filtroCategoriaPieza === $cat,
                                                            'bg-white/70 dark:bg-slate-800/60 border-slate-300/70 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:border-emerald-400 hover:text-emerald-600 dark:hover:text-emerald-400' => $filtroCategoriaPieza !== $cat,
                                                        ])>
                                                        {{ $cat }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>

                                        {{-- Paso 2: búsqueda por nombre (solo si hay categoría o quiere buscar directo) --}}
                                        <div class="space-y-1">
                                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                                2. Busca por nombre
                                                @if(!$filtroCategoriaPieza)
                                                    <span class="font-normal opacity-70">(o selecciona categoría arriba)</span>
                                                @endif
                                                :
                                            </p>
                                            <div class="relative">
                                                <input type="text" wire:model.live.debounce.300ms="busquedaPieza"
                                                    placeholder="Ej. RAM, SSD, Batería..."
                                                    class="w-full rounded-xl pl-8 pr-3 py-2 text-sm bg-white/70 dark:bg-slate-900/40
                                                           border border-slate-300/80 dark:border-slate-700 text-slate-900 dark:text-slate-100
                                                           focus:ring-2 focus:ring-emerald-400 outline-none">
                                                <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none">
                                                    &#128269;
                                                </span>
                                                @if($busquedaPieza)
                                                    <button type="button" wire:click="$set('busquedaPieza', '')"
                                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-sm">
                                                        &times;
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Resultados --}}
                                        @if($filtroCategoriaPieza || mb_strlen(trim($busquedaPieza)) >= 2)
                                            @if($catalogoPiezas->count() > 0)
                                                <div class="space-y-1 rounded-xl border border-slate-200/80 dark:border-slate-700/50 bg-white/50 dark:bg-slate-900/20 p-2 max-h-52 overflow-y-auto">
                                                    @if($filtroCategoriaPieza && !$busquedaPieza)
                                                        <p class="text-[0.65rem] text-slate-400 px-2 pb-1">
                                                            {{ $catalogoPiezas->count() }} pieza(s) en <strong>{{ $filtroCategoriaPieza }}</strong>
                                                        </p>
                                                    @endif
                                                    @foreach($catalogoPiezas as $pieza)
                                                        <button type="button"
                                                            wire:click="$set('catalogoPiezaId', {{ $pieza->id }})"
                                                            class="w-full text-left rounded-lg px-3 py-2 text-sm transition-all duration-150
                                                                   hover:bg-emerald-50 dark:hover:bg-emerald-900/20 hover:border-emerald-300
                                                                   border border-transparent text-slate-700 dark:text-slate-300 group">
                                                            <div class="flex items-center justify-between gap-2">
                                                                <div class="min-w-0">
                                                                    <span class="font-medium group-hover:text-emerald-700 dark:group-hover:text-emerald-300">
                                                                        {{ $pieza->nombre }}
                                                                    </span>
                                                                    @if($pieza->especificacion)
                                                                        <span class="text-xs text-slate-400 ml-1 truncate">{{ $pieza->especificacion }}</span>
                                                                    @endif
                                                                    <span class="ml-1.5 inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold {{ ((int) ($pieza->stock_disponible ?? 0)) > 0 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400' }}">
                                                                        {{ (int) ($pieza->stock_disponible ?? 0) > 0 ? ((int) $pieza->stock_disponible).' en stock' : 'Compra' }}
                                                                    </span>
                                                                </div>
                                                                @if(!$filtroCategoriaPieza)
                                                                    <span class="text-[0.65rem] px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700/60 text-slate-500 shrink-0">
                                                                        {{ $pieza->categoria }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </button>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="text-xs text-slate-400 italic text-center py-3 rounded-xl border border-dashed border-slate-300/60 dark:border-slate-700">
                                                    Sin resultados. Intenta con otro término
                                                    @if($filtroCategoriaPieza)
                                                        o
                                                        <button type="button" wire:click="$set('filtroCategoriaPieza', '')"
                                                            class="underline hover:text-emerald-600">quita el filtro de categoría</button>
                                                    @endif
                                                    .
                                                </p>
                                            @endif
                                        @else
                                            <p class="text-xs text-slate-400 italic text-center py-3 rounded-xl border border-dashed border-slate-300/40 dark:border-slate-700/60">
                                                Selecciona una categoría o escribe al menos 2 letras para ver piezas.
                                            </p>
                                        @endif
                                    @endif
                                @endif

                            </div>
                        @endif

                        {{-- Formulario modo LIBRE (hay que pedirla) --}}
                        @if($fuentePieza === 'libre')
                            <div class="space-y-4 border-t border-rose-300/30 dark:border-rose-700/30 pt-3">
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Describe la pieza que necesitas para que el encargado la consiga:
                                </p>

                                {{-- Categoría (obligatoria) - CHIPS en lugar de SELECT --}}
                                <div class="space-y-2">
                                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        Categoría <span class="text-red-500">*</span>
                                    </label>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($categoriasParaSolicitud as $cat)
                                            <button type="button"
                                                wire:click="$set('categoriaPiezaLibre', '{{ $cat }}')"
                                                @class([
                                                    'px-3 py-1.5 rounded-full text-xs font-medium border transition-all duration-150',
                                                    'bg-rose-500 border-rose-500 text-white shadow-sm' => $categoriaPiezaLibre === $cat,
                                                    'bg-white/70 dark:bg-slate-800/60 border-slate-300/70 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:border-rose-400 hover:text-rose-600 dark:hover:text-rose-400' => $categoriaPiezaLibre !== $cat,
                                                ])>
                                                {{ $cat }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Descripción (opcional) --}}
                                <div class="space-y-1">
                                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        Especificaciones <span class="text-slate-400 font-normal">(opcional)</span>
                                    </label>
                                    <input type="text" wire:model="descripcionPiezaLibre"
                                        placeholder="Ej. 8GB DDR4, 256GB SATA, 45Wh, color negro..."
                                        class="w-full rounded-xl px-3 py-2 text-sm bg-white/70 dark:bg-slate-900/40
                                               border border-slate-300/80 dark:border-slate-700 text-slate-900 dark:text-slate-100
                                               focus:ring-2 focus:ring-rose-400 outline-none">
                                    <p class="text-[0.65rem] text-slate-400 dark:text-slate-500">
                                        Capacidad, tipo, generación, voltaje u otros detalles que ayuden al encargado.
                                    </p>
                                </div>

                                {{-- Cantidad --}}
                                @include('livewire.preparacion.equipos._cantidad-pieza-selector')

                                {{-- Cable de batería (solo si es Batería) --}}
                                @if($categoriaPiezaLibre === 'Batería')
                                    <div class="flex items-center gap-3 pt-2 border-t border-rose-200/50 dark:border-rose-800/30">
                                        <input type="checkbox" wire:model="requiereCableBateria" id="cable-bateria-libre"
                                            class="w-4 h-4 rounded border-slate-300 text-rose-600 focus:ring-2 focus:ring-rose-500 cursor-pointer">
                                        <label for="cable-bateria-libre" class="text-xs font-medium text-slate-600 dark:text-slate-300 cursor-pointer">
                                            También se necesita cable para la batería
                                        </label>
                                    </div>
                                @endif

                                <div class="pt-1 flex justify-end">
                                    <button type="button"
                                            wire:click="agregarPiezaALista"
                                            class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold bg-[#FF9521] hover:bg-amber-500 text-slate-950 shadow-md transition">
                                        + Agregar pieza y seguir añadiendo
                                    </button>
                                </div>
                            </div>
                        @endif

                        {{-- Error --}}
                        @if($error && $camino === 'PIEZA_PENDIENTE')
                            <p class="text-xs text-rose-500">{{ $error }}</p>
                        @endif
                    </div>
                @endif

                {{-- Notas --}}
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Notas</span>
                        <span class="text-[0.65rem] text-slate-400">(opcional)</span>
                        <div class="h-px flex-1 bg-gradient-to-r from-slate-300/70 dark:from-slate-700/70 to-transparent"></div>
                    </div>
                    <textarea wire:model="notasTerminar" rows="2"
                        placeholder="Observaciones finales del equipo..."
                        class="w-full rounded-xl px-4 py-2.5 text-sm bg-white/70 dark:bg-slate-900/40
                               border border-slate-300/80 dark:border-slate-700 text-slate-900 dark:text-slate-100
                               focus:ring-2 focus:ring-[#FF9521] outline-none resize-none"></textarea>
                </div>

                {{-- Botones --}}
                <div class="flex items-center justify-between pt-1">
                    <button wire:click="volverACaracteristicas"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium
                               border border-slate-300/80 dark:border-slate-700
                               bg-white/60 dark:bg-slate-900/40 text-slate-600 dark:text-slate-300
                               hover:bg-slate-100 dark:hover:bg-slate-800 transition-all duration-200">
                        ← Volver
                    </button>
                    <button wire:click="terminarEquipo"
                        wire:loading.attr="disabled"
                        wire:target="terminarEquipo"
                        class="inline-flex items-center justify-center gap-2
                               rounded-xl px-6 py-2.5 text-sm font-semibold
                               bg-gradient-to-r from-[#1E3A8A] via-[#3B82F6] to-[#2563EB]
                               text-white shadow-md shadow-blue-800/50
                               hover:shadow-blue-500/70 hover:-translate-y-0.5
                               disabled:opacity-60 transition-all duration-200">
                        <span wire:loading.remove wire:target="terminarEquipo">✓ Confirmar y terminar</span>
                        <span wire:loading wire:target="terminarEquipo">Guardando...</span>
                    </button>
                </div>
            </div>

        {{-- ══════════════════════════════════════════════════════════ --}}
        {{-- VISTA 5: CONFIRMAR INSTALACIÓN DE PIEZA                    --}}
        {{-- ══════════════════════════════════════════════════════════ --}}
        @elseif($vista === 'confirmar_pieza')
            @php
                $paquete = $this->solicitudesPaqueteActual;
                $sp = $paquete->first() ?? $this->solicitudPiezaActual;
                $todasIniciadas = $paquete->isNotEmpty() && $paquete->every(fn ($item) => $item->fueIniciada());
                $primeraIniciada = $paquete->first(fn ($item) => $item->fueIniciada());
            @endphp

            <div class="max-w-lg mx-auto space-y-5">

                {{-- Info equipo y pieza(s) --}}
                <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60
                            border border-amber-300/60 dark:border-amber-600/40
                            backdrop-blur-xl shadow-md px-5 py-5 space-y-3">

                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-amber-500 text-lg">🔧</span>
                        <span class="text-xs font-bold uppercase tracking-wide text-amber-700 dark:text-amber-400">
                            {{ $paquete->count() > 1 ? "Instalación de paquete ({$paquete->count()} piezas)" : 'Instalación de pieza' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-2 text-sm">
                        @if($sp?->equipo)
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-900/50
                                        border border-slate-200/60 dark:border-slate-700/40 px-4 py-3">
                                <p class="text-[0.65rem] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">
                                    Equipo
                                </p>
                                <p class="font-bold text-slate-900 dark:text-slate-50">
                                    {{ $sp->equipo->marca }} {{ $sp->equipo->modelo }}
                                </p>
                                <p class="text-xs font-mono text-slate-400 mt-0.5">
                                    {{ $sp->equipo->numero_serie }}
                                </p>
                            </div>
                        @endif

                        @foreach($paquete as $itemSol)
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-900/50
                                        border border-slate-200/60 dark:border-slate-700/40 px-4 py-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <p class="text-[0.65rem] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-0.5">
                                            Pieza a instalar
                                        </p>
                                        <p class="font-bold text-slate-900 dark:text-slate-50">
                                            {{ $itemSol->titulo_solicitud }}
                                            @if(($itemSol->cantidad ?? 1) > 1)
                                                <span class="text-xs text-[#FF9521]">(×{{ $itemSol->cantidad }})</span>
                                            @endif
                                        </p>
                                        @if($itemSol->inventarioPieza)
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                                Del almacén #{{ $itemSol->inventarioPieza->id }}
                                                @if($itemSol->inventarioPieza->numero_serie)
                                                    · S/N: <span class="font-mono">{{ $itemSol->inventarioPieza->numero_serie }}</span>
                                                @endif
                                            </p>
                                        @endif
                                    </div>
                                    @if($todasIniciadas && $paquete->count() > 1)
                                        <label class="inline-flex items-center gap-1.5 text-xs text-rose-400 cursor-pointer shrink-0">
                                            <input type="checkbox" wire:model="piezasFallidasIds" value="{{ $itemSol->id }}"
                                                   class="rounded border-slate-600 bg-slate-800 text-rose-500 focus:ring-rose-500">
                                            Falló
                                        </label>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- FASE A: No iniciada → botón de inicio --}}
                @if(!$todasIniciadas)
                    <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60
                                border border-slate-200/80 dark:border-white/10
                                backdrop-blur-xl shadow-md px-5 py-6 space-y-4 text-center">

                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                            {{ $paquete->count() > 1 ? 'Cuando tengas todas las piezas en mano, inicia la instalación del equipo.' : 'Cuando tengas la pieza en mano y estés listo, inicia la instalación.' }}
                        </p>
                        <p class="text-xs text-slate-400 dark:text-slate-500">
                            Se registrará el tiempo desde que inicies hasta que confirmes el resultado.
                        </p>

                        <button wire:click="iniciarInstalacionPieza"
                                wire:loading.attr="disabled"
                                wire:target="iniciarInstalacionPieza"
                                class="w-full inline-flex items-center justify-center gap-2
                                       rounded-xl px-6 py-4 text-sm font-bold
                                       bg-gradient-to-r from-amber-500 to-amber-600
                                       text-white shadow-lg shadow-amber-500/40
                                       hover:shadow-amber-500/60 hover:-translate-y-0.5
                                       disabled:opacity-60 transition-all duration-200">
                            <span wire:loading.remove wire:target="iniciarInstalacionPieza">🔧 Iniciar instalación</span>
                            <span wire:loading wire:target="iniciarInstalacionPieza">Iniciando...</span>
                        </button>

                        <button wire:click="volverDesdePieza"
                                class="w-full text-center text-xs text-slate-400 hover:text-slate-600
                                       dark:hover:text-slate-200 transition-colors py-1">
                            ← Volver
                        </button>
                    </div>

                {{-- FASE B: Ya iniciada → mostrar tiempo transcurrido + botones --}}
                @else
                    <div class="rounded-2xl bg-white/80 dark:bg-slate-950/60
                                border border-slate-200/80 dark:border-white/10
                                backdrop-blur-xl shadow-md px-5 py-6 space-y-4">

                        {{-- Tiempo en curso --}}
                        <div class="flex items-center justify-center gap-2 py-1">
                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                            <p class="text-xs font-semibold text-amber-600 dark:text-amber-400">
                                Instalación en curso · iniciada {{ $primeraIniciada?->iniciada_instalacion_en?->diffForHumans() }}
                            </p>
                        </div>

                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200 text-center">
                            {{ $paquete->count() > 1 ? '¿Todas las piezas funcionaron correctamente? (Si alguna falló, márcala arriba)' : '¿La pieza funcionó correctamente?' }}
                        </p>

                        <div class="grid grid-cols-2 gap-4">
                            <button wire:click="confirmarInstalacionPieza(true)"
                                    wire:loading.attr="disabled"
                                    wire:target="confirmarInstalacionPieza"
                                    class="flex flex-col items-center gap-2 rounded-2xl px-4 py-5
                                           bg-emerald-50 dark:bg-emerald-950/40
                                           border-2 border-emerald-400/60 dark:border-emerald-500/50
                                           text-emerald-700 dark:text-emerald-300
                                           hover:bg-emerald-100 dark:hover:bg-emerald-900/40
                                           shadow-md shadow-emerald-500/20
                                           disabled:opacity-60 transition-all">
                                <span class="text-3xl">✅</span>
                                <span class="text-sm font-bold">{{ $paquete->count() > 1 ? 'Todas funcionaron' : 'Sí funcionó' }}</span>
                                <span class="text-xs text-emerald-600/70 dark:text-emerald-400/70">Pasar equipo a Calidad</span>
                            </button>

                            <button wire:click="confirmarInstalacionPieza(false)"
                                    wire:loading.attr="disabled"
                                    wire:target="confirmarInstalacionPieza"
                                    class="flex flex-col items-center gap-2 rounded-2xl px-4 py-5
                                           bg-rose-50 dark:bg-rose-950/40
                                           border-2 border-rose-400/60 dark:border-rose-500/50
                                           text-rose-700 dark:text-rose-300
                                           hover:bg-rose-100 dark:hover:bg-rose-900/40
                                           shadow-md shadow-rose-500/20
                                           disabled:opacity-60 transition-all">
                                <span class="text-3xl">❌</span>
                                <span class="text-sm font-bold">{{ $paquete->count() > 1 ? 'Reportar fallidas' : 'No funcionó' }}</span>
                                <span class="text-xs text-rose-600/70 dark:text-rose-400/70">Reasignar pieza(s) fallida(s)</span>
                            </button>
                        </div>

                        <button wire:click="volverDesdePieza"
                                class="w-full text-center text-xs text-slate-400 hover:text-slate-600
                                       dark:hover:text-slate-200 transition-colors py-1">
                            ← Volver
                        </button>
                    </div>
                @endif

            </div>

        @endif

    </div>
</x-tb-background>

{{-- Modal: confirmar eliminación de registro --}}
@if($modalEliminar)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4"
         x-data
         x-init="$nextTick(() => $el.querySelector('[data-focus]')?.focus())">

        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm"
             wire:click="$set('modalEliminar', false)"></div>

        {{-- Panel --}}
        <div class="relative z-10 w-full max-w-sm rounded-2xl
                    bg-white dark:bg-slate-900
                    border border-slate-200 dark:border-slate-700
                    shadow-2xl shadow-black/30 p-6 space-y-4">

            {{-- Ícono + título --}}
            <div class="flex items-start gap-4">
                <div class="shrink-0 flex items-center justify-center w-11 h-11 rounded-full
                            bg-rose-100 dark:bg-rose-900/40">
                    <svg class="w-5 h-5 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white leading-tight">
                        Eliminar registro
                    </h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 leading-snug">
                        Se eliminará este equipo de tu trabajo activo. El cupo sigue disponible
                        en la asignación para que puedas re-escanear el número de serie correcto.
                    </p>
                </div>
            </div>

            {{-- Aviso si tiene avance --}}
            <div class="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700/40 px-3 py-2.5 text-xs text-amber-700 dark:text-amber-300">
                Si ya llenaste características, también se borrarán junto con el registro.
            </div>

            {{-- Acciones --}}
            <div class="flex gap-3 pt-1">
                <button wire:click="$set('modalEliminar', false)"
                    data-focus
                    class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700
                           bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200
                           px-4 py-2.5 text-sm font-semibold
                           hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                    Cancelar
                </button>
                <button wire:click="eliminarAsignacionEquipo({{ $eliminarAeId }})"
                    wire:loading.attr="disabled"
                    wire:target="eliminarAsignacionEquipo"
                    class="flex-1 rounded-xl bg-rose-600 hover:bg-rose-700
                           text-white px-4 py-2.5 text-sm font-semibold
                           shadow-md shadow-rose-500/30
                           disabled:opacity-60 transition">
                    <span wire:loading.remove wire:target="eliminarAsignacionEquipo">Sí, eliminar</span>
                    <span wire:loading wire:target="eliminarAsignacionEquipo">Eliminando...</span>
                </button>
            </div>
        </div>
    </div>
@endif

    <script>
        document.addEventListener('livewire:initialized', () => {
            @this.on('preguntar-gemelo', (event) => {
                const serie = event.serie;
                if (confirm('El número de serie ' + serie + ' ya existe en este lote y está terminado o en uso. ¿Deseas registrarlo como un equipo gemelo (se añadirán tus iniciales)?')) {
                    @this.registrarGemelo(serie);
                }
            });
        });
    </script>
</div>
