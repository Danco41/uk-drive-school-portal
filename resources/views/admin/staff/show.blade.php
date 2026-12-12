<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Profile | UK Drive School Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Staff Profile</h2>
            <p class="text-muted mb-0">View staff account information.</p>
        </div>

        <a href="{{ route('admin.staff.edit', $staff) }}" class="btn btn-primary">
            Edit Profile
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <h4 class="fw-bold mb-4">{{ $staff->name }}</h4>

            <div class="row g-4">

                <div class="col-md-6">
                    <label class="text-muted small">Full Name</label>
                    <div class="fw-semibold">{{ $staff->name }}</div>
                </div>

                <div class="col-md-6">
                    <label class="text-muted small">Email Address</label>
                    <div class="fw-semibold">{{ $staff->email }}</div>
                </div>

                <div class="col-md-6">
                    <label class="text-muted small">Phone Number</label>
                    <div class="fw-semibold">{{ $staff->phone }}</div>
                </div>

                <div class="col-md-6">
                    <label class="text-muted small">Staff Role</label>
                    <div class="fw-semibold">
                        {{ ucwords(str_replace('_', ' ', $staff->role)) }}
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="text-muted small">Account Status</label>
                    <div>
                        @if($staff->is_active)
                            <span class="badge bg-success">Active</span>
                        @else
                            <span class="badge bg-danger">Inactive</span>
                        @endif
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="text-muted small">Date Created</label>
                    <div class="fw-semibold">
                        {{ $staff->created_at?->format('d F Y, h:i A') }}
                    </div>
                </div>

            </div>

        </div>
    </div>

    <div class="mt-4">
        <a href="{{ route('admin.staff.index') }}" class="btn btn-outline-secondary">
            Back to Staff Directory
        </a>
    </div>

</div>

</body>
</html>
