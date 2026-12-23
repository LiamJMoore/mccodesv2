<?php
declare(strict_types=1);
/**
 * LMCodes: the projection room. Make a film of something you did, send the link, take it down again; and decide how you are
 * shown in other people's. The rules are in engine/mods/Replay.php; the films themselves are shown by replay.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');

$userid = (int)$userid;
$staff = is_staff() && staff_can('manage_player_reports');
$said = '';
$show = in_int('see', 0, $_GET);
$code = in_str('k', 24, '', $_GET);
$kind = in_choice('make', array_keys($GLOBALS['mcc_replay_kinds']), '', $_GET);
$ref = in_int('ref', 0, $_GET);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['make', 'down', 'list', 'face', 'report'], '', $_POST);
    $id = in_int('film', 0, $_POST);
    $film = $id > 0 ? $db->row("SELECT * FROM `v4_replays` WHERE `id` = ? AND `down` = ''", [$id]) : null;
    if (!link_token_ok() || $do === '') {
        $said = play_expired();
    } elseif ($do === 'make') {
        $r = replay_make($userid, in_choice('kind', array_keys($GLOBALS['mcc_replay_kinds']), '', $_POST), in_int('ref', 0, $_POST), in_int('title', 0, $_POST), in_int('named', 0, $_POST) === 1);
        if (is_string($r)) {
            $said = play_outcome('lose', 'No film', $r);
        } else {
            $show = (int)$r['id'];
            $kind = '';
            $said = play_outcome('win', 'It is up', 'Send the link to anybody. They need no account to watch it.');
        }
    } elseif ($do === 'face') {
        $how = in_choice('shown', ['stand', 'name', 'none'], 'stand', $_POST);
        replay_face_set($userid, $how);
        $said = play_outcome('info', 'Noted', ['stand' => 'Other people\'s films show a stand-in where you were, and the Picture House calls you a stranger.', 'name' => 'Other people\'s films may show your name and your face.', 'none' => 'Nobody can make another film with you in it. The ones there are show a stand-in, and you can have each taken down.'][$how]);
    } elseif ($film === null) {
        $said = play_outcome('info', 'Too late', 'That film is not up any more.');
    } elseif ($do === 'list' && (int)$film['maker'] === $userid) {
        $on = in_int('on', 0, $_POST) === 1 ? 1 : 0;
        $db->exec('UPDATE `v4_replays` SET `listed` = ? WHERE `id` = ?', [$on, $id]);
        $said = play_outcome('info', $on ? 'Search engines may show it' : 'Search engines are asked to stay away', $on ? 'It can take them weeks to notice.' : 'Only people with the link will find it.');
    } elseif ($do === 'down') {
        $by = (int)$film['maker'] === $userid ? 'maker' : (replay_in($userid, $id) ? 'them' : ($staff ? 'staff' : ''));
        if ($by !== '' && replay_down($id, $by)) {
            if ($by !== 'maker') {
                event_add((int)$film['maker'], ($by === 'staff' ? 'Staff took down' : 'Somebody in it had') . ' one of your films' . ($by === 'staff' ? '' : ' taken down') . ". The link shows nothing now. <a href='films.php'>Your films</a>");
            }
            if ($by === 'staff') {
                staff_log("Took down film {$id} made by player {$film['maker']}");
            }
            $show = 0;
            $code = '';
            $said = play_outcome('info', 'It is down', 'The link shows nothing from this moment.');
        } else {
            $said = play_outcome('lose', 'It is not yours to take down', 'Report it, and staff will look at it.');
        }
    } elseif ($do === 'report') {
        $new = talk_report('film', $id, $userid, (int)$film['maker'], "Film {$id} ({$film['kind']}): films.php?see={$id}");
        $said = play_outcome('info', $new ? 'Reported' : 'You have already reported it', 'Staff will look at it.');
    }
    player_refresh();
}

/** One film in a list: its poster, its title, how many have watched. */
$tile = function (array $f, bool $mine): string {
    return "<li><a class='f-pic' href='films.php?see={$f['id']}'><img src='replay.php?k={$f['code']}&amp;poster=1' alt='' width='1200' height='630' loading='lazy' /></a><div><a href='films.php?see={$f['id']}'><b>" . replay_html($f['title']) . '</b></a><small>' . replay_html(replay_line($f)) . ($mine ? '. Watched ' . number_format((int)$f['seen']) . ' time' . ((int)$f['seen'] === 1 ? '' : 's') : '') . '</small></div></li>';
};
echo "<div class='films'>{$said}";

