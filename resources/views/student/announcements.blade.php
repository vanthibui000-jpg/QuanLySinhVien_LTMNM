@extends('layouts.app')

@section('title', 'Thông báo - Sinh viên')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none text-muted">Cổng Sinh viên</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Thông báo</li>
@endsection

@section('content')
<div class="mb-4">
    <h4 class="fw-bold text-dark mb-1">Thông báo từ Nhà trường</h4>
    <p class="text-muted small mb-0">Các thông báo mới nhất về học vụ, đăng ký môn học và lịch thi</p>
</div>

@forelse($announcements as $ann)
    <div class="uni-card p-4 mb-3" id="tb-{{ $ann->id }}">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
            <h6 class="fw-bold text-dark mb-0">
                @if($ann->is_pinned)
                    <i class="bi bi-pin-angle-fill text-danger me-1" title="Đã ghim"></i>
                @endif
                {{ $ann->title }}
            </h6>
            <span class="small text-muted">
                <i class="bi bi-clock me-1"></i>{{ $ann->created_at?->format('d/m/Y H:i') }}
                @if($ann->author) &bull; {{ $ann->author->name }} @endif
                @if($ann->courseSection) &bull; Lớp {{ $ann->courseSection->code }} @endif
            </span>
        </div>
        <div class="small text-body" style="white-space: pre-line;">{{ $ann->content }}</div>
    </div>
@empty
    <div class="uni-card">
        <x-empty-state icon="bi-megaphone" title="Chưa có thông báo" message="Hiện chưa có thông báo nào." />
    </div>
@endforelse

@if($announcements->hasPages())
    <div class="mt-3">{{ $announcements->links() }}</div>
@endif
@endsection
