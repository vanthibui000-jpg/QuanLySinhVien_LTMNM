<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Department extends Model
{
    // Khai báo tên bảng khoa trong MySQL
    protected $table = 'khoa';

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'department_code',
        'name',
    ];

    /**
     * Quan hệ 1-N: Một khoa có nhiều lớp học (Classroom).
     */
    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'department_id', 'id');
    }

    /**
     * Quan hệ 1-N gián tiếp: Một khoa có nhiều sinh viên thông qua lớp học.
     */
    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(Student::class, Classroom::class, 'department_id', 'class_id', 'id', 'id');
    }
}
