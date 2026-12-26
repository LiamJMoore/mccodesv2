<?php
declare(strict_types=1);

/**
 * LMCodes: what the paper writes about the powerful of its own accord (Tales.php has the news itself): every day a profile of a resident on the way up and a gossip
 * column, and on Sundays a leading article about whatever the week was full of. They are rows of v4_tales like any other, `src` 'd', each written once for its day.
 *
 * Only residents are in the first two: a player is news for what they do, and not for being looked at through a curtain. Every word about anybody is so when it is
 * written; the residents to choose from are a run of them by number, from a place that the date decides, so ten thousand cost no more than a hundred.
 */
const MCC_TDESK_FROM = 5;                      // the hour from which the desk is at work
const MCC_TDESK_RUN = 120;                     // residents looked at for one column
const MCC_TDESK_CLIMBED = 4 * 86400;           // a climber is somebody who went up within this long
/** Which of the leader's themes a kind of line in the residents' book counts for. The others count for none. */
const MCC_TDESK_THEMES = ['gang' => 'gang', 'firm' => 'firm', 'rose' => 'people', 'gone' => 'people', 'feud' => 'people', 'hot' => 'people', 'jail' => 'people'];

/** Write what is wanted today and is not there yet, one piece at a time. Whether there was one. One query when there is nothing to do. */
function tale_desk(int $now): bool
{
    global $db;
    if ((int)date('G', $now) < MCC_TDESK_FROM) {
        return false;
    }
    $day = (int)date('Ymd', $now);
    $want = [100000000 + $day => 'gossip', 200000000 + $day => 'profile'];
    if (date('N', $now) === '7') {
        $want[300000000 + tale_week($now)] = 'leader';
    }
    $had = array_map('intval', array_column($db->all("SELECT `ref` FROM `v4_tales` WHERE `src` = 'd' AND `ref` IN (" . implode(',', array_keys($want)) . ')'), 'ref'));
    foreach (array_diff_key($want, array_flip($had)) as $ref => $kind) {
        $used = tale_used($now);
        $s = match ($kind) { 'gossip' => tdesk_gossip($ref, $now, $used), 'profile' => tdesk_profile($ref, $now, $used), 'leader' => tdesk_leader($ref, $now, $used) };
        if ($s !== null && tale_tell($s, $now, $used) > 0) {
            return true;
        }
    }
    return false;
}

/** A run of residents who are here, by number, from a place that $r decides: with their gang and whether they run it, and where they work. One query, or two when the run came to the end of them. */
function tdesk_run(Closure $r): array
{
    global $db;
    $ends = $db->row('SELECT MIN(`userid`) AS `lo`, MAX(`userid`) AS `hi` FROM `v4_residents`');
    if ($ends === null || $ends['hi'] === null) {
        return [];
    }
    $from = $r((int)$ends['lo'], (int)$ends['hi']);
    $out = [];
    foreach ([$from, 0] as $at) {
        $out = $out ?: $db->all('SELECT `r`.`userid`, `r`.`trade`, `r`.`temper`, `r`.`ambition`, `r`.`got`, `r`.`goal`, `r`.`rival`, `r`.`wins`, `r`.`losses`, `r`.`came`, `u`.`level`, `u`.`jail`, `u`.`hospital`, `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPRESIDENT`, `f`.`id` AS `firm`, `f`.`name` AS `firmn`
            FROM (SELECT * FROM `v4_residents` WHERE `userid` >= ? ORDER BY `userid` LIMIT ' . MCC_TDESK_RUN . ') AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
            LEFT JOIN `v4_firm_staff` AS `w` ON `w`.`userid` = `r`.`userid` LEFT JOIN `v4_firms` AS `f` ON `f`.`id` = `w`.`firm` AND `f`.`state` <> \'closed\' WHERE `r`.`state` = 1 AND `u`.`fedjail` = 0', [$at]);
    }
    return $out;
}

