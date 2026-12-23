<?php
declare(strict_types=1);

/**
 * LMCodes: the table. Once or twice a week something happens to a gang and it has to decide: a cousin, a landlord, a safe that
 * nobody can open. The two old hands of the house bring it up and each say a word about it. Members argue by saying one of the lines there
 * are (nothing is typed), and may change their mind until it closes, which is when everybody who is about has spoken, or when time
 * is up. The president's word weighs more, and more again in a big gang; a made member's counts double. If nobody says anything
 * the bookkeeper decides. What was decided does something at once, and something else days or weeks later.
 *
 * What can happen is written in engine/gang/arcs.php (stories in chapters) and matters.php (one at a time): forty-five of them, so
 * the first repeat is about half a year away. A story keeps its people: the seed of the first chapter goes on to the next.
 *
 * MONEY. Sums are percent of table_day(): a day's work of everybody about, MCC_HOUSE_MOST of them at most. All of it moves the vault
 * and nobody's pocket. A cost is never more than a tenth of what is in the vault, and what comes of it is cut down by the same share, so
 * an empty vault buys nothing. A loss is never more than a twentieth. tools/dev/made_sim.php plays a year of it: on average it brings
 * about a quarter of a percent of a day's work a day for each member; knowing every answer by heart makes that six tenths.
 */
const MCC_GTABLE_VOTE = 40 * 3600;          // how long a matter is open
const MCC_GTABLE_GAP = [40, 84];            // hours from one closing to the next coming up: with the vote, about once every four days
const MCC_GTABLE_AGAIN = 200;               // days before the same thing may happen to a gang again
const MCC_GTABLE_TELL = 3;                  // seen within this many days: the vote waits for them (until its time is up)
const MCC_GTABLE_COST_MOST = 10;            // percent of the vault a decision can cost
const MCC_GTABLE_LOSS_MOST = 5;             // percent of the vault that can be lost by one
const MCC_GTABLE_PROPS = ['hat', 'note', 'key', 'crate', 'ring', 'cap', 'ledger', 'letter', 'coin', 'glass', 'music', 'pail', 'paw', 'vault', 'eye', 'megaphone', 'horse', 'moon', 'glove'];
const MCC_GTABLE_NAMES = [                  // none of them says he or she, but for m1
    'cousin' => ['Robin', 'Frankie', 'Lee', 'Marlo', 'Jules', 'Teddy', 'Charlie', 'Vesper'],
    'kid' => ['Pip', 'Button', 'Sparrow', 'Nip', 'Inch', 'Tuppence', 'Midge', 'Cricket'],
    'kid2' => ['Young Marsh', 'Specs', 'Ginger', 'Half-Pint'],
    'm1' => ['Mr Hollis', 'Mr Abelard', 'Mr Quist', 'Mr Trelawney', 'Mr Osei', 'Mr Lindgren'],
    'n1' => ['Sal Whitlock', 'Bernie Croft', 'Alex Darrow', 'Lou Castellan', 'Morgan Pyke', 'Jo Hathersage', 'Sam Okafor', 'Val Rennick', 'Kit Marlborough', 'Ash Penrose', 'Dale Fenwick', 'Noor Hadley'],
    'n2' => ['Cass Ebdon', 'Gil Travers', 'Merle Stroud', 'Ray Tolliver', 'Andy Vance', 'Pat Moncrieff', 'Hilary Stokes', 'Toni Rusk', 'Bo Lattimer', 'Ellis Gant'],
    'street' => ['Tanner Street', 'Gasworks Lane', 'Old Chandler Row', 'Candle Street', 'Ferry Steps', 'Mercer Street', 'Saltmarket', 'Bell Alley', 'Foundry Road', 'Lantern Hill'],
    'rival' => ['the Tannery lot', 'the Bell Alley crowd', 'the Saltmarket people', 'the Ferry Steps crew', 'the Lantern Hill set'],
];

/** Everything that can happen: key => [title, who, prop, when, [text], bar, books, ways]. */
function table_book(): array
{
    static $all = null;
    return $all ??= (require dirname(__DIR__) . '/gang/arcs.php') + (require dirname(__DIR__) . '/gang/matters.php');
}

/** The people in a story, by its seed. */
function table_names(int $seed): array
{
    $r = art_random($seed);
    $out = [];
    foreach (MCC_GTABLE_NAMES as $k => $list) {
        $out[$k] = $list[$r(0, count($list) - 1)];
    }
    return $out;
}

