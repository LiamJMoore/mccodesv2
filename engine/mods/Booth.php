<?php
declare(strict_types=1);

/**
 * LMCodes: the photo booth behind the tailor's, the pictures on people's walls at home, and the Society Page.
 *
 * Somebody pays, picks a place to stand and asks friends in by name (anybody in their contacts, gang or house). Those asked say
 * yes or no themselves: nobody is ever in a picture they did not step into. When it is taken, everybody in it is kept as they
 * looked that minute, bruises and all, and each has a print to hang at home. Alone, the Outfit's crew will stand in.
 *
 * The Society Page has a subject each week. Dress for it and send a picture in, once. The editor gives up to five stars for what
 * is worn, by rules that are printed on the page; from MCC_SOCIETY_PRINTED it is printed and a pin comes in the post. Readers may nod at one.
 * There is no money in it.
 */
const MCC_BOOTH_PRICE = [250, 25];          // this, and this much more a level
const MCC_BOOTH_PEOPLE = 6;                 // in one picture
const MCC_BOOTH_ASK = 5;                    // asked at once
const MCC_BOOTH_DAY = 6;                    // pictures one person may start in 24 hours
const MCC_BOOTH_WAIT = 86400;               // seconds the booth is held for people to step in
const MCC_BOOTH_WALL = 4;                   // prints on a wall
const MCC_BOOTH_ALBUM = 40;                 // prints kept; the oldest not on the wall go first
const MCC_BOOTH_PRINTS = ['colour' => 'Colour', 'sepia' => 'Sepia', 'silver' => 'Black and white'];
const MCC_SOCIETY_PRINTED = 4;              // stars
/**
 * The weeks' subjects: name, what the editor says, and five things worth a star each, as [how it is put, slot or '', test].
 * A test is 'air:smart' (a piece of that kind), 'any' (something in that slot), 'none', or styles divided by |.
 */
const MCC_SOCIETY = [
    'opera' => ['A night at the opera', 'The singing is optional. The coat is not.', [['Evening clothes', 'coat', 'dinner|gown|cape|fur'], ['Something round the neck', 'neck', 'any'], ['Good shoes', 'shoes', 'oxford|heels|spats'], ['Something in the hand', 'hand', 'any'], ['Something on the lapel or in the ears', 'lapel+ears', 'any']]],
    'docks' => ['The early shift', 'Six in the morning, by the cranes. Nobody has shaved.', [['A working coat', 'coat', 'work|pea|boiler|leather|roll|braces'], ['A cap', 'hat', 'cap|baker|watch|peak'], ['Boots', 'shoes', 'boots|tall'], ['Nothing on the lapel', 'lapel', 'none'], ['Something in the mouth', 'mouth', 'any']]],
    'races' => ['A day at the races', 'Half of the page is hats. So should you be.', [['A hat with a brim', 'hat', 'picture|boater|fedora|trilby|homburg|cloche|porkpie'], ['A suit or a dress', 'coat', 'suit|double|check|dress|dots|fitted'], ['A flower', 'lapel', 'flower'], ['Something in the hand', 'hand', 'any'], ['Something at the neck', 'neck', 'any']]],
    'funeral' => ['A quiet funeral', 'Nobody knew the deceased. Everybody came.', [['A long coat', 'coat', 'over|trench|band|cape'], ['A hat', 'hat', 'any'], ['Nothing on the lapel', 'lapel', 'none'], ['Nothing in the ears', 'ears', 'none'], ['An umbrella, a book or gloves', 'hand', 'umbrella|book|gloves']]],
    'nobody' => ['Nobody in particular', 'The editor would like a page of people nobody could describe.', [['Something forgettable', '', 'air:quiet'], ['No jewellery', 'neck+ears', 'none'], ['A hat that hides something', 'hat', 'fedora|cap|trilby|watch|bowler'], ['A plain coat', 'coat', 'trench|over|suit|cardigan|roll'], ['A newspaper, or empty hands', 'hand', 'paper|none']]],
    'winter' => ['The coldest night', 'It has been snowing since the first edition.', [['Something warm', 'coat', 'fur|over|pea|roll'], ['A hat', 'hat', 'any'], ['A scarf', 'neck', 'scarf'], ['Boots', 'shoes', 'boots|tall'], ['Something in the hand', 'hand', 'any']]],
    'money' => ['New money', 'Tell us what it cost without being asked.', [['Something flash', '', 'air:flash'], ['A gold chain, or pearls', 'neck', 'chain|pearls'], ['Spats or heels', 'shoes', 'spats|heels'], ['A fur, a gown or a double-breasted suit', 'coat', 'fur|gown|double'], ['A cigar or a holder', 'mouth', 'cigar|holder']]],
    'office' => ['Monday, nine o\'clock', 'The lift is full and nobody is speaking.', [['Office clothes', 'coat', 'suit|fitted|blouse|double|cardigan|vest'], ['Something respectable', '', 'air:smart'], ['A case, an umbrella or a newspaper', 'hand', 'case|umbrella|paper'], ['Sensible shoes', 'shoes', 'oxford|heels'], ['Nothing in the mouth', 'mouth', 'none']]],
];

