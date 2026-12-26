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
            $why = resident_job_take($ir, in_int('who', 0, $_POST), in_str('job', 40, '', $_POST));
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
echo "<h3>Residents</h3><p class='lede'>These people are played by the computer, and they are marked wherever you meet them. They work, trade, fight and hold grudges by the rules you do. When enough players arrive, they make room.</p>" . power_teaser() . $said;
$job = resident_job($userid);
// who has work: only for somebody who could say yes to it
echo $job !== null ? resident_job_card($job, $token) : resident_work_html(resident_work($ir), $token);
if (!$cities) {
    echo talk_empty('users', 'Nobody lives here', 'The rooms are let to players now, or not let at all.');
    $h->endpage();
    exit;
}
// the list itself is on one page only: engine/mods/ResidentMatch.php
echo "<p class='quiet'>Looking for a fight? <a href='targets.php#near'>Who is worth the walk</a> says how each would go before you spend the energy. Looking for who is related to whom? <a href='dynasties.php'>The great houses</a>. Wondering what they believe? <a href='faith.php'>Faiths and chapels</a>.</p>";
if (count($cities) > 1) {
    echo "<nav class='tabs' aria-label='City'>";
    foreach ($cities as $id => $c) {
        echo "<a href='residents.php?city={$id}'" . ($id === $city ? " class='on' aria-current='page'" : '') . '>' . text_show($c['cityname']) . ' <small>' . number_format((int)$c['n']) . '</small></a>';
    }
    echo '</nav>';
}
// whoever has strong feelings about you first, then those nearest your own level
$pages = max(1, (int)ceil((int)$cities[$city]['n'] / MCC_RESIDENT_PAGE));
$page = min($pages, max(1, in_int('p', 1, $_GET)));
$bond = 'LEFT JOIN `v4_resident_bonds` AS `b` ON `b`.`resident` = `r`.`userid` AND `b`.`userid` = ?';
$people = $db->all('SELECT `r`.*, `u`.`username`, `u`.`level`, `u`.`hospital`, `u`.`jail` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
    INNER JOIN (SELECT `r`.`userid`, ABS(COALESCE(`b`.`standing`, 0)) >= 3 AS `known`, ABS(CAST(`u`.`level` AS SIGNED) - ?) AS `off` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` ' . $bond . ' WHERE `r`.`state` = 1 AND `r`.`home` = ?
        ORDER BY `known` DESC, `off`, `u`.`level`, `r`.`userid` LIMIT ' . MCC_RESIDENT_PAGE . ' OFFSET ' . ($page - 1) * MCC_RESIDENT_PAGE . ') AS `one` ON `one`.`userid` = `r`.`userid` ORDER BY `one`.`known` DESC, `one`.`off`, `u`.`level`, `u`.`userid`', [(int)$ir['level'], $userid, $city]);
$up = $page > 1 ? [] : $db->all('SELECT `r`.*, `u`.`username`, `u`.`level`, `u`.`hospital`, `u`.`jail`, `b`.`standing`, `b`.`note` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
    INNER JOIN ((SELECT `r`.`userid`, ABS(`b`.`standing`) AS `feels` FROM `v4_resident_bonds` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`resident` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `b`.`userid` = ? AND `b`.`standing` <> 0 AND `r`.`home` = ? AND ' . resident_up_sql('r', 'u') . '
        ORDER BY `feels` DESC, `r`.`did_at` DESC, `r`.`userid` DESC LIMIT 12) UNION ALL (SELECT STRAIGHT_JOIN `r`.`userid`, 0 FROM `v4_residents` AS `r` FORCE INDEX (`lately`) INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` ' . $bond . ' WHERE `r`.`home` = ? AND ' . resident_up_sql('r', 'u') . ' AND COALESCE(`b`.`standing`, 0) = 0
        ORDER BY `r`.`did_at` DESC, `r`.`userid` DESC LIMIT 12)) AS `one` ON `one`.`userid` = `r`.`userid` ' . $bond . ' ORDER BY `one`.`feels` DESC, `r`.`did_at` DESC, `u`.`userid` DESC LIMIT 12', [$userid, $city, (int)date('G'), $userid, $city, (int)date('G'), $userid]);
people_prime([...array_column($people, 'userid'), ...array_column($up, 'userid')]);
echo resident_house($people, (string)$cities[$city]['cityname']) . talk_pager($page, $pages, fn (int $n): string => "residents.php?city={$city}&p={$n}");
if ($up) {
    echo "<h4>Up and about</h4><ul class='people'>";
    foreach ($up as $p) {
        echo people_row($p, "Level {$p['level']}, " . e(lcfirst(resident_words()['trades'][$p['trade']][0])) . ". " . e(resident_doing($p)) . '.', '<small>' . ($p['note'] !== null ? e(resident_feels((int)$p['standing'])) : '') . '</small>');
    }
    echo '</ul>';
}
$gangs = $db->all('SELECT `x`.`charter`, `g`.`gangID`, `g`.`gangNAME`, `g`.`gangCAPACITY`, `c`.`cityname`, (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID`) AS `n`, (SELECT COUNT(*) FROM `v4_resident_gangs`) AS `all` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city` ORDER BY `x`.`city` = ? DESC, `g`.`gangRESPECT` + 4 * `x`.`members` DESC, `x`.`gang` LIMIT ' . MCC_RESIDENT_GANG_LIST, [$city]);
if ($gangs) {
    echo "<h4>Their gangs</h4><ul class='rs-gangs'>";
    foreach ($gangs as $g) {
        echo "<li><a href='gangs.php?action=view&amp;ID={$g['gangID']}'>" . gang_show($g['gangNAME']) . '</a><span>' . text_show($g['cityname'] ?? '') . ', ' . number_format((int)$g['n']) . ' of ' . number_format((int)$g['gangCAPACITY']) . '. ' . e(resident_charter($g['charter'])[3] ?? '') . '</span></li>';
    }
    echo '</ul>' . ((int)$gangs[0]['all'] > count($gangs) ? "<p><small>The ones here and the biggest elsewhere, of " . number_format((int)$gangs[0]['all']) . ". <a href='gangcentral.php'>Every gang there is</a></small></p>" : '');
}
$h->endpage();
