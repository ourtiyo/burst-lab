<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\DataVersion;
use App\Models\Leave;
use App\Models\Unit;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $today = now()->toDateString();

        $unit = Cache::remember("unit:{$user->unit_id}", 300, fn () => Unit::find($user->unit_id));

        $announcements = Cache::remember("announcements:{$user->unit_id}", 300, fn () => Announcement::where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $user->unit_id))
            ->latest()->take(5)->get());

        $notifications = UserNotification::where('user_id', $user->id)   // S1: tambah ->with('sender:id,name')
            ->latest()->take(10)->get()
            ->map(fn ($n) => [
                'id' => $n->id, 'title' => $n->title, 'read' => (bool) $n->read_at,
                'sender' => $n->sender->name,                                // N+1 di kondisi awal
            ]);

        return [
            'profile' => ['nip' => $user->nip, 'name' => $user->name, 'unit' => $unit?->name],
            'today' => Attendance::where('user_id', $user->id)->where('date', $today)->get(['type', 'recorded_at', 'photo_status']),
            'on_leave' => Leave::where('user_id', $user->id)->where('start_date', '<=', $today)->where('end_date', '>=', $today)->exists(),
            'announcements' => $announcements,
            'notifications' => $notifications,
            'versions' => DataVersion::where('user_id', $user->id)->pluck('version', 'key'),
        ];
    }
}
