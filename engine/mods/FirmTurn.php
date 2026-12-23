<?php
declare(strict_types=1);

/**
 * LMCodes: something to do for whoever works for another player. Once a day something comes up at their post, with two or three ways to deal with it, and the reasons on
 * the page. The words are in engine/firms/turns.php, what is seen in FirmTurnView.php.
 *
 *   Which one     each player goes round the whole list for their trade and post (32 of them) in an order of their own, a day at a time, the trade's own spread evenly
 *                 among the rest and one of those first. What they did in the last MCC_TURN_AGAIN days does not come back.
 *   A gamble      its chance is worked out from the choice, from how good they are at the post, and from what is true today: the weather, the state of the place, the law.
 *                 It is written on the button and rolled once, when it is pressed.
 *   For the worker  at once: 1% of the trade, or a part of a night's lesson when they know it all. Never money.
 *   For the company nothing until the books close. Then everything its people did that day goes in together, and however many they are it is worth no more than
 *                 MCC_TURN_MOST points up and MCC_TURN_LEAST down. A point is one percent of one day's trade, or about as much in the name, the place, the crew or the law.
 *   Nobody is ruined  no choice takes anything from the till, orders goods, or shuts a door. What goes wrong stops counting at the floors in MCC_TURN_FLOOR, and does not count
 *                 at all once the owner has been away for more than MCC_FIRM_AWAY[0] days.
 *   Thanks        the owner can thank one person a day: with a word, or with a purse from the till. A purse and the wage together never pass what a wage alone may be,
 *                 so it moves no more money between two accounts than hiring somebody already could.
 *
 * What it comes to, in the owner's profit a day over a year at size 1 (tools/dev/firms.php --turns=one|help|spite, 60 years of each):
 *   one worker who picks anything          +1 to +4% for an average owner
 *   the cap, played perfectly every day    +5 to +10% for an average owner, +2 to +5% for an excellent one, however many workers or accounts there are
 *   the worst choice open, every day       -4 to -5% for an average owner
 * Not doing it costs nothing: it has no streak and nothing is counted against anybody.
 */
const MCC_TURN_AGAIN = 30;                 // days before the same thing can come up again for somebody who dealt with it
const MCC_TURN_MOST = 3;                   // points a day that all the workers of a company together can add. The cap, whoever owns the accounts
const MCC_TURN_LEAST = 2;                  // ...and that they can take away
const MCC_TURN_POINT = ['T' => 1, 'R' => 2, 'C' => 3, 'M' => 1, 'H' => 8];      // a point of each: percent of tonight's trade, of 1000 name, of 1000 upkeep, of 100 morale, of 1000 attention
const MCC_TURN_FLOOR = ['rep' => 350, 'cond' => 650, 'morale' => 40, 'heat' => 200];               // a worker's mistake cannot push a company past these
const MCC_TURN_LESSON = 0.30;              // of a night's lesson
const MCC_TURN_PURSE = 50;                 // percent of a hired hand's wage at that post
const MCC_TURN_THANK_DAYS = 7;             // how far back the owner can say thank you
const MCC_TURN_TIPS = ['wet', 'fog', 'storm', 'low', 'hot'];

/* ---- which one ---- */

/** Everything that can come up at a post, the trade's own first: key => the thing itself. */
function firm_turn_pool(string $kind, string $post): array
{
    $w = firm_words('turns');
    $out = ['own' => [], 'all' => []];
    foreach ($w['kind'][$kind] ?? [] as $i => $t) {
        $out['own']["k{$i}"] = $t;
    }
    foreach ($w['post']["{$kind}.{$post}"] ?? [] as $i => $t) {
        $out['own']["p{$i}"] = $t;
    }
    foreach ($w['all'] as $i => $t) {
        $out['all']["a{$i}"] = $t;
    }
    return $out;
}

