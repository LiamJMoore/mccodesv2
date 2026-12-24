<?php
declare(strict_types=1);

/**
 * LMCodes: cable off the railway (meter.php?at=line), what it does to a street, and to the people who go down there for it. Told straight: the page says what
 * the wire over a railway is and what it does before it says what anything pays, and says nothing at all of how any of it is done. None of that may be added.
 *
 * One night in MCC_CABLE_REST days the Tallow lads ask a player along. What sort of a night it is changes the odds, which are on the buttons. They can go down, keep
 * watch, go home, or stand in a call box and say where it will be. Going costs brave and pays about what that brave would have paid in crimes, less
 * the nights in hospital: this is not a way to get rich. A gang gets something for its vault on top.
 *
 * WHAT IT COSTS THE STREET. A street goes dark for a day (v4_meter_streets), for everybody to see, and the mending goes on every bill in the city: a quarter of a
 * dollar a day for each street in the last week that nobody helped to mend, up to a dollar. Anybody can carry flasks for the jointers, once for each street; with
 * MCC_CABLE_HANDS of them it is lit again at once and off the bill. If nobody plays that part, the lads do it by themselves every MCC_CABLE_SLOT days.
 *
 * The grid is told, where there is one: grid_deed(..., 'stolen' or 'restored', 1).
 */
const MCC_CABLE_LEVEL = 12;
const MCC_CABLE_REST = 3 * 86400;
const MCC_CABLE_SLOT = 5 * 86400;           // the lads go by themselves this often
const MCC_CABLE_DARK = 86400;               // seconds a street is out
const MCC_CABLE_HANDS = 4;
const MCC_CABLE_LEVY = [25, 4];             // cents a day on every bill for each street, and how many are counted
/** Percent of a day's work, percent of a full bar of brave, hurt and caught in 100. */
const MCC_CABLE_WAYS = ['go' => [6, 35, 14, 10], 'watch' => [2.5, 18, 3, 8]];
const MCC_CABLE_GANG = 15;                  // percent on top, for the vault
const MCC_CABLE_BED = 90;                   // minutes in hospital
const MCC_CABLE_CELL = 35;                  // minutes in jail, before what shortens them: arrest_minutes()
const MCC_CABLE_MEND = 5;                   // percent of a full bar of energy, to carry flasks

/** What sort of a night it is for a player: [which, the entry]. It changes each time they have been, and with the week. */
function cable_night(array $a, int $now): array
{
    $all = meter_words('nights');
    $n = ($a['userid'] * 3 + intdiv((int)$a['line_at'], 86400) + meter_week_no($now)) % count($all);
    return [$n, $all[$n]];
}

/** What one of the ways would be like on such a night: ['pay' => dollars, 'brave', 'hurt', 'caught']. */
function cable_odds(string $way, array $night, int $level, int $maxbrave): array
{
    [$pay, $brave, $hurt, $caught] = MCC_CABLE_WAYS[$way];
    $part = $way === 'go' ? 1 : 0.35;
    return ['pay' => days_share($pay * (100 + $night[4]) / 100, $level), 'brave' => max(1, (int)ceil($maxbrave * $brave / 100)),
        'hurt' => max(1, (int)round($hurt + $night[2] * $part)), 'caught' => max(2, (int)round($caught + $night[3] * $part))];
}

function cable_free_at(array $a): int
{
    return (int)$a['line_at'] > 0 ? (int)$a['line_at'] + MCC_CABLE_REST : 0;
}

