<?php
declare(strict_types=1);

/**
 * LMCodes: landmarks. One place in every city with something to do that can be done nowhere else (landmark.php).
 *
 * A city's landmark goes by its number, as its skyline and its climate do. There are eight ways one can work, and no two
 * of the same kind are dressed or tuned alike; a city the owner has added gets the milestone, which suits anywhere.
 *
 *     bless    something that helps a little for a few hours, once in 20: the Lantern and the milestone let you choose,
 *              the clock at Vesper decides by the hour, and the springs do more the longer you have stayed away
 *     mark     three tries a week at a game of nerve, against the best mark of the week (engine/mods/LandmarkGames.php)
 *     pots     let down, and hauled when you are next there: by whichever ground you chose
 *     tub      left filling at the bottom of a shaft, by the hour, for up to two days
 *     grow     a plant that takes its colour from the city you came from
 *     swap     leave something you own and come back for something else
 *     order    bring a man something that is sold only in another city
 *     market   three things no shop sells, at night and at dawn
 *     sign     your name over the strip until somebody pays more
 *
 * Nothing here spoils, runs out or is lost by staying away: what is left waits for ever, and a rest is counted from the
 * last visit and not by the day.
 *
 * MONEY, as percent of an ordinary day (ordinary_day()), and only for somebody who can reach the city:
 *     pots 0.5 to 2 a haul, at best 1.3 a day; tub 0.96 a day; order 1.2 a day; grow 0.3, and 0.9 once for each colour;
 *     a mark 0.2 a try and 1 for beating the house, so 1.6 a week each, 0.9 a day for the four of them.
 * All of it, every day, is 4.7% and needs level 86 and seven fares a day. One city on the way to somewhere else is about 1%.
 * The rest costs money: a round, a coin, the market (2.6 times what a thing sells for), the sign. The swap never gives back
 * more than it was given.
 */
const MCC_LANDMARK_REST = 20 * 3600;       // between one go and the next, where there is a rest: less than a day, so nobody's hour creeps later
/**
 * city => how it works, its name, its picture on a stamp, what a traveller is told of it, and what stands under its name.
 * No line may name its city: the owner may have renamed it.
 */
const MCC_LANDMARKS = [
    0 => ['bless', 'The Milestone', 'flag', 'An old stone that knows how far everywhere else is. Touch it before a journey.', 'Nobody remembers who put it up. Everybody who leaves town puts a hand on it, and denies it.'],
    1 => ['bless', 'The Lantern', 'lamp', 'A bar that has never been seen to close. Buy a round and sit with whoever you need.', 'Mags has three tables, one rule and no clock. The rule is that the first drink is not for you.'],
    2 => ['market', 'The Night Market', 'moon', 'Under the pier, after dark. Three things a night that no shop will sell you.', 'It comes up with the lamps, among the piles, and it is gone when the harbour office opens. Nobody has ever been able to find a stallholder by day.'],
    3 => ['bless', 'The Quarrel Clock', 'clock', 'Four brass figures take turns to come out. The one you tip is the one that helps, so mind the hour.', 'Four families paid for it, and none would share a face. So each has an hour, and at the end of it is dragged indoors by the next.'],
    4 => ['mark', 'The Big Hammer', 'hammer', 'Forty tons on a chain and an egg on the anvil. Closest wins. Three tries a week.', 'It was built to stamp out bridges. On Sundays the forge hands put an egg under it, and find out who has the lightest touch in the works.'],
    5 => ['grow', 'The Glasshouse', 'leaf', 'Leave a cutting and come back. It flowers in a colour that depends on the city you came from.', 'The orchid in here has no colour of its own. It takes one from the coat of whoever plants it, and the coat has it from the last town.'],
    6 => ['sign', 'The Big Sign', 'sun', 'Eleven hundred bulbs over the strip. They will spell your name until somebody pays more.', 'It has sold soap, war bonds and a senator. It will say whatever it is paid to, in lights you can read from a ship.'],
    7 => ['pots', 'The Pot Line', 'anchor', 'Let your pots down off the rocks and haul them next time you pass. The heaviest of the week goes on the board.', 'Three grounds, one rope, and a keeper who will watch your floats and swear he never saw them. They hold until you come back, however long that is.'],
    8 => ['mark', 'The Bell Run', 'bell', 'A borrowed bicycle, a very steep hill, and the noon bells to beat. Three tries a week.', 'From the bell tower to the river there are five corners and one rule: you must be on the bicycle at the bottom. The dons keep times. They have kept them for ninety years.'],
    9 => ['tub', 'The Blind Shaft', 'pick', 'Send a tub down an old shaft and wind it up when you are next there. The longer it is left, the fuller it comes.', 'Nobody has ever heard a stone hit the bottom. The men who work it are paid by the tub, and they fill yours for as long as you leave it with them.'],
    10 => ['bless', 'The Three Springs', 'rain', 'Three hot pools in the snow. They do you more good the longer you have stayed away.', 'The doctors send people here for a month. The attendant, who has seen the doctors, says that once in a while does more good, and that once a week does none.'],
    11 => ['order', 'The Back Door', 'hall', 'A clerk behind the Ministry wants things from other cities, and cannot be seen to ask.', 'The front has pillars and takes six weeks. The back has a hatch, a bulb and Mr Fitch, who can only say what he wants to somebody who was never here.'],
    12 => ['mark', 'The Blind Gun', 'crosshair', 'Five shells at a target you cannot see. A voice says over, or short. Three tries a week.', 'The fleet practises in all weathers, chiefly this one. A barge is towed about somewhere out in the grey. You are told how you did by telephone.'],
    13 => ['mark', 'The Nine Candles', 'swords', 'Put out his candles before he touches you. Stop when you like. Three tries a week.', 'The old master no longer teaches. He sits you down across a table of nine candles, picks up a sword as thin as a wire, and invites you to put them out.'],
    14 => ['swap', 'Window C', 'key', 'Leave something overnight. In the morning there is something else in the locker.', 'There is a window with a bell and no clerk. You put a thing in the drawer and it closes. The form says only: Goods left will be considered.'],
];

