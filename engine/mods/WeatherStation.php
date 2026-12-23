<?php
declare(strict_types=1);

/**
 * LMCodes: the weather station (weather.php): forecasts, and how a player earns better ones; and what can be done in rare
 * weather while it lasts. The weather itself is in engine/mods/Weather.php.
 *
 * Maud Teller keeps the station. Everybody may read her board: the next few hours as they will be, and after that a
 * guess, which says how often such guesses are right and is right that often. Once a day a player may call the sky over
 * one city for three o'clock tomorrow, which is further off than anyone can see for certain. A right call earns points,
 * more for a sky that has been scarce there lately, and points make a better eye: more hours certain, better guesses,
 * and word of rare weather before it comes.
 *
 * Rare weather gives each player one thing to do in it: something sure, something risky, or something that pays in two
 * days by what the sky is doing by then.
 *
 * MONEY, in the units of streets_unit() (what one walk is meant to earn: $92, $487 and $2,043 at levels 5, 20, 50).
 * Played out over a year of this weather: somebody who follows the board makes 1.2 points a day in one city with the
 * worst eye and 1.8 with the best, or 1.7 and 3.1 if they look for the best call in all fourteen, so 1.8 to 4.7 units.
 * One thing done in rare weather is worth 2.5 to 4 units and there are four a week; nobody gets to all of them, but it
 * would be 2.1 units a day. So a usual day is about 2.7 units and the best there is about 6.8: at levels 5, 20 and 50
 * that is $250, $1,300 and $5,500, and at most $630, $3,300 and $13,900, which is under a tenth of what crimes and
 * missions bring. How many rare ones a usual player gets to (a third) is a guess.
 */
const MCC_WEATHER_CALL_HOUR = 15;                    // a call is for this hour of tomorrow
const MCC_WEATHER_CALL_UNITS = 1.5;                  // money for each point of a right call
const MCC_WEATHER_POINTS = [14 => 1, 6 => 2, 2 => 3];          // days out of the last 30 with that sky => what calling it is worth; scarcer is 4
/** The eye a player has: points it takes, name, hours certain, how often a guess is right, hours of warning of rare weather, hours the chart runs ahead. */
const MCC_WEATHER_EYES = [
    [0, 'Looks out of the window', 3, 55, 0, 0],
    [6, 'Keeps a bucket in the yard', 5, 65, 3, 6],
    [20, 'Taps the glass', 8, 74, 9, 12],
    [45, 'Knows the wind by name', 11, 83, 18, 24],
    [90, 'Maud asks you', 14, 90, 36, 36],
];
const MCC_WEATHER_SIGHT = 3;                         // points for a kind of rare weather the player has not been out in before
const MCC_WEATHER_CROWD = [4, 20];                   // percent more for each other player who has been out in it, up to
const MCC_WEATHER_SURE = 2.5;                        // units for the sure thing
const MCC_WEATHER_RISK = 6;                          // units for the risky one when it comes off, and a gold piece; it hurts if it does not
const MCC_WEATHER_RISK_HP = 14;                      // percent of health
const MCC_WEATHER_WAIT = [2, 48];                    // units paid now for the slow one, and the hours until it comes back
/** What a slow one can want of the sky when it comes back: how it is said, units if it gets it. Without it, 2.5. */
const MCC_WEATHER_WANTS = ['dry' => ['if it is dry there by then', 7], 'murk' => ['if it is grey or foggy there by then', 10], 'wet' => ['if anything is falling there by then', 13], 'cold' => ['if it is three degrees or less there by then', 8]];
const MCC_WEATHER_MISS = 2.5;
/**
 * What there is to do. a: [button, what happens]. b: [button, stat, odds, it works, it does not]. c: [button, what it
 * wants of the sky, sent off, it gets it, it does not].
 */
