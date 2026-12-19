<?php

namespace App\Services;

use App\Models\BookingSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class InstructorAvailabilityService
{
    private const TIMEZONE = 'Europe/London';
    private const LESSON_MINUTES = 120;

    /**
     * Determine whether an instructor can accept an exact
     * two-hour section generated from their working-hour start.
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
            abs($endsAt->getTimestamp() - $startsAt->getTimestamp())
                !== self::LESSON_MINUTES * 60
        ) {
            return false;
        }

        $localStart = $startsAt->copy()->setTimezone(self::TIMEZONE);
        $localEnd = $endsAt->copy()->setTimezone(self::TIMEZONE);

        if (! $localStart->isSameDay($localEnd)) {
            return false;
        }

        $workingPeriods = $instructor->availabilities()
            ->where('day_of_week', $localStart->dayOfWeekIso)
            ->where('is_active', true)
            ->get();

        $validWorkingPeriod = false;

        foreach ($workingPeriods as $period) {
            $periodStart = Carbon::parse(
                $localStart->toDateString() . ' ' . $period->start_time,
                self::TIMEZONE
            );

            $periodEnd = Carbon::parse(
                $localStart->toDateString() . ' ' . $period->end_time,
                self::TIMEZONE
            );

            if (
                $localStart->lessThan($periodStart) ||
                $localEnd->greaterThan($periodEnd)
            ) {
                continue;
            }

            // Every section must begin at the working-period start
            // or at a consecutive 120-minute boundary thereafter.
            $elapsedMinutes = (
                $localStart->getTimestamp() -
                $periodStart->getTimestamp()
            ) / 60;

            if (
                $elapsedMinutes < 0 ||
                $elapsedMinutes % self::LESSON_MINUTES !== 0
            ) {
                continue;
            }

            $validWorkingPeriod = true;
            break;
        }

        if (! $validWorkingPeriod) {
            return false;
        }

        if ($this->hasTimeOff($instructor, $startsAt, $endsAt)) {
            return false;
        }

        $utcStart = $startsAt->copy()->setTimezone('UTC');
        $utcEnd = $endsAt->copy()->setTimezone('UTC');

        if ($this->hasBookingConflict(
            $instructor,
            $utcStart,
            $utcEnd,
            $ignoreSessionId
        )) {
            return false;
        }

        // Check each matching working period for newly created
        // free intervals shorter than two hours.
        foreach ($workingPeriods as $period) {
            $periodStart = Carbon::parse(
                $localStart->toDateString() . ' ' . $period->start_time,
                self::TIMEZONE
            );

            $periodEnd = Carbon::parse(
                $localStart->toDateString() . ' ' . $period->end_time,
                self::TIMEZONE
            );

            if (
                $localStart->greaterThanOrEqualTo($periodStart) &&
                $localEnd->lessThanOrEqualTo($periodEnd) &&
                $this->isAlignedToPeriod(
                    $periodStart,
                    $localStart
                ) &&
                ! $this->createsShortGap(
                    $instructor,
                    $periodStart,
                    $periodEnd,
                    $localStart,
                    $localEnd,
                    $ignoreSessionId
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a start time is aligned to a working period.
     */
    private function isAlignedToPeriod(
        Carbon $periodStart,
        Carbon $candidateStart
    ): bool {
        $elapsedSeconds =
            $candidateStart->getTimestamp() -
            $periodStart->getTimestamp();

        return $elapsedSeconds >= 0 &&
            $elapsedSeconds % (self::LESSON_MINUTES * 60) === 0;
    }

    /**
     * Check whether the proposed lesson creates a new free interval
     * shorter than two hours immediately before or after it.
     */
    private function createsShortGap(
        User $instructor,
        Carbon $periodStart,
        Carbon $periodEnd,
        Carbon $candidateStart,
        Carbon $candidateEnd,
        ?int $ignoreSessionId = null
    ): bool {
        $periodStartUtc = $periodStart->copy()->setTimezone('UTC');
        $periodEndUtc = $periodEnd->copy()->setTimezone('UTC');

        $candidateStartUtc = $candidateStart->copy()->setTimezone('UTC');
        $candidateEndUtc = $candidateEnd->copy()->setTimezone('UTC');

        $previousBusyEnd = $periodStartUtc->copy();
        $nextBusyStart = $periodEndUtc->copy();

        $busyIntervals = [];

        $sessions = BookingSession::query()
            ->where('instructor_id', $instructor->id)
            ->where('starts_at', '<', $periodEndUtc)
            ->where('ends_at', '>', $periodStartUtc)
            ->when(
                $ignoreSessionId,
                fn (Builder $query) =>
                    $query->where('id', '!=', $ignoreSessionId)
            )
            ->where(function (Builder $query) {
                $query->whereNull('instructor_decision')
                    ->orWhere('instructor_decision', '!=', 'rejected');
            })
            ->whereHas('booking', function (Builder $query) {
                $query->where('payment_status', 'paid')
                    ->orWhere(function (Builder $hold) {
                        $hold->where('payment_status', 'pending')
                            ->where('status', 'awaiting_payment')
                            ->where('hold_expires_at', '>', now());
                    });
            })
            ->get();

        foreach ($sessions as $session) {
            $busyIntervals[] = [
                'start' => $session->starts_at->copy()->setTimezone('UTC'),
                'end' => $session->ends_at->copy()->setTimezone('UTC'),
            ];
        }

        $localDate = $periodStart->toDateString();

        $timeOffs = $instructor->timeOffs()
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $localDate)
            ->whereDate('end_date', '>=', $localDate)
            ->get();

        foreach ($timeOffs as $timeOff) {
            if (! $timeOff->start_time || ! $timeOff->end_time) {
                $busyIntervals[] = [
                    'start' => $periodStartUtc->copy(),
                    'end' => $periodEndUtc->copy(),
                ];

                continue;
            }

            $offStart = Carbon::parse(
                $localDate . ' ' . $timeOff->start_time,
                self::TIMEZONE
            )->setTimezone('UTC');

            $offEnd = Carbon::parse(
                $localDate . ' ' . $timeOff->end_time,
                self::TIMEZONE
            )->setTimezone('UTC');

            $busyIntervals[] = [
                'start' => $offStart,
                'end' => $offEnd,
            ];
        }

        foreach ($busyIntervals as $interval) {
            $busyStart = $interval['start']->copy()->max($periodStartUtc);
            $busyEnd = $interval['end']->copy()->min($periodEndUtc);

            if ($busyEnd->lessThanOrEqualTo($busyStart)) {
                continue;
            }

            if (
                $busyEnd->lessThanOrEqualTo($candidateStartUtc) &&
                $busyEnd->greaterThan($previousBusyEnd)
            ) {
                $previousBusyEnd = $busyEnd->copy();
            }

            if (
                $busyStart->greaterThanOrEqualTo($candidateEndUtc) &&
                $busyStart->lessThan($nextBusyStart)
            ) {
                $nextBusyStart = $busyStart->copy();
            }
        }

        $leftGapMinutes = (
            $candidateStartUtc->timestamp -
            $previousBusyEnd->timestamp
        ) / 60;

        $rightGapMinutes = (
            $nextBusyStart->timestamp -
            $candidateEndUtc->timestamp
        ) / 60;

        return (
            ($leftGapMinutes > 0 &&
                $leftGapMinutes < self::LESSON_MINUTES) ||
            ($rightGapMinutes > 0 &&
                $rightGapMinutes < self::LESSON_MINUTES)
        );
    }

    /**
     * Check for overlapping paid bookings or active unpaid reservations.
     */
    private function hasBookingConflict(
        User $instructor,
        Carbon $utcStart,
        Carbon $utcEnd,
        ?int $ignoreSessionId = null
    ): bool {
        return BookingSession::query()
            ->where('instructor_id', $instructor->id)
            ->where('starts_at', '<', $utcEnd)
            ->where('ends_at', '>', $utcStart)
            ->when(
                $ignoreSessionId,
                fn (Builder $query) =>
                    $query->where('id', '!=', $ignoreSessionId)
            )
            ->where(function (Builder $query) {
                $query->whereNull('instructor_decision')
                    ->orWhere('instructor_decision', '!=', 'rejected');
            })
            ->whereHas('booking', function (Builder $query) {
                $query->where('payment_status', 'paid')
                    ->orWhere(function (Builder $hold) {
                        $hold->where('payment_status', 'pending')
                            ->where('status', 'awaiting_payment')
                            ->where('hold_expires_at', '>', now());
                    });
            })
            ->exists();
    }

    /**
     * Return all active instructors available for an interval.
     */
    public function availableInstructors(
        Carbon $startsAt,
        Carbon $endsAt
    ): Collection {
        return User::query()
            ->where('role', 'instructor')
            ->where('is_active', true)
            ->with(['availabilities', 'timeOffs'])
            ->orderBy('name')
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

    /**
     * Determine the occupied status of an instructor's slot.
     *
     * Purple: active unpaid reservation.
     * Blue: paid booking awaiting instructor response.
     * Red: instructor-approved booking.
     */
    private function getOccupiedStatus(
        User $instructor,
        Carbon $startsAt,
        Carbon $endsAt
    ): ?string {
        $sessions = BookingSession::query()
            ->with('booking')
            ->where('instructor_id', $instructor->id)
            ->where('starts_at', '<', $endsAt->copy()->setTimezone('UTC'))
            ->where('ends_at', '>', $startsAt->copy()->setTimezone('UTC'))
            ->where(function (Builder $query) {
                $query->whereNull('instructor_decision')
                    ->orWhere('instructor_decision', '!=', 'rejected');
            })
            ->whereHas('booking', function (Builder $query) {
                $query->where('payment_status', 'paid')
                    ->orWhere(function (Builder $hold) {
                        $hold->where('payment_status', 'pending')
                            ->where('status', 'awaiting_payment')
                            ->where('hold_expires_at', '>', now());
                    });
            })
            ->get();

        $hasPaidAwaitingResponse = false;
        $hasApprovedBooking = false;

        foreach ($sessions as $session) {
            $booking = $session->booking;

            if (! $booking) {
                continue;
            }

            if (
                $booking->payment_status === 'pending' &&
                $booking->status === 'awaiting_payment' &&
                $booking->hold_expires_at?->isFuture()
            ) {
                return 'temporary_hold';
            }

            if ($booking->payment_status === 'paid') {
                if ($session->instructor_decision === 'approved') {
                    $hasApprovedBooking = true;
                } else {
                    $hasPaidAwaitingResponse = true;
                }
            }
        }

        if ($hasPaidAwaitingResponse) {
            return 'awaiting_payment';
        }

        if ($hasApprovedBooking) {
            return 'booked';
        }

        return null;
    }

    /**
     * Check whether an instructor is working during an interval.
     */
    private function isWithinWorkingHours(
        User $instructor,
        Carbon $startsAt,
        Carbon $endsAt
    ): bool {
        $localStart = $startsAt->copy()->setTimezone(self::TIMEZONE);
        $localEnd = $endsAt->copy()->setTimezone(self::TIMEZONE);

        if (! $localStart->isSameDay($localEnd)) {
            return false;
        }

        return $instructor->availabilities()
            ->where('day_of_week', $localStart->dayOfWeekIso)
            ->where('is_active', true)
            ->where('start_time', '<=', $localStart->format('H:i:s'))
            ->where('end_time', '>=', $localEnd->format('H:i:s'))
            ->exists();
    }

    /**
     * Check whether an instructor is on time off.
     */
    private function hasTimeOff(
        User $instructor,
        Carbon $startsAt,
        Carbon $endsAt
    ): bool {
        $localStart = $startsAt->copy()->setTimezone(self::TIMEZONE);
        $localEnd = $endsAt->copy()->setTimezone(self::TIMEZONE);

        if (! $localStart->isSameDay($localEnd)) {
            return true;
        }

        $startTime = $localStart->format('H:i:s');
        $endTime = $localEnd->format('H:i:s');

        return $instructor->timeOffs()
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $localStart->toDateString())
            ->whereDate('end_date', '>=', $localStart->toDateString())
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
    }

    /**
     * Generate fixed two-hour sections for a UK calendar date.
     *
     * Each instructor's sections begin at their own working-period
     * start time. No arbitrary 30-minute starting times are generated.
     */
    public function availableSlotsForDate(
        string $date,
        ?int $preferredInstructorId = null
    ): array {
        try {
            $localDate = Carbon::createFromFormat(
                '!Y-m-d',
                $date,
                self::TIMEZONE
            );
        } catch (\Throwable $exception) {
            throw new \InvalidArgumentException(
                'A valid calendar date is required.'
            );
        }

        if (
            ! $localDate ||
            $localDate->format('Y-m-d') !== $date
        ) {
            throw new \InvalidArgumentException(
                'A valid calendar date is required.'
            );
        }

        if ($localDate->isPast() && ! $localDate->isToday()) {
            return [];
        }

        $instructorsQuery = User::query()
            ->where('role', 'instructor')
            ->where('is_active', true)
            ->with(['availabilities', 'timeOffs'])
            ->orderBy('name');

        if ($preferredInstructorId !== null) {
            $instructorsQuery->whereKey($preferredInstructorId);
        }

        $instructors = $instructorsQuery->get();

        $dayOfWeek = $localDate->dayOfWeekIso;
        $slots = [];

        foreach ($instructors as $instructor) {
            $workingPeriods = $instructor->availabilities()
                ->where('day_of_week', $dayOfWeek)
                ->where('is_active', true)
                ->orderBy('start_time')
                ->get();

            foreach ($workingPeriods as $period) {
                $periodStart = Carbon::parse(
                    $date . ' ' . $period->start_time,
                    self::TIMEZONE
                );

                $periodEnd = Carbon::parse(
                    $date . ' ' . $period->end_time,
                    self::TIMEZONE
                );

                // Start at this instructor's own working-hour boundary.
                for (
                    $slotStart = $periodStart->copy();
                    $slotStart->copy()
                        ->addMinutes(self::LESSON_MINUTES)
                        ->lessThanOrEqualTo($periodEnd);
                    $slotStart->addMinutes(self::LESSON_MINUTES)
                ) {
                    $slotEnd = $slotStart->copy()
                        ->addMinutes(self::LESSON_MINUTES);

                    if (
                        $slotStart->lessThanOrEqualTo(
                            now()->setTimezone(self::TIMEZONE)
                        )
                    ) {
                        continue;
                    }

                    $key = $slotStart->format('H:i');

                    if (! isset($slots[$key])) {
                        $slots[$key] = [
                            'date' => $date,
                            'starts_at' => $slotStart->format('Y-m-d\TH:i:s'),
                            'ends_at' => $slotEnd->format('Y-m-d\TH:i:s'),
                            'start_time' => $slotStart->format('H:i'),
                            'end_time' => $slotEnd->format('H:i'),
                            'duration_minutes' => self::LESSON_MINUTES,
                            'available_instructors' => [],
                            'instructors' => [],
                        ];
                    }

                    $available = $this->isAvailable(
                        $instructor,
                        $slotStart,
                        $slotEnd
                    );

                    if ($available) {
                        $instructorStatus = 'available';

                        $slots[$key]['available_instructors'][] = [
                            'id' => $instructor->id,
                            'name' => $instructor->name,
                        ];
                    } else {
                        $occupiedStatus = $this->getOccupiedStatus(
                            $instructor,
                            $slotStart,
                            $slotEnd
                        );

                        $instructorStatus =
                            $occupiedStatus ?? 'unavailable';
                    }

                    $slots[$key]['instructors'][] = [
                        'id' => $instructor->id,
                        'name' => $instructor->name,
                        'status' => $instructorStatus,
                    ];
                }
            }
        }

        ksort($slots);

        foreach ($slots as &$slot) {
            $slot['available_instructor_count'] = count(
                $slot['available_instructors']
            );

            if ($slot['available_instructor_count'] > 0) {
                $slot['status'] = 'available';
            } else {
                $statuses = array_column(
                    $slot['instructors'],
                    'status'
                );

                if (in_array('temporary_hold', $statuses, true)) {
                    $slot['status'] = 'temporary_hold';
                } elseif (in_array('awaiting_payment', $statuses, true)) {
                    $slot['status'] = 'awaiting_payment';
                } elseif (in_array('booked', $statuses, true)) {
                    $slot['status'] = 'booked';
                } else {
                    $slot['status'] = 'unavailable';
                }
            }
        }

        unset($slot);

        return array_values($slots);
    }
}
