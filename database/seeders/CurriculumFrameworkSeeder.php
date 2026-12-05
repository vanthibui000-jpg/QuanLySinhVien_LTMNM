<?php

namespace Database\Seeders;

use App\Models\CurriculumElectiveGroup;
use App\Models\CurriculumSubject;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CurriculumFrameworkSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->addMissingSubjects();

            $subjects = Subject::pluck('id', 'subject_code');

            foreach ($this->framework() as $semester => $groups) {
                $position = 0;

                foreach ($groups as $number => $requirement) {
                    $electiveGroupId = null;

                    if ($number > 0) {
                        $electiveGroupId = CurriculumElectiveGroup::updateOrCreate(
                            ['semester_number' => $semester, 'number' => $number],
                            [
                                'required_credits' => $requirement['credits'],
                                'counts_toward_degree' => ! str_ends_with($requirement['subjects'][0], '*'),
                            ],
                        )->id;
                    }

                    foreach ($requirement['subjects'] as $listedCode) {
                        $code = rtrim($listedCode, '*');
                        $subjectId = $subjects->get($code) ?? throw new RuntimeException("Thiếu học phần {$code} trong danh mục.");

                        CurriculumSubject::updateOrCreate(['subject_id' => $subjectId], [
                            'elective_group_id' => $electiveGroupId,
                            'semester_number' => $semester,
                            'position' => ++$position,
                            'counts_toward_degree' => $code === $listedCode,
                        ]);
                    }
                }
            }
        });
    }

    private function addMissingSubjects(): void
    {
        $missingSubjects = [
            ['0101100997', 'Ảo hóa và điện toán đám mây', 2, 30, 0],
            ['0101100998', 'Thực hành Ảo hóa và Điện toán đám mây', 1, 0, 30],
            ['0101102542', 'Lập trình mạng', 2, 15, 30],
            ['0101101034', 'Bảo mật Hệ thống thông tin', 2, 30, 0],
            ['0101101035', 'Thực hành Bảo mật Hệ thống thông tin', 1, 0, 30],
            ['0101102529', 'Trí tuệ nhân tạo', 2, 30, 0],
            ['0101102558', 'Kỹ thuật phân tích dữ liệu', 2, 30, 0],
        ];

        foreach ($missingSubjects as [$code, $name, $credits, $theoryHours, $practiceHours]) {
            $periodsPerSession = $practiceHours > 0 ? 5 : 3;

            Subject::firstOrCreate(['subject_code' => $code], [
                'name' => $name,
                'semester' => 'HK5',
                'credits' => $credits,
                'theory_hours' => $theoryHours,
                'practice_hours' => $practiceHours,
                'periods_per_session' => $periodsPerSession,
                'periods_per_week' => $periodsPerSession,
                'end_period' => $periodsPerSession,
            ]);
        }
    }

    // Nhóm 0 là học phần bắt buộc. Dấu * giữ các yêu cầu Quốc phòng, Thể chất ngoài tổng 151 tín chỉ.
    private function framework(): array
    {
        return [
            1 => [
                0 => ['credits' => 0, 'subjects' => [
                    '0101001657*', '0101002298', '0101007641', '0101100651',
                    '0101100984', '0101101922', '0101101923', '0101101924',
                ]],
            ],
            2 => [
                0 => ['credits' => 0, 'subjects' => [
                    '0101001662*', '0101003158', '0101005322', '0101006322',
                    '0101100822', '0101101943', '0101101961',
                ]],
                1 => ['credits' => 2, 'subjects' => [
                    '0101001697*', '0101001703*', '0101001704*', '0101001705*',
                    '0101001706*', '0101001707*', '0101103085*', '0101103086*',
                    '0101103087*',
                ]],
                2 => ['credits' => 4, 'subjects' => [
                    '0101003015', '0101003731', '0101004030', '0101100933',
                    '0101100936',
                ]],
            ],
            3 => [
                0 => ['credits' => 0, 'subjects' => [
                    '0101000476', '0101001669*', '0101001677*', '0101001742',
                    '0101002289', '0101100823', '0101100986',
                ]],
                1 => ['credits' => 2, 'subjects' => [
                    '0101001693*', '0101001694*', '0101001695*', '0101001696*',
                    '0101001701*', '0101101334*', '0101103088*', '0101103089*',
                    '0101103090*',
                ]],
                2 => ['credits' => 3, 'subjects' => [
                    '0101001565', '0101005177', '0101007064',
                ]],
            ],
            4 => [
                0 => ['credits' => 0, 'subjects' => [
                    '0101001625', '0101005281', '0101100824', '0101101954',
                    '0101101958', '0101101959', '0101101962',
                ]],
                1 => ['credits' => 1, 'subjects' => [
                    '0101001702*', '0101001718*', '0101001719*', '0101100929*',
                    '0101100930*', '0101100931*', '0101103091*', '0101103092*',
                    '0101103093*',
                ]],
                2 => ['credits' => 3, 'subjects' => [
                    '0101004725', '0101101955', '0101101967',
                ]],
            ],
            5 => [
                0 => ['credits' => 0, 'subjects' => [
                    '0101002921', '0101101040', '0101101963', '0101101968',
                ]],
                1 => ['credits' => 3, 'subjects' => [
                    '0101100997', '0101100998', '0101101964', '0101101965',
                    '0101101966', '0101102542',
                ]],
                2 => ['credits' => 3, 'subjects' => [
                    '0101007881', '0101101034', '0101101035', '0101101979',
                    '0101101983',
                ]],
                3 => ['credits' => 3, 'subjects' => [
                    '0101006237', '0101102529', '0101102558',
                ]],
            ],
            6 => [
                0 => ['credits' => 0, 'subjects' => [
                    '0101101956', '0101101957', '0101101969', '0101101970',
                    '0101101973', '0101101974', '0101101976', '0101101977',
                ]],
                1 => ['credits' => 3, 'subjects' => [
                    '0101000002', '0101000609', '0101101980', '0101101982',
                    '0101101984', '0101102539',
                ]],
            ],
            7 => [
                0 => ['credits' => 0, 'subjects' => [
                    '0101101971', '0101101972', '0101101975', '0101102007',
                    '0101102008',
                ]],
                1 => ['credits' => 4, 'subjects' => [
                    '0101101978', '0101101981', '0101101985', '0101101986',
                ]],
            ],
            8 => [
                0 => ['credits' => 0, 'subjects' => [
                    '0101101015', '0101102009', '0101102010', '0101102011',
                    '0101102012',
                ]],
            ],
        ];
    }
}
