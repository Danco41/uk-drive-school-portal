<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Control Centre | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --navy: #102a43;
            --blue: #1769aa;
            --light: #f4f7fb;
            --muted: #718096;
        }

        body {
            background: var(--light);
            font-family: Arial, sans-serif;
            color: #243b53;
        }

        .sidebar {
            background: var(--navy);
            min-height: 100vh;
            color: white;
            padding: 25px 16px;
        }

        .brand {
            font-size: 19px;
            font-weight: 700;
            padding: 5px 12px 30px;
        }

        .sidebar a {
            display: block;
            color: #d9e2ec;
            text-decoration: none;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 7px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: var(--blue);
            color: white;
        }

        .sidebar i {
            margin-right: 9px;
        }

        .main-content {
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 28px;
        }

        .panel, .stat-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 2px 12px rgba(16, 42, 67, .05);
            margin-bottom: 22px;
        }

        .stat-card {
            height: 100%;
        }

        .stat-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            background: #eaf3fb;
            color: var(--blue);
            margin-bottom: 15px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: 700;
        }

        .muted {
            color: var(--muted);
        }

        .section-title {
            font-weight: 700;
            margin-bottom: 18px;
        }

        .lesson-card {
            border: 1px solid #e5edf5;
            border-radius: 10px;
            padding: 18px;
            margin-bottom: 15px;
            background: white;
        }

        .lesson-card h6 {
            font-weight: 700;
        }

        .lesson-detail {
            color: #526579;
            font-size: 14px;
            margin-bottom: 7px;
        }

        .lesson-detail i {
            width: 20px;
            color: var(--blue);
        }

        .status {
            font-size: 12px;
            padding: 6px 10px;
            border-radius: 20px;
            font-weight: 600;
        }

        .status-pending {
            background: #fff4d6;
            color: #946200;
        }

        .status-approved {
            background: #d9f5e5;
            color: #147d45;
        }

        .status-rejected {
            background: #fde2e2;
            color: #b42318;
        }

        .profile-icon {
            width: 65px;
            height: 65px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eaf3fb;
            color: var(--blue);
            font-size: 28px;
        }

        .section-anchor {
            scroll-margin-top: 25px;
        }

        .management-card {
            border: 1px solid #e5edf5;
            border-radius: 10px;
            padding: 17px;
            margin-bottom: 13px;
            background: #fff;
        }

        .form-label {
            font-weight: 600;
            font-size: 14px;
        }

        @media (max-width: 767px) {
            .sidebar {
                min-height: auto;
                padding: 15px;
            }

            .sidebar .nav-links {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
            }

            .sidebar a {
                margin: 0;
                padding: 9px 10px;
                font-size: 13px;
            }

            .main-content {
                padding: 18px 12px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="container-fluid">
    <div class="row">

        <!-- INSTRUCTOR SIDEBAR -->
        <aside class="col-md-3 col-lg-2 sidebar">

            <div class="brand">
                <i class="bi bi-car-front-fill"></i>
                UK DRIVE SCHOOL
                <div class="small fw-normal mt-2 text-white-50">
                    Instructor Portal
                </div>
            </div>

            <div class="nav-links">
                <a href="#overview" class="active">
                    <i class="bi bi-grid"></i> Dashboard
                </a>

                <a href="#lessons">
                    <i class="bi bi-journal-check"></i> My Lessons
                </a>

                <a href="#schedule">
                    <i class="bi bi-calendar-week"></i> Schedule
                </a>

                <a href="{{ route('instructor.calendar') }}">
                    <i class="bi bi-calendar3"></i> Schedule Calendar
                </a>

                <a href="#availability">
                    <i class="bi bi-clock-history"></i> My Availability
                </a>

                <a href="#time-off">
                    <i class="bi bi-calendar-x"></i> My Time Off
                </a>

                <a href="#profile">
                    <i class="bi bi-person-circle"></i> My Profile
                </a>

                <a href="{{ route('logout') }}"
                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>

            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                @csrf
            </form>

        </aside>

        <!-- MAIN DASHBOARD -->
        <main class="col-md-9 col-lg-10 main-content">

            <!-- HEADER -->
            <div class="topbar" id="overview">
                <div>
                    <h3 class="fw-bold mb-1">Instructor Dashboard</h3>
                    <p class="muted mb-0">
                        Welcome back, {{ $instructor->name }}.
                        Manage your lessons and teaching schedule here.
                    </p>
                </div>

                <span class="badge bg-success p-2">
                    <i class="bi bi-check-circle"></i> Account Active
                </span>
            </div>

            <!-- FLASH MESSAGES -->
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

            <!-- STATISTICS -->
            <div class="row g-3 mb-3">

                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-journal-text"></i></div>
                        <div class="stat-number">{{ $assignedCount }}</div>
                        <div class="muted">Assigned Lessons</div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                        <div class="stat-number">{{ $pendingCount }}</div>
                        <div class="muted">Awaiting Decision</div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
                        <div class="stat-number">{{ $approvedCount }}</div>
                        <div class="muted">Approved Lessons</div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                        <div class="stat-number">{{ $upcomingCount }}</div>
                        <div class="muted">Upcoming Lessons</div>
                    </div>
                </div>

            </div>

            <!-- UPCOMING SCHEDULE -->
            <section id="schedule" class="panel section-anchor">
                <h5 class="section-title">
                    <i class="bi bi-calendar-week text-primary"></i>
                    Upcoming Schedule
                </h5>

                @forelse($upcomingSessions as $session)
                    <div class="lesson-card">
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <div>
                                <h6>{{ $session->lessonType->name ?? 'Driving Lesson' }}</h6>

                                <div class="lesson-detail">
                                    <i class="bi bi-person"></i>
                                    Student: {{ $session->booking->student->name ?? 'Student' }}
                                </div>

                                <div class="lesson-detail">
                                    <i class="bi bi-calendar"></i>
                                    {{ $session->starts_at->format('D, d M Y') }}
                                </div>

                                <div class="lesson-detail">
                                    <i class="bi bi-clock"></i>
                                    {{ $session->starts_at->format('h:i A') }}
                                    - {{ $session->ends_at->format('h:i A') }}
                                </div>
                            </div>

                            <span class="status status-approved">Approved</span>
                        </div>
                    </div>
                @empty
                    <p class="muted mb-0">
                        You currently have no upcoming approved lessons.
                    </p>
                @endforelse
            </section>

            <!-- ASSIGNED LESSONS -->
            <section id="lessons" class="panel section-anchor">
                <h5 class="section-title">
                    <i class="bi bi-journal-check text-primary"></i>
                    My Assigned Lessons
                </h5>

                <p class="muted small">
                    Review your paid bookings and respond to pending requests.
                </p>

                @forelse($sessions as $session)

                    <div class="lesson-card">

                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">

                            <div>
                                <h6>{{ $session->lessonType->name ?? 'Driving Lesson' }}</h6>

                                <div class="lesson-detail">
                                    <i class="bi bi-person"></i>
                                    {{ $session->booking->student->name ?? 'Student' }}
                                </div>

                                <div class="lesson-detail">
                                    <i class="bi bi-calendar"></i>
                                    {{ $session->starts_at->format('D, d M Y') }}
                                </div>

                                <div class="lesson-detail">
                                    <i class="bi bi-clock"></i>
                                    {{ $session->starts_at->format('h:i A') }}
                                    - {{ $session->ends_at->format('h:i A') }}
                                </div>

                                <div class="lesson-detail">
                                    <i class="bi bi-hourglass"></i>
                                    {{ $session->duration_minutes }} minutes
                                </div>

                                <div class="lesson-detail">
                                    <i class="bi bi-currency-pound"></i>
                                    £{{ number_format((float) $session->price_gbp, 2) }}
                                </div>

                                <div class="lesson-detail">
                                    <i class="bi bi-receipt"></i>
                                    Booking #{{ $session->booking_id }}
                                </div>
                            </div>

                            <div>
                                @if($session->instructor_decision === 'approved')
                                    <span class="status status-approved">Approved</span>
                                @elseif($session->instructor_decision === 'rejected')
                                    <span class="status status-rejected">Rejected</span>
                                @else
                                    <span class="status status-pending">Awaiting Decision</span>
                                @endif
                            </div>

                        </div>

                        @if($session->instructor_decision === 'pending')

                            <div class="border-top pt-3">
                                <div class="d-flex flex-wrap gap-2">

                                    <form method="POST"
                                          action="{{ route('instructor.bookings.approve', $session) }}"
                                          onsubmit="return confirm('Are you sure you want to approve this lesson?');">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="bi bi-check-lg"></i> Approve Lesson
                                        </button>
                                    </form>

                                    <button type="button"
                                            class="btn btn-outline-danger btn-sm"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#reject-{{ $session->id }}">
                                        <i class="bi bi-x-lg"></i> Reject Lesson
                                    </button>

                                </div>

                                <div class="collapse mt-3" id="reject-{{ $session->id }}">
                                    <form method="POST"
                                          action="{{ route('instructor.bookings.reject', $session) }}">
                                        @csrf
                                        @method('PATCH')

                                        <label class="form-label fw-semibold">
                                            Reason for rejection
                                        </label>

                                        <textarea name="reason"
                                                  class="form-control mb-2"
                                                  rows="3"
                                                  minlength="5"
                                                  maxlength="1000"
                                                  required
                                                  placeholder="Explain why you cannot accept this lesson."></textarea>

                                        <button type="submit"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Submit this rejection?');">
                                            Confirm Rejection
                                        </button>
                                    </form>
                                </div>
                            </div>

                        @elseif($session->instructor_decision === 'rejected')

                            <div class="alert alert-danger mt-2 mb-0">
                                <strong>Rejection reason:</strong>
                                {{ $session->instructor_rejection_reason ?: 'No reason provided.' }}
                            </div>

                        @endif

                        @if($session->instructor_responded_at)
                            <div class="muted small mt-2">
                                Responded:
                                {{ $session->instructor_responded_at->format('d M Y, h:i A') }}
                            </div>
                        @endif

                    </div>

                @empty
                    <div class="text-center py-5">
                        <i class="bi bi-calendar2-x display-4 text-secondary"></i>
                        <h6 class="mt-3">No Assigned Lessons Yet</h6>
                        <p class="muted mb-0">
                            Paid bookings assigned to you will appear here.
                        </p>
                    </div>
                @endforelse

                <div class="mt-3">
                    {{ $sessions->fragment('lessons')->links('pagination::bootstrap-5') }}
                </div>
            </section>

            <!-- WEEKLY AVAILABILITY -->
            <section id="availability" class="panel section-anchor">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="section-title mb-1">
                            <i class="bi bi-clock-history text-primary"></i>
                            My Weekly Availability
                        </h5>
                        <p class="muted small mb-0">
                            Set the days and hours you are available to teach.
                        </p>
                    </div>
                </div>

                <div class="management-card mt-3">
                    <h6 class="fw-bold mb-3">Add Working Hours</h6>

                    <form method="POST" action="{{ route('instructor.availability.store') }}">
                        @csrf

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Day of the Week</label>
                                <select name="day_of_week" class="form-select" required>
                                    <option value="">Select day</option>
                                    <option value="1">Monday</option>
                                    <option value="2">Tuesday</option>
                                    <option value="3">Wednesday</option>
                                    <option value="4">Thursday</option>
                                    <option value="5">Friday</option>
                                    <option value="6">Saturday</option>
                                    <option value="7">Sunday</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Starting Time</label>
                                <input type="time" name="start_time" class="form-control" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Ending Time</label>
                                <input type="time" name="end_time" class="form-control" required>
                            </div>

                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-plus-lg"></i> Add
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <h6 class="fw-bold mt-4 mb-3">My Working Hours</h6>

                @forelse($availabilities as $availability)

                    <div class="management-card">
                        <div class="row align-items-center g-3">

                            <div class="col-lg-3">
                                <strong>
                                    {{ [
                                        1 => 'Monday',
                                        2 => 'Tuesday',
                                        3 => 'Wednesday',
                                        4 => 'Thursday',
                                        5 => 'Friday',
                                        6 => 'Saturday',
                                        7 => 'Sunday'
                                    ][$availability->day_of_week] ?? 'Unknown Day' }}
                                </strong>
                                <div class="small muted">Weekly availability</div>
                            </div>

                            <div class="col-lg-5">
                                {{ \Illuminate\Support\Carbon::parse($availability->start_time)->format('h:i A') }}
                                -
                                {{ \Illuminate\Support\Carbon::parse($availability->end_time)->format('h:i A') }}
                            </div>

                            <div class="col-lg-4 d-flex flex-wrap gap-2">

                                <button type="button"
                                        class="btn btn-outline-primary btn-sm"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#edit-availability-{{ $availability->id }}">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>

                                <form method="POST"
                                      action="{{ route('instructor.availability.destroy', $availability) }}"
                                      onsubmit="return confirm('Delete this availability period?');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </form>

                            </div>
                        </div>

                        <div class="collapse mt-3" id="edit-availability-{{ $availability->id }}">
                            <form method="POST"
                                  action="{{ route('instructor.availability.update', $availability) }}">
                                @csrf
                                @method('PUT')

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Day</label>
                                        <select name="day_of_week" class="form-select" required>
                                            @foreach([
                                                1 => 'Monday',
                                                2 => 'Tuesday',
                                                3 => 'Wednesday',
                                                4 => 'Thursday',
                                                5 => 'Friday',
                                                6 => 'Saturday',
                                                7 => 'Sunday'
                                            ] as $dayNumber => $dayName)
                                                <option value="{{ $dayNumber }}"
                                                    @selected($availability->day_of_week == $dayNumber)>
                                                    {{ $dayName }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label">Start Time</label>
                                        <input type="time"
                                               name="start_time"
                                               class="form-control"
                                               value="{{ substr($availability->start_time, 0, 5) }}"
                                               required>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label">End Time</label>
                                        <input type="time"
                                               name="end_time"
                                               class="form-control"
                                               value="{{ substr($availability->end_time, 0, 5) }}"
                                               required>
                                    </div>

                                    <div class="col-md-2 d-flex align-items-end">
                                        <button type="submit" class="btn btn-success w-100">
                                            Save
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                @empty
                    <div class="text-center py-4">
                        <i class="bi bi-clock display-5 text-secondary"></i>
                        <p class="muted mt-2 mb-0">
                            You have not added any weekly working hours.
                        </p>
                    </div>
                @endforelse

            </section>

            <!-- TIME OFF MANAGEMENT -->
            <section id="time-off" class="panel section-anchor">

                <h5 class="section-title">
                    <i class="bi bi-calendar-x text-primary"></i>
                    My Time Off
                </h5>

                <p class="muted small">
                    Record dates or periods when you will not be available for lessons.
                    All-day unavailability can be recorded by leaving both time fields empty.
                </p>

                <div class="management-card">
                    <h6 class="fw-bold mb-3">Add Unavailable Period</h6>

                    <form method="POST" action="{{ route('instructor.time-off.store') }}">
                        @csrf

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input type="date"
                                       name="start_date"
                                       class="form-control"
                                       min="{{ now()->toDateString() }}"
                                       required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input type="date"
                                       name="end_date"
                                       class="form-control"
                                       min="{{ now()->toDateString() }}"
                                       required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Starting Time (Optional)</label>
                                <input type="time" name="start_time" class="form-control">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Ending Time (Optional)</label>
                                <input type="time" name="end_time" class="form-control">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">Reason</label>
                                <select name="reason" class="form-select">
                                    <option value="">Select reason (optional)</option>
                                    <option value="Holiday">Holiday</option>
                                    <option value="Personal Leave">Personal Leave</option>
                                    <option value="Sick Leave">Sick Leave</option>
                                    <option value="Training">Training</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">Additional Notes (Optional)</label>
                                <textarea name="notes"
                                          class="form-control"
                                          rows="2"
                                          maxlength="2000"
                                          placeholder="Additional information..."></textarea>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-plus-lg"></i> Add Time Off
                                </button>
                            </div>

                        </div>
                    </form>
                </div>

                <h6 class="fw-bold mt-4 mb-3">My Unavailable Periods</h6>

                @forelse($timeOffs as $timeOff)

                    <div class="management-card">

                        <div class="d-flex justify-content-between flex-wrap gap-2">

                            <div>
                                <strong>
                                    {{ $timeOff->start_date->format('d M Y') }}
                                    @if(!$timeOff->start_date->isSameDay($timeOff->end_date))
                                        - {{ $timeOff->end_date->format('d M Y') }}
                                    @endif
                                </strong>

                                <div class="small muted mt-1">
                                    @if($timeOff->start_time && $timeOff->end_time)
                                        {{ \Illuminate\Support\Carbon::parse($timeOff->start_time)->format('h:i A') }}
                                        -
                                        {{ \Illuminate\Support\Carbon::parse($timeOff->end_time)->format('h:i A') }}
                                    @else
                                        All day
                                    @endif
                                </div>

                                @if($timeOff->reason)
                                    <div class="small mt-2">
                                        <strong>Reason:</strong> {{ $timeOff->reason }}
                                    </div>
                                @endif

                                @if($timeOff->notes)
                                    <div class="small muted mt-1">
                                        {{ $timeOff->notes }}
                                    </div>
                                @endif
                            </div>

                            <div class="d-flex gap-2 align-items-start">

                                <button type="button"
                                        class="btn btn-outline-primary btn-sm"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#edit-timeoff-{{ $timeOff->id }}">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>

                                <form method="POST"
                                      action="{{ route('instructor.time-off.destroy', $timeOff) }}"
                                      onsubmit="return confirm('Delete this time-off record?');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </form>

                            </div>
                        </div>

                        <div class="collapse mt-3" id="edit-timeoff-{{ $timeOff->id }}">
                            <form method="POST"
                                  action="{{ route('instructor.time-off.update', $timeOff) }}">
                                @csrf
                                @method('PUT')

                                <div class="row g-3">

                                    <div class="col-md-6">
                                        <label class="form-label">Start Date</label>
                                        <input type="date"
                                               name="start_date"
                                               class="form-control"
                                               value="{{ $timeOff->start_date->format('Y-m-d') }}"
                                               required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">End Date</label>
                                        <input type="date"
                                               name="end_date"
                                               class="form-control"
                                               value="{{ $timeOff->end_date->format('Y-m-d') }}"
                                               required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Starting Time</label>
                                        <input type="time"
                                               name="start_time"
                                               class="form-control"
                                               value="{{ $timeOff->start_time ? substr($timeOff->start_time, 0, 5) : '' }}">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Ending Time</label>
                                        <input type="time"
                                               name="end_time"
                                               class="form-control"
                                               value="{{ $timeOff->end_time ? substr($timeOff->end_time, 0, 5) : '' }}">
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label">Reason</label>
                                        <input type="text"
                                               name="reason"
                                               class="form-control"
                                               maxlength="100"
                                               value="{{ $timeOff->reason }}">
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label">Notes</label>
                                        <textarea name="notes"
                                                  class="form-control"
                                                  rows="2"
                                                  maxlength="2000">{{ $timeOff->notes }}</textarea>
                                    </div>

                                    <div class="col-12">
                                        <button type="submit" class="btn btn-success btn-sm">
                                            Save Changes
                                        </button>
                                    </div>

                                </div>
                            </form>
                        </div>

                    </div>

                @empty
                    <div class="text-center py-4">
                        <i class="bi bi-calendar-check display-5 text-secondary"></i>
                        <p class="muted mt-2 mb-0">
                            You have no unavailable periods recorded.
                        </p>
                    </div>
                @endforelse

            </section>

            <!-- PROFILE -->
            <section id="profile" class="panel section-anchor">

                <h5 class="section-title">
                    <i class="bi bi-person-circle text-primary"></i>
                    My Profile
                </h5>

                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="profile-icon">
                        <i class="bi bi-person-fill"></i>
                    </div>

                    <div>
                        <h5 class="mb-1">{{ $instructor->name }}</h5>
                        <div class="muted">Driving Instructor</div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="muted small">Full Name</div>
                        <strong>{{ $instructor->name }}</strong>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="muted small">Email Address</div>
                        <strong>{{ $instructor->email }}</strong>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="muted small">Account Role</div>
                        <strong>Instructor</strong>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="muted small">Account Status</div>
                        <strong class="text-success">Active</strong>
                    </div>
                </div>

                <p class="muted small mb-0">
                    For changes to your personal details or password,
                    contact the school administrator.
                </p>

            </section>

            <footer class="text-center muted small py-3">
                &copy; {{ date('Y') }} UK Drive School Portal.
                Instructor Control Centre.
            </footer>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
