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
}

/** Newest first. $after returns only lines newer than that id. */
function wire_lines(int $limit = 20, int $after = 0): array
{
    global $db;
    return $db->all('SELECT `w`.*, `u`.`username` FROM `v4_wire` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`id` > ? ORDER BY `w`.`id` DESC LIMIT ' . max(1, min(100, $limit)), [$after]);
}

/** The feed as HTML. */
function wire_html(array $lines): string
{
    if (!$lines) {
        return "<p class='quiet'>Quiet out there. Go and make some news.</p>";
    }
    $out = "<ol class='wire'>";
    foreach ($lines as $w) {
        $who = (int)$w['userid'] > 0 && $w['username'] !== null ? "<a href='viewuser.php?u={$w['userid']}'>" . e($w['username']) . '</a> ' : '';
        $out .= "<li class='w-{$w['kind']}'>" . ui_icon(MCC_WIRE_KINDS[$w['kind']] ?? 'news', 16) . "<span>{$who}" . e($w['text']) . '</span><small>' . notify_ago((int)$w['at']) . '</small></li>';
    }
    return $out . '</ol>';
}
