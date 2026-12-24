<?php
declare(strict_types=1);

/**
 * LMCodes: things with a character of their own. A weapon or a coat with Grist's papers (Arms.php) has always been one of a kind. Here
 * anything that is not eaten, drunk or used up can be taken out of its stack and kept: a lighter, a gold tooth, somebody else's
 * medal. It gathers a history, can be named and engraved, wears in while it is carried, earns one line of reputation that others
 * can read, and takes all of it along when it is given away or sold.
 *
 * HOW IT IS STORED. A stack in `inventory` is only a number, and nothing in it can be told apart. So a kept thing leaves the stack: it
 * is one row of v4_arms, the table the pieces are in. No market, stall, auction, pawnshop, armoury or recipe looks there, so nothing can
 * be in two places. It changes hands in two ways only, arms_give() and a deal (Deals.php), and goes back on the stack by arms_unpaper().
 *
 * WHAT IT DOES. Nothing. A keepsake adds nothing to a fight, a heist or an income, and Grist will not have it on her bench
 * (arms_get() and arms_list() leave it out unless asked). What wears in is a word and a sentence.
 *
 *     gear_public($id)        any piece at all, for everybody to look at, with its owner's name
 *     gear_fame($piece)       what it is known for: one line, plain text, always the same for the same facts
 *     gear_days($piece)       whole days it has been carried
 *     gear_remark($userid, 's')   what somebody in a shop ('s') or a street ('t') says about them, or '' most of the time
 *     gear_known($userid)     one line for a profile: the thing they carry that has the most to say for itself. One query
 */
const MCC_GEAR_TEXT = 60;                       // letters that fit on the plate
const MCC_GEAR_CUT = [100, 40];                 // what the engraver takes: this, and this much a level
const MCC_GEAR_HUSH = 2 * 3600;                 // between two remarks about how somebody looks
const MCC_GEAR_SAME = 8 * 86400;                // before the same one is heard again: a little over a week
const MCC_GEAR_LOG = 40;                        // fights a thing remembers

/** Whole days a piece has been carried or worn, over everybody who has had it. */
function gear_days(array $p, ?int $now = null): int
{
    return intdiv(max(0, (int)$p['carried']) + ((int)$p['since'] > 0 ? max(0, ($now ?? time()) - (int)$p['since']) : 0), 86400);
}

/** [the word, the sentence] for how worn in it is. */
function gear_worn(array $p, ?int $now = null): array
{
    $out = MCC_GEAR_WORN[0];
    foreach (MCC_GEAR_WORN as $from => $w) {
        $out = gear_days($p, $now) >= $from ? $w : $out;
    }
    return [$out[0], $out[$p['side'] === '' ? 2 : 1]];
}

/** The cities it has been in, by number. */
function gear_cities(array $p): array
{
    return array_values(array_unique(array_filter(array_map('intval', explode(',', (string)$p['cities'])))));
}

/** What it is known for: the measure that stands out most, in one line of plain text. The same facts always say the same. */
function gear_fame(array $p, ?int $now = null): string
{
    $has = ['wins' => (int)$p['wins'], 'owners' => (int)$p['owners'], 'best' => (int)$p['best'], 'cities' => count(gear_cities($p)), 'days' => gear_days($p, $now), 'legend' => $p['legend'] !== null ? 1 : 0];
    $stands = ['wins' => $has['wins'] / 25, 'owners' => ($has['owners'] - 1) / 3, 'best' => $has['best'] / max(1, 3 * $p['worth']), 'cities' => $has['cities'] / 7, 'days' => $has['days'] / 45, 'legend' => $has['legend'] * 2];
    arsort($stands);
    foreach (array_keys($stands) as $k) {
        $say = null;
        foreach (MCC_GEAR_FAME[$k] as [$from, $lines]) {
            $say = ($k === 'best' ? $has['best'] >= max(1, $from * $p['worth']) : $has[$k] >= $from) ? $lines : $say;
        }
        if ($say !== null) {
            return strtr($say[$p['id'] % count($say)], ['{n}' => number_format($has[$k]), '{money}' => money_formatter($has[$k])]);
        }
    }
    $say = MCC_GEAR_FAME['none'][0][1];
    return $say[$p['id'] % count($say)];
}

function gear_cut_price(int $level): int
{
    return MCC_GEAR_CUT[0] + MCC_GEAR_CUT[1] * max(1, $level);
}

