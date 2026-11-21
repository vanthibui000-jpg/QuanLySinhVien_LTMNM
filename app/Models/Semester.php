<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    // Khai báo tên bảng học kỳ trong MySQL
    protected $table = 'hoc_ky';

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'code',
        'name',
        'start_date',
        'end_date',
        'is_registration_open',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_registration_open' => 'boolean',
        ];
    }

    /**
     * Phạm vi truy vấn: chỉ các học kỳ đang mở đăng ký môn học.
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_registration_open', true);
    }

    /**
     * Quan hệ 1-N: Một học kỳ có nhiều lượt đăng ký môn học (liên kết qua cột code).
     */
    public function courseRegistrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class, 'semester', 'code');
    }

    /**
     * Quan hệ 1-N: Một học kỳ có nhiều bản ghi điểm (liên kết qua cột code).
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'semester', 'code');
    }
}
