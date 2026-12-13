<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ auth()->user()->role === 'student' ? 'Student Dashboard' : 'Dashboard' }} | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --navy: #102a43;
            --blue: #1769aa;
            --light: #f4f7fb;
        }

        body {
            background: var(--light);
            font-family: Arial, sans-serif;
            color: #263445;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            min-height: 100vh;
            background: var(--navy);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 18px;
            z-index: 100;
            overflow-y: auto;
            box-sizing: border-box;
        }

        .brand {
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 1px;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: #d8e2ec;
            text-decoration: none;
            padding: 13px 14px;
            border-radius: 8px;
            margin-bottom: 7px;
        }

        .sidebar a.active,
        .sidebar a:hover {
            background: #1769aa;
            color: white;
        }

        .sidebar a i {
            margin-right: 10px;
        }

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            background: white;
            padding: 17px 22px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 12px rgba(0,0,0,.04);
        }

        .stat-card, .content-card {
            background: white;
            border: none;
            border-radius: 12px;
            padding: 23px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
            height: 100%;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 22px;
            background: #e7f1fb;
            color: var(--blue);
            margin-bottom: 18px;
        }

        .stat-number {
            font-size: 29px;
            font-weight: 800;
            margin: 5px 0;
        }

        .section-title {
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .quick-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #edf0f4;
            color: #263445;
            text-decoration: none;
        }

        .quick-link:last-child {
            border-bottom: none;
        }

        .quick-link:hover {
            color: var(--blue);
        }

        .booking-item {
            padding: 16px 0;
            border-bottom: 1px solid #edf0f4;
        }

        .booking-item:last-child {
            border-bottom: none;
        }

        .btn-primary {
            background: var(--blue);
            border-color: var(--blue);
        }

        .btn-primary:hover {
            background: #10558d;
            border-color: #10558d;
        }

        .welcome-banner {
            background: linear-gradient(120deg, #102a43, #1769aa);
            color: white;
            padding: 30px;
            border-radius: 13px;
            margin-bottom: 25px;
        }

        .welcome-banner h3 {
            font-weight: 800;
        }

        .welcome-banner p {
            color: #e0ebf5;
            margin-bottom: 0;
        }

        .profile-line {
            padding: 12px 0;
            border-bottom: 1px solid #edf0f4;
        }

        .profile-line:last-child {
            border-bottom: none;
        }

        .empty-state {
            text-align: center;
            padding: 30px 10px;
            color: #718096;
        }

        .empty-state i {
            font-size: 38px;
            color: #aab8c5;
        }

        @media(max-width: 768px) {
            .sidebar {
                width: 100%;
                min-height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 18px;
            }

            .sidebar nav {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 5px;
            }

            .topbar {
                gap: 15px;
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

@php
    $currentUser = auth()->user();

    $isAdmin = in_array($currentUser->role, ['admin', 'super_admin']);
    $isStudent = $currentUser->role === 'student';
    $isInstructor = $currentUser->role === 'instructor';
    $isCustomerService = $currentUser->role === 'customer_service';

    $dashboardUrl = $isStudent
        ? url('/student/dashboard')
        : ($isAdmin ? url('/admin/dashboard') : url('/'));

    if ($isAdmin) {
        $studentCount = \App\Models\User::where('role', 'student')->count();
        $instructorCount = \App\Models\User::where('role', 'instructor')->count();
        $adminCount = \App\Models\User::whereIn('role', ['admin', 'super_admin'])->count();
        $bookingCount = \App\Models\Booking::count();
    }

    if ($isStudent) {
        $myBookings = \App\Models\Booking::where('student_id', $currentUser->id)
            ->count();

        $pendingPaymentCount = \App\Models\Booking::where('student_id', $currentUser->id)
            ->where('payment_status', 'pending')
            ->where('status', 'awaiting_payment')
            ->where('hold_expires_at', '>', now())
            ->count();

        $paidBookingTotal = \App\Models\Booking::where('student_id', $currentUser->id)
            ->where('payment_status', 'paid')
            ->sum('total_amount');

        $upcomingSessions = \App\Models\BookingSession::with([
                'booking',
                'lessonType',
                'instructor'
            ])
            ->whereHas('booking', function ($query) use ($currentUser) {
                $query->where('student_id', $currentUser->id)
                    ->where('payment_status', 'paid');
            })
            ->where('starts_at', '>=', now())
            ->where('instructor_decision', '!=', 'rejected')
            ->orderBy('starts_at')
            ->take(5)
            ->get();

        $completedSessions = \App\Models\BookingSession::whereHas(
                'booking',
                function ($query) use ($currentUser) {
                    $query->where('student_id', $currentUser->id)
                        ->where('payment_status', 'paid');
                }
            )
            ->where('ends_at', '<', now())
            ->count();
    }
@endphp

<aside class="sidebar">

    <div class="brand">
        <i class="bi bi-car-front-fill"></i> UK DRIVE SCHOOL
    </div>

    <nav>
        <a href="{{ $dashboardUrl }}" class="active">
            <i class="bi bi-grid"></i> Dashboard
        </a>

        @if($isStudent)

            <a href="{{ route('student.bookings.create') }}">
                <i class="bi bi-calendar-plus"></i> Book a Lesson
            </a>

            <a href="{{ route('student.bookings.index') }}">
                <i class="bi bi-journal-text"></i> My Bookings
            </a>

            <a href="{{ route('student.notifications.index') }}">
                <i class="bi bi-bell"></i> Notifications
            </a>

            <a href="#upcoming-lessons">
                <i class="bi bi-car-front"></i> Upcoming Lessons
            </a>

            <a href="{{ route('student.profile.edit') }}">
                <i class="bi bi-person"></i> My Profile
            </a>

        @elseif($isAdmin)

            <a href="{{ route('admin.students.index') }}">
                <i class="bi bi-people"></i> Students
            </a>

            <a href="{{ route('admin.instructors.index') }}">
                <i class="bi bi-person-badge"></i> Instructors
            </a>

            <a href="{{ route('admin.staff.index') }}">
                <i class="bi bi-person-gear"></i> Staff Management
            </a>

            <a href="{{ route('admin.lessons.index') }}">
                <i class="bi bi-car-front"></i> Lesson Management
            </a>

            <a href="{{ route('admin.payments.index') }}">
                <i class="bi bi-shield-check"></i> Payment Verification
            </a>

            <a href="{{ route('admin.payments.settings') }}">
                <i class="bi bi-credit-card"></i> Payment Settings
            </a>

            <a href="{{ route('admin.bookings.index') }}">
                <i class="bi bi-calendar-check"></i> Lesson Bookings
            </a>

            <a href="{{ route('admin.reschedule-fee-bands.index') }}">
                <i class="bi bi-cash-coin"></i> Rescheduling Fee Bands
            </a>

            <a href="{{ route('admin.reschedules.index') }}">
                <i class="bi bi-calendar2-range"></i> Rescheduling Requests
            </a>

        @elseif($isInstructor)

            <a href="{{ url('/instructor/dashboard') }}">
                <i class="bi bi-calendar-check"></i> My Dashboard
            </a>

        @elseif($isCustomerService)

            <a href="{{ url('/customer-service/dashboard') }}">
                <i class="bi bi-headset"></i> Service Dashboard
            </a>

        @endif
    </nav>

</aside>

<main class="main">

    <div class="topbar">

        <div>
            <h5 class="mb-1 fw-bold">
                {{ $isAdmin ? 'Administrator Dashboard' : ($isStudent ? 'Student Dashboard' : 'My Dashboard') }}
            </h5>
            <small class="text-muted">UK Drive School Portal</small>
        </div>

        <div class="d-flex align-items-center gap-3">

            <div class="text-end">
                <strong>{{ $currentUser->name }}</strong><br>
                <small class="text-muted">
                    {{ ucfirst(str_replace('_', ' ', $currentUser->role)) }}
                </small>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </button>
            </form>

        </div>

    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($isStudent)

        <div class="welcome-banner">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h3>Welcome, {{ $currentUser->name }}!</h3>
                    <p>Manage your driving lessons, bookings and learning schedule from your personal portal.</p>
                </div>

                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="{{ route('student.bookings.create') }}"
                       class="btn btn-light btn-lg">
                        <i class="bi bi-plus-circle me-1"></i>
                        Book a Lesson
                    </a>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">

            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div class="text-muted">My Bookings</div>
                    <div class="stat-number">{{ $myBookings }}</div>
                    <small class="text-muted">Total bookings created</small>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div class="text-muted">Awaiting Payment</div>
                    <div class="stat-number">{{ $pendingPaymentCount }}</div>
                    <small class="text-muted">Active payment reservations</small>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-car-front"></i>
                    </div>
                    <div class="text-muted">Upcoming Lessons</div>
                    <div class="stat-number">{{ $upcomingSessions->count() }}</div>
                    <small class="text-muted">Next scheduled lessons shown below</small>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div class="text-muted">Past Lessons</div>
                    <div class="stat-number">{{ $completedSessions }}</div>
                    <small class="text-muted">Paid sessions whose time has passed</small>
                </div>
            </div>

        </div>

        <div class="row g-4">

            <div class="col-lg-7">

                <div class="content-card" id="upcoming-lessons">

                    <h5 class="section-title">
                        <i class="bi bi-calendar-event me-2"></i>
                        Upcoming Lessons
                    </h5>

                    @forelse($upcomingSessions as $session)

                        <div class="booking-item">

                            <div class="d-flex justify-content-between align-items-start gap-3">

                                <div>
                                    <strong>{{ $session->lessonType->name ?? 'Driving Lesson' }}</strong>

                                    <div class="small text-muted mt-2">
                                        <i class="bi bi-calendar3 me-1"></i>
                                        {{ $session->starts_at->format('D, d M Y') }}
                                    </div>

                                    <div class="small text-muted mt-1">
                                        <i class="bi bi-clock me-1"></i>
                                        {{ $session->starts_at->format('h:i A') }}
                                        – {{ $session->ends_at->format('h:i A') }}
                                    </div>

                                    <div class="small text-muted mt-1">
                                        <i class="bi bi-person-badge me-1"></i>
                                        Instructor:
                                        {{ $session->instructor->name ?? 'Not assigned' }}
                                    </div>
                                </div>

                                <span class="badge {{ $session->instructor_decision === 'approved' ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ ucfirst(str_replace('_', ' ', $session->instructor_decision)) }}
                                </span>

                            </div>

                        </div>

                    @empty

                        <div class="empty-state">
                            <i class="bi bi-calendar2-x"></i>
                            <h6 class="mt-3">No Upcoming Lessons</h6>
                            <p class="small">Your confirmed lesson sessions will appear here.</p>

                            <a href="{{ route('student.bookings.create') }}"
                               class="btn btn-primary">
                                Book Your First Lesson
                            </a>
                        </div>

                    @endforelse

                </div>

                <div class="content-card mt-4" id="my-bookings">

                    <h5 class="section-title">
                        <i class="bi bi-journal-text me-2"></i>
                        My Booking Overview
                    </h5>

                    <div class="quick-link">
                        <span>Total bookings</span>
                        <strong>{{ $myBookings }}</strong>
                    </div>

                    <div class="quick-link">
                        <span>Paid booking value</span>
                        <strong>£{{ number_format((float)$paidBookingTotal, 2) }}</strong>
                    </div>

                    <div class="quick-link">
                        <span>Completed lesson sessions</span>
                        <strong>{{ $completedSessions }}</strong>
                    </div>

                    <div class="pt-3">
                        <a href="{{ route('student.bookings.create') }}"
                           class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i>
                            Make Another Booking
                        </a>
                    </div>

                </div>

            </div>

            <div class="col-lg-5">

                <div class="content-card" id="profile">

                    <h5 class="section-title">
                        <i class="bi bi-person-circle me-2"></i>
                        My Profile
                    </h5>

                    <div class="profile-line">
                        <small class="text-muted">Full Name</small>
                        <div class="fw-semibold">{{ $currentUser->name }}</div>
                    </div>

                    <div class="profile-line">
                        <small class="text-muted">Email Address</small>
                        <div class="fw-semibold">{{ $currentUser->email }}</div>
                    </div>

                    <div class="profile-line">
                        <small class="text-muted">Phone Number</small>
                        <div class="fw-semibold">{{ $currentUser->phone ?? 'Not provided' }}</div>
                    </div>

                    <div class="profile-line">
                        <small class="text-muted">Account Type</small>
                        <div class="fw-semibold">Student</div>
                    </div>

                    <div class="profile-line">
                        <small class="text-muted">Account Status</small>
                        <div>
                            <span class="badge {{ $currentUser->is_active ? 'bg-success' : 'bg-danger' }}">
                                {{ $currentUser->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                    </div>

                </div>

                <div class="content-card mt-4">

                    <h5 class="section-title">
                        <i class="bi bi-info-circle me-2"></i>
                        Student Support
                    </h5>

                    <p class="text-muted small">
                        Need help with your lessons or bookings? Contact the driving school administration.
                    </p>

                    <p class="mb-0">
                        <i class="bi bi-envelope me-2"></i>
                        Contact the school through its official support channel.
                    </p>

                </div>

            </div>

        </div>

    @elseif($isAdmin)

        <h3 class="fw-bold mb-2">Welcome, {{ $currentUser->name }}!</h3>
        <p class="text-muted mb-4">Here's an overview of your driving school portal.</p>

        <div class="row g-4 mb-4">

            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-people"></i></div>
                    <div class="text-muted">Total Students</div>
                    <div class="stat-number">{{ $studentCount }}</div>
                    <small class="text-muted">Registered student accounts</small>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-person-badge"></i></div>
                    <div class="text-muted">Instructors</div>
                    <div class="stat-number">{{ $instructorCount }}</div>
                    <small class="text-muted">Registered instructor accounts</small>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-shield-check"></i></div>
                    <div class="text-muted">Administrators</div>
                    <div class="stat-number">{{ $adminCount }}</div>
                    <small class="text-muted">Administrative accounts</small>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="stat-card">
                    <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                    <div class="text-muted">Bookings</div>
                    <div class="stat-number">{{ $bookingCount }}</div>
                    <small class="text-muted">Total booking records</small>
                </div>
            </div>

        </div>

        <div class="row g-4">

            <div class="col-lg-7">
                <div class="content-card">
                    <h5 class="section-title">School Management</h5>

                    <a href="{{ route('admin.students.index') }}" class="quick-link">
                        <span><i class="bi bi-people me-2"></i> Student Management</span>
                        <span class="badge bg-success">Manage</span>
                    </a>

                    <a href="{{ route('admin.instructors.index') }}" class="quick-link">
                        <span><i class="bi bi-person-badge me-2"></i> Instructor Management</span>
                        <span class="badge bg-success">Manage</span>
                    </a>

                    <a href="{{ route('admin.staff.index') }}" class="quick-link">
                        <span><i class="bi bi-person-gear me-2"></i> Staff Management</span>
                        <span class="badge bg-success">Manage</span>
                    </a>

                    <a href="{{ route('admin.lessons.index') }}" class="quick-link">
                        <span><i class="bi bi-car-front me-2"></i> Driving Lessons</span>
                        <span class="badge bg-success">Manage</span>
                    </a>

                    <a href="{{ route('admin.payments.index') }}" class="quick-link">
                        <span><i class="bi bi-shield-check me-2"></i> Payment Verification</span>
                        <span class="badge bg-warning text-dark">Review</span>
                    </a>

                    <a href="{{ route('admin.payments.settings') }}" class="quick-link">
                        <span><i class="bi bi-credit-card me-2"></i> Payment Settings</span>
                        <span class="badge bg-success">Configure</span>
                    </a>

                    <a href="{{ route('admin.bookings.index') }}" class="quick-link">
                        <span><i class="bi bi-calendar-check me-2"></i> Lesson Bookings & Booking Management</span>
                    </a>

                    <a href="{{ route('admin.reschedule-fee-bands.index') }}" class="quick-link">
                        <span><i class="bi bi-cash-coin me-2"></i> Rescheduling Fee Bands</span>
                        <span class="badge bg-success">Configure</span>
                    </a>

                    <a href="{{ route('admin.reschedules.index') }}" class="quick-link">
                        <span><i class="bi bi-calendar2-range me-2"></i> Rescheduling Requests</span>
                        <span class="badge bg-warning text-dark">Review</span>
                    </a>

                </div>
            </div>

            <div class="col-lg-5">
                <div class="content-card">
                    <h5 class="section-title">Administrator Profile</h5>

                    <p><strong>Name:</strong> {{ $currentUser->name }}</p>
                    <p><strong>Email:</strong> {{ $currentUser->email }}</p>
                    <p><strong>Phone:</strong> {{ $currentUser->phone ?? 'Not provided' }}</p>
                    <p><strong>Account Type:</strong> {{ ucfirst(str_replace('_', ' ', $currentUser->role)) }}</p>

                    <hr>

                    <p class="text-muted mb-0">
                        Your account gives you access to the school's management functions.
                    </p>
                </div>
            </div>

        </div>

    @else

        <div class="welcome-banner">
            <h3>Welcome, {{ $currentUser->name }}!</h3>
            <p>Your UK Drive School staff portal.</p>
        </div>

        <div class="content-card">
            <h5 class="section-title">Account Information</h5>
            <p><strong>Name:</strong> {{ $currentUser->name }}</p>
            <p><strong>Email:</strong> {{ $currentUser->email }}</p>
            <p><strong>Role:</strong> {{ ucfirst(str_replace('_', ' ', $currentUser->role)) }}</p>
        </div>

    @endif

    <footer class="text-center text-muted mt-5 small">
        &copy; {{ date('Y') }} UK Drive School. All rights reserved.
    </footer>

</main>

</body>
</html>
