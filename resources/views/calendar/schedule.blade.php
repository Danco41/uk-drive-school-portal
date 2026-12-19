<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#102a43">
    <title>{{ $isAdmin ? 'School Schedule Calendar' : 'My Schedule Calendar' }} | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

@php
    use Carbon\Carbon;

    $startHour = 6;
    $endHour = 22;
    $hourHeight = 60;
    $totalMinutes = ($endHour - $startHour) * 60;
    $slotMinutes = 120;

    $days = [];
    $cursor = $rangeStart->copy();

    while ($cursor->lt($rangeEnd)) {
        $days[] = $cursor->copy();
        $cursor->addDay();
    }

    $previousDate = $selectedDate->copy();
    $nextDate = $selectedDate->copy();

    if ($viewType === 'day') {
        $previousDate->subDay();
        $nextDate->addDay();
    } else {
        $previousDate->subWeek();
        $nextDate->addWeek();
    }

    /*
    |--------------------------------------------------------------------------
    | Time helpers
    |--------------------------------------------------------------------------
    */

    $timeToMinutes = function ($value) {
        $time = Carbon::parse($value);

        return ($time->hour * 60) + $time->minute;
    };

    $overlaps = function ($startA, $endA, $startB, $endB) {
        return $startA < $endB && $endA > $startB;
    };

    /*
    |--------------------------------------------------------------------------
    | Session status
    |--------------------------------------------------------------------------
    */

    $statusDetails = function ($session) {
        if ($session->booking?->payment_status === 'pending') {
            return [
                'label' => 'Awaiting student payment',
                'class' => 'hold',
            ];
        }

        if ($session->instructor_decision === 'approved') {
            return [
                'label' => 'Instructor approved / booked',
                'class' => 'booked',
            ];
        }

        return [
            'label' => 'Paid - awaiting instructor approval',
            'class' => 'paid',
        ];
    };

    /*
    |--------------------------------------------------------------------------
    | Session positioning
    |--------------------------------------------------------------------------
    */

    $sessionStyle = function ($session) use (
        $timezone,
        $startHour,
        $hourHeight,
        $totalMinutes
    ) {
        $start = $session->starts_at->copy()->setTimezone($timezone);
        $end = $session->ends_at->copy()->setTimezone($timezone);

        $startMinutes = ($start->hour * 60) + $start->minute;
        $endMinutes = ($end->hour * 60) + $end->minute;

        $visibleStart = max($startMinutes, $startHour * 60);
        $visibleEnd = min($endMinutes, $startHour * 60 + $totalMinutes);

        return [
            'top' => (($visibleStart - ($startHour * 60)) / 60) * $hourHeight,
            'height' => max(0, (($visibleEnd - $visibleStart) / 60) * $hourHeight),
            'start' => $start,
            'end' => $end,
        ];
    };

    /*
    |--------------------------------------------------------------------------
    | Availability calculation
    |--------------------------------------------------------------------------
    |
    | For each date, generate sections anchored to each instructor's
    | individual working-hours start.
    |
    | A section is green if at least one eligible instructor can take
    | the entire two-hour period without a booking or time-off conflict.
    |
    */

    $calendarSections = [];

    foreach ($days as $day) {
        $dateKey = $day->toDateString();
        $isoDay = $day->isoWeekday();

        $sectionsForDay = [];

        foreach ($availabilities as $availability) {
            if ((int) $availability->day_of_week !== $isoDay) {
                continue;
            }

            $instructorId = (int) $availability->instructor_id;

            // Ignore inactive instructors.
            if ($isAdmin && !$instructors->contains('id', $instructorId)) {
                continue;
            }

            $workStart = $timeToMinutes($availability->start_time);
            $workEnd = $timeToMinutes($availability->end_time);

            if ($workEnd <= $workStart) {
                continue;
            }

            for (
                $sectionStart = $workStart;
                $sectionStart + $slotMinutes <= $workEnd;
                $sectionStart += $slotMinutes
            ) {
                $sectionEnd = $sectionStart + $slotMinutes;

                // Keep only sections visible on the calendar.
                if (
                    $sectionStart < ($startHour * 60) ||
                    $sectionEnd > ($endHour * 60)
                ) {
                    continue;
                }

                $instructorHasBooking = $sessions->contains(
                    function ($session) use (
                        $timezone,
                        $dateKey,
                        $sectionStart,
                        $sectionEnd,
                        $instructorId,
                        $timeToMinutes,
                        $overlaps
                    ) {
                        if ((int) $session->instructor_id !== $instructorId) {
                            return false;
                        }

                        $sessionStart = $session->starts_at->copy()->setTimezone($timezone);
                        $sessionEnd = $session->ends_at->copy()->setTimezone($timezone);

                        if ($sessionStart->toDateString() !== $dateKey) {
                            return false;
                        }

                        $start = $timeToMinutes($sessionStart);
                        $end = $timeToMinutes($sessionEnd);

                        return $overlaps(
                            $sectionStart,
                            $sectionEnd,
                            $start,
                            $end
                        );
                    }
                );

                $instructorHasTimeOff = $timeOffs->contains(
                    function ($timeOff) use (
                        $day,
                        $timezone,
                        $sectionStart,
                        $sectionEnd,
                        $instructorId,
                        $startHour,
                        $endHour,
                        $timeToMinutes,
                        $overlaps
                    ) {
                        if ((int) $timeOff->instructor_id !== $instructorId) {
                            return false;
                        }

                        $offStartDate = Carbon::parse($timeOff->start_date)->startOfDay();
                        $offEndDate = Carbon::parse($timeOff->end_date)->startOfDay();

                        if (!$day->betweenIncluded($offStartDate, $offEndDate)) {
                            return false;
                        }

                        $offStart = $timeOff->start_time
                            ? $timeToMinutes($timeOff->start_time)
                            : $startHour * 60;

                        $offEnd = $timeOff->end_time
                            ? $timeToMinutes($timeOff->end_time)
                            : $endHour * 60;

                        return $overlaps(
                            $sectionStart,
                            $sectionEnd,
                            $offStart,
                            $offEnd
                        );
                    }
                );

                if ($instructorHasBooking || $instructorHasTimeOff) {
                    continue;
                }

                $key = $sectionStart . '-' . $sectionEnd;

                if (!isset($sectionsForDay[$key])) {
                    $sectionsForDay[$key] = [
                        'start' => $sectionStart,
                        'end' => $sectionEnd,
                        'instructors' => [],
                    ];
                }

                $sectionsForDay[$key]['instructors'][$instructorId] =
                    $availability->instructor_name ?? 'Instructor';
            }
        }

        $calendarSections[$dateKey] = $sectionsForDay;
    }

    /*
    |--------------------------------------------------------------------------
    | Time-off positioning
    |--------------------------------------------------------------------------
    */

    $timeOffStyle = function ($timeOff, $day) use (
        $timezone,
        $startHour,
        $endHour,
        $hourHeight,
        $timeToMinutes
    ) {
        $offStartDate = Carbon::parse($timeOff->start_date)->startOfDay();
        $offEndDate = Carbon::parse($timeOff->end_date)->startOfDay();

        if (!$day->betweenIncluded($offStartDate, $offEndDate)) {
            return null;
        }

        $offStart = $timeOff->start_time
            ? $timeToMinutes($timeOff->start_time)
            : $startHour * 60;

        $offEnd = $timeOff->end_time
            ? $timeToMinutes($timeOff->end_time)
            : $endHour * 60;

        $visibleStart = max($offStart, $startHour * 60);
        $visibleEnd = min($offEnd, $endHour * 60);

        if ($visibleEnd <= $visibleStart) {
            return null;
        }

        return [
            'top' => (($visibleStart - ($startHour * 60)) / 60) * $hourHeight,
            'height' => (($visibleEnd - $visibleStart) / 60) * $hourHeight,
        ];
    };
