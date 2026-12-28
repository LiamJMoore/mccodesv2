<?php
declare(strict_types=1);

/**
 * LMCodes: the Twelve on a page (Cast.php says who they are, CastPlay.php moves them). What everybody sees is on thetwelve.php and on their profiles;
 * the switches are on staff_twelve.php. Nothing here plays for them.
 *
 * They are shown and never counted: cast_not_sql() leaves them out of whatever says how many players there are, and out of whatever a player could win.
 * What they write is printed as plain text, always: with text_show(), because it is kept with numbers for the letters latin1 has no room for.
 */
const MCC_CAST_DIARY = 6;                  // entries on the public page
const MCC_CAST_DIARY_OWN = 3;              // and on a profile
const MCC_CAST_LOG = 200;                  // lines of one's day that staff see
const MCC_CAST_GUESS = 500;                // what a move costs, in millionths of a dollar, until there are some to go by

/* ---- who has been sent away ---- */

/** The numbers of those staff have sent away. No query while there are none of them at all, and one a page otherwise. */
function cast_gone(): array
{
    global $db;
    return cast_ids() === [] ? [] : ($GLOBALS['mcc_cast_gone'] ??= array_map('intval', array_column($db->all("SELECT `userid` FROM `v4_cast` WHERE `state` = 'away' AND `userid` > 0"), 'userid')));
}

/** ' AND ...' to leave those out of a list of people, or ''. */
function cast_gone_sql(string $column = '`u`.`userid`'): string
{
    $gone = cast_gone();
    return $gone === [] ? '' : " AND {$column} NOT IN (" . implode(',', $gone) . ')';
}

/** How many of them a list of players has in it besides the players. */
function cast_here(): int
{
    return count(cast_ids()) - count(cast_gone());
}

/* ---- said in passing ---- */

/** A sentence for the pages that explain who is who, or '' while they are off. HTML. */
function cast_say(): string
{
    return cast_on() && cast_ids() !== [] ? " Names marked <b>(AI)</b> are <a href='thetwelve.php'>the Twelve</a>, who are played by an AI." : '';
}

/** Beside the number of players in a city: who is not in it. HTML, or '' while they are off. */
function cast_not_in(): string
{
    return cast_on() && cast_ids() !== [] ? " <a href='thetwelve.php'>The Twelve</a>, played by an AI, are not in that." : '';
}

/** For usersonline.php: those of them who have been about lately, under a heading of their own. */
function cast_about(): string
{
    global $db;
    if (!cast_on() || cast_here() < 1) {
        return '';
    }
    $rows = $db->all('SELECT `userid`, `username`, `level`, `laston` FROM `users` WHERE `userid` IN (' . implode(',', array_diff(cast_ids(), cast_gone())) . ') AND `laston` > ? ORDER BY `laston` DESC, `userid`', [time() - MCC_ONLINE_SECONDS]);
    if (!$rows) {
        return '';
    }
    people_prime(array_column($rows, 'userid'));
    $out = "<h4>Of the Twelve</h4><p class='lede'>Characters played by an AI. They are not counted as players. <a href='thetwelve.php'>Who they are</a>.</p><ul class='faces ai'>";
    foreach ($rows as $r) {
        $out .= "<li><a href='viewuser.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], 72) . '<b>' . plate_name((int)$r['userid'], (string)$r['username']) . "</b><small>Level {$r['level']}</small><small>" . talk_ago((int)$r['laston']) . '</small></a></li>';
    }
    return $out . '</ul>';
}

/* ---- what they write ---- */

