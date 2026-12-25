<?php
declare(strict_types=1);
/**
 * LMCodes: the great houses of the city: families of residents, who is on terms with whom, and one house's own page with its tree
 * (engine/mods/ResidentHouses.php, ResidentHousesView.php). Nothing to press: it only shows what is so.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$houses = great_all();
$see = in_int('h', 0, $_GET);
if ($see > 0) {
    if (!isset($houses[$see])) {
        $was = $db->row('SELECT `name`, `ended` FROM `v4_great` WHERE `id` = ?', [$see]);
        page_stop($was === null ? 'No such house' : 'The House of ' . e((string)$was['name']) . ' is no more', $was === null ? 'Nobody of that name has put it over a door.' : 'It closed, or married into something bigger, on ' . date('j F Y', (int)$was['ended']) . '.', 'users', 'dynasties.php', 'All the houses');
    }
    echo great_house_html($houses[$see], $userid);
    $h->endpage();
    exit;
}
echo "<h3>The great houses</h3><p class='lede'>Some residents marry, take on heirs and put their name over a door. A house stands by its own: at elections, in gangs, and in a quarrel. It is all among <a href='residents.php'>residents</a>, who are played by the computer.</p>";
if (!$houses) {
    echo talk_empty('users', 'No houses yet', 'It takes a resident with something to leave, and somebody to leave it to. Look in again in a day or two.');
    $h->endpage();
    exit;
}
$ties = $db->all('SELECT * FROM `v4_great_ties` WHERE `kind` <> \'past\' ORDER BY `kind` DESC, `began`');
$table = great_table_svg($houses, $ties);
echo ($table !== '' ? "<div class='gh-first'>{$table}<div>" : '') . great_list_html($houses, $ties) . ($table !== '' ? '</div></div>' : '');
$h->endpage();
