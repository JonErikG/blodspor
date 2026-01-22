# Xexun TCP-to-HTTP Proxy

Denne proxyen mottar binær TCP-data fra Xexun GPS-trackere og sender videre til WordPress webhook.

## Oppsett på AppBox

### 1. Koble til serveren

```bash
ssh appbox@debian.rebel.appboxes.co -p10580
```

### 2. Last opp filer

Fra din lokale maskin (PowerShell):

```powershell
# Naviger til blodspor-mappen
cd C:\webprosjekter\blodspor

# Last opp proxy-filene
scp -P 10580 -r xexun-proxy appbox@debian.rebel.appboxes.co:~/
```

### 3. Finn serveren sin offentlige IP-adresse

```bash
# Koble til serveren først
ssh appbox@debian.rebel.appboxes.co -p10580

# Finn offentlig IP
curl -4 ifconfig.me
# Eller
curl ipinfo.io/ip
```

Skriv ned denne IP-adressen - du trenger den i Xexun-portalen.

### 4. Installer dependencies

```bash
ssh appbox@debian.rebel.appboxes.co -p10580
cd xexun-proxy
npm install
```

### 5. Kjør proxyen

**For testing:**
```bash
node xexun-proxy.js
```

**For permanent kjøring med PM2:**
```bash
# Installer PM2 globalt
npm install -g pm2

# Start proxyen
pm2 start xexun-proxy.js --name xexun-proxy

# Sett opp autostart ved reboot
pm2 startup
pm2 save
```

### 6. Sjekk at porten er åpen

AppBox åpner normalt porter automatisk. Test med:
```bash
# På serveren
netstat -tlnp | grep 8899
```

### 7. Konfigurer Xexun-portalen

1. Gå til [tracker.xexun.com](https://tracker.xexun.com)
2. Logg inn
3. Gå til Settings → Forward
4. Sett:
   - **IP**: [Din server IP fra steg 3]
   - **Port**: 8899
   - Aktiver forwarding

## Konfigurasjon

Du kan sette miljøvariabler for å endre oppførsel:

```bash
# Endre port
TCP_PORT=8899 node xexun-proxy.js

# Endre webhook URL
WEBHOOK_URL=https://din-side.no/wp-admin/admin-ajax.php?action=blodspor_xexun_webhook node xexun-proxy.js
```

Eller med PM2:

```bash
pm2 start xexun-proxy.js --name xexun-proxy -- --env TCP_PORT=8899 --env WEBHOOK_URL=https://...
```

## Verifisere at det fungerer

1. Sjekk loggene:
   ```bash
   pm2 logs xexun-proxy
   ```

2. Du skal se meldinger som:
   ```
   [2026-01-21T10:00:00.000Z] Client connected: 1.2.3.4:54321
   [2026-01-21T10:00:00.100Z] Received 56 bytes from 1.2.3.4:54321
     IMEI: 123456789012345
     GPS: 63.430515, 10.395053 (8 sats)
     Status: Battery 85%, CSQ 24
     ACK sent
   ```

## Feilsøking

### Ingen tilkoblinger
- Sjekk at port 8899 er åpen
- Sjekk at IP-adressen i Xexun-portalen er riktig
- Sjekk brannmur-regler

### Webhook feiler
- Sjekk at WordPress-siden er tilgjengelig
- Sjekk at webhook-pluginen er aktivert
- Se WordPress error log

### PM2 kommandoer
```bash
pm2 status           # Sjekk status
pm2 logs xexun-proxy # Se logger
pm2 restart xexun-proxy  # Restart
pm2 stop xexun-proxy # Stopp
pm2 delete xexun-proxy   # Fjern
```
