<?php
declare(strict_types=1);

/**
 * LMCodes: a night at a player's club (engine/mods/Club.php), from the doors to the till.
 *
 * What it will be like is worked out when the doors open, and so are the three cards that will come up: loading the
 * page again changes nothing. Every decision names the step that it answers, so the same one sent twice counts once.
 * The chance that is shown is the chance that is rolled. engine/club/nights.php has the cards.
 */
const MCC_CLUB_BASE = 20;                  // how lively a night is before anything is counted, out of 100
const MCC_CLUB_START = [8, 84];            // the least and most before the cards
const MCC_CLUB_FIT = ['want' => 16, 'also' => 9, 'sick' => -16];       // for a theme with the tag that the city wants, would take, or is sick of
const MCC_CLUB_RAIDS = [3 => 24, 4 => 40, 5 => 60];                     // percent, by the owner's heat
const MCC_CLUB_CRITIC = [60, 6, 26];       // standing it takes, days between two of them, and the chance of one on a night
const MCC_CLUB_SKILL = 6;                  // points for each level of skill of whoever a decision leans on
const MCC_CLUB_HERE = 5;                   // points for being in the city yourself
const MCC_CLUB_ODDS = [8, 94];
const MCC_CLUB_PLOT_DAYS = 2;              // between hearing of something and it happening
const MCC_CLUB_KEEP = 60;                  // nights kept

/** Every card: [id => ['when', 'w', 'if' => [...], 'text', 'ways' => [key => ['label', 'lean', 'chance', 'cost', 'win' => effects, 'lose', 'good', 'bad']]]]. */
function club_cards(): array
{
    return once('club_cards', function (): array {
        $out = [];
        $id = $way = '';
        foreach (preg_split('/\R/', (string)require dirname(__DIR__) . '/club/nights.php') as $line) {
            $bits = array_map('trim', explode('|', $line));
            if ($line === '') {
                continue;
            }
            if ($line[0] === '@') {
                $id = trim(substr($bits[0], 1));
                preg_match('/w=(\d+)/', $bits[2], $w);
                preg_match('/if=(\S+)/', $bits[2], $if);
                $out[$id] = ['when' => $bits[1], 'w' => (int)$w[1], 'if' => isset($if[1]) ? explode(',', $if[1]) : [], 'text' => '', 'ways' => []];
            } elseif ($out[$id]['text'] === '') {
                $out[$id]['text'] = $line;
            } elseif ($line[0] === '+' && $line[1] === ' ') {
                $out[$id]['ways'][$way]['good'] = substr($line, 2);
            } elseif ($line[0] === '-' && $line[1] === ' ') {
                $out[$id]['ways'][$way]['bad'] = substr($line, 2);
            } else {
                $way = $line[0];
                preg_match('/^([a-z]*) ?(\d*) ?(?:\$(\d+))?$/', $bits[1], $m);
                $out[$id]['ways'][$way] = ['label' => trim(substr($bits[0], 1)), 'lean' => $m[1] ?: 'luck', 'chance' => ($m[2] ?? '') === '' ? 100 : (int)$m[2], 'cost' => (int)($m[3] ?? 0),
                    'win' => club_effect($bits[2] ?? ''), 'lose' => club_effect($bits[3] ?? ''), 'good' => '', 'bad' => ''];
            }
        }
        return $out;
    });
}

/** "b+6 n+1 lead:heist" as ['b' => 6, 'n' => 1, 'lead' => 'heist']. */
function club_effect(string $short): array
{
    $out = [];
    foreach (preg_split('/ +/', $short, -1, PREG_SPLIT_NO_EMPTY) as $t) {
        if (preg_match('/^([bncmshoflg])([+-]\d+)$/', $t, $m)) {
            $out[$m[1]] = (int)$m[2];
        } else {
            [$k, $v] = explode(':', $t) + [1 => '1'];
            $out[$k] = $v;
        }
    }
    return $out;
}

