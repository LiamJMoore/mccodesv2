<?php
declare(strict_types=1);

/**
 * What the pages where people talk share: text players type, times, and rows of people.
 *
 * Text. The pages are ISO-8859-1, so a browser sends anything outside it (an emoji, Greek, Polish) as a numeric
 * entity: &#128512;. text_clean() turns everything that is not plain ASCII into that one form before it is stored, so it
 * survives whatever character set the database speaks. text_show() escapes the text and then lets only those entities
 * back through, so an emoji shows as an emoji and nothing a player types can become a tag.
 */
const MCC_REPORT_MAX = 500;               // characters a player may write in a report

/** May this character number be shown? Not the control characters, nor the ones that reverse or hide the text around them. */
function text_entity_ok(int $n): bool
{
    return $n >= 160 && $n <= 0x10FFFF && !($n >= 0xD800 && $n <= 0xDFFF) && !in_array($n, [0x200B, 0x200E, 0x200F, 0x2060, 0xFEFF, 0xFFFE, 0xFFFF], true)
        && !($n >= 0x202A && $n <= 0x202E) && !($n >= 0x2066 && $n <= 0x2069);
}

/** Text as a player typed it, made ready to store: plain ASCII, with numeric entities for the rest. NOT yet safe to print: use text_show(). */
function text_clean(string $text, bool $lines = false): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = (string)preg_replace($lines ? '/[\x00-\x09\x0B-\x1F\x7F]/' : '/[\x00-\x1F\x7F]+/', ' ', $text);
    $text = (string)preg_replace_callback('/[\x80-\xFF]/', fn (array $m): string => '&#' . mb_ord(mb_convert_encoding($m[0], 'UTF-8', 'Windows-1252'), 'UTF-8') . ';', $text);
    $text = (string)preg_replace_callback('/&#(\d{3,8});/', fn (array $m): string => (int)$m[1] < 160 || text_entity_ok((int)$m[1]) ? $m[0] : '', $text);
    $text = (string)preg_replace('/((?:&#(?:7[7-9]\d|8[0-7]\d);){3})(?:&#(?:7[7-9]\d|8[0-7]\d);)+/', '$1', $text);     // a tower of accents stays three high
    return trim($lines ? (string)preg_replace(['/ +\n/', '/\n{3,}/'], ["\n", "\n\n"], $text) : (string)preg_replace('/ {2,}/', ' ', $text));
}

/** Stored text as safe HTML. */
function text_show(string|int|null $text): string
{
    return (string)preg_replace_callback('/&amp;#(\d{3,7});/', fn (array $m): string => text_entity_ok((int)$m[1]) ? "&#{$m[1]};" : '', e($text));
}

/** Its length as a reader counts it: an emoji is one. */
function text_length(string $text): int
{
    return strlen((string)preg_replace('/&#\d{3,7};/', '.', $text));
}

/** The first $max characters, never cutting an emoji's number in half. */
function text_cut(string $text, int $max): string
{
    if (text_length($text) <= $max) {
        return $text;
    }
    preg_match('/^(?:&#\d{3,7};|.){0,' . max(1, $max - 3) . '}/s', $text, $m);
    return rtrim($m[0]) . '...';
}

/**
 * Text that v2 stored as HTML (mail with <br />, gang names already escaped) as plain text again. Pass the result through
 * text_show() to print it: whatever was in there, no tag survives the trip.
 */
function text_from_html(?string $html): string
{
    $text = strip_tags((string)preg_replace(['/\r/', '~<br\s*/?>\n?~i'], ['', "\n"], (string)$html));
    $text = (string)preg_replace('/\n{3,}/', "\n\n", $text);
    return trim(html_entity_decode($text, ENT_QUOTES, 'ISO-8859-1'));
}

/** A gang's name or tag: v2 stores them escaped. */
function gang_show(?string $stored): string
{
    return text_show(text_from_html($stored));
}

/** "just now", "5 minutes ago", "3 days ago". */
function talk_ago(int $time, ?int $now = null): string
{
    $s = max(0, ($now ?? time()) - $time);
    if ($time <= 0) {
        return 'never';
    }
    if ($s < 60) {
        return 'just now';
    }
    foreach ([[31536000, 'year'], [2592000, 'month'], [604800, 'week'], [86400, 'day'], [3600, 'hour'], [60, 'minute']] as [$each, $word]) {
        if ($s >= $each) {
            $n = intdiv($s, $each);
            return "{$n} {$word}" . ($n === 1 ? '' : 's') . ' ago';
        }
    }
    return 'just now';
}

