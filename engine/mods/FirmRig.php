<?php
declare(strict_types=1);

/**
 * The rig. A company at sea owns nothing until it has guessed right about the sea bed: survey a plot, bid for it or pay
 * the asking price, then drill it in stages with somebody watching the pressure. A well gives most at the start and
 * less every day; the plots everybody drills are the same ones, so a good survey is worth keeping quiet about.
 *
 * The functions that start with rig_ and take &$f work on a company already locked by the caller (Business.php) or
 * on a made-up one (the simulation). What a plot really holds never leaves the server.
 */
const MCC_RIG_PLOTS = 12;                  // plots open to anybody at a time
const MCC_RIG_SURVEY = 50000;              // one reading of one plot
const MCC_RIG_SURVEY_MAX = 5;              // readings that still teach you something
const MCC_RIG_BLUR = 0.42;                 // how far one reading can be out; a good geologist takes a third off
const MCC_RIG_ASK = ['poor' => 260000, 'fair' => 620000, 'good' => 1150000];      // the asking price, by what the harbour says about a plot
const MCC_RIG_NOW = 1.4;                   // paying to have it at once, of the asking price; a sealed bid may be as low as the asking price
const MCC_RIG_BID_HOURS = 24;              // from the first bid to the opening of the envelopes
const MCC_RIG_STAGE = 160000;              // one stage of drilling
const MCC_RIG_PACES = [                    // hours, danger, cost
    'slow' => ['name' => 'Slowly', 'hours' => 20, 'danger' => 0.45, 'cost' => 1.10], 'steady' => ['name' => 'Steadily', 'hours' => 11, 'danger' => 1.0, 'cost' => 1.0], 'fast' => ['name' => 'Flat out', 'hours' => 5, 'danger' => 2.3, 'cost' => 1.12],
];
const MCC_RIG_CHOKES = [                   // what comes up, what it costs the field for each barrel, danger a day
    'easy' => ['name' => 'Half open', 'flow' => 0.68, 'cost' => 0.92, 'danger' => 0.15], 'steady' => ['name' => 'Open', 'flow' => 1.0, 'cost' => 1.0, 'danger' => 0.45], 'hard' => ['name' => 'Wide open', 'flow' => 1.38, 'cost' => 1.14, 'danger' => 1.5],
];
const MCC_RIG_FLOW = 0.018;                // of what is left under a well, how much comes up in a day
const MCC_RIG_KICK_HOURS = 14;             // how long the crew hold a kick before they shut the well in themselves
const MCC_RIG_REPAIR = 700000;             // clearing up after a blowout
const MCC_RIG_NAMES = ['Tern', 'Gannet', 'Widow', 'Anchor', 'Lantern', 'Candle', 'Marrow', 'Penny', 'Bell', 'Thimble', 'Raven', 'Collar', 'Needle', 'Harp', 'Spindle', 'Cutter'];

/** What a new plot really is: barrels under it, pressure 1 to 5, stages to reach it; and what the harbour says. */
function rig_plot_new(): array
{
    $size = random_int(1, 100) <= 17 ? random_int(0, 25000) : (int)max(40000, min(780000, 262000 * exp(0.52 * firm_swing())));
    $heard = $size * exp(0.55 * firm_swing());
    return ['size' => $size, 'pressure' => max(1, min(5, (int)round(2.6 + $size / 400000 + 0.8 * firm_swing()))), 'depth' => random_int(4, 6),
        'word' => $heard < 120000 ? 'poor' : ($heard < 330000 ? 'fair' : 'good')];
}

/** One reading of a plot: the truth, blurred. $geologist is that post's quality. */
function rig_reading(int $size, float $geologist = MCC_FIRM_HAND): int
{
    $blur = MCC_RIG_BLUR * (1 - 0.65 * max(0, min(1, ($geologist - MCC_FIRM_HAND) / 0.5)) * 0.55);
    return (int)max(0, round(($size + 9000) * exp($blur * firm_swing()) / 1000) * 1000);
}

/** What a day of a field gives: [barrels up, barrels gone from the field]. */
function rig_flow(int $left, string $choke, float $service): array
{
    $c = MCC_RIG_CHOKES[$choke] ?? MCC_RIG_CHOKES['steady'];
    $up = min($left, $left * MCC_RIG_FLOW * $c['flow'] * $service);
    return [(int)round($up), (int)min($left, ceil($up * $c['cost']))];
}

