# Burst Lab

Aplikasi Laravel 12 dengan data presensi sintetis untuk menguji optimasi bertahap pada database, antrean foto, cache, dan PHP-FPM. Skenario pengujian tersedia di branch `s0`–`s3` dan `s3a`. Tag `harness-v1` menandai versi skrip pengujian yang dipakai bersama.

| Branch | Konfigurasi |
| --- | --- |
| `s0` | Cache database, pemrosesan foto sinkron, OPcache mati, 20 worker FPM |
| `s1` | S0 dengan indeks komposit, eager loading, dan antrean database |
| `s2` | S1 dengan cache dan antrean Redis |
| `s3` | S2 dengan OPcache aktif dan 40 worker FPM |
| `s3a` | S2 dengan OPcache aktif dan 20 worker FPM |

S3a adalah skenario tambahan untuk memisahkan efek OPcache dari efek jumlah worker. Bandingkan S2 dengan S3a untuk perubahan OPcache, lalu S3a dengan S3 untuk perubahan dari 20 ke 40 worker.

## Menjalankan pengujian

Gunakan OrbStack dengan Docker Compose, Git, Make, dan Python 3. Baterai harus minimal 30% dan Low Power Mode harus mati. Catat konfigurasi mesin yang dipakai. [Catatan host](https://github.com/ourtiyo/burst-lab/blob/harness-v1/HOST.md)

```bash
git clone https://github.com/ourtiyo/burst-lab.git
cd burst-lab
export DOCKER_CONTEXT=orbstack
git switch s0
make build
make run RUN=1
```

Jalankan lima run per skenario, `RUN=1` sampai `RUN=5`, satu perintah per run. Periksa verifikasi, cooldown, dan hasil transaksi sebelum lanjut. Jalankan `make build` setiap kali berpindah branch. Semua skenario memulihkan dump MySQL yang sama dari `docker/mysql/seed.sql.gz`. [Protokol pengujian](https://github.com/ourtiyo/burst-lab/blob/harness-v1/PROTOCOL.md)

Hasil ditulis ke `../burst-lab-results/<skenario>/run<n>/`. File `summary.json` berisi throughput, latensi dan error per endpoint, serta proporsi request di atas 2 detik. File `transactions.json` mencatat presensi, foto, dan duplikasi. Sumber daya dan persentase baterai dicatat di `meta.txt`.

Hasil mentah 25 run yang dilaporkan dalam naskah (S0, S1, S2, S3a, dan S3, masing-masing lima run) tersedia di branch [`data`](https://github.com/ourtiyo/burst-lab/tree/data/results), folder `results/`.

Untuk pengembangan lokal, jalankan `make build` lalu `make up` dan buka `http://127.0.0.1:18080`. Kredensial dan kunci Docker khusus untuk data sintetis di mesin lokal.
