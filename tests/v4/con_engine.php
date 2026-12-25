<?php
/**
 * LMCodes test: the long con without a browser. The books in engine/con/ all parse and have what the rules look for, no line
 * is left with a {hole} in it, a lie told is a lie remembered, and the week goes round.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$MCC_BOOT = 'public';
$_SERVER['SCRIPT_NAME'] = '/con_engine.php';
require dirname(__DIR__, 2) . '/engine/boot.php';
$failed = 0;
$check = function (bool $ok, string $what, string $more = '') use (&$failed): void {
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $more === '' ? '' : "\n      {$more}") . "\n";
    $failed += $ok ? 0 : 1;
};
$marks = con_book('marks');
$check(count($marks) === 12 && count(con_personas()) === 6 && count(con_cast()) === 8 && count(con_plays()) === 6 && count(con_book('lies')) === 14, 'the books are all there');
$tells = con_book('tells');
$kinds = $bad = [];
foreach (MCC_CON_FACTS as $f) {
    foreach ($tells[$f]['subs'] as $s) {
        if ($s['mark'] === '=') {
            $kinds[$f][] = $s['key'];
            if (count($s['text']) < 2 || ($s['f'][1] ?? '') === '') {
                $bad[] = "{$f}:{$s['key']}";
            }
        }
    }
}
foreach ($marks as $k => $m) {
    foreach (con_mark($k)['facts'] as $f => $list) {
        foreach ($list as $is) {
            $faint = array_filter($tells[$f]['subs'], fn (array $s): bool => $s['mark'] === '~' && in_array($is, explode(' ', $s['key']), true));
            if (!in_array($is, $kinds[$f], true) || !$faint) {
                $bad[] = "{$k} {$f}:{$is}";
            }
        }
    }
    if (count(con_mark($k)['facts']) !== 5 || count($m['opens']) < 2 || count(con_subs($m, 'own')[0]['ways'] ?? []) !== 3 || !str_contains(con_backcloth(con_mark($k)['room']), '<path')) {
        $bad[] = "{$k} is short of something";
    }
}
$check($bad === [], 'everything that can be true of a mark has a faint sign, clear signs and something to say to it', implode(', ', $bad));
$bad = [];
$claims = [];
foreach (con_book('lies') as $t => $l) {
    foreach ($l['ways'] as $w) {
        $claims[] = $t . '/' . strtok($w[1], ' ');
    }
    if (count($l['ways']) !== 4 || count($l['ask'] ?? []) < 1 || count($l['sly'] ?? []) < 1) {
        $bad[] = $t;
    }
}
foreach (MCC_CON_CLASHES as $pair) {
    $bad = [...$bad, ...array_diff($pair, $claims)];
    if (strtok($pair[0], '/') === strtok($pair[1], '/')) {
        $bad[] = 'same thing twice: ' . implode(' ', $pair);
    }
}
$check($bad === [], 'every lie has four ways to be told, and every clash is between two of them', implode(', ', $bad));

$week = array_merge(con_week(4 * 86400 * 7 * 3), con_week((4 * 3 + 1) * 86400 * 7), con_week((4 * 3 + 2) * 86400 * 7));
$check(count(con_week()) === MCC_CON_WEEK && con_week() === con_week(), 'four are in town, and the same four when asked again');
$check(count(array_unique($week)) === 12, 'and all twelve in three weeks', implode(' ', $week));
$now = time();
$gone = con_week($now)[0];
$known = [$gone => ['end' => 'blown', 'back_at' => $now + 86400, 'persona' => '']];
$l = array_column(con_lobby($known, [], $now), null, 'mark');
$check($l[$gone]['why'] === 'away', 'somebody who saw through you is not there');
$known[$gone]['back_at'] = $now - 1;
$l = array_column(con_lobby($known, [], $now), null, 'mark');
$check($l[$gone]['hat'] && $l[$gone]['why'] === '' && con_mark($gone, true)['name'] !== con_mark($gone)['name'], 'and then is, in another hat');

// a hundred of them, all the way through, with every line looked at for a hole
$holes = [];
$look = function (array $c) use (&$holes): void {
    $say = $c['data']['now'] === null ? '' : $c['data']['now']['text'] . implode(' ', array_column($c['data']['now']['ways'], 0));
    $say .= $c['data']['after']['text'] ?? '';
    if (preg_match('/\{\w*\}|[{}]|  /', $say, $m) || trim($c['data']['now']['text'] ?? 'x') === '') {
        $holes[] = $say;
    }
};
$u = ['userid' => 0, 'level' => 20];
$kept = $slipped = $right = true;
$seen = [];
for ($n = 0; $n < 100; $n++) {
    $key = array_keys($marks)[$n % 12];
    $hat = $n % 7 === 0;
    $c = con_row(['id' => 0, 'userid' => 0, 'mark' => $key, 'hat' => $hat ? 1 : 0, 'persona' => array_keys(con_personas())[$n % 6], 'state' => 'on', 'met' => 0, 'last_day' => '', 'days' => 1, 'prep_day' => '', 'trust' => 10, 'doubt' => 10, 'seq' => 0, 'play' => '', 'cuff' => '', 'spent' => 0, 'take' => 0, 'end' => '', 'ended' => 0, 'data' => '']);
    $c['data']['facts'] = con_draw(con_mark($key, $hat));
    for ($day = 1; $day <= 6; $day++) {
        $c['days'] = $day;
        con_day($c);
        while ($c['data']['now'] !== null) {
            $look($c);
            $now = $c['data']['now'];
            $c['doubt'] = 30;
            $c['trust'] = 30;
            $free = array_keys(array_filter($now['ways'], fn (array $w): bool => $now['k'] !== 'event' || !isset(con_tags($w[1])['cost'])));
            $way = $free[random_int(0, count($free) - 1)];
            $was = $c['data']['lies'];
            con_reply($c, $u, $now, $now['ways'][$way]);
            $seen[$now['k']] = true;
            if ($now['k'] === 'recall' && $now['ways'][$way][1] !== '-') {
                $true = $now['ways'][$way][1] === $was[$now['topic']];
                $right = $right && (!$true || $c['doubt'] < 30);
                $slipped = $slipped && ($true || $c['doubt'] >= 30 + MCC_CON_SLIP[0]);
            }
            $kept = $kept && array_intersect_key($c['data']['lies'], $was) === $was;
            $c['data']['i']++;
            con_next($c);
            $look($c);
        }
    }
    $c['data']['s'] = ['pull' => 20 + $n % 70, 'mult' => 100, 'crew' => [], 'beats' => [], 'at' => time(), 'got' => 0];
    foreach (con_plays() as $p => $play) {
        $c['play'] = $p;
        $c['data']['s']['beats'] = $play['beats'];
        foreach (array_keys($play['beats']) as $i) {
            $c['data']['i'] = $i;
            $c['data']['now'] = con_scene($c);
            $seen[$c['data']['now']['k']] = true;
            $look($c);
        }
    }
}
$check($holes === [], 'a hundred of them, and no line with a hole in it', (string)($holes[0] ?? ''));
$check($kept, 'nothing that was told is ever changed');
$check($right && $slipped, 'saying the same again puts them at ease, and saying another thing does not');
$check(count($seen) === 11, 'every sort of exchange came up', implode(' ', array_keys($seen)));
$long = max(array_map(fn (string $k): int => strlen(gzencode(con_room('hall', $k, true))), array_keys($marks)));
$check($long < 4000, 'a room is not heavy', (string)$long);
echo $failed ? "con: {$failed} failed\n" : "con done\n";
exit($failed ? 1 : 0);
