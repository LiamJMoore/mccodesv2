<?php
declare(strict_types=1);

/**
 * LMCodes: hiring people by name, and what you can do for them: the bench, the interview, posts, keys, school, a word, and the door.
 * The rules of what they are worth and how they feel are in FirmPeople.php and what happens between them in FirmThreads.php; both only touch
 * the company's row. This file is the rest: v4_firm_people, where people are when nobody employs them, and what a matter does outside the company.
 *
 * The bench is worked out from the company and the day, so it is the same however often it is looked at, and what was asked and who was taken is in st['bench'].
 * Beside those people come up to two who have worked somewhere before: whoever left, was let go or was written to is a row that any company in the trade can find.
 * Everything that changes a company runs inside firm_change() or firm_settle(), with the company locked. A person is taken off the list with one UPDATE that
 * only works while they are on it, so two companies cannot hire the same one.
 */
const MCC_HAND_HAGGLE = [8, 55];           // percent off what they ask, and the chance in a hundred that they take it. If not, they go
const MCC_HAND_WRITE = [21, 14, 7];        // a company must have been open so many days, and the person there so many, and one letter goes out in so many
const MCC_HAND_WRITE_MOST = 150;           // percent of what somebody gets now that a letter can promise
const MCC_HAND_QUESTIONS = ['work', 'left', 'who', 'lead', 'worth', 'home'];

/** Which bench this is: a new one every few days, not on the same day everywhere. */
function firm_bench_period(int $firm, int $day): int
{
    return intdiv($day + $firm % MCC_HAND_BENCH_DAYS, MCC_HAND_BENCH_DAYS);
}

/** What has been asked and who has gone from the bench that is there now. */
function firm_bench_state(array $f, int $day): array
{
    $b = $f['st']['bench'] ?? [];
    $p = firm_bench_period($f['id'], $day);
    return ($b['p'] ?? -1) === $p ? $b : ['p' => $p, 'asked' => [], 'gone' => []];
}

/** Somebody on the bench by the key the page gave them, or null: 's2' is worked out, 'p17' is a row. ['hand' => ..., 'was' => a company's name, 'sent' => whether you wrote to them, 'wage' => what they come for]. */
function firm_bench_one(array $f, string $slot, int $day, bool $lock = false): ?array
{
    global $db;
    $b = firm_bench_state($f, $day);
    if (in_array($slot, $b['gone'], true)) {
        return null;
    }
    if (preg_match('/^s([0-3])$/', $slot, $m)) {
        $posts = array_keys(MCC_FIRMS[$f['kind']]['posts']);
        $hand = hand_new(crc32("bench|{$f['id']}|{$f['kind']}|{$b['p']}|{$m[1]}"), $f['kind'], $day, $posts[($b['p'] + (int)$m[1]) % count($posts)]);
        return ['hand' => $hand, 'was' => '', 'sent' => false];
    }
    if (!preg_match('/^p([1-9]\d{0,8})$/', $slot, $m)) {
        return null;
    }
    $row = $db->row('SELECT * FROM `v4_firm_people` WHERE `id` = ? AND `firm` = 0 AND `kind` = ? AND `at` <= ? AND `promised` IN (0, ?)' . ($lock ? ' FOR UPDATE' : ''), [(int)$m[1], $f['kind'], time(), $f['id']]);
    return $row === null ? null : firm_bench_row($row, $f, $day);
}

/** A row of the list as somebody on the bench. */
function firm_bench_row(array $row, array $f, int $day): array
{
    $hand = hand_again(json_decode((string)$row['data'], true) ?: [], $f['kind'], $day);
    $sent = (int)$row['promised'] === $f['id'];
    $hand['id'] = (int)$row['id'];
    $hand['w'] = $sent && (int)$row['wage'] > 0 ? (int)$row['wage'] : hand_asks($hand, $f['kind']);
    return ['hand' => $hand, 'was' => (string)$row['was'], 'sent' => $sent];
}

