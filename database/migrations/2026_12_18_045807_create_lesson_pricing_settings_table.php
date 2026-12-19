<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_pricing_settings', function (Blueprint $table) {
            $table->id();

            $table->decimal('two_hour_price_gbp', 10, 2)
                ->default(0);

            $table->decimal('loyalty_discount_percent', 5, 2)
                ->default(0);

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_pricing_settings');
    }
};
