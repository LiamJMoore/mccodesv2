<?php
declare(strict_types=1);
/**
 * LMCodes: how you look. Three rooms: the studio (your face), the wardrobe (your clothes, pose and outfits) and the tailor of
 * the city you are in. The rules are in engine/mods/Looks.php. Every choice is a plain radio button in a plain form;
 * js/page/looks.js only makes the mirror follow along before anything is sent.
 */
$macropage = 'looks.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$at = in_choice('at', ['face', 'clothes', 'tailor'], look_made($id) ? 'clothes' : 'face', $_GET);
$said = '';
$try = null;                                                        // what the mirror shows when nothing has been saved yet
$no = fn (?string $why): string => play_outcome('info', 'Nothing done', (string)$why);
$posted = fn (array $keys): array => array_filter(array_combine($keys, array_map(fn (string $k): string => in_str($k, 24, '', $_POST), $keys)), fn (string $v): bool => $v !== '');
$airs = function (string $air): string {                              // what an impression does, in words
    $names = ['jail_time' => 'jail time', 'job_pay' => 'wages', 'heist_pay' => 'heist cuts', 'crime_success' => 'points of crime success', 'crime_pay' => 'crime takings'];
    $o = '';
    foreach (MCC_LOOK_AIRS[$air][2] as $kind => $n) {
        $good = $n > 0;
        $o .= "<li class='" . ($good ? 'up' : 'dn') . "'><b aria-hidden='true'>" . ($good ? '&#9650;' : '&#9660;') . "</b><span class='sr'>" . ($good ? 'Gain: ' : 'Cost: ') . '</span>' . ($kind === 'jail_time' ? '-' : ($good ? '+' : '-')) . abs($n) . ($kind === 'crime_success' ? ' ' . (abs($n) === 1 ? 'point' : 'points') . ' of crime success' : "% {$names[$kind]}") . '</li>';
    }
    return "<ul class='fx'>{$o}</ul>";
};

