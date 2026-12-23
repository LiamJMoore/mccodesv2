<?php
declare(strict_types=1);

/**
 * LMCodes: talking to the people in Souls.php, giving them things, and telling them about each other.
 *
 * A conversation is a scene and a choice of answers. Which scene goes by what has happened: a story of theirs if the
 * player is trusted with it, what the player was seen to do this week, the weather, the hour, their mood, how things
 * stand. The scene is kept on the player's row under a number that goes up with each one, so an answer counts once.
 * No scene comes round again within MCC_SOULS_AGAIN days, and the ones marked `once` never do.
 */
const MCC_SOULS_COST = 0.0025;                       // cost:1 in the books, as a part of an ordinary day (phone_day)
const MCC_SOULS_GIFT = ['love' => [11, 5, -12], 'like' => [3, 1, -4], 'again' => [1, 0, -1], 'hate' => [-6, -2, 5]];   // warmth, trust, grudge
const MCC_SOULS_TELL_AGAIN = 7;                      // days before the same thing can be said to the same person about the same other
const MCC_SOULS_HEARD = ['well' => [5, 3, -10], 'ill' => [-8, -6, 18], 'secret' => [-15, -20, 45]];    // when it gets back: warmth, trust, grudge
const MCC_SOULS_GRAPEVINE = ['well' => 55, 'ill' => 45, 'secret' => 70];      // percent chance that it does...
const MCC_SOULS_GRAPEVINE_FOND = 25;                 // ...and more when the one you told is fond of them
const MCC_SOULS_GRAPEVINE_HOURS = [18, 80];
const MCC_SOULS_TELL_TIE = ['well' => 6, 'ill' => -8, 'secret' => -14];       // what it does between the two of them

/** The player's own row: 'day', 'talks' and 'paid' (as of today), 'door_day', 'seq', 'now' and 'heard'. */
function souls_me(int $userid, bool $lock = false): array
{
    global $db;
    if (!$lock && isset($GLOBALS['mcc_souls_me'][$userid])) {
        return $GLOBALS['mcc_souls_me'][$userid];
    }
    $r = $db->row('SELECT * FROM `v4_souls_me` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    if ($r === null && $lock) {
        $db->exec("INSERT IGNORE INTO `v4_souls_me` (`userid`, `now`, `heard`) VALUES (?, '', '')", [$userid]);
        $r = $db->row('SELECT * FROM `v4_souls_me` WHERE `userid` = ? FOR UPDATE', [$userid]);
    }
    $r ??= ['day' => '', 'talks' => 0, 'paid' => 0, 'door_day' => '', 'seq' => 0, 'now' => '', 'heard' => ''];
    $today = $r['day'] === date('Y-m-d');
    return $GLOBALS['mcc_souls_me'][$userid] = ['day' => $r['day'], 'talks' => $today ? (int)$r['talks'] : 0, 'paid' => $today ? (int)$r['paid'] : 0, 'door_day' => $r['door_day'], 'seq' => (int)$r['seq'],
        'now' => json_decode($r['now'], true) ?: null, 'heard' => json_decode($r['heard'], true) ?: []];
}

function souls_me_save(int $userid, array $me): void
{
    global $db;
    $db->exec('UPDATE `v4_souls_me` SET `day` = ?, `talks` = ?, `paid` = ?, `door_day` = ?, `seq` = ?, `now` = ?, `heard` = ? WHERE `userid` = ?',
        [date('Y-m-d'), $me['talks'], $me['paid'], $me['door_day'] ?: '2000-01-01', $me['seq'], $me['now'] ? json_encode($me['now']) : '', json_encode($me['heard']), $userid]);
    unset($GLOBALS['mcc_souls_me'][$userid]);
}

/**
 * Do something with one of them, with the player's rows locked. $work gets the player (a row of users), the person, what
 * they think of the player (null for a stranger) and the player's own row, and returns an array to pass on or why not.
 */
