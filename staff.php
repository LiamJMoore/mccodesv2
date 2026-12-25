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

/** How many cases lie on the desk itself. The rest are in staff_queue.php. */
const MCC_DESK_CASES = 5;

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
        'name' => strlen($typed) <= 60 && preg_match('/^[a-z0-9_.]+(?: [a-z0-9_.]+)*\z/i', $typed) ? $typed : null,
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
        if ($change) {
            staff_settings($change, 'Updated the basic game settings: ' . implode(', ', array_keys($change)));
            $said = staff_done('Settings updated.');
            $now  = $read();
        } elseif ($said === '') {
            $said = staff_error('You did not change any of the settings.');
        }
    }
    $form = $group = '';
    foreach (MCC_BASIC_SETTINGS as $name => $f) {
        $value = (string)($now[$name] ?? '');
        $form .= $f[3] === $group ? '' : ($group === '' ? '' : '</section>') . "<section class='set-group'><h4>" . e($group = $f[3]) . '</h4>';
        $form .= "<div class='set-row' id='set-{$name}' data-words='" . e(strtolower("{$f[0]} {$f[3]} {$f[4]} {$name}")) . "'>" . match ($f[1]) {
            'choice' => staff_select($f[0], $name, $f[2], $value),
            'item' => staff_select($f[0], $name, [0 => 'None'] + array_column($db->all('SELECT `itmid`, `itmname` FROM `items` ORDER BY `itmname`'), 'itmname', 'itmid'), $value),
            'long' => staff_field($f[0], $name, typed_back($value), 'textarea', $f[4]),
            'name' => staff_field($f[0], $name, $value, 'text', $f[4]),
            default => staff_field($f[0], $name, $value, $f[1], $f[4]),
        } . '</div>';
    }
    echo staff_page_head('Every setting', 'Each change is written down, and can be taken back from what staff did.') . $said . "<div class='set-find' hidden><label for='set-q'>Find a setting</label><input type='search' id='set-q' autocomplete='off' placeholder='price, bank, registering' /></div>"
        . staff_form('staff.php?action=basicset', 'staff_basicset', $form . '</section>', 'Save the settings', [], 'set-form')
        . "<h4>Elsewhere</h4><p class='set-else'><a href='staff.php#board'>Sign-ups, maintenance and double EXP</a><a href='staff_benefits.php'>Everything about staff</a><a href='staff_look.php'>Colours and logo</a></p>";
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

/** The first line on the desk: a word for the hour, who it is, and how many cases need them. */
function desk_hello(int $waiting): string
{
    global $ir;
    $h = (int)date('G');
    $say = $h < 5 ? 'Still up' : ($h < 12 ? 'Morning' : ($h < 17 ? 'Afternoon' : 'Evening'));
    $who = staff_can('administrator') ? 'boss' : e((string)$ir['username']);
    $words = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten'];
    return "{$say}, {$who}. " . ($waiting === 0 ? '<b>Nothing</b> needs you.' : '<b>' . ($words[$waiting] ?? number_format($waiting)) . '</b> ' . ($waiting === 1 ? 'needs' : 'need') . ' you.');
}

/** The second line: what is true in the city this minute. */
function desk_news(array $p): string
{
    global $set;
    $bits = [$p['online'] === 0 ? 'nobody on the streets' : number_format($p['online']) . ' on the streets', $p['new'] === 0 ? 'nobody new today' : number_format($p['new']) . ' new today'];
    $run = happening_now();
    $last = $run !== null ? e($run['name']) . ' is on' : ($p['busy_n'] > 1 ? e($p['busy']) . ' is the busiest' : number_format($p['today']) . ' here since midnight');
    $line = ucfirst("{$bits[0]}, {$bits[1]}, and {$last}.");
    return ((string)($set['city_closed'] ?? '') === '1' ? "<strong class='win-shut'>The game is shut to players.</strong> " : '') . $line;
}

