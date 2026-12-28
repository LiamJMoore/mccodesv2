<?php
declare(strict_types=1);

/**
 * LMCodes: what a machine of a player's own says when it is asked about them. Loaded by mate.php alone.
 *
 * Every figure is read from the game when it is asked for, by the same functions the pages use. Nothing here changes anything, and nothing here says what
 * the player could not have looked up: their own rows, and of anybody else what the page for it shows to everybody.
 *
 * mate_know() finds the function for a question. Each takes $x (see mate_answer() in say.php) and gives
 *   say    HTML, the answer          go     [[address, words], ...], the doors
 *   mood   how the face takes it     pool   which of its own lines the machine may open with (lines.php), '' for none
 *   why    HTML, for "why?"          then   [ask, ...] offered next          offer  the ask that "yes" means
 *   list   HTML of each, where there is more to say: "what else?" gives the next      keep   [what "it" is from now on]
 */

/** Money, in bold: it is what they came for. */
function mate_m(int|float|string $n): string
{
    return '<b>' . money_formatter((int)$n) . '</b>';
}

function mate_n(int|float|string $n, string $one = '', string $many = ''): string
{
    return '<b>' . number_format((int)$n) . '</b>' . ($one === '' ? '' : ' ' . ((int)$n === 1 ? $one : ($many !== '' ? $many : $one . 's')));
}

/** So long from now: "in 1 hour 20 minutes". */
function mate_in(int $at, ?int $now = null): string
{
    $s = max(0, $at - ($now ?? time()));
    if ($s < 60) {
        return 'in under a minute';
    }
    $m = (int)ceil($s / 60);
    if ($m < 60) {
        return 'in ' . $m . ' minute' . ($m === 1 ? '' : 's');
    }
    if ($s < 36 * 3600) {
        $h = intdiv($m, 60);
        $m %= 60;
        return 'in ' . $h . ' hour' . ($h === 1 ? '' : 's') . ($m > 0 && $h < 10 ? ' ' . $m . ' minute' . ($m === 1 ? '' : 's') : '');
    }
    $d = (int)round($s / 86400);
    return "in {$d} days";
}

/** The first letter in small, unless it begins a name. */
function mate_lc(string $s): string
{
    return preg_match('/^(You|Your|A|An|The|There|It|They|Somebody|Nobody|Nothing|One|Two|Three|Buy|Take|Sell|Look|Go|Win|Do|Claim|Collect|Pay|Feed)\b/', $s) ? lcfirst($s) : $s;
}

/** A sentence, whatever it ended in. */
function mate_dot(string $s): string
{
    $s = rtrim($s);
    return $s === '' || preg_match('/[.!?"]$/', strip_tags($s)) ? $s : $s . '.';
}

function mate_list(array $of): string
{
    $last = array_pop($of);
    return $of === [] ? (string)$last : implode(', ', $of) . ' and ' . $last;
}

function mate_know(string $ask, array $x): ?array
{
    $fn = "mate_a_{$ask}";
    if (!function_exists($fn)) {
        return null;
    }
    $a = $fn($x);
    return $a === null ? null : $a + ['go' => [], 'mood' => 'calm', 'pool' => 'plain', 'why' => '', 'then' => [], 'offer' => '', 'list' => [], 'keep' => []];
}

/** Where a player is held, or null: ['jail' or 'hospital', minutes]. */
function mate_held(array $ir): ?array
{
    return (int)$ir['jail'] > 0 ? ['jail', (int)$ir['jail']] : ((int)$ir['hospital'] > 0 ? ['hospital', (int)$ir['hospital']] : null);
}

// ---- what to do

/** One line of what home shows, as speech. */
function mate_ready_say(array $l): string
{
    return '<b>' . mate_dot($l['title']) . '</b> ' . mate_dot((string)preg_replace('/<time[^>]*>.*?<\/time>/s', '', (string)($l['text'] ?? '')));
}

function mate_a_now(array $x): array
{
    $home = once('mate_home', fn (): array => ready_home($x['ir'], $x['now']));
    $all = array_values(array_filter([$home['lead'], ...$home['now']], fn (?array $l): bool => $l !== null && !str_starts_with($l['href'], 'mate.php')));
    $why = 'I look at what is ready, what runs out first and what pays, in the order your own home page does. I do not have a secret list. If I had, I would have told you by now.';
    if ($all === []) {
        $n = $home['next'][0] ?? null;
        return ['say' => 'There is nothing of yours waiting this minute.' . ($n === null ? '' : ' The next thing is this, ' . mate_in((int)$n['at'], $x['now']) . ': ' . mate_dot(mate_lc($n['title']))) . ' The city still has a story in it, and people on the streets who will talk.',
            'go' => [['story.php', 'The story'], ['streets.php', 'The streets']], 'pool' => 'nothing', 'then' => ['next', 'bored', 'earn'], 'why' => $why, 'offer' => 'bored'];
    }
    return ['say' => mate_ready_say($all[0]) . (count($all) > 1 ? ' ' . (count($all) === 2 ? 'There is one more after that.' : 'There are ' . (count($all) - 1) . ' more after that. Say "what else" and I will go on.') : ''),
        'go' => [[$all[0]['href'], html_entity_decode($all[0]['do'] ?? 'Go there', ENT_QUOTES, 'ISO-8859-1')]], 'mood' => 'pleased', 'pool' => 'todo', 'why' => $why,
        'list' => array_map(fn (array $l): array => [mate_ready_say($l), $l['href'], 'Go there'], array_slice($all, 1, 7)), 'then' => ['next', 'missing', 'train']];
}

function mate_a_next(array $x): array
{
    $c = array_slice(swift_clocks($x['id'], $x['now']), 0, 4);
    if ($c === []) {
        return ['say' => 'Nothing of yours is on a clock. Your bars are full, you are not held, and nothing is cooking.', 'pool' => 'nothing', 'then' => ['now', 'train', 'crime'], 'offer' => 'now'];
    }
    $first = $c[0];
    return ['say' => mate_dot($first['text']) . ' That will be <b>' . mate_in((int)$first['at'], $x['now']) . '</b>, about ' . ready_clock((int)$first['at'], $x['now']) . '.'
        . (count($c) > 1 ? ' After that: ' . mate_dot(mate_list(array_map(fn (array $k): string => rtrim(mate_lc((string)$k['text']), '.') . ' ' . mate_in((int)$k['at'], $x['now']), array_slice($c, 1)))) : ''),
        'go' => [[$first['url'], 'Open the page for it']], 'then' => ['now', 'energy', 'brave'], 'why' => 'Those are clocks the game itself runs. They do not go faster when watched. I have checked.'];
}

function mate_a_missing(array $x): array
{
    $ir = $x['ir'];
    $id = $x['id'];
    $out = [];
    $day = once('daily', fn (): array => daily_status($id, (int)$ir['level']));
    if (!$day['claimed']) {
        $out[] = ['Today\'s reward is not claimed. It is ' . mate_m($day['reward']['money']) . ($day['reward']['crystals'] > 0 ? ' and ' . mate_n($day['reward']['crystals']) . ' gold' : '') . ', for pressing a button.', 'daily.php', 'Claim it'];
    }
    $paid = array_filter(once('missions', fn (): array => missions_today($id, (int)$ir['level'])), fn (array $m): bool => (int)$m['claimed'] === 0 && (int)$m['progress'] >= (int)$m['target']);
    if ($paid !== []) {
        $out[] = [(count($paid) === 1 ? 'A mission is' : count($paid) . ' missions are') . ' done and nobody has been paid. That is ' . mate_m(array_sum(array_column($paid, 'reward'))) . '.', 'missions.php', 'Collect it'];
    }
    $n = season_waiting($id, once('season', fn (): array => season_status($id)));
    if ($n > 0) {
        $out[] = [mate_n($n, 'reward') . ' on the season pass, earned and not taken.', 'season.php', 'Take them'];
    }
    $rows = ability_rows($id);
    $points = (int)$ir['level'] - skill_spent($rows);
    if ($points > 0 && !skill_all($rows)) {
        $out[] = ['You have ' . mate_n($points, 'skill point') . ' unspent. They do nothing in a drawer.', 'skills.php', 'Spend them'];
    }
    if ((int)$ir['equip_primary'] === 0) {
        $out[] = ['You are fighting with your hands. A weapon in the bag does nothing until it is put on.', 'inventory.php', 'Open your bag'];
    } elseif ((int)$ir['equip_armor'] === 0) {
        $out[] = ['You have no armour on. Your shirt has let people down before.', 'inventory.php', 'Open your bag'];
    }
    if ((int)$ir['energy'] >= (int)$ir['maxenergy'] && mate_held($ir) === null) {
        $out[] = ['Your energy is full, so any more of it is falling on the floor.', 'gym.php', 'To the gym'];
    }
    if ((int)$ir['money'] >= max(5000, 2000 * (int)$ir['level'])) {
        $out[] = ['You have ' . mate_m((int)$ir['money']) . ' in your pocket. ' . ((int)$ir['bankmoney'] >= 0 ? 'The bank is over there and nobody can mug it.' : 'A bank account is ' . money_formatter(MCC_BANKS['bankmoney']['open']) . ', once.'), 'bank.php', 'The bank'];
    }
    $f = home_facts($ir);
    if ($f['pet'] !== null && $f['pet']['full'] < 30) {
        $out[] = ['Your pet has not been fed. It is ' . $f['pet']['full'] . '% full and looking at your shoes.', 'pet.php', 'Feed it'];
    }
    if ($f['investment'] !== null && $f['investment']['ready']) {
        $out[] = ['Your investment has matured and is standing about.', 'invest.php', 'Collect it'];
    }
    if ($f['loan'] !== null && $f['loan']['due'] < $x['now']) {
        $out[] = ['The loan shark is owed and it is past the day.', 'loanshark.php', 'Settle it'];
    }
    if ((int)$ir['gang'] === 0 && (int)$ir['level'] >= 5) {
        $out[] = ['You are not in a gang. Some people prefer it. Most of them are robbed more often.', 'gangcentral.php', 'Look at the gangs'];
    }
    if ($out === []) {
        return ['say' => 'Nothing. I looked at today\'s reward, your missions, the season, your points, your gear, your pocket and your debts. It is all in order.', 'mood' => 'pleased', 'pool' => 'good', 'then' => ['bored', 'saving', 'medal']];
    }
    $n = count($out);
    return ['say' => ($n === 1 ? 'One thing. ' : ucfirst(['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve'][$n]) . ' things. ') . implode(' ', array_column(array_slice($out, 0, 2), 0)) . ($n > 2 ? ' Say "what else" for the rest.' : ''),
        'go' => array_map(fn (array $o): array => [$o[1], $o[2]], array_slice($out, 0, 2)), 'list' => array_slice($out, 2), 'mood' => 'smug', 'pool' => 'warn', 'then' => ['now', 'bored'],
        'why' => 'I went through what is unclaimed, unspent, unworn, unfed and owed, in that order. It is the same list for everybody. Yours was just longer.'];
}

