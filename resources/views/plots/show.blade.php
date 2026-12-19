@extends('layout')

@section('content')
<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>
            Plot Details —
            {{ $plot->block->block_name }}-{{ $plot->plot_number }}
        </h3>
        <a href="{{ route('plot.print', $plot->id) }}"
        target="_blank"
        class="btn btn-outline-dark btn-sm">
        🖨 Print
        </a>


        <a href="{{ route('plots.index') }}" class="btn btn-secondary btn-sm">
            ← Back
        </a>
    </div>

    {{-- BASIC INFO --}}
    <div class="card mb-3">
        <div class="card-header bg-primary text-white">
            Basic Information
        </div>
        <div class="card-body row">
            <div class="col-md-3"><strong>Project:</strong> {{ $plot->project->project_name }}</div>
            <div class="col-md-3"><strong>Block:</strong> {{ $plot->block->block_name }}</div>
            <div class="col-md-3"><strong>Street:</strong> {{ $plot->street->street_name }}</div>
            <div class="col-md-3"><strong>Plot No:</strong> {{ $plot->plot_number }}</div>

            <div class="col-md-3 mt-2"><strong>Size:</strong> {{ $plot->size->title }}</div>
            <div class="col-md-3 mt-2"><strong>Category:</strong> {{ $plot->category->category_title }}</div>
            <div class="col-md-3 mt-2"><strong>Numbering:</strong> {{ ucfirst($plot->numbering_type) }}</div>
        </div>
    </div>

    {{-- LOP & MORTGAGE --}}
    <div class="card mb-3">
        <div class="card-header bg-info text-white">
            LOP & Mortgage Status
        </div>
        <div class="card-body row">
            <div class="col-md-4">
                <strong>LOP Status:</strong>
                <span class="badge bg-success">
                    {{ strtoupper($plot->lopStatus->lop_status ?? 'N/A') }}
                </span>
            </div>

            <div class="col-md-4">
                <strong>Mortgage:</strong>
                <span class="badge {{ optional($plot->mortgageStatus)->is_mortgaged == 'yes' ? 'bg-danger' : 'bg-secondary' }}">
                    {{ optional($plot->mortgageStatus)->is_mortgaged ?? 'N/A' }}
                </span>
            </div>
        </div>
    </div>

    {{-- DEVELOPMENT STATUS --}}
    <div class="card mb-3">
        <div class="card-header bg-warning">
            Development Status
        </div>
        <div class="card-body row">
            <div class="col-md-4">
                <strong>Sewer:</strong> {{ $plot->developmentStatus->sewer_manholes ?? 'N/A' }}
            </div>
            <div class="col-md-4">
                <strong>Asphalt TST:</strong> {{ $plot->developmentStatus->asphalt_tst ?? 'N/A' }}
            </div>
            <div class="col-md-4">
                <strong>Overall:</strong>
                <span class="badge bg-dark">
                    {{ $plot->developmentStatus->overall_status ?? 'N/A' }}
                </span>
            </div>
        </div>
    </div>

    {{-- COORDINATES --}}
    @php
        $coordinate = $plot->coordinates;
        $coordinateDeleted = $coordinate && $coordinate->deleted_at !== null;
    @endphp
    <div class="card mb-3">
        <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
            <span>Plot Coordinates</span>
            @if($coordinate && ! $coordinateDeleted)
                <span class="badge bg-light text-dark">Update existing coordinates</span>
            @elseif($coordinateDeleted)
                <span class="badge bg-warning text-dark">Soft-deleted — blocked</span>
            @else
                <span class="badge bg-light text-dark">New coordinate entry</span>
            @endif
        </div>
        <div class="card-body">
            @if(session('coordinate_success'))
                <div class="alert alert-success">{{ session('coordinate_success') }}</div>
            @endif
            @if(session('coordinate_error'))
                <div class="alert alert-danger">{{ session('coordinate_error') }}</div>
            @endif

            @if($coordinate && ! $coordinateDeleted)
                <div class="row mb-3">
                    <div class="col-md-3"><strong>Easting:</strong> {{ $coordinate->Easting }}</div>
                    <div class="col-md-3"><strong>Northing:</strong> {{ $coordinate->Northing }}</div>
                    <div class="col-md-3"><strong>Rotation:</strong> {{ $coordinate->Rotation }}</div>
                    <div class="col-md-3"><strong>UTM_E:</strong> {{ $coordinate->UTM_E }}</div>
                    <div class="col-md-3"><strong>UTM_N:</strong> {{ $coordinate->UTM_N }}</div>
                    <div class="col-md-3"><strong>Latitude:</strong> {{ $coordinate->latitude }}</div>
                    <div class="col-md-3"><strong>Longitude:</strong> {{ $coordinate->longitude }}</div>
                    <div class="col-md-3"><strong>Lat,Long:</strong> {{ $coordinate->latitude }},{{ $coordinate->longitude }}</div>
                    <div class="col-md-12 mt-2">
                        <a href="{{ route('googlemap.index', $plot->id) }}" class="btn btn-secondary btn-sm">
                            view
                        </a>
                    </div>
                </div>
            @elseif(! $coordinate)
                <p class="text-muted">No coordinates recorded for this plot.</p>
            @endif

            @if($coordinateDeleted)
                <div class="alert alert-warning mb-0">
                    This coordinate record is soft-deleted and needs separate administrative review.
                    It cannot be edited or replaced from this page.
                </div>
            @elseif(auth()->user()->can('plot.edit'))
                <form method="POST" action="{{ route('plots.coordinates.update', $plot) }}">
                    @csrf
                    <div class="row g-2">
                        @foreach([
                            'Easting' => 'Easting',
                            'Northing' => 'Northing',
                            'Rotation' => 'Rotation',
                            'UTM_E' => 'UTM E',
                            'UTM_N' => 'UTM N',
                            'latitude' => 'Latitude',
                            'longitude' => 'Longitude',
                        ] as $field => $label)
                            <div class="col-md-3">
                                <label class="form-label" for="coordinate_{{ $field }}">{{ $label }}</label>
                                <input id="coordinate_{{ $field }}"
                                       type="text"
                                       name="{{ $field }}"
                                       value="{{ old($field, $coordinate->{$field} ?? '') }}"
                                       class="form-control @error($field) is-invalid @enderror"
                                       required>
                                @error($field)
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                        <div class="col-md-12">
                            <label class="form-label" for="coordinate_remarks">Remarks</label>
                            <input id="coordinate_remarks"
                                   type="text"
                                   name="remarks"
                                   value="{{ old('remarks', $coordinate->remarks ?? '') }}"
                                   class="form-control @error('remarks') is-invalid @enderror">
                            @error('remarks')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm mt-3">
                        {{ $coordinate ? 'Update coordinates' : 'Save coordinates' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- AREA VARIATION HISTORY --}}
    <div class="card">
        <div class="card-header bg-dark text-white">
            Area Variation History
        </div>
        <div class="card-body p-0">
            <table class="table table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Measured Area</th>
                        <th>Road</th>
                        <th>Sewer</th>
                        <th>LOP</th>
                        <th>Remarks</th>
                        <th>Download</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($areaVariations as $av)
                        <tr>
                            <td>{{ $av->measured_date }}</td>
                            <td>{{ $av->measured_area }}</td>
                            <td>{{ $av->road_status_at_time }}</td>
                            <td>{{ $av->sewer_status_at_time }}</td>
                            <td>{{ strtoupper($av->lop_status_at_time) }}</td>
                            <td>{{ $av->remarks }}</td>
                            <td>
                                <a href="{{ route('area_variations.excel',$av->id) }}"
                                class="btn btn-success btn-sm">
                                Download Excel
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                No area variation history found
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
