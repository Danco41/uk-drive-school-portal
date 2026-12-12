<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instructor Profile | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold mb-1">Instructor Profile</h3>
            <p class="text-muted mb-0">Manage instructor information and working schedules.</p>
        </div>

        <a href="{{ route('admin.instructors.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Instructors
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                     style="width:65px;height:65px;font-size:25px;">
                    {{ strtoupper(substr($instructor->name, 0, 1)) }}
                </div>

                <div>
                    <h4 class="fw-bold mb-1">{{ $instructor->name }}</h4>
                    <span class="badge bg-primary">Driving Instructor</span>

                    @if($instructor->is_active)
                        <span class="badge bg-success">Active</span>
                    @else
                        <span class="badge bg-danger">Inactive</span>
                    @endif
                </div>
            </div>

            <hr>

            <h5 class="fw-bold mb-3">Personal Information</h5>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <small class="text-muted">Full Name</small>
                    <div class="fw-semibold">{{ $instructor->name }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Email Address</small>
                    <div class="fw-semibold">{{ $instructor->email }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Phone Number</small>
                    <div class="fw-semibold">{{ $instructor->phone ?: 'Not provided' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Account Created</small>
                    <div class="fw-semibold">{{ $instructor->created_at->format('d M Y') }}</div>
                </div>
            </div>

            <hr>

            <h5 class="fw-bold mb-3">Professional Information</h5>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <small class="text-muted">Driving Licence Number</small>
                    <div class="fw-semibold">
                        {{ $instructor->driving_licence_number ?: 'Not provided' }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">ADI Registration Number</small>
                    <div class="fw-semibold">
                        {{ $instructor->adi_registration_number ?: 'Not provided' }}
                    </div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Years of Experience</small>
                    <div class="fw-semibold">
                        {{ $instructor->years_of_experience !== null
                            ? $instructor->years_of_experience . ' years'
                            : 'Not provided' }}
                    </div>
                </div>
            </div>

            <hr>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.instructors.edit', $instructor) }}"
                   class="btn btn-primary">
                    <i class="bi bi-pencil-square"></i> Edit Instructor
                </a>

                <a href="{{ route('admin.instructors.availability.index', $instructor) }}"
                   class="btn btn-success">
                    <i class="bi bi-calendar-week"></i> Manage Availability
                </a>

                <a href="{{ route('admin.instructors.time-off.index', $instructor) }}"
                   class="btn btn-warning">
                    <i class="bi bi-calendar-x"></i> Manage Holidays & Leave
                </a>

                <a href="{{ route('admin.instructors.index') }}"
                   class="btn btn-light">
                    Back to List
                </a>
            </div>

        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded bg-primary-subtle text-primary p-3">
                    <i class="bi bi-calendar-check fs-3"></i>
                </div>

                <div>
                    <h5 class="fw-bold mb-1">Weekly Working Schedule</h5>
                    <p class="text-muted mb-0">
                        Configure the days and hours this instructor accepts lessons.
                    </p>
                </div>
            </div>

            <div class="mt-3">
                <a href="{{ route('admin.instructors.availability.index', $instructor) }}"
                   class="text-decoration-none fw-semibold">
                    View and manage working hours
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

</div>

</body>
</html>
