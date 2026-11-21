<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StudentPortalController extends Controller
{
    /**
     * 1. Trang tổng quan (Dashboard) của Sinh viên:
     * Hiển thị hồ sơ cá nhân, lớp học và thống kê kết quả đăng ký môn / điểm danh.
     */
    public function dashboard()
    {
        $user = Auth::user()->load([
            'student.classroom',
            'student.courseRegistrations.subject',
            'student.attendances.subject',
        ]);

        $student = $user->student;

        $totalAttendances = $student ? $student->attendances->count() : 0;
        $presentCount = $student ? $student->attendances->where('status', 'present')->count() : 0;
        $lateCount = $student ? $student->attendances->where('status', 'late')->count() : 0;
        $absentCount = $student ? $student->attendances->where('status', 'absent')->count() : 0;

        // Tỷ lệ chuyên cần (%) = (Số buổi Có mặt + Đi muộn) / Tổng số buổi điểm danh
        $attendanceRate = $totalAttendances > 0
            ? round((($presentCount + $lateCount) / $totalAttendances) * 100, 1)
            : 100;

        $stats = [
            'total_registrations' => $student ? $student->courseRegistrations->count() : 0,
            'approved_registrations' => $student ? $student->courseRegistrations->where('status', 'approved')->count() : 0,
            'pending_registrations' => $student ? $student->courseRegistrations->where('status', 'pending')->count() : 0,
            'total_attendances' => $totalAttendances,
            'present_count' => $presentCount,
            'late_count' => $lateCount,
            'absent_count' => $absentCount,
            'attendance_rate' => $attendanceRate,
        ];

        return view('student.dashboard', compact('user', 'student', 'stats'));
    }

    /**
     * 2. Sinh viên tự cập nhật thông tin cá nhân (Họ tên, Ngày sinh, Số điện thoại, Mật khẩu).
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $student = $user->student;

        if (!$student) {
            abort(403, 'Không tìm thấy hồ sơ sinh viên.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'dob' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'dob.date' => 'Ngày sinh không đúng định dạng.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        DB::transaction(function () use ($user, $student, $data) {
            $userData = [
                'name' => $data['name'],
            ];

            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }

            $user->update($userData);

            $student->update([
                'dob' => $data['dob'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]);
        });

        return redirect()->route('student.dashboard')
            ->with('success', 'Cập nhật hồ sơ cá nhân thành công!');
    }

    /**
     * 3. Trang tra cứu lịch sử điểm danh của Sinh viên đang đăng nhập.
     */
    public function attendances(Request $request)
    {
        $student = Auth::user()->student;

        if (!$student) {
            return redirect()->route('student.dashboard')->withErrors([
                'profile' => 'Tài khoản của bạn chưa có hồ sơ sinh viên.',
            ]);
        }

        $subjects = Subject::orderBy('name')->get();

        $query = $student->attendances()
            ->with('subject')
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc');

        // Lọc theo môn học
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        // Lọc theo trạng thái (present, late, absent)
        if ($request->filled('status')) {
            $query->where('status', Rule::in(['present', 'late', 'absent']) ? $request->input('status') : '');
        }

        $attendances = $query->get();

        return view('student.attendances', compact('student', 'subjects', 'attendances'));
    }
}
