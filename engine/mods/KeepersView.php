<?php
declare(strict_types=1);

/** LMCodes: the counter of a shop as the player sees it: who is behind it, what they say, and what can be done about it. The rules are in Keepers.php and KeepersTrade.php. */

/** What can be asked for on shops.php?shop=N&do=..., and what each is called. */
const MCC_KEEPERS_DOINGS = ['talk' => ['Small talk', 'megaphone'], 'news' => ['Any news?', 'news'], 'haggle' => ['Haggle', 'bank'], 'back' => ['Bring something back', 'bag'], 'kept' => ['Under the counter', 'gift'], 'word' => ['A message', 'mail'], 'pocket' => ['Up your sleeve', 'mask']];

/** Everything about a counter that the page needs, worked out once. $goods is what is on the shelves. */
function keepers_at(array $ir, array $shop, array $goods, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $shop = keepers_shops()[(int)$shop['shopID']] ?? $shop;
    $p = keepers_of($shop, keepers_kind(array_column($goods, 'itmtypename')));
    if (($shop['who'] ?? '') === '' && isset(keepers_books()['people'][$p['id']])) {     // from now on this is their shop, whatever anybody calls it
        backstage(fn () => $db->exec('INSERT IGNORE INTO `v4_keepers_shops` (`shop`, `who`) VALUES (?, ?)', [$p['shop'], $p['id']]));
    }
    $quarrels = keepers_quarrels($p['city'], $now);
    return ['p' => $p, 'k' => keepers_known((int)$ir['userid'], $p['shop']), 't' => keepers_today((int)$ir['userid'], keepers_day($now)), 'quarrels' => $quarrels, 'q' => keepers_quarrel_of($p, $quarrels), 'in' => keepers_in($p, $now), 'goods' => $goods, 'now' => $now, 'day' => keepers_day($now)];
}

/** A button of the counter was pressed. Returns the outcome to show. */
function keepers_act(array $ir, int $shop, string $do, ?int $now = null): string
{
    $s = keepers_on() ? (keepers_shops()[$shop] ?? null) : null;
    if ($s === null || (int)$s['shopLOCATION'] !== (int)$ir['location'] || $ir['jail'] > 0 || $ir['hospital'] > 0) {
        return play_outcome('info', 'Not here', 'There is nobody behind that counter for you to talk to.');
    }
    $p = keepers_of($s);
    $q = in_array($do, ['haggle', 'word'], true) ? keepers_quarrel_of($p, keepers_quarrels($p['city'], $now)) : null;
    return match ($do) {
        'talk' => keepers_say((int)$ir['userid'], $p, in_str('scene', 6, '', $_POST), in_int('way', -1, $_POST), $now),
        'haggle' => match (true) {
            isset($_POST['stock']) => keepers_haggle_open($ir, $p, in_int('stock', 0, $_POST), $q, $now),
            isset($_POST['claim']) => keepers_haggle_say($ir, $p, in_str('claim', 12, '', $_POST), $q, $now),
            default => keepers_haggle_buy($ir, $p, in_int('quoted', 0, $_POST), $now),
        },
        'back' => keepers_return($ir, $p, in_int('slip', -1, $_POST), in_int('qty', 1, $_POST), in_int('quoted', 0, $_POST), $now),
        'kept' => keepers_kept_buy($ir, $p, in_int('quoted', 0, $_POST), $now),
        'word' => isset($_POST['how']) ? keepers_word((int)$ir['userid'], $p, $q, in_str('how', 8, '', $_POST), $now) : keepers_carry((int)$ir['userid'], $p, $q, $now),
        'pocket' => keepers_pocket($ir, $p, in_int('stock', 0, $_POST), in_str('when', 8, '', $_POST), $now),
        default => '',
    };
}

