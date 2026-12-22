<?php
declare(strict_types=1);

/**
 * Running a gang: who is in it, what is in the vault, who it is at war with, what job it is planning.
 *
 * v2 read the gang when the page opened, checked against that, and then wrote. So two clicks together paid a member
 * twice, declared one war five times, or let two people into the last place. Everything here goes through gang_act():
 * it locks the players and gangs involved, reads them again, checks that the person acting still holds the role, and
 * only then does the work. If anything is not right, nothing happens and the reason comes back as a sentence.
 *
 * Names in `gangs`, and the lines in `gangevents`, are stored as HTML (v2 did, and other pages print them as they are).
 */
const MCC_GANG_PRICE = 500000;             // to found one
const MCC_GANG_START_RESPECT = 100;
const MCC_GANG_START_ROOM = 5;             // members a new gang can hold
const MCC_GANG_ROOM_PRICE = 100000;        // from the vault, for each extra place
const MCC_GANG_ROOM_AT_ONCE = 100;
const MCC_GANG_JOB_HOURS = 24;             // the hourly cron counts these down, then settles the job
const MCC_GANG_AGAIN = 6;                  // seconds before exactly the same order is taken as a new one, not a double click
const MCC_GANG_NAME = [2, 40];             // shortest and longest name, as typed
const MCC_GANG_TAG_MAX = 12;               // the width of the column, once stored
const MCC_GANG_TEXT_MAX = 2000;
const MCC_GANG_LETTER_MAX = 500;
const MCC_GANG_MAX = 2147483647;           // what a money column holds: more would be cut off, and lost

/** Refuse, with a sentence for the player. Undoes whatever the order had done so far. */
function gang_refuse(string $why): never
{
    throw new DomainException($why);
}

/** 'president', 'vice' or 'member'. A founder holds both offices until they name a vice-president. */
function gang_role(array $gang, int $userid): string
{
    return (int)$gang['gangPRESIDENT'] === $userid ? 'president' : ((int)$gang['gangVICEPRES'] === $userid ? 'vice' : 'member');
}

/** May somebody with this role give an order that needs $need: 'member', 'staff' (either office) or 'president'? */
function gang_may(string $role, string $need): bool
{
    return $need === 'member' || $role === 'president' || ($need === 'staff' && $role === 'vice');
}

/**
 * Carry out one order for a gang, or none of it.
 *
 * $do gets ($gang, $people, $gangs): the acting player's gang, then every player and gang named in $users and $gangs
 * (by id; missing if there is no such one), all locked and freshly read. Players are always locked before gangs, and each in order of number,
 * so two orders never wait on each other. It returns what the page needs to tell the story, or calls gang_refuse().
 *
 * Returns ['ok' => true, ...] or ['ok' => false, 'why' => sentence].
 */
function gang_act(int $gang, int $actor, string $need, callable $do, array $users = [], array $gangs = []): array
{
    global $db;
    try {
        return $db->transaction(function () use ($db, $gang, $actor, $need, $do, $users, $gangs) {
            $people = gang_lock('SELECT `userid`, `username`, `level`, `gang`, `daysingang`, `money`, `crystals`, `mailban` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$actor, ...$users]);
            $rows = gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$gang, ...$gangs]);
            if (!isset($rows[$gang], $people[$actor]) || (int)$people[$actor]['gang'] !== $gang) {
                gang_refuse('You are not in that gang any more.');
            }
            if (!gang_may(gang_role($rows[$gang], $actor), $need)) {
                gang_refuse($need === 'president' ? 'Only the president can do that.' : 'Only the president and the vice-president can do that.');
            }
            return ['ok' => true] + (array)$do($rows[$gang], $people, $rows);
        });
    } catch (DomainException $no) {
        return ['ok' => false, 'why' => $no->getMessage()];
    }
}

/** Rows by id, locked in order of id. $sql has %s where the ids go. */
function gang_lock(string $sql, string $key, array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_map('intval', $ids)));
    return array_column($db->all(sprintf($sql, implode(', ', array_fill(0, count($ids), '?'))), $ids), null, $key);
}

/** Money and crystals in words: "$1,000 and 5 crystals". */
function gang_sum(int $money, int $crystals): string
{
    $c = $crystals > 0 ? number_format($crystals) . ($crystals === 1 ? ' crystal' : ' crystals') : '';
    return $money > 0 ? money_formatter($money) . ($c !== '' ? " and {$c}" : '') : $c;
}

/** An amount as a player types it: "1,000" and "$1000" are both 1000; anything that is not a plain amount is -1. */
function gang_amount(string $typed): int
{
    $n = str_replace([',', '$', ' '], '', $typed);
    return $n === '' ? 0 : (preg_match('/^\d{1,10}$/', $n) ? (int)$n : -1);
}

/** Stored words (an announcement, a description, an application, a surrender) made safe to print, whichever page or version stored them. */
function gang_text(?string $stored): string
{
    return nl2br(e(gang_plain($stored)));
}

