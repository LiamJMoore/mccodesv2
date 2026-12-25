<?php
declare(strict_types=1);

/**
 * The player API: read-only facts about the game as JSON, for a player's own tools (a stats tracker, a chat bot, a phone
 * widget). Served by api.php, explained to players by apidocs.php, which prints MCC_API_DOCS below.
 *
 * A player can hold a few keys, each with a name and a list of what it may read (MCC_API_SCOPES). A key is shown once; the
 * game stores only a fingerprint of it, so a copy of the database does not hand out working keys. A key reads; it can never
 * spend, send or change anything, and it never reads another player's money, stats, mail, email or address.
 *
 * To add a question, add a line to MCC_API_DOCS and a line to api_answer().
 */
const MCC_API_PER_MINUTE = 60;        // requests a key may make each minute
const MCC_API_GUEST_MINUTE = 30;      // requests an address without a key may make each minute
const MCC_API_KEYS = 5;               // keys one player can hold
const MCC_API_KEY_NAME = 30;
const MCC_API_TOP = ['level' => 'Level', 'crimes' => 'Successful crimes', 'gym' => 'Gym sessions', 'fights_won' => 'Fights won', 'bounties' => 'Bounties collected',
                     'crafted' => 'Items crafted', 'missions' => 'Missions completed', 'streak' => 'Longest daily streak', 'achievements' => 'Achievements'];
/** What a key can be allowed to read: what it is called where a player chooses, and what it covers. */
const MCC_API_SCOPES = [
    'profile' => ['Who you are', 'Name, level, city, achievements, and the counts of what you have done'],
    'bars' => ['Bars and timers', 'Energy, brave, will, health, and when things finish'],
    'stats' => ['Battle stats', 'Strength, agility, guard, labour, IQ'],
    'money' => ['Money', 'Balances and your statement'],
    'items' => ['Inventory', 'What you are carrying and wearing'],
    'gang' => ['Your gang', 'What your place in the gang lets you see'],
];
/** Everything api.php answers: do => ['needs' => a scope, 'key' (any key) or '' (nothing), 'gives' => words, 'with' => [parameter => [example, words]]]. */
const MCC_API_DOCS = [
    'me' => ['needs' => 'key', 'gives' => 'Everything about you the key is allowed to read, in one answer. "withheld" lists what it is not.'],
    'profile' => ['needs' => 'profile', 'gives' => 'Name, level, experience, city, gang, achievements and counters.'],
    'bars' => ['needs' => 'bars', 'gives' => 'Each bar as now, most, and the seconds until it is full if you leave it alone.'],
    'timers' => ['needs' => 'bars', 'gives' => 'Hospital, jail, a journey, a course, and when the day, the week and the season turn. Moments are seconds since 1970.'],
    'stats' => ['needs' => 'stats', 'gives' => 'Your five battle stats.'],
    'inventory' => ['needs' => 'items', 'gives' => 'What you carry, how many, what a shop gives for one, and what you have equipped.'],
    'ledger' => ['needs' => 'money', 'gives' => 'Your statement, newest first. For the next page, send the last id you got as before.', 'with' => ['limit' => ['20', 'lines, up to 100'], 'before' => ['', 'only lines older than this id']]],
    'gang' => ['needs' => 'gang', 'gives' => 'Your gang: respect, vault, members, wars and turf. Its officers also see how many are asking to join.'],
    'player' => ['needs' => 'key', 'gives' => 'What anybody can see on a profile.', 'with' => ['id' => ['1', 'the number on their profile']]],
    'wire' => ['needs' => '', 'gives' => 'The news, newest first.', 'with' => ['limit' => ['20', 'lines, up to 50'], 'after' => ['', 'only lines newer than this id'], 'kind' => ['', 'crime, fight, heist, boss, event, level, gang, money or arrival']]],
    'prices' => ['needs' => '', 'gives' => 'What the shops of a city sell, the cheapest offer in the item market, and share prices.', 'with' => ['city' => ['1', 'the city\'s number; the answer lists them all']]],
    'wanted' => ['needs' => '', 'gives' => 'The Most Wanted: who, where, how hurt, and how long they will stay.'],
    'turf' => ['needs' => '', 'gives' => 'Who holds each city this week and what it pays.'],
    'calendar' => ['needs' => '', 'gives' => 'What is on in the city now, and what is coming this year.'],
    'ladders' => ['needs' => '', 'gives' => 'The best of the week, overall and for each band of levels.'],
    'top' => ['needs' => '', 'gives' => 'An all-time leaderboard.', 'with' => ['by' => ['level', 'level, crimes, gym, fights_won, bounties, crafted, missions, streak or achievements'], 'limit' => ['10', 'places, up to 50']]],
    'hitlist' => ['needs' => '', 'gives' => 'Players with a bounty on their head.'],
    'game' => ['needs' => '', 'gives' => 'The game as a whole: players, who is online, money in play. Residents, who are played by the computer, are a number of their own and in none of the others.'],
];

