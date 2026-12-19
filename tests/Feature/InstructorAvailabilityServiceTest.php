<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\InstructorTimeOff;
use App\Models\LessonType;
use App\Models\User;
use App\Services\InstructorAvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstructorAvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    protected InstructorAvailabilityService $availabilityService;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(
            Carbon::parse('2026-12-01 09:00:00')
        );

        $this->availabilityService =
            app(InstructorAvailabilityService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createInstructor(): User
    {
        $instructor = User::factory()->create();

        $instructor->forceFill([
            'role' => 'instructor',
            'is_active' => true,
        ])->save();

        return $instructor;
    }

    private function createStudent(): User
    {
        $student = User::factory()->create();

        $student->forceFill([
            'role' => 'student',
            'is_active' => true,
        ])->save();

        return $student;
    }

    private function createLessonType(): LessonType
    {
        return LessonType::create([
            'name' => 'Two-Hour Driving Lesson',
            'description' => 'Test two-hour lesson',
            'duration_minutes' => 120,
            'price_gbp' => 50.00,
            'is_active' => true,
        ]);
    }

    private function addWorkingHours(
        User $instructor,
        string $start = '09:00:00',
        string $end = '17:00:00'
    ): void {
        $instructor->availabilities()->create([
            'day_of_week' => 1,
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => true,
        ]);
    }

    private function createExistingSession(
        User $instructor,
        string $paymentStatus = 'paid',
        string $bookingStatus = 'confirmed',
        string $decision = 'approved',
        ?Carbon $holdExpiresAt = null,
        string $start = '10:00:00',
        string $end = '12:00:00'
    ): BookingSession {
        $booking = Booking::create([
            'student_id' => $this->createStudent()->id,
            'preferred_instructor_id' => $instructor->id,
            'status' => $bookingStatus,
            'payment_status' => $paymentStatus,
            'total_amount' => 50.00,
            'currency' => 'GBP',
            'hold_expires_at' => $holdExpiresAt,
        ]);

        return BookingSession::create([
            'booking_id' => $booking->id,
            'lesson_type_id' => $this->createLessonType()->id,
            'instructor_id' => $instructor->id,
            'starts_at' => '2026-12-14 ' . $start,
            'ends_at' => '2026-12-14 ' . $end,
            'duration_minutes' => 120,
            'price_gbp' => 50.00,
            'status' => 'confirmed',
            'instructor_decision' => $decision,
        ]);
    }

    public function test_instructor_is_unavailable_outside_working_hours(): void
    {
        $instructor = $this->createInstructor();

        $this->addWorkingHours($instructor);

        $available = $this->availabilityService->isAvailable(
            $instructor,
            Carbon::parse('2026-12-14 18:00:00'),
            Carbon::parse('2026-12-14 20:00:00')
        );

        $this->assertFalse($available);
    }

    public function test_instructor_is_unavailable_during_time_off(): void
    {
        $instructor = $this->createInstructor();

        $this->addWorkingHours($instructor);

        InstructorTimeOff::create([
            'instructor_id' => $instructor->id,
            'start_date' => '2026-12-14',
            'end_date' => '2026-12-14',
            'start_time' => null,
            'end_time' => null,
            'reason' => 'Personal leave',
            'is_active' => true,
        ]);

        $available = $this->availabilityService->isAvailable(
            $instructor,
            Carbon::parse('2026-12-14 10:00:00'),
            Carbon::parse('2026-12-14 12:00:00')
        );

        $this->assertFalse($available);
    }

    public function test_overlapping_paid_lesson_blocks_availability(): void
    {
        $instructor = $this->createInstructor();

        $this->addWorkingHours($instructor);

        $this->createExistingSession($instructor);

        $available = $this->availabilityService->isAvailable(
            $instructor,
            Carbon::parse('2026-12-14 11:00:00'),
            Carbon::parse('2026-12-14 13:00:00')
        );

        $this->assertFalse($available);
    }

    public function test_rejected_paid_lesson_does_not_block_availability(): void
    {
        $instructor = $this->createInstructor();

        $this->addWorkingHours($instructor);

        $this->createExistingSession(
            $instructor,
            'paid',
            'confirmed',
            'rejected'
        );

        $available = $this->availabilityService->isAvailable(
            $instructor,
            Carbon::parse('2026-12-14 11:00:00'),
            Carbon::parse('2026-12-14 13:00:00')
        );

        $this->assertTrue($available);
    }

    public function test_expired_payment_hold_does_not_block_availability(): void
    {
        $instructor = $this->createInstructor();

        $this->addWorkingHours($instructor);

        $this->createExistingSession(
            $instructor,
            'pending',
            'awaiting_payment',
            'pending',
            Carbon::parse('2026-12-01 08:00:00')
        );

        $available = $this->availabilityService->isAvailable(
            $instructor,
            Carbon::parse('2026-12-14 11:00:00'),
            Carbon::parse('2026-12-14 13:00:00')
        );

        $this->assertTrue($available);
    }

    public function test_booking_that_strands_two_one_hour_gaps_is_rejected(): void
    {
        $instructor = $this->createInstructor();

        $this->addWorkingHours(
            $instructor,
            '09:00:00',
            '13:00:00'
        );

        $available = $this->availabilityService->isAvailable(
            $instructor,
            Carbon::parse('2026-12-14 10:00:00'),
            Carbon::parse('2026-12-14 12:00:00')
        );

        $this->assertFalse($available);
    }

    public function test_booking_at_start_of_four_hour_working_period_is_allowed(): void
    {
        $instructor = $this->createInstructor();

        $this->addWorkingHours(
            $instructor,
            '09:00:00',
            '13:00:00'
        );

        $available = $this->availabilityService->isAvailable(
            $instructor,
            Carbon::parse('2026-12-14 09:00:00'),
            Carbon::parse('2026-12-14 11:00:00')
        );

        $this->assertTrue($available);
    }

    public function test_booking_at_end_of_four_hour_working_period_is_allowed(): void
    {
        $instructor = $this->createInstructor();

        $this->addWorkingHours(
            $instructor,
            '09:00:00',
            '13:00:00'
        );

        $available = $this->availabilityService->isAvailable(
            $instructor,
            Carbon::parse('2026-12-14 11:00:00'),
            Carbon::parse('2026-12-14 13:00:00')
        );

        $this->assertTrue($available);
    }

    public function test_adjacent_two_hour_bookings_are_allowed(): void
    {
        $instructor = $this->createInstructor();

        $this->addWorkingHours(
            $instructor,
            '09:00:00',
            '13:00:00'
        );

        $this->createExistingSession(
            $instructor,
            'paid',
            'confirmed',
            'approved',
            null,
            '09:00:00',
            '11:00:00'
        );

        $available = $this->availabilityService->isAvailable(
            $instructor,
            Carbon::parse('2026-12-14 11:00:00'),
            Carbon::parse('2026-12-14 13:00:00')
        );

        $this->assertTrue($available);
    }

    public function test_unrelated_existing_short_gap_does_not_block_booking(): void
    {
        $instructor = $this->createInstructor();

        $this->addWorkingHours(
            $instructor,
            '09:00:00',
            '17:00:00'
        );

        InstructorTimeOff::create([
            'instructor_id' => $instructor->id,
            'start_date' => '2026-12-14',
            'end_date' => '2026-12-14',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'reason' => 'Existing short unavailable period',
            'is_active' => true,
        ]);

        $available = $this->availabilityService->isAvailable(
            $instructor,
            Carbon::parse('2026-12-14 13:00:00'),
            Carbon::parse('2026-12-14 15:00:00')
        );

        $this->assertTrue($available);
    }
}
