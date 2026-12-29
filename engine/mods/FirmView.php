<?php
declare(strict_types=1);

/**
 * Companies, as pages: each firm_tab_*() is one tab of business.php and gives back HTML. $c is what they all need:
 * f (the company), owner (true for its owner, false for a manager), staff, crew (as one number), days (the shared days,
 * a month back and three ahead) and form($inner, $hidden, $class), which makes a form that belongs to this company.
 */
const MCC_FIRM_TABS = ['group' => 'The group', 'floor' => 'Today', 'work' => 'Work', 'sea' => 'The sea', 'line' => 'Your line', 'crew' => 'Crew', 'books' => 'Books', 'trade' => 'Dealings', 'office' => 'Office'];
const MCC_FIRM_DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const MCC_FIRM_NEWS_NAMES = ['a dull front page', 'an ordinary front page', 'a big headline'];
/** What a perk does, as the end of "4% ...". */
const MCC_FIRM_PERKS = ['exp_gain' => 'more experience', 'hospital_time' => 'less time in hospital', 'heist_pay' => 'more from heists', 'jail_time' => 'less time in jail', 'fight_guard' => 'better guard', 'mug_pay' => 'more from muggings', 'crime_pay' => 'more from crimes', 'gym_gain' => 'more from the gym', 'job_pay' => 'more from your city job', 'crime_success' => 'better odds on crimes'];

/** Money made or lost, with its sign, so that colour is not the only difference. */
function fv_money(int $n): string
{
    return $n < 0 ? "<span class='down'>&minus;" . money_formatter(-$n) . '</span>' : ($n > 0 ? "<span class='up'>+" . money_formatter($n) . '</span>' : '$0');
}

/** [['value', 'text', 'disabled'], ...] as a select. */
function fv_select(string $name, array $options, string|int $is, string $label, string $more = ''): string
{
    $o = "<select name='{$name}' aria-label='{$label}'{$more}>";
    foreach ($options as [$v, $text, $off]) {
        $o .= "<option value='{$v}'" . ((string)$v === (string)$is ? ' selected' : '') . ($off ? ' disabled' : '') . ">{$text}</option>";
    }
    return $o . '</select>';
}

/** A line of days: values as a small chart, with the last one named. */
function fv_line(array $values, string $label): string
{
    $values = array_values($values);
    if (count($values) < 2) {
        return '';
    }
    [$lo, $hi] = [min($values), max($values)];
    $span = max(0.01, $hi - $lo);
    $d = '';
    foreach ($values as $i => $v) {
        $d .= ($i ? 'L' : 'M') . round($i / (count($values) - 1) * 194 + 3, 1) . ' ' . round(41 - ($v - $lo) / $span * 34, 1);
    }
    return "<svg class='trend' viewBox='0 0 200 46' role='img' aria-label='{$label}'><path d='M3 41H197'/><path class='l' d='{$d}'/><circle cx='197' cy='" . round(41 - (end($values) - $lo) / $span * 34, 1) . "' r='3.5'/></svg>";
}

/** Profit day by day, above and below a line. $net is day => profit. */
function fv_bars(array $net, int $to, int $days = 30): string
{
    $most = max(1, ...array_map('abs', $net ?: [1]));
    $down = $net && min($net) < 0 ? 34 : 6;
    $o = '';
    for ($i = 0; $i < $days; $i++) {
        $d = $to - $days + 1 + $i;
        $x = $i * 600 / $days;
        $n = $net[$d] ?? null;
        if ($n === null) {
            continue;
        }
        $h = max(2, round(abs($n) / $most * ($n < 0 ? $down - 4 : 96), 1));
        $o .= "<rect class='" . ($n < 0 ? 'loss' : 'gain') . "' x='" . round($x + 2, 1) . "' y='" . ($n < 0 ? 104 : 104 - $h) . "' width='" . round(600 / $days - 4, 1) . "' height='{$h}'><title>" . firm_date($d) . ': ' . ($n < 0 ? '&minus;' : '') . money_formatter(abs($n)) . '</title></rect>';
    }
    return "<svg class='bars' viewBox='0 0 600 " . (106 + $down) . "' role='img' aria-label='Profit each day for {$days} days. The best was " . money_formatter(max(0, ...($net ?: [0]))) . ".'><path d='M0 104H600'/>{$o}</svg>";
}

/** How good somebody is at a post, against a hired hand. */
function fv_quality(float $q): string
{
    return number_format($q / MCC_FIRM_HAND, 2) . ' hands';
}

/** What an owner sees over every tab: the till, last night, the standing, the weather. */
function fv_head(array $c): string
{
    $f = $c['f'];
    $last = $f['st']['last'] ?? null;
    $sky = $c['days'][firm_today()]['sky'] ?? 'clear';
    return "<dl class='facts co-facts'><div class='till'><dt>in the till</dt><dd>" . money_formatter($f['till']) . '</dd></div><div><dt>' . ($last === null ? 'the first books close at midnight' : ($last['day'] === firm_today() - 1 ? 'last night' : firm_date($last['day'], 'j M'))) . '</dt><dd>' . ($last === null ? '&ndash;' : fv_money((int)$last['net']))
        . "</dd></div><div><dt>standing</dt><dd>{$f['stars']}<small> of 10</small></dd></div><div><dt>today</dt><dd class='word'>" . MCC_FIRM_SKY_NAMES[$sky] . '</dd></div></dl>';
}

/** What wants an answer now, the most pressing first. */
function fv_waiting(array $c, array $n): string
{
    ['f' => $f, 'form' => $form, 'owner' => $owner] = $c;
    $o = '';
    $link = fn (string $tab, string $icon, string $text, string $do): string => "<li>" . ui_icon($icon, 20) . "<span>{$text}</span><a class='btn ghost' href='business.php?f={$f['id']}&amp;t={$tab}'>{$do}</a></li>";
    if ($f['state'] === 'quiet') {
        $due = (int)($f['st']['arrears'] ?? 0);
        return "<section class='ask'><h4>The shutters are down</h4><p>Nothing is earned and nothing is owed while they are." . ($due > 0 ? ' ' . money_formatter($due) . ' of old rent has to be in the till first.' : ' Nothing you built is lost.') . '</p>' . ($owner ? $form("<button class='big'>Open up again</button>", ['do' => 'wake']) : '') . '</section>';
    }
    foreach ($f['st']['units'] as $i => $w) {
        if ($f['kind'] === 'rig' && $w['s'] === 'kick' && !group_led($f)) {
            $safe = max(0.5, 1.9 - 1.1 * $c['crew']) * (1 - 0.18 * firm_fit($f, 'safe'));
            $left = max(1, $w['ready'] - time());
            $o .= "<section class='ask urgent'><h4>" . e($w['name']) . " has kicked</h4><p>Pressure is coming up the pipe. The crew can hold it for another <time data-left='{$left}' data-reload>" . gmdate('G:i:s', $left) . "</time>, then they shut it in themselves.</p><div class='picks'>"
                . $form('<button>Shut it in</button><small>' . round(100 - 5 * $safe) . '% it holds. This stage has to be drilled again</small>', ['do' => 'kick', 'n' => $i, 'k' => 'shut'])
                . $form("<button class='danger'>Drill through it</button><small>" . round(100 - 34 * $safe) . '% it holds, and nothing is lost. If not, the well is</small>', ['do' => 'kick', 'n' => $i, 'k' => 'push']) . '</div></section>';
        }
    }
    $o .= firm_matter_html($c);
    if (!empty($f['st']['event'])) {
        $ev = $f['st']['event'];
        $e = MCC_FIRM_EVENTS[$ev['key']];
        $o .= "<section class='ask'><h4>{$e['who']}</h4><p>{$e['text']}</p><div class='picks'>";
        foreach ($e['picks'] as $i => [$text, $effects]) {
            $o .= $form("<button class='ghost'>{$text}</button><small>" . ucfirst(firm_event_hint($effects, firm_gross($f)) ?: 'nothing happens') . '</small>', ['do' => 'answer', 'k' => $ev['key'], 'n' => $i]);
        }
        $o .= "</div><p class='quiet'>If you say nothing by " . firm_date($ev['until'], 'l') . ' night, it will be the last of them.</p></section>';
    }
    $list = '';
    if ($n['owed'] > 0) {
        $list .= $link('floor#till', 'alert', '<b>You owe ' . money_formatter($n['owed']) . ' in wages.</b> It is paid from the next money in the till, before you are.', 'Put money in');
    }
    if ((int)($f['st']['arrears'] ?? 0) > 0) {
        $list .= $link('floor#till', 'alert', '<b>The rent is ' . money_formatter((int)$f['st']['arrears']) . ' behind.</b> Ten days of that and the shutters come down.', 'Put money in');
    }
    if ($f['cond'] < 450) {
        $list .= $link('work#place', 'wrench', '<b>The place is falling to bits.</b> Things break more often, and customers notice.', 'See to it');
    }
    if ($n['asks'] > 0) {
        $list .= $link('crew', 'user', $n['asks'] === 1 ? 'Somebody is asking for a post.' : "{$n['asks']} people are asking for posts.", 'See who');
    }
    if ($owner && $n['offers'] > 0) {
        $list .= $link('office', 'bank', 'There is money on the table for the whole company.', 'Look at it');
    }
    if ($owner && $n['deals'] > 0) {
        $list .= $link('trade', 'crate', $n['deals'] === 1 ? 'A contract is waiting for your signature.' : "{$n['deals']} contracts are waiting for your signature.", 'Read');
    }
    if ($f['kind'] === 'rig' && !group_led($f)) {
        $idle = count(array_filter($f['st']['units'], fn (array $w): bool => $w['s'] === 'empty' || $w['s'] === 'dry' || ($w['s'] === 'drill' && (int)$w['ready'] === 0)));
        $list .= $idle > 0 ? $link('sea', 'barrel', $idle === 1 ? 'A well slot is standing idle.' : "{$idle} well slots are standing idle.", 'To the chart') : '';
    } elseif ($f['kind'] === 'studio' && ($idle = count(array_filter($f['st']['units'], fn (array $m): bool => $m['t'] === 'rent'))) > 0) {
        $list .= $link('work', 'eye', $idle === 1 ? 'A stage has no picture on it.' : "{$idle} stages have no picture on them.", 'Choose one');
    }
    return $o . ($list !== '' ? "<ul class='waits'>{$list}</ul>" : ($o === '' ? "<p class='co-calm quiet'>Nobody is waiting for you. The books close at midnight.</p>" : ''));
}

