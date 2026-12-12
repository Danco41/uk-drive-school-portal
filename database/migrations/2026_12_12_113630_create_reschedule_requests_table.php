<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reschedule_requests', function (Blueprint $table) {
            $table->id();

            // Original lesson and student.
            $table->foreignId('booking_session_id')
                ->constrained('booking_sessions')
                ->cascadeOnDelete();

            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Original schedule snapshot.
            $table->dateTime('old_starts_at');
            $table->dateTime('old_ends_at');

            // Proposed schedule.
            $table->dateTime('new_starts_at');
            $table->dateTime('new_ends_at');

            // Instructor assignment snapshot.
            $table->foreignId('original_instructor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Fee policy snapshot.
            $table->foreignId('reschedule_fee_band_id')
                ->nullable()
                ->constrained('reschedule_fee_bands')
                ->nullOnDelete();

            $table->unsignedInteger('notice_hours_before');

            $table->unsignedInteger('fee_band_min_hours');

            $table->unsignedInteger('fee_band_max_hours')->nullable();

            $table->decimal('fee_percentage', 5, 2);
            $table->decimal('lesson_price', 10, 2);
            $table->decimal('fee_amount', 10, 2);
            $table->char('currency', 3)->default('GBP');

            // Request and payment workflow.
            $table->string('status', 40)->default('awaiting_payment');

            $table->string('payment_reference', 100)->unique();
            $table->string('payment_method', 50)->nullable();
            $table->string('payment_provider', 50)->nullable();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('payment_verified_at')->nullable();

            $table->foreignId('payment_verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('payment_rejection_reason')->nullable();

            // Final administrator decision.
            $table->foreignId('decided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('decided_at')->nullable();

            $table->text('decision_reason')->nullable();

            $table->timestamps();

            $table->index(
                ['booking_session_id', 'status'],
                'reschedule_session_status_index'
            );

            $table->index(
                ['student_id', 'created_at'],
                'reschedule_student_created_index'
            );

            $table->index(
                ['status', 'submitted_at'],
                'reschedule_status_submitted_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reschedule_requests');
    }
};
