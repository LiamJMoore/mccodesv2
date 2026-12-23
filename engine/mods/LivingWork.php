<?php
declare(strict_types=1);

/**
 * Dealing with the powers face to face: a day's work for one of them, putting things right with money, calling in a
 * favour from a cell or a ward, and leaning on the month's storyline.
 *
 * Every one of these is a trade. Work pays, and whoever that power is fighting hears whose work it was. Amends cost
 * money and only bring you back to nobody. A favour gets you out and spends the friendship that earned it.
 *
 * Balance, in units of folk_unit(): a job is worth 3 to 9, at most half as much again for one of theirs, one a day in
 * all: at levels 5, 20 and 50 about $2,200, $6,700 and $15,700, an eighth of the daily missions. Amends cost 4 a
 * visit, so mending one bad name from the bottom takes ten days and forty units.
 */
const MCC_LIVING_JOB = ['own' => 5, 'foe' => -4, 'fail' => -1];        // standing: with who pays, with who it was aimed at, and with who pays if it goes wrong
const MCC_LIVING_JOB_PAY = [150, 125, 100];                            // percent of the pay for one of theirs, a friend, anybody else
const MCC_LIVING_AMENDS = 4;                                           // units, moved by the price of favours
const MCC_LIVING_LEND = [10, 3, 1.5];                                  // energy, weight in the storyline, points of standing each way
const MCC_LIVING_SEEN = [15, 60];                                      // deeds before the page shows more: the powers, then everything
const MCC_LIVING_SEEN_LEVEL = [4, 8];                                  // or the levels that do the same

/** How much of the city a player has been shown: 1 to 3. It opens with what they do, or with their level. */
function living_stage(int $level, array $me): int
{
    return 1 + ($me['deeds'] >= MCC_LIVING_SEEN[0] || $level >= MCC_LIVING_SEEN_LEVEL[0] ? 1 : 0) + ($me['deeds'] >= MCC_LIVING_SEEN[1] || $level >= MCC_LIVING_SEEN_LEVEL[1] ? 1 : 0);
}

/** Today's job from a power, or null if it will not have this player. The same for everyone but for the pay. */
function living_job(array $s, string $f, float $standing, int $level): ?array
{
    static $jobs = null;
    $jobs ??= require dirname(__DIR__) . '/living/jobs.php';
    if ($standing <= -MCC_STANDING_FRIEND) {
        return null;
    }
    $plan = living_plan($s, $f);
    $foe = $plan['act'] === 'push' ? $plan['on'] : (string)array_key_last(living_moods($s, $f));
    $key = $plan['act'] === 'push' ? 'war' : ($s['day'] + MCC_POWERS[$f]['day']) % 3;
    [$name, $text, $cost, $odds, $units, $risk, $won, $lost] = $jobs[$f][$key];
    $put = fn (string $t): string => strtr($t, ['{foe}' => MCC_POWERS[$foe]['name']]);
    return ['name' => $name, 'text' => $put($text), 'bar' => $cost[0], 'cost' => $cost[1], 'odds' => $odds, 'risk' => $risk, 'won' => $won, 'lost' => $lost, 'foe' => $foe, 'war' => $key === 'war',
        'pay' => (int)(folk_unit($level) * $units * MCC_LIVING_JOB_PAY[min(2, living_band($standing) ?? 2)] / 100)];
}

function living_amends_price(int $level, int $city): int
{
    return 10 * (int)round(folk_unit($level) * MCC_LIVING_AMENDS * market_index('favours', $city) / 10);
}

/**
 * One dealing with the powers. The player is locked first and their standing second, as everywhere, so the same request
 * from several devices is dealt with one at a time and the day's limits hold. $work gets the player, their standing (to
 * change) and the state, and returns the card to show, or a sentence saying why not, in which case nothing changes.
 */
