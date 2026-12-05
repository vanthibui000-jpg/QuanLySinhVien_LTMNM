<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use App\Support\ExcelExporter;
use App\Support\StudentNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    /**
     * Truy vấn danh sách sinh viên theo bộ lọc lớp + từ khóa (dùng chung cho danh sách và xuất Excel).
     */
    private function filteredQuery(Request $request)
    {
        $query = Student::with(['user', 'classroom'])
            ->withCount(['courseRegistrations', 'attendances'])
            ->orderBy('id', 'desc');

        // Lọc theo lớp học nếu có chọn
        if ($request->filled('class_id')) {
            $query->where('class_id', $request->integer('class_id'));
        }

        // Tìm kiếm theo mã sinh viên hoặc họ tên/email
        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where(function ($q) use ($keyword) {
                $q->where('student_code', 'like', "%{$keyword}%")
                    ->orWhereHas('user', function ($userQuery) use ($keyword) {
                        $userQuery->where('name', 'like', "%{$keyword}%")
                            ->orWhere('email', 'like', "%{$keyword}%");
                    });
            });
        }

        return $query;
    }

    /**
     * Xuất danh sách sinh viên (theo bộ lọc hiện tại) ra file Excel.
     */
    public function export(Request $request)
    {
        $students = $this->filteredQuery($request)->with('classroom.department')->reorder('student_code')->get();

        $rows = $students->values()->map(fn (Student $s, $i) => [
            $i + 1,
            $s->student_code,
            $s->user?->name,
            $s->user?->email,
            $s->dob?->format('d/m/Y'),
            $s->phone,
            $s->classroom?->class_code,
            $s->academic_course,
            $s->classroom?->department?->name,
            $s->course_registrations_count,
            $s->attendances_count,
        ]);

        $info = [];
        if ($request->filled('class_id')) {
            $info[] = 'Lớp: ' . (Classroom::find($request->integer('class_id'))?->class_code ?? '?');
        }
        if ($request->filled('keyword')) {
            $info[] = 'Từ khóa: ' . trim($request->input('keyword'));
        }

        return ExcelExporter::download(
            'DanhSachSinhVien',
            'Danh sách sinh viên',
            ['STT', 'Mã SV', 'Họ và tên', 'Email', 'Ngày sinh', 'Điện thoại', 'Lớp', 'Khóa học', 'Khoa', 'Số môn đăng ký', 'Số buổi điểm danh'],
            $rows,
            [$info ? 'Bộ lọc: ' . implode(' · ', $info) : 'Bộ lọc: tất cả'],
            ['Tổng số sinh viên' => $students->count()]
        );
    }

    /**
     * 1. Hiển thị danh sách sinh viên kèm thông tin tài khoản và lớp học.
     */
    public function index(Request $request)
    {
        $classrooms = Classroom::orderBy('class_code')->get();

        $query = $this->filteredQuery($request);

        $students = $query->paginate(10)->withQueryString();

        return view('students.index', compact('students', 'classrooms'));
    }

    /**
     * 2. Mở form thêm mới sinh viên.
     */
    public function create()
    {
        $classrooms = Classroom::orderBy('class_code')->get();

        return view('students.form', [
            'student' => new Student(),
            'classrooms' => $classrooms,
        ]);
    }

    /**
     * 3. Lưu sinh viên mới và tài khoản đăng nhập vào Database.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:tai_khoan,email',
            ],
            'password' => ['required', 'string', 'min:6'],
            'class_id' => ['required', 'integer', 'exists:lop_hoc,id'],
            'enrollment_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'dob' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên sinh viên.',
            'email.required' => 'Vui lòng nhập địa chỉ email đăng nhập.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng cho tài khoản khác.',
            'password.required' => 'Vui lòng nhập mật khẩu khởi tạo.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'class_id.required' => 'Vui lòng chọn lớp học.',
            'class_id.exists' => 'Lớp học đã chọn không hợp lệ.',
            'enrollment_year.integer' => 'Năm nhập học phải là số nguyên.',
            'enrollment_year.min' => 'Năm nhập học không hợp lệ.',
            'enrollment_year.max' => 'Năm nhập học không hợp lệ.',
            'dob.date' => 'Ngày sinh không đúng định dạng.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
        ]);

        // Sử dụng Transaction để đảm bảo tạo đồng bộ cả Tài khoản (tai_khoan) và Sinh viên (sinh_vien)
        DB::transaction(function () use ($data) {
            $classroom = Classroom::query()->lockForUpdate()->find($data['class_id']);

            if ($classroom === null) {
                throw ValidationException::withMessages(['class_id' => 'Lớp học đã chọn không hợp lệ.']);
            }

            [$studentCode] = StudentNumber::allocate($classroom->department_id);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'student',
            ]);

            $user->student()->create([
                'class_id' => $classroom->id,
                'student_code' => $studentCode,
                'enrollment_year' => (int) ($data['enrollment_year'] ?? 2026),
                'dob' => $data['dob'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]);
        }, 5);

        return redirect()->route('students.index')
            ->with('success', 'Thêm sinh viên và tài khoản thành công!');
    }

    /**
     * 4. Mở form chỉnh sửa thông tin sinh viên.
     */
    public function edit(Student $student)
    {
        $student->load('user');
        $classrooms = Classroom::orderBy('class_code')->get();

        return view('students.form', compact('student', 'classrooms'));
    }

    /**
     * 5. Cập nhật hồ sơ sinh viên và tài khoản liên kết.
     */
    public function update(Request $request, Student $student)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('tai_khoan', 'email')->ignore($student->user_id),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'class_id' => ['required', 'integer', 'exists:lop_hoc,id'],
            'enrollment_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'dob' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên sinh viên.',
            'email.required' => 'Vui lòng nhập địa chỉ email đăng nhập.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng cho tài khoản khác.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'class_id.required' => 'Vui lòng chọn lớp học.',
            'class_id.exists' => 'Lớp học đã chọn không hợp lệ.',
            'enrollment_year.integer' => 'Năm nhập học phải là số nguyên.',
            'enrollment_year.min' => 'Năm nhập học không hợp lệ.',
            'enrollment_year.max' => 'Năm nhập học không hợp lệ.',
            'dob.date' => 'Ngày sinh không đúng định dạng.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
        ]);

        DB::transaction(function () use ($data, $student) {
            $student = Student::query()->lockForUpdate()->findOrFail($student->id);
            $classrooms = Classroom::query()
                ->whereKey([$student->class_id, $data['class_id']])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $classroom = $classrooms->get($data['class_id']);

            if ($classroom === null) {
                throw ValidationException::withMessages(['class_id' => 'Lớp học đã chọn không hợp lệ.']);
            }

            $studentCode = $student->student_code;
            $previousClassroom = $classrooms->get($student->class_id);

            if ($classroom->department_id !== $previousClassroom?->department_id) {
                StudentNumber::rememberIssuedCodes($previousClassroom?->department_id, [$studentCode]);
                [$studentCode] = StudentNumber::allocate($classroom->department_id);
            }

            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
            ];

            // Chỉ cập nhật mật khẩu nếu Admin có nhập mật khẩu mới
            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }

            $student->user->update($userData);

            $student->update([
                'class_id' => $classroom->id,
                'student_code' => $studentCode,
                'enrollment_year' => (int) ($data['enrollment_year'] ?? ($student->enrollment_year ?: 2026)),
                'dob' => $data['dob'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]);
        }, 5);

        return redirect()->route('students.index')
            ->with('success', 'Cập nhật thông tin sinh viên thành công!');
    }

    /**
     * 6. Xóa sinh viên và tài khoản đăng nhập liên kết.
     */
    public function destroy(Student $student)
    {
        // Kiểm tra xem sinh viên đã có đăng ký môn học hoặc điểm danh chưa
        if ($student->courseRegistrations()->withTrashed()->exists() || $student->attendances()->exists() || $student->grades()->exists()
            || \App\Models\CourseRegistrationRequest::where('student_id', $student->id)->exists()) {
            return back()->withErrors([
                'delete' => 'Không thể xóa sinh viên này vì đã có dữ liệu đăng ký, điểm danh hoặc điểm.',
            ]);
        }

        DB::transaction(function () use ($student) {
            $student = Student::query()->lockForUpdate()->findOrFail($student->id);
            $classroom = Classroom::query()->lockForUpdate()->find($student->class_id);
            StudentNumber::rememberIssuedCodes($classroom?->department_id, [$student->student_code]);

            $user = $student->user;
            // Xóa hồ sơ sinh viên và tài khoản đăng nhập
            $student->delete();
            if ($user) {
                $user->delete();
            }
        }, 5);

        return redirect()->route('students.index')
            ->with('success', 'Xóa sinh viên thành công!');
    }
}
