@extends('app')

@section('content')
<style>
    .plots-page .plots-table {
        table-layout: fixed;
        width: 100%;
    }
    .plots-page .plots-table th,
    .plots-page .plots-table td {
        vertical-align: middle;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .plots-page .plots-table th {
        white-space: nowrap;
    }
    .plots-page .col-type { width: 11%; }
    .plots-page .col-block-plot { width: 8%; white-space: nowrap; }
    .plots-page .col-street { width: 9%; }
    .plots-page .col-size { width: 7%; white-space: nowrap; }
    .plots-page .col-category { width: 12%; }
    .plots-page .col-lop { width: 8%; white-space: nowrap; }
    .plots-page .col-dev { width: 11%; }
    .plots-page .col-area { width: 6%; white-space: nowrap; }
    .plots-page .col-remarks { width: 12%; }
    .plots-page .col-av { width: 5%; white-space: nowrap; }
    .plots-page .col-actions { width: 11%; white-space: nowrap; }
</style>

<div class="container-fluid plots-page">

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">
                @if($currentStreet)
                    Plots —
                    <span class="text-primary">{{ $currentStreet->street_name }}</span>
                @else
                    Plots
                @endif
            </h4>
            @if($currentStreet)
                <p class="text-muted mb-0">
                    {{ $currentStreet->project->project_name ?? '-' }}
                    /
                    {{ $currentStreet->block->block_name ?? '-' }}
                </p>
            @else
                <p class="text-muted mb-0">Filter, review and export plot records</p>
            @endif
        </div>

        <div>
            @can('plot.excel')
                <a href="{{ route('plots.export-excel', request()->query()) }}"
                   class="btn btn-success">
                    <i class="bi bi-file-earmark-excel"></i>
                    Export Excel
                </a>
            @endcan

            @can('plot.trashview')
                <a href="{{ route('plots.deleted') }}" class="btn btn-outline-danger">
                    Deleted
                </a>
            @endcan

            @can('plot.create')
                <a href="{{ route('plots.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>
                    Add Plot
                </a>
            @endcan
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
            <strong>
                <i class="bi bi-funnel me-1"></i>
                Filters
            </strong>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('plots.index') }}" id="filterForm">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label">Project</label>
                        <select name="project_id" id="projectFilter" class="form-select">
                            <option value="">All</option>
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}" @selected(request('project_id') == $p->id)>
                                    {{ $p->project_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Property Type</label>
                        <select name="property_type_id" id="propertyTypeFilter" class="form-select">
                            <option value="">All</option>
                            @foreach($propertyTypes as $propertyType)
                                <option value="{{ $propertyType->id }}" @selected(request('property_type_id') == $propertyType->id)>
                                    {{ $propertyType->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Block</label>
                        <select name="block_id" id="blockFilter" class="form-select">
                            <option value="">All</option>
                            @foreach($blocks as $b)
                                <option value="{{ $b->id }}" @selected(request('block_id') == $b->id)>
                                    {{ $b->block_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Street</label>
                        <select name="street_id" id="streetFilter" class="form-select">
                            <option value="">All</option>
                            @foreach($streets as $s)
                                <option value="{{ $s->id }}" @selected(request('street_id') == $s->id)>
                                    {{ $s->street_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-1">
                        <label class="form-label">Size</label>
                        <select name="size_id" id="sizeFilter" class="form-select">
                            <option value="">All</option>
                        </select>
                    </div>

                    <div class="col-md-1">
                        <label class="form-label">Plot No</label>
                        <input type="text" name="plot_no" value="{{ request('plot_no') }}"
                               class="form-control" placeholder="No.">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}"
                               class="form-control" placeholder="Block / street / plot">
                    </div>

                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
                        <a href="{{ route('plots.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <strong>Plot Records</strong>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0 align-middle plots-table">
                    <thead class="table-light">
                        <tr>
                            <th class="col-type">Property Type</th>
                            <th class="col-block-plot">Block-Plot</th>
                            <th class="col-street">Street</th>
                            <th class="col-size">Size</th>
                            <th class="col-category">Category</th>
                            @canany(['lop.view', 'lop.edit', 'lop.create', 'lop.update'])
                                <th class="col-lop">LOP</th>
                            @endcanany
                            @canany(['development.view', 'development.edit', 'development.create', 'development.update'])
                                <th class="col-dev">Dev</th>
                            @endcanany
                            @can('area.view')
                                <th class="col-area text-end">Area</th>
                            @endcan
                            <th class="col-remarks">Remarks</th>
                            @can('areavariation.create')
                                <th class="col-av">AV</th>
                            @endcan
                            @canany(['plot.view', 'plot.edit', 'plot.delete'])
                                <th class="col-actions">Actions</th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plots as $plot)
                            <tr id="plot-row-{{ $plot->id }}">
                                <td class="col-type" title="{{ $plot->propertyType->name ?? '-' }}">
                                    {{ $plot->propertyType->name ?? '-' }}
                                </td>
                                <td class="col-block-plot">
                                    {{ $plot->block->block_name ?? '-' }}-{{ $plot->plot_number }}
                                </td>
                                <td class="col-street" title="{{ $plot->street->street_name ?? '-' }}">
                                    {{ $plot->street->street_name ?? '-' }}
                                </td>
                                <td class="col-size">{{ $plot->size->title ?? '-' }}</td>
                                <td class="col-category" title="{{ ($plot->category->category_title ?? '-') . ($plot->pid_lv ? ' - '.$plot->pid_lv : '') }}">
                                    {{ $plot->category->category_title ?? '-' }}
                                    @if($plot->pid_lv)
                                        <span class="text-muted">- {{ $plot->pid_lv }}</span>
                                    @endif
                                </td>

                                @canany(['lop.view', 'lop.edit'])
                                    <td class="col-lop lop-status-cell">
                                        @can('lop.view')
                                            @php $lop = $plot->lopStatus->lop_status ?? null; @endphp
                                            @if($lop === 'lop')
                                                <span class="badge bg-success">LOP</span>
                                            @elseif($lop === 'non_lop')
                                                <span class="badge bg-danger">Non-LOP</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        @endcan
                                        @can('lop.edit')
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary ms-1 btn-lop"
                                                    data-id="{{ $plot->id }}"
                                                    title="Update LOP">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                        @endcan
                                    </td>
                                @endcanany

                                @canany(['development.view', 'development.create', 'development.update', 'development.edit'])
                                    <td class="col-dev dev-status-cell">
                                        @can('development.view')
                                            @php
                                                $dev = $plot->developmentStatus ?? null;
                                                $roadStatus = $dev->asphalt_tst ?? null;
                                                $sewerStatus = $dev->sewer_manholes ?? null;
                                                $roadComplete = in_array($roadStatus, ['yes', 'complete'], true);
                                                $sewerComplete = in_array($sewerStatus, ['constructed', 'complete'], true);
                                            @endphp
                                            @if($roadComplete)
                                                <div><span class="badge bg-primary">Road: Complete</span></div>
                                            @elseif($roadStatus)
                                                <div><span class="badge bg-light text-dark">Road: Not Complete</span></div>
                                            @else
                                                <div><span class="text-muted">Road: -</span></div>
                                            @endif

                                            @if($sewerComplete)
                                                <div class="mt-1"><span class="badge text-bg-secondary">Sewer: Constructed</span></div>
                                            @elseif($sewerStatus)
                                                <div class="mt-1"><span class="badge bg-light text-dark">Sewer: Not Constructed</span></div>
                                            @else
                                                <div class="mt-1"><span class="text-muted">Sewer: -</span></div>
                                            @endif
                                        @endcan
                                        @can('development.edit')
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary mt-1 btn-dev"
                                                    data-id="{{ $plot->id }}"
                                                    title="Update development">
                                                <i class="bi bi-tools"></i>
                                            </button>
                                        @endcan
                                    </td>
                                @endcanany

                                @can('area.view')
                                    <td class="col-area text-end">
                                        @php $latest = $plot->latestAreavariation ?? null; @endphp
                                        <span id="area-value-{{ $plot->id }}">
                                            {{ $latest ? number_format($latest->measured_area, 2) : '-' }}
                                        </span>
                                    </td>
                                @endcan

                                <td class="col-remarks text-muted" title="{{ $plot->remarks }}">
                                    {{ $plot->remarks ?: '-' }}
                                </td>

                                @can('areavariation.create')
                                    <td class="col-av">
                                        <a href="{{ route('area_variations.createnew', $plot->id) }}"
                                           class="btn btn-sm btn-warning">
                                            + AV
                                        </a>
                                    </td>
                                @endcan

                                @canany(['plot.view', 'plot.edit', 'plot.delete'])
                                    <td class="col-actions">
                                        @can('plot.view')
                                            <a href="{{ route('plots.show', $plot->id) }}"
                                               class="btn btn-sm btn-info mb-1">View</a>
                                        @endcan
                                        @can('plot.edit')
                                            <a href="{{ route('plots.edit', $plot->id) }}"
                                               class="btn btn-sm btn-primary mb-1">Edit</a>
                                        @endcan
                                        @can('plot.delete')
                                            <form action="{{ route('plots.destroy', $plot->id) }}"
                                                  method="POST"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Delete this plot?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger mb-1">Delete</button>
                                            </form>
                                        @endcan
                                    </td>
                                @endcanany
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center text-muted py-4">
                                    No plots found for the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($plots->hasPages())
            <div class="card-footer bg-white">
                {{ $plots->links() }}
            </div>
        @endif
    </div>
</div>

{{-- MODALS --}}

{{-- 1) LOP modal --}}
<div class="modal fade" id="lopModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="lopForm">
        @csrf
        <input type="hidden" id="lop_plot_id" name="plot_id">
        <div class="modal-header">
            <h5 class="modal-title">Update LOP Status</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <label class="form-label">LOP Status</label>
            <select name="lop_status" id="lop_status" class="form-select" required>
                <option value="">Choose</option>
                <option value="lop">LOP</option>
                <option value="non_lop">Non-LOP</option>
                {{-- <option value="mortgaged">Mortgaged</option> --}}
            </select>

            <div class="mt-3">
                <label class="form-label">Remarks</label>
                <textarea name="remarks" id="lop_remarks" class="form-control" rows="2"></textarea>
            </div>
        </div>

        <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button class="btn btn-primary" type="submit">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- 2) Development modal --}}
<div class="modal fade" id="devModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="devForm">
        @csrf
        <input type="hidden" id="dev_plot_id" name="plot_id">
        <div class="modal-header">
            <h5 class="modal-title">Update Development Status</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <label class="form-label">Road</label>
            <select name="asphalt_tst" id="dev_road" class="form-select" required>
                <option value="">Choose</option>
                <option value="complete">Complete</option>
                <option value="not_complete">Not Complete</option>
            </select>

            <div class="mt-3">
                <label class="form-label">Sewerage Manholes</label>
                <select name="sewer_manholes" id="dev_sewer" class="form-select" required>
                    <option value="">Choose</option>
                    <option value="complete">Constructed</option>
                    <option value="not_complete">Not Constructed</option>
                </select>
            </div>

            <div class="mt-3">
                <label class="form-label">Remarks</label>
                <textarea name="remarks" id="dev_remarks" class="form-control" rows="2"></textarea>
            </div>
        </div>

        <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button class="btn btn-primary" type="submit">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

@endsection

@section('scripts')
<script src="{{ asset('js/jquery-3.6.0.min.js') }}"></script>
<script>
// for filter copy from other page -- start --    
$(function() {

    // Current filter values
    const selectedProject = "{{ request('project_id') }}";
    const selectedBlock = "{{ request('block_id') }}";
    const selectedStreet = "{{ request('street_id') }}";
    const selectedPropertyType = "{{ request('property_type_id') }}";
    const selectedSize = "{{ request('size_id') }}";


    // =========================================================
    // Load Assigned Sizes
    // Project + Block + Property Type
    // =========================================================
    function loadAssignedSizes(selectedSizeID = '') {

        let projectID = $('#projectFilter').val();
        let blockID = $('#blockFilter').val();
        let propertyTypeID = $('#propertyTypeFilter').val();

        $('#sizeFilter').html('<option value="">All</option>');

        // Jab tak Project, Block aur Property Type select na hon
        // Size load nahi hogi
        if (!projectID || !blockID || !propertyTypeID) {
            return;
        }

        $('#sizeFilter').html(
            '<option value="">Loading sizes...</option>'
        );

        $.get(
            '/admin/get-assigned-sizes/'
            + projectID + '/'
            + blockID + '/'
            + propertyTypeID,
            function(data) {

                $('#sizeFilter').html(
                    '<option value="">All</option>'
                );

                if (data.length === 0) {
                    $('#sizeFilter').html(
                        '<option value="">No size assigned</option>'
                    );
                    return;
                }

                $.each(data, function(_, size) {

                    let selected = '';

                    if (String(size.id) === String(selectedSizeID)) {
                        selected = 'selected';
                    }

                    $('#sizeFilter').append(
                        '<option value="' + size.id + '" '
                        + selected + '>'
                        + size.title
                        + (size.size_area
                            ? ' - ' + size.size_area
                            : '')
                        + '</option>'
                    );
                });
            }
        )
        .fail(function() {

            $('#sizeFilter').html(
                '<option value="">Error loading sizes</option>'
            );

        });
    }


    // =========================================================
    // Project Change
    // Project change => Blocks reload
    // =========================================================
    $('#projectFilter').on('change', function() {

        let projectID = $(this).val();

        // Block reset
        $('#blockFilter').html(
            '<option value="">Loading blocks...</option>'
        );

        // Street reset
        $('#streetFilter').html(
            '<option value="">All Streets</option>'
        );

        // Size reset
        $('#sizeFilter').html(
            '<option value="">All</option>'
        );

        if (!projectID) {

            $('#blockFilter').html(
                '<option value="">All Blocks</option>'
            );

            return;
        }

        $.get(
            '/get-blocks/' + projectID,
            function(data) {

                $('#blockFilter').html(
                    '<option value="">All Blocks</option>'
                );

                $.each(data, function(_, block) {

                    $('#blockFilter').append(
                        '<option value="' + block.id + '">'
                        + block.block_name +
                        '</option>'
                    );
                });

                // Page reload ke baad selected block restore
                if (selectedBlock) {

                    $('#blockFilter')
                        .val(selectedBlock)
                        .trigger('change');

                }

            }
        );
    });


    // =========================================================
    // Block Change
    // Block change => Streets reload + Sizes reload
    // =========================================================
    $('#blockFilter').on('change', function() {

        let blockID = $(this).val();

        // Street reset
        $('#streetFilter').html(
            '<option value="">Loading streets...</option>'
        );

        // Size reset
        $('#sizeFilter').html(
            '<option value="">All</option>'
        );

        if (!blockID) {

            $('#streetFilter').html(
                '<option value="">All Streets</option>'
            );

            return;
        }

        // -------------------------
        // Load Streets
        // -------------------------
        $.get(
            '/get-streets/' + blockID,
            function(data) {

                $('#streetFilter').html(
                    '<option value="">All Streets</option>'
                );

                $.each(data, function(_, street) {

                    $('#streetFilter').append(
                        '<option value="' + street.id + '">'
                        + street.street_name +
                        '</option>'
                    );
                });

                // Page reload ke baad selected street restore
                if (selectedStreet) {

                    $('#streetFilter')
                        .val(selectedStreet);

                }

            }
        );


        // -------------------------
        // Load Assigned Sizes
        // -------------------------
        loadAssignedSizes(selectedSize);
    });


    // =========================================================
    // Property Type Change
    // Property Type change => Sizes reload
    // =========================================================
    $('#propertyTypeFilter').on('change', function() {

        // Property type change hone par
        // purani size remove ho jayegi
        $('#sizeFilter').html(
            '<option value="">All</option>'
        );

        loadAssignedSizes();
    });


    // =========================================================
    // PAGE LOAD
    // Existing filters restore
    // =========================================================

    if (selectedProject) {

        // Project select
        $('#projectFilter')
            .val(selectedProject)
            .trigger('change');

    } else {

        // Agar Project select nahi hai to
        // Size dropdown simple All rahega
        $('#sizeFilter').html(
            '<option value="">All</option>'
        );
    }

});

document.addEventListener('DOMContentLoaded', function(){

    // Setup global CSRF header for fetch
    const csrfToken = '{{ csrf_token() }}';

    // Open LOP modal
    document.querySelectorAll('.btn-lop').forEach(btn => {
        btn.addEventListener('click', function(){
            const id = this.dataset.id;
            // populate modal with current values via AJAX
            fetch(`/admin/plots/${id}/lop`, { headers: {'X-CSRF-TOKEN': csrfToken} })
                .then(r => r.json())
                .then(data => {

                    console.log('LOP DATA:', data);

                    document.getElementById('lop_plot_id').value = id;

                    document.getElementById('lop_status').value =
                        data.lop_status ?? '';

                    document.getElementById('lop_remarks').value =
                        data.remarks ?? '';

                    /*
                    |--------------------------------------------------------------------------
                    | Current Mortgage Status
                    |--------------------------------------------------------------------------
                    | Is value ko hum LOP save karte waqt warning ke liye use karenge.
                    |--------------------------------------------------------------------------
                    */

                    window.currentPlotIsMortgaged =
                        data.is_mortgaged === 'yes';

                    new bootstrap.Modal(
                        document.getElementById('lopModal')
                    ).show();
                });

        });
    });

    // Submit LOP form

    // Submit LOP form
    document.getElementById('lopForm').addEventListener('submit', function(e) {

        e.preventDefault();

        let id = document.getElementById('lop_plot_id').value;
        let selectedLop = document.getElementById('lop_status').value;

        /*
        |--------------------------------------------------------------------------
        | IMPORTANT:
        | Agar user Non-LOP select kar raha hai to pehle check karein
        | ke plot Mortgage hai ya nahi.
        |--------------------------------------------------------------------------
        */

        if (
            selectedLop === 'non_lop' &&
            window.currentPlotIsMortgaged === true
        ) {

            const confirmMessage =
                'This plot is currently Mortgaged.\n\n' +
                'If you change this plot to Non-LOP, ' +
                'its Mortgage status will also be changed to No.\n\n' +
                'Do you want to continue?';

            const confirmed = confirm(confirmMessage);

            // User ne Cancel kar diya
            if (!confirmed) {
                return;
            }
        }

        let formData = new FormData(this);

        fetch(`/admin/plots/${id}/lop`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(r => {

            if (!r.ok) {
                throw new Error('Server returned an error.');
            }

            return r.json();
        })
        .then(res => {

            // Row find karein
            const row = document.getElementById('plot-row-' + id);

            /*
            |--------------------------------------------------------------------------
            | LOP cell
            |--------------------------------------------------------------------------
            */

            // LOP column ko class ke through identify karna safer hai.
            const lopCell = row.querySelector('.lop-status-cell');

            if (lopCell) {

                let html = '';

                if (res.lop_status === 'lop') {

                    html =
                        '<span class="badge bg-success">LOP</span>';

                } else if (res.lop_status === 'non_lop') {

                    html =
                        '<span class="badge bg-danger">Non-LOP</span>';
                }

                html +=
                    ' <button ' +
                    'class="btn btn-sm btn-outline-primary ms-2 btn-lop" ' +
                    'data-id="' + id + '" ' +
                    'title="Update LOP">' +
                    '<i class="bi bi-pencil-square"></i>' +
                    '</button>';

                lopCell.innerHTML = html;
            }

            /*
            |--------------------------------------------------------------------------
            | Modal close
            |--------------------------------------------------------------------------
            */

            bootstrap.Modal
                .getInstance(document.getElementById('lopModal'))
                .hide();

            /*
            |--------------------------------------------------------------------------
            | Dynamic button dobara attach
            |--------------------------------------------------------------------------
            */

            attachDynamicButtons();

        })
        .catch(err => {

            alert('Error saving LOP');

            console.error(err);

        });

    });

    // Dev modal open is handled by attachDynamicButtons()

    // Submit Dev form
    document.getElementById('devForm').addEventListener('submit', function(e){
        e.preventDefault();
        let id = document.getElementById('dev_plot_id').value;
        let formData = new FormData(this);

        fetch(`/admin/plots/${id}/development`, {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': csrfToken},
            body: formData
        })
        .then(r => r.json().then(data => ({ ok: r.ok, data })))
        .then(({ ok, data: res }) => {
            if (!ok) {
                alert(res.message || 'Error saving development');
                return;
            }

            // update Dev column only (not LOP / other cells)
            const row = document.getElementById('plot-row-'+id);
            const devCell = row.querySelector('.dev-status-cell');
            if (!devCell) {
                console.error('Dev status cell not found for plot', id);
                return;
            }

            const roadComplete = res.asphalt_tst === 'yes' || res.asphalt_tst === 'complete';
            const sewerComplete = res.sewer_manholes === 'constructed' || res.sewer_manholes === 'complete';

            let html = '';
            if (roadComplete) {
                html += '<div><span class="badge bg-primary">Road: Complete</span></div>';
            } else if (res.asphalt_tst) {
                html += '<div><span class="badge bg-light text-dark">Road: Not Complete</span></div>';
            } else {
                html += '<div><span class="text-muted">Road: -</span></div>';
            }

            if (sewerComplete) {
                html += '<div class="mt-1"><span class="badge text-bg-secondary">Sewer: Constructed</span></div>';
            } else if (res.sewer_manholes) {
                html += '<div class="mt-1"><span class="badge bg-light text-dark">Sewer: Not Constructed</span></div>';
            } else {
                html += '<div class="mt-1"><span class="text-muted">Sewer: -</span></div>';
            }

            html += ' <button type="button" class="btn btn-sm btn-outline-secondary mt-1 btn-dev" data-id="'+id+'" title="Update development"><i class="bi bi-tools"></i></button>';
            devCell.innerHTML = html;
            bootstrap.Modal.getInstance(document.getElementById('devModal')).hide();
            attachDynamicButtons();
        })
        .catch(err => {
            alert('Error saving development');
            console.error(err);
        });

        
    });

    // Open Area modal
    document.querySelectorAll('.btn-area').forEach(btn => {
        btn.addEventListener('click', function(){
            const id = this.dataset.id;
            document.getElementById('area_plot_id').value = id;
            document.getElementById('measured_area').value = '';
            document.getElementById('measured_by').value = '';
            document.getElementById('measured_date').value = new Date().toISOString().slice(0,10);
            document.getElementById('area_remarks').value = '';
            new bootstrap.Modal(document.getElementById('areaModal')).show();
        });
    });

    // Submit Area form
    document.getElementById('areaForm').addEventListener('submit', function(e){
        e.preventDefault();
        let id = document.getElementById('area_plot_id').value;
        let formData = new FormData(this);

        fetch(`/admin/plots/${id}/area-variations`, {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': csrfToken},
            body: formData
        })
        .then(r => r.json())
        
        // old but not working
        .then(res => {
            // update area cell
            const areaElem = document.getElementById('area-value-'+id);
            areaElem.innerText = parseFloat(res.measured_area).toFixed(2);
            bootstrap.Modal.getInstance(document.getElementById('areaModal')).hide();
        })
        .catch(err => {
            alert('Error saving area variation');
            console.error(err);
        });

    });

    // helper to reattach handlers for dynamically replaced buttons
    function attachDynamicButtons(){
        document.querySelectorAll('.btn-lop').forEach(btn => {
            btn.onclick = function(){
                const id = this.dataset.id;

                fetch(`/admin/plots/${id}/lop`, {
                    headers: {'X-CSRF-TOKEN': csrfToken}
                })
                .then(r => r.json())
                .then(data => {
                    console.log('LOP DATA:', data);
                    document.getElementById('lop_plot_id').value = id;
                    document.getElementById('lop_status').value = data.lop_status ?? '';
                    document.getElementById('lop_remarks').value = data.remarks ?? '';
                    window.currentPlotIsMortgaged = data.is_mortgaged === 'yes';
                    new bootstrap.Modal(
                        document.getElementById('lopModal')
                    ).show();
                });
            };
        });

        // dev buttons
        document.querySelectorAll('.btn-dev').forEach(btn => {
            btn.onclick = function(){
                const id = this.dataset.id;

                fetch(`/admin/plots/${id}/development`, {
                    headers: {'X-CSRF-TOKEN': csrfToken}
                })
                .then(r => r.json())
                .then(data => {

                    console.log('DEV DATA:', data);

                    document.getElementById('dev_plot_id').value = id;

                    document.getElementById('dev_road').value =
                        data.asphalt_tst == 'yes' || data.asphalt_tst == 'complete'
                            ? 'complete'
                            : (data.asphalt_tst == 'no' || data.asphalt_tst == 'not_complete'
                                ? 'not_complete'
                                : '');

                    document.getElementById('dev_sewer').value =
                        data.sewer_manholes == 'constructed' || data.sewer_manholes == 'complete'
                            ? 'complete'
                            : (data.sewer_manholes == 'not_constructed' || data.sewer_manholes == 'not_complete'
                                ? 'not_complete'
                                : '');

                    document.getElementById('dev_remarks').value = data.remarks ?? '';

                    new bootstrap.Modal(document.getElementById('devModal')).show();
                });
            };
        });
        // area buttons
        document.querySelectorAll('.btn-area').forEach(btn => {
            btn.onclick = function(){
                const id = this.dataset.id;
                document.getElementById('area_plot_id').value = id;
                document.getElementById('measured_area').value = '';
                document.getElementById('measured_by').value = '';
                document.getElementById('measured_date').value = new Date().toISOString().slice(0,10);
                document.getElementById('area_remarks').value = '';
                new bootstrap.Modal(document.getElementById('areaModal')).show();
            };
        });
    }

    attachDynamicButtons();

});
document.getElementById('devModal').addEventListener('hidden.bs.modal', function () {
    document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
    document.body.classList.remove('modal-open');
    document.body.style = "";
});
document.getElementById('lopModal').addEventListener('hidden.bs.modal', function () {
    document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
    document.body.classList.remove('modal-open');
    document.body.style = "";
});
document.getElementById('areaModal').addEventListener('hidden.bs.modal', function () {
    document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
    document.body.classList.remove('modal-open');
    document.body.style = "";
});

</script>
@endsection
