<?php
declare(strict_types=1);

/**
 * LMCodes: a name in each city, and what it opens. The figures are kept by engine/mods/Among.php (among_did, among_name_of, among_deeds_of); here is what residents say about it,
 * the page's part of it (known.php), and the doors: a table kept, a tip, a job, a warning (v4_among_doors). The words are in engine/among/name.php.
 *
 * WHAT IS SAID. The same two people say the same thing all day (among_name_dice). On a profile it is about one day in MCC_NAME_SAYS, and never by a stranger to the name or by somebody the player
 * has hurt, who has something of their own to say. Only the player themself is ever told what they did.
 *
 * THE DOORS open when the player's time comes round (among_on_turn), one at a time: one that stands open in a city, MCC_NAME_DOORS in all, and none of a kind that opened in the last MCC_NAME_REST.
 * Everything in one is TRUE when it opens and is read again whenever it is shown (among_name_true): a place that has gone, a robbery that is over and an enemy who has thought better of it shut
 * it by themselves. No door has money in it. A table gives MCC_NAME_WILL will at most, once a day for one pair of hands. A tip is something anybody could have read (firms.php, trade.php, follow.php). A job is a post
 * that firms.php offers to anybody, at the same wage and under the same rules (firm_ask, resident_firm_answer): what a good name saves is the wait. A warning says only what is so: v4_resident_bonds.revenge.
 * No tip is about a player.
 */
const MCC_NAME_SAYS = 3;                        // on one day in so many a resident brings it up on their profile
const MCC_NAME_DOORS = 3;
const MCC_NAME_REST = 20 * 3600;                // between two doors of a kind...
const MCC_NAME_REST_JOB = 7 * 86400;            // ...and two offers of a job
const MCC_NAME_STANDS = ['table' => 20 * 3600, 'tip' => 20 * 3600, 'job' => 3 * 86400, 'warning' => 3 * 86400];
const MCC_NAME_FROM = ['table' => 150, 'tip' => 150, 'job' => 350];       // what trust it takes; for a table fear will do
const MCC_NAME_WILL = 30;
const MCC_NAME_QUIET = 14 * 86400;              // nothing new for so long, and the page says that they are forgetting
/** Where a chair is kept, the best first. */
const MCC_NAME_ROOMS = ['club', 'casino', 'brewery', 'cart'];

function among_name_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/among/name.php';
}

/** A number that is the same all day for the same two people. $more: for something else between them. */
function among_name_dice(int $resident, int $player, string $more = ''): int
{
    return (int)hexdec(substr(hash('sha256', "name/{$more}/" . date('Y-m-d') . "/{$resident}/{$player}"), 0, 7));
}

/** A line with its names in it, plain. */
function among_name_fill(string $line, array $with): string
{
    $line = strtr($line, array_combine(array_map(fn (string $k): string => '{' . $k . '}', array_keys($with)), array_map(strval(...), array_values($with))));
    return ucfirst($line);
}

/** What a deed is known for: whether it speaks for this lean. */
function among_name_suits(string $deed, string $lean): bool
{
    [$trust, $fear] = MCC_AMONG_DEEDS[$deed] ?? [0, 0];
    return match ($lean) { 'trust' => $trust > 0 && $trust >= $fear, 'fear' => $fear > 1 && $fear > $trust, 'both' => max($trust, $fear) > 1, default => false };
}

/** Which of these deeds somebody brings up today, or '': the latest four that go with how the name leans, by turns. $deeds: the latest first. */
function among_name_deed(array $deeds, string $lean, int $dice): string
{
    $fit = array_values(array_filter($deeds, fn (string $d): bool => among_name_suits($d, $lean)));
    return $fit[$dice % max(1, min(4, count($fit)))] ?? '';
}

/**
 * What somebody says to the player's face, plain, or '' to a stranger. $n: among_name_read(). $deed: something they did here, or ''. $dice: among_name_dice(). One in three is by temper, from `known` up, and
 * with a deed that fits every other one is about that.
 */
function among_name_line(array $n, string $temper, string $you, string $city, string $deed, int $dice): string
{
    if ($n['band'] < 1) {
        return '';
    }
    $w = among_name_words();
    $lines = $w['says'][$n['lean']][$n['key']];
    if ($deed !== '' && isset($w['deeds'][$deed]) && among_name_suits($deed, $n['lean']) && $dice % 2 === 0) {
        $lines = $w['deed'][$n['lean']];
    } elseif ($n['band'] >= 2 && $dice % 3 === 1 && isset($w['temper'][$n['lean']][$temper])) {
        $lines = $w['temper'][$n['lean']][$temper];
    }
    return among_name_fill($lines[intdiv($dice, 6) % count($lines)], ['did' => $w['deeds'][$deed][1] ?? '', 'you' => $you, 'city' => $city]);
}

/** What a resident says to a player today: $line as it was, or something about what they have done here. The same all day for the same two. $line and what comes back are HTML. $r: the resident's row, $view: among_view(). No query. */
function among_name_say(array $r, array $view, array $me, string $line): string
{
    $n = $view['name'];
    $dice = among_name_dice((int)($r['userid'] ?? 0), (int)$me['userid']);
    if ($n['band'] < 1 || $dice % MCC_NAME_SAYS !== 0 || (int)($r['b_standing'] ?? 0) <= -2 || (int)($r['b_revenge'] ?? 0) > 0) {
        return $line;
    }
    $said = among_name_line($n, (string)($r['temper'] ?? ''), (string)$me['username'], 'this town', among_name_deed($view['deeds'], $n['lean'], intdiv($dice, 97)), intdiv($dice, MCC_NAME_SAYS));
    return $said !== '' ? e($said) : $line;
}

/** On a resident's profile: how the player stands in this one's city, for whoever has a name there, and the door this one has opened, where the row says so (`a_door`: its kind). No query. */
function among_name_panel(array $r, array $view, array $me): string
{
    $n = $view['name'];
    if ($n['band'] < 1) {
        return '';
    }
    $home = (int)$r['home'];
    [$is] = among_name_words()['bands'][$n['key']][$n['lean']];
    $door = (string)($r['a_door'] ?? '');
    $opens = isset(among_name_words()['doors'][$door]) ? "<p><a class='btn' href='known.php?city={$home}'>" . ['table' => 'They keep a table for you', 'tip' => 'They have a tip for you', 'job' => 'They have spoken for you at work', 'warning' => 'They have a warning for you'][$door] . '</a></p>' : '';
    return $opens . "<p class='quiet'>What they call you where they live: <a href='known.php?city={$home}'>" . e(lcfirst($is)) . '</a>.</p>';
}

