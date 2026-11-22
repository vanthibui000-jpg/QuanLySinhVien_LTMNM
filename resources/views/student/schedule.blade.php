@extends('layouts.app')

@section('title', 'Lịch học - Thời khóa biểu Sinh viên')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none text-muted">Cổng Sinh viên</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Lịch học</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Lịch học & Thời khóa biểu theo Tuần</h4>
        <div class="text-muted small d-flex flex-wrap column-gap-3">
            <span>Sinh viên: <strong>{{ $student->user?->name }}</strong> ({{ $student->student_code }})</span>
            <span>Lớp: <strong>{{ $student->classroom?->class_code }}</strong></span>
            <span>Khóa học: <strong>{{ $student->academic_course }} (Năm {{ $student->current_study_year }} · {{ $student->semester_range_for_cohort }})</strong></span>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
            <i class="bi bi-journal-bookmark me-1"></i>{{ $summary['subjects_count'] }} môn · {{ $summary['total_credits'] }} TC
        </span>
        <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2">
            <i class="bi bi-clock-history me-1"></i>{{ $summary['total_periods_per_week'] }} tiết/tuần
        </span>
        <a href="{{ route('student.registrations.index') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-journal-plus me-1"></i> Đăng ký môn học
        </a>
    </div>
</div>

<!-- Bộ lọc học kỳ & trạng thái (tự động cập nhật khi chọn) -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('student.schedule.index') }}" class="row g-2 align-items-center">
        <div class="col-md-6">
            <select name="semester" class="form-select" onchange="this.form.submit()">
                @foreach($semesters as $sem)
                    <option value="{{ $sem->code }}" @selected($selectedSemester === $sem->code)>
                        {{ $sem->code }} - {{ $sem->name }}{{ $sem->is_registration_open ? ' (Học kỳ đang mở)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="">-- Tất cả học phần đã đăng ký --</option>
                <option value="approved" @selected(request('status') === 'approved')>Chỉ học phần Đã duyệt</option>
                <option value="pending" @selected(request('status') === 'pending')>Chỉ học phần Chờ duyệt</option>
            </select>
        </div>
    </form>
</div>

<!-- Bảng Thời khóa biểu theo Tuần (Thứ 2 -> Thứ 7 x Ca sáng / Ca chiều chuẩn HUIT) -->
<div class="uni-card overflow-hidden mb-4">
    <div class="uni-card-header bg-light">
        <h6 class="fw-bold mb-0">
            <i class="bi bi-calendar3 text-primary me-2"></i>Thời khóa biểu Tuần — Học kỳ {{ $selectedSemester }}
        </h6>
        <span class="small text-muted">Sáng: Tiết 1–6 (07:00 – 11:45) · Chiều: Tiết 7–12 (12:30 – 17:15)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered align-top mb-0" style="min-width: 920px;">
            <thead class="table-light text-center">
                <tr>
                    <th style="width: 115px;">Ca học</th>
                    @foreach($days as $dayNum => $dayLabel)
                        <th style="width: 15%;">{{ $dayLabel }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach(['morning' => ['Ca sáng', 'Tiết 1–6 (07:00 – 11:45)'], 'afternoon' => ['Ca chiều', 'Tiết 7–12 (12:30 – 17:15)']] as $shiftKey => [$shiftTitle, $shiftTime])
                    <tr>
                        <td class="bg-light text-center align-middle">
                            <div class="fw-bold text-dark">{{ $shiftTitle }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $shiftTime }}</div>
                        </td>
                        @foreach($days as $dayNum => $dayLabel)
                            @php $items = $timetable[$dayNum][$shiftKey] ?? collect(); @endphp
                            <td class="p-2" style="background-color: {{ $items->isNotEmpty() ? '#f8fbff' : '#ffffff' }};">
                                @forelse($items as $reg)
                                    @php
                                        $sub = $reg->subject;
                                        $eff = $reg->effective_schedule;
                                    @endphp
                                    <div class="p-2 rounded-3 border mb-2 bg-white shadow-sm">
                                        <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                                            <span class="badge bg-primary text-white">{{ $eff['period_label'] }}</span>
                                            <span class="badge bg-light text-dark border">{{ $sub->credits }} tín chỉ</span>
                                        </div>
                                        <div class="fw-bold text-dark small lh-sm mb-1">{{ $sub->name }}</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            <div><i class="bi bi-upc me-1"></i>{{ $sub->subject_code }} · {{ $sub->credits }} TC</div>
                                            <div><i class="bi bi-clock me-1"></i>{{ $eff['time_range'] }}</div>
                                            @if($reg->display_lecturer)
                                                <div class="text-dark fw-semibold mt-1">
                                                    <i class="bi bi-person-workspace text-primary me-1"></i>{{ $reg->display_lecturer }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="mt-2">
                                            <x-status-badge :status="$reg->status" />
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center text-muted py-4" style="font-size: 0.75rem; opacity: 0.45;">—</div>
                                @endforelse
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Danh sách chi tiết các môn học trong lịch học -->
<div class="uni-card overflow-hidden">
    <div class="uni-card-header">
        <h6 class="fw-bold mb-0"><i class="bi bi-list-ul text-primary me-2"></i>Chi tiết Lịch học Học kỳ {{ $selectedSemester }}</h6>
    </div>
    <div class="table-responsive">
        <table class="table uni-table align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 110px;">Thứ</th>
                    <th style="width: 190px;">Tiết & Giờ học (HUIT)</th>
                    <th style="width: 125px;">Mã HP</th>
                    <th>Tên học phần & Giảng viên</th>
                    <th class="text-center" style="width: 130px;">Số tín chỉ</th>
                    <th class="text-center" style="width: 135px;">Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registrations as $reg)
                    @php
                        $sub = $reg->subject;
                        $eff = $reg->effective_schedule;
                    @endphp
                    <tr>
                        <td class="fw-bold text-primary">{{ $eff['day_label'] }}</td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $eff['period_label'] }} ({{ $eff['shift_label'] }})</div>
                            <div class="text-muted small">{{ $eff['time_range'] }}</div>
                        </td>
                        <td><span class="code-badge">{{ $sub->subject_code }}</span></td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $sub->name }}</div>
                            @if($reg->display_lecturer)
                                <div class="text-muted small">
                                    <i class="bi bi-person-workspace text-primary me-1"></i>GV: <strong>{{ $reg->display_lecturer }}</strong>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border">{{ $sub->credits }} tín chỉ</span>
                        </td>
                        <td class="text-center">
                            <x-status-badge :status="$reg->status" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state
                                icon="bi-calendar3-week"
                                title="Chưa có lịch học trong học kỳ {{ $selectedSemester }}"
                                message="Bạn chưa đăng ký học phần nào ở học kỳ này. Hãy đăng ký môn học để thời khóa biểu tự động cập nhật."
                                :actionUrl="route('student.registrations.index')"
                                actionText="Đăng ký môn học ngay" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
