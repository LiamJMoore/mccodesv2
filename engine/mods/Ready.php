<?php
declare(strict_types=1);

/**
 * LMCodes: what is ready for a player now, and what comes next. One list, for the home page and for their phone.
 *
 * Only things a player has already tried, or is in, are in it: whoever has never cased a house is not told that they could. Each
 * system says one line about itself, or none: it is ready (and perhaps until when), or it will be at a known time.
 *
 *   ready_add('prowl', ['name' => 'Housebreaking', 'words' => 'You are rested enough for another house.', 'cols' => [...], 'join' => '...', 'lines' => fn (array $r, int $now): array => [...]]);
 *
 * ONE QUERY. 'cols' and 'join' are SQL that goes into the one query that ready_facts() asks, about the row `u` of `users`: columns by
 * name, each a value found by a key or an index that begins with the player's number. {me}, {now} and {today} are filled in. 'lines'
 * gets that row, with everything menu_facts() (MenuMine.php) knows as well, and must cope with every column being null. It returns a
 * list of lines, each:
 *
 *   href, icon, title, text    where one tap goes, and what it says (HTML; e() what a player typed)
 *   at       when it will be ready. 0, or a time that has passed, is ready now
 *   until    when it is too late, or 0      since   when it became ready, if that is known: the newest comes first
 *   weight   how much it presses, on the scale of home_suggestions(); worked out from `until` when it is left out
 *   from     'jail', 'ward', or both ('jail ward'): where it can be done from, besides the street
 *   hide     true: nothing to show or to do, only a sign that what was told is so
 *   tell     what the phone says when the time comes; '' and nothing is said      warn   say it so many seconds before
 *
 * An entry with a 'name' comes round. It then has a switch of its own on app.php, next to the others, and engine/mods/Push.php
 * tells whoever asked. The time is noted when a player leaves, and looked at again before anything is said: a night that was called
 * off, or a player who has been put in hospital since, is no news. Nothing is said that is already one of swift_clocks().
 *
 * Nothing here writes. If the query fails the list is empty, the fault is on the health page, and home is as it was without it.
 */
const MCC_READY_ROWS = 6;                  // lines on home before "more"
const MCC_READY_SOON = 2;                  // of them, kept for what comes next, when there is anything
const MCC_READY_OLD = 21 * 86400;          // ready for longer than this and not taken up: it goes to the bottom
const MCC_READY_FAR = 8 * 86400;           // further off than this is not "next"
/** What home_suggestions() may still suggest to somebody who is locked up or laid up. The rest of its pages turn them away. */
const MCC_READY_INSIDE = ['hospital.php', 'jail.php', 'crystalshop.php', 'phone.php', 'bounties.php', 'daily.php', 'season.php', 'missions.php', 'business.php', 'loanshark.php', 'invest.php', 'pet.php', 'bank.php', 'gym.php'];

// ---------------------------------------------------------------- the registry

/** Add a system to the list. See the top of the file. A file that is loaded before this one may write to $GLOBALS['mcc_ready'][$key] itself. */
function ready_add(string $key, array $about): void
{
    $GLOBALS['mcc_ready'][$key] = $about;
}

/** The entries that come round, as kinds of news a player can choose: key => [title, words, on to begin with]. */
function ready_kinds(): array
{
    $out = [];
    foreach ($GLOBALS['mcc_ready'] ?? [] as $key => $a) {
        if (isset($a['name'])) {
            $out[$key] = [$a['name'], $a['words'], false];
        }
    }
    return $out;
}

/** Everything the entries asked for about a player, and what the menu knows of them, or null. One query, and the menu's if nobody has asked it yet. */
function ready_facts(int $me, ?int $now = null, bool $own = false): ?array
{
    global $db;
    $now ??= time();
    $cols = $joins = [];
    foreach ($GLOBALS['mcc_ready'] ?? [] as $a) {
        foreach ($a['cols'] ?? [] as $name => $sql) {
            $cols[$name] = "{$sql} AS `{$name}`";
        }
        $joins[] = $a['join'] ?? '';
    }
    $sql = 'SELECT `u`.`userid`, `u`.`level`, `u`.`gang`, `u`.`location`, `u`.`energy`, `u`.`maxenergy`, `u`.`brave`, `u`.`maxbrave`, `u`.`jail`, `u`.`hospital`, `u`.`donatordays`, `u`.`course`, `u`.`cdays`, `u`.`job`, (SELECT MAX(`arrives`) FROM `v3_travel` WHERE `userid` = {me}) AS `trip_until`'
        . ($cols ? ', ' . implode(', ', $cols) : '') . ' FROM `users` AS `u` ' . implode(' ', $joins) . ' WHERE `u`.`userid` = {me}';
    $menu = $own ? once('menu_facts', fn (): ?array => menu_facts($me, $now)) : menu_facts($me, $now);
    $mine = $db->row(strtr($sql, ['{me}' => (string)$me, '{now}' => (string)$now, '{today}' => "'" . date('Y-m-d', $now) . "'"]));
    return $mine === null || $menu === null ? null : $mine + $menu;
}