function souls_with(int $userid, string $who, callable $work, bool $there = true): array|string
{
    global $db;
    if (!isset(souls_people()[$who])) {
        return 'Nobody here goes by that name.';
    }
    $out = $db->transaction(function () use ($db, $userid, $who, $work, $there): array|string {
        $u = $db->row('SELECT `userid`, `level`, `location`, `money`, `hp`, `maxhp`, `will`, `maxwill`, `jail`, `hospital`, `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        souls_forget($userid);
        $p = souls_people()[$who];
        if ($there && ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0)) {
            return (int)$u['jail'] > 0 ? 'You are not going anywhere. There are bars.' : 'You are not going anywhere. There is a nurse.';
        }
        if ($there && !souls_about($p, (int)$u['location'])) {
            return $p['short'] . ' is not here. ' . ($p['city'] === (int)$u['location'] ? 'You have only just missed them.' : 'Not in this city.');
        }
        return $work($u, $p, souls_known($userid)[$who] ?? null, souls_me($userid, true));
    });
    souls_forget($userid);
    return $out;
}

// ---- which scene

/** What is true of the player and this person now, for the tags on a scene. */
function souls_facts(array $u, array $p, ?array $k, array $deeds): array
{
    $now = time();
    $state = $p['state'] !== '' ? $p['state'] : ($p['since'] > $now - 12 * 86400 ? ($p['spouse'] !== '' ? 'wed' : 'split') : '');
    return ['trust' => $k['trust'] ?? 0, 'grudge' => $k['grudge'] ?? 0, 'by' => art_phase($now), 'wx' => souls_sky($p['city'], $now), 'mood' => souls_mood($p, $now), 'heat' => heat_facts((int)$u['userid'])['level'], 'deeds' => $deeds, 'taste' => $p['taste'],
        'lv' => (int)$u['level'], 'gang' => (int)$u['gang'] > 0, 'cash' => 100 * (int)$u['money'] / max(1, phone_day((int)$u['level'])), 'hurt' => (int)$u['hp'] * 2 < (int)$u['maxhp'], 'state' => $state,
        'gone' => $k !== null && $k['seen'] > 0 ? intdiv($now - $k['seen'], 86400) : 0, 'did' => echoes_marks((int)$u['userid'])];
}

/** Whether the tags of a scene allow it, by everything but what has been heard before. */
function souls_fits(array $tags, array $f): bool
{
    $deed = $tags['deed'] ?? null;
    foreach ($tags as $k => $v) {
        $ok = match ($k) {
            't' => $f['trust'] >= (int)$v,
            'by' => in_array($f['by'], explode(',', $v), true),
            'wx' => $f['wx'] === $v,
            'mood' => $f['mood'] === $v,
            'state' => $f['state'] === $v,
            'deed' => isset($f['deeds'][$v]),
            'like' => ($f['taste'][$deed] ?? 0) > 0,
            'hate' => ($f['taste'][$deed] ?? 0) < 0,
            'heat' => $f['heat'] >= (int)$v,
            'lv' => $f['lv'] <= abs((int)$v),
            'gang' => $f['gang'],
            'cash' => $f['cash'] >= (int)$v,
            'hurt' => $f['hurt'],
            'gone' => $f['gone'] >= (int)$v,
            'grudge' => $f['grudge'] >= (int)$v,
            'did' => saga_holds(saga_condition($v), $f['did']),                 // in either story: Remembered.php
            default => true,
        };
        if (!$ok) {
            return false;
        }
    }
    return true;
}

