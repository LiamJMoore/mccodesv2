<?php
declare(strict_types=1);

/**
 * LMCodes: the Drafting Room (vaults.php). Players draw a job on squared paper and dare the city to do it. This file is everything round
 * the drawing: what a good plan is, putting one up, nights in progress, records, ratings, the job of the day, what it pays, and staff.
 * The rules of a night are in DraftsNight.php, the drawing in DraftsArt.php, the same in words in DraftsEar.php, the pieces of the page in DraftsView.php,
 * and the link for a friend who has no account in DraftsDare.php.
 *
 * What makes it fair:
 *   - Nobody can put a job up that they have not done themselves. The proof is their own moves, and the server plays them again when they press the button.
 *   - Nothing is left to chance, and a player is never sent what they could not know yet (draft_view()). What was seen on one night is still known on the next.
 *   - Whoever drew a job earns from strangers only: not from an account that shares a hand, a device or a marriage with theirs. Such an account can
 *     play, but pays nobody, is paid nothing and its stars are not counted. The page never says so, because it would tell one player about another.
 *   - Residents try new jobs too, through the same referee (draft_walker()), so that there is somebody to catch on a quiet day. They are always
 *     called residents, and count for nothing: not towards records, ratings, money or whether a job is unbeaten.
 *
 * What it pays, as a share of an ordinary day (Payday.php). The most anybody can make in a day is 3%:
 *     three jobs done for the first time 0.4% each, the job of the day 0.8%, ten strangers trying yours 0.1% each.
 *     Level 5: $411. Level 20: $2,590. Level 50: $8,410. Nobody pays for it but the city, and nothing is staked.
 */
const MCC_DRAFT_COST = ['=' => 1, 'd' => 1, 'l' => 5, 's' => 8, 't' => 4, 'b' => 2];       // points for each square of it
const MCC_DRAFT_COST_CAM = [7, 9, 10];    // still, swinging, all the way round
const MCC_DRAFT_COST_GUARD = [9, 12, 16]; // standing, turning about, walking
const MCC_DRAFT_BUDGET = 100;             // points a plan may cost
const MCC_DRAFT_LEAST = 15;               // ...and must, before anybody else is shown it
const MCC_DRAFT_WALK = 90;                // steps in and out again, at the most, with nobody in the way
const MCC_DRAFT_LEVEL = 3;                // to put one up. Anybody can play and draw
const MCC_DRAFT_TABLE = 8;                // unfinished drawings a player can keep
const MCC_DRAFT_UP = 12;                  // jobs one player can have up at once...
const MCC_DRAFT_UP_DAY = 3;               // ...and put up in a day
const MCC_DRAFT_NAME = 40;
const MCC_DRAFT_NOTE = 160;
const MCC_DRAFT_PAY = ['first' => 0.4, 'day' => 0.8, 'try' => 0.1];        // percent of an ordinary day
const MCC_DRAFT_PAY_FIRSTS = 3;           // first times paid in a day
const MCC_DRAFT_PAY_TRIES = 10;           // strangers paid for in a day
const MCC_DRAFT_PURSE = 14;               // days of that the table will hold until it is collected
const MCC_DRAFT_SEND = 8;                 // moves the page may send at once...
const MCC_DRAFT_WALK_SEND = 60;           // ...and along a route that was drawn, which stops at the first thing that happens
const MCC_DRAFT_REAL = 8;                 // turns before a night counts as having tried
const MCC_DRAFT_REP = ['try' => 2, 'liked' => 5, 'day' => 25];
const MCC_DRAFT_TITLES = [0 => 'Doodler', 10 => 'Tracer', 40 => 'Drafter', 120 => 'Planner', 300 => 'Master of the board', 800 => 'The Architect'];
const MCC_DRAFT_DAY_VOTES = 3;            // ratings before a player's job can be the job of the day...
const MCC_DRAFT_DAY_RANK = 3.4;           // ...and how well it has to stand
const MCC_DRAFT_DAY_REST = 21;            // days before the same one comes round
const MCC_DRAFT_CROWD = 12;               // residents who come to look at a new job
const MCC_DRAFT_CROWD_WAIT = [900, 5400]; // seconds between them
const MCC_DRAFT_GRADES = ['', 'Gentle', 'Fair', 'Tricky', 'Hard', 'Fiendish'];
const MCC_DRAFT_STAFF = ['manage_player_reports', 'manage_punishments'];

/** The day a moment falls in, as a number. */
function drafts_day(int $now): int
{
    return (int)date('Ymd', $now);
}

/* ---- a good plan ---- */

/** A plan in the one form it is stored and compared in. */
function draft_write(array $plan): string
{
    return (string)json_encode(['map' => $plan['map'], 'cams' => $plan['cams'], 'guards' => $plan['guards']]);
}

function draft_points(array $plan): int
{
    $sum = 0;
    foreach (count_chars($plan['map'], 1) as $c => $n) {
        $sum += (MCC_DRAFT_COST[chr($c)] ?? 0) * $n;
    }
    foreach ($plan['cams'] as $c) {
        $sum += MCC_DRAFT_COST_CAM[$c[2]];
    }
    foreach ($plan['guards'] as $g) {
        $sum += MCC_DRAFT_COST_GUARD[count($g[0]) > 1 ? 2 : $g[2]];
    }
    return $sum;
}

