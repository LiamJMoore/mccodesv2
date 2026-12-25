<?php
declare(strict_types=1);
/**
 * LMCodes: one page of the game, opened for one of the Twelve in a PHP of its own. cast_page_run() (engine/mods/CastPlay.php) starts it and reads what it says.
 *
 * It is no way in. It runs from a command line, or behind cast_door.php where the host lets no PHP start another, and for no other request from the web (and
 * engine/.htaccess hands nothing in here to anybody). It does only what it is asked, and that has to be signed with the code and the database's password in
 * config.php, and less than a minute old: whoever can sign it needs no page of the game. The page itself asks who is there exactly as it does of everybody: what it is given is a session, kept where the web's PHP does not look.
 *
 * What the page prints goes to stdout. What a browser would have been told beside it goes to stderr, as one line after the mark below: written as the very last
 * thing, so a page that says exit is heard, and one that fell over is known by the line that never came. Over the web it is the last line of the page, with a word
 * in it that only this one request was told, so nothing a player wrote can pass for it.
 */
if (!function_exists('header')) {
    /** A command line has no use for headers and does not keep them, so headers_list() is empty there: cast_child() takes PHP's own header() away, and this one remembers where a page sends them. */
    function header(string $header, bool $replace = true, int $response_code = 0): void
    {
        if (stripos($header, 'Location:') === 0) {
            $GLOBALS['mcc_cast_to'] = trim(substr($header, 9));
            $now = (int)http_response_code();
            http_response_code($response_code ?: ($now === 201 || ($now >= 300 && $now < 400) ? $now : 302));
        } elseif (preg_match('~^HTTP/\S+\s+(\d{3})~i', $header, $m) === 1) {
            http_response_code((int)$m[1]);
        } elseif ($response_code > 0) {
            http_response_code($response_code);
        }
    }
}
(static function (): void {
    $door = defined('MCC_CAST_DOOR');
    if (!$door && (!(PHP_SAPI === 'cli' || PHP_SAPI === 'cgi-fcgi') || isset($_SERVER['GATEWAY_INTERFACE']) || isset($_SERVER['REMOTE_ADDR']) || isset($_SERVER['REQUEST_METHOD']) || isset($_SERVER['HTTP_HOST']))) {
        http_response_code(404);
        exit;
    }
    $mark = '';                                                          // over the web: the word. Until it is known nothing is said at all
    $say = static function (string $line) use ($door, &$mark): void {
        if (!$door) {
            file_put_contents('php://stderr', "\n{$line}\n");
        } elseif ($mark !== '') {
            echo "\n{$mark} {$line}\n";
        }
    };
    $no = static function (string $why) use ($door, &$mark, $say): never {
        $door && $mark === '' && http_response_code(404);
        $say("MCC-CAST-NO:{$why}");
        exit(1);
    };
    $ask = $door ? (string)base64_decode($_POST['ask'], true) : getenv('MCC_CAST_ASK');
    function_exists('putenv') && putenv('MCC_CAST_ASK');
    unset($_ENV['MCC_CAST_ASK'], $_SERVER['MCC_CAST_ASK']);
    $root = dirname(__DIR__);
    [$sign, $json] = explode('.', is_string($ask) ? $ask : '', 2) + ['', ''];
    if ($json === '' || !is_file($root . '/config.php')) {
        $no('nobody asked');
    }
    $_CONFIG = [];
    require $root . '/config.php';
    $code = (string)($_CONFIG['code'] ?? '');
    $key = "cast page {$code} " . ($_CONFIG['password'] ?? '');
    unset($_CONFIG);
    $q = $code !== '' && hash_equals(hash_hmac('sha256', $json, $key), $sign) ? json_decode($json, true) : null;
    if (!is_array($q) || abs(time() - (int)($q['at'] ?? 0)) > 60) {
        $no('not signed, or not today');
    }
    if ($door) {
        $mark = preg_match('/^[a-f0-9]{32}$/D', (string)($q['mark'] ?? '')) === 1 ? $q['mark'] : $no('no mark');
        header('Cache-Control: no-store');
        header('X-MCC-Cast: gate');                                      // whoever stops here was stopped by an update
    }
    if (($q['page'] ?? '') === '') {                                     // only whether this PHP will do
        extension_loaded('mysqli') && PHP_VERSION_ID >= 80100 ? $say('MCC-CAST:' . base64_encode('{"ok":1}')) : $no('this PHP will not do');
        exit;
    }
    if (is_file(__DIR__ . '/gate.lock')) {
        require_once __DIR__ . '/Gate.php';                              // before anything of the game is read: new files may be on their way in
        gate_pass();
    }
    $door && header('X-MCC-Cast: in');
    require_once __DIR__ . '/mods/CastPlay.php';
    if (!isset(MCC_CAST_PAGES[$q['page']]) || !is_file("{$root}/{$q['page']}") || (int)$q['userid'] < 1) {
        $no('not a page for them');
    }
    set_time_limit(MCC_CAST_WAIT);
    chdir($root);
    parse_str((string)$q['get'], $_GET);                                 // both as they go in an address, so any letter survives the trip
    parse_str((string)$q['post'], $_POST);
    [$_COOKIE, $_FILES, $_REQUEST] = [[], [], $_POST + $_GET];
    $_SERVER = ['REQUEST_METHOD' => $q['method'] === 'POST' ? 'POST' : 'GET', 'SCRIPT_NAME' => "/{$q['page']}", 'PHP_SELF' => "/{$q['page']}", 'SCRIPT_FILENAME' => "{$root}/{$q['page']}", 'DOCUMENT_ROOT' => $root,
        'QUERY_STRING' => $q['get'], 'REQUEST_URI' => "/{$q['page']}" . ($q['get'] !== '' ? '?' . $q['get'] : ''), 'REMOTE_ADDR' => '', 'HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost',
        'SERVER_PORT' => '80', 'SERVER_PROTOCOL' => 'HTTP/1.1', 'HTTP_USER_AGENT' => 'The Twelve', 'REQUEST_TIME' => time(), 'REQUEST_TIME_FLOAT' => microtime(true)]
        + ($q['press'] !== '' ? ['HTTP_X_MCC_PRESS' => (string)$q['press']] : []);
    $GLOBALS['mcc_cast_page'] = "{$root}/{$q['page']}";
    define('MCC_ROUND_HERE', true);                                      // the residents have the clock for their minute, and need nobody's page

    // Their sessions: in a folder of their own, so no number of one of them opens anything on the web
    $dir = rtrim(sys_get_temp_dir(), '/') . '/mcc_cast_' . substr(hash_hmac('sha256', $root . ' ' . (function_exists('posix_geteuid') ? posix_geteuid() : ''), "cast room {$code}"), 0, 24);
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    if (!is_dir($dir) || is_link($dir) || !is_writable($dir) || (function_exists('posix_geteuid') && fileowner($dir) !== posix_geteuid())) {
        $no('there is nowhere to keep a session');
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_abort();                                                 // a host that begins one by itself
    }
    ini_set('session.save_handler', 'files');
    session_save_path($dir);
    ini_set('session.gc_probability', '0');
    ini_set('session.use_cookies', '0');                                 // nobody is there to be given one
    require_once $root . '/lib/session.php';
    $sid = (string)$q['sid'];
    if (preg_match('/^[A-Za-z0-9,-]{16,128}$/D', $sid) === 1) {
        session_id($sid);
    }
    mcc_session_start();
    if ((int)($_SESSION['userid'] ?? 0) !== (int)$q['userid']) {
        $_SESSION = [];
    }
    // what a login puts in it. The last two: which device it was, and whether they have a way back in, are questions for people
    $_SESSION = ['loggedin' => 1, 'userid' => (int)$q['userid'], 'door_no' => (int)$q['door'], 'started' => true, 'mcc_marked' => date('Y-m-d'), 'door_told' => 1] + $_SESSION;
    $sid = (string)session_id();

    $last = static function (int $again) use (&$last, $sid, $say): void {
        if ($again > 0) {                                                // behind whatever the page left for the end, and whatever that leaves
            register_shutdown_function($last, $again - 1);
            return;
        }
        if (in_array(error_get_last()['type'] ?? 0, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }
        $to = (string)($GLOBALS['mcc_cast_to'] ?? '');
        foreach (headers_list() as $line) {
            $to = stripos($line, 'Location:') === 0 ? trim(substr($line, 9)) : $to;
        }
        $line = json_encode(['status' => http_response_code() ?: 200, 'location' => mb_convert_encoding($to, 'UTF-8', 'Windows-1252'), 'sid' => session_id() ?: $sid]);
        $say('MCC-CAST:' . base64_encode((string)$line));
    };
    register_shutdown_function($last, 3);
})();
require $GLOBALS['mcc_cast_page'];
