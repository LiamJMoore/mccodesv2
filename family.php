<?php
declare(strict_types=1);
/**
 * LMCodes: the family. The tree, the portraits and their letters; what an heir has to call on; and the lawyer's office, where a
 * character of level 80 can be retired. The rules are in engine/mods/Family.php, the drawing in engine/mods/FamilyArt.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$who = max(0, in_int('u', 0, $_GET));
$view = in_choice('p', ['crest', 'lawyer'], '', $_GET);
$level = (int)$ir['level'];

/** The five choices that make a crest, with a live drawing (js/page/family.js) and a plain preview without it. */
function family_page_crest(string $crest): string
{
    [$shape, $field, $a, $b, $charge] = crest_parts($crest);
    $row = function (string $what, string $name, array $all, string $now, callable $show) use ($crest): string {
        $out = "<fieldset><legend>{$name}</legend><div class='pick'>";
        foreach ($all as $k => $v) {
            $out .= "<label><input type='radio' name='{$what}' value='{$k}'" . ($k === $now ? ' checked' : '') . "><span>" . $show($k, $v) . '</span></label>';
        }
        return $out . '</div></fieldset>';
    };
    $ink = fn (string $k, string $v): string => "<i style='background:{$v}'></i><small>" . ucfirst($k) . '</small>';
    $one = fn (string $d, string $label, string $rule = ''): string => "<svg viewBox='0 0 100 100' width='34' height='34' aria-hidden='true'><path d='{$d}' fill='currentColor'{$rule}/></svg><small>{$label}</small>";
    return $row('shape', 'Outline', MCC_CREST_SHAPES, $shape, fn ($k, $v) => $one($v[1], $v[0]))
        . $row('a', 'First colour', MCC_CREST_INK, $a, $ink) . $row('b', 'Second colour', MCC_CREST_INK, $b, $ink)
        . $row('field', 'Pattern', MCC_CREST_FIELDS, $field, fn ($k, $v) => $one($v[1] ?: 'M0 0', $v[0]))
        . $row('charge', 'In the middle', MCC_CREST_CHARGES, $charge, fn ($k, $v) => $one($v[1], $v[0], " fill-rule='evenodd'"));
}

/** The words of a character's record: "Crimes 1,204". */
function family_page_facts(array $elder): string
{
    $f = json_decode((string)$elder['facts'], true) ?: [];
    $words = ['crimes' => 'Crimes', 'fights_won' => 'Fights won', 'heists' => 'Heists', 'races_won' => 'Races won', 'cases' => 'Cases cracked', 'relics' => 'Relics found', 'runs' => 'Trading runs', 'bosses' => 'Bosses put down'];
    $out = '<div><dt>Level</dt><dd>' . (int)$elder['level'] . '</dd></div><div><dt>Days in the business</dt><dd>' . number_format(max(1, intdiv((int)$elder['retired'] - (int)$elder['born'], 86400))) . '</dd></div>';
    foreach ($f['counts'] ?? [] as $k => $n) {
        $out .= isset($words[$k]) ? "<div><dt>{$words[$k]}</dt><dd>" . number_format((int)$n) . '</dd></div>' : '';
    }
    return "<dl class='facts'>{$out}</dl>";
}

