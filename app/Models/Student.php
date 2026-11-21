<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    // Khai báo tên bảng sinh viên trong MySQL
    protected $table = 'sinh_vien';

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'user_id',
        'class_id',
        'student_code',
        'dob',
        'phone',
    ];

    /**
     * Ép kiểu dữ liệu cho ngày sinh (dob).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dob' => 'date',
        ];
    }

    /**
     * Quan hệ N-1 (1-1 ngược): Hồ sơ sinh viên thuộc về một tài khoản (User).
     * Khóa ngoại: user_id.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Quan hệ N-1: Sinh viên thuộc về một lớp học (Classroom).
     * Khóa ngoại: class_id.
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id', 'id');
    }

    /**
     * Quan hệ 1-N: Một sinh viên có nhiều lượt đăng ký môn học (CourseRegistration).
     * Khóa ngoại trên bảng dang_ky_mon_hoc: student_id.
     */
    public function courseRegistrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class, 'student_id', 'id');
    }

    /**
     * Quan hệ 1-N: Một sinh viên có nhiều bản ghi điểm danh (Attendance).
     * Khóa ngoại trên bảng diem_danh: student_id.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'student_id', 'id');
    }

    /**
     * Quan hệ 1-N: Một sinh viên có nhiều bản ghi điểm (Grade).
     * Khóa ngoại trên bảng diem: student_id.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'student_id', 'id');
    }
}