const MCC_WEATHER_DEEDS = [
    'blackfog' => ['a' => ['Lead people home by the rope', 'You know these streets by the kerbs. Eleven people, eleven doors, and a hand full of coins that nobody could see to count.'],
        'b' => ['Walk into the counting house as the night clerk', 'IQ', 60, 'You hang up your hat, sign the wrong name, and wheel out the petty cash. Somebody holds the door for you.', 'The real night clerk has found his way in after all. He finds you with a ledger, edge first.'],
        'c' => ['Buy up lamp oil', 'murk', 'You buy every can on the street from men who think it will be clear tomorrow.', 'Still no sun. You sold the last can at a price you would be ashamed to say in daylight.', 'The sky cleared, and so did your customers. The oil went back at a loss of face.']],
    'hollowtide' => ['a' => ['Pick over the mud', 'Boots, bottles, a bell with no ship, and enough brass to make the walk worth it.'],
        'b' => ['Cross to the big wreck and back', 'agility', 60, 'The captain is still at his desk. He does not object. You are back on the wall with his cash box as the water turns.', 'It comes back faster than it went. You leave your shoes and some skin on the harbour ladder.'],
        'c' => ['Pay two men to drag a hull above the line', 'dry', 'They put ropes on a small one and pull until it groans. It has to dry before anybody can open it.', 'It dried, it opened, and there was tea in it, sealed in lead. A hundred years old, and people paid by the spoon.', 'Rain got into her before you did. You sold the timber and kept a nail.']],
    'redrain' => ['a' => ['Sell umbrellas outside the church', 'They were white this morning. You sold them as red ones.'],
        'b' => ['Take the foundry wages while they pray', 'strength', 62, 'Four hundred men are on their knees in the yard. The pay chest weighs about as much as you do, and you carry it out past all of them.', 'One man was not praying. He had a shovel and strong views.'],
        'c' => ['Bottle it', 'dry', 'Two crates of it, corked, with labels that say nothing untrue. A week from now they will have forgotten what it looked like. Two days, if it is sunny.', 'Under a blue sky nobody could believe it had happened. They bought the bottles to be sure.', 'It was raining the ordinary kind. Nobody buys rain in the rain.']],
    'whiteout' => ['a' => ['Dig out a front door that can pay', 'It takes an hour to find the door and another to find the bell. The family is very glad to see anybody.'],
        'b' => ['Go up for the lost sledge', 'strength', 58, 'You find it by falling over it. The dogs are fine, the driver is fine, and the bank whose sledge it was is told there was no sledge.', 'You walk in a circle for two hours and are rescued by a dog. The dog looks embarrassed for you.'],
        'c' => ['Bury the crates and mark the spot', 'cold', 'Furs, straight off the back of a stuck lorry, under four feet of white. As long as it stays frozen nobody will go digging.', 'It held. You went back with a spade and came home with a season of furs.', 'It thawed, and there they were in the middle of the road with a constable standing on them. You got one coat.']],
    'greenlights' => ['a' => ['Hold hats for the crowd', 'They look up for so long that they forget which hat was theirs. You remember for them, for a fee.'],
        'b' => ['Try the houses with their doors open', 'agility', 63, 'Every door in the row is standing wide and every head is tipped back. You go along the lot like a man delivering milk.', 'A child is not looking up. A child is looking at you, and has excellent lungs.'],
        'c' => ['Expose a dozen photographic plates', 'dry', 'You pay a man on the hill to leave his shutters open till dawn. The plates have to dry flat, and slowly.', 'They came up green, every one. A university is fighting a hotel over them.', 'Damp got at them. You have twelve pictures of the inside of a cloud, and one buyer.']],
    'furnace' => ['a' => ['Sell ice from a borrowed cart', 'By noon it is water. By then it is also gone, and you have been paid for ice.'],
        'b' => ['Referee a quarrel outside the bank', 'guard', 60, 'You hold two men apart by their collars until both calm down. Neither can think, afterwards, where he put his wallet.', 'They agree on one thing, which is you.'],
        'c' => ['Buy the wine off a hot warehouse', 'dry', 'He wants it gone before it cooks. You put it in a cellar and tell nobody. It wants two more dry days.', 'It stayed dry, and the heat did in a week what takes ten years. Nobody at the auction asked.', 'The cellar flooded. You sold it as vinegar, to people who were polite about it.']],
    'fisthail' => ['a' => ['Board up windows', 'Forty windows, one hammer, and a price that went up with every bang on the roof.'],
        'b' => ['Do the jeweller&#39;s under a dustbin lid', 'agility', 58, 'The window is already in pieces. You wear the lid like a hat, take a tray, and stroll.', 'One of them comes in under the lid. You wake up holding your own ear.'],
        'c' => ['Buy up window glass', 'wet', 'You take every pane in three towns, on credit and charm. If it is wet when they are delivered, they can name their own price, which will be yours.', 'It poured, straight in through four hundred holes. They queued round the block for glass.', 'Dry as a bone. They have put up curtains, and you have a yard full of windows looking at each other.']],
    'glassstorm' => ['a' => ['Spread ashes on the hotel steps', 'A guest an hour goes down them anyway. The manager pays you not to have been the one who missed a step.'],
        'b' => ['Slide the safe downhill', 'strength', 60, 'It took four men to put it there and it takes one push to have it out. You catch up with it by the river, where it has opened itself.', 'It goes downhill beautifully. You were on the downhill side.'],
        'c' => ['Lay in firewood', 'cold', 'The trees are coming down by themselves, with a noise like a dropped piano. You stack what you can and wait for people to feel it.', 'Still freezing. They burned the banisters first and then they came to you.', 'It turned mild overnight. You have the warmest shed in the city.']],
    'starfall' => ['a' => ['Rent out your roof', 'Two coins a head, bring your own chair. Somebody proposes. Somebody else accepts by mistake.'],
        'b' => ['Follow one down', 'IQ', 60, 'You work out the field and get there before the farmer. It is the size of a fist, still ticking, and a professor meets you at the gate with his chequebook out.', 'You find the hole by standing in it. It was hot, and deep.'],
        'c' => ['Send a boy out to look for more', 'dry', 'He has a sack, a lamp, and two days. Wet grass hides them.', 'Dry ground, and he found nine. He was honest about eight of them, which is a good boy.', 'It rained on the fields. He came back with a sack of ordinary stones and great hopes for one of them.']],
    'latesun' => ['a' => ['Wake people for money', 'They have all slept through the bells. You knock on doors with a lamp and tell them it is Tuesday.'],
        'b' => ['Open the shop before the shopkeeper', 'IQ', 62, 'It is nine by the clock and black as a boot. You put on his apron, serve four customers, and lock up after yourself.', 'He lives over the shop. He has also been lying awake wondering what time it is.'],
        'c' => ['Bet on when it comes up again', 'murk', 'A bookmaker by the station is taking money on the sun. You put yours on more of the same.', 'Grey as slate, two days on. He paid you out by lamplight and shut the book.', 'It came up like nothing had happened. He gave you a little back, for the conversation.']],
    'fishrain' => ['a' => ['Get a bucket', 'It is the first honest fishing you have done. The market takes the lot by weight and does not ask about the bruises.'],
        'b' => ['Borrow the fishmonger&#39;s van', 'agility', 61, 'He is in the road with his arms out, laughing. You load it off the pavement, sell it from the back, and leave the van where he will find it.', 'A cod. From a great height.'],
        'c' => ['Hang the herring on a washing line', 'dry', 'You pay for the salt and for every washing line in the street. It wants two dry days.', 'Hard as boards and twice as salty. By the third day people had stopped being sick of herring, and you had all of it.', 'Ordinary rain, with nothing in it. Yours went soft on the line, and the cats held a meeting.']],
    'goldwind' => ['a' => ['Sweep shop fronts', 'You are paid for the sweeping, and then a chemist pays you for what is in the pan.'],
        'b' => ['Walk behind the bullion cart', 'guard', 60, 'The guards have scarves over their eyes. You walk into the dust with your hands in your pockets and out of it with them full.', 'You cannot see them either. You find the first one with your face.'],
        'c' => ['Bag the dust for a glassworks', 'dry', 'Forty sacks, filled off the roofs. It is no good to them damp.', 'Dry as flour. It made a yellow glass nobody had seen before, and they want your name for the label.', 'It got wet and set. You own forty sacks of doorstop.']],
];

