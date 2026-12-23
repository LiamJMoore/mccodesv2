<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: a player's profile. The card and the comments are in engine/mods/Profile.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
$id = in_int('u', 0, $_GET);
$r = $id < 1 ? null : $db->row('SELECT `u`.*, `c`.`cityname`, `g`.`gangNAME`, `f`.`fed_days`, `f`.`fed_reason`, (SELECT `hNAME` FROM `houses` WHERE `hWILL` = `u`.`maxwill` LIMIT 1) AS `hNAME`, (SELECT COUNT(*) FROM `referals` WHERE `refREFER` = `u`.`userid`) AS `referals`,
        `t`.`dest` AS `going`, (SELECT `cityname` FROM `cities` WHERE `cityid` = `t`.`dest`) AS `going_to`,
<<<<<<< HEAD
        ' . season_profile_sql('`u`.`userid`') . ',
        `n`.`text` AS `my_note`, `n`.`colour` AS `my_colour`, (SELECT 1 FROM `v4_targets` WHERE `tg_ADDER` = ? AND `tg_ADDED` = `u`.`userid`) AS `my_target`, (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = `u`.`userid` LIMIT 1) AS `my_block`,
        EXISTS (SELECT 1 FROM `v4_museum_sets` WHERE `userid` = `u`.`userid`) AS `has_sets`, EXISTS (SELECT 1 FROM `v4_keepsakes` WHERE `userid` = `u`.`userid`) AS `has_kept`, EXISTS (SELECT 1 FROM `v4_crisis_help` WHERE `userid` = `u`.`userid`) AS `has_helped`, ' . seek_unseen_sql('u', time()) . ' AS `unseen`
    FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0 LEFT JOIN `fedjail` AS `f` ON `f`.`fed_userid` = `u`.`userid` LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `u`.`userid` AND `t`.`arrives` > UNIX_TIMESTAMP()
        LEFT JOIN `v4_notes` AS `n` ON `n`.`userid` = ? AND `n`.`about` = `u`.`userid` WHERE `u`.`userid` = ?', [$userid, $userid, $userid, $id]);
=======
        `n`.`text` AS `my_note`, `n`.`colour` AS `my_colour`, (SELECT 1 FROM `v4_targets` WHERE `tg_ADDER` = ? AND `tg_ADDED` = `u`.`userid`) AS `my_target`, ' . seek_unseen_sql('u', time()) . ' AS `unseen`, ' . fair_sql('u', 'fr', (int)$userid, time()) . '
    FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0 LEFT JOIN `fedjail` AS `f` ON `f`.`fed_userid` = `u`.`userid` LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `u`.`userid` AND `t`.`arrives` > UNIX_TIMESTAMP()
        LEFT JOIN `v4_fair` AS `fr` ON `fr`.`userid` = `u`.`userid` LEFT JOIN `v4_notes` AS `n` ON `n`.`userid` = ? AND `n`.`about` = `u`.`userid` WHERE `u`.`userid` = ?', [$userid, $userid, $id]);
>>>>>>> vx-fair
if ($r === null) {
    echo '<h3>Profile</h3>' . talk_empty('search', 'Nobody by that number', "They moved on, or they never existed. <a href='search.php'>Look for somebody else</a>.");
    $h->endpage();
    exit;
}
$me = $id === $userid;
$resident = resident_named((string)$r['username']);
if ((int)$r['unseen'] === 1 && !$me && !is_staff()) {
    $r = ['cityname' => null, 'going' => null, 'location' => 1] + $r;      // hunted, or lying low: neither the words nor the skyline say where
}
$met = $me || $resident ? '' : between_act($userid, $r);                       // before anything is read that it may change
$staff = is_staff() && check_access('manage_punishments');
$name = e((string)$r['username']);
$pic = safe_url((string)$r['display_pic']);
$role = 'NPC';
$duties = (int)$r['user_level'] > 1 ? text_from_html($r['duties']) : '';

$badge = $resident ? null : staff_shown($id);                                // null for a player, and for staff who hide their tag and are not on duty
$works = $badge !== null && $badge['staff'];
if ($works) {
    $best = staff_of_month();
    $keeps = array_filter(staff_keepsakes($badge), fn (array $k): bool => $k[1] !== 'Member of the month' || $best === null || (int)$best['userid'] !== $id);
    echo "<section class='pf-badge' style='--rk:{$badge['colour']};--rk2:{$badge['colour2']}'>" . staff_emblem($badge['emblem'], 150) . '<div><p class="pf-rank">' . e($badge['name']) . '</p>'
        . ($badge['motto'] !== '' ? "<p class='pf-motto'>" . text_show($badge['motto']) . '</p>' : ($badge['about'] !== '' ? "<p class='pf-motto'>" . text_show($badge['about']) . '</p>' : ''))
        . "<p class='pf-duty" . ($badge['duty'] ? ' lit' : '') . "'><i></i>" . ($badge['duty'] ? 'On duty now' : 'Away from the desk') . ($badge['since'] > 0 ? '<span>' . staff_since($badge['since']) . ' of service</span>' : '') . '</p></div>'
        . ($keeps || ($best !== null && (int)$best['userid'] === $id) ? "<ul class='pf-keeps'>" . ($best !== null && (int)$best['userid'] === $id ? "<li class='best'>" . staff_emblem('star', 20) . '<b>Member of the month</b></li>' : '')
            . implode('', array_map(fn (array $k): string => '<li>' . staff_emblem($k[0], 20) . '<b>' . e($k[1]) . '</b><small>' . e($k[2]) . '</small></li>', $keeps)) . '</ul>' : '') . '</section>';
}
$said = '';
if (!$me && isset($_POST['block'])) {
    if (!link_token_ok()) {
        $said = play_expired();
    } else {
        $said = block_switch($userid, $r, in_int('block', 0, $_POST) === 1);
        $r['my_block'] = talk_ignores($userid, $id) ? 1 : null;
    }
}
if ($me && isset($_POST['showcase'])) {
    if (!verify_csrf_code('showcase', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $why = showcase_save($userid, in_str('back', 8, '', $_POST), in_str('lead', 8, '', $_POST), in_str('title', 40, '', $_POST), is_array($_POST['show'] ?? null) ? $_POST['show'] : []);
        $said = $why !== null ? play_outcome('info', 'Not kept', e($why)) : play_outcome('info', 'That is how it hangs now', 'It is what everybody sees from here on.');
    }
}
$case = showcase($r);
$ranks = showcase_ranks($r, $case);
$rest = $me ? '' : fair_note($ir, $r);   // why they cannot be started on now
ob_start();                              // what stands beside them in the picture
echo "<p class='sc-rank'>" . e(profile_rank((int)$r['level'])) . "<i></i>Level {$r['level']}</p><p class='pf-name'>" . plate_or($id, perk_name($id, (string)$r['username'])) . " <span class='quiet'>#{$id}</span></p>" . showcase_title($case, $ranks) . showcase_claims_html($ranks) . '<p>' . people_status($r) . ($r['going'] === null ? ' in ' . text_show($r['cityname'] ?? 'nowhere anybody knows') : ', on the way to ' . ((int)$r['going'] === MCC_TRAVEL_ISLAND ? 'a private island' : text_show($r['going_to'] ?? 'nowhere anybody knows'))) . '.' . ($resident ? '' : ' <span class="quiet">Last seen ' . talk_when((int)$r['laston']) . '.</span>') . '</p><p>'
    . ((int)$r['user_level'] === 0 && !$resident ? "<span class='tag gold'>{$role}</span> " : '') . ((int)$r['donatordays'] > 0 ? "<span class='tag gold' title='" . number_format((int)$r['donatordays']) . " days left'>Donator</span> " : '')
    . ($r['gangNAME'] !== null ? "Runs with <a href='gangs.php?action=view&amp;ID={$r['gang']}'>" . gang_show($r['gangNAME']) . '</a>.' : 'Runs with nobody.') . '</p>' . ($duties !== '' && $duties !== 'N/A' ? "<p class='quiet'>" . text_show($duties) . '</p>' : '') . "<div class='pf-do'>";
if ($me) {
    echo "<a class='btn' href='looks.php'>Change how you look</a><a class='btn ghost' href='plates.php'>Your nameplate</a><a class='btn ghost' href='achievements.php'>Your medals</a><a class='btn ghost' href='record.php?u={$id}'>Your record</a>";
} elseif ($resident) {                     // nobody is there to read a letter or be married
    echo "<a class='btn' href='attack.php?ID={$id}'>Attack</a><a class='btn ghost' href='bounties.php?target={$id}'>Put a price on them</a><a class='btn ghost' href='targets.php?action=add&amp;ID={$id}'>Add to targets</a><a class='btn ghost' href='residents.php'>Residents</a>";
} else {
    // somebody on duty is there to help, so asking them comes before hitting them
<<<<<<< HEAD
    echo ($works && $badge['duty'] ? "<a class='btn' href='mailbox.php?action=compose&amp;ID={$id}'>Ask for help</a><a class='btn ghost' href='attack.php?ID={$id}'>Attack</a>" : "<a class='btn' href='attack.php?ID={$id}'>Attack</a><a class='btn ghost' href='mailbox.php?action=compose&amp;ID={$id}'>Write</a>") . "<a class='btn ghost' href='sendcash.php?ID={$id}'>Send cash</a>" . talk_form("viewuser.php?u={$id}", $r['my_block'] ? "<button class='ghost' name='block' value='0'>Unblock</button>" : "<button class='ghost' name='block' value='1'>Block</button>", [], 'pf-block') . "<details class='pf-more' id='pf-more'><summary class='btn ghost'>More</summary><ul>";
    $more = ["home.php?u={$id}" => 'Visit their place', "bounties.php?target={$id}" => 'Put a price on them', "targets.php?action=add&amp;ID={$id}" => 'Add to targets', "contactlist.php?action=add&amp;ID={$id}" => 'Add to contacts', "deal.php?with={$id}" => 'Make a deal', "marriage.php?to={$id}" => 'Propose'];
=======
    echo ($works && $badge['duty'] ? "<a class='btn' href='mailbox.php?action=compose&amp;ID={$id}'>Ask for help</a><a class='btn ghost' href='attack.php?ID={$id}'>Attack</a>" : "<a class='btn" . ($rest !== '' ? ' ghost' : '') . "' href='attack.php?ID={$id}'>Attack</a><a class='btn ghost' href='mailbox.php?action=compose&amp;ID={$id}'>Write</a>") . "<a class='btn ghost' href='sendcash.php?ID={$id}'>Send cash</a><details class='pf-more' id='pf-more'><summary class='btn ghost'>More</summary><ul>";
    $more = ["home.php?u={$id}" => 'Visit their place', "bounties.php?target={$id}" => 'Put a price on them', "targets.php?action=add&amp;ID={$id}" => 'Add to targets', "contactlist.php?action=add&amp;ID={$id}" => 'Add to contacts', "marriage.php?to={$id}" => 'Propose'];
>>>>>>> vx-fair
    if ((int)$set['sendcrys_on']) {
        $more["sendcrys.php?ID={$id}"] = 'Send gold';
    }
    if ((int)$set['sendbank_on'] && (int)$ir['bankmoney'] >= 0 && (int)$r['bankmoney'] >= 0) {
        $more["sendbank.php?ID={$id}"] = 'Bank transfer';
    }
    if ((int)$set['sendbank_on'] && (int)$ir['cybermoney'] >= 0 && (int)$r['cybermoney'] >= 0) {
        $more["sendcyber.php?ID={$id}"] = 'Cyber bank transfer';
    }
    $more["preport.php?ID={$id}"] = 'Report to staff';
    foreach ($more as $to => $label) {
        echo "<li><a href='{$to}'>{$label}</a></li>";
    }
    echo '</ul></details>';
}
echo '</div>';
<<<<<<< HEAD
$words = (string)ob_get_clean() . ($me ? '' : ((int)$r['unseen'] === 1 ? bounty_note($id) : '') . fair_note($ir, $r));      // a price on them (nobody says where they are, then), and why they cannot be started on now
echo "<h3 class='pf-h'>{$name}</h3>{$said}" . showcase_hero($r, $case, $words) . ($r['my_block'] ? "<p class='pf-shut'>" . ui_icon('ban', 18) . "<span><b>On your black list.</b> Nothing they send reaches you, and they are not told. They can still attack you.</span></p>" : '') . ($me ? '' : note_slip($r)) . ($me || $resident ? '' : between_section($ir, $r, $met));         // the viewer's own note, read with the row above
=======
$words = (string)ob_get_clean() . ($me ? '' : ((int)$r['unseen'] === 1 ? bounty_note($id) : '') . $rest);      // a price on them (nobody says where they are, then)
echo "<h3 class='pf-h'>{$name}</h3>{$said}" . showcase_hero($r, $case, $words) . ($me ? '' : note_slip($r));         // the viewer's own note, read with the row above
>>>>>>> vx-fair
if ((int)$r['fedjail'] > 0) {
    echo "<div class='profile-status jail'><b>In federal jail</b> for " . number_format((int)$r['fed_days']) . ' more ' . ((int)$r['fed_days'] === 1 ? 'day' : 'days') . '<br /><small>' . text_show(text_from_html($r['fed_reason'])) . '</small></div>';
}
echo $resident ? resident_panel($r, $ir) : '';
echo profile_card($r, $ranks) . ($me ? showcase_next($r, $ranks) : '') . showcase_wall($case, $me) . ($me ? showcase_form($id, $case, $ranks) : '') . ($resident ? '' : secret_worn($id) . ((int)$r['has_sets'] === 1 ? museum_plaques($id) : '') . family_profile($id));
echo $resident ? '' : season_profile($r);                // the months and the weeks they saw through to the end (engine/mods/Season.php)
$kept = $resident || (int)$r['has_kept'] === 0 ? '' : keepsakes_html($id);           // from the year's events (engine/mods/Year.php)
echo $kept !== '' ? "<section class='pf-kept'><h4>Kept from the year</h4>{$kept}</section>" : '';
$kept = $resident || (int)$r['has_helped'] === 0 ? '' : crisis_shelf($id);             // from the days the whole city was in trouble (engine/mods/CrisisView.php)
echo $kept !== '' ? "<section class='pf-kept'><h4>There when it counted</h4>{$kept}</section>" : '';
$hp = (int)$r['maxhp'] > 0 ? min(100, round((int)$r['hp'] * 100 / (int)$r['maxhp'])) : 0;
echo "<div class='pf-body'><section><h4>What is known</h4><dl class='pf-facts'><dt>Health</dt><dd><span class='bar' style='--v:{$hp}%;--c:#F0625D'><i></i></span>" . number_format((int)$r['hp']) . ' of ' . number_format((int)$r['maxhp']) . '</dd><dt>Cash on them</dt><dd>' . money_formatter((int)$r['money']) . '</dd><dt>Gold</dt><dd>' . number_format((int)$r['crystals'])
    . '</dd><dt>Lives in</dt><dd>' . ($r['hNAME'] !== null ? text_show(text_from_html($r['hNAME'])) : 'Unknown') . '</dd><dt>Gender</dt><dd>' . e((string)$r['gender']) . '</dd><dt>Friends</dt><dd>' . number_format((int)$r['friend_count']) . '</dd><dt>Brought in</dt><dd>' . number_format((int)$r['referals'])
    . ((int)$r['referals'] === 1 ? ' player' : ' players') . '</dd><dt>Joined</dt><dd>' . date('j F Y', (int)$r['signedup']) . ($resident ? '' : '</dd><dt>Last logged in</dt><dd>' . talk_when((int)$r['last_login'])) . '</dd></dl>'
    . ($me ? '' : "<p><a href='achievements.php?u={$id}'>Medals</a> &nbsp; <a href='record.php?u={$id}'>Fight record</a></p>") . '</section><section>'
    . ($pic !== '' ? "<img class='pf-pic' src='{$pic}' alt='Picture chosen by {$name}' width='150' height='150' loading='lazy' referrerpolicy='no-referrer' />" : '') . ($resident ? '' : profile_comments_block($id, $userid, is_staff() && check_access('manage_users'))) . '</section></div>';
if ($staff) {
    echo "<section class='pf-staff'><h4>For staff</h4><p class='pf-do'><a class='btn' href='staff_player.php?u={$id}'>Open their file</a><a class='btn ghost' href='jailuser.php?userid={$id}'>Federal jail</a><a class='btn ghost' href='mailban.php?userid={$id}'>Mail ban</a></p><div><p class='quiet'>Their addresses, mail and things are in the file. Reading those is written down.</p></div><form action='staffnotes.php' method='post'><label for='pf-notes'>Staff notes</label><textarea id='pf-notes' rows='6' name='staffnotes'>" . e((string)$r['staffnotes']) . "</textarea><input type='hidden' name='ID' value='{$id}' />" . request_csrf_html('staffnotes') . "<button type='submit' class='ghost'>Save notes</button></form></section>";
}
$h->endpage();
