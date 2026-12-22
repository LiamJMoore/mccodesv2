<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: players by any part of their name.
 */
global $db, $userid, $h;
require_once('globals.php');
const SEARCH_MOST = 50;
$name = (string)preg_replace('/\s+/', ' ', in_str('name', 32));
echo '<h3>Find somebody</h3>' . talk_search($name);
if (strlen($name) < 2) {
    echo "<p class='quiet'>Give two letters at least.</p>";
    $h->endpage();
    exit;
}
$like = addcslashes($name, '%_\\');          // a name may hold an underscore, which SQL would read as "any letter"
$list = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`money`, `u`.`crystals`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `u`.`donatordays` FROM `users` AS `u`
    WHERE `u`.`username` LIKE ? ORDER BY `u`.`username` = ? DESC, `u`.`username` LIKE ? DESC, `u`.`username` LIMIT ' . (SEARCH_MOST + 1), ["%{$like}%", $name, "{$like}%"]);
$more = count($list) > SEARCH_MOST;
$list = array_slice($list, 0, SEARCH_MOST);
people_prime(array_column($list, 'userid'));
if (!$list) {
    echo talk_empty('search', 'Nobody by that name', "Try fewer letters. They may also have changed it.");
} else {
    echo '<h4>' . ($more ? 'The first ' . SEARCH_MOST : count($list)) . (count($list) === 1 ? ' player' : ' players') . "</h4><ul class='people'>";
    foreach ($list as $r) {
        echo people_row($r, "Level {$r['level']}, " . number_format((int)$r['crystals']) . ' crystals', '<b>' . money_formatter((int)$r['money']) . '</b>' . people_status($r), '', (int)$r['userid'] === $userid);
    }
    echo '</ul>' . ($more ? "<p class='quiet'>There are more. Type a little more of the name.</p>" : '');
}
$h->endpage();
