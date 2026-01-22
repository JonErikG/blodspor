module.exports = {
  apps: [{
    name: 'xexun-poller',
    script: './xexun-platform-poller.js',
    env: {
      XEXUN_USERNAME: 'JonErikGroset',
      XEXUN_PASSWORD: 'Xexun888',
      XEXUN_DEVICES: '[{"imei":"863957075583382","deviceId":"sepp"}]',
      POLL_INTERVAL: '3000',
      WEBHOOK_URL: 'https://blodspor.orklavannstand.online/wp-admin/admin-ajax.php?action=blodspor_xexun_webhook'
    }
  }]
};
