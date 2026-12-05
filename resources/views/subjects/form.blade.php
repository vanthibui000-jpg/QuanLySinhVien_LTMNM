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

                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label for="credits" class="form-label fw-semibold small">Số tín chỉ <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="credits"
                                   name="credits"
                                   min="1"
                                   max="30"
                                   class="form-control @error('credits') is-invalid @enderror"
                                   value="{{ old('credits', $subject->credits ?? 3) }}"
                                   required>
                        </div>
                        <div class="col-sm-4">
                            <label for="theory_hours" class="form-label fw-semibold small">Tổng số tiết LT</label>
                            <input type="number"
                                   id="theory_hours"
                                   name="theory_hours"
                                   min="0"
                                   max="300"
                                   class="form-control @error('theory_hours') is-invalid @enderror"
                                   value="{{ old('theory_hours', $subject->theory_hours ?? 45) }}">
                        </div>
                        <div class="col-sm-4">
                            <label for="practice_hours" class="form-label fw-semibold small">Tổng số tiết TH</label>
                            <input type="number"
                                   id="practice_hours"
                                   name="practice_hours"
                                   min="0"
                                   max="300"
                                   class="form-control @error('practice_hours') is-invalid @enderror"
                                   value="{{ old('practice_hours', $subject->practice_hours ?? 0) }}">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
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
                        </div>
                        <div class="col-sm-3">
                            <label for="periods_per_session" class="form-label fw-semibold small">Số tiết / 1 buổi</label>
                            <input type="number"
                                   id="periods_per_session"
                                   name="periods_per_session"
                                   min="3"
                                   max="12"
                                   class="form-control @error('periods_per_session') is-invalid @enderror"
                                   value="{{ old('periods_per_session', $subject->periods_per_session ?? 3) }}">
                        </div>
                        <div class="col-sm-3">
                            <label for="periods_per_week" class="form-label fw-semibold small">Số tiết / 1 tuần</label>
                            <input type="number"
                                   id="periods_per_week"
                                   name="periods_per_week"
                                   min="3"
                                   max="18"
                                   class="form-control @error('periods_per_week') is-invalid @enderror"
                                   value="{{ old('periods_per_week', $subject->periods_per_week ?? 3) }}">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label for="day_of_week" class="form-label fw-semibold small">Thứ học trong tuần</label>
                            <select id="day_of_week" name="day_of_week" class="form-select">
                                @foreach([2 => 'Thứ 2', 3 => 'Thứ 3', 4 => 'Thứ 4', 5 => 'Thứ 5', 6 => 'Thứ 6', 7 => 'Thứ 7'] as $dVal => $dLabel)
                                    <option value="{{ $dVal }}" @selected((int) old('day_of_week', $subject->day_of_week ?? 2) === $dVal)>{{ $dLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label for="start_period" class="form-label fw-semibold small">Tiết bắt đầu (HUIT)</label>
                            <select id="start_period" name="start_period" class="form-select">
                                @foreach(\App\Models\Subject::PERIOD_START_TIMES as $p => $time)
                                    <option value="{{ $p }}" @selected((int) old('start_period', $subject->start_period ?? 1) === $p)>
                                        Tiết {{ $p }} ({{ $time }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label for="end_period" class="form-label fw-semibold small">Tiết kết thúc (HUIT)</label>
                            <select id="end_period" name="end_period" class="form-select">
                                @foreach(\App\Models\Subject::PERIOD_END_TIMES as $p => $time)
                                    <option value="{{ $p }}" @selected((int) old('end_period', $subject->end_period ?? 3) === $p)>
                                        Tiết {{ $p }} ({{ $time }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="lecturers" class="form-label fw-semibold small">Giảng viên giảng dạy (Khoa CNTT - HUIT)</label>
                        <input type="text"
                               id="lecturers"
                               name="lecturers"
                               class="form-control @error('lecturers') is-invalid @enderror"
                               value="{{ old('lecturers', $subject->lecturers) }}"
                               placeholder="Ví dụ: ThS. Vũ Văn Vinh, PGS.TS. Vũ Thanh Nguyên">
                        <div class="form-text">Nhập tên các giảng viên dạy môn này (ngăn cách bằng dấu phẩy). Sinh viên sẽ chọn giảng viên khi đăng ký môn.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="prerequisites">Học phần tiên quyết</label>
                        <input type="hidden" name="prerequisites_present" value="1">
                        <select class="form-select" id="prerequisites" name="prerequisites[]" size="5" multiple>
                            @foreach($prerequisiteOptions as $option)
                                <option value="{{ $option->id }}" @selected(in_array($option->id, old('prerequisites', $editing ? $subject->prerequisites->modelKeys() : [])))>{{ $option->subject_code }} · {{ $option->name }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Chọn các môn sinh viên phải đạt trước khi đăng ký. Giữ Ctrl hoặc Command để chọn nhiều môn.</div>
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
