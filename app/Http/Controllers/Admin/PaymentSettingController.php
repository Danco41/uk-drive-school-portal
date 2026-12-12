<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentSettingController extends Controller
{
    public function index(): View
    {
        $settings = PaymentSetting::firstOrCreate(
            ['id' => 1],
            ['currency' => 'GBP']
        );

        return view('admin.payments.settings', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'manual_bank_transfer_enabled' => ['nullable', 'boolean'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'sort_code' => ['nullable', 'string', 'max:50'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'payment_instructions' => ['nullable', 'string', 'max:5000'],
            'currency' => ['required', 'string', 'size:3', 'in:GBP,NGN,USD,EUR'],
        ]);

        $enabled = $request->boolean('manual_bank_transfer_enabled');

        if ($enabled && (
            empty($validated['bank_name']) ||
            empty($validated['account_name']) ||
            empty($validated['account_number']) ||
            empty($validated['whatsapp_number'])
        )) {
            return back()
                ->withInput()
                ->withErrors([
                    'manual_bank_transfer_enabled' =>
                        'Enter the bank details and WhatsApp number before enabling bank transfers.',
                ]);
        }

        $settings = PaymentSetting::firstOrCreate(['id' => 1]);

        $settings->fill([
            ...$validated,
            'manual_bank_transfer_enabled' => $enabled,
            'updated_by' => $request->user()->id,
        ]);

        $settings->save();

        return redirect()
            ->route('admin.payments.settings')
            ->with('success', 'Payment settings updated successfully.');
    }
}
