<div>
    @if($abierto)
        <div class="fixed inset-0 z-[110] flex items-center justify-center p-4 overflow-y-auto">
            <div class="fixed inset-0 bg-black/75 backdrop-blur-sm" wire:click="cerrar"></div>

            <div class="relative w-full max-w-3xl rounded-2xl bg-slate-900 border border-slate-700 shadow-2xl overflow-hidden my-8">
                {{-- Cabecera --}}
                <div class="px-6 py-4 border-b border-slate-800 flex items-start justify-between gap-4 bg-slate-950/60">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-[#FF9521]/15 border border-[#FF9521]/30 flex items-center justify-center text-[#FF9521] shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-lg font-bold text-white">Ajustar cantidades del lote</h3>
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold font-mono bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ $ocFolio }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">
                                {{ $loteNombre }} · Solo permite subir o bajar cantidades en los modelos existentes.
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        wire:click="cerrar"
                        class="text-slate-400 hover:text-white transition-colors p-1 rounded-lg hover:bg-slate-800"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Contenido --}}
                <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">

                    {{-- Aviso financiero --}}
                    <div class="p-3.5 rounded-xl bg-[#FF9521]/10 border border-[#FF9521]/30 text-xs text-amber-200 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-[#FF9521] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <strong class="text-[#FF9521] font-semibold">La Orden de Compra no se modifica.</strong>
                            El ajuste monetario se refleja únicamente en el valor del lote y se guardará una nota automática en la orden de compra indicando el cambio y su motivo.
                        </div>
                    </div>

                    @if($errorMensaje)
                        <div class="p-3.5 rounded-xl bg-red-500/15 border border-red-500/40 text-red-300 text-xs font-medium">
                            {{ $errorMensaje }}
                        </div>
                    @endif

                    {{-- Tabla de modelos existentes --}}
                    <div class="rounded-xl border border-slate-700/80 overflow-hidden bg-slate-950/50">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="border-b border-slate-800 bg-slate-950/80 text-[11px] uppercase tracking-wider text-slate-400">
                                        <th class="px-4 py-3 text-left">Modelo del lote</th>
                                        <th class="px-3 py-3 text-right">Costo unit.</th>
                                        <th class="px-3 py-3 text-center">Actual</th>
                                        <th class="px-3 py-3 text-center">Nueva cant.</th>
                                        <th class="px-4 py-3 text-right">Ajuste monetario</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800/80">
                                    @foreach($modelos as $m)
                                        @php
                                            $mId = $m['id'];
                                            $actual = (int) $m['cantidad_actual'];
                                            $nueva = max(0, (int) ($cantidades[$mId] ?? $actual));
                                            $minimo = (int) $m['cantidad_minima'];
                                            $precio = (float) $m['valor_unitario'];
                                            $delta = $nueva - $actual;
                                            $deltaMonto = round($delta * $precio, 2);
                                            $nuevoSubtotal = round($nueva * $precio, 2);

                                            $excedenteFisico = $delta < 0 ? max(0, (int) $m['equipos_registrados'] - $nueva) : 0;
                                            $tocaraConSerie = $excedenteFisico > (int) $m['removibles_sin_serie'];
                                        @endphp
                                        <tr wire:key="ajuste-modelo-{{ $mId }}" class="hover:bg-slate-800/40 transition-colors">
                                            <td class="px-4 py-3.5 align-top">
                                                <div class="font-semibold text-white">
                                                    {{ $m['marca'] }} {{ $m['modelo'] }}
                                                </div>
                                                <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px]">
                                                    <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700">
                                                        Mín. protegido: <strong class="text-white">{{ $minimo }}</strong>
                                                    </span>
                                                    @if($m['removibles_sin_serie'] > 0)
                                                        <span class="text-slate-400">
                                                            Sin serie libres: {{ $m['removibles_sin_serie'] }}
                                                        </span>
                                                    @endif
                                                    @if($m['removibles_con_serie'] > 0)
                                                        <span class="text-slate-400">
                                                            Con serie libres: {{ $m['removibles_con_serie'] }}
                                                        </span>
                                                    @endif
                                                </div>
                                                @if($tocaraConSerie)
                                                    <div class="mt-1.5 text-[11px] text-amber-400">
                                                        Se retirarán {{ $excedenteFisico - (int) $m['removibles_sin_serie'] }} unidad(es) libres (SIN_ASIGNAR) que ya tenían serie capturada.
                                                    </div>
                                                @endif
                                            </td>

                                            <td class="px-3 py-3.5 align-top text-right font-mono text-xs text-slate-300 whitespace-nowrap">
                                                ${{ number_format($precio, 2) }}
                                                <div class="text-[10px] text-slate-500">{{ $moneda }}</div>
                                            </td>

                                            <td class="px-3 py-3.5 align-top text-center font-bold text-slate-300">
                                                {{ $actual }}
                                            </td>

                                            <td class="px-3 py-3.5 align-top">
                                                <div class="inline-flex items-center justify-center gap-1.5 w-full">
                                                    <button
                                                        type="button"
                                                        wire:click="decrementar({{ $mId }})"
                                                        @disabled($nueva <= $minimo)
                                                        class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white font-bold flex items-center justify-center transition disabled:opacity-35 disabled:cursor-not-allowed"
                                                        title="Reducir 1 unidad"
                                                    >−</button>

                                                    <input
                                                        type="number"
                                                        min="{{ $minimo }}"
                                                        step="1"
                                                        wire:model.live="cantidades.{{ $mId }}"
                                                        class="w-16 text-center rounded-lg bg-slate-950 border border-slate-700 text-white font-bold text-sm py-1 focus:outline-none focus:ring-2 focus:ring-[#FF9521] focus:border-[#FF9521]"
                                                    />

                                                    <button
                                                        type="button"
                                                        wire:click="incrementar({{ $mId }})"
                                                        class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white font-bold flex items-center justify-center transition"
                                                        title="Agregar 1 unidad"
                                                    >+</button>
                                                </div>
                                                @if($delta !== 0)
                                                    <div class="text-center mt-1 text-[11px] font-bold {{ $delta > 0 ? 'text-emerald-400' : 'text-amber-400' }}">
                                                        {{ $delta > 0 ? '+' . $delta : $delta }} uds
                                                    </div>
                                                @endif
                                            </td>

                                            <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                                <div class="font-mono text-xs font-bold text-white">
                                                    ${{ number_format($nuevoSubtotal, 2) }}
                                                </div>
                                                @if($delta !== 0)
                                                    <div class="font-mono text-[11px] font-bold mt-0.5 {{ $deltaMonto >= 0 ? 'text-emerald-400' : 'text-amber-400' }}">
                                                        {{ $deltaMonto >= 0 ? '+' : '-' }}${{ number_format(abs($deltaMonto), 2) }}
                                                    </div>
                                                @else
                                                    <div class="text-[11px] text-slate-500 mt-0.5">Sin cambio</div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Resumen monetario en vivo --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800">
                            <span class="text-[11px] uppercase tracking-wider text-slate-400 block">Valor anterior del lote</span>
                            <div class="mt-1 text-base font-black font-mono text-slate-200">
                                ${{ number_format($totalAnterior, 2) }} <span class="text-xs font-semibold text-slate-500">{{ $moneda }}</span>
                            </div>
                            <span class="text-[11px] text-slate-500">{{ $unidadesAntes }} unidades</span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800">
                            <span class="text-[11px] uppercase tracking-wider text-slate-400 block">Nuevo valor del lote</span>
                            <div class="mt-1 text-base font-black font-mono text-white">
                                ${{ number_format($totalNuevo, 2) }} <span class="text-xs font-semibold text-slate-400">{{ $moneda }}</span>
                            </div>
                            <span class="text-[11px] text-slate-400">{{ $unidadesDespues }} unidades</span>
                        </div>

                        <div class="p-3.5 rounded-xl border {{ $diferenciaMonetaria > 0 ? 'bg-emerald-500/10 border-emerald-500/30' : ($diferenciaMonetaria < 0 ? 'bg-[#FF9521]/10 border-[#FF9521]/35' : 'bg-slate-950/70 border-slate-800') }}">
                            <span class="text-[11px] uppercase tracking-wider text-slate-400 block">Ajuste monetario neto</span>
                            <div class="mt-1 text-base font-black font-mono {{ $diferenciaMonetaria > 0 ? 'text-emerald-400' : ($diferenciaMonetaria < 0 ? 'text-[#FF9521]' : 'text-slate-400') }}">
                                {{ $diferenciaMonetaria >= 0 ? '+' : '-' }}${{ number_format(abs($diferenciaMonetaria), 2) }} <span class="text-xs font-semibold">{{ $moneda }}</span>
                            </div>
                            <span class="text-[11px] text-slate-400">
                                {{ ($unidadesDespues - $unidadesAntes) >= 0 ? '+' : '' }}{{ $unidadesDespues - $unidadesAntes }} unidades netas
                            </span>
                        </div>
                    </div>

                    {{-- Motivo obligatorio --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                            Motivo del ajuste <span class="text-[#FF9521]">*</span>
                        </label>
                        <textarea
                            wire:model="motivo"
                            rows="2"
                            maxlength="500"
                            placeholder="Ej. Llegaron 2 unidades menos del proveedor / se entregaron 2 unidades adicionales en físico..."
                            class="w-full rounded-xl bg-slate-950 border border-slate-700 text-sm text-white placeholder:text-slate-500 px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#FF9521] focus:border-[#FF9521]"
                        ></textarea>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Este motivo quedará registrado en la nota de la Orden de Compra y en la ficha del lote.
                        </p>
                    </div>
                </div>

                {{-- Pie --}}
                <div class="px-6 py-4 border-t border-slate-800 bg-slate-950/60 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        wire:click="cerrar"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-sm font-medium transition-colors"
                    >
                        Cancelar
                    </button>

                    <button
                        type="button"
                        wire:click="guardar"
                        wire:loading.attr="disabled"
                        wire:target="guardar"
                        @disabled(! $hayCambios)
                        class="px-5 py-2 rounded-xl bg-[#FF9521] hover:bg-[#e88416] text-slate-950 text-sm font-bold shadow-lg shadow-[#FF9521]/20 transition-all disabled:opacity-45 disabled:cursor-not-allowed"
                    >
                        <span wire:loading.remove wire:target="guardar">Guardar ajuste de lote</span>
                        <span wire:loading wire:target="guardar">Guardando ajuste…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
