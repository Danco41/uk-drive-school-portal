<?php

namespace App\Http\Controllers;

use App\Models\BookingSession;
use App\Models\InstructorTimeOff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleCalendarController extends Controller
{
    private const TIMEZONE = 'Europe/London';

    public function admin(Request $request)
    {
        $user = $request->user();

        abort_unless(
            in_array($user->role, ['admin', 'super_admin'], true),
            403
        );

        $instructors = User::query()
            ->where('role', 'instructor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $instructorId = $request->query('instructor');

        if ($instructorId !== null && $instructorId !== '') {
            abort_unless(
                ctype_digit((string) $instructorId) &&
                $instructors->contains('id', (int) $instructorId),
                404
            );

            $instructorId = (int) $instructorId;
        } else {
            $instructorId = null;
        }

        return $this->renderCalendar(
            request: $request,
            isAdmin: true,
            instructors: $instructors,
            instructorId: $instructorId
        );
    }

    public function instructor(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user->role === 'instructor' && $user->is_active,
            403
        );

        return $this->renderCalendar(
            request: $request,
            isAdmin: false,
            instructors: collect([
                $user->only(['id', 'name'])
            ]),
            instructorId: $user->id
        );
    }

    private function renderCalendar(
        Request $request,
        bool $isAdmin,
        $instructors,
        ?int $instructorId
    ) {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'view' => ['nullable', 'in:week,day'],
        ]);

        $timezone = self::TIMEZONE;

        $selectedDate = isset($validated['date'])
            ? Carbon::createFromFormat(
                'Y-m-d',
                $validated['date'],
                $timezone
            )->startOfDay()
            : now($timezone)->startOfDay();

        $viewType = $validated['view'] ?? 'week';

        $rangeStart = $viewType === 'day'
            ? $selectedDate->copy()->startOfDay()
            : $selectedDate->copy()->startOfWeek(Carbon::MONDAY);

        $rangeEnd = $viewType === 'day'
            ? $rangeStart->copy()->addDay()
            : $rangeStart->copy()->addWeek();

        /*
        |--------------------------------------------------------------------------
        | Convert calendar boundaries to UTC for database queries
        |--------------------------------------------------------------------------
        */

        $utcStart = $rangeStart->copy()->setTimezone('UTC');
        $utcEnd = $rangeEnd->copy()->setTimezone('UTC');

        /*
        |--------------------------------------------------------------------------
        | Retrieve active bookings and unpaid reservations
        |--------------------------------------------------------------------------
        */

        $sessionsQuery = BookingSession::query()
            ->with([
                'booking.student',
                'instructor',
                'lessonType',
            ])
            ->where('starts_at', '<', $utcEnd)
            ->where('ends_at', '>', $utcStart)
            ->whereNotIn('status', [
                'payment_rejected',
                'cancelled',
                'rejected',
                'expired',
            ])
            ->whereHas('booking', function ($query) {
                $query->where(function ($status) {
                    $status->where('payment_status', 'paid')
                        ->orWhere(function ($pending) {
                            $pending
                                ->where('payment_status', 'pending')
                                ->where('status', 'awaiting_payment')
                                ->where('hold_expires_at', '>', now());
                        });
                });
            });

        if ($instructorId !== null) {
            $sessionsQuery->where(
                'instructor_id',
                $instructorId
            );
        } elseif (!$isAdmin) {
            $sessionsQuery->where(
                'instructor_id',
                $request->user()->id
            );
        }

        $sessions = $sessionsQuery
            ->orderBy('starts_at')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Retrieve active working hours
        |--------------------------------------------------------------------------
        |
        | Only active instructors and active availability records
        | contribute to calendar availability.
        |
        */

        $availabilityQuery = DB::table('instructor_availabilities')
            ->join(
                'users',
                'users.id',
                '=',
                'instructor_availabilities.instructor_id'
            )
            ->select(
                'instructor_availabilities.*',
                'users.name as instructor_name'
            )
            ->where('instructor_availabilities.is_active', true)
            ->where('users.role', 'instructor')
            ->where('users.is_active', true);

        if ($instructorId !== null) {
            $availabilityQuery->where(
                'instructor_availabilities.instructor_id',
                $instructorId
            );
        } elseif (!$isAdmin) {
            $availabilityQuery->where(
                'instructor_availabilities.instructor_id',
                $request->user()->id
            );
        }

        $availabilities = $availabilityQuery
            ->orderBy('instructor_availabilities.day_of_week')
            ->orderBy('instructor_availabilities.start_time')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Retrieve active instructor time off
        |--------------------------------------------------------------------------
        */

        $timeOffQuery = InstructorTimeOff::query()
            ->with('instructor')
            ->where('is_active', true)
            ->whereDate('start_date', '<', $rangeEnd->toDateString())
            ->whereDate('end_date', '>=', $rangeStart->toDateString());

        if ($instructorId !== null) {
            $timeOffQuery->where(
                'instructor_id',
                $instructorId
            );
        } elseif (!$isAdmin) {
            $timeOffQuery->where(
                'instructor_id',
                $request->user()->id
            );
        } else {
            // Exclude time-off records belonging to inactive instructors.
            $timeOffQuery->whereHas('instructor', function ($query) {
                $query
                    ->where('role', 'instructor')
                    ->where('is_active', true);
            });
        }

        $timeOffs = $timeOffQuery
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Render calendar
        |--------------------------------------------------------------------------
        */

        return view('calendar.schedule', [
            'isAdmin' => $isAdmin,
            'instructors' => $instructors,
            'instructorId' => $instructorId,
            'sessions' => $sessions,
            'availabilities' => $availabilities,
            'timeOffs' => $timeOffs,
            'selectedDate' => $selectedDate,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'viewType' => $viewType,
            'timezone' => $timezone,
        ]);
    }
}
