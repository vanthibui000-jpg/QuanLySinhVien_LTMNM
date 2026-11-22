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
                    ->orWhere('name', 'like', "%{$keyword}%");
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
        $data = $request->validate([
            'subject_code' => [
                'required',
                'string',
                'max:30',
                'unique:mon_hoc,subject_code',
            ],
            'name' => 'required|string|max:255',
            'credits' => 'required|integer|min:1|max:30',
            'semester' => ['required', 'exists:hoc_ky,code'],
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
        ]);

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
        $data = $request->validate([
            'subject_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('mon_hoc', 'subject_code')
                    ->ignore($subject->id),
            ],
            'name' => 'required|string|max:255',
            'credits' => 'required|integer|min:1|max:30',
            'semester' => ['required', 'exists:hoc_ky,code'],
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
        ]);

        if ($data['semester'] !== $subject->semester && ($subject->courseRegistrations()->exists() || $subject->grades()->exists())) {
            return back()->withErrors([
                'semester' => 'Không thể đổi học kỳ của môn học vì đã có dữ liệu đăng ký hoặc điểm trong học kỳ cũ.',
            ])->withInput();
        }

        $subject->update($data);

        return redirect()->route('subjects.index', ['semester' => $data['semester']])
            ->with('success', 'Cập nhật môn học thành công!');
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
