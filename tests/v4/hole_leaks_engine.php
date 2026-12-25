<?php
/** The parts of tests/v4/hole_leaks.py that need no page, or that no page can be made to show in a fixed order. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');

require 'class/class_bbcode.php';
function check_image(string|array $src): string                // as in forums.php
{
    return forum_image($src);
}

// ---- one of two at once: started below, says what it was told and goes
if (($argv[1] ?? '') === 'guard') {
    exit(rail_guard(2, (int)$argv[2], 'none') ?? 'signed');
}
if (($argv[1] ?? '') === 'rob') {
    exit(rail_band(2, (int)$argv[2], 'junction', 'points', 'none') ?? 'signed');
}
if (($argv[1] ?? '') === 'end') {
    tables_with((int)$argv[2], function (array &$t): void {
        $t['now'] = tables_ms();
        tables_cup_next($t);
    });
    exit('ended');
}

$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}

/** Start one of the above beside us. */
$start = function (string $do, int $id): array {
    $p = proc_open([PHP_BINARY, __FILE__, $do, (string)$id], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
    return [$p, $pipes[1]];
};
$said = function (array $p): string {
    $out = trim(stream_get_contents($p[1]));
    proc_close($p[0]);
    return $out;
};
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);      // the one who holds the door
/** Until $n statements like $like are waiting. They wait for $other and nobody else, so they stay there. */
$waiting = function (string $like, int $n) use ($db): bool {
    for ($i = 0; $i < 400; $i++) {
        $there = array_filter($db->all('SHOW FULL PROCESSLIST'), fn (array $r): bool => ($r['db'] ?? '') === $GLOBALS['_CONFIG']['database'] && ($r['Command'] ?? '') !== 'Sleep' && preg_match($like, (string)$r['Info']) === 1);
        if (count($there) >= $n) {
            return true;
        }
        usleep(25000);
    }
    return false;
};


// ---- what a player typed, as others read it: only the tags and the attributes that the game writes itself
$may = ['a' => ['href', 'rel', 'target'], 'font' => ['face', 'size', 'color'], 'span' => ['style'], 'div' => ['class', 'align', 'style'], 'td' => ['align'], 'img' => ['src', 'alt', 'title', 'loading', 'referrerpolicy']]
    + array_fill_keys(['html', 'body', 'b', 'i', 'u', 's', 'sub', 'sup', 'big', 'small', 'ul', 'ol', 'li', 'table', 'tr', 'code', 'br', 'hr'], []);
$wrong = function (string $html) use ($may): string {
    $d = new DOMDocument();
    @$d->loadHTML("<html><body>{$html}</body></html>");
    foreach ($d->getElementsByTagName('*') as $e) {
        if (!isset($may[$e->tagName])) {
            return "a <{$e->tagName}>";
        }
        foreach ($e->attributes as $a) {
            $ok = in_array($a->name, $may[$e->tagName], true) && match (true) {
                $a->name === 'href' => preg_match('~^(https?://|mailto:)[^\s<>]*$~D', $a->value) === 1,
                $a->name === 'src' => preg_match('~^https://[^\s<>]*$~D', $a->value) === 1,
                $e->tagName === 'span' => preg_match('~^[a-z-]+:[#A-Za-z0-9 .%-]+(;[a-z-]+:[#A-Za-z0-9 .%-]+)*$~D', $a->value) === 1,
                default => true,
            };
            if (!$ok) {
                return "{$a->name} on <{$e->tagName}>";
            }
        }
    }
    return '';
};
$known = [
    '[size=[font=[img=a@b.example]] x7q=1 [/font]] onx7q=1 [/size]',
    "[email='[size=[img=//&#39;<][hr]=] onx7q=1 [/size]]\n[/email]=",
    "[style=[list]'[/list]]x[/style]",
    '[url=[img=<]]a b[/url]',
];
$found = array_filter(array_map(fn (string $s): string => $wrong(forum_html($s)), $known));
check(!$found, 'tags put inside each other leave nothing on a tag that the player typed', $found);

