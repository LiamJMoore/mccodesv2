<?php
declare(strict_types=1);

/**
 * LMCodes: the Kingmakers. How a player has a hand in which residents rise, without being rich or having been here for years.
 *
 * A player stands behind one resident, the climber, and twice a day may do something about any resident at all: speak for them by name
 * (endorse), run an errand that they will owe for (favour), have them put in a quiet word against somebody in the climber's way (quiet), or
 * pass on something true that somebody would rather forget (leak). None of it costs money and none of it pays any.
 *
 * NOTHING HAPPENS AT ONCE. An act is on its way for MCC_KING_LANDS and then moves the resident's standing in the struggle for power
 * (king_push(), which is sway_give() of ResidentSway.php). Clout is what settles who has the chair of a residents' gang (king_first()) and, every other
 * time, who opens a company (king_owner()); whoever else reads it, reads what players did to it. What it did is on the page, in their story book and on their profile.
 *
 * WHAT IT IS WORTH. A player's word (0 to 100) grows when somebody they stood behind takes a seat, and when it keeps them. It buys a title
 * and an ear for what is said in the city, and nothing else. A resident who owes a favour can be asked for one of four small things. No money, no EXP, no
 * things, nothing that can be passed to another player.
 *
 * SEVERAL ACCOUNTS OF ONE PERSON gain nothing over one, as far as the game can tell that they are one person's:
 *   - whatever the game knows, the city hears a resident spoken for once a day, and spoken against once a day: whoever said it first (v4_king_heard).
 *     One player can do as much for one resident in a day as a hundred can;
 *   - accounts that share a device or an address (accounts_kin()) share the two acts a day, cannot stand behind the same resident, and are turncoats together;
 *   - what is earned stays with the account that earned it, and none of it can be handed on.
 * Accounts it cannot connect count as separate players here, as they do everywhere, and what they can move is still held to the first line.
 *
 * BETRAYAL goes both ways. Somebody who gets a seat may forget who carried them: the odds come from their temper, from how they have been treated and
 * from how much has been asked of them (king_risk()), and the page shows the signs. And a player may sell a climber to that climber's rival.
 *
 * THE WORK is two house steps (king_land, king_look), each a few dozen rows by index, whatever the number of residents.
 */
const MCC_KING_LEVEL = 3;
const MCC_KING_DAYS = 2;                   // days since the account was made
const MCC_KING_ACTS_DAY = 2;               // for a person, not for an account
const MCC_KING_LANDS = [8 * 3600, 20 * 3600];
const MCC_KING_PUSH = ['endorse' => 3, 'favour' => 2, 'quiet' => -2, 'leak' => -3, 'sold' => -3, 'brought' => 3];
const MCC_KING_TRACED = ['quiet' => 10, 'leak' => 25];         // in a hundred: they find out who it was
const MCC_KING_ENERGY = 10;                // a favour takes this part of a full bar: a tenth
const MCC_KING_OWED = 3;                   // favours one resident owes one player at most
const MCC_KING_STORY_DAYS = 14;            // how old a story may be that is passed on
const MCC_KING_SWITCH = 3 * 86400;         // before a player may stand behind somebody else, or sell the one they have
const MCC_KING_KNOWN = 3;                  // things done for a climber before they can be said to have been carried by it...
const MCC_KING_BEHIND = 7;                 // ...and before their patron is the power behind them, once they have a seat
const MCC_KING_AGAIN = 30 * 86400;         // the same resident's rise counts once in this long
const MCC_KING_TURNCOAT = 14 * 86400;
const MCC_KING_WEEK = 7 * 86400;           // between two of the same thing asked back, and between two looks at somebody in a seat
const MCC_KING_IDLE = 30 * 86400;          // a patron who has not been seen for this long is not one
const MCC_KING_ENDORSED = 5 * 86400;       // after this long it is seen what became of somebody who was spoken for
const MCC_KING_DESK = 10;                  // points of heat a word at the desk is worth
const MCC_KING_WORD = ['rose' => 10, 'held' => 2, 'endorsed' => 3, 'traced' => -2, 'fell' => -3, 'sold' => -8];
const MCC_KING_ACCESS = 15;                // with this much of a word a player hears what is said in the city
const MCC_KING_TITLES = [0 => 'Nobody they would know', 5 => 'Known at the side door', 15 => 'Somebody to ask', 30 => 'Worth a cup of tea', 50 => 'The one they ring first', 75 => 'Kingmaker'];
const MCC_KING_RISK = ['hot' => 25, 'cold' => 12, 'sly' => 45, 'proud' => 32, 'kind' => 6, 'nervy' => 20];     // in a hundred, that this temper forgets who carried them
const MCC_KING_RISK_ENDS = [3, 70];
const MCC_KING_BATCH = [10, 40, 8];        // in one step: acts that land, patrons looked at, and how many of those (and of the endorsed) may have something happen to them. Each is some fifteen small queries
const MCC_KING_KEEP = 60 * 86400;

resident_house_step('kingland', 120, function (array &$m): void {
    king_land();
});
resident_house_step('kinglook', 120, function (array &$m): void {
    king_look();
    if (($m['kingtidy'] ?? '') !== date('Y-m-d') && king_tidy()) {
        $m['kingtidy'] = date('Y-m-d');
    }
});

/* ---- how a resident stands. Everything about the struggle itself is asked and told here ---- */

/** Move a resident's clout (ResidentSway.php): [what it was, what it is]. Nobody has less than none. */
function king_push(int $resident, int $n): array
{
    $was = sway_of($resident);
    sway_give($resident, $n);
    return [$was, max(0, $was + $n)];
}

