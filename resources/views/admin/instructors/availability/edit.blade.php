<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Working Hours | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7fb; }
        .form-card { border: 0; border-radius: 14px; }
        .form-label { font-weight: 600; color: #334e68; }
    </style>
</head>
<body>

<div class="container py-5">

    <div class="mb-4">
        <a href="{{ route('admin.instructors.availability.index', $instructor) }}"
           class="text-decoration-none text-secondary">
            <i class="bi bi-arrow-left"></i> Back to Availability
        </a>

        <h3 class="fw-bold mt-3 mb-1">Edit Working Hours</h3>
        <p class="text-muted mb-0">
            Update the working schedule for {{ $instructor->name }}.
        </p>
    </div>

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

    <div class="card form-card shadow-sm">
        <div class="card-body p-4 p-md-5">

            <div class="mb-4">
                <div class="fw-bold">{{ $instructor->name }}</div>
                <div class="text-muted small">{{ $instructor->email }}</div>
            </div>

            <hr class="mb-4">

            <form method="POST"
                  action="{{ route('admin.instructors.availability.update', [$instructor, $availability]) }}">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label for="day_of_week" class="form-label">Working Day</label>

                    <select name="day_of_week" id="day_of_week"
                            class="form-select form-select-lg" required>
                        @foreach([
                            1 => 'Monday',
                            2 => 'Tuesday',
                            3 => 'Wednesday',
                            4 => 'Thursday',
                            5 => 'Friday',
                            6 => 'Saturday',
                            7 => 'Sunday'
                        ] as $number => $day)
                            <option value="{{ $number }}"
                                {{ old('day_of_week', $availability->day_of_week) == $number ? 'selected' : '' }}>
                                {{ $day }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <label for="start_time" class="form-label">Starting Time</label>
                        <input type="time"
                               name="start_time"
                               id="start_time"
                               class="form-control form-control-lg"
                               value="{{ old('start_time', substr($availability->start_time, 0, 5)) }}"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="end_time" class="form-label">Ending Time</label>
                        <input type="time"
                               name="end_time"
                               id="end_time"
                               class="form-control form-control-lg"
                               value="{{ old('end_time', substr($availability->end_time, 0, 5)) }}"
                               required>
                    </div>
                </div>

                <div class="alert alert-info mt-4">
                    <i class="bi bi-info-circle me-2"></i>
                    The ending time must be later than the starting time.
                    Working periods on the same day cannot overlap.
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-check-circle me-1"></i> Update Working Hours
                    </button>

                    <a href="{{ route('admin.instructors.availability.index', $instructor) }}"
                       class="btn btn-light btn-lg">
                        Cancel
                    </a>
                </div>

            </form>
        </div>
    </div>

</div>

</body>
</html>