/** Go along, or do not. 'go', 'watch', 'tell' or 'walk'. */
function cable_go(int $userid, string $way, int $night, ?int $now = null): array|string
{
    if (!in_array($way, ['go', 'watch', 'tell', 'walk'], true)) {
        return 'They look at you. Nobody knows what you said.';
    }
    $r = meter_do($userid, function (array &$a, array $u, int $now) use ($userid, $way, $night): array|string {
        global $db;
        if ($a['signed'] < 1) {
            return 'They do not know you. Sign for a supply first: it is how anybody meets anybody.';
        }
        if ((int)$u['level'] < MCC_CABLE_LEVEL) {
            return 'They laugh, and tell you to go home. Come back at level ' . MCC_CABLE_LEVEL . ', or do not.';
        }
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            return 'Not from in here.';
        }
        if (cable_free_at($a) > $now) {
            return 'They have gone without you. They will be round again.';
        }
        [$n, $is] = cable_night($a, $now);
        if ($n !== $night) {
            return 'It is not that sort of night any more. Look again.';
        }
        $out = ['way' => $way, 'how' => 'won', 'money' => 0, 'n' => random_int(0, 2), 'street' => 0, 'vault' => 0];
        if ($way === 'tell' || $way === 'walk') {
            meter_save($a, ['line_at' => $now]);
            if ($way === 'tell') {
                meter_write($a, 'told', 8, $now);
            }
            return $out;
        }
        $o = cable_odds($way, $is, (int)$u['level'], (int)$u['maxbrave']);
        if (!bar_spend($userid, 'brave', $o['brave'])) {
            return "It takes {$o['brave']} brave, and you are not feeling it.";
        }
        meter_save($a, ['line_at' => $now]);
        $roll = random_int(1, 100);
        $out['brave'] = $o['brave'];
        $out['how'] = $roll <= $o['hurt'] ? 'hurt' : ($roll <= $o['hurt'] + $o['caught'] ? 'caught' : 'won');
        if ($out['how'] === 'hurt') {
            $out['bed'] = max(1, (int)round(bonus_apply(MCC_CABLE_BED, $userid, 'hospital_time')));
            $db->exec("UPDATE `users` SET `hospital` = GREATEST(`hospital`, ?), `hospreason` = 'Was on the railway at night', `hp` = LEAST(`hp`, GREATEST(1, FLOOR(`maxhp` / 10))) WHERE `userid` = ?", [$out['bed'], $userid]);
            meter_write($a, 'line', -6, $now);
            return $out;
        }
        if ($out['how'] === 'caught') {
            $out['jail'] = arrest_minutes(MCC_CABLE_CELL, $userid);
            $db->exec("UPDATE `users` SET `jail` = GREATEST(`jail`, ?), `jail_reason` = 'Taken off the railway by a constable' WHERE `userid` = ?", [$out['jail'], $userid]);
            meter_write($a, 'line', -12, $now);
            return $out;
        }
        $out['money'] = $o['pay'];
        trade_money($userid, $o['pay'], 'a night on the railway');
        $gang = (int)$u['gang'];
        if ($gang > 0) {
            $out['vault'] = (int)round($o['pay'] * MCC_CABLE_GANG / 100);
            vault_give($gang, $out['vault']);
        }
        $out['street'] = cable_dark($userid, null, $now);
        return $out;
    }, $now);
    if (is_array($r)) {
        if ($r['how'] === 'caught') {
            law_arrest($userid, heat_facts($userid)['level'], 'were found on the railway at night');
        } elseif (in_array($r['way'], ['go', 'watch'], true) && $r['how'] === 'won') {
            heat_add($userid, $r['way'] === 'go' ? 8 : 4, 'had cable off the railway');
            living_deed($userid, 'crimes');
            cable_grid($userid, 'stolen');
        }
    }
    return $r;
}

function cable_grid(int $userid, string $what): void
{
    if (function_exists('grid_deed')) {
        grid_deed($userid, $what, 1);
    }
}

