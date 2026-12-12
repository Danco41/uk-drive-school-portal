<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RescheduleRequest extends Model
{
    protected $fillable = [
        'booking_session_id',
        'student_id',
        'old_starts_at',
        'old_ends_at',
        'new_starts_at',
        'new_ends_at',
        'original_instructor_id',
        'reschedule_fee_band_id',
        'notice_hours_before',
        'fee_band_min_hours',
        'fee_band_max_hours',
        'fee_percentage',
        'lesson_price',
        'fee_amount',
        'currency',
        'status',
        'payment_reference',
        'payment_method',
        'payment_provider',
        'submitted_at',
        'payment_verified_at',
        'payment_verified_by',
        'payment_rejection_reason',
        'decided_by',
        'decided_at',
        'decision_reason',
    ];

    protected function casts(): array
    {
        return [
            'old_starts_at' => 'datetime',
            'old_ends_at' => 'datetime',
            'new_starts_at' => 'datetime',
            'new_ends_at' => 'datetime',
            'submitted_at' => 'datetime',
            'payment_verified_at' => 'datetime',
            'decided_at' => 'datetime',
            'notice_hours_before' => 'integer',
            'fee_band_min_hours' => 'integer',
            'fee_band_max_hours' => 'integer',
            'fee_percentage' => 'decimal:2',
            'lesson_price' => 'decimal:2',
            'fee_amount' => 'decimal:2',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(
            BookingSession::class,
            'booking_session_id'
        );
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function originalInstructor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'original_instructor_id'
        );
    }

    public function feeBand(): BelongsTo
    {
        return $this->belongsTo(
            RescheduleFeeBand::class,
            'reschedule_fee_band_id'
        );
    }

    public function paymentVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'payment_verified_by'
        );
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
