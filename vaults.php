<?php
declare(strict_types=1);
/**
 * LMCodes: the Drafting Room. Jobs on paper that players draw for each other. One page with five faces: the board, one job (?job=), the night
 * you are in (?see=play), your own table (?see=table, ?edit=) and the hall (?see=hall). Rules: engine/mods/Drafts.php and DraftsNight.php.
 *
 * js/page/vaults-play.js and vaults-table.js (fetched by vaults.js) send moves and drawings with js=1 and are answered in JSON; without it a night is played with the buttons, a page at a time.
 */
global $db, $ir, $userid, $h;
$nohdr = isset($_POST['js']) || isset($_GET['watch']);
require_once('globals.php');
$userid = (int)$userid;

function vaults_json(array $out): never
{
    header('Content-Type: application/json; charset=ISO-8859-1');
    header('Cache-Control: no-store');
    echo json_encode($out);
    exit;
}

if (isset($_GET['watch'])) {                                                    // the best run, for those who have done it themselves
    $d = drafts_get(in_int('watch', 0, $_GET));
    if ($d === null || $d['best_run'] === '' || !in_array($d['state'], ['out', 'draft'], true) || ((int)$d['userid'] !== $userid && (int)drafts_mark((int)$d['id'], $userid)['beaten_at'] === 0)) {
        vaults_json(['no' => 'Do it yourself first.']);
    }
    $plan = drafts_plan($d);
    $s = draft_begin($plan);
    $film = [draft_view($plan, $s, MCC_DRAFT_DAWN) + ['words' => '']];
    foreach (str_split($d['best_run']) as $m) {
        draft_move($plan, $s, $m);
        $film[] = draft_view($plan, $s, MCC_DRAFT_DAWN) + ['words' => drafts_tell($s)];
    }
    vaults_json(['film' => $film]);
}

