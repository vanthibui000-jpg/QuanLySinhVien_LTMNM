<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationPeriod extends Model
{
    public const LABELS = [
        'standard' => 'Đợt chính',
        'supplement' => 'Đợt bổ sung',
        'withdrawal' => 'Đợt rút học phần',
    ];

    protected $table = 'dot_dang_ky';

    public $timestamps = false;

    protected $fillable = ['kind', 'opens_at', 'closes_at', 'enrollment_year'];

    protected function casts(): array
    {
        return ['opens_at' => 'datetime', 'closes_at' => 'datetime', 'enrollment_year' => 'integer'];
    }
}
