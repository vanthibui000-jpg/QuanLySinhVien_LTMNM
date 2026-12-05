@extends('layouts.app')

@section('title', 'Tra cứu Điểm danh - Sinh viên')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none text-muted">Cổng Sinh viên</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Tra cứu Điểm danh</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Lịch sử Điểm danh Cá nhân</h4>
        <div class="text-muted small d-flex flex-wrap column-gap-3">
            <span>Sinh viên: <strong>{{ $student->user?->name }}</strong> ({{ $student->student_code }})</span>
            <span>Lớp: <strong>{{ $student->classroom?->class_code }}</strong></span>
        </div>
    </div>
</div>

@include('partials.absence-alert')

<!-- Thống kê chuyên cần cá nhân -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="uni-stat-card">
            <div>
                <div class="text-muted small fw-semibold mb-1">Số buổi Có mặt</div>
                <div class="fs-3 fw-bold text-success lh-1">{{ $attendances->where('status', 'present')->count() }}</div>
            </div>
            <div class="stat-icon green">
                <i class="bi bi-check-circle-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="uni-stat-card">
            <div>
                <div class="text-muted small fw-semibold mb-1">Số buổi Đi muộn</div>
                <div class="fs-3 fw-bold text-warning-emphasis lh-1">{{ $attendances->where('status', 'late')->count() }}</div>
            </div>
            <div class="stat-icon amber">
                <i class="bi bi-clock-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="uni-stat-card">
            <div>
                <div class="text-muted small fw-semibold mb-1">Số buổi Vắng mặt</div>
                <div class="fs-3 fw-bold text-danger lh-1">{{ $attendances->where('status', 'absent')->count() }}</div>
            </div>
            <div class="stat-icon red">
                <i class="bi bi-x-circle-fill"></i>
            </div>
        </div>
    </div>
</div>

<!-- Bộ lọc điểm danh -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('student.attendances.index') }}" class="row g-2 align-items-center">
        <div class="col-md-5">
            <select name="subject_id" class="form-select">
                <option value="">-- Tất cả môn học --</option>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected(request('subject_id') == $sub->id)>
                        {{ $sub->subject_code }} - {{ $sub->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="present" @selected(request('status') === 'present')>Có mặt</option>
                <option value="late" @selected(request('status') === 'late')>Đi muộn</option>
                <option value="absent" @selected(request('status') === 'absent')>Vắng mặt</option>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Lọc kết quả
            </button>
            <a href="{{ route('student.attendances.index') }}" class="btn btn-light border">Đặt lại</a>
        </div>
    </form>
</div>

<!-- Bảng chi tiết lịch sử điểm danh -->
<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 70px;">STT</th>
                    <th style="width: 150px;">Ngày điểm danh</th>
                    <th style="width: 150px;">Mã học phần</th>
                    <th>Tên môn học</th>
                    <th class="text-center" style="width: 120px;">Số tín chỉ</th>
                    <th class="text-center" style="width: 160px;">Kết quả</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $index => $att)
                    <tr>
                        <td class="text-muted">{{ $index + 1 }}</td>
                        <td class="fw-semibold">{{ $att->date ? $att->date->format('d/m/Y') : '-' }}</td>
                        <td><span class="code-badge">{{ $att->subject?->subject_code }}</span></td>
                        <td class="fw-semibold text-dark">
                            {{ $att->subject?->name }}
                            @if($att->registration?->courseSection)
                                <div class="small text-muted">{{ $att->registration->semester }} · {{ $att->registration->courseSection->code }}</div>
                            @endif
                        </td>
                        <td class="text-center">{{ $att->subject?->credits }} TC</td>
                        <td class="text-center">
                            <x-status-badge :status="$att->status" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="bi bi-calendar2-x"></i></div>
                                <h6 class="fw-bold text-dark mb-1">Chưa có bản ghi điểm danh</h6>
                                <p class="small mb-0">Hiện chưa có dữ liệu điểm danh nào khớp với điều kiện tra cứu của bạn.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