/** What is wrong with a plan, in plain words: [[stops it going up, words, squares to point at]]. Empty when all it needs is doing. */
function draft_faults(array $plan): array
{
    $map = $plan['map'];
    $at = fn (string $t): int => ($i = strpos($map, $t)) === false ? -1 : $i;
    [$in, $vault, $key] = [$at('E'), $at('V'), $at('K')];
    $out = [];
    if ($in < 0) {
        $out[] = [true, 'There is no way in. Put one at the edge.', []];
    }
    if ($vault < 0) {
        $out[] = [true, 'There is no vault.', []];
    }
    if ($in >= 0 && $vault >= 0) {
        $free = draft_far($map, [$vault], false);
        $with = draft_far($map, [$vault], true);
        $doors = array_filter([$in, $at('X')], fn (int $c): bool => $c >= 0);
        $home = fn (array $far): int => min(array_map(fn (int $c): int => $far[$c] ?? 999, $doors));
        $walk = 0;
        if (!isset($with[$in])) {
            $out[] = [true, 'Nobody can reach the vault.', [$vault]];
        } elseif (isset($free[$in])) {
            $walk = $free[$in] + $home($free);
        } elseif ($key < 0) {
            $out[] = [true, 'The only way to the vault is through steel, and there is no key.', [$vault]];
        } elseif (!isset(($to = draft_far($map, [$key], false))[$in])) {
            $out[] = [true, 'The key is shut in behind the steel it opens.', [$key]];
        } else {
            $walk = $to[$in] + ($with[$key] ?? 999) + $home($with);
        }
        if ($walk > MCC_DRAFT_WALK) {
            $out[] = [true, "It is {$walk} steps in and out with nobody there. " . MCC_DRAFT_WALK . ' is the most.', []];
        }
        if ($at('X') >= 0 && !isset($with[$at('X')]) && isset($with[$in])) {
            $out[] = [false, 'Nobody can get to the way out you drew.', [$at('X')]];
        }
    }
    $points = draft_points($plan);
    if ($points > MCC_DRAFT_BUDGET) {
        $out[] = [true, 'It costs ' . $points . ' points and you have ' . MCC_DRAFT_BUDGET . '.', []];
    } elseif ($points < MCC_DRAFT_LEAST) {
        $out[] = [true, 'Hardly anybody is minding it. Spend ' . (MCC_DRAFT_LEAST - $points) . ' more points on guards, eyes or locks.', []];
    }
    if ($at('P') >= 0 && !$plan['cams']) {
        $out[] = [false, 'There is a switch, and no cameras for it to put out.', [$at('P')]];
    }
    if ($key >= 0 && !str_contains($map, 's')) {
        $out[] = [false, 'There is a key, and no steel door for it.', [$key]];
    }
    if ($key < 0 && str_contains($map, 's') && $in >= 0 && $vault >= 0 && isset($free[$in])) {
        $out[] = [false, 'Nothing opens the steel door. Fine, if that is the joke.', [$at('s')]];
    }
    return $out;
}

/* ---- people ---- */

/** A player's row in the room, made the first time something has to be written in it. */
function drafts_me(int $userid): array
{
    global $db;
    return $db->row('SELECT * FROM `v4_draft_people` WHERE `userid` = ?', [$userid])
        ?? ['userid' => $userid, 'rep' => 0, 'beaten' => 0, 'firsts' => 0, 'owed' => 0, 'owed_day' => 0, 'owed_n' => 0, 'pay_day' => 0, 'pay_n' => 0, 'day_day' => 0, 'out_day' => 0, 'out_n' => 0];
}

/** The same, held until the transaction is over. */
function drafts_hold(int $userid): array
{
    global $db;
    $db->exec('INSERT IGNORE INTO `v4_draft_people` (`userid`) VALUES (?)', [$userid]);
    return $db->row('SELECT * FROM `v4_draft_people` WHERE `userid` = ? FOR UPDATE', [$userid]);
}

/** What somebody is called at the board, by the reputation their jobs have earned. For other pages too. */
function drafts_title(int $rep): string
{
    $is = '';
    foreach (MCC_DRAFT_TITLES as $from => $name) {
        $is = $rep >= $from ? $name : $is;
    }
    return $is;
}

/** Whether two players are strangers: not one hand, one device, one household or married. */
function drafts_strangers(int $a, int $b): bool
{
    global $db;
    return $a !== $b && !kin_same_hand($a, $b) && accounts_shared([$a, $b]) === [] && !household_same([$a, $b])
        && $db->value('SELECT 1 FROM `v3_spouses` WHERE `userid` = ? AND `spouse` = ?', [$a, $b]) === null;
}

function drafts_pay(string $for, int $level): int
{
    return max(5, (int)round(ordinary_day($level) * MCC_DRAFT_PAY[$for] / 100));
}

/** Take what strangers have left on the table. How much it was. */
function drafts_collect(int $userid): int
{
    global $db;
    return $db->transaction(function () use ($db, $userid): int {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $owed = (int)$db->value('SELECT `owed` FROM `v4_draft_people` WHERE `userid` = ? FOR UPDATE', [$userid], 0);
        if ($owed > 0) {
            $db->exec('UPDATE `v4_draft_people` SET `owed` = 0 WHERE `userid` = ?', [$userid]);
            wallet_give($userid, 'money', $owed);
        }
        return $owed;
    });
}

/* ---- drawing ---- */

