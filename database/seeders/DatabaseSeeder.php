<?php

namespace Database\Seeders;

use App\Models\Classroom;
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
        // 1. Tạo lớp học mẫu trước khi tạo hồ sơ sinh viên
        $classroom = Classroom::firstOrCreate(
            ['class_code' => 'CNTT01'],
            [
                'name' => 'Công nghệ thông tin 01',
            ]
        );

        // 2. Tạo tài khoản Admin (Không tạo hồ sơ sinh viên cho Admin)
        User::firstOrCreate(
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
    }
}