/** Those nearest to something in a city: the most clout first, then those who want it most (resident_drive(), said in SQL), then by level. */
function king_climbers(int $city, int $most): array
{
    global $db;
    return $db->all("SELECT `r`.`userid`, `r`.`trade`, `r`.`rival`, `u`.`username`, `u`.`level`, COALESCE(`s`.`clout`, 0) AS `clout` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid`
        WHERE `r`.`state` = 1 AND `r`.`home` = ? ORDER BY COALESCE(`s`.`clout`, 0) DESC, (CRC32(CONCAT('drive/', `r`.`userid`)) & 1073741823) % 100 >= 90 DESC, `u`.`level` DESC, `r`.`userid` LIMIT {$most}", [$city]);
}

/** Where these stand among those with any clout in their own city: [id => [place, of how many, clout]]. Whoever has none is not in it. One query. */
function king_places(array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    $out = [];
    foreach ($ids ? $db->all('SELECT `m`.`userid`, `ms`.`clout`, COUNT(*) AS `of`, 1 + SUM(`s`.`clout` > `ms`.`clout`) AS `place` FROM `v4_residents` AS `m` INNER JOIN `v4_resident_sway` AS `ms` ON `ms`.`userid` = `m`.`userid` AND `ms`.`clout` > 0
        INNER JOIN `v4_residents` AS `r` ON `r`.`home` = `m`.`home` AND `r`.`state` = 1 INNER JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid` AND `s`.`clout` > 0
        WHERE `m`.`userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') GROUP BY `m`.`userid`, `ms`.`clout`', $ids) : [] as $r) {
        $out[(int)$r['userid']] = [(int)$r['place'], (int)$r['of'], (int)$r['clout']];
    }
    return $out;
}

/** These residents with the most clout first, and as they were given where it is the same. It is how the chair of a gang is settled (ResidentGangs.php). One query. */
function king_first(array $ids): array
{
    global $db;
    $has = $ids ? array_column($db->all('SELECT `userid`, `clout` FROM `v4_resident_sway` WHERE `clout` > 0 AND `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', $ids), 'clout', 'userid') : [];
    usort($ids, fn (int $a, int $b): int => (int)($has[$b] ?? 0) <=> (int)($has[$a] ?? 0));
    return $ids;
}

/** The resident with the most clout who could open a company of their own: of these levels, at large, and with no company, post or gang to run already. Their row of `users`, or null. */
function king_owner(int $from, int $to): ?array
{
    global $db;
    $id = (int)$db->value('SELECT `s`.`userid` FROM `v4_resident_sway` AS `s` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `s`.`userid` AND `r`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid`
        WHERE `s`.`clout` > 0 AND `u`.`level` BETWEEN ? AND ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`location` > 0 AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `u`.`userid`)
        AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `t` WHERE `t`.`userid` = `u`.`userid`) AND NOT EXISTS (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangPRESIDENT` = `u`.`userid`) ORDER BY `s`.`clout` DESC LIMIT 1', [$from, $to], 0);
    return $id > 0 ? $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]) : null;
}

/** A line in the residents' story book, and with a $kind on the record of who has power too (power_note()): carried, forgot or sold. $text is plain and follows the resident's name. $by: the player. */
function king_note(int $resident, string $text, int $big, int $by = 0, string $kind = ''): void
{
    global $db;
    $r = $db->row('SELECT `r`.`home`, `u`.`username` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ?', [$resident]);
    $home = (int)($r['home'] ?? 0);
    resident_news('king', $resident, $text, $home, $big, $by);
    if ($kind !== '' && $r !== null) {
        power_note('city', $kind, resident_plain(text_from_html((string)$r['username'])) . " {$text}", ['weight' => 2, 'city' => $home, 'who' => $resident, 'other' => $by]);
    }
}

/**
 * What each of these residents holds, the greatest thing first in line: [id => ['key' => 'don:3', 'name' => 'the Don of Vesper', 'kind' => 'don']]. A city, a gang of
 * their own, a company of their own. One query.
 */
function king_seats(array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return [];
    }
    $in = implode(', ', array_fill(0, count($ids), '?'));
    $out = [];
    foreach ($db->all("SELECT 1 AS `n`, `t`.`userid`, `t`.`city` AS `ref`, `c`.`cityname` AS `name` FROM `v4_hall_terms` AS `t` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`city` WHERE `t`.`closed` = 0 AND `t`.`ousted` = 0 AND `t`.`userid` IN ({$in})
        UNION ALL SELECT 2, `gangPRESIDENT`, `gangID`, `gangNAME` FROM `gangs` WHERE `gangPRESIDENT` IN ({$in})
        UNION ALL SELECT 3, `owner`, `id`, `name` FROM `v4_firms` WHERE `owner` IN ({$in}) AND `state` = 'open' ORDER BY `n`, `ref`", [...$ids, ...$ids, ...$ids]) as $r) {
        $kind = [1 => 'don', 2 => 'gang', 3 => 'firm'][(int)$r['n']];
        $name = text_from_html((string)$r['name']);
        $out[(int)$r['userid']] ??= ['kind' => $kind, 'key' => "{$kind}:{$r['ref']}", 'name' => $kind === 'don' ? "the Don of {$name}" : ($kind === 'gang' ? 'the head of ' : 'the owner of ') . resident_plain($name)];
    }
    foreach ($out as $id => $s) {
        $out[$id]['name_html'] = e($s['name']);
    }
    return $out;
}

/* ---- the player ---- */

/** Where a player stands: their row, or what it would be. */
function king_of(int $player): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_king_patrons` WHERE `userid` = ?', [$player]);
    return array_map(fn (mixed $v): mixed => is_numeric($v) ? (int)$v : $v, $r ?? ['userid' => $player, 'climber' => 0, 'since' => 0, 'done' => 0, 'called' => 0, 'seat' => '', 'seat_at' => 0, 'looked' => 0, 'word' => 0, 'turned_at' => 0, 'desk_at' => 0, 'point_at' => 0, 'grudge' => 0, 'grudge_at' => 0]);
}

/** Their row, held until the end of the transaction, after their row in `users`, and made if there was none. */
function king_hold(int $player): array
{
    global $db;
    $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$player]);
    $db->run('INSERT INTO `v4_king_patrons` (`userid`) VALUES (?) ON DUPLICATE KEY UPDATE `userid` = `userid`', [$player]);
    $db->value('SELECT `userid` FROM `v4_king_patrons` WHERE `userid` = ? FOR UPDATE', [$player]);
    return king_of($player);
}

function king_title(int $word, bool $turned = false): string
{
    if ($turned) {
        return 'Turncoat';
    }
    $say = '';
    foreach (MCC_KING_TITLES as $from => $title) {
        $say = $word >= $from ? $title : $say;
    }
    return $say;
}