$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['found', 'reply', 'draw', 'favour', 'wish', 'draft', 'sign', 'tear', 'retire'], '', $_POST);
    if (!verify_csrf_code('family', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'found') {
        $new = family_of($userid) === null;
        $crest = implode('.', array_map(fn ($k) => in_str($k, 12, '', $_POST), ['shape', 'field', 'a', 'b', 'charge']));
        $why = family_found($userid, in_str('name', 40, '', $_POST), $crest, in_int('motto', -1, $_POST));
        $said = $why !== null ? play_outcome('info', 'Not engraved', e($why)) : ($new
            ? play_outcome('win', 'The ' . e(family_of($userid)['name']) . ' family', 'It is on paper now, and paper lasts. You are the first of it.', ['money' => -MCC_FAMILY_FOUND_PRICE])
            : play_outcome('win', 'Engraved', 'The old one has been taken down and the new one is up. The nail was the same.', ['money' => -MCC_FAMILY_CREST_PRICE]));
        $view = $why === null ? '' : $view;
    } elseif ($do === 'reply') {
        $why = family_reply($userid, in_int('letter', 0, $_POST), in_str('way', 1, '', $_POST));
        $said = $why === null ? play_outcome('win', 'Posted', 'It will take them a day or so to find their glasses.') : play_outcome('info', 'Not posted', e($why));
    } elseif ($do === 'draw') {
        $r = family_draw($userid);
        $said = is_int($r) ? play_outcome('win', 'The trust pays', 'The lawyer counts it twice and hands it over as if it were theirs.', ['money' => $r]) : play_outcome('info', 'Nothing today', e($r));
    } elseif ($do === 'favour') {
        $what = in_str('what', 12, '', $_POST);
        $why = family_favour($userid, $what);
        $said = $why === null ? play_outcome('win', MCC_FAMILY_FAVOURS[$what][0], e(MCC_FAMILY_FAVOURS[$what][2])) : play_outcome('info', 'You kept the name to yourself', e($why));
    } elseif ($do === 'wish') {
        $why = family_wish_done($userid);
        $said = $why === null ? play_outcome('jackpot', 'It is done', 'You write and tell them. The next morning somebody comes to change the frame for a gold one, already paid for. There is something in the back of the clock.', ['crystals' => MCC_FAMILY_WISH_CRYSTALS])
            : play_outcome('info', 'Not yet', 'You are not there yet, or you have told them already.');
    } elseif ($do === 'draft') {
        $why = family_draft($userid, ['trait' => in_str('trait', 12, '', $_POST), 'start' => is_array($_POST['start'] ?? null) ? $_POST['start'] : [], 'place' => in_str('place', 12, '', $_POST), 'wish' => in_str('wish', 12, '', $_POST), 'name' => in_str('heir', 40, '', $_POST), 'words' => in_str('words', 200, '', $_POST)]);
        $said = $why === null ? play_outcome('info', 'Drafted', 'Nothing has happened to you. Read it through below.') : play_outcome('info', 'The pen stops', e($why));
        $view = 'lawyer';
    } elseif ($do === 'sign') {
        $why = family_sign($userid);
        $said = $why === null ? play_outcome('info', 'Signed, and in the drawer', 'Nothing has happened to you, and nothing will unless you come back tomorrow and do it yourself.') : play_outcome('info', 'Not signed', e($why));
        $view = 'lawyer';
    } elseif ($do === 'tear') {
        $said = family_tear($userid) ? play_outcome('info', 'Torn up', 'The lawyer looks relieved, and then sends you a bill, and then tears that up too.') : play_outcome('info', 'Nothing to tear', 'There are no papers here.');
        $view = 'lawyer';
    } else {
        $why = family_retire($userid, in_int('generation', 0, $_POST), in_str('typed', 80, '', $_POST));
        if ($why === null) {
            $f = family_of($userid);
            $said = play_outcome('jackpot', 'You are the ' . family_nth($f['generation']) . ' of the ' . e($f['name']) . ' family', 'A car comes at dusk. Somebody who taught you everything gets into it and does not look back, because they told you never to. Then you are standing in the hall, with the keys.');
        } else {
            $said = play_outcome('info', 'Nothing was carried out', e($why));
        }
        $view = $why === null ? '' : 'lawyer';
    }
    player_refresh();
    $level = (int)$ir['level'];
    $who = 0;
}
$mine = $who === 0 || $who === $userid;
if ($mine) {
    family_tend($userid);
}
$id = $mine ? $userid : $who;
$f = family_of($id);
$token = $mine ? request_csrf_code('family') : '';
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form('family.php', 'family', $inner, $hidden, $class, $token);

