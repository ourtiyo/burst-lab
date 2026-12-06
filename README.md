# Burst Lab

Aplikasi Laravel 12 dengan data presensi sintetis untuk menguji optimasi bertahap pada database, antrean foto, cache, dan PHP-FPM. Kode, data awal, dan skrip pengujian tersedia melalui tag `harness-v1` dan branch `s0`–`s3`.

| Branch | Konfigurasi |
| --- | --- |
| `s0` | Cache database dan pemrosesan foto sinkron |
| `s1` | Indeks komposit, eager loading, dan antrean database |
| `s2` | Cache dan antrean Redis |
| `s3` | OPcache dan 40 worker PHP-FPM |

Gunakan OrbStack dengan Docker Compose, Git, Make, dan Python 3. Catat konfigurasi mesin di [HOST.md](HOST.md). Dump MySQL yang dipakai seluruh skenario ada di `docker/mysql/seed.sql.gz`.

```bash
git switch s0
export DOCKER_CONTEXT=orbstack
make build
make run RUN=1
```

Jalankan setiap run sebagai perintah tersendiri sesuai [protokol](PROTOCOL.md). Hasil ditulis ke folder saudara `../burst-lab-results/`. Untuk pengembangan lokal, `make up` membuka aplikasi di `http://127.0.0.1:18080`. Kredensial dan kunci di konfigurasi Docker khusus untuk data sintetis di mesin lokal.
