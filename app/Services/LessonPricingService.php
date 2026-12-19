<?php

namespace App\Services;

use App\Models\LessonPricingSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LessonPricingService
{
    /**
     * Get the single central lesson-pricing configuration.
     */
    public function current(): LessonPricingSetting
    {
        return LessonPricingSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'two_hour_price_gbp' => 0,
                'loyalty_discount_percent' => 0,
            ]
        );
    }

    /**
     * Update pricing settings.
     * Authorization must be enforced by the controller/policy:
     * only a Super Admin may call this operation.
     */
    public function update(
        User $updater,
        float $twoHourPrice,
        float $discountPercent
    ): LessonPricingSetting {
        if ($twoHourPrice <= 0) {
            throw new RuntimeException(
                'The two-hour lesson price must be greater than zero.'
            );
        }

        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new RuntimeException(
                'The loyalty discount must be between 0 and 100 percent.'
            );
        }

        return DB::transaction(function () use (
            $updater,
            $twoHourPrice,
            $discountPercent
        ) {
            $settings = LessonPricingSetting::query()
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            if (!$settings) {
                $settings = new LessonPricingSetting();
                $settings->id = 1;
            }

            $settings->two_hour_price_gbp = $twoHourPrice;
            $settings->loyalty_discount_percent = $discountPercent;
            $settings->updated_by = $updater->id;
            $settings->save();

            return $settings->fresh();
        });
    }

    /**
     * Calculate the price snapshot for one session.
     *
     * $previousSessions represents the number of paid sessions
     * and active unpaid reservations already ahead of this session.
     *
     * The loyalty discount starts from the fifth qualifying session.
     */
    public function calculateSessionPrice(
        float $basePrice,
        float $discountPercent,
        int $previousSessions
    ): array {
        $lessonNumber = $previousSessions + 1;

        $appliedDiscount = $lessonNumber >= 5
            ? $discountPercent
            : 0;

        $basePence = (int) round($basePrice * 100);

        $discountPence = (int) round(
            $basePence * ($appliedDiscount / 100)
        );

        $finalPence = max(0, $basePence - $discountPence);

        return [
            'base_price_gbp' => number_format($basePence / 100, 2, '.', ''),
            'discount_percent' => number_format($appliedDiscount, 2, '.', ''),
            'discount_amount_gbp' => number_format($discountPence / 100, 2, '.', ''),
            'price_gbp' => number_format($finalPence / 100, 2, '.', ''),
            'lesson_number' => $lessonNumber,
        ];
    }
}
