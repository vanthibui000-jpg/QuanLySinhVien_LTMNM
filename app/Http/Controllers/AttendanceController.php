<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    /**
     * 1. Hiển thị lịch sử điểm danh kèm bộ lọc theo môn học, ngày và trạng thái.
     */
    public function index(Request $request)
    {
        $subjects = Subject::orderBy('semester')->orderBy('subject_code')->get();

        $query = Attendance::with(['student.user', 'student.classroom', 'subject', 'registration.courseSection'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc');

        // Lọc theo môn học
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        // Lọc theo ngày điểm danh
        if ($request->filled('date')) {
            $query->whereDate('date', $request->input('date'));
        }

        // Lọc theo trạng thái (present, absent, late)
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Thống kê theo bộ lọc hiện tại trước khi phân trang (không chia cho 0)
        $presentCount = (clone $query)->where('status', 'present')->count();
        $lateCount = (clone $query)->where('status', 'late')->count();
        $absentCount = (clone $query)->where('status', 'absent')->count();
        $totalCount = $presentCount + $lateCount + $absentCount;

        $summaryStats = [
            'present' => $presentCount,
            'late' => $lateCount,
            'absent' => $absentCount,
            'rate' => $totalCount > 0 ? round((($presentCount + $lateCount) / $totalCount) * 100, 1) : 100,
        ];

        $attendances = $query->paginate(10)->withQueryString();

        // Sinh viên vắng quá ngưỡng (theo môn đang lọc, nếu có)
        $absenceWarnings = Attendance::absenceWarnings(null, $request->integer('subject_id') ?: null);

        return view('attendances.index', compact('attendances', 'subjects', 'summaryStats', 'absenceWarnings'));
    }

    /**
     * 2. Mở màn hình điểm danh theo Học kỳ, Môn học và Ngày học.
     */
    public function create(Request $request)
    {
        $semesters = Semester::orderBy('code')->get();
        $allSubjects = Subject::orderBy('semester')->orderBy('subject_code')->get();

        $requestedSubject = $request->integer('subject_id')
            ? $allSubjects->firstWhere('id', $request->integer('subject_id'))
            : null;

        $defaultSemester = $semesters->firstWhere('is_registration_open', true)?->code
            ?? $semesters->first()?->code
            ?? '';

        $selectedSemester = $request->filled('semester')
            ? trim((string) $request->input('semester'))
            : ($requestedSubject?->semester ?? $defaultSemester);

        $subjects = $selectedSemester !== ''
            ? $allSubjects->where('semester', $selectedSemester)->values()
            : $allSubjects;

        $selectedSubjectId = ($requestedSubject && $subjects->contains('id', $requestedSubject->id))
            ? $requestedSubject->id
            : ($subjects->first()?->id);

        $subjectsBySemester = $allSubjects->groupBy('semester')->map(fn ($group) => $group->map(fn ($s) => [
            'id' => $s->id,
            'label' => "{$s->subject_code} - {$s->name} ({$s->credits} tín chỉ)",
        ])->values());

        $selectedDate = $request->input('date', now()->format('Y-m-d'));

        $students = collect();
        $existingAttendances = collect();
        $absenceWarnings = collect();

        if ($selectedSubjectId && !Subject::findOrFail($selectedSubjectId)->courseSections()->operational()->exists()) {
            // Ưu tiên lấy danh sách sinh viên đã được duyệt đăng ký môn học này
            $registeredStudents = Student::with(['user', 'classroom'])
                ->whereHas('courseRegistrations', function ($q) use ($selectedSubjectId) {
                    $q->where('subject_id', $selectedSubjectId)
                        ->whereNull('course_section_id')->where('status', 'approved');
                })
                ->orderBy('student_code')
                ->get();

            // Nếu môn học chưa có sinh viên nào được duyệt đăng ký thì hiển thị toàn bộ sinh viên để Admin vẫn điểm danh được
            $students = $registeredStudents->isNotEmpty()
                ? $registeredStudents
                : Student::with(['user', 'classroom'])->orderBy('student_code')->get();

            $sectionStudentIds = Attendance::where('subject_id', $selectedSubjectId)->whereDate('date', $selectedDate)
                ->whereNotNull('course_session_id')->pluck('student_id');
            $students = $students->whereNotIn('id', $sectionStudentIds)->values();

            // Lấy dữ liệu điểm danh chưa gắn lớp học phần cho màn hình theo môn.
            $existingAttendances = Attendance::where('subject_id', $selectedSubjectId)->whereNull('course_session_id')
                ->whereDate('date', $selectedDate)
                ->pluck('status', 'student_id');

            // Sinh viên đã vắng quá ngưỡng ở môn này (key theo student_id)
            $absenceWarnings = Attendance::absenceWarnings(null, $selectedSubjectId)
                ->keyBy(fn ($w) => $w->student?->id);
        }

        return view('attendances.take', compact(
            'semesters',
            'selectedSemester',
            'subjects',
            'subjectsBySemester',
            'selectedSubjectId',
            'selectedDate',
            'students',
            'existingAttendances',
            'absenceWarnings'
        ));
    }

    /**
     * 3. Lưu bảng điểm danh hàng loạt (Sử dụng updateOrCreate để tránh trùng lặp).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'subject_id' => ['required', 'exists:mon_hoc,id'],
            'date' => ['required', 'date'],
            'attendances' => ['required', 'array', 'min:1'],
            'attendances.*' => ['required', Rule::in(['present', 'absent', 'late'])],
        ], [
            'subject_id.required' => 'Vui lòng chọn môn học.',
            'subject_id.exists' => 'Môn học không hợp lệ.',
            'date.required' => 'Vui lòng chọn ngày điểm danh.',
            'date.date' => 'Ngày điểm danh không đúng định dạng.',
            'attendances.required' => 'Không có dữ liệu sinh viên để điểm danh.',
            'attendances.*.in' => 'Trạng thái điểm danh không hợp lệ.',
        ]);

        if (Subject::findOrFail($data['subject_id'])->courseSections()->operational()->exists()) {
            return back()->withErrors(['subject_id' => 'Môn này đã có lớp học phần. Hãy điểm danh từ lớp phụ trách.']);
        }

        DB::transaction(function () use ($data) {
            $mapped = Attendance::where('subject_id', $data['subject_id'])->whereDate('date', $data['date'])
                ->whereIn('student_id', array_keys($data['attendances']))->whereNotNull('course_session_id')->exists();
            if ($mapped) {
                throw ValidationException::withMessages([
                    'attendances' => 'Một số bản ghi đã được gắn với lớp học phần. Hãy điểm danh từ lớp phụ trách.',
                ]);
            }

            foreach ($data['attendances'] as $studentId => $status) {
                // Kiểm tra sinh viên tồn tại bằng Eloquent trước khi ghi
                if (Student::where('id', $studentId)->exists()) {
                    Attendance::updateOrCreate(
                        [
                            'student_id' => $studentId,
                            'subject_id' => $data['subject_id'],
                            'date' => $data['date'],
                        ],
                        [
                            'status' => $status,
                        ]
                    );
                }
            }
        });

        return redirect()->route('attendances.index', [
            'subject_id' => $data['subject_id'],
            'date' => $data['date'],
        ])->with('success', 'Đã lưu kết quả điểm danh thành công!');
    }

    /**
     * 4. Cập nhật nhanh trạng thái của một bản ghi điểm danh.
     */
    public function update(Request $request, Attendance $attendance)
    {
        abort_unless($attendance->course_session_id === null, 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(['present', 'absent', 'late'])],
        ], [
            'status.required' => 'Vui lòng chọn trạng thái điểm danh.',
            'status.in' => 'Trạng thái điểm danh không hợp lệ.',
        ]);

        $attendance->update([
            'status' => $data['status'],
        ]);

        return back()->with('success', 'Cập nhật trạng thái điểm danh thành công!');
    }

    /**
     * 5. Xóa một bản ghi điểm danh.
     */
    public function destroy(Attendance $attendance)
    {
        abort_unless($attendance->course_session_id === null, 403);
        $attendance->delete();

        return back()->with('success', 'Đã xóa bản ghi điểm danh thành công!');
    }
}