/** The order in which they come round for one player: shuffled by who they are, the trade's own spread evenly and one of them first. */
function firm_turn_order(int $userid, string $kind, string $post): array
{
    $lists = [];
    foreach (firm_turn_pool($kind, $post) as $which => $list) {
        $keys = array_keys($list);
        usort($keys, fn (string $a, string $b): int => crc32("turn|{$userid}|{$a}") <=> crc32("turn|{$userid}|{$b}") ?: strcmp($a, $b));
        $lists[$which] = $keys;
    }
    $n = count($lists['own']) + count($lists['all']);
    $own = max(1, count($lists['own']));
    $out = [];
    for ($i = 0; $i < $n; $i++) {
        $which = $lists['own'] && ($i * $own) % $n < $own || !$lists['all'] ? 'own' : 'all';
        $out[] = array_shift($lists[$which]);
    }
    return $out;
}

/** What comes up for somebody on a day. $done: the rows of what they have dealt with lately. */
function firm_turn_key(int $userid, string $kind, string $post, int $since, int $day, array $done = []): string
{
    $order = firm_turn_order($userid, $kind, $post);
    $had = [];
    foreach ($done as $r) {
        if ((int)$r['day'] < $day && (int)$r['day'] >= $day - MCC_TURN_AGAIN && ($r['what'][0] === 'a' || ($r['kind'] === $kind && ($r['what'][0] === 'k' || $r['post'] === $post)))) {
            $had[$r['what']] = true;
        }
    }
    $at = max(0, $day - $since);
    foreach (array_keys($order) as $i) {
        $key = $order[($at + $i) % count($order)];
        if (!isset($had[$key])) {
            return $key;
        }
    }
    return $order[$at % count($order)];
}

function firm_turn_find(string $kind, string $post, string $key): ?array
{
    $pool = firm_turn_pool($kind, $post);
    return $pool['own'][$key] ?? $pool['all'][$key] ?? null;
}

/** Who works beside them today: somebody the company hired by name, or one of the three regulars that every place has. */
function firm_turn_mate(array $f, int $userid, int $day): array
{
    $here = array_values(array_filter(firm_hands($f), fn (array $h): bool => $h['o'] === 0));
    $n = crc32("mate|{$f['id']}|{$userid}|{$day}");
    return $here ? $here[$n % count($here)] : hand_new(crc32("regular|{$f['id']}|" . $n % 3), $f['kind'], 20000);
}

/** A line with the names in it. Plain text. */
function firm_turn_text(string $line, string $kind, string $mate, string $boss, string $firm): string
{
    $w = firm_words('turns')['words'][$kind];
    $line = preg_replace_callback('/(^|[.?!] )\{(thing|goods|many|one|place)\}/', fn (array $m): string => $m[1] . ucfirst($w[$m[2]]), $line);
    return strtr($line, ['{hand}' => explode(' ', $mate)[0], '{boss}' => $boss !== '' ? $boss : 'the owner', '{firm}' => $firm, '{thing}' => $w['thing'], '{goods}' => $w['goods'], '{many}' => $w['many'], '{one}' => $w['one'], '{place}' => $w['place']]);
}

/* ---- the chance of a gamble ---- */

/** Whether something that makes a gamble likelier, or less likely, is true today. */
function firm_turn_true(string $tip, array $f, string $sky): bool
{
    return match ($tip) { 'wet' => $sky === 'rain' || $sky === 'storm', 'fog' => $sky === 'fog', 'storm' => $sky === 'storm', 'low' => (int)$f['cond'] < 600, 'hot' => (int)$f['heat'] > 250, default => false };
}

/** The chance of a gamble, in percent, and what moved it: [percent, [[points, why], ...]]. $q is firm_quality(). */
function firm_turn_chance(int $base, float $q, ?array $tip, array $f, string $sky): array
{
    $why = [];
    $you = (int)round(($q - 0.95) * 60);
    if ($you !== 0) {
        $why[] = [$you, $you > 0 ? 'you are good at this post' : 'you are still learning this post'];
    }
    if ($tip !== null && firm_turn_true($tip[0], $f, $sky)) {
        $why[] = [$tip[1], $tip[2]];
    }
    return [max(10, min(90, $base + array_sum(array_column($why, 0)))), $why];
}

/* ---- what a choice does ---- */