/** Three small matters about three residents, and an old lady round them. */
function tdesk_gossip(int $ref, int $now, array $used): ?array
{
    global $db;
    $r = tale_dice("gossip{$ref}");
    $run = tdesk_run($r);
    if (count($run) < 3) {
        return null;
    }
    $ids = implode(',', array_map('intval', array_column($run, 'userid')));
    $p = fn (int $id): string => "[[p:{$id}]]";
    $has = [];                                                                   // kind => [[ids, facts], ...]
    $rivals = implode(',', array_filter(array_map('intval', array_column($run, 'rival')))) ?: '0';
    $here = array_flip(array_column($db->all("SELECT `userid` FROM `v4_residents` WHERE `userid` IN ({$rivals}) AND `state` = 1"), 'userid'));
    foreach ($run as $u) {
        $id = (int)$u['userid'];
        $who = ['who' => $p($id)];
        isset($here[(int)$u['rival']]) ? $has['rival'][] = [[$id, (int)$u['rival']], $who + ['them' => $p((int)$u['rival'])]] : null;
        (int)$u['jail'] > 0 ? $has['cell'][] = [[$id], $who] : null;
        (int)$u['hospital'] > 0 && (int)$u['jail'] === 0 ? $has['ward'][] = [[$id], $who] : null;
        $want = (string)(resident_words()['ambitions'][$u['ambition']][0] ?? '');
        str_starts_with($want, 'wants ') ? $has['want'][] = [[$id], $who + ['what' => substr($want, 6)]] : null;
        $u['gangID'] === null && (int)$u['level'] >= 20 ? $has['alone'][] = [[$id], $who + ['n' => (string)(int)$u['level']]] : null;
        (int)$u['firm'] > 0 ? $has['works'][] = [[$id], $who + ['firm' => "[[f:{$u['firm']}]]"], $u] : null;
        (int)$u['gangPRESIDENT'] === $id ? $has['heads'][] = [[$id], $who + ['gang' => "[[g:{$u['gangID']}]]"], $u] : null;
    }
    foreach ($db->all("SELECT `a`, `b`, `won_a` + `won_b` AS `n` FROM `v4_resident_ties` WHERE `kind` = 'feud' AND `won_a` + `won_b` > 1 ORDER BY `a`, `b` LIMIT 12") as $t) {
        $has['tied'][] = [[(int)$t['a'], (int)$t['b']], ['who' => $p((int)$t['a']), 'them' => $p((int)$t['b']), 'n' => (string)(int)$t['n']]];
    }
    foreach ($db->all("SELECT `target`, SUM(`amount`) AS `sum` FROM `v3_bounties` WHERE `status` = 'open' AND `target` IN ({$ids}) GROUP BY `target`") as $b) {
        $has['priced'][] = [[(int)$b['target']], ['who' => $p((int)$b['target']), 'sum' => money_formatter((int)$b['sum'])]];
    }
    // three different kinds of matter: the kinds there are least of go first, since they are the better gossip
    $bank = tale_bank('gossip');
    $kinds = array_keys($has);
    usort($kinds, fn (string $a, string $b): int => [count($has[$a]) > 12, substr(md5($a . $ref), 0, 6)] <=> [count($has[$b]) > 12, substr(md5($b . $ref), 0, 6)]);
    $mine = $seen = $items = [];
    $of = ['gang' => 0, 'firm' => 0, 'gangn' => '', 'firmn' => ''];
    $open = tale_say($bank['open'], [], $r, $used, $mine);
    foreach ($kinds as $kind) {
        [$them, $f, $u] = $has[$kind][$r(0, count($has[$kind]) - 1)] + [2 => null];
        if (count($items) === 3 || array_intersect($them, $seen)) {
            continue;
        }
        $line = tale_say($bank['items'][$kind], $f, $r, $used, $mine);
        if ($line !== null) {
            $items[] = $line;
            array_push($seen, ...$them);
            $kind === 'works' ? [$of['firm'], $of['firmn']] = [(int)$u['firm'], courier_plain(resident_plain((string)$u['firmn']))] : null;
            $kind === 'heads' ? [$of['gang'], $of['gangn']] = [(int)$u['gangID'], courier_plain(gang_plain($u['gangNAME']))] : null;
        }
    }
    $end = tale_say($bank['end'], [], $r, $used, $mine);
    if (count($items) < 3 || $open === null || $end === null) {
        return null;
    }
    $s = tale_item('gossip', 'd', $ref, $now, [], $of);
    $s['told'] = ['head' => ['Through the lace', 'Seen from the front room', 'Not that I was looking', 'A twitch of the curtain', 'Overheard, by accident', 'What goes on across the road', 'From behind the geranium'][(int)date('N', $now) - 1], 'body' => [$open, ...$items, $end], 'watch' => '', 'pieces' => $mine];
    return $s;
}