function living_deal(int $userid, callable $work, ?int $now = null): string
{
    global $db;
    $now ??= time();
    living_flush($userid);
    $s = living_state();
    $said = '';
    $why = 'That did not come to anything.';
    $ok = $db->attempt(function () use ($db, $userid, $work, $now, $s, &$said, &$why) {
        $u = $db->row('SELECT `userid`, `level`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($u === null) {
            return false;
        }
        $me = living_lock($userid, $now);
        $r = $work($u, $me, $s, $now);
        if (is_string($r)) {
            $why = $r;
            return false;
        }
        living_save($userid, $me, $now);
        $said = $r[0];
        return true;
    });
    unset($GLOBALS['mcc_living_me'][$userid]);
    return $ok ? $said : play_outcome('info', 'Nothing doing', $why);
}

/** " The Ropewalk +5.0, The Hill -4.0": what a deal did to a player's standing. HTML. */
function living_moved_html(array $moved): string
{
    if (!$moved) {
        return '';
    }
    arsort($moved);
    $out = '';
    foreach ($moved as $f => $d) {
        $out .= "<span class='lv-move " . ($d > 0 ? 'up' : 'down') . "'>" . MCC_POWERS[$f]['name'] . ' ' . ($d > 0 ? '+' : '&minus;') . number_format(abs($d) / 100, 1) . '</span>';
    }
    return "<span class='lv-moves'>{$out}</span>";
}

function living_work(int $userid, string $f): string
{
    global $db;
    return living_deal($userid, function (array $u, array &$me, array $s, int $now) use ($db, $userid, $f) {
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            return 'You are in no state to work for anybody.';
        }
        if (isset($me['today']['job'])) {
            return 'You have done a day\'s work for somebody already. They all talk. Tomorrow.';
        }
        $level = (int)$u['level'];
        $job = living_job($s, $f, $me['s'][$f] / 100, $level);
        if ($job === null) {
            return MCC_POWERS[$f]['name'] . ' would not have you sweep the step.';
        }
        if (!bar_spend($userid, $job['bar'], $job['cost'])) {
            return "That takes {$job['cost']} {$job['bar']}, and you have not got it.";
        }
        $me['today']['job'] = 1;
        $gains = [$job['bar'] => -$job['cost']];
        $won = random_int(1, 100) <= $job['odds'];
        if ($won) {
            wallet_give($userid, 'money', $job['pay']);
            $exp = (int)bonus_apply((int)ceil(($level + 1) ** 3 * 2.2 * 0.02), $userid, 'exp_gain');
            $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
            $gains += ['money' => $job['pay'], 'exp' => $exp];
            $who = [$f => MCC_LIVING_JOB['own'], $job['foe'] => MCC_LIVING_JOB['foe']];
        } else {
            [$where, $min] = $job['risk'];
            $min = $where === 'jail' ? arrest_minutes($min, $userid) : max(1, (int)bonus_apply($min, $userid, 'hospital_time'));
            $db->exec($where === 'jail' ? 'UPDATE `users` SET `jail` = ?, `jail_reason` = ? WHERE `userid` = ?' : 'UPDATE `users` SET `hospital` = ?, `hospreason` = ? WHERE `userid` = ?', [$min, 'Work for ' . MCC_POWERS[$f]['name'], $userid]);
            $gains[$where === 'jail' ? 'jail' : 'hospital'] = $min;
            $who = [$f => MCC_LIVING_JOB['fail'], $job['foe'] => MCC_LIVING_JOB['foe'] / 2];
        }
        $moved = living_move($me, living_ripple($s, $who));
        living_note($me, 'Work for ' . MCC_POWERS[$f]['name'], $moved, $now);
        living_weigh($userid, $s, ['a' => max(0, $moved[$s['arc']['a'] ?? ''] ?? 0) / 100, 'b' => max(0, $moved[$s['arc']['b'] ?? ''] ?? 0) / 100]);
        market_push('work', (int)$u['location'], 0.01);
        return [play_outcome($won ? 'win' : 'lose', e($job['name']), e($won ? $job['won'] : $job['lost']) . living_moved_html($moved), $gains)];
    });
}

