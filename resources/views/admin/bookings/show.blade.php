<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details | UK Drive School Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Booking Details</h2>
            <p class="text-muted mb-0">BOOKING-{{ $booking->id }}</p>
        </div>

        <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-dark">
            Back to All Bookings
        </a>
    </div>

    <div class="row g-4">

        <div class="col-lg-6">

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    Student Information
                </div>

                <div class="card-body">
                    <p><strong>Name:</strong> {{ $booking->student?->name ?? 'Unknown' }}</p>
                    <p><strong>Email:</strong> {{ $booking->student?->email ?? 'Not available' }}</p>
                    <p><strong>Phone:</strong> {{ $booking->student?->phone ?? 'Not available' }}</p>
                    <p class="mb-0">
                        <strong>Preferred Instructor:</strong>
                        {{ $booking->preferredInstructor?->name ?? 'No preference' }}
                    </p>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    Booking Information
                </div>

                <div class="card-body">
                    <p><strong>Booking Reference:</strong> BOOKING-{{ $booking->id }}</p>

                    <p>
                        <strong>Booking Status:</strong>
                        <span class="badge bg-secondary">
                            {{ ucwords(str_replace('_', ' ', $booking->status ?? 'Unknown')) }}
                        </span>
                    </p>

                    <p>
                        <strong>Total Amount:</strong>
                        {{ $booking->currency }}
                        {{ number_format((float) $booking->total_amount, 2) }}
                    </p>

                    <p><strong>Created:</strong> {{ $booking->created_at?->format('d M Y, h:i A') }}</p>

                    <p>
                        <strong>Payment Deadline:</strong>
                        {{ $booking->hold_expires_at?->format('d M Y, h:i A') ?? 'Not set' }}
                    </p>

                    <p class="mb-0">
                        <strong>Notes:</strong>
                        {{ $booking->notes ?: 'No notes provided.' }}
                    </p>
                </div>
            </div>

        </div>

        <div class="col-lg-6">

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    Payment Information
                </div>

                <div class="card-body">

                    <p>
                        <strong>Payment Status:</strong>
                        @if($booking->payment_status === 'paid')
                            <span class="badge bg-success">Paid</span>
                        @elseif($booking->payment_status === 'rejected')
                            <span class="badge bg-danger">Rejected</span>
                        @elseif($booking->payment_status === 'cancelled')
                            <span class="badge bg-danger">Cancelled</span>
                        @elseif($booking->payment_status === 'expired')
                            <span class="badge bg-danger">Expired</span>
                        @else
                            <span class="badge bg-warning text-dark">
                                {{ ucfirst($booking->payment_status ?? 'Unknown') }}
                            </span>
                        @endif
                    </p>

                    <p><strong>Payment Method:</strong> {{ $booking->payment_method ?: 'Not recorded' }}</p>
                    <p><strong>Payment Provider:</strong> {{ $booking->payment_provider ?: 'Not recorded' }}</p>
                    <p><strong>Payment Reference:</strong> {{ $booking->payment_reference ?: 'Not recorded' }}</p>
                    <p><strong>Paid At:</strong> {{ $booking->paid_at?->format('d M Y, h:i A') ?? 'Not recorded' }}</p>

                    <p>
                        <strong>Verified At:</strong>
                        {{ $booking->payment_verified_at?->format('d M Y, h:i A') ?? 'Not recorded' }}
                    </p>

                    <p>
                        <strong>Verified By:</strong>
                        {{ $booking->paymentVerifiedBy?->name ?? 'Not recorded' }}
                    </p>

                    @if($booking->payment_rejection_reason)
                        <div class="alert alert-danger mb-0">
                            <strong>Payment Rejection Reason:</strong><br>
                            {{ $booking->payment_rejection_reason }}
                        </div>
                    @endif

                </div>
            </div>

        </div>

    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">
            Booked Lesson Sessions
        </div>

        <div class="card-body">

            @forelse($booking->sessions as $session)

                <div class="border rounded p-3 mb-3">

                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                        <h5 class="fw-bold mb-0">
                            {{ $session->lessonType?->name ?? 'Lesson' }}
                        </h5>

                        <span class="badge bg-secondary">
                            {{ ucwords(str_replace('_', ' ', $session->status ?? 'Unknown')) }}
                        </span>
                    </div>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <strong>Start:</strong><br>
                            {{ $session->starts_at?->format('D, d M Y - h:i A') ?? 'Not scheduled' }}
                        </div>

                        <div class="col-md-6">
                            <strong>End:</strong><br>
                            {{ $session->ends_at?->format('D, d M Y - h:i A') ?? 'Not scheduled' }}
                        </div>

                        <div class="col-md-6">
                            <strong>Duration:</strong><br>
                            {{ $session->duration_minutes }} minutes
                        </div>

                        <div class="col-md-6">
                            <strong>Lesson Price:</strong><br>
                            {{ $booking->currency }}
                            {{ number_format((float) $session->price_gbp, 2) }}
                        </div>

                        <div class="col-md-6">
                            <strong>Instructor:</strong><br>
                            {{ $session->instructor?->name ?? 'Not assigned' }}
                        </div>

                        <div class="col-md-6">
                            <strong>Instructor Decision:</strong><br>
                            {{ ucwords(str_replace('_', ' ', $session->instructor_decision ?? 'Not assigned')) }}
                        </div>

                        @if($session->instructor_rejection_reason)
                            <div class="col-12">
                                <strong>Instructor Rejection Reason:</strong><br>
                                {{ $session->instructor_rejection_reason }}
                            </div>
                        @endif

                        @if($session->student_notes)
                            <div class="col-12">
                                <strong>Student Notes:</strong><br>
                                {{ $session->student_notes }}
                            </div>
                        @endif

                    </div>
                </div>

            @empty
                <div class="text-center py-4 text-muted">
                    No lesson sessions found for this booking.
                </div>
            @endforelse

        </div>
    </div>

</div>

</body>
</html>
