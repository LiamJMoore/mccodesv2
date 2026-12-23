<?php
declare(strict_types=1);

/**
 * LMCodes: films. Something a player did (a fight, a big score, a race) can be put behind a link, and anybody with the link
 * sees it played back, without an account. replay.php is the picture house, films.php the projection room behind it.
 *
 * WHAT MAY BE SHOWN. A film is made only by somebody who took part, from what that player saw. What is stored holds people as
 * {0}, {1}... and their numbers in a table of their own; names are put in when somebody looks, and only if the person
 * allows it at that moment. Everybody else is a stand-in in borrowed clothes: "a grey hat". So a change of mind works at
 * once, on every film there is. Nothing about accounts, addresses or staff is ever in one, and no words a player typed.
 *
 * ANOTHER KIND. A part of the game with something worth watching adds its own, in its file in engine/mods/, in any order:
 *
 *     $GLOBALS['mcc_replay_kinds']['train'] = [            // or replay_offer('train', [...]) from a page
 *         'name' => 'A train robbery',
 *         'take' => fn (int $userid, int $ref): array|string => [      // or a sentence: why this player may not
 *             'people' => [['u' => $userid], ['u' => 7], ['name' => 'The guard']],      // 'u' a player; 'name' somebody the game made up
 *             'titles' => ['{0} and the 11:40'],           // the maker picks one. {0} is the first of the people
 *             'where' => 'The line to Saltgate',
 *             'data' => ['shots' => [['say' => '{0} is on the roof.', 'ms' => 2600, 'tone' => 'good']]]],
 *         'recent' => fn (int $userid): array => [[$ref, 'The 11:40 to Saltgate', $time]],       // for the list on films.php
 *     ];
 *
 * Words that were written down on the night hold the names of that night: put 'was' => [those names] beside the 'u', and a film that still has one in it is refused.
 * A player with 'mask' => 1 beside their 'u' is always a stand-in there: the deed is a secret, and only they may give it away. 'quiet' => a sentence
 * leaves the maker's own name out unless they ask for it, and says why.
 *
 * 'own' => 1 where the ref is each maker's own count, so that the same number means another event to somebody else.
 *
 * 'tale' => fn (array $film): array gives the same story as plain sentences, for readers who cannot see it. That much is shown as captions over the city. For a stage of its own add 'stage' => fn (array $film): string, which returns
 * what goes inside an <svg>, 1200 by 630, drawn in plain shapes with their colours written on them (the same drawing becomes the poster), and 'script' =>
 * 'js/page/replay-train.js', which sets window.MCC_FILMS.train as js/page/replay.js does for a fight ('film' => 'race' borrows one).
 * replay_link('train', $ref) is the button for the page where it happened. It asks nothing of the database.
 */
const MCC_REPLAY_DAY = 8;                  // films one player may make in a day
const MCC_REPLAY_AGAIN = 86400;            // before one that its maker took down can go up again: everybody in it is told each time
const MCC_REPLAY_KEPT = 40;                // and have up at one time
const MCC_REPLAY_MINUTE = 90;              // films or posters one visitor may ask for in a minute
/** Who stands in for somebody who has not said that they may be shown: what they are called, and their hat, band, coat, skin and hair. */
const MCC_REPLAY_STANDINS = [
    ['a grey hat', '#7C7F86', '#2A2B30', '#4A4C54', '#C99C6B', '#38241B', 0], ['a green coat', '#22332A', '#C9A95A', '#35604A', '#9A5E38', '#1C1A20', 0], ['a red scarf', '#26242B', '#B8413B', '#34323C', '#E6B092', '#74401F', 2],
    ['a camel coat', '#5A4430', '#2B1F15', '#A9814F', '#6B3F28', '#1C1A20', 0], ['a flat cap', '#6E6552', '#4B4538', '#4F4A40', '#DDB083', '#5A3A24', 2], ['a blue collar', '#263C55', '#16202E', '#3C5F86', '#84502F', '#1C1A20', 2],
    ['a brown bowler', '#5B3B24', '#24160D', '#6A5140', '#EEC7A6', '#8A3420', 0], ['a pinstripe', '#17181D', '#D9D2BF', '#2A2F42', '#AF7443', '#38241B', 0], ['a sailor off a boat', '#1B2A3A', '#CFC8B8', '#27415C', '#C68A55', '#D3AA5E', 2],
    ['a plum hat', '#5C3357', '#E3B53A', '#43283F', '#F3D9C6', '#1C1A20', 0], ['a white glove', '#1B1B20', '#EDE6D4', '#26262E', '#9A5E38', '#7E8288', 0], ['a wet raincoat', '#4F5A52', '#2B332D', '#7D8672', '#DDB083', '#5A3A24', 0],
];

