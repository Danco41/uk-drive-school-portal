<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonPricingSetting extends Model
{
    protected $fillable = [
        'two_hour_price_gbp',
        'loyalty_discount_percent',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'two_hour_price_gbp' => 'decimal:2',
            'loyalty_discount_percent' => 'decimal:2',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