/** The chance of a kick in a stage, in percent. The first two stages are only mud. */
function rig_danger(array $f, array $well, string $pace, string $sky, float $crew): float
{
    $deep = max(0, (int)$well['stage'] - 1);
    return $deep === 0 ? 0.0 : (float)$well['pressure'] * 1.1 * MCC_RIG_PACES[$pace]['danger'] * max(0.5, 1.9 - 1.1 * $crew) * max(0.8, 1.5 - (int)$f['cond'] / 1500) * ($sky === 'storm' ? 1.7 : 1) * (1 - 0.18 * firm_fit($f, 'safe'));
}

/** Put the drill in. The well remembers what is under it. */
function rig_well(array $plot): array
{
    return ['s' => 'drill', 'plot' => (int)$plot['id'], 'name' => $plot['name'], 'size' => (int)$plot['size'], 'left' => (int)$plot['size'], 'pressure' => (int)$plot['pressure'], 'depth' => (int)$plot['depth'], 'stage' => 0, 'ready' => 0, 'pace' => '', 'choke' => 'steady', 'sunk' => 0];
}

/** Everything on the rig that was due by $now: stages that finished, kicks nobody answered. Returns [notes, wire]. True randomness is thrown here, once, because the company is locked. */
function rig_due(array &$f, int $now, string $sky, float $crew): array
{
    $notes = $wire = [];
    foreach ($f['st']['units'] as $i => $w) {
        if ($w['s'] === 'kick' && $w['ready'] <= $now) {
            $f['st']['units'][$i]['s'] = 'drill';                // nobody said, so the crew did the safe thing
            $f['st']['units'][$i]['ready'] = 0;
            $f['st']['units'][$i]['pace'] = '';
            $f['st']['units'][$i]['stage'] = max(0, $w['stage'] - 1);
            $notes[] = "The crew shut {$w['name']} in by themselves. A stage lost, and nobody hurt.";
            $f['st']['units'][$i]['on'] = 0;
        } elseif ($w['s'] === 'drill' && $w['ready'] > 0 && $w['ready'] <= $now) {
            $f['st']['units'][$i]['ready'] = 0;
            $danger = rig_danger($f, $w, $w['pace'], $sky, $crew);
            $f['st']['units'][$i]['stage']++;
            $f['st']['units'][$i]['pace'] = '';
            if (firm_chance($danger)) {
                $f['st']['units'][$i]['s'] = 'kick';
                $f['st']['units'][$i]['ready'] = $now + MCC_RIG_KICK_HOURS * 3600;
                $notes[] = "{$w['name']} has kicked. Pressure is coming up the pipe and somebody has to decide.";
            } elseif ($w['stage'] + 1 >= $w['depth']) {
                rig_strike($f, $i, $notes, $wire);
            } else {
                $notes[] = "{$w['name']}: stage " . ($w['stage'] + 1) . " of {$w['depth']} is done.";
                if (!empty($w['on'])) {                          // told to keep going: the next stage starts where this one ended
                    rig_drill($f, $i, $w['pace'], $w['ready']);
                }
            }
        }
    }
    return [$notes, $wire];
}

/** rig_due() until nothing more is due: a drill told to keep going can finish several stages in a night. */
function rig_due_all(array &$f, int $now, string $sky, float $crew): array
{
    $notes = $wire = [];
    for ($i = 0; $i < 30; $i++) {
        [$n, $w] = rig_due($f, $now, $sky, $crew);
        if (!$n) {
            break;
        }
        $notes = array_merge($notes, $n);
        $wire = array_merge($wire, $w);
    }
    return [$notes, $wire];
}

/** Start the next stage. False if the till cannot pay for it. */
function rig_drill(array &$f, int $i, string $pace, int $now): bool
{
    $cost = (int)round(MCC_RIG_STAGE * MCC_RIG_PACES[$pace]['cost']);
    if ((int)$f['till'] < $cost) {
        return false;
    }
    $f['till'] = (int)$f['till'] - $cost;
    $f['st']['units'][$i]['sunk'] += $cost;
    $f['st']['units'][$i]['pace'] = $pace;
    $f['st']['units'][$i]['ready'] = $now + MCC_RIG_PACES[$pace]['hours'] * 3600;
    return true;
}

/** The bit reaches the bottom. */
function rig_strike(array &$f, int $i, array &$notes, array &$wire): void
{
    $w = &$f['st']['units'][$i];
    if ($w['size'] < 40000) {
        $w['s'] = 'dry';
        $notes[] = "{$w['name']} is dry. Mud, sand and an expensive silence.";
        return;
    }
    $w['s'] = 'flow';
    $f['st']['gushers'] = (int)($f['st']['gushers'] ?? 0);
    if ($w['size'] >= 450000) {
        $burst = (int)($w['size'] * 0.03);
        $f['st']['stock']['oil'] = (int)($f['st']['stock']['oil'] ?? 0) + $burst;
        $w['left'] -= $burst;
        $f['st']['gushers']++;
        $f['rep'] = min(1000, (int)$f['rep'] + 60);
        $notes[] = "{$w['name']} is a gusher. " . number_format($burst) . ' barrels came up before anybody could close the valve, and they caught most of it.';
        $wire[] = ['money', "brought in a gusher at {$w['name']}. {$f['name']} is black to the masthead"];
    } else {
        $notes[] = "{$w['name']} struck oil. " . ($w['size'] > 230000 ? 'A good field.' : 'A modest field.');
        $wire[] = ['money', "struck oil at {$w['name']} for {$f['name']}"];
    }
}

