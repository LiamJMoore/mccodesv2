<?php
declare(strict_types=1);

/**
 * LMCodes: what a player has just won, shown with the result that won it.
 *
 * A medal is pinned on, on a card right under the result. An honour that went up, and a best that was beaten (Bests.php), are one
 * line each inside the result. The front page (Cuttings.php) is a card of its own, on the next quiet page.
 *
 *     moment_note($userid, 'medal', 'crimes_100')       somebody has just won something. Kept only for whoever is at the keyboard
 *     moment_page()                                     called last by header.php: puts what is waiting into the page
 *
 * One card a page and never a queue: a new level (LevelUp.php) comes first, then medals, all of them on one card, then the paper.
 * What does not fit waits for the next page. Each is shown once: v3_achievements.told and v4_courier_cuts.told are claimed by the
 * page that shows them, whichever browser it is in, so a medal won while somebody was away is waiting when they are back.
 * A page that has nothing to say costs nothing: the database is asked only when an event has come in, as one always has.
 */
const MCC_MOMENT_LINES = 600;              // seconds a line may wait for a page to be said on
const MCC_MOMENT_KEEP = 14 * 86400;        // a medal nobody has been shown for this long is old news
const MCC_MOMENT_NOT = ['attack.php', 'chase.php', 'authenticate.php', 'phone.php'];      // no place for a card about something else: on the phone the paper may be ringing

/** Something to show the player who is at the keyboard. For anybody else it is dropped: a medal of theirs waits in its own row. */
function moment_note(int $userid, string $kind, string $what, array $facts = []): void
{
    if ($userid < 1 || $userid !== (int)($GLOBALS['userid'] ?? 0)) {
        return;
    }
    if ($kind === 'honour' && isset($_SESSION['moment']['honour'][$what])) {
        $facts[0] = min($facts[0], $_SESSION['moment']['honour'][$what][0]);
    }
    $_SESSION['moment'][$kind][$what] = $facts;
    $_SESSION['moment']['at'] = time();
}

/** Listens to progress_add(): an honour that has just gone up. The levels follow from the counter, so this asks nobody. */
function moment_honour(int $userid, string $stat, int $added, int $total): void
{
    if (isset(MCC_HONOURS[$stat]) && ($now = honour_level($stat, $total)) > ($was = honour_level($stat, max(0, $total - $added)))) {
        moment_note($userid, 'honour', $stat, [$was, $now]);
    }
}

