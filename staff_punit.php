<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Staff: federal jail, mail and forum bans, and who shares an IP address. The punishing itself is staff_punish(). */
global $db, $h, $userid, $domain;
require_once('sglobals.php');
staff_need('manage_punishments');

/** What each ban is called, by the kind staff_punish() knows it as: title, what it does, form id, submit address, button. */
const MCC_PUNISHMENTS = [
    'fed' => ['Jail a player', 'Federal jail: they can do nothing in the game until it ends.', 'staff_feduser', 'fedsub', 'Jail them'],
    'mail' => ['Mail ban', 'They cannot read or send mail until it ends. They are told, with the reason.', 'staff_mailbanuser', 'mailsub', 'Ban from mail'],
    'forum' => ['Forum ban', 'They cannot use the forums until it ends. They are told, with the reason.', 'staff_forumbanuser', 'forumsub', 'Ban from the forums'],
];
/** Lifting them: title, form id, submit address, button, column, the message the player gets. */
const MCC_PARDONS = [
    'fed' => ['Unjail a player', 'staff_unfeduser', 'unfedsub', 'Let them out', 'fedjail', ''],
    'mail' => ['Lift a mail ban', 'staff_unmailbanuser', 'unmailsub', 'Lift the ban', 'mailban', 'You were unbanned from mail. You can now use it again.'],
    'forum' => ['Lift a forum ban', 'staff_unforumbanuser', 'unforumsub', 'Lift the ban', 'forumban', 'You were unbanned from the forums. You can now use them again.'],
];

match ($_GET['action'] ?? '') {
    'fedform', 'fedsub' => punish_page('fed'),
    'mailform', 'mailsub' => punish_page('mail'),
    'forumform', 'forumsub' => punish_page('forum'),
    'unfedform', 'unfedsub' => pardon_page('fed'),
    'unmailform', 'unmailsub' => pardon_page('mail'),
    'unforumform', 'unforumsub' => pardon_page('forum'),
    'fedeform', 'fedesub' => sentence_page(),
    'ipform', 'ipsub' => ip_page(),
    'massjailip' => mass_jail(),
    default => page_stop('No such page', 'Pick something from the staff panel.', 'help', 'staff.php', 'Staff panel'),
};

function punish_page(string $kind): void
{
    [$title, $lede, $form, $submit, $button] = MCC_PUNISHMENTS[$kind];
    $said = '';
    if (staff_sent($form, $said)) {
        $target = staff_user();
        $why    = staff_punish($kind, $target, in_int('days', 0, $_POST), in_str('reason', 1000, '', $_POST));
        $said   = $why === null ? staff_done("{$target['username']} [{$target['userid']}]: " . ($kind === 'fed' ? 'jailed.' : 'banned.')) : staff_error($why);
    }
    echo staff_page_head($title, $lede) . $said . staff_form("staff_punit.php?action={$submit}", $form,
        staff_user_field('Player', 'user', in_int('XID', 0, $_GET)) . staff_field('Days', 'days', '', 'number') . staff_field('Reason', 'reason', '', 'text', 'The player sees this'), $button, [], 'danger');
}

/** Everybody under one kind of punishment, as options for a list. */
function punished(string $column): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `userid`, `username`, `{$column}` AS `n` FROM `users` WHERE `{$column}` > 0 ORDER BY `username` LIMIT 1000") as $r) {
        $out[$r['userid']] = "{$r['username']} [{$r['userid']}]" . ($column === 'fedjail' ? '' : ", {$r['n']} days left");
    }
    return $out;
}

function pardon_page(string $kind): void
{
    global $db, $userid;
    [$title, $form, $submit, $button, $column, $tell] = MCC_PARDONS[$kind];
    $said = '';
    if (staff_sent($form, $said)) {
        $target = staff_user();
        $id     = (int)($target['userid'] ?? 0);
        if ($target === null) {
            $said = staff_error('There is no such player.');
        } elseif ($id === (int)$userid && !check_access('administrator')) {
            $said = staff_error('Somebody else has to lift a punishment of your own.');
        } else {
            $freed = $db->transaction(function () use ($db, $id, $target, $kind, $column, $tell, $userid): bool {
                if ($db->exec("UPDATE `users` SET `{$column}` = 0 WHERE `userid` = ? AND `{$column}` > 0", [$id]) !== 1) {
                    return false;
                }
                if ($kind === 'fed') {
                    $db->run('DELETE FROM `fedjail` WHERE `fed_userid` = ?', [$id]);
                    $db->insert('unjaillogs', ['ujaJAILER' => (int)$userid, 'ujaJAILED' => $id, 'ujaTIME' => time()]);
                } else {
                    event_add($id, $tell);
                }
                staff_log(['fed' => 'Unfedded', 'mail' => 'Un-mailbanned', 'forum' => 'Un-forumbanned'][$kind] . " {$target['username']} [{$id}]");
                return true;
            });
            $said = $freed ? staff_done("{$target['username']} [{$id}]: " . ($kind === 'fed' ? 'let out.' : 'ban lifted.')) : staff_error('That player is not under that punishment.');
        }
    }
    $who = punished($column);
    echo staff_page_head($title) . $said
        . ($who ? staff_form("staff_punit.php?action={$submit}", $form, staff_select('Player', 'user', $who), $button) : "<p class='quiet'>Nobody to choose from.</p>");
}