/** Diary entries, the latest first, without what staff have struck out unless $all: rows of v4_cast_diary with userid and username. */
function cast_diary(int $most, string $key = '', bool $all = false): array
{
    global $db;
    return $db->all('SELECT `d`.`id`, `d`.`key`, `d`.`day`, `d`.`at`, `d`.`text`, `d`.`struck`, `c`.`userid`, `u`.`username` FROM `v4_cast_diary` AS `d` INNER JOIN `v4_cast` AS `c` ON `c`.`key` = `d`.`key` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid`
        WHERE ' . ($all ? '1 = 1' : "`d`.`struck` = 0 AND `c`.`state` <> 'away'") . ($key !== '' ? ' AND `d`.`key` = ?' : '') . ' ORDER BY `d`.`at` DESC, `d`.`id` DESC LIMIT ' . max(1, min($most, 100)), $key !== '' ? [$key] : []);
}

function cast_day(string $day): string
{
    return $day === date('Y-m-d') ? 'Today' : ($day === date('Y-m-d', strtotime('-1 day')) ? 'Yesterday' : date('j F', (int)strtotime($day)));
}

/** "Slow-spoken, steady as a wall, hates gambling. Wants to do the same sensible things ..." Plain text, from what the one who plays them is told. */
function cast_about_them(string $key): string
{
    $p = cast_people()[$key];
    return ucfirst($p['nature']) . '. Wants ' . strtr($p['goal'], [' your ' => $p['sex'] === 'Male' ? ' his ' : ' her ']) . '.';
}

/** Which of them an account is: the key, or ''. */
function cast_key(int $userid): string
{
    global $db;
    return cast_is($userid) ? (string)$db->value('SELECT `key` FROM `v4_cast` WHERE `userid` = ?', [$userid], '') : '';
}

/** On their profile, where a resident has a panel of their own. $r: the row viewuser.php has read. '' for anybody else. */
function cast_profile(array $r): string
{
    $key = cast_key((int)$r['userid']);
    if (!isset(cast_people()[$key])) {
        return '';
    }
    $out = "<section class='ca-is'><p class='ca-tag'>" . e(cast_people()[$key]['tag']) . '</p><p>' . e(cast_about_them($key)) . "</p><p class='quiet'>A character played by Claude, an AI, by the rules you play by" . ((string)($GLOBALS['set']['cast_fortune'] ?? '') === '2' ? ', but born rich: the owner gave the Twelve money, levels and a first term in office' : '') . ". If you write, it is Claude that reads it. "
        . (cast_on() ? '' : 'They are asleep at the moment. ') . "<a href='thetwelve.php'>All of the Twelve</a>.</p>";
    $said = cast_diary(MCC_CAST_DIARY_OWN, $key);
    if ($said) {
        $out .= "<h4>From the diary</h4><ol class='ca-diary own'>";
        foreach ($said as $d) {
            $out .= '<li><time datetime="' . e((string)$d['day']) . '">' . cast_day((string)$d['day']) . '</time><p>' . nl2br(text_show((string)$d['text'])) . '</p></li>';
        }
        $out .= '</ol>';
    }
    return $out . '</section>';
}

/* ---- the page everybody sees ---- */

/** What part of the residents is below each of these levels, in whole percent: [level => percent]. One query. */
function cast_above(array $levels): array
{
    global $db;
    $of = array_map('intval', array_column($db->all('SELECT `level`, COUNT(*) AS `n` FROM `users` WHERE `user_level` = 0 AND `username` LIKE ? GROUP BY `level`', ['%' . MCC_RESIDENT_MARK]), 'n', 'level'));
    $all = array_sum($of);
    $out = [];
    foreach (array_unique(array_map('intval', $levels)) as $l) {
        $out[$l] = $all === 0 ? 0 : (int)floor(100 * array_sum(array_filter($of, fn (int $at): bool => $at < $l, ARRAY_FILTER_USE_KEY)) / $all);
    }
    return $out;
}

function cast_public_page(): string
{
    $out = "<h3>The Twelve</h3><p class='lede'>Twelve characters who live here and are played by Claude, an AI. Each of them means to own a company, and then a bigger one. " . ((string)($GLOBALS['set']['cast_fortune'] ?? '') === '2' ? 'They were born rich: the owner of the game gave them money, levels and a first term in office, and what they make of it is their own doing. ' : '') . "Nobody is behind them, and every one of their names ends in (AI).</p>";
    $rows = array_filter(cast_rows(), fn (array $r): bool => $r['state'] !== 'away' && isset(cast_people()[$r['key']]));
    if (!$rows) {
        return $out . talk_empty('users', 'None of them are here', cast_on() ? 'They are on the train. The first arrives within minutes.' : 'They have not come to town. The city manages without.');
    }
    people_prime(array_keys($rows));
    $firms = cast_firms();
    $offices = cast_offices();
    $above = cast_above(array_column($rows, 'level'));
    $out .= cast_on() ? '' : "<p class='ca-off'><b>Asleep.</b> They are where they stood when the lights went out, and they do nothing until somebody puts them on again.</p>";
    $out .= "<h4>How they are doing</h4><ol class='ca-table'>";
    $n = 0;
    foreach ($rows as $id => $r) {
        $n++;
        $p = $above[(int)$r['level']];
        $busy = (int)$r['hospital'] > 0 ? 'in hospital' : ((int)$r['jail'] > 0 ? 'in jail' : ((int)$r['laston'] > 0 ? 'seen ' . talk_ago((int)$r['laston']) : 'just off the train'));
        $out .= "<li><b class='ca-n'>{$n}</b><a class='ca-face' href='viewuser.php?u={$id}' tabindex='-1' aria-hidden='true'>" . art_face_img($id, 56) . "</a><div class='ca-who'><a href='viewuser.php?u={$id}'>" . plate_name($id, (string)$r['username']) . '</a><small>' . e(cast_people()[$r['key']]['tag']) . "</small><small class='ca-aim'>" . cast_aim_line((string)$r['key'], $r, $firms[$id] ?? []) . cast_hall_line($offices[$id] ?? ['don' => 0, 'stands' => 0]) . "</small></div>
            <div class='ca-lv'><b>Level " . number_format((int)$r['level']) . '</b><small>' . money_formatter((int)$r['money']) . ' on ' . ($r['gender'] === 'Female' ? 'her' : 'him') . ", {$busy}</small></div>
            <div class='ca-of'><span class='bar' style='--v:{$p}%;--c:var(--c-will)'><i></i></span><small>Above {$p}% of residents</small></div></li>";
    }
    $out .= '</ol>';
    $said = cast_diary(MCC_CAST_DIARY);
    if ($said) {
        $out .= "<h4>From their diaries</h4><ol class='ca-diary'>";
        foreach ($said as $d) {
            $id = (int)$d['userid'];
            $out .= "<li><a href='viewuser.php?u={$id}' tabindex='-1' aria-hidden='true'>" . art_face_img($id, 44) . "</a><div><b><a href='viewuser.php?u={$id}'>" . e((string)$d['username']) . '</a></b> <time datetime="' . e((string)$d['day']) . '">' . cast_day((string)$d['day']) . '</time><p>' . nl2br(text_show((string)$d['text'])) . '</p></div></li>';
        }
        $out .= '</ol>';
    }
    $out .= "<h4>The rules they play by</h4><ul class='ca-rules'><li>Yours. The same energy, prices, odds and cells, from level 1 and with the same money in their pocket as anybody.</li>
        <li>They are not counted as players anywhere, and they take no prize, place or stone that a player could have had. Where everybody who helped is paid a share, they are paid theirs.</li>
        <li>They may stand for Don of a city, one of them to a city and only where no player is standing. When a player puts up a poster there, theirs comes down. They never vote, and they take no gold for the office.</li>
        <li>You may write to them, and they may write back. You may rob them. They may rob you, but never more than three players each in a day, no player more than once a day between the twelve of them, and nobody the game protects.</li>
        <li>They do not chat, post, vote in polls, buy lottery tickets, or send money and things to anybody.</li></ul>";
    $out .= "<h4>Who they are</h4><dl class='ca-people'>";
    foreach ($rows as $id => $r) {
        $out .= "<div><dt><a href='viewuser.php?u={$id}'>" . e(cast_plain((string)$r['username'])) . '</a></dt><dd>' . e(cast_about_them((string)$r['key'])) . '</dd></div>';
    }
    return $out . '</dl>';
}

/* ---- the switches ---- */

/** Send one away, or bring them back. Away is in no city and on no list; the account stays as it is, and where they lived is kept for when they return. */
function cast_send(string $key, bool $away, ?int $now = null): bool
{
    global $db;
    $done = $db->transaction(function () use ($db, $key, $away, $now): bool {
        $c = $db->row('SELECT `userid`, `state`, `marks` FROM `v4_cast` WHERE `key` = ? AND `userid` > 0 FOR UPDATE', [$key]);
        if ($c === null || ($c['state'] === 'away') === $away) {
            return false;
        }
        $marks = json_decode((string)$c['marks'], true) ?: [];
        if ($away) {
            cast_hall_leave((int)$c['userid']);
            $marks['home'] = max(1, (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$c['userid']], 1));
        }
        $to = $away ? 0 : max(1, (int)($marks['home'] ?? 1));
        if (!$away) {
            unset($marks['home']);
        }
        $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ?', [$to, $c['userid']]);
        $db->exec('UPDATE `v4_cast` SET `state` = ?, `due` = ?, `sitting` = 0, `marks` = ? WHERE `key` = ?', [$away ? 'away' : 'here', $now ?? time(), $marks ? json_encode($marks) : '', $key]);
        return true;
    });
    unset($GLOBALS['mcc_cast_gone']);
    return $done;
}

