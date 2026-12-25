<?php
declare(strict_types=1);

/**
 * LMCodes: finding people (search.php).
 *
 * A search is the address line and nothing else, so it can be bookmarked. seek_asked() reads it into a list of plain answers,
 * seek_ids() finds who fits (never more than MCC_SEEK_MOST, read from the key `v5_seek` as far as it goes), and seek_rows()
 * fetches the one page that is shown.
 *
 * What it may tell is what a profile tells anybody, and less: no money, no strength, nothing about who is on the staff, and
 * not where somebody is when that is a thing people pay to find out (seek_unseen_sql(); engine/mods/Tracks.php sells it).
 * A filter gives away as much as a column, so nobody unseen is ever in a search by city.
 */
const MCC_SEEK_PAGE = 25;
const MCC_SEEK_MOST = 500;                 // people one search will list
const MCC_SEEK_FEW = 6;                    // residents shown when a name is no player's
const MCC_SEEK_GANGS = 40;                 // gangs one typed name may stand for
const MCC_SEEK_SEEN = ['now' => [MCC_ONLINE_SECONDS, 'About now'], 'hour' => [3600, 'Last hour'], 'day' => [86400, 'Last day'], 'week' => [604800, 'Last week'], 'month' => [2592000, 'Last month']];
const MCC_SEEK_STATE = ['free' => 'On the street', 'hospital' => 'In hospital', 'jail' => 'In jail'];
const MCC_SEEK_FOLK = ['' => 'Players', 'residents' => 'Residents', 'all' => 'Both'];
/** What to sort by: the words, the SQL (with `u`.`userid` after it, so that pages never overlap; `laston` brings its own, the way its key runs), and the words over the results. */
const MCC_SEEK_SORTS = [
    'best' => ['Closest name', '', 'closest names first'],
    'seen' => ['Last seen', '`u`.`laston` DESC, `u`.`userid` DESC', 'last seen first'],
    'level' => ['Highest level', '`u`.`level` DESC', 'highest level first'],
    'low' => ['Lowest level', '`u`.`level`', 'lowest level first'],
    'name' => ['Name', '`u`.`username`', 'in order of name'],
    'old' => ['Longest here', '', 'longest here first'],
    'near' => ['Nearest your level', '', 'nearest your level first'],
];

/** The search in an address: only what was really asked for. Null when nothing was asked at all; [] when the form was sent empty, which means everybody. */
function seek_asked(array $from): ?array
{
    $q = [];
    $name = (string)preg_replace('/\s+/', ' ', in_str('name', 32, '', $from));
    if ($name !== '') {
        $q['name'] = $name;
    }
    foreach (['city', 'from', 'to'] as $k) {
        if (($n = min(1000000000, in_int($k, 0, $from))) > 0) {
            $q[$k] = $n;
        }
    }
    if (isset($q['from'], $q['to']) && $q['from'] > $q['to']) {
        [$q['from'], $q['to']] = [$q['to'], $q['from']];
    }
    foreach (['in' => ['yes', 'no'], 'trade' => array_keys(MCC_FIRMS), 'seen' => array_keys(MCC_SEEK_SEEN), 'state' => array_keys(MCC_SEEK_STATE), 'folk' => ['residents', 'all'], 'sort' => array_keys(MCC_SEEK_SORTS)] as $k => $may) {
        if (($v = in_choice($k, $may, '', $from)) !== '') {
            $q[$k] = $v;
        }
    }
    if (($q['in'] ?? '') !== 'no' && ($gang = in_str('gang', 60, '', $from)) !== '') {
        $q['gang'] = $gang;
        unset($q['in']);
    }
    return $q || array_intersect_key($from, array_flip(['name', 'city', 'from', 'to', 'in', 'gang', 'trade', 'seen', 'state', 'folk', 'sort'])) ? $q : null;
}

/** The address of a search, changed or not: a null takes a thing out. */
function seek_url(array $q, array $change = []): string
{
    $q = array_filter(array_replace($q, $change), fn ($v): bool => $v !== null && $v !== '');
    return 'search.php?' . ($q ? http_build_query($q) : 'name=');
}

