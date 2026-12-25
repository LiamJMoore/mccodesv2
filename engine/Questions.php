<?php
declare(strict_types=1);

/**
 * How many questions the game asks its database in an hour. Some hosts allow an account only so many (max_questions), and turn every
 * page away for the rest of the hour once it is through them. The server's own total has everybody else on the machine in it, so the game
 * counts for itself, by what the database says one connection has asked, which is what the host counts.
 *
 * clock.php writes down each of its runs. Of pages, one in MCC_QUESTIONS_EVERY is written down and counts for that many. So an hour's total
 * is an estimate, and with few pages in the hour a rough one. live.php uses this file without the engine. Read in engine/mods/Health.php.
 */
const MCC_QUESTIONS_EVERY = 5;
const MCC_QUESTIONS_HOURS = 48;            // how long an hour's count is kept

/** Whether this one is written down. */
function questions_turn(int $every = MCC_QUESTIONS_EVERY): bool
{
    return $every <= 1 || random_int(1, $every) === 1;
}

/** What one that is written down stands for. $asked is the database's answer, with the question for it in it; that and the one that writes it down are asked once, not $every times. */
function questions_weigh(int $asked, int $every): int
{
    return max(0, $asked - 1) * $every + 2;
}

/** Write down what this connection has asked. $kind: page, live or clock. $every: it stands for so many. */
function questions_note(mixed $my, string $kind, int $every = MCC_QUESTIONS_EVERY): void
{
    if (!$my instanceof mysqli) {
        return;
    }
    set_error_handler(static fn (): bool => true);          // a connection that has gone can give a warning as well
    try {
        $r = $my->query("SHOW SESSION STATUS LIKE 'Questions'");
        $n = questions_weigh((int)($r instanceof mysqli_result ? $r->fetch_row()[1] ?? 1 : 1), $every);
        $hour = intdiv(time(), 3600);
        $my->query("INSERT INTO `v4_questions` (`hour`, `kind`, `n`) VALUES ({$hour}, '{$kind}', {$n}) ON DUPLICATE KEY UPDATE `n` = `n` + VALUES(`n`)");
    } catch (Throwable) {
        // the connection is closed, or the table is still to come: a count is not worth breaking anything for
    } finally {
        restore_error_handler();
    }
}

/** The limit in what the database says of its own user: questions an hour, 0 for none. */
function questions_limit_in(string $said): int
{
    return preg_match('/\bMAX_QUERIES_PER_HOUR (\d+)/', $said, $m) === 1 ? (int)$m[1] : 0;
}
