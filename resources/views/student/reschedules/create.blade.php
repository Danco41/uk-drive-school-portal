<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reschedule Lesson | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f4f7fb; color:#243447; font-family:Arial,sans-serif; }
        .topbar { background:#102a43; color:white; padding:20px 0; }
        .panel { background:white; border-radius:12px; padding:25px; box-shadow:0 3px 15px rgba(0,0,0,.05); }
        .muted { color:#718096; }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container">
        <h4 class="mb-1">UK Drive School</h4>
        <small>Request Lesson Rescheduling</small>
    </div>
</header>

<main class="container py-5">

    <div class="mb-4">
        <h2 class="fw-bold">Reschedule Lesson</h2>
        <p class="muted">Choose a new date and time for your existing lesson.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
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

    <div class="panel mb-4">
        <h5 class="fw-bold mb-3">Current Lesson</h5>

        <div class="row g-3">
            <div class="col-md-4">
                <small class="muted d-block">Lesson</small>
                <strong>{{ $session->lessonType->name ?? 'Driving Lesson' }}</strong>
            </div>
            <div class="col-md-4">
                <small class="muted d-block">Current Date</small>
                <strong>{{ $session->starts_at->format('d F Y') }}</strong>
            </div>
            <div class="col-md-4">
                <small class="muted d-block">Current Time</small>
                <strong>
                    {{ $session->starts_at->format('h:i A') }}
                    – {{ $session->ends_at->format('h:i A') }}
                </strong>
            </div>
            <div class="col-md-4">
                <small class="muted d-block">Instructor</small>
                <strong>{{ $session->instructor->name ?? 'Not assigned' }}</strong>
            </div>
            <div class="col-md-4">
                <small class="muted d-block">Duration</small>
                <strong>{{ $session->duration_minutes }} minutes</strong>
            </div>
            <div class="col-md-4">
                <small class="muted d-block">Lesson Price</small>
                <strong>{{ $session->booking->currency }}
                    {{ number_format((float)$session->price_gbp, 2) }}</strong>
            </div>
        </div>
    </div>

    <div class="panel mb-4">
        <h5 class="fw-bold mb-3">Rescheduling Fee Estimate</h5>

        <div class="row g-3">
            <div class="col-md-4">
                <small class="muted d-block">Original Lesson Price</small>
                <strong>
                    {{ $session->booking->currency }}
                    {{ number_format((float)$fee['lesson_price'], 2) }}
                </strong>
            </div>
            <div class="col-md-4">
                <small class="muted d-block">Applicable Fee Rate</small>
                <strong>{{ number_format($fee['fee_percentage'], 2) }}%</strong>
            </div>
            <div class="col-md-4">
                <small class="muted d-block">Rescheduling Fee</small>
                <strong class="text-primary fs-5">
                    {{ $session->booking->currency }}
                    {{ number_format((float)$fee['fee_amount'], 2) }}
                </strong>
            </div>
        </div>

        <p class="muted small mt-3 mb-0">
            This estimate is based on the time remaining before your original lesson.
            The final fee is recorded when you submit your request.
        </p>
    </div>

    <div class="panel">
        <h5 class="fw-bold mb-3">Choose Your New Schedule</h5>

        <form method="POST"
              action="{{ route('student.reschedules.store', $session) }}">
            @csrf

            <div class="mb-4">
                <label for="new_starts_at" class="form-label fw-semibold">
                    Preferred New Date and Time
                </label>

                <input
                    type="datetime-local"
                    name="new_starts_at"
                    id="new_starts_at"
                    class="form-control"
                    min="{{ now()->format('Y-m-d\TH:i') }}"
                    value="{{ old('new_starts_at') }}"
                    required
                >

                <div class="form-text">
                    Your lesson duration will remain
                    {{ $session->duration_minutes }} minutes.
                    Your assigned instructor's availability will be checked.
                </div>

                @error('new_starts_at')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="alert alert-warning">
                Submitting this request does not change your existing lesson.
                The new schedule will only take effect after payment verification
                and administrator approval.
            </div>

            <button type="submit" class="btn btn-primary">
                Submit Rescheduling Request
            </button>

            <a href="{{ route('student.bookings.show', $session->booking_id) }}"
               class="btn btn-outline-secondary ms-2">
                Cancel
            </a>
        </form>
    </div>

</main>

<footer class="text-center py-4 muted">
    © {{ date('Y') }} UK Drive School. All rights reserved.
</footer>

</body>
</html>
