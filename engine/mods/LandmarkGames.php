<?php
declare(strict_types=1);

/**
 * LMCodes: the four landmarks with a mark to beat: the hammer, the bell run, the blind gun and the nine candles.
 *
 * Each is a small game of a few decisions, played on the server: the page only ever sends which button was pressed and
 * which move it thinks it is. A player has three tries a week at each, whenever they like. The house has marks up too,
 * under the names of residents, the same all week for everybody and worked out from the week's number.
 *
 * A game is a function of (its state, the move, the week's road, a roll) that returns the new state. State has 'n' (moves made),
 * 'over' and 'score' (what the board keeps, higher is better); the rest is the game's own. What the player must not see
 * is under 'hid', and landmark_run_shown() takes it out.
 */
const MCC_MARK_TRIES = 3;
const MCC_MARK_PAY = .2;                   // percent of an ordinary day for a perfect try, and less for less
const MCC_MARK_PRIZE = 1;                  // and once a week for beating the best the house has put up
/** city => [what the best score there can be, how the house does: from and to, for its best, its next and its third]. The odds are played out by tools/dev/landmark_odds.php. */
const MCC_MARKS = [
    4 => [100, [[95, 98], [88, 93], [74, 85]]],
    8 => [850, [[560, 660], [470, 550], [340, 450]]],
    12 => [120, [[101, 108], [86, 97], [62, 80]]],
    13 => [45, [[11, 17], [7, 10], [3, 6]]],
];
/** The hammer: pull => [its name, how far it drops, from and to]. */
const MCC_HAMMER_PULLS = [['A long pull', 22, 34], ['A short pull', 8, 15], ['A breath', 2, 6]];
const MCC_HAMMER_MOVES = 5;
/** The bell run: what you do before a corner => [its name, what it does to the speed, from and to]. */
const MCC_BELL_MOVES = [['Both brakes', -14, -9], ['Let her run', 5, 9], ['Pedal', 13, 19]];
const MCC_BELL_CORNERS = 5;
const MCC_GUN_SHELLS = 5;
const MCC_GUN_REACH = [20, 99];            // hundreds of yards
/** The candles: what he may be about to guard, and how often his eyes and his foot tell the truth about it, in a hundred. */
const MCC_CANDLE_GUARDS = ['high', 'low', 'wide'];
const MCC_CANDLE_TELLS = [80, 65];

/** The week, as the board counts it: a new one starts on Monday. 202652 */
function landmark_week(?int $now = null): int
{
    return (int)date('oW', $now ?? time());
}

/** The five corners for this week: how fast each can be taken, in miles an hour. The same for everybody. */
function landmark_corners(int $week): array
{
    $r = art_random($week * 13 + 5);
    $out = [];
    foreach ([[26, 34], [20, 28], [32, 42], [16, 24], [28, 40]] as [$a, $b]) {
        $out[] = $r($a, $b);
    }
    return $out;
}

/** A fresh go. $roll(from, to) is random_int, or a test's own. */
function landmark_run_new(int $city, callable $roll): array
{
    $s = ['n' => 0, 'over' => false, 'score' => 0];
    return match ($city) {
        4 => $s + ['up' => 100],
        8 => $s + ['mph' => 12, 'time' => 0, 'fell' => 0],
        12 => $s + ['shots' => [], 'hid' => ['at' => $roll(34, 85), 'by' => [-3, -2, 2, 3][$roll(0, 3)]]],
        13 => landmark_guard($s + ['out' => 0], $roll),
    };
}

/** The old master takes up a guard, and gives away what he gives away. */
function landmark_guard(array $s, callable $roll): array
{
    $is = $roll(0, 2);
    $tells = [];
    foreach (MCC_CANDLE_TELLS as $true) {
        $tells[] = $roll(1, 100) <= $true ? $is : ($is + $roll(1, 2)) % 3;
    }
    return ['tells' => $tells, 'hid' => ['is' => $is]] + $s;
}

