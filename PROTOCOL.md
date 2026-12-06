# Protokol pengujian burst-lab

## Indikator bottleneck dan metrik utama

Ditetapkan sebelum run resmi pertama.

- **Batas layanan (SLO):** 2 detik per request.
- **Metrik utama:** p95 dan p99 latensi per endpoint (home, attendance, history, sync), proporsi request di atas 2 detik (`slow_over_2s`), throughput (req/s), dan error rate.
- **Bottleneck dinyatakan ada** jika CPU sebuah kontainer mendekati batasnya (rata-rata ≥ 90% dari batas selama beban) **dan** antrean menurut Little's Law (L = X·W̄) jauh melebihi jumlah worker FPM.
- **CPU** diukur dengan `docker stats` (satu sampel ±2 detik). Nilai sesaat dapat sedikit melebihi batas karena cara pengambilan sampel; yang dilaporkan adalah rata-rata dan persentil 95, bukan puncak mutlak.
- **Timeout klien** 60 detik, sama di semua skenario.
- **Daya:** baterai atau listrik, Low Power Mode mati, baterai ≥ 30%. Dicatat di `meta.txt`.
- **Kebenaran transaksi:** setiap run wajib 500 presensi tersimpan, 0 foto tertunda, 0 duplikat.


## 4. Membuat branch skenario S0–S3

### S0: kondisi awal

```bash
git switch -c s0 harness-v1
```

Tidak ada perubahan. `docker/scenario.env` sudah berisi nilai S0.

### S1: optimasi database + antrean async

```bash
git switch -c s1 s0
php artisan make:migration add_s1_indexes
```

Isi migrasi:

```php
public function up(): void
{
    Schema::table('attendances', function (Blueprint $t) {
        $t->index(['user_id', 'date', 'type'], 'att_user_date_type');
        $t->index('client_key', 'att_client_key');
    });
    Schema::table('leaves', fn (Blueprint $t) => $t->index(['user_id', 'start_date', 'end_date'], 'leave_user_range'));
    Schema::table('user_notifications', fn (Blueprint $t) => $t->index(['user_id', 'created_at'], 'notif_user_created'));
    Schema::table('data_versions', fn (Blueprint $t) => $t->index(['user_id', 'key'], 'ver_user_key'));
}

public function down(): void
{
    Schema::table('attendances', function (Blueprint $t) { $t->dropIndex('att_user_date_type'); $t->dropIndex('att_client_key'); });
    Schema::table('leaves', fn (Blueprint $t) => $t->dropIndex('leave_user_range'));
    Schema::table('user_notifications', fn (Blueprint $t) => $t->dropIndex('notif_user_created'));
    Schema::table('data_versions', fn (Blueprint $t) => $t->dropIndex('ver_user_key'));
}
```

Di `HomeController`, ubah satu baris:

```php
$notifications = UserNotification::with('sender:id,name')->where('user_id', $user->id)
```

Di `docker/scenario.env`:

```
LAB_SCENARIO=s1
QUEUE_CONNECTION=database
```

```bash
git add -A && git commit -m "S1: indeks komposit, eager loading, antrean database"
```

### S2: Redis untuk cache dan antrean

```bash
git switch -c s2 s1
sed -i '' -e 's/^LAB_SCENARIO=.*/LAB_SCENARIO=s2/' -e 's/^CACHE_STORE=.*/CACHE_STORE=redis/' -e 's/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=redis/' docker/scenario.env
git commit -am "S2: cache dan antrean Redis"
```

### S3: tuning runtime

```bash
git switch -c s3 s2
sed -i '' -e 's/^LAB_SCENARIO=.*/LAB_SCENARIO=s3/' -e 's/^LAB_OPCACHE=.*/LAB_OPCACHE=1/' -e 's/^LAB_FPM_WORKERS=.*/LAB_FPM_WORKERS=40/' docker/scenario.env
git commit -am "S3: OPcache hidup dan 40 worker FPM"
```

### Cek perbedaan antarskenario

```bash
git diff --stat s0 s1    # migrasi, HomeController, scenario.env
git diff s1 s2           # hanya scenario.env
git diff s2 s3           # hanya scenario.env
git diff --stat s0 s3 -- lab load docker/php docker/nginx docker/mysql docker-compose.yml   # harus KOSONG
```

