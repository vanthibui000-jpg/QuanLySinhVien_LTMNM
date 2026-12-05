@extends('layouts.app')

@section('title', 'Đăng ký Môn học - Sinh viên')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none text-muted">Cổng Sinh viên</a></li>
    <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Đăng ký Môn học</li>
@endsection

@section('content')
@php
    $currentSemesterRegs = $currentSemester
        ? $registrations->where('semester', $currentSemester->code)->values()
        : collect();

    $registeredSubjectIds = $currentSemesterRegs->pluck('subject_id')->all();

    $existingScheduleSlots = $currentSemesterRegs->map(function ($reg) {
        $sched = $reg->effective_schedule;
        return [
            'subject_id' => $reg->subject_id,
            'subject_code' => $reg->subject?->subject_code,
            'subject_name' => $reg->subject?->name,
            'lecturer' => $reg->display_lecturer,
            'day_of_week' => $sched['day_of_week'],
            'day_label' => $sched['day_label'],
            'start_period' => $sched['start_period'],
            'end_period' => $sched['end_period'],
            'period_label' => $sched['period_label'],
            'time_range' => $sched['time_range'],
        ];
    })->values();

    $subjectMeta = $subjects->mapWithKeys(fn ($s) => [
        $s->id => [
            'code' => $s->subject_code,
            'name' => $s->name,
            'credits' => $s->credits,
            'theory_hours' => $s->theory_hours,
            'practice_hours' => $s->practice_hours,
            'periods_per_session' => $s->periods_per_session,
            'periods_per_week' => $s->periods_per_week,
            'lecturer_schedules' => $s->lecturer_schedules,
        ],
    ]);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Đăng ký Học phần Trực tuyến</h4>
        <div class="text-muted small d-flex flex-wrap column-gap-3">
            <span>Sinh viên: <strong>{{ $student->user?->name }}</strong> ({{ $student->student_code }})</span>
            <span>Lớp: <strong>{{ $student->classroom?->class_code }}</strong></span>
            <span>Khóa học: <strong>{{ $student->academic_course }} (Năm {{ $student->current_study_year }} · {{ $student->semester_range_for_cohort }})</strong></span>
            <span>Khung tiết HUIT: <strong>16 tiết (Sáng 1–6 · Chiều 7–12 · Tối 13–16)</strong></span>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fs-6">
            <i class="bi bi-journal-check me-1"></i>
            Đã đăng ký: {{ $registrations->count() }} môn ({{ $registrations->sum(fn($r) => $r->subject?->credits ?? 0) }} tín chỉ)
        </span>
        <a href="{{ route('student.schedule.index') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-calendar3-week me-1"></i> Xem Lịch học
        </a>
    </div>
</div>


@if($semesterOptions->contains('registration_by_section', true))
    <div class="uni-card p-3 mb-3">@include('registrations.semester-picker')</div>
@endif

@include('registrations.section-offerings', [
    'registeredSubjects' => $registrations->keyBy(fn ($registration) => $registration->semester.':'.$registration->subject_id),
])

