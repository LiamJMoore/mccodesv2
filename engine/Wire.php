<?php
declare(strict_types=1);

/**
 * The Wire: a public feed of what is happening in the city (a big mugging, a heist, a level reached).
 * Any page posts to it with wire_post(). Lines are plain text about a player; the player's link is added on reading,
 * so nothing stored here is HTML.
 */
const MCC_WIRE_KEEP = 2000;                // lines kept
const MCC_WIRE_KINDS = ['crime' => 'mask', 'fight' => 'swords', 'heist' => 'vault', 'boss' => 'crosshair', 'event' => 'megaphone', 'level' => 'star', 'gang' => 'flag', 'money' => 'bank', 'arrival' => 'user'];

/** $text follows the player's name: wire_post('level', $userid, 'reached level 10'). Use $userid 0 for the city itself. */
function wire_post(string $kind, int $userid, string $text, int $city = 0): void
{
    global $db;
    if (!isset(MCC_WIRE_KINDS[$kind])) {
        throw new InvalidArgumentException("Not a kind of news: {$kind}");
    }
    $id = $db->insert('v4_wire', ['kind' => $kind, 'userid' => $userid, 'city' => $city, 'text' => substr($text, 0, 200), 'at' => time()]);
    if ($id % 200 === 0) {
        $db->exec('DELETE FROM `v4_wire` WHERE `id` < ?', [$id - MCC_WIRE_KEEP]);
    }
    press_ring($userid, $text);             // is it big enough for the paper to want a word with them? (engine/mods/Cuttings.php)
}

/** What each kind is called where players choose one. */
const MCC_WIRE_NAMES = ['crime' => 'Crime', 'fight' => 'Fights', 'heist' => 'Heists', 'boss' => 'Most Wanted', 'event' => 'Happenings', 'level' => 'Climbers', 'gang' => 'Gangs', 'money' => 'Money', 'arrival' => 'Arrivals'];

/** Newest first. $after returns only lines newer than that id, $before only older ones, $kind only one kind of news. */
function wire_lines(int $limit = 20, int $after = 0, string $kind = '', int $before = 0): array
{
    global $db;
    $where = '`w`.`id` > ?';
    $values = [$after];
    if ($before > 0) {
        $where .= ' AND `w`.`id` < ?';
        $values[] = $before;
    }
    if (isset(MCC_WIRE_KINDS[$kind])) {
        $where .= ' AND `w`.`kind` = ?';
        $values[] = $kind;
    }
    return $db->all("SELECT `w`.*, `u`.`username` FROM `v4_wire` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE {$where} ORDER BY `w`.`id` DESC LIMIT " . max(1, min(100, $limit)), $values);
}

/** The lines as list items. With $days, a heading goes in wherever the date changes and each line shows the hour. */
function wire_items(array $lines, bool $days = false): string
{
    $out = '';
    $day = date('Y-m-d');
    foreach ($lines as $w) {
        $at = (int)$w['at'];
        if ($days && date('Y-m-d', $at) !== $day) {
            $day = date('Y-m-d', $at);
            $out .= "<li class='day'>" . ($day === date('Y-m-d', time() - 86400) ? 'Yesterday' : date('l j F', $at)) . '</li>';
        }
        $who = (int)$w['userid'] > 0 && $w['username'] !== null ? "<a href='viewuser.php?u={$w['userid']}'>" . e($w['username']) . '</a> ' : '';
        $out .= "<li class='w-{$w['kind']}' data-id='{$w['id']}'>" . ui_icon(MCC_WIRE_KINDS[$w['kind']] ?? 'news', 16) . "<span>{$who}" . e($w['text']) . '</span><small'
            . ($days ? '>' . date('H:i', $at) : " data-at='{$at}'>" . notify_ago($at)) . '</small></li>';
    }
    return $out;
}

/** The feed as HTML. */
function wire_html(array $lines): string
{
    return $lines ? "<ol class='wire'>" . wire_items($lines) . '</ol>' : "<p class='quiet'>Quiet out there. Go and make some news.</p>";
}

/** A feed that keeps itself up to date (js/shell/wire.js asks wire.php for anything newer than data-after). */
function wire_live(array $lines, string $kind = '', bool $days = false, int $keep = 100): string
{
    $after = $lines ? (int)$lines[0]['id'] : 0;
    return "<ol class='wire" . ($days ? ' long' : '') . "' data-wire='" . e($kind) . "' data-after='{$after}' data-keep='{$keep}'" . ($days ? ' data-days' : '') . '>' . wire_items($lines, $days) . '</ol>'
        . ($lines ? '' : "<p class='quiet' data-wire-empty>Quiet out there. Go and make some news.</p>");
}

/** A short live feed for the dashboard. One query. */
function wire_home(int $limit = 6): string
{
    return "<section class='wire-home'><h4>The Wire</h4>" . wire_live(wire_lines($limit), '', false, $limit) . "<p><a href='wire.php'>All the news</a></p></section>";
}

/** Every fifth level is news. Only a step of one counts, so an old player whose counter is being filled in is not reported as climbing. */
function wire_level(int $userid, string $stat, int $added, int $total): void
{
    if ($stat === 'level' && $added === 1 && $total % 5 === 0) {
        wire_post('level', $userid, "reached level {$total}");
    }
}

/**
 * A new face in town, reported from the first page a new account opens (until then `laston` is 0). It hangs on the
 * skyline's list because that is asked on every page with the player's row; it never adds a line there itself.
 */
function wire_arrival(array $ir): string
{
    global $db;
    if ((int)$ir['laston'] === 0 && (int)$ir['signedup'] > time() - 7 * 86400) {
        $id = (int)$ir['userid'];
        $db->transaction(function () use ($db, $id) {
            $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);       // two first pages at once: one at a time
            if ((int)$db->value("SELECT COUNT(*) FROM `v4_wire` WHERE `kind` = 'arrival' AND `userid` = ? FOR UPDATE", [$id]) === 0) {
                wire_post('arrival', $id, 'is new in town');
            }
        });
    }
    return '';
}

$GLOBALS['mcc_progress_listeners'][] = 'wire_level';       // as progress_listen(), which is loaded after this file
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'wire_arrival');
