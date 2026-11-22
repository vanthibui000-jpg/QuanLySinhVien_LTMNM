@extends('layouts.app')

@section('title', 'Quản lý Sinh viên')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Quản lý sinh viên</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Quản lý Hồ sơ Sinh viên</h4>
        <p class="text-muted small mb-0">Tra cứu, phân lớp và quản lý thông tin tài khoản sinh viên toàn trường</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('students.export', request()->query()) }}" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel
        </a>
        <a href="{{ route('students.create') }}" class="btn btn-primary">
            <i class="bi bi-person-plus-fill me-1"></i> Thêm sinh viên
        </a>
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

<!-- Bộ lọc tìm kiếm sinh viên (tự động lọc khi chọn lớp hoặc gõ tìm kiếm) -->
<div class="uni-card p-3 mb-4">
    <form id="studentFilterForm" method="GET" action="{{ route('students.index') }}" class="row g-2 align-items-center">
        <div class="col-md-7">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                <input type="search"
                       id="studentKeywordInput"
                       name="keyword"
                       class="form-control"
                       value="{{ request('keyword') }}"
                       placeholder="Tìm theo Mã SV, Họ tên hoặc Email (gõ hoặc nhấn Enter)...">
            </div>
        </div>
        <div class="col-md-5">
            <select name="class_id" class="form-select" onchange="this.form.submit()">
                <option value="">-- Tất cả lớp học --</option>
                @foreach($classrooms as $classroom)
                    <option value="{{ $classroom->id }}" @selected(request('class_id') == $classroom->id)>
                        {{ $classroom->class_code }} - {{ $classroom->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>
</div>

<!-- Bảng danh sách sinh viên -->
<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 60px;">ID</th>
                    <th style="width: 120px;">Mã SV</th>
                    <th>Sinh viên</th>
                    <th style="width: 190px;">Lớp học</th>
                    <th style="width: 125px;">Ngày sinh</th>
                    <th style="width: 130px;">Điện thoại</th>
                    <th style="width: 220px;" class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $student)
                    <tr>
                        <td class="text-muted">#{{ $student->id }}</td>
                        <td><span class="code-badge">{{ $student->student_code }}</span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-circle">
                                    {{ mb_strtoupper(mb_substr($student->user?->name ?? 'S', 0, 1)) }}
                                </span>
                                <div>
                                    <div class="fw-semibold text-dark">{{ $student->user?->name }}</div>
                                    <small class="text-muted"><i class="bi bi-envelope me-1"></i>{{ $student->user?->email }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($student->classroom)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $student->classroom->class_code }}</span>
                                <div class="small text-muted text-truncate" style="max-width: 175px;">{{ $student->classroom->name }}</div>
                            @else
                                <span class="text-muted small">Chưa phân lớp</span>
                            @endif
                            <div class="small text-dark fw-semibold mt-1">
                                <i class="bi bi-mortarboard text-primary me-1"></i>Khóa: {{ $student->academic_course }} ({{ $student->semester_range_for_cohort }})
                            </div>
                        </td>
                        <td>{{ $student->dob ? $student->dob->format('d/m/Y') : '-' }}</td>
                        <td>{{ $student->phone ?: '-' }}</td>
                        <td class="text-end">
                            <button type="button"
                                    class="btn btn-sm btn-light border me-1"
                                    data-bs-toggle="modal"
                                    data-bs-target="#studentDetailModal_{{ $student->id }}"
                                    title="Xem chi tiết">
                                <i class="bi bi-eye text-secondary"></i>
                            </button>
                            <a href="{{ route('students.edit', $student) }}" class="btn btn-sm btn-light border me-1" title="Chỉnh sửa">
                                <i class="bi bi-pencil-square text-primary"></i> Sửa
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-light border text-danger btn-delete-confirm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmDeleteModal"
                                    data-action="{{ route('students.destroy', $student) }}"
                                    data-name="sinh viên {{ $student->student_code }} - {{ $student->user?->name }}">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state
                                icon="bi-people"
                                title="Không tìm thấy hồ sơ sinh viên"
                                message="Hãy thử thay đổi từ khóa tìm kiếm hoặc thêm hồ sơ sinh viên mới."
                                :actionUrl="route('students.create')"
                                actionText="Thêm sinh viên" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($students->hasPages())
        <div class="p-3 border-top bg-light">
            {{ $students->links() }}
        </div>
    @endif
</div>

<!-- Danh sách Modal Xem chi tiết từng Sinh viên -->
@foreach($students as $student)
    <div class="modal fade" id="studentDetailModal_{{ $student->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-person-vcard text-primary me-2"></i>Chi tiết Hồ sơ Sinh viên
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                        <span class="avatar-circle" style="width: 52px; height: 52px; font-size: 1.2rem;">
                            {{ mb_strtoupper(mb_substr($student->user?->name ?? 'S', 0, 1)) }}
                        </span>
                        <div>
                            <h5 class="fw-bold mb-1">{{ $student->user?->name }}</h5>
                            <span class="code-badge me-2">{{ $student->student_code }}</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                {{ $student->classroom?->class_code ?? 'Chưa phân lớp' }}
                            </span>
                        </div>
                    </div>

                    <div class="row g-3 small">
                        <div class="col-6">
                            <div class="text-muted">Email đăng nhập</div>
                            <div class="fw-semibold text-dark">{{ $student->user?->email }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Lớp biên chế</div>
                            <div class="fw-semibold text-dark">{{ $student->classroom?->name ?? '-' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Khóa học (Niên khóa)</div>
                            <div class="fw-semibold text-primary">{{ $student->academic_course }} (Năm {{ $student->current_study_year }} · {{ $student->semester_range_for_cohort }})</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Ngày sinh</div>
                            <div class="fw-semibold text-dark">{{ $student->dob ? $student->dob->format('d/m/Y') : 'Chưa cập nhật' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">Số điện thoại</div>
                            <div class="fw-semibold text-dark">{{ $student->phone ?: 'Chưa cập nhật' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 rounded bg-light border text-center">
                                <div class="text-muted">Môn đã đăng ký</div>
                                <div class="fs-5 fw-bold text-primary">{{ $student->course_registrations_count ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 rounded bg-light border text-center">
                                <div class="text-muted">Buổi đã điểm danh</div>
                                <div class="fs-5 fw-bold text-success">{{ $student->attendances_count ?? 0 }}</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <a href="{{ route('students.edit', $student) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-pencil-square me-1"></i> Chỉnh sửa hồ sơ
                    </a>
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('studentFilterForm');
        const input = document.getElementById('studentKeywordInput');
        if (!form || !input) return;

        let timer = null;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                form.submit();
            }, 450);
        });
    })();
</script>
@endpush
