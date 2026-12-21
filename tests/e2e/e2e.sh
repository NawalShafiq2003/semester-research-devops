#!/usr/bin/env bash
# End-to-end test of the whole stack: frontend + PHP API (native Random Forest) + Python reference + CORS.
# Usage: tests/e2e/e2e.sh [API_URL] [WEB_URL]
set -euo pipefail
API="${1:-http://localhost:8080}"
WEB="${2:-http://localhost:3000}"
ORIGIN="${E2E_ORIGIN:-http://localhost:3000}"
PASS=0
ok()   { echo "  ✔ $1"; PASS=$((PASS+1)); }
fail() { echo "  ✘ $1"; exit 1; }
command -v curl >/dev/null && command -v jq >/dev/null || fail "curl and jq are required"
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

echo "== 1. Health"
[ "$(curl -fs "$API/api/health" | jq -r .status)" = "ok" ] && ok "PHP API healthy" || fail "PHP API health"
[ "$(curl -fs "$API/api/model-info" | jq -r '.n_trees')" = "100" ] && ok "Native model loaded (100 trees)" || fail "model-info"
[ "$(code "$WEB")" = "200" ] && ok "Frontend serves HTML" || fail "Frontend"

echo "== 2. CORS"
H=$(curl -si -X OPTIONS "$API/api/login" -H "Origin: $ORIGIN" -H "Access-Control-Request-Method: POST")
echo "$H" | head -1 | grep -q "204" && ok "Preflight returns 204" || fail "Preflight status"
echo "$H" | grep -qi "access-control-allow-origin: $ORIGIN" && ok "Allowed origin echoed" || fail "CORS allow-origin"
curl -si "$API/api/health" -H "Origin: http://evil.example" | grep -qi "access-control-allow-origin" && fail "Evil origin must NOT be allowed" || ok "Unknown origin rejected"

echo "== 3. User flow"
EMAIL="e2e_$(date +%s)@example.com"
REG=$(curl -fs -X POST "$API/api/register" -H 'Content-Type: application/json' -d "{\"name\":\"E2E\",\"email\":\"$EMAIL\",\"password\":\"password123\"}")
[ "$(echo "$REG" | jq -r .user.email)" = "$EMAIL" ] && ok "Registration" || fail "Registration"
TOKEN=$(curl -fs -X POST "$API/api/login" -H 'Content-Type: application/json' -d "{\"email\":\"$EMAIL\",\"password\":\"password123\"}" | jq -r .token)
[ -n "$TOKEN" ] && [ "$TOKEN" != null ] && ok "Login returns token" || fail "Login"
[ "$(code -X POST "$API/api/login" -H 'Content-Type: application/json' -d "{\"email\":\"$EMAIL\",\"password\":\"badbadbad\"}")" = 401 ] && ok "Bad password -> 401" || fail "Bad password"

echo "== 4. Dataset catalog"
[ "$(curl -fs "$API/api/records?limit=5" | jq '.items | length')" = 5 ] && ok "Record listing (paginated)" || fail "Record listing"
[ "$(curl -fs "$API/api/records/1" | jq -r .record.id)" = 1 ] && ok "Record detail" || fail "Record detail"
[ "$(curl -fs "$API/api/records?limit=1" | jq -r .total)" = 20000 ] && ok "Catalog holds the 20,000-row research sample" || fail "Catalog size"

echo "== 5. Research inference"
BODY='{"Elevation":2411,"Aspect":350,"Slope":22,"Horizontal_Distance_To_Hydrology":201,"Vertical_Distance_To_Hydrology":96,"Horizontal_Distance_To_Roadways":297,"Hillshade_9am":174,"Hillshade_Noon":197,"Hillshade_3pm":157,"Horizontal_Distance_To_Fire_Points":201,"Wilderness_Area":4,"Soil_Type":10}'
auth=(-H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json')
[ "$(code -X POST "$API/api/predict" -H 'Content-Type: application/json' -d "$BODY")" = 401 ] && ok "Predict requires auth" || fail "Predict auth"
P=$(curl -fs -X POST "$API/api/predict" "${auth[@]}" -d "$BODY")
[ "$(echo "$P" | jq -r .prediction.prediction)" = 3 ] && ok "PHP Random Forest -> $(echo "$P" | jq -r .prediction.label) (class 3, as in training)" || fail "Prediction payload: $P"
R=$(curl -fs -X POST "$API/api/predict/reference" "${auth[@]}" -d "$BODY")
[ "$(echo "$R" | jq -r .prediction.prediction)" = 3 ] && ok "Python scikit-learn reference agrees (class 3)" || fail "Reference: $R"
DIFF=$(jq -n --argjson a "$(echo "$P" | jq .prediction.probabilities)" --argjson b "$(echo "$R" | jq .prediction.probabilities)" '[range(0;7) | ($a[.] - $b[.]) | fabs] | max')
jq -n --argjson d "$DIFF" '$d < 1e-6' | grep -q true && ok "PHP vs Python probabilities identical (max diff $DIFF)" || fail "Parity diff $DIFF"
[ "$(code -X POST "$API/api/predict" "${auth[@]}" -d '{"Elevation":9999}')" = 422 ] && ok "Invalid input -> 422" || fail "Validation"
BAD=$(echo "$BODY" | jq '.Soil_Type=8')
[ "$(code -X POST "$API/api/predict" "${auth[@]}" -d "$BAD")" = 422 ] && ok "Soil type removed from training -> 422" || fail "Soil validation"

echo "== 6. Result submission / history"
[ "$(curl -fs "$API/api/predictions" -H "Authorization: Bearer $TOKEN" | jq '.items | length')" -ge 1 ] && ok "Prediction stored in user history" || fail "History"

echo; echo "ALL $PASS E2E ASSERTIONS PASSED"
