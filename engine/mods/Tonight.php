<?php
declare(strict_types=1);

/**
 * LMCodes: what there is to go and do while a happening (Happenings.php) is over the city, and how it turns half way.
 *
 * A happening lasts three hours and its bonus stays exactly what the timetable promised. On top of that there is a place to go to
 * (wire.php?go=1) and three things to do there, one to a player. Half way through, the thing most people did tips it, and it goes one of
 * three ways that nobody knew beforehand. After that there are two more things to do, again one to a player. When it is over the Wire
 * says how the city did and who had the best of it.
 *
 * WITH FEW PLAYERS one of them can tip it alone; with none the date decides, so there is always a turn. While a crisis or a Big Blackout
 * night is on it does not turn, because those have turns of their own, and the first three things stay open until the end.
 *
 * WHAT IT PAYS. Each of the two things costs MCC_TONIGHT_ENERGY percent of a full bar and pays about MCC_TONIGHT_PAY percent of a day's work,
 * a little more on the average for the bolder ones. All four of a day come to about 3% of it, which is less than the bonus is worth to
 * somebody who uses it: tools/dev/tonight_sim.php prints both.
 *
 * HOW IT IS KEPT. city_tick() calls tonight_tick() when something is due, and the setting engine_tonight holds "mark:turn:by:opened" of the one
 * that is on, so a page that only wants to know which way it went asks no question of the database. The turn is -1 before it has turned,
 * and MCC_TONIGHT_STILL when it will not. The words are in engine/happenings/book.php.
 */
const MCC_TONIGHT_ENERGY = 5;              // percent of a full bar that going out costs, each time
const MCC_TONIGHT_PAY = 1.1;               // percent of a day's work (days_work()), before the kind is counted
const MCC_TONIGHT_KINDS = ['safe' => [100, 0.7, 'Comes off every time'], 'even' => [70, 1.1, 'Comes off 7 times in 10'], 'bold' => [45, 1.9, 'Comes off 9 times in 20']];      // chance in 100, how much of the pay, and the words
const MCC_TONIGHT_FIRST = 1800;            // the least time there is for the first things, when nobody opened the game at the start of it
const MCC_TONIGHT_LAST = 1200;             // the least there must be left for the second ones, or it does not turn
const MCC_TONIGHT_STILL = 9;               // "it does not turn"
const MCC_TONIGHT_KEEP = 30 * 86400;

/** The book: [happening => ['place', 'opens' => [...], 'ways' => [way, ...], 'turns' => [['name', 'text', 'ways'], ...], 'end']]. A way is ['do', 'hint', 'kind', 'won' => [...], 'lost' => [...]]. */
function tonight_book(): array
{
    static $book = null;
    if ($book !== null) {
        return $book;
    }
    $book = [];
    foreach (explode("\n", require dirname(__DIR__) . '/happenings/book.php') as $line) {
        $f = array_map('trim', explode(' | ', substr($line, 2)));
        switch ($line[0] ?? '') {
            case '=':
                $key = $f[0];
                $book[$key] = ['place' => $f[1], 'opens' => [], 'ways' => [], 'turns' => [], 'end' => ''];
                break;
            case 'o':
                $book[$key]['opens'][] = $f[0];
                break;
            case '1':
                $book[$key]['ways'][] = ['do' => $f[0], 'hint' => $f[1], 'kind' => $f[2], 'won' => [], 'lost' => []];
                $at = &$book[$key]['ways'][count($book[$key]['ways']) - 1];
                break;
            case 'a':
            case 'b':
            case 'c':
                $book[$key]['turns'][] = ['name' => $f[0], 'text' => $f[1], 'ways' => []];
                break;
            case '>':
                $t = count($book[$key]['turns']) - 1;
                $book[$key]['turns'][$t]['ways'][] = ['do' => $f[0], 'hint' => $f[1], 'kind' => $f[2], 'won' => [], 'lost' => []];
                $at = &$book[$key]['turns'][$t]['ways'][count($book[$key]['turns'][$t]['ways']) - 1];
                break;
            case '+':
                $at['won'][] = $f[0];
                break;
            case '-':
                $at['lost'][] = $f[0];
                break;
            case '.':
                $book[$key]['end'] = $f[0];
        }
    }
    return $book;
}

