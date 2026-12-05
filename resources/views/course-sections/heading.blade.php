<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">{{ $heading }}</h1>
        <div class="fw-semibold">{{ $section->subject->name }} · {{ $section->code }}</div>
        <p class="mb-0 small text-muted">{{ $section->semester->code }} · {{ $section->lecturer->user->name }} · {{ $section->schedule_label }}</p>
    </div>
    @if(auth()->user()->role === 'admin')
        <nav aria-label="Lớp học phần" class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-light border" href="{{ route('course-sections.show', $section) }}" @if(request()->routeIs('course-sections.show')) aria-current="page" @endif>Đăng ký</a>
            <a class="btn btn-sm btn-light border" href="{{ route('course-sections.edit', $section) }}">Chỉnh sửa lớp</a>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('section-attendance.show', $section) }}" @if(request()->routeIs('section-attendance.show')) aria-current="page" @endif>Điểm danh</a>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('section-grades.show', $section) }}" @if(request()->routeIs('section-grades.show')) aria-current="page" @endif>Bảng điểm</a>
        </nav>
    @endif
</div>
