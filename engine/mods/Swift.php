<?php
declare(strict_types=1);

/**
 * LMCodes: the game as an app. What the server does for it; the browser's half is js/shell/go.js and its neighbours.
 *
 *   One file each   The shared stylesheets go out as one file and the shared scripts as another (pack.php), kept by the
 *                   browser until one of them changes. Page styles and scripts (css/page, js/page) stay on their own.
 *   Links           js/shell/go.js fetches the next page and puts it in place of this one. With no JavaScript, or
 *                   whenever anything is out of the ordinary, a link is a link.
 *   Ahead           A page may be fetched a moment before it is asked for, but only those in SWIFT_AHEAD: just looking at
 *                   one must change nothing. The server refuses the rest, whatever the browser thinks.
 *   This device     The tab bar, the text size and calm mode belong to the phone in the player's hand, not to the
 *                   account, so they are cookies: they cost no query and work with no script. app.php sets them.
 *   Clocks          swift_clocks() is everything the player is waiting for. A new system adds its own with swift_clock().
 *   Kinds           swift_kind() sorts an event's words into the kinds a player can choose to hear about.
 */
const SWIFT_AHEAD = ['index', 'explore', 'gym', 'criminal', 'bank', 'inventory', 'job', 'shops', 'missions', 'daily', 'season', 'achievements', 'merits', 'fame', 'hospital', 'jail', 'trade', 'stocks', 'crypto',
    'lottery', 'craft', 'auction', 'stall', 'business', 'bounties', 'turf', 'yourgang', 'pet', 'home', 'record', 'store', 'crystalshop', 'forums', 'userlist', 'search', 'skills', 'story', 'wanted', 'contests',
    'education', 'under', 'backroom', 'cityhall', 'motors', 'outfit', 'still', 'loanshark', 'invest', 'marriage', 'island', 'wire', 'stories', 'newspaper', 'halloffame', 'ledger', 'preferences', 'monorail', 'itemmarket',
    'heat', 'tickets', 'gamerules', 'app'];
/** Where a link is always an ordinary link: signing in and out, staff, and files that are not pages. */
const SWIFT_WHOLE = ['logout', 'login', 'register', 'authenticate', 'api', 'art', 'pack', 'live', 'goto', 'push', 'dlarchive', 'installer', 'macro1', 'macro2', 'donator', 'donatordone'];

const SWIFT_TAB_SLOTS = 4;                          // the bar also holds Go to and Menu
/** What may go on the phone's tab bar: page => [icon, label]. The labels have to fit a sixth of a small phone. */
const SWIFT_TABS = [
    'index.php' => ['home', 'Home'], 'explore.php' => ['compass', 'Explore'], 'criminal.php' => ['mask', 'Crimes'], 'gym.php' => ['dumbbell', 'Gym'],
    'streets.php' => ['lamp', 'Streets'], 'missions.php' => ['target', 'Missions'], 'bank.php' => ['bank', 'Bank'], 'events.php' => ['bell', 'Events'],
    'mailbox.php' => ['mail', 'Mail'], 'phone.php' => ['phone', 'Phone'], 'chat.php' => ['chat', 'Chat'], 'yourgang.php' => ['users', 'Gang'],
    'inventory.php' => ['bag', 'Bag'], 'heist.php' => ['vault', 'Heists'], 'stocks.php' => ['chart', 'Stocks'], 'crypto.php' => ['chart', 'Crypto'], 'motors.php' => ['car', 'Lock-up'],
    'wanted.php' => ['crosshair', 'Wanted'], 'job.php' => ['briefcase', 'Job'], 'home.php' => ['key', 'Place'], 'season.php' => ['star', 'Season'],
];
const SWIFT_TABS_FIRST = ['index.php', 'explore.php', 'criminal.php', 'gym.php'];
const SWIFT_SIZES = ['' => 'Normal', 't1' => 'Larger', 't2' => 'Largest'];

