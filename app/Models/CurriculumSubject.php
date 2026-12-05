<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurriculumSubject extends Model
{
    protected $table = 'hoc_phan_khung';

    public $timestamps = false;

    protected $fillable = [
        'subject_id', 'elective_group_id', 'semester_number', 'position', 'counts_toward_degree', 'lead_lecturer_name',
    ];

    protected function casts(): array
    {
        return ['counts_toward_degree' => 'boolean'];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function electiveGroup(): BelongsTo
    {
        return $this->belongsTo(CurriculumElectiveGroup::class);
    }
}