/** What helps where: choice => [name, kind of bonus, percent, what it is]. 'cost' is percent of a day's work, 'hours' how long it lasts. */
const MCC_LANDMARK_BOONS = [
    0 => ['cost' => 0, 'hours' => 3, 'say' => 'Which side do you touch?', 'of' => [
        ['The top', 'crime_pay', 2, 'Worn smooth. For a day that pays.'], ['The side away from the road', 'jail_time', 8, 'Moss. For not being seen.'], ['The foot', 'hospital_time', 8, 'Cold. For getting up again.']]],
    1 => ['cost' => .3, 'hours' => 3, 'say' => 'Who gets the first drink?', 'of' => [
        ['The table by the door', 'jail_time', 10, 'Two men who can hear a police car start, streets away. They will tell you which way they came in.'],
        ['The table under the stairs', 'crime_pay', 3, 'Somebody who used to do what you do, and who still knows what things fetch.'],
        ['The nurse at the bar', 'hospital_time', 10, 'Coming off nights at the infirmary. Ask for her by name and they do not leave you in the corridor.']]],
    3 => ['cost' => .15, 'hours' => 6, 'say' => 'Who is out this hour?', 'of' => [
        ['The Merchant', 'crime_pay', 4, 'He weighs a purse, up and down, and is never satisfied.'], ['The Soldier', 'fight_damage', 4, 'She draws a sword as far as it will go, which is half way.'],
        ['The Thief', 'jail_time', 15, 'He looks left, he looks right, and the Merchant\'s purse is in his other hand.'], ['The Doctor', 'hospital_time', 15, 'He shakes his head over somebody lying down. On the last stroke they sit up.']]],
    10 => ['cost' => .3, 'hours' => 4, 'say' => 'Which will you get into?', 'of' => [
        ['The Still', 'gym_gain', 1, 'As warm as you are. After an hour you cannot tell where you stop.'], ['The Scald', 'hospital_time', 3, 'They lower you in. Nothing that has gone in there has stayed broken for long.'],
        ['The Plunge', 'fight_guard', 1, 'Ice, with a hole cut in it. Afterwards very little hurts.']]],
];
const MCC_SPRING_MOST = 6;                 // steps the springs can climb to: one for every day away, and two to begin with
/** The grounds a line of pots can go down on: [name, what they say of it, hours, percent of a day, chance in a hundred that the rope is cut, ounces from, to]. */
const MCC_POT_GROUNDS = [
    ['In the lee', 'Sand and weed, under the wall. Nothing big, and nothing goes wrong.', 6, .5, 0, 14, 90],
    ['The Teeth', 'Where the rock starts. What lives there has had to fight for it.', 18, 1.1, 8, 48, 260],
    ['Over the Constance', 'A ship went down there with the lamps lit. One rope in four comes up cut.', 40, 2.0, 25, 120, 720],
];
const MCC_POT_FOG = 125;                   // percent, hauled in fog
/** What comes up, by the weight in ounces: [up to, what]. */
const MCC_POT_CATCH = [[30, ['A bucket of whelks', 'Two shore crabs, still arguing']], [60, ['A brown crab with one good claw', 'A small, angry lobster']], [110, ['A good lobster', 'A spider crab the size of a hat']],
    [200, ['A blue lobster', 'A conger that did not want to come']], [340, ['A lobster older than the harbourmaster', 'A conger as long as the boat']], [9999, ['A crab with a ship\'s number on its back', 'A lobster nobody will stand next to']]];
const MCC_TUB_MOST = 48;                   // hours a tub goes on filling
const MCC_TUB_LEAST = 4;                   // and must be left
const MCC_TUB_HOUR = .04;                  // percent of a day, an hour
const MCC_TUB_FALL = 30;                   // chance in a hundred that the roof comes in and half of it is lost...
const MCC_TUB_PROPS = .2;                  // ...unless you pay for props: percent of a day
const MCC_TUB_FATHOM = 8;                  // hours of everybody's tubs that take the shaft a fathom deeper
/** What the seam is, by how deep they have got: [fathoms, what comes up]. */
const MCC_TUB_SEAMS = [[200, 'house coal'], [212, 'coal with ferns pressed in it'], [230, 'red iron'], [255, 'black glass'], [290, 'blue clay, warm to the hand'], [340, 'somebody else\'s pit props'], [400, 'tin, already cast into spoons'], [500, 'nothing they will describe']];
/** The orchid by the city it was carried from: [name, petal, deeper, throat]. 0 is one that has not been anywhere. */
const MCC_ORCHIDS = [0 => ['The plain white', '#E9E5D8', '#C9C2AE', '#B9A24A'], 1 => ['Lamplight', '#F0B646', '#C67F22', '#7A3516'], 2 => ['Harbour green', '#6FB79A', '#2F7A68', '#F1E7B8'], 3 => ['Old silver', '#C3CBD6', '#808DA3', '#5B3E7A'],
    4 => ['Furnace door', '#E8663A', '#A63322', '#FFD36B'], 5 => ['The home-grown', '#F4D7DF', '#D991A8', '#8F2F52'], 6 => ['Eleven hundred bulbs', '#FF7FB0', '#C93C86', '#FFE58A'], 7 => ['Sea fret', '#9FC3D1', '#5B8AA3', '#F3F6F4'],
    8 => ['Bachelor of Arts', '#7D6BC4', '#4B3B8F', '#E9C75B'], 9 => ['Grey snow', '#8C8984', '#55524F', '#E0563C'], 10 => ['Glacier', '#CFEFF5', '#7FC4D8', '#3E6FA8'], 11 => ['State purple', '#A2439B', '#6B2468', '#E8C468'],
    12 => ['Gunmetal', '#6E8291', '#3F5160', '#F09A4A'], 13 => ['First blood', '#C9303B', '#841A2A', '#F2E3C4'], 14 => ['The unlisted', '#1F2430', '#4A5470', '#8CF0C8']];
