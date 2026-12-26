<?php
/**
 * LMCodes: what becomes of the city when it is left alone. FOR A DEVELOPMENT GAME ONLY: it moves every clock in the database of config.php.
 *
 *   php tools/dev/society.php --days=30               thirty days in as many minutes or less, with a report every ten days and at the end
 *         --every=10     days between two reports
 *         --tick=10      minutes between two rounds. A piece of work that is asked for more often than that is done once a round, or --again times
 *         --again=2      how often a piece of work due every minute or so is done in one round
 *         --places=0     pieces of work done in one minute at most, which is what a live game has (clock.php). 0: whatever is due. With --again=99 this is how a live game goes
 *         --slow=0       or as many as clock.php's own rule allows (MCC_STEP_SHARE) on a host so many times slower than this one: 1 for this one. Best with --tick=1
 *         --turns=3000   residents' turns in a day. There would be a hundred thousand with ten thousand of them, and an hour for each day: they take turns at having one
 *         --report       no days at all, only the report
 *
 * HOW. tools/dev/residents.php moves the clocks a little at a time. That will do for a turn, but not for a Monday: elections, weeks and nights ask the calendar.
 * So here the calendar moves. Everything in the database is put back by so many days, once; then the city lives from then until now. The engine
 * runs from a copy in which time(), date() and strtotime() ask this tool what time it is, and the database is told the same (SET timestamp). When it is over it is
 * today, and whoever opens the game finds it as it has become.
 *
 * It knows nothing of what is registered. Whatever has asked for a turn (resident_does), a house step (resident_house_step) or a place among the city's
 * clocks (city_wound, city_scene_clocks) is done when it is due, so it covers a module written tomorrow. Each few hours are a process
 * of their own, because much is remembered for as long as a page takes and no longer.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$o = getopt('', ['days:', 'every:', 'tick:', 'again:', 'turns:', 'places:', 'slow:', 'report', 'at:', 'child:', 'to:', 'tree:']) + ['every' => 10, 'tick' => 10, 'again' => 2, 'turns' => 3000, 'places' => 0, 'slow' => 0];
$root = dirname(__DIR__, 2);

/* ---- the copy ---- */

/** The names that ask what time it is, and what they are called in the copy. */
const SOCIETY_ASKS = ['time' => 'society_time', 'date' => 'society_date', 'strtotime' => 'society_strtotime'];

function society_code(string $php): string
{
    if (!preg_match('/\b(time|date|strtotime)\s*\(/', $php)) {
        return $php;
    }
    $all = token_get_all($php);
    $out = '';
    foreach ($all as $i => $t) {
        $text = is_array($t) ? $t[1] : $t;
        if (is_array($t) && in_array($t[0], [T_STRING, T_NAME_FULLY_QUALIFIED], true) && isset(SOCIETY_ASKS[ltrim($text, '\\')])) {
            $next = $i + 1;
            while (is_array($all[$next] ?? null) && $all[$next][0] === T_WHITESPACE) {
                $next++;
            }
            $before = $i - 1;
            while (is_array($all[$before] ?? null) && $all[$before][0] === T_WHITESPACE) {
                $before--;
            }
            $was = is_array($all[$before]) ? $all[$before][0] : 0;
            if (($all[$next] ?? '') === '(' && !in_array($was, [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true)) {
                $text = SOCIETY_ASKS[ltrim($text, '\\')];
            }
        }
        $out .= $text;
    }
    return $out;
}

/** The game in another place: the engine rewritten, and everything else only pointed at. */
function society_tree(string $root): string
{
    $to = sys_get_temp_dir() . '/society-' . getmypid() . '-' . bin2hex(random_bytes(4));
    mkdir($to, 0700);
    foreach (array_diff(scandir($root), ['.', '..', '.git', 'engine', 'class', 'lib', 'global_func.php', 'config.php']) as $f) {
        symlink("{$root}/{$f}", "{$to}/{$f}");
    }
    foreach (['engine', 'class', 'lib'] as $dir) {
        mkdir("{$to}/{$dir}");
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$dir}", FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $f) {
            $at = "{$to}/" . substr($f->getPathname(), strlen($root) + 1);
            if ($f->isDir()) {
                mkdir($at);
            } elseif ($f->getExtension() === 'php') {
                file_put_contents($at, society_code((string)file_get_contents($f->getPathname())));
            } else {
                symlink($f->getPathname(), $at);
            }
        }
    }
    file_put_contents("{$to}/global_func.php", society_code((string)file_get_contents("{$root}/global_func.php")));
    return $to;
}