/** The night of a date, with 'd' read from its data, or null. */
function club_tonight(int $userid, string $day, bool $lock = false): ?array
{
    global $db;
    $n = $db->row('SELECT * FROM `v4_club_nights` WHERE `userid` = ? AND `day` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid, $day]);
    return $n === null ? null : club_night_read($n);
}

function club_night_read(array $n): array
{
    foreach (['id', 'userid', 'city', 'live', 'step', 'next_at', 'buzz', 'guests', 'net'] as $k) {
        $n[$k] = (int)$n[$k];
    }
    $n['d'] = json_decode($n['data'], true);
    unset($n['data']);
    return $n;
}

function club_night_save(array $n): void
{
    global $db;
    $db->exec('UPDATE `v4_club_nights` SET `state` = ?, `step` = ?, `next_at` = ?, `buzz` = ?, `guests` = ?, `net` = ?, `data` = ? WHERE `id` = ?',
        [$n['state'], $n['step'], $n['next_at'], $n['buzz'], $n['guests'], $n['net'], json_encode($n['d'], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE), $n['id']]);
}

/** The nights that a club has had, newest first. */
function club_nights(int $userid, int $limit = 14): array
{
    global $db;
    return array_map('club_night_read', $db->all("SELECT * FROM `v4_club_nights` WHERE `userid` = ? AND `state` = 'done' ORDER BY `day` DESC LIMIT " . $limit, [$userid]));
}

/**
 * What a plan comes to on a day, before chance and the cards: [[what, points], ...]. $x holds what has to be looked up:
 * the club, its effects, the act or null, the staff, the mood, and what else is on in the city.
 */
function club_reckon(array $x): array
{
    ['c' => $c, 'fx' => $fx, 'act' => $a, 'staff' => $s, 'mood' => $mood, 'day' => $day] = $x;
    $plan = $c['plan'];
    $theme = MCC_CLUB_THEMES[$plan['theme']];
    $tags = $theme['tags'];
    $out = [['The house, on any night', MCC_CLUB_BASE]];
    $n = 0;
    foreach (MCC_CLUB_FIT as $k => $points) {
        $n += in_array($mood[$k], $tags, true) ? $points : 0;
    }
    $out[] = [$n < 0 ? "{$theme['name']}, when the city wanted anything but" : ($n === 0 ? "{$theme['name']}, which the city had not asked for" : "{$theme['name']}, which is what the city wanted" . ($n < 20 ? ', more or less' : '')), $n];
    if ($a !== null) {
        $likes = count(array_intersect($a['likes'], $tags));
        $out[] = ["{$a['name']}, " . strtolower(club_stage_name($a['stage'])), (int)round(min(18, sqrt($a['fame']) * 0.6)) + $fx['draw']];
        $out[] = [$likes ? 'Their sort of night' : 'Not their sort of night at all', in_array($a['hates'], $tags, true) ? -8 : 4 * $likes];
        $again = count(array_keys(array_slice($c['recent']['acts'] ?? [], 0, 3), $a['key'], true));
        $out[] = ['The same act again', -max(0, 4 * $again - intdiv(max(0, $a['bond']), 15))];
    }
    $out[] = ['The same theme again', $plan['theme'] === '' ? 0 : -6 * count(array_keys(array_slice($c['recent']['themes'] ?? [], 0, 4), $plan['theme'], true))];
    $out[] = ['The rooms', $fx['buzz'] + (in_array('loud', $tags, true) ? $fx['loud'] : 0) + (array_intersect(['quiet', 'strange'], $tags) ? $fx['soft'] : 0)];
    $door = MCC_CLUB_DOORS[$plan['door']];
    $out[] = [$door['name'], array_intersect($door['likes'], $tags) ? 4 : ($tags ? -2 : 0)];
    $name = $c['standing'] / 90 + ($a === null ? 0 : $a['fame'] / 90) + (in_array('rich', $tags, true) ? 4 : 0) - (in_array('cheap', $tags, true) ? 4 : 0);
    $asks = MCC_CLUB_PRICES[$plan['price']]['asks'];
    $out[] = ['The price on the door', $asks < 0 ? 3 : -(int)round(max(0, $asks - $name))];
    $out[] = ['Your name', (int)round($c['standing'] / 130)];
    $out[] = [$s['host']['name'] . ' and the rest', (int)round(1.3 * $s['host']['skill']) + (['heavy' => 2, 'artist' => 3, 'looks' => 3][$s['bar']['quirk']] ?? 0) + ($s['door']['quirk'] === 'soft' ? 2 : 0)];
    if ($x['pour'] === 'own') {
        $out[] = ['Your own label', $c['stock']['own'][0]['g'] >= 90 ? 5 : ($c['stock']['own'][0]['g'] >= 60 ? 3 : 0)];
    }
    if ($x['treat'] !== '') {
        $t = MCC_CLUB_TREATS[$x['treat']];
        $out[] = [$t['name'], $t['buzz'] + (in_array($t['tag'], $tags, true) ? 2 : 0) + ($x['treat'] === 'vinyl' && $a === null ? 5 : 0)];
    }
    $w = (int)date('N', (int)strtotime($day));
    $out[] = [$w === 1 ? 'A Monday' : (string)date('l', (int)strtotime($day)), [1 => -3, 4 => 1, 5 => 5, 6 => 6][$w] ?? 0];
    if ($x['on'] !== '') {
        $out[] = [MCC_HAPPENINGS[$x['on']]['name'], match ($x['on']) { 'docks' => 5, 'sweep' => -4, 'gala' => in_array('rich', $tags, true) ? 6 : 1, 'blackout', 'fog' => in_array('quiet', $tags, true) || in_array('strange', $tags, true) ? 5 : 0, default => 0 }];
    }
    return array_values(array_filter($out, fn (array $p): bool => $p[1] !== 0));
}

/** What is true tonight, for the cards to ask about. */
function club_facts(array $u, array $c, array $x, int $heat, float $full): array
{
    global $db;
    $a = $x['act'];
    $f = ['theme:' . $c['plan']['theme'], 'door:' . $c['plan']['door'], 'price:' . $c['plan']['price'], $x['pour'], $a === null ? 'noact' : 'act'];
    if ($a !== null) {
        array_push($f, 'temper:' . $a['temper'], 'figure:' . $a['figure']);
        $a['bond'] >= 18 && $f[] = 'bond';
        club_in_town($a['foe'], $c['city'], $x['day']) && $f[] = 'foe';
    }
    foreach (MCC_CLUB_THEMES[$c['plan']['theme']]['tags'] as $t) {
        $f[] = 'tag:' . $t;
    }
    foreach ($x['staff'] as $s) {
        $f[] = 'staff:' . $s['quirk'];
    }
    foreach ($x['rooms'] as $k => $r) {
        $r['works'] > 0 && $f[] = 'room:' . $k;
    }
    for ($i = 1; $i <= $heat; $i++) {
        $f[] = 'heat' . $i;
    }
    foreach (array_keys(phone_contacts($c['userid'])) as $who) {
        $f[] = 'known:' . $who;
    }
    $full >= 0.8 && $f[] = 'full';
    $full < 0.42 && $f[] = 'thin';
    $c['standing'] >= 100 && $f[] = 'star1';
    $c['standing'] >= 220 && $f[] = 'star2';
    $c['cat'] && $f[] = 'cat';
    $c['staff'] && $f[] = 'staffed';
    $holds = $db->row('SELECT `gang`, `points` FROM `v3_turf` WHERE `city` = ? AND `week` = ? ORDER BY `points` DESC, `gang` LIMIT 1', [$c['city'], turf_week()]);
    if ($holds !== null && (int)$holds['points'] >= MCC_TURF_MIN_POINTS) {
        $f[] = (int)$holds['gang'] === (int)$u['gang'] ? 'myturf' : 'turf';
    }
    return $f;
}

/** Draw a card of a sort that fits the facts and has not been seen lately. '' if there is none. */
function club_draw(string $when, array $facts, array $seen): string
{
    $pick = [];
    foreach (club_cards() as $id => $card) {
        if ($card['when'] !== $when || in_array($id, $seen, true)) {
            continue;
        }
        foreach ($card['if'] as $need) {
            if (in_array(ltrim($need, '!'), $facts, true) === ($need[0] === '!')) {
                continue 2;
            }
        }
        $pick[$id] = $card['w'];
    }
    if (!$pick) {
        return $seen ? club_draw($when, $facts, array_slice($seen, 0, intdiv(count($seen), 2))) : '';
    }
    $n = random_int(1, array_sum($pick));
    foreach ($pick as $id => $w) {
        if (($n -= $w) <= 0) {
            return $id;
        }
    }
    return '';
}

/**
 * Open the doors for a date. The owner's row and the club's are held. Returns the night, or why there is none.
 * What it costs is taken here: from the till, and from the owner's pocket if they are doing it themselves.
 */
function club_start(array $u, array &$c, string $day, bool $live, int $now): array|string
{
    global $db;
    $uid = $c['userid'];
    $level = (int)$u['level'];
    $rooms = club_rooms($uid, $c['tier']);
    $fx = club_effects($rooms);
    $staff = ['door' => club_staff($c, 'door'), 'bar' => club_staff($c, 'bar'), 'host' => club_staff($c, 'host')];
    $a = $c['act'] === '' ? null : club_acts($uid, $now)[$c['act']];
    if ($a !== null && ($why = club_act_no($a, $c, $day)) !== null) {
        if ($live) {
            return "{$a['name']} cannot play tonight. " . $why . '. Book somebody else, or nobody.';
        }
        $a = null;
    }
    $tier = MCC_CLUB_TIERS[$c['tier']];
    $wages = array_sum(array_column($staff, 'wage'));
    $fee = $a === null ? 0 : club_fee($a);
    $cost = fn (): int => club_money($level, $wages + $fee + $tier['rent']);
    if (!$live && $c['till'] < $cost()) {                  // nobody to ask: do without the band, and then without the night
        [$a, $fee] = [null, 0];
        if ($c['till'] < $cost()) {
            return 'There was not enough in the till to open.';
        }
    }
    if (!club_pay($c, $cost())) {
        return 'Tonight costs ' . money_formatter($cost()) . ' before anybody has bought a drink, and you do not have it.';
    }
    $pour = $c['plan']['pour'] === 'own' && $c['stock']['own'] ? 'own' : 'rail';
    $treat = ($c['stock']['fine'][$c['plan']['treat']] ?? 0) > 0 ? $c['plan']['treat'] : '';
    $on = $live ? (happening_now($now)['key'] ?? '') : '';
    $x = ['c' => $c, 'fx' => $fx, 'act' => $a, 'staff' => $staff, 'mood' => club_mood($c['city'], $day), 'day' => $day, 'pour' => $pour, 'treat' => $treat, 'on' => $on, 'rooms' => $rooms];
    $parts = club_reckon($x);
    $luck = random_int(-5, 5);
    $parts[] = [$luck < 0 ? 'Bad luck' : 'Good luck', $luck];
    $start = max(MCC_CLUB_START[0], min(MCC_CLUB_START[1], array_sum(array_column($parts, 1))));
    $row = $db->row('SELECT * FROM `v4_heat` WHERE `userid` = ?', [$uid]);
    $heat = $row === null ? 0 : heat_level(heat_at($row, $live ? $now : max((int)$row['at'], min($now, (int)strtotime($day . ' 23:00')))));
    $facts = club_facts($u, $c, $x, $heat, club_fill_of($start));
    $d = ['level' => $level, 'tier' => $c['tier'], 'plan' => ['pour' => $pour, 'treat' => $treat] + $c['plan'], 'act' => $a['key'] ?? '', 'fame' => $a['fame'] ?? 0, 'bond' => $a['bond'] ?? 0, 'staff' => $c['staff'], 'standing' => $c['standing'], 'parts' => $parts, 'start' => $start,
        'cap' => $tier['holds'] + $fx['cap'], 'spend' => $fx['spend'], 'fx' => array_intersect_key($fx, ['act' => 1, 'door' => 1, 'critic' => 1, 'save' => 1, 'away' => 1]), 'nerve' => streets_skill((float)$u['strength'], $level),
        'here' => $live && (int)$u['location'] === $c['city'], 'drink' => $pour === 'own' ? $c['stock']['own'][0]['l'] : 'house gin', 'grade' => $pour === 'own' ? (int)$c['stock']['own'][0]['g'] : 0, 'city' => city_name($c['city']), 'club' => $c['name'],
        'eff' => [], 'did' => [], 'star' => '', 'who' => '', 'fee' => $fee, 'wages' => $wages, 'rent' => $tier['rent'], 'log' => [], 'deck' => []];

    // the three cards. Something that is due comes first; then whatever the night is like
    $seen = $c['recent']['cards'] ?? [];
    $late = $show = $door = '';
    $raid = (MCC_CLUB_RAIDS[$heat] ?? 0) - ($c['plan']['door'] === 'knock' ? 10 : 0);
    if ($raid > 0 && random_int(1, 100) <= $raid) {
        $late = club_draw('raid', $facts, array_slice($seen, 0, 6));
    } elseif ($c['standing'] >= MCC_CLUB_CRITIC[0] && $c['critic_at'] < $now - MCC_CLUB_CRITIC[1] * 86400 && random_int(1, 100) <= MCC_CLUB_CRITIC[2]) {
        $late = club_draw('critic', $facts, []);
    } elseif ($fx['deal'] > 0 && random_int(1, 100) <= $fx['deal'] + ($staff['bar']['quirk'] === 'ears' ? 12 : 0)) {
        $late = club_draw('deal', $facts, $seen);
    }
    if ($start >= 40 && random_int(1, 100) <= 5 + intdiv($c['standing'], 40) + $fx['star'] + ($staff['host']['quirk'] === 'names' ? 6 : 0)) {
        $keys = array_keys(club_cast()['stars']);
        $d['star'] = $keys[random_int(0, count($keys) - 1)];
        $show = club_draw('star', array_merge($facts, [$a === null ? 'noact' : 'act']), []);
    }
    foreach ($c['echoes'] as $i => [$id, $due]) {
        if ($due <= $day && isset(club_cards()[$id])) {
            $show === '' ? $show = $id : $door = $id;
            unset($c['echoes'][$i]);
            $c['echoes'] = array_values($c['echoes']);
            break;
        }
    }
    $d['deck'] = [$door ?: club_draw('door', $facts, $seen), $show ?: club_draw('show', $facts, $seen), $late ?: club_draw('late', $facts, $seen)];
    if (($c['plot']['due'] ?? '9999') <= $day) {
        $d['who'] = $c['plot']['who'];
        $n = ['d' => $d];
        club_play($n, $c, $c['plot']['id'], $c['plot']['way'] ?: 'z');
        $d = $n['d'];
        $c['plot'] = [];
    }
    club_save($c, ['echoes', 'plot']);
    if ($db->exec('INSERT IGNORE INTO `v4_club_nights` (`userid`, `day`, `city`, `live`, `data`) VALUES (?, ?, ?, ?, ?)', [$uid, $day, $c['city'], $live ? 1 : 0, json_encode($d, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)]) !== 1) {
        return 'The doors have been open once today.';
    }
    return club_tonight($uid, $day, true);
}

/** How full a night this lively is, as a share of the room. */
function club_fill_of(int $buzz): float
{
    return 0.12 + 0.88 * $buzz / 100;
}

/** The chance of a way working, in percent: what is printed on it, and whoever it leans on. */
function club_odds(array $d, string $id, string $key): int
{
    $card = club_cards()[$id];
    $w = $card['ways'][$key];
    if ($w['chance'] >= 100) {
        return 100;
    }
    $n = $w['chance'] + ($d['here'] ? MCC_CLUB_HERE : 0);
    if (in_array($w['lean'], ['door', 'bar', 'host'], true)) {
        $n += MCC_CLUB_SKILL * club_staff($d, $w['lean'])['skill'];
    } elseif ($w['lean'] === 'act') {
        $n += $d['act'] === '' ? -12 : max(-10, min(12, intdiv($d['bond'], 3))) + $d['fx']['act'];
    } elseif ($w['lean'] === 'nerve') {
        $n += $d['nerve'];
    } elseif ($w['lean'] === 'charm') {
        $n += min(12, intdiv($d['standing'], 60));
    }
    $n += $card['when'] === 'door' || $id === 'fight' ? $d['fx']['door'] - MCC_CLUB_DOORS[$d['plan']['door']]['trouble'] : 0;
    $n += $card['when'] === 'critic' ? $d['fx']['critic'] : 0;
    $door = club_staff($d, 'door')['quirk'];
    $n += $card['when'] === 'raid' && $door === 'memory' ? 8 : 0;
    $n += $w['lean'] === 'door' ? ['fists' => 5, 'temper' => -3][$door] ?? 0 : 0;
    $n += $card['when'] === 'plot' && club_staff($d, 'host')['quirk'] === 'gossip' ? 10 : 0;
    return max(MCC_CLUB_ODDS[0], min(MCC_CLUB_ODDS[1], $n));
}

/** Play one card one way, and write down what came of it. */
function club_play(array &$n, array &$c, string $id, string $key): bool
{
    $d = &$n['d'];
    $card = club_cards()[$id];
    $w = $card['ways'][$key];
    $ok = random_int(1, 100) <= club_odds($d, $id, $key);
    $e = $w[$ok ? 'win' : 'lose'];
    $e['m'] = ($e['m'] ?? 0) - $w['cost'];
    foreach (['b', 'n', 'c', 'm', 's', 'h', 'o', 'f', 'g'] as $k) {
        $d['eff'][$k] = ($d['eff'][$k] ?? 0) + ($e[$k] ?? 0);
    }
    if (isset($e['l'])) {
        $who = $d['who'] !== '' && $card['when'] === 'plot' ? $d['who'] : ($c['staff'][in_array($w['lean'], ['door', 'bar', 'host'], true) ? $w['lean'] : ($id === 'bribe' ? 'door' : 'bar')] ?? '');
        if ($who !== '') {
            $c['loyal'][$who] = max(-10, min(60, ($c['loyal'][$who] ?? 0) + $e['l']));
        }
    }
    isset($e['cat']) && $c['cat'] = 1;
    foreach (['lead', 'echo', 'trust'] as $k) {
        isset($e[$k]) && $d['did'][] = [$k, $e[$k]];
    }
    $d['log'][] = [$id, $key, $ok, array_filter(array_intersect_key($e, ['b' => 1, 'm' => 1, 'n' => 1, 'c' => 1, 's' => 1, 'h' => 1]))];
    return $ok;
}

/** What people's ways come to, for whoever is hiring. */
const MCC_CLUB_QUIRKS = ['soft' => 'The room is a little warmer', 'memory' => 'Knows the law when it comes in', 'fists' => 'Better than the skill says when it is trouble', 'bribe' => 'A fifth of the door money goes missing', 'temper' => 'Worse than the skill says when it is trouble', 'heavy' => 'A warmer room, and a case more a night',
    'ears' => 'Hears of more deals in the back booth', 'artist' => 'A warmer room, and dearer drinks', 'till' => 'The bar comes up a little short', 'looks' => 'A warmer room', 'green' => '', 'names' => 'Better-known guests', 'steady' => 'Does better on the nights that you are away', 'gossip' => 'You hear more of what the rival is planning, and deal with it better', 'spy' => 'The rival tries more often'];

/** Fill in a card's words. The answer is HTML. */
function club_words(string $text, array $d): string
{
    $s = fn (string $post): string => club_staff($d, $post)['name'];
    $star = club_cast()['stars'][$d['star']] ?? ['name' => 'Somebody', 'trade' => '', 'line' => ''];
    $first = fn (string $name): string => str_starts_with($name, 'The ') || str_starts_with($name, 'Old ') ? $name : explode(' ', $name)[0];
    return strtr(e($text), array_map('e', ['{act}' => club_cast()['acts'][$d['act']]['name'] ?? 'Old Fitch', '{door}' => $first($s('door')), '{bar}' => $first($s('bar')), '{host}' => $first($s('host')), '{club}' => $d['club'], '{paper}' => courier_name(), '{city}' => $d['city'], '{drink}' => $d['drink'],
        '{star}' => $star['name'] . ', ' . $star['trade'], '{starline}' => $star['line'] === '' ? '' : (in_array($star['line'][0] . $star['line'][1], ['No'], true) || str_starts_with($star['line'], 'Undefeated') ? $star['line'] : explode(',', $star['name'])[0] . ' ' . lcfirst($star['line'])),
        '{who}' => $first(club_cast()['staff'][$d['who']]['name'] ?? 'Old Fitch')]));
}

/** The owner decides. Returns ['ok', 'text', 'label', 'done' => whether that was the last]. */
function club_decide(int $userid, int $step, string $key, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now) use ($step, $key): array|string {
        $n = club_tonight($c['userid'], date('Y-m-d', $now), true);
        if ($n === null || $n['state'] !== 'open') {
            return 'The night is over.';
        }
        if ($n['step'] !== $step) {
            return 'That has been dealt with.';
        }
        if ($n['next_at'] > $now) {
            return 'It is not late enough yet.';
        }
        $id = $n['d']['deck'][$step];
        $w = club_cards()[$id]['ways'][$key] ?? null;
        if ($w === null || $key === 'z') {
            return 'You will have to decide something.';
        }
        $n['d']['here'] = (int)$u['location'] === $c['city'];
        $ok = club_play($n, $c, $id, $key);
        $n['step']++;
        $n['next_at'] = $n['step'] === 2 ? $now + MCC_CLUB_WAIT : 0;
        club_save($c, ['loyal', 'cat']);
        $out = ['ok' => $ok, 'label' => club_words($w['label'], $n['d']), 'text' => club_words($w[$ok ? 'good' : 'bad'], $n['d']), 'done' => $n['step'] >= 3];
        if ($n['step'] >= 3) {
            $out['night'] = club_finish($u, $c, $n, $now);
        } else {
            club_night_save($n);
        }
        return $out;
    }, $now);
}

