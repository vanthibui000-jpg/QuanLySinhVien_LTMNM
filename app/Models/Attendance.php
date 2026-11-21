<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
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

    /**
     * Danh sách sinh viên vắng quá ngưỡng ABSENCE_LIMIT theo từng môn học.
     * Tỷ lệ vắng = số buổi vắng / tổng số buổi đã điểm danh của môn đó.
     * Mỗi phần tử có: student, subject, total, absent, rate (%).
     */
    public static function absenceWarnings(?int $studentId = null, ?int $subjectId = null): Collection
    {
        $rows = static::query()
            ->selectRaw('student_id, subject_id, COUNT(*) AS total, SUM(status = ?) AS absent', ['absent'])
            ->when($studentId, fn ($q) => $q->where('student_id', $studentId))
            ->when($subjectId, fn ($q) => $q->where('subject_id', $subjectId))
            ->groupBy('student_id', 'subject_id')
            ->havingRaw('SUM(status = ?) * 100 > ? * COUNT(*)', ['absent', self::ABSENCE_LIMIT])
            ->get();

        $students = Student::with(['user', 'classroom'])->whereIn('id', $rows->pluck('student_id'))->get()->keyBy('id');
        $subjects = Subject::whereIn('id', $rows->pluck('subject_id'))->get()->keyBy('id');

        return $rows->map(fn ($r) => (object) [
            'student' => $students[$r->student_id] ?? null,
            'subject' => $subjects[$r->subject_id] ?? null,
            'total' => (int) $r->total,
            'absent' => (int) $r->absent,
            'rate' => round($r->absent * 100 / $r->total, 1),
        ])->sortByDesc('rate')->values();
    }
}
