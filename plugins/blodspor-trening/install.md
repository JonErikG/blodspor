# Installasjonsveiledning - Blodspor Trening

## Systemkrav

- **WordPress:** 5.0 eller høyere
- **PHP:** 7.4 eller høyere
- **MySQL:** 5.6 eller høyere
- **HTTPS:** Anbefalt for GPS-funksjonalitet
- **Moderne nettleser** med støtte for:
  - Geolocation API
  - JavaScript ES6
  - HTML5

## Installasjon

### Steg 1: Last opp plugin

1. Last ned hele `blodspor` mappen
2. Last opp til `/wp-content/plugins/` katalogen via:
   - FTP/SFTP
   - WordPress admin: Plugins > Legg til ny > Last opp plugin
   - cPanel File Manager

### Steg 2: Aktiver plugin

1. Gå til **Plugins** i WordPress admin
2. Finn "Blodspor Trening" i listen
3. Klikk **Aktiver**

### Steg 3: Første gangs oppsett

Når pluginen aktiveres:
- 6 database-tabeller opprettes automatisk
- Standard treningsprogrammer (12 uker) settes inn
- Admin-menyen "Blodspor" vises i sidemenyen

### Steg 4: Konfigurer innstillinger (valgfritt)

1. Gå til **Blodspor > Innstillinger**
2. Velg kartleverandør (OpenStreetMap er standard og gratis)
3. Juster GPS-oppdateringsintervall om ønskelig
4. Lagre endringer

## Verifisere installasjon

### Sjekk database-tabeller

```sql
SHOW TABLES LIKE 'wp_blodspor%';
```

Du skal se:
- `wp_blodspor_dogs`
- `wp_blodspor_trails`
- `wp_blodspor_trail_points`
- `wp_blodspor_training_sessions`
- `wp_blodspor_gps_tracking`
- `wp_blodspor_training_programs`

### Sjekk treningsprogrammer

```sql
SELECT COUNT(*) FROM wp_blodspor_training_programs;
```

Skal returnere 10 (standard programmer).

### Test GPS-funksjonalitet

1. Gå til **Blodspor > Treningsøkter**
2. Klikk "Start ny treningsøkt"
3. Sjekk at nettleseren ber om tillatelse til å bruke posisjon
4. Verifiser at GPS-status viser "GPS aktiv" når tillatelse er gitt

## Konfigurasjon for produksjon

### HTTPS (Viktig!)

GPS/Geolocation API krever HTTPS i de fleste moderne nettlesere.

**Sett opp HTTPS via:**
- Let's Encrypt (gratis SSL-sertifikat)
- CloudFlare (gratis SSL)
- Webhotell SSL-sertifikat

**Oppdater WordPress URLs:**
```php
// I wp-config.php
define('WP_HOME', 'https://dittnettsted.no');
define('WP_SITEURL', 'https://dittnettsted.no');
```

### Ytelse-optimalisering

**1. Caching**

Unntatt admin-sider fra cache (hvis du bruker caching-plugin):

```
/wp-admin/admin.php?page=blodspor*
```

**2. Database-optimalisering**

Legg til indekser for bedre ytelse (kjøres automatisk ved aktivering):

```sql
-- Allerede inkludert i plugin, men kan verifiseres:
SHOW INDEX FROM wp_blodspor_gps_tracking;
```

**3. JavaScript-optimalisering**

Leaflet.js og GPS-tracking scripts lastes bare når nødvendig.

### Sikkerhet

**1. Brukerroller**

Alle brukere som er innlogget kan:
- Registrere egne hunder
- Legge egne spor
- Kjøre egne treningsøkter

De kan IKKE se andre brukeres data (med mindre admin).

**2. AJAX-sikkerhet**

Alle AJAX-kall valideres med WordPress nonce.

**3. Datavalidering**

All brukerinput saniteres og valideres før lagring.

## Integrasjon med eksisterende tema

### Bruke shortcodes

Legg til på en WordPress side:

```
[blodspor_dashboard]
```

eller

```
[blodspor_tracker]
```

### Tilpasse styling

Overstyr plugin-styles i ditt tema:

```css
/* I tema's style.css */
.blodspor-dashboard {
    /* Dine tilpasninger */
}
```

### Legge til i meny

1. Gå til **Utseende > Menyer**
2. Legg til custom links:
   - URL: `/wp-admin/admin.php?page=blodspor-trening`
   - Tekst: "Blodspor Trening"

## Feilsøking under installasjon

### Plugin aktiveres ikke

**Problem:** Feilmelding ved aktivering

**Løsning:**
1. Sjekk PHP-versjon (må være 7.4+)
2. Sjekk database-tilkoblelse
3. Aktiver WordPress debug:

```php
// I wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

Se `wp-content/debug.log` for feilmeldinger.

### Database-tabeller opprettes ikke

**Problem:** Tabeller mangler etter aktivering

**Løsning:**
1. Deaktiver og reaktiver plugin
2. Kjør manuelt:

```php
// I WordPress admin > Verktøy > PHP-Code (med plugin som "Code Snippets")
require_once WP_PLUGIN_DIR . '/blodspor/includes/class-blodspor-database.php';
Blodspor_Database::create_tables();
```

### GPS fungerer ikke

**Problem:** "GPS ikke støttet" eller ingen posisjon

**Løsning:**
1. Sjekk at nettstedet bruker HTTPS
2. Sjekk at nettleseren støtter Geolocation API
3. Gi tillatelse til å bruke posisjon
4. Test på faktisk mobil enhet (ikke desktop-emulator)

### Kart vises ikke

**Problem:** Tom kart-beholder eller hvit boks

**Løsning:**
1. Sjekk at Leaflet.js lastes (se Network-fanen i utviklerverktøy)
2. Sjekk konsollen for JavaScript-feil
3. Verifiser at kart-elementet har høyde:

```css
#trail-map {
    height: 500px !important;
}
```

## Oppdatering

### Fra plugin-katalogen

1. Last opp ny versjon til `/wp-content/plugins/blodspor/`
2. Overskriv eksisterende filer
3. Database-migrasjoner kjøres automatisk

### Backup før oppdatering

```bash
# Backup plugin-filer
tar -czf blodspor-backup.tar.gz /path/to/wp-content/plugins/blodspor/

# Backup database-tabeller
mysqldump -u bruker -p database wp_blodspor% > blodspor-db-backup.sql
```

## Avinstallering

### Deaktiver plugin

1. Gå til **Plugins**
2. Klikk **Deaktiver** under Blodspor Trening

### Slett data (valgfritt)

Ved deaktivering beholdes ALL data (hunder, spor, økter).

For å slette alt:

```sql
-- ADVARSEL: Dette sletter ALL data permanent!
DROP TABLE IF EXISTS wp_blodspor_dogs;
DROP TABLE IF EXISTS wp_blodspor_trails;
DROP TABLE IF EXISTS wp_blodspor_trail_points;
DROP TABLE IF EXISTS wp_blodspor_training_sessions;
DROP TABLE IF EXISTS wp_blodspor_gps_tracking;
DROP TABLE IF EXISTS wp_blodspor_training_programs;
```

## Support

Ved problemer:
1. Sjekk denne installasjonsveiled ningen
2. Se README.md for vanlige problemer
3. Opprett issue på GitHub
4. Kontakt support

## Neste steg

Etter vellykket installasjon:

1. ✅ Registrer din første hund
2. ✅ Legg ditt første spor
3. ✅ Start en treningsøkt
4. ✅ Se treningsprogrammer for strukturert opplæring

Lykke til med blodspor-treningen! 🐕🗺️
