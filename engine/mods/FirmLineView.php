<?php
declare(strict_types=1);

/**
 * LMCodes: the "Your line" tab of a company, and what strangers see of a line on the company's front. The rules are in
 * FirmLine.php and the drawings in FirmLineArt.php.
 */

/** The tab. $c as every tab of business.php has it. */
function line_tab(array $c): string
{
    global $db;
    ['f' => $f, 'owner' => $owner] = $c;
    $w = line_words($f['kind']);
    $l = $f['st']['line'] ?? null;
    $s = $f['st']['shop'] ?? null;
    $past = $db->all("SELECT `id`, `name`, `parts`, `day`, `off`, `fame`, `classic`, `made`, `end` FROM `v4_firm_lines` WHERE `firm` = ? AND `state` = 'shelf' ORDER BY `id` DESC LIMIT 12", [$f['id']]);
    $o = '';
    if ($l === null && $s === null) {
        $o .= "<section><h4>Something that is yours</h4><p>Anybody can run a " . strtolower(MCC_FIRMS[$f['kind']]['name']) . ". Make {$w['what']}: two or three weeks on the bench, a night to show it, and then it lives or dies by what people think of it. It costs one to three days&#39; trade to bring out, and a poor one never earns that back.</p></section>";
    }
    if ($l !== null) {
        $o .= line_sale_html($c, $l);
    }
    $o .= "<section id='bench'><h4>" . ($s === null ? 'On the drawing board' : (isset($s['night']) ? 'Launch night' : 'On the bench')) . '</h4>' . ($owner ? line_bench_html($c, $s, count($past)) : "<p class='quiet'>" . ($s === null ? 'Nothing just now. What the company makes its own is for the owner to decide.' : e(line_called($f['kind'], $s['s'])) . '. The owner decides the rest.') . '</p>') . '</section>';
    [$in, $out] = line_vogue(line_month(firm_today()));
    [$then] = line_vogue(line_month(firm_today()) + 1);
    $left = 30 - firm_today() % 30;
    $o .= "<section><h4>What the town wants</h4><p>For another " . ($left === 1 ? 'day' : "{$left} days") . ' it is things that are <b>' . strtolower(MCC_LINE_TEMPERS[$in][0]) . '</b>, and nobody will be seen with anything ' . strtolower(MCC_LINE_TEMPERS[$out][0]) . '. The shop windows on the Hill are being cleared for <b>' . strtolower(MCC_LINE_TEMPERS[$then][0]) . '</b> next.</p></section>';
    if ($past) {
        $o .= "<section><h4>The shelf in the office</h4><ul class='shelf'>";
        foreach ($past as $p) {
            $days = max(1, (int)$p['off'] - (int)$p['day']);
            $o .= '<li>' . line_art($f['kind'], line_parts(['p' => $p['parts']]), $p['name']) . '<div><b>' . e($p['name']) . '</b>' . ((int)$p['classic'] ? " <span class='tag'>A classic</span>" : '') . '<small>' . firm_date((int)$p['day'], 'M Y') . ', ' . ($days === 1 ? 'one day' : number_format($days) . ' days') . ' on sale. ' . e($p['end']) . '.</small></div><strong>' . fv_money((int)$p['made']) . '</strong></li>';
        }
        $o .= '</ul></section>';
    }
    return $o;
}