/** What a player can choose to hear about on their phone, besides what comes round (swift_kinds()): kind => [title, words, on to begin with]. The order is the order of importance. */
const SWIFT_KINDS = [
    'fight'  => ['Somebody comes for you', 'You are attacked, robbed, busted out or have a price put on your head.', true],
    'mail'   => ['A letter', 'Another player writes to you.', true],
    'done'   => ['Something is finished', 'You are out of hospital or jail, you have arrived, a barrel or an investment is ready.', true],
    'people' => ['Somebody needs an answer', 'Your gang, a crew, a proposal, a challenge.', false],
    'money'  => ['Money moved', 'Something of yours sold, or you were outbid.', false],
    'follow' => ['Word of those you follow', 'Something became of a person, a gang or a company you follow.', false],
    'bars'   => ['A bar is full', 'Energy or brave is back to the top.', false],
];

/** Those, and one for each thing that comes round (engine/mods/Ready.php), in the same form. */
function swift_kinds(): array
{
    return SWIFT_KINDS + ready_kinds();
}

// ---- what goes in the page

/** Called first by header.php. A page asked for ahead of time is only made when looking at it changes nothing. */
function swift_open(): void
{
    if (!swift_is_ahead()) {
        return;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || ($_SERVER['QUERY_STRING'] ?? '') !== '' || !in_array(basename(ui_here(), '.php'), SWIFT_AHEAD, true)) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(204);
        exit;
    }
}

/**
 * Whether the browser is only getting this page ready. request_csrf_code() asks: a form's token is replaced each time
 * its page is drawn, so drawing one ahead would spoil the form the player is still looking at. Ahead, it is reused.
 */
function swift_is_ahead(): bool
{
    return ($_SERVER['HTTP_X_MCC_AHEAD'] ?? '') === '1' || str_contains((string)($_SERVER['HTTP_SEC_PURPOSE'] ?? ''), 'prefetch');
}

/** The classes on <html>: this device's text size and calm mode. */
function swift_html_class(): string
{
    $size = is_string($_COOKIE['mcc_text'] ?? null) && $_COOKIE['mcc_text'] !== '' && isset(SWIFT_SIZES[$_COOKIE['mcc_text']]) ? $_COOKIE['mcc_text'] : '';
    return trim($size . (($_COOKIE['mcc_calm'] ?? '') === '1' ? ' calm' : ''));
}

/**
 * Take the tags ui_css() or ui_js() made and fold the shared files into one. Whatever Ui.php lists is what is packed,
 * so a stylesheet or a script is still added in the one place it always was.
 */
function swift_pack(string $tags, string $kind): string
{
    $files = [];
    $rest = (string)preg_replace_callback("~<(?:link href|script src)='((?:css|js)/(?:shell/)?[a-z0-9_-]+\\.(?:css|js))\\?(\\d+)'[^>]*>(?:</script>)?\\n?~", function (array $m) use (&$files): string {
        $files[$m[1]] = $m[2];
        return '';
    }, $tags);
    if ($kind === 'css') {
        $files['css/swift.css'] = (string)(int)@filemtime(dirname(__DIR__, 2) . '/css/swift.css');
    }
    $src = 'pack.php?v=' . swift_pack_version($files) . '&amp;f=' . implode(',', array_keys($files));
    return ($kind === 'css' ? "<link href='{$src}' rel='stylesheet' data-pack />\n" : "<script src='{$src}' defer fetchpriority='low' data-pack></script>\n") . $rest;
}

/** @param array<string, string|int> $files path => when it last changed */
function swift_pack_version(array $files): string
{
    return hash('crc32b', json_encode(array_map('strval', $files)) . '2');
}

/** What js/shell/go.js needs to know, as attributes for <body>. */
function swift_body(): string
{
    return "data-ahead='" . implode(' ', SWIFT_AHEAD) . "' data-whole='" . implode(' ', SWIFT_WHOLE) . "' " . press_script();
}

