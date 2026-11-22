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
}
