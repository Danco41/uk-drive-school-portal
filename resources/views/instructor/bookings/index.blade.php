<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Assigned Lessons | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
            color: #243b53;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #102a43;
            position: fixed;
            top: 0;
            left: 0;
            padding: 28px 18px;
            color: white;
        }

        .brand {
            font-size: 21px;
            font-weight: 700;
            margin-bottom: 40px;
        }

        .sidebar a {
            display: block;
            color: #d9e2ec;
            text-decoration: none;
            padding: 13px 15px;
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #1769aa;
            color: white;
        }

        .main-content {
            margin-left: 250px;
            padding: 35px;
        }

        .topbar {
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 12px rgba(0,0,0,.04);
        }

        .lesson-card {
            background: white;
            border-radius: 12px;
            padding: 23px;
            margin-bottom: 18px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .student-name {
            font-size: 18px;
            font-weight: 700;
            color: #102a43;
        }

        .detail {
            color: #627d98;
            font-size: 14px;
            margin-top: 9px;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .pending {
            background: #fff3cd;
            color: #856404;
        }

        .approved {
            background: #d1e7dd;
            color: #0f5132;
        }

        .rejected {
            background: #f8d7da;
            color: #842029;
        }

        .section-title {
            font-weight: 700;
            color: #102a43;
        }

        .empty-state {
            background: white;
            border-radius: 12px;
            padding: 65px 20px;
            text-align: center;
        }

        @media(max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <div class="brand">
        <i class="bi bi-car-front-fill me-2"></i>
        UK DRIVE SCHOOL
    </div>

    <a href="{{ route('instructor.dashboard') }}">
        <i class="bi bi-speedometer2 me-2"></i> Dashboard
    </a>

    <a href="{{ route('instructor.bookings.index') }}" class="active">
        <i class="bi bi-calendar-check me-2"></i> My Assigned Lessons
    </a>

    <a href="#">
        <i class="bi bi-person-circle me-2"></i> My Profile
    </a>

    <hr class="border-secondary">

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline-light w-100 text-start">
            <i class="bi bi-box-arrow-right me-2"></i> Logout
        </button>
    </form>
</div>

<div class="main-content">

    <div class="topbar d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h4 class="mb-1 fw-bold">My Assigned Lessons</h4>
            <div class="text-muted small">
                Review and manage your assigned driving lessons.
            </div>
        </div>

        <div class="text-end">
            <div class="fw-semibold">
                {{ auth()->user()->name }}
            </div>
            <small class="text-muted">Driving Instructor</small>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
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

    <div class="mb-4">
        <h5 class="section-title">Assigned Lesson Sessions</h5>
        <p class="text-muted small">
            Only payment-verified bookings assigned to you are displayed.
        </p>
    </div>

    @forelse($sessions as $session)

        @php
            $decision = $session->instructor_decision;
        @endphp

        <div class="lesson-card">

            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">

                <div>
                    <div class="student-name">
                        {{ $session->booking->student->name ?? 'Student' }}
                    </div>

                    <div class="detail">
                        <i class="bi bi-book me-2"></i>
                        {{ $session->lessonType->name ?? 'Driving Lesson' }}
                    </div>

                    <div class="detail">
                        <i class="bi bi-calendar3 me-2"></i>
                        {{ $session->starts_at->format('l, d F Y') }}
                    </div>

                    <div class="detail">
                        <i class="bi bi-clock me-2"></i>
                        {{ $session->starts_at->format('h:i A') }}
                        –
                        {{ $session->ends_at->format('h:i A') }}
                        ({{ $session->duration_minutes }} minutes)
                    </div>

                    <div class="detail">
                        <i class="bi bi-currency-pound me-2"></i>
                        £{{ number_format((float) $session->price_gbp, 2) }}
                    </div>

                    <div class="detail">
                        <i class="bi bi-receipt me-2"></i>
                        Booking #{{ $session->booking_id }}
                    </div>
                </div>

                <div>
                    @if($decision === 'approved')
                        <span class="status approved">
                            <i class="bi bi-check-circle me-1"></i> Approved
                        </span>
                    @elseif($decision === 'rejected')
                        <span class="status rejected">
                            <i class="bi bi-x-circle me-1"></i> Rejected
                        </span>
                    @else
                        <span class="status pending">
                            <i class="bi bi-hourglass-split me-1"></i> Awaiting Decision
                        </span>
                    @endif
                </div>

            </div>

            @if($session->student_notes)
                <div class="mt-3 p-3 bg-light rounded">
                    <strong>Student Notes:</strong>
                    <p class="mb-0 mt-1">
                        {{ $session->student_notes }}
                    </p>
                </div>
            @endif

            @if($decision === 'rejected' && $session->instructor_rejection_reason)
                <div class="alert alert-danger mt-3 mb-0">
                    <strong>Rejection Reason:</strong>
                    {{ $session->instructor_rejection_reason }}
                </div>
            @endif

            @if($decision === 'pending')

                <hr class="my-4">

                <div class="row g-3">

                    <div class="col-md-5">
                        <form method="POST"
                              action="{{ route('instructor.bookings.approve', $session->id) }}"
                              onsubmit="return confirm('Are you sure you want to approve this lesson?')">

                            @csrf
                            @method('PATCH')

                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-check-circle me-2"></i>
                                Approve Lesson
                            </button>
                        </form>
                    </div>

                    <div class="col-md-7">

                        <form method="POST"
                              action="{{ route('instructor.bookings.reject', $session->id) }}"
                              onsubmit="return confirm('Are you sure you want to reject this lesson?')">

                            @csrf
                            @method('PATCH')

                            <label class="form-label fw-semibold">
                                Reason for rejection
                            </label>

                            <textarea name="reason"
                                      class="form-control mb-2"
                                      rows="2"
                                      minlength="5"
                                      maxlength="1000"
                                      required
                                      placeholder="Explain why you cannot accept this lesson..."></textarea>

                            <button type="submit" class="btn btn-danger w-100">
                                <i class="bi bi-x-circle me-2"></i>
                                Reject Lesson
                            </button>
                        </form>

                    </div>

                </div>

            @else

                <div class="mt-3 text-muted small">
                    <i class="bi bi-clock-history me-1"></i>
                    Decision recorded:
                    {{ $session->instructor_responded_at
                        ? $session->instructor_responded_at->format('d M Y, h:i A')
                        : 'Date unavailable' }}
                </div>

            @endif

        </div>

    @empty

        <div class="empty-state">
            <i class="bi bi-calendar2-x display-3 text-secondary"></i>

            <h5 class="mt-3 fw-bold">No Assigned Lessons Yet</h5>

            <p class="text-muted mb-0">
                Payment-verified lesson bookings assigned to you will appear here.
            </p>
        </div>

    @endforelse

    <div class="mt-4">
        {{ $sessions->links('pagination::bootstrap-5') }}
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