if (isset($_POST['do'])) {
    $do = in_choice('do', ['try', 'random', 'save', 'dress', 'wear', 'keep', 'empty', 'buy', 'powder'], '', $_POST);
    if (!verify_csrf_code('looks', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'try' || $do === 'random') {                    // the mirror without a script: nothing is kept
        $try = $do === 'random' ? array_intersect_key(person_from(random_int(1, 899999999)), MCC_PERSON) : $posted(array_keys(MCC_PERSON));
        $said = play_outcome('info', $do === 'random' ? 'Somebody else' : 'In the mirror', 'Nothing is kept until you save it.');
    } elseif ($do === 'save') {
        $try = $posted(array_keys(MCC_PERSON));
        $r = look_save($id, $try, $posted(array_keys(MCC_CLOTHES_SLOTS)));
        if ($r['why'] !== '') {
            $said = $no($r['why']);
        } else {
            $try = null;
            $who = implode(', ', array_map(fn (string $t): string => strtolower(strtok(MCC_LOOK_TRADES[$t][0], ',')), array_keys($r['bill'])));
            $said = $r['first'] ? play_outcome('win', 'That is you', 'The paint is wet until this time tomorrow: until then, changing your mind is free. Now <a href=\'looks.php?at=clothes\'>put something on</a>.')
                : play_outcome('win', 'You look different', $r['paid'] > 0 ? "Paid to the {$who}." : 'Still wet, still free.', $r['paid'] > 0 ? ['money' => -$r['paid']] : []);
        }
    } elseif ($do === 'dress' || $do === 'wear') {
        $wear = $do === 'wear' ? look_outfits($id)[in_int('n', 0, $_POST)]['wear'] ?? null : $posted(array_keys(MCC_CLOTHES_SLOTS));
        $r = $wear === null ? ['why' => 'That hanger is empty.'] : look_dress($id, $wear, in_str('pose', 10, '', $_POST), in_str('place', 10, '', $_POST));
        $said = $r['why'] !== '' ? $no($r['why']) : play_outcome('win', $r['slipped'] ? 'A different coat, a different hat' : 'Dressed', $r['slipped'] ? 'They are looking for the other one. Your heat drops by ' . MCC_LOOK_SLIP[0] . '. It will not work again for ' . MCC_LOOK_SLIP[1] . ' hours.'
            : ($r['air'] === '' ? 'Nobody will make anything of it.' : MCC_LOOK_AIRS[$r['air']][0] . '. ' . MCC_LOOK_AIRS[$r['air']][1]));
    } elseif ($do === 'keep' || $do === 'empty') {
        $why = look_keep($id, in_int('n', 0, $_POST), $do === 'empty' ? '' : (in_str('name', 100, '', $_POST) ?: 'Outfit ' . in_int('n', 0, $_POST)));
        $said = $why === null ? play_outcome('info', $do === 'keep' ? 'On its hanger' : 'Hanger emptied', $do === 'keep' ? 'What you have on, whenever you want it again.' : 'The clothes are still yours.') : $no($why);
    } elseif ($do === 'buy') {
        $piece = in_str('piece', 24, '', $_POST);
        $r = look_buy($id, $piece, trim(in_str('for', 60, '', $_POST)));
        $said = $r['why'] !== '' ? $no($r['why']) : play_outcome('win', $r['to'] === '' ? 'Wrapped' : 'Sent to ' . e($r['to']), e(MCC_CLOTHES[$piece][1]) . ($r['to'] === '' ? '. It is in <a href=\'looks.php?at=clothes\'>your wardrobe</a>.' : ', with your name on the card.'), ['money' => -$r['price']]);
    } elseif ($do === 'powder') {
        $paid = 0;
        $why = look_cover($id, $paid);
        $said = $why === null ? play_outcome('win', 'Nothing happened to you', 'From more than a yard away.', ['money' => -$paid]) : $no($why);
    }
    player_refresh();
}

$token = request_csrf_code('looks');
$form = fn (string $do, string $inner, array $hidden = [], string $class = ''): string => play_form("looks.php?at={$at}", 'looks', $inner, ($do === '' ? [] : ['do' => $do]) + $hidden, $class, $token);
$row = look_row($id);
$made = look_made($id);
$me = look_of($id);
$owned = $at === 'tailor' ? look_owned($id) : [];
if ($at === 'clothes' && $made) {
    look_catch_up($id, $ir);
    $owned = look_owned($id);
}
$shown = $try !== null ? person_clean($try + ['wear' => $me['wear']], $me) : $me;
if ($at === 'face') {
    unset($shown['wear']['hat'], $me['wear']['hat']);               // you take your hat off for a portrait, or there is no choosing hair
}
$code = person_encode($shown);
$pose = (string)($row['pose'] ?? '') ?: 'easy';
$place = (string)($row['place'] ?? '') ?: 'alley';
$spot = array_flip(array_keys(MCC_PERSON));                          // where in the code each choice is written
foreach (array_keys(MCC_CLOTHES_SLOTS) as $i => $slot) {
    $spot[$slot] = count(MCC_PERSON) + $i * 2;
}
$put = fn (string $code, string $k, string $c): string => substr_replace($code, $c, $spot[$k], strlen($c));
$list = array_flip(array_keys(MCC_CLOTHES));
$sign = fn (string $piece): string => str_pad(base_convert((string)$list[$piece], 10, 36), 2, '0', STR_PAD_LEFT);
$full = fn (string $code): string => "art.php?k=try&amp;f=1&amp;c={$code}&amp;pose={$pose}&amp;place={$place}&amp;v=" . MCC_PERSON_ART;
$bust = fn (string $code): string => "art.php?k=try&amp;c={$code}&amp;v=" . MCC_PERSON_ART;

echo "<h3>How you look</h3><nav class='look-tabs' aria-label='Rooms'>";
foreach (['looks.php?at=face' => ['face', 'The studio'], 'looks.php?at=clothes' => ['clothes', 'Wardrobe'], 'looks.php?at=tailor' => ['tailor', 'The tailor'], 'booth.php' => ['booth', 'Photo booth'], 'booth.php?at=society' => ['society', 'Society Page']] as $to => [$key, $label]) {
    echo "<a href='{$to}'" . ($key === $at ? " class='on' aria-current='page'" : '') . ">{$label}</a>";
}
echo "</nav><span hidden id='my-face' data-src='" . art_face_url($id) . "'></span>{$said}";

$marks = array_filter(face_marks($id), fn (array $m): bool => (int)$m['starts'] <= time());
if ($marks && $at !== 'tailor') {
    $lines = [];
    foreach ($marks as $k => $m) {
        $left = (int)$m['ends'] - time();
        $lines[] = '<li><b>' . MCC_LOOK_MARKS[$k] . '</b> from ' . e($m['why']) . ($left > 90 * 86400 ? ', for as long as you stay' : ', gone in ' . ($left > 86400 ? ceil($left / 86400) . ' days' : max(1, (int)ceil($left / 3600)) . ' hours')) . '</li>';
    }
    echo "<section class='marks'><ul>" . implode('', $lines) . '</ul>' . (array_intersect(array_keys($marks), MCC_LOOK_POWDER) ? $form('powder', "<button class='ghost'>Powder over it, " . money_formatter(MCC_LOOK_COVER[0] + MCC_LOOK_COVER[1] * (int)$ir['level']) . '</button>') : '') . '</section>';
}

// ---- the studio
if ($at === 'face') {
    $wet = $made ? max(0, (int)$row['wet'] - time()) : 0;
    $bill = $made && $wet === 0 ? look_bill($me, $shown, (int)$ir['level']) : [];
    $trade = [];
    foreach (MCC_LOOK_TRADES as $t => [, $traits]) {
        foreach ($traits as $k) {
            $trade[$k] = $t;
        }
    }
    $groups = ['hair' => ['Hair', ['hair', 'tint']], 'head' => ['Skin, age and build', ['skin', 'age', 'build', 'shape']], 'eyes' => ['Eyes', ['eyes', 'iris', 'brow', 'specs']], 'mouth' => ['Nose and mouth', ['nose', 'mouth', 'paint']], 'beard' => ['Beard', ['beard']], 'marks' => ['Scars and marks', ['scar', 'mark']], 'air' => ['Bearing', ['air', 'light']]];
    $swatch = ['skin' => MCC_PERSON_SKIN, 'iris' => MCC_PERSON_IRIS, 'tint' => MCC_PERSON_TINT, 'light' => array_map(fn (array $l): string => $l[1], MCC_PERSON_LIGHT)];
    $o = "<div class='mirror'><img id='mirror' src='{$bust($code)}' width='420' height='420' alt='You, as you would look' data-code='{$code}' data-was='" . person_encode($me) . "' /><div class='sizes'><img class='small' src='{$bust($code)}' width='48' height='48' alt='' /><p>"
        . ($made ? ($wet > 0 ? 'The paint is wet for ' . max(1, (int)ceil($wet / 3600)) . ' more hours. Changes are free until it dries.' : "<span id='bill' data-prices='" . e((string)json_encode(array_combine(array_keys(MCC_LOOK_TRADES), array_map(fn (string $t): array => [MCC_LOOK_TRADES[$t][0], look_price($t, (int)$ir['level'])], array_keys(MCC_LOOK_TRADES))))) . "'>"
            . ($bill ? implode('. ', array_map(fn (string $t): string => MCC_LOOK_TRADES[$t][0] . ': ' . money_formatter($bill[$t]), array_keys($bill))) : 'You pay for what you change.') . '</span>') : 'Anybody can be anybody. The first face is free, and so is changing your mind for a day.')
        . "</p></div><div class='do'><button name='do' value='save' class='chief'>" . ($made ? 'Have it done' : 'This is me') . "</button><button name='do' value='try' class='ghost no-js'>Look in the mirror</button><button name='do' value='random' class='ghost' id='somebody' formnovalidate>Somebody else</button></div></div><div class='choices'>";
    foreach ($groups as $g => [$title, $traits]) {
        $o .= "<details id='g-{$g}'" . ($g === 'hair' ? ' open' : '') . "><summary>{$title}</summary>";
        foreach ($traits as $k) {
            [$label, $all] = MCC_PERSON[$k];
            $o .= "<fieldset data-trait='{$k}' data-at='{$spot[$k]}' data-trade='" . ($trade[$k] ?? '') . "'><legend>{$label}" . (isset($trade[$k]) && $made && $wet === 0 ? ' <small>' . strtok(MCC_LOOK_TRADES[$trade[$k]][0], ',') . '</small>' : '') . "</legend><div class='" . (isset($swatch[$k]) ? 'swatches' : 'faces') . "'>";
            foreach (array_keys($all) as $i => $v) {
                $c = base_convert((string)$i, 10, 36);
                $o .= "<label><input type='radio' name='{$k}' value='{$v}' data-c='{$c}'" . ($shown[$k] === $v ? ' checked' : '') . ' />' . (isset($swatch[$k]) ? "<i style='background:{$swatch[$k][$v]}'></i>" : "<img src='{$bust($put($code, $k, $c))}' width='84' height='84' alt='' loading='lazy' />") . "<span>{$all[$v]}</span></label>";
            }
            $o .= '</div></fieldset>';
        }
        $o .= '</details>';
    }
    if (!$made) {                                                    // the first face comes with something to wear, out of what everybody has
        $free = array_filter(MCC_CLOTHES, fn (array $c): bool => $c[6] === 'free');
        $o .= "<details id='g-wear'><summary>Something to wear</summary><p>There is more in the wardrobe afterwards, and more than that at the tailor.</p>";
        foreach (['coat', 'hat'] as $slot) {
            $o .= "<fieldset data-at='{$spot[$slot]}'><legend>" . MCC_CLOTHES_SLOTS[$slot] . "</legend><div class='faces'>" . ($slot === 'hat' ? "<label><input type='radio' name='hat' value='' data-c='__' checked /><img src='{$bust($put($code, 'hat', '__'))}' width='84' height='84' alt='' loading='lazy' /><span>Nothing</span></label>" : '');
            foreach (array_keys(array_filter($free, fn (array $c): bool => $c[0] === $slot)) as $piece) {
                $o .= "<label><input type='radio' name='{$slot}' value='{$piece}' data-c='{$sign($piece)}'" . (($shown['wear'][$slot] ?? '') === $piece ? ' checked' : '') . " /><img src='{$bust($put($code, $slot, $sign($piece)))}' width='84' height='84' alt='' loading='lazy' /><span>" . MCC_CLOTHES[$piece][1] . '</span></label>';
            }
            $o .= '</div></fieldset>';
        }
        $o .= '</details>';
    }
    echo $form('', $o . '</div>', [], 'studio');
}

// ---- the wardrobe
if ($at === 'clothes') {
    if (!$made) {
        echo "<section class='stop'><h4>Clothes need somebody in them</h4><p>Make a face first. It is free and takes a minute.</p><a class='btn' href='looks.php?at=face'>The studio</a></section>";
        $h->endpage();
        exit;
    }
    $sum = look_sum($me['wear']);
    $said_air = $sum['air'] === '' ? "<b>Nothing in particular</b><p>Clothes start to say something at " . MCC_LOOK_ENOUGH . ' points of one kind, if no other kind has as many.</p>' : '<b>' . MCC_LOOK_AIRS[$sum['air']][0] . '</b><p>' . MCC_LOOK_AIRS[$sum['air']][1] . '</p>' . $airs($sum['air']);
    $o = "<div class='mirror'><img id='mirror' class='tall' src='{$full($code)}' width='400' height='640' alt='You, at full length' data-code='{$code}' data-full='1' data-pose='{$pose}' data-place='{$place}' /><div class='do'><button name='do' value='dress' class='chief'>Put it on</button></div>
<section class='reads'><h4>How you are taken</h4>{$said_air}<dl id='points' data-enough='" . MCC_LOOK_ENOUGH . "'>";
    foreach (MCC_LOOK_AIRS as $a => [$name]) {
        $o .= "<div data-air='{$a}'><dt>{$name}</dt><dd>{$sum['points'][$a]}</dd></div>";
    }
    $o .= "</dl><p class='quiet'>Never anything in a fight.</p></section></div><div class='choices'>";
    foreach (MCC_CLOTHES_SLOTS as $slot => $label) {
        $have = array_filter(array_keys($owned), fn (string $p): bool => MCC_CLOTHES[$p][0] === $slot);
        $on = $me['wear'][$slot] ?? '';
        $low = in_array($slot, ['legs', 'shoes', 'hand'], true);
        $img = fn (string $c): string => $low ? "<img class='low" . ($slot === 'hand' ? ' mid' : '') . "' src='art.php?k=try&amp;f=1&amp;c={$c}&amp;pose=hip&amp;place=plain&amp;v=" . MCC_PERSON_ART . "' width='84' height='134' alt='' loading='lazy' />" : "<img src='{$bust($c)}' width='84' height='84' alt='' loading='lazy' />";
        $o .= "<details id='s-{$slot}'" . ($slot === 'coat' ? ' open' : '') . "><summary>{$label} <small>" . ($on !== '' ? MCC_CLOTHES[$on][1] : ($slot === 'coat' ? 'Shirt and braces' : (in_array($slot, ['legs', 'shoes'], true) ? 'To match' : 'Nothing'))) . "</small></summary><fieldset data-at='{$spot[$slot]}' data-slot='{$slot}'><legend class='sr'>{$label}</legend><div class='faces'>";
        $o .= $slot === 'coat' ? '' : "<label><input type='radio' name='{$slot}' value='' data-c='__'" . ($on === '' ? ' checked' : '') . " /><span class='img'>{$img($put($code, $slot, '__'))}</span><span>" . ($low && $slot !== 'hand' ? 'Whatever goes with it' : 'Nothing') . '</span></label>';
        foreach ($have as $p) {
            $c = MCC_CLOTHES[$p];
            $tip = trim($c[8] . ($owned[$p] !== '' ? " ({$owned[$p]})" : ''));
            $o .= "<label" . ($tip !== '' ? " title='" . e($tip) . "'" : '') . "><input type='radio' name='{$slot}' value='{$p}' data-c='{$sign($p)}' data-air='{$c[4]}' data-n='{$c[5]}'" . ($on === $p || ($on === '' && $p === 'braces') ? ' checked' : '') . " /><span class='img'>{$img($put($code, $slot, $sign($p)))}</span><span>{$c[1]}" . ($c[4] !== '' ? "<small>" . MCC_LOOK_AIRS[$c[4]][0] . " {$c[5]}</small>" : '') . '</span></label>';
        }
        $o .= '</div></fieldset></details>';
    }
    foreach (['pose' => ['How you stand', array_map(fn (array $p): string => $p[0], MCC_POSES), $pose], 'place' => ['Where you stand', MCC_PLACES, $place]] as $k => [$label, $all, $on]) {
        $o .= "<details id='s-{$k}'><summary>{$label} <small>{$all[$on]}</small></summary><fieldset data-{$k}='1'><legend class='sr'>{$label}</legend><div class='faces wide'>";
        foreach ($all as $v => $name) {
            $o .= "<label><input type='radio' name='{$k}' value='{$v}'" . ($v === $on ? ' checked' : '') . " /><img src='art.php?k=try&amp;f=1&amp;c={$code}&amp;pose=" . ($k === 'pose' ? $v : $pose) . '&amp;place=' . ($k === 'place' ? $v : 'plain') . '&amp;v=' . MCC_PERSON_ART . "' width='96' height='154' alt='' loading='lazy' /><span>{$name}</span></label>";
        }
        $o .= '</div></fieldset></details>';
    }
    echo $form('', $o . '</div>', [], 'studio dressing');

    $kept = look_outfits($id);
    echo "<section class='hangers'><h4>Hangers</h4><ul>";
    for ($n = 1; $n <= MCC_LOOK_OUTFITS; $n++) {
        if (isset($kept[$n])) {
            $c = person_encode(['wear' => look_fits($kept[$n]['wear'], $owned)] + $me);
            $air = look_sum($kept[$n]['wear'])['air'];
            echo "<li><img src='art.php?k=try&amp;f=1&amp;c={$c}&amp;pose=easy&amp;place=plain&amp;v=" . MCC_PERSON_ART . "' width='110' height='176' alt='' loading='lazy' /><b>" . text_show($kept[$n]['name']) . '</b><small>' . ($air !== '' ? MCC_LOOK_AIRS[$air][0] : 'Nothing in particular') . '</small>'
                . $form('wear', "<button>Wear it</button>", ['n' => $n]) . $form('empty', "<button class='ghost'>Take it off the hanger</button>", ['n' => $n]) . '</li>';
        }
    }
    echo '</ul>';
    $free = array_values(array_diff(range(1, MCC_LOOK_OUTFITS), array_keys($kept)));
    echo $free ? $form('keep', "<label for='o-name'>Keep what you have on as</label><span class='row'><input type='text' id='o-name' name='name' maxlength='24' autocomplete='off' placeholder='Sunday' /><button class='ghost'>Hang it up</button></span>", ['n' => $free[0]], 'keep') : '<p>Every hanger is taken.</p>';
    echo "<p class='quiet'>Go out in a different coat and a different hat and your heat drops by " . MCC_LOOK_SLIP[0] . ', once every ' . MCC_LOOK_SLIP[1] . ' hours.</p></section>';

    $cities = array_column($db->all('SELECT `cityid`, `cityname` FROM `cities`'), 'cityname', 'cityid');
    foreach ($cities as $n => $name) {                               // every name at once, for look_how()
        once("city_name_{$n}", fn (): string => (string)$name);
    }
    $want = array_filter(MCC_CLOTHES, fn (array $c, string $p): bool => !isset($owned[$p]) && !in_array($c[6], ['shop', 'street'], true) && (!str_starts_with($c[6], 'city:') || isset($cities[(int)substr($c[6], 5)])), ARRAY_FILTER_USE_BOTH);     // a game need not have all the cities
    echo "<details id='wanted' class='wanted'><summary>Things money alone will not get you <small>" . count($want) . " you do not have</small></summary><ul>";
    foreach ($want as $p => $c) {
        echo "<li><img src='" . $bust($put($code, $c[0], $sign($p))) . "' width='64' height='64' alt='' loading='lazy' /><span><b>{$c[1]}</b><small>" . look_how($p) . '</small></span></li>';
    }
    echo '</ul></details>';
}

// ---- the tailor
if ($at === 'tailor') {
    $city = (int)$ir['location'];
    echo '<p>What is in the window in ' . e(city_name($city)) . ' today. It changes at midnight, and every city has a few things of its own. Nothing here can be sold back.</p>' . ($made ? '' : "<p>It would be easier with a face. <a href='looks.php?at=face'>Make one first</a>, it is free.</p>") . "<ul class='window'>";
    $i = 0;
    $rail = false;
    foreach (look_window($city) as $p => $price) {
        $c = MCC_CLOTHES[$p];
        if ($c[6] === 'street' && !$rail) {
            $rail = true;
            echo "</ul><h4 class='rail'>On the rail by the door</h4><p>What people on the High Street have on. The tailor does not discuss it.</p><ul class='window'>";
        }
        $has = isset($owned[$p]);
        $sold = $i++ === 0;
        $wear = $put($code, $c[0], $sign($p));
        echo "<li><img src='" . (in_array($c[0], ['coat', 'legs', 'shoes', 'hand'], true) ? "art.php?k=try&amp;f=1&amp;c={$wear}&amp;pose=hip&amp;place=plain&amp;v=" . MCC_PERSON_ART . "' width='150' height='240'" : "{$bust($wear)}' width='150' height='150'") . " alt='You in it' loading='lazy' /><div><h4>{$c[1]}</h4>"
            . ($c[8] !== '' ? '<p>' . e($c[8]) . '</p>' : '') . "<p class='quiet'>" . MCC_CLOTHES_SLOTS[$c[0]] . ($c[4] !== '' ? '. ' . MCC_LOOK_AIRS[$c[4]][0] . " {$c[5]}" : '') . (str_starts_with($c[6], 'city:') ? '. Only sold here' : '') . ($sold ? '. Marked down from ' . money_formatter((int)$c[7]) : '') . '</p>'
            . $form('buy', ($has ? "<p class='have'>" . ui_icon('check', 16) . ' You have it</p>' : "<button>Buy it, " . money_formatter($price) . '</button>') . "<details class='gift' id='gift-{$p}'><summary>For somebody else</summary><span class='row'><input type='text' name='for' maxlength='60' autocomplete='off' aria-label='Their name' placeholder='Their name' /><button class='ghost'>Send it, " . money_formatter($price) . '</button></span></details>', ['piece' => $p]) . '</div></li>';
    }
    echo '</ul>';
}
$h->endpage();
