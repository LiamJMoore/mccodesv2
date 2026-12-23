<?php
declare(strict_types=1);

/**
 * The casino floor: three slot machines, a roulette table, and the man with the lucky boxes (casino.php is the door).
 *
 * The house's share is never typed in here. A machine is a strip of symbols and a list of lines that pay; casino_odds() counts
 * every way the reels can stop and works the rest out, the page prints what it says, and tests/v4/floor.py counts again, stop by
 * stop. Change a strip or a line and the page changes with it; the test wants the share between 3 and 6 percent.
 *
 * Every stop on a strip is as likely as any other, all the strips are printed on the page, and the window shows only the line that
 * counts: nothing is drawn just above or below it to look like bad luck. Less back than was staked is never shown as a win.
 *
 * A round is played under the player's row in v4_backroom_players, which holds the day's loss limit for all the house's games
 * (engine/mods/Backroom.php). It names the round it follows, so one press that arrives twice is one spin.
 *
 * What it does to the economy: it takes money out, about $3 to $5 of each $100 staked, and no more in a day than the loss limit.
 * The lucky boxes cost more than they give in cash and hand out about three gold in five boxes, as they always did.
 */

const MCC_SLOTS_BET = 250;          // the most on one pull, for each level
const MCC_ROULETTE_BET = 150;       // the most on the table for one spin, for each level
const MCC_BOX_COST = 1000;
const MCC_BOXES_A_DAY = 5;
/** The numbers printed red on a roulette wheel; the rest are black and 0 is green. */
const MCC_REDS = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];
/** The numbers in the order they go round the wheel, clockwise. */
const MCC_WHEEL = [0, 32, 15, 19, 4, 21, 2, 25, 17, 34, 6, 27, 13, 36, 11, 30, 8, 23, 10, 5, 24, 16, 33, 1, 20, 14, 31, 9, 22, 18, 29, 7, 28, 12, 35, 3, 26];
const MCC_WHEEL_PAST = 12;          // numbers remembered on the board beside the wheel
/** Bets on more than one number: what is printed on the felt. A bet on one number is n0 to n36. */
const MCC_ROULETTE_BETS = ['d1' => '1st 12', 'd2' => '2nd 12', 'd3' => '3rd 12', 'low' => '1 to 18', 'even' => 'Even', 'red' => 'Red', 'black' => 'Black', 'odd' => 'Odd', 'high' => '19 to 36',
    'c1' => 'Column 1', 'c2' => 'Column 2', 'c3' => 'Column 3'];
const MCC_CHIPS = [1, 5, 25, 100, 500, 2500, 10000];

/**
 * The machines. 'strip' is one reel, stop by stop; every reel on a machine has the same one. 'lines' are read from the top and the
 * first that fits pays: [times the stake, what it wants], where a symbol with a number means at least so many of it, anywhere on
 * the line, and a list means one of each, in any order.
 */
const MCC_MACHINES = [
    'tram' => ['name' => 'Last Tram', 'reels' => 3, 'say' => 'Small and often. It pays about one pull in three, and never very much.',
        'strip' => ['tram', 'rain', 'ticket', 'lamp', 'rain', 'bell', 'ticket', 'rain', 'lamp', 'ticket', 'rain', 'bell', 'rain', 'ticket', 'lamp', 'rain'],
        'lines' => [[100, 'tram', 3], [30, 'bell', 3], [10, 'lamp', 3], [6, 'ticket', 3], [10, 'tram', 2], [4, 'bell', 2], [2, 'lamp', 2], [2, 'ticket', 2]]],
    'alibi' => ['name' => 'The Alibi', 'reels' => 3, 'say' => 'A hat, a pair of gloves and a key, in any order, and you were never there.',
        'strip' => ['hat', 'cat', 'match', 'gloves', 'watch', 'cat', 'key', 'match', 'gloves', 'cat', 'watch', 'hat', 'match', 'key', 'cat', 'gloves', 'watch', 'match', 'key', 'cat'],
        'lines' => [[75, 'hat', 3], [20, ['hat', 'gloves', 'key'], 1], [15, 'gloves', 3], [15, 'key', 3], [20, 'watch', 3], [10, 'match', 3], [3, 'watch', 2], [2, 'match', 2]]],
    'vault' => ['name' => 'The Strongroom', 'reels' => 4, 'say' => 'Four reels, long silences, and a very heavy door.',
        'strip' => ['door', 'mouse', 'coin', 'dial', 'bar', 'coin', 'mouse', 'dial', 'coin', 'bar'],
        'lines' => [[250, 'door', 4], [50, 'dial', 4], [40, 'bar', 4], [15, 'coin', 4], [20, 'door', 3], [8, 'dial', 3], [6, 'bar', 3], [3, 'coin', 3]]],
];
/** Every symbol: one of it, and several. */
const MCC_SYMBOLS = ['tram' => ['tram', 'trams'], 'bell' => ['bell', 'bells'], 'lamp' => ['lamp', 'lamps'], 'ticket' => ['ticket', 'tickets'], 'rain' => ['rain', 'rain'],
    'hat' => ['hat', 'hats'], 'gloves' => ['pair of gloves', 'pairs of gloves'], 'key' => ['key', 'keys'], 'watch' => ['watch', 'watches'], 'match' => ['matchbook', 'matchbooks'], 'cat' => ['cat', 'cats'],
    'door' => ['door', 'doors'], 'dial' => ['dial', 'dials'], 'bar' => ['bar', 'bars'], 'coin' => ['coin', 'coins'], 'mouse' => ['mouse', 'mice']];

