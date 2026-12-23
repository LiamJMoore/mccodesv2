<?php
declare(strict_types=1);

/**
 * LMCodes: what criminal.php shows. Every kind of crime has a place, every crime has a drawing, and what happened to you
 * is shown happening there. The drawings are two sheets, images/places.svg and images/crimes.svg, made by
 * tools/dev/crime_art.py and fetched once; a page only says which to use, and in what light.
 *
 * crime_why() takes a chance apart: what the job starts at, what each of your figures adds, the city, the kit, and what
 * is lost to a limit. It uses the same steps as crime_chance(), so its lines always come to the figure on the dial.
 */
const MCC_CRIME_PLACES = [       // by the name of the group: the place, which part of it stands for it in the row of places, whether there is a roof over it, and what it is
    'Loose Change' => ['loose', 580, false, 'The square, with telephone boxes, a wishing well and a bus'], 'Light Fingers' => ['fingers', 290, true, 'A railway platform under an iron roof'],
    'Street Hustle' => ['hustle', 0, false, 'A street corner with a pawnbroker and a crate for a table'], 'After Hours' => ['hours', 400, false, 'A row of shops with the shutters down'],
    'Motor Trade' => ['motor', 340, false, 'A garage with its door up'], 'Paper' => ['paper', 560, true, 'A print works, with sheets drying on a line'],
    'Protection' => ['market', 0, false, 'A market street: a butcher, a barber, a fish stall'], 'Contraband' => ['quay', 560, false, 'The quay, a crane and a boat'],
    'High Society' => ['society', 330, true, 'A ballroom with a chandelier'], 'The Big Board' => ['board', 340, false, 'The bank on Vault Street'],
    'Salt Water' => ['salt', 560, false, 'A lighthouse and a wreck'], 'Higher Learning' => ['quad', 330, false, 'An old quadrangle'],
    'Heavy Industry' => ['foundry', 290, false, 'A foundry, and an engine in steam'], 'Taking the Cure' => ['cure', 330, false, 'The Grand, with its fountain'],
    'Affairs of State' => ['ministry', 330, false, 'The ministry behind its railings'], 'Navy Property' => ['dock', 500, false, 'A dry dock with a warship in it'],
    'Old Families' => ['manor', 320, false, 'A house at the end of a drive'], 'Off the Map' => ['nowhere', 330, false, 'A platform on no line, and a door on its own'],
];
/** Where a group staff have made is drawn, by its trade. */
const MCC_CRIME_PLACE_OF = ['touch' => 'Light Fingers', 'talk' => 'Street Hustle', 'locks' => 'After Hours', 'wheels' => 'Motor Trade', 'pen' => 'Paper', 'muscle' => 'Protection', 'sea' => 'Contraband', 'odd' => 'Loose Change'];
/** The drawing of each crime. One that is not here is drawn as its trade. */
const MCC_CRIME_ART = [
    'Check the telephone boxes' => 'phonebox', 'Empty the wishing well' => 'well', 'Short change the bus conductor' => 'bus', 'Pick a pocket on the platform' => 'pocket', 'Lift a coat from the cafe' => 'coat', 'Swap a suitcase at the station' => 'cases',
    'Run a shell game' => 'shells', 'Sell a watch that stops on Tuesday' => 'watch', 'Fix a card table' => 'aces', 'Crack the newsagents till' => 'till', 'Strip a parked van' => 'van', 'Empty the gas meters' => 'meter', 'Burgle a dentist' => 'tooth',
    'Hotwire a saloon' => 'saloon', 'Move a stolen limousine' => 'limo', 'Borrow the brewery wagon' => 'wagon', 'Hijack a cigarette lorry' => 'lorry', 'Print theatre tickets' => 'tickets', 'Forge a run of union cards' => 'unioncard',
    'Pass a cheque at a good bank' => 'cheque', 'Print a run of ration books' => 'ration', 'Explain insurance to a butcher' => 'ham', 'Collect from the fish market' => 'fish', 'Reopen a barber shop under new management' => 'barber',
    'Burn a ledger and not the building' => 'ledger', 'Land crates on the mudflats' => 'mud', 'Move penicillin off the books' => 'penicillin', 'Bring a parrot through customs' => 'parrot', 'Run guns under the oysters' => 'oysters',
    'Clear the cloakroom at an auction' => 'cloakroom', 'Blackmail a councillor' => 'councillor', 'Judge a flower show' => 'flower', 'Lift the Contessa pearls' => 'pearls', 'Rob the hospital train' => 'redcross', 'Stop the mail train' => 'mailsack',
    'Walk off with the boxing purse' => 'glove', 'Empty the casino cage' => 'cage', 'Move a statue' => 'statue', 'Take the night deposit at Vault Street' => 'chute', 'Crack the opera safe during the aria' => 'opera', 'Elect a mayor' => 'ballot',
    'Wreck a ship that is insured' => 'wreck', 'Sell a lighthouse' => 'lighthouse', 'Raise the strongbox off the reef' => 'strongbox', 'Sit a final exam for somebody else' => 'exam', 'Borrow a book that is chained down' => 'chained',
    'Sell the anatomy school a skeleton' => 'skull', 'Rob the final of the chess congress' => 'knight', 'Strip a foundry over the holiday' => 'ladle', 'Uncouple the payroll engine' => 'engine', 'Sell a mine with nothing in it' => 'mine',
    'Prescribe rest to a duke' => 'duke', 'Empty the safes at the Grand' => 'fob', 'Substitute a racehorse' => 'horse', 'Read the minister his own mail' => 'steam', 'Lose an important file' => 'cabinet', 'Rig a railway bond' => 'bond',
    'Swap the exhibits at a state museum' => 'exhibit', 'Sell a submarine twice' => 'submarine', 'Divert a convoy' => 'convoy', 'Launch the flagship early' => 'flagship', 'Fix a duel' => 'duel', 'Forge a family tree' => 'tree',
    'Rob the masked ball' => 'mask', 'Marry into three dynasties' => 'rings', 'Board a train that does not run' => 'ghost', 'Copy a key that nobody admits to' => 'oddkey', 'Empty the reserve vault at Carrow' => 'vault',
    'Start a war and call it off' => 'war', 'Steal your own past' => 'past', 'Search the sofa' => 'sofa', 'Pick a pocket' => 'pocket',
];
const MCC_CRIME_TIERS = [10, 30, 60, 100];        // levels of a trade at which its place changes: a better coat, and a lookout, a car (or, indoors, more to carry), a partner, and a star in the pavement
const MCC_CRIME_FAIR = 50;                        // a crime you are likelier than not to lose is only called the best when nothing better can be done
const MCC_CRIME_SHADE = ['day' => 0, 'dawn' => 14, 'dusk' => 20, 'night' => 36, 'deep' => 46];      // how dark it is, in percent

