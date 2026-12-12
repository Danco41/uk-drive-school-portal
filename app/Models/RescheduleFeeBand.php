<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RescheduleFeeBand extends Model
{
    protected $fillable = [
        'min_hours_before',
        'max_hours_before',
        'percentage',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'min_hours_before' => 'integer',
            'max_hours_before' => 'integer',
            'percentage' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(
            RescheduleRequest::class,
            'reschedule_fee_band_id'
        );
    }
}
