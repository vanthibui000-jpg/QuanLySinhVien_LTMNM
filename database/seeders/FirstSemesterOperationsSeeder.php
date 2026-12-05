<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\CourseRegistration;
use App\Models\CourseSection;
use App\Models\CurriculumSubject;
use App\Models\Department;
use App\Models\Grade;
use App\Models\Lecturer;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class FirstSemesterOperationsSeeder extends Seeder
{
    private const NEW_PREFIX = 'K26-HK1-';

    private const EARLY_RESULTS = ['0101002298', '0101100984'];

    private const EXAM_DAYS = [
        '0101001657' => ['2026-12-21', '2026-12-22'],
        '0101007641' => ['2026-12-23', '2026-12-24'],
        '0101100651' => ['2026-12-25', '2026-12-26'],
        '0101101922' => ['2026-12-28', '2026-12-29'],
        '0101101923' => ['2026-12-30', '2026-12-31'],
        '0101101924' => ['2027-01-04', '2027-01-05'],
    ];

    private array $studentSlots = [];

    private array $teacherSlots = [];

    private array $roomSlots = [];

    private array $teacherExams = [];

    private array $examRooms = [];

    private array $studentExams = [];

    private array $examStudySlots = [];

    private array $examTeachingSlots = [];

    private array $registeredSubjects = [];

    private array $sectionSeats = [];

    public function run(): void
    {
        $connection = DB::connection();
        if (! app()->environment('testing') && (! app()->isLocal()
            || $connection->getConfig('host') !== '127.0.0.1' || $connection->getDatabaseName() !== 'qlsinhvien_lophoc')) {
            throw new RuntimeException('Dữ liệu học vụ mô phỏng chỉ được nạp vào MySQL local của dự án.');
        }

        DB::transaction(function () {
            $semester = Semester::where('code', 'HK1')->lockForUpdate()->firstOrFail();
            if ($semester->start_date?->format('Y') !== '2026') {
                throw new RuntimeException('HK1 không thuộc lịch của khóa 2026.');
            }

            $department = Department::where('department_code', 'CNTT')->firstOrFail();
            $admin = User::where('role', 'admin')->oldest('id')->firstOrFail();
            $students = Student::where('enrollment_year', 2026)
                ->whereHas('classroom', fn ($classroom) => $classroom->where('department_id', $department->id))
                ->orderBy('student_code')->get();
            $subjects = Subject::forSemester('HK1')->whereHas('curriculumEntry')->orderBy('subject_code')->get();
            if ($students->isEmpty() || $subjects->count() !== 8) {
                throw new RuntimeException('Cần có danh sách sinh viên khóa 2026 và đủ 8 học phần HK1 trước khi nạp.');
            }

            $staff = $this->staff($department);
            $this->loadSchedule($semester);
            $this->linkHistory($semester, $subjects, $staff);

            $sections = $semester->courseSections()->where('code', 'like', self::NEW_PREFIX.'%')
                ->whereNull('cancelled_at')->withCount('approvedRegistrations')->get();
            $this->sectionSeats = $sections->pluck('approved_registrations_count', 'id')->all();
            foreach ($students->groupBy('class_id')->values() as $cohortIndex => $cohort) {
                foreach ($subjects->sortByDesc('periods_per_session')->values() as $subjectIndex => $subject) {
                    $this->placeStudents($cohort, $subject, $semester, $staff, $sections, $cohortIndex + $subjectIndex);
                }
            }

            $today = CarbonImmutable::today();
            $this->indexExamConstraints($semester, $staff);
            foreach ($sections->load(['subject', 'lecturer.user']) as $section) {
                $this->seedTeaching($section, $today, $admin);
            }

            Announcement::firstOrCreate(['title' => 'Học kỳ 1 năm học 2026–2027 trên cổng local', 'course_section_id' => null], [
                'user_id' => $admin->id,
                'content' => "Dữ liệu HK1 bổ sung trên cổng local gồm lớp, lịch, phòng, điểm danh và điểm mô phỏng của khóa CNTT 2026. Lịch thi mô phỏng bám đợt công bố 21/12/2026–10/01/2027. Kết quả chính thức và lịch thi cá nhân xem trên cổng HUIT. Các bản ghi trước khi bổ sung vẫn được lưu.",
            ]);
        });
    }

    private function staff(Department $department): Collection
    {
        $names = CurriculumSubject::whereNotNull('lead_lecturer_name')->orderBy('lead_lecturer_name')
            ->distinct()->pluck('lead_lecturer_name');
        $existing = Lecturer::with('user')->get()->keyBy(fn (Lecturer $lecturer) => $this->staffKey($lecturer->user->name));

        return $names->mapWithKeys(function (string $name) use ($department, $existing) {
            $displayName = $this->personName($name);
            $key = $this->staffKey($displayName);
            if ($existing->has($key)) {
                return [$key => $existing->get($key)];
            }

            $email = $key.'@congdaotao.test';
            if (User::where('email', $email)->exists()) {
                throw new RuntimeException("Tên đăng nhập local {$email} đã được sử dụng.");
            }

            $user = User::create(['name' => $displayName, 'email' => $email, 'role' => 'lecturer', 'password' => Str::random(36)]);
            $profile = $user->lecturer()->create([
                'code' => 'GV-'.strtoupper(substr(hash('sha256', $key), 0, 10)),
                'department_id' => $department->id,
            ]);

            return [$key => $profile->setRelation('user', $user)];
        });
    }

    private function personName(string $value): string
    {
        $name = preg_replace('/^(?:(?:PGS|GS|TS|ThS|NCS|KS|CN)\.\s*)+/iu', '', trim($value));

        return Str::squish(preg_replace('/\s*\((?:NCS|NCV)\)$/iu', '', $name));
    }

    private function staffKey(string $name): string
    {
        return Str::slug($this->personName($name));
    }

    private function loadSchedule(Semester $semester): void
    {
        $this->studentSlots = $this->teacherSlots = $this->roomSlots = $this->registeredSubjects = [];

        foreach ($semester->courseSections()->whereNull('cancelled_at')->orderBy('id')->lockForUpdate()->get() as $section) {
            $slot = [$section->day_of_week, $section->start_period, $section->end_period];
            $this->teacherSlots[$section->lecturer_id][] = $slot;
            if ($section->room) {
                $this->roomSlots[$section->room][] = $slot;
            }
        }

        foreach ($semester->courseRegistrations()->withTrashed()->with(['subject', 'courseSection.lecturer.user'])->get() as $registration) {
            $this->registeredSubjects[$registration->student_id][$registration->subject_id] = true;
            if (! $registration->trashed()) {
                $schedule = $registration->effective_schedule;
                $this->studentSlots[$registration->student_id][] = [$schedule['day_of_week'], $schedule['start_period'], $schedule['end_period']];
            }
        }
    }

    private function indexExamConstraints(Semester $semester, Collection $staff): void
    {
        $this->teacherExams = $this->examRooms = $this->studentExams = $this->examStudySlots = $this->examTeachingSlots = [];
        foreach ($semester->courseSections()->whereNull('cancelled_at')->get() as $section) {
            $startsOn = $section->teaching_starts_on ?? $semester->start_date;
            $endsOn = $section->teaching_ends_on ?? $semester->end_date;
            if ($endsOn->gte('2026-12-21')) {
                $this->examTeachingSlots[$section->lecturer_id][] = [
                    $section->day_of_week, $section->start_period, $section->end_period,
                    $startsOn->toDateString(), $endsOn->toDateString(),
                ];
            }
            if ($section->exam_date && $section->exam_start_period && $section->exam_end_period) {
                $this->reserveExam($section, $section->approvedRegistrations()->pluck('student_id')->all());
            }
        }

        $records = $semester->courseRegistrations()->with(['subject', 'courseSection.lecturer.user'])
            ->where(fn ($query) => $query->where('status', 'approved')->orWhereNull('course_section_id'))->get();
        foreach ($records as $record) {
            $endsOn = $record->courseSection?->teaching_ends_on ?? $semester->end_date;
            if ($endsOn->lt('2026-12-21')) {
                continue;
            }
            $startsOn = $record->courseSection?->teaching_starts_on ?? $semester->start_date;
            $schedule = $record->effective_schedule;
            $slot = [
                $schedule['day_of_week'], $schedule['start_period'], $schedule['end_period'],
                $startsOn->toDateString(), $endsOn->toDateString(),
            ];
            $this->examStudySlots[$record->student_id][] = $slot;
            if (! $record->course_section_id && $record->lecturer_name) {
                $lecturer = $staff->get($this->staffKey($record->lecturer_name));
                if ($lecturer) {
                    $this->examTeachingSlots[$lecturer->id][implode('|', $slot)] = $slot;
                }
            }
        }
    }

    private function linkHistory(Semester $semester, Collection $subjects, Collection $staff): void
    {
        $groups = $semester->courseRegistrations()->whereNull('course_section_id')->whereIn('subject_id', $subjects->modelKeys())
            ->whereNotNull('lecturer_name')->whereNotNull('day_of_week')->whereNotNull('start_period')->whereNotNull('end_period')
            ->orderBy('id')->get()->groupBy(fn (CourseRegistration $row) => implode('|', [
                $row->subject_id, $row->lecturer_name, $row->day_of_week, $row->start_period, $row->end_period,
            ]));

        foreach ($groups as $identity => $roster) {
            $first = $roster->first();
            $lecturer = $staff->get($this->staffKey($first->lecturer_name));
            $slot = [$first->day_of_week, $first->start_period, $first->end_period];
            if (! $lecturer || ! $this->available($this->teacherSlots[$lecturer->id] ?? [], $slot)) {
                continue;
            }

            $studentIds = $roster->pluck('student_id');
            $grades = Grade::where('semester', $semester->code)->where('subject_id', $first->subject_id)
                ->whereIn('student_id', $studentIds)->whereNull('course_section_id')->get();
            $attendance = DB::table('diem_danh')->where('subject_id', $first->subject_id)->whereIn('student_id', $studentIds)
                ->whereBetween('date', [$semester->start_date->toDateString(), $semester->end_date->toDateString()])
                ->whereNull('course_registration_id')->whereNull('course_session_id')->get();

            $section = $semester->courseSections()->create([
                'code' => 'K26-DS-'.strtoupper(substr(hash('sha256', $identity), 0, 12)),
                'subject_id' => $first->subject_id, 'lecturer_id' => $lecturer->id,
                'day_of_week' => $slot[0], 'start_period' => $slot[1], 'end_period' => $slot[2],
                'capacity' => max(60, $roster->count()), 'registration_open' => false,
                'grade_status' => $grades->isEmpty() ? 'draft' : 'published', 'snapshot_revision' => '78a6c3a',
            ]);
            $this->teacherSlots[$lecturer->id][] = $slot;

            $rosterByStudent = $roster->keyBy('student_id');
            $semester->courseRegistrations()->whereIn('id', $roster->modelKeys())->update(['course_section_id' => $section->id]);
            foreach ($grades as $grade) {
                DB::table('diem')->where('id', $grade->id)->update([
                    'course_section_id' => $section->id,
                    'course_registration_id' => $rosterByStudent[$grade->student_id]->id,
                ]);
            }

            foreach ($attendance->groupBy('date') as $date => $records) {
                if (CarbonImmutable::parse($date)->dayOfWeekIso + 1 !== $slot[0]) {
                    continue;
                }
                $session = $section->sessions()->firstOrCreate(['date' => $date]);
                foreach ($records as $record) {
                    DB::table('diem_danh')->where('id', $record->id)->update([
                        'course_session_id' => $session->id,
                        'course_registration_id' => $rosterByStudent[$record->student_id]->id,
                    ]);
                }
            }
        }
    }

    private function placeStudents(Collection $students, Subject $subject, Semester $semester, Collection $staff, Collection $sections, int $rotation): void
    {
        $waiting = $students->reject(fn (Student $student) => isset($this->registeredSubjects[$student->id][$subject->id]));
        if ($waiting->isEmpty()) {
            return;
        }

        $openCapacity = $sections->where('subject_id', $subject->id)->where('grade_status', 'draft');
        foreach ($openCapacity as $section) {
            $slot = [$section->day_of_week, $section->start_period, $section->end_period];
            $fit = $this->studentsFreeAt($waiting, $slot)->take(max(0, $section->capacity - $this->sectionSeats[$section->id]));
            $this->register($section, $semester, $fit, $slot);
            $waiting = $waiting->diff($fit);
        }

        $preferred = array_map($this->staffKey(...), $subject->lecturer_list);
        $generalCourses = ['0101001657', '0101002298', '0101100651'];
        $teachers = in_array($subject->subject_code, $generalCourses, true) ? $staff->only($preferred) : $staff;
        $capacity = $subject->practice_hours > 0 ? 30 : 60;
        $slots = $this->slots($subject, $rotation);

        while ($waiting->isNotEmpty()) {
            $teachers = $teachers->sortBy(fn (Lecturer $teacher, string $key) => [
                count($this->teacherSlots[$teacher->id] ?? []), ! in_array($key, $preferred, true), $key,
            ]);
            $options = collect($slots)->map(fn (array $slot) => [$slot, $this->studentsFreeAt($waiting, $slot)->take($capacity)])
                ->sortByDesc(fn (array $option) => $option[1]->count());
            $created = false;
            foreach ($options as [$slot, $fit]) {
                if ($fit->isEmpty()) {
                    break;
                }
                $lecturer = $teachers->first(fn (Lecturer $teacher) => $this->available($this->teacherSlots[$teacher->id] ?? [], $slot));
                if (! $lecturer) {
                    continue;
                }
                $section = $this->newSection($semester, $subject, $lecturer, $sections, $slot, $capacity);
                $this->register($section, $semester, $fit, $slot);
                $waiting = $waiting->diff($fit);
                $created = true;
                break;
            }

            if (! $created) {
                throw new RuntimeException("Không xếp được ca học phần {$subject->subject_code} cho một nhóm sinh viên.");
            }
        }
    }

    private function slots(Subject $subject, int $rotation): array
    {
        $periods = Subject::STANDARD_SLOTS_BY_LENGTH[$subject->periods_per_session] ?? [[1, 3], [7, 9]];
        $slots = [];
        foreach (range(2, 7) as $day) {
            foreach ($periods as [$start, $end]) {
                $slots[] = [$day, $start, $end];
            }
        }
        $offset = $rotation % count($slots);

        return array_merge(array_slice($slots, $offset), array_slice($slots, 0, $offset));
    }

    private function studentsFreeAt(Collection $students, array $slot): Collection
    {
        return $students->filter(fn (Student $student) => $this->available($this->studentSlots[$student->id] ?? [], $slot));
    }

    private function available(array $bookings, array $slot): bool
    {
        foreach ($bookings as [$day, $start, $end]) {
            if ($day === $slot[0] && $start <= $slot[2] && $end >= $slot[1]) {
                return false;
            }
        }

        return true;
    }

    private function newSection(Semester $semester, Subject $subject, Lecturer $lecturer, Collection $sections, array $slot, int $capacity): CourseSection
    {
        $number = 1;
        do {
            $code = self::NEW_PREFIX.$subject->subject_code.'-'.str_pad((string) $number++, 2, '0', STR_PAD_LEFT);
        } while ($semester->courseSections()->where('code', $code)->exists());

        $roomPrefix = $subject->practice_hours > 0 ? 'Phòng máy local ' : 'Phòng local ';
        $roomNumber = 1;
        do {
            $room = $roomPrefix.str_pad((string) $roomNumber++, 2, '0', STR_PAD_LEFT);
        } while (! $this->available($this->roomSlots[$room] ?? [], $slot));

        $earlyResults = in_array($subject->subject_code, self::EARLY_RESULTS, true);
        $section = $semester->courseSections()->create([
            'code' => $code, 'subject_id' => $subject->id, 'lecturer_id' => $lecturer->id,
            'day_of_week' => $slot[0], 'start_period' => $slot[1], 'end_period' => $slot[2], 'capacity' => $capacity,
            'registration_open' => false, 'grade_status' => 'draft', 'room' => $room, 'teaching_starts_on' => '2026-09-07',
            'teaching_ends_on' => $earlyResults ? '2026-11-15' : '2026-12-19',
        ]);

        $this->sectionSeats[$section->id] = 0;
        $section->setRelation('lecturer', $lecturer);
        $sections->push($section);
        $this->teacherSlots[$lecturer->id][] = $slot;
        $this->roomSlots[$room][] = $slot;

        return $section;
    }

    private function register(CourseSection $section, Semester $semester, Collection $students, array $slot): void
    {
        if ($students->isEmpty()) {
            return;
        }

        $timestamp = '2026-09-04 08:30:00';
        DB::table('dang_ky_mon_hoc')->insert($students->map(fn (Student $student) => [
            'student_id' => $student->id, 'subject_id' => $section->subject_id, 'semester' => $semester->code,
            'course_section_id' => $section->id, 'lecturer_name' => $section->lecturer->user->name, 'status' => 'approved',
            'day_of_week' => $slot[0], 'start_period' => $slot[1], 'end_period' => $slot[2],
            'created_at' => $timestamp, 'updated_at' => $timestamp,
        ])->values()->all());

        foreach ($students as $student) {
            $this->studentSlots[$student->id][] = $slot;
            $this->registeredSubjects[$student->id][$section->subject_id] = true;
        }
        $this->sectionSeats[$section->id] += $students->count();
    }

    private function seedTeaching(CourseSection $section, CarbonImmutable $today, User $admin): void
    {
        $roster = $section->approvedRegistrations()->get();
        $until = ($section->teaching_ends_on ?? $section->semester->end_date)->toImmutable()->min($today->subDay());
        $date = ($section->teaching_starts_on ?? $section->semester->start_date)->toImmutable();
        $date = $date->addDays(($section->day_of_week - $date->dayOfWeekIso - 1 + 7) % 7);

        for (; $date->lte($until); $date = $date->addWeek()) {
            $session = $section->sessions()->firstOrCreate(['date' => $date->toDateString()]);
            $rows = $roster->map(function (CourseRegistration $registration) use ($session, $section, $date) {
                $mark = crc32($registration->student_id.':'.$section->subject_id.':'.$date->toDateString()) % 100;

                return [
                    'date' => $date->toDateString(), 'student_id' => $registration->student_id, 'subject_id' => $section->subject_id,
                    'course_session_id' => $session->id, 'course_registration_id' => $registration->id,
                    'status' => $mark < 7 ? 'absent' : ($mark < 13 ? 'late' : 'present'),
                    'created_at' => $date->setTime(18, 0)->toDateTimeString(), 'updated_at' => $date->setTime(18, 0)->toDateTimeString(),
                ];
            });
            if ($rows->isNotEmpty()) {
                DB::table('diem_danh')->insertOrIgnore($rows->all());
            }
        }

        $this->seedGrades($section, $roster, $today);
        $this->scheduleExam($section, $roster->pluck('student_id')->all());
        if (! $section->events()->where('action', 'assigned')->exists()) {
            $section->recordEvent($admin, 'assigned', 'Nạp phân công HK1 mô phỏng trên local.', ['after' => $section->lecturer_id]);
        }
        $section->announcements()->firstOrCreate(['title' => 'Thông tin học vụ lớp '.$section->code], [
            'user_id' => $section->lecturer->user_id,
            'content' => 'Sinh viên xem lịch học, điểm danh và kết quả tại cổng local. Lịch lớp và kết quả trên lớp học phần này là dữ liệu mô phỏng.',
        ]);
    }

    private function seedGrades(CourseSection $section, Collection $roster, CarbonImmutable $today): void
    {
        $earlyResults = in_array($section->subject->subject_code, self::EARLY_RESULTS, true) && $today->gte('2026-11-16');
        $attendance = DB::table('diem_danh')->whereIn('course_registration_id', $roster->modelKeys())
            ->selectRaw('course_registration_id, COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as absent', ['absent'])
            ->groupBy('course_registration_id')->get()->keyBy('course_registration_id');
        $rows = $roster->map(function (CourseRegistration $registration) use ($attendance, $section, $earlyResults) {
            $record = $attendance->get($registration->id);
            $cc = $record ? round(10 * (1 - $record->absent / $record->total), 1) : null;
            $gk = 3.5 + (crc32('gk:'.$registration->student_id.':'.$section->subject_id) % 61) / 10;
            $ck = $earlyResults ? 3 + (crc32('ck:'.$registration->student_id.':'.$section->subject_id) % 66) / 10 : null;

            return [
                'student_id' => $registration->student_id, 'subject_id' => $registration->subject_id, 'semester' => $registration->semester,
                'course_section_id' => $section->id, 'course_registration_id' => $registration->id,
                'attendance_score' => $cc, 'midterm_score' => $gk, 'final_score' => $ck, 'total_score' => Grade::computeTotal($cc, $gk, $ck),
                'created_at' => '2026-11-16 08:30:00', 'updated_at' => '2026-11-16 08:30:00',
            ];
        });

        if ($rows->isNotEmpty()) {
            DB::table('diem')->insertOrIgnore($rows->all());
        }
        if ($earlyResults && $section->grade_status === 'draft' && $roster->isNotEmpty()
            && $section->grades()->whereNotNull('total_score')->count() === $roster->count()) {
            $section->update(['grade_status' => 'published', 'published_at' => '2026-11-16 08:30:00']);
        }
    }

    private function scheduleExam(CourseSection $section, array $studentIds): void
    {
        if (! isset(self::EXAM_DAYS[$section->subject->subject_code])) {
            return;
        }
        if ($section->exam_date) {
            $date = $section->exam_date->toDateString();
            if (! str_starts_with($section->exam_room ?? '', 'Phòng thi local ')
                || $this->examFits($section, $studentIds, $date, $section->exam_start_period, $section->exam_end_period)) {
                return;
            }
            $this->releaseExam($section, $studentIds);
        }

        foreach (self::EXAM_DAYS[$section->subject->subject_code] as $date) {
            foreach ([1, 4, 7, 10, 13] as $period) {
                $periods = range($period, $period + 2);
                if (! $this->examFits($section, $studentIds, $date, $period, $period + 2)) {
                    continue;
                }
                $number = 1;
                do {
                    $room = 'Phòng thi local '.str_pad((string) $number++, 2, '0', STR_PAD_LEFT);
                } while (array_intersect($periods, array_keys($this->examRooms[$room][$date] ?? [])));

                $section->update(['exam_date' => $date, 'exam_start_period' => $period, 'exam_end_period' => $period + 2, 'exam_room' => $room]);
                $this->reserveExam($section, $studentIds);

                return;
            }
        }

        throw new RuntimeException("Không tìm được ca thi cho lớp {$section->code}.");
    }

    private function examFits(CourseSection $section, array $studentIds, string $date, int $start, int $end): bool
    {
        $day = CarbonImmutable::parse($date)->dayOfWeekIso + 1;
        $periods = range($start, $end);
        if ($this->overlapsStudy($this->examTeachingSlots[$section->lecturer_id] ?? [], $date, $day, $start, $end)) {
            return false;
        }
        foreach ($periods as $period) {
            $exam = $this->teacherExams[$section->lecturer_id][$date][$period] ?? $section->id;
            if ($exam !== $section->id) {
                return false;
            }
        }
        foreach ($studentIds as $studentId) {
            foreach ($periods as $period) {
                $exam = $this->studentExams[$studentId][$date][$period] ?? $section->id;
                if ($exam !== $section->id) {
                    return false;
                }
            }
            if ($this->overlapsStudy($this->examStudySlots[$studentId] ?? [], $date, $day, $start, $end)) {
                return false;
            }
        }

        return true;
    }

    private function overlapsStudy(array $slots, string $date, int $day, int $start, int $end): bool
    {
        foreach ($slots as [$studyDay, $studyStart, $studyEnd, $from, $until]) {
            if ($studyDay === $day && $studyStart <= $end && $studyEnd >= $start && $from <= $date && $until >= $date) {
                return true;
            }
        }

        return false;
    }

    private function reserveExam(CourseSection $section, array $studentIds): void
    {
        $date = $section->exam_date->toDateString();
        foreach (range($section->exam_start_period, $section->exam_end_period) as $period) {
            $this->teacherExams[$section->lecturer_id][$date][$period] = $section->id;
            if ($section->exam_room) {
                $this->examRooms[$section->exam_room][$date][$period] = $section->id;
            }
            foreach ($studentIds as $studentId) {
                $this->studentExams[$studentId][$date][$period] = $section->id;
            }
        }
    }

    private function releaseExam(CourseSection $section, array $studentIds): void
    {
        $date = $section->exam_date->toDateString();
        foreach (range($section->exam_start_period, $section->exam_end_period) as $period) {
            unset($this->teacherExams[$section->lecturer_id][$date][$period], $this->examRooms[$section->exam_room][$date][$period]);
            foreach ($studentIds as $studentId) {
                unset($this->studentExams[$studentId][$date][$period]);
            }
        }
    }
}
