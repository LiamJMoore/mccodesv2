<?php
declare(strict_types=1);
/**
 * LMCodes: the Picture House. The front of the house with this week's bill, one picture and its showing, and the weeks before.
 * The rules, and whose name may be on a screen, are in engine/mods/Cinema.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');

$userid = (int)$userid;
$staff = is_staff() && staff_can('manage_player_reports');
$said = '';
$id = in_int('p', 0, $_GET);
cinema_ready();                            // almost always one small query: the bill was made when the week began
$week = turf_week();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['vote', 'name', 'off'], '', $_POST);
    $on = in_int('p', 0, $_POST);
    if (!link_token_ok() || $do === '') {
        $said = play_expired();
    } elseif ($do === 'vote') {
        $why = cinema_vote($userid, $on);
        $said = $why === null ? play_outcome('win', 'Your vote is in', 'You can move it to another picture until the week is out.') : play_outcome('lose', 'Not that one', e($why));
    } elseif ($do === 'name') {
        $yes = in_int('yes', 0, $_POST) === 1;
        $in = $db->value('SELECT 1 FROM `v4_picture_cast` WHERE `picture` = ? AND `userid` = ?', [$on, $userid]) !== null;
        $in && $db->exec('UPDATE `v4_picture_cast` SET `credit` = ? WHERE `picture` = ? AND `userid` = ?', [$yes ? 1 : 2, $on, $userid]);
        $said = !$in ? play_outcome('info', 'You are not in it', 'So there is no name to change.')
            : ($yes ? play_outcome('info', 'Your name is on it', 'You can take it off again whenever you like.') : play_outcome('info', 'Your name is off it', 'From now on the part is played by a stranger.'));
    } elseif ($staff && $db->exec("UPDATE `v4_pictures` SET `state` = 'off' WHERE `id` = ? AND `state` <> 'off'", [$on]) === 1) {
        $db->exec('UPDATE `v4_picture_cast` SET `prize` = 0 WHERE `picture` = ?', [$on]);
        staff_log("Took picture {$on} off the bill at the Picture House");
        $said = play_outcome('info', 'It is off the bill', 'Nobody can see it now.');
        $id = 0;
    } else {
        $said = play_outcome('info', 'Nothing changed', 'It may be off the bill already.');
    }
    player_refresh();
}

$utf = fn (string $html): string => mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
$week_name = fn (string $w): string => date('j F', (int)strtotime($w)) . (substr($w, 0, 4) === date('o') ? '' : ' ' . substr($w, 0, 4));
$left = turf_week_left();
$left = $left >= 86400 * 2 ? intdiv($left, 86400) . ' days' : ($left >= 7200 ? intdiv($left, 3600) . ' hours' : 'an hour or so');
/** What sort of picture it is, in the words under a poster. */
$sort = fn (array $p): string => (int)$p['house'] === 1 ? 'A house classic. None of it happened.' : (cinema_book()[$p['genre']]['name'] ?? 'A picture') . '. ' . (array_filter($p['cast'], fn (array $c): bool => $c['resident']) ? 'Residents, on a quiet week.' : 'It happened.');
/** The button to vote with, or what there is in place of one. */
$vote = function (array $p, array $votes) use ($userid, $week): string {
    if ($p['week'] !== $week) {
        return '';
    }
    return match (true) {
        $p['me'] !== null => "<p class='c-mine'>You are in this one</p>",
        $votes['mine'] === (int)$p['id'] => "<p class='c-mine'>" . ui_icon('check', 18) . 'Your vote</p>',
        default => talk_form('cinema.php' . (in_int('p', 0, $_GET) > 0 ? "?p={$p['id']}" : ''), "<button class='" . ($votes['mine'] > 0 ? 'ghost' : '') . "'>" . ($votes['mine'] > 0 ? 'Move my vote here' : 'Vote for it') . '</button>', ['do' => 'vote', 'p' => $p['id']]),
    };
};

