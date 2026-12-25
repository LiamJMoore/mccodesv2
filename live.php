<?php
declare(strict_types=1);
/**
 * LMCodes: the one live channel, asked by js/shell/channel.js. Read-only JSON.
 *
 *   live.php?s=SIG&w=WIRE[&hold=1]      has anything changed since SIG?
 *   ...&k=rail&r=12                     and has that part of the game moved on from 12? (the setting engine_rail_rev; for a page with data-live-key)
 *
 * {"same": true, "next": 12}                                no; ask again in that many seconds
 * {"wire": 120, "next": 1}                                  only the Wire has moved, for a page that shows it (w=)
 * {"again": true, "next": 0}                                something changed while the question was held: ask once more
 * {"sig": "...", "wire": 120, "live": {...}, "next": 1}     yes, and this is how things stand (swift_live())
 *
 * Why a held question and not server-sent events. A stream keeps one PHP worker and one database connection for as long as
 * a player has the game open, and a cheap shared host allows a couple of dozen of each for the whole site: twenty players
 * reading would shut the door on the twenty-first. Many such hosts also buffer the output, so a stream arrives in lumps or
 * not at all. A held question gets nearly the same speed, survives any proxy, and above all can be refused: only
 * LIVE_SLOTS of them are held at one time, in the whole game. Anybody after that is answered at once and told when to ask
 * again, so a busy evening makes the figures a few seconds slower and never makes a page wait.
 *
 * It is also cheap to ask. Until something has changed this file does not load the engine: a config file, a session read
 * without keeping its lock, and one look at the player's own row.
 */
const LIVE_SLOTS  = 4;       // questions held at one time, over all players. $_CONFIG['live_slots'] changes it; 0 never holds one
const LIVE_HOLD   = 20;      // seconds a question is held at most: under the usual 30-second limits
const LIVE_LOOK   = 1;       // seconds between looks while it is held
const LIVE_GRACE  = 20;      // seconds clock.php has for what is due, where it runs: MCC_CLOCK_GRACE and MCC_CLOCK_SEEN (engine/mods/Clock.php), which are not loaded here
const LIVE_SEEN   = 360;
const LIVE_NEXT   = 12;      // seconds until the next question when this one could not be held

function live_say(int $status, array $body): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
    }
    array_walk_recursive($body, function (&$v) {
        if (is_string($v) && preg_match('//u', $v) !== 1) {
            $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252');         // the game's text is not UTF-8; JSON has to be
        }
    });
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

