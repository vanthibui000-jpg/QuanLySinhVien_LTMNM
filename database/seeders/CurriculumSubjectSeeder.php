<?php

namespace Database\Seeders;

use App\Models\Semester;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class CurriculumSubjectSeeder extends Seeder
{
    /**
     * Khởi tạo 8 học kỳ (HK1–HK8) và toàn bộ 106 học phần theo chương trình khung HUIT.
     * Mỗi môn học gắn với đúng học kỳ mở môn đó.
     */
    public function run(): void
    {
        $semesters = [
            ['code' => 'HK1', 'name' => 'Học kỳ 1', 'start_date' => '2026-09-01', 'end_date' => '2027-01-15', 'is_registration_open' => true],
            ['code' => 'HK2', 'name' => 'Học kỳ 2', 'start_date' => '2027-02-15', 'end_date' => '2027-06-30', 'is_registration_open' => false],
            ['code' => 'HK3', 'name' => 'Học kỳ 3', 'start_date' => '2027-09-01', 'end_date' => '2028-01-15', 'is_registration_open' => false],
            ['code' => 'HK4', 'name' => 'Học kỳ 4', 'start_date' => '2028-02-15', 'end_date' => '2028-06-30', 'is_registration_open' => false],
            ['code' => 'HK5', 'name' => 'Học kỳ 5', 'start_date' => '2028-09-01', 'end_date' => '2029-01-15', 'is_registration_open' => false],
            ['code' => 'HK6', 'name' => 'Học kỳ 6', 'start_date' => '2029-02-15', 'end_date' => '2029-06-30', 'is_registration_open' => false],
            ['code' => 'HK7', 'name' => 'Học kỳ 7', 'start_date' => '2029-09-01', 'end_date' => '2030-01-15', 'is_registration_open' => false],
            ['code' => 'HK8', 'name' => 'Học kỳ 8', 'start_date' => '2030-02-15', 'end_date' => '2030-06-30', 'is_registration_open' => false],
        ];

        foreach ($semesters as $sem) {
            Semester::firstOrCreate(
                ['code' => $sem['code']],
                [
                    'name' => $sem['name'],
                    'start_date' => $sem['start_date'],
                    'end_date' => $sem['end_date'],
                    'is_registration_open' => $sem['is_registration_open'],
                ]
            );
        }

        // Danh sách 106 học phần chia theo từng học kỳ (HK1 -> HK8)
        $curriculum = [
            'HK1' => [
                ['0101001657', 'Giáo dục quốc phòng - an ninh 1 *', 3],
                ['0101002298', 'Kinh tế chính trị Mác – Lênin', 2],
                ['0101007641', 'Xác suất và thống kê trong sản xuất, công nghệ, kỹ thuật', 2],
                ['0101100651', 'Triết học Mác - Lênin', 3],
                ['0101100984', 'Đại số tuyến tính', 2],
                ['0101101922', 'Kỹ năng ứng dụng công nghệ thông tin', 3],
                ['0101101923', 'Nguyên lý ngôn ngữ lập trình', 2],
                ['0101101924', 'Thực hành Nguyên lý ngôn ngữ lập trình', 2],
            ],
            'HK2' => [
                // Học phần bắt buộc
                ['0101001662', 'Giáo dục quốc phòng - an ninh 2 *', 2],
                ['0101003158', 'Mạng máy tính', 3],
                ['0101005322', 'Thực hành mạng máy tính', 1],
                ['0101006322', 'Tư tưởng Hồ Chí Minh', 2],
                ['0101100822', 'Anh văn 1', 3],
                ['0101101943', 'Cấu trúc dữ liệu và Giải thuật', 2],
                ['0101101961', 'Thực hành cấu trúc dữ liệu và giải thuật', 1],
                // Học phần tự chọn
                ['0101001697', 'Giáo dục thể chất 1 (Thể dục Thể hình) *', 2],
                ['0101001703', 'Giáo dục thể chất 1 (Võ thuật) *', 2],
                ['0101001704', 'Giáo dục thể chất 1 (Bóng đá) *', 2],
                ['0101001705', 'Giáo dục thể chất 1 (Bóng chuyền) *', 2],
                ['0101001706', 'Giáo dục thể chất 1 (Bơi lội) *', 2],
                ['0101001707', 'Giáo dục thể chất 1 (Cầu lông) *', 2],
                ['0101103085', 'Giáo dục thể chất 1 (Bóng rổ) *', 2],
                ['0101103086', 'Giáo dục thể chất 1 (Pickleball) *', 2],
                ['0101103087', 'Giáo dục thể chất 1 (Cờ vua) *', 2],
                ['0101003015', 'Logic học', 2],
                ['0101003731', 'Phương pháp nghiên cứu khoa học', 2],
                ['0101004030', 'Quy hoạch thực nghiệm', 2],
                ['0101100933', 'Giải tích', 3],
                ['0101100936', 'Đổi mới sáng tạo và khởi nghiệp', 2],
            ],
            'HK3' => [
                // Học phần bắt buộc
                ['0101000476', 'Chủ nghĩa xã hội khoa học', 2],
                ['0101001669', 'Giáo dục quốc phòng - an ninh 3 *', 1],
                ['0101001677', 'Giáo dục quốc phòng - an ninh 4 *', 2],
                ['0101001742', 'Hệ điều hành', 3],
                ['0101002289', 'Kiến trúc máy tính', 3],
                ['0101100823', 'Anh văn 2', 3],
                ['0101100986', 'Cấu trúc rời rạc', 3],
                // Học phần tự chọn
                ['0101001693', 'Giáo dục thể chất 2 (Bóng chuyền) *', 2],
                ['0101001694', 'Giáo dục thể chất 2 (Bóng đá) *', 2],
                ['0101001695', 'Giáo dục thể chất 2 (Cầu lông) *', 2],
                ['0101001696', 'Giáo dục thể chất 2 (Thể dục Thể hình) *', 2],
                ['0101001701', 'Giáo dục thể chất 2 (Võ thuật) *', 2],
                ['0101101334', 'Giáo dục thể chất 2 (Bơi lội) *', 2],
                ['0101103088', 'Giáo dục thể chất 2 (Bóng rổ) *', 2],
                ['0101103089', 'Giáo dục thể chất 2 (Pickleball) *', 2],
                ['0101103090', 'Giáo dục thể chất 2 (Cờ vua) *', 2],
                ['0101001565', 'Đồ họa ứng dụng', 3],
                ['0101005177', 'Thực hành kỹ thuật lập trình', 1],
                ['0101007064', 'Kỹ thuật lập trình', 2],
            ],
            'HK4' => [
                // Học phần bắt buộc
                ['0101001625', 'Lịch sử Đảng Cộng sản Việt Nam', 2],
                ['0101005281', 'Thực hành lập trình hướng đối tượng', 1],
                ['0101100824', 'Anh văn 3', 3],
                ['0101101954', 'Bảo mật máy tính', 2],
                ['0101101958', 'Hệ cơ sở dữ liệu', 3],
                ['0101101959', 'Thực hành Hệ cơ sở dữ liệu', 1],
                ['0101101962', 'Lập trình hướng đối tượng', 2],
                // Học phần tự chọn
                ['0101001702', 'Giáo dục thể chất 3 (Bóng đá) *', 1],
                ['0101001718', 'Giáo dục thể chất 3 (Bóng chuyền) *', 1],
                ['0101001719', 'Giáo dục thể chất 3 (Cầu lông) *', 1],
                ['0101100929', 'Giáo dục thể chất 3 (Bơi lội) *', 1],
                ['0101100930', 'Giáo dục thể chất 3 (Thể dục Thể hình) *', 1],
                ['0101100931', 'Giáo dục thể chất 3 (Võ thuật) *', 1],
                ['0101103091', 'Giáo dục thể chất 3 (Bóng rổ) *', 1],
                ['0101103092', 'Giáo dục thể chất 3 (Pickleball) *', 1],
                ['0101103093', 'Giáo dục thể chất 3 (Cờ vua) *', 1],
                ['0101004725', 'Thiết kế web', 3],
                ['0101101955', 'Lập trình Python', 3],
                ['0101101967', 'Mã hóa và ứng dụng', 3],
            ],
            'HK5' => [
                // Học phần bắt buộc
                ['0101002921', 'Lập trình web', 3],
                ['0101006237', 'Trí tuệ nhân tạo', 3],
                ['0101101040', 'Thực hành Trí tuệ nhân tạo', 1],
                ['0101101963', 'Công nghệ phần mềm', 3],
                ['0101101968', 'Hệ quản trị cơ sở dữ liệu', 3],
                // Học phần tự chọn
                ['0101101964', 'Phân tích thiết kế thuật toán', 3],
                ['0101101965', 'Lập trình mạng', 3],
                ['0101101966', 'Ảo hóa và điện toán đám mây', 3],
                ['0101007881', 'Công nghệ .NET', 3],
                ['0101101979', 'Xử lý ảnh', 3],
                ['0101101983', 'Bảo mật cơ sở dữ liệu', 3],
            ],
            'HK6' => [
                // Học phần bắt buộc
                ['0101101956', 'Deep learning', 3],
                ['0101101957', 'Thực hành deep learning', 1],
                ['0101101969', 'Lập trình di động', 3],
                ['0101101970', 'Khai phá dữ liệu', 3],
                ['0101101973', 'Quản trị hệ thống mạng', 3],
                ['0101101974', 'Thực hành quản trị hệ thống mạng', 1],
                ['0101101976', 'Phân tích thiết kế hệ thống', 2],
                ['0101101977', 'Thực hành phân tích thiết kế hệ thống', 1],
                // Học phần tự chọn
                ['0101000002', 'Công Nghệ Java', 3],
                ['0101000609', 'Cơ sở dữ liệu nâng cao', 2],
                ['0101101980', 'Công nghệ phần mềm nâng cao', 3],
                ['0101101982', 'Thương mại điện tử', 3],
                ['0101101984', 'Kiểm định phần mềm', 3],
                ['0101102539', 'Kiểm thử phần mềm', 2],
            ],
            'HK7' => [
                // Học phần bắt buộc
                ['0101101971', 'Nhập môn Big Data', 2],
                ['0101101972', 'Thực hành nhập môn Big data', 1],
                ['0101101975', 'Internet of Things', 3],
                ['0101102007', 'Thực tập nghề nghiệp', 2],
                ['0101102008', 'Khóa luận cử nhân', 4],
                // Học phần tự chọn
                ['0101101978', 'Lập trình mã nguồn mở', 2],
                ['0101101981', 'Dữ liệu NoSQL', 2],
                ['0101101985', 'An toàn mạng máy tính', 2],
                ['0101101986', 'Thực hành an toàn mạng máy tính', 2],
            ],
            'HK8' => [
                // Học phần bắt buộc
                ['0101101015', 'Thực tập kỹ sư', 8],
                ['0101102009', 'Công tác kỹ sư', 2],
                ['0101102010', 'Chuyên đề công nghệ mới và chuyển đổi số', 3],
                ['0101102011', 'Học máy nâng cao', 3],
                ['0101102012', 'Khóa luận kỹ sư', 14],
            ],
        ];

        foreach ($curriculum as $semesterCode => $subjects) {
            foreach ($subjects as [$code, $name, $credits]) {
                Subject::updateOrCreate(
                    ['subject_code' => $code],
                    [
                        'name' => $name,
                        'credits' => $credits,
                        'semester' => $semesterCode,
                    ]
                );
            }
        }
    }
}
