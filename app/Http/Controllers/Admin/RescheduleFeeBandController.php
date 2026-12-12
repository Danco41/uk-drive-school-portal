<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RescheduleFeeBand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RescheduleFeeBandController extends Controller
{
    public function index(): View
    {
        $bands = RescheduleFeeBand::query()
            ->with(['creator', 'updater'])
            ->orderBy('min_hours_before')
            ->get();

        return view('admin.reschedule-fee-bands.index', compact('bands'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBand($request);

        DB::transaction(function () use ($validated, $request) {
            if ($validated['is_active']) {
                $this->ensureNoOverlap(
                    $validated['min_hours_before'],
                    $validated['max_hours_before'] ?? null
                );
            }

            RescheduleFeeBand::create([
                'min_hours_before' => $validated['min_hours_before'],
                'max_hours_before' => $validated['max_hours_before'] ?? null,
                'percentage' => $validated['percentage'],
                'is_active' => $validated['is_active'],
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('admin.reschedule-fee-bands.index')
            ->with('success', 'Rescheduling fee band created successfully.');
    }

    public function update(
        Request $request,
        RescheduleFeeBand $band
    ): RedirectResponse {
        $validated = $this->validateBand($request);

        DB::transaction(function () use ($validated, $request, $band) {
            if ($validated['is_active']) {
                $this->ensureNoOverlap(
                    $validated['min_hours_before'],
                    $validated['max_hours_before'] ?? null,
                    $band->id
                );
            }

            $band->update([
                'min_hours_before' => $validated['min_hours_before'],
                'max_hours_before' => $validated['max_hours_before'] ?? null,
                'percentage' => $validated['percentage'],
                'is_active' => $validated['is_active'],
                'updated_by' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('admin.reschedule-fee-bands.index')
            ->with('success', 'Rescheduling fee band updated successfully.');
    }

    public function toggle(
        Request $request,
        RescheduleFeeBand $band
    ): RedirectResponse {
        DB::transaction(function () use ($request, $band) {
            $activate = ! $band->is_active;

            if ($activate) {
                $this->ensureNoOverlap(
                    $band->min_hours_before,
                    $band->max_hours_before,
                    $band->id
                );
            }

            $band->update([
                'is_active' => $activate,
                'updated_by' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('admin.reschedule-fee-bands.index')
            ->with(
                'success',
                $band->is_active
                    ? 'Fee band activated successfully.'
                    : 'Fee band deactivated successfully.'
            );
    }

    public function destroy(RescheduleFeeBand $band): RedirectResponse
    {
        $band->delete();

        return redirect()
            ->route('admin.reschedule-fee-bands.index')
            ->with('success', 'Rescheduling fee band deleted successfully.');
    }

    private function validateBand(Request $request): array
    {
        return $request->validate([
            'min_hours_before' => [
                'required',
                'integer',
                'min:0',
                'max:1000000',
            ],
            'max_hours_before' => [
                'nullable',
                'integer',
                'gt:min_hours_before',
                'max:1000000',
            ],
            'percentage' => [
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],
            'is_active' => [
                'required',
                'boolean',
            ],
        ], [
            'max_hours_before.gt' =>
                'The maximum notice period must be greater than the minimum.',
            'percentage.max' =>
                'The fee percentage cannot exceed 100%.',
        ]);
    }

    private function ensureNoOverlap(
        int $minimum,
        ?int $maximum,
        ?int $ignoreId = null
    ): void {
        $query = RescheduleFeeBand::query()
            ->where('is_active', true)
            ->where('min_hours_before', '<', $maximum ?? PHP_INT_MAX)
            ->where(function ($query) use ($minimum) {
                $query->whereNull('max_hours_before')
                    ->orWhere('max_hours_before', '>', $minimum);
            });

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'min_hours_before' =>
                    'This notice period overlaps another active fee band. Adjust the existing bands or deactivate one first.',
            ]);
        }
    }
}
