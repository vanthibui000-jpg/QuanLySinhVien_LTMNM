@extends('layouts.app')
@section('title', 'Giảng viên')
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Giảng viên</li>
@endsection
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h4 fw-bold mb-0">Giảng viên</h1>
        <a href="{{ route('lecturers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Thêm giảng viên</a>
    </div>
    <div class="uni-card overflow-hidden">
        <div class="table-responsive">
            <table class="table uni-table">
                <thead><tr><th scope="col">Mã GV</th><th scope="col">Họ tên và email</th><th scope="col">Khoa</th><th scope="col">Lớp được phân công</th><th scope="col" class="text-end">Thao tác</th></tr></thead>
                <tbody>
                    @forelse($lecturers as $lecturer)
                        <tr>
                            <td><span class="code-badge">{{ $lecturer->code }}</span></td>
                            <td><div class="fw-semibold">{{ $lecturer->user->name }}</div><small class="text-muted">{{ $lecturer->user->email }}</small></td>
                            <td>{{ $lecturer->department->name }}</td>
                            <td>{{ $lecturer->course_sections_count }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('lecturers.edit', $lecturer) }}">Chỉnh sửa</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-4 text-center text-muted">Chưa có hồ sơ giảng viên.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($lecturers->hasPages())<div class="p-3">{{ $lecturers->links() }}</div>@endif
    </div>
@endsection
