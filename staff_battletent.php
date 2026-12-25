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
staff_need('manage_challenge_bots');
$action = in_choice('action', ['addbot', 'editbot', 'delbot'], 'editbot', $_GET);
$said = '';
$id = in_int('userid', 0, $_POST);
if (staff_sent('challenge_bot', $said))
{
    $raw = in_str('money', 20, '', $_POST);
    $money = preg_match('/^\d{1,10}$/', $raw) && $raw > 0 && $raw <= 2000000000 ? (int) $raw : 0;
    $why = $action !== 'delbot' && $money === 0 ? 'The prize must be a whole number from 1 to 2,000,000,000.' : null;
    $name = '';
    $habit = in_choice('habit', array_keys(MCC_TENT_HABITS), '', $_POST);          // '' leaves it to the game (engine/mods/Tent.php)
    if ($why === null)
    {
        $db->attempt(function () use ($db, $id, $action, $money, $habit, &$why, &$name): bool {
            // the player's row is locked first, so the same bot cannot be added twice at once
            $bot = $db->row('SELECT `username`, `user_level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
            $is = $db->value('SELECT `cb_npcid` FROM `challengebots` WHERE `cb_npcid` = ? LIMIT 1', [$id]) !== null;
            $why = match (true)
            {
                $action !== 'addbot' && !$is => 'They are not a challenge bot.',
                $bot === null && $action !== 'delbot' => 'There is no such player.',
                $action === 'addbot' && $bot['user_level'] != 0 => 'A challenge bot has to be an NPC (user level 0).',
                $action === 'addbot' && $is => 'They are a challenge bot already. Change the prize instead.',
                default => null,
            };
            if ($why !== null)
            {
                return false;
            }
            $name = $bot['username'] ?? "#{$id}";
            if ($action === 'addbot')
            {
                $db->insert('challengebots', ['cb_npcid' => $id, 'cb_money' => $money]);
            }
            elseif ($action === 'editbot')
            {
                $db->run('UPDATE `challengebots` SET `cb_money` = ? WHERE `cb_npcid` = ?', [$money, $id]);
            }
            else
            {
                $db->run('DELETE FROM `challengebots` WHERE `cb_npcid` = ?', [$id]);
                if (!empty($_POST['forget']))
                {
                    $db->run('DELETE FROM `challengesbeaten` WHERE `npcid` = ?', [$id]);
                }
            }
            if ($action !== 'delbot' && $habit !== '')
            {
                $db->run('INSERT INTO `v4_tent_habits` (`npcid`, `habit`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `habit` = VALUES(`habit`)', [$id, $habit]);
            }
            elseif ($action === 'delbot' || isset($_POST['habit']))
            {
                $db->run('DELETE FROM `v4_tent_habits` WHERE `npcid` = ?', [$id]);
            }
            stafflog_add(['addbot' => 'Added', 'editbot' => 'Edited', 'delbot' => 'Removed'][$action] . " challenge bot {$name} [{$id}]");
            return true;
        });
    }
    $said = $why === null ? staff_done("Challenge bot {$name} " . ['addbot' => 'added.', 'editbot' => 'changed.', 'delbot' => 'removed.'][$action]) : staff_error($why);
}
$token = request_csrf_code('challenge_bot');
$picked = tent_picked();
$habits = ['' => 'Let the game pick'] + array_column(array_map(fn (string $k, array $x): array => [$k, $x['name']], array_keys(MCC_TENT_HABITS), MCC_TENT_HABITS), 1, 0);
echo staff_page_head('Fighters', 'Played by the game. Each player can beat each one once in the battle tent.') . $said . ($action !== 'addbot' ? "<div class='shelf-top'><a class='btn' href='staff_battletent.php?action=addbot'>New bot</a></div>" : '');
if ($action === 'addbot')
{
    $npcs = staff_options('users', 'userid', 'username', '`user_level` = 0 AND `userid` NOT IN (SELECT `cb_npcid` FROM `challengebots`) AND `userid` NOT IN (SELECT `userid` FROM `v4_residents`)');
    echo $npcs ? staff_form('staff_battletent.php?action=addbot', 'challenge_bot', staff_select('NPC', 'userid', $npcs, $id) . staff_field('Prize for beating them', 'money', 1000, 'number') . staff_select('Habit in the ring', 'habit', $habits, ''), 'Add the bot', [], '', $token) : "<p>Every NPC is a challenge bot already. Create another player with user level 0 first.</p>";
}
$rows = [];
foreach ($db->all('SELECT c.`cb_npcid`, c.`cb_money`, u.`username`, u.`level`, (SELECT COUNT(*) FROM `challengesbeaten` AS b WHERE b.`npcid` = c.`cb_npcid`) AS beaten FROM `challengebots` AS c LEFT JOIN `users` AS u ON u.`userid` = c.`cb_npcid` ORDER BY u.`level`, c.`cb_npcid` LIMIT ' . MCC_STAFF_LIST) as $r)
{
    $rows[] = "<li><span class='shelf-pic'>" . art_face_img((int) $r['cb_npcid'], 64) . "</span><div class='shelf-is'><b>" . e($r['username'] ?? 'A deleted player') . "</b> <small>#{$r['cb_npcid']}</small><dl><div><dt>Level</dt><dd>" . number_format((int) $r['level']) . '</dd></div><div><dt>Prize</dt><dd>' . money_formatter((int) $r['cb_money'])
        . '</dd></div><div><dt>Beaten by</dt><dd>' . staff_count((int) $r['beaten'], 'player') . "</dd></div><div><dt>Habit</dt><dd>" . MCC_TENT_HABITS[tent_habit((int) $r['cb_npcid'], (string) $r['username'], $picked[(int) $r['cb_npcid']] ?? null)]['name'] . "</dd></div></dl><details class='bot-do'><summary>Change or remove</summary>"
        . staff_form('staff_battletent.php?action=editbot', 'challenge_bot', staff_field('Prize', 'money', $r['cb_money'], 'number') . staff_select('Habit in the ring', 'habit', $habits, $picked[(int) $r['cb_npcid']] ?? ''), 'Save', ['userid' => $r['cb_npcid']], '', $token)
        . staff_form('staff_battletent.php?action=delbot', 'challenge_bot', staff_field('Forget who beat them', 'forget', true, 'checkbox'), 'Remove', ['userid' => $r['cb_npcid']], 'danger', $token) . '</details></div></li>';
}
echo $rows ? "<ul class='shelf'>" . implode('', $rows) . '</ul>' : "<p class='quiet'>No challenge bots yet.</p>";
$h->endpage();