/** The thing on sale: how it stands, what wants answering, how many to let out. */
function line_sale_html(array $c, array $l): string
{
    ['f' => $f, 'form' => $form, 'owner' => $owner] = $c;
    $w = line_words($f['kind']);
    $s = line_parts($l);
    $over = !empty($l['over']);
    [$in, $out] = line_vogue(line_month(firm_today()));
    $gross = firm_gross($f);
    $o = "<section class='on-sale'><div class='line-stage'>" . line_art($f['kind'], $s, $l['n']) . "</div><div class='line-says'><h4>" . e($l['n']) . '</h4><p>' . e(line_called($f['kind'], $s)) . '. ' . ($over ? 'Nobody asks for it any more.' : e($w[$l['fame'] >= 300 ? 'good' : 'bad'][intdiv(firm_today(), 3) % count($w[$l['fame'] >= 300 ? 'good' : 'bad'])])) . '</p>'
        . "<div class='fame'><span>" . ucfirst(line_fame_word((int)$l['fame'])) . "</span><span class='bar' role='img' aria-label='Fame " . (int)$l['fame'] . " of 1000' style='--v:" . max(1, intdiv((int)$l['fame'], 10)) . "%'><i></i></span></div>"
        . "<dl class='facts'><div><dt>on sale</dt><dd>" . (int)$l['age'] . '<small> days</small></dd></div><div><dt>made so far</dt><dd>' . fv_money((int)$l['sum']) . '</dd></div><div><dt>this month</dt><dd class=\'word\'>' . ($s[3] === $in ? 'In fashion' : ($s[3] === $out ? 'Out of fashion' : 'Neither here nor there')) . '</dd></div></dl></div></section>';
    if ($over) {
        return $o . "<section class='ask'><h4>It has had its day</h4><p>It earns nothing now and costs nothing. Put it on the shelf in the office, or leave it until the next one takes its place.</p>" . ($owner ? $form('<button>Put it on the shelf</button>', ['do' => 'l-off']) : '') . '</section>';
    }
    if (($l['ask'] ?? null) !== null && isset(MCC_LINE_LIFE[$l['ask']])) {
        $left = MCC_LINE_ANSWER - (firm_today() - (int)$l['askd']);
        $o .= "<section class='ask" . ($l['ask'] === 'scandal' ? ' urgent' : '') . "'><h4>" . ($l['ask'] === 'scandal' ? 'A scandal' : 'It wants a decision') . '</h4><p>' . e(line_say(MCC_LINE_LIFE[$l['ask']][1], $f, $l['n'])) . '</p>' . ($owner ? line_picks($c, MCC_LINE_LIFE[$l['ask']][2], ['do' => 'l-life', 'k' => $l['ask']], $gross) : '') . '<p>' . ($left > 1 ? "In {$left} days" : 'Tonight') . ' it settles itself, the last way.</p></section>';
    }
    if ($owner) {
        $o .= "<section class='orders'><h4>How many you let out</h4>";
        $pick = '';
        foreach (MCC_LINE_RUNS as $key => $x) {
            $pick .= "<label class='pick'><input type='radio' name='run' value='{$key}'" . (($l['run'] ?? 'steady') === $key ? ' checked' : '') . " /><span><b>{$x[0]}</b><small>{$x[1]} About " . money_formatter((int)($gross * ($x[2] * $l['fame'] / 1000 - MCC_LINE_MAKING))) . ' a day as it stands.</small></span></label>';
        }
        $wait = MCC_LINE_REFRESH[0] - (int)$l['stale'];
        $o .= $form("<fieldset><legend>It costs " . money_formatter((int)($gross * MCC_LINE_MAKING)) . " a day to go on making it</legend>{$pick}</fieldset><button>So many</button>", ['do' => 'l-run'])
            . "<div class='row'><div><b>Bring it up to date</b><small>" . ($wait > 0 ? 'It is still fresh. You can do this in ' . ($wait === 1 ? 'a day' : "{$wait} days") . '.' : 'A new label and a new place on the shelf. It wears off sooner each time.') . '</small></div>' . $form('<button' . ($wait > 0 ? ' disabled' : '') . '>' . money_formatter((int)round($gross * MCC_LINE_REFRESH[1] / 100)) . '</button>', ['do' => 'l-new'])
            . "</div><details class='end'><summary>Take it off sale</summary>" . $form("<button class='ghost'>Stop making " . e($l['n']) . '</button><small>It goes on the shelf in the office, and does not come back.</small>', ['do' => 'l-off']) . '</details></section>';
    }
    return $o;
}