const MCC_ORCHID_PAY = [.3, .9];           // percent of a day: one she has had before, and a new one
const MCC_ORDER_PAY = 1.2;                 // percent of a day, on top of what the thing costs
const MCC_ORDER_MOST = 3;                  // it never costs more than this percent of a day
const MCC_SWAP_BAND = [60, 100];           // what comes out of the locker sells for, in percent of what went in
const MCC_SWAP_LEAST = 100;                // and what goes in sells for at least this
const MCC_MARKET_HOURS = [17, 9];          // up from the first of these, all night and through the dawn, until the second. New stock comes at noon
const MCC_MARKET_ASK = 2.6;                // times what a thing sells for
const MCC_MARKET_MOST = 3;                 // and nothing is there that would take longer than this many days to earn
const MCC_MARKET_EELS = .1;                // percent of a day for a bowl of eels, and they mend a quarter of you
const MCC_SIGN_FROM = 4000;                // the least the sign costs
const MCC_SIGN_STEP = 130;                 // percent of what the last one paid, straight after
const MCC_SIGN_FALL = 48 * 3600;           // and it falls to the least over this long
const MCC_SIGN_SAFE = 3600;                // nobody can take it down before this
const MCC_SIGN_MOST = 20000000;
const MCC_SIGN_LINES = ['Tonight and every night', 'Back by public demand', 'Ask for me by name', 'Wanted, and in demand', 'No refunds', 'Standing room only', 'As seen by several witnesses', 'I was home all evening'];
const MCC_LANDMARK_ALL = 14;               // the ones that count towards the nameplate

/** The landmark of a city: ['city' => its number here, or 0 for the milestone, 'kind', 'name', 'icon', 'line', 'lede']. */
function landmark_of(int $city): array
{
    $n = isset(MCC_LANDMARKS[$city]) ? $city : 0;
    [$kind, $name, $icon, $line, $lede] = MCC_LANDMARKS[$n];
    return ['city' => $n, 'kind' => $kind, 'name' => $name, 'icon' => $icon, 'line' => $line, 'lede' => $lede];
}

/** One line about a city's landmark, for wherever cities are listed. HTML, and it asks the database nothing. */
function landmark_line(int $city): string
{
    $l = landmark_of($city);
    return "<b>{$l['name']}.</b> <span>{$l['line']}</span>";
}

/** Percent of an ordinary day at a level, as a round sum. */
function landmark_sum(float $percent, int $level): int
{
    $sum = ordinary_day($level) * $percent / 100;
    $step = $sum < 1000 ? 5 : ($sum < 10000 ? 50 : 100);
    return max(10, (int)(round($sum / $step) * $step));
}

