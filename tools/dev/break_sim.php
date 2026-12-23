<?php
/**
 * LMCodes: what breaking into houses comes to, by playing it:  php tools/dev/break_sim.php [nights]
 *
 * Plays engine/mods/EstateBreak.php as it is, without a database, for three sorts of burglar. The careful one looks first, takes
 * the way in with the best odds, and leaves the vault before the house wakes. The hasty one takes the front door and stays.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Art', 'mods/Payday', 'mods/Motors', 'mods/Estate', 'mods/EstateBreak'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$_CONFIG = ['code' => 'sim'];
$nights = max(200, (int)($argv[1] ?? 4000));
$me = ['userid' => 1, 'level' => 30, 'maxenergy' => 100, 'strength' => 100, 'agility' => 160, 'guard' => 80, 'labour' => 90, 'IQ' => 70];
$pay = fn (int $p): bool => true;
$night = function (array $def, int $level, bool $careful) use ($me, $pay): array {
    $x = ['level' => $level, 'def' => $def, 'grade' => 0, 'stage' => 'case', 'seen' => [], 'looked' => [], 'alert' => 0, 'traces' => 8, 'way' => '', 'tried' => [], 'events' => [], 'dial' => 0, 'mins' => 0, 'hurt' => [], 'kept' => 100, 'log' => []];
    foreach ($careful ? array_keys(MCC_BREAK_LOOKS) : [] as $look) {
        break_look($x, $me, $look, $pay);
    }
    while (!isset($x['end'])) {
        switch ($x['stage']) {
            case 'case': case 'way':
                $odds = [];
                foreach (array_diff(array_keys(MCC_BREAK_WAYS), $x['tried']) as $way) {
                    $odds[$way] = $careful ? break_way_odds($x, $me, $way) : 1;
                }
                arsort($odds);
                $careful && $x['stage'] === 'way' && $x['alert'] > 60 ? break_vault($x, $me, 'go', $pay) : break_in($x, $me, (string)array_key_first($odds), $pay);
                break;
            case 'event':
                $quick = break_event_odds($x, $me, $x['events'][0], 'quick');
                $deal = break_event_odds($x, $me, $x['events'][0], 'deal');
                break_event($x, $me, $careful ? ($x['alert'] < 25 ? 'wait' : ($deal > $quick && $x['events'][0] !== 'guard' ? 'deal' : 'quick')) : 'quick', $pay);
                break;
            case 'vault':
                break_vault($x, $me, $careful && $x['alert'] + break_minute($x) >= 97 ? 'go' : 'turn', $pay);
                break;
            default:
                break_run($x, $me, $x['mins'] < 1 ? 'drop' : ($careful ? 'half' : 'bag'), $pay);
        }
    }
    return [$x['end'], $x['end'] === 'done' ? break_part($x) : 0, $x['traces']];
};
$none = ['locks' => 0, 'alarm' => 0, 'camera' => 0, 'dog' => 0, 'lights' => 0, 'panic' => 0, 'door' => 0, 'vault' => 2, 'guards' => []];
$guard = fn (int $g): array => [['id' => 1, 'name' => 'G', 'grade' => $g]];
$houses = ['A vault and nothing else' => $none, 'First grade of everything' => ['locks' => 1, 'alarm' => 1, 'camera' => 1, 'dog' => 1, 'lights' => 1] + $none, 'Second' => ['locks' => 2, 'alarm' => 2, 'camera' => 2, 'dog' => 2, 'lights' => 2, 'vault' => 3] + $none,
    'Second, and a guard' => ['locks' => 2, 'alarm' => 2, 'camera' => 2, 'dog' => 2, 'lights' => 2, 'vault' => 3, 'guards' => $guard(3)] + $none, 'Third, and the best guard' => ['locks' => 3, 'alarm' => 3, 'camera' => 3, 'dog' => 3, 'lights' => 3, 'vault' => 4, 'guards' => $guard(5)] + $none];
printf("%-28s%-9s%8s%8s%8s%8s%9s%8s\n", 'House', 'Burglar', 'paid', 'nothing', 'jail', 'part', 'mean', 'named');
$show = function (string $name, string $who, array $r): float {
    $n = count($r);
    $paid = array_filter($r, fn (array $a): bool => $a[1] > 0);
    $mean = array_sum(array_column($r, 1)) / $n;
    printf("%-28s%-9s%7.0f%%%7.0f%%%7.0f%%%7.0f%%%8.0f%%%7.0f%%\n", $name, $who, count($paid) * 100 / $n, 100 - (count($paid) + count(array_filter($r, fn (array $a): bool => $a[0] === 'jail'))) * 100 / $n,
        count(array_filter($r, fn (array $a): bool => $a[0] === 'jail')) * 100 / $n, $paid ? array_sum(array_column($paid, 1)) / count($paid) : 0, $mean, count(array_filter($r, fn (array $a): bool => $a[2] >= MCC_BREAK_NAME - 51)) * 100 / $n);
    return $mean;
};
foreach ($houses as $name => $def) {
    foreach (['careful' => true, 'hasty' => false] as $who => $careful) {
        $show($name, $who, array_map(fn (): array => $night($def, 30, $careful), range(1, $nights)));
    }
}
foreach (['careful' => true, 'hasty' => false] as $who => $careful) {
    $best = 0;
    foreach (['easy', 'middling', 'hard'] as $g => $word) {
        $r = [];
        for ($i = 0; $i < $nights; $i++) {
            $r[] = $night(break_city($i, 30, 'sim')[$g]['def'], 30, $careful);
        }
        $best = max($best, $show("The city's own, {$word}", $who, $r) * MCC_BREAK_CITY[$g] / 100);
    }
    printf("  the best of them, every %d hours: %.1f%% of an ordinary day\n", MCC_BREAK_REST / 3600, $best * 86400 / MCC_BREAK_REST);
}
echo "\"named\" is how often the owner can get a name out of it with all three questions, with ordinary luck.\n";
