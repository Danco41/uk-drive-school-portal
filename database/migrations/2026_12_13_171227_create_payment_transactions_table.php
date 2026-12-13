<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();

            // The transaction belongs to either a booking or a reschedule request.
            $table->foreignId('booking_id')
                ->nullable()
                ->constrained('bookings')
                ->restrictOnDelete();

            $table->foreignId('reschedule_request_id')
                ->nullable()
                ->constrained('reschedule_requests')
                ->restrictOnDelete();

            // Payment provider and method.
            $table->string('provider', 50);
            $table->string('payment_method', 50)->nullable();

            // Internal and external transaction identifiers.
            $table->string('transaction_reference', 100)->unique();
            $table->string('provider_reference', 191)->nullable();

            // Payment amount and currency.
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('GBP');

            // pending, processing, successful, failed, cancelled, refunded.
            $table->string('status', 30)->default('pending');

            // Prevent duplicate transaction processing.
            $table->string('idempotency_key', 191)->nullable()->unique();

            // Provider checkout information.
            $table->string('provider_checkout_id', 191)->nullable();
            $table->text('checkout_url')->nullable();

            // Provider response and additional transaction information.
            $table->json('metadata')->nullable();

            // Failure information.
            $table->string('failure_code', 100)->nullable();
            $table->text('failure_reason')->nullable();

            // Transaction lifecycle timestamps.
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            // Useful lookup indexes.
            $table->index(['booking_id', 'status']);
            $table->index(['reschedule_request_id', 'status']);
            $table->index(['provider', 'provider_reference']);
            $table->index(['provider', 'provider_checkout_id']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
