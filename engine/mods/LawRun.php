<?php
declare(strict_types=1);

/**
 * LMCodes: skipping bail. The bondsman, Ottoline Crabbe, sends one of four people, and they come up behind.
 *
 * Between you and them there are streets, MCC_RUN_GAP to start with. They gain one every MCC_RUN_STEP hours (never more
 * than two between one visit and the next, however long that is, so nobody is caught by being away), and one when you do
 * something loud. You gain by leaving the city, laying a false trail or paying to hear where they are. Stay ahead for
 * MCC_RUN_COLD days and the case goes cold. When the last street has gone they are at the door, and the clock stops
 * until you answer it: fight, use the window, or go quietly. See the same one off twice and nobody else will take the job.
 *
 * It pays 5% more on crimes, for the name, and nothing else. Caught, it is the bail money and one more thing for the jury.
 */
const MCC_RUN_GAP = 6;
const MCC_RUN_STEP = 9;                              // hours
const MCC_RUN_COLD = 4;                              // days
const MCC_RUN_TRAIL = [62, 2];                       // percent, on agility; streets gained. One is lost if it does not work
const MCC_RUN_TIP = 2.5;                             // percent of a day's work, for one street
const MCC_RUN_TRIP = [2, 12];                        // streets gained by leaving the city, and the hours before it works again
const MCC_RUN_LOUD = 7200;                           // seconds between two times that being loud costs a street
const MCC_RUN_BAIL = 8;                              // percent of a day's work, out of the pocket, when they bring you in
const MCC_RUN_DOOR = ['fight' => 50, 'window' => 58];
const MCC_RUN_BACK = 4;                              // the streets between you again when you have seen them off

/** Do not go to the trial. */
function law_skip(int $userid, int $seq): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid): string {
        if ($c === null || !in_array($p['state'], ['open', 'called'], true)) {
            return 'There is no bail to skip.';
        }
        if ($me['jail'] > 0) {
            return 'You would need to be outside to run.';
        }
        $now = time();
        $hunter = law_pick(array_keys(law_words('hunters')));
        $c['prep']['run'] = ['who' => $hunter, 'gap' => MCC_RUN_GAP - min(2, $p['skipped']), 'step_at' => $now + MCC_RUN_STEP * 3600, 'cold_at' => $now + MCC_RUN_COLD * 86400, 'trip' => 0, 'loud' => 0, 'hits' => 0, 'door' => 0];
        $c['state'] = $p['state'] = 'run';
        $h = law_words('hunters')[$hunter];
        law_diary($c, 'You packed one bag. Ottoline Crabbe, who stood your bail, has sent ' . $h['name'] . '.');
        if ($c['headline']) {
            $later[] = fn () => wire_post('crime', $userid, 'has skipped bail, and ' . $h['name'] . ' has been sent to find them', $me['location']);
        }
        return play_outcome('info', 'You did not go', 'By ten they have noticed. By eleven, Ottoline Crabbe has put down the telephone and sent for ' . e($h['name']) . '. ' . e($h['known']));
    });
}

/** Move the streets between them. At nothing, there is a knock. */
function law_run_gap(array &$p, array &$c, int $by): void
{
    $run = &$c['prep']['run'];
    $run['gap'] = max(0, min(MCC_RUN_GAP + 2, $run['gap'] + $by));
    if ($run['gap'] === 0 && $p['state'] === 'run') {
        $p['state'] = 'door';
        $run['door'] = time();
        law_diary($c, law_words('hunters')[$run['who']]['name'] . ' found you.');
    }
}