/** The switchboard. $sure is a lever that has been pulled and still wants a yes. */
function desk_board(string $sure, string $token): string
{
    global $set;
    $row = function (array $l): string {
        return "<li class='" . ($l['on'] ? 'on' : '') . "'><i class='lamp'></i><div><b>" . e($l['name']) . '</b><small>' . e($l['text']) . '</small></div>' . ($l['left'] > 0 ? city_clock($l['left'], true) : '')
            . "<button type='submit' name='lever' value='{$l['key']}=" . ($l['on'] ? 'off' : 'on') . "' class='lever' role='switch' aria-checked='" . ($l['on'] ? 'true' : 'false') . "' aria-label='" . e($l['name']) . "'><i></i><span>" . ($l['on'] ? 'On' : 'Off') . '</span></button></li>';
    };
    $top = $more = '';
    foreach (city_levers() as $l) {
        if ($l['top']) {
            $top .= $row($l);
        } else {
            $more .= $row($l);
        }
    }
    $hidden = "<input type='hidden' name='verf' value='{$token}' />";
    $ask = '';
    if ($sure === 'closed=on') {
        $ask = "<form class='board-sure' action='staff.php' method='post' data-play>{$hidden}<input type='hidden' name='sure' value='1' /><b>Shut the game to everybody but staff?</b><label for='say'>What players read while it is shut</label>
            <textarea id='say' name='say' rows='3' maxlength='300' placeholder='We are working on the city. Your account is safe, and nothing runs out while you wait.'>" . text_show(typed_back((string)($set['city_closed_say'] ?? ''))) . "</textarea><div><button name='lever' value='closed=on'>Shut the game</button> <button name='lever' value='' class='ghost'>Leave it open</button></div></form>";
    } elseif ($sure === 'signups=off') {
        $ask = "<form class='board-sure' action='staff.php' method='post' data-play>{$hidden}<input type='hidden' name='sure' value='1' /><b>Close the door to new players?</b><p>Players who already have an account can still log in.</p><div><button name='lever' value='signups=off'>Close the door</button> <button name='lever' value='' class='ghost'>Leave it open</button></div></form>";
    } elseif ($sure === 'night:call=off') {
        $ask = "<form class='board-sure' action='staff.php' method='post' data-play>{$hidden}<input type='hidden' name='sure' value='1' /><b>Stop the Big Blackout?</b><p>If it has begun it ends now, as it stands, and everybody is paid for the turns they took. If it has not, it is called off, both nights.</p><div><button name='lever' value='night:call=off'>Stop it</button> <button name='lever' value='' class='ghost'>Let it be</button></div></form>";
    }
    $hours = '';
    foreach (MCC_CITY_BONUS_HOURS as $n => $w) {
        $hours .= "<option value='{$n}'>{$w}</option>";
    }
    return "<section class='board' id='board'><h4>Switchboard</h4>{$ask}<form action='staff.php' method='post' data-play>{$hidden}<ul>{$top}</ul><p class='board-for'><label for='hours'>A bonus lasts, or a night starts in</label><select id='hours' name='hours'>{$hours}</select></p><details><summary>More switches</summary><ul>{$more}</ul></details></form></section>";
}

/** Who is on duty, in the colour of their rank, and what they have in hand. */
function desk_duty(string $token): string
{
    global $userid;
    $done = staff_tally(strtotime('today'));
    $held = array_flip(staff_claims());
    $rows = '';
    $me = staff_member((int)$userid);
    foreach (staff_people() as $id => $p) {
        if (!$p['staff'] || !$p['duty']) {
            continue;
        }
        $n = ($done[$id]['cases'] ?? 0) + ($done[$id]['tickets'] ?? 0);
        $what = isset($held[$id]) ? ['report' => 'Reading a report', 'ticket' => 'Answering a ticket', 'ask' => 'Making a decision', 'appeal' => 'Hearing an appeal'][explode(':', $held[$id])[0]] ?? 'Busy with a case' : ($n > 0 ? staff_count($n, 'case') . ' closed today' : 'Nothing in hand');
        $rows .= "<li style='--rk:{$p['colour']}'><a href='staff_player.php?u={$id}'><span class='por'>" . art_face_img($id, 52) . "</span><span><b>" . e($p['username']) . "</b><em>" . e($p['name']) . "</em><small>{$what}</small></span></a></li>";
    }
    $on = $me['duty'] ?? false;
    return "<section class='duty'><h4>On duty</h4>" . ($rows === '' ? "<p class='quiet'>Nobody. Players see that on the staff page.</p>" : "<ul>{$rows}</ul>")
        . "<form action='staff.php' method='post' data-play><input type='hidden' name='verf' value='{$token}' /><button name='duty' value='" . ($on ? 'off' : 'on') . "' class='ghost'>" . ($on ? 'Go off duty' : 'Go on duty') . '</button></form></section>';
}

