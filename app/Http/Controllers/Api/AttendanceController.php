<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessAttendancePhoto;
use App\Models\Attendance;
use App\Models\DataVersion;
use App\Models\Leave;
use App\Models\MobileLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class AttendanceController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:in,out',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'client_key' => 'required|string|max:100',
            'photo' => 'required|image|mimes:jpeg|max:2048',
        ]);
        $user = $request->user();
        $today = now()->toDateString();

        $raw = null;

        try {
            $attendance = DB::transaction(function () use ($user, $data, $today, $request, &$raw) {
                // Serialize writes for this user while keeping the S0 transaction tables unindexed.
                User::whereKey($user->id)->lockForUpdate()->firstOrFail(['id']);

                if (Leave::where('user_id', $user->id)->where('start_date', '<=', $today)->where('end_date', '>=', $today)->exists()) {
                    return response()->json(['message' => 'Sedang cuti'], 422);
                }

                $existing = Attendance::where('user_id', $user->id)->where('client_key', $data['client_key'])->first();
                if ($existing) {
                    return response()->json($existing, 200);
                }

                if (Attendance::where('user_id', $user->id)->where('date', $today)->where('type', $data['type'])->exists()) {
                    return response()->json(['message' => 'Sudah presensi'], 409);
                }

                $raw = $request->file('photo')->store('photos/raw');
                if ($raw === false) {
                    throw new RuntimeException('Foto presensi gagal disimpan.');
                }

                $attendance = Attendance::create([
                    'user_id' => $user->id, 'date' => $today, 'type' => $data['type'],
                    'recorded_at' => now(), 'latitude' => $data['latitude'], 'longitude' => $data['longitude'],
                    'client_key' => $data['client_key'], 'photo_raw' => $raw,
                ]);
                MobileLog::create([
                    'user_id' => $user->id, 'action' => 'attendance.store',
                    'payload' => ['attendance_id' => $attendance->id, 'ip' => $request->ip()], 'created_at' => now(),
                ]);
                DataVersion::where('user_id', $user->id)->where('key', 'attendance')->increment('version');

                return $attendance;
            });
        } catch (Throwable $error) {
            if ($raw) {
                Storage::delete($raw);
            }

            throw $error;
        }

        if (! $attendance instanceof Attendance) {
            return $attendance;
        }

        ProcessAttendancePhoto::dispatch($attendance->id)->onQueue('photos');

        return response()->json($attendance->fresh(), 201);
    }

    public function history(Request $request)
    {
        return Attendance::where('user_id', $request->user()->id)
            ->orderByDesc('date')->take(30)
            ->get(['date', 'type', 'recorded_at', 'photo_status']);
    }
}