/** Words out of a story, with its names in. The words are ours and are HTML already; $boss is a player's name, and goes through e(). */
function table_text(string $words, int $seed, array $house, string $boss = ''): string
{
    $names = table_names($seed) + ['barman' => $house['barman'], 'books' => $house['bookkeeper']];
    $names['boss'] = e($boss !== '' ? $boss : 'your president');
    return (string)preg_replace_callback('/\{(\w+)\}/', function (array $m) use ($names): string {
        $k = strtolower($m[1]);
        return !isset($names[$k]) ? $m[0] : ($m[1] !== $k ? ucfirst($names[$k]) : $names[$k]);
    }, $words);
}

/** The two hands of a gang's house, for table_text(), when the page has not asked. */
function table_house(int $gang, bool $lock = false): array
{
    global $db;
    $h = $db->row('SELECT * FROM `v4_gang_house` WHERE `gang` = ?' . ($lock ? ' FOR UPDATE' : ''), [$gang]) ?? ['gang' => $gang, 'begun' => time(), 'founded' => 0, 'bar' => 0, 'books' => 0, 'bar_mood' => 0, 'books_mood' => 0];
    return $h + ['barman' => house_hand('bar', $gang, (int)$h['bar']), 'bookkeeper' => house_hand('books', $gang, (int)$h['books'])];
}

/** What a day's work of these levels is worth: the measure of every sum at the table. */
function table_day(array $levels): int
{
    rsort($levels);
    return (int)array_sum(array_map(fn (int $l): float => days_work($l), array_slice($levels, 0, MCC_HOUSE_MOST)));
}

/** A sum somebody might say aloud. */
function table_round(float $sum): int
{
    $step = $sum < 1000 ? 10 : ($sum < 20000 ? 50 : 500);
    return (int)(round($sum / $step) * $step);
}

/** What a way costs a vault that holds this much. */
function table_cost(array $way, int $day, int $vault): int
{
    return min(table_round($day * $way[1] / 100), intdiv($vault * MCC_GTABLE_COST_MOST, 100));
}

/** How much a member's word weighs. $members is how many there are in the gang. */
function table_weight(string $role, bool $made, int $members): int
{
    return $role === 'president' ? 3 + intdiv($members, 10) : ($role === 'vice' || $made ? 2 : 1);
}

/** Whether something may happen to a gang: its `when`, how many are about, and how old its house is. */
function table_may(string $when, int $men, int $days): bool
{
    foreach (array_filter(explode(' ', $when)) as $w) {
        [$k, $n] = explode('=', $w . '=0');
        if ($k === 'never' || $k === 'men' && $men < (int)$n || $k === 'day' && $days < (int)$n) {
            return false;
        }
    }
    return true;
}

/* ---- something happens ---- */

