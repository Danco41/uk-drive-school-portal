<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

use App\Models\User;
use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\RescheduleRequest;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;

use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\InstructorController;
use App\Http\Controllers\Admin\InstructorAvailabilityController;
use App\Http\Controllers\Admin\InstructorTimeOffController;
use App\Http\Controllers\Admin\PaymentSettingController;
use App\Http\Controllers\Admin\LessonPricingController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\RescheduleFeeBandController;
use App\Http\Controllers\Admin\RescheduleVerificationController;

use App\Http\Controllers\Admin\BookingManagementController;

use App\Http\Controllers\Student\BookingController;
use App\Http\Controllers\Student\BookingHistoryController;
use App\Http\Controllers\Student\ProfileController;
use App\Http\Controllers\Student\NotificationController;
use App\Http\Controllers\Student\RescheduleController;

use App\Http\Controllers\Instructor\BookingController as InstructorBookingController;
use App\Http\Controllers\Instructor\WorkspaceController;
use App\Http\Controllers\ScheduleCalendarController;


// ======================================================
// PUBLIC HOMEPAGE
// ======================================================

Route::get('/', function () {

    if (auth()->check()) {
        $user = auth()->user();

        return match ($user->role) {
            'student' => redirect()->route('student.dashboard'),
            'admin', 'super_admin' => redirect()->route('admin.dashboard'),
            'instructor' => redirect()->route('instructor.dashboard'),
            'customer_service' => redirect()->route('customer-service.dashboard'),
            default => view('home'),
        };
    }

    return view('home');

})->name('home');


// ======================================================
// GUEST ROUTES
// ======================================================

Route::middleware('guest')->group(function () {

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])
        ->name('register');

    Route::post('/register', [RegisterController::class, 'register'])
        ->name('register.submit');

    Route::get('/login', [LoginController::class, 'showLoginForm'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'login'])
        ->name('login.submit');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotPasswordForm'])
        ->name('password.request');

    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetPasswordForm'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
        ->name('password.update');
});


// ======================================================
// AUTHENTICATED ROUTES
// ======================================================

