<?php
declare(strict_types=1);

/**
 * LMCodes: the control room and the field (control.php). Running the city's piece of the network, and mending it.
 *
 * One shift a day at the desk and one in the van, each for a tenth of a bar of energy. What they are is played on the server, a move at a time:
 *
 *   the desk    ControlDesk.php    an hour at fifty hertz
 *   black start ControlBlack.php   everything off, and one hillside to begin from. Rare
 *   a fault     ControlFault.php   a dark street, a van, and which length of cable to dig up
 *   switching   ControlSwitch.php  making something dead so that people can touch it, and back again
 *
 * The same four can be practised for nothing, as often as anybody likes: no pay, no points, no story.
 *
 * WHAT IS KEPT WHERE. Everything about a shift, what is going to happen included, is in the player's row (v4_control.shift). The page shows what somebody in that chair
 * would see. Every move carries `seq`, so a press counts once however many times it is sent. Scores are worked out here when it is over.
 *
 * THE LADDER. Points for each shift by how it went, and some good ones of both kinds, make a rank (MCC_CONTROL_RANKS). A rank opens harder hours and larger
 * switches, and pays a little more. Nobody is ever moved down. Somebody who puts a crew in danger loses the right to switch until they have done one practice job without
 * a fault in it.
 *
 * MONEY. tools/dev/control_sim.php. A shift done well pays about 1.6% of an ordinary day at the bottom of the ladder and 2.1% at the top, done badly 0.6%, and MCC_CONTROL_MOST
 * is the most there can be. Paid from level MCC_CONTROL_FROM: tools/dev/income.php has no room below it. Two a day cost a fifth of a bar of energy, which would have gone to the gym or the streets, and ten minutes.
 */
const MCC_CONTROL_FROM = 12;               // the level from which it is paid work. Before that anybody may practise
const MCC_CONTROL_DAY = 1;                 // shifts of each kind in a day
const MCC_CONTROL_ENERGY = 10;             // percent of a full bar for each
const MCC_CONTROL_PAY = [0.5, 1.1];        // percent of an ordinary day: for turning up, and what a perfect score adds
const MCC_CONTROL_STEP = 0.05;             // more for each rank
const MCC_CONTROL_BIG = 1.25;              // times that, for a storm night or a black start
const MCC_CONTROL_MOST = 2.6;              // percent of an ordinary day, whatever else is said
const MCC_CONTROL_GRADES = ['clean' => 85, 'steady' => 70, 'ragged' => 45, 'rough' => 0];
const MCC_CONTROL_POINTS = ['clean' => 3, 'steady' => 2, 'ragged' => 1, 'rough' => 0, 'dark' => 0];
/** name, points, good shifts at the desk, good jobs in the field, what it opens, what they say as you get it. */
const MCC_CONTROL_RANKS = [
    ['Trainee', 0, 0, 0, 'Short hours at the desk, easy streets, and an oil change, with somebody standing behind you.', ''],
    ['Second Engineer', 6, 1, 1, 'Four more kinds of hour, whole ones from now on. 33 kV: breakers and overhead lines.', 'Maureen gives you a chair of your own. It squeaks. The last three people who had it are all doing very well.'],
    ['Authorised Person', 18, 3, 3, 'Hard frosts, and the halls full of machines. Streets where not every flag can be believed.', 'There is a card with your face on it. Noor signs it on the back. It is the only autograph that you will ever need.'],
    ['Desk Engineer', 38, 7, 7, 'Storm nights.', 'Somebody takes the word "trainee" off your locker. Under it is the word "trainee", from the one before you.'],
    ['Senior Authorised Person', 70, 13, 13, '132 kV: the big bars at Marketgate.', 'Noor hands you a key that you did not know there was. It is quite an ordinary key. Half the city is behind it.'],
    ['Shift Engineer', 115, 22, 22, 'Black start.', 'Maureen shows you the drawer with the candles in it. "You will not need them," she says. "That is why you had better know where they are."'],
    ['Shift Lead', 180, 34, 34, 'You write the sheet: any hour you like, whenever you like.', 'They paint your name on the door of the control room. The painter gets it right first time. Nobody can remember that happening.'],
];

function control_crew(): array
{
    static $all = null;
    return $all ??= require dirname(__DIR__) . '/control/crew.php';
}

