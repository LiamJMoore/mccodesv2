<?php
declare(strict_types=1);

/**
 * LMCodes: the Twelve build up their cities. One of them who is Don can sign for city projects (CityProjects.php), put money of their own into the fund, and ask Old Man Harrow for more. Whoever is not Don may ask him too, for their
 * own business. He answers from his desk (staff_harrow.php?at=desk): all of it, another sum, or nothing. What he gives comes out of the vault, as much at once as he likes: it is his.
 *
 * WHO DECIDES. The one who plays them, on cityhall.php, like everything else they do. But the day is long and a city should not wait for it, so there is a clerk (city_clerk()): when a Don of the Twelve has signed for nothing in
 * MCC_ASK_CLERK[0] hours, the clerk signs for what that character wants most and the fund can pay. When it cannot, some of them put in their own and others write to the old man first (MCC_ASK_FIRST). The clerk stands still when the
 * Twelve are switched off.
 *
 * NO PLAYER. Only cast_ids() can ask, and only they are given anything: asked again under the lock. They cannot send money to anybody, and what goes into a fund is for the city (hall_build(), city_project_sign()).
 *
 * Locks: the office, somebody's wallet, the request, the fund, v4_harrow.
 */
const MCC_ASK_SUM = [100000, 50000000];    // the least and the most that can be asked for, or put in
const MCC_ASK_REST = 20 * 3600;            // between two requests of one of them
const MCC_ASK_WAITS = 5 * 86400;           // then they stop waiting
const MCC_ASK_OWN = 20;                    // percent of what they have in pocket and bank that they may put into a city in a day
const MCC_ASK_CLERK = [8, 3];              // hours without a signature, and how many Dons the clerk goes to in one round
const MCC_ASK_RICH = 5000000;              // whoever has less keeps it
const MCC_ASK_FIRST = ['silas', 'odette', 'jonah', 'mags', 'walt'];       // would sooner spend somebody else's
/** What each of them writes when the clerk holds the pen. {it}: what they want to build, {It} at the beginning of a sentence. {city} */
const MCC_ASK_LINES = [
    'dutch' => 'I have people here who will build {it} for {city} if they are paid on Friday. I pay on Fridays.', 'nina' => '{city} needs {it}. I have the plans, the costs and a list of who it helps. I can send you the list.',
    'mags' => 'You and I both know what {it} is worth to {city}. You would be owed for it, and I keep accounts.', 'jonah' => '{It}. Nobody has built one like it in {city}. In a year they will say it was obvious.',
    'cleo' => '{city} deserves {it}, darling, and an opening night. I will not say who paid unless you want me to.', 'rook' => '{It} for {city}. Budget attached. Every dollar will be accounted for by six in the morning.',
    'silas' => 'A modest sum for {it} in {city}. There may be a little over. There is usually a little over.', 'vera' => '{It} returns more than it costs {city} inside a season. I would not ask otherwise.',
    'bram' => '{city} wants {it}. I would do it with my own hands but it is a big job.', 'odette' => 'Everybody in {city} is talking about {it}. It would be a shame if they stopped.',
    'walt' => 'Ten to one {it} makes {city} the talk of the coast. I would put my own on it, but you know how I am with my own.', 'ivy' => '{It}, for {city}. You know why.',
];

/** How many are waiting for him. No query. */
function city_asks_waiting(): int
{
    return (int)($GLOBALS['set']['engine_city_asks'] ?? 0);
}

function city_asks_note(): void
{
    global $db;
    $n = (string)(int)$db->value('SELECT COUNT(*) FROM `v4_city_asks` WHERE `state` = 0', [], 0);
    $n === (string)($GLOBALS['set']['engine_city_asks'] ?? '') || setting_put('engine_city_asks', $n);
}

/** What one of them has asked for last, or null. */
function city_ask_last(int $userid): ?array
{
    global $db;
    return $db->row("SELECT * FROM `v4_city_asks` WHERE `who` = ? AND `what` <> 'put' ORDER BY `id` DESC LIMIT 1", [$userid]);
}

