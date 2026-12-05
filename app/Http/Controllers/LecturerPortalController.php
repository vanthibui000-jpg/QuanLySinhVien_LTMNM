<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\CourseSection;
use App\Models\CourseSectionEvent;
use App\Models\Lecturer;
use App\Models\Semester;
use App\Models\Subject;
use App\Support\WeeklyTimetable;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class LecturerPortalController extends Controller
{
    public function index(Request $request)
    {
        $lecturer = $this->lecturer($request);
        $input = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:hoc_ky,id'],
            'week' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $semesterId = $input['semester_id'] ?? null;
        $sectionQuery = $lecturer->courseSections()->whereNull('cancelled_at')
            ->when($semesterId, fn ($query) => $query->where('semester_id', $semesterId))
            ->with(['subject', 'semester', 'lecturer.user'])
            ->orderByDesc('semester_id')->orderBy('day_of_week')->orderBy('start_period')->orderBy('code');

        $semesters = Semester::whereIn('id', $lecturer->courseSections()->whereNull('cancelled_at')->select('semester_id'))
            ->orderByDesc('start_date')->orderBy('code')->get();
        $workspace = $request->route('workspace');

        if ($workspace === 'schedule') {
            $selectedSemester = $semesterId ? $semesters->firstWhere('id', $semesterId) : null;
            $selectedDate = WeeklyTimetable::selectedDate($input['week'] ?? null, $selectedSemester);
            $week = $selectedDate->startOfWeek(CarbonImmutable::MONDAY);
            $days = WeeklyTimetable::days($week, $this->scheduleEntries($sectionQuery->get()));

            return view('lecturer.portal', compact('lecturer', 'workspace', 'semesters', 'semesterId', 'selectedDate', 'week', 'days'));
        }

        $sectionQuery->withCount(['approvedRegistrations', 'sessions', 'announcements', 'grades',
            'grades as complete_grades_count' => fn ($grades) => $grades->whereNotNull('total_score')])
            ->withMax('sessions', 'date');

        if ($workspace === 'overview') {
            $sections = $sectionQuery->get();
            $now = now();
            $entries = $this->scheduleEntries($sections)->reject(fn ($entry) => $entry['exam'] ?? false);
            $lessons = WeeklyTimetable::days($now->toImmutable()->startOfDay(), $entries)
                ->flatMap(fn ($day) => $day['lessons']->map(fn ($entry) => ['date' => $day['date'], 'section' => $entry['section']]))
                ->filter(fn ($lesson) => $lesson['date']->copy()
                    ->setTimeFromTimeString(Subject::PERIOD_END_TIMES[$lesson['section']->end_period])->gt($now))
                ->take(5);
            $assignmentHistory = CourseSectionEvent::with(['courseSection.subject', 'courseSection.semester'])
                ->whereIn('action', ['assigned', 'reassigned'])
                ->where(fn ($query) => $query->where('details->before', $lecturer->id)->orWhere('details->after', $lecturer->id))
                ->when($semesterId, fn ($query) => $query->whereHas('courseSection', fn ($section) => $section->where('semester_id', $semesterId)))
                ->latest('id')->limit(5)->get();
            $notices = Announcement::with('courseSection')->whereIn('course_section_id', $sections->modelKeys())
                ->latestFirst()->limit(3)->get();

            return view('lecturer.portal', compact('lecturer', 'workspace', 'semesters', 'semesterId', 'sections', 'lessons', 'assignmentHistory', 'notices'));
        }

        $sections = $sectionQuery->paginate(12)->withQueryString();

        return view('lecturer.portal', compact('lecturer', 'workspace', 'semesters', 'semesterId', 'sections'));
    }

    public function roster(Request $request, CourseSection $courseSection)
    {
        $lecturer = $this->lecturer($request);
        abort_unless($courseSection->lecturer_id === $lecturer->id, 403);
        $input = $request->validate(['keyword' => ['nullable', 'string', 'max:100']]);
        $keyword = trim($input['keyword'] ?? '');
        $section = $courseSection->load(['subject', 'semester', 'lecturer.user'])->loadCount(['approvedRegistrations', 'sessions']);
        $registrations = $section->approvedRegistrations()->with(['student.user', 'student.classroom'])
            ->when($keyword !== '', fn ($query) => $query->whereHas('student', function ($students) use ($keyword) {
                $students->where(function ($student) use ($keyword) {
                    $student->where('student_code', 'like', '%'.$keyword.'%')
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$keyword.'%'));
                });
            }))->orderBy('student_id')->paginate(30)->withQueryString();

        return view('lecturer.roster', compact('section', 'registrations', 'keyword'));
    }

    public function announcements(Request $request, CourseSection $courseSection)
    {
        $lecturer = $this->lecturer($request);
        abort_unless($courseSection->lecturer_id === $lecturer->id, 403);
        $section = $courseSection->load(['subject', 'semester', 'lecturer.user'])->loadCount('approvedRegistrations');
        $notices = $section->announcements()->with('author')->latestFirst()->paginate(12);

        return view('lecturer.announcements', compact('section', 'notices'));
    }

    private function lecturer(Request $request): Lecturer
    {
        $lecturer = $request->user()->lecturer;
        abort_unless($lecturer, 403);

        return $lecturer;
    }

    private function scheduleEntries(Collection $sections): Collection
    {
        return $sections->flatMap(fn (CourseSection $section) => WeeklyTimetable::sectionEntries($section, [
            'semester' => $section->semester,
            'day_of_week' => $section->day_of_week,
            'start_period' => $section->start_period,
            'end_period' => $section->end_period,
            'title' => $section->subject->name,
            'code' => $section->code,
            'section' => $section,
        ]));
    }
}
