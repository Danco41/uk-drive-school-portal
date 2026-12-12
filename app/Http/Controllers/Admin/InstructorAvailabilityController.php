<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\InstructorAvailability;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InstructorAvailabilityController extends Controller
{
    public function index(User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

        $availabilities = $instructor->availabilities()
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return view('admin.instructors.availability.index', compact(
            'instructor',
            'availabilities'
        ));
    }

    public function create(User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

        return view('admin.instructors.availability.create', compact('instructor'));
    }

    public function store(Request $request, User $instructor)
    {
        abort_unless($instructor->role === 'instructor', 404);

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

        $this->checkForOverlap(
            $instructor,
            $validated['day_of_week'],
            $validated['start_time'],
            $validated['end_time']
        );

        $instructor->availabilities()->create([
            'day_of_week' => $validated['day_of_week'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.instructors.availability.index', $instructor)
            ->with('success', 'Instructor working hours added successfully.');
    }

    public function edit(User $instructor, InstructorAvailability $availability)
    {
        abort_unless($instructor->role === 'instructor', 404);
        abort_unless($availability->instructor_id === $instructor->id, 404);

        return view('admin.instructors.availability.edit', compact(
            'instructor',
            'availability'
        ));
    }

    public function update(
        Request $request,
        User $instructor,
        InstructorAvailability $availability
    ) {
        abort_unless($instructor->role === 'instructor', 404);
        abort_unless($availability->instructor_id === $instructor->id, 404);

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

        $this->checkForOverlap(
            $instructor,
            $validated['day_of_week'],
            $validated['start_time'],
            $validated['end_time'],
            $availability->id
        );

        $availability->update($validated);

        return redirect()
            ->route('admin.instructors.availability.index', $instructor)
            ->with('success', 'Instructor working hours updated successfully.');
    }

    public function destroy(User $instructor, InstructorAvailability $availability)
    {
        abort_unless($instructor->role === 'instructor', 404);
        abort_unless($availability->instructor_id === $instructor->id, 404);

        $availability->delete();

        return redirect()
            ->route('admin.instructors.availability.index', $instructor)
            ->with('success', 'Working hours deleted successfully.');
    }

    private function checkForOverlap(
        User $instructor,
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
}