/** Why they cannot ask now, or null. $last: city_ask_last(). */
function city_ask_bar(?array $last, int $now): ?string
{
    return match (true) {
        $last === null => null,
        (int)$last['state'] === 0 => 'He has your last letter, about $' . number_format((int)$last['amount']) . '. Wait for an answer.',
        max((int)$last['at'], (int)$last['done']) + MCC_ASK_REST > $now => 'He answered you a little while ago. Ask again tomorrow.',
        default => null,
    };
}

/** One of the Twelve asks Old Man Harrow for money. $what: 'city' (the Don, for the fund) or 'own'. Null, or why not. */
function city_ask(int $userid, string $what, int $amount, string $line, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (!cast_is($userid)) {
        return 'Nobody knows where to send that.';
    }
    if (!in_array($what, ['city', 'own'], true)) {
        return 'What is it for?';
    }
    if ($amount < MCC_ASK_SUM[0] || $amount > MCC_ASK_SUM[1]) {
        return 'Ask for something between $' . number_format(MCC_ASK_SUM[0]) . ' and $' . number_format(MCC_ASK_SUM[1]) . '.';
    }
    $line = trim((string)preg_replace('/\s+/', ' ', $line));
    if ($line === '') {
        return 'He will want to know what it is for. One line.';
    }
    $city = $what === 'city' ? city_ask_seat($userid) : 0;
    if ($what === 'city' && $city === 0) {
        return 'You are not Don anywhere. Ask for your own business.';
    }
    $why = 'Not now.';
    $ok = $db->attempt(function () use ($db, $userid, $what, $amount, $line, $city, $now, &$why): bool {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);                     // one letter at a time
        $bar = city_ask_bar(city_ask_last($userid), $now);
        if ($bar !== null) {
            $why = $bar;
            return false;
        }
        $db->insert('v4_city_asks', ['who' => $userid, 'city' => $city, 'what' => $what, 'amount' => $amount, 'line' => substr($line, 0, 200), 'at' => $now]);
        return true;
    });
    if (!$ok) {
        return $why;
    }
    city_asks_note();
    $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], '');
    foreach ($db->all('SELECT `userid` FROM `users` WHERE `user_level` = 2 ORDER BY `userid` LIMIT 5') as $a) {
        event_add((int)$a['userid'], e($name) . ' has written to Old Man Harrow for ' . money_formatter($amount) . ($city > 0 ? ', for ' . e(city_name($city)) : '') . ". <a href='staff_harrow.php?at=desk#asks'>Answer</a>");
    }
    return null;
}

/** The city one of them is Don of, or 0. */
function city_ask_seat(int $userid): int
{
    foreach (hall_state() as $city => $c) {
        if ($c['don'] === $userid) {
            return (int)$city;
        }
    }
    return 0;
}

/** What one of them may still put into a city today, out of pocket and bank. $u: their row of users. */
function city_put_most(array $u, int $now): int
{
    global $db;
    $has = max(0, (int)$u['money']) + max(0, (int)$u['bankmoney']);
    $gone = (int)$db->value("SELECT SUM(`given`) FROM `v4_city_asks` WHERE `who` = ? AND `what` = 'put' AND `at` > ?", [$u['userid'], $now - 86400], 0);
    return max(0, min(MCC_ASK_SUM[1], intdiv(($has + $gone) * MCC_ASK_OWN, 100) - $gone));
}