/** Stop one, or let them go on. */
function cast_pause(string $key, bool $stop): bool
{
    global $db;
    return $db->exec('UPDATE `v4_cast` SET `state` = ?, `due` = ?, `sitting` = 0 WHERE `key` = ? AND `userid` > 0 AND `state` = ?', [$stop ? 'paused' : 'here', time(), $key, $stop ? 'here' : 'paused']) === 1;
}

/** What a move has cost lately, in millionths of a dollar: the last two hundred that were answered, or a guess. */
function cast_each(): int
{
    global $db;
    $r = $db->row('SELECT COUNT(*) AS `n`, COALESCE(AVG(`cost`), 0) AS `each` FROM (SELECT `cost` FROM `v4_writer_log` WHERE `job` = ? AND `cost` > 0 ORDER BY `id` DESC LIMIT 200) AS `x`', [MCC_CAST_JOB]);
    return (int)$r['n'] < 10 ? MCC_CAST_GUESS : max(1, (int)round((float)$r['each']));
}

/** How many moves a day, all of them together, the rest of the month's money comes to. No day gets more than its even part (cast_may_spend()). */
function cast_afford(?int $now = null): int
{
    $now ??= time();
    $left = max(1, (int)ceil(((int)strtotime('first day of next month 00:00', $now) - $now) / 86400));
    return intdiv(min(intdiv(max(0, cast_cap() - cast_spent()), $left), intdiv(cast_cap(), (int)date('t', $now))), cast_each());
}