/** How a player stands with every landmark: city => ['first', 'uses', 'ready', 'state' => array]. One query. */
function landmark_mine(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_landmarks` WHERE `userid` = ?', [$userid]) as $r) {
        $out[(int)$r['city']] = landmark_row($r);
    }
    return $out;
}

function landmark_row(?array $r): array
{
    $state = json_decode((string)($r['state'] ?? ''), true);
    return ['first' => (int)($r['first'] ?? 0), 'uses' => (int)($r['uses'] ?? 0), 'ready' => (int)($r['ready'] ?? 0), 'state' => is_array($state) ? $state : []];
}

/** What a player has left somewhere, in a few words, or '': for the list of cities and for the page itself. */
function landmark_waiting(int $city, array $mine, ?int $now = null): string
{
    $now ??= time();
    $s = $mine['state'];
    $kind = landmark_of($city)['kind'];
    if ($kind === 'order') {
        return isset($s['item']) ? 'He wants ' . e($s['name']) : '';
    }
    $since = $kind === 'tub' && isset($s['at']) ? min(MCC_TUB_MOST, intdiv($now - (int)$s['at'], 3600)) : 0;
    if (!isset($s['at']) || !in_array($kind, ['pots', 'tub', 'grow', 'swap'], true)) {
        return '';
    }
    $done = ['pots' => 'Your pots are ready to haul', 'grow' => 'Your cutting has flowered', 'swap' => 'There is something in your locker'];
    return match (true) {
        $kind === 'tub' => $since >= MCC_TUB_MOST ? 'Your tub is full' : 'Your tub is ' . intdiv(100 * $since, MCC_TUB_MOST) . '% full',
        $mine['ready'] <= $now => $done[$kind],
        default => ['pots' => 'Your pots are down', 'grow' => 'Your cutting is growing', 'swap' => 'Your goods are being considered'][$kind] . ', ' . landmark_left($mine['ready'] - $now) . ' more',
    };
}

/** Seconds as somebody would say them. */
function landmark_left(int $seconds): string
{
    if ($seconds < 3600) {
        $m = max(1, (int)ceil($seconds / 60));
        return $m . ($m === 1 ? ' minute' : ' minutes');
    }
    $h = (int)ceil($seconds / 3600);
    return $h . ($h === 1 ? ' hour' : ' hours');
}

/**
 * One thing done at a landmark, once. $do gets the player's row (by reference: 'state' and 'ready' are written back), their
 * level, and the time. It returns the outcome [tone, title, text, gains], or a string saying why not, and then nothing has
 * changed. Whatever it touches is undone with it. Returns [done, the HTML to show].
 */
function landmark_do(int $userid, int $city, callable $do, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $out = 'Somebody was in front of you. Try again.';
    $new = false;
    $ok = $db->attempt(function () use ($db, $userid, $city, $do, $now, &$out, &$new): bool {
        $u = $db->row('SELECT `level`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($u === null || (int)$u['location'] !== $city || (int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            $out = 'You are not there any more.';
            return false;
        }
        $db->run('INSERT INTO `v4_landmarks` (`userid`, `city`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `uses` = `uses`', [$userid, $city]);
        $mine = landmark_row($db->row('SELECT * FROM `v4_landmarks` WHERE `userid` = ? AND `city` = ? FOR UPDATE', [$userid, $city]));
        $new = $mine['first'] === 0;
        $out = $do($mine, (int)$u['level'], $now);
        if (is_string($out)) {
            return false;
        }
        $db->exec('UPDATE `v4_landmarks` SET `first` = ?, `uses` = `uses` + 1, `ready` = ?, `state` = ? WHERE `userid` = ? AND `city` = ?', [$new ? $now : $mine['first'], $mine['ready'], json_encode($mine['state']), $userid, $city]);
        return true;
    });
    if (!$ok) {
        return [false, play_outcome('info', 'Not now', is_string($out) ? $out : 'Somebody was in front of you. Try again.')];
    }
    if ($new) {
        progress_max($userid, 'landmarks', (int)$db->value('SELECT COUNT(*) FROM `v4_landmarks` WHERE `userid` = ? AND `first` > 0 AND `city` BETWEEN 1 AND ?', [$userid, MCC_LANDMARK_ALL]));
        $out[2] .= " <span class='lm-new'>Your card has a new stamp on it: <b>" . landmark_of($city)['name'] . '</b>.</span>';
    }
    return [true, play_outcome($out[0], $out[1], $out[2], $out[3] ?? [])];
}

/** Everything the page can be asked to do. Returns the HTML of what came of it. */
function landmark_act(int $userid, int $city, string $do, int $v, int $n = 0): string
{
    $kind = landmark_of($city)['kind'];
    $r = match ("{$kind}/{$do}") {
        'bless/take' => landmark_bless($userid, $city, $v),
        'mark/begin' => landmark_try($userid, $city),
        'mark/move' => landmark_move($userid, $city, $v, $n),
        'pots/set' => landmark_pots_down($userid, $city, $v),
        'pots/haul' => landmark_pots_up($userid, $city),
        'tub/send' => landmark_tub_down($userid, $city, $v === 1),
        'tub/wind' => landmark_tub_up($userid, $city),
        'grow/plant' => landmark_plant($userid, $city),
        'grow/pick' => landmark_pick($userid, $city),
        'swap/leave' => landmark_leave($userid, $city, $v),
        'swap/open' => landmark_open($userid, $city),
        'order/ask' => landmark_ask($userid, $city),
        'order/give' => landmark_give($userid, $city),
        'market/buy' => landmark_buy($userid, $city, $v),
        'market/eels' => landmark_eels($userid, $city),
        'sign/light' => landmark_light($userid, $city, $v, $n),
        default => [false, play_expired()],
    };
    return $r[1];
}

// ---- something that helps for a while

/** What the clock has out at this hour: a choice in MCC_LANDMARK_BOONS[3]. */
function landmark_hour(?int $now = null): int
{
    return (int)date('G', $now ?? time()) % 4;
}

/** What a choice is worth to this player now: [kind, percent]. */
function landmark_worth(int $city, int $choice, array $mine, int $now): array
{
    [, $kind, $much] = MCC_LANDMARK_BOONS[$city]['of'][$choice];
    return [$kind, $city === 10 ? $much * landmark_steps($mine, $now) : $much];
}

/** How far the springs have climbed for somebody. */
function landmark_steps(array $mine, int $now): int
{
    return isset($mine['state']['last']) ? min(MCC_SPRING_MOST, 2 + intdiv(max(0, $now - (int)$mine['state']['last']), 86400)) : 4;
}

const MCC_LANDMARK_KINDS = ['crime_pay' => '%d%% more from crimes', 'jail_time' => '%d%% off time in jail', 'hospital_time' => '%d%% off time in hospital', 'fight_damage' => '%d%% more damage in fights', 'fight_guard' => '%d%% less damage taken', 'gym_gain' => '%d%% more from the gym'];

/** A bonus in words. */
function landmark_says(string $kind, int $much): string
{
    return sprintf(MCC_LANDMARK_KINDS[$kind] ?? '%d%%', $much);
}

/** What somebody has on them now from a landmark: [kind, percent, until, from which], or null. No query of its own beyond perks_of(). */
function landmark_boon(int $userid, ?int $now = null): ?array
{
    $p = explode(':', perks_of($userid)['landmark'] ?? '');
    return count($p) === 4 && (int)$p[2] > ($now ?? time()) ? [$p[0], (int)$p[1], (int)$p[2], (int)$p[3]] : null;
}

function landmark_bonus(int $userid, string $kind): int
{
    $b = landmark_boon($userid);
    return $b !== null && $b[0] === $kind ? $b[1] : 0;
}
bonus_provide('landmark_bonus', 'A landmark', 'landmark.php');

function landmark_bless(int $userid, int $city, int $choice, ?int $now = null): array
{
    $n = landmark_of($city)['city'];
    $all = MCC_LANDMARK_BOONS[$n];
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($userid, $n, $all, $choice): array|string {
        if (!isset($all['of'][$choice])) {
            return 'There is nobody there.';
        }
        if ($n === 3 && $choice !== landmark_hour($now)) {
            return e($all['of'][$choice][0]) . ' has just been dragged indoors. Look who is out now.';
        }
        if ($mine['ready'] > $now) {
            return 'Once is enough for today. Come back in ' . landmark_left($mine['ready'] - $now) . '.';
        }
        $cost = $all['cost'] > 0 ? landmark_sum($all['cost'], $level) : 0;
        if ($cost > 0 && !wallet_take($userid, 'money', $cost)) {
            return 'It is ' . money_formatter($cost) . ', and you have not got it on you.';
        }
        [$kind, $much] = landmark_worth($n, $choice, $mine, $now);
        $until = $now + $all['hours'] * 3600;
        perk_set($userid, 'landmark', "{$kind}:{$much}:{$until}:{$n}");
        $mine['ready'] = $now + MCC_LANDMARK_REST;
        $mine['state'] = ['last' => $now];
        $words = [
            0 => ['Your hand comes away cold. It is nonsense, of course.', 'Your fingers come away green. It is nonsense, of course.', 'You pretend to tie a shoe. It is nonsense, of course.'],
            1 => ['They nod you into the third chair and go on listening. &ldquo;Quiet night,&rdquo; says one. The other shakes his head.', 'You talk about the weather, and what things weigh, and who is not at home on Thursdays.', 'She drinks it standing up, and writes your name on her cuff.'],
            3 => ['The coin drops, something catches it, and the purse goes up. Just this once, it stays up.', 'The coin drops, and the sword comes out all the way. Nobody in the square has seen that before.', 'The coin drops. You do not hear it land.', 'The coin drops, and the patient sits up early. The Doctor looks quite put out.'],
            10 => ['Snow falls in it and is gone. So, for a while, are you.', 'You come out the colour of a boiled ham and walk home without the stick.', 'You say a word the attendant has heard before. After that you feel nothing at all, which is the idea.'],
        ][$n][$choice];
        return ['win', e($all['of'][$choice][0]), $words . ' <b>' . landmark_says($kind, $much) . "</b> for the next {$all['hours']} hours.", ['money' => -$cost]];
    }, $now);
}

// ---- pots off the rocks

function landmark_pots_down(int $userid, int $city, int $ground, ?int $now = null): array
{
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($ground): array|string {
        $g = MCC_POT_GROUNDS[$ground] ?? null;
        if ($g === null) {
            return 'There is no such ground.';
        }
        if (isset($mine['state']['at'])) {
            return 'You have one line, and it is down already.';
        }
        $mine['state'] = ['at' => $now, 'on' => $ground];
        $mine['ready'] = $now + $g[2] * 3600;
        return ['info', 'Down they go', "Six pots, one after the other, and then the float. They want {$g[2]} hours. After that they will hold until you are back, whenever that is."];
    }, $now);
}

/** What a weight is called. */
function landmark_weighs(int $oz): string
{
    return ($oz >= 16 ? intdiv($oz, 16) . ' lb ' : '') . ($oz % 16 > 0 || $oz < 16 ? $oz % 16 . ' oz' : '');
}

/** Haul them. $dice, [cut, weight, which] from 1 to 100, and $fog are for the tests. */
function landmark_pots_up(int $userid, int $city, ?int $now = null, ?array $dice = null, ?bool $fog = null): array
{
    global $db;
    $dice ??= [random_int(1, 100), random_int(1, 100), random_int(1, 100)];
    $fog ??= (weather_at($city, $now)['as'] ?? '') === 'fog';
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($db, $userid, $city, $dice, $fog): array|string {
        $g = MCC_POT_GROUNDS[$mine['state']['on'] ?? -1] ?? null;
        if ($g === null) {
            return 'You have nothing down.';
        }
        if ($mine['ready'] > $now) {
            return 'Leave them be. They want another ' . landmark_left($mine['ready'] - $now) . '.';
        }
        $mine['state'] = [];
        $mine['ready'] = 0;
        if ($dice[0] <= $g[4]) {
            return ['lose', 'The rope comes up light', 'It is cut through, clean, and not by a rock. The keeper gives you another line and does not want to talk about it.'];
        }
        $part = ($dice[1] - 1) / 99;
        $oz = (int)round($g[5] + ($g[6] - $g[5]) * $part ** 2.2);              // the big ones are rare
        $pay = intdiv(landmark_sum($g[3], $level) * (75 + (int)round(50 * $part)) * ($fog ? MCC_POT_FOG : 100), 10000);
        foreach (MCC_POT_CATCH as [$to, $what]) {
            if ($oz <= $to) {
                break;
            }
        }
        $was = (int)$db->value('SELECT MAX(`best`) FROM `v4_landmark_marks` WHERE `city` = ? AND `week` = ?', [$city, landmark_week($now)], 0);
        $db->run('INSERT INTO `v4_landmark_marks` (`city`, `week`, `userid`, `best`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `best` = GREATEST(`best`, VALUES(`best`))', [$city, landmark_week($now), $userid, $oz]);
        if (!wallet_give($userid, 'money', $pay)) {
            return 'You could not carry any more money.';
        }
        return ['win', $what[$dice[2] % count($what)], '<b>' . landmark_weighs($oz) . '</b> on the keeper&rsquo;s scale, and the smokehouse takes the lot.' . ($oz > $was ? ' Nothing heavier has come in this week.' : '') . ($fog ? ' They do walk about in a fog.' : ''), ['money' => $pay]];
    }, $now);
}

// ---- a tub down the shaft

/** How deep everybody's tubs have taken the shaft: ['fathoms', 'seam', 'next' => fathoms to the next one, or 0]. */
function landmark_shaft(int $total): array
{
    $deep = MCC_TUB_SEAMS[0][0] + intdiv($total, MCC_TUB_FATHOM);
    $out = ['fathoms' => $deep, 'seam' => '', 'next' => 0];
    foreach (MCC_TUB_SEAMS as [$at, $what]) {
        if ($at <= $deep) {
            $out['seam'] = $what;
        } elseif ($out['next'] === 0) {
            $out['next'] = $at - $deep;
        }
    }
    return $out;
}

function landmark_place(int $city, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->run('INSERT INTO `v4_landmark_places` (`city`) VALUES (?) ON DUPLICATE KEY UPDATE `total` = `total`', [$city]);
    }
    $r = $db->row('SELECT * FROM `v4_landmark_places` WHERE `city` = ?' . ($lock ? ' FOR UPDATE' : ''), [$city]);
    return array_map('intval', $r ?? ['city' => $city, 'userid' => 0, 'line' => 0, 'price' => 0, 'at' => 0, 'total' => 0]);
}

function landmark_tub_down(int $userid, int $city, bool $props, ?int $now = null): array
{
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($userid, $props): array|string {
        if (isset($mine['state']['at'])) {
            return 'Your tub is down there already.';
        }
        $cost = $props ? landmark_sum(MCC_TUB_PROPS, $level) : 0;
        if ($cost > 0 && !wallet_take($userid, 'money', $cost)) {
            return 'The timber is ' . money_formatter($cost) . ', and you have not got it on you.';
        }
        $mine['state'] = ['at' => $now, 'props' => $props ? 1 : 0];
        $mine['ready'] = $now + MCC_TUB_LEAST * 3600;
        return ['info', 'Down it goes', 'You watch the lamp on it until you cannot tell it from the spots in front of your eyes. It fills for ' . MCC_TUB_MOST . ' hours, and then it waits.', ['money' => -$cost]];
    }, $now);
}

/** Wind it up. $die, from 1 to 100, is for the tests. */
function landmark_tub_up(int $userid, int $city, ?int $now = null, ?int $die = null): array
{
    global $db;
    $die ??= random_int(1, 100);
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($db, $userid, $city, $die): array|string {
        if (!isset($mine['state']['at'])) {
            return 'There is nothing of yours on the rope.';
        }
        $hours = min(MCC_TUB_MOST, intdiv($now - (int)$mine['state']['at'], 3600));
        if ($hours < MCC_TUB_LEAST) {
            return 'It has hardly reached the bottom. Give it ' . MCC_TUB_LEAST . ' hours at the least.';
        }
        $fell = empty($mine['state']['props']) && $die <= MCC_TUB_FALL;
        $pay = max(1, intdiv(landmark_sum($hours * MCC_TUB_HOUR, $level), $fell ? 2 : 1));
        $was = landmark_shaft(landmark_place($city, true)['total']);
        $db->exec('UPDATE `v4_landmark_places` SET `total` = LEAST(`total` + ?, 1000000000) WHERE `city` = ?', [$hours, $city]);
        $is = landmark_shaft(landmark_place($city)['total']);
        $mine['state'] = [];
        $mine['ready'] = 0;
        if (!wallet_give($userid, 'money', $pay)) {
            return 'You could not carry any more money.';
        }
        return [$fell ? 'lose' : 'win', $fell ? 'Half of it is roof' : ($hours >= MCC_TUB_MOST ? 'Full to the brim' : 'Up it comes'),
            ($fell ? 'The rope came up bent. There was a fall, nobody was under it, and what they could dig out is in the tub.' : "{$hours} hours of work, and the mill buys it over the side.") . " It is {$was['seam']}."
            . ($is['seam'] !== $was['seam'] ? " Your tub broke through: below that it is <b>{$is['seam']}</b>." : ''), ['money' => $pay]];
    }, $now);
}

// ---- the orchid

/** Where somebody came into this city from, as an orchid counts it: 0 when they have not travelled, or came from nowhere on the line. */
function landmark_from(int $userid, int $city): int
{
    $t = travel_landed($userid);
    $from = $t !== null && (int)$t['city'] === $city ? max(0, (int)$t['origin']) : 0;
    return $from === $city ? 0 : $from;
}

/** The orchid of a city: its row in MCC_ORCHIDS. One the owner has added has a colour of its own, and it stays. */
function landmark_orchid(int $from): array
{
    if (isset(MCC_ORCHIDS[$from])) {
        return MCC_ORCHIDS[$from];
    }
    $r = art_random($from * 31 + 7);
    $h = $r(0, 359);
    return ['The ' . (city_name($from) ?: 'stranger'), "hsl({$h} 60% 66%)", "hsl({$h} 55% 40%)", '#F2DC8A'];
}

function landmark_plant(int $userid, int $city, ?int $now = null): array
{
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($userid, $city): array|string {
        if (isset($mine['state']['at'])) {
            return 'You have a cutting in already. She gives everybody one pot.';
        }
        $from = landmark_from($userid, $city);
        $mine['state'] = ['at' => $now, 'from' => $from, 'have' => $mine['state']['have'] ?? []];
        $mine['ready'] = $now + MCC_LANDMARK_REST;
        return ['info', 'Potted', ($from > 0 ? 'She shakes out your coat over the pot. &ldquo;' . e(city_name($from)) . ',&rdquo; she says, and writes it on the label.' : 'She shakes out your coat over the pot, and nothing falls out of it. &ldquo;You want to get about more,&rdquo; she says.')
            . ' It will flower in ' . MCC_LANDMARK_REST / 3600 . ' hours and keep until you come.'];
    }, $now);
}

function landmark_pick(int $userid, int $city, ?int $now = null): array
{
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($userid): array|string {
        if (!isset($mine['state']['at'])) {
            return 'There is nothing of yours in the pots.';
        }
        if ($mine['ready'] > $now) {
            return 'It is still in bud. Another ' . landmark_left($mine['ready'] - $now) . '.';
        }
        $from = (int)$mine['state']['from'];
        $have = $mine['state']['have'] ?? [];
        $new = !in_array($from, $have, true);
        $pay = landmark_sum(MCC_ORCHID_PAY[$new ? 1 : 0], $level);
        $mine['state'] = ['have' => array_slice($new ? [...$have, $from] : $have, 0, 200)];
        $mine['ready'] = 0;
        if (!wallet_give($userid, 'money', $pay)) {
            return 'You could not carry any more money.';
        }
        return ['win', e(landmark_orchid($from)[0]), ($new ? 'She has not had that one from you before. It goes on your shelf, and a lady in a very large hat pays for the next cutting of it.' : 'You have one like it on your shelf. This one goes to a hotel.'), ['money' => $pay]];
    }, $now);
}

// ---- the locker

/** What somebody has in their bag that the drawer would take, the dearest first. */
function landmark_goods(int $userid, int $limit = 12): array
{
    global $db;
    return $db->all('SELECT iv.`inv_id`, iv.`inv_qty`, i.*, t.`itmtypename` FROM `inventory` AS iv INNER JOIN `items` AS i ON i.`itmid` = iv.`inv_itemid` LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype`
        WHERE iv.`inv_userid` = ? AND iv.`inv_qty` > 0 AND i.`itmsellprice` >= ? ORDER BY i.`itmsellprice` DESC, iv.`inv_id` LIMIT ' . max(1, $limit), [$userid, MCC_SWAP_LEAST]);
}