/** The Don puts in money of their own, from the pocket and then the bank. Null, or why not. */
function city_put(int $userid, int $city, int $amount, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (!cast_is($userid)) {
        return 'The gift book is further down the page.';
    }
    if ($amount < MCC_ASK_SUM[0]) {
        return 'A Don puts in $' . number_format(MCC_ASK_SUM[0]) . ' at the least.';
    }
    $why = 'Only the Don can do that.';
    $ok = $db->attempt(function () use ($db, $userid, $city, $amount, $now, &$why): bool {
        if (hall_office($userid, $city) === null) {
            return false;
        }
        $u = $db->row('SELECT `userid`, `money`, `bankmoney` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $most = city_put_most($u, $now);
        if ($amount > $most) {
            $why = $most < MCC_ASK_SUM[0] ? 'You have put in all you should for one day.' : 'A fifth of what you have is enough for a day: $' . number_format($most) . ' at the most.';
            return false;
        }
        $pocket = min($amount, max(0, (int)$u['money']));
        $db->exec('UPDATE `users` SET `money` = `money` - ?, `bankmoney` = `bankmoney` - ? WHERE `userid` = ?', [$pocket, $amount - $pocket, $userid]);
        $pocket > 0 && ledger_add($userid, 'money', -$pocket, 'put into a city');
        $db->insert('v4_city_asks', ['who' => $userid, 'city' => $city, 'what' => 'put', 'amount' => $amount, 'given' => $amount, 'at' => $now, 'done' => $now, 'state' => 1]);
        $db->exec('INSERT INTO `v4_hall_fund` (`city`, `balance`, `gifts`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `balance` = `balance` + VALUES(`balance`), `gifts` = `gifts` + VALUES(`gifts`)', [$city, $amount, $amount]);
        $db->exec('INSERT INTO `v4_hall_gifts` (`week`, `city`, `userid`, `amount`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `amount` = `amount` + VALUES(`amount`)', [turf_week($now), $city, $userid, $amount]);
        return true;
    });
    if (!$ok) {
        return $why;
    }
    hall_state(true);
    $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], '');
    power_note('hall', 'put', "{$name} has put " . money_formatter($amount) . ' of their own into ' . city_name($city) . '.', ['weight' => 2, 'city' => $city, 'who' => $userid, 'amount' => $amount]);
    return null;
}

/* ---- his answer ---- */

/** Yes or no. $amount: what he gives, 0 for nothing. ['ok' => true, 'line'] or ['ok' => false, 'why']. */
function city_ask_answer(int $id, int $amount, int $staff, ?int $now = null): array
{
    global $db;
    $now ??= time();
    if ($amount < 0 || $amount > 2 * MCC_ASK_SUM[1]) {
        return ['ok' => false, 'why' => 'No more than $' . number_format(2 * MCC_ASK_SUM[1]) . ' in one envelope.'];
    }
    try {
        return $db->transaction(function () use ($db, $id, $amount, $staff, $now): array {
            $who = (int)$db->value('SELECT `who` FROM `v4_city_asks` WHERE `id` = ?', [$id], 0);
            $u = $db->row('SELECT `userid`, `username`, `bankmoney` FROM `users` WHERE `userid` = ? FOR UPDATE', [$who]);
            $a = $db->row('SELECT * FROM `v4_city_asks` WHERE `id` = ? AND `state` = 0 FOR UPDATE', [$id]);
            if ($a === null) {
                string_no('That letter has been answered already.');
            }
            if ($u === null || !cast_is($who)) {
                $db->exec('UPDATE `v4_city_asks` SET `state` = 3, `done` = ? WHERE `id` = ?', [$now, $id]);
                return ['ok' => true, 'line' => 'They have left. The letter is in the fire.'];
            }
            $city = (int)$a['city'];
            $where = $city > 0 ? city_name($city) : '';
            $db->exec('UPDATE `v4_city_asks` SET `state` = ?, `given` = ?, `done` = ?, `staff` = ? WHERE `id` = ?', [$amount > 0 ? 1 : 2, $amount, $now, $staff, $id]);
            if ($amount === 0) {
                event_add($who, 'Old Man Harrow has read your letter. The answer is no.');
                return ['ok' => true, 'line' => "{$u['username']} has been told no."];
            }
            if ($city > 0) {
                $db->exec('INSERT INTO `v4_hall_fund` (`city`, `balance`, `gifts`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `balance` = `balance` + VALUES(`balance`), `gifts` = `gifts` + VALUES(`gifts`)', [$city, $amount, $amount]);
                $db->exec('UPDATE `v4_nation_city` SET `anger` = GREATEST(0, `anger` - 10) WHERE `city` = ?', [$city]);
                power_note('hall', 'cheque', 'A cheque for ' . money_formatter($amount) . " has come for the city fund of {$where}. Nobody has signed it.", ['weight' => 2, 'city' => $city, 'who' => $who, 'amount' => $amount]);
            } else {
                $db->exec('UPDATE `users` SET `bankmoney` = GREATEST(0, `bankmoney`) + ? WHERE `userid` = ?', [$amount, $who]);
            }
            $line = '$' . number_format($amount) . " to {$u['username']}, " . ($city > 0 ? "for {$where}" : 'for their own business') . '.';
            event_add($who, 'Old Man Harrow has sent ' . money_formatter($amount) . ($city > 0 ? ' for ' . e($where) . ". It is in the fund. <a href='cityhall.php?city={$city}#projects'>Build something</a>" : '. It is in your bank. Open something with it') . '.');
            harrow_note('spend', $line, ['money' => $amount, 'who' => $who, 'city' => $city, 'staff' => $staff]);
            function_exists('staff_log') && staff_log("Old Man Harrow: {$line}");
            harrow_out($amount, $now, 100) || string_no('There is not that much in the vault.');
            return ['ok' => true, 'line' => $line];
        });
    } catch (DomainException $no) {
        return ['ok' => false, 'why' => $no->getMessage()];
    } finally {
        harrow(true);
        hall_state(true);
        city_asks_note();
    }
}

