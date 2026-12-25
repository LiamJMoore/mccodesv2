<?php
declare(strict_types=1);

/**
 * LMCodes: what there is to do at each of the year's festivals that cannot be done in any other week (Year.php has the calendar).
 *
 * ONE THING A DAY for each player, on year.php, and it costs nothing. Everybody's together fill one drawing for the whole city. Doing it every
 * day of a festival is enough for the keepsake by itself, and any mix with the crimes, the gym and the missions will do. It pays nothing of its
 * own: what a festival is worth is still what Year.php says, once.
 *
 *   midwinter   send one prisoner home. A real one, out of the cells, or one of the three files on the clerk's desk. Whoever is inside can put in
 *               a plea. The same prisoner goes home by the clerk's hand once a day, and never by an account from the same device or address
 *   firstlight  send up a rocket with a word on it for somebody
 *   longtable   take a chair and keep it. On one side is always somebody of the city, on the other somebody who plays. Raise a glass to one of them
 *   masks       put on a mask that lets two things slip, or say who is under somebody else's. Residents wear some, so that there is always one
 *   the rest    one of three things (engine/year/book.php), and what most people did is what the city is like the next day
 *
 * NOTHING PASSES between two players but words that are written here, so there is nothing to pass to a second account. Whoever has been put on a
 * black list cannot send to the player who put them there, and nobody hears more than MCC_YEAR_HEAR of these in a day.
 *
 * THE DRAWING is full at a number that goes by how many people play (year_goal()). The people of the city do MCC_YEAR_CITY percent of it
 * themselves as the days go by, so that five players can fill it too. When it is full the Wire says so, and everybody who had a hand in it is
 * credited with one more day.
 *
 * To give a new festival something, add its key to engine/year/book.php with three things to do.
 */
const MCC_YEAR_HEAR = 12;                  // rockets, toasts and so on that one player is told about in a day
const MCC_YEAR_CITY = 40;                  // percent of the drawing that the people of the city fill by the end
const MCC_YEAR_GOAL = [15, 6000];          // the least and the most it takes
const MCC_YEAR_TURNOUT = 0.35;             // of the players seen in a week, how many are expected to do something on a day
const MCC_YEAR_MASKS = 5;                  // masks there always are, if there are residents to wear them
const MCC_YEAR_MARKS = 48;                 // things in the drawing

// ---------------------------------------------------------------- the words

function year_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/year/words.php';
}

/** The festivals with three things to do: [key => ['name', 'about', 'one', 'many', 'full', 'ways' => [['do', 'hint', 'did' => [...], 'after'], ...]]]. */
function year_book(): array
{
    static $book = null;
    if ($book !== null) {
        return $book;
    }
    $book = [];
    foreach (explode("\n", require dirname(__DIR__) . '/year/book.php') as $line) {
        $f = array_map('trim', explode(' | ', substr($line, 2)));
        if ($line[0] === '=') {
            $key = $f[0];
            $book[$key] = ['name' => $f[1], 'about' => $f[2], 'one' => $f[3], 'many' => $f[4], 'full' => $f[5], 'ways' => []];
            $after = 0;
        } elseif ($line[0] === '1') {
            $book[$key]['ways'][] = ['do' => $f[0], 'hint' => $f[1], 'did' => [], 'after' => ''];
        } elseif ($line[0] === '+') {
            $book[$key]['ways'][count($book[$key]['ways']) - 1]['did'][] = $f[0];
        } else {
            $book[$key]['ways'][$after++]['after'] = $f[0];
        }
    }
    return $book;
}

/** The clerk's papers: ['files' => [['who', 'for', 'says', 'after'], ...], 'pleas' => [...], 'signed' => [...]]. */
function year_clerk(): array
{
    static $c = null;
    if ($c !== null) {
        return $c;
    }
    $c = ['files' => [], 'pleas' => [], 'signed' => []];
    foreach (explode("\n", require dirname(__DIR__) . '/year/clerk.php') as $line) {
        $f = substr($line, 2);
        if ($line[0] === 'f') {
            [$who, $for, $says, $after] = array_map('trim', explode(' | ', $f));
            $c['files'][] = ['who' => $who, 'for' => $for, 'says' => $says, 'after' => $after];
        } else {
            $c[$line[0] === 'p' ? 'pleas' : 'signed'][] = $f;
        }
    }
    return $c;
}