/** Go home, and let the host see to the rest of it. */
function club_leave(int $userid, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now): array|string {
        $n = club_tonight($c['userid'], date('Y-m-d', $now), true);
        if ($n === null || $n['state'] !== 'open') {
            return 'The night is over.';
        }
        $n['d']['left'] = 1;
        return ['night' => club_run($u, $c, $n, $now)];
    }, $now);
}

/** The host takes whatever is left of a night, on the owner's standing orders: 'careful' takes the best chance, 'bold' the best room. */
function club_run(array $u, array &$c, array $n, int $now): array
{
    $n['d']['here'] = false;
    for (; $n['step'] < 3; $n['step']++) {
        $id = $n['d']['deck'][$n['step']];
        $best = ['', -1000.0];
        foreach (club_cards()[$id]['ways'] as $key => $w) {
            $p = club_odds($n['d'], $id, $key) / 100;
            $v = $c['plan']['orders'] === 'bold' ? $p * ($w['win']['b'] ?? 0) + (1 - $p) * ($w['lose']['b'] ?? 0) + (isset($w['win']['lead']) ? 6 * $p : 0) : $p * 10 - $w['cost'];
            $best = $v > $best[1] ? [$key, $v] : $best;
        }
        // without the owner the host needs to be steady, or to have an office to be steady in
        $n['d']['nerve'] = -4 + $n['d']['fx']['away'] + (club_staff($c, 'host')['quirk'] === 'steady' ? 8 : 0);
        club_play($n, $c, $id, $best[0]);
        $n['d']['by'] = $c['staff']['host'] ?? 'fitch';
    }
    return club_finish($u, $c, $n, $now);
}

