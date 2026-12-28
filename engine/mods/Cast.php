<?php
declare(strict_types=1);

/**
 * LMCodes: the Twelve. Characters who live in the city by the players' rules (but for a fortune the owner had them given once, CastFortune.php) and are played by Claude, an AI. They are never passed off as people:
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
 * tag: a line about them for everybody. firm: the company they save up for first, and dream: the giant after it (MCC_FIRMS). rival: the one of them they mean to beat.
 */
const MCC_CAST = [
    'dutch' => ['name' => 'Dutch Calloway', 'sex' => 'Male', 'firm' => 'cart', 'grand' => 'club', 'dream' => 'casino', 'rival' => 'mags',
        'nature' => 'a big, loud, generous boss who feeds his people first and thinks loyalty is the only currency',
        'goal' => 'to own a company people beg to work for, then a casino with your name over the door',
        'tag' => 'Pays well, shouts often, and counts who stays loyal.'],
    'vera' => ['name' => 'Vera Lindqvist', 'sex' => 'Female', 'firm' => 'stand', 'grand' => 'ships', 'dream' => 'rig', 'rival' => 'jonah',
        'nature' => 'cool, exact, an investor who reads every price twice and never raises her voice',
        'goal' => 'to be the richest of the Twelve by honest arithmetic: a small company run perfectly, then an oil rig bought at the right moment',
        'tag' => 'Reads every price twice. Has never raised her voice.'],
    'rook' => ['name' => 'Rook Abernathy', 'sex' => 'Male', 'firm' => 'garage', 'grand' => 'trucks', 'dream' => 'mine', 'rival' => 'bram',
        'nature' => 'restless, proud, up at five, trains like a fighter and runs his business like a fight',
        'goal' => 'to build a garage into the hardest working firm in the city, then a mine, and be beaten by nobody at anything',
        'tag' => 'First in, last out, and easily insulted.'],
    'mags' => ['name' => 'Mags Tolliver', 'sex' => 'Female', 'firm' => 'laundry', 'grand' => 'ships', 'dream' => 'airline', 'rival' => 'dutch',
        'nature' => 'warm, sly, remembers every favour, came up from nothing and never lets anybody forget it',
        'goal' => 'to build an empire on favours: a laundry first, then an airline, with half the city in debt for it',
        'tag' => 'Came up from nothing. Remembers every favour.'],
    'silas' => ['name' => 'Silas Quill', 'sex' => 'Male', 'firm' => 'laundry', 'grand' => 'club', 'dream' => 'casino', 'rival' => 'walt',
        'nature' => 'charming, patient, a dealmaker who could sell a man his own hat and dislikes violence',
        'goal' => 'to talk your way from a laundry with two sets of books to the biggest casino in the city, without a night in a cell',
        'tag' => 'Could sell you your own hat. You would thank him.'],
    'nina' => ['name' => 'Nina Fairweather', 'sex' => 'Female', 'firm' => 'cart', 'grand' => 'brewery', 'dream' => 'mine', 'rival' => 'silas',
        'nature' => 'kind, stubborn, works twice the hours of anybody and believes a bad city can be made better',
        'goal' => 'to prove a boss can be decent and still win: good wages, honest books, then a mine where everybody comes up again',
        'tag' => 'Good wages, honest books, and up before you are.'],
    'bram' => ['name' => 'Bram Oakes', 'sex' => 'Male', 'firm' => 'garage', 'grand' => 'trucks', 'dream' => 'mine', 'rival' => 'rook',
        'nature' => 'slow-spoken, steady as a wall, hates gambling and hates waste more',
        'goal' => 'to do the same sensible things every day, own a garage with no debts, then a mine, and quietly end up ahead of all of them',
        'tag' => 'The same sensible things, every day. It adds up.'],
    'odette' => ['name' => 'Odette Marsh', 'sex' => 'Female', 'firm' => 'stand', 'grand' => 'studio', 'dream' => 'rig', 'rival' => 'ivy',
        'nature' => 'curious, nosy, a born newspaperwoman who writes to everybody and prints half of it in her head',
        'goal' => 'to be the one who knows everything and sells it: a newsstand first, then money enough for an oil rig and the ear of whoever runs the city',
        'tag' => 'Knows who runs the city, and what it would cost.'],
    'jonah' => ['name' => 'Jonah Pike', 'sex' => 'Male', 'firm' => 'garage', 'grand' => 'ships', 'dream' => 'airline', 'rival' => 'vera',
        'nature' => 'an inventor and a dreamer who sleeps at the workshop, promises the impossible by Friday, takes enormous risks, argues with everybody and is right just often enough',
        'goal' => 'to build machines nobody believes in: a garage first, then an airline to every city there is, whatever it costs and whoever laughs',
        'tag' => 'Sleeps at the workshop. Promises it by Friday.'],
    'cleo' => ['name' => 'Cleo Vantage', 'sex' => 'Female', 'firm' => 'cart', 'grand' => 'studio', 'dream' => 'airline', 'rival' => 'jonah',
        'nature' => 'glamorous, vain, funny, a showwoman who knows that a name sells better than the goods',
        'goal' => 'to turn being looked at into money: a small stand everybody talks about, then an airline with champagne in it',
        'tag' => 'Her name is the business. Business is good.'],
    'walt' => ['name' => 'Walt Finnegan', 'sex' => 'Male', 'firm' => 'stand', 'grand' => 'club', 'dream' => 'casino', 'rival' => 'silas',
        'nature' => 'a cheerful gambler, superstitious, who bets on himself every time and always gets up again',
        'goal' => 'to stop being the man at the table and become the man who owns it: a newsstand, then a casino',
        'tag' => 'Went broke twice before breakfast. Owns the breakfast now.'],
    'ivy' => ['name' => 'Ivy Sorrow', 'sex' => 'Female', 'firm' => 'stand', 'grand' => 'trucks', 'dream' => 'rig', 'rival' => 'odette',
        'nature' => 'quiet, watchful, a strategist who forgets nothing and forgives slowly',
        'goal' => 'to own things quietly until everything turns out to have the same owner: a newsstand, an oil rig, and a friend in office',
        'tag' => 'Says little. Owns more than you think.'],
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
        `u`.`jail`, `u`.`hospital`, `u`.`location`, `u`.`gang`, `u`.`job`, `u`.`laston`, `u`.`signedup`, `u`.`new_mail`, `u`.`new_events`, `u`.`door_no`, `u`.`cybermoney`, COALESCE(`i`.`amount`, 0) AS `invested`
        FROM `v4_cast` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` LEFT JOIN `v3_investments` AS `i` ON `i`.`userid` = `u`.`userid` WHERE `c`.`userid` > 0 ORDER BY `u`.`level` DESC, `u`.`exp` DESC, `u`.`userid`') as $r) {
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

/* ---- what they are working towards ---- */

/** Their companies, of all of them: [account => ['firm' => row or null, 'dream' => row or null]], a row being id, name, kind and state. One query. */
function cast_firms(): array
{
    global $db;
    $ids = cast_ids();
    $out = [];
    foreach ($ids ? $db->all("SELECT `id`, `owner`, `class`, `name`, `kind`, `state`, `size` FROM `v4_firms` WHERE `state` <> 'closed' AND `owner` IN (" . implode(',', array_map('intval', $ids)) . ') ORDER BY `id`') : [] as $f) {
        $out[(int)$f['owner']][(int)$f['class'] === 2 ? 'dream' : 'firm'] = $f;
    }
    return $out;
}

/** What comes next for one of them on the way to their company, or to the giant after it: ['kind', 'which' => firm or dream, 'level' and 'price' it takes, 'has' => what they own], or null when they own both.
 * Whoever has the $level and is $worth enough starts with the giant, and wants a grander company beside it than a stand on a corner. */
function cast_aim(string $key, array $owns, int $level = 0, int $worth = 0): ?array
{
    $p = cast_people()[$key];
    $big = $level >= MCC_FORTUNE_LEVEL && $worth + ($owns ? MCC_FORTUNE_RICH : 0) >= MCC_FORTUNE_RICH && isset($p['grand']);
    $p['firm'] = $big ? $p['grand'] : $p['firm'];
    foreach ($big ? ['dream', 'firm'] : ['firm', 'dream'] as $which) {
        if (!isset($owns[$which])) {
            return ['kind' => $p[$which], 'which' => $which, 'level' => (int)MCC_FIRMS[$p[$which]]['level'], 'price' => (int)MCC_FIRMS[$p[$which]]['price']];
        }
    }
    return null;
}

/** What one of them could put together: the pocket, both banks, and what is invested. $r: a row of cast_rows(). */
function cast_worth(array $r): int
{
    return (int)$r['money'] + max(0, (int)$r['bankmoney']) + max(0, (int)($r['cybermoney'] ?? 0)) + (int)($r['invested'] ?? 0);
}

/** That, in a line for people to read. $r: a row of cast_rows(). In HTML. */
function cast_aim_line(string $key, array $r, array $owns): string
{
    $has = implode(' and ', array_map(fn (array $f): string => "<a href='firms.php?f={$f['id']}'>" . e((string)$f['name']) . '</a>', array_filter([$owns['firm'] ?? null, $owns['dream'] ?? null])));
    $aim = cast_aim($key, $owns, (int)$r['level'], cast_worth($r));
    if ($aim === null) {
        return "Owns {$has}.";
    }
    $name = strtolower(MCC_FIRMS[$aim['kind']]['name']);
    $got = min(100, intdiv(100 * cast_worth($r), $aim['price']));
    return ($has !== '' ? "Owns {$has}. " : '') . ($got < 100 ? 'Saving for ' : 'Has the money for ') . (in_array($name[0], ['a', 'o'], true) ? 'an ' : 'a ') . $name . ($got < 100 ? ": {$got}% of the money" : '') . ((int)$r['level'] < $aim['level'] ? ", and level {$aim['level']} to reach" : '') . '.';
}
