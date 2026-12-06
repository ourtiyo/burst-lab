#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
DC="docker compose -f docker-compose.yml"
source docker/scenario.env

STATUS=$($DC exec -T -u www-data app php artisan lab:status)
FPM_INFO=$($DC exec -T app php-fpm -i 2>/dev/null)
FPM_POOL=$($DC exec -T app php-fpm -tt 2>&1)
OPCACHE=$(awk -F ' => ' '/^opcache.enable =>/{print $2}' <<<"$FPM_INFO")
WORKERS=$(awk -F ' = ' '/pm.max_children = /{print $2}' <<<"$FPM_POOL")
ACTUAL=$(python3 -c 'import json, sys; d = json.load(sys.stdin); print(d["scenario"], d["cache"], d["queue"], d["queue_size"], len(d["attendance_indexes"]))' <<<"$STATUS")
read -r S_SCENARIO S_CACHE S_QUEUE S_QSIZE S_IDX <<<"$ACTUAL"

WANT_OPC=$([[ $LAB_OPCACHE == 1 ]] && echo On || echo Off)
WANT_IDX=$([[ $LAB_SCENARIO == s0 ]] && echo 0 || echo 2)

printf '%-16s %-10s %-10s\n' komponen target aktual
printf '%-16s %-10s %-10s\n' skenario "$LAB_SCENARIO" "$S_SCENARIO"
printf '%-16s %-10s %-10s\n' cache "$CACHE_STORE" "$S_CACHE"
printf '%-16s %-10s %-10s\n' queue "$QUEUE_CONNECTION" "$S_QUEUE"
printf '%-16s %-10s %-10s\n' opcache "$WANT_OPC" "$OPCACHE"
printf '%-16s %-10s %-10s\n' fpm_workers "$LAB_FPM_WORKERS" "$WORKERS"
printf '%-16s %-10s %-10s\n' indeks_presensi "$WANT_IDX" "$S_IDX"
printf '%-16s %-10s %-10s\n' antrean 0 "$S_QSIZE"

ok=1
[[ $S_SCENARIO == "$LAB_SCENARIO" ]] || ok=0
[[ $S_CACHE == "$CACHE_STORE" ]] || ok=0
[[ $S_QUEUE == "$QUEUE_CONNECTION" ]] || ok=0
[[ $OPCACHE == "$WANT_OPC" ]] || ok=0
[[ $WORKERS == "$LAB_FPM_WORKERS" ]] || ok=0
[[ $S_QSIZE == 0 ]] || ok=0
[[ $S_IDX == "$WANT_IDX" ]] || ok=0
[[ $ok == 1 ]] && echo "VERIFIKASI OK" || { echo "BERHENTI: konfigurasi tidak sesuai"; exit 1; }