// ---- the odds --------------------------------------------------------------------------------------------------------

/** Which line of a machine the symbols in the window make, or null. */
function casino_line(string $machine, array $shown): ?int
{
    $n = array_count_values($shown);
    foreach (MCC_MACHINES[$machine]['lines'] as $i => [, $what, $need]) {
        foreach ((array)$what as $s) {
            if (($n[$s] ?? 0) < $need) {
                continue 2;
            }
        }
        return $i;
    }
    return null;
}

/**
 * A machine worked out from its strip and its lines, by counting: ['ways' => all the ways it can stop, 'hits' => how many make each
 * line, 'back' => what comes back, in stakes, if every way comes up once]. The house's share is 1 - back / ways.
 */
function casino_odds(string $machine): array
{
    static $known = [];
    if (isset($known[$machine])) {
        return $known[$machine];
    }
    $m = MCC_MACHINES[$machine];
    $on = array_count_values($m['strip']);
    $rows = [[[], 1]];                                              // symbols so far, and how many ways there are to have them
    for ($r = 0; $r < $m['reels']; $r++) {
        $next = [];
        foreach ($rows as [$shown, $ways]) {
            foreach ($on as $s => $k) {
                $next[] = [[...$shown, $s], $ways * $k];
            }
        }
        $rows = $next;
    }
    $hits = array_fill(0, count($m['lines']), 0);
    $back = 0;
    foreach ($rows as [$shown, $ways]) {
        $i = casino_line($machine, $shown);
        if ($i !== null) {
            $hits[$i] += $ways;
            $back += $ways * $m['lines'][$i][0];
        }
    }
    return $known[$machine] = ['ways' => count($m['strip']) ** $m['reels'], 'hits' => $hits, 'back' => $back];
}

/** The house's share of what is staked on a machine or at the wheel, in percent, as it is printed: '3.1'. */
function casino_share(string $game): string
{
    $o = $game === 'wheel' ? ['back' => 36, 'ways' => 37] : casino_odds($game);
    return number_format(100 - 100 * $o['back'] / $o['ways'], 1);
}

/** What a line of a pay table asks for, in words. */
function casino_line_name(array $line): string
{
    [, $what, $need] = $line;
    return is_array($what) ? 'A hat, gloves and a key' : [2 => 'Two ', 3 => 'Three ', 4 => 'Four '][$need] . MCC_SYMBOLS[$what][1];
}

/** Whether a bet wins on a number. */
function roulette_covers(string $spot, int $n): bool
{
    return match (true) {
        $spot[0] === 'n' => (int)substr($spot, 1) === $n,
        $n === 0 => false,
        $spot === 'red' => in_array($n, MCC_REDS, true),
        $spot === 'black' => !in_array($n, MCC_REDS, true),
        $spot === 'odd' => $n % 2 === 1,
        $spot === 'even' => $n % 2 === 0,
        $spot === 'low' => $n <= 18,
        $spot === 'high' => $n >= 19,
        $spot[0] === 'd' => intdiv($n - 1, 12) + 1 === (int)$spot[1],
        default => ($n - 1) % 3 + 1 === (int)$spot[1],
    };
}