/** Everybody who is waiting gets what they asked for, the oldest letter first, for as long as there is money. */
function city_ask_all(int $staff, ?int $now = null): array
{
    global $db;
    [$n, $sum, $why] = [0, 0, ''];
    foreach ($db->all('SELECT `id`, `amount` FROM `v4_city_asks` WHERE `state` = 0 ORDER BY `at`, `id` LIMIT 20') as $a) {
        $r = city_ask_answer((int)$a['id'], (int)$a['amount'], $staff, $now);
        if ($r['ok']) {
            $n++;
            $sum += (int)$a['amount'];
        } else {
            $why = $r['why'];
        }
    }
    return $n === 0 ? ['ok' => false, 'why' => $why !== '' ? $why : 'Nobody is waiting.'] : ['ok' => true, 'line' => $n . ($n === 1 ? ' letter' : ' letters') . ' answered, ' . money_formatter($sum) . ' in all.' . ($why !== '' ? ' There was not enough for the rest.' : '')];
}

/* ---- what they are told, and the clerk ---- */

/** For whoever plays a Don of the Twelve, about building: a list of things for the desk. */
function city_twelve_desk(string $key, array $u, int $city, int $fund, int $now): array
{
    $out = array_filter([city_project_ideas($key, (int)$u['userid'], $city, $fund, $now)]);
    $most = city_put_most($u, $now);
    $most >= MCC_ASK_SUM[0] && $out[] = 'you can put up to $' . number_format($most) . ' of your own into this city today, and people vote for whoever did (Your own money, on the same page)';
    $last = city_ask_last((int)$u['userid']);
    city_ask_bar($last, $now) === null && $out[] = 'you can ask Old Man Harrow for money for the city: say how much, and what you would build with it (the same page)';
    if ($last !== null && (int)$last['state'] === 1 && (int)$last['city'] === $city && (int)$last['done'] > $now - 2 * 86400) {
        array_unshift($out, 'Old Man Harrow has sent $' . number_format((int)$last['given']) . ' for the city. Build something with it, or he will remember');
    }
    return $out;
}

