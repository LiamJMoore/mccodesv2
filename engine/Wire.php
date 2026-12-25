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

/** Lines that are not residents' doings, in SQL: `w` is v4_wire, `u` its player (LEFT JOIN). Where players are counted, their crews and gangs are not. */
const MCC_WIRE_WAR = "(`w`.`text` LIKE 'led %war with %' AND `w`.`text` NOT LIKE '%(residents)')";      // one of their gangs is at war with a gang of players
const MCC_WIRE_PLAYERS = "(COALESCE(`u`.`user_level`, 1) <> 0 AND NOT (`w`.`userid` = 0 AND `w`.`text` LIKE '%(resident%'))";
const MCC_WIRE_NOT_RESIDENTS = '(' . MCC_WIRE_PLAYERS . ' OR ' . MCC_WIRE_WAR . ')';
/** Whose news to show where a player chooses: '' for everybody's. The city's own lines are nobody's; 'city' has them and players' together. */
const MCC_WIRE_WHO = ['city' => MCC_WIRE_NOT_RESIDENTS, 'players' => '(`u`.`user_level` <> 0 OR ' . MCC_WIRE_WAR . ')', 'residents' => "(`u`.`username` LIKE '%(resident)' OR (`w`.`userid` = 0 AND `w`.`text` LIKE '%(resident%'))"];

/** Whether a line is about residents only. A war of theirs with a gang of players is the players' news too. No query. */
function wire_npc(array $w): bool
{
    $text = (string)$w['text'];
    if (preg_match('/^led .*war with (.+)$/', $text, $m)) {
        return resident_named($w['username']) && resident_named($m[1]);
    }
    return resident_named($w['username']) || ((int)$w['userid'] === 0 && str_contains($text, '(resident'));
}

/**
 * The latest news for a short list, newest first, with players in front: no more than $npc lines about residents, unless there is nothing else to fill
 * it with and they are from the last day. $lines: to choose from, or the last sixty (one query). $top: the newest line there was, for wire_live().
 */
function wire_mixed(int $limit, int $npc = 2, ?array $lines = null, ?int &$top = null): array
{
    $lines ??= wire_lines(60);
    $top = (int)(reset($lines)['id'] ?? 0);
    $out = $spare = [];
    foreach ($lines as $w) {
        if (count($out) === $limit) {
            break;
        }
        if (wire_npc($w) && $npc-- <= 0) {
            $spare[] = $w;
            continue;
        }
        $out[] = $w;
    }
    $spare = array_filter($spare, fn (array $w): bool => (int)$w['at'] > time() - 86400);
    $out = [...$out, ...array_slice($spare, 0, $limit - count($out))];
    usort($out, fn (array $a, array $b): int => (int)$b['id'] <=> (int)$a['id']);
    return $out;
}

/**
 * A page of the Wire as it opens: what players did and what befell the city, newest first, with a line about residents here and there. There are $between others
 * before each of theirs, so the page opens on somebody's news, they are never two in a row, and never more than one in five. Two queries. $next: the line older news starts before, or 0.
 */
function wire_first(int $limit, string $kind = '', int $before = 0, ?int &$next = null, int $between = 4): array
{
    $ours = wire_lines($limit + 1, 0, $kind, $before, 'city');
    $next = count($ours) > $limit ? (int)$ours[$limit - 1]['id'] : 0;
    $all = [...array_slice($ours, 0, $limit), ...wire_lines(60, $next, $kind, $before, 'residents')];
    usort($all, fn (array $a, array $b): int => (int)$b['id'] <=> (int)$a['id']);
    $out = [];
    $since = $ours ? 0 : $between;
    foreach ($all as $w) {
        $npc = wire_npc($w);
        if (!$npc || $since >= $between) {
            $out[] = $w;
            $since = $npc ? 0 : $since + 1;
        }
    }
    return $out;
}

