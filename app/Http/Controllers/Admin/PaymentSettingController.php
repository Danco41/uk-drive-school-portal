<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentSettingController extends Controller
{
    public function index(): View
    {
        $settings = PaymentSetting::firstOrCreate(
            ['id' => 1],
            [
                'currency' => 'GBP',
                'payment_mode' => PaymentSetting::MODE_MANUAL_ONLY,
            ]
        );

        return view('admin.payments.settings', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_mode' => [
                'required',
                'string',
                Rule::in([
                    PaymentSetting::MODE_MANUAL_ONLY,
                    PaymentSetting::MODE_ONLINE_ONLY,
                    PaymentSetting::MODE_BOTH,
                    PaymentSetting::MODE_DISABLED,
                ]),
            ],
            'manual_bank_transfer_enabled' => ['nullable', 'boolean'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'sort_code' => ['nullable', 'string', 'max:50'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'payment_instructions' => ['nullable', 'string', 'max:5000'],
            'currency' => ['required', 'string', 'size:3', 'in:GBP,NGN,USD,EUR'],
        ]);

        $manualEnabled = $request->boolean('manual_bank_transfer_enabled');

        if (
            in_array($validated['payment_mode'], [
                PaymentSetting::MODE_MANUAL_ONLY,
                PaymentSetting::MODE_BOTH,
            ], true)
            && (
                !$manualEnabled
                || empty($validated['bank_name'])
                || empty($validated['account_name'])
                || empty($validated['account_number'])
                || empty($validated['whatsapp_number'])
            )
        ) {
            return back()
                ->withInput()
                ->withErrors([
                    'payment_mode' =>
                        'Manual bank transfer requires the bank transfer switch, bank name, account name, account number and WhatsApp number.',
                ]);
        }

        $settings = PaymentSetting::firstOrCreate(['id' => 1]);

        $settings->fill([
            ...$validated,
            'manual_bank_transfer_enabled' => $manualEnabled,
            'updated_by' => $request->user()->id,
        ]);

        $settings->save();

        return redirect()
            ->route('admin.payments.settings')
            ->with('success', 'Payment settings updated successfully.');
    }
}
