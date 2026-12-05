<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CourseSection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TeachingController extends Controller
{
    private const EDIT_DAYS = 7;

    public function attendance(Request $request, CourseSection $courseSection)
    {
        $this->authorizeSection($request, $courseSection);
        $input = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $input['date'] ?? $courseSection->sessions()->latest('date')->first()?->date->toDateString()
            ?? now()->toDateString();

        $section = $courseSection->load(['subject', 'semester', 'lecturer.user']);
        $sessions = $section->sessions()->latest('date')->get();
        $registrations = $section->approvedRegistrations()->with(['student.user', 'student.classroom'])
            ->orderBy('student_id')->paginate(50)->withQueryString();
        $existing = $section->sessions()->whereDate('date', $date)->first()?->attendances()
            ->pluck('status', 'course_registration_id') ?? collect();
        $warnings = Attendance::absenceWarnings(courseSectionId: $section->id)->keyBy(fn ($row) => $row->student?->id);
        $admin = $request->user()->role === 'admin';
        $editDays = self::EDIT_DAYS;
        $page = $registrations->currentPage();
        $notices = $admin ? $section->announcements()->latestFirst()->take(5)->get() : collect();

        return view('course-sections.attendance', compact('section', 'registrations', 'sessions', 'date', 'existing', 'warnings', 'admin', 'editDays', 'page', 'notices'));
    }

    public function saveAttendance(Request $request, CourseSection $courseSection)
    {
        $this->authorizeSection($request, $courseSection);
        $admin = $request->user()->role === 'admin';
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'page' => ['nullable', 'integer', 'min:1'],
            'attendances' => ['required', 'array', 'min:1'],
            'attendances.*' => ['required', Rule::in(['present', 'late', 'absent'])],
            'reason' => [$admin ? 'required' : 'nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $courseSection, $data, $admin) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            $this->authorizeSection($request, $section);
            $date = Carbon::createFromFormat('!Y-m-d', $data['date']);
            $semester = $section->semester;
            $startsOn = $section->teaching_starts_on ?? $semester->start_date;
            $endsOn = $section->teaching_ends_on ?? $semester->end_date;

            if ($date->dayOfWeekIso + 1 !== $section->day_of_week ||
                ($startsOn && $date->lt($startsOn)) ||
                ($endsOn && $date->gt($endsOn))) {
                throw ValidationException::withMessages(['date' => 'Chọn ngày đúng thứ học và trong thời gian dạy của lớp.']);
            }

            if (! $admin && ($date->lt(today()->subDays(self::EDIT_DAYS)) || $section->grade_status !== 'draft')) {
                throw ValidationException::withMessages(['date' => 'Đã hết thời hạn điểm danh hoặc lớp đang khóa để duyệt điểm. Liên hệ Phòng Đào tạo.']);
            }

            $registrations = $section->approvedRegistrations()->get()->keyBy('id');
            if (array_diff(array_keys($data['attendances']), $registrations->keys()->all())) {
                throw ValidationException::withMessages(['attendances' => 'Danh sách điểm danh chứa đăng ký ngoài danh sách đã duyệt.']);
            }

            $session = $section->sessions()->whereDate('date', $data['date'])->first() ?? $section->sessions()->create(['date' => $data['date']]);
            $before = $session->attendances()->pluck('status', 'course_registration_id')->all();
            $legacyExists = Attendance::whereNull('course_session_id')->where('subject_id', $section->subject_id)
                ->whereDate('date', $data['date'])->whereIn('student_id', $registrations->only(array_keys($data['attendances']))->pluck('student_id'))->exists();
            if ($legacyExists) {
                throw ValidationException::withMessages(['attendances' => 'Ngày này đã có dữ liệu điểm danh cũ. Cần đối soát trước khi lưu.']);
            }

            foreach ($data['attendances'] as $id => $status) {
                $session->attendances()->updateOrCreate(['course_registration_id' => $id], [
                    'student_id' => $registrations[$id]->student_id,
                    'subject_id' => $section->subject_id,
                    'status' => $status,
                    'date' => $data['date'],
                ]);
            }

            if ($admin) {
                $section->recordEvent($request->user(), 'attendance_adjusted', $data['reason'], [
                    'date' => $data['date'],
                    'before' => array_intersect_key($before, $data['attendances']),
                    'after' => $data['attendances'],
                ]);
            }
        }, 5);

        return redirect()->route('section-attendance.show', [$courseSection, 'date' => $data['date'], 'page' => $data['page'] ?? 1])
            ->with('success', 'Đã lưu điểm danh lớp học phần.');
    }

    public function announce(Request $request, CourseSection $courseSection)
    {
        $this->authorizeSection($request, $courseSection);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($request, $courseSection, $data) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            $this->authorizeSection($request, $section);
            $section->announcements()->create($data + ['user_id' => $request->user()->id]);
        }, 5);

        return back()->with('success', 'Đã gửi thông báo cho lớp học phần.');
    }

    private function authorizeSection(Request $request, CourseSection $section): void
    {
        abort_if($section->cancelled_at, 409, 'Lớp học phần đã bị hủy.');
        $user = $request->user();
        abort_unless($user->role === 'admin' || $user->lecturer?->id === $section->lecturer_id, 403);
    }
}
