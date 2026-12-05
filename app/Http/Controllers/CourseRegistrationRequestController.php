<?php

namespace App\Http\Controllers;

use App\Models\CourseRegistrationRequest;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseRegistrationRequestController extends Controller
{
    public function studentStore(Request $request, Semester $semester)
    {
        $student = $request->user()->student;
        abort_unless($student && $semester->registration_by_section, 403);
        $data = $request->validate([
            'subject_id' => ['required', 'exists:mon_hoc,id'],
            'reason' => ['required', Rule::in(array_keys(CourseRegistrationRequest::REASONS))],
            'note' => ['nullable', 'string', 'max:1000', 'required_if:reason,other'],
        ]);

        $support = CourseRegistrationRequest::firstOrCreate([
            'student_id' => $student->id,
            'semester_id' => $semester->id,
            'subject_id' => $data['subject_id'],
        ], ['reason' => $data['reason'], 'note' => $data['note'] ?? null]);

        return redirect(route('student.registrations.index', ['semester' => $semester->code]).'#yeu-cau')
            ->with('success', $support->wasRecentlyCreated ? 'Đã gửi yêu cầu hỗ trợ.' : 'Học phần này đã có yêu cầu trong học kỳ.');
    }

    public function index(Request $request)
    {
        $request->validate(['semester_id' => ['nullable', 'integer', 'exists:hoc_ky,id'], 'status' => ['nullable', Rule::in(['pending', 'answered', 'all'])]]);
        $semesterId = $request->integer('semester_id');
        $status = $request->input('status', 'pending');
        $records = CourseRegistrationRequest::with(['semester', 'subject', 'student.user'])
            ->when($semesterId, fn ($query) => $query->where('semester_id', $semesterId))
            ->when($status === 'pending', fn ($query) => $query->whereNull('reviewed_at'))
            ->when($status === 'answered', fn ($query) => $query->whereNotNull('reviewed_at'))
            ->latest()->paginate(20)->withQueryString();

        return view('registrations.requests', [
            'records' => $records,
            'demand' => CourseRegistrationRequest::with(['subject', 'semester'])->whereNull('reviewed_at')
                ->when($semesterId, fn ($query) => $query->where('semester_id', $semesterId))
                ->whereIn('reason', ['full', 'not_offered'])->selectRaw('semester_id, subject_id, COUNT(*) as total')
                ->groupBy('semester_id', 'subject_id')->orderByDesc('total')->get(),
            'semesters' => Semester::orderBy('start_date', 'desc')->get(),
            'semesterId' => $semesterId,
            'status' => $status,
        ]);
    }

    public function answer(Request $request, CourseRegistrationRequest $registrationRequest)
    {
        $data = $request->validate(['response' => ['required', 'string', 'max:1000']]);
        $updated = CourseRegistrationRequest::whereKey($registrationRequest->id)->whereNull('reviewed_at')->update($data + [
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', $updated ? 'Đã lưu phản hồi cho sinh viên.' : 'Yêu cầu đã được phản hồi.');
    }
}
