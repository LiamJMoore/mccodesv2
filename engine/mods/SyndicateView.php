<?php
declare(strict_types=1);

/**
 * The rooms of yourgang.php for operations, loans and the vault's book. $y is what the page has read already (GangView.php).
 */

/** Where the vault's three rooms are. */
function yg_vault_nav(string $on, int $asking = 0): string
{
    $o = "<p class='yg-switch'>";
    foreach (['vault' => ['donate', 'The vault'], 'loans' => ['loans', 'Loans' . ($asking > 0 ? " ({$asking})" : '')], 'book' => ['book', 'The book']] as $key => [$action, $word]) {
        $o .= "<a href='yourgang.php?action={$action}'" . ($key === $on ? " aria-current='page'" : '') . ">{$word}</a>";
    }
    return $o . '</p>';
}

function yg_signed(int $n): string
{
    return ($n > 0 ? '+' : ($n < 0 ? '&minus;' : '&plusmn;')) . abs($n);
}

/* ---- operations ---- */

function yg_ops(array $y): void
{
    global $db;
    $g = $y['gang'];
    $gid = (int)$g['gangID'];
    if (($one = in_int('op', 0, $_GET)) > 0) {
        $op = $db->row('SELECT * FROM `v4_gang_ops` WHERE `id` = ? AND `gang` = ? AND `live` IS NULL', [$one, $gid]);
        echo $op === null ? "<p class='quiet'>There is nothing by that number here.</p>" : yg_op_report($op);
        echo "<p><a href='yourgang.php?action=crimes'>Back to operations</a></p>";
        return;
    }
    if ((int)$g['gangCRIME'] > 0 && $g['ocNAME'] !== null) {
        echo "<section class='yg-plan'>" . yg_planning($g) . '<p>A job from before. When the time is up it goes one way or the other, and the take lands in the vault. Then there is room for a new plan.</p></section>';
    }
    $op = syn_now($gid);
    $plan = $op === null ? null : syn_plan($op['plan']);
    if ($op !== null && $plan !== null) {
        echo $op['state'] === 'night' ? yg_op_night($y, $op, $plan) : yg_op_table($y, $op, $plan);
    } elseif ($op !== null) {
        echo "<p class='quiet'>" . e($op['name']) . ' has been struck from the list. It comes to nothing.</p>';
    } else {
        echo yg_op_plans($y, (int)$g['gangCRIME'] === 0);
    }
    echo yg_op_past($gid);
}

/** The plans to pick from. */
function yg_op_plans(array $y, bool $free): string
{
    $g = $y['gang'];
    $may = $free && gang_can($y['powers'], 'jobs');
    $n = count($y['members']);
    [$least, $most, $usual] = MCC_SYN_CUT;
    $cuts = '';
    foreach (range($least, $most, 10) as $c) {
        $cuts .= "<option value='{$c}'" . ($c === $usual ? ' selected' : '') . ">Vault {$c}%, crew " . (100 - $c) . '%</option>';
    }
    $o = "<p class='lede'>Pick a plan, find a crew, get ready for it, and then live with one night of decisions. " . ($may ? '' : 'The president, or whoever runs operations, picks one.') . "</p><ul class='syn-plans'>";
    $later = '';
    $active = min(MCC_SYN_HOUSE_MOST, max(1, count(array_filter($y['members'], fn (array $m): bool => (int)$m['laston'] > time() - 3 * 86400))));
    foreach (syn_plans() as $key => $p) {
        $needs = max($p['needs'], syn_least($p));
        $places = count($p['crew']);
        if ($y['level'][0] < $p['level']) {
            $later .= '<li><b>' . e($p['name']) . "</b> <small>gang level {$p['level']}, {$places} places</small></li>";
            continue;
        }
        $house = (isset($p['money']) ? money_formatter($p['money'][0]) . ' to ' . money_formatter($p['money'][1]) : 'up to ' . money_formatter((int)round(MCC_SYN_HOUSE * $active * $p['hours'] / 24 * $p['mult'], -2))) . ', and its part of the pot';
        $roles = implode('', array_map(fn (string $r): string => '<li>' . MCC_SYN_ROLES[$r][0] . '</li>', $p['crew']));
        $why = $n < $needs ? "It takes at least {$needs} of you." : ((int)$g['gangMONEY'] < syn_cost($p) ? 'The vault cannot pay for it yet.' : '');
        $o .= "<li id='plan-{$key}'><figure>" . syn_scene($p['art'], $p['beats'][0][1], $places, $p['name']) . '</figure><div><h4>' . e($p['name']) . '</h4><p>' . e($p['about']) . "</p><ul class='syn-roles'>{$roles}</ul></div><div><dl class='syn-facts'><div><dt>Getting ready</dt><dd>" . yg_plural($p['hours'], 'hour', 'hours') . '</dd></div><div><dt>To begin with</dt><dd>' . money_formatter(syn_cost($p))
            . "</dd></div><div><dt>For the vault</dt><dd>{$house}</dd></div><div><dt>Asks for</dt><dd>about " . number_format($p['par']) . ' in a stat</dd></div></dl>'
            . ($may ? ($why === '' ? yg_form('crimes', "<label class='yg-hide' for='cut-{$key}'>How the pot is split</label><select id='cut-{$key}' name='cut'>{$cuts}</select><button>Put it on the table<span class='vh'>: " . e($p['name']) . '</span></button>', ['plan' => $key], 'yg-row') : "<p class='quiet'>{$why}</p>") : '') . '</div></li>';
    }
    return $o . '</ul>' . ($later !== '' ? "<h4>When the gang has grown</h4><ul class='syn-later'>{$later}</ul>" : '');
}