/** The key of the scene to play with somebody, or null when there is nothing that has not been said this month. $known: ids of the others the player has met. */
function souls_pick(array $p, array $f, ?array $k, array $heard, array $known): ?string
{
    $id = $p['id'];
    if ($k === null || $k['seen'] === 0) {
        if (!isset($heard["{$id}:first"]) && !isset($heard["{$id}:known"])) {
            return isset($p['scenes']['known']) && souls_fits($p['scenes']['known']['tags'], $f) ? "{$id}:known" : "{$id}:first";      // somebody the player has met in a story does not start again
        }
    }
    $fresh = fn (string $key): bool => !isset($heard[$key]);
    $bag = [];                                                              // key => how likely
    if ($f['grudge'] >= MCC_SOULS_COLD) {                                   // nothing but the matter in hand
        foreach (souls_books()['shared'] as $key => $s) {
            if (isset($s['tags']['grudge']) && $fresh("shared:{$key}")) {
                $bag["shared:{$key}"] = 1;
            }
        }
        return $bag ? array_rand($bag) : null;
    }
    foreach ($p['state'] === '' ? $p['scenes'] : [] as $key => $s) {
        $g = $s['tags'];
        if (isset($g['first']) || $key === 'known' || !$fresh("{$id}:{$key}") || !souls_fits($g, $f) || (isset($g['after']) && $fresh("{$id}:{$g['after']}"))) {
            continue;
        }
        if (isset($g['once'])) {
            if ($k['story_day'] < date('Y-m-d', time() - 86400)) {
                return "{$id}:{$key}";                                      // a story goes before anything else, but not two days running
            }
        } else {
            $bag["{$id}:{$key}"] = 5;
        }
    }
    foreach (souls_books()['shared'] as $key => $s) {
        $g = $s['tags'];
        if (isset($g['grudge']) || !$fresh("shared:{$key}") || !souls_fits($g, $f) || ($p['state'] === 'hurt' && ($g['state'] ?? '') !== 'hurt')) {
            continue;
        }
        $bag["shared:{$key}"] = isset($g['state']) ? 30 : (isset($g['deed']) ? 8 : (count($g) > 0 && !isset($g['t']) ? 6 : 2));
    }
    foreach ($p['of'] as $other => $said) {
        if ($fresh("about:{$id}:{$other}")) {
            $bag["about:{$id}:{$other}"] = in_array($other, $known, true) ? 5 : 3;
        }
    }
    if (!$bag) {
        foreach (souls_lines()['quiet'] as $n => $q) {
            if ($fresh("quiet:{$n}")) {
                $bag["quiet:{$n}"] = 1;
            }
        }
    }
    if (!$bag) {
        return null;
    }
    $at = random_int(1, array_sum($bag));
    foreach ($bag as $key => $n) {
        if (($at -= $n) <= 0) {
            return $key;
        }
    }
    return null;
}

/** A scene by its key, with its words filled in: ['title', 'text', 'ways' => [[label, effects, what happens], ...], 'tags']. Null for a key that is not one. */
function souls_scene(array $p, string $key, int $seq): ?array
{
    [$list, $name, $other] = explode(':', $key) + [2 => ''];
    $more = [];
    if ($list === 'about') {
        $b = souls_person($other);
        if ($b === null || !isset($p['of'][$other])) {
            return null;
        }
        $more = ['b' => $b['short']];
        $r = souls_dice("about|{$key}|{$seq}");
        $ways = souls_lines()['about_ways'];
        $drop = $r(0, count($ways) - 1);
        $from = $r(0, count($ways) - 1);
        $pick = [];
        for ($i = 0; count($pick) < 3; $i++) {
            $n = ($from + $i) % count($ways);
            if ($n !== $drop) {
                $pick[] = array_map(fn (string $s): string => str_replace(['tie+', 'tie-'], ["tie:{$other}+", "tie:{$other}-"], $s), $ways[$n]);
            }
        }
        $s = ['title' => 'On the subject of {b}', 'text' => souls_lines()['about'][$r(0, count(souls_lines()['about']) - 1)] . "\n" . $p['of'][$other], 'ways' => $pick, 'tags' => []];
    } elseif ($list === 'quiet') {
        $q = souls_lines()['quiet'][(int)$name] ?? null;
        if ($q === null) {
            return null;
        }
        $s = ['title' => $q[0], 'text' => $q[1], 'ways' => [[$q[2], 'w+2 t+1', $q[3]], [$q[4], 'w+2 t+2', $q[5]]], 'tags' => []];
    } else {
        $s = $list === 'shared' ? (souls_books()['shared'][$name] ?? null) : ($list === $p['id'] ? ($p['scenes'][$name] ?? null) : null);
        if ($s === null) {
            return null;
        }
    }
    $fill = fn (string $t): string => souls_text($t, $p, $more);
    return ['title' => $fill($s['title']), 'text' => $fill($s['text']), 'ways' => array_map(fn (array $w): array => [$fill($w[0]), $w[1], $fill($w[2])], $s['ways']), 'tags' => $s['tags']];
}

/** "w+4 t+2 cost:1 tie:mags+3 msg:tie:48" as an array. */
function souls_effects(string $line): array
{
    $out = ['w' => 0, 't' => 0, 'g' => 0, 'heat' => 0, 'hp' => 0, 'cost' => 0.0, 'tie' => [], 'msg' => []];
    foreach (preg_split('/\s+/', $line, -1, PREG_SPLIT_NO_EMPTY) as $f) {
        if (preg_match('/^(w|t|g|heat|hp)([+-]\d+)$/', $f, $m)) {
            $out[$m[1]] = (int)$m[2];
        } elseif (preg_match('/^cost:([\d.]+)$/', $f, $m)) {
            $out['cost'] = (float)$m[1];
        } elseif (preg_match('/^tie:(\w+)([+-]\d+)$/', $f, $m)) {
            $out['tie'][$m[1]] = (int)$m[2];
        } elseif (preg_match('/^msg:(\w+):(\d+)$/', $f, $m)) {
            $out['msg'][$m[1]] = (int)$m[2];
        } else {
            throw new LogicException("Not an effect: {$f}");
        }
    }
    return $out;
}

