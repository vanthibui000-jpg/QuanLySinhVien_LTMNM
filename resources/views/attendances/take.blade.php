@extends('layouts.app')

@section('title', 'Điểm danh theo Buổi học')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('attendances.index') }}" class="text-decoration-none text-muted">Quản lý Điểm danh</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Điểm danh buổi học</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Điểm danh theo Buổi học</h4>
        <p class="text-muted small mb-0">Chọn học phần và ngày lên lớp để ghi nhận trạng thái chuyên cần của sinh viên</p>
    </div>
    <a href="{{ route('attendances.index') }}" class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Quay lại Lịch sử
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger border-0 shadow-sm small">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Bước 1: Chọn học kỳ, môn học và ngày điểm danh để tải danh sách sinh viên -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('attendances.create') }}" class="row g-3 align-items-end">
        <div class="col-md-2">
            <label for="attendanceSemester" class="form-label fw-semibold small">Học kỳ <span class="text-danger">*</span></label>
            <select id="attendanceSemester" name="semester" class="form-select" required>
                @foreach($semesters as $sem)
                    <option value="{{ $sem->code }}" @selected($selectedSemester === $sem->code)>
                        {{ $sem->code }}{{ $sem->is_registration_open ? ' (Mở)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-5">
            <label for="attendanceSubject" class="form-label fw-semibold small">Chọn Môn học theo học kỳ <span class="text-danger">*</span></label>
            <select id="attendanceSubject" name="subject_id" class="form-select" required>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected($selectedSubjectId == $sub->id)>
                        {{ $sub->subject_code }} - {{ $sub->name }} ({{ $sub->credits }} tín chỉ)
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label fw-semibold small">Ngày điểm danh <span class="text-danger">*</span></label>
            <input type="date" name="date" class="form-control" value="{{ $selectedDate }}" required>
        </div>

        <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-outline-primary">
                <i class="bi bi-arrow-repeat me-1"></i> Tải danh sách Sinh viên
            </button>
        </div>
    </form>
</div>

<!-- Bước 2: Bảng tích chọn trạng thái điểm danh cho từng sinh viên -->
@if($selectedSubjectId && $students->isNotEmpty())
    <form method="POST" action="{{ route('attendances.store') }}">
        @csrf
        <input type="hidden" name="subject_id" value="{{ $selectedSubjectId }}">
        <input type="hidden" name="date" value="{{ $selectedDate }}">

        <div class="uni-card overflow-hidden mb-3">
            <div class="uni-card-header bg-light">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-people-fill text-primary me-2"></i>Danh sách Sinh viên ({{ $students->count() }} SV)
                </h6>
                <span class="small text-muted">Ngày điểm danh: <strong>{{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</strong></span>
            </div>

            <div class="table-responsive">
                <table class="table uni-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">STT</th>
                            <th style="width: 140px;">Mã SV</th>
                            <th>Họ và tên</th>
                            <th style="width: 140px;">Lớp biên chế</th>
                            <th class="text-center" style="width: 380px;">Trạng thái chuyên cần</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $index => $student)
                            @php
                                $currentStatus = old("attendances.{$student->id}", $existingAttendances[$student->id] ?? 'present');
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td><span class="code-badge">{{ $student->student_code }}</span></td>
                                <td class="fw-semibold text-dark">
                                    {{ $student->user?->name }}
                                    @if($w = $absenceWarnings[$student->id] ?? null)
                                        <span class="status-badge status-absent ms-1" title="Vắng {{ $w->absent }}/{{ $w->total }} buổi">
                                            <i class="bi bi-exclamation-triangle-fill"></i> Vắng {{ $w->rate }}%
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $student->classroom?->class_code ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="radio"
                                                   name="attendances[{{ $student->id }}]"
                                                   id="present_{{ $student->id }}"
                                                   value="present"
                                                   @checked($currentStatus === 'present')>
                                            <label class="form-check-label status-badge status-present" for="present_{{ $student->id }}" style="cursor: pointer;">
                                                Có mặt
                                            </label>
                                        </div>

                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="radio"
                                                   name="attendances[{{ $student->id }}]"
                                                   id="late_{{ $student->id }}"
                                                   value="late"
                                                   @checked($currentStatus === 'late')>
                                            <label class="form-check-label status-badge status-late" for="late_{{ $student->id }}" style="cursor: pointer;">
                                                Đi muộn
                                            </label>
                                        </div>

                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="radio"
                                                   name="attendances[{{ $student->id }}]"
                                                   id="absent_{{ $student->id }}"
                                                   value="absent"
                                                   @checked($currentStatus === 'absent')>
                                            <label class="form-check-label status-badge status-absent" for="absent_{{ $student->id }}" style="cursor: pointer;">
                                                Vắng mặt
                                            </label>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="text-end">
            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                <i class="bi bi-floppy me-1"></i> Lưu bảng điểm danh
            </button>
        </div>
    </form>
@else
    <div class="uni-card">
        <div class="empty-state">
            <div class="empty-state-icon"><i class="bi bi-people"></i></div>
            <h6 class="fw-bold text-dark mb-1">Chưa có danh sách sinh viên</h6>
            <p class="small mb-0">Hệ thống chưa có môn học hoặc hồ sơ sinh viên để thực hiện điểm danh.</p>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const subjectsBySemester = @json($subjectsBySemester);
        const semSelect = document.getElementById('attendanceSemester');
        const subSelect = document.getElementById('attendanceSubject');
        if (!semSelect || !subSelect) return;

        semSelect.addEventListener('change', function () {
            const list = subjectsBySemester[semSelect.value] || [];
            subSelect.innerHTML = '';
            list.forEach(function (item) {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = item.label;
                subSelect.appendChild(opt);
            });
        });
    })();
</script>
@endpush
