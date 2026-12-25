<?php
declare(strict_types=1);

/**
 * LMCodes: the outside writer. One door to Claude, an AI service, for any part of the game that wants words written.
 *
 * What comes back is words and nothing else. No caller may let it decide money, items, stats, or anything else a player can win or lose,
 * and every caller checks what it gets as it would something a stranger typed, and has words of its own for when nothing comes.
 *
 * The key is in config.php and nowhere else, never in the database, on a page or in a log:
 *     $_CONFIG['anthropic_key'] = 'sk-ant-...';
 * The address it is sent to is written here and is not a setting, so nobody who gets into the staff panel can have the key sent to them.
 *
 * Money. Before a request is made the most it could cost is written down (writer_book()), and it is refused if that would pass the month's
 * limit. The true cost replaces it afterwards. A request that dies half way therefore counts in full, and the limit holds.
 */
const MCC_WRITER_URL = 'https://api.anthropic.com/v1/messages';
const MCC_WRITER_VERSION = '2026-10-21';
/** Dollars for a million tokens in and out, which is the same as millionths of a dollar for one. Checked December 2026. */
const MCC_WRITER_MODELS = ['claude-opus-5-6' => ['Claude Opus 5.6, writes best', 4.0, 20.0], 'claude-sonnet-5-6' => ['Claude Sonnet 5.6, half the price', 2.0, 10.0], 'claude-haiku-5-5' => ['Claude Haiku 5.5, cheapest', 0.1, 0.5]];
const MCC_WRITER_MOST_CAP = 200;           // dollars a month: the owner can set no more than this
/**
 * Jobs with a purse of their own: the setting their month's limit is in, the model they always use, and the seconds they wait.
 * What they spend counts towards their own limit and no other. All other jobs share `writer_cap` and `writer_model`.
 */
const MCC_WRITER_PURSES = ['cast' => ['cap' => 'cast_cap', 'model' => 'claude-haiku-5-5', 'wait' => 25]];
const MCC_WRITER_WAIT = 45;                // seconds for the whole of a request
const MCC_WRITER_BYTES = 200000;           // an answer longer than this is dropped
const MCC_WRITER_ASK = 30000;              // and a question longer than this is not sent
const MCC_WRITER_LONG = 'there was too much to send';

function writer_model(string $job = ''): string
{
    if (isset(MCC_WRITER_PURSES[$job])) {
        return MCC_WRITER_PURSES[$job]['model'];
    }
    $m = (string)($GLOBALS['set']['writer_model'] ?? '');
    return isset(MCC_WRITER_MODELS[$m]) ? $m : array_key_first(MCC_WRITER_MODELS);
}

/** The setting a job's limit is in. */
function writer_cap_name(string $job): string
{
    return MCC_WRITER_PURSES[$job]['cap'] ?? 'writer_cap';
}

/** The month's limit for a job, in millionths of a dollar. */
function writer_cap(string $job = ''): int
{
    return max(0, min(MCC_WRITER_MOST_CAP, (int)($GLOBALS['set'][writer_cap_name($job)] ?? 0))) * 1000000;
}

/** Is there a key in config.php that is shaped like a real one? One that is not never leaves the machine. */
function writer_key_real(): bool
{
    return preg_match('/^sk-ant-[A-Za-z0-9_-]{20,250}$/D', store_setting('anthropic_key')) === 1;
}

function writer_set(string $name, string $value): void
{
    global $db;
    $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$value, $name]);
    $GLOBALS['set'][$name] = $value;
}

/** What has been spent this calendar month out of the purse a job is paid from, in millionths of a dollar. */
function writer_spent(?int $now = null, string $job = ''): int
{
    global $db;
    $own = isset(MCC_WRITER_PURSES[$job]) ? [$job] : array_keys(MCC_WRITER_PURSES);
    return (int)$db->value('SELECT COALESCE(SUM(`cost`), 0) FROM `v4_writer_log` WHERE `at` >= ? AND `job` ' . (isset(MCC_WRITER_PURSES[$job]) ? 'IN' : 'NOT IN') . ' (' . implode(', ', array_fill(0, count($own), '?')) . ')',
        [(int)strtotime(date('Y-m-01', $now ?? time())), ...$own]);
}

