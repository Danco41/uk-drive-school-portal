<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\InstructorTimeOff;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InstructorTimeOffController extends Controller
{
    public function index(User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

        $timeOffs = $instructor->timeOffs()
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->paginate(10);

        return view('admin.instructors.time-off.index', compact(
            'instructor',
            'timeOffs'
        ));
    }

    public function create(User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

        return view('admin.instructors.time-off.create', compact('instructor'));
    }

    public function store(Request $request, User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

        $validated = $this->validateTimeOff($request);

        $this->checkForOverlap($instructor, $validated);

        $instructor->timeOffs()->create([
            ...$validated,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.instructors.time-off.index', $instructor)
            ->with('success', 'Instructor time off added successfully.');
    }

    public function edit(User $instructor, InstructorTimeOff $timeOff)
    {
        abort_unless($instructor->role === 'instructor', 404);
        abort_unless($timeOff->instructor_id === $instructor->id, 404);

        return view('admin.instructors.time-off.edit', compact(
            'instructor',
            'timeOff'
        ));
    }

    public function update(
        Request $request,
        User $instructor,
        InstructorTimeOff $timeOff
    ) {
        abort_unless($instructor->role === 'instructor', 404);
        abort_unless($timeOff->instructor_id === $instructor->id, 404);

        $validated = $this->validateTimeOff($request);

        $this->checkForOverlap(
            $instructor,
            $validated,
            $timeOff->id
        );

        $timeOff->update($validated);

        return redirect()
            ->route('admin.instructors.time-off.index', $instructor)
            ->with('success', 'Instructor time off updated successfully.');
    }

    public function destroy(User $instructor, InstructorTimeOff $timeOff)
    {
        abort_unless($instructor->role === 'instructor', 404);
        abort_unless($timeOff->instructor_id === $instructor->id, 404);

        $timeOff->delete();

        return redirect()
            ->route('admin.instructors.time-off.index', $instructor)
            ->with('success', 'Time-off record deleted successfully.');
    }

    private function validateTimeOff(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_with:start_time', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $startTime = $validated['start_time'] ?? null;
        $endTime = $validated['end_time'] ?? null;

        if ($startTime !== null && $endTime !== null && $startTime >= $endTime) {
            throw ValidationException::withMessages([
                'end_time' => 'The ending time must be later than the starting time.',
            ]);
        }

        return $validated;
    }

    private function checkForOverlap(
        User $instructor,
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
