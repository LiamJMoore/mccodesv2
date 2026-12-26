<?php
declare(strict_types=1);

/**
 * LMCodes: residents' lives. They walk out with somebody, marry, part, pick whoever is to come after them, and hand over what they ran when they
 * go; and what happens to them is written down in a few lines, which their profile tells. ResidentHouses.php makes families of it.
 *
 * NOTHING HERE IS MADE UP AFTERWARDS. A line (v4_life_lines) is written when the thing happens, by whatever did it: life_note() here, or
 * resident_news(), whose bigger stories all pass through life_heard(). A profile with little to tell says little.
 *
 * WHO WRITES. Only the residents' own round, which holds their lock, so two of these never meet; what a turn changes is undone with the turn.
 * Players are in none of it: no player is courted, no player's marriage, family or joint account (Marriage.php, Family.php) is read or
 * written, and no money or thing goes to one. A company or a gang is only ever handed from one resident to another, as it stands.
 *
 * WHAT IT COSTS. Courting is a turn like any other, drawn with a weight of one: a few short reads by key. The rest is a few short house steps.
 */
const MCC_LIFE_MEET = 18 * 3600;           // seconds between one evening of a couple's and the next
const MCC_LIFE_EVENINGS = 4;               // evenings before anybody buys a ring
const MCC_LIFE_LOST = 30 * 86400;          // two who have not managed an evening for so long have let it go
const MCC_LIFE_NEAR = 15;                  // levels between two who would look at each other
const MCC_LIFE_MARRIES = 45;               // in a hundred
const MCC_LIFE_WARM = [-2, 4];             // a marriage at the first is over; it gets no warmer than the second
const MCC_LIFE_QUARREL = ['hot' => 48, 'proud' => 40, 'sly' => 38, 'cold' => 30, 'nervy' => 28, 'kind' => 14];     // in a hundred evenings
const MCC_LIFE_RING = [1000, 10];          // what it costs: no more than a player's ring, and one part in ten of what they carry
const MCC_LIFE_LINES = 14;                 // lines kept of one life: the smallest and oldest go first
const MCC_LIFE_SHOWN = 6;
const MCC_LIFE_BATCH = 50;                 // old stories made into lines in one step
const MCC_LIFE_BIG = ['jail' => 1, 'hot' => 1, 'want' => 2, 'rose' => 2, 'pray' => 2, 'feud' => 2, 'taken' => 2, 'picked' => 2, 'firm' => 3, 'parted' => 3, 'heir' => 3, 'house' => 4, 'gang' => 4, 'wed' => 4, 'prophet' => 4, 'hall' => 5, 'fell' => 5, 'gone' => 6];      // how long each kind is worth keeping. A kind that is not here is not part of a life
const MCC_LIFE_FALL = [12, 25, 480];       // one time in so many, at every look (four a day), whoever runs a gang is sent down, from this level, for so many minutes
const MCC_LIFE_OLD = [70, 45];             // whoever has a chair, a company or a house and somebody to leave it to retires from this level, after so many days here

/* ---- the record ---- */

/** What somebody has done, and what they did, where it is not the same word. */
const MCC_LIFE_PAST = ['been to see' => 'went to see', 'taken' => 'took', 'done' => 'did', 'shaken' => 'shook', 'become' => 'became', 'fallen' => 'fell', 'broken' => 'broke', 'begun' => 'began', 'chosen' => 'chose', 'driven' => 'drove', 'eaten' => 'ate', 'forgotten' => 'forgot', 'grown' => 'grew', 'no' => 'had no', 'risen' => 'rose', 'seen' => 'saw',
    'spoken' => 'spoke', 'stolen' => 'stole', 'sworn' => 'swore', 'thrown' => 'threw', 'worn' => 'wore', 'written' => 'wrote'];

/** A story from the residents' book, as a line of somebody's life: "has settled things with Ada" is what they did, not what they have done. */
function life_past(string $text): string
{
    $text = preg_replace('/ \(residents?\)/', '', $text);
    $text = preg_replace('/^and (.+?) have a feud on\b.*$/s', 'fell out with $1 for good', $text);
    $text = strtr((string)$text, ['has their name over' => 'got their name over', 'is known for their' => 'came to be known for their', ', and leaving the trade to others' => ', and left the trade to others', ', and is looking for people' => '', '. It stands at ' => '. It stood at ', 'has been to the end of every line and come back' => 'went to the end of every line and came back', 'says the dividends will do' => 'said the dividends would do', 'is somebody to step aside for now: level' => 'became somebody to step aside for, at level']);
    $text = preg_replace('/^and (.+?) are not speaking, and are\b/', 'stopped speaking to $1, and is', $text);
    $text = preg_replace_callback('/^has (' . implode('|', array_keys(MCC_LIFE_PAST)) . ') /', fn (array $m): string => MCC_LIFE_PAST[$m[1]] . ' ', (string)$text);
    $text = preg_replace(['/^has beaten /', '/^has put an? /', '/^has gone /', '/^has been /', '/^has come /', '/^has given /', '/^has /', '/^is closing /', '/^is (.+?) now, with /', '/^is no longer /', '/^is (.+?) no longer\b.*$/s', '/^is out in /', '/^is still /', '/^says that /', '/^is wanted /', '/^is in a cell /', '/^was /'], ['beat ', 'put an ', 'went ', 'was ', 'came ', 'gave ', '', 'closed ', 'became $1, with ', 'stopped being ', 'stopped being $1', 'was out in ', 'was still ', 'said that ', 'was wanted ', 'went to a cell ', 'was '], $text);
    return rtrim((string)$text, '. ');
}