function writer_cost(string $model, int $in, int $out): int
{
    return (int)ceil($in * MCC_WRITER_MODELS[$model][1] + $out * MCC_WRITER_MODELS[$model][2]);
}

/** Put the most a request can cost on the month's bill. The line's number, or null when there is no room for it. One at a time, so two cannot share the last of it. */
function writer_book(string $job, string $ref, string $model, int $most): ?int
{
    global $db;
    return $db->transaction(function () use ($db, $job, $ref, $model, $most): ?int {
        $db->value('SELECT `conf_value` FROM `settings` WHERE `conf_name` = ? FOR UPDATE', [writer_cap_name($job)]);
        if (writer_spent(null, $job) + $most > writer_cap($job)) {
            return null;
        }
        return (int)$db->insert('v4_writer_log', ['at' => time(), 'job' => $job, 'ref' => $ref, 'model' => $model, 'cost' => $most]);
    });
}

/** Send it. Returns [http status, the answer as text]. Tests replace this with $GLOBALS['mcc_writer_http']. */
function writer_post(string $json, int $wait = MCC_WRITER_WAIT): array
{
    if (isset($GLOBALS['mcc_writer_http'])) {
        return ($GLOBALS['mcc_writer_http'])($json);
    }
    if (!writer_key_real() || !function_exists('curl_init')) {
        return [0, ''];
    }
    $body = '';
    $c = curl_init(MCC_WRITER_URL);
    curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $json, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => $wait, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'anthropic-version: ' . MCC_WRITER_VERSION, 'Authorization: Bearer ' . store_setting('anthropic_key')],
        CURLOPT_WRITEFUNCTION => function ($c, string $bit) use (&$body): int {
            $body .= $bit;
            return strlen($body) > MCC_WRITER_BYTES ? 0 : strlen($bit);
        }]);
    $ok = curl_exec($c);
    $status = $ok === false ? 0 : (int)curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return [$status, $status === 0 ? '' : $body];
}

/**
 * Ask for something in a fixed shape. $system: what it is to do. $data: what it is to do it with, which may hold things players typed.
 * $schema: the JSON it must answer in. $most: tokens it may use, thinking included.
 * Returns ['ok' => bool, 'data' => the answer (UTF-8) or [], 'why' => what went wrong, 'log' => the line's number, 'again' => whether it is worth another go],
 * and 'status' as well when it was sent and nothing came of it: 0 for no answer, 200 for one that is no use (Claude would not say, or ran out of room). $job says whose purse pays, and with that which model it is (MCC_WRITER_PURSES).
 * Never call this inside a transaction, nor on a page a player is waiting for.
 */