/** Somebody who has worked before, about to start somewhere: what they are stays, what they felt there does not. */
function hand_again(array $h, string $kind, int $day): array
{
    $fresh = hand_new((int)($h['s'] ?? 1), $kind, $day, isset(MCC_FIRMS[$kind]['posts'][$h['p'] ?? '']) ? $h['p'] : '');
    $age = isset($h['a'], $h['b']) ? hand_age($h, $day) : $fresh['a'];
    return ['id' => 0, 'w' => 0, 'm' => 58.0, 'e' => 0, 'd' => $day, 'a' => $age, 'b' => $day, 'f' => 0, 'o' => 0, 'y' => '', 'mem' => [], 'q' => [], 'kn' => [], 'c' => 0] + $h + $fresh;
}

/** Everybody waiting to be seen: slot => as firm_bench_one(). One query. */
function firm_bench(array $f, int $day): array
{
    global $db;
    $out = [];
    $gone = firm_bench_state($f, $day);
    foreach ($db->all('SELECT * FROM `v4_firm_people` WHERE `kind` = ? AND `firm` = 0 AND `at` <= ? AND `promised` IN (0, ?) ORDER BY (`promised` = ?) DESC, CRC32(CONCAT(`id`, ?)), `id` LIMIT 6', [$f['kind'], time(), $f['id'], $f['id'], '|' . $f['id'] . '|' . $gone['p']]) as $row) {
        if (count($out) < 2 && !in_array("p{$row['id']}", $gone['gone'], true)) {
            $out["p{$row['id']}"] = firm_bench_row($row, $f, $day);
        }
    }
    for ($i = 0; $i < MCC_HAND_BENCH; $i++) {
        if (($one = firm_bench_one($f, "s{$i}", $day)) !== null) {
            $out["s{$i}"] = $one;
        }
    }
    return $out;
}

/** Ask one of them something. */
function firm_bench_ask(array &$f, string $slot, int $which): array|string
{
    $day = firm_today();
    $one = firm_bench_one($f, $slot, $day);
    $ask = MCC_HAND_QUESTIONS[$which] ?? null;
    if ($one === null || $ask === null) {
        return $one === null ? 'They have gone. Somebody else must have needed them more.' : 'That is not a question.';
    }
    $b = firm_bench_state($f, $day);
    $had = $b['asked'][$slot] ?? [];
    if (in_array($ask, $had, true)) {
        return 'You have asked them that.';
    }
    if (count($had) >= MCC_HAND_ASKS) {
        return 'Two questions, and then you have to make up your mind. There are people waiting.';
    }
    $b['asked'][$slot][] = $ask;
    $f['st']['bench'] = $b;
    return ['name' => $one['hand']['n'], 'ask' => firm_words()['asks'][$ask], 'say' => hand_answer($one['hand'], $ask)];
}

/** Hire somebody from the bench. $haggle offers them a little less than they ask. */
function firm_sign(array &$f, string $slot, bool $haggle): array|string
{
    global $db;
    $day = firm_today();
    if ($f['state'] !== 'open') {
        return 'The shutters are down. There is nothing for them to do.';
    }
    $one = firm_bench_one($f, $slot, $day, true);
    if ($one === null) {
        return 'They have gone. Somebody else must have needed them more.';
    }
    $players = (int)$db->value('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `firm` = ?', [$f['id']]);
    if (firm_hands_room($f, $players) < 1) {
        return 'There is nowhere to put anybody else.';
    }
    $h = $one['hand'];
    $b = firm_bench_state($f, $day);
    $h['kn'] = array_values(array_unique(array_merge($h['kn'], array_map(fn (string $a): string => MCC_HAND_LEARN[$a], $b['asked'][$slot] ?? []))));
    $b['gone'][] = $slot;
    $f['st']['bench'] = $b;
    if ($haggle && !$one['sent']) {
        if (!firm_chance(MCC_HAND_HAGGLE[1])) {
            return ['name' => $h['n'], 'no' => true];
        }
        $w = $h['w'] * (100 - MCC_HAND_HAGGLE[0]) / 100;
        $h['w'] = (int)round($w, $w < 5000 ? -1 : -2);
        $h['m'] = 54.0;
    }
    if ($h['id'] > 0) {
        if ($db->exec('UPDATE `v4_firm_people` SET `firm` = ?, `promised` = 0, `at` = ? WHERE `id` = ? AND `firm` = 0', [$f['id'], time(), $h['id']]) !== 1) {
            return 'They have gone. Somebody else must have needed them more.';
        }
    } else {
        $h['id'] = (int)$db->insert('v4_firm_people', ['firm' => $f['id'], 'kind' => $f['kind'], 'post' => $h['p'], 'name' => $h['n'], 'at' => time(), 'data' => json_encode($h)]);
    }
    $f['st']['hands'][] = $h;
    firm_note($f['id'], ["{$h['n']} started today."]);
    return ['name' => $h['n'], 'wage' => $h['w'], 'no' => false];
}

