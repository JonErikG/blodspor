# Blodspor Trening - WordPress Plugin

**Versjon:** 1.0.0  
**Krever:** WordPress 5.0 eller høyere  
**Testet opp til:** WordPress 6.4  
**PHP-versjon:** 7.4 eller høyere  
**Lisens:** GPL v2 eller senere

## 📋 Beskrivelse

En komplett treningsapp for å lære hund å gå blodspor. Pluginen tilbyr:

- 🐕 Registrering av flere hunder med individuelle treningsprofiler
- 🗺️ Planlegging og tegning av blodspor på interaktivt kart
- 📍 Sanntids GPS-tracking under treningsøkter
- 📊 Detaljerte analyser som sammenligner planlagt vs faktisk spor
- 🎯 Beregning av nøyaktighet, hastighet og avvik
- 📚 Strukturerte treningsprogrammer fra nybegynner til godkjenningsnivå
- 💾 Eksport/import av data for backup

Basert på offisielle krav for blodsporprøve i Norge (Åpen klasse):
- 600 meter langt spor
- Minimum 12 timer gammelt (nattgammelt)
- 0,3 liter blod jevnt fordelt
- Hunden føres i minimum 5 meter lang line

## 🚀 Installasjon

### Metode 1: Fra WordPress Admin

1. Last opp hele `blodspor` mappen til `/wp-content/plugins/` katalogen
2. Aktiver pluginen gjennom 'Plugins' menyen i WordPress
3. Du vil nå se "Blodspor" i WordPress admin-menyen

### Metode 2: Manuell installasjon

```bash
cd /path/to/wordpress/wp-content/plugins/
git clone [repository-url] blodspor
```

## 📖 Brukerveiledning

### Komme i gang

1. **Aktiver pluginen** i WordPress admin
2. **Registrer en hund** via "Blodspor > Mine Hunder"
3. **Legg et spor** via "Blodspor > Mine Spor"
4. **Start en treningsøkt** via "Blodspor > Treningsøkter"
5. **Se treningsprogrammer** via "Blodspor > Treningsprogram"

### Registrere hund

- Gå til **Blodspor > Mine Hunder**
- Klikk "Registrer ny hund"
- Fyll ut:
  - Navn (påkrevd)
  - Rase
  - Fødselsdato
  - Treningsnivå (Nybegynner/Videregående/Avansert)
  - Notater

### Legge blodspor

- Gå til **Blodspor > Mine Spor**
- Klikk "Legg nytt spor"
- Fyll ut spordetaljer:
  - Navn (påkrevd)
  - Beskrivelse
  - Vanskelighetsgrad
  - Terrengtype
  - Sporets alder (timer)
  - Blodmengde (ml)
  - Vindretning
  - Temperatur
  - Værforhold
- **Tegn sporet på kartet**:
  - Klikk på kartet for å legge til punkter
  - Høyreklikk for å fjerne siste punkt
  - Lengden beregnes automatisk
- Klikk "Lagre spor"

### Starte treningsøkt

- Gå til **Blodspor > Treningsøkter**
- Klikk "Start ny treningsøkt"
- Velg:
  - Hund (påkrevd)
  - Spor (valgfritt - kan også være fritrening)
  - Notater
- Klikk "Start økt og aktiver GPS"
- **Under økten**:
  - GPS logger automatisk posisjon
  - Se sanntids kart med din rute
  - Se statistikk (varighet, distanse, nøyaktighet)
- Klikk "Fullfør økt" når ferdig
- Se automatisk analyse av økten

### Treningsprogrammer

Pluginen inkluderer 12 uker med strukturerte treningsprogrammer:

#### Nivå 1: Nybegynner (Uke 1-4)
- **Uke 1**: 50m spor, 1 time gammelt
- **Uke 2**: 100m spor, 2 timer gammelt
- **Uke 3**: 150m spor, 3 timer gammelt
- **Uke 4**: 200m spor, 4 timer gammelt

#### Nivå 2: Videregående (Uke 5-8)
- **Uke 5-6**: 300m spor, 6 timer gammelt
- **Uke 7-8**: 400m spor, 8 timer gammelt

#### Nivå 3: Avansert (Uke 9-12)
- **Uke 9-10**: 500m spor, 10 timer gammelt
- **Uke 11-12**: 600m spor, 12+ timer gammelt (godkjenningsnivå)

Hver økt har detaljerte instruksjoner for optimal trening.

## 🔧 Teknisk informasjon

### Database-tabeller

Pluginen oppretter følgende tabeller:

- `wp_blodspor_dogs` - Hunder
- `wp_blodspor_trails` - Spor (planlagte ruter)
- `wp_blodspor_trail_points` - GPS-punkter i spor
- `wp_blodspor_training_sessions` - Treningsøkter
- `wp_blodspor_gps_tracking` - GPS-tracking data
- `wp_blodspor_training_programs` - Treningsprogrammer

### Shortcodes

```php
[blodspor_dashboard]  // Viser dashboard på en side
[blodspor_tracker]    // Viser GPS-tracker på en side
```

Eksempel bruk:
```php
// I en WordPress side eller post
[blodspor_dashboard]
```

### Hooks og Filters

#### Actions

```php
// Før spor lagres
do_action('blodspor_before_save_trail', $trail_data);

// Etter spor lagres
do_action('blodspor_after_save_trail', $trail_id, $trail_data);

// Før økt starter
do_action('blodspor_before_start_session', $session_data);

// Etter økt fullføres
do_action('blodspor_after_complete_session', $session_id, $analysis);
```

#### Filters

```php
// Filtrer treningsprogrammer
$programs = apply_filters('blodspor_training_programs', $programs, $level);

// Filtrer analyse-resultater
$analysis = apply_filters('blodspor_session_analysis', $analysis, $session_id);
```