/** The same words as somebody typed them, for a text box. */
function gang_plain(?string $stored): string
{
    $text = (string)preg_replace('~<br\s*/?>~i', '', (string)$stored);
    return html_entity_decode(strip_tags($text), ENT_QUOTES, 'ISO-8859-1');
}

function gang_player_link(int $userid, string $username): string
{
    return "<a href='viewuser.php?u={$userid}'>" . e($username) . '</a>';
}

function gang_link(array $gang): string
{
    return "<a href='gangs.php?action=view&amp;ID={$gang['gangID']}'>" . e(gang_plain($gang['gangNAME'])) . '</a>';
}

/** Write a line in a gang's log. $html is HTML. */
function gang_log(int $gang, string $html): void
{
    global $db;
    $db->insert('gangevents', ['gevGANG' => $gang, 'gevTIME' => time(), 'gevTEXT' => $html]);
}

/**
 * Write the line for an order that could be repeated, such as a payment, refusing it if exactly the same line was
 * written a moment ago. The gang is locked when this is asked, so of five identical orders sent together one goes
 * through. The line has to name who gave the order.
 */
function gang_log_once(int $gang, string $html): void
{
    global $db;
    if ($db->value('SELECT 1 FROM `gangevents` WHERE `gevGANG` = ? AND `gevTIME` >= ? AND `gevTEXT` = ? LIMIT 1', [$gang, time() - MCC_GANG_AGAIN, $html]) !== null) {
        gang_refuse('You gave exactly that order a moment ago, and it went through. If you mean it twice, wait a few seconds.');
    }
    gang_log($gang, $html);
}