/** What can be done for one of them, from their card. $x is a wage or the place of a post in the list. */
function firm_hand_do(array &$f, int $id, string $what, int $x): array|string
{
    $day = firm_today();
    $i = hand_at($f, $id);
    if ($i === null) {
        return 'They do not work here any more.';
    }
    $h = $f['st']['hands'][$i];
    $k = MCC_FIRMS[$f['kind']];
    $first = explode(' ', $h['n'])[0];
    $rate = $k['posts'][$h['p']][4];
    $fore = (int)($f['st']['fore'] ?? 0) === $id;
    $strike = (int)($f['st']['strike'] ?? 0) > 0;
    if ($strike) {
        return 'They are outside, and not talking to you. See to that first.';
    }
    switch ($what) {
        case 'talk':
            if ((int)($f['st']['talk'] ?? 0) >= $day) {
                return 'You have had your half hour for today. There is work to do, and it is mostly yours.';
            }
            if ($h['o'] > 0 && $h['y'] === 'school') {
                return "{$first} is in school.";
            }
            $f['st']['talk'] = $day;
            $sick = in_array($h['y'], ['ill', 'hurt'], true) && $h['o'] > 0;
            $sore = $h['m'] < 34;
            $words = firm_words();
            $say = $sick ? "You go round to where {$first} lives. It is up more stairs than you had thought. " : '';
            if ($sore) {
                $say .= firm_one_of($words['sore'], $day + $id);
            } elseif ($h['c'] < 5 && !in_array($day % 3, [0], true)) {
                $say .= hand_past($h)[$h['c']];
                $f['st']['hands'][$i]['c']++;
            } else {
                $say .= firm_one_of($words['quiet'], $day * 7 + $id);
            }
            $new = array_values(array_diff($day - $h['d'] >= 10 ? ['x', 't', 'l', 'h'] : ['x', 't'], $h['kn']));
            if (!$sore && $new) {
                $learn = $new[$day % count($new)];
                $f['st']['hands'][$i]['kn'][] = $learn;
                $said = hand_answer($h, (string)array_search($learn, MCC_HAND_LEARN, true));
                $said = $learn === 't' || str_contains($said, 'They look at the door') ? $said : '"' . $said . '"';
                $say .= ' ' . ['x' => 'You get round to who gets on with whom. ', 't' => '', 'l' => 'You ask what they would do if you were away for a week. ', 'h' => 'You ask about the last place. '][$learn] . $said;
            }
            hand_feel($f, $id, $sick ? 8 : ($sore ? 5 : 3), $sick ? 'visit' : 'word', $day);
            return ['title' => $h['n'], 'say' => $say];
        case 'raise':
            $most = (int)round(hand_fair($h, $f['kind'], $fore) * 1.6);
            if ($x <= $h['w']) {
                return 'That is not a raise.';
            }
            if ($x > $most) {
                return 'Nobody would believe it. The most you could explain is ' . money_formatter($most) . '.';
            }
            $up = ($x / max(1, $h['w']) - 1) * 100;
            $f['st']['hands'][$i]['w'] = $x;
            hand_feel($f, $id, min(8, $up * 0.8), $up >= 4 ? 'raise' : '', $day);
            return ['title' => 'A raise', 'say' => "{$h['n']} now gets \$" . number_format($x) . ' a day' . ($up >= 4 ? ', and has gone to sit down.' : '. They thank you, and do the sum.')];
        case 'keys':
            if ($fore) {
                $f['st']['fore'] = 0;
                $f['st']['hands'][$i]['w'] = max(1, (int)round($h['w'] / MCC_HAND_FORE_PAY, -1));
                hand_feel($f, $id, -10, 'nofore', $day);
                return ['title' => 'The keys', 'say' => "{$first} puts them on the table and lines them up in order of size."];
            }
            if ($day - $h['d'] < MCC_HAND_FORE_DAYS) {
                return "{$first} has been here " . max(0, $day - $h['d']) . ' days. Nobody follows somebody who still asks where the broom is. It takes ' . MCC_HAND_FORE_DAYS . '.';
            }
            if (($was = firm_foreman($f)) !== null) {
                $f['st']['hands'][hand_at($f, $was['id'])]['w'] = max(1, (int)round($was['w'] / MCC_HAND_FORE_PAY, -1));
                hand_feel($f, $was['id'], -10, 'nofore', $day);
            }
            $f['st']['fore'] = $id;
            $f['st']['fore_day'] = $day;
            $f['st']['hands'][$i]['w'] = max($h['w'], (int)round($h['w'] * MCC_HAND_FORE_PAY, -1));
            hand_feel($f, $id, 8, 'fore', $day);
            firm_note($f['id'], ["{$h['n']} is foreman from today."]);
            return ['title' => 'Foreman', 'say' => "You give {$h['n']} the keys. They weigh them in one hand. They get \$" . number_format($f['st']['hands'][$i]['w']) . ' a day now, and the others are looking at their boots, or at each other.'];
        case 'school':
            $cost = $rate * MCC_HAND_SCHOOL[1];
            if ($h['o'] > 0) {
                return "{$first} is not here.";
            }
            if ($h['g'] - $h['k'] < 2) {
                return "The school has written back. There is nothing they could teach {$first} that {$first} could not teach them.";
            }
            if ($day - (int)($h['q']['class'] ?? -99) < 40) {
                return "{$first} has not finished understanding the last lot.";
            }
            if ($f['till'] < $cost) {
                return 'The school wants ' . money_formatter($cost) . ' and the till holds ' . money_formatter($f['till']) . '.';
            }
            $f['till'] -= $cost;
            firm_book($f['id'], ['running' => $cost]);
            $f['st']['hands'][$i]['q']['class'] = $day;
            hand_off($f, $id, MCC_HAND_SCHOOL[0], 'school', $day);
            hand_feel($f, $id, 6, 'school', $day);
            return ['title' => 'To school', 'say' => "{$first} is away for " . MCC_HAND_SCHOOL[0] . ' days, on half pay, and will come back knowing more. $' . number_format($cost) . ' from the till.'];
        case 'rest':
            if ($h['o'] > 0) {
                return "{$first} is not here.";
            }
            if ($h['e'] < 25) {
                return "{$first} is not tired, and says so, and looks at you oddly.";
            }
            hand_off($f, $id, 4, 'rest', $day);
            hand_feel($f, $id, 4, '', $day);
            return ['title' => 'Four days', 'say' => "{$first} asks what they have done. Nothing, you say. Go home. It takes two goes."];
        case 'post':
            $to = array_keys($k['posts'])[$x] ?? null;
            if ($to === null || $to === $h['p']) {
                return 'That is where they are.';
            }
            $f['st']['hands'][$i]['p'] = $to;
            $f['st']['hands'][$i]['k'] = round($h['k'] * 0.8, 2);
            return ['title' => $k['posts'][$to][0], 'say' => "{$h['n']} starts there tomorrow. Some of what they know comes with them, and some of it was about the other thing."];
        case 'sack':
            if (($f['st']['thread']['who'] ?? 0) === $id && $f['st']['thread']['key'] === 'accident') {
                return 'They are in hospital. Even you could not.';
            }
            $pay = $h['w'] * 2;
            if ($f['till'] < $pay) {
                return "{$first} goes with two days' pay. That is " . money_formatter($pay) . ', and the till holds ' . money_formatter($f['till']) . '.';
            }
            $f['till'] -= $pay;
            firm_book($f['id'], ['hands' => $pay]);
            firm_hand_goes($f, $id, 'sacked', $day);
            hands_feel($f, -3);
            firm_note($f['id'], ["{$h['n']} was let go."]);
            return ['title' => 'Gone', 'say' => "{$h['n']} gets two days' pay, takes the coat off the hook, and asks you to tell the others. The others know.", 'bad' => true];
    }
    return 'Nobody here knows how to do that.';
}

