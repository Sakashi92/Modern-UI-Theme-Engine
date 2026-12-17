<?php
/* Copyright 2026, Patrick / Community Contributors
 * Bilingual (DE / EN) localization dictionary & Unraid locale resolver.
 */

/**
 * Detects the active Unraid WebGUI locale ('de_DE', '', 'en_US', etc.).
 */
function mte_detect_unraid_locale(): string
{
    if (isset($_SESSION['locale']) && is_string($_SESSION['locale']) && trim($_SESSION['locale']) !== '') {
        return trim($_SESSION['locale']);
    }

    if (isset($GLOBALS['display']['locale']) && is_string($GLOBALS['display']['locale']) && trim($GLOBALS['display']['locale']) !== '') {
        return trim($GLOBALS['display']['locale']);
    }

    $dynCfg = '/boot/config/plugins/dynamix/dynamix.cfg';
    if (is_file($dynCfg) && is_readable($dynCfg)) {
        $parsed = @parse_ini_file($dynCfg, true, INI_SCANNER_RAW);
        if (is_array($parsed)) {
            $loc = $parsed['display']['locale'] ?? ($parsed['locale'] ?? '');
            if (is_string($loc) && trim($loc) !== '') {
                return trim($loc);
            }
        }
    }

    return '';
}

/**
 * Resolves effective UI language ('de' or 'en') from config UI_LANG ('auto'|'de'|'en').
 */
function mte_resolve_lang(?array $cfg = null): string
{
    $pref = 'auto';
    if (is_array($cfg)) {
        $pref = (string)($cfg['UI_LANG'] ?? 'auto');
    } elseif (defined('MTE_CFG_FILE') && is_file(MTE_CFG_FILE) && is_readable(MTE_CFG_FILE)) {
        $parsed = @parse_ini_file(MTE_CFG_FILE, false, INI_SCANNER_RAW);
        if (is_array($parsed) && isset($parsed['UI_LANG'])) {
            $pref = (string)$parsed['UI_LANG'];
        }
    }
    if ($pref === 'de' || $pref === 'en') {
        return $pref;
    }

    $locale = strtolower(mte_detect_unraid_locale());
    if ($locale !== '' && strpos($locale, 'de') === 0) {
        return 'de';
    }
    return 'en';
}

/**
 * Gets or sets the cached language for the current request.
 */
function mte_current_lang(?string $set = null): string
{
    static $cached = null;
    if ($set === 'de' || $set === 'en') {
        $cached = $set;
        return $cached;
    }
    if ($cached === null) {
        $cached = mte_resolve_lang();
    }
    return $cached;
}

/**
 * Returns the full DE / EN translation catalog.
 */