// ---- the booth

function booth_price(int $level): int
{
    return MCC_BOOTH_PRICE[0] + MCC_BOOTH_PRICE[1] * max(1, $level);
}

/** The picture this player is setting up, or null. */
function booth_open_one(int $userid): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_photos` WHERE `maker` = ? AND `taken` = 0 AND `at` > ? ORDER BY `id` DESC LIMIT 1', [$userid, time() - MCC_BOOTH_WAIT]);
}

/**
 * Pay and hold the booth. $names are usernames typed by the player; $crew are ids of people of their Outfit.
 * ['why'], or ['id', 'price', 'asked' => names, 'not' => names that could not be asked].
 */
function booth_open(int $userid, string $place, string $print, string $caption, array $names, array $crew): array
{
    global $db;
    if (!isset(MCC_PLACES[$place], MCC_BOOTH_PRINTS[$print])) {
        return ['why' => 'The booth does not do that one.'];
    }
    $caption = text_clean((string)preg_replace('/\s+/', ' ', $caption));
    if (text_length($caption) > 60) {
        return ['why' => 'Sixty letters is what fits under a print.'];
    }
    $names = array_values(array_unique(array_filter(array_map(fn ($n): string => trim((string)$n), $names), fn (string $n): bool => $n !== '')));
    if (count($names) > MCC_BOOTH_ASK) {
        return ['why' => 'Five friends at most. It is a small booth.'];
    }
    $found = $names ? $db->all('SELECT `userid`, `username` FROM `users` WHERE `user_level` > 0 AND `userid` <> ? AND `username` IN (' . implode(', ', array_fill(0, count($names), '?')) . ')', [$userid, ...$names]) : [];
    if (count($found) < count($names)) {
        $have = array_map('strtolower', array_column($found, 'username'));
        $miss = array_filter($names, fn (string $n): bool => !in_array(strtolower($n), $have, true));
        return ['why' => 'Nobody here is called ' . e((string)reset($miss)) . '.'];
    }
    $ask = array_values(array_filter($found, fn (array $f): bool => !talk_ignores((int)$f['userid'], $userid)));
    $mine = $crew ? array_column(outfit_members($userid), null, 'id') : [];
    $along = [];
    foreach (array_slice(array_unique(array_map('intval', $crew)), 0, MCC_BOOTH_PEOPLE - 1) as $c) {
        if (isset($mine[$c])) {
            $along[] = (int)$mine[$c]['face'];                              // the number their portrait is drawn from
        }
    }
    $along = array_slice($along, 0, max(0, MCC_BOOTH_PEOPLE - 1 - count($ask)));
    $out = $db->transaction(function () use ($db, $userid, $place, $print, $caption, $ask, $along): array {
        [$me] = look_lock($userid);
        $now = time();
        if (booth_open_one($userid) !== null) {
            return ['why' => 'You have the booth already. Take that one first, or let it go.'];
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_photos` WHERE `maker` = ? AND `at` > ?', [$userid, $now - 86400]) >= MCC_BOOTH_DAY) {
            return ['why' => 'You have had ' . MCC_BOOTH_DAY . ' today. The bulb needs a rest.'];
        }
        $price = booth_price((int)$me['level']);
        if (!wallet_take($userid, 'money', $price)) {
            return ['why' => 'The booth is ' . money_formatter($price) . ', and you do not have it on you.'];
        }
        $id = (int)$db->insert('v4_photos', ['maker' => $userid, 'place' => $place, 'print' => $print, 'caption' => $caption, 'along' => json_encode($along), 'people' => '', 'at' => $now]);
        $db->insert('v4_photo_people', ['photo' => $id, 'userid' => $userid, 'state' => 'in', 'at' => $now]);
        foreach ($ask as $a) {
            $db->insert('v4_photo_people', ['photo' => $id, 'userid' => (int)$a['userid'], 'state' => 'asked', 'at' => $now]);
        }
        return ['why' => '', 'id' => $id, 'price' => $price, 'name' => (string)$me['username'], 'asked' => array_column($ask, 'username')];
    });
    if ($out['why'] === '') {
        foreach ($ask as $a) {
            event_add((int)$a['userid'], "<a href='viewuser.php?u={$userid}'>" . e($out['name']) . "</a> is holding the photo booth and wants you in the picture. <a href='booth.php'>Step in, or do not</a>.");
        }
    }
    return $out;
}