/** The crew coming together, or getting ready. */
function yg_op_table(array $y, array $op, array $plan): string
{
    global $userid;
    $crew = syn_crew($op, $plan);
    $strands = syn_strands($op, $plan, $crew);
    $runs = gang_can($y['powers'], 'jobs');
    $forming = $op['state'] === 'crew';
    $mine = array_values(array_filter($crew, fn (array $c): bool => $c['userid'] === $userid))[0] ?? null;
    $pot = syn_pot($plan, $crew);
    $places = count($plan['crew']);
    $each = intdiv($pot * (100 - (int)$op['cut']), 100 * $places);
    $o = "<section class='syn-now'><figure>" . syn_table($plan, $strands, count($crew), (int)$op['id']) . '</figure><h3>' . e($op['name']) . '</h3><p>' . e($plan['about']) . "</p><dl class='facts'><div><dt>" . ($forming ? 'Places close in' : 'It happens in') . '</dt><dd>' . gang_clock((int)$op['at']) . '</dd></div>
<div><dt>Each place</dt><dd>' . round((100 - (int)$op['cut']) / $places, 1) . "<small>%</small></dd></div><div><dt>The vault</dt><dd>{$op['cut']}<small>%</small></dd></div>" . ($pot > 0 ? '<div><dt>Worth to each of you</dt><dd>' . money_formatter($each) . '</dd></div>' : '') . "</dl><p class='quiet'>If it all goes well and nobody is bold. A share is for those who turned up: no turn and no vote, no share. Whatever a hired hand would have had goes to the vault.</p></section>";
    if (!$forming) {
        $wait = $mine === null ? 0 : $mine['last'] + MCC_SYN_TURN_WAIT;
        $o .= "<h4>Getting ready</h4><ul class='syn-prep'>";
        foreach (MCC_SYN_PREP as $key => [$name, $about, $do]) {
            $good = $mine !== null && MCC_SYN_ROLES[$mine['role']][4] === $key;
            $points = syn_strand_points($strands[$key]);
            $o .= "<li><h5>{$name}</h5><p>{$about}.</p>" . yg_bar($strands[$key], 100, "{$name}: {$strands[$key]} percent done") . "<p class='quiet'>{$strands[$key]}% done, " . yg_signed($points) . ' on the night</p>'
                . ($mine === null || $strands[$key] >= 100 ? '' : yg_form('op_turn', "<button" . ($wait > time() ? ' disabled' : ($good ? '' : " class='ghost'")) . ">{$do}</button>" . ($good ? '<small>Counts double for you</small>' : ''), ['strand' => $key])) . '</li>';
        }
        $o .= '</ul>' . ($mine === null ? '' : "<p class='quiet'>" . ($wait > time() ? 'You can go again in ' . gang_clock($wait) . '.' : 'A turn takes ' . MCC_SYN_TURN_ENERGY . ' energy, and then six hours of keeping your head down.') . '</p>');
    }
    $o .= '<h4>The crew</h4>' . yg_op_crew($y, $op, $plan, $crew, $mine);
    if ($forming) {
        $n = count(syn_members($crew));
        $least = syn_least($plan);
        $open = $places - count($crew);
        $o .= "<p>It begins when every place is taken. " . ($n >= $least ? 'There are enough of you already: the rest can be hired.' : 'At least ' . $least . ' have to be your own people.') . '</p>';
        if ($runs) {
            $o .= "<div class='yg-row'>" . ($n >= $least && $open > 0 ? yg_form('op_go', '<button>Hire ' . yg_plural($open, 'hand', 'hands') . ' for ' . money_formatter(syn_hire_cost($plan, $crew)) . ' and begin</button>') : '') . "<details class='yg-give'><summary>Call it off</summary><p>The " . money_formatter((int)$op['cost']) . ' goes back in the vault.</p>' . yg_form('op_off', "<button class='danger'>Call it off</button>") . '</details></div>';
        }
    } elseif ($runs) {
        $o .= "<details class='yg-give'><summary>Call it off</summary><p>Half of what it cost has been spent. " . money_formatter(intdiv((int)$op['cost'], 2)) . ' goes back in the vault.</p>' . yg_form('op_off', "<button class='danger'>Call it off</button>") . '</details>';
    }
    return $o;
}

