<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    // Tên bảng môn học trong MySQL
    protected $table = 'mon_hoc';

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'subject_code',
        'name',
        'credits',
        'semester',
    ];

    /**
     * Ép kiểu dữ liệu cho số tín chỉ.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credits' => 'integer',
        ];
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
