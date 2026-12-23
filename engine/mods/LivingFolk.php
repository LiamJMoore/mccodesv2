<?php
declare(strict_types=1);

/**
 * Consequences. Somebody you robbed, beat, spared or helped turns up days later with an offer, a grudge or a favour
 * (engine/living/callers.php, known.php and again.php have what they say, and engine/mods/LivingGuest.php decides who it is). Which one, and what they can be talked into, depends on where the
 * player stands, their skills, gang and pockets, and on what they chose before: a choice can leave a mark, and a visit
 * can bring the same person back.
 *
 * What a choice costs and everything that can go wrong with it is worked out here from the same line that decides it,
 * and printed on the button. Nothing is hidden but the reward.
 *
 * Balance: at most one new caller a day, three waiting. The best choice in an average visit is worth about 4 units
 * (folk_unit()) after costs, so with one visit every day or two it comes to a sixth or less of the daily missions
 * ($16,500, $66,000 and $165,000 a day at levels 5, 20 and 50). tools/dev/living_year.php prints the sum.
 */
require_once __DIR__ . '/Payday.php';
require_once __DIR__ . '/LivingGuest.php';
const MCC_FOLK_UNIT = [140, 60];           // one unit of money: this, plus this for each level up to 50
const MCC_FOLK_CHANCE = 40;                // percent, that a deed which could bring somebody does, once a day; the first always does
const MCC_FOLK_DAYS = [2, 9];              // days until they come...
const MCC_FOLK_FIRST = [16, 26];           // ...and hours, for a player's first
const MCC_FOLK_WAITS = 12;                 // days they will wait to be seen
const MCC_FOLK_AT_ONCE = 3;                // waiting or on their way

function folk_scenes(): array
{
    static $all = null;
    return $all ??= array_merge(...array_map(fn (string $f): array => require dirname(__DIR__) . "/living/{$f}.php", ['callers', 'known', 'again']));
}

function folk_unit(int $level): int
{
    return MCC_FOLK_UNIT[0] + MCC_FOLK_UNIT[1] * pay_level($level, 50);
}

/** One of the notes the scenes are written in, taken apart: [kind, about what, how much, second number]. "law+5", "m-3", "jail:20", "next:driver:4-9". */
function folk_token(string $t): array
{
    if (preg_match('/^(m|x|union|press|old|law|money|street|\{side\})([+-]\d+)$/', $t, $m)) {
        return [$m[1] === 'm' ? 'cash' : ($m[1] === 'x' ? 'exp' : 'stand'), $m[1], (int)$m[2], 0];
    }
    if (preg_match('/^(jail|hosp|energy|brave|odds):(\d+)$/', $t, $m)) {
        return [$m[1], '', (int)$m[2], 0];
    }
    if (preg_match('/^bond([+-]\d+)$/', $t, $m)) {
        return ['bond', '', (int)$m[1], 0];
    }
    if (preg_match('/^push:([a-z]+):([+-][\d.]+)$/', $t, $m) && isset(MCC_MARKET_GOODS[$m[1]])) {
        return ['push', $m[1], (float)$m[2], 0];
    }
    if (preg_match('/^next:([a-z_]+):(\d+)-(\d+)$/', $t, $m)) {
        return ['next', $m[1], (int)$m[2], (int)$m[3]];
    }
    if (preg_match('/^(mark|item|give):(.+)$/', $t, $m)) {
        return [$m[1], $m[2], 1, 0];
    }
    if (preg_match('/^\+(\d+):(.+)$/', $t, $m)) {
        return ['help', $m[2], (int)$m[1], 0];
    }
    return ['need', $t, 0, 0];
}

/** A line of notes as tokens. An item's name has spaces in it, so a word with no sign or colon belongs to the one before. */
function folk_tokens(string $line): array
{
    $out = [];
    foreach (preg_split('/\s+/', trim($line), -1, PREG_SPLIT_NO_EMPTY) as $w) {
        if ($out && preg_match('/^[A-Za-z]+$/', $w) && preg_match('/^(item|give):/', (string)end($out))) {
            $out[array_key_last($out)] .= ' ' . $w;
        } else {
            $out[] = $w;
        }
    }
    return array_map(folk_token(...), $out);
}

