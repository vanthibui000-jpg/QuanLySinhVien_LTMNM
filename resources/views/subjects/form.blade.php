@extends('layouts.app')

@php
    $editing = $subject->exists;
@endphp

@section('title', $editing ? 'Chỉnh sửa Môn học' : 'Thêm Môn học mới')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('subjects.index') }}" class="text-decoration-none text-muted">Quản lý Môn học</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">{{ $editing ? 'Chỉnh sửa' : 'Thêm mới' }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="uni-card">
            <div class="uni-card-header">
                <h5 class="fw-bold mb-0">
                    <i class="bi {{ $editing ? 'bi-pencil-square' : 'bi-journal-plus' }} text-primary me-2"></i>
                    {{ $editing ? 'Cập nhật Học phần' : 'Thêm Học phần mới' }}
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
                      action="{{ $editing ? route('subjects.update', $subject) : route('subjects.store') }}"
                      novalidate>
                    @csrf
                    @if($editing)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="subject_code" class="form-label fw-semibold small">Mã môn học <span class="text-danger">*</span></label>
                        <input type="text"
                               id="subject_code"
                               name="subject_code"
                               class="form-control @error('subject_code') is-invalid @enderror"
                               value="{{ old('subject_code', $subject->subject_code) }}"
                               placeholder="Ví dụ: LTMNM01"
                               maxlength="30"
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold small">Tên môn học <span class="text-danger">*</span></label>
                        <input type="text"
                               id="name"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $subject->name) }}"
                               placeholder="Ví dụ: Lập trình mã nguồn mở"
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="credits" class="form-label fw-semibold small">Số tín chỉ <span class="text-danger">*</span></label>
                        <input type="number"
                               id="credits"
                               name="credits"
                               min="1"
                               max="30"
                               class="form-control @error('credits') is-invalid @enderror"
                               value="{{ old('credits', $subject->credits) }}"
                               placeholder="Nhập số tín chỉ (1 - 30)"
                               required>
                    </div>

                    <div class="mb-4">
                        <label for="semester" class="form-label fw-semibold small">Học kỳ mở môn <span class="text-danger">*</span></label>
                        <select id="semester"
                                name="semester"
                                class="form-select @error('semester') is-invalid @enderror"
                                required>
                            <option value="">-- Chọn học kỳ --</option>
                            @foreach($semesters as $sem)
                                <option value="{{ $sem->code }}" @selected(old('semester', $subject->semester) === $sem->code)>
                                    {{ $sem->code }} - {{ $sem->name }}{{ $sem->is_registration_open ? ' (Đang mở)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Môn học sẽ chỉ mở cho sinh viên đăng ký khi học kỳ tương ứng đang mở.</div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                        <a href="{{ route('subjects.index') }}" class="btn btn-light border">
                            Hủy bỏ
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-floppy me-1"></i> {{ $editing ? 'Cập nhật môn học' : 'Lưu môn học' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