/** One move. Returns the new state, or null for a move there is not. */
function landmark_run_step(int $city, array $s, int $move, int $week, callable $roll): ?array
{
    if ($s['over']) {
        return null;
    }
    $s['n']++;
    if ($city === 4) {                                                        // 9 is letting it be
        if ($move === 9 && $s['n'] > 1) {
            return ['over' => true, 'score' => 100 - $s['up']] + $s;
        }
        if (!isset(MCC_HAMMER_PULLS[$move])) {
            return null;
        }
        [, $from, $to] = MCC_HAMMER_PULLS[$move];
        $s['last'] = $roll($from, $to);
        $s['up'] -= $s['last'];
        if ($s['up'] < 0) {
            return ['over' => true, 'score' => 0, 'up' => 0, 'egg' => 1] + $s;
        }
        return $s['n'] >= MCC_HAMMER_MOVES || $s['up'] === 0 ? ['over' => true, 'score' => 100 - $s['up']] + $s : $s;
    }
    if ($city === 8) {
        if (!isset(MCC_BELL_MOVES[$move])) {
            return null;
        }
        [, $from, $to] = MCC_BELL_MOVES[$move];
        $mph = max(6, $s['mph'] + $roll($from, $to));
        $most = landmark_corners($week)[$s['n'] - 1];
        $s['time'] += intdiv(3600, $mph);                                      // tenths of a second, to the corner
        $s['last'] = $mph;
        $s['off'] = $mph > $most && $roll(1, 100) <= landmark_bell_risk($mph - $most) ? 1 : 0;
        if ($s['off']) {
            $s['fell']++;
            $s['time'] += 150;
            $mph = 6;
        }
        $s['mph'] = $mph;
        return $s['n'] >= MCC_BELL_CORNERS ? ['over' => true, 'score' => max(1, 1400 - $s['time'])] + $s : $s;
    }
    if ($city === 12) {
        if ($move < MCC_GUN_REACH[0] || $move > MCC_GUN_REACH[1]) {
            return null;
        }
        $miss = $move - $s['hid']['at'];
        $s['shots'][] = [$move, landmark_gun_call($miss)];
        $s['near'] = min($s['near'] ?? 99, abs($miss));
        $left = MCC_GUN_SHELLS - $s['n'];
        $s['score'] = max(1, 100 - 4 * $s['near'] + ($s['near'] <= 1 ? 5 * $left : 0));
        $s['over'] = $s['near'] <= 1 || $left === 0;
        $s['hid']['at'] += $s['hid']['by'];
        return $s;
    }
    if ($move === 9) {                                                        // put the sword down
        return $s['n'] < 2 ? null : ['over' => true, 'score' => landmark_candles($s['out'])] + $s;
    }
    if (!isset(MCC_CANDLE_GUARDS[$move])) {
        return null;
    }
    $s['was'] = $s['hid']['is'];
    if ($move !== $s['hid']['is']) {
        return ['over' => true, 'cut' => 1, 'score' => intdiv(landmark_candles($s['out']), 2)] + $s;
    }
    $s['out']++;
    return $s['out'] >= 9 ? ['over' => true, 'score' => landmark_candles(9)] + $s : landmark_guard($s, $roll);
}

/** What so many candles come to: one for the first, two for the second and so on. */
function landmark_candles(int $out): int
{
    return intdiv($out * ($out + 1), 2);
}

/** The chance in a hundred of coming off, this many miles an hour over what the corner will take. */
function landmark_bell_risk(int $over): int
{
    return $over < 1 ? 0 : min(95, 10 + 7 * $over);
}

/** What the voice on the telephone says of a shell: -3 (short by a mile) to 3 (over by one), and 0 for a hit. */
function landmark_gun_call(int $miss): int
{
    $far = abs($miss);
    return ($miss <=> 0) * ($far <= 1 ? 0 : ($far <= 5 ? 1 : ($far <= 14 ? 2 : 3)));
}

/** A score as the board shows it. */
function landmark_score_says(int $city, int $score): string
{
    return match ($city) {
        4 => $score < 1 ? 'Broke it' : ($score >= 100 ? 'Touching' : (100 - $score) . ' off'),
        7 => landmark_weighs($score),
        8 => number_format((1400 - $score) / 10, 1) . ' sec',
        12 => $score . ' points',
        default => $score . ($score === 1 ? ' point' : ' points'),
    };
}

/** What the house has put up this week, best first: scores. */
function landmark_house(int $city, int $week): array
{
    $r = art_random($week * 101 + $city * 7);
    return array_map(fn (array $b): int => $r($b[0], $b[1]), MCC_MARKS[$city][1]);
}

