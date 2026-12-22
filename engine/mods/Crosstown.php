<?php
declare(strict_types=1);

/**
 * LMCodes: Crosstown, a slow game of cards for two (crosstown.php). Nine corners, three by three. One player owns the streets, which
 * run across, the other the avenues, which run down; every card laid helps both, which is the whole trouble. Three lines of nine
 * trams make the pack. Two rounds, changing sides, so neither side is worth having. A move may take a day, so it can be played
 * with a friend over a week, for nothing or for a stake from the Back Room's own loss limit.
 *
 * `state` is what both may see; the pack and both hands are in `secret` and only crosstown_hand() reads a hand out of it, for its owner.
 */
const MCC_CROSS_LINES = ['red' => 'Red line', 'blue' => 'Blue line', 'green' => 'Green line'];
const MCC_CROSS_POINTS = ['flush' => 9, 'three' => 6, 'run' => 4, 'line' => 3, 'pair' => 1];
const MCC_CROSS_WORDS = ['flush' => 'a run on one line', 'three' => 'three alike', 'run' => 'a run', 'line' => 'all one line', 'pair' => 'a pair', '' => 'nothing'];
const MCC_CROSS_HAND = 3;
const MCC_CROSS_TURN = 86400;               // seconds for a move, and that an offer stands
const MCC_CROSS_OPEN = 3;                   // games a player may have going, offers with them
const MCC_CROSS_STAKE = 250;                // most staked, for each level of the lower player
const MCC_CROSS_FEE = 2;                    // percent of both stakes kept by the house
const MCC_CROSS_KEEP = 30;                  // days a finished game can be looked at

/** What three cards on one street or avenue make: [points, what]. Cards are 0 to 26: line times nine, plus the number less one. */
function crosstown_line(array $c): array
{
    $n = array_map(fn (int $x): int => $x % 9, $c);
    sort($n);
    $one = count(array_unique(array_map(fn (int $x): int => intdiv($x, 9), $c))) === 1;
    $run = $n[0] + 1 === $n[1] && $n[1] + 1 === $n[2];
    $what = $one && $run ? 'flush' : ($n[0] === $n[2] ? 'three' : ($run ? 'run' : ($one ? 'line' : ($n[0] === $n[1] || $n[1] === $n[2] ? 'pair' : ''))));
    return [MCC_CROSS_POINTS[$what] ?? 0, $what];
}

/** The three streets and the three avenues of a grid, as lists of squares. */
function crosstown_ways(): array
{
    return ['street' => [[0, 1, 2], [3, 4, 5], [6, 7, 8]], 'avenue' => [[0, 3, 6], [1, 4, 7], [2, 5, 8]]];
}

/** Points for each full street and avenue; null while there is a gap. */
function crosstown_score(array $grid): array
{
    return array_map(fn (array $ways): array => array_map(function (array $way) use ($grid): ?array {
        $c = array_map(fn (int $i): ?int => $grid[$i], $way);
        return in_array(null, $c, true) ? null : crosstown_line($c);
    }, $ways), crosstown_ways());
}

/** Lay out a round. In the first, 'a' has the streets and 'b' lays first; in the second it is the other way about. */
function crosstown_deal(array &$s, array &$x): void
{
    $s['round']++;
    $s['grid'] = array_fill(0, 9, null);
    $deck = array_values(array_filter(backroom_shuffle(1, 52), fn (int $c): bool => $c < 27));     // a full pack shuffled, and 27 of it kept
    foreach (['a', 'b'] as $side) {
        $x[$side] = array_splice($deck, 0, MCC_CROSS_HAND);
    }
    $x['deck'] = $deck;
    $s['street'] = $s['round'] === 1 ? 'a' : 'b';
    $s['turn'] = $s['round'] === 1 ? 'b' : 'a';
}

/** Lay a card. True when it was allowed. Deals the second round, or sets `over`, when the grid is full. */
function crosstown_lay(array &$s, array &$x, string $side, int $card, int $at): bool
{
    $i = array_search($card, $x[$side], true);
    if ($s['over'] || $s['turn'] !== $side || $i === false || !array_key_exists($at, $s['grid']) || $s['grid'][$at] !== null) {
        return false;
    }
    $s['grid'][$at] = $card;
    array_splice($x[$side], $i, 1, [array_shift($x['deck'])]);
    $s['last'] = ['side' => $side, 'at' => $at, 'card' => $card, 'round' => $s['round']];
    $s['turn'] = $side === 'a' ? 'b' : 'a';
    if (!in_array(null, $s['grid'], true)) {
        $got = crosstown_score($s['grid']);
        $sum = fn (string $way): int => array_sum(array_column($got[$way], 0));
        $street = $s['street'];
        $s['done'][] = ['grid' => $s['grid'], 'street' => $street, 'a' => $sum($street === 'a' ? 'street' : 'avenue'), 'b' => $sum($street === 'b' ? 'street' : 'avenue')];
        if ($s['round'] === 1) {
            crosstown_deal($s, $x);
        } else {
            $s['over'] = true;
        }
    }
    return true;
}

