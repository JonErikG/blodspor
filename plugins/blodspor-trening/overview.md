# Blodspor Trening WordPress Plugin

## 🎯 Prosjektoversikt

En komplett WordPress-plugin for blodspor-trening av hunder, med mulighet til senere konvertering til frittstående web app.

### Hovedfunksjoner

✅ **Hunderegistrering** - Registrer flere hunder med individuelle profiler og treningsnivåer  
✅ **Sporplanlegging** - Tegn blodspor på interaktivt kart med Leaflet.js  
✅ **GPS Tracking** - Sanntids GPS-tracking under treningsøkter  
✅ **Analyse** - Sammenlign planlagt vs faktisk spor med nøyaktighetsberegning  
✅ **Treningsprogrammer** - 12 ukers strukturert program fra nybegynner til godkjenningsnivå  
✅ **Data Export/Import** - Backup og gjenopprett data  

### Teknisk Stack

- **Backend:** PHP 7.4+, WordPress 5.0+, MySQL
- **Frontend:** JavaScript (jQuery), HTML5, CSS3
- **Kart:** Leaflet.js / OpenStreetMap
- **GPS:** Geolocation API
- **Database:** 6 custom tabeller med relasjonell struktur

## 📁 Prosjektstruktur

```
blodspor/
├── blodspor-trening.php          # Hovedfil - plugin entry point
├── README.md                      # Komplett dokumentasjon
├── INSTALL.md                     # Installasjonsveiledning
├── LICENSE.md                     # GPL v2 lisens
│
├── includes/                      # Backend-logikk
│   ├── class-blodspor-database.php    # Database-håndtering
│   ├── class-blodspor-trail.php       # Spor-logikk
│   ├── class-blodspor-training.php    # Treningsøkt-logikk
│   ├── class-blodspor-analysis.php    # Analyse-algoritmer
│   └── class-blodspor-ajax.php        # AJAX endpoints
│
├── admin/                         # WordPress admin-panel
│   ├── class-blodspor-admin.php       # Admin-klasse
│   ├── views/                          # Admin-sider
│   │   ├── main-page.php              # Dashboard
│   │   ├── dogs-page.php              # Hunde-administrasjon
│   │   ├── trails-page.php            # Spor-administrasjon
│   │   ├── sessions-page.php          # Treningsøkter
│   │   ├── programs-page.php          # Treningsprogrammer
│   │   └── settings-page.php          # Innstillinger
│   ├── css/
│   │   └── admin-style.css            # Admin-styling
│   └── js/
│       └── admin-script.js            # Admin JavaScript
│
└── public/                        # Public-facing frontend
    ├── class-blodspor-public.php      # Public-klasse
    ├── views/                          # Shortcode-visninger
    │   ├── dashboard.php              # Public dashboard
    │   └── tracker.php                # GPS tracker
    ├── css/
    │   └── public-style.css           # Public-styling
    └── js/
        ├── public-script.js           # Public JavaScript
        └── gps-tracker.js             # GPS tracking-logikk
```

## 🗄️ Database-struktur

### wp_blodspor_dogs
Lagrer informasjon om hunder
- id, user_id, name, breed, birth_date, training_level, notes

### wp_blodspor_trails
Lagrer planlagte blodspor
- id, user_id, name, description, length_meters, difficulty, terrain_type
- age_hours, blood_amount_ml, wind_direction, temperature, weather_conditions

### wp_blodspor_trail_points
GPS-punkter for hvert spor
- id, trail_id, point_order, latitude, longitude, altitude, point_type

### wp_blodspor_training_sessions
Treningsøkter
- id, user_id, dog_id, trail_id, session_date, duration_minutes
- completed, success_rate, average_speed, accuracy_percentage

### wp_blodspor_gps_tracking
GPS-data under tracking
- id, session_id, timestamp, latitude, longitude, altitude
- accuracy, speed, heading

### wp_blodspor_training_programs
Pre-definerte treningsprogrammer
- id, name, description, level, week_number
- recommended_length_meters, recommended_age_hours, instructions

## 🔄 Konvertering til Web App

Pluginen er designet for enkel konvertering til frittstående web app:

### Hva som må endres:
1. **Autentisering** - Bytt WordPress auth med JWT/OAuth
2. **Database** - Migrer til egen database (PostgreSQL/MySQL)
3. **API** - Lag REST/GraphQL API istedenfor wp-ajax
4. **Frontend** - Vurder React/Vue.js for bedre UX

### Hva som kan gjenbrukes:
- ✅ All JavaScript-logikk (GPS, kart-tegning, beregninger)
- ✅ Database-struktur og relasjoner
- ✅ PHP-algoritmer (analyse, beregninger)
- ✅ CSS-styling
- ✅ Treningsprogrammer og instruksjoner

