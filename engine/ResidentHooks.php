<?php
declare(strict_types=1);

/**
 * How another module gives the residents something to do, without a line in theirs. engine/mods/Residents.php says what
 * each of them promises. It is loaded before any module, so a file in engine/mods/ can call them as it loads.
 */
$GLOBALS['mcc_resident_does'] ??= [];
$GLOBALS['mcc_resident_steps'] ??= [];
$GLOBALS['mcc_resident_departs'] ??= [];
$GLOBALS['mcc_resident_leads'] ??= [];

/**
 * One more thing a resident may do with a turn. $what: two to twelve small letters, and none of their own trades' words. $odds: a number, or one for each
 * trade ('' for the others). $do(array $r, array $u, array $marks): bool, whether it was done. $words: what they are said to be doing after it.
 */
function resident_does(string $what, int|array $odds, callable $do, string $words = ''): void
{
    if (!preg_match('/^[a-z]{2,12}$/', $what)) {
        throw new InvalidArgumentException("Not a name for something to do: {$what}");
    }
    $GLOBALS['mcc_resident_does'][$what] = ['odds' => $odds, 'do' => $do, 'words' => $words];
}

/**
 * Work for the residents' minute, once in $every seconds. $do(array &$m): void gets the marks, and what it leaves in them is kept. There are three places in a minute for certain,
 * and more while all of them together are quick (resident_run()), so a step does what takes some ten milliseconds and comes back for the rest. One that mostly has nothing to do
 * gives $due(array $m): bool, a cheap question, and takes no place while the answer is no.
 */
function resident_house_step(string $key, int $every, callable $do, ?callable $due = null): void
{
    $GLOBALS['mcc_resident_steps'][$key] = ['every' => max(1, $every), 'do' => $do, 'due' => $due];
}

/**
 * Something one of them has in mind before their turn is drawn: $do(array $r, array $u, array $marks): string, what it was that they did, by the name resident_does() or the turn has for it, or ''
 * for nothing, and the draw goes on. Asked at every turn of everybody: one read by key at most.
 */
function resident_lead(callable $do): void
{
    $GLOBALS['mcc_resident_leads'][] = $do;
}

/** Something to clear up when a resident leaves the city: $do(int $id): void. */
function resident_on_depart(callable $do): void
{
    $GLOBALS['mcc_resident_departs'][] = $do;
}
