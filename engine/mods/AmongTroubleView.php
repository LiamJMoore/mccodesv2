<?php
declare(strict_types=1);

/**
 * LMCodes: their trouble, as it is shown: one by itself (known.php?t=12), all of a player's (known.php), a resident's profile, and the street. What a choice does is AmongTrouble.php's.
 * Nothing here changes anything. Names and lines are plain in the row, and are made safe here.
 */
const MCC_TROUBLE_PAST = 6;                     // old ones on the page

/** Text of a trouble, safe for a page, with those in it as links. Only for text that is not inside a link or a button. */
function among_trouble_html(string $text, array $t): string
{
    $mark = [];
    foreach (['R' => [$t['resident'], 'rn'], 'O' => [$t['other'], 'on'], 'W' => [(int)($t['facts']['x'] ?? 0), 'wn']] as $k => [$id, $name]) {
        if ($id > 0) {
            $mark["{{$k}}"] = "\x01{$k}";
            $link["\x01{$k}"] = "<a href='viewuser.php?u={$id}'>" . e((string)($t['facts'][$name] ?? 'somebody')) . '</a>';
        }
    }
    return strtr(e(among_trouble_fill($text, $t, $mark)), $link ?? []);
}

/** Those in it, side by side, with what is between them. */
function among_trouble_stage(array $t, bool $over): string
{
    $k = among_trouble_words()[$t['kind']];
    $f = $t['facts'];
    $who = fn (int $id, string $name, string $is, string $class): string => "<a class='kt-face {$class}' href='viewuser.php?u={$id}'>" . art_face_img($id, 96) . '<b>' . e($name) . '</b><span>' . e($is) . '</span></a>';
    $two = $t['other'] > 0;
    $rel = $two ? match (true) { $f['rel'] === 'friend' => ', ' . (in_array($t['kind'], ['debt', 'feud', 'till', 'price'], true) ? 'on the other side of it' : 'whom it is about'), $over => '', default => ', ' . (str_ends_with($f['rn'], 's') ? "{$f['rn']}'" : explode(' ', $f['rn'])[0] . "'s") . ' ' . $f['rel'] } : '';
    // the line between them hangs, and is pulled tight or cut by how it went
    $line = "<svg class='kt-line' viewBox='0 0 200 60' preserveAspectRatio='none' aria-hidden='true'><path d='M0 22Q100 " . ($over ? 22 : 58) . " 200 22'/></svg>";
    return "<div class='kt-stage kt-" . $t['kind'] . ($over ? ' kt-over kt-' . $t['state'] : '') . ($two ? '' : ' kt-single') . "' style=\"background-image:linear-gradient(#0B0B0D55,#0B0B0DE8),url('" . art_city_url($t['city']) . "')\">"
        . $who($t['resident'], $f['rn'], 'resident, and who asked you', 'kt-asks') . "<div class='kt-between'>{$line}<i>" . ui_icon($k['icon'], 26) . '</i></div>' . ($two ? $who($t['other'], $f['on'], "resident{$rel}", 'kt-other') : "<div class='kt-face kt-place'><i>" . ui_icon('briefcase', 44) . '</i><b>' . e($f['what']) . '</b><span>who are hiring</span></div>') . '</div>';
}

/** What a way takes and what it risks, as chips under its words. */
function among_trouble_price(array $w, array $t): string
{
    $chip = fn (string $icon, string $text, string $class = ''): string => "<span class='kt-chip {$class}'>" . ui_icon($icon, 14) . $text . '</span>';
    $r = e(explode(' ', $t['facts']['rn'])[0]);
    return ($w['mine'] > 0 ? $chip('bank', 'You pay ' . money_formatter($w['mine'])) : '') . ($w['theirs'] > 0 ? $chip('bank', "{$r} pays " . money_formatter($w['theirs'])) : '')
        . (($w['energy'] ?? 0) > 0 ? $chip('bolt', "{$w['energy']} energy") : '') . (($w['brave'] ?? 0) > 0 ? $chip('mask', "{$w['brave']} brave") : '')
        . ($w['chance'] > 0 ? $chip('dice', "{$w['chance']} in 100", 'kt-odds') : '');
}

