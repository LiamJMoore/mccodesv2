<?php
declare(strict_types=1);

/**
 * LMCodes: the first faces. Whoever arrived today is shown four doors, each with one name on it: somebody to meet, a gang, a post in a
 * company and a fight they can take. welcome.php is the page; faces_home() is the card on the home page that leads there, from the first
 * three crimes until they have a gang and a post, or put it away. faces_new() tells somebody who has been here a while that there is a new face.
 *
 * People come before residents behind every door: a mentor, then a player who is about or was lately, and only then a resident; a players' gang and a
 * players' company before the residents' own. Each door asks the database once or twice, and nothing here writes but the note that faces_new() was read.
 */
const MCC_FACES_LATELY = 7 * 86400;        // a player seen since then is worth writing to
const MCC_FACES_NEW = 7 * 86400;           // somebody is news to the old hands for this long...
const MCC_FACES_TOLD = [3600, 86400];      // ...the line stays this long once it has been seen, and nothing more is said for this long

/** What a player has already, and who is about. One query, once a page. 'ask' and 'letter' are [number, name (HTML), side], or null. */
function faces_facts(array $ir): array
{
    return once('faces_facts_' . (int)$ir['userid'], function () use ($ir): array {
        global $db;
        $id = (int)$ir['userid'];
        $r = $db->row("SELECT (SELECT GROUP_CONCAT(`prompt`) FROM `v4_prompts` WHERE `userid` = ?) AS `put`, EXISTS (SELECT 1 FROM `v4_mentoring` WHERE `live` = ?) AS `mentor`,
            (SELECT `f`.`name` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` WHERE `s`.`userid` = ?) AS `post`,
            (SELECT CONCAT(`f`.`id`, '|', `a`.`side`, '|', `f`.`name`) FROM `v4_firm_asks` AS `a` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `a`.`firm` WHERE `a`.`userid` = ? ORDER BY `a`.`side` = 'invited' DESC, `a`.`id` DESC LIMIT 1) AS `ask`,
            (SELECT CONCAT(`g`.`gangID`, '|asks|', `g`.`gangNAME`) FROM `applications` AS `a` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `a`.`appGANG` WHERE `a`.`appUSER` = ? ORDER BY `a`.`appID` DESC LIMIT 1) AS `letter`,
            (SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` <> 0 AND `userid` <> ?) AS `about`", [$id, $id, $id, $id, $id, time() - MCC_ONLINE_SECONDS, $id]);
        $of = function (?string $s, bool $gang): ?array {
            [$n, $side, $name] = explode('|', (string)$s, 3) + [1 => '', 2 => ''];
            return $name === '' ? null : [(int)$n, $gang ? gang_show($name) : e($name), $side];
        };
        return ['put' => explode(',', (string)$r['put']), 'mentor' => (bool)$r['mentor'], 'post' => $r['post'] === null ? null : e((string)$r['post']), 'ask' => $of($r['ask'], false), 'letter' => $of($r['letter'], true), 'about' => once("players_about_{$id}", fn (): int => (int)$r['about'])];
    });
}

/** Whether there are residents to explain, as the staff page has it. No query. */
function faces_residents(): bool
{
    return (int)($GLOBALS['set']['resident_target'] ?? 0) > 0;
}

// ---- the four doors

/** Somebody to meet: a row for people_row(), with 'as' => 'mentor', 'player' or 'resident'. Null when there is nobody at all. */
function faces_meet(array $ir): ?array
{
    global $db;
    $id = (int)$ir['userid'];
    $m = kin_is_new($ir) ? mentors_for($id, 1)[0] ?? null : null;
    if ($m !== null) {
        return $m + ['as' => 'mentor'];
    }
    $rows = players_lately($id, 20, MCC_FACES_LATELY);
    if ($rows) {                                             // of those who are here, the nearest in level; of those who are not, whoever left last
        $here = array_values(array_filter($rows, fn (array $r): bool => (int)$r['laston'] > time() - MCC_ONLINE_SECONDS));
        usort($here, fn (array $a, array $b): int => abs((int)$a['level'] - (int)$ir['level']) <=> abs((int)$b['level'] - (int)$ir['level']));
        return ($here[0] ?? $rows[0]) + ['as' => 'player'];
    }
    $w = resident_work_sql($ir);                             // whoever stands first under "Work going today": the order is that of resident_work()
    $r = $db->row("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `u`.`user_level` FROM {$w['from']} WHERE {$w['where']} AND `u`.`user_level` = 0 AND `u`.`level` BETWEEN ? AND ?
        ORDER BY ABS(CAST(`u`.`level` AS SIGNED) - ?), CRC32(CONCAT(`u`.`userid`, ?)), `u`.`userid` LIMIT 1", [...$w['with'], max(1, (int)$ir['level'] - 9), (int)$ir['level'] + 9, (int)$ir['level'], date('Y-m-d')]);
    return $r === null ? null : $r + ['as' => 'resident'];
}

/** A company that would take this player on now: ['id', 'name' (plain), 'npc', 'city', 'post' => key, 'title', 'wage' => a day, or 0 where it is for the two of them to settle]. Players' companies first, then the best paid. One query. */
function faces_post(array $ir): ?array
{
    global $db;
    $id = (int)$ir['userid'];
    $cols = '`f`.`id`, `f`.`name`, `f`.`npc`, `f`.`kind`, `f`.`size`, `c`.`cityname`';
    $held = fn (string $and): string => "(SELECT GROUP_CONCAT(`s`.`post`) FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `w` ON `w`.`userid` = `s`.`userid` WHERE `s`.`firm` = `f`.`id`{$and}) AS `held`";
    $best = null;
    foreach ($db->all("(SELECT {$cols}, {$held('')} FROM `v4_firms` AS `f` INNER JOIN `users` AS `o` ON `o`.`userid` = `f`.`owner` AND `o`.`laston` > ? LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `f`.`city`
            WHERE `f`.`npc` = 0 AND `f`.`state` = 'open' AND `f`.`hiring` <> '' AND `f`.`owner` <> ? ORDER BY `o`.`laston` DESC, `f`.`id` LIMIT 20)
        UNION ALL (SELECT {$cols}, {$held(' AND `w`.`user_level` <> 0')} FROM `v4_firms` AS `f` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `f`.`city` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`hiring` <> '' ORDER BY `f`.`id` LIMIT 40)", [time() - MCC_FACES_LATELY, $id]) as $f) {
        $on = array_filter(explode(',', (string)$f['held']));
        $npc = (int)$f['npc'] === 1;
        if ($best !== null && $npc && !$best['npc']) {
            break;
        }
        $free = $npc ? resident_firm_free($f['kind'], (int)$f['size'], $on) : firm_places($f['kind'], (int)$f['size']);
        foreach ($npc ? [] : $on as $post) {
            $free[$post]--;
        }
        foreach (array_filter($free, fn (int $n): bool => $n > 0) as $post => $n) {
            $wage = $npc ? resident_post_wage($f['kind'], $post, (int)$ir['level']) : 0;
            if ($best === null || ($npc && $wage > $best['wage'])) {
                $best = ['id' => (int)$f['id'], 'name' => (string)$f['name'], 'npc' => $npc, 'city' => (string)$f['cityname'], 'post' => $post, 'title' => MCC_FIRMS[$f['kind']]['posts'][$post][0], 'wage' => $wage];
            }
        }
    }
    return $best;
}

/**
 * Somebody to fight: a row for people_row(), with 'say' (HTML). A resident in this city whom they could beat; for somebody with nothing in their hands yet, or nobody
 * like that to be found, the easiest fighter in the tent they have not beaten. Null when there is neither.
 */
function faces_fight(array $ir): ?array
{
    global $db;
    $armed = (int)$ir['equip_primary'] > 0 || (int)$ir['equip_secondary'] > 0;
    $near = function (bool $any) use ($ir): ?array {
        foreach (resident_matches($ir) as $r) {
            if ((int)$r['location'] === (int)$ir['location'] && ($any || $r['read'][1] !== 'bad')) {
                return $r + ['say' => "<b class='t-{$r['read'][1]}'>{$r['read'][0]}.</b> Level " . number_format((int)$r['level']) . '.'];
            }
        }
        return null;
    };
    if ($armed && ($r = $near(false)) !== null) {
        return $r;
    }
    $r = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`user_level`, MAX(`c`.`cb_money`) AS `prize` FROM `challengebots` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`cb_npcid`
        WHERE `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`hp` >= 5 AND `u`.`userid` <> ? AND NOT EXISTS (SELECT 1 FROM `challengesbeaten` AS `b` WHERE `b`.`userid` = ? AND `b`.`npcid` = `c`.`cb_npcid`)
        GROUP BY `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`user_level` ORDER BY `u`.`level`, `prize`, `u`.`userid` LIMIT 1', [(int)$ir['location'], (int)$ir['userid'], (int)$ir['userid']]);
    if ($r === null) {
        return $armed ? null : $near(true);          // no tent to start in: the weapon they are told to put on first changes the odds
    }
    return $r + ['tent' => true, 'say' => 'Level ' . number_format((int)$r['level']) . ', in the battle tent. Pays ' . money_formatter((int)$r['prize']) . ' the first time.'];
}

// ---- the home page

/** The card that leads to the four doors, or ''. $ready: they have had a look round. Doors they have been through are left out. */
function faces_home(array $ir, bool $ready): string
{
    if (!kin_is_new($ir)) {
        return '';
    }
    $f = faces_facts($ir);
    $gang = (int)$ir['gang'] > 0;
    if ((!$ready && !in_array('welcome', $f['put'], true)) || in_array('welcome-off', $f['put'], true) || ($gang && $f['post'] !== null)) {
        return '';
    }
    $doors = ['meet' => 'Somebody to meet', 'gang' => $gang ? '' : 'A gang', 'post' => $f['post'] !== null ? '' : 'A post', 'fight' => 'A fight'];
    $links = '';
    foreach (array_filter($doors) as $at => $words) {
        $links .= "<a href='welcome.php#{$at}'>{$words}</a>";
    }
    return "<section class='kin-card faces'>" . ui_icon('users', 30) . "<div><h4>It is easier with company</h4><nav aria-label='Company'>{$links}</nav></div>" . prompt_close('welcome-off') . '</section>';
}

/** For somebody at the start, one line: who is here, and what a resident is. '' in a game with neither. */
function faces_here(array $ir): string
{
    $n = faces_facts($ir)['about'];
    $say = ($n > 0 ? "<a href='usersonline.php'>" . number_format($n) . ($n === 1 ? ' player is' : ' players are') . ' here now</a>. ' : '') . (faces_residents() ? 'Names marked <b>resident</b> are played by the computer. Everybody else is a person.' : '');
    return $say === '' ? '' : "<p class='faces-here'>" . trim($say) . '</p>';
}

/** SQL for home_facts(): the newest player who has nobody to ask, "number|level|when|name", for somebody who could mentor and has never said yes or no to it. ['NULL', []] for anybody else. */
function faces_new_sql(array $ir): array
{
    return !isset($ir['mailban']) || mentor_bar($ir) !== null ? ['NULL', []] : ["(SELECT CONCAT_WS('|', `n`.`userid`, `n`.`level`, `n`.`signedup`, `n`.`username`) FROM `users` AS `n` FORCE INDEX (`v5_seek`) WHERE `n`.`user_level` > 0 AND `n`.`signedup` > ? AND `n`.`laston` > 0 AND `n`.`userid` <> ?
        AND NOT EXISTS (SELECT 1 FROM `v4_mentoring` WHERE `live` = `n`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_mentors` WHERE `userid` = ?) ORDER BY `n`.`signedup` DESC, `n`.`userid` DESC LIMIT 1)", [time() - MCC_FACES_NEW, (int)$ir['userid'], (int)$ir['userid']]];
}

/** A line for whoever has been here a while: there is a new face, and here is how to be of use. Once for each, and once a day at most; it stays for an hour, so that going to look does not lose it. */
function faces_new(array $ir, ?int $now = null): string
{
    global $db;
    [$face, $told] = home_facts($ir)['face'] ?? ['', 0];
    [$who, $level, $came, $name] = explode('|', $face, 4) + [0, 0, 0, ''];
    $now ??= time();
    if ($name === '' || ($told > 0 && $told <= $now - MCC_FACES_TOLD[0] && ($told > $now - MCC_FACES_TOLD[1] || (int)$came <= $told))) {
        return '';
    }
    if ($told <= $now - MCC_FACES_TOLD[0]) {
        $db->run("INSERT INTO `v4_prompts` (`userid`, `prompt`, `at`) VALUES (?, 'new-face', ?) ON DUPLICATE KEY UPDATE `at` = VALUES(`at`)", [(int)$ir['userid'], $now]);
    }
    return "<p class='faces-here'>Somebody new is in town: <a href='viewuser.php?u=" . (int)$who . "'>" . e($name) . '</a>, level ' . number_format((int)$level) . ". <a href='mentors.php'>Offer to show people round</a>, and it pays you both.</p>";
}