/** The place of a group: a line of MCC_CRIME_PLACES. */
function crime_place(string $group, string $trade): array
{
    return MCC_CRIME_PLACES[$group] ?? MCC_CRIME_PLACES[MCC_CRIME_PLACE_OF[$trade] ?? 'Loose Change'];
}

function crime_use(string $what, string $file = 'places', string $more = ''): string
{
    static $at = [];
    $at[$file] ??= ui_file("images/{$file}.svg");
    return "<use href='{$at[$file]}#{$what}'{$more}/>";
}

/** The small drawing of a crime. */
function crime_picture(string $name, string $trade): string
{
    return "<svg class='pic' viewBox='0 0 64 64' aria-hidden='true'>" . crime_use(MCC_CRIME_ART[$name] ?? "t-{$trade}", 'crimes') . '</svg>';
}

/** The light the places are seen in, once for the page: ['style' => their colours, 'falls' => what falls, 'shade', 'lit', 'orb', 'phase']. No query. */
function crime_light(int $city): array
{
    $w = weather_at(max(1, $city));
    $phase = art_hour();
    $sky = art_sky($phase, $w['key']);
    $as = $w['as'];
    return ['style' => "--a:{$sky[0]};--b:{$sky[1]};--c:{$sky[2]};--f:{$sky[3]};--n:{$sky[4]};--l:{$sky[5]}", 'falls' => ['rain' => 'rain', 'storm' => 'rain', 'snow' => 'snow', 'fog' => 'fog'][$as] ?? '', 'shade' => MCC_CRIME_SHADE[$phase] / 100,
        'lit' => $phase === 'day' ? (weather_dark(max(1, $city)) ? 0.85 : 0.28) : ($phase === 'dawn' ? 0.7 : 1), 'orb' => "<circle cx='590' cy='56' r='" . ($phase === 'day' ? 22 : 17) . "' fill='{$sky[7]}' opacity='" . round((MCC_ART_WEATHER[$w['key']][4] ?? 100) / 100, 2) . "'/>", 'phase' => $phase];
}

