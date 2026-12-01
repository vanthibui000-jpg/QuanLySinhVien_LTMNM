<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Support\ExcelExporter;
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
        /** @var User $user */
        $user = Auth::user();
        $user->load([
            'student.classroom',
            'student.courseRegistrations.subject',
            'student.attendances.subject',
            'student.grades.subject',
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
        ] + Grade::summarize($student ? $student->grades : []);

        // 3 thông báo mới nhất (ghim lên đầu)
        $announcements = Announcement::latestFirst()->take(3)->get();

        // Các môn sinh viên đã vắng quá ngưỡng cho phép
        $absenceWarnings = $student ? Attendance::absenceWarnings($student->id) : collect();

        return view('student.dashboard', compact('user', 'student', 'stats', 'announcements', 'absenceWarnings'));
    }

    /**
     * 2. Sinh viên tự cập nhật thông tin cá nhân (Họ tên, Ngày sinh, Số điện thoại, Mật khẩu).
     */
    public function updateProfile(Request $request)
    {
        /** @var User $user */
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

        // Chỉ hiển thị các môn sinh viên đã đăng ký/được điểm danh (hoặc môn của học kỳ đang mở nếu chưa có)
        $relevantSubjectIds = $student->courseRegistrations()->pluck('subject_id')
            ->merge($student->attendances()->pluck('subject_id'))
            ->unique();

        if ($relevantSubjectIds->isNotEmpty()) {
            $subjects = Subject::whereIn('id', $relevantSubjectIds)
                ->orderBy('semester')
                ->orderBy('subject_code')
                ->get();
        } else {
            $openSemesterCode = Semester::open()->orderBy('code')->value('code');
            $subjects = $openSemesterCode
                ? Subject::forSemester($openSemesterCode)->orderBy('subject_code')->get()
                : collect();
        }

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

        $absenceWarnings = Attendance::absenceWarnings($student->id);

        return view('student.attendances', compact('student', 'subjects', 'attendances', 'absenceWarnings'));
    }

    /**
     * 4. Trang xem bảng điểm của Sinh viên đang đăng nhập, kèm GPA hệ 4 và hệ 10.
     */
    public function grades(Request $request)
    {
        $student = Auth::user()->student;

        if (!$student) {
            return redirect()->route('student.dashboard')->withErrors([
                'profile' => 'Tài khoản của bạn chưa có hồ sơ sinh viên.',
            ]);
        }

        $student->load(['user', 'classroom']);

        $allGrades = $student->grades()
            ->with('subject')
            ->orderBy('semester', 'desc')
            ->get();

        $semesters = $allGrades->pluck('semester')->unique()->values();

        $grades = $request->filled('semester')
            ? $allGrades->where('semester', $request->input('semester'))
            : $allGrades;

        // GPA, tín chỉ tích lũy, số môn không đạt (công thức dùng chung trong Grade::summarize)
        $stats = Grade::summarize($grades);

        return view('student.grades', compact('student', 'grades', 'semesters', 'stats'));
    }

    /**
     * Xuất bảng điểm cá nhân của sinh viên đang đăng nhập ra Excel (lọc theo học kỳ nếu có).
     */
    public function exportGrades(Request $request)
    {
        $student = Auth::user()->student;
        abort_unless($student, 403, 'Không tìm thấy hồ sơ sinh viên.');
        $student->load(['user', 'classroom']);

        $grades = $student->grades()->with('subject')
            ->when($request->filled('semester'), fn ($q) => $q->where('semester', $request->input('semester')))
            ->orderBy('semester', 'desc')
            ->get();

        $stats = Grade::summarize($grades);

        $rows = $grades->values()->map(fn (Grade $g, $i) => [
            $i + 1,
            $g->semester,
            $g->subject?->subject_code,
            $g->subject?->name,
            $g->subject?->credits,
            $g->attendance_score,
            $g->midterm_score,
            $g->final_score,
            $g->total_score,
            $g->letter_grade,
            $g->grade_point,
            $g->is_passed === null ? 'Chưa đủ điểm' : ($g->is_passed ? 'Đạt' : 'Không đạt'),
        ]);

        return ExcelExporter::download(
            'BangDiem_' . $student->student_code,
            'Bảng điểm cá nhân',
            ['STT', 'Học kỳ', 'Mã môn', 'Tên môn học', 'TC', 'Chuyên cần', 'Giữa kỳ', 'Cuối kỳ', 'Tổng kết', 'Điểm chữ', 'Hệ 4', 'Kết quả'],
            $rows,
            [
                "Sinh viên: {$student->user?->name} · Mã SV: {$student->student_code} · Lớp: " . ($student->classroom?->class_code ?? '-'),
                'Học kỳ: ' . ($request->input('semester') ?: 'tất cả'),
            ],
            [
                'GPA (hệ 4)' => $stats['gpa4'],
                'Điểm trung bình (hệ 10)' => $stats['gpa10'],
                'Số tín chỉ tích lũy' => $stats['passed_credits'],
                'Số môn không đạt' => $stats['failed_count'],
            ],
            [5, 6, 7, 8, 10]
        );
    }

    /**
     * 5. Trang xem toàn bộ thông báo.
     */
    public function announcements()
    {
        $announcements = Announcement::with('author')->latestFirst()->paginate(10);

        return view('student.announcements', compact('announcements'));
    }

    /**
     * 6. Trang Lịch học / Thời khóa biểu theo tuần của Sinh viên (Khung 12 tiết ban ngày HUIT).
     */
    public function schedule(Request $request)
    {
        $student = Auth::user()->student;

        if (!$student) {
            return redirect()->route('student.dashboard')->withErrors([
                'profile' => 'Tài khoản của bạn chưa có hồ sơ sinh viên.',
            ]);
        }

        $student->load(['user', 'classroom']);

        $semesters = Semester::orderBy('code')->get();
        $openSemester = $semesters->firstWhere('is_registration_open', true);

        $selectedSemester = $request->filled('semester')
            ? trim((string) $request->input('semester'))
            : ($openSemester?->code ?? ($semesters->first()?->code ?? 'HK1'));

        $query = $student->courseRegistrations()
            ->with(['subject', 'semesterInfo'])
            ->where('semester', $selectedSemester);

        if (in_array($request->input('status'), ['approved', 'pending'], true)) {
            $query->where('status', $request->input('status'));
        }

        $registrations = $query->get()
            ->filter(fn ($r) => $r->subject !== null)
            ->sortBy([
                fn ($a, $b) => $a->effective_schedule['day_of_week'] <=> $b->effective_schedule['day_of_week'],
                fn ($a, $b) => $a->effective_schedule['start_period'] <=> $b->effective_schedule['start_period'],
            ])
            ->values();

        $days = [
            2 => 'Thứ 2',
            3 => 'Thứ 3',
            4 => 'Thứ 4',
            5 => 'Thứ 5',
            6 => 'Thứ 6',
            7 => 'Thứ 7',
        ];

        $timetable = [];
        foreach (array_keys($days) as $dayNum) {
            $dayRegs = $registrations->filter(fn ($r) => $r->effective_schedule['day_of_week'] === $dayNum);
            $timetable[$dayNum] = [
                'morning' => $dayRegs->filter(fn ($r) => $r->effective_schedule['start_period'] <= 6)->values(),
                'afternoon' => $dayRegs->filter(fn ($r) => $r->effective_schedule['start_period'] >= 7)->values(),
            ];
        }

        $summary = [
            'subjects_count' => $registrations->count(),
            'total_credits' => $registrations->sum(fn ($r) => $r->subject?->credits ?? 0),
            'total_periods_per_week' => $registrations->sum(fn ($r) => $r->subject?->periods_per_week ?? 0),
        ];

        return view('student.schedule', compact(
            'student',
            'semesters',
            'selectedSemester',
            'registrations',
            'days',
            'timetable',
            'summary'
        ));
    }
}
