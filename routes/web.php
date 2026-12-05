<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\CourseRegistrationController;
use App\Http\Controllers\CourseRegistrationRequestController;
use App\Http\Controllers\CourseSectionController;
use App\Http\Controllers\LecturerController;
use App\Http\Controllers\LecturerPortalController;
use App\Http\Controllers\SectionEnrollmentController;
use App\Http\Controllers\SectionGradeController;
use App\Http\Controllers\TeachingController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\SemesterRegistrationController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentCurriculumController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\SubjectController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Điều hướng trang chủ '/' dựa theo trạng thái đăng nhập và quyền
Route::get('/', function () {
    // Khách chưa đăng nhập: trang giới thiệu Cổng Đào tạo
    if (!Auth::check()) {
        $openSemester = \App\Models\Semester::publishedRegistration()->orderByDesc('start_date')->first();

        return view('landing', compact('openSemester'));
    }

    return redirect()->route(Auth::user()->dashboardRoute());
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

    Route::resource('lecturers', LecturerController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('course-sections', CourseSectionController::class)
        ->parameters(['course-sections' => 'courseSection'])->except(['destroy']);
    Route::patch('/course-sections/{courseSection}/cancel', [CourseSectionController::class, 'cancel'])->name('course-sections.cancel');

    Route::post('/course-sections/{courseSection}/enrollments', [SectionEnrollmentController::class, 'adminStore'])->name('section-enrollments.store');
    Route::post('/course-sections/{courseSection}/link-legacy', [SectionEnrollmentController::class, 'linkLegacy'])->name('section-enrollments.link-legacy');
    Route::patch('/section-enrollments/{registration}/approve', [SectionEnrollmentController::class, 'approve'])->name('section-enrollments.approve');
    Route::patch('/section-enrollments/{registration}/move', [SectionEnrollmentController::class, 'move'])->name('section-enrollments.move');
    Route::delete('/section-enrollments/{registration}', [SectionEnrollmentController::class, 'adminDestroy'])->name('section-enrollments.destroy');
    Route::patch('/course-sections/{courseSection}/grades/review', [SectionGradeController::class, 'review'])->name('section-grades.review');
    Route::patch('/course-sections/{courseSection}/grades/{registration}/correct', [SectionGradeController::class, 'correct'])->name('section-grades.correct');

    Route::resource('classrooms', ClassroomController::class)->except(['show']);
    Route::get('/students/export', [StudentController::class, 'export'])->name('students.export');
    Route::resource('students', StudentController::class)->except(['show']);
    Route::resource('subjects', SubjectController::class)->except(['show']);
    Route::resource('departments', DepartmentController::class)->except(['show']);

    // Quản lý học kỳ + mở/khóa đăng ký môn
    Route::resource('semesters', SemesterController::class)->except(['show']);
    Route::patch('/semesters/{semester}/toggle', [SemesterController::class, 'toggleRegistration'])->name('semesters.toggle');
    Route::get('/semesters/{semester}/registration', [SemesterRegistrationController::class, 'edit'])->name('semester-registration.edit');
    Route::patch('/semesters/{semester}/registration', [SemesterRegistrationController::class, 'updateMode'])->name('semester-registration.mode');
    Route::post('/semesters/{semester}/registration/periods', [SemesterRegistrationController::class, 'storePeriod'])->name('semester-registration.periods.store');
    Route::delete('/semesters/{semester}/registration/periods/{period}', [SemesterRegistrationController::class, 'destroyPeriod'])->name('semester-registration.periods.destroy');
    Route::put('/semesters/{semester}/registration/condition', [SemesterRegistrationController::class, 'updateCondition'])->name('semester-registration.condition');

    // Quản lý thông báo
    Route::resource('announcements', AnnouncementController::class)->except(['show']);

    // Quản lý đăng ký môn học (Admin)
    Route::get('/registrations', [CourseRegistrationController::class, 'adminIndex'])->name('admin.registrations.index');
    Route::post('/registrations', [CourseRegistrationController::class, 'adminStore'])->name('admin.registrations.store');
    Route::patch('/registrations/{registration}/status', [CourseRegistrationController::class, 'updateStatus'])->name('admin.registrations.status');
    Route::delete('/registrations/{registration}', [CourseRegistrationController::class, 'adminDestroy'])->name('admin.registrations.destroy');
    Route::get('/registration-requests', [CourseRegistrationRequestController::class, 'index'])->name('registration-requests.index');
    Route::patch('/registration-requests/{registrationRequest}', [CourseRegistrationRequestController::class, 'answer'])->name('registration-requests.answer');

    // Quản lý điểm danh (Admin)
    Route::resource('attendances', AttendanceController::class)->except(['show', 'edit']);

    // Quản lý điểm (Admin)
    Route::get('/grades/export', [GradeController::class, 'export'])->name('grades.export');
    Route::resource('grades', GradeController::class)->only(['index', 'create', 'store', 'destroy']);
});

Route::middleware(['auth', 'role:admin,lecturer'])->group(function () {
    Route::get('/course-sections/{courseSection}/attendance', [TeachingController::class, 'attendance'])->name('section-attendance.show');
    Route::put('/course-sections/{courseSection}/attendance', [TeachingController::class, 'saveAttendance'])->name('section-attendance.update');
    Route::get('/course-sections/{courseSection}/grades', [SectionGradeController::class, 'show'])->name('section-grades.show');
});

Route::middleware(['auth', 'role:lecturer'])->prefix('lecturer')->name('lecturer.')->group(function () {
    foreach ([
        'dashboard' => 'overview',
        'schedule' => 'schedule',
        'classes' => 'classes',
        'attendance' => 'attendance',
        'grades' => 'grades',
        'announcements' => 'announcements',
    ] as $path => $workspace) {
        Route::get('/'.$path, [LecturerPortalController::class, 'index'])->defaults('workspace', $workspace)->name($path);
    }

    Route::get('/course-sections/{courseSection}/roster', [LecturerPortalController::class, 'roster'])->name('sections.roster');
    Route::get('/course-sections/{courseSection}/announcements', [LecturerPortalController::class, 'announcements'])->name('sections.announcements');
    Route::post('/course-sections/{courseSection}/announcements', [TeachingController::class, 'announce'])->name('announcements.store');
    Route::put('/course-sections/{courseSection}/grades', [SectionGradeController::class, 'save'])->name('grades.save');
    Route::post('/course-sections/{courseSection}/grades/submit', [SectionGradeController::class, 'submit'])->name('grades.submit');
    Route::post('/course-sections/{courseSection}/grades/{registration}/request-correction', [SectionGradeController::class, 'requestCorrection'])->name('grades.request-correction');
});

// Nhóm Route dành riêng cho Sinh viên (Student)
Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentPortalController::class, 'dashboard'])->name('dashboard');
    Route::put('/profile', [StudentPortalController::class, 'updateProfile'])->name('profile.update');
    Route::get('/curriculum', StudentCurriculumController::class)->name('curriculum.index');

    Route::post('/course-sections/{courseSection}/enrollments', [SectionEnrollmentController::class, 'studentStore'])->name('sections.enroll');
    Route::delete('/section-enrollments/{registration}', [SectionEnrollmentController::class, 'studentDestroy'])->name('sections.withdraw');

    // Sinh viên đăng ký môn học
    Route::get('/registrations', [CourseRegistrationController::class, 'studentIndex'])->name('registrations.index');
    Route::post('/registrations', [CourseRegistrationController::class, 'studentStore'])->name('registrations.store');
    Route::delete('/registrations/{registration}', [CourseRegistrationController::class, 'studentDestroy'])->name('registrations.destroy');
    Route::post('/registrations/{semester}/requests', [CourseRegistrationRequestController::class, 'studentStore'])->name('registrations.support');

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
