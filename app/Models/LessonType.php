<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonType extends Model
{
    protected $fillable = [
        'name',
        'description',
        'duration_minutes',
        'price_gbp',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'price_gbp' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
