<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('driving_licence_number')->nullable();
            $table->string('adi_registration_number')->nullable();
            $table->unsignedSmallInteger('years_of_experience')->nullable();
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'driving_licence_number',
                'adi_registration_number',
                'years_of_experience',
                'is_active',
            ]);
        });
    }
};
