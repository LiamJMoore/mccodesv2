<?php
declare(strict_types=1);

/**
 * Inside: what there is to do in jail besides wait.
 *
 * Each sentence gives a player some nerve, and everything in the yard costs nerve, so a sentence is a handful of choices:
 * shorten it a little on work detail, train a little, win smokes, buy a friend, or put the nerve into a way out. The way
 * out is five stages dug over several sentences, then one attempt with its odds on the page. Working quickly saves nerve but makes noise,
 * and noise is held against you on the night. Smokes, friends and the hole are kept between sentences.
 *
 * Nobody should want to be here. Nothing inside pays money or experience; a whole sentence's nerve spent lifting is worth
 * about sixteen energy in the jail gym, and smokes buy only small things, three a day. Expected dollars a day at levels 5, 20
 * and 50: none in; up to $10,000, $40,000 and $100,000 out if a player buys every smoke the day allows, which is a poor
 * way to spend it. Getting out early only gives back time the player had lost.
 *
 * Jail time is always changed by a statement that checks the player is still inside, with their row locked, so it cannot
 * go below zero or undo a bust or a bail that arrives at the same moment.
 */
const MCC_INSIDE_NERVE = [4, 5, 12];       // nerve for a sentence: this, plus one for every five minutes of it, up to twelve
const MCC_INSIDE_REFILL = 1800;            // seconds between refills, however often a player is put away
const MCC_INSIDE_SMOKES_A_DAY = 40;        // the most that can come in, from work, cards and the commissary together
const MCC_INSIDE_BUYS_A_DAY = 3;           // coffee, books and tape
const MCC_INSIDE_MAX_MINUTES = 240;        // nothing done in here makes a sentence longer than this

const MCC_INSIDE_WORK = ['nerve' => 2, 'smokes' => 2, 'percent' => 5, 'most' => 20];     // each shift takes off 5% of the sentence, 20% in all
const MCC_INSIDE_LIFT = ['nerve' => 3, 'gain' => 4.0];                                   // about four energy's worth in the jail gym
const MCC_INSIDE_CARDS = ['nerve' => 2, 'min' => 2, 'max' => 10, 'straight' => 48, 'palm' => 62, 'caught' => 50, 'minutes' => 3];   // 'caught' is the chance a palmed card that loses is seen
const MCC_INSIDE_ALLIES = [['Halfpenny', 6, 'watches the landing'], ['The Deacon', 10, 'has the ear of the night guard'], ['Marlow', 15, 'drives the bread van']];  // name, smokes, what for
const MCC_INSIDE_ALLY_NERVE = 3;
/** The way out: what each stage is, and the smokes it takes. */
const MCC_INSIDE_PLAN = [['Learn the rounds', 0, 'Four nights at the bars with a watch that is not yours.'], ['Sharpen a spoon', 3, 'The kitchen counts them. The kitchen can be paid.'], ['Loosen the grate', 0, 'Behind the bunk. Cover the noise with a cough.'],
    ['Dig to the drain', 4, 'Dirt goes out in your cuffs, a yard at a time.'], ['Leave clothes at the far end', 0, 'Nobody looks twice at a dry man in a hat.']];
const MCC_INSIDE_DIG = ['careful' => 3, 'quick' => 2, 'noise' => 40];                    // nerve for each way, and the chance quick work is heard
const MCC_INSIDE_HEAT_MAX = 5;
const MCC_INSIDE_BREAK = ['nerve' => 2, 'from' => 3, 'stage' => 10, 'ally' => 5, 'rope' => 8, 'heat' => 6, 'least' => 5, 'most' => 70, 'percent' => 50, 'minutes' => [5, 60]];   // odds in points; then what being caught adds
/** What smokes buy: price, name, what it does. The first two are for the way out; the rest count towards the day's three. */
const MCC_INSIDE_GOODS = ['rope' => [8, 'Knotted sheets', '+8 to your odds on the night. One use.'], 'guard' => [6, 'A guard who forgets', 'Takes two off the heat.'],
    'coffee' => [6, 'Real coffee', 'A tenth of your energy back.'], 'book' => [5, 'A paperback with its last page', 'A tenth of your will back.'], 'tape' => [4, 'Tape and iodine', 'A fifth of your health back.']];
