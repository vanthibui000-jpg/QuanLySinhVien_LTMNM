<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\CourseRegistrationController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\SubjectController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Điều hướng trang chủ '/' dựa theo trạng thái đăng nhập và quyền
Route::get('/', function () {
    // Khách chưa đăng nhập: trang giới thiệu Cổng Đào tạo
    if (!Auth::check()) {
        $openSemester = \App\Models\Semester::open()->orderByDesc('start_date')->first();

        return view('landing', compact('openSemester'));
    }

    return Auth::user()->role === 'admin'
        ? redirect()->route('admin.dashboard')
        : redirect()->route('student.dashboard');
})->name('home');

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
    Route::get('/students/export', [StudentController::class, 'export'])->name('students.export');
    Route::resource('students', StudentController::class)->except(['show']);
    Route::resource('subjects', SubjectController::class)->except(['show']);
    Route::resource('departments', DepartmentController::class)->except(['show']);

    // Quản lý học kỳ + mở/khóa đăng ký môn
    Route::resource('semesters', SemesterController::class)->except(['show']);
    Route::patch('/semesters/{semester}/toggle', [SemesterController::class, 'toggleRegistration'])->name('semesters.toggle');

    // Quản lý thông báo
    Route::resource('announcements', AnnouncementController::class)->except(['show']);

    // Quản lý đăng ký môn học (Admin)
    Route::get('/registrations', [CourseRegistrationController::class, 'adminIndex'])->name('admin.registrations.index');
    Route::post('/registrations', [CourseRegistrationController::class, 'adminStore'])->name('admin.registrations.store');
    Route::patch('/registrations/{registration}/status', [CourseRegistrationController::class, 'updateStatus'])->name('admin.registrations.status');
    Route::delete('/registrations/{registration}', [CourseRegistrationController::class, 'adminDestroy'])->name('admin.registrations.destroy');

    // Quản lý điểm danh (Admin)
    Route::resource('attendances', AttendanceController::class)->except(['show', 'edit']);

    // Quản lý điểm (Admin)
    Route::get('/grades/export', [GradeController::class, 'export'])->name('grades.export');
    Route::resource('grades', GradeController::class)->only(['index', 'create', 'store', 'destroy']);
});

// Nhóm Route dành riêng cho Sinh viên (Student)
Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentPortalController::class, 'dashboard'])->name('dashboard');
    Route::put('/profile', [StudentPortalController::class, 'updateProfile'])->name('profile.update');

    // Sinh viên đăng ký môn học
    Route::get('/registrations', [CourseRegistrationController::class, 'studentIndex'])->name('registrations.index');
    Route::post('/registrations', [CourseRegistrationController::class, 'studentStore'])->name('registrations.store');
    Route::delete('/registrations/{registration}', [CourseRegistrationController::class, 'studentDestroy'])->name('registrations.destroy');

    // Sinh viên xem lịch học / thời khóa biểu theo tuần
    Route::get('/schedule', [StudentPortalController::class, 'schedule'])->name('schedule.index');

    // Sinh viên tra cứu điểm danh
    Route::get('/attendances', [StudentPortalController::class, 'attendances'])->name('attendances.index');

    // Sinh viên xem bảng điểm
    Route::get('/grades', [StudentPortalController::class, 'grades'])->name('grades.index');
    Route::get('/grades/export', [StudentPortalController::class, 'exportGrades'])->name('grades.export');

    // Sinh viên xem thông báo
    Route::get('/announcements', [StudentPortalController::class, 'announcements'])->name('announcements.index');
});
