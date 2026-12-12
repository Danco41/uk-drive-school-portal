<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Time Off | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body { background:#f4f7fb; color:#263648; }
        .topbar { background:#102a43; color:white; padding:20px 0; }
        .main-card { border:0; border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,.05); }
        .btn-primary { background:#1769aa; border-color:#1769aa; }
        .table th { color:#64748b; font-size:13px; text-transform:uppercase; }
        .muted { color:#718096; }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-1">Instructor Time Off</h4>
            <small class="text-white-50">Manage holidays and temporary absences</small>
        </div>
        <a href="{{ route('admin.instructors.show', $instructor) }}"
           class="btn btn-outline-light btn-sm">
            <i class="bi bi-arrow-left"></i> Instructor Profile
        </a>
    </div>
</header>

<main class="container py-4">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card main-card mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="mb-1">{{ $instructor->name }}</h5>
                    <div class="muted">{{ $instructor->email }}</div>
                    <small class="muted">Instructor holiday and absence records</small>
                </div>

                <a href="{{ route('admin.instructors.time-off.create', $instructor) }}"
                   class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Add Time Off
                </a>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card main-card">
        <div class="card-body p-4">
            <h5 class="mb-3">Time-Off History</h5>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Date From</th>
                            <th>Date To</th>
                            <th>Time</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($timeOffs as $record)
                        <tr>
                            <td>{{ $record->start_date->format('d M Y') }}</td>
                            <td>{{ $record->end_date->format('d M Y') }}</td>
                            <td>
                                @if($record->start_time && $record->end_time)
                                    {{ \Carbon\Carbon::parse($record->start_time)->format('g:i A') }}
                                    –
                                    {{ \Carbon\Carbon::parse($record->end_time)->format('g:i A') }}
                                @else
                                    <span class="badge text-bg-secondary">Full Day</span>
                                @endif
                            </td>
                            <td>{{ $record->reason ?: 'Not specified' }}</td>
                            <td>
                                @if($record->is_active)
                                    <span class="badge text-bg-success">Active</span>
                                @else
                                    <span class="badge text-bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.instructors.time-off.edit', [$instructor, $record]) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <form method="POST"
                                      action="{{ route('admin.instructors.time-off.destroy', [$instructor, $record]) }}"
                                      class="d-inline"
                                      onsubmit="return confirm('Delete this time-off record?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="6" class="pt-0">
                                <small class="muted">{{ $record->notes }}</small>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-calendar-x fs-1 text-secondary"></i>
                                <h6 class="mt-3">No time-off records</h6>
                                <p class="muted mb-0">This instructor has no recorded holidays or absences.</p>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{ $timeOffs->links('pagination::bootstrap-5') }}
        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
