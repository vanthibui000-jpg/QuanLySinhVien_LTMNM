<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SemesterController extends Controller
{
    /**
     * 1. Danh sách học kỳ kèm số lượt đăng ký và số bản ghi điểm.
     */
    public function index()
    {
        $semesters = Semester::withCount(['courseRegistrations', 'grades'])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10);

        return view('semesters.index', compact('semesters'));
    }

    /**
     * 2. Form thêm học kỳ mới.
     */
    public function create()
    {
        return view('semesters.form', ['semester' => new Semester()]);
    }

    /**
     * 3. Lưu học kỳ mới.
     */
    public function store(Request $request)
    {
        Semester::create($this->validated($request));

        return redirect()->route('semesters.index')->with('success', 'Thêm học kỳ thành công!');
    }

    /**
     * 4. Form chỉnh sửa học kỳ.
     */
    public function edit(Semester $semester)
    {
        return view('semesters.form', compact('semester'));
    }

    /**
     * 5. Cập nhật học kỳ. Đổi mã học kỳ sẽ tự cập nhật theo ở đăng ký môn và bảng điểm (ON UPDATE CASCADE).
     */
    public function update(Request $request, Semester $semester)
    {
        $semester->update($this->validated($request, $semester));

        return redirect()->route('semesters.index')->with('success', 'Cập nhật học kỳ thành công!');
    }

    /**
     * 6. Mở / khóa nhanh việc đăng ký môn học của học kỳ.
     */
    public function toggleRegistration(Semester $semester)
    {
        $semester->update(['is_registration_open' => !$semester->is_registration_open]);

        return back()->with('success', $semester->is_registration_open
            ? "Đã MỞ đăng ký môn học cho {$semester->code}."
            : "Đã KHÓA đăng ký môn học cho {$semester->code}.");
    }

    /**
     * 7. Xóa học kỳ (không cho xóa khi đã có đăng ký môn hoặc điểm).
     */
    public function destroy(Semester $semester)
    {
        if ($semester->courseRegistrations()->exists() || $semester->grades()->exists()) {
            return back()->withErrors([
                'delete' => 'Không thể xóa học kỳ này vì đã có dữ liệu đăng ký môn học hoặc điểm.',
            ]);
        }

        $semester->delete();

        return redirect()->route('semesters.index')->with('success', 'Xóa học kỳ thành công!');
    }

    private function validated(Request $request, ?Semester $semester = null): array
    {
        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('hoc_ky', 'code')->ignore($semester?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'code.required' => 'Vui lòng nhập mã học kỳ.',
            'code.max' => 'Mã học kỳ không được vượt quá 30 ký tự.',
            'code.unique' => 'Mã học kỳ này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên học kỳ.',
            'start_date.date' => 'Ngày bắt đầu không hợp lệ.',
            'end_date.date' => 'Ngày kết thúc không hợp lệ.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);

        $data['code'] = trim($data['code']);
        $data['is_registration_open'] = $request->boolean('is_registration_open');

        return $data;
    }
}