/** Fourteen days of money made against money gone for good, and what to think of it. */
function desk_money(): string
{
    $days = city_money();
    $top = max(1, ...array_map(fn (array $d): int => max($d['made'], $d['spent']), array_values($days)));
    $now = end($days);
    if ($top === 1) {
        return "<section class='flow'><h4>Players&#39; money</h4><p>None has been made or spent in two weeks. The first crime, wage or purchase starts the count.</p></section>";
    }
    $bars = '';
    foreach ($days as $day => $d) {
        $when = date('j F', strtotime($day));
        $bars .= "<li" . ($day === array_key_last($days) ? " class='now'" : '') . " title='{$when}: " . money_formatter($d['made']) . ' made, ' . money_formatter($d['spent']) . " spent'><u style='height:" . round($d['made'] / $top * 100, 1) . "%'></u><s style='height:" . round($d['spent'] / $top * 100, 1) . "%'></s><span>{$when}: " . money_formatter($d['made']) . ' made, ' . money_formatter($d['spent']) . ' spent.</span></li>';
    }
    return "<section class='flow'><header><h4>Players&#39; money</h4><p><b class='made'>" . money_short($now['made']) . "</b><small>made today</small></p><p><b>" . money_short($now['spent']) . "</b><small>spent for good</small></p></header><ol class='flow-chart'>{$bars}</ol><p class='flow-days'><span>" . date('j M', strtotime((string)array_key_first($days))) . '</span><span>Today</span></p><p>'
        . city_money_verdict($days) . " <a href='staff_dashboard.php'>The whole picture</a></p></section>";
}

/** "$8.2m". */
function money_short(int $n): string
{
    return '$' . ($n >= 1000000000 ? round($n / 1000000000, 1) . 'bn' : ($n >= 1000000 ? round($n / 1000000, 1) . 'm' : ($n >= 10000 ? round($n / 1000) . 'k' : number_format($n))));
}

/** Who is new, who came back, and where everybody is today. */
function desk_faces(): string
{
    global $db;
    $row = function (array $list, string $words, string $none): string {
        $out = '';
        foreach ($list as $r) {
            $out .= "<li><a href='staff_player.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], 58) . '<span>' . e((string)$r['username']) . '</span></a></li>';
        }
        return "<div><h5>{$words}</h5>" . ($out === '' ? "<p class='quiet'>{$none}</p>" : "<ul class='faces'>{$out}</ul>") . '</div>';
    };
    $new = $db->all('SELECT `userid`, `username` FROM `users` WHERE `user_level` > 0 AND `signedup` >= ?' . cast_not_sql('`userid`') . ' ORDER BY `userid` DESC LIMIT 6', [strtotime('today')]);
    $busy = '';
    $list = city_busy();
    foreach ($list as [$words, $n]) {
        $busy .= "<li><span>" . e($words) . "</span><i style='--w:" . round($n / $list[0][1] * 100) . "%'></i><b>" . number_format($n) . '</b></li>';
    }
    return "<section class='street'><h4>On the streets today</h4>" . $row($new, 'New faces', 'Nobody yet today.') . $row(array_slice(city_back(), 0, 6), 'Back after a week or more', 'Nobody yet today.')
        . '<div><h5>Where they have been</h5>' . ($busy === '' ? "<p class='quiet'>No money has moved yet today.</p>" : "<ol class='busy'>{$busy}</ol><p class='quiet'>Players who used each today.</p>") . '</div></section>';
}

/** Your own week, for everybody who is not an administrator. */
function desk_week(): string
{
    global $userid;
    $w = staff_tally(strtotime(staff_week()))[(int)$userid] ?? ['cases' => 0, 'tickets' => 0, 'seconds' => 0];
    $me = staff_member((int)$userid);
    $can = '';
    foreach (['max_mute' => ['manage_punishments', 'Mute for'], 'max_ban' => ['manage_punishments', 'Ban from mail or forums for'], 'max_jail' => ['manage_punishments', 'Jail for'], 'day_money' => ['credit_user', 'Give money'], 'day_crystals' => ['credit_user', 'Give gold']] as $k => [$perm, $words]) {
        $can .= staff_can($perm) ? '<div><dt>' . $words . '</dt><dd>' . staff_limit_words($k, staff_limit($k)) . '</dd></div>' : '';
    }
    return "<section class='week' style='--rk:{$me['colour']}'><h4>Your week</h4><p class='week-n'><b>" . number_format($w['cases']) . '</b> ' . ($w['cases'] === 1 ? 'case' : 'cases') . ', <b>' . number_format($w['tickets']) . '</b> ' . ($w['tickets'] === 1 ? 'ticket' : 'tickets') . ', <b>' . number_format(intdiv($w['seconds'], 3600)) . '</b> '
        . (intdiv($w['seconds'], 3600) === 1 ? 'hour' : 'hours') . ' on duty</p>' . (staff_opt('staff_wage') ? '<p>That is <b>' . money_formatter(staff_wage_for($w)) . '</b> on Monday so far. The most in a week is ' . money_formatter(staff_opt('staff_wage_cap')) . '.</p>' : '')
        . ($can !== '' ? '<h5>How far you can go alone</h5><dl>' . $can . '</dl><p class="quiet">' . ($me['trial'] > time() ? 'You are on trial until ' . date('j F', $me['trial']) . ', so your limits are half.' : 'Anything more goes to somebody higher.') . '</p>' : '') . '</section>';
}