/** Every line there is for a player, as it stands, in no order: those they cannot follow from where they are have been left out. */
function ready_lines(int $me, ?int $now = null, bool $own = false): array
{
    $now ??= time();
    return backstage(function () use ($me, $now, $own): array {
        $r = ready_facts($me, $now, $own);
        if ($r === null) {
            return [];
        }
        $held = (int)$r['hospital'] > 0 ? 'ward' : ((int)$r['jail'] > 0 ? 'jail' : '');
        $trip = (int)$r['trip_until'];
        $out_at = $now + 60 * max((int)$r['hospital'], (int)$r['jail']);
        $out = [];
        foreach ($GLOBALS['mcc_ready'] ?? [] as $key => $a) {
            foreach (backstage(fn (): array => $a['lines']($r, $now), []) as $l) {
                $l += ['key' => $key, 'kind' => $key, 'text' => '', 'at' => 0, 'until' => 0, 'since' => 0, 'from' => '', 'tell' => '', 'warn' => 0, 'hide' => false, 'far' => false];
                $page = (string)strtok($l['href'], '?#');
                if ($trip > $now && !in_array($page, MCC_TRAVEL_PAGES, true)) {              // not before they are off the train
                    if ($l['until'] > 0 && $l['until'] <= $trip) {
                        continue;
                    }
                    $l = ['at' => max($l['at'], $trip), 'far' => true] + $l;
                }
                if ($held !== '' && !str_contains($l['from'], $held)) {                      // not from in here; what begins after they are out is kept for their phone
                    if ($l['at'] <= $out_at) {
                        continue;
                    }
                    $l['far'] = true;
                }
                if (($l['until'] > 0 && $l['until'] <= $now) || !is_file(dirname(__DIR__, 2) . '/' . $page) || city_shut_page($page) !== '') {
                    continue;
                }
                $left = $l['until'] - $now;
                $l['weight'] ??= match (true) {
                    $l['until'] === 0 => $l['since'] > 0 && $l['since'] < $now - MCC_READY_OLD ? 12 : 62,
                    $left < 3 * 3600 => 96,
                    $left < 86400 => 86,
                    default => 72,
                };
                $out[] = $l;
            }
        }
        return $out;
    }, []);
}

/** A line as a clock, in the form of swift_clocks(). */
function ready_note(array $l): array
{
    return ['key' => $l['key'], 'kind' => $l['kind'], 'at' => $l['at'] - $l['warn'], 'text' => html_entity_decode($l['tell'], ENT_QUOTES, 'ISO-8859-1'), 'url' => $l['href'], 'ready' => 1];
}

/** For Push.php: what a player who has just left is waiting for, of the kinds they chose. As swift_clocks(), and only what is still to come. */
function ready_clocks(int $userid, array $kinds, int $now): array
{
    if (!array_intersect($kinds, array_keys(ready_kinds()))) {
        return [];
    }
    $out = [];
    foreach (ready_lines($userid, $now) as $l) {
        if ($l['tell'] !== '' && in_array($l['kind'], $kinds, true) && $l['at'] - $l['warn'] > $now) {
            $out[] = ready_note($l);
        }
    }
    return $out;
}

/**
 * Of clocks from ready_clocks() that have run out: [those that are still true, clocks for what turns out to be later]. A night can be
 * put off, a bar can fill more slowly than was thought, and a second one can be on its way behind the first. One look for all of them.
 */
function ready_still(int $userid, array $clocks, int $now): array
{
    $was = array_flip(array_column($clocks, 'key'));
    $on = $later = [];
    foreach ($clocks ? ready_lines($userid, $now) : [] as $l) {
        $at = $l['at'] - $l['warn'];
        if (!isset($was[$l['key']])) {
            continue;
        }
        if ($at <= $now) {
            $on[$l['key']] = true;
        } elseif ($l['tell'] !== '') {
            $later[] = ready_note($l);
        }
    }
    return [array_values(array_filter($clocks, fn (array $c): bool => isset($on[$c['key']]))), $later];
}

// ---------------------------------------------------------------- pieces for the entries

/** The next midnight, when most days of work begin again. */
function ready_midnight(int $now): int
{
    return (int)strtotime('tomorrow', $now);
}

/** When a player will have so much energy and brave, each in percent of the bar; now, if they have it. By the sums of crons/classes/CronFiveMinute.php. */
function ready_bars(array $r, int $energy, int $brave, int $now): int
{
    $at = $now;
    foreach (['energy' => [$energy, (int)$r['maxenergy'] / ((int)$r['donatordays'] > 0 ? MCC_ENERGY_TURNS_MEMBER : MCC_ENERGY_TURNS)], 'brave' => [$brave, (int)$r['maxbrave'] / 10 + 0.5]] as $bar => [$percent, $step]) {
        $short = (int)ceil((int)$r["max{$bar}"] * $percent / 100) - (int)$r[$bar];
        if ($short > 0 && $step > 0) {
            $at = max($at, $now - $now % 300 + 300 * (int)ceil($short / $step));
        }
    }
    return $at;
}

/** 'at' and 'since' for something that comes round at $free and costs a share of the bars. */
function ready_when(array $r, int $free, int $energy, int $brave, int $now): array
{
    $at = max($free, ready_bars($r, $energy, $brave, $now));
    return $at > $now ? ['at' => $at] : ['at' => 0, 'since' => $free];
}

// ---------------------------------------------------------------- the entries

ready_add('road', [
    'name' => 'The night roads', 'words' => 'Your lorries leave, or you are fit for another night of it.',
    'cols' => ['cv' => '`cp`.`userid`', 'cv_free' => '`cp`.`free_at`', 'cv_run' => '`cp`.`run`', 'cv_wait' => '`cp`.`wait`', 'cv_state' => '`cr`.`state`', 'cv_due' => '`cr`.`due`', 'cv_leaves' => '`cr`.`leaves`'],
    'join' => 'LEFT JOIN `v4_convoy_players` AS `cp` ON `cp`.`userid` = `u`.`userid` LEFT JOIN `v4_convoy_waits` AS `cw` ON `cw`.`id` = `cp`.`wait` AND `cp`.`wait` > 0 LEFT JOIN `v4_convoy_runs` AS `cr` ON `cr`.`id` = IF(`cp`.`run` > 0, `cp`.`run`, `cw`.`run`)',
    'lines' => function (array $r, int $now): array {
        if ($r['cv'] === null) {
            return [];
        }
        $l = ['href' => 'convoy.php', 'icon' => 'car'];
        if ((int)$r['cv_run'] > 0 || (int)$r['cv_wait'] > 0) {
            $mine = (int)$r['cv_run'] > 0;
            return match ($r['cv_state']) {
                'hold' => [$l + ['title' => $mine ? 'Your lorries have been stopped' : 'You have stopped them', 'text' => 'Everybody is looking at you.', 'weight' => 99]],
                'ask' => $mine ? [$l + ['title' => 'Trouble on the road', 'text' => 'They want to know what to do.', 'until' => (int)$r['cv_due'], 'weight' => 98]] : [],
                'plan' => [$l + ['title' => $mine ? 'Your lorries leave' : 'They set out, and you are waiting', 'text' => $mine ? 'You can still change the orders.' : 'Behind a hedge, with a flask.', 'at' => (int)$r['cv_leaves'], 'tell' => $mine ? 'Your lorries are leaving.' : 'They have set out. It should not be long.']],
                'road' => [$l + ['title' => 'On the road', 'hide' => true]],                     // nothing to do about it
                default => [],
            };
        }
        return [$l + ready_when($r, (int)$r['cv_free'], MCC_CONVOY_ENERGY, 0, $now) + ['title' => 'A night on the road', 'text' => 'Something to send, or somebody to wait for.', 'tell' => 'You are fit for another night on the road.']];
    },
]);