/** What each has over the rounds finished: ['a' => , 'b' => ]. */
function crosstown_totals(array $s): array
{
    return ['a' => array_sum(array_column($s['done'], 'a')), 'b' => array_sum(array_column($s['done'], 'b'))];
}

/**
 * How a regular plays: looks at each card on each corner and takes what is best for their ways less what it gives yours. Uses the
 * grid and their own three cards, no more. Returns [card, square].
 */
function crosstown_think(array $s, array $mine, string $side): array
{
    $seen = array_flip(array_merge($mine, array_filter($s['grid'], 'is_int')));
    $left = array_values(array_filter(range(0, 26), fn (int $c): bool => !isset($seen[$c])));
    $worth = function (array $c) use ($left): float {
        $c = array_values(array_filter($c, 'is_int'));
        if (count($c) === 3) {
            return (float)crosstown_line($c)[0];
        }
        if (!$c) {
            return 1.4;
        }
        $sum = $n = 0;
        foreach ($left as $i => $p) {
            if (count($c) === 2) {
                $sum += crosstown_line([...$c, $p])[0];
                $n++;
                continue;
            }
            foreach (array_slice($left, $i + 1) as $q) {
                $sum += crosstown_line([$c[0], $p, $q])[0];
                $n++;
            }
        }
        return $n > 0 ? $sum / $n : 0.0;
    };
    $ways = crosstown_ways();
    $own = $s['street'] === $side ? 'street' : 'avenue';
    $best = [$mine[0], (int)array_search(null, $s['grid'], true)];
    $top = -INF;
    foreach ($s['grid'] as $at => $is) {
        if ($is !== null) {
            continue;
        }
        $pair = ['street' => $ways['street'][intdiv($at, 3)], 'avenue' => $ways['avenue'][$at % 3]];
        $now = array_map(fn (array $way): float => $worth(array_map(fn (int $i): ?int => $s['grid'][$i], $way)), $pair);
        foreach ($mine as $card) {
            $sum = random_int(0, 40) / 100;                    // enough to make them human
            foreach ($pair as $k => $way) {
                $gain = $worth(array_map(fn (int $i): ?int => $i === $at ? $card : $s['grid'][$i], $way)) - $now[$k];
                $sum += $k === $own ? $gain : -$gain;
            }
            if ($sum > $top) {
                [$top, $best] = [$sum, [$card, $at]];
            }
        }
    }
    return $best;
}

// ---- games between people ----------------------------------------------------------------------------------------------------

function crosstown_max(int $level): int
{
    return backroom_level($level) * MCC_CROSS_STAKE;
}

/** A game $userid may look at, or null. */
function crosstown_get(int $id, int $userid): ?array
{
    global $db;
    $g = $db->row('SELECT * FROM `v4_crosstown` WHERE `id` = ? AND (`a` = ? OR `b` = ?)', [$id, $userid, $userid]);
    if ($g !== null) {
        $g['s'] = tables_unpack($g['state']);
    }
    return $g;
}

function crosstown_side(array $g, int $userid): string
{
    return (int)$g['a'] === $userid ? 'a' : 'b';
}

/** One player's own cards. The only way a hand leaves the secret. */
function crosstown_hand(array $g, int $userid): array
{
    return $g['status'] === 'live' ? tables_unpack($g['secret'])[crosstown_side($g, $userid)] : [];
}

