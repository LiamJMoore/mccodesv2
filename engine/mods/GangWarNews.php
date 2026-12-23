<?php
declare(strict_types=1);

/**
 * LMCodes: a gang war is told to the whole gang, not to its president.
 *
 *   What is told     That a war has begun, that its last day has, that the lead has changed hands on that day, and how it
 *                    ended. Everybody in both gangs gets the event, with the war room behind it, and the gang's chat gets a line.
 *   How              The war's own transaction only writes down what is to be said (v4_war_news). Saying it means a lock on
 *                    every member, and players are locked before gangs: so it is said afterwards, one row at a time, and the
 *                    row is marked in the same transaction as the events. Two browsers cannot say it twice.
 *   The clock        engine_war_due in the settings is when anything next happens in any war. Whoever's page is first after
 *                    that does it, so a war ends when it ends, and not when somebody opens a page about it.
 */
const MCC_WAR_LAST = 86400;                 // the last day, when a change of lead is news
const MCC_WAR_LEAD_EVERY = 1800;            // and not more often than this: two gangs trading blows would ring everybody all night
const MCC_WAR_NEWS_AT_ONCE = 6;             // rows said in one go
const MCC_WAR_DOOR = "<a href='yourgang.php?action=warview'>The war room</a>";

/* ---- writing it down ---- */

/** Something to say to a gang. $html is the event ('' for none), $text the line in its chat ('' for none), $who the members if the gang is about to be no more. */
function war_news(int $war, int $gang, string $kind, string $html, string $text, ?array $who = null): void
{
    global $db;
    if ($gang > 0) {
        $db->insert('v4_war_news', ['war' => $war, 'gang' => $gang, 'kind' => $kind, 'at' => time(), 'html' => $html, 'text' => text_cut($text, 160), 'who' => $who === null ? null : implode(',', $who)]);
        war_book(time());
    }
}

/** Something falls due at this moment. */
function war_book(int $at): void
{
    global $db, $set;
    if ($at < (int)($set['engine_war_due'] ?? 0)) {
        $set['engine_war_due'] = (string)$at;
    }
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_war_due' AND CAST(`conf_value` AS UNSIGNED) > ?", [(string)$at, $at]);
}

/** A war has begun: tell both. $w is its row in v4_wars, $agreed whether the second gang was asked. Inside the transaction that began it. */
function war_begun(array $w, bool $agreed): void
{
    [$a, $b] = [(int)$w['a'], (int)$w['b']];
    [$an, $bn] = [gang_plain($w['a_name']), gang_plain($w['b_name'])];
    $days = MCC_WAR_DAYS . ' days';
    $pot = (int)$w['stake'] > 0 ? ' ' . money_formatter((int)$w['stake']) . ' is on it.' : '';
    foreach ([[$a, $b, $bn, true], [$b, $a, $an, false]] as [$to, $them, $name, $ours]) {
        $link = "<a href='gangs.php?action=view&amp;ID={$them}'>" . e($name) . '</a>';
        $html = $agreed ? "Your gang and {$link} have agreed on a war." : ($ours ? "Your gang has declared war on {$link}." : "{$link} have declared war on your gang.");
        $text = $agreed ? "We are at war with {$name}, by agreement." : ($ours ? "We have declared war on {$name}." : "{$name} have declared war on us.");
        war_news((int)$w['id'], $to, 'begun', "{$html} It lasts {$days}.{$pot} " . MCC_WAR_DOOR, "{$text} It lasts {$days}.{$pot}");
    }
    war_book((int)$w['ends'] - MCC_WAR_LAST);
}

/** The score as a gang reads it: its own first. */
function war_score(array $w, string $side): string
{
    return number_format((int)$w["{$side}_score"]) . ' to ' . number_format((int)$w[$side === 'a' ? 'b_score' : 'a_score']);
}

function war_leader(array $w): string
{
    return ['b', '', 'a'][((int)$w['a_score'] <=> (int)$w['b_score']) + 1];
}

/**
 * The score of a war has moved. On its last day, if somebody else is in front now, both gangs are told. $w is the row as it was
 * before, locked; $side scored $points.
 */
function war_scored(array $w, string $side, int $points): void
{
    $now = time();
    if ($points <= 0 || (int)$w['ends'] === 0 || (int)$w['ends'] - MCC_WAR_LAST > $now || (int)$w['ends'] <= $now) {
        return;
    }
    war_ring($w, $now);
    if ((int)$w['bell'] === 0) {
        $w['lead'] = war_leader($w);
    }
    $w["{$side}_score"] = (int)$w["{$side}_score"] + $points;
    war_lead($w, $now);
}

