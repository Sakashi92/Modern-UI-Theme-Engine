<?php
/* Copyright 2026, Patrick / Community Contributors
 * Opt-in /login & /logout theme injector via /etc/php.d/mte_login.ini.
 * Chains Unraid's local_prepend.php cleanly and never touches core files.
 */

if (!function_exists('csrf_terminate') && is_file('/usr/local/emhttp/webGui/include/local_prepend.php')) {
    require_once '/usr/local/emhttp/webGui/include/local_prepend.php';
}

if (PHP_SAPI === 'cli' || (($_SERVER['SCRIPT_NAME'] ?? '') !== '/login.php')) {
    return;
}

(static function (): void {
    try {
        $cfgFile = __DIR__ . '/config.php';
        if (!is_file($cfgFile)) {
            return;
        }
        require_once $cfgFile;

        $cfg = mte_load_config();
        if (($cfg['ENABLED'] ?? '0') !== '1' || ($cfg['MOD_LOGIN'] ?? '0') !== '1') {
            return;
        }

        ob_start(static function (string $buffer) use ($cfg): string {
            try {
                $status = http_response_code();
                if (($status !== false && $status >= 300) || $buffer === '') {
                    return $buffer;
                }

                $headPos = stripos($buffer, '</head>');
                if ($headPos === false) {
                    return $buffer;
                }

                $eff        = mte_effective_colors($cfg);
                $logoFilt   = mte_resolve_logo_filter($cfg);
                $bg         = $eff['bg'];
                $bgDeep     = $eff['bgDeep'];
                $surface    = $eff['surface'];
                $surfaceAlt = $eff['surfaceAlt'];
                $accent     = $eff['primary'];
                $accentStr  = $eff['primaryStrong'];
                $secondary  = $eff['secondary'];
                $borderStr  = $eff['borderStrong'];
                $glow       = $eff['primaryGlow'];
                $hoverTxt   = $eff['hoverText'];
                $border     = 'rgba(255, 255, 255, 0.12)';
                $text       = '#e6e8ec';
                $muted      = '#8e94a0';

                $toDataUri = static function (?string $filePath): string {
                    if ($filePath === null || !is_file($filePath) || !is_readable($filePath)) {
                        return '';
                    }
                    $raw = @file_get_contents($filePath);
                    if ($raw === false || $raw === '') {
                        return '';
                    }
                    $ext  = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                    $mime = $ext === 'png' ? 'image/png' : ($ext === 'webp' ? 'image/webp' : 'image/jpeg');
                    return 'data:' . $mime . ';base64,' . base64_encode($raw);
                };

                $bannerRule = '';
                $modHeader  = ($cfg['MOD_HEADER'] ?? '1') === '1';
                $headerMode = $cfg['HEADER_MODE'] ?? 'gradient';
                if ($modHeader && $headerMode === 'split') {
                    $centerUri = $toDataUri(mte_find_asset_file('banner_center'));
                    $bgUri     = $toDataUri(mte_find_asset_file('banner_bg'));
                    if ($centerUri !== '' || $bgUri !== '') {
                        $layers    = ['linear-gradient(180deg, rgba(0, 0, 0, 0.16) 0%, rgba(0, 0, 0, 0.40) 100%)'];
                        $sizes     = ['100% 100%'];
                        $positions = ['center center'];
                        $repeats   = ['no-repeat'];
                        if ($centerUri !== '') {
                            $layers[]    = "url('{$centerUri}')";
                            $sizes[]     = 'auto 100%';
                            $positions[] = 'center center';
                            $repeats[]   = 'no-repeat';
                        }
                        if ($bgUri !== '') {
                            $layers[]    = "url('{$bgUri}')";
                            $sizes[]     = 'auto 100%';
                            $positions[] = 'center center';
                            $repeats[]   = 'repeat-x';
                        }
                        $bannerRule = "background-color: {$bgDeep} !important; background-image: " . implode(', ', $layers) . " !important; background-size: " . implode(', ', $sizes) . " !important; background-position: " . implode(', ', $positions) . " !important; background-repeat: " . implode(', ', $repeats) . " !important;";
                    }
                } elseif ($modHeader && $headerMode === 'image') {
                    $imgUri = $toDataUri(mte_find_asset_file('banner_bg') ?? mte_find_asset_file('banner_center'));
                    if ($imgUri !== '') {
                        $bannerRule = "background-color: {$bgDeep} !important; background-image: linear-gradient(180deg, rgba(0, 0, 0, 0.20) 0%, rgba(0, 0, 0, 0.46) 100%), url('{$imgUri}') !important; background-size: 100% 100%, cover !important; background-position: center center, center center !important; background-repeat: no-repeat, no-repeat !important;";
                    }
                }
                if ($bannerRule === '') {
                    $bannerRule = "background: linear-gradient(135deg, {$bgDeep} 0%, {$surfaceAlt} 60%, {$accentStr} 140%) !important;";
                }

                $watermarkRule = '';
                $wmMode        = $modHeader ? ($cfg['WATERMARK'] ?? 'off') : 'off';
                if ($wmMode === 'geometric') {
                    $watermarkRule = <<<CSS
body::after {
    content: "";
    position: fixed;
    right: -30px;
    bottom: 10px;
    width: 340px;
    height: 340px;
    pointer-events: none;
    z-index: 0;
    opacity: 0.055;
    background-repeat: no-repeat;
    background-position: center;
    background-size: contain;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 256 256' fill='none' stroke='%23ffffff' stroke-width='2'%3E%3Cpolygon points='128,16 225,72 225,184 128,240 31,184 31,72' opacity='0.5'/%3E%3Cpolygon points='128,44 201,86 201,170 128,212 55,170 55,86' opacity='0.35'/%3E%3Cpolygon points='128,76 173,102 173,154 128,180 83,154 83,102' opacity='0.45'/%3E%3Cline x1='128' y1='16' x2='128' y2='240' opacity='0.2'/%3E%3Cline x1='31' y1='72' x2='225' y2='184' opacity='0.2'/%3E%3Cline x1='225' y1='72' x2='31' y2='184' opacity='0.2'/%3E%3C/svg%3E");
}
CSS;
                } elseif ($wmMode === 'custom') {
                    $wmUri = $toDataUri(mte_find_asset_file('watermark'));
                    if ($wmUri !== '') {
                        $watermarkRule = <<<CSS
body::after {
    content: "";
    position: fixed;
    right: -24px;
    bottom: 12px;
    width: 340px;
    height: 340px;
    pointer-events: none;
    z-index: 0;
    opacity: 0.08;
    background-repeat: no-repeat;
    background-position: right bottom;
    background-size: contain;
    background-image: url("{$wmUri}");
}
CSS;
                    }
                }

                $glowShadow = (($cfg['GLOW'] ?? 'subtle') === 'off')
                    ? '0 20px 55px rgba(0, 0, 0, 0.72)'
                    : "0 20px 55px rgba(0, 0, 0, 0.72), 0 0 26px {$glow}";

                $inject = <<<HTML
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="{$bg}">
<style id="mte-login-theme">
html, body {
    color-scheme: dark;
    background-color: {$bg} !important;
    background-image: none !important;
    color: {$text} !important;
    min-height: 100vh;
}
{$watermarkRule}
#login {
    position: relative;
    z-index: 1;
    background: {$surface} !important;
    color: {$text} !important;
    border: 1px solid {$border} !important;
    border-top: 2px solid {$borderStr} !important;
    box-shadow: {$glowShadow} !important;
    border-radius: 14px !important;
    overflow: hidden;
}
#login::before {
    background-color: transparent !important;
}
#login .logo {
    position: relative;
    height: 120px;
    border-radius: 12px 12px 0 0 !important;
    border-bottom: 2px solid {$accent} !important;
    {$bannerRule}
}
.angle:after {
    display: none !important;
    content: none !important;
}
#login .wordmark {
    padding: 2rem;
}
#login .wordmark svg,
#login .logo svg {
    filter: {$logoFilt} drop-shadow(0 2px 8px rgba(0, 0, 0, 0.85)) !important;
}
#login .content {
    background: {$surface} !important;
    color: {$text} !important;
}
#login h1 {
    color: {$text} !important;
    margin-top: 0;
}
#login h2,
#login h2::after,
#login .content h2 {
    color: {$muted} !important;
    font-weight: normal;
}
#login .case {
    color: {$secondary} !important;
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
}
#login .case img {
    border-radius: 10px !important;
    border: 1px solid {$border} !important;
    background: {$bgDeep} !important;
    padding: 4px !important;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.5) !important;
}
#login label {
    color: {$muted} !important;
}
#login [type=email],
#login [type=number],
#login [type=password],
#login [type=search],
#login [type=tel],
#login [type=text],
#login [type=url],
#login textarea {
    background-color: {$bg} !important;
    background-image: none !important;
    color: {$text} !important;
    border: 1px solid {$border} !important;
    border-radius: 8px !important;
    padding: 0.85rem 1rem !important;
    transition: border-color 0.18s ease, box-shadow 0.18s ease;
}
#login input::placeholder {
    color: {$muted} !important;
    opacity: 0.85;
}
#login input:focus,
#login input:active {
    border-color: {$accent} !important;
    box-shadow: 0 0 0 2px {$glow} !important;
    outline: none !important;
}
#login input:-webkit-autofill,
#login input:-webkit-autofill:hover,
#login input:-webkit-autofill:focus {
    -webkit-text-fill-color: {$text} !important;
    -webkit-box-shadow: 0 0 0 1000px {$bg} inset !important;
    border: 1px solid {$border} !important;
}
#login button[type=submit],
#login .button {
    width: 100%;
    min-height: 44px;
    border: none !important;
    border-radius: 8px !important;
    background: {$accentStr} !important;
    background-image: none !important;
    color: {$hoverTxt} !important;
    font-weight: 700 !important;
    letter-spacing: 0.5px;
    cursor: pointer;
    box-shadow: 0 4px 14px {$glow} !important;
    transition: filter 0.18s ease, transform 0.12s ease;
}
#login button[type=submit]:hover,
#login button[type=submit]:focus,
#login .button:hover {
    filter: brightness(1.08);
}
#login a {
    color: {$secondary} !important;
    text-decoration: none;
}
#login a:hover {
    color: {$accent} !important;
    text-decoration: underline;
}
#login .form p {
    color: {$muted} !important;
}
#login .error {
    color: #ff4d6d !important;
    background: rgba(255, 30, 66, 0.12);
    border: 1px solid rgba(255, 77, 109, 0.35);
    border-radius: 8px;
    padding: 0.6rem 0.85rem;
}
.unapi {
    --color-alpha: {$accent} !important;
    --color-orange: {$accent} !important;
    --color-orange-dark: {$accentStr} !important;
    --color-primary-500: {$accentStr} !important;
    --ui-primary: {$accent} !important;
    --ui-bg: {$surfaceAlt} !important;
    --ui-text: {$text} !important;
    --ui-border: {$border} !important;
}
@media (max-width: 600px) {
    html, body {
        background-color: {$bg} !important;
        padding: 12px 0;
    }
    body::after {
        display: none;
    }
    #login {
        width: calc(100% - 24px) !important;
        max-width: 440px !important;
        margin: 1rem auto !important;
        border-radius: 14px !important;
    }
    #login .logo {
        height: 96px !important;
        border-radius: 12px 12px 0 0 !important;
    }
    #login .content {
        padding: 1.25rem !important;
    }
    #login .case {
        float: none !important;
        width: 100% !important;
        margin: 0 auto 1rem auto !important;
    }
    #login .form {
        width: 100% !important;
    }
    #login input[type=text],
    #login input[type=password] {
        font-size: 16px !important;
        min-height: 46px;
    }
    #login button[type=submit],
    #login .button {
        min-height: 46px;
        font-size: 1rem;
    }
}
</style>
HTML;

                return substr_replace($buffer, "\n" . $inject . "\n", $headPos, 0);
            } catch (\Throwable $e) {
                return $buffer;
            }
        });
    } catch (\Throwable $e) {
        return;
    }
})();