/** Count it all up. The rows are held. Returns the finished night. */
function club_finish(array $u, array &$c, array $n, int $now): array
{
    global $db;
    $d = &$n['d'];
    $uid = $c['userid'];
    $level = $d['level'];
    $eff = $d['eff'] + ['b' => 0, 'n' => 0, 'c' => 0, 'm' => 0, 's' => 0, 'h' => 0, 'o' => 0, 'f' => 0, 'g' => 0];
    $away = isset($d['by']) && $n['live'] === 0;
    $trouble = !isset($d['by']) || isset($d['left']);         // heat can start a chase, so only when the owner is the one asking
    $staff = ['door' => club_staff($d, 'door'), 'bar' => club_staff($d, 'bar'), 'host' => club_staff($d, 'host')];

    // whoever came by since the last night has cheered it up
    $cheer = min(MCC_CLUB_CHEER, (int)$db->value('SELECT COALESCE(SUM(`points`), 0) FROM `v4_club_guests` WHERE `club` = ? AND `used` = 0', [$uid], 0));
    if ($cheer > 0) {
        $db->exec('UPDATE `v4_club_guests` SET `used` = 1 WHERE `club` = ? AND `used` = 0', [$uid]);
        $d['parts'][] = ['People who came to be seen', $cheer];
    }
    $buzz = max(3, min(100, $d['start'] + $cheer + $eff['b']));
    $door = MCC_CLUB_DOORS[$d['plan']['door']];
    $guests = (int)round(min($d['cap'] * 1.1, $d['cap'] * club_fill_of($buzz) * $door['crowd'] / 100 * max(20, 100 + $eff['c']) / 100));

    // the drink: a case to so many people, off the shelf if it is there, fetched in a hurry if it is not
    $need = (int)ceil($guests / MCC_CLUB_GUESTS_A_CASE) + ($staff['bar']['quirk'] === 'heavy' ? 1 : 0);
    $own = 0;
    while ($d['plan']['pour'] === 'own' && $own < $need && $c['stock']['own']) {
        $take = min($need - $own, (int)$c['stock']['own'][0]['n']);
        $own += $take;
        $c['stock']['own'][0]['n'] -= $take;
        if ($c['stock']['own'][0]['n'] < 1) {
            array_shift($c['stock']['own']);
        }
    }
    $rail = min($need - $own, (int)$c['stock']['rail']);
    $c['stock']['rail'] -= $rail;
    $fetched = $need - $own - $rail;
    $lost = 0;
    for ($i = -$eff['s'] - ($eff['s'] < -1 ? $d['fx']['save'] : 0); $i > 0; $i--) {              // what the law, or a guest, went off with: the best first
        if ($c['stock']['own']) {
            if (--$c['stock']['own'][0]['n'] < 1) {
                array_shift($c['stock']['own']);
            }
        } elseif ($c['stock']['rail'] > 0) {
            $c['stock']['rail']--;
        } else {
            break;
        }
        $lost++;
    }
    $treats = 0;
    $spend = 100 + $d['spend'];
    if ($d['plan']['treat'] !== '') {
        $k = $d['plan']['treat'];
        $wants = max(1, intdiv($guests, MCC_CLUB_GUESTS_A_TREAT));
        $treats = min($wants, (int)($c['stock']['fine'][$k] ?? 0));
        $c['stock']['fine'][$k] = max(0, (int)($c['stock']['fine'][$k] ?? 0) - $treats);
        $c['stock']['fine'] = array_filter($c['stock']['fine']);
        $spend += intdiv(MCC_CLUB_TREATS[$k]['spend'] * $treats, $wants);
    }
    if ($own > 0) {
        $spend += (int)round(($d['grade'] - 40) * 0.6 * $own / $need);
    }
    $spend += ['artist' => 6, 'heavy' => 3, 'till' => -7][$staff['bar']['quirk']] ?? 0;
    $each = ($staff['door']['quirk'] === 'bribe' ? 0.8 : 1) * MCC_CLUB_PRICES[$d['plan']['price']]['ticket'];
    $of = MCC_CLUB_TIERS[$d['tier']]['spend'] / 100 * ($away ? 0.85 : 1);
    $tickets = club_money($level, $guests * $each * $of / 100);
    $bar = club_money($level, $guests * MCC_CLUB_BAR * $spend / 100 * $door['spend'] / 100 * $of / 100);
    $hurry = club_money($level, $fetched * MCC_CLUB_CASE * 4 / 3);
    $extra = ($eff['m'] < 0 ? -1 : 1) * club_money($level, abs($eff['m']));
    $paid = club_money($level, $d['fee'] + $d['wages'] + $d['rent']);
    $in = max(0, $tickets + $bar + $extra - $hurry);         // a night cannot take more out of the till than it put in
    $c['till'] += $in;

    // the name
    $gain = (int)round(($buzz - 45) / 5);
    $gain = $gain > 0 ? (int)ceil($gain * (1 - $c['standing'] / 1150) * ($away ? 0.5 : 1)) : max(-6, $gain);
    $was = $c['standing'];
    $c['standing'] = max(0, min(1000, $c['standing'] + $gain + $eff['n']));

    // the act, the staff, and what comes round again
    $fame = $d['act'] === '' ? 0 : club_act_played($d['act'], $uid, $n['day'], (int)round(($buzz - 38) / 2.4) + $eff['f'], max(-6, min(8, ($buzz >= 55 ? 2 : ($buzz < 35 ? -2 : 0)) + $eff['o'])), $c['city'], $now);
    foreach ($c['staff'] as $post => $who) {
        $c['loyal'][$who] = min(60, ($c['loyal'][$who] ?? 0) + 1);
        if ($c['loyal'][$who] <= -6) {
            unset($c['staff'][$post]);
            $d['did'][] = ['quit', $who];
        }
    }
    $c['recent'] = ['themes' => array_slice([$d['plan']['theme'], ...$c['recent']['themes'] ?? []], 0, 6), 'acts' => array_slice([$d['act'], ...$c['recent']['acts'] ?? []], 0, 6), 'cards' => array_slice([...$d['deck'], ...$c['recent']['cards'] ?? []], 0, 21)];
    foreach ($d['did'] as $i => [$what, $v]) {
        if ($what === 'echo') {
            $c['echoes'][] = [$v, date('Y-m-d', (int)strtotime($n['day'] . ' +' . random_int(3, 7) . ' days'))];
        } elseif ($what === 'lead') {
            $d['did'][$i][2] = club_lead_words($v, $level);
            club_lead_give($uid, $v, $d['did'][$i][2], $now);
        } elseif ($what === 'trust') {
            club_later(fn () => phone_knows($uid, $v) ? phone_trust($uid, $v, 1) : null);
        }
    }
    foreach ($d['log'] as [$id, , $ok]) {
        if (club_cards()[$id]['when'] === 'critic') {
            $c['critic_at'] = $now;
            $c['review'] = club_review($d, $buzz, $ok);
        }
    }

    // across town
    $week = turf_week((int)strtotime($n['day'] . ' 12:00'));
    $w = $db->row('SELECT `best` FROM `v4_club_weeks` WHERE `userid` = ? AND `week` = ?', [$uid, $week]);
    $best = array_filter(array_map('intval', explode(',', $w['best'] ?? '')));
    $best[] = $buzz;
    rsort($best);
    $best = array_slice($best, 0, 5);
    $db->run('INSERT INTO `v4_club_weeks` (`userid`, `week`, `city`, `best`, `points`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `city` = VALUES(`city`), `best` = VALUES(`best`), `points` = VALUES(`points`)', [$uid, $week, $c['city'], implode(',', $best), array_sum($best)]);
    $c['grudge'] = max(0, min(100, $c['grudge'] + $eff['g'] + ($buzz >= 60 ? 3 : 1)));
    if (!$c['plot'] && $c['nights'] >= 3 && random_int(1, 100) <= 9 + intdiv($c['grudge'], 4) + ($staff['host']['quirk'] === 'spy' ? 8 : 0)) {
        $id = club_draw('plot', [$c['staff'] ? 'staffed' : '', $c['standing'] >= 220 ? 'star2' : ''], [$c['recent']['plot'] ?? '']);
        $c['plot'] = ['id' => $id, 'due' => date('Y-m-d', (int)strtotime($n['day'] . ' +' . MCC_CLUB_PLOT_DAYS . ' days')), 'way' => '', 'who' => $c['staff'] ? $c['staff'][array_rand($c['staff'])] : ''];
        $c['recent']['plot'] = $id;
    }
    $heat = $eff['h'];
    if ($heat > 0 && $trouble) {
        club_later(fn () => heat_add($uid, $heat, 'let things get out of hand at your own club'));
    } elseif ($heat < 0) {
        club_later(fn () => heat_cool($uid, -$heat));
    }
    $c['nights']++;
    $c['best'] = max($c['best'], $buzz);
    $c['day'] = $n['day'];
    club_save($c, ['till', 'standing', 'stock', 'loyal', 'staff', 'recent', 'echoes', 'plot', 'grudge', 'critic_at', 'review', 'nights', 'best', 'day', 'cat']);
    if ($buzz >= 90 && $was + 40 > MCC_CLUB_CRITIC[0]) {
        club_later(fn () => wire_post('money', $uid, "had them dancing in the street outside {$c['name']}", $c['city']));
    }
    club_later(fn () => progress_add($uid, 'club_nights'));
    if ($c['nights'] % 20 === 0) {
        $db->exec('DELETE FROM `v4_club_nights` WHERE `userid` = ? AND `day` < ?', [$uid, date('Y-m-d', $now - MCC_CLUB_KEEP * 86400)]);
    }
    $d['sum'] = ['tickets' => $tickets, 'bar' => $bar, 'extra' => $extra, 'hurry' => $hurry, 'paid' => $paid, 'in' => $in, 'standing' => $c['standing'] - $was, 'fame' => $fame, 'cases' => $need, 'own' => $own, 'lost' => $lost, 'treats' => $treats, 'heat' => $trouble ? $heat : min(0, $heat)];
    $d['tale'] = club_tale($d, $buzz, $guests);
    $n['state'] = 'done';
    $n['step'] = 3;
    [$n['buzz'], $n['guests'], $n['net']] = [$buzz, $guests, $in - $paid];
    club_night_save($n);
    return $n;
}

