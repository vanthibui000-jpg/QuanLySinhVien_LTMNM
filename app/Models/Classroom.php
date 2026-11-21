<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    // Khai báo tên bảng lớp học trong MySQL
    protected $table = 'lop_hoc';

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'class_code',
        'name',
        'department_id',
    ];

    /**
     * Quan hệ N-1: Lớp học thuộc về một khoa (Department).
     * Khóa ngoại: department_id.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    /**
     * Quan hệ 1-N: Một lớp học (Classroom) có nhiều sinh viên (Student).
     * Khóa ngoại trên bảng sinh_vien là class_id.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'class_id', 'id');
    }
}