/** The same, with the exact moment on hover. */
function talk_when(int $time): string
{
    return $time <= 0 ? '<span>never</span>' : "<time datetime='" . date('c', $time) . "' title='" . date('j F Y, g:i a', $time) . "'>" . talk_ago($time) . '</time>';
}

/** Fetch the bought name colours and the nameplates for a list of players in one query, so a page of a hundred names does not ask a hundred times. */
function people_prime(array $ids): void
{
    global $db;
    $GLOBALS['mcc_people'] ??= [];
    $ids = array_values(array_diff(array_unique(array_map('intval', $ids)), array_keys($GLOBALS['mcc_people']), [0]));
    if (!$ids) {
        return;
    }
    foreach ($ids as $id) {
        $GLOBALS['mcc_people'][$id] = '';
    }
    foreach ($db->all("SELECT `userid`, `perk`, `value` FROM `v3_perks` WHERE `perk` IN ('name_colour', 'plate') AND `userid` IN (" . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) as $r) {
        if ($r['perk'] === 'plate') {
            $GLOBALS['mcc_plates'][(int)$r['userid']] = isset(MCC_PLATES[$r['value']]) ? $r['value'] : '';
            continue;
        }
        $GLOBALS['mcc_people'][(int)$r['userid']] = in_array($r['value'], MCC_PERK_COLOURS, true) ? $r['value'] : '';
    }
}

/** A name in the colour its owner bought. Call people_prime() with the whole list first. */
function people_name(int $userid, ?string $username): string
{
    if ($username === null || $username === '') {
        return 'Someone who left';
    }
    if (!isset($GLOBALS['mcc_people'][$userid])) {
        people_prime([$userid]);
    }
    if (($worn = staff_name($userid, e($username))) !== null) {
        return $worn . founder_mark($userid);
    }
    $c = $GLOBALS['mcc_people'][$userid] ?? '';
    return ($c === '' ? e($username) : "<span style='color:{$c}'>" . e($username) . '</span>') . founder_mark($userid);
}

/** Where someone is, in a word, with a dot beside it. */
function people_status(array $r): string
{
    return match (true) {
        (int)($r['hospital'] ?? 0) > 0 => "<span class='st st-hosp'>In hospital</span>",
        (int)($r['jail'] ?? 0) > 0 => "<span class='st st-jail'>In jail</span>",
        (int)($r['laston'] ?? 0) > time() - MCC_ONLINE_SECONDS => "<span class='st st-on'>Online</span>",
        resident_named($r['username'] ?? null) => "<span class='st'>Resident</span>",
        default => "<span class='st'>Offline</span>",
    };
}

/** The same for a list, where a resident on their feet has nothing more to say: their name is marked already. */
function people_state(array $r): string
{
    return resident_named($r['username'] ?? null) && (int)($r['hospital'] ?? 0) + (int)($r['jail'] ?? 0) === 0 ? '' : people_status($r);
}

/**
 * One line in a list of people: face, name, a line under it, and whatever stands at the right.
 * $r: userid, username, and optionally level, gangPREF, donatordays. $under and $right are HTML.
 */
function people_row(array $r, string $under, string $right = '', string $before = '', bool $me = false): string
{
    $id = (int)$r['userid'];
    $tag = trim((string)($r['gangPREF'] ?? '')) !== '' ? "<small class='pp-gang'>" . gang_show($r['gangPREF']) . '</small> ' : '';
    $don = (int)($r['donatordays'] ?? 0) > 0 ? " <span class='tag gold'>Member</span>" : '';
    return '<li' . ($me ? " class='me'" : '') . ">{$before}<a class='pp-face' href='viewuser.php?u={$id}' tabindex='-1' aria-hidden='true'>" . art_face_img($id, 44) . "</a><div class='pp-who'>{$tag}<a href='viewuser.php?u={$id}'>"
        . plate_name($id, (string)$r['username']) . '</a>' . ($me ? " <span class='tag'>You</span>" : '') . "{$don}<small>{$under}</small></div>" . ($right !== '' ? "<div class='pp-right'>{$right}</div>" : '') . '</li>';
}

