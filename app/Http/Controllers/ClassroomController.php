<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassroomController extends Controller
{
    /**
     * 1. Hiển thị danh sách lớp học kèm tổng số sinh viên của từng lớp.
     */
    public function index(Request $request)
    {
        $query = Classroom::with(['students.user'])
            ->withCount('students')
            ->orderBy('id', 'desc');

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where(function ($q) use ($keyword) {
                $q->where('class_code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%");
            });
        }

        $classrooms = $query->paginate(10)->withQueryString();

        return view('classrooms.index', compact('classrooms'));
    }

    /**
     * 2. Mở form thêm lớp học mới.
     */
    public function create()
    {
        return view('classrooms.form', [
            'classroom' => new Classroom(),
        ]);
    }

    /**
     * 3. Lưu lớp học mới vào Database.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'class_code' => [
                'required',
                'string',
                'max:30',
                'unique:lop_hoc,class_code',
            ],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'class_code.required' => 'Vui lòng nhập mã lớp học.',
            'class_code.max' => 'Mã lớp học không được vượt quá 30 ký tự.',
            'class_code.unique' => 'Mã lớp học này đã tồn tại trong hệ thống.',
            'name.required' => 'Vui lòng nhập tên lớp học.',
            'name.max' => 'Tên lớp học không được vượt quá 255 ký tự.',
        ]);

        Classroom::create($data);

        return redirect()->route('classrooms.index')
            ->with('success', 'Thêm lớp học thành công!');
    }

    /**
     * 4. Mở form chỉnh sửa lớp học.
     */
    public function edit(Classroom $classroom)
    {
        return view('classrooms.form', compact('classroom'));
    }

    /**
     * 5. Cập nhật thông tin lớp học.
     */
    public function update(Request $request, Classroom $classroom)
    {
        $data = $request->validate([
            'class_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('lop_hoc', 'class_code')->ignore($classroom->id),
            ],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'class_code.required' => 'Vui lòng nhập mã lớp học.',
            'class_code.max' => 'Mã lớp học không được vượt quá 30 ký tự.',
            'class_code.unique' => 'Mã lớp học này đã tồn tại trong hệ thống.',
            'name.required' => 'Vui lòng nhập tên lớp học.',
            'name.max' => 'Tên lớp học không được vượt quá 255 ký tự.',
        ]);

        $classroom->update($data);

        return redirect()->route('classrooms.index')
            ->with('success', 'Cập nhật lớp học thành công!');
    }

    /**
     * 6. Xóa lớp học (Kiểm tra ràng buộc sinh viên bằng Eloquent trước khi xóa).
     */
    public function destroy(Classroom $classroom)
    {
        // Kiểm tra xem lớp học đã có sinh viên hay chưa thông qua quan hệ Eloquent
        if ($classroom->students()->exists()) {
            return back()->withErrors([
                'delete' => 'Không thể xóa lớp học này vì đang có sinh viên theo học.',
            ]);
        }

        $classroom->delete();

        return redirect()->route('classrooms.index')
            ->with('success', 'Xóa lớp học thành công!');
    }
}