Perintah terakhir **harus kosong**. Itu bukti bahwa skrip uji, beban, dan Docker identik di semua skenario.

---

## 5. Menjalankan pengujian per tahap

Setiap tahap (skenario) dijalankan sendiri, dan **setiap run dijalankan satu per satu**. Satu run makan waktu sekitar 8–10 menit.

### Langkah tiap tahap

```bash
cd ~/Sites/Laravel/penelitian/burst-lab
export DOCKER_CONTEXT=orbstack
git switch s0              # ganti s0 / s1 / s2 / s3
make build                 # wajib setiap pindah branch
```

Lalu jalankan run 1 sampai 5, **satu perintah per run**:

```bash
make run RUN=1
```

Setelah run selesai, cek tiga hal di terminal:
1. `VERIFIKASI OK` muncul di bagian verify.
2. `COOLDOWN OK` muncul.
3. Ringkasan k6 tampil, dan `transactions.json` menunjukkan `photo_pending: 0`.

Jika ketiganya sesuai, lanjut `make run RUN=2`, dan seterusnya sampai `RUN=5`.

### Urutan tahap

| Tahap | Perintah | Hasil |
|---|---|---|
| 1 | `git switch s0 && make build`, lalu `make run RUN=1` … `RUN=5` | `burst-lab-results/s0/run1..5` |
| 2 | `git switch s1 && make build`, lalu `make run RUN=1` … `RUN=5` | `burst-lab-results/s1/run1..5` |
| 3 | `git switch s2 && make build`, lalu `make run RUN=1` … `RUN=5` | `burst-lab-results/s2/run1..5` |
| 4 | `git switch s3 && make build`, lalu `make run RUN=1` … `RUN=5` | `burst-lab-results/s3/run1..5` |

Tahap boleh dikerjakan di hari yang berbeda. Tidak ada efek antartahap karena setiap run diawali reset penuh. Yang penting, kondisi Mac sama setiap kali: aplikasi berat ditutup, alokasi OrbStack tidak diubah, Low Power Mode mati, dan baterai minimal 30% (run otomatis ditolak jika tidak terpenuhi). Pengujian boleh memakai daya baterai; sumber daya dicatat di `meta.txt` setiap run.

### Isi folder satu run

```
burst-lab-results/s1/run3/
├── meta.txt           ← commit, branch, hash skrip k6, waktu, isi scenario.env
├── reset.log
├── verify.log         ← tabel target vs aktual
├── cooldown.log
├── stats.log          ← CPU dan RAM tiap kontainer per detik selama k6
├── k6.log
├── summary.json       ← ringkasan k6 (throughput, p95, p99, error)
├── transactions.json  ← presensi yang benar-benar tersimpan
└── docker.log
```

### Setelah 20 run selesai

Kabari Claude. Folder `burst-lab-results/` berada di dalam folder penelitian, jadi Claude bisa langsung:
- memeriksa bahwa semua run memakai prosedur dan commit yang benar;
- menghitung throughput, latensi, error, CPU, Little's Law, Mann–Whitney, dan CI 95%;
- memperbarui tabel, grafik, dan teks naskah.

---

## 6. Aturan selama pengujian

1. **Jangan mengubah file** di branch `s0`–`s3` setelah run pertama. Jika terpaksa memperbaiki skrip, perbaiki di `s0`, merge ke `s1` → `s2` → `s3`, lalu **ulangi semua run** yang sudah dijalankan.
2. **Jangan menghapus atau mengulang run** yang k6-nya sudah berjalan, apa pun hasilnya. Error tinggi di S0 itu normal dan justru bagian dari temuan.
3. Run **boleh diulang** hanya jika berhenti **sebelum k6 berjalan** (gagal di reset, verify, atau cooldown). Hapus foldernya dulu, lalu jalankan lagi:
   ```bash
   mv ../burst-lab-results/s1/run3 ../burst-lab-results/_gagal_s1_run3_$(date +%H%M)
   ```
   Catat kejadiannya, karena run gagal tetap disebut di naskah.
4. **Jangan memakai `docker-compose.dev.yml`** selama pengujian, dan jangan mengirim request manual ke API di antara run.
5. **Jangan mengubah alokasi OrbStack**, dan jangan menjalankan aplikasi berat selama run.

---