function writer_ask(string $job, string $ref, string $system, array $data, array $schema, int $most): array
{
    global $db;
    $no = fn (string $why, bool $again = false, int $log = 0): array => ['ok' => false, 'data' => [], 'why' => $why, 'log' => $log, 'again' => $again];
    if (!writer_key_real() && !isset($GLOBALS['mcc_writer_http'])) {
        return $no('there is no key in config.php');
    }
    $model = writer_model($job);
    $json = json_encode(['model' => $model, 'max_tokens' => $most, 'system' => $system, 'messages' => [['role' => 'user', 'content' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]],
        'output_config' => ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => $schema]]], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);          // an accented letter is two bytes this way, and six the other
    if (strlen($json) > MCC_WRITER_ASK) {
        return $no(MCC_WRITER_LONG);
    }
    $log = writer_book($job, $ref, $model, writer_cost($model, strlen($json), $most));           // a token is never less than a byte
    if ($log === null) {
        return $no('the month\'s limit would be passed');
    }
    [$status, $body] = writer_post($json, MCC_WRITER_PURSES[$job]['wait'] ?? MCC_WRITER_WAIT);
    $r = json_decode($body, true);
    $r = is_array($r) ? $r : [];
    $use = is_array($r['usage'] ?? null) ? $r['usage'] : null;
    $end = function (string $state, string $note) use ($db, $log, $use, $model, $status): void {
        $in = (int)($use['input_tokens'] ?? 0) + (int)($use['cache_creation_input_tokens'] ?? 0) + (int)($use['cache_read_input_tokens'] ?? 0);
        $out = (int)($use['output_tokens'] ?? 0);
        // told what it used: that. Refused before it began: nothing. Not known (it was cut off): what was put down for it stands
        $cost = $use !== null ? writer_cost($model, max(0, $in), max(0, $out)) : ($status >= 400 ? 0 : null);
        $db->exec('UPDATE `v4_writer_log` SET `took` = ?, `gave` = ?, `cost` = COALESCE(?, `cost`), `state` = ?, `note` = ? WHERE `id` = ?', [max(0, $in), max(0, $out), $cost, $state, substr($note, 0, 120), $log]);
    };
    if ($status !== 200) {
        $kind = is_string($r['error']['type'] ?? null) && preg_match('/^[a-z_]{1,40}$/D', $r['error']['type']) ? $r['error']['type'] : '';
        $why = $status === 0 ? 'no answer came' : "refused with {$status}" . ($kind !== '' ? " ({$kind})" : '');
        $end('failed', $why);
        return ['status' => $status] + $no($why, $status === 0 || $status === 429 || $status >= 500, $log);
    }
    $stop = is_string($r['stop_reason'] ?? null) ? $r['stop_reason'] : '';
    $text = '';
    foreach (is_array($r['content'] ?? null) ? $r['content'] : [] as $part) {
        $text .= is_array($part) && ($part['type'] ?? '') === 'text' && is_string($part['text'] ?? null) ? $part['text'] : '';
    }
    $out = json_decode($text, true);
    if ($stop !== 'end_turn' || !is_array($out)) {
        $why = $stop !== 'end_turn' ? 'it stopped early' . (preg_match('/^[a-z_]{1,40}$/D', $stop) ? " ({$stop})" : '') : 'the answer could not be read';
        $end('failed', $why);
        return ['status' => 200] + $no($why, true, $log);
    }
    $end('done', '');
    return ['ok' => true, 'data' => $out, 'why' => '', 'log' => $log, 'again' => false];
}

/** The caller has looked at an answer and will not use it. */
function writer_reject(int $log, string $why): void
{
    global $db;
    $db->exec("UPDATE `v4_writer_log` SET `state` = 'binned', `note` = ? WHERE `id` = ?", [substr($why, 0, 120), $log]);
}

/** The game's text (Windows-1252, with numbers for anything else) as the outside world writes it. */
function writer_out(string $text): string
{
    return html_entity_decode(mb_convert_encoding($text, 'UTF-8', 'Windows-1252'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** And back: plain quotation marks, no dashes the paper does not use, and numbers for whatever latin1 has no room for. */
function writer_in(string $text): string
{
    if (!mb_check_encoding($text, 'UTF-8')) {
        return '';
    }
    $text = (string)preg_replace(['/\s*[\x{2013}\x{2014}\x{2015}]\s*/u', '/[\x{2018}\x{2019}\x{02BC}]/u', '/[\x{201C}\x{201D}]/u', '/\x{2026}/u', '/[\p{Cc}\p{Cf}\p{Zs}\p{Zl}\p{Zp}]+/u'], [', ', "'", '"', '...', ' '], $text);
    return trim((string)preg_replace_callback('/[^\x00-\x7F]/u', fn (array $m): string => '&#' . mb_ord($m[0], 'UTF-8') . ';', $text));
}
