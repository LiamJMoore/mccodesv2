<?php
declare(strict_types=1);

/**
 * LMCodes: double agents. Somebody leaves their own gang, is taken into another by its own people, and writes home.
 *
 * THE SPY IS REALLY A MEMBER. Getting in goes through the ordinary application, getting out through the ordinary door, and
 * while they are inside they are in one gang, that one. What is kept here is only who they are really working for. They were
 * asked by their gang, which puts the purse aside in advance, or hired by Mrs Ambler the stationer, who pays out of her own
 * pocket and only ever sends people into gangs run by residents.
 *
 * WHAT IS PASSED ON is put together by spy_facts() from what any member could see: the vault in rough words, a war, a move on
 * a block, a block's standing orders, a treaty. Nothing anybody has written is ever read for it.
 *
 * EVERY REPORT LEAVES TRACES, and a trace is true: one thing about whoever left it, and the list of members it was true of at
 * that moment (`fits`). A member of the gang sees the clue and works it out; the spy sees how many others it could have been.
 * Traces go cold after MCC_SPY_WARM days, so patience is the way to stay. The gang's side is in SpiesDesk.php.
 *
 * A SPY CANNOT TOUCH THE VAULT: gang_act() asks spy_hands_off() before any order that spends or decides, and the refusal is
 * seen by the spy alone. A purse is capped, comes out of the sender's own vault, and what is not earned goes back.
 *
 * MONEY. A point is worth MCC_SPY_POINT percent of a day's work (days_share), twice that after two weeks inside. Played out against
 * a residents' desk, sixty times each: a careful letter a day is 22 points in a fortnight, passing on everything that is said is 41.
 * With the days before and after, that is 3% and 5% of an ordinary day for each day: $250 and $450 at level 5, $1,600 and $2,900 at
 * level 20, $12,000 and $22,000 at level 50, before anybody is caught. Doing nothing for the house, 4 in 10 careful ones were, and
 * 7 in 10 of the others; with a good week's work behind them, next to none and 4 in 10. Only Mrs Ambler's money is new money.
 */
const MCC_SPY_LEVEL = 5;                   // to be sent or hired
const MCC_SPY_ASK_DAYS = 3;                // how long somebody has to answer when they are asked to go
const MCC_SPY_DOOR_DAYS = 6;               // and to get themselves taken in
const MCC_SPY_REST_DAYS = 4;               // between one time and the next
const MCC_SPY_KEPT_DAYS = 7;               // how long your own gang keeps your place afterwards
const MCC_SPY_SIZE = 4;                    // members a gang must have to be worth it, and to give anybody a chance of hiding
const MCC_SPY_MOST = 2;                    // agents one gang can have out at once, and strangers one gang can have in it
const MCC_SPY_PURSE = 100;                 // the most a purse can be, in percent of a day's work at the agent's level
const MCC_SPY_POINT = 1.2;                 // what a point pays, the same way
const MCC_SPY_LONG = 14;                   // days inside after which the pay has doubled and stops growing
const MCC_SPY_EVERY = 20 * 3600;           // from one report to the next
const MCC_SPY_STALE = 4 * 86400;           // before the same kind of news is news again
const MCC_SPY_WARM = 8 * 86400;            // how long a trace is any use
const MCC_SPY_ENERGY = [10, 35];           // percent of energy for a report, and for one made carefully, which leaves one trace fewer
const MCC_SPY_ASKING = 15;                 // percent of energy to ask around about something you were told
const MCC_SPY_TALK = [30 * 3600, 60 * 3600];   // from one thing said over a glass to the next
const MCC_SPY_TOLD = 2;                    // points for passing on something you were told
const MCC_SPY_SLIP = [4 * 86400, 3 * 86400];   // after this long inside you leave a trace without writing at all, and again every so often
const MCC_SPY_STRANGER = 72 * 3600;        // somebody who turned their coat keeps away from the vault this long
const MCC_SPY_KINDS = [
    'vault' => ['name' => 'The vault', 'icon' => 'vault', 'points' => 1, 'traces' => 1, 'line' => 'How much is in it, near enough'],
    'roster' => ['name' => 'Who turns out', 'icon' => 'users', 'points' => 1, 'traces' => 1, 'line' => 'Their wars, who does the fighting, how many are about'],
    'plan' => ['name' => 'What they are planning', 'icon' => 'clock', 'points' => 2, 'traces' => 2, 'line' => 'The job, and whose block they are leaning on next'],
    'block' => ['name' => 'How a block is held', 'icon' => 'map', 'points' => 3, 'traces' => 2, 'line' => 'Its standing orders and its grip, which nobody outside can see'],
    'pact' => ['name' => 'What they have signed', 'icon' => 'news', 'points' => 3, 'traces' => 2, 'line' => 'Their treaties, the quiet ones too'],
];
/** The same thing told three ways. {day} is filled in once for all three. */
const MCC_SPY_BAITS = [
    'van' => ['name' => 'How the takings travel', 'say' => 'The takings go out on {day}, in %s.', 'ways' => ['a baker\'s van', 'a hearse', 'the back of a coal lorry']],
    'safe' => ['name' => 'Where the second safe is', 'say' => 'There is a second safe, and it is %s.', 'ways' => ['behind the piano', 'under the coal', 'in the ice room']],
    'guest' => ['name' => 'Who is coming to supper', 'say' => 'Somebody is coming on {day} to sit down with the president, from %s.', 'ways' => ['the harbour office', 'the racecourse', 'the north line']],
];

function spy_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/spies/words.php';
}

/* ---- reading ---- */

/** What somebody is in the middle of: their row in v4_spies, or null. Residents with nothing to hide are not in it. */
function spy_live(int $userid, bool $lock = false): ?array
{
    global $db;
    return $db->row("SELECT * FROM `v4_spies` WHERE `userid` = ? AND `live` = 1 AND `role` = 'spy'" . ($lock ? ' FOR UPDATE' : ''), [$userid]);
}