/** The gang's crest: a shield whose colours and pattern come from its number, with the letters of its tag or name on it. */
function gang_crest(int $gang, string $name, string $tag = '', int $size = 64): string
{
    $r = art_random($gang * 7919 + 13);
    $colours = [['#7A2E2B', '#C9A24B'], ['#24465C', '#C8CDD0'], ['#2F5140', '#D8CDA8'], ['#57406B', '#D3B26A'], ['#6B4A22', '#E2D6B8'], ['#3A3D45', '#C4574E'], ['#1F5A5A', '#E0A95A'], ['#74304F', '#D9D3C4']];
    [$field, $mark] = $colours[$r(0, count($colours) - 1)];
    $pattern = ['M6 34L32 16L58 34V46L32 28L6 46Z', 'M6 8L16 6L56 52L44 60Z', 'M26 0H38V72H26Z', 'M6 30H58V42H6Z', 'M32 0H60V34H32ZM4 34H32V72H4Z', 'M6 6H58V20H6Z'][$r(0, 5)];
    $words = preg_split('/[^A-Za-z0-9]+/', $tag !== '' ? $tag : $name, -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $letters = strtoupper(count($words) > 1 ? $words[0][0] . $words[1][0] : substr($words[0], 0, 2));
    $h = (int)round($size * 1.125);
    $id = 'crest' . $gang . '-' . $size;
    return "<svg class='crest' viewBox='0 0 64 72' width='{$size}' height='{$h}' aria-hidden='true'><clipPath id='{$id}'><path d='M6 6L32 2L58 6V38C58 54 46 64 32 70C18 64 6 54 6 38Z'/></clipPath>
<g clip-path='url(#{$id})'><path fill='{$field}' d='M0 0H64V72H0Z'/><path fill='{$mark}' opacity='.34' d='{$pattern}'/></g>
<path d='M6 6L32 2L58 6V38C58 54 46 64 32 70C18 64 6 54 6 38Z' fill='none' stroke='{$mark}' stroke-width='3'/><text x='32' y='43' text-anchor='middle' font-family='Big Shoulders,Arial Narrow,Impact,sans-serif' font-weight='900' font-size='27' fill='#F6F1E4'>{$letters}</text></svg>";
}

/* ---- reading ---- */

/** The gang, with the job it is planning (oc* columns, null when there is none). */
function gang_get(int $gang): ?array
{
    global $db;
    return $gang > 0 ? $db->row('SELECT `g`.*, `oc`.* FROM `gangs` AS `g` LEFT JOIN `orgcrimes` AS `oc` ON `g`.`gangCRIME` = `oc`.`ocID` WHERE `g`.`gangID` = ?', [$gang]) : null;
}

function gang_members(int $gang): array
{
    global $db;
    return $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`daysingang`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `c`.`cityname` FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location`
                     WHERE `u`.`gang` = ? ORDER BY `u`.`daysingang` DESC, `u`.`level` DESC, `u`.`userid`', [$gang]);
}

function gang_applications(int $gang): array
{
    global $db;
    return $db->all('SELECT `a`.`appID`, `a`.`appTEXT`, `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`money`, `u`.`gang`, `u`.`laston` FROM `applications` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`appUSER`
                     WHERE `a`.`appGANG` = ? ORDER BY `a`.`appID` LIMIT 100', [$gang]);
}

/** A gang's wars: each with 'them' (the other gang), 'ours' (we declared it), and the surrender offers from each side. */
function gang_wars(int $gang): array
{
    global $db;
    $wars = [];
    foreach ($db->all('SELECT `w`.*, `g`.`gangID`, `g`.`gangNAME`, `g`.`gangRESPECT` FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = IF(`w`.`warDECLARER` = ?, `w`.`warDECLARED`, `w`.`warDECLARER`)
                       WHERE `w`.`warDECLARER` = ? OR `w`.`warDECLARED` = ? ORDER BY `w`.`warTIME` DESC', [$gang, $gang, $gang]) as $w) {
        $wars[(int)$w['warID']] = ['id' => (int)$w['warID'], 'since' => (int)$w['warTIME'], 'ours' => (int)$w['warDECLARER'] === $gang, 'them' => $w, 'offered' => null, 'sent' => null];
    }
    if ($wars) {
        foreach ($db->all('SELECT * FROM `surrenders` WHERE `surTO` = ? OR `surWHO` = ?', [$gang, $gang]) as $s) {
            if (isset($wars[(int)$s['surWAR']])) {
                $wars[(int)$s['surWAR']][(int)$s['surTO'] === $gang ? 'offered' : 'sent'] = $s;
            }
        }
    }
    return array_values($wars);
}

/** Every war in the city, biggest gangs first. */
function gang_all_wars(): array
{
    global $db;
    return $db->all("SELECT `w`.*, `g1`.`gangNAME` AS `declarer`, `g1`.`gangRESPECT` AS `drespect`, `g2`.`gangNAME` AS `defender`, `g2`.`gangRESPECT` AS `frespect`
                     FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g1` ON `w`.`warDECLARER` = `g1`.`gangID` INNER JOIN `gangs` AS `g2` ON `w`.`warDECLARED` = `g2`.`gangID`
                     ORDER BY `g1`.`gangRESPECT` + `g2`.`gangRESPECT` DESC, `w`.`warID` LIMIT 100");
}

function gang_events(int $gang, int $limit = 10, int $offset = 0): array
{
    global $db;
    return $db->all('SELECT `gevTIME`, `gevTEXT` FROM `gangevents` WHERE `gevGANG` = ? ORDER BY `gevTIME` DESC, `gevID` DESC LIMIT ' . max(1, min($limit, 100)) . ' OFFSET ' . max(0, $offset), [$gang]);
}

/** The latest fights won by, or against, the people in the gang now. */
function gang_fights(int $gang, int $limit = 50): array
{
    global $db;
    $limit = max(1, min($limit, 100));
    $half = fn (string $side): string => "(SELECT `a`.`log_id` FROM `attacklogs` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`{$side}` WHERE `u`.`gang` = ? AND `a`.`result` = 'won' ORDER BY `a`.`log_id` DESC LIMIT {$limit})";
    return $db->all("SELECT `a`.`time`, `a`.`attacker`, `a`.`attacked`, `u1`.`username` AS `attackern`, `u1`.`gang` AS `attacker_gang`, `u2`.`username` AS `attackedn`
                     FROM ({$half('attacker')} UNION {$half('attacked')}) AS `f` INNER JOIN `attacklogs` AS `a` ON `a`.`log_id` = `f`.`log_id`
                     INNER JOIN `users` AS `u1` ON `u1`.`userid` = `a`.`attacker` INNER JOIN `users` AS `u2` ON `u2`.`userid` = `a`.`attacked` ORDER BY `a`.`log_id` DESC LIMIT {$limit}", [$gang, $gang]);
}

function gang_jobs(): array
{
    global $db;
    return $db->all('SELECT `ocID`, `ocNAME`, `ocUSERS`, `ocMINMONEY`, `ocMAXMONEY` FROM `orgcrimes` ORDER BY `ocUSERS`, `ocMAXMONEY`');
}

function gang_past_jobs(int $gang, int $limit = 10): array
{
    global $db;
    return $db->all('SELECT `oclID`, `ocCRIMEN`, `oclRESULT`, `oclMONEY`, `ocTIME` FROM `oclogs` WHERE `oclGANG` = ? ORDER BY `ocTIME` DESC, `oclID` DESC LIMIT ' . max(1, min($limit, 50)), [$gang]);
}

/** Gangs a war can be declared on: every other one there is no war with. */
function gang_rivals(int $gang): array
{
    global $db;
    return $db->all("SELECT `gangID`, `gangNAME`, `gangRESPECT` FROM `gangs` AS `g` WHERE `gangID` <> ? AND NOT EXISTS (SELECT 1 FROM `gangwars` AS `w` WHERE (`w`.`warDECLARER` = ? AND `w`.`warDECLARED` = `g`.`gangID`)
                     OR (`w`.`warDECLARED` = ? AND `w`.`warDECLARER` = `g`.`gangID`)) ORDER BY `gangRESPECT` DESC LIMIT 500", [$gang, $gang, $gang]);
}

/* ---- the vault ---- */

/** Stop a payment that the receiving column could not hold: the database would cut it off and the rest would vanish. */
function gang_check_room(int $has, int $more, string $who): void
{
    if ($has + $more > MCC_GANG_MAX) {
        gang_refuse("{$who} cannot hold that much more.");
    }
}

function gang_check_sum(int $money, int $crystals): void
{
    if ($money < 0 || $crystals < 0) {
        gang_refuse('Amounts are plain whole numbers.');
    }
    if ($money === 0 && $crystals === 0) {
        gang_refuse('That is nothing at all. Say how much.');
    }
}

function gang_donate(int $gang, int $userid, int $money, int $crystals): array
{
    return gang_act($gang, $userid, 'member', function (array $g, array $people) use ($gang, $userid, $money, $crystals) {
        gang_check_sum($money, $crystals);
        gang_check_room((int)$g['gangMONEY'], $money, 'The vault');
        gang_check_room((int)$g['gangCRYSTALS'], $crystals, 'The vault');
        if (!wallet_take($userid, 'money', $money) || !wallet_take($userid, 'crystals', $crystals)) {
            gang_refuse('You do not have that much on you.');
        }
        if (!vault_give($gang, $money, $crystals)) {
            gang_refuse('The vault would not open.');
        }
        gang_log_once($gang, gang_player_link($userid, $people[$userid]['username']) . ' put ' . gang_sum($money, $crystals) . ' in the vault.');
        return [];
    });
}

function gang_pay(int $gang, int $by, int $to, int $money, int $crystals): array
{
    return gang_act($gang, $by, 'staff', function (array $g, array $people) use ($gang, $by, $to, $money, $crystals) {
        gang_check_sum($money, $crystals);
        if ((int)($people[$to]['gang'] ?? 0) !== $gang) {
            gang_refuse('That player is not in your gang.');
        }
        gang_check_room((int)$people[$to]['money'], $money, 'They');
        gang_check_room((int)$people[$to]['crystals'], $crystals, 'They');
        if (!vault_take($gang, $money, $crystals)) {
            gang_refuse('The vault does not hold that much.');
        }
        wallet_give($to, 'money', $money);
        wallet_give($to, 'crystals', $crystals);
        $sum = gang_sum($money, $crystals);
        gang_log_once($gang, gang_player_link($to, $people[$to]['username']) . " was given {$sum} from the vault by " . gang_player_link($by, $people[$by]['username']) . '.');
        if ($to !== $by) {
            event_add($to, 'You were given ' . $sum . ' from your gang.');
        }
        return ['name' => $people[$to]['username'], 'sum' => $sum];
    }, [$to]);
}

/** The same amount to every member, or to nobody. (v2 paid down the list until the vault ran dry, so the last to join got nothing.) */
function gang_pay_all(int $gang, int $by, int $each): array
{
    $members = array_map(fn (array $m): int => (int)$m['userid'], gang_members($gang));
    return gang_act($gang, $by, 'staff', function (array $g, array $people) use ($gang, $by, $each) {
        gang_check_sum($each, 0);
        $paid = array_filter($people, fn (array $p): bool => (int)$p['gang'] === $gang);
        $total = $each * count($paid);
        if (!vault_take($gang, $total)) {
            gang_refuse('That is ' . money_formatter($total) . ' for ' . count($paid) . ' people, and the vault holds ' . money_formatter((int)$g['gangMONEY']) . '. Nobody was paid.');
        }
        gang_log_once($gang, gang_player_link($by, $people[$by]['username']) . ' paid every member ' . money_formatter($each) . ', ' . money_formatter($total) . ' in all.');
        foreach ($paid as $id => $p) {
            gang_check_room((int)$p['money'], $each, $p['username']);
            wallet_give($id, 'money', $each);
            if ($id !== $by) {
                event_add($id, 'You were given ' . money_formatter($each) . ' from your gang.');
            }
        }
        return ['count' => count($paid), 'total' => $total];
    }, $members);
}

function gang_buy_room(int $gang, int $by, int $places): array
{
    global $db;
    return gang_act($gang, $by, 'staff', function (array $g, array $people) use ($db, $gang, $by, $places) {
        if ($places < 1 || $places > MCC_GANG_ROOM_AT_ONCE) {
            gang_refuse('Buy between 1 and ' . MCC_GANG_ROOM_AT_ONCE . ' places at a time.');
        }
        $cost = $places * MCC_GANG_ROOM_PRICE;
        if (!vault_take($gang, $cost)) {
            gang_refuse('That costs ' . money_formatter($cost) . ' and the vault holds ' . money_formatter((int)$g['gangMONEY']) . '.');
        }
        gang_log_once($gang, gang_player_link($by, $people[$by]['username']) . " bought room for {$places} more, for " . money_formatter($cost) . '.');
        $db->exec('UPDATE `gangs` SET `gangCAPACITY` = `gangCAPACITY` + ? WHERE `gangID` = ?', [$places, $gang]);
        return ['cost' => $cost, 'room' => (int)$g['gangCAPACITY'] + $places];
    });
}

/* ---- people ---- */

/** Take in an applicant, or turn them away. */
function gang_answer_application(int $gang, int $by, int $app, bool $accept): array
{
    global $db;
    // who it is from, so that their row can be locked first; everything is checked again once it is
    $who = (int)$db->value('SELECT `appUSER` FROM `applications` WHERE `appID` = ? AND `appGANG` = ?', [$app, $gang], 0);
    return gang_act($gang, $by, 'staff', function (array $g, array $people) use ($db, $gang, $by, $app, $accept, $who) {
        if ($who === 0 || !isset($people[$who]) || $db->exec('DELETE FROM `applications` WHERE `appID` = ? AND `appGANG` = ? AND `appUSER` = ?', [$app, $gang, $who]) !== 1) {
            gang_refuse('That application is not there any more. Somebody may have answered it already.');
        }
        $by_link = gang_player_link($by, $people[$by]['username']);
        $who_link = gang_player_link($who, $people[$who]['username']);
        if (!$accept) {
            event_add($who, "Your application to join the {$g['gangNAME']} gang was declined");
            gang_log($gang, "{$by_link} turned down {$who_link}'s application.");
            return ['name' => $people[$who]['username']];
        }
        if ((int)$people[$who]['gang'] !== 0) {
            gang_refuse('They are in a gang already.');
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]) >= (int)$g['gangCAPACITY']) {
            gang_refuse('The gang is full. Buy more room first.');
        }
        $db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` = ?', [$gang, $who]);
        $db->exec('DELETE FROM `applications` WHERE `appUSER` = ?', [$who]);        // they have a gang now; other gangs need not answer
        event_add($who, "Your application to join the {$g['gangNAME']} gang was accepted, Congrats!");
        gang_log($gang, "{$by_link} let {$who_link} in.");
        return ['name' => $people[$who]['username']];
    }, $who > 0 ? [$who] : []);
}

/** Take somebody out of the gang, and out of the vice-president's chair if they were in it. */
function gang_remove(array $g, int $who): void
{
    global $db;
    $db->exec('UPDATE `users` SET `gang` = 0, `daysingang` = 0 WHERE `userid` = ? AND `gang` = ?', [$who, (int)$g['gangID']]);
    $db->exec('UPDATE `gangs` SET `gangVICEPRES` = 0 WHERE `gangID` = ? AND `gangVICEPRES` = ?', [(int)$g['gangID'], $who]);
}

function gang_kick(int $gang, int $by, int $who): array
{
    return gang_act($gang, $by, 'staff', function (array $g, array $people) use ($gang, $by, $who) {
        if ((int)($people[$who]['gang'] ?? 0) !== $gang) {
            gang_refuse('That player is not in your gang.');
        }
        if ($who === (int)$g['gangPRESIDENT']) {
            gang_refuse('The president cannot be kicked.');
        }
        if ($who === $by) {
            gang_refuse('You cannot kick yourself. Hand over your office, then leave.');
        }
        gang_remove($g, $who);
        $by_link = gang_player_link($by, $people[$by]['username']);
        event_add($who, "You were kicked out of {$g['gangNAME']} by {$by_link}");
        gang_log($gang, gang_player_link($who, $people[$who]['username']) . " was kicked out by {$by_link}.");
        return ['name' => $people[$who]['username']];
    }, [$who]);
}

function gang_leave(int $gang, int $userid): array
{
    return gang_act($gang, $userid, 'member', function (array $g, array $people) use ($gang, $userid) {
        if (gang_role($g, $userid) !== 'member') {
            gang_refuse('You hold office. Hand it to somebody else first, then leave.');
        }
        gang_remove($g, $userid);
        gang_log($gang, gang_player_link($userid, $people[$userid]['username']) . ' left the gang.');
        return [];
    });
}

/** Give an office to a member. $office is 'president' (the president only) or 'vice' (either of the two may name one). */
function gang_appoint(int $gang, int $by, int $who, string $office): array
{
    global $db;
    [$column, $need, $word] = $office === 'president' ? ['gangPRESIDENT', 'president', 'presidency'] : ['gangVICEPRES', 'staff', 'vice-presidency'];
    return gang_act($gang, $by, $need, function (array $g, array $people) use ($db, $gang, $by, $who, $column, $word) {
        if ((int)($people[$who]['gang'] ?? 0) !== $gang) {
            gang_refuse('That player is not in your gang.');
        }
        if ((int)$g[$column] === $who) {
            gang_refuse('They hold that office already.');
        }
        $db->exec("UPDATE `gangs` SET `{$column}` = ? WHERE `gangID` = ?", [$who, $gang]);
        event_add($who, "You were transferred {$word} of {$g['gangNAME']}.");
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . " gave the {$word} to " . gang_player_link($who, $people[$who]['username']) . '.');
        return ['name' => $people[$who]['username']];
    }, [$who]);
}

