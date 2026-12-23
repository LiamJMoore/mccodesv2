<?php
/**
 * The people a company hires, away from any page: what they can be worth, that every matter runs to its end by every road, and that nothing happens where
 * nobody was hired by name. Run by tests/v4/staffers.py. With --hands=<kind> [--n=4] [--day=N] it prints that many people as JSON instead, for the tests to put into a company.
 */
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
if (!function_exists('money_formatter')) {
    function money_formatter(int|float|string $n, string $s = '$'): string
    {
        return $s . number_format((float)$n);
    }
}
$opt = getopt('', ['hands:', 'n:', 'day:']);
if (isset($opt['hands'])) {
    $day = (int)($opt['day'] ?? firm_today());
    $out = [];
    $posts = [];
    foreach (firm_places($opt['hands'], 6) as $post => $n) {
        $posts = array_merge($posts, array_fill(0, $n, $post));
    }
    for ($i = 1; $i <= (int)($opt['n'] ?? 4); $i++) {
        $out[] = ['id' => 9000 + $i, 'd' => $day - 40] + hand_new($i * 7919, $opt['hands'], $day - 40, $posts[($i - 1) % count($posts)]);
    }
    echo json_encode($out);
    exit;
}
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
function works(string $kind, int $hands, int $day): array
{
    $f = ['id' => 7, 'kind' => $kind, 'name' => 'The Works', 'size' => 2, 'wa' => 0, 'wb' => 0, 'price' => 100, 'ads' => 0, 'upkeep' => 1, 'train' => 0, 'cover' => 0, 'wash' => 0, 'rough' => 0, 'rep' => 400, 'cond' => 700, 'morale' => 50, 'heat' => 0, 'stars' => 5, 'pull' => 100, 'state' => 'open', 'till' => 900000, 'tended' => $day, 'st' => firm_state_new($kind, 2) + ['oil' => 1]];
    $posts = array_keys(firm_places($kind, 2));
    for ($i = 1; $i <= $hands; $i++) {
        $f['st']['hands'][] = ['id' => $i, 'd' => $day - 60] + hand_new($i * 104729, $kind, $day - 60, $posts[$i % count($posts)]);
    }
    return $f;
}

$most = 0;
$least = 1;
$odd = [];
$kinds = array_keys(MCC_FIRMS);
for ($i = 1; $i <= 4000; $i++) {
    $h = hand_new($i * 31337, $kinds[$i % count($kinds)], 20000);
    if ($h != hand_new($i * 31337, $kinds[$i % count($kinds)], 20000) || $h['g'] > 100 || $h['x'] === $h['h'] || $h['w'] < 1) {
        $odd[] = $h;
    }
    $top = ['k' => (float)$h['g'], 'm' => 100, 'e' => 0] + $h;
    $most = max($most, hand_quality($top, true));
    $least = min($least, hand_quality(['e' => 100, 'm' => 0] + $h));
}
check(!$odd, 'the same number is always the same person, and nobody is impossible', $odd[0] ?? '');
check($most <= MCC_HAND_BEST && $most < 0.78 && firm_quality(0, 100, 0, 0, false) >= 0.78 && $least > 0.5, 'the best of them, happy and well led, is worth less than the least of players', [$most, $least]);

$f = works('garage', 0, 20000);
$again = $f;
$notes = [];
firm_hands_night($f, [], 20001, $notes);
check($f === $again && !$notes && !firm_thread_start($f, 20001), 'where nobody was hired by name, nothing of this happens');
$f = works('garage', 4, 20000);
$again = $f;
firm_hands_night($f, [], 20000 + MCC_HAND_LEFT_ALONE, $notes);
check($f === $again && !$notes, 'and when the owner has not looked in for a week, everybody waits');

$full = array_map(fn (int $n): int => $n, firm_places('garage', 2));
$none = works('garage', 0, 20000);
$one = works('garage', 4, 20000);
$q = [['q' => 0.9, 'post' => 'mechanic']];
check(firm_hands_bill($one, $full) === array_sum(array_map(fn (array $h): int => intdiv($h['w'], 2), firm_hands($one))), 'when players hold every place, whoever is left is learning, on half pay');
check(abs(firm_crew(['st' => ['hands' => []] + $none['st']] + $none, $q) - firm_crew($none, $q)) < 1e-9, 'an empty list is the same as none');
check(count(firm_words('threads')['word']) >= 20 && count(firm_words()['past']) >= 45 && count(firm_words()['heard']) >= 80, 'there is plenty to say');

