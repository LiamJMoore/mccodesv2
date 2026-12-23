<?php
declare(strict_types=1);

/**
 * LMCodes: what a crime leaves behind it. Somebody saw a coat. The purse belonged to somebody's cousin. The shop has a dog now.
 *
 * Some jobs leave something, far more often the ones where you were seen. It surfaces hours later, on criminal.php and, if an old
 * hand or the night operator knows you, on the telephone. It is one short scene with a real choice, each way with its chance and
 * its price on the button, and the last way of every scene is to let it be. That is also what happens when nobody answers in
 * MCC_WAKE_LIFE days, so to stay away costs what the button says and nothing else. The scenes are words in engine/capers/wake.php.
 *
 * What a choice does is written in a small language (wake_apply()): money, heat, a deed the powers of the city take note of, a mark on
 * the crime itself for some days, regard with an old hand, another scene later, and a tally towards what people call you.
 *
 * YOUR NAME. MCC_WAKE_NAMES has a line for each thing you can be known for. Every job and every choice counts towards one of them, and the
 * largest is what they call you, in three grades. Old deeds fade: past MCC_WAKE_FADE the tallies are halved. The name is worth
 * something in one place only: a way that suits it goes better (+4 a grade), and the button says so.
 *
 * MONEY. Sums are percent of a day's work (days_share()). At two scenes a day at the most, played for money, it is under two percent of a day.
 */
const MCC_WAKE_LEAVES = ['seen' => 45, 'drop' => 30, 'hurt' => 20, 'leave' => 15, 'win' => 22];    // percent of jobs of that kind that leave something...
const MCC_WAKE_PRESS = 14;                      // ...and of a whole bar of brave in single presses that came off
const MCC_WAKE_GAP = 5 * 3600;                  // seconds between two of them
const MCC_WAKE_DAY = 2;                         // new ones in a day
const MCC_WAKE_MOST = 3;                        // waiting at once
const MCC_WAKE_AFTER = [2 * 3600, 20 * 3600];   // how long after the job it surfaces
const MCC_WAKE_LIFE = 4;                        // days to answer it
const MCC_WAKE_ODDS = 58;                       // where a way starts, before its own points, your stats and your name
const MCC_WAKE_FADE = 6000;
const MCC_WAKE_GRADES = [100, 500, 2000];
/** What you can be known for: how much one of it counts, and for each grade the name and why. */
const MCC_WAKE_NAMES = [
    'quick' => [1, ['In and Out', 'You do not hang about. Nobody has had time to describe you.'], ['the Nine-Fifteen', 'People set their watches, and then look for them.'], ['Clockwork', 'So regular that three shops have written you into the rent.']],
    'quiet' => [12, ['the Draught', 'They feel something on the back of the neck, and then they count the spoons.'], ['the Empty Chair', 'Everybody is sure there was somebody sitting there.'], ['Nobody At All', 'Forty statements have been taken about you. They all say this.']],
    'bold' => [14, ['Front Door', 'There was a window open round the back. You did not ask.'], ['the Brass Band', 'You could be heard coming, and it made no difference.'], ['Broad Daylight', 'As in robbery. They have stopped saying the other word.']],
    'seen' => [18, ['the Face', 'It is a good one. Everybody remembers it.'], ['the Likeness', 'There is a drawing. It has been in two windows and a barber\'s.'], ['Old Reliable', 'The police artist has bought a house.']],
    'left' => [18, ['Half a Loaf', 'You take what is in your hands and go home. It is rarer than courage.'], ['the Early Coat', 'Always first to get it. Never the one who goes back for the hat.'], ['the Last Page', 'You are the only person in the trade who has read it.']],
    'caught' => [12, ['Cell Four', 'You asked for it by number once. As a joke.'], ['the Lodger', 'They keep your cup on its own hook.'], ['Regular Meals', 'There is a brass plate on the bunk. The sergeants clubbed together.']],
    'kind' => [40, ['Soft Hands', 'You gave something back once. It got about.'], ['the Returner', 'People leave the door on the latch, in case you have brought something.'], ['Saint of Small Things', 'There is a candle for you in a shop you have robbed.']],
    'hard' => [40, ['the Cold Tap', 'You can be turned on, and it does not get warmer.'], ['the Long Shadow', 'It gets there before you do, and people start paying it.'], ['Winter', 'They do not say you are coming. They say it is.']],
    'purse' => [40, ['Deep Pockets', 'There is nothing you have not paid somebody to forget.'], ['the Open Wallet', 'Half the witnesses in the city have your hat size, and new shoes.'], ['the Paymaster', 'It is said that you are cheaper than the truth, and more regular.']],
    'true' => [120, ['a Good Rope', 'Somebody old hung their whole weight on you, and it held.'], ['the Spare Key', 'People in trouble think of you before they think of the police.'], ['the Last to Leave', 'Ask anybody who has ever been carried out of somewhere.']],
    'sold' => [400, ['the Canary', 'You sang. It was one song, and everybody knows the tune.'], ['Thirty Pieces', 'They count them out loud when you come in.'], ['the Weathercock', 'You point wherever the money blows, and nobody stands under you.']],
];
/** Surnames for whoever comes out of the woodwork. */
const MCC_WAKE_FOLK = ['Abney', 'Birtle', 'Cobbold', 'Dunnock', 'Eversley', 'Fenner', 'Garrity', 'Halloran', 'Inkpen', 'Jessop', 'Kettleby', 'Lorimer', 'Mossop', 'Nethercott', 'Orrin', 'Pargeter', 'Quillfeather', 'Rudge', 'Sallis', 'Tranter', 'Underhay', 'Vickery', 'Wetherby', 'Yallop'];