/** Answer today's part of a matter. $n is the one the page showed: another is not answered by accident. $owner: it is the owner who answers, not the manager. */
function firm_matter(array &$f, string $key, int $n, int $who, bool $owner): array|string
{
    $t = $f['st']['thread'] ?? null;
    if ($t === null || (int)$t['n'] !== $n) {
        return 'That is settled.';
    }
    $view = firm_thread_view($f);
    $title = $view['title'] ?? '';
    $pick = $view['picks'][$key] ?? [];
    if (!$owner && isset($pick['boss'])) {
        return 'That is for the owner to decide.';
    }
    if (firm_event_most($pick['does'] ?? [], firm_gross($f)) > max(0, $f['till'])) {
        return 'The till cannot pay for that.';
    }
    $day = firm_today();
    $was = $f['till'];
    $say = firm_thread_do($f, $key, $who, $day);
    if ($say === null) {
        return 'That is not something you can do about it now.';
    }
    unset($f['moved']);
    if ($f['till'] !== $was) {
        firm_book($f['id'], $f['till'] < $was ? ['losses' => $was - $f['till']] : ['other' => $f['till'] - $was]);
    }
    $told = $say;
    if (empty($f['st']['thread'])) {
        $say = "{$title}. {$say}";                               // the diary holds so much, and stops at the end of a sentence
        firm_note($f['id'], [strlen($say) > 250 ? substr($say, 0, (int)strrpos(substr($say, 0, 250), '. ') + 1) : $say]);
    }
    return ['title' => $title, 'say' => $told, 'over' => empty($f['st']['thread'])];
}

