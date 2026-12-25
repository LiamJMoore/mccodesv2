<?php
declare(strict_types=1);
/**
 * LMCodes: staff, contests (engine/mods/Contests.php). Set one up, watch it, call it off.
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
    $do = in_choice('do', ['make', 'again', 'cancel'], '', $_POST);
    if ($do === 'make') {
        $prizes = [];
        for ($p = 1; $p <= MCC_CONTEST_PLACES; $p++) {
            $prizes[$p] = ['money' => in_int("money{$p}", 0, $_POST), 'crystals' => in_int("crystals{$p}", 0, $_POST), 'item' => in_int("item{$p}", 0, $_POST), 'qty' => in_int("qty{$p}", 0, $_POST)];
        }
        $typed = ['name' => in_str('name', 60, '', $_POST), 'words' => in_str('words', 400, '', $_POST), 'stat' => in_choice('stat', array_keys(MCC_PROGRESS), '', $_POST), 'starts' => in_str('starts', 20, '', $_POST), 'ends' => in_str('ends', 20, '', $_POST), 'prizes' => $prizes,
            'kind' => in_choice('kind', array_keys(MCC_CONTEST_KINDS), 'one', $_POST), 'mark' => in_int('mark', 0, $_POST), 'mark_cap' => in_int('mark_cap', 0, $_POST),
            'mark_prize' => ['money' => in_int('mark_money', 0, $_POST), 'crystals' => in_int('mark_crystals', 0, $_POST), 'item' => in_int('mark_item', 0, $_POST), 'qty' => in_int('mark_qty', 0, $_POST)]];
        $made  = staff_prizes($typed, fn (): int|string => contest_make($typed['name'], $typed['words'], $typed['stat'], $typed['starts'] === '' ? time() : contest_when($typed['starts']), contest_when($typed['ends']), $prizes, (int)$userid, null, $typed));
    } elseif ($do === 'again') {
        // one of the ready ones, or one there has been, as it is: now, or on Friday evening
        $from = in_str('from', 12, '', $_POST);
        $make = fn (): int|string => contest_again($from, (int)$userid, (int)in_choice('hours', array_map('strval', array_keys(MCC_CONTEST_DAYS)), '0', $_POST), in_choice('when', ['now', 'friday'], 'now', $_POST) === 'friday' ? contest_friday() : 0);
        // unless one that counts the same was called off after its mark had paid somebody, and would still be on: that is paying twice
        $twice = isset(MCC_CONTEST_READY[$from]) && $db->value("SELECT 1 FROM `v4_contests` WHERE `status` = 'cancelled' AND `mark_paid` > 0 AND `stat` = ? AND `ends` > ? LIMIT 1", [MCC_CONTEST_READY[$from]['stat'], time()]) !== null;
        // or unless it is to be over sooner than it was made for: the prizes of five days are not for one night
        $hours = (int)in_choice('hours', array_map('strval', array_keys(MCC_CONTEST_DAYS)), '0', $_POST);
        $short = $hours > 0 && $hours < (MCC_CONTEST_READY[$from]['hours'] ?? 0);
        $was  = isset(MCC_CONTEST_READY[$from]) && !$twice && !$short ? null : contest_pattern($from);
        $made = $was === null ? $make() : staff_prizes($was, $make);         // what the game came with is for every rank that runs contests
    }
    if (isset($made)) {
        if (is_int($made)) {
            $c = contest_open_up($db->row('SELECT `name`, `stat`, `prizes`, `mark`, `mark_prize`, `mark_cap` FROM `v4_contests` WHERE `id` = ?', [$made]));
            staff_log("Set up contest {$made}, {$c['name']}: " . implode('; ', array_map('contest_prize', $c['prizes'])) . ((int)$c['mark'] > 0 ? '; ' . contest_prize($c['mark_prize']) . " for {$c['mark_cap']} who get to " . contest_score($c['stat'], (int)$c['mark']) : ''));
            $said  = play_outcome('win', 'The contest is set', e($c['name']) . ' is on the Wire. The prizes are put aside, and cannot be changed now.');
            $typed = [];
        } else {
            $said = staff_error($made);
        }
    }
    if ($do === 'cancel') {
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

// "Change it first" fills the form from one of them
$pattern = $_SERVER['REQUEST_METHOD'] === 'POST' ? null : contest_pattern(in_str('from', 12, '', $_GET));
if ($pattern !== null) {
    $typed = ['ends' => date('Y-m-d\TH:i', $now + $pattern['length'])] + $pattern;
}
/** What a contest pays, for staff: a line for each place, the mark, and what it can come to. */
$pays = function (array $c): string {
    $cost = contest_cost($c);
    $o = '<ol>';
    foreach ($c['prizes'] as $p => $prize) {
        $o .= '<li>' . ucfirst(contest_place((int)$p)) . ' <b>' . e(contest_prize($prize)) . '</b></li>';
    }
    return $o . ($c['mark'] > 0 ? '<li>At ' . e(contest_score($c['stat'], (int)$c['mark'])) . ' <b>' . e(contest_prize($c['mark_prize'])) . '</b> each, for the first ' . (int)$c['mark_cap'] . '</li>' : '')
        . '</ol><p class="quiet">At most ' . money_formatter($cost['money']) . ($cost['crystals'] > 0 ? ' and ' . number_format($cost['crystals']) . ' gold' : '') . ' in all.</p>';
};