/** A line of choice from a book: label | roll | what it does | words | what it does when it goes wrong | words. A roll is `sure`, or `IQ 5`, or `IQ 5 kind` when a name helps. */
function wake_way(array $bits): array
{
    $roll = explode(' ', $bits[1]);
    $fx = fn (string $s): array => array_map(fn (string $x): array => array_pad(explode(':', $x, 2), 2, ''), $s === '' ? [] : explode(' ', $s));
    return ['label' => $bits[0], 'stat' => $roll[0] === 'sure' ? '' : $roll[0], 'odds' => (int)($roll[1] ?? 0), 'suits' => $roll[2] ?? '', 'fx' => $fx($bits[2] ?? ''), 'good' => $bits[3] ?? '', 'badfx' => $fx($bits[4] ?? ''), 'bad' => $bits[5] ?? ''];
}

/** The book: [id => ['title', 'on' => [...], 'trades' => [...] or [], 'fig', 'text', 'ways']]. The last way is the one that happens by itself. */
function wake_book(): array
{
    return once('wake_book', function (): array {
        $out = [];
        $id = '';
        foreach (preg_split('/\R/', (string)require dirname(__DIR__) . '/capers/wake.php') as $line) {
            if ($line === '') {
                continue;
            }
            $bits = array_map('trim', explode('|', substr($line, 2)));
            if (str_starts_with($line, '# ')) {
                [$id, $title, $on, $trades, $fig] = $bits;
                $out[$id] = ['title' => $title, 'on' => array_filter(explode(' ', $on)), 'trades' => $trades === 'any' ? [] : explode(' ', $trades), 'fig' => $fig, 'text' => '', 'ways' => []];
            } elseif (str_starts_with($line, '> ')) {
                $out[$id]['ways'][] = wake_way($bits);
            } else {
                $out[$id]['text'] .= ($out[$id]['text'] === '' ? '' : ' ') . $line;
            }
        }
        return $out;
    });
}

/** A line of the book with its names in it, as HTML. */
function wake_say(string $text, array $w): string
{
    return e(str_replace(['{name}', '{power}'], [$w['w'] ?? 'Somebody', $w['p'] ?? 'the Ropewalk'], $text));
}

// ---- the name