function living_amends(int $userid, string $f): string
{
    return living_deal($userid, function (array $u, array &$me, array $s, int $now) use ($userid, $f) {
        if ($me['s'][$f] >= 0) {
            return MCC_POWERS[$f]['name'] . ' has nothing against you.';
        }
        if (isset($me['today']['amends'])) {
            return 'One envelope a day. More looks like panic.';
        }
        $price = living_amends_price((int)$u['level'], (int)$u['location']);
        if (!wallet_take($userid, 'money', $price)) {
            return 'It would take ' . money_formatter($price) . ', and you do not have it on you.';
        }
        $me['today']['amends'] = 1;
        $was = $me['s'][$f];
        $me['s'][$f] = min(0, $was + MCC_STANDING_AMENDS * 100);
        $moved = [$f => $me['s'][$f] - $was];
        living_note($me, 'Amends', $moved, $now);
        market_push('favours', (int)$u['location'], 0.01);
        return [play_outcome('win', 'Taken, and counted', 'Nobody says anything about it, which is what you paid for.' . living_moved_html($moved), ['money' => -$price])];
    });
}

/** Someone gets you out. A friend can cut what is left of a sentence or a stay in half; one of theirs is simply let go. */
function living_favour(int $userid, string $f): string
{
    global $db;
    return living_deal($userid, function (array $u, array &$me, array $s, int $now) use ($db, $userid, $f) {
        $where = (int)$u['jail'] > 0 ? 'jail' : ((int)$u['hospital'] > 0 ? 'hospital' : '');
        if ($where === '') {
            return 'You are not locked up and nothing is broken. Keep it for when you need it.';
        }
        $band = living_band($me['s'][$f] / 100);
        if ($band === null || $band > 1) {
            return MCC_POWERS[$f]['name'] . ' would need to like you a good deal better than that.';
        }
        if (isset($me['today']['favour'])) {
            return 'You have asked once today. Asking twice is begging.';
        }
        $left = $band === 0 ? 0 : intdiv((int)$u[$where], 2);
        $db->exec("UPDATE `users` SET `{$where}` = ? WHERE `userid` = ? AND `{$where}` > 0", [$left, $userid]);
        $me['today']['favour'] = 1;
        $me['s'][$f] -= MCC_STANDING_FAVOUR * 100;
        $moved = [$f => -MCC_STANDING_FAVOUR * 100];
        living_note($me, 'A favour called in', $moved, $now);
        $how = ['union' => 'Forty people from the quay are standing outside, whistling.', 'press' => 'There is a photographer at the front desk, and a headline with a gap in it.', 'old' => 'A man in good gloves has spoken to another man in good gloves.',
            'law' => 'The paperwork has been found to be in the wrong colour.', 'money' => 'Somebody\'s secretary has telephoned somebody\'s wife.', 'street' => 'There is a crowd on the steps with a pot of soup, and they are not leaving.'][$f];
        return [play_outcome('win', $left === 0 ? 'Out' : 'Half of it goes away', e($how) . ($left === 0 ? ' You are free to go.' : " {$left} minutes left.") . living_moved_html($moved))];
    });
}

function living_lend(int $userid, string $side): string
{
    return living_deal($userid, function (array $u, array &$me, array $s, int $now) use ($userid, $side) {
        if (!in_array($side, ['a', 'b'], true) || $s['arc'] === null) {
            return 'There are only two sides to this.';
        }
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            return 'Not from in there.';
        }
        if (isset($me['today']['lend'])) {
            return 'You have done your bit today.';
        }
        [$energy, $weight, $points] = MCC_LIVING_LEND;
        if (!bar_spend($userid, 'energy', $energy)) {
            return "That takes {$energy} energy.";
        }
        $me['today']['lend'] = 1;
        [$f, $o] = [$s['arc'][$side], $s['arc'][$side === 'a' ? 'b' : 'a']];
        $moved = living_move($me, [$f => $points, $o => -$points]);
        living_note($me, living_arcs()[$s['arc']['key']]['title'], $moved, $now);
        living_weigh($userid, $s, [$side => (float)$weight, $side === 'a' ? 'b' : 'a' => 0.0]);
        return [play_outcome('win', e(living_arcs()[$s['arc']['key']]['ask'][$side]), 'You were there, and you were counted.' . living_moved_html($moved), ['energy' => -$energy])];
    });
}
