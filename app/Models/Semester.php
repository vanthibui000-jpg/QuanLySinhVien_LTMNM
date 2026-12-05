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
        'registration_by_section',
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
            'registration_by_section' => 'boolean',
        ];
    }

    /**
     * Phạm vi truy vấn: chỉ các học kỳ đang mở đăng ký môn học.
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_registration_open', true)->where('registration_by_section', false);
    }

    public function scopePublishedRegistration(Builder $query): Builder
    {
        $now = now();

        return $query->where(fn (Builder $terms) => $terms->open()->orWhere(fn (Builder $managed) => $managed
            ->where('registration_by_section', true)->whereHas('registrationPeriods', fn (Builder $periods) => $periods
                ->whereIn('kind', ['standard', 'supplement'])->where('opens_at', '<=', $now)->where('closes_at', '>', $now))));
    }

    public function registrationPeriods(): HasMany
    {
        return $this->hasMany(RegistrationPeriod::class)->orderBy('opens_at');
    }

    public function registrationConditions(): HasMany
    {
        return $this->hasMany(StudentRegistrationCondition::class);
    }

    public function registrationPeriodFor(Student $student): ?RegistrationPeriod
    {
        $now = now();

        return $this->registrationPeriods->first(fn (RegistrationPeriod $period) =>
            ($period->enrollment_year === null || $period->enrollment_year === $student->enrollment_year)
            && $now->gte($period->opens_at) && $now->lt($period->closes_at));
    }

    /**
     * Khóa tất cả các học kỳ khác để đảm bảo tại một thời điểm chỉ có tối đa 1 học kỳ hiện tại đang mở.
     */
    public static function closeOthers(?int $exceptId = null): void
    {
        $query = static::where('is_registration_open', true);

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        $query->update(['is_registration_open' => false]);
    }

    /**
     * Quan hệ 1-N: Một học kỳ mở danh sách các môn học thuộc học kỳ đó (liên kết qua cột code).
     */
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class, 'semester', 'code');
    }

    /**
     * Quan hệ 1-N: Một học kỳ có nhiều lượt đăng ký môn học (liên kết qua cột code).
     */
    public function courseRegistrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class, 'semester', 'code');
    }

    public function courseSections(): HasMany
    {
        return $this->hasMany(CourseSection::class);
    }

    /**
     * Quan hệ 1-N: Một học kỳ có nhiều bản ghi điểm (liên kết qua cột code).
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'semester', 'code');
    }
}
