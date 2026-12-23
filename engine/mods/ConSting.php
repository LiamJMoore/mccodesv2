<?php
declare(strict_types=1);

/**
 * LMCodes: the long con, second half. A play, a company to put it on with, the afternoon itself, and what comes up the stairs
 * afterwards. The first half, and the rules for both, are in Con.php.
 *
 * THE AFTERNOON is the play's own list of beats (engine/con/plays.php), one thing to decide in each. Two numbers matter: how
 * much they want it (pull) and how much they doubt you. What moves them is what the player found out: the choices are lines
 * for somebody vain of this, or greedy for that, and only one of them is for this mark. A beat with a part in it depends on
 * who is playing the part. It can be walked away from after any beat, with a little.
 *
 * WHAT CAN BE LOST. The stage, the actors and the coffee, all of it paid before; and, if they send somebody, at most
 * MCC_CON_SENT percent of what was taken and half an hour in hospital. Nothing happens to a player who is not there.
 */
const MCC_CON_STAKE = 15;                          // percent of a day a middling mark has with them for a middling play
const MCC_CON_EXP = 3;                               // percent of the EXP for the next level, for the whole of it
const MCC_CON_DAYS = 4;                              // meetings before they will come out for an afternoon, and it is never the same day
const MCC_CON_WARM = 40;                             // trust before they will come
const MCC_CON_STING = [14, 25];                      // percent of the energy bar and of the brave bar, for the afternoon
const MCC_CON_NERVES = 12;                           // doubt that comes of being asked anywhere at all
const MCC_CON_ROLES = ['roper' => 'The roper', 'inside' => 'The inside man', 'table' => 'The next table'];
const MCC_CON_PREPS = [
    'square' => ['Get round whoever they trust', 0.3, 'You have to know who it is. Then they will not be brought along, and will not mind.'],
    'dress' => ['Dress the set', 0.4, 'They want it a little more from the moment that they walk in.'],
    'rehearse' => ['Rehearse', 0.2, 'Everybody hired is less likely to do what they are known for.'],
];
const MCC_CON_REHEARSED = 14;                        // points on a part, for a rehearsal
const MCC_CON_ASK = 66;                              // pull it takes for them to hand it over when asked
const MCC_CON_LATE = 6 * 3600;                       // they will not stand about for longer than this in the middle of it. Once they have handed it over it is handed over
const MCC_CON_HEAT = ['never' => 4, 'clean' => 6, 'proud' => 9, 'sent' => 14, 'blown' => 12, 'early' => 3];
const MCC_CON_WATCH = 14;                            // more, if they tell the police things and you did not know
const MCC_CON_SENT = ['pay' => 40, 'hurt' => 60];    // percent of what was taken: given back, or taken back
const MCC_CON_HURT = ['window' => 20, 'stand' => 30];                    // minutes
const MCC_CON_ODDS = ['window' => 50, 'stand' => 35, 'mate' => 10, 'minder' => 25];

/** The six plays: [key => ['key', 'name', 'room', 'cost', 'stake', 'rank', 'parts', 'beats', 'v', 'g', 'line', 'shape', 'suits', ...]]. */
function con_plays(): array
{
    return array_map(function (array $p): array {
        [$name, $room, $money, $rank, $parts, $beats, $fits] = array_pad([$p['f'][0], $p['f'][1], [$p['f'][2], $p['f'][3]], $p['f'][4], $p['f'][5], $p['f'][6], $p['f'][7]], 7, '');
        $t = con_tags($fits);
        $beats = explode(',', $beats);
        if (count($beats) > 4) {
            array_splice($beats, (int)array_search('x', $beats, true) + 1, 0, ['bait']);        // the short one has no time for it
        }
        return ['name' => $name, 'room' => $room, 'cost' => (float)$money[0], 'stake' => (int)$money[1], 'rank' => (int)$rank, 'parts' => explode(',', $parts), 'beats' => [...$beats, 'after'], 'v' => explode(',', $t['v']), 'g' => explode(',', $t['g'])] + $p;
    }, con_book('plays'));
}

/** Who can be hired: [key => ['name', 'is', 'cost', 'line', 'slip' => [...], 'roper', 'inside', 'table']]. */
function con_cast(): array
{
    return array_map(fn (array $a): array => ['name' => $a['f'][0], 'is' => $a['f'][1], 'cost' => (float)$a['f'][2]] + array_map('intval', con_tags($a['f'][3])) + $a, con_book('personas', 'cast'));
}

