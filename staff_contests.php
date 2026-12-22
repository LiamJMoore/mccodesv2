<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, contests (engine/mods/Contests.php). Set one up, watch it, call it off.
 */
global $db, $userid, $h;
require_once('sglobals.php');
staff_need('manage_contests');

/** "2026-01-31T18:00" from a date field, as a time; 0 if it is not one. */
function contest_when(string $typed): int
{
    $at = DateTime::createFromFormat('!Y-m-d\TH:i', substr($typed, 0, 16));
    return $at !== false && $at->format('Y-m-d\TH:i') === substr($typed, 0, 16) ? $at->getTimestamp() : 0;
}

$said  = '';
$typed = [];
if (staff_sent('staff_contests', $said)) {
    $do = in_choice('do', ['make', 'cancel'], '', $_POST);
    if ($do === 'make') {
        $prizes = [];
        for ($p = 1; $p <= MCC_CONTEST_PLACES; $p++) {
            $prizes[$p] = ['money' => in_int("money{$p}", 0, $_POST), 'crystals' => in_int("crystals{$p}", 0, $_POST), 'item' => in_int("item{$p}", 0, $_POST), 'qty' => in_int("qty{$p}", 0, $_POST)];
        }
        $typed = ['name' => in_str('name', 60, '', $_POST), 'words' => in_str('words', 400, '', $_POST), 'stat' => in_choice('stat', array_keys(MCC_PROGRESS), '', $_POST), 'starts' => in_str('starts', 20, '', $_POST), 'ends' => in_str('ends', 20, '', $_POST), 'prizes' => $prizes];
        $made  = contest_make($typed['name'], $typed['words'], $typed['stat'], $typed['starts'] === '' ? time() : contest_when($typed['starts']), contest_when($typed['ends']), $prizes, (int)$userid);
        if (is_int($made)) {
            staff_log("Set up contest {$made}, {$typed['name']}: " . implode('; ', array_map('contest_prize', contest_open_up($db->row('SELECT `prizes` FROM `v4_contests` WHERE `id` = ?', [$made]))['prizes'])));
            $said  = play_outcome('win', 'The contest is set', 'It is on the Wire. The prizes are put aside, and cannot be changed now.');
            $typed = [];
        } else {
            $said = staff_error($made);
        }
    } elseif ($do === 'cancel') {
        $id  = in_int('id', 0, $_POST);
        $why = empty($_POST['sure']) ? 'Tick the box to say you mean it.' : contest_cancel($id);
        if ($why === '') {
            staff_log("Called off contest {$id}");
            $said = play_outcome('win', 'Called off', 'Nobody is paid, and the Wire says so.');
        } else {
            $said = staff_error($why);
        }
    }
}

$now   = time();
$token = request_csrf_code('staff_contests');
echo staff_page_head('Contests', 'For a set time, one thing players do becomes a race. Staff can play along but cannot win, and neither can whoever sets it up.') . $said;

$open = contest_list('open');
echo '<h4>On, and to come</h4>';
if (!$open) {
    echo "<p class='quiet'>Nothing is set up.</p>";
}
foreach ($open as $c) {
    $on  = (int)$c['starts'] <= $now;
    $top = $on ? contest_board((int)$c['id'], count($c['prizes'])) : [];
    echo "<article class='sc'><header><h5>" . e($c['name']) . '</h5><span class="tag ' . ($on ? 'gold">On now' : '">To come') . '</span></header><p>' . e(MCC_PROGRESS[$c['stat']] ?? $c['stat']) . ', from ' . date('l j F, H:i', (int)$c['starts']) . ' to ' . date('l j F, H:i', (int)$c['ends']) . '.</p><ol>';
    foreach ($c['prizes'] as $p => $prize) {
        $w = $top[$p - 1] ?? null;
        echo '<li><b>' . ucfirst(contest_place((int)$p)) . '</b> <span>' . e(contest_prize($prize)) . '</span>' . ($w !== null ? ' <em>' . staff_who($w['userid'], $w['username']) . ', ' . e(contest_score($c['stat'], (int)$w['score'])) . '</em>' : '') . '</li>';
    }
    echo '</ol>' . ((int)$c['ends'] > $now ? "<details><summary>Call it off</summary>" . staff_form('staff_contests.php', 'staff_contests', staff_field('Nobody is paid, and everybody is told. I mean it.', 'sure', false, 'checkbox'), 'Call it off', ['do' => 'cancel', 'id' => $c['id']], 'danger', $token) . '</details>' : '') . '</article>';
}

