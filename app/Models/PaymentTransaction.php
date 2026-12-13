<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SUCCESSFUL = 'successful';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';

    public const PROVIDER_MANUAL = 'manual';
    public const PROVIDER_STRIPE = 'stripe';

    protected $fillable = [
        'booking_id',
        'reschedule_request_id',
        'provider',
        'payment_method',
        'transaction_reference',
        'provider_reference',
        'amount',
        'currency',
        'status',
        'idempotency_key',
        'provider_checkout_id',
        'checkout_url',
        'metadata',
        'failure_code',
        'failure_reason',
        'expires_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'metadata' => 'array',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function rescheduleRequest(): BelongsTo
    {
        return $this->belongsTo(RescheduleRequest::class);
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SUCCESSFUL;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
