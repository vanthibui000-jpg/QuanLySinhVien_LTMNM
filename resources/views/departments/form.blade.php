@extends('layouts.app')

@php
    $editing = $department->exists;
@endphp

@section('title', $editing ? 'Chỉnh sửa Khoa' : 'Thêm Khoa mới')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('departments.index') }}" class="text-decoration-none text-muted">Quản lý Khoa</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">{{ $editing ? 'Chỉnh sửa' : 'Thêm mới' }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="uni-card">
            <div class="uni-card-header">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-diagram-3 text-primary me-2"></i>
                    {{ $editing ? 'Cập nhật Khoa' : 'Thêm Khoa mới' }}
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

                <form method="POST" action="{{ $editing ? route('departments.update', $department) : route('departments.store') }}" novalidate>
                    @csrf
                    @if($editing)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="department_code" class="form-label fw-semibold small">Mã khoa <span class="text-danger">*</span></label>
                        <input type="text" id="department_code" name="department_code" maxlength="30" required
                               class="form-control @error('department_code') is-invalid @enderror"
                               value="{{ old('department_code', $department->department_code) }}" placeholder="Ví dụ: CNTT">
                    </div>

                    <div class="mb-4">
                        <label for="name" class="form-label fw-semibold small">Tên khoa <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" required
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $department->name) }}" placeholder="Ví dụ: Khoa Công nghệ thông tin">
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                        <a href="{{ route('departments.index') }}" class="btn btn-light border">Hủy bỏ</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-floppy me-1"></i> {{ $editing ? 'Cập nhật' : 'Lưu khoa' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
