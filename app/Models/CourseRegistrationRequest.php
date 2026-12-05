<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseRegistrationRequest extends Model
{
    public const REASONS = [
        'full' => 'Lớp đã đầy',
        'not_offered' => 'Chưa mở lớp',
        'conflict' => 'Trùng lịch',
        'eligibility' => 'Vướng điều kiện đăng ký',
        'other' => 'Lý do khác',
    ];

    protected $table = 'yeu_cau_dang_ky_hoc_phan';

    protected $fillable = ['semester_id', 'student_id', 'subject_id', 'reason', 'note', 'response', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