/** Everybody in a gang, with what a trace can be about. One query. */
function spy_members(int $gang): array
{
    global $db;
    return array_column($db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`daysingang`, `u`.`laston`, `u`.`user_level`, `u`.`location`, `c`.`cityname`, `g`.`gangPRESIDENT` = `u`.`userid` AS `boss`,
        (`g`.`gangVICEPRES` = `u`.`userid` OR EXISTS (SELECT 1 FROM `v4_gang_posts` AS `p` WHERE `p`.`userid` = `u`.`userid` AND `p`.`gang` = `u`.`gang`)) AS `ranked`,
        EXISTS (SELECT 1 FROM `v4_blocks` AS `b` WHERE `b`.`userid` = `u`.`userid`) AS `street`
        FROM `users` AS `u` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` WHERE `u`.`gang` = ? ORDER BY `u`.`daysingang` DESC, `u`.`userid`', [$gang]), null, 'userid');
}

/** Whoever the traces could be of: the numbers that are in every one of these lists, out of those who are still in the gang. The president is nobody's suspect. */
function spy_fits(array $traces, array $members): array
{
    $in = array_map('intval', array_keys(array_filter($members, fn (array $m): bool => (int)$m['boss'] === 0)));
    foreach ($traces as $t) {
        $in = array_values(array_intersect($in, array_map('intval', explode(',', (string)$t['fits']))));
    }
    return $in;
}

/** The traces one agent has left that are still warm. */
function spy_own_traces(int $spy, ?int $now = null): array
{
    global $db;
    $now ??= time();
    return $db->all('SELECT * FROM `v4_spy_traces` WHERE `spy` = ? AND `at` > ? AND `at` <= ? ORDER BY `at` DESC', [$spy, $now - MCC_SPY_WARM, $now]);
}

/** What the points are worth now. $how: 'home' is out in good time, 'gone' was shown the door, 'ran' left with the chairs already out. */
function spy_worth(array $m, string $how = 'home', ?int $now = null): int
{
    if (!in_array($how, ['home', 'folded', 'gone', 'ran'], true) || (int)$m['points'] === 0) {
        return 0;
    }
    $long = in_array($how, ['home', 'folded'], true) ? 1 + min(MCC_SPY_LONG, max(0, (($now ?? time()) - (int)$m['joined']) / 86400)) / MCC_SPY_LONG : ($how === 'ran' ? 0.5 : 1);
    $pay = days_share(MCC_SPY_POINT * (int)$m['points'] * $long, (int)$m['level']);
    return (int)$m['home'] > 0 ? min((int)$m['purse'], $pay) : $pay;
}

/** Is this somebody who is in the gang for another, or was until a moment ago? They give no orders there that spend or decide. gang_act() asks. */
function spy_hands_off(int $userid, int $gang): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_spies` WHERE `userid` = ? AND `target` = ? AND `role` = 'spy' AND ((`live` = 1 AND `state` IN ('out', 'in')) OR (`how` = 'stayed' AND `ended` > ?)) LIMIT 1", [$userid, $gang, time() - MCC_SPY_STRANGER]) !== null;
}

/* ---- sending somebody ---- */

/** Has somebody a job on already, or only just come back from one? */
function spy_busy(int $userid): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_spies` WHERE `userid` = ? AND (`live` = 1 OR (`role` = 'spy' AND `how` <> 'refused' AND `ended` > ?)) LIMIT 1", [$userid, time() - MCC_SPY_REST_DAYS * 86400]) !== null;
}

/** Why this person cannot go into that gang, or null. $target is its row in gangs, with 'size' and 'inside' (strangers there already). */
function spy_bar(array $who, array $target, bool $busy): ?string
{
    return match (true) {
        (int)$who['level'] < MCC_SPY_LEVEL => 'It takes level ' . MCC_SPY_LEVEL . ' to keep a straight face that long.',
        $busy => 'You have a job on, or only just had one. A face needs ' . MCC_SPY_REST_DAYS . ' days to be forgotten.',
        (int)$target['size'] < MCC_SPY_SIZE => 'There are not ' . MCC_SPY_SIZE . ' people in that gang. There would be nobody to hide behind.',
        (int)$target['inside'] >= MCC_SPY_MOST => 'That house has enough strangers in it already.',
        (int)$target['gangPRESIDENT'] > 0 && accounts_shared([(int)$who['userid'], (int)$target['gangPRESIDENT']]) !== [] => 'Not that one. They would know the handwriting.',
        default => null,
    };
}

/** A gang to go into, with what spy_bar() wants to know. */
function spy_target(int $gang): ?array
{
    global $db;
    return $db->row("SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPRESIDENT`, `g`.`gangCAPACITY`, (SELECT COUNT(*) FROM `users` WHERE `gang` = `g`.`gangID`) AS `size`,
        (SELECT COUNT(*) FROM `v4_spies` WHERE `target` = `g`.`gangID` AND `live` = 1 AND `role` = 'spy') AS `inside`, (SELECT `charter` FROM `v4_resident_gangs` WHERE `gang` = `g`.`gangID`) AS `charter` FROM `gangs` AS `g` WHERE `g`.`gangID` = ?", [$gang]);
}

