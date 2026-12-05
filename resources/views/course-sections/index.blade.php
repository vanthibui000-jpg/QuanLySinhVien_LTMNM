@extends('layouts.app')
@php($heading = 'Lớp học phần')
@section('title', $heading)
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">{{ $heading }}</li>
@endsection
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h4 fw-bold mb-0">{{ $heading }}</h1>
        <a href="{{ route('course-sections.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Mở lớp học phần</a>
    </div>
        <form method="GET" action="{{ route('course-sections.index') }}" class="uni-card p-3 mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-md">
                    <label class="form-label" for="semester_id">Học kỳ</label>
                    <select class="form-select" id="semester_id" name="semester_id">
                        <option value="">Tất cả học kỳ</option>
                        @foreach($semesters as $semester)
                            <option value="{{ $semester->id }}" @selected(request('semester_id') == $semester->id)>{{ $semester->code }} · {{ $semester->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <label class="form-label" for="lecturer_id">Giảng viên</label>
                    <select class="form-select" id="lecturer_id" name="lecturer_id">
                        <option value="">Tất cả giảng viên</option>
                        @foreach($lecturers as $lecturer)
                            <option value="{{ $lecturer->id }}" @selected(request('lecturer_id') == $lecturer->id)>{{ $lecturer->user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <label class="form-label" for="grade_status">Bảng điểm</label>
                    <select class="form-select" id="grade_status" name="grade_status">
                        <option value="">Tất cả trạng thái</option>
                        @foreach(\App\Models\CourseSection::GRADE_LABELS as $state => $label)
                            <option value="{{ $state }}" @selected(request('grade_status') === $state)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="pending" name="pending" value="1" @checked(request()->boolean('pending'))>
                        <label class="form-check-label" for="pending">Có đăng ký chờ duyệt</label>
                    </div>
                    <button class="btn btn-primary" type="submit">Lọc danh sách</button>
                </div>
            </div>
        </form>
    <div class="uni-card overflow-hidden">
        <div class="table-responsive">
            <table class="table uni-table section-list-table" role="table">
                <thead><tr><th scope="col">Lớp và môn học</th><th scope="col">Giảng viên và lịch học</th><th scope="col">Sĩ số</th><th scope="col">Điểm danh</th><th scope="col">Bảng điểm</th><th scope="col" class="text-end">Thao tác</th></tr></thead>
                <tbody>
                    @forelse($sections as $section)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $section->subject->name }}</div>
                                <span class="code-badge">{{ $section->code }}</span> <small class="text-muted">{{ $section->semester->code }}</small>
                            </td>
                            <td>
                                <div>{{ $section->lecturer->user->name }}</div>
                                <small class="text-muted">{{ $section->schedule_label }}</small>
                            </td>
                            <td>
                                <span class="d-sm-none">Sĩ số </span>{{ $section->approved_registrations_count }}/{{ $section->capacity }}
                                @if($section->pending_count)<div class="small text-muted">{{ $section->pending_count }} chờ duyệt</div>@endif
                            </td>
                            <td>{{ $section->sessions_count }} buổi <span class="d-sm-none">đã điểm danh</span></td>
                            <td>
                                @if($section->cancelled_at)
                                    <span class="badge bg-warning-subtle text-warning-emphasis">Lớp đã hủy</span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary-emphasis">{{ \App\Models\CourseSection::GRADE_LABELS[$section->grade_status] }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex justify-content-sm-end flex-wrap gap-2">
                                    <a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('course-sections.show', $section) }}">Chi tiết</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-4 text-center text-muted">Chưa có lớp học phần phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sections->hasPages())<div class="p-3">{{ $sections->links() }}</div>@endif
    </div>
@endsection
