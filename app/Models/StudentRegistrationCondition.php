<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentRegistrationCondition extends Model
{
    protected $table = 'dieu_kien_dang_ky_sinh_vien';

    protected $fillable = ['student_id', 'hold_reason', 'minimum_credits', 'maximum_credits', 'fees_paid'];

    protected function casts(): array
    {
        return ['minimum_credits' => 'integer', 'maximum_credits' => 'integer', 'fees_paid' => 'boolean'];
    }
}