/** Things to do in the city, and the counter that knows whether they have been done. [page, what to say, level]. */
const MATE_TRY = [
    'travel' => ['monorail.php', 'You have never been to another city. There are others. Some of them have better weather.', 3], 'missions' => ['missions.php', 'You have not finished a mission. There are three a day, and they pay.', 1],
    'crafted' => ['craft.php', 'You have never made anything in the workshop. It smells of oil and somebody else\'s thumb.', 1], 'fights_won' => ['battletent.php', 'You have not won a fight. The battle tent keeps people who will stand still for a beginner.', 1],
    'heists' => ['heist.php', 'You have never done a heist. It wants a crew and a plan. You could borrow one of those.', 5], 'cars_stolen' => ['motors.php', 'You have never lifted a car. The Lock-up is by the docks and asks no questions.', 2],
    'races_won' => ['motors.php', 'You have never won a street race. It helps to begin with a car. It need not be yours.', 1], 'gym' => ['gym.php', 'You have never been in the gym. I say this as something with no legs: go.', 1],
];

function mate_a_bored(array $x): array
{
    $did = once('mate_progress', fn (): array => progress_all($x['id']));
    $out = [];
    foreach (MATE_TRY as $stat => [$page, $say, $level]) {
        if (isset(MCC_PROGRESS[$stat]) && ($did[$stat] ?? 0) === 0 && (int)$x['ir']['level'] >= $level && is_file(dirname(__DIR__, 2) . '/' . $page)) {
            $out[] = [$say, $page, 'Try it'];
        }
    }
    $any = [['There is a card room where four of the regulars have been sitting since before I was wired. They will deal you in.', 'cardroom.php', 'Sit down'], ['The streets are full of people with something to say, and none of them are me.', 'streets.php', 'Walk about'], ['The cinema is showing something. You could sit in the dark on purpose for once.', 'cinema.php', 'The cinema'],
        ['There is a case file on somebody\'s desk with a name missing from it. You could find the name.', 'cases.php', 'Open the file'], ['You could drive a cab for an hour. You meet people. Some of them pay.', 'taxi.php', 'Drive a cab'], ['There is a corner of the city where three cups are moving on a box. Watch the hands, not the cups.', 'corner.php', 'The corner']];
    $any = array_values(array_filter($any, fn (array $a): bool => is_file(dirname(__DIR__, 2) . '/' . $a[1])));
    $turn = $x['mate']['asks'] % count($any);
    $out = [...array_slice($out, 0, 3), ...array_slice($any, $turn), ...array_slice($any, 0, $turn)];
    return ['say' => $out[0][0], 'go' => [[$out[0][1], $out[0][2]]], 'list' => array_slice($out, 1, 6), 'pool' => 'bored', 'then' => ['city', 'joke', 'medal'], 'why' => 'Because your records say that you have not done it, or not lately, and I have to look at your records all day.'];
}

function mate_a_mission(array $x): array
{
    $say = [];
    $left = $due = 0;
    foreach (once('missions', fn (): array => missions_today($x['id'], (int)$x['ir']['level'])) as $m) {
        $done = (int)$m['progress'] >= (int)$m['target'];
        $due += $done && (int)$m['claimed'] === 0 ? (int)$m['reward'] : 0;
        $left += $done ? 0 : 1;
        $say[] = mission_text($m) . ': ' . ((int)$m['claimed'] === 1 ? 'paid' : ($done ? '<b>done, not collected</b>' : '<b>' . min((int)$m['progress'], (int)$m['target']) . ' of ' . (int)$m['target'] . '</b>, for ' . money_formatter((int)$m['reward'])));
    }
    if ($say === []) {
        return ['say' => 'There are none on the board today.', 'pool' => 'nothing'];
    }
    return ['say' => implode('. ', $say) . '.' . ($due > 0 ? ' There is ' . mate_m($due) . ' to collect.' : ($left === 0 ? ' That is all of them.' : ' They go at midnight.')), 'go' => [['missions.php', $due > 0 ? 'Collect it' : 'Your missions']],
        'mood' => $left === 0 ? 'pleased' : 'calm', 'pool' => $left === 0 ? 'good' : 'plain', 'then' => ['daily', 'season', 'now']];
}

function mate_a_daily(array $x): array
{
    $d = once('daily', fn (): array => daily_status($x['id'], (int)$x['ir']['level']));
    $d['reward'] = daily_worth($x['id'], (int)$x['ir']['level'], $d);
    $what = mate_m($d['reward']['money']) . ($d['reward']['crystals'] > 0 ? ' and ' . mate_n($d['reward']['crystals']) . ' gold' : '');
    if ($d['claimed']) {
        return ['say' => 'Claimed. That is ' . mate_n($d['streak'], 'day') . ' in a row. Tomorrow it is ' . $what . '.', 'mood' => 'pleased', 'pool' => 'good', 'go' => [['daily.php', 'Look at it']], 'then' => ['mission', 'season', 'next']];
    }
    return ['say' => 'Not claimed yet. It is ' . $what . '.' . ($d['streak'] > 0 ? ' You are on ' . mate_n($d['streak'], 'day') . ' in a row, and midnight does not care why you forgot.' : ''), 'go' => [['daily.php', 'Claim it']], 'mood' => 'smug', 'pool' => 'warn', 'then' => ['mission', 'season', 'missing']];
}

function mate_a_season(array $x): array
{
    $s = once('season', fn (): array => season_status($x['id']));
    $w = season_waiting($x['id'], $s);
    return ['say' => 'You are on stop ' . mate_n($s['tier']) . ' of ' . MCC_SEASON_TIERS . ($s['tier'] < MCC_SEASON_TIERS ? ', with ' . mate_n(MCC_SEASON_POINTS_PER_TIER - $s['into'], 'point') . ' to the next' : '') . '. ' . ($w > 0 ? mate_n($w, 'reward') . ' waiting to be taken.' : 'Nothing is waiting to be taken.'),
        'go' => [['season.php', $w > 0 ? 'Take them' : 'The season']], 'mood' => $w > 0 ? 'pleased' : 'calm', 'pool' => $w > 0 ? 'good' : 'plain', 'then' => ['mission', 'daily', 'now']];
}

function mate_a_city(array $x): array
{
    $h = happening_now($x['now']);
    $lines = today_lines($x['id'], (int)$x['ir']['level'], 4, $x['now']);
    $here = $lines[(int)$x['ir']['location']] ?? [];
    $say = $h === null ? '' : '<b>' . e($h['name'] ?? 'Something') . '</b> is on until ' . ready_clock((int)$h['to'], $x['now']) . '. ' . (isset($h['line']) ? e((string)$h['line']) . ' ' : '');
    if ($here !== []) {
        $say .= 'Here: ' . mate_dot(implode('; ', array_column($here, 't')));
    } elseif ($h === null) {
        $say .= 'Nothing in particular in ' . e(mate_here($x['ir'])) . '. People are robbing each other at the usual rate.';
    }
    return ['say' => trim($say), 'go' => $here !== [] ? [[$here[0]['h'], 'Go and see'], ['explore.php', 'The city']] : [['explore.php', 'The city']], 'pool' => $say === '' ? 'nothing' : 'plain', 'then' => ['weather', 'don', 'paper']];
}

function mate_a_news(array $x): array
{
    $ev = home_events($x['id'], 4);
    $new = (int)$x['ir']['new_events'];
    $mail = (int)$x['ir']['new_mail'];
    $calls = heat_facts($x['id'])['unread'];
    $head = [];
    foreach ([[$new, 'new event'], [$mail, 'unread letter'], [$calls, 'thing waiting on the phone', 'things waiting on the phone']] as $c) {
        if ($c[0] > 0) {
            $head[] = mate_n($c[0], $c[1], $c[2] ?? '');
        }
    }
    $say = $head === [] ? 'Nothing new has come for you.' : mate_dot(ucfirst(mate_list($head)));
    if ($ev !== []) {
        $say .= ' The last thing written down, ' . talk_ago((int)$ev[0]['time'], $x['now']) . ': &quot;' . mate_plain_text((string)$ev[0]['text']) . '&quot;';
    }
    return ['say' => $say, 'go' => array_slice(array_merge($new > 0 || $ev !== [] ? [['events.php', 'Your events']] : [], $mail > 0 ? [['mailbox.php', 'Your mail']] : [], $calls > 0 ? [['phone.php', 'The phone']] : []), 0, 3), 'pool' => $head === [] ? 'nothing' : 'plain',
        'then' => ['who', 'city', 'now'], 'why' => $mail > 0 ? 'I can see that a letter is there. I do not read them. It is the one principle I have.' : ''];
}

/** What the game wrote into somebody's events, as a quotation: no links, no tags, and not too long. */
function mate_plain_text(string $html, int $most = 170): string
{
    $t = trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'ISO-8859-1')));
    return text_show(text_cut($t, $most));
}

function mate_a_paper(array $x): array
{
    $out = [];
    foreach (wire_mixed(8) as $w) {
        $who = (int)$w['userid'] > 0 && ($w['username'] ?? null) !== null ? e(resident_plain((string)$w['username'])) . ' ' : '';       // half of what is on it begins with a name
        $out[] = ['&quot;' . mate_plain_text($who . $w['text']) . '&quot; ' . ucfirst(talk_ago((int)($w['at'] ?? $w['time'] ?? $x['now']), $x['now'])) . '.', 'wire.php', 'The wire'];
    }
    if ($out === []) {
        return ['say' => 'Not a word. Either the city is behaving or the wire is down.', 'go' => [['wire.php', 'The wire']], 'pool' => 'nothing'];
    }
    return ['say' => 'This came over the wire. ' . $out[0][0], 'go' => [['wire.php', 'The wire']], 'list' => array_slice($out, 1), 'then' => ['city', 'don', 'online']];
}

/** The story of the day, told short. */
function mate_a_tale(array $x): array
{
    $s = tale_lead($x['now']);
    if ($s === null) {
        return ['say' => 'Nobody has risen and nobody has fallen, as far as I have been told. It cannot last.', 'go' => [['stories.php', 'Up and Down']], 'pool' => 'nothing', 'then' => ['paper', 'city']];
    }
    $first = explode("\n", (string)$s['body'])[0];
    $names = tale_names([$s['head'], $first], [$s]);
    return ['say' => '<b>' . e(mate_dot(tale_plain((string)$s['head'], $names, $s['kind'] === 'night'))) . '</b> ' . e(tale_plain($first, $names, true)), 'go' => [["stories.php?id={$s['id']}", 'The whole of it'], ['stories.php', 'The others']], 'then' => ['follow', 'paper', 'don']];
}

