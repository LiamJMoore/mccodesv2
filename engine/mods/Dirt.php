<?php
declare(strict_types=1);

/**
 * LMCodes: dirt. What one character in the game has on another: a photograph or a paper, one of a kind, good for one use.
 *
 * WHERE IT COMES FROM. Only from things the game itself wrote down, listed in DIRT_DEEDS: a heist, a horse that was got
 * at, a fight that was sold, a press in a cellar. dirt_deeds() reads them where they already are, so nothing is recorded
 * about anybody for this, and nothing here has ever heard of mail, chat, addresses, devices or accounts. A deed can be
 * caught once, by whoever was standing in the right place (dirt_look), or bought from the photographer (dirt_print_buy).
 * Characters and residents have small sins of their own (engine/dirt/words.php), so there is always somebody to catch.
 *
 * WHAT CAN BE DONE WITH IT. Ask for something (DirtAsk.php), sell it on the counter or to the paper, give it back, burn
 * it. Every one of those ends it. Nobody can type a word anywhere in this: a demand is a choice of lines and a choice of
 * prices. Secrets go stale by themselves.
 *
 * WHO IS LEFT ALONE. dirt_shielded() and dirt_open_sql(): anybody under DIRT_LEVEL, in their first DIRT_NEW_DAYS, away for DIRT_AWAY_DAYS,
 * on the staff, or on either one's black list. One person hears a demand at most once in DIRT_REST_DAYS, whoever sends it.
 *
 * MONEY. Shares are percent of ordinary_day(). Characters' money is new; money between players loses a tenth on the way.
 * tests/v4/dirt_money.php plays it out with these functions. Doing all of it every day comes to about 1% of a day.
 *
 * For other parts of the game:
 *     dirt_truce($a, $b)            until when two players have promised to leave each other alone, or 0
 *     dirt_note($target, 'pass', $ref, $city, $npc)      a computer-run person has seen a player do one of DIRT_DEEDS
 */
const DIRT_LEVEL = 8;                      // nobody under this is anybody's subject
const DIRT_DOOR = 4;                       // the level at which the darkroom lets you in
const DIRT_NEW_DAYS = 7;
const DIRT_AWAY_DAYS = 3;                  // not seen for this long: nothing can be asked of them
const DIRT_REST_DAYS = 4;                  // between one demand, or one appearance in the paper, and the next
const DIRT_LIVE = 2;                       // secrets there can be about one player at a time
const DIRT_WINDOW = 3 * 86400;             // how long after a deed it can still be caught
const DIRT_KEEPS = [4, 8];                 // days a print is worth anything, for a small thing and for a big one
const DIRT_HOLD = 6;                       // prints one person can have on the line
const DIRT_LOOKS = 4;                      // nights out with the camera in a day
const DIRT_ENERGY = 0.08;                  // of the energy bar, for one
const DIRT_SPOTTED = [22, 40];             // percent, that they see you when you go closer, and closer again
const DIRT_PAPERS = 2;                     // sales to the paper in a day
const DIRT_PAPER = [0.25, 0.45, 0.75];     // what the paper gives, by how bad it is, in percent of a day; half as much for a blur
const DIRT_COUNTER = [0.5, 1.0, 1.8];      // what one costs on the counter
const DIRT_COUNTER_CUT = 15;               // percent of that the darkroom keeps
const DIRT_PRINT = [0.35, 0.8];            // what the photographer wants, for somebody computer-run and for a player
const DIRT_HEAT = [5, 9, 13];              // points of heat for the one in the picture, when it is printed
const DIRT_SHARP = ['', 'A blur', 'Fairly clear', 'Every button'];

/**
 * The deeds. [how bad 1 to 3, where they are seen, the place and the pose it is drawn with, what is drawn beside them,
 *  the caption ("{name}, ..."), what the paper says after the name, what is seen: vague, plainer, plain]
 */
