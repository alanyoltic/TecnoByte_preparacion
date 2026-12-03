<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class ResumenProcesamientoPiezasExport implements FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    protected array $filasCompra;

    protected array $filasApartadas;

    protected int $bloque1HeaderRow = 4;

    protected int $bloque2TitleRow = 0;

    protected int $bloque2HeaderRow = 0;

    public function __construct(array $filasCompra, array $filasApartadas)
    {
        $this->filasCompra = $filasCompra;
        $this->filasApartadas = $filasApartadas;
    }

    public function title(): string
    {
        return 'Resumen Procesamiento';
    }

    public function array(): array
    {
        $rows = [];

        // Fila 1: Título general
        $rows[] = ['RESUMEN DE PROCESAMIENTO DE SOLICITUDES DE PIEZAS — ' . now()->format('d/m/Y H:i')];
        // Fila 2: Vacía
        $rows[] = [''];

        // Fila 3: Título Bloque 1
        $rows[] = ['1. PENDIENTES DE COMPRA (ENVIADAS A ORDEN DE COMPRA)'];
        // Fila 4: Encabezados Bloque 1
        $this->bloque1HeaderRow = count($rows) + 1;
        $rows[] = [
            'OC / Folio',
            'Proveedor',
            'Fecha Compra',
            'Marca',
            'Modelo',
            'Núm. Serie',
            'Pieza',
            'Cantidad',
            'Costo Unit.',
            'Moneda',
            'Almacén Destino',
        ];

        if (empty($this->filasCompra)) {
            $rows[] = ['Sin piezas enviadas a compra en este procesamiento.', '', '', '', '', '', '', '', '', '', ''];
        } else {
            foreach ($this->filasCompra as $fc) {
                $rows[] = [
                    $fc['oc_folio'] ?? '',
                    $fc['proveedor'] ?? '',
                    $fc['fecha_compra'] ?? '',
                    $fc['marca'] ?? '',
                    $fc['modelo'] ?? '',
                    $fc['serie'] ?? '',
                    $fc['pieza'] ?? '',
                    $fc['cantidad'] ?? 1,
                    isset($fc['costo_unitario']) ? number_format((float) $fc['costo_unitario'], 2, '.', '') : '0.00',
                    $fc['moneda'] ?? 'MXN',
                    $fc['almacen'] ?? '',
                ];
            }
        }

        // Separador
        $rows[] = [''];

        // Título Bloque 2
        $this->bloque2TitleRow = count($rows) + 1;
        $rows[] = ['2. CON STOCK EN ALMACÉN (APARTADAS AUTOMÁTICAMENTE)'];

        // Encabezados Bloque 2
        $this->bloque2HeaderRow = count($rows) + 1;
        $rows[] = [
            'Estatus',
            'Almacén Origen',
            'Inventario #',
            'Marca',
            'Modelo',
            'Núm. Serie',
            'Pieza',
            'Cantidad',
            'Técnico Solicitante',
            '',
            '',
        ];

        if (empty($this->filasApartadas)) {
            $rows[] = ['Sin piezas apartadas de almacén en este procesamiento.', '', '', '', '', '', '', '', '', '', ''];
        } else {
            foreach ($this->filasApartadas as $fa) {
                $rows[] = [
                    'APARTADA (En espera / Lista)',
                    $fa['almacen'] ?? '',
                    $fa['inventario_id'] ? '#' . $fa['inventario_id'] : '',
                    $fa['marca'] ?? '',
                    $fa['modelo'] ?? '',
                    $fa['serie'] ?? '',
                    $fa['pieza'] ?? '',
                    $fa['cantidad'] ?? 1,
                    $fa['tecnico'] ?? '',
                    '',
                    '',
                ];
            }
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Título principal
                $sheet->mergeCells('A1:K1');
                $sheet->getStyle('A1:K1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0F172A']],
                    'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(26);

                // Bloque 1 Título
                $sheet->mergeCells('A3:K3');
                $sheet->getStyle('A3:K3')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0F172A']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'FF9521']],
                ]);
                $sheet->getRowDimension(3)->setRowHeight(22);

                // Bloque 1 Encabezados
                $b1H = $this->bloque1HeaderRow;
                $sheet->getStyle("A{$b1H}:K{$b1H}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E293B']],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);
                $sheet->getRowDimension($b1H)->setRowHeight(20);

                // Bloque 2 Título
                if ($this->bloque2TitleRow > 0) {
                    $b2T = $this->bloque2TitleRow;
                    $sheet->mergeCells("A{$b2T}:I{$b2T}");
                    $sheet->getStyle("A{$b2T}:I{$b2T}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0891B2']],
                    ]);
                    $sheet->getRowDimension($b2T)->setRowHeight(22);
                }

                // Bloque 2 Encabezados
                if ($this->bloque2HeaderRow > 0) {
                    $b2H = $this->bloque2HeaderRow;
                    $sheet->getStyle("A{$b2H}:I{$b2H}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E293B']],
                        'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                    ]);
                    $sheet->getRowDimension($b2H)->setRowHeight(20);
                }
            },
        ];
    }
}
