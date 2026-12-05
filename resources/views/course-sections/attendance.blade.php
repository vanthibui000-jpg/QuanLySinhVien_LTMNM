@extends('layouts.app')
@section('title', 'Điểm danh lớp học phần')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ $admin ? route('course-sections.index') : route('lecturer.dashboard') }}">Lớp học phần</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $section->code }} · Điểm danh</li>
@endsection
@section('content')
    @include('course-sections.heading', ['heading' => 'Danh sách lớp và điểm danh'])

    <form method="GET" action="{{ route('section-attendance.show', $section) }}" class="uni-card p-3 mb-4">
        <div class="d-flex align-items-end flex-wrap gap-3">
            <div>
                <label class="form-label" for="attendance-date">Ngày học</label>
                <input class="form-control" type="date" id="attendance-date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" required>
            </div>
            <button class="btn btn-outline-primary" type="submit">Xem buổi học</button>
        </div>
        @if($sessions->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 align-items-center mt-3 small">
                <span class="text-muted">Buổi đã điểm danh</span>
                @foreach($sessions as $session)
                    <a href="{{ route('section-attendance.show', [$section, 'date' => $session->date->toDateString()]) }}"
                       class="btn btn-sm {{ $session->date->toDateString() === $date ? 'btn-primary' : 'btn-light border' }}">{{ $session->date->format('d/m/Y') }}</a>
                @endforeach
            </div>
        @endif
    </form>

    @php
        $chosenDate = \Illuminate\Support\Carbon::parse($date);
        $isClassDay = $chosenDate->dayOfWeekIso + 1 === $section->day_of_week
            && (!$section->semester->start_date || $chosenDate->gte($section->semester->start_date))
            && (!$section->semester->end_date || $chosenDate->lte($section->semester->end_date));
        $editable = $isClassDay && $chosenDate->lte(today())
            && ($admin || ($section->grade_status === 'draft' && $chosenDate->gte(today()->subDays($editDays))));
    @endphp
    @unless($isClassDay && $chosenDate->lte(today()))
        <p class="small text-muted">Chọn ngày học đã diễn ra theo lịch của lớp để ghi điểm danh.</p>
    @endunless
    <form method="POST" action="{{ route('section-attendance.update', $section) }}" class="uni-card overflow-hidden">
        @csrf @method('PUT')
        <input type="hidden" name="date" value="{{ $date }}">
        <input type="hidden" name="page" value="{{ $page }}">
        <div class="uni-card-header d-flex flex-wrap gap-2">
            <h2 class="h6 fw-bold mb-0">Danh sách đã duyệt</h2>
            <span class="small text-muted">Giảng viên có {{ $editDays }} ngày sau buổi học để lưu hoặc sửa.</span>
        </div>
        <div class="table-responsive">
            <table class="table uni-table section-attendance-table" role="table">
                <thead><tr><th scope="col">Sinh viên</th><th scope="col">Lớp hành chính</th><th scope="col">Điểm danh</th><th scope="col">Cảnh báo chuyên cần</th></tr></thead>
                <tbody>
                    @forelse($registrations as $registration)
                        @php($selected = old('attendances.'.$registration->id, $existing[$registration->id] ?? ''))
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $registration->student->user->name }}</div>
                                <span class="code-badge">{{ $registration->student->student_code }}</span>
                            </td>
                            <td><span class="d-sm-none">Lớp hành chính </span>{{ $registration->student->classroom?->class_code }}</td>
                            <td>
                                @if($editable)
                                    <select name="attendances[{{ $registration->id }}]" class="form-select form-select-sm" aria-label="Điểm danh {{ $registration->student->user->name }}" required>
                                        <option value="">Chọn trạng thái</option>
                                        @foreach(['present' => 'Có mặt', 'late' => 'Đi muộn', 'absent' => 'Vắng'] as $value => $label)
                                            <option value="{{ $value }}" @selected($selected === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @elseif($selected)
                                    <x-status-badge :status="$selected" />
                                @else
                                    <span class="text-muted">Chưa ghi nhận</span>
                                @endif
                            </td>
                            <td>
                                @if($warning = $warnings->get($registration->student_id))
                                    <span class="badge bg-warning-subtle text-warning-emphasis">Vắng {{ $warning->absent }}/{{ $warning->total }} buổi · {{ $warning->rate }}%</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-4 text-center text-muted">Chưa có sinh viên được duyệt vào lớp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($registrations->isNotEmpty() && $editable)
            <div class="p-3 border-top">
                @if($admin)
                    <label class="form-label" for="attendance-reason">Lý do ghi hoặc điều chỉnh điểm danh</label>
                    <textarea class="form-control mb-3" id="attendance-reason" name="reason" rows="2" maxlength="1000" required>{{ old('reason') }}</textarea>
                @endif
                <button class="btn btn-primary" type="submit">Lưu điểm danh</button>
            </div>
        @endif
    </form>
    @if($registrations->hasPages())<div class="mt-3">{{ $registrations->links() }}</div>@endif

    @if($admin)
    <section class="uni-card p-3 mt-4">
        <h2 class="h6 fw-bold">Thông báo lớp</h2>
        <ul class="list-group list-group-flush mt-2">
            @forelse($notices as $notice)
                <li class="list-group-item px-0">
                    <strong>{{ $notice->title }}</strong> <small class="text-muted">{{ $notice->created_at->format('d/m/Y H:i') }}</small>
                    <p class="small mb-0">{{ $notice->content }}</p>
                </li>
            @empty
                <li class="list-group-item px-0 text-muted">Chưa có thông báo lớp.</li>
            @endforelse
        </ul>
    </section>
    @endif
@endsection