/** Every place: who has it, and how they fit; and to somebody who is not in it, how they would. */
function yg_op_crew(array $y, array $op, array $plan, array $crew, ?array $mine): string
{
    global $userid;
    $forming = $op['state'] === 'crew';
    $fits = $forming && $mine === null ? syn_fits([$userid], $plan['par'])[$userid] ?? [] : [];
    $runs = gang_can($y['powers'], 'jobs');
    $o = "<ul class='yg-people syn-crew'>";
    foreach ($plan['crew'] as $seat => $role) {
        [$name, , , $does, , $stat] = MCC_SYN_ROLES[$role];
        $c = $crew[$seat] ?? null;
        $act = '';
        if ($c === null) {
            $pic = "<span class='syn-empty'>" . ui_icon('user', 26) . '</span>';
            $line = $does . ' Lives on ' . $stat . '.' . (isset($fits[$role]) ? ' <b>You: ' . syn_fit_word($fits[$role]) . ', ' . yg_signed($fits[$role]) . '.</b>' : '');
            $act = $forming && $mine === null ? yg_form('op_join', "<button class='" . (($fits[$role] ?? 0) === max($fits ?: [0]) ? '' : 'ghost') . "'>Take it<span class='vh'>: {$name}</span></button>", ['seat' => $seat]) : '';
        } else {
            $pic = $c['userid'] > 0 ? art_face_img($c['userid'], 48) : "<span class='syn-empty hired'>" . ui_icon('user', 26) . '</span>';
            $done = $forming ? '' : ($c['userid'] > 0 ? ($c['turns'] === 0 ? ' No turns yet.' : ' ' . yg_plural($c['turns'], 'turn', 'turns') . ', the last ' . yg_when($c['last']) . '.') : '');
            $line = ($c['userid'] > 0 ? gang_player_link($c['userid'], $c['who']) . ', ' . syn_fit_word($c['fit']) . ', ' . yg_signed($c['fit']) . '.' : e($c['who']) . ($c['weak'] ? ', who was all that could be found, ' . yg_signed($c['fit']) . '.' : ', hired. Neither helps nor hurts.')) . $done;
            $idle = !$forming && $c['userid'] > 0 && max($c['last'], $c['since'], (int)$op['began']) + syn_idle($plan) <= time();
            if ($c['userid'] === $userid && $forming) {
                $act = yg_form('op_out', "<button class='ghost'>Step out</button>");
            } elseif ($runs && $c['userid'] > 0 && $c['userid'] !== $userid && ($forming || $idle)) {
                $act = "<details class='yg-give'><summary>" . ($forming ? 'Give the place away' : 'Replace them') . '</summary>' . yg_form('op_drop', "<button class='danger'>" . ($forming ? 'Open it up again' : 'Hire somebody instead') . '</button>', ['seat' => $seat]) . '</details>';
            }
        }
        $o .= "<li>{$pic}<div class='yg-who'><b>{$name}</b><small>{$line}</small></div>{$act}</li>";
    }
    return $o . '</ul>';
}