function control_words(string $key): array
{
    static $all = null;
    $all ??= require dirname(__DIR__) . '/control/words.php';
    return $all[$key] ?? [];
}

/** A line of the game's own words as HTML: quotes curled, and names that have their own &rsquo; in them left alone. */
function control_html(string $text): string
{
    return (string)preg_replace('/&amp;([a-z]+;)/', '&$1', souls_e($text));
}

/** One of the lines for a key, the $n-th in turn, filled in. */
function control_line(array $lines, int $n, array $with = []): string
{
    if (!$lines) {
        return '';
    }
    $put = [];
    foreach ($with as $k => $v) {
        $put['{' . $k . '}'] = is_int($v) || is_float($v) ? number_format($v) : (string)$v;
    }
    $line = $lines[$n % count($lines)];
    if (isset($put['{about}'])) {                                       // where a name begins a sentence it has a capital
        $line = (string)preg_replace_callback('/([.?!]"? "?)\{about\}/', fn (array $m): string => $m[1] . ucfirst($put['{about}']), $line);
    }
    return ucfirst(strtr($line, $put));
}

// ---- the player

function control_pack(array $what): string
{
    return $what === [] ? '' : json_encode($what, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
}

function control_row(int $userid, bool $lock = false): array
{
    global $db;
    $today = date('Y-m-d');
    if ($lock) {
        $db->run("INSERT IGNORE INTO `v4_control` (`userid`, `day`, `shift`, `memo`) VALUES (?, ?, '', '')", [$userid, $today]);
    }
    $r = $db->row('SELECT * FROM `v4_control` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]) ?? ['day' => $today, 'shift' => '', 'memo' => ''];
    foreach (['desk', 'van', 'seq', 'points', 'grade', 'desks', 'vans', 'clean_desk', 'clean_van', 'earned'] as $k) {
        $r[$k] = (int)($r[$k] ?? 0);
    }
    foreach (['shift', 'memo'] as $k) {
        $r[$k] = json_decode((string)$r[$k], true) ?: [];
    }
    if ($r['day'] !== $today) {
        [$r['day'], $r['desk'], $r['van']] = [$today, 0, 0];
    }
    $r['grade'] = min(count(MCC_CONTROL_RANKS) - 1, $r['grade']);
    if ($r['shift'] && !control_whole($r['shift'])) {                  // kept by an older version, or half of one
        $r['shift'] = [];
    }
    return $r;
}

/** Whether a stored shift can be gone on with. */
function control_whole(array $s): bool
{
    $need = ['desk' => ['hour', 'u', 't', 'dem'], 'black' => ['live', 'size', 'down'], 'fault' => ['st', 'legs', 'bad'], 'switch' => ['job', 'on', 'stage']][$s['is'] ?? ''] ?? null;
    return $need !== null && array_diff($need, array_keys($s)) === [] && isset($s['with'], control_crew()[$s['with']]) && ($s['is'] !== 'desk' || isset(desk_hours()[$s['hour']])) && ($s['is'] !== 'switch' || isset(switch_jobs()[$s['job']]));
}

/** Do something to the player's row, once. $work(array $me, array &$c) gives an array, or a string that says why not. */
function control_with(int $userid, int $seq, callable $work): array|string
{
    global $db;
    try {
        return $db->transaction(function () use ($db, $userid, $seq, $work): array {
            $me = $db->row('SELECT * FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
            $c = control_row($userid, true);
            if ($c['seq'] !== $seq) {
                throw new DomainException('That moment has passed. This is how things stand now.');
            }
            if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
                throw new DomainException('You are going nowhere.');
            }
            $out = $work($me, $c);
            if (is_string($out)) {
                throw new DomainException($out);
            }
            $c['seq']++;
            $set = ['day' => $c['day'], 'shift' => control_pack($c['shift']), 'memo' => control_pack($c['memo'])];
            foreach (['desk', 'van', 'seq', 'points', 'grade', 'desks', 'vans', 'clean_desk', 'clean_van', 'earned'] as $k) {
                $set[$k] = $c[$k];
            }
            $db->exec('UPDATE `v4_control` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $userid]);
            return $out;
        });
    } catch (DomainException $e) {
        return $e->getMessage();
    }
}

function control_energy(int $max): int
{
    return max(1, (int)ceil($max * MCC_CONTROL_ENERGY / 100));
}

function control_grade(int $score, bool $dark): string
{
    if ($dark) {
        return 'dark';
    }
    foreach (MCC_CONTROL_GRADES as $name => $from) {
        if ($score >= $from) {
            return $name;
        }
    }
    return 'rough';
}

/** The pay for a shift, in dollars. */
function control_pay(int $score, int $rank, bool $big, int $level): int
{
    $percent = (MCC_CONTROL_PAY[0] + MCC_CONTROL_PAY[1] * max(0, min(100, $score)) / 100) * (1 + MCC_CONTROL_STEP * $rank) * ($big ? MCC_CONTROL_BIG : 1);
    return max(10, (int)round(phone_day($level) * min(MCC_CONTROL_MOST, $percent) / 100 / 5) * 5);
}

// ---- the sheet

/** The hours a rank may sit through. */
function control_hours(int $rank): array
{
    return array_keys(array_filter(desk_hours(), fn (array $h): bool => $h['rank'] <= $rank));
}

function control_jobs(int $rank): array
{
    return array_keys(array_filter(switch_jobs(), fn (array $j): bool => $j['rank'] <= $rank));
}

/**
 * What is on the sheet for a player: ['desk' => ['is', 'hour', 'with'], 'van' => ['job', 'with']]. The same however often it is looked at, until the shift is done.
 * Big nights come after so many ordinary ones, and a real storm over the city brings one forward.
 */
function control_sheet(int $userid, array $c, bool $storm = false): array
{
    $m = $c['memo'];
    $roll = fn (string $of, int $n): int => $n < 1 ? 0 : crc32("{$userid}|{$of}|" . ($of[0] === 'd' ? $c['desks'] : $c['vans'])) % $n;
    $desk = ['is' => 'desk', 'hour' => '', 'big' => false];
    $since = $c['desks'] - (int)($m['big'] ?? 0);
    if ($c['grade'] >= 5 && $c['desks'] - (int)($m['black'] ?? 0) >= 14) {
        $desk = ['is' => 'black', 'hour' => 'black', 'big' => true];
    } elseif ($c['grade'] >= 3 && $since >= ($storm ? 2 : 6)) {
        $desk = ['is' => 'desk', 'hour' => 'storm', 'big' => true];
    } else {
        $all = array_values(array_filter(control_hours($c['grade']), fn (string $h): bool => !(desk_hours()[$h]['big'] ?? false)));
        $new = array_values(array_diff($all, $m['hours'] ?? [])) ?: $all;
        $desk['hour'] = $c['desks'] === 0 ? 'tea' : $new[$roll('dh', count($new))];
    }
    $jobs = control_jobs($c['grade']);
    $new = array_values(array_diff($jobs, $m['jobs'] ?? [])) ?: $jobs;
    $crew = fn (string $where): array => array_keys(array_filter(control_crew(), fn (array $p): bool => $p['where'] === $where));
    $pick = fn (array $of, int $n): string => $of[$n % count($of)];
    return ['desk' => $desk + ['with' => $pick($crew('desk'), $c['desks'])], 'van' => ['job' => $new[$roll('vj', count($new))], 'with' => $pick($crew('van'), $c['vans'])]];
}

/** What a player may begin: 'desk', 'fault', 'switch', or for practice also 'hour' names, 'black' and job names. */
function control_choices(array $c): array
{
    $out = array_merge(control_hours($c['grade']), control_jobs($c['grade']), ['fault']);
    return $c['grade'] >= 5 ? [...$out, 'black'] : $out;
}

/** The names on the street doors. */
const MCC_CONTROL_STREETS = ['Lantern Row', 'Cooper Street', 'Pinfold', 'Saint Agnes', 'Ropewalk', 'Bakehouse Yard', 'Tallow Lane', 'Gas Cottages', 'Canal Bridge', 'Old Post Office', 'Weighbridge', 'Swan Steps', 'Glover&rsquo;s End', 'Fish Hill', 'Bellfounders', 'The Almshouses', 'Pepper Alley', 'Dyers&rsquo; Green'];

/** Begin. $what is 'desk', 'fault' or 'switch' for a paid shift; for practice, one of control_choices(). $hour: what a shift lead has written on the sheet. Null, or why not. */
function control_start(int $userid, int $seq, string $what, bool $practice, string $hour = ''): ?string
{
    $storm = !$practice && $what === 'desk' && (weather_at(weather_city_of($userid))['as'] ?? '') === 'storm';
    $r = control_with($userid, $seq, function (array $me, array &$c) use ($userid, $what, $practice, $hour, $storm): array|string {
        if ($c['shift'] && !$c['shift']['over']) {
            return 'One thing at a time. You have not finished the last.';
        }
        $rnd = fn (int $a, int $b): int => random_int($a, $b);
        $sheet = control_sheet($userid, $c, $storm);
        if ($practice) {
            if (!in_array($what, control_choices($c), true)) {
                return 'That is not one that you may touch yet.';
            }
            $s = control_make($what, $c['grade'], $rnd);
            $with = array_keys(array_filter(control_crew(), fn (array $p): bool => $p['where'] === (in_array($s['is'], ['desk', 'black'], true) ? 'desk' : 'van')));
            $s['with'] = $with[random_int(0, count($with) - 1)];
        } else {
            $kind = $what === 'desk' ? 'desk' : (in_array($what, ['fault', 'switch'], true) ? 'van' : '');
            if ($kind === '') {
                return 'There is nothing like that on the sheet.';
            }
            if ((int)$me['level'] < MCC_CONTROL_FROM) {
                return 'They do not pay anybody below level ' . MCC_CONTROL_FROM . '. You may practise.';
            }
            if ($c[$kind] >= MCC_CONTROL_DAY) {
                return $kind === 'desk' ? 'Somebody else has the desk until tomorrow.' : 'The van is out until tomorrow.';
            }
            if ($what === 'switch' && isset($c['memo']['held'])) {
                return 'You may not switch until you have done one practice job with nothing wrong in it. Noor has your card.';
            }
            if (!bar_spend($userid, 'energy', control_energy((int)$me['maxenergy']))) {
                return 'You have not the energy for it. This is not work to do half asleep.';
            }
            $pick = $what === 'desk' ? $sheet['desk']['hour'] : ($what === 'switch' ? $sheet['van']['job'] : 'fault');
            if ($what === 'desk' && $hour !== '' && $c['grade'] >= count(MCC_CONTROL_RANKS) - 1 && !$sheet['desk']['big'] && in_array($hour, control_hours($c['grade']), true) && !(desk_hours()[$hour]['big'] ?? false)) {
                $pick = $hour;
            }
            $s = control_make($pick, $c['grade'], $rnd);
            $s['with'] = $sheet[$kind]['with'];
            $s['big'] = $kind === 'desk' && $sheet['desk']['big'];
            $c[$kind]++;
        }
        $s['practice'] = $practice;
        $s['level'] = (int)$me['level'];
        $s['rank'] = $c['grade'];
        $s['first'] = !$practice && $c['desks'] + $c['vans'] < 2;
        $s['log'] = [];
        $s['help'] = null;
        $c['shift'] = $s;
        unset($c['memo']['talk']);
        return [];
    });
    return is_string($r) ? $r : null;
}

/** A fresh shift by its name, with what somebody who knows it would make of it, to measure by. */
function control_make(string $what, int $rank, callable $rnd): array
{
    if ($what === 'fault') {
        $s = fault_new(min(3, $rank), MCC_CONTROL_STREETS, $rnd);
        return $s + ['par' => fault_par($s)['lost']];
    }
    if ($what === 'black') {
        $s = black_new($rnd);
        return $s + ['par' => black_par($s)['lit']];
    }
    if (isset(switch_jobs()[$what])) {
        return switch_new($what, $rnd) + ['par' => 0];
    }
    $s = desk_new($what, $rank > 0 ? 12 : 8, $rnd);
    return $s + ['par' => round(desk_par($s)['cost'], 2)];
}

/** What a shift is on the books as. */
function control_what(array $s): string
{
    return ['desk' => $s['hour'] ?? '', 'black' => 'black', 'fault' => 'fault', 'switch' => $s['job'] ?? ''][$s['is']];
}

/** One move in whatever is being played. $act and $from are as they came from the browser. Null, or why not. */
function control_act(int $userid, int $seq, string $act, array $from): ?string
{
    $after = null;
    $r = control_with($userid, $seq, function (array $me, array &$c) use ($userid, $act, $from, &$after): array|string {
        $after = null;
        $s = $c['shift'];
        if (!$s || $s['over']) {
            return 'There is nothing going on.';
        }
        $n = count($s['log']);
        $rnd = fn (int $a, int $b): int => random_int($a, $b);
        if ($act === 'ask') {
            $why = control_ask($s, $c);
            if ($why !== null) {
                return $why;
            }
            $c['shift'] = $s;
            return [];
        }
        if ($act === 'stop') {                                         // walk out: it ends as it stands
            $s['over'] = true;
            $s['quit'] = true;
            $say = ['tone' => 'info', 'key' => 'stop'];
        } elseif ($s['is'] === 'desk') {
            [$s, $say] = desk_run($s, desk_orders($s, $from));
        } elseif ($s['is'] === 'black') {
            [$s, $say] = black_move($s, $act, $rnd);
        } elseif ($s['is'] === 'fault') {
            [$s, $say] = fault_do($s, $act);
        } elseif ($act === 'plan') {
            [$s, $say] = switch_plan($s, array_filter((array)($from['points'] ?? []), 'is_string'));
        } else {
            [$s, $say] = switch_do($s, $act);
        }
        if ($say === null) {
            return 'That cannot be done from here.';
        }
        $s['help'] = in_array($s['is'], ['black', 'switch'], true) ? null : $s['help'];
        $s['log'][] = control_note($s, $say, ($c['desks'] + $c['vans']) * 7 + $n);
        if (count($s['log']) > 60) {
            $s['log'] = array_slice($s['log'], -60);
        }
        if ($s['over']) {
            $after = control_end($userid, $me, $c, $s);
        }
        $c['shift'] = $s;
        return [];
    });
    if (is_string($r)) {
        return $r;
    }
    if ($after !== null) {
        control_told($userid, $after);
    }
    return null;
}

/** What is written down about a move: the words are chosen once, so that a page looked at again says the same. */
function control_note(array $s, array $say, int $n): array
{
    if ($s['is'] === 'desk' && !isset($say['key'])) {
        $out = [];
        $e = $s['f'] - 50;
        $wide = max(array_map(fn (float $f): float => abs($f - 50), $s['trace'] ?: [50.0]));
        $event = $say['event'];
        $about = ['mw' => (int)round($event['mw'] ?? 0), 'n' => $say['stage'], 'homes' => (int)round($s['shed'] * MCC_DESK_HOMES / 100) * 100];
        $key = isset($say['black']) ? 'blackout' : ($event ? $event['kind'] : ($wide > 0.5 ? 'wild' : (abs($e) < 0.06 && $wide < 0.14 ? 'level' : (abs($e) < 0.13 && $wide < 0.2 ? 'fair' : ($e < 0 ? 'low' : 'high')))));
        $out[] = control_line(control_words($key), $event ? $event['line'] + $n : $n, $about);
        if ($say['stage'] > 0 && !isset($say['black'])) {
            $out[] = control_line(control_words('relay'), $n, ['n' => ucfirst([1 => 'one', 'two', 'three', 'four', 'five', 'six', 'seven'][$say['stage']])] + $about);
        }
        if ($say['pumps']) {
            $out[] = control_line(control_words('pumps'), $n);
        }
        if (isset($say['gust'])) {
            $out[] = control_line(control_words('gustoff'), $n);
        }
        return ['key' => $key, 'tone' => $event || $say['stage'] || in_array($key, ['wild', 'blackout'], true) ? 'lose' : ($key === 'level' ? 'win' : 'info'), 'text' => implode(' ', $out), 'f' => round($s['f'], 3), 'at' => $s['t']];
    }
    if ($say['key'] === 'stop') {
        return ['key' => 'stop', 'tone' => 'info', 'text' => 'You hand it over as it stands.'];
    }
    $with = ['about' => $say['about'] ?? '', 'mw' => $say['mw'] ?? 0, 'homes' => $say['homes'] ?? 0, 'n' => $say['set'] ?? 0];
    $out = [];
    if ($s['is'] === 'switch') {
        $large = in_array($say['key'], ['arc', 'onearth', 'onmen', 'earthlive', 'worklive', 'noearth', 'nogate', 'bare'], true);
        $out[] = control_line(control_words(($large ? 'z_' : 's_') . $say['key']), $n, $with);
        if ($say['key'] === 'permit') {
            $out[] = switch_jobs()[$s['job']]['does'];
        }
        foreach ($say['slip'] ?? [] as $x) {
            $out[] = control_line(control_words("x_{$x}"), $n, $with);
        }
        if (in_array($s['end'] ?? '', ['late', 'gaveup'], true)) {
            $out[] = control_line(control_words('z_' . $s['end']), $n);
        }
        return ['key' => $say['key'], 'tone' => isset($say['slip']) && $say['tone'] !== 'lose' ? 'info' : $say['tone'], 'text' => trim(implode(' ', $out)), 'slip' => isset($say['slip']) || $large];
    }
    if ($s['is'] === 'black') {
        $out[] = control_line(control_words('b_' . $say['key']), $n, $with);
        if (isset($say['set'])) {
            $out[] = control_line(control_words('b_set'), $n, $with);
        }
        if (isset($say['idle'])) {
            $out[] = control_line(control_words('b_idle'), $n);
        }
        if (isset($say['dry'])) {
            $out[] = control_line(control_words('b_dry'), $n, ['about' => MCC_BLACK_BLOCKS[$say['dry']][1]]);
        }
        return ['key' => $say['key'], 'tone' => isset($say['dry']) ? 'lose' : $say['tone'], 'text' => implode(' ', $out)];
    }
    return ['key' => $say['key'], 'tone' => $say['tone'], 'text' => control_line(control_words('f_' . $say['key']), $n, $with), 'min' => $say['min'] ?? 0];
}

/** What a finished shift came to, whatever it was. */
function control_score(array $s): array
{
    $r = match ($s['is']) {
        'desk' => desk_score($s, (float)$s['par']), 'black' => black_score($s, (float)$s['par']), 'fault' => fault_score($s, (float)$s['par']), default => switch_score($s),
    };
    if (isset($s['quit'])) {
        $r['score'] = min(10, $r['score']);
        $r['black'] = false;
    }
    $r['score'] = max(0, min(100, $r['score']));
    return $r;
}

/** The end of a shift, inside the transaction: pay, points, the ladder, the crew. Returns what is to be told about it afterwards. */
function control_end(int $userid, array $me, array &$c, array &$s): array
{
    global $db;
    $r = control_score($s);
    $dark = $r['black'] || (($s['end'] ?? '') === 'worklive');
    $grade = control_grade($r['score'], $dark);
    $kind = in_array($s['is'], ['desk', 'black'], true) ? 'desk' : 'van';
    $n = $c['desks'] + $c['vans'];
    $words = control_words('end_' . $s['is']);
    $s['end_at'] = time();
    $s['result'] = $r + ['grade' => $grade, 'pay' => 0, 'points' => 0, 'up' => 0, 'text' => isset($s['quit']) ? 'You got up in the middle. Somebody else sat down in it. It is the one thing that nobody in here does.' : control_line($words[$grade] ?? $words['rough'], $n)];
    if ($s['is'] === 'switch' && ($s['end'] ?? '') === 'done') {
        $s['result']['text'] = switch_jobs()[$s['job']]['ends'] . ' ' . $s['result']['text'];
    }
    if ($s['practice']) {
        if ($s['is'] === 'switch' && $r['score'] >= 85 && isset($c['memo']['held'])) {
            unset($c['memo']['held']);
            $s['result']['freed'] = true;
        }
        return ['practice' => true];
    }
    $pay = control_pay($r['score'], $s['rank'], !empty($s['big']), $s['level']);
    if ($grade === 'dark' || isset($s['quit'])) {
        $pay = 0;
    }
    if ($pay > 0) {
        wallet_give($userid, 'money', $pay);
    }
    $points = MCC_CONTROL_POINTS[$grade] + (!empty($s['big']) && $r['score'] >= 70 ? 2 : 0);
    $c['points'] += $points;
    $c['earned'] += $pay;
    $c[$kind . 's']++;
    if ($r['score'] >= 70) {
        $c['clean_' . $kind]++;
    }
    $m = &$c['memo'];
    if ($kind === 'desk') {
        $m['hours'] = array_slice([control_what($s), ...($m['hours'] ?? [])], 0, 2);
        if (!empty($s['big'])) {
            $m[$s['is'] === 'black' ? 'black' : 'big'] = $c['desks'];
        }
    } elseif ($s['is'] === 'switch') {
        $m['jobs'] = array_slice([$s['job'], ...($m['jobs'] ?? [])], 0, 1);
        if ($s['large'] > 0) {
            $m['held'] = 1;
        }
    }
    $s['result']['pay'] = $pay;
    $s['result']['points'] = $points;
    // one step up the ladder at a time
    $next = MCC_CONTROL_RANKS[$c['grade'] + 1] ?? null;
    if ($next !== null && $c['points'] >= $next[1] && $c['clean_desk'] >= $next[2] && $c['clean_van'] >= $next[3]) {
        $c['grade']++;
        $s['result']['up'] = $c['grade'];
    }
    // hurt
    if (($s['hurt'] ?? 0) > 0) {
        $hp = min(max(0, (int)$me['hp'] - 1), (int)ceil((int)$me['maxhp'] * ($s['hurt'] > 1 ? 30 : 10) / 100));
        $ward = $s['hurt'] > 1 ? 12 : 0;
        $db->exec('UPDATE `users` SET `hp` = `hp` - ? WHERE `userid` = ?', [$hp, $userid]);
        if ($ward > 0) {
            $db->exec('UPDATE `users` SET `hospital` = GREATEST(`hospital`, ?), `hospreason` = ? WHERE `userid` = ?', [$ward, 'Closed a switch that wanted leaving open', $userid]);
        }
        $s['result']['hp'] = $hp;
        $s['result']['ward'] = $ward;
    }
    // a word with somebody afterwards
    $known = $m['crew'][$s['with']] ?? [0, 0];                         // [how it sits with them, parts told]
    $m['crew'][$s['with']] = $known;
    $m['talk'] = ['who' => $s['with'], 'part' => $known[1], 'n' => $n, 'said' => null];
    $db->insert('v4_control_log', ['userid' => $userid, 'kind' => $s['is'], 'what' => control_what($s), 'score' => $r['score'], 'pay' => $pay, 'at' => time()]);
    return ['practice' => false, 'is' => $s['is'], 'grade' => $grade, 'score' => $r['score'], 'up' => $s['result']['up'], 'big' => !empty($s['big'])];
}

/** What other parts of the game hear of it, once it is written down. */
function control_told(int $userid, array $after): void
{
    if ($after['practice']) {
        return;
    }
    if ($after['score'] >= 70 && function_exists('grid_deed')) {
        grid_deed($userid, in_array($after['is'], ['desk'], true) ? 'balanced' : 'restored', $after['score'] >= 85 ? 2 : 1);
    }
    if ($after['up'] >= 3) {
        wire_post('event', $userid, 'was made ' . MCC_CONTROL_RANKS[$after['up']][0] . ' at the control room');
    } elseif ($after['is'] === 'black' && $after['score'] >= 85) {
        wire_post('event', $userid, 'brought a dead network back from one hillside, hospitals first');
    } elseif ($after['big'] && $after['is'] === 'desk' && $after['score'] >= 85) {
        wire_post('event', $userid, 'sat out a storm night at the control room, and hardly a lamp blinked');
    }
}

// ---- the crew

/** What somebody gives for having been listened to: one word of help in a shift, from 4. */
const MCC_CONTROL_TRUST = 4;

/** Ask whoever is on with you. Changes the shift. Null, or why not. */
function control_ask(array &$s, array $c): ?string
{
    if ($s['practice'] || isset($s['asked_crew'])) {
        return isset($s['asked_crew']) ? 'They have told you what they know.' : 'You are practising. Nobody is going to tell you.';
    }
    if (($c['memo']['crew'][$s['with']][0] ?? 0) < MCC_CONTROL_TRUST) {
        return 'They do not know you well enough to stick their neck out.';
    }
    $p = control_crew()[$s['with']];
    $with = ['who' => $p['first'], 'about' => '', 'side' => '', 'next' => ''];
    if ($s['is'] === 'desk') {
        for ($i = $s['t']; $i <= min($s['steps'], $s['t'] + 5); $i++) {
            $s['off'][$i] = [0, 0];
        }
    } elseif ($s['is'] === 'fault') {
        $half = max(1, intdiv($s['open'], 2));
        $with['side'] = $s['bad'] < $half ? 'before' : 'past';
        $with['about'] = $s['st'][$half]['name'];
        $s['told'][] = $s['bad'] < $half ? [0, $half, true] : [$half, $s['open'], true];
    } elseif ($s['is'] === 'black') {
        $k = black_machine($s);
        $with['next'] = str_starts_with($k, 'dial') ? 'The one that is creeping up on twelve from the left' : ($k === 'wait' ? 'Nothing. Wait' : (isset(MCC_BLACK_BLOCKS[$k]) ? MCC_BLACK_BLOCKS[$k][1] : MCC_BLACK_PLACES[MCC_BLACK_LINES[$k][0]][0] . ' to ' . MCC_BLACK_PLACES[MCC_BLACK_LINES[$k][1]][0]));
    } else {
        $with['next'] = switch_hint($s);
    }
    $s['asked_crew'] = 1;
    $s['help'] = control_line(control_words('help_' . $s['is']), 0, $with);
    return null;
}

/** The first thing that is still wanting, for somebody who has asked. */
function switch_hint(array $s): string
{
    $j = switch_job($s);
    if ($s['stage'] === 'plan') {
        return 'Go round the job with your finger, and stop at everything that could come in at it. That is ' . count($j['points']) . ' things';
    }
    if ($s['worked']) {
        return $s['permit'] ? 'Get their signature before you touch anything' : ($s['earth'] ? 'Your earth is still on' : ($s['lock'] ? 'Take your locks off, and count them' : 'Gates first, and the breaker last'));
    }
    if (!$s['asked']) {
        return 'Ring the desk before you touch a handle';
    }
    foreach ($j['points'] as $p) {
        if ($s['on'][$p]) {
            return "You have still to open {$j['dev'][$p][0]}. Look at what is going through it first";
        }
    }
    foreach ($j['points'] as $p) {
        if (!isset($s['lock'][$p])) {
            return "There is no lock on {$j['dev'][$p][0]}";
        }
    }
    foreach ($j['work'] as $n) {
        if (!isset($s['earth'][$n])) {
            return 'Try the tester, prove it dead, try the tester again, and earth it. In that order';
        }
    }
    return 'I would put my hand on that. Give them the permit';
}

/** Answer whoever was talking, once. */
function control_answer(int $userid, int $seq, int $pick): ?string
{
    $r = control_with($userid, $seq, function (array $me, array &$c) use ($pick): array|string {
        $t = $c['memo']['talk'] ?? null;
        $p = control_crew()[$t['who'] ?? ''] ?? null;
        $part = $p['parts'][$t['part'] ?? -1] ?? null;
        if ($part === null || $t['said'] !== null || !isset($part[$pick + 1])) {
            return 'They have gone to get their coat.';
        }
        [$trust, $told] = $c['memo']['crew'][$t['who']] ?? [0, 0];
        if ($told !== $t['part']) {
            return 'You have had that conversation.';
        }
        $c['memo']['crew'][$t['who']] = [min(10, $trust + $part[$pick + 1][1]), $told + 1];
        $c['memo']['talk']['said'] = $pick;
        return [];
    });
    return is_string($r) ? $r : null;
}

// ---- the board in the mess room

/** The best of the last seven days: [kind => [[userid, username, score, what], ...]]. */
function control_board(): array
{
    global $db;
    $out = ['desk' => [], 'van' => []];
    // added up out of the key `lately` before anybody's name is looked for, and five of each side, however many there are at a hundred on the other
    foreach ($db->all("SELECT `userid`, `username`, `score`, `side` FROM (SELECT `b`.`userid`, `u`.`username`, `b`.`score`, `b`.`side`, ROW_NUMBER() OVER (PARTITION BY `b`.`side` ORDER BY `b`.`score` DESC, `b`.`userid`) AS `place`
        FROM (SELECT `userid`, IF(`kind` IN ('desk', 'black'), 'desk', 'van') AS `side`, MAX(`score`) AS `score` FROM `v4_control_log` WHERE `at` > ? GROUP BY `userid`, `side`) AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid`) AS `t`
        WHERE `place` <= 5 ORDER BY `side`, `place`", [time() - 7 * 86400]) as $r) {
        $out[$r['side']][] = $r;
    }
    return $out;
}
