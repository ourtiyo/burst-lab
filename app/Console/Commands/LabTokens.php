<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\LabSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LabTokens extends Command
{
    protected $signature = 'lab:tokens {count=500} {--out=storage/app/tokens.json}';

    protected $description = 'Buat token Sanctum untuk pengguna uji';

    public function handle(): int
    {
        $count = filter_var($this->argument('count'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => LabSeeder::TEST_USERS],
        ]);
        if ($count === false) {
            $this->error('Jumlah token harus sesuai dengan jumlah pengguna uji.');

            return self::FAILURE;
        }

        $users = User::whereBetween('id', [1, $count])->orderBy('id')->get();
        if ($users->count() !== $count) {
            $this->error('Data pengguna uji belum lengkap.');

            return self::FAILURE;
        }

        $path = base_path($this->option('out'));
        $previousUmask = umask(0077);
        try {
            DB::transaction(function () use ($users, $path) {
                $tokens = $users->map(fn (User $user) => $user->createToken('bench')->plainTextToken);
                if (file_put_contents($path, $tokens->toJson(), LOCK_EX) === false) {
                    throw new RuntimeException('File token gagal disimpan.');
                }
            });
        } finally {
            umask($previousUmask);
        }

        $this->info("{$count} token dibuat");

        return self::SUCCESS;
    }
}
