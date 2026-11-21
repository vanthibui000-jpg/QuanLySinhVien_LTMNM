@extends('layouts.app')

@section('title', 'Quản lý Lớp học')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Quản lý lớp học</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Quản lý Lớp học</h4>
        <p class="text-muted small mb-0">Quản lý danh mục lớp biên chế, sĩ số và danh sách sinh viên trực thuộc</p>
    </div>
    <a href="{{ route('classrooms.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Thêm lớp học
    </a>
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

<!-- Thanh tìm kiếm lớp học -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('classrooms.index') }}" class="row g-2 align-items-center">
        <div class="col-md-5 col-lg-6">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                <input type="text"
                       name="keyword"
                       class="form-control"
                       value="{{ request('keyword') }}"
                       placeholder="Tìm theo mã lớp hoặc tên lớp học...">
            </div>
        </div>
        <div class="col-md-3">
            <select name="department_id" class="form-select">
                <option value="">-- Tất cả khoa --</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->department_code }} - {{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Tìm kiếm
            </button>
            <a href="{{ route('classrooms.index') }}" class="btn btn-light border">Đặt lại</a>
        </div>
    </form>
</div>

<!-- Bảng dữ liệu lớp học -->
<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th style="width: 170px;">Mã lớp</th>
                    <th>Tên lớp học</th>
                    <th style="width: 200px;">Khoa</th>
                    <th style="width: 170px;" class="text-center">Số lượng sinh viên</th>
                    <th style="width: 240px;" class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($classrooms as $classroom)
                    <tr>
                        <td class="text-muted">#{{ $classroom->id }}</td>
                        <td><span class="code-badge">{{ $classroom->class_code }}</span></td>
                        <td class="fw-semibold text-dark">{{ $classroom->name }}</td>
                        <td class="small">{{ $classroom->department?->name ?? '-' }}</td>
                        <td class="text-center">
                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-3 py-1">
                                <i class="bi bi-people-fill me-1"></i>{{ $classroom->students_count }} sinh viên
                            </span>
                        </td>
                        <td class="text-end">
                            <button type="button"
                                    class="btn btn-sm btn-light border me-1"
                                    data-bs-toggle="modal"
                                    data-bs-target="#classStudentsModal_{{ $classroom->id }}">
                                <i class="bi bi-list-ul text-primary me-1"></i> Danh sách SV
                            </button>
                            <a href="{{ route('classrooms.edit', $classroom) }}" class="btn btn-sm btn-light border me-1" title="Chỉnh sửa">
                                <i class="bi bi-pencil-square text-primary"></i>
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-light border text-danger btn-delete-confirm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmDeleteModal"
                                    data-action="{{ route('classrooms.destroy', $classroom) }}"
                                    data-name="lớp {{ $classroom->class_code }} ({{ $classroom->name }})">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state
                                icon="bi-building-slash"
                                title="Chưa có dữ liệu lớp học"
                                message="Không tìm thấy lớp học nào phù hợp với điều kiện tra cứu."
                                :actionUrl="route('classrooms.create')"
                                actionText="Tạo lớp học đầu tiên" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($classrooms->hasPages())
        <div class="p-3 border-top bg-light">
            {{ $classrooms->links() }}
        </div>
    @endif
</div>

<!-- Modal Xem danh sách sinh viên trong từng lớp học -->
@foreach($classrooms as $classroom)
    <div class="modal fade" id="classStudentsModal_{{ $classroom->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <div>
                        <h6 class="modal-title fw-bold mb-0">
                            <i class="bi bi-people-fill text-primary me-2"></i>Danh sách Sinh viên lớp {{ $classroom->class_code }}
                        </h6>
                        <small class="text-muted">{{ $classroom->name }}, sĩ số {{ $classroom->students_count }} SV</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    @if($classroom->students->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table uni-table mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 60px;">STT</th>
                                        <th style="width: 130px;">Mã SV</th>
                                        <th>Họ và tên</th>
                                        <th>Email</th>
                                        <th style="width: 120px;">Ngày sinh</th>
                                        <th style="width: 130px;">Điện thoại</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($classroom->students as $idx => $st)
                                        <tr>
                                            <td class="text-muted">{{ $idx + 1 }}</td>
                                            <td><span class="code-badge">{{ $st->student_code }}</span></td>
                                            <td class="fw-semibold text-dark">{{ $st->user?->name }}</td>
                                            <td class="small text-muted">{{ $st->user?->email }}</td>
                                            <td class="small">{{ $st->dob ? $st->dob->format('d/m/Y') : '-' }}</td>
                                            <td class="small">{{ $st->phone ?: '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <x-empty-state
                            icon="bi-person-slash"
                            title="Lớp chưa có sinh viên"
                            message="Hiện chưa có sinh viên nào được phân vào lớp học này." />
                    @endif
                </div>
                <div class="modal-footer bg-light">
                    <a href="{{ route('students.index', ['class_id' => $classroom->id]) }}" class="btn btn-sm btn-outline-primary">
                        Mở trong Quản lý Sinh viên
                    </a>
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endforeach
@endsection