/** Put something on a gang's table: this chapter of a story, or with none whatever comes. False if there is no room for it, or nobody to hear. */
function table_open(int $gang, string $key = '', int $seed = 0): bool
{
    global $db;
    $book = table_book();
    $told = null;
    $ok = (bool)$db->transaction(function () use ($db, $gang, $key, $seed, $book, &$told): bool {
        $told = null;
        $g = $db->row('SELECT `gangID`, `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        if ($g === null) {
            $db->exec('DELETE FROM `v4_gang_house` WHERE `gang` = ?', [$gang]);
            return false;
        }
        house_roll($gang);
        $h = table_house($gang, true);
        $now = time();
        if ($key === '' && (int)($h['next'] ?? 0) > $now) {
            return false;                                          // somebody else has just seen to it
        }
        $wait = function (int $seconds) use ($db, $gang, $now): bool {
            $db->exec('UPDATE `v4_gang_house` SET `next` = ? WHERE `gang` = ?', [$now + $seconds, $gang]);
            return false;
        };
        $about = $db->all('SELECT `userid`, `level` FROM `users` WHERE `gang` = ? AND `user_level` > 0 AND `laston` > ? ORDER BY `laston` DESC LIMIT 100', [$gang, $now - MCC_HOUSE_ABOUT * 86400]);
        if (!$about) {
            return $wait(2 * 86400);                               // an empty house waits, and nothing piles up
        }
        if ($db->value('SELECT 1 FROM `v4_gang_table` WHERE `gang` = ? AND `live` = 1', [$gang]) !== null) {
            return $wait(MCC_GTABLE_VOTE);
        }
        if ($key === '') {
            $seen = array_column($db->all('SELECT `matter`, MAX(`opened`) AS `at` FROM `v4_gang_table` WHERE `gang` = ? GROUP BY `matter`', [$gang]), 'at', 'matter');
            $stories = (int)$db->value("SELECT COUNT(*) FROM `v4_gang_later` WHERE `gang` = ? AND `kind` = 'next'", [$gang], 0);
            $days = intdiv($now - ((int)$h['founded'] ?: (int)$h['begun']), 86400);
            $can = [];
            foreach ($book as $k => $m) {
                $first = str_contains($m[7]['a'][4] . $m[7]['b'][4] . ($m[7]['c'][4] ?? '') . json_encode(array_column($m[7], 5)), 'next:');       // the start of a long one
                if (table_may($m[3], count($about), $days) && (int)($seen[$k] ?? 0) < $now - MCC_GTABLE_AGAIN * 86400 && !($first && $stories >= 2)) {
                    $can[] = $k;
                    if ($first) {
                        $can[] = $k;
                    }
                }
            }
            if (!$can) {
                return $wait(3 * 86400);
            }
            $key = $can[random_int(0, count($can) - 1)];
        }
        if (!isset($book[$key])) {
            return false;                                          // a chapter that has been taken out of the book since
        }
        $seed = $seed ?: random_int(1, 2000000000);
        $until = $now + MCC_GTABLE_VOTE;
        $id = $db->insert('v4_gang_table', ['gang' => $gang, 'matter' => $key, 'seed' => $seed, 'day' => table_day(array_map(fn (array $u): int => (int)$u['level'], $about)), 'opened' => $now, 'until' => $until]);
        $db->exec('UPDATE `v4_gang_house` SET `next` = ? WHERE `gang` = ?', [$until + 3600 * random_int(...MCC_GTABLE_GAP), $gang]);
        // in a house that residents run, theirs is a voice like any other
        foreach ($db->all("SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` = 0 AND `username` LIKE '%(resident)' ORDER BY `userid` = ? DESC, `userid` LIMIT 3", [$gang, (int)$g['gangPRESIDENT']]) as $r) {
            $ways = array_keys($book[$key][7]);
            $db->insert('v4_gang_says', ['matter' => $id, 'gang' => $gang, 'userid' => (int)$r['userid'], 'way' => $ways[random_int(0, count($ways) - 1)], 'why' => random_int(0, 2), 'at' => $now]);
        }
        house_book($until);
        $told = $book[$key][0];
        $GLOBALS['mcc_table_words'] = table_text($told, $seed, $h);
        return true;
    });
    if ($ok && $told !== null) {
        $title = (string)$GLOBALS['mcc_table_words'];
        house_tell($gang, "Something has come up at the gang&#039;s table: {$title}. <a href='yourgang.php?action=table'>Have your say</a>.");
        chat_notice("g{$gang}", 'On the table: ' . text_from_html($title) . '. Have your say before it is settled without you.', 'table');
    }
    return $ok;
}

/** Say something: a way, and which of its three reasons. */
function table_say(int $gang, int $me, int $id, string $way, int $why): array
{
    global $db;
    $r = gang_act($gang, $me, 'member', function () use ($db, $gang, $me, $id, $way, $why): array {
        $t = $db->row('SELECT * FROM `v4_gang_table` WHERE `id` = ? AND `gang` = ? AND `live` = 1 FOR UPDATE', [$id, $gang]) ?? gang_refuse('That has been settled.');
        $ways = (table_book()[$t['matter']] ?? null)[7] ?? gang_refuse('Nobody remembers what that was about.');
        if (!isset($ways[$way], $ways[$way][2][$why])) {
            gang_refuse('Nobody caught that. Say one of the things there are to say.');
        }
        $db->run('INSERT INTO `v4_gang_says` (`matter`, `gang`, `userid`, `way`, `why`, `at`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `way` = VALUES(`way`), `why` = VALUES(`why`), `at` = VALUES(`at`)', [$id, $gang, $me, $way, $why, time()]);
        $left = (int)$db->value('SELECT COUNT(*) FROM `users` AS `u` LEFT JOIN `v4_gang_says` AS `s` ON `s`.`matter` = ? AND `s`.`userid` = `u`.`userid` WHERE `u`.`gang` = ? AND `u`.`user_level` > 0 AND `u`.`laston` > ? AND `s`.`userid` IS NULL', [$id, $gang, time() - MCC_GTABLE_TELL * 86400], 0);
        return ['left' => $left, 'words' => $ways[$way][2][$why], 'seed' => (int)$t['seed']];
    });
    if ($r['ok'] && $r['left'] === 0) {
        $r['closed'] = table_close($gang, $id);
    }
    return $r;
}

