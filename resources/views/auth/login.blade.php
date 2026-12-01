@extends('layouts.app')

@section('title', 'Đăng nhập')

@section('content')
<!-- Cột trái: thương hiệu HUIT và những việc làm được trên hệ thống -->
<section class="login-aside" id="loginAside" aria-label="Giới thiệu Cổng Đào tạo">
    <!-- Ảnh giảng đường chuyển dần (ảnh miễn phí từ Wikimedia Commons, ghi nguồn ở cuối trang) -->
    <div class="login-slides" aria-hidden="true">
        <img src="{{ asset('images/teaching/giang-duong-3.jpg') }}" alt="">
        <img src="{{ asset('images/teaching/giang-duong-1.jpg') }}" alt="" loading="lazy">
        <img src="{{ asset('images/teaching/giang-duong-2.jpg') }}" alt="" loading="lazy">
    </div>

    <div>
        <img src="{{ asset('images/huit-emblem.svg') }}" alt="Logo Trường Đại học Công Thương TP.HCM" class="login-emblem">
        <h1>Cổng Đào tạo</h1>
        <p class="login-school">Trường Đại học Công Thương TP.HCM</p>
    </div>

    <ul class="login-features">
        <li>
            <i class="bi bi-journal-check" aria-hidden="true"></i>
            <span><strong>Đăng ký học phần</strong>Chọn môn theo học kỳ và theo dõi trạng thái duyệt.</span>
        </li>
        <li>
            <i class="bi bi-calendar2-check" aria-hidden="true"></i>
            <span><strong>Theo dõi chuyên cần</strong>Xem từng buổi điểm danh, cảnh báo khi vắng quá {{ \App\Models\Attendance::ABSENCE_LIMIT }}%.</span>
        </li>
        <li>
            <i class="bi bi-mortarboard" aria-hidden="true"></i>
            <span><strong>Kết quả học tập</strong>Bảng điểm, GPA hệ 4 và tín chỉ tích lũy, xuất ra Excel.</span>
        </li>
    </ul>

    <div class="login-term">
        @if($openSemester)
            <div class="login-term-label">Đang mở đăng ký môn học</div>
            <div class="login-term-value">{{ $openSemester->code }}</div>
            <div class="login-term-label">{{ $openSemester->name }}</div>
        @else
            <div class="login-term-label">Hiện chưa có học kỳ nào mở đăng ký môn học.</div>
        @endif
    </div>

    <!-- Dải chữ chạy: nội dung lấy từ học kỳ và thông báo trong hệ thống -->
    @php
        $tickerItems = collect(['Chào mừng đến với Cổng Đào tạo, Trường Đại học Công Thương TP.HCM'])
            ->when($openSemester, fn ($c) => $c->push('Đang mở đăng ký môn học ' . $openSemester->code))
            ->merge($tickerTitles);
    @endphp
    <div class="login-ticker" aria-label="Tin mới">
        <button type="button" class="ticker-toggle" id="motionToggle" aria-pressed="false" aria-label="Tạm dừng ảnh và chữ chạy">
            <i class="bi bi-pause-fill" aria-hidden="true"></i>
        </button>
        <div class="ticker-viewport">
            <ul class="ticker-track">
                @foreach($tickerItems as $item)
                    <li><i class="bi bi-megaphone" aria-hidden="true"></i>{{ $item }}</li>
                @endforeach
                @foreach($tickerItems as $item)
                    <li aria-hidden="true"><i class="bi bi-megaphone" aria-hidden="true"></i>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