/** Pictures this player has been asked into and not answered. */
function booth_asked(int $userid): array
{
    global $db;
    return $db->all("SELECT `f`.`id`, `f`.`maker`, `f`.`place`, `f`.`at`, `u`.`username` FROM `v4_photo_people` AS `p` INNER JOIN `v4_photos` AS `f` ON `f`.`id` = `p`.`photo` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`maker`
                     WHERE `p`.`userid` = ? AND `p`.`state` = 'asked' AND `f`.`taken` = 0 AND `f`.`at` > ? ORDER BY `f`.`id` DESC LIMIT 5", [$userid, time() - MCC_BOOTH_WAIT]);
}

/** Step into a picture, or say no. Null, or why not. */
function booth_answer(int $userid, int $photo, bool $yes): ?string
{
    global $db;
    $why = $db->transaction(function () use ($db, $userid, $photo, $yes, &$tell): ?string {
        $f = $db->row('SELECT `maker`, `taken`, `at` FROM `v4_photos` WHERE `id` = ? FOR UPDATE', [$photo]);
        $state = $db->value('SELECT `state` FROM `v4_photo_people` WHERE `photo` = ? AND `userid` = ? FOR UPDATE', [$photo, $userid]);
        if ($f === null || $state !== 'asked' || (int)$f['taken'] > 0 || (int)$f['at'] <= time() - MCC_BOOTH_WAIT) {
            return 'That picture is not waiting for you.';
        }
        $yes ? $db->exec("UPDATE `v4_photo_people` SET `state` = 'in' WHERE `photo` = ? AND `userid` = ?", [$photo, $userid]) : $db->exec('DELETE FROM `v4_photo_people` WHERE `photo` = ? AND `userid` = ?', [$photo, $userid]);
        $tell = (int)$f['maker'];
        return null;
    });
    if ($why === null) {
        event_add($tell, "<a href='viewuser.php?u={$userid}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid])) . '</a> ' . ($yes ? "is in the booth, combing their hair. <a href='booth.php'>Take the picture</a>." : 'would rather not be in the picture.'));
    }
    return $why;
}

/** Take it: everybody who stepped in, as they look now. ['why'], or ['id', 'people' => how many]. */
function booth_take(int $userid, int $photo): array
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $photo): array {
        $f = $db->row('SELECT * FROM `v4_photos` WHERE `id` = ? AND `maker` = ? AND `taken` = 0 FOR UPDATE', [$photo, $userid]);
        if ($f === null) {
            return ['why' => 'That one has been taken.'];
        }
        $in = array_map('intval', array_column($db->all("SELECT `userid` FROM `v4_photo_people` WHERE `photo` = ? AND `state` = 'in' ORDER BY `userid` = ? DESC, `at`", [$photo, $userid]), 'userid'));
        looks_prime($in);
        $people = array_map(fn (int $id): array => look_of($id), $in);
        foreach ((array)json_decode((string)$f['along'], true) as $face) {
            $people[] = person_from((int)$face);
        }
        $people = array_slice($people, 0, MCC_BOOTH_PEOPLE);
        $db->exec("DELETE FROM `v4_photo_people` WHERE `photo` = ? AND `state` = 'asked'", [$photo]);
        $db->exec('UPDATE `v4_photos` SET `people` = ?, `taken` = ? WHERE `id` = ?', [json_encode($people), time(), $photo]);
        foreach ($in as $id) {
            if ($id !== $userid) {
                event_add($id, "Your print from the photo booth is ready. <a href='booth.php'>It is in your album</a>.");
            }
        }
        return ['why' => '', 'id' => $photo, 'people' => count($people)];
    });
}

