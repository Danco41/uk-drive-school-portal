<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;

class BookingHistoryController extends Controller
{
    public function index(Request $request)
    {
        $bookings = Booking::query()
            ->where('student_id', $request->user()->id)
            ->with([
                'preferredInstructor',
                'sessions.lessonType',
                'sessions.instructor',
            ])
            ->latest()
            ->paginate(10);

        return view('student.bookings.index', compact('bookings'));
    }

    public function show(Request $request, Booking $booking)
    {
        if ($booking->student_id !== $request->user()->id) {
            abort(403, 'You are not authorised to view this booking.');
        }

        $booking->load([
            'preferredInstructor',
            'sessions.lessonType',
            'sessions.instructor',
            'sessions.rescheduleRequests',
        ]);

        return view('student.bookings.show', compact('booking'));
    }
}
