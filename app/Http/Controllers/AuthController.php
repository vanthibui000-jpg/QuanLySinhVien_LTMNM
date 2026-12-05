<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * 1. Hiển thị giao diện đăng nhập.
     */
    public function showLoginForm(Request $request)
    {
        // Học kỳ đang mở đăng ký (nếu có) để hiển thị ở trang đăng nhập
        $openSemester = Semester::publishedRegistration()->orderByDesc('start_date')->first();

        // Tiêu đề thông báo mới nhất cho dải chữ chạy
        $tickerTitles = Announcement::whereNull('course_section_id')->latestFirst()->take(3)->pluck('title');

        $quickLoginRoles = array_keys($this->localQuickLoginAccounts($request));

        return view('auth.login', compact('openSemester', 'tickerTitles', 'quickLoginRoles'));
    }

    /**
     * 2. Xử lý yêu cầu đăng nhập từ người dùng.
     */
    public function login(Request $request)
    {
        $quickLogin = $request->has('quick_login');
        if ($quickLogin) {
            $accounts = $this->localQuickLoginAccounts($request);
            $role = $request->input('quick_login');
            abort_unless(is_string($role) && isset($accounts[$role]), 404);

            $credentials = $accounts[$role] + ['role' => $role];
        } else {
            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ], [
                'email.required' => 'Vui lòng nhập địa chỉ email.',
                'email.email' => 'Địa chỉ email không đúng định dạng.',
                'password.required' => 'Vui lòng nhập mật khẩu.',
            ]);
        }

        // Thử xác thực với bảng tai_khoan thông qua Eloquent User Model
        if (Auth::attempt($credentials, ! $quickLogin && $request->boolean('remember'))) {
            // Tạo lại session ID để bảo mật (chống Session Fixation)
            $request->session()->regenerate();

            $user = Auth::user();

            return redirect()->intended(route($user->dashboardRoute()));
        }

        if ($quickLogin) {
            return back()->withErrors(['quick_login' => 'Không thể đăng nhập nhanh bằng tài khoản này.']);
        }

        // Nếu sai thông tin đăng nhập, quay lại form kèm thông báo lỗi và giữ lại email
        return back()->withErrors([
            'email' => 'Email hoặc mật khẩu không chính xác.',
        ])->onlyInput('email');
    }

    private function localQuickLoginAccounts(Request $request): array
    {
        if (! app()->isLocal()
            || ! in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            || ! in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]'], true)) {
            return [];
        }

        return array_filter(config('auth.local_quick_login'), fn (array $account) => filled($account['email']) && filled($account['password']));
    }

    /**
     * 3. Xử lý đăng xuất.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        // Hủy session hiện tại và tạo mới CSRF token
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Bạn đã đăng xuất khỏi hệ thống.');
    }

    /**
     * 4. Trang tổng quan dành cho Sinh viên sau khi đăng nhập.
     */
    public function studentDashboard()
    {
        // Lấy thông tin tài khoản đang đăng nhập kèm hồ sơ sinh viên và lớp học bằng Eloquent
        $user = Auth::user()->load('student.classroom');

        return view('student.dashboard', compact('user'));
    }
}