function society_clear(string $dir): void
{
    foreach (array_diff(scandir($dir), ['.', '..']) as $f) {
        is_dir("{$dir}/{$f}") && !is_link("{$dir}/{$f}") ? society_clear("{$dir}/{$f}") : unlink("{$dir}/{$f}");
    }
    rmdir($dir);
}

/* ---- what time it is ---- */

$society_now = \time();
function society_time(): int
{
    return $GLOBALS['society_now'];
}
function society_date(string $how, ?int $at = null): string
{
    return \date($how, $at ?? $GLOBALS['society_now']);
}
function society_strtotime(string $what, ?int $from = null): int|false
{
    return \strtotime($what, $from ?? $GLOBALS['society_now']);
}

/** Take $s seconds on. */
function society_on(int $s): void
{
    $GLOBALS['society_now'] += $s;
    $GLOBALS['db']->run('SET timestamp = ' . $GLOBALS['society_now']);
}

/** Put everything in the database back by $days. What is a moment, a day or a week is told by what is in it. */
function society_back(int $days): void
{
    global $db;
    $now = \time();
    $s = $days * 86400;
    [$from, $to] = [$now - 800 * 86400, $now + 400 * 86400];
    $today = intdiv($now, 86400);
    $week = fn (string $w): string => \date('o-\WW', (int)\strtotime(substr($w, 0, 4) . 'W' . substr($w, 6) . '4') + 43200 - $s);       // from its Thursday, so that an odd number of days goes one way for all
    $cols = [];
    foreach ($db->all("SELECT `table_name` AS `t`, `column_name` AS `c`, `column_type` AS `k` FROM `information_schema`.`columns` WHERE `table_schema` = DATABASE() AND `table_name` <> 'settings' AND COALESCE(`generation_expression`, '') = ''") as $r) {
        $cols[$r['t']][$r['c']] = strtolower($r['k']);
    }
    foreach ($cols as $t => $all) {
        if ($db->value("SELECT 1 FROM `{$t}` LIMIT 1") === null) {
            continue;
        }
        $numbers = array_keys(array_filter($all, fn (string $k): bool => str_starts_with($k, 'int')));
        $most = $numbers ? $db->row('SELECT ' . implode(', ', array_map(fn (string $c): string => "MAX(`{$c}`) AS `{$c}`", $numbers)) . " FROM `{$t}`") : [];
        foreach ($most as $c => $n) {
            if ($n >= $from) {
                $db->exec("UPDATE IGNORE `{$t}` SET `{$c}` = `{$c}` - ? WHERE `{$c}` BETWEEN ? AND ? ORDER BY `{$c}`", [$s, $from, $to]);
            } elseif ($n !== null && (preg_match('/day|week|tended/', $c) || (str_starts_with($t, 'v4_econ') && in_array($c, ['from', 'until', 'last', 'since'], true))) && $n > $today - 400 && $n < $today + 60) {
                $db->exec("UPDATE IGNORE `{$t}` SET `{$c}` = `{$c}` - ? WHERE `{$c}` > ? ORDER BY `{$c}`", [$days, $today - 800]);
            } elseif ($c === 'hour' && $n > ($today - 400) * 24 && $n < ($today + 60) * 24) {      // v4_string_eco: or it would be read as it stood at the end, all the way through
                $db->exec("UPDATE IGNORE `{$t}` SET `{$c}` = `{$c}` - ? WHERE `{$c}` > ? ORDER BY `{$c}`", [24 * $days, ($today - 800) * 24]);
            }
        }
        foreach ($all as $c => $k) {
            if ($k === 'date') {
                $db->exec("UPDATE IGNORE `{$t}` SET `{$c}` = DATE_SUB(`{$c}`, INTERVAL ? DAY) WHERE `{$c}` > '2001-01-01' ORDER BY `{$c}`", [$days]);
            } elseif ($k === 'timestamp') {
                $db->exec("UPDATE IGNORE `{$t}` SET `{$c}` = DATE_SUB(`{$c}`, INTERVAL ? DAY) WHERE `{$c}` > '2001-01-01'", [$days]);
            } elseif ($k === 'char(8)' || $k === 'char(10)' || $k === 'varchar(10)') {
                foreach ($db->all("SELECT DISTINCT `{$c}` AS `v` FROM `{$t}` WHERE `{$c}` LIKE '20__-%' ORDER BY `{$c}`") as $r) {
                    $v = society_put_back((string)$r['v'], $days, $week);
                    $v === $r['v'] || $db->exec("UPDATE IGNORE `{$t}` SET `{$c}` = ? WHERE `{$c}` = ?", [$v, $r['v']]);
                }
            }
        }
    }
    foreach ($db->all('SELECT `conf_name`, `conf_value` FROM `settings`') as $r) {
        [$k, $v] = [(string)$r['conf_name'], (string)$r['conf_value']];
        $new = match (true) {
            $k === 'engine_stock_tick' => (string)((int)$v - intdiv($s, MCC_STOCK_TICK)),
            $k === 'resident_marks' => json_encode(society_marks(json_decode($v, true) ?: [], $days, $week)),
            ctype_digit($v) && (int)$v >= $from && (int)$v <= $to => (string)((int)$v - $s),
            default => society_put_back($v, $days, $week),
        };
        $new === $v || $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$new, $k]);
    }
    $db->exec("DELETE FROM `settings` WHERE `conf_name` IN ('engine_econ', 'engine_econ_out')");      // what is so today: the first day's work says it again
    foreach ($db->all('SELECT `id`, `st` FROM `v4_econ_acts`') as $a) {
        $st = (array)json_decode((string)$a['st'], true);
        foreach (['back', 'run', 'fell', 'd'] as $k) {
            if (!empty($st[$k])) {
                $st[$k] -= $days;
            }
        }
        $db->exec('UPDATE `v4_econ_acts` SET `st` = ? WHERE `id` = ?', [json_encode($st), (int)$a['id']]);
    }
    foreach ($db->all('SELECT `id`, `st` FROM `v4_firms`') as $f) {
        $st = firm_unpack_st((string)$f['st']);
        foreach (['look', 'down'] as $k) {
            if (!empty($st[$k])) {
                $st[$k] -= $days;
            }
        }
        $db->exec('UPDATE `v4_firms` SET `st` = ? WHERE `id` = ?', [firm_pack($st), (int)$f['id']]);
    }
}