/** An act has played: its fame, and what it thinks of the owner. Returns the fame gained. When it has become somebody, the city hears, and so does whoever did most for it. */
function club_act_played(string $act, int $userid, string $day, int $gain, int $bond, int $city, int $now): int
{
    global $db;
    $cast = club_cast()['acts'][$act];
    $week = turf_week((int)strtotime($day . ' 12:00'));
    $db->exec('INSERT INTO `v4_acts` (`act`, `fame`, `was`, `week`, `stage`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `act` = `act`', [$act, $cast['base'], $cast['base'], $week, club_stage($cast['base'])]);
    $r = $db->row('SELECT * FROM `v4_acts` WHERE `act` = ? FOR UPDATE', [$act]);
    $fame = (int)$r['fame'];
    $today = $r['day'] === $day ? (int)$r['today'] : 0;
    $gain = $gain > 0 ? min($gain, MCC_CLUB_FAME_A_DAY - $today) : max(-8, $gain);
    $new = max(intdiv($cast['base'], 2), min(1000, $fame + $gain));
    $set = ['fame' => $new, 'was' => $r['week'] === $week ? (int)$r['was'] : $fame, 'week' => $week, 'day' => $day, 'today' => $today + max(0, $gain)];
    $db->run('INSERT INTO `v4_club_acts` (`userid`, `act`, `nights`, `bond`, `gave`, `last`) VALUES (?, ?, 1, ?, ?, ?) ON DUPLICATE KEY UPDATE `nights` = `nights` + 1, `bond` = GREATEST(-30, LEAST(60, `bond` + VALUES(`bond`))), `gave` = `gave` + VALUES(`gave`), `last` = VALUES(`last`)',
        [$userid, $act, $bond, max(0, $new - $fame), $day]);
    $stage = club_stage($new);
    if ($stage >= 2 && $stage > (int)$r['stage']) {
        $maker = (int)$db->value('SELECT `userid` FROM `v4_club_acts` WHERE `act` = ? ORDER BY `gave` DESC, `userid` LIMIT 1', [$act], $userid);
        $set['stage'] = $stage;
        $set['made_by'] = $maker;
        if ($stage >= 3) {
            $set['away_until'] = (int)strtotime($day) + (1 + MCC_CLUB_TOUR[$stage - 3]) * 86400;
        }
        if ($stage === 4) {
            // out of reach. When they are back they start again from where they began, and somebody else may be the making of them
            $set = ['fame' => $cast['base'], 'was' => $cast['base'], 'stage' => club_stage($cast['base']), 'rounds' => (int)$r['rounds'] + 1] + $set;
            $db->exec('UPDATE `v4_club_acts` SET `gave` = 0 WHERE `act` = ?', [$act]);
        }
        club_later(fn () => club_act_made($cast['name'], $stage, $maker, $city));
    }
    $db->exec('UPDATE `v4_acts` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `act` = ?', [...array_values($set), $act]);
    return $new - $fame;
}

