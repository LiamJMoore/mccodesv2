<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, accounts and gangs whose names look like the staff's. New ones are refused; these were here before that.
 */
global $h;
require_once('sglobals.php');
staff_need('administrator');
$rows = [];
foreach (staff_name_borrowers() as $b) {
    $rows[] = [e($b['name']), $b['what'], "<a class='btn ghost' href='" . e($b['href']) . "'>Open</a>"];
}
echo staff_page_head('Borrowed names', 'New names that look like Admin, Staff, Moderator or one of your ranks are refused, odd spellings too. These were taken before that, and are left alone until you change them.') . staff_table(['Name', 'What', ''], $rows, 'Nobody. Every name that sounds like staff belongs to staff.');
$h->endpage();