// ---- keys

/** Only the scopes there are, in their order. */
function api_scopes_clean(array $scopes): array
{
    return array_values(array_intersect(array_keys(MCC_API_SCOPES), array_filter($scopes, 'is_string')));
}

/** A new key with a name and what it may read: ['id' => , 'key' => shown once], or ['why' => why not]. */
function api_key_make(int $userid, string $name, array $scopes): array
{
    global $db;
    $scopes = api_scopes_clean($scopes);
    $name = text_clean($name);
    if ($name === '' || text_length($name) > MCC_API_KEY_NAME) {
        return ['why' => 'Give the key a name of up to ' . MCC_API_KEY_NAME . ' characters, so you know later which tool has it.'];
    }
    if (!$scopes) {
        return ['why' => 'Tick at least one thing the key may read. Public facts about the city need no key.'];
    }
    $key = bin2hex(random_bytes(20));
    $id = 0;
    $over = false;
    $ok = $db->attempt(function () use ($db, $userid, $name, $scopes, $key, &$id, &$over): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($over = !door_still_in()) {              // the password was changed while this waited: that ended every key
            return false;
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_api_keys` WHERE `userid` = ?', [$userid]) >= MCC_API_KEYS) {
            return false;
        }
        $id = $db->insert('v4_api_keys', ['userid' => $userid, 'name' => $name, 'key_hash' => hash('sha256', $key), 'scopes' => implode(',', $scopes), 'created' => time()]);
        return true;
    });
    return $ok ? ['id' => $id, 'key' => $key] : ['why' => $over ? 'You have been logged out. Log in again.' : 'You have ' . MCC_API_KEYS . ' keys already. Take one back first.'];
}

/** A player's keys, newest first: [['id', 'name' (print with text_show()), 'scopes' => [...], 'created', 'last_used', 'calls'], ...]. */
function api_keys(int $userid): array
{
    global $db;
    return array_map(fn (array $k): array => ['scopes' => array_filter(explode(',', $k['scopes']))] + $k, $db->all('SELECT `id`, `name`, `scopes`, `created`, `last_used`, `calls` FROM `v4_api_keys` WHERE `userid` = ? ORDER BY `id` DESC', [$userid]));
}

/** Take one key back. False if it is not this player's. */
function api_key_drop(int $userid, int $id): bool
{
    global $db;
    return $db->exec('DELETE FROM `v4_api_keys` WHERE `id` = ? AND `userid` = ?', [$id, $userid]) === 1;
}

/** One key that reads everything, in place of any there were: for scripts and tests. Returns the key, which cannot be recovered afterwards. */
function api_key_create(int $userid): string
{
    api_key_revoke($userid);
    return api_key_make($userid, 'My key', array_keys(MCC_API_SCOPES))['key'] ?? '';
}

/** Take back every key a player has. */
function api_key_revoke(int $userid): void
{
    global $db;
    $db->exec('DELETE FROM `v4_api_keys` WHERE `userid` = ?', [$userid]);
}

/** ['created' => , 'last_used' => , 'calls' => ] over all of a player's keys, or null if they have none. */
function api_key_info(int $userid): ?array
{
    global $db;
    $r = $db->row('SELECT MAX(`created`) AS `created`, MAX(`last_used`) AS `last_used`, SUM(`calls`) AS `calls` FROM `v4_api_keys` WHERE `userid` = ?', [$userid]);
    return $r === null || $r['created'] === null ? null : $r;
}

/**
 * Whose key is this, and what may it read? [player's id, scopes]; the id is 0 if it is no key, and -1 if it is one but has
 * used its allowance for this minute. Counting the request and checking the allowance are one statement.
 */
function api_key_open(string $key, ?int $now = null): array
{
    global $db;
    if (!preg_match('/^[0-9a-f]{40}$/', $key)) {
        return [0, []];
    }
    $now ??= time();
    $minute = $now - ($now % 60);
    $k = $db->row('SELECT `id`, `userid`, `scopes` FROM `v4_api_keys` WHERE `key_hash` = ?', [hash('sha256', $key)]);
    if ($k === null) {
        return [0, []];
    }
    $ok = $db->exec(
        'UPDATE `v4_api_keys` SET `window_calls` = IF(`window_start` = ?, `window_calls` + 1, 1), `window_start` = ?, `calls` = `calls` + 1, `last_used` = ?
         WHERE `id` = ? AND (`window_start` <> ? OR `window_calls` < ?)', [$minute, $minute, $now, $k['id'], $minute, MCC_API_PER_MINUTE]);
    return $ok === 1 ? [(int)$k['userid'], api_scopes_clean(explode(',', (string)$k['scopes']))] : [-1, []];
}

/** The player's id alone, as api_key_open(). */
function api_key_use(string $key, ?int $now = null): int
{
    return api_key_open($key, $now)[0];
}

/** Count a caller without a key. False when their address has used this minute's allowance. The address itself is not stored. */
function api_guest_ok(string $address, ?int $now = null): bool
{
    global $db, $_CONFIG;
    $minute = intdiv($now ?? time(), 60);
    $who = substr(hash_hmac('sha256', $address, (string)($_CONFIG['code'] ?? 'guest')), 0, 32);
    $db->run('INSERT INTO `v4_api_guests` (`who`, `minute`, `calls`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `calls` = IF(`minute` = VALUES(`minute`), `calls` + 1, 1), `minute` = VALUES(`minute`)', [$who, $minute]);
    if (random_int(1, 100) === 1) {
        $db->exec('DELETE FROM `v4_api_guests` WHERE `minute` < ?', [$minute - 5]);
    }
    return (int)$db->value('SELECT `calls` FROM `v4_api_guests` WHERE `who` = ?', [$who], 0) <= MCC_API_GUEST_MINUTE;
}

/**
 * A player's keys as part of a page: what they have, a button to take each back, and a form for a new one. The page that prints
 * this calls api_keys_act() first and passes on what it says. Both apidocs.php and any page about the account can use it.
 */
function api_keys_panel(int $userid, string $page): string
{
    $keys = api_keys($userid);
    $out = "<section class='keys'><h4>Your keys</h4>";
    if ($keys) {
        $out .= "<ul class='key-list'>";
        foreach ($keys as $k) {
            $out .= '<li><div><b>' . text_show($k['name']) . '</b><small>Reads ' . strtolower(implode(', ', array_map(fn ($s) => MCC_API_SCOPES[$s][0] ?? $s, $k['scopes']))) . '.</small><small>Made ' . date('j M Y', (int)$k['created']) . '. '
                . ((int)$k['last_used'] > 0 ? 'Last used ' . talk_ago((int)$k['last_used']) . ', ' . number_format((int)$k['calls']) . ' ' . ((int)$k['calls'] === 1 ? 'request' : 'requests') . ' in all.' : 'Never used.') . '</small></div>'
                . talk_form($page, "<button class='ghost'>Take it back</button>", ['do' => 'drop', 'id' => $k['id']]) . '</li>';
        }
        $out .= '</ul>';
    } else {
        $out .= "<p class='quiet'>You have none.</p>";
    }
    if (count($keys) < MCC_API_KEYS) {
        $ticks = '';
        foreach (MCC_API_SCOPES as $s => [$name, $what]) {
            $ticks .= "<label class='tick'><input type='checkbox' name='scopes[]' value='{$s}'" . (in_array($s, ['profile', 'bars'], true) ? ' checked' : '') . " /><span><b>{$name}</b><small>{$what}</small></span></label>";
        }
        $out .= "<details id='key-new'" . ($keys ? '' : ' open') . '><summary>Make a key</summary>' . talk_form($page, "<label for='key-name'>What is it for?</label><input type='text' id='key-name' name='name' maxlength='" . MCC_API_KEY_NAME . "' placeholder='Phone widget' required />
            <fieldset><legend>It may read</legend>{$ticks}</fieldset><button>Make the key</button>", ['do' => 'make']) . '</details>';
    }
    return $out . '</section>';
}

/** Do what the forms in api_keys_panel() ask. Returns the outcome card, or '' if this was not one of them. */
function api_keys_act(int $userid): string
{
    $do = in_choice('do', ['make', 'drop'], '', $_POST);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $do === '') {
        return '';
    }
    if (!link_token_ok()) {
        return play_expired();
    }
    if ($do === 'drop') {
        return api_key_drop($userid, in_int('id', 0, $_POST)) ? play_outcome('info', 'Key taken back', 'Whatever was using it has stopped working.') : play_outcome('info', 'Nothing changed', 'That key was already gone.');
    }
    $made = api_key_make($userid, in_str('name', 300, '', $_POST), is_array($_POST['scopes'] ?? null) ? $_POST['scopes'] : []);
    return isset($made['why']) ? play_outcome('info', 'No key made', $made['why'])
        : play_outcome('win', 'Your new key', "Copy it now. It is shown this once and nobody can look it up again.<br /><input class='key-shown' type='text' readonly value='{$made['key']}' aria-label='Your new key' />");
}

// ---- answers

/** Text from the database as a program wants it: UTF-8, with the entities the game stores turned back into characters. Not HTML: whoever shows it must escape it. */
function api_text(?string $stored): string
{
    return html_entity_decode(mb_convert_encoding((string)$stored, 'UTF-8', 'Windows-1252'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** The answer to one question from MCC_API_DOCS, as an array, or null when there is no such thing. api.php has already checked the key. */
function api_answer(string $do, int $me, array $scopes): ?array
{
    return match ($do) {
        'me' => api_me($me, $scopes),
        'profile' => api_me($me, ['profile']),
        'stats' => api_me($me, ['stats'])['stats'] ?? null,
        'bars' => api_bars($me),
        'timers' => api_timers($me),
        'inventory' => api_inventory($me),
        'ledger' => api_ledger($me, in_int('limit', 20, $_GET), in_int('before', 0, $_GET)),
        'gang' => api_gang($me),
        'player' => api_player(in_int('id', 0, $_GET)),
        'wire' => api_wire(in_int('limit', 20, $_GET), in_int('after', 0, $_GET), in_str('kind', 12, '', $_GET)),
        'prices' => api_prices(in_int('city', 1, $_GET)),
        'wanted' => api_wanted(),
        'turf' => api_turf(),
        'calendar' => api_calendar(),
        'ladders' => api_ladders(),
        'top' => ['by' => $by = in_choice('by', array_keys(MCC_API_TOP), 'level', $_GET), 'title' => MCC_API_TOP[$by], 'top' => api_top($by, in_int('limit', 10, $_GET))],
        'hitlist' => array_map(fn ($r) => ['id' => (int)$r['target'], 'name' => $r['username'], 'level' => (int)$r['level'], 'total' => (int)$r['total'], 'bounties' => (int)$r['bounties']], bounty_hitlist(50)),
        'game' => api_game(),
        default => null,
    };
}

/** Each bar with the seconds until it is full. The bars fill every five minutes (crons/classes/CronFiveMinute.php). */
function api_bars(int $userid): ?array
{
    global $db;
    $u = $db->row('SELECT `energy`, `maxenergy`, `will`, `maxwill`, `brave`, `maxbrave`, `hp`, `maxhp`, `donatordays` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($u === null) {
        return null;
    }
    $each = ['energy' => (int)$u['maxenergy'] / ((int)$u['donatordays'] > 0 ? MCC_ENERGY_TURNS_MEMBER : MCC_ENERGY_TURNS), 'will' => 10, 'brave' => (int)$u['maxbrave'] / 10 + 0.5, 'health' => (int)$u['maxhp'] / 3];
    $out = [];
    foreach (['energy' => ['energy', 'maxenergy'], 'will' => ['will', 'maxwill'], 'brave' => ['brave', 'maxbrave'], 'health' => ['hp', 'maxhp']] as $bar => [$now, $max]) {
        $short = (int)$u[$max] - (int)$u[$now];
        $out[$bar] = ['now' => (int)$u[$now], 'max' => (int)$u[$max], 'full_in' => $short > 0 ? (int)ceil($short / max(1, round($each[$bar]))) * 300 : 0];
    }
    return $out;
}

function api_timers(int $userid): ?array
{
    global $db;
    $u = $db->row('SELECT `u`.`hospital`, `u`.`jail`, `u`.`course`, `u`.`cdays`, `t`.`arrives`, `c`.`cityname`, `k`.`crNAME` FROM `users` AS `u` LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `u`.`userid`
                   LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`dest` LEFT JOIN `courses` AS `k` ON `k`.`crID` = `u`.`course` WHERE `u`.`userid` = ?', [$userid]);
    if ($u === null) {
        return null;
    }
    $now = time();
    return ['now' => $now, 'hospital_minutes' => (int)$u['hospital'], 'jail_minutes' => (int)$u['jail'],
        'journey' => (int)$u['arrives'] > $now ? ['to' => api_text($u['cityname']), 'arrives' => (int)$u['arrives']] : null,
        'course' => (int)$u['course'] > 0 ? ['name' => api_text($u['crNAME']), 'days_left' => (int)$u['cdays']] : null,
        'day_turns' => (int)strtotime('tomorrow', $now), 'week_turns' => $now + turf_week_left($now), 'season_turns' => $now + season_left($now)];
}

function api_inventory(int $userid): array
{
    global $db;
    $on = $db->row('SELECT `equip_primary`, `equip_secondary`, `equip_armor` FROM `users` WHERE `userid` = ?', [$userid]);
    $names = [];
    $ids = array_filter(array_map('intval', $on ?? []));
    if ($ids) {
        foreach ($db->all('SELECT `itmid`, `itmname` FROM `items` WHERE `itmid` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', array_values($ids)) as $r) {
            $names[(int)$r['itmid']] = api_text($r['itmname']);
        }
    }
    $worn = fn (string $c): ?array => isset($ids[$c], $names[$ids[$c]]) ? ['id' => $ids[$c], 'name' => $names[$ids[$c]]] : null;
    return ['equipped' => ['primary' => $worn('equip_primary'), 'secondary' => $worn('equip_secondary'), 'armour' => $worn('equip_armor')],
        'items' => array_map(fn (array $r): array => ['id' => (int)$r['itmid'], 'name' => api_text($r['itmname']), 'type' => api_text($r['itmtypename']), 'how_many' => (int)$r['n'], 'shop_pays' => (int)$r['itmsellprice']],
            $db->all('SELECT `i`.`itmid`, `i`.`itmname`, `i`.`itmsellprice`, `t`.`itmtypename`, SUM(`v`.`inv_qty`) AS `n` FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid` LEFT JOIN `itemtypes` AS `t` ON `t`.`itmtypeid` = `i`.`itmtype`
                      WHERE `v`.`inv_userid` = ? GROUP BY `i`.`itmid`, `i`.`itmname`, `i`.`itmsellprice`, `t`.`itmtypename` ORDER BY `i`.`itmname` LIMIT 500', [$userid]))];
}

function api_ledger(int $userid, int $limit = 20, int $before = 0): array
{
    global $db;
    return array_map(fn (array $r): array => ['id' => (int)$r['id'], 'at' => (int)$r['at'], 'what' => $r['wallet'], 'change' => (int)$r['delta'], 'why' => api_text(ledger_label((string)$r['page'], (string)$r['note']))],
        $db->all('SELECT `id`, `wallet`, `delta`, `at`, `page`, `note` FROM `v3_ledger` WHERE `userid` = ?' . ($before > 0 ? ' AND `id` < ?' : '') . ' ORDER BY `id` DESC LIMIT ' . max(1, min($limit, 100)), $before > 0 ? [$userid, $before] : [$userid]));
}

/** The player's gang as yourgang.php shows it to somebody of their rank; ['gang' => null] when they have none. */
function api_gang(int $userid): array
{
    global $db;
    $id = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$userid], 0);
    $g = $id > 0 ? $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$id]) : null;
    if ($g === null) {
        return ['gang' => null];
    }
    $role = gang_role($g, $userid);
    $out = ['gang' => ['id' => $id, 'name' => api_text($g['gangNAME']), 'tag' => api_text($g['gangPREF']), 'respect' => (int)$g['gangRESPECT'], 'places' => (int)$g['gangCAPACITY']], 'your_rank' => $role,
        'vault' => ['money' => (int)$g['gangMONEY'], 'crystals' => (int)$g['gangCRYSTALS']],
        'members' => array_map(fn (array $m): array => ['id' => (int)$m['userid'], 'name' => $m['username'], 'level' => (int)$m['level'], 'rank' => gang_role($g, (int)$m['userid']), 'days' => (int)$m['daysingang'], 'last_seen' => (int)$m['laston']],
            $db->all('SELECT `userid`, `username`, `level`, `daysingang`, `laston` FROM `users` WHERE `gang` = ? ORDER BY `daysingang` DESC, `userid` LIMIT 500', [$id])),
        'turf_points' => array_map(fn (array $t): array => ['city' => (int)$t['city'], 'points' => (int)$t['points']], $db->all('SELECT `city`, `points` FROM `v3_turf` WHERE `gang` = ? AND `week` = ? ORDER BY `city`', [$id, turf_week()])),
        'at_war_with' => array_map(fn (array $w): array => ['id' => (int)$w['gangID'], 'name' => api_text($w['gangNAME']), 'since' => (int)$w['warTIME']],
            $db->all('SELECT `g`.`gangID`, `g`.`gangNAME`, `w`.`warTIME` FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = IF(`w`.`warDECLARER` = ?, `w`.`warDECLARED`, `w`.`warDECLARER`) WHERE `w`.`warDECLARER` = ? OR `w`.`warDECLARED` = ?', [$id, $id, $id]))];
    if (gang_may($role, 'staff')) {
        $out['asking_to_join'] = count(gang_applications($id));
    }
    return $out;
}

