<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LessonType;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function create()
    {
        $lessons = LessonType::where('is_active', true)
            ->orderBy('name')
            ->get();

        $instructors = User::where('role', 'instructor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('student.bookings.create', compact(
            'lessons',
            'instructors'
        ));
    }

    public function store(
        Request $request,
        BookingService $bookingService
    ) {
        $validated = $request->validate([
            'preferred_instructor_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'sessions' => ['required', 'array', 'min:1', 'max:10'],
            'sessions.*.lesson_type_id' => [
                'required',
                'integer',
                'exists:lesson_types,id',
            ],
            'sessions.*.starts_at' => [
                'required',
                'date',
                'after:now',
            ],
            'sessions.*.student_notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $preferredInstructorId =
            $validated['preferred_instructor_id'] ?? null;

        if ($preferredInstructorId !== null) {
            $validInstructor = User::whereKey($preferredInstructorId)
                ->where('role', 'instructor')
                ->where('is_active', true)
                ->exists();

            if (! $validInstructor) {
                throw ValidationException::withMessages([
                    'preferred_instructor_id' =>
                        'Please select an active instructor.',
                ]);
            }
        }

        $booking = $bookingService->createBooking(
            $request->user(),
            $validated['sessions'],
            $preferredInstructorId,
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('student.bookings.create')
            ->with(
                'success',
                'Your booking has been created. Booking reference: '
                . $booking->id
                . '. Please proceed to payment within 15 minutes.'
            );
    }
}
