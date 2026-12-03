#!/usr/bin/env bash
# Update produksi di VPS. Dipanggil GitHub Actions setelah kode di-merge ke HEAD:
#   bash deploy/deploy.sh <commit-sebelum-update>
# Tanpa argumen: anggap semua bagian berubah (backend + frontend + siswa).
set -euo pipefail

cd "$(dirname "$0")/.."

SEBELUM="${1:-}"
if [ -n "$SEBELUM" ] && [ "$SEBELUM" = "$(git rev-parse HEAD)" ]; then
  echo "Tidak ada commit baru, deploy dilewati."
  exit 0
fi

berubah() {
  [ -z "$SEBELUM" ] && return 0
  git diff --quiet "$SEBELUM" HEAD -- "$1" && return 1 || return 0
}

if berubah backend; then
  echo "==> Backend: composer, migrate, bersihkan cache"
  docker exec mts_backend sh -c '
    set -e
    cd /app
    composer install --no-dev --no-interaction --optimize-autoloader
    php artisan migrate --force
    php artisan optimize:clear
  '
fi

if berubah frontend; then
  echo "==> Frontend: build ulang image"
  docker compose up -d --build frontend
fi

if berubah siswa; then
  echo "==> Portal siswa: build ulang image"
  docker compose up -d --build siswa
fi

echo "==> Cek API"
kode=$(curl -s -o /dev/null -w '%{http_code}' -H 'Accept: application/json' http://127.0.0.1:8000/api/landing/stats)
if [ "$kode" != "200" ]; then
  echo "API membalas $kode, cek: docker logs mts_backend" >&2
  exit 1
fi
echo "Deploy selesai di $(git rev-parse --short HEAD)."
