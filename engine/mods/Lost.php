<?php
declare(strict_types=1);

/**
 * LMCodes: what other people leave in the tunnels. Lost bags, with a name on them, and chalk on the walls.
 *
 * When the tunnels beat you, the bag stays where you fell for a few days. The water leaves one thing in it: a relic if
 * there was one, else the money. Somebody else on about that level, under the same city, may come across it. They
 * carry it out, or fall and leave it for the next one. At the grating they decide: keep it, and the one who lost it
 * hears who did; or hand it back, for a share and the credit.
 *
 * It cannot be used to pass things between two accounts, and it pays nothing extra:
 *  - A lost bag only ever takes the place of an ordinary find. Money in it replaces the same amount of scrap, dollar
 *    for dollar, out of the scrap that lay there for the finder's own level. A relic replaces a relic of the same grade.
 *    So a finder comes up with exactly what they would have had without it, whoever lost it and whatever they lost.
 *  - Who finds it is chance: whether a way has room for one is settled with the way, and the bag is drawn from all
 *    that lie there. Never one lost by somebody who shares an address, a mailbox, a device or a household with you
 *    (nw_strangers()), and one a day.
 *  - Handing one back is the finder's own find given away. The museum adds half the desk's price for a relic (the
 *    finder has then given up twice that), and that is all the new money there is here: at most one bag a day.
 *
 * When no player's bag is there, now and then there is one a resident dropped. Its contents are the same ordinary find.
 */
const MCC_LOST_DAYS = 4;                   // a bag lies there this long
const MCC_LOST_A_DAY = 1;                  // bags one player can come across in a day
const MCC_LOST_REACH = 2;                  // levels up or down from where it fell
const MCC_LOST_SHARE = 3;                  // whoever hands money back is given one part in this many
const MCC_LOST_TRIES = 4;                  // bags looked at before giving up on finding a stranger's
const MCC_CHALK_DAYS = 7;
const MCC_CHALK_SHOWN = 3;
/** mark => what it says. Picked from here and never typed. */
const MCC_CHALK = [
    'back' => 'I turned back here', 'worth' => 'Worth the climb', 'listen' => 'Stop and listen', 'oil' => 'Count your oil', 'fell' => 'This is where it got me',
    'good' => 'Something good was here', 'deeper' => 'Keep going', 'hello' => 'You are not the first',
];
const MCC_LOST_FOUND = ['A bag, hung on a nail by its strap. Somebody meant to come back for it.', 'You kick something soft. It is a bag, and it has been waiting.', 'A bag, wedged where the water left it, with a name inked inside the flap.',
    'Somebody went out of here without their bag, and by the marks on the floor they did not walk.', 'A bag under a fallen plank. You know the sort. You are carrying one.', 'The lamp picks out a buckle, then a strap, then a name.',
    'A rat is sitting on a bag. It gives up the bag, not the opinion.'];
const MCC_LOST_KEPT = ['The man at the grating saw the name on it and said nothing, to them.', 'It went up the ladder and round the corner, quite quickly.', 'They were asked whose it was. They said, a friend&#039;s.', 'They have cut your name out of the flap.'];
const MCC_LOST_THANKED = ['says thank you, and means it.', 'owes you one, and has said so out loud.', 'has told people about it. Good things.', 'would like to stand you a drink.'];
const MCC_LOST_LOCAL = ['They count it twice, look at you, and count it once more for the pleasure of it.', 'They had told everybody it was stolen. Now they have to tell everybody it was not.', 'They shake your hand for slightly too long.', 'They say there are not many like you. They say it as if checking.'];

/** The bag stays below: one thing of what was in it, under its owner's name. Returns ['money', 'relic'], or null for an empty bag. Inside the caller's transaction. */
function lost_fall(array $r): ?array
{
    global $db;
    lost_drop($r);
    $relics = array_values(array_filter($r['bag']['relics'], fn ($k): bool => isset(MCC_RELICS[$k])));
    $left = ['money' => $relics ? 0 : (int)$r['bag']['money'], 'relic' => $relics ? (string)$relics[random_int(0, count($relics) - 1)] : ''];
    if ($left['money'] < 1 && $left['relic'] === '') {
        return null;
    }
    $db->insert('v4_under_bags', $left + ['owner' => (int)$r['userid'], 'city' => (int)$r['city'], 'depth' => (int)$r['depth'], 'state' => 'lying', 'at' => time()]);
    return $left;
}

