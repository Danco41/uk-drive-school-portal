<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'student_id',
        'preferred_instructor_id',
        'status',
        'payment_status',
        'total_amount',
        'currency',
        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'paid_at',
        'hold_expires_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'hold_expires_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function preferredInstructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preferred_instructor_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(BookingSession::class);
    }
}
