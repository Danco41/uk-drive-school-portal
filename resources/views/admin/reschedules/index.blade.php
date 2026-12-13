<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rescheduling Requests | UK Drive School Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid py-4 px-3 px-md-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Rescheduling Requests</h2>
            <p class="text-muted mb-0">Review student requests, verify fees and manage lesson schedule changes.</p>
        </div>

        <a href="{{ route('admin.dashboard') }}" class="btn btn-dark">
            Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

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

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reschedules.index') }}"
                  class="row g-3 align-items-end">

                <div class="col-md-5">
                    <label for="status" class="form-label fw-semibold">Filter by status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">All requests</option>

                        @foreach($allowedStatuses as $status)
                            <option value="{{ $status }}"
                                @selected(request('status') === $status)>
                                {{ ucwords(str_replace('_', ' ', $status)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary">Apply Filter</button>
                    <a href="{{ route('admin.reschedules.index') }}"
                       class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Rescheduling Request Records</h5>
        </div>

        <div class="card-body">

            @if($reschedules->isEmpty())
                <div class="text-center py-5">
                    <h5 class="text-muted">No rescheduling requests found.</h5>
                    <p class="text-muted mb-0">
                        Student rescheduling requests will appear here.
                    </p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Request</th>
                                <th>Student</th>
                                <th>Booking / Lesson</th>
                                <th>Original Schedule</th>
                                <th>Proposed Schedule</th>
                                <th>Fee</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($reschedules as $reschedule)
                                @php
                                    $statusColors = [
                                        'awaiting_payment' => 'warning text-dark',
                                        'payment_pending' => 'warning text-dark',
                                        'paid_pending_approval' => 'info text-dark',
                                        'approved' => 'success',
                                        'rejected' => 'danger',
                                        'payment_rejected' => 'danger',
                                    ];

                                    $statusColor = $statusColors[$reschedule->status]
                                        ?? 'secondary';
                                @endphp

                                <tr>
                                    <td>
                                        <strong>RESCHEDULE-{{ $reschedule->id }}</strong>
                                    </td>

                                    <td>
                                        {{ $reschedule->student?->name ?? 'Unknown student' }}
                                        <br>
                                        <small class="text-muted">
                                            {{ $reschedule->student?->email ?? 'No email' }}
                                        </small>
                                    </td>

                                    <td>
                                        BOOKING-{{ $reschedule->session?->booking_id ?? 'N/A' }}
                                        <br>
                                        <small class="text-muted">
                                            {{ $reschedule->session?->lessonType?->name ?? 'Lesson' }}
                                        </small>
                                    </td>

                                    <td>
                                        {{ $reschedule->old_starts_at?->format('d M Y') }}
                                        <br>
                                        <small class="text-muted">
                                            {{ $reschedule->old_starts_at?->format('h:i A') }}
                                        </small>
                                    </td>

                                    <td>
                                        {{ $reschedule->new_starts_at?->format('d M Y') }}
                                        <br>
                                        <small class="text-muted">
                                            {{ $reschedule->new_starts_at?->format('h:i A') }}
                                        </small>
                                    </td>

                                    <td class="fw-semibold">
                                        {{ $reschedule->currency }}
                                        {{ number_format((float) $reschedule->fee_amount, 2) }}
                                    </td>

                                    <td>
                                        <span class="badge bg-{{ $statusColor }}">
                                            {{ ucwords(str_replace('_', ' ', $reschedule->status)) }}
                                        </span>
                                    </td>

                                    <td>
                                        {{ $reschedule->submitted_at?->format('d M Y, h:i A') ?? $reschedule->created_at?->format('d M Y, h:i A') }}
                                    </td>

                                    <td>
                                        <a href="{{ route('admin.reschedules.show', $reschedule) }}"
                                           class="btn btn-sm btn-primary">
                                            Review
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $reschedules->links() }}
                </div>
            @endif

        </div>
    </div>

    <div class="alert alert-info mt-4">
        <strong>Important:</strong>
        A rescheduling payment must be independently verified before final approval.
        Payment verification alone does not change the original lesson schedule.
    </div>

</div>

</body>
</html>
