<div>
<x-tb-background>
    <div class="relative z-10 w-full px-4 sm:px-6 lg:px-8 pt-6 pb-12 space-y-6">

        <x-toast />

        {{-- Topbar --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <x-topbar
                title="Papelera de Equipos"
                chip="Inventario · Papelera"
                description="Restaura equipos eliminados por error o elimínalos definitivamente para liberar su número de serie y espacio en base de datos."
            />
            <div>
                <a href="{{ route('inventario.gestion') }}"
                   class="inline-flex items-center px-4 py-2 text-xs font-semibold rounded-xl bg-white/80 dark:bg-slate-900/80 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition shadow-sm">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Volver a Gestión
                </a>
            </div>
        </div>

        {{-- Tarjetas de Estadísticas --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-slate-900/90 border border-slate-700/80 px-4 py-3.5 shadow-2xl">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">En papelera</p>
                <p class="mt-1.5 text-2xl font-black text-white">{{ $stats['total'] }}</p>
            </div>
            <div class="rounded-2xl bg-slate-900/90 border border-slate-700/80 px-4 py-3.5 shadow-2xl">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Con serie ocupada</p>
                <p class="mt-1.5 text-2xl font-black text-[#FF9521]">{{ $stats['con_serie'] }}</p>
            </div>
            <div class="rounded-2xl bg-slate-900/90 border border-slate-700/80 px-4 py-3.5 shadow-2xl">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Por purgar (&ge; 23 días)</p>
                <p class="mt-1.5 text-2xl font-black text-amber-400">{{ $stats['proximos_vencer'] }}</p>
            </div>
            <div class="rounded-2xl bg-slate-900/90 border border-slate-700/80 px-4 py-3.5 shadow-2xl">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Vencidos (&ge; 30 días)</p>
                <p class="mt-1.5 text-2xl font-black text-rose-400">{{ $stats['vencidos_30d'] }}</p>
            </div>
        </div>

        {{-- Barra de Filtros y Acciones --}}
        <div class="rounded-2xl bg-slate-900/90 border border-slate-700/80 p-4 shadow-2xl space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-5">
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Buscar equipo</label>
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Número de serie, marca, modelo, código o ID..."
                           class="w-full rounded-xl bg-slate-950/70 border border-slate-700 text-sm text-white placeholder-slate-500 px-3.5 py-2 focus:border-[#FF9521] focus:ring-1 focus:ring-[#FF9521] outline-none">
                </div>

                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Filtrar por lote</label>
                    <select wire:model.live="filtroLote"
                            class="w-full rounded-xl bg-slate-950/70 border border-slate-700 text-sm text-white px-3 py-2 focus:border-[#FF9521] focus:ring-1 focus:ring-[#FF9521] outline-none">
                        <option value="todos">Todos los lotes</option>
                        @foreach($lotes as $l)
                            <option value="{{ $l->id }}">{{ $l->nombre_lote ?: 'Lote #'.$l->id }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3 flex items-center justify-end gap-2">
                    <select wire:model.live="perPage"
                            class="rounded-xl bg-slate-950/70 border border-slate-700 text-xs text-white px-2.5 py-2 focus:border-[#FF9521] focus:ring-1 focus:ring-[#FF9521] outline-none">
                        <option value="25">25 / pág.</option>
                        <option value="50">50 / pág.</option>
                        <option value="100">100 / pág.</option>
                    </select>

                    <button type="button"
                            wire:click="abrirModalVaciarPapelera"
                            {{ $stats['total'] === 0 ? 'disabled' : '' }}
                            class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition shadow-lg
                                {{ $stats['total'] > 0
                                    ? 'bg-rose-600 hover:bg-rose-500 text-white shadow-rose-600/30'
                                    : 'bg-slate-800 text-slate-500 cursor-not-allowed opacity-60' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Vaciar todo
                    </button>
                </div>
            </div>

            {{-- Barra de Selección Masiva --}}
            @if(count($selected) > 0)
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-3 border-t border-slate-700/80">
                    <div class="flex items-center gap-3 text-xs sm:text-sm">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#FF9521] animate-pulse"></span>
                        <span class="font-semibold text-[#FF9521]">{{ count($selected) }} equipo(s) seleccionado(s)</span>
                        <button type="button" wire:click="resetSelection"
                                class="text-xs text-slate-400 hover:text-white underline">
                            Limpiar selección
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                wire:click="abrirModalRestaurar()"
                                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white shadow-md shadow-emerald-600/30 transition">
                            Restaurar seleccionados
                        </button>
                        <button type="button"
                                wire:click="abrirModalEliminarSeleccion"
                                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-bold bg-rose-600 hover:bg-rose-500 text-white shadow-md shadow-rose-600/30 transition">
                            Eliminar definitivamente
                        </button>
                    </div>
                </div>
            @endif
        </div>

        {{-- Tabla de Equipos en Papelera --}}
        <div class="rounded-2xl bg-slate-900/90 border border-slate-700/80 shadow-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-sm">
                    <thead class="bg-slate-950/70 text-xs font-bold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3 text-left w-10">
                                <input type="checkbox"
                                       wire:model.live="selectPage"
                                       class="rounded border-slate-600 bg-slate-800 text-[#FF9521] focus:ring-[#FF9521]">
                            </th>
                            <th class="px-4 py-3 text-left">Equipo / Serie</th>
                            <th class="px-4 py-3 text-left">Lote / Proveedor</th>
                            <th class="px-4 py-3 text-left">Enviado a papelera</th>
                            <th class="px-4 py-3 text-left">Motivo</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80 text-slate-200">
                        @forelse($equipos as $equipo)
                            @php
                                $aud = $auditorias->get($equipo->id);
                                $quien = $aud && $aud->user_id ? $usuariosMap->get($aud->user_id) : null;
                                $diasEnPapelera = $equipo->deleted_at ? (int) $equipo->deleted_at->diffInDays(now()) : 0;
                                $diasRestantes = max(0, 30 - $diasEnPapelera);
                            @endphp
                            <tr wire:key="trash-eq-{{ $equipo->id }}" class="hover:bg-slate-800/40 transition">
                                <td class="px-4 py-3.5 align-top">
                                    <input type="checkbox"
                                           wire:model.live="selected"
                                           value="{{ $equipo->id }}"
                                           class="rounded border-slate-600 bg-slate-800 text-[#FF9521] focus:ring-[#FF9521]">
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-bold text-white">
                                        {{ trim(($equipo->marca ?? '') . ' ' . ($equipo->modelo ?? '')) ?: 'Equipo #'.$equipo->id }}
                                    </div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs">
                                        @if($equipo->tieneNumeroSerie())
                                            <span class="font-mono font-semibold text-[#FF9521] bg-[#FF9521]/10 border border-[#FF9521]/30 px-2 py-0.5 rounded-md">
                                                S/N: {{ $equipo->numero_serie }}
                                            </span>
                                        @else
                                            <span class="font-mono text-slate-400 bg-slate-800 px-2 py-0.5 rounded-md">
                                                Sin serie (ID #{{ $equipo->id }})
                                            </span>
                                        @endif
                                        @if($equipo->tipo_equipo)
                                            <span class="text-slate-400">{{ $equipo->tipo_equipo }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-top text-xs">
                                    <div class="font-semibold text-slate-200">
                                        {{ $equipo->loteModelo?->lote?->nombre_lote ?? 'Sin lote' }}
                                    </div>
                                    <div class="text-slate-400">
                                        {{ $equipo->loteModelo?->lote?->proveedor?->abreviacion ?? $equipo->loteModelo?->lote?->proveedor?->nombre_empresa ?? '--' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-top text-xs">
                                    <div class="font-medium text-slate-200">
                                        {{ $equipo->deleted_at?->format('d/m/Y H:i') }}
                                    </div>
                                    <div class="text-slate-400">
                                        @if($quien)
                                            por {{ trim($quien->nombre . ' ' . $quien->apellido_paterno) }}
                                        @else
                                            Eliminación interna
                                        @endif
                                    </div>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-semibold
                                        {{ $diasRestantes === 0 ? 'bg-rose-500/20 text-rose-300' : ($diasRestantes <= 7 ? 'bg-amber-500/20 text-amber-300' : 'bg-slate-800 text-slate-400') }}">
                                        {{ $diasRestantes === 0 ? 'Listo para purga automática' : "Quedan {$diasRestantes} día(s)" }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 align-top text-xs text-slate-300 max-w-xs">
                                    <p class="line-clamp-2" title="{{ $aud?->motivo }}">
                                        {{ $aud?->motivo ?: 'Sin motivo registrado' }}
                                    </p>
                                </td>
                                <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                wire:click="verDetalle({{ $equipo->id }})"
                                                title="Ver detalles"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                                            Ver
                                        </button>
                                        <button type="button"
                                                wire:click="abrirModalRestaurar({{ $equipo->id }})"
                                                title="Restaurar equipo a Preparación"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600/20 hover:bg-emerald-600/35 text-emerald-300 border border-emerald-500/40 transition">
                                            Restaurar
                                        </button>
                                        <button type="button"
                                                wire:click="abrirModalEliminarIndividual({{ $equipo->id }})"
                                                title="Eliminar definitivamente de la base de datos"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600/35 text-rose-300 border border-rose-500/40 transition">
                                            Eliminar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <svg class="w-10 h-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        <p class="font-semibold text-slate-300">La papelera está vacía</p>
                                        <p class="text-xs text-slate-500">No hay equipos eliminados coincidiendo con los filtros actuales.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($equipos->hasPages())
                <div class="px-4 py-3 border-t border-slate-800">
                    {{ $equipos->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- MODAL DETALLE DEL EQUIPO EN PAPELERA --}}
    @if($equipoDetalle)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm" wire:click="cerrarDetalle"></div>
            <div class="relative w-full max-w-2xl rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl overflow-hidden text-slate-200">
                <div class="px-6 py-4 border-b border-slate-700 flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#FF9521]">Inspección en Papelera</span>
                        <h3 class="text-lg font-black text-white">
                            {{ trim(($equipoDetalle->marca ?? '') . ' ' . ($equipoDetalle->modelo ?? '')) }}
                        </h3>
                    </div>
                    <button type="button" wire:click="cerrarDetalle" class="text-slate-400 hover:text-white">✕</button>
                </div>

                <div class="p-6 space-y-4 text-sm max-h-[70vh] overflow-y-auto">
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-slate-400 block">Número de Serie</span>
                            <span class="font-mono font-bold text-[#FF9521]">{{ $equipoDetalle->numero_serie ?: 'Sin serie' }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-slate-400 block">Estatus previo</span>
                            <span class="font-bold text-white">{{ $equipoDetalle->estatus_ciclo }} / {{ $equipoDetalle->estatus_area }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-slate-400 block">Lote</span>
                            <span class="font-semibold text-white">{{ $equipoDetalle->loteModelo?->lote?->nombre_lote ?? 'Sin lote' }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800">
                            <span class="text-slate-400 block">Eliminado el</span>
                            <span class="font-semibold text-white">{{ $equipoDetalle->deleted_at?->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>

                    @if($auditoriaPapeleraDetalle)
                        <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs space-y-1">
                            <span class="font-bold text-[#FF9521] uppercase tracking-wider">Motivo de envío a papelera</span>
                            <p class="text-slate-200">{{ $auditoriaPapeleraDetalle->motivo ?: 'Sin motivo registrado' }}</p>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-2 text-xs text-slate-300 bg-slate-950/50 border border-slate-800 rounded-xl p-4">
                        <div><span class="text-slate-500">Procesador:</span> {{ $equipoDetalle->procesador_modelo ?: '--' }}</div>
                        <div><span class="text-slate-500">RAM:</span> {{ $equipoDetalle->ram_total ?: '--' }}</div>
                        <div><span class="text-slate-500">Almacenamiento:</span> {{ $equipoDetalle->almacenamiento_principal_capacidad ?: '--' }}</div>
                        <div><span class="text-slate-500">Sistema Op.:</span> {{ $equipoDetalle->sistema_operativo ?: '--' }}</div>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-slate-700 bg-slate-950/50 flex justify-end gap-2">
                    <button type="button" wire:click="cerrarDetalle"
                            class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL CONFIRMAR RESTAURACIÓN --}}
    @if($modalRestaurar)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm" wire:click="cerrarModalRestaurar"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl p-6 space-y-4 text-slate-200">
                <h3 class="text-lg font-black text-white">Restaurar de Papelera</h3>
                <p class="text-sm text-slate-300">
                    @if($esRestaurarMasivo)
                        Se restaurarán <strong class="text-emerald-400">{{ count($selected) }} equipo(s)</strong> hacia el Almacén de Preparación con estatus <span class="font-mono text-white">SIN_ASIGNAR</span> para que puedan volver a trabajarse.
                    @else
                        Este equipo volverá al Almacén de Preparación con estatus <span class="font-mono text-white">SIN_ASIGNAR</span> para poder asignarse nuevamente.
                    @endif
                </p>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="cerrarModalRestaurar"
                            class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700">
                        Cancelar
                    </button>
                    <button type="button" wire:click="confirmarRestaurar"
                            wire:loading.attr="disabled"
                            class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-600/30">
                        Confirmar Restauración
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL CONFIRMAR ELIMINACIÓN DEFINITIVA --}}
    @if($modalEliminarDefinitivo)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm" wire:click="cerrarModalEliminarDefinitivo"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl p-6 space-y-4 text-slate-200">
                <div class="flex items-center gap-2 text-rose-400">
                    <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <h3 class="text-lg font-black text-white">Eliminación Definitiva</h3>
                </div>

                <p class="text-sm text-slate-300">
                    @if($modoEliminacion === 'vaciar')
                        Vas a eliminar definitivamente <strong class="text-rose-400">todos los equipos en papelera ({{ $stats['total'] }})</strong>. Se guardará respaldo forense en auditoría y se liberarán los números de serie y espacio en BD.
                    @elseif($modoEliminacion === 'seleccion')
                        Vas a eliminar definitivamente <strong class="text-rose-400">{{ count($selected) }} equipo(s) seleccionado(s)</strong>. Esta acción es irreversible y liberará sus números de serie.
                    @else
                        Vas a eliminar definitivamente este equipo de la base de datos. Esta acción es irreversible y liberará su número de serie.
                    @endif
                </p>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">
                        Motivo <span class="text-rose-400">*</span>
                    </label>
                    <input type="text"
                           wire:model="motivoDefinitivo"
                           placeholder="Ej. Reutilizar número de serie por captura incorrecta..."
                           class="w-full rounded-xl bg-slate-950/70 border border-slate-700 text-sm text-white px-3 py-2 focus:border-[#FF9521] focus:ring-1 focus:ring-[#FF9521] outline-none">
                    @error('motivoDefinitivo')
                        <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="cerrarModalEliminarDefinitivo"
                            class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700">
                        Cancelar
                    </button>
                    <button type="button" wire:click="confirmarEliminarDefinitivo"
                            wire:loading.attr="disabled"
                            class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-500 text-white shadow-lg shadow-rose-600/30">
                        Eliminar para siempre
                    </button>
                </div>
            </div>
        </div>
    @endif

</x-tb-background>
</div>
