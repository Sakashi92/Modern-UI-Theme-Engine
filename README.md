# Modern UI & Theme Engine (`modern.theme.engine`) — Version `0.1`

Modulare Theme-, Header- und Mobile-UX-Engine für das **Unraid WebGUI (Unraid 7.3+)** — entwickelt als sicherheitsgehärtetes, zweisprachiges Plugin (**Deutsch & Englisch**) mit vollständigem Fokus auf Smartphone-Bedienbarkeit und sauberen, konfigurierbaren Presets.

> [!NOTE]
> **Transparenz-Hinweis:** Dieses Projekt befindet sich in **Version `0.1` (Test-Release)** und wurde mit KI-Unterstützung entwickelt. Vor dem Einsatz auf Produktivsystemen wird empfohlen, das Plugin zunächst auf einer Unraid-Testinstanz (inklusive Update-, Deinstallations- und Reboot-Check) zu prüfen.

---

## Installation für Tester

1. **Release-Asset auf GitHub:** Im Repository [Sakashi92/Modern-UI-Theme-Engine](https://github.com/Sakashi92/Modern-UI-Theme-Engine) unter Tag `0.1` das Paket `build/modern.theme.engine-0.1-x86_64-1.txz` als Release-Asset anhängen.
2. **In Unraid installieren:** Im WebGUI unter **Plugins → Plugin installieren** diese URL einfügen:
   ```text
   https://raw.githubusercontent.com/Sakashi92/Modern-UI-Theme-Engine/main/modern.theme.engine.plg
   ```

Nach der Installation stehen alle Einstellungen unter **Einstellungen → Modern UI & Theme Engine** (bzw. **Settings → Modern UI & Theme Engine**) bereit.

---

## Architektur: 5 unabhängige Module

Jedes Modul lässt sich einzeln aktivieren oder deaktivieren:

| Modul | Key | Aufgabe | Dateien |
| :--- | :--- | :--- | :--- |
| **Core Theme & Charts** | `MOD_THEME` | Dark-UI-Styling für Core-WebGUI, globale Hinweis-Banner (`.upgrade_notice` / `.ca_element_notice`) & Plugins (CA `/Apps`, Compose, User Scripts, UD, LXC, SweetAlert2, Shadowbox) sowie Chart.js-Theme-Anpassung | [`styles/tokens.css`](source/usr/local/emhttp/plugins/modern.theme.engine/styles/tokens.css), [`styles/theme-core.css`](source/usr/local/emhttp/plugins/modern.theme.engine/styles/theme-core.css), [`styles/theme-plugins.css`](source/usr/local/emhttp/plugins/modern.theme.engine/styles/theme-plugins.css), [`scripts/theme-charts.js`](source/usr/local/emhttp/plugins/modern.theme.engine/scripts/theme-charts.js) |
| **Header & Banner Builder** | `MOD_HEADER` | 4 Header-Modi (`stock`, `gradient`, `image`, `split`), konfigurierbare Höhe & Abdunklung, Logo-Einfärbung sowie optionales Wasserzeichen (`off`, `geometric`, `custom`) | [`ModernThemeBootstrap.page`](source/usr/local/emhttp/plugins/modern.theme.engine/ModernThemeBootstrap.page) |
| **Mobile App Shell** | `MOD_MOBILE` | Isoliertes Smartphone-Layout (`@media (max-width: 767px)`): Bottom-Navigation (4 frei wählbare Slots + „Mehr“-Drawer), Sticky AppBar, Karten-Tabellen, Touch-Action-Sheets, Nchan Scroll-Guard & Live-Tbody-Patcher | [`styles/mobile.css`](source/usr/local/emhttp/plugins/modern.theme.engine/styles/mobile.css), [`scripts/mobile-tables.js`](source/usr/local/emhttp/plugins/modern.theme.engine/scripts/mobile-tables.js), [`scripts/mobile-shell.js`](source/usr/local/emhttp/plugins/modern.theme.engine/scripts/mobile-shell.js) |
| **UX Polish** | `MOD_UX` | Smart Sticky Auto-Scroll in Update-/Log-Modals (`pre#swaltext`) & einheitliche Dashboard-Tile-Header-Kontrollen (`×` rechts ausgerichtet) | [`scripts/ux-polish.js`](source/usr/local/emhttp/plugins/modern.theme.engine/scripts/ux-polish.js) |
| **Login-Seite (Opt-in)** | `MOD_LOGIN` | Standardmäßig **ausgeschaltet** (`0`). Erstellt `/etc/php.d/mte_login.ini` erst bei expliziter Aktivierung mit Konfliktprüfung gegen bestehende `auto_prepend_file`-Einträge | [`include/login_theme.php`](source/usr/local/emhttp/plugins/modern.theme.engine/include/login_theme.php) |

---

## Eingebaute Presets & Mehrsprachigkeit

- **Zweisprachige Oberfläche (`Auto` / `DE` / `EN`)**: Erkennt automatisch die Unraid-Locale ([`include/i18n.php`](source/usr/local/emhttp/plugins/modern.theme.engine/include/i18n.php)) und bietet einen direkten Sprachumschalter im Einstellungs-Header. Alle Themes und Mobile-Funktionen arbeiten unabhängig von der gewählten Unraid-Sprache.
- **6 neutrale Standard-Presets:**
  - **Obsidian Crimson** (`obsidian_crimson`) — Anthrazit, Karminrot, Messing & Stahlblau (Standard)
  - **Emerald Forge** (`emerald_forge`) — Anthrazit, Smaragd, Gold & Stahlblau
  - **Nord Steel** (`nord_steel`) — Schiefergrau, Stahl-Cyan, Gold & Eisblau
  - **OLED Pitch Black** (`oled_black`) — Reines Schwarz (`#000000` / `#0b0c0f`), Kobalt & Silber
  - **Amber Carbon** (`amber_carbon`) — Carbon, klassisches Unraid-Amber & Sand
  - **Clean Slate** (`clean_slate`) — Zurückhaltendes Neutral-Grau & Stahl

---

## Einstellungs-UI (4 Tabs)

Unter [`ModernThemeEngine.page`](source/usr/local/emhttp/plugins/modern.theme.engine/ModernThemeEngine.page):
1. **Presets & Module**: Preset-Karten, Modul-Schalter, Community-Presets (JSON v1 Export/Import inkl. optionaler Base64-Bilder sowie eigene gespeicherte Presets).
2. **Farben & Stil**: 6 semantische Color-Picker mit Live-WCAG-Kontrastprüfung, Reset auf Preset-Farben, Ecken-Radius (`sharp | modern | soft`), HUD Glow (`off | subtle | medium`), Tabellen-Dichte (`compact | standard`) und **Einheitliche Icons** (`off | mono | accent`) für `/Settings` & `/Tools`.
3. **Header & Banner**: Modus (`stock | gradient | image | split`), Höhe (`60–140 px`), Overlay (`0–80 %`), Logo-Tönung, Wasserzeichen (`off | geometric | custom`) und sicherer Bildupload (JPG/PNG/WebP max. 2 MB).
4. **Mobile, UX & Sicherheit**: Konfiguration der 4 Bottom-Nav-Slots, UX-Schalter, Navbar Quick-Toggle (`SHOW_TOGGLE`), Opt-in-Login-Status inkl. Konflikterkennung sowie Notfall-Bypass-Link.

---

## JSON Preset Schema v1

Beispiel siehe [`presets/obsidian-crimson.json`](presets/obsidian-crimson.json):

```json
{
  "schema": 1,
  "name": "Obsidian Crimson",
  "author": "Modern UI & Theme Engine",
  "colors": {
    "bg": "#0d0e11",
    "surface": "#14161a",
    "primary": "#d93848",
    "secondary": "#c8b48a",
    "link": "#8ab4d8",
    "status_ok": "#c8b48a"
  },
  "style": {
    "radius": "modern",
    "glow": "subtle",
    "density": "standard",
    "icon_style": "off"
  },
  "header": {
    "mode": "gradient",
    "height": 90,
    "overlay_opacity": 45,
    "logo_tint": "preset",
    "watermark": "off"
  }
}
```

*(Optional unterstützt Schema v1 ein `assets`-Objekt mit Base64-Daten-URIs für `banner_bg`, `banner_center` und `watermark`.)*

---

## Notfall-Bypass (`?notheme=1`)

Sollte ein benutzerdefiniertes Preset oder CSS Darstellungsprobleme verursachen, genügt ein Aufruf von:

```text
https://<server-ip>/Dashboard?notheme=1
https://<server-ip>/Settings/ModernThemeEngine?notheme=1
```

Dadurch werden Theme-, Header-, Mobile- und UX-Assets für den aktuellen Request komplett übersprungen, während die Einstellungsseite voll bedienbar bleibt.

---

## Sicherheitsarchitektur

- **Keine Shell-Aufrufe in PHP**: Null Verwendung von `exec`, `shell_exec`, `system`, `passthru`, `popen`, `proc_open`, `eval` oder `unserialize`. PHP-FPM-Reload erfolgt direkt per `posix_kill(SIGUSR2)`.
- **Strikte Allowlists & Atomares Schreiben**: Alle Config-Werte werden vor dem Schreiben über `mte_sanitize_config()` gegen feste Listen/Hex-Regex/Bereiche validiert und atomar via Temp-Datei + `rename()` gespeichert.
- **CSRF Defense-in-Depth**: Jeder Schreib-Endpunkt erzwingt `POST` und prüft Unraids `csrf_terminate`.
- **Upload-Härtung (Kein SVG)**: Akzeptiert ausschließlich JPG, PNG und WebP bis maximal 2 MB nach Prüfung per `finfo` + `getimagesizefromstring()`. Auslieferung über Allowlist-Streamer mit `X-Content-Type-Options: nosniff`.
- **Opt-in Login Hook**: `/etc/php.d/mte_login.ini` wird nicht durch das `.txz`-Paket installiert, sondern nur bei aktiviertem `MOD_LOGIN="1"` (ohne Konflikte mit fremden `auto_prepend_file`-Direktiven) erzeugt und bei Deaktivierung oder Deinstallation sofort entfernt.

---

## Lokales Release-Packaging

Unter Windows (benötigt PowerShell + Python 3):

```powershell
.\scripts\build-release.ps1 -Version "0.1"
```

Das Skript:
1. Aktualisiert `MTE_PLUGIN_VERSION` in `include/config.php`.
2. Erstellt ein deterministisches Slackware-`.txz` unter `build/modern.theme.engine-<Version>-x86_64-1.txz` (`root/root`, LF-Zeilenenden für Textdateien).
3. Berechnet die SHA-256-Prüfsumme und trägt `version` sowie `<SHA256>` automatisch in [`modern.theme.engine.plg`](modern.theme.engine.plg) ein.

---

## Test-Checkliste

- [ ] Frische Unraid-Instanz (7.3+): Installation über `.plg`, Prüfen der Standardkonfiguration (`MOD_LOGIN="0"`, `UI_LANG="auto"`).
- [ ] Alle 4 Tabs in DE & EN testen (Presets, Custom Color + Contrast Meter, Einheitliche Icons, Bild-Upload, JSON-Export/Import inkl. Assets, Mobile Nav-Slots).
- [ ] Desktop (`1440x900`) & Mobile (`390x844`): Dashboard, Main, Shares, Docker, VMs, LXC, Apps, Settings, Tools, Device/Boot-Pages.
- [ ] Opt-in `MOD_LOGIN`: Aktivieren (`mte_login.ini` wird angelegt), `/login` prüfen, Deaktivieren (`mte_login.ini` wird entfernt).
- [ ] `?notheme=1` Notfall-Bypass auf Dashboard und Einstellungsseite verifizieren.
- [ ] Plugin-Update + Reboot-Test (Persistenz auf `/boot/config/plugins/modern.theme.engine/`).
- [ ] Saubere Deinstallation (`Method="remove"`): Entfernt `/usr/local/emhttp/plugins/modern.theme.engine` und `/etc/php.d/mte_login.ini` rückstandslos.

---

## Lizenz

Veröffentlicht unter der [MIT-Lizenz](LICENSE).
