<?php
declare(strict_types=1);

/**
 * LMCodes: notifications on a player's phone while the game is closed (Web Push).
 *
 * Off until a player asks for it. Then: only the kinds they chose, never in their quiet hours by their own clock, never
 * while they are playing, everything that has happened put into one message, and at most a few messages a day. Somebody
 * who has not been back for two weeks hears nothing more: this is a tap on the shoulder, not a leash.
 *
 * No other system has to do anything to be heard. This reads what they already write: events, mail, and the clocks in
 * engine/mods/Swift.php (swift_clock() adds one) and engine/mods/Ready.php (what comes round, each with a switch of its
 * own; `rounds` holds those, `kinds` the rest). swift_kind() decides which kind an event is.
 *
 * How it is sent. A phone's browser gives the game an address at its maker's push service and a key. The message is
 * encrypted for that key (RFC 8291) and signed with the game's own (RFC 8292), with nothing but PHP's openssl, and posted
 * to that address over https. The game's keys are made here the first time anybody asks.
 *
 * When it is sent. There is no daemon on a cheap host, so the work is done after an answer has already gone out: by the
 * live channel (live.php), by any page where PHP can finish the answer first, or by push_run.php from a crontab, which is
 * the one to use where it can be had, since a game nobody is looking at has no page loads.
 *
 * $_CONFIG['push_fake'] = 'http://127.0.0.1:1234/' sends everything there instead, for tests; 'off' sends nothing at all.
 * PHP's own development server never sends anything outside either.
 */
const PUSH_AWAY       = 300;           // seconds without a page before a player counts as gone
const PUSH_GAP        = 2700;          // seconds between two messages to one player, at least
const PUSH_PER_DAY    = [1, 3, 5];     // what a player may choose
const PUSH_FORGET     = 14 * 86400;    // away this long: no more messages until they are back
const PUSH_EVERY      = 60;            // seconds between two rounds
const PUSH_ROUND      = 8;             // players looked at in one round...
const PUSH_LONGEST    = 15;            // ...and seconds after which it begins with nobody else
const PUSH_DEVICES    = 5;             // phones a player may have
const PUSH_FAILS      = 6;             // refusals in a row before a phone is dropped
const PUSH_KEEP       = 21600;         // seconds the push service should keep trying a phone that is switched off
/** Where a message may be sent. The address comes from a player's browser, so it is believed only if it belongs to a maker's push service. */
const PUSH_SERVICES   = '~^(fcm\.googleapis\.com|([a-z0-9-]+\.)?push\.services\.mozilla\.com|([a-z0-9-]+\.)?push\.apple\.com|[a-z0-9-]+\.notify\.windows\.com)$~D';

// ---- keys, and the two standards

function push_b64(string $raw): string
{
    return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
}

function push_unb64(string $text): string
{
    return (string)base64_decode(strtr($text, '-_', '+/'), true);
}

