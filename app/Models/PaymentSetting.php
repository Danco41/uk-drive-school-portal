<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSetting extends Model
{
    public const MODE_MANUAL_ONLY = 'manual_only';
    public const MODE_ONLINE_ONLY = 'online_only';
    public const MODE_BOTH = 'both';
    public const MODE_DISABLED = 'disabled';

    protected $fillable = [
        'manual_bank_transfer_enabled',
        'payment_mode',
        'bank_name',
        'account_name',
        'account_number',
        'sort_code',
        'whatsapp_number',
        'payment_instructions',
        'currency',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'manual_bank_transfer_enabled' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function allowsManualPayment(): bool
    {
        return in_array($this->payment_mode, [
            self::MODE_MANUAL_ONLY,
            self::MODE_BOTH,
        ], true) && $this->manual_bank_transfer_enabled;
    }

    public function allowsOnlinePayment(): bool
    {
        return in_array($this->payment_mode, [
            self::MODE_ONLINE_ONLY,
            self::MODE_BOTH,
        ], true);
    }
}