/** One moment of the night, and the vote on it. */
function yg_op_night(array $y, array $op, array $plan): string
{
    global $db, $userid;
    $crew = syn_crew($op, $plan);
    $strands = syn_strands($op, $plan, $crew);
    $beat = (int)$op['beat'];
    [$title, $shot, $strand, $roles, $sees, $ways] = $plan['beats'][$beat];
    $votes = array_map('intval', array_column($db->all('SELECT `userid`, `way` FROM `v4_op_votes` WHERE `op` = ? AND `beat` = ?', [(int)$op['id'], $beat]), 'way', 'userid'));
    $mine = in_array($userid, syn_members($crew), true);
    $log = json_decode((string)$op['log'], true) ?: [];
    $o = "<section class='syn-now syn-night'>";
    foreach ($log as $i => $l) {
        $o .= yg_op_moment($plan, $i, $l);
    }
    $o .= '<figure>' . syn_scene($plan['art'], $shot, count($crew), "{$title}. {$sees}") . "</figure><p class='syn-step'>" . e($op['name']) . ', ' . ['first', 'second', 'last'][$beat] . ' of three</p><h3>' . e($title) . '</h3><p class="lede">' . e($sees) . '</p>';
    $names = implode(' and the ', array_map(fn (string $r): string => lcfirst(MCC_SYN_ROLES[$r][0]), $roles));
    $o .= "<p class='quiet'>This one is carried by the {$names}, and by the " . lcfirst(MCC_SYN_PREP[$strand][0]) . " ({$strands[$strand]}% ready)." . ((int)$op['trouble'] > 0 ? ' What has gone wrong already makes everything harder.' : '') . '</p>';
    $list = '';
    foreach ($ways as $w => $name) {
        $chance = syn_chance($op, $plan, $crew, $strands, $beat, $w);
        $on = $mine && ($votes[$userid] ?? -1) === $w;
        $pay = MCC_SYN_WAYS[$w][2] - 100;
        $in = '<b>' . e($name) . '</b><small>' . MCC_SYN_WAYS[$w][0] . ($pay === 0 ? '' : ', ' . abs($pay) . '% ' . ($pay > 0 ? 'more' : 'less') . ' in the pot') . "</small><em>{$chance}%</em>";
        $list .= '<li>' . ($mine ? yg_form('op_vote', "<button class='syn-way" . ($on ? ' on' : '') . "' aria-pressed='" . ($on ? 'true' : 'false') . "'>{$in}</button>", ['beat' => $beat, 'way' => $w]) : "<span class='syn-way'>{$in}</span>") . '</li>';
    }
    $o .= "<ul class='syn-ways'>{$list}</ul><p>" . ($mine ? (isset($votes[$userid]) ? 'You have spoken. You can change your mind until the others have.' : 'What do you say?') : 'It is for the crew to say.') . ' It is settled in ' . gang_clock((int)$op['at']) . ', or as soon as everybody has spoken. The planner settles a tie.</p>';
    $o .= "<ul class='syn-votes' aria-label='Who has spoken'>";
    foreach ($crew as $c) {
        if ($c['userid'] > 0) {
            $said = isset($votes[$c['userid']]);
            $o .= "<li class='" . ($said ? 'said' : '') . "'>" . art_face_img($c['userid'], 40) . '<span>' . e($c['who']) . '<small>' . ($said ? 'has spoken' : 'has not') . '</small></span></li>';
        }
    }
    return $o . '</ul></section>';
}

/** A moment that is over: what was chosen and how it went. */
function yg_op_moment(array $plan, int $i, array $l, bool $drawn = false, int $crew = 1): string
{
    [$title, $shot, , , $sees, $ways, $ok, $bad, $near] = $plan['beats'][$i];
    $word = ['ok' => ['good', 'Went well'], 'near' => ['', 'Close'], 'bad' => ['bad', 'Went wrong']][$l['went']];
    $votes = array_sum($l['votes']);
    $split = count(array_keys($l['votes'], max($l['votes']))) > 1;
    return ($drawn ? '<figure>' . syn_scene($plan['art'], $shot, $crew, "{$title}. {$sees}") . '</figure>' : '') . "<div class='syn-was'><b>" . e($title) . "</b> <span class='tag {$word[0]}'>{$word[1]}</span><p>" . e($ways[$l['way']]) . ', at ' . (int)$l['chance'] . '%' . ($votes === 0 ? '. Nobody spoke, so they were careful' : ($votes > 1 ? ($split ? '. The vote was split' : ". {$l['votes'][$l['way']]} of {$votes} wanted it so") : '')) . '. ' . e(['ok' => $ok, 'near' => $near, 'bad' => $bad][$l['went']]) . '</p></div>';
}

/** An operation that is over, from the first moment to who got what. */
function yg_op_report(array $op): string
{
    $plan = syn_plan($op['plan']);
    $log = json_decode((string)$op['log'], true) ?: [];
    $did = $log['did'] ?? null;
    $o = "<section class='syn-now syn-over'><p class='syn-step'>" . yg_when((int)$op['ended']) . '</p><h3>' . e($op['name']) . ': ' . lcfirst(MCC_SYN_ENDS[$op['state']][0] ?? 'over') . '</h3>';
    if ($did === null) {
        return $o . '<p>It never got as far as a night.</p></section>';
    }
    $words = $plan === null ? '' : ($op['state'] === 'bust' ? $plan['fails'] ?? '' : $plan['works'] ?? '');
    $o .= ($words !== '' ? '<p class="lede">' . e($words) . '</p>' : '') . "<dl class='facts'><div><dt>The crew&#039;s pot</dt><dd>" . money_formatter((int)$did['pot']) . '</dd></div><div><dt>Into the vault</dt><dd>' . money_formatter((int)$did['vault']) . '</dd></div><div><dt>Respect</dt><dd>' . yg_signed((int)$did['respect']) . '</dd></div><div><dt>Gang points</dt><dd>' . yg_signed((int)$did['xp']) . '</dd></div></dl>'
        . ($did['thing'] !== '' ? '<p>Something else came home with them: ' . e($did['thing']) . '.</p>' : '');
    foreach ($plan === null ? [] : $log['beats'] as $i => $l) {
        $o .= yg_op_moment($plan, $i, $l, true, count($did['crew']));
    }
    $o .= "<h4>Who was in it</h4><ul class='yg-people syn-crew'>";
    foreach ($did['crew'] as $c) {
        $uid = (int)$c['userid'];
        $o .= '<li>' . ($uid > 0 ? art_face_img($uid, 48) : "<span class='syn-empty hired'>" . ui_icon('user', 26) . '</span>') . "<div class='yg-who'><b>" . ($uid > 0 ? gang_player_link($uid, $c['who']) : e($c['who'])) . '</b><small>' . (MCC_SYN_ROLES[$c['role']][0] ?? '') . ', ' . yg_signed((int)$c['fit']) . '. ' . ($uid > 0 ? yg_plural((int)$c['turns'], 'turn', 'turns') . ', ' . yg_plural((int)$c['votes'], 'vote', 'votes') . '.' . ($c['jail'] > 0 ? " Caught: {$c['jail']} minutes in jail." : '') : 'Hired.') . '</small></div><span class="syn-pay">'
            . ($uid > 0 ? money_formatter((int)$c['pay']) . '<small>+' . number_format((int)$c['exp']) . ' EXP</small>' : '') . '</span></li>';
    }
    return $o . '</ul></section>';
}