$simple = ['b', 'i', 'u', 's', 'sub', 'sup', 'big', 'small', 'ul', 'ol', 'list', 'olist', 'item', 'left', 'center', 'right', 'quote', 'code', 'codebox', 'email', 'img'];
$option = ['font', 'size', 'url', 'color', 'style', 'email', 'quote'];
$bits = ['x', 'x7q=1', ' onx7q=1 ', 'a b', '=', 'https://a.example/p', 'red', 'color:red', 'a@b.example', "'", '"', '<', '>', '&', '/', '[hr]', '[*]', '(c)', '&#39;', '&#x27;', "\n", ']', '[', '//', '&nbrlb;', '[userbox]', 'https://a.example/q.png'];
$seed = 7;
$r = function (int $n) use (&$seed): int {                      // the same tangle on every machine
    $seed = ($seed * 1103515245 + 12345) % 2147483648;
    return ($seed >> 8) % $n;
};
$tangle = function (int $deep) use (&$tangle, $r, $simple, $option, $bits): string {
    $o = '';
    for ($i = 1 + $r(3); $i > 0; $i--) {
        $k = $r(10);
        if ($deep === 0 || $k < 3) {
            $o .= $bits[$r(count($bits))];
        } elseif ($k < 5) {
            $t = $simple[$r(count($simple))];
            $o .= "[{$t}]" . $tangle($deep - 1) . "[/{$t}]";
        } elseif ($k < 9) {
            $t = $option[$r(count($option))];
            $o .= "[{$t}=" . $tangle($deep - 1) . ']' . $tangle($deep - 1) . "[/{$t}]";
        } else {
            $o .= '[img=' . $tangle($deep - 1) . ']';
        }
    }
    return $o;
};
$found = [];
for ($i = 0; $i < 20000; $i++) {
    $s = $tangle(3);
    if (strlen($s) <= 400 && ($why = $wrong(forum_html($s))) !== '') {
        $found[$why] ??= $s;
    }
}
check(!$found, 'nor do twenty thousand tangles of every tag there is', $found);
try {
    $out = forum_html('[user[userbox]box]5[/user[/userbox]box]');
} catch (TypeError $e) {
    $out = 'the page stops: ' . $e->getMessage();
}
check($out === '5', 'and no post can stop the topic it is in from opening', $out);

// what people really write comes out as it always has. The words on the right are from before the change
foreach ([
    '[b]bold[/b] [i]it[/i] [u]un[/u] [s]st[/s] x[sub]2[/sub] x[sup]2[/sup] [big]B[/big] [small]s[/small]' =>
        '<b>bold</b> <i>it</i> <u>un</u> <s>st</s> x<sub>2</sub> x<sup>2</sup> <big>B</big> <small>s</small>',
    '[ul][item]a[/item][item]b[/item][/ul]' =>
        '<table><tr><td align=\'left\'><ul><li>a</li><li>b</li></ul></td></tr></table>',
    '[olist][*]one[*]two[/olist]' =>
        '<table><tr><td align=\'left\'><ol><li>one</li><li>two</li></ol></td></tr></table>',
    '[url=https://example.com/a?b=1&c=2]a [b]link[/b][/url]' =>
        '<a href=\'https://example.com/a?b=1&amp;c=2\' rel=\'nofollow noopener noreferrer\' target=\'_blank\'>a <b>link</b></a>',
    '[url=javascript:x]no link[/url]' =>
        '<a href=\'https://x\' rel=\'nofollow noopener noreferrer\' target=\'_blank\'>no link</a>',
    '[email]a.b+c@example.com[/email] [email=a@example.com]write[/email]' =>
        '<a href=\'mailto:a.b+c@example.com\'>a.b+c@example.com</a> <a href=\'mailto:a@example.com\'>write</a>',
    '[color=#ff8800]c[/color] [size=4]z[/size] [font=Arial, sans-serif]f[/font]' =>
        '<font color=\'#ff8800\'>c</font> <font size=\'4\'>z</font> <font face=\'Arial, sans-serif\'>f</font>',
    '[style=color:red;font-weight:bold]s[/style] [style=position:fixed]p[/style]' =>
        '<span style=\'color:red;font-weight:bold\'>s</span> <span>p</span>',
    '[center]c[/center][left]l[/left][right]r[/right][hr]' =>
        '<div align=\'center\'>c</div><div align=\'left\'>l</div><div align=\'right\'>r</div><hr />',
    '[quote=O\'Neil]said "so" & <b>left[/quote] and [quote]again' =>
        '<div class=\'quotetop\'>O&#39;Neil wrote</div><div class=\'quotemain\'>said &quot;so&quot; & &lt;b&gt;left</div> and <div class=\'quotetop\'>Quote</div><div class=\'quotemain\'>again</div>',
    '[code]if (a < b) { c(); }[/code] [codebox]a  b[/codebox]' =>
        '<div class=\'codetop\'>Code</div><div class=\'codemain\'><code>if (a &lt; b) { c(); }</code></div> <div class=\'codetop\'>Code</div><div class=\'codemain\' style=\'height:200px;white-space:pre;overflow:auto\'>a  b</div>',
    '[img=https://example.com/a.png] [img]example.com/b/C.JPG?x=1&y=2[/img] [img]nope[/img]' =>
        '<img src=\'https://example.com/a.png\' title=\'a.png\' alt=\'a.png\' loading=\'lazy\' referrerpolicy=\'no-referrer\' /> <img src=\'https://example.com/b/C.JPG?x=1&amp;y=2\' title=\'c.jpg\' alt=\'c.jpg\' loading=\'lazy\' referrerpolicy=\'no-referrer\' /> invalid image',
    '[/b] [b]open (c) (tm) (r)' =>
        '[/b] [b]open &copy; &#153; &reg;',
] as $s => $want) {
    if (forum_html($s) !== $want) {
        check(false, "ordinary words: {$s}", forum_html($s));
    }
}
$values = ['font' => ['Georgia', 'Arial, sans-serif', 'Courier New'], 'size' => ['4', '+2', '-1'], 'color' => ['red', '#ff8800', 'light blue'], 'url' => ['https://example.com/a?b=1&c=2', 'example.com/x', 'http://example.com:8080/#top', "https://example.com/it's"],
    'style' => ['color:red;font-weight:bold', 'background-color:#fff;font-size:12px', 'text-align:center', 'position:fixed;color:blue', str_repeat('color:red;', 50)], 'email' => ['a.b+c@example.com'], 'quote' => ['player2', "O'Neil", 'A (B) "C"']];
