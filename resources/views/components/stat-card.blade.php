@props([
    'label',
    'value',
    'icon' => 'bi-bar-chart-fill',
    'variant' => 'blue',
    'subtitle' => null,
    'link' => null,
    'linkText' => null,
])

<div class="uni-stat-card">
    <div>
        <div class="text-muted small fw-semibold mb-1">{{ $label }}</div>
        <div class="fs-3 fw-bold text-dark lh-1">{{ $value }}</div>
        @if($link && $linkText)
            <a href="{{ $link }}" class="small text-decoration-none d-inline-block mt-2 fw-medium">
                {{ $linkText }} <i class="bi bi-arrow-right"></i>
            </a>
        @elseif($subtitle)
            <div class="small text-muted mt-2">{{ $subtitle }}</div>
        @endif
    </div>
    <div class="stat-icon {{ $variant }}">
        <i class="bi {{ $icon }}"></i>
    </div>
</div>