/** How far somebody has come in a trade, as its place shows it: 0 to 4. */
function crime_tier(int $level): int
{
    return count(array_filter(MCC_CRIME_TIERS, fn (int $l): bool => $level >= $l));
}

/** A place, small, for the row of them. */
function crime_corner(array $place, array $light): string
{
    return "<svg viewBox='{$place[1]} 124 300 150' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>" . crime_use('sky') . crime_use($place[0]) . ($light['shade'] > 0 ? "<path d='M0 0h960v320H0z' fill='#07090F' opacity='{$light['shade']}'/>" : '') . crime_use($place[0] . '-l', 'places', " opacity='{$light['lit']}'") . '</svg>';
}

/**
 * A place with you in it. $did is what has just happened: win, slip (nothing came of it), drop, seen, hurt (three near things), jail, 'cell'
 * for somebody still sitting there, 'walk' for just setting off, or ''. $them: what stands in the road, from street_figure().
 */
function crime_scene(array $place, array $light, int $tier, string $did = '', string $them = ''): string
{
    $g = fn (int $x, int $y, string $what, string $motion = '', string $turn = ''): string => "<g transform='translate({$x} {$y}){$turn}'>" . ($motion !== '' ? "<g class='{$motion}'>" . crime_use($what) . '</g>' : crime_use($what)) . '</g>';
    $falls = $light['falls'] !== '' ? crime_use($light['falls']) : '';
    $o = crime_use('sky') . $light['orb'] . crime_use($place[0] === 'nowhere' || $place[0] === 'salt' ? 'hills' : 'town') . ($place[2] ? $falls : '') . crime_use($place[0])
        . ($light['shade'] > 0 ? "<path d='M0 0h960v320H0z' fill='#07090F' opacity='{$light['shade']}'/>" : '') . crime_use($place[0] . '-l', 'places', " opacity='{$light['lit']}'");
    $o .= ($tier >= 2 ? ($place[2] ? $g(700, 300, 'loot') : $g(748, 314, 'ride')) : '') . ($tier >= 4 ? $g(300, 306, 'star', '', ' scale(1.7 .62)') : '') . ($tier >= 3 ? $g(196, 300, 'mate') : '') . ($tier >= 1 ? $g(232, 288, 'lookout') : '');
    $o .= match ($did) {
        'win' => $g(436, 298, 'dust', 'a-dust') . $g(392, 262, 'notes', 'a-notes') . "<g transform='translate(486 298)'><g class='a-run'>" . crime_use("run{$tier}") . "<g transform='translate(43 -34)'>" . crime_use('bag') . '</g></g></g>',
        'drop' => $g(352, 300, 'notes', 'a-notes') . $g(338, 300, 'bag', 'a-bag') . $g(436, 298, 'dust', 'a-dust') . $g(486, 298, "run{$tier}", 'a-run'),
        'seen' => $g(436, 298, 'dust', 'a-dust') . $g(486, 298, "run{$tier}", 'a-run') . $g(338, 290, 'witness', 'a-turn', ' scale(-1 1)'),
        'hurt' => $g(410, 298, 'fence') . "<g transform='translate(500 300)'><g class='a-fall'>" . crime_use("down{$tier}") . '</g></g>' . $g(470, 292, 'whoops', 'a-pop'),
        'slip' => "<g transform='translate(400 300)'><g class='a-fall'>" . crime_use("down{$tier}") . '</g></g>' . $g(340, 292, 'whoops', 'a-pop') . $g(300, 302, 'hat', 'a-hat'),
        'jail' => $g(400, 298, "hands{$tier}") . $g(338, 300, 'cop', 'a-cop1', ' scale(-1 1)') . $g(462, 300, 'cop', 'a-cop2') . "<g class='a-cell'>" . crime_use('cell') . '</g>',
        'cell' => $g(400, 298, "you{$tier}") . crime_use('cell'),
        default => "<g transform='translate(380 298)'><g class='you" . ($did === 'walk' ? ' a-walk' : '') . "'>" . crime_use("you{$tier}") . '</g></g>',
    };
    $o .= $them !== '' && $them !== 'nobody' ? "<g transform='translate(520 " . (in_array($them, ['door', 'window'], true) ? 270 : 296) . ")'><g class='them'>" . street_figure($them) . '</g></g>' : '';
    $says = $place[3] . (['win' => '. You are away with it', 'drop' => '. You run, and the bag stays behind', 'seen' => '. You run, and somebody points', 'hurt' => '. You come over the fence badly', 'slip' => '. You are flat on your back',
        'jail' => '. Two constables have you', 'cell' => ', through bars'][$did] ?? '');
    return "<svg class='haunt' viewBox='0 0 960 320' preserveAspectRatio='xMidYMax slice' role='img' aria-label='" . e($says) . "'>{$o}" . ($place[2] ? '' : $falls) . '</svg>';
}