/** One line of a life. $text begins with a verb in the past and has no full stop; plain text, made safe where it is shown. */
function life_note(int $id, string $kind, string $text, int $other = 0, int $house = 0, int $at = 0): void
{
    global $db;
    $big = MCC_LIFE_BIG[$kind] ?? 1;
    $db->insert('v4_life_lines', ['userid' => $id, 'at' => $at ?: time(), 'kind' => $kind, 'big' => $big, 'other' => $other, 'house' => $house, 'text' => substr($text, 0, 200)]);
    $all = $db->all('SELECT `id`, `big` FROM `v4_life_lines` WHERE `userid` = ? ORDER BY `big`, `at`, `id`', [$id]);
    foreach (array_slice($all, 0, max(0, count($all) - MCC_LIFE_LINES)) as $old) {
        $db->exec('DELETE FROM `v4_life_lines` WHERE `id` = ?', [(int)$old['id']]);
    }
}

/** resident_news() has been told something: it is part of a life if it is big enough, and of a kind lives are made of. */
function life_heard(string $kind, int $id, string $text, int $big, int $b = 0): void
{
    if ($kind === 'firm' && str_starts_with($text, 'closed ')) {
        return;                                                          // the last day of a company: 'is closing' was a line of theirs already
    }
    if (($big >= 2 || $kind === 'gang') && isset(MCC_LIFE_BIG[$kind]) && !in_array($kind, ['wed', 'parted', 'heir', 'house', 'fell'], true)) {       // those write their own, to both sides
        life_note($id, $kind, life_past($text), $b);
        // nobody thinks more of a family for what it has lost; and what is said of City Hall may be anything (lives_hall() sees to that, and hall_scandal())
        $kind === 'hall' || preg_match('/^(has lost|has turned the key|has moved on|is closing|has taken .+ into)\b/', $text) || great_deed($id, $kind);
    }
}

/**
 * A city that had residents before any of this has their stories in its news still: those are lines of their lives too, fifty at a time, once. $m['told'] is
 * how far that has got, and -1 when it is done; $m['tell'] is the last that was news before the first line here.
 */
function lives_remember(array &$m): void
{
    global $db;
    $from = (int)($m['told'] ?? 0);
    if ($from < 0) {
        return;
    }
    if (!isset($m['tell'])) {                                            // kept before there is a line of ours, so that a batch which is cut short is only begun again
        $m['told'] = 0;
        $m['tell'] = (int)$db->value('SELECT MAX(`id`) FROM `v4_resident_news` WHERE `at` < COALESCE((SELECT MIN(`at`) FROM `v4_life_lines`), ?)', [time() + 1], 0);
        return;
    }
    $all = $db->all('SELECT `n`.* FROM `v4_resident_news` AS `n` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `n`.`a` AND `r`.`state` = 1 WHERE `n`.`id` > ? AND `n`.`id` <= ? ORDER BY `n`.`id` LIMIT ' . MCC_LIFE_BATCH, [$from, (int)$m['tell']]);
    $db->transaction(function () use ($all): void {
        foreach ($all as $n) {
            if (((int)$n['big'] >= 2 || $n['kind'] === 'gang') && isset(MCC_LIFE_BIG[$n['kind']])) {
                life_note((int)$n['a'], (string)$n['kind'], life_past((string)$n['text']), (int)$n['b'], 0, (int)$n['at']);
            }
        }
    });
    $m['told'] = count($all) < MCC_LIFE_BATCH ? -1 : (int)end($all)['id'];
    if ($m['told'] < 0) {
        unset($m['tell']);
    }
}

/** Their row, made if they have none. */
function life_of(int $id): array
{
    global $db;
    $l = $db->row('SELECT * FROM `v4_lives` WHERE `userid` = ?', [$id]);
    if ($l === null) {
        $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id], '');
        $db->run('INSERT IGNORE INTO `v4_lives` (`userid`, `last`) VALUES (?, ?)', [$id, life_last($name)]);
        $l = $db->row('SELECT * FROM `v4_lives` WHERE `userid` = ?', [$id]);
    }
    return $l;
}

/** The name of their family: the last word of theirs. */
function life_last(string $name): string
{
    $words = explode(' ', resident_plain($name));
    return substr((string)preg_replace('/[^A-Za-z-]/', '', end($words)), 0, 24);
}

/** A few hundred who have no row yet, by number, so that nobody has to look for them. $m['lives'] is how far this has got. */
function lives_enrol(array &$m): void
{
    global $db;
    $new = $db->all('SELECT `r`.`userid`, `u`.`username` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` > ? ORDER BY `r`.`userid` LIMIT 300', [(int)($m['lives'] ?? 0)]);
    if ($new) {
        $db->run('INSERT IGNORE INTO `v4_lives` (`userid`, `last`) VALUES ' . implode(', ', array_fill(0, count($new), '(?, ?)')), array_merge(...array_map(fn (array $r): array => [(int)$r['userid'], life_last((string)$r['username'])], $new)));
        $m['lives'] = (int)end($new)['userid'];
    }
}

/* ---- two of them ---- */

/** Some prefer their own kind: one in twelve, for good. It decides who they look at and nothing else. */
function life_likes(int $id): bool
{
    return crc32("likes {$id}") % 12 === 0;
}

/** Whether they are the marrying kind: under half are, and it is for good. The rest are perfectly happy. */
function life_marries(int $id): bool
{
    return crc32("marries {$id}") % 100 < MCC_LIFE_MARRIES;
}

/** Whether these two could marry at all. Each row: userid, gender, last, house, spouse, gone. Nobody marries a name or a house of their own. */
function life_could(array $a, array $b): bool
{
    $same = $a['gender'] === $b['gender'];
    return (int)$a['userid'] !== (int)$b['userid'] && (int)$a['spouse'] === 0 && (int)$b['spouse'] === 0 && (int)$a['gone'] === 0 && (int)$b['gone'] === 0 && $a['last'] !== $b['last']
        && ((int)$a['house'] === 0 || (int)$a['house'] !== (int)$b['house']) && life_likes((int)$a['userid']) === $same && life_likes((int)$b['userid']) === $same && life_marries((int)$a['userid']) && life_marries((int)$b['userid']);
}