$film = $show > 0 ? $db->row("SELECT * FROM `v4_replays` WHERE `id` = ? AND `down` = ''", [$show]) : ($code !== '' ? replay_find($code) : null);
$mine = $film !== null && (int)$film['maker'] === $userid;
$in = $film !== null && !$mine && replay_in($userid, (int)$film['id']);
if ($film !== null && !$mine && !$in && !$staff && $code !== $film['code']) {
    $film = null;                                          // a number is not a link: only the link lets a stranger in
}
if ($film !== null) {
    // ---- one film
    $f = replay_films([$film])[0];
    $url = replay_url($f['code']);
    echo "<section class='one'><a class='f-big' href='replay.php?k={$f['code']}' target='_blank' rel='noopener'>" . mb_encode_numericentity(replay_stage($f), [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8') . "<span class='f-go'>" . "<svg viewBox='0 0 24 24' width='30' height='30' aria-hidden='true'><path d='M7 4l13 8-13 8z' fill='currentColor'/></svg> Watch it</span></a><h3>" . replay_html($f['title']) . "</h3><p class='f-line'>" . replay_html(replay_line($f)) . '. Watched ' . number_format((int)$f['seen']) . ' time' . ((int)$f['seen'] === 1 ? '' : 's') . '.</p>';
    if ($mine) {
        echo "<div class='f-link'><label for='f-url'>The link</label><input type='text' id='f-url' readonly value='" . e($url) . "' /><button type='button' class='ghost' data-copy='f-url'>Copy it</button></div>
<p>Anybody with it can watch, account or no account. " . ((int)$f['named'] === 1 ? 'You are in it by name.' : 'You are played by a stand-in.') . ' Everybody else is a stand-in unless they have said otherwise.</p>'
            . "<div class='f-acts'>" . talk_form("films.php?see={$f['id']}", (int)$f['listed'] === 1 ? "<button class='ghost'>Hide it from search engines</button>" : "<button class='ghost'>Let search engines find it</button>", ['do' => 'list', 'film' => $f['id'], 'on' => (int)$f['listed'] === 1 ? 0 : 1])
            . talk_form('films.php', "<button class='ghost'>Take it down</button>", ['do' => 'down', 'film' => $f['id']]) . '</div>';
    } else {
        echo $in ? "<p>You are in this one. " . match (isset($f['masked'][$userid]) ? 'mask' : replay_faces([$userid])[$userid]) { 'mask' => 'Nobody has your name for it, so whoever watches sees a stand-in, whatever you allow elsewhere.', 'name' => 'Your name and face are shown, because you allow it.', default => 'Whoever watches it sees a stand-in, not you.' } . " <a href='films.php#shown'>Change how you are shown</a></p>" : '<p>If this film should not be here, say so.</p>';
        echo "<div class='f-acts'>" . ($in || $staff ? talk_form('films.php', "<button>Take it down</button>", ['do' => 'down', 'film' => $f['id']]) : '') . talk_form('films.php?k=' . $f['code'], "<button class='ghost'>Report it</button>", ['do' => 'report', 'film' => $f['id']]) . '</div>';
    }
    echo "<p class='f-back'><a href='films.php'>All your films</a></p></section></div>";
    $h->endpage();
    exit;
}
if ($show > 0 || $code !== '') {
    echo play_outcome('info', 'No such film', 'It may have been taken down.');
}
if ($kind !== '' && $said === '') {
    // ---- making one
    $t = replay_look($userid, $kind, $ref);
    $old = is_array($t) ? $db->row("SELECT `id` FROM `v4_replays` WHERE `maker` = ? AND `kind` = ? AND `ref` = ? AND `down` = ''", [$userid, $kind, $ref]) : null;
    if (is_string($t)) {
        echo play_outcome('info', 'No film', $t);
    } elseif ($old !== null) {
        echo "<section class='stop'>" . ui_icon('eye', 44) . "<h3>There is a film of that already</h3><p>One of each is enough.</p><a class='btn' href='films.php?see={$old['id']}'>Look at it</a></section>";
    } else {
        looks_prime([$userid]);
        $cast = [];
        foreach ($t['people'] as $n => $p) {
            $cast[$n] = isset($p['name']) ? ['name' => $p['name'], 'real' => true, 'look' => ($p['look'] ?? []) + replay_standin("{$kind}{$ref}", $n + 3)['look']]
                : ((int)$p['u'] === $userid ? ['name' => mb_convert_encoding((string)$ir['username'], 'UTF-8', 'ISO-8859-1'), 'real' => true, 'look' => look_colours($userid)] : replay_standin("{$kind}{$ref}", $n));
        }
        $f = ['kind' => $kind, 'code' => "{$kind}{$ref}", 'cast' => $cast, 'show' => replay_say_all(json_decode((string)json_encode($t['data'], JSON_INVALID_UTF8_SUBSTITUTE), true), $cast)];
        $titles = '';
        foreach (array_values($t['titles']) as $n => $title) {
            $titles .= "<label class='f-title'><input type='radio' name='title' value='{$n}'" . ($n === 0 ? ' checked' : '') . ' /><span>' . replay_html(replay_say($title, $cast)) . '</span></label>';
        }
        echo "<section class='one'><div class='f-big'>" . mb_encode_numericentity(replay_stage($f), [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8') . '</div>'
            . talk_form('films.php', "<fieldset><legend>What is it called?</legend>{$titles}</fieldset>" . (in_array($userid, array_column($t['people'], 'maker'), true) ? "<p>It shows the name you go by at night. Yours is nowhere in it, though the weapon in your hand is.</p>" : "<label class='f-check'><input type='checkbox' name='named' value='1'" . (($t['quiet'] ?? '') === '' ? ' checked' : '') . " /><span>Show my name and my face<small>" . (($t['quiet'] ?? '') === '' ? 'Leave it out, and a stand-in plays you.' : e($t['quiet'])) . '</small></span></label>') . "<button type='submit' class='big'>Put it up</button><p class='quiet'>You get a link that anybody can watch without an account. The others in it are stand-ins unless they have allowed their names, and each is told, and can have it taken down.</p>", ['do' => 'make', 'kind' => $kind, 'ref' => $ref], 'f-make')
            . "<p class='f-back'><a href='films.php'>All your films</a></p></section>";
    }
    echo '</div>';
    $h->endpage();
    exit;
}

// ---- the room
$all = $db->all("(SELECT * FROM `v4_replays` WHERE `maker` = ? AND `down` = '' ORDER BY `id` DESC LIMIT " . MCC_REPLAY_KEPT . ") UNION ALL (SELECT `r`.* FROM `v4_replay_people` AS `p` INNER JOIN `v4_replays` AS `r` ON `r`.`id` = `p`.`replay` AND `r`.`down` = '' AND `r`.`maker` <> ? WHERE `p`.`userid` = ? ORDER BY `r`.`id` DESC LIMIT 12)", [$userid, $userid, $userid]);
$rows = array_values(array_filter($all, fn (array $r): bool => (int)$r['maker'] === $userid));
$others = array_values(array_filter($all, fn (array $r): bool => (int)$r['maker'] !== $userid));
usort($rows, fn (array $a, array $b): int => (int)$b['id'] <=> (int)$a['id']);           // a union keeps no order
usort($others, fn (array $a, array $b): int => (int)$b['id'] <=> (int)$a['id']);
$have = [];
foreach ($rows as $r) {
    $have["{$r['kind']}:{$r['ref']}"] = true;
}
$could = [];
foreach ($GLOBALS['mcc_replay_kinds'] as $k => $how) {
    foreach (isset($how['recent']) ? ($how['recent'])($userid) : [] as [$n, $words, $at]) {
        if (!isset($have["{$k}:{$n}"])) {
            $could[] = [$at, $k, $n, $words];
        }
    }
}
rsort($could);
$films = replay_films([...$rows, ...$others]);
echo "<h3>Films</h3><p class='lede'>A fight, a race, a night in a museum: put it behind a link, and anybody can watch it. They do not need an account.</p>";
if ($rows) {
    echo "<h4>Yours</h4><ul class='f-list'>" . implode('', array_map(fn (array $f): string => $tile($f, true), array_slice($films, 0, count($rows)))) . '</ul>';
}
echo '<h4>' . ($rows ? 'You could also show' : 'You could show') . '</h4>';
if ($could) {
    echo "<ul class='f-could'>";
    foreach (array_slice($could, 0, 10) as [$at, $k, $n, $words]) {
        echo "<li><span><b>" . text_show((string)$words) . '</b><small>' . $GLOBALS['mcc_replay_kinds'][$k]['name'] . ', ' . date('j F, H:i', $at) . "</small></span><a class='btn ghost' href='films.php?make={$k}&amp;ref={$n}'>Make a film</a></li>";
    }
    echo '</ul>';
} else {
    echo talk_empty('eye', 'Nothing to show yet', "Win a fight, run a street race or pull off a score, and come back. <a href='motors.php?v=race'>There is a race tonight</a>");
}
if ($others) {
    echo "<h4>With you in them</h4><ul class='f-list'>" . implode('', array_map(fn (array $f): string => $tile($f, false), array_slice($films, count($rows)))) . '</ul>';
}
$now = $GLOBALS['mcc_replay_shown'][$userid] ?? replay_faces([$userid])[$userid];
$opts = '';
foreach (['stand' => ['A stand-in', 'Somebody in borrowed clothes, with no name. Save it, and the Picture House keeps your name off its screen too.'], 'name' => ['Me, by name', 'Your name and your face, for anybody with the link.'], 'none' => ['Not at all', 'Nobody can make new films with you in them, and the Picture House calls you a stranger.']] as $k => [$name, $words]) {
    $opts .= "<label class='f-check'><input type='radio' name='shown' value='{$k}'" . ($now === $k ? ' checked' : '') . " /><span>{$name}<small>{$words}</small></span></label>";
}
echo "<h4 id='shown'>In other people's films</h4>" . talk_form('films.php', "<div class='f-shown'>{$opts}</div><button type='submit'>Save</button>", ['do' => 'face']) . '</div>';
$h->endpage();
