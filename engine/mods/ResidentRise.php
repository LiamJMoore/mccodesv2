<?php
declare(strict_types=1);

/**
 * LMCodes: how residents come to power in a gang, and lose it. One turn in a few goes on this (resident_club_turn), and what comes of it depends on who
 * they are: resident_drive() and clout (ResidentSway.php), level, temper, rival, surname, and luck.
 *
 *   Joining     Fewer than half of them are the joining kind. One who is looks at every gang of theirs with a chair to spare and takes the one that suits
 *               best: their own city, people of their level, a temper like theirs, somebody of the same name or a friendly house in the chair, wars won and heads counted. Not one their rival
 *               runs, and gladly one that is at war with their rival's.
 *   Paying in   Members put a part of what they carry in the kitty. The rent, and every chair, comes out of it (ResidentGangs.php).
 *   Founding    One in fifteen or so means to have a gang of their own and puts money by for it. It costs what it costs a player, MCC_GANG_PRICE, so
 *               somebody at level 80 has it in a week and somebody at level 10 not this year.
 *   The chair   Somebody driven, who thinks the gang would be with them, calls a vote. Every resident in it chooses, for their own reasons, and a great house stands by its own (great_backs()). The loser may walk out,
 *               and take those who were for them along, if they can find the price of a gang between them. The two gangs do not forgive it.
 *   Going       People leave a gang that cannot pay its rent or keeps losing, one they have outgrown, and one their rival has come to run.
 *   Merging     A small gang goes in with a bigger one, if its president is not too proud.
 *
 * NO CEILING is set on how many gangs there are or how big one gets. Price, rent and people's patience do that: tools/dev/gangs.php plays sixty days of it.
 * What is bounded is the work: a turn is a handful of queries, a vote reads one gang, and a walk-out takes MCC_CLUB_WALK people at most.
 *
 * PLAYERS have no vote and are never asked to leave: a member is put out of a chair or a gang here only if they are a resident. A gang with a player in it is not
 * merged away. Residents do not apply to players' gangs. Nothing here can end in a player's pocket: savings, dues and the kitty are never in a vault, and what they buy is
 * paid at a player's price and gone.
 */
const MCC_CLUB_JOINS = 45;                 // in a hundred are the joining kind, and everybody with this much drive:
const MCC_CLUB_DRIVEN = 75;
const MCC_CLUB_OWN = [82, 3];              // with at least this much drive one in so many wants a gang of their own rather than a company or an office
const MCC_CLUB_DUES = 8;                   // one payment into the kitty is this part of what one of their level carries at most
const MCC_CLUB_ENOUGH = 20;                // a gang has to be worth this much to somebody before they join it
const MCC_CLUB_VOTE = [70, 4, 14 * 86400, 20 * 86400];     // drive it takes to call a vote, days in the gang first, how long a president is left in peace, and how long one who has lost waits
const MCC_CLUB_AFTER = 30 * 86400;         // before somebody who has lost a gang tries for another
const MCC_CLUB_WALK = 25;                  // leave together at most: every one of them is a row to lock and a pocket to turn out
const MCC_CLUB_FULL = 80;                  // nobody goes in with a gang that has so many: whoever was winning in a city used to end up with every small gang in it
const MCC_CLUB_SMALL = [4, 14 * 86400];    // so few residents, in a gang so old, look round for a bigger one

/** Whether this is a resident who is in the city. */
function resident_is(int $id): bool
{
    global $db;
    return $id > 0 && $db->value('SELECT 1 FROM `v4_residents` WHERE `userid` = ? AND `state` = 1', [$id]) !== null;
}

function resident_user_name(int $id): string
{
    global $db;
    return (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id], 'Somebody');
}

/** Their surname: two people who share one are taken to be family, by themselves as well. */
function resident_surname(string $name): string
{
    return (string)substr((string)strrchr(' ' . resident_plain($name), ' '), 1);
}

/** What they want with gangs: 'own' for one of their own, 'join', or '' for to be left alone. Worked out from their number, like their drive. */
function resident_club_wants(int $id): string
{
    $drive = resident_drive($id);
    return match (true) {
        $drive >= MCC_CLUB_OWN[0] && (crc32("boss/{$id}") & 0x3fffffff) % MCC_CLUB_OWN[1] === 0 => 'own',
        $drive >= MCC_CLUB_DRIVEN || (crc32("joins/{$id}") & 0x3fffffff) % 100 < MCC_CLUB_JOINS => 'join',
        default => '',
    };
}

/** How much one of them counts for when a gang looks at its own people. */
function resident_gang_weight(int $id, int $level, int $clout): int
{
    return (int)round($level * 0.6 + min(40, $clout / 2) + resident_drive($id) * 0.2);
}

/** Their row in v4_resident_club, or a blank one. */
function resident_club(int $id): array
{
    global $db;
    return array_map('intval', $db->row('SELECT * FROM `v4_resident_club` WHERE `userid` = ?', [$id]) ?? ['userid' => $id, 'saved' => 0, 'paid' => 0, 'was' => 0, 'rest' => 0]);
}

/** Set some of it. */
function resident_club_set(int $id, array $to): void
{
    global $db;
    $db->run('INSERT INTO `v4_resident_club` (`userid`, `' . implode('`, `', array_keys($to)) . '`) VALUES (?' . str_repeat(', ?', count($to)) . ') ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = VALUES(`{$k}`)", array_keys($to))),
        [$id, ...array_values($to)]);
}