/** Everything a condition can ask about. $who: 'level', 'gang', 'me' (living_me), 'skills'. */
function folk_true(string $if, array $who): bool
{
    if (str_starts_with($if, '!')) {
        return !folk_true(substr($if, 1), $who);
    }
    if (preg_match('/^(level|union|press|old|law|money|street)(>=|<=)(-?\d+)$/', $if, $m)) {
        $v = $m[1] === 'level' ? $who['level'] : $who['me']['s'][$m[1]] / 100;
        return $m[2] === '>=' ? $v >= (int)$m[3] : $v <= (int)$m[3];
    }
    if (str_starts_with($if, 'mark:')) {
        return in_array(substr($if, 5), $who['me']['marks'], true);
    }
    if (str_starts_with($if, 'skill:')) {
        return ($who['skills'][substr($if, 6)] ?? 0) > 0;
    }
    if ($if === 'gang') {
        return $who['gang'] > 0;
    }
    if (($g = guest_true($if, $who)) !== null) {
        return $g;
    }
    throw new LogicException("Not a condition a caller can have: {$if}");
}

/** What a condition is in words, for the line that explains the odds. HTML. */
function folk_words(string $if): string
{
    if (preg_match('/^(level|union|press|old|law|money|street)(>=|<=)(-?\d+)$/', $if, $m)) {
        return $m[1] === 'level' ? 'you are past level ' . $m[3] : e(MCC_POWERS[$m[1]]['name']) . ($m[2] === '>=' ? ' think well of you' : ' want you gone');
    }
    if (str_starts_with($if, 'skill:')) {
        return MCC_SKILLS[substr($if, 6)]['name'];
    }
    return $if === 'gang' ? 'you run with a gang' : (str_starts_with($if, 'mark:') ? (['dog' => 'you have a dog', 'room' => 'you have a room upstairs'][substr($if, 5)] ?? 'of what you did before') : e($if));
}

function folk_who(int $userid, int $level, int $gang, array $me): array
{
    return ['level' => $level, 'gang' => $gang, 'me' => $me, 'skills' => skill_ranks($userid)];
}

/**
 * Maybe somebody will come of this. Called with the player's standing locked, as a deed is written down. $me is
 * changed: it remembers which day somebody was last sent. $whom is who it was done to, when the deed can say.
 */
function folk_seed(int $userid, array &$me, string $kind, string $about, int $city, int $level, array $s, int $now, string $whom = ''): void
{
    global $db;
    $today = living_day($now);
    if ($me['seeded'] === $today || ($me['seeded'] > 0 && random_int(1, 100) > MCC_FOLK_CHANCE)) {
        return;
    }
    $first = $me['seeded'] === 0;
    $me['seeded'] = $today;
    $db->exec("UPDATE `v4_callers` SET `state` = 'gone' WHERE `userid` = ? AND `state` = 'waiting' AND `due` < ?", [$userid, $now - MCC_FOLK_WAITS * 86400]);
    if ((int)$db->value("SELECT COUNT(*) FROM `v4_callers` WHERE `userid` = ? AND `state` = 'waiting'", [$userid]) >= MCC_FOLK_AT_ONCE) {
        return;
    }
    $gang = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$userid], 0);
    $who = folk_who($userid, $level, $gang, $me);
    $came = guest_pick($userid, $kind, $whom, $about, $who, $now);
    if ($came === null) {
        return;                                                     // nothing they have not said lately
    }
    [$from, $to] = str_starts_with($came['whom'], 'yard:') ? MCC_GUEST_YARD : MCC_FOLK_DAYS;
    $wait = $first ? random_int(MCC_FOLK_FIRST[0] * 60, MCC_FOLK_FIRST[1] * 60) * 60 : random_int($from * 1440, $to * 1440) * 60;
    folk_send($userid, $came['scene'], $now + $wait, $came['about'], $city, $now, $came['last'], $came['whom'], $came['after']);
}