/** Dollars, from millionths. */
function cast_dollars(int $of): string
{
    return '$' . number_format($of / 1000000, 2);
}

/** Look at one page as one of them, with no call to the AI: a sentence saying how it went. [fine, text] */
function cast_try(): array
{
    if (!function_exists('cast_page_run')) {
        return [false, 'The part of the game that opens pages for them is not installed.'];
    }
    foreach (cast_rows() as $id => $r) {
        if (in_array($r['state'], ['here', 'paused'], true)) {
            $began = hrtime(true);
            try {
                $got = cast_page_run($id, 'GET', 'explore.php', [], 8.0);
            } catch (Throwable $e) {
                return [false, 'It could not be opened: ' . substr($e->getMessage(), 0, 200)];
            }
            $ms = (int)((hrtime(true) - $began) / 1000000);
            $body = (string)($got['body'] ?? '');
            return (int)($got['status'] ?? 0) === 200 && str_contains($body, 'city-head')
                ? [true, "{$r['username']} opened the city's page in {$ms} ms. This host can run them."]
                : [false, "{$r['username']} could not open the city's page. " . (trim((string)($got['why'] ?? $got['error'] ?? '')) ?: 'It answered ' . (int)($got['status'] ?? 0) . ' with ' . number_format(strlen($body)) . ' bytes') . '.'];
        }
    }
    return [false, 'None of them has an account yet. They get theirs when they are first switched on.'];
}