/** One question, for a page that has a resident to spare: somebody who is up and about in this city and has heard of the player, and what they say: ['id', 'name', 'says'] plain, or null. $firm: only somebody who works there. */
function among_name_heard(int $player, int $city, string $you, string $more = '', int $firm = 0): ?array
{
    global $db;
    $dice = among_name_dice($city, $player, $more);
    $ask = fn (int $far): string => "(SELECT {$far} AS `far`, `r`.`lot`," . ' `r`.`userid`, `r`.`temper`, `r`.`starts`, `u`.`username`, `n`.`trust`, `n`.`fear`, `n`.`at`,
            (SELECT GROUP_CONCAT(`d`.`deed` ORDER BY `d`.`at` DESC) FROM `v4_among_deeds` AS `d` WHERE `d`.`userid` = `n`.`userid` AND `d`.`city` = `n`.`city`) AS `deeds`
        FROM `v4_among_name` AS `n` ' . ($firm > 0 ? 'INNER JOIN `v4_firm_staff` AS `s` ON `s`.`firm` = ? INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `s`.`userid` AND `r`.`state` = 1'
            : 'INNER JOIN `v4_residents` AS `r` ON `r`.`home` = `n`.`city` AND `r`.`lot` >= ? AND `r`.`state` = 1') . '
        INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`jail` = 0 AND `u`.`hospital` = 0 AND `u`.`location` = `n`.`city`
        WHERE `n`.`userid` = ? AND `n`.`city` = ? AND NOT EXISTS (SELECT 1 FROM `v4_resident_bonds` AS `b` WHERE `b`.`resident` = `r`.`userid` AND `b`.`userid` = `n`.`userid` AND `b`.`standing` <= -2)
        ORDER BY `r`.`lot` LIMIT 12)';
    $from = $firm > 0 ? 0 : $dice % intdiv(MCC_AMONG_LOTS, 2);
    // from there on, and from the first door in the same question: in a small town nobody may live that far along
    $rows = $from > 0 ? $db->all($ask(1) . ' UNION ALL ' . $ask(0) . ' ORDER BY `far` DESC, `lot`', [$from, $player, $city, 0, $player, $city]) : $db->all($ask(0), [$firm, $player, $city]);
    $rows = array_values(array_filter($rows, fn (array $r): bool => $r['far'] === $rows[0]['far']));
    if (!$rows) {
        return null;
    }
    $n = among_name_read((float)$rows[0]['trust'], (float)$rows[0]['fear'], (int)$rows[0]['at']);
    if ($n['band'] < 1) {
        return null;
    }
    $up = array_values(array_filter($rows, fn (array $r): bool => resident_awake((int)$r['starts']))) ?: ($firm > 0 ? [] : $rows);
    if (!$up) {
        return null;
    }
    $r = $up[$dice % count($up)];
    $w = among_name_words();
    if ($firm > 0) {
        $says = among_name_fill($w['work'][$n['lean']][$dice % count($w['work'][$n['lean']])], ['you' => $you]);
    } else {
        $says = among_name_line($n, (string)$r['temper'], $you, text_from_html(city_name($city)), among_name_deed(explode(',', (string)$r['deeds']), $n['lean'], $dice), intdiv($dice, 12));
    }
    return ['id' => (int)$r['userid'], 'name' => (string)$r['username'], 'says' => $says];
}

/** For streets.php, when nothing is happening: once in a while somebody in this district says it as the player goes by. '' on most days, and to a stranger. No query then but on the third day, and one at most. */
function among_name_street(int $player, int $city, string $at, string $you): string
{
    $dice = among_name_dice($city, $player, "street/{$at}");
    $h = $dice % MCC_NAME_SAYS === 0 ? among_name_heard($player, $city, $you, "street/{$at}") : null;
    if ($h === null) {
        return '';
    }
    $where = among_name_words()['street'];
    return "<p class='who-is-here'>" . str_replace('{who}', "<a href='viewuser.php?u={$h['id']}'>" . e($h['name']) . '</a>', e($where[intdiv($dice, 3) % count($where)])) . ' &quot;' . e($h['says']) . '&quot;</p>';
}

/** For firms.php, at the player's own post: what somebody they work with says of it. '' when nobody who works there is a resident, is up, or has heard of them. One query. */
function among_name_work(int $player, int $firm, int $city, string $you): string
{
    $h = among_name_heard($player, $city, $you, 'work', $firm);
    return $h === null ? '' : "<p class='quiet'><a href='viewuser.php?u={$h['id']}'>" . e($h['name']) . '</a>, who works here too: &quot;' . e($h['says']) . '&quot;</p>';
}

/* ---- the doors ---- */