function yg_op_past(int $gang): string
{
    global $db;
    $rows = [];
    foreach ($db->all("SELECT `id`, `name`, `state`, `ended`, `log` FROM `v4_gang_ops` WHERE `gang` = ? AND `live` IS NULL AND `state` <> 'off' ORDER BY `id` DESC LIMIT 12", [$gang]) as $p) {
        $made = (int)(json_decode((string)$p['log'], true)['did']['vault'] ?? 0);
        $tone = ['clean' => 'good', 'bust' => 'bad'][$p['state']] ?? '';
        $rows[] = [(int)$p['ended'], "<a href='yourgang.php?action=crimes&amp;op={$p['id']}'>" . e($p['name']) . "</a> <span class='tag {$tone}'>" . (MCC_SYN_ENDS[$p['state']][0] ?? 'Over') . '</span>' . ($made > 0 ? ' ' . money_formatter($made) . ' for the vault' : '')];
    }
    foreach (gang_past_jobs($gang) as $p) {                 // the old jobs keep their place in the history
        $won = $p['oclRESULT'] === 'success';
        $rows[] = [(int)$p['ocTIME'], "<a href='oclog.php?ID={$p['oclID']}'>" . e(gang_plain($p['ocCRIMEN'])) . "</a> <span class='tag " . ($won ? 'good' : 'bad') . "'>" . ($won ? 'Made ' . money_formatter((int)$p['oclMONEY']) : 'Fell apart') . '</span>'];
    }
    if (!$rows) {
        return '';
    }
    usort($rows, fn (array $a, array $b): int => $b[0] <=> $a[0]);
    return "<h4>Done before</h4><ul class='yg-log'>" . implode('', array_map(fn (array $r): string => "<li><span>{$r[1]}</span><small>" . yg_when($r[0]) . '</small></li>', array_slice($rows, 0, 12))) . '</ul>';
}

/** A line about what is on, for the front room. */
function yg_op_line(array $g): string
{
    if ((int)$g['gangCRIME'] > 0 && $g['ocNAME'] !== null) {
        return yg_planning($g);
    }
    global $db;
    $op = $db->row('SELECT `o`.`name`, `o`.`state`, `o`.`at`, (SELECT COUNT(*) FROM `v4_op_crew` AS `c` WHERE `c`.`op` = `o`.`id`) AS `n` FROM `v4_gang_ops` AS `o` WHERE `o`.`gang` = ? AND `o`.`live` = 1', [(int)$g['gangID']]);
    if ($op === null) {
        return "<p class='quiet'>Nothing planned. <a href='yourgang.php?action=crimes'>Look at the plans</a></p>";
    }
    return "<p><a href='yourgang.php?action=crimes'>" . e($op['name']) . '</a><br />' . ['crew' => yg_plural((int)$op['n'], 'place', 'places') . ' taken. They close in ', 'prep' => 'Getting ready. It happens in ', 'night' => 'Happening now. The crew decides in '][$op['state']] . gang_clock((int)$op['at']) . '</p>';
}

/* ---- loans ---- */

function yg_debt_terms(int $days, int $rate, int $late): string
{
    return yg_plural($days, 'day', 'days') . ' to pay it back, ' . ($rate > 0 ? "{$rate}% for the use of it, once" : 'and nothing for the use of it') . ($late > 0 ? ", and {$late}% if you are late, once" : '');
}

