# Blodspor WordPress Theme

Et moderne og responsivt WordPress-tema designet spesielt for Blodspor Trening plugin. Temat gir en profesjonell frontend for hundetrening i blodspor med GPS-tracking og sporplanlegging.

## Funksjoner

### Design
- **Moderne og Rent Design**: Fokus på brukervennlighet og lesbarhet
- **Fullt Responsivt**: Optimalisert for mobil, tablet og desktop
- **CSS Variables**: Enkelt å tilpasse farger og styling
- **Animasjoner**: Smooth scroll-animasjoner og overganger
- **Dark Mode Ready**: Forberedt for mørk modus (kan aktiveres)

### Navigasjon
- **Mobilmeny**: Touch-vennlig hamburger-meny
- **Dropdown-menyer**: Support for multi-nivå menyer
- **Sticky Header**: Header følger med ved scrolling
- **3 Meny-lokasjoner**: Primær, topp, og footer menyer

### Brukerautentisering
- **Innlogging og Registrering**: Egne skjemaer med AJAX
- **Tilpasset Login-side**: Branded login-opplevelse
- **User Account Menu**: Quick access til profil og logout
- **Redirect etter Login**: Direkte til plugin dashboard

### Widget-områder
- **Sidebar**: Hovedsidebar for blog og sider
- **4 Footer Widgets**: Fleksibel footer layout
- **Full Widget Support**: Alle standard WordPress widgets

### Template-filer
- `index.php` - Hovedtemplate med hero section og funksjoner
- `single.php` - Enkeltinnlegg
- `page.php` - Statiske sider
- `archive.php` - Arkivsider
- `search.php` - Søkeresultater
- `404.php` - Feilside med nyttige lenker
- `header.php` - Header med navigasjon
- `footer.php` - Footer med widgets
- `sidebar.php` - Sidebar template
- `comments.php` - Kommentarsystem
- `searchform.php` - Søkeskjema

### Customizer Innstillinger
- **Farger**: Primærfarge, aksentfarge
- **Layout**: Container-bredde
- **Footer**: Tilpass footer-tekst
- **Sosiale Medier**: Facebook, Twitter, Instagram, YouTube, LinkedIn

### JavaScript
- **navigation.js**: Mobilmeny, dropdown, smooth scroll
- **main.js**: Scrollanimasjoner, forms, lazy loading, back-to-top
- **customizer.js**: Live preview i Customizer

## Installasjon

1. Last opp `blodspor-theme` mappen til `wp-content/themes/`
2. Aktiver temat under Utseende → Temaer i WordPress admin
3. Installer og aktiver Blodspor Trening plugin
4. Gå til Utseende → Tilpass for å justere innstillinger

## Oppsett

### Menyer
1. Gå til Utseende → Menyer
2. Opprett menyer og tildel til ønskede lokasjoner:
   - **Primær Meny**: Hovednavigasjon i header
   - **Topp Meny**: Ekstra meny over header (valgfri)
   - **Footer Meny**: Lenker i footer

### Widgets
1. Gå til Utseende → Widgets
2. Dra widgets til ønskede områder:
   - **Sidebar**: Vises på blog og undersider
   - **Footer 1-4**: Fire kolonner i footer

### Logo
1. Gå til Utseende → Tilpass → Nettstedsidentitet
2. Last opp logo (anbefalt størrelse: 300x80px)

### Farger
1. Gå til Utseende → Tilpass → Blodspor Innstillinger → Farger
2. Velg primærfarge (standard: #2d5016)
3. Velg aksentfarge (standard: #ff6b35)

## Shortcodes

Temat legger til flere shortcodes:

```php
[blodspor_login]          // Viser innloggingsskjema
[blodspor_register]       // Viser registreringsskjema
[blodspor_dashboard]      // Viser brukerens dashboard (krever plugin)
```

## Template Hierarchy

```
Front Page:
└── index.php (med hero section og funksjoner)

Blog Posts:
├── single.php
├── archive.php
└── index.php

Pages:
├── page.php
└── index.php

Search:
├── search.php
└── index.php

404:
└── 404.php
```

## Tilpasning

### CSS Variables

Temat bruker CSS-variabler for enkel tilpasning:

```css
:root {
    --color-primary: #2d5016;
    --color-primary-dark: #1a3009;
    --color-secondary: #8b4513;
    --color-accent: #ff6b35;
    --font-body: 'Segoe UI', system-ui, sans-serif;
    --font-heading: 'Georgia', serif;
}
```

### Child Theme

For mer avanserte tilpasninger, opprett et child theme:

1. Opprett mappe: `blodspor-theme-child`
2. Lag `style.css`:

```css
/*
Theme Name: Blodspor Child
Template: blodspor-theme
*/
```

3. Lag `functions.php`:

```php
<?php
add_action('wp_enqueue_scripts', 'blodspor_child_enqueue_styles');
function blodspor_child_enqueue_styles() {
    wp_enqueue_style('parent-style', get_template_directory_uri() . '/style.css');
}
```

## Kompatibilitet

- **WordPress**: 5.0+
- **PHP**: 7.4+
- **Nettlesere**: Chrome, Firefox, Safari, Edge (siste 2 versjoner)
- **Blodspor Trening Plugin**: 1.0+

## Support og Dokumentasjon

For mer hjelp:
- Se plugin-dokumentasjonen i `plugins/blodspor-trening/README.md`
- WordPress Codex: https://codex.wordpress.org/
- Theme Handbook: https://developer.wordpress.org/themes/

## Lisens

Dette temat er lisensiert under GPL v2 eller senere.

## Forfatter

Utviklet for blodspor-trening prosjektet.

## Changelog

### Version 1.0.0
- Første utgivelse
- Komplett responsive design
- Brukerautentisering
- Customizer-integrasjon
- Full plugin-støtte