@if($subjects->isNotEmpty())
<!-- Form đăng ký môn học mới -->
<div class="uni-card mb-4" id="registrationFormCard">
    <div class="uni-card-header bg-light">
        <h6 class="fw-bold mb-0"><i class="bi bi-journal-plus text-primary me-2"></i>Chọn Học phần & Giảng viên (Ca học) Đăng ký mới</h6>
        @if($currentSemester)
            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1">
                Đang mở: {{ $currentSemester->code }} ({{ $subjects->count() }} môn)
            </span>
        @else
            <span class="badge bg-secondary-subtle text-secondary-emphasis border px-3 py-1">
                Đang khóa đăng ký
            </span>
        @endif
    </div>
    <div class="p-4">
        @if($currentSemester)
            <form method="POST" action="{{ route('student.registrations.store') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label for="subject_id" class="form-label fw-semibold small">Môn học mở trong {{ $currentSemester->code }} <span class="text-danger">*</span></label>
                    <select id="subject_id" name="subject_id" class="form-select" required>
                        <option value="">-- Chọn học phần muốn đăng ký --</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>
                                {{ $subject->subject_code }} - {{ $subject->name }} ({{ $subject->credits }} tín chỉ)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="lecturer_name" class="form-label fw-semibold small">Giảng viên & Buổi học <span class="text-danger">*</span></label>
                    <select id="lecturer_name" name="lecturer_name" class="form-select" data-selected="{{ old('lecturer_name') }}">
                        <option value="">-- Chọn môn học trước --</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="semester" class="form-label fw-semibold small">Học kỳ hiện tại <span class="text-danger">*</span></label>
                    <select id="semester" name="semester" class="form-select" required>
                        <option value="{{ $currentSemester->code }}" selected>
                            {{ $currentSemester->code }} - {{ $currentSemester->name }}
                        </option>
                    </select>
                </div>

                <div class="col-md-2 d-grid">
                    <button type="submit" id="btnSubmitRegistration" class="btn btn-primary" @disabled($subjects->isEmpty())>
                        <i class="bi bi-send-check me-1"></i> Gửi đăng ký
                    </button>
                </div>
            </form>

            <!-- Chi tiết lịch học & cảnh báo trùng tiết của giảng viên đang chọn -->
            <div id="subjectSchedulePreview" class="mt-3 p-3 rounded-3 bg-primary-subtle border border-primary-subtle d-none">
                <div class="row g-2 small align-items-center">
                    <div class="col-md-4">
                        <div class="text-muted">Số tín chỉ</div>
                        <div class="fw-bold text-dark" id="previewCredits">-</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Buổi học của Giảng viên đang chọn</div>
                        <div class="fw-bold text-dark" id="previewSchedule">-</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Giảng viên đã chọn</div>
                        <div class="fw-semibold text-dark" id="previewLecturers">-</div>
                    </div>
                </div>
                <div id="previewConflictAlert" class="alert alert-danger mt-2 mb-0 py-2 px-3 small d-none"></div>
            </div>
        @else
            <div class="text-muted small mb-0">
                <i class="bi bi-lock-fill me-1"></i> Hiện chưa có học kỳ nào mở đăng ký môn học. Vui lòng quay lại khi Phòng Đào tạo mở đợt đăng ký.
            </div>
        @endif
    </div>
</div>

@if($currentSemester && $subjects->isNotEmpty())
<!-- Bảng tra cứu lịch học, số tiết và các ca giảng viên của các môn mở trong học kỳ hiện tại -->
<div class="uni-card overflow-hidden mb-4">
    <div class="uni-card-header bg-light">
        <h6 class="fw-bold mb-0">
            <i class="bi bi-calendar3-week text-primary me-2"></i>Lịch học & Các Ca Giảng viên Mở trong {{ $currentSemester->code }} ({{ $currentSemester->name }})
        </h6>
        <span class="small text-muted">Mỗi giảng viên dạy 1 buổi khác nhau để sinh viên lựa chọn tránh trùng tiết</span>
    </div>
    <div class="table-responsive">
        <table class="table uni-table align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 120px;">Mã HP</th>
                    <th style="width: 260px;">Tên học phần</th>
                    <th class="text-center" style="width: 120px;">Số tín chỉ</th>
                    <th>Các Ca Giảng viên & Buổi học trong tuần (Bấm vào ca để chọn)</th>
                    <th class="text-end" style="width: 115px;">Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                @foreach($subjects as $subject)
                    @php $isReg = in_array($subject->id, $registeredSubjectIds, true); @endphp
                    <tr>
                        <td><span class="code-badge">{{ $subject->subject_code }}</span></td>
                        <td class="fw-semibold text-dark">{{ $subject->name }}</td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border">{{ $subject->credits }} tín chỉ</span>
                        </td>
                        <td>
                            <select class="form-select form-select-sm row-lecturer-select"
                                    data-subject-id="{{ $subject->id }}"
                                    aria-label="Chọn giảng viên và ca học cho môn {{ $subject->name }}">
                                @foreach($subject->lecturer_schedules as $lSched)
                                    <option value="{{ $lSched['lecturer'] }}">
                                        {{ $lSched['lecturer'] }} — {{ $lSched['day_label'] }}, {{ $lSched['period_label'] }} ({{ $lSched['time_range'] }} · {{ $lSched['shift_label'] }})
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td class="text-end">
                            @if($isReg)
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">
                                    <i class="bi bi-check2-circle me-1"></i>Đã ĐK
                                </span>
                            @else
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-pick-subject"
                                        data-subject-id="{{ $subject->id }}">
                                    <i class="bi bi-hand-index-thumb me-1"></i>Chọn
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@endif

