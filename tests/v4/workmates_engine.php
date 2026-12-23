<?php
/** What is behind a working life: everything that is written, a month of shifts, the story from end to end, the day, the way out, and players side by side. Run by tests/v4/workmates.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'StaffUi', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
include 'config.php';
require 'class/class_db_mysqli.php';
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $more = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $more === '' ? '' : "\n      " . substr((string)json_encode($more, JSON_INVALID_UTF8_SUBSTITUTE), 0, 900)) . "\n";
    $bad += $ok ? 0 : 1;
}
/** Everybody out of work, nothing remembered, and these in all five stats. */
function fresh(int $stat = 10): void
{
    global $db;
    foreach (['v4_career', 'v4_career_known', 'v4_career_life', 'v4_career_tale', 'v4_career_house', 'v4_career_record', 'v4_career_mates'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('UPDATE `users` SET `job` = 0, `jobrank` = 0, `jail` = 0, `hospital` = 0, `money` = 0 WHERE `userid` IN (2, 3, 4)');
    $db->run('UPDATE `userstats` SET `strength` = ?, `agility` = ?, `guard` = ?, `labour` = ?, `IQ` = ? WHERE `userid` IN (2, 3, 4)', array_fill(0, 5, $stat));
    $GLOBALS['mcc_career_perks'] = $GLOBALS['mcc_career_given'] = [];
}
/** Papers ready, and carried out. */
function retire(int $id): ?string
{
    global $db;
    $db->run('UPDATE `users` SET `level` = 85, `jail` = 0, `hospital` = 0 WHERE `userid` = ?', [$id]);
    $db->run('DELETE FROM `v4_families` WHERE `userid` = ?', [$id]);
    $db->run('DELETE FROM `v4_family_traits` WHERE `userid` = ?', [$id]);
    $db->run('DELETE FROM `v4_family_elders` WHERE `userid` = ?', [$id]);
    $papers = ['trait' => array_key_first(MCC_FAMILY_TRAITS), 'start' => [array_key_first(MCC_FAMILY_STARTS)], 'place' => 'x', 'wish' => array_key_first(MCC_FAMILY_WISHES), 'name' => '', 'words' => ''];
    $db->insert('v4_families', ['userid' => $id, 'name' => 'Test', 'crest' => 'x', 'founded' => 1, 'born' => 1, 'papers' => json_encode($papers), 'signed' => time() - MCC_FAMILY_COOL - 60]);
    family_forget($id);
    return family_retire($id, 1, html_entity_decode((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id]), ENT_QUOTES, 'ISO-8859-1'));
}
$put = fn (int $id, array $c) => $db->run('UPDATE `v4_career` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($c))) . ' WHERE `userid` = ?', [...array_values($c), $id]);
$life = function (int $id, array $c): void {
    $l = career_of($id)['life'];
    career_life_save(['folk' => ($c['folk'] ?? []) + $l['folk']] + $c + $l);
};
$shift = fn (array $what, array $more = []): string => json_encode($more + ['step' => 0, 'what' => $what, 'offer' => -1, 'sum' => 0, 'learned' => []]);
$jobs = array_column($db->all('SELECT * FROM `jobs`'), null, 'jNAME');
$yard = (int)$jobs['Harbour Yard']['jID'];
$day = career_day();

// ---- everything that is written: the form of it, the stats, the names
$stats = ['strength', 'agility', 'guard', 'labour', 'IQ'];
$roles = array_keys(MCC_CAREER_FOLK);
$wrong = [];
$plain = function (string $t, string $where, array $may = []) use (&$wrong, $roles): void {
    preg_match_all('/\{(\w*)\}/', $t, $m);
    if (array_diff($m[1], $roles, ['boss', 'firm'], $may) || trim($t) !== $t || strlen($t) < 2 || preg_match('/[^\x20-\x7e]|<|&\w+;|  /', $t)) {
        $wrong[] = "{$where}: {$t}";
    }
};
$scenes = function (array $all, string $where, array $may = [], bool $story = false) use (&$wrong, $plain, $stats, $roles): void {
    foreach ($all as $i => $h) {
        $plain($h[0], "{$where} {$i}", $story ? ['lead', 'who'] : $may);
        if (count($h[1]) !== 3 || (isset($h[2]) && $h[2] !== '' && !in_array($h[2], $roles, true))) {
            $wrong[] = "{$where} {$i}: three ways, and one of the five";
        }
        foreach ($h[1] as $w) {
            [$likes, $lean] = career_effects($w[4] ?? '');
            $left = trim(preg_replace('/([a-z]+[+-]\d+|@[abc])/', '', $w[4] ?? ''));
            if (!in_array($w[1], $stats, true) || $left !== '' || array_diff(array_keys($likes), $roles) || ($likes && max(array_map('abs', $likes)) > 12) || $story !== ($lean !== '')) {
                $wrong[] = "{$where} {$i}: {$w[0]}: " . ($w[4] ?? '');
            }
            foreach ([0, 2, 3] as $k) {
                $plain($w[$k], "{$where} {$i}", $may);
            }
        }
    }
};
$shared = career_shared();
$scenes($shared['first'], 'first');
$scenes($shared['folk'], 'folk');
$scenes($shared['mates'], 'mates', ['mate']);
foreach (['poach' => ['other', 'post'], 'poached' => [], 'left' => [], 'walked' => [], 'cold' => [], 'sacked' => [], 'beat' => [], 'lost' => []] as $k => $may) {
    array_map(fn (string $t) => $plain($t, $k, $may), $shared[$k]);
}
foreach (MCC_CAREER_TEMPERS as $t => $_) {
    array_map(fn (string $x) => $plain($x, "day {$t}"), [...$shared['day'][$t]['yes'], ...$shared['day'][$t]['no']]);
}
foreach (MCC_CAREER_LEFT as $how => $_) {
    array_map(fn (string $x) => $plain($x, "refs {$how}"), $shared['refs'][$how]);
}
$forks = [];
foreach (MCC_CAREERS as $t => $_) {
    $b = career_trade_book($t);
    $scenes([$b['first']], "{$t} first");
    $scenes($b['happens'], "{$t} happens");
    $scenes($b['story']['parts'], "{$t} story", [], true);
    $reach = array_fill_keys(['a', 'b', 'c'], 0);
    foreach ($b['story']['parts'] as $p) {
        foreach ($p[1] as $w) {
            foreach (str_split(career_effects($w[4])[1]) as $l) {
                $reach[$l]++;
            }
        }
    }
    foreach (['a', 'b', 'c'] as $k) {
        [$runs, $temper, $text, $line] = $b['story']['ends'][$k];
        $plain($text, "{$t} end");
        $plain($line, "{$t} line");
        $plain($b['story']['before'][$k], "{$t} before", ['who']);
        $plain($b['story']['lead'][$k], "{$t} lead");
        if (($runs !== '' && !in_array($runs, $roles, true)) || !isset(MCC_CAREER_TEMPERS[$temper]) || $reach[$k] < 4) {
            $wrong[] = "{$t} end {$k}";
        }
    }
    foreach (['a', 'b'] as $k) {
        $scenes($b['forks'][$k]['happens'], "{$t} fork {$k}");
        [$name, $kind, $n] = MCC_CAREER_FORKS[$t][$k];
        $forks[] = $name;
        if (!isset(MCC_BONUS_KINDS[$kind]) || $n < 1 || $n > 3 || count($b['forks'][$k]['happens']) < 4 || career_fork_text($t, $k) === '') {
            $wrong[] = "{$t} fork {$k}";
        }
    }
    if (count($b['happens']) < 20 || count($b['pieces']) !== 3 || count($b['story']['parts']) !== MCC_CAREER_TALE[2] || count($b['offers']) !== 2 || array_slice($b['happens'], 0, 5) !== career_book()[$t]['happens']) {
        $wrong[] = "{$t}: not enough of it";
    }
}
check(!$wrong && count(array_unique($forks)) === 18, 'everything is well formed: scenes, stories, two directions a trade, references', array_slice($wrong, 0, 6));
$people = [];
foreach ($jobs as $j) {
    foreach (career_cast($j) as $part => $p) {
        $people[] = $p['name'];
        $wrong = strlen($p['line']) < 20 || !in_array($part, $roles, true) ? [...$wrong, $p] : $wrong;
    }
}
check(!$wrong && count(array_unique($people)) === 60 && count(career_cast(['jNAME' => '<i>', 'jID' => 77])) === 5, 'five people at every firm, no two with one name, and a set for a firm that staff made', $wrong);

// ---- the first three shifts, then a month of days
fresh();
job_join(2, $yard);
$seen = [];
for ($i = 0; $i < 3; $i++) {
    $seen[] = career_start(2)['shift']['what'][0];
    career_act(2, 0, 0);
    career_act(2, 1, 0);
}
check($seen === ['f0', 'f1', 'f2'], 'somebody new is shown round first', $seen);
$seen = $twice = $parts = [];
$ended = null;
for ($d = 0; $d < 30; $d++) {
    $db->exec("UPDATE `v4_career` SET `shift_day` = 0, `shift` = ''");
    $what = career_start(2)['shift']['what'];
    foreach ($what as $k) {
        isset($seen[$k]) ? $twice[] = $k : $seen[$k] = 1;
        if (is_string($k) && $k[0] === 's') {
            $parts[$d] = $k;
        }
    }
    $scene = career_scene(career_of(2));
    if (preg_match('/[{}]/', $scene['text'] . implode('', array_merge(...array_map(fn (array $w): array => [$w['do'], $w['good'], $w['bad']], $scene['ways']))))) {
        $twice[] = $scene['text'];
    }
    career_act(2, 0, 0);
    $r = career_act(2, 1, 0);
    $ended = $r['end'] ?? $ended;
}
check(!$twice && count($seen) === 60, 'a month of shifts, and nothing in it twice', [$twice, count($seen)]);
check(array_values($parts) === ['s0', 's1', 's2', 's3', 's4', 's5', 's6', 's7'] && array_sum(array_map(fn (int $a, int $b): int => $b - $a === 3 ? 0 : 1, array_slice(array_keys($parts), 0, -1), array_slice(array_keys($parts), 1))) === 0, 'the story comes in order, one part every third shift', $parts);
$tale = career_of(2)['tale'];
$house = $db->row('SELECT * FROM `v4_career_house` WHERE `job` = ?', [$yard]);
check($ended !== null && $tale['ended'] === $ended['how'] && $house['how'] === $ended['how'] && (int)$house['userid'] === 2 && (int)$house['times'] === 1
    && (int)$db->value("SELECT COUNT(*) FROM `v4_wire` WHERE `userid` = 2 AND `text` LIKE 'has settled an old story at Harbour Yard%'") >= 1, 'it is settled once, the firm remembers by whom, and it is in the news', [$ended, $tale]);

// ---- who has the keys, and what the next one finds
foreach (['a' => ['Lorna Pike', 'strict'], 'b' => ['Nell Barrow', 'dry'], 'c' => ['Dov Sharkey', 'greedy']] as $k => [$name, $temper]) {
    $db->run('UPDATE `v4_career_tale` SET `ended` = ? WHERE `userid` = 2', [$k]);
    $head = career_head(career_of(2));
    $said[$k] = [$head['name'], $head['temper']] === [$name, $temper];
}
$db->exec("UPDATE `v4_career_house` SET `how` = 'b'");
job_join(3, $yard);
$life(3, ['shifts' => 5]);
$put(3, ['total' => 9, 'here' => 5]);
$first = career_start(3)['shift']['what'][1];
$t = career_of(3)['tale'];
$text = career_tale_text(career_of(3), 0, $t);
$who = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = 2');
check($said === ['a' => true, 'b' => true, 'c' => true] && $first === 's0' && $t['before'] === 'b' && (int)$t['b'] === 2 && str_contains($text, $who) && career_head(career_of(3))['name'] === 'Lorna Pike',
    'the end decides who has the keys, and the next one starts from how it was left', [$said, $first, $t, $text]);
check(!preg_match('/[{}]|  /', implode('', array_map(fn (int $i): string => career_tale_text(career_of(3), $i, ['who' => 'X', 'a' => 0, 'b' => 3, 'c' => 1, 'before' => 'c'] + $t), range(0, 7)))), 'no part of it shows a word that was never filled in');

// ---- what the five make of it
fresh();
job_join(2, $yard);
$up = $down = [];
for ($i = 0; $i < 60; $i++) {
    $life(2, ['folk' => MCC_CAREER_FOLK_START]);
    $put(2, ['shift' => $shift(['p0', 0])]);
    $r = career_act(2, 0, 2);                         // 'pal-6 old+4'
    $r['won'] ? $up[json_encode($r['likes'])] = 1 : $down[json_encode($r['likes'])] = 1;
}
check(array_keys($up) === ['{"pal":-6,"old":4}'] && array_keys($down) === ['{"pal":-6,"old":2}'] && career_of(2)['life']['folk']['pal'] === 49, 'an opinion moves by what was said, and half of a kindness when it does not come off', [$up, $down]);
$poor = function () use ($put, $shift): array {        // a shift that goes as badly as it can
    $put(2, ['shift' => $shift([0, 1], ['step' => 1, 'sum' => -9]), 'standing' => 50]);
    return career_act(2, 1, 0);
};
$life(2, ['folk' => ['pal' => 69], 'covered' => 0]);
$a = $poor();
$life(2, ['folk' => ['pal' => 70, 'kid' => 69], 'piece' => 1, 'quality' => 0]);
$b = $poor();
$c = $poor();
$life(2, ['folk' => ['kid' => 70], 'quality' => 0]);
$d = $poor();
$fair = MCC_CAREER_MARKS[1];
check($a['mark'] === 'A poor shift' && !$a['covered'] && $b['covered'] && $b['mark'] === $fair[0] && $b['standing'] === $fair[2] && $c['mark'] === 'A poor shift' && $b['grew'] === MCC_CAREER_PIECE[1] && $c['grew'] === MCC_CAREER_PIECE[-9] && $d['grew'] === $c['grew'] + 5,
    'a friend covers for you, once a week; and the kid helps', [$a, $b, $c, $d]);
$put(2, ['shift' => $shift([0, 1], ['step' => 2, 'offer' => 0]), 'standing' => 60]);
$life(2, ['folk' => ['thief' => 69]]);
$risk = career_scene(career_of(2))['risk'];
$life(2, ['folk' => ['thief' => 70]]);
check($risk - career_scene(career_of(2))['risk'] === 8, 'somebody who knows how it is done makes an offer safer');
$heat = heat_facts(2)['points'] ?? null;

// ---- the day
$ask = function (array $l, int $here = 4) use ($life, $put): array {
    $life(2, $l + ['folk' => MCC_CAREER_FOLK_START, 'piece' => 0, 'quality' => 0, 'good' => '', 'bad' => '']);
    $put(2, ['here' => $here, 'standing' => 40, 'asked' => 0, 'shift' => '']);
    unset($GLOBALS['mcc_career_given']);
    return career_next(career_of(2));
};
$db->exec('UPDATE `userstats` SET `strength` = 900, `labour` = 900, `IQ` = 90 WHERE `userid` = 2');
$none = $ask([])['ways']['record'];
$life(2, ['folk' => MCC_CAREER_FOLK_START]);
$rival = career_rival(career_of(2));
$best = $ask(['piece' => 1, 'quality' => 100])['ways']['record'] - $none;
$worst = $ask(['piece' => 1, 'quality' => 0])['ways']['record'] - $none;
$sore = $ask(['folk' => ['rival' => 30] + MCC_CAREER_FOLK_START]);
$hard = career_rival(career_of(2));
$ask(['folk' => ['rival' => 65] + MCC_CAREER_FOLK_START]);
$soft = career_rival(career_of(2));
check($best === MCC_CAREER_SHOWN[1] && $worst === MCC_CAREER_SHOWN[0] && $hard === $rival + 15 && $soft === $rival - 15, 'a piece of work counts for as much as the page says, against a rival who works harder for a grudge', [$best, $worst, $rival, $hard, $soft]);
check($ask(['good' => 'x', 'folk' => ['old' => 70] + MCC_CAREER_FOLK_START])['ways']['record'] - $none === 7 && $ask(['bad' => 'x'])['ways']['record'] - $none === -3, 'what is remembered counts, and so does a word from the oldest hand');
$post = (int)career_of(2)['c']['post'];
$ups = 0;
for ($i = 0; $i < 300; $i++) {
    $db->run('UPDATE `users` SET `jobrank` = ? WHERE `userid` = 2', [$post]);
    $put(2, ['post' => $post, 'perk' => 0]);
    $said = $ask(['piece' => 2, 'quality' => 100, 'good' => 'x', 'bad' => 'y'])['ways']['record'];
    $r = career_ask(2, 'record');
    $ups += $r['up'] ? 1 : 0;
    $l = career_of(2)['life'];
    if (($r['up'] && ((int)$l['piece'] !== 0 || $l['good'] !== '')) || (!$r['up'] && ((int)$l['quality'] !== 100 || $l['good'] !== 'x')) || $l['bad'] !== '' || preg_match('/[{}]/', $r['scene'])) {
        $wrong[] = $l;
    }
}
check(!$wrong && abs($ups / 3 - $said) < 11, "it was said to work {$said}% of the time and did " . round($ups / 3) . '%; a yes uses the piece up, a no does not', $wrong);

// ---- the two directions
fresh(9000);
job_join(2, $yard);
$early = career_fork(2, 'a');
$rungs = career_rungs($yard);
$db->run('UPDATE `users` SET `jobrank` = ? WHERE `userid` = 2', [(int)$rungs[2]['jrID']]);
$was = career_bonus(2, 'job_pay');
$got = [career_fork(2, 'z'), career_fork(2, 'a'), career_fork(2, 'b')];
check(is_string($early) && is_string($got[0]) && is_array($got[1]) && is_string($got[2]) && $was === 0 && career_bonus(2, 'job_pay') === 2 && career_bonus(2, 'jail_time') === 0 && career_bonus(2, 'fight_damage') === 2, 'one direction, from the middle rung, chosen once, and it lends what it says', $got);
$own = 0;
for ($i = 0; $i < 40; $i++) {
    $put(2, ['shift' => '', 'shift_day' => 0, 'told' => '', 'total' => 40, 'here' => 9]);
    foreach (career_start(2)['shift']['what'] as $k) {
        $own += is_string($k) && $k[0] === 'a' ? 1 : ($k === 'b0' ? 1000 : 0);
    }
}
check($own > 3 && $own < 60, 'and has shifts of its own', $own);

// ---- the ways out
$put(2, ['shift' => '']);
$life(2, ['shifts' => 6, 'good' => 'Catch it', 'since' => $day - 9]);
$put(2, ['standing' => 60, 'total' => 0]);
$bye = null;
$ok = job_quit(2, $bye);
$r = $db->row('SELECT * FROM `v4_career_record` WHERE `userid` = 2');
check($ok && $bye['how'] === 'well' && $r['how'] === 'well' && (int)$r['ref'] === 8 && $r['way'] === 'a' && (int)$r['at'] === 3 && (int)$r['of'] === 6 && (int)$r['shifts'] === 6 && str_contains($r['said'], 'catch it') && career_bonus(2, 'job_pay') === 0, 'leaving well is written down, with what they remember, and the direction goes', [$bye, $r]);
job_join(2, (int)$jobs['Evening Courier']['jID']);
check((int)career_of(2)['c']['standing'] === MCC_CAREER_START + 8 && career_of(2)['c']['way'] === '', 'a good reference is worth eight on the first day somewhere else');
job_quit(2, $bye);
check($bye['said'] === '' && (int)$db->value('SELECT COUNT(*) FROM `v4_career_record`') === 1, 'nobody writes about somebody who never did a shift');
$leaves = [];
foreach ([[6, 59], [3, 29], [2, 29], [5, 90]] as [$n, $s]) {
    $leaves[] = career_leaving(['life' => ['shifts' => $n], 'c' => ['standing' => $s]]);
}
check($leaves === ['plain', 'cold', 'plain', 'plain'], 'the page can say which it would be', $leaves);
job_join(2, $yard);
check(career_of(2)['life']['folk']['rival'] !== null && (int)career_of(2)['life']['shifts'] === 0 && (int)career_of(2)['life']['since'] === $day, 'back at a firm: the same people, a new count');
$life(2, ['shifts' => 4]);
for ($i = 0; $i < 200; $i++) {
    $put(2, ['shift' => $shift([0, 1], ['step' => 2, 'offer' => 'x0']), 'standing' => 5]);
    $r = career_offered(2, true);
    if ($r['how'] === 'sacked') {
        break;
    }
}
check($r['how'] === 'sacked' && $r['bye']['ref'] === -8 && (int)career_reference(2)['ref'] === -8, 'being sacked follows you');
$hot = heat_facts(2);
check(json_encode($hot) !== json_encode(['points' => $heat]) && (float)$db->value('SELECT COALESCE(MAX(`points`), 0) FROM `v4_heat` WHERE `userid` = 2') > 0, 'and the police have heard');

// ---- a card from another firm
fresh(400);
$db->exec('DELETE FROM `v4_heat` WHERE `userid` = 2');
job_join(2, $yard);
$db->run('UPDATE `users` SET `jobrank` = ? WHERE `userid` = 2', [(int)$rungs[2]['jrID']]);
career_of(2);
$bad_card = [];
$came = 0;
for ($i = 0; $i < 120; $i++) {
    $life(2, ['shifts' => 9, 'poach' => 0]);
    $put(2, ['standing' => 80, 'shift' => $shift([0, 1], ['step' => 1, 'sum' => 3])]);
    career_act(2, 1, 0);
    $s = career_scene(career_of(2));
    if ($s !== null) {
        $came++;
        if ($s['poach']['pay'] > 2400 * 1.1 || $s['poach']['job'] === $yard || !preg_match('/^[^{}]+$/', $s['text'])) {
            $bad_card[] = $s;
        }
    }
}
check($came >= 3 && $came < 50 && !$bad_card, 'now and then another firm asks, for a tenth more at the most', [$came, $bad_card]);
$rank = career_poacher(career_of(2));
$card = fn () => $put(2, ['standing' => 80, 'shift' => $shift([0, 1], ['step' => 2, 'poach' => $rank])]);
$card();
check(is_string(career_offered(2, true)) && is_string(career_poached(2, 'x')) && (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 2') > 0, 'a card is not an envelope');
$won = 0;
for ($i = 0; $i < 200; $i++) {
    $card();
    $r = career_poached(2, 'show');
    $won += $r['won'] ? 1 : 0;
    $wrong = (int)career_of(2)['c']['standing'] !== 80 + $r['by'] ? [$r] : $wrong;
}
check(!$wrong && abs($won / 2 - MCC_CAREER_POACH_SHOW[0]) < 13, 'showing it to the boss works as often as it says', [$won, $wrong]);
$card();
$r = career_poached(2, 'go');
$me = career_of(2);
check($r['how'] === 'go' && (int)$me['c']['post'] === $rank && (int)$me['c']['standing'] === 45 && career_reference(2)['how'] === 'poached' && (int)$me['life']['shifts'] === 0 && is_string(career_poached(2, 'go')), 'going: the other firm, their rung, a page in the book, once', $r);

// ---- players at the same firm
fresh(100);
foreach ([2, 3, 4] as $id) {
    job_join($id, $yard);
}
$cash = (int)$db->value('SELECT SUM(`money`) FROM `users`');
check(array_column(career_mates(career_of(2)), 'id') == [3, 4], 'they see each other');
check(career_for(2, 'word', 3) === null && career_for(2, 'word', 4) !== null && career_for(4, 'word', 3) === null && career_for(2, 'word', 2) !== null && career_for(2, 'hug', 3) !== null, 'one word a day each, and not for yourself');
$put(3, ['here' => 4, 'standing' => 50]);
$n = career_next(career_of(3));
$r = career_ask(3, 'record');
check(array_sum(array_column($n['counts'], 1)) === 2 * MCC_CAREER_WORD[0] && career_next(career_of(3))['counts'] === [], 'two words count, and are used when they ask', $n['counts']);
$db->exec('INSERT INTO `blacklist` (`bl_ADDER`, `bl_ADDED`, `bl_COMMENT`) VALUES (4, 2, "")');
check(array_column(career_mates(career_of(2)), 'id') == [3] && career_for(2, 'with', 4) !== null, 'somebody who has shut you out is not there');
$db->exec('DELETE FROM `blacklist` WHERE `bl_ADDER` = 4 AND `bl_ADDED` = 2');
$put(2, ['total' => 9, 'here' => 9, 'shift_day' => 0, 'standing' => 50]);
$put(3, ['standing' => 50]);
$ok = career_for(2, 'with', 3) === null;
$s = career_start(2)['shift'];
$text = career_scene(career_of(2))['text'];
$put(2, ['shift' => json_encode(['step' => 1, 'sum' => 3] + $s)]);
$r = career_act(2, 1, 0);
$one = [(int)career_of(3)['c']['standing'], $r['standing']];
career_beside(2, 3, career_of(2));
check($ok && ($s['mate'] ?? 0) === 3 && $s['what'][0][0] === 'm' && str_contains($text, (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = 3')) && $one[0] === 51 && $r['beside'] === 3 && (int)career_of(3)['c']['standing'] === 51,
    'a shift side by side: a point for each, once', [$ok, $s, $text, $one]);
check((int)$db->value('SELECT SUM(`money`) FROM `users`') - $cash === $r['pay'], 'and no money but the pay for the shift');

// ---- somebody from before any of this, and staff who deleted a colleague's firm half way
fresh(9000);
$db->run('UPDATE `users` SET `job` = ?, `jobrank` = ? WHERE `userid` = 2', [$yard, (int)$rungs[3]['jrID']]);
$me = career_of(2);
check((int)$me['c']['standing'] === 55 && $me['life']['folk'] === MCC_CAREER_FOLK_START && $me['tale'] === null && (int)$me['life']['since'] === 0 && !str_contains(career_record_page(2, $me), '1970'), 'somebody who was here before keeps their post, and starts level with everybody');

// ---- an heir has not got the job, and staff can put it all back
fresh(9000);
$pit = (int)$jobs['Slagworth Colliery']['jID'];
$top = career_rungs($pit);
$db->run('UPDATE `users` SET `job` = ?, `jobrank` = ? WHERE `userid` = 2', [$pit, (int)end($top)['jrID']]);
career_of(2);
$put(2, ['way' => 'a', 'standing' => 77]);
$life(2, ['shifts' => 9]);
$GLOBALS['mcc_career_perks'] = [];
$full = career_bonus(2, 'gym_gain');
$why = retire(2);
$c = $db->row('SELECT * FROM `v4_career` WHERE `userid` = 2');
check($why === null && $full === 5 && career_bonus(2, 'gym_gain') === 2 && (int)$c['job'] === 0 && $c['way'] === '' && (career_reference(2)['firm'] ?? '') === 'Slagworth Colliery', 'the heir has half of what the trade lent, as anybody who left it, and the old job is in the record', [$why, $full, career_bonus(2, 'gym_gain'), $c]);
$db->exec('UPDATE `userstats` SET `strength` = 9000, `labour` = 9000, `IQ` = 9000 WHERE `userid` = 2');
job_join(2, $yard);
$why = family_undo((int)$db->value('SELECT MAX(`id`) FROM `v4_family_elders` WHERE `userid` = 2'));
$c = career_of(2)['c'];
check($why === null && (int)$c['job'] === $pit && (int)$c['standing'] === 77 && $c['way'] === 'a' && career_bonus(2, 'gym_gain') === 5, 'put back, they are where they were at work', [$why, $c]);
// what a schema step does for those who retired before this
$db->exec('UPDATE `users` SET `job` = 0, `jobrank` = 0 WHERE `userid` = 2');
foreach (array_filter((require 'engine/schema/232-working-life.php'), fn (string $q): bool => str_starts_with($q, 'UPDATE')) as $q) {
    $db->exec($q);
}
$GLOBALS['mcc_career_perks'] = [];
check(career_bonus(2, 'gym_gain') === 2, 'and whoever retired before this was put right has half from now on');
foreach (['v4_families', 'v4_family_traits', 'v4_family_elders'] as $t) {
    $db->exec("DELETE FROM `{$t}` WHERE `userid` = 2");
}
fresh();
exit($bad ? 1 : 0);
