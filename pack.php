<?php
declare(strict_types=1);
/**
 * LMCodes: the shared stylesheets, or the shared scripts, as one file (engine/mods/Swift.php makes the address).
 *
 * The address carries a number made from every file's date, so the answer can be kept for a year: when a file changes,
 * so does the address. No database, no session, no engine: this is as close to a plain file as PHP gets.
 */
$names = explode(',', is_string($_GET['f'] ?? null) ? $_GET['f'] : '');
$files = [];
$kind  = '';
foreach (array_slice($names, 0, 60) as $name) {
    // only the shared folders, only these two endings: nothing else on the server can be asked for
    if (!preg_match('~^(css|js)/(?:shell/)?[a-z0-9_-]+\.(css|js)$~D', $name, $m) || $m[1] !== $m[2] || ($kind !== '' && $m[1] !== $kind) || !is_file(__DIR__ . '/' . $name)) {
        http_response_code(404);
        header('Content-Type: text/plain');
        exit('There is no such file.');
    }
    $kind = $m[1];
    $files[$name] = (string)(int)filemtime(__DIR__ . '/' . $name);
}
$now = hash('crc32b', json_encode($files) . '2');         // as swift_pack_version()
$out = '';
foreach ($files as $name => $_) {
    $text = (string)file_get_contents(__DIR__ . '/' . $name);
    if ($kind === 'css') {
        // comments go, and the addresses inside are put right for the folder this file is served from
        $text = preg_replace(['~/\*.*?\*/~s', '~@charset [^;]+;~', '~url\((["\']?)\.\./~', '~\n\s+~'], ['', '', 'url($1', "\n"], $text);
        $out .= $text . "\n";
    } else {
        if (!str_contains($text, '`')) {
            $text = preg_replace(['~^\s*/\*.*?\*/~s', '~^[ \t]+~m', '~^//.*$\n?~m', '~^/\*.*?\*/[ \t]*$\n?~ms', '~[ \t]{2,}// .*$~m'], '', $text);
        }
        $out .= "try{\n{$text}\n}catch(e){setTimeout(function(){throw e;});}\n";          // one script that fails does not take the others with it
    }
}
header('Content-Type: ' . ($kind === 'css' ? 'text/css; charset=iso-8859-1' : 'text/javascript; charset=utf-8'));
header('X-Content-Type-Options: nosniff');
// an old address for new files happens for a moment while a new version goes up: answer it, but let nobody keep it
header('Cache-Control: ' . (hash_equals($now, is_string($_GET['v'] ?? null) ? $_GET['v'] : '') ? 'public, max-age=31536000, immutable' : 'no-store'));
if (!ini_get('zlib.output_compression') && function_exists('gzencode') && str_contains((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip')) {
    header('Content-Encoding: gzip');
    header('Vary: Accept-Encoding');
    $out = (string)gzencode($out, 6);
}
header('Content-Length: ' . strlen($out));
echo $out;
