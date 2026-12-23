<?php
declare(strict_types=1);

/**
 * LMCodes: the train robbery itself, minute by minute. Nothing here touches the database: a robbery is one array ($s), and
 * rail_minute() moves it on by a minute, given what the robbers do and what the guards are told.
 *
 * Both sides choose at the same time, and neither is told what the other chose until the minute is over. The dice are one
 * point either way in a fight (rail_fight); everything else comes from where people are standing.
 *
 * THE TRAIN has five carriages behind the engine. The guards have men in some of them, perhaps on the roof and the footplate.
 * The cargo is in one of them (real). One has an armoured lock (strong), which anybody can see from the platform. One is the
 * one the company lets people believe in (story): a scout who is misled is misled towards it.
 *
 * THE ROBBERS are so many hands, all together, in one carriage (at). The clock is the minutes until the law comes. While
 * nobody has raised the alarm there is plenty of it; the alarm brings it down to MCC_RAIL_ALARM.
 *
 * A side that is not there is played by its standing orders: rail_think_robber() and rail_think_guard(). The company's own
 * captains and the residents' gangs are played by the same two functions, and know no more than a player in their place would.
 */
const MCC_RAIL_CARS = [1 => 'the mail van', 'third class', 'the dining car', 'the goods wagon', 'the brake van'];
const MCC_RAIL_ALARM = [4, 3];                       // minutes left once the alarm is up; and with a telegraph on board
const MCC_RAIL_LOCK = [1, 3];                        // minutes to open an ordinary compartment, and the armoured one
const MCC_RAIL_SMOKE = [6, 8];                       // in the tunnel, a hand goes down in each of these minutes
/** name, minutes until the law comes, what is good about it, what is not. */
const MCC_RAIL_PLACES = [
    'junction' => ['the junction', 8, 'A road beside the line, so gold goes straight on a truck. The points can cut the train in two.', 'Guards can run along the ballast: they cross two carriages in a minute.'],
    'bridge' => ['the bridge', 9, 'Nobody can walk beside the train, and the law is a long way off.', 'You can only get on and off at the two ends, unless you have a ladder. One man on the roof sees everything.'],
    'tunnel' => ['the tunnel', 9, 'No telegraph wire and nobody on the roof. The alarm brings nobody, unless the guards have their own set.', 'The smoke. After five minutes your people start to fall down.'],
    'water' => ['the water stop', 7, 'It has to stop there. Nobody is surprised when it does.', 'It is nearer to town than anywhere else, and the guards expect to be careful there.'],
];
/** name, where it can be done, what it means. */
const MCC_RAIL_HOWS = [
    'points' => ['Change the points', ['junction', 'water'], 'The goods wagon and the brake van roll off by themselves. For three minutes nobody can cross between them and the rest. Getting at the points costs you a minute.'],
    'flag' => ['Swing a red lamp', ['junction', 'bridge', 'tunnel'], 'The driver stops for it. A guard on the footplate would know better, and give the alarm.'],
    'inside' => ['Buy tickets', ['junction', 'bridge', 'tunnel', 'water'], 'You are in third class already, and somebody pulls the cord. One of your hands stays with the cars. Dogs would know you.'],
    'wait' => ['Let it stop', ['water'], 'You are behind the coal when it comes in for water. A guard in the carriage you pick, or on the footplate, will see you.'],
];
const MCC_RAIL_KIT = [
    'uniforms' => ['Company uniforms', 'Until the alarm, one or two guards in a carriage let you by, and can be put to sleep without a sound. Nobody sees you climb aboard.'],
    'powder' => ['Blasting powder', 'Any lock, in one minute. The whole valley hears it, and it does no good to a painting, or to a prisoner.'],
    'torch' => ['A cutting torch', 'Locks take a minute less, and nobody next door hears a thing.'],
    'ladder' => ['Hooks and a ladder', 'Go over the roof, two carriages at a time. Climb on and off anywhere, on the bridge too.'],
    'truck' => ['A truck', 'Gold comes off twice as fast. If you are chased, less of anything is lost on the road.'],
];
const MCC_RAIL_WARES = [
    'tele' => ['A telegraph set', 'The alarm brings the law a minute sooner, and works in the tunnel.'],
    'dogs' => ['Two dogs', 'Anybody riding in third class with a gun under a coat is found at once.'],
    'wire' => ['A bell wire', 'Every compartment is wired. The first one to be forced gives the alarm, whatever they force it with.'],
    'chains' => ['Chained doors', 'It takes them a minute to cut through from each carriage to the next.'],
    'spare' => ['Two more men', 'Six is what the company sends. This makes it eight.'],
];
/** What the guards do by themselves once the alarm is up. */
const MCC_RAIL_ALARMS = ['gather' => 'Everybody to the cargo', 'bluff' => 'Everybody to the carriage in the story, as if it were there', 'meet' => 'Straight at them, wherever they were last seen', 'steam' => 'Get the train moving again'];
/** What the robbers do by themselves. */
const MCC_RAIL_STYLES = ['quiet' => 'Listen at doors first, and open things softly', 'quick' => 'Straight to it, and never mind the noise'];

