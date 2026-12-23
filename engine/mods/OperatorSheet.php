<?php
declare(strict_types=1);

/**
 * LMCodes: the evening sheet, which is where the city keeps an eye on the machine that runs its electricity (Operator.php).
 *
 * One sheet a day for each player, worked out from the season, the player and the date, so it is the same however often it is
 * opened and there is nothing to be sent by a browser. It says what one half hour asks for and what will be running to meet it. Four
 * sheets in five have one thing wrong with them, always of a kind that MCC_OP_RULES explains on the page; the fifth is sound. Whoever
 * reads it can always find out, without guessing: operator_sheet_faults() works a sheet out again by those rules alone, and the test
 * holds a thousand sheets against it.
 *
 * The rules are the real ones. What is made has to be what is used in the same half hour; the sun does not shine at night; the
 * cheapest plant runs before the dearest; a battery holds so many megawatt-hours and no more; nothing carries more than it is
 * rated for; and enough is held back to cover the loss of the biggest single thing that is running.
 */
const MCC_OP_SOUND = 'sound';              // the answer that nothing is wrong
/** row => [name, icon in engine/Ui.php, dollars for a megawatt-hour] */
const MCC_OP_ROWS = [
    'wind' => ['Wind, Cold Fell', 'cloud', 0], 'sun' => ['Sun, on the roofs', 'sun', 0], 'cheap' => ['Gas, Marsh Lane', 'gear', 61], 'link' => ['The link, over the water', 'anchor', 74],
    'store' => ['Batteries, the dog track', 'bolt', 95], 'dear' => ['Oil, Tar Quay', 'barrel', 148], 'total' => ['Made, all told', 'list', 0], 'reserve' => ['Held back, in case', 'shield', 0],
];
/** What is always true of a sound sheet: [in a few words, and why]. */
const MCC_OP_RULES = [
    ['The rows add up to the total', 'and the total is what the city asks for. Electricity is made in the moment it is used.'],
    ['There is no sun after dark', 'whatever the sheet says.'],
    ['The cheap plant runs first', 'so gas is flat out before the oil on Tar Quay is lit at all.'],
    ['Nothing runs above what it is rated for', 'not for a whole half hour.'],
    ['A battery is only a bucket', 'so many megawatts for half an hour takes half that many megawatt-hours out of it.'],
    ['Enough is held back to lose the biggest thing', 'since one day it will be the biggest thing that goes.'],
];
/** What the log says somebody found, by the row that was wrong. */
const MCC_OP_FOUND = ['sun' => 'sun on the roofs after dark', 'dear' => 'the oil lit before its turn', 'cheap' => 'Marsh Lane down for more than it can do', 'link' => 'the link down for more than it can carry', 'store' => 'more coming out of a battery than was in it',
    'total' => 'electricity that nobody had asked for', 'reserve' => 'too little held back'];
const MCC_OP_HOURS = [['17:30', true, 'teatime, after dark'], ['12:00', false, 'the middle of the day'], ['22:30', true, 'late evening'], ['08:00', false, 'breakfast, in daylight'], ['03:30', true, 'the small hours']];

/**
 * The sheet: ['hour', 'dark', 'when', 'ask' => megawatts wanted, 'rows' => [row => ['mw', 'of' => what it is rated for, 'left' => for the battery]],
 * 'answer' => the row that is wrong or 'sound', 'why' => what is wrong with it, in words].
 */
