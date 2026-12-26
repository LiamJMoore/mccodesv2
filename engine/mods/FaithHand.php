<?php
declare(strict_types=1);

/**
 * LMCodes: what an administrator does to what residents believe, besides answering them (FaithPrayers.php): a faith is founded, somebody becomes its prophet, something is seen in the sky (staff_faith.php).
 *
 * THE CITY NEVER HEARS WHOSE HAND IT WAS. What happened goes on the record the way everything does (faith_note()), with nobody behind it. Who did it is in v4_faith_acts and in the staff log, and only there.
 *
 * NOBODY IS MADE TO BELIEVE FOR GOOD. A founded faith begins with a preacher and a few dozen people who held with nothing much; from then on they are looked at like everybody else (faith_look()), and it
 * lives or dies by itself. A prophet has more clout for a while, and it wears off like anybody's. An omen is one row, and everybody makes of it what their creed makes of such things.
 *
 * PLAYERS are in none of it. A resident with a poster up where a player has one too cannot be made a prophet that week: clout is worth votes.
 *
 * Everything here holds the residents' lock and does the whole of it in one transaction or nothing. Locks: people, a chapel, v4_believers, a faith.
 */
const MCC_FAITH_FOUND_REST = 86400;        // seconds between two faiths that are founded
const MCC_FAITH_FOUND = [20, 60];          // believers it begins with, if there are as many who hold with nothing much...
const MCC_FAITH_FOUND_LEAST = 8;           // ...and it does not begin with fewer than this
const MCC_FAITH_FOUND_WEAK = 45;           // whoever believes less than this in what they have may be talked out of it
const MCC_FAITH_PROPHET = [25, 95, 86400]; // clout, how firmly they believe it, and seconds before the same faith has another
const MCC_FAITH_LIKELY = 8;                // people the form offers for it
const MCC_FAITH_OMENS_DAY = 3;             // omens in any 24 hours: a fourth would only be weather
const MCC_FAITH_COLOURS = ['#c2674b', '#5b8fc9', '#7fa650', '#b0689f', '#d19a3c', '#4fa3a0', '#a98467', '#7d7fc4', '#c75d76', '#8f9a4c', '#5f9e6e', '#b57f42'];
/** What can be sent: key => [what it is, 'good', 'bad', or '' for the kind that nobody can agree about]. The words are in engine/faith/hand.php. */
const MCC_FAITH_OMENS = [
    'lights' => ['Every street lamp comes on at once', 'good'],
    'bread' => ['The whole city smells of new bread', 'good'],
    'cat' => ['A white cat on the steps of the Hall', 'good'],
    'clocks' => ['All the clocks agree', 'good'],
    'starlings' => ['Starlings spell something', 'good'],
    'milk' => ['All the milk turns at noon', 'bad'],
    'crows' => ['Crows along the wires, facing one way', 'bad'],
    'fog' => ['A fog with a shape in it', 'bad'],
    'bell' => ['The bell of a chapel that was pulled down', 'bad'],
    'moon' => ['The moon comes up in the wrong place', ''],
    'rain' => ['Rain on one side of the street', ''],
];
/** Words of real religions, whole or as the beginning of one. A name with one of them in it is not for this city: the faiths here are made up, and stay so. */
const MCC_FAITH_NOT = ['god', 'gods', 'goddess', 'lord', 'lords', 'christ*', 'jesus', 'mary', 'saint*', 'st', 'holy', 'bibl*', 'gospel*', 'baptis*', 'cathol*', 'protestant*', 'anglican*', 'orthodox*', 'methodis*', 'mormon*', 'evangel*', 'quaker*', 'pope*', 'papal', 'priest*', 'bishop*', 'vatican',
    'islam*', 'muslim*', 'moslem*', 'allah*', 'muhammad*', 'mohammed*', 'mosque*', 'koran*', 'quran*', 'sharia*', 'sunni*', 'shia*', 'shiite*', 'sufi*', 'imam*', 'jihad*', 'caliph*', 'ramadan', 'mecca', 'jew', 'jews', 'jewish', 'jewry', 'juda*', 'torah*', 'talmud*', 'synagog*', 'rabbi*', 'yahweh', 'jehova*', 'zion*', 'kosher', 'kabbal*',
    'hindu*', 'krishna*', 'vishnu*', 'shiva*', 'brahm*', 'vedic', 'veda', 'vedas', 'buddh*', 'dharma*', 'zen', 'lama', 'sikh*', 'guru*', 'jain*', 'tao*', 'dao*', 'shinto*', 'confuci*', 'scientolog*', 'wicca*', 'pagan*', 'satan*', 'devil*', 'lucifer*', 'demon*', 'rastafar*', 'bahai*', 'zoroast*', 'druid*', 'voodoo*', 'vodou*',
    'church*', 'cathedral*', 'cross', 'crucif*', 'messiah*', 'apostle*', 'disciple*', 'angel*', 'heaven*', 'hell', 'amen', 'trinity', 'pentecost*', 'crusad*', 'inquisition*'];

