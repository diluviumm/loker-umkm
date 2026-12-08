<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Notifikasi in-app (database channel): lamaran masuk/status berubah/job
 * alert. Daftar + tandai dibaca — diakses semua role yang login.
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $notifications = $user->notifications()->paginate(20);
        $unread = $user->unreadNotifications()->count();

        return view('notifications.index', compact('notifications', 'unread'));
    }

    public function read(string $id)
    {
        $notification = auth()->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        return $url && is_string($url) && str_starts_with($url, '/')
            ? redirect($url)
            : redirect()->route('notifications.index');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai dibaca.');
    }
}
