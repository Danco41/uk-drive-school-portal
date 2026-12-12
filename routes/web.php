<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\InstructorAvailabilityController;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Admin\InstructorController;
use App\Http\Controllers\Admin\InstructorTimeOffController;
use App\Http\Controllers\Student\BookingController;
use App\Http\Controllers\Student\BookingHistoryController;
use App\Http\Controllers\Student\ProfileController;
use App\Http\Controllers\Student\NotificationController;
use App\Http\Controllers\Instructor\BookingController as InstructorBookingController;
use App\Http\Controllers\Instructor\WorkspaceController;

// Public homepage
Route::get('/', function () {
    return view('home');
})->name('home');

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.submit');

    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});

// Authenticated routes
Route::middleware('auth')->group(function () {

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Student dashboard
    Route::get('/student/dashboard', function () {
        abort_unless(auth()->user()->role === 'student', 403);
        return view('dashboard');
    })->name('student.dashboard');

    // Administrator dashboard
    Route::get('/admin/dashboard', function () {
    return view('dashboard');
    })->name('admin.dashboard');

    // Student management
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

    Route::put('/admin/students/{student}', function (Request $request, User $student) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(StudentController::class)->update($request, $student);
    })->name('admin.students.update');

    Route::delete('/admin/students/{student}', function (User $student) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(StudentController::class)->destroy($student);
    })->name('admin.students.destroy');

    // Instructor management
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

    Route::put('/admin/instructors/{instructor}', function (Request $request, User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorController::class)->update($request, $instructor);
    })->name('admin.instructors.update');

    Route::patch('/admin/instructors/{instructor}/status', function (User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorController::class)->toggleStatus($instructor);
    })->name('admin.instructors.toggle-status');

    Route::delete('/admin/instructors/{instructor}', function (User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorController::class)->destroy($instructor);
    })->name('admin.instructors.destroy');


    // Instructor Availability Management
    Route::get('/admin/instructors/{instructor}/availability', function (User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorAvailabilityController::class)->index($instructor);
    })->name('admin.instructors.availability.index');

    Route::get('/admin/instructors/{instructor}/availability/create', function (User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorAvailabilityController::class)->create($instructor);
    })->name('admin.instructors.availability.create');

    Route::post('/admin/instructors/{instructor}/availability', function (Request $request, User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorAvailabilityController::class)->store($request, $instructor);
    })->name('admin.instructors.availability.store');

    Route::get('/admin/instructors/{instructor}/availability/{availability}/edit', function (User $instructor, \App\Models\InstructorAvailability $availability) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorAvailabilityController::class)->edit($instructor, $availability);
    })->name('admin.instructors.availability.edit');

    Route::put('/admin/instructors/{instructor}/availability/{availability}', function (Request $request, User $instructor, \App\Models\InstructorAvailability $availability) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorAvailabilityController::class)->update($request, $instructor, $availability);
    })->name('admin.instructors.availability.update');

    Route::delete('/admin/instructors/{instructor}/availability/{availability}', function (User $instructor, \App\Models\InstructorAvailability $availability) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorAvailabilityController::class)->destroy($instructor, $availability);
    })->name('admin.instructors.availability.destroy');



    // Instructor Time-Off Management

    Route::get('/admin/instructors/{instructor}/time-off', function (User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorTimeOffController::class)->index($instructor);
    })->name('admin.instructors.time-off.index');

    Route::get('/admin/instructors/{instructor}/time-off/create', function (User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorTimeOffController::class)->create($instructor);
    })->name('admin.instructors.time-off.create');

    Route::post('/admin/instructors/{instructor}/time-off', function (Request $request, User $instructor) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorTimeOffController::class)->store($request, $instructor);
    })->name('admin.instructors.time-off.store');

    Route::get('/admin/instructors/{instructor}/time-off/{timeOff}/edit', function (User $instructor, \App\Models\InstructorTimeOff $timeOff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorTimeOffController::class)->edit($instructor, $timeOff);
    })->name('admin.instructors.time-off.edit');

    Route::put('/admin/instructors/{instructor}/time-off/{timeOff}', function (Request $request, User $instructor, \App\Models\InstructorTimeOff $timeOff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorTimeOffController::class)->update($request, $instructor, $timeOff);
    })->name('admin.instructors.time-off.update');

    Route::delete('/admin/instructors/{instructor}/time-off/{timeOff}', function (User $instructor, \App\Models\InstructorTimeOff $timeOff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(InstructorTimeOffController::class)->destroy($instructor, $timeOff);
    })->name('admin.instructors.time-off.destroy');




    // Staff Management
    Route::get('/admin/staff', function () {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\StaffController::class)->index(request());
    })->name('admin.staff.index');

    Route::get('/admin/staff/create', function () {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\StaffController::class)->create();
    })->name('admin.staff.create');

    Route::post('/admin/staff', function (\Illuminate\Http\Request $request) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\StaffController::class)->store($request);
    })->name('admin.staff.store');

    Route::get('/admin/staff/{staff}', function (\App\Models\User $staff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\StaffController::class)->show($staff);
    })->name('admin.staff.show');

    Route::get('/admin/staff/{staff}/edit', function (\App\Models\User $staff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\StaffController::class)->edit($staff);
    })->name('admin.staff.edit');

    Route::put('/admin/staff/{staff}', function (\Illuminate\Http\Request $request, \App\Models\User $staff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\StaffController::class)->update($request, $staff);
    })->name('admin.staff.update');

    Route::patch('/admin/staff/{staff}/status', function (\App\Models\User $staff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\StaffController::class)->toggleStatus($staff);
    })->name('admin.staff.status');

    Route::delete('/admin/staff/{staff}', function (\App\Models\User $staff) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\StaffController::class)->destroy($staff);
    })->name('admin.staff.destroy');


    // Instructor dashboard
    Route::get('/instructor/dashboard', function () {
        abort_unless(
            auth()->user()->role === 'instructor' && auth()->user()->is_active,
            403
        );

        return app(\App\Http\Controllers\Instructor\BookingController::class)
            ->index(request());
    })->name('instructor.dashboard');

        // Instructor Booking and Workspace Routes
    Route::middleware('role:instructor')
        ->prefix('instructor')
        ->name('instructor.')
        ->group(function () {

        // Assigned lessons
        Route::get('/bookings', [InstructorBookingController::class, 'index'])
            ->name('bookings.index');

        Route::patch('/bookings/{session}/approve', [InstructorBookingController::class, 'approve'])
            ->name('bookings.approve');

        Route::patch('/bookings/{session}/reject', [InstructorBookingController::class, 'reject'])
            ->name('bookings.reject');

        // Weekly availability
        Route::post('/availability', [WorkspaceController::class, 'storeAvailability'])
            ->name('availability.store');

        Route::put('/availability/{availability}', [WorkspaceController::class, 'updateAvailability'])
            ->name('availability.update');

        Route::delete('/availability/{availability}', [WorkspaceController::class, 'destroyAvailability'])
            ->name('availability.destroy');

        // Time off
        Route::post('/time-off', [WorkspaceController::class, 'storeTimeOff'])
            ->name('time-off.store');

        Route::put('/time-off/{timeOff}', [WorkspaceController::class, 'updateTimeOff'])
            ->name('time-off.update');

        Route::delete('/time-off/{timeOff}', [WorkspaceController::class, 'destroyTimeOff'])
            ->name('time-off.destroy');
    });


    // Customer service dashboard
    Route::get('/customer-service/dashboard', function () {
        abort_unless(auth()->user()->role === 'customer_service', 403);
        return view('dashboard');
    })->name('customer-service.dashboard');


    // Lesson Management
    Route::get('/admin/lessons', function () {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->index();
    })->name('admin.lessons.index');

    Route::get('/admin/lessons/create', function () {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->create();
    })->name('admin.lessons.create');

    Route::post('/admin/lessons', function (\Illuminate\Http\Request $request) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->store($request);
    })->name('admin.lessons.store');

    Route::get('/admin/lessons/{lesson}/edit', function (\App\Models\LessonType $lesson) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->edit($lesson);
    })->name('admin.lessons.edit');

    Route::put('/admin/lessons/{lesson}', function (\Illuminate\Http\Request $request, \App\Models\LessonType $lesson) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->update($request, $lesson);
    })->name('admin.lessons.update');

    Route::patch('/admin/lessons/{lesson}/status', function (\App\Models\LessonType $lesson) {
        abort_unless(in_array(auth()->user()->role, ['admin', 'super_admin']), 403);
        return app(\App\Http\Controllers\Admin\LessonTypeController::class)->toggleStatus($lesson);
    })->name('admin.lessons.status');


        // Student Booking Routes
    Route::middleware('role:student')
        ->prefix('student')
        ->name('student.')
        ->group(function () {

            Route::get('/bookings/create', [BookingController::class, 'create'])
                ->name('bookings.create');

            Route::post('/bookings', [BookingController::class, 'store'])
                ->name('bookings.store');

            Route::get('/bookings', [BookingHistoryController::class, 'index'])
                ->name('bookings.index');

            Route::get('/bookings/{booking}', [BookingHistoryController::class, 'show'])
                ->name('bookings.show');

            // Student Profile Routes
            Route::get('/profile', [ProfileController::class, 'edit'])
                ->name('profile.edit');

            Route::put('/profile', [ProfileController::class, 'update'])
                ->name('profile.update');

            Route::put('/profile/password', [ProfileController::class, 'changePassword'])
                ->name('profile.password');

            // Student Notification Routes
            Route::get('/notifications', [NotificationController::class, 'index'])
                ->name('notifications.index');

            Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
                ->name('notifications.read');

            Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
                ->name('notifications.read-all');

        });

});