// ---------------------------------------------------------------- setting one up

/**
 * The moment the train stops. $g: the guards' plan (rail_plan_fit). $b: the robbers': place, how, door, kit, aims, style, spare.
 * $with: cargo, left (percent still aboard), hands, down (guards lost to somebody else further up the line), fog.
 */
function rail_run(array $g, array $b, array $with): array
{
    $men = $g['men'];
    for ($i = 0; $i < $with['down']; $i++) {
        arsort($men);
        $most = array_key_first($men);
        $men[$most] = max(0, $men[$most] - 1);
    }
    $s = ['beat' => 0, 'clock' => MCC_RAIL_PLACES[$b['place']][1] - ($b['how'] === 'points' ? 1 : 0), 'alarm' => 0, 'at' => $b['how'] === 'inside' ? 2 : $b['door'], 'hands' => $with['hands'] - ($b['how'] === 'inside' ? 1 : 0),
        'bag' => 0, 'spoilt' => 0, 'cars' => [], 'roof' => $men['r'], 'engine' => $men['e'], 'real' => $g['real'], 'strong' => $g['strong'], 'story' => $g['story'], 'cargo' => $with['cargo'], 'left' => $with['left'],
        'place' => $b['place'], 'how' => $b['how'], 'rk' => $b['kit'], 'gk' => $g['kit'], 'fog' => $with['fog'] ? 1 : 0, 'cut' => $b['how'] === 'points' ? 3 : 0, 'chains' => [], 'taken' => [], 'post' => $men, 'know' => [], 'heard' => [], 'seen' => 0,
        'over' => '', 'steam' => 0, 'down' => 0, 'lost' => 0, 'loud' => 0, 'log' => [], 'moves' => []];
    for ($c = 1; $c <= 5; $c++) {
        $s['cars'][$c] = ['men' => $men[$c], 'lock' => MCC_RAIL_LOCK[$c === $g['strong'] ? 1 : 0], 'open' => 0];
    }
    rail_say($s, 'stop_' . $b['how'], $s['at']);
    $masked = in_array('uniforms', $s['rk'], true);
    $watch = $s['place'] === 'tunnel' || $s['fog'] ? 0 : $s['roof'];
    if ($b['how'] === 'flag' && $s['engine'] > 0) {
        rail_alarm($s, 'smelt');
    } elseif ($b['how'] === 'inside' && in_array('dogs', $s['gk'], true)) {
        rail_alarm($s, 'dogs');
    } elseif ($b['how'] !== 'inside' && !$masked && $watch >= ($s['place'] === 'bridge' ? 1 : 2)) {
        rail_alarm($s, 'sighted');
    } elseif ($b['how'] === 'wait' && !$masked && !$s['fog'] && ($s['engine'] > 0 || $s['cars'][$s['at']]['men'] > 0)) {
        rail_alarm($s, 'sighted');
    }
    rail_enter($s, $s['at'], 0);
    rail_ended($s);
    return $s;
}

/** Whether a plan can be done at all: null, or why not. */
function rail_band_wrong(array $b): ?string
{
    return match (true) {
        !isset(MCC_RAIL_PLACES[$b['place']], MCC_RAIL_HOWS[$b['how']]) => 'Pick a place, and a way to stop it.',
        !in_array($b['place'], MCC_RAIL_HOWS[$b['how']][1], true) => 'That cannot be done at ' . MCC_RAIL_PLACES[$b['place']][0] . '.',
        count($b['kit']) !== count(array_unique($b['kit'])) || array_diff($b['kit'], array_keys(MCC_RAIL_KIT)) !== [] || count($b['kit']) > 2 => 'Two things are as much as you can carry and still run.',
        !isset(MCC_RAIL_CARS[$b['door']]) || array_diff($b['aims'], array_keys(MCC_RAIL_CARS)) !== [] || !isset(MCC_RAIL_STYLES[$b['style']]) || $b['spare'] < 0 || $b['spare'] > 3 => 'Those orders do not make sense.',
        $b['how'] !== 'inside' && $b['place'] === 'bridge' && !in_array($b['door'], [1, 5], true) && !in_array('ladder', $b['kit'], true) => 'On the bridge you can only climb on at the mail van or the brake van, unless you bring a ladder.',
        default => null,
    };
}

/** How many men a plan has to place. */
function rail_men(array $kit, int $players = 1): int
{
    return 6 + (in_array('spare', $kit, true) ? 2 : 0) + max(0, $players - 1);
}

