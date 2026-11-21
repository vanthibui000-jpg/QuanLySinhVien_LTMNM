@props([
    'icon' => 'bi-inbox',
    'title' => 'Chưa có dữ liệu',
    'message' => 'Hiện chưa có bản ghi nào trong danh sách này.',
    'actionUrl' => null,
    'actionText' => null,
])

<div class="empty-state">
    <div class="empty-state-icon">
        <i class="bi {{ $icon }}"></i>
    </div>
    <h6 class="fw-bold text-dark mb-1">{{ $title }}</h6>
    <p class="small mb-3">{{ $message }}</p>
    @if($actionUrl && $actionText)
        <a href="{{ $actionUrl }}" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i> {{ $actionText }}
        </a>
    @endif
</div>
