<?php

namespace App\Livewire\Preparacion\Lotes;

use App\Models\Lote;
use App\Services\LoteAjusteService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class ModalAjustarLote extends Component
{
    public bool $abierto = false;

    public ?int $loteId = null;

    public string $loteNombre = '';

    public string $ocFolio = '';

    public bool $tieneOC = false;

    public string $moneda = 'MXN';

    public array $modelos = [];

    public array $cantidades = [];

    public string $motivo = '';

    public ?string $errorMensaje = null;

    #[On('abrir-modal-ajustar-lote')]
    public function abrir(int $loteId): void
    {
        abort_unless(LoteAjusteService::puedeAjustar(Auth::user()), 403, 'Solo el Gerente de Preparación puede ajustar lotes.');

        $lote = Lote::with(['modelosRecibidos.catalogoEquipo', 'compraInventario.items'])->findOrFail($loteId);

        if (in_array($lote->estatus, ['PENDIENTE_ENTREGA', 'VENTAS_DIRECTO'], true)) {
            $this->dispatch('toast', type: 'error', message: 'Este lote no admite ajustes de cantidad en Preparación.');

            return;
        }

        $service = app(LoteAjusteService::class);
        $resumen = $service->obtenerResumenParaAjuste($lote);

        if (empty($resumen)) {
            $this->dispatch('toast', type: 'error', message: 'Este lote no tiene modelos de equipos registrados para ajustar.');

            return;
        }

        $this->loteId = $lote->id;
        $this->loteNombre = $lote->nombre_lote ?: ('Lote #'.$lote->id);
        $this->tieneOC = (bool) $lote->compraInventario;
        $this->ocFolio = $lote->compraInventario
            ? ($lote->compraInventario->folio ?: ('OC-'.str_pad((string) $lote->compra_inventario_id, 4, '0', STR_PAD_LEFT)))
            : 'Ingreso Directo';
        $this->moneda = $lote->compraInventario?->moneda ?: 'MXN';
        $this->modelos = $resumen;
        $this->cantidades = [];

        foreach ($resumen as $m) {
            $this->cantidades[$m['id']] = (int) $m['cantidad_actual'];
        }

        $this->motivo = '';
        $this->errorMensaje = null;
        $this->abierto = true;
    }

    public function incrementar(int $loteModeloId): void
    {
        if (! isset($this->cantidades[$loteModeloId])) {
            return;
        }

        $this->cantidades[$loteModeloId] = max(0, (int) $this->cantidades[$loteModeloId]) + 1;
        $this->errorMensaje = null;
    }

    public function decrementar(int $loteModeloId): void
    {
        if (! isset($this->cantidades[$loteModeloId])) {
            return;
        }

        $modelo = collect($this->modelos)->firstWhere('id', $loteModeloId);
        $minimo = (int) ($modelo['cantidad_minima'] ?? 0);
        $actual = (int) $this->cantidades[$loteModeloId];

        $this->cantidades[$loteModeloId] = max($minimo, $actual - 1);
        $this->errorMensaje = null;
    }

    public function cerrar(): void
    {
        $this->reset([
            'abierto',
            'loteId',
            'loteNombre',
            'ocFolio',
            'tieneOC',
            'moneda',
            'modelos',
            'cantidades',
            'motivo',
            'errorMensaje',
        ]);
    }

    public function guardar(): void
    {
        abort_unless(LoteAjusteService::puedeAjustar(Auth::user()), 403, 'Solo el Gerente de Preparación puede ajustar lotes.');

        $this->errorMensaje = null;

        if (! $this->loteId) {
            return;
        }

        $motivoLimpio = trim($this->motivo);
        if (mb_strlen($motivoLimpio) < 5) {
            $this->errorMensaje = 'Escribe el motivo del ajuste (mínimo 5 caracteres) para la nota de auditoría.';

            return;
        }

        try {
            $lote = Lote::findOrFail($this->loteId);
            $resultado = app(LoteAjusteService::class)->aplicarAjuste(
                $lote,
                $this->cantidades,
                $motivoLimpio,
                Auth::user()
            );

            $signo = $resultado['diferencia_monetaria'] >= 0 ? '+' : '-';
            $monto = number_format(abs($resultado['diferencia_monetaria']), 2);
            $notaMsg = $resultado['tiene_oc']
                ? ' La Orden de Compra no fue modificada; se agregó la nota de auditoría.'
                : '';

            $this->dispatch('toast',
                type: 'success',
                message: "Lote ajustado ({$resultado['unidades_antes']} → {$resultado['unidades_despues']} uds, ajuste {$signo}\${$monto} {$resultado['moneda']}).{$notaMsg}"
            );

            $loteIdAjustado = $this->loteId;
            $this->cerrar();
            $this->dispatch('lote-ajustado', loteId: $loteIdAjustado);
        } catch (\Throwable $e) {
            $this->errorMensaje = $e->getMessage();
        }
    }

    public function render()
    {
        $totalAnterior = 0.0;
        $totalNuevo = 0.0;
        $unidadesAntes = 0;
        $unidadesDespues = 0;
        $hayCambios = false;

        foreach ($this->modelos as $m) {
            $actual = (int) $m['cantidad_actual'];
            $nueva = max(0, (int) ($this->cantidades[$m['id']] ?? $actual));
            $precio = (float) $m['valor_unitario'];

            $totalAnterior += $actual * $precio;
            $totalNuevo += $nueva * $precio;
            $unidadesAntes += $actual;
            $unidadesDespues += $nueva;

            if ($nueva !== $actual) {
                $hayCambios = true;
            }
        }

        return view('livewire.preparacion.lotes.modal-ajustar-lote', [
            'totalAnterior' => round($totalAnterior, 2),
            'totalNuevo' => round($totalNuevo, 2),
            'diferenciaMonetaria' => round($totalNuevo - $totalAnterior, 2),
            'unidadesAntes' => $unidadesAntes,
            'unidadesDespues' => $unidadesDespues,
            'hayCambios' => $hayCambios,
        ]);
    }
}