/** Whether a guards' plan is right: null, or why not. */
function rail_plan_wrong(array $g, int $players, int $wares): ?string
{
    $men = rail_men($g['kit'], $players);
    return match (true) {
        count($g['kit']) !== count(array_unique($g['kit'])) || array_diff($g['kit'], array_keys(MCC_RAIL_WARES)) !== [] || count($g['kit']) > $wares => "The company pays for {$wares} things, not more.",
        !isset(MCC_RAIL_CARS[$g['real']], MCC_RAIL_CARS[$g['strong']], MCC_RAIL_CARS[$g['story']], MCC_RAIL_ALARMS[$g['alarm']]) => 'Those orders do not make sense.',
        min($g['men']) < 0 || max($g['men']) > 3 => 'Three men to a post at the most. They have to sit somewhere.',
        array_sum($g['men']) !== $men => "You have {$men} men to place, and you have placed " . array_sum($g['men']) . '.',
        default => null,
    };
}

// ---------------------------------------------------------------- what happens

/** Write down what each side, and the people watching, would notice. */
function rail_say(array &$s, string $what, int $car = 0, int $n = 0): void
{
    $say = [];
    foreach (rail_words()['log'][$what] ?? [] as $who => $lines) {
        $say[$who] = preg_replace_callback('/(?<=^|\. )[a-z]/', fn (array $m): string => strtoupper($m[0]), strtr($lines[random_int(0, count($lines) - 1)], ['{car}' => MCC_RAIL_CARS[$car] ?? 'the train', '{Car}' => ucfirst(MCC_RAIL_CARS[$car] ?? 'the train'), '{n}' => (string)$n, '{men}' => rail_count($n), '{place}' => MCC_RAIL_PLACES[$s['place']][0]]));
    }
    if ($say) {
        $s['log'][] = ['b' => $s['beat'], 'w' => $what, 'c' => $car] + $say;
    }
}

function rail_count(int $n): string
{
    return ['no men', 'one man', 'two men', 'three men', 'four men', 'five men', 'six men', 'seven men', 'eight men'][$n] ?? "{$n} men";
}

function rail_alarm(array &$s, string $what): void
{
    if (!$s['alarm']) {
        $s['alarm'] = 1;
        rail_say($s, $what, $s['at']);
        $wired = in_array('tele', $s['gk'], true);
        if ($s['place'] !== 'tunnel' || $wired) {
            $s['clock'] = min($s['clock'], MCC_RAIL_ALARM[$wired ? 1 : 0] + 1);        // the minute it happens in does not count
        }
    }
    $s['seen'] = $s['at'];
}

/**
 * A fight in one carriage. Returns 1 when the robbers have it, 0 when nobody does, -1 when the guards do. $edge: points for
 * surprise, or for a barred door. One die: one point up or down, one time in three.
 */
function rail_fight(array &$s, int $men, int $edge): int
{
    $luck = [-1, 0, 0, 0, 0, 1][random_int(0, 5)];
    $by = $s['hands'] + $edge + $luck - $men;
    $hurt = $by >= 3 ? 0 : ($by >= 0 ? 1 : ($by >= -2 ? 2 : 3));
    $hurt = min($hurt, $s['hands']);
    $s['hands'] -= $hurt;
    $s['lost'] += $hurt;
    return $by > 0 ? 1 : ($by === 0 ? 0 : -1);
}

/** The robbers come into a carriage, and meet whoever is there. $edge: 1 if they came through the roof. */
function rail_enter(array &$s, int $car, int $edge): void
{
    $men = $s['cars'][$car]['men'];
    $from = $s['at'];
    if ($men === 0) {
        $s['at'] = $car;
        $s['heard'][$car] = 0;
        rail_say($s, $s['cars'][$car]['open'] ? 'back' : 'empty', $car);
        return;
    }
    if (!$s['alarm'] && $men <= 2 && in_array('uniforms', $s['rk'], true)) {
        $s['at'] = $car;
        $s['heard'][$car] = $men;
        rail_say($s, 'talked', $car, $men);
        return;
    }
    rail_rush($s, $car, $edge, $from);
}

/** Go for the men in a carriage. */
function rail_rush(array &$s, int $car, int $edge, int $from): void
{
    $men = $s['cars'][$car]['men'];
    $quiet = !$s['alarm'];
    $won = rail_fight($s, $men, $edge + ($quiet ? 2 : 0));
    $s['at'] = $car;
    if ($won === 1) {
        $s['cars'][$car]['men'] = 0;
        $s['heard'][$car] = 0;
        $s['taken'][$car] = 1;
        $s['down'] += $men;
        if ($quiet && $men <= (in_array('uniforms', $s['rk'], true) ? 2 : 1)) {       // nobody reaches for a rifle when it is a ticket inspector
            rail_say($s, $men === 1 ? 'silent' : 'silent_two', $car, $men);
            return;
        }
        $s['loud'] = 1;
        rail_alarm($s, 'shots');
        rail_say($s, 'beat', $car, $men);
        return;
    }
    $s['loud'] = 1;
    rail_alarm($s, 'shots');
    if ($won === 0) {
        $s['cars'][$car]['men']--;
        $s['down']++;
        $s['heard'][$car] = $s['cars'][$car]['men'];
        rail_say($s, 'draw', $car, $men);
        return;
    }
    $s['heard'][$car] = $men;
    rail_say($s, 'beaten', $car, $men);
    if ($from !== $car) {
        $s['at'] = $from;                            // back the way they came
        return;
    }
    rail_shoved($s, 0);
}

