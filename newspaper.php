<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the paper. The staff write the front page; the city writes the rest by what it does.
 */
global $db, $h;
require_once('globals.php');
$paper = text_from_html((string)$db->value('SELECT `content` FROM `papercontent` LIMIT 1', [], ''));
$wire = wire_lines(7);
$wanted = bounty_hitlist(3);
$mugger = mugger_of_the_hour();
echo "<article class='paper'><header><p><span>" . date('l, j F Y') . '</span><span>Price: whatever you can lift</span></p><h3>The MonoPaper</h3></header>';
echo function_exists('crisis_paper') ? crisis_paper() : '';
if ($paper !== '') {
    // the first line is the headline, if it is short enough to be one
    [$head, $rest] = explode("\n", $paper, 2) + [1 => ''];
    $is_head = trim($rest) !== '' && text_length($head) <= 90;
    echo "<section class='pp-lead'>" . ($is_head ? '<h4>' . text_show($head) . '</h4>' : '') . '<div>' . nl2br(text_show(trim($is_head ? $rest : $paper))) . '</div></section>';
} else {
    echo "<section class='pp-lead'><h4>Nothing to print</h4><div>The editor is out, or paid to be. Read what the street says instead.</div></section>";
}
echo "<section class='pp-street'><h4>On the street</h4>";
if ($wire) {
    echo '<ul>';
    foreach ($wire as $w) {
        echo '<li>' . ((int)$w['userid'] > 0 && $w['username'] !== null ? "<a href='viewuser.php?u={$w['userid']}'>" . e($w['username']) . '</a> ' : '') . text_show($w['text']) . (preg_match('/[.!?]\s*\z/', $w['text']) ? '' : '.') . ' <small>' . talk_ago((int)$w['at']) . '</small></li>';
    }
    echo '</ul>';
} else {
    echo '<p>A quiet night. Our reporter blames the weather.</p>';
}
echo "</section><section class='pp-wanted'><h4>Wanted</h4>";
if ($wanted) {
    echo '<ul>';
    foreach ($wanted as $w) {
        echo '<li>' . art_face_img((int)$w['target'], 72) . "<div><a href='viewuser.php?u={$w['target']}'>" . e((string)$w['username']) . '</a><b>' . money_formatter((int)$w['total']) . '</b><small>for whoever puts them down</small></div></li>';
    }
    echo "</ul><p><a href='bounties.php'>The full hitlist</a></p>";
} else {
    echo "<p>Nobody has a price on their head tonight. <a href='bounties.php'>Change that</a>.</p>";
}
echo '</section>' . paper_front() . ($mugger === null ? '' : "<p class='pp-mugger'><b>Mugger of the hour:</b> <a href='viewuser.php?u={$mugger['userid']}'>" . e((string)$mugger['username']) . '</a>, with ' . money_formatter((int)$mugger['total']) . ' of other people&rsquo;s money.</p>') . law_paper()
    . "<footer><h4>Classifieds</h4><p><a href='job.php'>Honest work.</a> Dull hours, steady pay, no questions.</p><p><a href='gym.php'>Local gym.</a> Get hit less. Hit harder.</p><p><a href='halloffame.php'>Hall of fame.</a> See who you are up against.</p>" . secret_here('paper') . "</footer></article>";
$h->endpage();
