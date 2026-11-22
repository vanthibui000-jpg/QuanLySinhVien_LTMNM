@extends('layouts.app')

@php
    $editing = $semester->exists;
@endphp

@section('title', $editing ? 'Chỉnh sửa Học kỳ' : 'Thêm Học kỳ mới')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('semesters.index') }}" class="text-decoration-none text-muted">Quản lý Học kỳ</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">{{ $editing ? 'Chỉnh sửa' : 'Thêm mới' }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="uni-card">
            <div class="uni-card-header">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-calendar-range text-primary me-2"></i>
                    {{ $editing ? 'Cập nhật Học kỳ' : 'Thêm Học kỳ mới' }}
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

                <form method="POST" action="{{ $editing ? route('semesters.update', $semester) : route('semesters.store') }}" novalidate>
                    @csrf
                    @if($editing)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="code" class="form-label fw-semibold small">Mã học kỳ <span class="text-danger">*</span></label>
                        <input type="text" id="code" name="code" maxlength="30" required
                               class="form-control @error('code') is-invalid @enderror"
                               value="{{ old('code', $semester->code) }}" placeholder="Ví dụ: HK2-2026">
                        @if($editing)
                            <div class="form-text">Đổi mã sẽ tự cập nhật theo ở đăng ký môn học và bảng điểm.</div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold small">Tên học kỳ <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" required
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $semester->name) }}" placeholder="Ví dụ: Học kỳ 2 năm học 2026-2027">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="start_date" class="form-label fw-semibold small">Ngày bắt đầu</label>
                            <input type="date" id="start_date" name="start_date"
                                   class="form-control @error('start_date') is-invalid @enderror"
                                   value="{{ old('start_date', $semester->start_date?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-sm-6">
                            <label for="end_date" class="form-label fw-semibold small">Ngày kết thúc</label>
                            <input type="date" id="end_date" name="end_date"
                                   class="form-control @error('end_date') is-invalid @enderror"
                                   value="{{ old('end_date', $semester->end_date?->format('Y-m-d')) }}">
                        </div>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_registration_open" name="is_registration_open" value="1"
                               @checked(old('is_registration_open', $semester->is_registration_open))>
                        <label class="form-check-label small fw-semibold" for="is_registration_open">Mở đăng ký môn học cho sinh viên (học kỳ hiện tại)</label>
                        <div class="form-text">Tại một thời điểm chỉ mở duy nhất 1 học kỳ — bật tùy chọn này sẽ tự động khóa các học kỳ khác.</div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                        <a href="{{ route('semesters.index') }}" class="btn btn-light border">Hủy bỏ</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-floppy me-1"></i> {{ $editing ? 'Cập nhật' : 'Lưu học kỳ' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