// ---- somebody else's, or nobody's ------------------------------------------------------------------------------------------
if (!$mine) {
    $them = $db->row('SELECT `username`, `level` FROM `users` WHERE `userid` = ?', [$who]);
    if ($them === null || $f === null) {
        page_stop('No family by that name', $them === null ? 'There is no such player.' : 'They have not put a name to it yet.', 'users', 'family.php', 'Your own family');
    }
}
if ($f === null || $view === 'crest') {
    $first = $f === null;
    $open = $level >= MCC_FAMILY_FOUND_LEVEL;
    echo $said . ($first ? "<h3>A name for it</h3><p class='lede'>So far it is only you. Put a name and a crest to it, and there is something to belong to: a tree on the wall, a line on your profile, and one day, if you ever want it, somebody to hand it all to.</p>"
        : "<h3>The engraver</h3><p class='lede'>A new name, crest or motto costs " . money_formatter(MCC_FAMILY_CREST_PRICE) . ". The tree stays as it is. <a href='family.php'>Back to the family</a></p>");
    $crest = $f['crest'] ?? 'heater.bend.soot.oxblood.key';
    $posted = implode('.', array_map(fn ($k) => in_str($k, 12, '', $_POST), ['shape', 'field', 'a', 'b', 'charge']));
    $crest = crest_parts($posted) !== null ? $posted : $crest;
    if (!$open) {
        echo "<div class='engrave shut'>" . crest_svg($crest, 200) . "<p class='needs'>" . ui_icon('lock', 18) . ' The engraver opens the door at level ' . MCC_FAMILY_FOUND_LEVEL . '. You are level ' . $level . '.</p></div>';
        $h->endpage();
        exit;
    }
    $motto = in_int('motto', $f['motto'] ?? 0, $_POST);
    $opts = '';
    foreach (MCC_FAMILY_MOTTOES as $k => $words) {
        $opts .= "<option value='{$k}'" . ($k === $motto ? ' selected' : '') . '>' . e($words) . '</option>';
    }
    $price = $first ? MCC_FAMILY_FOUND_PRICE : MCC_FAMILY_CREST_PRICE;
    echo $form("<div class='seal' id='seal'>" . crest_svg($crest, 220) . "<label>Family name<input type='text' name='name' maxlength='20' required value='" . e(in_str('name', 40, $f['name'] ?? '', $_POST)) . "' autocomplete='off' /></label><label>Motto<select name='motto'>{$opts}</select></label>
<button class='big'>" . ($first ? 'Found the family' : 'Have it engraved') . ' for ' . money_formatter($price) . "</button></div><div class='choices'>" . family_page_crest($crest) . '</div>', ['do' => 'found'], 'engrave');
    $h->endpage();
    exit;
}

// ---- the lawyer ----------------------------------------------------------------------------------------------------------------
if ($mine && $view === 'lawyer') {
    $me = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$userid]);
    $state = family_papers($f);
    $bars = family_bars($me);
    $old = in_array('oldmoney', $f['traits'], true);
    $pool = max(0, (int)$me['money']) + max(0, (int)$me['bankmoney']) + max(0, (int)$me['cybermoney'])
        + (int)$db->value('SELECT (SELECT COALESCE(SUM(`cash`), 0) FROM `v4_estate` WHERE `userid` = ?) + (SELECT COALESCE(SUM(`vault`), 0) FROM `v4_islands` WHERE `userid` = ?)', [$userid, $userid]);
    [$pool, $keep, $lost] = family_shares($pool, $old);
    $spouse = marriage_spouse($userid);
    $p = $f['papers'] + ['trait' => '', 'start' => [], 'place' => '', 'wish' => '', 'name' => '', 'words' => ''];
    $words = (string)hex2bin($p['words']);
    echo "{$said}<h3>The lawyer&rsquo;s office</h3><p class='lede'>From level " . MCC_FAMILY_LEVEL . " you can retire this character and carry on as their heir. You never have to. <a href='family.php'>Back to the family</a></p>
