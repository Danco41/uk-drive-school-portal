<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rescheduling Fees | UK Drive School Portal</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }
        .topbar {
            background: #172554;
            color: white;
            padding: 18px 25px;
        }
        .main-container {
            max-width: 1100px;
            margin: 35px auto;
            padding: 0 15px;
        }
        .settings-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,.06);
            margin-bottom: 25px;
        }
        .form-label {
            font-weight: 600;
        }
        .table th {
            white-space: nowrap;
            background: #f8fafc;
        }
        .status-active {
            background: #dcfce7;
            color: #166534;
        }
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <strong><i class="bi bi-car-front-fill me-2"></i> UK Drive School Portal</strong>

        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-light btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Dashboard
        </a>
    </div>
</header>

<main class="main-container">

    <div class="mb-4">
        <h3><i class="bi bi-clock-history me-2"></i> Rescheduling Fee Management</h3>
        <p class="text-muted">
            Configure the percentage students pay when requesting changes to their lesson schedules.
        </p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="settings-card">
        <h5 class="mb-3">
            <i class="bi bi-plus-circle me-2"></i> Add New Fee Band
        </h5>

        <form method="POST" action="{{ route('admin.reschedule-fee-bands.store') }}">
            @csrf

            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Minimum Notice (Hours)</label>
                    <input type="number" name="min_hours_before"
                        class="form-control" min="0" max="1000000"
                        value="{{ old('min_hours_before') }}" required>
                    <div class="form-text">Inclusive lower limit.</div>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">Maximum Notice (Hours)</label>
                    <input type="number" name="max_hours_before"
                        class="form-control" min="1" max="1000000"
                        value="{{ old('max_hours_before') }}">
                    <div class="form-text">Leave empty for no upper limit.</div>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">Fee Percentage (%)</label>
                    <input type="number" name="percentage"
                        class="form-control" min="0" max="100"
                        step="0.01" value="{{ old('percentage') }}" required>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">Status</label>
                    <select name="is_active" class="form-select" required>
                        <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Add Fee Band
            </button>
        </form>
    </div>

    <div class="settings-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h5 class="mb-0">
                <i class="bi bi-list-ul me-2"></i> Configured Fee Bands
            </h5>
            <span class="text-muted small">
                {{ $bands->count() }} fee band(s)
            </span>
        </div>

        @if($bands->isEmpty())
            <div class="alert alert-warning mb-0">
                No rescheduling fee bands have been configured.
                Students will not be able to submit rescheduling requests until
                an applicable active fee band is created.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Notice Period</th>
                            <th>Fee</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($bands as $band)
                            <tr>
                                <td>
                                    <strong>{{ number_format($band->min_hours_before) }} hours</strong>
                                    to
                                    <strong>
                                        {{ $band->max_hours_before !== null
                                            ? number_format($band->max_hours_before) . ' hours'
                                            : 'Unlimited' }}
                                    </strong>
                                    <div class="small text-muted">
                                        Minimum inclusive; maximum exclusive.
                                    </div>
                                </td>

                                <td>
                                    <span class="fw-bold text-primary">
                                        {{ number_format((float) $band->percentage, 2) }}%
                                    </span>
                                </td>

                                <td>
                                    @if($band->is_active)
                                        <span class="badge status-active">Active</span>
                                    @else
                                        <span class="badge status-inactive">Inactive</span>
                                    @endif
                                </td>

                                <td>
                                    {{ $band->creator?->name ?? 'System' }}
                                </td>

                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editBand{{ $band->id }}">
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>

                                        <form method="POST"
                                            action="{{ route('admin.reschedule-fee-bands.toggle', $band) }}">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                class="btn btn-sm {{ $band->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                                {{ $band->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>

                                        <form method="POST"
                                            action="{{ route('admin.reschedule-fee-bands.destroy', $band) }}"
                                            onsubmit="return confirm('Delete this fee band? Existing rescheduling requests will retain their fee snapshots.');">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            <div class="modal fade" id="editBand{{ $band->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST"
                                            action="{{ route('admin.reschedule-fee-bands.update', $band) }}">
                                            @csrf
                                            @method('PUT')

                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Fee Band #{{ $band->id }}</h5>
                                                <button type="button" class="btn-close"
                                                    data-bs-dismiss="modal"></button>
                                            </div>

                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Minimum Notice (Hours)</label>
                                                    <input type="number" name="min_hours_before"
                                                        class="form-control" min="0" max="1000000"
                                                        value="{{ $band->min_hours_before }}" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Maximum Notice (Hours)</label>
                                                    <input type="number" name="max_hours_before"
                                                        class="form-control" min="1" max="1000000"
                                                        value="{{ $band->max_hours_before }}">
                                                    <div class="form-text">Leave empty for no upper limit.</div>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Fee Percentage (%)</label>
                                                    <input type="number" name="percentage"
                                                        class="form-control" min="0" max="100"
                                                        step="0.01" value="{{ $band->percentage }}" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Status</label>
                                                    <select name="is_active" class="form-select" required>
                                                        <option value="1" {{ $band->is_active ? 'selected' : '' }}>Active</option>
                                                        <option value="0" {{ ! $band->is_active ? 'selected' : '' }}>Inactive</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-light border"
                                                    data-bs-dismiss="modal">Cancel</button>

                                                <button type="submit" class="btn btn-primary">
                                                    Save Changes
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="alert alert-info">
        <h6><i class="bi bi-info-circle me-2"></i> Fee policy information</h6>
        <ul class="mb-0">
            <li>Fee percentages are calculated against the original lesson price.</li>
            <li>Minimum notice is inclusive; maximum notice is exclusive.</li>
            <li>Only active fee bands are used to calculate student fees.</li>
            <li>Active notice periods must not overlap.</li>
            <li>Existing requests retain their original fee calculations when policies change.</li>
            <li>If no active band covers a student's notice period, the request is blocked.</li>
        </ul>
    </div>

    <p class="text-muted small">
        <i class="bi bi-shield-lock me-1"></i>
        Only authorised administrators can configure rescheduling fees.
    </p>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
