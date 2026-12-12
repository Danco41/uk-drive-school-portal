<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSetting extends Model
{
    protected $fillable = [
        'manual_bank_transfer_enabled',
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
}
