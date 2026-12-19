<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\LessonPricingSetting;
use App\Models\LessonType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function createBooking(
        User $student,
        array $sessions,
        ?int $preferredInstructorId = null,
        ?string $notes = null
    ): Booking {
        if (! $student->isStudent()) {
            throw ValidationException::withMessages([
                'booking' => 'Only student accounts can create bookings.',
            ]);
        }

        if (! $student->is_active) {
            throw ValidationException::withMessages([
                'booking' => 'Your account is inactive.',
            ]);
        }

        if (empty($sessions)) {
            throw ValidationException::withMessages([
                'sessions' => 'Select at least one lesson session.',
            ]);
        }

        return DB::transaction(function () use (
            $student,
            $sessions,
            $preferredInstructorId,
            $notes
        ) {
            // Serialize this student's booking and loyalty sequence.
            $lockedStudent = User::query()
                ->whereKey($student->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedStudent->isStudent() || ! $lockedStudent->is_active) {
                throw ValidationException::withMessages([
                    'booking' => 'Your student account is unavailable.',
                ]);
            }

            $pricing = app(LessonPricingService::class);
            $settings = LessonPricingSetting::query()
                ->whereKey(1)
                ->lockForUpdate()
                ->first();

            if (! $settings || (float) $settings->two_hour_price_gbp <= 0) {
                throw ValidationException::withMessages([
                    'booking' => 'The two-hour lesson price has not yet been configured. Please contact the school.',
                ]);
            }

            $basePrice = (float) $settings->two_hour_price_gbp;
            $discountPercent = (float) $settings->loyalty_discount_percent;

            if ($preferredInstructorId !== null) {
                $preferredInstructor = User::query()
                    ->whereKey($preferredInstructorId)
                    ->where('role', 'instructor')
                    ->where('is_active', true)
                    ->exists();

                if (! $preferredInstructor) {
                    throw ValidationException::withMessages([
                        'instructor' => 'The selected instructor is unavailable or inactive.',
                    ]);
                }
            }

            // Find or create the one fixed two-hour lesson type.
            $lesson = LessonType::query()->firstOrCreate(
                ['name' => 'Two-Hour Driving Lesson'],
                [
                    'description' => 'One continuous two-hour driving lesson.',
                    'duration_minutes' => 120,
                    'price_gbp' => $basePrice,
                    'is_active' => true,
                ]
            );

            // Keep the canonical lesson type active and its displayed price current.
            $lesson->forceFill([
                'description' => 'One continuous two-hour driving lesson.',
                'duration_minutes' => 120,
                'price_gbp' => $basePrice,
                'is_active' => true,
            ])->save();

            // Count paid sessions and unexpired pending reservations.
            // Each session counts as one lesson in the loyalty sequence.
            $previousSessions = BookingSession::query()
                ->join('bookings', 'bookings.id', '=', 'booking_sessions.booking_id')
                ->where('bookings.student_id', $lockedStudent->id)
                ->where(function ($query) {
                    $query
                        ->where('bookings.payment_status', 'paid')
                        ->orWhere(function ($pending) {
                            $pending
                                ->where('bookings.payment_status', 'pending')
                                ->where('bookings.status', 'awaiting_payment')
                                ->where('bookings.hold_expires_at', '>', now());
                        });
                })
                ->whereNotIn('booking_sessions.status', [
                    'payment_rejected',
                    'cancelled',
                    'rejected',
                ])
                ->count('booking_sessions.id');

            $availability = app(InstructorAvailabilityService::class);

            // Lock active instructor rows to serialize competing reservations.
            $instructors = User::query()
                ->where('role', 'instructor')
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $preparedSessions = [];
            $totalInPence = 0;

            foreach ($sessions as $index => $sessionData) {
                try {
                    $startsAt = Carbon::parse($sessionData['starts_at'] ?? null);
                } catch (\Throwable $exception) {
                    throw ValidationException::withMessages([
                        "sessions.{$index}.starts_at" =>
                            'Please provide a valid lesson date and time.',
                    ]);
                }

                if (! $startsAt->greaterThan(now())) {
                    throw ValidationException::withMessages([
                        "sessions.{$index}.starts_at" =>
                            'Lesson sessions must be scheduled in the future.',
                    ]);
                }

                $endsAt = $startsAt->copy()->addMinutes(120);

                if (! $startsAt->isSameDay($endsAt)) {
                    throw ValidationException::withMessages([
                        "sessions.{$index}.starts_at" =>
                            'A two-hour lesson cannot extend beyond midnight.',
                    ]);
                }

                // Prevent overlapping sessions within this same booking.
                foreach ($preparedSessions as $existing) {
                    if (
                        $startsAt->lt($existing['ends_at']) &&
                        $endsAt->gt($existing['starts_at'])
                    ) {
                        throw ValidationException::withMessages([
                            "sessions.{$index}.starts_at" =>
                                'Sessions in the same booking cannot overlap.',
                        ]);
                    }
                }

                // Select and immediately reserve an instructor.
                $selectedInstructor = null;

                $candidates = $preferredInstructorId !== null
                    ? $instructors->where('id', $preferredInstructorId)
                    : $instructors;

                foreach ($candidates as $candidate) {
                    // Check for overlaps with earlier sessions in this request.
                    $conflictsWithThisBooking = false;

                    foreach ($preparedSessions as $existing) {
                        if (
                            $existing['instructor']->id === $candidate->id &&
                            $startsAt->lt($existing['ends_at']) &&
                            $endsAt->gt($existing['starts_at'])
                        ) {
                            $conflictsWithThisBooking = true;
                            break;
                        }
                    }

                    if ($conflictsWithThisBooking) {
                        continue;
                    }

                    if ($availability->isAvailable(
                        $candidate,
                        $startsAt,
                        $endsAt
                    )) {
                        $selectedInstructor = $candidate;
                        break;
                    }
                }

                if (! $selectedInstructor) {
                    throw ValidationException::withMessages([
                        "sessions.{$index}.starts_at" =>
                            $preferredInstructorId !== null
                                ? 'The selected instructor is not available for this two-hour slot.'
                                : 'No instructor is available for this two-hour slot. Please choose another time.',
                    ]);
                }

                $priceBreakdown = $pricing->calculateSessionPrice(
                    $basePrice,
                    $discountPercent,
                    $previousSessions + count($preparedSessions)
                );

                $priceInPence = (int) round(
                    (float) $priceBreakdown['price_gbp'] * 100
                );

                $totalInPence += $priceInPence;

                $preparedSessions[] = [
                    'lesson' => $lesson,
                    'instructor' => $selectedInstructor,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'student_notes' => $sessionData['student_notes'] ?? null,
                    'price' => $priceBreakdown,
                ];
            }

            if ($totalInPence <= 0) {
                throw ValidationException::withMessages([
                    'booking' => 'The booking total is invalid.',
                ]);
            }

            $booking = Booking::create([
                'student_id' => $lockedStudent->id,
                'preferred_instructor_id' => $preferredInstructorId,
                'status' => 'awaiting_payment',
                'payment_status' => 'pending',
                'total_amount' => number_format(
                    $totalInPence / 100,
                    2,
                    '.',
                    ''
                ),
                'currency' => 'GBP',
                'hold_expires_at' => now()->addHours(12),
                'notes' => $notes,
            ]);

            foreach ($preparedSessions as $prepared) {
                $booking->sessions()->create([
                    'lesson_type_id' => $prepared['lesson']->id,
                    'instructor_id' => $prepared['instructor']->id,
                    'starts_at' => $prepared['starts_at'],
                    'ends_at' => $prepared['ends_at'],
                    'duration_minutes' => 120,
                    'base_price_gbp' => $prepared['price']['base_price_gbp'],
                    'discount_percent' => $prepared['price']['discount_percent'],
                    'discount_amount_gbp' => $prepared['price']['discount_amount_gbp'],
                    'price_gbp' => $prepared['price']['price_gbp'],
                    'status' => 'awaiting_payment',
                    'instructor_decision' => 'pending',
                    'student_notes' => $prepared['student_notes'],
                ]);
            }

            return $booking->load([
                'student',
                'preferredInstructor',
                'sessions.lessonType',
                'sessions.instructor',
            ]);
        }, 3);
    }
}