@endphp

<style>
    * { box-sizing: border-box; }

    body {
        margin: 0;
        background: #f8fafc;
        color: #1f2937;
        font-family: Arial, Helvetica, sans-serif;
    }

    .schedule-page {
        max-width: 1500px;
        margin: 0 auto;
        padding: 20px;
    }

    .schedule-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 20px;
    }

    .schedule-toolbar h2 {
        margin: 0;
        font-size: 24px;
        font-weight: 700;
        color: #102a43;
    }

    .schedule-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 15px;
        background: #102a43;
        color: white;
        text-decoration: none;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
    }

    .schedule-back:hover {
        background: #1e4567;
        color: white;
    }

    .schedule-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .schedule-controls button,
    .schedule-controls a,
    .schedule-controls select,
    .schedule-controls input {
        min-height: 38px;
        padding: 7px 12px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        background: white;
        color: #374151;
        text-decoration: none;
        font-size: 13px;
    }

    .schedule-controls button { cursor: pointer; }

    .schedule-controls .active-view {
        background: #1d4ed8;
        color: white;
        border-color: #1d4ed8;
    }

    .schedule-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin: 15px 0;
        padding: 12px 14px;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        font-size: 12px;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .legend-colour {
        width: 12px;
        height: 12px;
        flex-shrink: 0;
        border-radius: 3px;
    }

    .schedule-scroll {
        overflow-x: auto;
        border: 1px solid #e5e7eb;
        border-radius: 9px;
        background: white;
    }

    .schedule-grid {
        display: grid;
        min-width: {{ $viewType === 'day' ? '650px' : '1000px' }};
        grid-template-columns: 65px repeat({{ count($days) }}, minmax(120px, 1fr));
    }

    .schedule-day-heading {
        min-height: 58px;
        padding: 9px 5px;
        text-align: center;
        border-bottom: 1px solid #e5e7eb;
        border-left: 1px solid #e5e7eb;
        background: #f9fafb;
        font-size: 12px;
        font-weight: 600;
    }

    .schedule-day-heading.today {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .schedule-time-heading {
        border-bottom: 1px solid #e5e7eb;
        background: #f9fafb;
    }

    .schedule-time-label {
        height: {{ $hourHeight }}px;
        padding: 0 7px;
        position: relative;
        top: -8px;
        color: #6b7280;
        font-size: 11px;
        text-align: right;
    }

    .schedule-day-column {
        position: relative;
        border-left: 1px solid #e5e7eb;
        background-image: repeating-linear-gradient(
            to bottom,
            transparent 0,
            transparent 29px,
            #edf0f3 29px,
            #edf0f3 30px
        );
    }

    .schedule-day-column.today { background-color: #fbfdff; }

    .schedule-event {
        position: absolute;
        left: 3px;
        right: 3px;
        z-index: 2;
        overflow: hidden;
        padding: 5px 7px;
        border-radius: 5px;
        font-size: 11px;
        line-height: 1.4;
    }

    .schedule-event strong {
        display: block;
        margin-bottom: 3px;
        font-size: 12px;
    }

    .schedule-event small {
        display: block;
        margin-top: 2px;
        overflow-wrap: anywhere;
    }

    .schedule-event.availability {
        background: rgba(22, 163, 74, .13);
        border: 1px solid #16a34a;
        border-left: 4px solid #16a34a;
        color: #15803d;
        z-index: 1;
        text-align: center;
        padding-top: 12px;
    }

    .schedule-event.hold {
        background: #9333ea;
        border-left: 4px solid #6b21a8;
        color: white;
        z-index: 4;
    }

    .schedule-event.paid {
        background: #2563eb;
        border-left: 4px solid #1e40af;
        color: white;
        z-index: 4;
    }

    .schedule-event.booked {
        background: #dc2626;
        border-left: 4px solid #991b1b;
        color: white;
        z-index: 4;
    }

    .schedule-event.timeoff,
    .schedule-event.unavailable {
        background: rgba(107, 114, 128, .20);
        border: 1px solid #9ca3af;
        border-left: 4px solid #6b7280;
        color: #374151;
        z-index: 2;
    }

    .schedule-empty {
        padding: 35px 15px;
        color: #6b7280;
        text-align: center;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        margin-bottom: 15px;
    }

    .schedule-instructions {
        margin-top: 15px;
        padding: 12px 14px;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 7px;
        color: #475569;
        font-size: 12px;
        line-height: 1.6;
    }

    @media(max-width: 650px) {
        .schedule-page { padding: 10px; }
        .schedule-toolbar h2 { font-size: 20px; }
        .schedule-controls { width: 100%; }
        .schedule-legend { gap: 10px; }
    }
</style>
</head>

<body>
<div class="schedule-page">

    <div class="schedule-toolbar">
        <div>
            <a href="{{ route($isAdmin ? 'admin.dashboard' : 'instructor.dashboard') }}"
               class="schedule-back">
                <i class="bi bi-arrow-left"></i>
                Back to {{ $isAdmin ? 'Admin Dashboard' : 'Instructor Dashboard' }}
            </a>
        </div>

        <div>
            <h2>{{ $isAdmin ? 'School Schedule Calendar' : 'My Schedule Calendar' }}</h2>
            <div class="text-muted small mt-1">
                {{ $rangeStart->format('d M Y') }}
                @if($viewType === 'week')
                    – {{ $rangeEnd->copy()->subDay()->format('d M Y') }}
                @endif
                · UK time
            </div>
        </div>

        <div class="schedule-controls">

            <a href="{{ route($isAdmin ? 'admin.calendar' : 'instructor.calendar', [
                'date' => $previousDate->format('Y-m-d'),
                'view' => $viewType,
                'instructor' => $isAdmin ? $instructorId : null,
            ]) }}">‹ Previous</a>

            <a href="{{ route($isAdmin ? 'admin.calendar' : 'instructor.calendar', [
                'date' => now($timezone)->format('Y-m-d'),
                'view' => $viewType,
                'instructor' => $isAdmin ? $instructorId : null,
            ]) }}">Today</a>

            <a href="{{ route($isAdmin ? 'admin.calendar' : 'instructor.calendar', [
                'date' => $nextDate->format('Y-m-d'),
                'view' => $viewType,
                'instructor' => $isAdmin ? $instructorId : null,
            ]) }}">Next ›</a>

            <a class="{{ $viewType === 'week' ? 'active-view' : '' }}"
               href="{{ route($isAdmin ? 'admin.calendar' : 'instructor.calendar', [
                    'date' => $selectedDate->format('Y-m-d'),
                    'view' => 'week',
                    'instructor' => $isAdmin ? $instructorId : null,
               ]) }}">Week</a>

            <a class="{{ $viewType === 'day' ? 'active-view' : '' }}"
               href="{{ route($isAdmin ? 'admin.calendar' : 'instructor.calendar', [
                    'date' => $selectedDate->format('Y-m-d'),
                    'view' => 'day',
                    'instructor' => $isAdmin ? $instructorId : null,
               ]) }}">Day</a>

            <form method="GET"
                  action="{{ route($isAdmin ? 'admin.calendar' : 'instructor.calendar') }}"
                  style="display:flex;gap:5px;">

                <input type="date" name="date"
                       value="{{ $selectedDate->format('Y-m-d') }}">

                <input type="hidden" name="view" value="{{ $viewType }}">

                @if($isAdmin && $instructorId)
                    <input type="hidden" name="instructor" value="{{ $instructorId }}">
                @endif

                <button type="submit">Go</button>
            </form>

            @if($isAdmin)
                <form method="GET" action="{{ route('admin.calendar') }}">
                    <input type="hidden" name="date" value="{{ $selectedDate->format('Y-m-d') }}">
                    <input type="hidden" name="view" value="{{ $viewType }}">

                    <select name="instructor" onchange="this.form.submit()">
                        <option value="">All instructors</option>

                        @foreach($instructors as $instructor)
                            <option value="{{ $instructor->id }}"
                                @selected((string) $instructorId === (string) $instructor->id)>
                                {{ $instructor->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

        </div>
    </div>

    <div class="schedule-legend">
        <div class="legend-item">
            <span class="legend-colour" style="background:#16a34a"></span>
            Available
        </div>
        <div class="legend-item">
            <span class="legend-colour" style="background:#9333ea"></span>
            Awaiting student payment
        </div>
        <div class="legend-item">
            <span class="legend-colour" style="background:#2563eb"></span>
            Awaiting instructor approval
        </div>
        <div class="legend-item">
            <span class="legend-colour" style="background:#dc2626"></span>
            Instructor approved / booked
        </div>
        <div class="legend-item">
            <span class="legend-colour" style="background:#6b7280"></span>
            Time off / unavailable
        </div>
    </div>

    @if($sessions->isEmpty() && $timeOffs->isEmpty() && $availabilities->isEmpty())
        <div class="schedule-empty">
            No lessons, working hours or time-off records found for this period.
        </div>
    @endif

    <div class="schedule-scroll">
        <div class="schedule-grid">

            <div class="schedule-time-heading"></div>

            @foreach($days as $day)
                <div class="schedule-day-heading {{ $day->isToday() ? 'today' : '' }}">
                    {{ $day->format('D') }}<br>
                    {{ $day->format('d M') }}
                </div>
            @endforeach

            <div class="schedule-time-heading">
                @for($hour = $startHour; $hour < $endHour; $hour++)
                    <div class="schedule-time-label">
                        {{ sprintf('%02d:00', $hour) }}
                    </div>
                @endfor
            </div>

            @foreach($days as $day)

                <div class="schedule-day-column {{ $day->isToday() ? 'today' : '' }}"
                     style="height:{{ ($endHour - $startHour) * $hourHeight }}px;">

                    {{-- Available two-hour sections --}}

                    @foreach(($calendarSections[$day->toDateString()] ?? []) as $section)

                        @php
                            $sectionTop =
                                (($section['start'] - ($startHour * 60)) / 60)
                                * $hourHeight;

                            $sectionHeight =
                                (($section['end'] - $section['start']) / 60)
                                * $hourHeight;

                            $startHourDisplay = intdiv($section['start'], 60);
                            $startMinuteDisplay = $section['start'] % 60;

                            $endHourDisplay = intdiv($section['end'], 60);
                            $endMinuteDisplay = $section['end'] % 60;

                            $availableInstructorNames = array_values(
                                array_unique($section['instructors'])
                            );
                        @endphp

                        <div class="schedule-event availability"
                             style="top:{{ $sectionTop }}px;height:{{ $sectionHeight }}px;">

                            <strong>
                                {{ sprintf('%02d:%02d', $startHourDisplay, $startMinuteDisplay) }}
                                –
                                {{ sprintf('%02d:%02d', $endHourDisplay, $endMinuteDisplay) }}
                            </strong>

                            <small>Available · 2 hours</small>

                            @if($isAdmin)
                                <small>
                                    {{ count($availableInstructorNames) === 1
                                        ? $availableInstructorNames[0]
                                        : count($availableInstructorNames) . ' instructors available' }}
                                </small>
                            @endif
                        </div>

                    @endforeach

                    {{-- Time off --}}

                    @foreach($timeOffs as $timeOff)

                        @php
                            $offStyle = $timeOffStyle($timeOff, $day);
                        @endphp

                        @if($offStyle)
                            <div class="schedule-event timeoff"
                                 style="top:{{ $offStyle['top'] }}px;height:{{ $offStyle['height'] }}px;">

                                <strong>Time off / unavailable</strong>

                                @if($isAdmin)
                                    <small>{{ $timeOff->instructor?->name }}</small>
                                @endif

                                <small>{{ $timeOff->reason ?: 'Unavailable' }}</small>
                            </div>
                        @endif

                    @endforeach

                    {{-- Bookings and reservations --}}

                    @foreach($sessions as $session)

                        @php
                            $event = $sessionStyle($session);
                            $status = $statusDetails($session);

                            $eventStart = $event['start'];
                            $eventEnd = $event['end'];

                            $eventStartMinutes =
                                ($eventStart->hour * 60) + $eventStart->minute;

                            $eventEndMinutes =
                                ($eventEnd->hour * 60) + $eventEnd->minute;
                        @endphp

                        @if($eventStart->toDateString() === $day->toDateString())

                            @if(
                                $eventStartMinutes < ($endHour * 60) &&
                                $eventEndMinutes > ($startHour * 60) &&
                                $event['height'] > 0
                            )

                                <div class="schedule-event {{ $status['class'] }}"
                                     style="top:{{ $event['top'] }}px;height:{{ $event['height'] }}px;">

                                    <strong>
                                        {{ $eventStart->format('H:i') }}
                                        – {{ $eventEnd->format('H:i') }}
                                    </strong>

                                    <small>
                                        {{ $session->lessonType?->name ?? 'Driving lesson' }}
                                    </small>

                                    @if($isAdmin)
                                        <small>
                                            {{ $session->instructor?->name ?? 'Unassigned' }}
                                        </small>
                                    @endif

                                    <small>
                                        {{ $session->booking?->student?->name ?? 'Student' }}
                                    </small>

                                    <small>{{ $status['label'] }}</small>
                                </div>

                            @endif
                        @endif

                    @endforeach

                </div>

            @endforeach

        </div>
    </div>

    <div class="schedule-instructions">
        <strong>Calendar information:</strong>
        Each instructor's working period is divided into consecutive
        two-hour sections beginning at that instructor's own working-hours
        start time. In the All Instructors view, a section is green when
        at least one active instructor is available for the entire period.
        Reservations and bookings display their respective status colours.
        All displayed times use the Europe/London timezone.
    </div>

</div>
</body>
</html>