/** The board of the week: [['userid', 'username', 'best', 'house' => bool], ...], best first. Two queries, or one where the house has nothing up. */
function landmark_board(int $city, int $week, int $limit = 8): array
{
    global $db;
    $rows = [];
    foreach ($db->all('SELECT m.`userid`, m.`best`, u.`username` FROM `v4_landmark_marks` AS m INNER JOIN `users` AS u ON u.`userid` = m.`userid` WHERE m.`city` = ? AND m.`week` = ? AND m.`best` > 0 ORDER BY m.`best` DESC, m.`userid` LIMIT ' . max(1, $limit), [$city, $week]) as $r) {
        $rows[] = ['userid' => (int)$r['userid'], 'username' => (string)$r['username'], 'best' => (int)$r['best'], 'house' => false];
    }
    if (isset(MCC_MARKS[$city])) {
        $who = $db->all('SELECT u.`userid`, u.`username` FROM (SELECT `userid`, CRC32(CONCAT(`userid`, ?)) AS `lot` FROM `v4_residents` WHERE `state` = 1 ORDER BY `lot` LIMIT 3) AS r INNER JOIN `users` AS u ON u.`userid` = r.`userid` ORDER BY r.`lot`', ["|{$week}|{$city}"]);
        foreach (landmark_house($city, $week) as $i => $score) {
            $rows[] = ['userid' => (int)($who[$i]['userid'] ?? 0), 'username' => (string)($who[$i]['username'] ?? ['The house', 'The house, on a bad day', 'A passer-by'][$i]), 'best' => $score, 'house' => true];
        }
        usort($rows, fn (array $a, array $b): int => $b['best'] <=> $a['best'] ?: $a['house'] <=> $b['house']);
    }
    return array_slice($rows, 0, $limit);
}

/** How somebody stands this week: ['best', 'tries' => how many are left, 'beat', 'run' => the go under way or null]. */
function landmark_mark(int $userid, int $city, int $week, bool $lock = false): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_landmark_marks` WHERE `city` = ? AND `week` = ? AND `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$city, $week, $userid]);
    $run = json_decode((string)($r['run'] ?? ''), true);
    return ['best' => (int)($r['best'] ?? 0), 'tries' => max(0, MCC_MARK_TRIES - (int)($r['tries'] ?? 0)), 'beat' => (int)($r['beat'] ?? 0) > 0, 'run' => is_array($run) ? $run : null];
}

/** A go as its player may see it. */
function landmark_run_shown(?array $run): ?array
{
    unset($run['hid']);
    return $run;
}

/** Begin a try. */
function landmark_try(int $userid, int $city, ?int $now = null, ?callable $roll = null): array
{
    global $db;
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($db, $userid, $city, $roll): array|string {
        $week = landmark_week($now);
        $db->run('INSERT INTO `v4_landmark_marks` (`city`, `week`, `userid`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `tries` = `tries`', [$city, $week, $userid]);
        $m = landmark_mark($userid, $city, $week, true);
        if ($m['run'] !== null && !$m['run']['over']) {
            return 'You are in the middle of one.';
        }
        if ($m['tries'] < 1) {
            return 'You have had your ' . MCC_MARK_TRIES . ' for this week. The board is wiped on Monday.';
        }
        $db->exec('UPDATE `v4_landmark_marks` SET `tries` = `tries` + 1, `run` = ? WHERE `city` = ? AND `week` = ? AND `userid` = ?', [json_encode(landmark_run_new($city, $roll ?? random_int(...))), $city, $week, $userid]);
        [$title, $text] = [
            4 => ['The egg is on the anvil', 'Everybody stops work to watch. Nobody says anything, which is worse.'],
            8 => ['Off you go', 'Somebody lets go of the saddle. You did not know they had been holding it.'],
            12 => ['Loaded', '&ldquo;Range?&rdquo; says the telephone.'],
            13 => ['He salutes', 'Nine flames, all standing up straight.'],
        ][$city];
        return ['info', $title, $text];
    }, $now);
}

