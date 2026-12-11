#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPLACE=0

if [[ "${1:-}" == "--replace" ]]; then
    REPLACE=1
    shift
fi

if [[ "$#" -gt 1 ]]; then
    echo "Usage : $0 [--replace] [chemin_vers_la_base.sqlite]" >&2
    exit 2
fi

DB_PATH="${1:-$ROOT_DIR/sql/database.db}"

if ! command -v sqlite3 >/dev/null 2>&1; then
    echo "Erreur : sqlite3 doit être installé pour initialiser la base." >&2
    exit 1
fi

if [[ -e "$DB_PATH" && "$REPLACE" -ne 1 ]]; then
    echo "Erreur : '$DB_PATH' existe déjà. Utilisez --replace pour la recréer." >&2
    exit 1
fi

DB_DIR="$(dirname "$DB_PATH")"
mkdir -p "$DB_DIR"
TEMP_DB="$(mktemp "$DB_PATH.tmp.XXXXXX")"
trap 'rm -f "$TEMP_DB"' EXIT

{
    cat "$ROOT_DIR/sql/script.sql"
    printf '\n'
    cat "$ROOT_DIR/sql/seed.sql"
} | sqlite3 -bail "$TEMP_DB"

mv -f "$TEMP_DB" "$DB_PATH"
trap - EXIT

echo "Base initialisée : $DB_PATH"