$GLOBALS['mcc_replay_kinds'] ??= [];

function replay_offer(string $kind, array $how): void
{
    $GLOBALS['mcc_replay_kinds'][$kind] = $how;
}

/** A kind of film, or null. Those of this file and ReplayStage.php are there from the start. */
function replay_kind(string $kind): ?array
{
    return $GLOBALS['mcc_replay_kinds'][$kind] ?? null;
}

/** The button that leads to making a film of something, for the page it happened on. */
function replay_link(string $kind, int $ref, string $words = 'Make a film of it'): string
{
    return "<a class='btn ghost film-link' href='films.php?make=" . rawurlencode($kind) . "&amp;ref={$ref}'>{$words}</a>";
}

/** How a player is shown in other people's films: 'stand' (nobody has asked), 'name' or 'none'. [userid => ...] for a list. */
function replay_faces(array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    $out = array_fill_keys($ids, 'stand');
    if ($ids) {
        foreach ($db->all('SELECT `userid`, `shown` FROM `v4_replay_faces` WHERE `userid` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) as $r) {
            $out[(int)$r['userid']] = (string)$r['shown'];
        }
    }
    return $out;
}

function replay_face_set(int $userid, string $shown): void
{
    global $db;
    if ($shown === 'stand') {
        $db->exec('DELETE FROM `v4_replay_faces` WHERE `userid` = ?', [$userid]);
        return;
    }
    $db->run('INSERT INTO `v4_replay_faces` (`userid`, `shown`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `shown` = VALUES(`shown`)', [$userid, $shown === 'name' ? 'name' : 'none']);
}

/** A name for a link that nobody can guess: 24 letters and figures, some 140 bits. */
function replay_code(): string
{
    $out = '';
    while (strlen($out) < 24) {
        $out .= preg_replace('/[^A-Za-z0-9]/', '', base64_encode(random_bytes(24)));
    }
    return substr($out, 0, 24);
}

/** What a kind would show of this, for the page where it is made: what its 'take' says, or a sentence. */
function replay_look(int $userid, string $kind, int $ref): array|string
{
    $k = replay_kind($kind);
    if ($k === null || $ref < 1) {
        return 'There is no film in that.';
    }
    $t = ($k['take'])($userid, $ref);
    if (is_array($t) && !in_array($userid, array_map(fn (array $p): int => (int)($p['u'] ?? $p['maker'] ?? 0), $t['people']), true)) {
        return 'You were not there.';
    }
    return $t;
}

/** Make a film, or find the one there is. Its row, or why not. */
function replay_make(int $userid, string $kind, int $ref, int $title, bool $named): array|string
{
    global $db;
    $t = replay_look($userid, $kind, $ref);
    if (is_string($t)) {
        return $t;
    }
    $others = array_values(array_unique(array_filter(array_map(fn (array $p): int => (int)($p['u'] ?? 0), $t['people']), fn (int $u): bool => $u > 0 && $u !== $userid)));
    $fresh = false;
    $got = $db->transaction(function () use ($db, $userid, $kind, $ref, $title, $named, $t, $others, &$fresh): array|string {
        $fresh = false;
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);          // one at a time from one player
        $old = $db->row('SELECT * FROM `v4_replays` WHERE `maker` = ? AND `kind` = ? AND `ref` = ? FOR UPDATE', [$userid, $kind, $ref]);
        if ($old !== null && $old['down'] === '') {
            return $old;
        }
        if ($old !== null && $old['down'] !== 'maker') {
            return $old['down'] === 'staff' ? 'Staff took that one down. It stays down.' : 'Somebody in it had it taken down. It stays down.';
        }
        if ($old !== null && (int)$old['made'] > time() - MCC_REPLAY_AGAIN) {
            return 'That one was up already today. Everybody in it is told each time, so it can go up again tomorrow.';
        }
        // the same event, filmed by somebody else who was there: once one of these people has had it taken down, it stays down for all of them
        $them = $others && empty(replay_kind($kind)['own']) ? (string)$db->value("SELECT `r`.`down` FROM `v4_replay_people` AS `p` INNER JOIN `v4_replays` AS `r` ON `r`.`id` = `p`.`replay` WHERE `p`.`userid` IN (" . implode(',', $others) . ") AND `r`.`kind` = ? AND `r`.`ref` = ? AND `r`.`down` IN ('them', 'staff') LIMIT 1", [$kind, $ref], '') : '';
        if ($them !== '') {
            return $them === 'staff' ? 'Staff took a film of that down. It stays down.' : 'Somebody in it had a film of that taken down. It stays down.';
        }
        if (in_array('none', replay_faces($others), true)) {
            return 'Somebody in it does not want to be in films, not even as a stand-in.';
        }
        $now = time();
        [$today, $up] = array_values($db->row("SELECT COALESCE(SUM(`made` > ?), 0) AS `today`, COALESCE(SUM(`down` = ''), 0) AS `up` FROM `v4_replays` WHERE `maker` = ?", [$now - 86400, $userid]));
        if ((int)$today >= MCC_REPLAY_DAY || (int)$up >= MCC_REPLAY_KEPT) {
            return (int)$today >= MCC_REPLAY_DAY ? 'That is ' . MCC_REPLAY_DAY . ' in a day. The projectionist is going home. Tomorrow.' : 'You have ' . MCC_REPLAY_KEPT . ' films up. Take one down first.';
        }
        $row = ['code' => replay_code(), 'kind' => $kind, 'ref' => $ref, 'maker' => $userid, 'title' => substr((string)($t['titles'][$title] ?? $t['titles'][0]), 0, 120), 'named' => $named ? 1 : 0, 'made' => $now, 'seen' => 0, 'listed' => 0, 'down' => '', 'down_at' => 0,
            'data' => json_encode(['where' => $t['where'] ?? '', 'at' => (int)($t['at'] ?? $now), 'people' => array_map(fn (array $p): array => isset($p['name']) ? ['name' => $p['name']] + array_diff_key($p, ['u' => 1, 'maker' => 1, 'was' => 1]) : array_diff_key($p, ['u' => 1, 'maker' => 1, 'was' => 1]), $t['people']), 'show' => $t['data']], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)];
        if (replay_tells($row, $t, $userid, $named)) {
            return 'There is a name in it that has not been agreed to. It stays in the can.';
        }
        if ($old !== null) {                                 // put up again: the old link stays dead
            $db->exec('DELETE FROM `v4_replay_people` WHERE `replay` = ?', [$old['id']]);
            $db->exec('DELETE FROM `v4_replays` WHERE `id` = ?', [$old['id']]);
            $db->exec('DELETE FROM `v4_replay_posters` WHERE `replay` = ?', [$old['id']]);
        }
        $row['id'] = $db->insert('v4_replays', $row);
        foreach ($t['people'] as $n => $p) {
            if ((int)($p['u'] ?? 0) > 0) {
                $db->insert('v4_replay_people', ['replay' => $row['id'], 'n' => $n, 'userid' => (int)$p['u']]);
            }
        }
        $fresh = true;
        return $row;
    });
    if (is_array($got) && $fresh) {
        // not who made it: where that is a secret (a masked man), it stays one
        $what = lcfirst((string)(replay_kind($kind)['name'] ?? 'something'));
        foreach ($db->all('SELECT `userid` FROM `users` WHERE `user_level` > 0 AND `userid` IN (' . implode(',', $others ?: [0]) . ')') as $u) {
            event_add((int)$u['userid'], "There is a film of {$what} with you in it, for anybody who has the link. <a href='films.php?see={$got['id']}'>See it, choose how you are shown, or have it taken down</a>.");
        }
    }
    return $got;
}

