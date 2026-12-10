<?php

namespace App\Exports;

use App\Models\Plot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PlotsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(protected Request $request)
    {
    }

    public function query(): Builder
    {
        $query = Plot::query()->with([
            'project',
            'block',
            'street',
            'size',
            'category',
            'lopStatus',
            'developmentStatus',
            'latestAreavariation',
            'propertyType',
            'coordinates',
        ])->withExists([
            // Include soft-deleted cases: once issued, still counts.
            'possessionCases as possession_issued' => function ($q) {
                $q->withTrashed();
            },
        ]);

        if ($this->request->filled('project_id')) {
            $query->where('project_id', $this->request->project_id);
        }

        if ($this->request->filled('block_id')) {
            $query->where('block_id', $this->request->block_id);
        }

        if ($this->request->filled('street_id')) {
            $query->where('street_id', $this->request->street_id);
        }

        if ($this->request->filled('size_id')) {
            $query->where('size_id', $this->request->size_id);
        }

        if ($this->request->filled('property_type_id')) {
            $query->where('property_type_id', $this->request->property_type_id);
        }

        if ($this->request->filled('plot_no')) {
            $query->where('plot_number', $this->request->plot_no);
        }

        if ($this->request->filled('search')) {
            $search = $this->request->search;

            $query->where(function ($q) use ($search) {
                $q->where('plot_number', 'LIKE', "%{$search}%")
                    ->orWhereHas('block', fn ($b) => $b->where('block_name', 'LIKE', "%{$search}%"))
                    ->orWhereHas('street', fn ($s) => $s->where('street_name', 'LIKE', "%{$search}%"))
                    ->orWhereHas('size', fn ($ps) => $ps->where('title', 'LIKE', "%{$search}%"))
                    ->orWhereHas('category', fn ($c) => $c->where('category_title', 'LIKE', "%{$search}%"))
                    ->orWhereHas('propertyType', fn ($pt) => $pt->where('name', 'LIKE', "%{$search}%"));
            });
        }

        return $query->orderBy('id', 'desc');
    }

    public function headings(): array
    {
        return [
            'Project',
            'Property Type',
            'Block',
            'Plot No',
            'Street',
            'Size',
            'Category',
            'LOP',
            'Road',
            'Sewer',
            'Measured Area',
            'Easting',
            'Northing',
            'Rotation',
            'Possession',
            'Remarks',
        ];
    }

    public function map($plot): array
    {
        $dev = $plot->developmentStatus;
        $road = $dev->asphalt_tst ?? null;
        $sewer = $dev->sewer_manholes ?? null;
        $latest = $plot->latestAreavariation;
        $coords = $plot->coordinates;

        return [
            $plot->project->project_name ?? '',
            $plot->propertyType->name ?? '',
            $plot->block->block_name ?? '',
            $plot->plot_number,
            $plot->street->street_name ?? '',
            $plot->size->title ?? '',
            $plot->category->category_title ?? '',
            $plot->lopStatus->lop_status ?? '',
            $road === 'yes' || $road === 'complete' ? 'Complete' : ($road ? 'Not Complete' : ''),
            $sewer === 'constructed' || $sewer === 'complete' ? 'Constructed' : ($sewer ? 'Not Constructed' : ''),
            $latest ? number_format((float) $latest->measured_area, 2, '.', '') : '',
            $coords->Easting ?? '',
            $coords->Northing ?? '',
            $coords->Rotation ?? '',
            $plot->possession_issued
                ? 'Possession issue ho chuka hai'
                : '',
            $plot->remarks ?? '',
        ];
    }
}
