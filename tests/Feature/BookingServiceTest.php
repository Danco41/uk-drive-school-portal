<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\LessonType;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected BookingService $bookingService;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(
            Carbon::parse('2026-12-01 09:00:00')
        );

        $this->bookingService = app(BookingService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createUser(string $role = 'student'): User
    {
        $user = User::factory()->create();

        $user->forceFill([
            'role' => $role,
            'is_active' => true,
        ])->save();

        return $user;
    }

    private function createInstructorWithAvailability(): User
    {
        $instructor = $this->createUser('instructor');

        $instructor->availabilities()->create([
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'is_active' => true,
        ]);

        return $instructor;
    }

    private function createLesson(): LessonType
    {
        return LessonType::create([
            'name' => 'Standard Driving Lesson',
            'description' => 'Test lesson',
            'duration_minutes' => 60,
            'price_gbp' => 45.00,
            'is_active' => true,
        ]);
    }

    private function sessionData(LessonType $lesson): array
    {
        return [
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 10:00:00',
                'student_notes' => 'Please call before arrival.',
            ],
        ];
    }

    public function test_student_can_create_booking_without_instructor_assignment(): void
    {
        $student = $this->createUser('student');
        $this->createInstructorWithAvailability();
        $lesson = $this->createLesson();

        $booking = $this->bookingService->createBooking(
            $student,
            $this->sessionData($lesson)
        );

        $this->assertInstanceOf(Booking::class, $booking);
        $this->assertEquals('awaiting_payment', $booking->status);
        $this->assertEquals('pending', $booking->payment_status);
        $this->assertEquals('45.00', $booking->total_amount);
        $this->assertEquals('GBP', $booking->currency);

        $this->assertNull(
            $booking->sessions->first()->instructor_id
        );

        $this->assertEquals(
            'awaiting_payment',
            $booking->sessions->first()->status
        );

        $this->assertNotNull($booking->hold_expires_at);

        $this->assertEquals(
            '2026-12-14 11:00:00',
            $booking->sessions->first()->ends_at->format('Y-m-d H:i:s')
        );
    }

    public function test_booking_can_be_created_when_no_instructor_is_available(): void
    {
        $student = $this->createUser('student');
        $lesson = $this->createLesson();

        $booking = $this->bookingService->createBooking(
            $student,
            $this->sessionData($lesson)
        );

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'student_id' => $student->id,
            'payment_status' => 'pending',
        ]);

        $this->assertNull(
            $booking->sessions->first()->instructor_id
        );
    }

    public function test_preferred_instructor_is_saved_without_immediate_assignment(): void
    {
        $student = $this->createUser('student');
        $instructor = $this->createInstructorWithAvailability();
        $this->createInstructorWithAvailability();

        $lesson = $this->createLesson();

        $booking = $this->bookingService->createBooking(
            $student,
            $this->sessionData($lesson),
            $instructor->id
        );

        $this->assertEquals(
            $instructor->id,
            $booking->preferred_instructor_id
        );

        $this->assertNull(
            $booking->sessions->first()->instructor_id
        );
    }

    public function test_inactive_student_cannot_create_booking(): void
    {
        $student = $this->createUser('student');

        $student->forceFill([
            'is_active' => false,
        ])->save();

        $lesson = $this->createLesson();

        $this->expectException(ValidationException::class);

        $this->bookingService->createBooking(
            $student,
            $this->sessionData($lesson)
        );
    }

    public function test_non_student_cannot_create_booking(): void
    {
        $instructor = $this->createUser('instructor');
        $lesson = $this->createLesson();

        $this->expectException(ValidationException::class);

        $this->bookingService->createBooking(
            $instructor,
            $this->sessionData($lesson)
        );
    }

    public function test_booking_fails_when_lesson_type_is_inactive(): void
    {
        $student = $this->createUser('student');
        $lesson = $this->createLesson();

        $lesson->update([
            'is_active' => false,
        ]);

        $this->expectException(ValidationException::class);

        $this->bookingService->createBooking(
            $student,
            $this->sessionData($lesson)
        );
    }

    public function test_booking_fails_when_lesson_date_is_in_the_past(): void
    {
        $student = $this->createUser('student');
        $lesson = $this->createLesson();

        $sessions = $this->sessionData($lesson);
        $sessions[0]['starts_at'] = '2026-11-30 10:00:00';

        $this->expectException(ValidationException::class);

        $this->bookingService->createBooking(
            $student,
            $sessions
        );
    }

    public function test_booking_fails_when_lesson_crosses_midnight(): void
    {
        $student = $this->createUser('student');
        $lesson = $this->createLesson();

        $sessions = $this->sessionData($lesson);
        $sessions[0]['starts_at'] = '2026-12-14 23:30:00';

        $this->expectException(ValidationException::class);

        $this->bookingService->createBooking(
            $student,
            $sessions
        );
    }

    public function test_inactive_preferred_instructor_is_rejected(): void
    {
        $student = $this->createUser('student');
        $instructor = $this->createUser('instructor');

        $instructor->forceFill([
            'is_active' => false,
        ])->save();

        $lesson = $this->createLesson();

        $this->expectException(ValidationException::class);

        $this->bookingService->createBooking(
            $student,
            $this->sessionData($lesson),
            $instructor->id
        );
    }

    public function test_non_instructor_cannot_be_selected_as_preferred_instructor(): void
    {
        $student = $this->createUser('student');
        $anotherStudent = $this->createUser('student');
        $lesson = $this->createLesson();

        $this->expectException(ValidationException::class);

        $this->bookingService->createBooking(
            $student,
            $this->sessionData($lesson),
            $anotherStudent->id
        );
    }

    public function test_overlapping_sessions_in_same_booking_are_rejected(): void
    {
        $student = $this->createUser('student');
        $lesson = $this->createLesson();

        $sessions = [
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 10:00:00',
            ],
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 10:30:00',
            ],
        ];

        try {
            $this->bookingService->createBooking(
                $student,
                $sessions
            );

            $this->fail('Expected overlapping sessions to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'sessions.1.starts_at',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('booking_sessions', 0);
    }

    public function test_failed_multi_session_booking_leaves_no_partial_records(): void
    {
        $student = $this->createUser('student');
        $lesson = $this->createLesson();

        $sessions = [
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 10:00:00',
            ],
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 10:30:00',
            ],
        ];

        try {
            $this->bookingService->createBooking(
                $student,
                $sessions
            );

            $this->fail('Expected multi-session booking to fail.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('booking_sessions', 0);
    }

    public function test_multiple_non_overlapping_sessions_can_be_created_without_assignments(): void
    {
        $student = $this->createUser('student');
        $lesson = $this->createLesson();

        $sessions = [
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 10:00:00',
            ],
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 12:00:00',
            ],
        ];

        $booking = $this->bookingService->createBooking(
            $student,
            $sessions
        );

        $this->assertCount(2, $booking->sessions);

        foreach ($booking->sessions as $session) {
            $this->assertNull($session->instructor_id);
        }
    }
}