/** What a winning bet brings back, its own stake in it, in stakes. 36 shared out over the numbers it covers: every bet has the same odds. */
function roulette_pays(string $spot): int
{
    return $spot[0] === 'n' ? 36 : (in_array($spot[0], ['d', 'c'], true) ? 3 : 2);
}

function roulette_spot(string $spot): bool
{
    return isset(MCC_ROULETTE_BETS[$spot]) || (preg_match('/^n(\d|[12]\d|3[0-6])$/', $spot) === 1);
}

function roulette_name(string $spot): string
{
    return MCC_ROULETTE_BETS[$spot] ?? substr($spot, 1);
}

/**
 * The bets on a posted form: ['n17' => 50, 'red' => 100], or a sentence saying what is wrong. Three ways to send them: 'bets' as the
 * script writes it (n17:50,red:100); 'on[]' ticks, a 'chip' on each, without the script; and 'number' with 'bet', as the old page did.
 */
function roulette_bets(array $post): array|string
{
    if (isset($post['number'])) {
        $n = in_int('number', 99, $post);
        return $n > 36 ? 'The Numbers are only 0 - 36.' : ["n{$n}" => in_int('bet', 0, $post)];
    }
    $out = [];
    $typed = in_str('bets', 1200, '', $post);
    if ($typed !== '') {
        foreach (explode(',', $typed) as $b) {
            if (!preg_match('/^([a-z]+\d*):([1-9]\d{0,8})$/', $b, $m) || !roulette_spot($m[1])) {
                return 'That is not a bet on this table.';
            }
            $out[$m[1]] = ($out[$m[1]] ?? 0) + (int)$m[2];
        }
        return $out;
    }
    $chip = in_int('chip', 0, $post);
    if (!in_array($chip, MCC_CHIPS, true)) {
        return 'Pick a chip first.';
    }
    foreach (is_array($post['on'] ?? null) ? $post['on'] : [] as $spot) {
        if (!is_string($spot) || !roulette_spot($spot)) {
            return 'That is not a bet on this table.';
        }
        $out[$spot] = $chip;
    }
    return $out;
}

// ---- playing ---------------------------------------------------------------------------------------------------------

/** The last round on each of these games: ['wheel' => row]. */
function casino_rounds(int $userid): array
{
    global $db;
    return array_column($db->all('SELECT * FROM `v4_floor_rounds` WHERE `userid` = ?', [$userid]), null, 'game');
}

/**
 * Take a stake for one of these games, if the ceiling, the day's limit and the pocket allow. $p is the row from backroom_lock().
 * Null when it was taken, or [title, sentence].
 */
function casino_stake(array $p, string $code, int $bet, int $most): ?array
{
    if ($bet < 1) {
        return ['No bet', 'Put something down first.'];
    }
    if ($bet > $most) {
        return ['Too rich for your level', 'You have gone over the max bet. It is ' . money_formatter($most) . '.'];
    }
    $left = backroom_left($p);
    if ($bet > $left) {
        return $left < 1 ? ['That is your limit', 'You have reached your loss limit for today. The house opens to you again at midnight.']
            : ['Past your limit', 'That could take you past your loss limit. You have ' . money_formatter($left) . ' of it left today.'];
    }
    if (!wallet_take((int)$p['userid'], 'money', $bet)) {
        return ['Empty pockets', 'You are trying to bet more than you have.'];
    }
    backroom_count((int)$p['userid'], $p['day'], $code, 1, $bet, 0);
    return null;
}

/**
 * One round: the stake, the result and the money, all or nothing. $after is the round the player's page was showing; if there has
 * been another since, this was the same press arriving again, and nothing happens (null: an old form, which does not say).
 * $play decides the result once the stake is taken: [what came, what it pays].
 * ['round' => row, 'was' => what the last round came to] or ['why' => [title, sentence]].
 */
