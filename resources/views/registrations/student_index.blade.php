@extends('layouts.app')

@section('title', 'Đăng ký Môn học - Sinh viên')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none text-muted">Cổng Sinh viên</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Đăng ký Môn học</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Đăng ký Học phần Trực tuyến</h4>
        <div class="text-muted small d-flex flex-wrap column-gap-3">
            <span>Sinh viên: <strong>{{ $student->user?->name }}</strong> ({{ $student->student_code }})</span>
            <span>Lớp: <strong>{{ $student->classroom?->class_code }}</strong></span>
        </div>
    </div>
    <div>
        <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fs-6">
            <i class="bi bi-journal-check me-1"></i>
            Đã đăng ký: {{ $registrations->count() }} môn ({{ $registrations->sum(fn($r) => $r->subject?->credits ?? 0) }} tín chỉ)
        </span>
    </div>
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

<!-- Form đăng ký môn học mới -->
<div class="uni-card mb-4">
    <div class="uni-card-header bg-light">
        <h6 class="fw-bold mb-0"><i class="bi bi-journal-plus text-primary me-2"></i>Chọn Học phần Đăng ký mới</h6>
        @if($currentSemester)
            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1">
                Đang mở: {{ $currentSemester->code }} ({{ $subjects->count() }} môn)
            </span>
        @else
            <span class="badge bg-secondary-subtle text-secondary-emphasis border px-3 py-1">
                Đang khóa đăng ký
            </span>
        @endif
    </div>
    <div class="p-4">
        @if($currentSemester)
            <form method="POST" action="{{ route('student.registrations.store') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-6">
                    <label for="subject_id" class="form-label fw-semibold small">Môn học mở trong {{ $currentSemester->code }} <span class="text-danger">*</span></label>
                    <select id="subject_id" name="subject_id" class="form-select" required>
                        <option value="">-- Chọn học phần muốn đăng ký --</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>
                                {{ $subject->subject_code }} - {{ $subject->name }} ({{ $subject->credits }} tín chỉ)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="semester" class="form-label fw-semibold small">Học kỳ hiện tại <span class="text-danger">*</span></label>
                    <select id="semester" name="semester" class="form-select" required>
                        <option value="{{ $currentSemester->code }}" selected>
                            {{ $currentSemester->code }} - {{ $currentSemester->name }}
                        </option>
                    </select>
                </div>

                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-primary" @disabled($subjects->isEmpty())>
                        <i class="bi bi-send-check me-1"></i> Gửi đăng ký
                    </button>
                </div>
            </form>
        @else
            <div class="text-muted small mb-0">
                <i class="bi bi-lock-fill me-1"></i> Hiện chưa có học kỳ nào mở đăng ký môn học. Vui lòng quay lại khi Phòng Đào tạo mở đợt đăng ký.
            </div>
        @endif
    </div>
</div>

<!-- Danh sách các môn học đã đăng ký -->
<div class="uni-card overflow-hidden">
    <div class="uni-card-header">
        <h6 class="fw-bold mb-0"><i class="bi bi-list-check text-primary me-2"></i>Danh sách Học phần Đã đăng ký</h6>
    </div>
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 60px;">STT</th>
                    <th style="width: 140px;">Mã môn</th>
                    <th>Tên môn học</th>
                    <th class="text-center" style="width: 110px;">Số tín chỉ</th>
                    <th class="text-center" style="width: 130px;">Học kỳ</th>
                    <th class="text-center" style="width: 150px;">Trạng thái</th>
                    <th class="text-center" style="width: 160px;">Thời gian</th>
                    <th class="text-end" style="width: 150px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registrations as $index => $reg)
                    <tr>
                        <td class="text-muted">{{ $index + 1 }}</td>
                        <td><span class="code-badge">{{ $reg->subject?->subject_code }}</span></td>
                        <td class="fw-semibold text-dark">{{ $reg->subject?->name }}</td>
                        <td class="text-center">{{ $reg->subject?->credits }} TC</td>
                        <td class="text-center fw-semibold">{{ $reg->semester }}</td>
                        <td class="text-center">
                            <x-status-badge :status="$reg->status" />
                        </td>
                        <td class="text-center small text-muted">
                            {{ $reg->created_at ? $reg->created_at->format('d/m/Y H:i') : '-' }}
                        </td>
                        <td class="text-end">
                            @if($reg->status === 'pending' && $reg->semesterInfo?->is_registration_open)
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger btn-delete-confirm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#confirmDeleteModal"
                                        data-action="{{ route('student.registrations.destroy', $reg) }}"
                                        data-name="đăng ký môn {{ $reg->subject?->name }} ({{ $reg->semester }})">
                                    <i class="bi bi-x-circle me-1"></i> Hủy đăng ký
                                </button>
                            @else
                                <span class="badge bg-light text-secondary border">
                                    <i class="bi bi-lock-fill me-1"></i>{{ $reg->status === 'pending' ? 'HK đã khóa' : 'Đã chốt' }}
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="bi bi-journal-bookmark"></i></div>
                                <h6 class="fw-bold text-dark mb-1">Chưa có môn học nào được đăng ký</h6>
                                <p class="small mb-0">Hãy chọn môn học ở biểu mẫu phía trên để bắt đầu đăng ký học phần.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
