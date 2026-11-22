@extends('layouts.app')

@php
    $editing = $student->exists;
@endphp

@section('title', $editing ? 'Chỉnh sửa Sinh viên' : 'Thêm Sinh viên mới')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('students.index') }}" class="text-decoration-none text-muted">Quản lý Sinh viên</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">{{ $editing ? 'Chỉnh sửa' : 'Thêm mới' }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="uni-card">
            <div class="uni-card-header">
                <h5 class="fw-bold mb-0">
                    <i class="bi {{ $editing ? 'bi-person-gear' : 'bi-person-plus-fill' }} text-primary me-2"></i>
                    {{ $editing ? 'Cập nhật Hồ sơ Sinh viên & Tài khoản' : 'Thêm Sinh viên & Cấp Tài khoản mới' }}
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
                      action="{{ $editing ? route('students.update', $student) : route('students.store') }}"
                      novalidate>
                    @csrf
                    @if($editing)
                        @method('PUT')
                    @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="student_code" class="form-label fw-semibold small">Mã sinh viên <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="student_code"
                                   name="student_code"
                                   class="form-control @error('student_code') is-invalid @enderror"
                                   value="{{ old('student_code', $student->student_code) }}"
                                   placeholder="Ví dụ: SV002"
                                   maxlength="30"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="class_id" class="form-label fw-semibold small">Lớp biên chế <span class="text-danger">*</span></label>
                            <select id="class_id"
                                    name="class_id"
                                    class="form-select @error('class_id') is-invalid @enderror"
                                    required>
                                <option value="">-- Chọn lớp học --</option>
                                @foreach($classrooms as $classroom)
                                    <option value="{{ $classroom->id }}"
                                        @selected(old('class_id', $student->class_id) == $classroom->id)>
                                        {{ $classroom->class_code }} - {{ $classroom->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold small">Họ và tên sinh viên <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="name"
                                   name="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $student->user?->name) }}"
                                   placeholder="Ví dụ: Trần Thị B"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold small">Email đăng nhập <span class="text-danger">*</span></label>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email', $student->user?->email) }}"
                                   placeholder="Ví dụ: sv002@gmail.com"
                                   required>
                        </div>

                        <div class="col-md-4">
                            <label for="password" class="form-label fw-semibold small">
                                Mật khẩu {{ $editing ? '(Để trống nếu không đổi)' : '' }}
                                @if(!$editing)<span class="text-danger">*</span>@endif
                            </label>
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="{{ $editing ? 'Nhập mật khẩu mới nếu cần đổi' : 'Tối thiểu 6 ký tự' }}"
                                   {{ $editing ? '' : 'required' }}>
                        </div>

                        <div class="col-md-3">
                            <label for="enrollment_year" class="form-label fw-semibold small">Năm nhập học (Khóa 4 năm)</label>
                            <input type="number"
                                   id="enrollment_year"
                                   name="enrollment_year"
                                   min="2000"
                                   max="2100"
                                   class="form-control @error('enrollment_year') is-invalid @enderror"
                                   value="{{ old('enrollment_year', $student->enrollment_year ?? 2026) }}"
                                   placeholder="2026">
                            <div class="form-text">VD: 2026 → Khóa 2026 - 2030</div>
                        </div>

                        <div class="col-md-2">
                            <label for="dob" class="form-label fw-semibold small">Ngày sinh</label>
                            <input type="date"
                                   id="dob"
                                   name="dob"
                                   class="form-control @error('dob') is-invalid @enderror"
                                   value="{{ old('dob', $student->dob?->format('Y-m-d')) }}">
                        </div>

                        <div class="col-md-3">
                            <label for="phone" class="form-label fw-semibold small">Số điện thoại</label>
                            <input type="text"
                                   id="phone"
                                   name="phone"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   value="{{ old('phone', $student->phone) }}"
                                   placeholder="09xxxxxxxx"
                                   maxlength="20">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('students.index') }}" class="btn btn-light border">
                            Hủy bỏ
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-floppy me-1"></i> {{ $editing ? 'Cập nhật hồ sơ' : 'Lưu sinh viên' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
