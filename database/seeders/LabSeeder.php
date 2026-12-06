<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LabSeeder extends Seeder
{
    const USERS = 2000;       // total pegawai

    const TEST_USERS = 500;   // id 1..500 dipakai k6 (tidak pernah cuti)

    const DAYS = 90;          // riwayat presensi

    public function run(): void
    {
        $f = Factory::create('id_ID');
        $f->seed(2026);
        $base = CarbonImmutable::parse('2026-12-01 00:00:00');   // tanggal acuan tetap
        $pwd = Hash::make('password');
        $now = $base->toDateTimeString();

        $this->chunked('units', array_map(fn ($i) => [
            'name' => "Unit {$i}", 'address' => $f->address(), 'created_at' => $now, 'updated_at' => $now,
        ], range(1, 50)));

        $this->chunked('users', array_map(fn ($i) => [
            'nip' => sprintf('1990%08d', $i), 'name' => $f->name(), 'email' => "pegawai{$i}@lab.test",
            'password' => $pwd, 'unit_id' => ($i % 50) + 1, 'created_at' => $now, 'updated_at' => $now,
        ], range(1, self::USERS)));

        $rows = [];
        foreach (range(1, self::USERS) as $u) {
            foreach (['attendance', 'profile'] as $k) {
                $rows[] = ['user_id' => $u, 'key' => $k, 'version' => 1, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        $this->chunked('data_versions', $rows);

        $this->chunked('announcements', array_map(fn ($i) => [
            'unit_id' => $i % 3 === 0 ? null : ($i % 50) + 1, 'title' => $f->sentence(4), 'body' => $f->paragraph(),
            'created_at' => $base->subMinutes($i * 37)->toDateTimeString(), 'updated_at' => $now,
        ], range(1, 200)));

        $rows = [];
        foreach (range(1, self::USERS) as $u) {
            foreach (range(1, 30) as $j) {
                $rows[] = ['user_id' => $u, 'sender_id' => $f->numberBetween(1, self::USERS), 'title' => $f->sentence(3),
                    'body' => $f->sentence(12), 'read_at' => $j % 3 ? $now : null,
                    'created_at' => $base->subHours($j * 7)->toDateTimeString(), 'updated_at' => $now];
            }
            if (count($rows) >= 5000) {
                $this->chunked('user_notifications', $rows);
                $rows = [];
            }
        }
        $this->chunked('user_notifications', $rows);

        $rows = [];
        foreach (range(self::TEST_USERS + 1, self::USERS) as $u) {
            for ($j = 0, $n = $f->numberBetween(0, 3); $j < $n; $j++) {
                $start = $base->subDays($f->numberBetween(1, 80));
                $rows[] = ['user_id' => $u, 'start_date' => $start->toDateString(),
                    'end_date' => $start->addDays($f->numberBetween(1, 5))->toDateString(),
                    'type' => 'cuti', 'created_at' => $now, 'updated_at' => $now];
            }
        }
        $this->chunked('leaves', $rows);

        $att = [];
        $logs = [];
        $id = 0;
        foreach (range(1, self::DAYS) as $d) {
            $day = $base->subDays($d);
            if ($day->isWeekend()) {
                continue;
            }
            foreach (range(1, self::USERS) as $u) {
                foreach (['in' => 7, 'out' => 16] as $type => $hour) {
                    $id++;
                    $at = $day->setTime($hour, $f->numberBetween(0, 59))->toDateTimeString();
                    $att[] = ['id' => $id, 'user_id' => $u, 'date' => $day->toDateString(), 'type' => $type,
                        'recorded_at' => $at, 'latitude' => -0.4675, 'longitude' => 117.1563,
                        'client_key' => "seed:{$u}:{$day->toDateString()}:{$type}",
                        'photo_raw' => null, 'photo_path' => "photos/processed/seed-{$id}.jpg",
                        'photo_hash' => null, 'photo_status' => 'done', 'created_at' => $at, 'updated_at' => $at];
                    $logs[] = ['user_id' => $u, 'action' => 'attendance.store',
                        'payload' => json_encode(['attendance_id' => $id]), 'created_at' => $at];
                }
            }
            $this->chunked('attendances', $att);
            $att = [];
            $this->chunked('mobile_logs', $logs);
            $logs = [];
        }
    }

    private function chunked(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 1000) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}