/** Who was in front when the last day began, and the line in both chats that it has. $w is locked. */
function war_ring(array $w, int $now): void
{
    global $db;
    if ((int)$w['bell'] !== 0) {
        return;
    }
    $lead = war_leader($w);
    $db->exec('UPDATE `v4_wars` SET `bell` = 1, `lead` = ? WHERE `id` = ?', [$lead, (int)$w['id']]);
    foreach (['a' => 'b', 'b' => 'a'] as $side => $other) {
        $how = $lead === '' ? 'It is level at ' . war_score($w, $side) : ($lead === $side ? 'We lead ' : 'They lead, ') . war_score($w, $side);
        war_news((int)$w['id'], (int)$w[$side], 'last', '', 'The last day of the war with ' . gang_plain($w["{$other}_name"]) . ". {$how}. It ends " . date('l \a\t H:i', (int)$w['ends']) . '.');
    }
}

/** Tell both gangs if the lead is not where they were last told it is. Too soon after the last time, it waits for the clock. $w is locked. */
function war_lead(array $w, int $now): void
{
    global $db;
    $lead = war_leader($w);
    if ($lead === '' || $lead === (string)$w['lead']) {
        return;
    }
    if ((int)$w['lead_at'] > $now - MCC_WAR_LEAD_EVERY) {
        war_book((int)$w['lead_at'] + MCC_WAR_LEAD_EVERY);
        return;
    }
    $db->exec('UPDATE `v4_wars` SET `lead` = ?, `lead_at` = ? WHERE `id` = ?', [$lead, $now, (int)$w['id']]);
    foreach (['a' => 'b', 'b' => 'a'] as $side => $other) {
        $name = gang_plain($w["{$other}_name"]);
        $score = war_score($w, $side);
        $link = "<a href='gangs.php?action=view&amp;ID={$w[$other]}'>" . e($name) . '</a>';
        [$html, $text] = $lead === $side ? ["Your gang has taken the lead in the war with {$link}, {$score}.", "We have taken the lead over {$name}, {$score}."] : ["{$link} have taken the lead in the war with your gang, {$score}.", "{$name} have taken the lead, {$score}."];
        war_news((int)$w['id'], (int)$w[$side], 'lead', "{$html} It ends " . date('l \a\t H:i', (int)$w['ends']) . '. ' . MCC_WAR_DOOR, "{$text} It ends " . date('H:i', (int)$w['ends']) . '.');
    }
}

/** A war is over: how it went, for both. Inside the transaction that ended it, before a broken gang loses its members. $w is the row as it was, $state who won. */
function war_ended(array $w, string $state, string $how, int $pot): void
{
    global $db;
    $id = (int)$w['id'];
    $best = [];
    foreach ($db->all('SELECT `h`.`side`, `u`.`username`, SUM(`h`.`points`) AS `n` FROM `v4_war_hits` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`winner` WHERE `h`.`war` = ? GROUP BY `h`.`side`, `h`.`winner`, `u`.`username` HAVING `n` > 0 ORDER BY `n` DESC, `h`.`winner`', [$id]) as $h) {
        $best[$h['side']] ??= $h;
    }
    foreach (['a' => 'b', 'b' => 'a'] as $side => $other) {
        $gang = (int)$w[$side];
        $name = gang_plain($w["{$other}_name"]);
        $link = "<a href='gangs.php?action=view&amp;ID={$w[$other]}'>" . e($name) . '</a>';
        $score = war_score($w, $side);
        $won = $state === $side;
        $say = fn (string $them): string => match (true) {
            $how === 'off' => "The war with {$them} has been called off, at {$score}.",
            $state === 'draw' => "The war with {$them} ended level, {$score}.",
            $how === 'surrender' => $won ? "{$them} have surrendered. Your gang wins the war, {$score}." : "Your gang has surrendered to {$them}. The war is over, {$score}.",
            $how === 'broken' => $won ? "{$them} are finished. Your gang wins the war, {$score}." : "Your gang has been broken in the war with {$them}, {$score}.",
            default => $won ? "Your gang has won the war with {$them}, {$score}." : "Your gang has lost the war with {$them}, {$score}.",
        };
        $stake = (int)$w['stake'];
        $more = $state === 'draw' ? ($stake > 0 ? ' The stake went back.' : '') : ($pot > 0 ? ' ' . money_formatter($pot) . ($won ? ' is in the vault.' : ' went to them.') : '');
        $top = isset($best[$side]) ? " Nobody did more for it than {$best[$side]['username']}: " . number_format((int)$best[$side]['n']) . ' points.' : '';
        $who = $how === 'broken' && !$won ? array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` > 0 ORDER BY `userid`', [$gang]), 'userid')) : null;
        war_news($id, $gang, 'ended', $say($link) . $more . e($top) . ($who === null ? ' ' . MCC_WAR_DOOR : " <a href='gangwars.php'>Gang wars</a>"), $who === null ? $say($name) . $more : '', $who);
    }
}

/* ---- saying it ---- */

/** Say what is waiting to be said, oldest first. Outside any transaction. Returns how many rows it said. */
function war_news_out(int $most = MCC_WAR_NEWS_AT_ONCE): int
{
    global $db;
    $said = 0;
    foreach ($db->all("SELECT `id` FROM `v4_war_news` WHERE `done` = 0 ORDER BY `id` LIMIT {$most}") as $n) {
        $said += (int)backstage(fn (): int => $db->transaction(function () use ($db, $n): int {
            $r = $db->row('SELECT * FROM `v4_war_news` WHERE `id` = ? AND `done` = 0 FOR UPDATE', [(int)$n['id']]);
            if ($r === null) {
                return 0;
            }
            $db->exec('UPDATE `v4_war_news` SET `done` = ? WHERE `id` = ?', [time(), (int)$r['id']]);
            if ($r['html'] !== '') {
                $who = $r['who'] !== null ? array_filter(array_map('intval', explode(',', $r['who']))) : array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` > 0 ORDER BY `userid`', [(int)$r['gang']]), 'userid'));
                foreach ($who as $uid) {
                    event_add($uid, $r['html']);
                }
            }
            if ($r['text'] !== '') {
                chat_notice("g{$r['gang']}", $r['text'], 'war');
            }
            return 1;
        }));
    }
    return $said;
}

