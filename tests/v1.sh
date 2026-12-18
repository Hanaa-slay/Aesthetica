#!/bin/bash
set -euo pipefail

BASE="${BASE_URL:-http://localhost:8000/api/v1}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RESULT_DIR="$SCRIPT_DIR/resultat_v1"
mkdir -p "$RESULT_DIR"

curl -sS "$BASE/commandes" > "$RESULT_DIR/v1_liste.json"
curl -sS "$BASE/commandes/1" > "$RESULT_DIR/v1_une.json"
curl -sS "$BASE/commandes/999999" > "$RESULT_DIR/v1_404.json"

curl -sS -X POST "$BASE/commandes" \
    -H 'Content-Type: application/json' \
    -d '{"id_utilisateur":3,"adresse_livraison":"Adresse test non persistée"}' \
    > "$RESULT_DIR/v1_creation.json"

created_id="$(php -r '$r = json_decode(file_get_contents($argv[1]), true); echo is_array($r) ? ($r["id"] ?? "") : "";' "$RESULT_DIR/v1_creation.json")"
if [[ -n "$created_id" ]]; then
    curl -sS -X DELETE "$BASE/commandes/$created_id" \
        > "$RESULT_DIR/v1_suppression_test.json"
fi

curl -sS -X POST "$BASE/commandes" \
    -H 'Content-Type: application/json' \
    -d '{"id_utilisateur":999999,"adresse_livraison":""}' \
    > "$RESULT_DIR/v1_validation_creation.json"
curl -sS -X PUT "$BASE/commandes/1" \
    -H 'Content-Type: application/json' \
    -d '{"id_utilisateur":999999,"adresse_livraison":""}' \
    > "$RESULT_DIR/v1_validation_modification.json"