/** A P-256 public point (65 bytes) as a key openssl can read. */
function push_point_pem(string $point): string
{
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $point;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

/** A new key pair: [the public point, 65 bytes; the private key, PEM], or null where PHP's openssl cannot make one. */
function push_new_pair(): ?array
{
    if (!function_exists('openssl_pkey_derive')) {
        return null;
    }
    $key = @openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if ($key === false || !@openssl_pkey_export($key, $pem)) {
        return null;
    }
    $ec = openssl_pkey_get_details($key)['ec'] ?? [];
    if (!isset($ec['x'], $ec['y'])) {
        return null;
    }
    return ["\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT), $pem];
}

/** The game's own keys: ['public' => as browsers want it, 'private' => PEM]. Made on first use; two requests at once end up with the same ones. */
function push_keys(): ?array
{
    global $db;
    $read = fn (): ?array => $db->row('SELECT `public`, `private`, `contact` FROM `v4_push_keys` WHERE `id` = 1');
    $keys = $read();
    if ($keys === null && ($pair = push_new_pair()) !== null) {
        $db->run('INSERT IGNORE INTO `v4_push_keys` (`id`, `public`, `private`, `contact`, `made`) VALUES (1, ?, ?, ?, ?)', [push_b64($pair[0]), $pair[1], push_contact(), time()]);
        $keys = $read();
    }
    return $keys;
}

/**
 * Encrypt a message for one phone (RFC 8291, aes128gcm). $as and $salt are given only by the test that checks this
 * against the standard's own worked example.
 */
function push_encrypt(string $plain, string $ua_public, string $auth, ?array $as = null, ?string $salt = null): ?string
{
    $as ??= push_new_pair();
    if ($as === null || strlen($ua_public) !== 65 || $ua_public[0] !== "\x04" || strlen($auth) !== 16) {
        return null;
    }
    $salt ??= random_bytes(16);
    $shared = @openssl_pkey_derive(push_point_pem($ua_public), $as[1], 32);
    if (!is_string($shared)) {
        return null;                           // not a point on the curve
    }
    $ikm   = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $ua_public . $as[0], $auth);
    $key   = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
    $sealed = openssl_encrypt($plain . "\x02", 'aes-128-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);
    return $sealed === false ? null : $salt . pack('N', 4096) . chr(65) . $as[0] . $sealed . $tag;
}

/** The game's signature for one push service (RFC 8292). It is good for that service only, and for twelve hours. */
function push_vapid(string $endpoint, array $keys, string $contact, ?int $now = null): string
{
    $u     = parse_url($endpoint);
    $claim = push_b64('{"typ":"JWT","alg":"ES256"}') . '.' . push_b64((string)json_encode(['aud' => "{$u['scheme']}://{$u['host']}", 'exp' => ($now ?? time()) + 43200, 'sub' => $contact], JSON_UNESCAPED_SLASHES));
    openssl_sign($claim, $der, $keys['private'], OPENSSL_ALGO_SHA256);
    // openssl gives the two numbers wrapped in DER; the standard wants them bare, 32 bytes each
    $at  = 3;
    $raw = '';
    for ($i = 0; $i < 2; $i++) {
        $len  = ord($der[$at]);
        $raw .= str_pad(ltrim(substr($der, $at + 1, $len), "\0"), 32, "\0", STR_PAD_LEFT);
        $at  += $len + 2;
    }
    return "vapid t={$claim}." . push_b64($raw) . ", k={$keys['public']}";
}

// ---- sending

/** Whether an address a browser gave is one messages may go to. */
function push_endpoint_ok(string $url): bool
{
    $u = parse_url($url);
    return strlen($url) <= 600 && is_array($u) && ($u['scheme'] ?? '') === 'https' && !isset($u['user']) && !isset($u['pass']) && !isset($u['port']) && !isset($u['fragment'])
        && preg_match('#^https://[A-Za-z0-9.-]+/[\x21\x24-\x3B\x3D\x3F-\x7E]*$#D', $url) === 1 && preg_match(PUSH_SERVICES, strtolower((string)($u['host'] ?? ''))) === 1;
}

/** Send one message to one phone. Gives the push service's status; 0 when it could not be reached, -1 when nothing was sent on purpose. */
function push_post(array $device, string $body, array $keys): int
{
    global $_CONFIG;
    $fake = (string)($_CONFIG['push_fake'] ?? '');
    if ($fake === 'off' || !function_exists('curl_init') || ($fake === '' && (PHP_SAPI === 'cli-server' || !push_endpoint_ok($device['endpoint'])))) {
        return -1;
    }
    $sealed = push_encrypt($body, push_unb64($device['p256dh']), push_unb64($device['auth']));
    if ($sealed === null) {
        return 410;                            // keys that cannot be used: as good as gone
    }
    $c = curl_init($fake !== '' ? $fake : $device['endpoint']);
    curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $sealed, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6,
        CURLOPT_PROTOCOLS => $fake !== '' ? CURLPROTO_HTTP : CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: ' . PUSH_KEEP, 'Urgency: normal', 'Topic: news', 'Expect:',
            'Authorization: ' . push_vapid($device['endpoint'], $keys, (string)($_CONFIG['push_contact'] ?? $keys['contact']))], $fake !== '' ? ["X-Meant-For: {$device['endpoint']}"] : [])]
        + ($fake !== '' ? [CURLOPT_PROXY => ''] : []));
    $ok = curl_exec($c);
    return $ok === false ? 0 : (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE);
}

