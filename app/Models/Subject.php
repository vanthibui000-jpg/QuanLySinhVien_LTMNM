<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Subject extends Model
{
    // Tên bảng môn học trong MySQL / SQLite
    protected $table = 'mon_hoc';

    /**
     * Khung giờ bắt đầu các tiết học trong ngày theo quy định của HUIT (Tiết 1 -> Tiết 16).
     * Sáng: Tiết 1-6 (07:00 - 11:45) | Chiều: Tiết 7-12 (12:30 - 17:15) | Tối: Tiết 13-16 (18:00 - 21:15).
     */
    public const PERIOD_START_TIMES = [
        1 => '07:00',
        2 => '07:45',
        3 => '08:35',
        4 => '09:30',
        5 => '10:15',
        6 => '11:00',
        7 => '12:30',
        8 => '13:15',
        9 => '14:05',
        10 => '15:00',
        11 => '15:45',
        12 => '16:30',
        13 => '18:00',
        14 => '18:45',
        15 => '19:45',
        16 => '20:30',
    ];

    /**
     * Khung giờ kết thúc các tiết học trong ngày theo quy định của HUIT (Tiết 1 -> Tiết 16).
     */
    public const PERIOD_END_TIMES = [
        1 => '07:45',
        2 => '08:30',
        3 => '09:20',
        4 => '10:15',
        5 => '11:00',
        6 => '11:45',
        7 => '13:15',
        8 => '14:00',
        9 => '14:50',
        10 => '15:45',
        11 => '16:30',
        12 => '17:15',
        13 => '18:45',
        14 => '19:30',
        15 => '20:30',
        16 => '21:15',
    ];

    /**
     * Các khung tiết chuẩn trong ngày 12 tiết chính khóa của HUIT theo số tiết/buổi.
     */
    public const STANDARD_SLOTS_BY_LENGTH = [
        3 => [[1, 3], [4, 6], [7, 9], [10, 12]],
        5 => [[1, 5], [2, 6], [7, 11], [8, 12]],
        6 => [[1, 6], [7, 12]],
    ];

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'subject_code',
        'name',
        'credits',
        'semester',
        'theory_hours',
        'practice_hours',
        'periods_per_session',
        'periods_per_week',
        'day_of_week',
        'start_period',
        'end_period',
        'lecturers',
    ];

    /**
     * Ép kiểu dữ liệu.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credits' => 'integer',
            'theory_hours' => 'integer',
            'practice_hours' => 'integer',
            'periods_per_session' => 'integer',
            'periods_per_week' => 'integer',
            'day_of_week' => 'integer',
            'start_period' => 'integer',
            'end_period' => 'integer',
        ];
    }

    public function curriculumEntry(): HasOne
    {
        return $this->hasOne(CurriculumSubject::class);
    }

    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'hoc_phan_tien_quyet', 'subject_id', 'prerequisite_id');
    }

    public function scopeWithLegacyOffering(Builder $query): Builder
    {
        return $query->where(fn (Builder $offerings) => $offerings
            ->where('lecturers', '<>', '')
            ->orWhereDoesntHave('curriculumEntry'));
    }

    public static function dayLabelFor(int $dayOfWeek): string
    {
        return match ($dayOfWeek) {
            2 => 'Thứ 2',
            3 => 'Thứ 3',
            4 => 'Thứ 4',
            5 => 'Thứ 5',
            6 => 'Thứ 6',
            7 => 'Thứ 7',
            8 => 'Chủ nhật',
            default => 'Thứ 2',
        };
    }

    public static function periodLabelFor(int $startPeriod, int $endPeriod): string
    {
        return $startPeriod === $endPeriod
            ? "Tiết {$startPeriod}"
            : "Tiết {$startPeriod}–{$endPeriod}";
    }

    public static function timeRangeFor(int $startPeriod, int $endPeriod): string
    {
        $start = self::PERIOD_START_TIMES[$startPeriod] ?? '07:00';
        $end = self::PERIOD_END_TIMES[$endPeriod] ?? '09:20';

        return "{$start} – {$end}";
    }

    public static function shiftLabelFor(int $startPeriod): string
    {
        if ($startPeriod <= 6) {
            return 'Ca sáng';
        }
        if ($startPeriod <= 12) {
            return 'Ca chiều';
        }

        return 'Ca tối';
    }

    /**
     * Danh sách giảng viên phụ trách môn học dưới dạng mảng.
     *
     * @return array<int, string>
     */
    public function getLecturerListAttribute(): array
    {
        if (!$this->lecturers) {
            return [];
        }

        $parts = preg_split('/[,;\r\n]+/', $this->lecturers) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn ($v) => $v !== ''));
    }

    /**
     * Giảng viên phụ trách chính (đầu tiên trong danh sách).
     */
    public function getPrimaryLecturerAttribute(): ?string
    {
        return $this->lecturer_list[0] ?? null;
    }

    /**
     * Lịch buổi học riêng biệt cho từng giảng viên cùng dạy môn học này (đảm bảo không trùng buổi giữa các giảng viên cùng môn).
     *
     * @return array<int, array{
     *     lecturer: string,
     *     day_of_week: int,
     *     day_label: string,
     *     start_period: int,
     *     end_period: int,
     *     period_label: string,
     *     time_range: string,
     *     shift_label: string,
     *     summary: string
     * }>
     */
    public function getLecturerSchedulesAttribute(): array
    {
        $lecturers = $this->lecturer_list;
        $baseDay = $this->day_of_week ?: 2;
        $baseStart = $this->start_period ?: 1;
        $baseEnd = $this->end_period ?: ($baseStart + ($this->periods_per_session ?: 3) - 1);
        $len = max(3, $baseEnd - $baseStart + 1);

        $slots = self::STANDARD_SLOTS_BY_LENGTH[$len] ?? [
            [$baseStart, $baseEnd],
            [$baseStart <= 6 ? 7 : 1, min(12, ($baseStart <= 6 ? 7 : 1) + $len - 1)],
        ];

        $baseSlotIdx = 0;
        foreach ($slots as $sIdx => [$sStart, $sEnd]) {
            if ($sStart === $baseStart && $sEnd === $baseEnd) {
                $baseSlotIdx = $sIdx;
                break;
            }
        }

        if (empty($lecturers)) {
            $lecturers = ['Giảng viên Bộ môn'];
        }

        $result = [];
        foreach ($lecturers as $idx => $lecturer) {
            if ($idx === 0) {
                $day = $baseDay;
                $start = $baseStart;
                $end = $baseEnd;
            } else {
                // Mỗi giảng viên dạy vào Thứ khác nhau (Thứ 2 -> Thứ 7) và xoay vòng Ca sáng / Ca chiều để không bao giờ trùng buổi
                $day = 2 + (($baseDay - 2 + ($idx % 6)) % 6);
                $slotShift = ($idx + intdiv($idx, 6)) % count($slots);
                if ($slotShift === 0 && intdiv($idx, 6) > 0) {
                    $slotShift = 1 % count($slots);
                }
                [$start, $end] = $slots[($baseSlotIdx + $slotShift) % count($slots)];
            }

            $dayLabel = self::dayLabelFor($day);
            $periodLabel = self::periodLabelFor($start, $end);
            $timeRange = self::timeRangeFor($start, $end);
            $shiftLabel = self::shiftLabelFor($start);

            $result[] = [
                'lecturer' => $lecturer,
                'day_of_week' => $day,
                'day_label' => $dayLabel,
                'start_period' => $start,
                'end_period' => $end,
                'period_label' => $periodLabel,
                'time_range' => $timeRange,
                'shift_label' => $shiftLabel,
                'summary' => "{$dayLabel} · {$periodLabel} ({$timeRange} · {$shiftLabel})",
            ];
        }

        return $result;
    }

    /**
     * Lấy lịch buổi học theo tên giảng viên đã chọn (mặc định lấy giảng viên đầu tiên).
     *
     * @return array{
     *     lecturer: string,
     *     day_of_week: int,
     *     day_label: string,
     *     start_period: int,
     *     end_period: int,
     *     period_label: string,
     *     time_range: string,
     *     shift_label: string,
     *     summary: string
     * }
     */
    public function scheduleForLecturer(?string $lecturerName = null): array
    {
        $schedules = $this->lecturer_schedules;

        if ($lecturerName !== null && $lecturerName !== '') {
            foreach ($schedules as $item) {
                if ($item['lecturer'] === $lecturerName) {
                    return $item;
                }
            }
        }

        return $schedules[0];
    }

    /**
     * Tên thứ trong tuần (Thứ 2 -> Thứ 7, Chủ nhật).
     */
    public function getDayLabelAttribute(): string
    {
        return self::dayLabelFor($this->day_of_week ?: 2);
    }

    /**
     * Nhãn tiết học trong ngày (VD: "Tiết 1–3" hoặc "Tiết 7–11").
     */
    public function getPeriodLabelAttribute(): string
    {
        $start = $this->start_period ?: 1;
        $end = $this->end_period ?: $start;

        return self::periodLabelFor($start, $end);
    }

    /**
     * Khung giờ học tương ứng với tiết bắt đầu và tiết kết thúc tại HUIT (VD: "07:00 – 09:20").
     */
    public function getTimeRangeAttribute(): string
    {
        return self::timeRangeFor($this->start_period ?: 1, $this->end_period ?: 3);
    }

    /**
     * Buổi học trong ngày theo quy định 12 tiết chính khóa + 4 tiết tối của HUIT.
     */
    public function getShiftLabelAttribute(): string
    {
        return self::shiftLabelFor($this->start_period ?: 1);
    }

    /**
     * Chuỗi tóm tắt lịch học đầy đủ (VD: "Thứ 2 · Tiết 1–3 (07:00 – 09:20)").
     */
    public function getScheduleSummaryAttribute(): string
    {
        return "{$this->day_label} · {$this->period_label} ({$this->time_range})";
    }

    /**
     * Lọc các môn học thuộc một học kỳ cụ thể.
     */
    public function scopeForSemester(Builder $query, string $semesterCode): Builder
    {
        return $query->where('semester', $semesterCode);
    }

    /**
     * Quan hệ N-1: Môn học thuộc về một học kỳ (liên kết qua cột semester -> hoc_ky.code).
     */
    public function semesterInfo(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester', 'code');
    }

    /**
     * Quan hệ 1-N: Một môn học có nhiều lượt đăng ký môn học (CourseRegistration).
     * Khóa ngoại trên bảng dang_ky_mon_hoc: subject_id.
     */
    public function courseSections(): HasMany
    {
        return $this->hasMany(CourseSection::class);
    }

    public function courseRegistrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class, 'subject_id', 'id');
    }

    /**
     * Quan hệ 1-N: Một môn học có nhiều bản ghi điểm danh (Attendance).
     * Khóa ngoại trên bảng diem_danh: subject_id.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'subject_id', 'id');
    }

    /**
     * Quan hệ 1-N: Một môn học có nhiều bản ghi điểm (Grade).
     * Khóa ngoại trên bảng diem: subject_id.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'subject_id', 'id');
    }
}
