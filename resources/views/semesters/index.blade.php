@extends('layouts.app')

@section('title', 'Quản lý Học kỳ')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Quản lý học kỳ</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Quản lý Học kỳ</h4>
        <p class="text-muted small mb-0">Tạo học kỳ và mở đăng ký cho 1 học kỳ hiện tại (mở học kỳ mới sẽ tự động khóa các học kỳ khác; sinh viên chỉ thấy các môn thuộc học kỳ đang mở)</p>
    </div>
    <a href="{{ route('semesters.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Thêm học kỳ
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 140px;">Mã học kỳ</th>
                    <th>Tên học kỳ</th>
                    <th class="text-center" style="width: 200px;">Thời gian</th>
                    <th class="text-center" style="width: 110px;">Số môn học</th>
                    <th class="text-center" style="width: 110px;">Lượt ĐK</th>
                    <th class="text-center" style="width: 110px;">Bản ghi điểm</th>
                    <th class="text-center" style="width: 170px;">Đăng ký môn</th>
                    <th class="text-end" style="width: 120px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($semesters as $sem)
                    <tr>
                        <td><span class="code-badge">{{ $sem->code }}</span></td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $sem->name }}</div>
                            @if(preg_match('/^HK([1-8])$/', $sem->code, $m))
                                @php
                                    $hkNum = (int) $m[1];
                                    $studyYear = intdiv($hkNum - 1, 2) + 1;
                                    $cohortYear = (int) now()->year - ($studyYear - 1);
                                @endphp
                                <div class="small text-muted">
                                    <i class="bi bi-mortarboard text-primary me-1"></i>Dành cho SV Năm {{ $studyYear }} (Khóa {{ $cohortYear }} - {{ $cohortYear + 4 }})
                                </div>
                            @endif
                        </td>
                        <td class="text-center small">
                            {{ $sem->start_date?->format('d/m/Y') ?? '?' }} đến {{ $sem->end_date?->format('d/m/Y') ?? '?' }}
                        </td>
                        <td class="text-center">
                            <a href="{{ route('subjects.index', ['semester' => $sem->code]) }}"
                               class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle text-decoration-none px-3 py-1"
                               title="Xem danh sách môn học của {{ $sem->code }}">
                                {{ $sem->subjects_count }} môn
                            </a>
                        </td>
                        <td class="text-center">{{ $sem->course_registrations_count }}</td>
                        <td class="text-center">{{ $sem->grades_count }}</td>
                        <td class="text-center">
                            <form action="{{ route('semesters.toggle', $sem) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                @if($sem->is_registration_open)
                                    <button type="submit" class="btn btn-sm btn-success" title="Bấm để khóa">
                                        <i class="bi bi-unlock-fill me-1"></i> Đang mở
                                    </button>
                                @else
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Bấm để mở">
                                        <i class="bi bi-lock-fill me-1"></i> Đã khóa
                                    </button>
                                @endif
                            </form>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('semesters.edit', $sem) }}" class="btn btn-sm btn-light border me-1" title="Chỉnh sửa">
                                <i class="bi bi-pencil-square text-primary"></i>
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-light border text-danger btn-delete-confirm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmDeleteModal"
                                    data-action="{{ route('semesters.destroy', $sem) }}"
                                    data-name="học kỳ {{ $sem->code }}">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state
                                icon="bi-calendar-range"
                                title="Chưa có học kỳ"
                                message="Hãy tạo học kỳ để sinh viên có thể đăng ký môn học."
                                :actionUrl="route('semesters.create')"
                                actionText="Thêm học kỳ" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($semesters->hasPages())
        <div class="p-3 border-top bg-light">
            {{ $semesters->links() }}
        </div>
    @endif
</div>
@endsection