/** The clerk goes to one Don of the Twelve. What came of it: 'signed', 'put', 'asked' or ''. */
function city_clerk_at(string $key, int $userid, int $city, int $now): string
{
    global $db;
    if ((int)$db->value('SELECT MAX(`at`) FROM `v4_city_projects` WHERE `city` = ? AND `who` = ?', [$city, $userid], 0) > $now - MCC_ASK_CLERK[0] * 3600) {
        return '';                                                       // they see to it themselves
    }
    $fund = (int)(hall_state()[$city]['fund'] ?? 0);
    $sign = function (array $kinds) use ($userid, $city, $fund, $now): ?string {      // the first the fund can pay is signed for: null. Otherwise the first it cannot pay, or ''
        $short = '';
        foreach ($kinds as $kind) {
            if (city_project_bar($city, $kind, $now) === null) {
                if (MCC_CITY_PROJECTS[$kind]['cost'] > $fund) {
                    $short = $short === '' ? $kind : $short;
                } elseif (city_project_sign($userid, $city, $kind, $now) === null) {
                    return null;
                }
            }
        }
        return $short;
    };
    $first = MCC_CITY_TWELVE[$key] ?? MCC_CITY_PARTIES[''];
    $short = $sign($first);
    if ($short === '') {                                                 // they have all they wanted, or it is going up: whatever else the city could do with
        $short = $sign(array_values(array_diff(array_keys(MCC_CITY_PROJECTS), $first, ['statue'])));
    }
    if ($short === null || $short === '') {
        return $short === null ? 'signed' : '';
    }
    $need = max(MCC_ASK_SUM[0], (int)ceil((MCC_CITY_PROJECTS[$short]['cost'] - $fund) / 100000) * 100000);
    $last = city_ask_last($userid);
    $ask = function () use ($key, $userid, $city, $short, $need, $last, $now): bool {
        $it = ['academy' => 'an academy', 'bread' => 'a fortnight of bread', 'grant' => 'a round of company grants', 'share' => 'a share for everybody', 'statue' => 'a statue'][$short] ?? 'a ' . lcfirst(MCC_CITY_PROJECTS[$short]['name']);
        return city_ask_bar($last, $now) === null && city_ask($userid, 'city', max(1000000, $need), strtr(MCC_ASK_LINES[$key] ?? '{It}, for {city}.', ['{it}' => $it, '{It}' => ucfirst($it), '{city}' => city_name($city)]), $now) === null;
    };
    $put = function () use ($db, $userid, $city, $need, $now): bool {
        $u = $db->row('SELECT `userid`, `money`, `bankmoney` FROM `users` WHERE `userid` = ?', [$userid]);
        $sum = max(0, (int)$u['money']) + max(0, (int)$u['bankmoney']) < MCC_ASK_RICH ? 0 : min($need, city_put_most($u, $now));
        return $sum >= MCC_ASK_SUM[0] && city_put($userid, $city, $sum, $now) === null;
    };
    if (in_array($key, MCC_ASK_FIRST, true)) {
        return $ask() ? 'asked' : ((int)($last['state'] ?? 0) !== 0 && $put() ? 'put' : '');       // while he has the letter they wait, and keep their own
    }
    return $put() ? 'put' : ($ask() ? 'asked' : '');
}

/** The clerk's round: a few of them at a time, whoever comes next. */
function city_clerk(array &$m, ?int $now = null): array
{
    global $db;
    $now ??= time();
    if ($db->exec('UPDATE `v4_city_asks` SET `state` = 3, `done` = ? WHERE `state` = 0 AND `at` < ?', [$now, $now - MCC_ASK_WAITS]) > 0) {
        city_asks_note();
    }
    if (!cast_on()) {
        return [];
    }
    $dons = [];
    foreach ($db->all("SELECT `key`, `userid` FROM `v4_cast` WHERE `state` = 'here' AND `userid` > 0 ORDER BY `userid`") as $c) {
        $city = city_ask_seat((int)$c['userid']);
        $city > 0 && $dons[(int)$c['userid']] = [(string)$c['key'], $city];
    }
    $did = [];
    $from = (int)($m['clerk'] ?? 0);
    $next = array_filter($dons, fn (int $id): bool => $id > $from, ARRAY_FILTER_USE_KEY);
    foreach (array_slice($next ?: $dons, 0, MCC_ASK_CLERK[1], true) as $id => [$key, $city]) {
        $did[$key] = city_clerk_at($key, $id, $city, $now);
        $m['clerk'] = $id;
    }
    return $did;
}
resident_house_step('cityclerk', 600, function (array &$m): void {
    city_clerk($m);
});

/* ---- how it looks ---- */

/** On cityhall.php, for one of the Twelve and nobody else. */
function city_asks_html(array $u, int $city, bool $is_don, Closure $form, int $now): string
{
    $o = '';
    if ($is_don) {
        $most = city_put_most($u, $now);
        $o .= "<div class='desk'><h4>Your own money</h4>" . ($most < MCC_ASK_SUM[0] ? '<p>You have put in all you should for one day.</p>'
            : $form('put', "<label for='put'>Put into the fund, up to " . money_formatter($most) . " today</label><span class='row'><input type='number' id='put' name='amount' min='" . MCC_ASK_SUM[0] . "' max='{$most}' inputmode='numeric' required /><button>Put it in</button></span>")) . '</div>';
    }
    $bar = city_ask_bar(city_ask_last((int)$u['userid']), $now);
    $for = ($is_don ? "<option value='city'>This city</option>" : '') . "<option value='own'>Your own business</option>";
    return $o . "<div class='desk'><h4>Ask Old Man Harrow</h4>" . ($bar !== null ? '<p>' . e($bar) . '</p>' : $form('ask', "<label for='ask-for'>For</label><select id='ask-for' name='for'>{$for}</select><label for='ask-sum'>How much, from " . money_formatter(MCC_ASK_SUM[0]) . ' to ' . money_formatter(MCC_ASK_SUM[1])
        . "</label><input type='number' id='ask-sum' name='amount' min='" . MCC_ASK_SUM[0] . "' max='" . MCC_ASK_SUM[1] . "' inputmode='numeric' required /><label for='ask-line'>What you would do with it, in one line</label><input type='text' id='ask-line' name='line' maxlength='160' required /><button>Send it</button>")) . '</div>';
}