function drafts_get(int $id): ?array
{
    global $db;
    return $id < 1 ? null : $db->row('SELECT `d`.*, `u`.`username`, `b`.`username` AS `best_name`, `s`.`username` AS `secs_name`, `f`.`username` AS `first_name` FROM `v4_drafts` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = `d`.`userid`
        LEFT JOIN `users` AS `b` ON `b`.`userid` = `d`.`best_by` LEFT JOIN `users` AS `s` ON `s`.`userid` = `d`.`secs_by` LEFT JOIN `users` AS `f` ON `f`.`userid` = `d`.`first_by` WHERE `d`.`id` = ?', [$id]);
}

/** A stored plan. It was checked on the way in, so it is one. */
function drafts_plan(array $d): array
{
    return (array)json_decode((string)$d['plan'], true);
}

/** Where a new drawing starts: name => plan. */
function drafts_starters(): array
{
    $rows = [
        'empty' => ['Bare floor', '############' . str_repeat('#..........#', 12) . '#####E######'],
        'shop' => ['A small shop', '############' . '#...#...V..#' . '#...#......#' . '#...d......#' . '#...####d###' . '#..........#' . '#..........#' . '###d###.####' . '#....#.....#' . '#....#.....#' . '#....d.....#' . '#....#.....#' . '#....#.....#' . '######E#####'],
        'bank' => ['A bank', '#####V######' . '#..........#' . '#.##.##.##.#' . '#.##.##.##.#' . '#..........#' . '####=dd=####' . '#..........#' . '#..........#' . '##d######d##' . '#...#..#...#' . '#...d..d...#' . '#...#..#...#' . '#####..#####' . '#####E######'],
    ];
    return array_map(fn (array $r): array => [$r[0], ['map' => $r[1], 'cams' => [], 'guards' => []]], $rows);
}

/** A name as typed, made fit to store, or what is wrong with it. */
function drafts_words(string $name, string $note): array|string
{
    $name = text_clean($name);
    $note = text_clean($note);
    if (text_length($name) > MCC_DRAFT_NAME || text_length($note) > MCC_DRAFT_NOTE) {
        return 'A name is at most ' . MCC_DRAFT_NAME . ' letters and a note ' . MCC_DRAFT_NOTE . '.';
    }
    return [$name, $note];
}

/** A new drawing. Its number, or why not. $from: a starter, or the number of one of your own to copy. */
function drafts_new(int $userid, string|int $from): int|string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $from): int|string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_drafts` WHERE `userid` = ? AND `state` = 'draft'", [$userid]) >= MCC_DRAFT_TABLE) {
            return 'There are ' . MCC_DRAFT_TABLE . ' drawings on your table already. Finish one, or throw one away.';
        }
        if (is_int($from)) {
            $d = $db->row("SELECT `plan`, `name`, `note` FROM `v4_drafts` WHERE `id` = ? AND `userid` = ? AND `state` <> 'down'", [$from, $userid]);
            if ($d === null) {
                return 'That is not one of yours.';
            }
            $plan = drafts_plan($d);
        } else {
            $plan = (drafts_starters()[$from] ?? drafts_starters()['empty'])[1];
        }
        $text = draft_write($plan);
        return $db->insert('v4_drafts', ['userid' => $userid, 'name' => '', 'note' => '', 'plan' => $text, 'hash' => md5($text), 'points' => draft_points($plan), 'made' => time()]);
    });
}

/** Save a drawing. Null when it is saved, or why not. A proof that still works on the new plan stays: it is the same moves, and they still get out. */
function drafts_save(int $userid, int $id, array $plan, string $name, string $note): ?string
{
    global $db;
    $words = drafts_words($name, $note);
    if (is_string($words)) {
        return $words;
    }
    return $db->transaction(function () use ($db, $userid, $id, $plan, $words): ?string {
        $d = $db->row("SELECT `id`, `plan`, `proof` FROM `v4_drafts` WHERE `id` = ? AND `userid` = ? AND `state` = 'draft' FOR UPDATE", [$id, $userid]);
        if ($d === null) {
            return 'That drawing is not on your table any more.';
        }
        $text = draft_write($plan);
        $new = $text !== $d['plan'];
        $proof = !$new || ($d['proof'] !== '' && draft_beats($plan, $d['proof'])) ? $d['proof'] : '';
        $db->exec('UPDATE `v4_drafts` SET `name` = ?, `note` = ?, `plan` = ?, `hash` = ?, `points` = ?, `proof` = ?, `rev` = `rev` + ? WHERE `id` = ?', [$words[0], $words[1], $text, md5($text), draft_points($plan), $proof, $new ? 1 : 0, $id]);
        return null;
    });
}

/** Put a job up for the city. Null when it is up, or why not. */
function drafts_publish(int $userid, int $id, int $level, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $id, $level, $now): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $d = $db->row("SELECT * FROM `v4_drafts` WHERE `id` = ? AND `userid` = ? AND `state` = 'draft' FOR UPDATE", [$id, $userid]);
        if ($d === null) {
            return 'That drawing is not on your table any more.';
        }
        $plan = draft_read($d['plan']);
        $bad = is_array($plan) ? array_filter(draft_faults($plan), fn (array $f): bool => $f[0]) : [[true, $plan]];
        if ($bad) {
            return reset($bad)[1];
        }
        if (text_length($d['name']) < 3) {
            return 'Give it a name first: three letters or more.';
        }
        if (!draft_beats($plan, $d['proof'])) {
            return 'Do it yourself first. Nobody puts up a job they have not done.';
        }
        if ($level < MCC_DRAFT_LEVEL) {
            return 'You can put jobs up from level ' . MCC_DRAFT_LEVEL . '. Keep it on the table until then.';
        }
        if ($db->value("SELECT 1 FROM `v4_drafts` WHERE `hash` = ? AND `id` <> ? AND `state` IN ('out', 'down') LIMIT 1", [$d['hash'], $id]) !== null) {
            return 'That very plan is on the board already. Change something.';
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_drafts` WHERE `userid` = ? AND `state` = 'out'", [$userid]) >= MCC_DRAFT_UP) {
            return 'You have ' . MCC_DRAFT_UP . ' jobs up. Take one down to make room.';
        }
        $me = drafts_hold($userid);
        $today = drafts_day($now);
        $n = (int)$me['out_day'] === $today ? (int)$me['out_n'] : 0;
        if ($n >= MCC_DRAFT_UP_DAY) {
            return 'That is ' . MCC_DRAFT_UP_DAY . ' today. Let people catch up, and put this one up tomorrow.';
        }
        $db->exec('UPDATE `v4_draft_people` SET `out_day` = ?, `out_n` = ? WHERE `userid` = ?', [$today, $n + 1, $userid]);
        $db->exec("UPDATE `v4_drafts` SET `state` = 'out', `out_at` = ?, `crowd_due` = ? WHERE `id` = ?", [$now, $now + 300, $id]);
        wire_post('heist', $userid, 'has put a job up in the Drafting Room and says nobody can do it');
        progress_add($userid, 'jobs_drawn');
        return null;
    });
}

