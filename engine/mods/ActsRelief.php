<?php
declare(strict_types=1);

/**
 * LMCodes: who pays for it (Acts.php). The relief fund, the Don who opens it, the neighbours who help or sell, the hands that put things back, and what the city makes of its Don afterwards.
 *
 * THE DON, if a resident, makes up their mind by their temper, their party, their policy, how bad it is and what the Hall has (act_relief_mind()): how much of the Hall's fund goes to the relief, how
 * soon, and what comes first: guards, blankets or walls. The reasons are kept in st.don, and the page prints them. They may open it a second and a third time when it runs low. Where nobody is
 * Don the form decides, which takes four hours and says a quarter. A PLAYER who is Don is asked nothing, and no dollar leaves their Hall unless they say so (act_player_don()).
 *
 * WHO GIVES. Residents with something to spare, each once and by their temper; residents' companies, each once, a hundredth at most of what is over their floor; any player who wants to
 * (act_give()); and the neighbours. Each other city answers in its own time (act_relief_town()): help, which is money and beds; take, which is beds; sell, which is what is short for more than it is
 * worth, and that goes into their Hall; or none. What the struck city did when it was their turn is one of the reasons.
 *
 * WHERE IT GOES. To residents who do a turn of building, to residents who keep watch, to companies there that sell timber and whatever is short, to neighbours who sell, and to companies that have to
 * mend, whose bills are paid as firm_mend() pays them. When there is none left the building goes on at a crawl, by whoever does it for nothing, and everybody can see that.
 *
 * THE VERDICT is worked out from things that can be counted (act_relief_judge()): how much, how soon, how many blocks are right again, how short things stayed, who still sleeps in a school hall.
 * A stroke of luck is judged by whether it was kept in hand. It is clout for a resident, and points when they stand for the Hall again within the week (act_votes()). A player is not judged.
 *
 * TIME. One small thing every MCC_RELIEF_TICK seconds, by the clock: st.r.k is the last one that was done. A game that stood still does not do more than MCC_RELIEF_LATE of those it missed.
 */
const MCC_RELIEF_TICK = 450;                     // seconds: building, buying, the watch and giving take turns, so each of them is due every half hour
const MCC_RELIEF_EARLY = 8 * 3600;         // hired hands would be done this long before it is over
const MCC_RELIEF_LATE = 16;                      // ticks made up for when the game stood still
const MCC_RELIEF_WAGE = 120;                     // to a resident, for a turn of building...
const MCC_RELIEF_TIMBER = 60;                    // ...and to whoever sold the timber for it
const MCC_RELIEF_CONSTABLE = 110;                // to a resident, for a turn of keeping watch
const MCC_RELIEF_SOUP = 3;                       // for everybody who sleeps in a school hall, every half hour
const MCC_RELIEF_HANDS = 4;                      // the most turns of building in one go
const MCC_RELIEF_CRAWL = 4;                      // without money one turn is done every so many times
const MCC_RELIEF_KEEP = [15, 6000];              // percent of the most the fund ever held, and the most in dollars, that is kept for what the Don puts first
const MCC_RELIEF_RICH = [8000, 5000, 1000];      // dollars on them before anybody asks a resident to give; what they keep whatever happens; the most one of them gives
const MCC_RELIEF_GIVERS = [20, 25];              // residents who give in one act: so many, and so many more for each strength
const MCC_RELIEF_GIVES = ['kind' => 75, 'proud' => 55, 'patient' => 45, 'nervy' => 40, 'hot' => 35, 'cold' => 20, 'sly' => 10];       // in a hundred, by temper
const MCC_RELIEF_ENOUGH = [8000, 8000];           // dollars in the fund, and more for each strength, with which nobody goes round with a hat
const MCC_RELIEF_FIRM = 5000;                    // the most a company gives
const MCC_RELIEF_GRANT = [2500, 20];             // the most a company gets towards mending, and how many of them get something
const MCC_RELIEF_SELLS = 15000;                  // the most one neighbour can make out of one act
const MCC_RELIEF_LINES = 16;                     // lines in the city's record from this part of one act
const MCC_RELIEF_FORM = [4 * 3600, 25];          // a caretaker: how long the form takes, and the percent it says
const MCC_RELIEF_SLOW = ['nervy' => 1800, 'kind' => 3600, 'hot' => 3600, 'patient' => 3 * 3600, 'sly' => 5 * 3600, 'cold' => 6 * 3600, 'proud' => 7 * 3600];       // until a Don opens the Hall's fund
const MCC_RELIEF_AGAIN = 10 * 3600;              // between one time a Don opens it and the next, of which there are three at most
const MCC_RELIEF_FIRST = ['guard' => 'Guards first', 'blankets' => 'Blankets first', 'build' => 'Walls first'];
/** Who sells it at home: kinds of company, and the trade of a resident who does when there is no such company in the city. */
const MCC_RELIEF_FROM = [
    'timber' => [['trucks', 'garage', 'ships', 'mine'], 'docks'], 'beds' => [['laundry', 'trucks'], 'tailor'], 'lamp oil' => [['rig', 'ships', 'trucks'], 'docks'], 'water' => [['brewery', 'trucks'], 'bar'],
    'coal' => [['mine', 'trucks', 'ships'], 'docks'], 'bread' => [['cart', 'brewery'], 'butcher'],
    'the long table' => [['cart', 'brewery', 'club'], 'bar'],
];
/** What a player who is Don may ask for when they open the Hall's fund: what comes first => what the book says. 'open' leaves that to the clerks. */
const MCC_RELIEF_SAYS = ['open' => 'Signed for by the Don', 'guard' => 'Signed for by the Don, guards first', 'blankets' => 'Signed for by the Don, blankets first', 'build' => 'Signed for by the Don, walls first'];
/** What people make of a verdict when that Don stands again, by temper: from so many points up, or down. Of a resident only, and a point or three among many. */
const MCC_RELIEF_VOTES = [
    [6, ['kind' => 3, 'nervy' => 3, 'patient' => 2, 'proud' => 2, 'hot' => 1, 'cold' => 1]],
    [2, ['kind' => 2, 'nervy' => 1, 'patient' => 1, 'proud' => 1]],
    [-1, []],
    [-5, ['kind' => -2, 'nervy' => -1, 'patient' => -1, 'hot' => -1]],
    [-10, ['kind' => -3, 'nervy' => -3, 'patient' => -2, 'hot' => -3, 'proud' => -1, 'cold' => -1]],
];

/* ---- who runs it, and what they think ---- */

/** Who runs the city now: ['id' (0 when nobody was elected), 'name' (whoever is in the chair, or ''), 'player' => bool, 'soul' (a character who minds the chair, or ''), 'party', 'policy', 'fund']. */
function act_don(array $a): array
{
    $c = hall_state()[$a['city']] ?? null;
    if ($c === null) {
        return ['id' => 0, 'name' => '', 'player' => false, 'soul' => '', 'party' => '', 'policy' => 'steady', 'fund' => 0];
    }
    return ['id' => $c['don'], 'name' => $c['runs'], 'player' => $c['don'] > 0 && !resident_named($c['don_name']), 'soul' => (string)$c['soul'],
        'party' => $c['don'] > 0 ? (string)$c['term']['party'] : '', 'policy' => (string)$c['policy'], 'fund' => (int)$c['fund']];
}

function act_relief_temper(int $id): string
{
    global $db;
    return (string)$db->value('SELECT `temper` FROM `v4_residents` WHERE `userid` = ?', [$id], '');
}

/** The reasons worth printing, the weightiest first. */
function act_relief_why(array $why): array
{
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    usort($why, fn (array $x, array $y): int => abs($y[1]) <=> abs($x[1]));
    return $why;
}