/* ---- and it is settled ---- */

/** What a list of effects comes to, done: money, respect, moods, people. Call with the gang locked. Returns ['money', 'respect', 'heat', 'deed', 'staff' => a line, or '']. */
function table_fx(int $gang, string $fx, array $t, array $h, int $share = 100): array
{
    global $db;
    $out = ['money' => 0, 'respect' => 0, 'heat' => 0, 'deed' => '', 'staff' => ''];
    foreach (array_filter(explode(' ', $fx)) as $f) {
        if (preg_match('/^(v|r|bar|books|heat)([+-][\d.]+)$/', $f, $m)) {
            $n = (float)$m[2];
            if ($m[1] === 'v') {
                $vault = (int)$db->value('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$gang], 0);
                $sum = table_round(abs($n) * (int)$t['day'] / 100 * ($n > 0 ? $share / 100 * (1 + .04 * (int)$h['books_mood']) : 1));        // a bookkeeper who thinks well of you finds more in the same figures
                $sum = $n > 0 ? min($sum, max(0, MCC_GANG_MAX - $vault)) : min($sum, intdiv($vault * MCC_GTABLE_LOSS_MOST, 100));
                if ($sum > 0) {
                    vault_why('house');
                    $n > 0 ? vault_give($gang, $sum) : vault_take($gang, $sum);
                }
                $out['money'] += $n > 0 ? $sum : -$sum;
            } elseif ($m[1] === 'r') {
                $db->exec('UPDATE `gangs` SET `gangRESPECT` = GREATEST(0, CAST(`gangRESPECT` AS SIGNED) + ?) WHERE `gangID` = ?', [(int)$n, $gang]);
                $out['respect'] += (int)$n;
            } elseif ($m[1] === 'heat') {
                $out['heat'] += (int)$n;
            } else {
                $db->exec("UPDATE `v4_gang_house` SET `{$m[1]}_mood` = GREATEST(?, LEAST(?, `{$m[1]}_mood` + ?)) WHERE `gang` = ?", [-MCC_HOUSE_MOOD, MCC_HOUSE_MOOD, (int)$n, $gang]);
            }
        } elseif (str_starts_with($f, 'deed:')) {
            $out['deed'] = substr($f, 5);
        } elseif ($f === 'firebar' || $f === 'firebooks') {
            $job = substr($f, 4);
            $db->exec("UPDATE `v4_gang_house` SET `{$job}` = `{$job}` + 1, `{$job}_mood` = 0 WHERE `gang` = ?", [$gang]);
            $was = $h[$job === 'bar' ? 'barman' : 'bookkeeper'];
            $new = house_hand($job, $gang, (int)$h[$job] + 1);
            $out['staff'] = $job === 'bar' ? "{$was} is gone from behind the bar. {$new} has the keys now." : "{$was} has taken her pencils. {$new} keeps the book now.";
            house_note($gang, 'staff', 0, '', 0, $out['staff']);
        } elseif (preg_match('/^folk([+=-])(\w+)$/', $f, $m)) {
            $state = ['+' => 'here', '=' => 'one', '-' => 'gone'][$m[1]];
            if ($state === 'gone') {
                $db->exec("UPDATE `v4_gang_folk` SET `state` = 'gone' WHERE `gang` = ? AND `who` = ?", [$gang, $m[2]]);
            } else {
                $db->run('INSERT INTO `v4_gang_folk` (`gang`, `who`, `seed`, `state`, `since`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `seed` = VALUES(`seed`), `state` = VALUES(`state`)', [$gang, $m[2], (int)$t['seed'], $state, time()]);
            }
        } elseif (preg_match('/^next:(\w+):(\d+)$/', $f, $m)) {
            $at = time() + 86400 * (int)$m[2] + random_int(-20000, 20000);
            $db->insert('v4_gang_later', ['gang' => $gang, 'at' => $at, 'kind' => 'next', 'matter' => $m[1], 'seed' => (int)$t['seed'], 'text' => '', 'fx' => '']);
            house_book($at);
        }
    }
    return $out;
}

/** What it came to, in a few words of HTML: "$4,000 in the vault, 3 more respect". */
function table_came(array $d): string
{
    $out = [];
    if ($d['money'] !== 0) {
        $out[] = money_formatter(abs($d['money'])) . ($d['money'] > 0 ? ' in the vault' : ' out of it');
    }
    if ($d['respect'] !== 0) {
        $out[] = abs($d['respect']) . ($d['respect'] > 0 ? ' more respect' : ' less respect');
    }
    return $out ? ucfirst(implode(', ', $out)) . '.' : '';
}

/**
 * Which way it went: [way, how]. $says is each word said: ['way', 'weight', 'boss' => bool]. Between equals it goes the president's way, or
 * else the cheaper; with nothing said, the bookkeeper takes the cheapest.
 */
function table_count(array $ways, array $says): array
{
    if (!$says) {
        $cheap = array_map(fn (array $w): float => (float)$w[1], $ways);
        return [(string)array_search(min($cheap), $cheap, true), 'books'];
    }
    $sum = array_fill_keys(array_keys($ways), 0);
    $boss = '';
    foreach ($says as $s) {
        if (isset($sum[$s['way']])) {
            $sum[$s['way']] += $s['weight'];
            $boss = $s['boss'] ? $s['way'] : $boss;
        }
    }
    $best = array_keys($sum, max($sum), true);
    if (count($best) === 1) {
        return [(string)$best[0], 'said'];
    }
    if ($boss !== '' && in_array($boss, $best, true)) {
        return [$boss, 'boss'];
    }
    usort($best, fn (string $a, string $b): int => (float)$ways[$a][1] <=> (float)$ways[$b][1]);
    return [$best[0], 'tie'];
}

/** Settle a matter, if it is still on the table. With $late, only when its time is up. Returns its row as it was settled, with 'did', or null. */
function table_close(int $gang, int $id, bool $late = false): ?array
{
    global $db;
    $after = null;
    $row = $db->transaction(function () use ($db, $gang, $id, $late, &$after): ?array {
        $after = null;
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        $t = $db->row('SELECT * FROM `v4_gang_table` WHERE `id` = ? AND `gang` = ? AND `live` = 1 FOR UPDATE', [$id, $gang]);
        if ($g === null || $t === null || $late && (int)$t['until'] > time()) {
            return null;
        }
        $h = table_house($gang, true);
        $m = table_book()[$t['matter']] ?? null;
        if ($m === null) {                                       // staff have taken it out of the book
            $db->exec('UPDATE `v4_gang_table` SET `live` = NULL, `closed` = ? WHERE `id` = ?', [time(), $id]);
            return null;
        }
        $people = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang], 0);
        $says = $for = [];
        foreach ($db->all("SELECT `s`.`userid`, `s`.`way`, `x`.`made` FROM `v4_gang_says` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`gang` = ? LEFT JOIN `v4_gang_made` AS `x` ON `x`.`gang` = `u`.`gang` AND `x`.`userid` = `u`.`userid` AND `x`.`state` = 'made' WHERE `s`.`matter` = ?", [$gang, $id]) as $s) {
            $role = gang_role($g, (int)$s['userid']);
            $says[] = ['way' => $s['way'], 'weight' => table_weight($role, $s['made'] !== null, $people), 'boss' => $role === 'president'];
            $for[$s['way']][] = (int)$s['userid'];
        }
        [$way, $how] = table_count($m[7], $says);
        [$label, , , $now, $fx, $laters] = $m[7][$way];
        $want = table_round((int)$t['day'] * $m[7][$way][1] / 100);
        $cost = table_cost($m[7][$way], (int)$t['day'], (int)$g['gangMONEY']);
        if ($cost > 0) {
            vault_why('house');
            vault_take($gang, $cost);
        }
        $share = $want > 0 ? (int)round(100 * $cost / $want) : 100;
        $did = table_fx($gang, $fx, $t, $h, $share);
        $db->exec('UPDATE `v4_gang_table` SET `live` = NULL, `closed` = ?, `way` = ?, `cost` = ?, `how` = ? WHERE `id` = ?', [time(), $way, $cost, $how, $id]);
        if (count($laters) > 0) {
            $roll = random_int(1, array_sum(array_column($laters, 0)));
            foreach ($laters as [$weight, $days, $text, $then]) {
                $roll -= $weight;
                if ($roll <= 0) {
                    $at = time() + $days * 86400 + random_int(-14000, 14000);
                    $db->insert('v4_gang_later', ['gang' => $gang, 'at' => $at, 'kind' => 'word', 'matter' => $t['matter'], 'seed' => (int)$t['seed'], 'day' => (int)$t['day'], 'share' => $share, 'text' => $text, 'fx' => $then]);
                    house_book($at);
                    break;
                }
            }
        }
        $boss = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$g['gangPRESIDENT']], '');
        $title = table_text($m[0], (int)$t['seed'], $h, $boss);
        $label = table_text($label, (int)$t['seed'], $h, $boss);
        house_note($gang, 'matter', 0, '', $id, "<b>{$title}.</b> " . ($how === 'books' ? "Nobody said anything, so {$h['bookkeeper']} saw to it" : 'It was put to the table') . ": {$label}. " . table_text($now, (int)$t['seed'], $h, $boss));
        gang_log($gang, "The table: {$title}. {$label}." . ($cost > 0 ? ' ' . money_formatter($cost) . ' left the vault.' : '') . ($did['money'] !== 0 || $did['respect'] !== 0 ? ' ' . table_came($did) : ''));
        $after = ['for' => $for[$way] ?? [], 'did' => $did, 'title' => $title, 'label' => $label, 'cool' => (int)$h['bar_mood'] >= 2];
        return ['way' => $way, 'how' => $how, 'cost' => $cost, 'did' => $did, 'now' => table_text($now, (int)$t['seed'], $h, $boss), 'label' => $label, 'title' => $title] + $t;
    });
    if ($after !== null) {
        chat_notice("g{$gang}", "Settled: {$after['title']}. {$after['label']}.", 'table');
        foreach ($after['for'] as $who) {
            if ($after['did']['heat'] > 0) {                     // whoever wanted it answers for it, a little less when somebody at the bar covers for them
                heat_add($who, (int)ceil($after['did']['heat'] / ($after['cool'] ? 2 : 1)), 'had a say in something your gang did');
            }
            if ($after['did']['deed'] !== '') {
                living_deed($who, $after['did']['deed']);
            }
        }
        gang_grade_turn($gang);
    }
    return $row;
}

