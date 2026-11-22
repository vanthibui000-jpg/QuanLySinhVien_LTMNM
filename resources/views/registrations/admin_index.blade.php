@extends('layouts.app')

@section('title', 'Quản lý Đăng ký Môn học')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Đăng ký môn học</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Quản lý Đăng ký Môn học</h4>
        <p class="text-muted small mb-0">Kiểm duyệt yêu cầu đăng ký tín chỉ của sinh viên theo từng học kỳ</p>
    </div>
    <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#addRegistrationCard">
        <i class="bi bi-plus-circle me-1"></i> Đăng ký hộ Sinh viên
    </button>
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

<!-- Form ẩn/hiện: Admin thêm đăng ký môn học cho sinh viên -->
<div class="collapse {{ $errors->any() ? 'show' : '' }} mb-4" id="addRegistrationCard">
    <div class="uni-card border-primary border-opacity-50">
        <div class="uni-card-header bg-primary-subtle text-primary">
            <h6 class="fw-bold mb-0"><i class="bi bi-journal-plus me-2"></i>Thêm mới Đăng ký Môn học cho Sinh viên</h6>
        </div>
        <div class="p-4">
            @php
                $defaultAdminSemester = old('semester', $currentSemester?->code);
                $subjectsBySemester = $subjects->groupBy('semester')->map(fn ($group) => $group->map(fn ($s) => [
                    'id' => $s->id,
                    'label' => "{$s->subject_code} - {$s->name} ({$s->credits} tín chỉ)",
                    'schedule' => "{$s->credits} tín chỉ",
                    'lecturer_schedules' => $s->lecturer_schedules,
                ])->values());
            @endphp
            <form method="POST" action="{{ route('admin.registrations.store') }}" class="row g-3">
                @csrf
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Sinh viên <span class="text-danger">*</span></label>
                    <select name="student_id" class="form-select" required>
                        <option value="">-- Chọn sinh viên --</option>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}" @selected(old('student_id') == $st->id)>
                                {{ $st->student_code }} - {{ $st->user?->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="adminRegSemester" class="form-label fw-semibold small">Học kỳ <span class="text-danger">*</span></label>
                    <select id="adminRegSemester" name="semester" class="form-select" required>
                        @foreach($semesters as $sem)
                            <option value="{{ $sem->code }}" @selected($defaultAdminSemester === $sem->code)>
                                {{ $sem->code }}{{ $sem->is_registration_open ? ' (Đang mở)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="adminRegSubject" class="form-label fw-semibold small">Môn học theo học kỳ <span class="text-danger">*</span></label>
                    <select id="adminRegSubject" name="subject_id" class="form-select" data-selected="{{ old('subject_id') }}" required>
                        <option value="">-- Chọn môn học --</option>
                        @foreach($subjects->where('semester', $defaultAdminSemester) as $sub)
                            <option value="{{ $sub->id }}" @selected(old('subject_id') == $sub->id)>
                                {{ $sub->subject_code }} - {{ $sub->name }} ({{ $sub->credits }} TC)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="adminRegLecturer" class="form-label fw-semibold small">Giảng viên giảng dạy</label>
                    <select id="adminRegLecturer" name="lecturer_name" class="form-select" data-selected="{{ old('lecturer_name') }}">
                        <option value="">-- Chọn môn học trước --</option>
                    </select>
                </div>

                <div class="col-md-9">
                    <div id="adminSubjectScheduleHint" class="small text-muted pt-1">
                        <i class="bi bi-clock-history text-primary me-1"></i>Chọn môn học để xem số tiết/buổi, số tiết/tuần và khung giờ tiết học HUIT.
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="d-flex gap-2 align-items-center justify-content-end">
                        <select name="status" class="form-select" style="max-width: 140px;">
                            <option value="approved" @selected(old('status', 'approved') === 'approved')>Đã duyệt</option>
                            <option value="pending" @selected(old('status') === 'pending')>Chờ duyệt</option>
                        </select>
                        <button type="submit" class="btn btn-primary px-3 text-nowrap">
                            <i class="bi bi-check2-circle me-1"></i> Lưu
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bộ lọc tìm kiếm danh sách đăng ký -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('admin.registrations.index') }}" class="row g-2 align-items-center">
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
            <select name="semester" class="form-select">
                <option value="">-- Mọi học kỳ --</option>
                @foreach($semesters as $sem)
                    <option value="{{ $sem->code }}" @selected(request('semester') === $sem->code)>{{ $sem->code }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">-- Mọi trạng thái --</option>
                <option value="pending" @selected(request('status') === 'pending')>Chờ duyệt</option>
                <option value="approved" @selected(request('status') === 'approved')>Đã duyệt</option>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Lọc
            </button>
            <a href="{{ route('admin.registrations.index') }}" class="btn btn-light border">Đặt lại</a>
        </div>
    </form>
</div>

<!-- Bảng danh sách đăng ký môn học -->
<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 60px;">ID</th>
                    <th>Sinh viên</th>
                    <th style="width: 110px;">Lớp</th>
                    <th>Môn học</th>
                    <th class="text-center" style="width: 90px;">Tín chỉ</th>
                    <th class="text-center" style="width: 120px;">Học kỳ</th>
                    <th class="text-center" style="width: 140px;">Trạng thái</th>
                    <th class="text-end" style="width: 240px;">Duyệt / Từ chối</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registrations as $reg)
                    <tr>
                        <td class="text-muted">#{{ $reg->id }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-sm">
                                    {{ mb_strtoupper(mb_substr($reg->student?->user?->name ?? 'S', 0, 1)) }}
                                </span>
                                <div>
                                    <div class="fw-semibold text-dark">{{ $reg->student?->user?->name }}</div>
                                    <span class="code-badge">{{ $reg->student?->student_code }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $reg->student?->classroom?->class_code ?? '-' }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $reg->subject?->name }}</div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                <span class="code-badge">{{ $reg->subject?->subject_code }}</span>
                                @if($reg->display_lecturer)
                                    <span class="small text-muted"><i class="bi bi-person-workspace text-primary me-1"></i>{{ $reg->display_lecturer }}</span>
                                @endif
                                @if($reg->subject)
                                    @php $eff = $reg->effective_schedule; @endphp
                                    <span class="small text-muted"><i class="bi bi-clock text-primary me-1"></i>{{ $eff['day_label'] }}, {{ $eff['period_label'] }} ({{ $eff['time_range'] }})</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-center">
                            <div class="fw-semibold">{{ $reg->subject?->credits }} tín chỉ</div>
                        </td>
                        <td class="text-center fw-semibold">{{ $reg->semester }}</td>
                        <td class="text-center">
                            <x-status-badge :status="$reg->status" />
                        </td>
                        <td class="text-end">
                            <form action="{{ route('admin.registrations.status', $reg) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                @if($reg->status === 'pending')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" class="btn btn-sm btn-success me-1">
                                        <i class="bi bi-check2"></i> Duyệt
                                    </button>
                                @else
                                    <input type="hidden" name="status" value="pending">
                                    <button type="submit" class="btn btn-sm btn-light border text-warning-emphasis me-1">
                                        <i class="bi bi-arrow-counterclockwise"></i> Hoàn tác
                                    </button>
                                @endif
                            </form>

                            <button type="button"
                                    class="btn btn-sm btn-light border text-danger btn-delete-confirm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmDeleteModal"
                                    data-action="{{ route('admin.registrations.destroy', $reg) }}"
                                    data-name="đăng ký môn {{ $reg->subject?->name }} của SV {{ $reg->student?->student_code }}">
                                <i class="bi bi-x-circle me-1"></i>{{ $reg->status === 'pending' ? 'Từ chối' : 'Xóa' }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state
                                icon="bi-card-checklist"
                                title="Chưa có dữ liệu đăng ký môn học"
                                message="Khi sinh viên gửi yêu cầu đăng ký học phần, danh sách sẽ hiển thị tại đây." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($registrations->hasPages())
        <div class="p-3 border-top bg-light">
            {{ $registrations->links() }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const subjectsBySemester = @json($subjectsBySemester);
        const semSelect = document.getElementById('adminRegSemester');
        const subSelect = document.getElementById('adminRegSubject');
        const lecSelect = document.getElementById('adminRegLecturer');
        const hintEl = document.getElementById('adminSubjectScheduleHint');
        if (!semSelect || !subSelect) return;

        function populateLecturers(keepSelected) {
            if (!lecSelect) return;
            const sem = semSelect.value;
            const list = subjectsBySemester[sem] || [];
            const found = list.find(function (x) { return String(x.id) === String(subSelect.value); });

            lecSelect.innerHTML = '';
            if (!found) {
                lecSelect.innerHTML = '<option value="">-- Chọn môn học trước --</option>';
                if (hintEl) {
                    hintEl.textContent = 'Chọn môn học để xem số tiết/buổi, số tiết/tuần và khung giờ tiết học HUIT.';
                }
                return;
            }

            const prev = keepSelected ? lecSelect.dataset.selected : '';
            (found.lecturer_schedules || []).forEach(function (ls, idx) {
                const opt = document.createElement('option');
                opt.value = ls.lecturer;
                opt.textContent = ls.lecturer + ' — ' + ls.day_label + ', ' + ls.period_label + ' (' + ls.time_range + ')';
                if ((prev && prev === ls.lecturer) || (!prev && idx === 0)) {
                    opt.selected = true;
                }
                lecSelect.appendChild(opt);
            });

            if (hintEl) {
                hintEl.textContent = 'Lịch học: ' + found.schedule;
            }
        }

        function populateSubjects(keepSelected) {
            const sem = semSelect.value;
            const list = subjectsBySemester[sem] || [];
            const prev = keepSelected ? subSelect.dataset.selected : '';

            subSelect.innerHTML = '<option value="">-- Chọn môn học (' + list.length + ' môn trong ' + sem + ') --</option>';
            list.forEach(function (item) {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = item.label;
                if (String(item.id) === String(prev)) {
                    opt.selected = true;
                }
                subSelect.appendChild(opt);
            });
            populateLecturers(keepSelected);
        }

        populateSubjects(true);
        semSelect.addEventListener('change', function () { populateSubjects(false); });
        subSelect.addEventListener('change', function () { populateLecturers(false); });
    })();
</script>
@endpush