function firm_tab_floor(array $c, array $n): string
{
    global $db;
    ['f' => $f, 'form' => $form, 'owner' => $owner] = $c;
    $o = ($f['kind'] === 'rig' && group_of($f) === null ? "<p class='note'>" . ui_icon('barrel') . "<span>Tired of running it? Hire a board, buy more platforms, and be paid every night. <a href='business.php?f={$f['id']}&amp;t=group'>Make it a group</a>.</span></p>" : '') . fv_waiting($c, $n);
    if ($owner) {
        $free = $n['owed'] > 0 || (int)($f['st']['arrears'] ?? 0) > 0 ? 0 : max(0, $f['till'] - array_sum(array_column($c['staff'], 'wage')));
        $o .= "<section class='till-box' id='till'><h4>The till</h4><p class='quiet'>It is the company&#39;s, not yours: wages, goods and rent come out of it every night. What is left you can take.</p><div class='two-forms'>"
            . $form("<label>Take out <input type='number' name='n' min='1' max='{$free}' value='{$free}' inputmode='numeric' /></label><button" . ($free < 1 ? ' disabled' : '') . '>Into your pocket</button>', ['do' => 'draw'])
            . $form("<label>Put in <input type='number' name='n' min='1' inputmode='numeric' placeholder='0' /></label><button class='ghost'>Into the till</button>", ['do' => 'put']) . '</div></section>';
    }
    $log = $db->all('SELECT `at`, `text` FROM `v4_firm_log` WHERE `firm` = ? ORDER BY `id` DESC LIMIT 14', [$f['id']]);
    if ($log) {
        $o .= "<section><h4>What has been happening</h4><ul class='diary'>";
        foreach ($log as $l) {
            $o .= '<li><time>' . date('D j M', (int)$l['at']) . '</time><span>' . e(html_entity_decode((string)$l['text'], ENT_QUOTES)) . '</span></li>';
        }
        $o .= '</ul></section>';
    }
    return $o;
}

/** The next few days: the sky for everybody, the front page for whoever sells it. */
function fv_forecast(array $c): string
{
    $today = firm_today();
    $papers = in_array($c['f']['kind'], ['stand', 'press'], true);
    $o = "<ol class='ahead'>";
    for ($d = $today; $d <= $today + MCC_FIRM_FORECAST; $d++) {
        $t = $c['days'][$d] ?? null;
        if ($t === null) {
            continue;
        }
        $t = $d === $today ? $t : firm_forecast($d, $t);
        $o .= '<li><b>' . ($d === $today ? 'Today' : firm_date($d, 'l')) . '</b><span>' . MCC_FIRM_SKY_NAMES[$t['sky']] . ($papers ? ', ' . MCC_FIRM_NEWS_NAMES[$t['news']] : '') . '</span></li>';
    }
    return $o . "</ol><p class='quiet'>Four forecasts in five are right.</p>";
}

/** The prices a company lives by, over the last month. */
function fv_prices(array $c): string
{
    $k = MCC_FIRMS[$c['f']['kind']];
    $want = array_filter([$k['uses'][0] ?? null, $k['makes']]);
    $tides = ['studio' => ['crime', 'romance', 'comedy', 'war'], 'ships' => ['coast', 'channel', 'ocean'], 'airline' => ['hop', 'capital', 'overseas']][$c['f']['kind']] ?? [];
    $o = '';
    foreach (array_unique([...$want, ...$tides]) as $key) {
        $line = [];
        foreach ($c['days'] as $d => $t) {
            if ($t['price'] !== null) {
                $line[$d] = $t['price'][$key];
            }
        }
        if (!$line) {
            continue;
        }
        $now = end($line);
        $good = MCC_FIRM_GOODS[$key] ?? null;
        $was = array_values($line)[max(0, count($line) - 8)];
        $o .= '<li><div><b>' . ($good['name'] ?? MCC_FIRM_TIDES[$key]) . '</b><small>' . ($now > $was * 1.02 ? 'Up on the week' : ($now < $was * 0.98 ? 'Down on the week' : 'Steady')) . '</small></div>' . fv_line($line, 'The last month') . '<strong>' . ($good !== null ? '$' . number_format($now, 2) . "<small>a {$good['unit']}</small>" : round($now) . '%<small>of usual</small>') . '</strong></li>';
    }
    return $o === '' ? '' : "<ul class='prices'>{$o}</ul>";
}

