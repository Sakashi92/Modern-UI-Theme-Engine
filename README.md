**Language:** English · [Deutsch](README.de.md)

# Modern UI & Theme Engine (`modern.theme.engine`) — Version `0.1`

Modular theme, header, and mobile UX engine for the **Unraid WebGUI (Unraid 7.3+)** — built as a security-hardened, bilingual plugin (**English & German**) focused on smartphone usability and clean, customizable presets.

> [!NOTE]
> **Transparency Note:** This project is in **version `0.1` (initial test release)** and was developed with AI assistance. Before deploying to production servers, testing on a dedicated Unraid test instance (including plugin updates, uninstallation, and reboots) is recommended.

---

## Screenshots

### Desktop Dashboard (Custom Split-Banner Theme)
![Desktop Dashboard](docs/screenshots/desktop-dashboard.png)

### Settings UI — Presets & Modules / Colors, Contrast & Unified Icons
| Presets & Modules | Colors, Contrast & Unified Icons |
| :---: | :---: |
| ![Settings Presets](docs/screenshots/desktop-settings.png) | ![Settings Colors & Style](docs/screenshots/desktop-colors.png) |

### Unified Plugin Icons (`/Settings` & `/Tools`)
![Unified Monochrome Plugin Icons](docs/screenshots/desktop-unified-icons.png)

### Smartphone App Shell (`< 768px`)
![Mobile App Shell Showcase](docs/screenshots/mobile-showcase.png)

---

## Installation for Testers

