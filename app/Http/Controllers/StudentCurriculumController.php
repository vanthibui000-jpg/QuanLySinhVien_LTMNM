<?php

namespace App\Http\Controllers;

use App\Models\CurriculumSubject;
use App\Models\Grade;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class StudentCurriculumController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['semester' => ['nullable', 'integer', 'between:1,8']]);
        $student = $request->user()->student;
        $hasFramework = $student?->classroom?->department?->department_code === 'CNTT';
        $semesters = $hasFramework
            ? CurriculumSubject::with(['subject', 'electiveGroup'])->orderBy('semester_number')->orderBy('position')->get()->groupBy('semester_number')
            : collect();

        if ($semesters->isEmpty()) {
            return view('student.curriculum', compact('semesters'));
        }

        $selectedSemester = (int) ($data['semester'] ?? $semesters->keys()->first());
        abort_unless($semesters->has($selectedSemester), 404);

        $bestScores = $student->grades()->published()->whereNotNull('total_score')
            ->selectRaw('subject_id, MAX(total_score) as best_score')
            ->groupBy('subject_id')->pluck('best_score', 'subject_id');
        $passedSubjects = $bestScores->filter(fn ($score) => $score >= Grade::PASS_SCORE)->keys()->all();

        $requirements = $semesters->map(fn (Collection $subjects) => $subjects
            ->groupBy(fn (CurriculumSubject $entry) => $entry->elective_group_id ?? 0)
            ->map(fn (Collection $entries) => $this->summarizeGroup($entries, $passedSubjects)));
        $allGroups = $requirements->flatMap(fn ($groups) => $groups->values());
        $required = $allGroups->whereNull('elective_group');
        $electives = $allGroups->whereNotNull('elective_group');
        $groups = $requirements[$selectedSemester];

        return view('student.curriculum', compact('semesters', 'selectedSemester', 'bestScores', 'required', 'electives', 'groups'));
    }

    private function summarizeGroup(Collection $entries, array $passedSubjects): array
    {
        $group = $entries->first()->electiveGroup;
        $degreeEntries = $entries->where('counts_toward_degree', true);
        $passedCredits = $degreeEntries->whereIn('subject_id', $passedSubjects)->sum('subject.credits');
        $groupEarned = $entries->whereIn('subject_id', $passedSubjects)->sum('subject.credits');

        return [
            'entries' => $entries,
            'elective_group' => $group,
            'degree_required' => $group ? ($group->counts_toward_degree ? $group->required_credits : 0) : $degreeEntries->sum('subject.credits'),
            'degree_earned' => $group ? ($group->counts_toward_degree ? min($passedCredits, $group->required_credits) : 0) : $passedCredits,
            'group_earned' => $group ? min($groupEarned, $group->required_credits) : 0,
        ];
    }
}
