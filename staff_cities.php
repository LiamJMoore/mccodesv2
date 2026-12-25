<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $h;
require_once('sglobals.php');
staff_need('manage_cities');
staff_records('staff_cities.php', in_str('action', 20, '', $_GET), [
    'one' => 'city', 'title' => 'Cities', 'table' => 'cities', 'key' => 'cityid', 'name' => 'cityname', 'order' => '`cityminlevel`, `cityid`',
    'add' => 'addcity', 'edit' => 'editcity', 'delete' => 'delcity',
    'fields' => [
        'cityname' => ['Name', 'text'],
        'citydesc' => ['Description', 'textarea'],
        'cityminlevel' => ['Lowest level to go there', 'number', 0, 1000000],
    ],
    'icon' => fn ($r) => "<img src='" . art_city_url((int) $r['cityid'], 'night') . "' alt='' width='120' height='64' loading='lazy' />",
    'heads' => ['Level', 'Description'],
    'cells' => fn ($r) => [number_format($r['cityminlevel']), e($r['citydesc'])],
    'check' => function (array $new, ?array $old) use ($db): ?string {
        if ($old !== null && $old['cityid'] == 1 && $new['cityminlevel'] > 1)
        {
            return 'New players start in this city, so it has to be open from level 1.';
        }
        return $db->value('SELECT `cityid` FROM `cities` WHERE `cityname` = ? AND `cityid` <> ? LIMIT 1', [$new['cityname'], $old['cityid'] ?? 0]) === null ? null : 'You cannot have two cities with the same name.';
    },
    'impact' => fn ($r) => staff_count((int) $db->value('SELECT COUNT(*) FROM `users` WHERE `location` = ? AND `user_level` <> 0', [$r['cityid']]), 'player') . ' and ' . staff_count((int) $db->value('SELECT COUNT(*) FROM `shops` WHERE `shopLOCATION` = ?', [$r['cityid']]), 'shop')
        . ' are moved to ' . e(city_name(1)) . ', and so is anybody on the way there. Gangs lose the turf they hold in it.',
    'deleting' => function (array $r) use ($db): ?string {
        $city = (int) $r['cityid'];
        if ($city === 1)
        {
            return 'The first city cannot be deleted. New players start there.';
        }
        $db->run('UPDATE `users` SET `location` = 1 WHERE `location` = ?', [$city]);
        $db->run('UPDATE `v3_travel` SET `dest` = 1 WHERE `dest` = ?', [$city]);
        $db->run('UPDATE `shops` SET `shopLOCATION` = 1 WHERE `shopLOCATION` = ?', [$city]);
        $db->run('DELETE FROM `v3_turf` WHERE `city` = ?', [$city]);
        $db->run('DELETE FROM `v3_trade_stock` WHERE `city` = ?', [$city]);
        $db->run('DELETE FROM `v4_trade_glut` WHERE `city` = ?', [$city]);
        $db->run('DELETE FROM `v4_trade_lots` WHERE `city` = ?', [$city]);
        return null;
    },
]);
$h->endpage();
