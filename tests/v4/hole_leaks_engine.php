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
// ---- a robbery that was asked for from above and is called off again costs no player anything
$db->exec('DELETE FROM `v4_strings`');
$db->exec('DELETE FROM `v4_big_jobs`');
$db->exec('DELETE FROM `v4_big_sides`');
$kept = $db->all("SELECT `conf_name`, `conf_value` FROM `settings` WHERE `conf_name` IN ('resident_paused', 'resident_target')");
$db->exec("UPDATE `settings` SET `conf_value` = IF(`conf_name` = 'resident_target', '12', '0') WHERE `conf_name` IN ('resident_paused', 'resident_target')");
resident_move_in(12);
$them = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$crew = $db->insert('gangs', ['gangNAME' => 'The Ladder Men (residents)', 'gangPREF' => 'L', 'gangDESC' => '', 'gangPRESIDENT' => $them[0], 'gangVICEPRES' => $them[0], 'gangCAPACITY' => 9, 'gangAMENT' => '']);
$db->insert('v4_resident_gangs', ['gang' => $crew, 'charter' => 'leaks', 'city' => 1, 'made' => 1]);
$db->exec('UPDATE `users` SET `gang` = ?, `jail` = 0, `hospital` = 0 WHERE `userid` = ?', [$crew, $them[0]]);
$db->exec('DELETE FROM `v4_firms`');
$shop = $db->insert('v4_firms', ['owner' => $them[2], 'class' => 1, 'kind' => 'stand', 'name' => 'Finch', 'city' => 1, 'opened' => 1, 'day' => firm_today(), 'tended' => firm_today(), 'st' => json_encode(firm_state_new('stand')), 'npc' => 1]);
$string = fn (string $kind, array $of): int => $db->insert('v4_strings', $of + ['kind' => $kind, 'city' => 1, 'title' => 'Something', 'began' => time(), 'next' => time() + 9999, 'ends' => time() + 9999, 'st' => '', 'pic_was' => '', 'pic_now' => '']);
$night = function () use ($db, $string, $crew, $them, $shop): array {
    $job = $db->insert('v4_big_jobs', ['kind' => 'till', 'city' => 1, 'gang' => $crew, 'gang_name' => 'The Ladder Men', 'target' => $shop, 'name' => 'Finch Garage', 'leader' => $them[0], 'at' => time(), 'due' => time() + 9999]);
    return [$job, $string('robbery', ['phase' => 'plan', 'st' => string_pack(['job' => $job])])];
};
$rest = 'UPDATE `users` SET `level` = 30, `energy` = 95, `maxenergy` = 100, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1, `lastip` = CONCAT(\'10.9.1.\', `userid`), `lastip_login` = `lastip`, `lastip_signup` = `lastip` WHERE `userid` IN (2, 3, 4)';
$pay = function () use ($db): void {
    foreach ([2, 3, 4] as $u) {
        $db->transaction(fn () => big_side_pay($u, date('Y-m-d')));
    }
};
$stand = fn (): array => array_map(fn (array $r): array => array_map('floatval', $r), $db->all('SELECT `u`.`energy`, COALESCE(`h`.`points`, 0) AS `heat`, (SELECT COUNT(*) FROM `v4_big_sides` AS `s` WHERE `s`.`userid` = `u`.`userid`) AS `sides` FROM `users` AS `u` LEFT JOIN `v4_heat` AS `h` ON `h`.`userid` = `u`.`userid` WHERE `u`.`userid` IN (2, 3, 4) ORDER BY `u`.`userid`'));
$ends = [
    'is called off' => fn (int $job, int $id): mixed => string_stop($id),
    'is two days late' => function (int $job, int $id): void {
        $s = string_get($id);
        string_robbery_step($s, $s['ends'] + 1);
    },
    'would have cost a player something' => function (int $job, int $id) use ($db): void {
        $db->exec('UPDATE `users` SET `gang` = (SELECT `gang` FROM `v4_resident_gangs`) WHERE `userid` = 4');       // one of them has joined the gang since
        $db->transaction(fn () => big_job_end($job, [100, 1]));
    },
];
foreach ($ends as $how => $end) {
    $db->exec('DELETE FROM `v4_heat`');
    $db->exec('DELETE FROM `v4_big_sides`');
    $db->exec('DELETE FROM `events`');
    $db->exec($rest);
    [$job, $id] = $night();
    $db->run('INSERT INTO `v4_heat` (`userid`, `at`, `points`, `file`) VALUES (2, ?, 2000, \'\')', [time()]);       // one of them was known already
    $took = [big_side_take(2, $job, 'crew'), big_side_take(3, $job, 'law')];
    $in = $stand();
    $db->exec('UPDATE `users` SET `energy` = 97 WHERE `userid` = 3');         // and one has slept
    $end($job, $id);
    $pay();
    $out = $stand();
    check($took === [null, null] && $in[0]['energy'] === 85.0 && $in[0]['heat'] >= 2590 && $out[0]['energy'] === 95.0 && $out[1]['energy'] === 100.0 && $out[2]['energy'] === 95.0, "a robbery an administrator asked for that {$how}: whoever took a side has their energy back, and no more than they can hold", [$took, $in, $out]);
    check(abs($out[0]['heat'] - 2000) < 30 && !str_contains((string)$db->value('SELECT `file` FROM `v4_heat` WHERE `userid` = 2'), 'doorway'), 'and the heat they drew by it, and none besides', $out);
    check((int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evTEXT` LIKE '%called off%'") === 2, 'and is told', $db->all('SELECT `evUSER`, `evTEXT` FROM `events`'));
    $db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 4');
    check(big_side_take(2, $night()[0], 'crew') === null, 'and may take another that day');
}
$db->exec($rest);
$db->exec('DELETE FROM `v4_big_sides`');
[$job] = $night();
big_side_take(2, $job, 'law');
$db->transaction(fn () => big_job_close(['id' => $job], 'off', 0));
$pay();
check((int)$db->value('SELECT `energy` FROM `users` WHERE `userid` = 2') === 85 && $db->value("SELECT `state` FROM `v4_big_sides` WHERE `userid` = 2") === 'lost', 'one that residents thought of by themselves and that falls through still costs the evening');
foreach (['v4_strings', 'v4_big_jobs', 'v4_big_sides', 'v4_heat', 'events'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}

// ---- a clock that stops in the middle of a string does nothing twice when it goes on
$then = time();
$id = $string('flood', ['phase' => 'falling', 'began' => $then - 9 * 3600, 'next' => $then, 'st' => string_pack(['at' => [$then - 7200, $then - 3600, $then - 60]])]);
$db->exec('DELETE FROM `v4_string_gates`');
$db->run("INSERT INTO `v4_string_gates` (`string`, `city`, `cap`, `don`, `player`, `answer`, `let`, `said`, `why`, `past`, `next`) VALUES (?, 2, 9, ?, 0, 'shut', 0, '', '[]', '[]', ?)", [$id, $them[1], $then + 9999]);
$db->exec('UPDATE `v4_string_gates` SET `turned` = 9');
$db->run('REPLACE INTO `v4_resident_sway` (`userid`, `clout`, `peak`, `at`) VALUES (?, 50, 50, 1)', [$them[1]]);
$db->exec('DELETE FROM `v4_power_log`');
$see = fn (): array => [sway_of($them[1]), (int)$db->value("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'flood'")];
$s = string_get($id);
string_flood_home($s, $then);                               // and here it stops, before the step has kept anything
$first = $see();
$marks = ['strings_tidy' => PHP_INT_MAX];
for ($i = 1; $i < 4; $i++) {
    string_step($marks, $then + 60 * $i, 1.0);
}
check($first[0] !== 50 && $first[1] === 1 && $see() === $first, 'the water goes once: a Don is thought less of once, and it is told once', [$first, $see(), $db->all('SELECT `line` FROM `v4_power_log`')]);
$db->exec('DELETE FROM `v4_strings`');
$id = $string('flood', ['phase' => 'rising', 'st' => string_pack(['at' => [$then + 9, $then + 99, $then + 999]])]);
$did = [];
for ($i = 0; $i < 3; $i++) {
    $s = string_get($id);
    $did[] = string_feed($s, 1, 6, $then);                  // it stops each time before the step has kept anything
}
check($did[0] === true && count(firm_get($shop)['st']['boost'] ?? []) === 1, 'and a company has the good or the bad of a day once', [$did, firm_get($shop)['st']['boost'] ?? []]);
foreach (['v4_strings', 'v4_string_gates', 'v4_firms', 'v4_power_log', 'v4_resident_sway'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}

// ---- what the outside writer sends is for reading, not a way out of the paper
$lead = ['t' => 'war', 'k' => 'Gang war', 'h' => 'The Late Tram says the word', 'p' => ['The Late Tram has gone to war with the Quiet Men, over $1,200.', 'Both sides deny it.'], 'u' => 'gangwars.php', 'd' => 'city', 'f' => ['gang' => 'The Late Tram', 'foe' => 'Caf&#233; &#1046;uk Boys', 'sum' => '$1,200']];
$look = fn (string $s): array|string => courier_ai_check(['headline' => 'A quiet word in the evening', 'sentences' => [$s, 'Nobody was hurt, they say.', 'It is not over yet.']], $lead);
$sly = ['harrow-gift.shop/win', 'harrow.info', 'harrow.travel', 'HARROW.CLUB', 'harrow . com', 'harrow .com', 'harrow. com', 'harrow dot com', 'harrow (dot) com', 'harrow dash gift dot shop', "harrow\u{ff0e}com", "harrow\u{2024}com", "harrow\u{3002}com", "harrow\u{b7}com", "harrow\u{200b}.com", "har\u{ad}row", "harrow\u{202e}moc",
    'harrow&#46;com', 'harrow&period;com', "\u{ff48}arrow", "\u{1d421}arrow", "\$\u{ff19}\u{ff19}\u{ff19} million", "\$\u{669}\u{669}\u{669} million", "\$\u{1d7d7}\u{1d7d7} million", "half and \u{bd} of it", '$&#57;&#57;&#57; million', "\u{41d}\u{430}rrow", "h\u{334}arrow"];
$past = array_filter($sly, fn (string $s): bool => is_array($look("They say {$s} is where it went, so they do.")));
check(!$past, 'an address or a figure is found however it is written, and letters nobody here writes stay out: ' . count($sly) . ' of them', array_values($past));
$plain = ['The Late Tram wants $1,200 for it, and will not say why.', "The caf\u{e9} was shut\u{2026} and it\u{2019}s shut now.", "\u{201c}Come in the a.m. on Monday,\u{201d} said a man \u{2013} and went.", "The Caf\u{e9} \u{416}uk Boys were seen in Stra\u{df}e, by Mr. Moss and Mrs. Vane.", 'A word from Dot. Online they said nothing at all.', "Wait...and see. There was a dot on the map, near the shop.", "It was\u{a0}\u{a3}1,200, or 1,200\u{20ac}, they say.", 'He made his point online. Clubs shut. Shops too.'];
$lost = array_filter(array_map($look, $plain), 'is_string');
check(!$lost, 'and honest sentences are printed', $lost);
$dots = [];
foreach (['St.James Boys', 'J.R.Moss Crew', 'Dr.Dread', 'No.One', 'harrow.in'] as $n) {
    $about = fn (string $s): array|string => courier_ai_check(['headline' => 'A quiet word in the evening', 'sentences' => [$s, 'Nobody was hurt, they say.', 'It is not over yet.']], ['h' => "{$n} say the word", 'f' => ['gang' => $n] + $lead['f']] + $lead);
    $dots[$n] = [array_map(is_array(...), array_map($about, ["{$n} want it, and will not say why.", "Nobody has seen {$n}. The street is quiet.", "It was {$n}'s turn, they say."])),
        array_map(is_array(...), array_map($about, ["{$n} want it, says harrow.info.", "Look at " . strtok($n, ' ') . "/win for it.", "Look at " . strtok($n, ' ') . ".info for it.", "Look at harrow-{$n} for it.", "Look at www.{$n}.com for it.", "Look at {$n}. com for it."]))];
}
check(!array_filter($dots, fn (array $d): bool => in_array(false, $d[0], true) || in_array(true, $d[1], true)), 'a gang with a dot in its name can be written about, and an address beside it still cannot', $dots);
$was = [$set['writer_paper'] ?? '0', $_CONFIG['anthropic_key'] ?? ''];
$_CONFIG['anthropic_key'] = 'sk-ant-' . str_repeat('x', 40);
$asked = 0;
$GLOBALS['mcc_writer_http'] = function () use (&$asked): array {
    $asked++;
    return [500, ''];
};
$today = date('Y-m-d');
$put = function (array $more = []) use ($db, $today, $lead): void {
    $db->exec('DELETE FROM `v4_courier`');
    $db->insert('v4_courier', ['day' => $today, 'no' => 1, 'name' => 'X', 'head' => 'old', 'data' => courier_pack($more + ['lead' => $lead, 'seconds' => [], 'people' => []]), 'art' => '[]', 'staff' => '', 'made' => time()]);
};
$tries = [];
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');        // the staff log wants to know who
$userid = 1;
foreach (['0', '1'] as $set['writer_paper']) {
    $put();
    $db->exec('DELETE FROM `v4_writer_log`');
    $said = courier_ai_do('ainow');
    $tries[] = [$asked > 0, str_contains($said, 'switched off'), (int)$db->value('SELECT COUNT(*) FROM `v4_writer_log`')];
}
check($tries === [[false, true, 0], [true, false, 1]], 'with the writer switched off the button sends nothing, and with it on it does', $tries);
[$set['writer_paper'], $_CONFIG['anthropic_key']] = $was;
unset($GLOBALS['mcc_writer_http'], $GLOBALS['ir'], $GLOBALS['userid']);
$db->exec('DELETE FROM `v4_writer_log`');
$tale = ['u' => 'stories.php?id=7'] + $lead;
$put(['lead' => ['ai' => 1] + $tale, 'lead_was' => $tale]);
courier_untell('stories.php?id=7', $today, $today);
courier_ai_undo($today);
$left = (string)$db->value('SELECT `data` FROM `v4_courier` WHERE `day` = ?', [$today]);
check(str_contains($left, 'Taken out') && !str_contains($left, 'says the word'), 'a story that was taken back does not come back with the paper\'s own words', $left);
$db->exec('DELETE FROM `v4_courier`');

// ---- what somebody calls themselves is no reason for others not to hear of something else
$was2 = $db->value('SELECT `username` FROM `users` WHERE `userid` = 2');
foreach (['v4_tales', 'v4_tale_used', 'v4_power_log', 'v4_resident_news', 'v4_follow', 'v4_follow_log', 'v4_follow_me', 'v4_wire'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$plain = array_column($db->all('SELECT `u`.`userid`, `u`.`username` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`'), 'username', 'userid');
$coups = function () use ($db, $them, $plain): void {
    for ($i = 0; $i < 10; $i += 2) {
        [$a, $b] = [$them[$i], $them[$i + 1]];
        power_note('gang', 'coup', resident_plain($plain[$a]) . ' took the chair of The Mob from ' . resident_plain($plain[$b]) . ', 5 votes to 3', ['weight' => 3, 'city' => 1, 'who' => $a, 'other' => $b]);
    }
    $db->exec('UPDATE `v4_power_log` SET `at` = `at` - 10');
};
$tell = function (): int {
    for ($i = 0, $n = 0; $i < 8; $i++) {
        $n += count(tale_step(time()));
    }
    return $n;
};
/** Five new changes of chair: [stories told, lines written down for a follower, lines that follower reads]. */
$round = function () use ($db, $them, $coups, $tell): array {
    foreach (['v4_tales', 'v4_tale_used', 'v4_power_log', 'v4_resident_news', 'v4_follow', 'v4_follow_log', 'v4_follow_me'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    for ($i = 0; $i < 10; $i += 2) {
        follow_on(3, 'p', $them[$i]);
    }
    $m = [];
    follow_step($m, time());
    $db->exec('UPDATE `v4_follow` SET `since` = `since` - 100');
    $coups();
    $n = $tell();
    $m['follow']['l'] = (int)$db->value('SELECT MIN(`id`) FROM `v4_power_log`') - 1;
    for ($i = 0; $i < 3; $i++) {
        follow_step($m, time());
    }
    return [$n, (int)$db->value("SELECT COUNT(*) FROM `v4_follow_log` WHERE `src` = 'l'"), count(array_filter(follow_lines(3, 25), fn (array $l): bool => $l['src'] === 'l'))];
};
$name2 = function (string $name, bool $out) use ($db): void {
    $db->exec('UPDATE `users` SET `username` = ? WHERE `userid` = 2', [$name]);
    courier_unname(2, $out);
};
$fair = $round();
check(min($fair) > 0, 'five changes of chair are told, and a follower reads of them', $fair);
foreach (['The', 'the chair', 'votes to'] as $n) {
    $name2((string)$was2, false);
    $round();
    $had = (int)$db->value("SELECT COUNT(*) FROM `v4_tales` WHERE `kind` <> 'gone'");
    $name2($n, true);
    $left = (int)$db->value("SELECT COUNT(*) FROM `v4_tales` WHERE `kind` <> 'gone'");
    check($had > 0 && $left === $had, "a player called \"{$n}\" who asks to be left out takes no story of others away", [$had, $left]);
    $now3 = $round();
    check($now3 === $fair, "nor are others kept out of the news by \"{$n}\"", [$fair, $now3]);
}
$called = resident_plain($plain[$them[0]]);
$name2($called, true);
$now3 = $round();
check($now3 === $fair, 'nor by whoever is called what a resident is', [$fair, $now3]);

// ---- and whoever has asked is still not named, whatever they are called
$third = function (string $n) use ($db, $them, $plain, $tell): array {
    foreach (['v4_tales', 'v4_tale_used', 'v4_power_log', 'v4_follow', 'v4_follow_log'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    power_note('gang', 'party', resident_plain($plain[$them[0]]) . ', ' . resident_plain($plain[$them[1]]) . " and {$n} were seen on the roof", ['weight' => 3, 'city' => 1, 'who' => $them[0], 'other' => $them[1]]);
    $db->exec('UPDATE `v4_power_log` SET `at` = `at` - 10');
    return [$tell(), (int)$db->value("SELECT COUNT(*) FROM `v4_tales` WHERE `kind` <> 'gone'")];
};
foreach (['Mara Vex', 'Rose', 'The'] as $n) {
    $name2($n, false);
    $open = $third($n);
    courier_unname(2, true);
    $gone = (int)$db->value("SELECT COUNT(*) FROM `v4_tales` WHERE `kind` <> 'gone'");
    $shut = $third($n);
    check($open[1] === 1 && $gone === 0 && $shut[1] === 0, "a third person called \"{$n}\" is named until they ask not to be", [$open, $gone, $shut]);
    $said = courier_hushed(courier_hush());
    $kept2 = array_filter(["mugged {$n} for \$500", "beat {$n} at the Battle Tent for \$5", "won \$5 at dice from {$n}", "{$n} was found at the kerb in Harrow Cross, holding a glove. People say Nobody", "took Finch to the belt, past {$n}",
        "The Fox has a face. It is {$n}, said Finch, in front of everybody", "The Fox has a face. It is Finch, said {$n}, in front of everybody", "{$n} has retired at level 90. The Finch family is in its second generation.", "got {$n} out of a cell"], fn (string $l): bool => !$said($l));
    check($kept2 === [], "nor is \"{$n}\" where the Wire has the name of a player", array_values($kept2));
}
$name2('Mara Vex', true);
$said = courier_hushed(courier_hush());
check($said('sat up all night with Mara Vex and a kettle') && !$said('sat up with Mara Vex (resident)') && !$said('sat up with Mara Vexley'), 'a name that is nobody else\'s hides a line wherever it stands');
// a gang or a company with their name in its own does not name them
$db->insert('gangs', ['gangNAME' => 'Mara Vex Fan Club', 'gangDESC' => '', 'gangPREF' => '', 'gangSUFF' => '', 'gangMONEY' => 0, 'gangCRYSTALS' => 0, 'gangRESPECT' => 0, 'gangPRESIDENT' => 4, 'gangVICEPRES' => 4, 'gangCAPACITY' => 5, 'gangAMENT' => '']);
$fan = courier_hushed(courier_hush());
$open = array_filter(['sat up all night with Mara Vex and a kettle', 'does not remember Mara Vex, who carried them to where they are', 'mugged Mara Vex for $5', 'led Mara Vex Fan Club to war with Mara Vex'], fn (string $l): bool => !$fan($l));
check(!$open && !$fan('led Mara Vex Fan Club to war with The Mob') && !$fan('led The Mob to war with the Mara Vex Fan Club'), 'a gang with their name in its own is heard of, and they are still not', array_values($open));
$db->exec("DELETE FROM `gangs` WHERE `gangNAME` = 'Mara Vex Fan Club'");
check($said("[[p:2]] stood outside", true) && !$said('[[p:3]] stood outside', true), 'and so does a mark for them, where marks are asked about');

// ---- nor where the game says itself what they did: at the Dons' table, and to a resident they stood behind
$weekly = ['v4_hall_terms', 'v4_hall_gov', 'v4_wire', 'v4_power_log', 'v4_resident_news', 'v4_tales', 'v4_tale_used'];
$places = function (string $n) use ($db, $them, $tell, $weekly): array {
    foreach ($weekly as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $from = time() - 60;
    king_forgets(['userid' => 2, 'climber' => $them[0], 'since' => 1, 'seat' => '', 'done' => 9], $them[0], 'the Don of Harrow Cross', 'x', time());
    $mine = [];
    resident_news_out($mine);
    $party = (string)array_key_first(hall_parties());
    foreach (array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityid` LIMIT 3'), 'cityid') as $i => $city) {
        $db->run('INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `party`, `stance`, `stance_at`, `score`, `outof`, `promise`, `policy`) VALUES (?, ?, ?, ?, ?, 1, 5, 10, ?, ?)', [$city, turf_week(), [4, 2, 3][$i], $i < 2 ? $party : '', $i < 2 ? 'chair' : '', 'steady', 'steady']);
        $i === 1 ? $seat = (int)$city : null;
    }
    hall_state(true);
    $db->insert('v4_hall_gov', ['week' => turf_week(), 'began' => time() - 9000, 'next' => time() + 9000, 'line' => '', 'sour' => '', 'state' => 1, 'kind' => 'alone', 'party' => $party, 'partners' => '', 'head' => 4, 'seats' => 2, 'outof' => 3]);
    dons_say(2, $seat, $party, 'out');
    $all = array_column($db->all('SELECT `text` FROM `v4_wire`'), 'text');
    $said = courier_hushed(courier_hush());
    $s = [];
    $paper = courier_gather($from, time() + 5);
    $out = ['paper' => [$paper['stories'], $paper['lines']], 'feed' => feed_news($from, time() + 5, $s), 'missed' => digest_players($from, 3, 20, 20), 'residents' => digest_residents($from, 20, 20, 20)[0]];
    $db->exec('UPDATE `v4_power_log` SET `at` = `at` - 10');
    $tell();
    $out['tales'] = $db->all("SELECT `head`, `body`, `watch` FROM `v4_tales` WHERE `kind` <> 'gone'");
    $has = fn (mixed $o): int => (int)str_contains((string)json_encode($o, JSON_INVALID_UTF8_SUBSTITUTE), "{$n} got up from") + (int)str_contains((string)json_encode($o, JSON_INVALID_UTF8_SUBSTITUTE), "remember {$n},");
    return [array_map($has, $out), count(array_filter($all, fn (string $l): bool => !$said($l) && (str_contains($l, "{$n} got up") || str_contains($l, "remember {$n},")))), count($all)];
};
foreach (['Wolf', 'Rose', 'The', 'Mara Vex'] as $n) {
    $name2($n, false);
    $open = $places($n);
    courier_unname(2, true);
    $gone = $db->all("SELECT `body` FROM `v4_tales` WHERE `kind` <> 'gone' AND `body` LIKE ?", ["%{$n} got up from%"]);
    $shut = $places($n);
    check(min($open[0]) > 0 && $open[1] === 2 && $shut[2] === 2 && !$gone && array_sum($shut[0]) === 0 && $shut[1] === 0, "\"{$n}\" gets up from the table and is forgotten by a resident by name, until they ask not to be named", [$open, $gone, $shut]);
    $said = courier_hushed(courier_hush());
    $kept2 = array_filter(["has started to talk about {$n} as if they had it coming", "has been sold by {$n}, who used to stand behind them", "is the Don of Vesper now, and has not forgotten {$n}, who carried them there", "is Don of Dons no longer. {$n} has changed chairs."], fn (string $l): bool => !$said($l));
    check($kept2 === [], "nor is \"{$n}\" in the other things said of a player there", array_values($kept2));
}
$name2('Wolf', true);
check(!courier_hushed(courier_hush())('is Don of Dons no longer. Old Wolf has changed chairs.'), 'and somebody else with the name in theirs is heard of');
foreach ($weekly as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
hall_state(true);

// ---- nor by the name they had before
$name2('Tobias Reck', false);
$old = $third('Tobias Reck');
$db->exec("UPDATE `users` SET `username` = 'Anna Lund' WHERE `userid` = 2");
name_was(2, 'Tobias Reck');
$before = courier_hushed(courier_hush())('mugged Tobias Reck for $5');
courier_unname(2, true);
$said = courier_hushed(courier_hush());
check($old[1] === 1 && !$before && $said('mugged Tobias Reck for $5') && $said('mugged Anna Lund for $5') && (int)$db->value("SELECT COUNT(*) FROM `v4_tales` WHERE `kind` <> 'gone'") === 0, 'whoever has asked is not named by the name they had before either', $old);
wire_post('fight', 4, 'mugged Tobias Reck for $900', 1);
wire_post('fight', 4, 'mugged Finch for $900', 1);
$missed = array_column(digest_players(time() - 60, 3, 20, 20), 'text');
check($missed === ['mugged Finch for $900'], 'nor to somebody who has been away', $missed);
$db->exec('DELETE FROM `v4_wire`');
$db->exec("UPDATE `users` SET `username` = 'Tobias Reck' WHERE `userid` = 5");
check(!courier_hushed(courier_hush())('mugged Tobias Reck for $5'), 'unless somebody else goes by it now');
$db->exec("UPDATE `users` SET `username` = 'player4' WHERE `userid` = 5");
for ($i = 0; $i < 9; $i++) {
    name_was(2, "Alias {$i}");
}
check((int)$db->value("SELECT COUNT(*) FROM `v3_perks` WHERE `userid` = 2 AND `perk` LIKE 'was:%'") === 5, 'and no more than a few are kept');
$db->exec("DELETE FROM `v3_perks` WHERE `perk` LIKE 'was:%'");
$name2((string)$was2, false);
foreach (['v4_tales', 'v4_tale_used', 'v4_power_log', 'v4_resident_news', 'v4_follow', 'v4_follow_log', 'v4_follow_me'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}

// ---- END
foreach ($them as $u) {
    foreach (['users', 'userstats', 'v4_residents'] as $t) {
        $db->exec("DELETE FROM `{$t}` WHERE `userid` = ?", [$u]);
    }
}
$db->exec('DELETE FROM `v4_resident_gangs`');
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$crew]);
foreach ($kept as $k) {
    $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$k['conf_value'], $k['conf_name']]);
}
$db->exec("UPDATE `users` SET `level` = 1, `energy` = 12, `maxenergy` = 12, `lastip` = '', `lastip_login` = '', `lastip_signup` = '' WHERE `userid` IN (2, 3, 4)");
echo $bad === 0 ? "The engine holds.\n" : "{$bad} FAILED.\n";
exit($bad === 0 ? 0 : 1);
