<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: who is in a city.
 */
global $db, $userid, $h;
require_once('globals.php');
const CITY_PAGE = 50;
$city = in_int('location');
$name = $city > 0 ? $db->value('SELECT `cityname` FROM `cities` WHERE `cityid` = ?', [$city]) : null;
echo '<h3>Find somebody</h3>' . talk_search('', $name === null ? 0 : $city);
if ($name === null) {
    echo $city > 0 ? talk_empty('map', 'No such city', 'Pick one from the list above.') : "<p class='quiet'>Pick a city.</p>";
    $h->endpage();
    exit;
}
$total = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `location` = ?', [$city]);
$pages = max(1, (int)ceil($total / CITY_PAGE));
$page = min($pages, max(1, in_int('p', 1, $_GET)));
$list = $db->all('SELECT `userid`, `username`, `level`, `money`, `crystals`, `laston`, `hospital`, `jail`, `donatordays` FROM `users` WHERE `location` = ? ORDER BY `username`, `userid` LIMIT ' . CITY_PAGE . ' OFFSET ' . ($page - 1) * CITY_PAGE, [$city]);
people_prime(array_column($list, 'userid'));
if (!$list) {
    echo talk_empty('map', 'Nobody is in ' . text_show($name), 'Empty streets. Whoever goes first has them to themselves.');
} else {
    echo '<h4>' . number_format($total) . ($total === 1 ? ' player' : ' players') . ' in ' . text_show($name) . "</h4><ul class='people'>";
    foreach ($list as $r) {
        echo people_row($r, "Level {$r['level']}, " . number_format((int)$r['crystals']) . ' crystals', '<b>' . money_formatter((int)$r['money']) . '</b>' . people_status($r), '', (int)$r['userid'] === $userid);
    }
    echo '</ul>' . talk_pager($page, $pages, fn (int $n): string => "searchlocation.php?location={$city}&p={$n}");
}
$h->endpage();