/** They are pushed out of the carriage they are in, away from where the guards came from; or off the train, if there is nowhere to go. */
function rail_shoved(array &$s, int $from): void
{
    $car = $s['at'];
    foreach ($from > $car ? [$car - 1, $car + 1] : [$car + 1, $car - 1] as $c) {
        if (isset($s['cars'][$c]) && $c !== $from && $s['cars'][$c]['men'] === 0 && rail_joined($s, $car, $c)) {
            $s['at'] = $c;
            return;
        }
    }
    $s['over'] = 'driven';
}

/** Whether somebody can walk from one carriage to the next: not while the back of the train is on another line. */
function rail_joined(array $s, int $a, int $b): bool
{
    return $s['cut'] < 1 || ($a <= 3) === ($b <= 3);
}

/** What the robbers can do this minute: key => [label, what comes of it]. Only what they know themselves. */
function rail_choices(array $s): array
{
    $at = $s['at'];
    $car = $s['cars'][$at];
    $kit = array_flip($s['rk']);
    $out = [];
    if ($car['men'] > 0) {
        $out['rush'] = ['Go for them', ucfirst(rail_count($car['men'])) . ' in here with you' . ($s['alarm'] ? '' : ', and not expecting it')];
    }
    if ($car['men'] === 0 && $car['open'] && $s['real'] === $at && $s['left'] > 0) {
        $rate = rail_rate($s);
        $out['load'] = ['Take it', $rate >= $s['left'] ? 'All that is left of it, in one go' : 'About a ' . ($rate > 25 ? 'third' : 'fifth') . ' of the whole'];
    }
    if ($car['men'] === 0 && !$car['open']) {
        $n = max(1, $car['lock'] - (isset($kit['torch']) ? 1 : 0));
        $ears = array_map(fn (int $c): int => $s['heard'][$c] ?? -1, array_filter([$at - 1, $at + 1], fn (int $c): bool => isset($s['cars'][$c])));
        $out['open'] = [isset($kit['torch']) ? 'Cut the compartment open' : 'Force the compartment', ($n === 1 ? 'This minute' : "{$n} minutes") . (isset($kit['torch']) || $s['alarm'] ? '' : (max($ears) > 0 ? ', and they will hear it next door' : (min($ears) < 0 ? ', and anybody next door will hear' : ', and there is nobody to hear')))];
        if (isset($kit['powder'])) {
            $out['blow'] = ['Blow it', 'Open at once, and everybody knows'];
        }
    }
    foreach ([$at - 1, $at + 1] as $c) {
        if (isset($s['cars'][$c]) && rail_joined($s, $at, $c)) {
            $chained = $s['chains'] && !in_array(min($at, $c), $s['chains'], true);           // they have met one, so they expect the next
            $out["go{$c}"] = [($chained ? 'Cut the chain to ' : 'Through to ') . MCC_RAIL_CARS[$c], rail_known_men($s, $c)];
        }
    }
    if (isset($kit['ladder']) && $s['place'] !== 'tunnel') {
        foreach ([$at - 2, $at + 2] as $c) {
            if (isset($s['cars'][$c]) && rail_joined($s, $at, $c)) {
                $out["top{$c}"] = ['Over the roof to ' . MCC_RAIL_CARS[$c], rail_known_men($s, $c)];
            }
        }
    }
    $out['listen'] = ['Listen', 'How many are in the next carriages, and whether this is the right one'];
    if ($s['alarm']) {
        $out['brace'] = ['Hold the door', 'Two points better if they come at you this minute'];
    }
    if (rail_can_leave($s)) {
        $out['leave'] = ['Off the train', $s['bag'] > 0 ? "With {$s['bag']}% of it" : 'With nothing'];
    }
    return $out;
}

/** What they have heard about a carriage, in words. */
function rail_known_men(array $s, int $car): string
{
    $n = $s['heard'][$car] ?? null;
    return $n === null ? 'You do not know who is in there' : ($n === 0 ? 'Nobody, last you knew' : ucfirst(rail_count($n)) . ', last you knew');
}

function rail_can_leave(array $s): bool
{
    return $s['place'] !== 'bridge' || in_array($s['at'], [1, 5], true) || in_array('ladder', $s['rk'], true);
}

/** Percent of the whole cargo that goes in the bags in a minute. */
function rail_rate(array $s): int
{
    return match ($s['cargo']) {
        'wages' => 34,
        'bullion' => $s['place'] === 'bridge' || $s['place'] === 'tunnel' ? 20 : (in_array('truck', $s['rk'], true) ? 40 : 20),
        default => 100,
    };
}

