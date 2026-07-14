#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8080/api/v1}"
EMAIL="${DEMO_EMAIL:-customer@orderforge.test}"
PASSWORD="${DEMO_PASSWORD:-CustomerPassword123!}"

command -v jq >/dev/null || { echo "jq is required" >&2; exit 1; }

TOKEN=$(curl -fsS "$BASE_URL/auth/token" \
  -H 'Content-Type: application/json' \
  -d "{\"email\":\"$EMAIL\",\"password\":\"$PASSWORD\",\"device_name\":\"demo-script\"}" \
  | jq -r '.data.token')

PRODUCT_ID=$(curl -fsS "$BASE_URL/products" | jq -r '.data[0].id')
KEY="demo-$(date +%s)"

ORDER=$(curl -fsS "$BASE_URL/orders" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Idempotency-Key: $KEY" \
  -H 'Content-Type: application/json' \
  -d "{\"items\":[{\"product_id\":$PRODUCT_ID,\"quantity\":1}]}")

ORDER_ID=$(jq -r '.data.id' <<<"$ORDER")
echo "Created order: $ORDER_ID"

PAYMENT=$(curl -fsS "$BASE_URL/orders/$ORDER_ID/payments" \
  -X POST \
  -H "Authorization: Bearer $TOKEN")

PAYMENT_ID=$(jq -r '.data.id' <<<"$PAYMENT")
echo "Created payment: $PAYMENT_ID"

curl -fsS "$BASE_URL/payment-simulator/$PAYMENT_ID/succeed" \
  -X POST \
  -H "Authorization: Bearer $TOKEN" | jq

curl -fsS "$BASE_URL/orders/$ORDER_ID" \
  -H "Authorization: Bearer $TOKEN" | jq