function king_turned(array $k, ?int $now = null): bool
{
    return $k['turned_at'] > ($now ?? time()) - MCC_KING_TURNCOAT;
}

/** Whether a climber's patron is the power behind them now. */
function king_behind(array $k): bool
{
    return $k['climber'] > 0 && $k['seat'] !== '' && $k['done'] >= MCC_KING_BEHIND;
}

function king_word(int $player, string $why): int
{
    global $db;
    $n = MCC_KING_WORD[$why];
    $db->exec('UPDATE `v4_king_patrons` SET `word` = GREATEST(0, LEAST(100, CAST(`word` AS SIGNED) + ?)) WHERE `userid` = ?', [$n, $player]);
    return $n;
}

/** Why this player cannot take part yet, as one sentence, or ''. */
function king_shut(array $me, ?int $now = null): string
{
    $until = (int)$me['signedup'] + MCC_KING_DAYS * 86400;
    return match (true) {
        (int)$me['level'] < MCC_KING_LEVEL => 'Nobody asks the opinion of anybody below level ' . MCC_KING_LEVEL . '.',
        $until > ($now ?? time()) => 'You have only just got off the train. Give people ' . fair_left($until - ($now ?? time())) . ' to learn your face.',
        default => '',
    };
}

/** What this person has done today, on whichever account: how many of the acts there are two of a day ('n'), and about whom, with a sale's two residents ('who'); and what the whole city has said today, so that nobody spends an act on what it has heard ('said': [resident => ['for' => true, 'against' => true]]). */
function king_today(int $player): array
{
    global $db;
    $rows = $db->all("SELECT `userid`, `resident`, `kind`, `push` FROM `v4_king_acts` WHERE `day` = ? ", [date('Y-m-d')]);
    $said = [];
    foreach ($rows as $r) {
        $said[(int)$r['resident']][(int)$r['push'] > 0 ? 'for' : 'against'] = true;
    }
    $mine = array_flip([$player, ...accounts_kin($player, array_column($rows, 'userid'))]);
    $rows = array_filter($rows, fn (array $r): bool => isset($mine[(int)$r['userid']]));
    return ['n' => count(array_filter($rows, fn (array $r): bool => !in_array($r['kind'], ['sold', 'brought'], true))), 'who' => array_map('intval', array_column($rows, 'resident')), 'said' => $said];
}