/** The hunter's own time passing. Called by law_tick() with everything locked. */
function law_run_tick(array &$p, array &$c, int $now, callable $tell, array &$later): void
{
    $run = &$c['prep']['run'];
    $steps = $now < $run['step_at'] ? 0 : 1 + intdiv($now - $run['step_at'], MCC_RUN_STEP * 3600);
    if ($run['cold_at'] <= $now && $run['gap'] - min(2, $steps) > 0) {
        law_run_cold($p, $c, $later);
        $tell("The bondsman has written you off, and your case has gone cold. <a href='court.php?v=record'>Your record</a>");
        return;
    }
    if ($steps > 0) {
        $run['step_at'] += $steps * MCC_RUN_STEP * 3600;
        law_run_gap($p, $c, -min(2, $steps));
        $name = law_words('hunters')[$run['who']]['name'];
        $tell(($p['state'] === 'door' ? "{$name} has found you." : "{$name} is {$run['gap']} " . ($run['gap'] === 1 ? 'street' : 'streets') . ' behind you.') . " <a href='court.php'>Keep moving</a>");
    }
    if ($p['state'] === 'run' && $run['cold_at'] <= $now) {
        $run['cold_at'] = $now + 3600;                       // so close that nobody is writing anything off just yet
    }
}

function law_run_cold(array &$p, array &$c, array &$later): void
{
    $userid = $c['userid'];
    law_close($p, $c, 'cold', [], $later);
}

/** Something loud was done on the run. Called through heat_add(). */
function law_run_seen(int $userid): void
{
    law_do($userid, null, function (array $me, array &$p, ?array &$c, array &$later) use ($userid): string {
        if ($c === null || $p['state'] !== 'run' || $c['prep']['run']['loud'] > time() - MCC_RUN_LOUD) {
            return '';
        }
        $c['prep']['run']['loud'] = time();
        law_run_gap($p, $c, -1);
        $name = law_words('hunters')[$c['prep']['run']['who']]['name'];
        $later[] = fn () => event_add($userid, "Somebody heard that, and told {$name}. <a href='court.php'>Keep moving</a>");
        return '<section>';
    });
}

/** Got off a train somewhere else. */
function law_run_travelled(int $userid): void
{
    if (heat_facts($userid)['law']['state'] !== 'run') {
        return;
    }
    law_do($userid, null, function (array $me, array &$p, ?array &$c, array &$later): string {
        if ($c === null || $p['state'] !== 'run' || $c['prep']['run']['trip'] > time() - MCC_RUN_TRIP[1] * 3600) {
            return '';
        }
        $c['prep']['run']['trip'] = time();
        law_run_gap($p, $c, MCC_RUN_TRIP[0]);
        law_diary($c, 'You left the city by the slow train.');
        return '<section>';
    });
}

/** Lay a false trail, or pay to hear where they are. They come out of the day's errands. */
function law_run_errand(int $userid, int $seq, string $do): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid, $do): string {
        if ($c === null || $p['state'] !== 'run') {
            return 'Nobody is after you.';
        }
        if ($me['jail'] > 0 || $me['hospital'] > 0) {
            return 'Not from here.';
        }
        if (law_errands_left($c) < 1) {
            return 'You have run about enough for one day. Sit still and listen.';
        }
        $energy = law_energy($me);
        $cost = $do === 'tip' ? days_share(MCC_RUN_TIP, $me['level']) : 0;
        if ($do !== 'tip' && $do !== 'trail') {
            return 'That will not help.';
        }
        if ($cost > $me['money']) {
            return 'You need ' . money_formatter($cost) . ' on you.';
        }
        if ($do === 'trail' && !bar_spend($userid, 'energy', $energy)) {
            return "That takes {$energy} energy.";
        }
        wallet_take($userid, 'money', $cost);
        $c['prep'] = ['used' => ($c['prep']['day'] === date('Y-m-d') ? $c['prep']['used'] : 0) + 1, 'day' => date('Y-m-d')] + $c['prep'];
        $name = law_words('hunters')[$c['prep']['run']['who']]['name'];
        if ($do === 'tip') {
            law_run_gap($p, $c, 1);
            return play_outcome('win', 'You hear where they are', "A boy with a bicycle has seen {$name} at the tram stop. You go the other way.", ['money' => -$cost]);
        }
        $ok = random_int(1, 100) <= min(92, MCC_RUN_TRAIL[0] + streets_skill($me['agility'], $me['level']));
        law_run_gap($p, $c, $ok ? MCC_RUN_TRAIL[1] : -1);
        return $ok ? play_outcome('win', 'They have gone to the harbour', "You bought a ticket for a boat, loudly, and went out by the kitchens. {$name} is asking about the boat.", ['energy' => -$energy])
            : play_outcome('lose', 'They did not fall for it', "You bought a ticket for a boat, loudly. {$name} was behind you in the queue.", ['energy' => -$energy]);
    });
}