if (is_file(__DIR__ . '/engine/gate.lock')) {
    require_once __DIR__ . '/engine/Gate.php';          // new files may be on their way in
    gate_pass();
}
require_once __DIR__ . '/lib/session.php';
require_once __DIR__ . '/engine/Questions.php';
mcc_session_start();
$me = !empty($_SESSION['loggedin']) ? (int)($_SESSION['userid'] ?? 0) : 0;
session_write_close();                       // the player's other requests must not wait for this one
if ($me <= 0) {
    live_say(401, ['ok' => false]);
}
global $_CONFIG;
require __DIR__ . '/config.php';
mysqli_report(MYSQLI_REPORT_OFF);
$my = mysqli_init();
$my->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
if (!@$my->real_connect($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database'])) {
    live_say(503, ['ok' => false]);
}

$count = questions_turn();
if ($count) {
    register_shutdown_function(static fn () => questions_note($my, 'live'));         // however it ends
}

/** How things stand, in one row: a short sign that changes when anything the shell shows has changed, and whether timed work is due. */
function live_look(mysqli $my, int $me, string $key): ?array
{
    $door = (int)($_SESSION['door_no'] ?? 0);          // another number in the row: the password has changed since this login
    $r = $my->query("SELECT CONCAT_WS('.', `money`, `crystals`, `level`, FLOOR(`exp`), `energy`, `maxenergy`, `will`, `maxwill`, `brave`, `maxbrave`, `hp`, `maxhp`, `hospital`, `jail`, `new_events`, `new_mail`, `gang`, `location`) AS `sig`,
            `fedjail` + `force_logout` + (`door_no` <> {$door}) AS `out`, (SELECT COALESCE(MAX(`id`), 0) FROM `v4_wire`) AS `wire`,
            " . ($key === '' ? '0' : "(SELECT CAST(`conf_value` AS UNSIGNED) FROM `settings` WHERE `conf_name` = 'engine_{$key}_rev' LIMIT 1)") . " AS `rev`,
            EXISTS (SELECT 1 FROM `cron_times` WHERE `name` = 'minute-1' AND `last_run` <= NOW() - INTERVAL (60 + IF((SELECT CAST(`conf_value` AS SIGNED) FROM `settings` WHERE `conf_name` = 'engine_clock_at' LIMIT 1) > " . (time() - LIVE_SEEN) . ", " . LIVE_GRACE . ", 0)) SECOND) AS `due`
        FROM `users` WHERE `userid` = {$me}");
    $row = $r instanceof mysqli_result ? $r->fetch_assoc() : null;
    return $row ?: null;
}

$sent = is_string($_GET['s'] ?? null) ? $_GET['s'] : '';
$wire = isset($_GET['w']) ? max(0, (int)$_GET['w']) : null;       // only a page that shows the Wire asks about it
$key  = is_string($_GET['k'] ?? null) && preg_match('/^[a-z]{1,12}$/D', $_GET['k']) === 1 ? $_GET['k'] : '';      // and only a page that follows something, about that
$rev  = (int)($_GET['r'] ?? 0);
$now  = live_look($my, $me, $key);
if ($now === null) {
    live_say(503, ['ok' => false]);          // no such row, or a table still being made: try again later
}
if ((int)$now['out'] > 0) {
    live_say(403, ['ok' => false]);
}
$sign  = fn (array $row): string => hash('crc32b', $row['sig'] . $me);
// timed work: the game's own clock and the residents' round (when they are not a crontab's), and news for phones
$jobs  = [];
$r     = $my->query("SELECT `conf_name`, `conf_value` FROM `settings` WHERE `conf_name` IN ('use_timestamps_over_crons', 'engine_push_due', 'engine_resident_due', 'engine_clock_at')");
while ($r instanceof mysqli_result && $row = $r->fetch_row()) {
    $jobs[$row[0]] = (int)$row[1];
}
$clock = ($jobs['use_timestamps_over_crons'] ?? 0) > 0;
$push  = time() >= ($jobs['engine_push_due'] ?? PHP_INT_MAX);
$round = $clock && time() - (($jobs['engine_clock_at'] ?? 0) > time() - LIVE_SEEN ? LIVE_GRACE : 0) >= ($jobs['engine_resident_due'] ?? PHP_INT_MAX);        // looked at once: a question that is being held does not end for it
$work  = fn (array $row): bool => $sign($row) !== $sent || ($clock && (int)$row['due'] === 1);
$moved = fn (array $row): bool => ($wire !== null && (int)$row['wire'] !== $wire) || ($key !== '' && (int)$row['rev'] !== $rev);

if (!$push && !$round && !$work($now)) {
    if ($moved($now)) {
        live_say(200, ['ok' => true, 'wire' => (int)$now['wire'], 'next' => 1] + ($key !== '' ? ['rev' => (int)$now['rev']] : []));
    }
    // nothing yet. Hold the question if there is a free slot, and this player has not got one already
    $slots = (int)($_CONFIG['live_slots'] ?? LIVE_SLOTS);
    if (PHP_SAPI === 'cli-server' && (int)getenv('PHP_CLI_SERVER_WORKERS') < 3) {
        $slots = 0;                          // PHP's own little server has one pair of hands
    }
    $held = false;
    if (isset($_GET['hold']) && $slots > 0) {
        // named locks belong to the connection: if this request dies, however it dies, its slot is free again
        $lock = function (string $name) use ($my): bool {
            $r = $my->query("SELECT GET_LOCK(CONCAT('mcc_live_{$name}_', LEFT(MD5(DATABASE()), 16)), 0)");
            return $r instanceof mysqli_result && (int)($r->fetch_row()[0] ?? 0) === 1;
        };
        if ($lock("u{$me}")) {
            $first = random_int(0, $slots - 1);
            for ($i = 0; $i < $slots && !$held; $i++) {
                $held = $lock('s' . ($first + $i) % $slots);
            }
        }
    }
    if ($held) {
        ignore_user_abort(false);
        unset($GLOBALS['mcc_gate']);         // an update need not wait for this one: it loads nothing more
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Accel-Buffering: no');
        $until = microtime(true) + LIVE_HOLD;
        while (microtime(true) < $until) {
            sleep(LIVE_LOOK);
            echo ' ';                        // allowed before JSON; and PHP only notices that the browser has gone when it writes
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            flush();
            $now = live_look($my, $me, $key);
            if ($now === null || $work($now) || $moved($now)) {
                live_say(200, ['ok' => true, 'again' => true, 'next' => 0]);        // the engine is not loaded into a process that has waited this long
            }
        }
    }
    live_say(200, ['ok' => true, 'same' => true, 'next' => $held ? 0 : LIVE_NEXT]);
}
if ($count) {
    questions_note($my, 'live');             // now, because the engine has a connection of its own
}
$my->close();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);           // the engine hears of trouble that way

// something to say, or to do: now the engine
$MCC_BOOT = 'public';
require __DIR__ . '/engine/boot.php';
session_write_close();
global $db, $set;
$userid = $me;
if (schema_behind()) {
    schema_upgrade();
}
if ($round) {
    define('MCC_ROUND_HERE', true);          // so the one-minute job leaves it to us: it would book the round, and take one turn
}
if ($clock) {
    define('SILENT_CRONS', true);            // a player who only watches still gets their energy back
    backstage(function (): void {
        require_once __DIR__ . '/crons/cronless_crons.php';
    });
}
if ($round) {
    // a tab asks for this behind the page, so nobody waits for one: but where PHP can, the answer still goes first
    clock_can_finish() ? register_shutdown_function('resident_after') : backstage(fn () => resident_round(...MCC_ROUND_LIVE));
}
if ($push) {
    // the answer first, the errand after
    register_shutdown_function(static function (): void {
        push_after();
    });
}
$row = $db->row("SELECT CONCAT_WS('.', `money`, `crystals`, `level`, FLOOR(`exp`), `energy`, `maxenergy`, `will`, `maxwill`, `brave`, `maxbrave`, `hp`, `maxhp`, `hospital`, `jail`, `new_events`, `new_mail`, `gang`, `location`) AS `sig`,
    (SELECT COALESCE(MAX(`id`), 0) FROM `v4_wire`) AS `wire` FROM `users` WHERE `userid` = ?", [$me]);
if ($row === null) {
    live_say(403, ['ok' => false]);
}
live_say(200, $sign($row) !== $sent
    ? ['ok' => true, 'sig' => $sign($row), 'wire' => (int)$row['wire'], 'live' => swift_live($me), 'next' => 1]
    : ['ok' => true, 'same' => true, 'next' => 1]);
