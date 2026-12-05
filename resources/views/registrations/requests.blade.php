@extends('layouts.app')

@section('title', 'Hỗ trợ đăng ký học phần')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.registrations.index') }}">Đăng ký môn học</a></li>
    <li class="breadcrumb-item active" aria-current="page">Hỗ trợ đăng ký</li>
@endsection

@section('content')
    <h1 class="h4 fw-bold mb-3">Hỗ trợ đăng ký học phần</h1>
    <form method="GET" action="{{ route('registration-requests.index') }}" class="uni-card p-3 mb-4 d-flex flex-wrap align-items-end gap-2">
        <div><label for="request-term" class="form-label small">Học kỳ</label>
            <select class="form-select" id="request-term" name="semester_id">
                <option value="">Tất cả</option>
                @foreach($semesters as $semester)
                    <option value="{{ $semester->id }}" @selected($semesterId === $semester->id)>{{ $semester->code }} · {{ $semester->name }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="support-status" class="form-label small">Trạng thái</label>
            <select class="form-select" id="support-status" name="status">
                <option value="pending" @selected($status === 'pending')>Chờ xử lý</option>
                <option value="answered" @selected($status === 'answered')>Đã phản hồi</option>
                <option value="all" @selected($status === 'all')>Tất cả</option>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Lọc</button>
    </form>

    @if($demand->isNotEmpty())
        <details class="uni-card p-3 mb-4">
            <summary class="fw-semibold">Nhu cầu tăng chỗ hoặc mở lớp</summary>
            <ul class="list-group list-group-flush mt-2">
                @foreach($demand as $item)
                    <li class="list-group-item d-flex flex-wrap justify-content-between gap-2 px-0">
                        <span>{{ $item->subject->name }} <span class="code-badge">{{ $item->semester->code }}</span></span>
                        <span class="small text-muted">{{ $item->total }} sinh viên chờ phản hồi</span>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif

    <div class="uni-card overflow-hidden">
        <div class="table-responsive">
            <table class="table uni-table mb-0">
                <thead><tr><th scope="col">Sinh viên</th><th scope="col">Học phần</th><th scope="col">Lý do</th><th scope="col">Phản hồi</th></tr></thead>
                <tbody>
                    @forelse($records as $support)
                        <tr>
                            <td><strong>{{ $support->student->user->name }}</strong><div class="small text-muted">{{ $support->student->student_code }}</div></td>
                            <td>{{ $support->subject->name }} <div class="small text-muted">{{ $support->semester->code }} · {{ $support->subject->subject_code }}</div></td>
                            <td>{{ \App\Models\CourseRegistrationRequest::REASONS[$support->reason] }}@if($support->note)<div class="small text-muted">{{ $support->note }}</div>@endif</td>
                            <td>
                                @if($support->reviewed_at)
                                    {{ $support->response }}<div class="small text-muted">{{ $support->reviewed_at->format('H:i d/m/Y') }}</div>
                                @else
                                    <details>
                                        <summary class="fw-semibold text-primary small">Phản hồi</summary>
                                        <form action="{{ route('registration-requests.answer', $support) }}" method="POST" class="mt-2">
                                            @csrf @method('PATCH')
                                            <label for="support-response-{{ $support->id }}" class="form-label small">Hướng xử lý cho sinh viên</label>
                                            <textarea id="support-response-{{ $support->id }}" name="response" class="form-control mb-2" rows="2" maxlength="1000" required></textarea>
                                            <button class="btn btn-primary btn-sm" type="submit">Lưu phản hồi</button>
                                        </form>
                                    </details>
                                    <a class="small d-block mt-2" href="{{ route('semester-registration.edit', [$support->semester, 'student_id' => $support->student_id]) }}">Điều kiện sinh viên</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Chưa có yêu cầu phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())<div class="p-3">{{ $records->links() }}</div>@endif
    </div>
@endsection
