<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** The staff panel: what is waiting, the index, the notepad; and for administrators the settings, announcements and timed jobs. */
global $db, $h, $set, $_CONFIG;
require_once('sglobals.php');

/** How long the same announcement is refused for, in seconds. */
const MCC_ANNOUNCE_AGAIN = 600;

/** The settings on the form: name => [label, kind, choices or hint]. Nothing outside this list can be written. */
const MCC_BASIC_SETTINGS = [
    'game_name' => ['Game name', 'name'], 'game_owner' => ['Game owner', 'name'], 'paypal' => ['PayPal address', 'email'], 'game_description' => ['Description', 'long'],
    'use_timestamps_over_crons' => ['Run timed jobs from page loads', 'choice', ['0' => 'Off (the server runs them)', '1' => 'On']],
    'validate_on' => ['Gym and crime check', 'choice', ['0' => 'Off', '1' => 'On']],
    'validate_period' => ['How often players are checked', 'choice', ['5' => 'Every 5 minutes', '15' => 'Every 15 minutes', '60' => 'Every hour', 'login' => 'Every login']],
    'regcap_on' => ['Picture check when registering', 'choice', ['0' => 'Off', '1' => 'On']],
    'sendcrys_on' => ['Sending crystals', 'choice', ['0' => 'Off', '1' => 'On']], 'sendbank_on' => ['Bank transfers', 'choice', ['0' => 'Off', '1' => 'On']],
    'ct_refillprice' => ['Energy refill, crystals', 'number'], 'ct_iqpercrys' => ['IQ per crystal', 'number'], 'ct_moneypercrys' => ['Money per crystal', 'number'], 'willp_item' => ['Will potion item', 'item'],
];

match ($_GET['action'] ?? '') {
    'basicset' => basicsettings(),
    'announce' => announcements(),
    'fire-cron' => manually_fire_cron(),
    default => index(),
};

function manually_fire_cron(): void
{
    global $db;
    staff_need('administrator');
    $crons = array_column($db->all('SELECT `name` FROM `cron_times` ORDER BY `name`'), 'name');
    $said  = '';
    $cron  = in_choice('cron', $crons, '', $_POST);
    if (staff_sent('staff_firecron', $said)) {
        if ($cron === '') {
            $said = staff_error('Choose a job.');
        } else {
            if (!defined('CRON_OVERRIDE')) {
                define('CRON_OVERRIDE', true);
            }
            require_once __DIR__ . '/crons/CronHandler.php';
            (CronHandler::getInstance($db))->run($cron, 1);
            staff_log("Manually fired cron: {$cron}");
            $said = staff_done("{$cron} cron fired.");
        }
    }
    echo staff_page_head('Run a timed job', 'It runs once, now, on top of its schedule. There is no second question.') . $said
        . staff_form('staff.php?action=fire-cron', 'staff_firecron', staff_select('Job', 'cron', ['' => 'Choose one'] + array_combine($crons, $crons), $cron), 'Run it', ['submit' => '1']);
}

/** The value to store for a setting, or null when what was typed will not do. */
function basicset_value(string $name, string $typed): ?string
{
    global $db;
    $f = MCC_BASIC_SETTINGS[$name];
    return match ($f[1]) {
        'name' => strlen($typed) <= 60 && preg_match('/^[a-z0-9_.]+([\\s]{1}[a-z0-9_.]|[a-z0-9_.])+$/i', $typed) ? $typed : null,
        'email' => filter_var($typed, FILTER_VALIDATE_EMAIL) !== false ? $typed : null,
        'long' => ($text = typed_keep(strip_tags($typed))) !== '' ? $text : null,
        'choice' => isset($f[2][$typed]) ? $typed : null,
        'number' => ctype_digit($typed) && (int)$typed > 0 && (int)$typed <= 2147483647 ? (string)(int)$typed : null,
        'item' => $typed === '0' || (ctype_digit($typed) && (int)$db->value('SELECT COUNT(*) FROM `items` WHERE `itmid` = ?', [(int)$typed]) > 0) ? $typed : null,
    };
}