/** How good somebody hired is in a part, for this player: they get used to people who pay. */
function con_skill(string $npc, string $role, array $me): int
{
    return min(95, (con_cast()[$npc][$role] ?? 30) + min(10, 2 * (int)($me['cast'][$npc] ?? 0)));
}

/** The parts of a con: [role => row with 'username']. */
function con_parts(int $id): array
{
    global $db;
    return array_column($db->all('SELECT `p`.*, `u`.`username`, `u`.`level` FROM `v4_con_parts` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`con` = ?', [$id]), null, 'role');
}

function con_part_name(array $p): string
{
    return (int)$p['userid'] > 0 ? (string)$p['username'] : (con_cast()[$p['npc']]['name'] ?? 'Nobody');
}

/** Whether a part has somebody in it who will be there. */
function con_filled(?array $p): bool
{
    return $p !== null && in_array($p['state'], ['hired', 'in', 'done'], true);
}

// ---- the company

/** Choose what it is going to be. The stage is paid for now. */
function con_plan(int $userid, int $id, int $seq, string $play): ?string
{
    return con_do($userid, $id, $seq, function (array &$c, array $u) use ($play): ?string {
        $p = con_plays()[$play] ?? null;
        if ($c['state'] !== 'on' || $c['play'] !== '') {
            return 'It is settled what it will be.';
        }
        if ($p === null || $p['rank'] > con_me($c['userid'])['rank']) {
            return 'You have only heard of people doing that one.';
        }
        if ($c['days'] < 2) {
            return 'You have met them once. See who they are first.';
        }
        if (!con_pay($c, con_sum($p['cost'], (int)$u['level']))) {
            return 'You cannot pay for the stage.';
        }
        $c['play'] = $play;
        return null;
    });
}

/** Put somebody hired in a part. */
function con_hire(int $userid, int $id, int $seq, string $role, string $npc): ?string
{
    return con_do($userid, $id, $seq, function (array &$c, array $u) use ($role, $npc): ?string {
        global $db;
        $why = con_free_part($c, $role);
        if ($why !== null) {
            return $why;
        }
        $a = con_cast()[$npc] ?? null;
        if ($a === null || $db->value("SELECT 1 FROM `v4_con_parts` WHERE `con` = ? AND `npc` = ? AND `role` <> ?", [$c['id'], $npc, $role]) !== null) {
            return 'They can only be one person at a time. Some of them can hardly be that.';
        }
        if (!con_pay($c, con_sum($a['cost'], (int)$u['level']))) {
            return 'They want it in advance. All of them do.';
        }
        $db->exec("REPLACE INTO `v4_con_parts` (`con`, `role`, `boss`, `userid`, `npc`, `state`, `at`, `quality`) VALUES (?, ?, ?, 0, ?, 'hired', ?, ?)", [$c['id'], $role, $c['userid'], $npc, time(), con_skill($npc, $role, con_me($c['userid']))]);
        return null;
    });
}

/** Why a part cannot be filled now, or null. */
function con_free_part(array $c, string $role): ?string
{
    global $db;
    if ($c['state'] !== 'on' || $c['play'] === '' || !in_array($role, con_plays()[$c['play']]['parts'], true)) {
        return 'There is no such part in it.';
    }
    $p = $db->row('SELECT `state` FROM `v4_con_parts` WHERE `con` = ? AND `role` = ? FOR UPDATE', [$c['id'], $role]);
    return con_filled($p) ? 'Somebody has that part.' : null;
}

/** One thing a day to make ready. $who: for 'square', who it is that you think they trust. */
function con_prep(int $userid, int $id, int $seq, string $what, string $who = ''): ?string
{
    return con_do($userid, $id, $seq, function (array &$c, array $u) use ($what, $who): ?string {
        $d = &$c['data'];
        $p = MCC_CON_PREPS[$what] ?? null;
        if ($p === null || $c['state'] !== 'on' || $c['play'] === '' || isset($d['prep'][$what])) {
            return 'There is no more to be done about that.';
        }
        if ($c['prep_day'] === date('Y-m-d')) {
            return 'You have made one thing ready today. Too much running about gets noticed.';
        }
        $kinds = array_column(array_filter(con_book('tells')['t']['subs'], fn (array $s): bool => $s['mark'] === '='), 'key');
        if ($what === 'square' && !in_array($who, $kinds, true)) {
            return 'You have to say who.';
        }
        if (!con_pay($c, con_sum($p[1], (int)$u['level']))) {
            return 'You have not got that on you.';
        }
        $ok = $what !== 'square' || $who === $d['facts']['t'];
        $d['prep'][$what] = $ok ? 1 : 0;
        $c['prep_day'] = date('Y-m-d');
        if (!$ok) {
            $c['doubt'] = min(MCC_CON_BLOWN - 1, $c['doubt'] + 9);
        }
        $d['ready'] = match ($what) {
            'square' => $ok ? 'You have had tea, and been shown the photographs. They think that you are a good influence.' : 'You spent an hour being delightful to somebody who hardly knows them, and who will be mentioning it.',
            'dress' => 'You have aged it with cold tea, and somebody has been paid to sit in the corner and cough.',
            default => 'It is not good. It is not as bad as it was at four.',
        };
        return null;
    });
}

