<?php
declare(strict_types=1);

/**
 * What somebody sees of the city before they have a name in it: the page under the login form.
 *
 * Everything on it is real and read from the game as it is now. Nothing is made up to look busy: in a new game the wall of
 * names is empty and says so. No links go into the game from here, because every one of them would only lead back to the door.
 */

const MCC_FRONT_BEST = 8;          // names on the wall
const MCC_FRONT_STAFF = 8;
const MCC_FRONT_NEWS = 6;

/** The line under the form: who is about, what the sky is doing, what is on. One query. */
function front_strip(): string
{
    global $db;
    $n = $db->row('SELECT COUNT(*) AS `all`, COALESCE(SUM(`laston` > ?), 0) AS `about`, (SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1) AS `folk` FROM `users` WHERE `user_level` <> 0' . cast_not_sql('`userid`'), [time() - MCC_ONLINE_SECONDS]);
    $w = weather_at(1);
    $on = happening_now();
    $bits = [];
    if ((int)$n['about'] > 0) {
        $bits[] = "<span class='fd-live'><i></i><b>" . number_format((int)$n['about']) . '</b> online now</span>';
    }
    if ((int)$n['all'] > 1) {
        $bits[] = '<span><b>' . number_format((int)$n['all']) . '</b> players</span>';
    }
    if ((int)$n['folk'] > 0) {
        $bits[] = '<span><b>' . number_format((int)$n['folk']) . '</b> residents, played by the computer</span>';
    }
    $bits[] = '<span><b>' . date('H:i') . '</b> in ' . e(city_name(1)) . '</span>';
    $bits[] = '<span><b>' . (int)$w['temp'] . '&deg;</b> ' . e(lcfirst((string)$w['name'])) . '</span>';
    if ($on !== null) {
        $bits[] = "<span class='fd-hot'>" . ui_icon($on['icon'], 18) . '<b>' . e($on['name']) . '</b> until ' . date('H:i', (int)$on['to']) . '</span>';
    }
    return "<div class='fd-strip'>" . implode('', $bits) . '</div>';
}

/** The best players by level, in the order of the hall of fame, once they have made it past the first. Staff are left out if they are left out there, and so is anybody in federal jail. */
function front_best(): array
{
    global $db;
    return $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `g`.`gangNAME` FROM `users` AS `u` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
        WHERE `u`.`user_level` <> 0 AND `u`.`level` > 1 AND `u`.`fedjail` = 0' . staff_off_boards('u') . ' ORDER BY `u`.`level` DESC, `u`.`userid` LIMIT ' . MCC_FRONT_BEST);
}

/** The staff as the staff page would show them: nobody who is hiding, and nobody at all if that page is off. */
function front_staff(): array
{
    if (!staff_opt('staff_page')) {
        return [];
    }
    $quiet = staff_opt('staff_hide_ok');
    $people = array_filter(staff_people(), fn (array $p): bool => $p['staff'] && !($quiet && $p['hidden'] && !$p['duty']));
    uasort($people, fn (array $a, array $b): int => [$b['duty'], $b['seniority'], $a['id']] <=> [$a['duty'], $a['seniority'], $b['id']]);
    return array_slice($people, 0, MCC_FRONT_STAFF, true);
}

/** What is on now or next, as the crisis, the happening and the contests have it: [[icon, small line, name, text], ...] */
function front_on(): array
{
    $out = [];
    if (($c = crisis_on()) !== null) {
        $out[] = ['bolt', 'The whole city is in it', $c['book']['name'], (string)crisis_phase($c['what'], $c['phase'], $c['branch'])[1]];
    }
    if (($h = happening_now()) !== null) {
        $out[] = [$h['icon'], 'On until ' . date('H:i', (int)$h['to']), $h['name'], $h['text']];
    } elseif (($h = happening_next()) !== null) {
        $h += MCC_HAPPENINGS[$h['key']];
        $out[] = [$h['icon'], 'Next, ' . (date('Ymd', (int)$h['from']) === date('Ymd') ? 'today' : 'tomorrow') . ' at ' . date('H:i', (int)$h['from']), $h['name'], $h['text']];
    }
    foreach (contest_list('open', 2) as $t) {
        if ((int)$t['starts'] <= time()) {
            $first = $t['prizes'] ? contest_prize(reset($t['prizes'])) : '';
            $out[] = ['trophy', 'Contest, ends ' . date('j F', (int)$t['ends']), typed_back($t['name']), $first !== '' ? "First prize: {$first}." : ''];
        }
    }
    return array_slice($out, 0, 3);
}