// ---- the eye

function weather_eye_rank(int $points): int
{
    return count(array_filter(MCC_WEATHER_EYES, fn (array $e): bool => $points >= $e[0])) - 1;
}

/** ['points', 'made', 'came_true', 'rank', 'name', 'certain', 'right', 'warned', 'chart', 'next' => points for the next eye, or null]. */
function weather_eye(int $userid): array
{
    global $db;
    $r = $db->row('SELECT `points`, `made`, `came_true` FROM `v4_weather_eyes` WHERE `userid` = ?', [$userid]) ?? ['points' => 0, 'made' => 0, 'came_true' => 0];
    $rank = weather_eye_rank((int)$r['points']);
    [, $name, $certain, $right, $warned, $chart] = MCC_WEATHER_EYES[$rank];
    return ['points' => (int)$r['points'], 'made' => (int)$r['made'], 'came_true' => (int)$r['came_true'], 'rank' => $rank, 'name' => $name, 'certain' => $certain, 'right' => $right, 'warned' => $warned, 'chart' => $chart,
        'next' => MCC_WEATHER_EYES[$rank + 1][0] ?? null];
}

/**
 * The sky somebody with this eye is told to expect: a row like weather_at() with 'sure' (100: it will be so; less: how
 * often a guess like this is right). It never gives away rare weather they have had no word of.
 */
