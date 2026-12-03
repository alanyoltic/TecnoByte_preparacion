<div>
<x-tb-background>
    <div class="relative z-10 w-full px-4 sm:px-6 lg:px-8 pt-6 pb-10 space-y-6">

        <x-topbar
            title="Lista de lotes"
            chip="Lotes · Lista de lotes"
            description="Selecciona un lote para consultar sus equipos, series y avance en taller."
        />

        <div class="space-y-6 relative">

    <x-toast />

    {{-- FILA SUPERIOR: RESUMEN + BUSCADOR --}}
    <div class="flex flex-col lg:flex-row gap-6">

        {{-- TARJETAS RESUMEN --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 flex-1">

            {{-- TOTAL LOTES --}}
            <div class="rounded-2xl
                        bg-white/80 dark:bg-slate-950/60
                        border border-slate-200/80 dark:border-white/10
                        backdrop-blur-xl dark:backdrop-blur-2xl
                        px-4 py-3
                        shadow-md shadow-slate-900/10
                        dark:shadow-lg dark:shadow-slate-900/30
                        transition-all duration-300
                        hover:-translate-y-1
                        hover:shadow-lg hover:shadow-sky-500/20
                        dark:hover:shadow-2xl dark:hover:shadow-sky-500/25
                        hover:border-sky-400/70 dark:hover:border-sky-300/50">
                <p class="text-xs sm:text-sm font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wide">
                    Total lotes
                </p>
                <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-50">
                    {{ $stats['total'] ?? 0 }}
                </p>
            </div>

            {{-- CON FECHA --}}
            <div class="rounded-2xl
                        bg-amber-50/90 dark:bg-amber-950/40
                        border border-amber-200/80 dark:border-amber-500/70
                        backdrop-blur-xl dark:backdrop-blur-2xl
                        px-4 py-3
                        shadow-md shadow-amber-900/10
                        dark:shadow-lg dark:shadow-amber-900/30
                        transition-all duration-300
                        hover:-translate-y-1
                        hover:shadow-lg hover:shadow-amber-500/40
                        dark:hover:shadow-2xl dark:hover:shadow-amber-400/50
                        hover:border-amber-400/70">
                <p class="text-xs sm:text-sm font-semibold text-amber-700 dark:text-amber-200 uppercase tracking-wide">
                    Con fecha
                </p>
                <p class="mt-2 text-2xl font-bold text-amber-800 dark:text-amber-100">
                    {{ $stats['con_fecha'] ?? 0 }}
                </p>
            </div>

            {{-- SIN FECHA --}}
            <div class="rounded-2xl
                        bg-emerald-50/90 dark:bg-emerald-950/40
                        border border-emerald-200/80 dark:border-emerald-500/70
                        backdrop-blur-xl dark:backdrop-blur-2xl
                        px-4 py-3
                        shadow-md shadow-emerald-900/10
                        dark:shadow-lg dark:shadow-emerald-900/30
                        transition-all duration-300
                        hover:-translate-y-1
                        hover:shadow-lg hover:shadow-emerald-500/40
                        dark:hover:shadow-2xl dark:hover:shadow-emerald-400/50
                        hover:border-emerald-400/70">
                <p class="text-xs sm:text-sm font-semibold text-emerald-700 dark:text-emerald-200 uppercase tracking-wide">
                    Sin fecha
                </p>
                <p class="mt-2 text-2xl font-bold text-emerald-800 dark:text-emerald-100">
                    {{ $stats['sin_fecha'] ?? 0 }}
                </p>
            </div>

            {{-- PROVEEDORES --}}
            <div class="rounded-2xl
                        bg-indigo-50/90 dark:bg-indigo-950/40
                        border border-indigo-200/80 dark:border-indigo-500/70
                        backdrop-blur-xl dark:backdrop-blur-2xl
                        px-4 py-3
                        shadow-md shadow-indigo-900/10
                        dark:shadow-lg dark:shadow-indigo-900/30
                        transition-all duration-300
                        hover:-translate-y-1
                        hover:shadow-lg hover:shadow-indigo-500/40
                        dark:hover:shadow-2xl dark:hover:shadow-indigo-400/50
                        hover:border-indigo-400/70">
                <p class="text-xs sm:text-sm font-semibold text-indigo-700 dark:text-indigo-200 uppercase tracking-wide">
                    Proveedores
                </p>
                <p class="mt-2 text-2xl font-bold text-indigo-800 dark:text-indigo-100">
                    {{ $stats['proveedores'] ?? 0 }}
                </p>
            </div>

        </div>

        {{-- Buscador --}}
        <div class="w-full lg:w-80">
            <label class="block text-sm sm:text-base font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                Búsqueda rápida
            </label>

            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-lg">
                    🔍
                </span>

                <input
                    type="text"
                    wire:model.live.debounce.500ms="search"
                    placeholder="Lote, proveedor..."
                    class="w-full pl-10 pr-4 py-2.5 text-sm sm:text-base rounded-2xl
                           bg-white/80 dark:bg-slate-900/60
                           border border-white/60 dark:border-slate-700/70
                           text-slate-900 dark:text-slate-100
                           placeholder:text-slate-400 dark:placeholder:text-slate-500
                           shadow-md shadow-slate-900/10 dark:shadow-xl dark:shadow-slate-950/60
                           focus:outline-none focus:ring-2 focus:ring-blue-500/70 focus:border-blue-500/70
                           backdrop-blur-xl"
                >
            </div>
        </div>
    </div>

    {{-- FILTROS (igual que inventario listo) --}}
    <div class="rounded-2xl
                bg-white/80 dark:bg-slate-950/70
                border border-slate-200/80 dark:border-white/10
                backdrop-blur-xl dark:backdrop-blur-2xl
                shadow-md shadow-slate-900/10
                dark:shadow-lg dark:shadow-slate-900/30
                transition-all duration-300
                hover:-translate-y-1
                hover:shadow-lg hover:shadow-indigo-500/20
                dark:hover:shadow-2xl dark:hover:shadow-indigo-500/25
                hover:border-[#3B82F6]/70 dark:hover:border-indigo-400/50"
    >
        <div class="px-5 py-4 border-b border-slate-200/60 dark:border-slate-800/80 flex items-center justify-between">
            <h3 class="text-base sm:text-lg font-semibold text-slate-900 dark:text-slate-100">
                Filtros
            </h3>

            <p class="hidden sm:block text-sm sm:text-base text-slate-600 dark:text-slate-300">
                Mostrando
                <span class="font-bold text-slate-900 dark:text-slate-50">{{ $lotes->total() }}</span>
                registro(s)
                @if($search)
                    para “<span class="font-semibold">{{ $search }}</span>”
                @endif
            </p>
        </div>

        <div class="px-5 py-4 grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">

            {{-- Proveedor --}}
            <div class="flex flex-col gap-1.5">
                <label class="text-sm sm:text-base font-semibold text-slate-700 dark:text-slate-200">
                    Proveedor
                </label>
                <select
                    wire:model.live="filtroProveedor"
                    class="w-full rounded-2xl bg-white/90 dark:bg-slate-900/70
                           border border-white/60 dark:border-slate-600/70
                           text-sm sm:text-base text-slate-900 dark:text-slate-100
                           focus:outline-none focus:ring-2 focus:ring-blue-500/70"
                >
                    <option value="todos">Todos los proveedores</option>
                    @foreach ($proveedores as $prov)
                        <option value="{{ $prov->id }}">
                            {{ $prov->nombre_empresa }}
                            @if($prov->abreviacion)
                                ({{ $prov->abreviacion }})
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Por página --}}
            <div class="flex flex-col gap-1.5">
                <label class="text-sm sm:text-base font-semibold text-slate-700 dark:text-slate-200">
                    Resultados
                </label>
                <select
                    wire:model.live="perPage"
                    class="w-full rounded-2xl bg-white/90 dark:bg-slate-900/70
                           border border-white/60 dark:border-slate-600/70
                           text-sm sm:text-base text-slate-900 dark:text-slate-100
                           focus:outline-none focus:ring-2 focus:ring-blue-500/70"
                >
                    <option value="10">10 por página</option>
                    <option value="20">20 por página</option>
                    <option value="50">50 por página</option>
                </select>
            </div>

        </div>
    </div>

    {{-- TABLA LOTES (estilo inventario listo) --}}
    <div class="rounded-2xl
                bg-white/80 dark:bg-slate-950/80
                border border-slate-200/80 dark:border-white/10
                backdrop-blur-xl dark:backdrop-blur-2xl
                shadow-md shadow-slate-900/10
                dark:shadow-lg dark:shadow-slate-900/30
                overflow-hidden
                transition-all duration-300
                hover:-translate-y-1
                hover:shadow-lg hover:shadow-indigo-500/20
                dark:hover:shadow-2xl dark:hover:shadow-indigo-500/25
                hover:border-[#3B82F6]/70 dark:hover:border-indigo-400/50"
    >
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm sm:text-base text-left">

                <thead class="bg-slate-100 border-b border-slate-200 dark:bg-slate-950/90 dark:border-slate-800/80">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">Lote</th>
                        <th class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">Proveedor</th>
                        <th class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">Fecha llegada</th>
                        <th class="px-4 py-3 font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap text-right">Acciones</th>
                    </tr>
                </thead>

                <tbody>
                @forelse ($lotes as $lote)
                    <tr class="border-b border-slate-200 dark:border-slate-800/80 transition-colors {{ $lote->estatus === 'PENDIENTE_ENTREGA' ? 'bg-slate-50 dark:bg-slate-900/50 opacity-80' : 'hover:bg-white/60 dark:hover:bg-slate-800/60' }}">

                        <td class="px-4 py-3 align-top">
                            <span class="font-semibold text-sm sm:text-base {{ $lote->estatus === 'PENDIENTE_ENTREGA' ? 'text-slate-500 dark:text-slate-400' : 'text-slate-900 dark:text-slate-50' }}">
                                {{ $lote->nombre_lote ?? ('Lote #' . $lote->id) }}
                                @if($lote->estatus === 'PENDIENTE_ENTREGA')
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                                        Pendiente de Entrega
                                    </span>
                                @endif
                                @if(\App\Services\LoteAjusteService::tieneAjustes($lote->compraInventario?->notas))
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-[#FF9521]/15 text-[#FF9521] border border-[#FF9521]/30" title="Este lote tuvo ajuste de cantidades; la Orden de Compra original conserva su monto y nota de auditoría.">
                                        Ajustado
                                    </span>
                                @endif
                            </span>
                            <div class="text-xs sm:text-sm text-slate-400">
                                ID: {{ $lote->id }}
                            </div>
                        </td>

                        <td class="px-4 py-3 align-top">
                            <span class="text-sm sm:text-base {{ $lote->estatus === 'PENDIENTE_ENTREGA' ? 'text-slate-500' : 'text-slate-900 dark:text-slate-100' }}">
                                {{ $lote->proveedor->nombre_empresa ?? '—' }}
                            </span>
                            @if($lote->proveedor?->abreviacion)
                                <div class="text-xs sm:text-sm text-slate-400">
                                    {{ $lote->proveedor->abreviacion }}
                                </div>
                            @endif
                        </td>

                        <td class="px-4 py-3 align-top whitespace-nowrap">
                            @if($lote->fecha_llegada)
                                <span class="text-sm sm:text-base {{ $lote->estatus === 'PENDIENTE_ENTREGA' ? 'text-slate-500' : 'text-slate-900 dark:text-slate-50' }}">
                                    {{ \Carbon\Carbon::parse($lote->fecha_llegada)->format('d/m/Y') }}
                                </span>
                            @else
                                <span class="text-sm sm:text-base text-slate-400">—</span>
                            @endif
                        </td>

                        <td class="px-4 py-3 align-top text-right">
                            <div class="inline-flex items-center gap-2">
                                @if($lote->estatus === 'PENDIENTE_ENTREGA')
                                    <span class="inline-flex items-center gap-1 px-3 py-1 text-[11px] font-medium rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400 border border-amber-200 dark:border-amber-800/50">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        Se recibe desde Órdenes de Compra
                                    </span>
                                @else
                                    @if($puedeAjustarLote && ($lote->modelos_recibidos_count ?? 0) > 0)
                                        <button
                                            type="button"
                                            title="Ajustar cantidades del lote"
                                            wire:click="$dispatch('abrir-modal-ajustar-lote', { loteId: {{ $lote->id }} })"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-xl
                                                   bg-[#FF9521] hover:bg-[#e88416] text-slate-950 shadow transition-all"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            <span>Ajustar Lote</span>
                                        </button>
                                    @endif
                                    <a
                                      href="{{ route('preparacion.lotes.ver', $lote->id) }}"
                                      title="Ver lote"
                                      class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-xl
                                             bg-emerald-600 hover:bg-emerald-500 text-white shadow transition-all"
                                  >
                                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                      <span>Ver Lote</span>
                                  </a>
                                @endif
                                
                                @if(!$lote->compra_inventario_id)
<button
                                    type="button"
                                    title="Eliminar lote"
                                    wire:click="abrirModalEliminarLote({{ $lote->id }})"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-xl
                                           bg-red-600 hover:bg-red-500 text-white shadow transition-all"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    <span>Eliminar</span>
                                </button>
@endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-sm sm:text-lg text-slate-400 dark:text-slate-500">
                            No se encontraron lotes con los filtros actuales.
                        </td>
                    </tr>
                @endforelse
                </tbody>

            </table>
        </div>

        <div class="border-t border-slate-200 dark:border-slate-800/80 px-4 py-3 bg-white/80 dark:bg-slate-950/40">
            {{ $lotes->links() }}
        </div>
    </div>

    {{-- MODAL ELIMINAR LOTE --}}
    @if($modalEliminarLote)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/70 backdrop-blur-sm" wire:click="cerrarModalEliminarLote"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-slate-900 border border-slate-700 p-6 shadow-2xl">

                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-full bg-red-500/20 flex items-center justify-center text-red-400 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-white">Eliminar lote</h3>
                        <p class="text-xs text-slate-400">Esta acción no se puede deshacer</p>
                    </div>
                </div>

                <p class="text-sm text-slate-300">
                    ¿Confirmas eliminar el lote
                    <strong class="text-white">"{{ $loteEliminarNombre }}"</strong>
                    y todas sus líneas de modelos?
                </p>
                <p class="mt-2 text-xs text-slate-400">
                    Si el lote tiene equipos activos registrados, la eliminación será bloqueada automáticamente.
                </p>

                @if($loteEliminarEquiposPapelera > 0)
                    <div class="mt-4 p-3 rounded-xl bg-orange-500/10 border border-orange-500/20 text-orange-400 text-sm">
                        <div class="flex items-start gap-2">
                            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <div>
                                <strong class="block font-semibold">Atención</strong>
                                Tienes {{ $loteEliminarEquiposPapelera }} equipo(s) en la papelera de este lote. Al eliminar el lote, estos también se eliminarán completamente de la base de datos.
                            </div>
                        </div>
                    </div>
                @endif

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        wire:click="cerrarModalEliminarLote"
                        class="px-4 py-2 rounded-xl bg-slate-700 hover:bg-slate-600 text-white text-sm font-medium transition-colors"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        wire:click="confirmarEliminarLote"
                        wire:loading.attr="disabled"
                        wire:target="confirmarEliminarLote"
                        class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white text-sm font-semibold shadow-lg shadow-red-900/20 transition-all disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="confirmarEliminarLote">Sí, eliminar</span>
                        <span wire:loading wire:target="confirmarEliminarLote">Eliminando…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if($puedeAjustarLote)
        <livewire:preparacion.lotes.modal-ajustar-lote />
    @endif

</div>

        </div>

    </div>
</x-tb-background>
</div>
