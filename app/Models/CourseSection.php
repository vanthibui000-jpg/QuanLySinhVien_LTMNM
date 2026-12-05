<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseSection extends Model
{
    public const GRADE_LABELS = [
        'draft' => 'Nháp',
        'review' => 'Chờ duyệt',
        'approved' => 'Đã duyệt',
        'published' => 'Đã công bố',
    ];

    protected $table = 'lop_hoc_phan';

    protected $fillable = [
        'code', 'subject_id', 'semester_id', 'lecturer_id', 'day_of_week',
        'start_period', 'end_period', 'capacity', 'registration_open',
        'grade_status', 'return_reason', 'published_at', 'snapshot_revision', 'cancelled_at', 'cancellation_reason',
        'teaching_starts_on', 'teaching_ends_on', 'room', 'exam_date', 'exam_start_period', 'exam_end_period', 'exam_room',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'start_period' => 'integer',
            'end_period' => 'integer',
            'registration_open' => 'boolean',
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'teaching_starts_on' => 'date',
            'teaching_ends_on' => 'date',
            'exam_date' => 'date',
            'exam_start_period' => 'integer',
            'exam_end_period' => 'integer',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class);
    }

    public function approvedRegistrations(): HasMany
    {
        return $this->registrations()->where('status', 'approved');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CourseSession::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(CourseSectionEvent::class);
    }

    public function scopeOperational(Builder $query): Builder
    {
        return $query->whereNull('snapshot_revision')->whereNull('cancelled_at');
    }

    public function scopeAcceptingRegistrations(Builder $query): Builder
    {
        return $query->operational()->where('registration_open', true)
            ->where('grade_status', 'draft')
            ->whereHas('semester', fn (Builder $semester) => $semester->open());
    }

    public function canEnroll(): bool
    {
        return $this->snapshot_revision === null && $this->cancelled_at === null
            && $this->registration_open && $this->grade_status === 'draft';
    }

    public function getScheduleLabelAttribute(): string
    {
        return Subject::dayLabelFor($this->day_of_week).' · '
            .Subject::periodLabelFor($this->start_period, $this->end_period)
            .' ('.Subject::timeRangeFor($this->start_period, $this->end_period).')'
            .($this->room ? ' · '.$this->room : '');
    }

    public function recordEvent(User $actor, string $action, ?string $reason = null, ?array $details = null): void
    {
        $this->events()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'reason' => $reason,
            'details' => $details,
        ]);
    }
}
