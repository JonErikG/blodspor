#!/bin/bash
# Start Xexun Platform Poller med PM2

cd ~/xexun-proxy

# Last miljøvariabler fra .env fil
export XEXUN_USERNAME="JonErikGroset"
export XEXUN_PASSWORD="Xexun888"
export XEXUN_DEVICES='[{"imei":"863957075583382","deviceId":"sepp"}]'
export POLL_INTERVAL=3000
export WEBHOOK_URL="https://blodspor.orklavannstand.online/wp-admin/admin-ajax.php?action=blodspor_xexun_webhook"

# Start polleren med PM2
pm2 start xexun-platform-poller.js --name xexun-poller

# Vis logger
pm2 logs xexun-poller