/** The doors that stand open for a player, with all that is needed to tell whether they are still true. The latest first. One query. */
function among_name_open(int $player, int $now, int $only = 0): array
{
    global $db;
    $all = $db->all("SELECT `d`.*, `u`.`username`, `u`.`jail`, `u`.`hospital`, `r`.`state` AS `here`, `f`.`name` AS `firm`, `f`.`kind` AS `trade`, `f`.`state` AS `firm_state`, `f`.`hiring`, `j`.`kind` AS `job_kind`, `j`.`name` AS `job_name`, `j`.`gang_name`, `j`.`due`, `j`.`state` AS `job_state`,
            `v`.`username` AS `foe`, `v`.`level` AS `foe_level`, `vr`.`home` AS `foe_home`, `vr`.`state` AS `foe_here`, `b`.`revenge`, (SELECT `s`.`firm` FROM `v4_firm_staff` AS `s` WHERE `s`.`userid` = `d`.`userid`) AS `post_at`
        FROM `v4_among_doors` AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`resident` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `d`.`resident`
        LEFT JOIN `v4_firms` AS `f` ON `f`.`id` = `d`.`ref` AND (`d`.`kind` IN ('table', 'job') OR (`d`.`kind` = 'tip' AND `d`.`facts` LIKE '%\"what\":\"post\"%'))
        LEFT JOIN `v4_big_jobs` AS `j` ON `j`.`id` = `d`.`ref` AND `d`.`kind` = 'tip' AND `d`.`facts` LIKE '%\"what\":\"rob\"%'
        LEFT JOIN `users` AS `v` ON `v`.`userid` = `d`.`ref` AND `d`.`kind` = 'warning' LEFT JOIN `v4_residents` AS `vr` ON `vr`.`userid` = `v`.`userid` LEFT JOIN `v4_resident_bonds` AS `b` ON `b`.`resident` = `v`.`userid` AND `b`.`userid` = `d`.`userid`
        WHERE `d`.`userid` = ? AND `d`.`state` = 'open' AND `d`.`ends` > ?" . ($only > 0 ? ' AND `d`.`id` = ?' : '') . ' ORDER BY `d`.`id` DESC LIMIT ' . (MCC_NAME_DOORS + 2), $only > 0 ? [$player, $now, $only] : [$player, $now]);
    foreach ($all as &$d) {
        $d['facts'] = living_unpack((string)$d['facts']) ?: [];
        foreach (['id', 'userid', 'city', 'resident', 'ref', 'made', 'ends', 'jail', 'hospital', 'due', 'foe_level', 'foe_home', 'foe_here', 'here', 'revenge', 'post_at'] as $k) {
            $d[$k] = (int)$d[$k];
        }
    }
    unset($d);
    return $all;
}

/** Whether what a door says is still so. $d: of among_name_open(). No query, but for the cities. */
function among_name_true(array $d, int $now): bool
{
    if ($d['here'] !== 1 || !isset(city_names()[$d['city']])) {
        return false;
    }
    $what = $d['facts']['what'] ?? '';
    return match (true) {
        $d['kind'] === 'table' => $d['ref'] === 0 || $d['firm_state'] === 'open',
        $d['kind'] === 'job' || $what === 'post' => $d['firm_state'] === 'open' && $d['hiring'] !== '' && $d['post_at'] === 0 && isset(MCC_FIRMS[$d['trade']]['posts'][$d['facts']['post'] ?? '']),
        $what === 'rob' => $d['job_state'] === 'plan' && $d['due'] > $now + MCC_BIG_SIDE_SHUT,
        $what === 'price' => among_name_price((string)($d['facts']['good'] ?? ''), $d['city'], $now)['gain'] > 0,
        $d['kind'] === 'warning' => $d['foe_here'] === 1 && $d['revenge'] > $now - 7 * 86400,
        default => false,
    };
}

/** What a crate of something fetches in a city now, with nobody selling, and costs where it is made: ['sell', 'buy', 'home', 'gain']. */
function among_name_price(string $good, int $city, int $now): array
{
    $home = trade_homes()[$good] ?? 0;
    if ($home === 0 || $home === $city) {
        return ['sell' => 0, 'buy' => 0, 'home' => $home, 'gain' => 0];
    }
    [$sell, $buy] = [trade_sell_price($good, $home, $city, $now, 0.0, econ_crate($good, $city)), trade_buy_price($good, $now)];
    return ['sell' => $sell, 'buy' => $buy, 'home' => $home, 'gain' => $sell - $buy];
}

/** The door of this player under this number, if it stands open and is still true. */
function among_name_door(int $player, int $id, int $now): ?array
{
    $d = $id > 0 ? among_name_open($player, $now, $id)[0] ?? null : null;
    return $d !== null && among_name_true($d, $now) ? $d : null;
}

/** It is over: 'used' or 'gone'. True for the one who shut it. */
function among_name_shut(array $d, string $state): bool
{
    global $db;
    if ($db->exec("UPDATE `v4_among_doors` SET `state` = ? WHERE `id` = ? AND `userid` = ? AND `state` = 'open'", [$state, $d['id'], $d['userid']]) !== 1) {
        return false;
    }
    if (in_array($d['kind'], ['table', 'job'], true)) {
        among_release($d['resident'], $d['userid'], 'door');
    }
    return true;
}

/** A form of this part was sent (known.php, part=name), and its token was good. Returns what play_outcome() made of it, or ''. */
function among_name_post(array $me, array $post): string
{
    $player = (int)$me['userid'];
    $do = in_choice('do', ['sit', 'work', 'shut'], '', $post);
    $d = $do === '' ? null : among_name_door($player, in_int('d', 0, $post), time());
    if ($do === '') {
        return '';
    }
    if ($d === null || ($do === 'sit' && $d['kind'] !== 'table') || ($do === 'work' && $d['kind'] !== 'job')) {
        return play_outcome('info', 'It has shut', 'That was for then. Nothing has happened, and nobody thinks the less of you.');
    }
    return match ($do) {
        'sit' => among_name_sit($player, $d),
        'work' => among_name_start($player, $d),
        'shut' => among_name_shut($d, 'gone') ? play_outcome('info', $d['kind'] === 'job' ? 'You said no, and thank you' : 'Put away', e(resident_plain($d['username'])) . ' did not mind, or hid it well.') : '',
    };
}

/** Sit down at a table that is kept. */
function among_name_sit(int $player, array $d): string
{
    global $db;
    $got = among_alone(fn (): int|string => $db->transaction(function () use ($db, $player, $d): int|string {
        $u = $db->row('SELECT `location`, `jail`, `hospital`, `will`, `maxwill` FROM `users` WHERE `userid` = ? FOR UPDATE', [$player]);
        $room = (int)$u['maxwill'] - (int)$u['will'];
        $why = match (true) {
            (int)$u['jail'] > 0 => 'You are in a cell. The chair will have to wait, and so will you.',
            (int)$u['hospital'] > 0 => 'The ward has its own beds. Come when you can stand.',
            (int)$u['location'] !== $d['city'] => 'The table is in ' . text_from_html(city_name($d['city'])) . ', and you are not.',
            $room < 1 => 'You are as rested as you get. It is kept for you until ' . among_name_until($d['ends']) . '.',
            among_hand_used($player, 'table') => 'You have been sat down once today already, or somebody very like you has. One a day.',
            default => '',
        };
        if ($why !== '') {
            return $why;
        }
        if (!among_name_shut($d, 'used') || !among_hand_take($player, 'table')) {
            return 'Somebody has cleared it away.';
        }
        $will = min(MCC_NAME_WILL, $room);
        $db->exec('UPDATE `users` SET `will` = LEAST(`maxwill`, `will` + ?) WHERE `userid` = ?', [$will, $player]);
        return $will;
    }));
    if (!is_int($got)) {
        return play_outcome('info', 'Not now', e($got ?? 'Everybody wanted the same chair at once. Try again.'));
    }
    $said = among_name_words()['table']['sat'];
    return play_outcome('win', 'You sat down', e(among_name_fill($said[$d['id'] % count($said)], ['who' => resident_plain($d['username'])])), ['will' => $got]);
}

/** Say yes to a job: by the same door as anybody who asks on firms.php, and answered at once. */
function among_name_start(int $player, array $d): string
{
    global $db;
    $post = (string)$d['facts']['post'];
    $asked = firm_ask($player, $d['ref'], $post, 0);
    if (is_string($asked)) {
        return play_outcome('info', 'Not yet', e($asked) . " <a href='firms.php?t=post'>What is between you and them</a>");
    }
    $ask = $db->row("SELECT * FROM `v4_firm_asks` WHERE `firm` = ? AND `userid` = ? AND `side` = 'asks'", [$d['ref'], $player]);
    $ask === null || resident_firm_answer($ask);
    $has = $db->row('SELECT `post`, `wage` FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ?', [$player, $d['ref']]);
    among_name_shut($d, $has !== null ? 'used' : 'gone');
    if ($has === null) {
        return play_outcome('lose', 'They said no after all', e(resident_plain($d['username'])) . " is sorry about it. <a href='events.php'>Why</a>, and <a href='firms.php'>who else is hiring</a>.");
    }
    return play_outcome('win', 'You start now', e(MCC_FIRMS[$d['trade']]['posts'][$has['post']][0] . ' at ' . $d['firm']) . ', ' . money_formatter((int)$has['wage']) . " a day, paid at midnight. <a href='firms.php?t=post'>Your post</a>");
}

/** "20:15", or "20:15 tomorrow", or "20:15 on Friday". */
function among_name_until(int $at): string
{
    $day = date('Y-m-d', $at);
    return date('H:i', $at) . ($day === date('Y-m-d') ? '' : ($day === date('Y-m-d', strtotime('tomorrow')) ? ' tomorrow' : ' on ' . date('l', $at)));
}

/** When somebody with a grudge means to come, as near as anybody knows. */
function among_name_when(int $at, int $now): string
{
    return $at <= $now + 6 * 3600 ? 'Any time now' : ($at <= $now + 86400 ? 'Within a day' : 'In ' . ['', 'a day or two', 'two or three days', 'three or four days'][min(3, intdiv($at - $now, 86400))]);
}

/** One open door on the page. $lean: how the player's name leans there. */
function among_name_card(array $d, array $me, string $lean, string $token, int $now): string
{
    $w = among_name_words();
    $where = text_show(city_name($d['city']));
    $here = (int)$me['location'] === $d['city'];
    $form = fn (string $do, string $button): string => play_form('known.php?city=' . $d['city'], 'known', $button, ['part' => 'name', 'do' => $do, 'd' => $d['id']], '', $token);
    $away = $form('shut', "<button class='ghost'>" . ($d['kind'] === 'job' ? 'Not for me' : 'Put it away') . '</button>');
    $what = $d['facts']['what'] ?? '';
    $pick = fn (array $lines): string => $lines[$d['id'] % count($lines)];
    $plain = fn (?string $name): string => resident_plain((string)$name);      // nobody says '(residents)' aloud: it is in the line below
    $post = isset($d['facts']['post'], MCC_FIRMS[$d['trade']]) ? ['firm' => $plain($d['firm']), 'post' => MCC_FIRMS[$d['trade']]['posts'][$d['facts']['post']][0], 'wage' => money_formatter(resident_post_wage($d['trade'], $d['facts']['post'], (int)$me['level']))] : [];
    [$says, $fact, $go] = match (true) {
        $d['kind'] === 'table' => [$pick($w['table'][$lean] ?? $w['table']['both']), ($d['firm'] !== null ? 'At ' . e($d['firm']) . ", {$where}" : "In a bar in {$where}") . '. Up to ' . MCC_NAME_WILL . ' will, once a day.',
            $here ? $form('sit', '<button>Sit down</button>') : "<a class='btn' href='monorail.php'>It is in {$where}</a>"],
        $d['kind'] === 'job' => [among_name_fill($pick($w['job']), $post), "At <a href='firms.php?f={$d['ref']}'>" . e($d['firm']) . "</a>, {$where}. Paid at midnight. You can leave whenever you like.", $form('work', '<button>Say yes</button>')],
        $what === 'post' => [among_name_fill($pick($w['tip']['post']), $post), e($d['firm']) . ". Anybody may ask there, and they answer within half an hour.", "<a class='btn' href='firms.php?f={$d['ref']}'>See the company</a>"],
        $what === 'rob' => [among_name_fill($pick($w['tip'][$d['job_kind']] ?? $w['tip']['till']), ['gang' => $plain($d['gang_name']), 'firm' => $plain($d['job_name'])]), e("{$d['job_name']}, and " . lcfirst($d['gang_name'])) . '. About ' . fair_left(max(60, $d['due'] - $now)) . ' from now. You can take a side, if you are there.', "<a class='btn' href='follow.php?city={$d['city']}'>Take a side</a>"],
        $what === 'price' => (function () use ($d, $now, $pick, $w, $where): array {
            $p = among_name_price((string)$d['facts']['good'], $d['city'], $now);
            return [among_name_fill($pick($w['tip']['price']), ['good' => lcfirst(MCC_TRADE_GOODS[$d['facts']['good']][0]), 'city' => text_from_html(city_name($d['city'])), 'home' => text_from_html(city_name($p['home'])), 'sell' => money_formatter($p['sell']), 'buy' => money_formatter($p['buy'])]),
                money_formatter($p['gain']) . ' a crate between the two, before anybody else thinks of it. Prices move by the hour.', "<a class='btn' href='trade.php?v=plan'>Plan a run</a>"];
        })(),
        default => [among_name_fill($pick($w['warning']), ['foe' => resident_plain((string)$d['foe'])]), "<a href='viewuser.php?u={$d['ref']}'>" . e((string)$d['foe']) . "</a>, level {$d['foe_level']}, of " . text_show(city_name($d['foe_home'])) . '. ' . among_name_when($d['revenge'], $now) . '.',
            "<a class='btn' href='stance.php'>Get ready</a>"],
    };
    return "<article class='kn-door kn-{$d['kind']}'><div class='kn-sign'>" . among_name_sign($d['kind']) . "</div><div class='kn-in'><h4>{$w['doors'][$d['kind']][0]}<small>" . ($d['kind'] === 'warning' ? $where : 'Until ' . among_name_until($d['ends'])) . "</small></h4><p class='kn-says'><a href='viewuser.php?u={$d['resident']}'>"
        . art_face_img($d['resident'], 40) . '<b>' . e($d['username']) . '</b></a><q>' . e($says) . "</q></p><p>{$fact}</p><div class='acts'>{$go}{$away}</div></div></article>";
}

/* ---- the pictures ---- */

/** What hangs over a door: 72 by 72. */
function among_name_sign(string $kind): string
{
    $o = match ($kind) {
        'table' => "<path d='M36 8v10' stroke='#8B9096' stroke-width='2'/><path d='M24 28q12-16 24 0z' fill='#C39A56'/><path class='kn-glow' d='M26 28L12 58h48L46 28z' fill='#FFE08A' opacity='.22'/><path d='M14 46h32v4H14zM28 50h4v14h-4zM20 62h20v3H20z' fill='#8A6A48'/><path d='M50 34h4v30h-4zM50 48h12v4H50zM59 52h3v12h-3z' fill='#6B4A2C'/><path d='M22 39h12v7H22z' fill='#F2EFE6'/><path d='M24 42h8' stroke='#5A5F65' stroke-width='1.500'/>",
        'tip' => "<path d='M12 60V34q0-12 12-12h10v38z' fill='#5B4A5E'/><circle cx='26' cy='16' r='8' fill='#D2A682'/><path d='M14 13h25v3H14zM19 4h15l1 9H18z' fill='#1A181C'/><path d='M34 17q9-3 12 2l-3 6-9-3z' fill='#D2A682'/><path class='kn-glow' d='M50 12q7 7 0 14M56 7q12 12 0 24' fill='none' stroke='#E3B53A' stroke-width='3' stroke-linecap='round'/>",
        'job' => "<path d='M16 10h40v3H16z' fill='#8B9096'/><path d='M22 13v8M50 13v8' stroke='#8B9096' stroke-width='2'/><path d='M12 21h48v28H12z' fill='#F2EFE6'/><path d='M18 28h36v4H18zM18 36h24v3H18z' fill='#23222A'/><path d='M40 62l3-14 12-3 7 6-2 11z' fill='#D2A682'/><path d='M38 60h24v6H38z' fill='#24364F'/>",
        default => "<path d='M10 6h52v60H10z' fill='#6B4A2C'/><path d='M16 12h40v54H16z' fill='#C39A56'/><path d='M27 66V40q0-8 9-8t9 8v26z' fill='#23222A'/><circle cx='36' cy='25' r='7' fill='#23222A'/><path d='M24 22h24v3H24zM29 13h14l1 9H28z' fill='#23222A'/><path class='kn-glow' d='M32 25h3M38 25h3' stroke='#EF6A62' stroke-width='2.500'/><circle cx='51' cy='42' r='2' fill='#D9B45A'/>",
    };
    return "<svg viewBox='0 0 72 72' width='72' height='72' aria-hidden='true'>{$o}</svg>";
}

/** A street in this city as the player comes down it: hats off, or everybody at the wall, or nobody looking. $table: one is kept for them there. */
function among_name_scene(int $city, array $n, bool $table, string $says): string
{
    $at = ['trust' => 'market', 'fear' => 'back', 'both' => 'strip', '' => 'docks'][$n['lean']];
    $weather = weather_at($city)['key'];
    $r = art_random($city * 31 + $n['band'] * 7 + strlen($n['lean']));
    $coats = ['#5B6470', '#7F3A44', '#4D5A4C', '#6A4B3A', '#3F4658', '#75603C', '#5B4A5E', '#4F6B72'];
    $hats = ['none', 'cap', 'hair', 'trilby', 'bun', 'scarf', 'topper'];
    $who = function (int $x, int $y, string $do, int $i) use ($r, $coats, $hats): string {
        $coat = $coats[$r(0, 7)];
        [$hat, $arm, $turn] = match ($do) {
            'hat' => ['none', "<g class='kn-hat'><path d='M8-70l15-24 5 3-13 30z' fill='{$coat}'/><path d='M14-103h26v3H14zM19-113h16l1 10H18z' fill='#1A181C'/></g>", 0],
            'wall' => [$hats[$r(1, 5)], "<path d='M-9-70l-8 22 5 2 9-18zM9-70l8 22-5 2-9-18z' fill='{$coat}'/>", $x < 480 ? -7 : 7],
            default => [$hats[$r(1, 6)], '', $r(0, 1) ? 9 : -9],
        };
        return "<g transform='translate({$x} {$y}) skewX({$turn})'><g class='kn-who' style='--i:{$i}'>" . street_person($coat, $hat, $arm, 0.92 + $r(0, 12) / 100) . '</g></g>';
    };
    $o = '';
    $places = match ($n['lean']) {
        'trust' => [376, 668, 304, 728, 236, 802, 164],
        'fear' => [280, 686, 242, 724, 204, 766, 166],
        'both' => [376, 700, 304, 736, 236, 776, 164],
        default => [270, 690, 150],
    };
    foreach (array_slice($places, 0, [3, 2, 4, 6, 7][$n['band']]) as $i => $x) {
        $do = match ($n['lean']) { 'trust' => 'hat', 'fear' => 'wall', 'both' => $x < 480 ? 'hat' : 'wall', default => 'by' };
        $o .= $who($x, $do === 'wall' ? 268 : 284 + $i % 3 * 5, $do, $i);
    }
    if ($n['lean'] === 'fear' && $n['band'] >= 2) {                 // the shutters are down, and it is a long shadow
        $o = "<path d='M480 300L" . (250 - 60 * $n['band']) . " 320h" . (90 + 30 * $n['band']) . "L500 300z' fill='#000' opacity='.55'/>" . $o;
    }
    if ($table) {
        $o .= "<g transform='translate(566 298)'><path class='kn-glow' d='M-4-74L-34 0h64L10-74z' fill='#FFE08A' opacity='.2'/><path d='M-28-34h50v5h-50zM-5-29h5V0h-5zM-16-3h27v3h-27z' fill='#8A6A48'/><path d='M-28-34h50l-5 12-7-8-9 9-9-9-9 9-6-8z' fill='#F2EFE6'/><path d='M32-54h4V0h-4zM32-26h20v4H32zM48-22h4V0h-4z' fill='#6B4A2C'/><path d='M-14-44h16v10h-16z' fill='#F2EFE6'/><path d='M-11-40H-1' stroke='#B23A2E' stroke-width='2'/></g>";
    }
    $you = "<g transform='translate(470 302)'><g class='kn-you'>" . street_person($n['band'] === 0 ? '#77705F' : '#C39A56', 'trilby', '', 1.12) . '</g></g>';
    $scene = street_scene($says, ['city' => $city, 'district' => $at, 'weather' => $weather, 'seed' => street_seed($city, $at), 'bare' => true]);
    return substr($scene, 0, -6) . $o . $you . '</svg>';
}

/* ---- the page ---- */

/** In how many days they will have half forgotten this name, if nothing is added: how long until it drops a band. 0 for nobody. */
function among_name_fades(array $n): int
{
    $from = array_keys(MCC_AMONG_BANDS)[$n['band']];
    return $n['band'] < 1 ? 0 : max(1, (int)ceil(MCC_AMONG_HALF * log(max($n['trust'], $n['fear'], $from) / ($from - 0.5), 2)));
}

/** The page's part: their name in every city, what it is for, and the doors that stand open. $city: the one looked at. */
function among_name_page(array $me, int $city, string $token): string
{
    $player = (int)$me['userid'];
    $now = time();
    $w = among_name_words();
    $names = among_names($player);
    $doors = array_values(array_filter(among_name_open($player, $now), fn (array $d): bool => among_name_true($d, $now)));
    $deeds = [];
    foreach ($names ? among_deeds_of($player, 0, 500) : [] as $d) {
        $deeds[$d['city']][] = $d;
    }
    $blank = among_name_read(0, 0, $now) + ['since' => 0];
    $n = $names[$city] ?? $blank;
    $town = text_from_html(city_name($city));
    $o = '';
    if ($doors) {
        $o .= "<section class='kn-doors'><h4>Doors that are open</h4>";
        foreach ($doors as $d) {
            $o .= among_name_card($d, $me, $names[$d['city']]['lean'] ?? '', $token, $now);
        }
        $o .= '</section>';
    }
    [$is, $line] = $w['bands'][$n['key']][$n['lean']];
    $line = among_name_fill($line, ['city' => $town]);
    $table = (bool)array_filter($doors, fn (array $d): bool => $d['kind'] === 'table' && $d['city'] === $city);
    $o .= "<section class='kn-town' id='town'><div class='kn-view'>" . among_name_scene($city, $n, $table, "{$town}. {$is}. {$line}") . "<p class='kn-where'>" . e($town) . "</p></div><div class='kn-is'><h4>" . e($is) . '</h4><p>' . e($line) . "</p><dl class='kn-two'>";
    foreach (['trust' => 'Trust', 'fear' => 'Fear'] as $k => $name) {
        $key = 'nobody';
        foreach (MCC_AMONG_BANDS as $from => $band) {
            $key = $n[$k] >= $from ? $band : $key;
        }
        $o .= "<div class='kn-{$k}'><dt>{$name}</dt><dd>{$w[$k][$key]}<span class='bar' style='--v:" . round(100 * sqrt($n[$k] / MCC_AMONG_TOP)) . "%'><i></i></span></dd></div>";
    }
    $o .= '</dl></div>';
    $heard = $n['band'] > 0 ? among_name_heard($player, $city, (string)$me['username'], 'page') : null;
    if ($heard !== null) {
        $o .= "<p class='kn-says'><a href='viewuser.php?u={$heard['id']}'>" . art_face_img($heard['id'], 48) . '<b>' . e($heard['name']) . '</b></a><q>' . e($heard['says']) . '</q></p>';
    }
    if (isset($deeds[$city])) {
        $rows = array_map(fn (array $d): string => '<li><b>' . $w['deeds'][$d['deed']][0] . '</b>' . ($d['about'] !== '' ? '<em>' . e($d['about']) . '</em>' : '') . '<span>' . ($d['n'] === 1 ? 'Once' : number_format($d['n']) . ' times') . ($d['n'] === 1 ? ', ' : ', last ') . talk_ago($d['at'], $now) . '</span></li>',
            array_values(array_filter($deeds[$city], fn (array $d): bool => isset($w['deeds'][$d['deed']]))));
        $o .= "<div class='kn-for'><h5>What it is for</h5><ul>" . implode('', array_slice($rows, 0, 6)) . '</ul>' . (count($rows) > 6 ? '<details><summary>And ' . (count($rows) - 6) . ' more</summary><ul>' . implode('', array_slice($rows, 6)) . '</ul></details>' : '');
        $quiet = $now - $deeds[$city][0]['at'];
        if ($n['band'] > 0) {
            $days = among_name_fades($n);
            $o .= "<p class='quiet'>" . ($quiet > MCC_NAME_QUIET ? 'They are forgetting. Nobody has had anything new to say since ' . date('j F', $deeds[$city][0]['at']) . '. ' : '') . 'Do nothing more here and in ' . ($days === 1 ? 'a day' : "{$days} days") . ' you are ' . ($n['band'] === 1 ? 'nobody again' : 'a little less than this') . '.</p>';
        } elseif ($quiet > MCC_NAME_QUIET) {
            $o .= "<p class='quiet'>They knew you once. It has gone the way of the old tram.</p>";
        }
        $o .= '</div>';
    } else {
        $o .= "<p class='kn-none'>" . ($city === (int)$me['location'] ? 'Nothing you have done here has been noticed yet. Pay wages, vote, help in a crisis, get somebody out of a cell, and they trust you. Fight, and they do not.' : 'You have done nothing in ' . e($town) . " that anybody saw. <a href='monorail.php'>It is on the line</a>.") . '</p>';
    }
    $o .= "</section><section class='kn-all'><h4>In every city</h4>";
    $known = $rest = '';                                                // a city where they are nobody waits in the fold, unless they are in it or looking at it
    foreach (city_names() as $id => $name) {
        $x = $names[$id] ?? $blank;
        $open = array_values(array_filter($doors, fn (array $d): bool => $d['city'] === (int)$id));
        $li = '<li' . ($x['band'] === 0 ? " class='none'" : " class='l-{$x['lean']}'") . "><a href='known.php?city={$id}#town'" . ((int)$id === $city ? " aria-current='true'" : '') . "><img src='" . art_city_url((int)$id) . "' alt='' loading='lazy' width='320' height='84' /><b>" . text_show($name) . '</b><span>' . e($w['bands'][$x['key']][$x['lean']][0]) . '</span>'
            . ($open ? "<i class='tag gold'>" . $w['doors'][$open[0]['kind']][0] . '</i>' : '') . ((int)$id === (int)$me['location'] ? "<i class='tag'>You are here</i>" : '') . '</a></li>';
        $x['band'] > 0 || $open || in_array((int)$id, [$city, (int)$me['location']], true) ? $known .= $li : $rest .= $li;
    }
    $o .= "<ul>{$known}</ul>" . ($rest !== '' ? "<details class='kn-rest'><summary>Where nobody has heard of you (" . substr_count($rest, '<li') . ")</summary><ul>{$rest}</ul></details>" : '') . "</section><details class='kn-how'><summary>What a name opens</summary><ul>";
    foreach ($w['doors'] as $kind => [$name, $for]) {
        $o .= '<li>' . among_name_sign($kind) . "<div><b>{$name}</b><p>{$for}</p></div></li>";
    }
    return $o . '</ul><p class=\'quiet\'>A name cannot be bought. It is half forgotten in ' . MCC_AMONG_HALF . ' days, and one city does not read another\'s mail.</p></details>';
}

/* ---- the turn ---- */

/** Their time has come round (among_on_turn): doors that are over are shut, and one may open. */
function among_name_turn(int $player, int $now): void
{
    global $db;
    if (cast_is($player)) {
        return;
    }
    $db->exec("UPDATE `v4_among_doors` SET `state` = 'gone' WHERE `userid` = ? AND `state` = 'open' AND `ends` <= ?", [$player, $now]);
    $open = [];
    foreach (among_name_open($player, $now) as $d) {
        among_name_true($d, $now) ? $open[$d['city']] = true : among_name_shut($d, 'gone');
    }
    $names = among_names($player);
    if (count($open) >= MCC_NAME_DOORS || !array_filter($names, fn (array $n): bool => $n['band'] >= 2)) {
        return;
    }
    $u = $db->row("SELECT (SELECT GROUP_CONCAT(`d`.`kind`, ':', `d`.`made` ORDER BY `d`.`made`) FROM `v4_among_doors` AS `d` WHERE `d`.`userid` = `u`.`userid` AND `d`.`made` > ?) AS `made`, `u`.`userid`, `u`.`level`, `u`.`location`, `u`.`gang`, `u`.`signedup`, `u`.`user_level`, `s`.`firm` AS `post` FROM `users` AS `u` LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?", [$now - MCC_NAME_REST_JOB, $player]);
    if ($u === null || (int)$u['user_level'] === 0) {
        return;
    }
    $made = [];
    foreach (array_filter(explode(',', (string)$u['made'])) as $x) {
        [$kind, $at] = explode(':', $x);                                // the latest of a kind comes last
        $made[$kind] = (int)$at;
    }
    $free = fn (string $kind): bool => (int)($made[$kind] ?? 0) <= $now - ($kind === 'job' ? MCC_NAME_REST_JOB : MCC_NAME_REST);
    $door = $free('warning') ? among_name_find_warning($u, $names, $open, $now) : null;
    if ($door === null) {
        // where they are, before where they are best known
        $at = array_filter($names, fn (array $n, int $c): bool => $n['band'] >= 2 && !isset($open[$c]), ARRAY_FILTER_USE_BOTH);
        uksort($at, fn (int $a, int $b): int => [$b === (int)$u['location'], max($at[$b]['trust'], $at[$b]['fear']), $a] <=> [$a === (int)$u['location'], max($at[$a]['trust'], $at[$a]['fear']), $b]);
        $city = array_key_first($at);
        if ($city === null) {
            return;
        }
        $n = $at[$city];
        $kinds = intdiv($now, 86400) % 2 === 0 ? ['job', 'tip', 'table'] : ['job', 'table', 'tip'];
        foreach ($kinds as $kind) {
            if (!$free($kind) || $n['trust'] < MCC_NAME_FROM[$kind] && ($kind !== 'table' || $n['fear'] < MCC_NAME_FROM['table'])) {
                continue;
            }
            $door = match ($kind) { 'job' => among_name_find_job($u, $city, $now), 'tip' => among_name_find_tip($u, $city, $now), 'table' => among_name_find_table($u, $city, $now) };
            if ($door !== null) {
                break;
            }
        }
    }
    $door === null || among_name_opens($player, $door, $now, $door['kind'] === 'warning' || max([0, ...array_map(intval(...), $made)]) <= $now - MCC_NAME_REST);
}

/** Open it, and tell them if $ring: ['kind', 'city', 'resident', 'ref', 'facts', 'ends']. Returns its number, or 0 when whoever it was is not here any more. */
function among_name_opens(int $player, array $door, int $now, bool $ring): int
{
    global $db;
    return $db->transaction(function () use ($db, $player, $door, $now, $ring): int {
        $ends = min($door['ends'] ?? PHP_INT_MAX, $now + MCC_NAME_STANDS[$door['kind']]);
        if (in_array($door['kind'], ['table', 'job'], true) && !among_keep($door['resident'], $player, 'door', $ends)) {
            return 0;
        }
        $id = $db->insert('v4_among_doors', ['userid' => $player, 'city' => $door['city'], 'kind' => $door['kind'], 'resident' => $door['resident'], 'ref' => $door['ref'], 'facts' => living_pack($door['facts']), 'state' => 'open', 'made' => $now, 'ends' => $ends]);
        if ($ring) {
            $who = "<a href='viewuser.php?u={$door['resident']}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$door['resident']])) . '</a>';
            $city = text_show(city_name($door['city']));
            event_add($player, match ($door['kind']) {
                'table' => "{$who} is keeping a table for you in {$city}.", 'tip' => "{$who} has a tip for you in {$city}.", 'job' => "{$who} has spoken for you at work in {$city}.", default => "{$who} says that somebody is coming for you.",
            } . " <a href='known.php?city={$door['city']}'>Your name in town</a>");
        }
        return (int)$id;
    });
}

/** Somebody means to have it back out of the player, and a friend of theirs has heard. Two queries at most. */
function among_name_find_warning(array $u, array $names, array $open, int $now): ?array
{
    global $db;
    if (resident_covered($u, $now) !== '') {
        return null;                                                    // nobody comes for them yet
    }
    $foe = $db->row('SELECT `b`.`resident`, `b`.`revenge`, `r`.`home` FROM `v4_resident_bonds` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`resident` AND `r`.`state` = 1 WHERE `b`.`userid` = ? AND `b`.`revenge` > ? ORDER BY `b`.`revenge`, `b`.`resident` LIMIT 1', [(int)$u['userid'], $now - 6 * 86400]);
    $cities = array_keys(array_filter($names, fn (array $n, int $c): bool => $n['band'] >= 2 && !isset($open[$c]), ARRAY_FILTER_USE_BOTH));
    if ($foe === null || !$cities) {
        return null;
    }
    $friend = $db->row('SELECT `b`.`resident`, `r`.`home` FROM `v4_resident_bonds` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`resident` AND `r`.`state` = 1 WHERE `b`.`userid` = ? AND `b`.`standing` >= 3 AND `b`.`resident` <> ? AND `r`.`home` IN (' . implode(', ', $cities) . ') ORDER BY `r`.`home` = ? DESC, `b`.`standing` DESC, `b`.`resident` LIMIT 1',
        [(int)$u['userid'], (int)$foe['resident'], (int)$foe['home']]);
    return $friend === null ? null : ['kind' => 'warning', 'city' => (int)$friend['home'], 'resident' => (int)$friend['resident'], 'ref' => (int)$foe['resident'], 'facts' => []];
}

/** The best paid post there is for this player at a residents' company in a city, and whoever of its people would speak for them: ['firm', 'post', 'resident'] or null. One query. */
function among_name_find_post(array $u, int $city, int $now): ?array
{
    global $db;
    if ((int)($u['post'] ?? 0) > 0) {
        return null;
    }
    $firms = [];
    foreach ($db->all("SELECT `f`.`id`, `f`.`kind`, `f`.`size`, `f`.`owner`, `s`.`userid`, `s`.`post`, `x`.`user_level`, `x`.`jail` FROM `v4_firms` AS `f` LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`firm` = `f`.`id` LEFT JOIN `users` AS `x` ON `x`.`userid` = `s`.`userid`
        WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? AND `f`.`hiring` <> '' AND NOT EXISTS (SELECT 1 FROM `v4_firm_asks` AS `a` WHERE `a`.`firm` = `f`.`id` AND `a`.`userid` = ?) ORDER BY `f`.`id`, `s`.`userid`", [$city, (int)$u['userid']]) as $r) {
        $f = &$firms[(int)$r['id']];
        $f ??= ['kind' => $r['kind'], 'size' => (int)$r['size'], 'speaks' => (int)$r['owner'], 'players' => []];
        if ($r['userid'] !== null && (int)$r['user_level'] !== 0) {
            $f['players'][] = $r['post'];
        } elseif ($r['userid'] !== null && (int)$r['jail'] === 0) {
            $f['speaks'] = (int)$r['userid'];
        }
        unset($f);
    }
    $best = null;
    foreach ($firms as $id => $f) {
        foreach (array_filter(resident_firm_free($f['kind'], $f['size'], $f['players'])) as $post => $_) {
            $worth = [resident_post_wage($f['kind'], $post, (int)$u['level']), crc32("post/{$id}/{$u['userid']}/" . date('Y-m-d', $now))];
            if ($best === null || $worth > $best[0]) {
                $best = [$worth, ['firm' => $id, 'post' => $post, 'resident' => $f['speaks']]];
            }
        }
    }
    return $best[1] ?? null;
}

/** Four queries at most: none of them when the player has a post. */
function among_name_find_job(array $u, int $city, int $now): ?array
{
    $p = among_name_find_post($u, $city, $now);
    return $p === null || resident_firm_kin((int)$u['userid']) ? null : ['kind' => 'job', 'city' => $city, 'resident' => $p['resident'], 'ref' => $p['firm'], 'facts' => ['post' => $p['post']]];
}

/** Somebody in a city who would tell the player something: a friend, or else whoever lives where the day's number falls. 0 when nobody does. Three queries at most. */
function among_name_find_face(array $u, int $city): int
{
    global $db;
    $id = (int)$db->value('SELECT `b`.`resident` FROM `v4_resident_bonds` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`resident` AND `r`.`state` = 1 AND `r`.`home` = ? WHERE `b`.`userid` = ? AND `b`.`standing` > 0 ORDER BY `b`.`at` DESC LIMIT 1', [$city, (int)$u['userid']], 0);
    $from = among_name_dice($city, (int)$u['userid'], 'tip') % MCC_AMONG_LOTS;
    foreach ($id > 0 ? [] : ['`r`.`lot` >= ?', '`r`.`lot` < ?'] as $where) {
        $id = $id > 0 ? $id : (int)$db->value("SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `x` ON `x`.`userid` = `r`.`userid` WHERE `r`.`home` = ? AND {$where} AND `r`.`state` = 1 AND `x`.`jail` = 0 AND `x`.`hospital` = 0
            AND NOT EXISTS (SELECT 1 FROM `v4_resident_bonds` AS `b` WHERE `b`.`resident` = `r`.`userid` AND `b`.`userid` = ? AND `b`.`standing` < 0) ORDER BY `r`.`lot` LIMIT 1", [$city, $from, (int)$u['userid']], 0);
    }
    return $id;
}

/** One true thing that the player could use, a different kind from day to day while there is a choice. */
function among_name_find_tip(array $u, int $city, int $now): ?array
{
    global $db;
    $kinds = ['rob', 'post', 'price'];
    $turn = among_name_dice($city, (int)$u['userid'], 'kind') % 3;
    foreach ([...array_slice($kinds, $turn), ...array_slice($kinds, 0, $turn)] as $what) {
        $tip = null;
        if ($what === 'post') {
            $p = among_name_find_post($u, $city, $now);
            $tip = $p === null ? null : ['resident' => $p['resident'], 'ref' => $p['firm'], 'facts' => ['what' => 'post', 'post' => $p['post']]];
        } elseif ($what === 'rob' && (int)$u['level'] >= MCC_BIG_SIDE_LEVEL) {
            $j = $db->row("SELECT `id`, `due` FROM `v4_big_jobs` WHERE `state` = 'plan' AND `city` = ? AND `due` > ? AND `gang` <> ? AND NOT (`kind` = 'vault' AND `target` = ?) AND `gang` IN (SELECT `gang` FROM `v4_resident_gangs`)
                AND IF(`kind` = 'vault', `target` IN (SELECT `gang` FROM `v4_resident_gangs`), `target` IN (SELECT `id` FROM `v4_firms` WHERE `npc` = 1)) ORDER BY `due`, `id` LIMIT 1", [$city, $now + 2 * MCC_BIG_SIDE_SHUT, (int)$u['gang'], (int)$u['gang']]);
            $tip = $j === null ? null : ['ref' => (int)$j['id'], 'facts' => ['what' => 'rob'], 'ends' => (int)$j['due'] - MCC_BIG_SIDE_SHUT];
        } elseif ($what === 'price') {
            $best = [0, ''];
            $levels = array_map(fn (array $c): int => $c['level'], travel_cities(false));
            foreach (trade_origins() as $good => $home) {
                $gain = ($levels[$home] ?? PHP_INT_MAX) <= (int)$u['level'] && (int)MCC_TRADE_GOODS[$good][3] <= (int)$u['level'] ? among_name_price($good, $city, $now)['gain'] : 0;
                $best = $gain > $best[0] ? [$gain, $good] : $best;
            }
            $tip = $best[0] > 0 ? ['ref' => 0, 'facts' => ['what' => 'price', 'good' => $best[1]]] : null;
        }
        if ($tip !== null) {
            $tip['resident'] ??= among_name_find_face($u, $city);
            return $tip['resident'] > 0 ? ['kind' => 'tip', 'city' => $city] + $tip : null;
        }
    }
    return null;
}

/** Whoever has the say over a chair in a city: at a club, or the nearest there is to one, or behind somebody else's bar. Two queries at most. */
function among_name_find_table(array $u, int $city, int $now): ?array
{
    global $db;
    $in = implode(', ', array_map(fn (string $k): string => "'{$k}'", MCC_NAME_ROOMS));
    $all = $db->all("SELECT `f`.`id`, `f`.`kind`, `r`.`userid` FROM `v4_firms` AS `f` INNER JOIN `v4_firm_staff` AS `s` ON `s`.`firm` = `f`.`id` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `s`.`userid` AND `r`.`state` = 1 INNER JOIN `users` AS `x` ON `x`.`userid` = `r`.`userid`
        WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? AND `f`.`kind` IN ({$in}) AND `x`.`jail` = 0 AND `x`.`hospital` = 0 ORDER BY FIELD(`f`.`kind`, {$in}), `r`.`userid` LIMIT 40", [$city]);
    $all = array_values(array_filter($all, fn (array $r): bool => $r['kind'] === $all[0]['kind']))
        ?: $db->all("SELECT 0 AS `id`, `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `x` ON `x`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`trade` = 'bar' AND `x`.`jail` = 0 AND `x`.`hospital` = 0 ORDER BY `r`.`userid` LIMIT 20", [$city]);
    $r = $all ? $all[among_name_dice($city, (int)$u['userid'], 'table') % count($all)] : null;
    return $r === null ? null : ['kind' => 'table', 'city' => $city, 'resident' => (int)$r['userid'], 'ref' => (int)$r['id'], 'facts' => []];
}
among_on_turn('name', among_name_turn(...));
