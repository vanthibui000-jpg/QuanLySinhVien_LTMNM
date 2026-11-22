<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ItClassroomsAndStudentsSeeder extends Seeder
{
    /**
     * Thêm 15 lớp CNTT mới (CNTT02 -> CNTT16), mỗi lớp đúng 60 sinh viên (tổng 900 sinh viên).
     * Chạy lại nhiều lần không tạo trùng lớp hay trùng sinh viên.
     */
    public function run(): void
    {
        $department = Department::firstOrCreate(
            ['department_code' => 'CNTT'],
            ['name' => 'Khoa Công nghệ thông tin']
        );

        $ho = [
            'Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Huỳnh', 'Phan', 'Vũ', 'Võ', 'Đặng',
            'Bùi', 'Đỗ', 'Hồ', 'Ngô', 'Dương', 'Lý', 'Trương', 'Đinh', 'Đoàn', 'Tạ',
        ];
        $tenDem = [
            'Văn', 'Thị', 'Minh', 'Ngọc', 'Gia', 'Hoàng', 'Thanh', 'Quốc', 'Bảo', 'Thùy',
            'Khánh', 'Đức', 'Anh', 'Nhật', 'Phương', 'Hữu', 'Mỹ', 'Thảo', 'Tuấn', 'Tấn',
        ];
        $ten = [
            'An', 'Anh', 'Bình', 'Châu', 'Cường', 'Dũng', 'Duyên', 'Đạt', 'Giang', 'Hà',
            'Hải', 'Hân', 'Hiếu', 'Hòa', 'Hùng', 'Huy', 'Khang', 'Khánh', 'Khoa', 'Lâm',
            'Linh', 'Long', 'Mai', 'Minh', 'My', 'Nam', 'Nga', 'Ngân', 'Nghĩa', 'Ngọc',
            'Nhân', 'Nhi', 'Nhung', 'Phát', 'Phong', 'Phúc', 'Phương', 'Quân', 'Quang', 'Quỳnh',
            'Sơn', 'Tâm', 'Tân', 'Thảo', 'Thành', 'Thịnh', 'Thư', 'Thủy', 'Tiến', 'Toàn',
            'Trang', 'Trí', 'Trinh', 'Trúc', 'Trung', 'Tú', 'Tuấn', 'Tùng', 'Vy', 'Yến',
        ];

        $now = now()->format('Y-m-d H:i:s');
        $passwordHash = Hash::make('Student@123');

        DB::transaction(function () use ($department, $ho, $tenDem, $ten, $now, $passwordHash) {
            $globalIndex = 0;

            for ($classNum = 2; $classNum <= 16; $classNum++) {
                $paddedClass = str_pad((string) $classNum, 2, '0', STR_PAD_LEFT);
                $classCode = "CNTT{$paddedClass}";

                $classroom = Classroom::firstOrCreate(
                    ['class_code' => $classCode],
                    [
                        'name' => "Công nghệ thông tin {$paddedClass}",
                        'department_id' => $department->id,
                    ]
                );

                if (!$classroom->department_id) {
                    $classroom->update(['department_id' => $department->id]);
                }

                $existingCodes = DB::table('sinh_vien')
                    ->where('class_id', $classroom->id)
                    ->pluck('student_code')
                    ->all();
                $existingCodeMap = array_flip($existingCodes);

                $usersToInsert = [];
                $pendingStudents = [];

                for ($stNum = 1; $stNum <= 60; $stNum++) {
                    $globalIndex++;
                    $studentCode = 'SV' . str_pad((string) ($globalIndex + 1), 4, '0', STR_PAD_LEFT);

                    if (isset($existingCodeMap[$studentCode])) {
                        continue;
                    }

                    $email = strtolower($studentCode) . '@huit.edu.vn';

                    // Tránh trùng mã SV hoặc email nếu đã tồn tại ở lớp khác
                    if (DB::table('sinh_vien')->where('student_code', $studentCode)->exists()
                        || DB::table('tai_khoan')->where('email', $email)->exists()) {
                        continue;
                    }

                    $fullName = $ho[($globalIndex * 3 + $classNum) % count($ho)]
                        . ' ' . $tenDem[($globalIndex * 5 + $stNum) % count($tenDem)]
                        . ' ' . $ten[($globalIndex * 7 + $classNum * 2) % count($ten)];

                    $birthYear = 2004 + ($globalIndex % 5);
                    $birthMonth = str_pad((string) (1 + ($globalIndex % 12)), 2, '0', STR_PAD_LEFT);
                    $birthDay = str_pad((string) (1 + (($globalIndex * 3) % 28)), 2, '0', STR_PAD_LEFT);
                    $phone = '09' . str_pad((string) (10000000 + $globalIndex), 8, '0', STR_PAD_LEFT);

                    $usersToInsert[] = [
                        'name' => $fullName,
                        'email' => $email,
                        'password' => $passwordHash,
                        'role' => 'student',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $pendingStudents[$email] = [
                        'class_id' => $classroom->id,
                        'student_code' => $studentCode,
                        'enrollment_year' => 2026,
                        'dob' => "{$birthYear}-{$birthMonth}-{$birthDay}",
                        'phone' => $phone,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (empty($usersToInsert)) {
                    continue;
                }

                DB::table('tai_khoan')->insert($usersToInsert);

                $insertedEmails = array_keys($pendingStudents);
                $userIdsByEmail = DB::table('tai_khoan')
                    ->whereIn('email', $insertedEmails)
                    ->pluck('id', 'email');

                $studentsToInsert = [];
                foreach ($pendingStudents as $email => $studentRow) {
                    if (!isset($userIdsByEmail[$email])) {
                        continue;
                    }
                    $studentRow['user_id'] = $userIdsByEmail[$email];
                    $studentsToInsert[] = $studentRow;
                }

                if (!empty($studentsToInsert)) {
                    DB::table('sinh_vien')->insert($studentsToInsert);
                }
            }
        });
    }
}
