{{-- Sidebar Navigation Links dùng chung cho cả Desktop Sidebar và Mobile Offcanvas --}}
@if(auth()->user()->role === 'admin')
    <div class="nav-section-title">Tổng quan</div>
    <a href="{{ route('admin.dashboard') }}"
       class="uni-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2-fill"></i>
        <span class="nav-label">Trang chủ</span>
    </a>

    <div class="nav-section-title mt-3">Quản lý Đào tạo</div>
    <a href="{{ route('students.index') }}"
       class="uni-nav-link {{ request()->routeIs('students.*') ? 'active' : '' }}">
        <i class="bi bi-people-fill"></i>
        <span class="nav-label">Quản lý sinh viên</span>
    </a>

    <a href="{{ route('classrooms.index') }}"
       class="uni-nav-link {{ request()->routeIs('classrooms.*') ? 'active' : '' }}">
        <i class="bi bi-building"></i>
        <span class="nav-label">Quản lý lớp học</span>
    </a>

    <a href="{{ route('departments.index') }}"
       class="uni-nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">
        <i class="bi bi-diagram-3-fill"></i>
        <span class="nav-label">Quản lý khoa</span>
    </a>

    <a href="{{ route('subjects.index') }}"
       class="uni-nav-link {{ request()->routeIs('subjects.*') ? 'active' : '' }}">
        <i class="bi bi-journal-bookmark-fill"></i>
        <span class="nav-label">Quản lý môn học</span>
    </a>

    <div class="nav-section-title mt-3">Nghiệp vụ Học vụ</div>
    <a href="{{ route('semesters.index') }}"
       class="uni-nav-link {{ request()->routeIs('semesters.*') ? 'active' : '' }}">
        <i class="bi bi-calendar-range-fill"></i>
        <span class="nav-label">Học kỳ</span>
    </a>

    <a href="{{ route('admin.registrations.index') }}"
       class="uni-nav-link {{ request()->routeIs('admin.registrations.*') ? 'active' : '' }}">
        <i class="bi bi-card-checklist"></i>
        <span class="nav-label">Đăng ký môn học</span>
    </a>

    <a href="{{ route('attendances.index') }}"
       class="uni-nav-link {{ request()->routeIs('attendances.*') ? 'active' : '' }}">
        <i class="bi bi-calendar2-check-fill"></i>
        <span class="nav-label">Điểm danh</span>
    </a>

    <a href="{{ route('course-sections.index') }}"
       class="uni-nav-link {{ request()->routeIs('course-sections.*', 'section-*') ? 'active' : '' }}">
        <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
        <span class="nav-label">Lớp học phần</span>
    </a>

    <a href="{{ route('lecturers.index') }}"
       class="uni-nav-link {{ request()->routeIs('lecturers.*') ? 'active' : '' }}">
        <i class="bi bi-person-workspace" aria-hidden="true"></i>
        <span class="nav-label">Giảng viên</span>
    </a>

    <a href="{{ route('grades.index') }}"
       class="uni-nav-link {{ request()->routeIs('grades.*') ? 'active' : '' }}">
        <i class="bi bi-clipboard-data-fill"></i>
        <span class="nav-label">Quản lý điểm</span>
    </a>

    <div class="nav-section-title mt-3">Truyền thông</div>
    <a href="{{ route('announcements.index') }}"
       class="uni-nav-link {{ request()->routeIs('announcements.*') ? 'active' : '' }}">
        <i class="bi bi-megaphone-fill"></i>
        <span class="nav-label">Thông báo</span>
    </a>
@elseif(auth()->user()->role === 'lecturer')
    @php
        $lecturerNavigation = [
            ['Tổng quan', 'bi-grid-1x2', 'lecturer.dashboard', []],
            ['Lịch dạy', 'bi-calendar3-week', 'lecturer.schedule', []],
            ['Danh sách lớp', 'bi-people', 'lecturer.classes', ['lecturer.sections.roster']],
            ['Điểm danh', 'bi-calendar2-check', 'lecturer.attendance', ['section-attendance.*']],
            ['Bảng điểm', 'bi-clipboard-data', 'lecturer.grades', ['section-grades.*']],
            ['Thông báo', 'bi-megaphone', 'lecturer.announcements', ['lecturer.sections.announcements']],
        ];
        $lecturerSemester = $semesterId ?? $section->semester_id ?? null;
        $lecturerQuery = $lecturerSemester ? ['semester_id' => $lecturerSemester] : [];
    @endphp
    <div class="nav-section-title">Cổng Giảng viên</div>
    @foreach($lecturerNavigation as [$label, $icon, $route, $detailRoutes])
        @php
            $selected = request()->routeIs($route, ...$detailRoutes);
        @endphp
        <a href="{{ route($route, $lecturerQuery) }}"
           class="uni-nav-link {{ $selected ? 'active' : '' }}"
           title="{{ $label }}"
           aria-label="{{ $label }}"
           @if($selected) aria-current="{{ request()->routeIs($route) ? 'page' : 'location' }}" @endif>
            <i class="bi {{ $icon }}" aria-hidden="true"></i>
            <span class="nav-label">{{ $label }}</span>
        </a>
    @endforeach
@elseif(auth()->user()->role === 'student')
    <div class="nav-section-title">Cổng Sinh viên</div>
    <a href="{{ route('student.dashboard') }}"
       class="uni-nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2-fill"></i>
        <span class="nav-label">Trang chủ</span>
    </a>

    <a href="{{ route('student.registrations.index') }}"
       class="uni-nav-link {{ request()->routeIs('student.registrations.*') ? 'active' : '' }}">
        <i class="bi bi-journal-plus"></i>
        <span class="nav-label">Đăng ký môn học</span>
    </a>

    <a href="{{ route('student.curriculum.index') }}"
       class="uni-nav-link {{ request()->routeIs('student.curriculum.index') ? 'active' : '' }}"
       @if(request()->routeIs('student.curriculum.index')) aria-current="page" @endif>
        <i class="bi bi-journal-text" aria-hidden="true"></i>
        <span class="nav-label">Chương trình khung</span>
    </a>

    <a href="{{ route('student.schedule.index') }}"
       class="uni-nav-link {{ request()->routeIs('student.schedule.*') ? 'active' : '' }}">
        <i class="bi bi-calendar3-week"></i>
        <span class="nav-label">Lịch học</span>
    </a>

    <a href="{{ route('student.attendances.index') }}"
       class="uni-nav-link {{ request()->routeIs('student.attendances.*') ? 'active' : '' }}">
        <i class="bi bi-calendar2-check"></i>
        <span class="nav-label">Điểm danh</span>
    </a>

    <a href="{{ route('student.grades.index') }}"
       class="uni-nav-link {{ request()->routeIs('student.grades.*') ? 'active' : '' }}">
        <i class="bi bi-clipboard-data"></i>
        <span class="nav-label">Bảng điểm</span>
    </a>

    <a href="{{ route('student.announcements.index') }}"
       class="uni-nav-link {{ request()->routeIs('student.announcements.*') ? 'active' : '' }}">
        <i class="bi bi-megaphone"></i>
        <span class="nav-label">Thông báo</span>
    </a>
@endif
