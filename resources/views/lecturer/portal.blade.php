@extends('layouts.app')

@php
    $heading = match ($workspace) {
        'overview' => 'Lịch dạy và lớp phụ trách',
        'schedule' => 'Lịch giảng dạy',
        'classes' => 'Danh sách lớp phụ trách',
        'attendance' => 'Điểm danh theo lớp',
        'grades' => 'Bảng điểm các lớp',
        'announcements' => 'Thông báo lớp học phần',
    };
@endphp

@section('title', $heading)
@section('breadcrumb')
    @if($workspace !== 'overview')
        <li class="breadcrumb-item"><a href="{{ route('lecturer.dashboard') }}">Cổng Giảng viên</a></li>
    @endif
    <li class="breadcrumb-item active" aria-current="page">{{ $heading }}</li>
@endsection

@section('content')
    <div @class(['d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3', 'weekly-page-header' => $workspace === 'schedule'])>
        <div>
            <h1 class="h4 fw-bold mb-1">{{ $heading }}</h1>
            @if($workspace === 'overview')
                <p class="small text-muted mb-0">{{ $lecturer->user->name }} <span class="mx-1" aria-hidden="true">·</span> {{ $lecturer->code }}</p>
            @endif
        </div>
        @if($semesters->isNotEmpty())
            <form method="GET" action="{{ url()->current() }}" @class(['d-flex align-items-end flex-wrap gap-2', 'weekly-filter' => $workspace === 'schedule'])>
                @isset($selectedDate)<input type="hidden" name="week" value="{{ $selectedDate->toDateString() }}">@endisset
                <div>
                    <label for="lecturer-semester" class="form-label small mb-1">Học kỳ</label>
                    <select id="lecturer-semester" name="semester_id" class="form-select form-select-sm">
                        <option value="">Tất cả học kỳ</option>
                        @foreach($semesters as $term)
                            <option value="{{ $term->id }}" @selected($semesterId == $term->id)>{{ $term->code }} · {{ $term->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-sm btn-outline-primary">Lọc</button>
            </form>
        @endif
    </div>

    @if($workspace === 'overview')
        @include('lecturer.overview')
    @elseif($workspace === 'schedule')
        @include('lecturer.schedule')
    @else
        @include('lecturer.sections')
    @endif
@endsection
