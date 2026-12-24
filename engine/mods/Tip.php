<?php
declare(strict_types=1);

/**
 * The Tip. What people throw away lands here, and anybody in that city can dig for it.
 *
 * There are six heaps and everybody digs in the same ones. Each spadeful goes one deeper, down to six; the deeper it is, the
 * better the find and the rustier the nails. So a shallow heap is worth leaving for somebody else, who may think the same of
 * you. After the sixth a cart tips a new load and it starts again. The city's own rag-pickers take a spadeful of each heap
 * every few hours, so no heap waits for ever in an empty city.
 */
const MCC_TIP_HEAPS = [                    // the heap => its name, and what it is made of
    ['The kitchen end', 'Tins, crusts, and a cooker nobody would admit to.'],
    ['Behind the theatre', 'Wigs, wire wings and half a painted sea.'],
    ['Office clearance', 'Forty drawers and no desk.'],
    ['The builders&rsquo; heap', 'Brick, lath, and one good boot.'],
    ['Off the boats', 'Rope, corks, and crates with the names scratched off.'],
    ['The house on the hill', 'Somebody died and nobody wanted the piano.'],
];
const MCC_TIP_DEEP = 6;                    // spadefuls to the bottom of a heap
const MCC_TIP_DIGS = 6;                    // in a day, for each player
const MCC_TIP_ENERGY = 5;
const MCC_TIP_PICKERS = 18000;             // seconds between two spadefuls by the rag-pickers, on each heap
const MCC_TIP_FIND = [30, 8];              // percent chance of finding anything: to begin with, and more for each step down
const MCC_TIP_CUT = 4;                     // percent chance of a nail, for each step down...
const MCC_TIP_HURT = 8;                    // ...and the percent of full health it costs
const MCC_TIP_THROWN = 7;                  // percent of finds, for each step down, that are something a person threw away
const MCC_TIP_CASH = [20, 60];             // dollars down the back of something, times the depth
const MCC_TIP_WORTH = 110;                 // the city's own rubbish is worth up to this, times the depth squared
/**
 * What a heap has of its own: things no shop sells (engine/world/more/modern.php). One in MCC_TIP_OWN of the things found there
 * is one of these, once the hole is deep enough for what it is worth. By name, so a game that has not got them never misses them.
 */
const MCC_TIP_LOCAL = [['Scratched Scratchcard', 'Cheese From a Previous Year'], ['Gribbly With No Name', 'Giant Foam Finger'], ['Mug Stolen From Work', 'Lanyard From a Conference'],
    ['Gnome With No Explanation', 'Allen Key of Unknown Origin'], ['Nigle Handbag', 'Left Trainer'], ['Phone the Size of a Brick', 'Grimsditch That Has Stopped']];
const MCC_TIP_OWN = 5;
const MCC_TIP_ROOM = 60;                   // thrown things a city's tip holds; the oldest goes under the roller
const MCC_TIP_THROW = 5;                   // of one throw, how many land where they can be found

/** How many spadefuls each heap in a city has had, its rag-pickers included: heap => count. */
function tip_heaps(int $city, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $dug = array_column($db->all('SELECT `heap`, `digs` FROM `v4_tip_heaps` WHERE `city` = ?', [$city]), 'digs', 'heap');
    $out = [];
    foreach (array_keys(MCC_TIP_HEAPS) as $h) {
        $out[$h] = (int)($dug[$h] ?? 0) + ($city * 5 + $h * 7) % 13 + intdiv($now + ($city * 7 + $h * 5) % 11 * 1600, MCC_TIP_PICKERS);
    }
    return $out;
}

/** How deep the next spadeful goes, 1 to 6. */
function tip_depth(int $digs): int
{
    return $digs % MCC_TIP_DEEP + 1;
}

/** The chances of the next spadeful at a depth, in percent: ['find', 'cut', 'thrown' (of finds)]. */
function tip_odds(int $depth): array
{
    return ['find' => MCC_TIP_FIND[0] + MCC_TIP_FIND[1] * $depth, 'cut' => MCC_TIP_CUT * $depth, 'thrown' => MCC_TIP_THROWN * $depth];
}

/** The heap that has this of its own, or null. */
function tip_heap_of(string $name): ?int
{
    foreach (MCC_TIP_LOCAL as $heap => $names) {
        if (in_array($name, $names, true)) {
            return $heap;
        }
    }
    return null;
}

