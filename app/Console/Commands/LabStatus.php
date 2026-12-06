<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;

class LabStatus extends Command
{
    protected $signature = 'lab:status';

    protected $description = 'Laporkan konfigurasi aktual (JSON)';

    public function handle(): int
    {
        $indexes = collect(Schema::getIndexes('attendances'))
            ->reject(fn (array $index) => $index['primary'])
            ->pluck('name')
            ->values();

        $this->line(json_encode([
            'scenario' => config('lab.scenario'),
            'cache' => config('cache.default'),
            'queue' => config('queue.default'),
            'queue_size' => Queue::size('photos'),
            'attendance_indexes' => $indexes,
        ], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