/** Any piece, whoever has it, as arms_piece() makes them, with 'owner_name', 'engraver_name' and what was carved in. Null if there is none, or nobody has it. */
function gear_public(int $id): ?array
{
    global $db;
    $r = $id < 1 ? null : $db->row('SELECT ' . MCC_ARMS_COLS . ", `t`.`itmtypename`, `u`.`username` AS `owner_name`, `c`.`username` AS `engraver_name` FROM `v4_arms` AS `a` INNER JOIN `items` AS `i` ON `i`.`itmid` = `a`.`item` LEFT JOIN `itemtypes` AS `t` ON `t`.`itmtypeid` = `i`.`itmtype`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`owner` LEFT JOIN `users` AS `c` ON `c`.`userid` = `a`.`engraver` WHERE `a`.`id` = ? AND `a`.`place` <> 'gone'", [$id]);
    return $r === null ? null : arms_piece($r);
}

/**
 * How a player came by one of these, as far as anybody wrote it down: [what for arms_past(), who else, words]. The last receipt, sale
 * or present counts; if there is none and they do a crime that pays in it, that is said; if not, nobody asked.
 */
function gear_origin(int $userid, int $item): array
{
    global $db;
    $r = $db->row("SELECT * FROM (SELECT 'bought' AS `what`, 0 AS `whom`, MAX(`ibTIME`) AS `at` FROM `itembuylogs` WHERE `ibUSER` = ? AND `ibITEM` = ?
        UNION ALL (SELECT 'bought', `imbADDER`, `imbTIME` FROM `imbuylogs` WHERE `imbBUYER` = ? AND `imbITEM` = ? ORDER BY `imbID` DESC LIMIT 1)
        UNION ALL (SELECT 'gift', `ixFROM`, `ixTIME` FROM `itemxferlogs` WHERE `ixTO` = ? AND `ixITEM` = ? ORDER BY `ixID` DESC LIMIT 1)) AS `l` WHERE `at` IS NOT NULL ORDER BY `at` DESC LIMIT 1", [$userid, $item, $userid, $item, $userid, $item]);
    if ($r !== null) {
        return [(string)$r['what'], (int)$r['whom'], ''];
    }
    $crime = $db->value('SELECT `c`.`crimeNAME` FROM `crimes` AS `c` INNER JOIN `v4_crime_mastery` AS `m` ON `m`.`crime` = `c`.`crimeID` AND `m`.`userid` = ? WHERE `c`.`crimeSUCCESSITEM` = ? AND `m`.`done` > 0 ORDER BY `m`.`done` DESC LIMIT 1', [$userid, $item]);
    return $crime === null ? ['nobody', 0, ''] : ['crime', 0, (string)$crime];
}

/** Whether a plain thing from the bag could be kept: a row of items. */
function gear_may(array $item): bool
{
    return arms_side($item) !== '' || !item_effects($item);
}

/** What it costs to have one of these written up. Grist's price, and her discount for those she likes. */
function gear_price(array $item, int $userid): int
{
    return arms_price(arms_worth($item), MCC_ARMS_PAPERS[0], MCC_ARMS_PAPERS[1], arms_smith($userid)['regard']);
}

/** Cut words into a thing, or have them filed off ($text empty). It stays with the thing, whoever has it next. */
function gear_engrave(int $userid, int $id, string $text, int &$paid = 0): ?string
{
    $text = text_clean($text);
    if (text_length($text) > MCC_GEAR_TEXT) {
        return 'There is room for ' . MCC_GEAR_TEXT . ' letters. It is a plate, not a page.';
    }
    if (strlen($text) > 255) {                    // an emoji is one letter to a reader and nine to the column, which would cut the last in half
        return 'That many emoji and accents will not fit on the plate. Use fewer.';
    }
    return arms_do($userid, function () use ($userid, $id, $text, &$paid): ?string {
        global $db;
        $p = arms_get($userid, $id, true, true);
        if ($p === null || $p['legend'] !== null) {
            return $p === null ? 'It is not there.' : 'Nobody will take a tool to that. It was famous before the tool was.';
        }
        if ($p['engraved'] === $text) {
            return $text === '' ? 'There is nothing on it to file off.' : 'That is what it says already.';
        }
        $paid = gear_cut_price((int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]));
        if (!wallet_take($userid, 'money', $paid)) {
            return 'That is ' . money_formatter($paid) . ' of work and you do not have it on you.';
        }
        $db->exec('UPDATE `v4_arms` SET `engraved` = ?, `engraver` = ? WHERE `id` = ?', [$text, $text === '' ? 0 : $userid, $id]);
        arms_past($id, $text === '' ? 'filed' : 'cut', $userid);
        return null;
    });
}

