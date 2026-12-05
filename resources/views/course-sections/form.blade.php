@extends('layouts.app')
@php($heading = $section->exists ? 'Chỉnh sửa lớp học phần' : 'Mở lớp học phần')
@section('title', $heading)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('course-sections.index') }}">Lớp học phần</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $heading }}</li>
@endsection
@section('content')
    <h1 class="h4 fw-bold mb-3">{{ $heading }}</h1>
    <form method="POST" action="{{ $section->exists ? route('course-sections.update', $section) : route('course-sections.store') }}" class="uni-card p-3 p-md-4">
        @csrf
        @if($section->exists) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="code">Mã lớp học phần</label>
                <input class="form-control" id="code" name="code" maxlength="30" required value="{{ old('code', $section->code) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="semester_id">Học kỳ</label>
                <select class="form-select" id="semester_id" name="semester_id" required @disabled($lockedSchedule)>
                    <option value="">Chọn học kỳ</option>
                    @foreach($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected(($lockedSchedule ? $section->semester_id : old('semester_id', $section->semester_id)) == $semester->id)>{{ $semester->code }} · {{ $semester->name }}</option>
                    @endforeach
                </select>
                @if($lockedSchedule)<input type="hidden" name="semester_id" value="{{ $section->semester_id }}">@endif
            </div>
            <div class="col-md-4">
                <label class="form-label" for="subject_id">Môn học</label>
                <select class="form-select" id="subject_id" name="subject_id" required @disabled($lockedSchedule)>
                    <option value="">Chọn môn học</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected(($lockedSchedule ? $section->subject_id : old('subject_id', $section->subject_id)) == $subject->id)>{{ $subject->subject_code }} · {{ $subject->name }}</option>
                    @endforeach
                </select>
                @if($lockedSchedule)<input type="hidden" name="subject_id" value="{{ $section->subject_id }}">@endif
            </div>
            <div class="col-md-8">
                <label class="form-label" for="lecturer_id">Giảng viên</label>
                <select class="form-select" id="lecturer_id" name="lecturer_id" required>
                    <option value="">Chọn giảng viên</option>
                    @foreach($lecturers as $lecturer)
                        <option value="{{ $lecturer->id }}" @selected(old('lecturer_id', $section->lecturer_id) == $lecturer->id)>{{ $lecturer->code }} · {{ $lecturer->user->name }}</option>
                    @endforeach
                </select>
                @if($lecturers->isEmpty())<a class="form-text" href="{{ route('lecturers.create') }}">Tạo hồ sơ giảng viên</a>@endif
            </div>
            <div class="col-md-4">
                <label class="form-label" for="capacity">Sĩ số tối đa</label>
                <input class="form-control" type="number" id="capacity" name="capacity" min="1" max="10000" required value="{{ old('capacity', $section->capacity) }}">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label" for="day_of_week">Thứ học</label>
                <select class="form-select" id="day_of_week" name="day_of_week" required @disabled($lockedSchedule)>
                    @foreach(range(2, 8) as $day)
                        <option value="{{ $day }}" @selected(($lockedSchedule ? $section->day_of_week : old('day_of_week', $section->day_of_week)) == $day)>{{ \App\Models\Subject::dayLabelFor($day) }}</option>
                    @endforeach
                </select>
                @if($lockedSchedule)<input type="hidden" name="day_of_week" value="{{ $section->day_of_week }}">@endif
            </div>
            @foreach(['start_period' => 'Tiết bắt đầu', 'end_period' => 'Tiết kết thúc'] as $field => $label)
                <div class="col-6 col-md-4">
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <input class="form-control" type="number" id="{{ $field }}" name="{{ $field }}" min="1" max="16" required @readonly($lockedSchedule) value="{{ $lockedSchedule ? $section->$field : old($field, $section->$field) }}">
                </div>
            @endforeach
            <div class="col-12 col-md-4">
                <label class="form-label" for="room">Phòng học</label>
                <input class="form-control" id="room" name="room" maxlength="120" value="{{ old('room', $section->room) }}">
            </div>
            @foreach(['teaching_starts_on' => 'Ngày bắt đầu học', 'teaching_ends_on' => 'Ngày kết thúc học'] as $field => $label)
                <div class="col-6 col-md-4">
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <input class="form-control" type="date" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $section->$field?->toDateString()) }}">
                </div>
            @endforeach
            <fieldset class="col-12">
                <legend class="h6 mb-2">Lịch thi cuối kỳ</legend>
                <div class="row g-2">
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label small" for="exam_date">Ngày thi</label>
                        <input class="form-control" type="date" id="exam_date" name="exam_date" value="{{ old('exam_date', $section->exam_date?->toDateString()) }}">
                    </div>
                    @foreach(['exam_start_period' => 'Từ tiết', 'exam_end_period' => 'Đến tiết'] as $field => $label)
                        <div class="col-6 col-lg-2">
                            <label class="form-label small" for="{{ $field }}">{{ $label }}</label>
                            <input class="form-control" type="number" id="{{ $field }}" name="{{ $field }}" min="1" max="16" value="{{ old($field, $section->$field) }}">
                        </div>
                    @endforeach
                    <div class="col-sm-6 col-lg-5">
                        <label class="form-label small" for="exam_room">Phòng thi</label>
                        <input class="form-control" id="exam_room" name="exam_room" maxlength="120" value="{{ old('exam_room', $section->exam_room) }}">
                    </div>
                </div>
            </fieldset>
            @if($lockedSchedule)<p class="col-12 text-muted small mb-0">Lớp đã có đăng ký nên môn học, học kỳ và lịch học được khóa.</p>@endif
            @if($section->exists)
                <div class="col-12">
                    <label class="form-label" for="reason">Lý do đổi giảng viên</label>
                    <textarea class="form-control" id="reason" name="reason" rows="2" maxlength="1000">{{ old('reason') }}</textarea>
                </div>
            @endif
            <div class="col-12">
                <input type="hidden" name="registration_open" value="0">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="registration_open" name="registration_open" value="1" @checked(old('registration_open', $section->registration_open)) @disabled($section->exists && $section->grade_status !== 'draft')>
                    <label class="form-check-label" for="registration_open">Cho phép sinh viên đăng ký khi học kỳ mở</label>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary" type="submit">Lưu lớp học phần</button>
            <a class="btn btn-light border" href="{{ $section->exists ? route('course-sections.show', $section) : route('course-sections.index') }}">Quay lại</a>
        </div>
    </form>
@endsection
