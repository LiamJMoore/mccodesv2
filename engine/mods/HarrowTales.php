<?php
declare(strict_types=1);

/**
 * LMCodes: what the city hears of Old Man Harrow (Harrow.php): a line on the Wire now and then, an item in the paper, something a resident says, and a cab driver. The words are in engine/harrow/words.php.
 *
 * Everything here can be read by anybody, so none of it knows anything: no figure from the vault, no name of whoever is in it, and nothing about who does the asking. What is told is what has truly happened (harrow_tale_about()),
 * by people who had it from somebody else. Until harrow_reveal() no line has a user in it. After it they may use the name, and still say only who he is in the city.
 *
 * HOW A LINE GETS ON THE WIRE. Into the residents' story book (resident_news(), kind 'harrow', by nobody), and resident_news_out() does the rest, with its manners: the residents' rest between two lines, longer on a day when
 * players have made the news. So one that is crowded out for six hours is never said, and nobody misses it. A line of nobody's is the city's own, as the powers' and the weather's are: it is in neither the players' list nor the residents'.
 * `big` is MCC_HARROW_HEARD, and one more on a line that the paper is to have as well: courier_gather() and feed_news() ask harrow_heard() which lines are his, and do not guess it from the words, which a player could borrow for a gang.
 */
const MCC_HARROW_TALE = [3 * 86400, 5 * 86400, 7 * 86400];      // seconds between two lines about him: something has happened; the same, but players have been busy; nothing has happened
const MCC_HARROW_TALE_NEWS = 4 * 86400;         // what happened longer ago is no news
const MCC_HARROW_TALE_AGAIN = 60;               // days before the same words may come back...
const MCC_HARROW_TALE_KIND = 12;                // ...and before the same sort of thing is told again. What he asks is told whenever it changes
const MCC_HARROW_PAPER = 7 * 86400;        // between two items in the paper
const MCC_HARROW_HEARD = 3;                // `big` of a line for the Wire. One more: and for the paper
const MCC_HARROW_SAYS = 50;                // of so many things a resident says in a day, one is about him
const MCC_HARROW_CABS = 25;                // and of so many cabs that stop, one has something to say
const MCC_HARROW_HIGH = [8, 12];           // under the first he asks for little, over the second for a lot
const MCC_HARROW_NAME_WORD = 'HARROW';          // what is typed to be known...
const MCC_HARROW_IS = 'is Old Man Harrow. The city has been paying him for years, and has stood next to him in queues.';       // ...and what the Wire says then, after the name

function harrow_words(): array
{
    static $words = null;
    return $words ??= require dirname(__DIR__) . '/harrow/words.php';
}

/** The lines that may still be said: without the ones that are only true of somebody nobody knows, once he is known. */
function harrow_true(array $lines, bool $known): array
{
    $lines = $known ? array_filter($lines, fn (string $l): bool => $l[0] !== '~') : $lines;
    return array_values(array_map(fn (string $l): string => ltrim($l, '~'), $lines));
}

/** A line in the marks: four letters of it are enough to know it by. */
function harrow_mark(string $line): string
{
    return 'h' . substr(md5(ltrim($line, '~')), 0, 4);
}

/* ---- the Wire ---- */

/** What has truly happened since $since, as keys of words.php, the biggest first. Nothing in it says how much, how many or who. A handful of short looks, all by index. */
function harrow_tale_about(int $since, int $now): array
{
    global $db;
    $h = harrow();
    $out = [];
    $plot = $db->row('SELECT `ended`, `took` FROM `v4_harrow_plots` ORDER BY `id` DESC LIMIT 1');
    $ended = $plot !== null && (int)$plot['ended'] > $since;
    if ($ended) {
        $out[] = (int)$plot['took'] > 0 ? 'robbed' : ($h['cap_until'] > $now ? 'terms' : 'over');
        $out[] = $h['cap_until'] > $now ? 'terms' : null;
    }
    $out[] = $h['strike'] > $now ? 'refuse' : null;
    $out[] = $h['rate_at'] > $since && $h['rate'] !== $h['rate_was'] ? ($h['rate'] > $h['rate_was'] ? 'up' : 'down') : null;
    $out[] = $plot !== null && (int)$plot['ended'] === 0 ? 'plot' : null;
    foreach (['refused' => 'no', 'obeyed' => 'signed'] as $state => $kind) {          // a Don who is a player is nobody's business
        $out[] = $db->value('SELECT 1 FROM `v4_harrow_orders` WHERE `state` = ? AND `due` > ? AND `done` > ? AND `player` = 0 LIMIT 1', [$state, $since - 2 * 86400, $since]) !== null ? $kind : null;
    }
    $out[] = $db->value("SELECT 1 FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `state` = 'refuses' LIMIT 1") !== null ? 'refuse' : null;
    return array_values(array_unique(array_filter($out)));
}