/** Put a keepsake in the pocket. There is one pocket: what was in it goes in the bag. */
function gear_pocket(int $userid, int $id): ?string
{
    return arms_do($userid, function () use ($userid, $id): ?string {
        global $db;
        $p = arms_get($userid, $id, true, true);
        if ($p === null || $p['side'] !== '') {
            return $p === null ? 'It is not there.' : 'That one you wear. It does not go in a pocket.';
        }
        if ($p['place'] === 'pocket') {
            return 'It is in your pocket already.';
        }
        $db->exec("UPDATE `v4_arms` SET `place` = 'bag', " . arms_age_sql('bag') . " WHERE `owner` = ? AND `place` = 'pocket'", [$userid]);
        $db->exec("UPDATE `v4_arms` SET `place` = 'pocket', `spot` = 0, " . arms_age_sql('pocket') . ' WHERE `id` = ?', [$id]);
        gear_seen($userid);
        return null;
    });
}

/** Out of the pocket and into the bag. */
function gear_unpocket(int $userid, int $id): ?string
{
    return arms_do($userid, function () use ($userid, $id): ?string {
        global $db;
        return $db->exec("UPDATE `v4_arms` SET `place` = 'bag', " . arms_age_sql('bag') . " WHERE `id` = ? AND `owner` = ? AND `place` = 'pocket'", [$id, $userid]) === 1 ? null : 'It is not in your pocket.';
    });
}

/** The city a player is in goes on the list of everything they have on them. */
function gear_seen(int $userid): void
{
    global $db;
    $db->exec("UPDATE `v4_arms` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`owner` SET `a`.`cities` = TRIM(LEADING ',' FROM CONCAT(`a`.`cities`, ',', `u`.`location`))
        WHERE `a`.`owner` = ? AND `a`.`place` IN ('pocket', 'equip_primary', 'equip_secondary', 'equip_armor') AND `u`.`location` > 0 AND LENGTH(`a`.`cities`) < 112 AND NOT FIND_IN_SET(`u`.`location`, `a`.`cities`)", [$userid]);
}

/** A fight won with something in the pocket: it was there, once for each opponent a day, as arms_beat() counts for what was used. */
function gear_beat(array $winner, array $loser, string $how, array $result): ?string
{
    global $db;
    [$me, $them] = [(int)$winner['userid'], (int)$loser['userid']];
    $id = (int)$db->value("SELECT `id` FROM `v4_arms` WHERE `owner` = ? AND `place` = 'pocket' LIMIT 1", [$me], 0);
    if ($id > 0 && $db->exec("UPDATE `v4_arms` SET `wins` = `wins` + 1 WHERE `id` = ? AND `place` = 'pocket' AND NOT EXISTS (SELECT 1 FROM `v4_arms_log` WHERE `piece` = ? AND `whom` = ? AND `at` >= ? AND `what` = 'along')", [$id, $id, $them, (int)strtotime('today')]) === 1) {
        arms_past($id, 'along', $me, $them);
        if (random_int(1, 10) === 1) {                       // the last MCC_GEAR_LOG are enough of a memory
            $old = $db->value("SELECT `id` FROM `v4_arms_log` WHERE `piece` = ? AND `what` = 'along' ORDER BY `id` DESC LIMIT 1 OFFSET " . MCC_GEAR_LOG, [$id]);
            $db->exec("DELETE FROM `v4_arms_log` WHERE `piece` = ? AND `what` = 'along' AND `id` <= ?", [$id, (int)$old]);
        }
    }
    return null;
}

/** Everybody who has had it, first to last: [['id', 'name' or null, 'from' => time, 'paid' => what they gave, 0 for nothing or nobody's business]]. One query. */
function gear_hands(int $id): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `l`.`what`, `l`.`at`, `l`.`text`, IF(`l`.`what` = 'given', `l`.`whom`, `l`.`who`) AS `one`, `u`.`username` FROM `v4_arms_log` AS `l` LEFT JOIN `users` AS `u` ON `u`.`userid` = IF(`l`.`what` = 'given', `l`.`whom`, `l`.`who`)
        WHERE `l`.`piece` = ? AND `l`.`what` IN ('papers', 'kept', 'claimed', 'took', 'given') ORDER BY `l`.`id` LIMIT 200", [$id]) as $l) {
        $out[] = ['id' => (int)$l['one'], 'name' => $l['username'], 'from' => (int)$l['at'], 'paid' => $l['what'] === 'given' ? (int)$l['text'] : 0];
    }
    return $out;
}