/** What the guards can be told this minute: key => [label, what comes of it]. */
function rail_orders(array $s): array
{
    $out = ['hold' => ['Stay where they are', 'Nobody moves']];
    if (!$s['alarm']) {
        foreach (MCC_RAIL_CARS as $c => $name) {
            $out["look{$c}"] = ['Look in ' . $name, ''];
        }
        return $out;
    }
    foreach (MCC_RAIL_CARS as $c => $name) {
        $out["send{$c}"] = ['Everybody towards ' . $name, $c === $s['real'] ? 'It is in there' : ($c === $s['story'] ? 'As if it were in there' : '')];
    }
    if ($s['engine'] > 0 && $s['steam'] < 2) {
        $out['steam'] = ['Get up steam', 'A minute less for them, twice at the most. The footplate has the men to do it'];
    }
    foreach ([$s['real'] - 1, $s['real'] + 1] as $c) {
        if (rail_can_shift($s, $c)) {
            $out["shift{$c}"] = ['Carry it to ' . MCC_RAIL_CARS[$c], 'The men beside it take it with them'];
        }
    }
    return $out;
}

/** Whether the cargo can be carried to a carriage: it is light, there is a man beside it, and they are not in the way. */
function rail_can_shift(array $s, int $to): bool
{
    return $s['alarm'] && in_array($s['cargo'], ['painting', 'prisoner'], true) && $s['left'] > 0 && isset($s['cars'][$to]) && abs($to - $s['real']) === 1 && $s['cars'][$s['real']]['men'] > 0
        && $s['at'] !== $to && $s['at'] !== $s['real'] && rail_joined($s, $s['real'], $to);
}

/** One minute. $r: a key of rail_choices(). $g: a key of rail_orders(). Anything else is nothing done. */
function rail_minute(array &$s, string $r, string $g): void
{
    if ($s['over'] !== '') {
        return;
    }
    $r = isset(rail_choices($s)[$r]) ? $r : 'wait';
    $g = isset(rail_orders($s)[$g]) ? $g : 'hold';
    $s['beat']++;
    $s['loud'] = 0;
    $s['moves'][] = [$s['beat'], $s['at'], $r, $g, $s['clock']];
    $was = $s['alarm'];
    $at = $s['at'];
    if ($r === 'leave') {
        $s['over'] = 'away';
        rail_say($s, $s['alarm'] ? 'leave_loud' : 'leave_quiet', $at, $s['bag']);
        return;
    }
    // the robbers
    $kit = array_flip($s['rk']);
    if ($r === 'rush') {
        rail_rush($s, $at, 0, $at);
    } elseif ($r === 'load') {
        $n = min($s['left'], rail_rate($s));
        $s['left'] -= $n;
        $s['bag'] += $n;
        rail_say($s, $s['left'] === 0 ? 'got_all' : 'got_' . $s['cargo'], $at, $s['bag']);
    } elseif ($r === 'open' || $r === 'blow') {
        rail_open($s, $r === 'blow', isset($kit['torch']));
    } elseif ($r === 'listen') {
        foreach ([$at - 1, $at + 1] as $c) {
            if (isset($s['cars'][$c])) {
                $s['heard'][$c] = $s['cars'][$c]['men'];
            }
        }
        $s['know'][$at] = $s['real'] === $at ? 1 : 0;
        rail_say($s, $s['real'] === $at ? 'heard_yes' : 'heard_no', $at);
    } elseif ($r === 'brace') {
        rail_say($s, 'brace', $at);
    } elseif (str_starts_with($r, 'go') || str_starts_with($r, 'top')) {
        $to = (int)substr($r, -1);
        $roof = $r[0] === 't';
        $door = min($at, $to);
        if (!$roof && in_array('chains', $s['gk'], true) && !in_array($door, $s['chains'], true)) {
            $s['chains'][] = $door;
            rail_say($s, 'chain', $to);
        } else {
            if ($roof && $s['roof'] > 0 && !$s['fog']) {         // somebody is up there already
                rail_alarm($s, 'roofed');
                if (rail_fight($s, $s['roof'], 0) === 1) {
                    $s['down'] += $s['roof'];
                    $s['roof'] = 0;
                    rail_say($s, 'roof_won', $to);
                } else {
                    rail_say($s, 'roof_lost', $to);
                    $to = $at;
                }
            }
            if ($to !== $at && $s['hands'] > 0) {
                rail_enter($s, $to, $roof ? 1 : 0);
            }
        }
    } else {
        rail_say($s, 'dither', $at);
    }
    // the guards
    if ($s['over'] === '' && $s['hands'] > 0) {
        rail_order($s, $g, $was === 1 || $s['alarm'] === 0, $r === 'brace' ? 2 : 0);
    }
    // time
    if ($g === 'steam' && $s['engine'] > 0) {
        $s['steam']++;
        $s['clock']--;
    }
    $s['clock']--;
    if ($s['cut'] > 0 && --$s['cut'] === 0) {
        rail_say($s, 'joined', 4);
    }
    if ($s['place'] === 'tunnel' && in_array($s['beat'], MCC_RAIL_SMOKE, true) && $s['over'] === '' && $s['hands'] > 0) {
        $s['hands']--;
        $s['lost']++;
        rail_say($s, 'smoke', $s['at']);
    }
    if ($s['alarm']) {
        $near = $s['cars'][$s['at']]['men'] + ($s['cars'][$s['at'] - 1]['men'] ?? 0) + ($s['cars'][$s['at'] + 1]['men'] ?? 0);
        $s['seen'] = $s['loud'] || $near > 0 ? $s['at'] : $s['seen'];
    }
    rail_ended($s);
}

