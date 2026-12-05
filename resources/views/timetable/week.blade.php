@php
    $weekEnd = $week->addDays(6);
    $lessonCount = $days->sum(fn ($day) => $day['lessons']->count());
    $shifts = \App\Support\WeeklyTimetable::SHIFTS;
@endphp

<section class="uni-card weekly-calendar" aria-labelledby="weekly-calendar-title">
    <div class="weekly-toolbar">
        <div>
            <h2 id="weekly-calendar-title" class="h6 mb-1">
                {{ $week->format($week->year === $weekEnd->year ? 'd/m' : 'd/m/Y') }} – {{ $weekEnd->format('d/m/Y') }}
            </h2>
            <p class="small text-muted mb-0">{{ $lessonCount }} buổi trong tuần</p>
        </div>
        <div class="weekly-tools">
            <form method="GET" action="{{ route($calendarRoute) }}" class="weekly-picker">
                @foreach($weekFilters as $field => $value)
                    <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                @endforeach
                <div class="weekly-date-field">
                    <label class="visually-hidden" for="weekly-calendar-date">Chọn ngày trong tuần</label>
                    <input id="weekly-calendar-date" class="form-control form-control-sm" name="week" type="date" value="{{ $selectedDate->toDateString() }}" required>
                    <button id="weekly-calendar-picker" type="button" class="btn btn-sm btn-light border weekly-date-trigger" hidden>
                        <span class="visually-hidden">Chọn ngày</span>
                        <span data-weekly-date-label>{{ $selectedDate->format('d/m/Y') }}</span>
                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                    </button>
                </div>
                <button type="submit" class="btn btn-sm btn-outline-primary">Xem</button>
            </form>
            <nav class="weekly-controls" aria-label="Chuyển tuần">
                <a class="btn btn-sm btn-light border" aria-label="Tuần trước" title="Tuần trước"
                   href="{{ route($calendarRoute, $weekFilters + ['week' => $selectedDate->subWeek()->toDateString()]) }}">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </a>
                <a class="btn btn-sm btn-light border" href="{{ route($calendarRoute, $weekFilters + ['week' => today()->toDateString()]) }}">Tuần này</a>
                <a class="btn btn-sm btn-light border" aria-label="Tuần sau" title="Tuần sau"
                   href="{{ route($calendarRoute, $weekFilters + ['week' => $selectedDate->addWeek()->toDateString()]) }}">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </a>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="window.print()">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i>In lịch
                </button>
            </nav>
        </div>
    </div>

    @if($lessonCount === 0)
        <p class="weekly-empty mb-0">{{ $emptyMessage }}</p>
    @endif

    <div class="weekly-grid-wrap" role="region" aria-label="Lưới lịch tuần" tabindex="0">
        <table class="weekly-grid">
            <caption class="visually-hidden">Lịch theo ngày và ca học trong tuần</caption>
            <colgroup>
                <col class="weekly-shift-column">
                <col span="7">
            </colgroup>
            <thead>
                <tr>
                    <th scope="col" class="weekly-shift-title">Ca học</th>
                    @foreach($days as $day)
                        <th scope="col" @class(['weekly-today' => $day['date']->isToday()])>
                            <span>{{ $day['label'] }}</span>
                            <time datetime="{{ $day['date']->toDateString() }}" @if($day['date']->isToday()) aria-current="date" @endif>{{ $day['date']->format('d/m') }}</time>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($shifts as $shiftKey => [$label, $first, $last])
                    <tr>
                        <th scope="row" class="weekly-shift">
                            <span>{{ $label }}</span>
                            <small>{{ $first }}–{{ $last }}</small>
                        </th>
                        @foreach($days as $day)
                            <td @class(['weekly-today' => $day['date']->isToday()])>
                                @foreach($day['shifts'][$shiftKey] as $lesson)
                                    @include('timetable.lesson', ['lessonDate' => $day['date']])
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="weekly-agenda" aria-label="Lịch tuần theo ngày">
        @foreach($days->filter(fn ($day) => $day['lessons']->isNotEmpty()) as $day)
            <section class="weekly-agenda-day">
                <h3 class="h6 mb-0">
                    {{ $day['label'] }} · <time datetime="{{ $day['date']->toDateString() }}" @if($day['date']->isToday()) aria-current="date" @endif>{{ $day['date']->format('d/m') }}</time>
                    @if($day['date']->isToday())<small class="text-primary ms-2">Hôm nay</small>@endif
                </h3>
                @foreach($day['lessons'] as $lesson)
                    @include('timetable.lesson', ['lessonDate' => $day['date']])
                @endforeach
            </section>
        @endforeach
    </div>
</section>

@push('scripts')
    <script>
        (() => {
            const input = document.getElementById('weekly-calendar-date');
            const trigger = document.getElementById('weekly-calendar-picker');
            if (typeof input?.showPicker !== 'function' || !trigger) return;

            const label = trigger.querySelector('[data-weekly-date-label]');
            let lastDate = input.value;
            input.classList.add('weekly-native-date');
            input.tabIndex = -1;
            input.setAttribute('aria-hidden', 'true');
            trigger.hidden = false;

            trigger.addEventListener('click', () => {
                try {
                    input.showPicker();
                } catch {
                    trigger.hidden = true;
                    input.classList.remove('weekly-native-date');
                    input.removeAttribute('tabindex');
                    input.removeAttribute('aria-hidden');
                    input.focus();
                }
            });

            input.addEventListener('change', () => {
                if (!input.value) input.value = lastDate;
                lastDate = input.value;
                label.textContent = lastDate.split('-').reverse().join('/');
            });
        })();
    </script>
@endpush