/** Four things to do here, each drawn by the part of the game it belongs to. */
function front_things(): string
{
    $rig = ['id' => 3, 'kind' => 'rig', 'name' => 'Big Annie', 'size' => 4, 'wa' => 3, 'wb' => 3, 'state' => 'open', 'pull' => 400, 'wash' => 0, 'st' => firm_state_new('rig', 4)];
    $car = ['model' => 'calloway', 'paint' => 'oxblood', 'cond' => 100, 'trim' => 'stripe'];
    $all = [
        ['rig', firm_scene($rig, 'storm', 'dusk'), 'Build an oil rig', 'Start with a newsstand on a corner. Hire other players, and work up to an airline, a casino or a rig out at sea.'],
        ['score', score_blueprint('ashmoor'), 'Plan the big score', 'Learn the plans, pick a crew and time the guards. Then find out how good the plan was.'],
        ['port', port_harbour_svg(1, [['ship' => 1], ['ship' => 3], ['ship' => 5]]), 'Run goods by night', 'Buy cheap in one city, land it in another before the tide turns, and keep the money on your own island.'],
        ['car', motors_wall_svg(11, '', 'night') . motors_car_svg($car), 'Race for the keys', 'Steal it, tune it, and put it on the line against somebody who thinks theirs is faster.'],
    ];
    $o = '';
    foreach ($all as [$k, $art, $name, $text]) {
        $o .= "<li class='fd-{$k}'><div class='fd-art' aria-hidden='true'>{$art}</div><h3>{$name}</h3><p>{$text}</p></li>";
    }
    return "<ul class='fd-things'>{$o}</ul>";
}

/** Everything under the first screen of the login page. */
function front_board(): string
{
    $best = front_best();
    people_prime(array_map('intval', array_column($best, 'userid')));
    $o = "<div class='fd'><section class='fd-best' aria-labelledby='fd-best'><h2 id='fd-best'>They run this city</h2>";
    if ($best) {
        $o .= "<ol class='fd-podium'>";
        foreach ($best as $i => $r) {
            if ($i === 3) {
                $o .= "</ol><ol class='fd-rest' start='4'>";
            }
            $id = (int)$r['userid'];
            $o .= "<li class='p" . ($i + 1) . "'>" . art_face_img($id, $i === 0 ? 176 : ($i < 3 ? 132 : 52)) . "<span class='fd-n'>" . ($i + 1) . "</span><div><b class='fd-name'>" . people_name($id, $r['username']) . '</b><small>Level ' . number_format((int)$r['level'])
                . ', ' . e(lcfirst(profile_rank((int)$r['level']))) . ($r['gangNAME'] !== null ? "<br />" . gang_show($r['gangNAME']) : '') . '</small></div></li>';
        }
        $o .= '</ol>' . (count($best) < 4 ? "<p class='fd-room'>There is plenty of room on this wall. <a href='register.php'>Put your name on it</a>.</p>" : '');
    } else {
        $o .= "<p class='fd-room'>Nobody has made their name yet. <a href='register.php'>The top of the wall is free</a>.</p>";
    }
    $o .= "</section><div class='fd-two'><section aria-labelledby='fd-on'><h2 id='fd-on'>Tonight in the city</h2>";
    foreach (front_on() as [$icon, $when, $name, $text]) {
        $o .= "<article class='fd-on'>" . ui_icon($icon, 30) . "<div><small>" . e($when) . '</small><h3>' . e($name) . '</h3><p>' . e($text) . '</p></div></article>';
    }
    $news = '';
    foreach (wire_mixed(MCC_FRONT_NEWS, 1) as $w) {
        $who = (int)$w['userid'] > 0 && $w['username'] !== null ? '<b>' . e($w['username']) . '</b> ' : '';
        $news .= '<li>' . ui_icon(MCC_WIRE_KINDS[$w['kind']] ?? 'news', 18) . "<span>{$who}" . e($w['text']) . '</span><small>' . notify_ago((int)$w['at']) . '</small></li>';
    }
    $o .= ($news !== '' ? "<ul class='fd-news'>{$news}</ul>" : "<p class='fd-room'>No news yet. Somebody has to make some.</p>") . '</section>';
    $staff = front_staff();
    if ($staff) {
        $o .= "<section aria-labelledby='fd-staff'><h2 id='fd-staff'>Who keeps the peace</h2><ul class='fd-staff'>";
        foreach ($staff as $id => $p) {
            $o .= "<li style='--rk:{$p['colour']}'>" . art_face_img((int)$id, 72) . "<div><b class='sn fx-{$p['effect']}' style='--sc:{$p['colour']};--sd:{$p['colour2']}'>" . e($p['username']) . '</b><small>' . e($p['name']) . ($p['duty'] ? "<span class='fd-duty'>On duty</span>" : '') . '</small>'
                . ($p['motto'] !== '' ? '<p>&ldquo;' . text_show($p['motto']) . '&rdquo;</p>' : '') . '</div></li>';
        }
        $o .= '</ul></section>';
    }
    return $o . "</div><section class='fd-do' aria-labelledby='fd-do'><h2 id='fd-do'>What will you do here?</h2>" . front_things() . "<p class='fd-go'><a class='auth-cta' href='register.php'>Create a free account</a></p></section></div>";
}
