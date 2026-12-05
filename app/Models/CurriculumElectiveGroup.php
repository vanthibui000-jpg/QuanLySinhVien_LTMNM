<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CurriculumElectiveGroup extends Model
{
    protected $table = 'nhom_tu_chon';

    public $timestamps = false;

    protected $fillable = ['semester_number', 'number', 'required_credits', 'counts_toward_degree'];

    protected function casts(): array
    {
        return ['counts_toward_degree' => 'boolean'];
    }
}
