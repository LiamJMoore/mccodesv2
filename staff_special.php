<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Staff: the newspaper, a pack from the store as a gift, and mass mail. */
global $db, $h;
require_once('sglobals.php');

/** The same mass mail, or the same pack to one player, is refused for this many seconds. */
const MCC_MASS_MAIL_AGAIN = 600;
const MCC_GIVE_PACK_AGAIN = 20;

match ($_GET['action'] ?? '') {
    'editnews', 'subnews' => newspaper(),
    'givedpform', 'givedpsub' => give_pack(),
    'massmailer' => massmailer(),
    default => page_stop('No such page', 'Pick something from the staff panel.', 'help', 'staff.php', 'Staff panel'),
};

function newspaper(): void
{
    global $db;
    staff_need('edit_newspaper');
    $now  = (string)$db->value('SELECT `content` FROM `papercontent` LIMIT 1');
    $said = '';
    $seen = md5($now);
    if (staff_sent('staff_editnews', $said)) {
        $new = strip_tags(in_str('newspaper', 60000, '', $_POST));
        if (in_str('seen', 32, '', $_POST) !== $seen) {
            $said = play_outcome('info', 'Somebody else changed the paper first', 'Your version is still in the box. Theirs now reads:<br />' . staff_text($now, true) . '<br />Saving again replaces it.');
        } else {
            $db->transaction(function () use ($db, $new): void {
                if ((int)$db->value('SELECT COUNT(*) FROM `papercontent`') === 0) {
                    $db->insert('papercontent', ['content' => $new]);
                } else {
                    $db->exec('UPDATE `papercontent` SET `content` = ?', [$new]);
                }
            });
            staff_log('Updated game newspaper');
            $said = staff_done('Newspaper updated.');
            $seen = md5($new);
        }
        $now = $new;
    }
    echo staff_page_head('The newspaper', 'What players read on the newspaper page.') . $said
        . staff_form('staff_special.php?action=subnews', 'staff_editnews', staff_field('The paper', 'newspaper', $now, 'textarea'), 'Print it', ['seen' => $seen]);
}

/** Give a player something the store sells, free. What is in it comes from the catalogue, so it is whatever the owner sells today. */
function give_pack(): void
{
    global $db;
    staff_need('manage_donator_packs');
    $said  = '';
    $goods = store_goods();
    $type  = in_int('type', 0, $_POST);
    if (staff_sent('staff_givedp', $said)) {
        $target = staff_user();
        $good   = $goods[$type] ?? null;
        if ($target === null || $good === null || !$good['contents']) {
            $said = staff_error($target === null ? 'There is no such player.' : 'Choose a pack.');
        } elseif (($why = staff_limited()) !== '') {
            $said = staff_error($why);
        } elseif ((int)$target['userid'] === (int)$GLOBALS['userid'] && !check_access('administrator')) {
            $said = staff_error('You cannot give things to yourself.');
        } else {
            $id    = (int)$target['userid'];
            $name  = (string)$good['name'];
            $got   = [];
            $given = $db->attempt(function () use ($db, $id, $type, $good, $name, &$got): bool {
                if (!staff_once("pack:{$id}:{$type}", MCC_GIVE_PACK_AGAIN) || $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]) === null) {
                    return false;
                }
                $got = store_give($id, $good['contents'])['contents'];
                event_add($id, 'The administration gave you ' . e($name) . ' from the store: ' . e(implode(', ', store_says($got))) . '.');
                return true;
            });
            if ($given) {
                staff_log("Gave {$target['username']} [{$id}] {$name} from the store: " . implode(', ', store_says($got)));
                $said = staff_done("{$target['username']} [{$id}] was given {$name}: " . implode(', ', store_says($got)) . '.');
            } else {
                $said = staff_error('That player was given exactly this a moment ago. Wait ' . MCC_GIVE_PACK_AGAIN . ' seconds if you mean to do it twice.');
            }
        }
    }
    $options = $rows = [];
    foreach ($goods as $n => $g) {
        if ($g['contents']) {
            $options[$n] = $g['name'];
            $rows[] = [e((string)$g['name']), e(ucfirst(implode(', ', store_says($g['contents']))))];
        }
    }
    echo staff_page_head('Give a store pack', 'Anything the store sells, free. They are told, and it goes in the ledger and the staff log. A lasting upgrade they own already becomes gold.') . $said
        . ($options ? staff_form('staff_special.php?action=givedpsub', 'staff_givedp', staff_user_field('Player', 'user', in_int('XID', 0, $_GET)) . staff_select('Pack', 'type', $options, $type ?: null), 'Give it') : '')
        . staff_table(['Pack', 'What is in it'], $rows, 'The store has nothing in it.');
}