function mte_translations(): array
{
    return [
        'de' => [
            // Header & Master
            'subtitle'              => 'Modulare Theme- & Smartphone-App-Engine für Unraid 7.3+',
            'lang_switch_aria'      => 'Sprache der Plugin-Oberfläche',
            'lang_auto'             => 'Auto',
            'lang_de'               => 'DE',
            'lang_en'               => 'EN',
            'master_label'          => 'Modern UI & Theme Engine aktivieren',
            'master_aria'           => 'Modern UI & Theme Engine aktivieren',
            'master_note_prefix'    => 'Jederzeit sofort umschaltbar • Notfall-Bypass per',
            'state_on'              => 'EIN',
            'state_off'             => 'AUS',

            // Tabs
            'tab_bar_aria'          => 'Engine Bereiche',
            'tab_presets'           => 'Presets & Module',
            'tab_colors'            => 'Farben & Stil',
            'tab_header'            => 'Header & Banner',
            'tab_mobile'            => 'Mobile, UX & Sicherheit',

            // Tab 1: Modules & Presets
            'sec_modules'           => 'Aktive Module (einzeln schaltbar)',
            'mod_theme_title'       => 'Theme & Farb-Tokens',
            'mod_theme_hint'        => 'WebGUI, Tabellen, Charts, CA (/Apps), Compose, User Scripts & Dialoge',
            'mod_header_title'      => 'Header & Banner-Styling',
            'mod_header_hint'       => 'Eigene Banner, Verläufe, Höhe, Abdunklung & Wasserzeichen',
            'mod_mobile_title'      => 'Smartphone-App-Modus (< 768px)',
            'mod_mobile_hint'       => 'App-Topbar, Bottom-Bar, Touch-Karten & ⋮-Menüs (Desktop ab 768px unberührt)',
            'mod_ux_title'          => 'UX-Verbesserungen',
            'mod_ux_hint'           => 'Smart Sticky Auto-Scroll in Update-Modals & einheitliche Dashboard-Kachel-Icons',

            'sec_presets'           => 'Standard-Presets',
            'preset_active_pill'    => 'Aktiv',
            'preset_custom_default' => 'Custom Preset',
            'preset_import_default' => 'Importiertes Preset',
            'preset_desc_obsidian_crimson' => 'Anthrazit, Karminrot, Messing & Stahlblau',
            'preset_desc_emerald_forge'    => 'Anthrazit, Smaragd, Gold & Stahlblau',
            'preset_desc_nord_steel'       => 'Schiefergrau, Stahl-Cyan, Gold & Eisblau',
            'preset_desc_oled_black'       => 'Reines Schwarz (#000), Kobalt & Silber',
            'preset_desc_amber_carbon'     => 'Carbon, klassisches Unraid-Amber & Sand',
            'preset_desc_clean_slate'      => 'Zurückhaltendes Neutral-Grau & Stahl',

            // Community Presets
            'sec_community_presets' => 'Community-Presets (JSON v1)',
            'btn_export_preset'     => 'Preset exportieren',
            'btn_import_json'       => 'JSON-Datei importieren',
            'export_inc_assets'     => 'Header- & Wasserzeichen-Bilder mit sichern / exportieren ({count} {noun} vorhanden)',
            'noun_image_sg'         => 'Bild',
            'noun_image_pl'         => 'Bilder',
            'placeholder_preset_name' => 'Name für aktuelles Preset (z. B. mein-dark-steel)',
            'btn_save_custom'       => 'Als Preset sichern',
            'btn_load'              => 'Laden',
            'btn_delete'            => 'Löschen',

            // Tab 2: Colors & Style
            'sec_colors_title'      => '6 Semantische Hauptfarben',
            'color_mode_custom'     => 'Benutzerdefiniert',
            'color_mode_preset'     => 'Preset-Standard',
            'contrast_label'        => 'Kontrast: {ratio}:1 {status}',
            'contrast_low'          => '(Niedrig)',
            'btn_reset_colors'      => 'Preset-Farben wiederherstellen',
            'color_bg_label'        => 'Seiten-Hintergrund',
            'color_bg_hint'         => 'Äußerer Hintergrund & Balken',
            'color_surface_label'   => 'Karten & Tabellen',
            'color_surface_hint'    => 'Oberfläche für Panels & Zeilen',
            'color_primary_label'   => 'Primär-Akzent',
            'color_primary_hint'    => 'Aktive Tabs, Buttons & Balken',
            'color_secondary_label' => 'Sekundär / Metall',
            'color_secondary_hint'  => 'Rahmen & Überschriften',
            'color_link_label'      => 'Links & Info',
            'color_link_hint'       => 'Klickbare Links & Symbole',
            'color_statusok_label'  => 'Status OK',
            'color_statusok_hint'   => 'Laufende Dienste & Array OK',

            'opt_radius_label'      => 'Ecken-Radius',
            'opt_radius_hint'       => 'Form von Karten, Tabs und Eingabefeldern',
            'opt_radius_sharp'      => 'Kantig',
            'opt_radius_modern'     => 'Modern',
            'opt_radius_soft'       => 'Weich',
            'opt_glow_label'        => 'HUD Glow',
            'opt_glow_hint'         => 'Dezenter Leuchteffekt bei Fokus und Hover',
            'opt_glow_off'          => 'Aus',
            'opt_glow_subtle'       => 'Dezent',
            'opt_glow_medium'       => 'Mittel',
            'opt_density_label'     => 'Tabellen-Dichte',
            'opt_density_hint'      => 'Abstände innerhalb von Tabellen und Listen',
            'opt_density_compact'   => 'Kompakt',
            'opt_density_standard'  => 'Standard',
            'opt_iconstyle_label'   => 'Einheitliche Icons',
            'opt_iconstyle_hint'    => 'Gleicht bunte Plugin-Icons auf Einstellungen & Werkzeuge optisch an',
            'opt_iconstyle_off'     => 'Original',
            'opt_iconstyle_mono'    => 'Monochrom',
            'opt_iconstyle_accent'  => 'Theme-Akzent',

            // Tab 3: Header & Banner
            'hdr_mode_label'        => 'Header-Modus',
            'hdr_mode_hint'         => 'Steuert Banner & Hintergrund im oberen Unraid-Kopfbereich',
            'hdr_mode_stock'        => 'Unraid Standard',
            'hdr_mode_gradient'     => 'Preset-Farbverlauf',
            'hdr_mode_image'        => 'Eigenes Bannerbild',
            'hdr_mode_split'        => 'Split (Emblem + Kachel-Hintergrund)',
            'hdr_height_label'      => 'Desktop Header-Höhe:',
            'hdr_height_hint'       => 'Bereich zwischen 60 px (kompakt) und 140 px (großes Banner)',
            'hdr_overlay_label'     => 'Banner-Abdunklung (Overlay):',
            'hdr_overlay_hint'      => 'Verbessert die Lesbarkeit von weißer Schrift auf hellen Bannern',
            'logo_tint_label'       => 'UNRAID-Logo-Tönung',
            'logo_tint_hint'        => 'Passt den Farbton des Header-Logos ans aktive Design an',
            'logo_tint_preset'      => 'Passend zum Preset',
            'logo_tint_none'        => 'Original (Unverändert)',
            'logo_tint_crimson'     => 'Karminrot',
            'logo_tint_emerald'     => 'Smaragd',
            'logo_tint_cyan'        => 'Cyan / Stahl',
            'logo_tint_amber'       => 'Amber',
            'wm_label'              => 'Hintergrund-Wasserzeichen',
            'wm_hint'               => 'Dezentes Emblem unten rechts auf Desktop-Ansichten',
            'wm_off'                => 'Aus',
            'wm_geometric'          => 'Geometrisches Emblem',
            'wm_custom'             => 'Eigenes hochgeladenes Bild',

            'sec_assets'            => 'Eigene Bilder verwalten (JPG, PNG, WebP — max. 2 MB)',
            'asset_bg_title'        => 'Header-Hintergrund (Full-Bleed / Kachel)',
            'asset_bg_hint'         => 'Empfohlen: breites JPG/PNG/WebP (max. 2 MB)',
            'asset_center_title'    => 'Zentrales Header-Emblem (Split-Modus)',
            'asset_center_hint'     => 'Optional: freigestelltes PNG/WebP mit Transparenz',
            'asset_wm_title'        => 'Hintergrund-Wasserzeichen (Custom-Modus)',
            'asset_wm_hint'         => 'Optional: dezentes PNG/WebP für unten rechts',
            'asset_active'          => 'Aktiv:',
            'asset_none'            => 'Kein eigenes Bild hinterlegt',
            'btn_upload'            => 'Hochladen',
            'btn_remove'            => 'Entfernen',

            // Tab 4: Mobile, UX & Security
            'sec_bottom_bar'        => 'Smartphone Bottom-Bar (4 Hauptbereiche + „Mehr“)',
            'slot_label'            => 'Slot',
            'slot_shares'           => 'Freigaben',
            'slot_settings'         => 'Einstellungen',
            'ux_swal_title'         => 'Smart Sticky Auto-Scroll in Update-Modals',
            'ux_swal_hint'          => 'Pausiert automatisches Runterscrollen im Docker-/Plugin-Log beim Hochscrollen',
            'ux_tiles_title'        => 'Dashboard-Kachel-Controls vereinheitlichen',
            'ux_tiles_hint'         => 'Richtet Schließen- (`×`) & Einstellungs-Symbole inkl. Legacy-Plugins (z. B. LXC) sauber rechts aus',
            'ux_toggle_title'       => 'Quick-Toggle in der Navigationsleiste',
            'ux_toggle_hint'        => 'Symbol oben rechts zum schnellen Ein-/Ausschalten (Shift+Klick öffnet Einstellungen)',
            'ux_login_title'        => 'Login-Seite themen (Opt-in)',
            'ux_login_hint'         => 'Gestaltet `/login` & `/logout` über `/etc/php.d/mte_login.ini` mit Konfliktschutz und `posix_kill(SIGUSR2)`-Reload. Wird beim Deaktivieren sofort entfernt.',
            'ux_login_conflict'     => 'Hinweis: /etc/php.d/{file} setzt bereits auto_prepend_file.',

            // Footer
            'btn_apply'             => 'Übernehmen',
            'btn_reset_defaults'    => 'Standard wiederherstellen',
            'integrity_prefix'      => 'System-Integrität: Keine Core-Dateien modifiziert •',
            'integrity_bypass'      => 'Notfall-Ansicht (`?notheme=1`)',

            // Settings JS messages
            'js_saving'             => 'Einstellungen gespeichert — Oberfläche wird aktualisiert...',
            'js_save_fail'          => 'Speichern fehlgeschlagen.',
            'js_net_csrf'           => 'Netzwerk- oder CSRF-Fehler.',
            'js_colors_reset'       => 'Preset-Farben wiederhergestellt...',
            'js_defaults_reset'     => 'Standardwerte wiederhergestellt...',
            'js_enter_preset_name'  => 'Bitte zuerst einen Preset-Namen eingeben.',
            'js_custom_saved'       => 'Benutzerdefiniertes Preset gespeichert.',
            'js_custom_loaded'      => 'Benutzerdefiniertes Preset geladen...',
            'js_custom_deleted'     => 'Preset gelöscht.',
            'js_import_too_big'     => 'Preset-Datei darf maximal 7 MB groß sein.',
            'js_importing'          => 'Preset wird importiert...',
            'js_import_ok'          => 'Preset "{name}"{extra} importiert...',
            'js_import_extra'       => ' (inkl. {count} Bildern)',
            'js_import_fail'        => 'Import fehlgeschlagen.',
            'js_import_err'         => 'Fehler beim Preset-Import.',
            'js_file_read_err'      => 'Preset-Datei konnte nicht gelesen werden.',
            'js_img_size_err'       => 'Bild muss zwischen 1 Byte und 2 MB groß sein (gewählt: {mb} MB).',
            'js_uploading'          => 'Bild wird hochgeladen...',
            'js_upload_ok'          => 'Bild hochgeladen und aktiv.',
            'js_upload_fail'        => 'Upload fehlgeschlagen.',
            'js_upload_net_err'     => 'Netzwerkfehler beim Hochladen.',
            'js_img_read_err'       => 'Bilddatei konnte im Browser nicht gelesen werden.',
            'js_remove_ok'          => 'Bild entfernt.',
            'js_remove_fail'        => 'Entfernen fehlgeschlagen.',
            'js_remove_net_err'     => 'Netzwerkfehler beim Entfernen.',
            'js_lang_switching'     => 'Sprache wird umgestellt...',

            // Backend API errors
            'err_csrf'              => 'CSRF-Schutz nicht initialisiert.',
            'err_save_flash'        => 'Konfiguration konnte nicht auf dem Flash-Laufwerk gespeichert werden.',
            'err_save_generic'      => 'Konfiguration konnte nicht gespeichert werden.',
            'err_login_sync'        => 'Login-Hook konnte nicht synchronisiert werden.',
            'err_custom_not_found'  => 'Benutzerdefiniertes Preset nicht gefunden.',
            'err_invalid_slot'      => 'Ungültiger Asset-Slot.',
            'err_upload_code'       => 'Upload fehlgeschlagen (Fehlercode {code}).',
            'err_img_bounds'        => 'Bild muss zwischen 1 Byte und 2 MB groß sein.',
            'err_no_img'            => 'Keine Bilddatei empfangen.',
            'err_no_preset_json'    => 'Kein Preset-JSON übergeben.',
            'err_preset_limit'      => 'Preset-JSON überschreitet das Limit von {limit}.',
            'err_invalid_json'      => 'Ungültiges JSON-Format.',
            'err_unsupported_schema'=> 'Nicht unterstütztes Preset-Schema (erwartet schema: 1).',
            'err_preset_colors_req' => 'Preset erfordert gültige Hex-Farben für colors.surface und colors.primary (#rrggbb).',
            'err_embedded_img'      => 'Eingebettetes Bild „{slot}“ ungültig oder zu groß.',
            'err_invalid_b64'       => 'Ungültige Base64-Bilddaten.',
            'err_invalid_img_type'  => 'Nur gültige JPG-, PNG- oder WebP-Bilder sind erlaubt (kein SVG).',
            'err_mkdir_assets'      => 'Asset-Ordner konnte nicht erstellt werden.',
            'err_file_write'        => 'Datei konnte nicht gespeichert werden.',
            'err_file_rename'       => 'Datei konnte nicht aktiviert werden.',
            'err_login_missing'     => 'login_theme.php nicht gefunden.',
            'err_login_conflict'    => 'Konflikt erkannt: /etc/php.d/{file} setzt bereits auto_prepend_file. Login-Theme bleibt zum Schutz anderer Plugins deaktiviert.',
            'err_login_write'       => 'PHP-Login-Hook konnte nicht geschrieben werden.',
            'err_login_enable'      => 'PHP-Login-Hook konnte nicht aktiviert werden.',
            'err_login_remove'      => 'PHP-Login-Hook konnte nicht entfernt werden.',
            'err_preset_name'       => 'Ungültiger Preset-Name (erlaubt sind a-z, 0-9, Bindestrich).',
            'err_mkdir_presets'     => 'Preset-Verzeichnis konnte nicht erstellt werden.',
            'err_save_custom'       => 'Custom-Preset konnte nicht gespeichert werden.',

            // Bootstrap quick toggle
            'toggle_tip_on'         => 'Modern UI & Theme Engine: EIN (Klicken zum Ausschalten • Shift+Klick für Einstellungen)',
            'toggle_tip_off'        => 'Modern UI & Theme Engine: AUS (Klicken zum Einschalten • Shift+Klick für Einstellungen)',

            // Frontend Mobile / UX strings
            'mob_more'              => 'Mehr',
            'mob_nav_tools'         => 'Navigation & Tools',
            'mob_close'             => 'Schließen',
            'mob_search_ph'         => 'Bereich oder Einstellung suchen...',
            'mob_all_sections'      => 'ALLE BEREICHE',
            'mob_quick_actions'     => 'SCHNELLAKTIONEN',
            'mob_theme_turn_off'    => 'Theme: EIN (Ausschalten)',
            'mob_settings'          => 'Einstellungen',
            'mob_categories'        => 'Kategorien',
            'mob_open_search_aria'  => 'Suche und Menü öffnen',
            'mob_open_search_title' => 'Suche & Menü',
            'mob_back'              => 'Zurück',
            'mob_filter_ph'         => 'Einstellung oder Tool filtern...',
            'mob_clear_filter'      => 'Filter löschen',
            'mob_lbl_shares'        => 'Freigaben',
            'mob_lbl_settings'      => 'Einstellungen',
            'mob_lbl_tools'         => 'Werkzeuge',
            'mob_lbl_users'         => 'Benutzer',
            'tbl_actions'           => 'Aktionen',
            'tbl_actions_for'       => 'Aktionen für {title} öffnen',
            'tbl_disk'              => 'Datenträger',
            'tbl_open_settings'     => 'Einstellungen öffnen',
            'tbl_pool_details'      => 'Pool-Details',
            'tbl_browse_files'      => 'Dateien durchsuchen',
            'tbl_disk_log'          => 'Datenträgerprotokoll',
            'tbl_spin_down'         => 'Herunterfahren (Spin Down)',
            'tbl_spin_up'           => 'Aufwecken (Spin Up)',
            'tbl_dev_settings'      => 'Geräteeinstellungen',
            'tbl_remove_cfg'        => 'Konfiguration entfernen',
            'tbl_share'             => 'Freigabe',
            'tbl_share_settings'    => 'Freigabeeinstellungen',
            'tbl_compute_size'      => 'Größe berechnen',
            'tbl_plugin_settings'   => 'Plugin-Einstellungen',
            'tbl_update'            => 'Aktualisieren',
            'tbl_help_support'      => 'Hilfe / Support-Forum',
            'tbl_remove'            => 'Entfernen',
            'tbl_snap_settings'     => 'Snapshot-Einstellungen',
            'tbl_create_restore'    => 'Erstellen / Wiederherstellen',
            'tbl_browse'            => 'Durchsuchen',
            'tbl_delete'            => 'Löschen',
            'tbl_prev'              => 'Vorheriges',
            'tbl_next'              => 'Nächstes',
            'tbl_us_hdrs'           => ['Skript', 'Ausführen', 'Hintergrund', 'Zeitplan', 'Cron', 'Protokoll', 'Status'],
            'ux_jump_bottom_aria'   => 'Zum Ende scrollen',
            'ux_jump_bottom_label'  => 'Zum Ende',
        ],
        'en' => [
            // Header & Master
            'subtitle'              => 'Modular theme & smartphone app engine for Unraid 7.3+',
            'lang_switch_aria'      => 'Plugin interface language',
            'lang_auto'             => 'Auto',
            'lang_de'               => 'DE',
            'lang_en'               => 'EN',
            'master_label'          => 'Enable Modern UI & Theme Engine',
            'master_aria'           => 'Enable Modern UI & Theme Engine',
            'master_note_prefix'    => 'Switch anytime with zero core edits • Emergency bypass via',
            'state_on'              => 'ON',
            'state_off'             => 'OFF',

            // Tabs
            'tab_bar_aria'          => 'Engine Sections',
            'tab_presets'           => 'Presets & Modules',
            'tab_colors'            => 'Colors & Style',
            'tab_header'            => 'Header & Banner',
            'tab_mobile'            => 'Mobile, UX & Security',

            // Tab 1: Modules & Presets
            'sec_modules'           => 'Active Modules (individually toggleable)',
            'mod_theme_title'       => 'Theme & Color Tokens',
            'mod_theme_hint'        => 'WebGUI, tables, charts, CA (/Apps), Compose, User Scripts & dialogs',
            'mod_header_title'      => 'Header & Banner Styling',
            'mod_header_hint'       => 'Custom banners, gradients, height, overlay darkening & watermark',
            'mod_mobile_title'      => 'Smartphone App Mode (< 768px)',
            'mod_mobile_hint'       => 'App top bar, bottom bar, touch cards & ⋮ action sheets (Desktop >= 768px unchanged)',
            'mod_ux_title'          => 'UX Enhancements',
            'mod_ux_hint'           => 'Smart sticky auto-scroll in update modals & aligned dashboard tile controls',

            'sec_presets'           => 'Built-in Presets',
            'preset_active_pill'    => 'Active',
            'preset_custom_default' => 'Custom Preset',
            'preset_import_default' => 'Imported Preset',
            'preset_desc_obsidian_crimson' => 'Obsidian, crimson red, brass gold & steel blue',
            'preset_desc_emerald_forge'    => 'Anthracite, emerald green, gold & steel blue',
            'preset_desc_nord_steel'       => 'Slate gray, steel cyan, gold & ice blue',
            'preset_desc_oled_black'       => 'Pitch black (#000), cobalt & silver',
            'preset_desc_amber_carbon'     => 'Carbon dark, classic Unraid amber & sand',
            'preset_desc_clean_slate'      => 'Restrained neutral slate gray & steel',

            // Community Presets
            'sec_community_presets' => 'Community Presets (JSON v1)',
            'btn_export_preset'     => 'Export Preset',
            'btn_import_json'       => 'Import JSON File',
            'export_inc_assets'     => 'Include header & watermark images in export / save ({count} {noun} stored)',
            'noun_image_sg'         => 'image',
            'noun_image_pl'         => 'images',
            'placeholder_preset_name' => 'Name for current preset (e.g. my-dark-steel)',
            'btn_save_custom'       => 'Save as Preset',
            'btn_load'              => 'Load',
            'btn_delete'            => 'Delete',

            // Tab 2: Colors & Style
            'sec_colors_title'      => '6 Semantic Primary Colors',
            'color_mode_custom'     => 'Custom',
            'color_mode_preset'     => 'Preset Default',
            'contrast_label'        => 'Contrast: {ratio}:1 {status}',
            'contrast_low'          => '(Low)',
            'btn_reset_colors'      => 'Restore Preset Colors',
            'color_bg_label'        => 'Page Background',
            'color_bg_hint'         => 'Outer background & frame bars',
            'color_surface_label'   => 'Cards & Tables',
            'color_surface_hint'    => 'Surface for panels & table rows',
            'color_primary_label'   => 'Primary Accent',
            'color_primary_hint'    => 'Active tabs, buttons & indicators',
            'color_secondary_label' => 'Secondary / Metal',
            'color_secondary_hint'  => 'Borders & section headings',
            'color_link_label'      => 'Links & Info',
            'color_link_hint'       => 'Clickable links & info icons',
            'color_statusok_label'  => 'Status OK',
            'color_statusok_hint'   => 'Running services & array OK',

            'opt_radius_label'      => 'Corner Radius',
            'opt_radius_hint'       => 'Shape of cards, tabs, and input fields',
            'opt_radius_sharp'      => 'Sharp',
            'opt_radius_modern'     => 'Modern',
            'opt_radius_soft'       => 'Soft',
            'opt_glow_label'        => 'HUD Glow',
            'opt_glow_hint'         => 'Subtle highlight glow on focus and hover',
            'opt_glow_off'          => 'Off',
            'opt_glow_subtle'       => 'Subtle',
            'opt_glow_medium'       => 'Medium',
            'opt_density_label'     => 'Table Density',
            'opt_density_hint'      => 'Vertical and horizontal spacing inside tables & lists',
            'opt_density_compact'   => 'Compact',
            'opt_density_standard'  => 'Standard',
            'opt_iconstyle_label'   => 'Unified Icons',
            'opt_iconstyle_hint'    => 'Visually harmonizes colorful plugin icons on Settings & Tools',
            'opt_iconstyle_off'     => 'Original',
            'opt_iconstyle_mono'    => 'Monochrome',
            'opt_iconstyle_accent'  => 'Theme Accent',

            // Tab 3: Header & Banner
            'hdr_mode_label'        => 'Header Mode',
            'hdr_mode_hint'         => 'Controls banner & background in the top Unraid header',
            'hdr_mode_stock'        => 'Unraid Stock',
            'hdr_mode_gradient'     => 'Preset Gradient',
            'hdr_mode_image'        => 'Custom Banner Image',
            'hdr_mode_split'        => 'Split (Center Emblem + Tiled Background)',
            'hdr_height_label'      => 'Desktop Header Height:',
            'hdr_height_hint'       => 'Range from 60 px (compact) to 140 px (tall banner)',
            'hdr_overlay_label'     => 'Banner Darkening (Overlay):',
            'hdr_overlay_hint'      => 'Improves white text legibility on bright banners',
            'logo_tint_label'       => 'UNRAID Logo Tint',
            'logo_tint_hint'        => 'Matches header logo color to the active theme',
            'logo_tint_preset'      => 'Match Preset',
            'logo_tint_none'        => 'Original (Unchanged)',
            'logo_tint_crimson'     => 'Crimson',
            'logo_tint_emerald'     => 'Emerald',
            'logo_tint_cyan'        => 'Cyan / Steel',
            'logo_tint_amber'       => 'Amber',
            'wm_label'              => 'Background Watermark',
            'wm_hint'               => 'Subtle emblem in the bottom-right corner on desktop views',
            'wm_off'                => 'Off',
            'wm_geometric'          => 'Geometric Emblem',
            'wm_custom'             => 'Custom Uploaded Image',

            'sec_assets'            => 'Manage Custom Images (JPG, PNG, WebP — max. 2 MB)',
            'asset_bg_title'        => 'Header Background (Full-Bleed / Tile)',
            'asset_bg_hint'         => 'Recommended: wide JPG/PNG/WebP (max. 2 MB)',
            'asset_center_title'    => 'Center Header Emblem (Split Mode)',
            'asset_center_hint'     => 'Optional: transparent cutout PNG/WebP',
            'asset_wm_title'        => 'Background Watermark (Custom Mode)',
            'asset_wm_hint'         => 'Optional: subtle PNG/WebP for bottom-right',
            'asset_active'          => 'Active:',
            'asset_none'            => 'No custom image uploaded',
            'btn_upload'            => 'Upload',
            'btn_remove'            => 'Remove',

            // Tab 4: Mobile, UX & Security
            'sec_bottom_bar'        => 'Smartphone Bottom Bar (4 Main Tabs + "More")',
            'slot_label'            => 'Slot',
            'slot_shares'           => 'Shares',
            'slot_settings'         => 'Settings',
            'ux_swal_title'         => 'Smart Sticky Auto-Scroll in Update Modals',
            'ux_swal_hint'          => 'Pauses auto-scrolling in Docker/Plugin logs when you scroll up',
            'ux_tiles_title'        => 'Unify Dashboard Tile Controls',
            'ux_tiles_hint'         => 'Aligns close (`×`) & settings icons cleanly on the right, including legacy plugins (e.g. LXC)',
            'ux_toggle_title'       => 'Quick-Toggle in Navigation Bar',
            'ux_toggle_hint'        => 'Top-right icon for instant on/off switching (Shift+Click opens settings)',
            'ux_login_title'        => 'Theme Login Page (Opt-in)',
            'ux_login_hint'         => 'Styles `/login` & `/logout` via `/etc/php.d/mte_login.ini` with conflict detection and `posix_kill(SIGUSR2)` reload. Removed automatically when disabled.',
            'ux_login_conflict'     => 'Note: /etc/php.d/{file} already sets auto_prepend_file.',

            // Footer
            'btn_apply'             => 'Apply',
            'btn_reset_defaults'    => 'Restore Defaults',
            'integrity_prefix'      => 'System Integrity: Core files untouched •',
            'integrity_bypass'      => 'Emergency View (`?notheme=1`)',

            // Settings JS messages
            'js_saving'             => 'Settings saved — refreshing interface...',
            'js_save_fail'          => 'Failed to save settings.',
            'js_net_csrf'           => 'Network or CSRF error.',
            'js_colors_reset'       => 'Preset colors restored...',
            'js_defaults_reset'     => 'Default settings restored...',
            'js_enter_preset_name'  => 'Please enter a preset name first.',
            'js_custom_saved'       => 'Custom preset saved.',
            'js_custom_loaded'      => 'Custom preset loaded...',
            'js_custom_deleted'     => 'Preset deleted.',
            'js_import_too_big'     => 'Preset file must not exceed 7 MB.',
            'js_importing'          => 'Importing preset...',
            'js_import_ok'          => 'Preset "{name}"{extra} imported...',
            'js_import_extra'       => ' (incl. {count} images)',
            'js_import_fail'        => 'Import failed.',
            'js_import_err'         => 'Error importing preset.',
            'js_file_read_err'      => 'Could not read preset file.',
            'js_img_size_err'       => 'Image must be between 1 byte and 2 MB (selected: {mb} MB).',
            'js_uploading'          => 'Uploading image...',
            'js_upload_ok'          => 'Image uploaded and active.',
            'js_upload_fail'        => 'Upload failed.',
            'js_upload_net_err'     => 'Network error while uploading.',
            'js_img_read_err'       => 'Could not read image file in browser.',
            'js_remove_ok'          => 'Image removed.',
            'js_remove_fail'        => 'Remove failed.',
            'js_remove_net_err'     => 'Network error while removing.',
            'js_lang_switching'     => 'Switching language...',

            // Backend API errors
            'err_csrf'              => 'CSRF protection not initialized.',
            'err_save_flash'        => 'Could not save configuration to flash drive.',
            'err_save_generic'      => 'Could not save configuration.',
            'err_login_sync'        => 'Could not synchronize login hook.',
            'err_custom_not_found'  => 'Custom preset not found.',
            'err_invalid_slot'      => 'Invalid asset slot.',
            'err_upload_code'       => 'Upload failed (error code {code}).',
            'err_img_bounds'        => 'Image must be between 1 byte and 2 MB.',
            'err_no_img'            => 'No image file received.',
            'err_no_preset_json'    => 'No preset JSON provided.',
            'err_preset_limit'      => 'Preset JSON exceeds limit of {limit}.',
            'err_invalid_json'      => 'Invalid JSON format.',
            'err_unsupported_schema'=> 'Unsupported preset schema (expected schema: 1).',
            'err_preset_colors_req' => 'Preset requires valid hex colors for colors.surface and colors.primary (#rrggbb).',
            'err_embedded_img'      => 'Embedded image "{slot}" invalid or too large.',
            'err_invalid_b64'       => 'Invalid Base64 image data.',
            'err_invalid_img_type'  => 'Only valid JPG, PNG, or WebP images are allowed (no SVG).',
            'err_mkdir_assets'      => 'Could not create assets folder.',
            'err_file_write'        => 'Could not write file.',
            'err_file_rename'       => 'Could not activate file.',
            'err_login_missing'     => 'login_theme.php not found.',
            'err_login_conflict'    => 'Conflict detected: /etc/php.d/{file} already sets auto_prepend_file. Login theme stays disabled to protect other plugins.',
            'err_login_write'       => 'Could not write PHP login hook.',
            'err_login_enable'      => 'Could not enable PHP login hook.',
            'err_login_remove'      => 'Could not remove PHP login hook.',
            'err_preset_name'       => 'Invalid preset name (allowed: a-z, 0-9, hyphen).',
            'err_mkdir_presets'     => 'Could not create presets directory.',
            'err_save_custom'       => 'Could not save custom preset.',

            // Bootstrap quick toggle
            'toggle_tip_on'         => 'Modern UI & Theme Engine: ON (Click to turn off • Shift+Click for settings)',
            'toggle_tip_off'        => 'Modern UI & Theme Engine: OFF (Click to turn on • Shift+Click for settings)',

            // Frontend Mobile / UX strings
            'mob_more'              => 'More',
            'mob_nav_tools'         => 'Navigation & Tools',
            'mob_close'             => 'Close',
            'mob_search_ph'         => 'Search section or setting...',
            'mob_all_sections'      => 'ALL SECTIONS',
            'mob_quick_actions'     => 'QUICK ACTIONS',
            'mob_theme_turn_off'    => 'Theme: ON (Turn off)',
            'mob_settings'          => 'Settings',
            'mob_categories'        => 'Categories',
            'mob_open_search_aria'  => 'Open search and menu',
            'mob_open_search_title' => 'Search & Menu',
            'mob_back'              => 'Back',
            'mob_filter_ph'         => 'Filter settings or tools...',
            'mob_clear_filter'      => 'Clear filter',
            'mob_lbl_shares'        => 'Shares',
            'mob_lbl_settings'      => 'Settings',
            'mob_lbl_tools'         => 'Tools',
            'mob_lbl_users'         => 'Users',
            'tbl_actions'           => 'Actions',
            'tbl_actions_for'       => 'Open actions for {title}',
            'tbl_disk'              => 'Disk',
            'tbl_open_settings'     => 'Open settings',
            'tbl_pool_details'      => 'Pool Details',
            'tbl_browse_files'      => 'Browse files',
            'tbl_disk_log'          => 'Disk Log',
            'tbl_spin_down'         => 'Spin Down',
            'tbl_spin_up'           => 'Spin Up',
            'tbl_dev_settings'      => 'Device Settings',
            'tbl_remove_cfg'        => 'Remove Config',
            'tbl_share'             => 'Share',
            'tbl_share_settings'    => 'Share Settings',
            'tbl_compute_size'      => 'Compute Size',
            'tbl_plugin_settings'   => 'Plugin Settings',
            'tbl_update'            => 'Update',
            'tbl_help_support'      => 'Support Forum',
            'tbl_remove'            => 'Remove',
            'tbl_snap_settings'     => 'Snapshot Settings',
            'tbl_create_restore'    => 'Create / Restore',
            'tbl_browse'            => 'Browse',
            'tbl_delete'            => 'Delete',
            'tbl_prev'              => 'Previous',
            'tbl_next'              => 'Next',
            'tbl_us_hdrs'           => ['Script', 'Run', 'Background', 'Schedule', 'Cron', 'Log', 'Status'],
            'ux_jump_bottom_aria'   => 'Scroll to bottom',
            'ux_jump_bottom_label'  => 'Bottom',
        ],
    ];
}