/** A day or a week written out, so many days earlier. Anything else as it was. */
function society_put_back(string $v, int $days, Closure $week): string
{
    return match (true) {
        preg_match('/^20\d\d-W\d\d$/D', $v) === 1 => $week($v),
        preg_match('/^20\d\d-\d\d-\d\d$/D', $v) === 1 => \date('Y-m-d', (int)\strtotime("{$v} 12:00:00") - $days * 86400),
        default => $v,
    };
}

function society_marks(array $m, int $days, Closure $week): array
{
    array_walk_recursive($m, function (mixed &$v) use ($days, $week): void {
        if (is_int($v) && $v > \time() - 800 * 86400 && $v < \time() + 400 * 86400) {
            $v -= $days * 86400;
        } elseif (is_string($v)) {
            $v = society_put_back($v, $days, $week);
        }
    });
    $m['round_tens'] = [];
    unset($m['econ'], $m['string_eco']);                       // which day the economy has got to, and which hour the count of the cities (engine/mods/EconomyDay.php, StringsEco.php)
    return $m;
}

/* ---- living ---- */

/** From $society_now to $until. Returns what each piece of work took: [key => [times, ms, worst]]. */
function society_live(int $until, array $o): array
{
    global $db, $set, $society_now;
    $tick = max(1, (int)$o['tick']) * 60;
    $took = [];
    $timed = function (string $what, callable $do) use (&$took): mixed {
        $at = hrtime(true);
        $out = $do();
        $ms = (hrtime(true) - $at) / 1e6;
        $took[$what] = [($took[$what][0] ?? 0) + 1, ($took[$what][1] ?? 0) + $ms, max($took[$what][2] ?? 0, $ms)];
        return $out;
    };
    $owed = 0.0;
    while ($society_now < $until) {
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_clock_at'", [(string)$society_now]);
        if ($society_now % 3600 < $tick) {                   // on the hour: what the timer gives everybody back, and the city's own clocks
            $db->exec('UPDATE `users` SET `energy` = LEAST(`maxenergy`, `energy` + `maxenergy` * 0.8), `brave` = `maxbrave`, `will` = LEAST(`maxwill`, `will` + 120), `hp` = LEAST(`maxhp`, `hp` + `maxhp` * 0.6), `hospital` = GREATEST(0, `hospital` - 60), `jail` = GREATEST(0, `jail` - 60) WHERE `user_level` = 0');
            $timed('(the city)', function () use (&$set): void {
                $set = get_site_settings();
                city_wound();
                city_scene_clocks();
            });
        }
        $s = resident_settings();
        $GLOBALS['mcc_resident_crowd'] = $here = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
        resident_quietly(resident_bedtime(...));
        $timed('(housekeeping)', fn () => resident_quietly(fn () => resident_housekeeping($s)));
        $done = [];
        $from = hrtime(true);
        for ($n = 0, $most = (int)$o['places'] > 0 ? (int)$o['places'] * intdiv($tick, 60) : 400; $n < $most; $n++) {
            if ($o['slow'] > 0 && $n >= 3 * intdiv($tick, 60) && ($n >= 3 * MCC_STEP_MOST * intdiv($tick, 60) || (hrtime(true) - $from) / 1e6 * $o['slow'] >= MCC_ROUND_THRONG[0] * MCC_STEP_SHARE * intdiv($tick, 60))) {
                break;
            }
            // one that is due every minute is due again at once, as far as it is allowed
            $m = resident_settings()['marks'];
            foreach ($done as $key => $times) {
                $every = $GLOBALS['mcc_resident_steps'][$key]['every'];
                if ($every < $tick && $times < min((int)$o['again'], (int)ceil($tick / $every)) && ($m['step'][$key] ?? 0) === $society_now) {
                    $m['step'][$key] = $society_now - $every;
                }
            }
            resident_marks_keep($m);
            $at = hrtime(true);
            $key = resident_steps();
            if ($key === '') {
                break;
            }
            $ms = (hrtime(true) - $at) / 1e6;
            $took[$key] = [($took[$key][0] ?? 0) + 1, ($took[$key][1] ?? 0) + $ms, max($took[$key][2] ?? 0, $ms)];
            $done[$key] = ($done[$key] ?? 0) + 1;
        }
        $owed += (int)$o['turns'] * $tick / 86400;
        $n = (int)$owed;
        $owed -= $n;
        foreach ($n > 0 ? $db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `due` <= ? ORDER BY `due` LIMIT ' . $n, [$society_now]) : [] as $r) {
            $timed('(turns)', fn () => resident_quietly(fn () => resident_turn((int)$r['userid'])));
        }
        society_on(min($tick, $until - $society_now));
    }
    return $took;
}