### AJAX Endpoints

Alle AJAX-endepunkter krever:
- `action`: AJAX action name
- `nonce`: Sikkerhetsnonce (`blodspor_nonce`)
- Bruker må være innlogget

Tilgjengelige actions:
- `blodspor_create_trail`
- `blodspor_get_trails`
- `blodspor_get_trail`
- `blodspor_delete_trail`
- `blodspor_create_dog`
- `blodspor_get_dogs`
- `blodspor_start_session`
- `blodspor_save_gps_point`
- `blodspor_complete_session`
- `blodspor_get_sessions`
- `blodspor_analyze_session`
- `blodspor_get_training_programs`

## 🗺️ Kartintegrasjon

### OpenStreetMap (Standard)

Pluginen bruker OpenStreetMap via Leaflet.js som standard. Dette er gratis og krever ingen API-nøkkel.

### Google Maps (Valgfritt)

For å bruke Google Maps:
1. Få en API-nøkkel fra Google Cloud Console
2. Gå til **Blodspor > Innstillinger**
3. Velg "Google Maps" som kartleverandør
4. Legg inn din API-nøkkel
5. Lagre innstillinger

## 📱 GPS og Mobilbruk

### Krav

- Moderne nettleser med støtte for Geolocation API
- GPS aktivert på enheten
- HTTPS-tilkobling (påkrevd for geolocation i de fleste nettlesere)
- Tillatelse til å bruke posisjon

### Tips for best mulig nøyaktighet

- Bruk enheten utendørs med fri sikt til himmelen
- Vent til nøyaktigheten er under 10 meter før du starter
- Hold enheten stabil under tracking
- Unngå områder med tett tredekke eller høye bygninger

### Offline-funksjonalitet

GPS-tracking krever internettforbindelse for å lagre data til serveren. For fremtidige versjoner er offline-støtte planlagt.

## 🔄 Konvertere til Web App

Pluginen er designet for enkel konvertering til en frittstående web app:

### Steg for konvertering:

1. **Fjern WordPress-avhengigheter**
   - Erstatt `$wpdb` med standard PHP PDO
   - Erstatt WordPress hooks med egne event-systemer
   - Fjern `wp_ajax_*` og bruk standard REST API

2. **Brukerhåndtering**
   - Implementer egen autentisering (JWT tokens anbefales)
   - Legg til brukerregistrering og pålogging

3. **Database**
   - Eksporter database-strukturen
   - Fjern `wp_` prefix fra tabellnavn
   - Migrer til egen database

4. **Frontend**
   - Bytt ut WordPress admin med React/Vue.js frontend
   - Behold Leaflet.js for kart
   - Behold GPS-tracking logikk

5. **Backend API**
   - Lag REST API endpoints (eller GraphQL)
   - Implementer samme logikk fra PHP-klassene
   - Legg til rate limiting og sikkerhet

### Eksempel API-struktur:

```
/api/v1/
  /auth
    POST /register
    POST /login
    POST /logout
  /dogs
    GET    /
    POST   /
    GET    /:id
    PUT    /:id
    DELETE /:id
  /trails
    GET    /
    POST   /
    GET    /:id
    PUT    /:id
    DELETE /:id
  /sessions
    GET    /
    POST   /start
    POST   /:id/gps
    POST   /:id/complete
    GET    /:id/analysis
  /programs
    GET    /
```

## 🔐 Sikkerhet

- Alle AJAX-kall valideres med WordPress nonce
- Brukerautentisering påkrevd for alle funksjoner
- Datavalidering og sanitering på alle input
- SQL injection-beskyttelse via prepared statements
- XSS-beskyttelse via WordPress escaping-funksjoner

## 🐛 Feilsøking

### GPS fungerer ikke

1. Sjekk at nettstedet bruker HTTPS
2. Sjekk at GPS er aktivert på enheten
3. Gi nettleseren tillatelse til å bruke posisjon
4. Prøv utendørs med fri sikt til himmelen

### Kartet vises ikke

1. Sjekk konsollen for JavaScript-feil
2. Verifiser at Leaflet.js lastes korrekt
3. Sjekk at elementet har høyde satt i CSS

### Data lagres ikke

1. Sjekk nettleserkonsollen for AJAX-feil
2. Verifiser at du er innlogget
3. Sjekk at nonce er gyldig (refresh siden)
4. Se WordPress debug.log for PHP-feil

## 📝 Changelog

### 1.0.0 (2026-01-06)
- Første release
- Grunnleggende funksjonalitet:
  - Hunderegistrering
  - Sporplanlegging med karttegning
  - GPS-tracking
  - Analyse av treningsøkter
  - Treningsprogrammer
  - Eksport/import

## 🤝 Bidrag

Bidrag er velkomne! For større endringer, vennligst åpne et issue først for å diskutere hva du vil endre.

## 📄 Lisens

GPL v2 eller senere - se [LICENSE](LICENSE) fil for detaljer.

## 👨‍💻 Support

For support eller spørsmål:
- Opprett et issue på GitHub
- Send e-post til [din-epost]

## 🙏 Takk til

- OpenStreetMap bidragsytere for kartdata
- Leaflet.js for kartbibliotek
- WordPress-fellesskapet

## 📚 Ytterligere ressurser

- [Norsk Kennel Klubb - Regler for blodsporprøver](https://www.nkk.no)
- [Norsk Retrieverklubb - Blodspor](https://retrieverklubben.no/ostfold/blodspor/)
- [Leaflet.js Dokumentasjon](https://leafletjs.com/)
- [Geolocation API](https://developer.mozilla.org/en-US/docs/Web/API/Geolocation_API)

---

**Utviklet med ❤️ for hundeeiere og blodsportrening**