const DIRT_DEEDS = [
    'heist' => [3, 'quay', 'alley', 'walk', 'bag', 'leaving a job with more than they arrived with', 'was photographed leaving work with somebody else\'s bag',
        ['A van with its lamps off, and somebody walking away from it who does not look back.', 'They have a bag in each hand and are trying to walk as if they had not.', 'They stop under the only lamp in the street to change hands.']],
    'press' => [3, 'lane', 'office', 'lean', 'press', 'at the handle of a printing press, in a cellar', 'was photographed with ink to the elbows, and no newspaper',
        ['There is a cellar window at the height of your knees, with a coat hung over it.', 'The coat has slipped. Something in there goes round, and thumps, and goes round.', 'They hold a sheet up to the lamp, and so, from here, do you.']],
    'train' => [3, 'quay', 'rain', 'walk', 'sack', 'getting off the night train with more than they boarded with', 'was photographed getting off the night train with somebody else\'s post',
        ['A train standing very quietly where no train stops.', 'Somebody climbs down on the wrong side of it, and is handed something heavy.', 'There is a seal on the sack. They have hung their hat on the seal.']],
    'bout' => [2, 'rail', 'bar', 'crossed', 'envelope', 'in a corner of the gym, being told which round', 'was photographed listening to a man about a round',
        ['Two people at the back of the gym, who came separately.', 'One of them is holding up fingers. It is not a greeting.', 'The envelope goes across just as you find your focus.']],
    'nobble' => [2, 'rail', 'harbour', 'lean', 'horse', 'giving a racehorse something out of a paper bag', 'was photographed being kind to a favourite, the night before',
        ['Somebody is in with the horses, and it is not the hour for it.', 'They have a paper bag, and a soothing voice.', 'The horse looks at you. So, very nearly, do they.']],
    'ringer' => [2, 'rail', 'rain', 'hip', 'horse', 'painting a horse', 'was photographed beside a horse that was not yet dry',
        ['A lantern moving about in a stable, up and down, up and down.', 'It is a brush. That is a brush, and that is a tin.', 'The horse had a white foot when you got here.']],
    'port' => [2, 'quay', 'harbour', 'walk', 'crate', 'taking a crate for a walk along the quay', 'was photographed on the quay with cargo nobody had missed yet',
        ['Something heavy is being put down very gently.', 'One person, one crate, and a ship with a crate-shaped gap in her.', 'They rest it on a bollard and get their breath back, facing you.']],
    'still' => [2, 'lane', 'alley', 'hip', 'barrel', 'rolling a barrel through a door that is not on the plans', 'was photographed with a barrel, and the barrel was not theirs to explain',
        ['The drain in this lane smells of plums.', 'A cellar door, and somebody humming behind a barrel.', 'They roll it into the light to look at it. They are proud of it.']],
    'wash' => [2, 'cafe', 'office', 'sit', 'ledger', 'with two sets of books, and one pen', 'was photographed doing the accounts, both of them',
        ['A light on over a shop that shut at six.', 'Two ledgers. They look at one and write in the other.', 'They hold both of them up to compare, which is good of them.']],
    'pass' => [2, 'cafe', 'bar', 'easy', 'note', 'paying for something small with something that is not quite money', 'was photographed waiting, very patiently, for change',
        ['Somebody is buying one apple with a very large note.', 'The girl holds the note up to the light. So does the light.', 'You have the note, the apple, and the smile.']],
    'chase' => [1, 'steps', 'rain', 'walk', 'lamp', 'going one way while the police went the other', 'was photographed not being where the police were looking',
        ['A bell, going away. Somebody breathing, much nearer.', 'They are flat against the wall behind a door that a constable has just run past.', 'They step out and straighten their coat, for you, as it turns out.']],
    'quill' => [1, 'steps', 'lineup', 'brim', 'envelope', 'with a hand in a sergeant\'s pocket, putting something in', 'was photographed settling up with a sergeant',
        ['A sergeant with his back to the street, reading a wall.', 'Somebody walks past him slowly, and he is fatter by an envelope.', 'They both look at the camera. Neither of them can see it.']],
    'car' => [1, 'lane', 'alley', 'lean', 'car', 'getting into a car by the window', 'was photographed borrowing a car',
        ['There are two legs sticking out of a motor car.', 'The legs go in. The engine coughs, twice, and thinks about it.', 'They sit up behind the wheel and adjust the mirror, and there you both are.']],
    'soul' => [1, '', '', '', '', '', '', []],                // somebody from engine/souls/: 'souls' in the words
    'folk' => [1, '', '', '', '', '', '', []],                // a resident: 'folk' in the words
];
/** Where to stand: [name, what is there, the kind of thing that goes on in front of it]. */
const DIRT_SPOTS = [
    'quay' => ['The waterside', 'Cranes, cold hands, and vans that wait with their lamps off.', 'jobs, cargo and what comes off a train'],
    'lane' => ['Back of the workshops', 'Cellar windows at the height of your knees.', 'presses, barrels and cars'],
    'rail' => ['Between the gym and the stables', 'Straw one side, liniment the other.', 'fixed fights and fed horses'],
    'steps' => ['Opposite the precinct', 'Everybody who comes out looks both ways.', 'chases and envelopes'],
    'cafe' => ['A table in the window', 'One coffee lasts two hours, if you know how.', 'false notes and second ledgers'],
];

function dirt_words(string $of): array
{
    static $words = null;
    $words ??= require dirname(__DIR__) . '/dirt/words.php';
    return $words[$of];
}

/** A share of an ordinary day, in percent, as money. */
function dirt_sum(float $percent, int $level): int
{
    return max(5, (int)(round(ordinary_day($level) * $percent / 100 / 5) * 5));
}

/** The one from a list that belongs to a number. */
function dirt_of(array $list, int $seed): mixed
{
    return $list[$seed % count($list)];
}

// ---------------------------------------------------------------- who and what

/** The part of a query that says a player may not be anybody's subject. Three values: see dirt_open_values(). */
function dirt_open_sql(string $u = 'u'): string
{
    return "`{$u}`.`user_level` = 1 AND `{$u}`.`level` >= " . DIRT_LEVEL . " AND `{$u}`.`signedup` < ? AND `{$u}`.`laston` > ? AND `{$u}`.`fedjail` = 0
        AND NOT EXISTS (SELECT 1 FROM `blacklist` AS `bl` WHERE (`bl`.`bl_ADDER` = `{$u}`.`userid` AND `bl`.`bl_ADDED` = ?) OR (`bl`.`bl_ADDER` = ? AND `bl`.`bl_ADDED` = `{$u}`.`userid`))";
}

function dirt_open_values(int $me, ?int $now = null): array
{
    $now ??= time();
    return [$now - DIRT_NEW_DAYS * 86400, $now - DIRT_AWAY_DAYS * 86400, $me, $me];
}

/** Whether something can be made of this player by $me today (0: by somebody computer-run). Says why not, or null. $u is a row of users. */
function dirt_shielded(array $u, int $me): ?string
{
    global $db;
    $now = time();
    return match (true) {
        (int)$u['userid'] === $me => 'That is you.',
        (int)$u['user_level'] !== 1 => 'Not them. Staff are not to be leaned on, and do not lean.',
        (int)$u['level'] < DIRT_LEVEL || (int)$u['signedup'] > $now - DIRT_NEW_DAYS * 86400 => 'They are too new in town to be worth it. Leave them be.',
        (int)$u['fedjail'] > 0 || (int)$u['laston'] < $now - DIRT_AWAY_DAYS * 86400 => 'They have not been seen for days. You cannot put pressure on an empty house.',
        $me > 0 && $db->value('SELECT 1 FROM `blacklist` WHERE (`bl_ADDER` = ? AND `bl_ADDED` = ?) OR (`bl_ADDER` = ? AND `bl_ADDED` = ?) LIMIT 1', [$me, $u['userid'], $u['userid'], $me]) !== null => 'One of you has the other on a black list. That is the end of it.',
        $me > 0 && accounts_shared([$me, (int)$u['userid']]) !== [] => 'You two are a little too close for this to be business.',
        default => null,
    };
}

