<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\InstructorAvailability;
use App\Models\InstructorTimeOff;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WorkspaceController extends Controller
{
    private function instructor(Request $request)
    {
        $instructor = $request->user();

        abort_unless(
            $instructor &&
            $instructor->role === 'instructor' &&
            $instructor->is_active,
            403
        );

        return $instructor;
    }

    /*
    |--------------------------------------------------------------------------
    | WEEKLY AVAILABILITY
    |--------------------------------------------------------------------------
    */

    public function storeAvailability(Request $request)
    {
        $instructor = $this->instructor($request);

        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);

        if ($validated['start_time'] >= $validated['end_time']) {
            throw ValidationException::withMessages([
                'end_time' => 'The ending time must be later than the starting time.',
            ]);
        }

        $this->checkAvailabilityOverlap(
            $instructor,
            $validated['day_of_week'],
            $validated['start_time'],
            $validated['end_time']
        );

        $instructor->availabilities()->create([
            ...$validated,
            'is_active' => true,
        ]);

        return redirect()
            ->route('instructor.dashboard')
            ->with('success', 'Your weekly availability has been added.');
    }

    public function updateAvailability(
        Request $request,
        InstructorAvailability $availability
    ) {
        $instructor = $this->instructor($request);

        $availability = $instructor->availabilities()
            ->whereKey($availability->id)
            ->firstOrFail();

        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);

        if ($validated['start_time'] >= $validated['end_time']) {
            throw ValidationException::withMessages([
                'end_time' => 'The ending time must be later than the starting time.',
            ]);
        }

        $this->checkAvailabilityOverlap(
            $instructor,
            $validated['day_of_week'],
            $validated['start_time'],
            $validated['end_time'],
            $availability->id
        );

        $availability->update($validated);

        return redirect()
            ->route('instructor.dashboard')
            ->with('success', 'Your weekly availability has been updated.');
    }

    public function destroyAvailability(
        Request $request,
        InstructorAvailability $availability
    ) {
        $instructor = $this->instructor($request);

        $availability = $instructor->availabilities()
            ->whereKey($availability->id)
            ->firstOrFail();

        $availability->delete();

        return redirect()
            ->route('instructor.dashboard')
            ->with('success', 'Your availability period has been deleted.');
    }

    private function checkAvailabilityOverlap(
        $instructor,
        int $day,
        string $start,
        string $end,
        ?int $ignoreId = null
    ): void {
        $query = $instructor->availabilities()
            ->where('day_of_week', $day)
            ->where('is_active', true)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'start_time' => 'This working period overlaps an existing period for this day.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | HOLIDAYS AND TIME OFF
    |--------------------------------------------------------------------------
    */

    public function storeTimeOff(Request $request)
    {
        $instructor = $this->instructor($request);

        $validated = $this->validateTimeOff($request);

        $this->checkTimeOffOverlap($instructor, $validated);

        $instructor->timeOffs()->create([
            ...$validated,
            'is_active' => true,
        ]);

        return redirect()
            ->route('instructor.dashboard')
            ->with('success', 'Your time-off request has been added.');
    }

    public function updateTimeOff(
        Request $request,
        InstructorTimeOff $timeOff
    ) {
        $instructor = $this->instructor($request);

        $timeOff = $instructor->timeOffs()
            ->whereKey($timeOff->id)
            ->firstOrFail();

        $validated = $this->validateTimeOff($request);

        $this->checkTimeOffOverlap(
            $instructor,
            $validated,
            $timeOff->id
        );

        $timeOff->update($validated);

        return redirect()
            ->route('instructor.dashboard')
            ->with('success', 'Your time-off record has been updated.');
    }

    public function destroyTimeOff(
        Request $request,
        InstructorTimeOff $timeOff
    ) {
        $instructor = $this->instructor($request);

        $timeOff = $instructor->timeOffs()
            ->whereKey($timeOff->id)
            ->firstOrFail();

        $timeOff->delete();

        return redirect()
            ->route('instructor.dashboard')
            ->with('success', 'Your time-off record has been deleted.');
    }

    private function validateTimeOff(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => [
                'nullable',
                'required_with:end_time',
                'date_format:H:i'
            ],
            'end_time' => [
                'nullable',
                'required_with:start_time',
                'date_format:H:i'
            ],
            'reason' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $startTime = $validated['start_time'] ?? null;
        $endTime = $validated['end_time'] ?? null;

        if (
            $startTime !== null &&
            $endTime !== null &&
            $startTime >= $endTime
        ) {
            throw ValidationException::withMessages([
                'end_time' => 'The ending time must be later than the starting time.',
            ]);
        }

        return $validated;
    }

    private function checkTimeOffOverlap(
        $instructor,
        array $data,
        ?int $ignoreId = null
    ): void {
        $query = $instructor->timeOffs()
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date']);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        $newStart = $data['start_time'] ?? null;
        $newEnd = $data['end_time'] ?? null;

        if ($newStart !== null && $newEnd !== null) {
            $query->where(function ($q) use ($newStart, $newEnd) {
                $q->whereNull('start_time')
                    ->orWhere(function ($q) use ($newStart, $newEnd) {
                        $q->where('start_time', '<', $newEnd)
                            ->where('end_time', '>', $newStart);
                    });
            });
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'start_date' => 'This time-off period conflicts with an existing active time-off record.',
            ]);
        }
    }
}