/** What an administrator did, for their own page and the staff log. $kind: answer, refuse, sign, found, prophet, omen. $ref: the prayer, the faith or 0. In the transaction that does it. */
function faith_act(string $kind, int $ref, int $city, int $staff, string $line): void
{
    global $db;
    $db->insert('v4_faith_acts', ['at' => time(), 'kind' => $kind, 'ref' => $ref, 'city' => $city, 'staff' => $staff, 'line' => substr($line, 0, 255)]);
    function_exists('staff_log') && staff_log("Faith: {$line}");
}

/** Do the whole of something, or nothing, while the residents stand still. $do(): what was said of it. ['ok', 'said', 'why']: string_no() in there is the why. */
function faith_hand(callable $do): array
{
    global $db;
    $s = resident_settings();
    if (!$s['ready'] || $s['paused']) {
        return ['ok' => false, 'said' => '', 'why' => 'The residents are standing still. Set them going first, or nobody will make anything of it.'];
    }
    return string_alone(function () use ($db, $do): array {
        try {
            return ['ok' => true, 'said' => (string)$db->transaction($do), 'why' => null];
        } catch (DomainException $no) {
            return ['ok' => false, 'said' => '', 'why' => $no->getMessage()];
        } finally {
            faiths(true);
            faith_chapels(true);
        }
    }, ['ok' => false, 'said' => '', 'why' => 'The residents are busy. Try again in a moment.']);
}

/* ---- a new faith ---- */

/** Why a faith cannot be called this, or null. Only the word is looked at: whether it is taken is asked under the lock. */
function faith_name_bar(string $name): ?string
{
    if (!preg_match("/^[A-Za-z][A-Za-z' -]{1,38}[A-Za-z]$/", $name) || preg_match("/['-]{2}|  /", $name)) {
        return 'A name is 3 to 40 plain letters, with spaces if it needs them.';
    }
    return faith_real($name) ? 'That sounds like somebody else\'s religion. The faiths here are made up, and it is kinder that way.' : null;
}

/** Whether there is a word of a real religion in it. The name of a city of ours is not one, whatever it is called. */
function faith_real(string $text): bool
{
    foreach (preg_split('/[^a-z]+/', str_replace(array_map(strtolower(...), city_names()), '', strtolower($text)), -1, PREG_SPLIT_NO_EMPTY) as $word) {
        foreach (MCC_FAITH_NOT as $no) {
            if ($word === $no || (str_ends_with($no, '*') && str_starts_with($word, substr($no, 0, -1)))) {
                return true;
            }
        }
    }
    return false;
}

/** The colour fewest faiths have, those that are over included: the same one for the same list. */
function faith_colour_free(): string
{
    global $db;
    $has = array_count_values(array_map(fn (array $f): string => strtolower((string)$f['colour']), $db->all('SELECT `colour` FROM `v4_faiths`')));
    $by = [];
    foreach (MCC_FAITH_COLOURS as $c) {
        $by[$c] = $has[$c] ?? 0;
    }
    asort($by);
    return (string)array_key_first($by);
}