ready_add('prowl', [
    'name' => 'Housebreaking', 'words' => 'You are rested enough for another house.',
    'cols' => ['pr' => '`pr`.`userid`', 'pr_last' => '`pr`.`last`', 'pr_on' => "(SELECT MAX(`at`) FROM `v4_prowl_jobs` WHERE `userid` = {me} AND `state` = 'on')"],
    'join' => 'LEFT JOIN `v4_prowl` AS `pr` ON `pr`.`userid` = `u`.`userid`',
    'lines' => function (array $r, int $now): array {
        if ($r['pr'] === null) {
            return [];
        }
        if ((int)$r['pr_on'] > $now - MCC_PROWL_IDLE) {
            return [['href' => 'prowl.php', 'icon' => 'key', 'title' => 'You are in somebody&rsquo;s house', 'text' => 'It would be as well to finish.', 'weight' => 98]];
        }
        return [ready_when($r, (int)$r['pr_last'] > 0 ? (int)$r['pr_last'] + MCC_PROWL_REST : 0, MCC_PROWL_ENERGY, MCC_PROWL_BRAVE, $now)
            + ['href' => 'prowl.php', 'icon' => 'key', 'title' => 'Another house', 'text' => 'Somebody always goes out for the evening.', 'tell' => 'You are rested enough for another house.']];
    },
]);

ready_add('con', [
    'name' => 'The long con', 'words' => 'A new day, and your mark is expecting you.',
    'cols' => ['con' => "(SELECT CONCAT_WS('|', `mark`, `hat`, `state`, `last_day`) FROM `v4_con` WHERE `userid` = {me} AND `state` IN ('on', 'sting') ORDER BY `state` = 'sting' DESC, `last_day`, `id` LIMIT 1)",
        'con_ask' => "(SELECT COUNT(*) FROM `v4_con_parts` AS `pt` INNER JOIN `v4_con` AS `pc` ON `pc`.`id` = `pt`.`con` AND `pc`.`state` = 'on' AND `pc`.`last_day` > {today} - INTERVAL " . MCC_CON_STAY . " DAY WHERE `pt`.`userid` = {me} AND `pt`.`state` = 'asked')"],
    'lines' => function (array $r, int $now): array {
        $out = [];
        if ((int)$r['con_ask'] > 0) {
            $out[] = ['key' => 'con_ask', 'href' => 'con.php', 'icon' => 'mask', 'title' => 'You are wanted for a part', 'text' => 'In somebody else&rsquo;s con. They have written you a name.', 'weight' => 78];
        }
        if ($r['con'] === null) {
            return $out;
        }
        [$mark, $hat, $state, $day] = explode('|', (string)$r['con']);
        $name = e(con_mark($mark, $hat === '1')['short'] ?? 'Your mark');
        if ($state === 'sting') {
            return [...$out, ['href' => 'con.php', 'icon' => 'mask', 'title' => 'This is the afternoon', 'text' => "{$name} is standing there with the money.", 'weight' => 97]];
        }
        $today = $day >= date('Y-m-d', $now);
        $goes = (int)strtotime($day) + MCC_CON_STAY * 86400;                         // as con_tidy()
        return [...$out, ($today ? ['at' => ready_midnight($now)] : ready_when($r, (int)strtotime($day . ' +1 day'), MCC_CON_MEET[0], 0, $now)) + ['href' => 'con.php', 'icon' => 'mask', 'title' => "{$name} is expecting you", 'text' => 'Remember who you said you were.',
            'until' => !$today && $goes - $now < 3 * 86400 ? $goes : 0, 'weight' => 68, 'tell' => 'A new day, and somebody is expecting you.']];
    },
]);

ready_add('case', [
    'name' => 'The Case File', 'words' => 'There is a new case on the board.',
    'cols' => ['cs' => '`cs`.`userid`', 'cs_last' => '`cs`.`last`', 'cs_streak' => '`cs`.`streak`', 'cf_state' => '`cf`.`status`'],
    'join' => 'LEFT JOIN `v4_case_streaks` AS `cs` ON `cs`.`userid` = `u`.`userid` LEFT JOIN `v4_case_files` AS `cf` ON `cf`.`day` = {today} AND `cf`.`userid` = `u`.`userid`',
    'lines' => function (array $r, int $now): array {
        if ($r['cs'] === null && $r['cf_state'] === null) {
            return [];
        }
        $l = ['href' => 'cases.php', 'icon' => 'search', 'from' => 'jail ward'];
        if ((int)$r['cf_state'] !== 0) {
            return [$l + ['title' => 'A new case', 'text' => 'Somebody will have done something by then.', 'at' => ready_midnight($now), 'tell' => 'There is a new case on the board.']];
        }
        $run = $r['cs_last'] === date('Y-m-d', (int)strtotime('yesterday', $now)) ? (int)$r['cs_streak'] : 0;
        return [$l + ['title' => 'Today&rsquo;s case is open', 'text' => $run > 1 ? "{$run} days running, if you name the right one." : 'One accusation. Make it the right one.', 'since' => (int)strtotime('today', $now), 'weight' => $run > 1 ? 66 : 56]];
    },
]);