<section class='deed'><div class='col keep'><h4>" . ui_icon('check', 20) . "Comes with you</h4><ul>
<li>Your home, everything fitted in it, and your island</li><li>Your cars and everything in your bag</li><li>Friends, gang, phone book and mail</li><li>Medals, merits, relics, plaques and records</li><li>Crystals, donator days and shares</li><li>Every trait the family has, and one more</li>
<li><b>" . money_formatter($keep) . "</b> of the " . money_formatter($pool) . " you have in cash, banks and vaults, held in trust. It is half, and at most " . money_formatter($old ? MCC_FAMILY_TRUST_CAP_OLD : MCC_FAMILY_TRUST_CAP) . "</li></ul></div>
<div class='col lose'><h4>" . ui_icon('alert', 20) . "Stays behind, for good</h4><ul>
<li><b>Level {$level}</b>. The heir starts at level 1</li><li>Strength, agility, guard, labour and IQ, back to 10 each plus how they grew up</li><li>Energy, brave and health, back to where a beginner starts</li><li>Skill points and everything learned with them</li><li>Certificates, and the job</li>
<li><b>" . money_formatter($lost) . "</b>, which nobody gets</li>" . ($spouse !== null ? '<li>Your marriage to ' . e((string)$spouse['username']) . '. They keep half the joint account and a place in the tree, and you can marry again</li>' : '') . "</ul></div>
<div class='col hold'><h4>" . ui_icon('lock', 20) . 'So that it is fair on everybody</h4><ul><li>The best of the bag stays locked until the heir is the size for it. A weapon of power 100 opens at level ' . family_gear_level(100, 0) . '</li><li>A grand house counts in the gym only as far as the heir&rsquo;s level does</li><li>The family home cannot be sold before level ' . MCC_FAMILY_ENTAIL . '</li>
<li>The trust pays 2.5 days of crime at every fifth level, and what is left at level ' . MCC_FAMILY_LEVEL . '</li></ul></div></section>';
    if ($level < MCC_FAMILY_LEVEL) {
        echo "<p class='needs'>" . ui_icon('lock', 18) . ' The lawyer will talk to you at level ' . MCC_FAMILY_LEVEL . ". You are level {$level}. Below is what a family can hold.</p>" . family_page_traits($f);
        $h->endpage();
        exit;
    }
    if (in_array($state, ['resting', 'ready', 'lapsed'], true) || ($state === 'draft' && in_str('again', 1, '', $_GET) !== '1')) {
        $t = MCC_FAMILY_TRAITS[$p['trait']];
        $starts = implode(' and ', array_map(fn ($s) => lcfirst(MCC_FAMILY_STARTS[$s]['name']), $p['start']));
        echo "<section class='papers'><header>" . crest_svg($f['crest'], 64) . '<div><h4>I, ' . e($ir['username']) . '</h4><p>of the ' . e($f['name']) . ' family, ' . family_nth($f['generation']) . " generation, being of sound mind and no fixed intentions</p></div></header><dl>
<div><dt>Leave the family</dt><dd>{$t['name']}<small>" . family_does($p['trait']) . '</small></dd></div>
<div><dt>And everything above to</dt><dd>' . ($p['name'] !== '' ? e($p['name']) : e($ir['username']) . ', the younger') . "<small>who grew up {$starts}</small></dd></div>
<div><dt>And retire to</dt><dd>" . MCC_FAMILY_PLACES[$p['place']][0] . '</dd></div>
<div><dt>Leaving undone</dt><dd>' . MCC_FAMILY_WISHES[$p['wish']][2] . '</dd></div>' . ($words !== '' ? '<div><dt>Last words</dt><dd class="hand">' . e($words) . '</dd></div>' : '') . '</dl>';
        $tear = $form("<button class='ghost'>Tear it up</button>", ['do' => 'tear'], 'small');
        if ($state === 'draft') {
            echo "<p>This is only a draft. Signing it changes nothing either: it goes in a drawer for a day, and then waits a week for you to come back and carry it out.</p><div class='acts'>" . $form("<button class='big'>Sign it</button>", ['do' => 'sign']) . "<a class='btn ghost' href='family.php?p=lawyer&amp;again=1'>Change something</a>{$tear}</div>";
        } elseif ($state === 'resting') {
            $left = $f['signed'] + MCC_FAMILY_COOL - time();
            echo "<p>Signed, and in the drawer. You can carry it out in <b><time data-left='{$left}' data-reload>" . time_left($left) . '</time></b>. Sleep on it. That is what the drawer is for.</p><div class="acts">' . $tear . '</div>';
        } elseif ($state === 'lapsed') {
            echo '<p>It lay in the drawer for a week and you did not come, which is an answer. It no longer means anything. Tear it up, or start another.</p><div class="acts">' . $tear . '</div>';
        } else {
            $left = $f['signed'] + MCC_FAMILY_OPEN - time();
            echo '<p>It has had its day in the drawer. It is good for another ' . time_left($left) . ', and then it lapses by itself.</p>';
            if ($bars) {
                echo "<ul class='bars'><li>" . implode('</li><li>', array_map(e(...), $bars)) . '</li></ul><div class="acts">' . $tear . '</div>';
            } else {
                echo $form("<label for='typed'>To retire " . e($ir['username']) . ', level ' . $level . ", for good, type that name.</label><input type='text' id='typed' name='typed' autocomplete='off' autocapitalize='off' spellcheck='false' required /><button class='danger big'>Retire, and carry on as the heir</button><small>There is no way back that you can take yourself.</small>", ['do' => 'retire', 'generation' => $f['generation']], 'last') . "<div class='acts'>{$tear}</div>";
            }
        }
        echo '</section>';
        $h->endpage();
        exit;
    }
    // the draft
    $open = family_open_traits($f['traits']);
    $two = in_array('aunts', $f['traits'], true);
    $pick = fn (string $name, string $value, bool $on, string $title, string $text, string $does, string $type = 'radio', string $icon = ''): string => "<label class='opt'><input type='{$type}' name='{$name}' value='{$value}'" . ($on ? ' checked' : '') . ($type === 'radio' ? ' required' : '') . '><span>' . ($icon !== '' ? ui_icon($icon, 24) : '') . "<b>{$title}</b><em>{$does}</em><small>{$text}</small></span></label>";
    $out = "<fieldset><legend>1. What you leave the family</legend><p>One trait, for this heir and every one after. New ones open from the ones you have.</p><div class='opts'>";
    foreach ($open as $k) {
        $out .= $pick('trait', $k, $p['trait'] === $k, MCC_FAMILY_TRAITS[$k]['name'], e(MCC_FAMILY_TRAITS[$k]['text']), family_does($k), 'radio', MCC_FAMILY_TRAITS[$k]['icon']);
    }
    $out .= '</div></fieldset><fieldset><legend>2. How the heir grew up</legend><p>' . ($two ? 'Pick two. There were a great many aunts.' : 'Pick one. The next generation will be offered others.') . "</p><div class='opts'>";
    foreach (family_offers($userid, $f['generation'], MCC_FAMILY_STARTS, 1) as $k) {
        $s = MCC_FAMILY_STARTS[$k];
        $does = array_map(fn ($stat, $n) => "+{$n} " . ($stat === 'IQ' ? 'IQ' : $stat), array_keys($s['stats']), $s['stats']);
        $does[] = money_formatter($s['money']);
        $does = array_merge($does, $s['crystals'] > 0 ? [$s['crystals'] . ($s['crystals'] === 1 ? ' crystal' : ' crystals')] : [], ['knows ' . phone_book()[$s['phone']]['name']]);
        $out .= $pick('start[]', $k, in_array($k, $p['start'], true), $s['name'], e($s['text']), e(implode(', ', $does)), $two ? 'checkbox' : 'radio');
    }
    $out .= "</div></fieldset><fieldset><legend>3. Where you go</legend><p>It is where the letters come from.</p><div class='opts'>";
    foreach (MCC_FAMILY_PLACES as $k => [$name, $text]) {
        $out .= $pick('place', $k, $p['place'] === $k, "<svg class='view' viewBox='0 22 100 48' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>" . family_backdrop($k) . "</svg>{$name}", $text, '');
    }
    $out .= "</div></fieldset><fieldset><legend>4. What you never got round to</legend><p>The heir can finish it, and your frame turns to gold.</p><div class='opts'>";
    foreach (family_offers($userid, $f['generation'], MCC_FAMILY_WISHES, 2) as $k) {
        $out .= $pick('wish', $k, $p['wish'] === $k, MCC_FAMILY_WISHES[$k][2], e(MCC_FAMILY_WISHES[$k][3]), '');
    }
    $out .= "</div></fieldset><fieldset><legend>5. The rest</legend><div class='two'><label>The heir&rsquo;s name<input type='text' name='heir' maxlength='32' value='" . e($p['name']) . "' autocomplete='off' /><small>Leave it empty to pass on your own</small></label><label>Last words, for under the portrait<input type='text' name='words' maxlength='160' value='" . e($words) . "' autocomplete='off' /><small>Up to 160 letters. Everybody can read them</small></label></div></fieldset>";
    echo $form($out . "<button class='big'>Draw it up</button><p class='quiet'>Nothing happens to you yet. You read it, you sign it, it lies in a drawer for a day, and then you decide again.</p>", ['do' => 'draft'], 'draft');
    $h->endpage();
    exit;
}