$words = ['plain words', "two\nlines", "it's \"quoted\" & <b>raw</b>", "caf\xe9 \xa310", '(c) (tm) (r)', 'a < b > c', '[*]one[*]two', '1 [2] 3', '[hr]', "\r\n", 'https://example.com', "x=1 y='2'",
    '[img=https://example.com/a.png]', '[img]https://example.com/b/c%20d.jpg?x=1&y=2[/img]', '[img]example.com/x.GIF[/img]', '[img=http://example.com/a.png]', '[img]nope[/img]'];
$all = '';
$n = 0;
foreach ($words as $w) {
    foreach ($simple as $t) {
        if ($t !== 'img' && ($t !== 'email' || !str_contains($w, '[img'))) {         // an address made of a picture never was one
            $all .= forum_html("[{$t}]{$w}[/{$t}]") . "\n";
            $n++;
        }
    }
    foreach ($values as $t => $vs) {
        foreach ($vs as $v) {
            $all .= forum_html("[{$t}={$v}]{$w}[/{$t}]") . "\n";
            foreach (array_diff($simple, ['img', 'email']) as $in) {
                $all .= forum_html("[{$in}]a [{$t}={$v}]{$w}[/{$t}] b[/{$in}]") . "\n" . forum_html("[{$t}={$v}]a [{$in}]{$w}[/{$in}] b[/{$t}]") . "\n";
                $n += 2;
            }
            $n++;
        }
    }
}
check(sha1($all) === '55e83e98c7d8da4e25a0149e82987440aecfd1a6', "ordinary posts with every tag, alone and one inside another, are what they always were, to the byte ({$n} of them)", sha1($all));

