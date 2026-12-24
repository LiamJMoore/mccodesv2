<?php
declare(strict_types=1);
/**
 * LMCodes: the residents of the city, who are played by the computer, and the job you have on for one of them
 * (engine/mods/Residents.php and the Resident files beside it).
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf_code('residents', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $do = in_choice('do', ['take', 'done', 'drop'], '', $_POST);
        if ($do === 'take') {
            $why = resident_job_take($ir, in_int('who', 0, $_POST));
            $said = $why === null ? play_outcome('win', 'You said yes', 'It is below. They will know when it is done, but they like to be told.') : play_outcome('info', 'Not today', e($why));
        } elseif ($do === 'done') {
            $paid = resident_job_done($userid);
            $said = is_int($paid) ? play_outcome('win', 'Paid, and no receipt', 'They count it out twice and do not look up.', ['money' => $paid]) : play_outcome('info', 'Not yet', e($paid));
        } elseif ($do === 'drop') {
            $said = resident_job_drop($userid) ? play_outcome('info', 'You let it go', 'They will find somebody else, and remember that they had to.') : play_outcome('info', 'Nothing to let go', 'You have no job on.');
        }
    }
}
$token = request_csrf_code('residents');
$cities = array_column($db->all('SELECT `c`.`cityid`, `c`.`cityname`, COUNT(*) AS `n` FROM `v4_residents` AS `r` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `r`.`home` WHERE `r`.`state` = 1 GROUP BY `c`.`cityid`, `c`.`cityname` ORDER BY `c`.`cityminlevel`, `c`.`cityid`'), null, 'cityid');
$city = in_int('city', (int)$ir['location'], $_GET);
$city = isset($cities[$city]) ? $city : (int)(array_key_first($cities) ?? 0);
echo "<h3>Residents</h3><p class='lede'>These people are played by the computer, and they are marked wherever you meet them. They work, trade, fight and hold grudges by the rules you do. When enough players arrive, they make room.</p>{$said}";
$job = resident_job($userid);
if ($job !== null) {
    echo resident_job_card($job, $token);
}
if (!$cities) {
    echo talk_empty('users', 'Nobody lives here', 'The rooms are let to players now, or not let at all.');
    $h->endpage();
    exit;
}
if (count($cities) > 1) {
    echo "<nav class='tabs' aria-label='City'>";
    foreach ($cities as $id => $c) {
        echo "<a href='residents.php?city={$id}'" . ($id === $city ? " class='on' aria-current='page'" : '') . '>' . text_show($c['cityname']) . ' <small>' . number_format((int)$c['n']) . '</small></a>';
    }
    echo '</nav>';
}
$people = $db->all('SELECT `r`.*, `u`.`username`, `u`.`level`, `u`.`hospital`, `u`.`jail`, `u`.`location`, `b`.`standing`, `b`.`note` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
    LEFT JOIN `v4_resident_bonds` AS `b` ON `b`.`resident` = `r`.`userid` AND `b`.`userid` = ? WHERE `r`.`state` = 1 AND `r`.`home` = ? ORDER BY `u`.`level`, `u`.`userid` LIMIT 200', [$userid, $city]);
people_prime(array_column($people, 'userid'));
echo resident_house($people, (string)$cities[$city]['cityname']);
$up = array_filter($people, fn (array $p): bool => resident_awake((int)$p['starts']) && (int)$p['did_at'] > 0);
usort($up, fn (array $a, array $b): int => [abs((int)$b['standing']), (int)$b['did_at']] <=> [abs((int)$a['standing']), (int)$a['did_at']]);
if ($up) {
    echo "<h4>Up and about</h4><ul class='people'>";
    foreach (array_slice($up, 0, 12) as $p) {
        echo people_row($p, "Level {$p['level']}, " . e(lcfirst(resident_words()['trades'][$p['trade']][0])) . ". " . e(resident_doing($p)) . '.', '<small>' . ($p['note'] !== null ? e(resident_feels((int)$p['standing'])) : '') . '</small>');
    }
    echo '</ul>';
}
$gangs = $db->all('SELECT `x`.`charter`, `g`.`gangID`, `g`.`gangNAME`, `g`.`gangCAPACITY`, `c`.`cityname`, (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID`) AS `n` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city` ORDER BY `x`.`made`');
if ($gangs) {
    echo "<h4>Their gangs</h4><ul class='rs-gangs'>";
    foreach ($gangs as $g) {
        echo "<li><a href='gangs.php?action=view&amp;ID={$g['gangID']}'>" . gang_show($g['gangNAME']) . '</a><span>' . text_show($g['cityname'] ?? '') . ', ' . number_format((int)$g['n']) . ' of ' . number_format((int)$g['gangCAPACITY']) . '. ' . e(resident_charter($g['charter'])[3] ?? '') . '</span></li>';
    }
    echo '</ul>';
}
$h->endpage();
