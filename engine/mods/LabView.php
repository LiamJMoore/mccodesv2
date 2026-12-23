<?php
declare(strict_types=1);
/** LMCodes: the three rooms of lab.php: the floor, the shelf and the schoolroom. $x is what the page has worked out already. */
function lab_money(int|float $n): string
{
    return ($n < 0 ? '&minus;' : '') . '$' . number_format(abs($n));
}

function lab_days(int $n): string
{
    return $n === 1 ? '1 day' : "{$n} days";
}

/* ---- the floor ---- */
function lab_floor_view(array $L, array $models, array $lets, array $x): string
{
    ['form' => $form, 'today' => $today, 'temp' => $temp, 'price' => $price, 'cap' => $cap, 'free' => $free] = $x;
    $place = MCC_LAB_PLACES[$L['place']];
    $cool = MCC_LAB_COOL[$L['cool']];
    $over = lab_over($L, $temp);
    $holds = $cool['holds'] + ($L['night'] > 0 ? 2 : 0);
    $kw = $L['till'] < 0 ? 0 : lab_kw($L, $temp);
    $racks = lab_racks($L);
    $o = "<div class='hallwrap'>" . lab_hall($L, $today, $temp, $x['now']) . '</div>';
    $o .= "<dl class='board'><div><dt>thrums a day</dt><dd>" . number_format($cap) . '</dd></div><div><dt>of them free</dt><dd' . ($free > 0 ? " class='gold'" : '') . '>' . number_format($free) . '</dd></div><div><dt>drawing now</dt><dd>' . ($kw >= 1000 ? number_format($kw / 1000, 1) . ' MW' : number_format($kw) . ' kW')
        . '</dd></div><div><dt>a day of that, at ' . lab_money($price) . ' a MWh</dt><dd>' . lab_money($kw * 24 / 1000 * $price) . '</dd></div><div><dt>outside; it can hold ' . $holds . '</dt><dd' . ($over > 0 ? " class='hot'" : '') . '>' . round($temp) . '&deg;</dd></div></dl>';
    if ($over > 0) {
        $o .= "<p class='note'>" . ui_icon('heat') . '<span>It is too warm for what you have. While it is, the machines run ' . round(100 - 100 * lab_pace($over)) . '% slow and wear faster.</span></p>';
    }

    // who has the machines
    $parts = [];
    $tones = ['#5AA9D6', '#8FC7E8', '#3F7E9E', '#7FB0A0', '#A8C5DA', '#55808C'];
    foreach ($lets as $i => $l) {
        $c = lab_words('customers')[$l['who']] ?? ['A customer', '', ''];
        $parts[] = [$l['thrums'], $tones[$i % 6], e($c[0]), lab_days($l['days_left']) . ', ' . ($c[1] === 'end' ? lab_money($l['held']) . ' so far, paid at the end' : lab_money(lab_let_pay($l['thrums'], $l['rate'])) . ' a day')];
    }
    foreach ($models as $m) {
        if ($m['state'] === 'training') {
            $parts[] = [$m['thrums'], '#E3B53A', e($m['name']) . ' is learning', lab_days($m['days_left']) . ' to go'];
        }
    }
    if ($free > 0) {
        $parts[] = [$free, '#2E2E33', 'Not booked', 'goes at midnight to whoever wants it, for ' . lab_money($free / 10 * MCC_LAB_RATE * MCC_LAB_SPILL)];
    }
    $all = max(1, array_sum(array_column($parts, 0)));
    $o .= "<div class='two wide'><section><h4>Who has the machines</h4><div class='share' aria-hidden='true'>" . implode('', array_map(fn (array $p): string => "<i style='flex-grow:" . round(1000 * $p[0] / $all) . ";background:{$p[1]}'></i>", $parts)) . "</div><ul class='tenants'>"
        . implode('', array_map(fn (array $p): string => "<li><i style='background:{$p[1]}'></i><b>{$p[2]}</b><small>" . number_format($p[0]) . " thrums, {$p[3]}</small></li>", $parts)) . ($parts ? '' : "<li class='quiet'>There is nothing in here that can be let.</li>") . '</ul>';
    $o .= "<p class='quiet'>A thrum is a tenth of what the newest rack does in a day, and always will be. It is the trade's one joke: stand still and you have fewer of them.</p></section>";

    // the till
    $o .= "<section class='till'><h4>The till</h4><b class='sum'>" . lab_money($L['till']) . '</b>' . $form("<label for='lab-sum'>Dollars</label><input id='lab-sum' type='number' name='sum' min='1' inputmode='numeric' required /><button name='do' value='take' class='ghost'>Take out</button><button name='do' value='put' class='ghost'>Put in</button>", [], 'inline')
        . "<p class='quiet'>Days are paid from here at midnight: rent " . lab_money($place['rent']) . ', people ' . lab_money($place['wage'] * ((int)($L['night'] > 0) + (int)($L['lead'] > 0) + (int)($L['sales'] > 0))) . (function_exists('meter_use') ? '. The power goes on your meter' : ', and the power') . '. If it runs dry the lights go off until you put more in.</p></section></div>';

    // customers
    $o .= '<h4>At the door today</h4>';
    $offers = lab_offers($L, $today, $lets);
    if ($racks === 0) {
        $o .= "<p class='quiet'>They have looked in at the window, seen an empty floor and gone away again.</p>";
    } elseif (!$offers) {
        $o .= "<p class='quiet'>You have seen to everybody. There will be more tomorrow.</p>";
    }
    $ways = ['' => '', 'end' => 'Pays at the end. One in twelve does not', 'hard' => 'Runs them hot: nearly double the wear', 'shady' => 'The law would like to know: five points of heat'];
    $o .= "<ul class='door'>";
    foreach ($offers as $i => $c) {
        $o .= '<li><div><b>' . e($c['name']) . '</b><p>' . e($c['line']) . '</p>' . ($c['way'] !== '' ? "<small class='way'>" . ui_icon(['end' => 'clock', 'hard' => 'heat', 'shady' => 'eye'][$c['way']], 15) . " {$ways[$c['way']]}</small>" : '') . "</div><div class='deal'><strong>" . lab_money($c['pay']) . '<span> a day</span></strong><small>' . lab_days($c['days']) . ', ' . number_format($c['thrums']) . ' thrums, ' . ($c['rate'] >= 118 ? 'a very good price' : ($c['rate'] >= 103 ? 'a fair price' : ($c['rate'] >= 92 ? 'a little under the usual' : 'mean'))) . '</small></div>'
            . $form("<button class='" . ($c['thrums'] > $free ? 'ghost' : '') . "'" . ($c['thrums'] > $free || $L['till'] < 0 ? ' disabled' : '') . '>' . ($c['thrums'] > $free ? 'Not enough free' : 'Let them in') . '</button>', ['do' => 'let', 'slot' => $i]) . '</li>';
    }
    $o .= '</ul>';

    // the racks
    $gen = lab_gen($today);
    $left = MCC_LAB_AGE - (($today - MCC_LAB_FROM) % MCC_LAB_AGE);
    $o .= "<h4 id='racks'>The racks</h4><p>The <b>" . lab_gen_name($gen) . '</b> is the newest there is. The <b>' . lab_gen_name($gen + 1) . "</b> comes out in <b>" . lab_days($left) . '</b>, and on that morning everything you own does a quarter less.</p>';
    if ($L['racks']) {
        $o .= "<table class='table racks'><thead><tr><th>Yours</th><th>Each brings</th><th>Each draws</th><th>Wear</th><th></th></tr></thead><tbody>";
        foreach ($L['racks'] as $g => [$n, $worn, $on]) {
            $t = lab_rack_thrums($g, $today) * (1 - $worn / 20000);
            [$in, $out] = [$t / 10 * MCC_LAB_RATE, MCC_LAB_KW * 24 / 1000 * (1 + lab_extra($L['cool'], $temp) / 100) * $price];
            $o .= "<tr" . ($on ? '' : " class='off'") . "><td><b>{$n} " . lab_gen_name($g) . '</b><small>' . number_format($t, 1) . ' thrums each' . ($on ? '' : ', asleep') . '</small></td><td>' . lab_money($in) . '<small>a day, let at the usual price</small></td><td' . ($out > $in ? " class='hot'" : '') . '>' . lab_money($out) . '<small>of power' . ($out > $in ? ', more than it brings' : '') . "</small></td><td class='worn'><span class='bar' style='--v:" . round($worn / 100) . '%;--c:' . ($worn >= MCC_LAB_BREAK ? 'var(--bad)' : ($worn > 3000 ? 'var(--warn)' : 'var(--good)')) . "'><i></i></span><small>" . round($worn / 100) . '%' . ($worn >= MCC_LAB_BREAK ? ', and may give out' : '') . "</small></td><td><div class='acts'>"
                . $form("<button class='ghost'>" . ($on ? 'Put to sleep' : 'Wake') . '</button>', ['do' => 'switch', 'gen' => $g]) . $form("<input type='number' name='n' value='1' min='1' max='{$n}' aria-label='How many " . lab_gen_name($g) . " to sell' /><button class='ghost'>Sell at " . lab_money(lab_rack_resale($g, $worn, $today)) . '</button>', ['do' => 'sell', 'gen' => $g], 'inline') . '</div></td></tr>';
        }
        $o .= '</tbody></table>';
        $sum = lab_service($L, $today);
        $o .= $form("<div><b>A service</b><small>New fans, new paste, the dust taken out. Worn racks do less, down to half, and over " . MCC_LAB_BREAK / 100 . "% they start to give out.</small></div><button class='ghost'" . ($sum < 1 ? ' disabled' : '') . '>' . ($sum < 1 ? 'Nothing wants doing' : 'All of them for ' . lab_money($sum)) . '</button>', ['do' => 'service'], 'row');
    }
    $room = $place['racks'] - $racks;
    $o .= "<div class='shop'>";
    foreach (lab_shop($today) as $i => [$g, $worn]) {
        $p = lab_rack_price($g, $today);
        $o .= "<div><b>" . lab_gen_name($g) . '</b><small>' . ['The newest', 'Second-hand, a little worn', 'Third-hand, and it knows it'][$i] . '. ' . number_format(lab_rack_thrums($g, $today) * (1 - $worn / 20000), 1) . " thrums, the same power as any other.</small><strong>" . lab_money($p) . '</strong>'
            . $form("<input type='number' name='n' value='" . min(max(1, $room), 1) . "' min='1' max='" . max(1, $room) . "' aria-label='How many " . lab_gen_name($g) . " to buy' /><button" . ($room < 1 ? ' disabled' : ($i ? " class='ghost'" : '')) . '>' . ($room < 1 ? 'No room' : 'Buy') . '</button>', ['do' => 'buy', 'gen' => $g], 'inline') . '</div>';
    }
    $o .= "</div><p class='quiet'>Room for {$room} more of {$place['racks']}.</p>";

    // people, and the building
    $o .= '<h4>The people</h4><div class=\'posts\'>';
    foreach (MCC_LAB_POSTS as $post => $p) {
        $who = lab_words($post);
        $o .= "<section><h5>{$p['name']}</h5><small>{$p['what']}. " . lab_money($place['wage']) . ' a day.</small>';
        if ($L[$post] > 0) {
            [$name, $line] = $who[($L[$post] - 1) % 3];
            $o .= '<p><b>' . e($name) . '</b> ' . e($line) . '</p>' . $form("<button class='ghost'>Let them go</button>", ['do' => 'staff', 'post' => $post, 'who' => 0]);
        } else {
            $o .= $form(implode('', array_map(fn (int $i, array $w): string => "<button class='pickone' name='who' value='" . ($i + 1) . "'><b>" . e($w[0]) . '</b><small>' . e($w[1]) . '</small></button>', array_keys($who), $who)), ['do' => 'staff', 'post' => $post]);
        }
        $o .= '</section>';
    }
    $o .= '</div><h4>The building</h4>';
    foreach (MCC_LAB_COOL as $i => $c) {
        $has = $i === $L['cool'];
        $o .= $form("<div><b>{$c['name']}</b><small>{$c['what']}. Holds up to {$c['holds']} degrees outside; {$c['extra']}% more power than the machines alone.</small></div>" . ($has ? "<span class='tag gold'>In place</span>" : ($i < $L['cool'] ? "<span class='tag'>You have better</span>" : "<button class='ghost'>" . lab_money($c['price'] * $place['racks']) . '</button>')), ['do' => 'cool', 'to' => $i], 'row');
    }
    $to = MCC_LAB_PLACES[$L['place'] + 1] ?? null;
    if ($to !== null) {
        $o .= $form("<div><b>{$to['name']}</b><small>{$to['what']} {$to['racks']} racks, {$to['shelf']} models on the shelf, " . lab_money($to['rent']) . ' a day in rent, and people there cost ' . lab_money($to['wage']) . '. ' . ($L['cool'] > 0 ? 'The cooling stays behind: it is part of this building.' : 'You start there with fans.') . "</small></div><button class='" . ($x['level'] >= $to['level'] && $room < 1 ? '' : 'ghost') . "'" . ($x['level'] < $to['level'] ? ' disabled' : '') . '>' . ($x['level'] < $to['level'] ? "At level {$to['level']}" : 'Move for ' . lab_money($to['price'])) . '</button>', ['do' => 'place'], 'row');
    }
    return $o . lab_diary($L);
}

