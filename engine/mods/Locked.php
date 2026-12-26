<?php
declare(strict_types=1);

/** The cells and the ward: who is in, for how long and why; bail and busting. */

/** Bail costs this much for each level of the prisoner. */
const MCC_BAIL_PER_LEVEL = 2000;
/** Energy one attempt to bust somebody costs. */
const MCC_BUST_ENERGY = 10;
/** Residents whose bust teaches a player anything in a day: they are always in there, and each of these is worth a player's own level at most. */
const MCC_BUST_RESIDENTS = 3;
/** And players: each teaches what they always did, but not without end, and nobody learns from letting themselves out by another name. */
const MCC_BUST_PLAYERS = 5;
/** From this chance on a bust is worth recommending; and under the second a resident is not worth the guard's trouble, and there is no button for it. */
const MCC_BUST_FAIR = [40, 5];
/** Residents in the cells for company, when there is nobody this player could get out. */
const MCC_CELLS_COMPANY = 4;
/** Prisoners or patients listed at most; the counts above the list are always complete. */
const MCC_LOCKED_LIST = 100;

/** Chance in 100 that this player busts a prisoner of this level. The same sum as in v2: crime EXP against level squared. */
function bust_chance(float $crimexp, int $level): int
{
    return max(0, (int)ceil(min($crimexp / max(1, $level * $level) * 50 + 1, 95)) - 1);
}

/** The same sum in SQL, for a list of prisoners. */
function bust_chance_sql(float $crimexp, string $u): string
{
    return 'GREATEST(0, CEIL(LEAST(' . sprintf('%.4F', $crimexp) . " / GREATEST(1, `{$u}`.`level` * `{$u}`.`level`) * 50 + 1, 95)) - 1)";
}

/**
 * Why somebody is in jail or hospital, as safe HTML. The game's own reasons link to the attacker's profile; only
 * that one kind of link is let through, everything else is shown as text.
 */
function reason_html(?string $reason): string
{
    $out = '';
    foreach (preg_split('~(<a href=[\'"]viewuser\.php\?u=\d+[\'"]>.*?</a>)~i', (string)$reason, -1, PREG_SPLIT_DELIM_CAPTURE) as $n => $part) {
        $text = e(html_entity_decode(strip_tags($part), ENT_QUOTES, 'ISO-8859-1'));
        $out .= $n % 2 && preg_match('~u=(\d+)~', $part, $m) ? "<a href='viewuser.php?u={$m[1]}'>{$text}</a>" : $text;
    }
    return $out;
}