function weather_forecast(int $city, int $then, array $eye, ?int $now = null): array
{
    $now ??= time();
    $ahead = ($then - $now) / 3600;
    $w = weather_at($city, $then);
    if ($ahead <= 0 || $w['off'] || weather_held($then) !== null) {
        return ['sure' => 100] + $w;
    }
    $plain = function (string $key, int $temp) use ($w): array {
        return ['key' => $key, 'temp' => $temp, 'rare' => null] + MCC_WEATHER[$key] + ['as' => $key, 'fade' => 100, 'roads' => 0, 'run' => [0, 0], 'grounds' => false, 'dark' => false, 'wet' => false, 'city' => $w['city'], 'phase' => $w['phase'], 'off' => false];
    };
    if ($w['rare'] !== null && $w['rare']['from'] > $now) {
        if (($w['rare']['from'] - $now) / 3600 <= $eye['warned']) {
            return ['sure' => 100] + $w;
        }
        $w = $plain(...weather_sky($city, intdiv($then, 3600)));
    }
    if ($ahead <= $eye['certain'] || $w['rare'] !== null) {
        return ['sure' => 100] + $w;
    }
    // One roll for each stretch of three hours, the same for everybody, so a better eye is right wherever a worse one is.
    $r = weather_random("guess|{$city}|" . intdiv($then, 3 * 3600));
    $out = $w;
    if ($r(1, 100) > $eye['right']) {
        $hour = intdiv($then, 3600);
        for ($back = 1; $back < 30 && $out['key'] === $w['key']; $back++) {            // wrong in a likely way: a sky this city has had at this hour
            $out = $plain(weather_sky($city, $hour - 24 * (($back + $r(0, 5)) % 30 + 1))[0], $w['temp'] + $r(-3, 3));
        }
    }
    return ['sure' => $eye['right']] + $out;
}

// ---- the daily call

/** How many of the last thirty days had each sky over a city at the hour of the call: ['clear' => 14, ...], every sky in it. */
function weather_lately(int $city, ?int $now = null): array
{
    $out = array_fill_keys(array_keys(MCC_WEATHER), 0);
    $at = weather_call_at(date('Y-m-d', $now ?? time()));
    for ($d = 1; $d <= 30; $d++) {
        $out[weather_sky($city, intdiv($at - $d * 86400, 3600))[0]]++;
    }
    return $out;
}

/** What calling a sky is worth, from how many days of the last thirty had it. */
function weather_call_points(int $days): int
{
    foreach (MCC_WEATHER_POINTS as $from => $points) {
        if ($days >= $from) {
            return $points;
        }
    }
    return 4;
}

/** The moment a call for a day ("2027-02-01") is read against the sky. */
function weather_call_at(string $day): int
{
    return (int)strtotime(sprintf('%s %02d:00:00', $day, MCC_WEATHER_CALL_HOUR));
}