/**
 * Translates a key into the resolved DE/EN UI language and interpolates {placeholders}.
 */
function mte_t(string $key, array $params = [], ?string $lang = null)
{
    $resolved = ($lang === 'de' || $lang === 'en') ? $lang : mte_current_lang();
    $dict     = mte_translations();
    $val      = $dict[$resolved][$key] ?? ($dict['en'][$key] ?? $key);

    if (is_array($val)) {
        return $val;
    }

    if (!empty($params)) {
        $rep = [];
        foreach ($params as $pKey => $pVal) {
            $rep['{' . $pKey . '}'] = (string)$pVal;
        }
        $val = strtr((string)$val, $rep);
    }
    return (string)$val;
}

/**
 * Compact translation map passed into window.MTE_CFG.i18n for mobile/UX JS scripts.
 */
function mte_frontend_i18n(?string $lang = null): array
{
    return [
        'more'            => mte_t('mob_more', [], $lang),
        'navTools'        => mte_t('mob_nav_tools', [], $lang),
        'close'           => mte_t('mob_close', [], $lang),
        'searchPh'        => mte_t('mob_search_ph', [], $lang),
        'allSections'     => mte_t('mob_all_sections', [], $lang),
        'quickActions'    => mte_t('mob_quick_actions', [], $lang),
        'themeTurnOff'    => mte_t('mob_theme_turn_off', [], $lang),
        'settings'        => mte_t('mob_settings', [], $lang),
        'categories'      => mte_t('mob_categories', [], $lang),
        'openSearchAria'  => mte_t('mob_open_search_aria', [], $lang),
        'openSearchTitle' => mte_t('mob_open_search_title', [], $lang),
        'back'            => mte_t('mob_back', [], $lang),
        'filterPh'        => mte_t('mob_filter_ph', [], $lang),
        'clearFilter'     => mte_t('mob_clear_filter', [], $lang),
        'lblShares'       => mte_t('mob_lbl_shares', [], $lang),
        'lblSettings'     => mte_t('mob_lbl_settings', [], $lang),
        'lblTools'        => mte_t('mob_lbl_tools', [], $lang),
        'lblUsers'        => mte_t('mob_lbl_users', [], $lang),
        'actions'         => mte_t('tbl_actions', [], $lang),
        'actionsFor'      => mte_t('tbl_actions_for', [], $lang),
        'disk'            => mte_t('tbl_disk', [], $lang),
        'openSettings'    => mte_t('tbl_open_settings', [], $lang),
        'poolDetails'     => mte_t('tbl_pool_details', [], $lang),
        'browseFiles'     => mte_t('tbl_browse_files', [], $lang),
        'diskLog'         => mte_t('tbl_disk_log', [], $lang),
        'spinDown'        => mte_t('tbl_spin_down', [], $lang),
        'spinUp'          => mte_t('tbl_spin_up', [], $lang),
        'devSettings'     => mte_t('tbl_dev_settings', [], $lang),
        'removeCfg'       => mte_t('tbl_remove_cfg', [], $lang),
        'share'           => mte_t('tbl_share', [], $lang),
        'shareSettings'   => mte_t('tbl_share_settings', [], $lang),
        'computeSize'     => mte_t('tbl_compute_size', [], $lang),
        'pluginSettings'  => mte_t('tbl_plugin_settings', [], $lang),
        'update'          => mte_t('tbl_update', [], $lang),
        'helpSupport'     => mte_t('tbl_help_support', [], $lang),
        'remove'          => mte_t('tbl_remove', [], $lang),
        'snapSettings'    => mte_t('tbl_snap_settings', [], $lang),
        'createRestore'   => mte_t('tbl_create_restore', [], $lang),
        'browse'          => mte_t('tbl_browse', [], $lang),
        'del'             => mte_t('tbl_delete', [], $lang),
        'prev'            => mte_t('tbl_prev', [], $lang),
        'next'            => mte_t('tbl_next', [], $lang),
        'usHeaders'       => mte_t('tbl_us_hdrs', [], $lang),
        'jumpBottomAria'  => mte_t('ux_jump_bottom_aria', [], $lang),
        'jumpBottomLabel' => mte_t('ux_jump_bottom_label', [], $lang),
    ];
}

