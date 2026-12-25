<?php
declare(strict_types=1);

/**
 * LMCodes: companies residents run, the people in them, and residents' stalls in the market.
 *
 * They are the companies of Business.php, closed each midnight by the same firm_settle(), with `npc` = 1 on the row. What that means:
 *   - They take nothing from a player's company. They are left out of both sums of how crowded a trade is (firm_market(), firm_days_make()), so sales
 *     and prices are what they would be without them, and out of the list of who earned most, tenders, contracts, sales and rough business.
 *     tests/v4/resident_firms.py proves the first on two copies of the same week.
 *   - They stay small: never a giant, never a second size, no money cleaned, one or two of a trade, MCC_RESIDENT_FIRMS in all.
 *   - A player can have a post in one. The wage is new money for no work, so it is small: a hired hand's, and never more than MCC_RESIDENT_POST_PAY percent
 *     of an ordinary day at their level (about $550 at level 5, $3,500 at 20, $11,000 at 50). No raises and no thank-you money. MCC_RESIDENT_POSTS players in one company;
 *     nobody who shares a computer or an address with another who has such a post; and whoever is away for MCC_RESIDENT_POST_AWAY seconds makes way.
 *     Residents hold up to half of the places, never the last one at a post, and one of them goes when a player wants theirs.
 *   - They fail. One owner in three is slack: dear, dirty, looks in every fifth day and all but empties the till. A company that is 21 days old closes when the rent
 *     is more than three days behind or two weeks running stood at 3 out of 10 or less; one that does well may close after 45 days because its owner
 *     has had enough, if no player works there. It says so three days ahead. tools/dev/firms.php --residents plays both kinds of owner.
 *
 * All of it is done by resident_firms_step(), one thing a minute, outside a resident's turn and not as one: closing a day may have to wait for the day's prices to be
 * made, and a player who works there must get the credit for the day.
 */
const MCC_RESIDENT_FIRMS = 12;             // at most, when a thousand residents are about
const MCC_RESIDENT_FIRM_KIND = 2;          // of one trade, less what players have open in it
const MCC_RESIDENT_FIRM_STUCK = 3600;      // one that cannot be seen to is left this long, and the others get their turn
const MCC_RESIDENT_FIRM_GAP = [1200, 21600];     // seconds between one opening and the next: while there are few, and after that
const MCC_RESIDENT_POSTS = 2;              // players in one company
const MCC_RESIDENT_POSTS_FREE = 4;         // places there are for players at any time. With fewer, another company opens at the next round, however many there are (no more than MCC_RESIDENT_FIRM_KIND of a trade)
const MCC_RESIDENT_POST_PAY = 4;           // percent of ordinary_day()
const MCC_RESIDENT_POST_AWAY = 48 * 3600;
const MCC_RESIDENT_ANSWER = [120, 13];     // an answer comes after this many seconds, and up to so many minutes more
const MCC_RESIDENT_FIRM_OLD = [21, 45];    // days open before a bad one closes, and before a good one may
const MCC_RESIDENT_FIRM_LOW = 3;           // a standing this low, two weeks running
const MCC_RESIDENT_FIRM_DOWN = 3;          // days' notice
const MCC_RESIDENT_FIRM_NAMES = ['stand' => ['News', 'Papers', 'Corner'], 'cart' => ['Franks', 'Hot Dogs', 'Grill'], 'garage' => ['Garage', 'Motors', 'Cars'], 'laundry' => ['Laundry', 'Linen', 'Wash'], 'press' => ['Press', 'Print', 'Type'],
    'brewery' => ['Brewery', 'Ales', 'Beers'], 'club' => ['Ballroom', 'Club', 'Halls'], 'trucks' => ['Haulage', 'Trucks', 'Carts'], 'studio' => ['Pictures', 'Films', 'Reels'], 'ships' => ['Shipping', 'Line', 'Ships']];
const MCC_RESIDENT_FIRM_CARDS = ['Help wanted. Ask inside, and wipe your feet.', 'Place going. No references looked at closely.', 'Somebody wanted who turns up.', 'Steady work. The last one left for his health, not ours.', 'Hands wanted. Two of them, attached.', 'Vacancy. Early riser preferred, any riser considered.',
    'Wanted: a pair of hands. The head is optional.', 'There is a stool going. It was his. Do not ask.', 'Honest work, for the most part. Apply at the side.', 'We need one more, or two of you if you are small.', 'Experience helps. So does turning a blind eye.', 'Position open. So is the window, mind your head.'];
const MCC_RESIDENT_STALLS = 8;
const MCC_RESIDENT_STALL_LINES = 5;
const MCC_RESIDENT_STALL_NAMES = ['tailor' => ['Offcuts', 'Buttons and Thread'], 'fence' => ['Nearly New', 'Found Things'], 'pawn' => ['Unclaimed', 'Second Chances'], 'butcher' => ['Counter', 'Cold Cuts'], 'grease' => ['Spares', 'Nuts and Bolts']];

