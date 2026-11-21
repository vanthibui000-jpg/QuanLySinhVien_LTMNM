@extends('layouts.app')

@php
    $editing = $classroom->exists;
@endphp

@section('title', $editing ? 'Chỉnh sửa Lớp học' : 'Thêm Lớp học mới')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('classrooms.index') }}" class="text-decoration-none text-muted">Quản lý Lớp học</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">{{ $editing ? 'Chỉnh sửa' : 'Thêm mới' }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="uni-card">
            <div class="uni-card-header">
                <h5 class="fw-bold mb-0">
                    <i class="bi {{ $editing ? 'bi-pencil-square' : 'bi-building-add' }} text-primary me-2"></i>
                    {{ $editing ? 'Cập nhật Thông tin Lớp học' : 'Thêm Lớp học mới' }}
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

                <form method="POST"
                      action="{{ $editing ? route('classrooms.update', $classroom) : route('classrooms.store') }}"
                      novalidate>
                    @csrf
                    @if($editing)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="class_code" class="form-label fw-semibold small">Mã lớp học <span class="text-danger">*</span></label>
                        <input type="text"
                               id="class_code"
                               name="class_code"
                               class="form-control @error('class_code') is-invalid @enderror"
                               value="{{ old('class_code', $classroom->class_code) }}"
                               placeholder="Ví dụ: CNTT01"
                               maxlength="30"
                               required>
                        <div class="form-text">Mã định danh duy nhất cho lớp biên chế (tối đa 30 ký tự).</div>
                    </div>

                    <div class="mb-3">
                        <label for="department_id" class="form-label fw-semibold small">Thuộc khoa</label>
                        <select id="department_id" name="department_id" class="form-select @error('department_id') is-invalid @enderror">
                            <option value="">-- Chưa chọn khoa --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" @selected(old('department_id', $classroom->department_id) == $dept->id)>
                                    {{ $dept->department_code }} - {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="name" class="form-label fw-semibold small">Tên lớp học <span class="text-danger">*</span></label>
                        <input type="text"
                               id="name"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $classroom->name) }}"
                               placeholder="Ví dụ: Công nghệ thông tin 01"
                               required>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                        <a href="{{ route('classrooms.index') }}" class="btn btn-light border">
                            Hủy bỏ
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-floppy me-1"></i> {{ $editing ? 'Cập nhật lớp học' : 'Lưu lớp học' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
