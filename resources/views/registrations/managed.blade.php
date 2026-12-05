@extends('layouts.app')

@section('title', 'Đăng ký học phần')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Đăng ký học phần</li>
@endsection

@section('content')
    @php
        $registrationUrl = ['semester' => $selectedSemester->code, 'mode' => $mode];
        $filterUrl = $noConflict ? ['no_conflict' => 1] : [];
        $subjectUrl = $selectedSubject ? ['subject' => $selectedSubject->id] : [];
    @endphp

    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1">Đăng ký học phần</h1>
            <p class="small text-muted mb-0">{{ $selectedSemester->name }} · {{ $credits }} tín chỉ đã đăng ký</p>
        </div>
        <div class="d-flex flex-wrap gap-3 small">
            <a href="#registration-history">Đăng ký của tôi</a>
            <a href="#yeu-cau">Yêu cầu hỗ trợ</a>
        </div>
    </div>

    <section class="uni-card overflow-hidden mb-3" aria-labelledby="registration-periods">
        <div class="p-3 d-flex flex-wrap column-gap-4 row-gap-3 align-items-end">
            @include('registrations.semester-picker')
            @if($canRegister)
                <nav aria-label="Loại đăng ký">
                    <div class="small fw-semibold mb-1">Loại đăng ký</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($modes as $key => $label)
                            <a class="btn {{ $key === $mode ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('student.registrations.index', ['semester' => $selectedSemester->code, 'mode' => $key]) }}" @if($key === $mode) aria-current="true" @endif>{{ $label }}</a>
                        @endforeach
                    </div>
                </nav>
            @endif
        </div>
        <div class="registration-period p-3 border-top">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h2 id="registration-periods" class="h6 mb-0">Đợt đăng ký</h2>
                @if($period)
                    <span class="badge bg-primary-subtle text-primary-emphasis">{{ \App\Models\RegistrationPeriod::LABELS[$period->kind] }}</span>
                @elseif($nextPeriod)
                    <span class="badge bg-warning-subtle text-warning-emphasis">Sắp mở</span>
                @else
                    <span class="badge bg-light border text-dark">Đang đóng</span>
                @endif
            </div>
            @if($period?->kind === 'standard')
                <p class="small mb-1">Bạn có thể đăng ký hoặc hủy lớp trong đợt này.</p>
            @elseif($period?->kind === 'supplement')
                <p class="small mb-1">Đợt này chỉ nhận đăng ký bổ sung.</p>
            @elseif($period?->kind === 'withdrawal')
                <p class="small mb-1">Bạn có thể rút học phần đã đăng ký sau khi Phòng Đào tạo xác nhận học phí.</p>
            @elseif($nextPeriod)
                <p class="small mb-1">Đợt tiếp theo mở lúc {{ $nextPeriod->opens_at->format('H:i d/m/Y') }}. Bạn có thể xem các lớp đã đăng ký bên dưới.</p>
            @elseif($periods->isEmpty())
                <p class="small mb-1">Học kỳ này chưa có lịch tự đăng ký cho khóa của bạn. Bạn có thể xem các lớp đã được xếp hoặc gửi yêu cầu hỗ trợ.</p>
            @else
                <p class="small mb-1">Đợt đăng ký đã kết thúc. Bạn vẫn có thể xem các lớp đã đăng ký bên dưới.</p>
            @endif
            @if($period)
                <p class="small text-muted mb-1">Từ {{ $period->opens_at->format('H:i d/m/Y') }} đến {{ $period->closes_at->format('H:i d/m/Y') }}</p>
            @endif
            @if($periods->isNotEmpty())
                <details class="small mt-2">
                    <summary class="fw-semibold">Xem lịch các đợt</summary>
                    <ul class="text-muted mb-0 mt-2">
                        @foreach($periods as $item)
                            <li>{{ \App\Models\RegistrationPeriod::LABELS[$item->kind] }} · {{ $item->opens_at->format('H:i d/m/Y') }} – {{ $item->closes_at->format('H:i d/m/Y') }}</li>
                        @endforeach
                    </ul>
                </details>
            @endif
            @if($condition?->hold_reason)
                <p class="small text-danger mt-2 mb-0">Đăng ký tạm khóa. {{ $condition->hold_reason }}</p>
            @endif
            @if($condition?->minimum_credits !== null && $credits < $condition->minimum_credits)
                <p class="small text-muted mt-2 mb-0">Kế hoạch của bạn cần tối thiểu {{ $condition->minimum_credits }} tín chỉ trong học kỳ.</p>
            @endif
        </div>
    </section>

    @if($archived->contains('end_reason', 'class_cancelled'))
        <div class="alert alert-warning" role="status">Bạn có lớp bị hủy trong học kỳ này. <a href="#registration-history" class="alert-link">Xem lớp bị hủy</a> và chọn lớp khác khi còn đợt đăng ký.</div>
    @endif

    @if($canRegister)
        <section id="registration-subjects" class="uni-card overflow-hidden mb-3 registration-panel" aria-labelledby="registration-subjects-heading">
            <div class="uni-card-header">
                <h2 id="registration-subjects-heading" class="h6 mb-0">1. Chọn môn học</h2>
                <span class="small text-muted">{{ $subjects->count() }} học phần</span>
            </div>
            @if($subjects->isNotEmpty())
                <div class="table-responsive registration-subject-list" tabindex="0" role="region" aria-labelledby="registration-subjects-heading">
                    <table class="table uni-table registration-table mb-0">
                        <thead>
                            <tr>
                                <th scope="col">STT</th>
                                <th scope="col">Mã và tên học phần</th>
                                <th scope="col" class="text-center">TC</th>
                                <th scope="col" class="d-none d-lg-table-cell">Chương trình khung</th>
                                <th scope="col" class="d-none d-lg-table-cell">Tiên quyết</th>
                                <th scope="col">Lớp</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($subjects as $subject)
                                @php
                                    $entry = $subject->curriculumEntry;
                                    $group = $entry?->electiveGroup;
                                    $prerequisites = $subject->prerequisites->pluck('name')->implode(', ');
                                    $isSelected = $selectedSubject->id === $subject->id;
                                @endphp
                                <tr @class(['registration-row-selected' => $isSelected]) @if($isSelected) id="registration-selected-subject" @endif>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="code-badge">{{ $subject->subject_code }}</span>
                                        <a class="registration-selection d-block fw-semibold" href="{{ route('student.registrations.index', $registrationUrl + $filterUrl + ['subject' => $subject->id]) }}#registration-classes" @if($isSelected) aria-current="true" @endif>{{ $subject->name }}</a>
                                        @if($entry || $prerequisites)
                                            <div class="d-lg-none small text-muted mt-1">
                                                @if($entry)
                                                    <div>HK {{ $entry->semester_number }} · {{ $group ? 'Tự chọn – nhóm '.$group->number : 'Bắt buộc' }}</div>
                                                @endif
                                                @if($prerequisites)
                                                    <div>Tiên quyết: {{ $prerequisites }}</div>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $subject->credits }}</td>
                                    <td class="d-none d-lg-table-cell">
                                        @if($entry)
                                            <div>HK {{ $entry->semester_number }} · {{ $group ? 'Tự chọn' : 'Bắt buộc' }}</div>
                                            @if($group)
                                                <div class="small text-muted">Nhóm {{ $group->number }} · {{ $group->required_credits }} TC cần tích lũy</div>
                                            @endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="d-none d-lg-table-cell small">{{ $prerequisites ?: '—' }}</td>
                                    <td class="small">{{ $subject->published_sections_count ?: 'Chưa mở' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted small p-3 mb-0">Chưa có học phần thuộc mục {{ mb_strtolower($modes[$mode]) }} trong học kỳ này.</p>
            @endif
        </section>

        @if($selectedSubject)
            <section id="registration-classes" class="uni-card overflow-hidden mb-3 registration-panel" aria-labelledby="registration-classes-heading">
                <div class="uni-card-header">
                    <div>
                        <h2 id="registration-classes-heading" class="h6 mb-1">2. Chọn lớp học phần</h2>
                        <div class="small text-muted">{{ $selectedSubject->name }} · {{ $selectedSubject->subject_code }}</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        @if($sections->isNotEmpty())
                            <form class="d-flex flex-wrap align-items-center gap-2" method="GET" action="{{ route('student.registrations.index') }}#registration-classes">
                                @foreach($registrationUrl + $subjectUrl as $name => $value)
                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @endforeach
                                <div class="form-check small mb-0">
                                    <input id="registration-no-conflict" class="form-check-input" type="checkbox" name="no_conflict" value="1" @checked($noConflict)>
                                    <label class="form-check-label" for="registration-no-conflict">Chỉ hiện lớp không trùng lịch</label>
                                </div>
                                <button class="btn btn-outline-primary btn-sm" type="submit">Lọc</button>
                            </form>
                        @endif
                        <a class="small" href="#registration-selected-subject">Đổi môn</a>
                    </div>
                </div>

                @if($sections->isEmpty())
                    <div class="p-3 small">
                        <p class="text-muted mb-1">Học phần này chưa có lớp được công bố trong học kỳ.</p>
                        <a href="{{ route('student.registrations.index', $registrationUrl + $subjectUrl + ['request_subject' => $selectedSubject->id, 'request_reason' => 'not_offered']) }}#yeu-cau">Gửi nhu cầu mở lớp</a>
                    </div>
                @elseif($choices->isEmpty())
                    <div class="p-3 small">
                        <p class="text-muted mb-1">Các lớp của học phần này đều trùng lịch với lớp bạn đã đăng ký.</p>
                        <a href="{{ route('student.registrations.index', $registrationUrl + $subjectUrl) }}#registration-classes">Xem tất cả lớp</a>
                        <a class="ms-3" href="{{ route('student.registrations.index', $registrationUrl + $subjectUrl + $filterUrl + ['request_subject' => $selectedSubject->id, 'request_reason' => 'conflict']) }}#yeu-cau">Gửi yêu cầu hỗ trợ</a>
                    </div>
                @else
                    @php
                        $hasAvailableClass = $choices->contains(fn ($choice) => $choice['state'] === null);
                    @endphp
                    <div class="table-responsive" tabindex="0" role="region" aria-labelledby="registration-classes-heading">
                        <table class="table uni-table registration-table mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">STT</th>
                                    <th scope="col">Mã lớp và lịch học</th>
                                    <th scope="col" class="text-center">Đã đăng ký / Sĩ số</th>
                                    <th scope="col">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($choices as $choice)
                                    @php
                                        $section = $choice['section'];
                                        $isSelected = $selectedChoice && $selectedChoice['section']->id === $section->id;
                                    @endphp
                                    <tr @class(['registration-row-selected' => $isSelected])>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <a class="registration-selection fw-semibold" href="{{ route('student.registrations.index', $registrationUrl + $subjectUrl + $filterUrl + ['section' => $section->id]) }}#registration-detail" @if($isSelected) aria-current="true" @endif>{{ $section->code }}</a>
                                            <div class="small text-muted">{{ $section->schedule_label }}</div>
                                        </td>
                                        <td class="text-center text-nowrap">{{ $section->approved_registrations_count }}/{{ $section->capacity }}</td>
                                        <td class="small">
                                            @if($choice['state'] === null)
                                                <span class="text-success fw-semibold">Còn {{ $section->capacity - $section->approved_registrations_count }} chỗ</span>
                                            @else
                                                <div class="fw-semibold">{{ $choice['state'] }}</div>
                                                @if($choice['state'] === 'Đủ sĩ số')
                                                    @if($hasAvailableClass)
                                                        <span class="text-muted">Chọn lớp còn chỗ của môn này.</span>
                                                    @else
                                                        <a href="{{ route('student.registrations.index', $registrationUrl + $subjectUrl + $filterUrl + ['request_subject' => $selectedSubject->id, 'request_reason' => 'full']) }}#yeu-cau">Gửi nhu cầu</a>
                                                    @endif
                                                @elseif($choice['conflict'])
                                                    <a href="{{ route('student.registrations.index', $registrationUrl + $subjectUrl + $filterUrl + ['request_subject' => $selectedSubject->id, 'request_reason' => 'conflict']) }}#yeu-cau">Gửi yêu cầu hỗ trợ</a>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @if($choices->isNotEmpty())
                <section id="registration-detail" class="uni-card mb-3 registration-panel" aria-labelledby="registration-detail-heading">
                    <div class="uni-card-header">
                        <h2 id="registration-detail-heading" class="h6 mb-0">3. Chi tiết lớp học phần</h2>
                    </div>
                    @if($selectedChoice)
                        @php
                            $section = $selectedChoice['section'];
                        @endphp
                        <div class="p-3">
                            <div class="fw-semibold mb-3">{{ $selectedSubject->name }} <span class="code-badge">{{ $section->code }}</span></div>
                            <dl class="registration-detail-grid small mb-3">
                                <div><dt>Lịch học</dt><dd>{{ $section->schedule_label }}</dd></div>
                                <div><dt>Giảng viên</dt><dd>{{ $section->lecturer->user->name }}</dd></div>
                                <div><dt>Số chỗ còn lại</dt><dd>{{ max(0, $section->capacity - $section->approved_registrations_count) }}/{{ $section->capacity }}</dd></div>
                                @if($section->teaching_starts_on || $section->teaching_ends_on)
                                    <div>
                                        <dt>Thời gian học</dt>
                                        <dd>
                                            @if($section->teaching_starts_on) Từ {{ $section->teaching_starts_on->format('d/m/Y') }} @endif
                                            @if($section->teaching_ends_on) đến {{ $section->teaching_ends_on->format('d/m/Y') }} @endif
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                            @if($selectedChoice['state'] === null)
                                <form method="POST" action="{{ route('student.sections.enroll', $section) }}">
                                    @csrf
                                    <button class="btn btn-primary" type="submit">Đăng ký lớp {{ $section->code }}</button>
                                </form>
                            @else
                                <p class="small fw-semibold mb-0">{{ $selectedChoice['state'] }}. Lớp này chưa thể đăng ký.</p>
                            @endif
                        </div>
                    @else
                        <p class="small text-muted p-3 mb-0">Chọn mã lớp để xem lịch, giảng viên và xác nhận đăng ký.</p>
                    @endif
                </section>
            @endif
        @endif
    @endif

    <section id="registration-history" class="uni-card overflow-hidden mb-3 registration-panel" aria-labelledby="registration-history-heading">
        <div class="uni-card-header">
            <h2 id="registration-history-heading" class="h6 mb-0">Lớp học phần đã đăng ký</h2>
            <span class="small text-muted">{{ $registrations->count() }} lớp · {{ $credits }} tín chỉ</span>
        </div>
        @if($registrations->isEmpty() && $archived->isEmpty())
            <p class="small text-muted p-3 mb-0">Bạn chưa có đăng ký trong học kỳ này.</p>
        @else
            <div class="table-responsive" tabindex="0" role="region" aria-labelledby="registration-history-heading">
                <table class="table uni-table registration-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">STT</th>
                            <th scope="col">Lớp và học phần</th>
                            <th scope="col" class="text-center">TC</th>
                            <th scope="col" class="d-none d-md-table-cell">Ngày đăng ký</th>
                            <th scope="col">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($registrations->concat($archived) as $record)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    @if($record->courseSection)
                                        <span class="code-badge">{{ $record->courseSection->code }}</span>
                                    @endif
                                    <div class="fw-semibold">{{ $record->subject->name }}</div>
                                    @unless($record->trashed())
                                        <div class="small text-muted">{{ $record->effective_schedule['summary'] }}</div>
                                    @endunless
                                </td>
                                <td class="text-center">{{ $record->subject->credits }}</td>
                                <td class="d-none d-md-table-cell text-nowrap small">{{ $record->created_at?->format('d/m/Y') ?? '—' }}</td>
                                <td>
                                    @if($record->trashed())
                                        <span class="small fw-semibold">{{ \App\Models\CourseRegistration::END_LABELS[$record->end_reason] ?? 'Đã kết thúc' }}</span>
                                        @if($record->end_reason === 'class_cancelled')
                                            <div class="small text-muted">{{ $record->courseSection?->cancellation_reason }}</div>
                                        @endif
                                    @else
                                        <x-status-badge :status="$record->status === 'approved' ? 'Đã đăng ký' : 'pending'" />
                                        @if($record->courseSection?->grade_status === 'draft' && $record->courseSection->snapshot_revision === null && ($period?->kind === 'standard' || ($period?->kind === 'withdrawal' && $record->status === 'approved')))
                                            <form method="POST" action="{{ route('student.sections.withdraw', $record) }}" class="mt-2">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-outline-danger btn-sm" type="submit">{{ $period->kind === 'withdrawal' ? 'Rút học phần' : 'Hủy đăng ký' }}</button>
                                            </form>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="uni-card p-3" id="yeu-cau" aria-labelledby="registration-support">
        <h2 id="registration-support" class="h6">Yêu cầu hỗ trợ</h2>
        <p class="small text-muted">Phòng Đào tạo phản hồi tại đây. Yêu cầu sẽ không giữ chỗ trong lớp.</p>
        <form action="{{ route('student.registrations.support', $selectedSemester) }}" method="POST" class="row g-2 align-items-end mb-3">
            @csrf
            <div class="col-md-5">
                <label for="request-subject" class="form-label small">Học phần</label>
                <select class="form-select" id="request-subject" name="subject_id" required>
                    <option value="">Chọn học phần</option>
                    @foreach($requestSubjects as $subject)
                        <option value="{{ $subject->id }}" @selected((string) $subject->id === (string) old('subject_id', request('request_subject')))>{{ $subject->subject_code }} · {{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="request-reason" class="form-label small">Lý do</label>
                <select class="form-select" id="request-reason" name="reason" required>
                    @foreach(\App\Models\CourseRegistrationRequest::REASONS as $key => $label)
                        <option value="{{ $key }}" @selected(old('reason', request('request_reason')) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12"><label for="request-note" class="form-label small">Ghi chú cho Phòng Đào tạo</label>
                <textarea class="form-control" id="request-note" name="note" rows="2" maxlength="1000">{{ old('note') }}</textarea>
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Gửi yêu cầu</button></div>
        </form>
        @if($requests->isNotEmpty())
            <h3 class="h6 mt-4">Yêu cầu đã gửi</h3>
            <ul class="list-group list-group-flush">
                @foreach($requests as $support)
                    <li class="list-group-item px-0">
                        <div class="d-flex flex-wrap justify-content-between gap-2"><strong>{{ $support->subject->name }}</strong><span class="small text-muted">{{ $support->reviewed_at ? 'Đã phản hồi' : 'Chờ xử lý' }}</span></div>
                        <div class="small">{{ \App\Models\CourseRegistrationRequest::REASONS[$support->reason] }}</div>
                        @if($support->response)<div class="small mt-1">{{ $support->response }}</div>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
