@extends('layouts.app')

@section('title', 'Quản lý Môn học')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Quản lý Môn học</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Danh mục Môn học</h4>
        <p class="text-muted small mb-0">Quản lý học phần theo từng học kỳ, số tín chỉ và thống kê số lượt đăng ký ({{ $subjects->total() }} học phần)</p>
    </div>
    <a href="{{ route('subjects.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Thêm môn học
    </a>
</div>


<!-- Thanh tìm kiếm & lọc môn học theo học kỳ -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('subjects.index') }}" class="row g-2 align-items-center">
        <div class="col-md-5 col-lg-6">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                <input type="text"
                       name="keyword"
                       class="form-control"
                       value="{{ request('keyword') }}"
                       placeholder="Tìm kiếm theo mã học phần, tên môn học hoặc giảng viên...">
            </div>
        </div>
        <div class="col-md-3 col-lg-3">
            <select name="semester" class="form-select">
                <option value="">-- Tất cả học kỳ --</option>
                @foreach($semesters as $sem)
                    <option value="{{ $sem->code }}" @selected(request('semester') === $sem->code)>
                        {{ $sem->code }} - {{ $sem->name }}{{ $sem->is_registration_open ? ' (Đang mở)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Lọc / Tìm
            </button>
            <a href="{{ route('subjects.index') }}" class="btn btn-light border">Đặt lại</a>
        </div>
    </form>
</div>

<!-- Bảng dữ liệu môn học -->
<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 120px;">Mã học phần</th>
                    <th>Tên môn học</th>
                    <th style="width: 90px;" class="text-center">Học kỳ</th>
                    <th style="width: 115px;" class="text-center">Số tín chỉ</th>
                    <th style="width: 340px;">Giảng viên & Buổi học (HUIT)</th>
                    <th style="width: 105px;" class="text-center">Lượt ĐK</th>
                    <th style="width: 155px;" class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subjects as $subject)
                    <tr>
                        <td><span class="code-badge">{{ $subject->subject_code }}</span></td>
                        <td class="fw-semibold text-dark">{{ $subject->name }}</td>
                        <td class="text-center">
                            @if($subject->semester)
                                <span class="badge {{ $subject->semesterInfo?->is_registration_open ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-light text-dark border' }} px-2 py-1">
                                    {{ $subject->semester }}
                                </span>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border px-2 py-1">{{ $subject->credits }} tín chỉ</span>
                        </td>
                        <td>
                            @php($lead = $subject->curriculumEntry?->lead_lecturer_name)
                            @if($lead)
                                <div class="small mb-1"><span class="text-muted">Phụ trách học phần</span> <strong>{{ $lead }}</strong></div>
                            @endif
                            @if($subject->curriculumEntry && !$subject->lecturer_list)
                                <span class="small text-muted">Chưa xếp ca học</span>
                            @else
                                <select class="form-select form-select-sm" aria-label="Danh sách giảng viên và buổi học">
                                    @foreach($subject->lecturer_schedules as $lSched)
                                        <option @selected($lSched['lecturer'] === $lead)>
                                            {{ $lSched['lecturer'] }} — {{ $lSched['day_label'] }}, {{ $lSched['period_label'] }} ({{ $lSched['time_range'] }})
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1">
                                {{ $subject->course_registrations_count ?? 0 }} lượt
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('subjects.edit', $subject) }}" class="btn btn-sm btn-light border me-1">
                                <i class="bi bi-pencil-square text-primary"></i> Sửa
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-light border text-danger btn-delete-confirm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmDeleteModal"
                                    data-action="{{ route('subjects.destroy', $subject) }}"
                                    data-name="môn {{ $subject->subject_code }} ({{ $subject->name }})">
                                <i class="bi bi-trash3"></i> Xóa
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state
                                icon="bi-journal-x"
                                title="Chưa có môn học nào"
                                message="Hãy thêm học phần mới vào danh mục đào tạo."
                                :actionUrl="route('subjects.create')"
                                actionText="Thêm môn học" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($subjects->hasPages())
        <div class="p-3 border-top bg-light">
            {{ $subjects->links() }}
        </div>
    @endif
</div>
@endsection
