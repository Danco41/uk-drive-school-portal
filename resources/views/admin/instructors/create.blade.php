<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Instructor | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="mb-4">
                <a href="{{ route('admin.instructors.index') }}" class="text-decoration-none">
                    &larr; Back to Instructors
                </a>
                <h3 class="fw-bold mt-3">Add New Instructor</h3>
                <p class="text-muted">Create an instructor account and professional profile.</p>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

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

                    <form method="POST" action="{{ route('admin.instructors.store') }}">
                        @csrf

                        <h5 class="fw-bold mb-3">Personal Information</h5>

                        <div class="mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" class="form-control"
                                   value="{{ old('name') }}" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Address *</label>
                                <input type="email" name="email" class="form-control"
                                       value="{{ old('email') }}" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone Number *</label>
                                <input type="text" name="phone" class="form-control"
                                       value="{{ old('phone') }}" required>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h5 class="fw-bold mb-3">Professional Information</h5>

                        <div class="mb-3">
                            <label class="form-label">Driving Licence Number</label>
                            <input type="text" name="driving_licence_number"
                                   class="form-control"
                                   value="{{ old('driving_licence_number') }}">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ADI Registration Number</label>
                                <input type="text" name="adi_registration_number"
                                       class="form-control"
                                       value="{{ old('adi_registration_number') }}">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Years of Experience</label>
                                <input type="number" name="years_of_experience"
                                       class="form-control" min="0" max="60"
                                       value="{{ old('years_of_experience') }}">
                            </div>
                        </div>

                        <hr class="my-4">

                        <h5 class="fw-bold mb-3">Login Credentials</h5>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password *</label>
                                <input type="password" name="password"
                                       class="form-control" required minlength="8">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirm Password *</label>
                                <input type="password" name="password_confirmation"
                                       class="form-control" required minlength="8">
                            </div>
                        </div>

                        <div class="alert alert-info small">
                            The instructor will be able to log in using the email and password created here.
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.instructors.index') }}"
                               class="btn btn-light">Cancel</a>

                            <button type="submit" class="btn btn-primary px-4">
                                Create Instructor Account
                            </button>
                        </div>

                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>