/** Write to somebody who works for another company of the same trade. It takes both companies, locked in the order of their numbers. */
function firm_write_to(int $id, int $userid, int $ver, int $person, int $wage): array|string
{
    global $db;
    $day = firm_today();
    $target = (int)$db->value('SELECT `firm` FROM `v4_firm_people` WHERE `id` = ?', [$person], 0);
    if ($target < 1 || $target === $id) {
        return 'They are not working anywhere else.';
    }
    $out = 'That company is not yours to run.';
    $db->attempt(function () use ($db, $id, $userid, $ver, $person, $wage, $target, $day, &$out) {
        $two = firm_two($id, $target);
        [$f, $t] = [$two[$id], $two[$target]];
        if ($f === null || $f['owner'] !== $userid || $f['state'] !== 'open') {
            return false;
        }
        $h = $t === null ? null : firm_hand($t, $person);
        $out = match (true) {
            $ver !== $f['ver'] => MCC_FIRM_STALE,
            $h === null || $t['state'] !== 'open' || $t['kind'] !== $f['kind'] => 'They are not there any more.',
            $t['owner'] === $userid => 'You would be writing to yourself.',
            $day - (int)($f['st']['wrote'] ?? 0) < MCC_HAND_WRITE[2] => 'You have written to somebody this week. People talk.',
            time() - (int)$t['opened'] < MCC_HAND_WRITE[0] * 86400 || $day - $h['d'] < MCC_HAND_WRITE[1] => 'They have only just started there. They would not read it.',
            $day - (int)$t['tended'] > 3 => 'Nobody is there to ask them to stay. That is not how it is done.',
            !empty($t['st']['thread']) || !empty($t['st']['event']) || (int)($t['st']['strike'] ?? 0) > 0 || $h['o'] > 0 => 'There is something going on over there. Wait until it is quiet.',
            $day - (int)($t['st']['past']['poach'] ?? 0) < MCC_HAND_WRITE[1] => 'Somebody wrote to them only the other week, and they are all being watched.',
            $wage <= $h['w'] || $wage > intdiv($h['w'] * MCC_HAND_WRITE_MOST, 100) => 'It has to be more than they get now, and not so much that they laugh.',
            default => null,
        };
        if ($out !== null) {
            return false;
        }
        $f['tended'] = max($f['tended'], $day);
        $f['st']['wrote'] = $day;
        firm_thread_open($t, 'poach', $day, ['who' => $person, 'house' => $f['name'], 'wage' => $wage, 'to' => $id]);
        firm_save($f);
        firm_save($t);
        event_add((int)$t['owner'], e($f['name']) . ' has written to ' . e($h['n']) . ", who works for you. <a href='business.php?f={$t['id']}'>See what they say</a>");
        $out = ['name' => $h['n']];
        return true;
    });
    return $out;
}