ready_add('heist', [
    'name' => 'Heists and scores', 'words' => 'You have lain low for long enough.',
    'cols' => ['hp' => '`hp`.`userid`', 'hp_free' => '`hp`.`free_at`', 'hp_report' => '`hp`.`report`', 'hp_state' => '`hh`.`state`', 'sq' => '`sq`.`userid`', 'sq_free' => '`sq`.`free_at`'],
    'join' => 'LEFT JOIN `v4_heist_players` AS `hp` ON `hp`.`userid` = `u`.`userid` LEFT JOIN `v4_heists` AS `hh` ON `hh`.`id` = `hp`.`heist` AND `hp`.`heist` > 0 LEFT JOIN `v4_score_players` AS `sq` ON `sq`.`userid` = `u`.`userid`',
    'lines' => function (array $r, int $now): array {
        $out = [];
        if ($r['hp'] !== null) {
            $l = ['href' => 'heist.php', 'icon' => 'vault'];
            $out[] = $l + match (true) {
                $r['hp_state'] === 'running' => ['title' => 'The job is on', 'text' => 'Somebody has to say which way.', 'weight' => 98],
                $r['hp_state'] === 'lobby' => ['title' => 'Your crew is coming together', 'text' => 'See who has turned up, and what is still missing.', 'weight' => 74],
                (int)$r['hp_report'] > 0 => ['title' => 'How the job went', 'text' => 'And who got what.', 'weight' => 80],
                default => ready_when($r, (int)$r['hp_free'], 0, 20, $now) + ['title' => 'Another heist', 'text' => 'They have stopped looking for you.', 'tell' => 'You can take on another heist.'],
            };
        }
        if ($r['sq'] !== null) {
            $l = ['key' => 'score', 'href' => 'score.php', 'icon' => 'vault'];
            $out[] = $l + match (true) {
                in_array($r['score'], ['night', 'away', 'count'], true) => ['title' => ['night' => 'The score is tonight', 'away' => 'Get away', 'count' => 'The cut'][$r['score']], 'text' => ['night' => 'It is happening now.', 'away' => 'They are behind you.', 'count' => 'Say how it is shared.'][$r['score']], 'weight' => 98],
                $r['score'] === 'plan' => ['title' => 'A score to plan', 'text' => 'The drawings are on the table.', 'weight' => 70],
                (int)$r['score_report'] > 0 => ['title' => 'How the score went', 'text' => 'It is all written down.', 'weight' => 80],
                default => ((int)$r['sq_free'] > $now ? ['at' => (int)$r['sq_free']] : ['since' => (int)$r['sq_free']]) + ['title' => 'Another big score', 'text' => 'Planned over days, and over in one night.', 'tell' => 'You can plan another score.'],
            };
        }
        return $out;
    },
]);

ready_add('court', [
    'name' => 'Your trial', 'words' => 'The court calls your name.',
    'cols' => ['lw_state' => '`lw`.`state`'],
    'join' => 'LEFT JOIN `v4_law` AS `lw` ON `lw`.`userid` = `u`.`userid`',
    'lines' => function (array $r, int $now): array {
        $l = ['href' => 'court.php', 'icon' => 'hall', 'from' => 'jail'];
        $trial = (int)$r['trial_at'];
        return match ($r['lw_state']) {
            'open', 'called' => [$trial > $now && $r['lw_state'] === 'open'
                ? ['from' => 'jail ward', 'title' => 'Your trial', 'text' => 'There is still time to see to the file.', 'at' => $trial, 'tell' => 'The court has called your name.'] + $l
                : $l + ['title' => 'The court has called you', 'text' => 'It waits three days for you, and no longer.', 'until' => max($now + 60, $trial + MCC_LAW_CALLED), 'since' => $trial, 'weight' => 94]],
            'trial', 'guilty' => [$l + ['title' => $r['lw_state'] === 'trial' ? 'You are on trial' : 'You have been found guilty', 'text' => $r['lw_state'] === 'trial' ? 'The jury has not gone home.' : 'The sentence is still to come.', 'weight' => 96]],
            'door' => [['from' => 'jail ward'] + $l + ['title' => 'Somebody is at the door', 'text' => 'They have come to fetch you.', 'weight' => 98]],
            default => [],
        };
    },
]);