function casino_round(int $userid, int $level, string $game, string $code, int $bet, int $most, ?int $after, string $bets, callable $play): array
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $level, $game, $code, $bet, $most, $after, $bets, $play): array {
        $p = backroom_lock($userid, $level);
        $last = $db->row('SELECT * FROM `v4_floor_rounds` WHERE `userid` = ? AND `game` = ? FOR UPDATE', [$userid, $game]);
        if ($after !== null && $after !== (int)($last['round'] ?? 0)) {
            return ['why' => ['Once is enough', 'That one had already been played. Nothing more was taken.']];
        }
        $why = casino_stake($p, $code, $bet, $most);
        if ($why !== null) {
            return ['why' => $why];
        }
        [$came, $paid] = $play();
        if ($paid > 0) {
            wallet_give($userid, 'money', $paid);
            backroom_count($userid, $p['day'], $code, 0, 0, $paid);
        }
        $past = $last === null || $last['past'] === '' ? [] : explode(',', $last['past']);
        $row = ['userid' => $userid, 'game' => $game, 'round' => (int)($last['round'] ?? 0) + 1, 'came' => $came, 'bets' => $bets, 'staked' => $bet, 'paid' => $paid,
            'past' => $game === 'wheel' ? implode(',', array_slice([$came, ...$past], 0, MCC_WHEEL_PAST)) : '', 'at' => time()];
        if ($last === null) {
            $db->insert('v4_floor_rounds', $row);
        } else {
            $db->run('UPDATE `v4_floor_rounds` SET `round` = ?, `came` = ?, `bets` = ?, `staked` = ?, `paid` = ?, `past` = ?, `at` = ? WHERE `userid` = ? AND `game` = ?',
                [$row['round'], $came, $bets, $bet, $paid, $row['past'], $row['at'], $userid, $game]);
        }
        return ['round' => $row, 'was' => $last['came'] ?? ''];
    });
}

/** Pull the lever of a machine. See casino_round(). */
function slots_pull(int $userid, int $level, string $machine, int $bet, ?int $after): array
{
    $r = casino_round($userid, $level, $machine, 'slot', $bet, $level * MCC_SLOTS_BET, $after, '', function () use ($machine, $bet): array {
        $m = MCC_MACHINES[$machine];
        $stops = [];
        for ($i = 0; $i < $m['reels']; $i++) {
            $stops[] = random_int(0, count($m['strip']) - 1);
        }
        $line = casino_line($machine, slots_shown($machine, $stops));
        return [implode(',', $stops), $line === null ? 0 : $bet * $m['lines'][$line][0]];
    });
    if (isset($r['round']) && casino_line($machine, slots_shown($machine, slots_stops($machine, $r['round']['came']))) === 0) {
        wire_post('money', $userid, 'got the top line on ' . MCC_MACHINES[$machine]['name'] . ', and ' . money_formatter($r['round']['paid']) . ' with it');
    }
    return $r;
}

/** Stops as they are kept: '3,0,12'. A machine nobody has pulled yet stands on its first line of symbols. */
function slots_stops(string $machine, string $came): array
{
    $m = MCC_MACHINES[$machine];
    $stops = $came === '' ? [] : array_map('intval', explode(',', $came));
    return count($stops) === $m['reels'] && max($stops) < count($m['strip']) ? $stops : [1, 2, 3, 4];
}

/** The symbols at those stops. */
function slots_shown(string $machine, array $stops): array
{
    return array_map(fn (int $s): string => MCC_MACHINES[$machine]['strip'][$s], array_slice($stops, 0, MCC_MACHINES[$machine]['reels']));
}

/** Spin the wheel once for everything on the table. See casino_round(). */
function roulette_spin(int $userid, int $level, array $bets, ?int $after): array
{
    ksort($bets);
    $kept = implode(',', array_map(fn ($k, $n) => "{$k}:{$n}", array_keys($bets), $bets));
    return casino_round($userid, $level, 'wheel', 'roul', array_sum($bets), $level * MCC_ROULETTE_BET, $after, $kept, function () use ($bets): array {
        $ball = random_int(0, 36);
        $paid = 0;
        foreach ($bets as $spot => $n) {
            $paid += roulette_covers((string)$spot, $ball) ? $n * roulette_pays((string)$spot) : 0;
        }
        return [(string)$ball, $paid];
    });
}

/** The tone of a finished round. Getting the stake back is not a win, and getting less than the stake back is a loss. */
function casino_tone(int $staked, int $paid): string
{
    return $paid > $staked ? ($paid >= $staked * 30 ? 'jackpot' : 'win') : ($paid === $staked ? 'info' : 'lose');
}