/** The ways there are at this stage, each a form of its own with its price on it. */
function among_trouble_choices(array $t, array $p, array $me, string $token): string
{
    $at = among_trouble_words()[$t['kind']]['at'][$t['stage']];
    $asks = array_filter($at['ways'], fn (array $w): bool => isset($w['odds']));
    $out = '';
    foreach (among_trouble_ways($t, $p, $me, $asks ? among_name_of($t['userid'], $t['city']) : null) as $k => $w) {
        $small = among_trouble_price($w, $t) . (isset($w['risk']) ? "<span class='kt-risk'>" . e(among_trouble_fill($w['risk'], $t)) . '</span>' : '') . ($w['need'] !== '' ? "<span class='kt-need'>" . e($w['need']) . '</span>' : '');
        $out .= '<li>' . play_form("known.php?t={$t['id']}", 'known', '<button' . ($w['need'] !== '' ? ' disabled' : '') . '><b>' . e(among_trouble_fill($w['say'], $t)) . '</b>' . ($small !== '' ? "<span class='kt-small'>{$small}</span>" : '') . '</button>',
            ['part' => 'trouble', 'do' => 'way', 't' => $t['id'], 'stage' => $t['stage'], 'w' => $k], '', $token) . '</li>';
    }
    return "<ol class='kt-ways'>{$out}</ol>";
}

/** What has been done so far, in order. */
function among_trouble_path(array $t): string
{
    $out = '';
    foreach ($t['facts']['path'] ?? [] as [$stage, $way, $good]) {
        $w = among_trouble_words()[$t['kind']]['at'][$stage]['ways'][$way] ?? null;
        $out .= $w !== null ? '<li>' . e(among_trouble_fill($w['say'], $t)) . ($good ? '' : ' <em>It did not come off.</em>') . '</li>' : '';
    }
    return $out !== '' ? "<div class='kt-path'><h5>What you did</h5><ol>{$out}</ol></div>" : '';
}

/** One trouble by itself. '' when it is not this player's. Six queries at the most. */
function among_trouble_talk(array $me, int $id, string $token): string
{
    global $db;
    $t = among_trouble_get((int)$me['userid'], $id);
    if ($t === null) {
        return '';
    }
    $words = among_trouble_words();
    $k = $words[$t['kind']];
    $say = fn (string $text): string => e(among_trouble_fill($text, $t));
    $r = explode(' ', $t['facts']['rn'])[0];
    $now = time();
    $form = fn (string $do, string $label, string $class = ''): string => play_form("known.php?t={$id}", 'known', "<button" . ($class !== '' ? " class='{$class}'" : '') . ">{$label}</button>", ['part' => 'trouble', 'do' => $do, 't' => $id, 'stage' => $t['stage']], '', $token);
    $over = !in_array($t['state'], ['offered', 'open'], true);
    $head = "<section class='kt-one'>" . among_trouble_stage($t, $over) . "<div class='kt-in'>";
    $paper = "<blockquote class='kt-paper'><p>" . $say($t['state'] === 'offered' ? $k['hook'][$id % count($k['hook'])] : $k['ask']) . '</p><footer>' . e($t['facts']['rn']) . '</footer></blockquote>';
    if ($over) {
        return $head . among_trouble_after($t, $k, $say) . '</div></section>';
    }
    if ($t['ends'] <= $now) {
        return $head . '<h4>You are too late for this one</h4><p>' . $say('{r} has stopped waiting. It will be seen to without you.') . '</p></div></section>';
    }
    $left = "<p class='kt-left'>" . ui_icon('clock', 15) . ' ' . e($r) . ($t['state'] === 'offered' ? ' will ask somebody else in ' : ' is counting on you for another ') . fair_left($t['ends'] - $now) . '</p>';
    $p = among_people([$t['resident'], $t['other'], (int)($t['facts']['x'] ?? 0)]);
    $why = among_trouble_true($t, $p);
    if ($why !== '') {                                                   // it has seen to itself, and pressing this says so in the row
        return $head . '<h4>It has seen to itself</h4><p>' . $say($words['*']['gone'][$why] ?? $words['*']['gone']['settled']) . "</p><div class='acts'>" . $form($t['state'] === 'offered' ? 'no' : 'drop', 'So much the better') . '</div></div></section>';
    }
    if ($t['state'] === 'offered') {
        return $head . '<h4>' . e($r) . ' would like a word</h4>' . $paper . "<div class='acts'>" . $form('hear', 'Hear them out') . $form('no', 'Not my business', 'ghost') . "</div><p class='quiet'>Listening costs nothing, and you can still say no when you have heard it.</p>{$left}</div></section>";
    }
    $begun = $t['way'] !== '';
    $out = $head . '<h4>' . e($k['title']) . '</h4>' . ($begun ? among_trouble_path($t) : $paper) . "<p class='kt-now'>" . $say($k['at'][$t['stage']]['text']) . '</p>';
    if ($t['due'] > $now) {
        $out = $head . '<h4>' . e($k['title']) . '</h4>' . among_trouble_path($t) . "<p class='kt-wait'>" . ui_icon('clock', 22) . '<span><b>Come back in ' . fair_left($t['due'] - $now) . '</b> It wants a little time, and it does not want you standing there. You will be told.</span></p>';
    } elseif ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
        $out .= "<p class='kt-wait'>" . ui_icon((int)$me['jail'] > 0 ? 'bars' : 'cross', 22) . '<span><b>Not from in here.</b> This wants somebody who can walk about, and at present you cannot.</span></p>';
    } else {
        $out .= among_trouble_choices($t, $p, $me, $token);
    }
    return $out . "<div class='kt-foot'>{$left}" . ($begun ? "<details><summary>What " . e($r) . " told you, and how to get out of it</summary>{$paper}<p>" . 'You have begun, so leaving off now counts as letting them down.</p>' . $form('drop', 'Leave them to it', 'ghost') . '</details>' : $form('no', 'Not my business', 'ghost')) . '</div></div></section>';
}

