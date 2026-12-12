<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Student | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
        }

        .form-card {
            background: white;
            border-radius: 14px;
            padding: 35px;
            box-shadow: 0 3px 18px rgba(0,0,0,.05);
            max-width: 750px;
            margin: 35px auto;
        }

        .form-label {
            font-weight: 600;
        }

        .btn-primary {
            background: #1769aa;
            border-color: #1769aa;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="form-card">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1">Register New Student</h3>
                <p class="text-muted mb-0">Create a student account.</p>
            </div>

            <a href="{{ route('admin.students.index') }}"
               class="btn btn-outline-secondary">
                Back to Students
            </a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                <strong>Please correct the following errors:</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.students.store') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label">Student Full Name</label>
                <input type="text" name="name"
                       class="form-control"
                       value="{{ old('name') }}"
                       placeholder="Enter student's full name"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email"
                       class="form-control"
                       value="{{ old('email') }}"
                       placeholder="Enter email address"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="tel" name="phone"
                       class="form-control"
                       value="{{ old('phone') }}"
                       placeholder="Enter phone number"
                       required>
            </div>

            <hr class="my-4">

            <h6 class="fw-bold mb-3">Account Security</h6>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password"
                       class="form-control"
                       placeholder="Minimum 8 characters"
                       required>
            </div>

            <div class="mb-4">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="password_confirmation"
                       class="form-control"
                       placeholder="Enter password again"
                       required>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    Register Student
                </button>

                <a href="{{ route('admin.students.index') }}"
                   class="btn btn-light border">
                    Cancel
                </a>
            </div>

        </form>

    </div>

</div>

</body>
</html>
