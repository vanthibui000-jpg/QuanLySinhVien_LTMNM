<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\CourseRegistration;
use App\Models\CourseSection;
use App\Models\Student;
use App\Models\Subject;

class AdminDashboardController extends Controller
{
    /**
     * Hiển thị Bảng điều khiển Quản trị viên (Admin Dashboard)
     * với toàn bộ số liệu thực tế từ Database thông qua Eloquent ORM.
     */
    public function index()
    {
        // 1. Thống kê tổng quan 4 chỉ số KPI chính
        $totalStudents = Student::count();
        $totalClassrooms = Classroom::count();
        $totalSubjects = Subject::count();
        $pendingRegistrations = CourseRegistration::where('status', 'pending')->count();
        $approvedRegistrations = CourseRegistration::where('status', 'approved')->count();
        $pendingGradebooks = CourseSection::where('grade_status', 'review')->count();

        // 2. Thống kê điểm danh toàn trường (Có mặt, Đi muộn, Vắng mặt & Tỷ lệ chuyên cần)
        $presentCount = Attendance::where('status', 'present')->count();
        $lateCount = Attendance::where('status', 'late')->count();
        $absentCount = Attendance::where('status', 'absent')->count();
        $totalAttendances = $presentCount + $lateCount + $absentCount;

        $attendanceRate = $totalAttendances > 0
            ? round((($presentCount + $lateCount) / $totalAttendances) * 100, 1)
            : 100;

        // 3. Dữ liệu biểu đồ số lượng sinh viên theo từng lớp học (Eager count)
        $classroomsData = Classroom::withCount('students')
            ->orderBy('class_code')
            ->get();

        $chartClassLabels = $classroomsData->pluck('class_code')->values();
        $chartClassCounts = $classroomsData->pluck('students_count')->values();

        // 4. Danh sách đăng ký môn học mới nhất (Eager loading tránh N+1)
        $recentRegistrations = CourseRegistration::with(['student.user', 'student.classroom', 'subject', 'courseSection'])
            ->latest('id')
            ->take(5)
            ->get();

        // 5. Danh sách hoạt động điểm danh gần đây (Eager loading tránh N+1)
        $recentAttendances = Attendance::with(['student.user', 'subject'])
            ->latest('date')
            ->latest('id')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalStudents',
            'totalClassrooms',
            'totalSubjects',
            'pendingRegistrations',
            'pendingGradebooks',
            'approvedRegistrations',
            'presentCount',
            'lateCount',
            'absentCount',
            'totalAttendances',
            'attendanceRate',
            'chartClassLabels',
            'chartClassCounts',
            'recentRegistrations',
            'recentAttendances'
        ));
    }
}