const MCC_INSIDE_COMMISSARY = ['smokes' => 5, 'per_level' => 250];                       // five smokes for this much for each level, up to level 50

function inside_nerve(int $sentence): int
{
    return min(MCC_INSIDE_NERVE[2], MCC_INSIDE_NERVE[0] + intdiv($sentence, MCC_INSIDE_NERVE[1]));
}

function inside_price(int $level): int
{
    return MCC_INSIDE_COMMISSARY['per_level'] * max(1, min(50, $level));
}

/** Where the odds of getting out come from, in points: ['The hole' => 30, ...]. */
function inside_odds_parts(array $p): array
{
    $b = MCC_INSIDE_BREAK;
    return ['The hole' => (int)$p['dug'] * $b['stage'], 'Friends' => (int)$p['allies'] * $b['ally'], 'Knotted sheets' => (int)$p['rope'] * $b['rope'], 'Heat' => -(int)$p['heat'] * $b['heat']];
}

function inside_odds(array $p): int
{
    return max(MCC_INSIDE_BREAK['least'], min(MCC_INSIDE_BREAK['most'], array_sum(inside_odds_parts($p))));
}

/** The minutes being caught adds to a sentence. */
function inside_caught_minutes(int $sentence): int
{
    return max(MCC_INSIDE_BREAK['minutes'][0], min(MCC_INSIDE_BREAK['minutes'][1], intdiv($sentence * MCC_INSIDE_BREAK['percent'], 100)));
}

/**
 * The player's row, locked, brought up to date with the sentence they are serving. Pages all over the game put people in
 * jail, so a new sentence is recognised here: more minutes than the last look could have left. ['jail' => minutes] is added.
 */