/* ---- the clock ---- */

/** On every page: nothing at all until something is due. */
function war_watch(array $ir): string
{
    global $set;
    if ((int)($set['engine_war_due'] ?? PHP_INT_MAX) <= time()) {
        war_tick();
    }
    return '';
}
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'war_watch');

/** Whatever has come due in every war. Whoever moves the setting on does the work. */
function war_tick(): bool
{
    global $db, $set;
    $now = time();
    $asked = $db->num_queries;
    if ((int)($set['engine_war_due'] ?? PHP_INT_MAX) > $now || !spy_claim('engine_war_due', $now, $now + 30)) {
        return false;
    }
    backstage(fn () => gang_wars_settle());
    foreach ($db->all("SELECT `id` FROM `v4_wars` WHERE `state` = 'on' AND `ends` BETWEEN ? AND ? AND (`bell` = 0 OR `lead` <> IF(`a_score` > `b_score`, 'a', IF(`a_score` < `b_score`, 'b', `lead`))) ORDER BY `ends` LIMIT 12", [$now + 1, $now + MCC_WAR_LAST]) as $w) {
        backstage(fn () => $db->transaction(function () use ($db, $w, $now): void {
            $r = $db->row("SELECT * FROM `v4_wars` WHERE `id` = ? AND `state` = 'on' FOR UPDATE", [(int)$w['id']]);
            if ($r !== null) {
                (int)$r['bell'] === 0 ? war_ring($r, $now) : war_lead($r, $now);
            }
        }));
    }
    $db->exec("UPDATE `v4_war_asks` SET `state` = 'gone', `answered` = ? WHERE `state` = 'open' AND `until` <= ?", [$now, $now]);
    war_news_out(12);
    $db->exec('DELETE FROM `v4_war_news` WHERE `done` BETWEEN 1 AND ? LIMIT 200', [$now - 14 * 86400]);
    $next = $now + 6 * 3600;
    foreach (['`ends`) FROM `v4_wars` WHERE `state` = \'on\' AND `ends` > 0', '`ends`) - ' . MCC_WAR_LAST . ' FROM `v4_wars` WHERE `state` = \'on\' AND `ends` > 0 AND `bell` = 0', '`until`) FROM `v4_war_asks` WHERE `state` = \'open\'', '`at`) + 60 FROM `v4_war_news` WHERE `done` = 0',
        '`lead_at`) + ' . MCC_WAR_LEAD_EVERY . ' FROM `v4_wars` WHERE `state` = \'on\' AND `ends` > 0 AND `bell` = 1 AND `a_score` <> `b_score` AND `lead` <> IF(`a_score` > `b_score`, \'a\', \'b\')'] as $of) {
        $next = min($next, (int)($db->value("SELECT MIN({$of}") ?? $next));
    }
    $set['engine_war_due'] = (string)max($now + 5, $next);
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_war_due' AND `conf_value` = ?", [$set['engine_war_due'], (string)($now + 30)]);
    $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $db->num_queries - $asked;         // the city's work, not the page's (header.php)
    return true;
}