/** Three answers as buttons, with what is known of each: the price, and the odds if it can go wrong. */
function line_picks(array $c, array $picks, array $hidden, int $gross): string
{
    $o = "<div class='picks'>";
    foreach ($picks as $i => $p) {
        $does = is_int($p[1]) ? $p[2] : $p[1];
        $cash = (int)round($gross * min(0, $does['cash'] ?? 0) / 100);
        $says = array_filter([$cash < 0 ? money_formatter(-$cash) : '', is_int($p[1]) ? "works {$p[1]} times in 100" : '', $cash === 0 && !is_int($p[1]) ? 'costs nothing today' : '']);
        $o .= $c['form']("<button class='ghost'" . ($cash < 0 && $c['f']['till'] < -$cash ? ' disabled' : '') . '>' . e($p[0]) . '</button><small>' . ucfirst(implode(', ', $says)) . '.</small>', $hidden + ['i' => $i]);
    }
    return $o . '</div>';
}

/** The workshop, for the owner. */
function line_bench_html(array $c, ?array $s, int $made): string
{
    global $db;
    ['f' => $f, 'form' => $form] = $c;
    $w = line_words($f['kind']);
    $gross = firm_gross($f);
    if ($s === null) {
        if ($f['state'] !== 'open') {
            return "<p class='quiet'>The shutters are down. Nobody is drawing anything.</p>";
        }
        $made = (int)$db->value('SELECT COUNT(*) FROM `v4_firm_lines` WHERE `firm` = ?', [$f['id']], 0) + (int)($f['st']['binned'] ?? 0);
        $o = "<p class='quiet'>Three ideas are pinned up in " . e($w['room']) . '. There will be others within the week' . (isset($f['st']['line']) ? '. What is on sale now stays until the new one is launched, and makes way for it' : '') . ".</p><ul class='sketches'>";
        foreach (line_sketches((int)$f['id'], firm_today(), $made) as $i => $x) {
            $t = MCC_LINE_TEMPERS[$x[3]];
            $o .= '<li>' . line_art($f['kind'], $x, '', true) . '<b>' . e(line_called($f['kind'], $x)) . "</b><small>{$t[0]}. {$t[1]}</small>" . $form("<button class='ghost'>Make this one</button>", ['do' => 'l-idea', 'i' => $i]) . '</li>';
        }
        return $o . '</ul>';
    }
    $due = firm_today() >= (int)$s['due'];
    $o = "<div class='workbench'><div class='line-stage'>" . line_art($f['kind'], $s['s'], (string)($s['n'] ?? ''), !isset($s['n'])) . "</div><div class='line-says'><p><b>" . e(line_called($f['kind'], $s['s'])) . '.</b> ' . MCC_LINE_TEMPERS[$s['s'][3]][0] . ".</p><ol class='stages'>";
    foreach (['Made of', 'Made by', 'Tried', 'The label', 'The launch'] as $i => $name) {
        $did = $s['did'][$i] ?? null;
        $now = (int)$s['stage'] === $i + 1 || ($i === 4 && (int)$s['stage'] === 6);
        $o .= '<li' . ($did !== null ? " class='done'" : ($now ? " class='now' aria-current='step'" : '')) . "><span>{$name}</span><small>" . ($did !== null ? e($w[MCC_LINE_STAGES[$i + 1][0]][$did]) : ($now ? ($due ? 'Now' : 'From ' . firm_date((int)$s['due'], 'l')) : 'To come')) . '</small></li>';
    }
    $o .= '</ol><p class=\'quiet\'>' . ((int)$s['cost'] > 0 ? money_formatter((int)$s['cost']) . ' spent so far. ' : '') . ((int)$s['stage'] > 2 ? ['It looks poor, and you know it.', 'It is decent work.', 'It is good. People keep picking it up.', 'It is the best thing that has come out of here.'][min(3, intdiv((int)$s['q'], 23))] : '') . ((int)$s['stage'] > 3 && $s['did'][2] > 0 ? ' ' . ((int)$s['flaw'] > 22 ? 'There is still something wrong with it that nobody can find.' : ((int)$s['flaw'] > 9 ? 'It has a weakness or two, and you know where.' : 'You have not been able to break it.')) : '') . '</p></div></div>';
    if (isset($s['night'])) {
        return $o . line_night_html($c, $s);
    }
    if (!$due) {
        return $o . "<p class='co-calm'>They are working on it. You are wanted on " . firm_date((int)$s['due'], 'l') . '.</p>' . line_bin_html($form);
    }
    if ($s['snag'] !== null && isset(MCC_LINE_SNAGS[$s['snag']])) {
        $n = MCC_LINE_SNAGS[$s['snag']];
        return $o . "<div class='ask'><h4>In the workshop</h4><p>" . e($n[0]) . '</p>' . line_picks($c, $n[1], ['do' => 'l-snag', 'k' => $s['snag']], $gross) . '</div>';
    }
    if ((int)$s['stage'] <= 4) {
        [$key, $ask, $ways] = MCC_LINE_STAGES[(int)$s['stage']];
        $o .= "<div class='ask'><h4>{$ask}</h4><div class='picks'>";
        foreach ($ways as $i => $x) {
            $says = [
                'stuff' => ['Cheap, and it may show.', 'Sound.', 'It will be felt. So will the bill.'], 'hands' => ['As good as your crew, and it will have their fingerprints on it.', 'Better hands than yours, and colder.', 'Quick and very good. It belongs to somebody.'],
                'trial' => ['Whatever is wrong with it, you will hear about it from strangers.', 'Finds the worst of it.', 'Finds nearly everything.'], 'claim' => ['Honest. People like that, quietly.', 'Louder on the night. Somebody may check.', 'Much louder on the night. Somebody will check.'],
            ][$key][$i];
            $cost = (int)round($gross * $x[0] / 100);
            $o .= $form("<button class='ghost'" . ($f['till'] < $cost ? ' disabled' : '') . '>' . e($key === 'claim' ? '"' . $w[$key][$i] . '"' : $w[$key][$i]) . "</button><small>{$says} " . ($cost > 0 ? money_formatter($cost) : 'Nothing') . ', ' . ($x[1] === 1 ? 'a day' : "{$x[1]} days") . '.</small>', ['do' => 'l-step', 's' => (int)$s['stage'], 'i' => $i]);
        }
        return $o . '</div></div>' . line_bin_html($form);
    }
    $rooms = $guests = '';
    foreach (MCC_LINE_PLACES as $key => $x) {
        $rooms .= "<label class='pick'><input type='radio' name='place' value='{$key}'" . ($key === 'hall' ? ' checked' : '') . " /><span><b>{$x[0]}</b><small>{$x[1]} " . money_formatter((int)round($gross * $x[2] / 100)) . '.</small></span></label>';
    }
    foreach (MCC_LINE_GUESTS as $key => $x) {
        $guests .= "<label class='pick'><input type='radio' name='guest' value='{$key}'" . ($key === 'press' ? ' checked' : '') . ' /><span><b>' . e($x[0]) . "</b><small>{$x[1]}</small></span></label>";
    }
    return $o . "<div class='ask orders'><h4>It wants a name, and a night</h4><p>Three things will happen, as they always do. A good one forgives a bold answer.</p>" . $form("<label class='one'>The name on it <input type='text' name='name' maxlength='30' required autocomplete='off' /></label><fieldset><legend>Where</legend>{$rooms}</fieldset><fieldset><legend>Who you make sure is there</legend>{$guests}</fieldset><button class='big'>Open the doors</button>", ['do' => 'l-open']) . '</div>' . line_bin_html($form);
}

