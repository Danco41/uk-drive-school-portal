<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Instructor | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <a href="{{ route('admin.instructors.show', $instructor) }}"
               class="text-decoration-none">
                &larr; Back to Instructor Profile
            </a>

            <h3 class="fw-bold mt-3">Edit Instructor</h3>
            <p class="text-muted">Update instructor personal and professional information.</p>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST"
                          action="{{ route('admin.instructors.update', $instructor) }}">
                        @csrf
                        @method('PUT')

                        <h5 class="fw-bold mb-3">Personal Information</h5>

                        <div class="mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" class="form-control"
                                   value="{{ old('name', $instructor->name) }}" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email Address *</label>
                                <input type="email" name="email" class="form-control"
                                       value="{{ old('email', $instructor->email) }}" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone Number *</label>
                                <input type="text" name="phone" class="form-control"
                                       value="{{ old('phone', $instructor->phone) }}" required>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h5 class="fw-bold mb-3">Professional Information</h5>

                        <div class="mb-3">
                            <label class="form-label">Driving Licence Number</label>
                            <input type="text" name="driving_licence_number"
                                   class="form-control"
                                   value="{{ old('driving_licence_number', $instructor->driving_licence_number) }}">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ADI Registration Number</label>
                                <input type="text" name="adi_registration_number"
                                       class="form-control"
                                       value="{{ old('adi_registration_number', $instructor->adi_registration_number) }}">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Years of Experience</label>
                                <input type="number" name="years_of_experience"
                                       class="form-control" min="0" max="60"
                                       value="{{ old('years_of_experience', $instructor->years_of_experience) }}">
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.instructors.show', $instructor) }}"
                               class="btn btn-light">Cancel</a>

                            <button type="submit" class="btn btn-primary px-4">
                                Save Changes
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