/** Who in a city might listen: residents of it who hold with nothing, or hardly, those the creed suits best first. Nobody who preaches, and nobody's prophet. Rows of userid, trade, temper, faith, belief, fits, drive. */
function faith_listeners(int $city, string $creed): array
{
    global $db;
    $held = array_flip(array_merge(array_column(faith_chapels(), 'preacher'), array_column(faiths(), 'prophet')));
    $all = [];
    foreach ($db->all('SELECT STRAIGHT_JOIN `r`.`userid`, `r`.`trade`, `r`.`temper`, COALESCE(`b`.`faith`, 0) AS `faith`, COALESCE(`b`.`belief`, 0) AS `belief` FROM `v4_residents` AS `r` LEFT JOIN `v4_believers` AS `b` ON `b`.`userid` = `r`.`userid`
        WHERE `r`.`state` = 1 AND `r`.`home` = ? AND (`b`.`userid` IS NULL OR `b`.`faith` = 0 OR `b`.`belief` < ?)', [$city, MCC_FAITH_FOUND_WEAK]) as $r) {
        $r = faith_ints($r);
        if (!isset($held[$r['userid']])) {
            $all[] = $r + ['fits' => faith_suits($creed, $r['trade'], $r['temper']) - intdiv($r['belief'], 6), 'drive' => resident_drive($r['userid'])];
        }
    }
    usort($all, fn (array $a, array $b): int => $b['fits'] <=> $a['fits'] ?: $a['userid'] <=> $b['userid']);
    return $all;
}

/**
 * Found one: it has a chapel in $city, a preacher who suits it, and a few dozen people who believed in nothing much. $prophet: a resident to stand at the head of it from the first day, or 0.
 * ['ok', 'said', 'why', 'id' => the faith].
 */
function faith_found(string $name, string $creed, string $line, int $city, int $staff, int $prophet = 0): array
{
    global $db;
    $name = trim($name);
    $line = trim((string)preg_replace('/\s+/', ' ', $line));
    $why = faith_name_bar($name) ?? match (true) {
        !isset(faith_creeds()[$creed]) => 'Say what they hold.',
        strlen($line) > 190 || preg_match('/[^\x20-\x7e]/', $line) === 1 => 'Their line is one sentence in plain letters, no longer than 190 of them.',
        faith_real($line) => 'Their line sounds like somebody else\'s religion. The faiths here are made up.',
        !isset(city_names()[$city]) => 'There is no such city.',
        default => null,
    };
    if ($why !== null) {
        return ['ok' => false, 'said' => '', 'why' => $why, 'id' => 0];
    }
    $id = 0;
    $out = faith_hand(function () use ($db, $name, $creed, $line, $city, $staff, $prophet, &$id): string {
        $now = time();
        if ($db->value("SELECT 1 FROM `v4_faith_acts` WHERE `kind` = 'found' AND `at` > ? LIMIT 1", [$now - MCC_FAITH_FOUND_REST]) !== null) {
            string_no('One a day is plenty. Let them get used to the last one first.');
        }
        if (count(faiths(true)) >= MCC_FAITH_MOST) {
            string_no('There are ' . MCC_FAITH_MOST . ' already, and nobody can remember more than that. One has to die out first.');
        }
        if ($db->value('SELECT 1 FROM `v4_faiths` WHERE `name` = ? LIMIT 1', [$name]) !== null) {
            string_no('There is one of that name, or there was.');
        }
        if (count(array_filter(faith_chapels(true), fn (array $c): bool => $c['city'] === $city)) > MCC_CHAPEL_CITY) {                     // one more than they would find room for themselves
            string_no(city_name($city) . ' has ' . (MCC_CHAPEL_CITY + 1) . ' chapels and no more rooms to let. Begin it somewhere else.');
        }
        $all = faith_listeners($city, $creed);
        $head = null;
        if ($prophet > 0) {
            $head = $db->row('SELECT `r`.`userid`, `r`.`home`, `u`.`username` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 WHERE `r`.`userid` = ? AND `r`.`state` = 1', [$prophet]);
            if ($head === null) {
                string_no('That is not a resident who is here.');
            }
            if ((int)$head['home'] !== $city) {
                string_no('Whoever is to stand at the head of it has to live where it begins.');
            }
            if (in_array($prophet, array_column(faiths(), 'prophet'), true) || in_array($prophet, array_column(faith_chapels(), 'preacher'), true)) {
                string_no('They stand at the head of something else already.');
            }
            faith_poster_bar($prophet, true);
            $all = array_values(array_filter($all, fn (array $r): bool => $r['userid'] !== $prophet));
        }
        if (count($all) < MCC_FAITH_FOUND_LEAST) {
            string_no('Everybody in ' . city_name($city) . ' is sure of something already. There is nobody there to begin it with.');
        }
        // the preacher: somebody it suits who also cannot stop talking, and who is not on a ballot with a player
        $talks = $prophet > 0 ? [] : $all;
        usort($talks, fn (array $a, array $b): int => $b['fits'] * 2 + $b['drive'] <=> $a['fits'] * 2 + $a['drive'] ?: $a['userid'] <=> $b['userid']);
        $talks = array_column(array_slice($talks, 0, 40), 'userid');
        $barred = $talks ? array_map('intval', array_column($db->all('SELECT `u`.`userid` FROM `users` AS `u` WHERE `u`.`userid` IN (' . implode(', ', $talks) . ') AND ' . faith_against_sql('`u`.`userid`', $now)), 'userid')) : [];
        $preacher = $prophet > 0 ? $prophet : (array_values(array_diff($talks, $barred))[0] ?? string_no('Everybody who could preach it there is standing for Don. Wait until it is counted.'));
        $n = MCC_FAITH_FOUND[0] + crc32("found/{$name}") % (MCC_FAITH_FOUND[1] - MCC_FAITH_FOUND[0] + 1);
        $flock = array_unique([$preacher, ...array_column(array_slice($all, 0, $n - 1), 'userid')]);
        sort($flock);
        $id = faith_new($name, $creed, $line !== '' ? $line : faith_creeds()[$creed]['holds'], faith_colour_free(), 0, $prophet);
        if ($id === 0) {
            string_no('There is no room for another, or there is one of that name.');
        }
        $chapel = faith_chapel_open($id, $city, $preacher, '', $now, 1);
        if ($chapel === 0) {
            string_no('There is no room to be had for it in ' . city_name($city) . '.');
        }
        // in the pews. They are seen again within hours like everybody else, and a lean is all that is put in the scales for them
        $db->exec('INSERT INTO `v4_believers` (`userid`, `faith`, `chapel`, `belief`, `lean`, `since`, `seen`) VALUES ' . implode(', ', array_map(fn (int $who): string => "({$who}, {$id}, {$chapel}, " . ($who === $preacher ? 95 : 50 + crc32("found/{$id}/{$who}") % 26) . ', ' . ($who === $preacher ? 40 : 25) . ", {$now}, {$now})", $flock))
            . ' ON DUPLICATE KEY UPDATE `faith` = VALUES(`faith`), `chapel` = VALUES(`chapel`), `belief` = VALUES(`belief`), `lean` = VALUES(`lean`), `since` = VALUES(`since`), `seen` = VALUES(`seen`)');
        $db->exec('UPDATE `v4_chapels` SET `souls` = ?, `fervour` = 70 WHERE `id` = ?', [count($flock), $chapel]);
        $db->exec('UPDATE `v4_faiths` SET `souls` = ? WHERE `id` = ?', [count($flock), $id]);
        $prophet > 0 && sway_give($prophet, MCC_FAITH_PROPHET[0]);
        $who = resident_plain(resident_user_name($preacher));
        faith_note('found', 3, faith_line('hand', 'found', "found/{$id}", ['faith' => $name, 'who' => $who, 'city' => city_name($city), 'n' => count($flock)]), ['city' => $city, 'faith' => $id, 'chapel' => $chapel, 'who' => $preacher]);
        life_note($preacher, 'pray', "began to preach for {$name}");
        $said = "There is a new faith in " . city_name($city) . ", {$name}, with " . count($flock) . " people in the pews. {$who} preaches.";
        faith_act('found', $id, $city, $staff, $said);
        return $said;
    });
    return $out + ['id' => $out['ok'] ? $id : 0];
}

/* ---- a prophet ---- */

/** Whether a resident is on a ballot with a player, or with somebody a player stands behind, next week's or today's: then nobody gives the resident clout, for it is worth votes. $say: stop at once and say so. */
function faith_poster_bar(int $who, bool $say = false): bool
{
    global $db;
    $met = (int)$db->value('SELECT ' . faith_against_sql((string)$who, time()), [], 0) === 1;
    if ($met && $say) {
        string_no('They are standing for Don against a player, or against somebody a player stands behind, and clout is worth votes. Wait until it is counted.');
    }
    return $met;
}

/** Up to eight people of a faith who could be its prophet: sure of it, listened to, and fond of the sound of it. Rows of userid, username, level, home, trade, temper, belief, clout, drive, preaches. One query. */
function faith_prophets_likely(int $faith): array
{
    global $db;
    if (!isset(faiths()[$faith])) {
        return [];
    }
    $preach = array_column(array_filter(faith_chapels(), fn (array $c): bool => $c['faith'] === $faith), 'id', 'preacher');
    $not = array_flip(array_column(faiths(), 'prophet'));
    $out = [];
    // the surest of them, and whoever preaches it
    foreach ($db->all('SELECT `x`.`userid`, `x`.`belief`, `u`.`username`, `u`.`level`, `r`.`home`, `r`.`trade`, `r`.`temper`, COALESCE(`s`.`clout`, 0) AS `clout` FROM ((SELECT `userid`, `belief` FROM `v4_believers` WHERE `faith` = ? ORDER BY `belief` DESC LIMIT 80)
        UNION (SELECT `userid`, `belief` FROM `v4_believers` WHERE `userid` IN (' . (implode(', ', array_filter(array_keys($preach))) ?: '0') . '))) AS `x` INNER JOIN `users` AS `u` ON `u`.`userid` = `x`.`userid` AND `u`.`user_level` = 0 INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `x`.`userid` AND `r`.`state` = 1
        LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `x`.`userid`', [$faith]) as $r) {
        $r = faith_ints($r);
        if (!isset($not[$r['userid']])) {
            $out[] = $r + ['drive' => resident_drive($r['userid']), 'preaches' => isset($preach[$r['userid']])];
        }
    }
    $weight = fn (array $r): int => $r['belief'] + $r['drive'] + min(60, $r['clout']) + ($r['preaches'] ? 40 : 0);
    usort($out, fn (array $a, array $b): int => $weight($b) <=> $weight($a) ?: $a['userid'] <=> $b['userid']);
    return array_slice($out, 0, MCC_FAITH_LIKELY);
}

/** Somebody becomes the prophet of a faith. Whoever was it before steps down; the other faiths of the city do not like it. ['ok', 'said', 'why']. */
function faith_prophet(int $faith, int $who, int $staff): array
{
    global $db;
    return faith_hand(function () use ($db, $faith, $who, $staff): string {
        $now = time();
        $f = faiths(true)[$faith] ?? null;
        if ($f === null) {
            string_no('There is no such faith any more.');
        }
        $u = $db->row('SELECT `u`.`userid`, `u`.`username`, `r`.`home`, `r`.`trade`, `r`.`temper` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 WHERE `r`.`userid` = ? AND `r`.`state` = 1', [$who]);
        if ($u === null) {
            string_no('That is not a resident who is here.');
        }
        $name = resident_plain((string)$u['username']);
        if ($f['prophet'] === $who) {
            string_no("{$name} is their prophet, and has been told so.");
        }
        foreach (faiths() as $o) {
            $o['prophet'] === $who && string_no("{$name} is the prophet of {$o['name']}. Nobody can be sure of two things at once, not for a living.");
        }
        if ($db->value("SELECT 1 FROM `v4_faith_acts` WHERE `kind` = 'prophet' AND `ref` = ? AND `at` > ? LIMIT 1", [$faith, $now - MCC_FAITH_PROPHET[2]]) !== null) {
            string_no("{$f['name']} have a new prophet since yesterday. Let this one finish a sentence.");
        }
        faith_poster_bar($who, true);
        $city = (int)$u['home'];
        $all = faith_chapels(true);
        $mine = null;
        foreach ($all as $c) {
            $mine = $c['city'] === $city && $c['faith'] === $faith ? $c : $mine;
        }
        $old = $f['prophet'];
        $was = $old > 0 ? resident_plain(resident_user_name($old)) : '';
        // whoever preached something else leaves that pulpit empty, and another rises there at its next turn
        $db->exec('UPDATE `v4_chapels` SET `preacher` = 0, `next` = ? WHERE `preacher` = ? AND `ended` = 0 AND `id` <> ?', [$now, $who, $mine['id'] ?? 0]);
        $rises = $mine !== null && $mine['preacher'] !== $who;
        if ($mine !== null) {
            faith_chapel_pulpit($mine['id'], $who, $now, false);
            faith_chapel_stir($mine['id'], 15);
        }
        $db->exec('INSERT INTO `v4_believers` (`userid`, `faith`, `chapel`, `belief`, `lean`, `since`, `seen`) VALUES (?, ?, ?, ?, 40, ?, ?) ON DUPLICATE KEY UPDATE `since` = IF(`faith` = VALUES(`faith`), `since`, VALUES(`since`)), `faith` = VALUES(`faith`), `chapel` = VALUES(`chapel`), `belief` = VALUES(`belief`), `lean` = 40, `seen` = VALUES(`seen`)',
            [$who, $faith, $mine['id'] ?? 0, MCC_FAITH_PROPHET[1], $now, $now]);
        $db->exec('UPDATE `v4_chapels` SET `strain` = GREATEST(`strain`, LEAST(100, `strain` + 6)) WHERE `city` = ? AND `ended` = 0 AND `faith` <> ?', [$city, $faith]);
        $db->exec('UPDATE `v4_faiths` SET `strain` = GREATEST(`strain`, LEAST(100, `strain` + 4)) WHERE `ended` = 0 AND `id` <> ?', [$faith]);
        $db->exec('UPDATE `v4_faiths` SET `prophet` = ? WHERE `id` = ?', [$who, $faith]);
        sway_give($who, MCC_FAITH_PROPHET[0] - ($rises ? MCC_CHAPEL_SWAY['rises'] : 0));                       // the pulpit has given them some of it
        faith_happened("prophet/{$faith}/{$who}/" . date('Y-m-d', $now), 'sign', 0, $faith, 0, 70);
        $with = ['faith' => $f['name'], 'who' => $name, 'was' => $was, 'city' => city_name($city)];
        faith_note('prophet', 3, faith_line('hand', $old > 0 ? 'prophet_after' : 'prophet', "prophet/{$faith}/{$who}", $with), ['city' => $city, 'faith' => $faith, 'chapel' => $mine['id'] ?? 0, 'who' => $who, 'other' => $old]);
        life_note($who, 'prophet', "became the prophet of {$f['name']}", $old);
        if ($old > 0) {
            faith_move($old, -10);
            life_note($old, 'pray', "stepped down as the prophet of {$f['name']}, and kept the hat", $who);
        }
        $said = "{$name} is the prophet of {$f['name']} now" . ($was !== '' ? ", and {$was} is not." : '.') . ($mine === null ? ' They have no chapel of it in ' . city_name($city) . ', so they will be doing it from a chair.' : '');
        faith_act('prophet', $faith, $city, $staff, $said);
        return $said;
    });
}

/* ---- omens ---- */

/** Something is seen, in one city or (0) in all of them. ['ok', 'said', 'why']. */
function faith_omen(string $omen, int $city, int $staff): array
{
    global $db;
    if (!isset(MCC_FAITH_OMENS[$omen]) || ($city !== 0 && !isset(city_names()[$city]))) {
        return ['ok' => false, 'said' => '', 'why' => isset(MCC_FAITH_OMENS[$omen]) ? 'There is no such city.' : 'There is no such omen.'];
    }
    return faith_hand(function () use ($db, $omen, $city, $staff): string {
        $now = time();
        $sent = (int)$db->value("SELECT COUNT(*) FROM `v4_faith_acts` WHERE `kind` = 'omen' AND `at` > ?", [$now - 86400], 0);
        if ($sent >= MCC_FAITH_OMENS_DAY) {
            string_no('Three in a day is enough: a fourth would only be weather. Come back tomorrow.');
        }
        [$name, $tone] = MCC_FAITH_OMENS[$omen];
        $id = (int)$db->value('SELECT COALESCE(MAX(`id`), 0) + 1 FROM `v4_faith_acts`', [], 1);
        faith_happened("omen/{$id}/{$omen}", $tone === '' ? 'sign' : $tone, $city, 0, 0, $tone === '' ? 60 : 100);
        $argue = 0;
        if ($tone === '') {                                              // two people, three opinions, in every chapel that saw it
            $argue = $db->exec('UPDATE `v4_chapels` SET `strain` = GREATEST(`strain`, LEAST(100, `strain` + 10)), `fervour` = LEAST(100, `fervour` + 4) WHERE `ended` = 0' . ($city > 0 ? ' AND `city` = ' . $city : ''));
        }
        faith_note('omen', 3, faith_line('hand', $omen . ($city === 0 ? '_all' : ''), "omen/{$id}", ['city' => city_name($city)]), ['city' => $city]);
        $said = $name . ($city === 0 ? ', in every city at once.' : ', in ' . city_name($city) . '.') . match ($tone) { 'good' => ' They will take it well.', 'bad' => ' They will take it badly, and some of them will enjoy that.', default => $argue > 0 ? ' It is being argued about in ' . ($argue === 1 ? 'one chapel.' : "{$argue} chapels.") : ' There is no chapel there to argue about it, so it will be done in the street.' };
        faith_act('omen', 0, $city, $staff, $said);
        return $said;
    });
}

/* ---- the door ---- */

$GLOBALS['mcc_god_doors']['faith'] = ['name' => 'Faith', 'line' => 'What the residents pray for, and what comes of it. Found a faith, name a prophet, send an omen.', 'page' => 'staff_faith.php', 'icon' => 'lamp', 'now' => function (): string {
    global $db;
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_prayers` WHERE `state` = 0 AND `ends` > ?', [faith_prayers_clock()], 0);
    return match ($n) { 0 => 'Nobody is asking for anything', 1 => 'One prayer waiting', default => number_format($n) . ' prayers waiting' };
}];
