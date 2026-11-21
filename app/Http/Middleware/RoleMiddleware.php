<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Kiểm tra quyền truy cập của người dùng dựa trên cột 'role' trong bảng tai_khoan.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles  Danh sách các quyền được phép truy cập (ví dụ: 'admin', 'student')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // 1. Nếu chưa đăng nhập thì chuyển hướng về trang login
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // 2. Kiểm tra xem role của người dùng có nằm trong danh sách các quyền cho phép không
        if (!in_array($user->role, $roles, true)) {
            abort(403, 'Bạn không có quyền truy cập vào chức năng này.');
        }

        return $next($request);
    }
}
