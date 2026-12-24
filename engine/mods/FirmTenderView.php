<?php
declare(strict_types=1);

/** LMCodes: tenders.php, drawn piece by piece. The rules are in FirmTender.php, the pictures in FirmTenderArt.php. */

/** "4 days", "3 hours": until a moment. */
function tender_left(int $at): string
{
    $s = max(0, $at - time());
    $n = $s >= 172800 ? intdiv($s, 86400) : ($s >= 3600 ? (int)ceil($s / 3600) : max(1, (int)ceil($s / 60)));
    return $n . ($s >= 172800 ? ' days' : ($s >= 3600 ? ($n === 1 ? ' hour' : ' hours') : ($n === 1 ? ' minute' : ' minutes')));
}

/** What this company has on a client: said, learned, remembered. */
function tender_knows_html(string $client, array $m): string
{
    $w = tender_words();
    $wants = tender_wants($client, firm_today());
    $o = "<ul class='knows'><li><b>In the notice</b><span>" . e($w['cares'][$wants['order'][1]][1]) . '</span></li>';
    $o .= '<li' . (empty($m['knows']['top']) ? " class='un'" : '') . '><b>What comes first</b><span>' . (empty($m['knows']['top']) ? 'You do not know. It is not in the notice.' : 'They look at ' . e($w['cares'][$wants['order'][0]][0]) . ' before anything else.') . '</span></li>';
    $o .= '<li' . (empty($m['knows']['word']) ? " class='un'" : '') . '><b>What they want to hear</b><span>' . (empty($m['knows']['word']) ? 'You do not know.' : 'Whoever signs it ' . e($w['promises'][$wants['word']][2]) . '.') . '</span></li>';
    $t = $m['trust'];
    return $o . '<li><b>What they think of you</b><span>' . match (true) { $t >= 50 => 'They ask after your family.', $t >= 15 => 'You are remembered, kindly.', $t > -10 => $m['done'] + $m['lost'] > 0 ? 'They know the name.' : 'They have never heard of you.', $t > -40 => 'You are remembered.', default => 'They count the spoons when you have gone.' }
        . ($m['done'] > 0 ? ' You have finished ' . ($m['done'] === 1 ? 'one job' : "{$m['done']} jobs") . ' for them.' : '') . '</span></li></ul>' . "<p class='quiet'>What a client cares about holds until the quarter turns, in " . (91 - firm_today() % 91) . ' days, for every notice they put up.</p>';
}

/** The clerk's desk. */
function tender_desk_html(array $t, array $m, array $f, Closure $form): string
{
    $x = tender_words()['clients'][$t['client']];
    $today = firm_today();
    $first = explode(' ', $x[2]);
    $worth = (int)$t['worth'];
    $o = "<section class='desk'><div class='who'>" . tender_face($t['client'], 96) . '<div><h4>' . e($x[2]) . '</h4><p>' . e($x[3]) . ' ' . match (true) { $m['clerk'] >= 40 => 'Has a chair ready for you.', $m['clerk'] >= 12 => 'Nods when you come in.', $m['clerk'] <= -12 => 'Looks up, and then down.', default => 'Does not know you.' } . '</p></div></div>' . tender_knows_html($t['client'], $m) . "<div class='picks'>";
    $knows = !empty($m['knows']['top']) && !empty($m['knows']['word']);
    foreach (['tea' => ['Bring something', money_formatter((int)round($worth * MCC_TENDER_CLERK['tea'] / 100)) . '. You will come away knowing one more thing.'], 'ask' => ['Just ask', 'Free. It works ' . min(100, 22 + max(0, $m['clerk']) + max(0, intdiv($m['trust'], 2))) . ' times in 100.'],
        'lean' => ['Leave an envelope', money_formatter((int)round($worth * MCC_TENDER_CLERK['lean'] / 100)) . '. Taken ' . tender_lean_odds($m) . ' times in 100: the lowest price in the box, and yours is read first. If not, everybody hears.']] as $how => [$label, $text]) {
        $done = $how === 'lean' ? isset($m['knows']['lean'][$t['id']]) : (($m['knows']['d'][$how] ?? 0) === $today || $knows);
        $o .= $form("<button class='ghost'" . ($done ? ' disabled' : '') . ">{$label}</button><small>" . ($done ? ($how === 'lean' ? ($m['knows']['lean'][$t['id']] > 0 ? 'It was taken.' : 'It was not taken.') : ($knows ? 'There is nothing more to learn here this quarter.' : 'You have done that today.')) : $text) . '</small>', ['do' => 'clerk', 'how' => $how, 'f' => $f['id']]);
    }
    return $o . '</div>' . (isset($m['knows']['low'][$t['id']]) ? '<p>When you left it, the lowest in the box was <b>' . money_formatter((int)$m['knows']['low'][$t['id']]) . '</b>.</p>' : '') . '</section>';
}

