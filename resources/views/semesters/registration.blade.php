@extends('layouts.app')

@section('title', 'Đợt đăng ký học phần')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('semesters.index') }}">Quản lý học kỳ</a></li>
    <li class="breadcrumb-item active" aria-current="page">Đợt đăng ký {{ $semester->code }}</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Đợt đăng ký {{ $semester->code }}</h1>
        <a href="{{ route('registration-requests.index', ['semester_id' => $semester->id]) }}">Yêu cầu hỗ trợ</a>
    </div>

    <section class="uni-card p-3 mb-4">
        <h2 class="h6">Cách đăng ký</h2>
        <form action="{{ route('semester-registration.mode', $semester) }}" method="POST" class="d-flex flex-wrap gap-2 align-items-end">
            @csrf @method('PATCH')
            <div>
                <label class="form-label small" for="registration-mode">Chế độ học kỳ</label>
                <select name="registration_by_section" id="registration-mode" class="form-select">
                    <option value="0" @selected(!$semester->registration_by_section)>Luồng cũ · Mở và duyệt thủ công</option>
                    <option value="1" @selected($semester->registration_by_section)>Đăng ký lớp học phần theo đợt</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Lưu chế độ</button>
        </form>
        <p class="small text-muted mb-0 mt-2">Muốn Phòng Đào tạo xếp lớp cho học kỳ đầu, chọn đăng ký theo đợt và để lịch tự đăng ký trống.</p>
    </section>

    <section class="uni-card p-3 mb-4">
        <h2 class="h6">Lịch các đợt</h2>
        <div class="table-responsive">
            <table class="table uni-table mb-3">
                <thead><tr><th scope="col">Loại đợt</th><th scope="col">Khóa</th><th scope="col">Từ</th><th scope="col">Đến</th><th scope="col" class="text-end">Thao tác</th></tr></thead>
                <tbody>
                    @forelse($semester->registrationPeriods as $period)
                        <tr>
                            <td>{{ \App\Models\RegistrationPeriod::LABELS[$period->kind] }}</td>
                            <td>{{ $period->enrollment_year ?? 'Tất cả' }}</td>
                            <td class="text-nowrap">{{ $period->opens_at->format('H:i d/m/Y') }}</td>
                            <td class="text-nowrap">{{ $period->closes_at->format('H:i d/m/Y') }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('semester-registration.periods.destroy', [$semester, $period]) }}" onsubmit="return confirm('Xóa đợt đăng ký này?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Xóa đợt</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted text-center">Chưa có đợt tự đăng ký.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <form method="POST" action="{{ route('semester-registration.periods.store', $semester) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-sm-6 col-xl-3"><label for="period-kind" class="form-label small">Loại đợt</label>
                <select id="period-kind" name="kind" class="form-select">
                    @foreach(\App\Models\RegistrationPeriod::LABELS as $key => $label)
                        <option value="{{ $key }}" @selected(old('kind') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-xl-3"><label for="opens-at" class="form-label small">Bắt đầu</label><input name="opens_at" id="opens-at" type="datetime-local" class="form-control" value="{{ old('opens_at') }}" required></div>
            <div class="col-sm-6 col-xl-3"><label for="closes-at" class="form-label small">Kết thúc</label><input name="closes_at" id="closes-at" type="datetime-local" class="form-control" value="{{ old('closes_at') }}" required></div>
            <div class="col-sm-4 col-xl-2"><label for="cohort" class="form-label small">Năm nhập học</label><input name="enrollment_year" id="cohort" type="number" class="form-control" value="{{ old('enrollment_year') }}" placeholder="Tất cả"></div>
            <div class="col-sm-auto"><button type="submit" class="btn btn-primary text-nowrap">Thêm đợt</button></div>
        </form>
    </section>

    <section class="uni-card p-3">
        <h2 class="h6">Điều kiện theo sinh viên</h2>
        <form action="{{ route('semester-registration.edit', $semester) }}" method="GET" class="d-flex flex-wrap align-items-end gap-2 mb-3">
            <div><label class="form-label small" for="condition-student">Sinh viên</label>
                <select id="condition-student" name="student_id" class="form-select" required>
                    <option value="">Chọn sinh viên</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" @selected($studentId === $student->id)>{{ $student->student_code }} · {{ $student->user->name }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-light border" type="submit">Xem điều kiện</button>
        </form>
        @if($studentId && $students->contains('id', $studentId))
            <form action="{{ route('semester-registration.condition', $semester) }}" method="POST" class="row g-3 border-top pt-3">
                @csrf @method('PUT')
                <input type="hidden" name="student_id" value="{{ $studentId }}">
                <div class="col-md-6"><label for="hold-reason" class="form-label small">Lý do tạm khóa đăng ký</label><input id="hold-reason" name="hold_reason" class="form-control" maxlength="500" value="{{ old('hold_reason', $condition?->hold_reason) }}" placeholder="Để trống nếu đủ điều kiện đăng ký"></div>
                <div class="col-6 col-md-3"><label for="min-credit" class="form-label small">Tín chỉ tối thiểu</label><input id="min-credit" name="minimum_credits" type="number" class="form-control" min="0" value="{{ old('minimum_credits', $condition?->minimum_credits) }}"></div>
                <div class="col-6 col-md-3"><label for="max-credit" class="form-label small">Tín chỉ tối đa</label><input id="max-credit" name="maximum_credits" type="number" class="form-control" min="0" value="{{ old('maximum_credits', $condition?->maximum_credits) }}"></div>
                <div class="col-12"><label class="form-check"><input type="checkbox" class="form-check-input" name="fees_paid" value="1" @checked(old('fees_paid', $condition?->fees_paid))> Đã đối soát học phí học kỳ để sinh viên được phép rút học phần</label></div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Lưu điều kiện</button></div>
            </form>
        @endif
    </section>
@endsection