// ---- the family itself -------------------------------------------------------------------------------------------------------------
$elders = family_elders($id);
$living = $mine ? $ir['username'] : (string)$them['username'];
$their_level = $mine ? $level : (int)$them['level'];
$spouse = marriage_spouse($id);
$q = $mine ? '' : "u={$id}&";
$g = in_int('g', 0, $_GET);
$elder = null;
foreach ($elders as $el) {
    $elder = (int)$el['generation'] === $g ? $el : $elder;
}
echo "{$said}<header class='fam-top'>" . crest_svg($f['crest'], 92) . '<div><h3>The ' . e($f['name']) . ' family</h3><p>' . e(MCC_FAMILY_MOTTOES[$f['motto']] ?? '') . '</p><small>' . ucfirst(family_nth($f['generation'])) . ' generation, since ' . date('F Y', $f['founded'])
    . ($mine ? " <a href='family.php?p=crest'>Change the crest</a>" : " <a href='viewuser.php?u={$id}'>" . e($living) . '&rsquo;s profile</a>') . '</small></div></header>';
if ($elder !== null) {
    echo "<section class='elder' id='elder'>" . family_portrait_svg($elder, 220) . '<div><h4>' . e((string)$elder['name']) . '</h4><p>' . ucfirst(family_nth((int)$elder['generation'])) . ' of the family. Retired ' . date('j F Y', (int)$elder['retired']) . ' to ' . lcfirst(MCC_FAMILY_PLACES[$elder['place']][0]) . '.' . ($elder['spouse'] !== '' ? ' Married to ' . e((string)$elder['spouse']) . '.' : '') . '</p>'
        . ($elder['words'] !== '' ? '<blockquote>' . e((string)$elder['words']) . '</blockquote>' : '') . family_page_facts($elder) . '<p>' . ui_icon(MCC_FAMILY_TRAITS[$elder['trait']]['icon'], 20) . ' Left the family <b>' . MCC_FAMILY_TRAITS[$elder['trait']]['name'] . '</b>: ' . family_does($elder['trait']) . "</p><a class='btn ghost' href='family.php" . ($mine ? '' : "?u={$id}") . "'>Hang them back up</a></div></section>";
}
$under = $side = '';                       // what goes below the tree, and beside it
if ($mine && $f['generation'] > 1) {
    $last = end($elders);
    // the post
    $post = family_post($userid, $f, $last, $living, $level);
    $side .= "<section class='post' id='post'><h4>Letters from " . e((string)$last['name']) . '</h4>';
    foreach ($post as $i => $l) {
        $gains = [];
        foreach ($l['gives'] as $what => $n) {
            $gains[] = match ($what) { 'crystals' => "{$n} crystals", 'cool' => "{$n} points off your heat", 'money' => 'money in the envelope', default => "{$n}% of your {$what} back" };
        }
        $body = '<div class="sheet">' . nl2br(e($l['text'])) . '</div>';
        if ($l['ask']) {
            $acts = '';
            foreach ($l['ask'] as $w => $label) {
                $acts .= "<button name='way' value='{$w}' class='ghost'>" . e($label) . '</button>';
            }
            $body .= $form($acts, ['do' => 'reply', 'letter' => $l['id']], 'answers');
        } elseif ($l['said'] !== '') {
            $body .= '<p class="said">You: ' . e(lcfirst($l['said'])) . '.</p>' . ($l['answer'] !== '' ? '<div class="sheet">' . nl2br(e($l['answer'])) . '</div>' . ($gains ? '<p class="said">Enclosed: ' . implode(', ', $gains) . '.</p>' : '') : '<p class="quiet">They have not answered yet.</p>');
        }
        $label = date('j M', $l['at']) . ($l['ask'] ? ', wants an answer' : ($l['said'] !== '' && $l['answer'] === '' ? ', answer on its way' : ''));
        $side .= '<details id="l-' . $l['id'] . '"' . ($i === 0 ? ' open' : '') . "><summary>{$label}" . ($l['new'] ? " <span class='tag gold'>New</span>" : '') . "</summary>{$body}</details>";
    }
    if (array_filter($post, fn ($l) => $l['new'])) {
        $db->exec('UPDATE `v4_family_letters` SET `seen` = 1 WHERE `userid` = ? AND `seen` = 0', [$userid]);
    }
    $side .= ($post ? '' : '<p class="quiet">Nothing yet.</p>') . "<p class='quiet'>They write every two or three days.</p></section>";
    // the wish
    $w = family_wish($f);
    if ($w !== null) {
        [, , $task, $why] = MCC_FAMILY_WISHES[$f['wish']];
        $side .= "<section><h4>What they never got round to</h4><p class='hand'>&ldquo;" . e($why) . "&rdquo;</p><p><b>{$task}.</b> " . ($f['wish_done'] > 0 ? 'Done, and the frame is gold.' : number_format($w[0]) . ' of ' . number_format($w[1])) . '</p>'
            . ($f['wish_done'] > 0 ? '' : "<span class='bar' style='--v:" . (int)($w[0] * 100 / $w[1]) . "%'><i></i></span>" . ($w[0] >= $w[1] ? $form("<button class='big'>Write and tell them</button>", ['do' => 'wish']) : "<p class='quiet'>A gold frame for them, " . MCC_FAMILY_WISH_CRYSTALS . ' crystals for you.</p>')) . '</section>';
    }
    // the trust
    if ($f['trust'] > 0) {
        [$due, , $next] = family_trust_due($f, $level);
        $side .= '<section><h4>The trust</h4><p><b class="fig">' . money_formatter($f['trust']) . '</b> held for you. ' . ($due > 0 ? '' : "Pays again at level {$next}" . ($next >= MCC_FAMILY_LEVEL ? ', all of it.' : ': ' . money_formatter(min($f['trust'], days_share(MCC_FAMILY_TRUST_DAYS, $next))) . '.')) . '</p>' . ($due > 0 ? $form('<button class="big">Draw ' . money_formatter($due) . '</button>', ['do' => 'draw']) : '') . '</section>';
    }
    // the name
    $left = family_favours_left($f);
    $under .= '<section><h4>Use the family name</h4><p>' . ($left > 0 ? "Good for {$left} " . ($left === 1 ? 'favour' : 'favours') . ' this week.' : 'You have leaned on it enough this week. It is good again on Monday.') . "</p><ul class='favours'>";
    foreach (MCC_FAMILY_FAVOURS as $k => [$name, $does, , $icon]) {
        $under .= '<li>' . ui_icon($icon, 22) . "<div><b>{$name}</b><small>{$does}</small></div>" . ($left > 0 ? $form("<button class='ghost' aria-label='Ask for: " . e($name) . "'>Ask</button>", ['do' => 'favour', 'what' => $k]) : '') . '</li>';
    }
    $under .= '</ul></section>';
}
if ($mine) {
    $state = family_papers($f);
    $under .= "<section class='law'><h4>The lawyer</h4><p>" . match (true) {
        $state === 'ready' => 'Your papers have had their day in the drawer. They are waiting for you to decide.',
        $state === 'resting' => 'Your papers are signed and in the drawer. Nothing happens unless you come back.',
        $state === 'draft' => 'There is a draft on the desk with your name on it.',
        $level >= MCC_FAMILY_LEVEL => 'You have gone further than most. If you ever want to, you can hand it all to an heir and hang on the wall in a good frame. Read what it means first.',
        default => 'At level ' . MCC_FAMILY_LEVEL . ' you may, if you like, retire into the history books and carry on as your own heir. It is a long way off, and nobody will make you.'
    } . "</p><a class='btn" . ($level >= MCC_FAMILY_LEVEL ? '' : ' ghost') . "' href='family.php?p=lawyer'>" . ($state === 'ready' ? 'Go and decide' : 'What it means to retire') . '</a></section>';
}
echo "<div class='fam'><div><div class='fam-tree'>" . family_tree($f, $elders, $living, $their_level, (string)($spouse['username'] ?? ''), $q) . "</div><div class='fam-side'>{$under}</div></div><div class='fam-side'>{$side}</div></div>" . family_page_traits($f);
$h->endpage();

