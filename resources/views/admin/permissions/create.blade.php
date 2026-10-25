@extends('app')

@section('content')

<div class="container-fluid py-3">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="fa fa-plus-circle text-primary me-2"></i>Create Permission
            </h2>
            <p class="text-muted mb-0">
                Add a new permission to control access within the system.
            </p>
        </div>

        <a href="{{ route('admin.permissions.index') }}" class="btn btn-outline-secondary">
            <i class="fa fa-arrow-left me-1"></i> Back to Permissions
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong><i class="fa fa-exclamation-circle me-1"></i>Please check your input.</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-12 col-md-9 col-lg-7 col-xl-6">

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                            <i class="fa fa-shield-alt fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="fw-semibold mb-1">New Permission Details</h5>
                            <small class="text-muted">Enter a unique permission name to continue.</small>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.permissions.store') }}">
                        @csrf

                        <div class="mb-4">
                            <label for="name" class="form-label fw-semibold">
                                Permission Name <span class="text-danger">*</span>
                            </label>

                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="fa fa-key text-muted"></i>
                                </span>
                                <input type="text"
                                       id="name"
                                       name="name"
                                       value="{{ old('name') }}"
                                       class="form-control @error('name') is-invalid @enderror"
                                       placeholder="e.g. user.create"
                                       required>
                            </div>

                            @error('name')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror

                            <div class="form-text">
                                Enter a descriptive identifier using the
                                <code>module.action</code> naming pattern.
                            </div>
                        </div>

                        <div class="alert alert-light border small mb-4">
                            <div class="fw-semibold mb-2">
                                <i class="fa fa-lightbulb text-warning me-1"></i> Examples
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <code class="border rounded px-2 py-1 bg-white">user.view</code>
                                <code class="border rounded px-2 py-1 bg-white">user.create</code>
                                <code class="border rounded px-2 py-1 bg-white">permission.edit</code>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-end flex-wrap gap-2">
                            <a href="{{ route('admin.permissions.index') }}"
                               class="btn btn-light border px-4">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fa fa-save me-1"></i> Save Permission
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

</div>

@endsection
