<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    // Khai báo tên bảng thông báo trong MySQL
    protected $table = 'thong_bao';

    // Các cột cho phép thêm và cập nhật hàng loạt
    protected $fillable = [
        'user_id',
        'course_section_id',
        'title',
        'content',
        'is_pinned',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
        ];
    }

    /**
     * Sắp xếp: thông báo được ghim lên đầu, sau đó mới nhất trước.
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('is_pinned')->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Quan hệ N-1: Thông báo do một tài khoản (Admin) đăng.
     */
    public function courseSection(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function scopeVisibleToStudent(Builder $query, ?int $studentId): Builder
    {
        return $query->where(function (Builder $visible) use ($studentId) {
            $visible->whereNull('course_section_id');
            if ($studentId !== null) {
                $visible->orWhereHas('courseSection.approvedRegistrations', fn (Builder $roster) => $roster->where('student_id', $studentId));
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