/** What waits in the database for this player: [['medal', key, when], ['front', '', 20260131], ...]. One query. */
function moment_waiting(int $userid): array
{
    global $db;
    return array_map(fn (array $r): array => [$r['k'], (string)$r['v'], (int)$r['at']], $db->all("SELECT 'medal' AS `k`, `ach` AS `v`, `earned` AS `at` FROM `v3_achievements` WHERE `userid` = ? AND `told` = 0
        UNION ALL SELECT 'front', '', `day` + 0 FROM `v4_courier_cuts` WHERE `userid` = ? AND `told` = 0", [$userid, $userid]));
}

/** Take these medals to show them. Of two pages at once, one gets each. Two queries, however many there are. */
function moment_claim(int $userid, array $keys): array
{
    global $db;
    if (!$keys) {
        return [];
    }
    return $db->transaction(function () use ($db, $userid, $keys): array {
        $in = implode(', ', array_fill(0, count($keys), '?'));
        $got = array_column($db->all("SELECT `ach` FROM `v3_achievements` WHERE `userid` = ? AND `ach` IN ({$in}) AND `told` = 0 FOR UPDATE", [$userid, ...$keys]), 'ach');
        $got ? $db->exec("UPDATE `v3_achievements` SET `told` = 1 WHERE `userid` = ? AND `ach` IN ({$in}) AND `told` = 0", [$userid, ...$keys]) : null;
        return $got;
    });
}

/** The last thing done to a page before it is sent. */
function moment_page(): void
{
    global $ir;
    if (!isset($ir['userid'], $ir['new_events']) || ob_get_level() < 1 || swift_is_ahead() || str_starts_with(ui_here(), 'staff')) {
        return;
    }
    $me = (int)$ir['userid'];
    nature_say();                                                       // a line that only somebody like them would get, if this was one of the results that has one
    $note = $_SESSION['moment'] ?? [];
    $events = (int)$ir['new_events'];
    $look = $events > (int)($_SESSION['moment_ev'] ?? 0);              // -1 when something was left for the next page
    if (!$note && !$look) {
        $_SESSION['moment_ev'] = $events;
        return;
    }
    unset($_SESSION['moment']);
    $page = (string)ob_get_contents();
    $acted = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    $quiet = !$acted && !str_contains($page, "class='lvup'") && !in_array(ui_here(), MCC_MOMENT_NOT, true);

    $lines = '';
    if ($note && ($note['at'] ?? 0) > time() - MCC_MOMENT_LINES) {
        foreach ($note['best'] ?? [] as $what => [$n, $was]) {
            $lines .= best_line($what, $n, $was);
        }
        foreach ($note['honour'] ?? [] as $stat => [$was, $now]) {
            $lines .= moment_honour_line($stat, $was, $now);
        }
        foreach (array_keys($note['nature'] ?? []) as $key) {
            $lines .= nature_line_html($key);
        }
    }
    $card = '';
    $here = array_keys($note['medal'] ?? []);
    $left = $look && !$quiet;
    if ($here || ($look && $quiet)) {
        $wait = moment_waiting($me);
        $medals = array_values(array_filter($wait, fn (array $w): bool => $w[0] === 'medal' && ($quiet || in_array($w[1], $here, true))));
        $old = time() - MCC_MOMENT_KEEP;
        $got = moment_claim($me, array_column($medals, 1));
        $got = array_column(array_filter($medals, fn (array $m): bool => in_array($m[1], $got, true) && $m[2] >= $old && isset(MCC_ACHIEVEMENTS[$m[1]])), 1);
        $card = $got ? moment_medals($me, $got) : '';
        $fronts = array_column(array_filter($wait, fn (array $w): bool => $w[0] === 'front'), 2);
        if ($fronts) {
            if (ui_here() === 'newspaper.php') {
                cutting_moment($me, $fronts);                 // they are reading it: it is told
            } elseif ($quiet && $card === '' && $lines === '' && !str_contains($page, 'data-outcome=')) {
                $card = cutting_moment($me, $fronts);
            } else {
                $left = true;
            }
        }
    }
    if ($quiet || $left) {
        $_SESSION['moment_ev'] = $left ? -1 : $events;
    }
    if ($lines . $card !== '' && ob_clean()) {
        echo moment_into($page, $lines, $card);
    }
}

/** Results that sit in a box of a fixed size: what the box begins with => what there is after the result to the end of it. The news goes under the box. */
const MCC_MOMENT_BOXES = ["<div class='stage-said'>" => "~\G</div>(?:<p class='cell'>.*?</p>)?</div>~s", "<div class='gym-said'>" => '~\G</div>~'];

/** The page with the lines in the result it shows and the card under it; where it shows none, both at the top. */
function moment_into(string $page, string $lines, string $card): string
{
    $css = "<link href='" . ui_file('css/moment.css') . "' rel='stylesheet' />";
    $small = $lines === '' ? '' : "<section class='moment mo-small' data-outcome='" . (str_contains($lines, 'mo-best') ? 'best' : 'info') . "'>{$lines}</section>";
    // a result that waits for its own playback (a race, a street corner) is marked otherwise, and the news waits with it
    $at = preg_match("/<section\b[^>]* data-(?:outcome|late|result|was)='/", $page, $m, PREG_OFFSET_CAPTURE) === 1 ? $m[0][1] : false;
    $end = $at === false ? false : strpos($page, '</section>', $at);
    if ($end !== false) {
        foreach (MCC_MOMENT_BOXES as $box => $rest) {
            if (substr($page, max(0, $at - strlen($box)), strlen($box)) === $box && preg_match($rest, $page, $m, 0, $end + 10) === 1) {
                $end += 10 + strlen($m[0]);
                return substr($page, 0, $end) . $css . $small . $card . substr($page, $end);
            }
        }
        return substr($page, 0, $end) . ($lines !== '' ? "{$css}<div class='mo-lines'>{$lines}</div>" : '') . '</section>' . ($card !== '' ? ($lines === '' ? $css : '') . $card : '') . substr($page, $end + 10);
    }
    $top = strpos($page, '<div class="page"><center>');
    return $top === false ? $page : substr($page, 0, $top + 26) . $css . $small . $card . substr($page, $top + 26);
}

/** "Fighting: level 12", with its plate. When the plate changes its metal, that too. */
function moment_honour_line(string $stat, int $was, int $now): string
{
    $metal = fn (int $level): int => count(array_filter(MCC_HONOUR_METALS, fn (int $from): bool => $level >= $from)) - 1;
    return "<p class='mo-line'>" . honour_svg($stat, $now, 34) . "<span><b><a href='achievements.php#honours'>" . MCC_HONOURS[$stat][0] . "</a>: level {$now}</b>" . ($metal($now) > $metal($was) ? '. The plate is ' . strtolower(MCC_MEDAL_METALS[$metal($now)][0]) . ' from here.' : '') . '</span></p>';
}

/** The card for one medal, or for several at once. $keys have just been claimed. One query. */
function moment_medals(int $userid, array $keys): string
{
    global $db;
    $metals = medal_metals();
    usort($keys, fn (string $a, string $b): int => [$metals[$b], $a] <=> [$metals[$a], $b]);
    $n = count($keys);
    $held = array_map('intval', array_column($db->all('SELECT `ach`, COUNT(*) AS `n` FROM `v3_achievements` WHERE `ach` IN (' . implode(', ', array_fill(0, $n, '?')) . ')' . cast_not_sql('`userid`') . ' GROUP BY `ach`', $keys), 'n', 'ach'));
    $money = $gold = 0;
    $pins = $names = '';
    foreach ($keys as $i => $key) {
        $a = MCC_ACHIEVEMENTS[$key];
        $money += $a['money'];
        $gold += $a['crystals'];
        $pins .= $i < 4 ? "<span class='mo-pin' style='--i:{$i}'>" . medal_svg($key, true, $n === 1 ? 118 : ($n === 2 ? 88 : 64)) . '</span>' : '';
        $names .= '<li><b>' . e($a['name']) . '</b> <span>' . e(achievement_goal($a)) . '.' . (($held[$key] ?? 0) === 1 ? ' Nobody else has it.' : '') . '</span></li>';
    }
    $prize = array_merge($money > 0 ? ['<b>' . money_formatter($money) . '</b>'] : [], $gold > 0 ? ["<b>{$gold} gold</b>"] : []);
    $say = $n === 1 ? "<h4>" . e(MCC_ACHIEVEMENTS[$keys[0]]['name']) . '</h4><p>For this: ' . e(lcfirst(achievement_goal(MCC_ACHIEVEMENTS[$keys[0]]))) . '.' . (($held[$keys[0]] ?? 0) === 1 ? ' Nobody else in the city has one.' : '') . '</p>'
        : '<h4>' . (['', '', 'Two', 'Three', 'Four', 'Five', 'Six'][$n] ?? number_format($n)) . " medals</h4><ul class='mo-names'>{$names}</ul>";
    return "<section class='moment mo-medal' data-outcome='medal'><div class='mo-coat n" . min(4, $n) . "'>{$pins}</div><div class='mo-say'><p class='mo-over'>" . ($n === 1 ? MCC_MEDAL_METALS[$metals[$keys[0]]][0] . ', and pinned on you' : 'Pinned on you, one after the other') . "</p>{$say}"
        . "<p class='mo-prize'>With " . ($n === 1 ? 'it' : 'them') . ': ' . implode(', ', $prize) . ($prize ? ' and ' : '') . '<b>' . ($n === 1 ? 'a merit' : "{$n} merits") . "</b> to spend.</p><p class='mo-do'><a class='btn' href='merits.php'>Spend " . ($n === 1 ? 'the merit' : 'the merits') . "</a><a href='achievements.php'>All your medals</a></p></div></section>";
}

progress_listen('moment_honour');
