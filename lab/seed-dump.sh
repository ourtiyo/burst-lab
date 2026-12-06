#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
DC="docker compose -f docker-compose.yml"
dump=docker/mysql/seed.sql.gz
[[ ! -e $dump ]] || { echo "BERHENTI: dump awal sudah ada"; exit 1; }
tmp=$(mktemp "${dump}.XXXXXX")
trap 'rm -f "$tmp"' EXIT
$DC down -v --remove-orphans
$DC up -d --wait db redis
$DC up -d app
$DC exec -T -u www-data app php artisan migrate:fresh --force --seed --seeder=LabSeeder
$DC exec -T db mysqldump -uroot -proot --single-transaction --skip-dump-date burst | gzip -n > "$tmp"
gzip -t "$tmp"
mv "$tmp" "$dump"
$DC down -v
ls -lh "$dump"
