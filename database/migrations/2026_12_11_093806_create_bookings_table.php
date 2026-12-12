<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            // Student who owns the booking
            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Optional preferred instructor
            $table->foreignId('preferred_instructor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Booking and payment status
            $table->string('status', 50)
                ->default('awaiting_payment');

            $table->string('payment_status', 50)
                ->default('pending');

            // Calculated by the server, not supplied as a trusted amount
            $table->decimal('total_amount', 10, 2);

            $table->char('currency', 3)->default('GBP');

            // Stripe references
            $table->string('stripe_checkout_session_id')
                ->nullable()
                ->unique();

            $table->string('stripe_payment_intent_id')
                ->nullable()
                ->unique();

            // Payment and temporary slot-hold information
            $table->timestamp('paid_at')->nullable();

            $table->timestamp('hold_expires_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['status', 'hold_expires_at']);
            $table->index(['preferred_instructor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