/** The counter: the drawing, who it is, what they say, and what is being done. $told is the outcome of a button. */
function keepers_counter(array $ir, array $at, string $do, string $told, string $token): string
{
    ['p' => $p, 'k' => $k, 'in' => $in, 'now' => $now, 'day' => $day] = $at;
    $w = keepers_words();
    $u = (int)$ir['userid'];
    $relief = $in ? null : keepers_relief($p, $day);
    $hag = keepers_haggle_now($k, $day);
    $on = $in && $do === 'haggle' && $hag !== null && $hag['end'] !== 'sold' ? (array_values(array_filter($at['goods'], fn (array $g): bool => (int)$g['sitemID'] === (int)$hag['stock']))[0] ?? null) : null;
    $o = "<section class='counter' id='counter'><div class='behind'>" . keepers_scene_svg($p, $now, $in ? null : ($relief[1] ?? ''), $on) . "</div><div class='who'><h4>" . e($in ? $p['name'] : $relief[0] ?? ucfirst($p['short']) . ' is not in') . '</h4>';
    if (!$in) {
        return $o . ($relief === null ? '' : "<blockquote class='says'>" . keepers_e($relief[2]) . '</blockquote>') . '<p>' . keepers_e(keepers_text($p['off_line'] !== '' ? $p['off_line'] : $w['they_off'][0], $p)) . "</p><p class='quiet'>" . ($relief === null ? '' : e(ucfirst($p['short'])) . ' is not in today. ') . 'No talk, no news and no bargains today, but everything on the shelves is for sale.</p></div></section>';
    }
    [$terms, $marks] = keepers_terms($k, $now);
    $o .= "<p class='quiet'>" . keepers_e(keepers_text($p['is'], $p)) . "</p><p class='slate'><svg viewBox='0 0 74 22' width='74' height='22' aria-hidden='true' focusable='false'>";
    for ($i = 0; $i < 5; $i++) {                                  // five strokes of chalk, the last one across the others
        $o .= "<path d='" . ($i < 4 ? 'M' . (10 + $i * 14) . ' 3l-2 16' : 'M2 16L62 5') . "'" . ($i < $marks ? " class='on'" : '') . '/>';
    }
    $barred = keepers_barred($k, $now);
    $o .= "</svg><span>{$terms}" . ($barred ? ', until ' . keepers_when($k['barred'], $now) : '') . '</span></p>';
    if ($told === '' && ($do === '' || $barred)) {
        $o .= "<blockquote class='says'>" . keepers_e(keepers_greeting($u, $p, $k, $at['q'], $now)) . '</blockquote>';
    }
    if ($barred) {
        return $o . "</div>" . ($told !== '' ? "<div class='doing'>{$told}</div>" : '') . '</section>';
    }
    $word = keepers_word_for($p, $at['t'], $at['q']);
    $has = [
        'talk' => $k['talk_day'] === $day ? 'done' : '', 'news' => '', 'haggle' => $k['hag_day'] === $day && ($hag['end'] ?? 'sold') === 'sold' ? 'done' : '',
        'back' => $k['slips'] && ($do === 'back' || keepers_slips($u, $p, $k, $now)) ? '' : null, 'kept' => !keepers_regular($k) ? null : ($k['kept_week'] === keepers_week($now) ? 'done' : ''),
        'word' => $at['q'] === null ? null : ($word !== null ? 'new' : ''), 'pocket' => $at['t']['took_day'] === $day ? 'done' : '',
    ];
    $o .= "<nav class='doings' aria-label='At the counter'>";
    foreach (MCC_KEEPERS_DOINGS as $key => [$name, $icon]) {
        if ($has[$key] !== null) {
            $o .= "<a href='shops.php?shop={$p['shop']}&amp;do={$key}#doing'" . ($do === $key ? " aria-current='page'" : '') . ($has[$key] === '' ? '' : " class='{$has[$key]}'") . '>' . ui_icon($icon, 18) . "<span>{$name}" . ($has[$key] === 'done' ? ' <small>done</small>' : ($has[$key] === 'new' ? ' <small>to deliver</small>' : '')) . '</span></a>';
        }
    }
    $o .= '</nav></div>';
    $in_hand = match ($do) {
        'talk' => keepers_view_talk($at, $token, $told), 'news' => keepers_view_news($ir, $at), 'haggle' => keepers_view_haggle($ir, $at, $token), 'back' => keepers_view_back($ir, $at, $token),
        'kept' => keepers_view_kept($ir, $at, $token), 'word' => keepers_view_word($at, $token, $told), 'pocket' => keepers_view_pocket($ir, $at, $token, $told), default => '',
    };
    return $o . ($told . $in_hand !== '' ? "<div class='doing' id='doing'>{$told}{$in_hand}</div>" : '') . '</section>';
}

/** One of their forms. */
function keepers_form(array $p, string $do, string $inner, array $hidden, string $class, string $token): string
{
    return play_form("shops.php?shop={$p['shop']}&do={$do}", 'shop_buy', $inner, $hidden, $class, $token);
}