/** The offer, to be filled in. */
function tender_form_html(array $t, array $f, Closure $form): string
{
    global $db;
    $worth = (int)$t['worth'];
    $w = tender_words();
    $g = $w['groups'][(int)$t['grp']];
    $near = [...$g['help'], ...$g['kinds']];
    $mates = $db->all("SELECT `f`.`id`, `f`.`name`, `f`.`kind`, `f`.`stars`, `u`.`username` FROM `v4_firms` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`owner` WHERE `f`.`state` = 'open' AND `f`.`npc` = 0 AND `f`.`owner` <> ? AND `f`.`kind` IN (" . implode(', ', array_fill(0, count($near), '?')) . ') ORDER BY `f`.`stars` DESC, `f`.`pull` DESC LIMIT 40', [$f['owner'], ...$near]);
    $opts = "<option value='0'>Nobody</option>";
    foreach ($mates as $x) {
        $opts .= "<option value='{$x['id']}'>" . e($x['name']) . ', ' . strtolower(MCC_FIRMS[$x['kind']]['name']) . (in_array($x['kind'], $g['help'], true) ? ', useful here' : '') . ' (' . e($x['username']) . ')</option>';
    }
    $paces = $words = '';
    foreach (MCC_TENDER_PACES as $key => $p) {
        $paces .= "<label class='pick'><input type='radio' name='pace' value='{$key}'" . ($key === 'usual' ? ' checked' : '') . " /><span><b>{$p[0]}</b><small>{$p[1]} About " . money_formatter((int)($worth * $p[3] / 100)) . ' to do, before anything goes wrong.</small></span></label>';
    }
    foreach ($w['promises'] as $key => $p) {
        $words .= "<label class='pick'><input type='radio' name='promise' value='{$key}' required /><span><b>{$p[0]}</b><small>{$p[1]}</small></span></label>";
    }
    [$lo, $hi] = [intdiv($worth * MCC_TENDER_PRICE[0], 100), intdiv($worth * MCC_TENDER_PRICE[1], 100)];
    return "<section class='orders'><h4>Your offer</h4><p>The clerks reckon the work at <b>" . money_formatter($worth) . '</b>. ' . e($f['name']) . ' puts down <b>' . money_formatter(tender_stake($worth, 1)) . '</b> until the box is opened, and ' . money_formatter(intdiv($worth * MCC_TENDER_FEE, 100)) . ' for drawing it up, which is gone. There is ' . money_formatter($f['till']) . ' in the till.</p>'
        . $form("<label class='one'>Your price, $<input type='number' name='price' min='{$lo}' max='{$hi}' value='{$worth}' inputmode='numeric' required /><small>Between " . money_formatter($lo) . ' and ' . money_formatter($hi) . ". A low price wins, and then has to pay for everything.</small></label><fieldset><legend>How soon</legend>{$paces}</fieldset><fieldset class='words'><legend>What you promise. You will be held to it</legend>{$words}</fieldset>"
        . ($mates ? "<div class='with'><label>Beside you <select name='m1'>{$opts}</select></label><label>And <select name='m2'>{$opts}</select></label><small>Stake and profit are split evenly. A trade that is useful here makes a better name, and better work. They have to say yes before the box is opened.</small></div>" : "<p class='quiet'>There is nobody about who could stand beside you on this one.</p>") . "<button class='big'>Seal it</button>", ['do' => 'bid', 'f' => $f['id']]) . '</section>';
}

