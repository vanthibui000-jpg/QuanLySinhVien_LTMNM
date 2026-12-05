<?php

namespace App\Http\Controllers;

use App\Models\CourseRegistration;
use App\Models\CourseSection;
use App\Models\Lecturer;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CourseSectionController extends Controller
{
    public function index(Request $request)
    {
        $query = CourseSection::with(['subject', 'semester', 'lecturer.user'])
            ->withCount(['approvedRegistrations', 'sessions', 'registrations as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->when($request->integer('semester_id'), fn ($q, $id) => $q->where('semester_id', $id))
            ->when($request->integer('lecturer_id'), fn ($q, $id) => $q->where('lecturer_id', $id))
            ->when($request->filled('grade_status'), fn ($q) => $q->where('grade_status', $request->input('grade_status')))
            ->when($request->boolean('pending'), fn ($q) => $q->whereHas('registrations', fn ($registration) => $registration->where('status', 'pending')));

        return view('course-sections.index', [
            'sections' => $query->orderByDesc('semester_id')->orderBy('code')->paginate(20)->withQueryString(),
            'semesters' => Semester::orderBy('code')->get(),
            'lecturers' => Lecturer::with('user')->orderBy('code')->get(),
        ]);
    }

    public function create()
    {
        return $this->form(new CourseSection(['registration_open' => true, 'capacity' => 40]));
    }

    public function store(Request $request)
    {
        $section = $this->save($request, new CourseSection);

        return redirect()->route('course-sections.show', $section)->with('success', 'Đã mở lớp học phần.');
    }

    public function show(CourseSection $courseSection)
    {
        $section = $courseSection->load(['subject', 'semester', 'lecturer.user']);
        $registrations = $section->registrations()->with(['student.user', 'student.classroom'])
            ->orderBy('status')->orderBy('id')->get();
        $students = Student::with('user')->orderBy('student_code')->get();
        $otherSections = CourseSection::with('lecturer.user')->where('subject_id', $section->subject_id)
            ->where('semester_id', $section->semester_id)->whereKeyNot($section->id)
            ->operational()->where('grade_status', 'draft')->orderBy('code')->get();
        $events = $section->events()->with('user')->orderByDesc('id')->paginate(20);
        $legacyRegistrations = CourseRegistration::whereNull('course_section_id')->where('subject_id', $section->subject_id)
            ->where('semester', $section->semester->code)->with(['student', 'subject'])->orderBy('id')->get();

        return view('course-sections.show', compact('section', 'registrations', 'students', 'otherSections', 'events', 'legacyRegistrations'));
    }

    public function edit(CourseSection $courseSection)
    {
        return $this->form($courseSection);
    }

    public function update(Request $request, CourseSection $courseSection)
    {
        $section = $this->save($request, $courseSection);

        return redirect()->route('course-sections.show', $section)->with('success', 'Đã cập nhật lớp học phần.');
    }

    public function cancel(Request $request, CourseSection $courseSection)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($request, $courseSection, $data) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            $eligible = $section->semester->registration_by_section && $section->snapshot_revision === null
                && $section->cancelled_at === null && $section->grade_status === 'draft'
                && ! $section->sessions()->exists() && ! $section->grades()->exists();
            if (! $eligible) {
                throw ValidationException::withMessages(['reason' => 'Chỉ hủy lớp theo đợt đăng ký khi lớp chưa có buổi học hoặc điểm.']);
            }

            $registrations = $section->registrations()->lockForUpdate()->get();
            foreach ($registrations as $registration) {
                $registration->archive('class_cancelled');
            }

            $section->update(['registration_open' => false, 'cancelled_at' => now(), 'cancellation_reason' => $data['reason']]);
            $section->recordEvent($request->user(), 'class_cancelled', $data['reason'], ['affected_students' => $registrations->count()]);
        }, 5);

        return back()->with('success', 'Đã hủy lớp. Sinh viên có thể chọn lớp khác trong đợt còn hiệu lực.');
    }

    private function form(CourseSection $section)
    {
        return view('course-sections.form', [
            'section' => $section,
            'semesters' => Semester::orderBy('code')->get(),
            'subjects' => Subject::orderBy('subject_code')->get(),
            'lecturers' => Lecturer::with('user')->orderBy('code')->get(),
            'lockedSchedule' => $section->exists && $section->registrations()->exists(),
        ]);
    }

    private function save(Request $request, CourseSection $section): CourseSection
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'alpha_dash:ascii', 'max:30', Rule::unique('lop_hoc_phan')
                ->where('semester_id', $request->integer('semester_id'))->ignore($section->id)],
            'semester_id' => ['required', 'exists:hoc_ky,id'],
            'subject_id' => ['required', 'exists:mon_hoc,id'],
            'lecturer_id' => ['required', 'exists:giang_vien,id'],
            'day_of_week' => ['required', 'integer', 'between:2,8'],
            'start_period' => ['required', 'integer', 'between:1,16'],
            'end_period' => ['required', 'integer', 'between:1,16', 'gte:start_period'],
            'capacity' => ['required', 'integer', 'between:1,10000'],
            'registration_open' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'room' => ['nullable', 'string', 'max:120'],
            'teaching_starts_on' => ['nullable', 'required_with:teaching_ends_on', 'date_format:Y-m-d'],
            'teaching_ends_on' => ['nullable', 'required_with:teaching_starts_on', 'date_format:Y-m-d', 'after_or_equal:teaching_starts_on'],
            'exam_date' => ['nullable', 'required_with:exam_start_period,exam_end_period,exam_room', 'date_format:Y-m-d'],
            'exam_start_period' => ['nullable', 'required_with:exam_date', 'integer', 'between:1,16'],
            'exam_end_period' => ['nullable', 'required_with:exam_date', 'integer', 'between:1,16', 'gte:exam_start_period'],
            'exam_room' => ['nullable', 'string', 'max:120'],
        ]);

        return DB::transaction(function () use ($data, $section, $request) {
            $section = $section->exists ? CourseSection::lockForUpdate()->findOrFail($section->id) : $section;
            abort_if($section->cancelled_at, 409, 'Lớp học phần đã bị hủy.');
            $previousLecturerId = $section->lecturer_id;
            Lecturer::lockForUpdate()->findOrFail($data['lecturer_id']);

            $section->fill($data);
            $semester = Semester::findOrFail($section->semester_id);
            foreach (['teaching_starts_on', 'teaching_ends_on', 'exam_date'] as $field) {
                $date = $section->$field;
                if ($date && (($semester->start_date && $date->lt($semester->start_date))
                    || ($semester->end_date && $date->gt($semester->end_date)))) {
                    throw ValidationException::withMessages([$field => 'Ngày phải nằm trong thời gian của học kỳ.']);
                }
            }
            if ($section->exists && $section->grade_status !== 'draft') {
                $section->registration_open = false;
            }
            if ($section->exists && $section->registrations()->exists()) {
                if ($section->isDirty(['semester_id', 'subject_id', 'day_of_week', 'start_period', 'end_period'])) {
                    throw ValidationException::withMessages(['subject_id' => 'Lớp đã có đăng ký. Giữ nguyên môn, kỳ và lịch của lớp.']);
                }
                if ($section->capacity < $section->approvedRegistrations()->count()) {
                    throw ValidationException::withMessages(['capacity' => 'Sĩ số tối đa phải đủ cho các đăng ký đã duyệt.']);
                }
            }

            $reassigned = $previousLecturerId && $section->isDirty('lecturer_id');
            if ($reassigned && empty($data['reason'])) {
                throw ValidationException::withMessages(['reason' => 'Vui lòng ghi lý do đổi giảng viên.']);
            }

            $overlaps = CourseSection::where('semester_id', $section->semester_id)
                ->whereNull('cancelled_at')
                ->where('lecturer_id', $section->lecturer_id)
                ->where('day_of_week', $section->day_of_week)
                ->where('start_period', '<=', $section->end_period)
                ->where('end_period', '>=', $section->start_period)
                ->when($section->exists, fn ($q) => $q->whereKeyNot($section->id))->exists();

            if ($overlaps) {
                throw ValidationException::withMessages(['lecturer_id' => 'Giảng viên đã có lớp trùng tiết trong học kỳ này.']);
            }

            if ($section->exam_date && $this->examConflicts($section)) {
                throw ValidationException::withMessages(['exam_date' => 'Ca thi trùng với lịch của giảng viên, phòng thi hoặc sinh viên trong lớp.']);
            }

            $section->save();

            if ($section->wasRecentlyCreated || $reassigned) {
                $section->recordEvent(
                    $request->user(),
                    $reassigned ? 'reassigned' : 'assigned',
                    $data['reason'] ?? null,
                    ['before' => $previousLecturerId, 'after' => $section->lecturer_id]
                );
            }

            return $section;
        }, 5);
    }

    private function examConflicts(CourseSection $section): bool
    {
        $roster = $section->exists ? $section->approvedRegistrations()->pluck('student_id') : collect();

        return CourseSection::whereNull('cancelled_at')->whereDate('exam_date', $section->exam_date)
            ->where('exam_start_period', '<=', $section->exam_end_period)->where('exam_end_period', '>=', $section->exam_start_period)
            ->when($section->exists, fn ($query) => $query->whereKeyNot($section->id))
            ->where(function ($query) use ($section, $roster) {
                $query->where('lecturer_id', $section->lecturer_id)
                    ->when($section->exam_room, fn ($query, $room) => $query->orWhere('exam_room', $room));
                if ($roster->isNotEmpty()) {
                    $query->orWhereHas('approvedRegistrations', fn ($students) => $students->whereIn('student_id', $roster));
                }
            })->exists();
    }
}