/** The sixteen traits in their four lines, with the ones the family has. */
function family_page_traits(array $f): string
{
    $open = family_open_traits($f['traits']);
    $out = "<section class='lines'><h4>What runs in the family</h4><p>" . (count($f['traits']) === 0 ? 'Nothing yet. Each character who retires leaves one of these to all who come after.' : count($f['traits']) . ' of ' . count(MCC_FAMILY_TRAITS) . '. Each character who retires leaves one more.') . "</p><div class='four'>";
    foreach (MCC_FAMILY_LINES as $line => $name) {
        $out .= "<div class='line'><h5>{$name}</h5><ol>";
        foreach (MCC_FAMILY_TRAITS as $k => $t) {
            if ($t['line'] === $line) {
                $has = in_array($k, $f['traits'], true);
                $needs = implode(' or ', array_map(fn ($n) => MCC_FAMILY_TRAITS[$n]['name'], $t['needs']));
                $out .= "<li class='" . ($has ? 'has' : (in_array($k, $open, true) ? 'open' : 'far')) . "'>" . ui_icon($has ? 'check' : $t['icon'], 20) . "<div><b>{$t['name']}</b><small>" . rtrim(family_does($k), '.') . ($has ? '. In the family' : ($needs !== '' && !in_array($k, $open, true) ? ". After {$needs}" : '')) . '</small></div></li>';
            }
        }
        $out .= '</ol></div>';
    }
    return $out . '</div></section>';
}
