<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: a player's profile. The card and the comments are in engine/mods/Profile.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
$id = in_int('u', 0, $_GET);
$r = $id < 1 ? null : $db->row('SELECT `u`.*, `c`.`cityname`, `g`.`gangNAME`, `f`.`fed_days`, `f`.`fed_reason`, (SELECT `hNAME` FROM `houses` WHERE `hWILL` = `u`.`maxwill` LIMIT 1) AS `hNAME`, (SELECT COUNT(*) FROM `referals` WHERE `refREFER` = `u`.`userid`) AS `referals`
    FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0 LEFT JOIN `fedjail` AS `f` ON `f`.`fed_userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$id]);
if ($r === null) {
    echo '<h3>Profile</h3>' . talk_empty('search', 'Nobody by that number', "They moved on, or they never existed. <a href='search.php'>Look for somebody else</a>.");
    $h->endpage();
    exit;
}
$me = $id === $userid;
$staff = check_access('manage_punishments');
$name = e((string)$r['username']);
$pic = safe_url((string)$r['display_pic']);
$resident = resident_named((string)$r['username']);
$role = [0 => 'NPC', 1 => 'Member', 2 => 'Owner', 3 => 'Secretary', 5 => 'Assistant'][(int)$r['user_level']] ?? 'Member';
$duties = (int)$r['user_level'] > 1 ? text_from_html($r['duties']) : '';

echo "<h3 class='pf-h'>{$name}</h3><div class='pf-top'>" . art_face_img($id, 148) . "<div class='pf-id'><p class='pf-name'>" . perk_name($id, (string)$r['username']) . " <span class='quiet'>#{$id}</span></p><p>" . people_status($r) . ' in ' . text_show($r['cityname'] ?? 'nowhere anybody knows') . '.' . ($resident ? '' : ' <span class="quiet">Last seen ' . talk_when((int)$r['laston']) . '.</span>') . '</p><p>'
    . ((int)$r['user_level'] !== 1 && !$resident ? "<span class='tag gold'>{$role}</span> " : '') . ((int)$r['donatordays'] > 0 ? "<span class='tag gold' title='" . number_format((int)$r['donatordays']) . " days left'>Donator</span> " : '')
    . ($r['gangNAME'] !== null ? "Runs with <a href='gangs.php?action=view&amp;ID={$r['gang']}'>" . gang_show($r['gangNAME']) . '</a>.' : 'Runs with nobody.') . '</p>' . ($duties !== '' && $duties !== 'N/A' ? "<p class='quiet'>" . text_show($duties) . '</p>' : '') . "<div class='pf-do'>";
if ($me) {
    echo "<a class='btn' href='preferences.php'>Change how you look</a><a class='btn ghost' href='achievements.php'>Your medals</a><a class='btn ghost' href='record.php?u={$id}'>Your record</a>";
} elseif ($resident) {                     // nobody is there to read a letter or be married
    echo "<a class='btn' href='attack.php?ID={$id}'>Attack</a><a class='btn ghost' href='bounties.php?target={$id}'>Put a price on them</a><a class='btn ghost' href='residents.php'>Residents</a>";
} else {
    echo "<a class='btn' href='attack.php?ID={$id}'>Attack</a><a class='btn ghost' href='mailbox.php?action=compose&amp;ID={$id}'>Write</a><a class='btn ghost' href='sendcash.php?ID={$id}'>Send cash</a><details class='pf-more' id='pf-more'><summary class='btn ghost'>More</summary><ul>";
    $more = ["home.php?u={$id}" => 'Visit their place', "bounties.php?target={$id}" => 'Put a price on them', "contactlist.php?action=add&amp;ID={$id}" => 'Add to contacts', "marriage.php?to={$id}" => 'Propose'];
    if ((int)$set['sendcrys_on']) {
        $more["sendcrys.php?ID={$id}"] = 'Send crystals';
    }
    if ((int)$set['sendbank_on'] && (int)$ir['bankmoney'] >= 0 && (int)$r['bankmoney'] >= 0) {
        $more["sendbank.php?ID={$id}"] = 'Bank transfer';
    }
    if ((int)$set['sendbank_on'] && (int)$ir['cybermoney'] >= 0 && (int)$r['cybermoney'] >= 0) {
        $more["sendcyber.php?ID={$id}"] = 'Cyber bank transfer';
    }
    if ((int)$ir['donatordays'] > 0) {
        $more += ["friendslist.php?action=add&amp;ID={$id}" => 'Add as a friend', "blacklist.php?action=add&amp;ID={$id}" => 'Add as an enemy'];
    }
    $more["preport.php?ID={$id}"] = 'Report to staff';
    foreach ($more as $to => $label) {
        echo "<li><a href='{$to}'>{$label}</a></li>";
    }
    echo '</ul></details>';
}
echo '</div></div></div>';
if ((int)$r['fedjail'] > 0) {
    echo "<div class='profile-status jail'><b>In federal jail</b> for " . number_format((int)$r['fed_days']) . ' more ' . ((int)$r['fed_days'] === 1 ? 'day' : 'days') . '<br /><small>' . text_show(text_from_html($r['fed_reason'])) . '</small></div>';
}
echo $resident ? resident_panel($r, $ir) : '';
echo profile_card($r) . museum_plaques($id);
$hp = (int)$r['maxhp'] > 0 ? min(100, round((int)$r['hp'] * 100 / (int)$r['maxhp'])) : 0;
echo "<div class='pf-body'><section><h4>What is known</h4><dl class='pf-facts'><dt>Health</dt><dd><span class='bar' style='--v:{$hp}%;--c:#F0625D'><i></i></span>" . number_format((int)$r['hp']) . ' of ' . number_format((int)$r['maxhp']) . '</dd><dt>Cash on them</dt><dd>' . money_formatter((int)$r['money']) . '</dd><dt>Crystals</dt><dd>' . number_format((int)$r['crystals'])
    . '</dd><dt>Lives in</dt><dd>' . ($r['hNAME'] !== null ? text_show(text_from_html($r['hNAME'])) : 'Unknown') . '</dd><dt>Gender</dt><dd>' . e((string)$r['gender']) . '</dd><dt>Friends</dt><dd>' . number_format((int)$r['friend_count']) . '</dd><dt>Enemies</dt><dd>' . number_format((int)$r['enemy_count']) . '</dd><dt>Brought in</dt><dd>' . number_format((int)$r['referals'])
    . ((int)$r['referals'] === 1 ? ' player' : ' players') . '</dd><dt>Joined</dt><dd>' . date('j F Y', (int)$r['signedup']) . '</dd><dt>Last logged in</dt><dd>' . talk_when((int)$r['last_login']) . '</dd></dl>'
    . ($me ? '' : "<p><a href='achievements.php?u={$id}'>Medals</a> &nbsp; <a href='record.php?u={$id}'>Fight record</a></p>") . '</section><section>'
    . ($pic !== '' ? "<img class='pf-pic' src='{$pic}' alt='Picture chosen by {$name}' width='150' height='150' loading='lazy' referrerpolicy='no-referrer' />" : '') . profile_comments_block($id, $userid, check_access('manage_users')) . '</section></div>';
if ($staff) {
    $hosts = isset($_GET['hosts']);           // looking a name up can take seconds, so only when asked
    $host = fn (string $ip): string => !$hosts ? '' : '<br /><small>' . e(filter_var($ip, FILTER_VALIDATE_IP) ? ((string)@gethostbyaddr($ip) ?: 'no name') : 'not an address') . '</small>';
    $ips = ['Last page' => (string)$r['lastip'], 'Last login' => (string)$r['lastip_login'], 'Sign-up' => (string)$r['lastip_signup']];
    echo "<section class='pf-staff'><h4>For staff</h4><p class='pf-do'><a class='btn ghost' href='jailuser.php?userid={$id}'>Federal jail</a><a class='btn ghost' href='mailban.php?userid={$id}'>Mail ban</a></p><div><dl class='pf-facts'>";
    foreach ($ips as $label => $ip) {
        echo "<dt>{$label}</dt><dd>" . ($ip === '' ? 'None' : e($ip) . $host($ip)) . '</dd>';
    }
    echo '</dl>' . ($hosts ? '' : "<p><a href='viewuser.php?u={$id}&amp;hosts=1'>Look up the host names</a></p>") . "</div><form action='staffnotes.php' method='post'><label for='pf-notes'>Staff notes</label><textarea id='pf-notes' rows='6' name='staffnotes'>" . e((string)$r['staffnotes']) . "</textarea><input type='hidden' name='ID' value='{$id}' />" . request_csrf_html('staffnotes') . "<button type='submit' class='ghost'>Save notes</button></form></section>";
}
$h->endpage();
