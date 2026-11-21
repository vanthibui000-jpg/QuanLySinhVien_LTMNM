@extends('layouts.app')

@section('title', 'Đăng nhập Cổng Đào tạo')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8 col-xl-7">
            <div class="uni-card overflow-hidden shadow">
                <div class="row g-0">
                    <!-- Cột giới thiệu bên trái -->
                    <div class="col-md-5 d-none d-md-flex flex-column justify-content-between p-4 text-white" style="background-color: var(--uni-navy-900);">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-4">
                                <div class="sidebar-brand-icon">
                                    <i class="bi bi-mortarboard-fill"></i>
                                </div>
                                <div>
                                    <div class="fw-bold">UNI PORTAL</div>
                                    <div class="small text-secondary" style="font-size: 0.75rem;">Academic Management</div>
                                </div>
                            </div>
                            <h5 class="fw-bold mb-2">Hệ thống Quản lý Sinh viên & Lớp học</h5>
                            <p class="small text-secondary mb-0">
                                Cổng thông tin quản lý đào tạo, đăng ký tín chỉ và theo dõi chuyên cần trực tuyến dành cho Giảng viên / Quản trị viên và Sinh viên.
                            </p>
                        </div>

                        <div class="border-top border-secondary border-opacity-25 pt-3 small">
                            <div class="fw-semibold text-light mb-1"><i class="bi bi-key me-1"></i>Tài khoản kiểm thử:</div>
                            <div class="text-secondary" style="font-size: 0.8rem;">
                                <div>&bull; Admin: <span class="text-white">admin@gmail.com</span> / Admin@123</div>
                                <div>&bull; SV: <span class="text-white">student@gmail.com</span> / Student@123</div>
                            </div>
                        </div>
                    </div>

                    <!-- Cột form đăng nhập bên phải -->
                    <div class="col-md-7 p-4 p-lg-5 bg-white">
                        <div class="mb-4">
                            <h4 class="fw-bold text-dark mb-1">Đăng nhập hệ thống</h4>
                            <p class="text-muted small mb-0">Vui lòng nhập thông tin tài khoản được cấp</p>
                        </div>

                        @if($errors->any())
                            <div class="alert alert-danger py-2 small">
                                <ul class="mb-0 ps-3">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.submit') }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold small">Địa chỉ Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                    <input type="email"
                                           id="email"
                                           name="email"
                                           class="form-control @error('email') is-invalid @enderror"
                                           value="{{ old('email') }}"
                                           placeholder="admin@gmail.com"
                                           required
                                           autofocus>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold small">Mật khẩu</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                                    <input type="password"
                                           id="password"
                                           name="password"
                                           class="form-control @error('password') is-invalid @enderror"
                                           placeholder="••••••••"
                                           required>
                                </div>
                            </div>

                            <div class="mb-4 form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label class="form-check-label small text-muted" for="remember">Ghi nhớ phiên đăng nhập</label>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary py-2 fw-semibold">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
