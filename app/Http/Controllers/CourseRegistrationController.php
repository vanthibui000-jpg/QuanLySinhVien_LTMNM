<?php

namespace App\Http\Controllers;

use App\Models\CourseRegistration;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CourseRegistrationController extends Controller
{
    /* =========================================================================
     | PHẦN 1: CHỨC NĂNG DÀNH CHO QUẢN TRỊ VIÊN (ADMIN)
     | ========================================================================= */

    /**
     * 1. Hiển thị danh sách đăng ký môn học của toàn bộ sinh viên (Admin).
     */
    public function adminIndex(Request $request)
    {
        $subjects = Subject::orderBy('semester')->orderBy('subject_code')->get();
        $students = Student::with('user')->orderBy('student_code')->get();
        $semesters = Semester::orderBy('code')->get();
        $currentSemester = $semesters->firstWhere('is_registration_open', true) ?? $semesters->first();

        $query = CourseRegistration::with(['student.user', 'student.classroom', 'subject'])
            ->orderBy('id', 'desc');

        // Lọc theo môn học
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        // Lọc theo trạng thái (pending / approved)
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Lọc theo học kỳ
        if ($request->filled('semester')) {
            $query->where('semester', $request->input('semester'));
        }

        $registrations = $query->paginate(10)->withQueryString();

        return view('registrations.admin_index', compact('registrations', 'subjects', 'students', 'semesters', 'currentSemester'));
    }

    /**
     * 2. Admin thêm mới đăng ký môn học cho sinh viên.
     */
    public function adminStore(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:sinh_vien,id'],
            'subject_id' => ['required', 'exists:mon_hoc,id'],
            'semester' => ['required', 'exists:hoc_ky,code'],
            'lecturer_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['pending', 'approved'])],
        ], [
            'student_id.required' => 'Vui lòng chọn sinh viên.',
            'student_id.exists' => 'Sinh viên không tồn tại.',
            'subject_id.required' => 'Vui lòng chọn môn học.',
            'subject_id.exists' => 'Môn học không tồn tại.',
            'semester.required' => 'Vui lòng chọn học kỳ.',
            'semester.exists' => 'Học kỳ không tồn tại.',
            'status.in' => 'Trạng thái không hợp lệ.',
        ]);

        $semester = trim($data['semester']);

        // Chỉ cho phép đăng ký môn học thuộc đúng học kỳ đã chọn
        $subject = Subject::where('id', $data['subject_id'])
            ->where('semester', $semester)
            ->first();

        if (!$subject) {
            return back()->withErrors([
                'subject_id' => 'Môn học đã chọn không thuộc học kỳ ' . $semester . '.',
            ])->withInput();
        }

        $lecturerName = isset($data['lecturer_name']) ? trim((string) $data['lecturer_name']) : '';
        if ($lecturerName !== '' && !empty($subject->lecturer_list) && !in_array($lecturerName, $subject->lecturer_list, true)) {
            return back()->withErrors([
                'lecturer_name' => 'Giảng viên đã chọn không phụ trách môn học này.',
            ])->withInput();
        }

        $chosenSchedule = $subject->scheduleForLecturer($lecturerName);

        // Kiểm tra trùng đăng ký (student_id + subject_id + semester) bằng Eloquent
        $exists = CourseRegistration::where('student_id', $data['student_id'])
            ->where('subject_id', $data['subject_id'])
            ->where('semester', $semester)
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'duplicate' => 'Sinh viên này đã đăng ký môn học đã chọn trong học kỳ ' . $semester . '.',
            ])->withInput();
        }

        // Kiểm tra trùng tiết học với các môn khác sinh viên đã đăng ký trong cùng học kỳ
        $conflict = CourseRegistration::findScheduleConflict(
            (int) $data['student_id'],
            $semester,
            $chosenSchedule['day_of_week'],
            $chosenSchedule['start_period'],
            $chosenSchedule['end_period']
        );

        if ($conflict) {
            $cSched = $conflict->effective_schedule;

            return back()->withErrors([
                'schedule_conflict' => sprintf(
                    'Trùng tiết học! Buổi học của GV %s (%s, %s: %s) bị trùng tiết với môn [%s - %s] (%s, %s · GV: %s) nên không thể đăng ký. Vui lòng chọn giảng viên có buổi học khác.',
                    $chosenSchedule['lecturer'],
                    $chosenSchedule['day_label'],
                    $chosenSchedule['period_label'],
                    $chosenSchedule['time_range'],
                    $conflict->subject?->subject_code,
                    $conflict->subject?->name,
                    $cSched['day_label'],
                    $cSched['period_label'],
                    $conflict->display_lecturer
                ),
            ])->withInput();
        }

        CourseRegistration::create([
            'student_id' => $data['student_id'],
            'subject_id' => $data['subject_id'],
            'semester' => $semester,
            'lecturer_name' => $chosenSchedule['lecturer'],
            'day_of_week' => $chosenSchedule['day_of_week'],
            'start_period' => $chosenSchedule['start_period'],
            'end_period' => $chosenSchedule['end_period'],
            'status' => $data['status'],
        ]);

        return redirect()->route('admin.registrations.index')
            ->with('success', 'Đã thêm đăng ký môn học cho sinh viên thành công!');
    }

    /**
     * 3. Admin duyệt hoặc cập nhật trạng thái đăng ký môn học.
     */
    public function updateStatus(Request $request, CourseRegistration $registration)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'approved'])],
        ]);

        $registration->update([
            'status' => $data['status'],
        ]);

        $message = $data['status'] === 'approved'
            ? 'Đã duyệt đăng ký môn học thành công!'
            : 'Đã chuyển trạng thái đăng ký về Chờ duyệt.';

        return redirect()->route('admin.registrations.index')
            ->with('success', $message);
    }

    /**
     * 4. Admin xóa lượt đăng ký môn học.
     */
    public function adminDestroy(CourseRegistration $registration)
    {
        $registration->delete();

        return redirect()->route('admin.registrations.index')
            ->with('success', 'Xóa bản ghi đăng ký môn học thành công!');
    }

    /* =========================================================================
     | PHẦN 2: CHỨC NĂNG DÀNH CHO SINH VIÊN (STUDENT)
     | ========================================================================= */

    /**
     * 5. Hiển thị trang đăng ký môn học của Sinh viên đang đăng nhập.
     */
    public function studentIndex()
    {
        $student = Auth::user()->student;

        if (!$student) {
            return redirect()->route('student.dashboard')->withErrors([
                'profile' => 'Tài khoản của bạn chưa có hồ sơ sinh viên nên không thể đăng ký môn học.',
            ]);
        }

        // Chỉ lấy duy nhất 1 học kỳ hiện tại đang mở đăng ký và các môn học thuộc học kỳ đó
        $currentSemester = Semester::open()->orderBy('code')->first();
        $openSemesters = $currentSemester ? collect([$currentSemester]) : collect();

        $subjects = $currentSemester
            ? Subject::forSemester($currentSemester->code)->orderBy('subject_code')->get()
            : collect();

        $registrations = $student->courseRegistrations()
            ->with(['subject', 'semesterInfo'])
            ->orderBy('id', 'desc')
            ->get();

        return view('registrations.student_index', compact('student', 'subjects', 'registrations', 'openSemesters', 'currentSemester'));
    }

    /**
     * 6. Sinh viên gửi yêu cầu đăng ký môn học mới (mặc định trạng thái 'pending').
     */
    public function studentStore(Request $request)
    {
        $student = Auth::user()->student;

        if (!$student) {
            abort(403, 'Không tìm thấy hồ sơ sinh viên.');
        }

        $data = $request->validate([
            'subject_id' => ['required', 'exists:mon_hoc,id'],
            'semester' => ['required', 'exists:hoc_ky,code'],
            'lecturer_name' => ['nullable', 'string', 'max:255'],
        ], [
            'subject_id.required' => 'Vui lòng chọn môn học cần đăng ký.',
            'subject_id.exists' => 'Môn học đã chọn không hợp lệ.',
            'semester.required' => 'Vui lòng chọn học kỳ.',
            'semester.exists' => 'Học kỳ không tồn tại.',
        ]);

        $semester = trim($data['semester']);

        // Chỉ được đăng ký vào duy nhất học kỳ hiện tại đang mở
        $currentSemester = Semester::open()->orderBy('code')->first();
        if (!$currentSemester || $currentSemester->code !== $semester) {
            return back()->withErrors([
                'semester' => 'Học kỳ ' . $semester . ' hiện không phải học kỳ đang mở đăng ký môn học.',
            ])->withInput();
        }

        // Chỉ cho phép đăng ký các môn học thuộc đúng học kỳ hiện tại đang mở
        $subject = Subject::where('id', $data['subject_id'])
            ->where('semester', $semester)
            ->first();

        if (!$subject) {
            return back()->withErrors([
                'subject_id' => 'Môn học đã chọn không mở trong học kỳ ' . $semester . '.',
            ])->withInput();
        }

        $lecturerName = isset($data['lecturer_name']) ? trim((string) $data['lecturer_name']) : '';
        if ($lecturerName !== '' && !empty($subject->lecturer_list) && !in_array($lecturerName, $subject->lecturer_list, true)) {
            return back()->withErrors([
                'lecturer_name' => 'Giảng viên đã chọn không phụ trách môn học này.',
            ])->withInput();
        }

        $chosenSchedule = $subject->scheduleForLecturer($lecturerName);

        // Kiểm tra sinh viên đã đăng ký môn này trong cùng học kỳ chưa
        $alreadyRegistered = $student->courseRegistrations()
            ->where('subject_id', $data['subject_id'])
            ->where('semester', $semester)
            ->exists();

        if ($alreadyRegistered) {
            return back()->withErrors([
                'duplicate' => 'Bạn đã đăng ký môn học này trong học kỳ ' . $semester . ' rồi.',
            ])->withInput();
        }

        // Kiểm tra trùng tiết học với các môn khác sinh viên đã đăng ký trong cùng học kỳ
        $conflict = CourseRegistration::findScheduleConflict(
            $student->id,
            $semester,
            $chosenSchedule['day_of_week'],
            $chosenSchedule['start_period'],
            $chosenSchedule['end_period']
        );

        if ($conflict) {
            $cSched = $conflict->effective_schedule;

            return back()->withErrors([
                'schedule_conflict' => sprintf(
                    'Trùng tiết học! Buổi học của GV %s (%s, %s: %s) bị trùng tiết với môn [%s - %s] (%s, %s · GV: %s) nên không thể đăng ký. Vui lòng chọn giảng viên có buổi học khác.',
                    $chosenSchedule['lecturer'],
                    $chosenSchedule['day_label'],
                    $chosenSchedule['period_label'],
                    $chosenSchedule['time_range'],
                    $conflict->subject?->subject_code,
                    $conflict->subject?->name,
                    $cSched['day_label'],
                    $cSched['period_label'],
                    $conflict->display_lecturer
                ),
            ])->withInput();
        }

        $student->courseRegistrations()->create([
            'subject_id' => $data['subject_id'],
            'semester' => $semester,
            'lecturer_name' => $chosenSchedule['lecturer'],
            'day_of_week' => $chosenSchedule['day_of_week'],
            'start_period' => $chosenSchedule['start_period'],
            'end_period' => $chosenSchedule['end_period'],
            'status' => 'pending',
        ]);

        return redirect()->route('student.registrations.index')
            ->with('success', 'Đăng ký môn học thành công! Vui lòng chờ Quản trị viên phê duyệt.');
    }

    /**
     * 7. Sinh viên hủy đăng ký môn học (chỉ được hủy khi trạng thái đang là 'pending').
     */
    public function studentDestroy(CourseRegistration $registration)
    {
        $student = Auth::user()->student;

        // Đảm bảo sinh viên chỉ được phép thao tác trên bản ghi của chính mình
        if (!$student || $registration->student_id !== $student->id) {
            abort(403, 'Bạn không có quyền hủy đăng ký này.');
        }

        // Chỉ cho phép hủy khi chưa được Admin phê duyệt
        if ($registration->status !== 'pending') {
            return back()->withErrors([
                'delete' => 'Không thể hủy môn học đã được Quản trị viên phê duyệt.',
            ]);
        }

        // Chỉ được hủy khi học kỳ vẫn đang mở đăng ký
        if (!Semester::open()->where('code', $registration->semester)->exists()) {
            return back()->withErrors([
                'delete' => 'Học kỳ ' . $registration->semester . ' đã khóa đăng ký nên không thể hủy môn.',
            ]);
        }

        $registration->delete();

        return redirect()->route('student.registrations.index')
            ->with('success', 'Đã hủy đăng ký môn học thành công!');
    }
}