/** Games a player has going, theirs to move first. */
function crosstown_games(int $userid): array
{
    global $db;
    $cols = '`g`.`id`, `g`.`a`, `g`.`b`, `g`.`asked`, `g`.`regular`, `g`.`stake`, `g`.`status`, `g`.`turn`, `g`.`until`, `g`.`winner`, `g`.`how`, `ua`.`username` AS `a_name`, `ub`.`username` AS `b_name`';
    $from = 'FROM `v4_crosstown` AS `g` LEFT JOIN `users` AS `ua` ON `ua`.`userid` = `g`.`a` LEFT JOIN `users` AS `ub` ON `ub`.`userid` = IF(`g`.`b` > 0, `g`.`b`, `g`.`asked`)';
    $all = $db->all("(SELECT {$cols} {$from} WHERE `g`.`a` = ? ORDER BY `g`.`id` DESC LIMIT 15) UNION (SELECT {$cols} {$from} WHERE `g`.`b` = ? ORDER BY `g`.`id` DESC LIMIT 15)", [$userid, $userid]);
    usort($all, fn (array $x, array $y): int => [$y['status'] === 'live' && (int)$y['turn'] === $userid, $y['status'] !== 'done', (int)$y['id']] <=> [$x['status'] === 'live' && (int)$x['turn'] === $userid, $x['status'] !== 'done', (int)$x['id']]);
    return $all;
}

