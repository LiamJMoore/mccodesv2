<?php
declare(strict_types=1);

/**
 * What the city calls a gang: seven names, from a corner crew up to the gang that runs the city.
 *
 * A name is earned with respect, and from the fifth up with wars won as well: nobody is feared for their paperwork. It is
 * kept in v4_gang.grade and brought up to date whenever a fight or a look at the gang shows it to be wrong, so there is no
 * job for the clock. A gang that loses respect keeps its name until it is a fifth short of what the name asks, so one bad
 * night in a war does not take it, and the best it has been is never forgotten. It is a name and a finer crest, and
 * nothing else: no gang is stronger for it.
 *
 * What respect comes in: a new gang starts with 100. An operation brings 2 to 18 and takes one to three days, a full win on
 * a roll from the fifth on 1 to 4, a win in a war 1 to 3 out of the other side's. So a small gang that is about most days
 * makes something like 20 to 40 a week and is a Mob in two months; a big one at war might make 150.
 */
const MCC_GANG_GRADES = [                  // [name, respect, wars won, what people say]
    1 => ['Corner crew', 0, 0, 'Somebody knows their first names'],
    2 => ['Outfit', 150, 0, 'They have a door, and somebody on it'],
    3 => ['Mob', 300, 0, 'People cross the road'],
    4 => ['Combine', 600, 0, 'Shops pay before they are asked'],
    5 => ['Cartel', 1200, 1, 'The police ring first'],
    6 => ['Empire', 2500, 3, 'There is a chair kept for them everywhere'],
    7 => ['Runs the city', 5000, 5, 'The mayor asks how they are feeling'],
];
const MCC_GANG_GRADE_KEEP = 80;            // percent of a name's respect that still keeps it

/** The name a gang has the right to, by its respect and wars won, when it holds $has now (0: none yet). */
function gang_grade(int $respect, int $won, int $has = 0): int
{
    $out = 1;
    foreach (MCC_GANG_GRADES as $n => [, $need, $wars]) {
        if ($won >= $wars && $respect >= ($n <= $has ? intdiv($need * MCC_GANG_GRADE_KEEP, 100) : $need)) {
            $out = $n;
        }
    }
    return $out;
}

/** ['name', 'says', 'next' => what the next name asks, in words, or '' at the top]. */
function gang_grade_words(int $grade, int $respect, int $won): array
{
    [$name, , , $says] = MCC_GANG_GRADES[max(1, min(7, $grade))];
    $up = MCC_GANG_GRADES[$grade + 1] ?? null;
    $want = $up === null ? [] : array_filter([$respect < $up[1] ? number_format($up[1] - $respect) . ' more respect' : '', $won < $up[2] ? ($up[2] - $won) . ' more ' . ($up[2] - $won === 1 ? 'war' : 'wars') . ' won' : '']);
    return ['name' => $name, 'says' => $says, 'next' => $want ? "{$up[0]}: " . implode(' and ', $want) : ''];
}

/** Seven pips and the name. */
function gang_grade_show(int $grade): string
{
    $grade = max(1, min(7, $grade));
    return "<span class='grade'><span class='grade-pips' role='img' aria-label='Rank {$grade} of 7'>" . str_repeat("<i class='on'></i>", $grade) . str_repeat('<i></i>', 7 - $grade) . '</span><b>' . MCC_GANG_GRADES[$grade][0] . '</b></span>';
}

/**
 * Bring a gang's name up to date if it is not, and say so to the gang. $seen is what the caller has read already:
 * [respect, wars won, grade], which saves asking when nothing has changed. Returns the grade it has now.
 */
