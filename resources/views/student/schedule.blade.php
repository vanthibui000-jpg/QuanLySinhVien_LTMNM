@extends('layouts.app')

@section('title', 'Lịch học và lịch thi theo tuần')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none text-muted">Cổng Sinh viên</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Lịch học</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 weekly-page-header">
        <div>
            <h1 class="h4 fw-bold mb-1">Lịch học và lịch thi theo tuần</h1>
            <p class="small text-muted mb-0">{{ $student->user?->name }} · {{ $student->student_code }}
                @if($student->classroom) · {{ $student->classroom->class_code }} @endif
                · Khóa {{ $student->academic_course }} (Năm {{ $student->current_study_year }} · {{ $student->semester_range_for_cohort }})
            </p>
        </div>
        <a href="{{ route('student.registrations.index') }}" class="btn btn-sm btn-outline-primary weekly-page-action">
            <i class="bi bi-journal-plus me-1" aria-hidden="true"></i>Đăng ký môn học
        </a>
    </div>

    <form method="GET" action="{{ route('student.schedule.index') }}" class="row g-2 align-items-end mb-3 weekly-filter">
        <input type="hidden" name="week" value="{{ $selectedDate->toDateString() }}">
        <div class="col-5 col-sm-auto">
            <label for="weekly-student-semester" class="form-label small mb-1">Học kỳ</label>
            <select id="weekly-student-semester" name="semester" class="form-select form-select-sm">
                @foreach($semesters as $semester)
                    <option value="{{ $semester->code }}" @selected($selectedSemester === $semester->code)>{{ $semester->code }} · {{ $semester->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col col-sm-auto">
            <label for="weekly-student-status" class="form-label small mb-1">Trạng thái đăng ký</label>
            <select id="weekly-student-status" name="status" class="form-select form-select-sm">
                <option value="">Tất cả</option>
                <option value="approved" @selected($selectedStatus === 'approved')>Đã duyệt</option>
                <option value="pending" @selected($selectedStatus === 'pending')>Chờ duyệt</option>
            </select>
        </div>
        <div class="col-auto"><button type="submit" class="btn btn-sm btn-outline-primary">Lọc</button></div>
    </form>

    @include('timetable.week', [
        'calendarRoute' => 'student.schedule.index',
        'weekFilters' => array_filter(['semester' => $selectedSemester, 'status' => $selectedStatus]),
        'emptyMessage' => 'Không có môn học phù hợp trong tuần này.',
    ])
@endsection