/** Something decided a while ago has come of something, or the next chapter begins. */
function table_later(int $gang, int $id): bool
{
    global $db;
    $l = $db->row('SELECT * FROM `v4_gang_later` WHERE `id` = ?', [$id]);
    if ($l === null) {
        return false;
    }
    if ($l['kind'] === 'next') {
        if (table_open($gang, $l['matter'], (int)$l['seed'])) {
            $db->exec('DELETE FROM `v4_gang_later` WHERE `id` = ?', [$id]);
            return true;
        }
        if (!isset(table_book()[$l['matter']]) || $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ?', [$gang]) === null) {
            $db->exec('DELETE FROM `v4_gang_later` WHERE `id` = ?', [$id]);
        } else {                                                 // the table is taken, or nobody is about: it keeps
            $db->exec('UPDATE `v4_gang_later` SET `at` = ? WHERE `id` = ?', [time() + 20 * 3600, $id]);
        }
        return false;
    }
    $said = $db->transaction(function () use ($db, $gang, $id): ?string {
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        $l = $db->row('SELECT * FROM `v4_gang_later` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($l === null) {
            return null;
        }
        $db->exec('DELETE FROM `v4_gang_later` WHERE `id` = ?', [$id]);
        if ($g === null) {
            return null;
        }
        $h = table_house($gang, true);
        $did = table_fx($gang, (string)$l['fx'], $l, $h, (int)$l['share']);
        $text = table_text((string)$l['text'], (int)$l['seed'], $h, (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$g['gangPRESIDENT']], ''));
        $came = table_came($did);
        house_note($gang, 'later', 0, '', 0, $text . ($came !== '' ? " <i>{$came}</i>" : ''));
        gang_log($gang, $text . ($came !== '' ? " {$came}" : ''));
        return $text;
    });
    if ($said !== null) {
        house_tell($gang, "{$said} <a href='yourgang.php?action=table'>It goes back to something the table decided</a>.");
        gang_grade_turn($gang);
    }
    return $said !== null;
}