/** Ask a member to go into a rival gang. The purse leaves the vault now, within whatever limit the asker's rank has. */
function spy_ask(int $gang, int $by, int $who, int $target, int $purse): array
{
    global $db;
    return gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs, array $powers) use ($db, $gang, $by, $who, $target, $purse): array {
        if ($who === $by || (int)($people[$who]['gang'] ?? 0) !== $gang) {
            gang_refuse('Ask somebody else in your own gang.');
        }
        if ($target === $gang || !isset($gangs[$target])) {
            gang_refuse('There is no such gang to go into.');
        }
        if (gang_role($g, $who) !== 'member') {
            gang_refuse('Everybody in the city knows that face. Send somebody without an office.');
        }
        if (resident_named($people[$who]['username'])) {
            gang_refuse('They are honest people, and would tell the first person who asked.');
        }
        // Somebody who is in this gang for another cannot take the job, and must not be given away by a refusal: the asking goes
        // out as it always does, and comes back as a no some hours later. The same for a face that is still too well remembered.
        $busy = spy_busy($who);
        $why = spy_bar($people[$who], spy_target($target) ?? ['size' => 0, 'inside' => 0, 'gangPRESIDENT' => 0], false);
        if ($why !== null) {
            gang_refuse($why);
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_spies` WHERE `home` = ? AND (`live` = 1 OR `state` = 'asked')", [$gang], 0) >= MCC_SPY_MOST) {
            gang_refuse('You have ' . MCC_SPY_MOST . ' out already. More than that and it is a parade.');
        }
        if ($db->value("SELECT 1 FROM `v4_spies` WHERE `home` = ? AND `target` = ? AND (`live` = 1 OR `state` = 'asked')", [$gang, $target]) !== null) {
            gang_refuse('You have somebody in there, or on their way.');
        }
        $most = days_share(MCC_SPY_PURSE, (int)$people[$who]['level']);
        if ($purse < 0 || $purse > $most) {
            gang_refuse('The most you can put up for them is ' . money_formatter($most) . '.');
        }
        if ($purse > 0) {
            if (!gang_can($powers, 'vault')) {
                gang_refuse('Your rank does not cover the vault. Send them for nothing, or ask the president.');
            }
            gang_spend($gang, $by, $powers, $purse, 0);
            if (!vault_take($gang, $purse)) {
                gang_refuse('The vault does not hold that much.');
            }
        }
        $db->insert('v4_spies', ['userid' => $who, 'live' => $busy ? null : 1, 'role' => $busy ? 'busy' : 'spy', 'home' => $gang, 'handler' => $by, 'target' => $target, 'home_name' => $g['gangNAME'], 'target_name' => $gangs[$target]['gangNAME'], 'asked' => time(), 'level' => (int)$people[$who]['level'], 'purse' => $purse]);
        if (!$busy) {
            event_add($who, "Somebody in your gang has a quiet job for you, and it is not one for the telephone. <a href='spy.php'>Read it and burn it</a>");
        }
        return ['name' => $people[$who]['username'], 'target' => gang_plain($gangs[$target]['gangNAME'])];
    }, [$who], [$target]);
}

/** Lock somebody and what they are in the middle of, and do something about it. $do gets (their users row, the v4_spies row) and returns what happened, or a sentence why not. */
function spy_act(int $userid, callable $do): array|string
{
    global $db;
    try {
        return $db->transaction(function () use ($db, $userid, $do): array|string {
            $me = $db->row('SELECT `userid`, `username`, `level`, `gang`, `energy`, `maxenergy`, `money`, `jail`, `hospital`, `daysingang`, `user_level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
            $m = $me === null ? null : spy_live($userid, true);
            $out = $m === null ? 'That is over, or it never was.' : $do($me, $m);
            if (is_string($out)) {
                throw new DomainException($out);           // nothing it had begun is kept
            }
            return $out;
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
}

/** Say yes or no to the job. Yes means walking out of your own gang, for everybody to see. */
function spy_answer(int $userid, bool $yes): array|string
{
    global $db;
    $out = spy_act($userid, function (array $me, array $m) use ($db, $userid, $yes): array|string {
        if ($m['state'] !== 'asked') {
            return 'You have answered that.';
        }
        if (!$yes) {
            spy_end($m, 'refused');
            return ['yes' => false, 'id' => (int)$m['id']];
        }
        if ((int)$me['gang'] !== (int)$m['home']) {
            return 'You are not in that gang any more, so it is not for you.';
        }
        if ((int)$m['asked'] < time() - MCC_SPY_ASK_DAYS * 86400) {
            return 'That was some days ago. They have thought of something else.';
        }
        $rank = (int)$db->value('SELECT `rank` FROM `v4_gang_posts` WHERE `userid` = ? AND `gang` = ?', [$userid, (int)$m['home']], 0);
        $left = gang_leave((int)$m['home'], $userid);
        if (!$left['ok']) {
            return $left['why'];
        }
        $db->exec("UPDATE `v4_spies` SET `state` = 'out', `went` = ?, `level` = ?, `days` = ?, `rank` = ? WHERE `id` = ?", [time(), (int)$me['level'], (int)$me['daysingang'], $rank, (int)$m['id']]);
        if ((int)$m['handler'] > 0) {
            event_add((int)$m['handler'], gang_player_link($userid, $me['username']) . " has walked out, slamming the door. It was very convincing. <a href='spy.php'>The back office</a>");
        }
        return ['yes' => true, 'target' => gang_plain($m['target_name']), 'gang' => (int)$m['target']];
    });
    spy_refunds();
    return $out;
}

/** Take a job from the stationer: for somebody with no gang, and only into one that residents run. */
function spy_hire(int $userid, int $target): array|string
{
    global $db;
    try {
        return $db->transaction(function () use ($db, $userid, $target): array|string {
            $me = $db->row('SELECT `userid`, `username`, `level`, `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
            $t = spy_target($target);
            if ($me === null || (int)$me['gang'] !== 0) {
                return 'Mrs Ambler only hires people who are nobody\'s. You have a gang.';
            }
            if ($t === null || $t['charter'] === null) {
                return 'She has no interest in that one.';
            }
            $why = spy_bar($me, $t, spy_busy($userid));
            if ($why !== null) {
                return $why;
            }
            $db->insert('v4_spies', ['userid' => $userid, 'target' => $target, 'home_name' => 'Mrs Ambler', 'target_name' => $t['gangNAME'], 'state' => 'out', 'asked' => time(), 'went' => time(), 'level' => (int)$me['level']]);
            return ['target' => gang_plain($t['gangNAME']), 'gang' => $target];
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
}

/* ---- where they are ---- */

/**
 * Bring somebody's affair up to date with where they are: taken in, thrown out, or out in the cold too long. Returns the
 * row as it is now, or null once it is over. Nothing here depends on when it is looked at.
 */
function spy_sync(array $m, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $done = $db->transaction(function () use ($db, $m, $now): bool {
        $me = $db->row('SELECT `userid`, `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [(int)$m['userid']]);
        $m = $db->row('SELECT * FROM `v4_spies` WHERE `id` = ? AND `live` = 1 FOR UPDATE', [(int)$m['id']]);
        if ($m === null) {
            return true;
        }
        $in = $me === null ? -1 : (int)$me['gang'];
        [$state, $target] = [$m['state'], (int)$m['target']];
        $how = '';
        if ($in === -1) {
            $how = 'folded';
        } elseif ($state === 'asked') {
            $how = $in !== (int)$m['home'] || (int)$m['asked'] < $now - MCC_SPY_ASK_DAYS * 86400 ? 'refused' : '';
        } elseif ($state === 'out' && $in === $target) {
            $db->exec("UPDATE `v4_spies` SET `state` = 'in', `joined` = ?, `report_at` = ?, `trace_at` = ?, `talk_at` = ?, `desk_at` = ? WHERE `id` = ?", [$now, $now, $now + MCC_SPY_SLIP[0], $now + random_int(...MCC_SPY_TALK), $now + 86400, (int)$m['id']]);
        } elseif ($state === 'out') {
            $how = $in !== 0 || (int)$m['went'] < $now - MCC_SPY_DOOR_DAYS * 86400 || $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ?', [$target]) === null ? 'lapsed' : '';
        } elseif ($in !== $target) {
            $accused = $db->value('SELECT 1 FROM `v4_spy_hearings` WHERE `gang` = ? AND `live` = 1 AND `accused` = ?', [$target, (int)$m['userid']]) !== null;
            $how = $accused ? 'ran' : ($db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ?', [$target]) === null ? 'folded' : 'gone');
        }
        if ($how === '' && $state === 'in' && $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ? AND `gangPRESIDENT` = ?', [$target, (int)$m['userid']]) !== null) {
            $how = 'stayed';                                        // they have been given the whole house: there is nobody left to write about
        }
        if ($how !== '') {
            spy_end($m, $how, $now);
        }
        return $how !== '';
    });
    return $done ? null : $db->row('SELECT * FROM `v4_spies` WHERE `id` = ?', [(int)$m['id']]);
}

/** The end of it, however it came: pay what was earned and put the rest aside for the gang that sent them. Call with the player and the row locked. */
function spy_end(array $m, string $how, ?int $now = null): int
{
    global $db;
    $now ??= time();
    $real = $m['role'] === 'spy' && $db->value('SELECT 1 FROM `users` WHERE `userid` = ? AND `user_level` <> 0', [(int)$m['userid']]) !== null;
    $pay = $real ? spy_worth($m, $how, $now) : 0;
    if ($db->exec("UPDATE `v4_spies` SET `live` = NULL, `state` = 'over', `how` = ?, `ended` = ?, `pay` = ?, `refund` = `purse` - ? WHERE `id` = ? AND `live` = 1", [$how, $now, $pay, (int)$m['home'] > 0 ? $pay : 0, (int)$m['id']]) !== 1) {
        return 0;
    }
    if ($pay > 0) {
        wallet_give((int)$m['userid'], 'money', $pay);
    }
    $db->exec("UPDATE `v4_spy_told` SET `state` = 'left' WHERE `spy` = ? AND `state` = 'new'", [(int)$m['id']]);
    if (!$real && $how === 'lapsed') {
        $db->exec('DELETE FROM `applications` WHERE `appUSER` = ? AND `appGANG` = ?', [(int)$m['userid'], (int)$m['target']]);      // they have stopped waiting for an answer
    }
    if ($real && $how !== 'home') {
        spy_tell_handler($m, $how);
    }
    return $pay;
}

function spy_tell_handler(array $m, string $how): void
{
    $said = spy_words()['handler'][$how] ?? '';
    if ($said !== '' && (int)$m['handler'] > 0) {
        event_add((int)$m['handler'], e(strtr($said, ['{gang}' => gang_plain($m['target_name'])])) . " <a href='spy.php'>The back office</a>");
    }
}

/** Put what was left of any purse back in the vault it came from. A gang that has closed since has nobody to take it. */
function spy_refunds(): void
{
    global $db;
    foreach ($db->all('SELECT `id`, `home`, `refund` FROM `v4_spies` WHERE `refund` > 0 LIMIT 20') as $r) {
        $db->transaction(function () use ($db, $r): void {
            $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [(int)$r['home']]);
            if ($db->exec('UPDATE `v4_spies` SET `refund` = 0 WHERE `id` = ? AND `refund` = ?', [(int)$r['id'], (int)$r['refund']]) === 1 && vault_give((int)$r['home'], (int)$r['refund']) && $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ?', [(int)$r['home']]) !== null) {
                gang_log((int)$r['home'], money_formatter((int)$r['refund']) . ' put aside for a private matter went back in the vault.');
            }
        });
    }
}

/** Get out. The ordinary way out of a gang, then the money, then your own chair if it is there. */
function spy_exit(int $userid): array|string
{
    global $db;
    $out = spy_act($userid, function (array $me, array $m) use ($db, $userid): array|string {
        if ($m['state'] === 'out') {
            spy_end($m, 'lapsed');
            return ['pay' => 0, 'how' => 'lapsed', 'home' => spy_place($m, $me), 'name' => gang_plain($m['home_name'])];
        }
        if ($m['state'] !== 'in' || (int)$me['gang'] !== (int)$m['target']) {
            return 'You are not in there.';
        }
        $how = $db->value('SELECT 1 FROM `v4_spy_hearings` WHERE `gang` = ? AND `live` = 1 AND `accused` = ?', [(int)$m['target'], $userid]) !== null ? 'ran' : 'home';
        // nobody is held in a gang by being made vice-president of it: the office goes back to the president
        $db->exec('UPDATE `gangs` SET `gangVICEPRES` = `gangPRESIDENT` WHERE `gangID` = ? AND `gangVICEPRES` = ? AND `gangPRESIDENT` <> ?', [(int)$m['target'], $userid, $userid]);
        $left = gang_leave((int)$m['target'], $userid);
        if (!$left['ok']) {
            return $left['why'];
        }
        $pay = spy_end($m, $how);
        if ((int)$m['handler'] > 0 && $how === 'home') {
            event_add((int)$m['handler'], gang_player_link($userid, $me['username']) . ' is out of ' . e(gang_plain($m['target_name'])) . ", with nobody the wiser. <a href='spy.php'>The back office</a>");
        }
        return ['pay' => $pay, 'how' => $how, 'home' => spy_place($m, ['gang' => 0] + $me), 'name' => gang_plain($m['home_name'])];
    });
    spy_refunds();
    return $out;
}

/** For staff: end somebody's stay as if it had never been. Nobody is paid, the whole purse goes back, and so do they, by the ordinary door. Returns the v4_spies row, or a sentence why not. */
function spy_void(int $userid): array|string
{
    global $db;
    $out = spy_act($userid, function (array $me, array $m) use ($db, $userid): array|string {
        if ($m['state'] === 'in' && (int)$me['gang'] === (int)$m['target']) {
            $db->exec('UPDATE `gangs` SET `gangVICEPRES` = `gangPRESIDENT` WHERE `gangID` = ? AND `gangVICEPRES` = ? AND `gangPRESIDENT` <> ?', [(int)$m['target'], $userid, $userid]);
            $left = gang_leave((int)$m['target'], $userid);
            if (!$left['ok']) {
                return $left['why'];
            }
            $me['gang'] = 0;
        }
        spy_end($m, 'void');
        if ((int)$m['went'] > 0) {
            spy_place($m, $me);
        }
        if ((int)$me['user_level'] !== 0) {
            event_add($userid, 'The arrangement about ' . e(gang_plain($m['target_name'])) . ' has been ended by the people who run the city. Nobody is paid, and nobody has been told why you were there.');
        }
        return $m;
    });
    spy_refunds();
    return $out;
}

/** Back to the chair you left: into your own gang with the days and the rank you had. False if there is no room, or no gang. */
function spy_place(array $m, array $me): bool
{
    global $db;
    $home = (int)$m['home'];
    if ($home === 0 || (int)$me['gang'] !== 0) {
        return false;
    }
    $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$home]);
    if ($g === null || (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$home]) >= (int)$g['gangCAPACITY'] || $db->exec('UPDATE `v4_spies` SET `back` = 1 WHERE `id` = ? AND `back` = 0', [(int)$m['id']]) !== 1) {
        return false;
    }
    $userid = (int)$m['userid'];
    $db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = ? WHERE `userid` = ?', [$home, (int)$m['days'], $userid]);
    $db->exec('DELETE FROM `applications` WHERE `appUSER` = ?', [$userid]);
    if ((int)$m['rank'] > 0 && $db->value('SELECT 1 FROM `v4_gang_ranks` WHERE `id` = ? AND `gang` = ?', [(int)$m['rank'], $home]) !== null) {
        $db->run('REPLACE INTO `v4_gang_posts` (`userid`, `gang`, `rank`) VALUES (?, ?, ?)', [$userid, $home, (int)$m['rank']]);
    }
    gang_log($home, gang_player_link($userid, (string)$me['username']) . ' is back, and has their old chair.');
    return true;
}

/** The place that is being kept for somebody who is out and has no gang, or null. */
function spy_kept(int $userid): ?array
{
    global $db;
    return $db->row("SELECT `s`.* FROM `v4_spies` AS `s` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `s`.`home` WHERE `s`.`userid` = ? AND `s`.`live` IS NULL AND `s`.`role` = 'spy' AND `s`.`back` = 0 AND `s`.`went` > 0 AND `s`.`ended` > ? AND `s`.`how` <> 'stayed' ORDER BY `s`.`id` DESC LIMIT 1", [$userid, time() - MCC_SPY_KEPT_DAYS * 86400]);
}

function spy_go_home(int $userid): array|string
{
    global $db;
    return $db->transaction(function () use ($db, $userid): array|string {
        $me = $db->row('SELECT `userid`, `username`, `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $m = $me !== null && (int)$me['gang'] === 0 ? spy_kept($userid) : null;
        if ($m === null) {
            return 'Nobody is keeping a place for you.';
        }
        return spy_place($m, $me) ? ['name' => gang_plain($m['home_name'])] : 'There is no room for you there at the moment. Ask them to make some.';
    });
}

/** Stop writing, and stay where you are. The purse goes back; so does the honest feeling. */
function spy_stay(int $userid): array|string
{
    $out = spy_act($userid, function (array $me, array $m): array|string {
        if ($m['state'] !== 'in' || (int)$me['gang'] !== (int)$m['target']) {
            return 'You are not in there.';
        }
        spy_end($m, 'stayed');
        return ['name' => gang_plain($m['target_name'])];
    });
    spy_refunds();
    return $out;
}

/* ---- writing home ---- */

/** Money in the vault as somebody would put it who had seen the door open. */
function spy_rough(int $money): string
{
    foreach ([10000 => 'next to nothing: loose change and a button', 50000 => 'enough for a week or two, tens of thousands at most', 250000 => 'comfortable, somewhere in the hundreds of thousands at the outside', 1000000 => 'full enough to need two hands, under a million', 5000000 => 'a few million, neatly stacked', 25000000 => 'more than five million, and a second lock'] as $under => $say) {
        if ($money < $under) {
            return $say;
        }
    }
    return 'so full that they lean on the door to close it';
}

/** The blocks an agent could write about: [id => who holds it], those of the others in the gang. */
function spy_blocks(int $gang, int $userid): array
{
    global $db;
    return array_column($db->all('SELECT `b`.`id`, `u`.`username` FROM `v4_blocks` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` WHERE `u`.`gang` = ? AND `u`.`userid` <> ? ORDER BY `b`.`id` LIMIT 40', [$gang, $userid]), 'username', 'id');
}

/**
 * What a member of the gang can see, for one kind of report: ['text' => plain, 'points', 'ref'], or a sentence why not. Game facts
 * only: numbers in rough words, names on a war's score, blocks, jobs, treaties.
 */
function spy_facts(int $gang, string $kind, int $ref, int $userid, int $now): array|string
{
    global $db;
    $points = MCC_SPY_KINDS[$kind]['points'];
    if ($kind === 'vault') {
        $g = $db->row('SELECT `g`.`gangMONEY`, `g`.`gangCRYSTALS`, `k`.`room` FROM `gangs` AS `g` LEFT JOIN `v4_gang_works` AS `k` ON `k`.`gang` = `g`.`gangID` WHERE `g`.`gangID` = ?', [$gang]);
        return ['text' => 'The vault is ' . spy_rough((int)$g['gangMONEY']) . '. ' . ((int)$g['gangCRYSTALS'] >= 100 ? 'There is a drawer of crystals, and it sticks.' : 'Hardly a crystal in the place.') . ($g['room'] !== null ? ' The builders are in, and paid.' : ''), 'points' => $points, 'ref' => 0];
    }
    if ($kind === 'roster') {
        $about = $db->row('SELECT COUNT(*) AS `n`, COALESCE(SUM(`laston` > ? OR `user_level` = 0), 0) AS `up`, MAX(`level`) AS `top` FROM `users` WHERE `gang` = ?', [$now - 86400, $gang]);
        $text = "{$about['n']} on the books, {$about['up']} of them about in the last day, and the best of them is level {$about['top']}.";
        $wars = gang_wars($gang);
        foreach (array_slice($wars, 0, 2) as $w) {
            $them = $db->all("SELECT `u`.`username`, SUM(`h`.`points`) AS `n` FROM `v4_war_hits` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`winner` WHERE `h`.`war` = ? AND `u`.`gang` = ? GROUP BY `u`.`userid`, `u`.`username` ORDER BY `n` DESC, `u`.`userid` LIMIT 4", [$w['id'], $gang]);
            $text .= ' At war with ' . gang_plain($w['them']['gangNAME']) . ", {$w['score']} to {$w['against']}. " . ($them ? 'Doing the work: ' . implode(', ', array_map(fn (array $t): string => "{$t['username']} ({$t['n']})", $them)) . '.' : 'Nobody has done anything about it yet.');
        }
        return ['text' => $text . ($wars ? '' : ' At war with nobody.'), 'points' => $points, 'ref' => 0];
    }
    if ($kind === 'plan') {
        $said = [];
        $g = $db->row('SELECT `g`.`gangCHOURS`, `oc`.`ocNAME` FROM `gangs` AS `g` INNER JOIN `orgcrimes` AS `oc` ON `oc`.`ocID` = `g`.`gangCRIME` WHERE `g`.`gangID` = ?', [$gang]);
        if ($g !== null) {
            $said[] = 'They have a job on: ' . gang_plain($g['ocNAME']) . ", in about {$g['gangCHOURS']} hours.";
        }
        foreach ($db->all('SELECT `l`.`block`, `l`.`opens`, `l`.`moves`, `u`.`username` FROM `v4_leans` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`by_user` WHERE `l`.`live` = 1 AND `u`.`gang` = ? ORDER BY `l`.`opens` LIMIT 3', [$gang]) as $l) {
            $said[] = "{$l['username']} is after " . racket_block((int)$l['block'])['name'] . ' in ' . city_name(intdiv((int)$l['block'], 100)) . ": {$l['moves']} of three moves made, the next from " . date('l H:i', max($now, (int)$l['opens'])) . '.';
        }
        return ['text' => $said ? implode(' ', $said) : 'Nothing is planned. They play cards and complain about the heating. That is worth knowing too.', 'points' => $said ? $points : 1, 'ref' => 0];
    }
    if ($kind === 'block') {
        $row = $db->row('SELECT `b`.* FROM `v4_blocks` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` WHERE `b`.`id` = ? AND `u`.`gang` = ? AND `u`.`userid` <> ?', [$ref, $gang, $userid]);
        if ($row === null) {
            return 'Say which block, out of those the others hold.';
        }
        $b = racket_row($row);
        $x = racket_context([$b])[$b['id']];
        $about = racket_block($b['id']);
        $o = MCC_LEAN_ORDERS[$b['orders']];
        return ['text' => "{$about['name']}, " . city_name($b['city']) . ", held by {$x['name']}. Standing orders: " . lcfirst($o['name']) . '. That stops ' . lcfirst(MCC_LEAN_MOVES[$o['stops']]['name']) . ', and ' . lcfirst(MCC_LEAN_MOVES[$o['weak']]['name'])
            . ' gets past it. The grip is about ' . 5 * (int)round(racket_grip($b, $x, $now)['total'] / 5) . ' out of a hundred' . ($x['guard'] !== null ? ', with ' . $x['guard']['name'] . ' on the corner' : ', and nobody on the corner') . '.', 'points' => $points, 'ref' => $b['id']];
    }
    $said = [];
    $quiet = 0;
    foreach ($db->all("SELECT * FROM `v4_pacts` WHERE `state` = 'on' AND (`a` = ? OR `b` = ?) ORDER BY `hidden` DESC, `ends` LIMIT 4", [$gang, $gang]) as $p) {
        $said[] = ((int)$p['hidden'] === 1 ? 'A quiet treaty' : 'A treaty') . ' with ' . gang_plain($p[(int)$p['a'] === $gang ? 'b_name' : 'a_name']) . ' until ' . date('j F', (int)$p['ends']) . ': ' . implode('; ', pact_short($p)) . '.';
        $quiet = $quiet ?: ((int)$p['hidden'] === 1 ? (int)$p['id'] : 0);
    }
    return ['text' => $said ? substr(implode(' ', $said), 0, 880) : 'They have signed nothing with anybody. They do not seem to have been asked.', 'points' => $said ? $points : 1, 'ref' => $quiet];
}

/** Write home about one thing. Careful costs more of you and leaves one trace fewer. */
function spy_report(int $userid, string $kind, int $ref = 0, bool $careful = false, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    return spy_act($userid, function (array $me, array $m) use ($db, $userid, $kind, $ref, $careful, $now): array|string {
        $k = MCC_SPY_KINDS[$kind] ?? null;
        if ($k === null) {
            return 'Write about what?';
        }
        if ($m['state'] !== 'in' || (int)$me['gang'] !== (int)$m['target']) {
            return 'You are not in there.';
        }
        if ((int)$m['report_at'] > $now) {
            return 'Two letters in a day is a habit, and people notice habits. You can write again ' . date('l \a\t H:i', (int)$m['report_at']) . '.';
        }
        if ($db->value('SELECT 1 FROM `v4_spy_reports` WHERE `spy` = ? AND `kind` = ? AND `at` > ? LIMIT 1', [(int)$m['id'], $kind, $now - MCC_SPY_STALE]) !== null) {
            return 'You wrote about that a few days ago. It is not news yet.';
        }
        $facts = spy_facts((int)$m['target'], $kind, $ref, $userid, $now);
        if (is_string($facts)) {
            return $facts;
        }
        $energy = racket_energy($me, MCC_SPY_ENERGY[$careful ? 1 : 0]);
        if (!bar_spend($userid, 'energy', $energy)) {
            return "That takes {$energy} energy, and you do not have it.";
        }
        $db->insert('v4_spy_reports', ['spy' => (int)$m['id'], 'at' => $now, 'kind' => $kind, 'points' => $facts['points'], 'ref' => $facts['ref'], 'text' => $facts['text']]);
        $db->exec('UPDATE `v4_spies` SET `points` = `points` + ?, `report_at` = ? WHERE `id` = ?', [$facts['points'], $now + MCC_SPY_EVERY, (int)$m['id']]);
        $left = [];
        for ($n = $k['traces'] - ($careful ? 1 : 0); $n > 0; $n--) {
            $left[] = spy_trace($m, $kind, $now)['clue'];
        }
        if ((int)$m['handler'] > 0) {
            event_add((int)$m['handler'], 'A letter has come, unsigned, about ' . e(lcfirst($k['name'])) . " at " . e(gang_plain($m['target_name'])) . ". <a href='spy.php#agents'>Read it</a>");
        }
        return ['text' => $facts['text'], 'points' => $facts['points'], 'traces' => $left, 'energy' => $energy];
    });
}

/* ---- traces ---- */

/** Every true thing that could be said about whoever did it: [clue, what it hangs on, who else it is true of]. */
function spy_clues(array $members, int $userid): array
{
    $me = $members[$userid] ?? null;
    $crowd = array_filter($members, fn (array $m): bool => (int)$m['boss'] === 0);
    if ($me === null || !$crowd) {
        return [];
    }
    $out = [];
    $add = function (string $clue, string $n, callable $true) use (&$out, $crowd, $me): void {
        if ($true($me)) {
            $out[] = [$clue, $n, array_values(array_map(fn (array $m): int => (int)$m['userid'], array_filter($crowd, $true)))];
        }
    };
    foreach ([5, 10, 15, 20, 25, 30, 40, 50, 75] as $n) {
        $add('over', (string)$n, fn (array $m): bool => (int)$m['level'] >= $n);
        $add('under', (string)$n, fn (array $m): bool => (int)$m['level'] < $n);
    }
    foreach ([3, 7, 14, 30, 60, 120] as $n) {
        $add('old', (string)$n, fn (array $m): bool => (int)$m['daysingang'] >= $n);
        $add('new', (string)$n, fn (array $m): bool => (int)$m['daysingang'] < $n);
    }
    $add('ranked', '', fn (array $m): bool => (int)$m['ranked'] === 1);
    $add('plain', '', fn (array $m): bool => (int)$m['ranked'] === 0);
    $add('street', '', fn (array $m): bool => (int)$m['street'] === 1);
    $add('indoor', '', fn (array $m): bool => (int)$m['street'] === 0);
    $add('city', (string)$me['cityname'], fn (array $m): bool => (int)$m['location'] === (int)$me['location']);
    $add('first', '', fn (array $m): bool => strtoupper((string)$m['username'])[0] < 'M');
    $add('last', '', fn (array $m): bool => strtoupper((string)$m['username'])[0] >= 'M');
    return $out;
}

/**
 * Leave a trace of somebody: a clue that is true of them and, if the gang gives any choice at all, of somebody else, and not of
 * everybody. In a gang where they are all alike it tells nobody anything.
 */
function spy_trace(array $m, string $kind, int $now): array
{
    global $db;
    $members = spy_members((int)$m['target']);
    $crowd = count(array_filter($members, fn (array $x): bool => (int)$x['boss'] === 0));
    $all = array_values(array_filter(spy_clues($members, (int)$m['userid']), fn (array $c): bool => count($c[2]) > 1 && count($c[2]) < $crowd));
    // one kind of clue each, so that nine marks on the doorpost are no likelier than one half signature
    $by = [];
    foreach ($all as $c) {
        $by[['over' => 'level', 'under' => 'level', 'old' => 'days', 'new' => 'days'][$c[0]] ?? $c[0]][] = $c;
    }
    $of = $by ? array_values($by)[random_int(0, count($by) - 1)] : [];
    $c = $of ? $of[random_int(0, count($of) - 1)] : ['any', '', array_map('intval', array_keys(array_filter($members, fn (array $x): bool => (int)$x['boss'] === 0)))];
    $w = spy_words();
    $what = $w['traces'][$kind][random_int(0, count($w['traces'][$kind]) - 1)];
    $says = $w['clues'][$c[0]][random_int(0, count($w['clues'][$c[0]]) - 1)];
    if ($c[0] === 'city') {
        $says .= ' There that evening: ' . implode(', ', array_slice(array_map(fn (int $id): string => (string)$members[$id]['username'], $c[2]), 0, 12)) . '.';
    }
    $db->insert('v4_spy_traces', ['gang' => (int)$m['target'], 'spy' => (int)$m['id'], 'at' => $now, 'kind' => $kind, 'clue' => $c[0], 'text' => substr($what . ' ' . strtr($says, ['{n}' => $c[1]]), 0, 600), 'fits' => substr(implode(',', array_slice($c[2], 0, 140)), 0, 1200)]);
    return ['clue' => $c[0], 'n' => $c[1], 'fits' => $c[2]];
}

/* ---- what you are told ---- */

/** One of the three versions of a piece of talk, with its day filled in. */
function spy_say(string $bait, int $way, string $day): string
{
    $b = MCC_SPY_BAITS[$bait];
    return strtr(sprintf($b['say'], $b['ways'][$way]), ['{day}' => $day]);
}

/** Something said over a glass. Two in three times it is only talk; a story told on purpose comes in by spy_plant() and looks the same. */
function spy_talk(array $m, int $now): void
{
    global $db;
    if ($db->value("SELECT 1 FROM `v4_spy_told` WHERE `spy` = ? AND `state` = 'new' AND `until` > ? LIMIT 1", [(int)$m['id'], $now]) === null) {
        $bait = array_keys(MCC_SPY_BAITS)[random_int(0, count(MCC_SPY_BAITS) - 1)];
        $db->insert('v4_spy_told', ['spy' => (int)$m['id'], 'at' => $now, 'until' => $now + 2 * 86400, 'text' => spy_say($bait, random_int(0, 2), date('l', $now + random_int(2, 5) * 86400))]);
    }
    $db->exec('UPDATE `v4_spies` SET `talk_at` = ? WHERE `id` = ?', [$now + random_int(...MCC_SPY_TALK), (int)$m['id']]);
}

/** What an agent has been told and not yet done anything about, or null. */
function spy_told(int $spy, ?int $now = null): ?array
{
    global $db;
    return $db->row("SELECT * FROM `v4_spy_told` WHERE `spy` = ? AND `state` = 'new' AND `until` > ? ORDER BY `id` LIMIT 1", [$spy, $now ?? time()]);
}

/** Pass it on, leave it, or ask around first: which costs a trace, and tells you whether anybody else heard it the same way. */
function spy_told_do(int $userid, int $id, string $do, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    return spy_act($userid, function (array $me, array $m) use ($db, $userid, $id, $do, $now): array|string {
        $t = $db->row("SELECT * FROM `v4_spy_told` WHERE `id` = ? AND `spy` = ? AND `state` = 'new' AND `until` > ? FOR UPDATE", [$id, (int)$m['id'], $now]);
        if ($t === null || $m['state'] !== 'in') {
            return 'That is old talk now.';
        }
        if ($do === 'leave') {
            $db->exec("UPDATE `v4_spy_told` SET `state` = 'left' WHERE `id` = ?", [$id]);
            return ['do' => 'leave'];
        }
        if ($do === 'ask') {
            if ((int)$t['asked'] > 0) {
                return 'You have asked once. Asking twice is an answer in itself.';
            }
            $energy = racket_energy($me, MCC_SPY_ASKING);
            if (!bar_spend($userid, 'energy', $energy)) {
                return "That takes {$energy} energy, and you do not have it.";
            }
            $db->exec('UPDATE `v4_spy_told` SET `asked` = 1 WHERE `id` = ?', [$id]);
            spy_trace($m, 'asking', $now);
            return ['do' => 'ask', 'same' => (int)$t['story'] === 0, 'energy' => $energy];
        }
        if ($do !== 'send') {
            return 'Do what with it?';
        }
        $db->exec("UPDATE `v4_spy_told` SET `state` = 'sent' WHERE `id` = ?", [$id]);
        $db->insert('v4_spy_reports', ['spy' => (int)$m['id'], 'at' => $now, 'kind' => 'talk', 'points' => MCC_SPY_TOLD, 'text' => 'Heard over a glass, not seen: ' . $t['text']]);
        $db->exec('UPDATE `v4_spies` SET `points` = `points` + ? WHERE `id` = ?', [MCC_SPY_TOLD, (int)$m['id']]);
        if ((int)$t['story'] > 0) {
            spy_came_back($m, (int)$t['story'], $now);
        }
        if ((int)$m['handler'] > 0) {
            event_add((int)$m['handler'], 'A line has come from inside ' . e(gang_plain($m['target_name'])) . ", overheard and not seen. <a href='spy.php#agents'>Read it</a>");
        }
        return ['do' => 'send', 'points' => MCC_SPY_TOLD];
    });
}

/* ---- the clock ---- */

/** Whether residents may act at all: not paused, and the page not shut by staff. */
function spy_residents_may(): bool
{
    global $set;
    return isset($set['resident_marks']) && (string)($set['resident_paused'] ?? '0') !== '1';
}

/** Claim a piece of timed work: one request gets it, and the next is due at $next. */
function spy_claim(string $setting, int $now, int $next): bool
{
    global $db, $set;
    $was = (string)($set[$setting] ?? '0');
    $set[$setting] = (string)$next;
    return $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ? AND `conf_value` = ?', [(string)$next, $setting, $was]) === 1;
}

/** Whatever is due among the agents: who got in or fell out, slips, talk, hearings, the residents' side of it. */
function spies_tick(?int $now = null): void
{
    global $db;
    $now ??= time();
    $residents = spy_residents_may();
    foreach ($db->all('SELECT `s`.*, `u`.`user_level`, `u`.`username`, (SELECT 1 FROM `v4_resident_gangs` AS `x` WHERE `x`.`gang` = `s`.`target`) AS `theirs` FROM `v4_spies` AS `s` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`live` = 1 ORDER BY `s`.`id` LIMIT 60') as $r) {
        $m = spy_sync($r, $now);
        if ($m === null || $m['state'] !== 'in') {
            continue;
        }
        if ((int)$r['user_level'] === 0) {
            if ($residents) {
                spy_resident_turn($m, $now);
            }
            continue;
        }
        if ((int)$m['trace_at'] <= $now && $db->exec('UPDATE `v4_spies` SET `trace_at` = ? WHERE `id` = ? AND `trace_at` = ?', [$now + MCC_SPY_SLIP[1], (int)$m['id'], (int)$m['trace_at']]) === 1) {
            spy_trace($m, 'slip', $now);
        }
        if ((int)$m['talk_at'] <= $now) {
            spy_talk($m, $now);
        }
        if ($r['theirs'] !== null && $residents && (int)$m['desk_at'] <= $now) {
            spy_resident_desk($m, $now);
        }
    }
    foreach ($db->all("SELECT * FROM `v4_spies` WHERE `state` = 'asked' AND `role` = 'busy' AND `asked` + 21600 + (`id` * 7919) % 64800 < ? LIMIT 20", [$now]) as $r) {
        if ($db->exec("UPDATE `v4_spies` SET `state` = 'over', `how` = 'refused', `ended` = ?, `refund` = `purse` WHERE `id` = ? AND `state` = 'asked'", [$now, (int)$r['id']]) === 1) {
            spy_tell_handler($r, 'refused');
        }
    }
    foreach ($db->all('SELECT `id` FROM `v4_spy_hearings` WHERE `live` = 1 AND `ends` <= ? LIMIT 20', [$now]) as $h) {
        spy_hearing_settle((int)$h['id'], $now);
    }
    spy_refunds();
    if ($residents && random_int(1, 12) === 1) {
        spy_recruit($now);
    }
    if (random_int(1, 50) === 1) {
        $db->exec('DELETE FROM `v4_spy_traces` WHERE `at` < ?', [$now - 30 * 86400]);
        $db->exec('DELETE FROM `v4_spy_told` WHERE `until` < ?', [$now - 30 * 86400]);
    }
}

/** The clock hangs on the skyline and says nothing. The time it is next due is in the settings, which every page has read already. */
function spies_clock(array $ir): string
{
    global $set;
    $now = time();
    if (!isset(city_shut()['spies'])) {
        if ((int)($set['engine_spies_due'] ?? PHP_INT_MAX) <= $now && spy_claim('engine_spies_due', $now, $now + 1800)) {
            spies_tick($now);
        } elseif ((int)($set['engine_pacts_due'] ?? PHP_INT_MAX) <= $now && spy_claim('engine_pacts_due', $now, $now + 1800)) {
            pacts_tick($now);
        }
    }
    return '';
}
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'spies_clock');