/** What somebody carries that has the most to say for itself, for their profile: HTML, or '' when they carry nothing with papers. One query. */
function gear_known(int $userid): string
{
    $best = null;
    foreach (arms_on([$userid], true)[$userid] ?? [] as $slot => $p) {
        if (is_array($p)) {
            $score = ($p['legend'] !== null ? 1000 : 0) + $p['wins'] + 5 * (int)$p['owners'] + 4 * count(gear_cities($p)) + gear_days($p) + ($p['engraved'] !== '' ? 5 : 0) + ($p['name'] !== '' ? 5 : 0);
            $best = $best === null || $score > $best[0] ? [$score, $p] : $best;
        }
    }
    if ($best === null) {
        return '';
    }
    $p = $best[1];
    return "<p class='pf-carries'>" . ($p['side'] === 'armour' ? 'Wears ' : 'Carries ') . "<a href='iteminfo.php?piece={$p['id']}'>" . arms_title($p) . '</a>. <span class="quiet">' . e(gear_fame($p)) . '</span></p>';
}

// ---- what people say when they see you

/** Every remark that fits somebody dressed like this, by its key. $wear is [slot => piece], $class the class of the weapon on show or ''. */
function gear_remarks(array $wear, string $where, string $class = '', bool $keeps = false): array
{
    $style = array_map(fn (string $p): string => (string)(MCC_CLOTHES[$p][2] ?? ''), $wear);
    $air = look_sum($wear)['air'];
    $fits = fn (string $see): bool => match ($see[0]) {
        'y' => in_array(substr($see, 2), $style, true), 'p' => in_array(substr($see, 2), $wear, true), 'a' => $air !== '' && substr($see, 2) === $air, 'c' => $class !== '' && substr($see, 2) === $class, 'k' => $keeps, default => false
    };
    $here = array_filter(MCC_GEAR_SAID, fn (array $l): bool => in_array($l[0], [$where, 'b'], true));
    return array_filter($here, fn (array $l): bool => $fits($l[1])) ?: array_filter($here, fn (array $l): bool => $l[1] === 'n');
}

/**
 * Somebody in a shop ('s') or in the street ('t') says something about how a player looks: one line of HTML, or '' most of the time.
 * One in MCC_GEAR_HUSH seconds at the most, and nobody hears the same one again within MCC_GEAR_SAME. For a page that wants to show it itself, too.
 */
function gear_remark(int $userid, string $where): string
{
    global $db;
    $now = time();
    if ($now < (int)($_SESSION['gear_hush'] ?? 0) || !look_made($userid)) {
        return '';
    }
    $heard = array_column($db->all('SELECT `line`, `at` FROM `v4_gear_heard` WHERE `userid` = ?', [$userid]), 'at', 'line');
    $_SESSION['gear_hush'] = ($heard ? max(array_map('intval', $heard)) : 0) + MCC_GEAR_HUSH;
    if ($_SESSION['gear_hush'] > $now) {
        return '';
    }
    $on = arms_on([$userid], true)[$userid] ?? [];
    $can = array_keys(array_filter(gear_remarks((array)(look_of($userid)['wear'] ?? []), $where, (string)($on['equip_primary']['class'] ?? ''), isset($on['pocket'])), fn (array $l, string $k): bool => (int)($heard[$k] ?? 0) <= $now - MCC_GEAR_SAME, ARRAY_FILTER_USE_BOTH));
    $_SESSION['gear_hush'] = $now + MCC_GEAR_HUSH;
    if (!$can) {
        return '';
    }
    $say = $can[random_int(0, count($can) - 1)];
    gear_heard($userid, $say, $now);
    return str_replace('{thing}', e(strtolower((string)($on['pocket']['itmname'] ?? ''))), MCC_GEAR_SAID[$say][2]);
}

/** Written down as said, and what was said more than a week ago is forgotten. */
function gear_heard(int $userid, string $line, int $now): void
{
    global $db;
    $db->run('INSERT INTO `v4_gear_heard` (`userid`, `line`, `at`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `at` = VALUES(`at`)', [$userid, $line, $now]);
    $db->exec('DELETE FROM `v4_gear_heard` WHERE `userid` = ? AND `at` < ?', [$userid, $now - MCC_GEAR_SAME]);
}

/** On the skyline of the shops and the streets, when nothing in the city has more to say. */
function gear_scene(array $ir): string
{
    $where = ['shops.php' => 's', 'streets.php' => 't'][ui_here()] ?? '';
    return $where === '' || (int)$ir['jail'] > 0 || (int)$ir['hospital'] > 0 ? '' : gear_remark((int)$ir['userid'], $where);
}

progress_listen(function (int $userid, string $stat, int $added, int $total): void {
    if ($stat === 'travel') {
        gear_seen($userid);
    }
});
fight_listen('gear_beat');
$GLOBALS['mcc_scene_notes'][] = 'gear_scene';
