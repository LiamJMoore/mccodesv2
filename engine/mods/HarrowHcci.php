<?php
declare(strict_types=1);

/**
 * LMCodes: Harrow City Central Intelligence, the HCCI: people of Old Man Harrow's who find out who is against him (HarrowPlots.php), and bring them in.
 *
 *   grade    opened and made bigger out of the vault, one step at a time (MCC_HCCI). What it can do in a day, and how well, goes by that
 *   name     a job: somebody in a plot whose name his ears have not got yet
 *   arrest   a job: somebody in a plot whose name he has. They are in a cell for some hours, and out of the plot. For a gang that is its president. It can go wrong, and either way people talk (the heat)
 *   always   the names in a new plot come sooner, and from the second grade on they say who would be in the next one
 *
 * PLAYERS. Only residents are ever in a plot, and none a player counts on; that is asked again here before anybody is taken. A player may break them out of jail like anybody else.
 * Both jobs are acts of harrow_plot_deal(), which holds the residents still and sees to it when too few are left.
 * Locks: people, v4_harrow_payers, the plot, v4_harrow_hcci, v4_harrow.
 */
const MCC_HCCI = [                         // grade => [name, price, jobs a day, percent a name is found, percent an arrest goes well, hours in a cell]
    1 => ['A room over a tailor', 1000000, 3, 70, 60, 12],
    2 => ['A floor with no number', 5000000, 6, 85, 75, 24],
    3 => ['A building that is on no map', 20000000, 10, 100, 90, 36],
];
const MCC_HCCI_JOB = ['name' => 100000, 'arrest' => 250000];       // what one costs, whether it goes well or not
const MCC_HCCI_HEAT = ['held' => 10, 'lost' => 20];                // what people make of an arrest
const MCC_HCCI_HARD = ['proud' => 10, 'hot' => 10, 'nervy' => -10]; // percent harder to bring in

/** ['grade', 'left' => jobs left today, 'named', 'held', 'lost']. */
function hcci(): array
{
    global $db;
    $r = array_map(intval(...), $db->row('SELECT * FROM `v4_harrow_hcci` WHERE `id` = 1') ?? []) + ['grade' => 0, 'day' => 0, 'jobs' => 0, 'named' => 0, 'held' => 0, 'lost' => 0];
    return ['grade' => $r['grade'], 'left' => max(0, (MCC_HCCI[$r['grade']][2] ?? 0) - ($r['day'] === harrow_today() ? $r['jobs'] : 0)), 'named' => $r['named'], 'held' => $r['held'], 'lost' => $r['lost']];
}