/** Take your own back: a drawing is thrown away, a job that is up comes off the board and keeps its records for whoever has them. */
function drafts_drop(int $userid, int $id): bool
{
    global $db;
    return $db->transaction(fn (): bool => $db->exec("DELETE FROM `v4_drafts` WHERE `id` = ? AND `userid` = ? AND `state` = 'draft'", [$id, $userid]) === 1
        || $db->exec("UPDATE `v4_drafts` SET `state` = 'gone', `crowd_due` = 0 WHERE `id` = ? AND `userid` = ? AND `state` = 'out'", [$id, $userid]) === 1);
}

/* ---- a night ---- */

/** Whether this player may go in: anybody where it is up, whoever drew it while it is on the table, and staff when it has been taken down. */
function drafts_may(array $d, int $userid): bool
{
    return $d['state'] === 'out' || ((int)$d['userid'] === $userid && $d['state'] === 'draft') || ($d['state'] === 'down' && staff_can(MCC_DRAFT_STAFF));
}

/** Go in. Null, or why not. Whatever night they were in is over. */
function drafts_enter(int $userid, int $id): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $id): ?string {
        $db->value('SELECT `no` FROM `v4_draft_runs` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $d = $db->row('SELECT `id`, `userid`, `state`, `rev`, `plan` FROM `v4_drafts` WHERE `id` = ?', [$id]);
        if ($d === null || !drafts_may($d, $userid)) {
            return 'That job is not on the board any more.';
        }
        $map = drafts_plan($d)['map'];
        if (!str_contains($map, 'E') || !str_contains($map, 'V')) {
            return 'It needs a way in and a vault before anybody can go in.';
        }
        $m = $db->row('SELECT `known`, `traps` FROM `v4_draft_marks` WHERE `design` = ? AND `userid` = ?', [$id, $userid]) ?? ['known' => 0, 'traps' => ''];
        if ((int)$d['userid'] === $userid) {                                   // whoever drew it knows where everything is
            $m = ['known' => MCC_DRAFT_DAWN, 'traps' => implode(',', array_keys(array_intersect(str_split($map), ['t', 'b'])))];
        }
        $db->exec("INSERT INTO `v4_draft_runs` (`userid`, `design`, `rev`, `known`, `traps`) VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE `no` = `no` + 1, `design` = VALUES(`design`), `rev` = VALUES(`rev`), `known` = VALUES(`known`), `traps` = VALUES(`traps`), `moves` = '', `state` = 'on', `began` = 0, `secs` = 0, `news` = ''", [$userid, $id, (int)$d['rev'], (int)$m['known'], (string)$m['traps']]);
        return null;
    });
}

