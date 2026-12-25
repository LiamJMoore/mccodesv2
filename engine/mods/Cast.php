<?php
declare(strict_types=1);

/**
 * LMCodes: the Twelve. Characters who live in the city by the players' rules and are played by Claude, an AI. They are never passed off as people:
 * the mark is in the name, and no player may have it in theirs.
 *
 * This file is who they are and whether they are about. CastPlay.php makes their moves and CastView.php shows them.
 *
 * Each has an ordinary account, opened by the same code as anybody's (account_create()), with no email, no address, a login name nobody is told and
 * a password that does not exist. Nobody can log in as one, get a link to one, or be brought here by one.
 * Off is off: with `cast_on` at 0 nothing here moves, and the accounts stand where they stood.
 */
const MCC_CAST_MARK = ' (AI)';
const MCC_CAST_JOB = 'cast';               // what their requests are called in v4_writer_log: the name of their purse (MCC_WRITER_PURSES)
const MCC_CAST_TRAIN = 300;                // seconds between one arriving and the next: twelve of them within the hour
/**
 * Who they are. name: without the mark (cast_full() has it on). nature and goal: said to the one who plays them, after "You are" and "What you want".
 * tag: a line about them for everybody.
 */
const MCC_CAST = [
    'dutch' => ['name' => 'Dutch Calloway', 'sex' => 'Male', 'nature' => 'a big, loud, generous man who thinks loyalty is the only currency', 'goal' => 'to build a gang of your own (or rise in one) and have people say your name with care', 'tag' => 'Loud, generous, and counting who stays loyal.'],
    'vera' => ['name' => 'Vera Lindqvist', 'sex' => 'Female', 'nature' => 'cool, exact, reads every price twice, never raises her voice', 'goal' => 'to own a company and be the richest of the newcomers, by honest arithmetic', 'tag' => 'Reads every price twice. Has never raised her voice.'],
    'rook' => ['name' => 'Rook Abernathy', 'sex' => 'Male', 'nature' => 'restless, proud, easily insulted, trains like a fighter', 'goal' => 'to be the one nobody wants to meet in the street: strength, weapons, won fights', 'tag' => 'Trains like a fighter, and is easily insulted.'],
    'mags' => ['name' => 'Mags Tolliver', 'sex' => 'Female', 'nature' => 'warm, sly, remembers every favour, a born organiser', 'goal' => 'to get people working together, collect favours, and end up running something', 'tag' => 'Remembers every favour, in both directions.'],
    'silas' => ['name' => 'Silas Quill', 'sex' => 'Male', 'nature' => 'charming, patient, morally flexible, a con man who dislikes violence', 'goal' => 'to climb by crime and cunning without ever spending a night in a cell', 'tag' => 'Charming, patient, and never where the police are.'],
    'nina' => ['name' => 'Nina Fairweather', 'sex' => 'Female', 'nature' => 'kind, stubborn, believes a bad city can be made better', 'goal' => 'to earn honestly, help those who are down, and prove kindness is not stupidity', 'tag' => 'Thinks this city can be made better. Has been told.'],
    'bram' => ['name' => 'Bram Oakes', 'sex' => 'Male', 'nature' => 'slow-spoken, steady as a wall, hates gambling', 'goal' => 'to do the same sensible things every day and quietly end up ahead', 'tag' => 'The same sensible things, every day.'],
    'odette' => ['name' => 'Odette Marsh', 'sex' => 'Female', 'nature' => 'curious, nosy, a born reporter who writes to everybody', 'goal' => 'to know everybody and everything: who runs the city, who is rising, who is lying', 'tag' => 'Wants to know who runs the city, and who is lying.'],
    'jonah' => ['name' => 'Jonah Pike', 'sex' => 'Male', 'nature' => 'a dreamer with itchy feet and a sailor\'s luck', 'goal' => 'to travel, trade between the cities, and see all of them', 'tag' => 'Itchy feet, and a sailor\'s luck.'],
    'cleo' => ['name' => 'Cleo Vantage', 'sex' => 'Female', 'nature' => 'glamorous, vain, funny, spends before she earns', 'goal' => 'to be famous and be seen to be: clothes, a fine house, a name on the lists', 'tag' => 'Spends it before she earns it, and looks well on it.'],
    'walt' => ['name' => 'Walt Finnegan', 'sex' => 'Male', 'nature' => 'a cheerful gambler, superstitious, always sure of the next one', 'goal' => 'to win big on something: cards, dogs, races, shares, and to keep it this time', 'tag' => 'Always sure of the next one.'],
    'ivy' => ['name' => 'Ivy Sorrow', 'sex' => 'Female', 'nature' => 'quiet, watchful, forgets nothing and forgives slowly', 'goal' => 'to find out who has the real power in this city, get close to them, and take some', 'tag' => 'Forgets nothing. Forgives slowly.'],
];

/* ---- names ---- */

/** Whether a name is one of theirs. No query: the mark is in the name. */
function cast_named(?string $name): bool
{
    return $name !== null && str_ends_with($name, MCC_CAST_MARK);
}

