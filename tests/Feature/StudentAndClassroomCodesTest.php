<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Department;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAndClassroomCodesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_classroom_codes_are_normalized_and_cannot_contain_numbers(): void
    {
        $data = [
            'class_code' => 'ATTT02',
            'name' => 'An toàn thông tin',
            'department_id' => $this->department('CNTT')->id,
        ];

        $this->post(route('classrooms.store'), $data)->assertSessionHasErrors('class_code');

        $data['class_code'] = 'attt';
        $this->post(route('classrooms.store'), $data)->assertRedirect(route('classrooms.index'));

        $this->assertDatabaseHas('lop_hoc', ['class_code' => 'ATTT']);
        $this->post(route('classrooms.store'), $data)->assertSessionHasErrors('class_code');

        $classroom = $this->classroom('CNTT01', $this->department('KT'));
        $this->put(route('classrooms.update', $classroom), [
            'class_code' => $classroom->class_code,
            'name' => 'Lớp vẫn dùng mã cũ',
            'department_id' => $classroom->department_id,
        ])->assertRedirect(route('classrooms.index'));

        $this->assertSame('CNTT01', $classroom->refresh()->class_code);
    }

    public function test_student_numbers_follow_the_five_department_prefixes(): void
    {
        $prefixes = [
            'CNTT' => '200123',
            'KT' => '200112',
            'CNTP' => '200331',
            'CNHH' => '200322',
            'NN' => '200231',
        ];

        $this->get(route('students.create'))->assertOk()
            ->assertSee('Tự cấp theo khoa khi lưu')
            ->assertDontSee('name="student_code"', false);

        foreach ($prefixes as $departmentCode => $prefix) {
            $classroom = $this->classroom($departmentCode, $this->department($departmentCode));
            $email = strtolower($departmentCode).'@example.test';

            $this->post(route('students.store'), [
                'name' => 'Sinh viên mới',
                'email' => $email,
                'password' => 'demo-password',
                'class_id' => $classroom->id,
                'student_code' => 'MANUAL',
            ])->assertRedirect(route('students.index'));

            $this->assertSame($prefix.'0001', User::whereEmail($email)->firstOrFail()->student->student_code);
        }
    }

    public function test_numbers_continue_from_imported_codes_and_are_not_reused_after_deletion(): void
    {
        $classroom = $this->classroom('CNTT', $this->department('CNTT'));
        $this->enroll($classroom, 'SV001');
        $imported = $this->enroll($classroom, '2001230026');
        $this->delete(route('students.destroy', $imported))->assertRedirect(route('students.index'));

        foreach (['2001230027', '2001230028'] as $code) {
            $email = $code.'@example.test';

            $this->post(route('students.store'), [
                'name' => 'Sinh viên mới',
                'email' => $email,
                'password' => 'demo-password',
                'class_id' => $classroom->id,
            ])->assertRedirect(route('students.index'));

            $student = User::whereEmail($email)->firstOrFail()->student;
            $this->assertSame($code, $student->student_code);
            $this->delete(route('students.destroy', $student))->assertRedirect(route('students.index'));
        }
    }

    public function test_students_keep_their_numbers_in_the_same_department_and_receive_new_ones_when_moved(): void
    {
        $technology = $this->department('CNTT');
        $economics = $this->department('KT');
        $firstClass = $this->classroom('CNTT', $technology);
        $sameDepartment = $this->classroom('ATTT', $technology);
        $otherDepartment = $this->classroom('KT', $economics);
        $student = $this->enroll($firstClass, '2001230001');
        $existingStudent = $this->enroll($otherDepartment, '2001120012');
        $data = ['name' => 'Tên cập nhật', 'email' => $student->user->email];

        $this->put(route('students.update', $student), $data + ['class_id' => $sameDepartment->id])
            ->assertRedirect(route('students.index'));
        $this->assertSame('2001230001', $student->refresh()->student_code);

        $this->put(route('students.update', $student), $data + ['class_id' => $otherDepartment->id])
            ->assertRedirect(route('students.index'));
        $this->assertSame('2001120013', $student->refresh()->student_code);
        $this->assertEquals($otherDepartment->id, $student->class_id);

        $secondStudent = $this->enroll($otherDepartment, '2001120014');
        $this->put(route('classrooms.update', $otherDepartment), [
            'class_code' => 'KT',
            'name' => $otherDepartment->name,
            'department_id' => $technology->id,
        ])->assertRedirect(route('classrooms.index'));

        $this->assertSame('2001230002', $student->refresh()->student_code);
        $this->assertSame('2001230003', $existingStudent->refresh()->student_code);
        $this->assertSame('2001230004', $secondStudent->refresh()->student_code);
        $this->assertEquals($otherDepartment->id, $student->class_id);
    }

    public function test_missing_prefix_or_exhausted_sequence_does_not_create_an_account(): void
    {
        $withoutPrefix = $this->classroom('OTHER', $this->department('OTHER'));
        $full = $this->classroom('CNTT', $this->department('CNTT'));
        $this->enroll($full, '2001239999');
        $data = [
            'name' => 'Sinh viên mới',
            'email' => 'new-student@example.test',
            'password' => 'demo-password',
        ];

        foreach ([$withoutPrefix, $full] as $classroom) {
            $this->post(route('students.store'), $data + ['class_id' => $classroom->id])
                ->assertSessionHasErrors('class_id');
        }

        $this->assertDatabaseMissing('tai_khoan', ['email' => $data['email']]);
    }

    private function department(string $code): Department
    {
        return Department::create(['department_code' => $code, 'name' => $code]);
    }

    private function classroom(string $code, Department $department): Classroom
    {
        return Classroom::create([
            'class_code' => $code,
            'name' => $code,
            'department_id' => $department->id,
        ]);
    }

    private function enroll(Classroom $classroom, string $code): Student
    {
        return User::factory()->create(['role' => 'student'])->student()->create([
            'class_id' => $classroom->id,
            'student_code' => $code,
        ]);
    }
}
