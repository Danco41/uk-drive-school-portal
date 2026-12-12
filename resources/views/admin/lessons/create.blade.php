<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Lesson Type | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="mb-4">
                <a href="{{ route('admin.lessons.index') }}" class="text-decoration-none">
                    <i class="bi bi-arrow-left"></i> Back to Lessons
                </a>
                <h2 class="fw-bold mt-3">Add New Lesson</h2>
                <p class="text-muted">Enter the lesson details, duration and price.</p>
            </div>

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.lessons.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Lesson Name</label>
                            <input type="text" name="name"
                                   class="form-control"
                                   value="{{ old('name') }}"
                                   placeholder="e.g. Beginner Driving Lesson"
                                   maxlength="255" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea name="description" class="form-control"
                                      rows="4"
                                      placeholder="Describe what this lesson includes...">{{ old('description') }}</textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Duration (Minutes)</label>
                                <input type="number" name="duration_minutes"
                                       class="form-control"
                                       value="{{ old('duration_minutes', 60) }}"
                                       min="15" max="600" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Price (£ GBP)</label>
                                <input type="number" name="price_gbp"
                                       class="form-control"
                                       value="{{ old('price_gbp') }}"
                                       min="0.01" max="99999999.99"
                                       step="0.01" placeholder="35.00" required>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-3">
                            <a href="{{ route('admin.lessons.index') }}"
                               class="btn btn-light">Cancel</a>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i> Save Lesson
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