resident_house_step('firms', 50, 'resident_firms_step');
resident_on_depart('resident_firms_depart');
resident_does('firm', 0, fn (): bool => false, 'At their own company, counting the till');      // never drawn: resident_firm_look() says it of an owner
resident_does('stall', ['tailor' => 2, 'fence' => 2, 'pawn' => 2, 'butcher' => 1, 'grease' => 1], fn (array $r, array $u): bool => resident_stall($r, $u), 'Minding their stall');

/** How many companies so many residents keep. */
function resident_firms_want(int $here): int
{
    return $here < 20 ? 0 : min(MCC_RESIDENT_FIRMS, 2 + intdiv($here, 100));
}

/** The most a post in one of them pays a player of this level a day. */
function resident_post_wage(string $kind, string $post, int $level): int
{
    return max(1, min(MCC_FIRMS[$kind]['posts'][$post][4], (int)(ordinary_day(max(1, $level)) * MCC_RESIDENT_POST_PAY / 100)));
}

/** Do one thing for one company ('f12') or one asker ('a34'). If it cannot be done it is noted, and left for an hour: tried first every time, it would keep all the others waiting for good. */
function resident_firm_try(array &$m, string $which, callable $do): void
{
    try {
        $do();
    } catch (Throwable $e) {
        $held = str_starts_with($e->getMessage(), '1205') || str_starts_with($e->getMessage(), '1213');      // somebody else has the row: ordinary, and soon over
        $m['stuck'][$which] = time() + ($held ? 60 : MCC_RESIDENT_FIRM_STUCK);
        if (!$held) {
            error_log("Residents: {$which}: " . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
        }
    }
}

/** One thing that wants doing at the residents' companies, the most pressing first: whoever has asked for a post, a day to close, a place to give up, an owner's round, a new company. */
function resident_firms_step(array &$m): void
{
    global $db;
    $now = time();
    $today = firm_today();
    $m['stuck'] = array_filter($m['stuck'] ?? [], fn (int $until): bool => $until > $now);
    $asks = $db->all("SELECT `a`.* FROM `v4_firm_asks` AS `a` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `a`.`firm` AND `f`.`npc` = 1 WHERE `a`.`side` = 'asks' AND `a`.`at` + ? + 60 * MOD(`a`.`id` * 5, ?) <= ? ORDER BY `a`.`at` LIMIT 10", [...MCC_RESIDENT_ANSWER, $now]);
    $asks = array_filter($asks, fn (array $a): bool => !isset($m['stuck']['a' . $a['id']]));
    if ($asks) {
        foreach ($asks as $a) {
            resident_firm_try($m, 'a' . $a['id'], fn () => resident_firm_answer($a));
        }
        return;
    }
    $firms = $db->all("SELECT `f`.`id`, `f`.`owner`, `f`.`state`, `f`.`day`, `f`.`st`, `r`.`starts`, `r`.`state` AS `about` FROM `v4_firms` AS `f` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `f`.`owner` WHERE `f`.`npc` = 1 AND `f`.`state` <> 'closed' ORDER BY `f`.`day`, `f`.`id`");
    $can = array_filter($firms, fn (array $f): bool => !isset($m['stuck']['f' . $f['id']]));
    foreach ($can as $f) {
        if ($f['state'] === 'quiet' || (int)$f['about'] !== 1) {
            resident_firm_try($m, 'f' . $f['id'], fn () => resident_firm_shut((int)$f['id']));
            return;
        }
        if ((int)$f['day'] < $today - 1) {
            resident_firm_try($m, 'f' . $f['id'], function () use ($db, $f): void {
                firm_settle((int)$f['id'], 1);                           // one day at a time: a second that could not be closed would lose the first one's credit
                if ($db->value("SELECT 1 FROM `v4_firms` WHERE `id` = ? AND `state` = 'open' AND `day` = ?", [(int)$f['id'], (int)$f['day']]) !== null) {
                    throw new RuntimeException('its day does not close');
                }
            });
            return;
        }
    }
    $s = $can ? $db->row('SELECT `s`.`userid`, `s`.`firm` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` AND `f`.`npc` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `u`.`user_level` <> 0 AND `u`.`laston` < ? AND `s`.`since` < ? AND `f`.`id` IN (' . implode(', ', array_map('intval', array_column($can, 'id'))) . ') LIMIT 1', [$now - MCC_RESIDENT_POST_AWAY, $now - MCC_RESIDENT_POST_AWAY]) : null;
    if ($s !== null) {
        resident_firm_try($m, 'f' . $s['firm'], fn () => resident_firm_let_go((int)$s['firm'], (int)$s['userid']));
        return;
    }
    foreach ($can as $f) {
        $look = (int)(firm_unpack_st((string)$f['st'])['look'] ?? 0);
        if ($look < $today && (resident_awake((int)$f['starts'], $now) || $look < $today - 1)) {
            resident_firm_try($m, 'f' . $f['id'], fn () => resident_firm_look((int)$f['id']));
            return;
        }
    }
    // anybody can have a post, from level 1, so there are always some to be had: then nobody waits for the clock (one set further off than it goes is somebody's who wants none opened)
    $next = (int)($m['firm'] ?? 0);
    if ($next > $now + MCC_RESIDENT_FIRM_GAP[1]) {
        return;
    }
    $free = array_sum(array_map(fn (array $k): int => array_sum(array_column($k, 'free')), resident_firm_places()));
    $short = $free < MCC_RESIDENT_POSTS_FREE;
    if ($next > $now && !$short) {
        return;
    }
    $want = resident_firms_want((int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1'));
    $m['firm'] = $now + MCC_RESIDENT_FIRM_GAP[count($firms) * 2 < $want ? 0 : 1];
    if (count($firms) < $want || $short && $want > 0) {
        resident_firm_open();
    } elseif (count($firms) > $want && $free >= MCC_RESIDENT_POSTS_FREE + MCC_RESIDENT_POSTS) {                                   // fewer residents than there were: the one that stands worst, and rather one with no player in it
        $id = (int)$db->value("SELECT `f`.`id` FROM `v4_firms` AS `f` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' ORDER BY EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` <> 0 WHERE `s`.`firm` = `f`.`id`), `f`.`stars`, `f`.`id` LIMIT 1", [], 0);
        $db->transaction(function () use ($id): void {
            $f = firm_get($id, true);
            if ($f !== null && $f['state'] === 'open' && empty($f['st']['down'])) {
                resident_firm_down($f, ', and leaving the trade to others');
                firm_save($f);
            }
        });
    }
}

/* ---- opening and closing ---- */

/** A name for one, that nobody trades under yet: the owner's own, and what it does. At most 30 letters with the mark. */
function resident_firm_name(string $kind, string $owner): string
{
    global $db;
    $last = (string)substr((string)strrchr(' ' . resident_plain($owner), ' '), 1);
    $names = [];
    foreach (MCC_RESIDENT_FIRM_NAMES[$kind] as $word) {
        array_push($names, "{$last}'s {$word} (residents)", "{$last} {$word} (residents)");
    }
    shuffle($names);
    foreach ($names as $name) {
        if (strlen($name) <= 30 && $db->value("SELECT 1 FROM `v4_firms` WHERE `name` = ? AND `state` <> 'closed' LIMIT 1", [$name]) === null) {
            return $name;
        }
    }
    return '';
}

/** Somebody opens a company: in a trade there are fewest of, with money made for it that the opening uses up. Returns its number, or 0. Outside a transaction. */
function resident_firm_open(string $kind = ''): int
{
    global $db;
    firm_world();                                                        // today's prices are made now, if nobody has made them: never inside a transaction
    if ($kind === '') {
        $n = array_column($db->all("SELECT `kind`, SUM(`npc`) AS `npc`, SUM(`npc` = 0) AS `players` FROM `v4_firms` WHERE `state` <> 'closed' GROUP BY `kind`"), null, 'kind');
        $may = [];
        foreach (MCC_RESIDENT_FIRM_NAMES as $k => $_) {
            $have = (int)($n[$k]['npc'] ?? 0);
            if ($have < MCC_RESIDENT_FIRM_KIND - (int)($n[$k]['players'] ?? 0)) {
                $may[$have][] = $k;
            }
        }
        if (!$may) {
            return 0;
        }
        ksort($may);
        $few = array_slice(reset($may), 0, 3);                           // the smaller trades first: those are the ones newcomers can use
        $kind = $few[random_int(0, count($few) - 1)];
    }
    $k = MCC_FIRMS[$kind];
    $u = $db->row('SELECT `u`.* FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`level` BETWEEN ? AND ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`location` > 0
        AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `u`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` WHERE `s`.`userid` = `u`.`userid`) AND NOT EXISTS (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangPRESIDENT` = `u`.`userid`)
        ORDER BY `u`.`level` > ?, RAND() LIMIT 1', [$k['level'], 100, $k['level'] + 25]);
    $name = $u === null ? '' : resident_firm_name($kind, (string)$u['username']);
    if ($name === '') {
        return 0;
    }
    $id = (int)$u['userid'];
    $firm = 0;
    $db->attempt(function () use ($db, $id, $u, $kind, $k, $name, &$firm): bool {
        $firm = 0;
        $r = resident_as($u, fn (): array|string => wallet_give($id, 'money', $k['price']) ? firm_open($id, $kind, resident_plain($name)) : '');
        if (!is_array($r)) {
            return false;
        }
        $firm = (int)$r['id'];
        $db->exec('UPDATE `v4_firms` SET `npc` = 1, `name` = ? WHERE `id` = ?', [$name, $firm]);
        $f = firm_get($firm, true);
        $f['st']['slack'] = random_int(1, 3) === 1 ? 1 : 0;
        $f['st']['look'] = firm_today();
        resident_firm_run($f);
        resident_firm_crew($f);
        resident_firm_card($f);
        firm_save($f);
        resident_book('opened');
        resident_did($id, 'firm');
        resident_news('firm', $id, 'opened ' . resident_plain($name) . ', a ' . strtolower($k['name']) . ', and is looking for people', $f['city'], 2);
        return true;
    });
    return $firm;
}

/** Give notice: the doors close in a few days. $why follows the name of the company in the story. The company is locked; the caller saves it. */
function resident_firm_down(array &$f, string $why): void
{
    $f['st']['down'] = firm_today() + MCC_RESIDENT_FIRM_DOWN;
    $f['hiring'] = '';
    $on = firm_date($f['st']['down'], 'l');
    firm_note($f['id'], ["The doors close for good on {$on}."]);
    foreach (resident_firm_people($f['id']) as $s) {
        if ((int)$s['user_level'] !== 0) {
            event_add((int)$s['userid'], e($f['name']) . " closes for good on {$on}. You are paid to the last hour. <a href='firms.php'>See who else is hiring</a>");
        }
    }
    resident_news('firm', (int)$f['owner'], 'is closing ' . resident_plain($f['name']) . $why, $f['city'], 2);
}

/**
 * Close one for good. Everybody is paid to the hour, out of what the place fetches if the till is short, and what is left of the money goes with it.
 * Asks for no prices, so it can be done inside a transaction (a resident who leaves the city).
 */
function resident_firm_shut(int $id): void
{
    global $db;
    $db->transaction(function () use ($db, $id): void {
        $f = firm_get($id, true);
        if ($f === null || !$f['npc'] || $f['state'] === 'closed') {
            return;
        }
        foreach ($db->all('SELECT `userid` FROM `v4_firm_asks` WHERE `firm` = ? ORDER BY `userid`', [$id]) as $a) {
            event_add((int)$a['userid'], e($f['name']) . " has closed down, so there is no post there. <a href='firms.php'>See who else is hiring</a>");
        }
        $f['till'] += intdiv(firm_worth($f) * MCC_FIRM_CLOSE_PERCENT, 100);
        firm_clear_out($f, "{$f['name']} has closed down");
        firm_pay_owed($f);
        firm_book($id, ['drawn' => $f['till']]);
        firm_note($id, ['The doors closed for the last time.']);
        $f = ['till' => 0, 'state' => 'closed', 'owner' => null, 'hiring' => ''] + $f;
        $f['st']['stock'] = [];
        firm_save($f);
        resident_book('closed');
    });
}

/** Why it should close now, as the end of a sentence, or ''. $days: how long it has been open. $weeks: how it stood at the end of the last two, latest first. $players: whether any work there. */
function resident_firm_fails(array $f, int $days, array $weeks, bool $players): string
{
    if ($days < MCC_RESIDENT_FIRM_OLD[0]) {
        return '';
    }
    if ((int)($f['st']['arrears'] ?? 0) > 3 * firm_gross($f) * MCC_FIRMS[$f['kind']]['fees']) {
        return ': the landlord has stopped knocking and started writing';
    }
    if (count($weeks) === 2 && max($weeks) <= MCC_RESIDENT_FIRM_LOW) {
        return ', which nobody could find a good word for';
    }
    return $days >= MCC_RESIDENT_FIRM_OLD[1] && !$players && random_int(1, MCC_RESIDENT_FIRM_OLD[1]) === 1 ? ', having done well enough out of it' : '';
}

/* ---- running one ---- */

/** The dials, as this owner likes them. */
function resident_firm_run(array &$f): void
{
    $slack = !empty($f['st']['slack']);
    firm_dials($f, $slack ? ['price' => 125, 'ads' => 0, 'upkeep' => 0, 'train' => 0, 'cover' => 0] : ['price' => random_int(96, 104), 'ads' => random_int(0, 1), 'upkeep' => 1, 'train' => random_int(0, 1), 'cover' => 1], true);
    if (!$slack && isset($f['st']['roster'])) {
        $f['st']['roster'] = $f['kind'] === 'cart' ? 'ssddtpp' : 'bbbssnb';
    }
}

/** What this owner leaves in the till: $wages is a day of them. */
function resident_firm_float(array $f, int $wages): int
{
    return (int)(firm_gross($f) * (empty($f['st']['slack']) ? 8 : 0.1)) + 4 * $wages + 3 * max(array_column(MCC_FIRMS[$f['kind']]['posts'], 4));
}

/** The owner's morning: the dials, whoever is waiting for an answer, repairs, and the till. The company is locked. */
function resident_firm_tend(array &$f): void
{
    global $db;
    $slack = !empty($f['st']['slack']);
    $owner = (int)$f['owner'];
    $f['tended'] = firm_today();
    resident_firm_run($f);
    if (($key = $f['st']['event']['key'] ?? '') !== '' && isset(MCC_FIRM_EVENTS[$key])) {
        firm_answer($f, $key, random_int(0, count(MCC_FIRM_EVENTS[$key]['picks']) - 1));
    }
    if (!$slack && $f['cond'] < 600) {
        firm_mend($f);
    }
    $keep = resident_firm_float($f, firm_reserve($f['id']));
    if ($f['till'] - $keep < firm_gross($f) / 4 || ($u = $db->row('SELECT * FROM `users` WHERE `userid` = ? FOR UPDATE', [$owner])) === null) {
        return;
    }
    resident_as($u, function () use (&$f, $keep, $owner, $u): void {
        $got = firm_draw($f, $owner, $f['till'] - $keep);
        if (is_array($got)) {
            resident_book('firms', $got['money']);
            resident_pay($owner, -max(0, (int)$u['money'] + $got['money'] - resident_pocket((int)$u['level'])), 'living');      // never more on them than anybody of their level has: they can be mugged
        }
    });
}

/** Everybody who works there. */
function resident_firm_people(int $firm): array
{
    global $db;
    return $db->all('SELECT `s`.*, `u`.`username`, `u`.`user_level`, `u`.`level` FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = ? ORDER BY `s`.`userid`', [$firm]);
}

/** Residents at the posts: one more, while they hold less than half of the places and there would still be one free; or one less, where a player could not get in for them. The company is locked. */
function resident_firm_crew(array &$f): void
{
    global $db;
    $staff = resident_firm_people($f['id']);
    $mine = array_filter($staff, fn (array $s): bool => (int)$s['user_level'] === 0);
    $places = firm_places($f['kind'], $f['size']);
    $held = array_count_values(array_column($staff, 'post'));
    if (count($staff) - count($mine) < MCC_RESIDENT_POSTS) {
        foreach ($mine as $s) {
            if (($held[$s['post']] ?? 0) >= $places[$s['post']]) {
                firm_part($f, $s);
                return;
            }
        }
    }
    $room = array_keys(array_filter($places, fn (int $n, string $post): bool => $n - ($held[$post] ?? 0) >= 2, ARRAY_FILTER_USE_BOTH));
    if (!$room || count($mine) >= intdiv(array_sum($places), 2)) {
        return;
    }
    $post = $room[random_int(0, count($room) - 1)];
    $who = (int)$db->value('SELECT `u`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`level` >= ? AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` WHERE `s`.`userid` = `u`.`userid`)
        AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = `u`.`userid`) ORDER BY `u`.`location` = ? DESC, RAND() LIMIT 1', [MCC_FIRMS[$f['kind']]['level'], $f['city']], 0);
    if ($who > 0) {
        $ask = ['firm' => $f['id'], 'userid' => $who, 'post' => $post, 'wage' => MCC_FIRMS[$f['kind']]['posts'][$post][4], 'side' => 'asks', 'at' => time()];
        firm_hire($f, ['id' => $db->insert('v4_firm_asks', $ask)] + $ask);
    }
}

/** The card in the window: there while a player who asked could get in. */
function resident_firm_card(array &$f): void
{
    $free = empty($f['st']['down']) && resident_firm_room($f, 0) && array_sum(resident_firm_free($f['kind'], $f['size'], array_column(array_filter(resident_firm_people($f['id']), fn (array $s): bool => (int)$s['user_level'] !== 0), 'post'))) > 0;
    $f['hiring'] = $free ? MCC_RESIDENT_FIRM_CARDS[$f['id'] % count(MCC_RESIDENT_FIRM_CARDS)] : '';
}

/** Whether the till has three days of wages in it, with one more like this. */
function resident_firm_room(array $f, int $wage): bool
{
    return $f['till'] >= 3 * (firm_reserve($f['id']) + $wage);
}

/** Places a player could have, by post, where players hold $posts already: residents give theirs up. */
function resident_firm_free(string $kind, int $size, array $posts): array
{
    $held = array_count_values($posts);
    $left = max(0, MCC_RESIDENT_POSTS - count($posts));
    $out = [];
    foreach (firm_places($kind, $size) as $post => $n) {
        $out[$post] = min($left, max(0, $n - ($held[$post] ?? 0)));
    }
    return $out;
}

/** What players could have in the companies that show a card: trade => [company => ['free' => altogether, 'posts' => post => places]]. One query. */
function resident_firm_places(string $kind = ''): array
{
    global $db;
    $f = $posts = $out = [];
    foreach ($db->all("SELECT `f`.`id`, `f`.`kind`, `f`.`size`, `f`.`hiring`, `s`.`post` FROM `v4_firms` AS `f` LEFT JOIN (`v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` <> 0) ON `s`.`firm` = `f`.`id` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open'" . ($kind !== '' ? ' AND `f`.`kind` = ?' : ''), $kind !== '' ? [$kind] : []) as $r) {
        $f[(int)$r['id']] = $r;
        $posts[(int)$r['id']][] = $r['post'];
    }
    foreach ($f as $id => $r) {
        $players = array_filter($posts[$id], fn (?string $p): bool => $p !== null);
        $free = resident_firm_free($r['kind'], (int)$r['size'], $players);
        $free = $r['hiring'] !== '' ? $free : array_fill_keys(array_keys($free), 0);
        $out[$r['kind']][$id] = ['free' => min(MCC_RESIDENT_POSTS - count($players), array_sum($free)), 'posts' => $free];
    }
    return $out;
}

/** Why a player cannot have this post, or null. For firm_ask(), which says it at once, and again when the owner answers. */
function resident_firm_full(array $f, string $post): ?string
{
    if (!empty($f['st']['down'])) {
        return 'They are closing down.';
    }
    $posts = array_column(array_filter(resident_firm_people($f['id']), fn (array $s): bool => (int)$s['user_level'] !== 0), 'post');
    if (count($posts) >= MCC_RESIDENT_POSTS) {
        return 'They have ' . MCC_RESIDENT_POSTS . ' players working for them, which is as many as they take.';
    }
    return resident_firm_free($f['kind'], $f['size'], $posts)[$post] < 1 ? 'Every place at that post is taken by a player.' : null;
}

/** The owner's round, once a day. */
function resident_firm_look(int $id): void
{
    global $db;
    $db->transaction(function () use ($db, $id): void {
        $f = firm_get($id, true);
        $today = firm_today();
        if ($f === null || !$f['npc'] || $f['state'] !== 'open') {
            return;
        }
        if (!empty($f['st']['down']) && $f['st']['down'] <= $today) {
            resident_firm_shut($id);
            return;
        }
        $f['st']['look'] = $today;
        $staff = resident_firm_people($id);
        foreach ($staff as $s) {                                         // somebody who has begun again from level 1 is paid as anybody there is
            $most = (int)$s['user_level'] !== 0 ? resident_post_wage($f['kind'], $s['post'], (int)$s['level']) : PHP_INT_MAX;
            if ((int)$s['wage'] > $most) {
                $db->exec('UPDATE `v4_firm_staff` SET `wage` = ? WHERE `userid` = ?', [$most, (int)$s['userid']]);
                event_add((int)$s['userid'], e($f['name']) . ' pays by level, and yours is not what it was. It is ' . money_formatter($most) . ' a day from now on.');
            }
        }
        if (empty($f['st']['down'])) {
            $weeks = array_map('intval', array_column($db->all('SELECT `stars` FROM `v4_firm_weeks` WHERE `firm` = ? ORDER BY `week` DESC LIMIT 2', [$id]), 'stars'));
            $why = resident_firm_fails($f, intdiv(time() - $f['opened'], 86400), $weeks, (bool)array_filter($staff, fn (array $s): bool => (int)$s['user_level'] !== 0));
            if ($why !== '') {
                resident_firm_down($f, $why);
            } else {
                if (empty($f['st']['slack']) || $today - $f['tended'] >= 5) {
                    resident_firm_tend($f);
                }
                resident_firm_crew($f);
                resident_firm_card($f);
            }
        }
        firm_save($f);
        if (resident_awake((int)$db->value('SELECT `starts` FROM `v4_residents` WHERE `userid` = ?', [$f['owner']], 0))) {
            resident_did((int)$f['owner'], 'firm');
        }
    });
}

/* ---- players who work there ---- */

/** Somebody has asked for a post: yes, or no and why. */
function resident_firm_answer(array $ask): void
{
    global $db;
    $db->transaction(function () use ($db, $ask): void {
        $f = firm_get((int)$ask['firm'], true);
        $a = $db->row("SELECT * FROM `v4_firm_asks` WHERE `id` = ? AND `side` = 'asks' FOR UPDATE", [(int)$ask['id']]);
        if ($f === null || $a === null) {
            return;
        }
        $id = (int)$a['userid'];
        $wage = (int)$a['wage'];
        $why = $f['state'] !== 'open' ? 'The doors are shut.' : (resident_firm_full($f, $a['post'])
            ?? ($wage > resident_post_wage($f['kind'], $a['post'], (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$id], 0)) ? 'They do not pay that much.' : null)
            ?? (resident_firm_room($f, $wage) ? null : 'There is not enough in the till to promise anybody a wage. Try again in a few days.')
            ?? (resident_firm_kin($id) ? 'Somebody who shares your computer or your address has a post with a resident already, and one between you is all there is.' : null));
        if ($why === null && firm_free($f, $a['post']) < 1) {            // a resident makes way
            foreach (resident_firm_people($f['id']) as $s) {
                if ((int)$s['user_level'] === 0 && $s['post'] === $a['post']) {
                    firm_part($f, $s);
                    break;
                }
            }
        }
        $yes = $why === null ? firm_take_on($f, (int)$f['owner'], (int)$a['id'], $wage) : $why;
        if (is_string($yes)) {
            firm_ask_drop((int)$a['id'], 0, $f['id']);
            event_add($id, e($f['name']) . " said no to you. {$yes} <a href='firms.php'>See who else is hiring</a>");
        } else {
            resident_firm_crew($f);
            resident_book('hired');
        }
        resident_firm_card($f);
        firm_save($f);
    });
}

/** Whether another account of the same person has a post in any of the residents' companies. */
function resident_firm_kin(int $player): bool
{
    global $db;
    $there = array_map('intval', array_column($db->all('SELECT `s`.`userid` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` AND `f`.`npc` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `u`.`user_level` <> 0 AND `s`.`userid` <> ?', [$player]), 'userid'));
    foreach ($there ? array_keys(accounts_shared([$player, ...$there])) : [] as $pair) {
        if (in_array((string)$player, explode('-', $pair), true)) {
            return true;
        }
    }
    return false;
}

/** Somebody who has not been seen for two days makes way for somebody who will be. */
function resident_firm_let_go(int $firm, int $player): void
{
    global $db;
    $db->transaction(function () use ($db, $firm, $player): void {
        $f = firm_get($firm, true);
        $s = $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ? FOR UPDATE', [$player, $firm]);
        if ($f === null || $s === null) {
            return;
        }
        $paid = firm_part($f, $s);
        event_add($player, e($f['name']) . ' had not seen you for two days and has given up your post. You were paid ' . money_formatter($paid) . " for the last of it. <a href='firms.php?f={$firm}'>Ask again</a> if you want it back.");
        resident_firm_card($f);
        firm_save($f);
    });
}

/** Who is paid for the day that ended at $end: by the hour for those who started in it, so nobody is paid for one day by two companies. */
function resident_firm_hours(array $staff, int $end): array
{
    $out = [];
    foreach ($staff as $s) {
        if ((int)$s['since'] < $end) {
            $s['wage'] = max(1, (int)((int)$s['wage'] * min(86400, $end - (int)$s['since']) / 86400));
            $out[] = $s;
        }
    }
    return $out;
}

/** Keep account of what players were paid for a day. In the transaction that closes it. */
function resident_firm_paid(array $paid): void
{
    if (array_sum($paid) > 0) {
        resident_book('posts', (int)array_sum($paid), count($paid));
    }
}

/** A resident leaves the city: out of their post, and out of business. */
function resident_firms_depart(int $id): void
{
    global $db;
    $firm = (int)$db->value('SELECT `firm` FROM `v4_firm_staff` WHERE `userid` = ?', [$id], 0);
    $f = $firm > 0 ? firm_get($firm, true) : null;
    if ($f !== null) {
        firm_part($f, $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ?', [$id]));
        firm_save($f);
    }
    $db->exec('DELETE FROM `v4_firm_owed` WHERE `userid` = ?', [$id]);
    foreach ($db->all('SELECT `id` FROM `v4_firms` WHERE `owner` = ? AND `npc` = 1', [$id]) as $f) {
        resident_firm_shut((int)$f['id']);
    }
}

/* ---- what is shown ---- */

/** The form for a post in one of them, on its page: there is nothing to haggle over. '' when a player could not get in. $form as in firms.php. */
function resident_firm_ask_html(array $f, array $staff, int $level, Closure $form): string
{
    $free = $f['hiring'] === '' ? [] : array_filter(resident_firm_free($f['kind'], $f['size'], array_column(array_filter($staff, fn (array $s): bool => (int)$s['user_level'] !== 0), 'post')));
    if (!$free) {
        return "<p class='quiet'>" . (empty($f['st']['down']) ? 'They are not taking anybody on just now.' : 'They are closing for good on ' . firm_date($f['st']['down'], 'l') . '.') . '</p>';
    }
    $opts = [];
    foreach ($free as $post => $n) {
        $opts[] = [$post, MCC_FIRMS[$f['kind']]['posts'][$post][0] . ', ' . money_formatter(resident_post_wage($f['kind'], $post, $level)) . ' a day', false];
    }
    return '<h4>Ask for a post</h4>' . $form('<label>Post ' . fv_select('post', $opts, '', 'Post') . '</label><button>Ask</button>', ['do' => 'ask', 'n' => $f['id'], 'f' => $f['id'], 'x' => 0], 'inline')
        . "<p class='quiet'>You hear within half an hour, and are paid at midnight. Two days without a sign of you and they give the post to somebody else. It does not touch your city job.</p>";
}

/** Who else is there, for a player who works in one (firm_staff_page()). */
function resident_firm_crew_html(array $f, int $me): string
{
    $others = array_filter(resident_firm_people($f['id']), fn (array $s): bool => (int)$s['userid'] !== $me);
    $o = '<section><h4>Who is here</h4>';
    if ($others) {
        $o .= "<ul class='people'>";
        foreach ($others as $s) {
            $o .= '<li>' . art_face_img((int)$s['userid'], 48) . "<div><b><a href='viewuser.php?u={$s['userid']}'>" . e($s['username']) . '</a></b><small>' . MCC_FIRMS[$f['kind']]['posts'][$s['post']][0] . '</small></div></li>';
        }
        $o .= '</ul>';
    }
    return $o . '<p>' . ($others ? 'The other places are filled by' : 'You, the owner, and') . ' hired hands, who have never been asked what they are called.</p></section>';
}

/* ---- stalls ---- */

function resident_stalls_want(int $here): int
{
    return $here < 20 ? 0 : min(MCC_RESIDENT_STALLS, 1 + intdiv($here, 125));
}

/**
 * A turn at a stall of their own: open one, or put something on it, or take something off. Goods are bought and priced as resident_lists() does it: never under the ask,
 * so nothing bought here can be sold to another resident for more, and never under a player who is selling the thing, at the market or on a stall.
 */
function resident_stall(array $r, array $u): bool
{
    global $db;
    $id = (int)$u['userid'];
    $lines = $db->all('SELECT `id` FROM `v3_stall_stock` WHERE `userid` = ? ORDER BY `id`', [$id]);
    $has = $lines || $db->value('SELECT 1 FROM `v3_stalls` WHERE `userid` = ?', [$id]) !== null;
    if (!$has && ((int)$u['level'] < 10 || (int)$db->value('SELECT COUNT(*) FROM `v3_stalls` AS `s` INNER JOIN `v4_residents` AS `x` ON `x`.`userid` = `s`.`userid`') >= resident_stalls_want((int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1')))) {
        return false;
    }
    $db->exec('DELETE FROM `inventory` WHERE `inv_userid` = ?', [$id]);
    if ($lines && random_int(1, count($lines) >= MCC_RESIDENT_STALL_LINES ? 2 : 10) === 1) {
        $off = stall_remove($id, (int)$lines[random_int(0, count($lines) - 1)]['id']);
        $db->exec('DELETE FROM `inventory` WHERE `inv_userid` = ?', [$id]);          // nobody wanted it, and they carry nothing about
        return $off;
    }
    if (count($lines) >= MCC_RESIDENT_STALL_LINES) {
        return false;
    }
    $sold = "FROM `v3_stall_stock` AS `%1\$s` WHERE `%1\$s`.`item` = `p`.`item`";
    $p = $db->row("SELECT `p`.*, (SELECT IF(`i`.`itmbuyable` = 1, `i`.`itmbuyprice`, 0) FROM `items` AS `i` WHERE `i`.`itmid` = `p`.`item`) AS `new`,
        (SELECT MIN(`m`.`imPRICE`) FROM `itemmarket` AS `m` INNER JOIN `users` AS `x` ON `x`.`userid` = `m`.`imADDER` AND `x`.`user_level` <> 0 WHERE `m`.`imITEM` = `p`.`item` AND `m`.`imCURRENCY` = 'money') AS `player`,
        (SELECT MIN(`k`.`price`) " . sprintf($sold, 'k') . " AND `k`.`userid` NOT IN (SELECT `userid` FROM `v4_residents`)) AS `stall`
        FROM `v4_resident_prices` AS `p` WHERE `p`.`ask` > 0 AND `p`.`cost` BETWEEN ? AND ? AND (SELECT COUNT(*) FROM `itemmarket` AS `n` WHERE `n`.`imITEM` = `p`.`item`) + (SELECT COUNT(*) " . sprintf($sold, 'q') . ') < 2 AND NOT EXISTS (SELECT 1 ' . sprintf($sold, 'o') . ' AND `o`.`userid` = ?) ORDER BY RAND() LIMIT 1', [intdiv((int)$u['money'], 400), intdiv((int)$u['money'], 2), $id]);
    if ($p === null) {
        return false;
    }
    $most = (int)$p['new'] > (int)$p['ask'] ? (int)$p['new'] : (int)((int)$p['ask'] * 1.1);
    $price = max(random_int((int)$p['ask'], max((int)$p['ask'], $most)), (int)$p['player'], (int)$p['stall']);
    $qty = max(1, min(random_int(1, 4), intdiv((int)$u['money'], 2 * max(1, (int)$p['cost']))));
    return $db->attempt(function () use ($db, $id, $r, $u, $has, $p, $qty, $price): bool {
        players_lock($id);
        if (!$has) {
            // stall_open() keeps the residents' mark out of names, so not through there. No fee: it would be made and gone in the same moment
            $words = MCC_RESIDENT_STALL_NAMES[$r['trade']] ?? ['Odds and Ends'];
            $name = explode(' ', (string)$u['username'])[0] . "'s " . $words[random_int(0, count($words) - 1)] . ' ' . MCC_RESIDENT_MARK;
            if ($db->exec('INSERT IGNORE INTO `v3_stalls` (`userid`, `name`, `opened`) VALUES (?, ?, ?)', [$id, $name, time()]) !== 1) {
                return false;
            }
        }
        if (!resident_pay($id, -$qty * (int)$p['cost'], 'stock')) {
            return false;
        }
        item_add($id, (int)$p['item'], $qty);
        $inv = (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ? ORDER BY `inv_id` LIMIT 1', [$id, (int)$p['item']], 0);
        resident_book('stall', 0, $qty);
        return stall_add($id, $inv, $qty, $price) === null;
    });
}