/** What somebody owes, or has asked for, and how to pay. Also shown to somebody who has left the gang they owe. */
function yg_debt_mine(array $d, int $gang): string
{
    $name = $d['gangNAME'] === null ? 'a gang that is no more' : gang_link($d);
    if ($d['state'] === 'asked') {
        return "<section class='syn-debt'><h4>You have asked for " . money_formatter((int)$d['sum']) . '</h4><p>Nobody has answered yet. Asked ' . yg_when((int)$d['asked']) . '.</p>' . yg_form('loan_unask', "<button class='ghost'>Take it back</button>") . '</section>';
    }
    $left = debt_left($d);
    $all = $left + (int)$d['paid'];
    $late = (int)$d['due'] < time();
    $cut = debt_cut($d);
    return "<section class='syn-debt" . ($late ? ' late' : '') . "'><h4>You owe " . ($gang === (int)$d['gang'] ? 'the gang' : $name) . '</h4><p class="yg-big">' . money_formatter($left) . '</p>' . yg_bar((int)$d['paid'], $all, money_formatter((int)$d['paid']) . ' of ' . money_formatter($all) . ' paid back')
        . '<p>' . money_formatter((int)$d['sum']) . ' borrowed' . ((int)$d['fee'] > 0 ? ', ' . money_formatter((int)$d['fee']) . ' for the use of it' : '') . ((int)$d['late'] > 0 ? ', ' . money_formatter((int)$d['late']) . ' for being late' : '') . '. ' . ($late ? '<b>It was due ' . date('l j F', (int)$d['due']) . '.</b> It will not grow any more.' : 'Due ' . date('l j F, H:i', (int)$d['due']) . '.')
        . ($cut > 0 ? " {$cut}% of what you make at work goes towards it by itself." : '') . '</p>' . yg_form('repay', "<label class='yg-hide' for='repay-n'>How much</label><input type='text' inputmode='numeric' id='repay-n' name='sum' value='{$left}' autocomplete='off' /><button>Pay it back</button>", [], 'yg-row') . '</section>';
}