/* ---- the engine, from wherever it is ---- */

$from = $o['tree'] ?? $root;
chdir($from);
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
$_SERVER += ['REMOTE_ADDR' => '127.0.0.1'];
foreach (['version', 'helpers', 'Ui', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require_once "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $mod) {
    require_once $mod;
}
require 'global_func.php';
require 'class/class_db_mysqli.php';
require "{$root}/config.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
isset($o['child']) || schema_upgrade();
$set = get_site_settings();

if (isset($o['child'])) {
    $society_now = (int)$o['child'];
    society_on(0);
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)), 30)") !== 1) {
        fwrite(STDERR, "Somebody else is winding the residents.\n");
        exit(1);
    }
    echo json_encode(society_live((int)$o['to'], $o));
    exit;
}
if (isset($o['report'])) {
    if (isset($o['at'])) {                                     // half way: this week is the city's, not ours
        $society_now = (int)$o['at'];
        society_on(0);
    }
    echo power_report();
    exit;
}
$days = (int)($o['days'] ?? 0);
if ($days < 1 || $days > 700) {
    exit("How long? --days=30, for one. --report says how things stand.\n");
}
if (($players = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `user_level` > 0')) > 50) {
    exit("{$players} players have an account in {$_CONFIG['database']}. That is no game to move the clocks of.\n");
}
while (($n = resident_move_in(MCC_RESIDENT_MOST)) > 0) {       // it stops after twenty seconds, and a full city wants longer
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_clock_at'", [(string)time()]);
    echo number_format($n), " moved in\n";
}
$began = hrtime(true);
$now = time();
society_back($days);
$tree = society_tree($root);
register_shutdown_function(fn () => is_dir($tree) && society_clear($tree));
printf("%s, %d days from %s. The city: %s residents. Ready in %.1f s.\n", $_CONFIG['database'], $days, date('l j F Y H:i', $now - $days * 86400), number_format((int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1')), (hrtime(true) - $began) / 1e9);
$took = [];
$bad = 0;
for ($at = $now - $days * 86400, $said = 1; $at < $now; $at = $to) {
    $midnight = strtotime('tomorrow', $at);
    $to = min($now, $midnight, $at % 14400 === 0 || $at === strtotime('today', $at) ? $at + ($at === strtotime('today', $at) ? 600 : 14400) : $at - $at % 14400 + 14400);      // the first minutes of a day by themselves: a week or a day may just have turned
    $args = ['--child=' . $at, '--to=' . $to, '--tree=' . $tree, '--tick=' . (int)$o['tick'], '--again=' . (int)$o['again'], '--turns=' . (int)$o['turns'], '--places=' . (int)$o['places'], '--slow=' . (float)$o['slow']];
    $p = proc_open([PHP_BINARY, __FILE__, ...$args], [1 => ['pipe', 'w'], 2 => STDERR], $pipes);
    $said_so = stream_get_contents($pipes[1]);
    $code = proc_close($p);
    $got = json_decode((string)substr($said_so, (int)strrpos("\n" . $said_so, "\n")), true);
    if ($code !== 0 || !is_array($got)) {
        echo date('j F H:i', $at), ": it did not come back well.\n", substr($said_so, -800), "\n";
        if (++$bad > 5) {
            exit(1);
        }
        continue;
    }
    foreach ($got as $k => [$n, $ms, $worst]) {
        $took[$k] = [($took[$k][0] ?? 0) + $n, ($took[$k][1] ?? 0) + $ms, max($took[$k][2] ?? 0, $worst)];
    }
    $day = intdiv($to - ($now - $days * 86400), 86400);
    if ($day >= $said * max(1, (int)$o['every']) && $to < $now) {
        $said = intdiv($day, max(1, (int)$o['every'])) + 1;
        printf("\n======== after %d days: %s  (%.0f s)\n%s", $day, date('l j F', $to), (hrtime(true) - $began) / 1e9, shell_exec(implode(' ', array_map('escapeshellarg', [PHP_BINARY, __FILE__, '--report', '--at=' . $to, '--tree=' . $tree]))));
        flush();
    }
}
$db->run('SET timestamp = DEFAULT');
printf("\n======== after %d days: today  (%.0f s)\n%s", $days, (hrtime(true) - $began) / 1e9, shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' --report'));
echo "\nWhat the work took, in milliseconds:\n";
uasort($took, fn (array $a, array $b): int => $b[1] <=> $a[1]);
foreach ($took as $k => [$n, $ms, $worst]) {
    printf("  %-16s %7d times   %7.1f each   worst %8.1f%s\n", $k, $n, $ms / $n, $worst, $k[0] !== '(' && $worst > 150 ? '   too long for one round' : '');
}
