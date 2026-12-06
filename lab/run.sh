#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
DC=(docker compose -f docker-compose.yml)
RUN="${1:-}"
[[ $RUN =~ ^[1-5]$ ]] || { echo "pemakaian: make run RUN=1..5"; exit 2; }
source docker/scenario.env
S=$LAB_SCENARIO

branch=$(git branch --show-current)
commit=$(git rev-parse HEAD)
[[ $branch == "$S" ]] || { echo "BERHENTI: branch ($branch) ≠ skenario ($S)"; exit 1; }
[[ -z $(git status --porcelain) ]] || { echo "BERHENTI: ada perubahan yang belum di-commit"; exit 1; }
image_sha=$(docker image inspect burst-lab-app --format '{{ index .Config.Labels "lab.git_sha" }}' 2>/dev/null || echo none)
[[ $image_sha == "$commit" ]] || { echo "BERHENTI: image bukan dari commit ini, jalankan: make build"; exit 1; }

# Kondisi daya: baterai boleh, asalkan Low Power Mode mati dan baterai >= 30%.
read_power() {
  local battery_info
  battery_info=$(pmset -g batt)
  power_source=$(sed -nE "1s/.*'(.*)'.*/\1/p" <<<"$battery_info")
  battery_pct=
  if [[ $battery_info =~ ([0-9]+)% ]]; then
    battery_pct=${BASH_REMATCH[1]}
  fi
  low_power=$(pmset -g | awk '
    ($1 == "lowpowermode" || $1 == "powermode") && $2 == 1 { low = 1 }
    END { print low ? 1 : 0 }
  ')
}

read_power
[[ $low_power == 0 ]] || { echo "BERHENTI: Low Power Mode menyala, matikan dulu"; exit 1; }
[[ -z $battery_pct || $battery_pct -ge 30 ]] || { echo "BERHENTI: baterai ${battery_pct}% (< 30%), isi daya dulu"; exit 1; }

OUT="$(cd .. && pwd)/burst-lab-results/$S/run$RUN"
[[ ! -e $OUT ]] || { echo "BERHENTI: $OUT sudah ada (run tidak boleh ditimpa)"; exit 1; }
mkdir -p "$(dirname "$OUT")"
mkdir "$OUT"
RUN_ID="${S}_run${RUN}"

{
  echo "run_id=$RUN_ID"
  echo "commit=$commit"
  echo "branch=$S"
  echo "k6_script_sha=$(git hash-object load/burst.k6.js)"
  echo "seed_sha256=$(shasum -a 256 docker/mysql/seed.sql.gz | cut -d ' ' -f 1)"
  echo "docker_context=$(docker context show)"
  docker info --format 'docker_engine={{.ServerVersion}} vm_cpu={{.NCPU}} vm_memory_bytes={{.MemTotal}}'
  echo "mulai=$(date -u +%FT%TZ)"
  echo "daya_mulai=$power_source baterai=${battery_pct:-na}% low_power_mode=$low_power"
  cat docker/scenario.env
} > "$OUT/meta.txt"

bash lab/reset.sh    2>&1 | tee "$OUT/reset.log"
bash lab/verify.sh   2>&1 | tee "$OUT/verify.log"
bash lab/cooldown.sh 2>&1 | tee "$OUT/cooldown.log"

(
  while :; do
    date -u +%FT%TZ
    ids=$(docker ps --filter label=com.docker.compose.project=burst-lab -q)
    if [[ -n $ids ]]; then
      docker stats --no-stream --format '{{.Name}},{{.CPUPerc}},{{.MemUsage}}' $ids
    fi
  done
) > "$OUT/stats.log" 2>&1 &
sampler=$!
stop_sampler() {
  kill "$sampler" 2>/dev/null || true
  wait "$sampler" 2>/dev/null || true
}
trap stop_sampler EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

echo "k6_mulai=$(date -u +%FT%TZ)" >> "$OUT/meta.txt"
k6_status=0
LAB_OUT="$OUT" "${DC[@]}" --profile load run --rm --no-deps --user "$(id -u):$(id -g)" \
  -e RUN_ID="$RUN_ID" -e BASE_URL=http://nginx -e K6_NO_USAGE_REPORT=true \
  k6 run --summary-export /out/summary.json /load/burst.k6.js 2>&1 | tee "$OUT/k6.log" || k6_status=$?
echo "k6_exit=$k6_status" >> "$OUT/meta.txt"
stop_sampler
trap - EXIT

queue_size=-1
for i in $(seq 1 120); do
  status=$("${DC[@]}" exec -T -u www-data app php artisan lab:status)
  queue_size=$(python3 -c 'import json,sys; print(json.load(sys.stdin)["queue_size"])' <<<"$status")
  [[ $queue_size == 0 ]] && break
  sleep 1
done
"${DC[@]}" exec -T -u www-data app php artisan lab:verify-run "$RUN_ID" | tee "$OUT/transactions.json"
"${DC[@]}" logs --no-color > "$OUT/docker.log" 2>&1
echo "selesai=$(date -u +%FT%TZ)" >> "$OUT/meta.txt"
read_power
echo "daya_selesai=$power_source baterai=${battery_pct:-na}% low_power_mode=$low_power" >> "$OUT/meta.txt"

[[ $k6_status == 0 && -s $OUT/summary.json ]] ||
  { echo "BERHENTI: k6 gagal atau ringkasannya tidak tersedia"; exit 1; }
[[ $queue_size == 0 ]] || { echo "BERHENTI: antrean foto belum habis"; exit 1; }
python3 -c '
import json, sys
with open(sys.argv[1]) as f:
    d = json.load(f)
if d["photo_pending"] or d["duplicates"] or d["stored"] != d["photo_done"]:
    sys.exit("BERHENTI: verifikasi transaksi tidak lulus")
' "$OUT/transactions.json"

echo "RUN $RUN_ID SELESAI → $OUT"