/** Somebody sets out. A follow-up is the same person: their face, their name and who it was about come along. $whom: the very person it was done to; $after: their visit before this one. */
function folk_send(int $userid, string $scene, int $due, string $about, int $city, int $now, ?array $last = null, string $whom = '', int $after = 0): int
{
    global $db;
    $f = living_face(random_int(...), 'fair', 0);
    $g = $last === null && $whom !== '' ? guest_row($whom) : null;
    return $db->insert('v4_callers', ['userid' => $userid, 'scene' => $scene, 'who' => $last['who'] ?? $g['who'] ?? '', 'face' => $last['face'] ?? $g['face'] ?? $f['face'], 'person' => $last['person'] ?? $g['person'] ?? $f['who'], 'about' => substr($last['about'] ?? $about, 0, 60),
        'city' => $last['city'] ?? $city, 'made' => $now, 'due' => $due, 'came_from' => $last['id'] ?? $after]);
}

/** Whoever is waiting to be seen: the one who has waited longest, or null. */
function folk_waiting(int $userid, ?int $now = null, bool $lock = false): ?array
{
    global $db;
    $now ??= time();
    $c = $db->row("SELECT * FROM `v4_callers` WHERE `userid` = ? AND `state` = 'waiting' AND `due` BETWEEN ? AND ? AND (`who` NOT LIKE 'yard:%' OR `made` > ?) ORDER BY `due`, `id` LIMIT 1" . ($lock ? ' FOR UPDATE' : ''), [$userid, $now - MCC_FOLK_WAITS * 86400, $now, $now - MCC_GUEST_OUT]);
    return $c !== null && isset(folk_scenes()[$c['scene']]) ? $c : null;
}

/** What they say, with the names put in. HTML. Some things are said in two ways, by whether this person knows what the player did. */
function folk_say(string|array $text, array $c): string
{
    $g = ($c['who'] ?? '') !== '' ? guest_of($c['who']) : null;
    if (is_array($text)) {
        $text = $text[preg_match('/^con:[a-z]+:(proud|sent)/', (string)($c['who'] ?? '')) === 1 ? 'knew' : 'fond'];
    }
    return strtr(str_contains($text, '{last}') ? strtr(e($text), ['{last}' => e($c['last'] ?? guest_last($c))]) : e($text), ['{p}' => e($c['person']), '{f}' => e($g !== null && $g['short'] !== '' ? $g['short'] : guest_short($c['person'])), '{who}' => e($c['about'] !== '' ? $c['about'] : 'somebody'), '{city}' => e(city_name((int)$c['city']) ?: 'the city')]);
}

/**
 * One choice, weighed for one player: ['say', 'can' => bool, 'why' => what stops them, 'odds' => 0 to 100, 'sum' => how the
 * odds are made up, 'costs' => [words], 'sure' => [what comes with it when it works], 'risks' => [what comes of it when it does not], 'minds' => [power => +1 or -1], 'bond' => what a resident will think of it, 'takes' => tokens]. HTML but for 'odds'.
 */
function folk_choice(array $choice, array $who, array $has, array $c): array
{
    [$say, $takes, , $win, , $lose] = $choice;
    $unit = folk_unit($who['level']);
    $out = ['say' => folk_say($say, $c), 'can' => true, 'why' => '', 'odds' => 100, 'sum' => '', 'costs' => [], 'sure' => [], 'risks' => [], 'minds' => [], 'bond' => 0, 'takes' => folk_tokens($takes)];
    $sum = [];
    $no = function (string $why) use (&$out): void {
        [$out['can'], $out['why']] = [false, $out['why'] ?: $why];
    };
    foreach ($out['takes'] as [$kind, $what, $n]) {
        switch ($kind) {
            case 'cash':
                $out['costs'][] = money_formatter(-$n * $unit);
                $has['money'] >= -$n * $unit || $no('You do not have ' . money_formatter(-$n * $unit) . ' on you.');
                break;
            case 'energy':
            case 'brave':
                $out['costs'][] = "{$n} {$kind}";
                $has[$kind] >= $n || $no("You need {$n} {$kind}.");
                break;
            case 'give':
                $out['costs'][] = 'a ' . e($what);
                isset($has['items'][$what]) || $no('You would need a ' . e($what) . '.');
                break;
            case 'odds':
                $out['odds'] = $n;
                $sum[] = (string)$n;
                break;
            case 'help':
                if (folk_true($what, $who)) {
                    $out['odds'] += $n;
                    $sum[] = "+{$n}: " . folk_words($what);
                }
                break;
            case 'need':
                folk_true($what, $who) || $no('Not for you: ' . folk_words($what) . '.');
        }
    }
    $out['odds'] = min(95, $out['odds']) + ($out['odds'] === 100 && count($sum) === 0 ? 5 : 0);
    $out['sum'] = count($sum) > 1 ? implode(', ', $sum) : '';
    foreach (['sure' => $win, 'risks' => $lose] as $when => $line) {
        foreach (folk_tokens($line) as [$kind, $what, $n]) {
            if ($kind === 'stand' && $what !== '{side}') {
                $out['minds'][$what] = ($out['minds'][$what] ?? 0) + $n;
            } elseif ($kind === 'bond') {
                $out['bond'] = $out['bond'] ?: $n;
            } elseif ($kind === 'jail') {
                $out[$when][] = "{$n} min in jail";
            } elseif ($kind === 'hosp') {
                $out[$when][] = "{$n} min in hospital";
            } elseif ($kind === 'cash' && $n < 0) {
                $out[$when][] = 'losing ' . money_formatter(-$n * $unit);
            }
        }
    }
    return $out;
}

