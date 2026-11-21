@extends('layouts.app')

@section('title', 'Quản lý Môn học')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Quản lý Môn học</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Danh mục Môn học</h4>
        <p class="text-muted small mb-0">Quản lý học phần, số tín chỉ và thống kê số lượng sinh viên đăng ký</p>
    </div>
    <a href="{{ route('subjects.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Thêm môn học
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

<!-- Thanh tìm kiếm môn học -->
<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('subjects.index') }}" class="row g-2 align-items-center">
        <div class="col-md-8 col-lg-9">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                <input type="text"
                       name="keyword"
                       class="form-control"
                       value="{{ request('keyword') }}"
                       placeholder="Tìm kiếm theo mã học phần hoặc tên môn học...">
            </div>
        </div>
        <div class="col-md-4 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Tìm kiếm
            </button>
            <a href="{{ route('subjects.index') }}" class="btn btn-light border">Đặt lại</a>
        </div>
    </form>
</div>

<!-- Bảng dữ liệu môn học -->
<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th style="width: 160px;">Mã học phần</th>
                    <th>Tên môn học</th>
                    <th style="width: 130px;" class="text-center">Số tín chỉ</th>
                    <th style="width: 160px;" class="text-center">Lượt đăng ký</th>
                    <th style="width: 170px;" class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subjects as $subject)
                    <tr>
                        <td class="text-muted">#{{ $subject->id }}</td>
                        <td><span class="code-badge">{{ $subject->subject_code }}</span></td>
                        <td class="fw-semibold text-dark">{{ $subject->name }}</td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border px-2 py-1">{{ $subject->credits }} TC</span>
                        </td>
                        <td class="text-center">
                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-1">
                                {{ $subject->course_registrations_count ?? 0 }} lượt
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('subjects.edit', $subject) }}" class="btn btn-sm btn-light border me-1">
                                <i class="bi bi-pencil-square text-primary"></i> Sửa
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-light border text-danger btn-delete-confirm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmDeleteModal"
                                    data-action="{{ route('subjects.destroy', $subject) }}"
                                    data-name="môn {{ $subject->subject_code }} ({{ $subject->name }})">
                                <i class="bi bi-trash3"></i> Xóa
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state
                                icon="bi-journal-x"
                                title="Chưa có môn học nào"
                                message="Hãy thêm học phần mới vào danh mục đào tạo."
                                :actionUrl="route('subjects.create')"
                                actionText="Thêm môn học" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($subjects->hasPages())
        <div class="p-3 border-top bg-light">
            {{ $subjects->links() }}
        </div>
    @endif
</div>
@endsection
