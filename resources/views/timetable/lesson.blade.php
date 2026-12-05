<div @class(['weekly-lesson', 'weekly-lesson-pending' => $lesson['pending'] ?? false])>
    @if($lesson['exam'] ?? false)
        <span class="badge bg-warning-subtle text-warning-emphasis mb-1">Thi cuối kỳ</span>
    @endif
    <div class="weekly-lesson-time">{{ \App\Models\Subject::timeRangeFor($lesson['start_period'], $lesson['end_period']) }}</div>
    @if(isset($lesson['section']))
        <a class="weekly-lesson-name" href="{{ route('lecturer.sections.roster', $lesson['section']) }}">{{ $lesson['title'] }}</a>
    @else
        <strong class="weekly-lesson-name">{{ $lesson['title'] }}</strong>
    @endif
    <div class="weekly-lesson-meta">
        <span>{{ $lesson['code'] }}</span>
        <span>{{ \App\Models\Subject::periodLabelFor($lesson['start_period'], $lesson['end_period']) }}@isset($lesson['credits']) · {{ $lesson['credits'] }} TC @endisset</span>
    </div>
    @if(!empty($lesson['lecturer_name']))
        <div class="weekly-lesson-foot">GV {{ $lesson['lecturer_name'] }}</div>
    @endif
    @if(!empty($lesson['room']))
        <div class="weekly-lesson-foot">{{ $lesson['room'] }}</div>
    @endif
    @if($lesson['pending'] ?? false)
        <span class="weekly-pending-label">Chờ duyệt</span>
    @endif
    @if(isset($lesson['section']) && !($lesson['exam'] ?? false) && $lessonDate->lte(today()))
        <a class="weekly-lesson-action" href="{{ route('section-attendance.show', [$lesson['section'], 'date' => $lessonDate->toDateString()]) }}"
           aria-label="Điểm danh {{ $lesson['code'] }} ngày {{ $lessonDate->format('d/m/Y') }}">Điểm danh</a>
    @endif
</div>
