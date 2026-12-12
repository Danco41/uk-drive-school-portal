<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Verification | UK Drive School Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid py-4 px-3 px-md-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1">Payment Verification</h2>
            <p class="text-muted mb-0">Review student payments and verify bank transfers.</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('admin.payments.settings') }}" class="btn btn-outline-primary">
                Payment Settings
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

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Pending Payments</h5>
        </div>

        <div class="card-body">

            @if($bookings->isEmpty())
                <div class="text-center py-5">
                    <h5 class="text-muted">No pending payments found.</h5>
                    <p class="text-muted mb-0">
                        New student bookings awaiting payment will appear here.
                    </p>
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
                                <th>Created</th>
                                <th>Payment Deadline</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($bookings as $booking)
                                @php
                                    $expired = $booking->hold_expires_at
                                        && $booking->hold_expires_at->isPast();
                                @endphp

                                <tr>
                                    <td>
                                        <strong>BOOKING-{{ $booking->id }}</strong>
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
                                        {{ $booking->created_at?->format('d M Y, h:i A') }}
                                    </td>

                                    <td>
                                        {{ $booking->hold_expires_at?->format('d M Y, h:i A') ?? 'Not set' }}
                                    </td>

                                    <td>
                                        @if($expired)
                                            <span class="badge bg-danger">Payment Window Expired</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Awaiting Payment</span>
                                        @endif
                                    </td>

                                    <td>
                                        <a href="{{ route('admin.payments.show', $booking) }}"
                                           class="btn btn-sm btn-primary">
                                            Review Payment
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $bookings->links() }}
                </div>
            @endif

        </div>
    </div>

    <div class="alert alert-info mt-4">
        <strong>Important:</strong> A booking appearing here does not mean payment has been received.
        Always verify the bank transaction before approving a payment.
    </div>

</div>

</body>
</html>