if (count($open) < MCC_CONTEST_AT_ONCE) {
    $stats = ['' => 'Choose'];
    foreach (MCC_PROGRESS as $k => $words) {
        $stats[$k] = typed_back($words) . (isset(MCC_CONTEST_POOR[$k]) ? ' (' . MCC_CONTEST_POOR[$k] . ')' : '');
    }
    $items = [0 => 'No item'];
    foreach ($db->all('SELECT `itmid`, `itmname` FROM `items` ORDER BY `itmname`') as $i) {
        $items[(int)$i['itmid']] = typed_back((string)$i['itmname']) . " [{$i['itmid']}]";
    }
    $form = staff_field('Name', 'name', $typed['name'] ?? '', 'text', 'Such as "The long weekend". It goes on the Wire.') . staff_select('What is counted', 'stat', $stats, $typed['stat'] ?? '')
        . staff_field('Starts', 'starts', $typed['starts'] ?? '', 'datetime-local', 'Leave it empty to start now. The game\'s clock says ' . date('l j F, H:i') . '.')
        . staff_field('Ends', 'ends', $typed['ends'] ?? date('Y-m-d\TH:i', $now + 2 * 86400), 'datetime-local', 'Half an hour to ' . intdiv(MCC_CONTEST_LONGEST, 86400) . ' days after the start.')
        . staff_field('A line about it', 'words', $typed['words'] ?? '', 'textarea', 'Optional. Players see it over the board.');
    for ($p = 1; $p <= MCC_CONTEST_PLACES; $p++) {
        $v = $typed['prizes'][$p] ?? ['money' => 0, 'crystals' => 0, 'item' => 0, 'qty' => 0];
        $form .= "<fieldset class='sc-prize'><legend>" . ucfirst(contest_place($p)) . ' place</legend>' . staff_field('Money', "money{$p}", $v['money'] ?: '', 'number') . staff_field('Crystals', "crystals{$p}", $v['crystals'] ?: '', 'number')
            . staff_select('Item', "item{$p}", $items, $v['item']) . staff_field('How many', "qty{$p}", $v['qty'] ?: 1, 'number') . '</fieldset>';
    }
    echo '<h4>Set one up</h4><p class="quiet">Prizes are new money in the city, so mind how much. One prize holds at most $' . number_format(MCC_CONTEST_MAX_MONEY) . ', ' . number_format(MCC_CONTEST_MAX_CRYSTALS) . ' crystals and ' . MCC_CONTEST_MAX_QTY . ' of an item. They cannot be changed afterwards.</p>'
        . staff_form('staff_contests.php', 'staff_contests', $form, 'Set the contest', ['do' => 'make'], '', $token);
} else {
    echo "<p class='quiet'>That is as many as there can be at once.</p>";
}

$past = [];
foreach ($db->all("SELECT `c`.`id`, `c`.`name`, `c`.`stat`, `c`.`status`, `c`.`closed_at`, `m`.`username` AS `maker`, `c`.`made_by`, (SELECT COUNT(*) FROM `v4_contest_scores` AS `s` WHERE `s`.`contest` = `c`.`id`) AS `n`
        FROM `v4_contests` AS `c` LEFT JOIN `users` AS `m` ON `m`.`userid` = `c`.`made_by` WHERE `c`.`status` <> 'open' ORDER BY `c`.`closed_at` DESC LIMIT 20") as $c) {
    $past[(int)$c['id']] = $c + ['won' => []];
}
if ($past) {
    foreach ($db->all('SELECT `w`.*, `u`.`username` FROM `v4_contest_wins` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`contest` IN (' . implode(', ', array_keys($past)) . ') ORDER BY `w`.`place`') as $w) {
        $past[(int)$w['contest']]['won'][] = $w;
    }
}
echo '<h4>Over</h4>' . staff_table(['Contest', 'Counted', 'Took part', 'Winners', 'Set up by', 'Closed'], array_map(fn (array $c): array => [e($c['name']), e(MCC_PROGRESS[$c['stat']] ?? $c['stat']), number_format((int)$c['n']),
    $c['status'] === 'cancelled' ? 'Called off' : ($c['won'] ? implode('<br />', array_map(fn (array $w): string => (int)$w['place'] . '. ' . staff_who($w['userid'], $w['username']) . ', ' . e(contest_score($c['stat'], (int)$w['score'])), $c['won'])) : 'Nobody scored'),
    staff_who($c['made_by'], $c['maker']), date('j M Y, H:i', (int)$c['closed_at'])], $past), 'No contest has been held yet.');
$h->endpage();
