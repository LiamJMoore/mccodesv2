<?php
/**
 * LMCodes: what a club earns, by playing it. php tests/v4/club_sums.php [nights]
 *
 * It uses the real functions on the database in config.php (WIPE-ABLE ONLY: it makes and removes a player's club) with a
 * clock of its own, one night a day: with care, without any, and left to the host. Prints dollars a night, net of
 * everything but the building.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
$_SERVER['REQUEST_METHOD'] = 'GET';
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
$set = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$nights = max(10, (int)($argv[1] ?? 60));
$uid = 3;

/** The plan that a careful owner makes: a theme that the city wants, the best act that can be had, and no greed. */
function sums_plan(int $uid, string $how, int $now): void
{
    global $db;
    $c = club_of($uid);
    $day = date('Y-m-d', $now);
    $m = club_mood($c['city'], $day);
    $acts = array_filter(club_acts($uid, $now), fn (array $a): bool => club_act_no($a, $c, $day) === null);
    if ($how === 'none') {
        $themes = array_keys(MCC_CLUB_THEMES);
        club_plan($uid, ['theme' => $themes[array_rand($themes)], 'door' => array_rand(MCC_CLUB_DOORS), 'price' => array_rand(MCC_CLUB_PRICES)], $now);
        club_book($uid, $acts ? array_rand($acts) : '', $now);
        return;
    }
    $best = ['', -99];
    foreach (MCC_CLUB_THEMES as $k => $t) {
        $v = 0;
        foreach (MCC_CLUB_FIT as $w => $p) {
            $v += in_array($m[$w], $t['tags'], true) ? $p : 0;
        }
        $v -= 6 * count(array_keys($c['recent']['themes'] ?? [], $k, true));
        $best = $v > $best[1] ? [$k, $v] : $best;
    }
    $tags = MCC_CLUB_THEMES[$best[0]]['tags'];
    $pick = ['', -99];
    foreach ($acts as $k => $a) {
        $v = min(22, sqrt($a['fame']) * 0.7) + 4 * count(array_intersect($a['likes'], $tags)) - (in_array($a['hates'], $tags, true) ? 8 : 0) - 4 * count(array_keys(array_slice($c['recent']['acts'] ?? [], 0, 3), $k, true));
        $pick = $v > $pick[1] ? [$k, $v] : $pick;
    }
    $door = array_intersect(['quiet', 'strange'], $tags) ? 'knock' : (in_array('rich', $tags, true) ? 'coats' : 'open');
    club_plan($uid, ['theme' => $best[0], 'door' => $door, 'price' => $c['standing'] > 400 ? 'stiff' : 'fair'], $now);
    club_book($uid, $pick[0], $now);
}

