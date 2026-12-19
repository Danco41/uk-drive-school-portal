<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_sessions', function (Blueprint $table) {
            $table->decimal('base_price_gbp', 10, 2)
                ->default(0)
                ->after('duration_minutes');

            $table->decimal('discount_percent', 5, 2)
                ->default(0)
                ->after('base_price_gbp');

            $table->decimal('discount_amount_gbp', 10, 2)
                ->default(0)
                ->after('discount_percent');
        });

        // Preserve the original prices of existing sessions.
        DB::table('booking_sessions')->update([
            'base_price_gbp' => DB::raw('price_gbp'),
        ]);
    }

    public function down(): void
    {
        Schema::table('booking_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'base_price_gbp',
                'discount_percent',
                'discount_amount_gbp',
            ]);
        });
    }
};
