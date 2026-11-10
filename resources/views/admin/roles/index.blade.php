
@extends('app')

@section('content')

<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="fa fa-user-shield text-primary me-2"></i>Roles Management
            </h2>
            <p class="text-muted small mb-0">
                Manage system roles and control user access.
            </p>
        </div>

        @can('role.create')
        <a href="{{ route('admin.roles.create') }}"
           class="btn btn-primary btn-sm px-3 py-2 shadow-sm">
            <i class="fa fa-plus me-1"></i> Create Role
        </a>
        @endcan
    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 shadow-sm" role="alert">
            <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Error Message --}}
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 shadow-sm" role="alert">
            <i class="fa fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Roles Table --}}
    <div class="card border-0 shadow-sm rounded-3">

        <div class="card-header bg-white border-bottom py-2 px-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold mb-0">Available Roles</h6>
                    <small class="text-muted">View and manage system roles.</small>
                </div>

                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                    {{ $roles->count() }} Roles
                </span>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-3 py-2" style="width: 70px;">#</th>
                            <th class="py-2">Role Name</th>
                            <th class="text-end pe-3 py-2" style="width: 190px;">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($roles as $role)
                            <tr>
                                <td class="ps-3 text-muted">
                                    {{ $loop->iteration }}
                                </td>

                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="rounded-2 bg-primary bg-opacity-10 text-primary p-2">
                                            <i class="fa fa-shield-alt"></i>
                                        </span>

                                        <span class="fw-semibold">
                                            {{ ucwords(str_replace('-', ' ', $role->name)) }}
                                        </span>
                                    </div>
                                </td>

                                <td class="text-end pe-3">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        @php
                                            $isProtectedCoreRole = in_array(strtolower(trim((string) $role->name)), ['super-admin', 'admin'], true);
                                            $canEditThisRole = auth()->user()->can('role.edit')
                                                && (! $isProtectedCoreRole || auth()->user()->hasRole('super-admin'));
                                            $canDeleteThisRole = auth()->user()->can('role.delete')
                                                && ! $isProtectedCoreRole;
                                        @endphp

                                        @if ($canEditThisRole)
                                            <a href="{{ route('admin.roles.edit', $role->id) }}"
                                               class="btn btn-sm btn-outline-primary"
                                               title="Edit role">
                                                <i class="fa fa-edit me-1"></i>Edit
                                            </a>
                                        @endif

                                        @if ($canDeleteThisRole)
                                            <form action="{{ route('admin.roles.destroy', $role->id) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Are you sure you want to delete this role?');">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-danger"
                                                        title="Delete role">
                                                    <i class="fa fa-trash me-1"></i>Delete
                                                </button>
                                            </form>
                                        @endif

                                        @if (! $canEditThisRole && ! $canDeleteThisRole)
                                            <span class="text-muted small">
                                                <i class="fa fa-lock me-1"></i>No actions
                                            </span>
                                        @endif

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-4">
                                    <div class="text-muted mb-2">
                                        <i class="fa fa-user-shield fa-2x"></i>
                                    </div>
                                    <div class="fw-semibold">No Roles Found</div>
                                    <small class="text-muted">
                                        There are currently no roles available.
                                    </small>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>
        </div>

        <div class="card-footer bg-white border-top py-2 px-3">
            <small class="text-muted">
                <i class="fa fa-info-circle me-1"></i>
                Available actions depend on your assigned permissions.
            </small>
        </div>

    </div>

</div>

@endsection
