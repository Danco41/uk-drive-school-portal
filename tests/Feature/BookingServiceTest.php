<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\LessonPricingSetting;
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

        LessonPricingSetting::create([
            'two_hour_price_gbp' => 50.00,
            'loyalty_discount_percent' => 10.00,
        ]);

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
            'name' => 'Two-Hour Driving Lesson',
            'description' => 'Test two-hour lesson',
            'duration_minutes' => 120,
            'price_gbp' => 50.00,
            'is_active' => true,
        ]);
    }

    private function sessionData(LessonType $lesson): array
    {
        return [
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 11:00:00',
                'student_notes' => 'Please call before arrival.',
            ],
        ];
    }

    public function test_student_can_create_booking_with_immediate_instructor_assignment(): void
    {
        $student = $this->createUser('student');
        $instructor = $this->createInstructorWithAvailability();
        $lesson = $this->createLesson();

        $booking = $this->bookingService->createBooking(
            $student,
            $this->sessionData($lesson)
        );

        $this->assertInstanceOf(Booking::class, $booking);
        $this->assertEquals('awaiting_payment', $booking->status);
        $this->assertEquals('pending', $booking->payment_status);
        $this->assertEquals('50.00', $booking->total_amount);
        $this->assertEquals('GBP', $booking->currency);

        $session = $booking->sessions->first();

        $this->assertNotNull($session->instructor_id);
        $this->assertEquals($instructor->id, $session->instructor_id);
        $this->assertEquals('awaiting_payment', $session->status);
        $this->assertNotNull($booking->hold_expires_at);

        $this->assertEquals(
            '2026-12-14 13:00:00',
            $session->ends_at->format('Y-m-d H:i:s')
        );

        $this->assertEquals('50.00', $session->price_gbp);
    }

    public function test_booking_fails_when_no_instructor_is_available(): void
    {
        $student = $this->createUser('student');
        $lesson = $this->createLesson();

        $this->expectException(ValidationException::class);

        try {
            $this->bookingService->createBooking(
                $student,
                $this->sessionData($lesson)
            );
        } finally {
            $this->assertDatabaseCount('bookings', 0);
            $this->assertDatabaseCount('booking_sessions', 0);
        }
    }

    public function test_preferred_instructor_is_assigned_immediately(): void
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

        $this->assertEquals(
            $instructor->id,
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

    public function test_inactive_canonical_lesson_type_is_reactivated_for_booking(): void
    {
        $student = $this->createUser('student');
        $instructor = $this->createInstructorWithAvailability();

        $lesson = $this->createLesson();

        $lesson->update([
            'is_active' => false,
        ]);

        $booking = $this->bookingService->createBooking(
            $student,
            $this->sessionData($lesson)
        );

        $lesson->refresh();

        $this->assertTrue((bool) $lesson->is_active);
        $this->assertEquals(
            $instructor->id,
            $booking->sessions->first()->instructor_id
        );

        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('booking_sessions', 1);
    }

    public function test_booking_fails_when_lesson_date_is_in_the_past(): void
    {
        $student = $this->createUser('student');
        $this->createInstructorWithAvailability();
        $lesson = $this->createLesson();

        $sessions = $this->sessionData($lesson);
        $sessions[0]['starts_at'] = '2026-11-30 11:00:00';

        $this->expectException(ValidationException::class);

        $this->bookingService->createBooking(
            $student,
            $sessions
        );
    }

    public function test_booking_fails_when_lesson_crosses_midnight(): void
    {
        $student = $this->createUser('student');
        $this->createInstructorWithAvailability();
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
        $instructor = $this->createInstructorWithAvailability();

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
        $this->createInstructorWithAvailability();
        $lesson = $this->createLesson();

        $sessions = [
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 09:00:00',
            ],
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 09:30:00',
            ],
        ];

        try {
            $this->bookingService->createBooking(
                $student,
                $sessions
            );

            $this->fail('Expected overlapping sessions to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('booking_sessions', 0);
    }

    public function test_failed_multi_session_booking_leaves_no_partial_records(): void
    {
        $student = $this->createUser('student');
        $this->createInstructorWithAvailability();
        $lesson = $this->createLesson();

        $sessions = [
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 09:00:00',
            ],
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 09:30:00',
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

    public function test_multiple_non_overlapping_sessions_can_be_created_with_assignments(): void
    {
        $student = $this->createUser('student');
        $instructor = $this->createInstructorWithAvailability();
        $lesson = $this->createLesson();

        $sessions = [
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 09:00:00',
            ],
            [
                'lesson_type_id' => $lesson->id,
                'starts_at' => '2026-12-14 11:00:00',
            ],
        ];

        $booking = $this->bookingService->createBooking(
            $student,
            $sessions
        );

        $this->assertCount(2, $booking->sessions);

        foreach ($booking->sessions as $session) {
            $this->assertEquals($instructor->id, $session->instructor_id);
            $this->assertEquals(120, $session->duration_minutes);
            $this->assertEquals('awaiting_payment', $session->status);
        }

        $this->assertEquals('100.00', $booking->total_amount);
    }
}