1. **Release asset on GitHub:** Ensure `build/modern.theme.engine-0.1-x86_64-1.txz` is attached to release tag `0.1` in [Sakashi92/Modern-UI-Theme-Engine](https://github.com/Sakashi92/Modern-UI-Theme-Engine).
2. **Install in Unraid:** Open **Plugins → Install Plugin** in the Unraid WebGUI and paste:
   ```text
   https://raw.githubusercontent.com/Sakashi92/Modern-UI-Theme-Engine/main/modern.theme.engine.plg
   ```

After installation, open **Settings → Modern UI & Theme Engine** (or **Einstellungen → Modern UI & Theme Engine**).

---

## Architecture: 5 Independent Modules

Each module can be toggled independently:

| Module | Key | Purpose | Files |
| :--- | :--- | :--- | :--- |
| **Core Theme & Charts** | `MOD_THEME` | Dark UI styling for core WebGUI, global floating notices (`.upgrade_notice` / `.ca_element_notice`) & plugins (CA `/Apps`, Compose, User Scripts, UD, LXC, SweetAlert2, Shadowbox) plus Chart.js theming | [`styles/tokens.css`](source/usr/local/emhttp/plugins/modern.theme.engine/styles/tokens.css), [`styles/theme-core.css`](source/usr/local/emhttp/plugins/modern.theme.engine/styles/theme-core.css), [`styles/theme-plugins.css`](source/usr/local/emhttp/plugins/modern.theme.engine/styles/theme-plugins.css), [`scripts/theme-charts.js`](source/usr/local/emhttp/plugins/modern.theme.engine/scripts/theme-charts.js) |
| **Header & Banner Builder** | `MOD_HEADER` | 4 header modes (`stock`, `gradient`, `image`, `split`), configurable height & overlay opacity, logo tinting, and optional watermark (`off`, `geometric`, `custom`) | [`ModernThemeBootstrap.page`](source/usr/local/emhttp/plugins/modern.theme.engine/ModernThemeBootstrap.page) |
| **Mobile App Shell** | `MOD_MOBILE` | Isolated smartphone layout (`@media (max-width: 767px)`): bottom navigation (4 configurable slots + "More" drawer), sticky app top bar, card tables, touch action sheets, Nchan scroll guard & live tbody patcher | [`styles/mobile.css`](source/usr/local/emhttp/plugins/modern.theme.engine/styles/mobile.css), [`scripts/mobile-tables.js`](source/usr/local/emhttp/plugins/modern.theme.engine/scripts/mobile-tables.js), [`scripts/mobile-shell.js`](source/usr/local/emhttp/plugins/modern.theme.engine/scripts/mobile-shell.js) |
| **UX Polish** | `MOD_UX` | Smart sticky auto-scroll in update/log modals (`pre#swaltext`) & unified dashboard tile header controls (aligned `×` close icons) | [`scripts/ux-polish.js`](source/usr/local/emhttp/plugins/modern.theme.engine/scripts/ux-polish.js) |
| **Login Page (Opt-in)** | `MOD_LOGIN` | Disabled by default (`0`). Creates `/etc/php.d/mte_login.ini` only when explicitly enabled, with conflict detection against other `auto_prepend_file` directives | [`include/login_theme.php`](source/usr/local/emhttp/plugins/modern.theme.engine/include/login_theme.php) |

---

## Built-in Presets & Multi-Language Support

- **Bilingual Settings & Mobile UI (`Auto` / `DE` / `EN`)**: Automatically detects Unraid's locale ([`include/i18n.php`](source/usr/local/emhttp/plugins/modern.theme.engine/include/i18n.php)) and includes a quick switcher in the settings header. All themes and mobile modules work regardless of the active Unraid WebGUI language.
- **6 neutral built-in presets:**
  - **Obsidian Crimson** (`obsidian_crimson`) — Anthracite, crimson red, brass gold & steel blue (Default)
  - **Emerald Forge** (`emerald_forge`) — Anthracite, emerald green, gold & steel blue
  - **Nord Steel** (`nord_steel`) — Slate gray, steel cyan, gold & ice blue
  - **OLED Pitch Black** (`oled_black`) — Pitch black (`#000000` / `#0b0c0f`), cobalt & silver
  - **Amber Carbon** (`amber_carbon`) — Carbon dark, classic Unraid amber & sand
  - **Clean Slate** (`clean_slate`) — Restrained neutral slate gray & steel

---

## Settings UI (4 Tabs)

Located at [`ModernThemeEngine.page`](source/usr/local/emhttp/plugins/modern.theme.engine/ModernThemeEngine.page):
1. **Presets & Modules**: Preset cards, module toggles, Community Presets (JSON v1 export/import with optional embedded Base64 images, plus saved custom presets).
2. **Colors & Style**: 6 semantic color pickers with live WCAG contrast check, preset color reset, corner radius (`sharp | modern | soft`), HUD glow (`off | subtle | medium`), table density (`compact | standard`), and **Unified Icons** (`off | mono | accent`) for `/Settings` & `/Tools`.
3. **Header & Banner**: Mode (`stock | gradient | image | split`), height (`60–140 px`), overlay darkening (`0–80 %`), logo tint, watermark (`off | geometric | custom`), and hardened image upload (JPG/PNG/WebP max. 2 MB).
4. **Mobile, UX & Security**: Configuration of the 4 bottom navigation slots, UX toggles, navbar quick-toggle (`SHOW_TOGGLE`), opt-in login status with conflict check, and emergency bypass link.

---

## JSON Preset Schema v1

Example in [`presets/obsidian-crimson.json`](presets/obsidian-crimson.json):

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

*(Schema v1 optionally supports an `assets` object containing Base64 data URIs for `banner_bg`, `banner_center`, and `watermark`.)*

---

## Emergency Bypass (`?notheme=1`)

If a custom preset or CSS rule causes display issues, append `?notheme=1` to any Unraid URL:

```text
https://<server-ip>/Dashboard?notheme=1
https://<server-ip>/Settings/ModernThemeEngine?notheme=1
```

All theme, header, mobile, and UX assets are skipped for that request while the plugin settings page remains fully accessible.

---

## Security Architecture

- **Zero Shell Calls in PHP**: No `exec`, `shell_exec`, `system`, `passthru`, `popen`, `proc_open`, `eval`, or `unserialize`. PHP-FPM reloads directly via `posix_kill(SIGUSR2)`.
- **Strict Allowlists & Atomic Writes**: Every configuration value is validated by `mte_sanitize_config()` against strict enums, hex regexes, and numeric bounds, then written atomically via temp file + `rename()`.
- **CSRF Defense-in-Depth**: All write endpoints enforce `POST` and verify Unraid's `csrf_terminate`.
- **Upload Hardening (No SVG)**: Accepts only JPG, PNG, and WebP up to 2 MB, verified via `finfo` + `getimagesizefromstring()`, and served through an allowlisted streamer with `X-Content-Type-Options: nosniff`.
- **Opt-in Login Hook**: `/etc/php.d/mte_login.ini` is not shipped inside the `.txz` archive; it is written only when `MOD_LOGIN="1"` is enabled without `auto_prepend_file` conflicts and removed immediately upon disabling or uninstalling.

---

## Local Release Packaging

On Windows (requires PowerShell + Python 3):

```powershell
.\scripts\build-release.ps1 -Version "0.1"
```

The script:
1. Updates `MTE_PLUGIN_VERSION` in `include/config.php`.
2. Builds a deterministic Slackware `.txz` at `build/modern.theme.engine-<Version>-x86_64-1.txz` (`root/root`, LF line endings for text files).
3. Computes SHA-256 and updates `version` and `<SHA256>` in [`modern.theme.engine.plg`](modern.theme.engine.plg).

---

## License

Released under the [MIT License](LICENSE).