/** The orders: what each machine, night or morning is for. */
function fv_orders(array $c): string
{
    $f = $c['f'];
    $kind = $f['kind'];
    $gross = firm_gross($f);
    $o = '';
    if (isset(MCC_FIRM_PLANS[$kind])) {
        $o .= "<fieldset class='plans'><legend>" . ($kind === 'stand' ? 'Tomorrow&#39;s pile' : 'How you work') . '</legend>';
        foreach (MCC_FIRM_PLANS[$kind] as $key => $p) {
            $o .= "<label class='pick'><input type='radio' name='plan' value='{$key}'" . ($f['st']['plan'] === $key ? ' checked' : '') . " /><span><b>{$p[0]}</b><small>{$p[1]}</small></span></label>";
        }
        $o .= '</fieldset>';
    }
    if (isset($f['st']['roster'])) {
        $list = $kind === 'cart' ? MCC_FIRM_PITCHES : MCC_FIRM_ACTS;
        $o .= '<p>' . ($kind === 'cart' ? 'A corner for each day. Offices are busy in the week, the park on Sunday, and rain empties it.' : 'Who plays, and when. A name fills the room and takes a third of the money; Monday will not thank you for one.') . "</p><div class='week'>";
        for ($i = 0; $i < 7; $i++) {
            $opts = [];
            foreach ($list as $key => $p) {
                $opts[] = [$key, $p['name'] . ($kind === 'cart' ? ' (' . round($p['week'][$i] * 100) . '%)' : ($p['cost'] > 0 ? ', ' . money_formatter((int)round($gross * $p['cost'])) : '')), false];
            }
            $o .= '<label' . ($i === firm_dow(firm_today()) - 1 ? " class='now'" : '') . '><span>' . MCC_FIRM_DAYS[$i] . ($i === firm_dow(firm_today()) - 1 ? ', today' : '') . '</span>' . fv_select("d{$i}", $opts, $f['st']['roster'][$i], MCC_FIRM_DAYS[$i]) . '</label>';
        }
        $o .= '</div>';
    }
    $tasks = MCC_FIRM_TASKS[$kind] ?? [];
    if ($tasks) {
        $o .= "<details class='what'><summary>What the choices mean</summary><dl>";
        foreach ($tasks as $t) {
            $o .= isset($t['what']) ? "<div><dt>{$t['name']}</dt><dd>{$t['what']}.</dd></div>" : '';
        }
        foreach ($kind === 'studio' ? MCC_FIRM_BUDGETS : [] as $b) {
            $o .= "<div><dt>{$b['name']}</dt><dd>" . ($b['days'] + 2) . ' days, ' . round($b['cost'] * 100) . '% of the stage&#39;s ordinary day while it shoots. Worth ' . round($b['worth'] * 100) . '% at the end, more or less: nobody knows until it opens.</dd></div>';
        }
        $o .= "</dl></details><ul class='units'>";
        foreach ($f['st']['units'] as $i => $m) {
            $o .= fv_unit($f, $i, $m, $tasks);
        }
        $o .= '</ul>';
    }
    if ($kind === 'casino') {
        $o .= "<label class='one'>House limit " . fv_select('limit', [['low', 'Low: calmer nights, a little less', false], ['mid', 'Ordinary', false], ['high', 'High: more money, wilder nights', false]], $f['st']['limit'], 'House limit') . "</label><p class='quiet'>Keep a few good days&#39; takings in the till. A house that cannot pay a winner is talked about.</p>";
    }
    return $o;
}

/** One machine: how it is, and what it is on. */
function fv_unit(array $f, int $i, array $m, array $tasks): string
{
    $kind = $f['kind'];
    $name = $kind === 'ships' ? (MCC_FIRM_SHIPS[$i] ?? 'The new ship') : MCC_FIRM_UNIT[$kind] . ' ' . ($i + 1);
    $opts = [];
    foreach ($tasks as $key => $t) {
        $shut = isset($t['licence']) && !in_array($key, $f['st']['licences'] ?? [], true);
        $opts[] = [$key, $t['name'] . ($shut ? ' (no licence)' : ''), $shut];
    }
    $is = $m['next'] ?? $m['t'];
    $state = '';
    $extra = '';
    $meter = isset($m['c']) ? [(int)$m['c'], 'Condition'] : null;
    switch ($kind) {
        case 'press':
        case 'brewery':
            $t = $tasks[$m['t']];
            if ($t['days'] > 1 && ($m['pot'] ?? 0) > 0) {
                $state = "{$t['name']}, ready in " . (int)$m['left'] . ((int)$m['left'] === 1 ? ' day' : ' days') . ($is !== $m['t'] ? '. Then ' . strtolower($tasks[$is]['name']) : '');
                $meter = [(int)round(100 * (1 - $m['left'] / $t['days'])), 'Done'];
            }
            break;
        case 'studio':
            if ($m['t'] === 'rent') {
                $b = [];
                foreach (MCC_FIRM_BUDGETS as $key => $x) {
                    $b[] = [$key, $x['name'], false];
                }
                $extra = fv_select("b{$i}", $b, 'proper', "{$name}, budget");
                break;
            }
            $all = MCC_FIRM_BUDGETS[$m['b']]['days'] + 2;
            return "<li><div><b>{$name}</b><small>&quot;{$m['name']}&quot;, " . strtolower($tasks[$m['t']]['name']) . ', ' . strtolower(MCC_FIRM_BUDGETS[$m['b']]['name']) . ". Opens in {$m['left']}" . ($m['left'] === 1 ? ' day' : ' days') . "</small></div><span class='bar' style='--v:" . (int)round(100 * (1 - $m['left'] / $all)) . "%'><i></i></span><label class='tick'><input type='hidden' name='set{$i}' value='1' /><input type='hidden' name='u{$i}' value='{$m['t']}' /><input type='checkbox' name='g{$i}' value='1'" . (!empty($m['again']) ? ' checked' : '') . ' /> Then another like it</label></li>';
        case 'ships':
            if (!empty($m['left'])) {
                $state = $tasks[$m['now']]['name'] . ', home in ' . $m['left'] . ($m['left'] === 1 ? ' day' : ' days') . (!empty($m['dark']) ? ', with something under the coal' : '');
            }
            $extra = "<label class='tick'><input type='checkbox' name='g{$i}' value='1'" . (!empty($m['under']) ? ' checked' : '') . ' /> Something under the coal</label>';
            break;
        case 'mine':
            $rock = $m['g'] >= 150 ? 'Rich rock' : ($m['g'] >= 110 ? 'Good rock' : ($m['g'] >= 80 ? 'Fair rock' : 'Poor rock'));
            $state = !empty($m['down']) ? "Fallen in. Clear in {$m['down']} days" : "Level {$m['depth']}. {$rock}, " . round($m['g']) . '% of usual' . ($m['t'] === 'deepen' ? ". Deeper in {$m['left']} days" : '');
            $meter = [(int)$m['props'], 'Props'];
            break;
    }
    return "<li><div><b>{$name}</b>" . ($state !== '' ? "<small>{$state}</small>" : '') . '</div>' . ($meter !== null ? "<span class='gauge'><small>{$meter[1]} {$meter[0]}%</small><span class='bar' style='--v:{$meter[0]}%;--c:" . ($meter[1] === 'Done' ? 'var(--acc)' : ($meter[0] < 35 ? 'var(--bad)' : ($meter[0] < 60 ? 'var(--warn)' : 'var(--good)'))) . "'><i></i></span></span>" : '') . "<div class='sets'>" . fv_select("u{$i}", $opts, $is, $name) . $extra . '</div></li>';
}

