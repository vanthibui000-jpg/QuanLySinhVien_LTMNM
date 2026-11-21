{{-- Sidebar Navigation Links dùng chung cho cả Desktop Sidebar và Mobile Offcanvas --}}
@if(auth()->user()->role === 'admin')
    <div class="nav-section-title">Tổng quan</div>
    <a href="{{ route('admin.dashboard') }}"
       class="uni-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2-fill"></i>
        <span class="nav-label">Dashboard</span>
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

    <a href="{{ route('subjects.index') }}"
       class="uni-nav-link {{ request()->routeIs('subjects.*') ? 'active' : '' }}">
        <i class="bi bi-journal-bookmark-fill"></i>
        <span class="nav-label">Quản lý môn học</span>
    </a>

    <div class="nav-section-title mt-3">Nghiệp vụ Học vụ</div>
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
@elseif(auth()->user()->role === 'student')
    <div class="nav-section-title">Cổng Sinh viên</div>
    <a href="{{ route('student.dashboard') }}"
       class="uni-nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2-fill"></i>
        <span class="nav-label">Dashboard</span>
    </a>

    <a href="{{ route('student.registrations.index') }}"
       class="uni-nav-link {{ request()->routeIs('student.registrations.*') ? 'active' : '' }}">
        <i class="bi bi-journal-plus"></i>
        <span class="nav-label">Đăng ký môn học</span>
    </a>

    <a href="{{ route('student.attendances.index') }}"
       class="uni-nav-link {{ request()->routeIs('student.attendances.*') ? 'active' : '' }}">
        <i class="bi bi-calendar2-check"></i>
        <span class="nav-label">Điểm danh</span>
    </a>
@endif
