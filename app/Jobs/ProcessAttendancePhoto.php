<?php

namespace App\Jobs;

use App\Models\Attendance;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ProcessAttendancePhoto implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $attendanceId) {}

    public function handle(): void
    {
        $a = Attendance::findOrFail($this->attendanceId);
        $src = Storage::path($a->photo_raw);

        $img = imagecreatefromjpeg($src);
        $small = imagescale($img, 640);
        ob_start();
        imagejpeg($small, null, 70);
        $out = 'photos/processed/' . basename($a->photo_raw);
        Storage::put($out, ob_get_clean());
        imagedestroy($img);
        imagedestroy($small);

        $a->update([
            'photo_path'   => $out,
            'photo_hash'   => hash_file('sha256', $src),
            'photo_status' => 'done',
        ]);
    }
}
