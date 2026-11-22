@extends('layouts.app')

@section('title', 'Quản lý Điểm danh')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Điểm danh</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Quản lý Điểm danh & Chuyên cần</h4>
        <p class="text-muted small mb-0">Theo dõi lịch sử điểm danh, thống kê số lượng và tỷ lệ chuyên cần theo từng học phần</p>
    </div>
    <a href="{{ route('attendances.create') }}" class="btn btn-primary">
        <i class="bi bi-calendar2-check me-1"></i> Điểm danh theo buổi học
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<!-- 4 Thẻ Thống kê số lượng và tỷ lệ chuyên cần -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Có mặt (Present)"
            :value="$summaryStats['present'] ?? 0"
            icon="bi-check-circle-fill"
            variant="green" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Đi muộn (Late)"
            :value="$summaryStats['late'] ?? 0"
            icon="bi-clock-fill"
            variant="amber" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Vắng mặt (Absent)"
            :value="$summaryStats['absent'] ?? 0"
            icon="bi-x-circle-fill"
            variant="red" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Tỷ lệ chuyên cần"
            :value="($summaryStats['rate'] ?? 100) . '%'"
            icon="bi-award-fill"
            variant="blue" />
    </div>
</div>

<!-- Bộ lọc lịch sử điểm danh -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('attendances.index') }}" class="row g-2 align-items-center">
        <div class="col-md-4">
            <select name="subject_id" class="form-select">
                <option value="">-- Tất cả môn học --</option>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected(request('subject_id') == $sub->id)>
                        [{{ $sub->semester ?? '?' }}] {{ $sub->subject_code }} - {{ $sub->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <input type="date"
                   name="date"
                   class="form-control"
                   value="{{ request('date') }}">
        </div>

        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">-- Mọi trạng thái --</option>
                <option value="present" @selected(request('status') === 'present')>Có mặt</option>
                <option value="late" @selected(request('status') === 'late')>Đi muộn</option>
                <option value="absent" @selected(request('status') === 'absent')>Vắng mặt</option>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Lọc
            </button>
            <a href="{{ route('attendances.index') }}" class="btn btn-light border">Đặt lại</a>
        </div>
    </form>
</div>

<!-- Cảnh báo chuyên cần -->
@if($absenceWarnings->isNotEmpty())
    <div class="uni-card mb-4 absence-panel">
        <div class="uni-card-header">
            <h6 class="mb-0"><i class="bi bi-exclamation-octagon-fill text-danger me-2"></i>Cảnh báo chuyên cần ({{ $absenceWarnings->count() }})</h6>
            <span class="small text-muted">Vắng quá {{ \App\Models\Attendance::ABSENCE_LIMIT }}% số buổi: không đủ điều kiện dự thi</span>
        </div>
        <div class="table-responsive">
            <table class="table uni-table">
                <thead>
                    <tr>
                        <th>Sinh viên</th>
                        <th style="width: 110px;">Lớp</th>
                        <th>Môn học</th>
                        <th class="text-center" style="width: 140px;">Số buổi vắng</th>
                        <th class="text-center" style="width: 120px;">Tỷ lệ vắng</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($absenceWarnings as $w)
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark">{{ $w->student?->user?->name }}</div>
                                <span class="code-badge">{{ $w->student?->student_code }}</span>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $w->student?->classroom?->class_code ?? '-' }}</span></td>
                            <td>{{ $w->subject?->subject_code }} - {{ $w->subject?->name }}</td>
                            <td class="text-center">{{ $w->absent }} / {{ $w->total }}</td>
                            <td class="text-center"><span class="status-badge status-absent">{{ $w->rate }}%</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<!-- Bảng danh sách điểm danh -->
<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 60px;">ID</th>
                    <th style="width: 130px;">Ngày học</th>
                    <th>Sinh viên</th>
                    <th style="width: 110px;">Lớp</th>
                    <th>Môn học</th>
                    <th class="text-center" style="width: 140px;">Trạng thái</th>
                    <th class="text-end" style="width: 260px;">Cập nhật nhanh / Xóa</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $att)
                    <tr>
                        <td class="text-muted">#{{ $att->id }}</td>
                        <td class="fw-semibold">{{ $att->date ? $att->date->format('d/m/Y') : '-' }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-sm">
                                    {{ mb_strtoupper(mb_substr($att->student?->user?->name ?? 'S', 0, 1)) }}
                                </span>
                                <div>
                                    <div class="fw-semibold text-dark">{{ $att->student?->user?->name }}</div>
                                    <span class="code-badge">{{ $att->student?->student_code }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $att->student?->classroom?->class_code ?? '-' }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $att->subject?->name }}</div>
                            <span class="code-badge">{{ $att->subject?->subject_code }}</span>
                        </td>
                        <td class="text-center">
                            <x-status-badge :status="$att->status" />
                        </td>
                        <td class="text-end">
                            <form action="{{ route('attendances.update', $att) }}" method="POST" class="d-inline-flex align-items-center gap-1 me-1">
                                @csrf
                                @method('PUT')
                                <select name="status" class="form-select form-select-sm" style="width: 115px;">
                                    <option value="present" @selected($att->status === 'present')>Có mặt</option>
                                    <option value="late" @selected($att->status === 'late')>Đi muộn</option>
                                    <option value="absent" @selected($att->status === 'absent')>Vắng mặt</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Lưu trạng thái">
                                    <i class="bi bi-check2"></i>
                                </button>
                            </form>

                            <button type="button"
                                    class="btn btn-sm btn-light border text-danger btn-delete-confirm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmDeleteModal"
                                    data-action="{{ route('attendances.destroy', $att) }}"
                                    data-name="bản ghi điểm danh ngày {{ $att->date?->format('d/m/Y') }} của SV {{ $att->student?->student_code }}">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state
                                icon="bi-calendar-x"
                                title="Chưa có dữ liệu điểm danh"
                                message="Hãy bắt đầu điểm danh theo buổi học cho các môn học."
                                :actionUrl="route('attendances.create')"
                                actionText="Điểm danh ngay" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($attendances->hasPages())
        <div class="p-3 border-top bg-light">
            {{ $attendances->links() }}
        </div>
    @endif
</div>
@endsection