/** Offers a player could take: made to them, then made to anybody. */
function crosstown_offers(int $userid): array
{
    global $db;
    return $db->all("SELECT `g`.`id`, `g`.`a`, `g`.`asked`, `g`.`stake`, `u`.`username` FROM `v4_crosstown` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`a`
                     WHERE `g`.`status` = 'offer' AND `g`.`asked` IN (0, ?) AND `g`.`until` > ? AND `g`.`a` <> ? ORDER BY `g`.`asked` DESC, `g`.`id` DESC LIMIT 12", [$userid, time(), $userid]);
}

/** Money back or won, counted on the day it was staked. Inside a transaction. */
function crosstown_pay(int $userid, int $amount, string $day, string $note): void
{
    global $db;
    if ($userid > 0 && $amount > 0) {
        $db->row('SELECT `userid` FROM `v4_backroom_players` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if (wallet_give($userid, 'money', $amount)) {
            $db->exec("UPDATE `v3_ledger` SET `note` = ?, `page` = 'crosstown.php' WHERE `id` = ? AND `userid` = ?", [$note, (int)$db->prepared_insert_id, $userid]);
            backroom_count($userid, $day, 'mate', 0, 0, $amount);
        }
    }
}

function crosstown_link(int $id, string $words): string
{
    return "<a href='crosstown.php?game={$id}'>{$words}</a>";
}

/** Whether $a and $b may play for money, or why not. */
function crosstown_apart(int $a, int $b, int $stake, int $level_a, int $level_b): ?string
{
    if ($stake <= 0) {
        return null;
    }
    if (accounts_shared([$a, $b])) {
        return 'You two play from the same device or address. You can still play for nothing.';
    }
    if (abs(tables_between([$a, $b])["{$a}-{$b}"] ?? 0) + $stake > tables_pair_limit($level_a, $level_b)) {
        return 'Enough money has gone between you two today. Play for less, or for nothing.';
    }
    return null;
}

function crosstown_busy(int $userid): bool
{
    global $db;
    return (int)$db->value("SELECT (SELECT COUNT(*) FROM `v4_crosstown` WHERE `a` = ? AND `status` IN ('offer', 'live')) + (SELECT COUNT(*) FROM `v4_crosstown` WHERE `b` = ? AND `status` = 'live')", [$userid, $userid]) >= MCC_CROSS_OPEN;
}

function crosstown_new(): array
{
    $s = ['round' => 0, 'grid' => [], 'street' => 'a', 'turn' => 'a', 'done' => [], 'over' => false, 'last' => null];
    $x = [];
    crosstown_deal($s, $x);
    return [$s, $x];
}

/** Ask somebody ($to, or 0 for anybody) to play. Returns why not, or null. */
function crosstown_offer(array $ir, int $to, int $stake): ?string
{
    global $db;
    $userid = (int)$ir['userid'];
    $level = (int)$ir['level'];
    return $db->transaction(function () use ($db, $ir, $userid, $level, $to, $stake) {
        $p = backroom_lock($userid, $level);
        if (crosstown_busy($userid)) {
            return 'You have ' . MCC_CROSS_OPEN . ' games going. Finish one first.';
        }
        if ($to === $userid) {
            return 'You would win, and you would lose. Ask somebody else.';
        }
        $them = $to > 0 ? $db->row('SELECT `userid`, `username`, `level`, `fedjail` FROM `users` WHERE `userid` = ?', [$to]) : null;
        if ($to > 0 && ($them === null || (int)$them['fedjail'] > 0 || talk_ignores($to, $userid))) {
            return 'They are not to be found.';
        }
        if ($stake > 0) {
            $most = min(crosstown_max($level), $them !== null ? crosstown_max((int)$them['level']) : PHP_INT_MAX);
            if ($them !== null && $stake > $most) {
                return 'The most you two can stake is ' . money_formatter($most) . '.';
            }
            $why = ($them !== null ? crosstown_apart($userid, $to, $stake, $level, (int)$them['level']) : null) ?? backroom_stake($p, 'mate', $stake, $most);
            if ($why !== null) {
                return $why;
            }
        }
        // told once an hour at most, however often it is offered and taken back
        $told = $to > 0 && $db->value('SELECT 1 FROM `v4_crosstown` WHERE `a` = ? AND `asked` = ? AND `made` > ? LIMIT 1', [$userid, $to, time() - 3600]) !== null;
        $db->insert('v4_crosstown', ['a' => $userid, 'asked' => $to, 'stake' => $stake, 'a_day' => $p['day'], 'until' => time() + MCC_CROSS_TURN, 'state' => '[]', 'secret' => '[]', 'made' => time()]);
        if ($to > 0 && !$told) {
            event_add($to, "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . '</a> asks you to a game of Crosstown' . ($stake > 0 ? ' for ' . money_formatter($stake) : ', for nothing') . ". <a href='crosstown.php'>Answer</a>");
        }
        return null;
    });
}

/** Play a regular, for nothing. Returns the game, or why not. */
function crosstown_practice(array $ir): array
{
    global $db;
    return $db->transaction(function () use ($db, $ir) {
        $userid = (int)$ir['userid'];
        $p = backroom_lock($userid, (int)$ir['level']);
        if (crosstown_busy($userid)) {
            return ['why' => 'You have ' . MCC_CROSS_OPEN . ' games going. Finish one first.'];
        }
        $in = regulars_tonight('k');
        $who = $in[random_int(0, count($in) - 1)];
        [$s, $x] = crosstown_new();
        crosstown_lay($s, $x, 'b', ...crosstown_think($s, $x['b'], 'b'));
        return ['game' => $db->insert('v4_crosstown', ['a' => $userid, 'regular' => $who, 'a_day' => $p['day'], 'status' => 'live', 'turn' => $userid, 'step' => 1, 'until' => time() + 7 * MCC_CROSS_TURN, 'state' => tables_pack($s), 'secret' => tables_pack($x), 'made' => time()])];
    });
}

/** Take an offer. Returns the game, or why not. */
function crosstown_take(array $ir, int $id): array
{
    global $db;
    $userid = (int)$ir['userid'];
    return $db->transaction(function () use ($db, $ir, $userid, $id) {
        $g = $db->row('SELECT * FROM `v4_crosstown` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($g === null || $g['status'] !== 'offer' || (int)$g['until'] <= time() || !in_array((int)$g['asked'], [0, $userid], true)) {
            return ['why' => 'Somebody else has taken it, or it was taken back.'];
        }
        if ((int)$g['a'] === $userid) {
            return ['why' => 'That is your own offer.'];
        }
        $p = backroom_lock($userid, (int)$ir['level']);
        if (crosstown_busy($userid)) {
            return ['why' => 'You have ' . MCC_CROSS_OPEN . ' games going. Finish one first.'];
        }
        $stake = (int)$g['stake'];
        $them = $db->row('SELECT `username`, `level` FROM `users` WHERE `userid` = ?', [(int)$g['a']]);
        if ($them === null) {
            return ['why' => 'They have left town.'];
        }
        if ($stake > 0) {
            $why = crosstown_apart($userid, (int)$g['a'], $stake, (int)$ir['level'], (int)$them['level']) ?? backroom_stake($p, 'mate', $stake, crosstown_max((int)$ir['level']));
            if ($why !== null) {
                return ['why' => $why];
            }
        }
        [$s, $x] = crosstown_new();
        $db->exec("UPDATE `v4_crosstown` SET `b` = ?, `b_day` = ?, `status` = 'live', `turn` = ?, `step` = 1, `until` = ?, `state` = ?, `secret` = ? WHERE `id` = ?",
            [$userid, $p['day'], $userid, time() + MCC_CROSS_TURN, tables_pack($s), tables_pack($x), $id]);
        event_add((int)$g['a'], "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . '</a> takes you on at Crosstown. They lay first. ' . crosstown_link($id, 'The game'));
        return ['game' => $id];
    });
}

/** Take back your offer, or turn down one made to you. */
function crosstown_drop(int $userid, int $id): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $id) {
        $g = $db->row('SELECT * FROM `v4_crosstown` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($g === null || $g['status'] !== 'offer' || !in_array($userid, [(int)$g['a'], (int)$g['asked']], true)) {
            return 'That offer is gone.';
        }
        crosstown_void($g);
        if ((int)$g['a'] !== $userid) {
            event_add((int)$g['a'], "They said no to a game of Crosstown" . ((int)$g['stake'] > 0 ? ', so your stake is back in your pocket.' : '.') . " <a href='crosstown.php'>Ask somebody else</a>");
        }
        return null;
    });
}

