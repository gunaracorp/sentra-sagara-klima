#!/bin/bash
# reset-perms.sh — sinkronkan izin file/folder SENTRA SAGARA KLIMA ke standar shared hosting cPanel.
# Jalankan di folder instalasi: bash reset-perms.sh
# Opsi: bash reset-perms.sh --fresh   (hapus database demo → installer jalan ulang)

cd "$(dirname "$0")" || exit 1

echo "→ Folder → 755, file → 644 (dir sendiri, bukan melampaui akar instalasi)..."
find . -type d -exec chmod 755 {} +
find . -type f -exec chmod 644 {} +

echo "→ Folder yang butuh writable (data, uploads media): 755 + PHP write..."
chmod -R 755 data assets/img/uploads 2>/dev/null

if [ "$1" = "--fresh" ]; then
  echo "→ --fresh: hapus database demo agar installer jalan ulang..."
  rm -f data/sagara.sqlite
  echo "  selesai — buka domain Anda, installer akan jalan otomatis."
fi

echo "✔ Izin disinkronkan. Bila masih 500, cek data/logs/php-error.log"
