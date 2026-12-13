<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lesson Bookings | UK Drive School Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid py-4 px-3 px-md-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1">Lesson Bookings</h2>
            <p class="text-muted mb-0">View and manage all student lesson bookings.</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-primary">
                Payment Verification
            </a>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-dark">
                Dashboard
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Search and Filter Bookings</h5>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('admin.bookings.index') }}">
                <div class="row g-3">

                    <div class="col-md-6 col-lg-3">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" class="form-control"
                               value="{{ request('search') }}"
                               placeholder="Student, email or reference">
                    </div>

                    <div class="col-md-6 col-lg-2">
                        <label class="form-label">Booking Status</label>
                        <select name="status" class="form-select">
                            <option value="">All booking statuses</option>
                            @foreach(['awaiting_payment', 'awaiting_instructor', 'confirmed', 'completed', 'cancelled', 'expired', 'payment_rejected'] as $status)
                                <option value="{{ $status }}" @selected(request('status') === $status)>
                                    {{ ucwords(str_replace('_', ' ', $status)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-2">
                        <label class="form-label">Payment Status</label>
                        <select name="payment_status" class="form-select">
                            <option value="">All payment statuses</option>
                            @foreach(['pending', 'paid', 'rejected', 'cancelled', 'expired'] as $status)
                                <option value="{{ $status }}" @selected(request('payment_status') === $status)>
                                    {{ ucfirst($status) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 col-lg-2">
                        <label class="form-label">From Date</label>
                        <input type="date" name="date_from" class="form-control"
                               value="{{ request('date_from') }}">
                    </div>

                    <div class="col-md-6 col-lg-2">
                        <label class="form-label">To Date</label>
                        <input type="date" name="date_to" class="form-control"
                               value="{{ request('date_to') }}">
                    </div>

                    <div class="col-md-6 col-lg-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>

                </div>

                <div class="mt-3">
                    <a href="{{ route('admin.bookings.index') }}" class="btn btn-sm btn-outline-secondary">
                        Clear Filters
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">All Bookings</h5>
            <span class="text-muted small">
                {{ $bookings->total() }} booking(s) found
            </span>
        </div>

        <div class="card-body">

            @if($bookings->isEmpty())
                <div class="text-center py-5">
                    <h5 class="text-muted">No bookings found.</h5>
                    <p class="text-muted mb-0">Try changing your search or filters.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Booking</th>
                                <th>Student</th>
                                <th>Amount</th>
                                <th>Sessions</th>
                                <th>Booking Status</th>
                                <th>Payment Status</th>
                                <th>Date Created</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($bookings as $booking)
                                @php
                                    $bookingStatus = strtolower($booking->status ?? 'unknown');
                                    $paymentStatus = strtolower($booking->payment_status ?? 'unknown');

                                    $bookingBadge = match($bookingStatus) {
                                        'confirmed', 'completed', 'awaiting_instructor' => 'success',
                                        'cancelled', 'expired', 'payment_rejected' => 'danger',
                                        'awaiting_payment' => 'warning',
                                        default => 'secondary',
                                    };

                                    $paymentBadge = match($paymentStatus) {
                                        'paid' => 'success',
                                        'rejected', 'cancelled', 'expired' => 'danger',
                                        'pending' => 'warning',
                                        default => 'secondary',
                                    };
                                @endphp

                                <tr>
                                    <td>
                                        <strong>BOOKING-{{ $booking->id }}</strong>
                                        <br>
                                        <small class="text-muted">
                                            {{ $booking->payment_reference ?? 'No payment reference' }}
                                        </small>
                                    </td>

                                    <td>
                                        {{ $booking->student?->name ?? 'Unknown student' }}
                                        <br>
                                        <small class="text-muted">
                                            {{ $booking->student?->email ?? 'No email' }}
                                        </small>
                                    </td>

                                    <td class="fw-semibold">
                                        {{ $booking->currency }}
                                        {{ number_format((float) $booking->total_amount, 2) }}
                                    </td>

                                    <td>{{ $booking->sessions->count() }}</td>

                                    <td>
                                        <span class="badge bg-{{ $bookingBadge }} text-{{ $bookingBadge === 'warning' ? 'dark' : 'white' }}">
                                            {{ ucwords(str_replace('_', ' ', $bookingStatus)) }}
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge bg-{{ $paymentBadge }} text-{{ $paymentBadge === 'warning' ? 'dark' : 'white' }}">
                                            {{ ucfirst($paymentStatus) }}
                                        </span>
                                    </td>

                                    <td>
                                        {{ $booking->created_at?->format('d M Y, h:i A') }}
                                    </td>

                                    <td>
                                        <a href="{{ route('admin.bookings.show', $booking) }}"
                                           class="btn btn-sm btn-outline-primary">
                                            View Details
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $bookings->links('pagination::bootstrap-5') }}
                </div>
            @endif

        </div>
    </div>

</div>

</body>
</html>