function landmark_leave(int $userid, int $city, int $inv_id, ?int $now = null): array
{
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($userid, $inv_id): array|string {
        if (isset($mine['state']['at'])) {
            return 'The drawer will not open. Your last goods are still being considered.';
        }
        $item = bag_stack($userid, $inv_id);
        if ($item === null || (int)$item['itmsellprice'] < MCC_SWAP_LEAST || !item_take_row($userid, $inv_id, 1)) {
            return 'You do not have that to leave.';
        }
        $mine['state'] = ['at' => $now, 'item' => (int)$item['itmid'], 'worth' => (int)$item['itmsellprice']];
        $mine['ready'] = $now + MCC_LANDMARK_REST;
        return ['info', 'The drawer closes', 'The ' . e($item['itmname']) . ' goes away on a belt. A ticket comes out with a time on it and no name.'];
    }, $now);
}

/** What could be in the locker for something that sells for $worth: what is sold or made in this game, and never dearer than what went in. */
function landmark_locker(int $worth, int $not): array
{
    global $db;
    return $db->all('SELECT i.*, t.`itmtypename`, EXISTS (SELECT 1 FROM `shopitems` AS s WHERE s.`sitemITEMID` = i.`itmid`) AS `sold` FROM `items` AS i LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype`
        WHERE i.`itmsellprice` BETWEEN ? AND ? AND i.`itmid` <> ? AND (EXISTS (SELECT 1 FROM `shopitems` AS s WHERE s.`sitemITEMID` = i.`itmid`) OR EXISTS (SELECT 1 FROM `v3_recipes` AS r WHERE r.`result_item` = i.`itmid` AND r.`enabled` = 1))
        ORDER BY i.`itmid` LIMIT 200', [(int)ceil($worth * MCC_SWAP_BAND[0] / 100), intdiv($worth * MCC_SWAP_BAND[1], 100), $not]);
}

function landmark_open(int $userid, int $city, ?int $now = null): array
{
    global $db;
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($db, $userid): array|string {
        if (!isset($mine['state']['at'])) {
            return 'No locker has your number on it.';
        }
        if ($mine['ready'] > $now) {
            return 'The light over it is still red. Another ' . landmark_left($mine['ready'] - $now) . '.';
        }
        $could = landmark_locker((int)$mine['state']['worth'], (int)$mine['state']['item']);
        $rare = array_values(array_filter($could, fn (array $i): bool => !$i['sold']));
        $from = $rare && random_int(1, 100) <= 60 ? $rare : $could;                // it leans towards what no shop has
        $same = !$from;
        $item = $same ? $db->row('SELECT i.*, t.`itmtypename` FROM `items` AS i LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` WHERE i.`itmid` = ?', [(int)$mine['state']['item']]) : $from[random_int(0, count($from) - 1)];
        $mine['state'] = [];
        $mine['ready'] = 0;
        if ($item === null) {
            return ['info', 'An empty locker', 'What you left no longer exists, says the form, and neither does anything like it.'];
        }
        item_add($userid, (int)$item['itmid'], 1);
        return ['win', e($item['itmname']), "<span class='lm-got'>" . item_art($item, 72) . '</span>' . ($same ? 'They have sent it back. It has been cleaned, and there is a number on it that was not there before.' : ($item['sold'] ? 'It is new, or has never been used by anybody who admits it.' : 'No shop sells one of those. There is no note.'))];
    }, $now);
}

