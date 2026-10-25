@extends('app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Database Backups</h1>
            <p class="text-muted mb-0">
                Create and download database backups.
            </p>
        </div>

        @can('database-backup.create')
            <form
                action="{{ route('admin.database-backups.create') }}"
                method="POST"
                onsubmit="return confirm('Are you sure you want to create a new database backup?');"
            >
                @csrf

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-database-add me-1"></i>
                    Create New Backup
                </button>
            </form>
        @endcan
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert"
                    aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert"
                    aria-label="Close"></button>
        </div>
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

    <div class="card shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h5 mb-0">Available Backup Files</h2>
        </div>

        <div class="card-body p-0">
            @if (empty($backups))
                <div class="text-center py-5">
                    <i class="bi bi-database display-5 text-muted"></i>

                    <h3 class="h6 mt-3">No backup files found</h3>

                    <p class="text-muted mb-0">
                        Create a new backup to see it listed here.
                    </p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="ps-3">#</th>
                                <th scope="col">Backup File</th>
                                <th scope="col">File Size</th>
                                <th scope="col">Created</th>
                                <th scope="col" class="text-end pe-3">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($backups as $backup)
                                <tr>
                                    <td class="ps-3">
                                        {{ $loop->iteration }}
                                    </td>

                                    <td>
                                        <i class="bi bi-file-earmark-zip me-1 text-primary"></i>
                                        <span class="fw-semibold">
                                            {{ $backup['name'] }}
                                        </span>
                                    </td>

                                    <td>
                                        @if (is_numeric($backup['size']))
                                            {{ number_format($backup['size'] / 1048576, 2) }} MB
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td>
                                        @if (!empty($backup['created_at']))
                                            {{ \Carbon\Carbon::createFromTimestamp($backup['created_at'])->format('d M Y, h:i A') }}
                                        @else
                                            —
                                        @endif
                                    </td>

                                    <td class="text-end pe-3">
                                        @can('database-backup.download')
                                            <a
                                                href="{{ route('admin.database-backups.download', ['filename' => $backup['name']]) }}"
                                                class="btn btn-sm btn-outline-primary"
                                            >
                                                <i class="bi bi-download me-1"></i>
                                                Download
                                            </a>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card-footer bg-white text-muted small">
            Backup files are stored outside the public web directory.
            This dashboard does not provide restore or delete actions.
        </div>
    </div>

</div>
@endsection