/** The act of a festival: ['name', 'about', 'one', 'many', 'full', 'short' => the line for the home page]. */
function year_act_of(string $key): ?array
{
    $own = [
        'midwinter' => ['name' => 'The clerk has a stamp', 'about' => 'The judge is at the coast. The clerk will send home anybody that somebody signs for, one signature to a person, once a day. He would like the whole wing dark by the end of it.', 'one' => 'cell dark', 'many' => 'cells dark',
            'full' => 'The last lamp in the long wing at Blackmoor has been put out. There is nobody left in it to need one.', 'short' => 'The clerk will take your signature today. Somebody could go home.'],
        'firstlight' => ['name' => 'One rocket each', 'about' => 'Somebody has left a crate of rockets on the hill, with pencils. What people write on them is mostly what they should have said last year. One a day, and the sky keeps them all.', 'one' => 'rocket in the sky', 'many' => 'rockets in the sky',
            'full' => 'The crate on the hill is empty. There is so much in the sky that the lamps have been turned off to look at it.', 'short' => 'There is a rocket with your name on it today, and room for somebody else\'s.'],
        'longtable' => ['name' => 'Your place at the table', 'about' => 'It runs from the bridge to the courthouse, and nobody has been told where to sit. Take a chair and it is yours until the end. Once a day, raise a glass to whoever is beside you, and a candle is lit for it.', 'one' => 'candle lit', 'many' => 'candles lit',
            'full' => 'Every candle on the long table is lit, from the bridge to the courthouse, and nobody has gone home.', 'short' => 'There is a glass at your place today, and somebody sitting next to it.'],
        'masks' => ['name' => 'Who is that?', 'about' => 'Everybody is somebody else until it is over. Put a mask on and it will let two things slip about you, and no more. Or look at the others and say a name. One or the other, once a day.', 'one' => 'mask seen', 'many' => 'masks seen',
            'full' => 'There are so many masks out tonight that the ones without are being stared at.', 'short' => 'There are masks out today, and one of them may be somebody you know.'],
    ];
    if (isset($own[$key])) {
        return $own[$key];
    }
    $b = year_book()[$key] ?? null;
    return $b === null ? null : ['name' => $b['name'], 'about' => $b['about'], 'one' => $b['one'], 'many' => $b['many'], 'full' => $b['full'], 'short' => 'You have not been today: ' . lcfirst($b['name']) . '.'];
}

/** What a mask is called, from its number. */
function year_mask_name(int $spot): string
{
    [$a, $b] = year_words()['masks'];
    $n = count($a) * count($b);
    $i = $spot % $n;
    return 'The ' . $a[$i % count($a)] . ' ' . $b[$i % count($b)] . ($spot >= $n ? ' ' . (intdiv($spot, $n) + 1) : '');          // 19 and 23 have no factor in common, so every pair comes up once before any comes back
}

// ---------------------------------------------------------------- the sums

/** How many it takes to fill the drawing. */
function year_goal(int $players, int $days): int
{
    return (int)max(MCC_YEAR_GOAL[0], min(MCC_YEAR_GOAL[1], round($players * $days * MCC_YEAR_TURNOUT)));
}

/** What one day's taking part is worth towards the keepsake, in percent: every day of it is always enough. */
function year_act_share(int $days): int
{
    return (int)ceil(100 / max(1, $days));
}

/** What the people of the city have done themselves by $now. */
function year_city_part(array $e, int $goal, int $now): int
{
    $gone = max(0, min(1, ($now - $e['from']) / max(1, $e['to'] - $e['from'])));
    return (int)floor($goal * MCC_YEAR_CITY / 100 * $gone);
}

/** Where the city's drawing stands: ['n' => by players, 'all', 'goal', 'done_at', 'done_by', 'share' => percent]. One query. */
function year_city(array $e, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $r = $db->row('SELECT `n`, `goal`, `done_at`, `done_by` FROM `v4_year_city` WHERE `event` = ?', [$e['id']]) ?? ['n' => 0, 'goal' => MCC_YEAR_GOAL[0], 'done_at' => 0, 'done_by' => 0];
    $r = array_map('intval', $r);
    $r['all'] = $r['n'] + year_city_part($e, $r['goal'], $now);
    $r['share'] = $r['done_at'] > 0 ? 100 : (int)min(99, floor(100 * $r['all'] / $r['goal']));
    return $r;
}