/** Call tomorrow's sky. Null when Maud has it in the book, or why not. One a day, and it stands. */
function weather_call(int $userid, int $city, string $sky, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (!isset(MCC_WEATHER[$sky])) {
        return 'Maud has no column for that.';
    }
    if ($db->value('SELECT 1 FROM `cities` WHERE `cityid` = ?', [$city]) === null) {
        return 'There is no such city on her chart.';
    }
    $new = $db->exec('INSERT IGNORE INTO `v4_weather_calls` (`userid`, `day`, `city`, `sky`, `points`) VALUES (?, ?, ?, ?, ?)', [$userid, date('Y-m-d', strtotime('tomorrow', $now)), $city, $sky, weather_call_points(weather_lately($city, $now)[$sky])]);
    return $new === 1 ? null : 'You have made your call for tomorrow. She writes in ink.';
}

/** Read one call against the sky it was for. The player is locked first and the call is only paid while it is open. */
function weather_call_settle(array $c): void
{
    global $db;
    $id = (int)$c['userid'];
    $was = weather_at((int)$c['city'], weather_call_at($c['day']))['as'];
    $right = $was === $c['sky'];
    $paid = 0;
    $did = $db->attempt(function () use ($db, $id, $c, $was, $right, &$paid): bool {
        $level = $db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        $paid = $right && $level !== null ? (int)round(streets_unit((int)$level) * MCC_WEATHER_CALL_UNITS * (int)$c['points']) : 0;
        if ($db->exec("UPDATE `v4_weather_calls` SET `state` = ?, `was` = ?, `paid` = ? WHERE `userid` = ? AND `day` = ? AND `state` = 'open'", [$right ? 'right' : 'wrong', $was, $paid, $id, $c['day']]) !== 1) {
            return false;
        }
        if ($level === null) {
            return true;
        }
        weather_eye_add($id, $right ? (int)$c['points'] : 0, 1, $right ? 1 : 0);
        return wallet_give($id, 'money', $paid);
    });
    if (!$did) {
        return;
    }
    $words = fn (string $k): string => strtolower(MCC_WEATHER[$k]['name']);
    event_add($id, $right ? 'You called it: ' . $words($was) . ' over ' . e(city_name((int)$c['city'])) . '. Maud owes you ' . money_formatter($paid) . " and has paid. <a href='weather.php'>The station</a>"
        : 'You called ' . $words($c['sky']) . ' over ' . e(city_name((int)$c['city'])) . ' and it was ' . $words($was) . ". Maud says nothing, in a way you can hear. <a href='weather.php'>The station</a>");
    if ($right) {
        progress_add($id, 'forecasts');
    }
}

function weather_eye_add(int $userid, int $points, int $made = 0, int $true = 0): void
{
    global $db;
    $db->run('INSERT INTO `v4_weather_eyes` (`userid`, `points`, `made`, `came_true`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `points` = `points` + VALUES(`points`), `made` = `made` + VALUES(`made`), `came_true` = `came_true` + VALUES(`came_true`)', [$userid, $points, $made, $true]);
}

// ---- rare weather

/** The odds of the risky one for this player. */
function weather_deed_odds(string $kind, array $me): int
{
    [, $stat, $odds] = MCC_WEATHER_DEEDS[$kind]['b'];
    return max(10, min(92, $odds + streets_skill((float)$me[$stat], (int)$me['level'])));
}

/**
 * Go out in the rare weather over the player's city. Returns ['why' => reason nothing happened] or what did: 'tone',
 * 'title', 'text', 'gains', 'first' => they had not seen this kind before. Once for each event, whichever is chosen.
 */
