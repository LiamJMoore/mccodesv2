<?php
declare(strict_types=1);

/**
 * A whole page that needs nothing else to work: no engine, no database, no session, no stylesheet. It is what a player
 * sees when the game itself cannot draw one: something broke, they are banned, the game is not installed yet. The
 * installer is built on it too.
 *
 *     plain_page(403, 'Staff only', '<p>That door is for staff.</p>', [['index.php', 'Go home']]);
 *
 * If the page was asked for by js/play.js in the background, the script finds the same .page element it always looks
 * for and puts the message in place, so the player reads it either way.
 */

/** The street with its lights out. $lit is how many windows still have somebody at home. */
function plain_sky(int $lit = 1): string
{
    $near = 'M0 300V190h70V160h64V210h40V120h92V176h30V96h74V150h22l34-34 34 34V205h48V130h18V104h10V130h52V182h44V88h16V66h40V88h16V170h36V140h88V200h30V112h70V158h58V126h46V188h62V148h84V206h36V118h76V172h60V300z';
    $far = 'M0 300V150h44V112h60V168h36V92h50V134h70V70h42V150h52V108h64V84h30V140h58V102h72V160h34V76h54V124h66V94h40V148h70V60h36V130h62V104h54V156h44V88h66V138h56V110h42V300z';
    $windows = [[196, 142], [318, 118], [716, 108], [508, 152], [1010, 170], [842, 162], [100, 182], [1128, 140], [300, 160], [690, 200], [912, 146], [530, 214], [220, 200], [1040, 210], [386, 176]];
    $out = "<svg class='pp-sky' viewBox='0 0 1200 300' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='{$far}' fill='#14151B'/><path d='{$near}' fill='#1D1E25'/>";
    foreach ($windows as $i => [$x, $y]) {
        $out .= "<path d='M{$x} {$y}h9v12h-9z' fill='" . ($i < $lit ? '#F2C14E' : '#121318') . "'/>";
    }
    return $out . "</svg>";
}

/** The accent colour staff chose (engine/mods/Look.php), if the settings were read before things went wrong. */
function plain_accent(): string
{
    $hex = $GLOBALS['set']['look_accent'] ?? '';
    return is_string($hex) && preg_match('/^#[0-9A-F]{6}$/', $hex) ? $hex : '#E3B53A';
}

function plain_css(): string
{
    $acc = plain_accent();
    return "@font-face{font-family:'Big Shoulders';src:url(fonts/big-shoulders-display-latin-900-normal.woff2) format('woff2');font-weight:900;font-display:swap}
@font-face{font-family:Barlow;src:url(fonts/barlow-latin-400-normal.woff2) format('woff2');font-weight:400;font-display:swap}
@font-face{font-family:Barlow;src:url(fonts/barlow-latin-600-normal.woff2) format('woff2');font-weight:600;font-display:swap}
:root{color-scheme:dark}*{box-sizing:border-box}
body{margin:0;min-height:100vh;min-height:100dvh;display:grid;align-items:center;padding:28px clamp(20px,8vw,120px) 34vh;background:#0B0B0D;color:#F1EDE2;font:17px/1.55 Barlow,'Segoe UI',system-ui,sans-serif}
.pp-sky{position:fixed;z-index:-1;left:0;right:0;bottom:0;width:100%;height:38vh}
.page{max-width:620px}
.page h3{margin:0 0 12px;font:900 clamp(42px,8vw,76px)/.95 'Big Shoulders','Arial Narrow',Impact,sans-serif;text-wrap:balance}
.page p{margin:0 0 12px;max-width:56ch}.page a{color:#F1EDE2}.page small,.page .quiet{color:#A39E92;font-size:15px}
.page pre{overflow:auto;padding:12px;border-radius:6px;background:#17171A;font-size:13px;white-space:pre-wrap;overflow-wrap:anywhere}
.stop>.ic{display:none}
.page .btn{display:inline-flex;align-items:center;min-height:46px;margin:12px 8px 0 0;padding:8px 20px;border-radius:6px;background:{$acc};color:#181204!important;font-weight:600;text-decoration:none}
.page .btn.ghost{background:#1D1D21;color:#F1EDE2!important;box-shadow:inset 0 0 0 1px #3B3A3C}
:focus-visible{outline:2px solid #F1EDE2;outline-offset:3px}";
}

/**
 * Show the page and stop. $title is plain text; $html is HTML, so anything a player typed is made safe first.
 * $links is [[address, words], ...]: the first is the button to press. $mark is for tests and tools, never shown.
 */
function plain_page(int $status, string $title, string $html, array $links = [], string $mark = '', int $lit = 6): never
{
    while (ob_get_level() > 0 && @ob_end_clean()) {
        // whatever was half drawn goes
    }
    $safe = fn (string $t): string => htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'ISO-8859-1', false);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $title . "\n" . trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'ISO-8859-1')) . "\n");
        exit(1);
    }
    $json = false;                               // a script that was about to answer in JSON still does
    foreach (headers_list() as $line) {
        $json = $json || (stripos($line, 'content-type:') === 0 && stripos($line, 'json') !== false);
    }
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: ' . ($json ? 'application/json; charset=utf-8' : 'text/html; charset=iso-8859-1'));
        header('Cache-Control: no-store');
    }
    if ($json) {
        exit(json_encode(['ok' => false, 'error' => $title], JSON_INVALID_UTF8_SUBSTITUTE));
    }
    $buttons = '';
    foreach ($links as $i => [$href, $words]) {
        $buttons .= "<a class='btn" . ($i ? ' ghost' : '') . "' href='" . $safe($href) . "'>" . $safe($words) . '</a>';
    }
    echo "<!DOCTYPE html>\n<html lang='en'><head><meta charset='iso-8859-1' /><meta name='viewport' content='width=device-width, initial-scale=1' /><meta name='robots' content='noindex' /><title>" . $safe($title) . '</title>'
        . ($mark !== '' ? "<meta name='mcc-page' content='" . $safe($mark) . "' />" : '') . "<style>\n" . plain_css() . "\n</style></head>\n<body>" . plain_sky($lit)
        . "<main class='page'><section class='stop'><h3>" . $safe($title) . "</h3>{$html}<div>{$buttons}</div></section></main></body></html>";
    exit;
}