/** What people call you: ['trait', 'grade' => 1 to 3, 'name', 'why'], or null for somebody nobody talks about yet. */
function wake_called(array $row): ?array
{
    $all = array_intersect_key($row['life']['name'] ?? [], MCC_WAKE_NAMES);
    arsort($all);
    $trait = (string)array_key_first($all);
    $grade = $all ? count(array_filter(MCC_WAKE_GRADES, fn (int $n): bool => $all[$trait] >= $n)) : 0;
    return $grade === 0 ? null : ['trait' => $trait, 'grade' => $grade, 'name' => MCC_WAKE_NAMES[$trait][$grade][0], 'why' => MCC_WAKE_NAMES[$trait][$grade][1]];
}

/** Count something towards it. Returns what to say if the name has just changed, as HTML. */
function wake_known(array &$row, array $traits, array &$later): string
{
    $was = wake_called($row);
    $all = $row['life']['name'] ?? [];
    foreach ($traits as $t) {
        $all[$t] = ($all[$t] ?? 0) + MCC_WAKE_NAMES[$t][0];
    }
    if (array_sum($all) > MCC_WAKE_FADE) {
        $all = array_filter(array_map(fn (int $n): int => intdiv($n, 2), $all));
    }
    $row['life']['name'] = $all;
    $is = wake_called($row);
    if ($is === null || $is['name'] === ($was['name'] ?? '') || in_array($is['name'], $row['life']['names'] ?? [], true)) {
        return '';                                  // a name they have had before comes back without a word
    }
    $row['life']['names'] = [...($row['life']['names'] ?? []), $is['name']];
    if ($is['grade'] > 1) {
        $later[] = ['wire', 'is being called ' . $is['name'] . ' now, and has earned it'];
    }
    return " <b>People have started to call you {$is['name']}.</b>";
}

// ---- after a job

/**
 * Everything a job does to a life in the trade: the old hands, the name, and what may be left behind. Called once for each crime tried, with
 * the player's row held, before caper_save(). $later collects what has to wait until that is done: wake_after(). $ev is elder_saw()'s, with 'tidy'. Returns HTML.
 */
function wake_saw(int $userid, array &$row, string $trade, array $ev, array $c, float $bar, array &$later): string
{
    $now = time();
    $ev += ['scene' => false, 'seen' => false, 'hurt' => false, 'drop' => false, 'look' => false, 'bold' => false, 'used' => [], 'tidy' => false, 'crime' => (int)$c['crimeID']];
    $ev['dark'] ??= weather_dark(weather_city_of($userid));
    $out = elder_mine($row) ? elder_saw($row, $trade, $ev, $now) : '';
    $row['life']['was'] = $trade;
    $win = $ev['end'] === 'win';
    $traits = array_keys(array_filter(['caught' => $ev['end'] === 'jail', 'seen' => $ev['seen'] && !$ev['tidy'], 'left' => $ev['end'] === 'leave', 'quick' => $win && !$ev['scene'], 'bold' => $win && $ev['bold'],
        'quiet' => $win && $ev['scene'] && !$ev['bold'] && !$ev['seen'] && !$ev['hurt'] && !$ev['drop']]));
    $out .= $traits ? wake_known($row, $traits, $later) : '';
    if (!$ev['tidy'] && $ev['end'] !== 'jail') {
        wake_leave($userid, $row, $trade, $ev, $c, $bar, $now);
    }
    return $out;
}

