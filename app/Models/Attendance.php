<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    // Khai báo tên bảng điểm danh trong MySQL
    protected $table = 'diem_danh';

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
}
