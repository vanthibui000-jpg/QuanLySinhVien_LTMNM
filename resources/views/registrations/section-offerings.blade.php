<div class="uni-card overflow-hidden mb-4">
    <div class="uni-card-header">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-journal-plus text-primary me-2" aria-hidden="true"></i>Lớp học phần đang mở</h2>
    </div>
    <div class="table-responsive">
        <table class="table uni-table section-offerings-table" role="table">
            <thead><tr><th scope="col">Lớp và môn học</th><th scope="col">Giảng viên</th><th scope="col">Lịch học</th><th scope="col">Sĩ số</th><th scope="col" class="text-end">Đăng ký</th></tr></thead>
            <tbody>
                @forelse($sections as $section)
                    <tr>
                        <td><div class="fw-semibold">{{ $section->subject->name }}</div><span class="code-badge">{{ $section->code }}</span> <small class="text-muted">{{ $section->semester->code }}</small></td>
                        <td>{{ $section->lecturer->user->name }}</td>
                        <td>{{ $section->schedule_label }}</td>
                        <td><span class="d-sm-none">Sĩ số </span>{{ $section->approved_registrations_count }}/{{ $section->capacity }}</td>
                        <td class="text-end">
                            @php($existingRegistration = $registeredSubjects[$section->semester->code.':'.$section->subject_id] ?? null)
                            @if($existingRegistration)
                                <span class="text-muted small text-nowrap">{{ $existingRegistration->course_section_id === $section->id ? 'Đã gửi đăng ký lớp' : 'Đã đăng ký môn' }}</span>
                            @elseif($section->approved_registrations_count >= $section->capacity)
                                <span class="text-muted small">Đủ sĩ số</span>
                            @else
                                <form method="POST" action="{{ route('student.sections.enroll', $section) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-primary text-nowrap" type="submit" aria-label="Đăng ký lớp {{ $section->code }}">Đăng ký</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted p-3">Chưa có lớp học phần nhận đăng ký.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