/** A letter to everybody else in the gang. Stored the way the mailbox stores its own. */
function gang_write_all(int $gang, int $by, string $text): array
{
    global $db;
    $members = array_map(fn (array $m): int => (int)$m['userid'], gang_members($gang));
    return gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $text) {
        if ((int)$people[$by]['mailban'] > 0) {
            gang_refuse('You are banned from sending mail, and this is mail.');
        }
        if ($text === '' || strlen($text) >= MCC_GANG_LETTER_MAX) {
            gang_refuse('Write something, in fewer than ' . MCC_GANG_LETTER_MAX . ' characters.');
        }
        $to = array_filter($people, fn (array $p): bool => (int)$p['gang'] === $gang && (int)$p['userid'] !== $by);
        if (!$to) {
            gang_refuse('There is nobody else in the gang to write to.');
        }
        $words = e($text);
        if ($db->value('SELECT 1 FROM `mail` WHERE `mail_from` = ? AND `mail_to` = ? AND `mail_time` >= ? AND `mail_text` = ? LIMIT 1', [$by, array_key_first($to), time() - MCC_GANG_AGAIN, $words]) !== null) {
            gang_refuse('That letter went out a moment ago.');
        }
        foreach ($to as $id => $p) {
            $db->insert('mail', ['mail_read' => 0, 'mail_from' => $by, 'mail_to' => $id, 'mail_time' => time(), 'mail_subject' => 'This is a mass mail from your gang', 'mail_text' => $words]);
            $db->exec('UPDATE `users` SET `new_mail` = `new_mail` + 1 WHERE `userid` = ?', [$id]);
        }
        return ['count' => count($to)];
    }, $members);
}

