<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingSession extends Model
{
    protected $fillable = [
        'booking_id',
        'lesson_type_id',
        'instructor_id',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'price_gbp',
        'base_price_gbp',
        'discount_percent',
        'discount_amount_gbp',
        'status',
        'instructor_decision',
        'instructor_responded_at',
        'instructor_rejection_reason',
        'student_notes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'instructor_responded_at' => 'datetime',
            'duration_minutes' => 'integer',
            'price_gbp' => 'decimal:2',
            'base_price_gbp' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'discount_amount_gbp' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function lessonType(): BelongsTo
    {
        return $this->belongsTo(LessonType::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function rescheduleRequests(): HasMany
    {
        return $this->hasMany(RescheduleRequest::class);
    }
}