/** What to draw for what crime_commit() or caper_choose() returned. */
function crime_did(array $r): string
{
    if (isset($r['end'])) {
        return ['win' => 'win', 'leave' => 'win', 'run' => 'slip', 'jail' => 'jail'][$r['end']] ?? '';
    }
    return match ($r['result'] ?? '') { 'win' => 'win', 'jail' => 'jail', 'fail' => $r['part'] !== '' ? $r['part'] : 'slip', default => '' };
}

// ---- why a chance is what it is

/** The sum inside min(95, ...), and the 95: [sum, limit]; [the sum, null] for any other. */
function crime_limit(string $formula): array
{
    if (!preg_match('/^\s*min\(\s*(\d+)\s*,(.*)\)\s*$/is', $formula, $m)) {
        return [$formula, null];
    }
    $depth = 0;
    foreach (str_split($m[2]) as $ch) {
        $depth += $ch === '(' ? 1 : ($ch === ')' ? -1 : 0);
        if ($depth < 0 || ($depth === 0 && $ch === ',')) {
            return [$formula, null];
        }
    }
    return [$m[2], (int)$m[1]];
}

/**
 * The chance of one press, taken apart: ['chance' => as crime_odds() gives it, 'about', 'lines' => [[what, points], ...]]. The points are whole and come
 * to the chance exactly: each line is the difference it makes to the sum so far, rounded down as the sum itself is. $parts is bonus_parts() of
 * crime_success and $points caper_points(). Throws FormulaError as crime_chance() does.
 */