/** A turn spent on it. $r and $u are their rows. Whether there was anything to do. */
function resident_club_turn(array $r, array $u): bool
{
    global $db;
    [$id, $gang] = [(int)$u['userid'], (int)$u['gang']];
    $wants = resident_club_wants($id);
    if ($gang === 0) {
        if ($wants === '') {
            return false;
        }
        $c = resident_club($id);
        if ($wants === 'own' && $c['rest'] <= time() && (int)$u['level'] >= 5) {
            if ($c['saved'] >= MCC_GANG_PRICE) {
                return resident_gang_found($r, $u, $c);
            }
            return (random_int(1, 4) === 1 && resident_club_join($r, $u, $c)) || resident_club_save($u, $c);
        }
        return resident_club_join($r, $u, $c);
    }
    $x = $db->row('SELECT `x`.*, `g`.`gangPRESIDENT`, `g`.`gangRESPECT`, `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = ?', [$gang]);
    if ($x === null) {
        return false;
    }
    // a gang with a month in hand and money for ten more chairs asks nobody for dues
    $enough = (int)$x['kitty'] > resident_gang_ample((int)$x['members'], (int)$x['near']);
    if ((int)$x['gangPRESIDENT'] === $id) {
        return !$enough && resident_club_pay($u, 2);
    }
    $c = resident_club($id);
    if (resident_club_fed_up($r, $u, $x)) {
        return resident_club_leave($u, $x);
    }
    if ($wants === 'own' && $c['rest'] <= time()) {
        if ($c['saved'] >= MCC_GANG_PRICE && random_int(1, 4) === 1) {      // they have the money, and need nobody's vote
            return resident_gang_walk($r, $u, $x, resident_club_friends($r, $u, $x), 'left');
        }
        if ($c['saved'] < MCC_GANG_PRICE && random_int(1, 2) === 1) {
            return resident_club_save($u, $c);
        }
    }
    [$drive, $days, $peace] = MCC_CLUB_VOTE;
    if (resident_drive($id) >= $drive && (int)$u['daysingang'] >= $days && $c['rest'] <= time() && ((int)$x['chair_at'] <= time() - $peace || (int)$x['form'] <= -2) && random_int(1, 6) === 1) {
        return resident_gang_vote($r, $u, $x);
    }
    return !$enough && resident_club_pay($u);
}
resident_does('club', 2, fn (array $r, array $u, array $marks): bool => resident_club_turn($r, $u), 'Talking about gangs, quietly');

/* ---- money ---- */

/** Dues: money out of their own pocket and into the kitty. Nobody is paid it, so it is a cost like any other. */
function resident_club_pay(array $u, int $times = 1): bool
{
    global $db;
    [$id, $gang] = [(int)$u['userid'], (int)$u['gang']];
    $sum = intdiv(resident_pocket((int)$u['level']) * $times, MCC_CLUB_DUES);
    if ((int)$u['money'] < $sum || !resident_pay($id, -$sum, 'dues')) {
        return false;
    }
    $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + ? WHERE `gang` = ?', [$sum, $gang]);
    $db->run('INSERT INTO `v4_resident_club` (`userid`, `paid`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `paid` = LEAST(4000000000, `paid` + VALUES(`paid`))', [$id, $sum]);
    random_int(1, 4) === 1 && sway_give($id, 1);
    return true;
}

/** Half of what they have on them goes in the tin, for a gang of their own one day. */
function resident_club_save(array $u, array $c): bool
{
    $sum = min(intdiv((int)$u['money'], 2), MCC_GANG_PRICE - $c['saved']);
    if ($sum < min(1000, MCC_GANG_PRICE - $c['saved']) || !resident_pay((int)$u['userid'], -$sum, 'savings')) {
        return false;
    }
    resident_club_set((int)$u['userid'], ['saved' => $c['saved'] + $sum]);
    return true;
}

/* ---- in and out ---- */

/** What a shut border or a toll between their home and a gang's city takes off each of these gangs (NationTies.php): gang => points. Nothing that cities do to each other keeps anybody out of one with a player in it. */
function resident_club_far(int $home, array $open): array
{
    global $db;
    $far = array_map(fn (array $g): int => nation_border_weighs($home, (int)$g['city']), array_column($open, null, 'gang'));
    $some = array_map(intval(...), array_keys(array_filter($far)));
    foreach ($some ? $db->all('SELECT DISTINCT `gang` FROM `users` WHERE `user_level` <> 0 AND `gang` IN (' . implode(', ', $some) . ')') : [] as $p) {
        $far[(int)$p['gang']] = 0;
    }
    return $far;
}

