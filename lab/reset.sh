#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
DC="docker compose -f docker-compose.yml"
step() { printf '\n== [%s] %s ==\n' "$(date -u +%H:%M:%S)" "$*"; }

dump=docker/mysql/seed.sql.gz
[[ -s $dump ]] || { echo "BERHENTI: dump awal tidak ditemukan"; exit 1; }

step "1. Hapus semua kontainer dan volume"
$DC down -v --remove-orphans
rm -f runtime/tokens.json

step "2. Nyalakan MySQL dan Redis, pulihkan dump"
$DC up -d --wait db redis
gunzip -c "$dump" | $DC exec -T db mysql -uroot -proot burst

step "3. Nyalakan app, worker, nginx"
$DC up -d --no-build app queue nginx
for i in $(seq 1 60); do
  if $DC exec -T app sh -c 'SCRIPT_NAME=/fpm-ping SCRIPT_FILENAME=/fpm-ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000' 2>/dev/null | grep -q pong \
     && curl -fsS -o /dev/null http://127.0.0.1:18080/robots.txt; then break; fi
  sleep 2
  [[ $i == 60 ]] && { echo "BERHENTI: app/nginx tidak siap"; exit 1; }
done

step "4. Migrasi milik skenario (S1–S3 menambah indeks)"
$DC exec -T -u www-data app php artisan migrate --force

step "5. Token untuk 500 pengguna uji"
mkdir -p runtime
$DC exec -T -u www-data app php artisan lab:tokens 500 --out=storage/app/tokens.json
$DC cp app:/var/www/storage/app/tokens.json runtime/tokens.json
chmod 600 runtime/tokens.json

step "6. Restart worker (membaca konfigurasi terbaru)"
$DC restart queue
$DC ps --status running --services | grep -qx queue
echo "reset selesai"
