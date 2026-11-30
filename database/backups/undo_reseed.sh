#!/usr/bin/env bash
#
# UNDO untuk pengubahan data demo (ReseedAllDataSeeder).
# Mengembalikan database ke kondisi SEBELUM reseed dari dump di database/backups.
#
# Pemakaian:
#   bash database/backups/undo_reseed.sh
#   bash database/backups/undo_reseed.sh <path-ke-file.dump>
#
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

# Ambil nilai DB_ dari .env
DB_HOST=$(grep -E '^DB_HOST=' .env | cut -d= -f2- | tr -d '"')
DB_PORT=$(grep -E '^DB_PORT=' .env | cut -d= -f2- | tr -d '"')
DB_NAME=$(grep -E '^DB_DATABASE=' .env | cut -d= -f2- | tr -d '"')
DB_USER=$(grep -E '^DB_USERNAME=' .env | cut -d= -f2- | tr -d '"')
DB_PASS=$(grep -E '^DB_PASSWORD=' .env | cut -d= -f2- | tr -d '"')
DB_PORT=${DB_PORT:-5432}

DUMP="${1:-}"
if [[ -z "$DUMP" ]]; then
  DUMP=$(ls -1t database/backups/*.dump 2>/dev/null | head -1 || true)
fi

if [[ -z "$DUMP" || ! -f "$DUMP" ]]; then
  echo "ERROR: tidak ada file dump di database/backups/*.dump" >&2
  exit 1
fi

PG_RESTORE=$(command -v pg_restore || true)
if [[ -z "$PG_RESTORE" ]]; then
  for candidate in "/c/Program Files/PostgreSQL"/*/bin/pg_restore.exe; do
    [[ -x "$candidate" ]] && PG_RESTORE="$candidate" && break
  done
fi

if [[ -z "$PG_RESTORE" ]]; then
  echo "ERROR: pg_restore tidak ditemukan. Tambahkan bin PostgreSQL ke PATH." >&2
  exit 1
fi

echo "==> UNDO: restore $DUMP ke database '$DB_NAME'"
read -r -p "Lanjutkan? Data saat ini akan ditimpa. (y/N) " ans
[[ "$ans" == "y" || "$ans" == "Y" ]] || { echo "Dibatalkan."; exit 0; }

export PGPASSWORD="$DB_PASS"
# --clean --if-exists: hapus objek lama lalu buat ulang dari dump.
"$PG_RESTORE" -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$DB_NAME" \
  --clean --if-exists --no-owner --no-privileges "$DUMP"

echo "==> Selesai. Database dikembalikan ke kondisi sebelum reseed."