/** The last days' books, and what was written beside them. */
function lab_diary(array $L): string
{
    $o = "<h4>The night book</h4>" . ($L['diary'] ? "<ol class='diary'>" : "<p class='quiet'>Nothing in it yet. The first line is written at midnight.</p>");
    foreach ($L['diary'] as $b) {
        $n = fn (string $k): int => (int)($b[$k] ?? 0);
        $in = $n('let') + $n('spill') + $n('hire');
        $out = $n('rent') + $n('staff') + $n('power');
        $o .= '<li><time>' . firm_date($n('d'), 'D j M') . '</time><div>';
        if (empty($b['dark'])) {
            $o .= "<p class='sums'><b class='" . ($in >= $out ? 'up' : 'down') . "'>" . ($in >= $out ? '+' : '') . lab_money($in - $out) . '</b><small>' . implode(', ', array_filter([$n('let') ? 'let ' . lab_money($n('let')) : '', $n('hire') ? 'models ' . lab_money($n('hire')) : '', $n('spill') ? 'odds and ends ' . lab_money($n('spill')) : '', 'power ' . lab_money(-$n('power')) . (!empty($b['meter']) ? ' on your meter' : ''), 'rent and people ' . lab_money(-$n('rent') - $n('staff')), $n('t') . '&deg; at three'])) . '</small></p>';
        } elseif ($n('dark') === 1) {
            $o .= "<p class='sums'><b>Dark</b><small>The lights were off. Nothing earned, nothing owed.</small></p>";
        }
        foreach ((array)($b['notes'] ?? []) as $s) {
            $o .= '<p>' . e(is_string($s) ? $s : '') . '</p>';
        }
        $o .= '</div></li>';
    }
    return $o . ($L['diary'] ? '</ol>' : '');
}

