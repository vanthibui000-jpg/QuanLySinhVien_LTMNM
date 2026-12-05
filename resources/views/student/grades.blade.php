@extends('layouts.app')

@section('title', 'Bảng điểm - Sinh viên')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none text-muted">Cổng Sinh viên</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Bảng điểm</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Bảng điểm Cá nhân</h4>
        <div class="text-muted small d-flex flex-wrap column-gap-3">
            <span>Sinh viên: <strong>{{ $student->user?->name }}</strong> ({{ $student->student_code }})</span>
            <span>Lớp: <strong>{{ $student->classroom?->class_code }}</strong></span>
        </div>
    </div>
    <a href="{{ route('student.grades.export', request()->query()) }}" class="btn btn-outline-success">
        <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
    </a>
</div>

<!-- Thống kê học tập -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card label="GPA (hệ 4)" :value="$stats['gpa4']" icon="bi-mortarboard-fill" variant="blue" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card label="Điểm TB (hệ 10)" :value="$stats['gpa10']" icon="bi-award-fill" variant="green" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card label="Tín chỉ tích lũy" :value="$stats['passed_credits']" icon="bi-journal-check" variant="amber" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card label="Môn không đạt" :value="$stats['failed_count']" icon="bi-x-circle-fill" variant="red" />
    </div>
</div>

<!-- Bộ lọc học kỳ -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('student.grades.index') }}" class="row g-2 align-items-center">
        <div class="col-md-5">
            <select name="semester" class="form-select">
                <option value="">-- Tất cả học kỳ --</option>
                @foreach($semesters as $sem)
                    <option value="{{ $sem }}" @selected(request('semester') === $sem)>{{ $sem }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Lọc
            </button>
            <a href="{{ route('student.grades.index') }}" class="btn btn-light border">Đặt lại</a>
        </div>
    </form>
</div>

<!-- Bảng điểm -->
<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 100px;">Học kỳ</th>
                    <th>Môn học</th>
                    <th class="text-center" style="width: 70px;">TC</th>
                    <th class="text-center" style="width: 70px;">CC</th>
                    <th class="text-center" style="width: 70px;">GK</th>
                    <th class="text-center" style="width: 70px;">CK</th>
                    <th class="text-center" style="width: 90px;">Tổng kết</th>
                    <th class="text-center" style="width: 70px;">Chữ</th>
                    <th class="text-center" style="width: 70px;">Hệ 4</th>
                    <th class="text-center" style="width: 130px;">Kết quả</th>
                </tr>
            </thead>
            <tbody>
                @forelse($grades as $grade)
                    <tr>
                        <td class="text-center fw-semibold">{{ $grade->semester }}</td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $grade->subject?->name }}</div>
                            <span class="code-badge">{{ $grade->subject?->subject_code }}</span>
                            @if($grade->courseSection)<small class="text-muted">{{ $grade->courseSection->code }}</small>@endif
                        </td>
                        <td class="text-center">{{ $grade->subject?->credits }}</td>
                        <td class="text-center">{{ $grade->attendance_score ?? '-' }}</td>
                        <td class="text-center">{{ $grade->midterm_score ?? '-' }}</td>
                        <td class="text-center">{{ $grade->final_score ?? '-' }}</td>
                        <td class="text-center fw-bold">{{ $grade->total_score ?? '-' }}</td>
                        <td class="text-center fw-semibold">{{ $grade->letter_grade ?? '-' }}</td>
                        <td class="text-center">{{ $grade->grade_point !== null ? number_format($grade->grade_point, 1) : '-' }}</td>
                        <td class="text-center">
                            <x-status-badge :status="$grade->is_passed === null ? 'missing' : ($grade->is_passed ? 'passed' : 'failed')" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10">
                            <x-empty-state
                                icon="bi-clipboard-data"
                                title="Chưa có điểm"
                                message="Bạn chưa có điểm môn học nào trong hệ thống." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
