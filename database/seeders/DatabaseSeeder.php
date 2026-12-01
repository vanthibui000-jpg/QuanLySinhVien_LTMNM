<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Department;
use App\Models\Student;
use App\Models\User;
use App\Support\StudentNumber;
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

        // Các khoa còn lại đã có tiền tố MSSV trong App\Support\StudentNumber
        foreach ([
            'CNTP' => 'Khoa Công nghệ Thực phẩm',
            'CNHH' => 'Khoa Công nghệ Hóa học',
            'NN' => 'Khoa Ngoại ngữ',
        ] as $code => $name) {
            Department::firstOrCreate(['department_code' => $code], ['name' => $name]);
        }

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

        // 1b. Khởi tạo 8 học kỳ (HK1–HK8) và 106 học phần theo chương trình khung HUIT
        $this->call(CurriculumSubjectSeeder::class);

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
        //    MSSV cấp theo tiền tố khoa CNTT (200123xxxx); chỉ tạo khi tài khoản chưa có hồ sơ
        if (!Student::where('user_id', $studentUser->id)->exists()) {
            Student::create([
                'user_id' => $studentUser->id,
                'class_id' => $classroom->id,
                'student_code' => StudentNumber::allocate($department->id)[0],
                'enrollment_year' => 2026,
                'dob' => '2004-01-01',
                'phone' => '0900000001',
            ]);
        }

        // 4b. Tạo thêm 15 lớp CNTT (CNTT02 -> CNTT16), mỗi lớp 60 sinh viên (tổng 900 sinh viên)
        $this->call(ItClassroomsAndStudentsSeeder::class);

        // 4c. Dữ liệu demo: đăng ký môn, điểm danh, điểm cho lớp CNTT01–CNTT03 (bỏ qua khi chạy test)
        $this->call(DemoActivitySeeder::class);

        // 5. Tạo thông báo mẫu
        Announcement::firstOrCreate(
            ['title' => 'Mở đăng ký môn học HK1'],
            [
                'user_id' => $admin->id,
                'content' => "Nhà trường thông báo mở đăng ký môn học Học kỳ 1 (HK1).
Sinh viên vào mục Đăng ký môn học để chọn các học phần thuộc học kỳ đang mở và chờ phê duyệt.",
                'is_pinned' => true,
            ]
        );
    }
}