/** On his desk: who is waiting, and what he may say. One query. */
function city_asks_desk(array $h, string $token): string
{
    global $db;
    $o = "<section class='hx-back' id='asks'><h4>Who is asking for money</h4>";
    $rows = $db->all('SELECT `a`.*, `u`.`username` FROM `v4_city_asks` AS `a` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`who` WHERE `a`.`state` < 3 ORDER BY `a`.`state` = 0 DESC, GREATEST(`a`.`at`, `a`.`done`) DESC, `a`.`id` DESC LIMIT 30');
    $all = array_reverse(array_filter($rows, fn (array $a): bool => (int)$a['state'] === 0));
    $old = array_slice(array_filter($rows, fn (array $a): bool => (int)$a['state'] > 0), 0, 10);
    $total = array_sum(array_map(intval(...), array_column($all, 'amount')));
    if (!$all) {
        $o .= '<p>Nobody just now. When one of the Twelve wants money for their city, the letter lies here.</p>';
    } else {
        $o .= '<p>There is ' . money_formatter($h['vault']) . ' downstairs, and they want ' . money_formatter($total) . ' between them.</p>'
            . (count($all) > 1 && $total <= $h['vault'] ? harrow_room_form('desk', "<button>Give all of them what they ask</button>", ['do' => 'askall'], $token) : '') . "<ul class='hx-letters'>";
        foreach ($all as $a) {
            $c = hall_state()[(int)$a['city']] ?? null;
            $o .= "<li class='hx-letter'><small>" . e($c !== null ? $c['name'] : 'Their own business') . ', ' . e(harrow_room_when((int)$a['at'])) . '</small><h5>' . e((string)($a['username'] ?? 'Somebody')) . '</h5><p class="hx-re">Asks for <b>' . money_formatter((int)$a['amount']) . '</b>'
                . ($c !== null ? '. The fund holds ' . money_formatter($c['fund']) : '') . '</p><blockquote>' . e((string)$a['line']) . '</blockquote>'
                . harrow_room_form('desk', "<div class='hx-f'><label for='hx-give-{$a['id']}'>Give</label><input type='number' id='hx-give-{$a['id']}' name='sum' value='{$a['amount']}' min='1' max='" . 2 * MCC_ASK_SUM[1] . "' step='1' inputmode='numeric' required /></div><button class='ink'>Send it</button>", ['do' => 'askyes', 'ask' => $a['id']], $token, 'hx-line')
                . harrow_room_form('desk', "<button class='ink'>Not this time</button>", ['do' => 'askno', 'ask' => $a['id']], $token) . '</li>';
        }
        $o .= '</ul>';
    }
    if ($old) {
        $rows = array_map(function (array $a): array {
            $for = (int)$a['city'] > 0 ? city_name((int)$a['city']) : 'their own business';
            $name = (string)($a['username'] ?? 'Somebody');
            return ['at' => (int)$a['done'], 'line' => match (true) {
                $a['what'] === 'put' => "{$name} put \$" . number_format((int)$a['given']) . " of their own into {$for}.",
                (int)$a['state'] === 1 => 'You gave ' . $name . ' $' . number_format((int)$a['given']) . " for {$for}.",
                default => "You gave {$name} nothing. They wanted \$" . number_format((int)$a['amount']) . " for {$for}.",
            }];
        }, $old);
        $o .= "<details class='hx-more' id='hx-asked'><summary>What they had, and what they put in themselves</summary>" . harrow_room_lines($rows) . '</details>';
    }
    return $o . '</section>';
}