function keepers_view_talk(array $at, string $token, string $told): string
{
    ['p' => $p, 'k' => $k, 'day' => $day] = $at;
    if ($k['talk_day'] === $day) {
        return $told !== '' ? '' : "<p class='quiet'>You have had your talk today. " . e(ucfirst($p['short'])) . ' will think of something else by tomorrow.</p>';
    }
    $s = keepers_scene($p, $k);
    $ways = '';
    foreach ($s['ways'] as $n => [$say]) {
        $ways .= "<button class='ghost' name='way' value='{$n}'>" . keepers_e(keepers_text($say, $p)) . '</button>';
    }
    return '<h4>' . keepers_e(keepers_text($s['title'], $p)) . '</h4><p>' . keepers_e(keepers_text($s['text'], $p)) . '</p>' . keepers_form($p, 'talk', $ways, ['scene' => $s['key']], 'sayings', $token);
}

function keepers_view_news(array $ir, array $at): string
{
    $o = '';
    foreach (keepers_news($ir, $at['p'], $at['k'], $at['quarrels'], $at['now']) as $line) {
        $o .= "<blockquote class='says'>" . keepers_e($line) . '</blockquote>';
    }
    return $o . "<p class='quiet'>That is all there is for today." . (keepers_regular($at['k']) ? '' : ' Regulars are told a little more.') . '</p>';
}

/** One of three ways to put it, the same one all day. */
function keepers_one(array $p, array $lines, string $of, int $day, array $more = []): string
{
    return keepers_e(keepers_text($lines[crc32("{$p['id']}|{$of}|{$day}") % count($lines)], $p, $more));
}

function keepers_view_haggle(array $ir, array $at, string $token): string
{
    ['p' => $p, 'k' => $k, 'day' => $day, 'now' => $now] = $at;
    $w = keepers_words();
    $city = $p['city'];
    $u = (int)$ir['userid'];
    $h = keepers_haggle_now($k, $day);
    if ($h === null) {
        $list = '';
        foreach ($at['goods'] as $g) {
            if ($g['itmbuyable'] && ($price = market_buy_price($g, $city, $u)) >= 10 && $price > keepers_floor($g)) {
                $list .= "<button class='ghost' name='stock' value='{$g['sitemID']}'>" . item_icon($g, 44) . '<span>' . e($g['itmname']) . '<small>' . money_formatter($price) . '</small></span></button>';
            }
        }
        return $list === '' ? "<p>There is nothing on these shelves with any room in its price.</p>" : '<p>' . keepers_one($p, [$w['open'][$p['temper']]], 'open', $day) . "</p><p class='quiet'>Put one thing on the counter. You have one haggle a day in here, and three things to say. Say what is true: it will be looked into.</p>" . keepers_form($p, 'haggle', $list, [], 'picks', $token);
    }
    $g = array_values(array_filter($at['goods'], fn (array $g): bool => (int)$g['sitemID'] === (int)$h['stock']))[0] ?? null;
    if ($h['end'] === 'sold' || $g === null) {
        return "<p class='quiet'>That was the haggle for today. The next one is tomorrow.</p>";
    }
    $more = ['rival' => $at['q']['other']['short'] ?? 'the other one', 'thing' => $g['itmname']];
    $o = "<ol class='said'>";
    foreach ($h['said'] as [$c, $did]) {
        $lines = match (true) { $did === 'lie' => $w['claims'][$c]['no'], $did === 'sore' => $w['sick'], $did === 'some' => $w['claims'][$c]['some'], default => $w['claims'][$c]['yes'] };
        $o .= "<li><p class='you'>" . keepers_one($p, $w['claims'][$c]['say'], $c, $day, $more) . '</p><p>' . keepers_one($p, $lines, $c . $did, $day, $more) . '</p></li>';
    }
    $o .= '</ol>';
    $full = market_buy_price($g, $city, $u);
    $price = keepers_price($g, $full, (int)$h['pct'], (int)$ir['level'], $at['t']['saved']);
    $meant = (int)floor($full * $h['pct'] / 100);
    $o .= "<p class='deal'><span>" . e($g['itmname']) . '</span>' . ($price < $full ? '<s>' . money_formatter($full) . '</s>' : '') . '<b>' . money_formatter($price) . '</b>'
        . ($meant > $full - $price ? "<small class='quiet'>" . ($price <= keepers_floor($g) ? 'Any lower, and you could sell it back at a profit. Nobody is that charmed.' : 'That is as much as they will take off for you, however well you put it.') . '</small>' : '') . '</p>';
    if ($h['end'] === '') {
        $left = MCC_KEEPERS_TURNS - count($h['said']);
        $ways = '';
        foreach (array_diff($h['hand'], array_column($h['said'], 0)) as $c) {
            $ways .= "<button class='ghost' name='claim' value='{$c}'>" . keepers_one($p, $w['claims'][$c]['say'], $c, $day, $more) . '</button>';
        }
        $o .= "<p class='quiet'>" . ['', 'One more thing to say.', 'Two more things to say.', 'Three things to say.'][$left] . ($p['temper'] === 'sharp' ? ' Say one thing that is not so, and the talk is over.' : ' Twice caught out, and the talk is over.') . '</p>' . keepers_form($p, 'haggle', $ways, [], 'sayings', $token);
    } else {
        $o .= '<p>' . keepers_one($p, $h['end'] === 'lies' ? array_slice($w['caught'], 0, $p['temper'] === 'sharp' ? 2 : 3) : $w['best'], $h['end'], $day) . '</p>';
    }
    return $o . keepers_form($p, 'haggle', '<button' . ((int)$ir['money'] < $price ? " class='ghost'" : '') . '>Take it for ' . money_formatter($price) . '</button>', ['quoted' => $price, 'take' => 1], 'taking', $token);
}