$open = contest_list('open');
$room = count($open) < MCC_CONTEST_AT_ONCE;
echo '<h4>On, and to come</h4>';
if (!$open) {
    echo "<p class='quiet'>Nothing is set up.</p>";
}
foreach ($open as $c) {
    $on  = (int)$c['starts'] <= $now;
    echo "<article class='sc'><header><h5>" . e($c['name']) . '</h5><span class="tag ' . ($on ? 'gold">On now' : '">To come') . '</span></header><p>' . e(MCC_PROGRESS[$c['stat']] ?? $c['stat']) . ', from ' . date('l j F, H:i', (int)$c['starts']) . ' to ' . date('l j F, H:i', (int)$c['ends']) . '.'
        . ($c['kind'] === 'one' ? '' : ' ' . MCC_CONTEST_KINDS[$c['kind']] . '.') . '</p><ol>';
    $boards = !$on ? ['' => []] : match ($c['kind']) {
        'gang' => ['' => contest_gangs((int)$c['id'], count($c['prizes']))],
        'band' => array_combine(array_map('contest_band_name', array_keys(MCC_CONTEST_BANDS)), contest_bands((int)$c['id'], count($c['prizes']))),
        default => ['' => contest_board((int)$c['id'], count($c['prizes']))],
    };
    foreach ($boards as $band => $top) {
        echo $band === '' ? '' : "<li class='sc-band'><b>" . $band . '</b></li>';
        foreach ($c['prizes'] as $p => $prize) {
            $w = $top[$p - 1] ?? null;
            if ($w !== null || $band === '') {
                echo '<li><b>' . ucfirst(contest_place((int)$p)) . '</b> <span>' . e(contest_prize($prize)) . '</span>' . ($w !== null ? ' <em>' . (isset($w['gang']) ? gang_show($w['name']) : staff_who($w['userid'], $w['username'])) . ', ' . e(contest_score($c['stat'], (int)$w['score'])) . '</em>' : '') . '</li>';
            }
        }
        echo $band !== '' && !$top ? '<li><b></b> <span class="quiet">Nobody yet</span></li>' : '';
    }
    echo '</ol>' . ((int)$c['mark'] > 0 ? '<p>' . ((int)$c['mark_paid'] > 0 ? number_format((int)$c['mark_paid']) : 'None') . ' of ' . number_format((int)$c['mark_cap']) . ' have got to ' . e(contest_score($c['stat'], (int)$c['mark'])) . ' and had ' . e(contest_prize($c['mark_prize'])) . '.</p>' : '')
        . ((int)$c['ends'] > $now ? "<details><summary>Call it off</summary>" . staff_form('staff_contests.php', 'staff_contests', staff_field('Nobody is paid at the end, and everybody is told. I mean it.', 'sure', false, 'checkbox'), 'Call it off', ['do' => 'cancel', 'id' => $c['id']], 'danger', $token) . '</details>' : '') . '</article>';
}