/** What marks one run of a happening off from every other: its name and the moment it ends. */
function tonight_mark(array $on): string
{
    return $on['key'] . $on['to'];
}

/** The setting, taken apart: ['mark', 'turn', 'by', 'opened'], or null. */
function tonight_read(string $setting): ?array
{
    $v = explode(':', $setting);
    return count($v) !== 4 ? null : ['mark' => $v[0], 'turn' => (int)$v[1], 'by' => (int)$v[2], 'opened' => (int)$v[3]];
}

/** Which way the one that is on has gone: 0, 1 or 2, -1 for not yet, MCC_TONIGHT_STILL when it will not. No query. */
function tonight_turn(array $on): int
{
    global $set;
    $s = tonight_read((string)($set['engine_tonight'] ?? ''));
    return $s !== null && $s['mark'] === tonight_mark($on) ? $s['turn'] : -1;
}

/** When it turns, for one that somebody first saw at $opened; 0 when that leaves too little of it. */
function tonight_turns_at(array $on, int $opened): int
{
    $at = max(intdiv($on['from'] + $on['to'], 2), $opened + MCC_TONIGHT_FIRST);
    return $at > $on['to'] - MCC_TONIGHT_LAST ? 0 : $at;
}

/** Whether something bigger has the city, with turns of its own. No query. */
function tonight_busy(): bool
{
    return crisis_on() !== null || (blackout_next()['state'] ?? '') === 'on';
}

/** Which way it goes: the way most people went, the later one of two that are level, and the date's own choice when nobody did anything. [turn, who tipped it]. */
function tonight_decide(string $mark): array
{
    global $db;
    $best = $db->row('SELECT `way`, COUNT(*) AS `n`, MAX(`at`) AS `last` FROM `v4_tonight` WHERE `mark` = ? AND `part` = 0 GROUP BY `way` ORDER BY `n` DESC, `last` DESC, `way` LIMIT 1', [$mark]);
    if ($best === null) {
        return [crc32($mark) % 3, 0];
    }
    return [(int)$best['way'], (int)$db->value('SELECT `userid` FROM `v4_tonight` WHERE `mark` = ? AND `part` = 0 AND `way` = ? ORDER BY `ok` DESC, `at` DESC, `userid` LIMIT 1', [$mark, $best['way']])];
}

/** One of the things somebody did, in the words of the book: what follows "You" or their name. */
function tonight_line(string $key, array $act): string
{
    $b = tonight_book()[$key];
    $way = (int)$act['part'] === 0 ? $b['ways'][(int)$act['way']] ?? null : $b['turns'][(int)$act['turn']]['ways'][(int)$act['way']] ?? null;
    return $way === null ? 'was there' : $way[(int)$act['ok'] ? 'won' : 'lost'][(int)$act['line']] ?? 'was there';
}

/** The same words after "You": what the books write as "was", "has" and "is" of the person themselves, which only ever stands first or after "and" or "but". */
function told_to_you(string $line): string
{
    return (string)preg_replace_callback('/(^|\band |, but )(was|has|is)\b/', fn (array $m): string => $m[1] . ['was' => 'were', 'has' => 'have', 'is' => 'are'][$m[2]], $line);
}

/**
 * Whatever is due: begin, turn, close. Called by city_tick(), and safe to call as often as you like: each step is taken by whoever moves the
 * setting on from what it was. Returns when it next has something to do, or 0.
 */