/** Open it, or make it one step bigger. ['ok' => true, 'line'] or ['ok' => false, 'why']. */
function hcci_grow(int $grade, int $staff): array
{
    global $db;
    return string_alone(function () use ($db, $grade, $staff): array {
        try {
            return $db->transaction(function () use ($db, $grade, $staff): array {
                $to = MCC_HCCI[$grade] ?? string_no('It does not get any bigger than that.');
                if ($db->exec('UPDATE `v4_harrow_hcci` SET `grade` = ? WHERE `id` = 1 AND `grade` = ?', [$grade, $grade - 1]) !== 1) {       // two clicks are one
                    string_no('That has been seen to already.');
                }
                $line = $grade === 1 ? 'The HCCI is open: a room over a tailor, three chairs, and a kettle that listens.' : "The HCCI has moved. It is {$to[0]} now.";
                harrow_note('hcci', $line, ['money' => $to[1], 'staff' => $staff]);
                function_exists('staff_log') && staff_log("Old Man Harrow: HCCI, grade {$grade}");
                harrow_out($to[1], time(), 100) || string_no('There is not that much in the vault. It takes $' . number_format($to[1]) . '.');
                return ['ok' => true, 'line' => $line];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        } finally {
            harrow(true);
        }
    }, ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']);
}

/** One job of today's, and what it costs. $as: named, held or lost. In the transaction, last. */
function hcci_job(string $what, string $as): void
{
    global $db;
    $today = harrow_today();
    $most = MCC_HCCI[hcci()['grade']][2] ?? 0;
    if ($db->exec("UPDATE `v4_harrow_hcci` SET `jobs` = IF(`day` = ?, `jobs`, 0) + 1, `day` = ?, `{$as}` = `{$as}` + 1 WHERE `id` = 1 AND IF(`day` = ?, `jobs`, 0) < ?", [$today, $today, $today, $most]) !== 1) {
        string_no('They are all out on something. There will be somebody free tomorrow.');
    }
    harrow_out(MCC_HCCI_JOB[$what], time(), 100) || string_no('There is not that much in the vault.');
}

/** Whether there is anybody to send, or no. */
function hcci_ready(string $what): array
{
    $h = hcci();
    if ($h['grade'] < 1) {
        string_no('There is no HCCI yet. Open it first.');
    }
    if ($h['left'] < 1) {
        string_no('They are all out on something. There will be somebody free tomorrow.');
    }
    if (harrow()['vault'] < MCC_HCCI_JOB[$what]) {
        string_no('There is not that much in the vault.');
    }
    return MCC_HCCI[$h['grade']];
}

/** Find out who sits there. $m: the seat, of the plot that is on. */
function hcci_name(int $id, int $seat, array $m, int $staff): array
{
    global $db;
    if ($m['known'] <= time()) {
        string_no('You know who that is.');
    }
    $good = random_int(1, 100) <= hcci_ready('name')[3];
    return $db->transaction(function () use ($id, $seat, $m, $staff, $good): array {
        if ($good) {
            harrow_plot_seat($id, $seat, fn (array $s): array => ['known' => time()] + $s);
        }
        $line = $good ? "The HCCI has a name for the empty chair. It is {$m['name']}." : 'The HCCI followed somebody all day. It was the wrong somebody. They have a very good description of his dog.';
        harrow_note('hcci', $line, ($good ? harrow_plot_ref($m) : []) + ['money' => MCC_HCCI_JOB['name'], 'staff' => $staff]);
        function_exists('staff_log') && staff_log('Old Man Harrow: HCCI, ' . ($good ? "found out about {$m['name']}" : 'found nothing out'));
        $good ? hcci_job('name', 'named') : hcci_job('name', 'lost');
        return ['ok' => true, 'line' => $line];
    });
}

/** Percent that one of them is brought in. */
function hcci_odds(array $m, int $grade): int
{
    return max(5, min(95, MCC_HCCI[$grade][4] - (MCC_HCCI_HARD[$m['temper']] ?? 0)));
}

/** Bring one of them in. */
function hcci_arrest(int $id, int $seat, array $m, int $staff): array
{
    global $db;
    $of = hcci_ready('arrest');
    $gang = $m['k'] === 'gang';
    $who = $gang ? (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$m['id']], 0) : $m['id'];
    if (!isset(string_free([$who])[$who]) || isset(harrow_spared([$who])[$who]) || ($gang && string_players_in([$m['id']]))) {
        string_no('Too many people would ask where they are. Not that one.');
    }
    if (isset(string_busy([$who])[$who])) {
        string_no('They are on a train, or in the middle of a fight. Try again in a while.');
    }
    $good = random_int(1, 100) <= hcci_odds($m, hcci()['grade']);
    return $db->transaction(function () use ($db, $id, $seat, $m, $staff, $good, $of, $gang, $who): array {
        $name = $gang ? "The president of {$m['name']}" : $m['name'];
        if ($good) {
            $u = $db->row('SELECT `u`.`hospital` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 WHERE `u`.`userid` = ? AND `u`.`user_level` = 0 FOR UPDATE', [$who]) ?? string_no('They have left town.');
            (int)$u['hospital'] > 0 || $db->exec("UPDATE `users` SET `jail` = GREATEST(`jail`, ?), `jail_reason` = 'Helping the HCCI with a question' WHERE `userid` = ? AND `user_level` = 0", [$of[5] * 60, $who]);       // whoever is in a bed stays in it, with a man at the door
            harrow_favour($gang ? 'gang' : 'man', $m['id'], -20);
            harrow_plot_state([$m], false);
            string_tell('held', harrow_plot_words('lines', 'held', "{$id}/{$seat}", ['who' => $name, 'city' => city_name($m['city'])]), $m['city']);
            $line = "{$name} came along quietly, and has {$of[5]} hours to think about it. They are out of the plot.";
        } else {
            $line = "{$name} went out of a kitchen window while the HCCI was wiping its feet. The others have heard.";
        }
        harrow_plot_seat($id, $seat, fn (array $s): array => $good ? ['out' => 'held'] + $s : $s);
        harrow_note('hcci', $line, harrow_plot_ref($m) + ['money' => MCC_HCCI_JOB['arrest'], 'staff' => $staff]);
        function_exists('staff_log') && staff_log('Old Man Harrow: HCCI, ' . ($good ? 'arrested ' : 'did not catch ') . $name);
        hcci_job('arrest', $good ? 'held' : 'lost');
        harrow_heat(MCC_HCCI_HEAT[$good ? 'held' : 'lost']);
        return ['ok' => true, 'line' => $line];
    });
}

/* ---- for his room ---- */

/** What the HCCI can do about one seat of a plot, as buttons. $m: as harrow_plot_shown() has it. */
function hcci_seat(array $m, int $plot, int $seat, array $hcci, string $token): string
{
    if ($m['out'] !== '' || $hcci['grade'] < 1 || $hcci['left'] < 1) {
        return '';
    }
    $what = $m['id'] > 0 ? 'arrest' : 'name';
    return harrow_room_form('fire', '<button' . ($what === 'arrest' ? " class='danger'" : '') . '>' . ($what === 'arrest' ? 'Arrest, ' : 'Sniff them out, ') . money_formatter(MCC_HCCI_JOB[$what]) . '</button>', ['do' => 'deal', 'what' => $what, 'plot' => $plot, 'seat' => $seat], $token);
}

/** One line under a plot: what they have left for today, or that there is no HCCI. */
function hcci_line(array $hcci): string
{
    return '<p>' . match (true) {
        $hcci['grade'] < 1 => "You have nobody to find them out or bring them in. <a href='staff_harrow.php?at=hcci'>Open the HCCI</a>",
        $hcci['left'] < 1 => 'Everybody at the <a href="staff_harrow.php?at=hcci">HCCI</a> is out on something. They are free again tomorrow.',
        default => "The <a href='staff_harrow.php?at=hcci'>HCCI</a> can do {$hcci['left']} more " . ($hcci['left'] === 1 ? 'job' : 'jobs') . ' today. An arrest makes people talk, and more so when it goes wrong.',
    } . '</p>';
}

function hcci_room(array $h, string $token): string
{
    global $db;
    $c = hcci();
    $on = MCC_HCCI[$c['grade']] ?? null;
    $o = "<section id='hcci'><h4>Harrow City Central Intelligence</h4>" . ($on === null ? '<p>There is no such thing yet, and when there is, that is still what you say. They find out who is plotting against you, and they bring them in.</p>'
        : "<p class='hx-big'><b>{$c['left']}</b> of {$on[2]} jobs left today</p><p>{$on[0]}. They find a name {$on[3]} times in a hundred and bring somebody in about {$on[4]}, for {$on[5]} hours. " . number_format($c['named']) . ' named, ' . number_format($c['held']) . ' held, ' . number_format($c['lost']) . ' that went wrong.</p>') . '</section>';
    $p = harrow_plot();
    if ($p !== null) {
        $o .= "<section><h4>What they are on</h4><p>There is a plot, and " . count(harrow_plot_in($p)) . " are in it. <a href='staff_harrow.php#plot'>Go and see to them</a></p></section>";
    } elseif ($c['grade'] >= 2) {
        $next = harrow_plot_pick((int)$db->value('SELECT MAX(`id`) FROM `v4_harrow_plots`', [], 0) + 1, $h['rate']);
        $o .= '<section><h4>Who would be next</h4>' . (!$next ? '<p>Nobody they know of.</p>' : '<p>If there were a plot tonight, these would be in it. A present from the strongbox now is cheaper than one later.</p><ul class="hx-heads">'
            . implode('', array_map(fn (array $m): string => '<li><div><b>' . harrow_room_name(['kind' => $m['k'] === 'gang' ? 'gang' : 'man', 'id' => $m['id'], 'name' => $m['name']]) . '</b><span>' . e(city_name($m['city']) . ', ' . ['don' => 'Don', 'gang' => 'a gang', 'man' => 'has money put by'][$m['k']]) . '.</span></div></li>', $next)) . '</ul>') . '</section>';
    }
    $to = MCC_HCCI[$c['grade'] + 1] ?? null;
    if ($to !== null) {
        $o .= '<section><h4>' . ($on === null ? 'Open it' : 'Make it bigger') . "</h4><p>{$to[0]}: {$to[2]} jobs a day, a name {$to[3]} times in a hundred, an arrest {$to[4]}, and {$to[5]} hours in a cell. The names in a new plot come sooner by themselves" . ($c['grade'] === 1 ? ', and they can tell you who would be in the next one' : '') . '.</p>'
            . ($h['vault'] >= $to[1] ? harrow_room_form('hcci', '<button>' . ($on === null ? 'Open it' : 'Pay for it') . ', ' . money_formatter($to[1]) . '</button>', ['do' => 'hcci', 'grade' => $c['grade'] + 1], $token) : '<p>It takes ' . money_formatter($to[1]) . ', and there is not that much downstairs.</p>') . '</section>';
    }
    $rows = $db->all("SELECT `at`, `line` FROM `v4_harrow_log` WHERE `kind` = 'hcci' ORDER BY `id` DESC LIMIT 12");
    return $o . ($rows ? "<section class='hx-gone'><h4>Their file</h4>" . harrow_room_lines($rows) . '</section>' : '');
}
