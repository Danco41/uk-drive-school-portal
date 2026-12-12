<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_sessions', function (Blueprint $table) {
            $table->id();

            // Parent booking
            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->cascadeOnDelete();

            // Lesson type selected by the student
            $table->foreignId('lesson_type_id')
                ->constrained('lesson_types')
                ->restrictOnDelete();

            // Instructor assigned to this particular session
            $table->foreignId('instructor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Scheduled lesson period
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            // Price and duration snapshots at booking time
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('price_gbp', 10, 2);

            // Session workflow
            $table->string('status', 50)
                ->default('awaiting_payment');

            $table->string('instructor_decision', 30)
                ->default('pending');

            $table->timestamp('instructor_responded_at')->nullable();

            $table->text('instructor_rejection_reason')->nullable();

            $table->text('student_notes')->nullable();

            $table->timestamps();

            $table->index(['instructor_id', 'starts_at', 'ends_at']);
            $table->index(['booking_id', 'status']);
            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_sessions');
    }
};