ready_add('gang', [
    'name' => 'Your gang', 'words' => 'An operation, a vote or a night over a precinct begins.',
    'cols' => ['oc_last' => '`ox`.`last`', 'go_plan' => '`gx`.`plan`', 'go_least' => 'LEAST(`gx`.`tools`, `gx`.`scout`, `gx`.`away`)',
        'gt_until' => '(SELECT `gt`.`until` FROM `v4_gang_table` AS `gt` WHERE `gt`.`gang` = `u`.`gang` AND `u`.`gang` > 0 AND `gt`.`live` = 1 AND NOT EXISTS (SELECT 1 FROM `v4_gang_says` WHERE `matter` = `gt`.`id` AND `userid` = {me}))',
        'sg' => "(SELECT CONCAT_WS('|', `s`.`id`, `s`.`state`, `s`.`starts`, `s`.`next_at`, `s`.`precinct`, EXISTS (SELECT 1 FROM `v4_siege_men` WHERE `siege` = `s`.`id` AND `userid` = {me})) FROM `v4_sieges` AS `s`
            WHERE `s`.`state` IN ('called', 'on') AND ((`u`.`gang` > 0 AND (`s`.`a` = `u`.`gang` OR `s`.`b` = `u`.`gang`)) OR EXISTS (SELECT 1 FROM `v4_siege_men` WHERE `siege` = `s`.`id` AND `userid` = {me})) ORDER BY `s`.`next_at` LIMIT 1)"],
    'join' => 'LEFT JOIN `v4_op_crew` AS `ox` ON `ox`.`userid` = `u`.`userid` AND `ox`.`live` = 1 LEFT JOIN `v4_gang_ops` AS `gx` ON `gx`.`id` = `ox`.`op` AND `gx`.`live` = 1',
    'lines' => function (array $r, int $now): array {
        $out = [];
        $at = (int)$r['op_at'];
        $job = ['href' => 'yourgang.php?action=crimes', 'icon' => 'users', 'from' => 'jail ward'];
        if ($r['op'] === 'prep') {
            $rest = (int)$r['oc_last'] + MCC_SYN_TURN_WAIT;
            if ($rest <= $now && $at > $now && (int)$r['energy'] >= MCC_SYN_TURN_ENERGY && isset(MCC_SYN_PLANS[$r['go_plan']]) && (int)$r['go_least'] < syn_need(syn_plan((string)$r['go_plan']))) {
                $out[] = $job + ['key' => 'turn', 'title' => 'Your turn at the operation', 'text' => 'Tools, scouting or the way out. Whoever does nothing gets nothing.', 'until' => $at, 'weight' => 76];
            }
            $out[] = $job + ['key' => 'op', 'title' => 'Your gang&rsquo;s operation', 'text' => 'It is that night, ready or not.', 'at' => $at, 'tell' => 'Your gang\'s operation has begun.'];
        } elseif ($r['op'] === 'night') {
            $out[] = $r['op_voted'] === null
                ? $job + ['key' => 'op', 'title' => 'Say how it should go', 'text' => 'The operation is on, and the crew is voting.', 'until' => max($now + 60, $at), 'weight' => 98]
                : $job + ['key' => 'op', 'title' => 'The operation goes on', 'text' => 'The votes are counted then.', 'at' => $at];
        }
        if ($r['gt_until'] !== null) {
            $out[] = ['key' => 'table', 'href' => 'yourgang.php?action=table', 'icon' => 'users', 'title' => 'Something is on the table', 'text' => 'Your gang has to decide, and you have not said a word.', 'until' => (int)$r['gt_until'], 'from' => 'jail ward', 'weight' => (int)$r['gt_until'] < $now + 43200 ? 88 : 72];
        }
        if ($r['hearing'] !== null && $r['voted'] === null && (int)$r['accused'] !== (int)$r['userid']) {
            $out[] = ['key' => 'hearing', 'href' => 'spy.php#hearing', 'icon' => 'hall', 'title' => 'A hearing in your gang', 'text' => 'Somebody is accused. You have a vote.', 'until' => (int)$r['hearing'], 'from' => 'jail ward'];
        }
        if ($r['sg'] !== null) {
            [$id, $state, $starts, $next, $ground, $in] = array_map(fn (string $v): int|string => is_numeric($v) ? (int)$v : $v, explode('|', (string)$r['sg']));
            $place = e(siege_ground((int)$ground)['name']);
            $l = ['key' => 'siege', 'href' => "siege.php?night={$id}", 'icon' => 'swords', 'from' => 'jail ward'];
            if ($state === 'on') {
                $out[] = $in ? $l + ['title' => "The night at {$place}", 'text' => 'This round is over then. Your orders stand until you change them.', 'until' => max($now + 60, $next), 'weight' => 97] : $l + ['title' => "The night at {$place}", 'text' => 'Your gang is out there. You can watch.', 'weight' => 60];
            } elseif ($in) {
                $out[] = $l + ['title' => "It begins at {$place}", 'text' => 'You have a post. See that you know what to do there.', 'at' => $starts, 'tell' => "It begins at {$place}."];
            } else {
                $out[] = ['from' => ''] + $l + ['title' => "Your gang is called to {$place}", 'text' => 'You have not put your name down.', 'until' => $starts];
            }
        }
        return $out;
    },
]);

ready_add('envelope', [
    'lines' => fn (array $r, int $now): array => $r['demand'] === null ? [] : [['href' => 'dirt.php', 'icon' => 'mail', 'title' => 'An envelope on your mat', 'text' => 'Somebody has a picture of you, and a price.', 'until' => (int)$r['demand'], 'weight' => (int)$r['demand'] < $now + 10800 ? 97 : 89, 'from' => 'jail ward']],
]);

ready_add('race', [
    'name' => 'The races', 'words' => 'Ten minutes before a horse of yours runs.',
    'lines' => function (array $r, int $now): array {
        if ($r['race'] === null || (int)$r['race'] < $now - 300) {
            return [];
        }
        $name = (int)$r['horses'] === 1 && trim((string)$r['horse']) !== '' ? e($r['horse']) : 'Your horse';
        return [['href' => 'track.php', 'icon' => 'trophy', 'title' => "{$name} runs", 'text' => 'Entered, fed, and as nervous as you are.', 'at' => (int)$r['race'], 'warn' => 600, 'tell' => 'Your horse runs in ten minutes.']];
    },
]);

ready_add('outfit', [
    'name' => 'Your outfit', 'words' => 'Somebody of yours is back from an errand.',
    'cols' => ['of_next' => "(SELECT MIN(`ends`) FROM `v4_outfit` WHERE `userid` = {me} AND `errand` <> '' AND `ends` > {now})"],
    'lines' => function (array $r, int $now): array {
        $l = ['href' => 'outfit.php', 'icon' => 'users', 'from' => 'jail ward', 'tell' => 'Somebody of yours is back from an errand.'];
        $n = (int)$r['crew_back'];
        return [...($n > 0 ? [$l + ['key' => 'outfit_next', 'title' => $n === 1 ? 'One of yours is back' : "{$n} of yours are back", 'text' => 'With something in a bag, or with a story.', 'weight' => 77]] : []),
            ...($r['of_next'] === null ? [] : [$l + ['key' => 'outfit_next', 'title' => $n > 0 ? 'Another of yours is back' : 'One of yours is back', 'text' => 'From an errand.', 'at' => (int)$r['of_next']]])];
    },
]);