echo "<div class='cinema'>";
if ($id > 0) {
    // ---- one picture
    $row = $db->row("SELECT * FROM `v4_pictures` WHERE `id` = ? AND `state` <> 'off'", [$id]);
    if ($row === null) {
        echo '</div>';
        page_stop('That picture is not showing', 'It has been sent back, or there never was one.', 'eye', 'cinema.php', 'What is on');
    }
    $p = cinema_show([$row], $userid)[0];
    $votes = cinema_votes($p['week'], $userid);
    $title = replay_html($p['title']);
    $n = count($p['frames']);
    $strip = '';
    foreach ($p['frames'] as $i => $f) {
        $strip .= "<li class='c-frame w-{$f['wash']}'><div class='c-shot'><svg viewBox='0 0 800 600' aria-hidden='true'><g class='film'>" . $utf(cinema_scene($f, $p['cast'], (int)$p['id'] + ($f['set'] === 'street' ? 0 : $i))) . "</g><path class='wash' d='M0 0H800V600H0z'/></svg></div><p class='c-card'><span>" . replay_html($f['say']) . '</span></p></li>';
    }
    $credit = '';
    foreach ($p['cast'] as $c) {
        $who = $c['id'] > 0 ? "<a href='viewuser.php?u={$c['id']}'>" . plate_name($c['id'], mb_convert_encoding($c['name'], 'ISO-8859-1', 'UTF-8')) . '</a>' : replay_html(ucfirst($c['name']));
        $part = $c['part'] !== '' ? replay_html(ucfirst($c['part'])) : ['star' => 'The lead', 'lost' => 'The other party', 'with' => 'One of the crew', 'house' => $p['house'] ? 'Played by' : 'Also in it'][$c['role']] ?? 'Also in it';
        $credit .= "<li><span>{$part}</span><b>{$who}" . ($c['resident'] ? ' <small>resident</small>' : '') . '</b></li>';
    }
    foreach ($p['also'] as [$part, $by]) {
        $credit .= '<li><span>' . replay_html($part) . '</span><b>' . replay_html($by) . '</b></li>';
    }
    echo $said . "<p class='c-back'><a href='cinema.php" . ($p['week'] === $week ? '' : '?week=' . e($p['week'])) . "'>" . ($p['week'] === $week ? 'This week\'s bill' : 'The bill for ' . $week_name($p['week'])) . "</a></p>
<section class='c-house' data-show tabindex='-1' aria-label='The showing'><ol class='c-strip'><li class='c-frame c-open w-amber'><p class='c-card'><span><small>The Picture House presents</small><b>{$title}</b><small>" . ((int)$p['house'] === 1 ? 'A house classic' : e(city_name((int)$p['city'])) . ', ' . date('j F', (int)$p['at'])) . "</small></span></p></li>{$strip}<li class='c-frame c-open w-amber'><p class='c-card'><span><b>The End</b></span></p></li></ol></section>
<div class='c-about'><div class='c-one'>" . $utf(cinema_poster($p)) . "</div><div><h3>{$title}</h3><p class='lede'>" . $sort($p) . '</p>'
        . ($p['state'] === 'won' ? "<p class='c-won'>" . cinema_usher(30) . '<span>The city\'s favourite that week</span></p>' : '')
        . "<ul class='c-cast'>{$credit}</ul>";
    if ($p['me'] !== null) {
        $named = $p['me']['named'];
        echo "<div class='c-me'><p><b>You are in this one.</b> " . ($named ? 'Your name is on it, for anybody who plays the game.' : (in_array($p['genre'], MCC_CINEMA_GUESS, true) ? 'Your part is played by a stranger, though the city may well guess.' : 'Your part is played by a stranger, and nobody is told that it was you.')) . '</p>'
            . talk_form("cinema.php?p={$id}", "<button class='ghost'>" . ($named ? 'Take my name off it' : 'Put my name on it') . '</button>', ['do' => 'name', 'p' => $id, 'yes' => $named ? 0 : 1])
            . "<p><a href='films.php#shown'>Choose for every film at once</a>, or <a href='films.php?make=picture&amp;ref={$id}'>make a link of it</a> for people with no account.</p></div>";
    }
    echo ($p['me'] === null ? $vote($p, $votes) : '') . '<p class=\'c-count\'>' . number_format($k = $votes[$id] ?? 0) . ($k === 1 ? ' vote' : ' votes') . '</p>'
        . ($staff && (int)$p['house'] === 0 ? talk_form('cinema.php', "<button class='ghost'>Staff: take it off the bill</button>", ['do' => 'off', 'p' => $id]) : '') . '</div></div></div>';
    $h->endpage();
    exit;
}