/** Which day it is, as 20261223. */
function year_day(int $now): int
{
    return (int)date('Ymd', $now);
}

/** What somebody did on a day of this one, or null. */
function year_did(array $e, int $userid, int $day): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_year_acts` WHERE `event` = ? AND `userid` = ? AND `day` = ?', [$e['id'], $userid, $day]);
}

/** Start the city's count for a festival, if nobody has yet. Its goal is set by who is playing then, and stays. */
function year_city_open(array $e, int $now): void
{
    global $db;
    if ($db->value('SELECT 1 FROM `v4_year_city` WHERE `event` = ?', [$e['id']]) === null) {
        $players = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` > 0' . cast_not_sql('`userid`'), [$now - 7 * 86400]);
        $db->exec('INSERT IGNORE INTO `v4_year_city` (`event`, `goal`) VALUES (?, ?)', [$e['id'], year_goal($players, (int)$e['days'])]);
    }
}

/**
 * Write down that somebody has done today's thing: the act, their share of the keepsake, and one more on the city's drawing. Inside a
 * transaction that already holds their own row, which is what makes it one a day. Returns true when this was the one that filled the drawing.
 */
function year_done(array $e, int $userid, int $now, array $act = []): bool
{
    global $db;
    $day = year_day($now);
    $db->insert('v4_year_acts', $act + ['event' => $e['id'], 'userid' => $userid, 'day' => $day, 'at' => $now]);
    $db->exec('UPDATE `v4_year_city` SET `n` = `n` + 1 WHERE `event` = ?', [$e['id']]);        // before anybody's share, so that the one who fills it never waits for somebody who is waiting for this
    $db->run('INSERT INTO `v4_year` (`event`, `userid`, `acts`, `acted`) VALUES (?, ?, 1, ?) ON DUPLICATE KEY UPDATE `acts` = LEAST(`acts` + 1, 200), `acted` = VALUES(`acted`)', [$e['id'], $userid, $day]);
    $c = year_city($e, $now);
    if ($c['done_at'] > 0 || $c['all'] < $c['goal'] || $db->exec('UPDATE `v4_year_city` SET `done_at` = ?, `done_by` = ? WHERE `event` = ? AND `done_at` = 0', [$now, $userid, $e['id']]) !== 1) {
        return false;
    }
    $db->exec('UPDATE `v4_year` SET `acts` = LEAST(`acts` + 1, 200) WHERE `event` = ? AND `acts` > 0', [$e['id']]);
    wire_post('event', 0, "{$e['name']}. " . year_act_of($e['key'])['full']);
    return true;
}

/** Tell somebody what was done for them or said to them, unless they have heard enough of it today. */
function year_tell(array $e, int $who, int $now, string $html): void
{
    global $db;
    if ((int)$db->value('SELECT COUNT(*) FROM `v4_year_acts` WHERE `event` = ? AND `who` = ? AND `day` = ?', [$e['id'], $who, year_day($now)]) < MCC_YEAR_HEAR) {
        event_add($who, $html);
    }
}

// ---------------------------------------------------------------- doing it

/**
 * Do today's thing. $post is what the form sent. Returns the outcome to show. Whatever goes wrong, nothing is used up.
 */