function tonight_tick(?int $now = null): int
{
    global $db, $set;
    $now ??= time();
    $was = $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_tonight'");
    if ($was === null) {
        return 0;
    }
    $was = (string)$was;
    $move = function (string $to) use ($db, &$was): bool {
        global $set;
        $ok = $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_tonight' AND `conf_value` = ?", [$to, $was]) === 1;
        $was = $ok ? $to : (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_tonight'");
        $set['engine_tonight'] = $was;
        return $ok;
    };
    $on = happening_now($now);
    $s = tonight_read($was);
    if ($s !== null && ($on === null || $s['mark'] !== tonight_mark($on))) {
        if ($move('') && ($set['engine_happening'] ?? '') !== 'off') {               // switched off altogether, it says nothing
            tonight_close($s['mark']);
        }
        $s = tonight_read($was);
    }
    if ($on === null) {
        return 0;
    }
    $mark = tonight_mark($on);
    if ($s === null) {
        $move("{$mark}:-1:0:{$now}");
        $s = tonight_read($was);
    }
    if ($s === null || $s['mark'] !== $mark || $s['turn'] !== -1) {
        return $on['to'];
    }
    $at = tonight_turns_at($on, $s['opened']);
    if ($at === 0) {
        $move("{$mark}:" . MCC_TONIGHT_STILL . ":0:{$s['opened']}");
        return $on['to'];
    }
    if ($now < $at) {
        return $at;
    }
    [$turn, $by] = tonight_busy() ? [MCC_TONIGHT_STILL, 0] : tonight_decide($mark);
    if ($move("{$mark}:{$turn}:{$by}:{$s['opened']}") && $turn !== MCC_TONIGHT_STILL) {
        $t = tonight_book()[$on['key']]['turns'][$turn];
        $first = strstr($t['text'] . ' ', '. ', true) ?: $t['text'];                      // a line on the Wire holds 200 characters: the first sentence
        wire_post('event', $by, ($by > 0 ? 'tipped it. ' : "{$on['name']}. ") . "{$t['name']}: " . lcfirst(rtrim($first, '.')) . '.');
    }
    return $on['to'];
}

/** It is over: how the city did, and who had the best of it. */
function tonight_close(string $mark): void
{
    global $db;
    $key = rtrim($mark, '0123456789');
    if (!isset(MCC_HAPPENINGS[$key], tonight_book()[$key])) {
        return;
    }
    $name = MCC_HAPPENINGS[$key]['name'];
    $n = $db->row('SELECT COUNT(DISTINCT `userid`) AS `people`, COUNT(*) AS `acts`, COALESCE(SUM(`ok`), 0) AS `ok` FROM `v4_tonight` WHERE `mark` = ?', [$mark]);
    if ((int)$n['acts'] === 0) {
        wire_post('event', 0, "{$name} is over. " . tonight_book()[$key]['end']);
        return;
    }
    $people = (int)$n['people'];
    wire_post('event', 0, "{$name} is over. " . number_format($people) . ($people === 1 ? ' person' : ' people') . ' went out in it and did ' . number_format((int)$n['acts']) . ((int)$n['acts'] === 1 ? ' thing' : ' things') . ", of which {$n['ok']} came off.");
    $best = $db->row('SELECT * FROM `v4_tonight` WHERE `mark` = ? AND `ok` = 1 ORDER BY `money` / GREATEST(1, (SELECT `level` FROM `users` WHERE `users`.`userid` = `v4_tonight`.`userid`)) DESC, `part` DESC, `at` LIMIT 1', [$mark]);
    if ($best !== null) {
        wire_post('event', (int)$best['userid'], 'had the best of it: ' . tonight_line($key, $best) . '.');
    }
    $db->exec('DELETE FROM `v4_tonight` WHERE `at` < ? LIMIT 2000', [time() - MCC_TONIGHT_KEEP]);
}

/** What one of the things pays when it comes off. */
function tonight_pay(string $kind, int $level): int
{
    return days_share(MCC_TONIGHT_PAY * MCC_TONIGHT_KINDS[$kind][1], $level);
}

/** What the player has done in this one: [part => row]. */
function tonight_mine(int $userid, string $mark): array
{
    global $db;
    return array_column($db->all('SELECT * FROM `v4_tonight` WHERE `mark` = ? AND `userid` = ?', [$mark, $userid]), null, 'part');
}

/** Go and do one of the things. Returns the outcome to show. Once for each part, however many ask at once. */
function tonight_act(int $userid, string $mark, int $part, int $way, ?int $now = null): string
{
    global $db;
    $on = happening_now($now);
    if ($on === null || $mark !== tonight_mark($on)) {
        return play_outcome('info', 'It is over', 'Everybody has gone home. There are two of these a day.');
    }
    $s = tonight_read((string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_tonight'", [], ''));
    $turn = $s !== null && $s['mark'] === $mark ? $s['turn'] : -1;
    $turned = $turn >= 0 && $turn !== MCC_TONIGHT_STILL;
    if ($part !== ($turned ? 1 : 0)) {
        return play_outcome('info', 'It has turned', 'While you were making up your mind, it became something else. Have another look.');
    }
    $b = tonight_book()[$on['key']];
    $do = ($turned ? $b['turns'][$turn]['ways'] : $b['ways'])[$way] ?? null;
    if ($do === null) {
        return play_outcome('info', 'Nothing done', 'That is not one of the things there are to do here.');
    }
    if (($GLOBALS['MCC_TRIP'] ?? null) !== null || ($GLOBALS['MCC_ISLE'] ?? null) !== null) {
        return play_outcome('info', 'You are not in town', 'You can read about it from here. To be in it you have to come back.');
    }
    return $db->transaction(function () use ($db, $userid, $mark, $part, $way, $do, $turned, $turn, $now): string {
        $u = $db->row('SELECT `level`, `jail`, `hospital`, `maxenergy` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);       // two of your own requests: one at a time from here
        if ($u === null || (int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            return play_outcome('info', (int)($u['jail'] ?? 0) > 0 ? 'Not from in here' : 'Not in that state', 'You can hear it through the window. That is all.');
        }
        if ($db->value('SELECT 1 FROM `v4_tonight` WHERE `mark` = ? AND `userid` = ? AND `part` = ?', [$mark, $userid, $part]) !== null) {
            return play_outcome('info', 'You have had your turn', 'One thing to a person. They have started to recognise you.');
        }
        $cost = max(1, (int)ceil((int)$u['maxenergy'] * MCC_TONIGHT_ENERGY / 100));
        if (!bar_spend($userid, 'energy', $cost)) {
            return play_outcome('info', 'Too tired', "It takes {$cost} energy, and you do not have it. There is time yet.");
        }
        [$chance, , ] = MCC_TONIGHT_KINDS[$do['kind']];
        $ok = $do['lost'] === [] || random_int(1, 100) <= $chance;
        $lines = $do[$ok ? 'won' : 'lost'];
        $line = random_int(0, count($lines) - 1);
        $money = $ok ? tonight_pay($do['kind'], (int)$u['level']) : 0;
        $db->insert('v4_tonight', ['mark' => $mark, 'userid' => $userid, 'part' => $part, 'way' => $way, 'ok' => (int)$ok, 'line' => $line, 'turn' => $turned ? $turn : 0, 'money' => $money, 'at' => $now ?? time()]);
        if ($money > 0) {
            ledger_as('Out in the city', fn () => wallet_give($userid, 'money', $money));
        }
        return play_outcome($ok ? 'win' : 'lose', $do['do'], 'You ' . e(told_to_you($lines[$line])) . '.' . ($turned ? '' : ' It also counts towards what happens next.'), ['money' => $money, 'energy' => -$cost]);
    });
}

// ---------------------------------------------------------------- what is shown

/** The line and the button under a happening, on the Wire and at home. One query. */
function tonight_strip(array $on): string
{
    global $userid;
    if (!isset(tonight_book()[$on['key']])) {
        return '';
    }
    $b = tonight_book()[$on['key']];
    $turn = tonight_turn($on);
    $turned = isset($b['turns'][$turn]);
    $mine = tonight_mine((int)($userid ?? 0), tonight_mark($on));
    $open = !isset($mine[$turned ? 1 : 0]);
    return '<p>' . ($turned ? '<b>' . e($b['turns'][$turn]['name']) . '.</b> ' . e(strstr($b['turns'][$turn]['text'] . ' ', '. ', true)) . '.' : e($b['place']) . '. ' . ($open ? 'There is something to do there, once.' : ($turn === MCC_TONIGHT_STILL ? 'You have done your part.' : 'You have done your part, for now.')))
        . "</p><p><a class='btn" . ($open ? '' : ' ghost') . "' href='wire.php?go=1'>" . ($open ? ($turned ? 'See what is left to do' : 'Go and look') : 'How it is going') . '</a></p>';
}

/** The place itself, drawn: 900 by 220, flat, in the colours of the happening. */
function tonight_picture(string $key): string
{
    $lamp = fn (int $x, int $y, string $c = '#E3B53A'): string => "<path d='M{$x} {$y}v" . (200 - $y) . "' stroke='#08090B' stroke-width='5'/><path d='M" . ($x - 60) . " 200L" . ($x - 7) . " {$y}h14L" . ($x + 60) . " 200z' fill='{$c}' opacity='.16'/><circle cx='{$x}' cy='{$y}' r='8' fill='{$c}'/>";
    $man = fn (int $x, int $y, string $c = '#08090B', float $k = 1): string => "<g transform='translate({$x} {$y}) scale({$k})' fill='{$c}'><path d='M-15 -66h30l-6 -12h-18z'/><circle cx='0' cy='-60' r='10'/><path d='M-14 0l3 -46q11 -8 22 0l3 46z'/></g>";
    $van = fn (int $x, int $y, string $c): string => "<path d='M{$x} {$y}v-44h70v14h24l16 18v12z' fill='{$c}'/><path d='M" . ($x + 76) . ' ' . ($y - 26) . "h15l9 11h-24z' fill='#9FC3D6'/><circle cx='" . ($x + 22) . "' cy='{$y}' r='10' fill='#08090B'/><circle cx='" . ($x + 88) . "' cy='{$y}' r='10' fill='#08090B'/>";
    [$sky, $d] = match ($key) {
        'blackout' => ['#0B0D12', "<path d='M0 200V84h90v-30h110v40h80V40h150v52h70V66h130v34h90V46h100v154z' fill='#14171E'/><path d='M560 96h200v24H560z' fill='#22262F'/><path d='M600 101v14h10M630 101l6 7 6-7M636 108v7M662 115v-14h8v7h-8l8 7M690 101v14M722 101h-10v14h10' stroke='#59606F' stroke-width='3'/>"
            . implode('', array_map(fn (int $i): string => $man(470 + $i * 44, 200 + ($i % 3) * 3, '#050608', .8), range(0, 8))) . "<circle cx='309' cy='180' r='62' fill='#E3B53A' opacity='.1'/><circle cx='309' cy='180' r='32' fill='#E3B53A' opacity='.16'/><path d='M306 186h6v14h-6z' fill='#F1EDE2'/><path d='M309 168q8 10 0 18q-8 -8 0 -18z' fill='#E3B53A'/>" . $man(332, 200)],
        'docks' => ['#16303A', "<path d='M0 168h900v52H0z' fill='#0E1F26'/><path d='M40 168l-22 -44h230l-26 44zM300 168l-20 -52h190l-24 52zM520 168l-20 -40h200l-22 40z' fill='#7A2E22'/><path d='M70 124V84h70v40M340 116V70h60v46M560 128V94h70v34' fill='#D8C9A3'/><path d='M92 84V50h22v34M360 70V36h20v34M584 94V62h20v32' fill='#17171A'/><path d='M780 200V34M780 40H610M780 34l-90 6M640 40v60' stroke='#E3B53A' stroke-width='6'/><path d='M624 100h32v24h-32z' fill='#8A6A45'/><path d='M700 200h200v20H700z' fill='#2A2017'/>"
            . $man(820, 200) . $man(852, 202, '#08090B', .9) . $man(880, 201)],
        'fightnight' => ['#20140F', "<path d='M450 0l-170 200h340z' fill='#F4E7BE' opacity='.14'/><path d='M430 0h40v14h-40z' fill='#8A6A45'/><path d='M230 200l50 -34h340l50 34z' fill='#C9BE9F'/><path d='M280 166V96M620 166V96M280 110h340M280 132h340' stroke='#C5402F' stroke-width='4'/>"
            . "<path d='M396 176l6 -44q14 -12 26 0l2 44zM400 128a12 12 0 1 1 24 0 12 12 0 0 1 -24 0M428 138l34 -10 4 9 -32 14z' fill='#0B0B0D'/><path d='M510 176l-6 -40q-12 -12 -26 0l-2 40zM480 130a12 12 0 1 1 24 0 12 12 0 0 1 -24 0' fill='#5B2A1E'/><circle cx='466' cy='131' r='9' fill='#C5402F'/>"
            . implode('', array_map(fn (int $i): string => $man(($i < 5 ? 20 : 480) + $i * 46, 224, '#0B0807', .9), range(0, 8)))],
        'sweep' => ['#141B2B', "<path d='M0 200V70h120v-24h90v36h100V54h140v28h110V40h130v44h90V60h120v140z' fill='#0D1220'/><path d='M270 184L430 150v62zM630 184L470 150v62z' fill='#F4E7BE' opacity='.22'/>" . $van(160, 196, '#26324D') . "<g transform='translate(900 0) scale(-1 1)'>" . $van(160, 196, '#26324D') . "</g><path d='M190 152h12v-9h-12zM698 152h12v-9h-12z' fill='#EF6A62'/><path d='M290 176h320' stroke='#E3B53A' stroke-width='9' stroke-dasharray='22 14'/><path d='M300 176v28M600 176v28' stroke='#6E8796' stroke-width='5'/>" . $man(400, 204) . $man(450, 206) . $man(505, 204)],
        'convoy' => ['#2A2335', "<circle cx='700' cy='54' r='26' fill='#EFE6CF'/><path d='M0 156h900v14H0z' fill='#0D0B12'/><path d='M0 170q75 60 150 0q75 60 150 0q75 60 150 0q75 60 150 0q75 60 150 0q75 60 150 0v-4H0z' fill='#0D0B12'/><path d='M0 206h900v14H0z' fill='#1A2C3A'/>"
            . implode('', array_map(fn (int $i): string => $van(40 + $i * 168, 148 + ($i === 3 ? 4 : 0), $i === 3 ? '#B98A22' : '#D8C9A3'), range(0, 4)))],
        'fog' => ['#4A5560', "<path d='M0 60q150 -30 300 0t300 0 300 0v40H0z' fill='#5B6873'/>" . $lamp(210, 70, '#F4E7BE') . $lamp(560, 82, '#F4E7BE') . "<path d='M640 200l-16 -26h170l-20 26z' fill='#1B2229'/><path d='M708 174V120' stroke='#1B2229' stroke-width='5'/>" . $man(300, 202, '#2B343C') . $man(352, 202, '#323C45') . $man(430, 202, '#3A454E') . "<path d='M0 128q150 -30 300 0t300 0 300 0v34q-150 30 -300 0t-300 0 -300 0z' fill='#77848E' opacity='.7'/><path d='M0 196q150 -20 300 0t300 0 300 0v30H0z' fill='#8995A0' opacity='.8'/>"],
        'gala' => ['#1E1626', "<path d='M200 60L450 6l250 54z' fill='#CDBF9C'/><path d='M200 60h500v12H200z' fill='#A89A78'/><path d='M226 72h28v88h-28zM316 72h28v88h-28zM556 72h28v88h-28zM646 72h28v88h-28z' fill='#CDBF9C'/><path d='M390 84h120v76H390z' fill='#E3B53A'/><path d='M450 84v76' stroke='#8A6A45' stroke-width='4'/><path d='M180 160h540v14H180zM150 174h600v14H150zM120 188h660v16H120z' fill='#8F8468'/><path d='M412 160h76l34 60H378z' fill='#8E2F2A'/>"
            . $man(425, 196, '#0B0B0D') . $man(478, 202, '#5B3A28') . $man(560, 206, '#0B0B0D') . $man(330, 206, '#6B5A48') . "<path d='M60 200v-26h70l14 14h20v12z' fill='#0B0B0D'/><circle cx='84' cy='202' r='9' fill='#33383D'/><circle cx='144' cy='202' r='9' fill='#33383D'/>"],
        'surgeon' => ['#14262A', "<path d='M120 30h660v170H120z' fill='#1F3A3F'/>" . implode('', array_map(fn (int $i): string => "<path d='M" . (160 + $i * 92) . " 56h48v38h-48z' fill='" . ($i === 4 ? '#F4E7BE' : '#12262A') . "'/>", range(0, 6))) . "<path d='M390 112h120v88H390z' fill='#F4E7BE'/><path d='M450 112v88' stroke='#1F3A3F' stroke-width='5'/><path d='M436 -2h28v12h12v26h-12v12h-28V36h-12V10h12z' transform='translate(270 60)' fill='#C5402F'/><path d='M378 112h144v-9H378z' fill='#C5402F'/>"
            . implode('', array_map(fn (int $i): string => $man(550 + $i * 34, 206 + $i % 2 * 3, '#08090B', .85), range(0, 8))) . $man(432, 202, '#E9EEF0')],
        'badblood' => ['#24130F', "<path d='M60 24h780v84H60z' fill='#33201A'/><path d='M60 60h780M60 100h780' stroke='#5B3A28' stroke-width='6'/>" . implode('', array_map(fn (int $i): string => "<path d='M" . (84 + $i * 34) . ' ' . ($i % 2 ? 98 : 58) . "v-22l3 -6v-7h6v7l3 6v22z' fill='" . ['#2F6B4F', '#B98A22', '#8E2F2A', '#4C8FB3'][$i % 4] . "'/>", array_diff(range(0, 21), [10, 11, 12]))) . "<path d='M0 200h900v20H0z' fill='#150B08'/><path d='M450 112v108' stroke='#F1EDE2' stroke-width='5' stroke-dasharray='10 5'/>"
            . $man(250, 208, '#0B0807', 1.2) . $man(310, 210, '#0B0807', 1.1) . $man(190, 210) . $man(590, 208, '#5B2A1E', 1.2) . $man(650, 210, '#5B2A1E', 1.1) . $man(710, 210, '#5B2A1E') . "<path d='M424 206v-40h52v40M424 184h52' stroke='#8A6A45' stroke-width='5'/>" . $man(450, 192, '#D8C9A3', .8)],
        'oldhands' => ['#2B2530', "<path d='M0 20h900v180H0z' fill='#3A2A26'/>" . implode('', array_map(fn (int $i): string => "<path d='M" . (56 + $i * 124) . " 60h46v96h-46z' fill='#1C1413'/><path d='M" . (118 + $i * 124) . " 66h34v42h-34z' fill='" . ($i % 3 === 1 ? '#E3B53A' : '#241A18') . "'/><path d='M" . (46 + $i * 124) . " 156h66v14h-66zM" . (38 + $i * 124) . " 170h82v14H" . (38 + $i * 124) . "zM" . (30 + $i * 124) . " 184h98v18h-98z' fill='#8F8468'/>" . "<path d='M" . (64 + $i * 124) . " 172v-34q14 -12 28 0v34z' fill='#0B0B0D'/><circle cx='" . (78 + $i * 124) . "' cy='124' r='11' fill='#C9A98A'/><path d='M" . (64 + $i * 124) . " 120q14 -16 28 0z' fill='#0B0B0D'/><path d='M" . (90 + $i * 124) . " 128h12v-6' stroke='#8A6A45' stroke-width='3'/><path d='M" . (102 + $i * 124) . " 114q8 -8 0 -16t2 -16' stroke='#B7AF9E' stroke-width='2' opacity='.6'/>", range(0, 6)))],
        default => ['#17171A', ''],
    };
    return "<svg class='tn-art' viewBox='0 0 900 220' preserveAspectRatio='xMidYMax slice' fill='none' aria-hidden='true' style='background:{$sky}'>{$d}</svg>";
}

/** wire.php?go=1: the place, what there is to do, and what other people have been doing. */
function tonight_page(array $ir, string $said = '', ?int $now = null): string
{
    global $db, $set;
    $now ??= time();
    $on = happening_now($now);
    $back = "<p class='wire-back'><a href='wire.php'>Back to the Wire</a></p>";
    if ($on === null || !isset(tonight_book()[$on['key']])) {
        $next = happening_next($now);
        return "<h3>Out in the city</h3>{$said}" . talk_empty('clock', 'Nothing is on', $next === null ? 'The city is minding its own business.' : e($next['name']) . ' is next, in ' . city_clock($next['from'] - $now, true) . '.') . $back;
    }
    $b = tonight_book()[$on['key']];
    $mark = tonight_mark($on);
    $s = tonight_read((string)($set['engine_tonight'] ?? ''));
    $turn = $s !== null && $s['mark'] === $mark ? $s['turn'] : -1;
    $turned = isset($b['turns'][$turn]);
    $mine = tonight_mine((int)$ir['userid'], $mark);
    $rows = $db->all('SELECT `t`.*, `u`.`username` FROM `v4_tonight` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` WHERE `t`.`mark` = ? ORDER BY `t`.`at` DESC, `t`.`userid` LIMIT 8', [$mark]);
    $n = array_fill(0, 3, 0);
    foreach ($db->all('SELECT `way`, COUNT(*) AS `n` FROM `v4_tonight` WHERE `mark` = ? AND `part` = 0 GROUP BY `way`', [$mark]) as $r) {
        $n[(int)$r['way']] = (int)$r['n'];
    }
    $at = tonight_turns_at($on, $s !== null && $s['mark'] === $mark ? $s['opened'] : $now);
    $out = "<section class='tn'><div class='tn-top'>" . tonight_picture($on['key']) . "<div class='tn-head'><h3>{$on['name']}</h3><p>" . e($b['place']) . "</p></div><p class='tn-clock'><b>" . city_clock($on['to'] - $now, true) . "</b> left</p></div>{$said}";
    if ($turned) {
        $t = $b['turns'][$turn];
        $out .= "<div class='tn-turn'><h4>" . e($t['name']) . '</h4><p>' . e($t['text']) . '</p><small>' . (array_sum($n) === 0 ? 'Nobody tipped it. It went that way by itself.' : ($s['by'] === (int)$ir['userid'] ? 'You tipped it.' : 'It went that way because of what people did in the first half.')) . '</small></div>';
    } else {
        $out .= "<p class='tn-open'>" . e($b['opens'][crc32($mark) % count($b['opens'])]) . '</p>';
    }
    $part = $turned ? 1 : 0;
    foreach ($mine as $m) {
        $out .= "<p class='tn-did'>" . ui_icon((int)$m['ok'] ? 'check' : 'ban', 20) . '<span>You ' . e(told_to_you(tonight_line($on['key'], $m))) . '.' . ((int)$m['money'] > 0 ? ' <b>' . money_formatter((int)$m['money']) . '</b>' : '') . '</span></p>';
    }
    $ways = $turned ? $b['turns'][$turn]['ways'] : $b['ways'];
    if (!isset($mine[$part])) {
        $cost = max(1, (int)ceil((int)$ir['maxenergy'] * MCC_TONIGHT_ENERGY / 100));
        $out .= '<h4>' . ($turned ? 'Before it ends' : 'You could') . "</h4><p class='quiet'>One of them, once. It takes {$cost} energy." . ($turned || $turn === MCC_TONIGHT_STILL || $at === 0 ? '' : ' What most people do decides how it turns.') . "</p><ul class='tn-ways'>";
        foreach ($ways as $i => $w) {
            $out .= '<li>' . talk_form('wire.php?go=1', '<div><b>' . e($w['do']) . '</b><p>' . e($w['hint']) . '</p><small>' . MCC_TONIGHT_KINDS[$w['kind']][2] . '. Pays ' . money_formatter(tonight_pay($w['kind'], (int)$ir['level'])) . ".</small></div><button aria-label='" . e($w['do']) . "'>Do it</button>", ['mark' => $mark, 'part' => $part, 'way' => $i]) . '</li>';
        }
        $out .= '</ul>';
    }
    if (!$turned && $turn !== MCC_TONIGHT_STILL && $at > 0) {
        $all = array_sum($n);
        $out .= "<div class='tn-lean'><h4>Which way it is leaning</h4><p class='quiet'>It turns at " . date('H:i', $at) . '. ' . ($all === 0 ? 'Nobody has done anything yet, so whoever goes first tips it.' : 'Nobody knows what each of these will bring on.') . '</p><ul>';
        foreach ($b['ways'] as $i => $w) {
            $out .= '<li><span>' . e($w['do']) . "</span><b>{$n[$i]}</b><i class='bar'><i style='--v:" . ($all > 0 ? (int)round(100 * $n[$i] / $all) : 0) . "%'></i></i></li>";
        }
        $out .= '</ul></div>';
    }
    if ($rows) {
        $out .= "<h4>Seen out there</h4><ul class='tn-seen'>";
        foreach ($rows as $r) {
            $out .= "<li><a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . '</a> ' . e(tonight_line($on['key'], $r)) . ". <small data-at='{$r['at']}'>" . notify_ago((int)$r['at']) . '</small></li>';
        }
        $out .= '</ul>';
    }
    return $out . "<p class='tn-rules'><b>While it lasts:</b> " . implode('. ', $on['rules']) . ". That holds whichever way it turns.</p></section>{$back}";
}
