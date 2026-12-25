<?php
declare(strict_types=1);

/**
 * LMCodes: what the city says of its residents. One line on the city page about their day, and one event, once a day at the
 * most, when one of them has made up their mind about a player. It is always the city talking: residents never write to anybody.
 */

/** Whether standing $by better takes somebody from $was past a nod to a good word (see resident_feels()). */
function resident_warms(int $was, int $by): bool
{
    return $was < 4 && min(10, $was + $by) >= 4;
}

/** Why no resident will come for this player yet, as one sentence, or ''. The rule is resident_fair_bounds(). $u: signedup and level. */
function resident_covered(array $u, ?int $now = null): string
{
    $now ??= time();
    $until = (int)$u['signedup'] + MCC_RESIDENT_FAIR_DAYS * 86400;
    return match (true) {
        $until > $now => 'You are new in town, and no resident will start on you for another ' . fair_left($until - $now) . '.',
        (int)$u['level'] < MCC_RESIDENT_FAIR_LEVEL => 'Residents do not start on anybody below level ' . MCC_RESIDENT_FAIR_LEVEL . '.',
        default => '',
    };
}

/** Something to say to a player at the end of this turn: 'sore' or 'friend'. Bad news goes before good. */
function resident_word(int $id, int $player, string $kind): void
{
    $was = $GLOBALS['mcc_resident_word'][$player] ?? null;
    if ($was === null || ($was[1] === 'friend' && $kind === 'sore')) {
        $GLOBALS['mcc_resident_word'][$player] = [$id, $kind];
    }
}

/** Say it. The last thing in a turn, so that nobody's row is held for longer than it takes, and inside it, so that a turn undone has said nothing. */
function resident_words_out(): void
{
    $all = $GLOBALS['mcc_resident_word'] ?? [];
    $GLOBALS['mcc_resident_word'] = [];
    ksort($all);
    foreach ($all as $player => [$id, $kind]) {
        resident_word_out($id, $player, $kind);
    }
}

/** One of these a day for a player, whoever it is about. Call inside a transaction. Returns whether it was said. */
function resident_word_out(int $id, int $player, string $kind): bool
{
    global $db;
    $u = $db->row('SELECT `signedup`, `level` FROM `users` WHERE `userid` = ? AND `user_level` <> 0', [$player]);
    $name = $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id]);
    if ($u === null || $name === null || !perk_use($player, 'resident_word', 1)) {
        return false;
    }
    $lines = resident_words()['word'][$kind];
    $text = str_replace('{who}', "<a href='viewuser.php?u={$id}'>" . e((string)$name) . '</a>', e($lines[random_int(0, count($lines) - 1)]));
    if ($kind === 'sore') {
        $cover = resident_covered($u);
        $text .= ' ' . ($cover !== '' ? e($cover) : 'Keep an eye on the door for a few days.');
    }
    event_add($player, $text);
    return true;
}

/** What residents have done today, everywhere, as one line, or '' when it is nothing yet. One query. Money they arrived with is not earned and is left out. */
function resident_today_line(): string
{
    $did = resident_figures(1);
    $n = fn (string ...$kinds): int => array_sum(array_map(fn (string $k): int => $did[$k][0] ?? 0, $kinds));
    $say = fn (int $n, string $one, string $many): string => $n === 0 ? '' : number_format($n) . ' ' . ($n === 1 ? $one : $many);
    $parts = array_filter([
        $n('wages') > 0 ? $say($n('wages'), 'shift', 'shifts') . ' worked for ' . money_formatter($did['wages'][1]) : '',
        $say($n('bought'), 'thing bought from players', 'things bought from players'),
        $say($n('listed', 'lots', 'stall'), 'thing put up for sale', 'things put up for sale'),
        $say($n('fights'), 'fight', 'fights'),
        $say($n('jailed'), 'of them put in a cell', 'of them put in a cell'),
    ]);
    return $parts ? "<p class='quiet city-today'><a href='residents.php'>Residents</a> today, all over: " . implode(', ', array_slice($parts, 0, 4)) . '.</p>' : '';
}
