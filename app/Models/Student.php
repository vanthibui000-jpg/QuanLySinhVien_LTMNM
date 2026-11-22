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
        'enrollment_year',
        'dob',
        'phone',
    ];

    /**
     * Ép kiểu dữ liệu cho ngày sinh (dob) và năm nhập học.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'enrollment_year' => 'integer',
        ];
    }

    /**
     * Năm tốt nghiệp dự kiến (hệ đào tạo 4 năm = 8 học kỳ).
     */
    public function getGraduationYearAttribute(): int
    {
        return ($this->enrollment_year ?: 2026) + 4;
    }

    /**
     * Chuỗi niên khóa / khóa học (VD: "2026 - 2030").
     */
    public function getAcademicCourseAttribute(): string
    {
        $start = $this->enrollment_year ?: 2026;

        return "{$start} - " . ($start + 4);
    }

    /**
     * Năm học thứ mấy của sinh viên dựa trên năm nhập học (Năm 1 -> Năm 4).
     */
    public function getCurrentStudyYearAttribute(): int
    {
        $start = $this->enrollment_year ?: 2026;
        $diff = (int) now()->year - $start + 1;

        return max(1, min(4, $diff));
    }

    /**
     * Cặp học kỳ tương ứng với năm học hiện tại của khóa (VD: Năm 1 -> "HK1 - HK2").
     */
    public function getSemesterRangeForCohortAttribute(): string
    {
        $year = $this->current_study_year;
        $hkOdd = ($year - 1) * 2 + 1;
        $hkEven = $hkOdd + 1;

        return "HK{$hkOdd} - HK{$hkEven}";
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
