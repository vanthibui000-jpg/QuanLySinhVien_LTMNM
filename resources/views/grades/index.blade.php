@extends('layouts.app')

@section('title', 'Quản lý Điểm')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Quản lý Điểm</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Quản lý Điểm học tập</h4>
        <p class="text-muted small mb-0">
            Tổng kết = Chuyên cần × 10% + Giữa kỳ × 30% + Cuối kỳ × 60%. Đạt khi tổng kết từ {{ \App\Models\Grade::PASS_SCORE }} trở lên.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('grades.export', request()->query()) }}" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
        </a>
        <a href="{{ route('grades.create') }}" class="btn btn-primary">
            <i class="bi bi-pencil-square me-1"></i> Nhập điểm theo môn học
        </a>
    </div>
</div>


<!-- Thống kê -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card label="Đạt" :value="$summaryStats['passed']" icon="bi-check-circle-fill" variant="green" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card label="Không đạt" :value="$summaryStats['failed']" icon="bi-x-circle-fill" variant="red" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card label="Chưa đủ điểm" :value="$summaryStats['missing']" icon="bi-hourglass-split" variant="amber" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card label="Điểm TB tổng kết" :value="$summaryStats['average']" icon="bi-award-fill" variant="blue" />
    </div>
</div>

<!-- Bộ lọc -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('grades.index') }}" class="row g-2 align-items-center">
        <div class="col-md-3">
            <select name="subject_id" class="form-select">
                <option value="">-- Tất cả môn học --</option>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected(request('subject_id') == $sub->id)>
                        [{{ $sub->semester ?? '?' }}] {{ $sub->subject_code }} - {{ $sub->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <select name="semester" class="form-select">
                <option value="">-- Mọi học kỳ --</option>
                @foreach($semesters as $sem)
                    <option value="{{ $sem }}" @selected(request('semester') === $sem)>{{ $sem }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <select name="class_id" class="form-select">
                <option value="">-- Mọi lớp hành chính --</option>
                @foreach($classrooms as $cls)
                    <option value="{{ $cls->id }}" @selected(request('class_id') == $cls->id)>{{ $cls->class_code }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <select name="result" class="form-select">
                <option value="">-- Mọi kết quả --</option>
                <option value="passed" @selected(request('result') === 'passed')>Đạt</option>
                <option value="failed" @selected(request('result') === 'failed')>Không đạt</option>
                <option value="missing" @selected(request('result') === 'missing')>Chưa đủ điểm</option>
            </select>
        </div>

        <div class="col-md-3">
            <select name="course_section_id" class="form-select" aria-label="Lớp học phần">
                <option value="">Mọi lớp học phần</option>
                @foreach($sections as $section)
                    <option value="{{ $section->id }}" @selected(request('course_section_id') == $section->id)>{{ $section->code }} · {{ $section->semester->code }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="department_id" class="form-select" aria-label="Khoa của sinh viên">
                <option value="">Mọi khoa</option>
                @foreach($departments as $department)
                    <option value="{{ $department->id }}" @selected(request('department_id') == $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Lọc
            </button>
            <a href="{{ route('grades.index') }}" class="btn btn-light border">Đặt lại</a>
        </div>
    </form>
</div>

<!-- Bảng điểm -->
<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th>Sinh viên</th>
                    <th style="width: 100px;">Lớp</th>
                    <th>Môn học</th>
                    <th class="text-center" style="width: 100px;">Học kỳ</th>
                    <th class="text-center" style="width: 70px;">CC</th>
                    <th class="text-center" style="width: 70px;">GK</th>
                    <th class="text-center" style="width: 70px;">CK</th>
                    <th class="text-center" style="width: 90px;">Tổng kết</th>
                    <th class="text-center" style="width: 70px;">Chữ</th>
                    <th class="text-center" style="width: 130px;">Kết quả</th>
                    <th class="text-end" style="width: 110px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($grades as $grade)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-sm">
                                    {{ mb_strtoupper(mb_substr($grade->student?->user?->name ?? 'S', 0, 1)) }}
                                </span>
                                <div>
                                    <div class="fw-semibold text-dark">{{ $grade->student?->user?->name }}</div>
                                    <span class="code-badge">{{ $grade->student?->student_code }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $grade->student?->classroom?->class_code ?? '-' }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $grade->subject?->name }}</div>
                            <span class="code-badge">{{ $grade->subject?->subject_code }}</span>
                            @if($grade->courseSection)<small class="text-muted">{{ $grade->courseSection->code }}</small>@endif
                        </td>
                        <td class="text-center fw-semibold">{{ $grade->semester }}</td>
                        <td class="text-center">{{ $grade->attendance_score ?? '-' }}</td>
                        <td class="text-center">{{ $grade->midterm_score ?? '-' }}</td>
                        <td class="text-center">{{ $grade->final_score ?? '-' }}</td>
                        <td class="text-center fw-bold">{{ $grade->total_score ?? '-' }}</td>
                        <td class="text-center fw-semibold">{{ $grade->letter_grade ?? '-' }}</td>
                        <td class="text-center">
                            <x-status-badge :status="$grade->is_passed === null ? 'missing' : ($grade->is_passed ? 'passed' : 'failed')" />
                        </td>
                        <td class="text-end">
                            @if($grade->courseSection)
                                <a href="{{ route('section-grades.show', $grade->courseSection) }}" class="btn btn-sm btn-outline-primary">Bảng điểm lớp</a>
                            @else
                            <a href="{{ route('grades.create', ['subject_id' => $grade->subject_id, 'semester' => $grade->semester]) }}"
                               class="btn btn-sm btn-light border text-primary" title="Sửa điểm">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-light border text-danger btn-delete-confirm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmDeleteModal"
                                    data-action="{{ route('grades.destroy', $grade) }}"
                                    data-name="điểm môn {{ $grade->subject?->subject_code }} ({{ $grade->semester }}) của SV {{ $grade->student?->student_code }}">
                                <i class="bi bi-trash3"></i>
                            </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11">
                            <x-empty-state
                                icon="bi-clipboard-data"
                                title="Chưa có dữ liệu điểm"
                                message="Hãy nhập điểm cho các môn học sinh viên đã đăng ký."
                                :actionUrl="route('grades.create')"
                                actionText="Nhập điểm ngay" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($grades->hasPages())
        <div class="p-3 border-top bg-light">
            {{ $grades->links() }}
        </div>
    @endif
</div>
@endsection