/** 'T2 m' as [['T', 2], ['m', 1]]. */
function firm_turn_parts(string $does): array
{
    return array_map(fn (string $x): array => [$x[0], (int)(substr($x, 1) ?: 1)], array_values(array_filter(explode(' ', $does))));
}

/**
 * Everything the workers did on a day, put into the company together: before its day is worked out, because trade counts the same night. $turns is a list of what each did, first come first.
 * Returns for each of them the part that counted. Pure: the game and tools/dev/firms.php run the same.
 */
function firm_turns_count(array &$f, array $turns, int $day): array
{
    [$up, $down, $trade, $out] = [MCC_TURN_MOST, MCC_TURN_LEAST, 0, []];
    $minded = $day - (int)$f['tended'] <= MCC_FIRM_AWAY[0];
    foreach ($turns as $i => $does) {
        $did = [];
        foreach (firm_turn_parts($does) as [$what, $n]) {
            $good = ctype_upper($what);
            $key = strtoupper($what);
            if (!isset(MCC_TURN_POINT[$key])) {
                continue;                                        // the worker's own, and settled with them already
            }
            $n = min($n, $good ? $up : ($minded ? $down : 0));
            $col = ['R' => 'rep', 'C' => 'cond', 'M' => 'morale', 'H' => 'heat'][$key] ?? '';
            if ($n > 0 && !$good && $col !== '') {               // a mistake stops at the floor
                $room = $key === 'H' ? MCC_TURN_FLOOR['heat'] - (int)$f['heat'] : (int)$f[$col] - MCC_TURN_FLOOR[$col];
                $n = min($n, max(0, intdiv($room, MCC_TURN_POINT[$key])));
            }
            if ($n < 1) {
                continue;
            }
            $good ? $up -= $n : $down -= $n;
            $did[] = $what . ($n > 1 ? $n : '');
            $move = $n * MCC_TURN_POINT[$key] * ($good === ($key !== 'H') ? 1 : -1);
            if ($key === 'T') {
                $trade += $move;
            } else {
                $f[$col] = max(0, min($key === 'M' ? 100 : 1000, (int)$f[$col] + $move));
            }
        }
        $out[$i] = implode(' ', $did);
    }
    if ($trade !== 0) {
        $f['st']['boost'][] = [$trade, 1];                       // for this one day
    }
    return $out;
}

/** The night's part of it, inside the transaction that closes day $day, before firm_day(). One read, and one write for each who did something. */
function firm_turns_night(array &$f, int $day): array
{
    global $db;
    $rows = $db->all('SELECT `t`.`userid`, `t`.`does`, `t`.`mate`, `u`.`username` FROM `v4_firm_turns` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` WHERE `t`.`firm` = ? AND `t`.`day` = ? AND `t`.`closed` = 0 ORDER BY `t`.`at`, `t`.`userid`', [$f['id'], $day]);
    if (!$rows) {
        return [];
    }
    $say = [];
    foreach (firm_turns_count($f, array_column($rows, 'does'), $day) as $i => $counted) {
        $uid = (int)$rows[$i]['userid'];
        $db->exec('UPDATE `v4_firm_turns` SET `counted` = ?, `closed` = 1 WHERE `userid` = ? AND `day` = ?', [$counted, $uid, $day]);
        $like = 0;
        foreach (firm_turn_parts((string)$rows[$i]['does']) as [$what, $n]) {
            $like += $what === 'F' ? $n : ($what === 'f' ? -$n : 0);
        }
        if ($like !== 0 && firm_hands($f)) {                     // only people with names have opinions that last
            $f['st']['mates'][$uid] = max(-100, min(100, (int)($f['st']['mates'][$uid] ?? 0) + 2 * $like));
        }
        if ($counted !== '') {
            $say[] = $rows[$i]['username'] . ': ' . implode(', ', array_column(firm_turn_words($counted), 1));
        }
    }
    return $say ? ['Seen to by your people. ' . implode('. ', $say) . '.'] : [];
}

