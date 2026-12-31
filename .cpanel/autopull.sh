#!/bin/bash
# ═══════════════════════════════════════════════════════════════
# SENTRA SAGARA KLIMA CMS — autopull untuk cron cPanel (TIER 2)
# ═══════════════════════════════════════════════════════════════
# Cron line di cPanel → Cron Jobs (ganti sesuai Repository Path Anda):
#   /bin/bash /home/USER/repositories/komprenusa/.cpanel/autopull.sh
# Kerja: cek origin → jika ada commit baru → hard reset → deploy.
# Tidak melakukan apa-apa bila sudah sinkron (aman dipanggil tiap 15 menit).
set -euo pipefail

REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$REPO"

BRANCH="$(git rev-parse --abbrev-ref HEAD 2>/dev/null || echo main)"
[ "$BRANCH" = "HEAD" ] && BRANCH=main
git fetch origin "$BRANCH" --quiet

BEHIND="$(git rev-list --count "HEAD..origin/$BRANCH" 2>/dev/null || echo 1)"
if [ "$BEHIND" = "0" ]; then
    echo "autopull: sudah sinkron origin/$BRANCH — skip"
    exit 0
fi

git reset --hard "origin/$BRANCH" --quiet
echo "autopull: diperbarui ke commit $(git rev-parse --short HEAD)"
/bin/bash .cpanel/deploy.sh