/** How one that is over was. One query. */
function among_trouble_after(array $t, array $k, Closure $say): string
{
    global $db;
    $any = among_trouble_words()['*'];
    $e = $k['ends'][$t['stage']] ?? $any[$t['stage']] ?? null;
    $when = date('j F', $t['ended']);
    if ($t['state'] === 'gone' || $e === null) {
        return $t['state'] === 'refused' ? '<h4>Not your business</h4><p>' . $say("You told {r} so on {$when}. {Rhe} asked somebody else, and there was no harm done.") . '</p>'
            : '<h4>' . (($t['facts']['why'] ?? '') === 'full' ? 'It came to nothing' : 'It saw to itself') . '</h4><p>' . among_trouble_html($any['gone'][$t['facts']['why'] ?? 'left'] ?? $any['gone']['settled'], $t) . '</p>';
    }
    $who = [];
    foreach ($db->all('SELECT `m`.`resident`, `m`.`tone`, `m`.`text`, `m`.`told`, `u`.`username` FROM `v4_among_memory` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`resident` WHERE `m`.`userid` = ? AND `m`.`trouble` = ? ORDER BY `m`.`resident` = ? DESC, `m`.`resident` = ? DESC, `m`.`resident` LIMIT 8', [$t['userid'], $t['id'], $t['resident'], $t['other']]) as $m) {
        $id = (int)$m['resident'];
        $who[] = "<li class='kt-" . ((int)$m['tone'] < 0 ? 'cross' : 'warm') . "'><a href='viewuser.php?u={$id}'>" . art_face_img($id, 40) . '<span>' . e((string)$m['username']) . '</span></a>' . ((int)$m['told'] > 0 && $id !== $t['resident'] && $id !== $t['other'] || (int)$m['told'] > 0 && $id === $t['resident'] ? '<q>' . e((string)$m['text']) . '</q>' : '') . '</li>';
    }
    return '<h4>' . $say($e['t']) . "</h4><p class='kt-end'>" . among_trouble_html($e['x'], $t) . '</p>' . among_trouble_path($t)
        . ($who ? "<div class='kt-who'><h5>Who will not forget it</h5><ul>" . implode('', $who) . '</ul></div>' : '') . "<p class='kt-left'>{$k['title']}, " . e($t['facts']['city']) . ", {$when}</p>";
}

