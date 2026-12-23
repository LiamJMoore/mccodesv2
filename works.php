<?php
declare(strict_types=1);
/**
 * LMCodes: great works. The plots of a city drawn side by side, and for each of them what stands there, what it needs and
 * whose names are on it. The rules are in engine/mods/Works.php, the drawings in engine/WorksArt.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
require_once('engine/WorksArt.php');
page_needs_freedom();
$cities = $db->all('SELECT `cityid`, `cityname`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`');
$names = array_column($cities, 'cityname', 'cityid');
$here = (int)$ir['location'];
$city = in_int('city', $here, $_GET);
$city = isset($names[$city]) ? $city : $here;
$level = (int)$ir['level'];
$now = time();
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['found', 'give', 'shift', 'bring', 'pay', 'word', 'keep', 'fund'], '', $_POST);
    $id = in_int('work', 0, $_POST);
    if (!verify_csrf_code('works', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'found') {
        $kind = in_str('kind', 12, '', $_POST);
        $put = 0;
        $why = works_found($userid, $kind, in_str('as', 8, '', $_POST), in_str('builder', 8, '', $_POST), null, $put);
        $said = $why === null ? play_outcome('win', 'The ground is broken', 'Somebody hands you a silver spade. It is taken back straight after the photograph.', ['money' => -$put]) : play_outcome('info', 'Not started', $why);
    } elseif ($do === 'give') {
        $took = 0;
        $why = works_give($userid, $id, str_starts_with(in_str('amount', 20, '', $_POST), '-') ? 0 : in_int('amount', 0, $_POST), $took);     // in_int() would read -500 as 500
        $said = $why === null ? play_outcome('win', 'In the book', 'The clerk writes your name, blots it, and turns the book round for you to see.', ['money' => -$took]) : play_outcome('info', 'Nothing was taken', $why);
    } elseif ($do === 'shift') {
        $why = works_shift($userid, $id, in_int('done', 0, $_POST));
        $said = $why === null ? play_outcome('win', 'A shift done', works_thanks()) : play_outcome('info', 'No shift', $why);
    } elseif ($do === 'bring') {
        [$item, $have] = array_map('intval', explode(':', in_str('what', 24, '', $_POST)) + [1 => '0']);
        $worth = 0;
        $why = works_bring($userid, $id, $item, str_starts_with(in_str('qty', 12, '', $_POST), '-') ? 0 : in_int('qty', 0, $_POST), $have, $worth);
        $said = $why === null ? play_outcome('win', 'Signed for', 'The yard man counts it, sniffs it, and writes it down as worth ' . money_formatter($worth) . '.') : play_outcome('info', 'Nothing was taken', $why);
    } elseif ($do === 'pay' || $do === 'word') {
        $why = works_settle($userid, $id, $do);
        $said = $why === null ? play_outcome('win', 'Dealt with', $do === 'pay' ? 'It costs what it costs. The men are back at work before the ink is dry.' : 'You do not raise your voice. Somebody notices the car, though, and somebody writes it down.') : play_outcome('info', 'Still a problem', $why);
    } else {
        $why = works_keep($userid, $id, $do === 'fund', in_int('kept', 0, $_POST));
        $said = $why === null ? play_outcome('win', 'Paid', 'Lamps, brass polish, and somebody to shout at pigeons.') : play_outcome('info', 'Not paid', $why);
    }
    player_refresh();
} elseif ((int)($set['engine_works_due'] ?? 0) > 0 && (int)$set['engine_works_due'] <= $now) {
    works_tick();
}
$works = works_of_city($city);
$token = request_csrf_code('works');
$local = $city === $here;
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form("works.php?city={$city}", 'works', $inner, $hidden, $class, $token);
$does = fn (string $kind): string => hall_effects_html(MCC_WORKS[$kind]['does']);

// ---- the picture
$phase = art_phase();
[$tone, $sky] = [MCC_WORKS_TONE[$phase], MCC_ART_SKY[$phase]];
$at = ['corner' => 368, 'hill' => 210, 'avenue' => 530, 'square' => 800, 'water' => 1210];
uksort($at, fn (string $a, string $b): int => ($a === 'corner') <=> ($b === 'corner'));       // the smallest stands in front
$pic = "<svg class='front' viewBox='0 0 1610 330' role='group' aria-label='The great works of " . e($names[$city]) . "'><path d='M0 0H1610V330H0z' fill='{$sky[4]}'/><path d='M0 280Q210 236 400 276T900 284L930 330H0z' fill='#26262B'/><path d='M900 292H1610V330H900z' fill='#1E3440'/><path d='M960 306h60M1120 316h90M1300 304h70M1420 318h60' stroke='#3E5C69' stroke-width='2'/>";
foreach ($at as $site => $x) {
    $w = $works[$site] ?? null;
    $y = $site === 'corner' ? 296 : ($site === 'hill' ? 262 : ($site === 'water' ? 294 : 284));
    $far = $w === null ? -1 : ($w['state'] === 'open' ? 4 : (int)$w['stage'] - ($w['state'] === 'raising' ? 1 : 0));
    $label = $w === null ? MCC_WORKS_SITES[$site] . ', an empty plot' : 'The ' . $w['name'];
    $pic .= "<a href='#{$site}' aria-label='" . e($label) . "'><g transform='translate({$x} {$y})'>" . ($w === null && $site === 'corner' ? "<path d='M-3 -34H3V0H-3zM-24 -56H24V-34H-24z' fill='#8A6A3C'/><path d='M-17 -49H17M-17 -42H6' stroke='#1B1B1F' stroke-width='3'/>" : ($w === null
        ? "<path d='M-90 0V-26M-30 0V-26M30 0V-26M90 0V-26M-90 -20H90M-90 -9H90' stroke='#8A6A3C' stroke-width='3' fill='none'/><path d='M-34 -72H34V-36H-34zM-4 -36H4V0H-4z' fill='#8A6A3C'/><path d='M-24 -62H24M-24 -54H24M-24 -46H8' stroke='#1B1B1F' stroke-width='3'/>"
        : works_picture($w['kind'], $far, "p{$site}", $tone, '#141418', $sky[5], (int)$w['shut'] === 1))) . '</g></a>';
}
$pic .= '</svg>';
$tabs = '';
foreach ($names as $id => $name) {
    $n = count(works_standing()[$id] ?? []);
    $tabs .= "<a href='works.php?city={$id}'" . ($id === $city ? " class='on' aria-current='page'" : '') . '>' . e($name) . ($n > 0 ? " <span class='n'>{$n}</span>" : '') . '</a>';
}
echo "<h3>Great works</h3>{$said}<p class='lede'>Things that will still be here when you are not. Anybody can put in a shift, a barrow of nails or money, and nobody gets any of it back. What it does, it does for everybody standing in the city.</p>
<nav class='tabs' aria-label='Cities'>{$tabs}</nav><div class='stage' tabindex='0' role='region' aria-label='The plots, scroll sideways'>{$pic}</div>" . ($local ? '' : "<p class='note'>" . ui_icon('map', 18) . ' You are in ' . e($names[$here]) . '. You can look from there, but you have to be in ' . e($names[$city]) . " to lend a hand. <a href='monorail.php?to={$city}'>Go there</a></p>");

// ---- plot by plot
$size = works_size();
$as = $local && $level >= MCC_WORKS_LEVEL_SMALL ? works_names($userid, $city) : [];
$raising = array_filter($works, fn (array $w): bool => $w['state'] === 'raising');
$did = $local && $raising ? works_shifts_today($userid) : 0;
$stuff = $local && $raising ? works_materials($userid) : [];
$open_kind = in_str('kind', 12, '', $_POST);
foreach (MCC_WORKS_SITES as $site => $where) {
    $w = $works[$site] ?? null;
    echo "<section class='work' id='{$site}'>";
    if ($w === null) {
        $kinds = array_filter(MCC_WORKS, fn ($k) => $k['site'] === $site);
        $pick = '';
        foreach ($kinds as $k => $m) {
            [$half, $tall] = MCC_WORKS_SHAPE[$k];
            $pick .= "<label class='plan'><input type='radio' name='kind' value='{$k}' required" . ($open_kind === $k ? ' checked' : '') . "><span><svg viewBox='-" . ($half + 12) . ' -' . ($tall + 14) . ' ' . (2 * $half + 24) . ' ' . ($tall + 22) . "' aria-hidden='true'>" . works_picture($k, 4, "n{$k}", '#8C8D92', '#232327', '#E3B53A') . "</svg><b>{$m['name']}</b><small>{$m['line']}</small>" . $does($k)
                . '<em>' . money_formatter(works_price($k, works_size($k))) . '</em><small>' . money_formatter(intdiv(works_stage_price($k, 1, works_size($k)) * MCC_WORKS_OPENING, 100)) . ' to begin, ' . money_formatter(works_upkeep($k, 'firm', works_size($k))) . ' a week to keep up</small></span></label>';
        }
        $need = works_level((string)array_key_first($kinds));
        echo "<header><h4>{$where}</h4><p>" . ($site === 'corner' ? 'A tap, dripping, and a queue for it. Small enough for a few people to put right with their own hands.' : 'Nothing here but a fence and a notice.') . '</p></header>';
        if ($as && $level >= $need) {
            $n = $b = '';
            foreach ($as as $k => $name) {
                $n .= "<option value='{$k}'>" . e($name) . '</option>';
            }
            foreach (MCC_WORKS_BUILDERS as $k => [$name, $days, $keep, $risk, $text]) {
                $b .= "<label class='builder'><input type='radio' name='builder' value='{$k}' required" . ($k === 'firm' ? ' checked' : '') . '><span><b>' . e($name) . "</b><small>{$text}</small><small>" . ($days === 100 ? 'Usual time' : ($days > 100 ? 'Half as long again' : 'A third quicker')) . ', upkeep ' . ($keep === 100 ? 'as shown' : ($keep < 100 ? 'a third less' : 'a third more')) . ", trouble at {$risk} stages in 100</small></span></label>";
            }
            echo "<details id='new-{$site}'" . ($said !== '' && isset($kinds[$open_kind]) ? ' open' : '') . '><summary>Start something here</summary>' . $form("<div class='plans" . (count($kinds) === 1 ? ' one' : '') . "'>{$pick}</div><label class='line'>Whose name goes on it<select name='as'>{$n}</select></label><fieldset><legend>Who builds it</legend>{$b}</fieldset><button class='big'>Break ground</button><small>You pay a tenth of the first stage now. Nothing you put in comes back.</small>", ['do' => 'found'], 'start') . '</details>';
        } else {
            echo "<ul class='could'>";
            foreach ($kinds as $k => $m) {
                echo "<li><b>{$m['name']}</b> " . money_formatter(works_price($k, works_size($k))) . '</li>';
            }
            echo '</ul>' . ($level < $need ? "<p class='quiet'>From level {$need} you can start one.</p>" : '');
        }
        echo '</section>';
        continue;
    }
    $id = (int)$w['id'];
    $stage = (int)$w['stage'];
    $m = MCC_WORKS[$w['kind']];
    [$half, $tall] = MCC_WORKS_SHAPE[$w['kind']];
    $state = $w['state'];
    echo '<header><h4>The ' . e((string)$w['name']) . "</h4><p>{$m['line']} Begun by " . ($w['username'] !== null ? "<a href='viewuser.php?u={$w['founder']}'>" . e((string)$w['username']) . '</a>' : 'somebody who has left town') . ', ' . date('j M Y', (int)$w['founded']) . '. Built by ' . e(MCC_WORKS_BUILDERS[$w['builder']][0]) . ".</p></header><div class='body'><div class='now'>";
    if ($state !== 'open') {
        echo "<ol class='stages'>";
        foreach (MCC_WORKS_STAGES as $n => [$name]) {
            echo "<li class='" . ($n < $stage ? 'done' : ($n === $stage ? 'on' : '')) . "'>" . ($n < $stage ? ui_icon('check', 16) : '') . "{$name}</li>";
        }
        echo '</ol>';
    }
    if ($state === 'raising') {
        $price = works_stage_price($w['kind'], $stage, (int)$w['size']);
        $left = $price - (int)$w['raised'];
        echo '<p><b class="fig">' . money_formatter((int)$w['raised']) . '</b> of ' . money_formatter($price) . " for this stage</p><span class='bar' style='--v:" . (int)((int)$w['raised'] * 100 / $price) . "%'><i></i></span><p class='quiet'>When it is all there the men start, and it takes them " . time_left(works_stage_seconds($w['kind'], $w['builder'])) . '.</p>';
        if ($local) {
            $hands = works_hands_left($w);
            $why = $did >= MCC_WORKS_SHIFTS_DAY ? 'You have done all ' . MCC_WORKS_SHIFTS_DAY . ' of today&rsquo;s.' : ($hands < 1 ? 'Hands have done all they can for this stage. The rest is stone.' : ((int)$ir['energy'] < MCC_WORKS_SHIFT_ENERGY ? 'You need ' . MCC_WORKS_SHIFT_ENERGY . ' energy.' : ''));
            echo "<div class='lend'><section><h5>A shift</h5><p>" . MCC_WORKS_SHIFT_ENERGY . ' energy, and worth ' . money_formatter(min(MCC_WORKS_SHIFT_WORTH, max(1, $hands))) . " to them. {$did} of " . MCC_WORKS_SHIFTS_DAY . ' done today.</p>'
                . ($why === '' ? $form('<button>Roll your sleeves up</button>', ['do' => 'shift', 'work' => $id, 'done' => $did]) : "<p class='quiet'>{$why}</p>") . '</section><section><h5>Materials</h5>';
            if ($stuff) {
                $list = '';
                foreach ($stuff as $i => $g) {
                    $list .= "<option value='{$i}:{$g['have']}'>" . e($g['itmname']) . ', ' . number_format((int)$g['have']) . ' at ' . money_formatter((int)$g['worth']) . '</option>';
                }
                echo $form("<label class='sr' for='w-{$id}'>What</label><select id='w-{$id}' name='what'>{$list}</select><label class='sr' for='q-{$id}'>How many</label><input type='number' id='q-{$id}' name='qty' inputmode='numeric' min='1' value='1' required /><button class='ghost'>Hand over</button>", ['do' => 'bring', 'work' => $id], 'give');
            } else {
                echo "<p class='quiet'>Nails, rivets, lead, tube, steel plate: anything a builder uses. You have none on you.</p>";
            }
            echo '</section><section><h5>Money</h5>';
            $most = max(0, min($left, (int)$ir['money']));
            echo $most >= min(MCC_WORKS_MIN, $left) ? $form("<label class='sr' for='a-{$id}'>Put in</label><input type='number' id='a-{$id}' name='amount' inputmode='numeric' min='" . min(MCC_WORKS_MIN, $left) . "' max='{$most}' required placeholder='You have " . money_formatter((int)$ir['money']) . "' /><button class='ghost'>Give</button>", ['do' => 'give', 'work' => $id], 'give') : "<p class='quiet'>The clerk of works takes " . money_formatter(MCC_WORKS_MIN) . ' and up, in cash.</p>';
            echo '</section></div>';
        }
    } elseif ($state === 'building') {
        $left = max(0, (int)$w['until'] - $now);
        echo '<p>' . MCC_WORKS_STAGES[$stage][0] . " going up. Finished in <b><time data-left='{$left}' data-reload>" . time_left($left) . '</time></b>.</p>';
        if ($w['trouble'] !== '') {
            [$title, $text, $pay, $word] = MCC_WORKS_TROUBLES[$w['trouble']];
            $gave = array_column($w['givers'], 'total', 'userid')[$userid] ?? 0;
            echo "<div class='trouble'><h5>" . ui_icon('alert', 20) . "{$title}</h5><p>" . e($text) . ' Left alone, it adds ' . time_left((int)$w['delay']) . '.</p>' . (!$local ? '' : ($gave >= MCC_WORKS_MIN
                ? $form("<button name='do' value='pay'>{$pay}: " . money_formatter(works_trouble_price($w)) . "</button><button name='do' value='word' class='ghost'>{$word}</button>", ['work' => $id]) . "<small>The second costs nothing but " . MCC_WORKS_TROUBLE_HEAT . ' points of heat.</small>'
                : '<small>The foreman only talks to people who have put money in.</small>')) . '</div>';
        }
    } else {
        $shut = (int)$w['shut'] === 1 || (int)$w['kept'] <= $now;
        $cost = works_upkeep($w['kind'], $w['builder'], (int)$w['size']);
        echo $does($w['kind']) . '<p>' . ($shut ? "<span class='tag bad'>Shut</span> The doors are chained until somebody pays a week." : 'For everybody in ' . e($names[$city]) . '. Paid for until ' . date('j M', (int)$w['kept']) . '.') . ' A week costs ' . money_formatter($cost) . '.</p>';
        if ($local) {
            $days = family_has($userid, 'patrons') ? 'ten days' : 'a week';
            echo "<div class='keep'>" . $form("<button" . ($shut ? '' : " class='ghost'") . ">Pay for {$days}</button>", ['do' => 'keep', 'work' => $id, 'kept' => (int)$w['kept']]) . (works_don($city) === $userid ? $form("<button class='ghost'>Pay from the city fund</button>", ['do' => 'fund', 'work' => $id, 'kept' => (int)$w['kept']]) : '') . '</div>';
        }
    }
    $diary = json_decode((string)$w['diary'], true) ?: [];
    echo "<details class='diary' id='d-{$id}'><summary>Site diary</summary><ul>";
    foreach ($diary as [$when, $line]) {
        echo '<li><time>' . date('j M', (int)$when) . '</time> ' . e((string)$line) . '</li>';
    }
    echo "</ul></details></div><div class='brass'><h5>" . ($state === 'open' ? 'Built by' : 'Built so far by') . '</h5><ol>';
    foreach (array_slice($w['givers'], 0, $plate = isset($m['small']) ? 40 : MCC_WORKS_NAMES_ON_PLAQUE) as $gv) {
        $cash = (int)$gv['total'] - (int)$gv['worked'];
        $gave = array_filter([(int)$gv['shifts'] > 0 ? (int)$gv['shifts'] . ((int)$gv['shifts'] === 1 ? ' shift' : ' shifts') : '', $cash > 0 ? money_formatter($cash) : '']);
        echo '<li' . ((int)$gv['userid'] === $userid ? " class='me'" : '') . '><span>' . ($gv['username'] !== null ? "<a href='viewuser.php?u={$gv['userid']}'>" . e((string)$gv['username']) . '</a>' : 'Somebody') . '</span><b>' . implode(', ', $gave) . '</b></li>';
    }
    $more = count($w['givers']) - $plate;
    echo '</ol>' . ($more > 0 ? "<p>and {$more} more, in smaller letters</p>" : '') . '</div></div></section>';
}
if ($size < 100) {
    echo "<p class='quiet'>The large works are priced for a city of this size: {$size}% of what they would cost if a hundred people were playing. The price of a work, and of its upkeep, is fixed on the day the ground is broken.</p>";
}
echo tender_works_html($city);
$h->endpage();
