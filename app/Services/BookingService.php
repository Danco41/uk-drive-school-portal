<?php

namespace App\Services;

use App\Models\Booking;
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
            // A preferred instructor is a preference, not an assignment.
            if ($preferredInstructorId !== null) {
                $validInstructor = User::query()
                    ->whereKey($preferredInstructorId)
                    ->where('role', 'instructor')
                    ->where('is_active', true)
                    ->exists();

                if (! $validInstructor) {
                    throw ValidationException::withMessages([
                        'instructor' =>
                            'The selected instructor is unavailable or inactive.',
                    ]);
                }
            }

            $preparedSessions = [];
            $totalInKobo = 0;

            foreach ($sessions as $index => $sessionData) {
                $lesson = LessonType::query()
                    ->where('is_active', true)
                    ->find($sessionData['lesson_type_id'] ?? null);

                if (! $lesson) {
                    throw ValidationException::withMessages([
                        "sessions.{$index}.lesson_type_id" =>
                            'The selected lesson type is unavailable.',
                    ]);
                }

                try {
                    $startsAt = Carbon::parse(
                        $sessionData['starts_at'] ?? null
                    );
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

                $endsAt = $startsAt->copy()->addMinutes(
                    $lesson->duration_minutes
                );

                if (! $startsAt->isSameDay($endsAt)) {
                    throw ValidationException::withMessages([
                        "sessions.{$index}.starts_at" =>
                            'A lesson cannot extend beyond midnight.',
                    ]);
                }

                // Prevent overlapping sessions in this same booking.
                foreach ($preparedSessions as $existing) {
                    $overlaps =
                        $startsAt->lt($existing['ends_at']) &&
                        $endsAt->gt($existing['starts_at']);

                    if ($overlaps) {
                        throw ValidationException::withMessages([
                            "sessions.{$index}.starts_at" =>
                                'Sessions in the same booking cannot overlap.',
                        ]);
                    }
                }

                $priceInKobo = (int) round(
                    (float) $lesson->price_gbp * 100
                );

                $totalInKobo += $priceInKobo;

                $preparedSessions[] = [
                    'lesson' => $lesson,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'student_notes' => $sessionData['student_notes'] ?? null,
                    'price_in_kobo' => $priceInKobo,
                ];
            }

            if ($totalInKobo <= 0) {
                throw ValidationException::withMessages([
                    'booking' => 'The booking total is invalid.',
                ]);
            }

            $booking = Booking::create([
                'student_id' => $student->id,
                'preferred_instructor_id' => $preferredInstructorId,
                'status' => 'awaiting_payment',
                'payment_status' => 'pending',
                'total_amount' => number_format(
                    $totalInKobo / 100,
                    2,
                    '.',
                    ''
                ),
                'currency' => 'GBP',
                'hold_expires_at' => now()->addMinutes(15),
                'notes' => $notes,
            ]);

            // Instructor allocation happens only after admin payment approval.
            foreach ($preparedSessions as $prepared) {
                $booking->sessions()->create([
                    'lesson_type_id' => $prepared['lesson']->id,
                    'instructor_id' => null,
                    'starts_at' => $prepared['starts_at'],
                    'ends_at' => $prepared['ends_at'],
                    'duration_minutes' =>
                        $prepared['lesson']->duration_minutes,
                    'price_gbp' => number_format(
                        $prepared['price_in_kobo'] / 100,
                        2,
                        '.',
                        ''
                    ),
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
