#!/bin/bash
# ═══════════════════════════════════════════════════════════════
# SENTRA SAGARA KLIMA CMS — Rollback 1-klik (Roadmap #73)
# ═══════════════════════════════════════════════════════════════
# Memulihkan public_html dari arsip rilis yang dibuat otomatis oleh
# .cpanel/deploy.sh v2 (folder $HOME/sagara-releases/<timestamp>).
#
# Pemakaian di terminal cPanel:
#   /bin/bash .cpanel/rollback.sh          ← daftar arsip + pakai terbaru bila yakin
#   /bin/bash .cpanel/rollback.sh 20261218-101500   ← restore rilis spesifik
#   /bin/bash .cpanel/rollback.sh --ya     ← restore TERBARU tanpa konfirmasi
#
# Aman: config.php, data/uploads/, data/logs/, data/backup/, data/*.sqlite
# dan .git/ TIDAK PERNAH ditimpa oleh restore.
set -euo pipefail

DEST="$HOME/public_html"
REL="$HOME/sagara-releases"

if [ ! -d "$REL" ]; then
    echo "rollback: belum ada arsip — deploy.sh v2 baru membuat arsip pada deploy berikutnya."
    exit 1
fi

# Daftar arsip terurut terbaru → terlama
mapfile -t SNAP < <(ls -1d "$REL"/20* 2>/dev/null | sort -r)
if [ "${#SNAP[@]}" -eq 0 ]; then
    echo "rollback: arsip kosong."
    exit 1
fi

echo "Arsip rilis tersedia (terbaru dulu):"
i=1
for s in "${SNAP[@]}"; do
    info="$(cat "$s/.release-info.txt" 2>/dev/null || echo '(tanpa info)')"
    echo "  [$i] $(basename "$s") — $info"
    i=$((i + 1))
done

TARGET=""
case "${1:-}" in
    --ya) TARGET="${SNAP[0]}" ;;
    "")
        echo ""
        # read bisa gagal (EOF/closed stdin) — jangan biarkan set -e mematikan skrip
        pick=""
        read -r -p "Nomor arsip untuk di-restore [1-${#SNAP[@]}] (kosongkan = batal): " pick || true
        [ -z "$pick" ] && { echo "rollback: dibatalkan."; exit 0; }
        if ! [[ "$pick" =~ ^[0-9]+$ ]] || [ "$pick" -lt 1 ] || [ "$pick" -gt "${#SNAP[@]}" ]; then
            echo "rollback: nomor tidak valid."; exit 1
        fi
        TARGET="${SNAP[$((pick - 1))]}"
        ;;
    *)
        T="$REL/$1"
        [ -d "$T" ] || { echo "rollback: arsip '$1' tidak ditemukan."; exit 1; }
        TARGET="$T"
        ;;
esac

echo ""
echo "Restore $(basename "$TARGET") → $DEST"
# Coba arsip SEBELUMNYA juga ikut dibuat agar setelah rollback masih bisa maju lagi
NOWTS="$(date +%Y%m%d-%H%M%S)"
if [ -d "$DEST/app" ]; then
    PRE="$REL/$NOWTS-pre-rollback"
    mkdir -p "$PRE"
    if command -v rsync >/dev/null 2>&1; then
        rsync -a --exclude='.git/' --exclude='config.php' --exclude='*.sqlite' --exclude='*.sqlite-journal' \
            --exclude='*.sqlite-wal' --exclude='*.sqlite-shm' --exclude='data/uploads/' --exclude='data/logs/' \
            --exclude='data/backup/' --exclude='data/*.log' --exclude='backups/' --exclude='.last-deploy.txt' \
            --exclude='.last-rollback.txt' \
            "$DEST/" "$PRE/" && printf 'SENTRA SAGARA KLIMA snapshot pre-rollback %s\n' "$NOWTS" > "$PRE/.release-info.txt"
    fi
fi

if command -v rsync >/dev/null 2>&1; then
    rsync -a \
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
        --exclude='.last-deploy.txt' \
        --exclude='.last-rollback.txt' \
        "$TARGET/" "$DEST/"
else
    for item in index.php install.php .htaccess app admin assets data lang views router.php migrate.php cek-sagara.php fix-sagara.php; do
        [ -e "$TARGET/$item" ] || continue
        if [ -d "$TARGET/$item" ]; then
            mkdir -p "$DEST/$item"
            cp -a "$TARGET/$item/." "$DEST/$item/"
        else
            cp -a "$TARGET/$item" "$DEST/"
        fi
    done
fi

printf 'SENTRA SAGARA KLIMA rollback %s → rilis %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$(basename "$TARGET")" > "$DEST/.last-rollback.txt"
echo ""
echo "ROLLBACK OK → $(basename "$TARGET")"
echo "Uji sehat: buka https://domain-anda/status.json — versi & database harus 'ok'."
echo "Catatan: config.php & database TIDAK disentuh; rollback hanya berlaku utk file aplikasi."