/** An offer that comes to nothing: the stake goes back. Inside a transaction, with the row locked. */
function crosstown_void(array $g): void
{
    global $db;
    $db->exec('DELETE FROM `v4_crosstown` WHERE `id` = ?', [(int)$g['id']]);
    crosstown_pay((int)$g['a'], (int)$g['stake'], $g['a_day'], 'Crosstown, stake back');
}

/** Lay a card. $step is the move the page showed, so the same tap twice lays one card. */
function crosstown_move(int $userid, int $id, int $step, int $card, int $at): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $id, $step, $card, $at) {
        $g = $db->row("SELECT * FROM `v4_crosstown` WHERE `id` = ? AND `status` = 'live' FOR UPDATE", [$id]);
        if ($g === null || !in_array($userid, [(int)$g['a'], (int)$g['b']], true)) {
            return 'That game is over.';
        }
        if ((int)$g['regular'] === 0 && (int)$g['until'] <= time()) {
            crosstown_overdue($g);
            return 'The day you had for that move ran out.';
        }
        if ((int)$g['turn'] !== $userid || (int)$g['step'] !== $step) {
            return 'It is not your move.';
        }
        $s = tables_unpack($g['state']);
        $x = tables_unpack($g['secret']);
        if (!crosstown_lay($s, $x, crosstown_side($g, $userid), $card, $at)) {
            return 'Pick a card, then an empty corner.';
        }
        $step++;
        while (!$s['over'] && (int)$g['regular'] > 0 && $s['turn'] === 'b') {
            crosstown_lay($s, $x, 'b', ...crosstown_think($s, $x['b'], 'b'));
            $step++;
        }
        $next = (int)$g[$s['turn']];
        // only somebody who is not here is told, and once an hour a game
        $tell = !$s['over'] && $next !== $userid && $next > 0 && ($s['told'][$s['turn']] ?? 0) < time() - 3600 && (int)$db->value('SELECT `laston` FROM `users` WHERE `userid` = ?', [$next], 0) < time() - 300;
        if ($tell) {
            $s['told'][$s['turn']] = time();
            event_add($next, 'Your move at Crosstown. You have a day. ' . crosstown_link($id, 'The game'));
        }
        $db->exec('UPDATE `v4_crosstown` SET `turn` = ?, `step` = ?, `until` = ?, `state` = ?, `secret` = ? WHERE `id` = ?',
            [$s['over'] ? 0 : $next, $step, time() + MCC_CROSS_TURN * ((int)$g['regular'] > 0 ? 7 : 1), tables_pack($s), $s['over'] ? '[]' : tables_pack($x), $id]);
        if ($s['over']) {
            $sum = crosstown_totals($s);
            crosstown_end($g, $sum['a'] === $sum['b'] ? 0 : ($sum['a'] > $sum['b'] ? 'a' : 'b'), 'played', $sum);
        }
        return null;
    });
}

/** Give the game up. */
function crosstown_give_up(int $userid, int $id): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $id) {
        $g = $db->row("SELECT * FROM `v4_crosstown` WHERE `id` = ? AND `status` = 'live' FOR UPDATE", [$id]);
        if ($g === null || !in_array($userid, [(int)$g['a'], (int)$g['b']], true)) {
            return 'That game is over.';
        }
        crosstown_end($g, crosstown_side($g, $userid) === 'a' ? 'b' : 'a', 'gave');
        return null;
    });
}

