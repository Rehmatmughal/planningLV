@extends('app')

@section('content')

<div class="container-fluid py-3">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="fa fa-shield-alt text-primary me-2"></i>Permission Details
            </h2>
            <p class="text-muted mb-0">
                Permission names are immutable. This page is read-only.
            </p>
        </div>

        <a href="{{ route('admin.permissions.index') }}" class="btn btn-outline-secondary">
            <i class="fa fa-arrow-left me-1"></i> Back to Permissions
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-12 col-md-9 col-lg-7 col-xl-6">

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                            <i class="fa fa-key fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="fw-semibold mb-1">Permission</h5>
                            <small class="text-muted">System permission identifier</small>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Permission Name</label>
                        <div class="form-control-plaintext border rounded px-3 py-2 bg-light">
                            <code>{{ $permission->name }}</code>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Guard</label>
                        <div class="form-control-plaintext border rounded px-3 py-2 bg-light">
                            {{ $permission->guard_name }}
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold">Role Assignments</label>
                        @if(($permission->roles_count ?? $permission->roles()->count()) > 0)
                            <div class="alert alert-warning border small mb-0">
                                <i class="fa fa-lock me-1"></i>
                                Assigned to {{ $permission->roles_count ?? $permission->roles()->count() }} role(s).
                                This permission cannot be deleted while assigned.
                            </div>
                        @else
                            <div class="alert alert-light border small mb-0">
                                <i class="fa fa-info-circle me-1"></i>
                                Not assigned to any role.
                            </div>
                        @endif
                    </div>

                    <hr class="my-4">

                    <div class="d-flex justify-content-end">
                        <a href="{{ route('admin.permissions.index') }}"
                           class="btn btn-primary px-4">
                            Back to Permissions
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>

@endsection