/* ---- wars ---- */

function gang_war_between(int $a, int $b): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `gangwars` WHERE (`warDECLARER` = ? AND `warDECLARED` = ?) OR (`warDECLARER` = ? AND `warDECLARED` = ?) LIMIT 1', [$a, $b, $b, $a]) !== null;
}

function gang_declare(int $gang, int $by, int $on): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g, array $people, array $gangs) use ($db, $gang, $by, $on) {
        if ($on === $gang) {
            gang_refuse('You cannot declare war on your own gang.');
        }
        if (!isset($gangs[$on])) {
            gang_refuse('There is no such gang.');
        }
        if (gang_war_between($gang, $on)) {
            gang_refuse('You are at war with them already.');
        }
        $db->insert('gangwars', ['warDECLARER' => $gang, 'warDECLARED' => $on, 'warTIME' => time()]);
        $line = gang_link($g) . ' declared war on ' . gang_link($gangs[$on]);
        gang_log($gang, $line);
        gang_log($on, $line);
        $them = gang_plain($gangs[$on]['gangNAME']);
        wire_post('gang', $by, 'led ' . gang_plain($g['gangNAME']) . ' to war with ' . $them);
        return ['name' => $them];
    }, [], [$on]);
}

/** Which gang is on the other side of one of $gang's wars, or 0 if that war is not theirs or is over. */
function gang_war_against(int $gang, int $war): int
{
    global $db;
    $w = $db->row('SELECT `warDECLARER`, `warDECLARED` FROM `gangwars` WHERE `warID` = ? AND (`warDECLARER` = ? OR `warDECLARED` = ?)', [$war, $gang, $gang]);
    return $w === null ? 0 : ((int)$w['warDECLARER'] === $gang ? (int)$w['warDECLARED'] : (int)$w['warDECLARER']);
}