if (isset($_POST['do'])) {
    $do = in_str('do', 10, '', $_POST);
    $job = in_int('job', 0, $_POST);
    $js = isset($_POST['js']);
    $to = 'vaults.php';
    $said = '';
    if (!link_token_ok()) {
        if ($js) {
            vaults_json(['no' => 'This page is too old. Load it again.']);
        }
        $said = play_expired();
    } elseif ($do === 'move') {
        $view = drafts_send($userid, in_int('no', 0, $_POST), in_int('n', 0, $_POST), preg_replace('/[^NESWnesw.]/', '', in_str('m', MCC_DRAFT_WALK_SEND, '', $_POST)) ?: '-', null, isset($_POST['walk']), isset($_POST['sure']));
        if ($js) {
            vaults_json($view ?? ['no' => 'That night is over.']);
        }
        $to .= '?see=play';
    } elseif ($do === 'save' || $do === 'film') {
        $plan = draft_read(in_str('plan', 7000, '', $_POST));
        $why = is_string($plan) ? $plan : ($do === 'save' ? drafts_save($userid, $job, $plan, in_str('name', 400, '', $_POST), in_str('note', 1600, '', $_POST)) : null);
        vaults_json($why !== null ? ['no' => $why] : ($do === 'film' ? ['film' => drafts_film($plan)] : drafts_check($plan, (string)$db->value('SELECT `proof` FROM `v4_drafts` WHERE `id` = ? AND `userid` = ?', [$job, $userid], ''))));
    } elseif ($do === 'enter') {
        $why = drafts_enter($userid, $job);
        $to .= $why === null ? '?see=play' : '';
        $said = $why === null ? '' : play_outcome('info', 'Not tonight', $why);
    } elseif ($do === 'leave') {
        drafts_leave($userid, in_int('no', 0, $_POST));
        $to .= '?see=play';
    } elseif ($do === 'new') {
        $new = drafts_new($userid, isset($_POST['copy']) ? in_int('copy', 0, $_POST) : in_str('from', 10, '', $_POST));
        $to .= is_int($new) ? "?edit={$new}" : '?see=table';
        $said = is_int($new) ? '' : play_outcome('info', 'No room', $new);
    } elseif ($do === 'publish') {
        $why = drafts_publish($userid, $job, (int)$ir['level']);
        $to .= $why === null ? "?job={$job}" : "?edit={$job}";
        $said = $why === null ? play_outcome('win', 'It is on the board', 'Now we shall see. You will hear when somebody gets out, if anybody does.') : play_outcome('info', 'Not yet', e($why));
    } elseif ($do === 'drop') {
        $ok = drafts_drop($userid, $job);
        $to .= '?see=table';
        $said = $ok ? play_outcome('info', 'Gone', 'It is off the board and off the table.') : '';
    } elseif ($do === 'collect') {
        $got = drafts_collect($userid);
        $to .= '?see=table';
        $said = $got > 0 ? play_outcome('win', 'In your pocket', 'They paid to look at your walls.', ['money' => $got]) : '';
    } elseif ($do === 'rate') {
        $why = drafts_rate($userid, $job, in_int('stars', 0, $_POST));
        $to .= "?job={$job}";
        $said = play_outcome('info', $why === null ? 'Noted' : 'Not counted', $why ?? 'Good ratings decide the job of the day.');
    } elseif ($do === 'dare') {                                                   // a link for a friend with no account (engine/mods/DraftsDare.php)
        $new = dares_mine($userid, $job) === null;
        $why = dares_make($userid, $job, isset($_POST['named']), isset($_POST['invite']));
        $to .= "?job={$job}#v-dare";
        $said = $why === null ? play_outcome('info', $new ? 'The link is made' : 'Saved', $new ? 'It is under the plan, for you to send. Nobody has seen it yet.' : 'The page says so from now on.') : play_outcome('info', 'No link', $why);
    } elseif ($do === 'undare') {
        $ok = dares_drop($userid, $job);
        $to .= "?job={$job}#v-dare";
        $said = $ok ? play_outcome('info', 'Taken back', 'The link leads nowhere now.') : '';
    } elseif ($do === 'report') {
        $d = drafts_get($job);
        $ok = $d !== null && $d['city'] === null && $d['state'] === 'out' && (int)$d['userid'] !== $userid
            && talk_report('draft', $job, $userid, (int)$d['userid'], "Job {$job} in the Drafting Room (vaults.php?job={$job}), \"{$d['name']}\": {$d['note']}");
        $to .= "?job={$job}";
        $said = play_outcome('info', $ok ? 'Report sent' : 'Not sent', $ok ? 'Staff will read it.' : 'You have reported it already.');
    } elseif ($do === 'down' || $do === 'up') {
        $to .= "?job={$job}";
        $why = check_access(MCC_DRAFT_STAFF) ? drafts_staff($job, $do === 'down', in_str('why', 400, '', $_POST)) : 'That is for staff.';
        $said = play_outcome('info', $why === null ? 'Done' : 'Nothing changed', $why ?? ($do === 'down' ? 'It is off the board. Whoever drew it has been told why.' : 'It is back on the board.'));
    }
    if ($js) {
        vaults_json(['no' => 'That is not something you can do here.']);
    }
    $_SESSION['drafts_said'] = $said;
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $to, true, 303);
    exit;
}

$said = (string)($_SESSION['drafts_said'] ?? '');
unset($_SESSION['drafts_said']);
if ((int)$ir['signedup'] > time() - (MCC_DARE_DAYS + 1) * 86400) {
    $said .= dares_claimed_html(dares_claim($userid));                      // what they did here before they had an account
}
$see = in_choice('see', ['', 'play', 'table', 'hall'], '', $_GET);
$job = in_int('job', 0, $_GET);
$edit = in_int('edit', 0, $_GET);
echo draft_symbols();