// every matter, by every road, with an owner who answers and with one who does not
$ended = [];
$stuck = [];
$strange = [];
$roads = [];
mt_srand(5);
foreach (array_keys(MCC_THREADS) as $key) {
    for ($run = 0; $run < 240; $run++) {
        $f = works($kinds[$run % count($kinds)], 3 + $run % 5, 20000);
        foreach ($f['st']['hands'] as $i => &$h) {
            [$h['k'], $h['g'], $h['m'], $h['x'], $h['h']] = [60.0, 90, [20.0, 50.0, 85.0][$run % 3], 'moan', $i % 2 ? 'moan' : array_keys(MCC_HAND_HABITS)[$run % 8]];
            $h['x'] = $h['h'] === 'moan' ? 'drink' : 'moan';
        }
        unset($h);
        $f['st']['next'] = $key;
        $day = 20000;
        if (!firm_thread_start($f, $day)) {
            continue;
        }
        $answers = $run % 4 > 0;
        $count = count(firm_hands($f));
        for ($n = 0; $n < 25 && !empty($f['st']['thread']); $n++) {
            $day++;
            $f['tended'] = $day;
            $v = firm_thread_view($f);
            foreach (array_merge([$v['title'], $v['text'], $v['note'], $v['quiet']], array_column($v['picks'], 'say'), array_column($v['log'], 1)) as $text) {
                if (preg_match('/[{}]|\$f|Array/', $text)) {
                    $strange[] = $text;
                }
            }
            if ($answers && $v['picks']) {
                $new = array_filter($v['picks'], fn ($p) => !isset($roads["{$f['st']['thread']['key']}:{$p}"]), ARRAY_FILTER_USE_KEY);
                $pick = array_rand($new ?: $v['picks']);                      // one that has not been tried yet, while there is one
                $list = $v['picks'][$pick]['who'] ?? null;
                $now = $f['st']['thread']['key'];
                $say = firm_thread_do($f, (string)$pick, $list ? (int)array_rand($list) : 0, $day);
                $roads["{$now}:{$pick}"] = true;
                if ($say === null || $say === '' || preg_match('/[{}]|Array/', $say)) {
                    $strange[] = [$key, $pick, $say];
                }
                if (!empty($f['st']['thread']['done']) && isset($f['st']['thread']) && firm_thread_do($f, 'ask', 1, $day) !== null) {
                    $strange[] = "{$key}: asked twice in a day";
                }
            }
            firm_event_turn($f, $day, $notes);
            if ($f['till'] < 0 || $f['morale'] < 0 || $f['morale'] > 100) {
                $strange[] = [$key, 'till', $f['till']];
            }
        }
        if (!empty($f['st']['thread']) && $f['st']['thread']['day'] < 20003) {
            $stuck[] = [$key, $f['st']['thread']];
        }
        $ended[$key] = ($ended[$key] ?? 0) + 1;
        if (count(firm_hands($f)) < $count - 3) {
            $strange[] = [$key, 'lost', $count, count(firm_hands($f))];
        }
    }
}
check(count($ended) === count(MCC_THREADS) && !$stuck, 'every kind of matter can start, and every one ends, answered or not', [$ended, $stuck[0] ?? '']);
check(!$strange, 'every answer says what came of it, with everybody\'s name filled in', array_slice($strange, 0, 4));
check(count($roads) >= 42 && isset($roads['caught:keep'], $roads['strike:settle'], $roads['strike:heavy'], $roads['strike:scab']), count($roads) . ' different answers were tried, on strikes and thieves too', array_keys($roads));
foreach ($notes as $n) {
    if (preg_match('/[{}]|Array/', $n)) {
        check(false, 'a line in the diary has a hole in it', $n);
    }
}

// the truth in a theft: what everybody says, against who did it
$lies = $n = 0;
for ($run = 0; $run < 300; $run++) {
    $f = works('brewery', 5, 20000);
    $f['st']['next'] = 'theft';
    firm_thread_start($f, 20000);
    $thief = $f['st']['thread']['thief'];
    $by = firm_hands($f)[$run % 5];
    $say = firm_thread_do($f, 'ask', $by['id'], 20001);
    if ($by['id'] === $thief || $by['f'] === $thief) {
        continue;
    }
    $n++;
    $name = $thief ? firm_hand($f, $thief)['n'] : '';
    $lies += ($name !== '' && str_contains($say, $name) && !str_contains($say, 'Everybody') && !str_contains($say, 'new shoes')) ? 1 : 0;
}
check($n > 100 && $lies === 0, 'nobody but the thief and a friend of theirs covers for a thief', [$n, $lies]);

$lines = [];
$twice = 0;
$f = works('club', 5, 20000);
for ($d = 20001; $d < 20060; $d++) {
    $f['tended'] = $d;
    $f['st']['thread'] = null;
    firm_hands_night($f, [], $d, $notes);
    foreach ($f['st']['heard'] ?? [] as $line) {
        $twice += isset($lines[$line]) && $d - $lines[$line] < 7 ? 1 : 0;
        $lines[$line] = $d;
    }
}
check($twice === 0 && count($lines) > 40, 'nothing that is heard about the place is heard twice in a week', [$twice, count($lines)]);
exit($bad ? 1 : 0);
