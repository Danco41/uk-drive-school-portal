<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\BookingSession;
use App\Models\PaymentSetting;
use App\Models\RescheduleRequest;
use App\Services\InstructorAvailabilityService;
use App\Services\RescheduleService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RescheduleController extends Controller
{
    public function create(
        Request $request,
        BookingSession $session,
        RescheduleService $rescheduleService
    ): View {
        $rescheduleService->validateEligibleSession(
            $session,
            $request->user()
        );

        $session->load([
            'booking',
            'lessonType',
            'instructor',
        ]);

        $fee = $rescheduleService->calculateFee(
            $session,
            now()
        );

        return view('student.reschedules.create', compact(
            'session',
            'fee'
        ));
    }

    public function store(
        Request $request,
        BookingSession $session,
        RescheduleService $rescheduleService,
        InstructorAvailabilityService $availability
    ): RedirectResponse {
        $validated = $request->validate([
            'new_starts_at' => [
                'required',
                'date',
                'after:now',
            ],
        ]);

        try {
            $newStartsAt = Carbon::parse(
                $validated['new_starts_at']
            );

            $reschedule = $rescheduleService->createRequest(
                $request->user(),
                $session,
                $newStartsAt,
                $availability
            );
        } catch (ValidationException $exception) {
            throw $exception;
        }

        return redirect()
            ->route('student.reschedules.payment', $reschedule)
            ->with(
                'success',
                'Your rescheduling request has been submitted. Please pay the rescheduling fee.'
            );
    }

    public function payment(
        Request $request,
        RescheduleRequest $reschedule
    ): View|RedirectResponse {
        abort_unless(
            $reschedule->student_id === $request->user()->id,
            403
        );

        if ($reschedule->status === 'approved') {
            return redirect()
                ->route('student.bookings.show', $reschedule->session->booking_id)
                ->with('success', 'This rescheduling request has already been approved.');
        }

        abort_unless(
            in_array($reschedule->status, [
                'awaiting_payment',
                'payment_pending',
            ], true),
            403,
            'This rescheduling request is no longer awaiting payment.'
        );

        $settings = PaymentSetting::first();

        abort_unless(
            $settings &&
            $settings->manual_bank_transfer_enabled,
            503,
            'Manual bank transfer is currently unavailable. Please contact the school.'
        );

        abort_unless(
            strtoupper($settings->currency) ===
            strtoupper($reschedule->currency),
            503,
            'The payment currency configuration does not match this rescheduling request. Please contact the school.'
        );

        return view('student.reschedules.payment', compact(
            'reschedule',
            'settings'
        ));
    }
}
