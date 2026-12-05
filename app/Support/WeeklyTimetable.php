<?php

namespace App\Support;

use App\Models\CourseSection;
use App\Models\Semester;
use App\Models\Subject;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class WeeklyTimetable
{
    public const SHIFTS = [
        'morning' => ['Sáng', 1, 6],
        'afternoon' => ['Chiều', 7, 12],
        'evening' => ['Tối', 13, 16],
    ];

    public static function selectedDate(?string $requestedDate, ?Semester $semester): CarbonImmutable
    {
        if ($requestedDate) {
            return CarbonImmutable::parse($requestedDate)->startOfDay();
        }

        $today = CarbonImmutable::today();
        if ($semester?->start_date?->gt($today)) {
            return $semester->start_date->toImmutable()->startOfDay();
        }

        if ($semester?->end_date?->lt($today)) {
            return $semester->end_date->toImmutable()->startOfDay();
        }

        return $today;
    }

    public static function sectionEntries(CourseSection $section, array $lesson): array
    {
        $entries = [$lesson + [
            'starts_on' => $section->teaching_starts_on,
            'ends_on' => $section->teaching_ends_on,
            'room' => $section->room,
        ]];

        if ($section->exam_date && $section->exam_start_period && $section->exam_end_period) {
            $entries[] = array_replace($lesson, [
                'day_of_week' => $section->exam_date->dayOfWeekIso + 1,
                'start_period' => $section->exam_start_period,
                'end_period' => $section->exam_end_period,
                'date' => $section->exam_date,
                'room' => $section->exam_room,
                'exam' => true,
            ]);
        }

        return $entries;
    }

    /**
     * Each entry has a day_of_week (2 for Monday), start_period, and semester.
     * Other fields stay available for the role-specific lesson display.
     */
    public static function days(CarbonImmutable $start, Collection $entries): Collection
    {
        $entriesByDay = $entries->groupBy('day_of_week');

        return collect(range(0, 6))->map(function (int $offset) use ($start, $entriesByDay) {
            $date = $start->addDays($offset);
            $dayOfWeek = $date->dayOfWeekIso + 1;
            $lessons = $entriesByDay->get($dayOfWeek, collect())
                ->filter(function (array $entry) use ($date) {
                    $semester = $entry['semester'];
                    if ($entry['exam'] ?? false) {
                        return $date->isSameDay($entry['date']);
                    }
                    $startsOn = $entry['starts_on'] ?? $semester?->start_date;
                    $endsOn = $entry['ends_on'] ?? $semester?->end_date;

                    return (! $startsOn || $date->gte($startsOn)) && (! $endsOn || $date->lte($endsOn));
                })
                ->sortBy('start_period')->values();

            $shifts = [];
            foreach (self::SHIFTS as $key => [, $first, $last]) {
                $shifts[$key] = $lessons->whereBetween('start_period', [$first, $last])->values();
            }

            return ['date' => $date, 'label' => Subject::dayLabelFor($dayOfWeek), 'lessons' => $lessons, 'shifts' => $shifts];
        });
    }
}