function souls_price(float $cost, int $level): int
{
    return $cost > 0 ? (int)max(5, round($cost * MCC_SOULS_COST * phone_day($level) / 5) * 5) : 0;
}

/** How they look up when the player comes in: something between the two of them if there is anything, or else their usual way. Plain text. */
function souls_hello(array $p, ?array $k): string
{
    $w = souls_lines();
    if ($k === null || $k['seen'] === 0) {
        return '';
    }
    if ($k['grudge'] >= MCC_SOULS_COLD) {
        return souls_text(souls_one($w['recall']['cold']), $p);
    }
    $mem = array_filter($k['mem'], fn (array $m): bool => isset($w['recall'][$m[0]]));
    if ($mem && random_int(1, 100) <= 60) {
        [$kind, $at, $words] = souls_one($mem);
        return souls_text(souls_one($w['recall'][$kind]), $p, ['it' => $words, 'day' => time() - $at < 6 * 86400 ? date('l', $at) : 'that ' . date('l', $at)]);
    }
    return souls_text(souls_one($w['greet'][$p['temper']][$k['warm'] >= 60 ? 2 : ($k['warm'] >= 20 ? 1 : 0)]), $p);
}

/** Sit down with somebody. Null, or why not. A conversation that is still waiting for an answer is dropped, and does not come round again. */
function souls_talk(int $userid, string $who): ?string
{
    $deeds = souls_settle($userid);
    $r = souls_with($userid, $who, function (array $u, array $p, ?array $k, array $me) use ($userid, $who, $deeds): array|string {
        $today = date('Y-m-d');
        if ($me['now'] !== null && $me['now']['who'] === $who && $me['now']['day'] === $today) {
            return [];                                                      // it is on the page already
        }
        if ($k !== null && $k['talk_day'] === $today) {
            return "You have talked to {$p['short']} today. Leave something for tomorrow.";
        }
        if ($me['talks'] >= MCC_SOULS_TALKS) {
            return 'You have talked yourself hoarse today. People will keep.';
        }
        $old = time() - MCC_SOULS_AGAIN * 86400;
        foreach ($me['heard'] as $key => $at) {
            if ($at < $old && !isset(souls_books()['people'][explode(':', $key)[0]]['scenes'][explode(':', $key)[1] ?? '']['tags']['once'])) {
                unset($me['heard'][$key]);
            }
        }
        $key = souls_pick($p, souls_facts($u, $p, $k, $deeds), $k, $me['heard'], array_keys(souls_known($userid)));
        if ($key === null) {
            return $k !== null && $k['grudge'] >= MCC_SOULS_COLD ? "{$p['short']} will not talk to you today, and you have run out of ways to ask. Time will do some of it. A present might do more." : "You have both said everything that there is to say this month. Come back in a day or two.";
        }
        $hello = souls_hello($p, $k);
        $first = $k === null;
        souls_nudge($userid, $who, 0, 0, 0, [], ['talk_day' => $today, 'seen' => time()] + (isset($p['scenes'][explode(':', $key)[1]]['tags']['once']) ? ['story_day' => $today] : []));
        $me['talks']++;
        $me['seq']++;
        $me['heard'][$key] = time();
        $me['now'] = ['who' => $who, 'key' => $key, 'day' => $today, 'hello' => $hello, 'place' => souls_where($p)['place']];
        souls_me_save($userid, $me);
        if ($first && isset(phone_book()[$who])) {                          // the telephone knows some of them too, once the player is somebody
            if ((int)$u['level'] >= (int)(phone_book()[$who]['lv'] ?? 1)) {
                phone_meet($userid, $who, false);
            }
        }
        return [];
    });
    return is_string($r) ? $r : null;
}

