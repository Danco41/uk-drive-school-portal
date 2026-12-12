<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_settings', function (Blueprint $table) {
            $table->id();

            $table->boolean('manual_bank_transfer_enabled')->default(false);

            $table->string('bank_name')->nullable();
            $table->string('account_name')->nullable();
            $table->string('account_number', 50)->nullable();
            $table->string('sort_code', 50)->nullable();

            $table->string('whatsapp_number', 30)->nullable();
            $table->text('payment_instructions')->nullable();

            $table->char('currency', 3)->default('GBP');

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_settings');
    }
};