/* ---- the shelf ---- */
function lab_shelf_view(array $L, array $models, array $x): string
{
    global $db;
    ['form' => $form, 'today' => $today, 'userid' => $userid] = $x;
    $shelf = MCC_LAB_PLACES[$L['place']]['shelf'];
    $o = "<p class='lede'>" . count($models) . " of {$shelf} places on the shelf. A finished model is fresh for " . MCC_LAB_FRESH[0] . ' days, then loses ' . MCC_LAB_FRESH[1] . '% of its fee a day. A client keeps the terms they agreed, so hire it out while it still knows what year it is.</p>';
    if (!$models) {
        return $o . "<p>Nothing on it but a ring where somebody stood a mug. <a class='btn' href='lab.php?t=train'>Teach one something</a></p>";
    }
    $known = lab_known($userid);
    $busy = array_filter(array_column($models, 'client'));
    $firms = $db->all("SELECT `id`, `name` FROM `v4_firms` WHERE `owner` = ? AND `state` = 'open' ORDER BY `class`, `id` LIMIT 3", [$userid]);
    $f = null;
    $asked = in_int('m', 0, $_GET);
    $q = in_choice('q', array_keys(MCC_LAB_QUESTIONS), '', $_GET);
    foreach ($models as $m) {
        $fresh = lab_fresh($m, $today);
        $t = MCC_LAB_TRADES[$m['trade']];
        $o .= "<article class='model' id='m{$m['id']}'><div class='mug'>" . lab_face($m, $today, 128) . '<small>' . number_format($m['done'] / 10, 1) . ' rack-days, ' . strtolower(MCC_LAB_CLASSES[lab_class($m['done'])]) . "</small></div><div class='body'><h4>" . e($m['name']) . "</h4><p class='kind'>" . ui_icon($t['icon'], 16) . " {$t['name']}. " . MCC_LAB_MANNERS[$m['manner']]['name'] . '. Read: ' . strtolower(MCC_LAB_SOURCES[$m['source']]['name']) . '.' . ($m['up'] > 0 && $m['up_until'] >= $today ? " <span class='tag gold'>+{$m['up']}% this week, from the bench</span>" : '') . '</p>';
        if ($m['state'] === 'training') {
            $o .= "<p><b>" . lab_days($m['days_left']) . '</b> of lessons left, with ' . number_format($m['thrums']) . ' thrums. ' . ($L['till'] < 0 ? 'It is sitting in the dark, waiting.' : 'It should come out at between ' . max(10, $m['skill'] - 5) . ' and ' . min(97, $m['skill'] + 5) . ' marks.') . '</p></div></article>';
            continue;
        }
        $o .= "<dl class='facts'><div><dt>marks of a hundred</dt><dd>{$m['skill']}</dd></div><div><dt>fresh</dt><dd" . ($fresh < 60 ? " class='hot'" : '') . ">{$fresh}%</dd></div><div><dt>chance of a mistake, a day</dt><dd>" . round(100 * lab_slip($m)) . '%</dd></div><div><dt>earned</dt><dd>' . lab_money($m['earned']) . '</dd></div></dl>';
        $o .= "<ul class='habits'>" . implode('', array_map(fn (array $b): string => '<li>' . e($b[0]) . (($w = implode(', ', array_filter([$b[1] ? ($b[1] > 0 ? '+' : '&minus;') . abs($b[1]) . '% pay' : '', $b[2] ? abs($b[2]) . '% ' . ($b[2] > 0 ? 'more' : 'fewer') . ' mistakes' : '']))) !== '' ? " <small>{$w}</small>" : '') . '</li>', lab_habits($m))) . '</ul>';
        // asking it things
        $o .= "<details class='more'" . ($asked === $m['id'] ? ' open' : '') . "><summary>Ask it something</summary><div class='qs'>" . implode('', array_map(fn (string $k): string => "<a href='lab.php?t=models&amp;m={$m['id']}&amp;q={$k}#m{$m['id']}'" . ($asked === $m['id'] && $q === $k ? " aria-current='true'" : '') . '>' . e(lab_question($k, $m, $today)) . '</a>', array_keys(MCC_LAB_QUESTIONS))) . '</div>';
        if ($asked === $m['id'] && $q !== '') {
            $f ??= ['temp' => (int)round($x['temp']), 'price' => $x['price'], 'level' => $x['level'], 'name' => $x['name'], 'bars' => $q === 'bars' ? (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `jail` > 0') : 0];
            $a = lab_answer($m, $q, $today, $f);
            $o .= '<blockquote>' . e($a['said']) . "</blockquote><p class='so " . ($a['right'] ? 'up' : 'down') . "'>" . ui_icon($a['right'] ? 'check' : 'ban', 16) . ' ' . ($a['right'] ? 'And it is so.' : 'It is not so. ' . e($a['so'])) . '</p>';
        }
        $o .= '</details>';
        if ($m['state'] === 'hired') {
            $own = $m['client'] === 'own';
            $c = lab_words('clients')[$m['client']] ?? null;
            $where = $own ? 'your own company' : ($c !== null && $c['link'] !== '' ? "<a href='{$c['link']}'>" . e($c['name']) . '</a>' : e($c['name'] ?? 'a client'));
            $o .= "<div class='job'><div><b>At work for {$where}</b><small>" . lab_days($m['days_left']) . ' more' . ($own ? '. The place counts as minded, whoever is there' : ' at ' . lab_money($m['fee']) . ' a day') . ". Mistakes: {$m['strikes']}. " . ($own ? '' : 'Their patience: ' . lab_patience($m) . '. ') . '</small></div>' . $form("<button class='ghost'>Call it back</button>", ['do' => 'back', 'id' => $m['id']]) . '</div>';
        } elseif ($m['state'] === 'shelf') {
            if ($fresh < MCC_LAB_FRESH[2]) {
                $o .= "<p class='down'>Nobody will hire it now. It speaks warmly of things that have closed.</p>";
            } else {
                $o .= "<ul class='clients'>";
                foreach (lab_words('clients') as $k => $c) {
                    $fee = lab_fee($m, $k, $today, $known[$k] ?? null);
                    if ($fee === null) {
                        continue;
                    }
                    $no = (int)($known[$k]['sour'] ?? 0) > $today ? 'Not until ' . firm_date((int)$known[$k]['sour'], 'j M') : (in_array($k, $busy, true) ? 'Has one of yours' : '');
                    $o .= '<li><div><b>' . e($c['name']) . '</b><p>' . e($c['line']) . '</p><small>Forgives ' . ($c['patience'] + ($m['manner'] === 'sweet' ? 1 : 0) - 1) . ' mistakes' . ($c['likes'] === $m['manner'] ? '. Likes its manner' : ($c['hates'] === $m['manner'] ? '. Cannot stand its manner' : '')) . (($known[$k]['days'] ?? 0) >= 7 ? '. Has been glad of you before' : '') . "</small></div><div class='deal'><strong>" . lab_money($fee) . '<span> a day</span></strong><small>for ' . lab_days($c['days']) . '</small></div>'
                        . $form("<button" . ($no !== '' ? " class='ghost' disabled" : '') . '>' . ($no !== '' ? $no : 'Hire it out') . '</button>', ['do' => 'hire', 'id' => $m['id'], 'client' => $k]) . '</li>';
                }
                $o .= '</ul>';
                if ($firms && !in_array('own', $busy, true)) {
                    $o .= $form("<label for='mind{$m['id']}'>Or have it mind your own company for a week</label><select id='mind{$m['id']}' name='firm'>" . implode('', array_map(fn (array $c): string => "<option value='{$c['id']}'>" . e($c['name']) . '</option>', $firms)) . "</select><button class='ghost'>Give it the keys</button><small>No fee. Nobody there will notice that you are away.</small>", ['do' => 'mind', 'id' => $m['id']], 'inline mind');
                }
            }
            $o .= $form("<button class='linkish'>Switch it off for good</button>", ['do' => 'gone', 'id' => $m['id']], 'off');
        }
        $o .= '</div></article>';
    }
    return $o;
}

/* ---- the schoolroom ---- */
function lab_train_view(array $L, array $models, array $x): string
{
    ['form' => $form, 'today' => $today, 'cap' => $cap, 'free' => $free] = $x;
    if (count($models) >= MCC_LAB_PLACES[$L['place']]['shelf']) {
        return "<p>The shelf is full. One of them has to go before there is room for another. <a class='btn' href='lab.php?t=models'>Look at them</a></p>";
    }
    $names = lab_words('names');
    $was = ['source' => in_choice('source', array_keys(MCC_LAB_SOURCES), 'press', $_POST), 'trade' => in_choice('trade', array_keys(MCC_LAB_TRADES), 'words', $_POST), 'manner' => in_choice('manner', array_keys(MCC_LAB_MANNERS), 'plain', $_POST), 'days' => in_int('days', 5, $_POST), 'share' => in_int('share', 50, $_POST), 'name' => in_str('name', 24, $names[lab_hash("name|{$L['userid']}|" . $L['ver'], count($names))], $_POST)];
    $pick = fn (string $of, string|int $k, string $name, string $what, string $note = ''): string => "<label class='pick'><input type='radio' name='{$of}' value='{$k}'" . ((string)$was[$of] === (string)$k ? ' checked' : '') . " required /><span><b>{$name}</b><small>{$what}</small>" . ($note !== '' ? "<em>{$note}</em>" : '') . '</span></label>';
    $o = "<p class='lede'>A model is what it has read, how long it read for, and how it was taught to say so. Next week the bench asks about <b>" . strtolower($x['theme']) . '</b>.</p>';
    $f = "<fieldset class='wide'><legend>What is it to read?</legend>";
    foreach (['bought' => 'Bought', 'borrowed' => 'Borrowed', 'doubtful' => 'Doubtful'] as $kind => $title) {
        $f .= "<div class='kindof k-{$kind}'><h5>{$title}</h5>";
        foreach (MCC_LAB_SOURCES as $k => $s) {
            if ($s['kind'] !== $kind) {
                continue;
            }
            $fav = implode(' and ', array_map(fn (string $t): string => strtolower(MCC_LAB_TRADES[$t]['name']), array_keys($s['fav'])));
            $f .= $pick('source', $k, $s['name'], $s['what'], implode('. ', array_filter([$s['cost'] ? $s['cost'] . '% of the machine time' : 'Free', $fav !== '' ? 'Best for ' . $fav : '', $s['claim'] ? $s['claim'] . '% chance of a letter about it' . ($L['lead'] > 0 ? ', halved by your teacher' : '') : ''])));
        }
        $f .= '</div>';
    }
    $f .= "</fieldset><fieldset><legend>For what trade?</legend>" . implode('', array_map(fn (string $k, array $t): string => $pick('trade', $k, $t['name'], $t['what']), array_keys(MCC_LAB_TRADES), MCC_LAB_TRADES)) . '</fieldset>';
    $f .= '<fieldset><legend>How should it speak?</legend>' . implode('', array_map(fn (string $k, array $t): string => $pick('manner', $k, $t['name'], $t['what']), array_keys(MCC_LAB_MANNERS), MCC_LAB_MANNERS)) . '</fieldset>';
    $f .= '<fieldset><legend>For how long?</legend>' . $pick('days', 2, 'Two days', 'A crammer. It has heard of most things') . $pick('days', 5, 'Five days', 'A proper schooling. Seven marks better than two') . $pick('days', 10, 'Ten days', 'A scholar. Six marks better again, and longer for something to go wrong') . '</fieldset>';
    $f .= '<fieldset><legend>With how much of the machines?</legend>';
    foreach ([25 => 'A quarter', 50 => 'Half', 100 => 'All that is free'] as $s => $name) {
        $t = (int)floor(min($free, $cap * $s / 100));
        $f .= $pick('share', $s, $name, number_format($t) . ' thrums' . ($s < 100 && $t < (int)floor($cap * $s / 100) ? ', and that much is not free' : '') . '. They earn nothing while it learns');
    }
    $f .= '</fieldset>';
    // the sums, for the script: it only shows them, and the server works them out again
    $sums = ['rate' => MCC_LAB_RATE, 'fee' => MCC_LAB_FEE / MCC_LAB_LIFE, 'cap' => $cap, 'free' => $free, 'cost' => array_map(fn (array $s): int => $s['cost'], MCC_LAB_SOURCES), 'skill' => [], 'pay' => array_map(fn (array $m): int => $m['pay'], MCC_LAB_MANNERS), 'weights' => MCC_LAB_WEIGHTS, 'classes' => MCC_LAB_CLASSES];
    $copy = array_values(array_filter($models, fn (array $m): bool => $m['made'] > 0))[0] ?? null;
    foreach (array_keys(MCC_LAB_SOURCES) as $s) {
        foreach (array_keys(MCC_LAB_TRADES) as $t) {
            foreach (array_keys(MCC_LAB_TERMS) as $d) {
                $sums['skill']["{$s}-{$t}-{$d}"] = lab_skill($s, $t, $d, $L['lead'] > 0, $copy);
            }
        }
    }
    $th = (int)floor(min($free, $cap / 2));
    $sk = lab_skill($was['source'], $was['trade'], isset(MCC_LAB_TERMS[$was['days']]) ? $was['days'] : 5, $L['lead'] > 0, $copy);
    $f .= "<div class='bill' data-sums='" . e((string)json_encode($sums)) . "'><div class='named'><label for='lab-name'>What is it called?</label><input type='text' id='lab-name' name='name' maxlength='24' value='" . e($was['name']) . "' required pattern=\"[A-Za-z][A-Za-z '.\\-]{1,23}\" autocomplete='off' /></div><dl class='facts'><div><dt>marks, give or take five</dt><dd data-s='skill'>{$sk}</dd></div><div><dt>what it might be paid a day, fresh</dt><dd data-s='fee'>" . lab_money(MCC_LAB_RATE * $th / 10 * 5 * $sums['fee'] * ($sk / 62) ** 1.6) . "</dd></div><div><dt>weight</dt><dd data-s='class'>" . MCC_LAB_CLASSES[lab_class($th * 5)] . "</dd></div></dl><button class='big'" . ($free < 2 || $L['till'] < 0 ? ' disabled' : '') . ">Shut the door and begin <span data-s='cost'>" . lab_money(lab_data_cost('press', $th, 5)) . '</span></button></div>';
    if ($free < 2) {
        $o .= "<p class='note'>" . ui_icon('clock') . '<span>Every machine is spoken for. It will have to wait until somebody has finished.</span></p>';
    }
    return $o . $form($f, ['do' => 'train'], 'school');
}