/** The gang that suits them best, and in. $city: only one that has its home there. */
function resident_club_join(array $r, array $u, array $c, int $city = 0): bool
{
    global $db;
    [$id, $level] = [(int)$u['userid'], (int)$u['level']];
    if ($c['rest'] > time() && random_int(1, 5) > 1) {
        return false;                                                    // somebody who has just come out of one is in no hurry
    }
    if ($city !== (int)$r['home'] && $db->value('SELECT 1 FROM `v4_among_kept` WHERE `resident` = ? LIMIT 1', [$id]) !== null) {
        if ($city > 0) {
            return false;
        }
        $city = (int)$r['home'];                                         // a player was promised that they stay where they are (among_keep()): one round the corner will have to do
    }
    $open = $db->all('SELECT `x`.`gang`, `x`.`charter`, `x`.`city`, `x`.`members`, `x`.`near`, `x`.`form`, `x`.`broke`, `g`.`gangRESPECT`, `g`.`gangPRESIDENT`, `p`.`username` AS `boss`, COALESCE(`c`.`cityminlevel`, 1) AS `least` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`
        INNER JOIN `users` AS `p` ON `p`.`userid` = `g`.`gangPRESIDENT` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city` WHERE `g`.`gangCAPACITY` > `x`.`members` + ' . MCC_RESIDENT_GANG_KEEP . ' AND `x`.`gang` <> ?' . ($city > 0 ? " AND `x`.`city` = {$city}" : ''), [$c['was']]);
    if (!$open) {
        return false;
    }
    $rival = (int)$r['rival'];
    $theirs = $rival > 0 ? (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$rival], 0) : 0;
    $against = $theirs > 0 ? array_map('intval', array_column($db->all('SELECT IF(`warDECLARER` = ?, `warDECLARED`, `warDECLARER`) AS `id` FROM `gangwars` WHERE `warDECLARER` = ? OR `warDECLARED` = ?', [$theirs, $theirs, $theirs]), 'id')) : [];
    $family = resident_surname((string)$u['username']);
    $house = great_backs($id, array_column($open, 'gangPRESIDENT'));      // 3 for their own great house, 2 for kin, -2 for one they do not speak to
    [$best, $most] = [null, (float)MCC_CLUB_ENOUGH];
    $far = resident_club_far((int)$r['home'], $open);
    foreach ($open as $g) {
        $charter = resident_charter((string)$g['charter']);
        if ($level < (int)$g['least'] || $level < (int)($charter[4] ?? 0) || ($rival > 0 && (int)$g['gangPRESIDENT'] === $rival)) {
            continue;
        }
        $worth = random_int(0, 25) + ((int)$g['city'] === (int)$r['home'] ? 14 : 0) - $far[(int)$g['gang']] - min(35, abs($level - (int)$g['near'])) + (($charter[6] ?? '') === resident_club_manner((string)$r['temper']) ? 8 : 0)
            + 4 * log(max(1, (int)$g['members']), 2) + max(-12, min(15, 3 * (int)$g['form'])) + min(12, ((int)$g['gangRESPECT'] - MCC_GANG_START_RESPECT) / 15) - min(20, 4 * (int)$g['broke'])
            + max(resident_surname((string)$g['boss']) === $family ? 20 : 0, 10 * ($house[(int)$g['gangPRESIDENT']] ?? 0)) + min(0, 10 * ($house[(int)$g['gangPRESIDENT']] ?? 0)) - ($theirs === (int)$g['gang'] ? 25 : 0) + (in_array((int)$g['gang'], $against, true) ? 12 : 0);
        if ($worth > $most) {
            [$best, $most] = [$g, $worth];
        }
    }
    if ($best === null) {
        return false;
    }
    $gang = (int)$best['gang'];
    return $db->transaction(function () use ($db, $id, $u, $gang, $best): bool {
        $me = $db->value('SELECT `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        if ($g === null || (int)$me !== 0 || (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]) >= (int)$g['gangCAPACITY'] - MCC_RESIDENT_GANG_KEEP) {
            return false;
        }
        crew_seat($g, $id);
        $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [(int)$best['city'], $id]);
        resident_hands_moved($id);
        $db->exec('UPDATE `v4_resident_gangs` SET `members` = `members` + 1 WHERE `gang` = ?', [$gang]);
        resident_club_set($id, ['paid' => 0]);
        gang_log($gang, gang_player_link($id, (string)$u['username']) . ' was taken in.');
        return true;
    });
}

/** How somebody of this temper would run a gang: a key of MCC_PACT_MANNERS. */
function resident_club_manner(string $temper): string
{
    return ['hot' => 'eels', 'cold' => 'tally', 'sly' => 'choir', 'proud' => 'widow', 'kind' => 'lamps', 'nervy' => 'tally'][$temper] ?? 'tally';
}

/** Whether they have had enough of this gang today. $x: its row, with its `gangPRESIDENT`. */
function resident_club_fed_up(array $r, array $u, array $x): bool
{
    [$level, $near] = [(int)$u['level'], (int)$x['near']];
    $odds = match (true) {
        (int)$r['rival'] > 0 && (int)$r['rival'] === (int)$x['gangPRESIDENT'] => 3,
        (int)$x['broke'] >= 2 => 8,
        $near > 0 && ($level > $near * 1.7 + 8 || $level * 1.7 + 8 < $near) => 15,
        (int)$x['form'] <= -2 => 20,
        default => 90,
    };
    return random_int(1, $odds) === 1;
}

/** Out by the door, one at a time. Whoever holds an office stays: somebody has to lock up. */
function resident_club_leave(array $u, array $x): bool
{
    global $db;
    [$id, $gang] = [(int)$u['userid'], (int)$x['gang']];
    return $db->transaction(function () use ($db, $id, $u, $gang): bool {
        gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$id]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        if ($g === null || (int)$g['gangPRESIDENT'] === $id) {
            return false;
        }
        gang_remove($g, $id);
        gang_log($gang, gang_player_link($id, (string)$u['username']) . ' left the gang.');
        $db->exec('UPDATE `v4_resident_gangs` SET `members` = GREATEST(1, `members`) - 1 WHERE `gang` = ?', [$gang]);
        resident_club_set($id, ['was' => $gang, 'paid' => 0, 'rest' => max((int)resident_club($id)['rest'], time() + random_int(1, 5) * 86400)]);         // whoever has lost a vote waits as long as that asks
        return true;
    });
}

/* ---- a gang of their own ---- */

/** The charter of a gang nobody wrote one for: '+', how it deals, the least level it takes and the level its people are around. The gang's own number comes after it (resident_gang_open()), so no two are alike, and it can be read without asking the database. */
function resident_charter_make(string $temper, int $level, int $least): string
{
    $two = fn (int $n): string => str_pad(base_convert((string)max(0, min(1295, $n)), 10, 36), 2, '0', STR_PAD_LEFT);
    return '+' . (int)array_search(resident_club_manner($temper), array_keys(MCC_PACT_MANNERS), true) . $two(max($least, intdiv($level, 3))) . $two($level);
}

