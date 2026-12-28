<?php
declare(strict_types=1);

/**
 * LMCodes: what The Hand sees (staff_god.php). Reads only, names and numbers in plain text. How it looks is GodHtml.php, and what is done is God.php and its neighbours.
 *
 * Every page of the room is allowed 24 questions of the database, and about eight of those are the frame's. So the city is read in as few as it can be, a life is one view and a story another,
 * and whatever costs a question for each power (god_bar(), its options) is only asked of the one power somebody is looking at.
 */
const MCC_GOD_ROOM_MOST = 24;                   // questions a page may ask, the frame's among them
const MCC_GOD_ROOM_ASKS = 21;                   // questions a page may have used before nothing more is asked that can be left out
const MCC_GOD_ROOM_SAID = 6 * 3600;             // what a door said is old after this, and not said again
const MCC_GOD_ROOM_COST = 86400;                // how many questions it took is remembered for this long
const MCC_GOD_ROOM_GUESS = 3;                   // questions a door is taken to ask until it has been seen
const MCC_GOD_ROOM_FOUND = 12;                  // names the finder comes back with
const MCC_GOD_ROOM_SAMPLE = 60;                 // residents looked over for somebody to suggest
const MCC_GOD_ROOM_PAGE = 20;                   // stories on a page of the book
const MCC_GOD_ROOM_BEATS = 120;                 // beats shown of one story
const MCC_GOD_ROOM_AT = 'staff_god.php';
/** The doors that are always there: page => [name, what is behind it, icon]. The line under each is made of what the hub has read already. */
const MCC_GOD_ROOM_DOORS = [
    'staff_strings.php' => ['The Strings', 'War, weather, sickness, scandal, or an election today.', 'bolt'],
    'staff_harrow.php' => ['Old Man Harrow', 'His chair, his vault, and what they pay him.', 'vault'],
    'staff_harrow.php?at=desk' => ['His letters', 'What he tells the Dons, and what they answer.', 'mail'],
    'staff_residents.php' => ['The residents', 'How many there are, and whether they move at all.', 'users'],
    'staff_twelve.php' => ['The Twelve', 'The ones who write, and what they cost.', 'chat'],
];

/** Whether the page can still afford a question it could do without. */
function god_room_can_ask(): bool
{
    global $db;
    return $db->num_queries - (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) < MCC_GOD_ROOM_ASKS;
}

/** The residents are standing still. From the settings the page has read. */
function god_room_paused(): bool
{
    return (string)($GLOBALS['set']['resident_paused'] ?? '0') === '1';
}

/* ---- the city as it is now ---- */

/**
 * What is happening. Ten questions, two of them only when there is anything to ask:
 *   here, homes => [city => n], wars => [[a, b]], pulses => [city => boom|slump|...], count => power_counted(), gov => power_government(), gangs, firms, strings, harrow, tales => [[id, head as safe HTML, at]]
 */