/** The same lines with those about residents after all the others. For a short list, where the first line is the one that is read. */
function wire_ours_first(array $lines): array
{
    $npc = array_filter($lines, 'wire_npc');
    return [...array_diff_key($lines, $npc), ...$npc];
}

/** Newest first. $after returns only lines newer than that id, $before only older ones, $kind only one kind of news, $who only 'players', 'city' or 'residents'. */
function wire_lines(int $limit = 20, int $after = 0, string $kind = '', int $before = 0, string $who = ''): array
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
    $where .= isset(MCC_WIRE_WHO[$who]) ? ' AND ' . MCC_WIRE_WHO[$who] : '';
    return $db->all("SELECT `w`.*, `u`.`username` FROM `v4_wire` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE {$where} ORDER BY `w`.`id` DESC LIMIT " . max(1, min(100, $limit)), $values);
}

/** The players in these lines, for people_prime(). */
function wire_whose(array $lines): array
{
    return array_column(array_filter($lines, fn (array $w): bool => (int)$w['userid'] > 0 && !wire_npc($w)), 'userid');
}

/** The lines as list items; a line may say whom else to link: `them`, `them_name`. With $days, a heading goes in wherever the date changes and each line shows the hour. */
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
        $id = (int)$w['userid'];
        $who = $id > 0 && $w['username'] !== null ? "<a href='viewuser.php?u={$id}'>" . (isset($GLOBALS['mcc_people'][$id]) ? people_name($id, $w['username']) : e($w['username'])) . '</a> ' : '';       // in their colour, where the page has asked for it (people_prime())
        $text = e($w['text']);
        if ((int)($w['them'] ?? 0) > 0 && ($them = e((string)$w['them_name'])) !== '') {
            $text = str_replace($them, "<a href='viewuser.php?u={$w['them']}'>{$them}</a>", $text);
        }
        $out .= "<li class='w-{$w['kind']}" . (wire_npc($w) ? ' npc' : '') . "' data-id='{$w['id']}'>" . ui_icon(MCC_WIRE_KINDS[$w['kind']] ?? 'news', 16) . "<span>{$who}{$text}</span><small"
            . ($days ? '>' . date('H:i', $at) : " data-at='{$at}'>" . notify_ago($at)) . '</small></li>';
    }
    return $out;
}

/** The feed as HTML. */
function wire_html(array $lines): string
{
    return $lines ? "<ol class='wire'>" . wire_items($lines) . '</ol>' : "<p class='quiet'>Quiet out there. Go and make some news.</p>";
}

/**
 * A feed that keeps itself up to date (js/shell/wire.js asks wire.php for anything newer than data-after: the first line, or $top where some were left out).
 * $kind goes back to wire.php as it is. One that ends in '.city' gets what players and the city do, so that residents, who have their lines already, do not fill the list while it is looked at.
 */
function wire_live(array $lines, string $kind = '', bool $days = false, int $keep = 100, int $top = 0): string
{
    $after = max($top, 0, ...array_map('intval', array_column($lines, 'id')));
    return "<ol class='wire" . ($days ? ' long' : '') . "' data-wire='" . e($kind) . "' data-after='{$after}' data-keep='{$keep}'" . ($days ? ' data-days' : '') . '>' . wire_items($lines, $days) . '</ol>'
        . ($lines ? '' : "<p class='quiet' data-wire-empty>Quiet out there. Go and make some news.</p>");
}

/** A short live feed for the dashboard, players and the city before any resident, and the way to what somebody who has just come back has missed. One query. */
function wire_home(int $limit = 6): string
{
    $lines = wire_ours_first(wire_mixed($limit, 2, null, $top));
    $away = digest_missed();
    return "<section class='wire-home'><h4>The Wire</h4>" . wire_live($lines, '.city', false, $limit, $top) . '<p>'
        . ($away === null ? "<a href='wire.php'>All the news</a>" : "<a href='wire.php?since={$away[0]}'>What you missed, " . digest_span($away[1] - $away[0]) . '</a>') . '</p></section>';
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
