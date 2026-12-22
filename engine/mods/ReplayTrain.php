<?php
declare(strict_types=1);

/**
 * LMCodes: films of the Night Mail (engine/mods/Rail.php): a robbery, or a defence, as it looked from the road. The train is the railway's
 * own drawing (RailArt.php), once on its way and once standing where it was stopped; js/page/replay-train.js goes from one to the other.
 *
 * WHAT IS IN ONE. Only the public account of it, the lines rail_story() gives, and what the company says once the train is in: so there
 * is no film before that, because somebody else may still be waiting further up the line. A band nobody has named stays "Persons unknown" in
 * the guards' films, and whoever led it is a stand-in in their own people's, whatever they allow elsewhere ('mask').
 */

/** Words of ours, or a name out of the database, as a film holds them. */
function replay_utf(string $s): string
{
    return mb_convert_encoding(html_entity_decode($s, ENT_QUOTES, 'ISO-8859-1'), 'UTF-8', 'ISO-8859-1');
}

/** The railway's drawing without what only a page of ours can show: its sky in three flat bands, and no words. */
function replay_train_art(array $o): string
{
    [$top, $mid, $low] = art_sky($o['phase'], $o['weather']);
    $s = (string)preg_replace(["/^<svg[^>]*>/", '~</svg>$~', '~<defs>.*?</defs>~s', "~<text [^>]*class='rl-name[^>]*>[^<]*</text>~"], '', rail_scene_art($o));
    $s = str_replace("<path d='M0 0h" . MCC_RAIL_W . 'v' . MCC_RAIL_H . "H0z' fill='url(#rlS)'/>", "<path d='M0 0h1500v400H0z' fill='{$top}'/><path d='M0 104h1500v296H0z' fill='" . art_mix($top, $mid, 55) . "'/><path d='M0 158h1500v242H0z' fill='{$mid}'/><path d='M0 206h1500v194H0z' fill='{$low}'/>", $s);
    return str_replace("<g transform='translate(24 6)'>", "<g class='back' transform='translate(24 6)'>", $s);
}

function replay_stage_train(array $film): string
{
    $s = $film['show'];
    $o = $s['art'];
    $lamp = art_sky($o['phase'], $o['weather'])[5];
    $see = 3;
    foreach ($s['shots'] as [, $c]) {
        $see = $c > 0 ? $c : $see;                             // the picture: whichever carriage it happened in last
    }
    $x = max(300, min(1200, rail_car_x($see) + 105));
    $out = '';
    foreach (array_keys(MCC_RAIL_CARS) as $c) {
        $car = rail_car_art($c, ['men' => null, 'open' => 0, 'lit' => 0], ['strong' => $o['strong']], $lamp);
        $out .= "<g data-out='{$c}' opacity='0'>" . ($o['cut'] && $c > 3 ? "<g class='back' transform='translate(24 6)'>{$car}</g>" : $car) . '</g>';
    }
    $men = fn (int $n, int $x, int $y, int $step, float $size): string => $n < 1 ? '' : implode('', array_map(fn (int $i): string => rail_man_art($x + $i * $step, $y, 'g', '#0B0B0D', '#E6DEC6', $size), range(0, $n - 1)));
    $gang = '';
    for ($i = 0; $i < $s['gang']; $i++) {
        $gang .= "<g data-m='{$i}' transform='translate(" . ($i * 34 - 17 * ($s['gang'] - 1)) . ' ' . ($i % 2 * 7) . ")'>" . rail_man_art(0, 0, 'r', '#0B0B0D', '#F2CF6B', 1.25) . '</g>';
    }
    $bag = "<path d='M-13 10q-4-17 7-22l-4-7h20l-4 7q11 5 7 22z' fill='#C9A95A' stroke='#17130C' stroke-width='2'/>";
    $crate = "<path d='M-17 -13h34v24h-34z' fill='#C9A95A' stroke='#17130C' stroke-width='2'/><path d='M-17 -1h34M0 -13v24' stroke='#5A4210' stroke-width='2.500'/>";
    $law = "<path d='M-6 0L-250 96H-90z' fill='#F6E7B0' opacity='.2'/><path d='M34 0L-150 104H30z' fill='#F6E7B0' opacity='.2'/><circle r='9' fill='#FFF3C4'/><circle cx='34' cy='0' r='9' fill='#FFF3C4'/>";
    return "<g class='cam' transform='translate(600 315) scale(2) translate(-{$x} -243)'><g class='run'>" . replay_train_art(['mode' => 'run'] + $o) . "</g><g class='halt'>" . str_replace("<g class='rl-train'>", "<g class='law' transform='translate(1120 168)' opacity='0'>{$law}</g><g class='rl-train'>", replay_train_art(['mode' => 'stop'] + $o))
        . "<g class='foot'>" . $men($s['foot'], 300, 212, 18, .85) . "</g><g class='roof'>" . $men($s['roof'], 930, 182, 34, 1.0) . "</g>{$out}"
        . "<g class='lamps' opacity='0'>" . implode('', array_map(fn (int $i): string => "<circle data-l='{$i}' cx='" . (500 + $i * 300) . "' cy='224' r='8' fill='#FFF3C4' stroke='#E3B53A' stroke-width='3'/>", [0, 1, 2]))
        . "</g><g class='law2' opacity='0'>{$law}</g><g class='bags'>" . implode('', array_map(fn (int $i): string => "<g data-b='{$i}' opacity='0'>" . ($s['cargo'] === 'wages' ? $bag : $crate) . '</g>', [0, 1, 2]))
        . "</g></g><g class='gang' transform='translate({$x} 374)'>{$gang}<g class='held' opacity='0'>" . rail_man_art(-19 * $s['gang'] - 20, 0, 'g', '#0B0B0D', '#E6DEC6', 1.25) . rail_man_art(19 * $s['gang'] + 14, 0, 'g', '#0B0B0D', '#E6DEC6', 1.25)
        . "</g></g><g class='hit' transform='translate({$x} 226)'" . ($s['loud'] ? '' : " opacity='0'") . '>' . replay_burst(0, 0, 24) . "</g><path class='haze' d='M0 0h1500v400H0z' fill='#6A665E' opacity='0'/></g>";
}

