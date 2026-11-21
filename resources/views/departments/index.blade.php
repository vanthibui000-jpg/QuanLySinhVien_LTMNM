@extends('layouts.app')

@section('title', 'Quản lý Khoa')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Quản lý khoa</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Quản lý Khoa</h4>
        <p class="text-muted small mb-0">Danh mục khoa, số lớp và số sinh viên trực thuộc</p>
    </div>
    <a href="{{ route('departments.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Thêm khoa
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

<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('departments.index') }}" class="row g-2 align-items-center">
        <div class="col-md-8 col-lg-9">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="keyword" class="form-control" value="{{ request('keyword') }}" placeholder="Tìm theo mã khoa hoặc tên khoa...">
            </div>
        </div>
        <div class="col-md-4 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i> Tìm kiếm</button>
            <a href="{{ route('departments.index') }}" class="btn btn-light border">Đặt lại</a>
        </div>
    </form>
</div>

<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 150px;">Mã khoa</th>
                    <th>Tên khoa</th>
                    <th class="text-center" style="width: 130px;">Số lớp</th>
                    <th class="text-center" style="width: 150px;">Số sinh viên</th>
                    <th class="text-end" style="width: 200px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($departments as $dept)
                    <tr>
                        <td><span class="code-badge">{{ $dept->department_code }}</span></td>
                        <td class="fw-semibold text-dark">{{ $dept->name }}</td>
                        <td class="text-center">{{ $dept->classrooms_count }}</td>
                        <td class="text-center">
                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-3 py-1">
                                <i class="bi bi-people-fill me-1"></i>{{ $dept->students_count }} SV
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('classrooms.index', ['department_id' => $dept->id]) }}" class="btn btn-sm btn-light border me-1" title="Xem các lớp">
                                <i class="bi bi-building text-primary me-1"></i> Lớp
                            </a>
                            <a href="{{ route('departments.edit', $dept) }}" class="btn btn-sm btn-light border me-1" title="Chỉnh sửa">
                                <i class="bi bi-pencil-square text-primary"></i>
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-light border text-danger btn-delete-confirm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmDeleteModal"
                                    data-action="{{ route('departments.destroy', $dept) }}"
                                    data-name="khoa {{ $dept->name }}">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state
                                icon="bi-diagram-3"
                                title="Chưa có khoa"
                                message="Hãy thêm khoa để phân lớp học theo khoa."
                                :actionUrl="route('departments.create')"
                                actionText="Thêm khoa" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($departments->hasPages())
        <div class="p-3 border-top bg-light">
            {{ $departments->links() }}
        </div>
    @endif
</div>
@endsection