function sentence_page(): void
{
    global $db, $userid;
    $said = '';
    if (staff_sent('staff_fededit', $said)) {
        $target = staff_user();
        $id     = (int)($target['userid'] ?? 0);
        $days   = in_int('days', 0, $_POST);
        $reason = strip_tags(in_str('reason', 1000, '', $_POST));
        if ($target === null || $days < 1 || $days > MCC_PUNISH_MAX_DAYS || $reason === '') {
            $said = staff_error('Choose a player and give a number of days and a reason.');
        } elseif (!staff_may_touch($id) || $id === (int)$userid) {
            $said = staff_error('You cannot change that player\'s sentence.');
        } else {
            $done = $db->transaction(function () use ($db, $id, $target, $days, $reason, $userid): bool {
                if ((int)$db->value('SELECT `fedjail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id], 0) === 0) {
                    return false;
                }
                $db->run('DELETE FROM `fedjail` WHERE `fed_userid` = ?', [$id]);
                $db->insert('fedjail', ['fed_userid' => $id, 'fed_days' => $days, 'fed_jailedby' => (int)$userid, 'fed_reason' => $reason]);
                $db->insert('jaillogs', ['jaJAILER' => (int)$userid, 'jaJAILED' => $id, 'jaDAYS' => $days, 'jaREASON' => $reason, 'jaTIME' => time()]);
                staff_log("Edited {$target['username']} [{$id}]'s fedjail sentence to {$days} days, reason: {$reason}");
                return true;
            });
            $said = $done ? staff_done("{$target['username']}'s sentence is now {$days} days.") : staff_error('That player is not in federal jail.');
        }
    }
    $who = [];
    foreach ($db->all('SELECT `userid`, `username`, `fed_days` FROM `users` LEFT JOIN `fedjail` ON `fed_userid` = `userid` WHERE `fedjail` > 0 ORDER BY `username` LIMIT 1000') as $r) {
        $who[$r['userid']] = "{$r['username']} [{$r['userid']}], " . (int)$r['fed_days'] . ' days left';
    }
    echo staff_page_head('Edit a sentence', 'The new number of days replaces what is left.') . $said
        . ($who ? staff_form('staff_punit.php?action=fedesub', 'staff_fededit', staff_select('Player', 'user', $who, in_int('XID', 0, $_GET)) . staff_field('Days', 'days', '', 'number') . staff_field('Reason', 'reason'), 'Change it')
            : "<p class='quiet'>Nobody is in federal jail.</p>");
}

/** Who was last seen on an address, richest information first for spotting one person with several accounts. */
function ip_users(string $ip): array
{
    global $db;
    return $db->all('SELECT `userid`, `username`, `level`, `money`, `fedjail`, EXISTS(SELECT 1 FROM `users_roles` AS `ur` WHERE `ur`.`userid` = `users`.`userid`) AS `staff` FROM `users` WHERE `lastip` = ? ORDER BY `userid` LIMIT 500', [$ip]);
}

function ip_page(string $said = '', string $ip = ''): void
{
    global $domain, $userid;
    if ($ip === '' && staff_sent('staff_ipsearch', $said)) {
        $ip   = in_str('ip', 45, '', $_POST);
        $said = '';
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            $said = staff_error('That is not an IP address.');
            $ip   = '';
        } else {
            staff_log("Searched for players on IP {$ip}");
        }
    }
    echo staff_page_head('IP search', 'Everybody last seen on one address.') . $said . staff_form('staff_punit.php?action=ipsub', 'staff_ipsearch', staff_field('IP address', 'ip', $ip), 'Search');
    if ($ip === '') {
        return;
    }
    $rows  = [];
    $boxes = '';
    foreach (ip_users($ip) as $r) {
        $rows[] = [staff_who($r['userid'], $r['username']), number_format((int)$r['level']), money_formatter((int)$r['money']), $r['fedjail'] ? 'In federal jail' : ''];
        if (!$r['fedjail'] && (!$r['staff'] || ((int)$r['userid'] !== (int)$userid && !check_access('administrator', (int)$r['userid']) && staff_may_touch((int)$r['userid'])))) {
            $boxes .= staff_field("{$r['username']} [{$r['userid']}]", "jail[{$r['userid']}]", true, 'checkbox');
        }
    }
    echo '<h4>' . e($ip) . '</h4>' . staff_table(['Player', 'Level', 'Money', 'Now'], $rows, 'Nobody was last seen there.');
    if ($boxes !== '') {
        echo '<h4>Jail them</h4>' . staff_form('staff_punit.php?action=massjailip', 'staff_massjail', $boxes . staff_field('Days', 'days', 300, 'number')
            . staff_field('Reason', 'reason', "Same IP users, Mail fedjail@{$domain} with your case."), 'Jail everybody ticked', ['ip' => $ip], 'danger');
    }
}

function mass_jail(): void
{
    $said = '';
    $ip   = in_str('ip', 45, '', $_POST);
    $ip   = filter_var($ip, FILTER_VALIDATE_IP) === false ? '' : $ip;
    if (staff_sent('staff_massjail', $said)) {
        $ticked = is_array($_POST['jail'] ?? null) ? $_POST['jail'] : [];
        $done   = [];
        $why    = 'Tick at least one player.';
        // only players who really are on that address, whatever numbers the form sends back
        foreach ($ip === '' ? [] : ip_users($ip) as $r) {
            if (isset($ticked[$r['userid']])) {
                $no = staff_punish('fed', $r, in_int('days', 0, $_POST), in_str('reason', 1000, '', $_POST));
                $no === null ? $done[] = "{$r['username']} [{$r['userid']}]" : $why = $no;
            }
        }
        $said = $done ? staff_done('Jailed: ' . implode(', ', $done) . '.') : staff_error($why);
    }
    ip_page($said, $ip);
}
$h->endpage();