/** One person at a time decides, so that two accounts pressing together are counted one after the other. Null when it could not be had. */
function king_alone(callable $do): mixed
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_king', '_', LEFT(MD5(DATABASE()), 16)), 4)") !== 1) {
        return null;
    }
    try {
        return $do();
    } finally {
        $db->run("DO RELEASE_LOCK(CONCAT('mcc_king', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/** A resident who is about, or null. `rival_name`: null when there is no rival in the city. */
function king_resident(int $id): ?array
{
    global $db;
    return $db->row('SELECT `r`.`userid`, `r`.`temper`, `r`.`trade`, `r`.`home`, `r`.`rival`, `u`.`username`, `u`.`level`, `v`.`username` AS `rival_name` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
        LEFT JOIN `v4_residents` AS `q` ON `q`.`userid` = `r`.`rival` AND `q`.`state` = 1 LEFT JOIN `users` AS `v` ON `v`.`userid` = `q`.`userid` WHERE `r`.`userid` = ? AND `r`.`state` = 1', [$id]);
}

/* ---- standing behind somebody ---- */

/** Stand behind this resident. Null when done, or why not. */
function king_back(array $me, int $who): ?string
{
    global $db;
    $player = (int)$me['userid'];
    if (($shut = king_shut($me)) !== '') {
        return $shut;
    }
    $why = king_alone(fn (): string => $db->transaction(function () use ($db, $player, $who): string {
        $k = king_hold($player);
        $r = king_resident($who);
        $now = time();
        if ($r === null) {
            return 'They have left the city.';
        }
        if ($k['climber'] === $who) {
            return 'You are behind them already.';
        }
        if ($k['climber'] > 0 && $k['since'] > $now - MCC_KING_SWITCH) {
            return 'You have only just said you were behind somebody. Give it another ' . fair_left($k['since'] + MCC_KING_SWITCH - $now) . ', or people will talk.';
        }
        if ((int)resident_bond_of($who, $player)['standing'] <= -3) {
            return 'They hold a grudge against you. Speak for them, or run them errands, until it has worn off.';
        }
        if (accounts_kin($player, array_column($db->all('SELECT `userid` FROM `v4_king_patrons` WHERE `climber` = ?', [$who]), 'userid'))) {
            return 'Somebody from your address is behind them already, and one is enough.';
        }
        if ($k['climber'] > 0) {
            king_end($k, 'left');
            resident_bond($k['climber'], $player, -1, 'dropped');
        }
        $seat = king_seats([$who])[$who] ?? null;
        $db->exec('UPDATE `v4_king_patrons` SET `climber` = ?, `since` = ?, `done` = 0, `called` = 0, `seat` = ?, `seat_at` = ?, `looked` = ? WHERE `userid` = ?', [$who, $now, $seat['key'] ?? '', $seat === null ? 0 : $now, $now, $player]);
        return '';
    }));
    return $why === '' ? null : ($why ?? 'Everybody is talking at once. Try again in a moment.');
}

/** It is over: a line for the past, and nobody to stand behind. The player's row is held. */
function king_end(array $k, string $how, string $seat = ''): void
{
    global $db;
    $db->insert('v4_king_past', ['userid' => $k['userid'], 'resident' => $k['climber'], 'how' => $how, 'seat' => substr($seat, 0, 80), 'at' => time()]);
    $db->exec("UPDATE `v4_king_patrons` SET `climber` = 0, `since` = 0, `done` = 0, `called` = 0, `seat` = '', `seat_at` = 0 WHERE `userid` = ?", [$k['userid']]);
}

/* ---- doing something about somebody ---- */

/** Stories about these residents that they would rather nobody told: true, recent, and not passed on before. [resident => [['id', 'text' (plain, whole), 'at'], ...]]. One query for each. */
function king_stories(int $resident, int $most = 3): array
{
    global $db;
    $from = time() - MCC_KING_STORY_DAYS * 86400;
    $rows = $db->all("SELECT `n`.*, `u`.`username` FROM ((SELECT `id`, `at`, `kind`, `a`, `b`, `text` FROM `v4_resident_news` WHERE `a` = ? AND `at` > ? AND (`kind` = 'jail' OR (`kind` = 'gang' AND (`text` LIKE 'has turned the key%' OR `text` LIKE 'has lost %')) OR (`kind` = 'firm' AND `text` LIKE 'is closing%')) ORDER BY `at` DESC LIMIT 8)
        UNION ALL (SELECT `id`, `at`, `kind`, `a`, `b`, `text` FROM `v4_resident_news` WHERE `b` = ? AND `at` > ? AND (`kind` = 'fight' OR (`kind` = 'feud' AND `text` LIKE 'has %')) ORDER BY `at` DESC LIMIT 8)) AS `n`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `n`.`a` LEFT JOIN `v4_king_acts` AS `t` ON `t`.`story` = `n`.`id` WHERE `t`.`id` IS NULL ORDER BY `n`.`kind` IN ('fight', 'jail'), `n`.`at` DESC LIMIT {$most}", [$resident, $from, $resident, $from]);
    return array_map(fn (array $r): array => ['id' => (int)$r['id'], 'at' => (int)$r['at'], 'text' => text_from_html((string)$r['username']) . ' ' . $r['text']], $rows);
}

/**
 * Do one of the four things about a resident. $ref: the story to pass on, for a leak. Null when it is on its way, or why not. What is asked of a person comes
 * before anything is spent, and it is all one transaction.
 */
function king_act(array $me, string $do, int $who, int $ref = 0): ?string
{
    global $db;
    $player = (int)$me['userid'];
    if (($shut = king_shut($me)) !== '') {
        return $shut;
    }
    if (!in_array($do, ['endorse', 'favour', 'quiet', 'leak'], true)) {
        return 'That is not a thing people do.';
    }
    $done = false;
    $why = king_alone(function () use ($db, $me, $player, $do, $who, $ref, &$done): string {
        $today = king_today($player);
        if ($today['n'] >= MCC_KING_ACTS_DAY) {
            return 'You have said enough for one day. People who talk every day about everything are not listened to.';
        }
        if (in_array($who, $today['who'], true)) {
            return 'You have done something about them today. Leave it a night.';
        }
        $why = '';
        $done = $db->attempt(function () use ($db, $me, $player, $do, $who, $ref, &$why): bool {
            $k = king_hold($player);
            $r = king_resident($who);
            $why = $r === null ? 'They have left the city.' : king_act_why($me, $k, $r, $do, $ref);
            if ($why !== '') {
                return false;
            }
            if ($do === 'quiet') {
                $db->exec('UPDATE `v4_king_patrons` SET `called` = `called` + 1 WHERE `userid` = ?', [$player]);
            }
            king_send($player, $who, $do, $do === 'leak' && $ref > 0 ? $ref : null);
            if ($do === 'leak' && $ref === 0) {                      // the one thing they know themselves has been told now
                $db->exec('UPDATE `v4_king_patrons` SET `grudge` = 0 WHERE `userid` = ?', [$player]);
            }
            return true;
        });
        return $why;
    });
    return $done ? null : ($why ?: 'Everybody is talking at once. Try again in a moment.');
}

/** Why this cannot be done, or ''; and what it costs is taken here, last. In the transaction, with the player's row held. */
function king_act_why(array $me, array $k, array $r, string $do, int $ref): string
{
    global $db;
    [$player, $who] = [$k['userid'], (int)$r['userid']];
    if (in_array($do, ['quiet', 'leak'], true) && $who === $k['climber']) {
        return 'They are your own. If you mean it, there is a way to sell them, and it is further down.';
    }
    if ($do === 'favour') {
        if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
            return 'An errand wants legs, and somewhere to go on them.';
        }
        if (king_owed($player, $who) + (int)$db->value("SELECT COUNT(*) FROM `v4_king_acts` WHERE `userid` = ? AND `resident` = ? AND `kind` = 'favour' AND `state` = 0", [$player, $who], 0) >= MCC_KING_OWED) {
            return 'They owe you ' . MCC_KING_OWED . ' already, counting what is on its way. Nobody likes to owe more than that. Ask for something back.';
        }
        $cost = king_energy($me);
        return $db->exec('UPDATE `users` SET `energy` = `energy` - ? WHERE `userid` = ? AND `energy` >= ?', [$cost, $player, $cost]) === 1 ? '' : "It takes {$cost} energy, and you do not have it.";
    }
    if ($do === 'quiet') {
        $c = $k['climber'] > 0 ? king_resident($k['climber']) : null;
        if ($c === null) {
            return 'A quiet word is put in by somebody. Stand behind a resident first.';
        }
        if (!king_in_the_way($c, $r)) {
            return 'They are not in the way. It has to be your climber\'s rival, or somebody from the same city.';
        }
        return king_spend($player, $k['climber']) ? '' : 'Your climber does not owe you a favour, so there is nobody to say it. Do them one first.';
    }
    if ($do === 'leak' && !($ref > 0 ? in_array($ref, array_column(king_stories($who, 16), 'id'), true) : king_grudge($k, $who))) {
        return 'There is nothing on them that is true, recent and not told already. Making it up is another trade.';
    }
    return '';
}

/** Whether $r is in the climber's way: the rival, or somebody of the same city. */
function king_in_the_way(array $climber, array $r): bool
{
    return (int)$r['userid'] !== (int)$climber['userid'] && ((int)$climber['rival'] === (int)$r['userid'] || (int)$climber['home'] === (int)$r['home']);
}

/** Whether this player knows things about them from having been let down by them. */
function king_grudge(array $k, int $who): bool
{
    return $who > 0 && $k['grudge'] === $who && $k['grudge_at'] > time() - MCC_KING_STORY_DAYS * 86400;
}

function king_energy(array $me): int
{
    return max(1, (int)ceil((int)$me['maxenergy'] / MCC_KING_ENERGY));
}

/** Put it on its way. Whether they will find out who it was is settled now, and nobody is told. */
function king_send(int $player, int $who, string $do, ?int $story = null): int
{
    global $db;
    $now = time();
    return $db->insert('v4_king_acts', ['userid' => $player, 'resident' => $who, 'kind' => $do, 'day' => date('Y-m-d', $now), 'at' => $now, 'lands' => $now + random_int(...MCC_KING_LANDS), 'push' => MCC_KING_PUSH[$do],
        'traced' => (int)(random_int(1, 100) <= (MCC_KING_TRACED[$do] ?? 0)), 'story' => $story, 'seat' => $do === 'endorse' ? king_seats([$who])[$who]['key'] ?? '' : '']);
}

/* ---- being owed ---- */

function king_owed(int $player, int $resident): int
{
    global $db;
    return (int)$db->value('SELECT `owed` FROM `v4_king_owed` WHERE `userid` = ? AND `resident` = ?', [$player, $resident], 0);
}

function king_owe(int $player, int $resident, int $n = 1): void
{
    global $db;
    $db->run('INSERT INTO `v4_king_owed` (`userid`, `resident`, `owed`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `owed` = LEAST(?, `owed` + VALUES(`owed`)), `at` = VALUES(`at`)', [$player, $resident, min(MCC_KING_OWED, $n), time(), MCC_KING_OWED]);
}

function king_spend(int $player, int $resident): bool
{
    global $db;
    return $db->exec('UPDATE `v4_king_owed` SET `owed` = `owed` - 1, `at` = ? WHERE `userid` = ? AND `resident` = ? AND `owed` > 0', [time(), $player, $resident]) === 1;
}

/**
 * Ask for something back. 'desk': they have a word with the desk sergeant. 'ear': they ask who has been running your climber down. 'point': the one you are the power behind turns on
 * somebody ($ref). ['ok' => bool, 'text' => plain]. The fourth thing that can be asked is a quiet word, which is an act.
 */
function king_call(array $me, string $what, int $who, int $ref = 0): array
{
    global $db;
    $player = (int)$me['userid'];
    $text = '';
    $ok = $db->attempt(function () use ($db, $player, $what, $who, $ref, &$text): bool {
        $k = king_hold($player);
        $now = time();
        $r = king_resident($who);
        $wait = fn (int $at): string => 'They did that for you not long ago. Ask again in ' . fair_left($at + MCC_KING_WEEK - $now) . '.';
        $them = null;
        $text = match (true) {
            $r === null => 'They have left the city, and what they owed you went with them.',
            !in_array($what, ['desk', 'ear', 'point'], true) => 'That is not a thing people do.',
            $what === 'desk' && $k['desk_at'] > $now - MCC_KING_WEEK => $wait($k['desk_at']),
            $what === 'desk' && heat_facts($player)['points'] < 1 => 'Nobody at the desk has heard of you today. Save it for when they have.',
            $what === 'ear' && $k['climber'] === 0 => 'Ask round about whom? You are behind nobody.',
            $what === 'ear' && king_against($k['climber'], $player, true) === [] && king_against($k['climber'], $player, false) !== [] => 'Something is going round about them, but it is too soon to say whose it is. Ask again tomorrow.',
            $what === 'point' && ($k['climber'] !== $who || !king_behind($k)) => 'They would only do that for the power behind them.',
            $what === 'point' && $k['point_at'] > $now - MCC_KING_WEEK => $wait($k['point_at']),
            $what === 'point' && (($them = king_resident($ref)) === null || !king_in_the_way($r, $them) || (int)$r['rival'] === $ref) => 'It has to be another resident of the same city, and not the one they cannot stand already.',
            default => '',
        };
        if ($text !== '') {
            return false;
        }
        if (!king_spend($player, $who)) {
            $text = 'They do not owe you anything.';
            return false;
        }
        if ($k['climber'] === $who) {
            $db->exec('UPDATE `v4_king_patrons` SET `called` = `called` + 1 WHERE `userid` = ?', [$player]);
        }
        $first = explode(' ', text_from_html((string)$r['username']))[0];
        if ($what === 'desk') {
            $db->exec('UPDATE `v4_king_patrons` SET `desk_at` = ? WHERE `userid` = ?', [$now, $player]);
            $off = min(MCC_KING_DESK, (int)ceil(heat_facts($player)['points']));
            heat_cool($player, MCC_KING_DESK);
            $text = "{$first} bought the desk sergeant a pie. A page about you has gone missing, and you are {$off} " . ($off === 1 ? 'point' : 'points') . ' cooler.';
        } elseif ($what === 'ear') {
            $names = king_against($k['climber'], $player, true);
            $text = $names ? "{$first} asked round. Whoever has been running your climber down, it is " . implode(' and ', $names) . '.' : "{$first} asked round. No player has said a word against your climber in a fortnight. Their enemies are all their own.";
        } else {
            $db->exec('UPDATE `v4_king_patrons` SET `point_at` = ? WHERE `userid` = ?', [$now, $player]);
            $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$ref, $who]);
            $name = text_from_html((string)$them['username']);
            king_note($who, "has started to talk about {$name} as if they had it coming", 2, $ref);
            $text = "{$first} looked at you for a while and then wrote the name down. From today it is {$name} they cannot stand.";
        }
        return true;
    });
    return ['ok' => $ok, 'text' => $text];
}

