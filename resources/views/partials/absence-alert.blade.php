{{-- Cảnh báo cho sinh viên: các môn đã vắng quá ngưỡng cho phép --}}
@if($absenceWarnings->isNotEmpty())
    <div class="alert alert-danger d-flex gap-3 align-items-start mb-4" role="alert">
        <i class="bi bi-exclamation-octagon-fill fs-4"></i>
        <div>
            <div class="fw-bold mb-1">Cảnh báo chuyên cần</div>
            <div class="small mb-2">
                Bạn đã vắng quá {{ \App\Models\Attendance::ABSENCE_LIMIT }}% số buổi ở các môn dưới đây và có thể không đủ điều kiện dự thi cuối kỳ:
            </div>
            <ul class="small mb-0 ps-3">
                @foreach($absenceWarnings as $w)
                    <li><strong>{{ $w->subject?->name }}</strong> ({{ $w->section?->code ?? $w->subject?->subject_code }}) — vắng {{ $w->absent }}/{{ $w->total }} buổi, {{ $w->rate }}%</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
