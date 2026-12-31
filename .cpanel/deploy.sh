#!/bin/bash
# ═══════════════════════════════════════════════════════════════
# SENTRA SAGARA KLIMA CMS — deploy isi repo → $HOME/public_html (v3)
# ═══════════════════════════════════════════════════════════════
# Aman untuk instalasi produksi. TIDAK menyentuh:
#   config.php          (kredensial DB hasil installer)
#   data/*.sqlite*      (database SQLite produksi)
#   data/uploads/ data/logs/ data/backup/  (file runtime)
#   .git/               (repo internal)
# Tanda deploy sukses: $DEST/.last-deploy.txt
#
# v2 (Roadmap #73 — rollback 1-klik): sebelum menulis rilis baru,
#   public_html diarsipkan ke $HOME/sagara-releases/<YYYYMMDD-HHMMSS>/
#   (tanpa folder runtime), retensi 5 rilis. Pemulihan: .cpanel/rollback.sh [id]
# v3 (Roadmap #72 — staging environment):
#   ./deploy.sh                     → produksi (default, perilaku lama)
#   ./deploy.sh --branch staging    → checkout branch dulu, lalu deploy
#   ./deploy.sh --dest ~/staging    → deploy ke folder lain
#   ./deploy.sh --staging           → mode staging lengkap:
#       DEST=$HOME/staging · .htaccess noindex di-ensure · X-Robots-Tag header
#       · config.php diambil dari $HOME/config-staging.php (di luar repo)
#       · rollback TIDAK mengarsipkan staging (produksi tak terganggu)
set -euo pipefail

REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DEST="$HOME/public_html"
REL="$HOME/sagara-releases"
BRANCH=""
STAGING=0

# ═══ Argumen CLI (Roadmap #72) ═══
while [ $# -gt 0 ]; do
    case "$1" in
        --branch)  BRANCH="${2:-}"; shift 2 ;;
        --dest)    DEST="${2:-}"; DEST="${DEST/#\~/$HOME}"; shift 2 ;;
        --staging) STAGING=1; shift ;;
        *) echo "deploy: argumen tak dikenal: $1 (dukungan: --branch B --dest D --staging)"; exit 1 ;;
    esac
done
if [ "$STAGING" = "1" ]; then
    DEST="${DEST/#\~/$HOME}"
    [ "$DEST" = "$HOME/public_html" ] && DEST="$HOME/staging"   # staging tak pernah menimpa produksi
fi
cd "$REPO"
mkdir -p "$DEST"

# ═══ Checkout branch (opsional) — repo cPanel harus punya branch tsb ═══
if [ -n "$BRANCH" ]; then
    git rev-parse --verify "$BRANCH" >/dev/null 2>&1 || git fetch --quiet origin "$BRANCH" || true
    git rev-parse --verify "$BRANCH" >/dev/null 2>&1 || { echo "deploy: branch '$BRANCH' tidak ditemukan"; exit 1; }
    git checkout --quiet "$BRANCH"
    echo "deploy: checkout branch $BRANCH"
fi

COMMIT="$(git rev-parse --short HEAD 2>/dev/null || echo unknown)"
MODE_TAG="$([ "$STAGING" = "1" ] && echo "STAGING" || echo "PRODUKSI")"