function gang_offer_surrender(int $gang, int $by, int $war, string $words): array
{
    global $db;
    $them = gang_war_against($gang, $war);
    return gang_act($gang, $by, 'president', function (array $g, array $people, array $gangs) use ($db, $gang, $war, $words, $them) {
        if ($them === 0 || !isset($gangs[$them]) || gang_war_against($gang, $war) !== $them) {
            gang_refuse('That is not a war of yours, or it is over.');
        }
        if ($db->value('SELECT 1 FROM `surrenders` WHERE `surWAR` = ? AND `surWHO` = ? LIMIT 1', [$war, $gang]) !== null) {
            gang_refuse('You have offered already. It is up to them now.');
        }
        $db->insert('surrenders', ['surWAR' => $war, 'surWHO' => $gang, 'surTO' => $them, 'surMSG' => gang_fit($words, 255)]);
        $line = gang_link($g) . ' have asked to surrender the war against ' . gang_link($gangs[$them]);
        gang_log($gang, $line);
        gang_log($them, $line);
        return ['name' => gang_plain($gangs[$them]['gangNAME'])];
    }, [], $them > 0 ? [$them] : []);
}

/** Accept an offer to surrender, which ends the war, or refuse it, which does not. */
function gang_answer_surrender(int $gang, int $by, int $offer, bool $accept): array
{
    global $db;
    $them = (int)$db->value('SELECT `surWHO` FROM `surrenders` WHERE `surID` = ? AND `surTO` = ?', [$offer, $gang], 0);
    return gang_act($gang, $by, 'president', function (array $g, array $people, array $gangs) use ($db, $gang, $offer, $accept, $them) {
        $s = $db->row('SELECT `surWAR` FROM `surrenders` WHERE `surID` = ? AND `surTO` = ? AND `surWHO` = ? FOR UPDATE', [$offer, $gang, $them]);
        if ($s === null || !isset($gangs[$them]) || gang_war_against($gang, (int)$s['surWAR']) !== $them) {
            gang_refuse('That offer is not there any more.');
        }
        if ($accept) {
            $db->exec('DELETE FROM `surrenders` WHERE `surWAR` = ?', [(int)$s['surWAR']]);
            $db->exec('DELETE FROM `gangwars` WHERE `warID` = ?', [(int)$s['surWAR']]);
            $line = gang_link($g) . ' have accepted the surrender from ' . gang_link($gangs[$them]) . ', the war is over!';
        } else {
            $db->exec('DELETE FROM `surrenders` WHERE `surID` = ?', [$offer]);
            $line = gang_link($g) . ' have refused the surrender from ' . gang_link($gangs[$them]) . '. The war goes on.';
        }
        gang_log($gang, $line);
        gang_log($them, $line);
        return ['name' => gang_plain($gangs[$them]['gangNAME'])];
    }, [], $them > 0 ? [$them] : []);
}