/**
 * The last look before a film goes up, whatever kind it is: true if the name of a player in it stands anywhere in its words, as it is now or as it was
 * that night ('was' => [name, ...] beside their 'u'), unless it is the maker's own and they want it shown. Names belong in {0}, {1}... only.
 */
function replay_tells(array $row, array $t, int $maker, bool $named): bool
{
    global $db;
    $was = [];
    foreach ($t['people'] as $p) {
        $u = (int)($p['u'] ?? $p['maker'] ?? 0);
        if ($u > 0 && !($u === $maker && $named && isset($p['u']))) {
            $was[$u] = [...($was[$u] ?? []), ...array_map('replay_utf', $p['was'] ?? [])];
        }
    }
    if (!$was) {
        return false;
    }
    foreach ($db->all('SELECT `userid`, `username` FROM `users` WHERE `user_level` > 0 AND `userid` IN (' . implode(',', array_keys($was)) . ')') as $u) {
        $was[(int)$u['userid']][] = replay_utf((string)$u['username']);
    }
    $names = array_unique(array_filter(array_merge(...array_values($was)), fn (string $n): bool => trim($n) !== ''));
    if (!$names) {
        return false;
    }
    $words = [$row['title'], $t['where'] ?? ''];
    foreach ($t['people'] as $p) {
        isset($p['name']) && $words[] = $p['name'];
    }
    $data = $t['data'];
    array_walk_recursive($data, function (mixed $v) use (&$words): void {
        is_string($v) && $words[] = $v;
    });
    $look = '/(?<![\\p{L}\\p{N}_])(?:' . implode('|', array_map(fn (string $n): string => preg_quote($n, '/'), $names)) . ')(?![\\p{L}\\p{N}_])/u';
    $text = mb_convert_encoding(implode("\n", $words), 'UTF-8', 'UTF-8');
    return preg_match($look, $text) !== 0 || preg_match($look, html_entity_decode($text, ENT_QUOTES, 'UTF-8')) !== 0;       // a look that fails counts as a name found
}

