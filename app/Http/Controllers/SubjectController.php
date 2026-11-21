<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    /**
     * 1. Hiển thị danh sách môn học kèm số lượt đăng ký.
     */
    public function index(Request $request)
    {
        $query = Subject::withCount('courseRegistrations')->orderBy('id', 'desc');

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where(function ($q) use ($keyword) {
                $q->where('subject_code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%");
            });
        }

        $subjects = $query->paginate(10)->withQueryString();

        return view('subjects.index', compact('subjects'));
    }

    /**
     * 2. Mở form thêm môn học.
     */
    public function create()
    {
        return view('subjects.form', [
            'subject' => new Subject(),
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
        ], [
            'subject_code.required' => 'Vui lòng nhập mã môn học.',
            'subject_code.max' => 'Mã môn học không được vượt quá 30 ký tự.',
            'subject_code.unique' => 'Mã môn học này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên môn học.',
            'credits.required' => 'Vui lòng nhập số tín chỉ.',
            'credits.integer' => 'Số tín chỉ phải là số nguyên.',
            'credits.min' => 'Số tín chỉ tối thiểu là 1.',
            'credits.max' => 'Số tín chỉ tối đa là 30.',
        ]);

        Subject::create($data);

        return redirect()->route('subjects.index')
            ->with('success', 'Thêm môn học thành công!');
    }

    /**
     * 4. Mở form chỉnh sửa môn học.
     */
    public function edit(Subject $subject)
    {
        return view('subjects.form', compact('subject'));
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
        ], [
            'subject_code.required' => 'Vui lòng nhập mã môn học.',
            'subject_code.max' => 'Mã môn học không được vượt quá 30 ký tự.',
            'subject_code.unique' => 'Mã môn học này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên môn học.',
            'credits.required' => 'Vui lòng nhập số tín chỉ.',
            'credits.integer' => 'Số tín chỉ phải là số nguyên.',
            'credits.min' => 'Số tín chỉ tối thiểu là 1.',
            'credits.max' => 'Số tín chỉ tối đa là 30.',
        ]);

        $subject->update($data);

        return redirect()->route('subjects.index')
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