// ---- the clerk's errand

function landmark_ask(int $userid, int $city, ?int $now = null): array
{
    global $db;
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($db, $city): array|string {
        if ($mine['ready'] > $now) {
            return (isset($mine['state']['item']) ? 'He has told you what he wants. He may want something else in ' : 'He was never here, and he will not be here again for ') . landmark_left($mine['ready'] - $now) . '.';
        }
        // something sold in a city they can reach, not sold here, at a price that will not hurt
        $could = $db->all('SELECT i.`itmid`, i.`itmname`, i.`itmbuyprice`, MIN(s.`shopLOCATION`) AS `city`, MIN(s.`shopNAME`) AS `shop` FROM `shopitems` AS si INNER JOIN `shops` AS s ON s.`shopID` = si.`sitemSHOP` INNER JOIN `cities` AS c ON c.`cityid` = s.`shopLOCATION`
            INNER JOIN `items` AS i ON i.`itmid` = si.`sitemITEMID` WHERE i.`itmbuyable` = 1 AND i.`itmbuyprice` BETWEEN 50 AND ? AND c.`cityminlevel` <= ? GROUP BY i.`itmid`, i.`itmname`, i.`itmbuyprice` HAVING COUNT(DISTINCT s.`shopLOCATION`) = 1 AND MIN(s.`shopLOCATION`) <> ? ORDER BY i.`itmid` LIMIT 300',
            [(int)(ordinary_day($level) * MCC_ORDER_MOST / 100), $level, $city]);
        if (!$could) {
            return 'He looks at his list, and at you, and says there is nothing.';
        }
        $i = $could[random_int(0, count($could) - 1)];
        $mine['state'] = ['item' => (int)$i['itmid'], 'name' => (string)$i['itmname'], 'city' => (int)$i['city'], 'shop' => (string)$i['shop'], 'pay' => (int)$i['itmbuyprice'] + landmark_sum(MCC_ORDER_PAY, $level)];
        $mine['ready'] = $now + MCC_LANDMARK_REST;
        return ['info', e($i['itmname']), 'He says it to the bulb and not to you. ' . e($i['shop']) . ' has them, in ' . e(city_name((int)$i['city'])) . '. No hurry, he says. He has been here for nineteen years.'];
    }, $now);
}