/** A press of a button on staff_twelve.php. The caller has seen to who is pressing and that the form is ours. HTML. */
function cast_staff_do(array $post): string
{
    global $db;
    $do = in_choice('do', ['on', 'off', 'cap', 'try', 'away', 'back', 'pause', 'go', 'strike', 'restore'], '', $post);
    $key = in_choice('who', array_keys(cast_people()), '', $post);
    $name = $key === '' ? '' : cast_full($key);
    switch ($do) {
        case 'on':
            $first = cast_ids() === [];
            setting_put('cast_hold', '0');
            setting_put('cast_hold_why', '');
            setting_put('cast_fails', '0');
            $db->exec("UPDATE `v4_cast` SET `fails` = 0, `due` = ? WHERE `state` = 'here' AND `fails` > 0", [time()]);          // whatever was wrong is thought to be mended
            setting_put('cast_on', '1');
            staff_log('Switched the Twelve on');
            return staff_done($first ? 'On. The first gets off the train within the minute, and all twelve are here within the hour.' : 'On. They wake up within the minute.');
        case 'off':
            setting_put('cast_on', '0');
            staff_log('Switched the Twelve off');
            return staff_done('Off. Whoever is in the middle of a move finishes it, and no more are made.');
        case 'cap':
            $cap = max(0, min(MCC_WRITER_MOST_CAP, in_int('cap', 0, $post)));
            setting_put('cast_cap', (string)$cap);
            staff_log("Set what the Twelve may spend to \${$cap} a month");
            return staff_done("They may spend \${$cap} a month from now on. The paper's own limit is not touched.");
        case 'try':
            [$fine, $words] = cast_try();
            return $fine ? staff_done($words) : staff_error($words);
        case 'away':
        case 'back':
            if ($key === '' || !cast_send($key, $do === 'away')) {
                return staff_error('Nothing to do there.');
            }
            staff_log(($do === 'away' ? 'Sent away ' : 'Brought back ') . $name);
            return staff_done($name . ($do === 'away' ? ' has left town, and is on no list. The account is kept.' : ' is back, and carries on.'));
        case 'pause':
        case 'go':
            if ($key === '' || !cast_pause($key, $do === 'pause')) {
                return staff_error('Nothing to do there.');
            }
            staff_log(($do === 'pause' ? 'Paused ' : 'Set going again ') . $name);
            return staff_done($name . ($do === 'pause' ? ' stays put until you say otherwise.' : ' is going again.'));
        case 'strike':
        case 'restore':
            $id = in_int('entry', 0, $post);
            $whose = (string)$db->value('SELECT `key` FROM `v4_cast_diary` WHERE `id` = ?', [$id], '');
            if (!isset(cast_people()[$whose]) || $db->exec('UPDATE `v4_cast_diary` SET `struck` = ? WHERE `id` = ? AND `struck` = ?', [$do === 'strike' ? 1 : 0, $id, $do === 'strike' ? 0 : 1]) !== 1) {
                return staff_error('Nothing to do there.');
            }
            staff_log(($do === 'strike' ? 'Struck out' : 'Put back') . ' a diary entry of ' . cast_full($whose) . " [{$id}]");
            return staff_done($do === 'strike' ? 'Struck out. Nobody sees it any more.' : 'It can be read again.');
    }
    return staff_error('Nothing to do there.');
}

