<?php

namespace App\Http\Controllers;

use App\Models\CourseSection;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SemesterController extends Controller
{
    /**
     * 1. Danh sách học kỳ kèm số môn học, số lượt đăng ký và số bản ghi điểm.
     */
    public function index()
    {
        $semesters = Semester::withCount(['subjects', 'courseRegistrations', 'grades'])
            ->orderBy('code')
            ->paginate(10);

        return view('semesters.index', compact('semesters'));
    }

    /**
     * 2. Form thêm học kỳ mới.
     */
    public function create()
    {
        return view('semesters.form', ['semester' => new Semester(['registration_by_section' => true])]);
    }

    /**
     * 3. Lưu học kỳ mới và chuyển sang cấu hình các đợt đăng ký.
     */
    public function store(Request $request)
    {
        $data = $this->validated($request);

        $data['is_registration_open'] = false;
        $semester = Semester::create($data + ['registration_by_section' => true]);

        return redirect()->route('semester-registration.edit', $semester)->with('success', 'Đã thêm học kỳ. Cấu hình các đợt đăng ký tại đây.');
    }

    /**
     * 4. Form chỉnh sửa học kỳ.
     */
    public function edit(Semester $semester)
    {
        return view('semesters.form', compact('semester'));
    }

    /**
     * 5. Cập nhật học kỳ. Đổi mã học kỳ sẽ tự cập nhật theo ở môn học, đăng ký môn và bảng điểm (ON UPDATE CASCADE).
     */
    public function update(Request $request, Semester $semester)
    {
        $data = $this->validated($request, $semester);
        if ($semester->registration_by_section) {
            $data['is_registration_open'] = false;
        }

        DB::transaction(function () use ($data, $semester) {
            if ($data['is_registration_open']) {
                Semester::closeOthers($semester->id);
            }

            $semester->update($data);
        });

        return redirect()->route('semesters.index')->with('success', 'Cập nhật học kỳ thành công!');
    }

    /**
     * 6. Mở / khóa nhanh việc đăng ký môn học của học kỳ.
     * Tại một thời điểm chỉ mở duy nhất 1 học kỳ hiện tại; mở kỳ mới sẽ tự động khóa các kỳ khác.
     */
    public function toggleRegistration(Semester $semester)
    {
        if ($semester->registration_by_section) {
            return redirect()->route('semester-registration.edit', $semester);
        }
        $willOpen = !$semester->is_registration_open;

        DB::transaction(function () use ($semester, $willOpen) {
            if ($willOpen) {
                Semester::closeOthers($semester->id);
            }

            $semester->update(['is_registration_open' => $willOpen]);
        });

        return back()->with('success', $willOpen
            ? "Đã MỞ đăng ký môn học cho {$semester->code} (các học kỳ khác đã tự động khóa)."
            : "Đã KHÓA đăng ký môn học cho {$semester->code}.");
    }

    /**
     * 7. Xóa học kỳ (không cho xóa khi đã có môn học, đăng ký môn hoặc điểm).
     */
    public function destroy(Semester $semester)
    {
        if (CourseSection::where('semester_id', $semester->id)->exists() || $semester->subjects()->exists()
            || $semester->courseRegistrations()->withTrashed()->exists() || $semester->grades()->exists()
            || \App\Models\CourseRegistrationRequest::where('semester_id', $semester->id)->exists()) {
            return back()->withErrors([
                'delete' => 'Không thể xóa học kỳ này vì đang có môn học, dữ liệu đăng ký môn học hoặc điểm.',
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