/** Pay a prisoner's bail. Returns the outcome to show. */
function jail_bail(int $userid, int $who): string
{
    global $db, $ir;
    $r = $db->row('SELECT `userid`, `jail`, `level`, `username`, `user_level` FROM `users` WHERE `userid` = ?', [$who]);
    $no = jail_reach($r);
    if ($no !== null) {
        return $no;
    }
    $cost = (int)$r['level'] * MCC_BAIL_PER_LEVEL;
    $counts = (int)$r['user_level'] === 0 || nw_strangers($userid, $who);         // nobody makes a name by getting their own second account out
    // released only if still inside, and paid only if the money is there: both or neither
    if (!$db->attempt(function () use ($db, $userid, $who, $cost, $ir, $counts): bool {
        players_lock($userid, $who);
        if ($db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ? AND `jail` > 0', [$who]) !== 1 || !wallet_take($userid, 'money', $cost)) {
            return false;
        }
        event_add($who, "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . '</a> bailed you out of jail.');
        !$counts || among_did($userid, 'freed');
        return true;
    })) {
        return play_outcome('info', 'No bail', 'Either you do not have enough money (it takes ' . money_formatter($cost) . '), or ' . e($r['username']) . ' is already out.');
    }
    return play_outcome('win', 'You successfully bailed ' . e($r['username']) . ' out of jail', 'They will hear who paid.', ['money' => -$cost]);
}

/** Try to break a prisoner out. Returns the outcome to show. */
function jail_bust(int $userid, int $who): string
{
    global $db, $ir;
    $r = $db->row('SELECT `userid`, `jail`, `level`, `username`, `user_level` FROM `users` WHERE `userid` = ?', [$who]);
    $no = jail_reach($r);
    if ($no !== null) {
        return $no;
    }
    $name = e($r['username']);
    $level = max(1, (int)$r['level']);
    $me = "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . '</a>';
    return $db->transaction(function () use ($db, $userid, $who, $name, $level, $me, $r): string {
        players_lock($userid, $who);
        // read again under the lock: an attempt a moment ago may have put this player in a cell too
        $now = $db->row('SELECT `jail`, `crimexp`, `level` FROM `users` WHERE `userid` = ?', [$userid]);
        if ($now['jail'] > 0) {
            return play_outcome('info', 'You are inside yourself', 'You cannot bust out people while in jail.');
        }
        if ((int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = ?', [$who]) <= 0) {
            return play_outcome('info', 'Too late', "By the time you get there, {$name} is already out.");
        }
        $chance = bust_chance((float)$now['crimexp'], $level);
        if ($chance === 0) {
            return play_outcome('info', 'Not a chance', 'You have never done a crime, and it shows. Start with something small, and come back when you have.');
        }
        if (!bar_spend($userid, 'energy', MCC_BUST_ENERGY)) {
            return play_outcome('info', 'Too tired', 'Sorry, it costs ' . MCC_BUST_ENERGY . ' energy to bust someone. Come back later.');
        }
        if (random_int(1, 100) <= $chance) {
            $db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ?', [$who]);
            $learned = $level * 5;
            if ((int)$r['user_level'] === 0) {
                $learned = perk_use($userid, 'bust_resident', MCC_BUST_RESIDENTS) ? min($level, max(1, (int)$now['level'])) * 5 : 0;
            } elseif (!nw_strangers($userid, $who) || !perk_use($userid, 'bust_player', MCC_BUST_PLAYERS)) {
                $learned = 0;
            }
            $db->exec('UPDATE `users` SET `crimexp` = `crimexp` + ? WHERE `userid` = ?', [$learned, $userid]);
            event_add($who, "{$me} busted you out of jail.");
            (int)$r['user_level'] !== 0 && !nw_strangers($userid, $who) || among_did($userid, 'freed');
            return play_outcome('win', "You successfully busted {$name} out of jail", $learned > 0 ? 'Crime EXP up by ' . $learned . '.' : 'They will remember it. ' . ((int)$r['user_level'] === 0 ? 'You have learned all that residents can teach you today.' : 'You learned nothing new from it.'), ['energy' => -MCC_BUST_ENERGY]);
        }
        $time = arrest_first($userid, min($level * $level, 100));
        $db->exec('UPDATE `users` SET `jail` = ?, `jail_reason` = ? WHERE `userid` = ?', [$time, "Caught trying to bust out {$r['username']}", $userid]);
        event_add($who, "{$me} was caught trying to bust you out of jail.");
        return play_outcome('lose', 'A guard spotted you', "You went in for {$name}. Now you have the cell next door.", ['energy' => -MCC_BUST_ENERGY, 'jail' => $time]);
    });
}

/** Why this prisoner is out of the player's reach, or null. */
function jail_reach(?array $prisoner): ?string
{
    global $ir;
    if ($ir['jail'] > 0) {
        return play_outcome('info', 'You are inside yourself', 'You cannot get anybody out while in jail.');
    }
    if ($prisoner === null) {
        return play_outcome('info', 'Nobody by that number', 'Invalid user.');
    }
    return $prisoner['jail'] > 0 ? null : play_outcome('info', 'Already out', 'That user is not in jail!');
}

/** The cells, with bail and bust for each prisoner. */
function jail_page(string $said = ''): void
{
    global $db, $userid;
    if (ui_here() !== 'jail.php') {
        echo "<link href='" . ui_file('css/page/jail.css') . "' rel='stylesheet' />";
    }
    $me = $db->row('SELECT `jail`, `energy`, `money`, `crimexp` FROM `users` WHERE `userid` = ?', [$userid]);
    $in = locked_counts('jail');                                         // engine/mods/ResidentLists.php
    $n = array_sum($in);
    $rows = $db->all('SELECT u.`userid`, u.`username`, u.`level`, u.`jail`, u.`jail_reason`, u.`user_level`, g.`gangPREF` FROM `users` AS u LEFT JOIN `gangs` AS g ON u.`gang` = g.`gangID` WHERE u.`jail` > 0
        ORDER BY ' . locked_order_sql('u') . ', IF(u.`user_level` = 0, ' . bust_chance_sql((float)$me['crimexp'], 'u') . ', 0) DESC, IF(u.`user_level` = 0, IF(' . bust_chance_sql((float)$me['crimexp'], 'u') . ' >= ' . MCC_BUST_FAIR[1] . ', -1, 1) * CAST(u.`level` AS SIGNED), 0), u.`jail` DESC, u.`userid` LIMIT ' . MCC_LOCKED_LIST);
    // of the residents, those with the best chance of a bust, of equal ones whoever teaches most; then the cheapest to bail. Only those who could be got out one way or the other
    $can = fn (array $r): bool => locked_kind($r) !== 'residents' || bust_chance((float)$me['crimexp'], (int)$r['level']) >= MCC_BUST_FAIR[1] || (int)$r['level'] * MCC_BAIL_PER_LEVEL <= (int)$me['money'];
    $rows = locked_sorted($rows, MCC_LOCKED_RESIDENTS['jail']);
    $able = array_filter($rows, $can);
    $shown = count(array_filter($able, fn (array $r): bool => locked_kind($r) === 'residents'));
    $others = $me['jail'] > 0 ? 'in the other wings' : ($shown > 0 ? 'who would be harder to get out' : 'whom you could not get out either');
    if ($shown < MCC_CELLS_COMPANY) {
        $rows = locked_sorted($rows, MCC_CELLS_COMPANY);
        $shown = count(array_filter($rows, fn (array $r): bool => locked_kind($r) === 'residents'));
    } else {
        $rows = $able;
    }
    echo "<h3>Jail</h3><p class='lede'>" . (locked_say($in, 'behind bars') ?: ($n === 0 ? 'Every cell is empty. It will not last.' : ($n === 1 ? 'One behind bars.' : number_format($n) . ' behind bars.')))
        . ' Bail costs ' . money_formatter(MCC_BAIL_PER_LEVEL) . ' a level. A bust costs ' . MCC_BUST_ENERGY . ' energy, and if a guard sees you, you stay.' . "</p>{$said}";
    if ($me['jail'] > 0) {
        echo "<p class='inside'>You are in here for {$me['jail']} more " . ((int)$me['jail'] === 1 ? 'minute' : 'minutes') . ". <a class='btn' href='inside.php'>What there is to do inside</a></p>" . ability_card($userid, ['jail' => $me['jail'], 'level' => $GLOBALS['ir']['level']], null, 'jail.php');
    }
    if (!$rows) {
        return;
    }
    $token = request_csrf_code('jail');
    people_prime(array_column($rows, 'userid'));
    $clerk = year_clerk_at_jail($userid, (int)$me['jail'] > 0);          // Midwinter: one prisoner a day goes home for a signature (engine/mods/YearView.php)
    echo $clerk['note'] . ((float)$me['crimexp'] <= 0 && $me['jail'] <= 0 ? "<p class='quiet'>Nobody will follow somebody out of here who has never done a crime. Do one first, and you can try to bust them out.</p>" : '');
    $apart = locked_apart('cells');
    $first = $me['energy'] >= MCC_BUST_ENERGY;             // the first one with a fair chance gets the gold button; the others can be tried too
    foreach ($rows as $r) {
        $id = (int)$r['userid'];
        $bail = (int)$r['level'] * MCC_BAIL_PER_LEVEL;
        $chance = bust_chance((float)$me['crimexp'], (int)$r['level']);
        $npc = locked_kind($r) === 'residents';
        $gold = $first && $chance >= MCC_BUST_FAIR[0] && $id !== $userid;
        $first = $first && !$gold;
        $sign = $me['jail'] > 0 || $id === $userid ? '' : ($clerk['sign'])($id);
        $others = $sign === '' ? $others : 'in the other wings';     // with a signature anybody can be got out
        echo $apart($r) . '<li' . (real_person($r) ? " class='" . folk_kind($r) . "'" : '') . "><div class='cell'>" . art_face_img($id, 84) . "<i></i></div><div class='who'><b>" . (trim((string)$r['gangPREF']) !== '' ? "<span class='pp-gang'>" . e($r['gangPREF']) . '</span>' : '') . "<a href='viewuser.php?u={$id}'>" . plate_name($id, $r['username']) . '</a></b><small>Level ' . number_format($r['level']) . '</small><p>' . (reason_html($r['jail_reason']) ?: 'Nobody wrote down why.') . "</p></div><b class='left'>{$r['jail']} min</b>"
            . ($me['jail'] > 0 || $id === $userid ? '' : "<div class='out'>" . ($chance === 0 || ($npc && $chance < MCC_BUST_FAIR[1]) ? '' : play_form("jailbust.php?ID={$id}", 'jail', "<button class='" . ($gold ? '' : 'ghost') . "'>Bust, {$chance}%</button>", [], '', $token))
                . play_form("jailbail.php?ID={$id}", 'jail', "<button class='ghost'" . ($me['money'] < $bail ? ' disabled' : '') . '>Bail ' . money_formatter($bail) . '</button>', [], '', $token) . ($npc ? '' : "<a class='btn ghost' href='inside.php?t=gate&amp;u={$id}'>Send something in</a>") . $sign . '</div>') . '</li>';
    }
    echo '</ul>' . locked_rest($in, $shown, $others);
}