// ---- the tab bar

/** The pages on this phone's tab bar, in order. */
function swift_tabs(): array
{
    $asked = is_string($_COOKIE['mcc_tabs'] ?? null) ? explode('.', $_COOKIE['mcc_tabs']) : [];
    $out = [];
    foreach ($asked as $page) {
        if (isset(SWIFT_TABS["{$page}.php"]) && !in_array("{$page}.php", $out, true) && is_file(dirname(__DIR__, 2) . "/{$page}.php")) {
            $out[] = "{$page}.php";
        }
    }
    foreach (SWIFT_TABS_FIRST as $page) {
        if (count($out) < SWIFT_TAB_SLOTS && !in_array($page, $out, true)) {
            $out[] = $page;
        }
    }
    return array_slice($out, 0, SWIFT_TAB_SLOTS);
}

/** The bar along the bottom of a phone, and the place the "skip to the page" link goes. */
function swift_tabbar(): string
{
    global $ir;
    $waiting = ['events.php' => (int)$ir['new_events'], 'mailbox.php' => (int)$ir['new_mail']];
    $out = '<nav class="tabbar" aria-label="Quick links">';
    foreach (swift_tabs() as $href) {
        [$icon, $label] = SWIFT_TABS[$href];
        $out .= "<a href='{$href}'" . (ui_here() === $href ? " class='on' aria-current='page'" : '') . '>' . ui_icon($icon, 22) . "<span>{$label}</span>"
            . (isset($waiting[$href]) ? "<em class='tab-n'" . ($waiting[$href] > 0 ? '' : ' hidden') . '>' . min(99, $waiting[$href]) . "<span class='sr'> new</span></em>" : '') . '</a>';
    }
    return $out . '<button type="button" data-palette hidden>' . ui_icon('search', 22) . '<span>Go to</span></button><label for="navt">' . ui_icon('menu', 22) . '<span>Menu</span></label></nav><span id="main" tabindex="-1"></span>';
}

// ---- kinds of news

/** Which of SWIFT_KINDS an event is, going by its words, or '' when it is only for the record. $text is the event as stored, or its plain words. */
function swift_kind(string $text): string
{
    $t = strtolower(html_entity_decode(strip_tags($text), ENT_QUOTES, 'ISO-8859-1'));
    return match (true) {
        str_starts_with($t, 'word of those you follow') => 'follow',
        preg_match('/^you (claimed|completed the mission|unlocked|earned|bought|used)\b/', $t) === 1 => '',
        preg_match('/\b(attacked you|mugged|knocked you out|left you|hospitali[sz]ed|picked a fight|beat you|robbed|bounty of|on your head|bust(ed)? you|bailed you|trying to bust|men came round|came down the steps|burn(ed|t) )/', $t) === 1 => 'fight',
        preg_match('/\b(you (have )?(completed|finished|arrived|graduated)|is ready|has matured|are out of)\b/', $t) === 1 => 'done',
        preg_match('/\b(bought (your|\d)|sold for|outbid|won the (auction|lottery)|you received|transferred|you were (given|paid)|nobody bid|to buy|sent you)\b/', $t) === 1 => 'money',
        preg_match('/\b(proposed|proposal|wants to|will not race|offers you|application|crew|your gang|declared war|gang|asked you over|called your name|replied to your ticket|get in there|at dice|left a comment|guest book|election|don\b)/', $t) === 1 => 'people',
        default => '',
    };
}

// ---- clocks

/** Add something a player waits for: $fn(int $userid, int $now) returns a list of ['kind', 'at' => unix, 'text' => plain words, 'url']. */
function swift_clock(callable $fn): void
{
    $GLOBALS['mcc_swift_clocks'][] = $fn;
}