/** A street goes dark. $slot is for what the lads did by themselves: one row, whoever comes first. Returns its number, or 0. */
function cable_dark(int $userid, ?int $slot, int $now): int
{
    global $db;
    $n = random_int(0, count(meter_words('streets')) - 1);
    if ($slot !== null) {
        $n = $slot % count(meter_words('streets'));
        if ($db->exec('INSERT IGNORE INTO `v4_meter_streets` (`slot`, `street`, `at`, `until`) VALUES (?, ?, ?, ?)', [$slot, $n, $now, $now + MCC_CABLE_DARK]) !== 1) {
            return 0;
        }
        $id = (int)$db->prepared_insert_id;
        $db->exec('DELETE `h` FROM `v4_meter_hands` AS `h` JOIN `v4_meter_streets` AS `s` ON `s`.`id` = `h`.`street` WHERE `s`.`at` < ?', [$now - 60 * 86400]);
        $db->exec('DELETE FROM `v4_meter_streets` WHERE `at` < ?', [$now - 60 * 86400]);
    } else {
        $id = $db->insert('v4_meter_streets', ['street' => $n, 'at' => $now, 'until' => $now + MCC_CABLE_DARK, 'userid' => $userid]);
    }
    wire_post('event', 0, cable_street($n)[0] . ' is dark. Cable has gone from the railway again: ' . cable_street($n)[1] . ' homes, and every signal at red', 0);
    return $id;
}

function cable_street(int $n): array
{
    $all = meter_words('streets');
    return $all[$n % count($all)];
}

/** What the trains did, for one street: the same each time it is read. */
function cable_trains(array $s): string
{
    $all = meter_words('trains');
    return str_replace('{n}', (string)(11 + (int)$s['id'] * 7 % 34), $all[(int)$s['id'] % count($all)]);
}

/** The streets of the last week, newest first; the lads see to it that there is one now and then. */
function cable_streets(int $now): array
{
    global $db;
    return once('cable_streets', function () use ($db, $now): array {
        $ask = fn (): array => $db->all('SELECT * FROM `v4_meter_streets` WHERE `at` > ? ORDER BY `id` DESC LIMIT 12', [$now - 7 * 86400]);
        $all = $ask();
        $slot = intdiv($now, MCC_CABLE_SLOT);
        if (!array_filter($all, fn (array $s): bool => (int)$s['at'] > $now - MCC_CABLE_SLOT) && cable_dark(0, $slot, $now) > 0) {
            $all = $ask();
        }
        return $all;
    });
}

/** Cents a day on everybody's bill, for the streets of the last week that nobody helped to mend. */
function meter_levy(int $now): int
{
    global $db;
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_meter_streets` WHERE `at` > ? AND `hands` < ?', [$now - 7 * 86400, MCC_CABLE_HANDS], 0);
    return MCC_CABLE_LEVY[0] * min(MCC_CABLE_LEVY[1], $n);
}

/** Carry flasks for the jointers on a street, once. */
function cable_mend(int $userid, int $id, ?int $now = null): array|string
{
    $r = meter_do($userid, function (array &$a, array $u, int $now) use ($userid, $id): array|string {
        global $db;
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            return 'Not from in here.';
        }
        $s = $db->row('SELECT * FROM `v4_meter_streets` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($s === null || (int)$s['until'] <= $now) {
            return 'The lights are on there. Somebody else held the lamp.';
        }
        if ($db->row('SELECT `userid` FROM `v4_meter_hands` WHERE `street` = ? AND `userid` = ?', [$id, $userid]) !== null) {
            return 'You have been. They have enough tea.';
        }
        $cost = max(1, (int)ceil((int)$u['maxenergy'] * MCC_CABLE_MEND / 100));
        if (!bar_spend($userid, 'energy', $cost)) {
            return "It takes {$cost} energy, and you are asleep on your feet.";
        }
        $db->exec('INSERT INTO `v4_meter_hands` (`street`, `userid`) VALUES (?, ?)', [$id, $userid]);
        $lit = (int)$s['hands'] + 1 >= MCC_CABLE_HANDS;
        $db->exec('UPDATE `v4_meter_streets` SET `hands` = `hands` + 1, `until` = ? WHERE `id` = ?', [$lit ? $now : (int)$s['until'], $id]);
        $own = (int)$s['userid'] === $userid;
        if ($a['signed'] > 0 && !$own) {
            meter_write($a, 'mend', 4, $now);
        }
        return ['energy' => -$cost, 'lit' => $lit, 'own' => $own, 'n' => random_int(0, 3), 'street' => (int)$s['street']];
    }, $now);
    if (is_array($r)) {
        if (!$r['own']) {
            living_deed($userid, 'gave_back');
        }
        cable_grid($userid, 'restored');
    }
    return $r;
}
