<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnnouncementController extends Controller
{
    /**
     * 1. Danh sách thông báo (Admin), ghim lên đầu.
     */
    public function index(Request $request)
    {
        $query = Announcement::with(['author', 'courseSection'])->latestFirst();

        if ($request->filled('keyword')) {
            $keyword = trim($request->input('keyword'));
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('content', 'like', "%{$keyword}%");
            });
        }

        $announcements = $query->paginate(10)->withQueryString();

        return view('announcements.index', compact('announcements'));
    }

    /**
     * 2. Form đăng thông báo mới.
     */
    public function create()
    {
        return view('announcements.form', ['announcement' => new Announcement()]);
    }

    /**
     * 3. Lưu thông báo mới, người đăng là Admin đang đăng nhập.
     */
    public function store(Request $request)
    {
        Announcement::create($this->validated($request) + ['user_id' => Auth::id()]);

        return redirect()->route('announcements.index')->with('success', 'Đăng thông báo thành công!');
    }

    /**
     * 4. Form chỉnh sửa thông báo.
     */
    public function edit(Announcement $announcement)
    {
        return view('announcements.form', compact('announcement'));
    }

    /**
     * 5. Cập nhật thông báo.
     */
    public function update(Request $request, Announcement $announcement)
    {
        $announcement->update($this->validated($request));

        return redirect()->route('announcements.index')->with('success', 'Cập nhật thông báo thành công!');
    }

    /**
     * 6. Xóa thông báo.
     */
    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return redirect()->route('announcements.index')->with('success', 'Xóa thông báo thành công!');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề thông báo.',
            'title.max' => 'Tiêu đề không được vượt quá 255 ký tự.',
            'content.required' => 'Vui lòng nhập nội dung thông báo.',
            'content.max' => 'Nội dung quá dài (tối đa 10.000 ký tự).',
        ]);

        $data['is_pinned'] = $request->boolean('is_pinned');

        return $data;
    }
}
