<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Cổng Đào tạo') | Cổng Đào tạo</title>
    <meta name="description" content="Cổng Đào tạo của Trường Đại học Công Thương TP.HCM: quản lý sinh viên, lớp học, đăng ký môn, điểm danh và kết quả học tập.">
    <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom University Design System -->
    <link href="{{ asset('css/university.css') }}" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/huit-emblem.svg') }}">
    @stack('styles')
</head>

<body>
    @include('partials.toast')

    @auth
        <div class="uni-wrapper">
            <!-- 1. SIDEBAR DESKTOP -->
            <aside class="uni-sidebar" id="desktopSidebar">
                <a href="{{ url('/') }}" class="sidebar-brand">
                    <img src="{{ asset('images/huit-emblem.svg') }}" alt="Logo Trường ĐH Công Thương TP.HCM" class="brand-emblem">
                    <div class="brand-text">
                        <span class="brand-title">Cổng Đào tạo</span>
                        <span class="brand-subtitle">ĐH Công Thương TP.HCM</span>
                    </div>
                </a>

                <nav class="sidebar-nav">
                    @include('partials.sidebar-menu')
                </nav>

                <div class="sidebar-footer">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="sidebar-footer-info text-truncate me-2">
                            <div class="fw-semibold small text-dark text-truncate">{{ auth()->user()->name }}</div>
                            <div class="text-muted text-truncate" style="font-size: 0.75rem;" title="{{ auth()->user()->email }}">
                                {{ auth()->user()->email }}
                            </div>
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm" title="Đăng xuất">
                                <i class="bi bi-box-arrow-right"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            <!-- 2. OFFCANVAS SIDEBAR CHO MOBILE -->
            <div class="offcanvas offcanvas-start uni-offcanvas" tabindex="-1" id="mobileSidebar">
                <div class="offcanvas-header">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ asset('images/huit-emblem.svg') }}" alt="Logo HUIT" class="brand-emblem">
                        <div>
                            <span class="brand-title">Cổng Đào tạo</span>
                            <span class="brand-subtitle">ĐH Công Thương TP.HCM</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body p-2 d-flex flex-column justify-content-between">
                    <nav class="sidebar-nav">
                        @include('partials.sidebar-menu')
                    </nav>
                    <div class="p-3 border-top">
                        <form action="{{ route('logout') }}" method="POST" class="d-grid">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-box-arrow-right me-1"></i> Đăng xuất ({{ auth()->user()->name }})
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- 3. KHU VỰC NỘI DUNG CHÍNH (TOPBAR + MAIN) -->
            <div class="uni-main">
                @php
                    // Số liệu thông báo thực tế từ Database hiển thị trên Topbar
                    if (auth()->user()->role === 'admin') {
                        $topbarPendingCount = \App\Models\CourseRegistration::where('status', 'pending')->count();
                    } else {
                        $studentModel = auth()->user()->student;
                        $topbarPendingCount = $studentModel
                            ? $studentModel->courseRegistrations()->where('status', 'pending')->count()
                            : 0;
                    }
                @endphp

                <!-- TOPBAR: Breadcrumb + Tìm kiếm + Thông báo + Tài khoản -->
                <header class="uni-topbar">
                    <div class="d-flex align-items-center gap-3">
                        <!-- Nút thu gọn Sidebar trên Desktop -->
                        <button type="button" id="sidebarToggleBtn" class="topbar-icon-btn d-none d-lg-inline-flex" title="Thu gọn / Mở rộng Sidebar">
                            <i class="bi bi-layout-sidebar-inset"></i>
                        </button>

                        <!-- Nút mở Offcanvas trên Mobile -->
                        <button type="button" class="topbar-icon-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                            <i class="bi bi-list fs-5"></i>
                        </button>

                        <!-- Breadcrumb -->
                        <nav aria-label="breadcrumb" class="d-none d-sm-block">
                            <ol class="breadcrumb mb-0 small">
                                <li class="breadcrumb-item">
                                    <a href="{{ url('/') }}" class="text-decoration-none text-muted">
                                        <i class="bi bi-house-door me-1"></i>Trang chủ
                                    </a>
                                </li>
                                @hasSection('breadcrumb')
                                    @yield('breadcrumb')
                                @else
                                    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">
                                        @yield('title', 'Hệ thống Đào tạo')
                                    </li>
                                @endif
                            </ol>
                        </nav>
                    </div>

                    <!-- Cụm bên phải Topbar: Tìm kiếm nhanh + Chuông thông báo + Tài khoản -->
                    <div class="d-flex align-items-center gap-2 gap-md-3">
                        <!-- Thanh tìm kiếm nhanh trên Topbar -->
                        @if(auth()->user()->role === 'admin')
                            <form method="GET" action="{{ route('students.index') }}" class="topbar-search d-none d-xl-block">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-transparent border-end-0 text-muted">
                                        <i class="bi bi-search"></i>
                                    </span>
                                    <input type="text"
                                           name="keyword"
                                           class="form-control border-start-0 ps-0"
                                           value="{{ request('keyword') }}"
                                           placeholder="Tra cứu nhanh sinh viên (Mã SV, Tên)...">
                                </div>
                            </form>
                        @endif

                        <!-- Chuông thông báo (Notification Dropdown) -->
                        <div class="dropdown">
                            <button class="topbar-icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Thông báo hệ thống">
                                <i class="bi bi-bell"></i>
                                @if($topbarPendingCount > 0)
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                                        {{ $topbarPendingCount }}
                                    </span>
                                @endif
                            </button>
                            <div class="dropdown-menu dropdown-menu-end shadow-sm border p-0" style="width: 300px;">
                                <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small">Thông báo học vụ</span>
                                    <span class="badge bg-primary-subtle text-primary">{{ $topbarPendingCount }} mới</span>
                                </div>
                                <div class="p-3 small">
                                    @if(auth()->user()->role === 'admin')
                                        @if($topbarPendingCount > 0)
                                            <a href="{{ route('admin.registrations.index', ['status' => 'pending']) }}" class="text-decoration-none text-dark d-flex align-items-start gap-2">
                                                <i class="bi bi-hourglass-split text-warning fs-5"></i>
                                                <div>
                                                    <div class="fw-semibold">Có {{ $topbarPendingCount }} đăng ký môn chờ duyệt</div>
                                                    <div class="text-muted" style="font-size: 0.78rem;">Nhấn để kiểm tra và phê duyệt ngay.</div>
                                                </div>
                                            </a>
                                        @else
                                            <div class="text-muted text-center py-2">
                                                <i class="bi bi-check2-all text-success fs-5 d-block mb-1"></i>
                                                Không có yêu cầu đăng ký nào tồn đọng.
                                            </div>
                                        @endif
                                    @else
                                        <a href="{{ route('student.registrations.index') }}" class="text-decoration-none text-dark d-flex align-items-start gap-2">
                                            <i class="bi bi-journal-bookmark text-primary fs-5"></i>
                                            <div>
                                                <div class="fw-semibold">Trạng thái đăng ký học phần</div>
                                                <div class="text-muted" style="font-size: 0.78rem;">
                                                    Bạn đang có {{ $topbarPendingCount }} môn chờ Phòng Đào tạo phê duyệt.
                                                </div>
                                            </div>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Nhãn phân quyền -->
                        <span class="badge rounded-pill {{ auth()->user()->role === 'admin' ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} px-3 py-2 d-none d-sm-inline-block">
                            <i class="bi {{ auth()->user()->role === 'admin' ? 'bi-shield-lock-fill' : 'bi-person-check-fill' }} me-1"></i>
                            {{ auth()->user()->role === 'admin' ? 'Admin' : 'Student' }}
                        </span>

                        <!-- Tài khoản & Đăng xuất -->
                        <div class="dropdown">
                            <button class="btn btn-light border-0 bg-transparent d-flex align-items-center gap-2 p-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="avatar-circle">
                                    {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                                </span>
                                <div class="text-start d-none d-md-block">
                                    <div class="fw-semibold small lh-1 text-dark">{{ auth()->user()->name }}</div>
                                    <small class="text-muted" style="font-size: 0.75rem;">{{ auth()->user()->email }}</small>
                                </div>
                                <i class="bi bi-chevron-down small text-muted d-none d-md-inline"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                                <li class="px-3 py-2 border-bottom d-md-none">
                                    <div class="fw-semibold small">{{ auth()->user()->name }}</div>
                                    <div class="text-muted small">{{ auth()->user()->email }}</div>
                                </li>
                                @if(auth()->user()->role === 'admin')
                                    <li>
                                        <a class="dropdown-item small" href="{{ route('admin.dashboard') }}">
                                            <i class="bi bi-speedometer2 me-2 text-primary"></i>Bảng điều khiển
                                        </a>
                                    </li>
                                @else
                                    <li>
                                        <a class="dropdown-item small" href="{{ route('student.dashboard') }}">
                                            <i class="bi bi-person-vcard me-2 text-primary"></i>Hồ sơ sinh viên
                                        </a>
                                    </li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item small text-danger fw-semibold">
                                            <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </header>

                <!-- MAIN CONTENT -->
                <main class="container-fluid p-4 flex-grow-1">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
                            <i class="bi bi-check-circle-fill fs-5"></i>
                            <div>{{ session('success') }}</div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @yield('content')
                </main>

                <!-- FOOTER -->
                <footer class="bg-white border-top py-3 px-4 text-center text-sm-start d-sm-flex justify-content-between align-items-center text-muted small">
                    <div>
                        <strong class="footer-brand">Cổng Đào tạo</strong> &copy; {{ date('Y') }}, Trường Đại học Công Thương TP.HCM
                    </div>
                    <div class="d-none d-sm-block">
                        Laravel 12 và Bootstrap 5.3
                    </div>
                </footer>
            </div>
        </div>

        @include('partials.delete-modal')
    @else
        <!-- Giao diện dành cho khách chưa đăng nhập (Trang Login) -->
        <main class="login-shell">
            @yield('content')
        </main>
    @endauth

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Khởi tạo và lưu trạng thái thu gọn Sidebar vào localStorage
            const toggleBtn = document.getElementById('sidebarToggleBtn');
            if (localStorage.getItem('uni_sidebar_collapsed') === '1') {
                document.body.classList.add('sidebar-collapsed');
            }
            if (toggleBtn) {
                toggleBtn.addEventListener('click', function () {
                    document.body.classList.toggle('sidebar-collapsed');
                    const isCollapsed = document.body.classList.contains('sidebar-collapsed');
                    localStorage.setItem('uni_sidebar_collapsed', isCollapsed ? '1' : '0');
                });
            }

            // 2. Tự động hiển thị Toast thông báo nếu có
            document.querySelectorAll('.toast').forEach(function (toastEl) {
                const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
                toast.show();
            });

            // 3. Xử lý Modal xác nhận xóa dùng chung (nút có class .btn-delete-confirm)
            const deleteModalEl = document.getElementById('confirmDeleteModal');
            if (deleteModalEl) {
                const deleteForm = document.getElementById('confirmDeleteForm');
                const deleteMessage = document.getElementById('confirmDeleteMessage');
                deleteModalEl.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    if (!button) return;
                    const actionUrl = button.getAttribute('data-action');
                    const itemName = button.getAttribute('data-name') || 'bản ghi này';
                    deleteForm.setAttribute('action', actionUrl);
                    deleteMessage.innerHTML = 'Bạn có chắc chắn muốn xóa <strong>' + itemName + '</strong> không?';
                });
            }

            // 4. Hiệu ứng Loading State khi submit các form POST/PUT/PATCH/DELETE để tránh bấm đúp
            document.querySelectorAll('form').forEach(function (formEl) {
                formEl.addEventListener('submit', function () {
                    const method = (formEl.getAttribute('method') || 'GET').toUpperCase();
                    if (method === 'POST') {
                        const submitBtn = formEl.querySelector('button[type="submit"]');
                        if (submitBtn && !submitBtn.disabled) {
                            submitBtn.disabled = true;
                            const originalText = submitBtn.innerHTML;
                            submitBtn.setAttribute('data-original-html', originalText);
                            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Đang xử lý...';
                        }
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>

</html>