$out = [];
$start = strtotime('2027-01-04 20:00');
foreach ([[5, 1, 1, 30], [20, 2, 2, 250], [50, 3, 3, 600]] as [$level, $tier, $grade, $standing]) {
    foreach (['care', 'none', 'away'] as $how) {
        foreach (['v4_clubs', 'v4_club_rooms', 'v4_club_nights', 'v4_club_weeks', 'v4_club_acts'] as $t) {
            $db->exec("DELETE FROM `{$t}` WHERE `userid` = ?", [$uid]);
        }
        $db->exec('DELETE FROM `v4_acts`');
        $db->exec('DELETE FROM `v4_heat` WHERE `userid` = ?', [$uid]);
        $db->exec('UPDATE `users` SET `level` = ?, `money` = 2000000000, `location` = 1, `jail` = 0, `hospital` = 0 WHERE `userid` = ?', [$level, $uid]);
        is_array($r = club_open($uid, 'The Sum of It', [], $start - 86400 * 2)) || exit($r . "\n");
        $kinds = [1 => ['bar', 'stage', 'cellar', 'dress'], 2 => ['bar', 'stage', 'cellar', 'dress', 'floor', 'kitchen'], 3 => ['bar', 'stage', 'cellar', 'dress', 'floor', 'kitchen', 'roof', 'booth']][$tier];
        $rooms = ['cellar' => 1, 'kitchen' => 2, 'bar' => 3, 'floor' => 4, 'stage' => $tier > 1 ? 5 : 4, 'dress' => $tier > 1 ? 6 : 2, 'booth' => 8, 'roof' => 7];
        $db->exec('DELETE FROM `v4_club_rooms` WHERE `userid` = ?', [$uid]);
        foreach ($kinds as $k) {
            $db->run('INSERT INTO `v4_club_rooms` VALUES (?, ?, ?, ?)', [$uid, $k, $grade, $rooms[$k]]);
        }
        $db->exec('UPDATE `v4_clubs` SET `tier` = ?, `standing` = ?, `staff` = ?, `day` = ? WHERE `userid` = ?', [$tier, $standing, json_encode([1 => ['door' => 'gethin', 'bar' => 'sal', 'host' => 'edie'], 2 => ['door' => 'mags', 'bar' => 'concha', 'host' => 'hollis'], 3 => ['door' => 'bishop', 'bar' => 'aldous', 'host' => 'castor']][$tier]), date('Y-m-d', $start - 86400), $uid]);
        $buzz = $net = $spent = $well = 0;
        $moods = [];
        for ($i = 0; $i < $nights; $i++) {
            $now = $start + $i * 86400;
            $db->exec('UPDATE `v4_clubs` SET `till` = ?, `standing` = ?, `lead` = ?, `plot` = ? WHERE `userid` = ?', [100000000, $standing, '', $how === 'away' ? '' : (string)$db->value('SELECT `plot` FROM `v4_clubs` WHERE `userid` = ?', [$uid]), $uid]);
            $db->exec("UPDATE `v4_acts` SET `away_until` = 0, `fame` = LEAST(`fame`, ?)", [230 + $standing]);
            $db->exec('UPDATE `v4_heat` SET `points` = 0');
            sums_plan($uid, $how === 'none' ? 'none' : 'care', $now);
            if ($how === 'away') {
                club_settle($uid, $now + 86400);
            } else {
                club_buy_cases($uid, 6, $now) && $spent += club_money($level, 6 * MCC_CLUB_CASE);
                $db->exec('UPDATE `v4_clubs` SET `stock` = ? WHERE `userid` = ?', ['{"rail":30}', $uid]);
                is_array($r = club_doors($uid, $now)) || exit("{$how}: {$r}\n");
                for ($s = 0; $s < 3; $s++) {
                    $n = club_tonight($uid, date('Y-m-d', $now));
                    $ways = array_keys(club_cards()[$n['d']['deck'][$s]]['ways']);
                    if ($how === 'care') {
                        usort($ways, function (string $a, string $b) use ($n, $s): int {
                            $v = function (string $k) use ($n, $s): float {
                                $w = club_cards()[$n['d']['deck'][$s]]['ways'][$k];
                                $p = club_odds($n['d'], $n['d']['deck'][$s], $k) / 100;
                                $x = fn (array $e): float => ($e['b'] ?? 0) * 1.5 + ($e['m'] ?? 0) + ($e['n'] ?? 0) * 2 + (isset($e['lead']) ? 6 : 0);
                                return $p * $x($w['win']) + (1 - $p) * $x($w['lose']) - $w['cost'];
                            };
                            return $v($b) <=> $v($a);
                        });
                    }
                    is_array($r = club_decide($uid, $s, $how === 'care' ? $ways[0] : $ways[array_rand($ways)], $now + ($s === 2 ? MCC_CLUB_WAIT : 0))) || exit("{$how}: {$r}\n");
                }
            }
            $n = club_tonight($uid, date('Y-m-d', $now));
            if ($n === null || $n['state'] !== 'done') {
                exit("{$how}: no night on " . date('Y-m-d', $now) . "\n");
            }
            $rail = $how === 'away' ? 0 : club_money($level, ($n['d']['sum']['cases'] - $n['d']['sum']['own']) * MCC_CLUB_CASE);
            $net += $n['net'] - $rail;
            $buzz += $n['buzz'];
            $moods[] = $n['buzz'];
            $well += $n['net'] > 0 ? 1 : 0;
        }
        sort($moods);
        printf("level %2d  %-4s  buzz %2d (%d to %d)  \$%s a night  %.1f units  in profit %d%%\n", $level, $how, $buzz / $nights, $moods[intdiv($nights, 10)], $moods[intdiv($nights * 9, 10)], number_format($net / $nights), $net / $nights / (phone_day($level) / 100), 100 * $well / $nights);
    }
}
foreach (['v4_clubs', 'v4_club_rooms', 'v4_club_nights', 'v4_club_weeks', 'v4_club_acts'] as $t) {
    $db->exec("DELETE FROM `{$t}` WHERE `userid` = ?", [$uid]);
}
$db->exec('DELETE FROM `v4_acts`');
