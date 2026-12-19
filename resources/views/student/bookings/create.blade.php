<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Driving Lessons | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body { background:#f4f7fb; font-family:Arial,sans-serif; color:#263445; }
        .topbar { background:#102a43; padding:16px 0; color:white; }
        .brand { font-size:21px; font-weight:700; color:white; text-decoration:none; }
        .main-container { max-width:1450px; margin:35px auto; padding:0 15px; }
        .page-heading h2 { font-weight:700; color:#102a43; }
        .booking-card,.summary-card {
            background:white; border-radius:12px; padding:24px;
            box-shadow:0 4px 20px rgba(0,0,0,.05); margin-bottom:22px;
        }
        .section-title { font-size:18px; font-weight:700; color:#102a43; margin-bottom:18px; }
        .form-label { font-weight:600; font-size:14px; }
        .form-control,.form-select { min-height:45px; border-radius:7px; }
        .btn-primary { background:#1769aa; border-color:#1769aa; }
        .btn-primary:hover { background:#10558d; }
        .summary-card { position:sticky; top:20px; }
        .total-price { font-size:30px; font-weight:700; color:#1769aa; }
        .price-line { display:flex; justify-content:space-between; gap:12px; margin:12px 0; }

        .calendar-toolbar {
            display:flex; justify-content:space-between; align-items:center;
            gap:12px; flex-wrap:wrap; margin-bottom:18px;
        }
        .calendar-controls { display:flex; gap:7px; flex-wrap:wrap; align-items:center; }
        .calendar-view-switch { display:flex; gap:4px; background:#edf2f7; padding:4px; border-radius:9px; }
        .calendar-view-switch button {
            border:0; border-radius:6px; padding:7px 15px;
            background:transparent; color:#526273; font-weight:600;
        }
        .calendar-view-switch button.active {
            background:white; color:#1769aa; box-shadow:0 1px 5px rgba(0,0,0,.12);
        }

        .calendar-range { font-size:17px; font-weight:700; color:#102a43; margin-bottom:14px; }
        .calendar-scroll { overflow-x:auto; border:1px solid #dce4ed; border-radius:9px; }
        .week-calendar {
            min-width:850px; width:100%; border-collapse:separate;
            border-spacing:0; table-layout:fixed;
        }
        .week-calendar th,.week-calendar td {
            border-right:1px solid #e4eaf0;
            border-bottom:1px solid #e4eaf0;
        }
        .week-calendar thead th {
            background:#f4f7fb; padding:12px 5px; text-align:center;
            font-size:13px; color:#263445; position:sticky; top:0; z-index:5;
        }
        .week-calendar thead th:first-child { width:75px; }
        .week-calendar tbody th {
            width:75px; background:#f8fafc; text-align:center;
            font-size:12px; font-weight:600; color:#68798a;
            padding:0 4px; height:57px;
        }
        .week-calendar td {
            height:57px; padding:3px; vertical-align:top;
            position:relative;
        }
        .week-calendar td.lesson-cell {
            padding:3px;
            vertical-align:stretch;
        }
        .week-calendar td.lesson-cell[rowspan] {
            height:228px;
        }
        .week-calendar tr:last-child td,.week-calendar tr:last-child th { border-bottom:0; }
        .week-calendar th:last-child,.week-calendar td:last-child { border-right:0; }
        .day-name { display:block; font-weight:700; }
        .day-number { display:block; color:#718096; font-size:12px; margin-top:3px; }
        .today-heading { color:#1769aa !important; }

        .calendar-slot {
            width:100%;
            height:100%;
            min-height:100%;
            border:1px solid;
            border-radius:7px;
            padding:10px 5px;
            font-size:11px;
            line-height:1.4;
            display:flex;
            flex-direction:column;
            justify-content:center;
            align-items:center;
            text-align:center;
            gap:5px;
        }
        button.calendar-slot { cursor:pointer; }
        button.calendar-slot:hover:not(:disabled) {
            filter:brightness(.96);
            transform:scale(1.005);
        }
        .calendar-slot strong { font-size:13px; }
        .calendar-slot small { font-size:11px; }
        .calendar-slot .lesson-duration {
            font-size:10px;
            font-weight:700;
            letter-spacing:.3px;
        }

        .calendar-slot.available {
            background:#e6f6ec;
            border-color:#198754;
            color:#146c43;
        }
        .calendar-slot.booked {
            background:#fde8e8;
            border-color:#dc3545;
            color:#a71d2a;
        }
        .calendar-slot.temporary_hold {
            background:#f0e8ff;
            border-color:#7952b3;
            color:#603b98;
        }
        .calendar-slot.awaiting_payment {
            background:#e8f1ff;
            border-color:#1769aa;
            color:#14549a;
        }
        .calendar-slot.unavailable {
            background:#edf0f3;
            border-color:#cbd2d9;
            color:#68717a;
        }
        .calendar-slot.selected {
            outline:3px solid #1769aa;
            outline-offset:-3px;
            box-shadow:0 0 0 2px white inset;
        }
        .calendar-slot:disabled { cursor:not-allowed; opacity:.9; }
        .empty-cell { color:#c2cbd4; text-align:center; font-size:12px; padding-top:10px; }

        .legend { display:flex; flex-wrap:wrap; gap:12px; margin:15px 0 18px; }
        .legend-item { display:flex; align-items:center; gap:6px; font-size:12px; }
        .legend-dot { width:12px; height:12px; border-radius:3px; display:inline-block; }
        .session-item {
            border:1px solid #dce4ed; border-radius:9px;
            padding:14px; margin-bottom:12px; background:#fbfdff;
        }
        .session-item strong { color:#1769aa; }
        .empty-state {
            text-align:center; padding:35px 15px;
            background:#f8fafc; border-radius:9px; color:#718096;
        }
        .footer { text-align:center; padding:25px; color:#718096; font-size:13px; }

        @media(max-width:768px) {
            .main-container { margin:20px auto; }
            .booking-card,.summary-card { padding:17px; }
            .summary-card { position:static; }
            .calendar-toolbar { align-items:flex-start; }
            .calendar-controls { width:100%; }
            .calendar-controls .btn { flex:1; }
            .calendar-view-switch { margin-left:auto; }
            .calendar-scroll { margin-right:-5px; }
            .calendar-slot { padding:5px 2px; }
            .calendar-slot strong { font-size:11px; }
            .calendar-slot small { font-size:10px; }
        }
    </style>
</head>

<body>

<header class="topbar">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-3">
        <a href="{{ route('home') }}" class="brand">
            <i class="bi bi-car-front-fill me-2"></i> UK Drive School
        </a>
        <div class="d-flex gap-2">
            <a href="{{ url('/student/dashboard') }}" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="btn btn-outline-light btn-sm" type="submit">
                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                </button>
            </form>
        </div>
    </div>
</header>

<main class="main-container">

    <div class="page-heading mb-4">
        <h2>Book Your Driving Lessons</h2>
        <p class="text-muted">Select an instructor and choose your preferred two-hour lesson slots.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('student.bookings.store') }}" method="POST" id="bookingForm">
        @csrf

        <div class="row">
            <div class="col-lg-8">

                <div class="booking-card">
                    <h5 class="section-title">
                        <i class="bi bi-person-check me-2"></i> Choose Your Instructor
                    </h5>

                    <label class="form-label" for="preferred_instructor_id">Instructor</label>
                    <select name="preferred_instructor_id" id="preferred_instructor_id" class="form-select">
                        <option value="">Any Available Instructor</option>
                        @foreach($instructors as $instructor)
                            <option value="{{ $instructor->id }}"
                                {{ old('preferred_instructor_id') == $instructor->id ? 'selected' : '' }}>
                                {{ $instructor->name }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">
                        Choose a particular instructor or allow the system to find any available instructor.
                    </small>
                </div>

                <div class="booking-card">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <h5 class="section-title mb-0">
                            <i class="bi bi-calendar-week me-2"></i> Booking Calendar
                        </h5>

                        <div class="calendar-view-switch">
                            <button type="button" id="weekViewButton" class="active">Week</button>
                            <button type="button" id="dayViewButton">Day</button>
                        </div>
                    </div>

                    <div class="calendar-toolbar">
                        <div class="calendar-controls">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="previousPeriod">
                                <i class="bi bi-chevron-left"></i> Previous
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="nextPeriod">
                                Next <i class="bi bi-chevron-right"></i>
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="todayButton">Today</button>
                            <button type="button" class="btn btn-primary btn-sm" id="nextAvailableButton">
                                <i class="bi bi-search me-1"></i> Next Available
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="calendarDate">Choose a date</label>
                        <input type="date" id="calendarDate" class="form-control" style="max-width:220px;">
                    </div>

                    <div class="calendar-range" id="calendarRange"></div>

                    <div class="small text-muted mb-3">
                        Each lesson is exactly two continuous hours. Start times are determined by each instructor's working schedule. Select one complete two-hour block.
                    </div>

                    <div class="legend">
                        <span class="legend-item">
                            <span class="legend-dot" style="background:#198754"></span> Available
                        </span>
                        <span class="legend-item">
                            <span class="legend-dot" style="background:#1769aa"></span> Paid – awaiting instructor
                        </span>
                        <span class="legend-item">
                            <span class="legend-dot" style="background:#dc3545"></span> Instructor approved
                        </span>
                        <span class="legend-item">
                            <span class="legend-dot" style="background:#7952b3"></span> Temporary reservation
                        </span>
                        <span class="legend-item">
                            <span class="legend-dot" style="background:#cbd2d9"></span> Unavailable
                        </span>
                    </div>

                    <div id="calendarMessage" class="alert alert-info">Loading calendar...</div>

                    <div class="calendar-scroll">
                        <table class="week-calendar">
                            <thead id="calendarHead"></thead>
                            <tbody id="calendarBody"></tbody>
                        </table>
                    </div>

                    <div class="small text-muted mt-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Calendar times are displayed in UK local time.
                    </div>
                </div>

                <div class="booking-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="section-title mb-0">
                            <i class="bi bi-check2-square me-2"></i> Selected Lessons
                        </h5>
                        <span class="badge bg-primary" id="sessionCount">0 Sessions</span>
                    </div>
                    <div id="selectedSessions">
                        <div class="empty-state">
                            <i class="bi bi-calendar-plus fs-2"></i>
                            <p class="mb-0 mt-2">No lessons selected yet.</p>
                            <small>Choose an available time from the calendar above.</small>
                        </div>
                    </div>
                </div>

                <div class="booking-card">
                    <h5 class="section-title">
                        <i class="bi bi-chat-left-text me-2"></i> Additional Information
                    </h5>
                    <label class="form-label" for="bookingNotes">Booking Notes (Optional)</label>
                    <textarea name="notes" id="bookingNotes" class="form-control" maxlength="2000"
                        placeholder="Anything else you would like us to know?">{{ old('notes') }}</textarea>
                </div>

                <div class="d-grid mb-4">
                    <button type="submit" class="btn btn-primary btn-lg" id="submitButton" disabled>
                        Continue to Payment <i class="bi bi-arrow-right ms-2"></i>
                    </button>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="summary-card">
                    <h5 class="section-title">
                        <i class="bi bi-receipt me-2"></i> Booking Summary
                    </h5>

                    <div class="price-line">
                        <span>Paid lessons so far</span>
                        <strong>{{ $paidLessonCount }}</strong>
                    </div>
                    <div class="price-line">
                        <span>Active reservations</span>
                        <strong>{{ $reservedLessonCount }}</strong>
                    </div>
                    <hr>
                    <div class="price-line">
                        <span>Selected lessons</span>
                        <strong id="summaryCount">0</strong>
                    </div>
                    <div class="price-line">
                        <span>Lesson duration</span>
                        <strong>2 hours each</strong>
                    </div>
                    <div class="price-line">
                        <span>Total lesson time</span>
                        <strong id="summaryDuration">0 hours</strong>
                    </div>
                    <hr>
                    <div class="price-line">
                        <span>Base lesson price</span>
                        <strong>£{{ number_format((float)$settings->two_hour_price_gbp, 2) }}</strong>
                    </div>
                    <div class="price-line">
                        <span>Loyalty discount</span>
                        <strong>{{ number_format((float)$settings->loyalty_discount_percent, 2) }}%</strong>
                    </div>
                    <div class="price-line">
                        <span>Estimated savings</span>
                        <strong class="text-success" id="estimatedSavings">£0.00</strong>
                    </div>
                    <hr>
                    <div class="text-muted small">Estimated Total</div>
                    <div class="total-price" id="totalPrice">£0.00</div>
                    <div class="small text-muted mt-2" id="loyaltyMessage">
                        Your first four paid lessons are charged at the full price. The configured loyalty discount applies from your fifth paid lesson.
                    </div>
                    <hr>
                    <div class="alert alert-info small mb-0">
                        <i class="bi bi-clock me-1"></i>
                        Your instructor's selected time is reserved immediately after booking.
                        Payment must be completed within <strong>12 hours</strong> or the reservation will be released.
                    </div>
                </div>
            </div>
        </div>
    </form>
</main>

<footer class="footer">&copy; {{ date('Y') }} UK Drive School. All rights reserved.</footer>

<script>
const availabilityUrl = @json(route('student.bookings.availability'));
const basePrice = Number(@json((float) $settings->two_hour_price_gbp));
const discountPercent = Number(@json((float) $settings->loyalty_discount_percent));
const paidLessonCount = Number(@json((int) $paidLessonCount));
const reservedLessonCount = Number(@json((int) $reservedLessonCount));

const calendarDate = document.getElementById('calendarDate');
const calendarHead = document.getElementById('calendarHead');
const calendarBody = document.getElementById('calendarBody');
const calendarMessage = document.getElementById('calendarMessage');
const instructorSelect = document.getElementById('preferred_instructor_id');
const selectedSessions = document.getElementById('selectedSessions');
const submitButton = document.getElementById('submitButton');

const selectedSlots = new Map();

let viewMode = 'week';
let requestNumber = 0;
let availabilityCache = new Map();

const FIRST_HOUR = 6;
const LAST_HOUR = 21;
const SLOT_MINUTES = 30;
const LESSON_MINUTES = 120;
const LESSON_ROWS = LESSON_MINUTES / SLOT_MINUTES;

function londonDateString(date = new Date()) {
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Europe/London',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    }).formatToParts(date);

    const values = {};
    parts.forEach(part => values[part.type] = part.value);

    return `${values.year}-${values.month}-${values.day}`;
}

function dateObject(dateStringValue) {
    const [year, month, day] = dateStringValue.split('-').map(Number);
    return new Date(Date.UTC(year, month - 1, day));
}

function dateString(date) {
    return [
        date.getUTCFullYear(),
        String(date.getUTCMonth() + 1).padStart(2, '0'),
        String(date.getUTCDate()).padStart(2, '0')
    ].join('-');
}

function addDays(dateStringValue, days) {
    const date = dateObject(dateStringValue);
    date.setUTCDate(date.getUTCDate() + days);
    return dateString(date);
}

function formatDate(value, options = {}) {
    const date = dateObject(value);

    const defaults = {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    };

    return new Intl.DateTimeFormat('en-GB', {
        ...(Object.keys(options).length === 0 ? defaults : options),
        timeZone: 'UTC'
    }).format(date);
}

function mondayOf(dateStringValue) {
    const date = dateObject(dateStringValue);
    const day = date.getUTCDay();

    date.setUTCDate(date.getUTCDate() - (day === 0 ? 6 : day - 1));

    return dateString(date);
}

function showMessage(message, type = 'info') {
    calendarMessage.className = `alert alert-${type}`;
    calendarMessage.textContent = message;
    calendarMessage.classList.remove('d-none');
}

function hideMessage() {
    calendarMessage.classList.add('d-none');
}

function timeToMinutes(value) {
    if (!value) return -1;

    const parts = value.split(':').map(Number);

    return parts[0] * 60 + parts[1];
}

function slotKey(slot) {
    return `${slot.date}|${slot.start_time}`;
}

function slotOverlapsSelected(slot) {
    const start = timeToMinutes(slot.start_time);
    const end = timeToMinutes(slot.end_time);

    for (const existing of selectedSlots.values()) {
        if (existing.date !== slot.date) continue;

        const existingStart = timeToMinutes(existing.start_time);
        const existingEnd = timeToMinutes(existing.end_time);

        if (start < existingEnd && end > existingStart) {
            return true;
        }
    }

    return false;
}

async function fetchDay(date, token) {
    const params = new URLSearchParams({ date });

    if (instructorSelect.value) {
        params.append('instructor_id', instructorSelect.value);
    }

    const response = await fetch(
        `${availabilityUrl}?${params.toString()}`,
        {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        }
    );

    if (!response.ok) {
        throw new Error('Unable to retrieve availability.');
    }

    const data = await response.json();

    if (token !== requestNumber) return [];

    return (data.slots || []).map(slot => ({
        ...slot,
        date
    }));
}

function slotStatusLabel(status, slot) {
    const labels = {
        available: `${slot.available_instructor_count ?? 0} instructor(s) available`,
        booked: 'Instructor approved',
        temporary_hold: 'Temporary reservation',
        awaiting_payment: 'Paid – awaiting instructor',
        unavailable: 'Unavailable'
    };

    return labels[status] || 'Unavailable';
}

function renderSlot(slot) {
    const isSelected = selectedSlots.has(slotKey(slot));
    const status = slot.status || 'unavailable';

    const button = document.createElement('button');
    button.type = 'button';
    button.className =
        `calendar-slot ${status}${isSelected ? ' selected' : ''}`;

    const time = document.createElement('strong');
    time.textContent = `${slot.start_time} – ${slot.end_time}`;

    const duration = document.createElement('span');
    duration.className = 'lesson-duration';
    duration.textContent = '2-HOUR LESSON';

    const statusText = document.createElement('small');
    statusText.textContent = isSelected
        ? 'Selected'
        : slotStatusLabel(status, slot);

    button.append(time, duration, statusText);
    button.title = `${slot.start_time} to ${slot.end_time} – complete two-hour lesson`;

    if (status !== 'available') {
        button.disabled = true;
    } else {
        button.addEventListener('click', () => toggleSlot(slot));
    }

    return button;
}

function createEmptyCell() {
    const cell = document.createElement('td');

    const empty = document.createElement('div');
    empty.className = 'empty-cell';
    empty.textContent = '—';

    cell.appendChild(empty);

    return cell;
}

function createCalendarCell(date, slotsByDate, minutes, rowIndex, coveredRows) {
    const slots = slotsByDate.get(date) || [];

    const matching = slots.filter(slot =>
        timeToMinutes(slot.start_time) === minutes
    );

    if (matching.length === 0) {
        if (coveredRows.has(`${date}|${rowIndex}`)) {
            return null;
        }

        return createEmptyCell();
    }

    /*
     * Each slot must be exactly two hours.
     * Its start must align with the 30-minute visual grid.
     * A single cell spans four rows.
     */
    const validSlots = matching.filter(slot => {
        const start = timeToMinutes(slot.start_time);
        const end = timeToMinutes(slot.end_time);

        return end - start === LESSON_MINUTES &&
            (start - FIRST_HOUR * 60) % SLOT_MINUTES === 0;
    });

    if (validSlots.length === 0) {
        return createEmptyCell();
    }

    const cell = document.createElement('td');
    cell.className = 'lesson-cell';
    cell.rowSpan = LESSON_ROWS;

    const slotContainer = document.createElement('div');
    slotContainer.style.height = '100%';
    slotContainer.style.minHeight = '216px';

    validSlots.forEach(slot => {
        slotContainer.appendChild(renderSlot(slot));

        for (let offset = 0; offset < LESSON_ROWS; offset++) {
            coveredRows.add(`${date}|${rowIndex + offset}`);
        }
    });

    cell.appendChild(slotContainer);

    return cell;
}

function renderCalendar(days, slotsByDate) {
    calendarHead.replaceChildren();
    calendarBody.replaceChildren();

    const headRow = document.createElement('tr');
    const timeHeading = document.createElement('th');

    timeHeading.textContent = 'Time';
    headRow.appendChild(timeHeading);

    days.forEach(date => {
        const heading = document.createElement('th');

        const dayName = document.createElement('span');
        dayName.className = 'day-name';
        dayName.textContent = formatDate(date, { weekday: 'short' });

        const dayNumber = document.createElement('span');
        dayNumber.className = 'day-number';
        dayNumber.textContent = formatDate(date, {
            day: 'numeric',
            month: 'short'
        });

        if (date === londonDateString()) {
            heading.classList.add('today-heading');
        }

        heading.append(dayName, dayNumber);
        headRow.appendChild(heading);
    });

    calendarHead.appendChild(headRow);

    const coveredRows = new Set();

    const firstMinutes = FIRST_HOUR * 60;
    const lastMinutes = LAST_HOUR * 60 + 30;

    const rowCount = ((lastMinutes - firstMinutes) / SLOT_MINUTES) + 1;

    for (let rowIndex = 0; rowIndex < rowCount; rowIndex++) {
        const minutes = firstMinutes + rowIndex * SLOT_MINUTES;
        const row = document.createElement('tr');

        const timeCell = document.createElement('th');
        const hour = Math.floor(minutes / 60);
        const minute = minutes % 60;
        const displayHour = hour % 12 || 12;
        const suffix = hour >= 12 ? 'pm' : 'am';

        timeCell.textContent =
            `${displayHour}:${String(minute).padStart(2, '0')}${suffix}`;

        row.appendChild(timeCell);

        days.forEach(date => {
            const cell = createCalendarCell(
                date,
                slotsByDate,
                minutes,
                rowIndex,
                coveredRows
            );

            if (cell) {
                row.appendChild(cell);
            }
        });

        calendarBody.appendChild(row);
    }
}

function updateRangeLabel(days) {
    if (viewMode === 'day') {
        document.getElementById('calendarRange').textContent =
            formatDate(days[0]);
    } else {
        document.getElementById('calendarRange').textContent =
            `${formatDate(days[0], { day: 'numeric', month: 'short' })} – ${formatDate(days[6])}`;
    }
}

async function loadAvailability() {
    const token = ++requestNumber;
    const anchor = calendarDate.value;

    if (!anchor) return;

    const start = viewMode === 'week' ? mondayOf(anchor) : anchor;

    const days = viewMode === 'week'
        ? Array.from({ length: 7 }, (_, index) => addDays(start, index))
        : [start];

    const cachedSlots = new Map();

    showMessage('Loading lesson availability...', 'info');

    calendarHead.replaceChildren();
    calendarBody.replaceChildren();

    updateRangeLabel(days);

    try {
        const results = await Promise.all(
            days.map(date => fetchDay(date, token))
        );

        if (token !== requestNumber) return;

        results.forEach((slots, index) => {
            cachedSlots.set(days[index], slots);
            availabilityCache.set(days[index], slots);
        });

        const allSlots = results.flat();

        if (allSlots.length === 0) {
            showMessage(
                'No lesson times are listed for this period. Try another date or instructor.',
                'warning'
            );
        } else {
            hideMessage();
        }

        renderCalendar(days, cachedSlots);
    } catch (error) {
        if (token !== requestNumber) return;

        showMessage(
            'We could not load the calendar. Please try again.',
            'danger'
        );
    }
}

function toggleSlot(slot) {
    const key = slotKey(slot);

    if (selectedSlots.has(key)) {
        selectedSlots.delete(key);
    } else {
        if (slotOverlapsSelected(slot)) {
            alert(
                'This lesson overlaps with another lesson you have selected. Please choose a different start time.'
            );
            return;
        }

        selectedSlots.set(key, slot);
    }

    renderSelectedSessions();
    updateSummary();
    renderCurrentCalendar();
}

function renderCurrentCalendar() {
    const anchor = calendarDate.value;

    if (!anchor) return;

    const start = viewMode === 'week' ? mondayOf(anchor) : anchor;

    const days = viewMode === 'week'
        ? Array.from({ length: 7 }, (_, index) => addDays(start, index))
        : [start];

    const slotsByDate = new Map();

    days.forEach(date => {
        slotsByDate.set(date, availabilityCache.get(date) || []);
    });

    renderCalendar(days, slotsByDate);
}

function renderSelectedSessions() {
    selectedSessions.replaceChildren();

    if (selectedSlots.size === 0) {
        const empty = document.createElement('div');

        empty.className = 'empty-state';

        const icon = document.createElement('i');
        icon.className = 'bi bi-calendar-plus fs-2';

        const paragraph = document.createElement('p');
        paragraph.className = 'mb-0 mt-2';
        paragraph.textContent = 'No lessons selected yet.';

        const small = document.createElement('small');
        small.textContent =
            'Choose an available time from the calendar above.';

        empty.append(icon, paragraph, small);
        selectedSessions.appendChild(empty);
        return;
    }

    let index = 0;

    selectedSlots.forEach((slot, key) => {
        const item = document.createElement('div');
        item.className = 'session-item';

        const heading = document.createElement('div');
        heading.className =
            'd-flex justify-content-between align-items-center gap-2';

        const details = document.createElement('div');

        const title = document.createElement('strong');
        title.textContent = `Lesson ${index + 1}`;

        const date = document.createElement('div');
        date.className = 'small text-muted mt-1';
        date.textContent = formatDate(slot.date);

        const time = document.createElement('div');
        time.className = 'small mt-1';
        time.textContent =
            `${slot.start_time} – ${slot.end_time} (2 hours)`;

        details.append(title, date, time);

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-sm btn-outline-danger';
        remove.innerHTML = '<i class="bi bi-trash"></i> Remove';

        remove.addEventListener('click', () => {
            selectedSlots.delete(key);

            renderSelectedSessions();
            updateSummary();
            renderCurrentCalendar();
        });

        heading.append(details, remove);
        item.appendChild(heading);

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = `sessions[${index}][starts_at]`;
        hidden.value = slot.starts_at;

        item.appendChild(hidden);
        selectedSessions.appendChild(item);

        index++;
    });
}

function updateSummary() {
    const count = selectedSlots.size;

    let total = 0;
    let savings = 0;
    let index = 0;

    selectedSlots.forEach(() => {
        const lessonNumber =
            paidLessonCount + reservedLessonCount + index + 1;

        const discounted = lessonNumber >= 5;

        const discount = discounted
            ? basePrice * discountPercent / 100
            : 0;

        savings += discount;
        total += basePrice - discount;

        index++;
    });

    document.getElementById('sessionCount').textContent =
        `${count} ${count === 1 ? 'Session' : 'Sessions'}`;

    document.getElementById('summaryCount').textContent = count;
    document.getElementById('summaryDuration').textContent =
        `${count * 2} hours`;

    document.getElementById('totalPrice').textContent =
        `£${total.toFixed(2)}`;

    document.getElementById('estimatedSavings').textContent =
        `£${savings.toFixed(2)}`;

    document.getElementById('loyaltyMessage').textContent = count === 0
        ? 'Your first four paid lessons are charged at the full price. The configured loyalty discount applies from your fifth paid lesson.'
        : 'This is an estimate. Final lesson prices and loyalty sequence are calculated and verified by the booking system.';

    submitButton.disabled = count === 0;
}

function navigatePeriod(direction) {
    const amount = viewMode === 'week' ? 7 : 1;

    calendarDate.value = addDays(
        calendarDate.value,
        amount * direction
    );

    loadAvailability();
}

async function findNextAvailable() {
    const button = document.getElementById('nextAvailableButton');
    const original = button.innerHTML;

    button.disabled = true;
    button.innerHTML =
        '<span class="spinner-border spinner-border-sm me-1"></span> Searching...';

    const token = ++requestNumber;
    const startDate = calendarDate.value || londonDateString();

    try {
        for (let offset = 0; offset < 42; offset++) {
            const date = addDays(startDate, offset);
            const slots = await fetchDay(date, token);

            if (token !== requestNumber) return;

            if (slots.some(slot => slot.status === 'available')) {
                calendarDate.value = date;
                await loadAvailability();
                return;
            }
        }

        if (token === requestNumber) {
            showMessage(
                'No available lesson times were found in the next 42 days. Please try another instructor or search again later.',
                'warning'
            );
        }
    } catch (error) {
        if (token === requestNumber) {
            showMessage(
                'Unable to search for the next available lesson. Please try again.',
                'danger'
            );
        }
    } finally {
        button.disabled = false;
        button.innerHTML = original;
    }
}

document.getElementById('previousPeriod')
    .addEventListener('click', () => navigatePeriod(-1));

document.getElementById('nextPeriod')
    .addEventListener('click', () => navigatePeriod(1));

document.getElementById('todayButton').addEventListener('click', () => {
    calendarDate.value = londonDateString();
    loadAvailability();
});

document.getElementById('nextAvailableButton')
    .addEventListener('click', findNextAvailable);

document.getElementById('weekViewButton').addEventListener('click', () => {
    viewMode = 'week';

    document.getElementById('weekViewButton').classList.add('active');
    document.getElementById('dayViewButton').classList.remove('active');

    loadAvailability();
});

document.getElementById('dayViewButton').addEventListener('click', () => {
    viewMode = 'day';

    document.getElementById('dayViewButton').classList.add('active');
    document.getElementById('weekViewButton').classList.remove('active');

    loadAvailability();
});

calendarDate.addEventListener('change', loadAvailability);

instructorSelect.addEventListener('change', () => {
    selectedSlots.clear();
    availabilityCache.clear();

    renderSelectedSessions();
    updateSummary();
    loadAvailability();
});

document.getElementById('bookingForm').addEventListener('submit', event => {
    if (selectedSlots.size === 0) {
        event.preventDefault();
        alert('Please select at least one available lesson time.');
        return;
    }

    submitButton.disabled = true;

    submitButton.innerHTML =
        '<span class="spinner-border spinner-border-sm me-2"></span>Creating booking...';
});

calendarDate.min = londonDateString();
calendarDate.value = londonDateString();

renderSelectedSessions();
updateSummary();
loadAvailability();
</script>

</body>
</html>
