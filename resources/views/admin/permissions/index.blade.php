@extends('app')

@section('content')

<div class="container-fluid py-3">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="fa fa-shield-alt text-primary me-2"></i>Permissions
            </h2>
            <p class="text-muted mb-0">
                Manage system permissions and control access to features.
            </p>
        </div>

        @role('super-admin')
            <a href="{{ route('admin.permissions.create') }}" class="btn btn-primary">
                <i class="fa fa-plus me-1"></i> Create Permission
            </a>
        @endrole
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3 p-4">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                        <i class="fa fa-key fa-lg"></i>
                    </div>
                    <div>
                        <div class="text-muted small mb-1">Total Permissions</div>
                        <h3 class="fw-bold mb-0">{{ $permissions->count() }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-bottom py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-semibold mb-1">Permission Directory</h5>
                    <small class="text-muted">View and manage available system permissions.</small>
                </div>
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                    {{ $permissions->count() }} Records
                </span>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 py-3" style="width: 80px;">#</th>
                            <th class="py-3">Permission Name</th>
                            <th class="text-end pe-4 py-3" style="min-width: 180px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($permissions as $permission)
                            @php
                                $isAssigned = ($permission->roles_count ?? 0) > 0;
                            @endphp
                            <tr>
                                <td class="ps-4 text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="rounded-2 bg-light text-primary p-2">
                                            <i class="fa fa-lock"></i>
                                        </span>
                                        <div>
                                            <span class="fw-semibold">{{ $permission->name }}</span>
                                            @if ($isAssigned)
                                                <div class="small text-muted">
                                                    Assigned to {{ $permission->roles_count }} role(s) — not deletable
                                                </div>
                                            @else
                                                <div class="small text-muted">Unused — not assigned to any role</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex justify-content-end gap-2 align-items-center">
                                        @can('permission.view')
                                            <a href="{{ route('admin.permissions.edit', $permission) }}"
                                               class="btn btn-sm btn-outline-primary"
                                               title="View permission details">
                                                <i class="fa fa-eye me-1"></i> Details
                                            </a>
                                        @endcan

                                        @role('super-admin')
                                            @if (! $isAssigned)
                                                <form action="{{ route('admin.permissions.destroy', $permission) }}"
                                                      method="POST"
                                                      onsubmit="return confirm('Delete this unused permission?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="Delete unused permission">
                                                        <i class="fa fa-trash me-1"></i> Delete
                                                    </button>
                                                </form>
                                            @endif
                                        @endrole
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-5">
                                    <div class="mb-3">
                                        <i class="fa fa-shield-alt fa-3x text-muted opacity-50"></i>
                                    </div>
                                    <h6 class="fw-semibold">No permissions found</h6>
                                    <p class="text-muted small mb-3">
                                        No permissions have been added to the system yet.
                                    </p>
                                    @role('super-admin')
                                        <a href="{{ route('admin.permissions.create') }}"
                                           class="btn btn-primary btn-sm">
                                            <i class="fa fa-plus me-1"></i> Add First Permission
                                        </a>
                                    @endrole
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

@endsection
