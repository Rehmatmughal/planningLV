<?php

namespace App\Exports;

use App\Models\Block;
use App\Models\Plot;
use App\Models\Project;
use App\Models\PropertyType;
use App\Models\Street;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DevelopmentExport implements FromQuery, WithHeadings, WithMapping, WithEvents, WithColumnWidths, WithStyles
{
    protected array $filters;

    protected int $serial = 0;

    /**
     * Header block occupies rows 1–6. Data starts at row 7.
     * A6:N6 is the column header (auto-filter).
     */
    private const HEADER_ROW = 6;

    private const FIRST_DATA_ROW = 7;

    private const LAST_COLUMN = 'N';

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query(): Builder
    {
        $query = Plot::query()->with([
            'project:id,project_name',
            'block:id,block_name',
            'street:id,street_name',
            'propertyType:id,name',
            'size',
            'developmentStatus',
            'coordinates',
        ]);

        if (! empty($this->filters['project_id'])) {
            $query->where('project_id', $this->filters['project_id']);
        }

        if (! empty($this->filters['block_id'])) {
            $query->where('block_id', $this->filters['block_id']);
        }

        if (! empty($this->filters['street_id'])) {
            $query->where('street_id', $this->filters['street_id']);
        }

        if (! empty($this->filters['property_type_id'])) {
            $query->where('property_type_id', $this->filters['property_type_id']);
        }

        if (! empty($this->filters['overall_status'])) {
            $status = $this->filters['overall_status'];
            $query->whereHas('developmentStatus', function ($q) use ($status) {
                $q->where('overall_status', $status);
            });
        }

        if (! empty($this->filters['sewer_manholes'])) {
            $status = $this->filters['sewer_manholes'];
            $query->whereHas('developmentStatus', function ($q) use ($status) {
                $q->where('sewer_manholes', $status);
            });
        }

        if (! empty($this->filters['asphalt_tst'])) {
            $status = $this->filters['asphalt_tst'];
            $query->whereHas('developmentStatus', function ($q) use ($status) {
                $q->where('asphalt_tst', $status);
            });
        }

        if (! empty($this->filters['plot_number'])) {
            $query->where('plot_number', 'like', '%'.$this->filters['plot_number'].'%');
        }

        // Stable order: same records, no duplicates, no skips across chunks.
        return $query
            ->orderBy('project_id')
            ->orderBy('block_id')
            ->orderBy('plot_number')
            ->orderBy('id');
    }

    /**
     * Rows 1–5 are filled in AfterSheet. Row 6 is the real column header.
     */
    public function headings(): array
    {
        return [
            ['AS BUILT STATUS OF PLOTS'],
            [''],
            [''],
            [''],
            [''],
            [
                'S.No',
                'Project',
                'Block',
                'Property Type',
                'Street',
                'Size',
                'Plot No',
                'Sewerage / Manholes',
                'Asphalt / TST',
                'Overall Status',
                'Easting',
                'Northing',
                'Rotation',
                'Remarks',
            ],
        ];
    }

    public function map($plot): array
    {
        $this->serial++;

        $dev = $plot->developmentStatus;
        $coords = $plot->coordinates;

        return [
            $this->serial,
            $plot->project?->project_name ?? 'N/A',
            $plot->block?->block_name ?? 'N/A',
            $plot->propertyType?->name ?? 'N/A',
            $plot->street?->street_name ?? 'N/A',
            $plot->size?->title ?? 'N/A',
            $plot->plot_number ?? 'N/A',
            $this->sewerLabel($dev?->sewer_manholes),
            $this->asphaltLabel($dev?->asphalt_tst),
            $this->overallLabel($dev?->overall_status, $dev !== null),
            $coords->Easting ?? '',
            $coords->Northing ?? '',
            $coords->Rotation ?? '',
            $dev?->remarks ?? '',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,
            'B' => 22,
            'C' => 18,
            'D' => 22,
            'E' => 22,
            'F' => 16,
            'G' => 14,
            'H' => 22,
            'I' => 16,
            'J' => 20,
            'K' => 14,
            'L' => 14,
            'M' => 12,
            'N' => 35,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            self::HEADER_ROW => [
                'font' => [
                    'bold' => true,
                    'size' => 11,
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $last = self::LAST_COLUMN;
                $header = self::HEADER_ROW;
                $firstData = self::FIRST_DATA_ROW;
                $highestRow = $sheet->getHighestRow();

                $sheet->setCellValue('A1', 'AS BUILT STATUS OF PLOTS');
                $sheet->setCellValue('A2', $this->projectTitle());
                $sheet->setCellValue('A3', 'Generated on: '.now()->format('d-M-Y h:i A'));
                $sheet->setCellValue('A4', $this->appliedFiltersLine());

                foreach ([1, 2, 3, 4, 5] as $row) {
                    $sheet->mergeCells("A{$row}:{$last}{$row}");
                }

                $sheet->getStyle("A1:{$last}1")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 18,
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(30);

                $sheet->getStyle("A2:{$last}2")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 14,
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(2)->setRowHeight(24);

                $sheet->getStyle("A3:{$last}3")->applyFromArray([
                    'font' => [
                        'italic' => true,
                        'size' => 10,
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $sheet->getStyle("A4:{$last}4")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 10,
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);
                $sheet->getRowDimension(4)->setRowHeight(30);

                $sheet->getStyle("A{$header}:{$last}{$header}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                        ],
                    ],
                ]);
                $sheet->getRowDimension($header)->setRowHeight(35);

                if ($highestRow >= $firstData) {
                    $sheet->getStyle("A{$firstData}:A{$highestRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    $sheet->getStyle("G{$firstData}:G{$highestRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Sewer, Asphalt, Overall (H–J)
                    $sheet->getStyle("H{$firstData}:J{$highestRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Easting, Northing, Rotation (K–M)
                    $sheet->getStyle("K{$firstData}:M{$highestRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->setAutoFilter("A{$header}:{$last}{$highestRow}");
                $sheet->freezePane('A'.$firstData);

                $sheet->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $sheet->getPageSetup()
                    ->setPaperSize(PageSetup::PAPERSIZE_A4);
                $sheet->getPageSetup()
                    ->setFitToWidth(1);
                $sheet->getPageSetup()
                    ->setFitToHeight(0);

                $sheet->getPageMargins()
                    ->setTop(0.5)
                    ->setRight(0.3)
                    ->setLeft(0.3)
                    ->setBottom(0.5);

                $sheet->getPageSetup()
                    ->setRowsToRepeatAtTopByStartAndEnd(1, $header);
            },
        ];
    }

    private function projectTitle(): string
    {
        $names = (clone $this->query())
            ->reorder()
            ->join('projects', 'projects.id', '=', 'plots.project_id')
            ->distinct()
            ->orderBy('projects.project_name')
            ->pluck('projects.project_name')
            ->filter()
            ->values();

        if ($names->count() === 1) {
            return (string) $names->first();
        }

        if ($names->count() > 1) {
            return $names->implode(' and ');
        }

        return 'All Projects';
    }

    private function appliedFiltersLine(): string
    {
        $appliedFilters = [];

        if (! empty($this->filters['project_id'])) {
            $project = Project::find($this->filters['project_id']);
            if ($project) {
                $appliedFilters[] = 'Project: '.$project->project_name;
            }
        }

        if (! empty($this->filters['block_id'])) {
            $block = Block::find($this->filters['block_id']);
            if ($block) {
                $appliedFilters[] = 'Block: '.$block->block_name;
            }
        }

        if (! empty($this->filters['street_id'])) {
            $street = Street::find($this->filters['street_id']);
            if ($street) {
                $appliedFilters[] = 'Street: '.$street->street_name;
            }
        }

        if (! empty($this->filters['property_type_id'])) {
            $propertyType = PropertyType::find($this->filters['property_type_id']);
            if ($propertyType) {
                $appliedFilters[] = 'Property Type: '.$propertyType->name;
            }
        }

        if (! empty($this->filters['overall_status'])) {
            $appliedFilters[] = 'Overall Status: '.
                ucwords(str_replace('_', ' ', $this->filters['overall_status']));
        }

        if (! empty($this->filters['sewer_manholes'])) {
            $appliedFilters[] = 'Sewerage / Manholes: '.
                ucwords(str_replace('_', ' ', $this->filters['sewer_manholes']));
        }

        if (! empty($this->filters['asphalt_tst'])) {
            $appliedFilters[] = 'Asphalt / TST: '.
                strtoupper($this->filters['asphalt_tst']);
        }

        if (! empty($this->filters['plot_number'])) {
            $appliedFilters[] = 'Plot No: '.$this->filters['plot_number'];
        }

        if (count($appliedFilters) > 0) {
            return 'Applied Filters: '.implode(' | ', $appliedFilters);
        }

        return 'Applied Filters: None — All Records';
    }

    private function sewerLabel(?string $value): string
    {
        if ($value === null || $value === '') {
            return 'Not Set';
        }

        return $value === 'constructed' ? 'Constructed' : 'Not Constructed';
    }

    private function asphaltLabel(?string $value): string
    {
        if ($value === null || $value === '') {
            return 'Not Set';
        }

        return $value === 'yes' ? 'Yes' : 'No';
    }

    private function overallLabel(?string $value, bool $hasStatus): string
    {
        if (! $hasStatus) {
            return 'Not Set';
        }

        return match ($value) {
            'developed' => 'Developed',
            'under_development' => 'Under Development',
            'not_developed' => 'Not Developed',
            default => 'Not Set',
        };
    }
}
