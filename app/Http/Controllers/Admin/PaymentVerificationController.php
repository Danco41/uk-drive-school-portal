<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\User;
use App\Notifications\BookingUpdateNotification;
use App\Services\InstructorAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentVerificationController extends Controller
{
    public function index(): View
    {
        $bookings = Booking::with([
            'student',
            'sessions.lessonType',
            'sessions.instructor',
        ])
            ->where(function ($query) {
                $query->where('payment_status', 'pending')
                    ->orWhere(function ($paid) {
                        $paid->where('payment_status', 'paid')
                            ->whereHas('sessions', function ($sessions) {
                                $sessions->whereNull('instructor_id')
                                    ->orWhere('instructor_decision', 'rejected');
                            });
                    });
            })
            ->latest()
            ->paginate(15);

        return view('admin.payments.index', compact('bookings'));
    }

    public function show(
        Booking $booking,
        InstructorAvailabilityService $availability
    ): View {
        $booking->load([
            'student',
            'preferredInstructor',
            'paymentVerifiedBy',
            'sessions.lessonType',
            'sessions.instructor',
        ]);

        $activeInstructors = User::query()
            ->where('role', 'instructor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $availableInstructors = [];

        foreach ($booking->sessions as $session) {
            $startsAt = Carbon::parse($session->starts_at);
            $endsAt = Carbon::parse($session->ends_at);

            $availableInstructors[$session->id] = collect();

            // Past lessons cannot receive a new instructor assignment.
            if ($startsAt->isPast()) {
                continue;
            }

            foreach ($activeInstructors as $instructor) {
                if ($availability->isAvailable(
                    $instructor,
                    $startsAt,
                    $endsAt,
                    $session->id
                )) {
                    $availableInstructors[$session->id]->push($instructor);
                }
            }

            // Keep the preferred instructor at the top when available.
            if ($booking->preferred_instructor_id) {
                $availableInstructors[$session->id] =
                    $availableInstructors[$session->id]
                        ->sortBy(fn ($instructor) =>
                            $instructor->id === $booking->preferred_instructor_id
                                ? 0 : 1
                        )
                        ->values();
            }
        }

        return view('admin.payments.show', compact(
            'booking',
            'availableInstructors'
        ));
    }

    /**
     * Verify payment independently of booking hold expiry
     * and instructor availability.
     */
    public function approve(
        Request $request,
        Booking $booking
    ): RedirectResponse {
        $validated = $request->validate([
            'payment_reference' => [
                'required',
                'string',
                'max:100',
            ],
            'payment_confirmed' => [
                'required',
                'accepted',
            ],
        ]);

        $result = DB::transaction(function () use (
            $request,
            $booking,
            $validated
        ) {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->payment_status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'This booking has already received a payment decision.',
                ]);
            }

            $sessions = BookingSession::query()
                ->where('booking_id', $lockedBooking->id)
                ->orderBy('starts_at')
                ->lockForUpdate()
                ->get();

            if ($sessions->isEmpty()) {
                throw ValidationException::withMessages([
                    'payment' => 'This booking has no lesson sessions.',
                ]);
            }

            $lockedBooking->update([
                'payment_status' => 'paid',
                'payment_method' => 'manual_bank_transfer',
                'payment_provider' => 'manual',
                'payment_reference' => $validated['payment_reference'],
                'paid_at' => now(),
                'payment_verified_by' => $request->user()->id,
                'payment_verified_at' => now(),
                'payment_rejection_reason' => null,
                'status' => 'awaiting_instructor',
            ]);

            foreach ($sessions as $session) {
                if (! $session->instructor_id) {
                    $session->update([
                        'status' => 'awaiting_assignment',
                        'instructor_decision' => 'pending',
                        'instructor_responded_at' => null,
                        'instructor_rejection_reason' => null,
                    ]);
                }
            }

            return [
                'student' => $lockedBooking->student,
                'booking_id' => $lockedBooking->id,
            ];
        }, 3);

        $result['student']?->notify(
            new BookingUpdateNotification(
                'Payment Verified',
                'Your payment for BOOKING-' . $result['booking_id'] .
                ' has been verified. Your booking is paid and is awaiting instructor assignment.',
                'payment',
                $result['booking_id']
            )
        );

        return redirect()
            ->route('admin.payments.show', $booking)
            ->with(
                'success',
                'Payment verified. The booking is paid and awaiting instructor assignment.'
            );
    }

    /**
     * Assign or reassign an instructor to one paid lesson session.
     */
    public function assignInstructor(
        Request $request,
        Booking $booking,
        BookingSession $session,
        InstructorAvailabilityService $availability
    ): RedirectResponse {
        $validated = $request->validate([
            'instructor_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],
        ]);

        $result = DB::transaction(function () use (
            $request,
            $booking,
            $session,
            $validated,
            $availability
        ) {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->payment_status !== 'paid') {
                throw ValidationException::withMessages([
                    'instructor_id' => 'Only paid bookings can be assigned to instructors.',
                ]);
            }

            $lockedSession = BookingSession::query()
                ->whereKey($session->id)
                ->where('booking_id', $lockedBooking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (Carbon::parse($lockedSession->starts_at)->isPast()) {
                throw ValidationException::withMessages([
                    'instructor_id' => 'This lesson date has already passed and cannot be assigned.',
                ]);
            }

            if ($lockedSession->instructor_decision === 'approved') {
                throw ValidationException::withMessages([
                    'instructor_id' => 'This instructor has already accepted the lesson. Use the rescheduling process to change an accepted lesson.',
                ]);
            }

            $instructor = User::query()
                ->whereKey($validated['instructor_id'])
                ->lockForUpdate()
                ->first();

            if (
                ! $instructor ||
                $instructor->role !== 'instructor' ||
                ! $instructor->is_active
            ) {
                throw ValidationException::withMessages([
                    'instructor_id' => 'Select an active instructor.',
                ]);
            }

            $startsAt = Carbon::parse($lockedSession->starts_at);
            $endsAt = Carbon::parse($lockedSession->ends_at);

            if (! $availability->isAvailable(
                $instructor,
                $startsAt,
                $endsAt,
                $lockedSession->id
            )) {
                throw ValidationException::withMessages([
                    'instructor_id' => 'This instructor is not available for the selected lesson time. Check their working hours, time off and other bookings.',
                ]);
            }

            $lockedSession->update([
                'instructor_id' => $instructor->id,
                'status' => 'awaiting_instructor_response',
                'instructor_decision' => 'pending',
                'instructor_responded_at' => null,
                'instructor_rejection_reason' => null,
            ]);

            return [
                'instructor' => $instructor,
                'student' => $lockedBooking->student,
                'booking_id' => $lockedBooking->id,
                'session' => $lockedSession->fresh([
                    'lessonType',
                ]),
            ];
        }, 3);

        $sessionDetails = $result['session'];

        $result['instructor']->notify(
            new BookingUpdateNotification(
                'New Paid Lesson Assigned',
                'A paid ' . ($sessionDetails->lessonType?->name ?? 'lesson') .
                ' for BOOKING-' . $result['booking_id'] .
                ' has been assigned to you for ' .
                $sessionDetails->starts_at->format('d M Y, h:i A') .
                '. Please review and respond.',
                'booking',
                $result['booking_id']
            )
        );

        $result['student']?->notify(
            new BookingUpdateNotification(
                'Instructor Assigned',
                'An instructor has been assigned to your ' .
                ($sessionDetails->lessonType?->name ?? 'lesson') .
                ' for BOOKING-' . $result['booking_id'] .
                '. The instructor is yet to respond.',
                'booking',
                $result['booking_id']
            )
        );

        return redirect()
            ->route('admin.payments.show', $booking)
            ->with(
                'success',
                'Instructor assigned successfully. The instructor and student have been notified.'
            );
    }

    public function reject(
        Request $request,
        Booking $booking
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ]);

        $result = DB::transaction(function () use (
            $booking,
            $validated
        ) {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->payment_status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'This booking has already received a payment decision.',
                ]);
            }

            $lockedBooking->update([
                'payment_status' => 'rejected',
                'payment_rejection_reason' => $validated['reason'],
                'status' => 'payment_rejected',
            ]);

            $lockedBooking->sessions()->update([
                'status' => 'payment_rejected',
                'instructor_id' => null,
            ]);

            return [
                'student' => $lockedBooking->student,
                'booking_id' => $lockedBooking->id,
            ];
        }, 3);

        $result['student']?->notify(
            new BookingUpdateNotification(
                'Payment Not Approved',
                'Your payment for BOOKING-' . $result['booking_id'] .
                ' was not approved. Reason: ' . $validated['reason'] .
                ' Please contact the school for assistance.',
                'payment',
                $result['booking_id']
            )
        );

        return redirect()
            ->route('admin.payments.index')
            ->with(
                'success',
                'Payment rejected. The student has been notified.'
            );
    }
}