/** "4 players and 250 residents", each a link to only those ($url is given 'players', 'residents' or 'all'), and what a resident is. */
function talk_count_people(int $players, int $residents, callable $url, string $on = 'all'): string
{
    $one = fn (string $k, int $n, string $word): string => ($k === $on ? '<b>' : "<a href='" . $url($k) . "'>") . number_format($n) . ' ' . $word . ($n === 1 ? '' : 's') . ($k === $on ? '</b>' : '</a>');
    return $one('players', $players, 'player') . ($residents > 0 ? ' and ' . $one('residents', $residents, 'resident') . '. Residents are played by the computer, and marked.' : '.') . ($on === 'all' ? '' : " <a href='" . $url('all') . "'>Show everybody</a>.");
}

/** Page links: "Earlier", "2 of 9", "Later" plus the ends. $url is given the page number. */
function talk_pager(int $page, int $pages, callable $url): string
{
    if ($pages <= 1) {
        return '';
    }
    $link = fn (int $n, string $text, bool $on): string => $on ? "<a class='btn ghost' href='" . e($url($n)) . "'>{$text}</a>" : "<span class='pager-off'>{$text}</span>";
    return "<nav class='pager' aria-label='Pages'>" . $link($page - 1, 'Previous', $page > 1) . "<span>Page {$page} of " . number_format($pages) . '</span>' . $link($page + 1, 'Next', $page < $pages) . '</nav>';
}

/** An empty list that says what to do about it. $html is HTML. */
function talk_empty(string $icon, string $title, string $html): string
{
    return "<div class='empty'>" . ui_icon($icon, 36) . "<h4>{$title}</h4><p>{$html}</p></div>";
}

/**
 * Pass something a player wrote to staff: it joins the player reports staff already read. $kind and $ref name the thing
 * reported, so one player reports it once. False if they already had. $text is plain (staff's page escapes it); $around is from
 * proof_around(), for a line that means little without those beside it.
 */
function talk_report(string $kind, int $ref, int $by, int $about, string $text, ?string $around = null): bool
{
    global $db;
    return $db->attempt(function () use ($db, $kind, $ref, $by, $about, $text, $around) {
        if ($db->exec('INSERT IGNORE INTO `v4_talk_reports` (`kind`, `ref`, `userid`, `at`) VALUES (?, ?, ?, ?)', [$kind, $ref, $by, time()]) !== 1) {
            return false;
        }
        $db->insert('preports', ['prREPORTER' => $by, 'prREPORTED' => $about, 'prTEXT' => $text, 'prKIND' => $kind, 'prAROUND' => $around]);
        return true;
    });
}

/** Has $userid put $who on their black list? */
function talk_ignores(int $userid, int $who): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = ? LIMIT 1', [$userid, $who]) !== null;
}

/** What somebody hears when the one they aim something at has blocked them. It is true, and it does not say why. */
const MCC_NOT_TAKING = 'They are not taking this. Nothing has left your hands.';

/**
 * The one rule for everything a player can aim at another: a letter, money, a thing, a proposal, a challenge. Null when it may go, or
 * what to tell whoever tried. Ask it inside the transaction, once the rows of both are locked, and a block made at the same moment counts.
 * It is never asked by an attack, a bounty or a war: a black list is no armour. What a room full of people reads is hidden, not refused.
 */
function talk_blocks(int $from, int $to): ?string
{
    return talk_ignores($to, $from) ? MCC_NOT_TAKING : null;
}

/**
 * A form that acts in place, for pages of reading and writing: like play_form(), but with the login's lasting token, because these
 * pages sit open for longer than a single-use token lives. Check it with link_token_ok(). $inner is HTML.
 */
function talk_form(string $action, string $inner, array $hidden = [], string $class = ''): string
{
    $out = "<form action='" . e($action) . "' method='post' data-play class='" . e($class) . "'><input type='hidden' name='tk' value='" . link_token() . "' />";
    foreach ($hidden as $k => $v) {
        $out .= "<input type='hidden' name='" . e((string)$k) . "' value='" . e((string)$v) . "' />";
    }
    return $out . $inner . '</form>';
}
