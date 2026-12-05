<?php

namespace App\Http\Controllers;

use App\Models\CourseRegistration;
use App\Models\CourseSection;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SectionGradeController extends Controller
{
    public const SCORES = [
        'attendance_score' => 'Chuyên cần',
        'midterm_score' => 'Giữa kỳ',
        'final_score' => 'Cuối kỳ',
    ];

    public function show(Request $request, CourseSection $courseSection)
    {
        $this->authorizeView($request, $courseSection);
        $section = $courseSection->load(['subject', 'semester', 'lecturer.user']);
        $registrations = $section->approvedRegistrations()->with('student.user')->orderBy('student_id')->paginate(50);
        $grades = $section->grades()->whereIn('course_registration_id', $registrations->pluck('id'))->get()->keyBy('course_registration_id');
        $scores = self::SCORES;
        $admin = $request->user()->role === 'admin';
        $events = $section->events()->with('user')->whereIn('action', [
            'submitted', 'returned', 'approved', 'published', 'correction_requested', 'grade_corrected', 'correction_declined',
        ])->orderByDesc('id')->get();
        $resolved = $events->filter(fn ($event) => in_array($event->action, ['grade_corrected', 'correction_declined'], true))
            ->map(fn ($event) => $event->details['request_id'] ?? null)->filter();
        $corrections = $events->where('action', 'correction_requested')
            ->reject(fn ($event) => $resolved->contains($event->id));

        return view('course-sections.grades', compact('section', 'registrations', 'grades', 'scores', 'admin', 'events', 'corrections'));
    }

    public function save(Request $request, CourseSection $courseSection)
    {
        $this->authorizeLecturer($request, $courseSection);
        $rules = ['grades' => ['required', 'array', 'min:1'], 'grades.*' => ['array:'.implode(',', array_keys(self::SCORES))]];
        foreach (array_keys(self::SCORES) as $field) {
            $rules['grades.*.'.$field] = ['present', 'nullable', 'numeric', 'between:0,10', 'decimal:0,2'];
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($request, $courseSection, $data) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            $this->authorizeLecturer($request, $section);
            $this->requireRule($section->grade_status === 'draft', 'Chỉ chỉnh sửa bảng điểm ở trạng thái nháp.');

            $registrations = $section->approvedRegistrations()->get()->keyBy('id');
            $this->requireRule(! array_diff(array_keys($data['grades']), $registrations->keys()->all()), 'Bảng điểm chứa đăng ký ngoài lớp.');

            foreach ($data['grades'] as $registrationId => $scores) {
                $registration = $registrations[$registrationId];
                $grade = $section->grades()->where('course_registration_id', $registration->id)->first();
                if (! $grade && count(array_filter($scores, fn ($score) => $score !== null)) === 0) {
                    continue;
                }

                $this->requireRule(! Grade::whereNull('course_section_id')->where('student_id', $registration->student_id)
                    ->where('subject_id', $section->subject_id)->where('semester', $registration->semester)->exists(),
                    'Đã có điểm cũ của sinh viên trong kỳ. Liên hệ Phòng Đào tạo để đối soát.');
                $section->grades()->updateOrCreate(['course_registration_id' => $registration->id], $scores + [
                    'student_id' => $registration->student_id,
                    'subject_id' => $section->subject_id,
                    'semester' => $registration->semester,
                ]);
            }
        }, 5);

        return back()->with('success', 'Đã lưu điểm nháp.');
    }

    public function submit(Request $request, CourseSection $courseSection)
    {
        $this->authorizeLecturer($request, $courseSection);

        DB::transaction(function () use ($request, $courseSection) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            $this->authorizeLecturer($request, $section);
            $this->requireRule($section->grade_status === 'draft', 'Bảng điểm đã được gửi.');
            $this->requireRule(! $section->registrations()->where('status', 'pending')->exists(), 'Vẫn còn đăng ký chờ duyệt. Liên hệ Phòng Đào tạo.');
            $ids = $section->approvedRegistrations()->pluck('id');
            $complete = $section->grades()->whereIn('course_registration_id', $ids)->whereNotNull('total_score')->count();
            $this->requireRule($ids->isNotEmpty() && $complete === $ids->count(), 'Cần đủ ba đầu điểm cho mọi sinh viên đã duyệt trước khi gửi.');
            $section->update(['grade_status' => 'review', 'return_reason' => null, 'registration_open' => false]);
            $section->recordEvent($request->user(), 'submitted');
        }, 5);

        return back()->with('success', 'Đã gửi bảng điểm cho Phòng Đào tạo.');
    }

    public function review(Request $request, CourseSection $courseSection)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['return', 'approve', 'publish'])],
            'reason' => ['required_if:action,return', 'nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $courseSection, $data) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            [$from, $to, $event] = match ($data['action']) {
                'return' => ['review', 'draft', 'returned'],
                'approve' => ['review', 'approved', 'approved'],
                'publish' => ['approved', 'published', 'published'],
            };
            $this->requireRule($section->grade_status === $from, 'Trạng thái bảng điểm đã thay đổi. Vui lòng tải lại trang.');
            $section->update([
                'grade_status' => $to,
                'return_reason' => $data['action'] === 'return' ? $data['reason'] : null,
                'published_at' => $to === 'published' ? now() : null,
            ]);
            $section->recordEvent($request->user(), $event, $data['reason'] ?? null);
        }, 5);

        return back()->with('success', 'Đã cập nhật trạng thái bảng điểm.');
    }

    public function requestCorrection(Request $request, CourseSection $courseSection, CourseRegistration $registration)
    {
        $this->authorizeLecturer($request, $courseSection);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($request, $courseSection, $registration, $data) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            $this->authorizeLecturer($request, $section);
            $this->publishedGrade($section, $registration);
            $section->recordEvent($request->user(), 'correction_requested', $data['reason'], [
                'registration_id' => $registration->id,
            ]);
        }, 5);

        return back()->with('success', 'Đã gửi yêu cầu điều chỉnh điểm.');
    }

    public function correct(Request $request, CourseSection $courseSection, CourseRegistration $registration)
    {
        $rules = [
            'reason' => ['required', 'string', 'max:1000'],
            'request_id' => ['nullable', 'integer'],
            'action' => ['required', Rule::in(['correct', 'decline'])],
        ];
        foreach (array_keys(self::SCORES) as $field) {
            $rules[$field] = ['exclude_if:action,decline', 'required', 'numeric', 'between:0,10', 'decimal:0,2'];
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($request, $courseSection, $registration, $data) {
            $section = CourseSection::lockForUpdate()->findOrFail($courseSection->id);
            $grade = $this->publishedGrade($section, $registration);
            $requestId = $data['request_id'] ?? null;
            if ($requestId) {
                $correction = $section->events()->where('action', 'correction_requested')->findOrFail($requestId);
                $this->requireRule($correction->details['registration_id'] === $registration->id &&
                    ! $section->events()->whereIn('action', ['grade_corrected', 'correction_declined'])
                        ->where('details->request_id', $correction->id)->exists(),
                    'Yêu cầu điều chỉnh không còn hiệu lực.');
            }

            $details = ['registration_id' => $registration->id, 'request_id' => $requestId];
            if ($data['action'] === 'decline') {
                $this->requireRule((bool) $requestId, 'Chọn yêu cầu điều chỉnh cần từ chối.');
                $section->recordEvent($request->user(), 'correction_declined', $data['reason'], $details);

                return;
            }

            $fields = [...array_keys(self::SCORES), 'total_score'];
            $before = $grade->only($fields);
            $grade->update(array_intersect_key($data, self::SCORES));
            $section->recordEvent($request->user(), 'grade_corrected', $data['reason'], $details + [
                'before' => $before,
                'after' => $grade->only($fields),
            ]);
        }, 5);

        return back()->with('success', 'Đã xử lý điều chỉnh điểm.');
    }

    private function publishedGrade(CourseSection $section, CourseRegistration $registration): Grade
    {
        $this->requireRule($section->grade_status === 'published', 'Chỉ gửi điều chỉnh cho bảng điểm đã công bố.');

        return $section->grades()->where('course_registration_id', $registration->id)->firstOrFail();
    }

    private function authorizeView(Request $request, CourseSection $section): void
    {
        abort_if($section->cancelled_at, 409, 'Lớp học phần đã bị hủy.');
        if ($request->user()->role !== 'admin') {
            $this->authorizeLecturer($request, $section);
        }
    }

    private function authorizeLecturer(Request $request, CourseSection $section): void
    {
        abort_if($section->cancelled_at, 409, 'Lớp học phần đã bị hủy.');
        abort_unless($request->user()->role === 'lecturer' && $request->user()->lecturer?->id === $section->lecturer_id, 403);
    }

    private function requireRule(bool $allowed, string $message): void
    {
        if (! $allowed) {
            throw ValidationException::withMessages(['grades' => $message]);
        }
    }
}