/** SQL: true when nobody will say where `$u` is. A price on their head, lying low, a false trail or a double. */
function seek_unseen_sql(string $u, int $now): string
{
    return "(EXISTS (SELECT 1 FROM `v3_bounties` AS `sb` WHERE `sb`.`status` = 'open' AND `sb`.`target` = `{$u}`.`userid`)
        OR EXISTS (SELECT 1 FROM `v4_heat` AS `sh` WHERE `sh`.`userid` = `{$u}`.`userid` AND `sh`.`low_until` > {$now})
        OR EXISTS (SELECT 1 FROM `v4_covers` AS `sc` WHERE `sc`.`userid` = `{$u}`.`userid` AND (`sc`.`trail_until` > {$now} OR `sc`.`double_until` > {$now})))";
}

/** Whether nobody will say where this player is. Every page that would name their city to somebody else asks this, or the SQL above. */
function seek_unseen(int $userid): bool
{
    global $db;
    return (int)$db->value('SELECT ' . seek_unseen_sql('u', time()) . ' FROM `users` AS `u` WHERE `u`.`userid` = ?', [$userid], 0) === 1;
}

/** SQL: true when they are in no city at all: on the road, or on their own island. */
function seek_away_sql(string $u, int $now): string
{
    return "(EXISTS (SELECT 1 FROM `v3_travel` AS `st` WHERE `st`.`userid` = `{$u}`.`userid` AND `st`.`arrives` > {$now})
        OR EXISTS (SELECT 1 FROM `v4_islands` AS `si` WHERE `si`.`userid` = `{$u}`.`userid` AND `si`.`there` > " . ($now - MCC_ISLAND_STAY) . '))';
}

/** The gangs a typed name or number stands for: [id => name as stored]. */
function seek_gangs(string $text): array
{
    global $db;
    $like = addcslashes(e($text), '%_\\');                    // names are stored escaped
    return array_column($db->all('SELECT `gangID`, `gangNAME` FROM `gangs` WHERE `gangNAME` LIKE ? OR `gangID` = ? ORDER BY `gangNAME` = ? DESC, `gangID` LIMIT ' . MCC_SEEK_GANGS,
        ["%{$like}%", ctype_digit($text) ? min(2147483647, (int)$text) : 0, e($text)]), 'gangNAME', 'gangID');
}

/**
 * The numbers of everybody who fits, in order, one more than MCC_SEEK_MOST when there are more than that. $gangs from seek_gangs().
 * Of both kinds, the players come first and are asked for first: residents only fill what room they leave.
 * Conditions are plain columns of `users`, so the key answers most of them; anything about another table comes last.
 */
function seek_ids(array $q, int $me, array $gangs = [], ?int $now = null): array
{
    global $db;
    if (($q['folk'] ?? '') === 'all') {
        $real = seek_ids(array_diff_key($q, ['folk' => 1]), $me, $gangs, $now);
        return count($real) > MCC_SEEK_MOST ? $real : array_slice([...$real, ...seek_ids(['folk' => 'residents'] + $q, $me, $gangs, $now)], 0, MCC_SEEK_MOST + 1);
    }
    $ask = function (array $q) use ($db, $me, $gangs, $now): array {
        [$sql, $with] = seek_sql($q, $me, $gangs, $now ?? time());
        return array_map('intval', array_column($db->all($sql, $with), 'userid'));
    };
    if (seek_sort($q) !== 'near' || isset($q['name']) || ($q['folk'] ?? '') === '') {
        return $ask($q);
    }
    // nearest your level, among ten thousand residents: a list that is full of people a few levels off need not look at the rest
    [$from, $to] = [$q['from'] ?? 1, $q['to'] ?? 1000000000];
    $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$me], 1);
    return resident_nearest($level, MCC_SEEK_MOST + 1, fn (int $a, int $b): array => max($a, $from) > min($b, $to) ? [] : $ask(array_replace($q, ['from' => max($a, $from), 'to' => min($b, $to)])));
}

