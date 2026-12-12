<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reschedule_fee_bands', function (Blueprint $table) {
            $table->id();

            // Notice period in hours before the original lesson.
            $table->unsignedInteger('min_hours_before');

            // Exclusive upper boundary. NULL means unlimited.
            $table->unsignedInteger('max_hours_before')->nullable();

            // Administrator-configured percentage of the lesson price.
            $table->decimal('percentage', 5, 2);

            $table->boolean('is_active')->default(true);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(
                ['is_active', 'min_hours_before'],
                'reschedule_fee_active_min_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reschedule_fee_bands');
    }
};
