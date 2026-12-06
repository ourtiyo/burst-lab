<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use Illuminate\Console\Command;

class LabVerifyRun extends Command
{
    protected $signature = 'lab:verify-run {runId}';

    protected $description = 'Hitung presensi k6 yang tersimpan untuk satu run';

    public function handle(): int
    {
        $runId = $this->argument('runId');
        $prefix = strtr($runId, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $attendances = Attendance::whereRaw("client_key LIKE ? ESCAPE '!'", ["bench:{$prefix}:%"]);

        $this->line(json_encode([
            'run_id' => $runId,
            'stored' => (clone $attendances)->count(),
            'photo_done' => (clone $attendances)->where('photo_status', 'done')->count(),
            'photo_pending' => (clone $attendances)->where('photo_status', 'pending')->count(),
            'duplicates' => (clone $attendances)->select('user_id')
                ->groupBy('user_id')->havingRaw('COUNT(*) > 1')->get()->count(),
        ], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
