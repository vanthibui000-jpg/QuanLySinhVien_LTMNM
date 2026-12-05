<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Lecturer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LecturerController extends Controller
{
    public function index()
    {
        $lecturers = Lecturer::with(['user', 'department'])->withCount('courseSections')
            ->orderBy('code')->paginate(20);

        return view('lecturers.index', compact('lecturers'));
    }

    public function create()
    {
        return $this->form(new Lecturer);
    }

    public function edit(Lecturer $lecturer)
    {
        return $this->form($lecturer->load('user'));
    }

    public function store(Request $request)
    {
        $this->save($request, new Lecturer);

        return redirect()->route('lecturers.index')->with('success', 'Đã tạo tài khoản giảng viên.');
    }

    public function update(Request $request, Lecturer $lecturer)
    {
        $this->save($request, $lecturer);

        return redirect()->route('lecturers.index')->with('success', 'Đã cập nhật giảng viên.');
    }

    private function form(Lecturer $lecturer)
    {
        return view('lecturers.form', [
            'lecturer' => $lecturer,
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    private function save(Request $request, Lecturer $lecturer): void
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('giang_vien')->ignore($lecturer->id)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('tai_khoan')->ignore($lecturer->user_id)],
            'department_id' => ['required', 'exists:khoa,id'],
            'password' => [$lecturer->exists ? 'nullable' : 'required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        DB::transaction(function () use ($lecturer, $data) {
            $user = $lecturer->exists ? $lecturer->user : new User(['role' => 'lecturer']);
            $user->fill(['name' => $data['name'], 'email' => $data['email']]);

            if ($data['password'] ?? null) {
                $user->password = $data['password'];
            }

            $user->save();
            $lecturer->fill([
                'user_id' => $user->id,
                'code' => $data['code'],
                'department_id' => $data['department_id'],
            ])->save();
        });
    }
}