/** A well goes up. It is lost and the slot has to be cleared; the rig and everything else on it stands. */
function rig_blowout(array &$f, int $i, array &$notes, array &$wire): void
{
    $w = $f['st']['units'][$i];
    $f['st']['units'][$i] = ['s' => 'blown', 'name' => $w['name'], 'cost' => intdiv(MCC_RIG_REPAIR * (100 - MCC_FIRM_COVER[(int)$f['cover']][2]), 100)];
    $f['cond'] = max(150, (int)$f['cond'] - 260);
    $f['rep'] = max(0, (int)$f['rep'] - 70);
    $back = intdiv((int)$w['sunk'] * MCC_FIRM_COVER[(int)$f['cover']][2], 200);         // half of what was sunk in it can be insured at best
    $f['till'] = (int)$f['till'] + $back;
    $f['st']['insured'] = (int)($f['st']['insured'] ?? 0) + $back;
    $notes[] = "{$w['name']} blew out. The well is lost, the derrick is scorched, and everybody was picked up." . ($back > 0 ? ' The insurance paid $' . number_format($back) . ' towards what you sank in it.' : '');
    $wire[] = ['event', "had a blowout at {$w['name']}. You can see {$f['name']} from the harbour wall"];
}

/** A kick is answered: shut it in (a day and a stage's money, nearly safe) or drill through it. Returns true when it held. */
function rig_answer(array &$f, int $i, bool $push, float $crew, array &$notes, array &$wire): bool
{
    $w = &$f['st']['units'][$i];
    if (firm_chance(($push ? 34 : 5) * max(0.5, 1.9 - 1.1 * $crew) * (1 - 0.18 * firm_fit($f, 'safe')))) {
        unset($w);
        rig_blowout($f, $i, $notes, $wire);
        return false;
    }
    $w['s'] = 'drill';
    $w['ready'] = 0;
    if (!$push) {
        $w['stage'] = max(0, $w['stage'] - 1);
        $notes[] = "{$w['name']} is shut in and quiet. That stage has to be drilled again.";
    } elseif ($w['stage'] >= $w['depth']) {
        unset($w);
        rig_strike($f, $i, $notes, $wire);
    } else {
        $notes[] = "{$w['name']} held. Nobody on the drill floor is speaking to you.";
    }
    return true;
}

/** A day of the rig, for firm_day(): the wells flow, and one of them may go. */
function rig_day(array &$f, array &$r, array $env, float $service, float $crew): array
{
    $up = 0;
    foreach ($f['st']['units'] as $i => $w) {
        if ($w['s'] !== 'flow') {
            continue;
        }
        [$got, $gone] = rig_flow((int)$w['left'], $w['choke'], $service * ($env['sky'] === 'storm' ? 0.55 : 1));
        $f['st']['units'][$i]['left'] = (int)$w['left'] - $gone;
        $f['st']['units'][$i]['last'] = $got;
        $up += $got;
        if (firm_chance(MCC_RIG_CHOKES[$w['choke']]['danger'] * $w['pressure'] / 10 * max(0.5, 1.6 - (int)$f['cond'] / 1000) * (1 - 0.18 * firm_fit($f, 'safe')))) {
            rig_blowout($f, $i, $r['notes'], $r['wire']);
        }
    }
    $f['st']['stock']['oil'] = (int)($f['st']['stock']['oil'] ?? 0) + $up;
    $r['up'] = $up;
    if ($env['sky'] === 'storm') {
        $r['notes'][] = 'Storm. Half the wells shut in and no tanker would come alongside.';
        $f['cond'] = max(50, (int)$f['cond'] - 12);
    }
    // with nothing coming up there is a skeleton crew aboard, and the harbour board waits for most of its rent
    $busy = array_filter($f['st']['units'], fn (array $w): bool => $w['s'] === 'flow' || ($w['s'] === 'drill' && $w['ready'] > 0));
    if ($up > 0) {
        $f['st']['oil'] = 1;
    }
    $r['rent'] = $up > 0 ? 1 : 0.2;
    return [$busy ? 1 : 0.35, $env['sky'] === 'storm' ? 1.6 : 1];
}
