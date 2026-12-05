<?php

namespace App\Http\Controllers;

use App\Models\CourseRegistration;
use App\Models\CourseRegistrationRequest;
use App\Models\CourseSection;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CourseRegistrationController extends Controller
{
    private const REGISTRATION_MODES = [
        'new' => 'Học mới',
        'retake' => 'Học lại',
        'improve' => 'Học cải thiện',
    ];

    /* =========================================================================
     | PHẦN 1: CHỨC NĂNG DÀNH CHO QUẢN TRỊ VIÊN (ADMIN)
     | ========================================================================= */

    /**
     * 1. Hiển thị danh sách đăng ký môn học của toàn bộ sinh viên (Admin).
     */
    public function adminIndex(Request $request)
    {
        $subjects = Subject::whereDoesntHave('courseSections', fn ($q) => $q->operational()->whereHas('semester', fn ($term) => $term->whereColumn('hoc_ky.code', 'mon_hoc.semester')))
            ->whereHas('semesterInfo', fn ($term) => $term->where('registration_by_section', false))
            ->withLegacyOffering()
            ->orderBy('semester')->orderBy('subject_code')->get();
        $students = Student::with('user')->orderBy('student_code')->get();
        $semesters = Semester::orderBy('code')->get();
        $currentSemester = $semesters->firstWhere('is_registration_open', true) ?? $semesters->first();

        $query = CourseRegistration::with(['student.user', 'student.classroom', 'subject'])
            ->whereNull('course_section_id')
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
        if (Semester::where('code', $semester)->where('registration_by_section', true)->exists()) {
            return back()->withErrors(['semester' => 'Học kỳ này đăng ký theo lớp học phần.'])->withInput();
        }

        // Chỉ cho phép đăng ký môn học thuộc đúng học kỳ đã chọn
        $subject = Subject::where('id', $data['subject_id'])
            ->where('semester', $semester)
            ->first();

        if (!$subject) {
            return back()->withErrors([
                'subject_id' => 'Môn học đã chọn không thuộc học kỳ ' . $semester . '.',
            ])->withInput();
        }

        if ($subject->courseSections()->operational()->whereHas('semester', fn ($q) => $q->where('code', $semester))->exists()) {
            return back()->withErrors(['subject_id' => 'Môn này đã mở theo lớp học phần. Vui lòng chọn lớp học phần.'])->withInput();
        }

        if (! $subject->lecturer_list && $subject->curriculumEntry()->exists()) {
            return back()->withErrors(['subject_id' => 'Môn này chưa có giảng viên hoặc ca học để đăng ký.'])->withInput();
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
        abort_unless($registration->course_section_id === null, 403);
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
        abort_unless($registration->course_section_id === null, 403);
        if (Grade::where('student_id', $registration->student_id)->where('subject_id', $registration->subject_id)
            ->where('semester', $registration->semester)->exists()) {
            return back()->withErrors(['delete' => 'Đăng ký đã có bảng điểm.']);
        }
        $registration->forceDelete();

        return redirect()->route('admin.registrations.index')
            ->with('success', 'Xóa bản ghi đăng ký môn học thành công!');
    }

    /* =========================================================================
     | PHẦN 2: CHỨC NĂNG DÀNH CHO SINH VIÊN (STUDENT)
     | ========================================================================= */

    /**
     * 5. Hiển thị trang đăng ký môn học của Sinh viên đang đăng nhập.
     */
    public function studentIndex(Request $request)
    {
        $student = Auth::user()->student;

        if (!$student) {
            return redirect()->route('student.dashboard')->withErrors([
                'profile' => 'Tài khoản của bạn chưa có hồ sơ sinh viên nên không thể đăng ký môn học.',
            ]);
        }

        $input = $request->validate([
            'semester' => ['nullable', 'string', 'exists:hoc_ky,code'],
            'mode' => ['nullable', Rule::in(array_keys(self::REGISTRATION_MODES))],
            'subject' => ['nullable', 'integer', 'min:1'],
            'section' => ['nullable', 'integer', 'min:1'],
            'no_conflict' => ['nullable', 'boolean'],
            'request_subject' => ['nullable', 'integer', 'exists:mon_hoc,id'],
            'request_reason' => ['nullable', Rule::in(array_keys(CourseRegistrationRequest::REASONS))],
        ]);
        $semesterOptions = Semester::with('registrationPeriods')->orderBy('code')->get();
        $activeManaged = $semesterOptions->first(fn (Semester $semester) => $semester->registration_by_section && $semester->registrationPeriodFor($student));
        $openLegacy = $semesterOptions->first(fn (Semester $semester) => ! $semester->registration_by_section && $semester->is_registration_open);
        $studySemester = $semesterOptions->first(fn (Semester $semester) => $semester->registration_by_section
            && $semester->start_date && $semester->end_date && today()->betweenIncluded($semester->start_date, $semester->end_date));
        $selectedSemester = isset($input['semester']) ? $semesterOptions->firstWhere('code', $input['semester'])
            : ($activeManaged ?? $openLegacy ?? $studySemester ?? $semesterOptions->first(fn (Semester $semester) => $semester->registration_by_section));

        if ($selectedSemester?->registration_by_section) {
            return $this->sectionRegistration($student, $selectedSemester, $semesterOptions, $input);
        }

        $currentSemester = $selectedSemester?->is_registration_open ? $selectedSemester : null;
        $openSemesters = $currentSemester ? collect([$currentSemester]) : collect();

        $subjects = $currentSemester
            ? Subject::forSemester($currentSemester->code)
                ->withLegacyOffering()
                ->whereDoesntHave('courseSections', fn ($q) => $q->operational()->where('semester_id', $currentSemester->id))
                ->orderBy('subject_code')->get()
            : collect();

        $sections = CourseSection::acceptingRegistrations()->with(['subject', 'semester', 'lecturer.user'])
            ->where('semester_id', $currentSemester?->id)
            ->withCount('approvedRegistrations')->orderBy('code')->get();

        $registrations = $student->courseRegistrations()
            ->with(['subject', 'semesterInfo', 'courseSection.lecturer.user'])
            ->when(isset($input['semester']), fn ($query) => $query->where('semester', $selectedSemester->code))
            ->orderBy('id', 'desc')
            ->get();

        return view('registrations.student_index', compact('student', 'subjects', 'sections', 'registrations', 'openSemesters', 'currentSemester', 'semesterOptions', 'selectedSemester'));
    }

    private function sectionRegistration(Student $student, Semester $semester, Collection $semesterOptions, array $input)
    {
        $selectedSemester = $semester;
        $modes = self::REGISTRATION_MODES;
        $mode = $input['mode'] ?? 'new';
        $noConflict = (bool) ($input['no_conflict'] ?? false);
        $period = $semester->registrationPeriodFor($student);
        $periods = $semester->registrationPeriods->filter(fn ($entry) => $entry->enrollment_year === null || $entry->enrollment_year === $student->enrollment_year);
        $canRegister = in_array($period?->kind, ['standard', 'supplement'], true);
        $nextPeriod = $periods->first(fn ($entry) => in_array($entry->kind, ['standard', 'supplement'], true) && $entry->opens_at->isFuture());
        $condition = $semester->registrationConditions()->where('student_id', $student->id)->first();
        $registrations = $student->courseRegistrations()->where('semester', $semester->code)
            ->with(['subject', 'courseSection.lecturer.user'])->latest('id')->get();
        $archived = $student->courseRegistrations()->onlyTrashed()->where('semester', $semester->code)
            ->with(['subject', 'courseSection'])->latest('deleted_at')->get();
        $requests = CourseRegistrationRequest::where('student_id', $student->id)->where('semester_id', $semester->id)
            ->with('subject')->latest()->get();
        $requestSubjects = Subject::orderBy('subject_code')->get(['id', 'subject_code', 'name']);
        $credits = $registrations->where('status', 'approved')->sum('subject.credits');

        $subjects = $sections = $choices = collect();
        $selectedSubject = $selectedChoice = null;

        if ($canRegister) {
            $scores = $student->grades()->published()->beforeSemester($semester)->whereNotNull('total_score')
                ->selectRaw('subject_id, MAX(total_score) AS best_score')->groupBy('subject_id')->pluck('best_score', 'subject_id');
            $knownSubjects = $scores->keys();
            $eligibleIds = match ($mode) {
                'retake' => $scores->filter(fn ($score) => $score < Grade::PASS_SCORE)->keys(),
                'improve' => $scores->filter(fn ($score) => $score >= Grade::PASS_SCORE)->keys(),
                default => $semester->subjects()->pluck('id')->merge(
                    CourseSection::operational()->where('semester_id', $semester->id)->distinct()->pluck('subject_id')
                )->unique()->diff($knownSubjects),
            };
            $currentGrades = $student->grades()->where('semester', $semester->code)->pluck('subject_id');
            $subjects = Subject::whereKey($eligibleIds->diff($registrations->pluck('subject_id'))->diff($currentGrades)->all())
                ->with(['prerequisites', 'curriculumEntry.electiveGroup'])
                ->withCount(['courseSections as published_sections_count' => fn ($query) => $query->operational()->where('semester_id', $semester->id)])
                ->orderBy('subject_code')->get();
            $selectedSubject = isset($input['subject']) ? $subjects->find((int) $input['subject']) : null;
            $selectedSubject ??= $subjects->first(fn (Subject $subject) => $subject->published_sections_count > 0) ?? $subjects->first();

            if ($selectedSubject) {
                $missing = $selectedSubject->prerequisites->whereNotIn('id', $scores->filter(fn ($score) => $score >= Grade::PASS_SCORE)->keys())->pluck('name');
                $sections = CourseSection::operational()->where('semester_id', $semester->id)->where('subject_id', $selectedSubject->id)
                    ->with('lecturer.user')->withCount('approvedRegistrations')->orderBy('code')->get()
                    ->map(function (CourseSection $section) use ($selectedSubject, $condition, $registrations, $credits, $missing) {
                        $conflict = $registrations->first(fn (CourseRegistration $record) => $record->overlaps($section->day_of_week, $section->start_period, $section->end_period));
                        $state = match (true) {
                            ! $section->canEnroll() => 'Đã đóng lớp',
                            $section->approved_registrations_count >= $section->capacity => 'Đủ sĩ số',
                            filled($condition?->hold_reason) => 'Đăng ký đang bị tạm khóa',
                            $missing->isNotEmpty() => 'Thiếu tiên quyết: '.$missing->implode(', '),
                            $conflict !== null => 'Trùng lịch với '.$conflict->subject->name,
                            $condition?->maximum_credits !== null && $credits + $selectedSubject->credits > $condition->maximum_credits => 'Vượt giới hạn tín chỉ',
                            default => null,
                        };

                        return ['section' => $section, 'state' => $state, 'conflict' => $conflict];
                    });
                $choices = $noConflict ? $sections->reject(fn ($choice) => $choice['conflict'] !== null) : $sections;
                if (isset($input['section'])) {
                    $selectedChoice = $choices->first(fn ($choice) => $choice['section']->id === (int) $input['section']);
                }
            }
        }

        return view('registrations.managed', compact('selectedSemester', 'semesterOptions', 'period', 'periods', 'canRegister', 'nextPeriod',
            'condition', 'registrations', 'archived', 'requests', 'requestSubjects', 'credits', 'modes', 'mode', 'noConflict',
            'subjects', 'selectedSubject', 'sections', 'choices', 'selectedChoice'));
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

        if ($subject->courseSections()->operational()->whereHas('semester', fn ($q) => $q->where('code', $semester))->exists()) {
            return back()->withErrors(['subject_id' => 'Môn này đã mở theo lớp học phần. Vui lòng chọn lớp học phần.'])->withInput();
        }

        if (! $subject->lecturer_list && $subject->curriculumEntry()->exists()) {
            return back()->withErrors(['subject_id' => 'Môn này chưa có giảng viên hoặc ca học để đăng ký.'])->withInput();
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
        abort_unless($registration->course_section_id === null, 403);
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

        $registration->forceDelete();

        return redirect()->route('student.registrations.index')
            ->with('success', 'Đã hủy đăng ký môn học thành công!');
    }
}