/** What a resident Don does with the Hall's fund: ['share' => percent, 'why' => [[words, points], ...], 'wait' => seconds, 'first' => a key of MCC_RELIEF_FIRST]. $t: how they are. */
function act_relief_mind(array $a, array $don, string $t): array
{
    $luck = MCC_ACTS[$a['kind']]['good'];
    $p = $don['party'];
    $c = hall_state()[$a['city']];
    $why = [$luck ? ['It is good news, and good news wants a few constables', 12] : ['It is what a Hall is for', 22]];
    if (!$luck) {
        $why[] = match ($p) {
            'lamp' => ['Their party has always said that nobody should sit in the dark', 10], 'rate' => ['Their party likes to see hands paid, and there are hands to pay', 8],
            'bell' => ['Their party says a city should get up by itself, before the count of ten', -4], 'gate' => ['Their party would sooner spend it on a gate', -7], 'door' => ['Their party has asked what the city gets for it', -6], default => ['', 0],
        };
        $why[] = match ($a['strength']) { 3 => ['Nobody there can remember a worse one', 12], 1 => ['They have seen worse', -5], default => ['', 0] };
        $short = MCC_ACTS[$a['kind']]['short'];
        $short === 'bread' && $why[] = ['A queue for bread goes past the window of the Hall', 5];
    }
    $why[] = match ($t) {
        'kind' => ['The Don knows some of them by name', 12], 'nervy' => ['The Don had the key in their hand before anybody asked', 8], 'hot' => ['The Don signed it standing up', 5], 'proud' => ['The Don would rather it had been managed without', -5],
        'cold' => ['The Don has asked for three estimates', -10], 'sly' => ['The Don wants to know who else is paying', -8], default => ['', 0],
    };
    $why[] = match ($don['policy']) {
        'wage' => ['Fair wages, and this is wages', 5], 'school' => ['The schools are full of people who do not go to school', 4], 'curfew' => ['There is a curfew, and it costs money as it is', -3], default => ['', 0],
    };
    $why[] = $don['fund'] < 15000 ? ['There is hardly anything in the Hall\'s fund', -8] : ($don['fund'] >= 100000 ? ['The Hall\'s fund can stand it', 8] : ['', 0]);
    $c['term']['promise'] !== null && $c['term']['promise'] !== $c['term']['policy'] && $why[] = ['One promise is broken already, and this would make up for it', 4];
    turf_week_left() < 2 * 86400 && $why[] = ['There is an election on Sunday night', $luck ? 4 : 9];
    $why[] = ['How the Don slept', crc32("{$a['st']['seed']}/share/{$don['id']}") % 9 - 4];
    $why = act_relief_why($why);
    $wait = (int)((MCC_RELIEF_SLOW[$t] ?? 3 * 3600) / ($a['strength'] === 3 ? 2 : 1));
    $first = match (true) {
        $luck => in_array($t, ['kind', 'patient'], true) || $p === 'lamp' ? 'blankets' : 'guard', $t === 'hot', $p === 'gate' && $t !== 'kind' => 'guard', $t === 'kind', $t === 'nervy', $p === 'lamp' => 'blankets', default => MCC_ACTS[$a['kind']]['harm'] ? 'build' : 'blankets',
    };
    return ['share' => max(5, min(60, array_sum(array_column($why, 1)))), 'why' => $why, 'wait' => $wait, 'first' => $first];
}

/** Whoever is in the chair now makes up their mind: into st.don, with whoever had it before them kept in st.dons. */
function act_relief_plan(array &$a, int $now): void
{
    $don = act_don($a);
    $was = $a['st']['don'] ?? null;
    if ($was !== null) {
        $a['st']['dons'][] = ['until' => $now] + array_diff_key($was, ['why' => 1]);
    }
    $luck = MCC_ACTS[$a['kind']]['good'];
    if ($don['player']) {
        $mind = ['share' => 0, 'why' => [], 'wait' => 0, 'first' => $luck ? 'guard' : 'blankets'];
    } elseif ($don['id'] > 0) {
        $mind = act_relief_mind($a, $don, act_relief_temper($don['id']));
    } else {
        $mind = ['share' => $luck ? 10 : MCC_RELIEF_FORM[1], 'why' => [['Nobody in particular is in charge, and there is a form for this', $luck ? 10 : MCC_RELIEF_FORM[1]]], 'wait' => MCC_RELIEF_FORM[0], 'first' => $luck ? 'guard' : 'blankets'];
    }
    // had: what the Hall had when they looked, with what has gone to the relief already. opened: how much of it went by their hand
    $a['st']['don'] = ['id' => $don['id'], 'name' => $don['name'], 'player' => $don['player'] ? 1 : 0, 'from' => $was === null ? $a['began'] : $now, 'share' => $mind['share'], 'why' => $mind['why'], 'said' => '', 'at' => $now + $mind['wait'], 'first' => $mind['first'],
        'times' => 0, 'opened' => 0, 'had' => $don['fund'], 'soon' => 0];
}

/* ---- the Hall's fund, and the relief's ---- */

