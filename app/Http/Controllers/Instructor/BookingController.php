<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\BookingSession;
use App\Notifications\BookingUpdateNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $instructor = $request->user();

        abort_unless(
            $instructor->role === 'instructor' && $instructor->is_active,
            403
        );

        // Include paid lessons and active unpaid reservations.
        $baseQuery = BookingSession::query()
            ->where('instructor_id', $instructor->id)
            ->whereHas('booking', function ($query) {
                $query->where(function ($status) {
                    $status->where('payment_status', 'paid')
                        ->orWhere(function ($pending) {
                            $pending
                                ->where('payment_status', 'pending')
                                ->where('status', 'awaiting_payment')
                                ->where('hold_expires_at', '>', now());
                        });
                });
            })
            ->whereNotIn('status', [
                'payment_rejected',
                'cancelled',
                'rejected',
            ]);

        $assignedCount = (clone $baseQuery)->count();

        $awaitingPaymentCount = (clone $baseQuery)
            ->whereHas('booking', function ($query) {
                $query->where('payment_status', 'pending');
            })
            ->count();

        $paidQuery = (clone $baseQuery)
            ->whereHas('booking', function ($query) {
                $query->where('payment_status', 'paid');
            });

        $pendingCount = (clone $paidQuery)
            ->where('instructor_decision', 'pending')
            ->count();

        $approvedCount = (clone $paidQuery)
            ->where('instructor_decision', 'approved')
            ->count();

        $rejectedCount = (clone $paidQuery)
            ->where('instructor_decision', 'rejected')
            ->count();

        $upcomingCount = (clone $paidQuery)
            ->where('instructor_decision', 'approved')
            ->where('starts_at', '>=', now())
            ->count();

        $sessions = (clone $baseQuery)
            ->with(['booking.student', 'lessonType'])
            ->orderBy('starts_at')
            ->paginate(15);

        $upcomingSessions = (clone $paidQuery)
            ->with(['booking.student', 'lessonType'])
            ->where('instructor_decision', 'approved')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        $availabilities = $instructor->availabilities()
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $timeOffs = $instructor->timeOffs()
            ->where('is_active', true)
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->get();

        return view('instructor.dashboard', compact(
            'instructor',
            'sessions',
            'assignedCount',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'upcomingCount',
            'upcomingSessions',
            'availabilities',
            'timeOffs',
            'awaitingPaymentCount'
        ));
    }

    public function approve(Request $request, BookingSession $session)
    {
        $instructor = $request->user();

        abort_unless(
            $instructor->role === 'instructor' && $instructor->is_active,
            403
        );

        $session = DB::transaction(function () use ($instructor, $session) {
            $lockedSession = BookingSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedSession->instructor_id === $instructor->id,
                403,
                'This lesson is not assigned to you.'
            );

            $booking = $lockedSession->booking()
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $booking->payment_status === 'paid',
                403,
                'This reservation is awaiting student payment. You cannot approve it yet.'
            );

            abort_unless(
                $lockedSession->instructor_decision === 'pending',
                422,
                'A decision has already been made for this lesson.'
            );

            $lockedSession->update([
                'instructor_decision' => 'approved',
                'instructor_responded_at' => now(),
                'status' => 'approved',
                'instructor_rejection_reason' => null,
            ]);

            return $lockedSession->fresh([
                'booking.student',
                'lessonType',
            ]);
        });

        $session->booking->student->notify(
            new BookingUpdateNotification(
                'Lesson Approved',
                'Your ' . $session->lessonType->name .
                ' lesson scheduled for ' .
                $session->starts_at->format('d M Y, h:i A') .
                ' has been approved by your instructor.',
                'booking',
                $session->booking_id
            )
        );

        return back()->with(
            'success',
            'Lesson approved successfully. The student has been notified.'
        );
    }

    public function reject(Request $request, BookingSession $session)
    {
        $instructor = $request->user();

        abort_unless(
            $instructor->role === 'instructor' && $instructor->is_active,
            403
        );

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $session = DB::transaction(function () use (
            $instructor,
            $session,
            $validated
        ) {
            $lockedSession = BookingSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedSession->instructor_id === $instructor->id,
                403,
                'This lesson is not assigned to you.'
            );

            $booking = $lockedSession->booking()
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $booking->payment_status === 'paid',
                403,
                'This reservation is awaiting student payment. You cannot reject it yet.'
            );

            abort_unless(
                $lockedSession->instructor_decision === 'pending',
                422,
                'A decision has already been made for this lesson.'
            );

            $lockedSession->update([
                'instructor_decision' => 'rejected',
                'instructor_responded_at' => now(),
                'instructor_rejection_reason' => $validated['reason'],
                'status' => 'rejected',
            ]);

            return $lockedSession->fresh([
                'booking.student',
                'lessonType',
            ]);
        });

        $session->booking->student->notify(
            new BookingUpdateNotification(
                'Lesson Rejected',
                'Your ' . $session->lessonType->name .
                ' lesson scheduled for ' .
                $session->starts_at->format('d M Y, h:i A') .
                ' was rejected by your instructor. Reason: ' .
                $session->instructor_rejection_reason .
                ' Please contact the school regarding the next steps.',
                'booking',
                $session->booking_id
            )
        );

        return back()->with(
            'success',
            'Lesson rejected successfully. The student has been notified.'
        );
    }
}