/** Somebody who has lately gone up, and has not been written about for a month. */
function tdesk_profile(int $ref, int $now, array $used): ?array
{
    global $db;
    $r = tale_dice("profile{$ref}");
    $had = array_map('intval', array_column($db->all("SELECT `who` FROM `v4_tales` WHERE `kind` = 'profile' AND `at` > ?", [$now - MCC_TALE_PROFILE]), 'who'));
    $new = array_column($db->all("SELECT DISTINCT `a` FROM (SELECT `a` FROM `v4_resident_news` WHERE `big` IN (2, 3) AND `at` > ? AND `kind` = 'rose' ORDER BY `at` DESC LIMIT 200) AS `x`", [$now - MCC_TDESK_CLIMBED]), 'a');
    array_push($had, ...array_map(fn (string $k): int => $k[0] === 'p' ? (int)substr($k, 1) : 0, array_keys(tale_resting($now))));      // nor whoever is in another story today
    $new = array_values(array_diff(array_map('intval', $new), $had));
    $id = $new ? $new[$r(0, count($new) - 1)] : 0;
    if ($id === 0) {                                                             // nobody has got anywhere lately: somebody who has within the month. Not anybody of that level, since they come to the city at all levels
        $some = array_map('intval', array_column($db->all("SELECT DISTINCT `a` FROM `v4_resident_news` WHERE `big` IN (2, 3) AND `at` > ? AND `kind` = 'rose' LIMIT 400", [$now - MCC_TALE_PROFILE]), 'a'));
        $some = array_values(array_diff($some, $had));
        $id = $some ? $some[$r(0, count($some) - 1)] : 0;
    }
    $u = $id === 0 ? null : $db->row('SELECT `r`.*, `u`.`level`, `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPRESIDENT` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
        WHERE `r`.`userid` = ? AND `r`.`state` = 1 AND `u`.`fedjail` = 0', [$id]);
    if ($u === null) {
        return null;
    }
    $bank = tale_bank('profile');
    [$won, $lost, $gang] = [(int)$u['wins'], (int)$u['losses'], (int)($u['gangID'] ?? 0)];
    $f = ['who' => "[[p:{$id}]]", 'n' => (string)(int)$u['level'], 'won' => (string)$won, 'lost' => (string)$lost, 'got' => (string)(int)$u['got'], 'goal' => (string)(int)$u['goal'], 'gang' => $gang > 0 ? "[[g:{$gang}]]" : ''];
    $mine = [];
    $say = function (array $lines) use ($f, $r, &$used, &$mine): ?string {
        return tale_say($lines, $f, $r, $used, $mine);
    };
    $head = $say($bank['h']);
    $intro = $say($bank['intro']);
    $middle = [$say($bank['trade'][$u['trade']] ?? []), $say($bank['temper'][$u['temper']] ?? []), $say($bank['record'][$won + $lost < 5 ? 'none' : ($won === $lost ? 'even' : ($won > $lost ? 'won' : 'lost'))]),
        $say($bank['gang'][$gang === 0 ? 'out' : ((int)$u['gangPRESIDENT'] === $id ? 'head' : 'in')]), $say($bank['want'][$u['ambition']] ?? [])];
    $end = $say($bank['end']);
    if ($head === null || $intro === null || $end === null || count(array_filter($middle)) < 3) {
        return null;
    }
    $s = tale_item('profile', 'd', $ref, $now, $f, ['who' => $id, 'gang' => $gang, 'gangn' => $gang > 0 ? courier_plain(gang_plain($u['gangNAME'])) : '']);
    $watch = tale_say(tale_words()['climb']['w'], $f, $r, $used, $mine) ?? '';
    $s['told'] = ['head' => $head, 'body' => array_values(array_filter([$intro, ...$middle, $end])), 'watch' => $watch, 'pieces' => $mine];
    return $s;
}

/** How much of each theme the books have for these seven days: ['hall', 'gang', 'firm', 'people'] => number. */
function tdesk_counts(int $now): array
{
    global $db;
    $n = ['hall' => 0, 'gang' => 0, 'firm' => 0, 'people' => 0];
    // of gangs and companies only what begins, ends or changes hands: notice is not the end yet, and another room is no news of that sort
    foreach ($db->all("SELECT `kind`, COUNT(*) AS `n` FROM `v4_resident_news` WHERE `big` IN (2, 3) AND `at` > ? AND (`kind` NOT IN ('gang', 'firm') OR (`kind` = 'firm' AND (`text` LIKE 'opened %' OR `text` LIKE 'has bought %' OR `text` LIKE 'has closed %'))
        OR (`kind` = 'gang' AND (`text` LIKE 'founded a gang%' OR `text` LIKE 'has put an old name%' OR `text` LIKE 'has turned the key%' OR `text` LIKE 'has taken %' OR `text` LIKE 'walked out of %' OR `text` LIKE 'has moved on%'))) GROUP BY `kind`", [$now - 7 * 86400]) as $r) {
        $theme = MCC_TDESK_THEMES[$r['kind']] ?? null;
        $theme === null ? null : $n[$theme] += (int)$r['n'];
    }
    $n['hall'] = (int)$db->value('SELECT COALESCE(SUM((`userid` > 0 OR `soul` <> \'\') + (`ousted` > 0)), 0) FROM `v4_hall_terms` WHERE `week` = ?', [turf_week($now)], 0);
    // the record of power knows coups, takeovers and laws that the residents' book does not. Both may have the same founding, so it is the longer list that counts, and never the two together
    $power = ['gang' => 0, 'firm' => 0];
    // one thing may be in more than one row: the same word for the same gang or company within the hour is one
    foreach ($db->all("SELECT `field`, IF(`kind` IN ('broke', 'bankrupt', 'closed'), 'closed', `kind`) AS `kind`, COUNT(DISTINCT `gang`, `firm`, IF(`gang` = 0 AND `firm` = 0, `city`, 0), IF(`gang` = 0 AND `firm` = 0, `who`, 0), `at` DIV 3600) AS `n` FROM `v4_power_log` WHERE `field` IN ('hall', 'gang', 'firm') AND `at` > ? AND (`weight` >= 2 OR `field` = 'firm') GROUP BY 1, 2", [$now - 7 * 86400]) as $r) {
        if ($r['field'] === 'hall') {
            $n['hall'] += in_array($r['kind'], ['law', 'laws'], true) ? (int)$r['n'] : 0;
        } elseif (in_array($r['kind'], $r['field'] === 'gang' ? ['coup', 'founded', 'split', 'merged', 'folded', 'fell', 'broken'] : ['opened', 'founded', 'broke', 'bankrupt', 'closed', 'takeover', 'bought'], true)) {
            $power[$r['field']] += (int)$r['n'];
        }
    }
    foreach ($power as $k => $v) {
        $n[$k] = max($n[$k], $v);
    }
    return $n;
}

/** The leading article: about whichever of the four the week's stories were heaviest on, and not the same as last week if there is another. */
function tdesk_leader(int $ref, int $now, array $used): ?array
{
    global $db;
    $r = tale_dice("leader{$ref}");
    $loud = false;
    $week = [];
    $best = [];
    $sits = array_column($db->all('SELECT `city`, IF(`ousted` > 0, 0, `userid`) AS `who` FROM `v4_hall_terms` WHERE `week` = ?', [turf_week($now)]), 'who', 'city');      // who is Don now
    $later = [];
    foreach (tale_list("`s`.`at` > ? AND `s`.`src` <> 'd'", [$now - 7 * 86400], 200) as $s) {
        $theme = in_array($s['kind'], ['feud', 'settled'], true) ? 'people' : (MCC_TALE_KINDS[$s['kind']][2] ?? '');
        if (!isset(tale_bank('leader')[$theme])) {                               // a flood is news, and nothing a leader has words for
            $loud = $loud || $theme !== '';
            continue;
        }
        $week[$theme] = ($week[$theme] ?? 0) + (int)$s['weight'];
        // it is to be said as something that is so: not if a later story has it otherwise, or the Hall has
        $of = array_filter([in_array($s['kind'], ['elected', 'ousted'], true) ? "c{$s['city']}" : '', (int)$s['gang'] > 0 ? "g{$s['gang']}" : '', (int)$s['firm'] > 0 ? "f{$s['firm']}" : '',
            in_array($s['kind'], ['feud', 'settled'], true) ? min((int)$s['who'], (int)$s['them']) . '/' . max((int)$s['who'], (int)$s['them']) : '']);
        $stands = !array_intersect_key(array_flip($of), $later) && match ($s['kind']) {
            'night', 'notice' => false,
            'elected' => (int)($sits[(int)$s['city']] ?? 0) === (int)$s['who'],
            'ousted' => (int)($sits[(int)$s['city']] ?? 0) !== (int)$s['who'],
            'coup', 'founded', 'moved' => (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [(int)$s['gang']], 0) === (int)$s['who'] || ($s['kind'] === 'moved' && $s['gang_name'] !== null),
            'takeover', 'opened' => $s['firm_name'] !== null && (int)$db->value('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [(int)$s['firm']], 0) === (int)$s['who'],
            default => true,
        };
        $later += array_flip($of);
        if ($stands && (int)$s['weight'] > (int)($best[$theme]['weight'] ?? 0)) {
            $best[$theme] = $s;
        }
    }
    $last = (string)$db->value("SELECT `gangn` FROM `v4_tales` WHERE `kind` = 'leader' AND `at` > ? ORDER BY `at` DESC LIMIT 1", [$now - 10 * 86400], '');      // a leader keeps its theme where others keep the name of a gang
    if (!$week && $loud) {
        return null;                                                         // and a week with nothing else in it was not a quiet one either
    }
    count($week) > 1 ? $week = array_diff_key($week, [$last => 1]) : null;
    arsort($week);
    $counts = $week ? tdesk_counts($now) : [];
    $many = array_filter($week, fn (string $k): bool => $counts[$k] >= 2, ARRAY_FILTER_USE_KEY);
    $theme = (string)(array_key_first($many) ?? array_key_first($week) ?? 'quiet');      // quiet is a week without a story, and nothing else
    $n = $counts[$theme] ?? 0;
    $bank = tale_bank('leader')[$theme];
    $week && !$many ? $bank['open'] = tale_bank('leader')['any']['open'] : null;         // there was something, and no figure worth giving
    $mine = [];
    $f = ['n' => number_format($n)];
    $top = $best[$theme] ?? null;
    if ($top !== null) {                                                         // what happened, in a sentence that has not been printed yet, from what is still known of it. A gang or a company may be gone when it is read, so its name is written out
        $known = ['who' => (int)$top['who'] > 0 ? "[[p:{$top['who']}]]" : '', 'gang' => (string)$top['gangn'], 'firm' => (string)$top['firmn'], 'city' => (int)$top['city'] > 0 ? courier_plain(city_name((int)$top['city'])) : ''];
        $f['best'] = $top['kind'] === 'climb' ? '' : (string)tale_say(tale_words()[$top['kind']]['a'], $known, $r, $used, $mine, true);
    }
    $open = tale_say(($f['best'] ?? '') !== '' ? array_filter($bank['open'], fn (string $l): bool => str_contains($l, '{best}')) : $bank['open'], $f, $r, $used, $mine) ?? tale_say($bank['open'], $f, $r, $used, $mine);
    $body = [$open, tale_say($bank['view'], [], $r, $used, $mine), tale_say($bank['view'], [], $r, $used, $mine), tale_say($bank['turn'], [], $r, $used, $mine), tale_say($bank['end'], [], $r, $used, $mine)];
    $head = tale_say($bank['h'], [], $r, $used, $mine);
    if ($head === null || in_array(null, $body, true)) {
        return null;
    }
    $about = ($f['best'] ?? '') !== '' && str_contains((string)$open, $f['best']) ? $top : null;      // who may be followed from here
    $s = tale_item('leader', 'd', $ref, $now, ['line' => $about !== null ? "#{$about['id']}" : '']);      // which story has a sentence in it (tale_drop)
    $s['gangn'] = $theme;
    $s['them'] = 0;
    $s['who'] = (int)($about['who'] ?? 0);
    $s['told'] = ['head' => $head, 'body' => $body, 'watch' => '', 'pieces' => $mine];
    return $s;
}