/** What a code means: [[good or not, the words], ...]. $me is what a lesson is worth to them, in words, or '' for "you learn". */
function firm_turn_words(string $does, string $skill = '1% of the trade', string $lesson = 'a little of the work'): array
{
    $out = [];
    foreach (firm_turn_parts($does) as [$what, $n]) {
        $more = $n > 1 ? 'much ' : '';
        $out[] = [ctype_upper($what), match ($what) {
            'T' => "trade +{$n}% tonight", 't' => "trade -{$n}% tonight", 'R' => "{$more}better name", 'r' => 'worse name', 'C' => "place in {$more}better shape", 'c' => 'wear and mess', 'M' => "{$more}happier crew", 'm' => 'grumbling',
            'H' => 'the law loses interest', 'h' => 'the law takes notice', 'S' => "you learn {$skill}", 'L' => "you learn {$lesson}", 'F' => 'they like you more', default => 'they like you less',
        }];
    }
    return $out;
}

/* ---- the player ---- */

/** What there is at somebody's post today, or null and why not. $p is firm_post_of(), $f the company, $done their rows of late. */
function firm_turn_now(int $userid, array $p, array $f, array $done, int $day): array
{
    foreach ($done as $r) {
        if ((int)$r['day'] === $day) {
            return ['row' => $r, 'why' => 'done'];
        }
    }
    if (($why = firm_turn_shut($f, $userid)) !== '') {
        return ['why' => $why];
    }
    $key = firm_turn_key($userid, $f['kind'], $p['post'], firm_today((int)$p['since']), $day, $done);
    return ['why' => '', 'key' => $key, 'turn' => firm_turn_find($f['kind'], $p['post'], $key), 'mate' => firm_turn_mate($f, $userid, $day)];
}

/** Why nothing comes up at a company today, or ''. */
function firm_turn_shut(array $f, int $userid): string
{
    return match (true) {
        $f['state'] !== 'open' => 'The shutters are down. Nothing comes up behind shutters.', (int)($f['st']['shut'] ?? 0) > 0 => 'The doors are closed by order. There is nothing to see to until they open.',
        (int)($f['st']['strike'] ?? 0) > 0 && ($f['st']['thread']['says'][$userid][0] ?? '') === 'picket' => 'You are out in front with the others. Whatever comes up in there today, it is not yours.', default => '',
    };
}

/** Whether somebody's post has something waiting. $p is firm_post_of(). It asks the database nothing, so any page that knows the post can say so. */
function firm_turn_waits(?array $p): bool
{
    return $p !== null && $p['state'] === 'open' && (int)($p['barred'] ?? 0) === 0 && (int)($p['turn_day'] ?? 0) < firm_today();
}

/** What a player has dealt with lately, newest first. */
function firm_turns_of(int $userid): array
{
    global $db;
    return $db->all('SELECT * FROM `v4_firm_turns` WHERE `userid` = ? AND `day` >= ? ORDER BY `day` DESC', [$userid, firm_today() - MCC_TURN_AGAIN - 1]);
}