/** Who a push service may write to about this game: its own address, noted when the keys are made. $_CONFIG['push_contact'] ('mailto:...') may say something else. */
function push_contact(): string
{
    $host = preg_replace('/[^A-Za-z0-9.-]/', '', (string)strtok((string)($_SERVER['HTTP_HOST'] ?? ''), ':'));
    return 'https://' . ($host !== '' ? substr($host, 0, 170) : 'localhost') . '/';
}

/** One message to every phone a player has. $words is ['title', 'body', 'url', 'count'], plain text. Returns how many phones took it. */
function push_send(int $userid, array $words, int $only = 0): int
{
    global $db;
    $keys = push_keys();
    if ($keys === null) {
        return 0;
    }
    $utf  = fn (string $s): string => preg_match('//u', $s) === 1 ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
    $body = (string)json_encode(['t' => $utf($words['title']), 'b' => $utf($words['body']), 'u' => $words['url'], 'n' => $words['count']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $took = 0;
    foreach ($db->all('SELECT * FROM `v4_push_devices` WHERE `userid` = ?' . ($only > 0 ? ' AND `id` = ' . $only : '') . ' ORDER BY `id` LIMIT ' . PUSH_DEVICES, [$userid]) as $d) {
        $code = push_post($d, $body, $keys);
        if ($code >= 200 && $code < 300) {
            $took++;
            $db->exec('UPDATE `v4_push_devices` SET `last_ok` = ?, `fails` = 0 WHERE `id` = ?', [time(), $d['id']]);
        } elseif ($code === 404 || $code === 410 || ($code >= 0 && (int)$d['fails'] + 1 >= PUSH_FAILS)) {
            $db->exec('DELETE FROM `v4_push_devices` WHERE `id` = ?', [$d['id']]);          // the player took the permission back, or the phone is gone
        } elseif ($code >= 0) {
            $db->exec('UPDATE `v4_push_devices` SET `fails` = `fails` + 1 WHERE `id` = ?', [$d['id']]);
        }
    }
    return $took;
}

// ---- what each player asked for

/** Everything a row of v4_push asks for, as a list. */
function push_kinds(array $p): array
{
    return array_values(array_filter(explode(',', $p['kinds'] . ',' . ($p['rounds'] ?? ''))));
}

/** A player's choices, or null if they have never made any. 'kinds' is a list. */
function push_prefs(int $userid): ?array
{
    global $db;
    $p = $db->row('SELECT * FROM `v4_push` WHERE `userid` = ?', [$userid]);
    if ($p !== null) {
        $p['kinds'] = array_values(array_intersect(push_kinds($p), array_keys(swift_kinds())));
    }
    return $p;
}

function push_zone(string $name): string
{
    try {
        return preg_match('~^[A-Za-z0-9_+/-]{1,48}$~D', $name) === 1 ? (new DateTimeZone($name))->getName() : 'UTC';
    } catch (Throwable) {
        return 'UTC';
    }
}

/** Save a player's choices. Whatever has already happened is not news: they start from now. */
function push_choose(int $userid, array $kinds, int $from, int $to, int $per_day, string $zone): void
{
    global $db;
    $rounds = implode(',', array_values(array_intersect(array_keys(ready_kinds()), $kinds)));
    $kinds = implode(',', array_values(array_intersect(array_keys(SWIFT_KINDS), $kinds)));
    $db->run("INSERT INTO `v4_push` (`userid`, `kinds`, `rounds`, `quiet_from`, `quiet_to`, `per_day`, `zone`, `clocks`, `last_event`, `last_mail`)
        VALUES (?, ?, ?, ?, ?, ?, ?, '[]', (SELECT COALESCE(MAX(`evID`), 0) FROM `events` WHERE `evUSER` = ?), (SELECT COALESCE(MAX(`mail_id`), 0) FROM `mail` WHERE `mail_to` = ?))
        ON DUPLICATE KEY UPDATE `kinds` = VALUES(`kinds`), `rounds` = VALUES(`rounds`), `quiet_from` = VALUES(`quiet_from`), `quiet_to` = VALUES(`quiet_to`), `per_day` = VALUES(`per_day`), `zone` = VALUES(`zone`),
            `clocks_for` = 0, `clock_at` = 0, `clocks` = '[]', `look_at` = 0",
        [$userid, $kinds, $rounds, min(23, $from), min(23, $to), in_array($per_day, PUSH_PER_DAY, true) ? $per_day : 3, push_zone($zone), $userid, $userid]);
}

/** Remember a phone. One phone has one owner: when somebody else logs in on it and asks, it is theirs. Gives why not, or null. */
function push_add_device(int $userid, string $endpoint, string $p256dh, string $auth, string $name): ?string
{
    global $db;
    if (!push_endpoint_ok($endpoint)) {
        return 'This browser uses a push service the game does not know.';
    }
    if (strlen(push_unb64($p256dh)) !== 65 || push_unb64($p256dh)[0] !== "\x04" || strlen(push_unb64($auth)) !== 16) {
        return 'This browser sent keys the game cannot use.';
    }
    $db->run('INSERT INTO `v4_push_devices` (`userid`, `mark`, `endpoint`, `p256dh`, `auth`, `name`, `made`) VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `p256dh` = VALUES(`p256dh`), `auth` = VALUES(`auth`), `name` = VALUES(`name`), `fails` = 0',
        [$userid, hash('sha256', $endpoint), $endpoint, $p256dh, $auth, $name, time()]);
    // the oldest go when there are too many
    $db->exec('DELETE FROM `v4_push_devices` WHERE `userid` = ? AND `id` NOT IN (SELECT `id` FROM (SELECT `id` FROM `v4_push_devices` WHERE `userid` = ? ORDER BY `id` DESC LIMIT ' . PUSH_DEVICES . ') AS `keep`)', [$userid, $userid]);
    if (push_prefs($userid) === null) {
        push_choose($userid, array_keys(array_filter(SWIFT_KINDS, fn (array $k): bool => $k[2])), 22, 8, 3, 'UTC');
    }
    return null;
}

/** What to call a phone in the list, from what its browser says about itself. */
function push_device_name(string $agent): string
{
    $on = match (true) { str_contains($agent, 'iPhone') => 'iPhone', str_contains($agent, 'iPad') => 'iPad', str_contains($agent, 'Android') => 'Android', str_contains($agent, 'Windows') => 'Windows', str_contains($agent, 'Mac OS') => 'Mac', str_contains($agent, 'Linux') => 'Linux', default => 'A device' };
    $in = match (true) { str_contains($agent, 'Edg') => 'Edge', str_contains($agent, 'Firefox') => 'Firefox', str_contains($agent, 'SamsungBrowser') => 'Samsung Internet', str_contains($agent, 'Chrome') => 'Chrome', str_contains($agent, 'Safari') => 'Safari', default => '' };
    return $on . ($in !== '' ? ", {$in}" : '');
}

/** When the quiet hours that $now falls in come to an end, or 0 if it is not a quiet hour. By the player's own clock, summer time and all. */
function push_quiet_until(int $from, int $to, string $zone, int $now): int
{
    if ($from === $to) {
        return 0;
    }
    $t    = (new DateTimeImmutable("@{$now}"))->setTimezone(new DateTimeZone(push_zone($zone)));
    $hour = (int)$t->format('G');
    if (!($from < $to ? $hour >= $from && $hour < $to : $hour >= $from || $hour < $to)) {
        return 0;
    }
    $end = $t->setTime($to, 0);
    return ($end->getTimestamp() <= $now ? $end->modify('+1 day') : $end)->getTimestamp();
}

// ---- the round

/** Call once the player has their answer: closes the connection where PHP can, then does a round if one is due. */
function push_after(): void
{
    clock_finish();
    try {
        push_round();
    } catch (Throwable $e) {
        error_log('LMCodes push: ' . $e->getMessage());
    }
}

/** Called at the end of every page (header.php). Costs nothing unless a round is due, and then only the one request that gets it. */
function push_maybe(): void
{
    global $set;
    if (time() >= (int)($set['engine_push_due'] ?? PHP_INT_MAX) && (function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request'))) {
        register_shutdown_function('push_after');
    }
}

/** Look at the players who are away and have something waiting, and tell each of them once. Returns how many were told. */
function push_round(?int $now = null): int
{
    global $db;
    $real = $now === null;
    $now ??= time();
    // one request in the whole game does this round
    if ($real && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_push_due' AND CAST(`conf_value` AS UNSIGNED) <= ?", [$now + PUSH_EVERY, $now]) !== 1) {
        return 0;
    }
    $told = 0;
    $until = microtime(true) + PUSH_LONGEST;
    // those with nothing new are left out here, by the index, so a thousand quiet phones cost one query
    $rows = $db->all('SELECT `p`.*, `u`.`laston`, `u`.`hospital`, `u`.`jail` FROM `v4_push` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid`
        WHERE `p`.`look_at` <= ? AND (`p`.`kinds` <> \'\' OR `p`.`rounds` <> \'\') AND `u`.`laston` < ? AND `u`.`laston` > ? AND `u`.`fedjail` = 0
          AND EXISTS (SELECT 1 FROM `v4_push_devices` WHERE `userid` = `p`.`userid`)
          AND (`p`.`clocks_for` <> `u`.`laston` OR (`p`.`clock_at` > 0 AND `p`.`clock_at` <= ?)
            OR (`u`.`new_events` > 0 AND EXISTS (SELECT 1 FROM `events` WHERE `evUSER` = `p`.`userid` AND `evID` > `p`.`last_event` AND `evREAD` = 0))
            OR (`u`.`new_mail` > 0 AND EXISTS (SELECT 1 FROM `mail` WHERE `mail_to` = `p`.`userid` AND `mail_id` > `p`.`last_mail` AND `mail_read` = 0)))
        ORDER BY `p`.`look_at` LIMIT ' . PUSH_ROUND, [$now, $now - PUSH_AWAY, $now - PUSH_FORGET, $now]);
    foreach ($rows as $p) {
        if ($real && microtime(true) > $until) {
            break;                               // a push service that does not answer: the rest are still to be looked at, next round
        }
        $told += push_player($p, $now) ? 1 : 0;
    }
    return $told;
}

/** One player: gather what is new, and send it as one message. Whoever moves the player's row on first is the one who sends. */
function push_player(array $p, int $now): bool
{
    global $db;
    $id    = (int)$p['userid'];
    $kinds = push_kinds($p);
    $set   = [];
    $news  = [];
    if ((int)$p['clocks_for'] !== (int)$p['laston']) {
        // they have left since the last look: note down what they are waiting for
        $clocks = array_values(array_filter(swift_clocks($id, $now), fn (array $c): bool => in_array($c['kind'], $kinds, true)));
        $have   = array_column($clocks, 'key');
        $clocks = [...$clocks, ...array_filter(ready_clocks($id, $kinds, $now), fn (array $c): bool => !in_array($c['key'], $have, true))];
        $set    = ['clocks_for' => (int)$p['laston']];
    } else {
        $clocks = json_decode((string)$p['clocks'], true) ?: [];
    }
    $quiet = push_quiet_until((int)$p['quiet_from'], (int)$p['quiet_to'], (string)$p['zone'], $now);
    $today = (new DateTimeImmutable("@{$now}"))->setTimezone(new DateTimeZone(push_zone((string)$p['zone'])));
    $sent  = $p['day'] === $today->format('Y-m-d') ? (int)$p['sent'] : 0;
    $wait  = $quiet > 0 ? $quiet : ($sent >= (int)$p['per_day'] ? $today->modify('tomorrow')->getTimestamp() : 0);

    if ($wait === 0) {
        foreach ($db->all('SELECT `evID`, `evTEXT` FROM `events` WHERE `evUSER` = ? AND `evID` > ? AND `evREAD` = 0 ORDER BY `evID` DESC LIMIT 30', [$id, (int)$p['last_event']]) as $r) {
            $set['last_event'] = max($set['last_event'] ?? 0, (int)$r['evID']);
            $kind = swift_kind((string)$r['evTEXT']);
            if (in_array($kind, $kinds, true)) {
                $news[] = ['kind' => $kind, 'text' => notify_plain((string)$r['evTEXT'], 140), 'url' => 'events.php', 'rank' => event_rank((string)$r['evTEXT'], $id)];
            }
        }
        // who wrote, never what: a phone lies face up on a table
        foreach ($db->all('SELECT `m`.`mail_id`, `m`.`mail_from`, `u`.`username` FROM `mail` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`mail_from` WHERE `m`.`mail_to` = ? AND `m`.`mail_id` > ? AND `m`.`mail_read` = 0
                           ORDER BY `m`.`mail_id` DESC LIMIT 30', [$id, (int)$p['last_mail']]) as $r) {
            $set['last_mail'] = max($set['last_mail'] ?? 0, (int)$r['mail_id']);
            if (in_array('mail', $kinds, true)) {
                $from = $r['username'] === null ? 'the city' : html_entity_decode((string)$r['username'], ENT_QUOTES, 'ISO-8859-1');
                $news["m{$r['mail_from']}"] = ['kind' => 'mail', 'text' => "A letter from {$from}.", 'url' => 'mailbox.php?with=' . (int)$r['mail_from']];
            }
        }
        $round = [];
        foreach ($clocks as $i => $c) {
            if ($c['at'] <= $now) {
                unset($clocks[$i]);
                if (isset($c['ready'])) {
                    $round[] = $c;
                    continue;
                }
                if (!in_array($c['key'], ['hospital', 'jail'], true) || (int)$p[$c['key']] <= 0) {         // unless they have been put back in since
                    $news[] = $c;
                }
            }
        }
        [$still, $later] = ready_still($id, $round, $now);               // a great deal can happen to a plan while nobody is looking
        array_push($news, ...$still);
        array_push($clocks, ...$later);
        $order = array_flip(array_keys(swift_kinds()));
        $news  = array_values($news);
        usort($news, fn (array $a, array $b): int => [$order[$a['kind']], $a['rank'] ?? 1] <=> [$order[$b['kind']], $b['rank'] ?? 1]);         // of two alike, a player's before a resident's
    }
    $clocks = array_values($clocks);
    $set   += ['clocks' => (string)json_encode($clocks), 'clock_at' => $clocks ? min(array_column($clocks, 'at')) : 0];
    $set['look_at'] = $wait > 0 ? $wait : ($news ? $now + PUSH_GAP : $now);
    if ($news) {
        $set += ['day' => $today->format('Y-m-d'), 'sent' => $sent + 1];
    }
    $mine = $db->exec('UPDATE `v4_push` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . '
        WHERE `userid` = ? AND `look_at` = ? AND `last_event` = ? AND `last_mail` = ? AND `clocks_for` = ? AND `clock_at` = ? AND `sent` = ?',
        [...array_values($set), $id, (int)$p['look_at'], (int)$p['last_event'], (int)$p['last_mail'], (int)$p['clocks_for'], (int)$p['clock_at'], (int)$p['sent']]) === 1;
    if (!$mine || !$news) {
        return false;
    }
    return push_send($id, push_words($news)) > 0;
}

/** Many things as one message: the most pressing is the title, or, when there are several, the first three are the lines under it. */
function push_words(array $news): array
{
    $n = count($news);
    if ($n === 1) {
        return ['title' => $news[0]['text'], 'body' => '', 'url' => $news[0]['url'], 'count' => 1];
    }
    $lines = array_unique(array_column(array_slice($news, 0, 3), 'text'));
    return ['title' => "{$n} things happened while you were out", 'body' => implode("\n", $lines) . ($n > 3 ? "\nAnd " . ($n - 3) . ' more.' : ''), 'url' => count(array_unique(array_column($news, 'url'))) === 1 ? $news[0]['url'] : 'index.php', 'count' => $n];
}