/** How many digs a player has left today. */
function tip_left(int $userid): int
{
    global $db;
    return max(0, MCC_TIP_DIGS - (int)$db->value('SELECT `digs` FROM `v4_tip_days` WHERE `userid` = ? AND `day` = ?', [$userid, date('Y-m-d')], 0));
}

/**
 * One spadeful. $seen is the count of the heap as it stood on the player's page: if somebody got there first nothing is
 * spent. $dice (three rolls of 1 to 100: nail, find, what) are for the tests.
 * Returns ['depth', 'hurt', 'money', 'item' => row or null, 'by' => who threw it away], or the words for why not.
 */
function tip_dig(int $userid, int $city, int $heap, int $seen, ?array $dice = null): array|string
{
    global $db;
    if (!isset(MCC_TIP_HEAPS[$heap])) {
        return 'There is no such heap.';
    }
    $dice ??= [random_int(1, 100), random_int(1, 100), random_int(1, 100)];
    $day = date('Y-m-d');
    $out = 'You have not the energy for it.';
    $done = $db->attempt(function () use ($db, $userid, $city, $heap, $seen, $dice, $day, &$out): bool {
        $out = 'You have not the energy for it.';
        $me = $db->row('SELECT `hp`, `maxhp` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $db->run('INSERT INTO `v4_tip_days` (`userid`, `day`, `digs`) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE `digs` = IF(`day` = VALUES(`day`), `digs`, 0), `day` = VALUES(`day`)', [$userid, $day]);
        if ($db->exec('UPDATE `v4_tip_days` SET `digs` = `digs` + 1 WHERE `userid` = ? AND `digs` < ?', [$userid, MCC_TIP_DIGS]) !== 1) {
            $out = 'The foreman says you have had enough for one day.';
            return false;
        }
        $db->run('INSERT INTO `v4_tip_heaps` (`city`, `heap`, `digs`) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE `digs` = `digs`', [$city, $heap]);
        $db->value('SELECT `digs` FROM `v4_tip_heaps` WHERE `city` = ? AND `heap` = ? FOR UPDATE', [$city, $heap]);
        if (tip_heaps($city)[$heap] !== $seen) {
            $out = 'Somebody got to that heap while you were rolling your sleeves up. Look again.';
            return false;
        }
        if (!bar_spend($userid, 'energy', MCC_TIP_ENERGY)) {
            return false;
        }
        $db->exec('UPDATE `v4_tip_heaps` SET `digs` = `digs` + 1 WHERE `city` = ? AND `heap` = ?', [$city, $heap]);
        $depth = tip_depth($seen);
        $odds = tip_odds($depth);
        $out = ['depth' => $depth, 'hurt' => 0, 'money' => 0, 'item' => null, 'by' => 0];
        if ($dice[0] <= $odds['cut']) {
            $out['hurt'] = min(max(0, (int)$me['hp'] - 1), (int)ceil((int)$me['maxhp'] * MCC_TIP_HURT / 100));      // it never puts anybody in hospital
            $db->exec('UPDATE `users` SET `hp` = `hp` - ? WHERE `userid` = ?', [$out['hurt'], $userid]);
        }
        if ($dice[1] > $odds['find']) {
            return true;
        }
        if ($dice[2] <= $odds['thrown']) {
            $t = $db->row('SELECT `id`, `item`, `by` FROM `v4_tip` WHERE `city` = ? AND `by` <> ? ORDER BY `id` LIMIT 1 FOR UPDATE', [$city, $userid]);
            $item = $t === null ? null : $db->row('SELECT * FROM `items` WHERE `itmid` = ?', [$t['item']]);
            if ($t !== null) {
                $db->exec('DELETE FROM `v4_tip` WHERE `id` = ?', [$t['id']]);
            }
            if ($item !== null) {
                item_add($userid, (int)$item['itmid'], 1);
                $out['item'] = $item;
                $out['by'] = (int)$t['by'];
                return true;
            }
        }
        $most = MCC_TIP_WORTH * $depth * $depth;
        if ($dice[2] % 2 === 0) {
            $own = MCC_TIP_LOCAL[$heap];
            $item = $dice[2] % (2 * MCC_TIP_OWN) === 0 ? $db->row('SELECT * FROM `items` WHERE `itmname` = ? AND `itmsellprice` BETWEEN 1 AND ? ORDER BY `itmid` LIMIT 1', [$own[random_int(0, count($own) - 1)], $most]) : null;
            $n = $item !== null ? 0 : (int)$db->value('SELECT COUNT(*) FROM `items` WHERE `itmsellprice` BETWEEN 1 AND ?', [$most]);
            $item ??= $n > 0 ? $db->row('SELECT * FROM `items` WHERE `itmsellprice` BETWEEN 1 AND ? ORDER BY `itmid` LIMIT ' . random_int(0, $n - 1) . ', 1', [$most]) : null;
            if ($item !== null) {
                item_add($userid, (int)$item['itmid'], 1);
                $out['item'] = $item;
                return true;
            }
        }
        $out['money'] = random_int(...MCC_TIP_CASH) * $depth;
        return wallet_give($userid, 'money', $out['money']);
    });
    if ($done && is_array($out) && $out['by'] > 0) {
        event_add($out['by'], "Somebody has dug your " . e($out['item']['itmname']) . " out of <a href='tip.php'>the Tip</a> and looks very pleased with it.");
    }
    return $done || is_string($out) ? $out : 'Nothing doing just now. Try again.';
}

/** Leave things on a city's tip, where somebody may find them. The caller has already taken them from their owner. */
function tip_leave(int $city, int $item, int $qty, int $by = 0): void
{
    global $db;
    for ($i = min($qty, MCC_TIP_THROW); $i > 0; $i--) {
        $db->insert('v4_tip', ['city' => $city, 'item' => $item, 'by' => $by, 'at' => time()]);
    }
    $old = $db->value('SELECT `id` FROM `v4_tip` WHERE `city` = ? ORDER BY `id` DESC LIMIT ' . MCC_TIP_ROOM . ', 1', [$city]);
    if ($old !== null) {
        $db->exec('DELETE FROM `v4_tip` WHERE `city` = ? AND `id` <= ?', [$city, $old]);
    }
}

/** Throw away some of a stack. Returns the outcome to show. */
function tip_throw(int $userid, int $city, int $inv_id, int $qty): string
{
    global $db;
    $item = bag_stack($userid, $inv_id);
    if ($item !== null && ($why = kit_starred($userid, (int)$item['itmid'])) !== null) {
        return play_outcome('info', 'You are keeping that', $why);
    }
    if ($item === null || $qty < 1 || $qty > MCC_ITEM_MOST || !$db->attempt(function () use ($userid, $city, $inv_id, $qty, $item): bool {
        players_lock($userid);
        if (!item_take_row($userid, $inv_id, $qty)) {
            return false;
        }
        tip_leave($city, (int)$item['itmid'], $qty, $userid);
        return true;
    })) {
        return play_outcome('info', 'Not that', 'You do not have that many to throw.');
    }
    return play_outcome('info', 'Gone', ($qty > 1 ? number_format($qty) . ' &times; ' : '') . e($item['itmname']) . '. It is somebody else&rsquo;s luck now.'
        . ($qty > MCC_TIP_THROW ? ' The roller had all but ' . MCC_TIP_THROW . ' of them.' : ''));
}

/** A heap, drawn: a ragged pile of its own kind of rubbish, lower the more it has been dug. The same heap at the same depth is always the same picture. */
function tip_svg(int $heap, int $depth): string
{
    [$dark, $mid, $light, $paints] = [
        ['#3B362C', '#565042', '#6E6652', ['#C9C4B4', '#A3402F', '#8FA3A0', '#D9A441']],
        ['#3A2833', '#5B3E4B', '#744F5F', ['#D9A441', '#D8D2C2', '#C9584A', '#5F8FA0']],
        ['#2D343A', '#48535B', '#5F6D76', ['#E4DDC8', '#7E8B8F', '#B9AE8E', '#3F6E7A']],
        ['#472F26', '#6B4A3C', '#865F4D', ['#B5583C', '#A98B5D', '#CFC5B2', '#8C3F2C']],
        ['#27393E', '#3D555B', '#527076', ['#A07C4B', '#D7C48F', '#B5493A', '#DDE3DC']],
        ['#332B3D', '#51455F', '#685A79', ['#C99B3B', '#EDE6D2', '#7A8F94', '#8B4A3A']],
    ][$heap];
    $r = 7919 * ($heap + 3);
    $roll = function (int $a, int $b) use (&$r): int {
        $r = ($r * 1103515245 + 12345) & 0x7FFFFFFF;
        return $a + ($r >> 8) % ($b - $a + 1);
    };
    $top = 92 - ($depth - 1) * 11;                                       // how high it still stands
    $line = function (float $high, int $shift) use ($roll): string {     // a ragged outline: up one side, down the other
        $d = 'M' . (4 + $shift) . ' 120';
        for ($x = 14 + $shift; $x < 206; $x += $roll(9, 17)) {
            $y = 120 - $high * (1 - (($x - 104 - $shift) / 104) ** 2) * $roll(78, 104) / 100;
            $d .= 'L' . $x . ' ' . (int)min(118, $y) . ($roll(0, 2) === 0 ? 'l' . $roll(3, 7) . ' ' . $roll(2, 6) : '');
        }
        return $d . 'L' . (208 - $shift) . ' 120z';
    };
    $out = "<path d='" . $line($top, 0) . "' fill='{$dark}'/><path d='" . $line($top * .74, 8) . "' fill='{$mid}'/>";
    for ($i = 0; $i < 26; $i++) {                                        // boards, tins, boxes and scraps, lying as they fell
        $x = $roll(24, 184);
        $room = $top * .8 * (1 - (($x - 104) / 96) ** 2);
        if ($room < 9) {
            continue;
        }
        $y = 118 - $roll(5, (int)max(6, $room));
        $c = $roll(0, 2) === 0 ? $paints[$roll(0, 3)] : ($roll(0, 1) ? $light : $dark);
        $t = "transform='translate({$x} {$y}) rotate(" . $roll(-48, 48) . ")'";
        $out .= match ($roll(0, 4)) {
            0 => "<path {$t} d='M-15-2h30v4h-30z' fill='{$c}'/>",
            1 => "<path {$t} d='M-7-6H7V6H-7z' fill='{$c}'/><path {$t} d='M-7-1H7' stroke='{$dark}' stroke-width='1.5'/>",
            2 => "<ellipse {$t} rx='6' ry='4' fill='{$c}'/><ellipse {$t} rx='3' ry='1.800' fill='{$dark}'/>",
            3 => "<path {$t} d='M-8 4L-2-6 9-2 5 6z' fill='{$c}'/>",
            default => "<path {$t} d='M-9 0q5-8 9 0t9 0' fill='none' stroke='{$c}' stroke-width='2.500'/>",
        };
    }
    // the one thing it is known by, near the foot, where it is still there at the last spadeful
    $out .= [
        "<path d='M88 84h34v36H88z' fill='#D5D0C0'/><path d='M93 97h24v17H93z' fill='#2A2824'/><circle cx='95' cy='90' r='2' fill='#A3402F'/><circle cx='102' cy='90' r='2' fill='#2A2824'/><circle cx='109' cy='90' r='2' fill='#2A2824'/>",
        "<path d='M104 118C82 112 78 90 92 82c4 10 10 14 12 20 2-6 8-10 12-20 14 8 10 30-12 36z' fill='#E7E0CF'/><path d='M104 118V102M97 112l-9-14M111 112l9-14' stroke='#A79F8C' stroke-width='2' fill='none'/>",
        "<path d='M84 78h30v42H84z' fill='#84929A'/><path d='M84 92h30M84 106h30M95 85h8M95 99h8M95 113h8' stroke='#2D343A' stroke-width='2'/><path d='M114 92h14l4 8h-18z' fill='#E4DDC8'/>",
        "<path d='M92 88h12v20h16q6 2 6 12H92z' fill='#241C18'/><path d='M92 116h34v4H92z' fill='#8A6B45'/><path d='M104 92h5M104 97h5M104 102h5' stroke='#CFC5B2' stroke-width='1.500'/>",
        "<path d='M82 90h36v30H82z' fill='#A98350'/><path d='M82 100h36M82 110h36M88 90v30M112 90v30' stroke='#5F4526' stroke-width='2'/><circle cx='134' cy='111' r='8' fill='none' stroke='#E3D4A4' stroke-width='5'/>",
        "<path d='M78 82h52v38h-6v-10H84v10h-6z' fill='#2C1912'/><path d='M80 98h48v7H80z' fill='#EDE6D2'/><path d='M85 98v4M90 98v4M98 98v4M103 98v4M108 98v4M116 98v4M121 98v4' stroke='#111' stroke-width='2.500'/>",
    ][$heap];
    return "<svg viewBox='0 " . (118 - 98) . " 212 104' aria-hidden='true' focusable='false'>{$out}<path d='M0 119h212v3H0z' fill='#2B292D'/></svg>";
}