/** What a player has that a choice might ask for. */
function folk_has(array $u): array
{
    global $db;
    $items = array_column($db->all("SELECT `i`.`itmname` FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid` WHERE `v`.`inv_userid` = ? AND `v`.`inv_qty` > 0 AND `i`.`itmname` IN ('Roll of Bandage', 'Doctors Bag')", [(int)$u['userid']]), 'itmname');
    return ['money' => (int)$u['money'], 'energy' => (int)$u['energy'], 'brave' => (int)$u['brave'], 'items' => array_flip($items)];
}

/**
 * Choose. The player's row is locked, then the visit, so the same answer sent from several devices is taken once: the
 * rest find nobody there. Returns the card that says what happened.
 */
function folk_answer(int $userid, int $id, int $pick, ?int $now = null): string
{
    global $db;
    $now ??= time();
    $said = play_outcome('info', 'They have gone', 'Nobody is waiting to hear that now.');
    $s = living_state();
    living_flush($userid);
    $db->attempt(function () use ($db, $userid, $id, $pick, $now, $s, &$said) {
        $u = $db->row('SELECT `userid`, `username`, `level`, `gang`, `money`, `energy`, `brave`, `jail`, `hospital`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $me = living_lock($userid, $now);                       // before the visits, as living_flush() does
        $c = folk_waiting($userid, $now, true);
        if ($u === null || $c === null || (int)$c['id'] !== $id) {
            return false;
        }
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            $said = play_outcome('info', 'Not from in there', 'They will wait until you are out.');
            return false;
        }
        $choice = folk_scenes()[$c['scene']][4][$pick] ?? null;
        if ($choice === null) {
            $said = play_outcome('info', 'Say that again', 'That was not one of the choices.');
            return false;
        }
        $level = (int)$u['level'];
        $o = folk_choice($choice, folk_who($userid, $level, (int)$u['gang'], $me), folk_has($u), $c);
        if (!$o['can']) {
            $said = play_outcome('info', 'Not today', $o['why']);
            return false;
        }
        $unit = folk_unit($level);
        $gains = [];
        $add = function (string $k, int $n) use (&$gains): void {
            $gains[$k] = ($gains[$k] ?? 0) + $n;
        };
        foreach ($o['takes'] as [$kind, $what, $n]) {
            $ok = match ($kind) {
                'cash' => wallet_take($userid, 'money', -$n * $unit),
                'energy', 'brave' => bar_spend($userid, $kind, $n),
                'give' => item_take($userid, (int)$db->value('SELECT `itmid` FROM `items` WHERE `itmname` = ? ORDER BY `itmid` LIMIT 1', [$what], 0), 1),
                default => true,
            };
            if (!$ok) {
                $said = play_outcome('info', 'Not today', 'You no longer have what it takes.');
                return false;
            }
            match ($kind) { 'cash' => $add('money', $n * $unit), 'energy', 'brave' => $add($kind, -$n), default => null };
        }
        $worked = random_int(1, 100) <= $o['odds'];
        [$text, $fx] = $worked ? [$choice[2], $choice[3]] : [$choice[4], $choice[5]];
        $stand = [];
        $side = $s['c'][(int)$c['city']]['h'] ?? 'street';
        foreach (folk_tokens($fx) as [$kind, $what, $n, $m]) {
            switch ($kind) {
                case 'cash':
                    if ($n > 0) {
                        wallet_give($userid, 'money', $n * $unit);
                        $add('money', $n * $unit);
                    } else {                                       // as much of it as they have
                        $lose = min(-$n * $unit, (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid], 0));
                        wallet_take($userid, 'money', max(0, $lose)) && $add('money', -max(0, $lose));
                    }
                    break;
                case 'exp':
                    $exp = (int)bonus_apply((int)ceil(($level + 1) ** 3 * 2.2 * $n / 100), $userid, 'exp_gain');
                    $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
                    $add('exp', $exp);
                    break;
                case 'stand':
                    $f = $what === '{side}' ? ($c['about'] !== '' && isset(MCC_POWERS[$c['about']]) ? $c['about'] : $side) : $what;
                    $stand[$f] = ($stand[$f] ?? 0) + $n;
                    break;
                case 'jail':
                    $min = max(1, (int)bonus_apply($n, $userid, 'jail_time'));
                    $db->exec('UPDATE `users` SET `jail` = ?, `jail_reason` = ? WHERE `userid` = ?', [$min, 'Somebody from before', $userid]);
                    $add('jail', $min);
                    break;
                case 'hosp':
                    $min = max(1, (int)bonus_apply($n, $userid, 'hospital_time'));
                    $db->exec('UPDATE `users` SET `hospital` = ?, `hospreason` = ? WHERE `userid` = ?', [$min, 'Somebody from before', $userid]);
                    $add('hospital', $min);
                    break;
                case 'item':
                    $item = (int)$db->value('SELECT `itmid` FROM `items` WHERE `itmname` = ? ORDER BY `itmid` LIMIT 1', [$what], 0);
                    if ($item > 0) {
                        item_add($userid, $item, 1);
                        $gains['item'] = $what;
                    }
                    break;
                case 'mark':
                    $me['marks'] = array_values(array_diff($me['marks'], [$what]));
                    $me['marks'][] = $what;
                    break;
                case 'bond':
                    if (str_starts_with((string)$c['who'], 'res:') && $db->value('SELECT 1 FROM `v4_residents` WHERE `userid` = ?', [(int)substr($c['who'], 4)]) !== null) {
                        resident_bond((int)substr($c['who'], 4), $userid, $n, 'called', $n > 0 ? ['revenge' => 0] : []);
                    }
                    break;
                case 'push':
                    market_push($what, (int)$u['location'], $n);
                    break;
                case 'next':
                    folk_send($userid, $what, $now + random_int($n * 1440, $m * 1440) * 60, '', 0, $now, $c);
            }
        }
        $moved = living_move($me, $stand);
        living_note($me, folk_scenes()[$c['scene']][2] . ', with ' . $c['person'], $moved, $now);
        living_save($userid, $me, $now);
        living_weigh($userid, $s, ['a' => max(0, $moved[$s['arc']['a'] ?? ''] ?? 0) / 100, 'b' => max(0, $moved[$s['arc']['b'] ?? ''] ?? 0) / 100]);
        $db->exec("UPDATE `v4_callers` SET `state` = 'done', `choice` = ?, `worked` = ?, `done_at` = ? WHERE `id` = ?", [$pick, $worked ? 1 : 0, $now, $id]);
        $bad = isset($gains['jail']) || isset($gains['hospital']) || !$worked;
        $said = play_outcome($bad ? 'lose' : 'win', $o['say'], folk_say($text ?: 'Nothing comes of it.', $c) . living_moved_html($moved), $gains);
        return true;
    });
    unset($GLOBALS['mcc_living_me'][$userid]);
    return $said;
}