/** Why the afternoon cannot begin, or null. */
function con_unready(array $c, array $parts, ?int $now = null): ?string
{
    if ($c['play'] === '') {
        return 'You have not decided what it is going to be.';
    }
    foreach (con_plays()[$c['play']]['parts'] as $role) {
        if (!con_filled($parts[$role] ?? null)) {
            return 'Not every part has somebody in it yet.';
        }
    }
    return match (true) {
        $c['days'] < MCC_CON_DAYS => 'They hardly know you. See them ' . (MCC_CON_DAYS - $c['days']) . ' more ' . (MCC_CON_DAYS - $c['days'] === 1 ? 'time' : 'times') . ' first.',
        $c['trust'] < MCC_CON_WARM => 'They would not cross the road with you yet. You need them to like you more than this.',
        $c['data']['now'] !== null => 'You are in the middle of a conversation.',
        $c['last_day'] >= date('Y-m-d', $now ?? time()) => 'You have seen them today. It is to be tomorrow, then.',
        default => null,
    };
}

// ---- the afternoon

function con_open_night(int $userid, int $id, int $seq): ?string
{
    return con_do($userid, $id, $seq, function (array &$c, array $u): ?string {
        global $db;
        $parts = con_parts($c['id']);
        $why = $c['state'] !== 'on' ? 'It has begun.' : con_unready($c, $parts);
        if ($why !== null) {
            return $why;
        }
        if (!bar_spend($c['userid'], 'energy', con_energy((int)$u['maxenergy'], MCC_CON_STING[0]))) {
            return 'You are too tired to do it well, and it cannot be done badly.';
        }
        if (!bar_spend($c['userid'], 'brave', con_energy((int)$u['maxbrave'], MCC_CON_STING[1]))) {
            return 'You have not the nerve today. They would see it.';
        }
        $d = &$c['data'];
        $p = con_plays()[$c['play']];
        $f = $d['facts'];
        $extra = isset($d['prep']['rehearse']) ? MCC_CON_REHEARSED : 0;
        $crew = [];
        foreach ($parts as $role => $a) {
            $crew[$role] = ['name' => con_part_name($a), 'npc' => (string)$a['npc'], 'q' => min(97, (int)$a['quality'] + ((int)$a['userid'] > 0 ? 0 : $extra)), 'id' => (int)$a['userid']];
        }
        $db->exec("DELETE FROM `v4_con_parts` WHERE `con` = ? AND `state` IN ('asked', 'no')", [$c['id']]);
        $pull = 6 + $c['trust'] * 0.3 + (in_array($f['v'], $p['v'], true) ? 7 : 0) + (in_array($f['g'], $p['g'], true) ? 9 : 0) + (in_array($c['play'], con_persona($c['persona'])['play'], true) ? 5 : 0) + (isset($d['prep']['dress']) ? 8 : 0);
        $d['s'] = ['pull' => (int)round($pull), 'mult' => 100 + 4 * count(array_filter($crew, fn (array $a): bool => $a['id'] > 0)), 'crew' => $crew, 'beats' => $p['beats'], 'at' => time(), 'got' => 0];
        $d['i'] = 0;
        $d['after'] = null;
        $c['state'] = 'sting';
        $c['doubt'] = min(MCC_CON_BLOWN - 1, $c['doubt'] + MCC_CON_NERVES);
        $c['last_day'] = date('Y-m-d');
        $d['now'] = con_scene($c);
        return null;
    });
}