/** When the city was last told something about him by somebody else: a strike and how it ended are news at once (string_tell(), HarrowPlots.php; the city is called Harrow Cross, so it is the old man that is looked for), and what is said here waits until that has gone quiet. 0 if not lately. */
function harrow_tale_loud(int $now): int
{
    global $db;
    return (int)$db->value('SELECT MAX(`at`) FROM `v4_resident_news` WHERE `big` = 3 AND `at` > ? AND `kind` = \'power\' AND `text` LIKE \'%old man%\'', [$now - MCC_HARROW_TALE[2]], 0);
}

/** A line of that kind that has not been said for two months, or null. $said: mark => day. The same one for the same day, whoever asks. */
function harrow_tale_pick(string $kind, array $said, int $day, bool $known): ?string
{
    $lines = array_values(array_filter(harrow_true(harrow_words()['wire'][$kind], $known), fn (string $l): bool => !isset($said[harrow_mark($l)])));
    return $lines ? $lines[crc32("harrow/{$kind}/{$day}") % count($lines)] : null;
}

/**
 * Once an hour, from harrow_step(): is it time that somebody said something? At most a line in MCC_HARROW_TALE, and none about a time that nobody lived through. In the residents' marks:
 * harrow_says how much he asks for, in a word, and harrow_known whether he has a name (a profile has no query to spare to ask); harrow_told when the last line was, harrow_print when the paper had one, harrow_said which ones.
 */
function harrow_tale_hour(array &$m, int $now): void
{
    global $db;
    $h = harrow();
    $rate = harrow_rate($now);
    $m['harrow_says'] = $rate < MCC_HARROW_HIGH[0] ? 'low' : ($rate > MCC_HARROW_HIGH[1] ? 'high' : '');
    $m['harrow_known'] = $h['shown'] > 0 ? 1 : 0;
    $m['harrow_told'] = min($now, (int)($m['harrow_told'] ?? $now - MCC_HARROW_TALE[2] + 86400));       // a city that has just heard of him has a day before the first
    $rest = $now - max($m['harrow_told'], $now - $m['harrow_told'] < MCC_HARROW_TALE[0] ? 0 : harrow_tale_loud($now));
    if ($rest < MCC_HARROW_TALE[0] || $h['shown'] > $now - MCC_HARROW_TALE[0]) {      // and nobody talks over the name
        return;
    }
    $day = harrow_today($now);
    $said = array_filter((array)($m['harrow_said'] ?? []), fn (int $d): bool => $d > $day - MCC_HARROW_TALE_AGAIN);
    $known = $h['shown'] > 0;
    $line = null;
    foreach (harrow_tale_about(max($m['harrow_told'], $now - MCC_HARROW_TALE_NEWS), $now) as $kind) {
        $was = array_intersect_key($said, array_flip(array_map(harrow_mark(...), harrow_words()['wire'][$kind])));
        if ($was && !in_array($kind, ['up', 'down'], true) && max($was) > $day - MCC_HARROW_TALE_KIND) {
            continue;
        }
        if (($line = harrow_tale_pick($kind, $said, $day, $known)) !== null) {
            break;
        }
    }
    if ($line === null && $rest >= MCC_HARROW_TALE[2] && $rate > 0) {
        $line = ($known ? harrow_tale_pick('after', $said, $day, true) : null) ?? harrow_tale_pick('quiet', $said, $day, $known);
    }
    if ($line === null || ($rest < MCC_HARROW_TALE[1]
        && (int)$db->value('SELECT COUNT(*) FROM `v4_wire` AS `w` INNER JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`at` > ? AND `u`.`user_level` <> 0' . cast_not_sql(), [$now - 86400]) >= MCC_RESIDENT_LINES_BUSY[0])) {
        return;
    }
    $print = (int)($m['harrow_print'] ?? 0) <= $now - MCC_HARROW_PAPER;
    resident_news('harrow', 0, $line, 0, MCC_HARROW_HEARD + ($print ? 1 : 0));
    $m['harrow_told'] = $now;
    $m['harrow_said'] = $said + [harrow_mark($line) => $day];
    $print && $m['harrow_print'] = $now;
}

/** The lines about him that were written between two moments, or in the hours before, when the Wire may still have been waiting to have them: text => whether the paper is to have it. One query. */
function harrow_heard(int $from, int $to): array
{
    global $db;
    return array_map(fn (mixed $big): bool => (int)$big > MCC_HARROW_HEARD, array_column($db->all("SELECT `text`, `big` FROM `v4_resident_news` WHERE `big` IN (" . MCC_HARROW_HEARD . ', ' . (MCC_HARROW_HEARD + 1) . ") AND `at` >= ? AND `at` < ? AND `kind` = 'harrow'",
        [$from - MCC_RESIDENT_NEWS_OLD, $to]), 'big', 'text'));
}