// ---- the front of the house, this week's or another's
$asked = in_str('week', 8, '', $_GET);
$see = preg_match('/^\d{4}-W\d\d$/', $asked) && $asked < $week ? $asked : $week;
$all = cinema_show(cinema_bill($see, turf_week(time() - 84 * 86400)), $userid);        // with the favourites of twelve weeks, for the stubs: one look at everybody
$bill = array_values(array_filter($all, fn (array $p): bool => $p['week'] === $see));
if (!$bill) {
    echo '</div>';
    page_stop('The house was dark that week', 'Nothing was shown, or the prints have worn out.', 'eye', 'cinema.php', 'What is on now');
}
$votes = cinema_votes($see, $userid);
$now = $see === $week;
$lines = '';
foreach (array_slice($bill, 0, 3) as $p) {
    $lines .= '<li>' . replay_html($p['title']) . '</li>';
}
$bulbs = "<i class='bulbs' aria-hidden='true'></i>";
echo $said . "<header class='c-front'>" . cinema_front() . "<div class='c-sign'><h3>The Picture House</h3></div><div class='c-marquee'>{$bulbs}<div class='c-board'><small>" . ($now ? 'Now showing' : 'Shown in the week of ' . $week_name($see)) . "</small><ul>{$lines}</ul></div>{$bulbs}</div></header>
<p class='lede'>" . ($now ? "The biggest things anybody did last week, as silent pictures. Vote for the best one. The bill changes in {$left}." : "<a href='cinema.php'>See what is on now</a>") . "</p><ul class='c-bill'>";
foreach ($bill as $p) {
    $n = $votes[(int)$p['id']] ?? 0;
    echo "<li><a class='c-poster' href='cinema.php?p={$p['id']}'>" . $utf(cinema_poster($p)) . "</a><h4><a href='cinema.php?p={$p['id']}'>" . replay_html($p['title']) . '</a></h4><p>' . $sort($p) . '</p>'
        . ($p['state'] === 'won' ? "<p class='c-won'>" . cinema_usher(22) . '<span>The favourite</span></p>' : '')
        . "<div class='c-vote'>" . $vote($p, $votes) . "<span class='c-count'>" . number_format($n) . ($n === 1 ? ' vote' : ' votes') . '</span></div></li>';
}
echo '</ul>';
$past = $db->all("SELECT `p`.`week`, COUNT(*) AS `n`, MAX(IF(`p`.`state` = 'won', `p`.`id`, 0)) AS `won` FROM `v4_pictures` AS `p` WHERE `p`.`week` < ? AND `p`.`week` >= ? AND `p`.`state` <> 'off' GROUP BY `p`.`week` ORDER BY `p`.`week` DESC LIMIT 12", [$week, turf_week(time() - 84 * 86400)]);
if ($past) {
    $best = array_column($all, null, 'id');
    echo "<h4 class='c-old'>Weeks before</h4><ul class='c-stubs'>";
    foreach ($past as $r) {
        $p = $best[$r['won']] ?? null;
        echo "<li><a href='cinema.php?week={$r['week']}'" . ($r['week'] === $see ? " aria-current='page'" : '') . "><span>" . $week_name($r['week']) . '</span><b>' . ($p === null ? 'Nobody voted' : replay_html($p['title'])) . '</b><small>' . ($p === null ? "{$r['n']} pictures"
            : cinema_usher(12) . ' ' . replay_html(implode(', ', array_map(fn (array $c): string => $c['name'], array_slice($p['cast'], 0, 2))))) . '</small></a></li>';
    }
    echo '</ul>';
}
echo "<p class='c-small'>Whoever is in the week's favourite gets a brass usher for their profile. If you did not start it, or came off worse, your name is on it only if you say so. <a href='films.php#shown'>Your name in films</a></p></div>";
$h->endpage();
