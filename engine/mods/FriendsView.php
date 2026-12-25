<?php
declare(strict_types=1);

/**
 * LMCodes: the friends page. Who has asked, who is in the bar now and what there is to do with them, and the album.
 * The rules are in engine/mods/Friends.php.
 */

/** The card for what came of asking somebody. $name is safe HTML. */
function friend_ask_said(string|array $got, string $name): string
{
    return match (true) {
        is_array($got) => play_outcome('info', 'Not asked', e($got['why'])),
        $got === 'friends' => play_outcome('win', 'You are friends', "{$name} had asked you too. That is a yes from both."),
        default => play_outcome('info', 'Asked', "{$name} can say yes or no. If it is yes, you will hear."),
    };
}

function friends_page(array $ir): void
{
    $me = (int)$ir['userid'];
    $member = (int)$ir['donatordays'] > 0;
    $said = $_SERVER['REQUEST_METHOD'] === 'POST' ? friends_post($ir) : '';
    $token = request_csrf_code('friends');
    $form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form('friendslist.php', 'friends', $inner, ['do' => $do] + $more, $class, $token);
    $rows = friend_rows($me);
    $waiting = friend_waiting($me);
    $asked = friend_asked($me);
    $prefs = friend_prefs($me);
    $maybe = count($rows) < 6 ? friend_maybe($ir) : [];
    people_prime(array_column([...$rows, ...$waiting, ...$asked, ...$maybe], 'userid'));
    echo '<h3>Friends</h3>' . people_tabs('friendslist.php') . "<p class='lede'>People you would cross the street to meet.</p>{$said}";

    if ($waiting) {
        echo "<section class='fr-asks'><h4>" . (count($waiting) === 1 ? 'Somebody wants a word' : 'These people want a word') . '</h4><ul>';
        foreach ($waiting as $w) {
            $id = (int)$w['userid'];
            echo "<li><a href='viewuser.php?u={$id}' tabindex='-1' aria-hidden='true'>" . art_face_img($id, 64) . "</a><div><b><a href='viewuser.php?u={$id}'>" . plate_name($id, (string)$w['username']) . "</a></b><small>Level {$w['level']}" . ($w['gangNAME'] !== null ? ', ' . gang_show($w['gangNAME']) : '') . '. Asked ' . talk_when((int)$w['at']) . '.</small></div>'
                . $form('yes', '<button>Yes</button>', ['who' => $id]) . $form('no', "<button class='ghost'>No</button>", ['who' => $id]) . '</li>';
        }
        echo '</ul><p>If it is no, they are not told.</p></section>';
    }

    // the bar: whoever is about, and what there is to do with them
    $on = array_values(array_filter($rows, fn (array $r): bool => $r['on']));
    echo friends_bar($ir, $on, $rows, $on ? friend_doings($ir, $on) : null, $form);

    $rest = array_values(array_filter($rows, fn (array $r): bool => !$r['on']));
    $room = friend_room($ir);
    if ($rows) {
        echo "<section><header class='fr-head'><h4>The album</h4><p>" . count($rows) . " of {$room} places taken." . ($member ? '' : ' Members have room for ' . MCC_LIST_MAX . ", a line on the back of each picture, and mounts in other colours: <a href='store.php#members'>the club</a>.") . '</p></header>';
        echo "<ul class='fr-album'>";
        foreach ([...$on, ...$rest] as $r) {
            echo friends_picture($r, $member, $form);
        }
        echo '</ul></section>';
    }
    if ($asked) {
        echo "<section class='fr-sent'><h4>You have asked</h4><ul>";
        foreach ($asked as $a) {
            $id = (int)$a['userid'];
            echo "<li><a href='viewuser.php?u={$id}'>" . plate_name($id, (string)$a['username']) . '</a><small>' . talk_when((int)$a['at']) . '</small>' . $form('back', "<button class='off'>Take it back</button>", ['who' => $id]) . '</li>';
        }
        echo "</ul><p class='quiet'>An ask waits " . MCC_FRIEND_ASK_DAYS . ' days. If it is yes, you will hear.</p></section>';
    }
    if ($maybe) {
        echo "<section class='fr-maybe'><h4>You know these people</h4><ul>";
        foreach ($maybe as $m) {
            $id = (int)$m['userid'];
            echo '<li>' . art_face_img($id, 44) . "<div><b><a href='viewuser.php?u={$id}'>" . plate_name($id, (string)$m['username']) . "</a></b><small>Level {$m['level']}. " . ((int)$ir['gang'] > 0 && (int)$m['gang'] === (int)$ir['gang'] ? 'In your gang' : 'Was in a crew with you') . '</small></div>' . $form('add', "<button class='ghost'>Ask</button>", ['who' => $id]) . '</li>';
        }
        echo '</ul></section>';
    }
    $prefill = in_int('ID', 0, $_GET);
    echo "<div class='fr-foot'><section class='add'><h4>Ask somebody</h4>" . $form('add', "<div class='wide'><label for='who'>Name or number</label><input type='text' id='who' name='who' required maxlength='32' autocomplete='off' value='" . ($prefill > 0 ? $prefill : '') . "' /></div><button>Ask</button>")
        . "<p class='quiet'>" . ($prefs['left'] === MCC_FRIEND_ASKS_DAY ? 'Up to ' . MCC_FRIEND_ASKS_DAY . ' asks a day.' : ($prefs['left'] === 0 ? 'No more asks today.' : "{$prefs['left']} more today.")) . " <a href='search.php'>Look somebody up</a>, or <a href='invite.php'>bring somebody new</a>.</p></section>"
        . "<section class='fr-prefs'><h4>What others may do</h4>" . $form('prefs', "<label><input type='checkbox' name='asks' value='1'" . ($prefs['asks'] ? ' checked' : '') . " /><span>Anybody may ask to be my friend<small>With this off, nobody can. Your album stays as it is.</small></span></label>
            <label><input type='checkbox' name='about' value='1'" . ($prefs['about'] ? ' checked' : '') . " /><span>Friends see on this page when I am about<small>Users Online and your profile say it to everybody, whatever you choose here.</small></span></label><button class='ghost'>Keep that</button>") . '</section></div>';
}

/** Whatever form was sent. The card that says what came of it. */
function friends_post(array $ir): string
{
    $me = (int)$ir['userid'];
    $do = in_choice('do', ['add', 'yes', 'no', 'back', 'remove', 'dress', 'call', 'prefs'], '', $_POST);
    if (!verify_csrf_code('friends', in_str('verf', 64, '', $_POST)) || $do === '') {
        return play_expired();
    }
    $who = $do === 'add' ? bounty_target(in_str('who', 32, '', $_POST)) : in_int('who', 0, $_POST);
    $name = $who > 0 ? e(fight_name($who)) : '';
    $did = fn (?string $why, string $title, string $words): string => play_outcome('info', $why === null ? $title : 'Not done', $why === null ? $words : e($why));
    switch ($do) {
        case 'add':
            return friend_ask_said(friend_ask($me, $who), $name);
        case 'yes':
            return $did(friend_answer($me, $who, true), 'You are friends', "<b>{$name}</b> is in your album, and you are in theirs.");
        case 'no':
            return $did(friend_answer($me, $who, false), 'No, then', "{$name} is not told.");
        case 'back':
            return $did(friend_take_back($me, $who) ? null : 'You had not asked.', 'Taken back', "You are not asking {$name} any more.");
        case 'remove':
            return $did(friend_remove($me, in_int('entry', 0, $_POST)) ? null : 'That picture is not in your album.', 'Out of the album', '<b>Removed.</b> Nobody is told.');
        case 'dress':
            return $did(friend_dress($ir, in_int('entry', 0, $_POST), in_str('comment', 1000, '', $_POST), in_int('tint', 0, $_POST)) ? null : ((int)$ir['donatordays'] > 0 ? 'That picture is not in your album.' : 'Notes and mounts are for members.'), 'Kept', 'Only you see it.');
        case 'call':
            return $did(friend_call($me, $who), 'Called', "{$name} knows that there is a place for them.");
    }
    friend_prefs_save($me, isset($_POST['asks']), isset($_POST['about']));
    return play_outcome('info', 'Kept', (isset($_POST['asks']) ? 'People may ask.' : 'Nobody can ask you now.') . (isset($_POST['about']) ? ' Friends see when you are about.' : ' This page does not say when you are about.'));
}

/** One lamp over the bar, lit or not. */
function friends_lamp(bool $lit): string
{
    return "<svg class='fr-lamp' viewBox='0 0 200 128' aria-hidden='true'>" . ($lit ? "<path d='M78 44h44l46 84H32z' fill='#F2CF6B' opacity='.15'/><path d='M84 44h32l28 84H56z' fill='#F2CF6B' opacity='.13'/>" : '')
        . "<path d='M100 0v20' stroke='#5C5140' stroke-width='3'/><path d='M92 18h16l4 8H88z' fill='#5C5140'/><path d='M88 26h24q14 6 16 18H72q2-12 16-18z' fill='" . ($lit ? '#1F4A3E' : '#26302C') . "'/><path d='M72 44h56v4H72z' fill='" . ($lit ? '#F7E3A6' : '#1A201E') . "'/></svg>";
}

/** The friends who are about, each under a lamp at the bar, and what the two could do now. $all: the whole album; $do from friend_doings(). */
function friends_bar(array $ir, array $on, array $all, ?array $do, callable $form): string
{
    $out = "<section class='fr-bar" . ($on ? '' : ' shut') . "'><header><h4>" . ($on ? 'About now' : 'Nobody in') . '</h4><p>' . ($on ? (count($on) === 1 ? 'One friend' : count($on) . ' friends') . ' in the last ' . intdiv(MCC_ONLINE_SECONDS, 60) . ' minutes' : ($all ? 'None of them has been about in the last ' . intdiv(MCC_ONLINE_SECONDS, 60) . ' minutes.' : 'A stool each, and nobody on them. Ask somebody below, or from their profile.')) . '</p></header><ul>';
    if (!$on) {
        return $out . str_repeat("<li class='none' aria-hidden='true'>" . friends_lamp(false) . "<i class='fr-stool'></i></li>", 3) . '</ul></section>';
    }
    $more = count($on) - MCC_FRIENDS_BAR;
    usort($on, fn (array $a, array $b): int => $b['agreed'] <=> $a['agreed']);       // by name otherwise, as they came
    foreach (array_slice($on, 0, MCC_FRIENDS_BAR) as $r) {
        $id = $r['userid'];
        $acts = [];
        if (isset($do['part'][$id])) {
            $acts[] = "<a class='btn' href='con.php?part={$do['part'][$id]}'>Hear about their con</a>";
        }
        if (($do['rooms'][$id] ?? '') === 'now') {
            $acts[] = "<a class='btn' href='loft.php?u={$id}'>They have people round</a>";
        }
        if ($r['jail'] > 0 && (int)$ir['jail'] === 0) {
            $acts[] = "<a class='btn' href='jail.php'>Get them out of jail</a>";
        }
        $free = $r['jail'] === 0 && $r['hospital'] === 0;          // to come along to something
        if (isset($do['crew'][$id])) {
            $acts[] = "<a class='btn' href='heist.php'>Join their crew: " . e($do['crew'][$id]) . '</a>';
        } elseif ($r['agreed'] && $free && $do['mine'] !== null) {
            // a crew that is not open to them is no use to them
            $open = $do['mine']['share'] === 'city' || $do['mine']['share'] === 'gang' && (int)$do['mine']['gang'] === $r['gang'];
            if ($open) {
                $acts[] = $form('call', '<button>Call them to your crew</button>', ['who' => $id]);
            } elseif ((int)$do['mine']['leader'] === (int)$ir['userid']) {
                $acts[] = "<a class='btn ghost' href='heist.php'>Open your crew to them</a>";
            }
        } elseif ($r['agreed'] && $free && (int)$ir['jail'] === 0) {
            $acts[] = "<a class='btn ghost' href='heist.php'>Get a crew together</a>";
        }
        if ($do['con'] && $r['agreed'] && $r['level'] >= MCC_CON_LEVEL) {
            $acts[] = "<a class='btn ghost' href='con.php'>Ask them into your con</a>";
        }
        if (($do['rooms'][$id] ?? '') === 'up') {
            $acts[] = "<a class='btn ghost' href='loft.php?u={$id}'>Go up to their rooms</a>";
        }
        $acts[] = "<a class='btn ghost' href='mailbox.php?action=compose&amp;ID={$id}'>Write</a>";
        $where = $r['hospital'] > 0 ? 'In hospital' : ($r['jail'] > 0 ? 'In jail' : ($r['place'] === '' ? 'Nobody will say where' : text_show($r['place'])));
        $out .= '<li>' . friends_lamp(true) . "<a class='fr-face' href='viewuser.php?u={$id}' tabindex='-1' aria-hidden='true'>" . art_face_img($id, 120) . "</a><div class='fr-who'><b><a href='viewuser.php?u={$id}'>" . plate_name($id, (string)$r['username']) . "</a></b><small>Level {$r['level']}. {$where}</small></div><div class='fr-do'>" . implode('', $acts) . '</div></li>';
    }
    return $out . '</ul>' . ($more > 0 ? "<p class='fr-more'>And {$more} more, with a light on their picture in the album.</p>" : '') . '</section>';
}

/** One picture in the album. */
function friends_picture(array $r, bool $member, callable $form): string
{
    $id = $r['userid'];
    $note = (string)$r['comment'];
    $tint = isset(MCC_FRIEND_TINTS[$r['tint']]) ? $r['tint'] : 0;
    $seen = match (true) {
        $r['user_level'] === 0 => 'Computer-run',
        $r['quiet'] => 'Keeps their hours to themselves',
        $r['on'] => "<span class='st st-on'>About now</span>",
        default => seek_last($r['laston']),
    };
    $out = "<li class='t{$tint}'><a class='pic' href='viewuser.php?u={$id}' tabindex='-1' aria-hidden='true'>" . art_face_img($id, 120) . "</a><div class='who'><b><a href='viewuser.php?u={$id}'>" . plate_name($id, (string)$r['username']) . "</a></b><small>Level {$r['level']}. {$seen}</small><small>"
        . ($r['agreed'] ? 'Friends since ' . date('j M Y', $r['since']) : 'An old entry of yours') . '</small></div>';
    if ($member) {
        $colours = '';
        foreach (MCC_FRIEND_TINTS as $i => $c) {
            $colours .= "<label class='t{$i}'><input type='radio' name='tint' value='{$i}'" . ($i === $tint ? ' checked' : '') . " /><span>{$c}</span></label>";
        }
        $out .= "<details class='note'><summary>" . ($note === '' ? "<span class='none'>Write on the back</span>" : e($note)) . '</summary>' . $form('dress', "<label>On the back<input type='text' name='comment' maxlength='255' value='" . e($note) . "' /></label><fieldset><legend>Mount</legend>{$colours}</fieldset><button>Keep</button>", ['entry' => $r['entry']]) . '</details>';
    } elseif ($note !== '') {
        $out .= "<p class='note'>" . e($note) . '</p>';
    }
    return $out . "<div class='acts'>" . ($r['user_level'] === 0 ? '' : "<a href='mailbox.php?action=compose&amp;ID={$id}'>Write</a>") . ($r['agreed'] || $r['user_level'] === 0 ? '' : $form('add', "<button class='off'>Ask</button>", ['who' => $id])) . $form('remove', "<button class='off'>Remove</button>", ['entry' => $r['entry']]) . '</div></li>';
}
