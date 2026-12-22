<?php
declare(strict_types=1);
/**
 * LMCodes: the notebook. What you have noticed, what it led to, and what you keep. The work is in engine/mods/Secrets.php,
 * SecretsBook.php and SecretsGrand.php. It never says how much there is to find: only that there is more.
 */
$macropage = 'secrets.php';
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
if (!secret_ready()) {
    page_stop('A blank notebook', 'Nothing in it, and nothing to write with.', 'book');
}
$id = (int)$userid;
$now = secret_now();
$said = '';
$tab = in_choice('at', ['loose', 'hunts', 'night', 'map', 'call', 'kept'], 'loose', isset($_POST['do']) ? $_POST : $_GET);
$look = in_str('look', 40, '', isset($_POST['do']) ? $_POST : $_GET);
$no = fn (?string $why): string => play_outcome('info', 'Not now', e((string)$why));
$found = null;                                       // what has just been looked at closely

if (isset($_POST['do'])) {
    $do = in_choice('do', ['take', 'choose', 'use', 'wear', 'offer', 'back', 'swap', 'pedlar', 'paste', 'tell', 'show', 'ring'], '', $_POST);
    $keep = in_str('keep', 24, '', $_POST);
    if (!verify_csrf_code('secrets', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'take') {
        $r = secret_take($id, $look, in_str('answer', 60, '', $_POST));
        if ($r['why'] !== '') {
            $said = $no($r['why']);
            $look = '';
        } elseif (isset($r['word'])) {
            $said = play_outcome('win', 'You pick it up', 'A long way off, a woman is speaking. You catch one word before the line goes: <b class="sc-word">' . e($r['word']) . '</b>');
            [$look, $tab] = ['', 'call'];
        } elseif ($r['wrong']) {
            $said = $r['shut'] > $now ? play_outcome('lose', 'It has had enough of you', 'Nothing gives. Leave it alone until ' . date('H:i', $r['shut']) . ', city time, and read your notes again.') : play_outcome('info', 'Nothing gives', 'That is not it. Your notes may know better.');
        } else {
            $found = $r;
            $look = '';
            $tab = $r['key'][0] === 'h' ? 'hunts' : 'loose';
        }
    } elseif ($do === 'choose') {
        $r = secret_choose($id, in_str('hunt', 24, '', $_POST), in_str('way', 1, '', $_POST));
        $tab = 'hunts';
        if ($r['why'] !== '') {
            $said = $no($r['why']);
        } else {
            $found = $r + ['entry' => null];
        }
    } elseif ($do === 'use') {
        $k = secret_files()['keeps'][$keep] ?? null;
        $why = secret_use($id, $keep);
        $said = $why === null ? play_outcome('win', e($k['name'] ?? 'Used'), 'It worked. It will not work again.') : $no($why);
    } elseif ($do === 'wear') {
        $why = secret_wear($id, $keep);
        $said = $why === null ? '' : $no($why);
    } elseif ($do === 'offer') {
        $why = secret_offer($id, in_int('gives', 0, $_POST), in_int('wants', 0, $_POST));
        $said = $why === null ? play_outcome('info', 'Your offer is up', 'Whoever has that piece to spare can take it. Yours is put by until then.') : $no($why);
    } elseif ($do === 'back') {
        $why = secret_offer_back($id, in_int('swap', 0, $_POST));
        $said = $why === null ? play_outcome('info', 'Taken back', 'The piece is yours again.') : $no($why);
    } elseif ($do === 'swap') {
        $why = secret_swap($id, in_int('swap', 0, $_POST));
        $said = $why === null ? play_outcome('win', 'A fair swap', 'One corner for another. You both think you got the better of it.') : $no($why);
    } elseif ($do === 'pedlar') {
        $got = 0;
        $why = secret_pedlar($id, $got);
        $said = $why === null ? play_outcome('win', "Piece {$got}", 'The pedlar counts yours twice and does not ask what they are of.') : $no($why);
    } elseif ($do === 'paste') {
        $why = secret_paste($id);
        $said = $why === null ? play_outcome('jackpot', 'It is all there', 'You smooth the last corner down with your thumb. Now that the tears are gone you can see that somebody has drawn on it. After dark, hold it up against the real one.') : $no($why);
    } elseif ($do === 'tell') {
        $r = secret_night_tell($id, is_array($_POST['a'] ?? null) ? array_map(fn ($v): string => is_string($v) ? substr($v, 0, 120) : '', $_POST['a']) : [], in_str('false', 24, '', $_POST));
        $said = $r['why'] !== '' ? $no($r['why']) : ($r['done']
            ? play_outcome('jackpot', 'That is what happened', implode(' ', $r['said']), $r['gains'])
            : play_outcome('info', 'It does not hang together yet', ['Not one part of it holds up.', 'One part of it holds up.', 'Two parts of it hold up.', 'Three parts of it hold up.', 'Four parts of it hold up.', 'All but one part of it holds up.'][$r['right']] . ' Read them again, and sleep on it.'));
    } elseif ($do === 'show') {
        $why = secret_show_to($id, in_str('to', 40, '', $_POST), in_str('find', 24, '', $_POST));
        $said = $why === null ? play_outcome('win', 'They copied it down', 'Neither of you says anything for a while.') : $no($why);
        $tab = 'night';
    } elseif ($do === 'ring') {
        $why = secret_ring($id, in_str('answer', 12, '', $_POST));
        $said = $why === null ? play_outcome('jackpot', '&ldquo;There you are,&rdquo; she says', 'A very old voice, and not at all surprised. &ldquo;One more. That makes one more.&rdquo; You talk until it gets light. She tells you where the exchange was, and that the back door sticks.') : $no($why);
    }
    player_refresh();
}

$s = secret_state($id);
$list = secret_keep_list($id, $s, (int)$ir['level'], $now)['list'];
$hunts = secret_hunts($s);
$keeps = secret_keeps($s);
$night = array_filter(secret_night_finds(), fn (string $k): bool => isset($s['found']["f:{$k}"]), ARRAY_FILTER_USE_KEY);
$heard = array_flip(array_map('intval', array_column($db->all('SELECT `n` FROM `v4_secret_heard` WHERE `userid` = ?', [$id]), 'n')));
$city = (int)$ir['location'];
$token = request_csrf_code('secrets');
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form('secrets.php', 'secrets', $inner, ['do' => $do, 'at' => $tab] + $more, $class, $token);
$bare = fn (string $html): string => str_replace(['[', ']'], '', $html);

/** One entry as it is written in the notebook. */
$entry = function (string $key, bool $big = false) use ($id, $s, $bare): string {
    [$e, $vars, $seed] = secret_entry($id, $key, $s);
    [$where, $at] = $s['found'][$key] ?? [0, 0];
    return "<article class='sc-entry" . ($big ? ' big' : '') . "'>" . secret_draw($e['pic'] ?? 'tin', $big ? 112 : 64) . '<div><h5>' . e($e['title']) . "</h5><p class='when'>" . ($where > 0 ? e(city_name($where)) . ', ' : '') . date('j M, H:i', $at) . "</p><p class='seen'>"
        . $bare(secret_text($e['pass'], $vars, $where, $seed)) . "</p><div class='words'>" . secret_text($e['body'], $vars, $where, $seed) . '</div></div></article>';
};

echo "<header class='sc-head'><h3>Notebook</h3></header>{$said}";

// ---- something in front of you
if ($look !== '') {
    $key = secret_behind($id, $look, secret_reach($list, $ir), $city, $now);
    if ($key === '') {
        echo "<section class='stop'>" . secret_draw('door', 96) . "<h3>Nobody here</h3><p>Whatever it was, it is not there now. Things keep their own hours. It may be back.</p><a class='btn ghost' href='secrets.php'>Your notebook</a></section>";
    } else {
        [$e, $vars, $seed] = secret_entry($id, $key, $s);
        $ask = $e['ask'] ?? '';
        [$kind, $var] = explode(':', $ask) + [1 => ''];
        $shut = $s['threads'][explode(':', $key)[1] ?? '']['shut'] ?? 0;
        $field = match ($kind) {
            'code' => "<label for='answer'>The numbers</label><input id='answer' name='answer' type='text' inputmode='numeric' maxlength='12' autocomplete='off' required />",
            'word' => "<label for='answer'>The word</label><input id='answer' name='answer' type='text' maxlength='20' autocomplete='off' autocapitalize='characters' spellcheck='false' required />",
            'tune' => "<label for='answer'>The notes</label><input id='answer' name='answer' type='text' maxlength='20' autocomplete='off' autocapitalize='characters' spellcheck='false' required /><div class='sc-keys' data-keys hidden>" . implode('', array_map(fn (string $n): string => "<button type='button' data-note='{$n}'>{$n}</button>", MCC_SECRET_NOTES)) . "<button type='button' class='ghost' data-note=''>Start again</button></div>",
            'pick' => "<label for='answer'>The name</label><select id='answer' name='answer'>" . implode('', array_map(fn (string $k, string $v): string => "<option value='" . e($k) . "'>" . e($v) . '</option>', array_keys($o = secret_options($seed, $vars[trim($var, '{}')])), $o)) . '</select>',
            default => '',
        };
        echo "<section class='sc-look'>" . secret_draw($key === 'c' ? 'phone' : ($e['pic'] ?? 'tin'), 220) . '<div><h4>' . $bare(secret_text($e['pass'], $vars, $city, $seed)) . '</h4>'
            . ($shut > $now ? "<p>It wants to be left alone until " . date('H:i', $shut) . ', city time.</p>'
                : $form('take', "<div class='sc-ask'>{$field}<button class='big'>" . ($key === 'c' ? 'Answer it' : ($field === '' ? 'Look closer' : 'Try it')) . '</button></div>', ['look' => $look]))
            . "<p><a href='secrets.php" . ($key[0] === 'h' && isset($s['threads'][explode(':', $key)[1]]) ? '?at=hunts' : '') . "'>Read your notes first</a></p></div></section>";
        $h->endpage();
        exit;
    }
}
if ($found !== null) {
    echo "<section class='outcome o-win sc-new' data-outcome='win' role='status'>" . ($found['entry'] !== null ? $entry($found['key'], true) : '');
    if (isset($found['finish'])) {
        echo "<div class='sc-end'><h4>" . e($found['finish']['title']) . "</h4><div class='words'>" . secret_text($found['finish']['body'], $found['vars'], $found['city'], $found['seed']) . '</div></div>';
    }
    echo ($found['said'] ? "<p class='sc-got'>" . implode('<br>', $found['said']) . '</p>' : '')
        . (array_filter($found['gains']) ? preg_replace('~^.*?(<ul class=.gains.*</ul>).*$~s', '$1', play_outcome('info', '', '', $found['gains'])) : '') . '</section>';
}

$tabs = ['loose' => 'Odds and ends', 'hunts' => $s['threads'] ? 'Looking into' : '', 'night' => count($night) >= 5 ? '9 November' : '', 'map' => $s['pieces'] || isset($s['keeps']['survey']) ? 'A torn map' : '', 'call' => $heard || $s['book']['rang'] > 0 || (secret_wall_full() && count($s['found']) >= MCC_CALL_KNOWN) ? 'Position nine' : '', 'kept' => $s['keeps'] ? 'Kept' : ''];
if (($tabs[$tab] ?? '') === '') {
    $tab = 'loose';
}
if (count(array_filter($tabs)) > 1) {
    echo "<nav class='tabs' aria-label='Parts of the notebook'>";
    foreach (array_filter($tabs) as $k => $name) {
        echo "<a href='secrets.php?at={$k}'" . ($k === $tab ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
    }
    echo '</nav>';
}

// ---- things that stand alone
if ($tab === 'loose') {
    $all = array_filter(array_keys($s['found']), fn (string $k): bool => $k[0] === 'f' && isset(secret_files()['finds'][substr($k, 2)]));
    usort($all, fn (string $a, string $b): int => $s['found'][$b][1] <=> $s['found'][$a][1] ?: strcmp($a, $b));
    $st = in_int('st', 0, $_GET);
    $page = array_slice($all, $st, 12);
    if ($page) {
        echo "<div class='sc-book'>" . implode('', array_map($entry, $page)) . '</div>';
        echo "<nav class='sc-turn'>" . ($st > 0 ? "<a class='btn ghost' href='secrets.php?st=" . max(0, $st - 12) . "'>Later</a>" : '') . (count($all) > $st + 12 ? "<a class='btn ghost' href='secrets.php?st=" . ($st + 12) . "'>Earlier</a>" : '') . '</nav>';
    } else {
        echo "<section class='stop'>" . secret_draw('book', 112) . "<h3>Nothing written yet</h3><p>Not everything in this city is where it should be. A mark on the map, a line in the paper, a light in the wrong window. When something looks odd, press it.</p><a class='btn' href='explore.php'>Look at the map</a></section>";
    }
}

// ---- things that lead somewhere
if ($tab === 'hunts') {
    $open = array_filter($s['threads'], fn (array $t): bool => $t['done'] === 0);
    $shut = array_filter($s['threads'], fn (array $t): bool => $t['done'] > 0);
    uasort($open, fn (array $a, array $b): int => $b['began'] <=> $a['began']);
    uasort($shut, fn (array $a, array $b): int => $b['done'] <=> $a['done']);
    $steps = function (string $hid, int $n) use ($entry): string {
        $out = '';
        for ($i = 0; $i < $n; $i++) {
            $out .= $entry("h:{$hid}:{$i}");
        }
        return $out;
    };
    foreach ($open as $hid => $t) {
        $q = $hunts[$hid] ?? null;
        if ($q === null) {
            continue;
        }
        $vars = secret_vars($hid, $q, $id, $s['cities']);
        $seed = secret_seed($id, $hid);
        echo "<section class='sc-hunt' id='h-{$hid}'><h4>" . e($q['title']) . "</h4><div class='sc-thread'>" . $steps($hid, $t['step']) . "<div class='sc-next'>";
        if ($t['step'] >= count($q['steps'])) {
            echo '<p>It is up to you now.</p>' . $form('choose', implode('', array_map(fn (string $w, string $l): string => "<button name='way' value='" . e($w) . "' class='ghost'>" . e($l) . '</button>', array_keys($q['ways']), $q['ways'])), ['hunt' => $hid], 'sc-ways');
        } elseif ($t['ready'] > $now) {
            $hours = ($t['ready'] - $now) / 3600;
            echo '<p>Nothing more yet. ' . ($hours > 12 ? 'Give it until tomorrow.' : ($hours > 2 ? 'Give it a few hours.' : 'Give it an hour or so.')) . '</p>';
        } else {
            $step = $q['steps'][$t['step']];
            $hints = array_filter($step['hints'], fn (int $i): bool => $now - $t['ready'] > MCC_SECRET_HINTS[min($i, 2)], ARRAY_FILTER_USE_KEY);
            echo '<p>There is more to this. It is out there now, or will be at its hour.</p>';
            foreach ($hints as $i => $hint) {
                echo "<details><summary>" . ['A thought, if you want one', 'A plainer one', 'Just say it'][min($i, 2)] . '</summary><p>' . secret_text($hint, $vars, $city, $seed) . '</p></details>';
            }
        }
        echo '</div></div></section>';
    }
    if ($shut) {
        echo "<h4>Seen through</h4>";
        $asked = in_str('hunt', 24, '', $_GET);
        foreach ($shut as $hid => $t) {
            $q = $hunts[$hid] ?? null;
            if ($q === null) {
                continue;
            }
            $end = $q['ends'][$t['way']] ?? null;
            $vars = secret_vars($hid, $q, $id, $s['cities']);
            $seed = secret_seed($id, $hid);
            echo "<details class='sc-hunt done' id='h-{$hid}'" . ($asked === $hid ? ' open' : '') . '><summary>' . e($q['title']) . '<small>' . date('j F', $t['done']) . "</small></summary><div class='sc-thread'>" . $steps($hid, $t['step'])
                . ($end === null ? '' : "<div class='sc-end'><h5>" . e($end['title']) . "</h5><div class='words'>" . secret_text($end['body'], $vars, $city, $seed) . '</div></div>'
                    . ($end['letter'] !== '' && $t['post'] === 0 ? "<blockquote class='sc-letter'>" . secret_text($end['letter'], $vars, $city, $seed) . '</blockquote>' : '')) . '</div></details>';
        }
    }
}

// ---- the night
if ($tab === 'night') {
    echo "<p class='lede'>You have started to keep these together. They are about the same night, and one of yours may not be.</p><div class='sc-book'>";
    foreach (array_keys($night) as $k) {
        echo $entry("f:{$k}");
    }
    echo '</div>';
    if ($s['book']['told'] > 0) {
        echo "<section class='sc-told'><h4>What happened</h4><p>" . e(secret_night()['told']) . '</p></section>';
    } elseif (secret_night_ready($id, $s)) {
        $wait = $s['book']['told_at'] + MCC_NIGHT_WAIT - $now;
        echo "<section class='sc-told'><h4>Write it down</h4>";
        if ($s['book']['told_at'] > 0 && $wait > 0) {
            echo '<p>You wrote one account already. Sleep on it, and read them again tomorrow.</p>';
        } else {
            $fields = '';
            foreach (secret_night()['asks'] as $q => [$ask]) {
                $fields .= "<div><label for='a{$q}'>" . e($ask) . "</label><select id='a{$q}' name='a[{$q}]'>" . implode('', array_map(fn (string $a): string => '<option>' . e($a) . '</option>', secret_night_answers($id, $q))) . '</select></div>';
            }
            $fields .= "<div><label for='false'>Which of yours is not to be believed?</label><select id='false' name='false'>" . implode('', array_map(fn (string $k, array $e): string => "<option value='{$k}'>" . e($e['title']) . '</option>', array_keys($night), $night)) . '</select></div>';
            echo '<p>You think you could say what happened. Somebody has been at one of your copies: it does not agree with the others.</p>' . $form('tell', "<div class='sc-account'>{$fields}</div><button class='big'>That is what happened</button>");
        }
        echo '</section>';
    }
    echo "<section class='sc-told'><h4>Compare notes</h4><p>Show one to somebody in the same city, and they can copy it down. Two in a day, or people notice.</p>"
        . $form('show', "<div class='sc-row'><label for='to'>Who</label><input id='to' name='to' type='text' maxlength='40' autocomplete='off' required /><label for='find'>Show them</label><select id='find' name='find'>" . implode('', array_map(fn (string $k, array $e): string => "<option value='{$k}'>" . e($e['title']) . '</option>', array_keys($night), $night)) . "</select><button class='ghost'>Show it</button></div>") . '</section>';
}

// ---- the map
if ($tab === 'map') {
    $whole = isset($s['keeps']['survey']);
    echo "<div class='sc-mapbox' tabindex='0' role='group' aria-label='The map'>" . secret_map_svg($s['pieces'], $whole) . '</div>';
    if ($whole) {
        echo "<p>Somebody drew on your copy, and rubbed it out, and drew on it again. It only shows with the real map behind it, after dark.</p>";
    } elseif (count($s['pieces']) >= MCC_MAP_PIECES) {
        echo $form('paste', "<button class='big'>Paste it together</button>");
    }
    $spare = array_filter($s['pieces'], fn (int $q): bool => $q > 1);
    $gone = array_values(array_diff(range(1, MCC_MAP_PIECES), array_keys($s['pieces'])));
    if (!$whole) {
        $offers = $db->all("SELECT `s`.*, `u`.`username` FROM `v4_secret_swaps` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`state` = 'open' ORDER BY `s`.`userid` = ? DESC, `s`.`id` DESC LIMIT 60", [$id]);
        $mine = array_filter($offers, fn (array $o): bool => (int)$o['userid'] === $id);
        $fit = array_filter($offers, fn (array $o): bool => (int)$o['userid'] !== $id && isset($s['pieces'][(int)$o['wants']]));
        usort($fit, fn (array $a, array $b): int => in_array((int)$b['gives'], $gone, true) <=> in_array((int)$a['gives'], $gone, true));
        echo "<div class='sc-trade'><section><h4>Swap a piece</h4><p>" . ($spare ? 'To spare: ' . implode(', ', array_map(fn (int $n, int $q): string => "<b>{$n}</b>" . ($q > 2 ? ' (' . ($q - 1) . ')' : ''), array_keys($spare), $spare)) . '.' : 'You have none to spare.') . ' Some corners will never turn up on your side of town. Somebody else is wondering where the ones you keep finding belong.</p>';
        if ($s['pieces'] && $gone) {
            echo $form('offer', "<div class='sc-row'><label for='gives'>My piece</label><select id='gives' name='gives'>" . implode('', array_map(fn (int $n): string => "<option>{$n}</option>", array_keys($spare + $s['pieces']))) . "</select><label for='wants'>for piece</label><select id='wants' name='wants'>" . implode('', array_map(fn (int $n): string => "<option>{$n}</option>", $gone)) . "</select><button class='ghost'>Offer it</button></div>");
        }
        foreach ($mine as $o) {
            echo $form('back', "<span>Your {$o['gives']} for a {$o['wants']}</span><button class='ghost'>Take it back</button>", ['swap' => $o['id']], 'sc-deal');
        }
        foreach (array_slice($fit, 0, 12) as $o) {
            echo $form('swap', "<span><a href='viewuser.php?u={$o['userid']}'>" . e((string)$o['username']) . "</a> has <b>{$o['gives']}</b>" . (in_array((int)$o['gives'], $gone, true) ? '' : ', which you have,') . " and wants your <b>{$o['wants']}</b></span><button class='ghost'>Swap</button>", ['swap' => $o['id']], 'sc-deal');
        }
        echo "</section><section><h4>The pedlar</h4><p>Three you can spare, for one you have not got. The pedlar will not say which.</p>"
            . (array_sum($spare) - count($spare) >= MCC_MAP_SPARE && $gone ? $form('pedlar', "<button>Three for one</button>") : "<p class='quiet'>Come back with three to spare.</p>") . '</section></div>';
    }
}

// ---- the last call
if ($tab === 'call') {
    $sure = array_flip(array_map('intval', array_column($db->all('SELECT `n` FROM `v4_secret_wall`'), 'n')));
    echo "<p class='lede'>One word at a time, whoever picks up. What enough people have heard is written in ink. What only you have heard is in pencil.</p><p class='sc-wall'>";
    foreach (secret_wall_words() as $n => $w) {
        echo isset($sure[$n]) ? '<b>' . e($w) . '</b> ' : (isset($heard[$n]) ? '<i title="Only you are sure of this">' . e($w) . '</i> ' : "<span aria-label='missing'></span> ");
    }
    echo '</p>';
    if ($s['book']['rang'] > 0) {
        echo '<p>You rang her back on ' . date('j F', $s['book']['rang']) . '. She says to come by.</p>';
    } elseif (secret_wall_full()) {
        echo "<section class='sc-told'><h4>Ring her back</h4><p>The number on your own line is <b class='sc-word'>" . secret_number($id) . "</b>.</p>" . $form('ring', "<div class='sc-row'><label for='answer'>What do you say?</label><input id='answer' name='answer' type='text' inputmode='numeric' maxlength='8' autocomplete='off' required /><button>Ring</button></div>") . '</section>';
    }
}

// ---- what you keep
if ($tab === 'kept') {
    $by = ['room' => [], 'power' => [], 'wear' => [], 'shelf' => []];
    foreach ($s['keeps'] as $k => [$at, $used]) {
        if (isset($keeps[$k])) {
            $by[$keeps[$k]['kind']][$k] = $keeps[$k] + ['at' => $at, 'used' => $used];
        }
    }
    $others = [];
    if ($by['room']) {
        foreach ($db->all('SELECT `k`.`keep`, `k`.`userid`, `u`.`username` FROM `v4_secret_keeps` AS `k` INNER JOIN `users` AS `u` ON `u`.`userid` = `k`.`userid` WHERE `k`.`keep` IN (' . implode(', ', array_fill(0, count($by['room']), '?')) . ') AND `k`.`userid` <> ? ORDER BY `k`.`at` DESC LIMIT 80', [...array_keys($by['room']), $id]) as $r) {
            $others[$r['keep']][] = "<a href='viewuser.php?u={$r['userid']}'>" . e((string)$r['username']) . '</a>';
        }
    }
    foreach ($by['room'] as $k => $d) {
        echo "<section class='sc-room'>" . secret_draw($d['pic'], 132) . '<div><h4>' . e($d['name']) . '</h4><p>' . e($d['line']) . '</p><p class="quiet">' . (isset($others[$k]) ? 'Scratched inside the door: ' . implode(', ', array_slice($others[$k], 0, 8)) . (count($others[$k]) > 8 ? ', and others' : '') . '.' : 'Yours is the only name scratched inside the door.') . '</p></div></section>';
    }
    echo "<div class='sc-kept'>";
    $shelf = explode(',', $s['book']['shelf']);
    foreach ($by['power'] + $by['wear'] + $by['shelf'] as $k => $d) {
        $on = $s['book']['worn'] === $k || in_array($k, $shelf, true);
        echo "<article" . ($d['used'] > 0 ? " class='used'" : '') . '>' . secret_draw($d['pic'], 76) . '<div><h5>' . e($d['name']) . '</h5><p>' . e($d['kind'] === 'wear' ? ucfirst($d['line']) . '.' : $d['line']) . '</p>'
            . ($d['kind'] === 'power' ? ($d['used'] > 0 ? "<p class='quiet'>Used, " . date('j F', $d['used']) . '.</p>' : $form('use', '<button>Use it</button>', ['keep' => $k]))
                : $form('wear', "<button class='ghost'>" . ($d['kind'] === 'wear' ? ($on ? 'Take it off' : 'Wear it') : ($on ? 'Take it off the shelf' : 'Stand it on your shelf')) . '</button>', ['keep' => $k])) . '</div></article>';
    }
    echo "</div><p class='quiet'>What you wear is on your profile. Three things fit on the shelf in <a href='home.php'>your place</a>, where guests can see them.</p>";
}
$h->endpage();
