<?php
declare(strict_types=1);
/**
 * LMCodes: the photo booth and your album; and the Society Page (booth.php?at=society). The rules are in engine/mods/Booth.php.
 */
$macropage = 'booth.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$at = in_choice('at', ['booth', 'society'], 'booth', $_GET);
$said = '';
$no = fn (?string $why): string => play_outcome('info', 'Nothing done', (string)$why);
if (isset($_POST['do'])) {
    $do = in_choice('do', ['open', 'in', 'out', 'take', 'leave', 'hang', 'down', 'burn', 'send', 'nod'], '', $_POST);
    $photo = in_int('photo', 0, $_POST);
    if (!verify_csrf_code('booth', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'open') {
        $names = explode(',', in_str('names', 400, '', $_POST));
        if (isset($_POST['spouse']) && ($s = marriage_spouse($id)) !== null) {
            $names[] = $s['username'];
        }
        $r = booth_open($id, in_str('place', 10, '', $_POST), in_str('print', 6, '', $_POST), in_str('caption', 300, '', $_POST), $names, is_array($_POST['crew'] ?? null) ? array_filter($_POST['crew'], 'is_scalar') : []);
        $said = $r['why'] !== '' ? $no($r['why']) : play_outcome('win', 'The booth is yours', $r['asked'] ? 'Asked: ' . e(implode(', ', $r['asked'])) . '. Take it when they are in, or without them.' : 'Chin up, and press the button.', ['money' => -$r['price']]);
    } elseif ($do === 'in' || $do === 'out') {
        $why = booth_answer($id, $photo, $do === 'in');
        $said = $why === null ? play_outcome($do === 'in' ? 'win' : 'info', $do === 'in' ? 'You are in' : 'You stayed out', $do === 'in' ? 'It is taken when they press the button, with whatever you have on by then.' : 'Nobody will mention it.') : $no($why);
    } elseif ($do === 'take') {
        $r = booth_take($id, $photo);
        $said = $r['why'] !== '' ? $no($r['why']) : play_outcome('jackpot', 'Flash', $r['people'] === 1 ? 'You blinked. It suits you.' : 'Nobody blinked, or everybody did. A print each.') . "<div class='fresh-print'>" . booth_print($r['id'], (string)$db->value('SELECT `caption` FROM `v4_photos` WHERE `id` = ?', [$r['id']], ''), time(), $r['people']) . '</div>';
    } elseif ($do === 'leave') {
        $why = booth_leave($id, $photo);
        $said = $why === null ? play_outcome('info', 'You let the booth go', 'It keeps the money. They always do.') : $no($why);
    } elseif ($do === 'hang' || $do === 'down') {
        $why = booth_hang($id, $photo, $do === 'hang');
        $said = $why === null ? play_outcome('info', $do === 'hang' ? 'On the wall' : 'Off the wall', $do === 'hang' ? "Anybody who visits <a href='home.php'>your place</a> will see it." : 'There is a paler square where it was.') : $no($why);
    } elseif ($do === 'burn') {
        $why = booth_burn($id, $photo);
        $said = $why === null ? play_outcome('info', 'Burned', 'It curls up from the corners. Everybody else still has theirs.') : $no($why);
    } elseif ($do === 'send') {
        $r = society_send($id);
        $said = $r['why'] !== '' ? $no($r['why']) : play_outcome($r['printed'] ? 'jackpot' : 'info', $r['printed'] ? 'Printed' : 'Not this week', "The editor gave it {$r['score']} of 5. " . ($r['pin'] ? 'There is a pin in the post for you.' : ($r['printed'] ? 'Page six, above the shipping news.' : 'There is another subject on Monday.')));
    } elseif ($do === 'nod') {
        $why = society_nod($id, in_int('for', 0, $_POST));
        $said = $why === null ? play_outcome('info', 'A nod', 'From across the breakfast table.') : $no($why);
    }
    player_refresh();
}
$token = request_csrf_code('booth');
$form = fn (string $do, string $inner, array $hidden = [], string $class = ''): string => play_form('booth.php' . ($at === 'booth' ? '' : "?at={$at}"), 'booth', $inner, ['do' => $do] + $hidden, $class, $token);

echo '<h3>' . ($at === 'society' ? 'The Society Page' : 'Photo booth') . "</h3><nav class='look-tabs' aria-label='Rooms'>";
foreach (['looks.php?at=face' => ['face', 'The studio'], 'looks.php?at=clothes' => ['clothes', 'Wardrobe'], 'looks.php?at=tailor' => ['tailor', 'The tailor'], 'booth.php' => ['booth', 'Photo booth'], 'booth.php?at=society' => ['society', 'Society Page']] as $to => [$key, $label]) {
    echo "<a href='{$to}'" . ($key === $at ? " class='on' aria-current='page'" : '') . ">{$label}</a>";
}
echo "</nav>{$said}";

if ($at === 'society') {
    $week = society_week();
    $subject = society_subject($week);
    [$title, $words, $rules] = MCC_SOCIETY[$subject];
    $mine = $db->row('SELECT `score`, `nods` FROM `v4_society` WHERE `week` = ? AND `userid` = ?', [$week, $id]);
    $wear = look_of($id)['wear'];
    $has = society_judge($wear, $subject);
    $monday = (int)strtotime('next monday');
    echo "<section class='subject'><div><small>This week, until " . date('l j F', $monday) . "</small><h4>{$title}</h4><p>{$words}</p><ul class='wants'>";
    foreach ($rules as $i => $r) {
        echo "<li class='" . ($has[$i] ? 'yes' : 'not') . "'>" . ($has[$i] ? ui_icon('check', 18) : "<i aria-hidden='true'></i>") . "<span>{$r[0]}</span><small>" . ($has[$i] ? 'you have it on' : 'not on you') . '</small></li>';
    }
    echo '</ul>' . ($mine !== null ? "<p>Your picture went in and got {$mine['score']} of 5" . ((int)$mine['score'] >= MCC_SOCIETY_PRINTED ? ', and ' . (int)$mine['nods'] . ' ' . ((int)$mine['nods'] === 1 ? 'nod' : 'nods') . ' so far' : '') . '.</p>'
        : (look_made($id) ? $form('send', '<button>Send your picture in</button>') . "<p class='quiet'>Once a week, as you are dressed now. " . MCC_SOCIETY_PRINTED . " of 5 gets it printed.</p>" : "<p><a href='looks.php?at=face'>Make a face first</a>.</p>"))
        . "</div>" . look_figure($id, (string)$ir['username'], 220) . '</section>';
    $page = society_page($week);
    $old = false;
    if (!$page) {
        $page = society_page(society_week(1), 6);
        $old = true;
    }
    if ($page) {
        $w = $old ? society_week(1) : $week;
        $nodded = $old || $db->value('SELECT 1 FROM `v4_society_nods` WHERE `week` = ? AND `userid` = ?', [$week, $id]) !== null;
        echo "<section class='printed'><h4>" . ($old ? 'Last week: ' . MCC_SOCIETY[society_subject($w)][0] : 'Printed so far') . '</h4><ul>';
        foreach ($page as $p) {
            $look = person_clean((array)json_decode((string)$p['look'], true));
            echo "<li><img src='art.php?k=try&amp;f=1&amp;c=" . person_encode($look) . '&amp;pose=' . e($p['pose']) . '&amp;place=' . e($p['place']) . '&amp;v=' . MCC_PERSON_ART . "' width='200' height='320' alt='' loading='lazy' /><a href='viewuser.php?u={$p['userid']}'>" . e($p['username']) . "</a><small>{$p['score']} of 5, " . (int)$p['nods'] . ' ' . ((int)$p['nods'] === 1 ? 'nod' : 'nods') . '</small>'
                . (!$nodded && (int)$p['userid'] !== $id ? $form('nod', "<button class='ghost'>Nod</button>", ['for' => (int)$p['userid']]) : '') . '</li>';
        }
        echo '</ul></section>';
    } else {
        echo "<p class='quiet'>Nobody has been printed yet this week. The editor is looking at the space.</p>";
    }
    $h->endpage();
    exit;
}

foreach (booth_asked($id) as $a) {
    echo "<section class='asked'>" . art_face_img((int)$a['maker'], 56) . "<p><a href='viewuser.php?u={$a['maker']}'>" . e($a['username']) . '</a> wants you in a picture. The backdrop is ' . lcfirst(MCC_PLACES[$a['place']] ?? 'a wall') . ".</p><div class='pair'>" . $form('in', '<button>Step in</button>', ['photo' => (int)$a['id']]) . $form('out', "<button class='ghost'>No thanks</button>", ['photo' => (int)$a['id']]) . '</div></section>';
}
$open = booth_open_one($id);
if ($open !== null) {
    $who = $db->all('SELECT `p`.`userid`, `p`.`state`, `u`.`username` FROM `v4_photo_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`photo` = ? ORDER BY `p`.`state` DESC, `p`.`at`', [$open['id']]);
    echo "<section class='waiting'><h4>In the booth</h4><p>" . (MCC_PLACES[$open['place']] ?? '') . ', ' . strtolower(MCC_BOOTH_PRINTS[$open['print']] ?? '') . ($open['caption'] !== '' ? ', &ldquo;' . e($open['caption']) . '&rdquo;' : '') . '. Held for you until ' . date('H:i', (int)$open['at'] + MCC_BOOTH_WAIT) . ' tomorrow.</p><ul>';
    foreach ($who as $w) {
        echo '<li>' . art_face_img((int)$w['userid'], 56) . '<span><b>' . e($w['username']) . '</b><small>' . ($w['state'] === 'in' ? 'Ready' : 'Asked, no answer yet') . '</small></span></li>';
    }
    foreach ((array)json_decode((string)$open['along'], true) as $face) {
        echo '<li>' . art_face_img((int)$face, 56) . '<span><b>One of yours</b><small>Ready</small></span></li>';
    }
    echo "</ul><div class='pair'>" . $form('take', '<button>Take the picture</button>', ['photo' => (int)$open['id']]) . $form('leave', "<button class='ghost'>Let the booth go</button>", ['photo' => (int)$open['id']]) . '</div></section>';
} else {
    $spouse = marriage_spouse($id);
    $crew = array_slice(outfit_members($id), 0, 5);
    $o = "<h4>Take a new one</h4><fieldset><legend>Behind you</legend><div class='places'>";
    foreach (MCC_PLACES as $k => $name) {
        $o .= "<label><input type='radio' name='place' value='{$k}'" . ($k === 'bar' ? ' checked' : '') . " /><img src='art.php?k=try&amp;f=1&amp;c=" . person_encode(look_of($id)) . "&amp;pose=easy&amp;place={$k}&amp;v=" . MCC_PERSON_ART . "' width='96' height='154' alt='' loading='lazy' /><span>{$name}</span></label>";
    }
    $o .= "</div></fieldset><div class='fields'><p><label for='b-names'>Friends to ask in</label><input type='text' id='b-names' name='names' maxlength='400' autocomplete='off' placeholder='Names, with commas between' /></p><p><label for='b-print'>Print</label><select id='b-print' name='print'>";
    foreach (MCC_BOOTH_PRINTS as $k => $name) {
        $o .= "<option value='{$k}'>{$name}</option>";
    }
    $o .= "</select></p><p><label for='b-cap'>Written under it</label><input type='text' id='b-cap' name='caption' maxlength='60' autocomplete='off' /></p></div>";
    if ($spouse !== null || $crew) {
        $o .= "<fieldset><legend>And</legend><div class='along'>" . ($spouse !== null ? "<label><input type='checkbox' name='spouse' value='1' />" . art_face_img((int)$spouse['spouse'], 40) . '<span>' . e($spouse['username']) . '</span></label>' : '');
        foreach ($crew as $m) {
            $o .= "<label><input type='checkbox' name='crew[]' value='{$m['id']}' />" . art_face_img((int)$m['face'], 40) . '<span>' . e((string)$m['name']) . '</span></label>';
        }
        $o .= '</div></fieldset>';
    }
    echo $form('open', $o . "<div class='go'><button>Hold the booth, " . money_formatter(booth_price((int)$ir['level'])) . "</button><p class='quiet'>Friends step in themselves, any time in the next day. Everybody in it gets a print.</p></div>", [], 'new-photo');
}
$album = booth_album($id);
echo "<section class='album'><h4>Your album</h4>";
if (!$album) {
    echo '<p>Empty. Somewhere there is a picture of you as a child, and somebody else has it.</p>';
}
echo "<div class='prints'>";
foreach ($album as $f) {
    $up = (int)$f['hung'] > 0;
    echo "<div class='one'>" . booth_print((int)$f['id'], (string)$f['caption'], (int)$f['taken'], (int)$f['who']) . "<div class='pair'>" . $form($up ? 'down' : 'hang', "<button class='ghost'>" . ($up ? 'Take it down' : 'Hang it at home') . '</button>', ['photo' => (int)$f['id']]) . "<details class='burn' id='burn-{$f['id']}'><summary>Burn it</summary>" . $form('burn', "<button class='ghost'>Yes, burn your print</button>", ['photo' => (int)$f['id']]) . '</details></div></div>';
}
echo '</div></section>';
$h->endpage();