/** See whether it is over. */
function rail_ended(array &$s): void
{
    if ($s['hands'] <= 0) {
        $s['hands'] = 0;
        $s['over'] = 'caught';
        rail_say($s, 'caught', $s['at']);
    } elseif ($s['over'] === 'driven') {
        rail_say($s, 'driven', $s['at'], $s['bag']);
    } elseif ($s['over'] === '' && $s['clock'] <= 0) {
        $s['over'] = 'late';
        rail_say($s, 'late', $s['at'], $s['bag']);
    } elseif ($s['over'] === '' && $s['alarm'] && $s['clock'] === 1) {
        rail_say($s, 'last', $s['at']);
    }
}

function rail_open(array &$s, bool $blow, bool $torch): void
{
    $at = $s['at'];
    if ($blow) {
        $s['cars'][$at]['lock'] = 0;
        $s['loud'] = 1;
        if ($s['real'] === $at && in_array($s['cargo'], ['painting', 'prisoner'], true)) {
            $s['spoilt'] = 50;
        }
        rail_say($s, 'blown', $at);
        rail_alarm($s, 'blast');
    } else {
        $s['cars'][$at]['lock'] = max(0, $s['cars'][$at]['lock'] - ($torch && $s['cars'][$at]['lock'] > 1 && $s['cars'][$at]['lock'] === MCC_RAIL_LOCK[$at === $s['strong'] ? 1 : 0] ? 2 : 1));
        $ears = ($s['cars'][$at - 1]['men'] ?? 0) + ($s['cars'][$at + 1]['men'] ?? 0);
        if (in_array('wire', $s['gk'], true)) {
            rail_alarm($s, 'wired');
        } elseif (!$torch && $ears > 0) {
            $s['loud'] = 1;
            rail_alarm($s, 'noise');
        }
    }
    if ($s['cars'][$at]['lock'] > 0) {
        rail_say($s, 'locked', $at, $s['cars'][$at]['lock']);
        return;
    }
    $s['cars'][$at]['open'] = 1;
    $s['know'][$at] = $s['real'] === $at && $s['left'] > 0 ? 1 : 0;
    rail_say($s, $s['know'][$at] ? 'found_' . $s['cargo'] : 'nothing', $at);
    if ($s['know'][$at] && $s['spoilt'] > 0) {
        rail_say($s, 'spoilt_' . $s['cargo'], $at);
    }
}

/** What the guards were told, done. In the minute the alarm goes up they are still finding their boots ($ready). $edge: a barred door. */
function rail_order(array &$s, string $g, bool $ready, int $edge): void
{
    if (!$ready || $g === 'hold') {
        return;
    }
    $to = (int)substr($g, -1);
    if (str_starts_with($g, 'look')) {
        $awake = $s['roof'] + $s['engine'] + array_sum(array_column($s['cars'], 'men'));
        if ($awake === 0) {
            return;
        }
        if ($s['at'] === $to || $s['cars'][$to]['open'] || isset($s['taken'][$to])) {         // or somebody of theirs, tied to a seat
            rail_alarm($s, 'looked');
            $s['seen'] = $to;
        } else {
            rail_say($s, 'look_none', $to);
        }
        return;
    }
    if ($g === 'steam') {
        rail_say($s, 'steam');
        return;
    }
    if (str_starts_with($g, 'shift')) {
        if (rail_can_shift($s, $to)) {
            $from = $s['real'];
            $n = $s['cars'][$from]['men'];
            $s['cars'][$to]['men'] += $n;
            $s['cars'][$from]['men'] = 0;
            $s['real'] = $to;
            rail_say($s, 'shift', $to);
        }
        return;
    }
    rail_say($s, 'send', $to);
    $steps = $s['place'] === 'junction' ? 2 : 1;
    $come = 0;
    $side = 0;
    if ($s['roof'] > 0 && $s['place'] !== 'tunnel') {              // they drop through the nearest hatch
        if ($to === $s['at']) {
            $come += $s['roof'];
        } else {
            $s['cars'][$to]['men'] += $s['roof'];
        }
        $s['roof'] = 0;
    }
    if ($s['engine'] > 0) {
        if ($s['at'] === 1) {
            $come += $s['engine'];
        } else {
            $s['cars'][1]['men'] += $s['engine'];
        }
        $s['engine'] = 0;
    }
    for ($i = 0; $i < $steps; $i++) {
        $move = array_fill(1, 5, 0);
        for ($c = 1; $c <= 5; $c++) {
            $n = $s['cars'][$c]['men'];
            if ($n === 0 || $c === $to || $c === $s['at']) {
                continue;
            }
            $next = $c + ($to > $c ? 1 : -1);
            if (!rail_joined($s, $c, $next)) {
                continue;
            }
            $move[$c] -= $n;
            if ($next === $s['at']) {
                $come += $n;
                $side = $c;
            } else {
                $move[$next] += $n;
            }
        }
        foreach ($move as $c => $n) {
            $s['cars'][$c]['men'] += $n;
        }
    }
    if ($come === 0) {
        return;
    }
    $all = $come + $s['cars'][$s['at']]['men'];
    $car = $s['at'];
    $s['loud'] = 1;
    $won = rail_fight($s, $all, $edge);
    $s['heard'][$car] = 0;
    if ($won === 1) {
        $s['down'] += $all;
        $s['cars'][$car]['men'] = 0;
        rail_say($s, 'held', $car, $all);
        return;
    }
    if ($won === 0) {
        $s['down']++;
        $s['cars'][$car]['men'] = $all - 1;
        $s['heard'][$car] = $all - 1;
        rail_say($s, 'tangle', $car, $all);
        return;
    }
    $s['cars'][$car]['men'] = $all;
    $s['heard'][$car] = $all;
    rail_say($s, 'stormed', $car, $all);
    if ($s['hands'] > 0) {
        rail_shoved($s, $side);
    }
}

