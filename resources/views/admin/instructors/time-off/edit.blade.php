<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Instructor Time Off | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body { background:#f4f7fb; color:#263648; }
        .topbar { background:#102a43; color:white; padding:20px 0; }
        .main-card { border:0; border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,.05); }
        .btn-primary { background:#1769aa; border-color:#1769aa; }
        .muted { color:#718096; }
        .form-label { font-weight:600; }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container">
        <h4 class="mb-1">Edit Instructor Time Off</h4>
        <small class="text-white-50">Update holiday or absence details</small>
    </div>
</header>

<main class="container py-4">

    <div class="mb-3">
        <a href="{{ route('admin.instructors.time-off.index', $instructor) }}"
           class="text-decoration-none">
            <i class="bi bi-arrow-left"></i> Back to Time-Off Records
        </a>
    </div>

    <div class="card main-card">
        <div class="card-body p-4 p-md-5">

            <h5 class="mb-1">{{ $instructor->name }}</h5>
            <p class="muted mb-4">Update this instructor's unavailable dates and times.</p>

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

            <form method="POST"
                  action="{{ route('admin.instructors.time-off.update', [$instructor, $timeOff]) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Start Date *</label>
                        <input type="date"
                               name="start_date"
                               class="form-control"
                               value="{{ old('start_date', $timeOff->start_date->format('Y-m-d')) }}"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">End Date *</label>
                        <input type="date"
                               name="end_date"
                               class="form-control"
                               value="{{ old('end_date', $timeOff->end_date->format('Y-m-d')) }}"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Start Time</label>
                        <input type="time"
                               name="start_time"
                               class="form-control"
                               value="{{ old('start_time', $timeOff->start_time ? substr($timeOff->start_time, 0, 5) : '') }}">
                        <small class="muted">Leave empty for full-day absence.</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">End Time</label>
                        <input type="time"
                               name="end_time"
                               class="form-control"
                               value="{{ old('end_time', $timeOff->end_time ? substr($timeOff->end_time, 0, 5) : '') }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Reason</label>
                        <select name="reason" class="form-select">
                            <option value="">Select reason</option>

                            @foreach([
                                'Annual Leave',
                                'Public Holiday',
                                'Sick Leave',
                                'Personal Commitment',
                                'Training',
                                'Other'
                            ] as $reason)
                                <option value="{{ $reason }}"
                                    @selected(old('reason', $timeOff->reason) === $reason)>
                                    {{ $reason }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Additional Notes</label>
                        <textarea name="notes"
                                  class="form-control"
                                  rows="4"
                                  placeholder="Enter additional information...">{{ old('notes', $timeOff->notes) }}</textarea>
                    </div>

                </div>

                <div class="alert alert-info mt-4">
                    <i class="bi bi-info-circle me-2"></i>
                    Leave both time fields empty for a full-day absence.
                    For partial-day absence, enter both times.
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-1"></i> Update Time Off
                    </button>

                    <a href="{{ route('admin.instructors.time-off.index', $instructor) }}"
                       class="btn btn-outline-secondary px-4">
                        Cancel
                    </a>
                </div>

            </form>
        </div>
    </div>

</main>

</body>
</html>