/** Three things to say, one of them for this mark. $fact is which of the five they turn on. */
function con_levers(array &$c, string $fact, int $n = 3): array
{
    $d = &$c['data'];
    $m = con_mark($c['mark'], $c['hat'] === 1);
    $is = $d['facts'][$fact];
    $lines = [];
    foreach (con_book('tells')[$fact]['subs'] as $s) {
        if ($s['mark'] === '=' && ($s['key'] !== 'you' || $is === 'you')) {
            $lines[$s['key']] = [$s['f'][1]];
        }
    }
    foreach (con_book('crises')['sheet']['subs'] as $s) {
        if (isset($lines[$s['key']])) {
            array_push($lines[$s['key']], ...$s['text']);
        }
    }
    $others = array_slice(con_shuffled(array_values(array_diff(array_keys($lines), [$is]))), 0, $n - 1);
    return array_map(function (string $k) use ($lines, $m, &$d): array {
        return [con_text(con_pick($lines[$k], $d['used']), $m), $k];
    }, con_shuffled([$is, ...$others]));
}

/** One beat of the afternoon, settled. */
function con_scene(array &$c): array
{
    $d = &$c['data'];
    $s = $d['s'];
    $m = con_mark($c['mark'], $c['hat'] === 1);
    $p = con_plays()[$c['play']];
    $who = con_who($c);
    $say = fn (string $l, array $more = []): string => con_text($l, $m, $more + $who);
    $kind = $s['beats'][$d['i']];
    $crises = con_book('crises');
    if ($kind === 'crisis') {
        $kind = $s['pull'] >= 68 ? 'double' : (empty($d['prep']['square']) && $c['doubt'] < 55 ? 'comes' : 'balk');
    }
    switch ($kind) {
        case 'recall':
            return ['s' => $kind] + con_echo($c, 0);
        case 'open':
            return ['k' => 'lever', 's' => $kind, 'fact' => 'v', 'text' => $say(con_pick(con_subs($p, 'open')[0]['text'], $d['used'])), 'ways' => con_levers($c, 'v')];
        case 'bait':
            return ['k' => 'lever', 's' => $kind, 'fact' => 'g', 'text' => $say(con_pick(con_words('bait'), $d['used'])), 'ways' => con_levers($c, 'g')];
        case 'balk':
            return ['k' => 'lever', 's' => $kind, 'fact' => 'f', 'text' => $say(con_pick($crises['balk']['text'], $d['used'])), 'ways' => con_levers($c, 'f')];
        case 'comes':
            return ['k' => 'lever', 's' => $kind, 'fact' => 't', 'text' => $say($crises[$d['facts']['t']]['text'][0]), 'ways' => con_comes($c)];
        case 'fault':
            $all = con_subs($p, 'fault');
            $x = $all[random_int(0, count($all) - 1)];
            return ['k' => 'fault', 's' => $kind, 'text' => $say($x['f'][1]), 'ways' => con_shuffled(array_map(fn (array $w): array => [$say($w[0]), $w[1], $say($w[2])], $x['ways']))];
        case 'double':
            $lead = array_values($s['crew'])[0]['name'] ?? 'somebody';
            return ['k' => 'double', 's' => $kind, 'text' => $say(con_pick($crises['double']['text'], $d['used'])), 'ways' => array_map(fn (array $w): array => [$say($w[0]), $w[1], $say($w[2], ['who' => $lead])], $crises['double']['ways'])];
        case 'close':
            return ['k' => 'close', 's' => $kind, 'text' => $say(con_pick(con_subs($p, 'close')[0]['text'], $d['used'])), 'ways' => [
                ['Hold out your hand for it.', 'ask'], ['"I should much rather that you did not."', 'refuse'], ['"Let me see it first."', 'cash'], ['Take a part of it now, and let the rest go.', 'part']]];
        case 'after':
            $ways = [['Go down with them, as sorry as they are, and see them into a cab.', 'kind']];
            if (array_intersect(['table', 'inside'], array_keys($s['crew'])) !== []) {
                $ways[] = ['Give the signal for it all to come down round everybody\'s ears.', 'raid'];
            }
            return ['k' => 'after', 's' => $kind, 'text' => $say(con_pick(con_words('after'), $d['used'])), 'ways' => [...$ways, ...array_map(fn (array $w): array => [$w[0], "h:{$w[1]}"], con_levers($c, 'h'))]];
        default:                                                             // x and y: the play's own
            $b = con_subs($p, $kind)[0];
            return ['k' => 'act', 's' => $kind, 'text' => $say(con_pick($b['text'], $d['used'])), 'ways' => array_map(fn (array $w): array => [$say($w[0]), $w[1], $say($w[2])], $b['ways'])];
    }
}