replay_offer('train', [
    'name' => 'A robbery of the Night Mail',
    'take' => function (int $userid, int $ref): array|string {
        global $db;
        $no = 'There is no film of that. It has to be a train you were on, on one side or the other.';
        $n = (int)$db->value("SELECT `train` FROM `v4_rail_bands` WHERE `id` = ? AND `state` = 'done'", [$ref], 0);
        $t = $n > 0 ? rail_trains([$n])[$n] : null;
        $b = $t['bands'][$ref] ?? null;
        $guard = isset($t['guards'][$userid]);
        if ($b === null || (!$guard && ($b['crew'][$userid]['there'] ?? 0) !== 1)) {
            return $no;
        }
        if (!$t['done']) {
            return 'Not until the train is in. Somebody else may be waiting for it.';
        }
        $run = $b['run'];
        // who: whoever makes it first, then the head of each side that is not them. The rest are a number, as they are in the paper
        $people = [['u' => $userid]];
        $add = function (array $p) use (&$people): string {
            $people[] = $p;
            return '{' . (count($people) - 1) . '}';
        };
        $others = fn (int $n): string => $n < 1 ? '' : ' and ' . ($n === 1 ? 'one other' : "{$n} others");
        $on = array_filter($b['crew'], fn (array $c): bool => $c['there'] === 1);
        if ($guard) {
            $chief = '{0}' . $others(count($t['guards']) - 1);
            $band = $b['leader'] === 0 ? $add(['name' => replay_utf(ucfirst($b['name']))]) : ($b['named'] ? $add(['u' => $b['leader']]) . $others(count($on) - 1) : $add(['name' => 'Persons unknown']));
        } else {
            $chief = $t['player'] > 0 ? $add(['u' => $t['player']]) . $others(count($t['guards']) - 1) : $add(['name' => replay_utf(rail_words()['captains'][$t['captain']][0])]);
            $lead = $b['leader'] !== $userid && isset($on[$b['leader']]) ? $add(['u' => $b['leader']] + ($b['named'] ? [] : ['mask' => 1])) : '';
            $band = $lead === '' ? '{0}' . $others(count($on) - 1) : (count($on) === 2 ? "{0} and {$lead}" : "{0}, {$lead}" . $others(count($on) - 2));
        }
        $many = $b['leader'] === 0 || count($on) > 1 || ($guard && !$b['named']);
        $name = replay_utf(rail_name($t));
        $spot = replay_utf($t['spots'][$b['place']]['name']);
        $shots = [['on', 0, ucfirst($name) . '. ' . $t['what'] . '.', ''], ['on', 0, "{$chief} " . ($t['player'] > 0 && count($t['guards']) > 1 ? 'are' : 'is') . ' there to see that it arrives.', ''],
            ['wait', 0, "{$band} " . ($many ? 'are' : 'is') . ($b['plan']['how'] === 'inside' ? ' in third class, with a ticket.' : " in the dark at {$spot}."), '']];
        $loud = false;
        foreach ($run['log'] as $l) {
            if (($l['p'] ?? '') === '') {
                continue;
            }
            $c = !str_starts_with($l['w'], 'stop_') && isset(MCC_RAIL_CARS[$l['c']]) && stripos($l['p'], MCC_RAIL_CARS[$l['c']]) !== false ? (int)$l['c'] : 0;      // only where the line itself says so
            if ($c === 0 && in_array($l['p'], array_column($shots, 2), true)) {
                continue;                                      // the same boots along the same corridor
            }
            $loud = $loud || in_array($l['w'], ['shots', 'blast', 'beat', 'draw', 'held', 'tangle', 'stormed'], true);
            $shots[] = [$l['w'], $c, $l['p'], in_array($l['w'], ['caught', 'driven', 'late'], true) ? 'big' : (in_array($l['w'], ['shots', 'blast', 'sighted', 'smelt', 'dogs', 'wired', 'noise', 'looked'], true) ? 'bad' : '')];
        }
        $home = (int)($b['result']['home'] ?? 0);
        $to = replay_utf(rail_cities()[$t['to']] ?? 'the city');
        $end = match (true) {
            $run['over'] === 'caught' => ['over', 'The train goes on. They do not.', 'Caught'],
            $home >= 90 => ['gone', "Somebody in {$to} opens a door, and there is nothing behind it.", 'All of it'],
            $home > 0 => ['gone', "{$home}% of what it carried never saw {$to}.", "{$home}% of it"],
            default => ['gone', 'They went home with nothing.', 'Beaten off'],
        };
        $shots[] = [$end[0], 0, $end[1], 'big'];
        $post = $run['post'];
        return ['people' => $people, 'where' => ucfirst($name) . ', ' . $spot, 'at' => $b['starts'], 'quiet' => !$guard && !$b['named'] ? 'Nobody has your name for this one. A film with your name in it would tell them.' : '',
            'data' => ['art' => ['phase' => art_phase($b['starts']), 'weather' => $run['fog'] ? 'fog' : '', 'place' => $b['place'], 'city' => $t['from'], 'strong' => (int)$run['strong'], 'cut' => $b['plan']['how'] === 'points'],
                'cargo' => $t['cargo'], 'real' => (int)$run['real'], 'gang' => max(1, min(5, (int)$run['hands'] + (int)$run['lost'])), 'foot' => (int)($post['e'] ?? 0), 'roof' => (int)($post['r'] ?? 0), 'loud' => $loud, 'shots' => $shots, 'end' => $end[2]],
            'titles' => $guard ? array_values(array_filter(["{0} guards {$name}", $home === 0 ? 'Not on this train' : '', "What happened at {$spot}"])) : array_values(array_filter(["{0} and {$name}", "What happened at {$spot}", $home >= 90 ? 'Nothing left but the smell' : ($home === 0 ? 'The wrong train' : '')]))];
    },
    'recent' => function (int $userid): array {
        global $db;
        return array_map(fn (array $r): array => [(int)$r['id'], ucfirst(rail_name(rail_times((int)$r['train']))) . ($r['side'] === 'g' ? ', which you guarded' : ', which you stopped'), (int)$r['ended']], $db->all("SELECT `b`.`id`, `b`.`train`, `b`.`ended`, `c`.`side` FROM `v4_rail_crew` AS `c`
            INNER JOIN `v4_rail_trains` AS `t` ON `t`.`n` = `c`.`train` AND `t`.`state` = 'done' INNER JOIN `v4_rail_bands` AS `b` ON `b`.`train` = `c`.`train` AND `b`.`state` = 'done' AND (`c`.`side` = 'g' OR `b`.`id` = `c`.`band`)
            WHERE `c`.`userid` = ? AND `c`.`there` = 1 ORDER BY `c`.`train` DESC, `b`.`id` DESC LIMIT 5", [$userid]));
    },
    'stage' => 'replay_stage_train', 'poster' => [1, 0, -86], 'script' => 'js/page/replay-train.js',
    'tale' => fn (array $film): array => array_column($film['show']['shots'], 2),
]);