function inside_open(int $userid): array
{
    global $db;
    $db->run("INSERT INTO `v4_inside` (`userid`, `day`) VALUES (?, '2000-01-01') ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`)", [$userid]);
    $p = $db->row('SELECT * FROM `v4_inside` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $jail = (int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid], 0);
    $was = $p;
    $now = time();
    if ($p['day'] !== date('Y-m-d')) {
        $p = ['day' => date('Y-m-d'), 'day_smokes' => 0, 'day_buys' => 0] + $p;
    }
    $left = max(0, (int)$p['seen_jail'] - intdiv($now - (int)$p['seen_at'], 60));
    if ($jail > 0 && ($left === 0 || $jail > $left + 2)) {
        $p['sentences']++;
        $p['sentence'] = $jail;
        $p['off'] = $p['tried'] = 0;
        if ($now - (int)$p['filled_at'] >= MCC_INSIDE_REFILL) {
            $p['nerve'] = inside_nerve($jail);
            $p['filled_at'] = $now;
        }
    }
    if ($jail > 0 || (int)$p['seen_jail'] > 0) {
        $p['seen_jail'] = $jail;
        $p['seen_at'] = $now;
    }
    inside_save($p, $was);
    return ['jail' => $jail] + $p;
}

/** Write back what changed. */
function inside_save(array $p, array $was): void
{
    global $db;
    $set = [];
    foreach ($was as $k => $v) {
        if ($k !== 'jail' && (string)$p[$k] !== (string)$v) {
            $set[$k] = $p[$k];
        }
    }
    if ($set) {
        $db->run('UPDATE `v4_inside` SET `' . implode('` = ?, `', array_keys($set)) . '` = ? WHERE `userid` = ?', [...array_values($set), (int)$p['userid']]);
    }
}

/** The player's row, brought up to date. */
function inside_look(int $userid): array
{
    global $db;
    return $db->transaction(fn () => inside_open($userid));
}

/** Longer or shorter by $minutes, never below one and never past the cap; $p follows. The minutes it really changed by. */
function inside_time(array &$p, int $minutes): int
{
    global $db;
    $to = max(1, min(max((int)$p['jail'], MCC_INSIDE_MAX_MINUTES), (int)$p['jail'] + $minutes));
    $by = $to - (int)$p['jail'];
    if ($by !== 0 && $db->exec('UPDATE `users` SET `jail` = ? WHERE `userid` = ? AND `jail` > 0', [$to, (int)$p['userid']]) === 1) {
        $p['jail'] = $p['seen_jail'] = $to;
        return $by;
    }
    return 0;
}

/** Add smokes, as far as the day's limit allows. How many went in. */
function inside_smokes(array &$p, int $n): int
{
    $n = max(0, min($n, MCC_INSIDE_SMOKES_A_DAY - (int)$p['day_smokes']));
    $p['smokes'] += $n;
    $p['day_smokes'] += $n;
    return $n;
}

/**
 * Do one thing in the yard. $turn is the count of things done when the page was drawn: if it has moved on, this is the
 * same press arriving again and nothing happens. $pick and $n are the choices that go with some of them.
 * Returns the outcome card.
 */
function inside_do(int $userid, int $turn, string $do, string $pick = '', int $n = 0): string
{
    global $db;
    return $db->transaction(function () use ($userid, $turn, $do, $pick, $n) {
        $was = $p = inside_open($userid);
        if ((int)$p['jail'] <= 0) {
            return play_outcome('info', 'You are already out', 'There is nothing here for you now.');
        }
        if ((int)$p['turn'] !== $turn) {
            return play_outcome('info', 'Already done', 'That had already happened. This is how things stand now.');
        }
        $said = match ($do) {
            'work' => inside_work($p),
            'lift' => inside_lift($p, $pick),
            'cards' => inside_cards($p, $pick, $n),
            'ally' => inside_ally($p),
            'dig' => inside_dig($p, $pick),
            'break' => inside_break($p),
            'buy' => inside_buy($p, $pick),
            'commissary' => inside_commissary($p),
            default => 'Nobody knows what you mean.',
        };
        if (!str_starts_with($said, '<section')) {               // a plain sentence is a refusal: nothing was changed
            return play_outcome('info', 'Not now', $said);
        }
        $p['turn']++;
        inside_save($p, $was);
        return $said;
    });
}

/** Spend nerve. Null when it was there, or a sentence saying it was not. */
function inside_spend(array &$p, int $nerve, int $smokes = 0): ?string
{
    if ((int)$p['nerve'] < $nerve) {
        return "That takes {$nerve} nerve. You have {$p['nerve']}.";
    }
    if ((int)$p['smokes'] < $smokes) {
        return "That takes {$smokes} smokes. You have {$p['smokes']}.";
    }
    $p['nerve'] -= $nerve;
    $p['smokes'] -= $smokes;
    return null;
}

function inside_work(array &$p): string
{
    $w = MCC_INSIDE_WORK;
    if (($no = inside_spend($p, $w['nerve'])) !== null) {
        return $no;
    }
    $may = max(1, intdiv((int)$p['sentence'] * $w['most'], 100)) - (int)$p['off'];
    $off = $may > 0 ? -inside_time($p, -min($may, max(1, intdiv((int)$p['sentence'] * $w['percent'], 100)))) : 0;
    $p['off'] += $off;
    $p['minutes_off'] += $off;
    $got = inside_smokes($p, $w['smokes']);
    return play_outcome('win', 'A shift in the laundry', ($off > 0 ? "They take {$off} " . ($off === 1 ? 'minute' : 'minutes') . ' off for it' : 'You have had all the time off that good behaviour buys')
        . ($got > 0 ? ", and {$got} smokes come out of a coat pocket." : '. The pockets are empty: you have had all the smokes a day gives.'));
}

function inside_lift(array &$p, string $stat): string
{
    global $db;
    if (!in_array($stat, ['strength', 'agility', 'guard'], true)) {
        return 'Choose what to work on.';
    }
    if (($no = inside_spend($p, MCC_INSIDE_LIFT['nerve'])) !== null) {
        return $no;
    }
    $will = (int)$db->value('SELECT `will` FROM `users` WHERE `userid` = ?', [(int)$p['userid']], 0);
    $gain = round(MCC_INSIDE_LIFT['gain'] * ($will + 20) / 150 * random_int(80, 120) / 100, 2);
    $db->exec("UPDATE `userstats` SET `{$stat}` = `{$stat}` + ? WHERE `userid` = ?", [$gain, (int)$p['userid']]);
    return play_outcome('win', 'An hour in the yard', 'Rusted iron, and no one to spot you.', [$stat => $gain]);
}

function inside_cards(array &$p, string $how, int $n): string
{
    $c = MCC_INSIDE_CARDS;
    if ($how !== 'straight' && $how !== 'palm') {
        return 'Say how you mean to play.';
    }
    if ($n < $c['min'] || $n > $c['max']) {
        return "Stakes are {$c['min']} to {$c['max']} smokes.";
    }
    if ((int)$p['day_smokes'] >= MCC_INSIDE_SMOKES_A_DAY) {
        return 'You have won enough for one day. Nobody will sit down with you until tomorrow.';
    }
    if ((int)$p['smokes'] < $n) {
        return "You have {$p['smokes']} smokes to play with.";
    }
    if (($no = inside_spend($p, $c['nerve'])) !== null) {
        return $no;
    }
    if (random_int(1, 100) <= $c[$how]) {
        $got = inside_smokes($p, $n);
        $p['hands_won']++;
        return play_outcome('win', "{$got} smokes to the good", $how === 'palm' ? 'The queen was up your sleeve. Nobody asks.' : 'Honest cards, and they fell your way.');
    }
    $p['smokes'] -= $n;
    if ($how === 'palm' && random_int(1, 100) <= $c['caught']) {
        $more = inside_time($p, $c['minutes']);
        $p['heat'] = min(MCC_INSIDE_HEAT_MAX, (int)$p['heat'] + 1);
        return play_outcome('lose', 'They saw the card', "You are down {$n} smokes, there is a fight, and the guards write your name down. The heat goes up.", ['jail' => $more]);
    }
    return play_outcome('lose', "{$n} smokes down", 'The other hand was better.');
}

function inside_ally(array &$p): string
{
    $next = MCC_INSIDE_ALLIES[(int)$p['allies']] ?? null;
    if ($next === null) {
        return 'You have all the friends there are to be had in here.';
    }
    if (($no = inside_spend($p, MCC_INSIDE_ALLY_NERVE, $next[1])) !== null) {
        return $no;
    }
    $p['allies']++;
    return play_outcome('win', "{$next[0]} will help you", "{$next[0]} {$next[2]}. That is worth " . MCC_INSIDE_BREAK['ally'] . ' points on the night.');
}

function inside_dig(array &$p, string $how): string
{
    if ($how !== 'careful' && $how !== 'quick') {
        return 'Say how you mean to work.';
    }
    $stage = MCC_INSIDE_PLAN[(int)$p['dug']] ?? null;
    if ($stage === null) {
        return 'The hole is finished. All that is left is to use it.';
    }
    if (($no = inside_spend($p, MCC_INSIDE_DIG[$how], $stage[1])) !== null) {
        return $no;
    }
    $p['dug']++;
    $heard = $how === 'quick' && (int)$p['heat'] < MCC_INSIDE_HEAT_MAX && random_int(1, 100) <= MCC_INSIDE_DIG['noise'];
    $p['heat'] += $heard ? 1 : 0;
    return play_outcome($heard ? 'info' : 'win', 'Done: ' . lcfirst($stage[0]), $heard ? 'But somebody heard, and the guards are looking harder. The heat goes up.' : 'Nobody saw. ' . (count(MCC_INSIDE_PLAN) - (int)$p['dug'] ?: 'No') . ' more to do.');
}

function inside_break(array &$p): string
{
    global $db;
    $b = MCC_INSIDE_BREAK;
    if ((int)$p['dug'] < $b['from']) {
        return 'There is no way out yet. You need at least the first ' . $b['from'] . ' stages.';
    }
    if ((int)$p['tried'] === 1) {
        return 'You have tried once this sentence. They sleep outside your door now.';
    }
    if (($no = inside_spend($p, $b['nerve'])) !== null) {
        return $no;
    }
    $odds = inside_odds($p);
    $out = random_int(1, 100) <= $odds;
    $p['tried'] = 1;
    $p['heat'] = $p['rope'] = 0;
    $friend = (int)$p['allies'] > 0 ? MCC_INSIDE_ALLIES[--$p['allies']][0] : null;
    if (!$out) {
        $more = inside_time($p, inside_caught_minutes((int)$p['sentence']));
        $p['dug'] = max(0, (int)$p['dug'] - $b['from']);
        $p['caught']++;
        return play_outcome('lose', 'The lights come on', "You had {$odds} in 100. They were waiting at the drain. They fill in most of the hole" . ($friend !== null ? " and move {$friend} to another block" : '') . '.', ['jail' => $more]);
    }
    $db->exec("UPDATE `users` SET `jail` = 0, `jail_reason` = '' WHERE `userid` = ? AND `jail` > 0", [(int)$p['userid']]);
    $saved = (int)$p['jail'];
    $p['jail'] = $p['seen_jail'] = $p['dug'] = 0;
    $p['escapes']++;
    wire_post('crime', (int)$p['userid'], "broke out of jail with {$saved} " . ($saved === 1 ? 'minute' : 'minutes') . ' still to serve');
    return play_outcome('jackpot', 'You are out', "You had {$odds} in 100, and it was enough. Wet shoes, a borrowed hat, and {$saved} " . ($saved === 1 ? 'minute' : 'minutes') . ' they will not get back.' . ($friend !== null ? " {$friend} goes the other way at the bridge." : ''));
}

function inside_buy(array &$p, string $what): string
{
    global $db;
    $g = MCC_INSIDE_GOODS[$what] ?? null;
    if ($g === null) {
        return 'Nobody in here sells that.';
    }
    if ($what === 'rope' && (int)$p['rope'] > 0) {
        return 'You have one under the mattress already.';
    }
    if ($what === 'guard' && (int)$p['heat'] === 0) {
        return 'Nobody is watching you. Keep your smokes.';
    }
    $bar = ['coffee' => ['energy', 10, 'energy'], 'book' => ['will', 10, 'will'], 'tape' => ['hp', 20, 'hp']][$what] ?? null;
    if ($bar !== null) {
        if ((int)$p['day_buys'] >= MCC_INSIDE_BUYS_A_DAY) {
            return 'That is all anybody will sell you today.';
        }
        $u = $db->row("SELECT `{$bar[0]}` AS `now`, `max{$bar[0]}` AS `max` FROM `users` WHERE `userid` = ?", [(int)$p['userid']]);
        $add = min(max(1, intdiv((int)$u['max'] * $bar[1], 100)), (int)$u['max'] - (int)$u['now']);
        if ($add <= 0) {
            return 'You have no need of it now.';
        }
    }
    if (($no = inside_spend($p, 0, $g[0])) !== null) {
        return $no;
    }
    if ($bar !== null) {
        $db->exec("UPDATE `users` SET `{$bar[0]}` = LEAST(`max{$bar[0]}`, `{$bar[0]}` + ?) WHERE `userid` = ?", [$add, (int)$p['userid']]);
        $p['day_buys']++;
        return play_outcome('win', $g[1], "It costs you {$g[0]} smokes.", [$bar[2] => $add]);
    }
    if ($what === 'rope') {
        $p['rope'] = 1;
        return play_outcome('win', $g[1], 'Forty feet, tied by somebody who knew how. It goes under the mattress.');
    }
    $p['heat'] = max(0, (int)$p['heat'] - 2);
    return play_outcome('win', $g[1], 'A page goes missing from the night book.');
}

function inside_commissary(array &$p): string
{
    global $db;
    $n = MCC_INSIDE_COMMISSARY['smokes'];
    if ((int)$p['day_smokes'] + $n > MCC_INSIDE_SMOKES_A_DAY) {
        return 'That is more smokes than a day allows. Try tomorrow.';
    }
    $price = inside_price((int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [(int)$p['userid']], 1));
    if (!wallet_take((int)$p['userid'], 'money', $price)) {
        return 'You do not have ' . money_formatter($price) . ' on you.';
    }
    inside_smokes($p, $n);
    return play_outcome('info', "{$n} smokes", 'The guard keeps the change.', ['money' => -$price]);
}

// ---- drawing ---------------------------------------------------------------------------------------------------------

/** The prison, cut through the middle: the cell, the ground, the wall, and as much of the hole as has been dug. */
function inside_scene(array $p): string
{
    $in = (int)$p['jail'] > 0;
    $dug = (int)$p['dug'];
    $heat = (int)$p['heat'];
    $legs = ['M176 150v22', 'M176 172v26h62', 'M238 198h110', 'M348 198h168', 'M516 198h84v-42'];      // the five stages of the way out
    $hole = $plan = '';
    foreach ($legs as $i => $d) {
        $i < $dug ? $hole .= "<path class='hole' d='{$d}'/>" : $plan .= "<path class='plan' d='{$d}'/>";
    }
    $marks = '';                                               // the sentences served, scratched on the wall in fives
    for ($i = 0; $i < min(25, (int)$p['sentences']); $i++) {
        $x = 74 + intdiv($i, 5) * 26 + $i % 5 * 4;
        $marks .= $i % 5 === 4 ? '<path d="M' . ($x - 18) . ' 88l16-10"/>' : "<path d='M{$x} 78v11'/>";
    }
    $lamps = '';
    for ($i = 0; $i < MCC_INSIDE_HEAT_MAX; $i++) {
        $lamps .= "<rect class='" . ($i < $heat ? 'lit' : 'dark') . "' x='" . (393 + $i * 11) . "' y='30' width='8' height='12'/>";
    }
    $figure = $in ? "<g class='man'><circle cx='132' cy='119' r='7'/><path d='M122 114h20M125 113c0-8 14-8 14 0M124 150v-16c0-9 16-9 16 0v16z'/></g>" : '';
    $label = ($in ? 'Your cell' : 'An empty cell') . ", with {$dug} of 5 stages of the way out done and the guards' heat at {$heat} of 5.";
    return "<svg class='in-scene' viewBox='0 0 680 230' role='img' aria-label='" . e($label) . "'>
<rect class='sky' width='680' height='152'/><circle class='moon' cx='606' cy='38' r='15'/><path class='far' d='M470 152V96h26V78h34v30h22V88h40v28h26v-14h32v18h30v32z'/>
" . ($heat > 0 ? "<path class='beam' d='M420 40L" . (300 - $heat * 34) . " 152h" . (30 + $heat * 14) . "z'/>" : '') . "
<path class='block' d='M20 152V34h196v118z'/><path class='room' d='M34 150V50h168v100z'/><path class='tower' d='M396 152l6-104h36l6 104zM386 48V24h68v24zM382 24l38-16 38 16z'/>{$lamps}
<path class='wall' d='M544 152V74h16v78z'/><path class='wire' d='M540 70c3-8 8-8 11 0 3-8 8-8 12 0'/>
<g class='window'><rect x='150' y='62' width='34' height='30'/><path d='M158 62v30M167 62v30M176 62v30'/></g><path class='bunk' d='M46 132h54M46 118v32M100 126v24M48 128c10-5 40-5 50 0'/><g class='marks'>{$marks}</g>{$figure}
<rect class='ground' y='152' width='680' height='78'/><path class='drain' d='M516 190h84M516 206h84'/>{$hole}{$plan}" . ($dug >= 3 ? "<path class='grate' d='M166 148h20l5-8'/>" : "<path class='grate' d='M166 150h20'/>") . '
</svg>';
}