ready_add('tender', [
    'name' => 'Tenders', 'words' => 'The city opens the envelopes on something you bid for.',
    'cols' => ['td_ask' => "(SELECT CONCAT_WS('|', `t`.`id`, `t`.`due`, `t`.`title`) FROM `v4_tender_sides` AS `sd` INNER JOIN `v4_tenders` AS `t` ON `t`.`id` = `sd`.`tender` AND `t`.`firm` = `sd`.`firm` WHERE `sd`.`userid` = {me} AND `t`.`state` = 'work' AND `t`.`due` > {now} AND `t`.`st` LIKE '%\"ask\":\"%' ORDER BY `t`.`due` LIMIT 1)",
        'td_with' => "(SELECT CONCAT_WS('|', `t`.`id`, `t`.`closes`, `t`.`title`) FROM `v4_tender_sides` AS `sd` INNER JOIN `v4_tender_bids` AS `tb` ON `tb`.`id` = `sd`.`bid` AND `tb`.`state` = 'waiting' INNER JOIN `v4_tenders` AS `t` ON `t`.`id` = `sd`.`tender` WHERE `sd`.`userid` = {me} AND `sd`.`said` = 0 AND `t`.`state` = 'open' AND `t`.`closes` > {now} ORDER BY `t`.`closes` LIMIT 1)",
        'td_open' => "(SELECT CONCAT_WS('|', `t`.`id`, `t`.`closes`, `t`.`title`) FROM `v4_tender_sides` AS `sd` INNER JOIN `v4_tenders` AS `t` ON `t`.`id` = `sd`.`tender` WHERE `sd`.`userid` = {me} AND `sd`.`said` = 1 AND `t`.`state` = 'open' AND `t`.`closes` > {now} ORDER BY `t`.`closes` LIMIT 1)",
        'td_shut' => "EXISTS (SELECT 1 FROM `v4_tender_sides` AS `sd` INNER JOIN `v4_tenders` AS `t` ON `t`.`id` = `sd`.`tender` WHERE `sd`.`userid` = {me} AND `sd`.`said` = 1 AND `t`.`closes` BETWEEN {now} - 86400 AND {now})"],
    'lines' => function (array $r, int $now): array {
        $out = [];
        foreach (['td_ask' => ['They want you on the site', 82], 'td_with' => ['You are asked to stand behind an offer', 79], 'td_open' => ['The envelopes are opened', null]] as $k => [$title, $weight]) {
            if ($r[$k] !== null) {
                [$id, $when, $what] = explode('|', (string)$r[$k], 3);
                $out[] = ['key' => $k, 'href' => "tenders.php?t={$id}", 'icon' => 'hammer', 'title' => $title, 'text' => e($what) . '.', 'from' => 'jail ward']
                    + ($weight === null ? ['at' => (int)$when, 'tell' => 'The envelopes are open.'] : ['until' => (int)$when, 'weight' => $weight]);
            }
        }
        if ((int)$r['td_shut'] === 1) {
            $out[] = ['key' => 'td_open', 'href' => 'tenders.php', 'title' => 'Opened', 'from' => 'jail ward', 'hide' => true];
        }
        return $out;
    },
]);

ready_add('shift', [
    'name' => 'Your next shift', 'words' => 'They expect you at work again.',
    'cols' => ['jb' => "(SELECT CONCAT_WS('|', `shift` <> '', `shift_day`, `total`) FROM `v4_career` WHERE `userid` = {me} AND `job` = `u`.`job` LIMIT 1)", 'cb_day' => '`cb`.`day`', 'cb_shifts' => '`cb`.`shifts`', 'cb_drives' => '`cb`.`drives`'],
    'join' => 'LEFT JOIN `v4_cabs` AS `cb` ON `cb`.`userid` = `u`.`userid`',
    'lines' => function (array $r, int $now): array {
        $out = [];
        if ((int)$r['job'] > 0 && $r['jb'] !== null) {
            [$on, $day, $total] = array_map('intval', explode('|', (string)$r['jb']));
            if ($on === 1 || $day < living_day($now) || $total < MCC_CAREER_FREE) {           // one is waiting: home_suggestions() says so
                $out[] = ['href' => 'job.php', 'title' => 'A shift is waiting', 'hide' => true];
            } else {
                $out[] = ['href' => 'job.php', 'icon' => 'briefcase', 'title' => 'Your next shift', 'text' => 'You have done today&rsquo;s.', 'at' => ready_midnight($now), 'tell' => 'They expect you at work.'];
            }
        }
        if ((int)$r['cb_drives'] > 0) {
            $done = $r['cb_day'] === date('Y-m-d', $now) && (int)$r['cb_shifts'] >= MCC_CABSHIFT_DAY;
            $out[] = ['key' => 'cab', 'href' => 'taxi.php', 'icon' => 'car', 'title' => 'A cab to drive', 'text' => 'The keys are on the hook.', 'weight' => 40, 'tell' => 'There is a cab for you again.']
                + ($done ? ['at' => ready_midnight($now)] : ready_when($r, (int)strtotime('today', $now), MCC_CABSHIFT_ENERGY, 0, $now));
        }
        return $out;
    },
]);

ready_add('course', [
    'cols' => ['cd' => 'EXISTS (SELECT 1 FROM `coursesdone` WHERE `userid` = {me})'],
    'lines' => function (array $r, int $now): array {
        $l = ['href' => 'education.php', 'icon' => 'cap', 'from' => 'jail ward'];
        if ((int)$r['course'] > 0 && (int)$r['cdays'] > 0) {
            return [$l + ['title' => 'Your course is finished', 'text' => 'You only have to wait for it. Turning up helps with the examination.', 'at' => (int)strtotime('today +' . (int)$r['cdays'] . ' days', $now)]];
        }
        return (int)$r['course'] === 0 && (int)$r['cd'] > 0 ? [$l + ['title' => 'You are not studying anything', 'text' => 'A course runs by itself while you do other things.', 'weight' => 42]] : [];
    },
]);

ready_add('blackout', [
    'lines' => function (array $r, int $now): array {
        $n = blackout_next();
        if ($n === null || $n['ends'] <= $now) {
            return [];
        }
        $l = ['href' => 'blackout.php', 'icon' => 'moon', 'from' => 'jail ward'];
        return [$n['starts'] > $now ? $l + ['title' => 'The power goes', 'text' => 'All over the city. Find some candles.', 'at' => $n['starts']]
            : $l + ['title' => 'The power is out', 'text' => 'Everybody is out in it.', 'until' => $n['ends'], 'weight' => 99]];
    },
]);

