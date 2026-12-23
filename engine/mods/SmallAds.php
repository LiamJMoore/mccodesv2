<?php
declare(strict_types=1);

/**
 * LMCodes: small ads in the daily paper. A line of text, a kind, a few days, paid when it is placed.
 *
 * An ad is plain text, cleaned by text_clean() and printed by text_show(). A reader can report one: it goes to staff with the other
 * reports. Editors (paper_editor()) and staff can take one out, and then it is gone from the back numbers too. When the writer
 * takes their own back it stops running and is still in the papers it was in. Nothing is refunded.
 */
const MCC_ADS_KINDS = ['sell' => 'For sale', 'buy' => 'Wanted', 'work' => 'Work', 'gang' => 'Gangs', 'word' => 'Personal'];
const MCC_ADS_PRICES = [1 => 400, 3 => 1100, 7 => 2200];          // days => what it costs: guesses, small on purpose
const MCC_ADS_LEAST = 8;                   // characters
const MCC_ADS_MOST = 120;
const MCC_ADS_RUNNING = 2;                 // for one player at a time
const MCC_ADS_DAY = 3;                     // placed by one player in 24 hours
const MCC_ADS_LEVEL = 3;
const MCC_ADS_PAGE = 60;                   // on the page, at most

/** Why this player cannot place an ad at all, or null. The same people are kept out as from chat. */
function ads_bar(array $ir): ?string
{
    return match (true) {
        (int)($ir['forumban'] ?? 0) > 0 || chat_barred(chat_player((int)$ir['userid'])) !== null => 'You are banned from writing to other players, so the paper cannot take anything from you.',
        (int)$ir['level'] < MCC_ADS_LEVEL => 'The paper takes ads from level ' . MCC_ADS_LEVEL . '.',
        default => null,
    };
}

/** Place one and pay for it. $text as typed. Null when it is in, or why not. */
function ads_place(array $ir, string $kind, string $text, int $days): ?string
{
    global $db;
    $me = (int)$ir['userid'];
    $text = text_clean($text);
    $n = text_length($text);
    $why = ads_bar($ir) ?? match (true) {
        !isset(MCC_ADS_KINDS[$kind]) => 'Say what kind of ad it is.',
        !isset(MCC_ADS_PRICES[$days]) => 'Say how long it is to run.',
        $n < MCC_ADS_LEAST => 'It needs at least ' . MCC_ADS_LEAST . ' characters.',
        $n > MCC_ADS_MOST || strlen($text) > 600 => "That is {$n} characters. An ad is one line: " . MCC_ADS_MOST . ' at most.',
        default => null,
    };
    return $why ?? $db->transaction(function () use ($db, $me, $kind, $text, $days): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$me]);             // one at a time for one player
        $now = time();
        $r = $db->row("SELECT COALESCE(SUM(`state` = 'on' AND `ends` > ?), 0) AS `running`, COALESCE(SUM(`placed` > ?), 0) AS `today` FROM `v4_small_ads` WHERE `userid` = ?", [$now, $now - 86400, $me]);
        if ((int)$r['running'] >= MCC_ADS_RUNNING) {
            return 'You have ' . MCC_ADS_RUNNING . ' ads running. Wait for one to finish, or take one back.';
        }
        if ((int)$r['today'] >= MCC_ADS_DAY) {
            return 'That is ' . MCC_ADS_DAY . ' in one day. The desk opens for you again tomorrow.';
        }
        if (!wallet_take($me, 'money', MCC_ADS_PRICES[$days])) {
            return 'You do not have ' . money_formatter(MCC_ADS_PRICES[$days]) . ' on you.';
        }
        $db->insert('v4_small_ads', ['userid' => $me, 'kind' => $kind, 'text' => $text, 'paid' => MCC_ADS_PRICES[$days], 'placed' => $now, 'ends' => $now + $days * 86400]);
        return null;
    });
}

/** The ads that ran between two moments, newest first, with their writers. One query. */
function ads_running(int $from, int $to, int $limit = MCC_ADS_PAGE): array
{
    global $db;
    return $db->all("SELECT `a`.*, `u`.`username` FROM `v4_small_ads` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` WHERE `a`.`state` = 'on' AND `a`.`ends` > ? AND `a`.`placed` < ? AND `u`.`fedjail` = 0 ORDER BY `a`.`id` DESC LIMIT " . max(1, $limit), [$from, $to]);
}

/** Take your own back. */
function ads_withdraw(int $userid, int $id): bool
{
    global $db;
    return $db->exec("UPDATE `v4_small_ads` SET `ends` = ? WHERE `id` = ? AND `userid` = ? AND `state` = 'on' AND `ends` > ?", [time(), $id, $userid, time()]) === 1;
}

/** An editor or staff takes one out, everywhere. The writer is told. Check paper_editor() first. */
function ads_pull(int $by, int $id): bool
{
    global $db;
    return $db->transaction(function () use ($db, $by, $id): bool {
        $a = $db->row("SELECT `userid`, `text` FROM `v4_small_ads` WHERE `id` = ? AND `state` = 'on' FOR UPDATE", [$id]);
        if ($a === null) {
            return false;
        }
        $db->exec("UPDATE `v4_small_ads` SET `state` = 'pulled', `pulled_by` = ? WHERE `id` = ?", [$by, $id]);
        event_add((int)$a['userid'], 'The paper has taken out your small ad: ' . text_show($a['text']));
        return true;
    });
}

/** Pass one to staff. False if it is gone, it is their own, or they have done it before. */
function ads_report(int $userid, int $id): bool
{
    global $db;
    $a = $db->row("SELECT `userid`, `text` FROM `v4_small_ads` WHERE `id` = ? AND `state` = 'on'", [$id]);
    return $a !== null && (int)$a['userid'] !== $userid && talk_report('ad', $id, $userid, (int)$a['userid'], "Small ad {$id} (newspaper.php?see=ads): {$a['text']}");
}
