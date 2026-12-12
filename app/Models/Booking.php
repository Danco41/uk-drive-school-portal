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
        'payment_method',
        'payment_provider',
        'payment_reference',
        'total_amount',
        'currency',
        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'paid_at',
        'payment_verified_by',
        'payment_verified_at',
        'payment_rejection_reason',
        'hold_expires_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'payment_verified_at' => 'datetime',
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

    public function paymentVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_verified_by');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(BookingSession::class);
    }
}