function keepers_view_back(array $ir, array $at, string $token): string
{
    ['p' => $p, 'k' => $k, 'day' => $day, 'now' => $now] = $at;
    $list = '';
    foreach (keepers_slips((int)$ir['userid'], $p, $k, $now) as $n => [$item, $most, $each]) {
        $list .= '<li>' . item_icon($item, 48) . '<span>' . e($item['itmname']) . '<small>' . money_formatter($each) . ' each, until ' . keepers_when($k['slips'][$n][3] + MCC_KEEPERS_BACK[1], $now) . '</small></span>'
            . keepers_form($p, 'back', ($most > 1 ? "<input type='number' name='qty' value='1' min='1' max='{$most}' inputmode='numeric' aria-label='How many to bring back' />" : '') . "<button class='ghost'>Bring back</button>", ['slip' => $n, 'quoted' => $each] + ($most > 1 ? [] : ['qty' => 1]), '', $token) . '</li>';
    }
    return $list === '' ? "<p class='quiet'>" . ($k['back_day'] === $day ? 'You have brought something back today. Once a day is as much as anybody can take.' : 'There is nothing you bought in here in the last day that could go back.') . '</p>'
        : "<p class='quiet'>For a day, and for nine tenths of what you paid.</p><ul class='slips'>{$list}</ul>";
}

function keepers_view_kept(array $ir, array $at, string $token): string
{
    ['p' => $p, 'k' => $k, 'day' => $day, 'now' => $now] = $at;
    $w = keepers_words();
    if (!keepers_regular($k)) {
        return "<p class='quiet'>There is a shelf under the counter. It is for regulars.</p>";
    }
    $i = $k['kept_week'] === keepers_week($now) ? null : keepers_kept((int)$ir['userid'], (int)$ir['level'], $p, $now);
    if ($i === null) {
        return $k['kept_week'] === keepers_week($now) ? "<p class='quiet'>You have had this week's. There is something new on Monday.</p>" : '<p>' . keepers_one($p, $w['kept_none'], 'kept', $day) . '</p>';
    }
    $price = market_buy_price($i, $p['city'], (int)$ir['userid']);
    return '<p>' . keepers_one($p, $w['kept'], 'kept', $day, ['thing' => $i['itmname']]) . "</p><div class='kept'>" . item_icon($i, 84) . '<div><b>' . e($i['itmname']) . '</b><p>' . e($i['itmdesc']) . '</p>' . (item_does($i) ? '<p>' . item_does($i) . '</p>' : '')
        . "<small class='quiet'>No other shop in this city has it. Yours to buy until Sunday night, one of them.</small>" . keepers_form($p, 'kept', '<button' . ((int)$ir['money'] < $price ? " class='ghost'" : '') . '>Buy it for ' . money_formatter($price) . '</button>', ['quoted' => $price], '', $token) . '</div></div>';
}

function keepers_view_word(array $at, string $token, string $told): string
{
    ['p' => $p, 'q' => $q, 't' => $t, 'day' => $day] = $at;
    if ($q === null) {
        return $told !== '' ? '' : '<p>' . e(ucfirst($p['short'])) . ' has nothing against anybody, as far as anybody knows.</p>';
    }
    $word = keepers_word_for($p, $t, $q);
    if ($word !== null) {
        return '<h4>From ' . e($word['from']['name']) . "</h4><blockquote class='says'>" . keepers_e($word[$word['way']]) . '</blockquote><p>How will you put it?</p>'
            . keepers_form($p, 'word', "<button class='ghost' name='how' value='plain'>Word for word<small>It is what was said. It will not help.</small></button><button class='ghost' name='how' value='soft'>With the edges off<small>Leave out the worst of it, and look as if you had not.</small></button><button class='ghost' name='how' value='none'>Say nothing about it<small>Some things are better lost in the post.</small></button>", [], 'sayings', $token);
    }
    $o = '<h4>Over ' . e($q['over']) . '</h4><p>' . keepers_e($q[$q['mended'] ? 'fine' : 'sore']) . '</p>';
    if ($told !== '' || $q['mended']) {
        return $told !== '' ? '' : $o . "<p class='quiet'>" . e(ucfirst($q['a_is']['short'])) . ' and ' . e($q['b_is']['short']) . ' are speaking again, for now.</p>';
    }
    return $o . match (true) {
        $t['word'] !== '' => "<p class='quiet'>You have a message to deliver already.</p>", $t['word_day'] === $day => "<p class='quiet'>You have carried one message today.</p>",
        default => "<blockquote class='says'>" . keepers_e($q[$q['side'] === 'a' ? 'ab' : 'ba']) . '</blockquote>' . keepers_form($p, 'word', '<button>Take it to ' . e($q['other']['short']) . "</button><small class='quiet'>One message a day. Enough kind ones, from anybody, and they will make it up.</small>", ['carry' => 1], 'taking', $token),
    };
}

