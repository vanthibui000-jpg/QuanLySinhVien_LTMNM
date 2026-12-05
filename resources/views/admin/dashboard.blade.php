@extends('layouts.app')

@section('title', 'Dashboard Quản trị')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Dashboard</li>
@endsection

@section('content')
<!-- Header & Thao tác quản lý nhanh -->
<div class="uni-card dash-banner dash-banner--light p-4 mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div>
        <img src="{{ asset('images/huit-logo.svg') }}" alt="Trường Đại học Công Thương TP.HCM" class="banner-logo mb-3">
        <h4 class="fw-bold text-dark mb-1">Bảng điều khiển Quản trị Đào tạo</h4>
        <p class="text-muted small mb-0">Theo dõi tổng quan sinh viên, lớp học, đăng ký học phần và tỷ lệ chuyên cần</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('students.create') }}" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-person-plus-fill me-1"></i> Thêm Sinh viên
        </a>
        <a href="{{ route('classrooms.create') }}" class="btn btn-outline-primary btn-sm px-3 bg-white">
            <i class="bi bi-building-add me-1"></i> Thêm Lớp học
        </a>
        <a href="{{ route('subjects.create') }}" class="btn btn-outline-primary btn-sm px-3 bg-white">
            <i class="bi bi-journal-plus me-1"></i> Thêm Môn học
        </a>
        <a href="{{ route('course-sections.index') }}" class="btn btn-outline-primary btn-sm px-3 bg-white">
            <i class="bi bi-journal-bookmark me-1" aria-hidden="true"></i> Lớp học phần
        </a>
        <a href="{{ route('attendances.create') }}" class="btn btn-outline-primary btn-sm px-3 bg-white">
            <i class="bi bi-calendar2-check me-1"></i> Điểm danh ngay
        </a>
    </div>
  </div>
</div>

<!-- 1. Hàng 4 Thẻ KPI (Tái sử dụng Blade Component x-stat-card) -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Tổng số sinh viên"
            :value="$totalStudents"
            icon="bi-people-fill"
            variant="blue"
            :link="route('students.index')"
            linkText="Quản lý sinh viên" />
    </div>

    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Tổng số lớp học"
            :value="$totalClassrooms"
            icon="bi-building"
            variant="navy"
            :link="route('classrooms.index')"
            linkText="Danh sách lớp học" />
    </div>

    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Tổng số môn học"
            :value="$totalSubjects"
            icon="bi-journal-bookmark-fill"
            variant="green"
            :link="route('subjects.index')"
            linkText="Danh mục môn học" />
    </div>

    <div class="col-sm-6 col-xl-3">
        <x-stat-card
            label="Đăng ký chờ duyệt"
            :value="$pendingRegistrations"
            icon="bi-hourglass-split"
            variant="amber"
            :link="route('admin.registrations.index', ['status' => 'pending'])"
            linkText="Phê duyệt ngay" />
    </div>
</div>