<!-- Cột phải: form đăng nhập -->
<section class="login-main">
    <div class="login-panel">
        <img src="{{ asset('images/huit-logo.svg') }}" alt="Trường Đại học Công Thương TP.HCM" class="login-logo">

        <h2>Đăng nhập</h2>
        <p class="login-intro">Dùng email và mật khẩu do Phòng Đào tạo cấp.</p>


        <form class="login-form" method="POST" action="{{ route('login.submit') }}" novalidate>
            @csrf

            <div class="login-field">
                <label for="email" class="form-label fw-semibold">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope text-muted" aria-hidden="true"></i></span>
                    <input type="email"
                           id="email"
                           name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}"
                           placeholder="ten@truong.edu.vn"
                           autocomplete="username"
                           required
                           autofocus>
                </div>
            </div>

            <div class="login-field">
                <label for="password" class="form-label fw-semibold">Mật khẩu</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock text-muted" aria-hidden="true"></i></span>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           autocomplete="current-password"
                           required>
                    <button type="button" class="btn btn-reveal border" id="togglePassword"
                            aria-label="Hiện mật khẩu" aria-pressed="false">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="form-check login-remember">
                <input type="checkbox" class="form-check-input" id="remember" name="remember" @checked(old('remember'))>
                <label class="form-check-label text-muted" for="remember">Ghi nhớ đăng nhập trên máy này</label>
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-primary login-submit">
                    <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Đăng nhập
                </button>
            </div>
        </form>

        <div class="login-demo">
            <p>Dùng thử:</p>
            <div class="login-demo-actions">
                <button type="button" class="btn btn-light border demo-fill"
                        title="Điền tài khoản quản trị viên dùng thử"
                        data-email="admin@gmail.com" data-password="Admin@123">
                    <i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Quản trị viên
                </button>
                <button type="button" class="btn btn-light border demo-fill"
                        title="Điền tài khoản sinh viên dùng thử"
                        data-email="student@gmail.com" data-password="Student@123">
                    <i class="bi bi-person me-1" aria-hidden="true"></i> Sinh viên
                </button>
            </div>
        </div>

        <footer class="login-footer">
            <div class="login-footer-links">
                <a href="{{ route('home') }}" class="login-back">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Về trang giới thiệu
                </a>
                <details class="login-sources">
                    <summary>Nguồn ảnh</summary>
                    <p class="login-credit">
                        Ảnh minh họa từ Wikimedia Commons:
                        <a href="https://commons.wikimedia.org/wiki/File:HackNY_2012_students_at_NYU_2012-10-01.jpg" target="_blank" rel="noopener">hackNY.org</a> (CC BY-SA 2.0),
                        <a href="https://commons.wikimedia.org/wiki/File:Students_listen_to_Doug_Ellin_(5568274458).jpg" target="_blank" rel="noopener">Tulane Public Relations</a> (CC BY 2.0),
                        <a href="https://commons.wikimedia.org/wiki/File:Lecture_Theatre_of_the_Hive_Building.JPG" target="_blank" rel="noopener">Melisalee</a> (CC BY-SA 4.0).
                    </p>
                </details>
            </div>
            <p class="login-copyright">&copy; {{ date('Y') }} Trường Đại học Công Thương TP.HCM</p>
        </footer>
    </div>
</section>
@endsection

@push('scripts')
<script>
    // Hiện / ẩn mật khẩu
    (function () {
        const btn = document.getElementById('togglePassword');
        const input = document.getElementById('password');
        if (!btn || !input) return;
        btn.addEventListener('click', function () {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    })();

    // Tạm dừng / chạy tiếp ảnh và chữ chạy
    (function () {
        const btn = document.getElementById('motionToggle');
        const aside = document.getElementById('loginAside');
        if (!btn || !aside) return;
        btn.addEventListener('click', function () {
            const paused = aside.classList.toggle('is-paused');
            btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
            btn.setAttribute('aria-label', paused ? 'Chạy tiếp ảnh và chữ chạy' : 'Tạm dừng ảnh và chữ chạy');
            btn.querySelector('i').className = paused ? 'bi bi-play-fill' : 'bi bi-pause-fill';
        });
    })();

    // Điền nhanh tài khoản dùng thử
    document.querySelectorAll('.demo-fill').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('email').value = btn.dataset.email;
            document.getElementById('password').value = btn.dataset.password;
            document.querySelector('.login-submit').focus();
        });
    });
</script>
@endpush
