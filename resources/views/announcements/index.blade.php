@extends('layouts.app')

@section('title', 'Quản lý Thông báo')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Thông báo</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Quản lý Thông báo</h4>
        <p class="text-muted small mb-0">Đăng thông báo tới sinh viên; thông báo được ghim sẽ hiển thị trên cùng</p>
    </div>
    <a href="{{ route('announcements.create') }}" class="btn btn-primary">
        <i class="bi bi-megaphone me-1"></i> Đăng thông báo
    </a>
</div>

<div class="uni-card p-3 mb-4">
    <form method="GET" action="{{ route('announcements.index') }}" class="row g-2 align-items-center">
        <div class="col-md-8 col-lg-9">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="keyword" class="form-control" value="{{ request('keyword') }}" placeholder="Tìm theo tiêu đề hoặc nội dung...">
            </div>
        </div>
        <div class="col-md-4 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i> Tìm kiếm</button>
            <a href="{{ route('announcements.index') }}" class="btn btn-light border">Đặt lại</a>
        </div>
    </form>
</div>

<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th>Tiêu đề</th>
                    <th style="width: 170px;">Người đăng</th>
                    <th class="text-center" style="width: 150px;">Ngày đăng</th>
                    <th class="text-end" style="width: 120px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($announcements as $ann)
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">
                                @if($ann->is_pinned)
                                    <i class="bi bi-pin-angle-fill text-danger me-1" title="Đã ghim"></i>
                                @endif
                                {{ $ann->title }}
                            </div>
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($ann->content, 110) }}</div>
                            @if($ann->courseSection)<span class="code-badge">{{ $ann->courseSection->code }}</span>@endif
                        </td>
                        <td class="small">{{ $ann->author?->name ?? '-' }}</td>
                        <td class="text-center small">{{ $ann->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="text-end">
                            <a href="{{ route('announcements.edit', $ann) }}" class="btn btn-sm btn-light border me-1" title="Chỉnh sửa">
                                <i class="bi bi-pencil-square text-primary"></i>
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-light border text-danger btn-delete-confirm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmDeleteModal"
                                    data-action="{{ route('announcements.destroy', $ann) }}"
                                    data-name="thông báo &quot;{{ $ann->title }}&quot;">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-empty-state
                                icon="bi-megaphone"
                                title="Chưa có thông báo"
                                message="Hãy đăng thông báo đầu tiên tới sinh viên."
                                :actionUrl="route('announcements.create')"
                                actionText="Đăng thông báo" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($announcements->hasPages())
        <div class="p-3 border-top bg-light">
            {{ $announcements->links() }}
        </div>
    @endif
</div>
@endsection
