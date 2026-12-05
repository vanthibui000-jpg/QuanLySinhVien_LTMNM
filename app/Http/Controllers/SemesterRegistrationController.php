<?php

namespace App\Http\Controllers;

use App\Models\RegistrationPeriod;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SemesterRegistrationController extends Controller
{
    public function edit(Request $request, Semester $semester)
    {
        $studentId = $request->integer('student_id');
        $semester->load('registrationPeriods');

        return view('semesters.registration', [
            'semester' => $semester,
            'students' => Student::with('user:id,name')->orderBy('student_code')->get(['id', 'user_id', 'student_code']),
            'studentId' => $studentId,
            'condition' => $semester->registrationConditions()->where('student_id', $studentId)->first(),
        ]);
    }

    public function updateMode(Request $request, Semester $semester)
    {
        $data = $request->validate(['registration_by_section' => ['required', 'boolean']]);
        $semester->update($data + ['is_registration_open' => false]);

        return back()->with('success', 'Đã cập nhật cách đăng ký của học kỳ.');
    }

    public function storePeriod(Request $request, Semester $semester)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(RegistrationPeriod::LABELS))],
            'opens_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'closes_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:opens_at'],
            'enrollment_year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
        $data['opens_at'] = Carbon::parse($data['opens_at']);
        $data['closes_at'] = Carbon::parse($data['closes_at']);

        DB::transaction(function () use ($semester, $data) {
            $semester = Semester::lockForUpdate()->findOrFail($semester->id);
            $overlap = $semester->registrationPeriods()->where('opens_at', '<', $data['closes_at'])
                ->where('closes_at', '>', $data['opens_at'])
                ->when($data['enrollment_year'] ?? null, fn ($query, $year) => $query
                    ->where(fn ($scope) => $scope->whereNull('enrollment_year')->orWhere('enrollment_year', $year)))
                ->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['opens_at' => 'Thời gian trùng một đợt áp dụng cho cùng sinh viên.']);
            }

            $semester->registrationPeriods()->create($data);
        }, 5);

        return back()->with('success', 'Đã thêm đợt đăng ký.');
    }

    public function destroyPeriod(Semester $semester, RegistrationPeriod $period)
    {
        abort_unless((int) $period->semester_id === $semester->id, 404);
        DB::transaction(function () use ($semester, $period) {
            Semester::lockForUpdate()->findOrFail($semester->id);
            $period->delete();
        }, 5);

        return back()->with('success', 'Đã xóa đợt đăng ký.');
    }

    public function updateCondition(Request $request, Semester $semester)
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:sinh_vien,id'],
            'hold_reason' => ['nullable', 'string', 'max:500'],
            'minimum_credits' => ['nullable', 'integer', 'between:0,200'],
            'maximum_credits' => ['nullable', 'integer', 'between:0,200', Rule::when($request->filled('minimum_credits'), 'gte:minimum_credits')],
            'fees_paid' => ['nullable', 'boolean'],
        ]);

        $semester->registrationConditions()->updateOrCreate(['student_id' => $data['student_id']], [
            'hold_reason' => $data['hold_reason'] ?? null,
            'minimum_credits' => $data['minimum_credits'] ?? null,
            'maximum_credits' => $data['maximum_credits'] ?? null,
            'fees_paid' => $request->boolean('fees_paid'),
        ]);

        return redirect()->route('semester-registration.edit', [$semester, 'student_id' => $data['student_id']])
            ->with('success', 'Đã lưu điều kiện đăng ký của sinh viên.');
    }
}