function firm_tab_work(array $c): string
{
    ['f' => $f, 'form' => $form, 'owner' => $owner] = $c;
    $k = MCC_FIRMS[$f['kind']];
    $gross = firm_gross($f);
    $price = firm_prices();
    $orders = fv_orders($c);
    $o = $orders === '' ? '' : "<section><h4>Orders</h4>" . $form($orders . "<button class='big'>Give the orders</button>", ['do' => 'orders'], 'orders') . '</section>';
    foreach ($f['kind'] === 'airline' ? ['capital', 'overseas'] : [] as $route) {
        if (!in_array($route, $f['st']['licences'], true)) {
            $o .= "<div class='row'><div><b>A licence for " . strtolower(MCC_FIRM_TASKS['airline'][$route]['name']) . '</b><small>' . MCC_FIRM_TASKS['airline'][$route]['what'] . '. Paid once.</small></div>' . ($owner ? $form("<button class='ghost'>Buy for " . money_formatter(firm_licence_price($route)) . '</button>', ['do' => 'licence', 'k' => $route]) : '') . '</div>';
        }
    }
    $o .= "<section class='outside'><h4>Outside</h4>" . fv_forecast($c) . fv_prices($c) . '</section>';
    // the store
    $uses = $k['uses'][0] ?? null;
    if ($uses !== null || $k['makes'] !== null) {
        $o .= "<section id='store'><h4>The store</h4>";
        if ($uses !== null) {
            $g = MCC_FIRM_GOODS[$uses];
            [$have, $room] = [(int)($f['st']['stock'][$uses] ?? 0), firm_store_room($f)];
            $day = max(1, firm_goods_for($uses, $gross * $k['uses'][1]));
            $each = $price[$uses] * MCC_FIRM_WHOLESALE;
            $o .= "<div class='store'><div><b>{$g['name']}</b><small>" . number_format($have) . ' of ' . number_format($room) . " {$g['units']}, about " . round($have / $day, 1) . " days&#39; worth</small><span class='bar' style='--v:" . min(100, (int)round($have / $room * 100)) . "%'><i></i></span><small>Ordered ahead they are $" . number_format($each, 2) . '. When the store is empty somebody runs out for them at $' . number_format($price[$uses] * MCC_FIRM_RUSH, 2) . '.</small></div>'
                . ($have < $room ? $form("<label>How many <input type='number' name='n' min='1' max='" . ($room - $have) . "' value='" . min($room - $have, $day * 3) . "' inputmode='numeric' /></label><button>Order</button>", ['do' => 'buy']) : '<p>The store is full.</p>') . '</div>';
        }
        if ($k['makes'] !== null) {
            $g = MCC_FIRM_GOODS[$k['makes']];
            [$have, $room] = [(int)($f['st']['stock'][$k['makes']] ?? 0), firm_store_room($f, true)];
            $worth = (int)($have * $price[$k['makes']] * MCC_FIRM_CITY_PAYS);
            $o .= "<div class='store'><div><b>{$g['name']}, made here</b><small>" . number_format($have) . ' of ' . number_format($room) . " {$g['units']}</small><span class='bar' style='--v:" . min(100, (int)round($have / $room * 100)) . "%'><i></i></span><small>Each night the city buys what you let it, a little under the day&#39;s price. Other companies pay more: see Dealings. When the store is nearly full it sells whatever you say.</small></div>"
                . $form("<label>Lowest price, $<input type='number' name='x' min='0' value='" . (int)($f['st']['ask'] ?? 0) . "' inputmode='numeric' /></label><label>Always keep <input type='number' name='n' min='0' max='{$room}' value='" . (int)($f['st']['floor'] ?? 0) . "' inputmode='numeric' /></label><button class='ghost'>Save</button>", ['do' => 'rule'])
                . ($have > (int)($f['st']['floor'] ?? 0) ? $form('<button>Sell now for about ' . money_formatter($worth) . '</button>', ['do' => 'sell']) : '') . '</div>';
        }
        $o .= '</section>';
    }
    // the dials
    $dial = function (string $name, array $list, string $label, string $what, bool $off = false) use ($f, $gross): string {
        $opts = [];
        foreach ($list as $i => $x) {
            $opts[] = [$i, $x[0] . ($x[1] > 0 ? ', ' . money_formatter((int)round($gross * $x[1])) . ' a day' : ''), false];
        }
        return "<label><b>{$label}</b><small>{$what}</small>" . fv_select($name, $opts, $f[$name], $label, $off ? ' disabled' : '') . '</label>';
    };
    $o .= "<section id='dials'><h4>How it is run</h4>" . $form("<div class='dials'>" . ($k['shop'] ? "<label><b>Your prices</b><small>100 is what everybody asks. Dearer keeps people out and costs you your name; cheaper does the opposite</small><input type='number' name='price' min='" . MCC_FIRM_PRICE[0] . "' max='" . MCC_FIRM_PRICE[1] . "' value='{$f['price']}' inputmode='numeric' /></label>" . $dial('ads', MCC_FIRM_ADS, 'Advertising', 'More people at the door, and a better name') : '')
        . $dial('upkeep', MCC_FIRM_UPKEEP, 'Upkeep', 'A tidy place earns more and breaks less') . $dial('train', MCC_FIRM_TRAIN, 'Training', 'A crew that is looked after works better. School teaches them twice as fast') . $dial('cover', MCC_FIRM_COVER, 'Insurance', $owner ? 'Pays for most of what breaks, burns or is broken, once the first night&#39;s premium is paid' : 'The owner decides', !$owner)
        . '</div><button>Run it like this</button>', ['do' => 'dials']) . '</section>';
    $mend = firm_mend_price($f);
    $bar = fn (string $what, int $v, string $word): string => "<div><span>{$what}</span><span class='bar' style='--v:{$v}%'><i></i></span><b>{$word}</b></div>";
    $o .= "<section id='place'><h4>How it stands</h4><div class='gauges'>" . $bar('Your name', intdiv($f['rep'], 10), $f['rep'] >= 750 ? 'Respected' : ($f['rep'] >= 500 ? 'Good' : ($f['rep'] >= 300 ? 'Ordinary' : 'Poor'))) . $bar('The place', intdiv($f['cond'], 10), $f['cond'] >= 850 ? 'Spotless' : ($f['cond'] >= 650 ? 'Sound' : ($f['cond'] >= 450 ? 'Worn' : 'Falling to bits')))
        . $bar('The crew', $f['morale'], $f['morale'] >= 75 ? 'Happy' : ($f['morale'] >= 45 ? 'Content' : 'Muttering')) . ($k['wash'] || $f['heat'] > 0 ? $bar('The law', intdiv($f['heat'], 10), $f['heat'] > 600 ? 'Any day now' : ($f['heat'] > MCC_FIRM_AUDIT[0] * 10 ? 'They are looking' : 'None to speak of')) : '') . '</div>'
        . ($mend > 0 ? "<div class='row'><div><b>Overhaul</b><small>Everything mended at once instead of night by night.</small></div>" . $form("<button class='ghost'>Pay " . money_formatter($mend) . '</button>', ['do' => 'mend']) . '</div>' : '') . '</section>';
    return $o;
}

