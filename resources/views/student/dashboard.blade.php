@extends('layouts.app')

@section('title', 'Dashboard Sinh viên')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Dashboard Sinh viên</li>
@endsection

@section('content')
@if($user->student)
    <!-- Banner thông tin định danh sinh viên -->
    <div class="uni-card dash-banner dash-banner--dark p-4 mb-4">
        <div class="row align-items-center g-3">
            <div class="col-md-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-white text-primary fw-bold d-flex align-items-center justify-content-center shadow-sm" style="width: 56px; height: 56px; font-size: 1.35rem; flex-shrink: 0;">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>
                    <div>
                        <h4 class="fw-bold text-white mb-1">{{ $user->name }}</h4>
                        <div class="small text-light opacity-75 d-flex flex-wrap gap-3">
                            <span><i class="bi bi-upc-scan me-1"></i>Mã SV: <strong>{{ $user->student->student_code }}</strong></span>
                            <span><i class="bi bi-building me-1"></i>Lớp: <strong>{{ $user->student->classroom?->class_code ?? 'Chưa phân lớp' }} ({{ $user->student->classroom?->name }})</strong></span>
                            <span><i class="bi bi-mortarboard me-1"></i>Khóa học: <strong>{{ $user->student->academic_course }} (Năm {{ $user->student->current_study_year }} · {{ $user->student->semester_range_for_cohort }})</strong></span>
                            <span><i class="bi bi-envelope me-1"></i>{{ $user->email }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="{{ route('student.registrations.index') }}" class="btn btn-primary btn-sm px-3 me-1">
                    <i class="bi bi-journal-plus me-1"></i> Đăng ký Môn học
                </a>
                <a href="{{ route('student.schedule.index') }}" class="btn btn-outline-light btn-sm px-3 me-1">
                    <i class="bi bi-calendar3-week me-1"></i> Lịch học
                </a>
                <a href="{{ route('student.attendances.index') }}" class="btn btn-outline-light btn-sm px-3">
                    <i class="bi bi-calendar2-check me-1"></i> Điểm danh
                </a>
            </div>
        </div>
    </div>

    @include('partials.absence-alert')

    <!-- 4 Thẻ KPI Học tập của Sinh viên -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card
                label="Môn đã đăng ký"
                :value="$stats['total_registrations']"
                icon="bi-journal-text"
                variant="blue"
                :subtitle="'Đã duyệt: ' . $stats['approved_registrations'] . ', chờ duyệt: ' . $stats['pending_registrations']" />
        </div>

        <div class="col-sm-6 col-xl-3">
            <x-stat-card
                label="GPA (hệ 4)"
                :value="$stats['gpa4']"
                icon="bi-mortarboard-fill"
                variant="green"
                :subtitle="'Hệ 10: ' . $stats['gpa10'] . ', tích lũy ' . $stats['passed_credits'] . ' TC'" />
        </div>

        <div class="col-sm-6 col-xl-3">
            <x-stat-card
                label="Buổi điểm danh"
                :value="$stats['total_attendances']"
                icon="bi-calendar2-week"
                variant="navy"
                :subtitle="'Có mặt: ' . $stats['present_count'] . ', đi muộn: ' . $stats['late_count']" />
        </div>

        <div class="col-sm-6 col-xl-3">
            <x-stat-card
                label="Tỷ lệ chuyên cần"
                :value="$stats['attendance_rate'] . '%'"
                icon="bi-award-fill"
                variant="amber"
                :subtitle="'Vắng mặt: ' . $stats['absent_count'] . ' buổi'" />
        </div>
    </div>

    <!-- Thông báo mới nhất -->
    @if($announcements->isNotEmpty())
        <div class="uni-card mb-4">
            <div class="uni-card-header">
                <h6 class="fw-bold mb-0"><i class="bi bi-megaphone-fill text-primary me-2"></i>Thông báo mới</h6>
                <a href="{{ route('student.announcements.index') }}" class="btn btn-sm btn-light border">Xem tất cả</a>
            </div>
            <div class="list-group list-group-flush">
                @foreach($announcements as $ann)
                    <a href="{{ route('student.announcements.index') }}#tb-{{ $ann->id }}" class="list-group-item list-group-item-action px-4 py-3">
                        <div class="d-flex justify-content-between gap-2">
                            <span class="fw-semibold text-dark">
                                @if($ann->is_pinned)<i class="bi bi-pin-angle-fill text-danger me-1"></i>@endif
                                {{ $ann->title }}
                            </span>
                            <span class="small text-muted text-nowrap">{{ $ann->created_at?->format('d/m/Y') }}</span>
                        </div>
                        <div class="small text-muted">{{ \Illuminate\Support\Str::limit($ann->content, 120) }}</div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="row g-4">
        <!-- Cột trái: Danh sách môn học & Lịch sử điểm danh -->
        <div class="col-lg-7">
            <!-- Bảng 1: Danh sách môn học của sinh viên -->
            <div class="uni-card mb-4">
                <div class="uni-card-header">
                    <h6 class="fw-bold mb-0"><i class="bi bi-journal-bookmark-fill text-primary me-2"></i>Danh sách Môn học đã đăng ký</h6>
                    <a href="{{ route('student.registrations.index') }}" class="btn btn-sm btn-outline-primary">Đăng ký thêm</a>
                </div>
                <div class="table-responsive">
                    <table class="table uni-table">
                        <thead>
                            <tr>
                                <th>Mã môn</th>
                                <th>Tên môn học</th>
                                <th class="text-center">Tín chỉ</th>
                                <th class="text-center">Học kỳ</th>
                                <th class="text-center">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($user->student->courseRegistrations as $reg)
                                <tr>
                                    <td><span class="code-badge">{{ $reg->subject?->subject_code }}</span></td>
                                    <td class="fw-semibold text-dark">{{ $reg->subject?->name }}</td>
                                    <td class="text-center">{{ $reg->subject?->credits }} TC</td>
                                    <td class="text-center small fw-semibold">{{ $reg->semester }}</td>
                                    <td class="text-center">
                                        <x-status-badge :status="$reg->status" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <x-empty-state
                                            icon="bi-journal-x"
                                            title="Chưa đăng ký môn học nào"
                                            message="Bạn chưa đăng ký học phần nào trong học kỳ hiện tại."
                                            :actionUrl="route('student.registrations.index')"
                                            actionText="Đăng ký môn học ngay" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Bảng 2: Lịch sử điểm danh gần đây của sinh viên -->
            <div class="uni-card">
                <div class="uni-card-header">
                    <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-check-fill text-primary me-2"></i>Lịch sử Điểm danh gần đây</h6>
                    <a href="{{ route('student.attendances.index') }}" class="btn btn-sm btn-light border">Xem toàn bộ</a>
                </div>
                <div class="table-responsive">
                    <table class="table uni-table">
                        <thead>
                            <tr>
                                <th>Ngày học</th>
                                <th>Mã môn</th>
                                <th>Tên môn học</th>
                                <th class="text-center">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($user->student->attendances->sortByDesc('date')->take(5) as $att)
                                <tr>
                                    <td class="fw-semibold">{{ $att->date ? $att->date->format('d/m/Y') : '-' }}</td>
                                    <td><span class="code-badge">{{ $att->subject?->subject_code }}</span></td>
                                    <td class="fw-semibold text-dark">{{ $att->subject?->name }}</td>
                                    <td class="text-center">
                                        <x-status-badge :status="$att->status" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <x-empty-state
                                            icon="bi-calendar2-x"
                                            title="Chưa có lịch sử điểm danh"
                                            message="Dữ liệu điểm danh các buổi học của bạn sẽ hiển thị tại đây." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Cột phải: Thông tin cá nhân & Cập nhật hồ sơ -->
        <div class="col-lg-5">
            <div class="uni-card">
                <div class="uni-card-header">
                    <h6 class="fw-bold mb-0"><i class="bi bi-person-vcard-fill text-primary me-2"></i>Thông tin Cá nhân</h6>
                </div>
                <div class="p-4">
                    @if($errors->any())
                        <div class="alert alert-danger small py-2">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('student.profile.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="row g-3">
                            <div class="col-4">
                                <label class="form-label small fw-semibold text-muted">Mã sinh viên</label>
                                <input type="text" class="form-control bg-light" value="{{ $user->student->student_code }}" disabled>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold text-muted">Lớp học</label>
                                <input type="text" class="form-control bg-light" value="{{ $user->student->classroom?->class_code }}" disabled>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold text-muted">Khóa học</label>
                                <input type="text" class="form-control bg-light" value="{{ $user->student->academic_course }}" disabled>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold text-muted">Email tài khoản</label>
                                <input type="email" class="form-control bg-light" value="{{ $user->email }}" disabled>
                            </div>

                            <div class="col-12">
                                <label for="name" class="form-label small fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                                <input type="text"
                                       id="name"
                                       name="name"
                                       class="form-control @error('name') is-invalid @enderror"
                                       value="{{ old('name', $user->name) }}"
                                       required>
                            </div>

                            <div class="col-md-6">
                                <label for="dob" class="form-label small fw-semibold">Ngày sinh</label>
                                <input type="date"
                                       id="dob"
                                       name="dob"
                                       class="form-control @error('dob') is-invalid @enderror"
                                       value="{{ old('dob', $user->student->dob?->format('Y-m-d')) }}">
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label small fw-semibold">Số điện thoại</label>
                                <input type="text"
                                       id="phone"
                                       name="phone"
                                       class="form-control @error('phone') is-invalid @enderror"
                                       value="{{ old('phone', $user->student->phone) }}"
                                       maxlength="20">
                            </div>

                            <div class="col-12">
                                <hr class="my-1">
                                <small class="text-muted fw-semibold">Đổi mật khẩu (Để trống nếu giữ nguyên)</small>
                            </div>

                            <div class="col-md-6">
                                <label for="password" class="form-label small fw-semibold">Mật khẩu mới</label>
                                <input type="password"
                                       id="password"
                                       name="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       placeholder="Tối thiểu 6 ký tự">
                            </div>

                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label small fw-semibold">Xác nhận mật khẩu</label>
                                <input type="password"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       class="form-control"
                                       placeholder="Nhập lại mật khẩu">
                            </div>
                        </div>

                        <div class="mt-4 d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-floppy me-1"></i> Cập nhật thông tin
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="uni-card">
        <x-empty-state
            icon="bi-exclamation-circle"
            title="Chưa liên kết hồ sơ sinh viên"
            message="Tài khoản của bạn chưa được gắn với mã sinh viên. Vui lòng liên hệ Quản trị viên." />
    </div>
@endif
@endsection
