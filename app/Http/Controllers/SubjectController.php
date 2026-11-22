<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    /**
     * 1. Hiển thị danh sách môn học theo học kỳ kèm số lượt đăng ký.
     */
    public function index(Request $request)
    {
        $semesters = Semester::orderBy('code')->get();

        $query = Subject::with('semesterInfo')
            ->withCount('courseRegistrations')
            ->orderBy('semester')
            ->orderBy('subject_code');

        if ($request->filled('semester')) {
            $query->where('semester', $request->input('semester'));
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where(function ($q) use ($keyword) {
                $q->where('subject_code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%")
                    ->orWhere('lecturers', 'like', "%{$keyword}%");
            });
        }

        $subjects = $query->paginate(15)->withQueryString();

        return view('subjects.index', compact('subjects', 'semesters'));
    }

    /**
     * 2. Mở form thêm môn học.
     */
    public function create()
    {
        $semesters = Semester::orderBy('code')->get();

        return view('subjects.form', [
            'subject' => new Subject(),
            'semesters' => $semesters,
        ]);
    }

    /**
     * 3. Lưu môn học mới vào database.
     */
    public function store(Request $request)
    {
        $data = $this->validated($request);

        Subject::create($data);

        return redirect()->route('subjects.index', ['semester' => $data['semester']])
            ->with('success', 'Thêm môn học thành công!');
    }

    /**
     * 4. Mở form chỉnh sửa môn học.
     */
    public function edit(Subject $subject)
    {
        $semesters = Semester::orderBy('code')->get();

        return view('subjects.form', compact('subject', 'semesters'));
    }

    /**
     * 5. Cập nhật môn học.
     */
    public function update(Request $request, Subject $subject)
    {
        $data = $this->validated($request, $subject);

        if ($data['semester'] !== $subject->semester && ($subject->courseRegistrations()->exists() || $subject->grades()->exists())) {
            return back()->withErrors([
                'semester' => 'Không thể đổi học kỳ của môn học vì đã có dữ liệu đăng ký hoặc điểm trong học kỳ cũ.',
            ])->withInput();
        }

        $subject->update($data);

        return redirect()->route('subjects.index', ['semester' => $data['semester']])
            ->with('success', 'Cập nhật môn học thành công!');
    }

    private function validated(Request $request, ?Subject $subject = null): array
    {
        $data = $request->validate([
            'subject_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('mon_hoc', 'subject_code')->ignore($subject?->id),
            ],
            'name' => 'required|string|max:255',
            'credits' => 'required|integer|min:1|max:30',
            'semester' => ['required', 'exists:hoc_ky,code'],
            'theory_hours' => ['nullable', 'integer', 'min:0', 'max:300'],
            'practice_hours' => ['nullable', 'integer', 'min:0', 'max:300'],
            'periods_per_session' => ['nullable', 'integer', 'min:3', 'max:12'],
            'periods_per_week' => ['nullable', 'integer', 'min:3', 'max:18'],
            'day_of_week' => ['nullable', 'integer', 'min:2', 'max:8'],
            'start_period' => ['nullable', 'integer', 'min:1', 'max:16'],
            'end_period' => ['nullable', 'integer', 'min:1', 'max:16', 'gte:start_period'],
            'lecturers' => ['nullable', 'string', 'max:1000'],
        ], [
            'subject_code.required' => 'Vui lòng nhập mã môn học.',
            'subject_code.max' => 'Mã môn học không được vượt quá 30 ký tự.',
            'subject_code.unique' => 'Mã môn học này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên môn học.',
            'credits.required' => 'Vui lòng nhập số tín chỉ.',
            'credits.integer' => 'Số tín chỉ phải là số nguyên.',
            'credits.min' => 'Số tín chỉ tối thiểu là 1.',
            'credits.max' => 'Số tín chỉ tối đa là 30.',
            'semester.required' => 'Vui lòng chọn học kỳ mở môn học.',
            'semester.exists' => 'Học kỳ đã chọn không tồn tại.',
            'end_period.gte' => 'Tiết kết thúc phải lớn hơn hoặc bằng tiết bắt đầu.',
        ]);

        $credits = (int) $data['credits'];
        $practiceHours = (int) ($data['practice_hours'] ?? ($subject?->practice_hours ?? 0));
        $defaultPeriods = $practiceHours > 0 ? ($practiceHours >= 90 ? 6 : 5) : 3;

        $startPeriod = (int) ($data['start_period'] ?? ($subject?->start_period ?? 1));
        $endPeriod = (int) ($data['end_period'] ?? ($subject?->end_period ?? ($startPeriod + $defaultPeriods - 1)));
        $periodsPerSession = max(3, (int) ($data['periods_per_session'] ?? ($endPeriod - $startPeriod + 1)));

        return [
            'subject_code' => trim($data['subject_code']),
            'name' => trim($data['name']),
            'credits' => $credits,
            'semester' => trim($data['semester']),
            'theory_hours' => (int) ($data['theory_hours'] ?? ($subject?->theory_hours ?? ($credits * 15))),
            'practice_hours' => (int) ($data['practice_hours'] ?? ($subject?->practice_hours ?? 0)),
            'periods_per_session' => $periodsPerSession,
            'periods_per_week' => (int) ($data['periods_per_week'] ?? ($subject?->periods_per_week ?? $periodsPerSession)),
            'day_of_week' => (int) ($data['day_of_week'] ?? ($subject?->day_of_week ?? 2)),
            'start_period' => $startPeriod,
            'end_period' => $endPeriod,
            'lecturers' => array_key_exists('lecturers', $data) && $data['lecturers'] !== null
                ? trim($data['lecturers'])
                : ($subject?->lecturers),
        ];
    }

    /**
     * 6. Xóa môn học (Sử dụng Eloquent ORM kiểm tra ràng buộc khóa ngoại).
     */
    public function destroy(Subject $subject)
    {
        // Kiểm tra ràng buộc bằng quan hệ Eloquent thay vì DB::table
        $hasRegistration = $subject->courseRegistrations()->exists();
        $hasAttendance = $subject->attendances()->exists();
        $hasGrade = $subject->grades()->exists();

        if ($hasRegistration || $hasAttendance || $hasGrade) {
            return back()->withErrors([
                'delete' => 'Không thể xóa môn học đã có sinh viên đăng ký, điểm danh hoặc có điểm.',
            ]);
        }

        $subject->delete();

        return redirect()->route('subjects.index')
            ->with('success', 'Xóa môn học thành công!');
    }
}