// ---------------------------------------------------------------- standing orders

/** What the robbers do when nobody says anything. $b: their plan. Uses only what they have seen for themselves. */
function rail_think_robber(array $s, array $b): string
{
    $can = rail_choices($s);
    $at = $s['at'];
    $aims = $b['aims'] ?: [$s['strong']];
    $away = function () use ($can, $at): string {                  // off, or towards where they can get off
        return isset($can['leave']) ? 'leave' : ($at <= 3 ? 'go' . ($at - 1) : 'go' . ($at + 1));
    };
    $toward = function (int $c) use ($can, $at): string {
        $d = $c <=> $at;
        return abs($c - $at) >= 2 && isset($can['top' . ($at + 2 * $d)]) ? 'top' . ($at + 2 * $d) : 'go' . ($at + $d);
    };
    $out = rail_can_leave($s) ? 0 : min($at - 1, 5 - $at);         // minutes to somewhere they can get off
    if ($s['hands'] <= 1 || ($s['clock'] <= 1 + $out) || ($s['alarm'] && $s['clock'] <= $b['spare'] + $out && ($s['bag'] > 0 || $s['clock'] <= 1 + $out)) || $s['bag'] >= 100) {
        return $away();
    }
    if (isset($can['load'])) {
        return 'load';
    }
    if ($s['bag'] > 0 && $s['left'] === 0) {
        return $away();
    }
    $known = array_search(1, $s['know'], true);
    $wrong = array_keys(array_filter($s['know'], fn ($v): bool => $v === 0));
    $todo = $known !== false ? [(int)$known] : [...array_diff($aims, $wrong), ...array_diff(range(1, 5), $aims, $wrong)];
    usort($todo, fn (int $x, int $y): int => (in_array($y, $aims, true) <=> in_array($x, $aims, true)) ?: (array_search($x, $aims, true) <=> array_search($y, $aims, true)) ?: (abs($x - $at) <=> abs($y - $at)));
    $to = $todo[0] ?? null;
    if ($to === null) {
        return $away();
    }
    if ($to === $at || ($known === false && !isset($s['know'][$at]) && $s['cars'][$at]['lock'] === 1 && $s['cars'][$at]['men'] === 0 && $b['style'] === 'quick' && !$s['alarm'])) {
        if (isset($can['rush'])) {
            return 'rush';
        }
        if ($b['style'] === 'quiet' && !$s['alarm'] && !isset($s['know'][$at]) && $s['cars'][$at]['lock'] > 1) {
            return 'listen';                          // do not spend three minutes on a door with nothing behind it
        }
        return isset($can['blow']) && $s['cars'][$at]['lock'] > 1 && ($s['alarm'] || $b['style'] === 'quick') && !in_array($s['cargo'], ['painting', 'prisoner'], true) ? 'blow' : 'open';
    }
    if ($b['style'] === 'quiet' && !$s['alarm'] && !isset($s['know'][$at]) && $s['beat'] % 3 === 1) {
        return 'listen';
    }
    return $toward($to);
}