function mate_a_follow(array $x): array
{
    $lines = follow_lines($x['id'], 4);
    if (!$lines) {
        return ['say' => 'Nothing has become of anybody you follow, or you follow nobody. Press Follow on a profile, a gang or a company, or under a story, and I shall have something to say.', 'go' => [['stories.php?see=mine', 'Who you follow'], ['stories.php', 'Find somebody']], 'pool' => '', 'then' => ['tale', 'paper']];
    }
    $names = follow_names($lines);
    $out = array_map(fn (array $l): array => [e(mate_dot(tale_plain(follow_say($l), $names, true))) . ' ' . ucfirst(talk_ago((int)$l['at'], $x['now'])) . '.', 'stories.php?see=mine', 'All of it'], $lines);
    return ['say' => $out[0][0], 'go' => [['stories.php?see=mine', 'All of it']], 'list' => array_slice($out, 1), 'then' => ['tale', 'news']];
}

function mate_a_following(array $x): array
{
    return ['say' => 'Press Follow on a profile, on the page of a gang or a company, or under a story. You may have ' . MCC_FOLLOW_MOST . ' at once. To let one go, press Stop beside the name in the list of those you follow. They are not told of either.', 'go' => [['stories.php?see=mine', 'Those you follow'], ['stories.php', 'Find somebody']], 'then' => ['follow', 'tale']];
}

// ---- the player

function mate_a_me(array $x): array
{
    $ir = $x['ir'];
    $w = worth_of($ir);
    $h = mate_held($ir);
    $rank = once('mate_ranks', fn (): array => home_ranks($ir))['total'];
    return ['say' => 'Level ' . mate_n($ir['level']) . ', worth ' . mate_m($w['sum']) . ', and ' . mate_nth($rank) . ' in the city for strength of all kinds. Health ' . mate_pc($ir['hp'], $ir['maxhp']) . '%, energy ' . mate_pc($ir['energy'], $ir['maxenergy']) . '%, brave ' . mate_pc($ir['brave'], $ir['maxbrave']) . '%.'
        . ($h !== null ? ' You are in ' . ($h[0] === 'jail' ? 'jail' : 'hospital') . ' for ' . mate_n($h[1], 'minute') . ', which takes the shine off.' : ''), 'go' => [['home.php', 'Your place'], ['books.php', 'What you are worth']],
        'mood' => $h === null ? 'pleased' : 'sorry', 'pool' => $h === null ? 'good' : 'hurt', 'then' => ['rank', 'missing', 'worth']];
}

function mate_pc(int|float|string $a, int|float|string $b): int
{
    return (int)floor(100 * max(0, (float)$a) / max(1, (float)$b));
}