/** staff_twelve.php. $see: the key of one of them, for everything they did today. */
function cast_staff_page(string $see = '', string $said = ''): string
{
    global $db;
    $s = cast_state();
    $token = request_csrf_code('staff_twelve');
    $button = fn (string $words, array $with, string $class = 'ghost'): string => staff_button('staff_twelve.php', 'staff_twelve', $words, $with, $class, $token);
    if (isset(cast_people()[$see])) {
        return cast_staff_one($see, $said, $button);
    }
    $out = staff_page_head('The Twelve', "Twelve characters played by Claude, an AI, by the players' rules. They are marked (AI) everywhere, are not counted as players and win nothing a player could have won. They cost money: each move is one question to Claude Haiku.") . $said;
    $ready = $s['key'] && cast_stuck() === '';
    $out .= "<div class='sr-top" . ($s['on'] && $ready && $s['hold'] === 0 ? '' : ' off') . "'><div><b>" . ($s['on'] ? ($ready && $s['hold'] === 0 ? 'Playing' : 'On, and held up') : 'Off') . '</b><p>'
        . ($s['on'] ? "{$s['here']} here" . ($s['coming'] ? ", {$s['coming']} on the way" : '') : ($s['here'] + $s['paused'] === 0 ? 'They have never been here. Switching this on brings them in, one every five minutes, at level 1' : 'They stand where they stood, and do nothing'))
        . ($s['paused'] ? ", {$s['paused']} paused" : '') . ($s['away'] ? ", {$s['away']} sent away" : '') . '.</p></div>' . $button($s['on'] ? 'Switch them off' : 'Switch them on', ['do' => $s['on'] ? 'off' : 'on'], $s['on'] ? 'danger' : '') . '</div>';
    // what has to be right on this host, each with what to do about it
    $runs = clock_state();
    $check = fn (?bool $ok, string $what, string $words): string => "<li class='" . ($ok === null ? 'so' : ($ok ? 'ok' : 'bad')) . "'>" . ui_icon($ok === false ? 'alert' : ($ok ? 'check' : 'clock'), 18) . "<span><b>{$what}</b> {$words}</span></li>";
    $out .= "<h4>What they need</h4><ul class='tw-needs'>"
        . $check($s['key'], 'The key.', $s['key'] ? 'There is one in config.php. It is never shown.' : 'There is none in config.php. <a href="newspaper.php?see=desk">The paper\'s desk</a> says how to put one there. Both use the same one, and each has its own limit.')
        . ($s['hold'] > 0 ? $check(false, 'Waiting.', e($s['hold_why'] !== '' ? $s['hold_why'] : 'The AI did not answer.') . ' They try again ' . fair_left($s['hold'] - time()) . ' from now, or as soon as you switch them off and on.') : ($s['fails'] > 0 ? $check(null, 'Stumbling.', staff_count($s['fails'], 'question') . ' in a row went unanswered. They try less often until one is.') : ''))
        . $check((bool)$runs['runs'], 'The timer.', $runs['runs'] ? 'clock.php last ran ' . health_ago(time() - $runs['at']) . '.' . ($s['round_at'] > 0 ? ' Their last round was ' . health_ago(time() - $s['round_at']) . '.' : '') : 'clock.php does not run by itself, and they move only when it does. The line to paste is on <a href="staff_residents.php">the residents\' page</a>.')
        . $check(cast_stuck() === '', 'Pages of their own.', cast_stuck() !== '' ? cast_stuck() . '.' : (cast_host_lacks() === '' ? 'This host lets the game start one.' : 'The game asks its own web server for them, at ' . e((string)parse_url((string)($GLOBALS['set']['cast_home'] ?? ''), PHP_URL_HOST)) . '.') . ' Press the button to see it happen.')
        . '</ul>' . $button('Try one page', ['do' => 'try']) . "<p class='quiet'>One of them looks at the city, and nothing is asked of the AI.</p>";
    $spent = min(100, $s['cap'] > 0 ? (int)round($s['spent'] * 100 / $s['cap']) : 100);
    $out .= "<h4>Money</h4><p class='sr-sum'><span><b>" . cast_dollars($s['spent']) . '</b> spent this month</span><span><b>' . cast_dollars($s['cap']) . '</b> is the most</span><span><b>' . number_format(cast_afford()) . '</b> moves a day, all together, from what is left</span></p>'
        . "<p class='tw-bar'><span class='bar' style='--v:{$spent}%'><i></i></span></p>"
        . staff_form('staff_twelve.php', 'staff_twelve', staff_field('The most they may cost, in US dollars a month', 'cap', intdiv($s['cap'], 1000000), 'number', '0 to ' . MCC_WRITER_MOST_CAP . '. It is shared out evenly: 155 is about 5 dollars a day. The most a question could cost is counted before it is asked, so this is never passed.'), 'Set the limit', ['do' => 'cap'], '', $token);
    $out .= '<h4>Each of them</h4>';
    $rows = array_column(cast_rows(), null, 'key');
    $coming = array_column($db->all("SELECT `key`, `due`, `why` FROM `v4_cast` WHERE `userid` = 0"), null, 'key');
    $played = function_exists('cast_may_spend');                         // the same test as cast_next(): whoever has sat down goes on, and nobody else sits down until there is money for a whole sitting on top
    $sits = fn (array $r): bool => $played && $r['state'] === 'here' && (int)$r['sitting'] > 0 && (string)$r['url'] !== '' && (int)$r['last'] >= time() - MCC_CAST_FRESH;
    $goes = !$played || cast_may_spend(time());
    $starts = !$played || cast_may_spend(time(), array_sum(array_map(fn (array $r): int => $sits($r) ? (int)$r['sitting'] : 0, $rows)) + MCC_CAST_SITTING);
    $soon = fn (array $r): string => ($sits($r) ? $goes : $starts) ? 'in a moment' : 'when there is money for it: the month\'s limit is spread over its days and hours';
    $words = ['here' => 'Here', 'paused' => 'Paused', 'away' => 'Sent away'];
    $out .= "<ul class='tw-list'>";
    foreach (array_keys($rows + cast_people()) as $key) {
        $r = $rows[$key] ?? null;
        if ($r === null) {
            $due = (int)($coming[$key]['due'] ?? 0);
            $out .= "<li class='not'><div class='tw-who'><b>" . e(cast_full($key)) . '</b><small>' . ($due > 0 && $s['on'] ? 'Arrives ' . ($due > time() ? 'in ' . fair_left($due - time()) : 'within the minute') : 'Not here yet') . '</small>' . (($coming[$key]['why'] ?? '') !== '' ? "<small class='tw-why'>" . e((string)$coming[$key]['why']) . '</small>' : '') . '</div></li>';
            continue;
        }
        $id = (int)$r['userid'];
        $today = (string)$r['day'] === date('Y-m-d');
        $out .= "<li class='{$r['state']}'>" . art_face_img($id, 52) . "<div class='tw-who'><b><a href='viewuser.php?u={$id}'>" . e((string)$r['username']) . '</a></b><small>' . $words[$r['state']] . ", level {$r['level']}, " . money_formatter((int)$r['money'] + max(0, (int)$r['bankmoney'])) . '. ' . staff_count($today ? (int)$r['moves'] : 0, 'move') . ', ' . staff_count($today ? (int)$r['letters'] : 0, 'letter') . ' and ' . staff_count($today ? (int)$r['fights'] : 0, 'fight') . ' with players today'
            . ($r['state'] === 'here' && $s['on'] ? '. Next ' . ((int)$r['due'] > time() ? 'in ' . fair_left((int)$r['due'] - time()) : $soon($r)) : '') . '.</small>'
            . ((int)$r['last'] > 0 ? '<p>' . text_show((string)$r['what']) . ((string)$r['came'] !== '' ? '<br /><small>' . text_show((string)$r['came']) . '</small>' : '') . ' <small>' . talk_ago((int)$r['last']) . '</small></p>' : '') . ((string)$r['why'] !== '' ? "<p class='tw-why'>" . text_show((string)$r['why']) . '</p>' : '') . "</div><div class='tw-do'><a class='btn ghost' href='staff_twelve.php?see={$key}'>Today</a>"
            . ($r['state'] === 'away' ? $button('Bring back', ['do' => 'back', 'who' => $key]) : $button($r['state'] === 'paused' ? 'Go on' : 'Pause', ['do' => $r['state'] === 'paused' ? 'go' : 'pause', 'who' => $key]) . $button('Send away', ['do' => 'away', 'who' => $key])) . '</div></li>';
    }
    return $out . '</ul>' . cast_staff_diary(cast_diary(12, '', true), $button) . "<p><a href='thetwelve.php'>See them as players do</a>.</p>";
}