/** People at other companies of this trade who could be written to. */
function firm_others(array $f): array
{
    global $db;
    return $db->all("SELECT `p`.`id`, `p`.`name`, `p`.`post`, `f`.`name` AS `firm` FROM `v4_firm_people` AS `p` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `p`.`firm` WHERE `p`.`kind` = ? AND `p`.`firm` > 0 AND `p`.`firm` <> ? AND `p`.`at` < ? AND `f`.`state` = 'open' AND `f`.`owner` <> ? AND `f`.`opened` < ? AND `f`.`tended` >= ? ORDER BY `f`.`stars` DESC, `p`.`id` LIMIT 12",
        [$f['kind'], $f['id'], time() - MCC_HAND_WRITE[1] * 86400, (int)$f['owner'], time() - MCC_HAND_WRITE[0] * 86400, firm_today() - 3]);
}

/** A player who works there says or does something about what is going on. Once for each matter; on a strike, once a day. */
function firm_have_say(int $userid, int $firm, int $n, string $key, int $who): array|string
{
    global $db;
    $out = 'You do not work there.';
    $db->attempt(function () use ($db, $userid, $firm, $n, $key, $who, &$out) {
        $f = firm_get($firm, true);
        $me = $db->row('SELECT `u`.`username` FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`userid` = ? AND `s`.`firm` = ?', [$userid, $firm]);
        if ($f === null || $me === null || $f['state'] !== 'open') {
            return false;
        }
        $t = $f['st']['thread'] ?? null;
        $can = firm_say_can($f, $userid)[$key] ?? null;
        if ($t === null || (int)$t['n'] !== $n || $can === null || (isset($can[2]) && !isset($can[2][$who]))) {
            $out = 'That has moved on.';
            return false;
        }
        $had = $t['says'][$userid] ?? null;
        if ($had !== null && ($t['key'] !== 'strike' || $had[0] === $key || (int)($had[4] ?? 0) === firm_today())) {
            $out = 'You have said your piece. It is remembered.';
            return false;
        }
        $f['st']['thread']['says'][$userid] = [$key, isset($can[2]) ? $who : 0, $me['username'], 0, firm_today()];
        firm_save($f);
        $out = ['said' => firm_said_words($f, [$key, $who]), 'key' => $key];
        return true;
    });
    return $out;
}

/** The players who are at work on a day: whoever stands with a strike is not, and is not paid. */
function firm_not_out(array $f, array $staff): array
{
    $says = (int)($f['st']['strike'] ?? 0) > 0 ? ($f['st']['thread']['says'] ?? []) : [];
    return $says ? array_values(array_filter($staff, fn (array $s): bool => ($says[$s['userid']][0] ?? '') !== 'picket')) : $staff;
}