/**
 * Translation map passed into ModernThemeEngine.page inline settings script.
 */
function mte_settings_js_i18n(?string $lang = null): array
{
    return [
        'stateOn'          => mte_t('state_on', [], $lang),
        'stateOff'         => mte_t('state_off', [], $lang),
        'colorCustom'      => mte_t('color_mode_custom', [], $lang),
        'colorPreset'      => mte_t('color_mode_preset', [], $lang),
        'contrastTpl'      => mte_t('contrast_label', [], $lang),
        'contrastLow'      => mte_t('contrast_low', [], $lang),
        'saving'           => mte_t('js_saving', [], $lang),
        'saveFail'         => mte_t('js_save_fail', [], $lang),
        'netCsrf'          => mte_t('js_net_csrf', [], $lang),
        'colorsReset'      => mte_t('js_colors_reset', [], $lang),
        'defaultsReset'    => mte_t('js_defaults_reset', [], $lang),
        'enterPresetName'  => mte_t('js_enter_preset_name', [], $lang),
        'customSaved'      => mte_t('js_custom_saved', [], $lang),
        'customLoaded'     => mte_t('js_custom_loaded', [], $lang),
        'customDeleted'    => mte_t('js_custom_deleted', [], $lang),
        'importTooBig'     => mte_t('js_import_too_big', [], $lang),
        'importing'        => mte_t('js_importing', [], $lang),
        'importOk'         => mte_t('js_import_ok', [], $lang),
        'importExtra'      => mte_t('js_import_extra', [], $lang),
        'importFail'       => mte_t('js_import_fail', [], $lang),
        'importErr'        => mte_t('js_import_err', [], $lang),
        'fileReadErr'      => mte_t('js_file_read_err', [], $lang),
        'imgSizeErr'       => mte_t('js_img_size_err', [], $lang),
        'uploading'        => mte_t('js_uploading', [], $lang),
        'uploadOk'         => mte_t('js_upload_ok', [], $lang),
        'uploadFail'       => mte_t('js_upload_fail', [], $lang),
        'uploadNetErr'     => mte_t('js_upload_net_err', [], $lang),
        'imgReadErr'       => mte_t('js_img_read_err', [], $lang),
        'assetActive'      => mte_t('asset_active', [], $lang),
        'assetNone'        => mte_t('asset_none', [], $lang),
        'removeOk'         => mte_t('js_remove_ok', [], $lang),
        'removeFail'       => mte_t('js_remove_fail', [], $lang),
        'removeNetErr'     => mte_t('js_remove_net_err', [], $lang),
        'langSwitching'    => mte_t('js_lang_switching', [], $lang),
    ];
}