/** What to do about whoever has come: three ways, one for each of three sorts of friend. */
function con_comes(array &$c): array
{
    return con_levers($c, 't');
}

/** Do something in the middle of it. */
function con_play(int $userid, int $id, int $seq, int $way): ?string
{
    return con_do($userid, $id, $seq, function (array &$c, array $u) use ($way): ?string {
        $d = &$c['data'];
        $now = $d['now'];
        if ($c['state'] !== 'sting' || $now === null || !isset($now['ways'][$way])) {
            return 'It is too late for that.';
        }
        if ($now['k'] !== 'after' && $d['s']['at'] < time() - MCC_CON_LATE) {
            con_finish($c, $u, 'cold', 0, con_text(con_pick(con_words('cold'), $d['used']), con_mark($c['mark'], $c['hat'] === 1)));
            return null;
        }
        $over = con_act($c, $u, $now, $now['ways'][$way]);
        if ($over !== null) {
            return $over === '' ? null : $over;
        }
        if ($c['doubt'] >= MCC_CON_BLOWN) {
            con_burn($c, $u);
            return null;
        }
        $d['i']++;
        $d['s']['at'] = time();
        $d['now'] = con_scene($c);
        return null;
    });
}

/** What comes of it. '' when that was the end, null to go on, or why not. */
function con_act(array &$c, array $u, array $now, array $w): ?string
{
    $d = &$c['data'];
    $s = &$d['s'];
    $m = con_mark($c['mark'], $c['hat'] === 1);
    $f = $d['facts'];
    $who = con_who($c);
    $say = function (string $list, array $more = []) use ($m, $who, &$d): string {
        return con_text(con_pick(con_words($list), $d['used']), $m, $more + $who);
    };
    $move = function (int $pull, int $doubt) use (&$c, &$s): void {
        $s['pull'] = max(0, min(100, $s['pull'] + $pull));
        $c['doubt'] = max(0, $c['doubt'] + $doubt);
    };
    $after = ['said' => $w[0], 'text' => '', 'tone' => ''];
    switch ($now['k']) {
        case 'recall':
            $was = $c['doubt'];
            con_reply($c, $u, $now, $w);
            $s['pull'] = max(0, min(100, $s['pull'] + ($c['doubt'] > $was ? -5 : 5)));
            return null;
        case 'lever':
            $right = $w[1] === $f[$now['fact']];
            [$pull, $doubt] = match ($now['fact']) { 'f' => $right ? [8, -6] : [-11, 20], 't' => $right ? [6, -5] : [-7, 23], default => $right ? [12, -2] : [-7, 17] };
            $move($pull, $doubt);
            $after = ['text' => $say($right ? 'fits' : 'misses'), 'tone' => $right ? 'good' : 'bad'] + $after;
            break;
        case 'fault':
            $right = $w[1] === 'right';
            $right ? $move(9, -2) : $move(-8, 18);
            $after = ['text' => $w[2], 'tone' => $right ? 'good' : 'bad'] + $after;
            break;
        case 'double':
            $t = con_tags($w[1]);
            $s['mult'] += (int)$t['stake'];
            $move((int)$t['pull'], (int)$t['d']);
            $after['text'] = $w[2];
            break;
        case 'act':
            $t = con_tags($w[1]);
            if (!con_pay($c, con_sum((float)($t['cost'] ?? 0), (int)$u['level']))) {
                return 'You have not got that on you.';
            }
            $has = fn (string $list): bool => array_filter(explode(',', $list), fn (string $x): bool => $x !== '' && ($f[strtok($x, ':')] ?? '') === substr($x, 2)) !== [];
            $good = $has($t['good'] ?? '');
            $bad = !$good && $has($t['bad'] ?? '');
            $a = $s['crew'][$t['role']] ?? null;
            if ($a !== null && random_int(1, 100) > $a['q']) {
                $slip = con_cast()[$a['npc']]['slip'] ?? ['{who} has missed it. It is only a second, and you fill it.'];
                $move(-3, 14);
                $after = ['text' => $w[2] . ' ' . con_text(con_pick($slip, $d['used']), $m, ['who' => $a['name']]), 'tone' => 'bad'] + $after;
                break;
            }
            $s['mult'] += $bad ? 0 : (int)($t['stake'] ?? 0);
            $good ? $move(12, 0) : ($bad ? $move(-9, 18) : $move(3, 7));
            $after = ['text' => $w[2] . ' ' . ($a !== null && !$bad && random_int(1, 3) === 1 ? $say('played', ['who' => $a['name']]) . ' ' : '') . $say($good ? 'fits' : ($bad ? 'misses' : 'flat')), 'tone' => $good ? 'good' : ($bad ? 'bad' : '')] + $after;
            break;
        case 'close':
            return con_close($c, $u, $w[1], $after, $say);
        case 'after':
            [$end, $lead] = con_leave($c, $w[1], $s);
            con_finish($c, $u, $end, $s['got'], trim($lead . ' ' . con_text(con_pick(con_words($end), $d['used']), $m, $who)));
            return '';
    }
    $d['after'] = $after;
    return null;
}

