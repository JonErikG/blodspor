#!/bin/bash

# Get login token
echo "🔐 Logging in..."
LOGIN_RESP=$(curl -s -X POST https://tracker.xexun.com/web-manager/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"userName":"JonErikGroset","password":"WGV4dW44ODg="}')

TOKEN=$(echo "$LOGIN_RESP" | grep -o '"token":"[^"]*"' | cut -d'"' -f4)
echo "✅ Token retrieved: ${TOKEN:0:50}..."
echo ""

echo "📍 Fetching position from getPlatCmd endpoint..."
echo "=============================================="
curl -s -X GET 'https://tracker.xexun.com/web-manager/term4GTcp/getPlatCmd?imei=863957075583382&_t=1234567890' \
  -H "Authorization: $TOKEN" \
  -H 'Accept: application/json' | python3 -m json.tool 2>/dev/null || curl -s -X GET 'https://tracker.xexun.com/web-manager/term4GTcp/getPlatCmd?imei=863957075583382&_t=1234567890' \
  -H "Authorization: $TOKEN" \
  -H 'Accept: application/json'

echo ""
echo "=============================================="
echo "✅ Done"