/** Players other than this one who have done something against a resident in the last fortnight, by name (plain): what has landed, or what is still on its way. Three at the most. */
function king_against(int $resident, int $player, bool $landed): array
{
    global $db;
    $rows = $db->all('SELECT DISTINCT `u`.`username` FROM `v4_king_acts` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` WHERE `a`.`resident` = ? AND `a`.`push` < 0 AND `a`.`state` ' . ($landed ? 'IN (1, 2)' : '= 0') . ' AND `a`.`userid` <> ? AND `a`.`lands` > ? LIMIT 3', [$resident, $player, time() - MCC_KING_STORY_DAYS * 86400]);
    return array_map(fn (array $r): string => text_from_html((string)$r['username']), $rows);
}

/* ---- betrayal ---- */

/** How likely a resident is, in a hundred, to forget who carried them. $r: temper; $k: the patron's row; $standing: how they feel about the player. */
function king_risk(string $temper, array $k, int $standing): int
{
    return max(MCC_KING_RISK_ENDS[0], min(MCC_KING_RISK_ENDS[1], (MCC_KING_RISK[$temper] ?? 20) + 10 * $k['called'] - 3 * $standing - 2 * min(10, $k['done'])));
}

/** Sell the climber to their rival. Null when it is done, or why not. */
function king_sell(array $me): ?string
{
    global $db;
    $player = (int)$me['userid'];
    $why = '';
    $done = false;
    king_alone(function () use ($db, $player, &$why, &$done): void {
        $done = $db->attempt(function () use ($db, $player, &$why): bool {
            $k = king_hold($player);
            $now = time();
            $c = $k['climber'] > 0 ? king_resident($k['climber']) : null;
            $rival = $c !== null && (int)$c['rival'] > 0 ? king_resident((int)$c['rival']) : null;
            $why = match (true) {
                $c === null => 'You are behind nobody, so there is nobody to sell.',
                king_turned($k, $now) => 'Nobody is buying from you yet. They remember the last one.',
                accounts_kin($player, array_column($db->all('SELECT `userid` FROM `v4_king_patrons` WHERE `turned_at` > ?', [$now - MCC_KING_TURNCOAT]), 'userid')) !== [] => 'Nobody is buying from your address yet. They remember the last one.',
                $k['since'] > $now - MCC_KING_SWITCH || $k['done'] < MCC_KING_KNOWN => 'You do not know enough about them to be worth paying. Stand behind them for three days and do three things for them first.',
                $rival === null => 'They have no rival worth selling them to.',
                $db->value('SELECT 1 FROM `v4_king_acts` WHERE `userid` = ? AND `day` = ? AND `resident` IN (?, ?) LIMIT 1', [$player, date('Y-m-d', $now), (int)$c['userid'], (int)$rival['userid']]) !== null => 'You have done something about one of them today. Sleep on it.',
                default => '',
            };
            if ($why !== '') {
                return false;
            }
            [$was, $to] = [(int)$c['userid'], (int)$rival['userid']];
            king_send($player, $was, 'sold');
            king_send($player, $to, 'brought');
            king_end($k, 'sold');
            $db->exec('UPDATE `v4_king_patrons` SET `turned_at` = ? WHERE `userid` = ?', [$now, $player]);
            king_word($player, 'sold');
            $db->exec('DELETE FROM `v4_king_owed` WHERE `userid` = ? AND `resident` = ?', [$player, $was]);
            king_owe($player, $to, 2);
            resident_bond($was, $player, -8, 'turned', ['revenge' => $now + random_int(...MCC_RESIDENT_REVENGE)]);
            resident_bond($to, $player, 3, 'brought');
            return true;
        });
    });
    return $done ? null : ($why !== '' ? $why : 'Everybody is talking at once. Try again in a moment.');
}