function landmark_give(int $userid, int $city, ?int $now = null): array
{
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($userid): array|string {
        $s = $mine['state'];
        if (!isset($s['item'])) {
            return 'He has not asked you for anything.';
        }
        if (!item_take($userid, (int)$s['item'], 1)) {
            return 'You have not got it with you.';
        }
        if (!wallet_give($userid, 'money', (int)$s['pay'])) {
            return 'You could not carry any more money.';
        }
        $mine['state'] = [];
        $mine['ready'] = max($mine['ready'], $now + MCC_LANDMARK_REST);
        return ['win', 'The hatch shuts', 'An envelope comes out where the ' . e($s['name']) . ' went in. &ldquo;I never saw it,&rdquo; says Mr Fitch, who is holding it.', ['money' => (int)$s['pay']]];
    }, $now);
}

// ---- the night market

/** Whether the market is up: at night and at dawn, and in any fog or storm thick enough to do as night. */
function landmark_market_up(int $city, ?int $now = null): bool
{
    $h = (int)date('G', $now ?? time());
    return $h >= MCC_MARKET_HOURS[0] || $h < MCC_MARKET_HOURS[1] || weather_dark($city, $now);
}

/** Which night it is: the same from noon to noon, so the evening and the dawn after it have one stock. */
function landmark_night(?int $now = null): string
{
    return date('Y-m-d', ($now ?? time()) - 43200);
}

/** When it is next up, by the clock alone. */
function landmark_market_next(?int $now = null): int
{
    $now ??= time();
    return (int)strtotime(date('Y-m-d', $now) . ' ' . MCC_MARKET_HOURS[0] . ':00:00');
}

/**
 * Tonight's three things, for somebody of a level: rows of items with 'ask'. Things that can be made and are in no shop. A resident who
 * wants one pays what it costs to make, which can be more than the rate here, so it is always dearer than that: see pawn_asks().
 */
