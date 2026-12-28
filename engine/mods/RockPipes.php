<?php
declare(strict_types=1);

/**
 * LMCodes: the pipes under Blackfin Rock (Rock.php). Whoever lives there, and is an administrator, may have the city's money run out to the island a little at a time (rock.php), into a cavern under the mountain.
 *
 * WHAT IT DRAWS ON, each with a tap of its own (MCC_ROCK_PIPES), all of them shut until somebody opens them:
 *   vault   the vault of Old Man Harrow, which is his already: it is only moved to where nobody can plot against it
 *   people  what residents have put by. Never under what a life like theirs needs (harrow_floor())
 *   gangs   the kitties of residents' gangs, over a month's rent and a few chairs (resident_gang_ample())
 *   halls   the city funds
 * A PLAYER IS NEVER ROBBED BY IT. Whoever a player works for or counts on is passed by, and so is a gang with a player in it, and the fund of a city whose Don is a player: unless that is the owner of the pipes, or one of the Twelve,
 * whose own money is left alone, but a city's is not theirs.
 * Companies have no pipe: what is over in a till goes to its owner every day anyway, and is drawn on there.
 *
 * NOBODY CAN DO ANYTHING ABOUT IT. No heat, no grudge, no plot, no line on the Wire: nobody knows. The cavern is one number in v4_harrow, and no theft, page or gang can reach it. Only its owner takes money out of it,
 * to their pocket or to the vault. It runs only while somebody has the keys. When they leave the taps stand dry, and what is in the cavern is there when they come back.
 *
 * HOW. A round goes past every door once in MCC_ROCK_ROUND and takes a quarter of a day's part at each. A clock that has stood still is not made up for. What a pipe takes and what the cavern gets are one transaction.
 * Locks: people, gangs, then a payer's line, then the pipe, then v4_harrow, as in Harrow.php.
 */
const MCC_ROCK_PIPES = [           // key => [name, what it draws on, percent a day at each opening of the tap]
    'vault' => ['Your vault', 'The tax money you already have. Out here no plot can reach it.', [0, 10, 40, 100]],
    'people' => ['Residents with money put by', 'Their savings, never below what they need to live on.', [0, 1, 4, 12]],
    'gangs' => ['Gangs', 'What is in the kitty, over a month of rent.', [0, 2, 8, 20]],
    'halls' => ['City halls', 'The city funds. What goes out here is not there to build with.', [0, 2, 8, 20]],
];
const MCC_ROCK_TAPS = ['Shut', 'A trickle', 'A stream', 'A flood'];
const MCC_ROCK_ROUND = 6 * 3600;
const MCC_ROCK_BATCH = [200, 20];          // people and gangs in one transaction
const MCC_ROCK_PIPE_MS = 60.0;             // for so long in a minute it runs

/** The taps as they stand: [kind => every column as a number]. */
function rock_pipes(): array
{
    global $db;
    $out = array_fill_keys(array_keys(MCC_ROCK_PIPES), ['open' => 0, 'down' => 0, 'began' => 0, 'day' => 0, 'today' => 0, 'total' => 0]);
    foreach ($db->all('SELECT * FROM `v4_rock_pipes`') as $p) {
        if (isset($out[$p['kind']])) {
            $out[$p['kind']] = array_map(intval(...), array_diff_key($p, ['kind' => 1]));
        }
    }
    return $out;
}

/** Turn the taps: [kind => 0 to 3]. Why not, or null. */
function rock_pipes_set(int $userid, array $to): ?string
{
    global $db;
    if (!rock_safe($userid)) {
        return 'You have to live out there.';
    }
    $to = array_intersect_key($to, MCC_ROCK_PIPES);
    foreach ($to as $n) {
        if (!is_int($n) || !isset(MCC_ROCK_TAPS[$n])) {
            return 'The taps do not turn that way.';
        }
    }
    if ($to === []) {
        return 'Nothing was asked for.';
    }
    $db->transaction(function () use ($db, $to): void {
        ksort($to);
        foreach ($to as $kind => $n) {
            $db->exec('UPDATE `v4_rock_pipes` SET `open` = ? WHERE `kind` = ?', [$n, $kind]);
        }
    });
    staff_log('Blackfin Rock: ' . implode(', ', array_map(fn (string $k, int $n): string => $k . ' ' . strtolower(MCC_ROCK_TAPS[$n]), array_keys($to), $to)));
    return null;
}