/* ---- the house steps ---- */

/** What is due lands, each in a transaction of its own. If one has to wait for a row, it and those behind it come round again. Returns how many. */
function king_land(?int $now = null): int
{
    global $db;
    $now ??= time();
    $n = 0;
    foreach ($db->all('SELECT * FROM `v4_king_acts` WHERE `state` = 0 AND `lands` <= ? ORDER BY `lands` LIMIT ' . MCC_KING_BATCH[0], [$now]) as $a) {
        $n += $db->transaction(fn (): bool => king_land_one($a, $now)) ? 1 : 0;
    }
    return $n;
}

function king_land_one(array $a, int $now): bool
{
    global $db;
    [$id, $player, $who, $kind] = [(int)$a['id'], (int)$a['userid'], (int)$a['resident'], (string)$a['kind']];
    $k = king_hold($player);
    if ($db->exec('UPDATE `v4_king_acts` SET `state` = 1 WHERE `id` = ? AND `state` = 0', [$id]) !== 1) {
        return false;
    }
    $r = king_resident($who);
    if ($r === null) {
        $db->exec('UPDATE `v4_king_acts` SET `state` = 2 WHERE `id` = ?', [$id]);
        if ($kind !== 'sold') {
            event_add($player, "Something you had set going came to nothing: whoever it was about had left the city before it got there. <a href='kingmaker.php'>The Kingmakers</a>");
        }
        return true;
    }
    // whoever said it first that day is heard, for or against, whichever lands first; after that the city has heard it
    $way = (int)$a['push'] > 0 ? 1 : -1;
    $heard = $db->value('SELECT 1 FROM `v4_king_acts` WHERE `resident` = ? AND `day` = ? AND `id` < ? AND SIGN(`push`) = ? LIMIT 1', [$who, $a['day'], $id, $way]) === null
        && $db->exec('INSERT INTO `v4_king_heard` (`day`, `resident`, `way`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `way` = `way`', [$a['day'], $who, $way]) === 1;
    [$before, $after] = $heard ? king_push($who, (int)$a['push']) : array_fill(0, 2, sway_of($who));
    $db->exec('UPDATE `v4_king_acts` SET `heard` = ?, `moved` = ?, `before` = ?, `after` = ?, `story` = ? WHERE `id` = ?', [(int)$heard, $after - $before, $before, $after, $heard ? $a['story'] : null, $id]);      // a story nobody heard can still be told
    if ($kind === 'leak' && !$heard && $a['story'] === null) {                 // and so can the one that only this player has
        $db->exec('UPDATE `v4_king_patrons` SET `grudge` = ? WHERE `userid` = ? AND `grudge` = 0', [$who, $player]);
    }
    $name = text_from_html((string)$r['username']);
    $by = text_from_html((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$player], 'Somebody'));
    $traced = (int)$a['traced'] === 1;
    if ($kind === 'favour') {
        king_owe($player, $who);
        resident_bond($who, $player, 1, 'errand');
    } elseif ($kind === 'endorse') {
        resident_bond($who, $player, 1, 'spoken');
        $heard && king_note($who, "has {$by} going round saying they are the one to watch", 1, $player);
    } elseif ($kind === 'leak') {
        $story = $a['story'] === null ? null : $db->row('SELECT `n`.`text`, `u`.`username` FROM `v4_resident_news` AS `n` INNER JOIN `users` AS `u` ON `u`.`userid` = `n`.`a` WHERE `n`.`id` = ?', [(int)$a['story']]);
        $heard && king_note($who, 'has an old story going round about them' . ($story === null ? '' : ': ' . text_from_html((string)$story['username']) . ' ' . $story['text']), 2, 0);
    } elseif ($kind === 'sold') {
        king_note($who, "has been sold by {$by}, who used to stand behind them", 2, $player, 'sold');
    }
    if ($traced) {
        resident_bond($who, $player, -3, 'told');
        king_word($player, 'traced');
    }
    if ($k['climber'] > 0 && (($k['climber'] === $who && $way > 0) || ($kind === 'quiet' && (int)$a['at'] >= $k['since']))) {
        $db->exec('UPDATE `v4_king_patrons` SET `done` = LEAST(999, `done` + 1) WHERE `userid` = ? AND `climber` = ?', [$player, $k['climber']]);
    }
    if ($kind !== 'sold') {                                                   // they know what they did
        event_add($player, king_told($kind, $who, $name, $heard, $traced, $after - $before) . " <a href='kingmaker.php'>See how they stand</a>");
    }
    return true;
}