/** The last few things that were said of him where anybody could read them, newest first, for his room: [['at', 'text'], ...]. Plain text. */
function harrow_whispers(int $n = 6): array
{
    global $db;
    $n = max(1, min(30, $n));
    $out = array_map(fn (array $r): array => ['at' => (int)$r['at'], 'text' => (string)$r['text']], $db->all('SELECT `at`, `text` FROM `v4_resident_news` WHERE `big` IN (' . MCC_HARROW_HEARD . ', ' . (MCC_HARROW_HEARD + 1) . ") AND `at` > ? AND `kind` IN ('harrow', 'power') AND `wired` = 1 AND (`kind` = 'harrow' OR `text` LIKE '%old man%') ORDER BY `at` DESC, `id` DESC LIMIT {$n}",
        [time() - MCC_RESIDENT_NEWS_KEEP[1]]));
    $who = harrow_shown();
    if ($who !== null) {
        $out[] = ['at' => $who['at'], 'text' => $who['name'] . ' ' . MCC_HARROW_IS];
        usort($out, fn (array $a, array $b): int => $b['at'] <=> $a['at']);
    }
    return array_slice($out, 0, $n);
}

/* ---- what people say ---- */

/** The marks as the page has them already, for pages with no query to spare: ['says' => 'low', 'high' or '', 'known' => bool]. */
function harrow_talk(): array
{
    $m = json_decode((string)($GLOBALS['set']['resident_marks'] ?? '{}'), true) ?: [];
    return ['says' => (string)($m['harrow_says'] ?? ''), 'known' => (int)($m['harrow_known'] ?? 0) === 1];
}

/**
 * What a resident says to a player today, from resident_line(): $line as it was, or once in MCC_HARROW_SAYS something about him instead. The same all day for the same two people. $line and what comes back are safe to print.
 * No query, but for the name, on such a day, once there is one.
 */
function harrow_says(array $r, int $player, string $line): string
{
    $dice = hash('sha256', 'harrow/' . date('Y-m-d') . "/{$r['userid']}/{$player}");
    if (hexdec(substr($dice, 0, 6)) % MCC_HARROW_SAYS !== 0) {
        return $line;
    }
    ['says' => $how, 'known' => $known] = harrow_talk();
    $w = harrow_words();
    $temper = isset($w['says'][$r['temper']]) ? $r['temper'] : 'cold';
    $lines = [...harrow_true($w['says'][$temper], $known), ...($how !== '' ? [...$w[$how][$temper], ...$w[$how][$temper]] : [])];
    $him = $known ? harrow_shown() : null;
    $lines = $him !== null ? [...$lines, ...$w['known']] : $lines;
    return e(ucfirst(str_replace('{him}', resident_plain((string)($him['name'] ?? '')), $lines[hexdec(substr($dice, 6, 6)) % count($lines)])));
}

/** And what comes from the front of a cab as it stops, once in MCC_HARROW_CABS, with a space before it: '' otherwise. $seed: the ride. Plain text. */
function harrow_cab(string $first, string $seed): string
{
    $n = crc32("harrow/cab/{$seed}");
    if ($n % MCC_HARROW_CABS !== 0) {
        return '';
    }
    $lines = harrow_true(harrow_words()['cab'], harrow_talk()['known']);
    return ' ' . str_replace('{D}', $first, $lines[intdiv($n, MCC_HARROW_CABS) % count($lines)]);
}

/* ---- the name ---- */

/** Who he is, if he has said so: ['at', 'userid', 'name'], or null. The name as it is today and as it was typed: e() it wherever it is shown. */
function harrow_shown(): ?array
{
    global $db;
    $h = harrow();
    if ($h['shown'] === 0) {
        return null;
    }
    $name = $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$h['shown_as']]);
    return $name === null ? null : ['at' => $h['shown'], 'userid' => $h['shown_as'], 'name' => (string)$name];
}

/**
 * He makes himself known, once and for good: $userid, who has to be the one who presses ($staff) and to have typed MCC_HARROW_NAME_WORD. Why not, or null. It is on the Wire at once and leads tomorrow's paper (courier_gather()).
 * Of two at once the second is told no: the row is asked again as it is written. Only the staff log and his own book know that anybody pressed anything.
 */
function harrow_reveal(int $userid, string $word, int $staff): ?string
{
    global $db;
    if ($userid < 1 || $userid !== $staff) {
        return 'Nobody can say it for somebody else.';
    }
    if (trim($word) !== MCC_HARROW_NAME_WORD) {
        return 'Type ' . MCC_HARROW_NAME_WORD . ', in capitals, if you mean it. It cannot be taken back.';
    }
    return string_alone(function () use ($db, $userid, $staff): ?string {
        $why = $db->transaction(function () use ($db, $userid, $staff): ?string {
            $u = $db->row('SELECT `username`, `user_level` FROM `users` WHERE `userid` = ?', [$userid]);
            if ($u === null || (int)$u['user_level'] === 0) {
                return 'There is nobody of that number who could be him.';
            }
            if ($db->exec('UPDATE `v4_harrow` SET `shown` = ?, `shown_as` = ? WHERE `id` = 1 AND `shown` = 0', [time(), $userid]) !== 1) {
                return 'The city knows already.';
            }
            wire_post('event', $userid, MCC_HARROW_IS);
            harrow_note('name', 'The city knows now: ' . $u['username'] . '.', ['who' => $userid, 'staff' => $staff]);
            function_exists('staff_log') && staff_log('Old Man Harrow: made himself known, as ' . text_from_html((string)$u['username']) . " [{$userid}]");
            return null;
        });
        harrow(true);
        return $why;
    }, 'The residents are busy. Try again in a moment.');
}
