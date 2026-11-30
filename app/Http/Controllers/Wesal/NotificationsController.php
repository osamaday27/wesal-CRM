<?php

namespace App\Http\Controllers\Wesal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class NotificationsController extends Controller
{
    /** Lists only the current user's notifications (no cross-user access possible). */
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->latest()->paginate(20);
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return view('notifications.index', compact('notifications'));
    }

    /** Signed, per-user download of a generated export file. */
    public function download(Request $request, string $file)
    {
        abort_unless((int) $request->query('user') === (int) $request->user()->id, 403);

        $path = 'exports/' . $request->user()->id . '/' . basename($file);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }
}