# ═══ Arsipkan rilis aktif SEBELUM deploy (rollback 1-klik, Roadmap #73) ═══
# Mode staging: tanpa arsip (staging bukan target rollback produksi).
if [ "$STAGING" != "1" ] && [ -d "$DEST/app" ] && [ -f "$DEST/index.php" ]; then
    TS="$(date +%Y%m%d-%H%M%S)"
    SNAP="$REL/$TS"
    mkdir -p "$SNAP"
    if command -v rsync >/dev/null 2>&1; then
        rsync -a \
            --exclude='.git/' \
            --exclude='.github/' \
            --exclude='.cpanel/' \
            --exclude='docs/' \
            --exclude='config.php' \
            --exclude='*.sqlite' \
            --exclude='*.sqlite-journal' \
            --exclude='*.sqlite-wal' \
            --exclude='*.sqlite-shm' \
            --exclude='data/uploads/' \
            --exclude='data/logs/' \
            --exclude='data/backup/' \
            --exclude='data/*.log' \
            --exclude='.last-deploy.txt' \
            --exclude='.last-rollback.txt' \
            "$DEST/" "$SNAP/"
    else
        # Fallback tanpa rsync — salin eksplisit per item (tanpa wildcard)
        # views/ + router.php WAJIB (template & router app) — jangan dihapus
        for item in index.php install.php .htaccess app admin assets data lang views router.php migrate.php cek-sagara.php fix-sagara.php; do
            [ -e "$DEST/$item" ] || continue
            if [ -d "$DEST/$item" ]; then
                mkdir -p "$SNAP/$item"
                cp -a "$DEST/$item/." "$SNAP/$item/"
            else
                cp -a "$DEST/$item" "$SNAP/$item"
            fi
        done
    fi
    printf 'SENTRA SAGARA KLIMA arsip rilis %s (sebelum deploy commit %s)\n' "$TS" "$COMMIT" > "$SNAP/.release-info.txt"
    # Retensi: simpan 5 arsip terbaru
    ls -1d "$REL"/20* 2>/dev/null | sort -r | tail -n +6 | while read -r old; do
        rm -rf "$old"
    done
    echo "deploy: rilis aktif diarsipkan → sagara-releases/$TS (rollback: .cpanel/rollback.sh $TS)"
fi

printf 'SENTRA SAGARA KLIMA deploy %s (%s) | commit %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$MODE_TAG" "$COMMIT" > "$DEST/.last-deploy.txt"

if command -v rsync >/dev/null 2>&1; then
    rsync -a \
        --exclude='.git/' \
        --exclude='.github/' \
        --exclude='.cpanel/' \
        --exclude='docs/' \
        --exclude='config.php' \
        --exclude='*.sqlite' \
        --exclude='*.sqlite-journal' \
        --exclude='*.sqlite-wal' \
        --exclude='*.sqlite-shm' \
            --exclude='data/uploads/' \
            --exclude='data/logs/' \
            --exclude='data/backup/' \
            --exclude='data/*.log' \
            --exclude='backups/' \
            "$REPO/" "$DEST/"
    MODE="rsync"
else
    # Fallback tanpa rsync: salin EKSPLISIT per item (tanpa wildcard!)
    # views/ + router.php WAJIB (template & router app) — jangan dihapus
    for item in index.php install.php .htaccess app admin assets data lang views router.php migrate.php cek-sagara.php fix-sagara.php; do
        [ -e "$item" ] || continue
        if [ -d "$item" ]; then
            mkdir -p "$DEST/$item"
            cp -a "$item/." "$DEST/$item/"
        else
            cp -a "$item" "$DEST/"
        fi
    done
    MODE="cp-fallback"
fi

# ═══ Staging: noindex otomatis + config terpisah (Roadmap #72) ═══
if [ "$STAGING" = "1" ]; then
    # 1) Ensure blok noindex di .htaccess staging (idempoten, marker tunggal)
    if [ -f "$DEST/.htaccess" ] && ! grep -q "SENTRA SAGARA KLIMA-STAGING-NOINDEX" "$DEST/.htaccess"; then
        cat >> "$DEST/.htaccess" << 'HT'

# SENTRA SAGARA KLIMA-STAGING-NOINDEX — blok otomatis deploy.sh --staging (Roadmap #72)
<IfModule mod_headers.c>
    Header set X-Robots-Tag "noindex, nofollow"
</IfModule>
HT
        echo "deploy: .htaccess staging diberi blok noindex"
    fi
    # 2) Config staging: salin dari file di luar repo (rahasia tidak masuk git)
    if [ -f "$HOME/config-staging.php" ]; then
        cp -a "$HOME/config-staging.php" "$DEST/config.php"
        echo "deploy: config staging disalin dari ~/config-staging.php"
    else
        echo "deploy: PERINGATAN — ~/config-staging.php belum ada; salin config.php staging Anda ke sana agar DB terpisah"
    fi
    echo "deploy: STAGING AKTIF — $DEST dijamin noindex (header .htaccess + SSK_APP_ENV di config-staging.php)"
fi

echo "DEPLOY OK ($MODE_TAG) | mode $MODE | commit $COMMIT | $REPO → $DEST"
