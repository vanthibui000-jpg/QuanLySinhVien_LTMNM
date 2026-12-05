@extends('layouts.app')
@section('title', 'Thông báo lớp')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('lecturer.announcements') }}">Thông báo lớp</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $section->code }}</li>
@endsection

@section('content')
    @include('course-sections.heading', ['heading' => 'Thông báo lớp'])
    <div class="row g-4">
        <section class="col-lg-5">
            <form method="POST" action="{{ route('lecturer.announcements.store', $section) }}" class="uni-card p-3">
                @csrf
                <h2 class="h6">Soạn thông báo</h2>
                <p class="small text-muted">Gửi cho {{ $section->approved_registrations_count }} sinh viên đã duyệt trong lớp.</p>
                <label class="form-label" for="notice-title">Tiêu đề</label>
                <input class="form-control mb-3" id="notice-title" name="title" maxlength="255" required value="{{ old('title') }}">
                <label class="form-label" for="notice-content">Nội dung</label>
                <textarea class="form-control mb-3" id="notice-content" name="content" rows="5" maxlength="10000" required>{{ old('content') }}</textarea>
                <button class="btn btn-primary" type="submit">Gửi thông báo</button>
            </form>
        </section>
        <section class="col-lg-7">
            <div class="uni-card">
                <div class="uni-card-header"><h2 class="h6 mb-0">Thông báo đã gửi</h2></div>
                <ul class="list-group list-group-flush px-3">
                    @forelse($notices as $notice)
                        <li class="list-group-item px-0 py-3">
                            <h3 class="h6 mb-1">{{ $notice->title }}</h3>
                            <p class="small text-muted mb-2">{{ $notice->author?->name }} · {{ $notice->created_at->format('d/m/Y H:i') }}</p>
                            <p class="lecturer-notice-body mb-0">{{ $notice->content }}</p>
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-muted">Lớp này chưa có thông báo.</li>
                    @endforelse
                </ul>
                @if($notices->hasPages())<div class="p-3">{{ $notices->links() }}</div>@endif
            </div>
        </section>
    </div>
@endsection
