<?php

namespace Tests\Feature;

use App\Models\CourseRegistration;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SemesterSubjectRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_loads_106_curriculum_subjects_across_8_semesters_without_old_samples(): void
    {
        $this->assertSame(8, Semester::count());
        $this->assertSame(106, Subject::count());
        $this->assertDatabaseMissing('mon_hoc', ['subject_code' => 'LTMNM01']);
        $this->assertDatabaseMissing('mon_hoc', ['subject_code' => 'CSDL01']);

        $expectedCounts = [
            'HK1' => 8,
            'HK2' => 21,
            'HK3' => 19,
            'HK4' => 19,
            'HK5' => 11,
            'HK6' => 14,
            'HK7' => 9,
            'HK8' => 5,
        ];

        foreach ($expectedCounts as $code => $count) {
            $this->assertSame($count, Subject::forSemester($code)->count(), "Count mismatch for {$code}");
        }

        // Chỉ duy nhất 1 học kỳ mở mặc định (HK1)
        $openSemesters = Semester::open()->pluck('code')->all();
        $this->assertSame(['HK1'], $openSemesters);
    }

    public function test_opening_another_semester_automatically_locks_previous_open_semester(): void
    {
        $admin = User::where('email', 'admin@gmail.com')->firstOrFail();
        $hk2 = Semester::where('code', 'HK2')->firstOrFail();

        $response = $this->actingAs($admin)->patch(route('semesters.toggle', $hk2));
        $response->assertRedirect();

        $this->assertSame(['HK2'], Semester::open()->pluck('code')->all());
        $this->assertFalse(Semester::where('code', 'HK1')->firstOrFail()->is_registration_open);
        $this->assertTrue(Semester::where('code', 'HK2')->firstOrFail()->is_registration_open);

        // Sửa HK3 thành mở đăng ký -> HK2 tự động khóa
        $hk3 = Semester::where('code', 'HK3')->firstOrFail();
        $this->actingAs($admin)->put(route('semesters.update', $hk3), [
            'code' => 'HK3',
            'name' => 'Học kỳ 3',
            'is_registration_open' => '1',
        ])->assertRedirect(route('semesters.index'));

        $this->assertSame(['HK3'], Semester::open()->pluck('code')->all());
    }

    public function test_student_only_sees_subjects_of_the_single_currently_open_semester(): void
    {
        $studentUser = User::where('email', 'student@gmail.com')->firstOrFail();
        $admin = User::where('email', 'admin@gmail.com')->firstOrFail();

        // Khi HK1 mở -> chỉ thấy 8 môn HK1, không thấy môn HK2
        $resHk1 = $this->actingAs($studentUser)->get(route('student.registrations.index'));
        $resHk1->assertOk();
        $resHk1->assertSee('0101101923'); // Nguyên lý ngôn ngữ lập trình (HK1)
        $resHk1->assertDontSee('0101003158'); // Mạng máy tính (HK2)
        $resHk1->assertSee('Đang mở: HK1 (8 môn)');

        // Chuyển sang mở HK2 -> tự động khóa HK1, sinh viên chỉ thấy 21 môn HK2
        $hk2 = Semester::where('code', 'HK2')->firstOrFail();
        $this->actingAs($admin)->patch(route('semesters.toggle', $hk2));

        $resHk2 = $this->actingAs($studentUser)->get(route('student.registrations.index'));
        $resHk2->assertOk();
        $resHk2->assertSee('0101003158'); // Mạng máy tính (HK2)
        $resHk2->assertDontSee('0101101923'); // Nguyên lý ngôn ngữ lập trình (HK1)
        $resHk2->assertSee('Đang mở: HK2 (21 môn)');
    }

    public function test_student_cannot_register_subject_from_another_or_closed_semester(): void
    {
        $studentUser = User::where('email', 'student@gmail.com')->firstOrFail();
        $hk1Subject = Subject::where('subject_code', '0101101923')->firstOrFail();
        $hk2Subject = Subject::where('subject_code', '0101003158')->firstOrFail();

        // Thử đăng ký môn HK2 vào HK1 -> bị chặn
        $this->actingAs($studentUser)->post(route('student.registrations.store'), [
            'subject_id' => $hk2Subject->id,
            'semester' => 'HK1',
        ])->assertSessionHasErrors('subject_id');

        // Thử đăng ký môn HK2 vào HK2 (đang khóa) -> bị chặn
        $this->actingAs($studentUser)->post(route('student.registrations.store'), [
            'subject_id' => $hk2Subject->id,
            'semester' => 'HK2',
        ])->assertSessionHasErrors('semester');

        // Đăng ký đúng môn HK1 vào HK1 (đang mở) -> thành công
        $this->actingAs($studentUser)->post(route('student.registrations.store'), [
            'subject_id' => $hk1Subject->id,
            'semester' => 'HK1',
        ])->assertRedirect(route('student.registrations.index'));

        $this->assertDatabaseHas('dang_ky_mon_hoc', [
            'subject_id' => $hk1Subject->id,
            'semester' => 'HK1',
            'status' => 'pending',
        ]);
    }

    public function test_admin_registration_and_subject_guards_enforce_semester_consistency(): void
    {
        $admin = User::where('email', 'admin@gmail.com')->firstOrFail();
        $student = Student::firstOrFail();
        $hk1Subject = Subject::where('subject_code', '0101101923')->firstOrFail();
        $hk2Subject = Subject::where('subject_code', '0101003158')->firstOrFail();

        // Admin đăng ký môn HK2 vào HK1 -> bị chặn
        $this->actingAs($admin)->post(route('admin.registrations.store'), [
            'student_id' => $student->id,
            'subject_id' => $hk2Subject->id,
            'semester' => 'HK1',
            'status' => 'approved',
        ])->assertSessionHasErrors('subject_id');

        // Admin đăng ký đúng môn HK1 vào HK1 -> thành công
        $this->actingAs($admin)->post(route('admin.registrations.store'), [
            'student_id' => $student->id,
            'subject_id' => $hk1Subject->id,
            'semester' => 'HK1',
            'status' => 'approved',
        ])->assertRedirect(route('admin.registrations.index'));

        $this->assertSame(1, CourseRegistration::count());

        // Không được đổi học kỳ của môn đã có đăng ký
        $this->actingAs($admin)->put(route('subjects.update', $hk1Subject), [
            'subject_code' => $hk1Subject->subject_code,
            'name' => $hk1Subject->name,
            'credits' => $hk1Subject->credits,
            'semester' => 'HK2',
        ])->assertSessionHasErrors('semester');

        // Không được xóa học kỳ đang có môn học
        $hk1 = Semester::where('code', 'HK1')->firstOrFail();
        $this->actingAs($admin)->delete(route('semesters.destroy', $hk1))
            ->assertSessionHasErrors('delete');
    }

    public function test_subjects_have_huit_period_schedules_and_lecturers_and_registration_saves_chosen_lecturer(): void
    {
        $studentUser = User::where('email', 'student@gmail.com')->firstOrFail();

        // Kiểm tra toàn bộ 106 môn học đều có giảng viên và khung tiết hợp lệ theo ngày 12 tiết HUIT:
        // - Môn lý thuyết (practice_hours == 0): 1 buổi 3 tiết
        // - Môn thực hành (practice_hours > 0): 1 buổi 5 tiết hoặc 6 tiết tùy tín chỉ
        foreach (Subject::all() as $subject) {
            $this->assertGreaterThanOrEqual(6, count($subject->lecturer_list), "Expected at least 6 lecturers on {$subject->subject_code}");
            $slotKeys = array_map(
                fn ($s) => $s['day_of_week'] . '-' . $s['start_period'] . '-' . $s['end_period'],
                $subject->lecturer_schedules
            );
            $this->assertSame(count($slotKeys), count(array_unique($slotKeys)), "Duplicate lecturer sessions on {$subject->subject_code}");
            $this->assertGreaterThanOrEqual(1, $subject->start_period);
            $this->assertLessThanOrEqual(12, $subject->end_period);
            $this->assertSame(
                $subject->periods_per_session,
                $subject->end_period - $subject->start_period + 1,
                "Period span mismatch on {$subject->subject_code}"
            );

            if ($subject->practice_hours > 0) {
                $this->assertContains($subject->periods_per_session, [5, 6], "Practical subject {$subject->subject_code} must be 5 or 6 periods/session");
            } else {
                $this->assertSame(3, $subject->periods_per_session, "Theory subject {$subject->subject_code} must be 3 periods/session");
            }
        }

        $nnlt = Subject::where('subject_code', '0101101923')->firstOrFail();
        $this->assertContains('PGS.TS. Vũ Thanh Nguyên', $nnlt->lecturer_list);
        $this->assertSame(3, $nnlt->periods_per_session);
        $this->assertSame(3, $nnlt->periods_per_week);

        $thNnlt = Subject::where('subject_code', '0101101924')->firstOrFail();
        $this->assertSame(5, $thNnlt->periods_per_session);

        $knCntt = Subject::where('subject_code', '0101101922')->firstOrFail();
        $this->assertSame(6, $knCntt->periods_per_session);

        // Trang đăng ký hiển thị giảng viên, số tín chỉ và khung giờ HUIT
        $page = $this->actingAs($studentUser)->get(route('student.registrations.index'));
        $page->assertOk();
        $page->assertSee('ThS. Vũ Văn Vinh');
        $page->assertSee('3 tín chỉ');
        $page->assertSee('07:00 – 11:45');

        // Kiểm tra các giảng viên cùng dạy 1 môn phải có buổi học (Thứ / Tiết) khác nhau
        $nnltSchedules = $nnlt->lecturer_schedules;
        $this->assertGreaterThanOrEqual(2, count($nnltSchedules));
        $this->assertNotSame(
            $nnltSchedules[0]['day_of_week'] . '-' . $nnltSchedules[0]['start_period'],
            $nnltSchedules[1]['day_of_week'] . '-' . $nnltSchedules[1]['start_period']
        );

        // Chọn giảng viên không dạy môn đó -> bị từ chối
        $this->actingAs($studentUser)->post(route('student.registrations.store'), [
            'subject_id' => $nnlt->id,
            'semester' => 'HK1',
            'lecturer_name' => 'Giảng viên Không Tồn Tại',
        ])->assertSessionHasErrors('lecturer_name');

        // Đăng ký môn GDQP-AN 1 (0101001657) với GV 1 (Thứ 2, Tiết 1-3) -> thành công
        $gdqp = Subject::where('subject_code', '0101001657')->firstOrFail();
        $this->actingAs($studentUser)->post(route('student.registrations.store'), [
            'subject_id' => $gdqp->id,
            'semester' => 'HK1',
            'lecturer_name' => $gdqp->primary_lecturer,
        ])->assertRedirect(route('student.registrations.index'));

        // Thử đăng ký môn Nguyên lý ngôn ngữ lập trình (0101101923) với GV 1 (ThS. Vũ Văn Vinh - cũng học Thứ 2, Tiết 1-3)
        // -> phải bị chặn vì trùng tiết với môn 0101001657!
        $conflictRes = $this->actingAs($studentUser)->post(route('student.registrations.store'), [
            'subject_id' => $nnlt->id,
            'semester' => 'HK1',
            'lecturer_name' => 'ThS. Vũ Văn Vinh',
        ]);
        $conflictRes->assertSessionHasErrors('schedule_conflict');
        $this->assertStringContainsString(
            '0101001657',
            session('errors')->first('schedule_conflict')
        );

        // Đổi sang GV 2 của môn Nguyên lý ngôn ngữ lập trình (PGS.TS. Vũ Thanh Nguyên - học buổi khác) -> lưu thành công!
        $this->actingAs($studentUser)->post(route('student.registrations.store'), [
            'subject_id' => $nnlt->id,
            'semester' => 'HK1',
            'lecturer_name' => 'PGS.TS. Vũ Thanh Nguyên',
        ])->assertRedirect(route('student.registrations.index'));

        $this->assertDatabaseHas('dang_ky_mon_hoc', [
            'subject_id' => $nnlt->id,
            'semester' => 'HK1',
            'lecturer_name' => 'PGS.TS. Vũ Thanh Nguyên',
        ]);

        // Kiểm tra Khóa học (2026 - 2030) hiển thị trên Dashboard Sinh viên và trang Lịch học (/student/schedule)
        $dash = $this->actingAs($studentUser)->get(route('student.dashboard'));
        $dash->assertOk();
        $dash->assertSee('2026 - 2030');

        $schedulePage = $this->actingAs($studentUser)->get(route('student.schedule.index'));
        $schedulePage->assertOk();
        $schedulePage->assertSee('2026 - 2030');
        $schedulePage->assertSee('Nguyên lý ngôn ngữ lập trình');
        $schedulePage->assertSee('PGS.TS. Vũ Thanh Nguyên');
        $schedulePage->assertSee($nnltSchedules[1]['period_label']);
    }

    public function test_seeder_creates_15_additional_it_classrooms_with_60_students_each(): void
    {
        $this->assertSame(16, \App\Models\Classroom::count());
        $this->assertSame(901, Student::count());

        for ($i = 2; $i <= 16; $i++) {
            $code = 'CNTT' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $classroom = \App\Models\Classroom::where('class_code', $code)->first();
            $this->assertNotNull($classroom, "Missing classroom {$code}");
            $this->assertSame(60, $classroom->students()->count(), "Expected 60 students in {$code}");
        }
    }
}
