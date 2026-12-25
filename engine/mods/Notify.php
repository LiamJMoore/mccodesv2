<?php
declare(strict_types=1);

/**
 * The notifications bell: what is waiting for a player (unread events and mail), what other players did first and what residents bought last.
 *
 * The bell in the page header is drawn from this when the page loads, and kept fresh by js/notify.js from what
 * the one live channel brings (live.php), so a mugging or a new message shows up without the player reloading anything.
 */

/** "just now", "5m", "3h", "2d": how long ago a time was. */
function notify_ago(int $time, ?int $now = null): string
{
    $s = max(0, ($now ?? time()) - $time);
    return match (true) {
        $s < 60 => 'just now',
        $s < 3600 => intdiv($s, 60) . 'm',
        $s < 86400 => intdiv($s, 3600) . 'h',
        default => intdiv($s, 86400) . 'd',
    };
}

/** The words of an event, without its HTML, cut to a length that fits the bell. */
function notify_plain(string $html, int $max = 110): string
{
    $text = trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'ISO-8859-1')));
    return strlen($text) > $max ? rtrim(substr($text, 0, $max - 3)) . '...' : $text;
}

const MCC_NOTIFY_READ = [40, 20];          // unread events and letters looked at, to choose from
/** An event that says a resident bought something: in it, how many things it was, and what they paid. */
const MCC_NOTIFY_SALE = "/^<a href='viewuser\\.php\\?u=\\d+'>[^<]*\\(resident\\)<\\/a> bought (?:your .* x(\\d+)|(\\d+) .*) from (?:the market|your stall) for \\D*([\\d,]+)( crystals?)?\\.$/s";

/** Whose doing an event is: 0 another player's, 1 nobody's in particular, a resident's or one of the Twelve's, 2 a resident's shopping. It goes by the links in its words (event_add): such a name says so. No query. */
function event_rank(string $html, int $me): int
{
    preg_match_all('/viewuser\.php\?u=(\d+)[^>]*>(.*?)<\/a>/s', $html, $m, PREG_SET_ORDER);
    foreach ($m as [, $id, $name]) {
        if ((int)$id !== $me && !resident_named(trim(strip_tags($name))) && !cast_named(trim(strip_tags($name)))) {
            return 0;
        }
    }
    return preg_match(MCC_NOTIFY_SALE, $html) === 1 ? 2 : 1;
}

/** What event_rank() gives 0, as a condition on `evTEXT`: a link to somebody other than $me whose name has neither a resident's mark nor that of the Twelve. No backslashes, so that both databases read it alike. */
function event_real_sql(int $me): string
{
    return "(`evTEXT` LIKE '%viewuser.php?u=%' AND `evTEXT` REGEXP 'viewuser[.]php[?]u=(?!{$me}[^0-9])[0-9]+[^>]*>(?![^<]*[(](residents?|AI)[)] *</a>)')";
}

/** What residents bought in a list of events (`text`), in one line of HTML. */
function event_sales(array $rows): string
{
    $n = $money = $crystals = 0;
    foreach ($rows as $r) {
        if (preg_match(MCC_NOTIFY_SALE, (string)$r['text'], $m)) {
            $n += (int)($m[1] !== '' ? $m[1] : $m[2]);
            $sum = (int)str_replace(',', '', $m[3]);
            isset($m[4]) ? $crystals += $sum : $money += $sum;
        }
    }
    $for = array_filter([$money > 0 ? money_formatter($money) : '', $crystals > 0 ? market_price($crystals, 'crystals') : '']);
    return 'Residents bought ' . number_format($n) . ' of your things for ' . implode(' and ', $for) . '.';
}

/** A list of events with `text`, `time` and `rank`, newest first: players' doings, then the rest, then what residents bought, which is one line when there is more of it than one. */
function events_ranked(array $rows): array
{
    $sales = array_values(array_filter($rows, fn (array $r): bool => $r['rank'] === 2));
    $rows = array_filter($rows, fn (array $r): bool => $r['rank'] !== 2);
    if (count($sales) > 1) {
        $sales = [['text' => event_sales($sales), 'time' => max(array_column($sales, 'time'))] + $sales[0]];
    }
    $rows = [...$rows, ...$sales];
    usort($rows, fn (array $a, array $b): int => [$a['rank'], $b['time']] <=> [$b['rank'], $a['time']]);
    return $rows;
}

/**
 * What a player has not read, as [['type' => 'event'|'mail', 'time', 'text' => the event's HTML or the letter's subject, 'rank' => event_rank(), 'from', 'name'], ...]:
 * what other players did or wrote before anything else, however old it is. One query. once("notify_waiting_{$userid}", ...) for a page that has a bell.
 * $old: bring the last events they have read as well, for home_events(), which finds them in once("events_read_{$userid}").
 */