function landmark_stock(int $city, int $level, ?int $now = null): array
{
    global $db;
    $all = $db->all('SELECT i.*, t.`itmtypename`, GREATEST(COALESCE(p.`bid`, 0), COALESCE(p.`made`, 0)) AS `pays` FROM `items` AS i LEFT JOIN `v4_resident_prices` AS p ON p.`item` = i.`itmid` INNER JOIN (SELECT `result_item`, MIN(`min_level`) AS `at` FROM `v3_recipes` WHERE `enabled` = 1 GROUP BY `result_item`) AS r ON r.`result_item` = i.`itmid` LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype`
        WHERE i.`itmsellprice` BETWEEN 1 AND ? AND r.`at` <= ? AND NOT EXISTS (SELECT 1 FROM `shopitems` AS s WHERE s.`sitemITEMID` = i.`itmid`) ORDER BY i.`itmsellprice`, i.`itmid` LIMIT 90', [(int)(ordinary_day($level) * MCC_MARKET_MOST / MCC_MARKET_ASK), max(10, $level)]);
    $r = art_random(crc32($city . landmark_night($now)));
    $out = [];
    foreach (array_chunk($all, max(1, (int)ceil(count($all) / 3))) as $shelf) {         // one cheap, one fair, one dear
        $i = $shelf[$r(0, count($shelf) - 1)];
        $out[(int)$i['itmid']] = $i + ['ask' => max((int)ceil((int)$i['itmsellprice'] * MCC_MARKET_ASK), (int)$i['pays'] + 1)];
    }
    return $out;
}

function landmark_buy(int $userid, int $city, int $item, ?int $now = null): array
{
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($userid, $city, $item): array|string {
        if (!landmark_market_up($city, $now)) {
            return 'There is nobody here. There is not so much as a nail to show there ever was.';
        }
        $night = landmark_night($now);
        $got = ($mine['state']['night'] ?? '') === $night ? $mine['state']['got'] ?? [] : [];
        $i = landmark_stock($city, $level, $now)[$item] ?? null;
        if ($i === null) {
            return 'Whoever had that has moved on.';
        }
        if (in_array($item, $got, true)) {
            return 'One to a customer, and they remember faces.';
        }
        if (!wallet_take($userid, 'money', $i['ask'])) {
            return 'It is ' . money_formatter($i['ask']) . ', in notes, and they can see that you have not got it.';
        }
        item_add($userid, $item, 1);
        $mine['state'] = ['night' => $night, 'got' => [...$got, $item]];
        return ['win', e($i['itmname']), 'It is wrapped in a page of tomorrow&rsquo;s newspaper before you have finished counting.', ['money' => -$i['ask']]];
    }, $now);
}

function landmark_eels(int $userid, int $city, ?int $now = null): array
{
    global $db;
    return landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($db, $userid, $city): array|string {
        if (!landmark_market_up($city, $now)) {
            return 'The brazier is cold.';
        }
        $night = landmark_night($now);
        $s = ($mine['state']['night'] ?? '') === $night ? $mine['state'] : ['night' => $night, 'got' => []];
        if (!empty($s['ate'])) {
            return 'Nobody has ever had a second bowl.';
        }
        $cost = landmark_sum(MCC_MARKET_EELS, $level);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'A bowl is ' . money_formatter($cost) . ', and you have not got it on you.';
        }
        $hp = $db->row('SELECT `hp`, `maxhp` FROM `users` WHERE `userid` = ?', [$userid]);
        $mend = max(0, min((int)$hp['maxhp'] - (int)$hp['hp'], (int)ceil((int)$hp['maxhp'] / 4)));
        $db->exec('UPDATE `users` SET `hp` = `hp` + ? WHERE `userid` = ?', [$mend, $userid]);
        $mine['state'] = $s + ['ate' => 1];
        return ['win', 'Eels', $mend > 0 ? 'Hot, grey, and better than they look. You can feel your face again.' : 'Hot, grey, and better than they look. You had nothing for them to mend, and they went down regardless.', ['money' => -$cost, 'hp' => $mend]];
    }, $now);
}

// ---- the sign

/** What it costs to have the sign now, and whether it can be had: [price, seconds until it can be taken]. */
function landmark_sign(array $place, ?int $now = null): array
{
    $now ??= time();
    $since = $now - $place['at'];
    $top = (int)min(MCC_SIGN_MOST, intdiv($place['price'] * MCC_SIGN_STEP, 100));
    $price = $since >= MCC_SIGN_FALL ? MCC_SIGN_FROM : max(MCC_SIGN_FROM, (int)(round(($top - ($top - MCC_SIGN_FROM) * $since / MCC_SIGN_FALL) / 100) * 100));
    return [$price, max(0, $place['at'] + MCC_SIGN_SAFE - $now)];
}

/** Put your name up. $most is the price the player was shown: if it has gone up since, nothing happens. */
function landmark_light(int $userid, int $city, int $line, int $most, ?int $now = null): array
{
    global $db;
    $was = 0;
    $r = landmark_do($userid, $city, function (array &$mine, int $level, int $now) use ($db, $userid, $city, $line, $most, &$was): array|string {
        $was = 0;
        if (!isset(MCC_SIGN_LINES[$line])) {
            return 'They do not have the letters for that.';
        }
        $p = landmark_place($city, true);
        [$price, $wait] = landmark_sign($p, $now);
        if ($wait > 0) {
            return 'The bulbs are still warm. It can be changed in ' . landmark_left($wait) . '.';
        }
        if ($price > $most) {
            return 'Somebody has been up the ladder since you looked. It is ' . money_formatter($price) . ' now.';
        }
        if (!wallet_take($userid, 'money', $price)) {
            return 'It is ' . money_formatter($price) . ', in advance, and you have not got it on you.';
        }
        $db->exec('UPDATE `v4_landmark_places` SET `userid` = ?, `line` = ?, `price` = ?, `at` = ?, `total` = LEAST(`total` + 1, 1000000000) WHERE `city` = ?', [$userid, $line, $price, $now, $city]);
        $was = $p['userid'];
        return ['win', 'Up in lights', 'Two men go up with a sack of bulbs, and then the whole strip is reading it out. Nobody can change it for an hour.', ['money' => -$price]];
    }, $now);
    if ($r[0]) {
        wire_post('event', $userid, 'has their name in lights over the strip', $city);
        if ($was > 0 && $was !== $userid) {
            event_add($was, "Somebody else's name is on <a href='landmark.php'>the big sign</a> now. You had a good run.");
        }
    }
    return $r;
}