/** Whether a name somebody has typed has their mark in it, the beginning of it at the end, or something made to look like it. For names players choose, whatever they are names of. */
function cast_marked(string $name): bool
{
    return preg_match('/[(\[{<]\s*a(?:[\s._-]*[i1|!](?![a-z0-9])|\s*l\s*[)\]}>]|[\s._-]*$)/i', $name) === 1;
}

/** Why somebody may not go by a name because of them, or ''. For the names of people: these hold no brackets, so "Dutch Calloway AI" is as near as anybody gets. */
function cast_name_wrong(string $name): string
{
    // " AI" and " A1", and "SorrowAI" where the capitals make two words of it. Not "Big Al", who has always been about
    if (cast_marked($name) || preg_match('/[\s_]a[\s_]*[i1][\s_]*$/i', $name) === 1 || preg_match('/[a-z]A[I1][\s_]*$/', $name) === 1) {
        return 'Only characters played by an AI are called that. Choose another.';
    }
    $looks = cast_looks($name);
    foreach (MCC_CAST as $p) {
        if (str_contains($looks, cast_looks($p['name']))) {
            return 'That name is somebody else\'s. Choose another.';
        }
    }
    return '';
}

/** A name as it is taken for across a street: without its disguises (staff_unmask()), l and I the same, rn an m, no spaces, and no letter twice running. */
function cast_looks(string $name): string
{
    return (string)preg_replace('/([a-z])\1+/', '$1', str_replace(['rn', 'l'], ['m', 'i'], str_replace(' ', '', staff_unmask($name))));
}

/** The name without its mark: only for places that show the mark themselves. */
function cast_plain(string $name): string
{
    return cast_named($name) ? substr($name, 0, -strlen(MCC_CAST_MARK)) : $name;
}

/** The name they go by in the game. */
function cast_full(string $key): string
{
    return MCC_CAST[$key]['name'] . MCC_CAST_MARK;
}

/** key => ['name', 'nature', 'goal', 'sex', 'tag'] */
function cast_people(): array
{
    return MCC_CAST;
}

/* ---- who is here ---- */

/** The numbers of all their accounts, wherever they are. From the settings: no query on a page. */
function cast_ids(): array
{
    global $db;
    $text = $GLOBALS['set']['cast_ids'] ?? ($GLOBALS['mcc_cast_ids'] ??= (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'cast_ids'", [], ''));
    return $text === '' ? [] : array_map('intval', explode(',', (string)$text));
}

function cast_is(int $userid): bool
{
    return $userid > 0 && in_array($userid, cast_ids(), true);
}

/** ' AND `u`.`userid` NOT IN (...)', or '' while there are none: for whatever counts players. $column is written by the caller, never by a visitor. */
function cast_not_sql(string $column = '`u`.`userid`'): string
{
    $ids = cast_ids();
    return $ids === [] ? '' : " AND {$column} NOT IN (" . implode(',', $ids) . ')';
}

/** Staff have deleted an account that was one of theirs: what is kept about them goes with it, so that the number is nobody's and somebody new gets off the train under the name. Call it in the same transaction. */
function cast_forget(int $userid): void
{
    global $db;
    $key = cast_is($userid) ? $db->value('SELECT `key` FROM `v4_cast` WHERE `userid` = ?', [$userid]) : null;
    if ($key === null) {
        return;
    }
    foreach (['v4_cast', 'v4_cast_log', 'v4_cast_diary'] as $table) {
        $db->run("DELETE FROM `{$table}` WHERE `key` = ?", [$key]);
    }
    setting_put('cast_ids', implode(',', array_diff(cast_ids(), [$userid])));
    unset($GLOBALS['mcc_cast_gone']);
}

/** Everybody with an account, by userid: the row of v4_cast (without the page they are looking at: cast_row() has that) and how they stand in the game. */
function cast_rows(): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `c`.`key`, `c`.`userid`, `c`.`state`, `c`.`due`, `c`.`since`, `c`.`notes`, `c`.`url`, `c`.`day`, `c`.`moves`, `c`.`letters`, `c`.`fights`, `c`.`sitting`, `c`.`last`, `c`.`what`, `c`.`came`, `c`.`why`, `c`.`fails`, `c`.`marks`,
        `u`.`username`, `u`.`gender`, `u`.`level`, `u`.`exp`, `u`.`money`, `u`.`crystals`, `u`.`bankmoney`, `u`.`energy`, `u`.`maxenergy`, `u`.`brave`, `u`.`maxbrave`, `u`.`will`, `u`.`maxwill`, `u`.`hp`, `u`.`maxhp`,
        `u`.`jail`, `u`.`hospital`, `u`.`location`, `u`.`gang`, `u`.`job`, `u`.`laston`, `u`.`signedup`, `u`.`new_mail`, `u`.`new_events`, `u`.`door_no`
        FROM `v4_cast` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`userid` > 0 ORDER BY `u`.`level` DESC, `u`.`exp` DESC, `u`.`userid`') as $r) {
        $out[(int)$r['userid']] = $r;
    }
    return $out;
}

