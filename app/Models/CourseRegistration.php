<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseRegistration extends Model
{
    use SoftDeletes;

    public const END_LABELS = [
        'cancelled' => 'Đã hủy đăng ký',
        'withdrawn' => 'Đã rút học phần',
        'class_cancelled' => 'Lớp bị hủy',
    ];

    public function archive(string $reason): void
    {
        $this->forceFill(['end_reason' => $reason, 'active_key' => null])->save();
        $this->delete();
    }
    // Khai báo tên bảng đăng ký môn học trong MySQL / SQLite
    protected $table = 'dang_ky_mon_hoc';

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'student_id',
        'subject_id',
        'semester',
        'course_section_id',
        'lecturer_name',
        'day_of_week',
        'start_period',
        'end_period',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'start_period' => 'integer',
            'end_period' => 'integer',
        ];
    }

    /**
     * Tên giảng viên hiển thị (ưu tiên giảng viên đã chọn khi đăng ký, nếu trống thì lấy giảng viên chính của môn).
     */
    public function getDisplayLecturerAttribute(): ?string
    {
        if ($this->courseSection?->snapshot_revision) {
            return $this->lecturer_name;
        }

        return $this->courseSection?->lecturer?->user?->name ?? ($this->lecturer_name ?: $this->subject?->primary_lecturer);
    }

    /**
     * Lịch buổi học thực tế của bản ghi đăng ký này (theo giảng viên sinh viên đã chọn).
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
    public function getEffectiveScheduleAttribute(): array
    {
        if ($this->day_of_week && $this->start_period && $this->end_period) {
            $day = (int) $this->day_of_week;
            $start = (int) $this->start_period;
            $end = (int) $this->end_period;
            $dayLabel = Subject::dayLabelFor($day);
            $periodLabel = Subject::periodLabelFor($start, $end);
            $timeRange = Subject::timeRangeFor($start, $end);
            $shiftLabel = Subject::shiftLabelFor($start);

            return [
                'lecturer' => $this->display_lecturer ?? '',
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

        if ($this->subject) {
            return $this->subject->scheduleForLecturer($this->lecturer_name);
        }

        return [
            'lecturer' => $this->lecturer_name ?? '',
            'day_of_week' => 2,
            'day_label' => 'Thứ 2',
            'start_period' => 1,
            'end_period' => 3,
            'period_label' => 'Tiết 1–3',
            'time_range' => '07:00 – 09:20',
            'shift_label' => 'Ca sáng',
            'summary' => 'Thứ 2 · Tiết 1–3 (07:00 – 09:20 · Ca sáng)',
        ];
    }

    /**
     * Kiểm tra xem sinh viên trong học kỳ $semester có môn nào đã đăng ký bị trùng Thứ và giao Tiết học hay không.
     */
    public static function findScheduleConflict(
        int $studentId,
        string $semester,
        int $dayOfWeek,
        int $startPeriod,
        int $endPeriod,
        ?int $ignoreSubjectId = null
    ): ?self {
        $existing = static::with(['subject', 'courseSection.lecturer.user'])
            ->where('student_id', $studentId)
            ->where('semester', $semester)
            ->when($ignoreSubjectId !== null, fn ($q) => $q->where('subject_id', '!=', $ignoreSubjectId))
            ->get();

        foreach ($existing as $reg) {
            if ($reg->overlaps($dayOfWeek, $startPeriod, $endPeriod)) {
                return $reg;
            }
        }

        return null;
    }

    public function overlaps(int $dayOfWeek, int $startPeriod, int $endPeriod): bool
    {
        $schedule = $this->effective_schedule;

        return $schedule['day_of_week'] === $dayOfWeek
            && $startPeriod <= $schedule['end_period'] && $endPeriod >= $schedule['start_period'];
    }

    /**
     * Quan hệ N-1: Bản ghi đăng ký môn học thuộc về một sinh viên (Student).
     * Khóa ngoại: student_id.
     */
    public function courseSection(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'id');
    }

    /**
     * Quan hệ N-1: Bản ghi đăng ký môn học thuộc về một môn học (Subject).
     * Khóa ngoại: subject_id.
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id', 'id');
    }

    /**
     * Quan hệ N-1: Thuộc về một học kỳ (liên kết cột semester với hoc_ky.code).
     */
    public function semesterInfo(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester', 'code');
    }
}