/** One sentence for the player's events when something has landed, as HTML. */
function king_told(string $kind, int $who, string $name, bool $heard, bool $traced, int $moved = 0): string
{
    $link = "<a href='viewuser.php?u={$who}'>" . e($name) . '</a>';
    $say = match ($kind) {
        'endorse' => "What you said about {$link} has got round.",
        'favour' => "{$link} has your errand to thank for something, and owes you for it.",
        'quiet' => "A quiet word about {$link} has reached the people who matter.",
        'leak' => "The city is telling the one about {$link}.",
        default => "{$link} has read everything you brought, twice.",
    };
    return $say . ($heard ? ($moved === 0 ? ' They had nothing to lose, so it moved nothing.' : ' Their clout is ' . abs($moved) . ($moved > 0 ? ' higher' : ' lower') . ' for it.') : ' It had been said by somebody else that day, so it moved nothing.') . ($traced ? ' They know that it was you.' : '');
}

/** The patrons who have waited longest: has their climber got a seat, lost one, left, or had enough of them? Then what became of those who were endorsed. Returns how many were looked at. $roll: 1 to 100 in place of the dice, for tests. */
function king_look(?int $now = null, ?int $roll = null): int
{
    global $db;
    $now ??= time();
    $rows = $db->all('SELECT `k`.*, `r`.`state`, `r`.`temper`, `u`.`laston`, `n`.`username` AS `name`, `b`.`standing` FROM (SELECT * FROM `v4_king_patrons` WHERE `climber` > 0 AND `looked` <= ? ORDER BY `looked` LIMIT ' . MCC_KING_BATCH[1] . ') AS `k`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `k`.`userid` INNER JOIN `users` AS `n` ON `n`.`userid` = `k`.`climber` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `k`.`climber`
        LEFT JOIN `v4_resident_bonds` AS `b` ON `b`.`resident` = `k`.`climber` AND `b`.`userid` = `k`.`userid` ORDER BY `k`.`looked`, `k`.`userid`', [$now - 600]);
    $seats = king_seats(array_column($rows, 'climber'));
    $same = [];
    $turned = 0;
    foreach ($rows as $r) {
        $seat = $seats[(int)$r['climber']] ?? null;
        $week = $r['seat'] !== '' && (int)$r['seat_at'] <= $now - MCC_KING_WEEK;
        if ((int)$r['state'] === 1 && (int)$r['laston'] > $now - MCC_KING_IDLE && ($seat['key'] ?? '') === $r['seat'] && !$week) {
            $same[] = (int)$r['userid'];
            continue;
        }
        if (++$turned > MCC_KING_BATCH[2]) {
            continue;                                                        // still the longest waiting next time
        }
        $db->transaction(fn () => king_turn((int)$r['userid'], $r, $seat, $now, $roll));
    }
    if ($same) {
        $db->exec('UPDATE `v4_king_patrons` SET `looked` = ? WHERE `userid` IN (' . implode(', ', array_fill(0, count($same), '?')) . ')', [$now, ...$same]);
    }
    $spoken = $db->all("SELECT `id`, `userid`, `resident`, `seat` FROM `v4_king_acts` WHERE `state` = 1 AND `lands` <= ? AND `kind` = 'endorse' ORDER BY `lands` LIMIT " . MCC_KING_BATCH[2], [$now - MCC_KING_ENDORSED]);
    $seats = king_seats(array_column($spoken, 'resident'));
    foreach ($spoken as $a) {
        $seat = $seats[(int)$a['resident']] ?? null;
        $db->transaction(function () use ($db, $a, $seat): void {
            king_hold((int)$a['userid']);
            if ($db->exec('UPDATE `v4_king_acts` SET `state` = 3 WHERE `id` = ? AND `state` = 1', [(int)$a['id']]) === 1 && $seat !== null && $a['seat'] === '') {
                king_word((int)$a['userid'], 'endorsed');
                $db->exec("UPDATE `v4_king_acts` SET `state` = 3 WHERE `userid` = ? AND `resident` = ? AND `kind` = 'endorse' AND `state` = 1", [(int)$a['userid'], (int)$a['resident']]);       // one rise, once, however often it was said
            }
        });
    }
    return count($rows);
}

/** Something has changed for a player's climber. $seat: what they hold now, or null. */
function king_turn(int $player, array $r, ?array $seat, int $now, ?int $roll = null): void
{
    global $db;
    $k = king_hold($player);
    $who = (int)$r['climber'];
    $db->exec('UPDATE `v4_king_patrons` SET `looked` = ? WHERE `userid` = ?', [$now, $player]);
    if ($k['climber'] !== $who || $k['seat'] !== $r['seat'] || $k['seat_at'] !== (int)$r['seat_at']) {
        return;                                                              // the player has moved on in the meantime
    }
    $name = text_from_html((string)$r['name']);
    $link = "<a href='viewuser.php?u={$who}'>" . e($name) . '</a>';
    $see = " <a href='kingmaker.php'>The Kingmakers</a>";
    if ((int)$r['state'] !== 1) {
        king_end($k, 'gone');
        event_add($player, "{$link} has left the city, so you are behind nobody.{$see}");
        return;
    }
    if ((int)$r['laston'] <= $now - MCC_KING_IDLE) {
        king_end($k, 'left');
        return;
    }
    if ($seat === null) {
        $db->exec("UPDATE `v4_king_patrons` SET `seat` = '', `seat_at` = 0 WHERE `userid` = ?", [$player]);
        if ($k['done'] >= MCC_KING_KNOWN) {
            king_word($player, 'fell');
        }
        $db->insert('v4_king_past', ['userid' => $player, 'resident' => $who, 'how' => 'fell', 'seat' => '', 'at' => $now]);
        event_add($player, "{$link} has lost what they had. You were behind them, and people have noticed that too.{$see}");
        return;
    }
    $rank = ['' => 0, 'firm' => 1, 'gang' => 2, 'don' => 3];
    if ($rank[$seat['kind']] < ($rank[explode(':', $k['seat'])[0]] ?? 0)) {                  // they had more than this: it is a fall, and nobody is thanked for it
        $db->exec('UPDATE `v4_king_patrons` SET `seat` = ?, `seat_at` = ? WHERE `userid` = ?', [$seat['key'], $now, $player]);
        if ($k['done'] >= MCC_KING_KNOWN) {
            king_word($player, 'fell');
        }
        $db->insert('v4_king_past', ['userid' => $player, 'resident' => $who, 'how' => 'fell', 'seat' => '', 'at' => $now]);
        event_add($player, "{$link} has come down in the world, and is only {$seat['name_html']} now. You were behind them, and people have noticed that too.{$see}");
        return;
    }
    $carried = $k['done'] >= MCC_KING_KNOWN && $k['since'] <= $now - MCC_KING_SWITCH;
    $new = $k['seat'] !== $seat['key'];
    if ($carried && ($roll ?? random_int(1, 100)) <= king_risk((string)$r['temper'], $k, (int)$r['standing'])) {
        king_forgets($k, $who, $seat['name'], $link . ' has ' . ($new ? 'got there' : 'settled in') . ", as {$seat['name_html']}, and has forgotten who carried them. You know where everything is, though: for a fortnight you have a story about them that nobody else has.{$see}", $now);
        return;
    }
    $db->exec('UPDATE `v4_king_patrons` SET `seat` = ?, `seat_at` = ? WHERE `userid` = ?', [$seat['key'], $now, $player]);
    if (!$carried) {
        $new && event_add($player, "{$link} is {$seat['name_html']} now. You had not done enough for them yet for anybody to say it was your doing.{$see}");
        return;
    }
    if (!$new) {
        king_word($player, 'held');
        if (king_behind($k)) {
            king_owe($player, $who);
        }
        return;
    }
    $before = $db->value("SELECT 1 FROM `v4_king_past` WHERE `userid` = ? AND `resident` = ? AND `how` = 'rose' AND `at` > ? LIMIT 1", [$player, $who, $now - MCC_KING_AGAIN]) !== null;
    $db->insert('v4_king_past', ['userid' => $player, 'resident' => $who, 'how' => 'rose', 'seat' => substr($seat['name'], 0, 80), 'at' => $now]);
    if (!$before) {
        king_word($player, 'rose');
        king_owe($player, $who);
        king_note($who, "is {$seat['name']} now, and has not forgotten " . text_from_html((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$player])) . ', who carried them there', 2, $player, 'carried');
    }
    event_add($player, "{$link} is {$seat['name_html']} now, and has not forgotten who carried them." . ($before ? '' : ' They owe you one.') . $see);
}