/** That question as SQL, of the one kind or the other: [sql, values]. */
function seek_sql(array $q, int $me, array $gangs, int $now): array
{
    $folk = $q['folk'] ?? '';
    // a resident who has left town is kept, in no city
    $where = [$folk === 'residents' ? '`u`.`user_level` = 0 AND `u`.`location` > 0' : '`u`.`user_level` > 0' . cast_gone_sql()];
    $with = [];
    $add = function (string $sql, mixed ...$v) use (&$where, &$with): void {
        $where[] = $sql;
        array_push($with, ...$v);
    };
    $name = $q['name'] ?? '';
    if ($name !== '') {
        $like = addcslashes($name, '%_\\');                   // a name may hold an underscore, which SQL would read as "any letter"
        $number = preg_match('/^#?(\d{1,9})$/', $name, $m) ? (int)$m[1] : 0;
        $number > 0 ? $add('(`u`.`username` LIKE ? OR `u`.`userid` = ?)', "%{$like}%", $number) : $add('`u`.`username` LIKE ?', "%{$like}%");
    } elseif ($folk === 'residents') {
        $add('`u`.`username` LIKE ?', '%' . MCC_RESIDENT_MARK);          // the tent's fighters are found by name, and are nobody's neighbours
    }
    if (isset($q['from'])) {
        $add('`u`.`level` >= ?', $q['from']);
    }
    if (isset($q['to'])) {
        $add('`u`.`level` <= ?', $q['to']);
    }
    if (isset($q['gang'])) {
        $gangs ? $add('`u`.`gang` IN (' . implode(',', array_fill(0, count($gangs), '?')) . ')', ...array_keys($gangs)) : $add('1 = 0');
    } elseif (isset($q['in'])) {
        $add($q['in'] === 'yes' ? '`u`.`gang` > 0' : '`u`.`gang` <= 0');
    }
    if (isset($q['seen'])) {
        $add('`u`.`laston` > ?', $now - MCC_SEEK_SEEN[$q['seen']][0]);
    }
    if (isset($q['state'])) {
        // added up, so that no key is chosen for what is true of nearly everybody
        $add(['free' => '`u`.`hospital` + `u`.`jail` + `u`.`fedjail` = 0', 'hospital' => '`u`.`hospital` > 0', 'jail' => '`u`.`jail` > 0'][$q['state']]);
    }
    if (isset($q['trade'])) {                                 // what firms.php shows anybody: companies that are open
        $add("`u`.`userid` IN (SELECT `sf`.`owner` FROM `v4_firms` AS `sf` WHERE `sf`.`kind` = ? AND `sf`.`state` = 'open' AND `sf`.`owner` IS NOT NULL)", $q['trade']);
    }
    if (isset($q['city'])) {
        $add('`u`.`location` = ? AND (`u`.`userid` = ? OR NOT (' . seek_unseen_sql('u', $now) . ' OR ' . seek_away_sql('u', $now) . '))', $q['city'], $me);
    }
    $sort = seek_sort($q);
    $order = MCC_SEEK_SORTS[$sort][1];
    if ($sort === 'best') {
        $order = '`u`.`userid` = ? DESC, `u`.`username` = ? DESC, `u`.`username` LIKE ? DESC, `u`.`username`';
        array_push($with, $number ?? 0, $name, "{$like}%");
    }
    if ($sort === 'near') {
        $order = 'ABS(CAST(`u`.`level` AS SIGNED) - (SELECT CAST(`me`.`level` AS SIGNED) FROM `users` AS `me` WHERE `me`.`userid` = ?)), `u`.`level`';
        $with[] = $me;
    }
    return ['SELECT `u`.`userid` FROM `users` AS `u` WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . ($order === '' ? '' : $order . ($sort === 'seen' ? '' : ', ')) . ($sort === 'seen' ? '' : '`u`.`userid`') . ' LIMIT ' . (MCC_SEEK_MOST + 1), $with];
}

/** What it is sorted by: what was asked, or the closest name when there is one, or who was about last. Residents are never seen, so among them it is who is nearest your level. */
function seek_sort(array $q): string
{
    $sort = $q['sort'] ?? '';
    return $sort === '' || ($sort === 'best' && !isset($q['name'])) ? (isset($q['name']) ? 'best' : (($q['folk'] ?? '') === 'residents' ? 'near' : 'seen')) : $sort;
}

/** What is shown of these people, in this order. One query. `place` is safe HTML: where they are, as far as anybody will say. */
function seek_rows(array $ids, int $me): array
{
    global $db;
    if (!$ids) {
        return [];
    }
    $now = time();
    $rows = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `u`.`fedjail`, `u`.`hp`, `u`.`gang`, `u`.`location`, `u`.`user_level`, `c`.`cityname`, `g`.`gangNAME`,
            ' . seek_unseen_sql('u', $now) . ' AS `unseen`, ' . seek_away_sql('u', $now) . ' AS `away`
        FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
        WHERE `u`.`userid` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
    $at = array_flip($ids);
    usort($rows, fn (array $a, array $b): int => $at[(int)$a['userid']] <=> $at[(int)$b['userid']]);
    foreach ($rows as &$r) {
        $r['known'] = (int)$r['userid'] === $me || !((int)$r['unseen'] || (int)$r['away']);        // whether the page may say, or act on, which city it is
        $r['place'] = match (true) {
            $r['known'] => text_show($r['cityname'] ?? 'Nowhere anybody knows'),
            (int)$r['unseen'] === 1 => 'Nobody will say where',
            default => 'Out of town',
        };
        if (!$r['known']) {
            $r['location'] = 0;
            $r['cityname'] = null;
        }
    }
    return $rows;
}

function seek_last(int $laston): string
{
    return $laston > 0 ? 'Seen ' . talk_ago($laston) : 'Never seen';
}

/** Somebody's line in the results: the level stands where a face in a crowd is sorted by, and the writer's own note under the rest. */
function seek_row(array $r, int $me, ?array $note): string
{
    $id = (int)$r['userid'];
    $npc = (int)$r['user_level'] === 0;
    $under = ($npc && !resident_named((string)$r['username']) ? "<span class='tag'>Computer-run</span> " : '') . ($r['gangNAME'] !== null ? "<a href='gangs.php?action=view&amp;ID={$r['gang']}'>" . gang_show($r['gangNAME']) . '</a>, ' : '') . $r['place']
        . ($npc ? '' : '. ' . seek_last((int)$r['laston'])) . '. #' . $id . ($note !== null ? note_html($note) : '');
    return people_row($r, $under, "<b><small>Level</small> {$r['level']}</b>" . people_state($r), '', $id === $me);
}

/** The filters that are on, each a link that takes it off. */
function seek_chips(array $q, array $gangs, ?string $city): string
{
    $on = [];
    if (isset($q['name'])) {
        $on['name'] = '&ldquo;' . text_show(text_clean($q['name'])) . '&rdquo;';
    }
    if (isset($q['city'])) {
        $on['city'] = 'In ' . text_show($city ?? 'no such city');
    }
    if (isset($q['from']) || isset($q['to'])) {
        $on['level'] = 'Level ' . (isset($q['from'], $q['to']) ? ($q['from'] === $q['to'] ? $q['from'] : "{$q['from']} to {$q['to']}") : (isset($q['from']) ? "{$q['from']} and up" : "up to {$q['to']}"));
    }
    if (isset($q['gang'])) {
        $on['gang'] = count($gangs) === 1 ? gang_show(reset($gangs)) : 'Gang: ' . text_show(text_clean($q['gang'])) . (count($gangs) > 1 ? ' (' . count($gangs) . (count($gangs) === MCC_SEEK_GANGS ? ' or more' : '') . ' gangs)' : '');
    } elseif (isset($q['in'])) {
        $on['in'] = $q['in'] === 'yes' ? 'In a gang' : 'In no gang';
    }
    if (isset($q['trade'])) {
        $on['trade'] = 'Runs: ' . e(MCC_FIRMS[$q['trade']]['name']);
    }
    if (isset($q['seen'])) {
        $on['seen'] = $q['seen'] === 'now' ? 'About now' : 'Seen in the ' . strtolower(MCC_SEEK_SEEN[$q['seen']][1]);
    }
    if (isset($q['state'])) {
        $on['state'] = MCC_SEEK_STATE[$q['state']];
    }
    if (isset($q['folk'])) {
        $on['folk'] = ['residents' => 'Residents only', 'all' => 'Residents too'][$q['folk']];
    }
    $out = '';
    foreach ($on as $k => $label) {
        $off = $k === 'level' ? ['from' => null, 'to' => null] : [$k => null];
        $out .= "<li><a href='" . e(seek_url($q, $off)) . "'>{$label}<span class='sr'>, take this off</span><i aria-hidden='true'>&times;</i></a></li>";
    }
    return $out === '' ? '' : "<ul class='chips' aria-label='What you asked for'>{$out}</ul>";
}

/** The card you fill in. $cities is [id => name]. A plain form: it works without JavaScript and its address is the search. */
function seek_form(?array $q, array $cities): string
{
    $open = $q === null;                      // once somebody has been looked for, the results come first and the card is folded
    $q ??= [];
    $pick = function (string $k, string $label, array $options) use ($q): string {
        $out = '';
        foreach ($options as $v => $t) {
            $out .= "<option value='" . e((string)$v) . "'" . ((string)$v === (string)($q[$k] ?? '') ? " selected='selected'" : '') . '>' . $t . '</option>';
        }
        return "<div class='f-{$k}'><label for='seek-{$k}'>{$label}</label><select id='seek-{$k}' name='{$k}'>{$out}</select></div>";
    };
    $text = fn (string $k): string => text_show(text_clean((string)($q[$k] ?? '')));
    $level = fn (string $k, string $say): string => "<input type='text' inputmode='numeric' pattern='[0-9]*' maxlength='6' id='seek-{$k}' name='{$k}' value='" . ($q[$k] ?? '') . "' aria-label='{$say}' />";
    $trades = array_map(fn (array $f): string => e($f['name']), MCC_FIRMS);
    asort($trades);
    $more = count(array_diff_key($q, ['name' => 1, 'sort' => 1]));
    return "<form action='search.php' method='get' class='seek' role='search'><div class='seek-top'><label for='seek-name'>Who are you looking for?</label><div><input type='search' id='seek-name' name='name' value='" . $text('name') . "' maxlength='32' autocomplete='off' placeholder='Name or number' /><button type='submit'>"
        . ui_icon('search') . "Look</button></div></div><details class='seek-more'" . ($open ? ' open' : '') . "><summary>More to go on" . ($more ? " <b>{$more} filled in</b>" : '') . "</summary><div class='seek-lines'>"
        . $pick('city', 'City', ['' => 'Anywhere'] + $cities)
        . "<div class='f-level' role='group' aria-label='Level'><span class='lab'>Level</span><p>" . $level('from', 'Level from') . '<i>to</i>' . $level('to', 'Level to') . '</p></div>'
        . $pick('seen', 'Seen', ['' => 'Whenever'] + array_map(fn (array $s): string => $s[1], MCC_SEEK_SEEN))
        . $pick('state', 'State', ['' => 'Any'] + MCC_SEEK_STATE)
        . $pick('in', 'Gang', ['' => 'In one or not', 'yes' => 'In a gang', 'no' => 'In no gang'])
        . "<div class='f-gang'><label for='seek-gang'>Which gang</label><input type='text' id='seek-gang' name='gang' value='" . $text('gang') . "' maxlength='60' autocomplete='off' placeholder='Name or number' /></div>"
        . $pick('trade', 'Company', ['' => 'Any or none'] + $trades)
        . $pick('folk', 'Look among', MCC_SEEK_FOLK)
        . $pick('sort', 'Order', ['' => 'As it comes'] + array_map(fn (array $s): string => $s[0], MCC_SEEK_SORTS))
        . "</div><p class='seek-go'><button type='submit' class='ink'>Look with these</button><a href='search.php'>Clear the card</a></p></details></form>";
}

/** Searches worth a single tap. $me is the player's own row. */
function seek_ready(array $me): string
{
    $level = (int)$me['level'];
    $near = max(2, intdiv($level, 5));
    $folk = array_combine(['from', 'to'], resident_near_levels($level));
    $links = [
        [['city' => (int)$me['location'], 'seen' => 'now'], 'About now in your city', 'map'],
        [['from' => max(1, $level - $near), 'to' => $level + $near, 'state' => 'free'], 'Near your level, on the street', 'swords'],
        [$folk + ['state' => 'free', 'folk' => 'residents'], 'Residents near your level', 'swords'],
        [['in' => 'no', 'seen' => 'week'], 'In no gang', 'user'],
        [['state' => 'jail'], 'In jail', 'lock'],
        [['state' => 'hospital'], 'In hospital', 'cross'],
        [['city' => (int)$me['location'], 'folk' => 'residents'], 'Residents in your city', 'users'],
    ];
    return "<ul class='seek-ready'>" . implode('', array_map(fn (array $l): string => "<li><a href='" . e(seek_url($l[0])) . "'>" . ui_icon($l[2]) . "{$l[1]}</a></li>", $links)) . '</ul>';
}