/**
 * So much through a pipe and into the cavern, and how far down the list that was. In the caller's transaction, once it holds what it takes from. False when somebody else has done this stretch, or shut the tap: then nothing may be taken.
 * $down: null to leave the mark alone.
 */
function rock_pipe_in(string $kind, int $money, int $now, ?int $was = null, ?int $down = null): bool
{
    global $db;
    $p = $db->row('SELECT `open`, `down` FROM `v4_rock_pipes` WHERE `kind` = ? FOR UPDATE', [$kind]);
    if ($p === null || (int)$p['open'] < 1 || ($was !== null && (int)$p['down'] !== $was)) {
        return false;
    }
    $day = harrow_today($now);
    $db->exec('UPDATE `v4_rock_pipes` SET `today` = IF(`day` = ?, `today`, 0) + ?, `day` = ?, `total` = `total` + ?, `down` = ? WHERE `kind` = ?', [$day, $money, $day, $money, $down ?? (int)$p['down'], $kind]);
    $money > 0 && $db->exec('UPDATE `v4_harrow` SET `cavern` = `cavern` + ? WHERE `id` = 1', [$money]);
    return true;
}

/** A quarter of a day's part of a sum: a round is a quarter of a day. */
function rock_part(int $sum, int $percent): int
{
    return (int)floor(max(0, $sum) * $percent * MCC_ROCK_ROUND / 86400 / 100);
}

/** His own vault, down to the last dollar when all of it is asked for. $all: at once, whatever the tap says. What went over. */
function rock_pipe_vault(int $now, int $percent, bool $all = false): int
{
    global $db;
    return $db->transaction(function () use ($db, $now, $percent, $all): int {
        $p = $db->row("SELECT `open` FROM `v4_rock_pipes` WHERE `kind` = 'vault' FOR UPDATE");
        $has = (int)$db->value('SELECT `vault` FROM `v4_harrow` WHERE `id` = 1 FOR UPDATE', [], 0);
        $take = $all || $percent >= 100 ? $has : rock_part($has, $percent);
        if ($p === null || $take < 1 || (!$all && (int)$p['open'] < 1)) {
            return 0;
        }
        $day = harrow_today($now);
        $db->exec("UPDATE `v4_rock_pipes` SET `today` = IF(`day` = ?, `today`, 0) + ?, `day` = ?, `total` = `total` + ? WHERE `kind` = 'vault'", [$day, $take, $day, $take]);
        $db->exec('UPDATE `v4_harrow` SET `vault` = `vault` - ?, `spent` = `spent` + ?, `cavern` = `cavern` + ? WHERE `id` = 1', [$take, $take, $take]);
        return $take;
    });
}

/** The next residents with money put by. How far down that was, or 0 at the end of the list. */
function rock_pipe_people(int $now, int $percent, int $from): int
{
    global $db;
    return $db->transaction(function () use ($db, $now, $percent, $from): int {
        $saved = array_map(intval(...), array_column($db->all('SELECT `userid`, `saved` FROM `v4_resident_means` WHERE `userid` > ? ORDER BY `userid` LIMIT ' . MCC_ROCK_BATCH[0] . ' FOR UPDATE', [$from]), 'saved', 'userid'));
        $ids = array_keys($saved);
        $down = count($ids) < MCC_ROCK_BATCH[0] ? 0 : (int)end($ids);
        $take = [];
        if ($ids) {
            $spared = harrow_spared($ids);
            $free = string_free($ids);
            foreach ($db->all('SELECT `r`.`userid`, `u`.`level` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 WHERE `r`.`state` = 1 AND `r`.`userid` IN (' . implode(', ', $ids) . ')') as $u) {
                $id = (int)$u['userid'];
                $n = isset($spared[$id]) || !isset($free[$id]) ? 0 : min(rock_part($saved[$id], $percent), $saved[$id] - harrow_floor($id, (int)$u['level']));
                if ($n > 0) {
                    $take[$id] = $n;
                }
            }
        }
        if (!rock_pipe_in('people', array_sum($take), $now, $from, $down)) {
            return -1;
        }
        if ($take) {
            $case = implode(' ', array_map(fn (int $id, int $n): string => "WHEN {$id} THEN {$n}", array_keys($take), $take));
            $db->exec("UPDATE `v4_resident_means` SET `saved` = `saved` - CASE `userid` {$case} ELSE 0 END, `worth` = GREATEST(0, `worth` - CASE `userid` {$case} ELSE 0 END) WHERE `userid` IN (" . implode(', ', array_keys($take)) . ')');
        }
        return $down;
    });
}

