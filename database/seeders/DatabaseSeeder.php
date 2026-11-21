<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Department;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Khởi tạo dữ liệu mẫu phục vụ kiểm thử hệ thống.
     * Sử dụng firstOrCreate để không tạo trùng lặp khi chạy nhiều lần
     * và không ghi đè dữ liệu hiện có của người dùng.
     */
    public function run(): void
    {
        // 0. Tạo khoa mẫu
        $department = Department::firstOrCreate(
            ['department_code' => 'CNTT'],
            ['name' => 'Khoa Công nghệ thông tin']
        );

        Department::firstOrCreate(
            ['department_code' => 'KT'],
            ['name' => 'Khoa Kinh tế']
        );

        // 1. Tạo lớp học mẫu trước khi tạo hồ sơ sinh viên
        $classroom = Classroom::firstOrCreate(
            ['class_code' => 'CNTT01'],
            [
                'name' => 'Công nghệ thông tin 01',
            ]
        );

        // Gắn lớp mẫu vào khoa CNTT nếu chưa có khoa
        if (!$classroom->department_id) {
            $classroom->update(['department_id' => $department->id]);
        }

        // 1b. Tạo học kỳ mẫu
        Semester::firstOrCreate(
            ['code' => 'HK1-2026'],
            [
                'name' => 'Học kỳ 1 năm học 2026-2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-01-15',
                'is_registration_open' => true,
            ]
        );

        Semester::firstOrCreate(
            ['code' => 'HK2-2026'],
            [
                'name' => 'Học kỳ 2 năm học 2026-2027',
                'start_date' => '2027-02-15',
                'end_date' => '2027-06-30',
                'is_registration_open' => false,
            ]
        );

        // 2. Tạo tài khoản Admin (Không tạo hồ sơ sinh viên cho Admin)
        $admin = User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Quản trị viên',
                'password' => Hash::make('Admin@123'),
                'role' => 'admin',
            ]
        );

        // 3. Tạo tài khoản Student
        $studentUser = User::firstOrCreate(
            ['email' => 'student@gmail.com'],
            [
                'name' => 'Nguyễn Văn A',
                'password' => Hash::make('Student@123'),
                'role' => 'student',
            ]
        );

        // 4. Tạo hồ sơ sinh viên và liên kết với tài khoản Student & Lớp học CNTT01
        Student::firstOrCreate(
            ['student_code' => 'SV001'],
            [
                'user_id' => $studentUser->id,
                'class_id' => $classroom->id,
                'dob' => '2004-01-01',
                'phone' => '0900000001',
            ]
        );

        // 5. Tạo môn học mẫu phục vụ kiểm thử Đăng ký môn học & Điểm danh
        Subject::firstOrCreate(
            ['subject_code' => 'LTMNM01'],
            [
                'name' => 'Lập trình mã nguồn mở',
                'credits' => 3,
            ]
        );

        Subject::firstOrCreate(
            ['subject_code' => 'CSDL01'],
            [
                'name' => 'Cơ sở dữ liệu',
                'credits' => 3,
            ]
        );
    
        // 6. Tạo thông báo mẫu
        Announcement::firstOrCreate(
            ['title' => 'Mở đăng ký môn học HK1-2026'],
            [
                'user_id' => $admin->id,
                'content' => "Nhà trường thông báo mở đăng ký môn học học kỳ 1 năm học 2026-2027.
Sinh viên vào mục Đăng ký môn học để chọn học phần và chờ phê duyệt.",
                'is_pinned' => true,
            ]
        );
    }
}
