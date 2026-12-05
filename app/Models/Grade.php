<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    // Khai báo tên bảng điểm trong MySQL
    protected $table = 'diem';

    // Trọng số tính điểm tổng kết
    public const WEIGHT_ATTENDANCE = 0.1;
    public const WEIGHT_MIDTERM = 0.3;
    public const WEIGHT_FINAL = 0.6;

    // Điểm tổng kết tối thiểu để qua môn
    public const PASS_SCORE = 4.0;

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'student_id',
        'subject_id',
        'semester',
        'course_section_id',
        'course_registration_id',
        'attendance_score',
        'midterm_score',
        'final_score',
        'total_score',
    ];

    /**
     * Ép kiểu dữ liệu các cột điểm.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attendance_score' => 'float',
            'midterm_score' => 'float',
            'final_score' => 'float',
            'total_score' => 'float',
        ];
    }

    /**
     * Tự động tính lại điểm tổng kết mỗi khi lưu.
     * Chỉ tính khi đã có đủ 3 đầu điểm, ngược lại để trống.
     */
    protected static function booted(): void
    {
        static::saving(function (Grade $grade) {
            $grade->total_score = self::computeTotal(
                $grade->attendance_score,
                $grade->midterm_score,
                $grade->final_score
            );
        });
    }

    /**
     * Công thức: Tổng kết = CC * 10% + GK * 30% + CK * 60% (làm tròn 1 chữ số).
     */
    public static function computeTotal(?float $attendance, ?float $midterm, ?float $final): ?float
    {
        if ($attendance === null || $midterm === null || $final === null) {
            return null;
        }

        return round(
            $attendance * self::WEIGHT_ATTENDANCE
            + $midterm * self::WEIGHT_MIDTERM
            + $final * self::WEIGHT_FINAL,
            1
        );
    }

    /**
     * Quy đổi điểm hệ 10 sang điểm chữ và điểm hệ 4.
     *
     * @return array{0: string, 1: float}|null
     */
    public static function convertScore(?float $score): ?array
    {
        if ($score === null) {
            return null;
        }

        return match (true) {
            $score >= 8.5 => ['A', 4.0],
            $score >= 8.0 => ['B+', 3.5],
            $score >= 7.0 => ['B', 3.0],
            $score >= 6.5 => ['C+', 2.5],
            $score >= 5.5 => ['C', 2.0],
            $score >= 5.0 => ['D+', 1.5],
            $score >= 4.0 => ['D', 1.0],
            default => ['F', 0.0],
        };
    }

    /**
     * Tổng hợp kết quả học tập từ một tập bản ghi điểm (đã nạp sẵn quan hệ subject).
     * GPA tính theo trọng số tín chỉ, chỉ trên các môn đã có điểm tổng kết.
     *
     * @param  iterable<Grade>  $grades
     * @return array{gpa10: string, gpa4: string, passed_credits: int, failed_count: int}
     */
    public static function summarize(iterable $grades): array
    {
        $graded = collect($grades)->whereNotNull('total_score');
        $credits = fn (Grade $g) => $g->subject?->credits ?? 0;
        $totalCredits = $graded->sum($credits);

        return [
            'gpa10' => $totalCredits > 0
                ? number_format($graded->sum(fn ($g) => $g->total_score * $credits($g)) / $totalCredits, 2)
                : '-',
            'gpa4' => $totalCredits > 0
                ? number_format($graded->sum(fn ($g) => $g->grade_point * $credits($g)) / $totalCredits, 2)
                : '-',
            'passed_credits' => $graded->filter(fn ($g) => $g->is_passed)->sum($credits),
            'failed_count' => $graded->filter(fn ($g) => $g->is_passed === false)->count(),
        ];
    }

    /**
     * Điểm chữ (A, B+, B, ...). Trả về null nếu chưa có điểm tổng kết.
     */
    public function getLetterGradeAttribute(): ?string
    {
        return self::convertScore($this->total_score)[0] ?? null;
    }

    /**
     * Điểm hệ 4. Trả về null nếu chưa có điểm tổng kết.
     */
    public function getGradePointAttribute(): ?float
    {
        return self::convertScore($this->total_score)[1] ?? null;
    }

    /**
     * Kết quả: true = Đạt, false = Không đạt, null = Chưa có điểm.
     */
    public function getIsPassedAttribute(): ?bool
    {
        return $this->total_score === null ? null : $this->total_score >= self::PASS_SCORE;
    }

    /**
     * Quan hệ N-1: Bản ghi điểm thuộc về một sinh viên (Student).
     */
    public function courseSection(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where(function (Builder $visible) {
            $visible->whereNull('course_section_id')
                ->orWhereHas('courseSection', fn (Builder $section) => $section->where('grade_status', 'published'));
        });
    }

    public function scopeBeforeSemester(Builder $query, Semester $semester): Builder
    {
        return $query->where('semester', '<>', $semester->code)
            ->when($semester->start_date, fn ($query, $date) => $query->whereHas('semesterInfo', fn ($term) => $term->where('start_date', '<', $date)));
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'id');
    }

    /**
     * Quan hệ N-1: Bản ghi điểm thuộc về một môn học (Subject).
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
