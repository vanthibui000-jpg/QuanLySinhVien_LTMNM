@php
    [$metric, $action, $target] = match ($workspace) {
        'classes' => ['Sĩ số đã duyệt', 'Xem danh sách', 'lecturer.sections.roster'],
        'attendance' => ['Buổi đã điểm danh', 'Mở điểm danh', 'section-attendance.show'],
        'grades' => ['Tiến độ bảng điểm', 'Mở bảng điểm', 'section-grades.show'],
        'announcements' => ['Thông báo đã gửi', 'Mở thông báo', 'lecturer.sections.announcements'],
    };
@endphp
<section class="uni-card overflow-hidden">
    <div class="table-responsive">
        <table class="table uni-table section-list-table" role="table">
            <thead><tr>
                <th scope="col">Lớp và môn học</th>
                <th scope="col">Lịch dạy</th>
                <th scope="col">{{ $metric }}</th>
                <th scope="col" class="text-end">Thao tác</th>
            </tr></thead>
            <tbody>
                @forelse($sections as $section)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $section->subject->name }}</div>
                            <span class="code-badge">{{ $section->code }}</span>
                            <small class="text-muted">{{ $section->semester->code }}@if($section->snapshot_revision) · Mẫu Git @endif</small>
                        </td>
                        <td class="small text-muted">{{ $section->schedule_label }}</td>
                        <td>
                            @switch($workspace)
                                @case('classes')
                                    <span class="d-sm-none">{{ $metric }} </span>{{ $section->approved_registrations_count }}/{{ $section->capacity }}
                                    @break
                                @case('attendance')
                                    {{ $section->sessions_count }} buổi
                                    @if($section->sessions_max_date)
                                        <div class="small text-muted">Gần nhất {{ \Illuminate\Support\Carbon::parse($section->sessions_max_date)->format('d/m/Y') }}</div>
                                    @endif
                                    @break
                                @case('grades')
                                    <span class="badge bg-primary-subtle text-primary-emphasis">{{ \App\Models\CourseSection::GRADE_LABELS[$section->grade_status] }}</span>
                                    <div class="small text-muted">{{ $section->complete_grades_count }}/{{ $section->approved_registrations_count }} sinh viên đủ điểm</div>
                                    @break
                                @case('announcements')
                                    {{ $section->announcements_count }} thông báo
                                    @break
                            @endswitch
                        </td>
                        <td class="text-sm-end">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route($target, $section) }}">{{ $action }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-4 text-muted">Không có lớp học phần trong kỳ đã chọn.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($sections->hasPages())<div class="p-3">{{ $sections->links() }}</div>@endif
</section>