function basicsettings(): void
{
    global $db;
    staff_need('administrator');
    $read = fn (): array => array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings` WHERE `conf_name` IN (' . implode(', ', array_fill(0, count(MCC_BASIC_SETTINGS), '?')) . ')',
        array_keys(MCC_BASIC_SETTINGS)), 'conf_value', 'conf_name');
    $now  = $read();
    $said = '';
    if (staff_sent('staff_basicset', $said)) {
        $change = [];
        foreach (MCC_BASIC_SETTINGS as $name => $f) {
            if (!is_string($_POST[$name] ?? null) || !array_key_exists($name, $now)) {
                continue;
            }
            $value = basicset_value($name, trim($_POST[$name]));
            if ($value === null) {
                $said = staff_error("{$f[0]}: that value will not do.");
                $change = [];
                break;
            }
            if ($value !== (string)$now[$name]) {
                $change[$name] = $value;
            }
        }
        foreach ($change as $name => $value) {
            $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$value, $name]);
        }
        if ($change) {
            staff_log('Updated the basic game settings: ' . implode(', ', array_keys($change)));
            $said = staff_done('Settings updated.');
            $now  = $read();
        } elseif ($said === '') {
            $said = staff_error('You did not change any of the settings.');
        }
    }
    $form = '';
    foreach (MCC_BASIC_SETTINGS as $name => $f) {
        $value = (string)($now[$name] ?? '');
        $form .= match ($f[1]) {
            'choice' => staff_select($f[0], $name, $f[2], $value),
            'item' => staff_select($f[0], $name, [0 => 'None'] + array_column($db->all('SELECT `itmid`, `itmname` FROM `items` ORDER BY `itmname`'), 'itmname', 'itmid'), $value),
            'long' => staff_field($f[0], $name, typed_back($value), 'textarea'),
            'name' => staff_field($f[0], $name, $value),
            default => staff_field($f[0], $name, $value, $f[1]),
        };
    }
    echo staff_page_head('Settings') . $said . staff_form('staff.php?action=basicset', 'staff_basicset', $form, 'Save the settings');
}

function announcements(): void
{
    global $db;
    staff_need('administrator');
    $said = '';
    $text = in_str('text', 10000, '', $_POST);
    if (staff_sent('staff_announcement', $said)) {
        if ($text === '') {
            $said = staff_error('Write something first.');
        } else {
            $sent = $db->transaction(function () use ($db, $text): bool {
                if (!staff_once("announce:{$text}", MCC_ANNOUNCE_AGAIN)) {
                    return false;
                }
                $db->insert('announcements', ['a_text' => e($text), 'a_time' => time()]);
                $db->run('UPDATE `users` SET `new_announcements` = `new_announcements` + 1');
                return true;
            });
            if ($sent) {
                staff_log('Added a new announcement');
                $said = staff_done('Announcement added. Every player sees it in their menu.');
                $text = '';
            } else {
                $said = staff_error('That announcement has already gone out.');
            }
        }
    }
    echo staff_page_head('Announce something', 'Every player is told there is something new to read.') . $said
        . staff_form('staff.php?action=announce', 'staff_announcement', staff_field('What to say', 'text', $text, 'textarea'), 'Announce it');
}

/** Save the shared notepad, unless somebody else saved it since this copy was opened. */
function notepad_save(string &$pad): string
{
    global $db;
    $new  = is_string($_POST['pad'] ?? null) ? substr(str_replace(["\r\n", "\0"], ["\n", ''], $_POST['pad']), 0, 20000) : '';
    $seen = in_str('seen', 32, '', $_POST);
    if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'staff_pad' AND MD5(`conf_value`) = ?", [$new, $seen]) === 1) {
        $pad = $new;
        staff_log('Updated the staff notepad');
        return staff_done('Notepad saved.');
    }
    $pad = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'staff_pad'", [], '');
    if ($pad === $new) {
        return staff_error('The notepad already says that.');
    }
    $theirs = $pad;
    $pad    = $new;
    return play_outcome('info', 'Somebody else saved the notepad first', 'Your version is still in the box. Theirs now reads:<br />' . nl2br(e($theirs)) . '<br />Saving again replaces it.');
}

function index(): void
{
    global $db, $_CONFIG;
    $pad  = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'staff_pad'", [], '');
    $said = '';
    $seen = md5($pad);
    if (isset($_POST['pad'])) {
        $said = staff_sent('staff_notepad', $said) ? notepad_save($pad) : $said;
        $seen = md5((string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'staff_pad'", [], ''));
    }

    $wait = [];
    if (($n = ticket_waiting()) > 0) {
        $wait[] = ['staff_tickets.php', $n, $n === 1 ? 'support ticket' : 'support tickets'];
    }
    if (staff_can('manage_player_reports') && ($n = (int)$db->value('SELECT COUNT(*) FROM `preports`')) > 0) {
        $wait[] = ['staff_users.php?action=reportsview', $n, $n === 1 ? 'player report' : 'player reports'];
    }
    if (staff_can('view_logs') && ($n = (int)$db->value('SELECT COUNT(*) FROM `logs_cron_fails` WHERE `handled` = 0')) > 0) {
        $wait[] = ['staff_logs.php?action=cron-fails', $n, $n === 1 ? 'failed timed job' : 'failed timed jobs'];
    }
    echo '<h3>Staff panel</h3>' . $said;
    if ($wait) {
        echo "<ul class='sp-wait'>";
        foreach ($wait as [$href, $n, $what]) {
            echo "<li><a href='" . e($href) . "'><b>" . number_format($n) . "</b> {$what}</a></li>";
        }
        echo '</ul>';
    } else {
        echo "<p class='lede'>Nothing is waiting on you.</p>";
    }

    echo "<dl class='sp-index'>";
    foreach (staff_menu() as $group => $links) {
        echo '<div><dt>' . e($group) . '</dt><dd>';
        foreach ($links as [$href, $words]) {
            echo $href === 'staff.php' ? '' : "<a href='" . e($href) . "'>" . e($words) . '</a>';
        }
        echo '</dd></div>';
    }
    echo '</dl><h4>Notepad</h4>' . staff_form('staff.php', 'staff_notepad', staff_field('Notes every member of staff can read and change', 'pad', $pad, 'textarea'), 'Save the notepad', ['seen' => $seen], 'sp-pad');

    if (check_access('administrator')) {
        $rows = [];
        foreach ($db->all('SELECT `user`, `action`, `time`, `ip`, `username` FROM `stafflog` AS `s` LEFT JOIN `users` AS `u` ON `s`.`user` = `u`.`userid` ORDER BY `s`.`id` DESC LIMIT 20') as $r) {
            $rows[] = [staff_who($r['user'], $r['username']), staff_text($r['action']), date('j M Y, g:i a', (int)$r['time']), e($r['ip'])];
        }
        echo '<h4>Last 20 staff actions</h4>' . staff_table(['Who', 'What', 'When', 'IP'], $rows, 'Nobody has done anything yet.');
        echo "<h4>System</h4><dl class='facts'><div><dt>Engine</dt><dd>" . e(MCC_ENGINE_VERSION) . '</dd></div><div><dt>PHP</dt><dd>' . e(PHP_VERSION) . '</dd></div><div><dt>Database</dt><dd>'
            . e(strtok((string)$db->value('SELECT VERSION()'), '-')) . '</dd></div><div><dt>Driver</dt><dd>' . e($_CONFIG['driver']) . '</dd></div></dl>';
    }
}

$h->endpage();