/** Give up the booth before the picture is taken. The money stays in the slot. */
function booth_leave(int $userid, int $photo): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $photo): ?string {
        if ($db->exec('DELETE FROM `v4_photos` WHERE `id` = ? AND `maker` = ? AND `taken` = 0', [$photo, $userid]) !== 1) {
            return 'You are not holding the booth.';
        }
        $db->exec('DELETE FROM `v4_photo_people` WHERE `photo` = ?', [$photo]);
        return null;
    });
}

/** A player's own prints, newest first. */
function booth_album(int $userid): array
{
    global $db;
    return $db->all("SELECT `f`.`id`, `f`.`maker`, `f`.`caption`, `f`.`taken`, `p`.`hung`, (SELECT COUNT(*) FROM `v4_photo_people` WHERE `photo` = `f`.`id`) AS `who`
                     FROM `v4_photo_people` AS `p` INNER JOIN `v4_photos` AS `f` ON `f`.`id` = `p`.`photo` WHERE `p`.`userid` = ? AND `p`.`state` = 'in' AND `f`.`taken` > 0 ORDER BY `f`.`id` DESC LIMIT " . MCC_BOOTH_ALBUM, [$userid]);
}

/** Hang a print at home, or take it down. Null, or why not. */
function booth_hang(int $userid, int $photo, bool $up): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $photo, $up): ?string {
        $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $hung = $db->value("SELECT `p`.`hung` FROM `v4_photo_people` AS `p` INNER JOIN `v4_photos` AS `f` ON `f`.`id` = `p`.`photo` AND `f`.`taken` > 0 WHERE `p`.`photo` = ? AND `p`.`userid` = ? AND `p`.`state` = 'in'", [$photo, $userid]);
        if ($hung === null) {
            return 'That is not your print.';
        }
        if (((int)$hung > 0) === $up) {
            return $up ? 'It is on the wall already.' : 'It is not on the wall.';
        }
        if ($up && (int)$db->value('SELECT COUNT(*) FROM `v4_photo_people` WHERE `userid` = ? AND `hung` = 1', [$userid]) >= MCC_BOOTH_WALL) {
            return 'There are ' . MCC_BOOTH_WALL . ' hooks and all of them are taken.';
        }
        $db->exec('UPDATE `v4_photo_people` SET `hung` = ? WHERE `photo` = ? AND `userid` = ?', [$up ? 1 : 0, $photo, $userid]);
        return null;
    });
}

/** Burn your own print. Everybody else keeps theirs; when nobody has one, the negative goes too. */
function booth_burn(int $userid, int $photo): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $photo): ?string {
        $db->row('SELECT `id` FROM `v4_photos` WHERE `id` = ? AND `taken` > 0 FOR UPDATE', [$photo]);
        if ($db->exec("DELETE `p` FROM `v4_photo_people` AS `p` INNER JOIN `v4_photos` AS `f` ON `f`.`id` = `p`.`photo` AND `f`.`taken` > 0 WHERE `p`.`photo` = ? AND `p`.`userid` = ? AND `p`.`state` = 'in'", [$photo, $userid]) !== 1) {
            return 'That is not your print.';
        }
        if ($db->value('SELECT 1 FROM `v4_photo_people` WHERE `photo` = ? LIMIT 1', [$photo]) === null) {
            $db->exec('DELETE FROM `v4_photos` WHERE `id` = ?', [$photo]);
        }
        return null;
    });
}

/** One print, as a figure. */
function booth_print(int $photo, string $caption, int $taken, int $who): string
{
    $line = $caption !== '' ? e($caption) : ($who > 1 ? "{$who} people" : 'One person') . ', and the bulb';
    return "<figure class='print'><img src='art.php?k=photo&amp;id={$photo}' width='480' height='360' alt='A photograph: {$line}' loading='lazy' /><figcaption>{$line}<small>" . date('j M Y', $taken) . '</small></figcaption></figure>';
}