/** Entries with a button on each. */
function cast_staff_diary(array $said, callable $button): string
{
    $out = '<h4>Diaries</h4>' . ($said ? "<ul class='tw-said'>" : "<p class='quiet'>Nobody has written anything yet. Each writes once a day.</p>");
    foreach ($said as $d) {
        $out .= "<li" . ((int)$d['struck'] ? " class='struck'" : '') . '><div><b>' . e((string)$d['username']) . '</b> <small>' . cast_day((string)$d['day']) . ((int)$d['struck'] ? ', struck out' : '') . '</small><p>' . nl2br(text_show((string)$d['text'])) . '</p></div>'
            . $button((int)$d['struck'] ? 'Put it back' : 'Strike it out', ['do' => (int)$d['struck'] ? 'restore' : 'strike', 'entry' => $d['id']]) . '</li>';
    }
    return $out . ($said ? '</ul>' : '');
}

/** One of them: what they keep in mind, and everything they did today. */
function cast_staff_one(string $key, string $said, callable $button): string
{
    global $db;
    $c = cast_row($key);
    $out = staff_page_head(cast_full($key), cast_about_them($key)) . $said . "<p><a href='staff_twelve.php'>All of the Twelve</a>" . ((int)($c['userid'] ?? 0) > 0 ? ", or <a href='staff_player.php?u={$c['userid']}'>their file</a>" : '') . '.</p>';
    if ($c === null || (int)$c['userid'] === 0) {
        return $out . "<p class='quiet'>Not here yet.</p>";
    }
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$c['userid']]);
    $out .= '<h4>What they are working on</h4>' . ($u === null ? '' : "<ul class='plain'>" . implode('', array_map(fn (string $l): string => '<li>' . text_show(writer_in($l)) . '</li>', cast_plan($c, $u))) . '</ul>') . '<h4>What they keep in mind</h4><p>' . (trim((string)$c['notes']) === '' ? 'Nothing so far.' : nl2br(text_show((string)$c['notes']))) . '</p>';
    $did = $db->all('SELECT `at`, `kind`, `who`, `page`, `what`, `came`, `ok` FROM `v4_cast_log` WHERE `key` = ? AND `at` >= ? ORDER BY `at` DESC, `id` DESC LIMIT ' . MCC_CAST_LOG, [$key, (int)strtotime('today')]);
    $out .= '<h4>Today</h4>' . (count($did) === MCC_CAST_LOG ? '<p class="quiet">The last ' . MCC_CAST_LOG . '.</p>' : '') . staff_table(['When', 'Did', 'What came of it', 'Where'], array_map(fn (array $l): array => [date('H:i', (int)$l['at']),
        text_show((string)$l['what']) . ((int)$l['who'] > 0 ? " <a href='viewuser.php?u={$l['who']}'>#{$l['who']}</a>" : ''), ((int)$l['ok'] ? '' : "<b class='tw-why'>Failed.</b> ") . text_show((string)$l['came']), e((string)$l['page'])], $did), 'Nothing yet today.');
    return $out . cast_staff_diary(cast_diary(14, $key, true), $button);
}
