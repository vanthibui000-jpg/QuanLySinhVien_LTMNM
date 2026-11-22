@extends('layouts.app')

@section('title', 'Nhập điểm theo Môn học')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('grades.index') }}" class="text-decoration-none text-muted">Quản lý Điểm</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Nhập điểm</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Nhập điểm theo Môn học</h4>
        <p class="text-muted small mb-0">Chọn môn học và học kỳ để nhập điểm cho các sinh viên đã được duyệt đăng ký. Thang điểm 10, để trống nếu chưa có điểm.</p>
    </div>
    <a href="{{ route('grades.index') }}" class="btn btn-light border">
        <i class="bi bi-arrow-left me-1"></i> Quay lại Bảng điểm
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

<!-- Bước 1: Chọn học kỳ và môn học -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('grades.create') }}" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="gradeEntrySemester" class="form-label fw-semibold small">Học kỳ <span class="text-danger">*</span></label>
            <select id="gradeEntrySemester" name="semester" class="form-select" required>
                @forelse($semesters as $sem)
                    <option value="{{ $sem }}" @selected($selectedSemester === $sem)>{{ $sem }}</option>
                @empty
                    <option value="">-- Chưa có học kỳ --</option>
                @endforelse
            </select>
        </div>

        <div class="col-md-6">
            <label for="gradeEntrySubject" class="form-label fw-semibold small">Chọn Môn học theo học kỳ <span class="text-danger">*</span></label>
            <select id="gradeEntrySubject" name="subject_id" class="form-select" data-selected="{{ $selectedSubjectId }}" required>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected($selectedSubjectId == $sub->id)>
                        {{ $sub->subject_code }} - {{ $sub->name }} ({{ $sub->credits }} tín chỉ)
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-outline-primary">
                <i class="bi bi-arrow-repeat me-1"></i> Tải danh sách Sinh viên
            </button>
        </div>
    </form>
</div>

<!-- Bước 2: Bảng nhập điểm -->
@if($students->isNotEmpty())
    <form method="POST" action="{{ route('grades.store') }}">
        @csrf
        <input type="hidden" name="subject_id" value="{{ $selectedSubjectId }}">
        <input type="hidden" name="semester" value="{{ $selectedSemester }}">

        <div class="uni-card overflow-hidden mb-3">
            <div class="uni-card-header bg-light">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-people-fill text-primary me-2"></i>Danh sách Sinh viên ({{ $students->count() }} SV)
                </h6>
                <span class="small text-muted">Học kỳ: <strong>{{ $selectedSemester }}</strong></span>
            </div>

            <div class="table-responsive">
                <table class="table uni-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">STT</th>
                            <th style="width: 130px;">Mã SV</th>
                            <th>Họ và tên</th>
                            <th style="width: 110px;">Lớp</th>
                            <th class="text-center" style="width: 120px;">Chuyên cần (10%)</th>
                            <th class="text-center" style="width: 120px;">Giữa kỳ (30%)</th>
                            <th class="text-center" style="width: 120px;">Cuối kỳ (60%)</th>
                            <th class="text-center" style="width: 100px;">Tổng kết</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $index => $student)
                            @php $existing = $existingGrades[$student->id] ?? null; @endphp
                            <tr class="grade-row">
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td><span class="code-badge">{{ $student->student_code }}</span></td>
                                <td class="fw-semibold text-dark">{{ $student->user?->name }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $student->classroom?->class_code ?? '-' }}</span>
                                </td>
                                @foreach(['attendance_score', 'midterm_score', 'final_score'] as $field)
                                    <td class="text-center">
                                        <input type="number"
                                               name="grades[{{ $student->id }}][{{ $field }}]"
                                               class="form-control form-control-sm text-center score-input @error("grades.{$student->id}.{$field}") is-invalid @enderror"
                                               data-field="{{ $field }}"
                                               min="0" max="10" step="0.1"
                                               value="{{ old("grades.{$student->id}.{$field}", $existing?->{$field}) }}">
                                    </td>
                                @endforeach
                                <td class="text-center fw-bold total-cell">{{ $existing?->total_score ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="text-end">
            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                <i class="bi bi-floppy me-1"></i> Lưu bảng điểm
            </button>
        </div>
    </form>
@else
    <div class="uni-card">
        <x-empty-state
            icon="bi-people"
            title="Chưa có sinh viên để nhập điểm"
            message="Không có sinh viên nào được duyệt đăng ký môn học này trong học kỳ đã chọn. Hãy duyệt đăng ký môn học trước."
            :actionUrl="route('admin.registrations.index')"
            actionText="Đến trang Đăng ký môn học" />
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const subjectsBySemester = @json($subjectsBySemester);
        const semSelect = document.getElementById('gradeEntrySemester');
        const subSelect = document.getElementById('gradeEntrySubject');
        if (semSelect && subSelect) {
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
        }
    })();

    // Xem trước điểm tổng kết ngay khi nhập (máy chủ vẫn tính lại khi lưu)
    document.querySelectorAll('.grade-row').forEach(function (row) {
        const inputs = row.querySelectorAll('.score-input');
        const totalCell = row.querySelector('.total-cell');
        const weights = { attendance_score: 0.1, midterm_score: 0.3, final_score: 0.6 };

        function recalc() {
            let total = 0;
            for (const input of inputs) {
                if (input.value === '') { totalCell.textContent = '-'; return; }
                total += parseFloat(input.value) * weights[input.dataset.field];
            }
            totalCell.textContent = (Math.round(total * 10) / 10).toString();
        }

        inputs.forEach(function (input) { input.addEventListener('input', recalc); });
    });
</script>
@endpush