function line_bin_html(Closure $form): string
{
    return "<details class='end'><summary>Give it up</summary>" . $form("<button class='ghost'>Clear the bench</button><small>What it has cost is gone. New ideas go up on the board.</small>", ['do' => 'l-bin']) . '</details>';
}

/** The launch as it is being played: what has been, and the moment that has come. */
function line_night_html(array $c, array $s): string
{
    $n = $s['night'];
    $i = (int)$n['i'];
    $m = MCC_LINE_MOMENTS[$n['m'][$i]] ?? null;
    if ($m === null) {
        return '';
    }
    $room = (int)$n['talk'];
    $o = "<div class='ask night'><p class='room'>" . e(MCC_LINE_PLACES[$n['at']][0]) . '. ' . ['Eight o&#39;clock', 'Half past eight', 'Nine, and nobody has gone home'][$i] . '. The room is ' . ($room >= 60 ? 'on fire' : ($room >= 40 ? 'warm' : ($room >= 22 ? 'polite' : 'cold'))) . '.</p>';
    foreach ($n['said'] as $said) {
        $o .= "<p class='was'>" . e($said) . '</p>';
    }
    return $o . '<h4>' . e($m[0]) . "</h4><div class='picks'>" . $c['form']("<button class='ghost'>" . e($m[1][0]) . '</button><small>Safe. It helps a little.</small>', ['do' => 'l-night', 's' => $i, 'i' => 0])
        . $c['form']('<button>' . e($m[2][0]) . '</button><small>Comes off ' . line_odds($s, $n['m'][$i]) . ' times in 100. ' . ($n['at'] === 'grand' ? 'Here, a flop is a famous flop.' : 'If not, it hurts.') . '</small>', ['do' => 'l-night', 's' => $i, 'i' => 1]) . '</div></div>';
}

