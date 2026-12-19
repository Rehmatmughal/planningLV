@extends('app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0">Plot Data Update System</h4>
        @can('plot.view')
            <a href="{{ route('plots.index') }}" class="btn btn-outline-primary">
                Individual Plot Coordinate Update
            </a>
        @endcan
    </div>

    <p class="text-muted">
        Upload a CSV, review the preview, approve READY rows, then confirm before anything is saved.
        Open a plot from Plot Management to edit one coordinate record on its detail page.
    </p>

    @if (session('plot_update_success'))
        <div class="alert alert-success">{{ session('plot_update_success') }}</div>
    @endif
    @if (session('plot_update_error'))
        <div class="alert alert-danger">{{ session('plot_update_error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (!empty($batch['result']['message'] ?? null))
        <div class="alert alert-info">{{ $batch['result']['message'] }}</div>
    @endif

    <div class="card mb-3">
        <div class="card-header">1. Upload and category</div>
        <div class="card-body">
            <form method="POST" action="{{ route('plot-data-updates.preview') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="type" class="form-label">Update category</label>
                        <select name="type" id="type" class="form-select" required>
                            @foreach ($categories as $type => $category)
                                <option value="{{ $type }}" @selected(old('type') === $type)>{{ $category['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="file" class="form-label">CSV file</label>
                        <input type="file" name="file" id="file" class="form-control" accept=".csv,text/csv" required>
                        <div class="form-text">CSV only, up to 10 MB. A file path is not accepted.</div>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">Generate preview</button>
                    </div>
                </div>
            </form>

            <div class="mt-3">
                @foreach ($categories as $type => $category)
                    <div class="mb-2">
                        <strong>{{ $category['label'] }}</strong>
                        <a href="{{ route('plot-data-updates.template', $type) }}">Download template</a>
                        <div><code>{{ implode(', ', $category['headers']) }}</code></div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @if (!empty($batch['total'] ?? null))
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>2. Preview report — {{ $batch['label'] }}</span>
                <a href="{{ route('plot-data-updates.download') }}" class="btn btn-outline-secondary btn-sm">
                    Download Complete Report (CSV)
                </a>
            </div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-auto"><span class="badge bg-secondary">Total {{ $batch['total'] }}</span></div>
                    <div class="col-auto"><span class="badge bg-success">READY {{ $batch['counts']['READY'] ?? 0 }}</span></div>
                    <div class="col-auto"><span class="badge bg-warning text-dark">PLOT_NOT_FOUND {{ $batch['counts']['PLOT_NOT_FOUND'] ?? 0 }}</span></div>
                    <div class="col-auto"><span class="badge bg-warning text-dark">AMBIGUOUS_PLOT_MATCH {{ $batch['counts']['AMBIGUOUS_PLOT_MATCH'] ?? 0 }}</span></div>
                    <div class="col-auto"><span class="badge bg-warning text-dark">DUPLICATE_CSV_KEY {{ $batch['counts']['DUPLICATE_CSV_KEY'] ?? 0 }}</span></div>
                    @foreach ($batch['counts'] as $status => $count)
                        @if (! in_array($status, ['READY', 'PLOT_NOT_FOUND', 'AMBIGUOUS_PLOT_MATCH', 'DUPLICATE_CSV_KEY'], true))
                            <div class="col-auto"><span class="badge bg-danger">{{ $status }} {{ $count }}</span></div>
                        @endif
                    @endforeach
                </div>
                <p class="mb-2">
                    Page {{ $batch['page'] }} of {{ $batch['pages'] }}
                    · {{ $batch['total'] }} records
                    · {{ $batch['per_page'] }} per page
                </p>
                <nav class="mb-3" aria-label="Preview report pages">
                    @if ($batch['page'] > 1)
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('plot-data-updates.index', ['page' => $batch['page'] - 1]) }}">Previous</a>
                    @endif
                    @for ($pageNumber = 1; $pageNumber <= $batch['pages']; $pageNumber++)
                        <a class="btn btn-sm {{ $pageNumber === $batch['page'] ? 'btn-primary' : 'btn-outline-secondary' }}"
                           href="{{ route('plot-data-updates.index', ['page' => $pageNumber]) }}">{{ $pageNumber }}</a>
                    @endfor
                    @if ($batch['page'] < $batch['pages'])
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('plot-data-updates.index', ['page' => $batch['page'] + 1]) }}">Next</a>
                    @endif
                </nav>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead>
                            <tr>
                                <th>Row</th>
                                <th>Approve</th>
                                <th>Status</th>
                                <th>Plot</th>
                                <th>Message</th>
                                <th>Current values</th>
                                <th>Proposed values</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($batch['rows'] as $row)
                                @php
                                    $sourceRow = (string) ($row['Source Row'] ?? '');
                                    $rowApproved = in_array($sourceRow, $batch['approved_rows'], true);
                                @endphp
                                <tr>
                                    <td>{{ $sourceRow }}</td>
                                    <td>{{ $rowApproved ? 'YES' : ($row['Approve'] ?? 'NO') }}</td>
                                    <td>{{ $row['Status'] ?? '' }}</td>
                                    <td>
                                        {{ $row['Project'] ?? '' }} /
                                        {{ $row['Block'] ?? '' }} /
                                        {{ $row['Plot Number'] ?? '' }}
                                    </td>
                                    <td>{{ $row['Message'] ?? '' }}</td>
                                    <td><pre class="mb-0 small">{{ $row['Old Values JSON'] ?? '' }}</pre></td>
                                    <td><pre class="mb-0 small">{{ $row['Proposed Values JSON'] ?? '' }}</pre></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">3. Approval</div>
            <div class="card-body">
                <p>Every row starts as Approve=NO. Only READY rows can be approved. Approval does not save changes.</p>
                <form method="POST" action="{{ route('plot-data-updates.approve') }}">
                    @csrf
                    <input type="hidden" name="page" value="{{ $batch['page'] }}">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="approve_all" id="approve_all" value="1">
                        <label class="form-check-label" for="approve_all">Approve all READY rows</label>
                    </div>
                    @foreach ($batch['rows'] as $row)
                        @if (($row['Status'] ?? '') === 'READY')
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="rows[]" id="row-{{ $row['Source Row'] }}" value="{{ $row['Source Row'] }}"
                                    @checked(in_array((string) ($row['Source Row'] ?? ''), $batch['approved_rows'], true))>
                                <label class="form-check-label" for="row-{{ $row['Source Row'] }}">
                                    Row {{ $row['Source Row'] }} — {{ $row['Plot Number'] ?? '' }}
                                </label>
                            </div>
                        @endif
                    @endforeach
                    <button type="submit" class="btn btn-secondary mt-3">Save approval</button>
                </form>
            </div>
        </div>
    @endif

    @if (!empty($batch['approved'] ?? null))
        <div class="card mb-3">
            <div class="card-header">4. Apply confirmation</div>
            <div class="card-body">
                <p>{{ count($batch['approved_rows']) }} READY row(s) are approved. Other rows stay skipped.</p>
                <form method="POST" action="{{ route('plot-data-updates.apply') }}">
                    @csrf
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="confirm" id="confirm" value="1" required>
                        <label class="form-check-label" for="confirm">I confirm that the approved rows should be applied.</label>
                    </div>
                    <button type="submit" class="btn btn-danger">Apply approved rows</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