/** One of those, read back as if it were in the words: see engine/residents/words.php. The name, the tag and the founding words are with the gang, and are left empty here. */
function resident_charter_own(string $key): ?array
{
    $manner = array_keys(MCC_PACT_MANNERS)[(int)substr($key, 1, 1)] ?? null;
    if ($manner === null || strlen($key) !== 12) {
        return null;
    }
    [$least, $near, $n] = [(int)base_convert(substr($key, 2, 2), 36, 10), (int)base_convert(substr($key, 4, 2), 36, 10), (int)base_convert(substr($key, 6), 36, 10)];
    $cards = resident_gang_bank()['card'];
    return ['', '', '', $cards[$n % count($cards)] . ($least > 1 ? " Level {$least}." : ' Any level.'), $least, ['tally' => -2, 'lamps' => -4, 'choir' => 1, 'eels' => -3, 'widow' => 0][$manner] ?? 0, $manner, $near];
}

function resident_gang_bank(): array
{
    static $bank = null;
    return $bank ??= require dirname(__DIR__) . '/residents/gangnames.php';
}

/** A name nobody has had, without the mark: not of a gang there is, nor of one of theirs there ever was. $last: the founder's surname, $also: another's. */
function resident_gang_name(string $last, string $also): string
{
    global $db;
    $b = resident_gang_bank();
    $pick = fn (string $of): string => $b[$of][random_int(0, count($b[$of]) - 1)];
    for ($try = 0; $try < 30; $try++) {
        $one = $pick('noun');
        do {
            $two = $pick('noun');
        } while ($two === $one);
        $name = $pick('patterns');
        $name = $name === '{noun} and {noun}' ? "{$one} and {$two}" : strtr($name, ['{adj}' => $pick('adj'), '{nouns}' => $b['many'][$one] ?? $one . 's', '{noun}' => $one, '{place}' => $pick('place'), '{lot}' => $pick('lot'), '{num}' => $pick('num'), '{day}' => $pick('day'),
            '{trade}' => $pick('trade'), '{last}' => $last, '{last2}' => $also]);
        $full = "{$name} (residents)";
        if ($name !== '' && strlen($name) <= MCC_GANG_NAME[1] && gang_name_wrong($name) === '' && $db->value('SELECT 1 FROM `gangs` WHERE `gangNAME` = ? LIMIT 1', [e($full)]) === null && $db->value('SELECT 1 FROM `v4_resident_names` WHERE `name` = ?', [$name]) === null) {
            return $name;
        }
    }
    return '';
}

/** Up to eight capital letters for a name: the first of each word, or the last word itself. */
function resident_gang_tag(string $name): string
{
    $words = array_values(array_filter(preg_split('/[^A-Za-z]+/', str_replace('\'s', '', $name)) ?: [], fn (string $w): bool => $w !== '' && !in_array(strtolower($w), ['the', 'of', 'and'], true)));
    $tag = strtoupper(count($words) > 2 ? implode('', array_map(fn (string $w): string => $w[0], $words)) : substr((string)end($words), 0, 8));
    return strlen($tag) > 1 ? $tag : 'GANG';
}

