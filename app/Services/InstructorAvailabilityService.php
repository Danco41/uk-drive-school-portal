<?php

namespace App\Services;

use App\Models\User;
use App\Models\BookingSession;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class InstructorAvailabilityService
{
    /**
     * Determine whether an instructor can take a lesson
     * during the requested period.
     */
    public function isAvailable(
        User $instructor,
        Carbon $startsAt,
        Carbon $endsAt,
        ?int $ignoreSessionId = null
    ): bool {
        if (
            $instructor->role !== 'instructor' ||
            ! $instructor->is_active ||
            ! $endsAt->greaterThan($startsAt)
        ) {
            return false;
        }

        // Lessons must take place within one calendar day.
        if (! $startsAt->isSameDay($endsAt)) {
            return false;
        }

        $dayOfWeek = $startsAt->dayOfWeekIso;

        $startTime = $startsAt->format('H:i:s');
        $endTime = $endsAt->format('H:i:s');

        // 1. Check weekly working hours.
        $withinWorkingHours = $instructor->availabilities()
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->where('start_time', '<=', $startTime)
            ->where('end_time', '>=', $endTime)
            ->exists();

        if (! $withinWorkingHours) {
            return false;
        }

        // 2. Check full-day and partial-day time off.
        $hasTimeOff = $instructor->timeOffs()
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $startsAt->toDateString())
            ->whereDate('end_date', '>=', $startsAt->toDateString())
            ->where(function ($query) use ($startTime, $endTime) {
                $query->whereNull('start_time')
                    ->orWhere(function ($partialDay) use (
                        $startTime,
                        $endTime
                    ) {
                        $partialDay
                            ->whereNotNull('end_time')
                            ->where('start_time', '<', $endTime)
                            ->where('end_time', '>', $startTime);
                    });
            })
            ->exists();

        if ($hasTimeOff) {
            return false;
        }

        // 3. Check existing bookings and active payment holds.
        $hasConflict = BookingSession::query()
            ->where('instructor_id', $instructor->id)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->when(
                $ignoreSessionId,
                function (Builder $query) use ($ignoreSessionId) {
                    $query->where('id', '!=', $ignoreSessionId);
                }
            )
            // Rejected sessions must not block the instructor.
            ->where(function (Builder $query) {
                $query->whereNull('instructor_decision')
                    ->orWhere('instructor_decision', '!=', 'rejected');
            })
            ->whereHas('booking', function (Builder $query) {
                $query->where(function (Builder $booking) {
                    $booking
                        ->where('payment_status', 'paid')
                        ->orWhere(function (Builder $hold) {
                            $hold
                                ->where('status', 'awaiting_payment')
                                ->where('hold_expires_at', '>', now());
                        });
                });
            })
            ->exists();

        return ! $hasConflict;
    }

    /**
     * Find all active instructors available for a lesson.
     */
    public function availableInstructors(
        Carbon $startsAt,
        Carbon $endsAt
    ) {
        return User::query()
            ->where('role', 'instructor')
            ->where('is_active', true)
            ->with(['availabilities', 'timeOffs'])
            ->get()
            ->filter(function (User $instructor) use (
                $startsAt,
                $endsAt
            ) {
                return $this->isAvailable(
                    $instructor,
                    $startsAt,
                    $endsAt
                );
            })
            ->values();
    }
}