/* ---- organised crime ---- */

function gang_start_job(int $gang, int $by, int $job): array
{
    global $db;
    return gang_act($gang, $by, 'staff', function (array $g, array $people) use ($db, $gang, $by, $job) {
        if ((int)$g['gangCRIME'] !== 0) {
            gang_refuse('Your gang is planning a job already.');
        }
        $oc = $db->row('SELECT `ocID`, `ocNAME`, `ocUSERS` FROM `orgcrimes` WHERE `ocID` = ?', [$job]);
        if ($oc === null) {
            gang_refuse('There is no such job.');
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]) < (int)$oc['ocUSERS']) {
            gang_refuse("That job takes {$oc['ocUSERS']} people. You do not have them.");
        }
        $db->exec('UPDATE `gangs` SET `gangCRIME` = ?, `gangCHOURS` = ? WHERE `gangID` = ?', [$job, MCC_GANG_JOB_HOURS, $gang]);
        $name = gang_plain($oc['ocNAME']);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' started planning a job: ' . e($name) . '.');
        return ['name' => $name];
    });
}

/* ---- the gang itself ---- */

/** Typed words made ready to store in a column that prints as it is: escaped, and never cut in the middle of an entity. */
function gang_fit(string $typed, int $width): string
{
    while (strlen(e($typed)) > $width) {
        $typed = substr($typed, 0, -1);
    }
    return e($typed);
}

/** Why a name will not do, or '' if it will. */
function gang_name_wrong(string $name, int $gang = 0): string
{
    global $db;
    [$min, $max] = MCC_GANG_NAME;
    if (strlen($name) < $min || strlen($name) > $max || !preg_match('/[A-Za-z0-9\xC0-\xFF]/', $name) || preg_match('/[\x00-\x1F]/', $name)) {
        return "A gang needs a name of {$min} to {$max} characters.";
    }
    if (($why = staff_name_taken($name)) !== '') {
        return $why;
    }
    return $db->value('SELECT 1 FROM `gangs` WHERE `gangNAME` = ? AND `gangID` <> ? LIMIT 1', [e($name), $gang]) !== null ? 'There is a gang of that name already.' : '';
}

/** One request at a time chooses a gang name, so two gangs cannot take the same one at the same moment. */
function gang_name_lock(callable $work): array
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK('mcc_gang_name', 10)") !== 1) {
        return ['ok' => false, 'why' => 'The registry is busy. Try again.'];
    }
    try {
        return $work();
    } finally {
        $db->run("SELECT RELEASE_LOCK('mcc_gang_name')");
    }
}

function gang_rename(int $gang, int $by, string $name): array
{
    global $db;
    return gang_name_lock(fn (): array => gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $name) {
        $wrong = gang_name_wrong($name, $gang);
        if ($wrong !== '') {
            gang_refuse($wrong);
        }
        if (gang_plain($g['gangNAME']) === $name) {
            gang_refuse('It is called that already.');
        }
        $db->exec('UPDATE `gangs` SET `gangNAME` = ? WHERE `gangID` = ?', [e($name), $gang]);
        $db->exec("UPDATE `forum_forums` SET `ff_name` = ? WHERE `ff_auth` = 'gang' AND `ff_owner` = ?", [e($name), $gang]);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . " renamed the gang from {$g['gangNAME']} to " . e($name) . '.');
        return [];
    }));
}