/** What comes to the owner who was the making of an act: thanks, and from a star something in the envelope. In tenths of a unit, and gold. */
const MCC_CLUB_THANKS = [2 => [0, 0], 3 => [50, 1], 4 => [100, 3]];

function club_act_made(string $name, int $stage, int $maker, int $city): void
{
    global $db;
    wire_post('event', 0, "{$name}: " . [2 => 'on the wireless, twice this week', 3 => 'a star, says everybody who used to walk past', 4 => 'gone to be a household name in other people\'s households'][$stage], $city);
    $level = $db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$maker]);
    if ($level === null) {
        return;
    }
    [$tenths, $crystals] = MCC_CLUB_THANKS[$stage];
    $money = club_money((int)$level, $tenths);
    $db->transaction(function () use ($maker, $money, $crystals): void {
        $money > 0 && wallet_give($maker, 'money', $money);
        $crystals > 0 && wallet_give($maker, 'crystals', $crystals);
    });
    event_add($maker, e($name) . [2 => ' is on the wireless. They said where they were heard first. It was your place.', 3 => ' is a star, and is off on tour. A letter came, with ' . money_formatter($money) . ' and a gold piece in it: you were the making of them, it says.',
        4 => ' has become a household name, and will not be back for a while. They sent ' . money_formatter($money) . ', three gold pieces, and a photograph signed to somebody else.'][$stage] . " <a href='club.php?p=acts'>The acts</a>");
}