function operator_sheet(int $season, int $userid, int $day): array
{
    $r = art_random(crc32("sheet:{$season}:{$userid}:{$day}"));
    $r(0, 9);
    [$hour, $dark, $when] = MCC_OP_HOURS[$r(0, count(MCC_OP_HOURS) - 1)];
    $of = ['wind' => $r(18, 32) * 5, 'sun' => $r(10, 18) * 5, 'cheap' => $r(24, 36) * 5, 'link' => $r(12, 20) * 5, 'store' => $r(5, 9) * 5, 'dear' => $r(14, 22) * 5];
    $mw = ['wind' => $r(55, $of['wind'] - 10), 'sun' => $dark ? 0 : $r(12, $of['sun'] - 5), 'cheap' => $of['cheap'], 'link' => $r(30, $of['link'] - 6), 'store' => $r(12, $of['store']), 'dear' => $r(0, 9) < 5 ? 0 : $r(8, $of['dear'] - 12)];
    if ($mw['dear'] === 0) {
        $mw['cheap'] -= $r(0, 40);
    }
    $left = intdiv($mw['store'], 2) + $r(4, 22);
    $wrong = ['sun', 'dear', 'cap', 'store', 'total', 'reserve', 'total', 'cap', 'sound', 'sound'][$r(0, 9)];
    if ($wrong === 'sun' && !$dark) {
        $wrong = 'store';
    }
    $answer = $wrong;
    $off = 0;
    $why = 'Nothing. It adds up, it is dark when it says that it is dark, and there is enough put by.';
    switch ($wrong) {
        case 'sun':
            $mw['sun'] = $n = $r(9, 24);
            $mw['wind'] -= $n;
            $why = "It is {$hour}, and it is dark. Nobody is getting {$n} megawatts off a roof.";
            break;
        case 'dear':
            $n = $r(12, 40);
            $mw['cheap'] = $of['cheap'] - $n;
            $mw['dear'] = $r(8, max(8, min($n, $of['dear'] - 5)));
            $why = "Marsh Lane has {$n} megawatts to spare at \$61, and the sheet lights the oil on Tar Quay at \$148.";
            break;
        case 'cap':
            $answer = $r(0, 1) === 0 ? 'link' : 'cheap';
            $n = $r(7, 24);
            $mw[$answer] = $of[$answer] + $n;
            $why = 'It is down for ' . $mw[$answer] . " megawatts and rated for {$of[$answer]}. It would do it for a minute, and then never again.";
            break;
        case 'store':
            $left = intdiv($mw['store'], 2) - $r(2, 5);
            $why = "Half an hour at {$mw['store']} megawatts takes " . rtrim(rtrim(number_format($mw['store'] / 2, 1), '0'), '.') . " megawatt-hours, and there are {$left} in it.";
            break;
        case 'total':
            $off = $r(0, 2) === 0 ? 3 : $r(4, 19);          // three, more often than it ought to be: see the third chapter
            $why = "The rows come to {n}, and the sheet says {m}. {$off} megawatts are going somewhere.";
            break;
    }
    $sum = array_sum($mw);
    $ask = $sum - $off;                    // more is made than anybody asked for
    $most = max($mw);
    $keep = $most + $r(0, 5) * 5 + $r(0, 4);
    if ($wrong === 'reserve') {
        $keep = $most - $r(6, 34);
        $why = "If the biggest thing running goes, that is {$most} megawatts gone, and {$keep} are held back for it.";
    }
    $rows = [];
    foreach ($mw as $k => $n) {
        $rows[$k] = ['mw' => $n, 'of' => $of[$k], 'left' => $k === 'store' ? $left : 0];
    }
    $rows['total'] = ['mw' => $ask, 'of' => 0, 'left' => 0];
    $rows['reserve'] = ['mw' => $keep, 'of' => 0, 'left' => 0];
    return ['hour' => $hour, 'dark' => $dark, 'when' => $when, 'ask' => $ask, 'rows' => $rows, 'answer' => $answer, 'why' => strtr($why, ['{n}' => (string)$sum, '{m}' => (string)$ask])];
}

/** Every row of a sheet that breaks one of the rules, worked out from what is printed on it and nothing else. */
function operator_sheet_faults(array $s): array
{
    $out = [];
    $sum = $most = 0;
    foreach ($s['rows'] as $k => $row) {
        if ($row['of'] === 0) {
            continue;
        }
        $sum += $row['mw'];
        $most = max($most, $row['mw']);
        if ($row['mw'] > $row['of'] || $row['mw'] < 0 || ($k === 'sun' && $s['dark'] && $row['mw'] > 0) || ($k === 'store' && $row['mw'] > 2 * $row['left'])
            || ($k === 'dear' && $row['mw'] > 0 && $s['rows']['cheap']['mw'] < $s['rows']['cheap']['of'])) {
            $out[] = $k;
        }
    }
    if ($sum !== $s['rows']['total']['mw'] || $s['ask'] !== $s['rows']['total']['mw']) {
        $out[] = 'total';
    }
    if ($s['rows']['reserve']['mw'] < $most) {
        $out[] = 'reserve';
    }
    return $out;
}