/** Money into a city's Hall, or out of it with an amount below nothing. False, with nothing changed, when it does not hold that much. In a transaction, with everything but the v4_act_ tables behind it. */
function act_relief_hall(int $city, int $amount): bool
{
    global $db;
    if ($amount >= 0) {
        return $amount === 0 || $db->exec('INSERT INTO `v4_hall_fund` (`city`, `balance`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `balance` = `balance` + VALUES(`balance`)', [$city, $amount]) > 0;
    }
    return $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` - ?, `spent` = `spent` + ? WHERE `city` = ? AND `balance` >= ?', [-$amount, -$amount, $city, -$amount]) === 1;
}

function act_relief_balance(int $city): int
{
    global $db;
    return max(0, (int)$db->value('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = ? FOR UPDATE', [$city], 0));
}

/** One piece of it: the act's row is held and read again, $do is done, and what the act remembers is kept with it, all or nothing. What $do returns, or false when the act is over. */
function act_relief_do(array &$a, callable $do): bool
{
    global $db;
    $was = $a;
    return $db->transaction(function () use (&$a, $was, $do): bool {
        $a = $was;
        $row = act_get($a['id'], true);
        if ($row === null || $row['ended'] > 0) {
            return false;
        }
        foreach (['fund', 'short', 'watch', 'carried', 'found'] as $k) {
            $a[$k] = $row[$k];
        }
        act_relief_top($a);
        $did = $do($a);
        act_keep($a);
        return $did;
    });
}

/** On the record, unless this part has said enough by now. */
function act_relief_tell(array &$a, string $key, array $with = [], int $weight = 2, array $more = []): string
{
    $line = act_line($key, "{$a['st']['seed']}/{$key}/" . ($a['st']['r']['said'] ?? 0), $with + ['city' => city_name($a['city'])]);
    if ($line !== '' && ($a['st']['r']['said'] ?? 0) < MCC_RELIEF_LINES) {
        $a['st']['r']['said'] = ($a['st']['r']['said'] ?? 0) + 1;
        act_tell($a, $line, $weight, $more);
    }
    return $line;
}

/** What can be spent on this now: a part of the fund is kept for what the Don puts first. */
function act_relief_spare(array $a, string $for): int
{
    if ($a['kind'] === 'gold' && $for !== 'guard') {     // half of what came in is for those who dig: that is what a claim is paid for
        return max(0, $a['fund'] - intdiv((int)($a['st']['r']['top'] ?? 0), 2));
    }
    return ($a['st']['don']['first'] ?? '') === $for ? $a['fund'] : max(0, $a['fund'] - min(MCC_RELIEF_KEEP[1], intdiv((int)($a['st']['r']['top'] ?? 0) * MCC_RELIEF_KEEP[0], 100)));
}

/** Out of the fund, and $a knows it. */
function act_relief_spend(array &$a, int $amount, string $way, string $note, int $who = 0, int $city = 0): bool
{
    if ($amount < 1 || !act_fund($a['id'], -$amount, $way, $note, $who, $city)) {
        return false;
    }
    $a['fund'] -= $amount;
    return true;
}

function act_relief_got(array &$a, int $amount, string $way, string $note, int $who = 0, int $city = 0): void
{
    act_fund($a['id'], $amount, $way, $note, $who, $city);
    $a['fund'] += $amount;
    act_relief_top($a);
}

/** The most there has been in the fund, whoever put it there: players and people with a claim do so without asking the step. $a['fund'] is as it is in the row. */
function act_relief_top(array &$a): void
{
    if (isset($a['st']['r'])) {
        $a['st']['r']['top'] = max((int)($a['st']['r']['top'] ?? 0), $a['fund']);
    }
}

/** Whether there are jobs of this sort in the stage it is in. */
function act_relief_job(array $a, string $job): bool
{
    return in_array($job, MCC_ACTS[$a['kind']]['stages'][$a['stage']][2] ?? [], true);
}

/* ---- it begins, and goes on ---- */

/** Every other city gets a letter, and answers in its own time. Nobody is asked for anything because of a comet or a good year. */
function act_relief_go(array &$a, int $now): void
{
    global $db;
    $homes = string_homes();
    $a['st']['r'] = ['k' => 0, 'folk' => $homes[$a['city']] ?? 0, 'said' => 0, 'top' => 0];
    $a['st']['ans'] = [];
    if (MCC_ACTS[$a['kind']]['good'] && MCC_ACTS[$a['kind']]['short'] === '') {
        return;
    }
    $rows = [];
    foreach (hall_state() as $c => $x) {
        if ($c !== $a['city']) {
            $rows[crc32("{$a['st']['seed']}/post/{$c}")] = [$a['id'], $c, $x['don'], $x['don'] > 0 && !resident_named($x['don_name']) ? 1 : 0];
        }
    }
    ksort($rows);
    $i = 0;
    $values = [];
    foreach ($rows as $row) {
        array_push($values, ...$row, ...[$now + 2400 + 720 * $i++]);
    }
    if ($rows) {
        $db->run('INSERT INTO `v4_act_towns` (`act`, `city`, `don`, `player`, `next`) VALUES ' . implode(', ', array_fill(0, count($rows), '(?, ?, ?, ?, ?)')), $values);
    }
}

function act_relief_stage(array &$a, string $stage, int $now): void
{
    if (!isset($a['st']['don'])) {
        act_relief_plan($a, $now);
    } elseif (act_relief_job($a, 'build') && ($a['st']['don']['soon'] ?? 0) > $now) {
        $a['st']['don']['soon'] = $now;                  // the bills for the building are on the desk, and the Don may think again
    }
    if ($stage === array_key_last($a['st']['at']) && isset($a['st']['r'])) {
        $a['st']['r']['late'] = act_relief_beds($a);     // from here on they go home, so this is when it can be seen how many nobody found a bed for
    }
}

/** Who sleeps in a school hall now, and how many ever had to sleep somewhere else: [now, all of them]. */
function act_relief_beds(array $a): array
{
    global $db;
    $n = $db->row('SELECT COALESCE(SUM(`state` = 1), 0) AS `in`, COALESCE(SUM(`state` IN (1, 2, 4, 5)), 0) AS `all` FROM `v4_act_folk` WHERE `act` = ?', [$a['id']]);
    return [(int)$n['in'], max((int)$n['all'], $a['st']['r']['beds'][1] ?? 0)];
}

/** One small thing: a Don who has made up their mind, a neighbour who answers, or whatever the clock says is next. */
function act_relief_piece(array &$a, int $now): bool
{
    global $db;
    if (!isset($a['st']['don'], $a['st']['r'])) {
        return false;
    }
    $don = $a['st']['don'];
    if ($don['player'] === 0 && $don['times'] === 0 && $don['at'] <= $now && act_don($a)['id'] === $don['id']) {     // whoever has just come in decides for themselves (act_relief_watch())
        return act_relief_do($a, fn (array &$a): bool => act_relief_open($a, $now));
    }
    $town = $db->row('SELECT * FROM `v4_act_towns` WHERE `act` = ? AND `next` <= ? ORDER BY `next`, `city` LIMIT 1', [$a['id'], $now]);
    if ($town !== null) {
        return act_relief_do($a, fn (array &$a): bool => act_relief_town($a, (int)$town['city'], $now));
    }
    $due = intdiv($now - $a['began'], MCC_RELIEF_TICK);
    if ($a['st']['r']['k'] >= $due) {
        return false;
    }
    $k = max($a['st']['r']['k'] + 1, $due - MCC_RELIEF_LATE);
    return act_relief_do($a, function (array &$a) use ($k, $now): bool {
        $a['st']['r']['k'] = $k;
        match ($k % 4) {
            0 => act_relief_build($a, $k),
            1 => act_relief_buy($a, $k),
            2 => act_relief_watch($a, $k, $now),
            3 => [act_relief_firms(...), act_relief_rich(...), act_relief_firms(...), act_relief_grant(...)][intdiv($k, 4) % 4]($a),
        };
        return true;
    });
}

/* ---- the Don opens the Hall's fund ---- */

function act_relief_open(array &$a, int $now): bool
{
    $don = &$a['st']['don'];
    $first = $don['times'] === 0;
    $share = $first ? $don['share'] : intdiv($don['share'], 2);
    $has = act_relief_balance($a['city']);
    $sum = 10 * intdiv(intdiv($has * $share, 100), 10);
    $don['times']++;
    $don['soon'] = $now + MCC_RELIEF_AGAIN;
    $first && $don['had'] = $has;
    $with = ['don' => $don['name'], 'share' => $share, 'sum' => money_formatter($sum)];
    if ($sum < 100 || !act_relief_hall($a['city'], -$sum)) {
        $first && $don['said'] = act_relief_tell($a, 'relief_hall_bare', $with);
        return true;
    }
    $don['opened'] += $sum;
    $don['when'] ??= $now;
    act_relief_got($a, $sum, 'hall', $don['id'] > 0 ? "{$share} percent of what the Hall had" : "The form says {$share} percent", $don['id'], $a['city']);
    $key = match (true) {
        !$first => $don['id'] > 0 ? 'relief_don_again' : 'relief_form', $don['id'] === 0 => 'relief_form', MCC_ACTS[$a['kind']]['good'] => 'relief_don_luck',
        $share >= 30 => 'relief_don_much', $share >= 15 => 'relief_don_some', default => 'relief_don_little',
    };
    $line = act_relief_tell($a, $key, $with, 2, ['who' => $don['id'], 'amount' => $sum]);
    if ($first) {
        $don['said'] = $line;
        $don['id'] > 0 && !MCC_ACTS[$a['kind']]['good'] && act_relief_tell($a, 'relief_first_' . $don['first'], $with, 1, ['who' => $don['id']]);
    }
    return true;
}

/** Whether they would open it again: it has run low, there is still something to do, and it is not in them to say no a second time. */
function act_relief_again(array $a, int $now): bool
{
    $don = $a['st']['don'];
    $low = $a['fund'] < max(1500, intdiv((int)$a['st']['r']['top'], 8));
    return $low && $don['player'] === 0 && $don['times'] > 0 && $don['times'] < 3 && $don['soon'] <= $now && !MCC_ACTS[$a['kind']]['good'] && $don['share'] >= 15
        && ($a['short'] >= 30 || ($a['st']['r']['left'] ?? 0) > 10);
}

/* ---- the watch, and what has to be looked at every half hour ---- */

/** Constables from the fund, how things stand written down for the verdict, and whether somebody else is in the chair. */
function act_relief_watch(array &$a, int $k, int $now): void
{
    global $db;
    $r = &$a['st']['r'];
    $r['n'] = ($r['n'] ?? 0) + 1;                        // looks, what was short at each of them added up, and how often the fund was empty
    $r['shorts'] = ($r['shorts'] ?? 0) + $a['short'];
    if ($k % 8 === 2) {
        hall_state(true);                                // somebody else may be in the chair by now, here or next door
        $r['beds'] = act_relief_beds($a);
        $sum = $db->row('SELECT COALESCE(SUM(GREATEST(0, `need` - `done`)), 0) AS `left`, COALESCE(SUM(`need`), 0) AS `need`, COALESCE(SUM(`harm`), 0) AS `harm`, COALESCE(SUM(`worst`), 0) AS `worst` FROM `v4_act_blocks` WHERE `act` = ?', [$a['id']]);
        $r['left'] = (int)$sum['left'];
        (int)$sum['worst'] >= 30 && (int)$sum['harm'] === 0 && act_relief_job($a, 'build') && $r['whole'] ??= $now;
        if (empty($r['half']) && (int)$sum['worst'] >= 60 && act_relief_job($a, 'build') && 2 * (int)$sum['harm'] <= (int)$sum['worst']) {
            $r['half'] = 1;
            act_relief_tell($a, 'relief_half');
        }
    }
    $don = act_don(['city' => $a['city']]);
    if ($don['id'] !== $a['st']['don']['id']) {
        act_relief_plan($a, $now);
        !$don['player'] && $don['id'] > 0 && act_relief_tell($a, 'relief_don_new', ['don' => $don['name']], 2, ['who' => $don['id']]);
    } elseif ($don['player']) {                          // what they signed for last, if they have
        $says = array_search((string)$db->value("SELECT `note` FROM `v4_act_money` WHERE `act` = ? AND `way` = 'hall' AND `who` = ? ORDER BY `id` DESC LIMIT 1", [$a['id'], $don['id']], ''), MCC_RELIEF_SAYS, true);
        isset(MCC_RELIEF_FIRST[$says]) && $a['st']['don']['first'] = $says;
    }
    if (act_relief_again($a, $now)) {
        act_relief_open($a, $now);
    }
    // empty, with something to spend it on, and not only because nobody has had time to give anything yet
    $bare = $a['fund'] < MCC_RELIEF_WAGE + MCC_RELIEF_TIMBER && !MCC_ACTS[$a['kind']]['good'] && $r['n'] > 12 && (($r['left'] ?? 0) > 0 || $a['short'] >= 30);
    $r['dry'] = ($r['dry'] ?? 0) + ($bare ? 1 : 0);
    if ($bare && empty($r['bare'])) {
        $r['bare'] = 1;
        act_relief_tell($a, 'relief_empty');
    } elseif (($r['bare'] ?? 0) === 1 && $a['fund'] >= 4000) {
        $r['bare'] = 2;                                  // once is news, and twice is how it is
        act_relief_tell($a, 'relief_filled');
    }
    // a shift is two of them, every hour and a half, where the Don puts guards first, and otherwise one of them twice in a night. More than that would leave nothing for a thief to do
    $first = $a['st']['don']['first'] === 'guard';
    $n = !act_relief_job($a, 'guard') || $r['n'] % ($first ? 3 : 10) !== 1 ? 0 : ($first ? 2 : 1);
    if ($n < 1 || act_relief_spare($a, 'guard') < $n * MCC_RELIEF_CONSTABLE) {
        return;
    }
    $ids = act_relief_hands($a['city'], $n, 'watch');
    if ($ids && act_relief_spend($a, count($ids) * MCC_RELIEF_CONSTABLE, 'pay', count($ids) === 1 ? 'A constable, for a turn on the watch' : 'Two constables, for a turn on the watch', count($ids) === 1 ? (int)array_key_first($ids) : 0, $a['city'])) {
        act_relief_wages($ids, MCC_RELIEF_CONSTABLE);
        act_count($a['id'], 'watch', 1);
        $r['guards'] = ($r['guards'] ?? 0) + 1;
    }
}

/* ---- hands ---- */

/** Residents who live there and are about, not the richest, beginning anywhere: id => name, lowest first. $trade: rather these, and anybody where there are none. Along one index, a few rows at a time. */
function act_relief_hands(int $city, int $n, string $trade = ''): array
{
    global $db;
    $last = (int)$db->value('SELECT MAX(`userid`) FROM `v4_residents`', [], 0);
    $from = random_int(1, max(1, $last));
    $out = [];
    foreach (['>=', '<'] as $side) {
        $left = $n - count($out);
        if ($left > 0) {
            $out += array_column($db->all("SELECT STRAIGHT_JOIN `r`.`userid`, `u`.`username` FROM `v4_residents` AS `r` FORCE INDEX (`at_home`) INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`userid` {$side} ?"
                . ($trade !== '' ? ' AND `r`.`trade` = ?' : '') . " AND `u`.`location` = ? AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`money` < 50000 ORDER BY `r`.`userid` LIMIT {$left}", [$city, $from, ...($trade !== '' ? [$trade] : []), $city]), 'username', 'userid');
        }
    }
    if (!$out && $trade !== '') {
        return act_relief_hands($city, $n);
    }
    ksort($out);
    return $out;
}

/** The same amount to each of them, who come in the order of their numbers. */
function act_relief_wages(array $ids, int $each): void
{
    foreach (array_keys($ids) as $id) {
        wallet_give($id, 'money', $each);
    }
    resident_book('relief', $each * count($ids), count($ids));
}

/**
 * Something is bought in the city itself: from a resident's company that deals in it, or from a resident who does. The money leaves the relief here. Who sold it, or '' when nobody did.
 * $from: a key of MCC_RELIEF_FROM. Companies before people.
 */
function act_relief_order(array &$a, string $from, int $sum, string $way, string $note, int $k): string
{
    global $db;
    [$kinds, $trade] = MCC_RELIEF_FROM[$from];
    $shops = $db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? AND `kind` IN ('" . implode("', '", $kinds) . "') ORDER BY `id`", [$a['city']]);
    $f = $shops ? big_firm((int)$shops[$k % count($shops)]['id']) : null;
    if ($f !== null) {
        if (!act_relief_spend($a, $sum, $way, "{$note}, from {$f['name']}", (int)$f['owner'], $a['city'])) {
            return '';
        }
        $f['till'] += $sum;
        firm_book($f['id'], ['sales' => $sum]);
        if (empty($a['st']['r']['shops'][$f['id']])) {
            $a['st']['r']['shops'][$f['id']] = 1;
            firm_note($f['id'], ['The relief in ' . city_name($a['city']) . ' has ordered ' . ($from === 'the long table' ? 'dinners' : $from) . ' here, and pays on the day.']);
        }
        firm_save($f);
        return $f['name'];
    }
    $who = act_relief_hands($a['city'], 1, $trade);
    if (!$who || !act_relief_spend($a, $sum, $way, $note, array_key_first($who), $a['city'])) {
        return '';
    }
    act_relief_wages($who, $sum);
    return (string)reset($who);
}

/* ---- putting it back ---- */

/**
 * Turns of work on a block: `done` goes up, and what is broken comes down in proportion. In the caller's transaction, which has the act's row. Returns how many of them there was a use for; none on a
 * block that is burning.
 */
function act_rebuild(array $a, int $cell, int $turns): int
{
    global $db;
    $b = $db->row('SELECT `harm`, `need`, `done`, `fire` FROM `v4_act_blocks` WHERE `act` = ? AND `cell` = ? FOR UPDATE', [$a['id'], $cell]);
    if ($b === null || $turns < 1 || (int)$b['fire'] === 1 || (int)$b['harm'] < 1) {
        return 0;
    }
    $left = max(1, (int)$b['need'] - (int)$b['done']);   // something is broken, so there is something to do
    $used = min($turns, $left);
    $harm = (int)ceil((int)$b['harm'] * ($left - $used) / $left);
    $db->exec('UPDATE `v4_act_blocks` SET `done` = `done` + ?, `need` = GREATEST(`need`, `done`), `harm` = ? WHERE `act` = ? AND `cell` = ?', [$used, $harm, $a['id'], $cell]);
    return $used;
}

/** Hired hands do some turns on one block, or a single one for nothing now and then when there is no money. What is begun is finished first. */
function act_relief_build(array &$a, int $k): void
{
    if (!act_relief_job($a, 'build')) {
        return;
    }
    $todo = array_filter(act_blocks($a['id']), fn (array $b): bool => $b['harm'] > 0 && $b['fire'] !== 1);
    if (!$todo) {
        return;
    }
    $left = array_sum(array_map(fn (array $b): int => max(1, $b['need'] - $b['done']), $todo));
    uasort($todo, fn (array $x, array $y): int => [$y['done'] > 0, $x['done'] > 0 ? $x['need'] - $x['done'] : -$x['harm'], $x['cell']] <=> [$x['done'] > 0, $y['done'] > 0 ? $y['need'] - $y['done'] : -$y['harm'], $y['cell']]);
    $b = reset($todo);
    $each = MCC_RELIEF_WAGE + MCC_RELIEF_TIMBER;
    $n = min(MCC_RELIEF_HANDS, 1 + intdiv($left, 40) + ($a['st']['don']['first'] === 'build' ? 1 : 0), intdiv(act_relief_spare($a, 'build'), $each));
    // hired hands are done some hours before it is over, and not sooner: what is left for that long is for whoever turns up
    $ticks = max(1, intdiv($a['ends'] - MCC_RELIEF_EARLY - $a['began'], 4 * MCC_RELIEF_TICK) - intdiv($k, 4));
    if ($n >= 1 && $left < $ticks && intdiv($k, 4) % intdiv($ticks, $left) !== 0) {
        return;
    }
    $n = min($n, (int)ceil($left / $ticks));
    if ($n < 1) {
        if (intdiv($k, 4) % MCC_RELIEF_CRAWL === 0) {
            act_relief_mended($a, $b, act_rebuild($a, $b['cell'], 1));
        }
        return;
    }
    $n = min($n, max(1, $b['need'] - $b['done']));
    $hands = act_relief_hands($a['city'], $n);           // looked for before anything is done, and paid after the timber: companies come before people
    $used = $hands ? act_rebuild($a, $b['cell'], count($hands)) : 0;
    if ($used < 1) {
        return;
    }
    $hands = array_slice($hands, 0, $used, true);
    act_relief_order($a, 'timber', $used * MCC_RELIEF_TIMBER, 'build', "Timber for {$b['name']}", $k);
    if (!act_relief_spend($a, $used * MCC_RELIEF_WAGE, 'build', ($used === 1 ? 'A turn' : "{$used} turns") . " of work at {$b['name']}", $used === 1 ? (int)array_key_first($hands) : 0, $a['city'])) {
        act_no('The wages are not there.');              // it was counted under the lock, so this does not happen; and if it does nobody has worked
    }
    act_relief_wages($hands, MCC_RELIEF_WAGE);
    act_relief_mended($a, $b, $used);
}

/** $b: the block as it was before. A line when a bad one is right again. */
function act_relief_mended(array &$a, array $b, int $used): void
{
    $a['st']['r']['turns'] = ($a['st']['r']['turns'] ?? 0) + $used;
    if ($used > 0 && $b['worst'] >= 50 && $b['need'] - $b['done'] <= $used && ($a['st']['r']['told'] ?? 0) < 3) {
        $a['st']['r']['told'] = ($a['st']['r']['told'] ?? 0) + 1;
        act_relief_tell($a, 'relief_block', ['block' => $b['name']], 1);
    }
}

/* ---- buying what is short ---- */

/** What one point less of being short costs at home, in a city of so many: the bigger the city, the more loads. */
function act_relief_fair(array $a): int
{
    return 40 + intdiv((int)($a['st']['r']['folk'] ?? 0), 15);
}

/** What a neighbour who sells asks for it, in percent of what it costs at home. Always the same for the same neighbour and act. */
function act_relief_price(array $a, int $city, string $temper = ''): int
{
    return $a['st']['price'][$city] ?? 150 + 5 * (crc32("{$a['st']['seed']}/price/{$city}") % 15) + ($temper === 'sly' ? 40 : 0);
}

/** Something hot for everybody in a school hall, from a company of the city that cooks. They are counted once an hour (act_relief_watch()). */
function act_relief_soup(array &$a, int $k): void
{
    $sum = MCC_RELIEF_SOUP * (int)($a['st']['r']['beds'][0] ?? 0);
    if ($sum > 0 && ($sum > act_relief_spare($a, 'blankets') || act_relief_order($a, 'the long table', $sum, 'buy', 'Soup and blankets for the school hall', $k) === '')) {
        $a['st']['r']['hungry'] = ($a['st']['r']['hungry'] ?? 0) + 1;
    }
}

function act_relief_buy(array &$a, int $k): void
{
    global $db;
    if ($a['kind'] === 'good') {                         // nothing is short in a good year, but somebody has to lay the table
        $sum = $a['stage'] === 'feast' ? min($a['fund'], 4 * act_relief_fair($a)) : 0;
        if ($sum >= 50 && ($shop = act_relief_order($a, 'the long table', $sum, 'buy', 'For the long table', $k)) !== '' && empty($a['st']['r']['table'])) {
            $a['st']['r']['table'] = 1;
            act_relief_tell($a, 'relief_table', ['firm' => resident_plain($shop)], 1);
        }
        return;
    }
    act_relief_soup($a, $k);
    $short = MCC_ACTS[$a['kind']]['short'];
    $over = $a['short'] - ($a['st']['don']['first'] === 'blankets' ? 6 : 15);
    if ($short === '' || $over < 1) {
        return;
    }
    // at home as much as there is to be had, which is not much
    $fair = act_relief_fair($a);
    $n = min($a['short'] >= 50 && $a['st']['don']['first'] === 'blankets' ? 2 : 1, intdiv(act_relief_spare($a, 'blankets'), $fair));
    if ($n > 0 && act_relief_order($a, $short, $n * $fair, 'buy', ucfirst($short), $k) !== '') {
        act_count($a['id'], 'short', -$n);
        $over -= $n;
    }
    if ($over < 8 || $k % 8 !== 1) {                    // there is one train an hour
        return;
    }
    // and from the cheapest neighbour that sells, what it costs there
    $sells = [];
    foreach ($db->all("SELECT `city`, `made` FROM `v4_act_towns` WHERE `act` = ? AND `answer` = 'sell'", [$a['id']]) as $t) {
        (int)$t['made'] < MCC_RELIEF_SELLS && $sells[(int)$t['city']] = act_relief_price($a, (int)$t['city']);
    }
    if (!$sells) {
        return;
    }
    asort($sells);
    $city = (int)array_key_first($sells);
    $each = intdiv($fair * $sells[$city], 100);
    $n = min(3, intdiv(act_relief_spare($a, 'blankets'), 8 * $each) + ($a['kind'] !== 'gold' && $a['fund'] >= 4 * $each ? 1 : 0));         // not all of it at once
    if ($n < 1 || !act_relief_spend($a, $n * $each, 'buy', ucfirst($short) . ' from ' . city_name($city) . ", at {$sells[$city]} percent", 0, $city)) {
        return;
    }
    act_relief_hall($city, $n * $each);
    act_count($a['id'], 'short', -$n);
    $db->exec('UPDATE `v4_act_towns` SET `made` = `made` + ? WHERE `act` = ? AND `city` = ?', [$n * $each, $a['id'], $city]);
    if (empty($a['st']['r']['dear'])) {
        $a['st']['r']['dear'] = 1;
        act_relief_tell($a, 'relief_buy', ['short' => $short, 'from' => city_name($city), 'sum' => money_formatter($n * $each)]);
    }
}

/* ---- giving, and being given ---- */

/** Whether there is so much in the fund that nobody would give to it. */
function act_relief_enough(array $a): bool
{
    return $a['fund'] >= MCC_RELIEF_ENOUGH[0] + MCC_RELIEF_ENOUGH[1] * $a['strength'];
}

/** Residents with something to spare are asked, each once, and those who are like that give. From somewhere in the middle to the end, and round again to where it began. */
function act_relief_rich(array &$a): void
{
    global $db;
    $r = &$a['st']['r'];
    $most = MCC_RELIEF_GIVERS[0] + MCC_RELIEF_GIVERS[1] * $a['strength'];
    if (MCC_ACTS[$a['kind']]['good'] || !empty($r['asked']) || ($r['rich'] ?? 0) >= $most || act_relief_enough($a)) {
        return;
    }
    $r['start'] ??= $a['st']['seed'] % max(1, (int)$db->value('SELECT MAX(`userid`) FROM `v4_residents`', [], 1));
    $r['at'] ??= $r['start'];
    $round = $r['round'] ?? 0;
    $rows = $db->all('SELECT STRAIGHT_JOIN `r`.`userid`, `r`.`temper`, `u`.`username`, `u`.`money` FROM `v4_residents` AS `r` FORCE INDEX (`at_home`) INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`userid` > ?' . ($round ? ' AND `r`.`userid` <= ' . (int)$r['start'] : '')
        . ' AND `u`.`location` = ? AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`money` >= ? ORDER BY `r`.`userid` LIMIT 16', [$a['city'], $r['at'], $a['city'], MCC_RELIEF_RICH[0]]);
    $got = $gave = 0;
    foreach ($rows as $u) {
        $id = (int)$u['userid'];
        $r['at'] = $id;
        $dice = crc32("{$a['st']['seed']}/gives/{$id}") % 1000;
        if ($dice >= 10 * ((MCC_RELIEF_GIVES[$u['temper']] ?? 30) + 8 * ($a['strength'] - 1))) {
            continue;
        }
        $sum = min(MCC_RELIEF_RICH[2], intdiv(((int)$u['money'] - MCC_RELIEF_RICH[1]) * (1 + $dice % 3), 100));
        if ($sum >= 20 && wallet_take($id, 'money', $sum)) {
            act_relief_got($a, $sum, 'gift', '', $id, $a['city']);
            $got += $sum;
            if (++$gave >= 4) {
                break;
            }
        }
    }
    if ($gave > 0) {
        resident_book('relief', -$got, $gave);
        $r['rich'] = ($r['rich'] ?? 0) + $gave;
        $r['gifts'] = ($r['gifts'] ?? 0) + $got;
        if ($r['rich'] >= 25 && $r['rich'] - $gave < 25) {
            act_relief_tell($a, 'relief_rich', ['n' => $r['rich'], 'sum' => money_formatter($r['gifts'])], 1);
        }
    }
    if (count($rows) < 16 && $gave < 4) {
        $round ? $r['asked'] = 1 : [$r['round'], $r['at']] = [1, 0];
    }
}

/** Three companies of residents are asked, each once. */
function act_relief_firms(array &$a): void
{
    global $db;
    $r = &$a['st']['r'];
    if (!empty($r['firms_asked']) || MCC_ACTS[$a['kind']]['good'] || act_relief_enough($a)) {
        return;                                          // what they send to a long table is ActsGood.php's
    }
    $ids = array_map('intval', array_column($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? AND `id` > ? ORDER BY `id` LIMIT 3", [$a['city'], $r['firm'] ?? 0]), 'id'));
    foreach ($ids as $id) {
        $r['firm'] = $id;
        $f = big_firm($id);
        if ($f === null || !string_firm_free($id, true)) {
            continue;                                    // a player works there, and the till is their wages
        }
        $sum = min(MCC_RELIEF_FIRM, intdiv(max(0, $f['till'] - big_floor($f)) * (4 + 2 * $a['strength']), 1000));
        if ($sum < 20) {
            continue;
        }
        $f['till'] -= $sum;
        firm_book($id, ['drawn' => $sum]);
        firm_note($id, [money_formatter($sum) . ' went to the relief in ' . city_name($a['city']) . '.']);
        firm_save($f);
        act_relief_got($a, $sum, 'firm', (string)$f['name'], (int)$f['owner'], $a['city']);
        $r['firms'] = ($r['firms'] ?? 0) + 1;
        $r['tills'] = ($r['tills'] ?? 0) + $sum;
        if ($r['firms'] === 10) {
            act_relief_tell($a, 'relief_firms', ['n' => 10, 'sum' => money_formatter($r['tills'])], 1);
        }
    }
    count($ids) < 3 && $r['firms_asked'] = 1;
}

/** The company that is in the worst state in a street that was hit gets something towards mending, and puts as much to it, if it has that over its floor. */
function act_relief_grant(array &$a): void
{
    global $db;
    $r = &$a['st']['r'];
    $done = $r['grants'] ?? [];
    $spare = intdiv(act_relief_spare($a, 'build'), 8);
    if (!MCC_ACTS[$a['kind']]['harm'] || !act_relief_job($a, 'build') || count($done) >= MCC_RELIEF_GRANT[1] || $spare < 200) {
        return;
    }
    $hit = array_filter(act_blocks($a['id']), fn (array $b): bool => $b['worst'] >= 15 && $b['fire'] !== 1);
    $id = 0;
    foreach ($hit ? $db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? AND `cond` < 700 ORDER BY `cond`, `id`", [$a['city']]) : [] as $f) {
        if (!in_array((int)$f['id'], $done, true) && isset($hit[act_cell_firm($a['city'], (int)$f['id'])])) {
            $id = (int)$f['id'];                         // in a street that was hit, and not one that was let go long before
            break;
        }
    }
    $f = $id > 0 ? big_firm($id) : null;
    if ($f === null) {
        return;
    }
    $r['grants'][] = $id;
    $point = firm_gross($f) * 1.6 / 1000;                // what a point of its state costs, as in firm_mend_price()
    $sum = (int)min(MCC_RELIEF_GRANT[0], $spare, ceil($point * min(200, 900 - $f['cond'])));
    $own = string_firm_free($id, true) ? min($sum, max(0, $f['till'] - big_floor($f))) : 0;      // where a player works the till is their wages, and only the relief pays
    $up = min(950 - $f['cond'], (int)floor(($sum + $own) / $point));
    if ($up < 3 || !act_relief_spend($a, $sum, 'grant', "For {$f['name']}, towards mending", (int)$f['owner'], $a['city'])) {
        return;
    }
    $f['cond'] += $up;
    $f['till'] -= $own;
    firm_book($id, ['other' => $sum, 'upkeep' => $sum + $own]);
    firm_note($id, ['The relief gave ' . money_formatter($sum) . ' towards putting the place right' . ($own > 0 ? ', and the till gave ' . money_formatter($own) : '') . '.']);
    firm_save($f);
}

/* ---- the neighbours ---- */

/** How many people a city can put up, by how many live in it. */
function act_relief_room(int $city): int
{
    return max(4, min(60, intdiv(string_homes()[$city] ?? 0, 25)));
}

/** What speaks for doing something and what against: [points, [[words, points], ...], how the Don is, whether they have an eye on a price]. A few small queries. */
function act_relief_score(array $a, int $city): array
{
    global $db;
    $c = hall_state()[$city];
    $to = city_name($a['city']);
    $short = MCC_ACTS[$a['kind']]['short'];
    $party = $c['don'] > 0 ? (string)$c['term']['party'] : '';
    $temper = $c['don'] > 0 ? act_relief_temper($c['don']) : '';
    $why = [];
    if ($c['don'] > 0) {
        $why[] = match ($party) {
            'lamp' => ['Their party has said for years that nobody should be left outside', 20], 'rate' => ['Their party knows what a day without work is', 12], 'bell' => ['Their party likes a fair fight, and this is not one', 5],
            'gate' => ['Their party thinks that what is outside the gate should stay there', -20], 'door' => ['Their party has asked the price of ' . $short . ' over there', -10], default => ['', 0],
        };
        $why[] = match ($temper) {
            'kind' => ['The Don had a hat round before lunch', 22], 'hot' => ['The Don had their coat on already', 8], 'proud' => ['The Don likes to be seen helping', 10], 'patient' => ['The Don has seen a few of these, and they pass sooner with company', 5],
            'nervy' => ['The Don would like to keep what there is, in case it comes this way', -10], 'cold' => ['The Don has asked whether it is catching', -14], 'sly' => ['The Don can count, and has', -14], default => ['', 0],
        };
    } else {
        $why[] = ['Nobody in particular is in charge, and the form has a box for this', 6];
    }
    $why[] = match ($c['policy']) {
        'amnesty' => ['There is an amnesty on, and it has put people in the mood', 6], 'wage' => ['Fair wages there, and something left at the end of the week', 6], 'port' => ['It is a free port, and things come and go', 4],
        'school' => ['The school has collected for it', 4], 'curfew' => ['There is a curfew, and carts need a pass', -9], 'season' => ['It is open season there, and everybody is looking after their own', -5], default => ['', 0],
    };
    $mood = big_pulse($city)['state'];
    $mood !== 'even' && $why[] = $mood === 'boom' ? ['Trade is good, and there is something to spare', 10] : ['Trade is bad enough there as it is', -14];
    $why[] = $c['fund'] >= 50000 ? ['There is money in the Hall', 9] : ($c['fund'] < 15000 ? ['There is hardly anything in the Hall', -18] : ['', 0]);
    // what the other did when it was them
    $then = $db->row('SELECT `t`.`answer` FROM `v4_act` AS `x` INNER JOIN `v4_act_towns` AS `t` ON `t`.`act` = `x`.`id` AND `t`.`city` = ? WHERE `x`.`city` = ? AND `x`.`ended` > 0 AND `t`.`player` = 0 ORDER BY `x`.`ended` DESC LIMIT 1', [$a['city'], $city]);
    $why[] = match ((string)($then['answer'] ?? '')) {
        'help' => ["When it was them, {$to} helped", 18], 'take' => ["When it was them, {$to} made up beds", 9], 'sell' => ["When it was them, {$to} sold them things at a price they have not forgotten", -16], 'none' => ["When it was them, {$to} sent its regrets", -9], default => ['', 0],
    };
    $hate = $db->value('SELECT 1 FROM `v4_resident_gangs` AS `x` INNER JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = `x`.`foe` AND `y`.`city` = ? WHERE `x`.`city` = ? AND `x`.`foe` > 0 LIMIT 1', [$a['city'], $city]) !== null;
    $hate && $why[] = ["A gang there has not forgiven one from {$to}", -7];
    if (!MCC_ACTS[$a['kind']]['good']) {
        $why[] = match ($a['strength']) { 3 => ['It could be seen from there', 10], 1 => ['It did not look like much from there', -5], default => ['', 0] };
        $why[] = $a['short'] >= 60 ? ['People have come over to ask for ' . $short, 6] : ['', 0];
    } else {
        $why[] = ['Nobody ever sent blankets to people who found gold', -25];
    }
    $why[] = ['What was in the morning post', crc32("{$a['st']['seed']}/{$city}/{$c['don']}") % 13 - 6];
    $why = act_relief_why($why);
    return [array_sum(array_column($why, 1)), $why, $temper, $temper === 'sly' || $party === 'door' || ($temper === 'cold' && $c['fund'] < 40000)];
}

/** What comes of so many points. $price: whether they have an eye on one; $short: whether there is anything to sell. */
function act_relief_answer(int $score, bool $don, bool $price, bool $short): string
{
    return match (true) {
        !$don => $score >= 14 ? 'help' : ($score >= -4 ? 'take' : 'none'),
        $price && $short && $score < 34 && $score >= -45 => 'sell',
        $score >= 24 => 'help', $score >= 6 => 'take', $short && $score >= -6 => 'sell', default => 'none',
    };
}

/** One neighbour looks at it, for the first time or again. The act's row is held. */
function act_relief_town(array &$a, int $city, int $now): bool
{
    global $db;
    $g = $db->row('SELECT * FROM `v4_act_towns` WHERE `act` = ? AND `city` = ?', [$a['id'], $city]);
    $c = hall_state()[$city] ?? null;
    $player = $c !== null && $c['don'] > 0 && !resident_named($c['don_name']);
    $set = ['next' => $now + 12 * 3600 + crc32("{$a['id']}/{$city}") % 3600];
    $was = (string)$g['answer'];
    if ($c === null) {
        $set['answer'] = 'none';
    } elseif ($player && act_trouble($city)) {           // the clerks have their own to look after. What a player has said themselves stands, and nobody is sent there for as long as it lasts
        if ((int)$g['player'] !== 2 || (int)$g['don'] !== $c['don']) {
            $set += ['don' => $c['don'], 'player' => 1, 'answer' => 'none', 'score' => -50, 'why' => json_encode([['They have trouble of their own', -50]]), 'said' => '', 'room' => 0];
        }
    } elseif ($player) {                                 // nobody asks them, and nothing is taken from their Hall. The clerks find beds for a fair share
        if ((int)$g['player'] !== 2 || (int)$g['don'] !== $c['don']) {
            $set += ['don' => $c['don'], 'player' => 1, 'answer' => 'take', 'score' => 0, 'why' => json_encode([['The clerks found some beds without troubling the Don', 0]]), 'said' => '', 'room' => intdiv(act_relief_room($city) + 1, 2)];
        }
    } else {
        $set += ['don' => $c['don'], 'player' => 0] + act_relief_reply($a, $g, $c, $city);
    }
    $answer = (string)($set['answer'] ?? $was);
    if ($answer === 'help' && !$player && $c !== null) {
        $set['gave'] = (int)$g['gave'] + act_relief_send($a, $g, $c, $city, (int)$set['score']);
    }
    $with = ['city' => (string)($c['name'] ?? ''), 'to' => city_name($a['city']), 'don' => (string)($c['don_name'] ?? ''), 'short' => MCC_ACTS[$a['kind']]['short'], 'sum' => money_formatter((int)($set['gave'] ?? 0) - (int)$g['gave']), 'price' => $a['st']['price'][$city] ?? 100];
    if ($answer !== $was && !$player && $c !== null) {
        $key = $answer === 'none' && !empty($set['busy']) ? 'town_busy' : ($c['don'] > 0 ? 'town_' : 'town_form_') . $answer;
        $line = act_line($key, "{$a['st']['seed']}/{$key}/" . count(array_keys($a['st']['ans'] ?? [], $answer, true)), $with);
        $set['said'] = substr($line, 0, 255);
        $say = $was === '' ? $line : act_line('town_turn', "{$a['st']['seed']}/{$city}", ['was' => $was === 'take' ? 'beds' : ($was === 'sell' ? $with['short'] . ', for a price' : ($was === 'none' ? 'nothing' : $was)),
            'now' => $answer === 'take' ? 'beds' : ($answer === 'sell' ? $with['short'] . ', for a price' : ($answer === 'none' ? 'nothing' : $answer)), 'don' => $c['don_name'] ?: 'The caretaker'] + $with);
        // on that city's record: help and a price are news, the rest is a line for whoever looks, and a dozen forms are one line
        $form = $c['don'] === 0;
        if ($say !== '' && ($a['st']['r']['towns'] ?? 0) < 8 && !($form && !empty($a['st']['r']['form'])) && ($answer !== 'none' || $c['don'] > 0)) {
            $a['st']['r']['towns'] = ($a['st']['r']['towns'] ?? 0) + 1;
            $form && $a['st']['r']['form'] = 1;
            power_note('hall', 'act', $say, ['weight' => in_array($answer, ['help', 'sell'], true) ? 2 : 1, 'city' => $city, 'who' => $c['don'], 'amount' => (int)($set['gave'] ?? 0) - (int)$g['gave']]);
        }
    }
    unset($set['busy']);
    if ($answer !== ($a['st']['ans'][$city] ?? '')) {
        $a['st']['ans'][$city] = $answer;                // and the shops there have heard it by now
        string_pulse_again($city);
    }
    $db->exec('UPDATE `v4_act_towns` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `act` = ? AND `city` = ?', [...array_values($set), $a['id'], $city]);
    return true;
}

/** What a city run by a resident or by nobody says: the columns of its row. They change their mind once, and a new Don may again. */
function act_relief_reply(array &$a, array $g, array $c, int $city): array
{
    if (act_trouble($city)) {
        return ['answer' => 'none', 'score' => -50, 'why' => (string)json_encode([['They have trouble of their own', -50]]), 'room' => 0, 'busy' => 1];
    }
    [$score, $why, $temper, $price] = act_relief_score($a, $city);
    $answer = act_relief_answer($score, $c['don'] > 0, $price, MCC_ACTS[$a['kind']]['short'] !== '');
    $was = (string)$g['answer'];
    if ($was !== '' && $answer !== $was) {
        $new = (int)$g['don'] !== $c['don'];
        if (!$new && (!empty($a['st']['turn'][$city]) || abs($score - (int)$g['score']) < 6)) {
            $answer = $was;
        } else {
            $a['st']['turn'][$city] = 1;
        }
    }
    $answer === 'sell' && $a['st']['price'][$city] ??= act_relief_price($a, $city, $temper);
    return ['answer' => $answer, 'score' => $score, 'why' => firm_pack($why), 'room' => in_array($answer, ['help', 'take'], true) ? max((int)$g['took'], act_relief_room($city)) : (int)$g['took']];
}

/** Money and a few carts from a neighbour's Hall: once, and half as much again when the relief there has run dry. Returns how much. */
function act_relief_send(array &$a, array $g, array $c, int $city, int $score): int
{
    $before = (int)$g['gave'];
    if ($before > 0 && ($a['fund'] > 2000 || ($a['st']['sent'][$city] ?? 0) >= 2)) {
        return 0;
    }
    $percent = $c['don'] > 0 ? max(5, min(12, 4 + intdiv($score, 8))) : 5;
    $sum = 10 * intdiv(intdiv(act_relief_balance($city) * $percent, $before > 0 ? 200 : 100), 10);
    if ($sum < 100 || !act_relief_hall($city, -$sum)) {
        return 0;
    }
    $a['st']['sent'][$city] = ($a['st']['sent'][$city] ?? 0) + 1;
    act_relief_got($a, $sum, 'town', 'From the Hall in ' . $c['name'], $c['don'], $city);
    MCC_ACTS[$a['kind']]['short'] !== '' && act_count($a['id'], 'short', -3);
    return $sum;
}

/* ---- it is over ---- */

/** Points for somebody who ran it, and why: [-10 to 10, [[words, points], ...]]. $don: st.don or one of st.dons. Only things that anybody could have counted. */
function act_relief_judge(array $a, array $don): array
{
    global $db;
    $r = $a['st']['r'];
    $luck = MCC_ACTS[$a['kind']]['good'];
    $n = max(1, (int)($r['n'] ?? 0));
    $short = MCC_ACTS[$a['kind']]['short'] !== '' ? intdiv((int)($r['shorts'] ?? 0), $n) : null;
    $looted = (int)$db->value("SELECT COALESCE(SUM(`n`), 0) FROM `v4_act_hands` WHERE `act` = ? AND `job` = 'loot'", [$a['id']], 0) + (int)($a['st']['town']['tills'] ?? 0);
    [$in, $all] = $r['late'] ?? $r['beds'] ?? [0, 0];
    $why = [];
    if ($luck) {
        $watch = $a['watch'] / max(1, $n / 2);           // turns of it an hour
        $why[] = match (true) { $watch >= 1.2 => ['There was a constable wherever two people stood', 3], $watch >= 0.55 => ['Somebody kept an eye on things', 2], $watch >= 0.12 => ['There was a constable. One', 0], default => ['Nobody kept an eye on anything', -3] };
        $why[] = match (true) { $looted === 0 => ['Nothing went missing that anybody has asked for', 2], $looted <= 5 => ['A few tills were lighter afterwards', 0], $looted <= 15 => ['Tills were emptied while people looked the other way', -2], default => ['It was a good week for thieves', -4] };
        $short !== null && $why[] = match (true) { $short <= 25 => ['Whoever came found a bed', 2], $short <= 50 => ['', 0], default => ['People who came for gold slept on stairs', -3] };
        $all > 0 && $in * 3 > $all && $why[] = ['Some of them are still on the stairs', -1];
        $why[] = match (true) { $don['opened'] === 0 => ['They put nothing aside for it', -1], $don['opened'] * 4 <= max(1, $don['had']) => ['It cost the Hall little', 1], default => ['It cost the Hall more than it need have', -1] };
        $a['kind'] === 'good' && $why[] = !empty($r['table']) ? ['There was a long table, and enough on it', 2] : ['The long table was short', -1];
        $why = act_relief_why($why);
        return [max(-10, min(10, array_sum(array_column($why, 1)))), $why];
    }
    $share = $don['had'] > 0 ? intdiv(100 * $don['opened'], $don['had']) : null;
    $why[] = match (true) {
        $share === null => ['There was nothing in the Hall to open', 0], $share >= 45 => ["They opened {$share} percent of the Hall's fund", 2], $share >= 25 => ["They opened {$share} percent of the Hall's fund", 1],
        $share >= 12 => ["They opened {$share} percent of the Hall's fund", 0], $share > 0 => ["They opened {$share} percent of the Hall's fund, and that is a small number", -2], default => ['The Hall\'s fund stayed shut', -4],
    };
    if (isset($don['when'])) {
        $h = intdiv($don['when'] - $don['from'], 3600);
        $why[] = match (true) { $h < 2 => ['It was open before the first of them had sat down', 1], $h < 6 => ['It took them some hours to find the key', 0], default => ["It took them {$h} hours to open it", -2] };
    }
    $sum = $db->row('SELECT COALESCE(SUM(`harm`), 0) AS `harm`, COALESCE(SUM(`worst`), 0) AS `worst`, COALESCE(SUM(`worst` >= 10), 0) AS `hit`, COALESCE(SUM(`worst` >= 10 AND `harm` = 0), 0) AS `right` FROM `v4_act_blocks` WHERE `act` = ?', [$a['id']]);
    if ((int)$sum['hit'] > 0) {
        $right = 100 - intdiv(100 * (int)$sum['harm'], max(1, (int)$sum['worst']));
        $words = number_format((int)$sum['right']) . ' of ' . number_format((int)$sum['hit']) . ' broken blocks are right again';
        $why[] = [$words, match (true) { $right >= 95 && ($r['whole'] ?? $a['ends']) < $a['ends'] - intdiv($a['ends'] - $a['began'], 5) => 3, $right >= 90 => 2, $right >= 65 => 1, $right >= 45 => 0, $right >= 25 => -2, default => -4 }];
    }
    if ($short !== null) {
        $of = MCC_ACTS[$a['kind']]['short'];
        [$was, $little] = $of === 'beds' ? ['were', 'few'] : ['was', 'little'];
        $why[] = match (true) {
            $short <= 12 => ["There {$was} enough {$of} most of the time", 2], $short <= 20 => ["There {$was} enough {$of}, on most days", 1], $short <= 30 => ["There {$was} some {$of}, if one got up early", 0],
            $short <= 45 => ["There {$was} too {$little} {$of}, for too long", -2], default => ["There {$was} next to no {$of}", -3],
        };
    }
    if ($all >= 5) {
        $why[] = match (true) { $in * 4 <= $all => ['Nearly everybody had a proper bed before the end', 1], $in * 2 <= $all => ['', 0], default => [number_format($in) . ' were in the school hall to the last', -2] };
        ($r['hungry'] ?? 0) >= 12 && $why[] = ['There was no soup in the school hall for ' . intdiv((int)$r['hungry'], 2) . ' hours', -1];
    }
    // who they thought of first, and whether they were right
    if ($don['first'] === 'guard') {
        $why[] = $short !== null && $short > 30 ? ['They paid for guards while people queued', -2] : ($looted <= 5 ? [$looted === 0 ? 'They put guards out, and the tills stayed shut' : 'They put guards out, and most of the tills stayed shut', 1] : ['', 0]);
    } elseif ($don['first'] === 'blankets') {
        $why[] = $looted > 15 ? ['They thought of blankets, and thieves thought of tills', -1] : ['They thought of blankets first', 1];
    } else {
        $why[] = $all >= 5 && $in * 2 > $all ? ['They put walls up while people had no beds', -1] : ['', 0];
    }
    $dry = intdiv((int)($r['dry'] ?? 0), 2);
    $dry >= 8 && $why[] = ["The relief stood empty for {$dry} hours", $dry >= 24 ? -3 : -1];
    $why = act_relief_why($why);
    return [max(-10, min(10, array_sum(array_column($why, 1)))), $why];
}

/** Whoever had it longest is judged, if a resident who is still about; and what is left goes to the Hall. */
function act_relief_over(array &$a, string $how): void
{
    global $db;
    if (!isset($a['st']['don'], $a['st']['r'])) {
        return;
    }
    $now = time();
    $end = max($a['began'] + 1, $how === 'stopped' ? $now : $a['ends']);
    $dons = array_filter([...($a['st']['dons'] ?? []), $a['st']['don'] + ['until' => $end]], fn (array $d): bool => $d['id'] > 0);
    usort($dons, fn (array $x, array $y): int => $y['until'] - $y['from'] <=> $x['until'] - $x['from']);
    $don = $dons[0] ?? null;
    // one that was cut short in its first half says nothing about anybody
    if ($don !== null && $don['player'] === 0 && resident_is($don['id']) && 2 * ($end - $a['began']) >= $a['ends'] - $a['began']) {
        [$score, $why] = act_relief_judge($a, $don);
        $clout = $score < 0 && string_backed([$don['id']]) ? 0 : (int)round(1.5 * $score);      // the word of a player who stands behind them would fall with them
        $a['st']['verdict'] = ['id' => $don['id'], 'name' => $don['name'], 'score' => $score, 'clout' => $clout, 'why' => $why];
        $a['don'] = $don['id'];
        $a['verdict'] = $score;
        sway_give($don['id'], $clout);
        $db->exec('UPDATE `v4_act` SET `don` = ?, `verdict` = ? WHERE `id` = ?', [$don['id'], $score, $a['id']]);
        $key = MCC_ACTS[$a['kind']]['good'] ? 'verdict_luck_' . ($score >= 3 ? 'good' : ($score > -3 ? 'even' : 'poor')) : 'verdict_' . match (true) { $score >= 6 => 'high', $score >= 2 => 'good', $score >= -1 => 'even', $score >= -5 => 'poor', default => 'low' };
        act_tell($a, act_line($key, (string)$a['st']['seed'], ['don' => $don['name'], 'city' => city_name($a['city'])]), abs($score) >= 6 ? 3 : 2, ['who' => $don['id']]);
    }
    $left = (int)$db->value('SELECT `fund` FROM `v4_act` WHERE `id` = ?', [$a['id']], 0);
    if ($left > 0 && act_relief_hall($a['city'], $left) && act_fund($a['id'], -$left, 'back', 'What was left, to the Hall', 0, $a['city'])) {
        $a['fund'] = 0;
        $left >= 1000 && act_tell($a, act_line('relief_back', (string)$a['st']['seed'], ['city' => city_name($a['city']), 'sum' => money_formatter($left)]), 1, ['amount' => $left]);
    }
    string_pulse_again(...array_keys($a['st']['ans'] ?? []));
}

/* ---- what the rest of the game asks ---- */

/** What voters of each temper make of how this resident ran the last disasters or strokes of luck that came over their city: temper => points, for hall_poll_city(). The last two, for a week. */
function act_votes(int $don, ?int $now = null): array
{
    global $db;
    static $said = null;
    static $at = 0;
    $now ??= time();
    if ($said === null || abs($now - $at) > 300) {
        $at = $now;
        $said = [];
        foreach ($db->all('SELECT `don`, `verdict` FROM `v4_act` WHERE `ended` > ? AND `don` > 0 ORDER BY `id` DESC LIMIT 100', [$now - 7 * 86400]) as $r) {
            count($said[(int)$r['don']] ?? []) < 2 && $said[(int)$r['don']][] = (int)$r['verdict'];
        }
    }
    $votes = [];
    foreach ($said[$don] ?? [] as $score) {
        if ($score < 0 && string_backed([$don])) {
            continue;
        }
        foreach (MCC_RELIEF_VOTES as [$from, $points]) {
            if ($score >= $from) {
                foreach ($points as $temper => $n) {
                    $votes[$temper] = max(-4, min(4, ($votes[$temper] ?? 0) + $n));
                }
                break;
            }
        }
    }
    return $votes;
}

/** What the relief is to trade: in the city itself, where it is spent, and in those that help or sell. No query. */
function act_relief_reasons(array $a, int $city): array
{
    if ($city === $a['city']) {
        $top = (int)($a['st']['r']['top'] ?? 0);
        return match (true) { MCC_ACTS[$a['kind']]['good'] || $top < 1000 => [], $a['fund'] >= 1000 => [['The relief pays wages, and wages are spent by the evening', 8]], default => [['The relief has run out, and so has what it paid for', -4]] };
    }
    $to = city_name($a['city']);
    $short = MCC_ACTS[$a['kind']]['short'];
    return match ($a['st']['ans'][$city] ?? '') {
        'help' => [["Carts are being loaded for {$to}, and loaders eat", 5]], 'take' => [["Guests from {$to}, and every one of them needs a kettle", 4]], 'sell' => [[ucfirst($short) . " goes to {$to}, for more than it is worth", 10]], default => [],
    };
}

/* ---- what a player can do about it ---- */

/**
 * A player who is Don of the struck city opens 10, 25 or 50 percent of the Hall's fund to the relief, once a day. $what: a key of MCC_RELIEF_SAYS, what should come first. It costs and earns them
 * nothing, and nobody judges it. Why not, or null.
 */
function act_player_don(int $userid, int $city, string $what, int $percent): ?string
{
    global $db;
    if (!in_array($percent, [10, 25, 50], true) || !isset(MCC_RELIEF_SAYS[$what])) {
        return 'The clerk has a form for ten, twenty-five and fifty percent, and for nothing else.';
    }
    $id = (int)$db->value('SELECT `id` FROM `v4_act` WHERE `slot` = ?', ["city:{$city}"], 0);      // before the transaction, so that everything in it is read as of the lock
    try {
        return $db->transaction(function () use ($db, $userid, $city, $what, $percent, $id): ?string {
            $a = act_get($id, true);
            if ($a === null || $a['ended'] > 0) {
                act_no('There is no relief in that city, because there is nothing the matter with it.');
            }
            if (hall_office($userid, $city) === null || resident_is($userid)) {
                act_no('Only the Don can sign for that.');
            }
            if ($db->value("SELECT 1 FROM `v4_act_money` WHERE `act` = ? AND `way` = 'hall' AND `who` = ? AND `at` >= ? LIMIT 1", [$a['id'], $userid, (int)strtotime(date('Y-m-d') . ' 00:00:00')]) !== null) {
                act_no('You have signed for that today. The clerk will have another form tomorrow.');
            }
            $sum = intdiv(act_relief_balance($city) * $percent, 100);
            if ($sum < 100 || !act_relief_hall($city, -$sum)) {
                act_no('There is next to nothing in the Hall\'s fund.');
            }
            act_fund($a['id'], $sum, 'hall', MCC_RELIEF_SAYS[$what], $userid, $city);
            return null;
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
}

/** A player who is Don of another city says what it does: 'help' (ten percent of that Hall's fund, once, and beds), 'take' (beds) or 'none'. It costs and earns them nothing. Why not, or null. */
function act_player_town(int $userid, int $act, string $answer): ?string
{
    global $db;
    if (!in_array($answer, ['help', 'take', 'none'], true)) {
        return 'Say it so that the clerk understands.';
    }
    $city = (int)$db->value('SELECT `city` FROM `v4_hall_terms` WHERE `week` = ? AND `userid` = ? AND `ousted` = 0 LIMIT 1', [turf_week(), $userid], 0);
    $room = act_relief_room($city);
    try {
        return $db->transaction(function () use ($db, $userid, $act, $answer, $city, $room): ?string {
            $a = act_get($act, true);
            if ($a === null || $a['ended'] > 0) {
                act_no('They have got over it.');
            }
            if ($city === $a['city']) {
                act_no('It is your own city. Look in at the Hall there.');
            }
            if ($city === 0 || hall_office($userid, $city) === null || resident_is($userid)) {
                act_no('You are not Don anywhere that they have written to.');
            }
            $g = $db->row('SELECT `answer`, `gave`, `took`, `player` FROM `v4_act_towns` WHERE `act` = ? AND `city` = ?', [$act, $city]);
            if ($g === null) {
                act_no('They have not asked anybody for anything.');
            }
            $sum = 0;
            if ($answer === 'help' && (int)$g['gave'] === 0) {
                $sum = intdiv(act_relief_balance($city), 10);
                if ($sum < 100 || !act_relief_hall($city, -$sum)) {
                    act_no('There is next to nothing in your Hall\'s fund. They would be glad of the beds.');
                }
                act_fund($act, $sum, 'town', 'From the Hall in ' . city_name($city), $userid, $city);
            }
            $db->exec("UPDATE `v4_act_towns` SET `don` = ?, `player` = 2, `answer` = ?, `score` = 0, `why` = '[]', `said` = '', `gave` = `gave` + ?, `room` = ?, `next` = ? WHERE `act` = ? AND `city` = ?",
                [$userid, $answer, $sum, $answer === 'none' ? (int)$g['took'] : max($room, (int)$g['took']), min(time(), $a['next']), $act, $city]);
            return null;
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
}

/** Any player gives to the relief of a city, wherever they are. It cannot be taken back. Why not, or null. */
function act_give(int $userid, int $act, int $amount): ?string
{
    global $db;
    if ($amount < MCC_HALL_GIFT_MIN) {
        return 'The clerk does not open the book for less than ' . money_formatter(MCC_HALL_GIFT_MIN) . '.';
    }
    if ($amount > 1000000000) {
        return 'That does not fit into the book.';
    }
    try {
        return $db->transaction(function () use ($db, $userid, $act, $amount): ?string {
            $a = act_get($act, true);
            if ($a === null || $a['ended'] > 0) {
                act_no('It is over, and the book is closed.');
            }
            $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], '');
            if (!wallet_take($userid, 'money', $amount)) {
                act_no('You do not have that much on you.');
            }
            act_fund($act, $amount, 'gift', '', $userid, $a['city']);
            $before = (int)$db->value("SELECT COALESCE(SUM(`amount`), 0) FROM `v4_act_money` WHERE `act` = ? AND `way` = 'gift' AND `who` = ?", [$act, $userid], 0) - $amount;
            if ($before < 10000 && $before + $amount >= 10000) {         // once for each giver, however they divide it
                act_tell($a, act_line('relief_gift', "{$act}/{$userid}", ['name' => $name, 'sum' => money_formatter($before + $amount), 'city' => city_name($a['city'])]), 2, ['who' => $userid, 'amount' => $before + $amount]);
            }
            return null;
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
}