/** What strangers see on the company's front: the thing on sale, the classics beside it, and what is said of it. */
function line_front(array $f): string
{
    $l = $f['st']['line'] ?? null;
    $kept = $f['st']['kept'] ?? [];
    if (($l === null || !empty($l['over'])) && !$kept) {
        return '';
    }
    $o = '<h4>Their own</h4>';
    if ($l !== null && empty($l['over'])) {
        $w = line_words($f['kind']);
        $mood = $l['fame'] >= 300 ? 'good' : 'bad';
        $o .= "<div class='on-sale'><div class='line-stage'>" . line_art($f['kind'], line_parts($l), $l['n']) . "</div><div class='line-says'><h5>" . e($l['n']) . '</h5><p>' . e(line_called($f['kind'], line_parts($l))) . '. ' . ucfirst(line_fame_word((int)$l['fame'])) . (!empty($l['cls']) ? ', and a classic' : '') . ".</p><blockquote>" . e($w[$mood][intdiv(firm_today(), 2) % count($w[$mood])]) . "</blockquote><p class='quiet'>&ldquo;" . e($w['claim'][min(2, (int)($l['lie'] ?? 0))]) . "&rdquo;, it says on the label. <a href='preport.php?ID=" . (int)$f['owner'] . "'>Report the name</a></p></div></div>";
    }
    if ($kept) {
        $o .= "<ul class='kept'>";
        foreach ($kept as $k) {
            $o .= '<li>' . line_art($f['kind'], line_parts($k), (string)$k['n']) . '<b>' . e((string)$k['n']) . '</b><small>A classic of the house</small></li>';
        }
        $o .= '</ul>';
    }
    return $o;
}

/** A few words for a card elsewhere: ", makers of Old Crow". Plain text. */
function line_card(array $f): string
{
    $l = $f['st']['line'] ?? null;
    return is_array($l) && empty($l['over']) && ($l['n'] ?? '') !== '' ? ', makers of ' . $l['n'] : (isset($f['st']['kept'][0]['n']) ? ', makers of ' . $f['st']['kept'][0]['n'] : '');
}
