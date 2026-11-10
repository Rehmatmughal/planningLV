```blade
@extends('app')

@section('content')
<div class="container-fluid px-3 py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="fa fa-user-shield text-primary me-2"></i>
                Edit Role
            </h4>
            <p class="text-muted small mb-0">
                Update role details and assigned permissions.
            </p>
        </div>

        <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fa fa-arrow-left me-1"></i> Back
        </a>
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="alert alert-danger py-2 mb-3">
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Edit Role Form --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2">
            <h6 class="mb-0 fw-semibold">
                <i class="fa fa-pen-to-square text-primary me-2"></i>
                Role Details:
                <span class="text-primary">{{ $role->name }}</span>
            </h6>
        </div>

        <div class="card-body p-3">
            <form method="POST" action="{{ route('admin.roles.update', $role) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold small">
                        Role Name <span class="text-danger">*</span>
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $role->name) }}"
                        class="form-control form-control-sm @error('name') is-invalid @enderror"
                        placeholder="Enter role name"
                        required
                        @if(!empty($isProtectedRole)) readonly @endif
                    >

                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    @if(!empty($isProtectedRole))
                        <div class="form-text text-muted small">
                            Protected role name cannot be changed. Permissions may be updated by a super-admin only.
                        </div>
                    @endif
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label fw-semibold small mb-0">
                        <i class="fa fa-key text-primary me-1"></i>
                        Permissions
                    </label>

                    <span class="badge bg-light text-dark border">
                        {{ $permissions->count() }} available
                    </span>
                </div>

                <div class="border rounded p-2">
                    @if($permissions->count())
                        <div class="row g-2">
                            @foreach($permissions as $permission)
                                <div class="col-12 col-sm-6 col-lg-4">
                                    <label class="d-flex align-items-center gap-2 border rounded px-2 py-2 h-100 small">
                                        <input
                                            type="checkbox"
                                            name="permissions[]"
                                            value="{{ $permission->name }}"
                                            class="form-check-input mt-0"
                                            @checked(
                                                in_array(
                                                    $permission->name,
                                                    old('permissions', $rolePermissions)
                                                )
                                            )
                                        >
                                        <span>{{ $permission->name }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted small mb-0 py-2">
                            <i class="fa fa-info-circle me-1"></i>
                            No permissions available.
                        </p>
                    @endif
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-light border btn-sm">
                        Cancel
                    </a>

                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa fa-save me-1"></i> Update Role
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
