<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instructor Availability | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7fb; }
        .page-card { border: 0; border-radius: 14px; }
        .day-name { font-weight: 700; color: #243b53; }
        .time-slot {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e8f5ee;
            color: #176b42;
            padding: 8px 12px;
            border-radius: 8px;
            margin: 4px;
            font-size: 14px;
        }
        .empty-day { color: #9aa5b1; font-size: 14px; }
    </style>
</head>
<body>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Instructor Availability</h3>
            <p class="text-muted mb-0">Manage weekly working hours and lesson availability.</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('admin.instructors.show', $instructor) }}"
               class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Profile
            </a>

            <a href="{{ route('admin.instructors.availability.create', $instructor) }}"
               class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Working Hours
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card page-card shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                     style="width:55px;height:55px;font-size:22px;">
                    {{ strtoupper(substr($instructor->name, 0, 1)) }}
                </div>

                <div>
                    <h5 class="fw-bold mb-1">{{ $instructor->name }}</h5>
                    <div class="text-muted small">{{ $instructor->email }}</div>
                    <span class="badge bg-primary mt-1">Driving Instructor</span>
                    @if(!$instructor->is_active)
                        <span class="badge bg-danger mt-1">Inactive Account</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card page-card shadow-sm">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="fw-bold mb-1">Weekly Working Schedule</h5>
                    <p class="text-muted small mb-0">
                        All configured working periods for this instructor.
                    </p>
                </div>
                <i class="bi bi-calendar-week text-primary fs-2"></i>
            </div>

            @php
                $days = [
                    1 => 'Monday',
                    2 => 'Tuesday',
                    3 => 'Wednesday',
                    4 => 'Thursday',
                    5 => 'Friday',
                    6 => 'Saturday',
                    7 => 'Sunday',
                ];
            @endphp

            @foreach($days as $dayNumber => $dayName)
                @php
                    $daySlots = $availabilities->where('day_of_week', $dayNumber);
                @endphp

                <div class="row align-items-start py-3 border-bottom">
                    <div class="col-md-3 mb-2 mb-md-0">
                        <div class="day-name">{{ $dayName }}</div>
                    </div>

                    <div class="col-md-7">
                        @forelse($daySlots as $slot)
                            <div class="time-slot">
                                <i class="bi bi-clock"></i>
                                {{ \Carbon\Carbon::parse($slot->start_time)->format('g:i A') }}
                                –
                                {{ \Carbon\Carbon::parse($slot->end_time)->format('g:i A') }}

                                @if(!$slot->is_active)
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </div>
                        @empty
                            <span class="empty-day">No working hours configured</span>
                        @endforelse
                    </div>

                    <div class="col-md-2 text-md-end mt-2 mt-md-0">
                        @foreach($daySlots as $slot)
                            <div class="d-flex justify-content-md-end gap-2 mb-2">
                                <a href="{{ route('admin.instructors.availability.edit', [$instructor, $slot]) }}"
                                   class="btn btn-sm btn-outline-primary"
                                   title="Edit working hours">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <form method="POST"
                                      action="{{ route('admin.instructors.availability.destroy', [$instructor, $slot]) }}"
                                      onsubmit="return confirm('Are you sure you want to delete this working period?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                            title="Delete working hours">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if($availabilities->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-calendar-x text-muted" style="font-size:45px;"></i>
                    <h5 class="fw-bold mt-3">No Working Hours Yet</h5>
                    <p class="text-muted">Start by adding this instructor's available days and hours.</p>

                    <a href="{{ route('admin.instructors.availability.create', $instructor) }}"
                       class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Configure Availability
                    </a>
                </div>
            @endif

        </div>
    </div>

    <div class="alert alert-info mt-4 border-0">
        <i class="bi bi-info-circle me-2"></i>
        Multiple working periods can be configured for the same day.
        Overlapping active periods are not allowed.
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