/** One of them, all of the row in v4_cast and nothing else. */
function cast_row(string $key): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_cast` WHERE `key` = ?', [$key]);
}

/* ---- on and off, and the money ---- */

function cast_on(): bool
{
    return (string)($GLOBALS['set']['cast_on'] ?? '0') === '1';
}

/** Their month's limit, in millionths of a dollar. It is no part of the paper's. */
function cast_cap(): int
{
    return writer_cap(MCC_CAST_JOB);
}

/** What they have cost this calendar month, in millionths of a dollar. */
function cast_spent(): int
{
    return writer_spent(null, MCC_CAST_JOB);
}

/** How it stands, for the staff page. The key itself is never in it. */
function cast_state(): array
{
    global $db, $set;
    $n = array_map('intval', array_column($db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_cast` GROUP BY `state`'), 'n', 'state'));
    $hold = (int)($set['cast_hold'] ?? 0);
    return ['on' => cast_on(), 'key' => writer_key_real(), 'model' => writer_model(MCC_CAST_JOB), 'cap' => cast_cap(), 'spent' => cast_spent(), 'hold' => $hold > time() ? $hold : 0, 'hold_why' => (string)($set['cast_hold_why'] ?? ''),
        'fails' => (int)($set['cast_fails'] ?? 0), 'round_at' => (int)($set['cast_round_at'] ?? 0), 'clock_at' => (int)($set['engine_clock_at'] ?? 0),
        'here' => $n['here'] ?? 0, 'paused' => $n['paused'] ?? 0, 'away' => $n['away'] ?? 0, 'coming' => count(MCC_CAST) - ($n['here'] ?? 0) - ($n['paused'] ?? 0) - ($n['away'] ?? 0)];
}

/* ---- moving in ---- */

/**
 * Whoever's train is in gets off it. Returns how many did. Each comes once: the first call that finds them switched on writes down when each is due, an
 * account and its line in v4_cast are made together or not at all, and one call at a time does it. Costs nothing when all are here.
 */
function cast_move_in(?int $now = null): int
{
    global $db;
    if (!cast_on() || count(cast_ids()) >= count(MCC_CAST)) {
        return 0;
    }
    $now ??= time();
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_cast_in_', LEFT(MD5(DATABASE()), 16)), 0)") !== 1) {
        return 0;
    }
    $from = $_SERVER['REMOTE_ADDR'] ?? null;
    $_SERVER['REMOTE_ADDR'] = '';                          // they come from nowhere, and share it with nobody
    $made = 0;
    try {
        $known = array_column($db->all('SELECT `key` FROM `v4_cast`'), 'key');
        foreach (array_values(array_diff(array_keys(MCC_CAST), $known)) as $i => $key) {
            $db->run("INSERT IGNORE INTO `v4_cast` (`key`, `state`, `due`, `notes`, `things`, `page_text`, `marks`) VALUES (?, 'coming', ?, '', '', '', '')", [$key, $now + $i * MCC_CAST_TRAIN]);
        }
        foreach ($db->all("SELECT `key` FROM `v4_cast` WHERE `state` = 'coming' AND `userid` = 0 AND `due` <= ? ORDER BY `due`", [$now]) as $r) {
            if (!isset(MCC_CAST[$r['key']])) {
                continue;
            }
            $id = cast_open((string)$r['key'], $now);
            if (is_string($id)) {
                $db->exec('UPDATE `v4_cast` SET `due` = ?, `why` = ? WHERE `key` = ?', [$now + 3600, substr($id, 0, 255), $r['key']]);
                continue;
            }
            $made++;
        }
        setting_put('cast_ids', implode(',', array_column($db->all('SELECT `userid` FROM `v4_cast` WHERE `userid` > 0 ORDER BY `userid`'), 'userid')));
    } finally {
        if ($from === null) {
            unset($_SERVER['REMOTE_ADDR']);
        } else {
            $_SERVER['REMOTE_ADDR'] = $from;
        }
        $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_cast_in_', LEFT(MD5(DATABASE()), 16)))");
    }
    return $made;
}

/** One account, by the way everybody's is opened, and then its doors walled up. Its number, or a sentence saying why not. */
function cast_open(string $key, int $now): int|string
{
    global $db;
    return $db->transaction(function () use ($db, $key, $now): int|string {
        $id = account_create(cast_full($key), bin2hex(random_bytes(24)), '', MCC_CAST[$key]['sex'], MCC_START_MONEY);
        if (is_int($id)) {
            // as for residents: no password there is has this for its hash, and no form is told the login name
            $db->exec('UPDATE `users` SET `login_name` = ?, `userpass` = ? WHERE `userid` = ?', ['ai_' . bin2hex(random_bytes(12)), bin2hex(random_bytes(30)), $id]);
            $db->exec("UPDATE `v4_cast` SET `userid` = ?, `state` = 'here', `due` = ?, `since` = ?, `why` = '' WHERE `key` = ? AND `userid` = 0", [$id, $now, $now, $key]);
        }
        return $id;
    });
}
