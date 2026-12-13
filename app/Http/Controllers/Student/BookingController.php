<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\LessonType;
use App\Models\PaymentSetting;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function create()
    {
        $lessons = LessonType::where('is_active', true)
            ->orderBy('name')
            ->get();

        $instructors = User::where('role', 'instructor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('student.bookings.create', compact(
            'lessons',
            'instructors'
        ));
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
            'notes' => ['nullable', 'string', 'max:2000'],
            'sessions' => ['required', 'array', 'min:1', 'max:10'],
            'sessions.*.lesson_type_id' => [
                'required',
                'integer',
                'exists:lesson_types,id',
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
            $validInstructor = User::whereKey($preferredInstructorId)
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

        $booking = $bookingService->createBooking(
            $request->user(),
            $validated['sessions'],
            $preferredInstructorId,
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('student.bookings.payment', $booking)
            ->with(
                'success',
                'Your booking has been created. Please complete payment within 15 minutes.'
            );
    }

    public function payment(Request $request, Booking $booking)
    {
        abort_unless(
            $booking->student_id === $request->user()->id,
            403
        );

        if ($booking->payment_status === 'paid') {
            return redirect()->route('student.bookings.show', $booking);
        }

        abort_unless(
            $booking->payment_status === 'pending',
            403,
            'This booking is not awaiting payment.'
        );

        if (
            $booking->hold_expires_at &&
            $booking->hold_expires_at->isPast()
        ) {
            return redirect()
                ->route('student.bookings.show', $booking)
                ->with(
                    'error',
                    'Your payment period has expired. Please contact the school for assistance.'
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

        // Stripe is not yet configured. Do not offer online checkout.
        $onlinePaymentAvailable = false;

        abort_unless(
            $manualPaymentAvailable || $onlinePaymentAvailable,
            503,
            'No payment method is currently available. Please contact the school.'
        );

        if ($manualPaymentAvailable) {
            abort_unless(
                strtoupper($settings->currency) === strtoupper($booking->currency),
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
