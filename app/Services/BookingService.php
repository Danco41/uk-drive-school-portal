<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\LessonType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private InstructorAvailabilityService $availabilityService
    ) {
    }

    /**
     * Create a booking containing one or more lesson sessions.
     *
     * Each session must contain:
     * - lesson_type_id
     * - starts_at
     *
     * The preferred instructor is optional.
     * If null, the system selects an available instructor.
     */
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
            /*
             * Lock active instructor records.
             * Concurrent booking transactions must wait before
             * assigning sessions to these instructors.
             */
            $instructors = User::query()
                ->where('role', 'instructor')
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($preferredInstructorId !== null) {
                $instructors = $instructors
                    ->where('id', $preferredInstructorId)
                    ->values();

                if ($instructors->isEmpty()) {
                    throw ValidationException::withMessages([
                        'instructor' => 'The selected instructor is unavailable or inactive.',
                    ]);
                }
            }

            // Prepare sessions and calculate the total from database prices.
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

            // Create the parent booking with a 15-minute payment hold.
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

            // Assign an available instructor to each session.
            foreach ($preparedSessions as $prepared) {
                $assignedInstructor = null;

                foreach ($instructors as $instructor) {
                    $isAvailable = $this->availabilityService->isAvailable(
                        $instructor,
                        $prepared['starts_at'],
                        $prepared['ends_at']
                    );

                    if ($isAvailable) {
                        $assignedInstructor = $instructor;
                        break;
                    }
                }

                if (! $assignedInstructor) {
                    throw ValidationException::withMessages([
                        'sessions' =>
                            'No available instructor can take one of your selected lesson sessions. Please choose another time.',
                    ]);
                }

                $booking->sessions()->create([
                    'lesson_type_id' => $prepared['lesson']->id,
                    'instructor_id' => $assignedInstructor->id,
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
