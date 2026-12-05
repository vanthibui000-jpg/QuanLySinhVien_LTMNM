<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\CourseRegistration;
use App\Models\CourseRegistrationRequest;
use App\Models\CourseSection;
use App\Models\Department;
use App\Models\Grade;
use App\Models\Lecturer;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class CourseSectionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Lecturer $lecturer;

    private Lecturer $otherLecturer;

    private User $student;

    private User $otherStudent;

    private CourseSection $section;

    private CourseSection $otherSection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 12, 7)->setTime(10, 0));
        $department = Department::create(['department_code' => 'CNTT', 'name' => 'Công nghệ thông tin']);
        $classroom = Classroom::create(['class_code' => 'CNTTM', 'name' => 'Lớp hồ sơ', 'department_id' => $department->id]);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->lecturer = $this->lecturer($department, 'GV001');
        $this->otherLecturer = $this->lecturer($department, 'GV002');
        $this->student = $this->newStudent($classroom, '2001230091');
        $this->otherStudent = $this->newStudent($classroom, '2001230092');
        $semester = Semester::create([
            'code' => 'HK1', 'name' => 'Học kỳ 1', 'start_date' => '2026-11-01',
            'end_date' => '2026-12-31', 'is_registration_open' => true,
        ]);
        $subject = Subject::create([
            'subject_code' => 'LTMN', 'name' => 'Lập trình mã nguồn mở', 'credits' => 3, 'semester' => $semester->code,
        ]);
        $base = [
            'semester_id' => $semester->id, 'subject_id' => $subject->id, 'day_of_week' => 2,
            'start_period' => 1, 'end_period' => 3, 'capacity' => 1,
        ];
        $this->section = CourseSection::create($base + ['code' => 'LTMN-01', 'lecturer_id' => $this->lecturer->id]);
        $this->otherSection = CourseSection::create($base + ['code' => 'LTMN-02', 'lecturer_id' => $this->otherLecturer->id]);
    }

    public function test_lecturer_login_and_admin_manage_accounts_and_sections(): void
    {
        $this->post(route('login.submit'), ['email' => $this->lecturer->user->email, 'password' => 'password'])
            ->assertRedirect(route('lecturer.dashboard'));
        $this->get(route('home'))->assertRedirect(route('lecturer.dashboard'));
        $this->get(route('lecturer.dashboard'))->assertOk()->assertSee('LTMN-01')->assertDontSee('LTMN-02');
        $this->get(route('lecturers.index'))->assertForbidden();

        $this->actingAs($this->admin)->get(route('course-sections.show', $this->section))->assertOk();
        $this->get(route('course-sections.edit', $this->section))->assertOk();
        $this->get(route('lecturers.create'))->assertOk();
        $this->post(route('lecturers.store'), [
            'code' => 'gv003', 'name' => 'Giảng viên mẫu', 'email' => 'lecturer3@example.test',
            'department_id' => $this->lecturer->department_id, 'password' => 'demo-password',
            'password_confirmation' => 'demo-password',
        ])->assertSessionHasNoErrors()->assertRedirect(route('lecturers.index'));
        $this->assertDatabaseHas('tai_khoan', ['role' => 'lecturer', 'email' => 'lecturer3@example.test']);
        $this->assertDatabaseHas('giang_vien', ['code' => 'GV003']);
        $this->post(route('course-sections.store'), [
            'code' => 'LTMN-03', 'subject_id' => $this->section->subject_id, 'semester_id' => $this->section->semester_id,
            'lecturer_id' => $this->lecturer->id, 'day_of_week' => 2, 'start_period' => 2, 'end_period' => 4,
            'capacity' => 30, 'registration_open' => true,
        ])->assertSessionHasErrors('lecturer_id');

        $this->put(route('course-sections.update', $this->section), [
            'code' => $this->section->code, 'subject_id' => $this->section->subject_id, 'semester_id' => $this->section->semester_id,
            'lecturer_id' => Lecturer::where('code', 'GV003')->value('id'), 'day_of_week' => 2,
            'start_period' => 1, 'end_period' => 3, 'capacity' => 1, 'registration_open' => true,
            'reason' => 'Điều chỉnh phân công học kỳ',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('nhat_ky_lop_hoc_phan', ['course_section_id' => $this->section->id, 'action' => 'reassigned']);
        $this->actingAs($this->lecturer->user)->get(route('section-grades.show', $this->section))->assertForbidden();
    }

    public function test_enrollment_approval_and_attendance_are_limited_to_the_class_roster(): void
    {
        $this->actingAs($this->student)->get(route('student.registrations.index'))->assertOk()->assertSee('LTMN-01');
        $this->post(route('student.registrations.store'), [
            'subject_id' => $this->section->subject_id, 'semester' => $this->section->semester->code,
        ])->assertSessionHasErrors('subject_id');
        $registration = $this->enroll($this->student, $this->section);
        $other = $this->enroll($this->otherStudent, $this->otherSection);

        $this->actingAs($this->student)->get(route('student.schedule.index'))->assertDontSee($this->section->subject->name);
        $this->post(route('student.sections.enroll', $this->otherSection))->assertSessionHasErrors('registration');
        $this->delete(route('student.sections.withdraw', $other))->assertForbidden();

        $this->actingAs($this->lecturer->user)->get(route('section-attendance.show', $this->otherSection))->assertForbidden();
        $this->put(route('section-attendance.update', $this->section), [
            'date' => '2026-12-07', 'attendances' => [$registration->id => 'present'],
        ])->assertSessionHasErrors('attendances');

        $this->approve($registration);
        $this->approve($other);
        $this->actingAs($this->student)->get(route('student.schedule.index'))->assertSee($this->section->subject->name);
        $this->actingAs($this->lecturer->user)->get(route('section-attendance.show', $this->section))
            ->assertOk()->assertSee($this->student->name)->assertDontSee($this->otherStudent->name);
        $this->put(route('section-attendance.update', $this->section), [
            'date' => '2026-12-07', 'attendances' => [$registration->id => 'present', $other->id => 'present'],
        ])->assertSessionHasErrors('attendances');
        $this->assertDatabaseCount('buoi_hoc', 0);

        foreach (['present', 'absent'] as $status) {
            $this->put(route('section-attendance.update', $this->section), [
                'date' => '2026-12-07', 'attendances' => [$registration->id => $status],
            ])->assertSessionHasNoErrors()->assertRedirect();
        }
        $this->assertDatabaseCount('buoi_hoc', 1);
        $this->assertDatabaseCount('diem_danh', 1);
        $this->assertDatabaseHas('diem_danh', ['course_registration_id' => $registration->id, 'status' => 'absent']);

        $this->actingAs($this->student)->get(route('student.attendances.index'))->assertSee('LTMN-01');
        $this->actingAs($this->otherStudent)->get(route('student.attendances.index'))->assertDontSee('LTMN-01');
        $this->assertEquals(100, Attendance::absenceWarnings(courseSectionId: $this->section->id)->sole()->rate);

        $this->actingAs($this->admin)->delete(route('section-enrollments.destroy', $registration), [
            'reason' => 'Kiểm tra trạng thái',
        ])->assertSessionHasErrors('registration');
    }

    public function test_grades_remain_private_until_published_and_corrections_record_before_and_after(): void
    {
        $registration = $this->enroll($this->student, $this->section);
        $scores = ['attendance_score' => 9, 'midterm_score' => 8, 'final_score' => 9];
        $this->approve($registration);

        $this->actingAs($this->otherLecturer->user)->get(route('section-grades.show', $this->section))->assertForbidden();
        $this->put(route('lecturer.grades.save', $this->section), [
            'grades' => [$registration->id => $scores],
        ])->assertForbidden();
        $this->actingAs($this->lecturer->user)->post(route('lecturer.grades.submit', $this->section))->assertSessionHasErrors('grades');
        $this->put(route('lecturer.grades.save', $this->section), [
            'grades' => [$registration->id => $scores],
        ])->assertSessionHasNoErrors();
        $this->get(route('section-grades.show', $this->section))->assertOk()->assertSee('8.7');

        $grade = Grade::where('course_registration_id', $registration->id)->firstOrFail();
        $this->actingAs($this->student)->get(route('student.grades.index'))->assertOk()->assertDontSee('8.7');
        $this->get(route('student.dashboard'))->assertOk()->assertDontSee('8.70');
        $this->assertStringNotContainsString($this->section->subject->name, $this->exportedGradeText());
        $this->actingAs($this->admin)->delete(route('grades.destroy', $grade))->assertForbidden();

        $this->actingAs($this->lecturer->user)->post(route('lecturer.grades.submit', $this->section))->assertSessionHasNoErrors();
        $this->put(route('lecturer.grades.save', $this->section), ['grades' => [$registration->id => $scores]])
            ->assertSessionHasErrors('grades');

        $review = route('section-grades.review', $this->section);
        $this->actingAs($this->admin)->patch($review, ['action' => 'return', 'reason' => 'Kiểm tra lại điểm cuối kỳ'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->lecturer->user)->get(route('section-grades.show', $this->section))->assertSee('Kiểm tra lại điểm cuối kỳ');
        $this->post(route('lecturer.grades.submit', $this->section))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->patch($review, ['action' => 'approve'])->assertSessionHasNoErrors();
        $this->actingAs($this->student)->get(route('student.grades.index'))->assertDontSee('8.7');

        $this->actingAs($this->admin)->patch($review, ['action' => 'publish'])->assertSessionHasNoErrors();
        $this->actingAs($this->student)->get(route('student.grades.index'))->assertSee('8.7');
        $exported = $this->exportedGradeText();
        $this->assertStringContainsString($this->section->subject->name, $exported);
        $this->assertStringContainsString($this->section->code, $exported);
        $this->actingAs($this->admin)->get(route('grades.index', ['course_section_id' => $this->section->id]))
            ->assertViewHas('grades', fn ($grades) => $grades->total() === 1);
        $this->get(route('grades.index', ['course_section_id' => $this->otherSection->id]))
            ->assertViewHas('grades', fn ($grades) => $grades->total() === 0);
        $this->actingAs($this->otherStudent)->get(route('student.grades.index'))->assertDontSee('8.7');
        $this->actingAs($this->lecturer->user)->post(route('lecturer.grades.request-correction', [$this->section, $registration]), [
            'reason' => 'Đối chiếu bài thi',
        ])->assertSessionHasNoErrors();

        $correction = $this->section->events()->where('action', 'correction_requested')->sole();
        $this->actingAs($this->admin)->patch(route('section-grades.correct', [$this->section, $registration]), [
            'reason' => 'Đã đối chiếu bài thi', 'action' => 'correct', 'request_id' => $correction->id,
            ...$scores, 'final_score' => 10,
        ])->assertSessionHasNoErrors();
        $event = $this->section->events()->where('action', 'grade_corrected')->sole();
        $this->assertEquals(8.7, $event->details['before']['total_score']);
        $this->assertEquals(9.3, $event->details['after']['total_score']);
        $this->assertEquals(9.3, $grade->fresh()->total_score);
        $this->actingAs($this->student)->get(route('student.dashboard'))->assertSee('9.30');
    }

    public function test_class_notices_are_visible_to_approved_students_only(): void
    {
        $registration = $this->enroll($this->student, $this->section);
        $notice = ['title' => 'Hẹn nộp bài tập môn học', 'content' => 'Đem bài đến buổi tiếp theo.'];
        $this->actingAs($this->otherLecturer->user)->post(route('lecturer.announcements.store', $this->section), $notice)
            ->assertForbidden();
        $this->actingAs($this->lecturer->user)->post(route('lecturer.announcements.store', $this->section), $notice)
            ->assertSessionHasNoErrors();
        $this->actingAs($this->student)->get(route('student.announcements.index'))->assertDontSee($notice['title']);
        $this->approve($registration);
        $this->actingAs($this->student)->get(route('student.announcements.index'))->assertSee($notice['title']);
        $this->actingAs($this->otherStudent)->get(route('student.announcements.index'))->assertDontSee($notice['title']);
        $this->post(route('logout'))->assertRedirect();
        $this->get(route('login'))->assertDontSee($notice['title']);
    }

    public function test_legacy_enrollment_can_be_linked_and_moved_until_it_has_learning_records(): void
    {
        $registration = CourseRegistration::create([
            'student_id' => $this->student->student->id, 'subject_id' => $this->section->subject_id,
            'semester' => $this->section->semester->code, 'status' => 'approved', 'lecturer_name' => 'Giảng viên cũ',
        ]);

        $this->actingAs($this->admin)->get(route('course-sections.show', $this->section))->assertSee('Giảng viên cũ');
        $this->post(route('section-enrollments.link-legacy', $this->section), [
            'registration_id' => $registration->id, 'reason' => 'Đã đối soát danh sách',
        ])->assertSessionHasNoErrors();

        $registration->refresh();
        $this->assertSame($this->section->id, $registration->course_section_id);
        $this->patch(route('section-enrollments.move', $registration), [
            'target_id' => $this->otherSection->id, 'reason' => 'Chuyển theo yêu cầu sinh viên',
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->otherSection->id, $registration->fresh()->course_section_id);

        $this->actingAs($this->otherLecturer->user)->put(route('section-attendance.update', $this->otherSection), [
            'date' => '2026-12-07', 'attendances' => [$registration->id => 'late'],
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->patch(route('section-enrollments.move', $registration), [
            'target_id' => $this->section->id, 'reason' => 'Yêu cầu chuyển sau điểm danh',
        ])->assertSessionHasErrors('registration');
        $this->assertSame($this->otherSection->id, $registration->fresh()->course_section_id);
    }

    public function test_attendance_deadline_and_admin_override_are_enforced(): void
    {
        $registration = $this->enroll($this->student, $this->section);
        $this->approve($registration);
        $route = route('section-attendance.update', $this->section);
        $data = ['date' => '2026-11-23', 'attendances' => [$registration->id => 'present']];

        $this->actingAs($this->lecturer->user)->put($route, $data)->assertSessionHasErrors('date');
        $this->actingAs($this->admin)->put($route, $data)->assertSessionHasErrors('reason');
        $this->put($route, $data + ['reason' => 'Đối soát sổ điểm danh'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('nhat_ky_lop_hoc_phan', [
            'course_section_id' => $this->section->id, 'action' => 'attendance_adjusted', 'reason' => 'Đối soát sổ điểm danh',
        ]);
    }

    public function test_lecturer_sidebar_and_class_pages_respect_assignments(): void
    {
        $teacher = $this->lecturer->user;
        foreach (['dashboard', 'schedule', 'classes', 'attendance', 'grades', 'announcements'] as $tab) {
            $this->actingAs($teacher)->get(route('lecturer.'.$tab))
                ->assertOk()->assertSee('Nghiệp vụ giảng viên')->assertSee('aria-current="page"', false)->assertSee($this->section->code)->assertDontSee($this->otherSection->code);
        }

        $registration = $this->enroll($this->student, $this->section);
        $this->approve($registration);
        $this->actingAs($teacher)->get(route('lecturer.sections.roster', [$this->section, 'keyword' => '2001230091']))
            ->assertOk()->assertSee('2001230091')->assertSee('aria-current="location"', false)
            ->assertSee(route('lecturer.grades', ['semester_id' => $this->section->semester_id]));
        $this->get(route('lecturer.sections.roster', [$this->section, 'keyword' => '2001230092']))
            ->assertOk()->assertSee('Không tìm thấy sinh viên đã duyệt phù hợp.');
        $this->get(route('lecturer.sections.announcements', $this->section))->assertOk()->assertSee('Soạn thông báo');
        $this->get(route('lecturer.sections.roster', $this->otherSection))->assertForbidden();
        $this->get(route('lecturer.sections.announcements', $this->otherSection))->assertForbidden();
        $this->actingAs($this->student)->get(route('lecturer.grades'))->assertForbidden();
    }

    public function test_weekly_timetables_share_navigation_and_respect_semester_dates(): void
    {
        $registration = $this->enroll($this->student, $this->section);
        $this->approve($registration);

        $schedules = [
            [$this->lecturer->user, 'lecturer.schedule', ['semester_id' => $this->section->semester_id]],
            [$this->student, 'student.schedule.index', ['semester' => $this->section->semester->code, 'status' => 'approved']],
        ];

        foreach ($schedules as [$viewer, $route, $filters]) {
            $activeWeek = $this->actingAs($viewer)->get(route($route, $filters + ['week' => '2026-12-09']));
            $activeWeek->assertOk()->assertSee('07/12 – 13/12/2026')
                ->assertSee('Chủ nhật')->assertSee('LTMN-01')->assertDontSee('LTMN-02')
                ->assertSee(route($route, $filters + ['week' => '2026-12-16']));

            $this->get(route($route, $filters + ['week' => '2027-01-06']))
                ->assertOk()->assertSee('04/01 – 10/01/2027')->assertDontSee('LTMN-01');
        }
    }

    public function test_imported_course_sections_keep_legacy_registration_and_original_lecturer_name(): void
    {
        foreach ([$this->section, $this->otherSection] as $section) {
            $section->update(['snapshot_revision' => '78a6c3a', 'registration_open' => false, 'grade_status' => 'published']);
        }

        $registration = CourseRegistration::create([
            'student_id' => $this->student->student->id, 'subject_id' => $this->section->subject_id,
            'semester' => $this->section->semester->code, 'status' => 'approved',
            'course_section_id' => $this->section->id, 'lecturer_name' => 'Tên giảng viên trong dữ liệu gốc',
        ]);

        $this->assertSame('Tên giảng viên trong dữ liệu gốc', $registration->display_lecturer);
        $this->actingAs($this->otherStudent)->post(route('student.registrations.store'), [
            'subject_id' => $this->section->subject_id, 'semester' => $this->section->semester->code,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('dang_ky_mon_hoc', [
            'student_id' => $this->otherStudent->student->id,
            'subject_id' => $this->section->subject_id,
            'course_section_id' => null,
        ]);
    }

    public function test_student_and_lecturer_timetables_show_the_exam_once_after_the_teaching_period(): void
    {
        $registration = $this->enroll($this->student, $this->section);
        $this->approve($registration);
        $this->section->update([
            'teaching_starts_on' => '2026-11-02', 'teaching_ends_on' => '2026-12-14', 'room' => 'Phòng học local 01',
            'exam_date' => '2026-12-21', 'exam_start_period' => 4, 'exam_end_period' => 6, 'exam_room' => 'Phòng thi local 01',
        ]);

        $calendars = [
            [$this->student, 'student.schedule.index', ['semester' => $this->section->semester->code]],
            [$this->lecturer->user, 'lecturer.schedule', ['semester_id' => $this->section->semester_id]],
        ];
        foreach ($calendars as [$viewer, $route, $filters]) {
            $this->actingAs($viewer)->get(route($route, $filters + ['week' => '2026-12-14']))
                ->assertOk()->assertSee('Phòng học local 01')->assertDontSee('Phòng thi local 01');
            $this->get(route($route, $filters + ['week' => '2026-12-21']))
                ->assertOk()->assertSee('Thi cuối kỳ')->assertSee('Phòng thi local 01')->assertDontSee('Phòng học local 01');
            $this->get(route($route, $filters + ['week' => '2026-12-28']))
                ->assertOk()->assertDontSee('Phòng thi local 01');
        }
    }

    public function test_managed_registration_reserves_only_available_seats_and_tracks_support_requests(): void
    {
        $semester = $this->manageRegistration('standard');
        $registration = $this->enroll($this->student, $this->section);
        $this->assertSame('approved', $registration->status);

        $this->actingAs($this->otherStudent)->get(route('student.registrations.index', ['semester' => $semester->code]))
            ->assertOk()->assertSee('Đủ sĩ số')->assertSee('Chọn lớp còn chỗ của môn này');
        $this->post(route('student.sections.enroll', $this->section))->assertSessionHasErrors('registration');
        $this->post(route('student.registrations.support', $semester), ['subject_id' => $this->section->subject_id, 'reason' => 'full'])
            ->assertSessionHasNoErrors();
        $this->post(route('student.registrations.support', $semester), ['subject_id' => $this->section->subject_id, 'reason' => 'full']);
        $support = CourseRegistrationRequest::sole();

        $this->get(route('registration-requests.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('registration-requests.index'))->assertOk()->assertSee('Lớp đã đầy');
        $this->patch(route('registration-requests.answer', $support), ['response' => 'Ca 02 vẫn còn chỗ.'])->assertSessionHasNoErrors();
        $this->actingAs($this->otherStudent)->get(route('student.registrations.index'))->assertSee('Ca 02 vẫn còn chỗ.');
        $this->assertSame('approved', $this->enroll($this->otherStudent, $this->otherSection)->status);
        $this->actingAs($this->student)->get(route('student.registrations.index'))->assertDontSee('Ca 02 vẫn còn chỗ.');
    }

    public function test_registration_modes_select_a_subject_and_show_class_details_before_enrolling(): void
    {
        $semester = $this->manageRegistration('standard');
        $previous = Semester::create(['code' => 'TRUOC', 'name' => 'Kỳ trước', 'start_date' => '2026-07-01', 'end_date' => '2026-10-01']);
        $failed = Subject::create(['subject_code' => 'HLAI', 'name' => 'Môn chưa đạt', 'semester' => $previous->code, 'credits' => 2]);
        $passed = Subject::create(['subject_code' => 'CTH', 'name' => 'Môn đã đạt', 'semester' => $previous->code, 'credits' => 2]);
        $this->actingAs($this->student);
        foreach ([[$failed, 3], [$passed, 6]] as [$subject, $score]) {
            $this->student->student->grades()->create([
                'subject_id' => $subject->id, 'semester' => $previous->code,
                'attendance_score' => $score, 'midterm_score' => $score, 'final_score' => $score,
            ]);
        }
        $this->section->update(['room' => 'Phòng A203']);
        $page = ['semester' => $semester->code];

        $this->get(route('student.registrations.index', $page + ['mode' => 'retake', 'subject' => $passed->id]))
            ->assertOk()->assertViewHas('selectedSubject', fn (Subject $subject) => $subject->is($failed))
            ->assertSee('Gửi nhu cầu mở lớp');
        $this->get(route('student.registrations.index', $page + ['mode' => 'improve']))
            ->assertOk()->assertViewHas('selectedSubject', fn (Subject $subject) => $subject->is($passed));

        $this->get(route('student.registrations.index', $page))
            ->assertOk()->assertSee('Chọn mã lớp')->assertDontSee('Đăng ký lớp LTMN-01');
        $this->get(route('student.registrations.index', $page + ['subject' => $this->section->subject_id, 'section' => $this->section->id]))
            ->assertOk()->assertSee('Phòng A203')->assertSee('Đăng ký lớp LTMN-01')->assertSee('Yêu cầu hỗ trợ');
        $this->enroll($this->student, $this->section);

        $this->travel(3)->days();
        $this->get(route('student.registrations.index', $page))
            ->assertOk()->assertSee('Đợt đăng ký đã kết thúc')->assertSee('LTMN-01')
            ->assertDontSee('Đăng ký lớp LTMN-01')->assertSee('Yêu cầu hỗ trợ');
    }

    public function test_cancellation_and_supplemental_registration_free_a_seat_and_preserve_history(): void
    {
        $semester = $this->manageRegistration('standard');
        $registration = $this->enroll($this->student, $this->section);
        $this->delete(route('student.sections.withdraw', $registration))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($registration);

        $registration = $this->enroll($this->student, $this->section);
        $semester->registrationPeriods()->update(['kind' => 'supplement']);
        $this->delete(route('student.sections.withdraw', $registration))->assertSessionHasErrors('registration');
        $this->actingAs($this->admin)->patch(route('course-sections.cancel', $this->section), ['reason' => 'Không đủ sĩ số mở lớp.'])
            ->assertSessionHasNoErrors();
        $this->assertSoftDeleted($registration);
        $this->actingAs($this->student)->get(route('student.registrations.index'))
            ->assertOk()->assertSee('Lớp bị hủy')->assertSee('Không đủ sĩ số mở lớp.');
        $this->post(route('student.sections.enroll', $this->section))->assertSessionHasErrors('registration');
        $this->assertSame('approved', $this->enroll($this->student, $this->otherSection)->status);
    }

    public function test_withdrawal_requires_verified_fees_and_excludes_old_attendance_from_current_results(): void
    {
        $semester = $this->manageRegistration('standard');
        $registration = $this->enroll($this->student, $this->section);
        $this->actingAs($this->lecturer->user)->put(route('section-attendance.update', $this->section), [
            'date' => '2026-12-07', 'attendances' => [$registration->id => 'absent'],
        ])->assertSessionHasNoErrors();
        $semester->registrationPeriods()->update(['kind' => 'withdrawal']);

        $this->actingAs($this->student)->delete(route('student.sections.withdraw', $registration))->assertSessionHasErrors('registration');
        $this->actingAs($this->admin)->put(route('semester-registration.condition', $semester), [
            'student_id' => $this->student->student->id, 'fees_paid' => 1,
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->student)->delete(route('student.sections.withdraw', $registration))->assertSessionHasNoErrors();

        $this->assertSoftDeleted($registration);
        $this->assertDatabaseHas('diem_danh', ['course_registration_id' => $registration->id]);
        $this->assertEmpty(Attendance::absenceWarnings($this->student->student->id));
        $this->get(route('student.schedule.index', ['semester' => $semester->code]))->assertDontSee('LTMN-01');
        $this->get(route('student.registrations.index'))->assertSee('Đã rút học phần');
    }

    public function test_section_rules_explain_missing_prerequisites_collisions_limits_and_wrong_cohort(): void
    {
        $semester = $this->manageRegistration('standard');
        $semester->registrationPeriods()->update(['enrollment_year' => 2027]);
        $this->student->student->update(['enrollment_year' => 2026]);
        $this->actingAs($this->student)->post(route('student.sections.enroll', $this->section))->assertSessionHasErrors('registration');
        $semester->registrationPeriods()->update(['enrollment_year' => 2026]);

        $previous = Semester::create(['code' => 'TRUOC', 'name' => 'Kỳ trước', 'start_date' => '2026-07-01', 'end_date' => '2026-10-01']);
        $prerequisite = Subject::create(['subject_code' => 'CBB', 'name' => 'Cơ bản', 'semester' => $previous->code, 'credits' => 2]);
        $this->section->subject->prerequisites()->attach($prerequisite);
        $this->get(route('student.registrations.index'))->assertOk()->assertSee('Thiếu tiên quyết: Cơ bản');
        $this->post(route('student.sections.enroll', $this->section))->assertSessionHasErrors('registration');
        $this->student->student->grades()->create([
            'subject_id' => $prerequisite->id, 'semester' => $previous->code, 'attendance_score' => 8, 'midterm_score' => 8, 'final_score' => 8,
        ]);

        $otherSubject = Subject::create(['subject_code' => 'KHAC', 'name' => 'Môn khác', 'semester' => $semester->code, 'credits' => 3]);
        $this->otherSection->update(['subject_id' => $otherSubject->id]);
        $condition = $semester->registrationConditions()->create(['student_id' => $this->student->student->id, 'maximum_credits' => 2]);
        $this->post(route('student.sections.enroll', $this->section))->assertSessionHasErrors('registration');
        $condition->update(['maximum_credits' => 7]);
        $this->enroll($this->student, $this->section);
        $this->post(route('student.sections.enroll', $this->otherSection))->assertSessionHasErrors('registration');
        $this->get(route('student.registrations.index'))->assertSee('Trùng lịch với');
        $this->get(route('student.registrations.index', ['subject' => $otherSubject->id, 'section' => $this->otherSection->id, 'no_conflict' => 1]))
            ->assertOk()->assertSee('Các lớp của học phần này đều trùng lịch')->assertDontSee('LTMN-02');
    }

    public function test_admin_can_schedule_distinct_cohorts_and_cannot_overlap_an_all_cohort_period(): void
    {
        $semester = $this->section->semester;
        $this->actingAs($this->admin)->patch(route('semester-registration.mode', $semester), ['registration_by_section' => 1]);
        $period = ['kind' => 'standard', 'opens_at' => '2026-12-07T08:30', 'closes_at' => '2026-12-08T16:00'];
        $url = route('semester-registration.periods.store', $semester);
        $this->post($url, $period + ['enrollment_year' => 2026])->assertSessionHasNoErrors();
        $this->post($url, $period + ['enrollment_year' => 2027])->assertSessionHasNoErrors();
        $this->post($url, $period)->assertSessionHasErrors('opens_at');
        $this->assertSame(2, $semester->registrationPeriods()->count());
    }

    private function manageRegistration(string $kind): Semester
    {
        $semester = $this->section->semester;
        $semester->update(['registration_by_section' => true, 'is_registration_open' => false]);
        $semester->registrationPeriods()->create([
            'kind' => $kind, 'opens_at' => now()->subHour(), 'closes_at' => now()->addHour(),
        ]);

        return $semester;
    }

    private function exportedGradeText(): string
    {
        $response = $this->get(route('student.grades.export'))->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'huit-grade-');
        file_put_contents($file, $response->streamedContent());
        $archive = new ZipArchive;

        try {
            $this->assertTrue($archive->open($file));
            $text = $archive->getFromName('xl/sharedStrings.xml');
            $archive->close();

            return $text;
        } finally {
            unlink($file);
        }
    }

    private function lecturer(Department $department, string $code): Lecturer
    {
        return Lecturer::create([
            'code' => $code, 'department_id' => $department->id,
            'user_id' => User::factory()->create(['role' => 'lecturer'])->id,
        ]);
    }

    private function newStudent(Classroom $classroom, string $code): User
    {
        $user = User::factory()->create(['role' => 'student']);
        $user->student()->create(['class_id' => $classroom->id, 'student_code' => $code]);

        return $user;
    }

    private function enroll(User $user, CourseSection $section): CourseRegistration
    {
        $this->actingAs($user)->post(route('student.sections.enroll', $section))->assertSessionHasNoErrors();

        return $section->registrations()->where('student_id', $user->student->id)->sole();
    }

    private function approve(CourseRegistration $registration): void
    {
        $this->actingAs($this->admin)->patch(route('section-enrollments.approve', $registration))->assertSessionHasNoErrors();
    }
}