/** All of a player's: who is waiting, and what came of the last few. '' when there has never been any. One query. */
function among_trouble_page(array $me, string $token): string
{
    global $db;
    $now = time();
    $all = array_filter(array_map(among_trouble_open(...), $db->all("(SELECT * FROM `v4_among_trouble` WHERE `userid` = ? AND `state` IN ('offered', 'open') AND `ends` > ? LIMIT 6) UNION ALL (SELECT * FROM `v4_among_trouble` WHERE `userid` = ? AND `ended` > 0 AND `state` IN ('done', 'failed') ORDER BY `ended` DESC LIMIT " . MCC_TROUBLE_PAST . ')', [(int)$me['userid'], $now, (int)$me['userid']])));
    $on = $past = '';
    foreach ($all as $t) {
        $k = among_trouble_words()[$t['kind']];
        $say = fn (string $text): string => e(among_trouble_fill($text, $t));
        if ($t['ended'] > 0) {
            $e = $k['ends'][$t['stage']] ?? among_trouble_words()['*'][$t['stage']] ?? null;
            $past .= $e !== null ? "<li class='kt-{$t['state']}'><a href='known.php?t={$t['id']}'><i>" . ui_icon($k['icon'], 18) . '</i><b>' . $say($e['t']) . '</b><span>' . e($t['facts']['rn']) . ', ' . date('j M', $t['ended']) . '</span></a></li>' : '';
            continue;
        }
        $open = $t['state'] === 'open';
        $far = (int)$me['location'] !== $t['city'] && $t['kind'] !== 'letter' ? ' in ' . e($t['facts']['city']) : '';
        $on .= "<li class='kt-card" . ($open ? ' kt-open' : '') . "'><a href='known.php?t={$t['id']}'>" . art_face_img($t['resident'], 72) . '<span><b>' . e($t['facts']['rn']) . '</b><small>resident' . $far . '</small><q>' . $say($k['hook'][$t['id'] % count($k['hook'])]) . "</q><em class='btn'>" . ($open ? ($t['due'] > $now ? 'Come back in ' . fair_left($t['due'] - $now) : 'You are in the middle of this') : 'Hear them out') . '</em></span></a></li>';
    }
    return $on . $past === '' ? '' : "<section class='kt-all'>" . ($on !== '' ? "<h4>Somebody would like a word</h4><ul class='kt-cards'>{$on}</ul>" : '') . ($past !== '' ? "<h5>What you have been asked into</h5><ul class='kt-past'>{$past}</ul>" : '') . '</section>';
}

/* ---- on other pages ---- */

/** Whether what they remember is what they say today: one day in three, once it has lain for a while. */
function among_trouble_minded(array $r, array $view, array $me): bool
{
    return $view['memory'] !== null && $view['memory']['text'] !== '' && $view['memory']['at'] < time() - MCC_TROUBLE_SAID && (crc32($r['userid'] . '|' . $me['userid'] . '|' . date('Y-m-d')) & 0x7fffffff) % 3 === 0;
}

/** What a resident says when the player looks in: that they would like a word, or what they have not forgotten. HTML. No query. */
function among_trouble_say(array $r, array $view, array $me, string $line): string
{
    if ($view['trouble'] !== null) {
        $w = among_trouble_words()['*'][$view['trouble']['state'] === 'open' ? 'open' : 'say'];
        return e($w[$view['trouble']['id'] % count($w)]);
    }
    return among_trouble_minded($r, $view, $me) ? e($view['memory']['text']) : $line;
}

/** On a resident's profile: the way into their trouble, or what is between the two of them. No query. */
function among_trouble_panel(array $r, array $view, array $me): string
{
    if ($view['trouble'] !== null) {
        return "<p><a class='btn' href='known.php?t={$view['trouble']['id']}'>" . ($view['trouble']['state'] === 'open' ? 'You are in the middle of something' : 'Hear them out') . '</a></p>';
    }
    if ($view['memory'] === null || $view['memory']['text'] === '' || among_trouble_minded($r, $view, $me)) {
        return '';
    }
    $says = $view['memory']['tone'] < 0 ? 'They have not forgiven you' : 'They have not forgotten what you did';
    return "<p>{$says}" . ($view['memory']['at'] > time() - 86400 ? '.' : ': <q>' . e($view['memory']['text']) . '</q>') . '</p>';         // they look back on it, so not on the same day
}

/** On the streets, when nothing is happening: somebody who would like a word, in one part of town a day. One query. */
function among_trouble_street(int $player, int $city, string $at): string
{
    global $db;
    $t = $db->row("SELECT `t`.`id`, `t`.`resident`, `u`.`username` FROM `v4_among_trouble` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`resident` AND `u`.`jail` = 0 AND `u`.`hospital` = 0 AND `u`.`location` = `t`.`city` WHERE `t`.`userid` = ? AND `t`.`state` = 'offered' AND `t`.`ends` > ? AND `t`.`city` = ? ORDER BY `t`.`id` LIMIT 1", [$player, time(), $city]);
    if ($t === null) {
        return '';
    }
    $all = array_keys(MCC_STREETS_DISTRICTS);
    $id = (int)$t['id'];
    $w = among_trouble_words()['*']['street'];
    return $all[($id + intdiv(time(), 86400)) % count($all)] === $at ? "<p class='who-is-here'><a href='viewuser.php?u={$t['resident']}'>" . e((string)$t['username']) . '</a> ' . e($w[$id % count($w)]) . ". <a href='known.php?t={$id}'>Hear them out</a></p>" : '';
}