ready_add('night', [
    'cols' => ['nw_free' => '(SELECT `work_at` FROM `v4_nw_players` WHERE `userid` = {me} AND `name_id` > 0)'],
    'lines' => function (array $r, int $now): array {
        $l = ['href' => 'nightwork.php', 'icon' => 'moon'];
        if ($r['night'] !== null) {
            $wait = $r['night'] === 'work' && (int)$r['night_ready'] > $now;
            return [$wait ? $l + ['title' => 'Your contract', 'text' => 'You know enough about them by then.', 'at' => (int)$r['night_ready']]
                : $l + ['title' => 'Your contract', 'text' => $r['night'] === 'choose' ? 'They are at your mercy. Decide.' : 'They are where you thought they would be.', 'until' => (int)$r['night_until']]];
        }
        return (int)$r['nw_free'] === 0 ? [] : [$l + ((int)$r['nw_free'] > $now ? ['at' => (int)$r['nw_free']] : ['since' => (int)$r['nw_free']]) + ['title' => 'Another contract', 'text' => 'Nobody knows your face, so far.']];
    },
]);

ready_add('hunt', [
    'lines' => fn (array $r, int $now): array => $r['hunt'] === null ? [] : [['href' => 'hunter.php', 'icon' => 'crosshair', 'title' => 'Somebody to find', 'text' => 'After that they are over the border.', 'until' => (int)$r['hunt']]],
]);

ready_add('still', [
    'cols' => ['br' => "(SELECT MIN(`laid` + `peak`) FROM `v4_barrels` WHERE `userid` = {me} AND `state` = 'ageing' AND `laid` + `peak` <= {now})"],        // when one will be is not known, and is not given away here
    'lines' => fn (array $r, int $now): array => $r['br'] === null ? [] : [['href' => 'still.php', 'icon' => 'barrel', 'since' => (int)$r['br'], 'weight' => 78]
        + ((int)$r['br'] > $now - 6 * 3600 ? ['title' => 'A barrel is at its best', 'text' => 'From here on it only goes off.'] : ['title' => 'A barrel is going off', 'text' => 'It has had its best. Every hour costs you.'])],
]);

ready_add('press', [
    'lines' => fn (array $r, int $now): array => (int)$r['run_n'] === 0 ? [] : [['href' => 'funny.php', 'icon' => 'news', 'title' => 'The ink is dry', 'text' => number_format((int)$r['run_n']) . ' notes that nobody has seen yet.', 'at' => (int)$r['run_due'], 'since' => (int)$r['run_due'], 'weight' => 73]],
]);

ready_add('money', [
    'cols' => ['iv' => '(SELECT `matures` FROM `v3_investments` WHERE `userid` = {me})'],
    'lines' => fn (array $r, int $now): array => (int)$r['iv'] <= $now ? [] : [['href' => 'invest.php', 'icon' => 'bank', 'title' => 'Your investment matures', 'text' => 'It cannot be hurried.', 'at' => (int)$r['iv'], 'from' => 'jail ward']],
]);

ready_add('train', [
    'lines' => function (array $r, int $now): array {
        $n = rail_slot($now);
        $l = ['href' => 'train.php', 'icon' => 'ticket'];
        if ((int)$r['train'] > 0) {
            $leaves = MCC_RAIL_EPOCH + (int)$r['train'] * MCC_RAIL_SLOT + MCC_RAIL_LOADING;
            return [$leaves > $now ? $l + ['title' => 'Your train leaves', 'text' => 'The Night Mail does not wait.', 'at' => $leaves] : ($now < $leaves + MCC_RAIL_RUN ? $l + ['title' => 'You are on the Night Mail', 'text' => 'It is moving.', 'until' => $leaves + MCC_RAIL_RUN, 'weight' => 98] : [])];
        }
        $leaves = MCC_RAIL_EPOCH + $n * MCC_RAIL_SLOT + MCC_RAIL_LOADING;
        if ($r['rail_free'] === null || (int)$r['level'] < MCC_RAIL_LEVEL) {
            return [];
        }
        return (int)$r['rail_free'] > $now ? [$l + ['title' => 'Another night on the train', 'text' => 'One side of the door or the other.', 'at' => (int)$r['rail_free']]]
            : ($now < $leaves - MCC_RAIL_SHUT ? [$l + ['title' => 'The Night Mail is boarding', 'text' => 'One side of the door or the other.', 'until' => $leaves - MCC_RAIL_SHUT, 'weight' => 64]] : []);
    },
]);

ready_add('evening', [
    'lines' => function (array $r, int $now): array {
        $out = [];
        if ($r['own_ends'] !== null) {
            $out[] = ['href' => 'loft.php', 'icon' => 'cards', 'title' => 'Your evening', 'text' => 'People are coming to your rooms.', 'at' => (int)$r['own_starts'], 'until' => (int)$r['own_ends'], 'weight' => 87];
        }
        if ($r['host_name'] !== null) {
            $out[] = ['href' => 'loft.php?u=' . (int)$r['host'], 'icon' => 'cards', 'title' => e($r['host_name']) . '&rsquo;s evening', 'text' => 'You are asked.', 'at' => (int)$r['starts'], 'until' => (int)$r['ends'], 'weight' => 75];
        }
        return $out;
    },
]);

ready_add('yard', [
    'cols' => ['yd_bell' => '(SELECT `bell` FROM `v4_yard` WHERE `userid` = {me})'],
    'lines' => function (array $r, int $now): array {
        if ((int)$r['jail'] <= 0 || $r['yd_bell'] === null) {
            return [];
        }
        $l = ['href' => 'inside.php', 'icon' => 'bars', 'from' => 'jail'];
        return [(int)$r['yd_bell'] < yard_bell($now) ? $l + ['title' => 'The bell has gone', 'text' => 'Four places to go, and somebody in each of them.', 'weight' => 90] : $l + ['title' => 'The next bell', 'text' => 'Until then you are where you are.', 'at' => (yard_bell($now) + 1) * MCC_YARD_BELL]];
    },
]);

