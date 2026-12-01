<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Department;
use App\Support\StudentNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClassroomController extends Controller
{
    /**
     * 1. Hiển thị danh sách lớp học kèm tổng số sinh viên của từng lớp.
     */
    public function index(Request $request)
    {
        $departments = Department::orderBy('department_code')->get();

        $query = Classroom::with(['students.user', 'department'])
            ->withCount('students')
            ->orderBy('id', 'desc');

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where(function ($q) use ($keyword) {
                $q->where('class_code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%");
            });
        }

        // Lọc theo khoa
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        $classrooms = $query->paginate(10)->withQueryString();

        return view('classrooms.index', compact('classrooms', 'departments'));
    }

    /**
     * 2. Mở form thêm lớp học mới.
     */
    public function create()
    {
        return view('classrooms.form', [
            'classroom' => new Classroom(),
            'departments' => Department::orderBy('department_code')->get(),
        ]);
    }

    /**
     * 3. Lưu lớp học mới vào Database.
     */
    public function store(Request $request)
    {
        Classroom::create($this->validated($request));

        return redirect()->route('classrooms.index')
            ->with('success', 'Thêm lớp học thành công!');
    }

    /**
     * 4. Mở form chỉnh sửa lớp học.
     */
    public function edit(Classroom $classroom)
    {
        $departments = Department::orderBy('department_code')->get();

        return view('classrooms.form', compact('classroom', 'departments'));
    }

    /**
     * 5. Cập nhật thông tin lớp học.
     */
    public function update(Request $request, Classroom $classroom)
    {
        $data = $this->validated($request, $classroom);

        DB::transaction(function () use ($data, $classroom) {
            $classroom = Classroom::query()->lockForUpdate()->findOrFail($classroom->id);
            $classroom->fill($data);

            if ($classroom->isDirty('department_id')) {
                $students = $classroom->students()->orderBy('id')->lockForUpdate()->get();

                if ($students->isNotEmpty()) {
                    StudentNumber::rememberIssuedCodes(
                        $classroom->getOriginal('department_id'),
                        $students->pluck('student_code'),
                    );
                    $codes = StudentNumber::allocate($classroom->department_id, $students->count(), 'department_id');

                    foreach ($students as $index => $student) {
                        $student->update(['student_code' => $codes[$index]]);
                    }
                }
            }

            $classroom->save();
        }, 5);

        return redirect()->route('classrooms.index')
            ->with('success', 'Cập nhật lớp học thành công!');
    }

    private function validated(Request $request, ?Classroom $classroom = null): array
    {
        $code = $request->input('class_code');

        if (is_string($code) && $code !== $classroom?->class_code) {
            $request->merge(['class_code' => strtoupper(trim($code))]);
        }

        return $request->validate([
            'class_code' => [
                'required',
                'string',
                'max:30',
                Rule::when($request->input('class_code') !== $classroom?->class_code, 'regex:/\A[A-Z]+\z/'),
                Rule::unique('lop_hoc', 'class_code')->ignore($classroom?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:khoa,id'],
        ], [
            'department_id.exists' => 'Khoa đã chọn không hợp lệ.',
            'class_code.required' => 'Vui lòng nhập mã lớp học.',
            'class_code.max' => 'Mã lớp học không được vượt quá 30 ký tự.',
            'class_code.regex' => 'Mã lớp học chỉ dùng chữ cái A–Z, ví dụ ATTT.',
            'class_code.unique' => 'Mã lớp học này đã tồn tại trong hệ thống.',
            'name.required' => 'Vui lòng nhập tên lớp học.',
            'name.max' => 'Tên lớp học không được vượt quá 255 ký tự.',
        ]);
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
