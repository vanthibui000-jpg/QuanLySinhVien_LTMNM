@extends('layouts.app')
@section('title', 'Bảng điểm lớp học phần')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ $admin ? route('course-sections.index') : route('lecturer.dashboard') }}">Lớp học phần</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $section->code }} · Bảng điểm</li>
@endsection
@section('content')
    @include('course-sections.heading', ['heading' => 'Bảng điểm lớp học phần'])
    @php($editable = !$admin && $section->grade_status === 'draft')

    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <span class="badge bg-primary-subtle text-primary-emphasis">{{ \App\Models\CourseSection::GRADE_LABELS[$section->grade_status] }}</span>
        <span class="text-muted small">Chuyên cần 10%, giữa kỳ 30%, cuối kỳ 60%.</span>
        @if($section->published_at)
            <small class="text-muted">Công bố {{ $section->published_at->format('d/m/Y H:i') }}</small>
        @endif
        @if($admin && $section->grade_status === 'published')
            <a class="btn btn-sm btn-outline-success" href="{{ route('grades.export', ['course_section_id' => $section->id]) }}">Xuất Excel lớp</a>
        @endif
    </div>
    @if($section->return_reason)
        <p class="alert alert-warning">Lý do trả bảng điểm — {{ $section->return_reason }}</p>
    @endif
    @if($editable)
        <form id="grade-draft" method="POST" action="{{ route('lecturer.grades.save', $section) }}">@csrf @method('PUT')</form>
    @endif
    <div class="uni-card overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table uni-table section-grade-table" role="table">
                <thead>
                    <tr>
                        <th scope="col">Sinh viên</th>
                        @foreach($scores as $label)<th scope="col">{{ $label }}</th>@endforeach
                        <th scope="col">Tổng kết</th>
                        @if($section->grade_status === 'published')<th scope="col">Điều chỉnh</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($registrations as $registration)
                        @php($grade = $grades->get($registration->id))
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $registration->student->user->name }}</div>
                                <span class="code-badge">{{ $registration->student->student_code }}</span>
                            </td>
                            @foreach($scores as $field => $label)
                                <td><span class="d-sm-none d-block small text-muted mb-1">{{ $label }}</span>
                                    @if($editable)
                                        <input class="form-control form-control-sm" form="grade-draft" type="number" min="0" max="10" step="0.01"
                                               name="grades[{{ $registration->id }}][{{ $field }}]" value="{{ old('grades.'.$registration->id.'.'.$field, $grade?->$field) }}"
                                               aria-label="{{ $label }} của {{ $registration->student->user->name }}">
                                    @else
                                        {{ $grade?->$field ?? '—' }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="fw-semibold"><span class="d-sm-none fw-normal me-2">Tổng kết</span>{{ $grade?->total_score ?? '—' }}</td>
                            @if($section->grade_status === 'published')
                                <td>
                                    <details>
                                        <summary class="small text-primary">{{ $admin ? 'Xử lý điều chỉnh' : 'Yêu cầu điều chỉnh' }}</summary>
                                        @if($admin)
                                            <form method="POST" action="{{ route('section-grades.correct', [$section, $registration]) }}" class="my-2">
                                                @csrf @method('PATCH')
                                                @php($openCorrections = $corrections->filter(fn ($event) => $event->details['registration_id'] === $registration->id))
                                                @if($openCorrections->isNotEmpty())
                                                    <label for="grade-request-{{ $registration->id }}" class="form-label small">Yêu cầu đang chờ</label>
                                                    <select class="form-select form-select-sm mb-2" id="grade-request-{{ $registration->id }}" name="request_id">
                                                        <option value="">Điều chỉnh của Phòng Đào tạo</option>
                                                        @foreach($openCorrections as $correction)
                                                            <option value="{{ $correction->id }}">{{ $correction->user->name }} · {{ \Illuminate\Support\Str::limit($correction->reason, 70) }}</option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                                @foreach($scores as $field => $label)
                                                    <label class="form-label small" for="{{ $field }}-{{ $registration->id }}">{{ $label }}</label>
                                                    <input class="form-control form-control-sm mb-2" type="number" min="0" max="10" step="0.01" id="{{ $field }}-{{ $registration->id }}"
                                                           name="{{ $field }}" value="{{ $grade?->$field }}">
                                                @endforeach
                                                <label class="form-label small" for="correct-reason-{{ $registration->id }}">Lý do xử lý</label>
                                                <textarea class="form-control form-control-sm mb-2" id="correct-reason-{{ $registration->id }}" name="reason" rows="2" maxlength="1000" required></textarea>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <button class="btn btn-sm btn-primary" name="action" value="correct" type="submit">Lưu điều chỉnh</button>
                                                    @if($openCorrections->isNotEmpty())
                                                        <button class="btn btn-sm btn-outline-secondary" name="action" value="decline" type="submit">Từ chối yêu cầu</button>
                                                    @endif
                                                </div>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('lecturer.grades.request-correction', [$section, $registration]) }}" class="my-2">
                                                @csrf
                                                <label class="form-label small" for="request-reason-{{ $registration->id }}">Nội dung cần điều chỉnh</label>
                                                <textarea class="form-control form-control-sm mb-2" id="request-reason-{{ $registration->id }}" name="reason" rows="2" maxlength="1000" required></textarea>
                                                <button class="btn btn-sm btn-outline-primary" type="submit">Gửi yêu cầu</button>
                                            </form>
                                        @endif
                                    </details>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $section->grade_status === 'published' ? 6 : 5 }}" class="text-center text-muted p-4">Chưa có sinh viên trong danh sách đã duyệt.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($editable && $registrations->isNotEmpty())
            <div class="p-3 border-top">
                <button class="btn btn-primary" form="grade-draft" type="submit">Lưu nháp trang này</button>
            </div>
        @endif
    </div>
    @if($registrations->hasPages())<div class="mb-3">{{ $registrations->links() }}</div>@endif

    @if($editable && $registrations->isNotEmpty())
        <form method="POST" action="{{ route('lecturer.grades.submit', $section) }}" class="d-flex flex-wrap align-items-center mb-4 gap-2">
            @csrf
            <button class="btn btn-outline-primary" type="submit">Gửi bảng điểm đã lưu</button>
            <span class="text-muted small">Điền đủ ba đầu điểm và lưu nháp trước khi gửi.</span>
        </form>
    @elseif($admin && in_array($section->grade_status, ['review', 'approved'], true))
        <div class="uni-card p-3 mb-4">
            <form method="POST" action="{{ route('section-grades.review', $section) }}">
                @csrf @method('PATCH')
                <button class="btn btn-primary" name="action" value="{{ $section->grade_status === 'review' ? 'approve' : 'publish' }}" type="submit">
                    {{ $section->grade_status === 'review' ? 'Duyệt bảng điểm' : 'Công bố cho sinh viên' }}
                </button>
            </form>
            @if($section->grade_status === 'review')
                <details class="mt-3">
                    <summary class="text-primary">Trả bảng điểm để chỉnh sửa</summary>
                    <form method="POST" action="{{ route('section-grades.review', $section) }}" class="mt-2">
                        @csrf @method('PATCH')
                        <label class="form-label" for="return-reason">Lý do trả bảng điểm</label>
                        <textarea class="form-control mb-2" id="return-reason" name="reason" rows="2" maxlength="1000" required></textarea>
                        <button class="btn btn-outline-primary" type="submit" name="action" value="return">Trả bảng điểm</button>
                    </form>
                </details>
            @endif
        </div>
    @endif

    @if($events->isNotEmpty())
        <section class="uni-card p-3">
            <h2 class="h6 fw-bold">Lịch sử bảng điểm</h2>
            <ul class="list-group list-group-flush">
                @foreach($events as $event)
                    <li class="list-group-item px-0">
                        <div class="fw-semibold">{{ \App\Models\CourseSectionEvent::LABELS[$event->action] }}</div>
                        <small class="text-muted">{{ $event->user->name }} · {{ $event->created_at->format('d/m/Y H:i') }}</small>
                        @if($event->reason)<p class="small mb-0">{{ $event->reason }}</p>@endif
                        @if($event->action === 'grade_corrected' && $admin)
                            @foreach($scores as $field => $label)
                                <span class="small me-2">{{ $label }} {{ $event->details['before'][$field] }} → {{ $event->details['after'][$field] }}</span>
                            @endforeach
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