function year_act(array $ir, array $post, ?int $now = null): string
{
    global $db;
    $now ??= time();
    $userid = (int)$ir['userid'];
    $e = year_now($now);
    if ($e === null || year_act_of($e['key']) === null || in_str('event', 24, '', $post) !== $e['id']) {
        return play_outcome('info', 'It is over', 'That one has been and gone. It comes back on the same date every year.');
    }
    if (($GLOBALS['MCC_TRIP'] ?? null) !== null || ($GLOBALS['MCC_ISLE'] ?? null) !== null) {
        return play_outcome('info', 'You are not in town', 'It will have to wait until you are back.');
    }
    $what = in_choice('what', ['act', 'plea', 'sit', 'mask'], 'act', $post);
    if ($what === 'plea') {
        return $e['key'] === 'midwinter' ? year_plea($e, $userid, in_int('pick', 99, $post), $now) : play_expired();
    }
    year_city_open($e, $now);
    $who = 0;                                              // the other player in it, if there is one: found first, so that both rows are locked in one order
    if ($what === 'act' && $e['key'] === 'midwinter') {
        $who = in_int('who', 0, $post);
        if ($who > 0 && accounts_shared([$userid, $who]) !== []) {
            return play_outcome('info', 'Not that one', 'The clerk looks at the two addresses, and at you, and puts the cap back on his pen. Somebody else will have to sign for them.');
        }
    } elseif ($what === 'act' && $e['key'] === 'firstlight') {
        $name = in_str('name', 60, '', $post);
        $to = $name === '' ? null : player_find($name);
        if ($name !== '' && ($to === null || (int)$to['userid'] === $userid)) {
            return play_outcome('info', $to === null ? 'Nobody by that name' : 'You have already heard it', $to === null ? 'Check how it is written, or leave it empty and send one up for everybody.' : 'Send it up for somebody else, or for everybody.');
        }
        $who = (int)($to['userid'] ?? 0);
        if ($who > 0 && talk_ignores($who, $userid)) {
            return play_outcome('info', 'Not that one', 'They would rather not hear from you. Send it up for somebody else, or for everybody.');
        }
    } elseif ($what === 'act' && $e['key'] === 'longtable') {
        $who = year_beside($e, $userid)['who'];
        if (in_int('side', 0, $post) !== 1) {
            $who = 0;                                      // the side with somebody of the city on it
        } elseif ($who === 0) {
            return play_outcome('info', 'Nobody is there', 'That chair is still empty. Raise it to the other side, or wait and see who comes.');
        } elseif (talk_ignores($who, $userid)) {
            return play_outcome('info', 'They are looking the other way', 'Try the other side of you.');
        }
    }
    return $db->transaction(function () use ($db, $e, $userid, $who, $what, $post, $now, $ir): string {
        players_lock($userid, ...($who > 0 ? [$who] : []));
        $me = $db->row('SELECT `jail`, `hospital`, `level`, `gang`, `signedup` FROM `users` WHERE `userid` = ?', [$userid]);
        if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
            return play_outcome('info', (int)$me['jail'] > 0 ? 'Not from in here' : 'Not in that state', (int)$me['jail'] > 0 && $e['key'] === 'midwinter' ? 'You cannot sign for anybody from a cell. You can ask somebody to sign for you.' : 'You can hear it going on without you. It will still be there when you are out.');
        }
        if ($what === 'sit') {
            return $e['key'] === 'longtable' ? year_sit($e, $userid, in_int('spot', 0, $post), $now) : play_expired();
        }
        if (year_did($e, $userid, year_day($now)) !== null) {
            return play_outcome('info', 'Once a day', 'You have done yours. ' . ($e['to'] - $now > 86400 ? 'Come back tomorrow.' : 'That was the last day of it.'));
        }
        [$act, $title, $html] = match ($e['key']) {
            'midwinter' => year_sign($e, $userid, $who, in_int('pick', 0, $post), $now, $ir),
            'firstlight' => year_rocket($e, $userid, $who, in_int('pick', 0, $post), in_int('says', 0, $post), $now, $ir),
            'longtable' => year_toast($e, $userid, $who, in_int('says', 0, $post), $now, $ir),
            'masks' => $what === 'mask' ? year_mask($e, $me + ['userid' => $userid], in_int('pick', 0, $post), $now) : year_guess($e, $userid, in_int('mask', 0, $post), in_int('who', 0, $post), $now, $ir),
            default => year_way($e, in_int('pick', 0, $post)),
        };
        if ($act === null) {
            return play_outcome('info', $title, $html);
        }
        $full = year_done($e, $userid, $now, $act);
        return play_outcome($full ? 'jackpot' : 'win', $title, $html . ($full ? ' And that was the last one it needed: ' . lcfirst(e(year_act_of($e['key'])['full'])) . ' Everybody who had a hand in it is credited with one more day.' : ''));
    });
}