/** They have the money, and nobody to ask. */
function resident_gang_found(array $r, array $u, array $c): bool
{
    global $db;
    $id = (int)$u['userid'];
    return $db->transaction(function () use ($db, $r, $u, $c, $id): bool {
        $rows = gang_lock('SELECT `userid`, `gang` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$id]);
        return (int)($rows[$id]['gang'] ?? 1) === 0 && resident_gang_start($r, $u, [$id], $c['saved'], 0, '') > 0;
    });
}

/**
 * Open it: the name, the hall, the price. $who: everybody in it, the founder first, locked and free. $money: what they have between them, out of their pockets already.
 * What is over buys chairs, and the rest is the kitty. $from: the gang they walked out of. Returns the gang, or 0.
 */
function resident_gang_start(array $r, array $u, array $who, int $money, int $from, string $why): int
{
    global $db;
    [$id, $level] = [(int)$u['userid'], (int)$u['level']];
    $name = resident_gang_name(resident_surname((string)$u['username']), resident_surname(resident_user_name($who[1] ?? $id)));
    if ($name === '' || $money < MCC_GANG_PRICE) {
        return 0;
    }
    $city = resident_gang_base((int)$db->value('SELECT MIN(`level`) FROM `users` WHERE `userid` IN (' . implode(', ', array_map('intval', $who)) . ')', [], $level), (int)$r['home']);       // where every one of them may go
    $more = max(0, count($who) + 1 - MCC_GANG_START_ROOM);
    $bank = resident_gang_bank();
    $about = $bank['began'][random_int(0, count($bank['began']) - 1)] . "\n\n" . $bank['since'][random_int(0, count($bank['since']) - 1)];
    $gang = resident_gang_open($who, "{$name} (residents)", resident_gang_tag($name), $about, (int)$city['cityid'], MCC_GANG_START_ROOM + $more, resident_charter_make((string)$r['temper'], $level, (int)$city['cityminlevel']));
    $db->insert('v4_resident_names', ['name' => $name, 'gang' => $gang, 'at' => time()]);
    $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = ? WHERE `gang` = ?', [$money - MCC_GANG_PRICE - $more * MCC_GANG_ROOM_PRICE, $gang]);
    resident_book('gang');
    resident_club_set($id, ['saved' => 0, 'paid' => 0]);
    $me = resident_plain((string)$u['username']);
    $city_says = text_from_html((string)$db->value('SELECT `cityname` FROM `cities` WHERE `cityid` = ?', [(int)$city['cityid']], ''));
    $was = $from > 0 ? resident_gang_says($from) : '';
    $with = count($who) - 1;
    if ($from > 0) {
        $crowd = $with === 0 ? 'alone' : ($with === 1 ? 'with one other' : "with {$with} others");
        resident_news('gang', $id, "walked out of {$was} {$crowd}, and opened {$name}", (int)$city['cityid'], 3, 0, $gang);
        power_note('gang', 'split', "{$me} walked out of {$was} {$crowd}, and opened {$name} in {$city_says}", ['weight' => $with >= 5 ? 3 : 2, 'city' => (int)$city['cityid'], 'who' => $id, 'other' => $from, 'gang' => $gang, 'amount' => $with]);
        $db->exec("UPDATE `v4_resident_gangs` SET `foe` = IF(`gang` = ?, ?, ?), `foe_why` = 'split', `feud` = LEAST(`feud`, ?) WHERE `gang` IN (?, ?)", [$gang, $from, $gang, time() + random_int(2, 6) * 86400, $gang, $from]);
    } else {
        resident_news('gang', $id, "founded a gang: {$name} (residents)", (int)$city['cityid'], 2, 0, $gang);
        power_note('gang', 'founded', "{$me} founded {$name} in {$city_says}", ['weight' => 2, 'city' => (int)$city['cityid'], 'who' => $id, 'gang' => $gang]);
    }
    sway_give($id, 15 + min(20, $with));
    return $gang;
}

/** Up to MCC_CLUB_WALK residents who would leave with this one: family, the same temper, people nobody ever thanked. Never whoever holds the chair. */
function resident_club_friends(array $r, array $u, array $x): array
{
    $out = [];
    foreach (resident_gang_people((int)$x['gang']) as $p) {
        if ($p['id'] === (int)$u['userid'] || $p['id'] === (int)$x['gangPRESIDENT'] || $p['rival'] === (int)$u['userid']) {
            continue;
        }
        $likes = random_int(0, 100) + ($p['last'] === resident_surname((string)$u['username']) ? 60 : 0) + ($p['temper'] === (string)$r['temper'] ? 15 : 0) + ($p['rival'] === (int)$x['gangPRESIDENT'] ? 40 : 0) - 8 * (int)$x['form'] + 6 * (int)$x['broke'];
        if ($likes > 85) {
            $out[$p['id']] = $likes;
        }
    }
    arsort($out);
    return array_slice(array_keys($out), 0, MCC_CLUB_WALK);
}

/** The residents in a gang, as a vote sees them. One gang's, never everybody's. */
function resident_gang_people(int $gang): array
{
    global $db;
    return array_map(fn (array $p): array => ['id' => (int)$p['userid'], 'name' => (string)$p['username'], 'last' => resident_surname((string)$p['username']), 'level' => (int)$p['level'], 'temper' => (string)$p['temper'], 'rival' => (int)$p['rival'], 'weight' => resident_gang_weight((int)$p['userid'], (int)$p['level'], (int)$p['clout'])],
        $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `r`.`temper`, `r`.`rival`, COALESCE(`s`.`clout`, 0) AS `clout` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`gang` = ? ORDER BY `u`.`userid` LIMIT 1000', [$gang]));
}

/* ---- the chair ---- */

/** Put a resident in the chair, and another beside them. The gang is locked. */
function resident_gang_seat(int $gang, int $boss, int $vice): void
{
    global $db;
    $was = $db->row('SELECT `g`.`gangPRESIDENT`, `x`.`charter`, `r`.`temper` FROM `gangs` AS `g` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = ? WHERE `g`.`gangID` = ?', [$boss, $gang]);
    $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ?, `gangVICEPRES` = ? WHERE `gangID` = ?', [$boss, $vice, $gang]);
    $key = (string)($was['charter'] ?? '');
    if ($key !== '' && $key[0] === '+') {                                // a gang nobody wrote a charter for deals the way its president does
        $key[1] = resident_charter_make((string)$was['temper'], 1, 1)[1];
        unset($GLOBALS['mcc_pact_manners']);
    }
    $db->exec('UPDATE `v4_resident_gangs` SET `chair_at` = ?, `charter` = ? WHERE `gang` = ?', [time(), $key, $gang]);
}

/**
 * Somebody wants the chair, and every resident in the gang says who they are for: whoever counts for more in their eyes, with a grudge, a family, a run of
 * lost wars or an empty kitty thrown in. The president has the advantage of sitting there. Players are not asked. Whether it came to a vote.
 * $may(list of residents): list, who of them may walk out over it, where that is not everybody; it does not change how they vote.
 */
function resident_gang_vote(array $r, array $u, array $x, ?callable $may = null): bool
{
    global $db;
    [$id, $gang, $old] = [(int)$u['userid'], (int)$x['gang'], (int)$x['gangPRESIDENT']];
    $people = array_column(resident_gang_people($gang), null, 'id');
    [$me, $boss] = [$people[$id] ?? null, $people[$old] ?? null];
    if ($me === null || $boss === null || count($people) < 3 || $me['weight'] + 4 * (int)$x['broke'] - 4 * (int)$x['form'] < $boss['weight'] * 0.85) {
        return false;                                                    // they can count as well as anybody
    }
    $for = $not = [];
    [$mine_of, $theirs_of] = [great_backs($id, array_keys($people)), great_backs($old, array_keys($people))];         // it goes both ways: what somebody's house is to them, they are to it
    $kin = fn (bool $name, int $by): int => max($name ? 40 : 0, 15 * $by) + min(0, 15 * $by);
    $sits = 5 + 5 * (int)$x['form'] - 6 * (int)$x['broke'];
    foreach ($people as $p) {
        if ($p['id'] === $id || $p['id'] === $old) {
            continue;
        }
        $mine = $me['weight'] + random_int(0, 40) + $kin($p['last'] === $me['last'], $mine_of[$p['id']] ?? 0) - ($p['rival'] === $id ? 60 : 0) + ($p['temper'] === $me['temper'] ? 8 : 0);
        $theirs = $boss['weight'] + $sits + random_int(0, 40) + $kin($p['last'] === $boss['last'], $theirs_of[$p['id']] ?? 0) - ($p['rival'] === $old ? 60 : 0) + ($p['temper'] === $boss['temper'] ? 8 : 0);
        $mine > $theirs ? $for[] = $p['id'] : $not[] = $p['id'];
    }
    [$yes, $no] = [count($for) + 1, count($not) + 1];
    $won = $yes > $no;
    $go = $won ? [] : array_slice($may === null ? $for : array_values($may($for)), 0, MCC_CLUB_WALK);          // whoever may walk out with them
    $name = gang_plain((string)$x['gangNAME']);
    [$mine, $theirs] = [resident_plain($me['name']), resident_plain($boss['name'])];
    $done = $db->transaction(function () use ($db, $gang, $id, $old, $for, $go, $won, $yes, $no, $me, $boss, $people): bool {
        $rows = gang_lock('SELECT `userid`, `gang` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$id, $old, ...$go]);          // and whoever may walk out with them, before the gang
        $g = $db->row('SELECT `gangPRESIDENT`, `gangVICEPRES` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        if ($g === null || (int)$g['gangPRESIDENT'] !== $old || (int)($rows[$id]['gang'] ?? 0) !== $gang || (int)($rows[$old]['gang'] ?? 0) !== $gang) {
            return false;
        }
        [$a, $b] = [gang_player_link($id, $me['name']), gang_player_link($old, $boss['name'])];
        if ($won) {
            usort($for, fn (int $m, int $n): int => $people[$n]['weight'] <=> $people[$m]['weight']);
            $vice = (int)$g['gangVICEPRES'];
            resident_gang_seat($gang, $id, isset($people[$vice]) || $vice === 0 ? ($for[0] ?? $id) : $vice);          // a player who has been given that office keeps it
            house_note($gang, 'boss', $id, $me['name'], 0, $boss['name']);
        } else {
            $db->exec('UPDATE `v4_resident_gangs` SET `chair_at` = ? WHERE `gang` = ?', [time(), $gang]);              // it has been settled, for now
        }
        gang_log($gang, $won ? "{$a} called a vote and has the chair, {$yes} to {$no}. {$b} had nothing to say." : "{$a} called a vote for the chair and lost it, {$no} to {$yes}. {$b} stays where they are.");
        $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?) AND `rival` = 0', [$id, $old, $id, $id, $old]);
        return true;
    });
    if (!$done) {
        return false;
    }
    [$city, $size] = [(int)$x['city'], count($people)];
    if ($won) {
        resident_news('gang', $id, "has taken the chair of {$name} from {$boss['name']}, {$yes} votes to {$no}", $city, $size >= 15 ? 3 : 2, $old, $gang);
        power_note('gang', 'coup', "{$mine} took the chair of {$name} from {$theirs}, {$yes} votes to {$no}", ['weight' => $size >= 15 ? 3 : 2, 'city' => $city, 'who' => $id, 'other' => $old, 'gang' => $gang, 'amount' => $size]);
        sway_give($id, 20);
        sway_give($old, -15);
        resident_club_set($old, ['rest' => time() + 7 * 86400]);
        return true;
    }
    power_note('gang', 'vote', "{$mine} wanted the chair of {$name}. {$theirs} kept it, {$no} votes to {$yes}", ['weight' => 1, 'city' => $city, 'who' => $old, 'other' => $id, 'gang' => $gang, 'amount' => $size]);
    sway_give($id, -5);
    sway_give($old, 5);
    if (count($go) < 2 || !resident_gang_walk($r, $u, $x, $go, 'vote')) {
        resident_club_set($id, ['rest' => time() + MCC_CLUB_VOTE[3]]);
        if (random_int(1, 2) === 1) {
            resident_club_leave($u, $x);
        }
    }
    return true;
}

/**
 * Out, with whoever would come ($with), and next door: a new gang for what they have between them. The followers put in up to half of what they carry, and no more than it takes: the price, the chairs, and
 * a week's rent. Whoever has a job on, a post or a place in the line on a precinct's roof, stays behind. False, and nobody has gone anywhere, when it does not come to the price of a gang.
 */
function resident_gang_walk(array $r, array $u, array $x, array $with, string $why): bool
{
    global $db;
    [$id, $from] = [(int)$u['userid'], (int)$x['gang']];
    return $db->transaction(function () use ($db, $r, $u, $id, $from, $with, $why): bool {
        $rows = gang_lock('SELECT `userid`, `gang`, `money` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$id, ...$with]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$from]);
        if ($g === null || (int)($rows[$id]['gang'] ?? 0) !== $from || (int)$g['gangPRESIDENT'] === $id) {
            return false;
        }
        $busy = $with ? array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_op_crew` WHERE `live` = 1 AND `userid` IN (' . ($in = implode(', ', $with)) . ") UNION SELECT `userid` FROM `v4_siege_men` WHERE `userid` IN ({$in}) UNION SELECT `userid` FROM `v4_gang_posts` WHERE `userid` IN ({$in})
            UNION SELECT `userid` FROM `v4_gang_debts` WHERE `live` = 1 AND `userid` IN ({$in}) UNION SELECT `userid` FROM `v4_gang_loans` WHERE `back` = 0 AND `userid` IN ({$in}) UNION SELECT `gangACTING` FROM `gangs` WHERE `gangID` = {$from}"), 'userid')) : [];
        $with = array_values(array_filter($with, fn (int $w): bool => (int)($rows[$w]['gang'] ?? 0) === $from && $w !== (int)$g['gangPRESIDENT'] && !in_array($w, $busy, true)));
        $money = resident_club($id)['saved'];
        $give = [];
        foreach ([$id, ...$with] as $w) {
            $give[$w] = intdiv((int)$rows[$w]['money'], 2);
        }
        if ($money + array_sum($give) < MCC_GANG_PRICE) {
            return false;
        }
        // as many come as there will be chairs for, and one over
        while ($with && count($with) + 2 - MCC_GANG_START_ROOM > intdiv($money + array_sum($give) - MCC_GANG_PRICE, MCC_GANG_ROOM_PRICE)) {
            $last = array_pop($with);
            if ($money + array_sum($give) - $give[$last] < MCC_GANG_PRICE) {
                $with[] = $last;
                break;
            }
            unset($give[$last]);
        }
        if (count($with) + 2 - MCC_GANG_START_ROOM > max(0, intdiv($money + array_sum($give) - MCC_GANG_PRICE, MCC_GANG_ROOM_PRICE))) {
            return false;
        }
        $want = MCC_GANG_PRICE + max(0, count($with) + 2 - MCC_GANG_START_ROOM) * MCC_GANG_ROOM_PRICE + 7 * resident_gang_rent(count($with) + 1, (int)$u['level']);
        $part = min(1.0, max(0, $want - $money) / max(1, array_sum($give)));
        foreach ($give as $w => $sum) {
            $sum = min($sum, (int)ceil($sum * $part));
            $money += $sum > 0 && resident_pay($w, -$sum, 'savings') ? $sum : 0;
        }
        gang_remove($g, $id);
        if ($with) {                                                     // gang_remove() for all of them at once: they have nothing on that it would have to see to
            $in = implode(', ', $with);
            $db->exec("UPDATE `users` SET `gang` = 0, `daysingang` = 0 WHERE `userid` IN ({$in})");
            $db->exec("UPDATE `gangs` SET `gangVICEPRES` = 0 WHERE `gangID` = ? AND `gangVICEPRES` IN ({$in})", [$from]);
            $db->run("INSERT INTO `v4_gang_left` (`userid`, `gang`, `at`) SELECT `userid`, ?, ? FROM `users` WHERE `userid` IN ({$in}) ON DUPLICATE KEY UPDATE `at` = VALUES(`at`)", [$from, time()]);
            $db->run("INSERT INTO `v4_resident_club` (`userid`, `was`) SELECT `userid`, ? FROM `users` WHERE `userid` IN ({$in}) ON DUPLICATE KEY UPDATE `was` = VALUES(`was`), `paid` = 0", [$from]);
        }
        gang_log($from, gang_player_link($id, (string)$u['username']) . ' has walked out' . ($with ? ', and ' . count($with) . ' went with them.' : '.'));
        $db->exec('UPDATE `v4_resident_gangs` SET `members` = GREATEST(?, `members`) - ? WHERE `gang` = ?', [count($with) + 1, count($with) + 1, $from]);
        $new = resident_gang_start($r, $u, [$id, ...$with], $money, $from, $why);
        if ($new === 0) {
            throw new RuntimeException('1205: no name for a gang could be found, and nobody walked out after all');          // everything above is undone
        }
        big_gang_split($from, $new);
        return true;
    });
}

/**
 * Once a day: a gang that has stayed small, or cannot pay its way, asks a bigger one to have it. Their people go across with the kitty, and the name comes down.
 * A proud president would sooner sit alone. Not with a player in it, nor with a war or a night over a precinct on. It takes its own locks. Whether it is gone.
 */
function resident_gang_merge(int $gang): bool
{
    global $db;
    $x = $db->row('SELECT `x`.*, `g`.`gangPRESIDENT`, `g`.`gangRESPECT` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = ?', [$gang]);
    [$few, $age] = MCC_CLUB_SMALL;
    $old = $x !== null && (int)$x['made'] < time() - $age;
    if ($x === null || !(($old && (int)$x['members'] <= $few) || (int)$x['broke'] >= 3 || ($old && (int)$x['form'] <= -2)) || $x['charter'][0] !== '+' || random_int(1, 130) <= resident_drive((int)$x['gangPRESIDENT'])
        || gang_close_gangs($gang) || $db->value('SELECT 1 FROM `users` WHERE `gang` = ? AND `user_level` <> 0 LIMIT 1', [$gang]) !== null || resident_gang_night($gang)) {
        return false;
    }
    $to = $db->row('SELECT `y`.`gang`, `y`.`city`, `g`.`gangNAME`, `g`.`gangPRESIDENT` FROM `v4_resident_gangs` AS `y` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `y`.`gang` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `y`.`city` WHERE `y`.`gang` NOT IN (?, ?) AND `y`.`members` > ? AND `y`.`members` < ' . MCC_CLUB_FULL . ' AND `g`.`gangCAPACITY` + FLOOR((`y`.`kitty` + ?) / ' . MCC_GANG_ROOM_PRICE . ') >= `y`.`members` + ?
        AND `y`.`broke` = 0 AND ABS(CAST(`y`.`near` AS SIGNED) - ?) <= 20 AND COALESCE(`c`.`cityminlevel`, 1) <= (SELECT MIN(`level`) FROM `users` WHERE `gang` = ?) ORDER BY `y`.`city` = ? DESC, `y`.`form` DESC, ABS(CAST(`y`.`near` AS SIGNED) - ?) LIMIT 1',
        [$gang, (int)$x['foe'], (int)$x['members'], (int)$x['kitty'], (int)$x['members'], (int)$x['near'], $gang, (int)$x['city'], (int)$x['near']]);
    if ($to === null) {
        // nobody would have them: the last one turns out the light, sooner or later
        if ((int)$x['members'] <= 1 && $old && random_int(1, 5) === 1) {
            resident_gang_fold($gang, true);
            return true;
        }
        return false;
    }
    $into = (int)$to['gang'];
    $people = [...gang_close_people($gang), (int)$to['gangPRESIDENT']];
    return $db->transaction(function () use ($db, $x, $gang, $to, $into, $people): bool {
        $rows = gang_lock('SELECT `userid`, `username`, `user_level`, `gang` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $people);
        $gangs = gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$gang, $into]);
        $in = array_filter($rows, fn (array $p): bool => (int)$p['gang'] === $gang);
        if (count($gangs) !== 2 || !$in || array_filter($in, fn (array $p): bool => (int)$p['user_level'] !== 0) || gang_close_gangs($gang)) {
            return false;
        }
        $n = count($in);
        // the kitties go together first, and pay for the chairs there are too few of
        $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + ? WHERE `gang` = ?', [(int)$db->value('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang], 0), $into]);
        $short = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$into]) + $n - (int)$gangs[$into]['gangCAPACITY'];
        $spare = $short + MCC_RESIDENT_GANG_KEEP;                        // with the chairs kept for players, if there is money for those too
        if ($spare > 0 && !resident_gang_chairs($into, (int)$to['gangPRESIDENT'], $spare) && $short > 0 && !resident_gang_chairs($into, (int)$to['gangPRESIDENT'], $short)) {
            throw new RuntimeException('1205: they cannot be seated, and nothing has happened');
        }
        $ids = implode(', ', array_keys($in));
        $boss = (int)$x['gangPRESIDENT'];
        [$name, $other] = [gang_plain($gangs[$gang]['gangNAME']), gang_plain($gangs[$into]['gangNAME'])];
        $db->exec("UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` IN ({$ids})", [$into]);
        $db->exec("UPDATE `v4_residents` SET `home` = ? WHERE `userid` IN ({$ids}) AND " . MCC_TROUBLE_STAY, [(int)$to['city']]);
        array_map(resident_hands_moved(...), array_keys($in));
        $db->exec('UPDATE `v4_resident_gangs` SET `members` = `members` + ? WHERE `gang` = ?', [$n, $into]);
        $who = ($n === 1 ? 'the last of them' : "all {$n} of them");
        gang_log($into, e($name) . " have come in with us, {$who}.");
        resident_news('gang', $boss, "has taken {$name} into {$other}, {$who}", (int)$to['city'], 2, (int)$to['gangPRESIDENT'], $into);
        power_note('gang', 'merged', "{$name} went in with {$other}, {$who}", ['weight' => $n >= 10 ? 3 : 2, 'city' => (int)$to['city'], 'who' => (int)$to['gangPRESIDENT'], 'other' => $boss, 'gang' => $into, 'amount' => $n]);
        sway_give((int)$to['gangPRESIDENT'], 5 + $n);
        big_gang_into($gang, $into);
        resident_charter_rest($gang, 'merged');
        gang_close($gangs[$gang], true);
        return true;
    });
}

/** Whether a night over a precinct is coming or on, with this gang in it. */
function resident_gang_night(int $gang): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_sieges` WHERE `state` IN ('called', 'on') AND (`a` = ? OR `b` = ?) LIMIT 1", [$gang, $gang]) !== null;
}

/* ---- for other pages ---- */

/** The $n strongest gangs residents run, by respect and by heads: ['gang', 'name' (plain, with its mark), 'members', 'respect', 'president' (their number), 'president_name', 'city' (its number), 'city_name', 'money', 'won' (wars in a row, below nothing for lost), 'since' (founded), 'chair_since']. One query. */
function resident_gangs_top(int $n): array
{
    global $db;
    return array_map(fn (array $g): array => ['gang' => (int)$g['gang'], 'name' => gang_plain($g['gangNAME']), 'members' => (int)$g['members'], 'respect' => (int)$g['gangRESPECT'], 'president' => (int)$g['gangPRESIDENT'], 'president_name' => (string)($g['username'] ?? ''), 'city' => (int)$g['city'],
        'city_name' => text_from_html((string)$g['cityname']), 'money' => (int)$g['money'], 'won' => (int)$g['form'], 'since' => (int)$g['made'], 'chair_since' => (int)$g['chair_at']],
        $db->all('SELECT `x`.`gang`, `x`.`members`, `x`.`city`, `x`.`form`, `x`.`made`, `x`.`chair_at`, `x`.`kitty` + `g`.`gangMONEY` AS `money`, `g`.`gangNAME`, `g`.`gangRESPECT`, `g`.`gangPRESIDENT`, `u`.`username`, `c`.`cityname` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`
            LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city` ORDER BY `g`.`gangRESPECT` + 4 * `x`.`members` DESC, `x`.`gang` LIMIT ' . max(1, min(100, $n))));
}

resident_on_depart(function (int $id): void {
    global $db;
    $db->exec('DELETE FROM `v4_resident_club` WHERE `userid` = ?', [$id]);
});
