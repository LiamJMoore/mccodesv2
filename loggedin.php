<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

$housequery = 1;
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
if (file_exists(__DIR__ . '/installer.php') && check_access('administrator'))
{
    echo play_outcome('lose', 'installer.php is still on the server', 'Anybody who finds it can wipe the game. Delete the file now.');
}
// somebody who came in today has nothing to come back to: straight home, where the first hour starts
if ((int) $ir['level'] <= MCC_GUIDE_BEGIN && (int) $ir['signedup'] > time() - 86400 && !headers_sent())
{
    header('Location: index.php');
    exit;
}
$seen = (int) $ir['laston'];                       // still what it was before this page
$away = $seen > 0 ? time() - $seen : 0;
$held = '';
if ($ir['hospital'] > 0)
{
    $held = "<p class='held'><span class='tag bad'>Hospital</span> You are laid up for {$ir['hospital']} more minutes. <a href='hospital.php'>The ward</a></p>";
}
elseif ($ir['jail'] > 0)
{
    $held = "<p class='held'><span class='tag bad'>Jail</span> You are inside for {$ir['jail']} more minutes. <a href='jail.php'>The cells</a></p>";
}
$waiting = array_filter([
    $ir['new_events'] > 0 ? "<a href='events.php'>" . number_format($ir['new_events']) . ($ir['new_events'] == 1 ? ' event' : ' events') . '</a>' : '',
    $ir['new_mail'] > 0 ? "<a href='mailbox.php'>" . number_format($ir['new_mail']) . ($ir['new_mail'] == 1 ? ' letter' : ' letters') . '</a>' : '',
]);
$when = match (true)
{
    $away < 3600 => 'You were here a moment ago.',
    $away < 86400 => 'You were last here ' . intdiv($away, 3600) . ($away < 7200 ? ' hour ago.' : ' hours ago.'),
    default => 'You have been away ' . kin_span($away) . '.',
};
echo "<h3>Back again, " . e($ir['username']) . "</h3>
<p class='lede'>{$when}" . ($waiting ? ' Waiting for you: ' . implode(' and ', $waiting) . '.' : '') . ($away >= MCC_KIN_AWAY ? " <a href='back.php'>How you stand</a>." : '') . "</p>
{$held}";
// the one thing most worth doing, as the home page sees it; the rest of the list is there
$todo = home_suggestions($ir);
$lead = $todo[0] ?? null;
if ($lead !== null)
{
    echo "<section class='first'>" . ui_icon($lead['icon'], 40) . "<div><h4>{$lead['title']}</h4><p>{$lead['text']}</p></div><a class='btn' href='{$lead['href']}'>{$lead['do']}</a></section>";
}
echo "<p class='on'><a class='btn ghost' href='index.php'>Home</a> <a class='btn ghost' href='explore.php'>The city</a></p><div class='back'><section>";
$feed = array_filter(home_events($userid, 6, $ir), fn (array $ev): bool => (int) $ev['unread'] === 1);
if ($feed)
{
    echo "<h4>What happened to you</h4><ul class='news'>";
    foreach ($feed as $ev)
    {
        echo '<li><small>' . notify_ago((int) $ev['time']) . "</small><p>{$ev['text']}</p></li>";
    }
    echo "</ul><p><a href='events.php'>All events</a></p>";
}
if ($away >= 86400 && ($changes = kin_changes($ir, $seen, false)))
{
    echo "<h4>Since you left</h4><ul class='changes'>";
    foreach ($changes as [$icon, $line])
    {
        echo '<li>' . ui_icon($icon, 20) . "<span>{$line}</span></li>";
    }
    echo '</ul>';
}
// one line of it: the figures themselves are on the home page
$ranks = home_ranks($ir);
$total = (float) $ir['strength'] + (float) $ir['agility'] + (float) $ir['guard'] + (float) $ir['labour'] + (float) $ir['IQ'];
echo "<h4>Where you stand</h4><p><b>" . number_format($ranks['total']) . '</b> of ' . number_format($ranks['of']) . ($ranks['of'] === 1 ? ' player' : ' players') . ', by all five stats together: ' . number_format($total) . ". <a href='index.php'>The figures</a></p></section><section>";
if ($away >= MCC_DIGEST_FROM)
{
    echo city_digest($seen, $userid, 'While you were out, ' . digest_span($away)) . ((home_facts($ir)['among'] > $seen ? among_since($userid, $seen) : '') ?: tale_since($seen, 1));              // and who has been asking after them, or one worth reading in full
}
echo "<h4>The paper says</h4>
<div class='paper'>" . nl2br((string) $db->value('SELECT `content` FROM `papercontent`', [], 'Nothing in it today.')) . "</div></section>
</div>";
$h->endpage();
