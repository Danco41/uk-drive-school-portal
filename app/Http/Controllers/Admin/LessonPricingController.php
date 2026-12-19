<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LessonPricingSetting;
use App\Services\LessonPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LessonPricingController extends Controller
{
    public function index(LessonPricingService $pricing)
    {
        $settings = $pricing->current();

        return view('admin.lesson-pricing.index', compact('settings'));
    }

    public function update(Request $request, LessonPricingService $pricing)
    {
        abort_unless(
            Auth::user()?->role === 'super_admin',
            403,
            'Only the Super Admin can change lesson pricing.'
        );

        $validated = $request->validate([
            'two_hour_price_gbp' => [
                'required',
                'numeric',
                'gt:0',
                'max:100000',
            ],
            'loyalty_discount_percent' => [
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],
        ]);

        try {
            $pricing->update(
                $request->user(),
                (float) $validated['two_hour_price_gbp'],
                (float) $validated['loyalty_discount_percent']
            );
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages([
                'pricing' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('admin.lesson-pricing.index')
            ->with('success', 'Lesson pricing and loyalty discount updated successfully.');
    }
}