/** A storyline has ended: the people who put most behind the winning side are sent for. */
function folk_thanks(array $end, array $s): void
{
    global $db;
    [$won, $lost] = $end['ending'] === 'a' ? ['a', 'b'] : ['b', 'a'];
    $now = time();
    foreach ($db->all("SELECT `userid` FROM `v4_living_weight` WHERE `month` = ? AND `{$won}` >= 5 AND `{$won}` > `{$lost}` ORDER BY `{$won}` DESC LIMIT 200", [$end['month']]) as $u) {
        folk_send((int)$u['userid'], 'thanks', $now + random_int(1, 24) * 3600, $end[$won], (int)$end['city'], $now);
    }
}

/** The visits a player has had, newest first, with what they chose. */
function folk_past(int $userid, int $limit = 12): array
{
    global $db;
    return $db->all("SELECT * FROM `v4_callers` WHERE `userid` = ? AND `state` = 'done' ORDER BY `done_at` DESC, `id` DESC LIMIT " . $limit, [$userid]);
}

/**
 * What the scenes come to, for tools/dev/living_year.php: every line checked, and what a player who always takes the
 * best-paid choice would make. Lines starting BAD are faults.
 */
function folk_worth(): array
{
    $all = folk_scenes();
    $out = $best = [];
    $value = function (string $key, int $deep = 0) use (&$value, $all): float {
        $top = 0.0;
        foreach ($all[$key][4] as [, $takes, , $win, , $lose]) {
            $odds = 100;
            $v = 0.0;
            foreach (folk_tokens($takes) as [$kind, , $n]) {
                $v += $kind === 'cash' ? $n : 0;
                $odds = $kind === 'odds' ? $n : ($kind === 'help' ? min(95, $odds + $n) : $odds);       // with everything that helps
            }
            foreach ([[$win, $odds / 100], [$lose, 1 - $odds / 100]] as [$line, $p]) {
                foreach (folk_tokens($line) as [$kind, $what, $n]) {
                    $v += $kind === 'cash' ? $p * $n : ($kind === 'next' && $deep < 4 ? $p * $value($what, $deep + 1) : 0);
                }
            }
            $top = max($top, $v);
        }
        return $top;
    };
    $written = 0;
    foreach ($all as $key => $scene) {
        [$from, $if, , $text, $choices] = $scene;
        $written += count($choices);
        if (count($choices) < 2) {
            $out[] = "BAD   {$key} is not a choice";
        }
        if ($from !== 'next') {
            $best[$key] = $value($key);
        }
        if ($from === 'again' && (!isset($all[substr($key, 0, -1)]) || count($scene[5] ?? []) !== count($all[substr($key, 0, -1)][4]))) {
            $out[] = "BAD   {$key} does not remember every answer";
        }
        if (is_array($text) && array_keys($text) !== ['fond', 'knew']) {
            $out[] = "BAD   {$key} is said in the wrong ways";
        }
        if (strlen($key) > 24) {
            $out[] = "BAD   {$key} is too long a name";
        }
        foreach ($choices as [, $takes, $won, $win, $lost, $lose]) {
            $odds = array_filter(folk_tokens($takes), fn (array $t): bool => $t[0] === 'odds');
            foreach (array_merge(folk_tokens($win), folk_tokens($lose)) as [$kind, $what]) {
                if ($kind === 'need' || ($kind === 'next' && !isset($all[$what]))) {
                    $out[] = "BAD   {$key}: {$what} means nothing";
                }
            }
            if ((bool)$odds !== ($lost !== '')) {
                $out[] = "BAD   {$key}: a chance with nothing said for failing, or the other way round";
            }
        }
    }
    $average = array_sum($best) / count($best);
    $out[] = sprintf('%d people may call, with %d things to say to them. The best-paid answer is worth %.1f units on average, all its follow-ups included.', count($all), $written, $average);
    foreach ([5, 20, 50] as $level) {
        // a new caller at most each day, at MCC_FOLK_CHANCE for each kind of deed: say one every day and a half for somebody busy
        $day = (int)($average * folk_unit($level) / 1.5);
        $out[] = sprintf('Level %d: about %s a day from callers at best (%.0f%% of the daily missions).', $level, '$' . number_format($day), $day / (3300 * $level) * 100);
        if ($day > 1100 * $level) {
            $out[] = 'BAD   callers pay more than a third of the daily missions';
        }
    }
    return $out;
}