/** Perhaps something is left behind. */
function wake_leave(int $userid, array &$row, string $trade, array $ev, array $c, float $bar, int $now): void
{
    $due = $row['life']['due'] ?? [];
    $day = intdiv($now, 86400);
    [$last, $today, $count] = $row['life']['left'] ?? [0, 0, 0];
    $count = $today === $day ? $count : 0;
    if (count($due) >= MCC_WAKE_MOST || $count >= MCC_WAKE_DAY || $last + MCC_WAKE_GAP > $now) {
        return;
    }
    $on = $ev['seen'] ? 'seen' : ($ev['drop'] ? 'drop' : ($ev['hurt'] ? 'hurt' : ($ev['end'] === 'leave' ? 'leave' : ($ev['end'] === 'win' ? 'win' : ''))));
    if ($on === '' || random_int(1, 10000) > 100 * ($on === 'win' && !$ev['scene'] ? MCC_WAKE_PRESS * min(1, $bar) : MCC_WAKE_LEAVES[$on])) {
        return;
    }
    $met = $row['life']['met'] ?? [];
    $fits = array_keys(array_filter(wake_book(), fn (array $s): bool => in_array($on, $s['on'], true) && (!$s['trades'] || in_array($trade, $s['trades'], true))));
    $fresh = array_values(array_diff($fits, $met)) ?: array_values($fits);
    if ($fresh) {
        wake_add($userid, $row, $fresh[random_int(0, count($fresh) - 1)], ['c' => (int)$c['crimeID'], 't' => $trade, 'made' => $now], $now + random_int(...MCC_WAKE_AFTER), $on);
        $row['life']['left'] = [$now, $day, $count + 1];
    }
}

/** Put a scene in somebody's way at a moment to come, and have it rung through if there is anybody to ring. */
function wake_add(int $userid, array &$row, string $scene, array $of, int $at, string $on = ''): void
{
    $id = $row['life']['n'] = ($row['life']['n'] ?? 0) + 1;
    $powers = array_map(lcfirst(...), array_column(MCC_POWERS, 'name'));
    $row['life']['due'][] = ['id' => $id, 'sc' => $scene, 'at' => $at, 'by' => $at + 86400 * MCC_WAKE_LIFE] + $of + ['w' => MCC_WAKE_FOLK[random_int(0, count(MCC_WAKE_FOLK) - 1)], 'p' => $powers[random_int(0, count($powers) - 1)]];
    $row['life']['met'] = array_slice([...($row['life']['met'] ?? []), $scene], -16);
    $mine = elder_mine($row);
    $who = isset($mine[$of['t']]) ? $of['t'] : (string)array_key_first($mine);
    $ring = ['seen' => 'Somebody is going about with a description, and it fits you like a glove. You had better look into it.', 'drop' => 'You left something behind on that last job of yours. It has been found.', 'hurt' => 'There is blood on somebody\'s step, and they are wondering whose. I am not.'][$on]
        ?? 'That job of yours is not quite over. Somebody has turned up. Go and see to it, before it sees to you.';
    if ($who !== '') {
        phone_say($userid, "e_{$who}", $ring, $at);
    } elseif (phone_knows($userid, 'dot')) {
        phone_say($userid, 'dot', 'I am not one to listen in, dear. ' . $ring, $at);
    }
}

/** What has surfaced and not been answered, the oldest first. */
function wake_due(array $row, int $now): array
{
    return array_values(array_filter($row['life']['due'] ?? [], fn (array $w): bool => $w['at'] <= $now && isset(wake_book()[$w['sc']])));
}

/** Points on the chance of one crime, from what happened there: [points, what it is, until], or null. */
function wake_mark(array $row, int $crime): ?array
{
    $m = $row['life']['marks'][$crime] ?? null;
    return $m !== null && $m[2] > time() ? $m : null;
}

// ---- choices, here and in the rooms of the old hands

/** The chance of a way, and why: ['chance', 'stat', 'name' => points for what you are called]. */
function wake_odds(array $way, array $who, array $row): array
{
    if ($way['stat'] === '') {
        return ['chance' => 100, 'stat' => 0, 'name' => 0];
    }
    $stat = (int)round(caper_skill($way['stat'], $who) * 1.2);
    $is = $way['suits'] !== '' ? wake_called($row) : null;
    $name = $is !== null && $is['trait'] === $way['suits'] ? 4 * $is['grade'] : 0;
    return ['chance' => max(10, min(95, MCC_WAKE_ODDS + $way['odds'] + $stat + $name)), 'stat' => $stat, 'name' => $name];
}

