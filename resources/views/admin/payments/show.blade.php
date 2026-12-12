<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Booking | UK Drive School Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Booking Management</h2>
            <p class="text-muted mb-0">BOOKING-{{ $booking->id }}</p>
        </div>
        <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-dark">
            Back to Payments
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
                    <p><strong>Student:</strong> {{ $booking->student?->name ?? 'Unknown' }}</p>
                    <p><strong>Email:</strong> {{ $booking->student?->email ?? 'Not available' }}</p>
                    <p><strong>Phone:</strong> {{ $booking->student?->phone ?? 'Not available' }}</p>
                    <p><strong>Reference:</strong> BOOKING-{{ $booking->id }}</p>
                    <p>
                        <strong>Amount:</strong>
                        {{ $booking->currency }}
                        {{ number_format((float) $booking->total_amount, 2) }}
                    </p>
                    <p><strong>Created:</strong> {{ $booking->created_at?->format('d M Y, h:i A') }}</p>
                    <p>
                        <strong>Original Payment Deadline:</strong>
                        {{ $booking->hold_expires_at?->format('d M Y, h:i A') ?? 'Not set' }}
                    </p>
                    @if($booking->hold_expires_at && $booking->hold_expires_at->isPast() && $booking->payment_status === 'pending')
                        <div class="alert alert-warning">
                            The original booking hold has expired. You can still verify payment if the money has genuinely arrived.
                        </div>
                    @endif
                    <p class="mb-0">
                        <strong>Payment Status:</strong>
                        @if($booking->payment_status === 'paid')
                            <span class="badge bg-success">Paid</span>
                        @elseif($booking->payment_status === 'rejected')
                            <span class="badge bg-danger">Rejected</span>
                        @else
                            <span class="badge bg-warning text-dark">Pending</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">
                    Lesson Sessions and Instructor Assignment
                </div>

                <div class="card-body">

                    @forelse($booking->sessions as $session)

                        <div class="border rounded p-3 mb-3">

                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                <h6 class="fw-bold mb-2">
                                    {{ $session->lessonType?->name ?? 'Lesson' }}
                                </h6>

                                @if($session->instructor_decision === 'approved')
                                    <span class="badge bg-success">Instructor Accepted</span>
                                @elseif($session->instructor_decision === 'rejected')
                                    <span class="badge bg-danger">Instructor Rejected</span>
                                @elseif($session->instructor_id)
                                    <span class="badge bg-warning text-dark">Awaiting Instructor</span>
                                @else
                                    <span class="badge bg-secondary">Unassigned</span>
                                @endif
                            </div>

                            <p class="mb-1">
                                <strong>Date:</strong>
                                {{ $session->starts_at?->format('d M Y') }}
                            </p>

                            <p class="mb-1">
                                <strong>Time:</strong>
                                {{ $session->starts_at?->format('h:i A') }}
                                –
                                {{ $session->ends_at?->format('h:i A') }}
                            </p>

                            <p class="mb-1">
                                <strong>Duration:</strong>
                                {{ $session->duration_minutes }} minutes
                            </p>

                            <p class="mb-1">
                                <strong>Price:</strong>
                                GBP {{ number_format((float) $session->price_gbp, 2) }}
                            </p>

                            <p class="mb-1">
                                <strong>Assigned Instructor:</strong>
                                {{ $session->instructor?->name ?? 'Not assigned' }}
                            </p>

                            @if($session->instructor_decision === 'rejected')
                                <div class="alert alert-danger py-2 mt-2 mb-2">
                                    <strong>Rejection reason:</strong>
                                    {{ $session->instructor_rejection_reason ?? 'No reason supplied.' }}
                                    <br>
                                    You may assign another instructor.
                                </div>
                            @endif

                            @if($booking->payment_status === 'paid' && $session->instructor_decision !== 'approved')

                                @if($session->starts_at && $session->starts_at->isFuture())

                                    <form method="POST"
                                          action="{{ route('admin.payments.assign-instructor', [$booking, $session]) }}"
                                          class="mt-3">

                                        @csrf

                                        <label class="form-label fw-semibold">
                                            {{ $session->instructor_id ? 'Reassign Instructor' : 'Select Instructor' }}
                                        </label>

                                        <div class="input-group">
                                            <select name="instructor_id" class="form-select" required>
                                                <option value="">Choose available instructor</option>

                                                @foreach(($availableInstructors[$session->id] ?? collect()) as $instructor)
                                                    <option value="{{ $instructor->id }}"
                                                        @selected(old('instructor_id') == $instructor->id)>
                                                        {{ $instructor->name }}
                                                        @if($booking->preferred_instructor_id === $instructor->id)
                                                            (Preferred)
                                                        @endif
                                                    </option>
                                                @endforeach
                                            </select>

                                            <button type="submit" class="btn btn-primary">
                                                Assign
                                            </button>
                                        </div>

                                        @if(($availableInstructors[$session->id] ?? collect())->isEmpty())
                                            <small class="text-danger d-block mt-2">
                                                No available instructor was found for this session. Review instructor availability or choose another lesson time.
                                            </small>
                                        @endif

                                    </form>

                                @else
                                    <div class="alert alert-warning mt-3 mb-0">
                                        This lesson has already started or passed. It cannot be assigned through this screen.
                                    </div>
                                @endif

                            @elseif($session->instructor_decision === 'approved')
                                <div class="alert alert-success mt-3 mb-0">
                                    This instructor has accepted the lesson. Use the rescheduling process if the schedule needs to change.
                                </div>
                            @endif

                        </div>

                    @empty
                        <p class="text-muted mb-0">No lesson sessions found.</p>
                    @endforelse

                    @if($booking->preferredInstructor)
                        <p class="mb-0">
                            <strong>Preferred Instructor:</strong>
                            {{ $booking->preferredInstructor->name }}
                        </p>
                    @endif

                </div>
            </div>

        </div>

        <div class="col-lg-5">

            @if($booking->payment_status === 'pending')

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-bold">
                        Verify Bank Transfer
                    </div>

                    <div class="card-body">

                        <div class="alert alert-warning">
                            Confirm that the money has actually arrived in the school's bank account. The original 15-minute booking expiry does not prevent verification.
                        </div>

                        <form method="POST"
                              action="{{ route('admin.payments.approve', $booking) }}">

                            @csrf

                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Bank Transfer Reference
                                </label>

                                <input type="text"
                                       name="payment_reference"
                                       class="form-control"
                                       value="{{ old('payment_reference') }}"
                                       maxlength="100"
                                       required>
                            </div>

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
                                    onclick="return confirm('Confirm that the money has arrived and approve this payment?');">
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
                              action="{{ route('admin.payments.reject', $booking) }}">

                            @csrf

                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Reason for Rejection
                                </label>

                                <textarea name="reason"
                                          class="form-control"
                                          rows="3"
                                          required
                                          minlength="5"
                                          maxlength="1000">{{ old('reason') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="btn btn-outline-danger w-100"
                                    onclick="return confirm('Are you sure you want to reject this payment?');">
                                Reject Payment
                            </button>

                        </form>
                    </div>
                </div>

            @else

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">
                        Payment Decision
                    </div>

                    <div class="card-body">

                        @if($booking->payment_status === 'paid')
                            <div class="alert alert-success">
                                Payment successfully verified. Instructor assignment can now be managed separately.
                            </div>
                        @else
                            <div class="alert alert-danger">
                                This payment has been rejected.
                            </div>
                        @endif

                        <p>
                            <strong>Status:</strong>
                            {{ ucfirst($booking->payment_status) }}
                        </p>

                        @if($booking->payment_reference)
                            <p>
                                <strong>Payment Reference:</strong>
                                {{ $booking->payment_reference }}
                            </p>
                        @endif

                        @if($booking->payment_verified_at)
                            <p>
                                <strong>Verified:</strong>
                                {{ $booking->payment_verified_at->format('d M Y, h:i A') }}
                            </p>
                        @endif

                        @if($booking->paymentVerifiedBy)
                            <p>
                                <strong>Verified By:</strong>
                                {{ $booking->paymentVerifiedBy->name }}
                            </p>
                        @endif

                        @if($booking->payment_rejection_reason)
                            <p>
                                <strong>Rejection Reason:</strong>
                                {{ $booking->payment_rejection_reason }}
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