<!-- Danh sách các môn học đã đăng ký -->
<div class="uni-card overflow-hidden">
    <div class="uni-card-header">
        <h6 class="fw-bold mb-0"><i class="bi bi-list-check text-primary me-2"></i>Danh sách Học phần Đã đăng ký</h6>
    </div>
    <div class="table-responsive">
        <table class="table uni-table">
            <thead>
                <tr>
                    <th style="width: 55px;">STT</th>
                    <th style="width: 125px;">Mã môn</th>
                    <th>Tên môn học & Giảng viên đã chọn</th>
                    <th class="text-center" style="width: 120px;">Số tín chỉ</th>
                    <th style="width: 225px;">Buổi học đã đăng ký</th>
                    <th class="text-center" style="width: 95px;">Học kỳ</th>
                    <th class="text-center" style="width: 135px;">Trạng thái</th>
                    <th class="text-end" style="width: 145px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($registrations as $index => $reg)
                    @php $eff = $reg->effective_schedule; @endphp
                    <tr>
                        <td class="text-muted">{{ $index + 1 }}</td>
                        <td><span class="code-badge">{{ $reg->subject?->subject_code }}</span></td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $reg->subject?->name }}</div>
                            @if($reg->courseSection)<span class="code-badge">{{ $reg->courseSection->code }}</span>@endif
                            @if($reg->display_lecturer)
                                <div class="text-muted small">
                                    <i class="bi bi-person-workspace text-primary me-1"></i>GV: <strong>{{ $reg->display_lecturer }}</strong>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="fw-semibold">{{ $reg->subject?->credits }} tín chỉ</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $eff['day_label'] }} · {{ $eff['period_label'] }}</div>
                            <div class="text-muted small">{{ $eff['time_range'] }} ({{ $eff['shift_label'] }})</div>
                        </td>
                        <td class="text-center fw-semibold">{{ $reg->semester }}</td>
                        <td class="text-center">
                            <x-status-badge :status="$reg->status" />
                        </td>
                        <td class="text-end">
                            @if($reg->status === 'pending' && ($reg->course_section_id || $reg->semesterInfo?->is_registration_open))
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger btn-delete-confirm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#confirmDeleteModal"
                                        data-action="{{ route($reg->course_section_id ? 'student.sections.withdraw' : 'student.registrations.destroy', $reg) }}"
                                        data-name="đăng ký môn {{ $reg->subject?->name }} ({{ $reg->semester }})">
                                    <i class="bi bi-x-circle me-1"></i> Hủy đăng ký
                                </button>
                            @else
                                <span class="badge bg-light text-secondary border">
                                    <i class="bi bi-lock-fill me-1"></i>{{ $reg->status === 'pending' ? 'HK đã khóa' : 'Đã chốt' }}
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="bi bi-journal-bookmark"></i></div>
                                <h6 class="fw-bold text-dark mb-1">Chưa có môn học nào được đăng ký</h6>
                                <p class="small mb-0">Hãy chọn môn học và ca giảng viên ở phía trên để bắt đầu đăng ký học phần.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const subjectMeta = @json($subjectMeta);
        const existingSlots = @json($existingScheduleSlots);
        const subjectSelect = document.getElementById('subject_id');
        const lecturerSelect = document.getElementById('lecturer_name');
        const previewBox = document.getElementById('subjectSchedulePreview');
        const conflictAlert = document.getElementById('previewConflictAlert');
        if (!subjectSelect || !lecturerSelect) return;

        function findConflict(subjectId, sched) {
            if (!sched) return null;
            for (const slot of existingSlots) {
                if (String(slot.subject_id) === String(subjectId)) continue;
                if (slot.day_of_week === sched.day_of_week &&
                    sched.start_period <= slot.end_period &&
                    sched.end_period >= slot.start_period) {
                    return slot;
                }
            }
            return null;
        }

        function refreshPreview() {
            const id = subjectSelect.value;
            const info = subjectMeta[id];
            if (!info || !previewBox) return;

            const chosenLec = lecturerSelect.value;
            const schedules = info.lecturer_schedules || [];
            const sched = schedules.find(function (s) { return s.lecturer === chosenLec; }) || schedules[0];

            document.getElementById('previewCredits').textContent = info.credits + ' tín chỉ';
            document.getElementById('previewSchedule').textContent = sched ? sched.summary : '-';
            document.getElementById('previewLecturers').textContent = sched ? sched.lecturer : '-';
            previewBox.classList.remove('d-none');

            const conflict = findConflict(id, sched);
            if (conflict && conflictAlert) {
                conflictAlert.innerHTML =
                    '<i class="bi bi-exclamation-triangle-fill me-1"></i>' +
                    '<strong>Cảnh báo trùng tiết học:</strong> Ca của GV <strong>' + sched.lecturer + '</strong> (' +
                    sched.day_label + ', ' + sched.period_label + ') bị trùng tiết với môn đã đăng ký <strong>[' +
                    conflict.subject_code + ' - ' + conflict.subject_name + ']</strong> (' +
                    conflict.day_label + ', ' + conflict.period_label + ' · GV: ' + conflict.lecturer +
                    '). Vui lòng chọn giảng viên có buổi học khác!';
                conflictAlert.classList.remove('d-none');
            } else if (conflictAlert) {
                conflictAlert.classList.add('d-none');
            }
        }

        function updateSubjectDetails(preferredLecturer) {
            const id = subjectSelect.value;
            const info = subjectMeta[id];

            lecturerSelect.innerHTML = '';
            if (!info) {
                lecturerSelect.innerHTML = '<option value="">-- Chọn môn học trước --</option>';
                if (previewBox) previewBox.classList.add('d-none');
                return;
            }

            const schedules = info.lecturer_schedules || [];
            let selectedSet = false;

            schedules.forEach(function (s) {
                const conflict = findConflict(id, s);
                const opt = document.createElement('option');
                opt.value = s.lecturer;
                opt.textContent = s.lecturer + ' — ' + s.day_label + ', ' + s.period_label + ' (' + s.time_range + ')' +
                    (conflict ? ' [TRÙNG TIẾT với ' + conflict.subject_code + ']' : '');
                if (preferredLecturer && preferredLecturer === s.lecturer) {
                    opt.selected = true;
                    selectedSet = true;
                } else if (!preferredLecturer && !selectedSet && !conflict) {
                    opt.selected = true;
                    selectedSet = true;
                }
                lecturerSelect.appendChild(opt);
            });

            refreshPreview();
        }

        updateSubjectDetails(lecturerSelect.dataset.selected || '');
        subjectSelect.addEventListener('change', function () {
            updateSubjectDetails('');
        });
        lecturerSelect.addEventListener('change', refreshPreview);

        document.querySelectorAll('.row-lecturer-select').forEach(function (sel) {
            sel.addEventListener('change', function () {
                subjectSelect.value = sel.dataset.subjectId;
                updateSubjectDetails(sel.value);
            });
        });

        document.querySelectorAll('.btn-pick-subject').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const subId = btn.dataset.subjectId;
                const rowSelect = document.querySelector('.row-lecturer-select[data-subject-id="' + subId + '"]');
                const chosenLec = rowSelect ? rowSelect.value : '';
                subjectSelect.value = subId;
                updateSubjectDetails(chosenLec);
                document.getElementById('registrationFormCard')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                lecturerSelect.focus();
            });
        });
    })();
</script>
@endpush