/** The next gangs of theirs. */
function rock_pipe_gangs(int $now, int $percent, int $from): int
{
    global $db;
    return $db->transaction(function () use ($db, $now, $percent, $from): int {
        $rows = $db->all('SELECT `x`.`gang`, `x`.`kitty`, `x`.`members`, `x`.`near`, `x`.`broke` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` > ? ORDER BY `g`.`gangID` LIMIT ' . MCC_ROCK_BATCH[1] . ' FOR UPDATE', [$from]);
        $down = count($rows) < MCC_ROCK_BATCH[1] ? 0 : (int)end($rows)['gang'];
        $take = [];
        foreach ($rows as $x) {
            $n = (int)$x['broke'] > 0 || string_players_in([(int)$x['gang']], true) ? 0 : min(rock_part((int)$x['kitty'], $percent), (int)$x['kitty'] - resident_gang_ample((int)$x['members'], (int)$x['near']) - 1);
            if ($n > 0) {
                $take[(int)$x['gang']] = $n;
            }
        }
        if ($take) {               // the tax is asked of what a kitty has grown by, and this is not that
            $db->all("SELECT `id` FROM `v4_harrow_payers` WHERE `kind` = 'gang' AND `id` IN (" . implode(', ', array_keys($take)) . ') ORDER BY `id` FOR UPDATE');
        }
        if (!rock_pipe_in('gangs', array_sum($take), $now, $from, $down)) {
            return -1;
        }
        foreach ($take as $gang => $n) {
            $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` - ? WHERE `gang` = ?', [$n, $gang]);
            $db->exec("UPDATE `v4_harrow_payers` SET `seen` = GREATEST(0, `seen` - ?) WHERE `kind` = 'gang' AND `id` = ? AND `seen` >= 0", [$n, $gang]);
        }
        return $down;
    });
}

/** Every city fund that no player answers for, but the owner of the pipes and the Twelve. */
function rock_pipe_halls(int $now, int $percent): int
{
    global $db;
    return $db->transaction(function () use ($db, $now, $percent): int {
        $theirs = [];
        $not = implode(', ', array_map(intval(...), [rock_holder(), ...cast_ids()]));
        foreach ($db->all('SELECT `t`.`city` FROM `v4_hall_terms` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` AND `u`.`user_level` <> 0 WHERE `t`.`week` = ? AND `t`.`ousted` = 0 AND `t`.`userid` NOT IN (' . $not . ')', [turf_week()]) as $t) {
            $theirs[(int)$t['city']] = 1;
        }
        $take = [];
        foreach ($db->all('SELECT `city`, `balance` FROM `v4_hall_fund` ORDER BY `city` FOR UPDATE') as $f) {
            $n = isset($theirs[(int)$f['city']]) ? 0 : rock_part((int)$f['balance'], $percent);
            if ($n > 0) {
                $take[(int)$f['city']] = $n;
            }
        }
        if (!rock_pipe_in('halls', array_sum($take), $now)) {
            return -1;
        }
        foreach ($take as $city => $n) {
            $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` - ? WHERE `city` = ?', [$n, $city]);
        }
        return 0;
    });
}

/** One stretch of the pipe that is due, or of a round that is on its way. What it did, or ''. */
function rock_pipes_step(?int $now = null): string
{
    global $db;
    $now ??= time();
    if ((harrow(true)['rock'] ?? 0) < 1 || rock_holder() < 1 || !check_access('administrator', rock_holder())) {      // whoever may not turn them off may not leave them on
        return '';
    }
    foreach (rock_pipes() as $kind => $p) {
        $due = $p['began'] <= $now - MCC_ROCK_ROUND;
        if ($p['open'] < 1 || ($p['down'] === 0 && !$due)) {
            continue;
        }
        $from = $p['down'];
        if ($due) {            // a new round, and one that was left half way is over. Marked first: one that breaks is not begun again every minute
            if ($db->exec('UPDATE `v4_rock_pipes` SET `began` = ?, `down` = 0 WHERE `kind` = ? AND `began` = ? AND `down` = ?', [$now, $kind, $p['began'], $from]) !== 1) {
                continue;
            }
            $from = 0;
        }
        $percent = MCC_ROCK_PIPES[$kind][2][$p['open']] ?? 0;
        try {
            match ($kind) {
                'vault' => rock_pipe_vault($now, $percent),
                'people' => rock_pipe_people($now, $percent, $from),
                'gangs' => rock_pipe_gangs($now, $percent, $from),
                'halls' => rock_pipe_halls($now, $percent),
            };
        } catch (Throwable $e) {           // somebody had hold of a row: the round has not begun after all, and the next minute asks again
            if ($due && (str_starts_with($e->getMessage(), '1205') || str_starts_with($e->getMessage(), '1213'))) {
                $db->exec('UPDATE `v4_rock_pipes` SET `began` = ? WHERE `kind` = ? AND `began` = ? AND `down` = 0', [$p['began'], $kind, $now]);
            }
            throw $e;
        }
        return $kind;
    }
    return '';
}

resident_house_step('rockpipes', 60, function (array &$m): void {
    $from = hrtime(true);
    while (rock_pipes_step() !== '' && (hrtime(true) - $from) / 1e6 < MCC_ROCK_PIPE_MS);
}, function (): bool {
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_rock_pipes` WHERE `open` > 0 AND (`down` > 0 OR `began` <= ?) AND (SELECT `rock` FROM `v4_harrow` WHERE `id` = 1) > 0', [time() - MCC_ROCK_ROUND], 0) > 0;
});

/** Money out of the cavern: 'pocket' or 'vault'. Why not, or null. */
function rock_draw(int $userid, int $sum, string $to): ?string
{
    global $db;
    if ($sum < 1 || !in_array($to, ['pocket', 'vault'], true)) {
        return 'That is not a sum.';
    }
    $why = null;
    $db->attempt(function () use ($db, $userid, $sum, $to, &$why): bool {
        players_lock($userid);
        if (!rock_safe($userid)) {
            $why = 'You have to live out there.';
            return false;
        }
        $more = $to === 'vault' ? ', `vault` = `vault` + ' . $sum . ', `taken` = `taken` + ' . $sum : '';
        $page = $GLOBALS['mcc_ledger_page'] ?? null;
        $GLOBALS['mcc_ledger_page'] = 'house.php';               // staff who may read the books are not told of a page they may not see
        $given = $to !== 'pocket' || wallet_give($userid, 'money', $sum);
        $GLOBALS['mcc_ledger_page'] = $page;
        if (!$given) {
            $why = 'Try again in a moment.';
            return false;
        }
        if ($db->exec("UPDATE `v4_harrow` SET `cavern` = `cavern` - ?{$more} WHERE `id` = 1 AND `rock` = ? AND `cavern` >= ?", [$sum, $userid, $sum]) !== 1) {
            $why = 'There is not that much in the cavern.';
            return false;
        }
        staff_log('Blackfin Rock: $' . number_format($sum) . ' out of the cavern, to the ' . $to);
        return true;
    });
    harrow(true);
    return $why;
}

/* ---- the room ---- */

/** The cavern, drawn: the heap grows with what is in it, and a pipe that is open runs. */
function rock_cavern_art(int $money, array $pipes): string
{
    $p = fn (string $d, string $f, string $more = ''): string => "<path d='{$d}' fill='{$f}'{$more}/>";
    $o = $p('M0 0h800v300H0z', '#0D1016') . $p('M0 0h800v46l-60 20-70-14-90 26-120-20-110 18-120-24-90 22-80-18-60 14z', '#262B34') . $p('M0 300V96l44 40 20 70 40 94zM800 300V96l-44 40-20 70-40 94z', '#1C2028') . $p('M210 60l10 34 10-32zM560 62l9 42 12-44zM392 66l6 20 8-20z', '#262B34');
    $x = 96;
    foreach (MCC_ROCK_PIPES as $kind => $def) {
        $open = $pipes[$kind]['open'];
        $o .= $p("M{$x} 0h30v92h-30z", '#59606B') . $p("M{$x} 0h9v92h-9z", '#737B87') . $p('M' . ($x - 5) . ' 84h40v14h-40z', '#3D434C') . $p('M' . ($x - 5) . ' 30h40v8h-40z', '#3D434C') . "<circle cx='" . ($x + 15) . "' cy='56' r='11' fill='none' stroke='" . ($open > 0 ? '#E3B53A' : '#8A2F2A') . "' stroke-width='4'/>";
        if ($open > 0) {
            $w = 4 * $open + 2;
            $o .= "<rect class='pour' x='" . ($x + 15 - intdiv($w, 2)) . "' y='98' width='{$w}' height='176' fill='#F2C04A'/>";
        }
        $x += 193;
    }
    $h = $money < 1 ? 0 : (int)min(150, 14 + 13 * max(0, log10($money) - 4));
    if ($h > 0) {
        $top = 284 - $h;
        $o .= $p("M50 284C220 284 270 {$top} 400 {$top}S580 284 750 284z", '#C8932A') . $p('M130 284C260 284 300 ' . (284 - intdiv($h * 6, 10)) . ' 380 ' . (284 - intdiv($h * 6, 10)) . 'S540 284 690 284z', '#E3B53A');
        $r = art_random(77);
        for ($i = 0; $i < 26; $i++) {
            $cx = $r(230, 560);
            $o .= "<circle cx='{$cx}' cy='" . (280 - $r(0, (int)($h * 0.45 * max(0, 1 - abs($cx - 385) / 170)))) . "' r='4' fill='#F7DC86'/>";
        }
    }
    return "<svg class='cavern' viewBox='0 0 800 300' role='img' aria-label='A cavern under the mountain, with four pipes coming through the roof'>" . $o . $p('M0 280h800v20H0z', '#15181E') . '</svg>';
}

/** All of it, for whoever lives there. */
function rock_room(string $said, string $token): string
{
    $h = harrow(true);
    $pipes = rock_pipes();
    $today = harrow_today();
    $in = array_sum(array_map(fn (array $p): int => $p['day'] === $today ? $p['today'] : 0, $pipes));
    $o = "<section class='under'>" . rock_cavern_art($h['cavern'], $pipes) . "<div class='sum'><small>In the cavern</small><b>" . money_formatter($h['cavern']) . '</b><p>' . ($in > 0 ? money_formatter($in) . ' has come in today.' : 'Nothing has come in today.') . ' Nobody knows it is here, and nobody can reach it.</p></div></section>' . $said;
    $rows = '';
    foreach (MCC_ROCK_PIPES as $kind => [$name, $what, $percent]) {
        $p = $pipes[$kind];
        $taps = '';
        foreach (MCC_ROCK_TAPS as $n => $tap) {
            $taps .= "<label><input type='radio' name='{$kind}' value='{$n}'" . ($p['open'] === $n ? ' checked' : '') . "><span>{$tap}<small>" . ($n === 0 ? 'nothing' : "{$percent[$n]}% a day") . '</small></span></label>';
        }
        $rows .= "<fieldset><legend>{$name}</legend><p>{$what}</p><div class='taps'>{$taps}</div><p class='quiet'>" . money_formatter($p['day'] === $today ? $p['today'] : 0) . ' today, ' . money_formatter($p['total']) . ' in all.</p></fieldset>';
    }
    $o .= "<div class='pipes'><section><h4>The pipes</h4>" . play_form('rock.php', 'rock', $rows . "<button name='do' value='taps'>Turn the taps</button>", [], 'taps-form', $token)
        . "<p class='quiet'>They run by themselves, four times a day, for as long as you live here. Nobody gets angry about it and nobody is told. Real players lose nothing, and neither do the Twelve. A flood left on for weeks will leave the city poor, and then there is less to take.</p></section><section><h4>Take some out</h4>"
        . play_form('rock.php', 'rock', "<label for='rk-sum'>How much</label><input type='text' inputmode='numeric' id='rk-sum' name='sum' autocomplete='off' placeholder='All of it'><div class='two'><button name='do' value='pocket'>To your pocket</button><button name='do' value='vault' class='ghost'>To your vault</button></div>", [], '', $token)
        . "<p class='quiet'>Leave it empty for all of it.</p><h4>Put it out of reach</h4><p>" . money_formatter($h['vault']) . ' is in the vault of Old Man Harrow.</p>' . ($h['vault'] > 0 ? play_form('rock.php', 'rock', "<button name='do' value='all'>Send all of it here now</button>", [], '', $token) : '')
        . "<p class='quiet'>What you do for the city comes out of the vault, so send back what you want to spend.</p><p><a href='staff_harrow.php'>His room</a>, <a href='house.php'>your house</a></p></section></div>";
    return $o;
}
