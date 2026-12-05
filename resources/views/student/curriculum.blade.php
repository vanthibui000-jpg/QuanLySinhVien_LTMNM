@extends('layouts.app')

@section('title', 'Chương trình khung')

@section('breadcrumb')
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Chương trình khung</li>
@endsection

@section('content')
    <h1 class="h4 fw-bold mb-3">Chương trình khung</h1>

    @if($semesters->isEmpty())
        <div class="uni-card p-4 text-muted">Chưa có chương trình khung cho hồ sơ sinh viên này.</div>
    @else
        <div class="uni-card p-3 p-md-4 mb-4">
            <h2 class="h6 mb-3">Tiến độ ngành Công nghệ thông tin</h2>
            <dl class="row g-3 mb-0">
                <div class="col-12 col-sm-4">
                    <dt class="small text-muted">Tổng tín chỉ đạt</dt>
                    <dd class="h5 fw-bold mb-0">{{ $required->sum('degree_earned') + $electives->sum('degree_earned') }} / {{ $required->sum('degree_required') + $electives->sum('degree_required') }} TC</dd>
                </div>
                <div class="col-6 col-sm-4">
                    <dt class="small text-muted">Tín chỉ bắt buộc</dt>
                    <dd class="h5 fw-bold mb-0">{{ $required->sum('degree_earned') }} / {{ $required->sum('degree_required') }} TC</dd>
                </div>
                <div class="col-6 col-sm-4">
                    <dt class="small text-muted">Tín chỉ tự chọn</dt>
                    <dd class="h5 fw-bold mb-0">{{ $electives->sum('degree_earned') }} / {{ $electives->sum('degree_required') }} TC</dd>
                </div>
            </dl>
        </div>

        <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Chọn học kỳ trong chương trình khung">
            @foreach($semesters->keys() as $semester)
                <a href="{{ route('student.curriculum.index', ['semester' => $semester]) }}"
                   class="btn {{ $selectedSemester === $semester ? 'btn-primary' : 'btn-light border' }} text-nowrap"
                   @if($selectedSemester === $semester) aria-current="page" @endif>
                    Học kỳ {{ $semester }}
                </a>
            @endforeach
        </nav>

        <section class="uni-card overflow-hidden" aria-labelledby="curriculum-semester">
            <div class="uni-card-header d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                <h2 id="curriculum-semester" class="h6 fw-bold mb-0">Học kỳ {{ $selectedSemester }}</h2>
                <span class="small text-muted">{{ $groups->sum('degree_earned') }} / {{ $groups->sum('degree_required') }} TC đạt</span>
            </div>
            <div class="table-responsive">
                <table class="table uni-table mb-0" aria-labelledby="curriculum-semester">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center d-none d-md-table-cell">STT</th>
                            <th scope="col" class="px-2">Học phần</th>
                            <th scope="col" class="text-center px-2"><abbr title="Tín chỉ">TC</abbr></th>
                            <th scope="col" class="text-center d-none d-md-table-cell">Tiết LT</th>
                            <th scope="col" class="text-center d-none d-md-table-cell">Tiết TH</th>
                            <th scope="col" class="text-center px-2">Kết quả</th>
                        </tr>
                    </thead>
                    @foreach($groups as $requirement)
                        @php($group = $requirement['elective_group'])
                        <tbody>
                            <tr class="table-light">
                                <th scope="rowgroup" colspan="6" class="px-2">
                                    @if($group)
                                        Tự chọn · Nhóm {{ $group->number }}
                                        <span class="fw-normal text-muted">· Đạt {{ $requirement['group_earned'] }} / {{ $group->required_credits }} TC</span>
                                        @unless($group->counts_toward_degree)
                                            <span class="fw-normal text-muted">· Tính riêng</span>
                                        @endunless
                                    @else
                                        Học phần bắt buộc
                                    @endif
                                </th>
                            </tr>
                            @foreach($requirement['entries'] as $entry)
                                @php($score = $bestScores->get($entry->subject_id))
                                <tr>
                                    <td class="text-center d-none d-md-table-cell">{{ $entry->position }}</td>
                                    <td class="px-2">
                                        <div class="fw-semibold">{{ rtrim($entry->subject->name, ' *') }}</div>
                                        <span class="code-badge">{{ $entry->subject->subject_code }}</span>
                                        @unless($entry->counts_toward_degree || $group)
                                            <small class="text-muted">Tính riêng</small>
                                        @endunless
                                        <div class="d-md-none small text-muted mt-1">LT {{ $entry->subject->theory_hours }} · TH {{ $entry->subject->practice_hours }}</div>
                                    </td>
                                    <td class="text-center px-2">{{ $entry->subject->credits }}</td>
                                    <td class="text-center d-none d-md-table-cell">{{ $entry->subject->theory_hours }}</td>
                                    <td class="text-center d-none d-md-table-cell">{{ $entry->subject->practice_hours }}</td>
                                    <td class="text-center px-2">
                                        @if($score === null)
                                            <span class="small text-muted">Chưa có kết quả</span>
                                        @else
                                            <x-status-badge :status="$score >= \App\Models\Grade::PASS_SCORE ? 'passed' : 'failed'" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
        </section>
    @endif
@endsection