/** Open a lucky box. Returns the outcome to show. */
function box_open(int $userid, int $level): string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $level): string {
        $p = backroom_lock($userid, $level);
        $left = backroom_left($p);
        $me = $db->row('SELECT `money`, `boxes_opened` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ((int)$me['boxes_opened'] >= MCC_BOXES_A_DAY) {
            return play_outcome('info', 'No more today', 'Sorry, you have already opened ' . MCC_BOXES_A_DAY . ' boxes today. Come back tomorrow.');
        }
        if ($left < MCC_BOX_COST) {
            return play_outcome('info', 'That is your limit', 'A box could take you past your loss limit for today. You have ' . money_formatter($left) . ' of it left.');
        }
        // paid for and counted in one statement, which refuses a sixth box or an empty pocket
        if ($db->exec('UPDATE `users` SET `boxes_opened` = `boxes_opened` + 1, `money` = `money` - ? WHERE `userid` = ? AND `boxes_opened` < ? AND `money` >= ?', [MCC_BOX_COST, $userid, MCC_BOXES_A_DAY, MCC_BOX_COST]) !== 1) {
            return play_outcome('info', 'Not enough on you', 'Sorry, it costs ' . money_formatter(MCC_BOX_COST) . ' to open a box.');
        }
        ledger_add($userid, 'money', -MCC_BOX_COST, 'a box');
        backroom_count($userid, $p['day'], 'box', 1, MCC_BOX_COST, 0);
        $n = random_int(1, 5);
        if ($n === 1) {
            $crystals = random_int(1, 5);
            wallet_give($userid, 'crystals', $crystals);
            return play_outcome('win', 'Something glitters', 'Gold, wrapped in newspaper.', ['crystals' => $crystals, 'money' => -MCC_BOX_COST]);
        }
        if ($n === 2) {
            $money = random_int(330, 3300);
            wallet_give($userid, 'money', $money);
            backroom_count($userid, $p['day'], 'box', 0, 0, $money);
            return play_outcome($money > MCC_BOX_COST ? 'win' : 'lose', 'A roll of notes', 'There was ' . money_formatter($money) . ' in it.', ['money' => $money - MCC_BOX_COST]);
        }
        if ($n === 3) {
            $have = max(0, (int)$me['money'] - MCC_BOX_COST);
            $stole = min(random_int(intdiv($have, 10), intdiv($have, 5)), 5000, $left - MCC_BOX_COST);       // what is stolen counts as lost here, so it stops at the limit too
            if ($stole > 0) {
                wallet_take($userid, 'money', $stole);
                backroom_count($userid, $p['day'], 'box', 0, $stole, 0);
            }
            return play_outcome('lose', 'Empty, and so is your pocket', 'While you looked inside, somebody went through your coat and took ' . ($stole > 0 ? money_formatter($stole) : 'nothing, for want of anything') . '.', ['money' => -$stole - MCC_BOX_COST]);
        }
        return play_outcome('lose', 'Nothing', $n === 4 ? 'A brick, for the weight.' : 'Old newspapers.', ['money' => -MCC_BOX_COST]);
    });
}

// ---- what these pages share --------------------------------------------------------------------------------------------

/** The way round the floor. */
function casino_tabs(string $on): string
{
    $to = ['floor' => ['casino.php', 'The floor']];
    foreach (MCC_MACHINES as $k => $m) {
        $to[$k] = ["slotsmachine.php?m={$k}", $m['name']];
    }
    $to += ['wheel' => ['roulette.php', 'Roulette'], 'box' => ['lucky.php', 'Lucky boxes'], 'back' => ['backroom.php', 'The Back Room']];
    $out = '';
    foreach ($to as $k => [$href, $name]) {
        $out .= "<a href='{$href}'" . ($k === $on ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
    }
    return "<nav class='tabs' aria-label='The casino'>{$out}</nav>";
}

/** The day's limit, on every page it holds for. $today is backroom_today(). */
function casino_limit(array $today): string
{
    return "<p class='cs-limit'>" . ($today['left'] < 1 ? '<b>That is your limit for today.</b> The house opens to you again at midnight. '
        : 'You can lose <b>' . money_formatter($today['left']) . '</b> more today before the house stops you, over all its games together. ') . "<a href='backroom.php?t=book'>Your limits</a></p>";
}

/** What the man with the boxes keeps of the cash, in percent, before anybody goes through your coat: one box in five holds 330 to 3,300. */
function casino_box_share(): int
{
    return (int)round(100 - (330 + 3300) / 2 / 5 / MCC_BOX_COST * 100);
}