/** The site: what is asked today, the pot, and the diary. */
function tender_site_html(array $t, array $bid, bool $lead, Closure $form): string
{
    $st = json_decode((string)$t['st'], true) ?: [];
    if (!$st) {
        return '';
    }
    $worth = (int)$t['worth'];
    $q = (int)$st['q'];
    $o = "<section class='site'><dl class='facts'><div><dt>in the pot</dt><dd>" . money_formatter((int)$st['pot']) . '</dd></div><div><dt>still to come at the end</dt><dd>' . money_formatter((int)$bid['price'] - intdiv((int)$bid['price'] * MCC_TENDER_ADVANCE, 100)) . "</dd></div><div><dt>the work so far</dt><dd class='word'>" . ($q >= 74 ? 'Very fine' : ($q >= 56 ? 'Good' : ($q >= 38 ? 'It will do' : 'Bad')))
        . "</dd></div><div><dt>the ribbon</dt><dd class='word'>" . date('D j M', (int)$t['ends'] + (int)$st['late'] * 86400) . ($st['late'] > 0 ? "<small> {$st['late']} late</small>" : '') . '</dd></div></dl>';
    if ($st['ask'] !== null) {
        $text = $st['ask'] === 'test' ? tender_words()['tests'][$st['test'][0]][$st['test'][1]][0] : tender_words()['work'][$st['ask']][1];
        $o .= "<div class='ask" . ($st['ask'] === 'test' ? ' word' : '') . "'><h4>" . ($st['ask'] === 'test' ? 'You gave your word: ' . strtolower(tender_words()['promises'][$st['test'][0]][0]) : 'They want you on the site') . '</h4><p>' . e($text) . '</p>';
        if ($lead) {
            $o .= "<div class='picks'>";
            foreach (tender_ways($st, $worth) as $i => [$label, $cost, $odds]) {
                $o .= $form("<button class='ghost'" . (tender_can($st, $worth, $i) ? '' : ' disabled') . '>' . e($label) . '</button><small>' . ($cost > 0 ? money_formatter($cost) . ' from the pot' : ($cost < 0 ? 'Saves ' . money_formatter(-$cost) : 'Costs nothing')) . ($odds !== null ? ", works {$odds} times in 100" : '') . ($st['ask'] === 'test' && $i === 1 ? ', if it does not come out' : '') . '.</small>', ['do' => 'site', 'i' => $st['i'], 'p' => $i]);
            }
            $o .= '</div>';
        }
        $o .= '<p>' . ($lead ? 'In ' . tender_left((int)$t['due']) . ' the foreman decides for himself, and he is no better than you.' : 'Whoever signed the offer decides.') . '</p></div>';
    } else {
        $o .= "<p class='co-calm'>Nobody wants you just now. " . ($st['i'] < 5 ? 'They will, in ' . tender_left((int)$t['due']) . '.' : 'All that is left is the paint, and then the ribbon.') . '</p>';
    }
    return $o . tender_diary_html($st) . '</section>';
}

function tender_diary_html(array $st): string
{
    if (empty($st['log'])) {
        return '';
    }
    $o = "<h4>From the site</h4><ul class='diary'>";
    foreach (array_reverse($st['log']) as [$at, $line]) {
        $o .= '<li><time>' . date('j M, H:i', (int)$at) . '</time><span>' . e((string)$line) . '</span></li>';
    }
    return $o . '</ul>';
}

/** Every offer, opened. Shown to anybody once the box is. */
function tender_offers_html(array $t, array $bids, array $mine): string
{
    $w = tender_words();
    $o = "<section><h4>Every offer, opened</h4><ol class='offers'>";
    foreach ($bids as $b) {
        $won = $b['state'] === 'won';
        $us = in_array((int)$b['id'], $mine, true);
        $o .= '<li' . ($won ? " class='won'" : '') . '><div><b>' . ($b['house'] === '' ? "<a href='firms.php?f={$b['firm']}'>" . e($b['name']) . '</a>' : e($b['name'])) . '</b>' . ($won ? " <span class='tag gold'>Won</span>" : '') . ($us ? " <span class='tag'>Yours</span>" : '') . '<small>' . ($b['house'] !== '' ? e(ucfirst($w['houses'][$b['house']][1] . '. ' . $w['houses'][$b['house']][2])) : ($us ? 'Your own.' : 'Another player&#39;s.')) . '</small></div><div><strong>' . money_formatter((int)$b['price']) . '</strong><small>'
            . strtolower(MCC_TENDER_PACES[$b['pace']][0]) . ', ' . strtolower($w['promises'][$b['promise']][0]) . "</small></div><div class='mark'><strong>{$b['score']}</strong><small>marks</small></div></li>";
    }
    return $o . '</ol></section>';
}

