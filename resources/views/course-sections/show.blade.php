@extends('layouts.app')
@section('title', 'Đăng ký lớp học phần')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('course-sections.index') }}">Lớp học phần</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $section->code }}</li>
@endsection
@section('content')
    @include('course-sections.heading', ['heading' => 'Đăng ký lớp học phần'])
    <div class="d-flex flex-wrap gap-3 mb-3 small">
        <span><strong>{{ $registrations->where('status', 'approved')->count() }}/{{ $section->capacity }}</strong> {{ $section->semester->registration_by_section ? 'đã vào lớp' : 'đã duyệt' }}</span>
        <span><strong>{{ $registrations->where('status', 'pending')->count() }}</strong> chờ duyệt</span>
        <span>Bảng điểm <strong>{{ \App\Models\CourseSection::GRADE_LABELS[$section->grade_status] }}</strong></span>
    </div>

    @if($section->cancelled_at)
        <div class="alert alert-warning" role="status"><strong>Lớp đã bị hủy.</strong> {{ $section->cancellation_reason }}</div>
    @endif

    @if($section->grade_status === 'draft' && !$section->cancelled_at)
        <div class="uni-card p-3 mb-4">
            <form class="row g-2 align-items-end" method="POST" action="{{ route('section-enrollments.store', $section) }}">
                @csrf
                <div class="col-sm">
                    <label class="form-label" for="student_id">Thêm đăng ký cho sinh viên</label>
                    <select class="form-select" name="student_id" id="student_id" required>
                        <option value="">Chọn sinh viên</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}">{{ $student->student_code }} · {{ $student->user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-auto"><button class="btn btn-primary" type="submit">Thêm đăng ký</button></div>
            </form>
            @if($legacyRegistrations->isNotEmpty())
                <details class="mt-3">
                    <summary class="text-primary fw-semibold">Liên kết đăng ký cũ đã đối soát</summary>
                    <form class="row g-2 align-items-end mt-1" method="POST" action="{{ route('section-enrollments.link-legacy', $section) }}">
                        @csrf
                        <div class="col-lg-5">
                            <label class="form-label" for="registration_id">Đăng ký cùng môn và học kỳ</label>
                            <select class="form-select" id="registration_id" name="registration_id" required>
                                <option value="">Chọn đăng ký</option>
                                @foreach($legacyRegistrations as $legacy)
                                    <option value="{{ $legacy->id }}">{{ $legacy->student->student_code }} · {{ $legacy->display_lecturer }} · {{ $legacy->effective_schedule['summary'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg">
                            <label class="form-label" for="legacy-reason">Căn cứ đối soát</label>
                            <input class="form-control" id="legacy-reason" name="reason" maxlength="1000" required>
                        </div>
                        <div class="col-lg-auto"><button class="btn btn-outline-primary" type="submit">Liên kết</button></div>
                    </form>
                </details>
            @endif
            @if($section->semester->registration_by_section && !$section->snapshot_revision && !$section->sessions()->exists() && !$section->grades()->exists())
                <details class="mt-3">
                    <summary class="text-danger small fw-semibold">Hủy lớp học phần</summary>
                    <form class="row g-2 mt-1 align-items-end" action="{{ route('course-sections.cancel', $section) }}" method="POST" onsubmit="return confirm('Hủy lớp và thông báo cho sinh viên đã đăng ký?')">
                        @csrf @method('PATCH')
                        <div class="col-sm"><label class="form-label small" for="class-cancel-reason">Lý do thông báo cho sinh viên</label>
                            <input class="form-control" name="reason" id="class-cancel-reason" maxlength="1000" required>
                        </div>
                        <div class="col-sm-auto"><button class="btn btn-outline-danger" type="submit">Hủy lớp</button></div>
                    </form>
                </details>
            @endif
        </div>
    @endif

    <div class="uni-card overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table uni-table">
                <thead><tr><th scope="col">Sinh viên</th><th scope="col">Lớp hành chính</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
                <tbody>
                    @forelse($registrations as $registration)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $registration->student->user->name }}</div>
                                <span class="code-badge">{{ $registration->student->student_code }}</span>
                            </td>
                            <td>{{ $registration->student->classroom?->class_code }}</td>
                            <td><x-status-badge :status="$registration->status" /></td>
                            <td>
                                @if($section->grade_status === 'draft')
                                    @if($registration->status === 'pending')
                                        <form class="mb-2" method="POST" action="{{ route('section-enrollments.approve', $registration) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-primary" type="submit">Duyệt</button>
                                        </form>
                                    @endif
                                    <details>
                                        <summary class="small text-primary">Chuyển hoặc hủy đăng ký</summary>
                                        @if($otherSections->isNotEmpty())
                                            <form class="mt-2" method="POST" action="{{ route('section-enrollments.move', $registration) }}">
                                                @csrf @method('PATCH')
                                                <label class="form-label small" for="target-{{ $registration->id }}">Lớp chuyển đến</label>
                                                <select class="form-select form-select-sm mb-2" id="target-{{ $registration->id }}" name="target_id" required>
                                                    @foreach($otherSections as $other)
                                                        <option value="{{ $other->id }}">{{ $other->code }} · {{ $other->lecturer->user->name }}</option>
                                                    @endforeach
                                                </select>
                                                <label class="form-label small" for="move-reason-{{ $registration->id }}">Lý do chuyển</label>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <input class="form-control form-control-sm w-auto" id="move-reason-{{ $registration->id }}" name="reason" maxlength="1000" required>
                                                    <button class="btn btn-sm btn-outline-primary" type="submit">Chuyển lớp</button>
                                                </div>
                                            </form>
                                        @endif
                                        <form class="mt-2" method="POST" action="{{ route('section-enrollments.destroy', $registration) }}">
                                            @csrf @method('DELETE')
                                            <label class="form-label small" for="remove-reason-{{ $registration->id }}">Lý do hủy</label>
                                            <div class="d-flex flex-wrap gap-2">
                                                <input class="form-control form-control-sm w-auto" id="remove-reason-{{ $registration->id }}" name="reason" maxlength="1000" required>
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Hủy đăng ký</button>
                                            </div>
                                        </form>
                                    </details>
                                @else
                                    <span class="text-muted small">Danh sách đã khóa</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted p-4">Chưa có sinh viên đăng ký lớp này.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($events->isNotEmpty())
        <section class="uni-card p-3">
            <h2 class="h6 fw-bold mb-3">Lịch sử lớp học phần</h2>
            <ul class="list-group list-group-flush">
                @foreach($events as $event)
                    <li class="list-group-item px-0">
                        <div class="fw-semibold">{{ \App\Models\CourseSectionEvent::LABELS[$event->action] }}</div>
                        <small class="text-muted">{{ $event->user->name }} · {{ $event->created_at->format('d/m/Y H:i') }}</small>
                        @if($event->reason)<p class="small mb-0">{{ $event->reason }}</p>@endif
                    </li>
                @endforeach
            </ul>
            @if($events->hasPages())<div class="mt-3">{{ $events->links() }}</div>@endif
        </section>
    @endif
@endsection
