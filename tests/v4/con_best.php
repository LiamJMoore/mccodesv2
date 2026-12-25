<?php
/** For tests/v4/con.py: which button is the right one (or, with "bad", the wrong one) for what a con is waiting for. Usage: con_best.php ID [bad] */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$MCC_BOOT = 'public';
$_SERVER['SCRIPT_NAME'] = '/con_best.php';
require dirname(__DIR__, 2) . '/engine/boot.php';
$c = con_row($db->row('SELECT * FROM `v4_con` WHERE `id` = ?', [(int)$argv[1]]));
$now = $c['data']['now'];
$f = $c['data']['facts'];
$lies = $c['data']['lies'];
$pick = 0;
foreach ($now['ways'] ?? [] as $i => $w) {
    $ok = match ($now['k']) {
        'lever' => $w[1] === $f[$now['fact']],
        'fault' => $w[1] === 'right',
        'recall' => $w[1] === $lies[$now['topic']],
        'quote' => $w[1] === ($now['as'] === $lies[$now['topic']] ? 'yes' : 'no'),
        default => null,
    };
    if (($argv[2] ?? '') === 'bad' ? $ok === false && $w[1] !== '-' : $ok === true) {
        $pick = $i;
    }
}
echo json_encode(['way' => $pick, 'k' => $now['k'] ?? '', 'facts' => $f, 'lies' => $lies, 'n' => count($now['ways'] ?? [])]);
