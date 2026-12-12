<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Driving Lesson | UK Drive School</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
            color: #263445;
        }

        .topbar {
            background: #102a43;
            padding: 18px 0;
            color: white;
        }

        .brand {
            font-size: 21px;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }

        .main-container {
            max-width: 1050px;
            margin: 40px auto;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h2 {
            font-weight: 700;
            color: #102a43;
        }

        .booking-card, .summary-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,.05);
            margin-bottom: 22px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #102a43;
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 600;
            font-size: 14px;
        }

        .form-control, .form-select {
            min-height: 46px;
            border-radius: 7px;
        }

        textarea.form-control {
            min-height: 75px;
        }

        .session-card {
            border: 1px solid #dce4ed;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 18px;
            background: #fbfdff;
        }

        .session-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .session-number {
            font-weight: 700;
            color: #1769aa;
        }

        .btn-primary {
            background: #1769aa;
            border-color: #1769aa;
        }

        .btn-primary:hover {
            background: #10558d;
        }

        .summary-card {
            position: sticky;
            top: 20px;
        }

        .total-price {
            font-size: 30px;
            font-weight: 700;
            color: #1769aa;
        }

        .price-line {
            display: flex;
            justify-content: space-between;
            margin: 12px 0;
        }

        .footer {
            text-align: center;
            padding: 25px;
            color: #718096;
            font-size: 13px;
        }

        @media(max-width: 768px) {
            .main-container {
                margin: 20px auto;
                padding: 0 12px;
            }

            .booking-card, .summary-card {
                padding: 18px;
            }

            .summary-card {
                position: static;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="{{ route('home') }}" class="brand">
            <i class="bi bi-car-front-fill me-2"></i> UK Drive School
        </a>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="btn btn-outline-light btn-sm" type="submit">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </button>
        </form>

        <div class="mb-3">
            <a href="{{ url('/student/dashboard') }}"
            class="btn btn-outline-primary">
                &larr; Back to Dashboard
            </a>
</div>
    </div>
</header>

<main class="main-container">

    <div class="page-heading">
        <h2>Book Your Driving Lessons</h2>
        <p class="text-muted mb-0">
            Choose your lesson type, preferred instructor and suitable schedule.
        </p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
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
                        <i class="bi bi-person-check me-2"></i>
                        Instructor Preference
                    </h5>

                    <label class="form-label" for="preferred_instructor_id">
                        Select Instructor
                    </label>

                    <select name="preferred_instructor_id"
                            id="preferred_instructor_id"
                            class="form-select">

                        <option value="">Any Available Instructor</option>

                        @foreach($instructors as $instructor)
                            <option value="{{ $instructor->id }}"
                                {{ old('preferred_instructor_id') == $instructor->id ? 'selected' : '' }}>
                                {{ $instructor->name }}
                            </option>
                        @endforeach

                    </select>

                    <small class="text-muted">
                        Selecting an instructor expresses your preference.
                        Availability must still be confirmed.
                    </small>

                </div>

                <div class="booking-card">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="section-title mb-0">
                            <i class="bi bi-calendar-check me-2"></i>
                            Lesson Sessions
                        </h5>

                        <span class="badge bg-primary" id="sessionCount">1 Session</span>
                    </div>

                    <div id="sessionsContainer">

                        <div class="session-card" data-session="0">

                            <div class="session-heading">
                                <span class="session-number">Session 1</span>
                            </div>

                            <div class="row g-3">

                                <div class="col-12">
                                    <label class="form-label">Lesson Type</label>

                                    <select name="sessions[0][lesson_type_id]"
                                            class="form-select lesson-select"
                                            required>

                                        <option value="">Select a lesson</option>

                                        @foreach($lessons as $lesson)
                                            <option value="{{ $lesson->id }}"
                                                    data-price="{{ $lesson->price_gbp }}"
                                                    data-duration="{{ $lesson->duration_minutes }}">
                                                {{ $lesson->name }}
                                                — £{{ number_format((float)$lesson->price_gbp, 2) }}
                                                ({{ $lesson->duration_minutes }} minutes)
                                            </option>
                                        @endforeach

                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Lesson Date & Start Time</label>

                                    <input type="datetime-local"
                                           name="sessions[0][starts_at]"
                                           class="form-control"
                                           min="{{ now()->addMinutes(15)->format('Y-m-d\TH:i') }}"
                                           required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Estimated Duration</label>

                                    <input type="text"
                                           class="form-control duration-display"
                                           value="Select a lesson"
                                           readonly>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Session Notes (Optional)</label>

                                    <textarea name="sessions[0][student_notes]"
                                              class="form-control"
                                              maxlength="1000"
                                              placeholder="Any special instructions for your instructor?"></textarea>
                                </div>

                            </div>

                        </div>

                    </div>

                    <button type="button" class="btn btn-outline-primary" id="addSession">
                        <i class="bi bi-plus-circle me-1"></i>
                        Add Another Session
                    </button>

                    <p class="text-muted small mt-3 mb-0">
                        You can book up to 10 sessions in one booking.
                    </p>

                </div>

                <div class="booking-card">

                    <h5 class="section-title">
                        <i class="bi bi-chat-left-text me-2"></i>
                        Additional Information
                    </h5>

                    <label class="form-label">Booking Notes (Optional)</label>

                    <textarea name="notes"
                              class="form-control"
                              maxlength="2000"
                              placeholder="Anything else you would like us to know?">{{ old('notes') }}</textarea>

                </div>

                <div class="d-grid mb-4">
                    <button type="submit" class="btn btn-primary btn-lg" id="submitButton">
                        Continue to Booking
                        <i class="bi bi-arrow-right ms-2"></i>
                    </button>
                </div>

            </div>

            <div class="col-lg-4">

                <div class="summary-card">

                    <h5 class="section-title">
                        <i class="bi bi-receipt me-2"></i>
                        Booking Summary
                    </h5>

                    <div class="price-line">
                        <span>Number of sessions</span>
                        <strong id="summaryCount">1</strong>
                    </div>

                    <div class="price-line">
                        <span>Estimated duration</span>
                        <strong id="summaryDuration">0 mins</strong>
                    </div>

                    <hr>

                    <div class="text-muted small">Estimated Total</div>

                    <div class="total-price" id="totalPrice">£0.00</div>

                    <hr>

                    <p class="small text-muted">
                        Your booking will be checked against instructor
                        schedules and availability before it is confirmed.
                    </p>

                    <div class="alert alert-info small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        After booking creation, payment will be required
                        within the 15-minute reservation window.
                    </div>

                </div>

            </div>

        </div>

    </form>

</main>

<footer class="footer">
    &copy; {{ date('Y') }} UK Drive School. All rights reserved.
</footer>

<script>
    const container = document.getElementById('sessionsContainer');
    const addButton = document.getElementById('addSession');

    let sessionIndex = 1;

    function updateSummary() {
        let total = 0;
        let duration = 0;
        let count = container.querySelectorAll('.session-card').length;

        container.querySelectorAll('.session-card').forEach(card => {
            const select = card.querySelector('.lesson-select');
            const option = select.options[select.selectedIndex];

            if (option && option.dataset.price) {
                total += Number(option.dataset.price);
                duration += Number(option.dataset.duration);

                card.querySelector('.duration-display').value =
                    option.dataset.duration + ' minutes';
            } else {
                card.querySelector('.duration-display').value =
                    'Select a lesson';
            }
        });

        document.getElementById('totalPrice').textContent =
            '£' + total.toFixed(2);

        document.getElementById('summaryCount').textContent = count;

        document.getElementById('summaryDuration').textContent =
            duration + ' mins';

        document.getElementById('sessionCount').textContent =
            count + (count === 1 ? ' Session' : ' Sessions');
    }

    function addSession() {
        const count = container.querySelectorAll('.session-card').length;

        if (count >= 10) {
            alert('You can book a maximum of 10 sessions at a time.');
            return;
        }

        const index = sessionIndex++;

        const card = document.createElement('div');
        card.className = 'session-card';
        card.dataset.session = index;

        card.innerHTML = `
            <div class="session-heading">
                <span class="session-number">Session ${count + 1}</span>

                <button type="button"
                        class="btn btn-sm btn-outline-danger remove-session">
                    <i class="bi bi-trash"></i> Remove
                </button>
            </div>

            <div class="row g-3">

                <div class="col-12">
                    <label class="form-label">Lesson Type</label>

                    <select name="sessions[${index}][lesson_type_id]"
                            class="form-select lesson-select"
                            required>

                        ${document.querySelector('.lesson-select').innerHTML}
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Lesson Date & Start Time</label>

                    <input type="datetime-local"
                           name="sessions[${index}][starts_at]"
                           class="form-control"
                           min="${getMinimumDateTime()}"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Estimated Duration</label>

                    <input type="text"
                           class="form-control duration-display"
                           value="Select a lesson"
                           readonly>
                </div>

                <div class="col-12">
                    <label class="form-label">Session Notes (Optional)</label>

                    <textarea name="sessions[${index}][student_notes]"
                              class="form-control"
                              maxlength="1000"
                              placeholder="Any special instructions?"></textarea>
                </div>

            </div>
        `;

        container.appendChild(card);
        updateSessionNumbers();
        updateSummary();
    }

    function getMinimumDateTime() {
        const date = new Date(Date.now() + 15 * 60000);
        const offset = date.getTimezoneOffset();
        return new Date(date.getTime() - offset * 60000)
            .toISOString()
            .slice(0, 16);
    }

    function updateSessionNumbers() {
        container.querySelectorAll('.session-card').forEach((card, index) => {
            card.querySelector('.session-number').textContent =
                'Session ' + (index + 1);
        });
    }

    addButton.addEventListener('click', addSession);

    container.addEventListener('change', function(event) {
        if (event.target.classList.contains('lesson-select')) {
            updateSummary();
        }
    });

    container.addEventListener('click', function(event) {
        const button = event.target.closest('.remove-session');

        if (button) {
            button.closest('.session-card').remove();
            updateSessionNumbers();
            updateSummary();
        }
    });

    document.getElementById('bookingForm').addEventListener('submit', function() {
        const button = document.getElementById('submitButton');
        button.disabled = true;
        button.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
    });

    updateSummary();
</script>

</body>
</html>
