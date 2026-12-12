<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | UK Drive School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7fb; color: #243b53; }
        .container { max-width: 900px; }
        .notification {
            background: white;
            border: 1px solid #e5eaf0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 14px;
        }
        .unread { border-left: 4px solid #1769aa; }
        .muted { color: #829ab1; }
    </style>
</head>
<body>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold mb-1">Notifications</h2>
            <p class="muted mb-0">Stay updated on your driving lessons and bookings.</p>
        </div>

        <a href="{{ url('/student/dashboard') }}" class="btn btn-outline-primary">
            &larr; Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($unreadCount > 0)
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="badge bg-primary">
                {{ $unreadCount }} unread notification(s)
            </span>

            <form method="POST" action="{{ route('student.notifications.read-all') }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm btn-outline-primary">
                    Mark All as Read
                </button>
            </form>
        </div>
    @endif

    @forelse($notifications as $notification)

        <div class="notification {{ $notification->read_at ? '' : 'unread' }}">

            <div class="d-flex justify-content-between flex-wrap gap-2">
                <h5 class="fw-bold mb-2">
                    {{ $notification->data['title'] ?? 'Notification' }}
                </h5>

                @if(!$notification->read_at)
                    <span class="badge bg-primary">New</span>
                @else
                    <span class="badge bg-light text-secondary">Read</span>
                @endif
            </div>

            <p class="mb-2">
                {{ $notification->data['message'] ?? '' }}
            </p>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="muted">
                    {{ $notification->created_at->format('d M Y, h:i A') }}
                    &middot;
                    {{ $notification->created_at->diffForHumans() }}
                </small>

                <div class="d-flex gap-2">

                    @if(!empty($notification->data['booking_id']))
                        <a href="{{ route('student.bookings.show', $notification->data['booking_id']) }}"
                           class="btn btn-sm btn-outline-primary">
                            View Booking
                        </a>
                    @endif

                    @if(!$notification->read_at)
                        <form method="POST"
                              action="{{ route('student.notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-primary">
                                Mark as Read
                            </button>
                        </form>
                    @endif

                </div>
            </div>

        </div>

    @empty

        <div class="bg-white rounded-4 text-center p-5 shadow-sm">
            <div style="font-size:45px;">&#128276;</div>
            <h4 class="fw-bold mt-3">You're All Caught Up!</h4>
            <p class="text-secondary mb-0">
                You don't have any notifications yet.
            </p>
        </div>

    @endforelse

    <div class="mt-4">
        {{ $notifications->links() }}
    </div>

</div>

</body>
</html>