<!-- 2. Hàng 3 Biểu đồ Thống kê thực tế từ MySQL (Chart.js) -->
<div class="row g-4 mb-4">
    <!-- Biểu đồ 1: Số lượng sinh viên theo lớp -->
    <div class="col-lg-5">
        <div class="uni-card h-100">
            <div class="uni-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Số lượng Sinh viên theo Lớp</h6>
                <span class="badge bg-light text-secondary border">{{ $totalClassrooms }} lớp</span>
            </div>
            <div class="p-4">
                <div style="height: 240px;">
                    <canvas id="studentsByClassChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Biểu đồ 2: Thống kê trạng thái đăng ký môn học -->
    <div class="col-md-6 col-lg-3">
        <div class="uni-card h-100">
            <div class="uni-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Trạng thái Đăng ký</h6>
            </div>
            <div class="p-4 d-flex flex-column justify-content-center align-items-center">
                <div style="height: 185px; width: 100%;">
                    <canvas id="registrationStatusChart"></canvas>
                </div>
                <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                    <span class="status-badge status-approved">Đã duyệt: {{ $approvedRegistrations }}</span>
                    <span class="status-badge status-pending">Chờ duyệt: {{ $pendingRegistrations }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Biểu đồ 3: Thống kê điểm danh toàn trường -->
    <div class="col-md-6 col-lg-4">
        <div class="uni-card h-100">
            <div class="uni-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-check-fill text-primary me-2"></i>Thống kê Điểm danh</h6>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                    Chuyên cần: {{ $attendanceRate }}%
                </span>
            </div>
            <div class="p-4 d-flex flex-column justify-content-center align-items-center">
                <div style="height: 185px; width: 100%;">
                    <canvas id="attendanceStatsChart"></canvas>
                </div>
                <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                    <span class="status-badge status-present">Có mặt: {{ $presentCount }}</span>
                    <span class="status-badge status-late">Muộn: {{ $lateCount }}</span>
                    <span class="status-badge status-absent">Vắng: {{ $absentCount }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

@if($pendingGradebooks > 0)
    <div class="alert alert-primary mb-4">
        <a class="alert-link" href="{{ route('course-sections.index', ['grade_status' => 'review']) }}">{{ $pendingGradebooks }} bảng điểm lớp học phần chờ duyệt</a>
    </div>
@endif

<!-- 3. Danh sách đăng ký mới nhất & Hoạt động điểm danh gần đây -->
<div class="row g-4">
    <div class="col-lg-7">
        <div class="uni-card h-100">
            <div class="uni-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-card-checklist text-primary me-2"></i>Danh sách Đăng ký Môn học mới nhất</h6>
                <a href="{{ route('admin.registrations.index') }}" class="btn btn-sm btn-light border">Xem tất cả</a>
            </div>
            <div class="table-responsive">
                <table class="table uni-table">
                    <thead>
                        <tr>
                            <th>Sinh viên</th>
                            <th>Môn học</th>
                            <th class="text-center">Học kỳ</th>
                            <th class="text-center">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentRegistrations as $reg)
                            <tr>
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
                                    <div class="fw-semibold text-dark">{{ $reg->subject?->name }}</div>
                                    @if($reg->courseSection)
                                        <a class="small" href="{{ route('course-sections.show', $reg->courseSection) }}">{{ $reg->courseSection->code }}</a>
                                    @else
                                        <small class="text-muted">{{ $reg->subject?->subject_code }} ({{ $reg->subject?->credits }} TC)</small>
                                    @endif
                                </td>
                                <td class="text-center small fw-semibold">{{ $reg->semester }}</td>
                                <td class="text-center">
                                    <x-status-badge :status="$reg->status" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <x-empty-state
                                        icon="bi-card-checklist"
                                        title="Chưa có đăng ký môn học"
                                        message="Các lượt đăng ký mới của sinh viên sẽ xuất hiện tại đây." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="uni-card h-100">
            <div class="uni-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Hoạt động Điểm danh gần đây</h6>
                <a href="{{ route('attendances.index') }}" class="btn btn-sm btn-light border">Chi tiết</a>
            </div>
            <div class="table-responsive">
                <table class="table uni-table">
                    <thead>
                        <tr>
                            <th>Ngày</th>
                            <th>Sinh viên / Học phần</th>
                            <th class="text-center">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAttendances as $att)
                            <tr>
                                <td class="small fw-semibold text-nowrap">
                                    {{ $att->date ? $att->date->format('d/m/Y') : '-' }}
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $att->student?->user?->name }}</div>
                                    <small class="text-muted">{{ $att->subject?->subject_code }} - {{ $att->subject?->name }}</small>
                                </td>
                                <td class="text-center">
                                    <x-status-badge :status="$att->status" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">
                                    <x-empty-state
                                        icon="bi-calendar2-x"
                                        title="Chưa có hoạt động điểm danh"
                                        message="Hãy thực hiện điểm danh theo buổi học." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    // Màu biểu đồ đọc từ biến CSS để luôn khớp bảng màu chung
    const cssVar = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Biểu đồ cột: Số lượng sinh viên theo lớp
        const classCtx = document.getElementById('studentsByClassChart');
        if (classCtx) {
            new Chart(classCtx, {
                type: 'bar',
                data: {
                    labels: @json($chartClassLabels),
                    datasets: [{
                        label: 'Sinh viên',
                        data: @json($chartClassCounts),
                        backgroundColor: cssVar('--uni-primary'),
                        borderRadius: 6,
                        maxBarThickness: 42
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });
        }

        // 2. Biểu đồ tròn: Trạng thái đăng ký môn học
        const statusCtx = document.getElementById('registrationStatusChart');
        if (statusCtx) {
            const approved = {{ $approvedRegistrations }};
            const pending = {{ $pendingRegistrations }};
            const hasRegData = (approved + pending) > 0;

            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: hasRegData ? ['Đã duyệt', 'Chờ duyệt'] : ['Chưa có dữ liệu'],
                    datasets: [{
                        data: hasRegData ? [approved, pending] : [1],
                        backgroundColor: hasRegData ? [cssVar('--uni-success'), cssVar('--uni-warning')] : [cssVar('--uni-border')],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }

        // 3. Biểu đồ tròn: Thống kê điểm danh
        const attCtx = document.getElementById('attendanceStatsChart');
        if (attCtx) {
            const present = {{ $presentCount }};
            const late = {{ $lateCount }};
            const absent = {{ $absentCount }};
            const hasAttData = (present + late + absent) > 0;

            new Chart(attCtx, {
                type: 'doughnut',
                data: {
                    labels: hasAttData ? ['Có mặt', 'Đi muộn', 'Vắng mặt'] : ['Chưa có dữ liệu'],
                    datasets: [{
                        data: hasAttData ? [present, late, absent] : [1],
                        backgroundColor: hasAttData ? [cssVar('--uni-success'), cssVar('--uni-warning'), cssVar('--uni-danger')] : [cssVar('--uni-border')],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }
    });
</script>
@endpush