/**
 * Before a company is saved: whoever has left it is written down where others can find them, and whatever a matter does outside the
 * company is passed on. Runs in the same transaction, with the company locked. Returns the company without either list.
 */
function firm_people_pass(array $f): array
{
    global $db;
    foreach ($f['st']['gone'] ?? [] as [$h, $why, $day, $to, $wage]) {
        $away = match ($why) { 'retired' => 86400 * 36500, 'police' => 86400 * 20, 'poached' => $to > 0 ? 0 : 86400 * 60, default => 3600 };
        $db->run('UPDATE `v4_firm_people` SET `firm` = 0, `post` = ?, `promised` = ?, `wage` = ?, `was` = ?, `at` = ?, `data` = ? WHERE `id` = ?',
            [$h['p'], $to, $wage, substr((string)$f['name'], 0, 40), min(4294967295, time() + $away), json_encode(['mem' => [], 'q' => []] + $h, JSON_INVALID_UTF8_SUBSTITUTE), $h['id']]);
        if ($to > 0) {
            $them = $db->row("SELECT `id`, `owner` FROM `v4_firms` WHERE `id` = ? AND `state` = 'open'", [$to]);
            if ($them === null) {
                $db->exec('UPDATE `v4_firm_people` SET `promised` = 0 WHERE `id` = ?', [$h['id']]);
            } else {
                event_add((int)$them['owner'], e($h['n']) . " has left where they were and is on your bench, at the wage you wrote. <a href='business.php?f={$to}&amp;t=crew#bench'>Sign them</a>");
            }
        }
    }
    $owner = (int)$f['owner'];
    foreach ($f['st']['tell'] ?? [] as $x) {
        if ($x[0] === 'note') {
            firm_note($f['id'], [$x[1]]);
        } elseif ($x[0] === 'staff') {
            $say = ['theft' => 'Something has gone missing at %s', 'accident' => 'Somebody has been hurt at %s', 'union' => 'There is a delegation on the stairs at %s', 'strike' => 'They have walked out at %s', 'party' => 'There is to be a party at %s, or there is not'][$x[1]];
            foreach ($db->all('SELECT `userid` FROM `v4_firm_staff` WHERE `firm` = ? ORDER BY `userid`', [$f['id']]) as $s) {
                event_add((int)$s['userid'], sprintf($say, e($f['name'])) . ". You were there. <a href='business.php?f={$f['id']}&amp;t=crew'>Have your say</a>");
            }
        } elseif ($owner > 0) {
            match ($x[0]) { 'heat' => heat_add($owner, $x[1], $x[2]), 'wire' => wire_post($x[1], $owner, $x[2], (int)$f['city']), 'deed' => living_deed($owner, $x[1], 1, (string)$f['name']), default => null };
        }
    }
    unset($f['st']['gone'], $f['st']['tell']);
    return $f;
}

/** The company closes for good: everybody with a name goes to look for something else. */
function firm_hands_out(array &$f): void
{
    foreach (firm_hands($f) as $h) {
        firm_hand_goes($f, $h['id'], 'left', firm_today());
    }
    $f['st']['thread'] = null;
    $f['st']['strike'] = 0;
}

/** The shutters come down, or go up again. They wait, on nothing, and think about it. */
function firm_hands_wait(array &$f, bool $back = false): void
{
    if ($back) {
        $day = firm_today();
        foreach ($f['st']['hands'] ?? [] as $i => $h) {           // nobody grew older in front of a locked door
            $gone = max(0, $day - 1 - (int)($f['st']['shut_day'] ?? $day));
            [$f['st']['hands'][$i]['d'], $f['st']['hands'][$i]['b']] = [$h['d'] + $gone, $h['b'] + $gone];
            [$f['st']['hands'][$i]['o'], $f['st']['hands'][$i]['y'], $f['st']['hands'][$i]['e']] = [0, '', 0];
        }
        unset($f['st']['shut_day']);
        hands_feel($f, -6, 'shut');
        return;
    }
    $f['st']['shut_day'] = firm_today();
    $f['st']['thread'] = null;
    $f['st']['strike'] = 0;
}
