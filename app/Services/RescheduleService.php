<?php

namespace App\Services;

use App\Models\BookingSession;
use App\Models\RescheduleFeeBand;
use App\Models\RescheduleRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RescheduleService
{
    /**
     * Calculate the applicable rescheduling fee.
     */
    public function calculateFee(
        BookingSession $session,
        Carbon $requestedAt
    ): array {
        $originalStart = $session->starts_at->copy();

        if ($originalStart->lessThanOrEqualTo($requestedAt)) {
            throw ValidationException::withMessages([
                'session' => 'This lesson has already started or passed.',
            ]);
        }

        $minutesRemaining = $requestedAt->diffInMinutes(
            $originalStart
        );

        $hoursRemaining = (int) floor($minutesRemaining / 60);

        $bands = RescheduleFeeBand::query()
            ->where('is_active', true)
            ->orderBy('min_hours_before')
            ->get();

        $matchingBands = $bands->filter(function ($band) use (
            $minutesRemaining
        ) {
            $minimum = $band->min_hours_before * 60;

            $maximum = $band->max_hours_before === null
                ? null
                : $band->max_hours_before * 60;

            return $minutesRemaining >= $minimum
                && (
                    $maximum === null
                    || $minutesRemaining < $maximum
                );
        });

        if ($matchingBands->count() === 0) {
            throw ValidationException::withMessages([
                'fee' => 'No active rescheduling fee policy covers the notice period for this lesson. Please contact the school.',
            ]);
        }

        if ($matchingBands->count() > 1) {
            throw ValidationException::withMessages([
                'fee' => 'The rescheduling fee policy contains overlapping bands. Please contact the administrator.',
            ]);
        }

        $band = $matchingBands->first();

        $lessonPrice = (float) $session->price_gbp;

        $feeAmount = round(
            $lessonPrice * ((float) $band->percentage / 100),
            2
        );

        return [
            'band' => $band,
            'notice_hours_before' => $hoursRemaining,
            'fee_band_min_hours' => $band->min_hours_before,
            'fee_band_max_hours' => $band->max_hours_before,
            'fee_percentage' => (float) $band->percentage,
            'lesson_price' => number_format($lessonPrice, 2, '.', ''),
            'fee_amount' => number_format($feeAmount, 2, '.', ''),
        ];
    }

    /**
     * Validate whether a lesson can be rescheduled.
     */
    public function validateEligibleSession(
        BookingSession $session,
        User $student
    ): void {
        if (! $student->isStudent() || ! $student->is_active) {
            throw ValidationException::withMessages([
                'session' => 'Your student account is inactive or not authorised.',
            ]);
        }

        $session->loadMissing('booking');

        if (
            ! $session->booking
            || $session->booking->student_id !== $student->id
        ) {
            throw ValidationException::withMessages([
                'session' => 'You are not authorised to reschedule this lesson.',
            ]);
        }

        if ($session->booking->payment_status !== 'paid') {
            throw ValidationException::withMessages([
                'session' => 'Only fully paid lessons can be rescheduled.',
            ]);
        }

        if ($session->starts_at->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages([
                'session' => 'Past or already-started lessons cannot be rescheduled.',
            ]);
        }

        if (in_array($session->status, [
            'completed',
            'cancelled',
            'payment_rejected',
            'rejected',
        ], true)) {
            throw ValidationException::withMessages([
                'session' => 'This lesson is not eligible for rescheduling.',
            ]);
        }

        $pendingExists = RescheduleRequest::query()
            ->where('booking_session_id', $session->id)
            ->whereIn('status', [
                'awaiting_payment',
                'payment_pending',
                'paid_pending_approval',
            ])
            ->exists();

        if ($pendingExists) {
            throw ValidationException::withMessages([
                'session' => 'This lesson already has a rescheduling request awaiting a decision.',
            ]);
        }
    }

    /**
     * Check the proposed lesson schedule and instructor availability.
     */
    public function validateNewSchedule(
        BookingSession $session,
        Carbon $newStartsAt,
        InstructorAvailabilityService $availability
    ): Carbon {
        if (! $newStartsAt->greaterThan(now())) {
            throw ValidationException::withMessages([
                'new_starts_at' => 'The proposed lesson date and time must be in the future.',
            ]);
        }

        if ($newStartsAt->equalTo($session->starts_at)) {
            throw ValidationException::withMessages([
                'new_starts_at' => 'Choose a different lesson date or time.',
            ]);
        }

        $newEndsAt = $newStartsAt->copy()->addMinutes(
            $session->duration_minutes
        );

        if (! $newStartsAt->isSameDay($newEndsAt)) {
            throw ValidationException::withMessages([
                'new_starts_at' => 'A lesson cannot extend beyond midnight.',
            ]);
        }

        if ($session->instructor_id) {
            $instructor = User::query()
                ->whereKey($session->instructor_id)
                ->where('role', 'instructor')
                ->where('is_active', true)
                ->first();

            if (! $instructor) {
                throw ValidationException::withMessages([
                    'new_starts_at' => 'The assigned instructor is no longer active. Please contact the school.',
                ]);
            }

            if (! $availability->isAvailable(
                $instructor,
                $newStartsAt,
                $newEndsAt,
                $session->id
            )) {
                throw ValidationException::withMessages([
                    'new_starts_at' => 'Your assigned instructor is not available at the proposed time. Please choose another time or contact the school.',
                ]);
            }
        }

        return $newEndsAt;
    }

    /**
     * Create a rescheduling request without changing the original lesson.
     */
    public function createRequest(
        User $student,
        BookingSession $session,
        Carbon $newStartsAt,
        InstructorAvailabilityService $availability
    ): RescheduleRequest {
        return DB::transaction(function () use (
            $student,
            $session,
            $newStartsAt,
            $availability
        ) {
            $lockedSession = BookingSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->validateEligibleSession(
                $lockedSession,
                $student
            );

            $newEndsAt = $this->validateNewSchedule(
                $lockedSession,
                $newStartsAt,
                $availability
            );

            $fee = $this->calculateFee(
                $lockedSession,
                now()
            );

            $reference = 'RESCHEDULE-' .
                $lockedSession->id . '-' .
                strtoupper(Str::random(8));

            return RescheduleRequest::create([
                'booking_session_id' => $lockedSession->id,
                'student_id' => $student->id,

                'old_starts_at' => $lockedSession->starts_at,
                'old_ends_at' => $lockedSession->ends_at,

                'new_starts_at' => $newStartsAt,
                'new_ends_at' => $newEndsAt,

                'original_instructor_id' =>
                    $lockedSession->instructor_id,

                'reschedule_fee_band_id' =>
                    $fee['band']->id,

                'notice_hours_before' =>
                    $fee['notice_hours_before'],

                'fee_band_min_hours' =>
                    $fee['fee_band_min_hours'],

                'fee_band_max_hours' =>
                    $fee['fee_band_max_hours'],

                'fee_percentage' =>
                    $fee['fee_percentage'],

                'lesson_price' =>
                    $fee['lesson_price'],

                'fee_amount' =>
                    $fee['fee_amount'],

                'currency' => $lockedSession->booking->currency,

                'status' => 'awaiting_payment',

                'payment_reference' => $reference,

                'submitted_at' => now(),
            ]);
        }, 3);
    }
}
