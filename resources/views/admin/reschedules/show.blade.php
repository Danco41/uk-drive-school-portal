<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Rescheduling Request | UK Drive School Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4">

    @php
        $statusColors = [
            'awaiting_payment' => 'warning text-dark',
            'payment_pending' => 'warning text-dark',
            'paid_pending_approval' => 'info text-dark',
            'approved' => 'success',
            'rejected' => 'danger',
            'payment_rejected' => 'danger',
        ];

        $statusColor = $statusColors[$reschedule->status] ?? 'secondary';
    @endphp

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Rescheduling Request</h2>
            <p class="text-muted mb-0">RESCHEDULE-{{ $reschedule->id }}</p>
        </div>

        <a href="{{ route('admin.reschedules.index') }}"
           class="btn btn-outline-dark">
            Back to Requests
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please review the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-4">

        <div class="col-lg-7">

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    Student and Booking Details
                </div>

                <div class="card-body">
                    <p>
                        <strong>Student:</strong>
                        {{ $reschedule->student?->name ?? 'Unknown' }}
                    </p>

                    <p>
                        <strong>Email:</strong>
                        {{ $reschedule->student?->email ?? 'Not available' }}
                    </p>

                    <p>
                        <strong>Phone:</strong>
                        {{ $reschedule->student?->phone ?? 'Not available' }}
                    </p>

                    <p>
                        <strong>Booking:</strong>
                        BOOKING-{{ $reschedule->session?->booking_id ?? 'N/A' }}
                    </p>

                    <p>
                        <strong>Lesson:</strong>
                        {{ $reschedule->session?->lessonType?->name ?? 'Lesson' }}
                    </p>

                    <p>
                        <strong>Request Submitted:</strong>
                        {{ $reschedule->submitted_at?->format('d M Y, h:i A') ?? $reschedule->created_at?->format('d M Y, h:i A') }}
                    </p>

                    <p class="mb-0">
                        <strong>Request Status:</strong>
                        <span class="badge bg-{{ $statusColor }}">
                            {{ ucwords(str_replace('_', ' ', $reschedule->status)) }}
                        </span>
                    </p>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    Original and Proposed Lesson Schedule
                </div>

                <div class="card-body">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold text-secondary">Original Schedule</h6>

                                <p class="mb-1">
                                    <strong>Date:</strong>
                                    {{ $reschedule->old_starts_at?->format('d M Y') }}
                                </p>

                                <p class="mb-1">
                                    <strong>Time:</strong>
                                    {{ $reschedule->old_starts_at?->format('h:i A') }}
                                    –
                                    {{ $reschedule->old_ends_at?->format('h:i A') }}
                                </p>

                                <p class="mb-0">
                                    <strong>Instructor:</strong>
                                    {{ $reschedule->originalInstructor?->name ?? 'Not assigned' }}
                                </p>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold text-primary">Proposed Schedule</h6>

                                <p class="mb-1">
                                    <strong>Date:</strong>
                                    {{ $reschedule->new_starts_at?->format('d M Y') }}
                                </p>

                                <p class="mb-1">
                                    <strong>Time:</strong>
                                    {{ $reschedule->new_starts_at?->format('h:i A') }}
                                    –
                                    {{ $reschedule->new_ends_at?->format('h:i A') }}
                                </p>

                                <p class="mb-0">
                                    <strong>Instructor:</strong>
                                    {{ $reschedule->originalInstructor?->name ?? 'Not assigned' }}
                                </p>
                            </div>
                        </div>

                    </div>

                    <div class="alert alert-info mt-3 mb-0">
                        The original lesson remains unchanged until the rescheduling
                        request is approved. The existing instructor is retained;
                        no automatic reassignment takes place.
                    </div>

                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    Rescheduling Fee Breakdown
                </div>

                <div class="card-body">
                    <p>
                        <strong>Original Lesson Price:</strong>
                        {{ $reschedule->currency }}
                        {{ number_format((float) $reschedule->lesson_price, 2) }}
                    </p>

                    <p>
                        <strong>Notice Period:</strong>
                        {{ $reschedule->notice_hours_before }} hours
                    </p>

                    <p>
                        <strong>Fee Band:</strong>
                        {{ $reschedule->fee_band_min_hours }}
                        hours
                        –
                        {{ $reschedule->fee_band_max_hours !== null
                            ? $reschedule->fee_band_max_hours . ' hours'
                            : 'No upper limit' }}
                    </p>

                    <p>
                        <strong>Fee Percentage:</strong>
                        {{ number_format((float) $reschedule->fee_percentage, 2) }}%
                    </p>

                    <hr>

                    <h5 class="fw-bold">
                        Total Rescheduling Fee:
                        {{ $reschedule->currency }}
                        {{ number_format((float) $reschedule->fee_amount, 2) }}
                    </h5>
                </div>
            </div>

        </div>

        <div class="col-lg-5">

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">
                    Payment Information
                </div>

                <div class="card-body">

                    <p>
                        <strong>Payment Reference:</strong><br>
                        <span class="text-break">
                            {{ $reschedule->payment_reference }}
                        </span>
                    </p>

                    <p>
                        <strong>Payment Method:</strong>
                        {{ $reschedule->payment_method
                            ? ucwords(str_replace('_', ' ', $reschedule->payment_method))
                            : 'Not recorded' }}
                    </p>

                    <p>
                        <strong>Payment Provider:</strong>
                        {{ $reschedule->payment_provider ?? 'Not recorded' }}
                    </p>

                    <p>
                        <strong>Payment Status:</strong>
                        <span class="badge bg-{{ $reschedule->payment_verified_at ? 'success' : ($reschedule->status === 'payment_rejected' ? 'danger' : 'warning text-dark') }}">
                            {{ $reschedule->payment_verified_at
                                ? 'Verified'
                                : ($reschedule->status === 'payment_rejected' ? 'Rejected' : 'Awaiting Verification') }}
                        </span>
                    </p>

                    @if($reschedule->payment_verified_at)
                        <p>
                            <strong>Verified:</strong>
                            {{ $reschedule->payment_verified_at->format('d M Y, h:i A') }}
                        </p>

                        <p>
                            <strong>Verified By:</strong>
                            {{ $reschedule->paymentVerifiedBy?->name ?? 'Administrator' }}
                        </p>
                    @endif

                    @if($reschedule->payment_rejection_reason)
                        <div class="alert alert-danger">
                            <strong>Payment Rejection Reason:</strong><br>
                            {{ $reschedule->payment_rejection_reason }}
                        </div>
                    @endif

                </div>
            </div>

            @if(in_array($reschedule->status, ['awaiting_payment', 'payment_pending'], true))

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-bold">
                        Verify Bank Transfer
                    </div>

                    <div class="card-body">

                        <div class="alert alert-warning">
                            Independently confirm that the exact rescheduling fee
                            has arrived in the school's bank account before
                            verifying this payment.
                        </div>

                        <form method="POST"
                              action="{{ route('admin.reschedules.verify-payment', $reschedule) }}">

                            @csrf

                            <div class="form-check mb-3">
                                <input class="form-check-input"
                                       type="checkbox"
                                       name="payment_confirmed"
                                       value="1"
                                       id="payment_confirmed"
                                       required>

                                <label class="form-check-label" for="payment_confirmed">
                                    I have independently confirmed receipt of this payment.
                                </label>
                            </div>

                            <button type="submit"
                                    class="btn btn-success w-100"
                                    onclick="return confirm('Confirm receipt of this rescheduling payment?');">
                                Verify Payment
                            </button>
                        </form>

                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold text-danger">
                        Reject Payment
                    </div>

                    <div class="card-body">
                        <form method="POST"
                              action="{{ route('admin.reschedules.reject-payment', $reschedule) }}">

                            @csrf

                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Reason for Rejection
                                </label>

                                <textarea name="reason"
                                          class="form-control"
                                          rows="3"
                                          minlength="5"
                                          maxlength="1000"
                                          required>{{ old('reason') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="btn btn-outline-danger w-100"
                                    onclick="return confirm('Reject this rescheduling payment?');">
                                Reject Payment
                            </button>
                        </form>
                    </div>
                </div>

            @elseif($reschedule->status === 'paid_pending_approval')

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-bold">
                        Final Rescheduling Decision
                    </div>

                    <div class="card-body">

                        <div class="alert alert-success">
                            Payment has been verified. Review the proposed
                            schedule and instructor availability before
                            making your final decision.
                        </div>

                        <form method="POST"
                              action="{{ route('admin.reschedules.approve', $reschedule) }}"
                              class="mb-4">

                            @csrf

                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Approval Note (Optional)
                                </label>

                                <textarea name="decision_reason"
                                          class="form-control"
                                          rows="3"
                                          maxlength="1000">{{ old('decision_reason') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="btn btn-success w-100"
                                    onclick="return confirm('Approve this request and update the original lesson schedule?');">
                                Approve Rescheduling Request
                            </button>
                        </form>

                        <hr>

                        <form method="POST"
                              action="{{ route('admin.reschedules.reject', $reschedule) }}">

                            @csrf

                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Reason for Final Rejection
                                </label>

                                <textarea name="decision_reason"
                                          class="form-control"
                                          rows="3"
                                          minlength="5"
                                          maxlength="1000"
                                          required>{{ old('decision_reason') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="btn btn-outline-danger w-100"
                                    onclick="return confirm('Reject this rescheduling request?');">
                                Reject Rescheduling Request
                            </button>
                        </form>

                    </div>
                </div>

            @else

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">
                        Administrative Decision
                    </div>

                    <div class="card-body">

                        @if($reschedule->status === 'approved')
                            <div class="alert alert-success">
                                This rescheduling request has been approved.
                                The original lesson schedule has been updated.
                            </div>
                        @elseif($reschedule->status === 'rejected')
                            <div class="alert alert-danger">
                                This rescheduling request was rejected.
                                The original lesson schedule remains unchanged.
                            </div>
                        @elseif($reschedule->status === 'payment_rejected')
                            <div class="alert alert-danger">
                                The rescheduling payment was rejected.
                                The original lesson schedule remains unchanged.
                            </div>
                        @else
                            <div class="alert alert-secondary">
                                No further administrative action is available.
                            </div>
                        @endif

                        @if($reschedule->decided_at)
                            <p>
                                <strong>Decision Date:</strong>
                                {{ $reschedule->decided_at->format('d M Y, h:i A') }}
                            </p>

                            <p>
                                <strong>Decided By:</strong>
                                {{ $reschedule->decidedBy?->name ?? 'Administrator' }}
                            </p>
                        @endif

                        @if($reschedule->decision_reason)
                            <p class="mb-0">
                                <strong>Decision Reason:</strong><br>
                                {{ $reschedule->decision_reason }}
                            </p>
                        @endif

                    </div>
                </div>

            @endif

        </div>

    </div>

</div>

</body>
</html>