/** What the guards do when nobody says anything. $g: their plan. */
function rail_think_guard(array $s, array $g): string
{
    $can = rail_orders($s);
    if (!$s['alarm']) {
        return $s['beat'] % 2 === 1 ? 'look' . (($g['look'] + intdiv($s['beat'], 2) - 1) % 5 + 1) : 'hold';
    }
    $near = $s['seen'] > 0 && abs($s['seen'] - $s['real']) === 1;
    if ($near && $g['alarm'] !== 'meet') {
        $c = $s['real'] + ($s['real'] <=> $s['seen']);
        if (isset($can["shift{$c}"])) {
            return "shift{$c}";
        }
    }
    if ($g['alarm'] === 'steam' && isset($can['steam'])) {
        return 'steam';
    }
    $to = match ($g['alarm']) {
        'bluff' => $s['seen'] === $s['real'] ? $s['real'] : $s['story'],
        'meet' => $s['seen'] ?: $s['real'],
        default => $s['real'],
    };
    return "send{$to}";
}

// ---------------------------------------------------------------- what each side can see

/** The train as one side sees it, for the page: 'r' the robbers, 'g' the guards, 'p' anybody. What is not theirs to know is not in it. */
function rail_see(array $s, string $side): array
{
    $over = $s['over'] !== '';
    $out = ['beat' => $s['beat'], 'alarm' => $s['alarm'], 'over' => $s['over'], 'clock' => $s['alarm'] || $side === 'r' ? max(0, $s['clock']) : null, 'strong' => $s['strong'], 'cut' => $s['cut'] > 0, 'cars' => [],
        'at' => $over ? 0 : ($side === 'r' ? $s['at'] : ($s['alarm'] ? $s['seen'] : 0)), 'real' => null, 'story' => null, 'roof' => null, 'engine' => null];
    foreach ($s['cars'] as $c => $car) {
        $out['cars'][$c] = match ($side) {
            'g' => ['men' => $s['alarm'] || $over ? $car['men'] : $s['post'][$c], 'open' => $s['alarm'] ? $car['open'] : 0],
            'r' => ['men' => $c === $s['at'] ? $car['men'] : ($s['heard'][$c] ?? null), 'open' => $car['open'], 'know' => $s['know'][$c] ?? null],
            default => ['men' => null, 'open' => $s['alarm'] ? $car['open'] : 0],
        };
    }
    if ($side === 'g') {
        $out = ['real' => $s['left'] > 0 ? $s['real'] : null, 'story' => $s['story'], 'roof' => $s['roof'], 'engine' => $s['engine'], 'left' => $s['alarm'] ? $s['left'] : null] + $out;
    } elseif ($side === 'r') {
        $out = ['hands' => $s['hands'], 'bag' => $s['bag']] + $out;
    }
    return $out;
}

/** What decided it, afterwards: a few plain sentences for both sides. */
function rail_verdict(array $s, array $b): array
{
    $car = MCC_RAIL_CARS;
    $out = [];
    $began = $s['moves'][0][1] ?? $s['at'];
    $aim = $b['aims'][0] ?? 0;
    $wasted = count(array_filter($s['moves'], fn (array $m): bool => in_array($m[2], ['open', 'blow'], true) && ($s['know'][$m[1]] ?? 0) === 0 && $m[1] !== $s['real']));
    $first = array_values(array_filter($s['log'], fn (array $l): bool => in_array($l['w'], ['smelt', 'dogs', 'sighted', 'shots', 'roofed', 'blast', 'wired', 'noise', 'looked'], true)))[0] ?? null;
    $out[] = 'The cargo was in ' . $car[$s['real']] . ($s['real'] === $s['strong'] ? ', behind the armour' : ', behind an ordinary door') . ($s['story'] === $s['real'] ? '. The story said so too, and that was the trick.' : '. The story said ' . $car[$s['story']] . '.');
    if ($wasted > 0) {
        $out[] = ($wasted === 1 ? 'A minute' : ucfirst(['', 'one', 'two', 'three', 'four', 'five', 'six'][$wasted] ?? 'many') . ' minutes') . ' went on doors with nothing behind them.';
    }
    if ($first === null) {
        $out[] = 'Nobody ever gave the alarm.';
    } else {
        $out[] = 'The alarm went up ' . ($first['b'] === 0 ? 'before anybody was properly aboard' : 'in minute ' . $first['b']) . ': ' . ['smelt' => 'there was a guard on the footplate, and drivers do not argue with a rifle', 'dogs' => 'the dogs knew them in third class', 'sighted' => 'they were seen climbing on',
            'shots' => 'there was a fight, and no quiet way to have one', 'roofed' => 'somebody was on the roof already', 'blast' => 'they used powder', 'wired' => 'the compartments were on a bell wire', 'noise' => 'somebody next door heard the crowbar', 'looked' => 'a guard put his head round the right door'][$first['w']] . '.';
    }
    if ($s['lost'] > 0 || $s['down'] > 0) {
        $out[] = ucfirst(rail_count($s['down'])) . ' of the guards were tied up or hurt, and the robbers left ' . ($s['lost'] === 0 ? 'nobody' : ($s['lost'] === 1 ? 'one of theirs' : "{$s['lost']} of theirs")) . ' behind.';
    }
    return $out;
}
