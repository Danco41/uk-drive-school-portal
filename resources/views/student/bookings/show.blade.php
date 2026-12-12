
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f4f7fb; color:#243447; font-family:Arial,sans-serif; }
        .topbar { background:#102a43; color:white; padding:20px 0; }
        .panel { background:white; border-radius:12px; padding:25px; box-shadow:0 3px 15px rgba(0,0,0,.05); margin-bottom:22px; }
        .muted { color:#718096; }
        .btn-primary { background:#1769aa; border-color:#1769aa; }
        .status { display:inline-block; padding:6px 11px; border-radius:20px; font-size:12px; font-weight:600; }
        .paid,.approved { background:#d1fae5; color:#065f46; }
        .pending { background:#fef3c7; color:#92400e; }
        .rejected,.failed { background:#fee2e2; color:#991b1b; }
        .default { background:#e2e8f0; color:#334155; }
        .session { border:1px solid #e5eaf0; border-radius:10px; padding:18px; margin-bottom:15px; }
        .history-item { border-left:3px solid #1769aa; padding:10px 14px; margin-top:12px; background:#f8fafc; }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-1">UK Drive School</h4>
            <small>Booking Details</small>
        </div>
        <a href="{{ route('student.bookings.index') }}" class="btn btn-outline-light btn-sm">
            Back to My Bookings
        </a>
    </div>
</header>

<main class="container py-5">

    @php
        $paymentStatus = strtolower($booking->payment_status ?? 'unknown');
        $bookingStatus = strtolower($booking->status ?? 'unknown');

        $paymentClass = $paymentStatus === 'paid'
            ? 'paid'
            : (str_contains($paymentStatus, 'fail') || str_contains($paymentStatus, 'refund')
                ? 'failed' : 'pending');

        $bookingClass = str_contains($bookingStatus, 'reject') ||
                        str_contains($bookingStatus, 'cancel')
            ? 'rejected'
            : (str_contains($bookingStatus, 'approv')
                ? 'approved'
                : (str_contains($bookingStatus, 'pending') ||
                   str_contains($bookingStatus, 'awaiting')
                    ? 'pending' : 'default'));
    @endphp

    <div class="mb-4">
        <h2 class="fw-bold mb-1">Booking #{{ $booking->id }}</h2>
        <p class="muted mb-0">
            Created {{ $booking->created_at->format('d F Y, h:i A') }}
        </p>
    </div>

    <div class="panel">
        <h5 class="fw-bold mb-3">Booking Overview</h5>

        <div class="row g-4">
            <div class="col-md-3">
                <small class="muted d-block">Booking Reference</small>
                <strong>#{{ $booking->id }}</strong>
            </div>
            <div class="col-md-3">
                <small class="muted d-block">Booking Status</small>
                <span class="status {{ $bookingClass }}">
                    {{ ucfirst(str_replace('_',' ',$booking->status)) }}
                </span>
            </div>
            <div class="col-md-3">
                <small class="muted d-block">Payment Status</small>
                <span class="status {{ $paymentClass }}">
                    {{ ucfirst(str_replace('_',' ',$booking->payment_status)) }}
                </span>
            </div>
            <div class="col-md-3">
                <small class="muted d-block">Total Amount</small>
                <strong>£{{ number_format((float)$booking->total_amount,2) }}</strong>
            </div>
        </div>
    </div>

    <div class="panel">
        <h5 class="fw-bold mb-3">Lesson Sessions</h5>

        @forelse($booking->sessions->sortBy('starts_at') as $index => $session)

            @php
                $decision = strtolower($session->instructor_decision ?? 'pending');

                $decisionClass = $decision === 'approved'
                    ? 'approved'
                    : ($decision === 'rejected' ? 'rejected' : 'pending');

                $pendingReschedule = $session->rescheduleRequests
                    ->whereIn('status', [
                        'awaiting_payment',
                        'payment_pending',
                        'paid_pending_approval',
                    ])
                    ->isNotEmpty();

                $eligibleForReschedule =
                    $booking->payment_status === 'paid' &&
                    $session->starts_at->isFuture() &&
                    ! in_array($session->status, [
                        'completed',
                        'cancelled',
                        'payment_rejected',
                        'rejected',
                    ], true) &&
                    ! $pendingReschedule;
            @endphp

            <div class="session">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Session {{ $index + 1 }}</h6>
                    <span class="status {{ $decisionClass }}">
                        {{ ucfirst($decision) }}
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <small class="muted d-block">Lesson Type</small>
                        <strong>{{ $session->lessonType->name ?? 'Lesson unavailable' }}</strong>
                    </div>
                    <div class="col-md-4">
                        <small class="muted d-block">Date</small>
                        <strong>{{ $session->starts_at->format('d F Y') }}</strong>
                    </div>
                    <div class="col-md-4">
                        <small class="muted d-block">Time</small>
                        <strong>
                            {{ $session->starts_at->format('h:i A') }}
                            – {{ $session->ends_at->format('h:i A') }}
                        </strong>
                    </div>
                    <div class="col-md-4">
                        <small class="muted d-block">Duration</small>
                        <strong>{{ $session->duration_minutes }} minutes</strong>
                    </div>
                    <div class="col-md-4">
                        <small class="muted d-block">Instructor</small>
                        <strong>{{ $session->instructor->name ?? 'Not assigned' }}</strong>
                    </div>
                    <div class="col-md-4">
                        <small class="muted d-block">Lesson Price</small>
                        <strong>£{{ number_format((float)$session->price_gbp,2) }}</strong>
                    </div>
                </div>

                @if($session->student_notes)
                    <div class="mt-3">
                        <small class="muted d-block">Session Notes</small>
                        {{ $session->student_notes }}
                    </div>
                @endif

                @if($decision === 'rejected' && $session->instructor_rejection_reason)
                    <div class="alert alert-danger mt-3 mb-0">
                        <strong>Instructor's Reason:</strong>
                        {{ $session->instructor_rejection_reason }}
                    </div>
                @endif

                @if($session->rescheduleRequests->isNotEmpty())
                    <div class="mt-3">
                        <strong>Rescheduling History</strong>

                        @foreach($session->rescheduleRequests->sortByDesc('created_at') as $reschedule)
                            <div class="history-item">
                                <div class="d-flex justify-content-between flex-wrap gap-2">
                                    <strong>Request #{{ $reschedule->id }}</strong>
                                    <span class="status
                                        {{ $reschedule->status === 'approved' ? 'approved' :
                                            (in_array($reschedule->status, ['rejected', 'payment_rejected']) ? 'rejected' : 'pending') }}">
                                        {{ ucfirst(str_replace('_', ' ', $reschedule->status)) }}
                                    </span>
                                </div>

                                <small class="d-block mt-2">
                                    Requested new date:
                                    {{ $reschedule->new_starts_at->format('d F Y, h:i A') }}
                                </small>

                                <small class="d-block">
                                    Fee: {{ $reschedule->currency }}
                                    {{ number_format((float)$reschedule->fee_amount, 2) }}
                                </small>

                                @if(in_array($reschedule->status, ['awaiting_payment', 'payment_pending']))
                                    <a href="{{ route('student.reschedules.payment', $reschedule) }}"
                                       class="btn btn-sm btn-outline-primary mt-2">
                                        Continue Fee Payment
                                    </a>
                                @endif

                                @if($reschedule->decision_reason)
                                    <small class="d-block text-danger mt-2">
                                        Decision: {{ $reschedule->decision_reason }}
                                    </small>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($eligibleForReschedule)
                    <div class="mt-3">
                        <a href="{{ route('student.reschedules.create', $session) }}"
                           class="btn btn-outline-primary">
                            Reschedule Lesson
                        </a>
                    </div>
                @elseif($pendingReschedule)
                    <div class="alert alert-info mt-3 mb-0">
                        A rescheduling request is already being processed for this lesson.
                    </div>
                @endif
            </div>

        @empty
            <p class="muted mb-0">No lesson sessions are attached to this booking.</p>
        @endforelse
    </div>

    <div class="panel">
        <h5 class="fw-bold mb-3">Additional Information</h5>

        <p class="mb-2">
            <strong>Preferred Instructor:</strong>
            {{ $booking->preferredInstructor->name ?? 'Any Available Instructor' }}
        </p>

        <p class="mb-2">
            <strong>Currency:</strong> {{ $booking->currency }}
        </p>

        <p class="mb-2">
            <strong>Paid At:</strong>
            {{ $booking->paid_at ? $booking->paid_at->format('d F Y, h:i A') : 'Not yet paid' }}
        </p>

        <p class="mb-0">
            <strong>Booking Notes:</strong>
            {{ $booking->notes ?: 'No additional booking notes.' }}
        </p>
    </div>

    @if($booking->payment_status !== 'paid')
        <div class="alert alert-warning">
            Payment is still outstanding. Your booking has not yet passed payment verification.
        </div>
    @endif

    <a href="{{ route('student.bookings.index') }}" class="btn btn-primary">
        Back to Booking History
    </a>

</main>

<footer class="text-center py-4 muted">
    © {{ date('Y') }} UK Drive School. All rights reserved.
</footer>

</body>
</html>
