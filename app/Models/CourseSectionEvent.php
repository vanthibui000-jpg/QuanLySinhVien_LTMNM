<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseSectionEvent extends Model
{
    public const LABELS = [
        'assigned' => 'Phân công giảng dạy',
        'reassigned' => 'Đổi giảng viên',
        'registration_moved' => 'Chuyển lớp học phần',
        'registration_removed' => 'Hủy đăng ký',
        'student_registered' => 'Đăng ký lớp học phần',
        'student_cancelled' => 'Sinh viên hủy đăng ký',
        'student_withdrawn' => 'Sinh viên rút học phần',
        'class_cancelled' => 'Hủy lớp học phần',
        'legacy_linked' => 'Liên kết đăng ký cũ',
        'attendance_adjusted' => 'Điều chỉnh điểm danh',
        'submitted' => 'Gửi bảng điểm',
        'returned' => 'Trả bảng điểm',
        'approved' => 'Duyệt bảng điểm',
        'published' => 'Công bố bảng điểm',
        'correction_requested' => 'Yêu cầu điều chỉnh điểm',
        'correction_declined' => 'Từ chối điều chỉnh điểm',
        'grade_corrected' => 'Sửa điểm đã công bố',
    ];

    protected $table = 'nhat_ky_lop_hoc_phan';

    protected $fillable = ['user_id', 'action', 'reason', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public function courseSection(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