/** What a tip says. */
function club_lead_words(string $kind, int $level): string
{
    $jobs = array_values(array_filter(MCC_HEIST_JOBS, fn (array $j): bool => $j['level'] <= max(1, $level)));
    $job = $jobs[count($jobs) - 1 - random_int(0, min(1, count($jobs) - 1))]['name'];
    $say = [
        'heist' => ["{$job}: one of the guards is courting, and it is going well.", "{$job}: the alarm has been sent away to be mended.", "{$job}: they have changed the lock, and the old key still turns it.", "{$job}: the night man takes something for his chest, and it takes him.", "{$job}: the drawing was on a tablecloth, and you have the tablecloth."],
        'crime' => ['The beat constable has new boots, and they hurt. He is not going past the corner.', 'The caretaker is at a christening. The christening is going to be a long one.', 'There is a window on the landing that has been painted shut on the wrong side.', 'They leave the key with the neighbour, and the neighbour leaves it under the cat.', 'The watchman has been told to look out for somebody tall.', 'Three streets have their lamps out, and the man who mends them owes you a drink.'],
        'mug' => ['A list of who has a false lining, and on which side.', 'Who keeps it in the hat.', 'Which of them cross the square alone, and at what time.', 'Who was paid in cash on Friday and does not trust a bank.'],
    ][$kind];
    return $say[random_int(0, count($say) - 1)];
}

/** What Corvin Thripp wrote. */
function club_review(array $d, int $buzz, bool $ok): string
{
    $r = fn (array $of): string => $of[random_int(0, count($of) - 1)];
    $act = club_cast()['acts'][$d['act']] ?? null;
    $head = $ok ? $r(['One is obliged to report a good evening.', 'I went to ' . $d['club'] . ' in a poor temper, and mislaid it there.', 'There are eleven clubs in this city. There may be one.', 'I had meant to leave at ten.'])
        : $r(['The coat hooks are excellent.', 'I am told that ' . $d['club'] . ' is a nightclub.', 'It was over, in the end.', 'The best table is the one nearest the street, and I recommend the street.']);
    $mid = $act === null ? $r($ok ? ['There was no band. There was a gramophone, and it was better behaved than most bands.', 'Nobody was engaged to sing, and so everybody did.'] : ['There was no band. One could hear that there was no band.', 'The gramophone did what it could.'])
        : $act['name'] . $r($ok ? [' did something in the second half that I shall not describe, since I should like to be believed.', ' was heard in silence, which is not a thing that this city gives away.', ' will be too dear for the place in a year. Go now.'] : [' did what was asked, and one wishes that somebody had not asked.', ' appeared to be thinking about supper. So was I.', ' deserved better. We all did.']);
    $end = $buzz >= 65 ? $r(['The room was full, and knew why.', 'I counted four people of note, all pretending not to count me.', 'Somebody had thought about the lamps.']) : ($buzz >= 40 ? $r(['The room was half full. I am in a mood to call it that.', 'The chairs are a disgrace.', 'The gin has a past.']) : $r(['There were a few of us. We nodded to each other, as people do in lifts.', 'A waiter wept. It was not at the music.']));
    return "{$head} {$mid} {$end} Corvin Thripp.";
}

/** How the night is remembered: ['title', 'lines' => [...]], in plain text. */
function club_tale(array $d, int $buzz, int $guests): array
{
    $r = fn (array $of): string => $of[random_int(0, count($of) - 1)];
    $title = $r(match (true) {
        $buzz >= 88 => ['They will lie about having been there', 'The night that the others will be measured by', 'They had to be asked to leave, in daylight'],
        $buzz >= 70 => ['A very good night', 'Not a chair to be had', 'They went home singing', 'The street is full of one glove each'],
        $buzz >= 52 => ['A good enough night', 'The floor was sticky by eleven', 'They will come back', 'It paid for itself, and bought you a drink'],
        $buzz >= 34 => ['A night', 'It got better after you stopped looking', 'Room to swing the cat', 'Polite, on the whole'],
        default => ['You could hear the ice', 'The staff danced with each other', 'Nobody asked for the bill to be split. There was nobody to split it with', 'Better not to speak of it'],
    });
    $theme = [
        '' => ['There was no theme, and nobody asked for one.', 'It was just the doors and the bar, as it was in the beginning.'], 'black' => ['White fronts and scarlet heels, and a good deal of both on the stairs.', 'By one o\'clock the ties were round the lamps, and nobody could say how.'],
        'payday' => ['They came straight from the gate with the packets still sealed.', 'Everybody bought for everybody. It is a kind of arithmetic.'], 'harbour' => ['Somebody brought a parrot. Somebody else took it home.', 'It smelt of tar and oranges, and the floor rolled a little.'],
        'candles' => ['Ninety candles, and not one straight answer in the room.', 'Every one of them looked like a painting of somebody else.'], 'rain' => ['The coats dripped, the stove ticked, and nobody was in a hurry to be dry.', 'There was soup in cups. People held them with both hands.'],
        'wake' => ['The deceased was spoken well of, and joined in.', 'Black armbands on the glasses, and a very lively grief.'], 'masks' => ['Two foxes left with one coat between them.', 'A husband flirted with his wife all night. Neither has said anything yet.'],
        'amateur' => ['Nineteen of them got up. Four of them got down again unaided.', 'A dentist did a tango. It could not have been prevented.'], 'wrong' => ['A duke swept up. He missed the corners.', 'Nobody knew who to be rude to. It was very restful.'],
    ][$d['plan']['theme']];
    $a = club_cast()['acts'][$d['act']] ?? null;
    $good = $buzz >= 52;
    $act = $a === null ? ($good ? ['The gramophone was wound eleven times, and thanked.'] : ['The gramophone got through the evening, which is more than some did.']) : [
        'nervous' => $good ? ['{act} sang the last one with their eyes open.', '{act} has asked if it is always like that. You said yes.'] : ['{act} finished every song a little sooner than the song did.'],
        'proud' => $good ? ['{act} bowed, once, to you.', '{act} has said that it was adequate. You could frame it.'] : ['{act} has asked for the name of whoever chose the audience.'],
        'wild' => $good ? ['{act} finished the set from the top of the bar. The bar will be stiff in the morning.', 'They have found one of {act}\'s shoes. It was in the lamp.'] : ['{act} did their best to start something. Nobody would lend them a match.'],
        'sweet' => $good ? ['{act} learned the names of the front row and put them in the last song.', '{act} thanked the bar, the door, the lamps and the cat.'] : ['{act} said that it was a lovely crowd, both of them.'],
        'sharp' => $good ? ['{act} counted the house, and said a number, and was right.', '{act} has been seen to smile, and has not said what it will cost.'] : ['{act} counted the house. It did not take long.'],
        'gloomy' => $good ? ['{act} made a bookmaker cry. It was the high point of a good many lives.', 'After {act}\'s last number nobody clapped for a full five seconds. That is the best noise there is.'] : ['{act} said that it had gone as expected.'],
    ][$a['temper']];
    $lines = ["{$guests} came. " . $r($theme), $r($act)];
    if (isset($d['by'])) {
        $lines[] = $d['by'] === 'fitch' ? 'Old Fitch ran it. He has left you a list of what is not his fault.' : $r(['{host} ran it, and has left the keys and a note on your desk.', '{host} ran it, and says that nothing happened. There is a bill for a window.']);
    }
    foreach ($d['did'] as $did) {
        if ($did[0] === 'quit') {
            $lines[] = club_cast()['staff'][$did[1]]['name'] . ' has handed you an apron and will not be in again.';
        }
    }
    return ['title' => $title, 'lines' => array_map(fn (string $t): string => html_entity_decode(club_words($t, $d), ENT_QUOTES, 'ISO-8859-1'), $lines)];
}