/** Deal with today's. $day and $key are what the page showed. Once a day for each player, wherever they work, however often it is pressed. */
function firm_turn_do(int $userid, int $day, string $key, int $pick): array|string
{
    global $db;
    $sky = firm_world()[firm_today()]['sky'] ?? 'clear';
    $out = 'You have no post.';
    $db->attempt(function () use ($db, $userid, $day, $key, $pick, $sky, &$out) {
        $firm = (int)$db->value('SELECT `firm` FROM `v4_firm_staff` WHERE `userid` = ?', [$userid], 0);
        $f = $firm > 0 ? firm_get($firm, true) : null;           // the company first, then the player: the order of locks everywhere here
        $p = $f === null ? null : $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ? FOR UPDATE', [$userid, $firm]);
        if ($p === null) {
            return false;
        }
        $today = firm_today();
        $done = firm_turns_of($userid);
        $now = firm_turn_now($userid, $p, $f, $done, $today);
        if ($now['why'] !== '') {
            $out = $now['why'] === 'done' ? 'You have seen to today already. There will be something else tomorrow.' : $now['why'];
            return false;
        }
        $c = $now['turn'][3 + $pick] ?? null;
        if ($day !== $today || $key !== $now['key'] || $pick < 0 || $c === null) {
            $out = $day !== $today ? 'That was yesterday. Something else has come up.' : 'That is not what is in front of you.';
            return false;
        }
        $me = $db->row('SELECT `us`.*, `u`.`maxenergy`, `u`.`maxwill`, COALESCE(`k`.`skill`, 0) AS `skill`, (SELECT `username` FROM `users` WHERE `userid` = ?) AS `boss` FROM `users` AS `u` INNER JOIN `userstats` AS `us` ON `us`.`userid` = `u`.`userid`
            LEFT JOIN `v4_firm_skill` AS `k` ON `k`.`userid` = `u`.`userid` AND `k`.`kind` = ? WHERE `u`.`userid` = ?', [$f['owner'], $f['kind'], $userid]);
        [$won, $does, $said] = [-1, $c[2], $c[3] ?? ''];
        if (is_int($c[2])) {
            $won = random_int(1, 100) <= firm_turn_chance($c[2], firm_turn_quality($p, $me, $f['kind']), $now['turn'][2], $f, $sky)[0] ? 1 : 0;
            [$does, $said] = $won ? [$c[3], $c[5]] : [$c[4], $c[6]];
        }
        $mate = (string)$now['mate']['n'];
        $learned = firm_turn_teach($userid, $f['kind'], $p['post'], $does, $me);
        if ($db->exec('INSERT IGNORE INTO `v4_firm_turns` (`userid`, `day`, `firm`, `kind`, `post`, `what`, `pick`, `won`, `does`, `mate`, `learned`, `at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userid, $today, $f['id'], $f['kind'], $p['post'], $key, $pick, $won, $does, substr($mate, 0, 40), $learned, time()]) !== 1) {
            $out = 'You have seen to today already. There will be something else tomorrow.';
            return false;
        }
        $db->exec('UPDATE `v4_firm_staff` SET `turn_day` = ? WHERE `userid` = ?', [$today, $userid]);
        $out = ['won' => $won, 'does' => $does, 'learned' => $learned, 'title' => firm_turn_text($c[0], $f['kind'], $mate, (string)$me['boss'], $f['name']), 'said' => firm_turn_text($said, $f['kind'], $mate, (string)$me['boss'], $f['name'])];
        return true;
    });
    return $out;
}

/** How good somebody is at their post, from their row there and their stats. */
function firm_turn_quality(array $p, array $me, string $kind): float
{
    $post = MCC_FIRMS[$kind]['posts'][$p['post']];
    return firm_quality((float)$me[$post[1]], $post[2], (int)$me['skill'], (int)$p['courses'], (int)$p['knows'] === 1);
}

/** The worker's own part, given at once: 1% of the trade, or part of a lesson, for whoever knows it all or is given one. Returns it in words. */
function firm_turn_teach(int $userid, string $kind, string $post, string $does, array $me): string
{
    global $db;
    $got = array_column(firm_turn_parts($does), 1, 0);
    $said = [];
    $lessons = $got['L'] ?? 0;
    if (isset($got['S'])) {
        if ((int)$me['skill'] >= 100) {
            $lessons++;
        } else {
            $db->run('INSERT INTO `v4_firm_skill` (`userid`, `kind`, `skill`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `skill` = LEAST(100, `skill` + 1)', [$userid, $kind]);
            $said[] = '+1% of the trade';
        }
    }
    if ($lessons > 0) {
        $stat = MCC_FIRMS[$kind]['posts'][$post][1];             // one of five names
        $n = round($lessons * MCC_TURN_LESSON * firm_lesson_for(['userid' => $userid] + $me, $kind, $post, (int)$me['skill']), 2);
        $db->exec("UPDATE `userstats` SET `{$stat}` = `{$stat}` + ? WHERE `userid` = ?", [$n, $userid]);
        $said[] = firm_lesson_words($n, $stat);
    }
    return implode(' and ', $said);
}

/* ---- the owner ---- */

/** What the people of a company saw to in the last week, newest first, whether or not they still work there. One query. */
function firm_turns_week(int $firm): array
{
    global $db;
    return $db->all('SELECT `t`.*, `u`.`username`, `s`.`wage` FROM `v4_firm_turns` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `t`.`userid` AND `s`.`firm` = `t`.`firm`
        WHERE `t`.`firm` = ? AND `t`.`day` > ? ORDER BY `t`.`day` DESC, `t`.`at` DESC', [$firm, firm_today() - MCC_TURN_THANK_DAYS]);
}

/** What a purse holds for somebody at a post on a wage: half a hired hand's day, and with the wage never more than a wage may be. 0 when there is no room. */
function firm_turn_purse(string $kind, string $post, ?int $wage): int
{
    $hand = MCC_FIRMS[$kind]['posts'][$post][4] ?? 0;
    return $wage === null ? 0 : max(0, min(intdiv($hand * MCC_TURN_PURSE, 100), intdiv($hand * MCC_FIRM_WAGE_MAX, 100) - $wage));
}

/** The owner thanks somebody for something they did: one person a day, once for each thing. The company is locked. */
function firm_turn_thank(array &$f, int $who, int $day, bool $purse): array|string
{
    global $db;
    $today = firm_today();
    if ((int)($f['st']['thanked'] ?? 0) >= $today) {
        return 'You have thanked somebody today. Do it twice and they start to wonder what you want.';
    }
    $t = $db->row('SELECT `t`.*, `u`.`username`, `s`.`wage`, `s`.`post` AS `holds` FROM `v4_firm_turns` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `t`.`userid` AND `s`.`firm` = `t`.`firm`
        WHERE `t`.`userid` = ? AND `t`.`day` = ? AND `t`.`firm` = ? AND `t`.`day` > ? AND `t`.`thanks` = 0', [$who, $day, $f['id'], $today - MCC_TURN_THANK_DAYS]);
    if ($t === null) {
        return 'There is nothing there to thank them for, or you have already.';
    }
    $sum = $purse ? firm_turn_purse($f['kind'], (string)$t['holds'], $t['wage'] === null ? null : (int)$t['wage']) : 0;
    if ($purse && $sum < 1) {
        return $t['wage'] === null ? 'They do not work here any more. A word would still find them.' : 'Their wage is as high as anybody may be paid. A word will have to do.';
    }
    if ($purse && (firm_owed_total($f['id']) > 0 || (int)($f['st']['arrears'] ?? 0) > 0)) {
        return 'There are wages or rent owing. Those come first. A word costs nothing.';
    }
    if ($purse && $f['till'] - firm_reserve($f['id']) < $sum) {
        return 'The till has tonight&#39;s wages in it and not much more. A word costs nothing.';
    }
    if ($db->exec('UPDATE `v4_firm_turns` SET `thanks` = ?, `purse` = ? WHERE `userid` = ? AND `day` = ? AND `thanks` = 0', [$purse ? 2 : 1, $sum, $who, $day]) !== 1) {
        return 'You have thanked them for that already.';
    }
    if ($sum > 0) {
        if (!wallet_give($who, 'money', $sum)) {
            return 'The money had nowhere to go.';
        }
        $f['till'] -= $sum;
        firm_book($f['id'], ['wages' => $sum]);
    }
    $f['st']['thanked'] = $today;
    event_add($who, 'The owner of ' . e($f['name']) . ' came over to thank you for ' . firm_date($day, 'l') . ($sum > 0 ? ', and put ' . money_formatter($sum) . ' in your hand.' : '. It is on your card, where the next owner can see it.') . " <a href='firms.php?t=post'>Your post</a>");
    firm_note($f['id'], ['You thanked ' . $t['username'] . ($sum > 0 ? ' with $' . number_format($sum) . ' from the till.' : '.')]);
    return ['name' => $t['username'], 'money' => $sum];
}

/** Sunday night: what is more than two months old and that nobody was thanked for is let go. */
function firm_turns_clear(int $firm, int $day): void
{
    global $db;
    $db->exec('DELETE FROM `v4_firm_turns` WHERE `firm` = ? AND `day` < ? AND `thanks` = 0', [$firm, max(0, $day - 60)]);
}
