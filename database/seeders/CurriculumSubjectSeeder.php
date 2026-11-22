<?php

namespace Database\Seeders;

use App\Models\Semester;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class CurriculumSubjectSeeder extends Seeder
{
    /**
     * Khởi tạo 8 học kỳ (HK1–HK8) và toàn bộ 106 học phần theo chương trình khung HUIT,
     * kèm giảng viên phụ trách (5 bộ môn Khoa CNTT - FIT HUIT) và lịch học theo khung 12 tiết ban ngày của HUIT.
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

        // Cấu trúc từng dòng: [Mã HP, Tên môn, Số TC, Số tiết LT, Số tiết TH, Danh sách giảng viên]
        $curriculum = [
            'HK1' => [
                ['0101001657', 'Giáo dục quốc phòng - an ninh 1 *', 3, 45, 0, 'TS. Nguyễn Thành Ngô, ThS. Võ Hoàng Hải'],
                ['0101002298', 'Kinh tế chính trị Mác – Lênin', 2, 30, 0, 'TS. Nguyễn Thị Định, ThS. Trần Thị Vân Anh'],
                ['0101007641', 'Xác suất và thống kê trong sản xuất, công nghệ, kỹ thuật', 2, 30, 0, 'TS. Phùng Thế Bảo, ThS. Trần Văn Thọ, ThS. Nguyễn Hải Yến'],
                ['0101100651', 'Triết học Mác - Lênin', 3, 45, 0, 'TS. Nguyễn Thị Định, ThS. Đinh Thị Mận'],
                ['0101100984', 'Đại số tuyến tính', 2, 30, 0, 'TS. Trần Việt Hùng, ThS. Trần Đinh Toàn, ThS. Phan Thị Ngọc Mai'],
                ['0101101922', 'Kỹ năng ứng dụng công nghệ thông tin', 3, 0, 90, 'TS. Trần Khải Thiện, ThS. Vũ Phú Lộc (NCS), ThS. Hồ Hải Quân'],
                ['0101101923', 'Nguyên lý ngôn ngữ lập trình', 2, 30, 0, 'ThS. Vũ Văn Vinh, PGS.TS. Vũ Thanh Nguyên, TS. Nguyễn Tuấn Anh'],
                ['0101101924', 'Thực hành Nguyên lý ngôn ngữ lập trình', 2, 0, 60, 'ThS. Vũ Văn Vinh, ThS. Đào Minh Châu, ThS. Đinh Thị Tâm'],
            ],
            'HK2' => [
                // Học phần bắt buộc
                ['0101001662', 'Giáo dục quốc phòng - an ninh 2 *', 2, 30, 0, 'TS. Nguyễn Thành Ngô, ThS. Hồ Hải Quân'],
                ['0101003158', 'Mạng máy tính', 3, 45, 0, 'TS. Nguyễn Hồng Vũ, TS. Vũ Đức Thịnh, ThS. Đinh Huy Hoàng'],
                ['0101005322', 'Thực hành mạng máy tính', 1, 0, 30, 'ThS. Đinh Huy Hoàng, ThS. Phạm Tuấn Khiêm, ThS. Lê Anh Tuấn'],
                ['0101006322', 'Tư tưởng Hồ Chí Minh', 2, 30, 0, 'ThS. Nguyễn Thị Thanh Thủy, ThS. Đinh Thị Mận'],
                ['0101100822', 'Anh văn 1', 3, 45, 0, 'ThS. Lữ Thị Cẩm Tú (NCS), ThS. Trần Thị Vân Anh'],
                ['0101101943', 'Cấu trúc dữ liệu và Giải thuật', 2, 30, 0, 'TS. Phùng Thế Bảo, TS. Nguyễn Thanh Long, ThS. Ngô Dương Hà (NCS)'],
                ['0101101961', 'Thực hành cấu trúc dữ liệu và giải thuật', 1, 0, 30, 'ThS. Ngô Dương Hà (NCS), ThS. Đinh Nguyễn Trọng Nghĩa, ThS. Huỳnh Thị Châu Lan'],
                // Học phần tự chọn
                ['0101001697', 'Giáo dục thể chất 1 (Thể dục Thể hình) *', 2, 0, 60, 'ThS. Võ Hoàng Hải, ThS. Hồ Hải Quân'],
                ['0101001703', 'Giáo dục thể chất 1 (Võ thuật) *', 2, 0, 60, 'ThS. Võ Hoàng Hải, ThS. Lê Anh Tuấn'],
                ['0101001704', 'Giáo dục thể chất 1 (Bóng đá) *', 2, 0, 60, 'ThS. Hồ Hải Quân, ThS. Trần Văn Thọ'],
                ['0101001705', 'Giáo dục thể chất 1 (Bóng chuyền) *', 2, 0, 60, 'ThS. Võ Hoàng Hải, ThS. Trần Đinh Toàn'],
                ['0101001706', 'Giáo dục thể chất 1 (Bơi lội) *', 2, 0, 60, 'ThS. Hồ Hải Quân, ThS. Phạm Tuấn Khiêm'],
                ['0101001707', 'Giáo dục thể chất 1 (Cầu lông) *', 2, 0, 60, 'ThS. Võ Hoàng Hải, ThS. Nguyễn Hải Yến'],
                ['0101103085', 'Giáo dục thể chất 1 (Bóng rổ) *', 2, 0, 60, 'ThS. Hồ Hải Quân, ThS. Lê Anh Tuấn'],
                ['0101103086', 'Giáo dục thể chất 1 (Pickleball) *', 2, 0, 60, 'ThS. Võ Hoàng Hải, ThS. Vũ Phú Lộc (NCS)'],
                ['0101103087', 'Giáo dục thể chất 1 (Cờ vua) *', 2, 0, 60, 'ThS. Trần Đinh Toàn, ThS. Trần Văn Thọ'],
                ['0101003015', 'Logic học', 2, 30, 0, 'PGS.TS. Đỗ Phan Thuận, TS. Trần Việt Hùng'],
                ['0101003731', 'Phương pháp nghiên cứu khoa học', 2, 30, 0, 'PGS.TS. Vũ Thanh Nguyên, TS. Nguyễn Thị Bích Ngân, TS. Nguyễn Thanh Long'],
                ['0101004030', 'Quy hoạch thực nghiệm', 2, 30, 0, 'TS. Phùng Thế Bảo, TS. Trần Việt Hùng, ThS. Phan Thị Ngọc Mai'],
                ['0101100933', 'Giải tích', 3, 45, 0, 'TS. Trần Việt Hùng, ThS. Trần Văn Thọ, ThS. Nguyễn Hải Yến'],
                ['0101100936', 'Đổi mới sáng tạo và khởi nghiệp', 2, 30, 0, 'ThS. Nguyễn Văn Lễ (NCS), TS. Nguyễn Thị Định, ThS. Trần Thị Vân Anh'],
            ],
            'HK3' => [
                // Học phần bắt buộc
                ['0101000476', 'Chủ nghĩa xã hội khoa học', 2, 30, 0, 'ThS. Nguyễn Thị Thanh Thủy, ThS. Đinh Thị Mận'],
                ['0101001669', 'Giáo dục quốc phòng - an ninh 3 *', 1, 0, 30, 'TS. Nguyễn Thành Ngô, ThS. Võ Hoàng Hải'],
                ['0101001677', 'Giáo dục quốc phòng - an ninh 4 *', 2, 0, 60, 'TS. Nguyễn Thành Ngô, ThS. Hồ Hải Quân'],
                ['0101001742', 'Hệ điều hành', 3, 45, 0, 'TS. Vũ Đức Thịnh, TS. Lê Tỷ Khánh, ThS. Nguyễn Thị Hồng Thảo'],
                ['0101002289', 'Kiến trúc máy tính', 3, 45, 0, 'TS. Lê Tỷ Khánh, ThS. Phạm Tuấn Khiêm, ThS. NCS. Nguyễn Quốc Sử'],
                ['0101100823', 'Anh văn 2', 3, 45, 0, 'ThS. Lữ Thị Cẩm Tú (NCS), ThS. Trần Thị Vân Anh'],
                ['0101100986', 'Cấu trúc rời rạc', 3, 45, 0, 'PGS.TS. Đỗ Phan Thuận, TS. Phùng Thế Bảo, ThS. Ngô Dương Hà (NCS)'],
                // Học phần tự chọn
                ['0101001693', 'Giáo dục thể chất 2 (Bóng chuyền) *', 2, 0, 60, 'ThS. Võ Hoàng Hải, ThS. Trần Đinh Toàn'],
                ['0101001694', 'Giáo dục thể chất 2 (Bóng đá) *', 2, 0, 60, 'ThS. Hồ Hải Quân, ThS. Trần Văn Thọ'],
                ['0101001695', 'Giáo dục thể chất 2 (Cầu lông) *', 2, 0, 60, 'ThS. Võ Hoàng Hải, ThS. Nguyễn Hải Yến'],
                ['0101001696', 'Giáo dục thể chất 2 (Thể dục Thể hình) *', 2, 0, 60, 'ThS. Võ Hoàng Hải, ThS. Hồ Hải Quân'],
                ['0101001701', 'Giáo dục thể chất 2 (Võ thuật) *', 2, 0, 60, 'ThS. Võ Hoàng Hải, ThS. Lê Anh Tuấn'],
                ['0101101334', 'Giáo dục thể chất 2 (Bơi lội) *', 2, 0, 60, 'ThS. Hồ Hải Quân, ThS. Phạm Tuấn Khiêm'],
                ['0101103088', 'Giáo dục thể chất 2 (Bóng rổ) *', 2, 0, 60, 'ThS. Hồ Hải Quân, ThS. Lê Anh Tuấn'],
                ['0101103089', 'Giáo dục thể chất 2 (Pickleball) *', 2, 0, 60, 'ThS. Võ Hoàng Hải, ThS. Vũ Phú Lộc (NCS)'],
                ['0101103090', 'Giáo dục thể chất 2 (Cờ vua) *', 2, 0, 60, 'ThS. Trần Đinh Toàn, ThS. Trần Văn Thọ'],
                ['0101001565', 'Đồ họa ứng dụng', 3, 15, 60, 'TS. Phạm Nguyễn Huy Phương, ThS. Vũ Phú Lộc (NCS), ThS. Lữ Thị Cẩm Tú (NCS)'],
                ['0101005177', 'Thực hành kỹ thuật lập trình', 1, 0, 30, 'ThS. Đào Minh Châu, ThS. Mạnh Thiên Lý, ThS. Lâm Thị Họa Mi'],
                ['0101007064', 'Kỹ thuật lập trình', 2, 30, 0, 'ThS. Vũ Văn Vinh, TS. Nguyễn Tuấn Anh, ThS. Đào Minh Châu'],
            ],
            'HK4' => [
                // Học phần bắt buộc
                ['0101001625', 'Lịch sử Đảng Cộng sản Việt Nam', 2, 30, 0, 'TS. Nguyễn Thị Định, ThS. Nguyễn Thị Thanh Thủy'],
                ['0101005281', 'Thực hành lập trình hướng đối tượng', 1, 0, 30, 'ThS. Đinh Thị Tâm, ThS. Dương Thị Mộng Thùy, ThS. Huỳnh Thị Cẩm Dung'],
                ['0101100824', 'Anh văn 3', 3, 45, 0, 'ThS. Lữ Thị Cẩm Tú (NCS), ThS. Trần Thị Vân Anh'],
                ['0101101954', 'Bảo mật máy tính', 2, 30, 0, 'TS. Nguyễn Hồng Vũ, ThS. NCS. Trần Đắc Tốt, ThS. NCS. Nguyễn Văn Tùng'],
                ['0101101958', 'Hệ cơ sở dữ liệu', 3, 45, 0, 'TS. Nguyễn Thanh Long, ThS. Huỳnh Thị Châu Lan, ThS. Phan Thị Ngọc Mai'],
                ['0101101959', 'Thực hành Hệ cơ sở dữ liệu', 1, 0, 30, 'ThS. Huỳnh Thị Châu Lan, ThS. Nguyễn Thị Thùy Trang, ThS. Nguyễn Thị Huyền Trang'],
                ['0101101962', 'Lập trình hướng đối tượng', 2, 30, 0, 'PGS.TS. Vũ Thanh Nguyên, TS. Nguyễn Thị Bích Ngân, ThS. Vũ Văn Vinh'],
                // Học phần tự chọn
                ['0101001702', 'Giáo dục thể chất 3 (Bóng đá) *', 1, 0, 30, 'ThS. Hồ Hải Quân, ThS. Trần Văn Thọ'],
                ['0101001718', 'Giáo dục thể chất 3 (Bóng chuyền) *', 1, 0, 30, 'ThS. Võ Hoàng Hải, ThS. Trần Đinh Toàn'],
                ['0101001719', 'Giáo dục thể chất 3 (Cầu lông) *', 1, 0, 30, 'ThS. Võ Hoàng Hải, ThS. Nguyễn Hải Yến'],
                ['0101100929', 'Giáo dục thể chất 3 (Bơi lội) *', 1, 0, 30, 'ThS. Hồ Hải Quân, ThS. Phạm Tuấn Khiêm'],
                ['0101100930', 'Giáo dục thể chất 3 (Thể dục Thể hình) *', 1, 0, 30, 'ThS. Võ Hoàng Hải, ThS. Hồ Hải Quân'],
                ['0101100931', 'Giáo dục thể chất 3 (Võ thuật) *', 1, 0, 30, 'ThS. Võ Hoàng Hải, ThS. Lê Anh Tuấn'],
                ['0101103091', 'Giáo dục thể chất 3 (Bóng rổ) *', 1, 0, 30, 'ThS. Hồ Hải Quân, ThS. Lê Anh Tuấn'],
                ['0101103092', 'Giáo dục thể chất 3 (Pickleball) *', 1, 0, 30, 'ThS. Võ Hoàng Hải, ThS. Vũ Phú Lộc (NCS)'],
                ['0101103093', 'Giáo dục thể chất 3 (Cờ vua) *', 1, 0, 30, 'ThS. Trần Đinh Toàn, ThS. Trần Văn Thọ'],
                ['0101004725', 'Thiết kế web', 3, 15, 60, 'ThS. Lâm Thị Họa Mi, ThS. Dương Thị Mộng Thùy, ThS. Huỳnh Thị Cẩm Dung'],
                ['0101101955', 'Lập trình Python', 3, 15, 60, 'TS. Huỳnh Thái Học, TS. Lê Trần Minh Đạt, ThS. Đinh Nguyễn Trọng Nghĩa'],
                ['0101101967', 'Mã hóa và ứng dụng', 3, 15, 60, 'TS. Nguyễn Hồng Vũ, TS. Vũ Đức Thịnh, ThS. NCS. Trần Đắc Tốt'],
            ],
            'HK5' => [
                // Học phần bắt buộc
                ['0101002921', 'Lập trình web', 3, 15, 60, 'ThS. Vũ Văn Vinh, ThS. NCS. Bùi Công Danh, ThS. Mạnh Thiên Lý'],
                ['0101006237', 'Trí tuệ nhân tạo', 3, 45, 0, 'TS. Trần Khải Thiện, TS. Huỳnh Thái Học, TS. Lê Trần Minh Đạt'],
                ['0101101040', 'Thực hành Trí tuệ nhân tạo', 1, 0, 30, 'TS. Lê Trần Minh Đạt, TS. Phạm Nguyễn Huy Phương, ThS. Vũ Phú Lộc (NCS)'],
                ['0101101963', 'Công nghệ phần mềm', 3, 45, 0, 'PGS.TS. Vũ Thanh Nguyên, TS. Nguyễn Thị Bích Ngân, ThS. Vũ Văn Vinh'],
                ['0101101968', 'Hệ quản trị cơ sở dữ liệu', 3, 15, 60, 'TS. Nguyễn Thanh Long, ThS. Phan Thị Ngọc Mai, ThS. Nguyễn Thị Thùy Trang'],
                // Học phần tự chọn
                ['0101101964', 'Phân tích thiết kế thuật toán', 3, 45, 0, 'PGS.TS. Đỗ Phan Thuận, TS. Phùng Thế Bảo, ThS. Ngô Dương Hà (NCS)'],
                ['0101101965', 'Lập trình mạng', 3, 15, 60, 'TS. Vũ Đức Thịnh, ThS. Đinh Huy Hoàng, ThS. NCS. Nguyễn Văn Tùng'],
                ['0101101966', 'Ảo hóa và điện toán đám mây', 3, 15, 60, 'TS. Lê Tỷ Khánh, ThS. Phạm Tuấn Khiêm, ThS. NCS. Nguyễn Quốc Sử'],
                ['0101007881', 'Công nghệ .NET', 3, 15, 60, 'ThS. Đào Minh Châu, ThS. Đinh Thị Tâm, ThS. Lâm Thị Họa Mi'],
                ['0101101979', 'Xử lý ảnh', 3, 15, 60, 'TS. Trần Khải Thiện, TS. Phạm Nguyễn Huy Phương, ThS. Vũ Phú Lộc (NCS)'],
                ['0101101983', 'Bảo mật cơ sở dữ liệu', 3, 15, 60, 'TS. Nguyễn Hồng Vũ, ThS. Nguyễn Thị Hồng Thảo, ThS. Trần Thị Bích Vân'],
            ],
            'HK6' => [
                // Học phần bắt buộc
                ['0101101956', 'Deep learning', 3, 45, 0, 'TS. Trần Khải Thiện, TS. Huỳnh Thái Học, TS. Lê Trần Minh Đạt'],
                ['0101101957', 'Thực hành deep learning', 1, 0, 30, 'TS. Huỳnh Thái Học, TS. Lê Trần Minh Đạt, ThS. Lữ Thị Cẩm Tú (NCS)'],
                ['0101101969', 'Lập trình di động', 3, 15, 60, 'TS. Nguyễn Tuấn Anh, ThS. NCS. Bùi Công Danh, ThS. Mạnh Thiên Lý'],
                ['0101101970', 'Khai phá dữ liệu', 3, 45, 0, 'TS. Phùng Thế Bảo, TS. Nguyễn Thanh Long, ThS. Đinh Nguyễn Trọng Nghĩa'],
                ['0101101973', 'Quản trị hệ thống mạng', 3, 45, 0, 'TS. Nguyễn Hồng Vũ, ThS. Đinh Huy Hoàng, ThS. Phạm Tuấn Khiêm'],
                ['0101101974', 'Thực hành quản trị hệ thống mạng', 1, 0, 30, 'ThS. Đinh Huy Hoàng, ThS. Phạm Tuấn Khiêm, ThS. Lê Anh Tuấn'],
                ['0101101976', 'Phân tích thiết kế hệ thống', 2, 30, 0, 'ThS. Nguyễn Văn Lễ (NCS), TS. Nguyễn Thị Định, ThS. Nguyễn Thị Thanh Thủy'],
                ['0101101977', 'Thực hành phân tích thiết kế hệ thống', 1, 0, 30, 'ThS. Nguyễn Văn Lễ (NCS), ThS. Đinh Thị Mận, ThS. Trần Thị Vân Anh'],
                // Học phần tự chọn
                ['0101000002', 'Công Nghệ Java', 3, 15, 60, 'TS. Nguyễn Tuấn Anh, ThS. Đào Minh Châu, ThS. Dương Thị Mộng Thùy'],
                ['0101000609', 'Cơ sở dữ liệu nâng cao', 2, 30, 0, 'TS. Nguyễn Thanh Long, ThS. Huỳnh Thị Châu Lan, ThS. Nguyễn Thị Huyền Trang'],
                ['0101101980', 'Công nghệ phần mềm nâng cao', 3, 15, 60, 'PGS.TS. Vũ Thanh Nguyên, TS. Nguyễn Thị Bích Ngân, ThS. NCS. Bùi Công Danh'],
                ['0101101982', 'Thương mại điện tử', 3, 15, 60, 'ThS. Nguyễn Văn Lễ (NCS), TS. Nguyễn Thị Định, ThS. Trần Thị Vân Anh'],
                ['0101101984', 'Kiểm định phần mềm', 3, 15, 60, 'TS. Nguyễn Thị Bích Ngân, ThS. Đinh Thị Tâm, ThS. Huỳnh Thị Cẩm Dung'],
                ['0101102539', 'Kiểm thử phần mềm', 2, 15, 30, 'ThS. Đinh Thị Tâm, ThS. Lâm Thị Họa Mi, ThS. Huỳnh Thị Cẩm Dung'],
            ],
            'HK7' => [
                // Học phần bắt buộc
                ['0101101971', 'Nhập môn Big Data', 2, 30, 0, 'TS. Phùng Thế Bảo, TS. Trần Việt Hùng, ThS. Đinh Nguyễn Trọng Nghĩa'],
                ['0101101972', 'Thực hành nhập môn Big data', 1, 0, 30, 'ThS. Ngô Dương Hà (NCS), ThS. Đinh Nguyễn Trọng Nghĩa, ThS. Trần Văn Thọ'],
                ['0101101975', 'Internet of Things', 3, 45, 0, 'TS. Lê Tỷ Khánh, TS. Phạm Nguyễn Huy Phương, ThS. NCS. Nguyễn Quốc Sử'],
                ['0101102007', 'Thực tập nghề nghiệp', 2, 0, 60, 'ThS. Vũ Văn Vinh, TS. Nguyễn Hồng Vũ, TS. Phùng Thế Bảo'],
                ['0101102008', 'Khóa luận cử nhân', 4, 0, 0, 'PGS.TS. Vũ Thanh Nguyên, TS. Nguyễn Hồng Vũ, TS. Nguyễn Thanh Long'],
                // Học phần tự chọn
                ['0101101978', 'Lập trình mã nguồn mở', 2, 0, 60, 'ThS. Vũ Văn Vinh, ThS. NCS. Bùi Công Danh, ThS. Mạnh Thiên Lý'],
                ['0101101981', 'Dữ liệu NoSQL', 2, 0, 60, 'TS. Nguyễn Thanh Long, ThS. Phan Thị Ngọc Mai, ThS. Nguyễn Thị Thùy Trang'],
                ['0101101985', 'An toàn mạng máy tính', 2, 30, 0, 'TS. Nguyễn Hồng Vũ, TS. Vũ Đức Thịnh, ThS. NCS. Trần Đắc Tốt'],
                ['0101101986', 'Thực hành an toàn mạng máy tính', 2, 0, 60, 'ThS. NCS. Trần Đắc Tốt, ThS. NCS. Nguyễn Văn Tùng, ThS. Trần Thị Bích Vân'],
            ],
            'HK8' => [
                // Học phần bắt buộc
                ['0101101015', 'Thực tập kỹ sư', 8, 0, 0, 'ThS. Vũ Văn Vinh, TS. Nguyễn Hồng Vũ, ThS. Nguyễn Văn Lễ (NCS)'],
                ['0101102009', 'Công tác kỹ sư', 2, 15, 30, 'PGS.TS. Vũ Thanh Nguyên, TS. Nguyễn Thị Bích Ngân, ThS. Vũ Văn Vinh'],
                ['0101102010', 'Chuyên đề công nghệ mới và chuyển đổi số', 3, 45, 0, 'TS. Trần Khải Thiện, PGS.TS. Đỗ Phan Thuận, TS. Nguyễn Thành Ngô'],
                ['0101102011', 'Học máy nâng cao', 3, 45, 0, 'TS. Trần Khải Thiện, TS. Huỳnh Thái Học, TS. Lê Trần Minh Đạt'],
                ['0101102012', 'Khóa luận kỹ sư', 14, 0, 0, 'PGS.TS. Vũ Thanh Nguyên, PGS.TS. Đỗ Phan Thuận, TS. Nguyễn Hồng Vũ'],
            ],
        ];

        // Danh sách giảng viên đầy đủ của 5 Bộ môn Khoa CNTT (FIT - HUIT) để bổ sung đủ 6 giảng viên / môn học
        $departmentPools = [
            'ktpm' => [
                'ThS. Vũ Văn Vinh', 'PGS.TS. Vũ Thanh Nguyên', 'TS. Nguyễn Thị Bích Ngân', 'TS. Nguyễn Tuấn Anh',
                'ThS. Đào Minh Châu', 'ThS. NCS. Bùi Công Danh', 'ThS. Đinh Thị Tâm', 'ThS. Mạnh Thiên Lý',
                'ThS. Lâm Thị Họa Mi', 'ThS. Dương Thị Mộng Thùy', 'ThS. Huỳnh Thị Cẩm Dung',
            ],
            'mmt' => [
                'TS. Nguyễn Hồng Vũ', 'TS. Vũ Đức Thịnh', 'TS. Lê Tỷ Khánh', 'ThS. Đinh Huy Hoàng',
                'ThS. Phạm Tuấn Khiêm', 'ThS. Nguyễn Thị Hồng Thảo', 'ThS. NCS. Trần Đắc Tốt', 'ThS. NCS. Nguyễn Văn Tùng',
                'ThS. NCS. Nguyễn Quốc Sử', 'ThS. Trần Thị Bích Vân', 'ThS. Lê Anh Tuấn',
            ],
            'khdl' => [
                'TS. Phùng Thế Bảo', 'TS. Nguyễn Thanh Long', 'TS. Trần Việt Hùng', 'ThS. Ngô Dương Hà (NCS)',
                'ThS. Huỳnh Thị Châu Lan', 'ThS. Phan Thị Ngọc Mai', 'ThS. Đinh Nguyễn Trọng Nghĩa', 'ThS. Nguyễn Thị Thùy Trang',
                'ThS. Trần Văn Thọ', 'ThS. Trần Đinh Toàn', 'ThS. Nguyễn Hải Yến', 'ThS. Nguyễn Thị Huyền Trang',
            ],
            'httt_cns' => [
                'TS. Trần Khải Thiện', 'PGS.TS. Đỗ Phan Thuận', 'TS. Huỳnh Thái Học', 'TS. Nguyễn Thành Ngô',
                'TS. Lê Trần Minh Đạt', 'TS. Phạm Nguyễn Huy Phương', 'ThS. Nguyễn Văn Lễ (NCS)', 'TS. Nguyễn Thị Định',
                'ThS. Vũ Phú Lộc (NCS)', 'ThS. Lữ Thị Cẩm Tú (NCS)', 'ThS. Nguyễn Thị Thanh Thủy', 'ThS. Đinh Thị Mận',
                'ThS. Trần Thị Vân Anh', 'ThS. Võ Hoàng Hải', 'ThS. Hồ Hải Quân',
            ],
        ];

        // Khung tiết chuẩn 12 tiết ban ngày của HUIT (Sáng: Tiết 1-6, Chiều: Tiết 7-12) theo số tiết/buổi:
        // - Môn lý thuyết: 1 buổi ít nhất 3 tiết (Tiết 1-3, 4-6, 7-9, 10-12)
        // - Môn thực hành: 1 buổi 5 tiết (Tiết 1-5, 2-6, 7-11, 8-12) hoặc 6 tiết (Tiết 1-6, 7-12) tùy số tín chỉ
        $periodSlotsBySessionLength = [
            3 => [[1, 3], [4, 6], [7, 9], [10, 12]],
            5 => [[1, 5], [2, 6], [7, 11], [8, 12]],
            6 => [[1, 6], [7, 12]],
        ];

        foreach ($curriculum as $semesterCode => $subjects) {
            foreach ($subjects as $idx => [$code, $name, $credits, $theoryHours, $practiceHours, $lecturers]) {
                // Mở rộng danh sách giảng viên lên 6 giảng viên / môn học từ đúng Bộ môn chuyên môn
                $currentList = array_values(array_filter(array_map('trim', explode(',', $lecturers))));
                $firstLec = $currentList[0] ?? '';
                $pool = $departmentPools['httt_cns'];
                foreach ($departmentPools as $candidates) {
                    if (in_array($firstLec, $candidates, true)) {
                        $pool = $candidates;
                        break;
                    }
                }
                $poolSize = count($pool);
                for ($p = 0; $p < $poolSize && count($currentList) < 6; $p++) {
                    $candidate = $pool[($idx + $p) % $poolSize];
                    if (!in_array($candidate, $currentList, true)) {
                        $currentList[] = $candidate;
                    }
                }
                $lecturers = implode(', ', $currentList);
                // Quy tắc số tiết / 1 buổi theo tín chỉ và loại học phần tại HUIT:
                // 1. Môn có Thực hành (practice_hours > 0):
                //    - 1 TC hoặc 2 TC (30 TH, 60 TH): 5 tiết/buổi
                //    - 3 TC thực hành thuần (90 TH): 6 tiết/buổi
                //    - 3 TC tích hợp (15 LT + 60 TH): 5 tiết/buổi hoặc 6 tiết/buổi
                // 2. Môn Lý thuyết (practice_hours == 0, kể cả 2 TC hay 3 TC): 1 buổi luôn 3 tiết (Tiết 1-3, 4-6, 7-9, 10-12)
                if ($practiceHours > 0) {
                    if ($practiceHours >= 90) {
                        $periodsPerSession = 6;
                    } elseif ($credits >= 3 && $practiceHours >= 60) {
                        $periodsPerSession = ($idx % 2 === 0) ? 5 : 6;
                    } else {
                        $periodsPerSession = 5;
                    }
                } else {
                    $periodsPerSession = 3;
                }

                $periodsPerWeek = $periodsPerSession;

                // Phân bổ Thứ và khung tiết sáng/chiều cho Giảng viên 1 (các giảng viên tiếp theo của môn sẽ tự động lệch Thứ & Ca học)
                $dayOfWeek = 2 + ($idx % 3); // GV1: Thứ 2, 3, 4 -> GV2: Thứ 4, 5, 6 -> GV3: Thứ 6, 7, 2
                $slots = $periodSlotsBySessionLength[$periodsPerSession] ?? [[1, 3]];
                [$startPeriod, $endPeriod] = $slots[intdiv($idx, 7) % count($slots)];

                Subject::updateOrCreate(
                    ['subject_code' => $code],
                    [
                        'name' => $name,
                        'credits' => $credits,
                        'semester' => $semesterCode,
                        'theory_hours' => $theoryHours,
                        'practice_hours' => $practiceHours,
                        'periods_per_session' => $periodsPerSession,
                        'periods_per_week' => $periodsPerWeek,
                        'day_of_week' => $dayOfWeek,
                        'start_period' => $startPeriod,
                        'end_period' => $endPeriod,
                        'lecturers' => $lecturers,
                    ]
                );
            }
        }
    }
}