function keepers_view_pocket(array $ir, array $at, string $token, string $told): string
{
    ['p' => $p, 'day' => $day] = $at;
    if ($at['t']['took_day'] === $day) {
        return $told !== '' ? '' : "<p class='quiet'>Once a day is enough for anybody's sleeves.</p>";
    }
    $small = keepers_small($at['goods'], (int)$ir['level']);
    if (!$small) {
        return "<p>There is nothing in here small enough to go up a sleeve.</p>";
    }
    $room = keepers_room((int)$ir['userid'], $p, $day);
    $list = '';
    foreach (array_slice(array_values($small), 0, 12) as $n => $g) {
        $list .= "<label><input type='radio' name='stock' value='{$g['sitemID']}'" . ($n === 0 ? ' checked' : '') . ' />' . item_icon($g, 44) . '<span>' . e($g['itmname']) . '</span></label>';
    }
    $ways = '';
    foreach ($room['ways'] as $key) {
        $ways .= "<button class='ghost' name='when' value='{$key}'>" . keepers_e(keepers_text(keepers_words()['moments'][$key][0], $p)) . '</button>';
    }
    return '<p>You have a look at the shop, as if you were thinking of shelves. ' . keepers_e(keepers_text(implode(' ', $room['clues']), $p)) . "</p><p class='quiet'>One of the three moments below is coming. The other two are not, and you would be left standing there. It takes " . keepers_nerve($ir) . ' brave, once a day, and being caught means the law, and three days of silence.</p>'
        . keepers_form($p, 'pocket', "<fieldset><legend>What</legend><div class='small'>{$list}</div></fieldset><fieldset><legend>When</legend><div class='sayings'>{$ways}</div></fieldset>", [], '', $token);
}

// ---- the street

/** The faces of a street, for under each shop front: [shop => HTML]; and what is going on between the shops under '' . $kinds is [shop => the type of most of what it sells]. */
function keepers_street(int $userid, int $city, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $day = keepers_day($now);
    $all = keepers_city($city);
    if (!$all) {
        return ['' => ''];
    }
    $known = array_column($db->all('SELECT * FROM `v4_keepers_known` WHERE `userid` = ? AND `shop` IN (' . implode(', ', array_map(intval(...), array_keys($all))) . ')', [$userid]), null, 'shop');
    $word = keepers_today($userid, $day)['word'];
    $out = [];
    foreach ($all as $shop => $p) {
        $in = keepers_in($p, $now);
        $k = keepers_row($userid, $shop, $known[$shop] ?? null);
        $relief = $in ? null : keepers_relief($p, $day);
        $out[$shop] = "<div class='minds'>" . keepers_face($p, 44, $relief[1] ?? null) . '<span>' . e($relief[0] ?? $p['name']) . '<small' . (str_ends_with($word, ">{$p['id']}") ? " class='due'>You have a message for " . e($p['short']) : '>' . ($in ? keepers_terms($k, $now)[0] : ($relief === null ? 'Not in today' : 'Minding it for ' . e($p['short'])))) . '</small></span></div>';
    }
    $talk = '';
    foreach (keepers_quarrels($city, $now) as $q) {
        $talk .= '<h4>' . e(ucfirst($q['a_is']['short'])) . ' and ' . e($q['b_is']['short']) . '</h4><p>' . keepers_e($q[$q['mended'] ? 'fine' : 'sore']) . ($q['mended'] ? '' : " <span class='quiet'>Either of them might give you a message to carry.</span>") . '</p>';
    }
    $out[''] = $talk === '' ? '' : "<section class='between'>{$talk}</section>";
    return $out;
}
