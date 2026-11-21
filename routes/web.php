<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\CourseRegistrationController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\SubjectController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Điều hướng trang chủ '/' dựa theo trạng thái đăng nhập và quyền
Route::get('/', function () {
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    return Auth::user()->role === 'admin'
        ? redirect()->route('admin.dashboard')
        : redirect()->route('student.dashboard');
});

// Nhóm Route dành cho khách chưa đăng nhập (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

// Route Đăng xuất (yêu cầu đã đăng nhập)
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Nhóm Route dành riêng cho Quản trị viên (Admin)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    Route::resource('classrooms', ClassroomController::class)->except(['show']);
    Route::resource('students', StudentController::class)->except(['show']);
    Route::resource('subjects', SubjectController::class)->except(['show']);

    // Quản lý đăng ký môn học (Admin)
    Route::get('/registrations', [CourseRegistrationController::class, 'adminIndex'])->name('admin.registrations.index');
    Route::post('/registrations', [CourseRegistrationController::class, 'adminStore'])->name('admin.registrations.store');
    Route::patch('/registrations/{registration}/status', [CourseRegistrationController::class, 'updateStatus'])->name('admin.registrations.status');
    Route::delete('/registrations/{registration}', [CourseRegistrationController::class, 'adminDestroy'])->name('admin.registrations.destroy');

    // Quản lý điểm danh (Admin)
    Route::resource('attendances', AttendanceController::class)->except(['show', 'edit']);
});

// Nhóm Route dành riêng cho Sinh viên (Student)
Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentPortalController::class, 'dashboard'])->name('dashboard');
    Route::put('/profile', [StudentPortalController::class, 'updateProfile'])->name('profile.update');

    // Sinh viên đăng ký môn học
    Route::get('/registrations', [CourseRegistrationController::class, 'studentIndex'])->name('registrations.index');
    Route::post('/registrations', [CourseRegistrationController::class, 'studentStore'])->name('registrations.store');
    Route::delete('/registrations/{registration}', [CourseRegistrationController::class, 'studentDestroy'])->name('registrations.destroy');

    // Sinh viên tra cứu điểm danh
    Route::get('/attendances', [StudentPortalController::class, 'attendances'])->name('attendances.index');
});