/** A film by its link, if it is up. */
function replay_find(string $code): ?array
{
    global $db;
    return preg_match('/^[A-Za-z0-9]{24}$/', $code) ? $db->row("SELECT * FROM `v4_replays` WHERE `code` = ? AND `down` = ''", [$code]) : null;
}

/** Take a film off. $by: maker, them or staff; the caller has checked which $userid is. True if it was up. */
function replay_down(int $id, string $by): bool
{
    global $db;
    $done = $db->exec("UPDATE `v4_replays` SET `down` = ?, `down_at` = ? WHERE `id` = ? AND `down` = ''", [$by, time(), $id]) === 1;
    if ($done) {
        $db->exec('DELETE FROM `v4_replay_posters` WHERE `replay` = ?', [$id]);
    }
    return $done;
}

/** Whether this player is in a film, by its number. */
function replay_in(int $userid, int $id): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_replay_people` WHERE `replay` = ? AND `userid` = ? LIMIT 1', [$id, $userid]) !== null;
}

/** The hat a stand-in wears, the same each time for one film. */
function replay_standin(string $code, int $n): array
{
    $first = crc32($code) % count(MCC_REPLAY_STANDINS);
    [$name, $hat, $band, $coat, $skin, $hair, $kind] = MCC_REPLAY_STANDINS[($first + $n * 5) % count(MCC_REPLAY_STANDINS)];
    return ['name' => $name, 'real' => false, 'look' => ['hat' => $hat, 'band' => $band, 'coat' => $coat, 'dark' => px_mix($coat, MCC_INK, .4), 'skin' => $skin, 'hair' => $hair, 'kind' => $kind]];
}

/**
 * Films as they may be shown now, for a list of rows: two queries, or three with somebody's face in them. Each gets 'cast'
 * ([n => ['name' => plain text, 'real', 'look']]), 'title', 'where', 'at' and 'show'. Names are UTF-8, like the JSON they came with.
 */
function replay_films(array $rows): array
{
    global $db;
    if (!$rows) {
        return [];
    }
    $ids = array_map(fn (array $r): int => (int)$r['id'], $rows);
    $who = [];
    foreach ($db->all('SELECT `p`.`replay`, `p`.`n`, `p`.`userid`, `u`.`username`, `u`.`user_level`, `f`.`shown` FROM `v4_replay_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid`
                       LEFT JOIN `v4_replay_faces` AS `f` ON `f`.`userid` = `p`.`userid` WHERE `p`.`replay` IN (' . implode(',', $ids) . ')') as $p) {
        $who[(int)$p['replay']][(int)$p['n']] = $p;
        $GLOBALS['mcc_replay_shown'][(int)$p['userid']] = (string)($p['shown'] ?? 'stand');       // films.php says it again below the list
    }
    $shown = fn (array $r, ?array $p, array $x): bool => $p !== null && empty($x['mask']) && ((int)$p['userid'] === (int)$r['maker'] ? (int)$r['named'] === 1 : ((int)$p['user_level'] === 0 || $p['shown'] === 'name'));
    $faces = [];
    foreach ($rows as $r) {
        $x = json_decode((string)$r['data'], true)['people'] ?? [];
        foreach ($who[(int)$r['id']] ?? [] as $n => $p) {
            $shown($r, $p, $x[$n] ?? []) && ($faces[] = (int)$p['userid']);
        }
    }
    looks_prime($faces);
    $out = [];
    foreach ($rows as $r) {
        $d = json_decode((string)$r['data'], true) ?: [];
        $cast = [];
        foreach ($d['people'] ?? [] as $n => $x) {
            $p = $who[(int)$r['id']][$n] ?? null;
            $p !== null && !empty($x['mask']) && ($r['masked'][(int)$p['userid']] = true);
            if ($shown($r, $p, $x)) {
                $cast[$n] = ['name' => mb_convert_encoding((string)$p['username'], 'UTF-8', 'ISO-8859-1'), 'real' => true, 'look' => look_colours((int)$p['userid'])];
            } elseif (isset($x['name'])) {
                $cast[$n] = ['name' => (string)$x['name'], 'real' => true, 'look' => ($x['look'] ?? []) + replay_standin((string)$r['code'], $n + 3)['look']];
            } else {
                $cast[$n] = replay_standin((string)$r['code'], $n);
            }
            $cast[$n] += array_diff_key($x, ['name' => 1, 'look' => 1]);
        }
        $r['cast'] = $cast;
        $r['title'] = replay_say((string)$r['title'], $cast);
        $r['where'] = (string)($d['where'] ?? '');
        $r['at'] = (int)($d['at'] ?? $r['made']);
        $r['show'] = replay_say_all($d['show'] ?? [], $cast);
        unset($r['data']);
        $out[] = $r;
    }
    return $out;
}

/** Names put in where {0} and the rest stand. A stand-in at the start of a sentence gets a capital; a player's name is left alone. */
function replay_say(string $text, array $cast): string
{
    $out = (string)preg_replace_callback('/([.!?"] ?)?\{(\d{1,2})\}/', function (array $m) use ($cast): string {
        $c = $cast[(int)$m[2]] ?? ['name' => 'somebody', 'real' => false];
        return $m[1] . ($c['real'] || !($m[1] !== '') ? $c['name'] : ucfirst($c['name']));
    }, str_starts_with($text, '{') ? '.' . $text : $text);
    return str_starts_with($text, '{') ? substr($out, 1) : $out;
}

function replay_say_all(mixed $v, array $cast): mixed
{
    return is_string($v) ? replay_say($v, $cast) : (is_array($v) ? array_map(fn ($x) => replay_say_all($x, $cast), $v) : $v);
}

/** The words of a film as HTML on a page of ours. */
function replay_html(string $utf8): string
{
    return text_show(text_clean(mb_convert_encoding($utf8, 'Windows-1252', 'UTF-8')));
}

/** The address of a film, whole, for sending to somebody. */
function replay_url(string $code): string
{
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $host = preg_match('/^[A-Za-z0-9.-]+(:\d{1,5})?$/', $host) ? $host : 'localhost';
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
    return ($https ? 'https' : 'http') . "://{$host}{$dir}/replay.php?k={$code}";
}

/** What a preview or a list says under the title. */
function replay_line(array $film): string
{
    return trim($film['where'] . ', ' . date('j F Y', $film['at']), ', ');
}

/** The picture for previews: JPEG bytes, or '' where this server cannot draw. Kept, and drawn again when a name or a face in it changes. */
function replay_poster(array $film): string
{
    global $db;
    if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg') || !function_exists('simplexml_load_string')) {
        return '';
    }
    $look = md5(json_encode([MCC_POSTER_ART, $film['title'], $film['cast'], $film['where'], $GLOBALS['set']['game_name'] ?? '']) ?: '');
    $kept = $db->row('SELECT `look`, `img` FROM `v4_replay_posters` WHERE `replay` = ?', [(int)$film['id']]);
    if ($kept !== null && $kept['look'] === $look) {
        return (string)$kept['img'];
    }
    $img = poster_draw($film);
    if ($img !== '') {
        $db->run('INSERT INTO `v4_replay_posters` (`replay`, `look`, `img`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `look` = VALUES(`look`), `img` = VALUES(`img`)', [(int)$film['id'], $look, $img]);
    }
    return $img;
}

/** Whether this visitor may ask again: so many a minute from one address, which is kept only as a fingerprint, for five minutes. */
function replay_guest_ok(string $address): bool
{
    global $db, $_CONFIG;
    $minute = intdiv(time(), 60);
    $who = substr(hash_hmac('sha256', "film|{$address}", (string)($_CONFIG['code'] ?? 'guest')), 0, 32);
    $db->run('INSERT INTO `v4_api_guests` (`who`, `minute`, `calls`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `calls` = IF(`minute` = VALUES(`minute`), `calls` + 1, 1), `minute` = VALUES(`minute`)', [$who, $minute]);
    if (random_int(1, 100) === 1) {
        $db->exec('DELETE FROM `v4_api_guests` WHERE `minute` < ?', [$minute - 5]);
    }
    return (int)$db->value('SELECT `calls` FROM `v4_api_guests` WHERE `who` = ?', [$who], 0) <= MCC_REPLAY_MINUTE;
}