function firm_tab_sea(array $c): string
{
    ['f' => $f, 'form' => $form, 'owner' => $owner, 'crew' => $crew] = $c;
    $chart = rig_chart($f['id']);
    $leased = array_values(array_filter($chart, fn (array $p): bool => $p['state'] === 'leased'));
    $sky = $c['days'][firm_today()]['sky'];
    $o = "<section><h4>Wells</h4><p class='quiet'>A field gives most on its first day and less every day after. Drilling costs " . money_formatter(MCC_RIG_STAGE) . " a stage, and past the second the pressure can come back up at you.</p><ul class='wells'>";
    foreach ($f['st']['units'] as $i => $w) {
        $title = $w['s'] === 'empty' ? 'Slot ' . ($i + 1) : e($w['name']);
        $do = '';
        switch ($w['s']) {
            case 'empty':
                $say = '';
                if ($leased) {
                    $do = $form(fv_select('x', array_map(fn (array $p): array => [$p['id'], $p['name'], false], $leased), $leased[0]['id'], 'Which lease') . '<button>Put the drill here</button>', ['do' => 'spud', 'n' => $i]);
                } else {
                    $say = 'Lease a plot from the chart below, then drill it from here.';
                }
                break;
            case 'drill':
                if ($w['ready'] > 0) {
                    $left = max(1, $w['ready'] - time());
                    $say = 'Stage ' . ($w['stage'] + 1) . " of {$w['depth']}, " . strtolower(MCC_RIG_PACES[$w['pace']]['name']) . ". Done in <time data-left='{$left}' data-reload>" . gmdate($left >= 86400 ? 'j\d G:i:s' : 'G:i:s', $left) . '</time>.' . (!empty($w['on']) ? ' Then the next, by itself.' : '');
                    break;
                }
                $say = "{$w['stage']} of {$w['depth']} stages drilled. How fast is the next?";
                foreach (MCC_RIG_PACES as $key => $p) {
                    $risk = rig_danger($f, $w, $key, $sky, $crew);
                    $do .= "<label class='pick'><input type='radio' name='k' value='{$key}'" . ($key === 'steady' ? ' checked' : '') . " /><span><b>{$p['name']}</b><small>{$p['hours']} hours, " . money_formatter((int)round(MCC_RIG_STAGE * $p['cost'])) . '. ' . ($risk > 0 ? round($risk, 1) . '% it kicks' : 'Only mud, no danger') . '</small></span></label>';
                }
                $do = $form("<div class='paces'>{$do}</div><label class='tick'><input type='checkbox' name='x' value='1' checked /> Keep going at this pace until it is done</label><button>Drill</button>", ['do' => 'drill', 'n' => $i]);
                break;
            case 'kick':
                $say = 'It has kicked. The decision is on the <a href="business.php?f=' . $f['id'] . '">front page</a>.';
                break;
            case 'flow':
                $say = number_format((int)($w['last'] ?? 0)) . ' barrels yesterday. About ' . number_format((int)round($w['left'], -4)) . ' still down there.';
                $opts = [];
                foreach (MCC_RIG_CHOKES as $key => $x) {
                    $opts[] = [$key, "{$x['name']}: " . round($x['flow'] * 100) . '% of the flow', false];
                }
                $do = $form(fv_select('k', $opts, $w['choke'], 'The valve') . "<button class='ghost'>Set the valve</button>", ['do' => 'choke', 'n' => $i]) . ($w['left'] < 120000 ? $form("<button class='ghost'>Plug it and free the slot</button>", ['do' => 'plug', 'n' => $i]) : '');
                break;
            case 'dry':
                $say = 'Dry. There is nothing for it but to plug it.';
                $do = $form("<button class='ghost'>Plug it</button>", ['do' => 'plug', 'n' => $i]);
                break;
            default:
                $say = 'Blown out. The wreck has to come up before the slot can be used.';
                $do = $form('<button>Clear it for ' . money_formatter((int)$w['cost']) . '</button>', ['do' => 'clear', 'n' => $i]);
        }
        $share = $w['s'] === 'flow' ? (int)round(100 * $w['left'] / max(1, $w['size'])) : ($w['s'] === 'drill' || $w['s'] === 'kick' ? (int)round(100 * $w['stage'] / $w['depth']) : 0);
        $o .= "<li class='w-{$w['s']}'><div><b>{$title}</b> <span class='tag" . (['flow' => ' good', 'kick' => ' bad', 'blown' => ' bad', 'drill' => ' gold'][$w['s']] ?? '') . "'>" . ['empty' => 'Empty', 'drill' => 'Drilling', 'kick' => 'Kicking', 'flow' => 'Flowing', 'dry' => 'Dry', 'blown' => 'Blown out'][$w['s']] . "</span>" . ($say !== '' ? "<p>{$say}</p>" : '') . ($share ? "<span class='bar' style='--v:{$share}%'><i></i></span>" : '') . "</div><div class='well-do'>{$do}</div></li>";
    }
    $o .= '</ul></section>';
    // the chart
    $svg = "<svg class='chart' viewBox='0 0 700 300' role='img' aria-label='Sea chart of open plots'><path class='grid' d='M100 0V300M200 0V300M300 0V300M400 0V300M500 0V300M600 0V300M0 75H700M0 150H700M0 225H700'/><path class='deep' d='M0 210Q140 150 260 196T520 120T700 160M0 250Q160 200 300 238T560 172T700 206M0 90Q120 60 240 84T470 30T700 66'/>";
    $list = '';
    foreach ($chart as $p) {
        [$x, $y] = [($p['spot'] % 7) * 100 + 50, intdiv((int)$p['spot'], 7) * 75 + 34];
        $mine = $p['state'] === 'leased';
        $svg .= "<a href='#p{$p['id']}' class='plot" . ($mine ? ' ours' : ((int)$p['opens'] > 0 ? ' bids' : '')) . "'><circle cx='{$x}' cy='{$y}' r='" . ['poor' => 8, 'fair' => 12, 'good' => 16][$p['word']] . "'/><text x='{$x}' y='" . ($y + 32) . "'>" . e($p['name']) . '</text></a>';
        $reads = (int)$p['reads'];
        $mean = $reads ? (int)$p['total'] / $reads : 0;
        $asks = MCC_RIG_ASK[$p['word']];
        $wide = MCC_RIG_BLUR / sqrt(max(1, $reads));
        $list .= "<li id='p{$p['id']}'><div><b>" . e($p['name']) . "</b><small>The harbour says {$p['word']}. {$p['depth']} stages down.</small></div><div>" . ($reads ? ($mean < 40000 ? '<b>Next to nothing</b>' : '<b>' . number_format((int)round($mean * exp(-$wide), -4)) . ' to ' . number_format((int)round($mean * exp($wide), -4)) . ' barrels</b>') . "<small>From {$reads} " . ($reads === 1 ? 'reading' : 'readings') . '. Nobody else sees them</small>' : "<span class='quiet'>Not surveyed</span>") . "</div><div class='plot-do'>";
        if ($reads < MCC_RIG_SURVEY_MAX) {
            $list .= $form("<button class='ghost'>Survey, " . money_formatter(MCC_RIG_SURVEY) . '</button>', ['do' => 'survey', 'n' => $p['id']]);
        }
        if ($mine) {
            $list .= "<span class='tag gold'>Yours to drill</span>";
        } elseif ($p['bid'] !== null) {
            $list .= '<small>Your envelope: ' . money_formatter((int)$p['bid']) . '. Opened ' . date('D H:i', (int)$p['opens']) . '</small>';
        } elseif ($owner) {
            $list .= ((int)$p['opens'] === 0 ? $form("<button" . ($reads ? '' : " class='ghost'") . '>Lease now, ' . money_formatter((int)round($asks * MCC_RIG_NOW)) . '</button>', ['do' => 'lease', 'n' => $p['id']]) : '')
                . "<details class='bid' id='bid{$p['id']}'><summary>" . ((int)$p['opens'] > 0 ? (int)$p['bids'] . ((int)$p['bids'] === 1 ? ' envelope' : ' envelopes') . ' in, opened ' . date('D H:i', (int)$p['opens']) : 'Bid instead') . '</summary>' . $form("<label>At least " . money_formatter($asks) . " <input type='number' name='x' min='{$asks}' value='{$asks}' inputmode='numeric' /></label><button class='ghost'>Seal it</button>", ['do' => 'bid', 'n' => $p['id']]) . '</details>';
        }
        $list .= '</div></li>';
    }
    return $o . "<section><h4>The chart</h4><p>The same plots are open to every rig. The harbour&#39;s word is a rumour; a survey is a reading, and several are worth more than one. Pay for a lease at once, or seal a bid: the envelopes are opened " . MCC_RIG_BID_HOURS . " hours after the first, the highest wins, and everybody else has their money back.</p><div class='chart-wrap'>{$svg}</svg></div><ul class='plots'>{$list}</ul></section>";
}