/** One of three things to do. Each of these returns [what to write down, or null for "nothing happened", title, words]. */
function year_way(array $e, int $pick): array
{
    $w = year_book()[$e['key']]['ways'][$pick] ?? null;
    if ($w === null) {
        return [null, 'Nothing done', 'That is not one of the things there are to do.'];
    }
    $says = random_int(0, count($w['did']) - 1);
    return [['pick' => $pick, 'says' => $says], e($w['do']), 'You ' . e(told_to_you($w['did'][$says])) . '.'];
}

/** The three files on the clerk's desk on a day: [number in the pile => file]. The same for everybody, so people can talk about them, and in another order each year. */
function year_files(array $e, int $day): array
{
    $files = year_clerk()['files'];
    $order = array_keys($files);
    $r = art_random(crc32($e['id']) & 0xFFFFFF);
    for ($i = count($order) - 1; $i > 0; $i--) {
        $j = $r(0, $i);
        [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
    }
    $n = max(0, (int)round(((int)strtotime((string)$day) - (int)strtotime(date('Y-m-d', $e['from']))) / 86400));
    $out = [];
    foreach ([0, 1, 2] as $i) {
        $at = $order[($n * 3 + $i) % count($order)];
        $out[$at] = $files[$at];
    }
    return $out;
}

/** Midwinter: sign for a prisoner. $who is a real one, already locked; otherwise $pick is one of today's files. */
function year_sign(array $e, int $userid, int $who, int $pick, int $now, array $ir): array
{
    global $db;
    $c = year_clerk();
    if ($who === 0) {
        $f = year_files($e, year_day($now))[$pick] ?? null;
        return $f === null ? [null, 'Not on the desk', 'The clerk has tidied that one away. There are three on the desk today.']
            : [['pick' => $pick], e($f['who']) . ' is going home', 'The clerk stamps it without looking up. You will hear tomorrow what came of it.'];
    }
    $p = $db->row('SELECT `username`, `jail`, `fedjail` FROM `users` WHERE `userid` = ?', [$who]);
    if ($p === null || (int)$p['jail'] <= 0) {
        return [null, 'Already out', 'By the time the ink is dry, that cell is empty. Your signature is still good.'];
    }
    if ($who === $userid || (int)$p['fedjail'] > 0) {
        return [null, 'Not that one', 'That one is not for the clerk to decide.'];
    }
    if ($db->value('SELECT 1 FROM `v4_year_acts` WHERE `event` = ? AND `who` = ? AND `day` = ? LIMIT 1', [$e['id'], $who, year_day($now)]) !== null) {
        return [null, 'Once is kind', 'The clerk has already sent ' . e($p['username']) . ' home once today, and here they are again. He would like to be asked tomorrow.'];
    }
    $db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ?', [$who]);
    event_add($who, "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . "</a> signed for you, and the clerk has opened the door. It is <a href='year.php'>{$e['name']}</a>. You owe nobody anything.");
    return [['who' => $who, 'ok' => 1], e($p['username']) . ' is going home', str_replace('{who}', e($p['username']), e($c['signed'][random_int(0, count($c['signed']) - 1)]))];
}

/** Midwinter, from inside: what the clerk should put in front of people. */
function year_plea(array $e, int $userid, int $pick, int $now): string
{
    global $db;
    if (!isset(year_clerk()['pleas'][$pick]) || (int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = ?', [$userid], 0) <= 0) {
        return play_outcome('info', 'Nothing to plead', 'The clerk only takes these from people who are inside.');
    }
    $db->run('INSERT INTO `v4_year_places` (`event`, `userid`, `pick`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `pick` = VALUES(`pick`), `at` = VALUES(`at`)', [$e['id'], $userid, $pick, $now]);
    return play_outcome('info', 'It is on the desk', 'Whoever comes to sign will read it, next to your name.');
}

/** First Light: a rocket. */
function year_rocket(array $e, int $userid, int $who, int $pick, int $says, int $now, array $ir): array
{
    $w = year_words();
    if (!isset($w['colours'][$pick], $w['rockets'][$says])) {
        return [null, 'It did not light', 'Choose a colour and something to write on it.'];
    }
    if ($who > 0) {
        year_tell($e, $who, $now, "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . "</a> sent up a rocket for you at <a href='year.php'>{$e['name']}</a>. It said: " . e($w['rockets'][$says]));
    }
    return [['pick' => $pick, 'says' => $says, 'who' => $who], 'Up it goes', e($w['up'][random_int(0, count($w['up']) - 1)])];
}

/** The Long Table: is this chair one that is kept for somebody of the city? Every third is, so nobody ever sits alone, and nobody sits between two players. */
function year_seat_kept(int $spot): bool
{
    return $spot % 3 === 1;
}

/** Who of the city has that chair: their key in engine/souls/. */
function year_seat_soul(array $e, int $spot): string
{
    static $order = [];
    if (!isset($order[$e['id']])) {
        $who = array_keys(souls_books()['people']);
        usort($who, fn (string $a, string $b): int => crc32($e['id'] . $a) <=> crc32($e['id'] . $b));
        $order[$e['id']] = $who;
    }
    return $order[$e['id']][intdiv($spot, 3) % count($order[$e['id']])];
}

/** The two chairs beside a chair: ['city' => the kept one, 'player' => the other]. */
function year_seats_by(int $spot): array
{
    return $spot % 3 === 2 ? ['city' => $spot - 1, 'player' => $spot + 1] : ['city' => $spot + 1, 'player' => $spot - 1];
}

/** Where a player sits and who is there: ['spot' => 0 for nowhere, 'soul', 'who' => the player beside them or 0, 'name']. Two queries. */
function year_beside(array $e, int $userid): array
{
    global $db;
    $spot = (int)$db->value('SELECT `spot` FROM `v4_year_places` WHERE `event` = ? AND `userid` = ?', [$e['id'], $userid], 0);
    if ($spot === 0) {
        return ['spot' => 0, 'soul' => '', 'who' => 0, 'name' => ''];
    }
    $by = year_seats_by($spot);
    $p = $db->row('SELECT `p`.`userid`, `u`.`username` FROM `v4_year_places` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`event` = ? AND `p`.`spot` = ?', [$e['id'], $by['player']]);
    return ['spot' => $spot, 'soul' => year_seat_soul($e, $by['city']), 'who' => (int)($p['userid'] ?? 0), 'name' => (string)($p['username'] ?? '')];
}

/** Four chairs to choose from: beside the players who sat down last, and then the first empty ones. [spot => the player beside it, or '']. */
function year_chairs(array $e): array
{
    global $db;
    $taken = [];
    foreach ($db->all('SELECT `p`.`spot`, `u`.`username` FROM `v4_year_places` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`event` = ? AND `p`.`spot` > 0 ORDER BY `p`.`at` DESC LIMIT 6000', [$e['id']]) as $r) {
        $taken[(int)$r['spot']] = (string)$r['username'];
    }
    $out = [];
    foreach ($taken as $spot => $name) {
        $by = year_seats_by($spot)['player'];
        if (!isset($taken[$by]) && count($out) < 3) {
            $out[$by] = $name;
        }
    }
    for ($spot = 2; count($out) < 4; $spot += 3) {                         // the first of each pair that nobody has begun on
        if (!isset($taken[$spot]) && !isset($taken[$spot + 1])) {
            $out[$spot] = '';
        }
    }
    ksort($out);
    return $out;
}

/** Take a chair. It is theirs until the end, and it uses nothing up. The key on (event, spot) sees to it that a chair holds one. */
function year_sit(array $e, int $userid, int $spot, int $now): string
{
    global $db;
    if ($spot < 2 || $spot > 20000 || year_seat_kept($spot)) {
        return play_outcome('info', 'That chair is kept', 'There is a card on it with somebody else\'s name.');
    }
    if ($db->value('SELECT 1 FROM `v4_year_places` WHERE `event` = ? AND `userid` = ?', [$e['id'], $userid]) !== null) {
        return play_outcome('info', 'You have a chair', 'It has your coat on it. It is yours until the end.');
    }
    if ($db->exec('INSERT IGNORE INTO `v4_year_places` (`event`, `userid`, `spot`, `at`) VALUES (?, ?, ?, ?)', [$e['id'], $userid, $spot, $now]) !== 1) {
        return play_outcome('info', 'Somebody sat down first', 'They are very sorry, and they are not getting up. There are others.');
    }
    $by = year_beside($e, $userid);
    return play_outcome('win', "Chair {$spot}", e(souls_person($by['soul'])['name']) . ($by['who'] > 0 ? ' is on one side of you, and ' . e($by['name']) . ' on the other.' : ' is on one side of you. The chair on the other side is still empty.'));
}

/** The Long Table: raise a glass to one side or the other. */
function year_toast(array $e, int $userid, int $who, int $says, int $now, array $ir): array
{
    $w = year_words();
    $by = year_beside($e, $userid);
    if ($by['spot'] === 0) {
        return [null, 'You are standing up', 'Take a chair first.'];
    }
    if (!isset($w['toasts'][$says])) {
        return [null, 'To what?', 'Choose something to say.'];
    }
    if ($who !== 0) {
        $back = year_did($e, $who, year_day($now));
        $met = $back !== null && (int)$back['who'] === $userid;
        year_tell($e, $who, $now, "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . "</a>, beside you at <a href='year.php'>{$e['name']}</a>, raised a glass: " . e($w['toasts'][$says]));
        return [['who' => $who, 'says' => $says, 'ok' => (int)$met], 'You raise a glass to ' . e($by['name']), $met ? 'They had already raised one to you. The two of them meet, and it can be heard three chairs away.' : 'They will hear of it. A candle is lit between you.'];
    }
    return [['says' => $says], 'You raise a glass', str_replace('{name}', e(souls_person($by['soul'])['short']), e($w['answers'][random_int(0, count($w['answers']) - 1)]))];
}

/** What a mask lets slip about somebody: only what their profile says too, and never where they are, which it does not always say. */
function year_slip(string $what, array $u, int $now): string
{
    global $db;
    $medals = $what === 'medals' ? (int)$db->value('SELECT COUNT(*) FROM `v3_achievements` WHERE `userid` = ?', [(int)$u['userid']]) : 0;
    $level = (int)$u['level'];
    $low = $level < 10 ? 1 : intdiv($level, 10) * 10;
    $days = intdiv($now - (int)$u['signedup'], 86400);
    return match ($what) {
        'level' => 'Somewhere between level ' . $low . ' and ' . ($low === 1 ? 9 : $low + 9),
        'medals' => match (true) { $medals === 0 => 'Has not one medal', $medals < 10 => 'Has fewer than ten medals', $medals < 30 => 'Has between ten and thirty medals', default => 'Has more medals than most' },
        'gang' => (int)$u['gang'] > 0 ? 'Has a gang' : 'Has no gang',
        default => $days < 30 ? 'Has not been here a month' : ($days < 365 ? 'Has been here for ' . kin_span($days * 86400) : 'Has been here for more than a year'),
    };
}

/** Give somebody a mask: five names, theirs among them, and two things that are true. Residents are put among residents and players among players, as far as there are any. */
function year_mask_give(array $e, array $u, int $slip, int $now): int
{
    global $db;
    $resident = resident_named((string)($u['username'] ?? ''));
    $near = $db->all('SELECT `userid` FROM `users` WHERE `userid` <> ? AND `fedjail` = 0 AND ' . ($resident ? '`user_level` = 0 AND `username` LIKE ?' : '`user_level` > 0 AND `laston` > ? AND `level` > 0') . ' ORDER BY ABS(CAST(`level` AS SIGNED) - ?), `userid` LIMIT 9',
        [(int)$u['userid'], $resident ? '%' . MCC_RESIDENT_MARK : $now - 45 * 86400, (int)$u['level']]);
    $ids = array_map('intval', array_column($near, 'userid'));
    if (count($ids) < 4) {
        $ids = array_values(array_unique(array_merge($ids, array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `userid` <> ? AND `fedjail` = 0 AND (`user_level` > 0 OR `username` LIKE ?) ORDER BY `user_level` = 0, `laston` DESC, `userid` LIMIT 12', [(int)$u['userid'], '%' . MCC_RESIDENT_MARK]), 'userid')))));
    }
    shuffle($ids);
    $ids = array_slice($ids, 0, 4);
    $ids[] = (int)$u['userid'];
    sort($ids);
    [, $a, $b] = year_words()['slips'][$slip];
    $data = implode(',', $ids) . "\n" . year_slip($a, $u, $now) . "\n" . year_slip($b, $u, $now);
    for ($try = 0; $try < 6; $try++) {
        $spot = random_int(4, 437 * ($try < 3 ? 1 : 20) - 1);           // which mask says nothing about who has it on. From 4, so that the number is never taken for what it lets slip
        if ($db->exec('INSERT IGNORE INTO `v4_year_places` (`event`, `userid`, `spot`, `pick`, `data`, `at`) VALUES (?, ?, ?, ?, ?, ?)', [$e['id'], (int)$u['userid'], $spot, $slip, $data, $now]) === 1) {
            return $spot;
        }
        if ($db->value('SELECT 1 FROM `v4_year_places` WHERE `event` = ? AND `userid` = ?', [$e['id'], (int)$u['userid']]) !== null) {
            return 0;
        }
    }
    return 0;
}

/** Night of Masks: put one on. */
function year_mask(array $e, array $me, int $slip, int $now): array
{
    if (!isset(year_words()['slips'][$slip])) {
        return [null, 'Still you', 'Choose what it may let slip.'];
    }
    $spot = year_mask_give($e, $me, $slip, $now);
    return $spot === 0 ? [null, 'You are wearing one', 'You put a second one on over the first, and it looks like a mistake.']
        : [['pick' => $slip], 'You are ' . year_mask_name($spot), 'It is on until the last night, or until somebody says your name. You will hear if they do.'];
}

/** Night of Masks: say who somebody is. The first who has it right has the mask. */
function year_guess(array $e, int $userid, int $mask, int $name, int $now, array $ir): array
{
    global $db;
    $m = $mask > 0 ? $db->row('SELECT * FROM `v4_year_places` WHERE `event` = ? AND `spot` = ? FOR UPDATE', [$e['id'], $mask]) : null;
    if ($m === null || (int)$m['userid'] === $userid) {
        return [null, 'Nobody there', $m === null ? 'That mask has gone from the room.' : 'That is a mirror.'];
    }
    if ((int)$m['found_by'] > 0) {
        return [null, 'Too late', 'That mask is already off. You can still look at the others today.'];
    }
    if (!in_array($name, array_map('intval', explode(',', (string)strstr($m['data'], "\n", true))), true)) {
        return [null, 'Not one of them', 'It is one of the five.'];
    }
    $is = year_mask_name($mask);
    if ($name !== (int)$m['userid']) {
        return [['who' => 0, 'pick' => $mask], 'It is not', "{$is} bows to you, and does not say who. You can try again tomorrow."];
    }
    $db->exec('UPDATE `v4_year_places` SET `found_by` = ? WHERE `event` = ? AND `spot` = ? AND `found_by` = 0', [$userid, $e['id'], $mask]);
    $them = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$name], '');
    if (!resident_named($them)) {
        event_add($name, "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . "</a> looked at {$is} and said your name. Your mask is off. It was good while it lasted.");
    }
    return [['who' => $name, 'pick' => $mask, 'ok' => 1], "{$is} takes it off", 'It is ' . e($them) . '. You said so before anybody else did.'];
}

/** There are always a few masks in the room: residents put them on when players have not. */
function year_masks_fill(array $e, int $now): void
{
    global $db;
    $short = MCC_YEAR_MASKS - (int)$db->value('SELECT COUNT(*) FROM `v4_year_places` WHERE `event` = ? AND `spot` > 0 AND `found_by` = 0', [$e['id']]);
    if ($short <= 0 || (int)$db->value('SELECT COUNT(*) FROM `v4_year_places` WHERE `event` = ?', [$e['id']]) > 60) {
        return;
    }
    $who = resident_some($short, 'NOT EXISTS (SELECT 1 FROM `v4_year_places` AS `y` WHERE `y`.`event` = ? AND `y`.`userid` = `r`.`userid`)', [$e['id']]);
    foreach ($who ? $db->all('SELECT `userid`, `username`, `level`, `gang`, `signedup` FROM `users` WHERE `userid` IN (' . implode(', ', $who) . ')') : [] as $u) {
        year_mask_give($e, $u, random_int(0, count(year_words()['slips']) - 1), $now);
    }
}
