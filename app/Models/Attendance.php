<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Attendance extends Model
{
    // Khai báo tên bảng điểm danh trong MySQL
    protected $table = 'diem_danh';

    // Ngưỡng vắng tối đa (%): vắng QUÁ ngưỡng này thì không đủ điều kiện dự thi
    public const ABSENCE_LIMIT = 20;

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'student_id',
        'subject_id',
        'course_session_id',
        'course_registration_id',
        'date',
        'status',
    ];

    /**
     * Ép kiểu dữ liệu cho ngày điểm danh (date).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * Quan hệ N-1: Bản ghi điểm danh thuộc về một sinh viên (Student).
     * Khóa ngoại: student_id.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'id');
    }

    /**
     * Quan hệ N-1: Bản ghi điểm danh thuộc về một môn học (Subject).
     * Khóa ngoại: subject_id.
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id', 'id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(CourseRegistration::class, 'course_registration_id');
    }

    public function scopeForCurrentRegistration(Builder $query): Builder
    {
        return $query->where(fn (Builder $visible) => $visible->whereNull('course_registration_id')->orWhereHas('registration'));
    }

    /**
     * Tỷ lệ vắng theo từng lượt đăng ký. Dữ liệu cũ được nhóm theo sinh viên và môn.
     */
    public static function absenceWarnings(?int $studentId = null, ?int $subjectId = null, ?int $courseSectionId = null): Collection
    {
        $rows = static::forCurrentRegistration()
            ->selectRaw('student_id, subject_id, course_registration_id, COUNT(*) AS total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS absent', ['absent'])
            ->when($studentId, fn ($q) => $q->where('student_id', $studentId))
            ->when($subjectId, fn ($q) => $q->where('subject_id', $subjectId))
            ->when($courseSectionId, fn ($q) => $q->whereHas('registration', fn ($registration) => $registration->where('course_section_id', $courseSectionId)))
            ->with('registration.courseSection')
            ->groupBy('student_id', 'subject_id', 'course_registration_id')
            ->havingRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) * 100 > (? + 0) * COUNT(*)', ['absent', self::ABSENCE_LIMIT])
            ->get();

        $students = Student::with(['user', 'classroom'])->whereIn('id', $rows->pluck('student_id'))->get()->keyBy('id');
        $subjects = Subject::whereIn('id', $rows->pluck('subject_id'))->get()->keyBy('id');

        return $rows->map(fn ($r) => (object) [
            'student' => $students[$r->student_id] ?? null,
            'subject' => $subjects[$r->subject_id] ?? null,
            'section' => $r->registration?->courseSection,
            'total' => (int) $r->total,
            'absent' => (int) $r->absent,
            'rate' => round($r->absent * 100 / $r->total, 1),
        ])->sortByDesc('rate')->values();
    }
}