/** Why these two are on bad terms, or '': they have a feud of their own, or their gangs are at war. */
function life_quarrel(int $a, int $b): string
{
    global $db;
    if ($db->value("SELECT 1 FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ? AND `kind` = 'feud'", [min($a, $b), max($a, $b)]) !== null) {
        return 'feud';
    }
    return $db->value('SELECT 1 FROM `users` AS `u` INNER JOIN `users` AS `v` ON `v`.`userid` = ? INNER JOIN `gangwars` AS `w` ON (`w`.`warDECLARER` = `u`.`gang` AND `w`.`warDECLARED` = `v`.`gang`) OR (`w`.`warDECLARER` = `v`.`gang` AND `w`.`warDECLARED` = `u`.`gang`)
        WHERE `u`.`userid` = ? AND `u`.`gang` > 0 AND `v`.`gang` > 0 LIMIT 1', [$b, $a]) !== null ? 'war' : '';
}

/** Somebody to walk out with, in this city: the best of forty who live here, read along the key from a place picked by chance. Somebody of a great house looks among the other houses first (a few hundred people at most), and is less particular there: that is how houses are joined. 0 when there is nobody. */
function life_match(array $u, array $l): int
{
    global $db;
    $from = random_int(0, (int)$db->value('SELECT MAX(`userid`) FROM `v4_lives`', [], 0));
    $me = ['gender' => $u['gender']] + $l;
    $best = [0, INF];
    foreach ((int)$l['house'] > 0 ? [-1, $from, 0] : [$from, 0] as $start) {
        $near = $start < 0 ? MCC_LIFE_NEAR * 2 : MCC_LIFE_NEAR;
        foreach ($db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`gender`, `u`.`level`, `u`.`gang`, `u`.`location`, `r`.`trade`, `r`.`rival`, `l`.`last`, `l`.`house`, `l`.`spouse`, `l`.`sweet`, `l`.`gone` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid`
            WHERE ' . ($start < 0 ? '`l`.`house` > 0 AND `l`.`house` <> ? AND `l`.`spouse` = 0 AND `l`.`sweet` = 0 AND `r`.`state` = 1 AND `u`.`location` = ?' : '`r`.`state` = 1 AND `r`.`home` = ? AND `r`.`userid` > ? ORDER BY `r`.`userid` LIMIT 40'), $start < 0 ? [(int)$l['house'], (int)$u['location']] : [(int)$u['location'], $start]) as $x) {
            $gap = abs((int)$x['level'] - (int)$u['level']);
            if ((int)$x['sweet'] !== 0 || $gap > $near || (int)$x['location'] !== (int)$u['location'] || (int)$x['rival'] === (int)$u['userid'] || !life_could($me, $x)) {
                continue;
            }
            $far = $gap - ((int)$x['gang'] > 0 && $x['gang'] === $u['gang'] ? 5 : 0) - ((int)$x['house'] > 0 ? 6 : 0);       // a colleague, or somebody with a name
            if ($far < $best[1]) {
                $best = [(int)$x['userid'], $far];
            }
        }
        if ($best[0] > 0 || $from === 0) {
            break;
        }
    }
    return $best[0];
}

/** An evening: with whoever they are married to or walking out with, or with somebody new. Their turn; true when they had one. */
function life_evening(array $r, array $u, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    $id = (int)$u['userid'];
    $l = life_of($id);
    if ((int)$l['met'] > $now - MCC_LIFE_MEET || !life_marries($id)) {
        return false;
    }
    $with = (int)$l['spouse'] ?: (int)$l['sweet'];
    if ($with === 0) {
        $them = life_match($u, $l);
        if ($them === 0 || life_quarrel($id, $them) !== '') {
            return false;
        }
        $db->exec('UPDATE `v4_lives` SET `sweet` = IF(`userid` = ?, ?, ?), `warmth` = 1, `met` = ? WHERE `userid` IN (?, ?) AND `sweet` = 0 AND `spouse` = 0', [$id, $them, $id, $now, $id, $them]);
        return true;
    }
    $x = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`location`, `u`.`hospital`, `u`.`jail`, `r`.`temper`, `r`.`state` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$with]);
    if ($x === null || (int)$x['state'] !== 1) {
        life_apart($id);                                                 // resident_on_depart saw to it; this is for one who went some other way
        return false;
    }
    $why = life_quarrel($id, $with);
    if ((int)$l['spouse'] === 0) {
        if ($why !== '' || (int)$l['met'] < $now - MCC_LIFE_LOST) {
            life_apart($id);
            return false;
        }
        if ((int)$x['location'] !== (int)$u['location'] || (int)$x['hospital'] > 0 || (int)$x['jail'] > 0) {
            return false;
        }
        if ((int)$l['warmth'] >= MCC_LIFE_EVENINGS) {
            return life_wed($id, $with);
        }
        $db->exec('UPDATE `v4_lives` SET `warmth` = `warmth` + 1, `met` = ? WHERE `userid` IN (?, ?)', [$now, $id, $with]);
        return true;
    }
    if ($why === '' && (int)$x['location'] !== (int)$u['location']) {
        return false;
    }
    $odds = intdiv((MCC_LIFE_QUARREL[$r['temper']] ?? 30) + (MCC_LIFE_QUARREL[$x['temper']] ?? 30), 2);
    $by = $why !== '' ? -2 : (random_int(1, 100) <= $odds ? -1 : 1);
    $warm = min(MCC_LIFE_WARM[1], (int)$l['warmth'] + $by);
    if ($warm <= MCC_LIFE_WARM[0]) {
        return life_part($id, $why);
    }
    $db->exec('UPDATE `v4_lives` SET `warmth` = ?, `met` = ? WHERE `userid` IN (?, ?)', [$warm, $now, $id, $with]);
    return true;
}

/** Nothing came of it, and nobody hears of it. */
function life_apart(int $id): void
{
    global $db;
    $db->exec('UPDATE `v4_lives` SET `sweet` = 0, `warmth` = 0 WHERE `sweet` = ?', [$id]);
    $db->exec('UPDATE `v4_lives` SET `sweet` = 0, `spouse` = 0, `wed` = 0, `warmth` = 0 WHERE `userid` = ?', [$id]);
}

/** The two of them, with what a wedding or a parting has to know: [id => row]. */
function life_two(int $a, int $b): array
{
    global $db;
    return array_column($db->all('SELECT `l`.*, `u`.`username`, `u`.`gender`, `u`.`level`, `u`.`location`, `u`.`money`, `r`.`temper` FROM `v4_lives` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`userid` WHERE `l`.`userid` IN (?, ?)', [$a, $b]), null, 'userid');
}

/** $a marries $b. Each keeps their own name. In a transaction. */
function life_wed(int $a, int $b): bool
{
    global $db;
    life_of($a);
    life_of($b);
    $two = life_two($a, $b);
    if (count($two) !== 2 || !life_could($two[$a], $two[$b])) {
        $db->exec('UPDATE `v4_lives` SET `sweet` = 0, `warmth` = 0 WHERE `userid` IN (?, ?) AND `sweet` IN (?, ?)', [$a, $b, $a, $b]);       // a marriage either of them is in is not touched
        return false;
    }
    [$x, $y] = [resident_plain((string)$two[$a]['username']), resident_plain((string)$two[$b]['username'])];
    $now = time();
    life_apart($a);
    life_apart($b);
    $db->exec('UPDATE `v4_lives` SET `spouse` = IF(`userid` = ?, ?, ?), `wed` = ?, `met` = ?, `warmth` = 3 WHERE `userid` IN (?, ?)', [$a, $b, $a, $now, $now, $a, $b]);
    among_moves_in($a, $b);                                              // and has their door (engine/mods/Among.php)
    $db->exec("UPDATE `v4_lives` SET `kin` = 'kin' WHERE `userid` IN (?, ?) AND `kin` = 'wed'", [$a, $b]);      // that was by an earlier marriage: they are simply of the family by now
    resident_pay($a, -min(MCC_RING_PRICE, max(0, intdiv((int)$two[$a]['money'], MCC_LIFE_RING[1]))), 'living');
    [$how, $house] = great_wedding($two[$a], $two[$b]);
    life_note($a, 'wed', "married {$y}", $b, $house);
    life_note($b, 'wed', "married {$x}", $a, $house);
    $known = max((int)$two[$a]['level'], (int)$two[$b]['level']) >= 60 || (int)$two[$a]['house'] + (int)$two[$b]['house'] > 0;
    resident_news('wed', $a, "has married {$two[$b]['username']}" . $how, (int)$two[$a]['location'], $how !== '' ? 3 : ($known ? 2 : 1), $b);
    resident_book('weddings');
    return true;
}

/** They part. $why: 'feud' or 'war' when that is what did it. In a transaction. */
function life_part(int $id, string $why = ''): bool
{
    global $db;
    $b = (int)life_of($id)['spouse'];
    $two = $b > 0 ? life_two($id, $b) : [];
    if (count($two) !== 2) {
        life_apart($id);
        return false;
    }
    life_apart($id);
    life_apart($b);
    among_moves_out($id, $b);
    [$x, $y] = [resident_plain((string)$two[$id]['username']), resident_plain((string)$two[$b]['username'])];
    $words = ['feud' => ', after one fight too many', 'war' => ', their gangs being at war'][$why] ?? '';
    $sore = $why !== '' || in_array($two[$id]['temper'], ['hot', 'proud'], true) || in_array($two[$b]['temper'], ['hot', 'proud'], true);
    $how = great_parting($two[$id], $two[$b], $sore);
    life_note($id, 'parted', "parted from {$y}{$words}", $b);
    life_note($b, 'parted', "parted from {$x}{$words}", $id);
    if ($sore) {                                                         // and it is not forgotten
        $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?) AND `rival` = 0', [$id, $b, $id, $id, $b]);
    }
    $known = max((int)$two[$id]['level'], (int)$two[$b]['level']) >= 60 || (int)$two[$id]['house'] + (int)$two[$b]['house'] > 0;
    resident_news('parted', $id, "has parted from {$two[$b]['username']}{$words}{$how}", (int)$two[$id]['location'], $how !== '' ? 3 : ($known ? 2 : 1), $b);
    resident_book('partings');
    return true;
}

/* ---- who comes after them ---- */

/** What they have that somebody would have to take over: ['gang' => id or 0, 'firm' => id or 0, 'house' => id or 0]. */
function life_holds(int $id): array
{
    global $db;
    return ['gang' => (int)$db->value('SELECT `g`.`gangID` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangPRESIDENT` = ? LIMIT 1', [$id], 0),
        'firm' => (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `owner` = ? AND `npc` = 1 AND `state` <> 'closed' ORDER BY `class` DESC LIMIT 1", [$id], 0),
        'house' => (int)$db->value('SELECT `id` FROM `v4_great` WHERE `head` = ? AND `ended` = 0 LIMIT 1', [$id], 0)];
}

/** Whether this one can come after somebody: a resident who is here and has no chair of their own. */
function life_fit(int $heir): bool
{
    global $db;
    return $heir > 0 && $db->value('SELECT 1 FROM `v4_residents` AS `r` WHERE `r`.`userid` = ? AND `r`.`state` = 1 AND NOT EXISTS (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangPRESIDENT` = `r`.`userid`)', [$heir]) !== null;
}

/** Where a gang of theirs lives, and the level that takes: nobody runs one from a city they may not live in. */
function life_gang_city(int $gang): array
{
    global $db;
    $c = $db->row('SELECT `x`.`city`, COALESCE(`c`.`cityminlevel`, 0) AS `level` FROM `v4_resident_gangs` AS `x` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city` WHERE `x`.`gang` = ?', [$gang]);
    return [(int)($c['city'] ?? 0), (int)($c['level'] ?? 0)];
}

/** The level their company's trade takes, the higher if they have two: nobody runs one who is not up to it. 0 when they have none. */
function life_trade(int $owner): int
{
    global $db;
    return max([0, ...array_map(fn (array $f): int => MCC_FIRMS[$f['kind']]['level'], $db->all("SELECT `kind` FROM `v4_firms` WHERE `owner` = ? AND `npc` = 1 AND `state` <> 'closed'", [$owner]))]);
}

/** Pick somebody to come after them: of their own family first, then of their gang; a good way below them, and as near to them as that allows. Returns who, or 0. */
function life_pick(int $id): int
{
    global $db;
    $u = $db->row('SELECT `userid`, `username`, `level`, `gang`, `location` FROM `users` WHERE `userid` = ?', [$id]);
    $l = life_of($id);
    $has = life_holds($id);
    // up to the trade, if there is a company: that has to be so when it is all there is, and is a point in their favour when there is a gang too (lives_heirs() has the same)
    $trade = life_trade($id);
    $least = $has['gang'] > 0 ? 0 : $trade;
    // `heir` goes first in each order: nobody has two people waiting for them to go, and nobody waits for two
    $may = "SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `l`.`house` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid`
        WHERE %s AND `u`.`userid` <> ? AND `u`.`level` < ? AND `u`.`level` >= {$least} AND NOT EXISTS (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangPRESIDENT` = `u`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `u`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_lives` AS `o` WHERE `o`.`heir` = `u`.`userid`)
        ORDER BY `u`.`level` >= {$trade} DESC, `l`.`kin` IN ('grown', 'heir') DESC, `u`.`level` DESC LIMIT 1";
    $them = (int)$l['house'] > 0 ? $db->row(sprintf($may, '`l`.`house` = ? AND `l`.`gone` = 0' . ($has['gang'] > 0 ? ' AND (`u`.`gang` = ? OR (`u`.`gang` = 0 AND `u`.`level` >= ?))' : '')), [(int)$l['house'], ...($has['gang'] > 0 ? [$has['gang'], life_gang_city($has['gang'])[1]] : []), $id, (int)$u['level']]) : null;
    if ($them === null && $has['gang'] > 0) {
        $them = $db->row(sprintf($may, '`u`.`gang` = ? AND `u`.`user_level` = 0'), [$has['gang'], $id, (int)$u['level'] - 5]);
    }
    if ($them === null) {
        return 0;
    }
    $heir = (int)$them['userid'];
    $db->transaction(function () use ($db, $id, $heir, $u, $l, $them): void {
        $db->exec('UPDATE `v4_lives` SET `heir` = ? WHERE `userid` = ?', [$heir, $id]);
        $house = (int)$l['house'];
        if ($house > 0 && (int)$them['house'] === 0 && great_room($house) && !great_sore($heir, array_keys(great_people($house)))) {
            great_join($house, $heir, 'heir', $id);
        }
        life_note($id, 'heir', 'took on ' . resident_plain((string)$them['username']) . ', to come after them', $heir, $house);
        life_note($heir, 'picked', 'was picked by ' . resident_plain((string)$u['username']) . ' to come after them', $id, $house);
        resident_news('heir', $id, "has let it be known that {$them['username']} is to come after them", (int)$u['location'], 2, $heir);
    });
    return $heir;
}

/**
 * Whoever is going leaves what they ran to whom they picked: the chair of a gang of residents, and a company, as they stand. What cannot be left is not: then
 * the gang picks for itself (resident_gang_fold()) and the company closes, as ever. The house sees to itself (great_turn()). Not inside a transaction
 * that holds the gang. $only: 'gang' or 'firm', and not the other. Returns the parts that were left.
 */
function life_hand_over(int $id, string $only = ''): array
{
    global $db;
    $l = $db->row('SELECT `heir`, `house` FROM `v4_lives` WHERE `userid` = ?', [$id]);
    $heir = (int)($l['heir'] ?? 0);
    if (!life_fit($heir)) {
        return [];
    }
    $has = ($only !== '' ? array_fill_keys(array_diff(['gang', 'firm'], [$only]), 0) : []) + life_holds($id);
    return $db->transaction(function () use ($db, $id, $heir, $has, $l): array {
        $two = gang_lock('SELECT `userid`, `username`, `gang`, `level`, `location` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$id, $heir]);
        $left = [];
        $chair = false;
        $g = $has['gang'] > 0 ? $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$has['gang']]) : null;
        if ($g !== null && (int)$g['gangPRESIDENT'] === $id) {
            $n = $db->row('SELECT COUNT(*) AS `all`, COALESCE(SUM(`user_level` = 0), 0) AS `npc` FROM `users` WHERE `gang` = ?', [$has['gang']]);
            [$city, $least] = life_gang_city($has['gang']);
            if ((int)$two[$heir]['gang'] === 0 && (int)$n['all'] < (int)$g['gangCAPACITY'] && (int)$n['npc'] >= 2 && (int)$two[$heir]['level'] >= $least) {
                crew_seat($g, $heir);
                $db->exec('UPDATE `v4_resident_gangs` SET `members` = `members` + 1 WHERE `gang` = ?', [$has['gang']]);
                $city > 0 && $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ? AND ' . MCC_TROUBLE_STAY, [$city, $heir]);
                $two[$heir]['gang'] = $has['gang'];
                $n['npc']++;
            }
            if ((int)$two[$heir]['gang'] === $has['gang'] && (int)$n['npc'] >= 3) {                 // the two of them left is what resident_gang_fold() asks for
                $deputy = (int)$g['gangVICEPRES'];
                resident_gang_seat($has['gang'], $heir, in_array($deputy, [$id, $heir, 0], true)
                    ? (int)$db->value('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` = 0 AND `userid` NOT IN (?, ?) ORDER BY `level` DESC, `userid` LIMIT 1', [$has['gang'], $id, $heir], $heir) : $deputy);
                house_note($has['gang'], 'boss', $heir, (string)$two[$heir]['username'], 0, (string)$two[$id]['username']);
                gang_log($has['gang'], gang_player_link($heir, (string)$two[$heir]['username']) . ' has the chair now. ' . gang_player_link($id, (string)$two[$id]['username']) . ' had picked them for it.');
                $left[] = gang_plain((string)$g['gangNAME']);
                $chair = true;
            }
        }
        // a company of theirs, and the big one too if they have both: all of it or none, and only to somebody who has none and is up to it
        $mine = $has['firm'] > 0 ? array_map('intval', array_column($db->all("SELECT `id` FROM `v4_firms` WHERE `owner` = ? AND `npc` = 1 AND `state` <> 'closed' ORDER BY `class` DESC, `id`", [$id]), 'id')) : [];
        $may = $mine && (int)$two[$heir]['level'] >= life_trade($id) && $db->value('SELECT 1 FROM `v4_firms` WHERE `owner` = ? LIMIT 1', [$heir]) === null;
        foreach ($may ? $mine : [] as $one) {
            $may = $may && ($f = firm_get($one, true)) !== null && !isset($f['st']['down']);
        }
        $went = [];
        foreach ($may ? $mine : [] as $one) {
            $f = firm_get($one, true);
            $post = (int)$db->value('SELECT `firm` FROM `v4_firm_staff` WHERE `userid` = ?', [$heir], 0);
            $at = $post === $one ? $f : ($post > 0 ? firm_get($post, true) : null);
            if ($at !== null) {
                firm_part($at, $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ?', [$heir]));       // nobody works for themselves, or for two
                $post === $one ? $f = $at : firm_save($at);
            }
            resident_hands_leave($heir);
            $f['owner'] = $heir;
            resident_firm_owner($f, (string)$db->value('SELECT `trade` FROM `v4_residents` WHERE `userid` = ?', [$heir], ''));
            firm_note($one, [resident_plain((string)$two[$heir]['username']) . ' runs the place now.']);
            $left[] = resident_plain((string)$f['name']);
            $went[$one] = (string)$f['name'];
            firm_save($f);
        }
        if ($went) {                                                     // what they have put by themselves is what they run it on
            $p = resident_means($heir, (int)$two[$heir]['level']);
            $p['next'] = min($p['next'], resident_firm_next((int)$db->value('SELECT `starts` FROM `v4_residents` WHERE `userid` = ?', [$heir], 0), 1));          // and they are in tomorrow, not in a fortnight
            resident_means_keep($p);
        }
        if ($left) {
            sway_give($heir, 6);
            $note = fn (string $field, string $what, int $which) => power_note($field, 'heir', "{$two[$heir]['username']} has {$what} from {$two[$id]['username']}, who had picked them for it", ['weight' => 2, 'city' => (int)$two[$heir]['location'], 'who' => $heir, 'other' => $id, $field => $which]);
            $chair && $note('gang', 'the chair of ' . gang_plain((string)$g['gangNAME']), $has['gang']);
            foreach ($went as $which => $name) {
                $note('firm', $name, $which);
            }
            [$x, $y] = [resident_plain((string)$two[$id]['username']), resident_plain((string)$two[$heir]['username'])];
            $what = resident_plain(implode(' and ', $left));
            life_note($id, 'heir', "left {$what} to {$y}", $heir, (int)$l['house']);
            life_note($heir, 'heir', "was left {$what} by {$x}", $id, (int)$l['house']);
            resident_news('heir', $heir, "has been left {$what} by {$two[$id]['username']}", (int)$two[$heir]['location'], 3, $id, $has['gang']);
        }
        return $left;
    });
}

/**
 * What they had put by goes to whoever comes after them, all of it, and none is made: it is in no pocket and no bank (v4_resident_means), so no player can come by it, and living costs a rich heir more
 * than a poor one, as it does anybody. In the transaction that they leave in.
 */
function life_leave_savings(int $id, int $heir): int
{
    global $db;
    $level = array_map('intval', array_column($db->all('SELECT `userid`, `level` FROM `users` WHERE `userid` IN (?, ?)', [$id, $heir]), 'level', 'userid'));
    [$theirs, $mine] = [resident_means($id, $level[$id]), resident_means($heir, $level[$heir])];
    $sum = $theirs['saved'];
    $mine['worth'] += $theirs['worth'];                                  // with the companies they have come into. It is counted again when they next look round
    $mine['saved'] += $sum;
    [$theirs['saved'], $theirs['worth']] = [0, 0];
    resident_means_keep($theirs);
    resident_means_keep($mine);
    return $sum;
}

/** One who runs something, has been here long enough and has somebody to leave it to hangs up their coat. Returns who, or 0. */
function life_retire(?int $now = null): int
{
    global $db;
    $now ??= time();
    [$level, $days] = MCC_LIFE_OLD;
    $may = $db->all('SELECT `l`.`userid`, `l`.`heir` FROM `v4_lives` AS `l` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`userid` AND `r`.`state` = 1 AND `r`.`came` < ? INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` AND `u`.`level` >= ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0
        WHERE `l`.`heir` > 0 AND NOT EXISTS (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangPRESIDENT` = `l`.`heir`) ORDER BY `r`.`came`, `l`.`userid` LIMIT 60', [$now - $days * 86400, $level]);
    shuffle($may);                                                       // any five of them: one who cannot go must not hold up the rest
    foreach (array_slice($may, 0, 5) as $r) {
        $id = (int)$r['userid'];
        if (!life_fit((int)$r['heir']) || !resident_may_retire($id)) {
            continue;
        }
        if ($db->attempt(function () use ($id, $r): bool {                   // all of it or nothing: whoever cannot go yet keeps the chair
            life_hand_over($id);
            $still = life_holds($id);
            if ($still['gang'] !== 0 || $still['firm'] !== 0) {
                return false;
            }
            life_leave_savings($id, (int)$r['heir']);
            return resident_retire($id) > 0;
        })) {
            return $id;
        }
    }
    return 0;
}

/**
 * It catches up with one of them. Somebody who runs a gang of residents and has picked who comes after them is sent down for it: the chair is not theirs any more, and they are only
 * another convict when they come out. Not while a player has business with them. $id: this one. Returns who, or 0.
 */
function life_fall(int $id = 0): int
{
    global $db;
    [, $level, $minutes] = MCC_LIFE_FALL;
    $all = $db->all('SELECT `r`.`userid`, `l`.`heir`, `l`.`house`, `u`.`username`, `u`.`location`, `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `g`.`gangPRESIDENT` AND `r`.`state` = 1 INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid` AND `l`.`heir` > 0
        INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`level` >= ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 WHERE ' . ($id > 0 ? '`r`.`userid` = ? AND ' : '') . MCC_RESIDENT_FREE_SQL . "
        AND NOT EXISTS (SELECT 1 FROM `v3_bounties` AS `y` WHERE `y`.`target` = `r`.`userid` AND `y`.`status` = 'open') LIMIT 50", $id > 0 ? [$level, $id] : [$level]);
    if (!$all) {
        return 0;
    }
    $r = $all[random_int(0, count($all) - 1)];
    $id = (int)$r['userid'];
    $gang = resident_plain(gang_plain((string)$r['gangNAME']));
    return $db->transaction(function () use ($id, $r, $gang, $minutes): int {
        if (!life_hand_over($id, 'gang')) {
            return 0;
        }
        resident_jailed($id, $minutes, "Running {$gang}, and other matters");
        life_note($id, 'fell', "went from the chair of {$gang} to a cell", 0, (int)$r['house']);
        great_deed($id, 'fell');
        sway_give($id, -15);
        power_note('gang', 'sentdown', "{$r['username']} went from the chair of " . gang_plain((string)$r['gangNAME']) . ' to a cell', ['weight' => 3, 'city' => (int)$r['location'], 'who' => $id, 'other' => (int)$r['heir']]);
        resident_news('fell', $id, "has gone from the chair of {$gang} to a cell. Eight hours, and somebody else has the keys", (int)$r['location'], 3);
        return $id;
    });
}

/**
 * Whoever of them holds a City Hall this week, by the hall's own rules (CityHall.php): it is a line in their life and a feather in the family's cap; a company of theirs
 * goes to whoever comes after them, for nobody runs a counter from that chair; and a house whose own stood against them does not take it well. $m['hall'] is
 * what has been seen to, as "week.city".
 */
function lives_hall(array &$m): void
{
    global $db;
    $week = turf_week();
    $done = array_filter((array)($m['hall'] ?? []), fn (string $k): bool => str_starts_with($k, "{$week}."));
    foreach ($db->all('SELECT `t`.`city`, `t`.`userid`, `u`.`username`, `c`.`cityname`, COALESCE(`l`.`house`, 0) AS `house` FROM `v4_hall_terms` AS `t` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `t`.`userid` AND `r`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`city`
        LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `t`.`userid` WHERE `t`.`week` = ? AND `t`.`ousted` = 0', [$week]) as $t) {
        [$id, $city] = [(int)$t['userid'], (int)$t['city']];
        if (life_holds($id)['firm'] > 0 && life_hand_over($id, 'firm')) {
            life_note($id, 'hall', 'gave up the counter for City Hall', 0, (int)$t['house']);
        }
        if (in_array("{$week}.{$city}", $done, true)) {
            continue;
        }
        $done[] = "{$week}.{$city}";
        $db->transaction(function () use ($db, $t, $id, $city, $week): void {
            if ($db->value("SELECT 1 FROM `v4_life_lines` WHERE `userid` = ? AND `kind` = 'hall' AND `at` >= ? AND `text` NOT LIKE 'gave up%' LIMIT 1", [$id, strtotime('monday this week')]) === null) {       // the news may have said so already (life_heard())
                life_note($id, 'hall', 'had the chair at City Hall in ' . text_from_html((string)$t['cityname']), 0, (int)$t['house']);
            }
            great_deed($id, 'hall');
            $mine = great_get((int)$t['house']);
            $lost = $mine === null ? null : $db->row('SELECT `c`.`userid`, `l`.`house` FROM `v4_hall_candidates` AS `c` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `c`.`userid` AND `l`.`house` > 0 AND `l`.`house` <> ? AND `l`.`gone` = 0 WHERE `c`.`week` = ? AND `c`.`city` = ? AND `c`.`userid` <> ? ORDER BY `c`.`userid` LIMIT 1', [(int)$t['house'], $week, $city, $id]);
            $theirs = great_get((int)($lost['house'] ?? 0));
            if ($theirs !== null && great_may_fall_out((int)$mine['id'], (int)$theirs['id'])) {
                great_feud($theirs, $mine, 'vote', (int)$lost['userid'], $id);
            }
        });
    }
    $m['hall'] = array_values($done);
}

/** Once every quarter of an hour: somebody with something to leave, and nobody to leave it to, picks. */
function lives_heirs(): void
{
    global $db;
    // whoever they had picked is no use to them any more
    $db->exec('UPDATE `v4_lives` AS `l` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`heir` AND `r`.`state` = 1 SET `l`.`heir` = 0 WHERE `l`.`heir` > 0 AND `r`.`userid` IS NULL');
    // and so is one who has a gang of their own by now, to somebody with a gang or a company to leave
    $db->exec('UPDATE `v4_lives` AS `l` INNER JOIN `gangs` AS `g` ON `g`.`gangPRESIDENT` = `l`.`heir` SET `l`.`heir` = 0 WHERE `l`.`heir` > 0 AND (EXISTS (SELECT 1 FROM `gangs` AS `o` WHERE `o`.`gangPRESIDENT` = `l`.`userid`) OR EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `l`.`userid` AND `f`.`npc` = 1))');
    // or who has joined another gang since, or may not live where this one does
    $db->exec('UPDATE `v4_lives` AS `l` INNER JOIN `gangs` AS `g` ON `g`.`gangPRESIDENT` = `l`.`userid` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`heir` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city`
        SET `l`.`heir` = 0 WHERE `l`.`heir` > 0 AND `u`.`gang` <> `g`.`gangID` AND (`u`.`gang` > 0 OR `u`.`level` < COALESCE(`c`.`cityminlevel`, 0))');
    // or who has a company of their own, or is not up to the trade of the one that is all there is to leave
    foreach ($db->all("SELECT `l`.`userid`, `f`.`kind`, `u`.`level`, EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = `l`.`heir`) AS `own`, EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `g`.`gangPRESIDENT` = `l`.`userid`) AS `gang`
        FROM `v4_firms` AS `f` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `f`.`owner` AND `l`.`heir` > 0 INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`heir` WHERE `f`.`npc` = 1 AND `f`.`state` <> 'closed'") as $r) {
        if ((int)$r['own'] === 1 || ((int)$r['gang'] === 0 && (int)$r['level'] < MCC_FIRMS[$r['kind']]['level'])) {
            $db->exec('UPDATE `v4_lives` SET `heir` = 0 WHERE `userid` = ?', [(int)$r['userid']]);
        }
    }
    // or, to somebody who has a house and nothing else, who is not of it any more
    $db->exec("UPDATE `v4_lives` AS `l` INNER JOIN `v4_great` AS `h` ON `h`.`head` = `l`.`userid` AND `h`.`ended` = 0 INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`userid` AND `r`.`state` = 1 INNER JOIN `v4_lives` AS `y` ON `y`.`userid` = `l`.`heir` SET `l`.`heir` = 0 WHERE `l`.`heir` > 0 AND `y`.`house` <> `h`.`id`
        AND NOT EXISTS (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangPRESIDENT` = `l`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `l`.`userid` AND `f`.`npc` = 1)");
    $who = $db->all("SELECT `h`.`userid` FROM (SELECT `g`.`gangPRESIDENT` AS `userid` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` UNION SELECT `owner` FROM `v4_firms` WHERE `npc` = 1 AND `owner` > 0 UNION SELECT `head` FROM `v4_great` WHERE `ended` = 0) AS `h`
        INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `h`.`userid` AND `r`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `h`.`userid` WHERE COALESCE(`l`.`heir`, 0) = 0 LIMIT 1000");
    shuffle($who);                                                       // any four (each can ask a dozen questions): there is always somebody with nobody to pick, and they must not hold up the rest
    foreach (array_slice($who, 0, 4) as $r) {
        if (life_pick((int)$r['userid']) > 0) {
            return;
        }
    }
}

/** Somebody has left the city. Whoever they were married to is free, and whoever they had picked waits for nobody. */
function life_gone(int $id): void
{
    global $db;
    $l = $db->row('SELECT * FROM `v4_lives` WHERE `userid` = ?', [$id]);
    if ($l === null) {
        return;
    }
    $for_good = ($GLOBALS['mcc_life_retiring'] ?? 0) === $id;
    if ((int)$l['spouse'] > 0) {
        $name = resident_plain((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id], ''));
        life_note((int)$l['spouse'], 'parted', $for_good ? "saw {$name} off at the station. Only one of them had a ticket" : "was left behind when {$name} took the train", $id, (int)$l['house']);
        life_apart((int)$l['spouse']);
    }
    life_apart($id);
    $db->exec('UPDATE `v4_lives` SET `heir` = 0 WHERE `heir` = ?', [$id]);
    if ((int)$l['house'] === 0 || $db->value('SELECT 1 FROM `v4_great` WHERE `id` = ? AND `head` = ?', [(int)$l['house'], $id]) === null) {
        $db->exec('UPDATE `v4_lives` SET `heir` = 0 WHERE `userid` = ?', [$id]);                    // the head's is wanted once more (great_succeed())
    }
    great_gone($l, $for_good);
}

resident_on_depart('life_gone');
resident_does('evening', 1, fn (array $r, array $u): bool => life_evening($r, $u), 'Out for the evening, in the good coat');
resident_house_step('lives', 300, function (array &$m): void {
    lives_enrol($m);
    lives_remember($m);
});
resident_house_step('heirs', 900, function (array &$m): void {
    lives_heirs();
});
resident_house_step('chairs', 1800, function (array &$m): void {
    lives_hall($m);
});
resident_house_step('fall', 21600, function (array &$m): void {
    random_int(1, MCC_LIFE_FALL[0]) === 1 && life_fall();
});
resident_house_step('hand', 43200, function (array &$m): void {
    life_retire();
});
