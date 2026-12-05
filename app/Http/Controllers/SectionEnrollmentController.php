<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CourseRegistration;
use App\Models\CourseSection;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SectionEnrollmentController extends Controller
{
    public function studentStore(Request $request, CourseSection $courseSection)
    {
        $student = $request->user()->student;
        abort_unless($student, 403);

        $managed = DB::transaction(function () use ($request, $student, $courseSection) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            $semester = Semester::lockForUpdate()->findOrFail($section->semester_id);
            $this->requireRule($section->canEnroll(), 'Lớp học phần đã đóng đăng ký.');
            $allowed = $semester->registration_by_section
                ? in_array($semester->registrationPeriodFor($student)?->kind, ['standard', 'supplement'], true)
                : $semester->is_registration_open;
            $this->requireRule($allowed, 'Bạn không ở trong đợt đăng ký của học kỳ này.');

            $registration = $this->enroll($section, $semester, $student->id);
            if ($semester->registration_by_section) {
                $section->recordEvent($request->user(), 'student_registered', details: ['registration_id' => $registration->id]);
            }

            return $semester->registration_by_section;
        }, 5);

        return back()->with('success', $managed ? 'Đã đăng ký và giữ chỗ trong lớp học phần.' : 'Đã gửi đăng ký lớp học phần. Vui lòng chờ duyệt.');
    }

    public function adminStore(Request $request, CourseSection $courseSection)
    {
        $data = $request->validate(['student_id' => ['required', 'exists:sinh_vien,id']]);

        $managed = DB::transaction(function () use ($request, $courseSection, $data) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            $semester = Semester::lockForUpdate()->findOrFail($section->semester_id);
            $registration = $this->enroll($section, $semester, $data['student_id']);
            if ($semester->registration_by_section) {
                $section->recordEvent($request->user(), 'student_registered', details: ['registration_id' => $registration->id]);
            }

            return $semester->registration_by_section;
        }, 5);

        return back()->with('success', $managed ? 'Đã thêm sinh viên vào danh sách lớp.' : 'Đã thêm đăng ký. Duyệt để đưa sinh viên vào danh sách lớp.');
    }

    private function enroll(CourseSection $section, Semester $semester, int $studentId): CourseRegistration
    {
        $this->requireRule($section->grade_status === 'draft' && $section->cancelled_at === null, 'Danh sách lớp đã khóa hoặc lớp đã bị hủy.');
        Student::lockForUpdate()->findOrFail($studentId);
        $this->checkSeat($section);

        $this->requireRule(! CourseRegistration::where('student_id', $studentId)->where('subject_id', $section->subject_id)
            ->where('semester', $semester->code)->exists(), 'Sinh viên đã đăng ký môn này trong học kỳ.');
        $this->requireRule(! Grade::where('student_id', $studentId)->where('subject_id', $section->subject_id)
            ->where('semester', $semester->code)->exists(), 'Sinh viên đã có điểm của môn này trong học kỳ.');
        $this->checkSchedule($section, $studentId);
        if ($semester->registration_by_section) {
            $this->checkEligibility($section, $semester, $studentId);
        }

        return $section->registrations()->create($this->schedule($section) + [
            'student_id' => $studentId,
            'subject_id' => $section->subject_id,
            'semester' => $semester->code,
            'status' => $semester->registration_by_section ? 'approved' : 'pending',
        ]);
    }

    private function checkEligibility(CourseSection $section, Semester $semester, int $studentId): void
    {
        $condition = $semester->registrationConditions()->where('student_id', $studentId)->first();
        if ($condition?->hold_reason) {
            $this->requireRule(false, 'Đăng ký đang bị tạm khóa. '.$condition->hold_reason);
        }

        $prerequisites = $section->subject->prerequisites()->get(['mon_hoc.id', 'mon_hoc.name']);
        $passed = Grade::published()->beforeSemester($semester)->where('student_id', $studentId)
            ->whereIn('subject_id', $prerequisites->modelKeys())->where('total_score', '>=', Grade::PASS_SCORE)->pluck('subject_id');
        $missing = $prerequisites->whereNotIn('id', $passed)->pluck('name');
        $this->requireRule($missing->isEmpty(), 'Chưa đạt học phần tiên quyết: '.$missing->implode(', ').'.');

        if ($condition?->maximum_credits !== null) {
            $credits = $this->enrolledCredits($semester, $studentId) + $section->subject->credits;
            $this->requireRule($credits <= $condition->maximum_credits, 'Vượt giới hạn '.$condition->maximum_credits.' tín chỉ của học kỳ.');
        }
    }

    private function enrolledCredits(Semester $semester, int $studentId): int
    {
        return $semester->courseRegistrations()->where('student_id', $studentId)->where('status', 'approved')
            ->with('subject:id,credits')->get()->sum('subject.credits');
    }

    public function approve(CourseRegistration $registration)
    {
        DB::transaction(function () use ($registration) {
            [$section, $registration] = $this->lockedEnrollment($registration);
            $this->requireRule($section->grade_status === 'draft', 'Danh sách lớp đã khóa để duyệt điểm.');

            if ($registration->status === 'pending') {
                Student::lockForUpdate()->findOrFail($registration->student_id);
                $this->checkSeat($section);
                $this->checkSchedule($section, $registration->student_id);
                if ($section->semester->registration_by_section) {
                    $this->checkEligibility($section, $section->semester, $registration->student_id);
                }
                $registration->update(['status' => 'approved']);
            }
        }, 5);

        return back()->with('success', 'Đã duyệt đăng ký lớp học phần.');
    }

    public function move(Request $request, CourseRegistration $registration)
    {
        $data = $request->validate([
            'target_id' => ['required', 'exists:lop_hoc_phan,id', Rule::notIn([$registration->course_section_id])],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $registration, $data) {
            abort_unless($registration->course_section_id, 404);
            $sections = CourseSection::whereKey([$registration->course_section_id, $data['target_id']])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $sections[$registration->course_section_id];
            $target = $sections[$data['target_id']];
            $registration = CourseRegistration::where('course_section_id', $source->id)->lockForUpdate()->findOrFail($registration->id);
            Student::lockForUpdate()->findOrFail($registration->student_id);

            $this->requireRule($source->subject_id === $target->subject_id && $source->semester_id === $target->semester_id,
                'Chỉ chuyển giữa các lớp cùng môn và cùng học kỳ.');
            $this->requireRule($source->grade_status === 'draft' && $target->grade_status === 'draft',
                'Chỉ chuyển khi cả hai lớp còn ở trạng thái nháp.');
            $this->requireRule($source->cancelled_at === null && $target->cancelled_at === null, 'Một trong hai lớp đã bị hủy.');
            $this->requireRule(! $this->hasLearningRecords($registration), 'Đăng ký đã có điểm hoặc điểm danh.');

            if ($registration->status === 'approved') {
                $this->checkSeat($target);
            }
            $this->checkSchedule($target, $registration->student_id);

            $registration->update($this->schedule($target) + ['course_section_id' => $target->id]);
            $details = ['registration_id' => $registration->id, 'before' => $source->code, 'after' => $target->code];
            $source->recordEvent($request->user(), 'registration_moved', $data['reason'], $details);
            $target->recordEvent($request->user(), 'registration_moved', $data['reason'], $details);
        }, 5);

        return back()->with('success', 'Đã chuyển lớp học phần.');
    }

    public function adminDestroy(Request $request, CourseRegistration $registration)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($request, $registration, $data) {
            [$section, $registration] = $this->lockedEnrollment($registration);
            $this->requireRule($section->grade_status === 'draft', 'Danh sách lớp đã khóa để duyệt điểm.');
            $this->requireRule(! $this->hasLearningRecords($registration), 'Đăng ký đã có điểm hoặc điểm danh.');
            $section->recordEvent($request->user(), 'registration_removed', $data['reason'], [
                'registration_id' => $registration->id,
                'student_code' => $registration->student->student_code,
                'status' => $registration->status,
            ]);

            if ($section->semester->registration_by_section) {
                $registration->archive('cancelled');
            } else {
                $registration->forceDelete();
            }
        }, 5);

        return back()->with('success', 'Đã hủy đăng ký lớp học phần.');
    }

    public function studentDestroy(Request $request, CourseRegistration $registration)
    {
        abort_unless($request->user()->student?->id === $registration->student_id, 403);

        $reason = DB::transaction(function () use ($request, $registration) {
            [$section, $registration] = $this->lockedEnrollment($registration);
            $semester = Semester::lockForUpdate()->findOrFail($section->semester_id);
            $student = Student::lockForUpdate()->findOrFail($registration->student_id);
            $this->requireRule($section->grade_status === 'draft' && $section->snapshot_revision === null, 'Danh sách lớp đã khóa. Liên hệ Phòng Đào tạo.');

            if (! $semester->registration_by_section) {
                $this->requireRule($registration->status === 'pending', 'Sinh viên chỉ được hủy đăng ký đang chờ duyệt.');
                $registration->forceDelete();

                return 'cancelled';
            }

            $period = $semester->registrationPeriodFor($student)?->kind;
            $this->requireRule($period === 'standard' || ($period === 'withdrawal' && $registration->status === 'approved'),
                'Chỉ được hủy trong đợt chính hoặc rút trong đợt rút học phần.');
            $isWithdrawal = $period === 'withdrawal';
            if ($isWithdrawal) {
                $this->validateWithdrawal($semester, $registration);
            } else {
                $this->requireRule(! $this->hasLearningRecords($registration), 'Đăng ký đã có điểm hoặc điểm danh.');
            }

            $reason = $isWithdrawal ? 'withdrawn' : 'cancelled';
            $registration->archive($reason);
            $section->recordEvent($request->user(), 'student_'.$reason, details: ['registration_id' => $registration->id]);

            return $reason;
        }, 5);

        return back()->with('success', CourseRegistration::END_LABELS[$reason].'.');
    }

    private function validateWithdrawal(Semester $semester, CourseRegistration $registration): void
    {
        $condition = $semester->registrationConditions()->where('student_id', $registration->student_id)->first();
        $this->requireRule($condition?->fees_paid === true, 'Phòng Đào tạo chưa xác nhận học phí. Gửi yêu cầu hỗ trợ nếu bạn đã hoàn tất.');
        $this->requireRule(! Grade::where('student_id', $registration->student_id)->where('subject_id', $registration->subject_id)
            ->where('semester', $semester->code)->exists(), 'Học phần đã có bảng điểm. Liên hệ Phòng Đào tạo để được xem xét.');

    }

    public function linkLegacy(Request $request, CourseSection $courseSection)
    {
        $data = $request->validate([
            'registration_id' => ['required', 'exists:dang_ky_mon_hoc,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($courseSection, $request, $data) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            $registration = CourseRegistration::whereNull('course_section_id')->lockForUpdate()->findOrFail($data['registration_id']);
            $this->requireRule($section->grade_status === 'draft' && $section->cancelled_at === null, 'Danh sách lớp đã khóa hoặc lớp đã bị hủy.');
            $this->requireRule($section->subject_id === $registration->subject_id && $section->semester->code === $registration->semester,
                'Đăng ký cũ phải cùng môn và học kỳ.');
            $this->requireRule(! $this->hasLearningRecords($registration), 'Đăng ký đã có lịch sử học tập và được giữ ở dữ liệu cũ.');
            Student::lockForUpdate()->findOrFail($registration->student_id);

            if ($registration->status === 'approved') {
                $this->checkSeat($section);
            }
            $this->checkSchedule($section, $registration->student_id);

            $before = $registration->effective_schedule;
            $registration->update($this->schedule($section) + ['course_section_id' => $section->id]);
            $section->recordEvent($request->user(), 'legacy_linked', $data['reason'], [
                'registration_id' => $registration->id,
                'before' => $before['summary'],
                'after' => $section->schedule_label,
            ]);
        }, 5);

        return back()->with('success', 'Đã liên kết đăng ký cũ với lớp học phần.');
    }

    private function lockedEnrollment(CourseRegistration $registration): array
    {
        abort_unless($registration->course_section_id, 404);
        $section = CourseSection::lockForUpdate()->findOrFail($registration->course_section_id);
        $this->requireRule($section->cancelled_at === null, 'Lớp học phần đã bị hủy.');

        return [$section, $section->registrations()->lockForUpdate()->findOrFail($registration->id)];
    }

    private function schedule(CourseSection $section): array
    {
        return [
            'lecturer_name' => $section->lecturer->user->name,
            'day_of_week' => $section->day_of_week,
            'start_period' => $section->start_period,
            'end_period' => $section->end_period,
        ];
    }

    private function checkSeat(CourseSection $section): void
    {
        $this->requireRule($section->approvedRegistrations()->count() < $section->capacity,
            'Lớp học phần đã đủ sĩ số.');
    }

    private function checkSchedule(CourseSection $section, int $studentId): void
    {
        $conflict = CourseRegistration::findScheduleConflict(
            $studentId, $section->semester->code, $section->day_of_week,
            $section->start_period, $section->end_period, $section->subject_id
        );

        $this->requireRule(! $conflict, 'Lịch học bị trùng với môn đã đăng ký trong học kỳ.');
    }

    private function hasLearningRecords(CourseRegistration $registration): bool
    {
        if (Grade::where('student_id', $registration->student_id)->where('subject_id', $registration->subject_id)
            ->where('semester', $registration->semester)->exists()) {
            return true;
        }

        $semester = $registration->semesterInfo;

        return Attendance::where('student_id', $registration->student_id)->where('subject_id', $registration->subject_id)
            ->where(function ($query) use ($registration, $semester) {
                $query->where('course_registration_id', $registration->id)
                    ->orWhere(function ($legacy) use ($semester) {
                        $legacy->whereNull('course_session_id');
                        if ($semester?->start_date && $semester->end_date) {
                            $legacy->whereBetween('date', [$semester->start_date->toDateString(), $semester->end_date->toDateString()]);
                        }
                    });
            })->exists();
    }

    private function requireRule(bool $allowed, string $message): void
    {
        if (! $allowed) {
            throw ValidationException::withMessages(['registration' => $message]);
        }
    }
}