/** The conversation in front of the player with this person: the scene, with 'seq', 'hello' and 'place'. Null when there is none. */
function souls_open(int $userid, string $who): ?array
{
    $me = souls_me($userid);
    if ($me['now'] === null || $me['now']['who'] !== $who || $me['now']['day'] !== date('Y-m-d')) {
        return null;
    }
    $s = souls_scene(souls_people()[$who], $me['now']['key'], $me['seq']);
    return $s === null ? null : $s + ['seq' => $me['seq'], 'hello' => $me['now']['hello'], 'place' => $me['now']['place']];
}

/** Answer. ['why' => null or why not, 'text', 'label', 'title', 'cost', 'w', 't', 'g', 'secret' => true if they told theirs]. */
function souls_answer(int $userid, string $who, int $seq, int $way): array
{
    $heat = 0;
    $r = souls_with($userid, $who, function (array $u, array $p, ?array $k, array $me) use ($userid, $who, $seq, $way, &$heat): array|string {
        if ($me['now'] === null || $me['seq'] !== $seq || $me['now']['who'] !== $who || $me['now']['day'] !== date('Y-m-d')) {
            return 'That conversation is over.';
        }
        $s = souls_scene($p, $me['now']['key'], $seq);
        if ($s === null || !isset($s['ways'][$way])) {
            return 'That is not something you could say.';
        }
        [$label, $line, $text] = $s['ways'][$way];
        $f = souls_effects($line);
        $cost = souls_price($f['cost'], (int)$u['level']);
        if ($cost > 0 && !wallet_take($userid, 'money', $cost)) {
            return 'That would take ' . money_formatter($cost) . ', and you have not got it on you. Say something else.';
        }
        $own = str_starts_with($me['now']['key'], "{$who}:");
        $set = isset($s['tags']['secret']) ? ['secret' => 1] : [];
        $mem = $f['g'] > 0 ? ['cross', trim($label, '"')] : ($p['state'] === 'hurt' ? ['visit', $s['title']] : ($label[0] === '"' && strlen($label) <= 90 ? ['said', trim($label, '"')] : ($own ? ['did', "{$s['title']}: {$label}"] : [])));
        souls_nudge($userid, $who, $f['w'], $f['t'], $f['g'], $mem, $set);
        foreach ($f['tie'] as $other => $by) {
            souls_tie($who, $other === 'ex' ? $p['ex'] : $other, $by);
        }
        foreach ($f['msg'] as $key => $hours) {
            phone_say($userid, $who, $p['msg'][$key], time() + $hours * 3600);
        }
        if ($f['hp'] > 0) {
            $GLOBALS['db']->exec('UPDATE `users` SET `hp` = LEAST(`maxhp`, `hp` + ROUND(`maxhp` * ? / 100)) WHERE `userid` = ?', [$f['hp'], $userid]);
        }
        $heat = $f['heat'];
        $me['now'] = null;
        souls_me_save($userid, $me);
        return ['why' => null, 'text' => $text, 'label' => $label, 'title' => $s['title'], 'cost' => $cost, 'w' => $f['w'], 't' => $f['t'], 'g' => $f['g'], 'secret' => (bool)$set];
    });
    if (is_string($r)) {
        return ['why' => $r];
    }
    if ($heat > 0) {
        heat_add($userid, $heat, 'did something kind, at night, with a crowbar');
    } elseif ($heat < 0) {
        heat_cool($userid, -$heat);
    }
    return $r;
}

// ---- presents

/** What the player has on them that could be given away, dearest first. */
function souls_presents(int $userid): array
{
    global $db;
    return $db->all('SELECT `i`.`itmid`, `i`.`itmname`, SUM(`v`.`inv_qty`) AS `n` FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid` WHERE `v`.`inv_userid` = ? GROUP BY `i`.`itmid`, `i`.`itmname` ORDER BY `i`.`itmname` LIMIT 200', [$userid]);
}