/** Open the doors now. */
function club_doors(int $userid, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now): array|string {
        $day = date('Y-m-d', $now);
        if ($c['dark']) {
            return 'The lamps are off. Put them on first.';
        }
        if (club_tonight($c['userid'], $day) !== null) {
            return 'The doors have been open once today. Tomorrow is another night.';
        }
        $n = club_start($u, $c, $day, true, $now);
        return is_array($n) ? ['night' => $n] : $n;
    }, $now);
}

/**
 * Bring a club up to today: a night that was left open is finished, the nights that nobody opened are run by the host
 * (the last few of them), and a week that has ended is added up. One look at the club when there is nothing to do.
 * Safe to call from anywhere, for anybody's club. Returns the nights that were run.
 */
function club_settle(int $userid, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $today = date('Y-m-d', $now);
    $yesterday = date('Y-m-d', (int)strtotime($today . ' -1 day'));
    $week = turf_week($now);
    $c = $db->row('SELECT `day`, `week_done` FROM `v4_clubs` WHERE `userid` = ?', [$userid]);
    if ($c === null || ($c['day'] >= $yesterday && $c['week_done'] === $week)) {
        return [];
    }
    $ran = [];
    $prize = [];
    $db->transaction(function () use ($db, $userid, $now, $today, $yesterday, $week, &$ran, &$prize): void {
        $u = club_owner($userid);
        $c = club_of($userid, true);
        if ($u === null || $c === null) {
            return;
        }
        $from = max(date('Y-m-d', (int)strtotime($c['day'] . ' +1 day')), date('Y-m-d', (int)strtotime($today . ' -' . MCC_CLUB_AWAY . ' days')));
        for ($day = $from; $day <= $yesterday; $day = date('Y-m-d', (int)strtotime($day . ' +1 day'))) {
            $n = club_tonight($userid, $day, true);
            if ($n === null && !$c['dark']) {
                $n = club_start($u, $c, $day, false, $now);
            }
            if (is_array($n) && $n['state'] === 'open') {
                $ran[] = club_run($u, $c, $n, $now);
            }
        }
        if ($c['day'] < $yesterday) {
            $c['day'] = $yesterday;
        }
        if ($c['week_done'] !== $week) {
            $prize = club_week_over($c, $week, $now);
            $c['week_done'] = $week;
        }
        club_save($c, ['day', 'week_done', 'plaques']);
        if ($ran) {
            $in = array_sum(array_map(fn (array $n): int => $n['d']['sum']['in'], $ran));
            event_add($userid, e($c['name']) . ' had ' . (count($ran) === 1 ? 'a night' : count($ran) . ' nights') . ' without you. The till is ' . money_formatter($in) . " fuller. <a href='club.php?p=book'>What happened</a>");
        }
    });
    club_after(true);
    return $ran;
}

/** Add up the weeks that are over: where the club came on its city's chart, and what that is worth. The club is held. */
function club_week_over(array &$c, string $week, int $now): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `week`, `city`, `points` FROM `v4_club_weeks` WHERE `userid` = ? AND `settled` = 0 AND `week` < ? ORDER BY `week`', [$c['userid'], $week]) as $w) {
        $chart = club_chart((int)$w['city'], $w['week'], $now);
        $at = array_search($c['userid'], array_column($chart, 'userid'), true);
        $place = $at === false ? count($chart) + 1 : $at + 1;           // the chart stops after a dozen players
        $rival = 1 + (int)array_search(MCC_CLUB_RIVAL['name'], array_column($chart, 'name'), true);
        if ($db->exec('UPDATE `v4_club_weeks` SET `settled` = 1, `place` = ? WHERE `userid` = ? AND `week` = ? AND `settled` = 0', [min(255, $place), $c['userid'], $w['week']]) !== 1) {
            continue;
        }
        $crystals = $place === 1 ? MCC_CLUB_PRIZE['first'] : ($place < $rival ? MCC_CLUB_PRIZE['rival'] : 0);
        if ($place === 1) {
            $c['plaques']++;
            wire_post('money', $c['userid'], "owns the first club in the city this week, {$c['name']}", (int)$w['city']);
        }
        if ($crystals > 0) {
            wallet_give($c['userid'], 'crystals', $crystals);
            event_add($c['userid'], e($c['name']) . ($place === 1 ? ' was the first club in ' : ' finished above ' . MCC_CLUB_RIVAL['name'] . ' in ') . e(city_name((int)$w['city'])) . ' last week: ' . $crystals . ' gold' . ($place === 1 ? ', and a plaque by the door' : '') . ". <a href='club.php?p=chart'>The chart</a>");
        }
        $out[] = $place;
    }
    return $out;
}

const MCC_CLUB_PRIZE = ['first' => 3, 'rival' => 1];       // gold, for a week

/** Decide what to do about what the rival is planning. It is found out on the night. */
function club_answer(int $userid, string $way, ?int $now = null): array|string
{
    return club_do($userid, function (array $u, array $c, int $now) use ($way): array|string {
        $w = $c['plot'] ? club_cards()[$c['plot']['id']]['ways'][$way] ?? null : null;
        if ($w === null || $way === 'z') {
            return 'There is nothing to answer.';
        }
        if ($c['plot']['way'] !== '') {
            return 'It is in hand already.';
        }
        $c['plot']['way'] = $way;
        club_save($c, ['plot']);
        return ['label' => club_words($w['label'], ['act' => $c['act'], 'staff' => $c['staff'], 'who' => $c['plot']['who'], 'star' => '', 'club' => $c['name'], 'city' => city_name($c['city']), 'drink' => 'house gin'])];
    }, $now);
}
