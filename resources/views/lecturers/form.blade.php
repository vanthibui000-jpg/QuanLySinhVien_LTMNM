@extends('layouts.app')
@php($heading = $lecturer->exists ? 'Chỉnh sửa giảng viên' : 'Thêm giảng viên')
@section('title', $heading)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lecturers.index') }}">Giảng viên</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $heading }}</li>
@endsection
@section('content')
    <h1 class="h4 fw-bold mb-3">{{ $heading }}</h1>
    <form method="POST" action="{{ $lecturer->exists ? route('lecturers.update', $lecturer) : route('lecturers.store') }}" class="uni-card p-3 p-md-4">
        @csrf
        @if($lecturer->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="code">Mã giảng viên</label>
                <input class="form-control" id="code" name="code" maxlength="30" required value="{{ old('code', $lecturer->code) }}">
            </div>
            <div class="col-md-8">
                <label class="form-label" for="name">Họ và tên</label>
                <input class="form-control" id="name" name="name" maxlength="255" required value="{{ old('name', $lecturer->user?->name) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="department_id">Khoa</label>
                <select class="form-select" id="department_id" name="department_id" required>
                    <option value="">Chọn khoa</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id', $lecturer->department_id) == $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="email">Email đăng nhập</label>
                <input class="form-control" type="email" id="email" name="email" maxlength="255" autocomplete="off" required value="{{ old('email', $lecturer->user?->email) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password">{{ $lecturer->exists ? 'Mật khẩu mới' : 'Mật khẩu' }}</label>
                <input class="form-control" type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" @required(!$lecturer->exists) aria-describedby="password-hint">
                <div class="form-text" id="password-hint">Ít nhất 8 ký tự. @if($lecturer->exists) Bỏ trống để giữ mật khẩu hiện tại. @endif</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password_confirmation">Xác nhận mật khẩu</label>
                <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" @required(!$lecturer->exists)>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Lưu giảng viên</button>
            <a class="btn btn-light border" href="{{ route('lecturers.index') }}">Quay lại</a>
        </div>
    </form>
@endsection
