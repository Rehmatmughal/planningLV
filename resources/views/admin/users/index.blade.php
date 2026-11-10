@extends('app')

@section('content')

@php
    $currentUser = auth()->user();
    $isSuperAdmin = $currentUser && $currentUser->hasRole('super-admin');
    $superAdminCount = \App\Models\User::role('super-admin')->count();
    $adminCount = \App\Models\User::role('admin')->count();
@endphp

<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2">
                    <i class="fa fa-users fa-lg"></i>
                </div>
                <h2 class="fw-bold mb-0">User Management</h2>
            </div>
            <p class="text-muted mb-0">
                Manage system users, assigned roles and account permissions.
            </p>
        </div>

        @can('user.create')
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary px-3 py-2 shadow-sm">
                <i class="fa fa-user-plus me-2"></i>Create User
            </a>
        @endcan
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fa fa-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fa fa-exclamation-circle me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="row g-2 mb-3">

            <!-- <div class="card border-0 shadow-sm h-100 rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small fw-semibold mb-1">
                                REGISTERED USERS
                            </p>
                            <h4 class="fw-bold mb-1">{{ $users->count() }}</h4>
                            <small class="text-muted">User accounts in this listing</small>
                        </div>

                        <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2">
                            <i class="fa fa-users fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div> -->
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100 rounded-2">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small fw-semibold mb-2">REGISTERED USERS</p>
                            <h4 class="fw-bold mb-1">{{ $users->count() }}</h4>
                            <small class="text-muted">User accounts in this listing</small>
                        </div>
                        <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2">
                            <i class="fa fa-users fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100 rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small fw-semibold mb-2">AVAILABLE PERMISSIONS</p>
                            <h4 class="fw-bold mb-1">{{ $permissions->count() }}</h4>
                            <small class="text-muted">Permissions listed below</small>
                        </div>
                        <div class="bg-success bg-opacity-10 text-success rounded-3 p-3">
                            <i class="fa fa-shield-alt fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100 rounded-3">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted small fw-semibold mb-2">YOUR ACCOUNT ROLE</p>
                            <h5 class="fw-bold mb-1">
                                {{ $currentUser->getRoleNames()->map(fn($role) => ucwords(str_replace('-', ' ', $role)))->join(', ') ?: 'No role assigned' }}
                            </h5>
                            <small class="text-muted">Your assigned system role</small>
                        </div>
                        <div class="bg-warning bg-opacity-10 text-warning rounded-3 p-3">
                            <i class="fa fa-user-shield fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- Registered Users --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">

        <div class="card-header bg-white border-bottom py-3 px-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-1">Registered Users</h5>
                    <small class="text-muted">View and manage user accounts and roles.</small>
                </div>

                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                    {{ $users->count() }} Users
                </span>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <!-- <thead class="table-light">
                        <tr>
                            <th class="ps-4 py-3" style="width: 70px;">#</th>
                            <th class="py-3">User</th>
                            <th class="py-3">Email Address</th>
                            <th class="py-3">Assigned Role</th>
                            <th class="text-end pe-4 py-3" style="min-width: 180px;">Actions</th>
                        </tr>
                    </thead> -->
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3 py-2" style="width: 70px;">#</th>
                            <th class="py-2">User</th>
                            <th class="py-2">Email Address</th>
                            <th class="py-2">Assigned Role</th>
                            <th class="text-end pe-3 py-2" style="min-width: 180px;">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                    @forelse ($users as $user)

                        @php
                            $isSelf = $currentUser && $currentUser->id === $user->id;
                            $targetIsProtected = $user->hasAnyRole(['admin', 'super-admin']);

                            $canEditTarget = $isSuperAdmin
                                || (!$isSelf && !$targetIsProtected);

                            $canDeleteTarget = !$isSelf
                                && (
                                    $isSuperAdmin
                                    || !$targetIsProtected
                                )
                                && (
                                    !$user->hasRole('super-admin')
                                    || $superAdminCount > 1
                                )
                                && (
                                    !$user->hasRole('admin')
                                    || $adminCount > 1
                                );
                        @endphp

                        <tr>
                            <td class="ps-4 text-muted">{{ $loop->iteration }}</td>

                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                                         style="width: 34px; height: 34px;">
                                        <i class="fa fa-user"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark">
                                            {{ $user->name }}
                                        </div>

                                        @if ($isSelf)
                                            <span class="badge bg-info bg-opacity-10 text-info mt-1">
                                                You
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="text-muted">
                                    <i class="fa fa-envelope me-1"></i>
                                    {{ $user->email }}
                                </span>
                            </td>

                            <td>
                                @forelse ($user->getRoleNames() as $roleName)
                                    @php
                                        $roleBadge = match ($roleName) {
                                            'super-admin' => 'bg-danger',
                                            'admin' => 'bg-primary',
                                            'staff' => 'bg-success',
                                            'guest' => 'bg-secondary',
                                            default => 'bg-info text-dark',
                                        };
                                    @endphp

                                    <span class="badge {{ $roleBadge }} rounded-pill px-3 py-2 mb-1">
                                        {{ ucwords(str_replace('-', ' ', $roleName)) }}
                                    </span>
                                @empty
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2">
                                        No Role
                                    </span>
                                @endforelse
                            </td>

                            <td class="text-end pe-4">
                                <div class="d-inline-flex flex-wrap gap-2 justify-content-end">

                                    @can('user.edit')
                                        @if ($canEditTarget)
                                            <a href="{{ route('admin.users.edit', $user) }}"
                                               class="btn btn-sm btn-outline-primary"
                                               title="Edit user">
                                                <i class="fa fa-edit me-1"></i>Edit
                                            </a>
                                        @endif
                                    @endcan

                                    @can('user.delete')
                                        @if ($canDeleteTarget)
                                            <form action="{{ route('admin.users.destroy', $user) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-danger"
                                                        title="Delete user">
                                                    <i class="fa fa-trash me-1"></i>Delete
                                                </button>
                                            </form>
                                        @endif
                                    @endcan

                                    @if (
                                        (!$canEditTarget || !auth()->user()->can('user.edit'))
                                        && (!$canDeleteTarget || !auth()->user()->can('user.delete'))
                                    )
                                        <span class="text-muted small">
                                            <i class="fa fa-lock me-1"></i>No actions
                                        </span>
                                    @endif

                                </div>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="mb-3">
                                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-muted"
                                         style="width: 75px; height: 75px;">
                                        <i class="fa fa-users fa-2x"></i>
                                    </div>
                                </div>

                                <h6 class="fw-bold mb-2">No Users Found</h6>
                                <p class="text-muted small mb-3">
                                    There are currently no user accounts to display.
                                </p>

                                @can('user.create')
                                    <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
                                        <i class="fa fa-user-plus me-1"></i>Create First User
                                    </a>
                                @endcan
                            </td>
                        </tr>

                    @endforelse
                    </tbody>

                </table>
            </div>
        </div>

        <div class="card-footer bg-white border-top py-3 px-4">
            <small class="text-muted">
                <i class="fa fa-info-circle me-1"></i>
                User actions are displayed according to your assigned permissions and role restrictions.
            </small>
        </div>

    </div>

    {{-- My Permissions --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">

        <div class="card-header bg-white border-bottom py-3 px-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-1">
                        <i class="fa fa-shield-alt text-primary me-2"></i>My Permissions
                    </h5>
                    <small class="text-muted">
                        Review the permissions available to your current account.
                    </small>
                </div>

                <span class="badge bg-light text-dark border rounded-pill px-3 py-2">
                    {{ $permissions->count() }} Permissions
                </span>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 py-3">Permission Name</th>
                            <th class="text-center py-3" style="width: 180px;">Access Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($permissions as $permission)
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="bg-light text-primary rounded-2 p-2">
                                            <i class="fa fa-key"></i>
                                        </span>
                                        <span class="fw-medium">{{ $permission->name }}</span>
                                    </div>
                                </td>

                                <td class="text-center">
                                    @can($permission->name)
                                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2">
                                            <i class="fa fa-check-circle me-1"></i> Granted
                                        </span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-3 py-2">
                                            <i class="fa fa-times-circle me-1"></i> Not Granted
                                        </span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center py-4">
                                    <i class="fa fa-info-circle text-muted me-1"></i>
                                    <span class="text-muted">No permissions available to display.</span>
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
