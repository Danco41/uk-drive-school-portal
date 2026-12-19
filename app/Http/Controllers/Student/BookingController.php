<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\BookingSession;
use App\Models\Booking;
use App\Models\PaymentSetting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\InstructorAvailabilityService;
use App\Services\LessonPricingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function create(LessonPricingService $pricing)
    {
        $student = auth()->user();

        $instructors = User::query()
            ->where('role', 'instructor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $settings = $pricing->current();

        $excludedStatuses = [
            'cancelled',
            'rejected',
            'payment_rejected',
            'expired',
        ];

        // Count qualifying paid two-hour sessions.
        $paidLessonCount = BookingSession::query()
            ->whereHas('booking', function ($query) use ($student) {
                $query->where('student_id', $student->id)
                    ->where('payment_status', 'paid');
            })
            ->whereNotIn('status', $excludedStatuses)
            ->count();

        // Active unpaid reservations temporarily occupy
        // positions in the student's loyalty sequence.
        $reservedLessonCount = BookingSession::query()
            ->whereHas('booking', function ($query) use ($student) {
                $query->where('student_id', $student->id)
                    ->where('status', 'awaiting_payment')
                    ->where('payment_status', 'pending')
                    ->where('hold_expires_at', '>', now());
            })
            ->whereNotIn('status', $excludedStatuses)
            ->count();

        $pricingSequenceCount =
            $paidLessonCount + $reservedLessonCount;

        return view('student.bookings.create', compact(
            'instructors',
            'settings',
            'paidLessonCount',
            'reservedLessonCount',
            'pricingSequenceCount'
        ));
    }

    /**
     * Return available two-hour lesson slots for a UK calendar date.
     */
    public function availability(
        Request $request,
        InstructorAvailabilityService $availability
    ) {
        $validated = $request->validate([
            'date' => [
                'required',
                'date_format:Y-m-d',
            ],
            'instructor_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
        ]);

        $instructorId = $validated['instructor_id'] ?? null;

        if ($instructorId !== null) {
            $validInstructor = User::query()
                ->whereKey($instructorId)
                ->where('role', 'instructor')
                ->where('is_active', true)
                ->exists();

            if (! $validInstructor) {
                throw ValidationException::withMessages([
                    'instructor_id' =>
                        'The selected instructor is unavailable.',
                ]);
            }
        }

        $slots = $availability->availableSlotsForDate(
            $validated['date'],
            $instructorId
        );

        return response()->json([
            'date' => $validated['date'],
            'timezone' => 'Europe/London',
            'duration_minutes' => 120,
            'slots' => $slots,
        ]);
    }

    public function store(
        Request $request,
        BookingService $bookingService
    ) {
        $validated = $request->validate([
            'preferred_instructor_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'sessions' => [
                'required',
                'array',
                'min:1',
            ],
            'sessions.*.starts_at' => [
                'required',
                'date',
                'after:now',
            ],
            'sessions.*.student_notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $preferredInstructorId =
            $validated['preferred_instructor_id'] ?? null;

        if ($preferredInstructorId !== null) {
            $validInstructor = User::query()
                ->whereKey($preferredInstructorId)
                ->where('role', 'instructor')
                ->where('is_active', true)
                ->exists();

            if (! $validInstructor) {
                throw ValidationException::withMessages([
                    'preferred_instructor_id' =>
                        'Please select an active instructor.',
                ]);
            }
        }

        // Interpret calendar selections in UK local time,
        // then convert them to UTC.
        $sessions = [];

        foreach ($validated['sessions'] as $index => $session) {
            try {
                $localStart = Carbon::parse(
                    $session['starts_at'],
                    'Europe/London'
                );

                $utcStart = $localStart->copy()->setTimezone('UTC');
            } catch (\Throwable $exception) {
                throw ValidationException::withMessages([
                    "sessions.{$index}.starts_at" =>
                        'Please select a valid lesson date and time.',
                ]);
            }

            $sessions[] = [
                'starts_at' => $utcStart->toIso8601String(),
                'student_notes' => $session['student_notes'] ?? null,
            ];
        }

        $booking = $bookingService->createBooking(
            $request->user(),
            $sessions,
            $preferredInstructorId,
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('student.bookings.payment', $booking)
            ->with(
                'success',
                'Your booking has been created. Please complete payment within 12 hours.'
            );
    }

    public function payment(Request $request, Booking $booking)
    {
        abort_unless(
            $booking->student_id === $request->user()->id,
            403
        );

        if ($booking->payment_status === 'paid') {
            return redirect()->route(
                'student.bookings.show',
                $booking
            );
        }

        abort_unless(
            $booking->payment_status === 'pending',
            403,
            'This booking is not awaiting payment.'
        );

        if (
            $booking->status !== 'awaiting_payment' ||
            (
                $booking->hold_expires_at &&
                $booking->hold_expires_at->isPast()
            )
        ) {
            return redirect()
                ->route('student.bookings.show', $booking)
                ->with(
                    'error',
                    'Your payment reservation has expired. Please contact the school for assistance.'
                );
        }

        $settings = PaymentSetting::first();

        abort_unless(
            $settings,
            503,
            'Payment settings are currently unavailable. Please contact the school.'
        );

        abort_if(
            $settings->payment_mode === PaymentSetting::MODE_DISABLED,
            503,
            'Online and manual payments are currently disabled. Please contact the school.'
        );

        $manualPaymentAvailable = $settings->allowsManualPayment();

        // Stripe is not yet configured.
        $onlinePaymentAvailable = false;

        abort_unless(
            $manualPaymentAvailable || $onlinePaymentAvailable,
            503,
            'No payment method is currently available. Please contact the school.'
        );

        if ($manualPaymentAvailable) {
            abort_unless(
                strtoupper($settings->currency) ===
                strtoupper($booking->currency),
                503,
                'The payment currency configuration does not match this booking. Please contact the school.'
            );
        }

        return view('student.bookings.payment', compact(
            'booking',
            'settings',
            'manualPaymentAvailable',
            'onlinePaymentAvailable'
        ));
    }
}