if ($see === 'play' && ($night = drafts_night($userid)) !== null) {
    echo $said . drafts_night_html($night, $userid);
    $h->endpage();
    exit;
}
$d = $job || $edit ? drafts_get($job ?: $edit) : null;
$mine = $d !== null && (int)$d['userid'] === $userid;
$tabs = "<nav class='tabs v-tabs' aria-label='The Drafting Room'>";
foreach (['' => 'The board', 'table' => 'Your table', 'hall' => 'The hall'] as $k => $name) {
    $on = $edit || ($d !== null && $mine) ? $k === 'table' : ($see === $k);
    $tabs .= "<a href='vaults.php" . ($k === '' ? '' : "?see={$k}") . "'" . ($on ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
$tabs .= '</nav>';

if ($edit && $mine && $d['state'] === 'draft') {
    echo "<h3 class='v-h'>" . drafts_name($d) . "</h3>{$tabs}{$said}" . drafts_editor_html($d);
} elseif ($d !== null && ($d['state'] === 'out' || $mine || ($d['state'] === 'gone' && (int)drafts_mark((int)$d['id'], $userid)['tries'] > 0) || ($d['state'] === 'down' && staff_can(MCC_DRAFT_STAFF))) && $d['state'] !== 'draft') {
    echo $tabs . $said . drafts_job_html($d, $userid);
} elseif ($job || $edit) {
    page_stop('Nothing pinned here', 'That job is not on the board. It may have been taken down.', 'map', 'vaults.php', 'Back to the board');
} elseif ($see === 'table') {
    echo "<h3 class='v-h'>Your table</h3>{$tabs}{$said}" . drafts_table_html($userid, $ir);
} elseif ($see === 'hall') {
    echo "<h3 class='v-h'>The hall</h3>{$tabs}{$said}" . drafts_hall_html($userid);
} else {
    drafts_crowd();
    $which = in_choice('show', ['all', 'todo', 'players', 'city', 'new'], 'all', $_GET);
    $page = max(1, min(500, in_int('page', 1, $_GET)));
    $today = drafts_today();
    $top = $page === 1 ? drafts_get($today) : null;
    $run = $db->row("SELECT `r`.`design`, `r`.`moves`, `d`.`name` FROM `v4_draft_runs` AS `r` INNER JOIN `v4_drafts` AS `d` ON `d`.`id` = `r`.`design` AND `d`.`rev` = `r`.`rev` WHERE `r`.`userid` = ? AND `r`.`state` = 'on' AND `r`.`moves` <> ''", [$userid]);
    echo "<h3 class='v-h'>The Drafting Room</h3><p class='lede'>Buildings on paper, drawn by people who say you cannot get in and out of them.</p>{$tabs}{$said}";
    if ($run !== null) {
        echo "<p class='v-note'>You are still inside " . drafts_name($run) . ', ' . drafts_n(strlen($run['moves']), 'turn') . " in, and nobody is moving. <a class='btn' href='vaults.php?see=play'>Go on</a></p>";
    }
    if ($top !== null) {
        $me = drafts_mark($today, $userid);
        $level = (int)$ir['level'];
        echo "<section class='v-day'><a class='v-draw' href='vaults.php?job={$today}' tabindex='-1' aria-hidden='true'>" . draft_small(drafts_plan($top), 'The plan of the job of the day') . "</a><div><p class='v-kick'>Job of the day</p><h4><a href='vaults.php?job={$today}'>" . drafts_name($top) . '</a></h4>'
            . ($top['note'] !== '' ? '<blockquote>' . text_show($top['note']) . '</blockquote>' : '') . "<p class='v-by'>Drawn by " . drafts_by($top) . '</p><p>' . drafts_record($top) . '. ' . drafts_stars($top) . ((int)$me['moves'] > 0 ? " Your best is {$me['moves']} turns." : '') . '</p>'
            . drafts_form('enter', '<button class="big">Go in</button>', ['job' => $today]) . '<p class="quiet">Get out today for ' . money_formatter(drafts_pay('day', $level)) . '. Any job you have not done before pays ' . money_formatter(drafts_pay('first', $level)) . ', for the first ' . MCC_DRAFT_PAY_FIRSTS . ' a day.</p></div></section>';
    }
    echo "<nav class='v-filter' aria-label='Which jobs'>";
    foreach (['all' => 'All', 'todo' => 'Not done yet', 'new' => 'Newest', 'players' => 'By players', 'city' => 'By the city'] as $k => $name) {
        echo "<a href='vaults.php" . ($k === 'all' ? '' : "?show={$k}") . "'" . ($k === $which ? " class='on' aria-current='true'" : '') . ">{$name}</a>";
    }
    echo '</nav>';
    $pages = 1;
    $rows = drafts_board($userid, $which, $page, $pages);
    people_prime(array_column($rows, 'userid'));
    if ($rows) {
        echo "<div class='v-wall'>" . implode('', array_map('drafts_sheet', $rows)) . '</div>' . talk_pager($page, $pages, fn (int $n): string => 'vaults.php?page=' . $n . ($which === 'all' ? '' : "&show={$which}"));
    } elseif ($which === 'players') {
        echo talk_empty('map', 'No player has put one up yet', "The first one gets everybody's attention. <a href='vaults.php?see=table'>Draw it</a>.");
    } else {
        echo talk_empty('check', 'You have done them all', "There is nothing left but to <a href='vaults.php?see=table'>draw a harder one</a>.");
    }
}
$h->endpage();
