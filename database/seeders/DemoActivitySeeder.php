<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Dữ liệu hoạt động để demo: đăng ký môn, điểm danh và điểm của học kỳ đang mở.
 *
 * - Phạm vi: sinh viên các lớp CNTT01, CNTT02, CNTT03.
 * - Mỗi sinh viên đăng ký 5–8 môn của học kỳ đang mở, chọn ca giảng viên không trùng tiết.
 * - Khoảng 1/10 đăng ký để ở trạng thái chờ duyệt; còn lại đã duyệt.
 * - Đăng ký đã duyệt được điểm danh hằng tuần đúng thứ của ca học, từ đầu học kỳ đến hôm qua.
 *   Cứ 12 sinh viên có 1 người vắng nhiều (khoảng 30%) để hiện cảnh báo chuyên cần.
 * - Điểm: lớp CNTT01 và CNTT02 có đủ 3 cột điểm; lớp CNTT03 chưa có điểm cuối kỳ.
 *
 * Số liệu sinh ra cố định (không ngẫu nhiên), chạy lại không tạo trùng.
 */
class DemoActivitySeeder extends Seeder
{
    private const CLASSES = ['CNTT01', 'CNTT02', 'CNTT03'];
    private const FULL_GRADE_CLASSES = ['CNTT01', 'CNTT02'];

    public function run(): void
    {
        // Bộ test cần database chỉ có dữ liệu danh mục
        if (app()->environment('testing')) {
            return;
        }

        $semester = Semester::open()->orderByDesc('start_date')->first();
        if (!$semester) {
            return;
        }

        $subjects = \App\Models\Subject::where('semester', $semester->code)->orderBy('subject_code')->get();
        if ($subjects->isEmpty()) {
            return;
        }

        $classIds = Classroom::whereIn('class_code', self::CLASSES)->pluck('class_code', 'id');
        $students = Student::whereIn('class_id', $classIds->keys())->orderBy('student_code')->get();

        $start = CarbonImmutable::parse($semester->start_date)->startOfDay();
        $lastDay = CarbonImmutable::yesterday();
        $now = now();

        DB::transaction(function () use ($students, $subjects, $semester, $classIds, $start, $lastDay, $now) {
            foreach ($students as $sIdx => $student) {
                if (DB::table('dang_ky_mon_hoc')->where('student_id', $student->id)->where('semester', $semester->code)->exists()) {
                    continue; // Đã có dữ liệu demo cho sinh viên này
                }

                $classCode = $classIds[$student->class_id];
                $wantCount = 5 + ($sIdx % 4); // 5..8 môn
                $taken = [];                  // [day, start, end] các ca đã chọn
                $chosen = 0;

                // Mỗi sinh viên bắt đầu từ một môn khác nhau để đăng ký trải đều
                $count = $subjects->count();
                for ($k = 0; $k < $count && $chosen < $wantCount; $k++) {
                    $subject = $subjects[($sIdx + $k) % $count];
                    $schedules = $subject->lecturer_schedules;

                    // Thử lần lượt các ca, bắt đầu từ một giảng viên khác nhau theo sinh viên
                    $pick = null;
                    $n = count($schedules);
                    for ($j = 0; $j < $n; $j++) {
                        $sch = $schedules[($sIdx + $j) % $n];
                        $clash = false;
                        foreach ($taken as [$d, $a, $b]) {
                            if ($d === (int) $sch['day_of_week'] && $sch['start_period'] <= $b && $sch['end_period'] >= $a) {
                                $clash = true;
                                break;
                            }
                        }
                        if (!$clash) {
                            $pick = $sch;
                            break;
                        }
                    }
                    if ($pick === null) {
                        continue;
                    }

                    $taken[] = [(int) $pick['day_of_week'], (int) $pick['start_period'], (int) $pick['end_period']];
                    $chosen++;
                    $approved = (($sIdx * 7 + $k) % 10) !== 0;

                    DB::table('dang_ky_mon_hoc')->insert([
                        'student_id' => $student->id,
                        'subject_id' => $subject->id,
                        'semester' => $semester->code,
                        'lecturer_name' => $pick['lecturer'],
                        'day_of_week' => $pick['day_of_week'],
                        'start_period' => $pick['start_period'],
                        'end_period' => $pick['end_period'],
                        'status' => $approved ? 'approved' : 'pending',
                        'created_at' => $start->subDays(10 - ($sIdx % 7)),
                        'updated_at' => $now,
                    ]);

                    if (!$approved) {
                        continue;
                    }

                    // Điểm danh hằng tuần: Thứ 2 = 2 ... Thứ 7 = 7 (Carbon: Thứ 2 = 1)
                    $heavyAbsence = ($sIdx % 12) === 5;
                    $date = $start->next((int) $pick['day_of_week'] - 1);
                    $absent = 0;
                    $total = 0;
                    $rows = [];
                    for ($week = 0; $date->lte($lastDay); $week++, $date = $date->addWeek()) {
                        $seed = ($sIdx * 31 + $k * 17 + $week * 7) % 100;
                        if ($heavyAbsence) {
                            $status = $seed < 30 ? 'absent' : ($seed < 40 ? 'late' : 'present');
                        } else {
                            $status = $seed < 5 ? 'absent' : ($seed < 13 ? 'late' : 'present');
                        }
                        $absent += $status === 'absent' ? 1 : 0;
                        $total++;
                        $rows[] = [
                            'student_id' => $student->id,
                            'subject_id' => $subject->id,
                            'date' => $date->toDateString(),
                            'status' => $status,
                            'created_at' => $date->setTime(9, 0),
                            'updated_at' => $date->setTime(9, 0),
                        ];
                    }
                    if ($rows) {
                        DB::table('diem_danh')->insert($rows);
                    }

                    // Điểm: chuyên cần theo tỷ lệ có mặt, giữa kỳ và cuối kỳ cố định theo sinh viên/môn
                    $attendanceScore = $total > 0 ? round(10 * (1 - $absent / $total), 1) : 10.0;
                    $midterm = round(4 + (($sIdx * 13 + $k * 29) % 60) / 10, 1);              // 4.0 .. 9.9
                    $final = in_array($classCode, self::FULL_GRADE_CLASSES, true)
                        ? round(2.5 + (($sIdx * 11 + $k * 23) % 75) / 10, 1)                  // 2.5 .. 9.9
                        : null;

                    DB::table('diem')->insert([
                        'student_id' => $student->id,
                        'subject_id' => $subject->id,
                        'semester' => $semester->code,
                        'attendance_score' => $attendanceScore,
                        'midterm_score' => $midterm,
                        'final_score' => $final,
                        'total_score' => Grade::computeTotal($attendanceScore, $midterm, $final),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }
}