/** The climber has let their patron down. */
function king_forgets(array $k, int $who, string $seat, string $told, int $now): void
{
    global $db;
    king_end($k, 'forgot', $seat);
    $db->exec('UPDATE `v4_king_patrons` SET `grudge` = ?, `grudge_at` = ? WHERE `userid` = ?', [$who, $now, $k['userid']]);
    $db->exec('DELETE FROM `v4_king_owed` WHERE `userid` = ? AND `resident` = ?', [$k['userid'], $who]);
    resident_bond($who, $k['userid'], -2, 'forgot');
    king_note($who, 'does not remember ' . text_from_html((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$k['userid']])) . ', who carried them to where they are', 2, $k['userid'], 'forgot');
    event_add($k['userid'], $told);
}

/** Once a day: what is old is cleared, a slice at a time. Whether that was the last of it. */
function king_tidy(?int $now = null): bool
{
    global $db;
    $now ??= time();
    $n = $db->exec('DELETE FROM `v4_king_heard` WHERE `day` < ? LIMIT 1000', [date('Y-m-d', $now - 5 * 86400)]);
    $n = max($n, $db->exec('DELETE FROM `v4_king_acts` WHERE `day` < ? AND `state` > 0 LIMIT 1000', [date('Y-m-d', $now - MCC_KING_KEEP)]));
    $n = max($n, $db->exec('DELETE FROM `v4_king_owed` WHERE `owed` = 0 AND `at` < ? LIMIT 1000', [$now - MCC_KING_KEEP]));
    return $n < 1000;
}

/** A player's account is deleted (staff_users.php), so its number may be somebody else's one day. */
function king_forget(int $player): void
{
    global $db;
    foreach (['v4_king_patrons', 'v4_king_acts', 'v4_king_owed', 'v4_king_past'] as $table) {
        $db->exec("DELETE FROM `{$table}` WHERE `userid` = ?", [$player]);
    }
    // and if it was a resident's: nobody is behind them any more
    $db->exec("UPDATE `v4_king_patrons` SET `climber` = 0, `since` = 0, `done` = 0, `called` = 0, `seat` = '', `seat_at` = 0 WHERE `climber` = ?", [$player]);
    $db->exec('DELETE FROM `v4_king_owed` WHERE `resident` = ?', [$player]);
}

/** They have gone: nobody is owed anything by somebody who is not here. */
resident_on_depart(function (int $id): void {
    global $db;
    $db->exec('DELETE FROM `v4_king_owed` WHERE `resident` = ?', [$id]);
});