function weather_deed(int $userid, string $event, string $way, ?int $now = null): array
{
    global $db;
    $now ??= time();
    if (!in_array($way, ['a', 'b', 'c'], true)) {
        return ['why' => 'That is not something you can do in this.'];
    }
    $out = $db->transaction(function () use ($db, $userid, $event, $way, $now): array {
        $me = streets_player($userid, true);
        if ($me['jail'] > 0 || $me['hospital'] > 0 || ($GLOBALS['MCC_TRIP'] ?? null) !== null || ($GLOBALS['MCC_ISLE'] ?? null) !== null) {
            return ['why' => 'You would have to be out there.'];
        }
        $rare = weather_at($me['location'], $now)['rare'];
        if ($rare === null || $rare['id'] !== $event) {
            return ['why' => 'It has blown over. You look at an ordinary sky.'];
        }
        if ($db->value('SELECT 1 FROM `v4_weather_deeds` WHERE `userid` = ? AND `event` = ?', [$userid, $event]) !== null) {
            return ['why' => 'You have been out in it. Once was the offer.'];
        }
        $kind = $rare['key'];
        $first = $db->value('SELECT 1 FROM `v4_weather_deeds` WHERE `userid` = ? AND `kind` = ? LIMIT 1', [$userid, $kind]) === null;
        $crowd = min(MCC_WEATHER_CROWD[1], MCC_WEATHER_CROWD[0] * (int)$db->value('SELECT COUNT(*) FROM `v4_weather_deeds` WHERE `event` = ?', [$event]));
        $unit = streets_unit($me['level']) * (100 + $crowd) / 100;
        $say = MCC_WEATHER_DEEDS[$kind][$way];
        $deed = ['userid' => $userid, 'event' => $event, 'kind' => $kind, 'city' => $me['location'], 'way' => $way, 'at' => $now];
        $gains = ['exp' => (int)pace_apply(max(1, (int)round(streets_unit($me['level']) / 8 * 2)), $userid)];
        $ok = true;
        $text = $say[1];
        if ($way === 'a') {
            $gains['money'] = (int)round($unit * MCC_WEATHER_SURE * random_int(90, 110) / 100);
        } elseif ($way === 'b') {
            $ok = random_int(1, 100) <= weather_deed_odds($kind, $me);
            $text = $say[$ok ? 3 : 4];
            if ($ok) {
                $gains += ['money' => (int)round($unit * MCC_WEATHER_RISK * random_int(85, 115) / 100), 'crystals' => 1];
                wallet_give($userid, 'crystals', 1);
            } else {
                $gains['hp'] = -min($me['hp'] - 1, (int)ceil($me['maxhp'] * MCC_WEATHER_RISK_HP / 100));
            }
        } else {
            $cost = streets_price($me['level'], MCC_WEATHER_WAIT[0]);
            if (!wallet_take($userid, 'money', $cost)) {
                return ['why' => 'You need ' . money_formatter($cost) . ' to start that.'];
            }
            $gains['money'] = -$cost;
            $deed += ['due' => $now + MCC_WEATHER_WAIT[1] * 3600, 'base' => (int)round($unit)];
            $text = $say[2] . ' You will hear in two days.';
        }
        if (($gains['money'] ?? 0) > 0) {
            wallet_give($userid, 'money', $gains['money']);
        }
        $db->insert('v4_weather_deeds', $deed + ['ok' => $ok ? 1 : 0, 'money' => $gains['money'] ?? 0]);
        $db->exec('UPDATE `users` SET `exp` = `exp` + ?, `hp` = GREATEST(1, `hp` + ?) WHERE `userid` = ?', [$gains['exp'], $gains['hp'] ?? 0, $userid]);
        if ($first) {
            weather_eye_add($userid, MCC_WEATHER_SIGHT);
        }
        return ['why' => '', 'tone' => $ok ? ($way === 'b' ? 'jackpot' : 'win') : 'lose', 'title' => MCC_WEATHER_RARE[$kind]['name'], 'text' => $text, 'gains' => $gains, 'first' => $first, 'way' => $way, 'kind' => $kind];
    });
    if ($out['why'] === '') {
        progress_add($userid, 'wonders');
        if ($out['way'] === 'b' && $out['tone'] === 'jackpot') {
            heat_add($userid, 6, 'made use of the weather: ' . MCC_WEATHER_DEEDS[$out['kind']]['b'][0]);
        }
    }
    return $out;
}

/** Whether a sky gives a slow one what it wanted. */
function weather_wanted(string $want, array $w): bool
{
    return match ($want) { 'dry' => in_array($w['as'], ['clear', 'cloud', 'heat'], true), 'murk' => in_array($w['as'], ['cloud', 'fog'], true), 'wet' => in_array($w['as'], ['rain', 'storm', 'snow'], true), 'cold' => $w['temp'] <= 3 };
}