/** Finish a game and pay it out. $won is 'a', 'b' or 0 for level. Inside a transaction, with the row locked. */
function crosstown_end(array $g, string|int $won, string $how, ?array $sum = null): void
{
    global $db;
    $id = (int)$g['id'];
    $stake = (int)$g['stake'];
    $db->exec("UPDATE `v4_crosstown` SET `status` = 'done', `turn` = 0, `step` = `step` + 1, `winner` = ?, `how` = ?, `secret` = '[]', `until` = ? WHERE `id` = ?",
        [$won === 0 ? 0 : ((int)$g[$won] > 0 ? (int)$g[$won] : -1), $how, time(), $id]);
    if ((int)$g['regular'] > 0) {
        return;
    }
    $who = [(int)$g['a'] => 'a', (int)$g['b'] => 'b'];
    ksort($who);                                               // money and locks by player number, whoever won
    $names = $db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (?, ?)', array_keys($who));
    $names = array_column($names, 'username', 'userid');
    $prize = 2 * $stake - intdiv(2 * $stake * MCC_CROSS_FEE, 100);
    foreach ($who as $userid => $side) {
        $them = "<a href='viewuser.php?u={$g[$side === 'a' ? 'b' : 'a']}'>" . e($names[(int)$g[$side === 'a' ? 'b' : 'a']] ?? 'somebody') . '</a>';
        $score = $sum !== null ? ', ' . $sum[$side] . ' to ' . $sum[$side === 'a' ? 'b' : 'a'] : '';
        if ($won === 0) {
            crosstown_pay($userid, $stake, $g["{$side}_day"], 'Crosstown, level');
            $text = "You and {$them} finish level at Crosstown{$score}." . ($stake > 0 ? ' Your stake is back in your pocket.' : '');
        } elseif ($won === $side) {
            crosstown_pay($userid, $stake > 0 ? $prize : 0, $g["{$side}_day"], 'Won at Crosstown');
            $text = "You beat {$them} at Crosstown{$score}" . (['gave' => '. They gave it up', 'clock' => '. Their day ran out'][$how] ?? '') . ($stake > 0 ? '. ' . money_formatter($prize) . ' to you.' : '.');
        } else {
            $text = "{$them} beats you at Crosstown{$score}" . (['gave' => '. You gave it up', 'clock' => '. Your day ran out'][$how] ?? '') . '.';
        }
        event_add($userid, $text . ' ' . crosstown_link($id, 'See it'));
    }
    if ($won !== 0 && $stake > 0) {
        tables_flow((int)$g[$won === 'a' ? 'b' : 'a'], (int)$g[$won], $stake, 1, $how === 'played' ? 0 : 1);
    }
    if ($how === 'played') {
        foreach (array_keys($who) as $userid) {
            tables_rep($userid, 1, true);
        }
    }
}

/** A game or an offer whose time is up. Inside a transaction, with the row locked. */
function crosstown_overdue(array $g): void
{
    if ((int)$g['until'] > time() || $g['status'] === 'done') {
        return;
    }
    if ($g['status'] === 'offer') {
        crosstown_void($g);
        return;
    }
    crosstown_end($g, (int)$g['turn'] === (int)$g['a'] ? 'b' : 'a', 'clock');
}

/** Once a minute: whatever has run out, wherever the players are. */
function crosstown_sweep(): void
{
    global $db;
    foreach ($db->all("SELECT `id` FROM `v4_crosstown` WHERE `status` IN ('offer', 'live') AND `until` <= ? LIMIT 10", [time()]) as $r) {
        $db->transaction(function () use ($db, $r): void {
            $g = $db->row('SELECT * FROM `v4_crosstown` WHERE `id` = ? FOR UPDATE', [(int)$r['id']]);
            if ($g !== null) {
                crosstown_overdue($g);
            }
        });
    }
    if (random_int(1, 700) === 1) {
        $db->exec("DELETE FROM `v4_crosstown` WHERE `status` = 'done' AND `until` < ?", [time() - MCC_CROSS_KEEP * 86400]);
    }
}

/** A tram card: the number, and the line by colour, shape and name. */
function crosstown_card(int $c, string $class = ''): string
{
    $line = array_keys(MCC_CROSS_LINES)[intdiv($c, 9)];
    $mark = ['red' => "<circle cx='25' cy='53' r='8'/>", 'blue' => "<path d='M17 45h16v16H17z'/>", 'green' => "<path d='M25 44l10 17H15z'/>"][$line];
    return "<svg class='xc l-{$line} {$class}' viewBox='0 0 50 70' role='img' aria-label='" . ($c % 9 + 1) . ', ' . MCC_CROSS_LINES[$line] . "'><rect x='1' y='1' width='48' height='68' rx='5'/><path class='wire' d='M10 8h30'/><text x='25' y='38'>" . ($c % 9 + 1) . "</text>{$mark}</svg>";
}
