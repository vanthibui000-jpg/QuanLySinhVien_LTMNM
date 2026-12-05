@extends('layouts.app')
@section('title', 'Danh sách sinh viên')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lecturer.classes') }}">Danh sách lớp</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $section->code }}</li>
@endsection

@section('content')
    @include('course-sections.heading', ['heading' => 'Danh sách sinh viên'])
    <div class="uni-card p-3 mb-3">
        <form method="GET" action="{{ route('lecturer.sections.roster', $section) }}" class="d-flex align-items-end flex-wrap gap-2">
            <div class="flex-grow-1">
                <label class="form-label small" for="roster-keyword">Tìm theo họ tên hoặc mã sinh viên</label>
                <input class="form-control" id="roster-keyword" name="keyword" value="{{ $keyword }}" maxlength="100" type="search">
            </div>
            <button type="submit" class="btn btn-primary">Tìm</button>
            @if($keyword !== '')<a href="{{ route('lecturer.sections.roster', $section) }}" class="btn btn-light border">Đặt lại</a>@endif
        </form>
    </div>

    <section class="uni-card overflow-hidden">
        <div class="uni-card-header">
            <h2 class="h6 mb-0">Sinh viên đã duyệt</h2>
            <span class="small text-muted">{{ $registrations->total() }} kết quả</span>
        </div>
        <div class="table-responsive">
            <table class="table uni-table">
                <thead>
                    <tr>
                        <th scope="col" style="width: 60px;">STT</th>
                        <th scope="col">Mã sinh viên</th>
                        <th scope="col">Họ và tên</th>
                        <th scope="col">Lớp hành chính</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($registrations as $registration)
                        <tr>
                            <td class="text-muted">{{ $registrations->firstItem() + $loop->index }}</td>
                            <td><span class="code-badge">{{ $registration->student->student_code }}</span></td>
                            <td class="fw-semibold">{{ $registration->student->user->name }}</td>
                            <td>{{ $registration->student->classroom?->class_code ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted p-4">Không tìm thấy sinh viên đã duyệt phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($registrations->hasPages())<div class="p-3">{{ $registrations->links() }}</div>@endif
    </section>
@endsection