function crime_why(array $c, array $who, string $trade, array $parts, array $points, int $done): array
{
    $formula = (string)$c['crimePERCFORM'];
    $bonus = max(MCC_BONUS_FLOOR, min(MCC_BONUS_KINDS['crime_success'], array_sum(array_column($parts, 2))));
    $extra = crime_extra(0, $bonus, $done, 0)['chance'];
    $odds = crime_odds($formula, $who, $extra, array_sum($points));
    $sum = 0.0;                     // the sum so far, and after each line
    $steps = [];
    $add = function (string $what, float $to) use (&$sum, &$steps): void {
        $steps[] = [$what, $to];
        $sum = $to;
    };
    if ($odds['about']) {           // a sum with luck in it is a different one every time: all that can be said is the average
        $add('The job and you, on average', $odds['chance'] - $extra - array_sum($points));
    } else {
        $have = ['LEVEL' => $who['level'], 'CRIMEXP' => $who['crimexp'], 'EXP' => $who['exp'], 'WILL' => $who['will'], 'IQ' => $who['IQ']];
        $say = ['LEVEL' => "Level {$who['level']}", 'CRIMEXP' => 'Practice at crime', 'EXP' => 'Experience', 'WILL' => 'Will, ' . number_format((float)$who['will']) . ' left', 'IQ' => 'IQ'];
        [$inner, $limit] = crime_limit($formula);
        $full = formula_value($formula, $have);
        try {
            $now = array_fill_keys(array_keys($have), 0);
            $add('The job itself', formula_value($inner, $now));
            foreach ($have as $k => $v) {
                if (preg_match("/\\b{$k}\\b/i", $inner) === 1) {
                    $now[$k] = $v;
                    $add($say[$k], formula_value($inner, $now));
                }
            }
            $add("This job is never better than {$limit}%", $full);
        } catch (FormulaError) {    // it cannot be worked out for nobody: say it in one line
            $steps = [];
            $add('The job and you', $full);
        }
    }
    foreach ($parts as [$from, , $n]) {
        $add($from, $sum + $n);
    }
    $add('Help of that kind stops there', $sum - array_sum(array_column($parts, 2)) + $bonus);
    $rank = crime_rank($done) * MCC_MASTERY_CHANCE;
    $add('Rank in this crime: ' . strtolower(crime_rank_name(crime_rank($done))), $sum + $rank);
    $add('Help of that kind stops there', $sum - $bonus - $rank + $extra);
    $t = MCC_CAPER_TRADES[$trade];
    $before = $sum;
    foreach ($points as $k => $n) {
        $add(['stats' => ucfirst($t['lead']) . ' and ' . $t['and'], 'skill' => 'Skill at ' . lcfirst($t['name']), 'kit' => $t['kit'][0], 'hour' => $t['hour'] === 'dark' ? 'After dark' : 'Broad daylight', 'town' => 'A city with ' . $t['why'], 'set' => 'All three finds', 'mark' => 'Since the last time'][$k], $sum + $n);
    }
    $all = array_sum($points);
    if (!$odds['about']) {
        $add('A trade lifts nothing past ' . MCC_CAPER_TOP . '%', $all !== 0 && $before < MCC_CAPER_TOP ? min(MCC_CAPER_TOP, $before + $all) : $before);
    }
    if ($sum < 0 || $sum > 100) {
        $add($sum > 100 ? 'More than certain' : 'It cannot be worse than this', (float)$odds['chance']);
    }
    $lines = [];
    $was = 0;
    foreach ($steps as [$what, $to]) {
        $n = abs($to - $sum) < 0.00001 ? $odds['chance'] : (int)floor(round($to, 6));         // the end of it is the chance itself, whatever the last decimal does
        if (!$lines || $n !== $was) {
            $lines[] = [$what, $n - $was];
        }
        $was = $n;
    }
    return ['chance' => $odds['chance'], 'about' => $odds['about'], 'lines' => $lines];
}

/** What would make this chance better, and by how much: [[what, points], ...], the four that would do most. Each is worked out with the real sum, so a limit is counted. */
function crime_lifts(array $c, array $who, string $trade, array $row, int $extra, array $points, int $done, int $chance): array
{
    $t = MCC_CAPER_TRADES[$trade];
    $sum = array_sum($points);
    $would = fn (int $more, array $as = [], int $rank = 0): int => crime_chance((string)$c['crimePERCFORM'], $as + $who, min(MCC_BONUS_KINDS['crime_success'], $extra + $rank), $sum + $more) - $chance;
    $level = caper_level((int)($row['skill'][$trade] ?? 0));
    $m = crime_mastery($done);
    $out = [];
    if ($points['kit'] === 0) {
        $out[] = [lcfirst($t['kit'][0]), $would(MCC_CAPER_KIT['points'])];
    }
    if ($t['lead'] !== '') {
        if ($points['hour'] === 0) {
            $out[] = [$t['hour'] === 'dark' ? 'after dark' : 'by daylight', $would(MCC_CAPER_HOUR)];
        }
        if ($points['town'] === 0) {
            $out[] = ['in a city with ' . $t['why'], $would(MCC_CAPER_TOWN)];
        }
        $out[] = ["twice the {$t['lead']}", $would(caper_stats($trade, [$t['lead'] => 2 * (float)$who[$t['lead']]] + $who) - $points['stats'])];
    }
    if ((float)$who['will'] < (float)$who['maxwill']) {
        $out[] = ['a full bar of will', $would(0, ['will' => $who['maxwill']])];
    }
    if ($m['next'] !== null) {
        $out[] = [number_format($m['next'] - $done) . ' more clean ones', $would(0, [], MCC_MASTERY_CHANCE)];
    }
    if ($level < MCC_CAPER_TOP_SKILL) {
        $out[] = [lcfirst($t['name']) . ' at level ' . (intdiv($level, MCC_CAPER_SKILL) + 1) * MCC_CAPER_SKILL, $would(1)];
    }
    $out = array_filter($out, fn (array $x): bool => $x[1] > 0);
    usort($out, fn (array $a, array $b): int => $b[1] <=> $a[1]);
    return array_slice($out, 0, 4);
}

