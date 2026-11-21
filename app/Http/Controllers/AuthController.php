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
    public function showLoginForm()
    {
        // Học kỳ đang mở đăng ký (nếu có) để hiển thị ở trang đăng nhập
        $openSemester = Semester::open()->orderByDesc('start_date')->first();

        // Tiêu đề thông báo mới nhất cho dải chữ chạy
        $tickerTitles = Announcement::latestFirst()->take(3)->pluck('title');

        return view('auth.login', compact('openSemester', 'tickerTitles'));
    }

    /**
     * 2. Xử lý yêu cầu đăng nhập từ người dùng.
     */
    public function login(Request $request)
    {
        // Validate dữ liệu đầu vào ở phía Server
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $remember = $request->boolean('remember');

        // Thử xác thực với bảng tai_khoan thông qua Eloquent User Model
        if (Auth::attempt($credentials, $remember)) {
            // Tạo lại session ID để bảo mật (chống Session Fixation)
            $request->session()->regenerate();

            $user = Auth::user();

            // Điều hướng theo quyền của tài khoản
            if ($user->role === 'admin') {
                return redirect()->intended(route('admin.dashboard'))
                    ->with('success', 'Đăng nhập quyền Quản trị viên thành công!');
            }

            return redirect()->intended(route('student.dashboard'))
                ->with('success', 'Đăng nhập thành công!');
        }

        // Nếu sai thông tin đăng nhập, quay lại form kèm thông báo lỗi và giữ lại email
        return back()->withErrors([
            'email' => 'Email hoặc mật khẩu không chính xác.',
        ])->onlyInput('email');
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