/** Give one of something. ['why', 'text', 'item', 'took' => love, like, again or hate]. */
function souls_gift(int $userid, string $who, int $item): array
{
    global $db;
    $r = souls_with($userid, $who, function (array $u, array $p, ?array $k, array $me) use ($db, $userid, $who, $item): array|string {
        $today = date('Y-m-d');
        if ($k === null || $k['seen'] === 0) {
            return 'People do not take things from strangers. Say hello first.';
        }
        if ($k['gift_day'] === $today) {
            return "You have given {$p['short']} something today. More than that and people talk.";
        }
        $name = (string)$db->value('SELECT `itmname` FROM `items` WHERE `itmid` = ?', [$item], '');
        if ($name === '' || !item_take($userid, $item, 1)) {
            return 'You have not got that on you.';
        }
        $n = (int)($k['gifts'][$item] ?? 0);
        $took = in_array($name, $p['hates'], true) ? 'hate' : ($n > 0 && ($n > 2 || !in_array($name, $p['loves'], true)) ? 'again' : (in_array($name, $p['loves'], true) ? 'love' : 'like'));
        [$w, $t, $g] = MCC_SOULS_GIFT[$took];
        if ($took === 'love') {
            $w = intdiv($w, $n + 1);                                        // the second is not the first
        }
        if ($p['state'] === 'hurt' && $w > 0) {
            $w *= 2;
        }
        $k['gifts'][$item] = $n + 1;
        souls_nudge($userid, $who, $w, $t, $g, $took === 'love' || $took === 'like' ? ['gift', $name] : [], ['gift_day' => $today, 'gifts' => json_encode($k['gifts'])]);
        $lines = souls_lines()['gift'];
        $text = souls_one($lines[$took]) . ($p['state'] === 'hurt' && $w > 0 ? ' ' . souls_one($lines['hurt']) : '');
        return ['why' => null, 'text' => souls_text($text, $p), 'item' => $name, 'took' => $took];
    });
    return is_string($r) ? ['why' => $r] : $r;
}

// ---- telling tales

/** Say something about one of them to another: $what is well, ill or secret. ['why', 'text']. */
function souls_tell(int $userid, string $who, string $other, string $what): array
{
    global $db;
    if (!isset(MCC_SOULS_TELL_TIE[$what]) || souls_person($other) === null || $other === $who) {
        return ['why' => 'You think better of it.'];
    }
    $r = souls_with($userid, $who, function (array $u, array $p, ?array $k, array $me) use ($db, $userid, $who, $other, $what): array|string {
        $today = date('Y-m-d');
        $them = souls_known($userid)[$other] ?? null;
        if ($k === null || $k['seen'] === 0 || $them === null || $them['seen'] === 0) {
            return 'You would have to know them both.';
        }
        if ($k['grudge'] >= MCC_SOULS_COLD) {
            return "{$p['short']} is not listening to you.";
        }
        if ($what === 'secret' && !$them['secret']) {
            return 'You do not know anything of that kind.';
        }
        if ($k['tell_day'] === $today) {
            return "You have done enough talking about other people to {$p['short']} for one day.";
        }
        $key = "tell:{$who}:{$other}:{$what}";
        if (($me['heard'][$key] ?? 0) > time() - MCC_SOULS_TELL_AGAIN * 86400) {
            return 'You have said that. Saying it again only makes people wonder why.';
        }
        $b = souls_people()[$other];
        $fond = souls_ties($who)[$other] ?? 0;
        souls_tie($who, $other, MCC_SOULS_TELL_TIE[$what]);
        [$w, $t, $g] = match (true) {                                       // and what it does to how they see the player
            $what === 'well' => $fond <= -15 ? [-1, 1, 0] : [2, 1, 0],
            $what === 'ill' => $fond >= 20 ? [-5, -4, 8] : ($fond <= -10 ? [3, 0, 0] : [0, -2, 0]),
            default => $fond >= 20 ? [-6, -10, 12] : [1, -8, 0],            // nobody trusts somebody who does that
        };
        souls_nudge($userid, $who, $w, $t, $g, [], ['tell_day' => $today]);
        if (random_int(1, 100) <= MCC_SOULS_GRAPEVINE[$what] + ($fond >= 20 ? MCC_SOULS_GRAPEVINE_FOND : 0)) {
            $at = time() + random_int(...MCC_SOULS_GRAPEVINE_HOURS) * 3600;
            $db->insert('v4_souls_due', ['userid' => $userid, 'who' => $other, 'at' => $at, 'kind' => $what]);
            phone_say($userid, $other, souls_text(souls_one(souls_lines()['heard'][$what]), $b, ['b' => $p['short']]), $at);
        }
        if ($what === 'secret') {
            souls_news('talk', $other);
        }
        $me['heard'][$key] = time();
        souls_me_save($userid, $me);
        return ['why' => null, 'text' => souls_text(souls_one(souls_lines()['tell'][$what]), $p, ['b' => $b['short']])];
    });
    return is_string($r) ? ['why' => $r] : $r;
}
