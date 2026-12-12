<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_method', 50)
                ->nullable()
                ->after('payment_status');

            $table->string('payment_provider', 50)
                ->nullable()
                ->after('payment_method');

            $table->string('payment_reference', 100)
                ->nullable()
                ->after('payment_provider');

            $table->foreignId('payment_verified_by')
                ->nullable()
                ->after('paid_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('payment_verified_at')
                ->nullable()
                ->after('payment_verified_by');

            $table->text('payment_rejection_reason')
                ->nullable()
                ->after('payment_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_verified_by');

            $table->dropColumn([
                'payment_method',
                'payment_provider',
                'payment_reference',
                'payment_verified_at',
                'payment_rejection_reason',
            ]);
        });
    }
};
