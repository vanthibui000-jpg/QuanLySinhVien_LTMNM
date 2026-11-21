@extends('layouts.app')

@php
    $editing = $announcement->exists;
@endphp

@section('title', $editing ? 'Chỉnh sửa Thông báo' : 'Đăng Thông báo')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('announcements.index') }}" class="text-decoration-none text-muted">Thông báo</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">{{ $editing ? 'Chỉnh sửa' : 'Đăng mới' }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="uni-card">
            <div class="uni-card-header">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-megaphone text-primary me-2"></i>
                    {{ $editing ? 'Cập nhật Thông báo' : 'Đăng Thông báo mới' }}
                </h5>
            </div>

            <div class="p-4">
                @if($errors->any())
                    <div class="alert alert-danger small py-2">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ $editing ? route('announcements.update', $announcement) : route('announcements.store') }}" novalidate>
                    @csrf
                    @if($editing)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold small">Tiêu đề <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" maxlength="255" required
                               class="form-control @error('title') is-invalid @enderror"
                               value="{{ old('title', $announcement->title) }}" placeholder="Ví dụ: Lịch đăng ký môn học HK2-2026">
                    </div>

                    <div class="mb-3">
                        <label for="content" class="form-label fw-semibold small">Nội dung <span class="text-danger">*</span></label>
                        <textarea id="content" name="content" rows="8" required
                                  class="form-control @error('content') is-invalid @enderror">{{ old('content', $announcement->content) }}</textarea>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_pinned" name="is_pinned" value="1"
                               @checked(old('is_pinned', $announcement->is_pinned))>
                        <label class="form-check-label small fw-semibold" for="is_pinned">Ghim lên đầu danh sách</label>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                        <a href="{{ route('announcements.index') }}" class="btn btn-light border">Hủy bỏ</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-send me-1"></i> {{ $editing ? 'Cập nhật' : 'Đăng thông báo' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