function index(): void
{
    global $db, $userid, $_CONFIG;
    $admin = staff_can('administrator');
    $said = $sure = '';
    if (isset($_POST['case'])) {
        $said = staff_sent('staff_desk', $said) ? staff_case_do(in_str('case', 12, '', $_POST), in_int('ref', 0, $_POST), in_str('do', 20, '', $_POST), $_POST) : $said;
    } elseif (isset($_POST['duty'])) {
        if (staff_sent('staff_desk', $said)) {
            staff_duty((int)$userid, in_str('duty', 3, '', $_POST) === 'on');
            $said = staff_done(in_str('duty', 3, '', $_POST) === 'on' ? 'You are on duty. Players can see it.' : 'You are off duty.');
        }
    } elseif (isset($_POST['lever'])) {
        staff_need('administrator');
        $pull = in_str('lever', 40, '', $_POST);
        if ($pull !== '' && staff_sent('staff_board', $said)) {
            if (in_array($pull, ['closed=on', 'signups=off', 'night:call=off'], true) && !isset($_POST['sure'])) {
                $sure = $pull;
            } else {
                [$key, $want] = explode('=', $pull . '=');
                $said = city_lever($key, $want, $_POST);
            }
        }
    }
    $pad  = (string)($GLOBALS['set']['staff_pad'] ?? '');
    $seen = md5($pad);
    if (isset($_POST['pad'])) {
        $said = staff_sent('staff_notepad', $said) ? notepad_save($pad) : $said;
        $seen = md5((string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'staff_pad'", [], ''));
    }

    $cases = staff_cases();
    $mine = count(array_filter($cases, fn (array $c): bool => $c['by'] === 0 || $c['by'] === (int)$userid));
    $pulse = city_pulse();
    $city = (int)$GLOBALS['ir']['location'] ?: 1;
    echo "<section class='win' style=\"background-image:url('" . art_city_url($city) . "')\"><div>" . staff_search_box() . "<h1>" . desk_hello($mine) . '</h1><p>' . desk_news($pulse) . "</p></div></section><div class='desk'>{$said}<div class='desk-main'>";
    $token = request_csrf_code('staff_desk');
    if ($cases) {
        $replies = array_filter($cases, fn (array $c): bool => $c['write'] !== []) ? staff_replies() : [];
        echo "<h2>On your desk</h2><div class='files'>";
        foreach (array_slice($cases, 0, MCC_DESK_CASES) as $n => $c) {
            echo staff_case_html($c, 'staff.php', $token, $n, $replies);
        }
        echo '</div>' . (count($cases) > MCC_DESK_CASES ? "<p><a class='btn ghost' href='staff_queue.php'>" . (count($cases) - MCC_DESK_CASES) . ' more waiting</a></p>' : '');
    } else {
        $last = (int)$db->value("SELECT MAX(`at`) FROM `v4_staff_work` WHERE `kind` IN ('case', 'ticket')");
        echo staff_desk_clear('The desk is clear. ' . ($last > 0 ? 'The last case was closed ' . talk_when($last) . '.' : 'Reports, tickets and anything that wants a decision will land here.') . ' Pour yourself something.');
    }
    echo $admin ? desk_money() . desk_faces() : '';
    echo "</div><aside class='desk-side'>" . ($admin ? desk_board($sure, request_csrf_code('staff_board')) : desk_week()) . desk_duty($token) . "</aside><div class='desk-foot'>";
    if ($admin) {
        $rows = '';
        foreach ($db->all('SELECT `s`.`user`, `s`.`action`, `s`.`time`, `u`.`username` FROM `stafflog` AS `s` LEFT JOIN `users` AS `u` ON `s`.`user` = `u`.`userid` ORDER BY `s`.`id` DESC LIMIT 8') as $r) {
            $rows .= '<li><time>' . date('j M H:i', (int)$r['time']) . '</time> <b>' . e((string)($r['username'] ?? 'Somebody who has left')) . '</b> ' . staff_text($r['action']) . '</li>';
        }
        echo "<section class='typed'><h4>What staff did</h4><ol>" . ($rows ?: '<li>Nobody has done anything yet.</li>') . "</ol><p><a href='staff_logs.php?action=stafflogs'>The whole record</a></p></section>";
    }
    echo "<section class='pad'><h4>Notepad</h4>" . staff_form('staff.php', 'staff_notepad', staff_field('Everybody on the staff can read and change it', 'pad', $pad, 'textarea'), 'Save the notepad', ['seen' => $seen], 'sp-pad') . '</section>'
        . ($admin ? "<p class='quiet desk-sys'>Engine " . e(MCC_ENGINE_VERSION) . ', PHP ' . e(PHP_VERSION) . ', ' . e($_CONFIG['driver']) . ". <a href='staff_health.php'>Health</a></p>" : '') . '</div></div>';
}

$h->endpage();
