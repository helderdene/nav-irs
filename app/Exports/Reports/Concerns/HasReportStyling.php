<?php

namespace App\Exports\Reports\Concerns;

use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

trait HasReportStyling
{
    abstract public function reportTitle(): string;

    abstract public function dateRangeLabel(): string;

    abstract public function headerRowIndex(): int;

    /**
     * Key-value pairs for the totals row appended after data.
     *
     * @return array<string, string|int>
     */
    abstract public function summaryData(): array;

    /**
     * @return list<Drawing>
     */
    public function drawings(): array
    {
        $logoPath = public_path('images/navotas-seal.png');

        if (! file_exists($logoPath)) {
            return [];
        }

        $drawing = new Drawing;
        $drawing->setName('City Logo');
        $drawing->setDescription('City of Navotas Logo');
        $drawing->setPath($logoPath);
        $drawing->setHeight(60);
        $drawing->setCoordinates('A1');

        return [$drawing];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $headerRow = $this->headerRowIndex();

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14],
            ],
            2 => [
                'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '666666']],
            ],
            $headerRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E3A5F'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    /**
     * @return list<array{string, callable}>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $headerRow = $this->headerRowIndex();
                $highestColumn = $sheet->getHighestColumn();
                $highestRow = $sheet->getHighestRow();

                // Merge cells for title row (B1:E1)
                $sheet->mergeCells("B1:{$highestColumn}1");
                $sheet->setCellValue('B1', $this->reportTitle());
                $sheet->getStyle('B1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('B1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                // Merge cells for subtitle row (B2:E2)
                $sheet->mergeCells("B2:{$highestColumn}2");
                $sheet->setCellValue('B2', $this->dateRangeLabel());
                $sheet->getStyle('B2')->getFont()->setItalic(true)->setSize(10);
                $sheet->getStyle('B2')->getFont()->getColor()->setRGB('666666');

                // Organisation label
                $sheet->mergeCells("B3:{$highestColumn}3");
                $sheet->setCellValue('B3', 'City of Navotas - CCTV Division');
                $sheet->getStyle('B3')->getFont()->setSize(9);
                $sheet->getStyle('B3')->getFont()->getColor()->setRGB('999999');

                // Freeze pane below header row
                $freezeRow = $headerRow + 1;
                $sheet->freezePane("A{$freezeRow}");

                // Alternating row shading
                for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
                    if ($row % 2 === 0) {
                        $sheet->getStyle("A{$row}:{$highestColumn}{$row}")
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setRGB('F2F6FA');
                    }
                }

                // Write summary data as totals row
                $summaryData = $this->summaryData();

                if (! empty($summaryData)) {
                    $totalsRow = $highestRow + 2;
                    $col = 0;

                    foreach ($summaryData as $label => $value) {
                        $cellLetter = chr(65 + $col);
                        $sheet->setCellValue("{$cellLetter}{$totalsRow}", "{$label}: {$value}");
                        $col++;
                    }

                    $sheet->getStyle("A{$totalsRow}:{$highestColumn}{$totalsRow}")
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB('E8EDF2');

                    $sheet->getStyle("A{$totalsRow}:{$highestColumn}{$totalsRow}")
                        ->getFont()
                        ->setBold(true);
                }
            },
        ];
    }
}
