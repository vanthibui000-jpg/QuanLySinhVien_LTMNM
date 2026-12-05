@if($sections->isEmpty())
    <div class="uni-card">
        <x-empty-state icon="bi-journal-bookmark" title="Bạn chưa có lớp học phần trong kỳ này"
                       message="Lớp và lịch dạy sẽ xuất hiện khi Phòng Đào tạo phân công." />
    </div>
@else
    <dl class="lecturer-metrics uni-card mb-4">
        <div><dt>Lớp phụ trách</dt><dd>{{ $sections->count() }}</dd></div>
        <div><dt>Lượt ghi danh</dt><dd>{{ $sections->sum('approved_registrations_count') }}</dd></div>
        <div><dt>Buổi đã điểm danh</dt><dd>{{ $sections->sum('sessions_count') }}</dd></div>
        <div><dt>Bảng điểm đã công bố</dt><dd>{{ $sections->where('grade_status', 'published')->count() }}</dd></div>
    </dl>

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="uni-card">
                <div class="uni-card-header gap-2">
                    <h2 class="h6 mb-0">Buổi dạy sắp tới</h2>
                    <a class="small" href="{{ route('lecturer.schedule', array_filter(['semester_id' => $semesterId])) }}">Xem lịch theo tuần</a>
                </div>
                <ul class="list-group list-group-flush px-3 mb-0">
                    @forelse($lessons as $lesson)
                        @php($lessonSection = $lesson['section'])
                        <li class="list-group-item d-flex flex-wrap gap-2 justify-content-between align-items-center px-0">
                            <div class="d-flex align-items-start gap-3">
                                <time class="lecturer-date flex-shrink-0" datetime="{{ $lesson['date']->toDateString() }}">{{ $lesson['date']->format('d/m') }}</time>
                                <div>
                                    <div class="fw-semibold">{{ $lessonSection->subject->name }}</div>
                                    <div class="small text-muted">{{ $lessonSection->code }} · {{ $lessonSection->schedule_label }}</div>
                                </div>
                            </div>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('lecturer.sections.roster', $lessonSection) }}">Xem lớp</a>
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-muted">Không có buổi dạy trong 7 ngày tới.</li>
                    @endforelse
                </ul>
            </section>
            @if($assignmentHistory->isNotEmpty())
                <section class="uni-card mt-4">
                    <div class="uni-card-header"><h2 class="h6 mb-0">Phân công gần đây</h2></div>
                    <ul class="list-group list-group-flush px-3">
                        @foreach($assignmentHistory as $assignment)
                            <li class="list-group-item px-0 d-flex flex-wrap justify-content-between gap-1">
                                <strong>{{ $assignment->courseSection->code }}</strong>
                                <small class="text-muted">
                                    {{ $assignment->details['after'] === $lecturer->id ? 'Được phân công' : 'Kết thúc phân công' }}
                                    · <time datetime="{{ $assignment->created_at->toDateString() }}">{{ $assignment->created_at->format('d/m/Y') }}</time>
                                </small>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
        <div class="col-lg-5">
            @php($openGradebooks = $sections->where('grade_status', 'draft')->take(4))
            <section class="uni-card">
                <div class="uni-card-header gap-2">
                    <h2 class="h6 mb-0">Bảng điểm cần hoàn thành</h2>
                    <a class="small" href="{{ route('lecturer.grades', array_filter(['semester_id' => $semesterId])) }}">Tất cả bảng điểm</a>
                </div>
                <ul class="list-group list-group-flush px-3 mb-0">
                    @forelse($openGradebooks as $gradebook)
                        <li class="list-group-item px-0">
                            <a class="fw-semibold text-decoration-none" href="{{ route('section-grades.show', $gradebook) }}">{{ $gradebook->subject->name }}</a>
                            <div class="small text-muted">{{ $gradebook->code }} · {{ $gradebook->complete_grades_count }}/{{ $gradebook->approved_registrations_count }} sinh viên đủ điểm</div>
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-muted">Không có bảng điểm nháp trong kỳ này.</li>
                    @endforelse
                </ul>
            </section>
            <section class="uni-card mt-4">
                <div class="uni-card-header gap-2">
                    <h2 class="h6 mb-0">Thông báo gần đây</h2>
                    <a class="small" href="{{ route('lecturer.announcements', array_filter(['semester_id' => $semesterId])) }}">Quản lý thông báo</a>
                </div>
                <ul class="list-group list-group-flush px-3 mb-0">
                    @forelse($notices as $notice)
                        <li class="list-group-item px-0">
                            <a class="fw-semibold text-decoration-none" href="{{ route('lecturer.sections.announcements', $notice->courseSection) }}">{{ $notice->title }}</a>
                            <div class="small text-muted">{{ $notice->courseSection->code }} · {{ $notice->created_at->format('d/m/Y') }}</div>
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-muted">Chưa có thông báo trong kỳ này.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endif
