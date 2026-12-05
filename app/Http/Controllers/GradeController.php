<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\CourseRegistration;
use App\Models\CourseSection;
use App\Models\Department;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Support\ExcelExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GradeController extends Controller
{
    /**
     * Danh sách học kỳ có trong hệ thống (lấy từ đăng ký môn học và bảng điểm).
     */
    private function semesterOptions()
    {
        return Semester::orderBy('code')->pluck('code');
    }

    /**
     * Truy vấn bảng điểm theo bộ lọc: môn học, học kỳ, lớp, kết quả.
     * Dùng chung cho trang danh sách và xuất Excel.
     */
    private function filteredQuery(Request $request)
    {
        $query = Grade::published()->with(['student.user', 'student.classroom', 'subject', 'courseSection'])
            ->orderBy('semester', 'desc')
            ->orderBy('subject_id')
            ->orderBy('student_id');

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        if ($request->filled('semester')) {
            $query->where('semester', $request->input('semester'));
        }

        if ($request->filled('class_id')) {
            $query->whereHas('student', fn ($q) => $q->where('class_id', $request->integer('class_id')));
        }

        if ($request->filled('course_section_id')) {
            $query->where('course_section_id', $request->integer('course_section_id'));
        }

        if ($request->filled('department_id')) {
            $query->whereHas('student.classroom', fn ($q) => $q->where('department_id', $request->integer('department_id')));
        }

        // Lọc theo kết quả: đạt / không đạt / chưa có điểm tổng kết
        if ($request->input('result') === 'passed') {
            $query->where('total_score', '>=', Grade::PASS_SCORE);
        } elseif ($request->input('result') === 'failed') {
            $query->where('total_score', '<', Grade::PASS_SCORE);
        } elseif ($request->input('result') === 'missing') {
            $query->whereNull('total_score');
        }

        return $query;
    }

    /**
     * 5. Xuất bảng điểm (theo bộ lọc hiện tại) ra file Excel.
     */
    public function export(Request $request)
    {
        $grades = $this->filteredQuery($request)->get();

        $rows = $grades->values()->map(fn (Grade $g, $i) => [
            $i + 1,
            $g->student?->student_code,
            $g->student?->user?->name,
            $g->student?->classroom?->class_code,
            $g->subject?->subject_code,
            $g->subject?->name,
            $g->subject?->credits,
            $g->semester,
            $g->attendance_score,
            $g->midterm_score,
            $g->final_score,
            $g->total_score,
            $g->letter_grade,
            $g->grade_point,
            $g->is_passed === null ? 'Chưa đủ điểm' : ($g->is_passed ? 'Đạt' : 'Không đạt'),
            $g->courseSection?->code,
        ]);

        $graded = $grades->whereNotNull('total_score');

        return ExcelExporter::download(
            'BangDiem',
            'Bảng điểm sinh viên',
            ['STT', 'Mã SV', 'Họ và tên', 'Lớp', 'Mã môn', 'Tên môn học', 'TC', 'Học kỳ',
             'Chuyên cần (10%)', 'Giữa kỳ (30%)', 'Cuối kỳ (60%)', 'Tổng kết', 'Điểm chữ', 'Hệ 4', 'Kết quả', 'Lớp học phần'],
            $rows,
            [$this->filterDescription($request)],
            [
                'Tổng số bản ghi' => $grades->count(),
                'Đạt / Không đạt / Chưa đủ điểm' => $graded->where('total_score', '>=', Grade::PASS_SCORE)->count()
                    . ' / ' . $graded->where('total_score', '<', Grade::PASS_SCORE)->count()
                    . ' / ' . ($grades->count() - $graded->count()),
                'Điểm trung bình tổng kết' => $graded->count() ? round($graded->avg('total_score'), 2) : '-',
            ],
            [8, 9, 10, 11, 13]
        );
    }

    /**
     * Mô tả bộ lọc đang áp dụng, in trên đầu file Excel.
     */
    private function filterDescription(Request $request): string
    {
        $parts = [];
        if ($request->filled('subject_id')) {
            $sub = Subject::find($request->integer('subject_id'));
            $parts[] = 'Môn: ' . ($sub ? "{$sub->subject_code} - {$sub->name}" : '?');
        }
        if ($request->filled('semester')) {
            $parts[] = 'Học kỳ: ' . $request->input('semester');
        }
        if ($request->filled('class_id')) {
            $parts[] = 'Lớp: ' . (Classroom::find($request->integer('class_id'))?->class_code ?? '?');
        }
        if ($request->filled('course_section_id')) {
            $parts[] = 'Lớp học phần: ' . (CourseSection::find($request->integer('course_section_id'))?->code ?? '?');
        }
        if ($request->filled('department_id')) {
            $parts[] = 'Khoa: ' . (Department::find($request->integer('department_id'))?->name ?? '?');
        }
        $results = ['passed' => 'Đạt', 'failed' => 'Không đạt', 'missing' => 'Chưa đủ điểm'];
        if (isset($results[$request->input('result')])) {
            $parts[] = 'Kết quả: ' . $results[$request->input('result')];
        }

        return $parts ? 'Bộ lọc: ' . implode(' · ', $parts) : 'Bộ lọc: tất cả';
    }

    /**
     * 1. Bảng điểm tổng hợp kèm bộ lọc theo môn học, học kỳ, lớp và kết quả.
     */
    public function index(Request $request)
    {
        $subjects = Subject::orderBy('semester')->orderBy('subject_code')->get();
        $classrooms = Classroom::orderBy('class_code')->get();
        $departments = Department::orderBy('name')->get();
        $sections = CourseSection::with('semester')->where('grade_status', 'published')->orderBy('code')->get();
        $semesters = $this->semesterOptions();

        $query = $this->filteredQuery($request);

        // Thống kê theo bộ lọc hiện tại
        $passedCount = (clone $query)->where('total_score', '>=', Grade::PASS_SCORE)->count();
        $failedCount = (clone $query)->where('total_score', '<', Grade::PASS_SCORE)->count();
        $missingCount = (clone $query)->whereNull('total_score')->count();
        $average = (clone $query)->whereNotNull('total_score')->avg('total_score');

        $summaryStats = [
            'passed' => $passedCount,
            'failed' => $failedCount,
            'missing' => $missingCount,
            'average' => $average !== null ? number_format((float) $average, 2) : '-',
        ];

        $grades = $query->paginate(10)->withQueryString();

        return view('grades.index', compact('grades', 'subjects', 'classrooms', 'departments', 'sections', 'semesters', 'summaryStats'));
    }

    /**
     * 2. Màn hình nhập điểm theo Môn học và Học kỳ.
     * Chỉ hiển thị sinh viên đã được duyệt đăng ký môn học trong học kỳ đó.
     */
    public function create(Request $request)
    {
        $allSubjects = Subject::orderBy('semester')->orderBy('subject_code')->get();
        $semesters = $this->semesterOptions();
        $defaultSemester = Semester::open()->orderBy('code')->value('code') ?? ($semesters->first() ?? '');

        $selectedSemester = trim((string) $request->input('semester', $defaultSemester));
        $subjects = $selectedSemester !== ''
            ? $allSubjects->where('semester', $selectedSemester)->values()
            : $allSubjects;

        $requestedSubjectId = $request->integer('subject_id');
        $selectedSubjectId = ($requestedSubjectId && $subjects->contains('id', $requestedSubjectId))
            ? $requestedSubjectId
            : ($subjects->first()?->id);

        $subjectsBySemester = $allSubjects->groupBy('semester')->map(fn ($group) => $group->map(fn ($s) => [
            'id' => $s->id,
            'label' => "{$s->subject_code} - {$s->name} ({$s->credits} tín chỉ)",
        ])->values());

        $students = collect();
        $existingGrades = collect();

        if ($selectedSubjectId && $selectedSemester !== '') {
            $students = Student::with(['user', 'classroom'])
                ->whereHas('courseRegistrations', function ($q) use ($selectedSubjectId, $selectedSemester) {
                    $q->where('subject_id', $selectedSubjectId)
                        ->where('semester', $selectedSemester)
                        ->whereNull('course_section_id')->where('status', 'approved');
                })
                ->orderBy('student_code')
                ->get();

            $existingGrades = Grade::whereNull('course_section_id')->where('subject_id', $selectedSubjectId)
                ->where('semester', $selectedSemester)
                ->get()
                ->keyBy('student_id');
        }

        return view('grades.entry', compact(
            'subjects',
            'subjectsBySemester',
            'semesters',
            'selectedSubjectId',
            'selectedSemester',
            'students',
            'existingGrades'
        ));
    }

    /**
     * 3. Lưu bảng điểm hàng loạt (updateOrCreate để tránh trùng lặp).
     */
    public function store(Request $request)
    {
        $scoreRule = ['nullable', 'numeric', 'min:0', 'max:10'];

        $data = $request->validate([
            'subject_id' => ['required', 'exists:mon_hoc,id'],
            'semester' => ['required', 'exists:hoc_ky,code'],
            'grades' => ['required', 'array', 'min:1'],
            'grades.*.attendance_score' => $scoreRule,
            'grades.*.midterm_score' => $scoreRule,
            'grades.*.final_score' => $scoreRule,
        ], [
            'subject_id.required' => 'Vui lòng chọn môn học.',
            'subject_id.exists' => 'Môn học không hợp lệ.',
            'semester.required' => 'Vui lòng chọn học kỳ.',
            'semester.exists' => 'Học kỳ không tồn tại.',
            'grades.required' => 'Không có dữ liệu sinh viên để nhập điểm.',
            'grades.*.*.numeric' => 'Điểm phải là số.',
            'grades.*.*.min' => 'Điểm không được nhỏ hơn 0.',
            'grades.*.*.max' => 'Điểm không được lớn hơn 10.',
        ]);

        $semester = trim($data['semester']);

        DB::transaction(function () use ($data, $semester) {
            $allowedStudentIds = CourseRegistration::whereNull('course_section_id')
                ->where('subject_id', $data['subject_id'])->where('semester', $semester)
                ->where('status', 'approved')->whereIn('student_id', array_keys($data['grades']))
                ->orderBy('id')->lockForUpdate()->pluck('student_id')->all();

            foreach ($data['grades'] as $studentId => $scores) {
                if (!in_array((int) $studentId, $allowedStudentIds, true)) {
                    continue;
                }

                $values = [
                    'attendance_score' => $this->toScore($scores['attendance_score'] ?? null),
                    'midterm_score' => $this->toScore($scores['midterm_score'] ?? null),
                    'final_score' => $this->toScore($scores['final_score'] ?? null),
                ];

                $keys = [
                    'student_id' => $studentId,
                    'subject_id' => $data['subject_id'],
                    'semester' => $semester,
                ];

                // Bỏ qua dòng để trống hoàn toàn nếu sinh viên chưa có bản ghi điểm
                $isEmpty = count(array_filter($values, fn ($v) => $v !== null)) === 0;
                if ($isEmpty && !Grade::where($keys)->exists()) {
                    continue;
                }

                Grade::whereNull('course_section_id')->updateOrCreate($keys, $values);
            }
        });

        return redirect()->route('grades.create', [
            'subject_id' => $data['subject_id'],
            'semester' => $semester,
        ])->with('success', 'Đã lưu bảng điểm thành công!');
    }

    /**
     * 4. Xóa một bản ghi điểm.
     */
    public function destroy(Grade $grade)
    {
        abort_unless($grade->course_section_id === null, 403);
        $grade->delete();

        return back()->with('success', 'Đã xóa bản ghi điểm thành công!');
    }

    private function toScore($value): ?float
    {
        return ($value === null || $value === '') ? null : round((float) $value, 2);
    }
}