/** What they have with them, as things stand. */
function con_stake(array $c, int $level, int $rank): int
{
    $m = con_mark($c['mark']);
    return con_sum(MCC_CON_STAKE * con_plays()[$c['play']]['stake'] / 100 * $m['rich'] / 100 * (0.7 + $c['trust'] / 200) * (1 + $rank * 0.02) * $c['data']['s']['mult'] / 100, $level);
}

/** Asking for it. */
function con_close(array &$c, array $u, string $how, array $after, callable $say): ?string
{
    $d = &$c['data'];
    $s = &$d['s'];
    $f = $d['facts'];
    $m = con_mark($c['mark'], $c['hat'] === 1);
    if ($c['hat']) {
        con_finish($c, $u, 'turned', 0, $say('turned'));
        return '';
    }
    $paper = $f['h'] === 'debt' || $f['h'] === 'con';
    [$need, $times] = match ($how) {
        'refuse' => [$c['doubt'] < 45 ? MCC_CON_ASK - (in_array($f['v'], ['wits', 'courage', 'rank'], true) ? 14 : 6) : 101, 112],
        'part' => [MCC_CON_ASK - 24, 60],
        'cash' => $paper ? [MCC_CON_ASK - 18, $f['h'] === 'debt' ? 62 : 80] : [MCC_CON_ASK + 12, 100],
        default => [MCC_CON_ASK, 100],
    };
    $text = '';
    if ($how === 'cash') {
        $text = $say($paper ? 'cash' : 'offended');
        $c['doubt'] += $paper ? 0 : 12;
    }
    if ($c['doubt'] >= MCC_CON_BLOWN) {
        return null;                                                          // con_play() sees to it
    }
    if ($s['pull'] < $need) {
        con_finish($c, $u, 'cold', 0, trim($text . ' ' . $say('cold')));
        return '';
    }
    if ($paper && $how !== 'cash') {
        $text = $say($f['h']);
        $times = intdiv($times * ($f['h'] === 'debt' ? 35 : 50), 100);
    }
    $s['got'] = intdiv(con_stake($c, (int)$u['level'], con_me($c['userid'])['rank']) * $times, 100);
    $d['after'] = ['text' => $text, 'tone' => $text !== '' && $how !== 'cash' ? 'bad' : 'good', 'got' => $s['got']] + $after;
    return null;
}

/** How it is left. Returns [the end, what happened first]. */
function con_leave(array $c, string $how, array $s): array
{
    $doubt = $c['doubt'];
    if ($how === 'kind') {
        return [$doubt < 27 && $c['trust'] >= 55 ? 'never' : ($doubt < 43 ? 'clean' : ($doubt < 58 ? 'proud' : 'sent')), ''];
    }
    if ($how === 'raid') {
        $a = $s['crew']['table'] ?? $s['crew']['inside'];
        $ok = random_int(1, 100) <= $a['q'];
        $lead = con_plays()[$c['play']]['raid'] . ($ok ? '' : ' ' . con_text(con_cast()[$a['npc']]['slip'][0] ?? '{who} came in a minute early.', con_mark($c['mark']), ['who' => $a['name']]));
        return [$ok ? ($doubt < 75 ? 'clean' : 'proud') : ($doubt < 40 ? 'proud' : 'sent'), $lead];
    }
    return $how === 'h:' . $c['data']['facts']['h'] ? ['proud', 'You say it very quietly, on the stairs.'] : ['sent', 'You say it very quietly, on the stairs. It is not so, and they look at you as if you had struck a match.'];
}

/** What there would be for walking out now. */
function con_early(array $c, int $level, int $rank): int
{
    $s = $c['data']['s'];
    $i = $c['data']['i'];
    return $i < 1 ? 0 : (int)floor(con_stake($c, $level, $rank) * min(0.3, 0.05 + 0.035 * $i) * $s['pull'] / 100);
}