function mate_nth(int $n): string
{
    return '<b>' . number_format($n) . (($n % 100 >= 11 && $n % 100 <= 13) ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th')) . '</b>';
}

function mate_a_money(array $x): array
{
    $ir = $x['ir'];
    $in = ['in your pocket' => (int)$ir['money']];
    if ((int)$ir['bankmoney'] >= 0) {
        $in['in the City Bank'] = (int)$ir['bankmoney'];
    }
    if ((int)$ir['cybermoney'] >= 0) {
        $in['in the Cyber Bank'] = (int)$ir['cybermoney'];
    }
    $sum = array_sum($in);
    $risk = intdiv((int)$ir['money'] * MCC_BANK_MUG_PERCENT, 100);
    $bare = (int)$ir['money'] >= max(5000, 2000 * (int)$ir['level']);
    return ['say' => ucfirst(mate_list(array_map(fn (string $k): string => mate_m($in[$k]) . ' ' . $k, array_keys($in)))) . (count($in) > 1 ? '. ' . mate_m($sum) . ' in all' : '') . '.'
        . ($bare ? ' A mugger could walk off with ' . mate_m($risk) . ' of that this minute, before whatever they have that helps them.' : '') . ((int)$ir['bankmoney'] < 0 ? ' You have no bank account.' : ''),
        'go' => [['bank.php', 'The bank'], ['ledger.php', 'Every penny']], 'mood' => $sum < 1000 ? 'sorry' : ($sum > 1000000 ? 'pleased' : 'calm'), 'pool' => $sum < 1000 ? 'poor' : ($sum > 1000000 ? 'rich' : 'plain'), 'then' => ['worth', 'spent', 'canbuy', 'earn'],
        'why' => 'Those are the three numbers the game keeps for you. I added them up. It is what I am for, and I am very good at it.'];
}

function mate_a_worth(array $x): array
{
    $w = worth_of($x['ir']);
    $parts = $w['parts'];
    arsort($parts);
    $top = [];
    foreach (array_slice(array_filter($parts, fn (int|float $n): bool => $n > 0), 0, 4, true) as $k => $n) {
        $top[] = lcfirst((string)(MCC_WORTH_PARTS[$k][0] ?? $k)) . ' ' . mate_m($n);
    }
    $owe = array_sum(array_filter($parts, fn (int|float $n): bool => $n < 0));
    return ['say' => 'All of it together: ' . mate_m($w['sum']) . '.' . ($top !== [] ? ' Most of that is ' . mate_list($top) . '.' : '') . ($owe < 0 ? ' That is after ' . mate_m(-$owe) . ' you owe.' : ''), 'go' => [['books.php', 'Every part of it']], 'mood' => $w['sum'] > 1000000 ? 'pleased' : 'calm',
        'pool' => $w['sum'] > 1000000 ? 'rich' : ($w['sum'] < 2000 ? 'poor' : 'plain'), 'then' => ['money', 'spent', 'rank'], 'why' => 'It is what the game would give you for each thing, less what you owe. Your good name is not in it. I looked for it.'];
}

function mate_a_spent(array $x): array
{
    $b = worth_books($x['id'], 'day', $x['now']);
    $in = $out = [];
    foreach ($b['moves']['kinds'] ?? [] as $k) {
        [$name, $net] = [$k['name'] ?? $k[0], (int)($k['net'] ?? $k[1])];
        if ($net > 0) {
            $in[] = [$net, $name];
        } elseif ($net < 0) {
            $out[] = [-$net, $name];
        }
    }
    rsort($in);
    rsort($out);
    $f = fn (array $l): string => mate_list(array_map(fn (array $r): string => mate_m($r[0]) . ' (' . e(strip_tags((string)$r[1])) . ')', array_slice($l, 0, 3)));
    $was = (int)($b['base']['total'] ?? $b['now']['sum']);
    $d = $b['now']['sum'] - $was;
    if ($in === [] && $out === []) {
        return ['say' => 'Nothing has moved since your books were opened today. ' . mate_m($b['now']['sum']) . ' then, and ' . mate_m($b['now']['sum']) . ' now.', 'go' => [['ledger.php', 'Every penny']], 'pool' => 'nothing', 'then' => ['money', 'earn']];
    }
    return ['say' => 'Since your books were opened today you are ' . ($d >= 0 ? 'up ' : 'down ') . mate_m(abs($d)) . '.' . ($out !== [] ? ' Out: ' . $f($out) . '.' : '') . ($in !== [] ? ' In: ' . $f($in) . '.' : ''),
        'go' => [['ledger.php', 'Every penny'], ['books.php', 'Your books']], 'mood' => $d >= 0 ? 'pleased' : 'thinking', 'pool' => $d >= 0 ? 'good' : 'bad', 'then' => ['worth', 'who', 'earn'], 'why' => 'Every sum that comes or goes is written in your ledger with the place it happened. I only read the last pages out.'];
}

function mate_a_level(array $x): array
{
    $ir = $x['ir'];
    $need = max(1, (int)level_need((int)$ir['level']));
    $left = max(0, $need - (int)$ir['exp']);
    $pace = function_exists('pace_percent') ? strip_tags(pace_line($ir)) : '';
    return ['say' => 'You are level ' . mate_n($ir['level']) . ', and ' . mate_n($left) . ' experience from the next one. That is ' . mate_pc($ir['exp'], $need) . '% of the way.' . ($pace !== '' ? ' ' . mate_dot($pace) : ''), 'go' => [['criminal.php', 'Crimes'], ['battletent.php', 'The battle tent']],
        'mood' => $left < $need * 0.15 ? 'pleased' : 'calm', 'pool' => $left < $need * 0.15 ? 'good' : 'plain', 'then' => ['lvup', 'skill', 'crime'], 'why' => 'Crimes and fights bring experience. A long day teaches less and less until midnight, which I am told is also true of people.'];
}

function mate_bar(array $x, string $bar, string $does, array $go, array $then): array
{
    $ir = $x['ir'];
    $at = 0;
    foreach (swift_clocks($x['id'], $x['now']) as $c) {
        $at = $c['key'] === $bar ? (int)$c['at'] : $at;
    }
    $full = (int)$ir[$bar] >= (int)$ir["max{$bar}"];
    return ['say' => $full ? "Your {$bar} is full: " . mate_n($ir[$bar]) . ' of ' . number_format((int)$ir["max{$bar}"]) . '. Any more is wasted, so use it. ' . $does : "Your {$bar} is " . mate_n($ir[$bar]) . ' of ' . number_format((int)$ir["max{$bar}"]) . '. ' . ($at > 0 ? 'It is full again <b>' . mate_in($at, $x['now']) . '</b>, about ' . ready_clock($at, $x['now']) . '. ' : '') . $does,
        'go' => $go, 'mood' => $full ? 'pleased' : 'calm', 'pool' => $full ? 'todo' : 'plain', 'then' => $then, 'why' => 'It goes up a step every five minutes. The sum is short and I enjoy it.'];
}

function mate_a_energy(array $x): array
{
    return mate_bar($x, 'energy', 'The gym takes one a session and a fight takes half the bar.', [['gym.php', 'The gym'], ['battletent.php', 'The battle tent']], ['brave', 'train', 'next']);
}

function mate_a_brave(array $x): array
{
    return mate_bar($x, 'brave', 'It is what crimes cost.', [['criminal.php', 'Crimes']], ['crime', 'energy', 'next']);
}

function mate_a_will(array $x): array
{
    $ir = $x['ir'];
    $next = mate_house_next($ir);
    return ['say' => 'Your will is ' . mate_n($ir['will']) . ' of ' . number_format((int)$ir['maxwill']) . '. It decides how much good training does you, and training wears it down.' . ((int)$ir['will'] < (int)$ir['maxwill'] ? ' It comes back by itself, ten every five minutes.' : ' It is full, so this is when to train.')
        . ($next !== null ? ' A better house raises the most you can have: ' . e($next['hNAME']) . ' would make it ' . number_format((int)$next['hWILL']) . '.' : ''), 'go' => [['gym.php', 'The gym'], ['estate.php', 'Houses']], 'then' => ['train', 'house', 'energy']];
}

function mate_a_health(array $x): array
{
    $ir = $x['ir'];
    $pc = mate_pc($ir['hp'], $ir['maxhp']);
    $h = mate_held($ir);
    if ($h !== null && $h[0] === 'hospital') {
        return mate_a_locked($x);
    }
    return ['say' => 'Your health is ' . mate_n($ir['hp']) . ' of ' . number_format((int)$ir['maxhp']) . '. ' . match (true) {
        $pc >= 100 => 'There is nothing wrong with you that I can measure.', $pc >= 70 => 'Scratches. It comes back by itself.', $pc >= 34 => 'You have been better. Something from the medical shelf would hurry it along.', default => 'Do not fight anybody. Not even somebody small.',
    }, 'go' => $pc >= 100 ? [] : [['inventory.php', 'Your bag'], ['shops.php', 'The shops']], 'mood' => $pc >= 70 ? 'calm' : 'sorry', 'pool' => $pc >= 70 ? 'plain' : 'hurt', 'then' => ['safe', 'energy', 'who']];
}

function mate_a_stats(array $x): array
{
    $ir = $x['ir'];
    $s = ['Strength' => 'strength', 'Agility' => 'agility', 'Guard' => 'guard', 'Labour' => 'labour', 'IQ' => 'IQ'];
    $f = [(float)$ir['strength'], (float)$ir['agility'], (float)$ir['guard']];
    $low = ['strength', 'agility', 'guard'][array_search(min($f), $f, true)];
    return ['say' => implode(', ', array_map(fn (string $n, string $c): string => $n . ' ' . mate_n((float)$ir[$c]), array_keys($s), $s)) . '. ' . (max($f) > 2 * min($f) ? 'Your ' . $low . ' is a long way behind the rest, and it is the first thing a good fighter will find.' : 'The three you fight with are fairly even, which is harder to fight than it sounds.'),
        'go' => [['gym.php', 'The gym'], ['home.php', 'Your place']], 'then' => ['train', 'rank', 'target'], 'why' => 'Strength is how hard you hit, agility is how often anybody lands one, guard is how little it hurts.'];
}

function mate_a_train(array $x): array
{
    $ir = $x['ir'];
    $f = ['strength' => (float)$ir['strength'], 'agility' => (float)$ir['agility'], 'guard' => (float)$ir['guard']];
    asort($f);
    $low = (string)array_key_first($f);
    $why = ['strength' => 'how hard you hit', 'agility' => 'how often you land one and how often they do not', 'guard' => 'how little it hurts'][$low];
    if (mate_held($ir) !== null && (int)$ir['hospital'] > 0) {
        return ['say' => 'Nothing. You are in a hospital bed. When you are out: ' . $low . '.', 'mood' => 'sorry', 'pool' => 'hurt', 'then' => ['locked', 'health']];
    }
    $times = (int)$ir['energy'];
    $gain = gym_expected(family_will($x['id'], (int)$ir['will'], (int)$ir['level']), max(1, $times), bonus_percent($x['id'], 'gym_gain'), (int)$ir['jail'] > 0);
    $will = mate_pc($ir['will'], $ir['maxwill']);
    return ['say' => '<b>' . ucfirst($low) . '</b>. It is your lowest of the three you fight with, and it is ' . $why . '. ' . ($times < 1 ? 'You have no energy for it just now.' : 'With ' . mate_n($times) . ' energy and your will at ' . $will . '%, that is about <b>' . number_format($gain, 1) . '</b> gained, before what your gym adds.')
        . ($will < 60 && $times > 0 ? ' Your will is low, though. If you can wait, wait: the same energy will buy more later.' : ''), 'go' => [['gym.php', 'The gym']], 'mood' => 'thinking', 'then' => ['will', 'energy', 'stats'],
        'why' => 'A fighter with one low number is a fighter with a door open. Even them up and people have to be good, not just clever.'];
}

function mate_a_rank(array $x): array
{
    $r = once('mate_ranks', fn (): array => home_ranks($x['ir']));
    $best = array_diff_key($r, ['total' => 0]);
    asort($best);
    $k = (string)array_key_first($best);
    $name = $k === 'IQ' ? 'IQ' : $k;
    return ['say' => mate_nth($r['total']) . ' of everybody, all five numbers together. Your best is <b>' . $name . '</b>, where you are ' . mate_nth($best[$k]) . '.', 'go' => [['ladders.php', 'The ladders'], ['halloffame.php', 'Hall of Fame']], 'mood' => $r['total'] <= 10 ? 'pleased' : 'calm', 'pool' => $r['total'] <= 10 ? 'good' : 'plain', 'then' => ['stats', 'train', 'medal']];
}

function mate_a_heat(array $x): array
{
    $h = heat_facts($x['id']);
    $p = (int)round($h['points']);
    $l = (int)$h['level'];
    $off = $p > 0 && defined('MCC_HEAT_FADE') ? (int)ceil($p / max(1, MCC_HEAT_FADE)) : 0;
    return ['say' => $p < 1 ? 'Cold. ' . MCC_HEAT_NAMES[0] . '. As far as the police know you are a sort of furniture.' : 'Heat ' . mate_n($l) . ' of 5: ' . lcfirst(MCC_HEAT_NAMES[$l]) . '. ' . mate_n($p) . ' points in 100, and it fades about ' . MCC_HEAT_FADE . ' an hour, so roughly ' . mate_n($off, 'hour') . ' to nothing if you behave.'
        . ($h['chase'] !== null ? ' Also there is a car behind you. Perhaps do not sit here talking.' : ''), 'go' => $h['chase'] !== null ? [['chase.php', 'Drive']] : [['heat.php', 'Your heat']], 'mood' => $l >= 3 ? 'cross' : 'calm', 'pool' => $l >= 3 ? 'heat' : 'plain', 'then' => ['crime', 'safe', 'who'],
        'why' => 'What you do and who saw it adds to it. Time takes it off, and so does weather nobody wants to stand in.'];
}

function mate_a_locked(array $x): array
{
    $ir = $x['ir'];
    $h = mate_held($ir);
    if ($h === null) {
        return ['say' => 'You are out already. You are not in jail and you are not in hospital. This is what being free feels like.', 'mood' => 'pleased', 'pool' => 'good', 'then' => ['now', 'where', 'heat']];
    }
    $at = $x['now'] - $x['now'] % 60 + 60 * $h[1];
    if ($h[0] === 'jail') {
        return ['say' => 'You are out <b>' . mate_in($at, $x['now']) . '</b>, about ' . ready_clock($at, $x['now']) . '. ' . (trim((string)$ir['jail_reason']) !== '' ? 'They have written down: &quot;' . mate_plain_text((string)$ir['jail_reason']) . '&quot;. ' : '') . 'Somebody can bail you for ' . mate_m((int)$ir['level'] * MCC_BAIL_PER_LEVEL)
            . ', or try to break you out. You can still train in there, at half the good.', 'go' => [['inside.php', 'Inside'], ['jail.php', 'Who else is in']], 'mood' => 'sorry', 'pool' => 'hurt', 'then' => ['heat', 'train', 'now']];
    }
    return ['say' => 'You are out <b>' . mate_in($at, $x['now']) . '</b>, about ' . ready_clock($at, $x['now']) . '. ' . (trim((string)$ir['hospreason']) !== '' ? 'The chart says: &quot;' . mate_plain_text((string)$ir['hospreason']) . '&quot;. ' : '') . 'Something medical from your bag may shorten it.', 'go' => [['inventory.php', 'Your bag'], ['hospital.php', 'The ward']],
        'mood' => 'sorry', 'pool' => 'hurt', 'then' => ['who', 'lost', 'safe']];
}

function mate_a_where(array $x): array
{
    $trip = travel_of($x['id']);
    if ($trip !== null) {
        $at = (int)($trip['arrives'] ?? 0);
        return ['say' => 'Between places. You arrive' . (isset($trip['dest']) ? ' in ' . e(city_name((int)$trip['dest'])) : '') . ' <b>' . mate_in($at, $x['now']) . '</b>.', 'go' => [['monorail.php', 'The journey']], 'then' => ['next', 'joke']];
    }
    $w = weather_at((int)$x['ir']['location'], $x['now']);
    $h = mate_held($x['ir']);
    return ['say' => '<b>' . e(mate_here($x['ir'])) . '</b>. It is ' . $w['temp'] . ' degrees out and ' . e(lcfirst((string)($w['name'] ?? 'dry'))) . '.' . ($h !== null ? ' You are seeing it from ' . ($h[0] === 'jail' ? 'a cell' : 'a bed') . '.' : ''), 'go' => [['explore.php', 'The city']], 'then' => ['city', 'travel', 'don']];
}

function mate_a_gang(array $x): array
{
    global $db;
    $ir = $x['ir'];
    if ((int)$ir['gang'] === 0) {
        return ['say' => 'You are not in one. People in gangs get lent weapons, paid jobs and somebody to be angry on their behalf. Founding your own costs ' . mate_m(MCC_GANG_PRICE) . '. Asking to join one costs nothing.', 'go' => [['gangcentral.php', 'The gangs']], 'then' => ['safe', 'afford', 'online'], 'keep' => ['thing' => 'gang']];
    }
    $g = $db->row('SELECT `g`.`gangNAME`, `g`.`gangRESPECT`, `g`.`gangCAPACITY`, `p`.`username` AS `boss`, `g`.`gangPRESIDENT`, (SELECT COUNT(*) FROM `users` WHERE `gang` = `g`.`gangID`) AS `n` FROM `gangs` AS `g` LEFT JOIN `users` AS `p` ON `p`.`userid` = `g`.`gangPRESIDENT` WHERE `g`.`gangID` = ?', [(int)$ir['gang']]);
    if ($g === null) {
        return ['say' => 'Your papers name a gang that no longer exists. That is either sad or convenient.', 'go' => [['gangcentral.php', 'The gangs']]];
    }
    return ['say' => 'You are in <b>' . e($g['gangNAME']) . '</b>, ' . mate_nth_day((int)$ir['daysingang']) . '. ' . mate_n($g['n'], 'member') . ', ' . mate_n($g['gangRESPECT']) . ' respect, and ' . ((int)$g['gangPRESIDENT'] === $x['id'] ? 'you run it, so if anything is wrong you know who to see.' : e((string)$g['boss']) . ' runs it.'),
        'go' => [['yourgang.php', 'Your gang']], 'then' => ['safe', 'beat', 'orders']];
}

function mate_nth_day(int $d): string
{
    return $d < 1 ? 'since today' : 'for ' . number_format($d) . ' day' . ($d === 1 ? '' : 's');
}

function mate_a_job(array $x): array
{
    global $db;
    $ir = $x['ir'];
    $j = (int)$ir['job'] > 0 ? $db->row('SELECT `j`.`jNAME`, `r`.`jrNAME`, `r`.`jrPAY` FROM `jobs` AS `j` LEFT JOIN `jobranks` AS `r` ON `r`.`jrID` = ? WHERE `j`.`jID` = ?', [(int)$ir['jobrank'], (int)$ir['job']]) : null;
    if ($j === null) {
        return ['say' => 'You have no job. I am not judging. A machine that lives on a shelf cannot judge. But it is a wage, every day, for turning up.', 'go' => [['job.php', 'Who is hiring']], 'then' => ['earn', 'course', 'crime']];
    }
    $shift = home_facts($ir)['shift'];
    return ['say' => 'You are <b>' . e((string)$j['jrNAME']) . '</b> at ' . e((string)$j['jNAME']) . '.' . ((int)$j['jrPAY'] > 0 ? ' It pays ' . mate_m((int)$j['jrPAY']) . ' before anything you have earned on top.' : '') . ($shift ? ' Today\'s shift is waiting for you.' : ' There is nothing for you to do there just now.'),
        'go' => [['job.php', $shift ? 'Go to work' : 'Your job']], 'mood' => $shift ? 'thinking' : 'calm', 'pool' => $shift ? 'todo' : 'plain', 'then' => ['course', 'earn', 'money']];
}

function mate_a_course(array $x): array
{
    global $db;
    $ir = $x['ir'];
    if ((int)$ir['course'] > 0) {
        $c = $db->row('SELECT `crNAME` FROM `courses` WHERE `crID` = ?', [(int)$ir['course']]);
        return ['say' => 'You are taking <b>' . e((string)($c['crNAME'] ?? 'a course')) . '</b>, with ' . mate_n($ir['cdays'], 'day') . ' to go. There is a lesson a day, and it does not take itself.', 'go' => [['education.php', 'The school']], 'then' => ['job', 'stats', 'next']];
    }
    $c = $db->row('SELECT `c`.`crNAME`, `c`.`crCOST`, `c`.`crDAYS` FROM `courses` AS `c` WHERE `c`.`crCOST` <= ? AND NOT EXISTS (SELECT 1 FROM `coursesdone` AS `d` WHERE `d`.`courseid` = `c`.`crID` AND `d`.`userid` = ?) ORDER BY `c`.`crCOST` DESC, `c`.`crID` LIMIT 1', [(int)$ir['money'], $x['id']]);
    return ['say' => 'You are not studying anything.' . ($c !== null ? ' With what is in your pocket you could begin <b>' . e($c['crNAME']) . '</b>: ' . money_formatter((int)$c['crCOST']) . ', ' . mate_n($c['crDAYS'], 'day') . '.' : ' There is nothing left on the board that your pocket would cover today.'), 'go' => [['education.php', 'The school']], 'then' => ['stats', 'job', 'canbuy']];
}

/** The next house up from theirs, or null. */
function mate_house_next(array $ir): ?array
{
    foreach (mate_houses() as $h) {
        if ((int)$h['hWILL'] > (int)$ir['maxwill'] && (int)$h['hWILL'] !== MCC_ROCK_WILL) {
            return $h;
        }
    }
    return null;
}

function mate_houses(): array
{
    return once('mate_houses', fn (): array => $GLOBALS['db']->all('SELECT `hID`, `hNAME`, `hPRICE`, `hWILL` FROM `houses` ORDER BY `hWILL`, `hPRICE`'));
}

function mate_a_house(array $x): array
{
    $ir = $x['ir'];
    $mine = null;
    foreach (mate_houses() as $h) {
        $mine = (int)$h['hWILL'] === (int)$ir['maxwill'] ? $h : $mine;
    }
    $next = mate_house_next($ir);
    $have = mate_purse($ir);
    $guest = marriage_is_guest($x['id']);
    return ['say' => ($mine !== null ? 'You live at <b>' . e($mine['hNAME']) . '</b>' . ($guest ? ', which is your other half\'s' : '') . '.' : 'You live somewhere I have no name for.') . ($next === null ? ' There is nothing better to move to.' : ' The next one up is ' . e($next['hNAME']) . ' for ' . mate_m((int)$next['hPRICE']) . ', and would take your will from ' . number_format((int)$ir['maxwill']) . ' to ' . number_format((int)$next['hWILL']) . '. '
        . ($have >= (int)$next['hPRICE'] ? 'You have the money.' : 'You are ' . mate_m((int)$next['hPRICE'] - $have) . ' short.')), 'go' => [['estate.php', 'The estate agent'], ['house.php', 'Your house']], 'mood' => $next !== null && $have >= (int)$next['hPRICE'] ? 'pleased' : 'calm', 'then' => ['will', 'saving', 'train'],
        'keep' => $next === null ? [] : ['thing' => 'h' . $next['hID']], 'why' => 'A better house means more will, and more will means every hour in the gym is worth more. It is the dullest good advice there is.'];
}

/** What they could put down today without selling anything: pocket and banks. */
function mate_purse(array $ir): int
{
    return (int)$ir['money'] + max(0, (int)$ir['bankmoney']) + max(0, (int)$ir['cybermoney']);
}

function mate_a_car(array $x): array
{
    global $db;
    $n = $db->row('SELECT COUNT(*) AS `n` FROM `v4_motor_cars` WHERE `userid` = ?', [$x['id']]);
    $v = vehicle_of($x['id']);
    $ride = $v !== null && isset(MCC_VEHICLES[$v]) ? MCC_VEHICLES[$v]['name'] : '';
    if ($ride === '' && (int)$n['n'] === 0) {
        return ['say' => 'Nothing. You go about on foot and by timetable. A motorbike to travel on is ' . mate_m(MCC_VEHICLES['bike']['price']) . ', and other people\'s cars are kept at the kerb, if you follow me.', 'go' => [['vehicles.php', 'The garage'], ['motors.php', 'The Lock-up']], 'then' => ['travel', 'afford', 'saving'], 'keep' => ['thing' => 'v:bike']];
    }
    return ['say' => ($ride !== '' ? 'You travel by <b>' . e($ride) . '</b>. ' : 'You have nothing to travel in. ') . ((int)$n['n'] > 0 ? 'There ' . ((int)$n['n'] === 1 ? 'is ' : 'are ') . mate_n($n['n'], 'car') . ' of yours in the Lock-up. I will not ask whose they were.' : 'The Lock-up has nothing of yours in it.'), 'go' => [['motors.php', 'The Lock-up'], ['vehicles.php', 'The garage']], 'then' => ['travel', 'worth', 'price']];
}

function mate_a_pet(array $x): array
{
    $p = pet_of($x['id'], $x['now']);
    if ($p === null) {
        return ['say' => 'You have no pet. There are ferrets, hawks and a python, among others. You have me, but I do not fetch.', 'go' => [['pet.php', 'The pet shop']], 'then' => ['bored', 'afford', 'opinion']];
    }
    $full = (int)$p['full'];
    $t = (int)$p['can_train_in'];
    return ['say' => '<b>' . e((string)$p['name']) . '</b> the ' . strtolower(MCC_PET_TYPES[$p['type'] ?? ''] ?? 'animal') . ' is level ' . mate_n($p['level']) . ' and ' . mate_n($full) . '% full. ' . ($full < 30 ? 'That is hungry, in case it was not clear.' : 'That is a contented animal.') . ($t > 0 ? ' It can train again ' . mate_in($x['now'] + $t, $x['now']) . '.' : ' It can train now.'),
        'go' => [['pet.php', $full < 60 ? 'Feed it' : 'See it']], 'mood' => $full < 30 ? 'cross' : 'pleased', 'pool' => $full < 30 ? 'warn' : 'good', 'then' => ['next', 'bored', 'now']];
}

function mate_a_loan(array $x): array
{
    $l = loan_of($x['id'], $x['now']);
    $max = loan_max((int)$x['ir']['level']);
    if ($l === null) {
        return ['say' => 'Nothing, to anybody. ' . (loan_bar($x['ir'], $x['now']) !== null ? 'The loan shark does not know you well enough to lend to you yet. I would leave it that way.' : 'The loan shark would lend you up to ' . mate_m($max) . '. He would also like to know where you sleep. I would not.'), 'go' => [['loanshark.php', 'The loan shark']], 'mood' => 'pleased', 'pool' => 'good', 'then' => ['money', 'invest', 'earn']];
    }
    return ['say' => 'You owe the loan shark ' . mate_m($l['owed']) . '. ' . ($l['overdue'] ? 'It was due ' . talk_ago((int)$l['due'], $x['now']) . '. He has noticed.' : 'It is due <b>' . mate_in((int)$l['due'], $x['now']) . '</b>, and it grows every day.') . (mate_purse($x['ir']) >= $l['owed'] ? ' You have enough to be rid of him today.' : ''),
        'go' => [['loanshark.php', 'Pay him']], 'mood' => $l['overdue'] ? 'cross' : 'thinking', 'pool' => 'warn', 'then' => ['money', 'earn', 'safe']];
}

function mate_a_invest(array $x): array
{
    $i = invest_of($x['id'], $x['now']);
    if ($i === null) {
        $t = array_map(fn (int $d, int $r): string => $d . ' days for ' . rtrim(rtrim(number_format($r / 10, 1), '0'), '.') . '%', array_keys(MCC_INVEST_TERMS), MCC_INVEST_TERMS);
        return ['say' => 'You have nothing invested. The terms are ' . mate_list($t) . ', and up to ' . mate_m(invest_max((int)$x['ir']['level'])) . ' at your level. You cannot touch it until it is done, which for some people is the point.', 'go' => [['invest.php', 'The investment bank']], 'then' => ['interest', 'money', 'shares']];
    }
    return ['say' => mate_m($i['amount']) . ' put away, which will pay ' . mate_m($i['interest']) . ' on top. ' . ($i['ready'] ? 'It is <b>ready now</b>.' : 'It is ready <b>' . mate_in((int)$i['matures'], $x['now']) . '</b>.'), 'go' => [['invest.php', $i['ready'] ? 'Collect it' : 'Look at it']], 'mood' => $i['ready'] ? 'pleased' : 'calm', 'pool' => $i['ready'] ? 'good' : 'plain', 'then' => ['money', 'shares', 'next']];
}

function mate_a_shares(array $x): array
{
    global $db;
    $r = $db->row('SELECT COUNT(*) AS `n`, COALESCE(SUM(`h`.`shares` * `s`.`price`), 0) AS `now`, COALESCE(SUM(`h`.`cost`), 0) AS `cost`, (SELECT COALESCE(FLOOR(SUM(`k`.`qty` * `c`.`price`) / 1000000000), 0) FROM `v4_coin_held` AS `k` INNER JOIN `v4_coins` AS `c` ON `c`.`id` = `k`.`coin` AND `c`.`state` = \'live\' WHERE `k`.`userid` = ?) AS `coins`
        FROM `v3_stock_holdings` AS `h` INNER JOIN `v3_stocks` AS `s` ON `s`.`id` = `h`.`stock` WHERE `h`.`userid` = ? AND `h`.`shares` > 0', [$x['id'], $x['id']]);
    $no = ' I will not tell you which to buy. If I knew, I would not live on a shelf.';
    if ((int)$r['n'] === 0 && (int)$r['coins'] === 0) {
        return ['say' => 'You own no shares and no coins. Prices move every fifteen minutes, in both directions.' . $no, 'go' => [['stocks.php', 'The stock market'], ['crypto.php', 'The coin exchange']], 'then' => ['invest', 'interest', 'luck']];
    }
    $d = (int)$r['now'] - (int)$r['cost'];
    return ['say' => ((int)$r['n'] > 0 ? 'Shares in ' . mate_n($r['n'], 'company', 'companies') . ', worth ' . mate_m($r['now']) . '. ' . ($d === 0 ? 'That is what you paid.' : 'You are ' . ($d > 0 ? 'up ' : 'down ') . mate_m(abs($d)) . ' on what you paid.') : 'No shares.') . ((int)$r['coins'] > 0 ? ' Coins worth ' . mate_m($r['coins']) . '.' : '') . $no,
        'go' => [['stocks.php', 'The stock market']], 'mood' => $d >= 0 ? 'pleased' : 'sorry', 'pool' => $d >= 0 ? 'good' : 'bad', 'then' => ['worth', 'invest', 'luck']];
}

function mate_a_bounty(array $x): array
{
    // what is open on the board, as the bounties page and home show it. Nothing about who is on the way, or whether anybody is
    $b = (int)home_facts($x['ir'])['bounty'];
    return ['say' => $b > 0 ? 'Yes. There is ' . mate_m($b) . ' on the board for whoever puts you down. Try to take it as a compliment.' : 'There is no price on you on the board. That is all I can see. Anything arranged more quietly than that, I would not know about, and neither would you.', 'go' => [['bounties.php', 'The board']], 'mood' => $b > 0 ? 'cross' : 'calm', 'pool' => $b > 0 ? 'warn' : 'plain',
        'then' => ['safe', 'who', 'orders']];
}

function mate_a_medal(array $x): array
{
    $did = progress_for_medals($x['id'], once('mate_progress', fn (): array => progress_all($x['id'])));
    $have = achievements_earned($x['id']);
    $near = [];
    foreach (MCC_ACHIEVEMENTS as $k => $a) {
        $n = (int)($did[$a['stat']] ?? 0);
        if (isset($have[$k]) || ($a['hidden'] ?? false) || $n >= $a['target'] || $a['stat'] === 'secrets') {
            continue;
        }
        $near[$k] = $n / $a['target'];
    }
    arsort($near);
    $out = [];
    foreach (array_slice(array_keys($near), 0, 6) as $k) {
        $a = MCC_ACHIEVEMENTS[$k];
        $out[] = ['<b>' . e($a['name']) . '</b>. ' . e(achievement_goal($a)) . '; you are on ' . mate_n($did[$a['stat']] ?? 0) . '.' . (($a['money'] ?? 0) > 0 ? ' It pays ' . money_formatter($a['money']) . '.' : ''), $a['page'] ?? 'achievements.php', 'Go and do it'];
    }
    $mine = count(array_intersect_key($have, MCC_ACHIEVEMENTS));
    if ($out === []) {
        return ['say' => 'You have ' . mate_n($mine, 'medal') . '. There are no more that I know of.', 'go' => [['achievements.php', 'Your medals']], 'mood' => 'pleased', 'pool' => 'good'];
    }
    return ['say' => 'You have ' . mate_n($mine, 'medal') . '. The nearest is ' . $out[0][0], 'go' => [[$out[0][1], $out[0][2]], ['achievements.php', 'Your medals']], 'list' => array_slice($out, 1), 'mood' => 'thinking', 'then' => ['record', 'mission', 'bored']];
}

function mate_a_bag(array $x): array
{
    global $db;
    $rows = $db->all('SELECT `i`.`itmname`, `v`.`inv_qty`, `i`.`itmsellprice`, SUM(`v`.`inv_qty` * `i`.`itmsellprice`) OVER () AS `all`, SUM(`v`.`inv_qty`) OVER () AS `n` FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid` WHERE `v`.`inv_userid` = ? ORDER BY `v`.`inv_qty` * `i`.`itmsellprice` DESC, `i`.`itmname` LIMIT 4', [$x['id']]);
    if ($rows === []) {
        return ['say' => 'Nothing. It is a very light bag.', 'go' => [['shops.php', 'The shops']], 'pool' => 'poor', 'then' => ['canbuy', 'earn', 'gear']];
    }
    return ['say' => mate_n($rows[0]['n'], 'thing') . ', which a shop would give you ' . mate_m($rows[0]['all']) . ' for. The best of it: ' . mate_list(array_map(fn (array $r): string => ((int)$r['inv_qty'] > 1 ? (int)$r['inv_qty'] . ' x ' : '') . e($r['itmname']), $rows)) . '. Other players may pay more than a shop will.', 'go' => [['inventory.php', 'Your bag'], ['itemmarket.php', 'The market']],
        'then' => ['gear', 'price', 'canbuy']];
}

function mate_a_gear(array $x): array
{
    global $db;
    $ir = $x['ir'];
    $k = kit_me($x['id']);
    $gun = $k['gear']['equip_primary'] ?? null;
    $coat = $k['gear']['equip_armor'] ?? null;
    $have = mate_purse($ir);
    $up = $db->all("(SELECT 'weapon' AS `k`, `itmid`, `itmname`, `itmbuyprice`, `weapon` AS `n` FROM `items` WHERE `itmbuyable` = 1 AND `weapon` > ? AND `itmbuyprice` BETWEEN 1 AND ? ORDER BY `weapon` DESC, `itmbuyprice` LIMIT 1)
        UNION ALL (SELECT 'armour', `itmid`, `itmname`, `itmbuyprice`, `armor` FROM `items` WHERE `itmbuyable` = 1 AND `armor` > ? AND `itmbuyprice` BETWEEN 1 AND ? ORDER BY `armor` DESC, `itmbuyprice` LIMIT 1)", [(int)($gun['weapon'] ?? 0), max(1, $have), (int)($coat['armor'] ?? 0), max(1, $have)]);
    $up = array_column($up, null, 'k');
    $say = ($gun === null ? 'Your bare hands' : '<b>' . e($gun['itmname']) . '</b> (' . (int)$gun['weapon'] . ')') . ' and ' . ($coat === null ? 'an ordinary shirt' : '<b>' . e($coat['itmname']) . '</b> (' . (int)$coat['armor'] . ')') . '.';
    $keep = [];
    foreach (['weapon', 'armour'] as $kind) {
        if (isset($up[$kind])) {
            $say .= ' The best ' . $kind . ' you could pay for today is ' . e($up[$kind]['itmname']) . ' (' . (int)$up[$kind]['n'] . '), ' . mate_m($up[$kind]['itmbuyprice']) . '.';
            $keep = $keep ?: ['thing' => 'i' . $up[$kind]['itmid']];
        }
    }
    if ($up === []) {
        $say .= ' No shop has anything better that you could pay for today.';
    }
    if ($k['lent'] !== []) {
        $say .= ' Your gang has also lent you ' . mate_list(array_map(fn (array $i): string => e($i['itmname']), $k['lent'])) . ', and that is what you would use.';
    }
    return ['say' => $say, 'go' => [['shops.php', 'The shops'], ['inventory.php', 'Your bag']], 'mood' => $gun === null ? 'cross' : 'calm', 'pool' => $gun === null ? 'warn' : 'plain', 'then' => ['shop', 'saving', 'target'], 'keep' => $keep, 'why' => 'The number is what it adds in a fight. A bigger number with a weak arm behind it still loses to somebody who trains.'];
}

function mate_a_skill(array $x): array
{
    $rows = ability_rows($x['id']);
    $p = (int)$x['ir']['level'] - skill_spent($rows);
    $ranks = array_intersect_key($rows, MCC_SKILLS);
    $can = array_filter(array_keys(MCC_SKILLS), fn (string $k): bool => skill_blocked($k, $ranks, $p) === null);
    return ['say' => $p > 0 ? 'You have ' . mate_n($p, 'point') . ' to spend.' . ($can !== [] ? ' Open to you now: ' . mate_list(array_map(fn (string $k): string => e(MCC_SKILLS[$k]['name']), array_slice($can, 0, 3))) . '.' : '') . ' The first time you take them all back is free, so nothing is a disaster.' : 'None. You get one with each level, and you have spent all of yours.',
        'go' => [['skills.php', 'Your skills']], 'mood' => $p > 0 ? 'pleased' : 'calm', 'pool' => $p > 0 ? 'todo' : 'plain', 'then' => ['level', 'crime', 'edge']];
}

function mate_a_gold(array $x): array
{
    $n = (int)$x['ir']['crystals'];
    return ['say' => mate_n($n) . ' gold. ' . ($n > 0 ? 'It buys time and small comforts, and there are always people who would give you money for it.' : 'It turns up in rewards, medals and now and then in somebody\'s pocket.'), 'go' => [['crystalshop.php', 'What it buys'], ['cmarket.php', 'What people pay for it']], 'then' => ['money', 'daily', 'season']];
}

function mate_a_age(array $x): array
{
    $at = (int)$x['ir']['signedup'];
    $d = $at > 0 ? intdiv(max(0, $x['now'] - $at), 86400) : (int)$x['ir']['daysold'];
    return ['say' => $d < 1 ? 'You arrived today. It does get easier. Then it gets harder. Then you own a lighthouse.' : mate_n($d, 'day') . ', since ' . date('j F Y', $at > 0 ? $at : $x['now'] - $d * 86400) . '. You were number ' . number_format($x['id']) . ' through the door.', 'go' => [['history.php', 'What has happened here']], 'then' => ['record', 'medal', 'know']];
}

function mate_a_wed(array $x): array
{
    $s = marriage_spouse($x['id']);
    return $s === null ? ['say' => 'You are not. A ring is ' . mate_m(MCC_RING_PRICE) . ', which I only mention.' . (preg_match('/\bmarry me\b/', $x['hear']['flat'] ?? '') ? ' And no. I am a machine, and you have not even dusted me.' : ''), 'go' => [['marriage.php', 'The registry']], 'then' => ['opinion', 'money']]
        : ['say' => 'To <b>' . e($s['username']) . '</b>, since ' . date('j F Y', (int)$s['since']) . '. If that is news to you, I would not mention it at home.', 'go' => [['marriage.php', 'The two of you']], 'mood' => 'pleased', 'pool' => 'good', 'then' => ['house', 'opinion']];
}

const MATE_KINDS = ['crime_success' => 'chance at crimes', 'crime_pay' => 'what crimes pay', 'exp_gain' => 'experience', 'gym_gain' => 'the gym', 'job_pay' => 'your wage', 'heist_pay' => 'what heists pay', 'heist_success' => 'chance at heists', 'fight_damage' => 'how hard you hit', 'fight_guard' => 'how much you stand', 'mug_pay' => 'what you take off people',
    'jail_time' => 'time off in jail', 'hospital_time' => 'time off in hospital'];

function mate_a_edge(array $x): array
{
    $have = [];
    foreach (MATE_KINDS as $k => $name) {
        $n = bonus_percent($x['id'], $k);
        if ($n !== 0) {
            $have[$k] = $n;
        }
    }
    arsort($have);
    if ($have === []) {
        return ['say' => 'None. You are getting by on what you were born with. Skills, a good outfit, a degree, a pet and the weather can all add to it.', 'go' => [['edge.php', 'Where they come from']], 'pool' => 'nothing', 'then' => ['skill', 'gear', 'course']];
    }
    $k = (string)array_key_first($have);
    $from = bonus_parts($x['id'], $k)[0] ?? null;
    return ['say' => ucfirst(mate_list(array_map(fn (string $k, int $n): string => MATE_KINDS[$k] . ' <b>' . ($n > 0 ? '+' : '') . $n . ($k === 'crime_success' || $k === 'heist_success' ? '' : '%') . '</b>', array_slice(array_keys($have), 0, 5), array_slice($have, 0, 5)))) . '.' . ($from !== null ? ' The most of the first comes from: ' . e((string)$from[0]) . '.' : ''),
        'go' => [['edge.php', 'All of it']], 'mood' => 'pleased', 'pool' => 'good', 'then' => ['skill', 'crime', 'train']];
}

function mate_a_record(array $x): array
{
    $d = once('mate_progress', fn (): array => progress_all($x['id']));
    $say = [];
    foreach (['crimes' => ['crime', 'come off', 'crimes'], 'fights_won' => ['fight', 'won', 'fights'], 'gym' => ['session', 'in the gym', 'sessions'], 'missions' => ['mission', 'done', 'missions'], 'heists' => ['heist', 'done', 'heists'], 'travel' => ['trip', 'taken', 'trips'], 'crafted' => ['thing', 'made', 'things'], 'cars_stolen' => ['car', 'lifted', 'cars']] as $k => [$one, $did, $many]) {
        if (($d[$k] ?? 0) > 0) {
            $say[] = mate_n($d[$k], $one, $many) . ' ' . $did;
        }
    }
    return ['say' => $say === [] ? 'So far, nothing that anybody has written down. A clean page. I am almost jealous.' : ucfirst(mate_list($say)) . '.', 'go' => [['achievements.php', 'Your medals'], ['criminal.php', 'Add to it']], 'pool' => $say === [] ? 'nothing' : 'good', 'mood' => 'thinking', 'then' => ['medal', 'age', 'rank']];
}

// ---- trouble

/** The player's last fights, as either side, that have an end. Their own rows only. */
function mate_fights(array $x): array
{
    global $db;
    return once('mate_fights', fn (): array => $db->all("SELECT `f`.*, `a`.`username` AS `a_name`, `d`.`username` AS `d_name` FROM `v4_fights` AS `f` LEFT JOIN `users` AS `a` ON `a`.`userid` = `f`.`attacker` LEFT JOIN `users` AS `d` ON `d`.`userid` = `f`.`defender`
        WHERE (`f`.`attacker` = ? OR `f`.`defender` = ?) AND `f`.`state` NOT IN ('on', 'face') AND `f`.`turn` > 0 ORDER BY `f`.`ended` DESC, `f`.`id` DESC LIMIT 12", [$x['id'], $x['id']]));
}

/** What a finished fight's own record says of it: turns, blows landed, what each did, and what each was working with. */
function mate_fight_facts(array $f, int $id): array
{
    $me = (int)$f['attacker'] === $id ? 'a' : 'd';
    $you = $me === 'a' ? 'd' : 'a';
    $n = ['a' => ['swings' => 0, 'hits' => 0, 'did' => 0, 'crit' => 0], 'd' => ['swings' => 0, 'hits' => 0, 'did' => 0, 'crit' => 0]];
    foreach ($f['log'] as $b) {
        if (!isset($n[$b['side']]) || ($b['move'] ?? '') === 'guard') {
            continue;
        }
        $n[$b['side']]['swings']++;
        $n[$b['side']]['hits'] += (int)($b['damage'] ?? 0) > 0 ? 1 : 0;
        $n[$b['side']]['did'] += (int)($b['damage'] ?? 0);
        $n[$b['side']]['crit'] += ($b['result'] ?? '') === 'crit' ? 1 : 0;
    }
    return ['me' => $n[$me], 'them' => $n[$you], 'my' => $f['kit'][$me], 'their' => $f['kit'][$you], 'began' => (int)($f['kit']['from'][$me === 'a' ? 0 : 1] ?? $f["{$me}_max"]), 'max' => (int)$f["{$me}_max"], 'name' => (string)($f[$you . '_name'] ?? ''), 'them_id' => (int)$f[$me === 'a' ? 'defender' : 'attacker'], 'side' => $me];
}

function mate_a_lost(array $x): array
{
    $lost = null;
    foreach (mate_fights($x) as $f) {
        $mine = (int)$f['attacker'] === $x['id'];
        if ($mine ? $f['state'] === 'lost' : ($f['state'] === 'won' || $f['state'] === 'done' || $f['state'] === 'lapsed')) {
            $lost = fight_unpack($f);
            if ($lost !== null && !empty($lost['log'])) {
                $lost += ['a_name' => $f['a_name'], 'd_name' => $f['d_name']];
                break;
            }
            $lost = null;
        }
    }
    if ($lost === null) {
        return ['say' => 'I have nothing written down for you losing a fight this week. The records are kept seven days. Either it was longer ago, or you are being modest.', 'go' => [['stance.php', 'Your fights']], 'mood' => 'pleased', 'pool' => 'nothing', 'then' => ['target', 'gear', 'train']];
    }
    $f = mate_fight_facts($lost, $x['id']);
    $me = $f['my'];
    $th = $f['their'];
    $why = [];
    $arm = fn (array $k): int => max([MCC_FIGHT_FISTS, ...array_column($k['weapons'], 1)]);
    $gap = fn (float $a, float $b): float => $b / max(1, $a);
    if ($f['began'] < $f['max'] * 0.6) {
        $why['hurt'] = [2.2, 'You began it with ' . mate_n($f['began']) . ' of ' . $f['max'] . ' health. That is half a fight lost before the bell.'];
    }
    // which way it went and by roughly how much, and never what the other one has: people pay to be told that
    $by = fn (float $g): string => $g >= 3 ? 'a great deal' : ($g >= 1.6 ? 'a good deal' : 'a bit');
    $quick = $gap((float)$me['agility'], (float)$th['agility']);
    $why['agility'] = [$quick, 'They were ' . $by($quick) . ' quicker than you. You landed ' . $f['me']['hits'] . ' of ' . $f['me']['swings'] . ', they landed ' . $f['them']['hits'] . ' of ' . $f['them']['swings'] . '.'];
    $hard = $gap((float)$me['strength'], (float)$th['strength']);
    $why['strength'] = [$hard, 'They hit ' . $by($hard) . ' harder than you: ' . mate_n($f['them']['did']) . ' off you by the end of it.'];
    $tough = $gap((float)$me['guard'], (float)$th['guard']);
    $why['guard'] = [$tough, 'They felt it ' . $by($tough) . ' less than you did. That is guard.'];
    $why['weapon'] = [$gap($arm($me), $arm($th)), $arm($me) <= MCC_FIGHT_FISTS ? 'They brought a weapon and you brought your hands.' : 'They had the better weapon.'];
    $why['armour'] = [$gap((int)$me['armour'] + 5, (int)$th['armour'] + 5), (int)$me['armour'] === 0 ? 'They were wearing something and you were not.' : 'They were better covered than you.'];
    uasort($why, fn (array $a, array $b): int => $b[0] <=> $a[0]);
    $top = array_filter($why, fn (array $w): bool => $w[0] > 1.12);
    $k = (string)array_key_first($top);
    $fix = ['hurt' => ['Heal first next time.', 'inventory.php', 'Your bag'], 'agility' => ['Train agility.', 'gym.php', 'The gym'], 'strength' => ['Train strength.', 'gym.php', 'The gym'], 'guard' => ['Train guard.', 'gym.php', 'The gym'], 'weapon' => ['Buy something with an edge.', 'shops.php', 'The shops'], 'armour' => ['Buy a better coat.', 'shops.php', 'The shops']][$k] ?? ['', 'stance.php', 'Your fight orders'];
    $say = 'Against <b>' . e($f['name'] !== '' ? $f['name'] : 'somebody who has since left') . '</b>, ' . talk_ago((int)$lost['ended'], $x['now']) . '. ' . ($top === [] ? 'On paper there was nothing in it. Some nights it goes the other way.' : implode(' ', array_column(array_slice($top, 0, 2), 1)) . ' ' . $fix[0]);
    $go = [[$fix[1], $fix[2]]];
    if ($f['side'] === 'd') {
        $go[] = ['stance.php?fight=' . (int)$lost['id'], 'Watch it again'];
    }
    return ['say' => $say, 'go' => $go, 'mood' => 'sorry', 'pool' => 'lostfight', 'then' => ['beat', 'train', 'gear', 'orders'], 'keep' => ['who' => $f['them_id']], 'offer' => 'train',
        'why' => 'I read the record of the fight itself, blow by blow. You landed ' . $f['me']['hits'] . ' and took ' . $f['them']['hits'] . '. It is how things stood that night, not now.'];
}

function mate_a_who(array $x): array
{
    global $db;
    $out = [];
    $seen = [];
    foreach (mate_fights($x) as $f) {
        if ((int)$f['defender'] === $x['id']) {
            [$words] = orders_ended((string)$f['state'], (string)$f['ending']);
            $out[] = [(int)$f['ended'], '<b>' . e((string)($f['a_name'] ?? 'Somebody who has since left')) . '</b>, ' . talk_ago((int)$f['ended'], $x['now']) . '. ' . mate_dot($words), 'stance.php?fight=' . (int)$f['id'], 'See how it went', (int)$f['attacker']];
            $seen[] = strtolower((string)$f['a_name']);
        }
    }
    // and whatever else the game wrote to them about it, in its own words: if it did not say who, neither do I
    foreach ($db->all("SELECT `evTIME`, `evTEXT` FROM `events` WHERE `evUSER` = ? AND `evTIME` > ? AND (`evTEXT` LIKE '%mugged%' OR `evTEXT` LIKE '%robbed%' OR `evTEXT` LIKE '%attacked%' OR `evTEXT` LIKE '%broke in%' OR `evTEXT` LIKE '%stole%' OR `evTEXT` LIKE '%burgl%' OR `evTEXT` LIKE '%lifted%' OR `evTEXT` LIKE '%went through%')
        ORDER BY `evTIME` DESC, `evID` DESC LIMIT 8", [$x['id'], $x['now'] - 7 * 86400]) as $ev) {
        $t = mate_plain_text((string)$ev['evTEXT']);
        foreach ($seen as $s) {
            if ($s !== '' && str_contains(strtolower($t), $s)) {
                continue 2;
            }
        }
        $out[] = [(int)$ev['evTIME'], 'Your events say, ' . talk_ago((int)$ev['evTIME'], $x['now']) . ': &quot;' . $t . '&quot;', 'events.php', 'Your events', 0];
    }
    usort($out, fn (array $a, array $b): int => $b[0] <=> $a[0]);
    if ($out === []) {
        return ['say' => 'Nobody, in the last seven days, that anybody has told you or me about.', 'mood' => 'pleased', 'pool' => 'nothing', 'go' => [['events.php', 'Your events']], 'then' => ['safe', 'bounty', 'spent']];
    }
    $rest = array_map(fn (array $o): array => array_slice($o, 1, 3), array_slice($out, 1));
    $go = [[$out[0][2], $out[0][3]]];
    if ($out[0][4] > 0) {
        $go[] = ['viewuser.php?u=' . $out[0][4], 'Their profile'];
    }
    return ['say' => $out[0][1] . ($rest !== [] ? ' There ' . (count($rest) === 1 ? 'is one more' : 'are ' . count($rest) . ' more') . ' this week.' : ''), 'go' => $go, 'list' => $rest, 'mood' => 'cross', 'pool' => 'robbed', 'then' => ['lost', 'beat', 'safe', 'orders'], 'keep' => $out[0][4] > 0 ? ['who' => $out[0][4]] : [], 'offer' => $out[0][4] > 0 ? 'beat' : 'safe',
        'why' => 'It is out of your own fight records and your own events. If somebody was careful enough not to leave a name, then I do not have it either.'];
}

/** Who a question is about: named in it, or the one last talked about. */
function mate_whom(array $x): ?array
{
    global $db;
    if ($x['hear']['who'] !== null) {
        return $x['hear']['who'];
    }
    if ($x['hear']['stranger'] ?? false) {
        return null;
    }
    $id = (int)($x['ctx']['who'] ?? 0);
    return $id > 0 ? $db->row('SELECT `userid`, `username` FROM `users` WHERE `userid` = ?', [$id]) : null;
}

function mate_a_beat(array $x): array
{
    $who = mate_whom($x);
    if ($who === null) {
        return ['say' => 'Who? Give me the name as it is written on their profile and I will tell you how it looks.', 'go' => [['searchname.php', 'Find somebody']], 'mood' => 'thinking', 'pool' => '', 'then' => ['target', 'stats', 'gear']];
    }
    $them_id = (int)$who['userid'];
    if ($them_id === $x['id']) {
        return ['say' => 'You against you. It would go on for some time, and you would lose.', 'pool' => '', 'mood' => 'smug', 'then' => ['target']];
    }
    $f = fight_fighters([$x['id'], $them_id]);
    if (!isset($f[$x['id']], $f[$them_id])) {
        return ['say' => 'I cannot get a look at them.', 'pool' => ''];
    }
    $me = $f[$x['id']];
    $them = $f[$them_id];
    $why = fight_refusal($me, $them);
    $name = '<b>' . e($who['username']) . '</b>';
    if ($why !== null && !str_starts_with($why, 'A fight takes') && !str_starts_with($why, 'You are out cold')) {
        if (str_contains($why, 'same city')) {                          // it says which city. That is for their profile to say, and not for me
            $why = $name . ' is not in this city, and you would have to be.';
        }
        return ['say' => 'Not now, whatever I think of it. ' . $why, 'go' => [['viewuser.php?u=' . $them_id, 'Their profile']], 'mood' => 'thinking', 'then' => ['target', 'person', 'safe'], 'keep' => ['who' => $them_id]];
    }
    [$words, $tone, $detail] = fight_read($me['kit'], $them['kit'], max(1, (int)$me['hp']), max(1, (int)$them['hp']));
    return ['say' => 'You and ' . $name . '. <b>' . $words . '.</b> ' . $detail . ($why !== null ? ' But: ' . lcfirst($why) : ''), 'go' => [['attack.php?ID=' . $them_id, 'Look them in the eye'], ['viewuser.php?u=' . $them_id, 'Their profile']], 'mood' => $tone === 'good' ? 'pleased' : ($tone === 'bad' ? 'sorry' : 'thinking'),
        'pool' => $tone === 'good' ? 'good' : ($tone === 'bad' ? 'warn' : 'plain'), 'then' => ['gear', 'train', 'energy', 'safe'], 'keep' => ['who' => $them_id], 'why' => 'It is how many turns each of you would need to put the other down, as you both stand this minute. It is the same reading the page gives you before you start. It is not a promise.'];
}

function mate_a_target(array $x): array
{
    return ['say' => 'There is a page for that, and it knows who is awake, in this city and near your size. For practice without a grudge, the battle tent keeps people who are paid to be hit. Give me a name and I will tell you how I think it would go.', 'go' => [['targets.php', 'Who is about'], ['battletent.php', 'The battle tent']], 'mood' => 'thinking', 'then' => ['gear', 'energy', 'stats']];
}

function mate_a_safe(array $x): array
{
    $ir = $x['ir'];
    $risk = intdiv((int)$ir['money'] * MCC_BANK_MUG_PERCENT, 100);
    $rest = (int)home_facts($ir)['rest'];
    $say = $rest > $x['now'] ? 'For now. You are being left alone until ' . ready_clock($rest, $x['now']) . '. ' : 'As safe as anybody here, which is to say no. ';
    $say .= (int)$ir['money'] > 0 ? 'A mugger could take up to ' . MCC_BANK_MUG_PERCENT . '% of your pocket, ' . mate_m($risk) . ' as it stands, and more if they are good at it. ' : 'You have nothing in your pocket, which is the best lock there is. ';
    $say .= (int)$ir['bankmoney'] >= 0 ? 'What is in the bank they cannot touch.' : 'A bank account is ' . mate_m(MCC_BANKS['bankmoney']['open']) . ', once, and what is in it they cannot touch.';
    return ['say' => $say . ' Your fight orders decide how you do when you are not looking.', 'go' => [['bank.php', 'The bank'], ['stance.php', 'Fight orders'], ['bodyguards.php', 'Bodyguards']], 'mood' => 'thinking', 'pool' => 'warn', 'then' => ['orders', 'bounty', 'who']];
}

function mate_a_orders(array $x): array
{
    return ['say' => 'When somebody comes for you and you are not here, you fight by the orders you left: how to begin, and what to do when it goes well or badly. If you left none, you do what comes naturally, which is to be predictable. The page also shows how each of the last week\'s fights went, blow by blow.', 'go' => [['stance.php', 'Your fight orders']], 'then' => ['who', 'lost', 'safe']];
}

/** Every crime they could do now, with the chance the page would show: [['c' => row, 'odds', 'worth'], ...], best value first. */
function mate_crimes(array $x): array
{
    return once('mate_odds', function () use ($x): array {
        $ir = $x['ir'];
        $row = caper_row($x['id']);
        $bonus = bonus_percent($x['id'], 'crime_success');
        $out = [];
        foreach (crime_board($x['id']) as $g) {
            $points = array_sum(caper_points($g['trade'], $ir, $row));
            foreach ($g['crimes'] as $c) {
                try {
                    $odds = crime_odds((string)$c['crimePERCFORM'], $ir, crime_extra(0, $bonus, (int)$c['done'], 0)['chance'], $points);
                } catch (Throwable) {
                    continue;
                }
                $out[] = ['c' => $c, 'odds' => $odds['chance'], 'shut' => weather_crime_shut($c, (int)$ir['location']), 'worth' => $odds['chance'] / 100 * (int)$c['crimeSUCCESSMUNY'] / max(1, (int)$c['crimeBRAVE'])];
            }
        }
        usort($out, fn (array $a, array $b): int => $b['worth'] <=> $a['worth']);
        return $out;
    });
}

function mate_a_crime(array $x): array
{
    $ir = $x['ir'];
    $can = array_values(array_filter(mate_crimes($x), fn (array $k): bool => (int)$k['c']['crimeBRAVE'] <= (int)$ir['maxbrave'] && $k['shut'] === ''));
    $good = array_values(array_filter($can, fn (array $k): bool => $k['odds'] >= 60)) ?: $can;
    if (mate_held($ir) !== null) {
        return ['say' => 'You are in ' . mate_held($ir)[0] . '. The only crime open to you is what they call lunch.', 'mood' => 'sorry', 'pool' => 'hurt', 'then' => ['locked', 'next']];
    }
    if ($good === []) {
        return ['say' => 'There is nothing on the board you have the brave for.', 'go' => [['criminal.php', 'Crimes']], 'then' => ['brave', 'earn']];
    }
    $k = $good[0];
    $safe = $can;
    usort($safe, fn (array $a, array $b): int => [$b['odds'], $b['worth']] <=> [$a['odds'], $a['worth']]);
    $short = (int)$k['c']['crimeBRAVE'] > (int)$ir['brave'];
    $link = fn (array $k): string => "criminal.php?c={$k['c']['crimeID']}#crime-{$k['c']['crimeID']}";
    $say = '<b>' . e($k['c']['crimeNAME']) . '</b>. It comes off ' . mate_n($k['odds']) . ' times in a hundred for you, and nothing you could rely on pays better for the brave it takes: ' . (int)$k['c']['crimeBRAVE'] . ' of your ' . (int)$ir['brave'] . '.' . ($short ? ' So not yet.' : '');
    if ($safe[0]['c']['crimeID'] !== $k['c']['crimeID'] && $safe[0]['odds'] > $k['odds']) {
        $say .= ' The surest is ' . e($safe[0]['c']['crimeNAME']) . ', ' . mate_n($safe[0]['odds']) . ' in a hundred.';
    }
    return ['say' => $say, 'go' => [[$link($k), 'Look at it'], ['criminal.php', 'All of them']], 'mood' => 'thinking', 'list' => array_map(fn (array $k): array => ['<b>' . e($k['c']['crimeNAME']) . '</b>, ' . mate_n($k['odds']) . ' in a hundred, for ' . (int)$k['c']['crimeBRAVE'] . ' brave.', $link($k), 'Look at it'], array_slice($good, 1, 5)), 'then' => ['brave', 'heat', 'odds'],
        'keep' => ['crime' => (int)$k['c']['crimeID']], 'why' => 'I multiplied the chance the page shows you by what it pays, and divided by the brave it costs. I left out anything under sixty in a hundred. I am a cautious appliance.'];
}

function mate_a_odds(array $x): array
{
    $id = (int)($x['hear']['crime'] ?: ($x['ctx']['crime'] ?? 0));
    foreach (mate_crimes($x) as $k) {
        if ((int)$k['c']['crimeID'] === $id) {
            $need = (int)$k['c']['crimeBRAVE'];
            $most = (int)$x['ir']['maxbrave'];
            return ['say' => '<b>' . e($k['c']['crimeNAME']) . '</b>: ' . mate_n($k['odds']) . ' in a hundred for you, and it takes ' . mate_n($need) . ' brave.' . ($k['shut'] !== '' ? ' Not at this hour, though: ' . lcfirst(e($k['shut'])) . '.' : '') . ($need > $most ? ' You can only hold ' . $most . ', so that is for a later you.' : ($need > (int)$x['ir']['brave'] ? ' You have ' . (int)$x['ir']['brave'] . '.' : '')) . ((int)$k['c']['done'] > 0 ? ' You have done it ' . mate_n($k['c']['done'], 'time') . '.' : ''),
                'go' => [["criminal.php?c={$id}#crime-{$id}", 'Look at it']], 'mood' => $k['odds'] >= 60 ? 'pleased' : 'thinking', 'pool' => $k['odds'] >= 60 ? 'plain' : 'warn', 'then' => ['crime', 'brave', 'heat'], 'keep' => ['crime' => $id], 'why' => 'It is the chance the page would show you before you commit. Skill, a kit, the hour and the city all move it, so ask me again later.'];
        }
    }
    return mate_a_crime($x);
}