function firm_tab_crew(array $c): string
{
    global $db;
    ['f' => $f, 'form' => $form, 'owner' => $owner, 'staff' => $staff] = $c;
    $k = MCC_FIRMS[$f['kind']];
    $places = firm_places($f['kind'], $f['size']);
    $asks = $db->all("SELECT `a`.*, `u`.`username`, `u`.`level`, `us`.`strength`, `us`.`agility`, `us`.`guard`, `us`.`labour`, `us`.`IQ`, COALESCE(`k`.`skill`, 0) AS `skill`, (SELECT COUNT(*) FROM `v4_firm_turns` AS `t` WHERE `t`.`userid` = `a`.`userid` AND `t`.`thanks` > 0) AS `stars`, (SELECT COUNT(DISTINCT `t`.`firm`) FROM `v4_firm_turns` AS `t` WHERE `t`.`userid` = `a`.`userid` AND `t`.`thanks` > 0) AS `by_firms` FROM `v4_firm_asks` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` INNER JOIN `userstats` AS `us` ON `us`.`userid` = `a`.`userid`
        LEFT JOIN `v4_firm_skill` AS `k` ON `k`.`userid` = `a`.`userid` AND `k`.`kind` = ? WHERE `a`.`firm` = ? ORDER BY `a`.`at` LIMIT 40", [$f['kind'], $f['id']]);
    $named = firm_hands($f);
    $today = firm_hands_today($f, array_count_values(array_column($staff, 'post')));
    $o = $named ? "<svg class='defs' aria-hidden='true'>" . hand_faces($f) . '</svg>' . firm_photograph($f) . hands_heard_html($f) . (($going = firm_thread_view($f)) === null ? '' : "<p class='note'>" . ui_icon('alert') . '<span><b>' . e($going['title']) . ".</b> <a href='business.php?f={$f['id']}#matter'>See to it</a></span></p>") : '';
    $o .= '<p>Every post is worked by somebody. Hired hands turn up without being asked and are paid the going rate. ' . ($named ? 'Somebody with a name can be worth a little more, and stays. A' : 'You can also hire people by name, from the bench below: they learn, they quarrel, and they stay. A') . ' player who knows the trade is worth up to ' . number_format(1.21 / MCC_FIRM_HAND, 1) . ' hired hands.</p>';
    $in = array_filter($asks, fn (array $a): bool => $a['side'] === 'asks');
    if ($in) {
        $o .= "<section><h4>Asking for a post</h4><ul class='people'>";
        foreach ($in as $a) {
            $p = $k['posts'][$a['post']];
            $o .= '<li>' . art_face_img((int)$a['userid'], 44) . "<div><a href='viewuser.php?u={$a['userid']}'><b>" . e($a['username']) . "</b></a><small>Level {$a['level']}. {$p[0]}, for " . money_formatter((int)$a['wage']) . ' a day</small><small>About ' . fv_quality(firm_quality((float)$a[$p[1]], $p[2], (int)$a['skill'], 0, false)) . ', where a hand costs ' . money_formatter($p[4]) . '</small>' . ((int)$a['stars'] > 0 ? '<small>' . ui_icon('star', 16) . ' Thanked ' . ((int)$a['stars'] === 1 ? 'once' : "{$a['stars']} times") . ' for their work' . ((int)$a['by_firms'] > 1 ? ", at {$a['by_firms']} companies" : '') . '</small>' : '') . "</div><div class='acts'>" . $form('<button>Take them on</button>', ['do' => 'hire', 'n' => $a['id'], 'x' => $a['wage']]) . $form("<button class='ghost'>No</button>", ['do' => 'drop', 'n' => $a['id']]) . '</div></li>';
        }
        $o .= '</ul></section>';
    }
    $o .= "<section><h4>Posts</h4><ul class='posts'>";
    foreach ($k['posts'] as $key => $p) {
        $here = array_filter($staff, fn (array $s): bool => $s['post'] === $key);
        $hands = $today['free'][$key];
        $ours = array_filter($named, fn (array $h): bool => $h['p'] === $key);
        $o .= "<li><div class='post'><b>{$p[0]}</b><small>" . ($p[1] === 'IQ' ? 'IQ' : ucfirst($p[1])) . ' suits it; ' . number_format($p[2]) . ' is plenty. ' . ($hands ? ($hands === 1 ? 'One hired hand' : "{$hands} hired hands") . ' at ' . money_formatter($p[4]) . ' a day' . ($here || $ours ? ' beside:' : '.') : 'No hired hands needed.') . '</small></div>';
        if ($here || $ours) {
            $o .= "<ul class='people'>";
            foreach ($here as $s) {
                $o .= '<li>' . art_face_img($s['userid'], 44) . "<div><a href='viewuser.php?u={$s['userid']}'><b>" . e($s['username']) . '</b></a>' . ($f['manager'] === $s['userid'] ? " <span class='tag gold'>Manager</span>" : '') . '<small>Worth ' . fv_quality($s['q']) . ". Knows {$s['skill']}% of the trade. " . money_formatter($s['wage']) . ' a day</small></div>'
                    . ($owner ? "<details id='s{$s['userid']}'><summary>Change</summary><div class='acts'>" . $form("<label>Raise to $<input type='number' name='x' min='" . ($s['wage'] + 1) . "' max='" . intdiv($p[4] * MCC_FIRM_WAGE_MAX, 100) . "' inputmode='numeric' /></label><button class='ghost'>Raise</button>", ['do' => 'raise', 'n' => $s['userid']])
                        . $form("<button class='ghost'>" . ($f['manager'] === $s['userid'] ? 'No longer manager' : 'Make them manager') . '</button>', ['do' => 'manager', 'n' => $f['manager'] === $s['userid'] ? 0 : $s['userid']]) . $form("<button class='danger'>Let them go</button>", ['do' => 'fire', 'n' => $s['userid']]) . '</div></details>' : '') . '</li>';
            }
            foreach ($ours as $h) {
                $o .= firm_hand_card($c, $h, in_array($h['id'], $today['learn'], true) ? 'learn' : 'work');
            }
            $o .= '</ul>';
        }
        $o .= '</li>';
    }
    $o .= '</ul></section>' . firm_turn_rack($c) . ($f['state'] === 'open' ? firm_bench_html($c, count($staff)) : '') . firm_crew_rest($c);
    $opts = [];
    foreach ($k['posts'] as $key => $p) {
        $opts[] = [$key, "{$p[0]}, a hand gets " . money_formatter($p[4]), false];
    }
    $first = array_values($k['posts'])[0];
    $o .= "<section><h4>Ask a player</h4><p class='quiet'>They see the post and the wage and say yes or no. Send new terms to somebody who works here to change theirs.</p>" . $form("<label>Name <input type='text' name='who' maxlength='25' autocomplete='off' /></label><label>Post " . fv_select('post', $opts, '', 'Post') . "</label><label>A day $<input type='number' name='x' min='1' value='" . (int)round($first[4] * 1.2) . "' inputmode='numeric' /></label><button>Send the terms</button>", ['do' => 'invite'], 'inline');
    foreach (array_filter($asks, fn (array $a): bool => $a['side'] === 'invited') as $a) {
        $o .= "<div class='row'><div><b>" . e($a['username']) . "</b><small>Has your terms: {$k['posts'][$a['post']][0]}, " . money_formatter((int)$a['wage']) . ' a day</small></div>' . $form("<button class='ghost'>Take them back</button>", ['do' => 'drop', 'n' => $a['id']]) . '</div>';
    }
    $o .= '</section>';
    if ($owner) {
        $o .= "<section><h4>The card in the window</h4><p class='quiet'>Say something and you are listed where people look for work. Leave it empty and you are not.</p>" . $form("<label class='wide'>What it says <input type='text' name='text' maxlength='160' value='" . e($f['hiring']) . "' /></label><button class='ghost'>Put it up</button>", ['do' => 'advert'], 'inline') . '</section>';
    }
    return $o;
}

function firm_tab_books(array $c): string
{
    global $db;
    $f = $c['f'];
    $today = firm_today();
    $rows = $db->all('SELECT * FROM `v4_firm_books` WHERE `firm` = ? AND `day` > ? ORDER BY `day`', [$f['id'], $today - 31]);
    $sum = ['one' => [], 'week' => [], 'month' => []];
    $net = [];
    foreach ($rows as $b) {
        $d = (int)$b['day'];
        if ($d < $today) {
            $net[$d] = firm_net($b);
        }
        foreach (MCC_FIRM_LINES as $l) {
            foreach (['one' => 1, 'week' => 7, 'month' => 30] as $w => $days) {
                if ($d < $today && $d >= $today - $days) {
                    $sum[$w][$l] = ($sum[$w][$l] ?? 0) + (int)$b[$l];
                }
            }
        }
    }
    $o = "<section><h4>Profit, night by night</h4>" . ($net ? fv_bars($net, $today - 1) . "<p class='axis'><span>" . firm_date($today - 30) . '</span><span>Best: ' . money_formatter(max(0, ...$net)) . '</span><span>Yesterday</span></p>' : "<p class='quiet'>The first books close at midnight.</p>") . '</section>';
    $line = function (string $text, string $key, int $sign = 0) use ($sum): string {
        $o = "<tr><td>{$text}</td>";
        foreach ($sum as $w => $s) {
            $n = $key === 'net' ? firm_net($s + array_fill_keys(MCC_FIRM_LINES, 0)) : (int)($s[$key] ?? 0);
            $o .= '<td>' . ($sign < 0 && $n !== 0 ? ($n > 0 ? '&minus;' : '+') . money_formatter(abs($n)) : ($n < 0 ? '&minus;' : '') . money_formatter(abs($n))) . '</td>';
        }
        return $o . '</tr>';
    };
    $o .= "<section><h4>Where it goes</h4><div class='scroll'><table class='table ledger'><tr><th>In and out</th><th>Yesterday</th><th>7 days</th><th>30 days</th></tr>" . $line('Sales', 'sales') . $line('Other money in', 'other') . $line('Goods', 'goods', -1) . $line('Wages, to players', 'wages', -1) . $line('Hired hands', 'hands', -1) . $line('Running it: advertising, insurance, shows', 'running', -1)
        . $line('Rent and licences', 'fees', -1) . $line('Upkeep', 'upkeep', -1) . $line('Losses and damage', 'losses', -1) . str_replace('<tr>', "<tr class='sum'>", $line('Profit', 'net')) . $line('Built', 'built', -1) . $line('Put in by the owner', 'put') . $line('Taken out by the owner', 'drawn', -1) . '</table></div></section>';
    $weeks = array_reverse($db->all('SELECT `week`, `sales`, `net`, `stars` FROM `v4_firm_weeks` WHERE `firm` = ? ORDER BY `week` DESC LIMIT 26', [$f['id']]));
    $o .= "<section><h4>Standing</h4><p class='quiet'>Every Sunday night the week is marked out of ten: profit against what a place this size should make, then your name, your crew and the state of the place. A good standing brings in trade.</p>";
    if ($weeks) {
        $o .= "<ol class='weeks'>";
        foreach ($weeks as $w) {
            $o .= "<li style='--v:" . (int)$w['stars'] * 10 . "%' title='" . money_formatter(abs((int)$w['net'])) . ((int)$w['net'] < 0 ? ' lost' : ' made') . "'><i></i><b>{$w['stars']}</b><small>" . firm_date((int)$w['week']) . '</small></li>';
        }
        $o .= '</ol>';
    }
    return $o . '</section>';
}

function firm_tab_trade(array $c, array $n): string
{
    global $db;
    ['f' => $f, 'form' => $form, 'owner' => $owner] = $c;
    $k = MCC_FIRMS[$f['kind']];
    $price = firm_prices();
    $deals = $n['papers'] < 1 ? [] : $db->all("SELECT `d`.*, `f`.`name` FROM `v4_firm_deals` AS `d` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = IF(`d`.`seller` = ?, `d`.`buyer`, `d`.`seller`) WHERE `d`.`state` = 'open' AND (`d`.`seller` = ? OR `d`.`buyer` = ?) ORDER BY `d`.`id`", [$f['id'], $f['id'], $f['id']]);
    $o = "<section><h4>Contracts</h4><p>Buy from whoever makes what you need, or sell to whoever needs what you make, and skip the city&#39;s cut. Whoever offers puts their side down first: goods or money are held until the other signs.</p>";
    foreach ($deals as $d) {
        $selling = (int)$d['seller'] === $f['id'];
        $ours = $selling === ((int)$d['by_seller'] === 1);
        $what = number_format((int)$d['qty']) . ' ' . MCC_FIRM_GOODS[$d['good']]['units'];
        $o .= "<div class='row'><div><b>" . ($selling ? "Sell {$what} to " : "Buy {$what} from ") . e($d['name']) . '</b><small>' . money_formatter((int)$d['total']) . ', which is ' . round((int)$d['total'] / max(1, (int)$d['qty'] * $price[$d['good']]) * 100) . '% of today&#39;s price. ' . ($ours ? 'Waiting for them' : 'Waiting for you') . ', until ' . date('D H:i', (int)$d['until']) . '</small></div>'
            . ($owner ? "<div class='acts'>" . ($ours ? '' : $form('<button>Sign</button>', ['do' => 'deal_take', 'n' => $d['id'], 'x' => $d['total']])) . $form("<button class='ghost'>" . ($ours ? 'Take it back' : 'Refuse') . '</button>', ['do' => 'deal_no', 'n' => $d['id']]) . '</div>' : '') . '</div>';
    }
    // who there is to deal with: those that make what is used here, and those that use what is made here
    $with = array_keys(array_filter(MCC_FIRMS, fn (array $x): bool => ($x['makes'] !== null && $x['makes'] === ($k['uses'][0] ?? '')) || ($k['makes'] !== null && ($x['uses'][0] ?? '') === $k['makes'])));
    $all = [...$with, $f['kind']];
    $near = $db->all("SELECT `id`, `name`, `kind`, `size`, `stars`, `price`, `rough`, `owner` FROM `v4_firms` WHERE `kind` IN (" . implode(',', array_fill(0, count($all), '?')) . ") AND `state` = 'open' AND `npc` = 0 AND `id` <> ? ORDER BY `pull` DESC LIMIT 60", [...$all, $f['id']]);
    $partners = array_filter($near, fn (array $x): bool => in_array($x['kind'], $with, true));
    if ($owner && $partners) {
        foreach (['sell' => $k['makes'], 'buy' => $k['uses'][0] ?? null] as $way => $good) {
            $opts = [];
            foreach ($partners as $p) {
                if ($good !== null && ($way === 'sell' ? (MCC_FIRMS[$p['kind']]['uses'][0] ?? '') : MCC_FIRMS[$p['kind']]['makes']) === $good) {
                    $opts[] = [$p['id'], e($p['name']) . ', ' . strtolower(MCC_FIRMS[$p['kind']]['name']), false];
                }
            }
            if (!$opts) {
                continue;
            }
            $g = MCC_FIRM_GOODS[$good];
            $many = $way === 'sell' ? max(1, intdiv((int)($f['st']['stock'][$good] ?? 0), 2)) : max(1, firm_goods_for($good, firm_gross($f) * $k['uses'][1]) * 3);
            $o .= $form("<label>" . ($way === 'sell' ? 'Sell to ' : 'Buy from ') . fv_select('k', $opts, '', 'Company') . "</label><label>" . ucfirst($g['units']) . " <input type='number' name='n' min='1' value='{$many}' inputmode='numeric' /></label><label>Price for the lot, $<input type='number' name='x' min='1' value='" . (int)round($many * $price[$good]) . "' inputmode='numeric' /></label><button>Send the contract</button><small class='quiet'>Today a {$g['unit']} is $" . number_format($price[$good], 2) . '. A contract can be from ' . MCC_DEAL_BAND[0] . '% to ' . MCC_DEAL_BAND[1] . '% of that.</small>', ['do' => 'deal'], 'inline');
        }
    } elseif (!$with) {
        $o .= "<p class='quiet'>Nobody makes what you need but the city, and nobody needs what you make.</p>";
    } elseif (!$partners) {
        $o .= "<p class='quiet'>There is nobody to deal with yet. " . implode(' and ', array_map(fn (string $x): string => 'A ' . strtolower(MCC_FIRMS[$x]['name']), array_slice($with, 0, 2))) . ' would do.</p>';
    }
    $o .= "</section><section><h4>Rivals</h4><p>Everybody in your trade is after the same customers. More of them, or bigger ones, and there is less for each; a better name, price and place takes more of what there is.</p>";
    $rivals = array_filter($near, fn (array $x): bool => $x['kind'] === $f['kind']);
    if ($rivals) {
        $o .= "<ul class='rivals'>";
        foreach (array_slice($rivals, 0, 12) as $x) {
            $o .= "<li><div><a href='firms.php?f={$x['id']}'><b>" . e($x['name']) . "</b></a><small>Size {$x['size']}, standing {$x['stars']}" . ($k['shop'] ? ", price {$x['price']}" : '') . ((int)$x['rough'] ? '. Plays rough' : '') . '</small></div>';
            if ($owner && $f['rough'] && (int)$x['rough'] && (int)$x['owner'] !== $f['owner']) {
                $o .= "<div class='acts'>" . $form("<button class='danger'>Send men round, " . money_formatter((int)round(firm_gross($f) * MCC_HIT_COST / 100)) . '</button>', ['do' => 'hit', 'n' => $x['id']]) . $form("<label>Price, $<input type='number' name='x' min='1' value='" . (int)round(MCC_FIRMS[$x['kind']]['gross'] * firm_scale((int)$x['size']) * 0.25) . "' inputmode='numeric' /></label><button class='ghost'>Offer a quiet week</button>", ['do' => 'guard', 'n' => $x['id']]) . '</div>';
            }
            $o .= '</li>';
        }
        $o .= '</ul>';
    } else {
        $o .= "<p class='quiet'>You have the trade to yourself.</p>";
    }
    if ($owner) {
        $guard = firm_guard($f);
        $o .= '</section><section><h4>Playing rough</h4><p>' . ($f['rough'] ? 'You are in it. Your trade is 5% better for the company you keep. Rivals who are in it too can send men round, once in ' . MCC_HIT_DAYS . ' days at most: it costs you up to ' . money_formatter((int)round(firm_gross($f) * MCC_HIT_DAMAGE[0] / 100)) . ' and a thin day or two. Insurance pays its share, and nothing you built is touched.'
            : 'Nobody can touch your company, because you have not asked for trouble. If you do, trade is 5% better, and rivals who have asked too can break your windows as you can break theirs. It is never more than half a day&#39;s takings, and insurance pays its share.') . '</p>'
            . ($guard !== null ? '<p>' . ui_icon('shield', 18) . ' ' . e($guard['name']) . ' is keeping the peace until ' . date('D j M', (int)$guard['until']) . '.</p>' : '') . $form("<button class='ghost'>" . ($f['rough'] ? 'Get out of it' : 'Get into it') . '</button>', ['do' => 'rough', 'n' => $f['rough'] ? 0 : 1]);
        foreach ($f['rough'] && $n['guards'] > 0 ? $db->all('SELECT `g`.*, `f`.`name` FROM `v4_firm_guards` AS `g` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `g`.`by_firm` WHERE `g`.`on_firm` = ? AND `g`.`until` > ?', [$f['id'], time()]) : [] as $g) {
            $o .= "<div class='row'><div><b>" . e($g['name']) . ' offers you a quiet week</b><small>They cannot touch you, and others find it harder.</small></div>' . $form('<button>Pay ' . money_formatter((int)$g['price']) . '</button>', ['do' => 'guard_take', 'n' => $g['by_firm'], 'x' => $g['price']]) . '</div>';
        }
    }
    return $o . '</section>';
}

function firm_tab_office(array $c): string
{
    global $db;
    ['f' => $f, 'form' => $form, 'owner' => $owner] = $c;
    if (!$owner) {
        return "<p>This is the owner&#39;s desk. You run the floor; the money, the building and the papers are theirs.</p>";
    }
    $k = MCC_FIRMS[$f['kind']];
    $o = "<section><h4>Build</h4><p class='quiet'>Paid from the till, and there the same day.</p><ul class='builds'>";
    foreach (['size' => [$k['size'], 'Trade for ' . round(MCC_FIRM_SIZE_GAIN * 100) . '% of a first size more, and the costs to go with it', $f['size'], MCC_FIRM_SIZE_MAX], 'wa' => [$k['works']['a'][0], $k['works']['a'][1], $f['wa'], 3], 'wb' => [$k['works']['b'][0], $k['works']['b'][1], $f['wb'], 3]] as $what => [$name, $does, $at, $max]) {
        $cost = firm_build_price($f, $what);
        $o .= "<li><div><b>{$name}</b><small>{$does}.</small><small>" . ($what === 'size' ? "Size {$at} of {$max}" : ($at ? "Step {$at} of {$max}" : "None yet, of {$max} steps")) . '</small></div>' . ($cost === null ? "<span class='tag good'>Finished</span>" : $form("<button class='" . ($f['till'] >= $cost ? '' : 'ghost') . "'>" . money_formatter($cost) . '</button>', ['do' => 'build', 'k' => $what])) . '</li>';
    }
    $o .= '</ul></section>';
    if ($k['wash']) {
        $opts = [];
        foreach (MCC_FIRM_WASH as $i => $w) {
            $opts[] = [$i, $w[0] . ($w[1] > 0 ? ': about ' . money_formatter((int)round(firm_gross($f) * $w[1])) . " a day, {$w[2]} attention" : ''), false];
        }
        $o .= "<section><h4>The other books</h4><p>Money that needs a history can be given one here, for a cut. Every day of it draws attention, which fades by " . MCC_FIRM_CALM . ' a day; over ' . MCC_FIRM_AUDIT[0] . " the taxman may come, take most of what you made this way, and shut you for a day.</p><div class='gauges'><div><span>Attention</span><span class='bar' style='--v:" . intdiv($f['heat'], 10) . '%;--c:' . ($f['heat'] > MCC_FIRM_AUDIT[0] * 10 ? 'var(--bad)' : 'var(--good)') . "'><i></i></span><b>" . intdiv($f['heat'], 10) . ' of 100</b></div></div>' . $form(fv_select('n', $opts, $f['wash'], 'How much') . "<button class='ghost'>Pass the word</button>", ['do' => 'wash'], 'inline') . '</section>';
    }
    $offers = $db->all("SELECT `o`.*, `u`.`username` FROM `v4_firm_offers` AS `o` INNER JOIN `users` AS `u` ON `u`.`userid` = `o`.`buyer` WHERE `o`.`firm` = ? AND `o`.`state` = 'open' ORDER BY `o`.`amount` DESC LIMIT 20", [$f['id']]);
    $o .= "<section><h4>Sell the company</h4><p>Name a price and it is listed. Whoever wants it puts the money down before you hear of it, and it is held until you answer. The buyer takes the place, the machines, the goods and the people; you keep what is in the till.</p>";
    foreach ($offers as $x) {
        $o .= "<div class='row'><div><b>" . money_formatter((int)$x['amount']) . "</b><small>From <a href='viewuser.php?u={$x['buyer']}'>" . e($x['username']) . '</a>, good until ' . date('D H:i', (int)$x['until']) . "</small></div><div class='acts'>" . $form('<button>Sell to them</button>', ['do' => 'offer_take', 'n' => $x['id'], 'x' => $x['amount']]) . $form("<button class='ghost'>Refuse</button>", ['do' => 'offer_no', 'n' => $x['id']]) . '</div></div>';
    }
    $o .= $form("<label>Asking $<input type='number' name='n' min='0' value='" . ($f['ask'] ?: firm_worth($f)) . "' inputmode='numeric' /></label><button class='ghost'>" . ($f['ask'] ? 'Change the price' : 'Put it on the market') . '</button>', ['do' => 'forsale'], 'inline') . ($f['ask'] ? $form("<button class='ghost'>Take it off the market</button>", ['do' => 'forsale', 'n' => 0]) : '')
        . "<p class='quiet'>What has been built here cost " . money_formatter(firm_worth($f)) . ' in all.</p></section>';
    $o .= "<section><h4>The sign</h4>" . $form("<label>Name <input type='text' name='name' maxlength='30' value='" . e($f['name']) . "' /></label><button class='ghost'>Repaint it</button>", ['do' => 'rename'], 'inline') . '</section>';
    return $o . "<details class='end' id='end'><summary>Close down for good</summary><p>Everybody is paid to the hour. You get the till, and " . money_formatter(firm_close_value($f)) . ' for the place: ' . MCC_FIRM_CLOSE_PERCENT . '% of what was built, and something for the store.' . ((int)($f['st']['arrears'] ?? 0) > 0 ? ' The rent that is behind, ' . money_formatter((int)$f['st']['arrears']) . ', comes out of that first.' : '') . ' Selling it usually pays better.</p>' . $form("<label class='tick'><input type='checkbox' name='sure' value='1' /> I mean it</label><button class='danger'>Close it</button>", ['do' => 'close']) . '</details>';
}