function api_wire(int $limit = 20, int $after = 0, string $kind = ''): array
{
    return array_map(fn (array $w): array => ['id' => (int)$w['id'], 'kind' => $w['kind'], 'at' => (int)$w['at'], 'player' => (int)$w['userid'] > 0 && $w['username'] !== null ? ['id' => (int)$w['userid'], 'name' => $w['username']] : null,
        'text' => api_text($w['text'])], wire_lines(max(1, min($limit, 50)), $after, $kind));
}

function api_prices(int $city = 1): array
{
    global $db;
    return ['city' => $city, 'cities' => array_map(fn (array $c): array => ['id' => (int)$c['cityid'], 'name' => api_text($c['cityname']), 'from_level' => (int)$c['cityminlevel']], $db->all('SELECT `cityid`, `cityname`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`')),
        'shops' => array_map(fn (array $r): array => ['shop' => api_text($r['shopNAME']), 'item' => (int)$r['itmid'], 'name' => api_text($r['itmname']), 'price' => (int)$r['itmbuyprice'], 'shop_pays' => (int)$r['itmsellprice']],
            $db->all('SELECT `s`.`shopNAME`, `i`.`itmid`, `i`.`itmname`, `i`.`itmbuyprice`, `i`.`itmsellprice` FROM `shops` AS `s` INNER JOIN `shopitems` AS `x` ON `x`.`sitemSHOP` = `s`.`shopID` INNER JOIN `items` AS `i` ON `i`.`itmid` = `x`.`sitemITEMID`
                      WHERE `s`.`shopLOCATION` = ? AND `i`.`itmbuyable` = 1 ORDER BY `s`.`shopID`, `i`.`itmbuyprice`, `i`.`itmid` LIMIT 500', [$city])),
        'item_market' => array_map(fn (array $r): array => ['item' => (int)$r['imITEM'], 'name' => api_text($r['itmname']), 'for' => $r['imCURRENCY'], 'cheapest' => (int)$r['least'], 'how_many' => (int)$r['n']],
            $db->all('SELECT `m`.`imITEM`, `m`.`imCURRENCY`, MIN(`m`.`imPRICE`) AS `least`, SUM(`m`.`imQTY`) AS `n`, `i`.`itmname` FROM `itemmarket` AS `m` INNER JOIN `items` AS `i` ON `i`.`itmid` = `m`.`imITEM` GROUP BY `m`.`imITEM`, `m`.`imCURRENCY`, `i`.`itmname` ORDER BY `i`.`itmname` LIMIT 500')),
        'shares' => array_map(fn (array $s): array => ['symbol' => $s['symbol'], 'name' => api_text($s['name']), 'price' => (int)$s['price'], 'before' => (int)$s['prev']], $db->all('SELECT `symbol`, `name`, `price`, `prev` FROM `v3_stocks` ORDER BY `symbol`'))];
}

function api_wanted(): array
{
    $b = wanted_current();
    if ($b === null) {
        return ['target' => null];
    }
    return ['target' => ['name' => api_text(MCC_WANTED[$b['villain']]['name'] ?? $b['villain']), 'crime' => api_text(MCC_WANTED[$b['villain']]['crime'] ?? ''), 'city' => ['id' => (int)$b['city'], 'name' => api_text(city_name((int)$b['city']))],
        'status' => $b['status'], 'health' => (int)$b['health'], 'max_health' => (int)$b['maxhealth'], 'pot' => (int)$b['pot'], 'leaves' => (int)$b['ends']]];
}

function api_turf(): array
{
    $out = [];
    foreach (turf_standings() as $id => $c) {
        $gang = fn (array $g): array => ['id' => $g['gang'], 'name' => api_text($g['name']), 'points' => $g['points']];
        $out[] = ['city' => $id, 'name' => api_text($c['name']), 'from_level' => $c['min_level'], 'pays' => $c['payout'], 'holder' => $c['holder'] === null ? null : $gang($c['holder']), 'top' => array_map($gang, $c['top'])];
    }
    return ['week' => turf_week(), 'pays_at' => time() + turf_week_left(), 'cities' => $out];
}

function api_calendar(): array
{
    $h = happening_now();
    return ['now' => $h === null ? null : ['name' => api_text($h['name']), 'rules' => array_map('api_text', $h['rules']), 'until' => $h['to']],
        'year' => array_map(fn (array $e): array => ['key' => $e['key'], 'name' => api_text($e['name']), 'about' => api_text($e['text']), 'from' => $e['from'], 'to' => $e['to'], 'on' => $e['on']], year_ahead(count(MCC_YEAR)))];
}

function api_ladders(): array
{
    $list = function (array $rows): array {
        $out = [];
        foreach ($rows as $i => $r) {
            $out[] = ['place' => $i + 1, 'id' => (int)$r['userid'], 'name' => $r['username'], 'level' => (int)$r['level'], 'points' => (int)$r['points']];
        }
        return $out;
    };
    $bands = [];
    foreach (array_keys(MCC_LADDER_BANDS) as $b) {
        $bands[] = ['levels' => ladder_band_name($b), 'top' => $list(ladder_week(5, $b))];
    }
    return ['week' => turf_week(), 'points_for' => MCC_LADDER_POINTS, 'overall' => $list(ladder_week(10)), 'bands' => $bands];
}

/** Which scope each part of do=me belongs to. What is not listed goes with any key. */
const MCC_API_ME = ['level' => 'profile', 'exp' => 'profile', 'city' => 'profile', 'gang' => 'profile', 'daily' => 'profile', 'progress' => 'profile', 'achievements' => 'profile', 'bounty_on_you' => 'profile', 'unread' => 'profile',
    'money' => 'money', 'crystals' => 'money', 'bank' => 'money', 'cyberbank' => 'money', 'bars' => 'bars', 'hospital_minutes' => 'bars', 'jail_minutes' => 'bars', 'stats' => 'stats'];

/** Everything about the player themselves, or only the parts $scopes allow. */
function api_me(int $userid, ?array $scopes = null): ?array
{
    global $db;
    $u = $db->row('SELECT `u`.*, `us`.`strength`, `us`.`agility`, `us`.`guard`, `us`.`labour`, `us`.`IQ`, `c`.`cityname`, `g`.`gangNAME`
                   FROM `users` AS `u` INNER JOIN `userstats` AS `us` ON `us`.`userid` = `u`.`userid`
                   LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` = ?', [$userid]);
    if ($u === null) {
        return null;
    }
    $daily = function_exists('daily_status') ? daily_status($userid, (int)$u['level']) : null;
    $all = [
        'id' => (int)$u['userid'], 'name' => $u['username'], 'level' => (int)$u['level'], 'exp' => (float)$u['exp'],
        'money' => (int)$u['money'], 'crystals' => (int)$u['crystals'],
        'bank' => (int)$u['bankmoney'] >= 0 ? (int)$u['bankmoney'] : null, 'cyberbank' => (int)$u['cybermoney'] >= 0 ? (int)$u['cybermoney'] : null,
        'bars' => ['energy' => [(int)$u['energy'], (int)$u['maxenergy']], 'will' => [(int)$u['will'], (int)$u['maxwill']], 'brave' => [(int)$u['brave'], (int)$u['maxbrave']],
                   'health' => [(int)$u['hp'], (int)$u['maxhp']]],
        'stats' => ['strength' => (float)$u['strength'], 'agility' => (float)$u['agility'], 'guard' => (float)$u['guard'], 'labour' => (float)$u['labour'], 'iq' => (float)$u['IQ']],
        'city' => ['id' => (int)$u['location'], 'name' => $u['cityname']],
        'gang' => (int)$u['gang'] > 0 ? ['id' => (int)$u['gang'], 'name' => html_entity_decode((string)$u['gangNAME'], ENT_QUOTES, 'ISO-8859-1')] : null,
        'hospital_minutes' => (int)$u['hospital'], 'jail_minutes' => (int)$u['jail'],
        'unread' => ['events' => (int)$u['new_events'], 'mail' => (int)$u['new_mail']],
        'daily' => $daily === null ? null : ['claimed_today' => $daily['claimed'], 'streak' => $daily['streak'], 'best' => $daily['best']],
        'progress' => function_exists('progress_all') ? progress_all($userid) : [],
        'achievements' => function_exists('achievements_earned') ? array_keys(achievements_earned($userid)) : [],
        'bounty_on_you' => function_exists('bounty_on') ? bounty_on($userid) : 0,
    ];
    if ($scopes === null) {
        return $all;
    }
    $out = array_filter($all, fn (string $part): bool => !isset(MCC_API_ME[$part]) || in_array(MCC_API_ME[$part], $scopes, true), ARRAY_FILTER_USE_KEY);
    return count($out) === count($all) ? $out : $out + ['withheld' => array_values(array_keys(array_diff_key($all, $out)))];
}

/** What anyone may know about another player (what their profile page shows). */
function api_player(int $id): ?array
{
    global $db;
    $u = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`gang`, `u`.`location`, `u`.`hospital`, `u`.`jail`, `u`.`laston`, `u`.`signedup`, `u`.`donatordays`, `u`.`user_level`,
                          `c`.`cityname`, `g`.`gangNAME`
                   FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` = ?', [$id]);
    if ($u === null) {
        return null;
    }
    return [
        'id' => (int)$u['userid'], 'name' => $u['username'], 'level' => (int)$u['level'],
        'city' => ['id' => (int)$u['location'], 'name' => $u['cityname']],
        'gang' => (int)$u['gang'] > 0 ? ['id' => (int)$u['gang'], 'name' => html_entity_decode((string)$u['gangNAME'], ENT_QUOTES, 'ISO-8859-1')] : null,
        'in_hospital' => (int)$u['hospital'] > 0, 'in_jail' => (int)$u['jail'] > 0,
        'last_seen' => (int)$u['laston'], 'joined' => (int)$u['signedup'], 'donator' => (int)$u['donatordays'] > 0, 'npc' => (int)$u['user_level'] === 0,
        'achievements' => function_exists('achievements_earned') ? count(achievements_public(achievements_earned($id))) : 0,
        'bounty' => function_exists('bounty_on') ? bounty_on($id) : 0,
    ];
}

/** The game as a whole. */
function api_game(): array
{
    global $db, $set;
    $u = $db->row('SELECT COUNT(*) AS `players`, COALESCE(SUM(`money`), 0) AS `money`, COALESCE(SUM(`crystals`), 0) AS `crystals`, COALESCE(MAX(`level`), 0) AS `top_level`,
                          SUM(`laston` > ?) AS `online`, SUM(`laston` > ?) AS `today`, (SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1) AS `residents` FROM `users` WHERE `user_level` <> 0' . cast_not_sql('`userid`'), [time() - 900, time() - 86400]);
    return [
        'name' => $set['game_name'] ?? '', 'engine' => MCC_ENGINE_VERSION, 'time' => time(),
        'players' => (int)$u['players'], 'online_now' => (int)$u['online'], 'active_today' => (int)$u['today'], 'highest_level' => (int)$u['top_level'], 'residents' => (int)$u['residents'],
        'money_in_pockets' => (int)$u['money'], 'crystals_in_pockets' => (int)$u['crystals'],
        'gangs' => (int)$db->value('SELECT COUNT(*) FROM `gangs` WHERE `gangID` NOT IN (SELECT `gang` FROM `v4_resident_gangs`)'),
        'open_bounties' => (int)$db->value("SELECT COALESCE(SUM(`amount`), 0) FROM `v3_bounties` WHERE `status` = 'open'"),
    ];
}

/** A leaderboard: [['rank' => 1, 'id' => , 'name' => , 'value' => ], ...]. Staff accounts and NPCs are left out. */
function api_top(string $by, int $limit = 10): array
{
    global $db;
    $limit = max(1, min($limit, 50));
    if (!isset(MCC_API_TOP[$by])) {
        return [];
    }
    if ($by === 'level') {
        $rows = $db->all("SELECT `userid`, `username`, `level` AS `value` FROM `users` WHERE `user_level` = 1" . staff_off_boards('users') . " ORDER BY `level` DESC, `exp` DESC, `userid` LIMIT {$limit}");
    } elseif ($by === 'achievements') {
        $keys = array_keys(achievements_public(MCC_ACHIEVEMENTS));          // as api_player() counts them: the difference would give the private ones away
        $rows = $db->all("SELECT `u`.`userid`, `u`.`username`, COUNT(*) AS `value` FROM `v3_achievements` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid`
                          WHERE `a`.`ach` IN (" . implode(',', array_fill(0, count($keys), '?')) . ") AND `u`.`user_level` = 1" . staff_off_boards('u') . " GROUP BY `u`.`userid`, `u`.`username` ORDER BY `value` DESC, `u`.`userid` LIMIT {$limit}", $keys);
    } else {
        $rows = $db->all("SELECT `u`.`userid`, `u`.`username`, `p`.`amount` AS `value` FROM `v3_progress` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid`
                          WHERE `p`.`stat` = ? AND `p`.`amount` > 0 AND `u`.`user_level` = 1" . staff_off_boards('u') . " ORDER BY `p`.`amount` DESC, `u`.`userid` LIMIT {$limit}", [$by]);
    }
    $out = [];
    foreach ($rows as $i => $r) {
        $out[] = ['rank' => $i + 1, 'id' => (int)$r['userid'], 'name' => $r['username'], 'value' => (int)$r['value']];
    }
    return $out;
}

/** Where a player stands for one counter: their rank among players who have any (1 is top), or null with none. */
function api_rank(int $userid, string $stat): ?int
{
    global $db;
    $mine = (int)$db->value('SELECT `amount` FROM `v3_progress` WHERE `userid` = ? AND `stat` = ?', [$userid, $stat], 0);
    if ($mine <= 0) {
        return null;
    }
    return 1 + (int)$db->value('SELECT COUNT(*) FROM `v3_progress` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`stat` = ? AND `p`.`amount` > ? AND `u`.`user_level` = 1' . cast_not_sql(), [$stat, $mine]);
}

/** api_rank() for every counter a player has, in one query: ['crimes' => 3, ...]. */
function api_ranks(int $userid): array
{
    global $db;
    $rows = $db->all('SELECT `m`.`stat`, 1 + (SELECT COUNT(*) FROM `v3_progress` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid`
        WHERE `p`.`stat` = `m`.`stat` AND `p`.`amount` > `m`.`amount` AND `u`.`user_level` = 1' . cast_not_sql() . ') AS `rank` FROM `v3_progress` AS `m` WHERE `m`.`userid` = ? AND `m`.`amount` > 0', [$userid]);
    return array_map('intval', array_column($rows, 'rank', 'stat'));
}

/** What the sidebar shows, plus the bell: money, gold, level, each bar as [now, max, percent, label]. */
function api_live(int $userid): ?array
{
    global $db;
    $u = $db->row('SELECT `money`, `crystals`, `level`, `exp`, `energy`, `maxenergy`, `will`, `maxwill`, `brave`, `maxbrave`, `hp`, `maxhp`, `hospital`, `jail`, `userid`, `location`, `gang` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($u === null) {
        return null;
    }
    $pc = fn ($now, $max): int => (int)min(100, floor((float)$now / max(1, (float)$max) * 100));
    $need = (int)(((int)$u['level'] + 1) ** 3 * 2.2);
    $bars = [];
    foreach (['energy' => 'maxenergy', 'will' => 'maxwill', 'brave' => 'maxbrave', 'hp' => 'maxhp'] as $bar => $max) {
        $p = $pc($u[$bar], $u[$max]);
        $bars[$bar] = ['now' => (int)$u[$bar], 'max' => (int)$u[$max], 'percent' => $p, 'label' => $bar === 'brave' ? (int)$u[$bar] . '/' . (int)$u[$max] : $p . '%'];
    }
    $bars['exp'] = ['now' => (float)$u['exp'], 'max' => $need, 'percent' => $pc($u['exp'], $need), 'label' => $pc($u['exp'], $need) . '%'];
    return ['money' => (int)$u['money'], 'money_text' => html_entity_decode(money_formatter((int)$u['money']), ENT_QUOTES, 'ISO-8859-1'), 'crystals' => (int)$u['crystals'], 'level' => (int)$u['level'],
            'bars' => $bars, 'hospital' => (int)$u['hospital'], 'jail' => (int)$u['jail'], 'notifications' => notify_summary($userid), 'chat' => chat_unread($u)];
}