function gang_grade_turn(int $gang, ?array $seen = null): int
{
    global $db;
    if ($gang < 1) {
        return 0;
    }
    $read = function (string $lock = '') use ($db, $gang): ?array {
        $r = $db->row("SELECT `g`.`gangRESPECT`, `g`.`gangNAME`, `g`.`gangPRESIDENT`, COALESCE(`h`.`grade`, 0) AS `grade`, COALESCE(`h`.`grade_best`, 0) AS `best`,
            (SELECT COUNT(*) FROM `v4_wars` WHERE `a` = `g`.`gangID` AND `state` = 'a') + (SELECT COUNT(*) FROM `v4_wars` WHERE `b` = `g`.`gangID` AND `state` = 'b') AS `won`
            FROM `gangs` AS `g` LEFT JOIN `v4_gang` AS `h` ON `h`.`gang` = `g`.`gangID` WHERE `g`.`gangID` = ?{$lock}", [$gang]);
        return $r;
    };
    if ($seen === null) {
        $r = $read();
        if ($r === null) {
            return 0;
        }
        $seen = [(int)$r['gangRESPECT'], (int)$r['won'], (int)$r['grade']];
    }
    if (gang_grade(...$seen) === $seen[2]) {
        return $seen[2];
    }
    if ($seen[2] === 0) {                                    // the first time it is only written down
        $to = gang_grade($seen[0], $seen[1]);
        $db->run('INSERT INTO `v4_gang` (`gang`, `grade`, `grade_best`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `grade_best` = IF(`grade` = 0, VALUES(`grade_best`), `grade_best`), `grade` = IF(`grade` = 0, VALUES(`grade`), `grade`)', [$gang, $to, $to]);
        $GLOBALS['mcc_emblems'] = null;
        return $to;
    }
    $told = null;
    $now = $db->transaction(function () use ($db, $gang, $read, &$told): int {
        $told = null;
        if ($db->value('SELECT `gangID` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]) === null) {
            return 0;
        }
        $db->run('INSERT IGNORE INTO `v4_gang` (`gang`) VALUES (?)', [$gang]);
        $db->value('SELECT `grade` FROM `v4_gang` WHERE `gang` = ? FOR UPDATE', [$gang]);
        $r = $read(' FOR UPDATE');
        [$had, $best] = [(int)$r['grade'], (int)$r['best']];
        $to = gang_grade((int)$r['gangRESPECT'], (int)$r['won'], $had);
        if ($to === $had) {
            return $to;
        }
        $db->exec('UPDATE `v4_gang` SET `grade` = ?, `grade_best` = ? WHERE `gang` = ?', [$to, max($best, $to), $gang]);
        $name = MCC_GANG_GRADES[$to][0];
        gang_log($gang, $to > $had ? 'The city has a new name for you: ' . $name . '. ' . MCC_GANG_GRADES[$to][3] . '.' : 'The city has gone back to calling you ' . $name . '.');
        if ($to > $best) {
            house_note($gang, 'grade', 0, '', $to, $name);
        }
        $told = [$to, $best, (int)$r['gangPRESIDENT'], gang_plain($r['gangNAME']), $to > $had];
        return $to;
    });
    $GLOBALS['mcc_emblems'] = null;
    if ($told !== null && $told[4]) {
        chat_notice("g{$gang}", 'The city has a new name for the gang: ' . MCC_GANG_GRADES[$told[0]][0] . '.', 'ladder');
        if ($told[0] >= 4 && $told[0] > $told[1] && $told[2] > 0) {
            wire_post('gang', $told[2], $told[0] === 7 ? "leads {$told[3]}, who run the city now" : "took {$told[3]} up: the city calls them " . ($told[0] === 6 ? 'an ' : 'a ') . MCC_GANG_GRADES[$told[0]][0]);
        }
    }
    return $now;
}

/**
 * What a rank puts round a crest, drawn on the same 64 by 72 field with 18 to spare on every side: [behind the shield, in front of it].
 * Each rank keeps what the one below it had.
 */
function gang_grade_art(int $grade, string $field, string $mark): array
{
    $dark = '#0C0C0E';
    $back = $front = '';
    if ($grade >= 6) {                                       // wings
        $wing = "<path d='M8 18C-4 8-12 10-17 2C-17 14-15 20-11 25C-14 25-16 24-17 23C-16 33-11 39-6 41C-8 42-10 42-12 41C-9 50-2 54 8 54Z'/><path d='M-9 17C-4 21 2 23 8 24M-8 31C-4 33 2 34 8 34' fill='none' stroke='{$dark}' stroke-width='1.600'/>";
        $back .= "<g fill='{$mark}' stroke='{$dark}' stroke-width='1.500' stroke-linejoin='round'>{$wing}<g transform='translate(64 0) scale(-1 1)'>{$wing}</g></g>";
    }
    if ($grade >= 3) {                                       // two canes, crossed behind
        $cane = "<path d='M-5 80L60-3C63-7 70-6 70 0' fill='none' stroke='{$dark}' stroke-width='7' stroke-linecap='round'/><path d='M-5 80L60-3C63-7 70-6 70 0' fill='none' stroke='#B98B4A' stroke-width='4' stroke-linecap='round'/><path d='M-5 80L-1 75' stroke='{$mark}' stroke-width='4.500' stroke-linecap='round'/>";
        $back .= $cane . "<g transform='translate(64 0) scale(-1 1)'>{$cane}</g>";
    }
    if ($grade >= 4 && $grade < 6) {                         // a branch up each side; wings take its place
        $leaf = '';
        foreach ([[2, 66, 40], [-5, 56, 15], [-9, 44, -5], [-9, 32, -20], [-6, 20, -35]] as [$x, $y, $a]) {
            $leaf .= "<path transform='translate({$x} {$y}) rotate({$a})' d='M0 5C-5 1-5-5 0-9C5-5 5 1 0 5Z'/>";
        }
        $back .= "<g fill='{$mark}' stroke='{$dark}' stroke-width='1.200'>{$leaf}<g transform='translate(64 0) scale(-1 1)'>{$leaf}</g></g>";
    }
    if ($grade >= 7) {                                       // the city itself, for a crown
        $front .= "<path d='M8 6V-5H14V-10H20V-3H25V-13H29V-18H35V-13H39V-3H44V-10H50V-5H56V6Z' fill='{$mark}' stroke='{$dark}' stroke-width='1.500' stroke-linejoin='round'/><path d='M11-1V3M17-6V-3M17 0V3M22 1V3M29-9V-6M35-9V-6M29-3V0M35-3V0M42 1V3M47-6V-3M47 0V3M53-1V3' stroke='{$dark}' stroke-width='2'/>";
    }
    if ($grade >= 5) {                                       // a scroll under it, with a stud for each rank from here
        $front .= "<path d='M-8 74L-3 80L-8 87H8V74ZM72 74L67 80L72 87H56V74Z' fill='{$field}' stroke='{$dark}' stroke-width='1.500'/><path d='M2 68Q32 78 62 68V82Q32 92 2 82Z' fill='{$mark}' stroke='{$dark}' stroke-width='1.500'/>";
        foreach ([5 => [32], 6 => [25, 39], 7 => [18, 32, 46]][$grade] as $x) {
            $y = 79.5 - abs($x - 32) * .06;
            $front .= "<path d='M{$x} " . ($y - 4) . "L" . ($x + 3.5) . " {$y}L{$x} " . ($y + 4) . 'L' . ($x - 3.5) . " {$y}Z' fill='{$dark}'/>";
        }
    }
    return [$back, $front];
}