function notify_waiting(int $userid, bool $old = false): array
{
    global $db;
    [$events, $mail] = MCC_NOTIFY_READ;
    $out = $read = [];
    foreach ($db->all("(SELECT 'event' AS `what`, `evTIME` AS `at`, `evTEXT` AS `said`, 0 AS `by_id`, NULL AS `by_name` FROM `events` WHERE `evUSER` = ? AND `evREAD` = 0
                        ORDER BY " . event_real_sql($userid) . " DESC, `evTIME` DESC, `evID` DESC LIMIT {$events})
                       UNION ALL (SELECT 'mail', `m`.`mail_time`, `m`.`mail_subject`, `m`.`mail_from`, `u`.`username` FROM `mail` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`mail_from`
                       WHERE `m`.`mail_to` = ? AND `m`.`mail_read` = 0 ORDER BY `m`.`mail_time` DESC, `m`.`mail_id` DESC LIMIT {$mail})"
                       . ($old ? " UNION ALL (SELECT 'read', `evTIME`, `evTEXT`, `evID`, NULL FROM `events` WHERE `evUSER` = ? AND `evREAD` = 1 ORDER BY `evTIME` DESC, `evID` DESC LIMIT 20)" : ''), $old ? [$userid, $userid, $userid] : [$userid, $userid]) as $r) {
        if ($r['what'] === 'read') {
            $read[] = ['time' => (int)$r['at'], 'text' => (string)$r['said'], 'unread' => 0, 'id' => (int)$r['by_id']];
            continue;
        }
        $letter = $r['what'] === 'mail';
        $out[] = ['type' => (string)$r['what'], 'time' => (int)$r['at'], 'text' => (string)$r['said'], 'rank' => $letter ? ($r['by_name'] === null || cast_named((string)$r['by_name']) ? 1 : 0) : event_rank((string)$r['said'], $userid), 'from' => (int)$r['by_id'], 'name' => $r['by_name']];
    }
    if ($old) {
        usort($read, fn (array $a, array $b): int => [$b['time'], $b['id']] <=> [$a['time'], $a['id']]);
        once("events_read_{$userid}", fn (): array => $read);
    }
    return $out;
}

/** notify_waiting(), asked once a page: the bell in the header has nearly always asked already. */
function notify_page(int $userid): array
{
    return once("notify_waiting_{$userid}", fn (): array => notify_waiting($userid, ui_here() === 'index.php'));
}

/**
 * ['events' => unread events, 'mail' => unread mail, 'total' => both,
 *  'items' => [['type' => 'event'|'mail', 'text' => plain words, 'time' => unix, 'ago' => '5m', 'url' => where to read it], ...]]
 * What players did comes first, and what residents bought last (events_ranked()). $rows: from notify_waiting(), if that has been asked.
 */
function notify_summary(int $userid, int $limit = 6, ?array $rows = null): array
{
    global $db;
    $rows ??= notify_waiting($userid);
    $n = array_count_values(array_column($rows, 'type')) + ['event' => 0, 'mail' => 0];
    $items = [];
    foreach (array_slice(events_ranked($rows), 0, max(1, min($limit, 20))) as $r) {
        $mail = $r['type'] === 'mail';
        $items[] = ['type' => $r['type'], 'text' => notify_plain($mail ? 'Mail from ' . ($r['name'] ?? 'the system') . ': ' . $r['text'] : $r['text']), 'time' => $r['time'], 'ago' => notify_ago($r['time']), 'url' => $mail ? 'mailbox.php' : 'events.php'];
    }
    // a list that did not fill up is the count as well
    $n = $n['event'] < MCC_NOTIFY_READ[0] && $n['mail'] < MCC_NOTIFY_READ[1] ? ['events' => $n['event'], 'mail' => $n['mail']] : $db->row('SELECT (SELECT COUNT(*) FROM `events` WHERE `evUSER` = ? AND `evREAD` = 0) AS `events`, (SELECT COUNT(*) FROM `mail` WHERE `mail_to` = ? AND `mail_read` = 0) AS `mail`', [$userid, $userid]);
    [$events, $mail] = [(int)$n['events'], (int)$n['mail']];
    return ['events' => $events, 'mail' => $mail, 'total' => $events + $mail, 'items' => $items];
}

/** The bell, as HTML for the page header. Works with no JavaScript (it is a <details> element); the script only keeps it fresh. */
function notify_bell(int $userid, int $waiting): string
{
    // the list costs a query, so it is only fetched when the player row says something is waiting
    $sum = $waiting > 0 ? notify_summary($userid, 6, notify_page($userid)) : ['total' => 0, 'items' => []];
    $list = '';
    foreach ($sum['items'] as $i) {
        $list .= "<a class='bell-item bell-{$i['type']}' href='{$i['url']}'><span>" . e($i['text']) . "</span><small>{$i['ago']}</small></a>";
    }
    if ($list === '') {
        $list = "<div class='bell-empty'>Nothing new.</div>";
    }
    $n = $sum['total'];
    return "<details class='bell' id='mcc-bell' data-url='api.php?do=live'>
<summary aria-label='Notifications' title='Notifications'><svg viewBox='0 0 24 24' width='18' height='18' aria-hidden='true'><path fill='currentColor' d='M12 22a2.5 2.5 0 0 0 2.45-2h-4.9A2.5 2.5 0 0 0 12 22Zm7-6v-5a7 7 0 0 0-5.5-6.84V3.5a1.5 1.5 0 0 0-3 0v.66A7 7 0 0 0 5 11v5l-1.7 1.7a.75.75 0 0 0 .53 1.3h16.34a.75.75 0 0 0 .53-1.3Z'/></svg><b class='bell-n'"
        . ($n > 0 ? '' : ' hidden') . '>' . ($n > 99 ? '99+' : $n) . "</b></summary>
<div class='bell-list'><div class='bell-items'>{$list}</div><div class='bell-foot'><a href='events.php'>All events</a><a href='mailbox.php'>Mailbox</a></div></div>
</details>";
}