/** One move in a try. $n is the move the player's page thought it was, so the same press from two windows is one move. */
function landmark_move(int $userid, int $city, int $move, int $n, ?int $now = null, ?callable $roll = null): array
{
    global $db;
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($db, $userid, $city, $move, $n, $roll): array|string {
        $week = landmark_week($now);
        $m = landmark_mark($userid, $city, $week, true);
        if ($m['run'] === null || $m['run']['over'] || $m['run']['n'] !== $n) {
            return 'That move has been made.';
        }
        $s = landmark_run_step($city, $m['run'], $move, $week, $roll ?? random_int(...));
        if ($s === null) {
            return 'You cannot do that now.';
        }
        [$tone, $title, $text] = landmark_move_says($city, $s, $move);
        $pay = 0;
        $prize = false;
        if ($s['over']) {
            $pay = $s['score'] > 0 ? landmark_sum(MCC_MARK_PAY * min(1, $s['score'] / MCC_MARKS[$city][0]), $level) : 0;
            $prize = !$m['beat'] && $s['score'] > landmark_house($city, $week)[0];
            $pay += $prize ? landmark_sum(MCC_MARK_PRIZE, $level) : 0;
            if ($pay > 0 && !wallet_give($userid, 'money', $pay)) {
                return 'You could not carry any more money.';
            }
            $text .= ' <b>' . landmark_score_says($city, $s['score']) . '.</b>' . ($prize ? ' That is better than anybody in the house has done this week, and there was money on it.' : '');
            $tone = $prize ? 'jackpot' : $tone;
        }
        $db->exec('UPDATE `v4_landmark_marks` SET `run` = ?, `best` = GREATEST(`best`, ?), `beat` = GREATEST(`beat`, ?) WHERE `city` = ? AND `week` = ? AND `userid` = ?',
            [json_encode($s), $s['over'] ? $s['score'] : 0, $prize ? 1 : 0, $city, $week, $userid]);
        return [$tone, $title, $text, ['money' => $pay]];
    }, $now);
}

/** What just happened, in words: [tone, title, text]. */
function landmark_move_says(int $city, array $s, int $move): array
{
    if ($city === 4) {
        return match (true) {
            isset($s['egg']) => ['lose', 'Scrambled', 'It came down ' . $s['last'] . ', and it did not have ' . $s['last'] . ' to come. Somebody hands you a cloth.'],
            $s['over'] && $s['up'] <= 5 => ['win', 'You could not get a card under it', 'The foreman bends down, looks through the gap, and has to hold his breath to do it.'],
            $s['over'] => ['win', 'You let go of the chain', 'There is daylight under it, and more than you would like.'],
            default => ['info', "Down {$s['last']}", $s['up'] > 40 ? 'The chain goes through your hands like something alive.' : ($s['up'] > 12 ? 'You can see the egg in the shine on the underside.' : 'Nobody in the building is breathing.')],
        };
    }
    if ($city === 8) {
        $off = $s['off'] ? ['lose', 'Off', "You went into it at {$s['last']}, and out of it without the bicycle. Fifteen seconds, and somebody else's hedge."] : ['info', "{$s['last']} miles an hour", ['You brake until it smells.', 'The cobbles come up through your teeth.', 'Your feet cannot keep up with your feet.'][$move] . ($s['over'] ? '' : ' You are round.')];
        return $s['over'] ? [$s['fell'] ? 'info' : 'win', $s['off'] ? 'You finish on foot' : 'The river', ($s['fell'] === 0 ? 'Upright, all the way, with your hat on.' : 'A don writes it down and does not look at your knees.')] : $off;
    }
    if ($city === 12) {
        [$range, $call] = end($s['shots']);
        $says = MCC_GUN_CALLS[$call];
        return $call === 0 ? ['win', 'Hit', '&ldquo;Oh,&rdquo; says the telephone. &ldquo;Oh, very good.&rdquo;'] : ['info', $says[0], $says[1] . ($s['over'] ? ' That was the last shell.' : '')];
    }
    return match (true) {
        isset($s['cut']) => ['lose', 'Touched', 'He had gone ' . MCC_CANDLE_GUARDS[$s['was']] . '. The point rests on your top button. He keeps half of what you had.'],
        $s['over'] && $s['out'] < 9 => ['win', 'You put the sword down', 'He looks at the candles still burning, and bows to you, not to them.'],
        $s['over'] => ['jackpot', 'Dark', 'Nine. He lights one again to look at your face.'],
        default => ['info', 'Out', 'The smoke goes straight up. ' . ($s['out'] === 1 ? 'One' : ['', '', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight'][$s['out']]) . '.'],
    };
}

/** What the telephone says: call => [title, text]. */
const MCC_GUN_CALLS = [
    -3 => ['Short, by a long way', '&ldquo;You have killed some fish.&rdquo;'], -2 => ['Short', '&ldquo;More. Not a great deal more.&rdquo;'], -1 => ['Just short', '&ldquo;They felt the spray.&rdquo;'], 0 => ['Hit', ''],
    1 => ['Just over', '&ldquo;It took a man\'s hat off.&rdquo;'], 2 => ['Over', '&ldquo;Less. Not a great deal less.&rdquo;'], 3 => ['Over, by a long way', '&ldquo;Is that somebody\'s house?&rdquo;'],
];