/** Take what is on the table and go. */
function con_walk(int $userid, int $id, int $seq): ?string
{
    return con_do($userid, $id, $seq, function (array &$c, array $u): ?string {
        $d = &$c['data'];
        if ($c['state'] !== 'sting' || $d['now'] === null || $d['now']['k'] === 'after') {
            return 'You cannot leave now without saying something.';
        }
        $m = con_mark($c['mark'], $c['hat'] === 1);
        con_finish($c, $u, 'early', $c['hat'] ? 0 : con_early($c, (int)$u['level'], con_me($c['userid'])['rank']), con_text(con_pick(con_words('early'), $d['used']), $m));
        return null;
    });
}

/** They have seen through you. */
function con_burn(array &$c, array $u): void
{
    con_finish($c, $u, 'blown', 0, trim(($c['data']['after']['text'] ?? '') . ' ' . con_text(con_pick(con_words('blown'), $c['data']['used']), con_mark($c['mark'], $c['hat'] === 1), con_who($c))));
}

/** The end of it, whichever it is: the money, the shares, what is remembered, and who is told. Under the locks in con_do(). */
function con_finish(array &$c, array $u, string $end, int $take, string $text): void
{
    global $db;
    $now = time();
    $id = $c['userid'];
    $m = con_mark($c['mark'], $c['hat'] === 1);
    $shares = $take > 0 && $end !== 'known' ? con_shares($c, $take) : [];
    $mine = $take - array_sum($shares);
    $exp = 0;
    $visit = $end === 'sent' && $take > 0;
    $c['state'] = $visit ? 'visit' : 'done';
    $c['take'] = $mine;
    $c['end'] = $end;
    $c['ended'] = $now;
    if ($take > 0) {
        wallet_give($id, 'money', $mine);
        con_note($id, 'out of ' . $m['short'] . '\'s pocket');
        if ($end !== 'known') {
            $exp = (int)bonus_apply(max(1, (int)round(((int)$u['level'] + 1) ** 3 * 2.2 * MCC_CON_EXP / 100 * ($end === 'early' ? 0.25 : ($end === 'sent' ? 0.6 : 1)))), $id, 'exp_gain');
            $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $id]);
        }
    }
    con_pay_parts($c, $shares, $m, $end);
    $crew = $c['data']['s']['crew'] ?? [];
    $c['data']['now'] = null;
    $c['data']['after'] = ['said' => '', 'text' => $text, 'tone' => in_array($end, ['never', 'clean', 'known'], true) ? 'good' : (in_array($end, ['blown', 'turned', 'sent'], true) ? 'bad' : ''), 'end' => $end, 'take' => $mine, 'exp' => $exp, 'shares' => array_sum($shares)];
    if ($visit) {
        $c['data']['heavy'] = con_text(con_pick(con_words('heavies'), $c['data']['used']), $m, ['Name' => $m['short']]);
    }
    // what they will remember
    $keep = in_array($end, ['never', 'clean', 'early', 'cold', 'gone'], true) && !$c['hat'];
    $cuff = (string)$db->value('SELECT `cuff` FROM `v4_con` WHERE `id` = ?', [$c['id']], '');
    $db->exec('INSERT INTO `v4_con_known` (`userid`, `mark`, `times`, `end`, `at`, `back_at`, `persona`, `lies`, `cuff`) VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?)
               ON DUPLICATE KEY UPDATE `times` = `times` + 1, `end` = VALUES(`end`), `at` = VALUES(`at`), `back_at` = VALUES(`back_at`), `persona` = VALUES(`persona`), `lies` = VALUES(`lies`), `cuff` = VALUES(`cuff`)',
        [$id, $c['mark'], $end, $now, $now + (MCC_CON_BACK[$end] + random_int(0, 6)) * 86400, $keep ? $c['persona'] : '', $keep ? json_encode($c['data']['lies'], JSON_THROW_ON_ERROR) : '', $keep ? $cuff : '']);
    $me = con_me($id);
    foreach ($crew as $a) {
        if ($a['npc'] !== '') {
            $me['cast'][$a['npc']] = min(5, (int)($me['cast'][$a['npc']] ?? 0) + 1);
        }
    }
    $points = MCC_CON_POINTS[$end] ?? 0;
    $won = in_array($end, ['never', 'clean', 'proud', 'sent'], true);
    $db->exec('INSERT INTO `v4_con_me` (`userid`, `points`, `jobs`, `best`, `cast`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `points` = `points` + VALUES(`points`), `jobs` = `jobs` + VALUES(`jobs`), `best` = GREATEST(`best`, VALUES(`best`)), `cast` = VALUES(`cast`)',
        [$id, $points, $won ? 1 : 0, $won ? $mine : 0, json_encode((object)$me['cast'], JSON_THROW_ON_ERROR)]);
    if ($won) {
        progress_add($id, 'cons');
        living_deed($id, 'conned', 1, $m['short'], "con:{$c['mark']}:{$end}:" . ($c['hat'] ? 'h' : ''));
        souls_seen($id, 'crimes');
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_con` WHERE `ended` > ? AND `id` <> ?', [$now - 3 * 3600, $c['id']]) === 0) {
            wire_post('crime', 0, sprintf(con_words('wire')[random_int(0, count(con_words('wire')) - 1)], $m['short']));                       // never who did it
        }
    }
    $heat = $crew === [] ? 0 : (MCC_CON_HEAT[$end] ?? 0) + ($won && ($c['data']['facts']['h'] ?? '') === 'watch' ? MCC_CON_WATCH : 0);
    if ($heat > 0) {
        heat_add($id, $heat, $won && $heat > MCC_CON_WATCH ? 'took money off somebody who tells the Department things' : 'were a different person all week, and somebody noticed');
    }
}

// ---- who comes up the stairs

/** The chances of standing there and talking, in percent. */
function con_nerve(int $userid, array $c): int
{
    $mates = count(array_filter($c['data']['s']['crew'] ?? [], fn (array $a): bool => $a['id'] > 0));
    return min(90, MCC_CON_ODDS['stand'] + MCC_CON_ODDS['mate'] * $mates + (minder_beside($userid, time()) !== null ? MCC_CON_ODDS['minder'] : 0));
}

/** Take it out of the pocket, and the rest out of the bank. Returns what was there. */
function con_strip(int $userid, int $sum): int
{
    global $db;
    $u = $db->row('SELECT `money`, `bankmoney` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $cash = min($sum, max(0, (int)$u['money']));
    $bank = min($sum - $cash, max(0, (int)$u['bankmoney']));
    foreach (['money' => $cash, 'bankmoney' => $bank] as $from => $n) {
        if ($n > 0 && wallet_take($userid, $from, $n)) {
            con_note($userid, 'to somebody on the stairs');
        }
    }
    return $cash + $bank;
}

function con_stairs(int $userid, int $id, int $seq, string $how): ?string
{
    return con_do($userid, $id, $seq, function (array &$c, array $u) use ($how): ?string {
        global $db;
        if ($c['state'] !== 'visit' || !in_array($how, ['pay', 'window', 'stand'], true)) {
            return 'There is nobody there.';
        }
        $m = con_mark($c['mark'], $c['hat'] === 1);
        $say = fn (string $l): string => con_text(con_pick(con_words($l), $c['data']['used']), $m);
        $back = intdiv($c['take'] * MCC_CON_SENT['pay'], 100);
        if ($how === 'pay' && max(0, (int)$u['money']) + max(0, (int)$db->value('SELECT `bankmoney` FROM `users` WHERE `userid` = ?', [$c['userid']], 0)) < $back) {
            return 'You have not got that, on you or in the bank.';
        }
        $ok = $how === 'pay' || random_int(1, 100) <= ($how === 'window' ? MCC_CON_ODDS['window'] : con_nerve($c['userid'], $c));
        $lost = $how === 'pay' ? con_strip($c['userid'], $back) : ($ok ? 0 : con_strip($c['userid'], intdiv($c['take'] * MCC_CON_SENT['hurt'], 100)));
        $hurt = $ok ? 0 : MCC_CON_HURT[$how];
        if ($hurt > 0) {
            $db->exec('UPDATE `users` SET `hospital` = GREATEST(`hospital`, ?), `hospreason` = ? WHERE `userid` = ?', [$hurt, 'Had callers', $c['userid']]);
        }
        $c['state'] = 'done';
        $c['take'] = max(0, $c['take'] - $lost);
        $c['data']['heavy'] = '';
        $c['data']['after'] = ['said' => '', 'text' => $say(match ($how) { 'pay' => 'paid', 'window' => $ok ? 'window' : 'fell', default => $ok ? 'stood' : 'beaten' }), 'tone' => $ok ? 'good' : 'bad', 'end' => 'sent', 'take' => -$lost, 'exp' => 0, 'shares' => 0, 'hurt' => $hurt];
        return null;
    });
}
