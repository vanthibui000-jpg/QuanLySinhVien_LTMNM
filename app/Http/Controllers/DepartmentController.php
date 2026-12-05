<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Lecturer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    /**
     * 1. Danh sách khoa kèm số lớp và số sinh viên trực thuộc.
     */
    public function index(Request $request)
    {
        $query = Department::withCount(['classrooms', 'students'])->orderBy('department_code');

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where(function ($q) use ($keyword) {
                $q->where('department_code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%");
            });
        }

        $departments = $query->paginate(10)->withQueryString();

        return view('departments.index', compact('departments'));
    }

    /**
     * 2. Form thêm khoa mới.
     */
    public function create()
    {
        return view('departments.form', ['department' => new Department()]);
    }

    /**
     * 3. Lưu khoa mới.
     */
    public function store(Request $request)
    {
        Department::create($this->validated($request));

        return redirect()->route('departments.index')->with('success', 'Thêm khoa thành công!');
    }

    /**
     * 4. Form chỉnh sửa khoa.
     */
    public function edit(Department $department)
    {
        return view('departments.form', compact('department'));
    }

    /**
     * 5. Cập nhật khoa.
     */
    public function update(Request $request, Department $department)
    {
        $department->update($this->validated($request, $department));

        return redirect()->route('departments.index')->with('success', 'Cập nhật khoa thành công!');
    }

    /**
     * 6. Xóa khoa (không cho xóa khi khoa còn lớp học).
     */
    public function destroy(Department $department)
    {
        if (Lecturer::where('department_id', $department->id)->exists()) {
            return back()->withErrors(['delete' => 'Khoa đang có hồ sơ giảng viên.']);
        }

        if ($department->classrooms()->exists()) {
            return back()->withErrors([
                'delete' => 'Không thể xóa khoa này vì vẫn còn lớp học trực thuộc.',
            ]);
        }

        $department->delete();

        return redirect()->route('departments.index')->with('success', 'Xóa khoa thành công!');
    }

    private function validated(Request $request, ?Department $department = null): array
    {
        return $request->validate([
            'department_code' => [
                'required', 'string', 'max:30',
                Rule::unique('khoa', 'department_code')->ignore($department?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'department_code.required' => 'Vui lòng nhập mã khoa.',
            'department_code.max' => 'Mã khoa không được vượt quá 30 ký tự.',
            'department_code.unique' => 'Mã khoa này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên khoa.',
        ]);
    }
}