// ---- one train at a time, asked for twice at once
$one = function (array $first, array $second) use ($db, $other, $start, $waiting, $said): array {
    foreach (['v4_rail_crew', 'v4_rail_players', 'v4_rail_bands', 'v4_rail_trains', 'v3_travel'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    foreach ([$first[1], $second[1]] as $n) {
        $db->insert('v4_rail_trains', ['n' => $n, 'plan' => '', 'result' => '']);
    }
    $db->insert('v4_rail_players', ['userid' => 2]);
    $db->exec('UPDATE `users` SET `level` = 50, `money` = 100000000, `energy` = 1000, `maxenergy` = 1000, `brave` = 1000, `maxbrave` = 1000, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `userid` = 2');
    $other->query('START TRANSACTION');
    $other->query('SELECT * FROM `users` WHERE `userid` = 2 FOR UPDATE');
    $two = $both = [];
    foreach ([$first, $second] as $i => $do) {                 // each has its own train, and waits for the player, always in this order
        $two[] = $start(...$do);
        $both[] = $waiting('/FROM `users` WHERE `userid` = .* FOR UPDATE/', $i + 1);
    }
    $both = $both === [true, true];
    $other->query('COMMIT');
    $told = array_map($said, $two);
    sort($told);
    return [$both, (int)$db->value('SELECT COUNT(*) FROM `v4_rail_crew` WHERE `userid` = 2'), $told];
};
$slot = rail_slot();
$got = $one(['guard', $slot + 3], ['guard', $slot + 4]);
check($got === [true, 1, ['You have a train already. One at a time.', 'signed']], 'two trains asked for at the same moment: one contract', $got);
$got = $one(['guard', $slot + 3], ['rob', $slot + 4]);
check($got === [true, 1, ['You have a train already. One at a time.', 'signed']], 'nor one to guard and another to rob', $got);
foreach (['v4_rail_crew', 'v4_rail_players', 'v4_rail_bands', 'v4_rail_trains'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}

// ---- the last two tables of a round of the final, over at the same moment
foreach (['v4_table_cups', 'v4_table_entries', 'v4_table_chairs', 'v4_tables'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->insert('v4_table_cups', ['cup' => 'LEAKS', 'starts' => time(), 'alive' => '[]', 'state' => 'final', 'round' => 1]);
$list = [];
$db->exec('DELETE FROM `v4_marks`');
$db->exec("UPDATE `users` SET `lastip` = '10.9.8.7', `lastip_login` = '10.9.8.7' WHERE `userid` IN (2, 3)");      // two from one address do not sit down together, so there are two tables
foreach ([2, 3] as $u) {
    $list[] = ['u', $u, date('Y-m-d')];
    $db->insert('v4_table_entries', ['userid' => $u, 'cup' => 'LEAKS', 'day' => date('Y-m-d'), 'won' => 1]);
}
$db->transaction(fn () => tables_cup_lay('LEAKS', 1, $list));
$db->exec("UPDATE `users` SET `lastip` = '', `lastip_login` = '' WHERE `userid` IN (2, 3)");
$ids = array_map('intval', array_column($db->all("SELECT `id` FROM `v4_tables` WHERE `cup` = 'LEAKS' ORDER BY `id`"), 'id'));
foreach ($ids as $id) {
    tables_with($id, function (array &$t): void {              // one of them has every chip there is
        $has = false;
        foreach ($t['s']['seats'] as &$p) {
            if ($p !== null) {
                $p['chips'] = $p['from'] = !$has && $p['k'] === 'u' ? 9000 : 0;
                $has = $has || $p['chips'] > 0;
            }
        }
    });
}
$other->query('START TRANSACTION');
$other->query("SELECT * FROM `v4_table_cups` WHERE `cup` = 'LEAKS' FOR UPDATE");
$two = array_map(fn (int $id): array => $start('end', $id), $ids);
$both = $waiting('/FROM `v4_table_cups` WHERE `cup` = .* FOR UPDATE/', 2);
$other->query('COMMIT');
$told = array_map($said, $two);
$cup = $db->row("SELECT `state`, `round`, `prize`, `alive` FROM `v4_table_cups` WHERE `cup` = 'LEAKS'");
$open = $db->all("SELECT `id` FROM `v4_tables` WHERE `cup` = 'LEAKS' AND `status` = 'open'");
check(count($ids) === 2 && $both && $told === ['ended', 'ended'] && (int)$cup['round'] === 2 && count($open) === 1, 'two tables of the Sunday Final end together: the next one is laid, once', [$ids, $both, $told, $cup, $open]);
$sat = $open ? (int)$db->value('SELECT COUNT(*) FROM `v4_table_chairs` WHERE `table_id` = ?', [$open[0]['id']]) : 0;
check($sat === 2 && (int)$cup['prize'] > 0, 'with every winner in a chair, and the pot still to be won', [$sat, $cup]);
foreach (['v4_table_cups', 'v4_table_entries', 'v4_table_chairs', 'v4_tables'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}

// ---- somebody who may not call an agent home is not told whether there is one
$db->exec('DELETE FROM `v4_spies`');
$gang = $db->insert('gangs', ['gangNAME' => 'Close Mouthed', 'gangPREF' => 'CM', 'gangDESC' => '', 'gangPRESIDENT' => 4, 'gangVICEPRES' => 4, 'gangCAPACITY' => 9, 'gangRESPECT' => 100]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (3, 4)', [$gang]);
$spy = $db->insert('v4_spies', ['userid' => 2, 'live' => 1, 'role' => 'spy', 'home' => $gang, 'handler' => 4, 'target' => 999, 'home_name' => 'Close Mouthed', 'target_name' => 'Next Door', 'state' => 'asked', 'asked' => time()]);
$told = [spy_recall($gang, 3, $spy), spy_recall($gang, 3, $spy + 50)];
check($told[0] === $told[1] && !$told[0]['ok'] && str_contains($told[0]['why'], 'rank'), 'a member who asks after an agent hears the same whether there is one or not', $told);
$told = [spy_recall($gang, 4, $spy + 50), spy_recall($gang, 4, $spy)];
check(!$told[0]['ok'] && str_contains($told[0]['why'], 'over') && $told[1]['ok'], 'whoever may is told how it stands', $told);
$db->exec('UPDATE `users` SET `gang` = 0, `daysingang` = 0 WHERE `userid` IN (3, 4)');
$db->exec('DELETE FROM `v4_spies`');
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$gang]);

// ---- what is not told is not to be worked out from the files either
$was = $_CONFIG['code'] ?? '';
$with = function (string $code, callable $do): mixed {
    $GLOBALS['_CONFIG']['code'] = $code;
    return $do();
};
$clients = array_keys(tender_words()['clients']);
$wants = fn (int $day): array => array_map(fn (string $c): array => tender_wants($c, $day), $clients);
$later = fn (): array => array_map($wants, range(229 * 91, 240 * 91, 91));
$one = $with('one secret', $later);
check($one === $with('one secret', $later) && $one !== $with('another', $later), 'what a client of a tender wants needs the game\'s own secret');
$first = $with('one secret', fn (): array => $wants(229 * 91));
check($first === $with('one secret', fn (): array => $wants(230 * 91 - 1)), 'and is the same all through a quarter');
$before = fn (): array => $wants(229 * 91 - 1);
check(sha1(json_encode($with('one secret', $before))) === '5ee448bd2f2f61a30b8dbdee57c1e64991756758' && $with('one secret', $before) === $with('another', $before), 'in the quarter that was running they want what they did', sha1(json_encode($before())));

$goods = ['cigars', 'silk', 'jade', 'oysters', 'gin'];
$prices = fn (int $from, int $hours): array => array_merge(...array_map(fn (string $g): array => array_map(fn (int $h): array => [trade_buy_price($g, $from + $h * 3600), trade_sell_price($g, 1, 2, $from + $h * 3600)], range(0, $hours)), $goods));
$turn = 1798761600;
$later = fn (): array => $prices($turn + 86400, 48);
$one = $with('one secret', $later);
check($one === $with('one secret', $later) && $one !== $with('another', $later), 'nor can tomorrow\'s prices at the trading post be had beforehand');
$before = fn (): array => $prices($turn - 8 * 86400, 7 * 24);
check(sha1(json_encode($with('one secret', $before))) === '8dfa2e647ff8b5d1fbc32111a4a7c3d7eb1272c3' && $with('one secret', $before) === $with('another', $before), 'the prices of the days before are as they were', sha1(json_encode($before())));
$jump = $with('one secret', function () use ($goods, $turn): float {
    $most = 0.0;
    foreach ($goods as $g) {
        for ($t = $turn - 6 * 3600; $t < $turn + 6 * 3600; $t += 60) {
            $p = trade_sell_price($g, 1, 2, $t);
            $most = max($most, abs(trade_sell_price($g, 1, 2, $t + 60) - $p) / $p);
        }
    }
    return $most;
});
check($jump < 0.01, 'and nothing jumps when the one gives way to the other', $jump);
$_CONFIG['code'] = $was;
echo $bad === 0 ? "The engine holds.\n" : "{$bad} FAILED.\n";
exit($bad === 0 ? 0 : 1);
