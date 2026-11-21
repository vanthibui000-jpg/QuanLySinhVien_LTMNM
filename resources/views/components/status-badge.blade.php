@props(['status'])

@php
    $config = match ($status) {
        'approved' => ['class' => 'status-approved', 'icon' => 'bi-check-circle-fill', 'text' => 'Đã duyệt'],
        'pending'  => ['class' => 'status-pending',  'icon' => 'bi-clock-fill',        'text' => 'Chờ duyệt'],
        'present'  => ['class' => 'status-present',  'icon' => 'bi-check-circle-fill', 'text' => 'Có mặt'],
        'late'     => ['class' => 'status-late',     'icon' => 'bi-clock-fill',        'text' => 'Đi muộn'],
        'absent'   => ['class' => 'status-absent',   'icon' => 'bi-x-circle-fill',     'text' => 'Vắng mặt'],
        'passed'   => ['class' => 'status-approved', 'icon' => 'bi-check-circle-fill', 'text' => 'Đạt'],
        'failed'   => ['class' => 'status-absent',   'icon' => 'bi-x-circle-fill',     'text' => 'Không đạt'],
        'missing'  => ['class' => 'status-pending',  'icon' => 'bi-hourglass-split',   'text' => 'Chưa đủ điểm'],
        default    => ['class' => 'bg-light text-secondary border', 'icon' => 'bi-info-circle', 'text' => $status],
    };
@endphp

<span class="status-badge {{ $config['class'] }}">
    <i class="bi {{ $config['icon'] }}"></i> {{ $config['text'] }}
</span>