/**
 * Deeds players have done in the last few days that nobody has caught yet: [['deed', 'ref', 'target', 'city', 'at'], ...], newest
 * first. Read from where each system keeps its own. $where narrows it: 'city', 'target', 'spot'.
 */
function dirt_deeds(int $me, array $where = [], int $limit = 6): array
{
    global $db;
    $now = time();
    $from = $now - DIRT_WINDOW;
    $week = intdiv($now, 7 * 86400);
    $all = [
        'heist' => ["SELECT 'heist' AS `deed`, `h`.`id` AS `ref`, `c`.`userid` AS `target`, `h`.`city` AS `city`, `h`.`ended` AS `at` FROM `v4_heists` AS `h` INNER JOIN `v4_heist_crew` AS `c` ON `c`.`heist` = `h`.`id` WHERE `h`.`state` = 'won' AND `h`.`touched` > ? AND `h`.`ended` > ?", [$from, $from]],
        // counted out, chase and all. The line goes up through the cities and down again, so where a train ends up goes by its number, as in rail_times()
        'train' => ["SELECT 'train', `b`.`id`, `c`.`userid`, `s`.`cityid`, `b`.`ended` FROM `v4_rail_bands` AS `b` INNER JOIN `v4_rail_crew` AS `c` ON `c`.`band` = `b`.`id` AND `c`.`side` = 'r' AND `c`.`paid` > 0
            INNER JOIN (SELECT `cityid`, ROW_NUMBER() OVER (ORDER BY `cityminlevel`, `cityid`) - 1 AS `stop`, COUNT(*) OVER () - 1 AS `last` FROM (SELECT `cityid`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid` LIMIT 100) AS `l`) AS `s`
                ON `s`.`stop` = IF(MOD(`b`.`train`, 2 * `s`.`last`) < `s`.`last`, MOD(`b`.`train`, 2 * `s`.`last`) + 1, 2 * `s`.`last` - 1 - MOD(`b`.`train`, 2 * `s`.`last`))
            WHERE `b`.`state` = 'done' AND `b`.`train` > ? AND `b`.`ended` > ?", [rail_slot($from) - 24, $from]],
        'press' => ["SELECT 'press', `cut_at`, `userid`, `city`, `run_at` FROM `v4_funny` WHERE `quality` > 0 AND `run_at` > ?", [$from]],
        'pass' => ["SELECT 'pass', FLOOR(`last_at` / 86400), `userid`, `last_city`, `last_at` FROM `v4_funny` WHERE `last_at` > ?", [$from]],
        'bout' => ["SELECT 'bout', `id`, `a_user`, `city`, `done_at` FROM `v4_corner_bouts` WHERE `fix` = 'taken' AND `state` = 'done' AND `done_at` > ?", [$from]],
        'nobble' => ["SELECT `p`.`kind`, `p`.`race`, `p`.`userid`, `r`.`city`, `p`.`at` FROM `v4_track_plots` AS `p` INNER JOIN `v4_track_races` AS `r` ON `r`.`id` = `p`.`race` WHERE `p`.`kind` IN ('nobble', 'ringer') AND `p`.`at` > ?", [$from]],
        'port' => ["SELECT 'port', `serial`, `userid`, `city`, `touched` FROM `v4_port_jobs` WHERE `state` = 'away' AND `kind` IN ('lift', 'run') AND `touched` > ?", [$from]],
        'still' => ["SELECT 'still', {$week}, `userid`, `city`, `checked` FROM `v4_cellars` WHERE `checked` > ?", [$from]],
        'wash' => ["SELECT 'wash', {$week}, `owner`, `city`, LEAST({$now}, `tended` * 86400) FROM `v4_firms` WHERE `wash` > 0 AND `state` = 'open' AND `tended` > ?", [firm_today($from)]],      // `tended` is a day's number
        'chase' => ["SELECT 'chase', `id`, `userid`, `city`, `touched` FROM `v4_chases` WHERE `state` = 'clean' AND `touched` > ?", [$from]],
        'quill' => ["SELECT 'quill', `paid_at`, `userid`, `city`, `paid_at` FROM `v4_heat` WHERE `paid_at` > ?", [$from]],
        'car' => ["SELECT 'car', TO_DAYS(`day`), `userid`, `city`, UNIX_TIMESTAMP(`day`) FROM `v4_motor_jobs` WHERE `won` = 1 AND `day` > ?", [date('Y-m-d', $from)]],
    ];
    $spot = $where['spot'] ?? '';
    if ($spot !== '') {
        $all = array_filter($all, fn (string $k): bool => DIRT_DEEDS[$k][1] === $spot, ARRAY_FILTER_USE_KEY);
    }
    if (!$all) {
        return [];
    }
    $values = array_merge(...array_values(array_column($all, 1)), ...[dirt_open_values($me, $now), [$me]]);
    $more = '';
    foreach (['city', 'target'] as $k) {
        if (isset($where[$k])) {
            $more .= " AND `d`.`{$k}` = ?";
            $values[] = (int)$where[$k];
        }
    }
    // `deed` and the rest take their names from the first of the list, whichever that is
    $first = array_key_first($all);
    if ($first !== 'heist') {
        $all[$first][0] = preg_replace('/^SELECT (.+?), (.+?), (.+?), (.+?), (.+?) FROM/', 'SELECT $1 AS `deed`, $2 AS `ref`, $3 AS `target`, $4 AS `city`, $5 AS `at` FROM', $all[$first][0], 1);
    }
    return array_map(fn (array $r): array => ['deed' => $r['deed'], 'ref' => (int)$r['ref'], 'target' => (int)$r['target'], 'city' => (int)$r['city'], 'at' => (int)$r['at'], 'name' => $r['username']],
        $db->all('SELECT `d`.*, `u`.`username` FROM (' . implode(' UNION ALL ', array_column($all, 0)) . ') AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`target`
            WHERE ' . dirt_open_sql() . " AND `d`.`target` <> ?{$more}
            AND NOT EXISTS (SELECT 1 FROM `v4_dirt` AS `x` WHERE `x`.`deed` = CONVERT(`d`.`deed` USING latin1) AND `x`.`ref` = `d`.`ref` AND `x`.`target` = `d`.`target` AND `x`.`who` = '')
            AND (SELECT COUNT(*) FROM `v4_dirt` AS `x` WHERE `x`.`target` = `d`.`target` AND `x`.`state` IN ('held', 'out', 'sale')) < " . DIRT_LIVE . '
            ORDER BY `d`.`at` DESC LIMIT ' . max(1, min(20, $limit)), $values));
}

/** The number that a character's or a resident's small sin goes under: a new one for each every so many days. */
function dirt_turn(string $deed, ?int $now = null): int
{
    return intdiv($now ?? time(), ($deed === 'soul' ? 9 : 6) * 86400);
}

/** The resident's number in "r123", or 0 for a character. */
function dirt_folk(string $who): int
{
    return preg_match('/^r(\d+)$/', $who, $m) ? (int)$m[1] : 0;
}

/** Who somebody computer-run is: ['name', 'short', 'temper', 'city', 'link'], in plain text. */
function dirt_npc(string $who): array
{
    global $db;
    $r = dirt_folk($who);
    if ($r > 0) {
        return once("dirt_npc_{$who}", function () use ($db, $r): array {
            $u = $db->row('SELECT `username`, `location` FROM `users` WHERE `userid` = ? AND `user_level` = 0', [$r]);
            $tempers = ['dry', 'warm', 'gruff', 'grand', 'shy', 'sharp'];
            return ['name' => (string)($u['username'] ?? 'A resident who has left town'), 'short' => $u === null ? 'They' : resident_plain($u['username']), 'temper' => $tempers[$r % 6], 'city' => (int)($u['location'] ?? 0), 'link' => $u === null ? '' : "viewuser.php?u={$r}"];
        });
    }
    $p = souls_person($who);
    return $p === null ? ['name' => 'Somebody', 'short' => 'Somebody', 'temper' => 'dry', 'city' => 0, 'link' => ''] : ['name' => $p['name'], 'short' => $p['short'], 'temper' => $p['temper'], 'city' => (int)$p['city'], 'link' => "souls.php?who={$who}"];
}

/** Whether a secret is about somebody computer-run. */
function dirt_alone(array $d): bool
{
    return (int)$d['target'] === 0;
}

/** The name of the one in the picture, in plain text. $d may carry 'username'. */
function dirt_name(array $d): string
{
    global $db;
    return !dirt_alone($d) ? (string)($d['username'] ?? once("dirt_u_{$d['target']}", fn () => $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$d['target']], 'Somebody who has left')))
        : dirt_npc($d['who'])['name'];
}

/** The caption, after the name: "at the handle of a printing press, in a cellar". Plain text. */
function dirt_caption(array $d): string
{
    return match ($d['deed']) {
        'soul' => dirt_words('souls')[$d['who']] ?? 'up to something',
        'folk' => dirt_of(dirt_words('folk'), dirt_folk($d['who']) * 7 + (int)$d['ref']),
        default => DIRT_DEEDS[$d['deed']][5],
    };
}

/** How bad it is, 1 to 3. */
function dirt_weight(array $d): int
{
    return in_array($d['deed'], ['soul', 'folk'], true) ? 1 + (crc32($d['who'] . $d['ref']) % 2) : DIRT_DEEDS[$d['deed']][0];
}

function dirt_unpack(array $r): array
{
    foreach (['id', 'ref', 'target', 'city', 'at', 'got', 'holder', 'sharp', 'seed', 'stale', 'price', 'ended'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    return $r;
}

function dirt_get(int $id, bool $lock = false): ?array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_dirt` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
    return $r === null ? null : dirt_unpack($r);
}

/** What a player holds, newest first, with who is in it. One query. */
function dirt_held(int $userid): array
{
    global $db;
    return array_map('dirt_unpack', $db->all("SELECT `d`.*, `u`.`username`, `u`.`level` AS `t_level` FROM `v4_dirt` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = `d`.`target`
        WHERE `d`.`holder` = ? AND `d`.`state` IN ('held', 'out', 'sale') ORDER BY `d`.`id` DESC LIMIT 20", [$userid]));
}

// ---------------------------------------------------------------- the player's own row

/** A player's own side of it, with today's counts. $lock inside a transaction only. */
function dirt_me(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->exec('INSERT IGNORE INTO `v4_dirt_people` (`userid`) VALUES (?)', [$userid]);
    }
    $r = $db->row('SELECT * FROM `v4_dirt_people` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid])
        ?? ['userid' => $userid, 'day' => '', 'looks' => 0, 'asks' => 0, 'papers' => 0, 'prints' => 0, 'blanks' => 0, 'squeezed' => 0, 'after' => 0, 'after_to' => 0, 'serial' => 0, 'watch' => ''];
    foreach (['looks', 'asks', 'papers', 'prints', 'blanks', 'squeezed', 'after', 'after_to', 'serial'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    if ($r['day'] !== date('Y-m-d')) {
        $r = ['day' => date('Y-m-d'), 'looks' => 0, 'asks' => 0, 'papers' => 0, 'prints' => 0] + $r;
    }
    $r['watch'] = json_decode((string)$r['watch'], true) ?: null;
    return $r;
}

function dirt_me_set(int $userid, array $me, array $set): void
{
    global $db;
    $set += ['day' => $me['day'], 'looks' => $me['looks'], 'asks' => $me['asks'], 'papers' => $me['papers'], 'prints' => $me['prints']];
    if (array_key_exists('watch', $set)) {
        $set['watch'] = $set['watch'] === null ? '' : json_encode($set['watch']);
    }
    $db->exec('UPDATE `v4_dirt_people` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $userid]);
}

/**
 * Every change a player makes goes through here. Their own row in users is locked first, then their row of this, and $work
 * gets both: work(array $u, array $me, array &$later). It returns what happened as an array, or a string saying why not,
 * which undoes everything. What is put in $later is run once, after it is settled.
 */
function dirt_do(int $userid, callable $work, array $also = []): array|string
{
    global $db;
    $out = 'Nothing happened.';
    $after = [];
    $db->attempt(function () use ($db, $userid, $work, $also, &$out, &$after): bool {
        $later = [];
        $ids = array_values(array_unique(array_filter([$userid, ...array_map('intval', $also)])));
        sort($ids);
        $rows = array_column($db->all('SELECT `userid`, `username`, `level`, `money`, `location`, `jail`, `hospital`, `energy`, `maxenergy`, `brave`, `maxbrave`, `user_level`, `signedup`, `laston`, `fedjail`, `gang` FROM `users`
            WHERE `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') ORDER BY `userid` FOR UPDATE', $ids), null, 'userid');
        if (!isset($rows[$userid])) {                                        // staff have deleted them. What they left behind is dirt_orphans()'s
            $out = 'They have left town.';
            return false;
        }
        $me = dirt_me($userid, true);
        $out = $work($rows[$userid], $me, $later, $rows);
        $after = $later;
        return is_array($out);
    });
    if (is_array($out)) {
        array_map(fn (callable $f) => $f(), $after);
    }
    return $out;
}

/** Hang a print on the line. False if somebody else has it already: there is only ever one. */
function dirt_take(int $holder, array $d, int $sharp, string $npc = ''): bool
{
    global $db;
    $now = time();
    $weight = dirt_weight($d);
    return $db->exec('INSERT IGNORE INTO `v4_dirt` (`deed`, `ref`, `target`, `who`, `city`, `at`, `got`, `holder`, `npc`, `sharp`, `seed`, `stale`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$d['deed'], $d['ref'], $d['target'], $d['who'] ?? '', $d['city'], $d['at'], $now, $holder, $npc, $sharp, random_int(1, 2000000000), $now + 86400 * (int)round(DIRT_KEEPS[0] + (DIRT_KEEPS[1] - DIRT_KEEPS[0]) * ($weight - 1) / 2)]) === 1;
}

/** Somebody computer-run has seen a player do something. They may write about it later (dirt_tick). */
function dirt_note(int $target, string $deed, int $ref, int $city, string $npc): bool
{
    global $db;
    $u = $db->row('SELECT `userid`, `user_level`, `level`, `signedup`, `laston`, `fedjail` FROM `users` WHERE `userid` = ?', [$target]);
    if ($u === null || !isset(DIRT_DEEDS[$deed]) || dirt_shielded($u, 0) !== null || (int)$db->value("SELECT COUNT(*) FROM `v4_dirt` WHERE `target` = ? AND `state` IN ('held', 'out', 'sale')", [$target]) >= DIRT_LIVE) {
        return false;
    }
    $took = dirt_take(0, ['deed' => $deed, 'ref' => $ref, 'target' => $target, 'city' => $city, 'at' => time()], 2, $npc);
    if ($took) {
        dirt_due(time() + random_int(2, 9) * 3600);
    }
    return $took;
}

// ---------------------------------------------------------------- out with the camera

function dirt_energy(array $u): int
{
    return max(2, (int)ceil((int)$u['maxenergy'] * DIRT_ENERGY));
}

/** Percent, that going closer is noticed. $step is how close you are now, 1 or 2. Fog is on your side. */
function dirt_risk(int $step, int $city): int
{
    return DIRT_SPOTTED[$step - 1] - (in_array(weather_at($city)['as'], ['fog', 'rain'], true) ? 8 : 0);
}

/** Somebody computer-run who is about in this city and has not been caught at anything lately: a subject, or null. */
function dirt_local(int $city): ?array
{
    global $db;
    $now = time();
    $turn = [dirt_turn('soul'), dirt_turn('folk')];
    $gone = array_flip(array_map(fn (array $r): string => $r['who'], $db->all("SELECT `who` FROM `v4_dirt` WHERE `target` = 0 AND ((`deed` = 'soul' AND `ref` = ?) OR (`deed` = 'folk' AND `ref` = ?))", $turn)));
    $souls = array_values(array_filter(array_keys(souls_here($city)), fn (string $id): bool => !isset($gone[$id])));
    $folk = array_map(fn (array $r): string => "r{$r['userid']}", $db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`location` = ? ORDER BY RAND() LIMIT 8', [$city]));
    $folk = array_values(array_filter($folk, fn (string $id): bool => !isset($gone[$id])));
    if (!$souls && !$folk) {
        return null;
    }
    $soul = $souls && (!$folk || random_int(1, 100) <= 45);
    $who = $soul ? $souls[random_int(0, count($souls) - 1)] : $folk[random_int(0, count($folk) - 1)];
    return ['deed' => $soul ? 'soul' : 'folk', 'ref' => $turn[$soul ? 0 : 1], 'target' => 0, 'who' => $who, 'city' => $city, 'at' => $now];
}

/** Go out and wait somewhere. Starts a lookout, which is then played with dirt_step(). */
function dirt_look(int $userid, string $spot): array|string
{
    return dirt_do($userid, function (array $u, array $me) use ($userid, $spot): array|string {
        $city = (int)$u['location'];
        $why = match (true) {
            !isset(DIRT_SPOTS[$spot]) => 'There is no such place to stand.',
            (int)$u['level'] < DIRT_DOOR => 'Come back when you are level ' . DIRT_DOOR . '. Nobody misses a beginner standing in a doorway.',
            (int)$u['jail'] > 0 || (int)$u['hospital'] > 0 => 'You can see very little from in here.',
            $me['watch'] !== null => 'You are out there already.',
            $me['looks'] >= DIRT_LOOKS => 'That is enough standing about in the cold for one day.',
            !bar_spend($userid, 'energy', dirt_energy($u)) => 'You are too tired to stand still. It takes ' . dirt_energy($u) . ' energy.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $see = null;
        if ($me['after'] > 0 && $me['after_to'] > time() && random_int(1, 100) <= 70) {          // you know who has something on you, and you are looking for them
            $see = dirt_deeds($userid, ['target' => $me['after']], 3)[0] ?? null;
        }
        if ($see === null && random_int(1, 100) <= 65) {
            $some = dirt_deeds($userid, ['city' => $city, 'spot' => $spot], 5);
            $see = $some ? $some[random_int(0, count($some) - 1)] : null;
        }
        if ($see === null && ($me['blanks'] > 0 || random_int(1, 100) <= 78)) {
            $see = dirt_local($city);
        }
        if ($see === null) {
            dirt_me_set($userid, $me, ['looks' => $me['looks'] + 1, 'blanks' => $me['blanks'] + 1]);
            return ['nothing' => dirt_of(dirt_words('blank'), random_int(0, 99))];
        }
        unset($see['name']);
        dirt_me_set($userid, $me, ['looks' => $me['looks'] + 1, 'blanks' => 0, 'serial' => $me['serial'] + 1, 'watch' => $see + ['who' => '', 'spot' => $spot, 'step' => 1, 'say' => random_int(0, 99), 'since' => time()]]);
        return ['out' => true];
    });
}

/** What can be seen from here, in plain text. */
function dirt_sight(array $w): string
{
    $lines = DIRT_DEEDS[$w['deed']][7] ?: dirt_of(dirt_words('sight'), $w['say']);
    return $lines[$w['step'] - 1];
}

/** The next moment of a lookout: 'closer', 'take' or 'leave'. $serial is the lookout the page was drawn for, $step how close it was. */
function dirt_step(int $userid, int $serial, int $step, string $do): array|string
{
    global $db;
    return dirt_do($userid, function (array $u, array $me, array &$later) use ($db, $userid, $serial, $step, $do): array|string {
        $w = $me['watch'];
        if ($w === null || $me['serial'] !== $serial || $w['step'] !== $step) {
            return 'The moment has gone.';
        }
        if ($do === 'leave') {
            dirt_me_set($userid, $me, ['watch' => null]);
            return ['left' => true];
        }
        if ($do === 'closer') {
            if ($w['step'] >= 3) {
                return 'Any closer and you would be in the picture.';
            }
            if (random_int(1, 100) <= dirt_risk($w['step'], (int)$w['city'])) {
                dirt_me_set($userid, $me, ['watch' => null]);
                if ($w['deed'] === 'soul') {
                    $later[] = fn () => souls_nudge($userid, $w['who'], -2, -1, 0, ['camera', 'You were behind a wall with a camera.']);
                }
                return ['spotted' => dirt_of(dirt_words('spotted'), random_int(0, 99))];
            }
            dirt_me_set($userid, $me, ['watch' => ['step' => $w['step'] + 1] + $w]);
            return ['closer' => true];
        }
        if ($do !== 'take') {
            return 'Nobody knows what you mean.';
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_dirt` WHERE `holder` = ? AND `state` IN ('held', 'out', 'sale')", [$userid]) >= DIRT_HOLD) {
            return 'There are ' . DIRT_HOLD . ' prints on your line, and that is all the line there is. Do something with one first.';
        }
        if ($w['target'] > 0) {                                      // things may have changed while you stood there
            $them = $db->row('SELECT `userid`, `user_level`, `level`, `signedup`, `laston`, `fedjail` FROM `users` WHERE `userid` = ?', [$w['target']]);
            if ($them === null || dirt_shielded($them, $userid) !== null) {
                dirt_me_set($userid, $me, ['watch' => null]);
                return ['spotted' => 'You press, and nothing happens. It is the kind of picture that does not want to be taken.'];
            }
        }
        dirt_me_set($userid, $me, ['watch' => null]);
        if (!dirt_take($userid, $w, $w['step'])) {
            return ['spotted' => 'There is a second flash, from the other side of the street, a moment before yours. Somebody else has it.'];
        }
        return ['took' => (int)$db->value('SELECT `id` FROM `v4_dirt` WHERE `deed` = ? AND `ref` = ? AND `target` = ? AND `who` = ?', [$w['deed'], $w['ref'], $w['target'], $w['who']])];
    });
}

// ---------------------------------------------------------------- the photographer

/**
 * What Orla Wick has for sale in a city today: two of the city's own characters or their neighbours, and, if there has been
 * one, something a player did. [slot => subject + 'price', 'gone']. The first two go by the date, so everybody sees the same two.
 */
function dirt_prints(int $me, int $city, int $level): array
{
    global $db;
    $dice = souls_dice("dirt|{$city}|" . date('Y-m-d'));
    $ids = array_keys(dirt_words('souls'));
    $out = [];
    foreach ([0, 1] as $i) {
        $who = $ids[$dice(0, count($ids) - 1)];
        if (isset($out[0]) && $out[0]['who'] === $who) {
            $who = $ids[(array_search($who, $ids, true) + 1) % count($ids)];
        }
        $out[$i] = ['deed' => 'soul', 'ref' => dirt_turn('soul'), 'target' => 0, 'who' => $who, 'city' => $city, 'at' => (int)strtotime('today'), 'price' => dirt_sum(DIRT_PRINT[0], $level), 'gone' => false, 'sharp' => $dice(1, 3) === 1 ? 3 : 2];
    }
    foreach ($db->all("SELECT `who` FROM `v4_dirt` WHERE `deed` = 'soul' AND `ref` = ? AND `target` = 0 AND `who` IN (?, ?)", [dirt_turn('soul'), $out[0]['who'], $out[1]['who']]) as $r) {
        $out[$out[0]['who'] === $r['who'] ? 0 : 1]['gone'] = true;
    }
    foreach (dirt_deeds($me, ['city' => $city], 1) as $d) {
        $out[2] = $d + ['who' => '', 'price' => dirt_sum(DIRT_PRINT[1], $level), 'gone' => false, 'sharp' => 2];
    }
    return $out;
}

function dirt_print_buy(int $userid, int $slot, string $seen): array|string
{
    global $db;
    return dirt_do($userid, function (array $u, array $me) use ($db, $userid, $slot, $seen): array|string {
        $p = dirt_prints($userid, (int)$u['location'], (int)$u['level'])[$slot] ?? null;
        $why = match (true) {
            (int)$u['level'] < DIRT_DOOR => 'She does not deal with beginners.',
            $p === null || $p['gone'] || dirt_print_key($p) !== $seen => 'She has sold that one. She sells everything once.',
            $me['prints'] >= 1 => 'One a day. She says it keeps her customers hungry.',
            (int)$db->value("SELECT COUNT(*) FROM `v4_dirt` WHERE `holder` = ? AND `state` IN ('held', 'out', 'sale')", [$userid]) >= DIRT_HOLD => 'Your line is full. Do something with one first.',
            !wallet_take($userid, 'money', $p['price']) => 'She wants ' . money_formatter($p['price']) . ', in your hand.',
            !dirt_take($userid, $p, $p['sharp']) => 'She has sold that one. She sells everything once.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        dirt_me_set($userid, $me, ['prints' => $me['prints'] + 1]);
        return ['money' => -$p['price'], 'name' => dirt_name($p), 'caption' => dirt_caption($p)];
    });
}

/** Which print a button was drawn for. */
function dirt_print_key(array $p): string
{
    return substr(md5("{$p['deed']}|{$p['ref']}|{$p['target']}|{$p['who']}"), 0, 10);
}

// ---------------------------------------------------------------- the quiet ways out: give, burn, sell

/** One of a player's own prints, locked and still theirs to use, or why not. */
function dirt_mine(int $userid, int $id, array $states = ['held']): array|string
{
    $d = dirt_get($id, true);
    return match (true) {
        $d === null || $d['holder'] !== $userid => 'You do not have that.',
        !in_array($d['state'], $states, true) => $d['state'] === 'out' ? 'You have already asked for something. Wait for the answer.' : ($d['state'] === 'sale' ? 'It is on the counter. Take it down first.' : 'That is over and done with.'),
        $d['stale'] <= time() => 'It has gone brown, and so has the story. Nobody would care now.',
        default => $d,
    };
}

function dirt_end(int $id, string $state): void
{
    global $db;
    $db->exec('UPDATE `v4_dirt` SET `state` = ?, `ended` = ?, `price` = 0 WHERE `id` = ?', [$state, time(), $id]);
}

/** Give it back, with nothing asked. People remember. */
function dirt_give(int $userid, int $id): array|string
{
    return dirt_do($userid, function (array $u, array $me, array &$later) use ($userid, $id): array|string {
        $d = dirt_mine($userid, $id);
        if (is_string($d)) {
            return $d;
        }
        dirt_end($id, 'given');
        if (dirt_alone($d)) {
            $folk = dirt_folk($d['who']);
            $later[] = $folk > 0 ? fn () => resident_bond($folk, $userid, 2, 'job') : fn () => souls_nudge($userid, $d['who'], 4, 5, -8, ['gaveback', 'You gave them back a photograph, and never said a word.']);
        } else {
            $later[] = fn () => event_add($d['target'], "<a href='viewuser.php?u={$userid}'>" . e($u['username']) . '</a> sent you a photograph of yourself, ' . e(dirt_caption($d)) . '. There was nothing else in the envelope.');
        }
        return ['name' => dirt_name($d), 'alone' => dirt_alone($d)];
    });
}

function dirt_burn(int $userid, int $id): array|string
{
    return dirt_do($userid, function (array $u, array $me) use ($userid, $id): array|string {
        $d = dirt_mine($userid, $id, ['held', 'sale']);
        if (is_string($d)) {
            return $d;
        }
        dirt_end($id, 'burnt');
        return ['name' => dirt_name($d)];
    });
}

function dirt_paper_price(array $d, int $level): int
{
    return dirt_sum(DIRT_PAPER[dirt_weight($d) - 1] * ($d['sharp'] === 1 ? 0.5 : 1), $level);
}

/** Sell it to the paper, which prints it. For a player in the picture that counts as a squeeze: at most one in so many days. */
function dirt_paper(int $userid, int $id): array|string
{
    global $db;
    $target = (int)(dirt_get($id)['target'] ?? 0);
    return dirt_do($userid, function (array $u, array $me, array &$later, array $rows) use ($db, $userid, $id, $target): array|string {
        $d = dirt_mine($userid, $id);
        if (is_string($d)) {
            return $d;
        }
        if ($me['papers'] >= DIRT_PAPERS) {
            return 'The picture desk has had enough of you for today.';
        }
        if ((int)$u['user_level'] > 1 && $target > 0) {
            return 'Staff keep out of the other players\' business.';
        }
        if ($target > 0) {
            $why = !isset($rows[$target]) ? 'They have left town.' : (dirt_shielded($rows[$target], $userid) ?? dirt_rested($target, true));
            if ($why !== null) {
                return $why;
            }
        }
        $pay = dirt_paper_price($d, $target > 0 ? min((int)$u['level'], (int)$rows[$target]['level']) : (int)$u['level']);
        dirt_end($id, 'paper');
        dirt_me_set($userid, $me, ['papers' => $me['papers'] + 1]);
        wallet_give($userid, 'money', $pay);
        $name = dirt_name($d);
        if ($target > 0) {
            $later[] = fn () => dirt_publish($d);
        } else {
            $later[] = fn () => dirt_print_line($d);
            if (dirt_folk($d['who']) === 0) {
                $later[] = fn () => souls_nudge($userid, $d['who'], -4, -3, 6, ['paper', 'There was a picture in the paper, and they know who took it.']);
            }
        }
        return ['money' => $pay, 'name' => $name];
    }, [$target]);
}

/** Put it on the counter for anybody to buy, or take it down. */
function dirt_counter(int $userid, int $id, bool $up): array|string
{
    global $db;
    return dirt_do($userid, function (array $u, array $me) use ($db, $userid, $id, $up): array|string {
        $d = dirt_mine($userid, $id, [$up ? 'held' : 'sale']);
        if (is_string($d)) {
            return $d;
        }
        if ($up && (int)$u['user_level'] > 1) {
            return 'Staff do not trade in this.';
        }
        $price = $up ? dirt_counter_price($d, (int)$u['level']) : 0;
        $db->exec('UPDATE `v4_dirt` SET `state` = ?, `price` = ? WHERE `id` = ?', [$up ? 'sale' : 'held', $price, $id]);
        return ['price' => $price, 'up' => $up];
    });
}

function dirt_counter_price(array $d, int $level): int
{
    return dirt_sum(DIRT_COUNTER[dirt_weight($d) - 1] * [0, 0.5, 0.8, 1][$d['sharp']], min(50, $level));
}

/** What is on the counter for this player: about themselves first. One query. */
function dirt_counter_list(int $userid, int $limit = 6): array
{
    global $db;
    return array_map('dirt_unpack', $db->all("SELECT `d`.*, `u`.`username` FROM `v4_dirt` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = `d`.`target` WHERE `d`.`state` = 'sale' AND `d`.`holder` <> ? AND `d`.`stale` > ? AND (`d`.`target` = 0 OR `u`.`userid` IS NOT NULL) AND EXISTS (SELECT 1 FROM `users` AS `s` WHERE `s`.`userid` = `d`.`holder`)
        ORDER BY (`d`.`target` = ?) DESC, `d`.`id` DESC LIMIT " . max(1, min(20, $limit)), [$userid, time(), $userid]));
}

/** Buy one. The price is the one the seller was given, never one they chose. Buying your own picture ends it. */
function dirt_counter_buy(int $userid, int $id): array|string
{
    global $db;
    $seller = (int)(dirt_get($id)['holder'] ?? 0);
    return dirt_do($userid, function (array $u, array $me, array &$later, array $rows) use ($db, $userid, $id, $seller): array|string {
        $d = dirt_get($id, true);
        $own = $d !== null && $d['target'] === $userid;
        $why = match (true) {
            $d === null || $d['state'] !== 'sale' || $d['holder'] !== $seller || $seller === $userid || !isset($rows[$seller]) || ($d['target'] > 0 && $db->value('SELECT 1 FROM `users` WHERE `userid` = ?', [$d['target']]) === null) || $d['stale'] <= time() => 'It has gone from the counter.',
            (int)$u['user_level'] > 1 => 'Staff do not trade in this.',
            (int)$u['level'] < DIRT_DOOR => 'The counter does not serve beginners.',
            !$own && $me['prints'] >= 1 => 'One a day, from her or from the counter.',
            !$own && (int)$db->value("SELECT COUNT(*) FROM `v4_dirt` WHERE `holder` = ? AND `state` IN ('held', 'out', 'sale')", [$userid]) >= DIRT_HOLD => 'Your line is full. Do something with one first.',
            accounts_shared([$userid, $seller]) !== [] => 'You two are a little too close for this to be business.',
            !wallet_take($userid, 'money', $d['price']) => 'It is ' . money_formatter($d['price']) . ', and you do not have that on you.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $gets = $d['price'] - (int)ceil($d['price'] * DIRT_COUNTER_CUT / 100);
        wallet_give($seller, 'money', $gets);
        if ($own) {
            dirt_end($id, 'back');
        } else {
            $db->exec("UPDATE `v4_dirt` SET `state` = 'held', `holder` = ?, `price` = 0 WHERE `id` = ?", [$userid, $id]);
            dirt_me_set($userid, $me, ['prints' => $me['prints'] + 1]);
        }
        $later[] = fn () => event_add($seller, 'Your picture of ' . e(dirt_name($d)) . ' went from the counter. ' . money_formatter($gets) . " is yours. <a href='dirt.php'>The darkroom</a>");
        return ['money' => -$d['price'], 'name' => dirt_name($d), 'own' => $own];
    }, [$seller]);
}

// ---------------------------------------------------------------- in the paper

/** Null if this player can be asked for something or printed now, or why not. With $mark, it counts from now on. Their row in users must be locked. */
function dirt_rested(int $target, bool $mark = false): ?string
{
    global $db;
    $them = dirt_me($target, true);
    if ($them['squeezed'] > time() - DIRT_REST_DAYS * 86400) {
        return 'Somebody has been at them within the last ' . DIRT_REST_DAYS . ' days. There is nothing left to squeeze. Give it a few more.';
    }
    if ($db->value("SELECT 1 FROM `v4_dirt_asks` WHERE `target` = ? AND `state` IN ('open', 'doing') LIMIT 1", [$target]) !== null) {
        return 'They have an envelope on the mat already.';
    }
    if ($mark) {
        $db->exec('UPDATE `v4_dirt_people` SET `squeezed` = ? WHERE `userid` = ?', [time(), $target]);
    }
    return null;
}

/** The line on the Wire. */
function dirt_print_line(array $d): void
{
    if (dirt_alone($d)) {
        wire_post('crime', 0, dirt_of(dirt_words('heads'), $d['seed']) . ': ' . dirt_npc($d['who'])['name'] . ', ' . dirt_caption($d) . '.', $d['city']);
        return;
    }
    wire_post('crime', $d['target'], DIRT_DEEDS[$d['deed']][6], $d['city']);
}

/** Everything that being printed does to a player: a line on the Wire, some heat, and what the city thinks of them. Nothing else, ever. */
function dirt_publish(array $d): void
{
    $points = DIRT_HEAT[dirt_weight($d) - 1];
    dirt_print_line($d);
    // not heat_add(): nobody starts running, and nobody breaks their bail, over a photograph
    heat_change($d['target'], function (array $row) use ($points): array {
        $file = array_slice(json_decode((string)$row['file'], true) ?: [], 0, 5);
        array_unshift($file, [time(), $points, 'had your picture in the paper']);
        return ['points' => $row['points'] + $points, 'file' => json_encode($file)];
    });
    living_deed($d['target'], 'exposed');
    event_add($d['target'], 'You are in the paper: ' . e(dirt_caption($d)) . ". It is a fair likeness. <a href='dirt.php'>What came of it</a>");
}
