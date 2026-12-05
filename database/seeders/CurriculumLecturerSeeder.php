<?php

namespace Database\Seeders;

use App\Models\CurriculumSubject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CurriculumLecturerSeeder extends Seeder
{
    public function run(): void
    {
        // Mỗi giảng viên phụ trách 2–3 học phần, tối đa một học phần trong mỗi học kỳ.
        $assignments = [
            'PGS.TS. Đỗ Phan Thuận' => ['0101100986', '0101101964', '0101102010'],
            'PGS.TS. Vũ Thanh Nguyên' => ['0101101963', '0101102012'],
            'ThS. Dương Thị Mộng Thùy' => ['0101005281', '0101000002'],
            'ThS. Đào Minh Châu' => ['0101101924', '0101102008'],
            'ThS. Đinh Huy Hoàng' => ['0101005322', '0101101974'],
            'ThS. Đinh Nguyễn Trọng Nghĩa' => ['0101101961', '0101101955'],
            'ThS. Đinh Thị Mận' => ['0101100930', '0101101977'],
            'ThS. Đinh Thị Tâm' => ['0101101962', '0101101984'],
            'ThS. Hồ Hải Quân' => ['0101103085', '0101103088', '0101001702'],
            'ThS. Huỳnh Thị Cẩm Dung' => ['0101007881', '0101101980'],
            'ThS. Huỳnh Thị Châu Lan' => ['0101103087', '0101101958'],
            'ThS. Lâm Thị Họa Mi' => ['0101004725', '0101102539'],
            'ThS. Lê Anh Tuấn' => ['0101001703', '0101001701', '0101103091'],
            'ThS. Lữ Thị Cẩm Tú (NCS)' => ['0101100822', '0101100823', '0101100824'],
            'ThS. Mạnh Thiên Lý' => ['0101005177', '0101002921'],
            'ThS. NCS. Bùi Công Danh' => ['0101101969', '0101101978'],
            'ThS. NCS. Nguyễn Quốc Sử' => ['0101002289', '0101100998'],
            'ThS. NCS. Nguyễn Văn Tùng' => ['0101101954', '0101102542'],
            'ThS. NCS. Trần Đắc Tốt' => ['0101101967', '0101101035'],
            'ThS. Ngô Dương Hà (NCS)' => ['0101103090', '0101101972'],
            'ThS. Nguyễn Hải Yến' => ['0101001707', '0101001695', '0101001719'],
            'ThS. Nguyễn Thị Hồng Thảo' => ['0101101983', '0101101973'],
            'ThS. Nguyễn Thị Huyền Trang' => ['0101101959', '0101000609'],
            'ThS. Nguyễn Thị Thanh Thủy' => ['0101006322', '0101000476'],
            'ThS. Nguyễn Thị Thùy Trang' => ['0101100933', '0101101968'],
            'ThS. Nguyễn Văn Lễ (NCS)' => ['0101100936', '0101101976'],
            'ThS. Phạm Tuấn Khiêm' => ['0101001706', '0101101334', '0101100929'],
            'ThS. Phan Thị Ngọc Mai' => ['0101004030', '0101101981'],
            'ThS. Trần Đinh Toàn' => ['0101001705', '0101001693', '0101103093'],
            'ThS. Trần Thị Bích Vân' => ['0101101966', '0101101986'],
            'ThS. Trần Thị Vân Anh' => ['0101002298', '0101100931'],
            'ThS. Trần Văn Thọ' => ['0101001704', '0101001694'],
            'ThS. Võ Hoàng Hải' => ['0101001697', '0101001696', '0101001718'],
            'ThS. Vũ Phú Lộc (NCS)' => ['0101103086', '0101103089', '0101103092'],
            'ThS. Vũ Văn Vinh' => ['0101102007', '0101101015'],
            'TS. Huỳnh Thái Học' => ['0101001677', '0101102529', '0101101957'],
            'TS. Lê Trần Minh Đạt' => ['0101101040', '0101101956'],
            'TS. Lê Tỷ Khánh' => ['0101100997', '0101101975'],
            'TS. Nguyễn Hồng Vũ' => ['0101003158', '0101101034', '0101101985'],
            'TS. Nguyễn Thanh Long' => ['0101102558', '0101101970'],
            'TS. Nguyễn Thành Ngô' => ['0101001657', '0101001662', '0101001669'],
            'TS. Nguyễn Thị Bích Ngân' => ['0101003731', '0101102009'],
            'TS. Nguyễn Thị Định' => ['0101100651', '0101001625', '0101101982'],
            'TS. Nguyễn Tuấn Anh' => ['0101101923', '0101007064'],
            'TS. Phạm Nguyễn Huy Phương' => ['0101001565', '0101101979'],
            'TS. Phùng Thế Bảo' => ['0101007641', '0101101943', '0101101971'],
            'TS. Trần Khải Thiện' => ['0101101922', '0101006237', '0101102011'],
            'TS. Trần Việt Hùng' => ['0101100984', '0101003015'],
            'TS. Vũ Đức Thịnh' => ['0101001742', '0101101965'],
        ];

        DB::transaction(function () use ($assignments) {
            $entries = CurriculumSubject::with('subject:id,subject_code')->get()
                ->keyBy(fn (CurriculumSubject $entry) => $entry->subject->subject_code);

            foreach ($assignments as $lecturer => $subjectCodes) {
                foreach ($subjectCodes as $code) {
                    $entry = $entries->get($code) ?? throw new RuntimeException("Thiếu học phần {$code} trong chương trình khung.");
                    $entry->update(['lead_lecturer_name' => $lecturer]);
                }
            }
        });
    }
}