/** What each way of answering the door comes to for this player, in 100. */
function law_door_odds(string $way, array $me, array $run): int
{
    $might = law_words('hunters')[$run['who']]['might'];
    return max(12, min(90, (int)round((MCC_RUN_DOOR[$way] + ($way === 'fight' ? intdiv(streets_skill($me['strength'], $me['level']) + streets_skill($me['guard'], $me['level']), 2) + ($me['equip_primary'] > 0 ? 6 : 0) : streets_skill($me['agility'], $me['level']))) / ($way === 'fight' ? $might : 1))));
}

/** Somebody is at the door. $way: fight, window or quiet. */
function law_door(int $userid, int $seq, string $way): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid, $way): string {
        global $db;
        if ($c === null || $p['state'] !== 'door') {
            return 'There is nobody there.';
        }
        if ($way !== 'quiet' && !isset(MCC_RUN_DOOR[$way])) {
            return 'There is no other way out.';
        }
        if ($me['hospital'] > 0 && $way !== 'quiet') {
            return 'They will wait until the doctors have finished with you. It is only manners.';
        }
        $now = time();
        $run = &$c['prep']['run'];
        $name = law_words('hunters')[$run['who']]['name'];
        $away = max(0, $now - $run['door']);
        $run['cold_at'] += $away;
        $run['step_at'] = $now + MCC_RUN_STEP * 3600;
        if ($way !== 'quiet' && random_int(1, 100) <= law_door_odds($way, $me, $run)) {
            $p['state'] = 'run';
            $run['gap'] = MCC_RUN_BACK;
            $run['hits'] += $way === 'fight' ? 1 : 0;
            if ($run['hits'] >= 2) {
                law_run_cold($p, $c, $later);
                return play_outcome('jackpot', 'Nobody will take the job', e($name) . ' has sent the money back to Ottoline Crabbe, with a doctor\'s bill. The case has gone cold.');
            }
            law_diary($c, $way === 'fight' ? 'You left ' . $name . ' on the landing.' : 'You went out by the window.');
            return $way === 'fight' ? play_outcome('win', 'You are still here', e($name) . ' goes down the stairs, not all of it on foot. It will be a day or so before anybody comes up them again.')
                : play_outcome('win', 'Out by the window', 'A drainpipe, a coal shed, a wall. Behind you ' . e($name) . ' says something admiring.');
        }
        $hp = $way === 'quiet' ? 0 : min($me['hp'] - 1, intdiv($me['maxhp'] * ($way === 'fight' ? 30 : 15), 100));
        $bail = $way === 'quiet' ? 0 : min($me['money'], days_share(MCC_RUN_BAIL, $me['level']));
        if ($hp > 0) {
            $db->exec('UPDATE `users` SET `hp` = GREATEST(1, `hp` - ?) WHERE `userid` = ?', [$hp, $userid]);
        }
        wallet_take($userid, 'money', $bail);
        $c['evidence'][] = ['why' => 'skipped bail, and had to be fetched', 'w' => 2, 'kind' => 'paper', 's' => $way === 'quiet' ? 42 : 58, 'st' => 'stands', 'tries' => [], 'draw' => 'ticket', 'what' => 'One ticket, one way, never used'];
        $c['state'] = 'open';
        $p['state'] = 'called';
        $p['skipped']++;
        $c['trial_at'] = $now;
        law_diary($c, $name . ' brought you in.');
        return play_outcome($way === 'quiet' ? 'info' : 'lose', $way === 'quiet' ? 'You get your coat' : 'They bring you in', $way === 'quiet' ? e($name) . ' lets you finish your tea. You are walked in by the front, like a person, and the jury is sent for.' : e($name) . ' has you by the collar, and then by both arms. The bail is gone, and the jury has been sent for.', ['money' => -$bail, 'hp' => -$hp]);
    });
}