function god_room_world(): array
{
    global $db;
    $w = ['homes' => [], 'wars' => [], 'pulses' => [], 'count' => power_counted(), 'gov' => power_government()];
    foreach ($db->all("SELECT 'home' AS `k`, `home` AS `n`, COUNT(*) AS `m`, '' AS `a`, '' AS `b` FROM `v4_residents` WHERE `state` = 1 GROUP BY `home`
        UNION ALL SELECT 'pulse', `city`, `mood`, `state`, '' FROM `v4_big_pulse`
        UNION ALL (SELECT 'war', `w`.`warID`, 0, CONVERT(`g`.`gangNAME` USING latin1), CONVERT(`h`.`gangNAME` USING latin1) FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `w`.`warDECLARER` INNER JOIN `gangs` AS `h` ON `h`.`gangID` = `w`.`warDECLARED` ORDER BY `w`.`warID` DESC LIMIT 6)") as $r) {
        match ((string)$r['k']) {
            'home' => $w['homes'][(int)$r['n']] = (int)$r['m'],
            'pulse' => $w['pulses'][(int)$r['n']] = (string)$r['a'],
            default => $w['wars'][] = [gang_plain((string)$r['a']), gang_plain((string)$r['b'])],
        };
    }
    $w['here'] = array_sum($w['homes']);
    $w['strings'] = array_map(fn (array $s): array => ['id' => (int)$s['id'], 'title' => (string)$s['title'], 'ends' => (int)$s['ends']], array_values(strings_on()));
    $w['harrow'] = harrow() + ['mood' => array_column(MCC_HARROW_HEAT, 1, 0)[harrow_mood()] ?? '', 'asks' => harrow_rate()];
    $w['gangs'] = power_gangs(4);
    $w['firms'] = power_firms(4);
    $w['tales'] = god_room_tales(5);
    return $w;
}

/** The heaviest stories of the last day and a half, as links to be printed: [[id, the headline as safe HTML, at]]. One question, or two. */
function god_room_tales(int $most): array
{
    $now = time();
    $all = tale_list("`s`.`at` > ? AND `s`.`kind` NOT IN ('gossip', 'leader')", [$now - 129600], 30);
    $worth = fn (array $s): array => [(int)$s['weight'] - intdiv($now - (int)$s['at'], 3600), (int)$s['id']];
    usort($all, fn (array $a, array $b): int => $worth($b) <=> $worth($a));
    $all = array_slice($all, 0, $most);
    $names = $all ? tale_names(array_column($all, 'head'), $all) : [];
    return array_map(fn (array $s): array => [(int)$s['id'], tale_html((string)$s['head'], $names, false), (int)$s['at']], $all);
}

/* ---- the doors ---- */

/** A door somebody else has put on the list, as it can be shown, or null. Nothing in it is trusted: not that it is there, nor that it is text. */
function god_room_door(mixed $d): ?array
{
    if (!is_array($d) || !is_string($d['name'] ?? null) || trim($d['name']) === '' || !is_string($d['page'] ?? null) || !preg_match('/^(staff_[a-z_]+\.php)(\?[a-z0-9_=&-]*)?\z/', $d['page'], $m) || !is_file(dirname(__DIR__, 2) . '/' . $m[1])) {
        return null;
    }
    $icon = $d['icon'] ?? '';
    return ['name' => substr(trim($d['name']), 0, 40), 'line' => is_string($d['line'] ?? null) ? substr(trim($d['line']), 0, 160) : '', 'page' => $d['page'], 'icon' => is_string($icon) && isset(MCC_ICONS[$icon]) ? $icon : 'key', 'now' => is_callable($d['now'] ?? null) ? $d['now'] : null];
}

/** How many questions the page may still ask, when the page around it asks one more after us. */
function god_room_left(): int
{
    global $db;
    return MCC_GOD_ROOM_MOST - 1 - $db->num_queries + (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0);
}

/** What is kept of a door, [when it was asked, what it said, how many questions that took], or null when that is not what is there. */
function god_room_kept(mixed $k): ?array
{
    return is_array($k) && is_int($k[0] ?? null) && is_string($k[1] ?? null) && is_int($k[2] ?? null) && $k[2] >= 0 && $k[0] <= time() && $k[0] > time() - MCC_GOD_ROOM_COST ? $k : null;
}

/**
 * Every door there is: [['name', 'line', 'page', 'icon', 'now' => a line of plain text, or null when nobody has asked yet]]. $says: page => what the hub knows of the ones that are always there. The others are asked
 * while the page can afford it, whoever was asked longest ago first, and what they said and what it cost is kept (`settings`, god_doors): so every door has its turn within a few looks, and a page does not pay for
 * them all. One that costs more than there is left waits for a page with more to spend.
 */
function god_room_doors(array $says): array
{
    global $set, $db;
    $doors = $asks = [];
    foreach (MCC_GOD_ROOM_DOORS as $page => [$name, $line, $icon]) {
        $doors[$page] = ['name' => $name, 'line' => $line, 'page' => $page, 'icon' => $icon, 'now' => $says[$page] ?? null];
    }
    $kept = json_decode((string)($set['god_doors'] ?? ''), true);
    $kept = array_filter(array_map(god_room_kept(...), is_array($kept) ? $kept : []));
    $turn = array_flip(array_keys($kept));                               // whoever was asked last is kept last
    foreach (is_array($GLOBALS['mcc_god_doors'] ?? null) ? $GLOBALS['mcc_god_doors'] : [] as $d) {
        $d = god_room_door($d);
        if ($d === null) {
            continue;
        }
        $page = $d['page'];
        $ask = $d['now'];
        $k = $kept[$page] ?? null;
        unset($asks[$page]);                                             // the last to speak for a page has it
        $ask === null || $asks[$page] = [$k[0] ?? 0, $turn[$page] ?? -1, $ask, $k[2] ?? null];
        $d['now'] = $ask === null ? '' : ($k === null || $k[0] < time() - MCC_GOD_ROOM_SAID ? null : substr(mb_convert_encoding($k[1], 'ISO-8859-1', 'UTF-8'), 0, 140));
        $doors[$page] = $d;
    }
    uasort($asks, fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
    $new = [];
    foreach ($asks as $page => [, , $ask, $cost]) {
        // one is put by for keeping the answers. Whoever has never been asked is taken to need a few, but the first in line has a turn all the same, or nobody would ever know
        if (($cost ?? MCC_GOD_ROOM_GUESS) > god_room_left() - 1 && !($new === [] && $cost === null && god_room_can_ask())) {
            continue;
        }
        $was = $db->num_queries;
        $say = backstage(function () use ($ask): mixed {
            $deep = ob_get_level();
            ob_start();
            try {
                return $ask();
            } finally {
                while (ob_get_level() > $deep) {
                    ob_end_clean();
                }
            }
        }, '');
        $doors[$page]['now'] = is_string($say) ? substr(trim((string)preg_replace('/\s+/', ' ', $say)), 0, 140) : '';
        $new[$page] = [time(), mb_convert_encoding($doors[$page]['now'], 'UTF-8', 'ISO-8859-1'), $db->num_queries - $was];
    }
    if ($new && (count($new) < count($asks) || god_room_left() < 0)) {   // all of them on every page: then there is nothing to keep
        backstage(fn () => setting_put('god_doors', json_encode(array_intersect_key(array_diff_key($kept, $new) + $new, $asks), JSON_THROW_ON_ERROR)));
    }
    return array_values($doors);
}

/* ---- the stories ---- */

/** A story as a row of a list. */
function god_room_story(array $a): array
{
    $a = god_row($a + ['st' => '[]']);
    unset($a['st']);
    $a['name'] = $a['username'] === null ? '' : resident_plain((string)$a['username']);
    $a['other_name'] = ($a['them'] ?? null) === null ? '' : resident_plain((string)$a['them']);
    return $a;
}

const MCC_GOD_ROOM_LIST = 'SELECT `a`.`id`, `a`.`power`, `a`.`slot`, `a`.`who`, `a`.`other`, `a`.`arg`, `a`.`sum`, `a`.`title`, `a`.`began`, `a`.`next`, `a`.`ends`, `a`.`ended`, `a`.`how`, `a`.`staff`, `u`.`username`, `u`.`location`, `o`.`username` AS `them`,
    (SELECT `b`.`line` FROM `v4_god_beats` AS `b` WHERE `b`.`act` = `a`.`id` ORDER BY `b`.`id` DESC LIMIT 1) AS `last`';
const MCC_GOD_ROOM_FROM = ' FROM `v4_god_acts` AS `a` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`who` LEFT JOIN `users` AS `o` ON `o`.`userid` = `a`.`other`';

/** Those that are on, the newest first. */
function god_room_on(): array
{
    global $db;
    return array_map(god_room_story(...), $db->all(MCC_GOD_ROOM_LIST . MCC_GOD_ROOM_FROM . ' WHERE `a`.`ended` = 0 ORDER BY `a`.`id` DESC LIMIT ' . MCC_GOD_AT_ONCE));
}

/** Those that are over, a page of them: [the stories, how many there are]. Each has `came`: what came of it in one sentence. Two questions. */
function god_room_past(int $from): array
{
    global $db;
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_god_acts` WHERE `ended` > 0', [], 0);
    return [$n === 0 ? [] : god_room_came($db->all(MCC_GOD_ROOM_LIST . ', `a`.`pic_was`, `a`.`pic_now`' . MCC_GOD_ROOM_FROM . ' WHERE `a`.`ended` > 0 ORDER BY `a`.`id` DESC LIMIT ' . MCC_GOD_ROOM_PAGE . ' OFFSET ' . max(0, $from))), $n];
}

/** What has been done to one of them, or with them, the latest first. */
function god_room_done(int $id, int $most = 12): array
{
    global $db;
    return god_room_came($db->all(MCC_GOD_ROOM_LIST . ', `a`.`pic_was`, `a`.`pic_now`' . MCC_GOD_ROOM_FROM . ' WHERE `a`.`id` IN (SELECT `id` FROM (SELECT `id` FROM `v4_god_acts` WHERE `who` = ? UNION SELECT `id` FROM `v4_god_acts` WHERE `other` = ? ORDER BY `id` DESC LIMIT ' . $most . ') AS `x`) ORDER BY `a`.`id` DESC', [$id, $id]));
}

function god_room_came(array $rows): array
{
    return array_map(function (array $r): array {
        [$was, $now] = [firm_unpack_st((string)$r['pic_was']), firm_unpack_st((string)$r['pic_now'])];
        unset($r['pic_was'], $r['pic_now']);
        $a = god_room_story($r);
        $a['came'] = $a['ended'] > 0 ? ($a['how'] === 'gone' || !$was || !$now ? ($a['how'] === 'gone' ? 'They left the city before it was over.' : '') : god_what_came($a, $was, $now)) : '';
        return $a;
    }, $rows);
}

/** One whole story: the act, `was` and `now` (as they stand this minute while it is on), `beats` and `hearts`. About eleven questions, or four when it is over. */
function god_room_act(int $id): ?array
{
    global $db;
    $r = $db->row(MCC_GOD_ROOM_LIST . ', `a`.`pic_was`, `a`.`pic_now`' . MCC_GOD_ROOM_FROM . ' WHERE `a`.`id` = ?', [$id]);
    if ($r === null) {
        return null;
    }
    [$was, $now] = [firm_unpack_st((string)$r['pic_was']), firm_unpack_st((string)$r['pic_now'])];
    unset($r['pic_was'], $r['pic_now']);
    $a = god_room_story($r);
    $a['was'] = $was;
    $a['now'] = $a['ended'] > 0 ? $now : god_picture($a['who']);
    $a['beats'] = $db->all('SELECT `b`.`at`, `b`.`kind`, `b`.`who`, `b`.`line`, `u`.`username` FROM `v4_god_beats` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`who` AND `b`.`who` > 0 WHERE `b`.`act` = ? ORDER BY `b`.`at` DESC, `b`.`id` DESC LIMIT ' . MCC_GOD_ROOM_BEATS, [$id]);
    $a['hearts'] = array_values(array_filter(god_hearts($a['who'], 24), fn (array $h): bool => (int)($h['act'] ?? 0) === $id));
    return $a;
}

/* ---- one life ---- */

/** Who somebody is, whether or not they are here: ['id', 'name', 'level', 'here', 'gender', 'starts'], or null when that is no resident at all. A player is nobody to this. */
function god_room_who(int $id): ?array
{
    global $db;
    $r = $id < 1 ? null : $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`gender`, `r`.`state`, `r`.`starts` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? AND `u`.`user_level` = 0', [$id]);
    return $r === null ? null : ['id' => $id, 'name' => resident_plain((string)$r['username']), 'level' => (int)$r['level'], 'here' => (int)$r['state'] === 1, 'gender' => (string)$r['gender'], 'starts' => (int)$r['starts']];
}

/** The columns a card of somebody is drawn from, with `u`, `r`, `g` and `c` in the query. */
const MCC_GOD_ROOM_CARD = '`u`.`userid`, `u`.`username`, `u`.`level`, `u`.`gang`, `u`.`hospital`, `u`.`jail`, `r`.`trade`, `r`.`temper`, `r`.`wins`, `r`.`losses`, `g`.`gangNAME`, `c`.`cityname`';
const MCC_GOD_ROOM_CARDS = ' LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location`';

function god_room_card(array $r): array
{
    $w = resident_words();
    return ['id' => (int)$r['userid'], 'name' => resident_plain((string)$r['username']), 'level' => (int)$r['level'], 'gang' => $r['gangNAME'] === null ? '' : resident_plain(gang_plain((string)$r['gangNAME'])), 'city' => text_from_html((string)$r['cityname']), 'trade' => (string)($w['trades'][$r['trade']][0] ?? ''),
        'temper' => (string)($w['tempers'][$r['temper']][0] ?? ''), 'hospital' => (int)$r['hospital'], 'jail' => (int)$r['jail'], 'wins' => (int)$r['wins'], 'losses' => (int)$r['losses']];
}

/** Residents in the city by what they are called, or by number: the beginning of a first name, or of a surname. Both are looked up in an index. One question. */
function god_room_find(string $text, int $most = MCC_GOD_ROOM_FOUND): array
{
    global $db;
    $text = trim($text);
    if ($text === '') {
        return [];
    }
    if (preg_match('/^#?(\d{1,9})\z/', $text, $m)) {
        return array_map(god_room_card(...), $db->all('SELECT ' . MCC_GOD_ROOM_CARD . ' FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1' . MCC_GOD_ROOM_CARDS . ' WHERE `u`.`userid` = ? AND `u`.`user_level` = 0', [(int)$m[1]]));
    }
    $like = addcslashes(resident_plain($text), '%_\\') . '%';
    $rows = $db->all('SELECT ' . MCC_GOD_ROOM_CARD . " FROM (SELECT `userid` FROM (
            (SELECT STRAIGHT_JOIN `x`.`userid`, 0 AS `by` FROM `users` AS `x` INNER JOIN `v4_residents` AS `y` ON `y`.`userid` = `x`.`userid` AND `y`.`state` = 1 WHERE `x`.`username` LIKE ? AND `x`.`user_level` = 0 ORDER BY `x`.`username` LIMIT {$most})
            UNION ALL (SELECT STRAIGHT_JOIN `l`.`userid`, 1 FROM `v4_lives` AS `l` INNER JOIN `v4_residents` AS `z` ON `z`.`userid` = `l`.`userid` AND `z`.`state` = 1 WHERE `l`.`last` LIKE ? LIMIT {$most})) AS `both` GROUP BY `userid` ORDER BY MIN(`by`), `userid` LIMIT {$most}) AS `f`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` AND `u`.`user_level` = 0 INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid`" . MCC_GOD_ROOM_CARDS, [$like, $like]);
    $found = array_map(god_room_card(...), $rows);
    $whole = array_values(array_filter($found, fn (array $p): bool => strcasecmp($p['name'], $text) === 0));
    return count($whole) === 1 ? $whole : $found;                       // somebody called just that, and nobody who only begins like it
}

/** Whoever somebody typed or picked: their number, or what to say about it. [number or 0, why, the ones it could be]. */
function god_room_named(string $text): array
{
    if (trim($text) === '') {
        return [0, 'Say who the other one is.', []];
    }
    $found = god_room_find($text);
    return match (count($found)) {
        1 => [$found[0]['id'], '', $found],
        0 => [0, 'No resident in the city goes by that.', []],
        default => [0, 'More than one of them goes by that. Pick one.', $found],
    };
}

/** Three lives worth a look: [[why, their card]]. The richest from the last count, and two out of a few dozen taken from anywhere in the city. One question, always of the same size. */
function god_room_suggest(): array
{
    global $db;
    $out = [];
    $rich = (int)(power_counted()['rich'][0][0] ?? 0);
    $rows = array_map(god_room_card(...), $db->all('SELECT ' . MCC_GOD_ROOM_CARD . ' FROM (SELECT `q`.`userid` FROM (SELECT `y`.`userid` FROM `v4_residents` AS `y` INNER JOIN (SELECT MIN(`userid`) + FLOOR(RAND() * (1 + MAX(`userid`) - MIN(`userid`))) AS `at` FROM `v4_residents`) AS `s` WHERE `y`.`userid` >= `s`.`at` ORDER BY `y`.`userid` LIMIT ' . MCC_GOD_ROOM_SAMPLE . ') AS `q` UNION SELECT ?) AS `f`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` AND `u`.`user_level` = 0 INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1' . MCC_GOD_ROOM_CARDS, [$rich]));
    $take = function (string $why, array $of) use (&$out, &$rows): void {
        if ($of) {
            $out[] = [$why, reset($of)];
            $rows = array_filter($rows, fn (array $p): bool => $p['id'] !== end($out)[1]['id']);
        }
    };
    $take('The richest of them', array_filter($rows, fn (array $p): bool => $p['id'] === $rich));
    $bad = fn (array $p): int => $p['hospital'] + $p['jail'] + 10 * max(0, $p['losses'] - $p['wins']);
    uasort($rows, fn (array $a, array $b): int => $bad($b) <=> $bad($a));
    $take('Somebody unlucky', array_filter($rows, fn (array $p): bool => $bad($p) > 0));
    uasort($rows, fn (array $a, array $b): int => [$a['gang'] !== '', $a['level']] <=> [$b['gang'] !== '', $b['level']]);
    $take('Nobody in particular', $rows);
    return $out;
}

/**
 * What can be done to one of them, by group: [group => [key => ['name', 'line', 'icon', 'heavy', 'form' => it has something to fill in, 'why' => why not now, or '']]]. No questions: it goes by what is known already, which
 * is what was done to them before ($done, god_room_done()) and whether anybody moves at all. god_bar() has the last word when it is pressed.
 */
function god_room_powers(int $id, array $done): array
{
    $now = time();
    $out = array_fill_keys(array_keys(MCC_GOD_GROUPS), []);
    foreach (god_powers() as $key => $p) {
        $why = god_room_paused() ? 'The residents are paused.' : '';
        foreach ($done as $a) {                                          // the latest comes first
            if ($why === '' && $a['who'] === $id && $a['power'] === $key) {
                $left = $a['began'] + $p['rest'] * 86400 - $now;
                $why = $a['ended'] === 0 ? 'On now.' : ($left > 0 ? 'Not again for ' . fair_left($left) . '.' : '');
                break;
            }
        }
        $out[isset($out[$p['group']]) ? $p['group'] : 'gift'][$key] = ['name' => (string)$p['name'], 'line' => (string)$p['line'], 'icon' => isset(MCC_ICONS[$p['icon']]) ? $p['icon'] : 'bolt', 'heavy' => (bool)$p['heavy'], 'form' => (bool)array_filter($p['fields']), 'why' => $why];
    }
    return array_filter($out);
}

/** Do something that may go wrong in a way nobody thought of: then nothing has been done, staff find the fault on the health page, and whoever pressed is told so in plain words. */
function god_room_try(callable $do): array
{
    return backstage($do, null) ?? ['ok' => false, 'why' => 'Something went wrong, and nothing has been changed.'];
}

/** Which view it is, what it needs, and the page of it. $get: the address. $reach: see staff_god.php. */
function god_room_page(array $get, int $who, ?array $reach, string $said, string $token): string
{
    $at = in_choice('at', ['chosen', 'book'], '', $get);
    if ($who > 0) {
        $them = god_room_who($who);
        if ($them === null) {
            return god_show_find('', [], god_room_suggest(), $said !== '' ? $said : play_outcome('info', 'Nobody of yours', 'That is no resident. A player cannot be reached from here.'));
        }
        $key = $reach[0] ?? in_str('do', 12, '', $get);
        if ($them['here'] && isset(god_powers()[$key]) && ($reach !== null || array_filter(god_powers()[$key]['fields']))) {
            return god_show_reach(god_room_reach($them, $key, $reach), $said, $token);
        }
        return god_show_life(god_room_life($them), $said, $token);
    }
    if (($act = in_int('act', 0, $get)) > 0 && ($a = god_room_act($act)) !== null) {
        return god_show_act($a, $said, $token);
    }
    if (isset($get['q'])) {
        $q = in_str('q', 60, '', $get);
        return god_show_find($q, god_room_find($q), god_room_suggest(), $said);
    }
    if ($at === 'chosen') {
        return god_show_chosen(god_room_chosen(), $said, $token);
    }
    if ($at === 'book') {
        $from = intdiv(min(100000, in_int('st', 0, $get)), MCC_GOD_ROOM_PAGE) * MCC_GOD_ROOM_PAGE;
        [$past, $n] = god_room_past($from);
        return god_show_book($past, $n, $from, $said);
    }
    $w = god_room_world();
    $on = god_room_on();
    $star = god_room_star();
    $star === null || $star['late'] = god_room_can_ask() ? god_room_late($star['id'], 4) : [];             // before the doors: they take turns, and this would be missed
    $doors = god_room_doors(god_room_says($w));
    return god_show_hub(['world' => $w, 'on' => $on, 'chosen' => $star, 'doors' => $doors], $said, $token);
}

/** What they would remember themselves, the latest first: [[at, text]]. One question, where god_life() is six. */
function god_room_late(int $id, int $most): array
{
    global $db;
    return array_map(fn (array $l): array => ['at' => (int)$l['at'], 'text' => ucfirst(resident_plain(life_past((string)$l['text'])))], $db->all('SELECT `at`, `text` FROM `v4_life_lines` WHERE `userid` = ? ORDER BY `id` DESC LIMIT ' . $most, [$id]));
}

/** The chosen one for the hub, in one question: id, name, city, days and how they are at this minute; or null. */
function god_room_star(): ?array
{
    global $db;
    $r = $db->row('SELECT `c`.`userid`, `c`.`since`, `u`.`username`, `u`.`level`, `u`.`location`, `u`.`hospital`, `u`.`jail`, `r`.`trade`, `r`.`doing`, `r`.`did_at`, `r`.`starts`, `y`.`cityname` FROM `v4_god_chosen` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid`
        INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `c`.`userid` LEFT JOIN `cities` AS `y` ON `y`.`cityid` = `u`.`location` WHERE `c`.`slot` = 1');
    if ($r === null) {
        return null;
    }
    $row = ['name' => resident_plain((string)$r['username']), 'level' => (int)$r['level'], 'location' => (int)$r['location'], 'city_name' => text_from_html((string)$r['cityname']), 'hospital' => (int)$r['hospital'], 'jail' => (int)$r['jail'], 'trade' => $r['trade'], 'doing' => $r['doing'], 'did_at' => (int)$r['did_at'], 'starts' => (int)$r['starts']];
    return ['id' => (int)$r['userid'], 'name' => $row['name'], 'city' => $row['location'], 'since' => (int)$r['since'], 'row' => $row, 'line' => 'Level ' . number_format($row['level']) . ", in {$row['city_name']}. " . rtrim(resident_doing($row), '.') . '.'];
}

/** The chosen one, or whom it could be. */
function god_room_chosen(): array
{
    global $db;
    $c = god_chosen(true);
    if ($c === null) {
        return ['c' => null, 'suggest' => god_room_suggest(), 'before' => array_map(fn (array $r): array => ['userid' => (int)$r['userid'], 'name' => $r['username'] === null ? '' : resident_plain((string)$r['username']), 'since' => (int)$r['since'], 'ended' => (int)$r['ended']],
            $db->all('SELECT `c`.`userid`, `c`.`since`, `c`.`ended`, `u`.`username` FROM `v4_god_chosen` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`slot` IS NULL ORDER BY `c`.`id` DESC LIMIT 6'))];
    }
    // how they stood at the last look, which is no older than MCC_CHOSEN_LOOK, with where and how they are at this minute over it: two questions, where god_picture() has seven
    $now = god_room_star();
    $look = $now === null ? [] : firm_unpack_st((string)$db->value('SELECT `pic` FROM `v4_god_looks` WHERE `chosen` = ? ORDER BY `at` DESC LIMIT 1', [(int)$c['id']], ''));
    $pic = $look ? $now['row'] + $look : [];
    return ['c' => $c, 'pic' => $pic, 'name' => (string)($pic['name'] ?? $c['name'] ?? 'Somebody who has left'), 'life' => god_chosen_life($c, 40), 'series' => god_chosen_series($c), 'day' => $pic ? god_day((int)$c['userid'], $pic) : ''];
}

/** What the hub knows already of the doors that are always there. null: it does not know, and does not ask. */
function god_room_says(array $w): array
{
    $n = count($w['strings']);
    $h = $w['harrow'];
    return ['staff_strings.php' => $n > 0 ? "{$n} being pulled" : '', 'staff_harrow.php' => (int)$h['asks'] . ' in the hundred. ' . rtrim((string)$h['mood'], '.'), 'staff_harrow.php?at=desk' => ($n = city_asks_waiting()) > 0 ? $n . ' asking for money' : null,
        'staff_residents.php' => god_room_paused() ? 'Standing still' : number_format($w['here']) . ' here' . (($to = (int)($GLOBALS['set']['resident_target'] ?? 0)) > $w['here'] ? ', ' . number_format($to - $w['here']) . ' on their way' : ''),
        'staff_twelve.php' => cast_on() ? god_show_n(count(cast_ids()), 'about', 'about') . ', ' . cast_dollars(cast_spent()) . ' of ' . cast_dollars(cast_cap()) . ' this month' : ''];
}

/** What the page of one life shows. */
function god_room_life(array $them): array
{
    $id = $them['id'];
    $done = god_room_done($id);
    $c = god_room_can_ask() ? god_chosen() : null;
    $see = ['who' => $them, 'done' => $done, 'pic' => [], 'hearts' => [], 'powers' => [], 'lines' => [], 'chosen' => $c !== null && (int)($c['userid'] ?? $c['id'] ?? 0) === $id];
    if ($them['here']) {
        $see = ['pic' => god_picture($id), 'hearts' => god_hearts($id, 8), 'powers' => god_room_powers($id, $done)] + $see;
        $see['lines'] = god_room_can_ask() ? god_room_late($id, 6) : [];
    }
    return $see;
}

/** One power held over one of them. $reach: what was sent and came back, or null the first time. */
function god_room_reach(array $them, string $key, ?array $reach): array
{
    $p = god_powers()[$key];
    $id = $them['id'];
    [, $sent, $typed, $could, $plan] = $reach ?? [$key, ['id' => $id, 'other' => 0, 'arg' => '', 'sum' => 0], '', [], null];
    $see = ['who' => $them, 'key' => $key, 'p' => $p, 'x' => $sent, 'typed' => $typed, 'could' => $could, 'plan' => $plan, 'options' => null, 'ideas' => [], 'vault' => 0];
    if ($plan === null) {
        if ($p['options'] !== null) {
            $offer = fn (int $other): array => (array)backstage(fn (): array => ($p['options'])(god_args($id, $other, $sent['arg'], $sent['sum'])), []);
            $see['options'] = $offer($sent['other']) ?: ($sent['other'] > 0 ? $offer(0) : []);       // nothing with that one: then the form is there for another
        }
        if (in_array('other', $p['fields'], true) && !$could) {
            foreach (['god_foe_ideas' => 'Could be set against them', 'god_pair_ideas' => 'Could be the one'] as $of => $why) {
                if (($key === 'against') === ($of === 'god_foe_ideas') || !in_array($key, ['against', 'match'], true)) {
                    foreach (function_exists($of) && god_room_can_ask() ? backstage(fn (): array => $of($id), []) : [] as $n => $name) {
                        $see['ideas'][$n] ??= [(int)$n, (string)$name, in_array($key, ['against', 'match'], true) ? '' : $why];
                    }
                }
            }
        }
        $see['vault'] = in_array('sum', $p['fields'], true) ? harrow_spend_room()['left'] : 0;
    }
    return $see;
}
