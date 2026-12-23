<?php
/**
 * LMCodes: the long con, played a great many times by three sorts of player:  php tools/dev/con_sim.php [how many]
 *
 * It uses the real scenes, answers and ends of engine/mods/Con*.php, with a database that remembers nothing, and prints dollars
 * and EXP a day beside an ordinary day at levels 5, 20 and 50. "A day" is with two on the go all the time, which is the most there can be.
 * The three: one who reads people and writes everything down; one who gets most of it; one who presses buttons.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$MCC_BOOT = 'public';
$_SERVER['SCRIPT_NAME'] = '/con_sim.php';
require dirname(__DIR__, 2) . '/engine/boot.php';
/** Thrown when con_finish() has settled the money and turns to what the city remembers, which is no part of this. */
final class Over extends Exception {}
final class NoDb
{
    public function row(string $s, array $p = []): ?array { return str_contains($s, 'FROM `users`') ? ['userid' => 1, 'username' => 'Sim', 'level' => $GLOBALS['level'], 'money' => 10 ** 12, 'bankmoney' => 0, 'energy' => 100, 'maxenergy' => 100, 'location' => 1, 'gang' => 0] : null; }
    public function value(string $s, array $p = [], mixed $d = null): mixed { return $d; }
    public function all(string $s, array $p = []): array { return []; }
    public function exec(string $s, array $p = []): int { return str_contains($s, 'v4_con_known') || str_contains($s, '`money` + ?') ? throw new Over() : 1; }
    public function insert(string $t, array $r): int { return 1; }
    public function transaction(callable $f): mixed { return $f($this); }
    public function attempt(callable $f): bool { return $f($this) !== false; }
    public function __call(string $n, array $a): mixed { return null; }
}
$real = $db;
$db = new NoDb();
$n = max(50, (int)($argv[1] ?? 1500));
/** chance to remember, to understand a clear tell; what they pay their actors; meetings before they start; ask to see the money if it smells */
$sorts = ['reads and writes' => [0.97, 0.88, 4], 'gets most of it' => [0.85, 0.5, 4], 'presses buttons' => [0.4, 0.0, 4]];
$sure = fn (float $p): bool => random_int(1, 1000) <= $p * 1000;
echo str_pad('', 20) . "   won  early   cold  burnt    of a day, each   a day   level 5   level 20    level 50   EXP a day, of a level\n";
foreach ($sorts as $name => [$mem, $wit, $meet]) {
    foreach ([0, 2] as $rank) {
    $ends = [];
    $got = $spent = $days = $heat = 0;
    for ($i = 0; $i < $n; $i++) {
        $level = 20;
        $marks = array_keys(con_book('marks'));
        $mark = $marks[random_int(0, 11)];
        $people = array_values(array_filter(con_personas(), fn (array $p): bool => $p['rank'] <= $rank));
        $as = $people[random_int(0, count($people) - 1)];
        $c = con_row(['id' => 1, 'userid' => 1, 'mark' => $mark, 'hat' => 0, 'persona' => $as['key'], 'state' => 'on', 'met' => 0, 'last_day' => '2026-01-01', 'days' => 1, 'prep_day' => '', 'trust' => MCC_CON_START[0], 'doubt' => MCC_CON_START[1], 'seq' => 0, 'play' => '', 'cuff' => '', 'spent' => 0, 'take' => 0, 'end' => '', 'ended' => 0, 'data' => '']);
        $c['data']['facts'] = $f = con_draw(con_mark($mark));
        $u = $db->row('FROM `users`');
        $day = ordinary_day($level);
        $think = [];
        $looked = [];
        // what they would answer to the thing in front of them
        $answer = function (array $now) use (&$c, &$think, &$looked, $f, $mem, $wit, $sure, $as): int {
            $any = random_int(0, count($now['ways']) - 1);
            $best = function (callable $score) use ($now, $any): int {
                $s = array_map($score, $now['ways']);
                return $s ? (int)array_search(max($s), $s, true) : $any;
            };
            switch ($now['k']) {
                case 'look':
                    if ($wit === 0.0) {
                        return $any;
                    }
                    $want = ['v', 'g', 'v', 'g', 'f', 't', 'h', 'f', 't', 'h'];
                    foreach ($want as $k => $w) {
                        if (($looked[$w] ?? 0) <= ($k < 2 ? 0 : 1)) {
                            $looked[$w] = ($looked[$w] ?? 0) + 1;
                            if ($sure($looked[$w] === 1 ? $wit / 2 : $wit)) {
                                $think[$w] = $f[$w];
                            }
                            return (int)array_search($w, MCC_CON_FACTS, true);
                        }
                    }
                    return $any;
                case 'lie':
                    return $wit === 0.0 ? $any : $best(fn (array $w): int => 2 * (int)in_array(MCC_CON_PLEASES[$think['v'] ?? ''] ?? '-', con_sounds($now['topic'], $w[1]), true) + (int)(array_intersect(con_sounds($now['topic'], $w[1]), $as['suits']) !== []) - 3 * (int)(array_intersect(con_sounds($now['topic'], $w[1]), $as['jars']) !== []));
                case 'recall':
                    return $sure($mem) ? $best(fn (array $w): int => (int)($w[1] === $c['data']['lies'][$now['topic']])) : ($wit > 0.5 ? count($now['ways']) - 1 : $any);
                case 'quote':
                    return $sure($mem) ? ($now['as'] === $c['data']['lies'][$now['topic']] ? 0 : 1) : ($wit > 0.5 ? 2 : $any);
                case 'event':
                    return $wit === 0.0 ? $any : $best(function (array $w): int {
                        $t = con_tags($w[1]);
                        return ($t['t'] ?? 0) - ($t['d'] ?? 0) + random_int(-4, 4);
                    });
                case 'lever':
                    return isset($think[$now['fact']]) ? $best(fn (array $w): int => (int)($w[1] === $think[$now['fact']])) : $any;
                case 'fault':
                    return $sure($wit) ? $best(fn (array $w): int => (int)($w[1] === 'right')) : $any;
                case 'double':
                    return $wit === 0.0 ? $any : ($c['doubt'] < 20 ? 0 : ($c['doubt'] < 40 ? 2 : 1));
                case 'act':
                    return $best(function (array $w) use ($think): int {
                        $t = con_tags($w[1]);
                        $has = fn (string $l): int => count(array_filter(explode(',', $l), fn (string $x): bool => $x !== '' && ($think[strtok($x, ':')] ?? '') === substr($x, 2)));
                        return 10 * $has($t['good'] ?? '') - 10 * $has($t['bad'] ?? '') + random_int(0, 3);
                    });
                case 'close':
                    return in_array($think['h'] ?? '', ['debt', 'con'], true) ? 2 : ($wit === 0.0 ? $any : ($c['data']['s']['pull'] < MCC_CON_ASK - 2 ? 3 : (isset($think['v']) && in_array($think['v'], ['wits', 'courage', 'rank'], true) && $c['doubt'] < 40 ? 1 : 0)));
                case 'after':
                    if ($wit === 0.0) {
                        return $any;
                    }
                    if ($c['doubt'] < 52) {
                        return 0;
                    }
                    return isset($think['h']) && $c['doubt'] >= 65 ? $best(fn (array $w): int => (int)($w[1] === 'h:' . $think['h'])) : ($now['ways'][1][1] === 'raid' ? 1 : 0);
            }
            return $any;
        };
        try {
        con_day($c);
        while ($c['state'] === 'on') {
            while ($c['data']['now'] !== null && $c['state'] === 'on') {
                $now = $c['data']['now'];
                con_reply($c, $u, $now, $now['ways'][$answer($now)]);
                if ($c['doubt'] >= MCC_CON_BLOWN) {
                    con_burn($c, $u);
                    break;
                }
                $c['data']['i']++;
                con_next($c);
            }
            if ($c['state'] !== 'on' || $c['days'] > 9 || ($c['days'] >= $meet && $c['trust'] >= MCC_CON_WARM + ($wit > 0.5 ? 14 : 0))) {
                break;
            }
            $c['days']++;
            $c['spent'] += con_sum(MCC_CON_MEET[1], $level);
            $c['doubt'] = max(0, $c['doubt'] - MCC_CON_NIGHT);
            con_day($c);
        }
        $c['days']++;
        if ($c['state'] === 'on') {
            $fit = array_filter(con_plays(), fn (array $p): bool => $p['rank'] <= $rank);
            uasort($fit, fn (array $a, array $b): int => $wit === 0.0 ? random_int(-1, 1) : (2 * (int)in_array($think['g'] ?? '', $b['g'], true) + 2 * (int)in_array($think['v'] ?? '', $b['v'], true) + (int)in_array($b['key'], $as['play'], true)) <=> (2 * (int)in_array($think['g'] ?? '', $a['g'], true) + 2 * (int)in_array($think['v'] ?? '', $a['v'], true) + (int)in_array($a['key'], $as['play'], true)));
            $c['play'] = (string)array_key_first($fit);
            $p = con_plays()[$c['play']];
            $c['spent'] += con_sum($p['cost'], $level) + ($wit > 0 ? con_sum(0.9, $level) : 0);
            $crew = [];
            $cast = con_cast();
            foreach ($p['parts'] as $r) {
                uasort($cast, fn (array $a, array $b): int => $wit > 0 ? $b[$r] - 6 * $b['cost'] <=> $a[$r] - 6 * $a['cost'] : random_int(-1, 1));
                $k = (string)array_key_first($cast);
                $crew[$r] = ['name' => $cast[$k]['name'], 'npc' => $k, 'q' => min(97, $cast[$k][$r] + ($wit > 0 ? MCC_CON_REHEARSED : 0)), 'id' => 0];
                $c['spent'] += con_sum($cast[$k]['cost'], $level);
                unset($cast[$k]);
            }
            if ($wit > 0) {
                $c['data']['prep'] = ['dress' => 1, 'rehearse' => 1] + (isset($think['t']) ? ['square' => 1] : []);
            }
            $pull = 6 + $c['trust'] * 0.3 + (in_array($f['v'], $p['v'], true) ? 7 : 0) + (in_array($f['g'], $p['g'], true) ? 9 : 0) + (in_array($c['play'], $as['play'], true) ? 5 : 0) + ($wit > 0 ? 8 : 0);
            $c['data']['s'] = ['pull' => (int)round($pull), 'mult' => 100, 'crew' => $crew, 'beats' => $p['beats'], 'at' => time(), 'got' => 0];
            $c['data']['i'] = 0;
            $c['state'] = 'sting';
            $c['doubt'] += MCC_CON_NERVES;
            $c['data']['now'] = con_scene($c);
            while ($c['state'] === 'sting') {
                $now = $c['data']['now'];
                if ($wit > 0.5 && $c['doubt'] > 74 && $c['data']['i'] > 1 && $now['k'] !== 'after') {
                    con_finish($c, $u, 'early', con_early($c, $level, $rank), '');
                    break;
                }
                con_act($c, $u, $now, $now['ways'][$answer($now)]);
                if ($c['state'] !== 'sting') {
                    break;
                }
                if ($c['doubt'] >= MCC_CON_BLOWN) {
                    con_burn($c, $u);
                    break;
                }
                $c['data']['i']++;
                $c['data']['now'] = con_scene($c);
            }
        }
        } catch (Over) {
        }
        $ends[$c['end']] = ($ends[$c['end']] ?? 0) + 1;
        $got += ($c['take'] * ($c['end'] === 'sent' ? 0.65 : 1) - $c['spent']) / $day;
        $xp[$i] = in_array($c['end'], ['never', 'clean', 'proud', 'sent'], true) ? MCC_CON_EXP * ($c['end'] === 'sent' ? 0.6 : 1) : 0;
        $days += $c['days'];
    }
    $won = (($ends['never'] ?? 0) + ($ends['clean'] ?? 0) + ($ends['proud'] ?? 0) + ($ends['sent'] ?? 0)) / $n;
    $a = $got / $days * MCC_CON_AT_ONCE;
    printf("%-20s %5.0f%% %5.0f%% %5.0f%% %5.0f%% %12.1f%% %12.1f%% %9s %10s %11s %8.2f%%\n", $name . ($rank ? ', known' : ''), $won * 100, ($ends['early'] ?? 0) * 100 / $n, ($ends['cold'] ?? 0) * 100 / $n, ($ends['blown'] ?? 0) * 100 / $n, $got / $n * 100, $a * 100, money_formatter(round($a * ordinary_day(5))), money_formatter(round($a * ordinary_day(20))), money_formatter(round($a * ordinary_day(50))), array_sum($xp) / $days * MCC_CON_AT_ONCE);
    arsort($ends);
    echo '   ' . implode(', ', array_map(fn ($k, $v): string => "{$k} " . round($v * 100 / $n) . '%', array_keys($ends), $ends)) . sprintf(". %.1f days each\n", $days / $n);
    }
}
echo "\nAn ordinary day (crimes and missions, engine/mods/Payday.php): " . implode(', ', array_map(fn (int $l): string => "level {$l} " . money_formatter(ordinary_day($l)), [5, 20, 50])) . "\n";