// ---------------------------------------------------------------- the home page

/**
 * What home shows: ['lead' => the one thing most worth doing or null, 'now' => ready, the most pressing first, 'next' => still to come, soonest first].
 * home_suggestions() and the registry in one list, each page once. A line of either has href, icon, title, text, weight; 'do' is what a button says.
 */
function ready_home(array $ir, ?int $now = null): array
{
    $now ??= time();
    $held = (int)$ir['hospital'] > 0 || (int)$ir['jail'] > 0;
    $page = fn (array $l): string => (string)strtok($l['href'], '?#');
    $trip = $GLOBALS['MCC_TRIP'] ?? null;
    $ready = $next = [];
    foreach (ready_lines((int)$ir['userid'], $now, true) as $l) {
        if ($l['hide'] || $l['far']) {
            continue;
        }
        if ($l['at'] <= $now) {
            $ready[] = $l;
        } elseif ($l['at'] < $now + MCC_READY_FAR) {
            $next[] = $l;
        }
    }
    $known = array_flip(array_map($page, [...$ready, ...$next]));
    $full  = count($ready) >= MCC_READY_ROWS - MCC_READY_SOON;                      // with that much to do, nobody needs telling that they could also join a gang
    foreach (home_suggestions($ir) as $s) {
        // the registry says more about a page than a suggestion does; and what is only a count of the day's missions is under "Today"
        if (($held && !in_array($page($s), MCC_READY_INSIDE, true)) || ($full && $s['weight'] <= 20) || ($page($s) === 'missions.php' && !$s['urgent']) || (isset($known[$page($s)]) && !in_array($page($s), ['job.php', 'invest.php'], true))) {
            continue;
        }
        $ready[] = $s + ['at' => 0, 'until' => 0, 'since' => 0];
    }
    usort($ready, fn (array $a, array $b): int => [$b['weight'], $a['until'] ?: PHP_INT_MAX, $b['since']] <=> [$a['weight'], $b['until'] ?: PHP_INT_MAX, $a['since']]);
    if (count($next) < MCC_READY_SOON && !$held && $trip === null) {               // with little under way, the bars are what there is to wait for
        foreach (['energy' => ['Your energy is full', 'gym.php', 'dumbbell', 'For the gym, the streets and fights.', 100, 0], 'brave' => ['Your brave is full', 'criminal.php', 'mask', 'For crimes.', 0, 100]] as [$title, $href, $icon, $text, $e, $b]) {
            $at = ready_bars($ir, $e, $b, $now);
            if ($at > $now) {
                $next[] = ['href' => $href, 'icon' => $icon, 'title' => $title, 'text' => $text, 'at' => $at];
            }
        }
    }
    usort($next, fn (array $a, array $b): int => $a['at'] <=> $b['at']);
    $lead = array_shift($ready);
    if (($lead['until'] ?? 0) > $now) {
        $lead['text'] .= ' Until ' . ready_clock($lead['until'], $now) . '.';
    }
    return ['lead' => $lead === null ? null : $lead + ['do' => 'Go there'], 'now' => $ready, 'next' => $next];
}

/** A moment, as short as it can be said: 21:40 today, Fri 21:40 within a week, 12 Mar after that. */
function ready_clock(int $at, int $now): string
{
    return date($at < ready_midnight($now) || $at - $now < 6 * 3600 ? 'H:i' : ($at - $now < 6 * 86400 ? 'D H:i' : 'j M'), $at);
}

/** How long that is from now. Under an hour it runs, and the page is drawn afresh when it is over. */
function ready_left(int $at, int $now): string
{
    $s = max(1, $at - $now);
    return $s < 3600 ? "<time data-left='{$s}' data-reload>" . intdiv($s, 60) . ':' . sprintf('%02d', $s % 60) . '</time>'
        : ($s < 36 * 3600 ? intdiv($s, 3600) . 'h' . ($s < 10 * 3600 && $s % 3600 >= 60 ? ' ' . intdiv($s % 3600, 60) . 'm' : '') : (int)round($s / 86400) . ' days');
}

/** The strip: "Ready now", "Comes next", and the rest behind "more". '' when there is nothing in either. */
function ready_html(array $home, ?int $now = null): string
{
    $now ??= time();
    $soon = min(count($home['next']), max(MCC_READY_SOON, MCC_READY_ROWS - count($home['now'])));
    $first = array_slice($home['now'], 0, MCC_READY_ROWS - $soon);
    $later = array_slice($home['next'], 0, $soon);
    $row = fn (array $l): string => "<a href='" . $l['href'] . "'>" . ui_icon($l['icon'], 20) . "<span><b>{$l['title']}</b><small>{$l['text']}</small></span>"
        . ($l['at'] > $now ? '<em><b>' . ready_clock($l['at'], $now) . '</b><i>' . ready_left($l['at'], $now) . '</i></em>' : (($l['until'] ?? 0) > $now ? "<em class='till'><b>until " . ready_clock($l['until'], $now) . '</b><i>' . ready_left($l['until'], $now) . '</i></em>' : '')) . '</a>';
    $rows = fn (array $of): string => implode('', array_map($row, $of));
    $rest = [...array_slice($home['now'], count($first)), ...array_slice($home['next'], count($later))];
    $out = ($first ? "<section><h3>Ready now</h3>{$rows($first)}</section>" : '') . ($later ? "<section class='soon'><h3>Comes next</h3>{$rows($later)}</section>" : '')
        . ($rest ? "<details id='ready-more'><summary>" . count($rest) . ' more</summary><div>' . $rows($rest) . '</div></details>' : '');
    return $out === '' ? '' : "<nav class='next' aria-label='What is ready, and what comes next'>{$out}</nav>";
}