/** The night a player is in or was last in, with its job, or null. */
function drafts_night(int $userid): ?array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_draft_runs` WHERE `userid` = ?', [$userid]);
    $d = $r === null ? null : drafts_get((int)$r['design']);
    return $d === null || (int)$d['rev'] !== (int)$r['rev'] || (!drafts_may($d, $userid) && $r['state'] === 'on') ? null : ['run' => $r, 'job' => $d, 'plan' => drafts_plan($d)];
}

/** Traps found, stored as "17,40": [square => letter]. */
function drafts_traps(string $map, string $stored): array
{
    $out = [];
    foreach (array_filter(explode(',', $stored), 'strlen') as $c) {
        if (in_array($map[(int)$c] ?? '', ['t', 'b'], true)) {
            $out[(int)$c] = $map[(int)$c];
        }
    }
    return $out;
}

/** What the player may see of the night they are in. */
function drafts_see(array $run, array $plan, ?array $s = null): array
{
    $s ??= draft_replay($plan, $run['moves']) ?? draft_begin($plan);
    $v = draft_view($plan, $s, (int)$run['known'], drafts_traps($plan['map'], $run['traps']));
    $ear = draft_ear(draft_floor($plan), $v);
    return $v + ['no' => (int)$run['no'], 'words' => drafts_tell($s), 'ear' => $ear, 'label' => draft_ear_label($ear)];
}

/** The last turn in words, for the line under the drawing and for people who cannot see it. */
function drafts_tell(array $s): string
{
    $who = fn (int $k): string => $k < 0 ? 'Somebody' : ($s['watch'][$k][0] === 'g' ? 'A guard' : 'A camera');
    $say = [];
    foreach ($s['say'] as [$what, $n]) {
        $say[$what] = match ($what) {
            'pick' => 'The lock is giving. ' . (MCC_DRAFT_PICK - $s['work'][$n] === 1 ? 'Once more.' : 'Twice more.'),
            'open' => 'The lock is open.',
            'crack' => 'You work at the vault. ' . (MCC_DRAFT_CRACK - $s['work'][$n] === 1 ? 'One more turn.' : MCC_DRAFT_CRACK - $s['work'][$n] . ' more turns.'),
            'loot' => 'It is open, and it is yours. Now get out.',
            'key' => 'You have the key to the steel.',
            'dark' => 'The cameras are blind for ' . MCC_DRAFT_DARK . ' turns.',
            'coin' => 'The coin rings on the floor at ' . draft_square($n) . '. Heads turn.',
            'board' => 'The board under your foot speaks up. Heads turn.',
            'plate' => 'The floor gives under you, and a bell rings.',
            'rung' => 'You have been lucky once. There is no twice.',
            'seen' => $who($n) . ' saw something. Once more and you are done.',
            'caught' => $n < 0 ? 'The bell brings everybody.' : $who($n) . ($s['watch'][$n][0] === 'g' ? ' has you.' : ' has your face.'),
            'dawn' => 'It is light outside. You stayed too long.',
            'out' => 'You are out, with the goods.',
        };
    }
    return implode(' ', $say) ?: ($s['t'] === 0 ? 'You are in the doorway. Nobody can see you here. Watch them for as long as you like.' : ($s['dark'] > 0 ? "The cameras come back in {$s['dark']}." : 'You are at ' . draft_square($s['at']) . '.'));
}

/** Plates and boards that were come across just now, in words. $new: [square => letter]. */
function drafts_tell_found(array $new): string
{
    return implode(' ', array_map(fn (int $c, string $t): string => ($t === 't' ? 'You notice a plate in the floor at ' : 'You notice a loose board at ') . draft_square($c) . '.', array_keys($new), $new));
}

/**
 * Play moves on from $s, which is the night of $run as it stands. $walk: they are a route drawn on the plan, so it is walked as somebody with their
 * eyes open would: it goes past locks and keys, and stops at whatever else happens, at anything new in the floor, and before a step
 * that somebody would probably see; with $sure the first is taken all the same. What it stops for is only ever what the player could see (draft_wary()).
 * Returns ['steps' => what happened at each, 'film' => the view after each but the last, 'words' => what to say]. $s and $run['moves'] go on.
 */
function drafts_walk(array $plan, array &$s, array &$run, string $moves, bool $walk, bool $sure = false): array
{
    $steps = $film = $told = [];
    $known = (int)$run['known'];
    $traps = drafts_traps($plan['map'], $run['traps']);
    foreach ($moves === '' ? [] : str_split(substr($moves, 0, $walk ? MCC_DRAFT_WALK_SEND : MCC_DRAFT_SEND)) as $i => $m) {
        if ($walk && ($i > 0 || !$sure) && ($k = draft_wary($plan, $s, $known, $m)) >= 0) {
            $told[] = ($i === 0 ? 'Not yet: ' : 'You stop: ') . ($s['watch'][$k][0] === 'g' ? 'a guard' : 'a camera') . ' would probably see you on the next step.' . ($i === 0 ? ' Wait a turn, or press Go again to risk it.' : '');
            break;
        }
        $had = $s['found'] + $traps;
        $was = $walk && $i > 0 ? draft_view($plan, $s, $known, $traps) + ['words' => drafts_tell($s)] : null;
        if (!draft_move($plan, $s, $m)) {
            break;
        }
        if ($was !== null) {
            $film[] = $was;
        }
        $run['moves'] .= $m;
        $steps[] = $s['say'];
        $new = array_diff_key($s['found'], $had);
        $said = array_diff(array_column($s['say'], 0), ['pick', 'crack', 'open']);
        $what = array_diff($said, ['key']);                                    // you walked over it to pick it up
        if ($said) {
            $told[] = drafts_tell($s);
        }
        if ($new) {
            $told[] = drafts_tell_found($new);
        }
        if ($walk && ($what || $new)) {
            break;
        }
    }
    $last = drafts_tell($s);
    if ($steps && !in_array($last, $told, true) && $s['st'] === 'on') {
        $told = $s['say'] ? [...$told, $last] : [$last, ...$told];
    }
    return ['steps' => $steps, 'film' => $film] + ($told ? ['words' => implode(' ', $told)] : []);
}

/**
 * Moves from a player: $moves, to be made after the first $after of night $no. Whatever does not fit there any more (a page that was behind, the
 * same press twice) changes nothing, and the answer is always how things stand now. Null when there is no such night.
 */
function drafts_send(int $userid, int $no, int $after, string $moves, ?int $now = null, bool $walk = false, bool $sure = false): ?array
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $no, $after, $moves, $now, $walk, $sure): ?array {
        $run = $db->row('SELECT * FROM `v4_draft_runs` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $d = $run === null ? null : $db->row('SELECT * FROM `v4_drafts` WHERE `id` = ?', [$run['design']]);
        if ($d === null || (int)$run['no'] !== $no || (int)$d['rev'] !== (int)$run['rev']) {
            return null;
        }
        $plan = drafts_plan($d);
        $s = draft_replay($plan, $run['moves']) ?? draft_begin($plan);
        if ($run['state'] !== 'on' || strlen($run['moves']) !== $after || !drafts_may($d, $userid)) {
            return drafts_see($run, $plan, $s) + ['steps' => []];
        }
        $was = strlen($run['moves']);
        $did = drafts_walk($plan, $s, $run, $moves, $walk, $sure);
        if (!$did['steps']) {
            return $did + drafts_see($run, $plan, $s);
        }
        $mine = (int)$d['userid'] === $userid;
        if ($was === 0) {
            $run['began'] = $now;
            if (!$mine && $d['state'] === 'out') {
                $db->exec('INSERT IGNORE INTO `v4_draft_marks` (`design`, `userid`, `at`) VALUES (?, ?, ?)', [$d['id'], $userid, $now]);
                $db->exec('UPDATE `v4_draft_marks` SET `tries` = `tries` + 1, `at` = ? WHERE `design` = ? AND `userid` = ?', [$now, $d['id'], $userid]);
                $db->exec('UPDATE `v4_drafts` SET `tries` = `tries` + 1 WHERE `id` = ?', [$d['id']]);
            }
        }
        $run['state'] = $s['st'];
        $run['secs'] = max(1, $now - (int)$run['began']);
        $run['known'] = max((int)$run['known'], draft_learned($s));
        $run['traps'] = implode(',', array_keys($s['found'] + drafts_traps($plan['map'], $run['traps'])));
        $run['news'] = $s['st'] === 'on' ? '' : (string)json_encode(drafts_settle($userid, $d, $plan, $s, $run, $now));
        $db->exec('UPDATE `v4_draft_runs` SET `moves` = ?, `state` = ?, `known` = ?, `traps` = ?, `began` = ?, `secs` = ?, `news` = ? WHERE `userid` = ?',
            [$run['moves'], $run['state'], $run['known'], $run['traps'], $run['began'], $run['secs'], $run['news'], $userid]);
        return $did + drafts_see($run, $plan, $s);
    });
}

/** Walk away from the night you are in. What you saw you still know. */
function drafts_leave(int $userid, int $no): bool
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $no): bool {
        $run = $db->row("SELECT * FROM `v4_draft_runs` WHERE `userid` = ? AND `no` = ? AND `state` = 'on' FOR UPDATE", [$userid, $no]);
        if ($run === null) {
            return false;
        }
        $db->exec("UPDATE `v4_draft_runs` SET `state` = 'left' WHERE `userid` = ?", [$userid]);
        $db->exec('UPDATE `v4_draft_marks` SET `known` = GREATEST(`known`, ?), `traps` = ? WHERE `design` = ? AND `userid` = ?', [(int)$run['known'], $run['traps'], $run['design'], $userid]);
        return true;
    });
}

/**
 * A night is over: records, reputation, and what it pays. Inside the transaction that made the last move. Returns what there is to tell:
 * 'proof' it can go up now, 'first' the first ever to do it, 'new' the first time you have, 'moves' and 'secs' records, 'pay', 'day'.
 */
function drafts_settle(int $userid, array $d, array $plan, array $s, array $run, int $now): array
{
    global $db;
    $won = $s['st'] === 'out';
    $id = (int)$d['id'];
    $moves = strlen($run['moves']);
    if ((int)$d['userid'] === $userid || $d['state'] !== 'out') {
        if ($won && $d['state'] === 'draft' && ($d['proof'] === '' || $moves < strlen($d['proof']))) {
            $db->exec('UPDATE `v4_drafts` SET `proof` = ? WHERE `id` = ? AND `rev` = ?', [$run['moves'], $id, $d['rev']]);
        }
        return $won && $d['state'] === 'draft' ? ['proof' => 1] : [];
    }
    $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $d = $db->row('SELECT * FROM `v4_drafts` WHERE `id` = ? FOR UPDATE', [$id]);
    $m = $db->row('SELECT * FROM `v4_draft_marks` WHERE `design` = ? AND `userid` = ? FOR UPDATE', [$id, $userid]);
    $owner = (int)$d['userid'];
    $counts = (int)$m['counts'];
    $clean = $s['nerve'] > 0 ? 1 : 0;
    $today = drafts_day($now);
    $news = [];
    $new = $won && (int)$m['beaten_at'] === 0;
    $fresh = false;
    if ($counts === 0 && ($won || $moves >= MCC_DRAFT_REAL)) {                 // the first night that was more than a look round the door
        $counts = $owner === 0 || drafts_strangers($userid, $owner) ? 1 : 2;
        $fresh = $counts === 1 && $owner > 0;
        $d['people'] += $counts === 1 ? 1 : 0;
        $db->exec('UPDATE `v4_drafts` SET `people` = ? WHERE `id` = ?', [$d['people'], $id]);
    }
    foreach ($fresh ? [min($userid, $owner), max($userid, $owner)] : ($won ? [$userid] : []) as $who) {
        $held[$who] = drafts_hold($who);
    }
    if ($fresh) {
        $o = $held[$owner];
        $n = (int)$o['owed_day'] === $today ? (int)$o['owed_n'] : 0;
        $each = 0;
        if ($n < MCC_DRAFT_PAY_TRIES) {
            $each = drafts_pay('try', (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$owner], 1));
            $each = max(0, min($each, $each * MCC_DRAFT_PAY_TRIES * MCC_DRAFT_PURSE - (int)$o['owed']));
        }
        $db->exec('UPDATE `v4_draft_people` SET `rep` = `rep` + ?, `owed` = `owed` + ?, `owed_day` = ?, `owed_n` = ? WHERE `userid` = ?', [MCC_DRAFT_REP['try'], $each, $today, min(MCC_DRAFT_PAY_TRIES, $n + 1), $owner]);
    }
    if ($won) {
        $me = $held[$userid];
        $pay = 0;
        $paid = (int)$me['pay_day'] === $today ? (int)$me['pay_n'] : 0;
        if ($new && $counts === 1 && $paid < MCC_DRAFT_PAY_FIRSTS) {
            $pay += drafts_pay('first', $level);
            $paid++;
        }
        $day = $counts === 1 && (int)$me['day_day'] !== $today && (int)$db->value('SELECT `design` FROM `v4_draft_days` WHERE `day` = ?', [$today], 0) === $id;
        if ($day) {
            $pay += drafts_pay('day', $level);
            $news['day'] = 1;
        }
        $first = (int)$d['first_by'] === 0 && $counts === 1;
        $db->exec('UPDATE `v4_draft_people` SET `beaten` = `beaten` + ?, `firsts` = `firsts` + ?, `pay_day` = ?, `pay_n` = ?, `day_day` = ? WHERE `userid` = ?',
            [$new && $counts === 1 ? 1 : 0, $first ? 1 : 0, $today, $paid, $day ? $today : (int)$me['day_day'], $userid]);
        if ($pay > 0) {
            wallet_give($userid, 'money', $pay);
            $news['pay'] = $pay;
        }
        $set = ['beaten' => (int)$d['beaten'] + ($new && $counts === 1 ? 1 : 0)];
        if ($counts === 1 && ((int)$d['best_moves'] === 0 || $moves < (int)$d['best_moves'])) {
            $set += ['best_moves' => $moves, 'best_by' => $userid, 'best_run' => $run['moves']];
            $news['moves'] = 1;
        }
        if ($counts === 1 && ((int)$d['best_secs'] === 0 || (int)$run['secs'] < (int)$d['best_secs'])) {
            $set += ['best_secs' => (int)$run['secs'], 'secs_by' => $userid];
            $news['secs'] = 1;
        }
        if ($first) {
            $set += ['first_by' => $userid, 'first_at' => $now];
            $news['first'] = 1;
            $by = $d['city'] !== null ? $d['name'] . ', which nobody had done' : 'a job in the Drafting Room that nobody else had';
            wire_post('heist', $userid, "was the first to do {$by}");
            if ($owner > 0) {
                event_add($owner, "<a href='viewuser.php?u={$userid}'>" . people_name($userid, (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], '')) . "</a> is the first to do your job, <a href='vaults.php?job={$id}'>" . text_show($d['name']) . '</a>.');
            }
        }
        $db->exec('UPDATE `v4_drafts` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `id` = ?', [...array_values($set), $id]);
        if ($new) {
            $news['new'] = 1;
            if ($counts === 1) {
                progress_add($userid, 'jobs_beaten');
            }
        }
    } else {
        $db->exec('INSERT INTO `v4_draft_falls` (`design`, `cell`, `n`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `n` = `n` + 1', [$id, $s['at']]);
    }
    $better = $won && ((int)$m['moves'] === 0 || $moves < (int)$m['moves']);
    $db->exec('UPDATE `v4_draft_marks` SET `known` = GREATEST(`known`, ?), `traps` = ?, `counts` = ?, `moves` = ?, `secs` = ?, `clean` = GREATEST(`clean`, ?), `beaten_at` = ?, `at` = ? WHERE `design` = ? AND `userid` = ?', [(int)$run['known'], $run['traps'], $counts,
        $better ? $moves : (int)$m['moves'], $won ? ((int)$m['secs'] === 0 ? (int)$run['secs'] : min((int)$m['secs'], (int)$run['secs'])) : (int)$m['secs'], $won ? $clean : 0, $new ? $now : (int)$m['beaten_at'], $now, $id, $userid]);
    return $news;
}

/** Stars for a job, from somebody who has played it. Null, or why not. Giving others later changes them. */
function drafts_rate(int $userid, int $id, int $stars): ?string
{
    global $db;
    if ($stars < 1 || $stars > 5) {
        return 'One to five.';
    }
    return $db->transaction(function () use ($db, $userid, $id, $stars): ?string {
        $d = $db->row("SELECT `id`, `userid`, `stars`, `votes` FROM `v4_drafts` WHERE `id` = ? AND `state` = 'out' FOR UPDATE", [$id]);
        $m = $db->row('SELECT `stars`, `counts` FROM `v4_draft_marks` WHERE `design` = ? AND `userid` = ? FOR UPDATE', [$id, $userid]);
        if ($d === null) {
            return 'That job is not on the board any more.';
        }
        if ($m === null || (int)$m['counts'] === 0) {
            return 'Play it first. You cannot judge a building from the street.';
        }
        $was = (int)$m['stars'];
        $db->exec('UPDATE `v4_draft_marks` SET `stars` = ? WHERE `design` = ? AND `userid` = ?', [$stars, $id, $userid]);
        if ((int)$m['counts'] === 1 && $was !== $stars) {
            $sum = (int)$d['stars'] - $was + $stars;
            $votes = (int)$d['votes'] + ($was === 0 ? 1 : 0);
            $db->exec('UPDATE `v4_drafts` SET `stars` = ?, `votes` = ?, `rank` = ? WHERE `id` = ?', [$sum, $votes, round(($sum + 9) / ($votes + 3), 3), $id]);
            $rep = (($stars >= 4) <=> ($was >= 4)) * MCC_DRAFT_REP['liked'];
            if ($rep !== 0 && (int)$d['userid'] > 0) {
                drafts_hold((int)$d['userid']);
                $db->exec('UPDATE `v4_draft_people` SET `rep` = `rep` + ? WHERE `userid` = ?', [$rep, $d['userid']]);
            }
        }
        return null;
    });
}

/* ---- what goes on by itself ---- */

/** The job of the day. Picked by the first person to look at the board that day, from the ratings; one of the city's own when players have none good enough yet. */
function drafts_today(?int $now = null): int
{
    global $db;
    $now ??= time();
    $day = drafts_day($now);
    $id = (int)$db->value("SELECT `t`.`design` FROM `v4_draft_days` AS `t` INNER JOIN `v4_drafts` AS `d` ON `d`.`id` = `t`.`design` WHERE `t`.`day` = ? AND `d`.`state` = 'out'", [$day], 0);
    if ($id > 0) {
        return $id;
    }
    $rested = $now - MCC_DRAFT_DAY_REST * 86400;
    $pick = $db->row("SELECT `id`, `userid`, `name` FROM `v4_drafts` WHERE `state` = 'out' AND `city` IS NULL AND `votes` >= ? AND `rank` >= ? AND `day_at` < ? ORDER BY `rank` DESC, `votes` DESC, `id` LIMIT 1", [MCC_DRAFT_DAY_VOTES, MCC_DRAFT_DAY_RANK, $rested])
        ?? $db->row("SELECT `id`, `userid`, `name` FROM `v4_drafts` WHERE `state` = 'out' AND `city` IS NOT NULL ORDER BY `day_at`, `grade`, `id` LIMIT 1");
    if ($pick === null) {
        return 0;
    }
    $db->transaction(function () use ($db, $day, $pick, $now): void {
        // one that was taken down during its day gives its place to another
        $db->exec("DELETE `t` FROM `v4_draft_days` AS `t` LEFT JOIN `v4_drafts` AS `d` ON `d`.`id` = `t`.`design` AND `d`.`state` = 'out' WHERE `t`.`day` = ? AND `d`.`id` IS NULL", [$day]);
        if ($db->exec('INSERT IGNORE INTO `v4_draft_days` (`day`, `design`) VALUES (?, ?)', [$day, $pick['id']]) !== 1) {
            return;
        }
        $db->exec('UPDATE `v4_drafts` SET `day_at` = ? WHERE `id` = ?', [$now, $pick['id']]);
        if ((int)$pick['userid'] > 0) {
            drafts_hold((int)$pick['userid']);
            $db->exec('UPDATE `v4_draft_people` SET `rep` = `rep` + ? WHERE `userid` = ?', [MCC_DRAFT_REP['day'], $pick['userid']]);
            event_add((int)$pick['userid'], "Your job, <a href='vaults.php?job={$pick['id']}'>" . text_show($pick['name']) . '</a>, is the job of the day in the Drafting Room.');
            wire_post('event', (int)$pick['userid'], 'drew the job of the day in the Drafting Room');
        }
    });
    return (int)$db->value('SELECT `design` FROM `v4_draft_days` WHERE `day` = ?', [$day], 0);
}

/** One resident, if one is due, has a go at a new job. Runs when somebody looks at the room; a few milliseconds. */
function drafts_crowd(?int $now = null): bool
{
    global $db;
    $now ??= time();
    if (random_int(1, 50) === 1) {
        dares_sweep($now);
    }
    $id = (int)$db->value('SELECT `id` FROM `v4_drafts` WHERE `crowd_due` BETWEEN 1 AND ? ORDER BY `crowd_due` LIMIT 1', [$now], 0);
    if ($id === 0) {
        return false;
    }
    return $db->transaction(function () use ($db, $id, $now): bool {
        $d = $db->row('SELECT `id`, `plan`, `state`, `crowd`, `crowd_due`, `crowd_say` FROM `v4_drafts` WHERE `id` = ? AND `crowd_due` BETWEEN 1 AND ? FOR UPDATE', [$id, $now]);
        if ($d === null) {
            return false;
        }
        $n = (int)$d['crowd'] + 1;
        $next = $n >= MCC_DRAFT_CROWD || $d['state'] !== 'out' ? 0 : max((int)$d['crowd_due'], $now - 86400) + random_int(...MCC_DRAFT_CROWD_WAIT);
        $all = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1', [], 0);
        $who = $all === 0 ? null : $db->row('SELECT `r`.`userid`, `u`.`username` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 ORDER BY `r`.`userid` LIMIT 1 OFFSET ' . random_int(0, $all - 1));
        if ($who === null || $d['state'] !== 'out') {                          // nobody lives here: ask again tomorrow
            $db->exec('UPDATE `v4_drafts` SET `crowd_due` = ? WHERE `id` = ?', [$d['state'] === 'out' ? $now + 86400 : 0, $id]);
            return false;
        }
        // the first few have never been in; those who come later have heard about it
        $s = draft_walker(drafts_plan($d), random_int(4, 24), $n > 4 && random_int(0, 1) ? MCC_DRAFT_DAWN : 0);
        $out = $s['st'] === 'out';
        if (!$out) {
            $db->exec('INSERT INTO `v4_draft_falls` (`design`, `cell`, `n`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `n` = `n` + 1', [$id, $s['at']]);
        }
        $say = array_slice([[(int)$who['userid'], (string)$who['username'], $out ? 1 : 0, $s['at'], $s['t']], ...(array)json_decode((string)$d['crowd_say'], true)], 0, 5);
        $db->exec('UPDATE `v4_drafts` SET `crowd` = ?, `crowd_out` = `crowd_out` + ?, `crowd_due` = ?, `crowd_say` = ? WHERE `id` = ?', [$n, $out ? 1 : 0, $next, json_encode($say, JSON_INVALID_UTF8_SUBSTITUTE), $id]);
        return true;
    });
}

/* ---- staff ---- */

/** Take a player's job off the board, or put it back. Null, or why not. The caller has checked the permission. */
function drafts_staff(int $id, bool $down, string $why): ?string
{
    global $db;
    $why = text_cut(text_clean($why), 200);
    if ($down && $why === '') {
        return 'Say why. Whoever drew it will read it.';
    }
    $d = $db->row('SELECT `id`, `userid`, `name`, `state` FROM `v4_drafts` WHERE `id` = ?', [$id]);
    if ($d === null || $db->exec('UPDATE `v4_drafts` SET `state` = ?, `why` = ? WHERE `id` = ? AND `state` = ?', [$down ? 'down' : 'out', $down ? $why : '', $id, $down ? 'out' : 'down']) !== 1) {
        return 'It is that way already.';
    }
    staff_log(($down ? 'Took down' : 'Put back') . " job {$id} in the Drafting Room, \"{$d['name']}\", by [{$d['userid']}]" . ($down ? ", reason: {$why}" : ''));
    if ((int)$d['userid'] > 0) {
        event_add((int)$d['userid'], 'Staff ' . ($down ? 'took' : 'put') . ' your job ' . text_show($d['name']) . ($down ? ' off the board in the Drafting Room. The reason they gave: ' . text_show($why) : ' back on the board in the Drafting Room.'));
    }
    return null;
}