/** Who a mass mail goes to: a WHERE clause on users and its values, or null when nobody was chosen. */
function mail_recipients(string $who, array $roles): ?array
{
    global $db;
    $holders = fn (string $where): string => "`userid` IN (SELECT `ur`.`userid` FROM `users_roles` AS `ur` INNER JOIN `staff_roles` AS `r` ON `r`.`id` = `ur`.`staff_role` WHERE {$where})";
    $ids     = array_values(array_unique(array_filter(array_map(fn ($r) => is_string($r) && ctype_digit($r) ? (int)$r : 0, $roles))));
    return match (true) {
        $who === 'all' => ['`user_level` > 0', []],
        $who === 'staff' => [$holders('1 = 1'), []],
        $who === 'admin' => [$holders('`r`.`administrator` = 1'), []],
        $ids !== [] => [$holders('`r`.`id` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')'), $ids],
        default => null,
    };
}

function massmailer(): void
{
    global $db;
    staff_need('mass_mail');
    $said = '';
    $text = strip_tags(in_str('text', 10000, '', $_POST));
    $who  = in_choice('recipients', ['all', 'staff', 'admin'], '', $_POST);
    if (staff_sent('staff_massmailer', $said)) {
        $roles = is_array($_POST['recipient-roles'] ?? null) ? $_POST['recipient-roles'] : [];
        $to    = mail_recipients($who, $roles);
        if ($text === '' || $to === null) {
            $said = staff_error($text === '' ? 'Write something first.' : 'Choose who it goes to.');
        } else {
            $sent = $db->transaction(function () use ($db, $to, $text): int {
                if (!staff_once('massmail:' . serialize($to) . $text, MCC_MASS_MAIL_AGAIN)) {
                    return -1;
                }
                $n = $db->exec("INSERT INTO `mail` (`mail_read`, `mail_from`, `mail_to`, `mail_time`, `mail_subject`, `mail_text`) SELECT 0, 0, `userid`, ?, 'Mass mail from Administrator', ? FROM `users` WHERE {$to[0]}",
                    [time(), str_replace(["\r\n", "\n"], '<br />', $text), ...$to[1]]);
                $db->exec("UPDATE `users` SET `new_mail` = `new_mail` + 1 WHERE {$to[0]}", $to[1]);
                return $n;
            });
            if ($sent > 0) {
                staff_log("Sent a mass mail to {$sent} players (" . ($who ?: 'roles ' . implode(', ', $to[1])) . "): {$text}");
                $said = staff_done("Sent {$sent} mails.");
                $text = '';
            } else {
                $said = staff_error($sent === 0 ? 'Nobody fits that, so nothing was sent.' : 'That mail has already been sent to them.');
            }
        }
    }
    $boxes = '';
    foreach ($db->all('SELECT `id`, `name` FROM `staff_roles` ORDER BY `id`') as $r) {
        $boxes .= str_replace("name='recipient-roles[]' value='1'", "name='recipient-roles[]' value='" . (int)$r['id'] . "'", staff_field($r['name'], 'recipient-roles[]', false, 'checkbox'));
    }
    echo staff_page_head('Mass mail', 'One mail to each, from the administration.') . $said . staff_form('staff_special.php?action=massmailer', 'staff_massmailer',
        staff_field('Message', 'text', $text, 'textarea') . staff_select('Send it to', 'recipients', ['' => 'The staff roles ticked below', 'all' => 'Every member', 'staff' => 'All staff', 'admin' => 'Administrators'], $who)
        . "<h4>Staff roles</h4>{$boxes}", 'Send it');
}
$h->endpage();