/**
 * Everything running for a player that ends at a known moment, soonest first: [['key', 'kind', 'at', 'text', 'url'], ...].
 * One query, and whatever the systems that added their own need.
 */
function swift_clocks(int $userid, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $r = $db->row("SELECT `u`.`hospital`, `u`.`jail`, `u`.`energy`, `u`.`maxenergy`, `u`.`brave`, `u`.`maxbrave`, `u`.`donatordays`, `u`.`course`, `u`.`cdays`, `t`.`arrives`, `i`.`matures`,
            (SELECT MIN(`peak`) FROM `v4_barrels` WHERE `userid` = `u`.`userid` AND `state` = 'ageing' AND `peak` > ?) AS `barrel`
        FROM `users` AS `u` LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `u`.`userid` LEFT JOIN `v3_investments` AS `i` ON `i`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?", [$now, $userid]);
    if ($r === null) {
        return [];
    }
    $out = [];
    $add = function (string $key, string $kind, int $at, string $text, string $url) use (&$out, $now): void {
        if ($at > $now) {
            $out[] = ['key' => $key, 'kind' => $kind, 'at' => $at, 'text' => $text, 'url' => $url];
        }
    };
    $minute = $now - $now % 60;
    $add('hospital', 'done', (int)$r['hospital'] > 0 ? $minute + 60 * (int)$r['hospital'] : 0, 'You are out of hospital.', 'index.php');
    $add('jail', 'done', (int)$r['jail'] > 0 ? $minute + 60 * (int)$r['jail'] : 0, 'You are out of jail.', 'index.php');
    $add('trip', 'done', (int)$r['arrives'], 'You have arrived.', 'explore.php');
    $add('invest', 'done', (int)$r['matures'], 'Your investment has matured.', 'invest.php');
    $add('barrel', 'done', (int)$r['barrel'], 'A barrel is at its best.', 'still.php');
    if ((int)$r['course'] > 0 && (int)$r['cdays'] > 0) {
        $add('course', 'done', (int)strtotime('today +' . (int)$r['cdays'] . ' days', $now), 'You have finished your course.', 'education.php');
    }
    // the bars go up every five minutes, by the sums in crons/classes/CronFiveMinute.php
    foreach (['energy' => [(int)$r['maxenergy'] / ((int)$r['donatordays'] > 0 ? MCC_ENERGY_TURNS_MEMBER : MCC_ENERGY_TURNS), 'Your energy is full.', 'gym.php'], 'brave' => [(int)$r['maxbrave'] / 10 + 0.5, 'Your brave is full.', 'criminal.php']] as $bar => [$step, $text, $url]) {
        $short = (int)$r["max{$bar}"] - (int)$r[$bar];
        if ($short > 0 && $step > 0) {
            $add($bar, 'bars', $now - $now % 300 + 300 * (int)ceil($short / $step), $text, $url);
        }
    }
    foreach ($GLOBALS['mcc_swift_clocks'] ?? [] as $i => $fn) {
        foreach ($fn($userid, $now) as $c) {
            $add((string)($c['key'] ?? "more{$i}"), isset(SWIFT_KINDS[$c['kind'] ?? '']) ? $c['kind'] : 'done', (int)$c['at'], (string)$c['text'], (string)$c['url']);
        }
    }
    usort($out, fn (array $a, array $b): int => $a['at'] <=> $b['at']);
    return $out;
}

/** Everything the one live channel carries (live.php): the sidebar and the bell as api_live() gives them, each piece of news with its kind, and the clocks. */
function swift_live(int $userid): ?array
{
    $d = api_live($userid);
    if ($d === null) {
        return null;
    }
    foreach ($d['notifications']['items'] as &$i) {
        $i['kind'] = $i['type'] === 'mail' ? 'mail' : swift_kind($i['text']);
    }
    unset($i);
    $d['clocks'] = array_slice(swift_clocks($userid), 0, 8);
    $d['now'] = time();
    return $d;
}
