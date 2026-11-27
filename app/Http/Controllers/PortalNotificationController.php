<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\DormitoryUpdate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PortalNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $notice = $request->user()->notifications()->findOrFail($notification);
        $notice->markAsRead();

        return redirect($notice->data['path']);
    }

    public function announcements(): View
    {
        return view('notifications.announcements', ['announcements' => Announcement::latest('id')->paginate(15)]);
    }

    public function publish(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            Announcement::create([...$data, 'published_by' => $request->user()->id]);
            User::where('is_active', true)->eachById(function (User $user) use ($data): void {
                DormitoryUpdate::record($user, $data['title'], route('announcements.index', absolute: false));
            });
        });

        return back()->with('status', 'Announcement published.');
    }
}