function yg_loans(array $y): void
{
    global $db, $userid;
    $gid = (int)$y['gang']['gangID'];
    $t = lending_terms($gid);
    $book = debt_book($gid);
    $asked = array_filter($book['live'], fn (array $d): bool => $d['state'] === 'asked');
    $owed = array_filter($book['live'], fn (array $d): bool => $d['state'] === 'owed');
    $lends = gang_can($y['powers'], 'lend');
    $out = array_sum(array_map(fn (array $d): int => max(0, (int)$d['sum'] - (int)$d['paid']), $owed));
    echo yg_vault_nav('loans', $lends ? count($asked) : 0);
    $mine = array_values(array_filter($book['live'], fn (array $d): bool => (int)$d['userid'] === $userid))[0] ?? debt_of($userid);
    if ($mine !== null) {
        echo yg_debt_mine($mine + ['gangNAME' => $y['gang']['gangNAME'], 'gangID' => $gid], $gid);
    }
    echo '<div class="yg-vault">';
    if ($t['open'] === 1) {
        echo '<section><h4>Borrow from the vault</h4><p>Up to ' . money_formatter($t['each']) . '. ' . ucfirst(yg_debt_terms($t['days'], $t['rate'], $t['late'])) . '. What you owe never grows beyond that.</p>';
        if ($mine === null) {
            $cuts = '';
            foreach ([0, 10, 20, 30, 50] as $c) {
                $cuts .= "<option value='{$c}'" . ($c === 10 ? ' selected' : '') . '>' . ($c === 0 ? 'Nothing, I will pay by hand' : "{$c}% of what I make at work") . '</option>';
            }
            echo yg_form('loan_ask', "<label for='ask-n'>How much</label><input type='text' inputmode='numeric' id='ask-n' name='sum' placeholder='0' autocomplete='off' required /><label for='ask-cut'>Set aside</label><select id='ask-cut' name='cut'>{$cuts}</select><label for='ask-why'>What for</label><input type='text' id='ask-why' name='why' maxlength='150' placeholder='You need not say' /><button>Ask for it</button>", [], 'yg-fields')
                . "<p class='quiet'>If you are late, or leave the gang, at least " . MCC_DEBT_LATE_CUT . '% of what you make goes towards it until it is settled, and never more than you have on you. After ' . MCC_DEBT_OVER . ' days it is written off.</p>';
        }
        echo '</section>';
    } else {
        echo "<section><h4>Borrow from the vault</h4><p>The gang does not lend money. " . ($y['role'] === 'president' ? 'That is up to you.' : 'The president decides that.') . '</p></section>';
    }
    if ($y['role'] === 'president') {
        $n = fn (string $id, string $label, int $v, int $max): string => "<label for='t-{$id}'>{$label}</label><input type='number' inputmode='numeric' id='t-{$id}' name='{$id}' value='{$v}' min='0' max='{$max}' />";
        echo "<section><h4>The terms</h4><details class='yg-rank' id='terms'><summary><b>" . ($t['open'] === 1 ? 'The gang lends' : 'The gang does not lend') . '</b> <small>' . ($t['open'] === 1 ? money_formatter($t['total']) . ' at most in all, ' . $t['wait'] . ' days here first' : 'change that here') . '</small></summary>'
            . yg_form('loan_terms', "<label class='yg-tick syn-wide'><input type='checkbox' name='open' value='1'" . ($t['open'] === 1 ? ' checked' : '') . " /><span>Lend to members</span></label><label for='t-each'>Most for one</label><input type='text' inputmode='numeric' id='t-each' name='each' value='" . ($t['each'] ?: '') . "' placeholder='0' autocomplete='off' />
<label for='t-total'>Most in all</label><input type='text' inputmode='numeric' id='t-total' name='total' value='" . ($t['total'] ?: '') . "' placeholder='0' autocomplete='off' />" . $n('days', 'Days to pay', $t['days'], MCC_DEBT_DAYS[1]) . $n('rate', 'Interest, % once', $t['rate'], MCC_DEBT_RATE) . $n('late', 'Late, % once', $t['late'], MCC_DEBT_LATE) . $n('wait', 'Days here first', $t['wait'], 30) . '<button>Set the terms</button>', [], 'yg-fields') . "</details><p class='quiet'>Loans already given keep the terms they were given on. Give a rank the power to lend in the <a href='yourgang.php?action=staff'>back room</a>.</p></section>";
    }
    echo '</div>';
    if ($lends || $asked) {
        echo '<h4>Asking</h4>';
        $rows = '';
        foreach ($asked as $d) {
            $id = (int)$d['id'];
            $own = (int)$d['userid'] === $userid;
            $rows .= '<li>' . art_face_img((int)$d['userid'], 48) . "<div class='yg-who'><b>" . gang_player_link((int)$d['userid'], (string)$d['username']) . ' asks for ' . money_formatter((int)$d['sum']) . '</b><small>' . yg_when((int)$d['asked']) . ". {$d['days']} days, " . money_formatter((int)$d['sum'] + (int)$d['fee']) . ' to come back' . ((int)$d['cut'] > 0 ? ", {$d['cut']}% of earnings set aside" : ', by hand') . '.</small>' . ($d['why'] !== '' ? '<blockquote>' . e($d['why']) . '</blockquote>' : '') . '</div>'
                . ($lends && (!$own || $y['role'] === 'president') ? yg_form('loan_answer', "<button name='what' value='yes'>Lend it</button><button class='ghost' name='what' value='no'>No</button>", ['loan' => $id], 'yg-row') : '') . '</li>';
        }
        echo $rows !== '' ? "<ul class='yg-people yg-asking'>{$rows}</ul>" : "<p class='quiet'>Nobody is asking for anything.</p>";
    }
    if ($owed) {
        echo '<h4>Out on loan</h4><p>' . money_formatter($out) . ($t['open'] === 1 ? ' of the ' . money_formatter($t['total']) . ' the gang is willing to lend.' : ' still to come back.') . "</p><ul class='yg-people syn-owed'>";
        foreach ($owed as $d) {
            $left = debt_left($d);
            $late = (int)$d['due'] < time();
            echo '<li>' . art_face_img((int)$d['userid'], 48) . "<div class='yg-who'><b>" . gang_player_link((int)$d['userid'], (string)($d['username'] ?? 'Somebody who is gone')) . '</b>' . ($late ? " <span class='tag bad'>Late</span>" : '') . ((int)$d['gone'] > 0 ? " <span class='tag'>Left the gang</span>" : '') . '<small>' . money_formatter($left) . ' left of ' . money_formatter($left + (int)$d['paid']) . ', due ' . date('j M', (int)$d['due']) . ((string)$d['lender_name'] !== '' ? '. Lent by ' . e($d['lender_name']) : '') . '</small>'
                . yg_bar((int)$d['paid'], $left + (int)$d['paid'], 'Paid back so far') . '</div>' . ($lends && ((int)$d['userid'] !== $userid || $y['role'] === 'president') ? "<details class='yg-give'><summary>Strike it off</summary>" . yg_form('loan_strike', "<button class='danger'>Forgive " . money_formatter($left) . '</button>', ['loan' => (int)$d['id']]) . '</details>' : '') . '</li>';
        }
        echo '</ul>';
    }
    if ($book['past']) {
        echo "<h4>Settled</h4><ul class='yg-log'>";
        foreach ($book['past'] as $d) {
            [$word, $tone] = ['paid' => ['Paid back', 'good'], 'struck' => ['Struck off', ''], 'lost' => ['Never paid', 'bad']][$d['state']];
            echo '<li><span>' . gang_player_link((int)$d['userid'], (string)($d['username'] ?? 'Somebody who is gone')) . ', ' . money_formatter((int)$d['sum']) . " <span class='tag {$tone}'>{$word}</span>" . ($d['state'] === 'paid' ? '' : ' ' . money_formatter((int)$d['paid']) . ' came back') . '</span><small>' . yg_when((int)$d['ended']) . '</small></li>';
        }
        echo '</ul>';
    }
}

/* ---- the book ---- */

function yg_vault_book(array $y): void
{
    $gid = (int)$y['gang']['gangID'];
    echo yg_vault_nav('book');
    $shares = vault_shares($gid);
    if ($shares) {
        $most = max(1, max(array_map(fn (array $s): int => max($s['in'], $s['pay']), $shares)));
        echo "<h4>Thirty days, by member</h4><ul class='syn-shares'>";
        foreach (array_slice($shares, 0, 20, true) as $id => $s) {
            echo '<li>' . art_face_img($id, 40) . '<b>' . gang_player_link($id, (string)$s['name']) . "</b><span class='syn-pair' role='img' aria-label='Put in " . money_formatter($s['in']) . ', was given ' . money_formatter($s['pay']) . "'><i style='--v:" . (int)round(100 * $s['in'] / $most) . "%'></i><i class='out' style='--v:" . (int)round(100 * $s['pay'] / $most) . "%'></i></span><small>"
                . money_formatter($s['in']) . ' in, ' . money_formatter($s['pay']) . ' out' . ($s['loan'] > 0 ? ', ' . money_formatter($s['loan']) . ' borrowed' : '') . ($s['back'] > 0 ? ', ' . money_formatter($s['back']) . ' paid back' : '') . '</small></li>';
        }
        echo "</ul><p class='quiet'>Money put in, and money the gang gave them. When everybody is paid the same at once it is not counted here.</p>";
    }
    $way = in_choice('way', ['in', 'out'], '', $_GET);
    $page = max(1, min(200, in_int('p', 1, $_GET)));
    $lines = vault_book($gid, $way, 41, ($page - 1) * 40);
    echo "<h4>Every movement</h4><p class='yg-switch'>";
    foreach (['' => 'Both', 'in' => 'In', 'out' => 'Out'] as $k => $word) {
        echo "<a href='yourgang.php?action=book" . ($k === '' ? '' : "&amp;way={$k}") . "'" . ($k === $way ? " aria-current='page'" : '') . ">{$word}</a>";
    }
    echo '</p>';
    if (!$lines) {
        echo "<p class='quiet'>Nothing has gone in or out since the book was opened.</p>";
        return;
    }
    echo "<ul class='yg-log syn-book'>";
    foreach (array_slice($lines, 0, 40) as $l) {
        $who = (int)$l['userid'] > 0 ? gang_player_link((int)$l['userid'], (string)($l['username'] ?? 'Somebody who is gone')) : '';
        $to = (int)$l['other'] > 0 && $l['other'] !== $l['userid'] ? gang_player_link((int)$l['other'], (string)($l['other_name'] ?? 'somebody who is gone')) : '';
        $what = match ($l['kind']) {
            'in' => "{$who} put in",
            'pay' => $to !== '' ? "{$who} paid {$to}" : "{$who} paid " . ((int)$l['other'] > 0 ? 'themselves' : 'everybody'),
            'loan' => $to !== '' ? "{$who} lent {$to}" : "{$who} borrowed",
            'back' => "{$who} paid back",
            'build' => 'The builders' . ($who !== '' ? ", {$who}" : ''),
            'room' => "{$who} bought more places",
            'op' => 'An operation' . ($who !== '' ? ", {$who}" : ''),
            'hire' => 'Hired hands',
            'take' => 'The take from an operation',
            'prize' => 'The prize from a contest',
            default => ucfirst(e(MCC_VAULT_KINDS[$l['kind']] ?? 'something else')),
        };
        [$m, $c] = [(int)$l['money'], (int)$l['crystals']];
        echo "<li><span>{$what} <small>" . yg_when((int)$l['at']) . "</small></span><b class='" . ($m < 0 || $c < 0 ? 'out' : 'in') . "'>" . ($m < 0 || $c < 0 ? '&minus;' : '+') . gang_sum(abs($m), abs($c)) . '</b></li>';
    }
    echo '</ul><p class="yg-row">' . ($page > 1 ? "<a class='btn ghost' href='yourgang.php?action=book&amp;way={$way}&amp;p=" . ($page - 1) . "'>Newer</a>" : '') . (count($lines) > 40 ? "<a class='btn ghost' href='yourgang.php?action=book&amp;way={$way}&amp;p=" . ($page + 1) . "'>Older</a>" : '') . '</p>';
}
