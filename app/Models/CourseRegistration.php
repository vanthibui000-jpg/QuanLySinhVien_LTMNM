<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseRegistration extends Model
{
    // Khai báo tên bảng đăng ký môn học trong MySQL
    protected $table = 'dang_ky_mon_hoc';

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'student_id',
        'subject_id',
        'semester',
        'status',
    ];

    /**
     * Quan hệ N-1: Bản ghi đăng ký môn học thuộc về một sinh viên (Student).
     * Khóa ngoại: student_id.
     */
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
