<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
            color: #243447;
        }
        .topbar {
            background: #102a43;
            color: white;
            padding: 20px 0;
        }
        .page-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
        }
        .booking-card {
            border: 1px solid #e5eaf0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 16px;
        }
        .muted { color: #718096; }
        .btn-primary {
            background: #1769aa;
            border-color: #1769aa;
        }
        .btn-primary:hover {
            background: #12558b;
        }
        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-paid, .status-approved {
            background: #d1fae5;
            color: #065f46;
        }
        .status-pending, .status-awaiting {
            background: #fef3c7;
            color: #92400e;
        }
        .status-rejected, .status-failed, .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }
        .status-default {
            background: #e2e8f0;
            color: #334155;
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-1">UK Drive School</h4>
            <small>Student Booking Management</small>
        </div>
        <a href="{{ url('/student/dashboard') }}" class="btn btn-outline-light btn-sm">
            Back to Dashboard
        </a>
    </div>
</header>

<main class="container py-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1">My Bookings</h2>
            <p class="muted mb-0">View and manage your driving lesson bookings.</p>
        </div>

        <a href="{{ route('student.bookings.create') }}" class="btn btn-primary">
            + Book a Lesson
        </a>
    </div>

    <div class="page-card">

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($bookings->count() > 0)

            @foreach($bookings as $booking)

                @php
                    $bookingStatus = strtolower($booking->status ?? 'unknown');
                    $paymentStatus = strtolower($booking->payment_status ?? 'unknown');

                    $bookingClass = str_contains($bookingStatus, 'reject')
                        ? 'status-rejected'
                        : (str_contains($bookingStatus, 'cancel')
                            ? 'status-cancelled'
                            : (str_contains($bookingStatus, 'approv')
                                ? 'status-approved'
                                : (str_contains($bookingStatus, 'pending') ||
                                   str_contains($bookingStatus, 'awaiting')
                                    ? 'status-awaiting'
                                    : 'status-default')));

                    $paymentClass = $paymentStatus === 'paid'
                        ? 'status-paid'
                        : (str_contains($paymentStatus, 'fail') ||
                           str_contains($paymentStatus, 'refund')
                            ? 'status-failed'
                            : 'status-pending');
                @endphp

                <div class="booking-card">

                    <div class="row align-items-center">

                        <div class="col-lg-3 mb-3 mb-lg-0">
                            <small class="muted">Booking Reference</small>
                            <h5 class="fw-bold mb-1">
                                #{{ $booking->id }}
                            </h5>
                            <small class="muted">
                                {{ $booking->created_at->format('d M Y') }}
                            </small>
                        </div>

                        <div class="col-lg-2 col-6 mb-3 mb-lg-0">
                            <small class="muted">Lessons</small>
                            <h5 class="fw-bold mb-0">
                                {{ $booking->sessions->count() }}
                            </h5>
                        </div>

                        <div class="col-lg-2 col-6 mb-3 mb-lg-0">
                            <small class="muted">Total Amount</small>
                            <h5 class="fw-bold mb-0">
                                £{{ number_format((float) $booking->total_amount, 2) }}
                            </h5>
                        </div>

                        <div class="col-lg-2 col-6 mb-3 mb-lg-0">
                            <small class="muted d-block mb-1">Payment</small>
                            <span class="status {{ $paymentClass }}">
                                {{ ucfirst(str_replace('_', ' ', $booking->payment_status)) }}
                            </span>
                        </div>

                        <div class="col-lg-2 col-6 mb-3 mb-lg-0">
                            <small class="muted d-block mb-1">Booking Status</small>
                            <span class="status {{ $bookingClass }}">
                                {{ ucfirst(str_replace('_', ' ', $booking->status)) }}
                            </span>
                        </div>

                        <div class="col-lg-1 text-lg-end">
                            <a href="{{ route('student.bookings.show', $booking) }}"
                               class="btn btn-primary btn-sm">
                                View
                            </a>
                        </div>

                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <small class="muted">Preferred Instructor</small>
                            <div>
                                {{ $booking->preferredInstructor->name ?? 'Any Available Instructor' }}
                            </div>
                        </div>

                        <div class="col-md-6 mt-2 mt-md-0">
                            <small class="muted">Scheduled Lessons</small>
                            <div>
                                @if($booking->sessions->count())
                                    {{ $booking->sessions->min('starts_at')->format('d M Y') }}
                                    @if($booking->sessions->count() > 1)
                                        — {{ $booking->sessions->count() }} sessions
                                    @endif
                                @else
                                    Not scheduled
                                @endif
                            </div>
                        </div>
                    </div>

                </div>

            @endforeach

            <div class="mt-4">
                {{ $bookings->links() }}
            </div>

        @else

            <div class="text-center py-5">
                <h4 class="fw-bold">No Bookings Yet</h4>
                <p class="muted">
                    You have not made any driving lesson bookings.
                </p>
                <a href="{{ route('student.bookings.create') }}"
                   class="btn btn-primary">
                    Book Your First Lesson
                </a>
            </div>

        @endif

    </div>

</main>

<footer class="text-center py-4 muted">
    © {{ date('Y') }} UK Drive School. All rights reserved.
</footer>

</body>
</html>