/** The price of a way before anything else, in percent of a day's work: what `pay:` says. */
function wake_price(array $way, int $level): int
{
    $pay = (float)(array_column($way['fx'], 1, 0)['pay'] ?? 0);
    return $pay > 0 ? days_share($pay, $level) : 0;
}

/** Take a way: pay for it, throw for it, and let it happen. ['why'], or ['ok', 'text', 'gains', 'said' => HTML about a name]. */
function wake_try(int $userid, array $me, array &$row, string $trade, array $way, array &$later, int $crime = 0, array $of = []): array
{
    $price = wake_price($way, (int)$me['level']);
    if ($price > 0 && !wallet_take($userid, 'money', $price)) {
        return ['why' => 'That takes ' . money_formatter($price) . ' on you.'];
    }
    $ok = random_int(1, 100) <= wake_odds($way, $me, $row)['chance'];
    $done = wake_apply($userid, $me, $row, $trade, $ok ? $way['fx'] : $way['badfx'], $later, $crime, $of);
    if ($price > 0) {
        $done['gains']['money'] = ($done['gains']['money'] ?? 0) - $price;
    }
    return ['ok' => $ok, 'text' => $ok ? $way['good'] : $way['bad']] + $done;
}

/**
 * Let it happen. $fx is a list of [what, how much]:
 *   cash:2  percent of a day's work, to you       heat:6 or heat:-8          deed:leaned  a line of MCC_DEEDS (Living.php)
 *   reg:3   regard with the old hand              name:kind                  mark:-4/5/a_dog  points on the chance of that crime, days, what it is
 *   next:id/30  another scene, that many hours on hp:10  percent of health  cold, gone  between you and the old hand      pay:  see wake_price()
 */
function wake_apply(int $userid, array $me, array &$row, string $trade, array $fx, array &$later, int $crime = 0, array $of = []): array
{
    global $db;
    $gains = [];
    $said = '';
    foreach ($fx as [$what, $n]) {
        switch ($what) {
            case 'cash':
                $sum = days_share((float)$n, (int)$me['level']);
                wallet_give($userid, 'money', $sum);
                $gains['money'] = ($gains['money'] ?? 0) + $sum;
                break;
            case 'hp':
                $lose = min((int)$me['hp'] - 1, max(1, (int)round((int)$me['maxhp'] * (int)$n / 100)));
                if ($lose > 0) {
                    $db->exec('UPDATE `users` SET `hp` = `hp` - ? WHERE `userid` = ?', [$lose, $userid]);
                    $gains['hp'] = -$lose;
                }
                break;
            case 'reg':
                if (isset(elder_mine($row)[$trade])) {
                    $row['life']['m'][$trade]['r'] = max(0, min(100, $row['life']['m'][$trade]['r'] + (int)$n));
                }
                break;
            case 'cold':
                if (isset(elder_mine($row)[$trade])) {
                    $row['life']['m'][$trade] = elder_cold($row['life']['m'][$trade]);
                }
                break;
            case 'gone':
                $row['life']['m'][$trade] = ['s' => 'gone', 'r' => 0, 'at' => time(), 'k' => (int)($row['life']['m'][$trade]['k'] ?? 0), 'b' => $row['life']['m'][$trade]['b'] ?? []];
                break;
            case 'name':
                $said .= wake_known($row, [$n], $later);
                break;
            case 'mark':
                [$points, $days, $label] = explode('/', $n);
                if ($crime > 0) {
                    $marks = array_filter($row['life']['marks'] ?? [], fn (array $m): bool => $m[2] > time());
                    unset($marks[$crime]);
                    $row['life']['marks'] = array_slice($marks, -4, null, true) + [$crime => [(int)$points, str_replace('_', ' ', $label), time() + 86400 * (int)$days]];
                }
                break;
            case 'next':
                [$scene, $hours] = explode('/', $n);
                wake_add($userid, $row, $scene, $of + ['c' => $crime, 't' => $trade, 'made' => time()], time() + 3600 * (int)$hours);
                break;
            case 'heat':
            case 'deed':
                $later[] = [$what, $n];
                break;
        }
    }
    return ['gains' => $gains, 'said' => $said];
}

