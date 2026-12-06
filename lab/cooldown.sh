#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

containers=$(docker compose -f docker-compose.yml ps --status running -q)
[[ $(wc -w <<<"$containers") -eq 5 ]] || { echo "BERHENTI: lima layanan lab harus berjalan"; exit 1; }

stable=0
for n in $(seq 1 600); do
  # Docker accepts one ID per argument.
  sample=$(docker stats --no-stream --format '{{.Name}} {{.CPUPerc}}' $containers)
  if awk '
    $2 !~ /^[0-9]+([.][0-9]+)?%$/ { bad = 1 }
    $2 + 0 >= ($1 ~ /redis/ ? 10 : 5) { bad = 1 }
    END { exit !(NR == 5 && !bad) }
  ' <<<"$sample"; then
    stable=$((stable + 1))
  else
    stable=0
  fi
  if (( n % 15 == 0 )); then
    echo "sampel=$n stabil=$stable"
  fi
  if (( stable >= 60 )); then
    echo "COOLDOWN OK (sampel=$n)"
    exit 0
  fi
done
echo "BERHENTI: cooldown tidak tercapai"
exit 1