Route::middleware(['auth', 'no-cache'])->group(function () {

    Route::post('/logout', [LoginController::class, 'logout'])
        ->name('logout');


    // ==================================================
    // DASHBOARDS
    // ==================================================

    Route::get('/student/dashboard', function () {
        abort_unless(auth()->user()->role === 'student', 403);

        return view('dashboard');
    })->name('student.dashboard');

    Route::get('/admin/dashboard', function () {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return view('dashboard');
    })->name('admin.dashboard');

    Route::get('/admin/calendar', [
        ScheduleCalendarController::class,
        'admin',
    ])->name('admin.calendar');


    Route::get('/instructor/dashboard', function () {
        abort_unless(
            auth()->user()->role === 'instructor' &&
            auth()->user()->is_active,
            403
        );

        return app(InstructorBookingController::class)->index(request());
    })->name('instructor.dashboard');

    Route::get('/customer-service/dashboard', function () {
        abort_unless(auth()->user()->role === 'customer_service', 403);

        return view('dashboard');
    })->name('customer-service.dashboard');


    // ==================================================
    // ADMIN PAYMENT SETTINGS
    // ==================================================

    Route::get('/admin/payments/settings', function () {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(PaymentSettingController::class)->index();
    })->name('admin.payments.settings');

    Route::put('/admin/payments/settings', function (Request $request) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(PaymentSettingController::class)->update($request);
    })->name('admin.payments.settings.update');



    // ==================================================
    // ADMIN LESSON PRICING AND LOYALTY SETTINGS
    // ==================================================

    Route::get('/admin/lesson-pricing', function () {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(LessonPricingController::class)->index(
            app(\App\Services\LessonPricingService::class)
        );
    })->name('admin.lesson-pricing.index');

    Route::put('/admin/lesson-pricing', function (Request $request) {
        abort_unless(
            auth()->user()->role === 'super_admin',
            403
        );

        return app(LessonPricingController::class)->update(
            $request,
            app(\App\Services\LessonPricingService::class)
        );
    })->name('admin.lesson-pricing.update');



        // ==================================================
    // ADMIN LESSON BOOKING MANAGEMENT
    // ==================================================

    Route::get('/admin/bookings', function (Request $request) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(BookingManagementController::class)->index($request);
    })->name('admin.bookings.index');

    Route::get('/admin/bookings/{booking}', function (Booking $booking) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(BookingManagementController::class)->show($booking);
    })->name('admin.bookings.show');

    // ==================================================
    // ADMIN BOOKING PAYMENT VERIFICATION
    // ==================================================

    Route::get('/admin/payments', function () {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(PaymentVerificationController::class)->index();
    })->name('admin.payments.index');

    Route::get('/admin/payments/{booking}', function (Booking $booking) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(PaymentVerificationController::class)->show(
            $booking,
            app(\App\Services\InstructorAvailabilityService::class)
        );
    })->name('admin.payments.show');

    Route::post('/admin/payments/{booking}/approve', function (
        Request $request,
        Booking $booking
    ) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(PaymentVerificationController::class)->approve(
            $request,
            $booking,
            app(\App\Services\InstructorAvailabilityService::class)
        );
    })->name('admin.payments.approve');

    Route::post('/admin/payments/{booking}/reject', function (
        Request $request,
        Booking $booking
    ) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(PaymentVerificationController::class)->reject(
            $request,
            $booking
        );
    })->name('admin.payments.reject');

    Route::post(
        '/admin/payments/{booking}/sessions/{session}/assign',
        function (
            Request $request,
            Booking $booking,
            BookingSession $session
        ) {
            abort_unless(
                in_array(auth()->user()->role, ['admin', 'super_admin']),
                403
            );

            return app(PaymentVerificationController::class)
                ->assignInstructor(
                    $request,
                    $booking,
                    $session,
                    app(\App\Services\InstructorAvailabilityService::class)
                );
        }
    )->name('admin.payments.assign-instructor');


    // ==================================================
    // ADMIN RESCHEDULING FEE BAND MANAGEMENT
    // ==================================================

    Route::get('/admin/reschedule-fee-bands', function () {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleFeeBandController::class)->index();
    })->name('admin.reschedule-fee-bands.index');

    Route::post('/admin/reschedule-fee-bands', function (Request $request) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleFeeBandController::class)->store($request);
    })->name('admin.reschedule-fee-bands.store');

    Route::put('/admin/reschedule-fee-bands/{band}', function (
        Request $request,
        \App\Models\RescheduleFeeBand $band
    ) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleFeeBandController::class)->update(
            $request,
            $band
        );
    })->name('admin.reschedule-fee-bands.update');

    Route::patch('/admin/reschedule-fee-bands/{band}/status', function (
        \App\Models\RescheduleFeeBand $band
    ) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleFeeBandController::class)->toggle($band);
    })->name('admin.reschedule-fee-bands.toggle');

    Route::delete('/admin/reschedule-fee-bands/{band}', function (
        \App\Models\RescheduleFeeBand $band
    ) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleFeeBandController::class)->destroy($band);
    })->name('admin.reschedule-fee-bands.destroy');


    // ==================================================
    // ADMIN RESCHEDULING REQUEST MANAGEMENT
    // ==================================================


    // View all rescheduling requests
    Route::get('/admin/reschedules', function (Request $request) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleVerificationController::class)->index(
            $request
        );
    })->name('admin.reschedules.index');


    // View a specific rescheduling request
    Route::get('/admin/reschedules/{reschedule}', function (
        RescheduleRequest $reschedule
    ) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleVerificationController::class)->show(
            $reschedule
        );
    })->name('admin.reschedules.show');


    // Verify rescheduling payment
    Route::post('/admin/reschedules/{reschedule}/verify-payment', function (
        Request $request,
        RescheduleRequest $reschedule
    ) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleVerificationController::class)->verifyPayment(
            $request,
            $reschedule
        );
    })->name('admin.reschedules.verify-payment');


    // Reject rescheduling payment
    Route::post('/admin/reschedules/{reschedule}/reject-payment', function (
        Request $request,
        RescheduleRequest $reschedule
    ) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleVerificationController::class)->rejectPayment(
            $request,
            $reschedule
        );
    })->name('admin.reschedules.reject-payment');


    // Approve rescheduling request
    Route::post('/admin/reschedules/{reschedule}/approve', function (
        Request $request,
        RescheduleRequest $reschedule
    ) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleVerificationController::class)->approve(
            $request,
            $reschedule,
            app(\App\Services\InstructorAvailabilityService::class)
        );
    })->name('admin.reschedules.approve');


    // Reject rescheduling request
    Route::post('/admin/reschedules/{reschedule}/reject', function (
        Request $request,
        RescheduleRequest $reschedule
    ) {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'super_admin']),
            403
        );

        return app(RescheduleVerificationController::class)->reject(
            $request,
            $reschedule
        );
    })->name('admin.reschedules.reject');


    // ==================================================
    // ADMIN STUDENT MANAGEMENT
    // ==================================================

    Route::get('/admin/students', function (Request $request) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(StudentController::class)->index($request);
    })->name('admin.students.index');

    Route::get('/admin/students/create', function () {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(StudentController::class)->create();
    })->name('admin.students.create');

    Route::post('/admin/students', function (Request $request) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(StudentController::class)->store($request);
    })->name('admin.students.store');

    Route::get('/admin/students/{student}', function (User $student) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(StudentController::class)->show($student);
    })->name('admin.students.show');

    Route::get('/admin/students/{student}/edit', function (User $student) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(StudentController::class)->edit($student);
    })->name('admin.students.edit');

    Route::put('/admin/students/{student}', function (
        Request $request,
        User $student
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(StudentController::class)->update($request, $student);
    })->name('admin.students.update');

    Route::delete('/admin/students/{student}', function (User $student) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(StudentController::class)->destroy($student);
    })->name('admin.students.destroy');


    // ==================================================
    // ADMIN INSTRUCTOR MANAGEMENT
    // ==================================================

    Route::get('/admin/instructors', function (Request $request) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorController::class)->index($request);
    })->name('admin.instructors.index');

    Route::get('/admin/instructors/create', function () {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorController::class)->create();
    })->name('admin.instructors.create');

    Route::post('/admin/instructors', function (Request $request) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorController::class)->store($request);
    })->name('admin.instructors.store');

    Route::get('/admin/instructors/{instructor}', function (User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorController::class)->show($instructor);
    })->name('admin.instructors.show');

    Route::get('/admin/instructors/{instructor}/edit', function (User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorController::class)->edit($instructor);
    })->name('admin.instructors.edit');

    Route::put('/admin/instructors/{instructor}', function (
        Request $request,
        User $instructor
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorController::class)->update($request, $instructor);
    })->name('admin.instructors.update');

    Route::patch('/admin/instructors/{instructor}/status', function (
        User $instructor
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorController::class)->toggleStatus($instructor);
    })->name('admin.instructors.toggle-status');

    Route::delete('/admin/instructors/{instructor}', function (User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorController::class)->destroy($instructor);
    })->name('admin.instructors.destroy');


    // ==================================================
    // ADMIN INSTRUCTOR AVAILABILITY MANAGEMENT
    // ==================================================

    Route::get('/admin/instructors/{instructor}/availability', function (
        User $instructor
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorAvailabilityController::class)->index($instructor);
    })->name('admin.instructors.availability.index');

    Route::get('/admin/instructors/{instructor}/availability/create', function (
        User $instructor
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorAvailabilityController::class)->create($instructor);
    })->name('admin.instructors.availability.create');

    Route::post('/admin/instructors/{instructor}/availability', function (
        Request $request,
        User $instructor
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorAvailabilityController::class)->store(
            $request,
            $instructor
        );
    })->name('admin.instructors.availability.store');

    Route::get('/admin/instructors/{instructor}/availability/{availability}/edit', function (
        User $instructor,
        \App\Models\InstructorAvailability $availability
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorAvailabilityController::class)->edit(
            $instructor,
            $availability
        );
    })->name('admin.instructors.availability.edit');

    Route::put('/admin/instructors/{instructor}/availability/{availability}', function (
        Request $request,
        User $instructor,
        \App\Models\InstructorAvailability $availability
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorAvailabilityController::class)->update(
            $request,
            $instructor,
            $availability
        );
    })->name('admin.instructors.availability.update');

    Route::delete('/admin/instructors/{instructor}/availability/{availability}', function (
        User $instructor,
        \App\Models\InstructorAvailability $availability
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorAvailabilityController::class)->destroy(
            $instructor,
            $availability
        );
    })->name('admin.instructors.availability.destroy');


    // ==================================================
    // ADMIN INSTRUCTOR TIME-OFF MANAGEMENT
    // ==================================================

    Route::get('/admin/instructors/{instructor}/time-off', function (
        User $instructor
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorTimeOffController::class)->index($instructor);
    })->name('admin.instructors.time-off.index');

    Route::get('/admin/instructors/{instructor}/time-off/create', function (
        User $instructor
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorTimeOffController::class)->create($instructor);
    })->name('admin.instructors.time-off.create');

    Route::post('/admin/instructors/{instructor}/time-off', function (
        Request $request,
        User $instructor
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorTimeOffController::class)->store(
            $request,
            $instructor
        );
    })->name('admin.instructors.time-off.store');

    Route::get('/admin/instructors/{instructor}/time-off/{timeOff}/edit', function (
        User $instructor,
        \App\Models\InstructorTimeOff $timeOff
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorTimeOffController::class)->edit(
            $instructor,
            $timeOff
        );
    })->name('admin.instructors.time-off.edit');

    Route::put('/admin/instructors/{instructor}/time-off/{timeOff}', function (
        Request $request,
        User $instructor,
        \App\Models\InstructorTimeOff $timeOff
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorTimeOffController::class)->update(
            $request,
            $instructor,
            $timeOff
        );
    })->name('admin.instructors.time-off.update');

    Route::delete('/admin/instructors/{instructor}/time-off/{timeOff}', function (
        User $instructor,
        \App\Models\InstructorTimeOff $timeOff
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(InstructorTimeOffController::class)->destroy(
            $instructor,
            $timeOff
        );
    })->name('admin.instructors.time-off.destroy');


    // ==================================================
    // ADMIN STAFF MANAGEMENT
    // ==================================================

    Route::get('/admin/staff', function () {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\StaffController::class)->index(request());
    })->name('admin.staff.index');

    Route::get('/admin/staff/create', function () {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\StaffController::class)->create();
    })->name('admin.staff.create');

    Route::post('/admin/staff', function (Request $request) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\StaffController::class)->store($request);
    })->name('admin.staff.store');

    Route::get('/admin/staff/{staff}', function (User $staff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\StaffController::class)->show($staff);
    })->name('admin.staff.show');

    Route::get('/admin/staff/{staff}/edit', function (User $staff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\StaffController::class)->edit($staff);
    })->name('admin.staff.edit');

    Route::put('/admin/staff/{staff}', function (
        Request $request,
        User $staff
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\StaffController::class)->update(
            $request,
            $staff
        );
    })->name('admin.staff.update');

    Route::patch('/admin/staff/{staff}/status', function (User $staff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\StaffController::class)->toggleStatus($staff);
    })->name('admin.staff.status');

    Route::delete('/admin/staff/{staff}', function (User $staff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\StaffController::class)->destroy($staff);
    })->name('admin.staff.destroy');


    // ==================================================
    // INSTRUCTOR BOOKING AND WORKSPACE ROUTES
    // ==================================================

    Route::middleware('role:instructor')
        ->prefix('instructor')
        ->name('instructor.')
        ->group(function () {

            Route::get('/calendar', [
                ScheduleCalendarController::class,
                'instructor',
            ])->name('calendar');

            Route::get('/bookings', [InstructorBookingController::class, 'index'])
                ->name('bookings.index');

            Route::patch('/bookings/{session}/approve', [InstructorBookingController::class, 'approve'])
                ->name('bookings.approve');

            Route::patch('/bookings/{session}/reject', [InstructorBookingController::class, 'reject'])
                ->name('bookings.reject');

            Route::post('/availability', [WorkspaceController::class, 'storeAvailability'])
                ->name('availability.store');

            Route::put('/availability/{availability}', [WorkspaceController::class, 'updateAvailability'])
                ->name('availability.update');

            Route::delete('/availability/{availability}', [WorkspaceController::class, 'destroyAvailability'])
                ->name('availability.destroy');

            Route::post('/time-off', [WorkspaceController::class, 'storeTimeOff'])
                ->name('time-off.store');

            Route::put('/time-off/{timeOff}', [WorkspaceController::class, 'updateTimeOff'])
                ->name('time-off.update');

            Route::delete('/time-off/{timeOff}', [WorkspaceController::class, 'destroyTimeOff'])
                ->name('time-off.destroy');
        });


    // ==================================================
    // ADMIN LESSON MANAGEMENT
    // ==================================================

    Route::get('/admin/lessons', function () {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->index();
    })->name('admin.lessons.index');

    Route::get('/admin/lessons/create', function () {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->create();
    })->name('admin.lessons.create');

    Route::post('/admin/lessons', function (Request $request) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->store($request);
    })->name('admin.lessons.store');

    Route::get('/admin/lessons/{lesson}/edit', function (
        \App\Models\LessonType $lesson
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->edit($lesson);
    })->name('admin.lessons.edit');

    Route::put('/admin/lessons/{lesson}', function (
        Request $request,
        \App\Models\LessonType $lesson
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->update(
            $request,
            $lesson
        );
    })->name('admin.lessons.update');

    Route::patch('/admin/lessons/{lesson}/status', function (
        \App\Models\LessonType $lesson
    ) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);

        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->toggleStatus($lesson);
    })->name('admin.lessons.status');


    // ==================================================
    // STUDENT ROUTES
    // ==================================================

    Route::middleware('role:student')
        ->prefix('student')
        ->name('student.')
        ->group(function () {

            // Booking
            Route::get('/bookings/create', [BookingController::class, 'create'])
                ->name('bookings.create');

            Route::post('/bookings', [BookingController::class, 'store'])
                ->name('bookings.store');

            Route::get('/bookings/availability', [BookingController::class, 'availability'])
                ->name('bookings.availability');

            Route::get('/bookings/{booking}/payment', [BookingController::class, 'payment'])
                ->name('bookings.payment');

            Route::get('/bookings', [BookingHistoryController::class, 'index'])
                ->name('bookings.index');

            Route::get('/bookings/{booking}', [BookingHistoryController::class, 'show'])
                ->name('bookings.show');






            // Lesson Rescheduling
            Route::get('/reschedules/{session}/create', [RescheduleController::class, 'create'])
                ->name('reschedules.create');

            Route::post('/reschedules/{session}', [RescheduleController::class, 'store'])
                ->name('reschedules.store');

            Route::get('/reschedules/{reschedule}/payment', [RescheduleController::class, 'payment'])
                ->name('reschedules.payment');


            // Student Profile
            Route::get('/profile', [ProfileController::class, 'edit'])
                ->name('profile.edit');

            Route::put('/profile', [ProfileController::class, 'update'])
                ->name('profile.update');

            Route::put('/profile/password', [ProfileController::class, 'changePassword'])
                ->name('profile.password');


            // Student Notifications
            Route::get('/notifications', [NotificationController::class, 'index'])
                ->name('notifications.index');

            Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
                ->name('notifications.read');

            Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
                ->name('notifications.read-all');
        });

});