/** What had to wait until the player's row was let go. $quiet: nothing here was a thing they did just now, so it starts no chase. */
function wake_after(int $userid, array $later, bool $quiet = false): void
{
    foreach ($later as [$what, $n]) {
        if ($what === 'heat') {
            if ((int)$n < 0) {
                heat_cool($userid, -(int)$n);
            } elseif ($quiet) {
                heat_change($userid, fn (array $r): array => ['points' => $r['points'] + (int)$n]);
            } else {
                heat_add($userid, (int)$n, 'were remembered for something');
            }
        } elseif ($what === 'deed') {
            living_deed($userid, $n);
        } elseif ($what === 'wire') {
            wire_post('crime', $userid, $n);
        }
    }
}

/** Answer what has turned up. ['why'], or ['ok', 'title', 'text', 'gains', 'said']. */
function wake_answer(int $userid, int $id, int $key): array
{
    global $db;
    $later = [];
    $out = $db->transaction(function () use ($db, $userid, $id, $key, &$later): array {
        $later = [];
        $me = caper_player($userid, true);
        $row = caper_row($userid, true);
        if ($me === null || $me['jail'] > 0 || $me['hospital'] > 0) {
            return ['why' => 'It will keep until you get out.'];
        }
        $w = array_column(wake_due($row, time()), null, 'id')[$id] ?? null;
        $way = $w === null ? null : wake_book()[$w['sc']]['ways'][$key] ?? null;
        if ($way === null) {
            return ['why' => 'That has been dealt with.'];
        }
        $row['life']['due'] = array_values(array_filter($row['life']['due'], fn (array $x): bool => $x['id'] !== $id));
        $out = wake_try($userid, $me, $row, (string)$w['t'], $way, $later, (int)$w['c'], array_intersect_key($w, ['c' => 1, 't' => 1, 'made' => 1, 'w' => 1, 'p' => 1]));
        if (isset($out['why'])) {
            return $out;                            // nothing was paid and nothing is saved
        }
        $row['life']['log'] = array_slice([...($row['life']['log'] ?? []), [time(), "w:{$w['sc']}", $key, $out['ok'] ? 1 : 0, $w['w'], $w['p']]], -12);
        caper_save($userid, $row);
        $out['text'] = wake_say($out['text'], $w);
        return $out + ['title' => wake_book()[$w['sc']]['title']];
    });
    if (!isset($out['why'])) {
        wake_after($userid, $later);
    }
    return $out;
}

/** What nobody answered in time happens by itself, the way its last button said. Returns how many, and asks nothing when there are none. */
function wake_settle(int $userid, array $row): int
{
    global $db;
    $now = time();
    $late = fn (array $w): bool => $w['by'] <= $now || !isset(wake_book()[$w['sc']]);
    if (!array_filter($row['life']['due'] ?? [], $late)) {
        return 0;
    }
    $later = [];
    $n = $db->transaction(function () use ($userid, $late, $now, &$later): int {
        $later = [];
        $me = caper_player($userid, true);
        $row = caper_row($userid, true);
        $old = array_filter($row['life']['due'] ?? [], $late);
        $row['life']['due'] = array_values(array_filter($row['life']['due'] ?? [], fn (array $w): bool => !$late($w)));
        foreach ($me === null ? [] : $old as $w) {
            $s = wake_book()[$w['sc']] ?? null;
            if ($s !== null) {
                wake_apply($userid, $me, $row, (string)$w['t'], end($s['ways'])['fx'], $later, (int)$w['c']);
                $row['life']['log'] = array_slice([...($row['life']['log'] ?? []), [$now, "w:{$w['sc']}", count($s['ways']) - 1, 1, $w['w'], $w['p']]], -12);
            }
        }
        caper_save($userid, $row);
        return count($old);
    });
    wake_after($userid, $later, true);
    return $n;
}