if ($room) {
    echo "<h4>Ready to run</h4><p class='quiet'>One press, and it is on the Wire. The prizes are measured against what a day of play pays.</p><ul class='sc-ready'>";
    $busy = array_column($open, 'stat');
    foreach (MCC_CONTEST_READY as $key => $r) {
        $c = contest_pattern($key);
        echo "<li><header><h5>{$r['name']}</h5><small>" . MCC_CONTEST_KINDS[$r['kind']] . '</small></header><p>' . e(MCC_PROGRESS[$r['stat']]) . '. ' . e($r['words']) . '</p>' . $pays($c)
            . (in_array($r['stat'], $busy, true) ? "<p class='sc-busy'>Something that counts the same is set up already.</p>" : play_form('staff_contests.php', 'staff_contests', '<label>For<select name="hours">' . implode('', array_map(fn (int $h, string $w): string => "<option value='{$h}'" . ($h === $r['hours'] ? ' selected' : '') . ">{$w}</option>", array_keys(MCC_CONTEST_DAYS), MCC_CONTEST_DAYS))
                . "</select></label><label>From<select name='when'><option value='now'>Now</option><option value='friday'>Friday, 18:00</option></select></label><button>Start it</button>", ['do' => 'again', 'from' => $key], 'sc-go', $token))
            . "<a href='staff_contests.php?from={$key}#make'>Change it first</a></li>";
    }
    echo '</ul>';
    $stats = ['' => 'Choose'];
    foreach (MCC_PROGRESS as $k => $words) {
        $stats[$k] = typed_back($words) . (isset(MCC_CONTEST_POOR[$k]) ? ' (' . MCC_CONTEST_POOR[$k] . ')' : '');
    }
    $items = [0 => 'No item'];
    foreach ($db->all('SELECT `itmid`, `itmname` FROM `items` ORDER BY `itmname`') as $i) {
        $items[(int)$i['itmid']] = typed_back((string)$i['itmname']) . " [{$i['itmid']}]";
    }
    $form = staff_field('Name', 'name', $typed['name'] ?? '', 'text', 'Such as "The long weekend". It goes on the Wire.') . staff_select('What is counted', 'stat', $stats, $typed['stat'] ?? '')
        . staff_select('Who against whom', 'kind', MCC_CONTEST_KINDS, $typed['kind'] ?? 'one')
        . staff_field('Starts', 'starts', $typed['starts'] ?? '', 'datetime-local', 'Leave it empty to start now. The game\'s clock says ' . date('l j F, H:i') . '.')
        . staff_field('Ends', 'ends', $typed['ends'] ?? date('Y-m-d\TH:i', $now + 2 * 86400), 'datetime-local', 'Half an hour to ' . intdiv(MCC_CONTEST_LONGEST, 86400) . ' days after the start.')
        . staff_field('A line about it', 'words', $typed['words'] ?? '', 'textarea', 'Optional. Players see it over the board.');
    $prize = fn (string $legend, string $of, array $v, string $more = ''): string => "<fieldset class='sc-prize'><legend>{$legend}</legend>{$more}" . staff_field('Money', $of === 'mark' ? 'mark_money' : "money{$of}", $v['money'] ?: '', 'number') . staff_field('Gold', $of === 'mark' ? 'mark_crystals' : "crystals{$of}", $v['crystals'] ?: '', 'number')
        . staff_select('Item', $of === 'mark' ? 'mark_item' : "item{$of}", $items, $v['item']) . staff_field('How many', $of === 'mark' ? 'mark_qty' : "qty{$of}", $v['qty'] ?: 1, 'number') . '</fieldset>';
    $none = ['money' => 0, 'crystals' => 0, 'item' => 0, 'qty' => 0];
    for ($p = 1; $p <= MCC_CONTEST_PLACES; $p++) {
        $form .= $prize(ucfirst(contest_place($p)) . ' place', (string)$p, $typed['prizes'][$p] ?? $none);
    }
    $form .= $prize('For everybody who gets there (leave it empty for none)', 'mark', $typed['mark_prize'] ?? $none, "<div class='sc-mark'>" . staff_field('The score that pays', 'mark', ($typed['mark'] ?? 0) ?: '', 'number') . staff_field('Paid to the first', 'mark_cap', ($typed['mark_cap'] ?? 0) ?: '', 'number', 'At most ' . MCC_CONTEST_MARK_CAP . ' players') . '</div>');
    echo '<h4 id="make">' . ($pattern !== null ? 'Change it, then set it' : 'Set one up yourself') . '</h4><p class="quiet">Prizes are new money in the city, so mind how much. One prize holds at most $' . number_format(MCC_CONTEST_MAX_MONEY) . ', ' . number_format(MCC_CONTEST_MAX_CRYSTALS) . ' gold and ' . MCC_CONTEST_MAX_QTY . ' of an item. '
        . 'With a board for each band, that is for the four of them together; and for everybody who gets to the mark, for all of them together. None of it can be changed afterwards.</p>'
        . staff_form('staff_contests.php', 'staff_contests', $form, 'Set the contest', ['do' => 'make'], '', $token);
} else {
    echo "<p class='quiet'>That is as many as there can be at once.</p>";
}