/** The wall at home (home.php): one query. Nothing for a visitor when there is nothing on it. */
function photos_wall(int $whose, bool $mine): string
{
    global $db;
    $on = $db->all("SELECT `f`.`id`, `f`.`caption`, `f`.`taken`, (SELECT COUNT(*) FROM `v4_photo_people` WHERE `photo` = `f`.`id`) AS `who` FROM `v4_photo_people` AS `p` INNER JOIN `v4_photos` AS `f` ON `f`.`id` = `p`.`photo` WHERE `p`.`userid` = ? AND `p`.`state` = 'in' AND `p`.`hung` = 1 ORDER BY `f`.`id` LIMIT " . MCC_BOOTH_WALL, [$whose]);
    if (!$on && !$mine) {
        return '';
    }
    $o = "<section class='photo-wall'><h4>On the wall</h4><div class='prints'>";
    foreach ($on as $f) {
        $o .= booth_print((int)$f['id'], (string)$f['caption'], (int)$f['taken'], (int)$f['who']);
    }
    return $o . '</div>' . ($mine ? '<p>' . ($on ? '' : 'Four hooks and no pictures. ') . "<a href='booth.php'>The photo booth</a></p>" : '') . '</section>';
}

// ---- the Society Page

/** This week, as '2026-W12'. */
function society_week(int $back = 0): string
{
    return date('o-\WW', time() - $back * 7 * 86400);
}

function society_subject(string $week): string
{
    [$y, $w] = array_map('intval', explode('-W', $week));
    return array_keys(MCC_SOCIETY)[($y * 53 + $w) % count(MCC_SOCIETY)];
}

/** Which of the five things a set of clothes has: a list of true and false. */
function society_judge(array $wear, string $subject): array
{
    $on = fn (string $slot): string => (string)(MCC_CLOTHES[$wear[$slot] ?? ''][2] ?? '');
    return array_map(function (array $rule) use ($wear, $on): bool {
        [, $slots, $test] = $rule;
        if (str_starts_with($test, 'air:')) {
            return in_array(substr($test, 4), array_map(fn (string $p): string => MCC_CLOTHES[$p][4] ?? '', $wear), true);
        }
        $worn = array_filter(array_map($on, explode('+', $slots)), fn (string $s): bool => $s !== '');
        return match ($test) {
            'any' => $worn !== [],
            'none' => $worn === [],
            default => array_intersect($worn ?: ['none'], explode('|', $test)) !== [],
        };
    }, MCC_SOCIETY[$subject][2]);
}

/** Send in a picture of yourself as you are, once a week. ['why'], or ['score', 'printed', 'pin']. */
function society_send(int $userid): array
{
    global $db;
    $row = look_row($userid);
    if ((int)($row['made'] ?? 0) === 0) {
        return ['why' => 'Make a face first. They cannot print a description.'];
    }
    $look = look_of($userid);
    $week = society_week();
    $score = count(array_filter(society_judge($look['wear'], society_subject($week))));
    if ($db->exec('INSERT IGNORE INTO `v4_society` (`week`, `userid`, `look`, `pose`, `place`, `score`, `at`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$week, $userid, json_encode($look), $row['pose'], $row['place'], $score, time()]) !== 1) {
        return ['why' => 'You are in this week\'s post already. One each.'];
    }
    $printed = $score >= MCC_SOCIETY_PRINTED;
    return ['why' => '', 'score' => $score, 'printed' => $printed, 'pin' => $printed && look_give($userid, 'pin_page', 'The Society Page, ' . MCC_SOCIETY[society_subject($week)][0])];
}

/** The page: those printed, most nods first. */
function society_page(string $week, int $limit = 9): array
{
    global $db;
    return $db->all('SELECT `s`.*, `u`.`username` FROM `v4_society` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`week` = ? AND `s`.`score` >= ? ORDER BY `s`.`nods` DESC, `s`.`score` DESC, `s`.`at` LIMIT ' . $limit, [$week, MCC_SOCIETY_PRINTED]);
}

/** A nod across the breakfast table: one a week, not at yourself. Null, or why not. */
function society_nod(int $userid, int $for): ?string
{
    global $db;
    $week = society_week();
    if ($userid === $for) {
        return 'You have already looked at that one quite enough.';
    }
    if ($db->value('SELECT 1 FROM `v4_society` WHERE `week` = ? AND `userid` = ? AND `score` >= ?', [$week, $for, MCC_SOCIETY_PRINTED]) === null) {
        return 'They are not on the page this week.';
    }
    return $db->attempt(fn (): bool => $db->exec('INSERT IGNORE INTO `v4_society_nods` (`week`, `userid`, `for_user`) VALUES (?, ?, ?)', [$week, $userid, $for]) === 1
        && $db->exec('UPDATE `v4_society` SET `nods` = `nods` + 1 WHERE `week` = ? AND `userid` = ?', [$week, $for]) === 1) ? null : 'One nod a week. You gave yours.';
}