/** crime_why() and crime_lifts() as they are read: a small ledger, each line drawn where it falls between nought and a hundred. */
function crime_why_html(array $why, array $lifts, string $pays): string
{
    $o = '';
    $at = 0;
    foreach ($why['lines'] as $i => [$what, $n]) {
        $to = $at + $n;
        $a = max(0, min(100, min($at, $to)));
        $o .= '<div' . ($n < 0 ? " class='down'" : '') . '><dt>' . e($what) . "</dt><dd style='--a:{$a};--w:" . (max(0, min(100, max($at, $to))) - $a) . "'>" . ($i === 0 ? ($n < 0 ? '&minus;' : '') . abs($n) : caper_signed($n)) . '</dd></div>';
        $at = $to;
    }
    return "<dl>{$o}<div class='sum'><dt>Your chance" . ($why['about'] ? ', about' : '') . "</dt><dd style='--a:0;--w:{$why['chance']}'>{$why['chance']}%</dd></div></dl>"
        . ($lifts ? "<p>Would help: " . implode(', ', array_map(fn (array $x): string => e($x[0]) . " <b>+{$x[1]}</b>", $lifts)) . '.</p>' : '') . $pays;
}

/** Where the money of a crime comes from, in a line. $parts is bonus_parts() of crime_pay. */
function crime_pay_says(array $c, array $parts, int $done, int $streak, int $hours, int $pay): string
{
    if ((int)$c['crimeSUCCESSMUNY'] <= 0) {
        return '';
    }
    $rank = crime_rank($done) * MCC_MASTERY_PAY;
    $run = min($streak, MCC_STREAK_MAX) * MCC_STREAK_PAY;
    $all = [...array_map(fn (array $p): array => [$p[0], $p[2]], $parts), ['its hours', $hours], ['rank', $rank], ['streak', $run]];
    $sum = array_sum(array_column($all, 1));
    $all[] = ['the limit', $pay - $sum];
    $all = array_filter($all, fn (array $x): bool => $x[1] !== 0);
    return '<p>Pays ' . money_formatter((int)$c['crimeSUCCESSMUNY']) . ($all ? '. On top: ' . implode(', ', array_map(fn (array $x): string => e($x[0]) . ' <b>' . caper_signed($x[1]) . '%</b>', $all)) : ' to anybody') . '.</p>';
}

// ---- picking the next one

/** What a try at a crime brings in for each brave, on average, in cash: to compare, not to show. */
function crime_worth(int $chance, int $money, int $brave): float
{
    return $money * ($chance + caper_near($chance) * array_sum(MCC_CAPER_KEEP) / 300) / 100 / max(1, $brave);
}

/** The best to do now, of [['id', 'chance', 'money', 'brave', 'can'], ...]: the most for each brave among those likelier than not to come off. Null when none can be done. */
function crime_best(array $rows): ?array
{
    $can = array_filter($rows, fn (array $r): bool => $r['can'] && $r['chance'] > 0);
    $fair = array_filter($can, fn (array $r): bool => $r['chance'] >= MCC_CRIME_FAIR) ?: $can;
    usort($fair, fn (array $a, array $b): int => crime_worth($b['chance'], $b['money'], $b['brave']) <=> crime_worth($a['chance'], $a['money'], $a['brave']) ?: $a['id'] <=> $b['id']);
    return $fair[0] ?? null;
}

/** Roughly how many minutes until there is $need brave (the bar fills by a tenth and a half every five minutes), or 0 when it never will. */
function crime_wait(int $need, int $brave, int $max): int
{
    return $need > $max ? 0 : 5 * (int)ceil(($need - $brave) / max(1, $max / 10 + 0.5));
}