$past = [];
foreach ($db->all("SELECT `c`.`id`, `c`.`name`, `c`.`stat`, `c`.`status`, `c`.`closed_at`, `c`.`mark`, `c`.`mark_paid`, `m`.`username` AS `maker`, `c`.`made_by`, (SELECT COUNT(*) FROM `v4_contest_scores` AS `s` WHERE `s`.`contest` = `c`.`id`) AS `n`
        FROM `v4_contests` AS `c` LEFT JOIN `users` AS `m` ON `m`.`userid` = `c`.`made_by` WHERE `c`.`status` <> 'open' ORDER BY `c`.`closed_at` DESC LIMIT 20") as $c) {
    $past[(int)$c['id']] = $c + ['won' => []];
}
if ($past) {
    foreach ($db->all('SELECT `w`.*, `u`.`username` FROM `v4_contest_wins` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`contest` IN (' . implode(', ', array_keys($past)) . ') ORDER BY `w`.`place`') as $w) {
        $past[(int)$w['contest']]['won'][] = $w;
    }
}
echo '<h4>Over</h4>' . staff_table(['Contest', 'Counted', 'Took part', 'Winners', 'Set up by', 'Closed', ...($room ? [''] : [])], array_map(fn (array $c): array => [e($c['name']), e(MCC_PROGRESS[$c['stat']] ?? $c['stat']), number_format((int)$c['n']),
    $c['status'] === 'cancelled' ? 'Called off' : ((contest_won_words($c, $c['won'], fn (array $w): string => staff_who($w['userid'], $w['username']), '<br />') ?: 'Nobody scored') . ((int)$c['mark_paid'] > 0 ? '<br />' . number_format((int)$c['mark_paid']) . ' got to ' . e(contest_score($c['stat'], (int)$c['mark'])) : '')),
    staff_who($c['made_by'], $c['maker']), date('j M Y, H:i', (int)$c['closed_at']),
    ...($room ? [staff_button('staff_contests.php', 'staff_contests', 'Run it again', ['do' => 'again', 'from' => $c['id']], 'ghost', $token) . " <a class='sc-chg' href='staff_contests.php?from={$c['id']}#make'>Change it first</a>"] : [])], $past), 'No contest has been held yet.');
$h->endpage();