/** Whatever lost bag this trip was carrying goes back to lying where its finder is now. */
function lost_drop(array $r): void
{
    global $db;
    if (!empty($r['bag']['lost'])) {
        $db->exec("UPDATE `v4_under_bags` SET `state` = 'lying', `finder` = 0, `cut` = 0, `depth` = ? WHERE `id` = ? AND `finder` = ? AND `state` = 'carried'", [(int)$r['depth'], (int)$r['bag']['lost']['id'], (int)$r['userid']]);
    }
}

/**
 * Is there a lost bag where this find was? $find and $what are what lies there anyway; $who is 1 for players' bags only,
 * 2 for a resident's too. Returns ['id', 'owner', 'name', 'money', 'relic', 'rest' => scrap still lying round it], or
 * null. Inside the caller's transaction, which holds the finder's row of v4_under.
 */
function lost_meet(array $r, string $find, int|string $what, int $who): ?array
{
    global $db;
    $userid = (int)$r['userid'];
    if ($who < 1 || !empty($r['bag']['lost']) || $r['depth'] >= MCC_UNDER_BOTTOM || !in_array($find, ['scrap', 'relic'], true) || perk_used_today($userid, 'lost_bag') >= MCC_LOST_A_DAY) {
        return null;
    }
    $same = $find === 'relic' ? array_keys(array_filter(MCC_RELICS, fn (array $k): bool => $k[1] === MCC_RELICS[$what][1])) : [''];
    $lie = $db->all("SELECT `b`.`id`, `b`.`owner`, `b`.`money`, `b`.`relic`, `u`.`username` FROM `v4_under_bags` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`owner`
        WHERE `b`.`city` = ? AND `b`.`state` = 'lying' AND `b`.`at` > ? AND `b`.`depth` BETWEEN ? AND ? AND `b`.`owner` <> ? AND `b`.`relic` IN (" . implode(', ', array_fill(0, count($same), '?')) . ') ORDER BY `b`.`id` DESC LIMIT 40',
        array_merge([$r['city'], time() - MCC_LOST_DAYS * 86400, $r['depth'] - MCC_LOST_REACH, $r['depth'] + MCC_LOST_REACH, $userid], $same));
    for ($try = 0; $lie && $try < MCC_LOST_TRIES; $try++) {
        [$b] = array_splice($lie, random_int(0, count($lie) - 1), 1);
        if (!nw_strangers($userid, (int)$b['owner'])) {
            continue;
        }
        $cut = $find === 'scrap' ? min((int)$b['money'], (int)$what) : 0;
        if ($db->exec("UPDATE `v4_under_bags` SET `state` = 'carried', `finder` = ?, `cut` = ? WHERE `id` = ? AND `state` = 'lying'", [$userid, $cut, $b['id']]) === 1) {
            perk_use($userid, 'lost_bag', MCC_LOST_A_DAY);
            return ['id' => (int)$b['id'], 'owner' => (int)$b['owner'], 'name' => $b['username'], 'money' => $cut, 'relic' => $b['relic'], 'rest' => $find === 'scrap' ? (int)$what - $cut : 0];
        }
    }
    $local = $who === 2 ? lost_local() : null;
    if ($local === null) {
        return null;
    }
    $cut = $find === 'scrap' ? (int)ceil((int)$what * random_int(40, 90) / 100) : 0;
    $relic = $find === 'relic' ? (string)$what : '';
    $id = $db->insert('v4_under_bags', ['owner' => (int)$local['userid'], 'city' => $r['city'], 'depth' => $r['depth'], 'money' => $cut, 'relic' => $relic, 'cut' => $cut, 'state' => 'carried', 'finder' => $userid, 'at' => time()]);
    perk_use($userid, 'lost_bag', MCC_LOST_A_DAY);
    return ['id' => $id, 'owner' => (int)$local['userid'], 'name' => $local['username'], 'money' => $cut, 'relic' => $relic, 'rest' => $find === 'scrap' ? (int)$what - $cut : 0];
}

/** One of the residents: ['userid', 'username'], or null when the city has none. The same $pick gives the same one. */
function lost_local(?int $pick = null): ?array
{
    global $db;
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1', [], 0);
    return $n === 0 ? null : $db->row('SELECT `r`.`userid`, `u`.`username` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 ORDER BY `r`.`userid` LIMIT 1 OFFSET ' . ($pick === null ? random_int(0, $n - 1) : $pick % $n));
}

/** The trip is over and the finder walked out with it: now they have to decide. Inside the caller's transaction. */
function lost_out(array $r): void
{
    global $db;
    if (!empty($r['bag']['lost'])) {
        $db->exec("UPDATE `v4_under_bags` SET `state` = 'held' WHERE `id` = ? AND `finder` = ? AND `state` = 'carried'", [(int)$r['bag']['lost']['id'], (int)$r['userid']]);
    }
}

/** The bag a player has carried out and not decided on, or null. */
function lost_held(int $userid): ?array
{
    global $db;
    return $db->row("SELECT `b`.*, `u`.`username`, `u`.`user_level` FROM `v4_under_bags` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`owner` WHERE `b`.`finder` = ? AND `b`.`state` = 'held' ORDER BY `b`.`id` LIMIT 1", [$userid]);
}

/** What whoever hands a bag back is given: a part of the money, or half what the desk would pay for the relic. */
function lost_share(array $bag): int
{
    return $bag['relic'] !== '' ? intdiv(MCC_MUSEUM_PRICES[MCC_RELICS[$bag['relic']][1]], 2) : intdiv((int)$bag['cut'], MCC_LOST_SHARE);
}

/** Keep the bag you carried out, or hand it back. Returns ['did' => 'keep' or 'back', 'money', 'relic', 'bag'], or why not. */
function lost_answer(int $userid, int $id, bool $back): array|string
{
    global $db;
    $out = 'You have no such bag.';
    $ok = $db->attempt(function () use ($db, $userid, $id, $back, &$out): bool {
        $out = 'You have no such bag.';
        $b = $db->row("SELECT * FROM `v4_under_bags` WHERE `id` = ? AND `finder` = ? AND `state` = 'held'", [$id, $userid]);
        if ($b === null) {
            return false;
        }
        $owner = (int)$b['owner'];
        // both are held in the same order every time, as at the museum's desk
        $here = $db->all('SELECT `userid` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$userid, $owner]);
        if ($back && count($here) !== 2) {
            $out = 'There is nobody of that name in town any more. It is yours.';
            return false;
        }
        if ($db->exec("UPDATE `v4_under_bags` SET `state` = ?, `ended` = ? WHERE `id` = ? AND `finder` = ? AND `state` = 'held'", [$back ? 'back' : 'kept', time(), $id, $userid]) !== 1) {
            return false;
        }
        $share = $back ? lost_share($b) : (int)$b['cut'];
        if (!wallet_give($userid, 'money', $share)) {
            return false;
        }
        if ($back) {
            $b['relic'] !== '' ? relic_give($owner, $b['relic']) : wallet_give($owner, 'money', (int)$b['cut'] - $share);
        } elseif ($b['relic'] !== '') {
            relic_give($userid, $b['relic']);
        }
        $out = ['did' => $back ? 'back' : 'keep', 'money' => $share, 'relic' => $back ? '' : $b['relic'], 'bag' => $b];
        return true;
    });
    if (!$ok || !is_array($out)) {
        return is_string($out) ? $out : 'You have no such bag.';
    }
    if ($out['bag']['relic'] !== '') {
        progress_add($userid, 'relics', 1);                  // it came up from the tunnels on your back, whoever has it now
    }
    $owner = (int)$out['bag']['owner'];
    $local = resident_named((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$owner], ''))
        || $db->value('SELECT 1 FROM `v4_residents` WHERE `userid` = ?', [$owner]) !== null;
    $out['local'] = $local;
    if ($back) {
        living_deed($userid, 'returned');
    }
    if (!$local) {
        $where = city_name((int)$out['bag']['city']);
        $held = $out['bag']['relic'] !== '' ? relic_name($out['bag']['relic']) : money_formatter((int)$out['bag']['cut'] - ($back ? $out['money'] : 0));
        event_add($owner, $back ? museum_who($userid) . ' found the bag you lost under ' . e($where) . " and handed it in: {$held}. <a href='under.php#lost'>Say thank you</a>"
            : museum_who($userid) . ' found the bag you lost under ' . e($where) . " and kept it, with {$held} in it. " . MCC_LOST_KEPT[random_int(0, count(MCC_LOST_KEPT) - 1)]);
        if ($back) {
            wire_post('event', $userid, 'found somebody else\'s bag under the city, and gave it back');
        }
    }
    return $out;
}

/** Thank whoever brought your bag back. Once for each bag. */
function lost_thank(int $userid, int $id): bool
{
    global $db;
    if ($db->exec("UPDATE `v4_under_bags` SET `thanked` = 1 WHERE `id` = ? AND `owner` = ? AND `state` = 'back' AND `thanked` = 0", [$id, $userid]) !== 1) {
        return false;
    }
    event_add((int)$db->value('SELECT `finder` FROM `v4_under_bags` WHERE `id` = ?', [$id]), museum_who($userid) . ' ' . MCC_LOST_THANKED[random_int(0, count(MCC_LOST_THANKED) - 1)] . ' You gave them their bag back.');
    return true;
}

/** ['here' => bags lying under this city that are not yours, 'mine' => your own of the last fortnight, 'back' => how many you have handed in] */
function lost_book(int $userid, int $city): array
{
    global $db;
    $now = time();
    return ['here' => (int)$db->value("SELECT COUNT(*) FROM `v4_under_bags` WHERE `city` = ? AND `state` = 'lying' AND `at` > ? AND `owner` <> ?", [$city, $now - MCC_LOST_DAYS * 86400, $userid], 0),
        'mine' => $db->all('SELECT `b`.*, `u`.`username` FROM `v4_under_bags` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`finder` WHERE `b`.`owner` = ? AND `b`.`at` > ? ORDER BY `b`.`at` DESC, `b`.`id` DESC LIMIT 5', [$userid, $now - 14 * 86400]),
        'back' => (int)$db->value("SELECT COUNT(*) FROM `v4_under_bags` WHERE `finder` = ? AND `state` = 'back'", [$userid], 0)];
}

/* ---- chalk ---- */

/** Leave a mark on the wall of the level you are on. One for each city: a new one is written with the last of the old chalk. */
function chalk_write(int $userid, int $step, string $mark): array|string
{
    global $db;
    if (!isset(MCC_CHALK[$mark])) {
        return 'You cannot think how to spell it.';
    }
    return under_act($userid, $step, function (array &$r) use ($db, $userid, $mark): array|string {
        if ($r['depth'] < 1) {
            return 'Everybody can see this wall already. Go down a level first.';
        }
        $db->run('INSERT INTO `v4_under_chalk` (`userid`, `city`, `depth`, `mark`, `at`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `depth` = ?, `mark` = ?, `at` = ?',
            [$userid, $r['city'], $r['depth'], $mark, time(), $r['depth'], $mark, time()]);
        return ['did' => 'chalk', 'mark' => $mark];
    });
}

/** What is on the wall: [['mark', 'userid', 'username', 'at'], ...], the newest first. An empty wall sometimes has a resident's. */
function chalk_read(int $city, int $depth): array
{
    global $db;
    $rows = $depth < 1 ? [] : $db->all('SELECT `c`.`mark`, `c`.`userid`, `u`.`username`, `c`.`at` FROM `v4_under_chalk` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`city` = ? AND `c`.`depth` = ? AND `c`.`at` > ? ORDER BY `c`.`at` DESC, `c`.`userid` LIMIT ' . MCC_CHALK_SHOWN,
        [$city, $depth, time() - MCC_CHALK_DAYS * 86400]);
    $rows = array_values(array_filter($rows, fn (array $c): bool => isset(MCC_CHALK[$c['mark']])));
    $odd = crc32("chalk|{$city}|{$depth}|" . intdiv(living_day(), 3));
    if (!$rows && $depth > 0 && $odd % 5 < 2 && ($who = lost_local($odd >> 8)) !== null) {
        $rows[] = ['mark' => array_keys(MCC_CHALK)[($odd >> 4) % count(MCC_CHALK)], 'userid' => $who['userid'], 'username' => $who['username'], 'at' => 0];
    }
    return $rows;
}