/** The slow one comes back. Paid once: the row stops being due in the same piece of work. */
function weather_deed_settle(array $d): void
{
    global $db;
    $id = (int)$d['userid'];
    $say = MCC_WEATHER_DEEDS[$d['kind']]['c'] ?? null;
    $good = $say !== null && weather_wanted($say[1], weather_at((int)$d['city'], (int)$d['due']));
    $pay = (int)round((int)$d['base'] * ($good ? MCC_WEATHER_WANTS[$say[1]][1] : MCC_WEATHER_MISS));
    $did = $db->attempt(function () use ($db, $id, $d, $good, $pay): bool {
        $there = $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]) !== null;
        return $db->exec('UPDATE `v4_weather_deeds` SET `due` = 0, `ok` = ?, `money` = `money` + ? WHERE `userid` = ? AND `event` = ? AND `due` > 0', [$good ? 1 : 0, $pay, $id, $d['event']]) === 1 && (!$there || wallet_give($id, 'money', $pay));
    });
    if ($did && $say !== null) {
        event_add($id, MCC_WEATHER_RARE[$d['kind']]['name'] . ', two days on: ' . $say[$good ? 3 : 4] . ' ' . money_formatter($pay) . " to you. <a href='weather.php'>The station</a>");
    }
}

// ---- what is due

/**
 * Called from city_tick(), which only one request at a time gets into: tell the Wire about rare weather, and settle calls
 * and slow deeds whose time has come. Returns when it next has something to do.
 */
function weather_tick(int $now): int
{
    global $db, $set;
    $keep = fn (string $name, string $value) => $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$set[$name] = $value, $name]);
    $cities = implode(',', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityid` LIMIT 60'), 'cityid'));
    if ($cities !== (string)($set['engine_weather_cities'] ?? '')) {
        $keep('engine_weather_cities', $cities);
    }
    $next = [$now + 3600];
    $was = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_weather_said'", [], '');       // fresh: this page's settings may be older than the last tick
    $said = array_filter(explode(',', $was));
    foreach (weather_rares($now, MCC_WEATHER_RARE_HOURS, 2) as $r) {
        $next[] = $r['from'];
        $next[] = $r['to'];
        $began = in_array("{$r['id']}+", $said, true);
        if ($r['from'] <= $now && $now < $r['to'] && !$began) {
            wire_post('event', 0, city_name($r['city']) . ': ' . MCC_WEATHER_RARE[$r['key']]['wire'] . '.', $r['city']);
            $said[] = "{$r['id']}+";
        } elseif ($r['to'] <= $now && $began && !in_array("{$r['id']}-", $said, true)) {
            $n = (int)$db->value('SELECT COUNT(*) FROM `v4_weather_deeds` WHERE `event` = ?', [$r['id']]);
            wire_post('event', 0, MCC_WEATHER_RARE[$r['key']]['name'] . ' has left ' . city_name($r['city']) . '. ' . ($n === 0 ? 'Everybody stayed indoors, and says otherwise' : ($n === 1 ? 'One person made something of it' : "{$n} people made something of it")) . '.', $r['city']);
            $said[] = "{$r['id']}-";
        }
    }
    $said = implode(',', array_slice($said, -8));
    if ($said !== $was) {
        $keep('engine_weather_said', $said);
    }
    $today = date('Y-m-d', $now);
    $last = $now >= weather_call_at($today) ? $today : date('Y-m-d', strtotime('yesterday', $now));
    $calls = $db->all("SELECT * FROM `v4_weather_calls` WHERE `state` = 'open' AND `day` <= ? ORDER BY `day`, `userid` LIMIT 40", [$last]);
    array_walk($calls, fn (array $c) => weather_call_settle($c));
    $deeds = $db->all('SELECT * FROM `v4_weather_deeds` WHERE `due` > 0 AND `due` <= ? ORDER BY `due`, `userid` LIMIT 40', [$now]);
    array_walk($deeds, fn (array $d) => weather_deed_settle($d));
    if (count($calls) === 40 || count($deeds) === 40) {
        $next[] = $now + 60;
    }
    $next[] = weather_call_at($today) > $now ? weather_call_at($today) : $now + 3600;
    return min(array_filter($next, fn (int $t): bool => $t > $now));
}