/** What losing teaches: how the best of yours stands beside the winner, in one line. */
function tender_lesson(array $t, array $won, array $us): string
{
    $wants = tender_wants($t['client'], firm_today((int)$t['closes']));
    $worth = max(1, (int)$t['worth']);
    foreach ($wants['order'] as $care) {
        if ($care === 'price' && (int)$won['price'] < (int)$us['price'] - $worth * 0.03) {
            return 'They asked ' . money_formatter((int)$us['price'] - (int)$won['price']) . ' less, and here that counts.';
        }
        if ($care === 'speed' && MCC_TENDER_PACES[$won['pace']][2] < MCC_TENDER_PACES[$us['pace']][2]) {
            return 'They said ' . strtolower(MCC_TENDER_PACES[$won['pace']][0]) . '. You said ' . strtolower(MCC_TENDER_PACES[$us['pace']][0]) . '. It mattered.';
        }
        if ($care === 'word' && $won['promise'] === $wants['word'] && $us['promise'] !== $wants['word']) {
            return 'They promised "' . strtolower(tender_words()['promises'][$won['promise']][0]) . '", and it was what somebody had been waiting to hear.';
        }
        if ($care === 'name') {
            return 'Nobody at the table could quite place your name. They could place the other one.';
        }
    }
    return 'There was very little in it.';
}

/** Plaques for the company's front (firms.php). */
function tender_front(int $firm): string
{
    $p = tender_plaques($firm);
    if (!$p['done'] && !array_filter($p['marks'], fn (array $m): bool => (int)$m['trust'] >= 50)) {
        return '';
    }
    $w = tender_words();
    $o = '<h4>On the wall by the door</h4>';
    $by = array_map(fn (array $m): string => e($w['clients'][$m['client']][0]), array_filter($p['marks'], fn (array $m): bool => (int)$m['trust'] >= 50 && isset($w['clients'][$m['client']])));
    $o .= $by ? '<p>By appointment to ' . implode(' and ', $by) . '.</p>' : '';
    $o .= "<ul class='plaques'>";
    foreach ($p['done'] as $t) {
        $o .= '<li>' . tender_plate((int)$t['grade']) . "<a href='tenders.php?t={$t['id']}'><b>" . e($t['title']) . '</b><small>' . MCC_TENDER_GRADES[max(1, (int)$t['grade'])][0] . ', ' . date('F Y', (int)$t['ends']) . '</small></a></li>';
    }
    return $o . '</ul>';
}

/** What has been put up by tender in a city, for works.php. */
function tender_works_html(int $city): string
{
    global $db;
    $all = $db->all("SELECT `id`, `grp`, `work`, `title`, `winner`, `grade`, `ends` FROM `v4_tenders` WHERE `city` = ? AND `state` = 'done' AND `grade` > 0 ORDER BY `grade` DESC, `ends` DESC LIMIT 6", [$city]);
    if (!$all) {
        return '';
    }
    $o = "<section class='by-tender'><h4>Put up by tender</h4><p>Smaller things, done by companies for whoever asked. <a href='tenders.php'>See what is wanted now</a>.</p><ul>";
    foreach ($all as $t) {
        $o .= "<li><a href='tenders.php?t={$t['id']}'>" . tender_picture($t, 5, true) . '<b>' . e($t['title']) . '</b></a><small>' . e($t['winner']) . ', ' . date('M Y', (int)$t['ends']) . '. ' . MCC_TENDER_GRADES[(int)$t['grade']][0] . '.</small></li>';
    }
    return $o . '</ul></section>';
}