## 🚀 Kom i gang

### 1. Installasjon
```bash
cd /path/to/wordpress/wp-content/plugins/
# Plasser 'blodspor' mappen her
```

### 2. Aktiver i WordPress
```
WordPress Admin > Plugins > Aktiver "Blodspor Trening"
```

### 3. Første bruk
1. Gå til **Blodspor > Mine Hunder** og registrer en hund
2. Gå til **Blodspor > Mine Spor** og legg et spor
3. Gå til **Blodspor > Treningsøkter** og start en økt
4. Se **Blodspor > Treningsprogram** for strukturert opplæring

## 📊 Analyse-funksjoner

Pluginen analyserer automatisk hver treningsøkt:

- **Nøyaktighet** - Sammenligner GPS-track med planlagt spor
- **Hastighet** - Gjennomsnitt, min, max og variasjon
- **Avvik** - Identifiserer punkter hvor hunden forlot sporet
- **Varighet** - Total tid og tempo
- **Evaluering** - Automatisk vurdering med tips for forbedring

### Analyse-algoritmer

**Haversine Formula** - Beregner faktisk distanse mellom GPS-koordinater
```php
distance = R * 2 * atan2(√a, √(1-a))
hvor a = sin²(Δφ/2) + cos(φ1) * cos(φ2) * sin²(Δλ/2)
```

**Nøyaktighetsberegning**
- Finner nærmeste planlagte punkt for hvert GPS-punkt
- Beregner gjennomsnittlig avstand
- Konverterer til prosentscore (100% = perfekt)

## 📱 GPS og Mobile

### Krav for GPS-funksjonalitet:
- ✅ HTTPS-tilkobling (påkrevd av moderne nettlesere)
- ✅ Geolocation API-støtte
- ✅ Bruker-tillatelse til posisjon
- ✅ GPS aktivert på enheten

### Optimalisering:
- High-accuracy modus aktivert
- Kontinuerlig tracking med watchPosition()
- Automatisk lagring hver 5. posisjon
- Offline-caching (fremtidig feature)

## 🎓 Treningsprogrammer

Basert på offisielle krav og beste praksis:

### Progresjon:
- **Uke 1-4:** Nybegynner (50-200m, 1-4 timer)
- **Uke 5-8:** Videregående (300-400m, 6-8 timer)
- **Uke 9-12:** Avansert (500-600m, 10-12+ timer)

### Godkjenningskrav (Åpen klasse):
- 600 meter langt spor
- Minimum 12 timer gammelt (nattgammelt)
- 0,3 liter blod jevnt fordelt
- Minimum 5 meter lang line
- Minst 3 rette vinkler

## 🔐 Sikkerhet

- ✅ WordPress nonce validering på alle AJAX-kall
- ✅ Prepared statements (SQL injection-beskyttelse)
- ✅ Input sanitering og validering
- ✅ User capability checks
- ✅ XSS-beskyttelse via WordPress escaping

## 🌍 Internasjonalisering

Pluginen er forberedt for oversettelse:
- Text domain: `blodspor-trening`
- Alle strenger wrapped i `__()` og `_e()`
- POT-fil kan genereres for oversettelse

## 📈 Fremtidige Features

Planlagt funksjonalitet:
- [ ] Offline-støtte med Service Workers
- [ ] Progressive Web App (PWA)
- [ ] Eksport til GPX/KML format
- [ ] Integrasjon med fitness-apper (Strava, etc.)
- [ ] Sosiale funksjoner (del spor med andre)
- [ ] Statistikk og fremgangsgrafer
- [ ] Push-notifikasjoner
- [ ] Multi-språk support

## 📄 Lisenser

- **Plugin:** GPL v2 eller senere
- **Leaflet.js:** BSD 2-Clause License
- **OpenStreetMap:** ODbL (data), CC BY-SA (tiles)

## 🙏 Anerkjennelser

Takk til:
- Norsk Kennel Klubb for regler og retningslinjer
- Norsk Retrieverklubb for ressurser om blodsportrening
- OpenStreetMap-bidragsytere
- WordPress-fellesskapet

## 📞 Support og Kontakt

For spørsmål, problemer eller feature-forslag:
- 📧 E-post: [din-epost]
- 💬 GitHub Issues: [repository-url]
- 📖 Dokumentasjon: Se README.md

---

**Utviklet med ❤️ for norske jegere og hundeeiere**

*"En godt trent blodspor-hund kan redde dyreliv ved å finne skadet vilt effektivt."*
