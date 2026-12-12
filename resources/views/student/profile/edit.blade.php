<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f7fb;
            color: #243447;
            font-family: Arial, sans-serif;
        }
        .topbar {
            background: #102a43;
            color: white;
            padding: 20px 0;
        }
        .panel {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
            margin-bottom: 22px;
        }
        .muted { color: #718096; }
        .btn-primary {
            background: #1769aa;
            border-color: #1769aa;
        }
        .form-label { font-weight: 600; }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-1">UK Drive School</h4>
            <small>Student Account Management</small>
        </div>
        <a href="{{ url('/student/dashboard') }}" class="btn btn-outline-light btn-sm">
            Back to Dashboard
        </a>
    </div>
</header>

<main class="container py-5">

    <div class="mb-4">
        <h2 class="fw-bold mb-1">My Profile</h2>
        <p class="muted mb-0">Manage your personal information and account security.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('password_success'))
        <div class="alert alert-success">{{ session('password_success') }}</div>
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

    <div class="panel">
        <h5 class="fw-bold mb-1">Personal Information</h5>
        <p class="muted mb-4">Update your registered student details.</p>

        <form method="POST" action="{{ route('student.profile.update') }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control"
                       value="{{ old('name', $student->name) }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control"
                       value="{{ old('email', $student->email) }}" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control"
                       value="{{ old('phone', $student->phone) }}" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Account Role</label>
                <input type="text" class="form-control"
                       value="Student" disabled>
                <small class="muted">Your account role cannot be changed here.</small>
            </div>

            <div class="mb-4">
                <label class="form-label">Account Status</label>
                <input type="text" class="form-control"
                       value="{{ $student->is_active ? 'Active' : 'Inactive' }}" disabled>
            </div>

            <button type="submit" class="btn btn-primary">
                Save Profile Changes
            </button>
        </form>
    </div>

    <div class="panel">
        <h5 class="fw-bold mb-1">Change Password</h5>
        <p class="muted mb-4">Choose a strong password to protect your account.</p>

        <form method="POST" action="{{ route('student.profile.password') }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password"
                       class="form-control" autocomplete="current-password" required>
            </div>

            <div class="mb-3">
                <label class="form-label">New Password</label>
                <input type="password" name="password"
                       class="form-control" autocomplete="new-password" required>
                <small class="muted">At least 8 characters, including uppercase, lowercase and numbers.</small>
            </div>

            <div class="mb-4">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="password_confirmation"
                       class="form-control" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn btn-primary">
                Change Password
            </button>
        </form>
    </div>

</main>

<footer class="text-center py-4 muted">
    © {{ date('Y') }} UK Drive School. All rights reserved.
</footer>

</body>
</html>