/** Change the tag, the description or the announcement. */
function gang_write(int $gang, int $by, string $what, string $text): array
{
    global $db;
    $column = ['tag' => 'gangPREF', 'desc' => 'gangDESC', 'ament' => 'gangAMENT'][$what];
    return gang_act($gang, $by, 'president', function () use ($db, $gang, $what, $text, $column) {
        if ($what === 'tag') {
            if (strlen(e($text)) > MCC_GANG_TAG_MAX) {
                gang_refuse('A tag is ' . MCC_GANG_TAG_MAX . ' characters at most.');
            }
            if (($why = staff_name_taken($text)) !== '') {
                gang_refuse($why);
            }
            $store = e($text);
        } else {
            if (strlen($text) > MCC_GANG_TEXT_MAX) {
                gang_refuse('Keep it under ' . number_format(MCC_GANG_TEXT_MAX) . ' characters.');
            }
            $store = nl2br(e($text));
        }
        $db->exec("UPDATE `gangs` SET `{$column}` = ? WHERE `gangID` = ?", [$store, $gang]);
        return [];
    });
}

/** The gang's own forum, made the first time somebody opens it. Returns its id. */
function gang_forum(array $g): int
{
    global $db;
    $gang = (int)$g['gangID'];
    return (int)$db->transaction(function () use ($db, $gang) {
        $name = (string)$db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang], '');
        $f = $db->row("SELECT `ff_id`, `ff_name` FROM `forum_forums` WHERE `ff_auth` = 'gang' AND `ff_owner` = ? ORDER BY `ff_id` LIMIT 1", [$gang]);
        if ($f === null) {
            return $db->insert('forum_forums', ['ff_name' => $name, 'ff_desc' => '', 'ff_lp_poster_name' => 'N/A', 'ff_lp_t_name' => 'N/A', 'ff_auth' => 'gang', 'ff_owner' => $gang]);
        }
        if ($f['ff_name'] !== $name) {
            $db->exec('UPDATE `forum_forums` SET `ff_name` = ? WHERE `ff_id` = ?', [$name, (int)$f['ff_id']]);
        }
        return (int)$f['ff_id'];
    });
}

/** Found a gang: made and paid for together, by a player who is in none and has the money at that moment. */
function gang_found(int $userid, string $name, string $desc): array
{
    global $db;
    return gang_name_lock(function () use ($db, $userid, $name, $desc): array {
        try {
            return $db->transaction(function () use ($db, $userid, $name, $desc) {
                $me = $db->row('SELECT `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
                if ($me === null || (int)$me['gang'] !== 0) {
                    gang_refuse('You are in a gang already.');
                }
                $wrong = gang_name_wrong($name);
                if ($wrong !== '') {
                    gang_refuse($wrong);
                }
                if (strlen($desc) > MCC_GANG_TEXT_MAX) {
                    gang_refuse('Keep the description under ' . number_format(MCC_GANG_TEXT_MAX) . ' characters.');
                }
                if (!wallet_take($userid, 'money', MCC_GANG_PRICE)) {
                    gang_refuse('You need ' . money_formatter(MCC_GANG_PRICE) . ' in cash.');
                }
                $id = $db->insert('gangs', ['gangNAME' => e($name), 'gangDESC' => nl2br(e($desc)), 'gangRESPECT' => MCC_GANG_START_RESPECT, 'gangPRESIDENT' => $userid, 'gangVICEPRES' => $userid,
                    'gangCAPACITY' => MCC_GANG_START_ROOM, 'gangAMENT' => '']);
                $db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` = ?', [$id, $userid]);
                $db->exec('DELETE FROM `applications` WHERE `appUSER` = ?', [$userid]);
                wire_post('gang', $userid, "founded a gang: {$name}");
                return ['ok' => true, 'id' => $id];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        }
    });
}

/**
 * Close the gang for good. A president can never leave (somebody has to hold the office), so without this a player
 * who founds a gang and is alone in it could never be out of it. Only when nobody else is in it and the vault is empty.
 */
function gang_disband(int $gang, int $by): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g) use ($db, $gang, $by) {
        if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]) > 1) {
            gang_refuse('There are others in the gang. Hand it to one of them and leave.');
        }
        if ((int)$g['gangMONEY'] > 0 || (int)$g['gangCRYSTALS'] > 0) {
            gang_refuse('There is something left in the vault. Take it out first.');
        }
        $db->exec('UPDATE `users` SET `gang` = 0, `daysingang` = 0 WHERE `userid` = ?', [$by]);
        $db->exec('DELETE FROM `gangwars` WHERE `warDECLARER` = ? OR `warDECLARED` = ?', [$gang, $gang]);
        $db->exec('DELETE FROM `surrenders` WHERE `surWHO` = ? OR `surTO` = ?', [$gang, $gang]);
        $db->exec('DELETE FROM `applications` WHERE `appGANG` = ?', [$gang]);
        $db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$gang]);
        return ['name' => gang_plain($g['gangNAME'])];
    });
}
