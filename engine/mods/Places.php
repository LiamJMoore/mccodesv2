<?php
declare(strict_types=1);

/**
 * How a player finds their way about: the short menu, the eight parts of it (hub.php), the places they have pinned, and
 * how much of the city is open to them.
 *
 * What there is comes from engine/CityMap.php: city_places() for what stands on a street, city_offices() for the rest.
 * MCC_HUBS says which part of the menu each belongs to. A new page needs a line there, and in MCC_PLACE_LINES if it is
 * not on a street; tests/v4/places.py asks every place for both.
 *
 * MCC_PLACE_LEVELS is when a place is first shown to somebody new. It hides a place from a list and nothing more: whoever
 * is sent there by the story, a friend or the "Go to" box gets in, and a page with a level of its own asks for it itself.
 */

/** part => [name, icon, what it is for, [heading => pages]]. */
const MCC_HUBS = [
    'you' => ['You', 'user', 'Who you are, where you live, and what you have earned.', [
        'Today' => ['daily.php', 'missions.php', 'season.php', 'story.php', 'contests.php', 'year.php'],
        'Yours' => ['inventory.php', 'house.php', 'loft.php', 'estate.php', 'pet.php', 'family.php', 'marriage.php', 'mate.php', 'looks.php'],
        'What you can do' => ['viewuser.php', 'skills.php', 'education.php', 'edge.php', 'nature.php', 'mastery.php', 'job.php?see=record'],
        'What you have earned' => ['achievements.php', 'merits.php', 'plates.php', 'fame.php', 'dossier.php'],
        'Word for you' => ['events.php', 'mailbox.php', 'phone.php', 'secrets.php'],
    ]],
    'crime' => ['Crime', 'mask', 'Everything that costs nerve and pays cash.', [
        'Any time' => ['criminal.php', 'streets.php', 'breakin.php', 'prowl.php', 'under.php', 'still.php', 'outfit.php'],
        'With a plan' => ['heist.php', 'score.php', 'train.php', 'vaults.php', 'convoy.php', 'con.php', 'nightwork.php', 'funny.php', 'criminal.php?see=name'],
        'What people know' => ['dirt.php', 'cases.php', 'insider.php'],
        'The law' => ['heat.php', 'wanted.php', 'court.php', 'jail.php', 'breakout.php', 'fedjail.php'],
    ]],
    'fight' => ['Fight', 'swords', 'Get strong, find somebody, and get patched up.', [
        'Get ready' => ['gym.php', 'arms.php', 'bodyguards.php', 'hospital.php'],
        'Find somebody' => ['battletent.php', 'targets.php', 'bounties.php', 'hunter.php', 'notebook.php'],
        'Watch and back' => ['corner.php', 'films.php'],
    ]],
    'money' => ['Money', 'bank', 'Earn it, keep it, and make it work.', [
        'Work' => ['job.php', 'business.php', 'firms.php', 'tenders.php', 'trade.php', 'works.php'],
        'Keep it and grow it' => ['bank.php', 'cyberbank.php', 'invest.php', 'stocks.php', 'crypto.php', 'crystaltemple.php', 'loanshark.php'],
        'Power and machines' => ['grid.php', 'control.php', 'lab.php', 'operator.php', 'meter.php'],
        'On paper' => ['ledger.php', 'books.php', 'economy.php'],
    ]],
    'gang' => ['Gang', 'users', 'Your people, their ground, and who they are at war with.', [
        'Your people' => ['yourgang.php', 'yourgang.php?action=table', 'gangcentral.php', 'pacts.php', 'spy.php'],
        'Ground' => ['turf.php', 'siege.php', 'gangwars.php', 'underworld.php', 'follow.php', 'crisis.php'],
    ]],
    'shops' => ['Shops', 'cart', 'Buy it, sell it, mend it, drive it.', [
        'Shops' => ['shops.php', 'crystalshop.php', 'pawn.php', 'craft.php', 'tip.php', 'museum.php'],
        'From other players' => ['itemmarket.php', 'stall.php', 'auction.php', 'cmarket.php'],
        'Cars' => ['showroom.php', 'motors.php', 'vehicles.php'],
        'The game' => ['store.php', 'purchases.php'],
    ]],
    'out' => ['Going out', 'dice', 'Cards, races, a night at the club, and other cities.', [
        'Tables and tickets' => ['casino.php', 'cardroom.php', 'backroom.php', 'slotsmachine.php', 'roulette.php', 'lucky.php', 'lottery.php'],
        'Nights out' => ['track.php', 'club.php', 'cinema.php', 'taxi.php', 'hardbench.php', 'landmark.php'],
        'Out of town' => ['monorail.php', 'port.php', 'island.php', 'weather.php'],
    ]],
    'people' => ['People', 'chat', 'Who is about, what they are saying, and who is winning.', [
        'Talk' => ['chat.php', 'forums.php', 'feed.php', 'friendslist.php', 'souls.php', 'known.php', 'block.php', 'residents.php', 'faith.php', 'thetwelve.php', 'kingmaker.php', 'blacklist.php'],
        'News' => ['announcements.php', 'stories.php', 'wire.php', 'newspaper.php', 'newspaper.php?see=ads', 'press.php', 'polling.php', 'cityhall.php', 'nations.php', 'blackout.php', 'disaster.php'],
        'Find somebody' => ['search.php', 'userlist.php', 'usersonline.php', 'welcome.php', 'invite.php', 'stafflist.php'],
        'Who is winning' => ['world.php', 'power.php', 'record.php', 'ladders.php', 'halloffame.php', 'history.php', 'founders.php', 'stats.php'],
    ]],
    'help' => ['Settings', 'gear', 'How the game looks, how it works, and who to ask.', [
        'Settings' => ['preferences.php', 'app.php', 'apidocs.php'],
        'Help' => ['helptutorial.php', 'gamerules.php', 'tickets.php', 'preport.php', 'decisions.php', 'apply.php'],
    ]],
];
/** What a place is for, where it is not on a street (those have a line of their own in city_places()). */
const MCC_PLACE_LINES = [
    'index.php' => 'What is waiting for you, first things first.', 'story.php' => 'Mags wants her rent, and it goes on from there.', 'nature.php' => 'What kind of person all this has made you.',
    'skills.php' => 'Spend the point that each level gives you.', 'edge.php' => 'Everything that is helping you, in one place.', 'bodyguards.php' => 'Hired people who stand between you and trouble.',
    'breakin.php' => 'Into somebody\'s house while they are out.', 'insider.php' => 'Tips from people who should not be talking.', 'criminal.php?see=name' => 'Old hands who teach a trade, one job at a time.',
    'breakout.php' => 'Getting out of Blackmoor without asking.', 'job.php?see=record' => 'Every post you have held, and what it taught you.', 'estate.php' => 'Rooms, houses and mortgages. To buy, let or sell.',
    'inventory.php' => 'What you own, and what you are wearing.', 'events.php' => 'What happened to you while you were away.', 'mailbox.php' => 'Letters from other players.', 'phone.php' => 'People who ring you with work.',
    'follow.php' => 'Who pays whom among the residents, and who is about to be robbed.', 'heat.php' => 'How badly the police want you, and how to cool off.', 'dossier.php' => 'What the city\'s powers think of you.', 'firms.php' => 'Every company in the city, and who is hiring.', 'ladders.php' => 'You against people of your own level.',
    'invite.php' => 'Something for both of you.', 'year.php' => 'What the city keeps, month by month.', 'blackout.php' => 'The night the lights go out.', 'disaster.php' => 'Fires, hard winters and gold: which city has one, and what you can do.', 'yourgang.php' => 'The vault, the armoury and the plans.',
    'yourgang.php?action=table' => 'The room you all meet in.', 'viewuser.php' => 'What everybody else sees.', 'ledger.php' => 'Every dollar in and out.', 'books.php' => 'What you are worth, and where it came from.', 'economy.php' => 'Prices, pay and work among the residents, and which city is short of what.', 'secrets.php' => 'Things you have noticed.',
    'crypto.php' => 'Coins that never sleep, and a wallet nobody can see into.', 'mastery.php' => 'What there is past the last level.', 'missions.php' => 'A few things to do today, and what they pay.', 'season.php' => 'Points for playing, and a prize at each step.',
    'contests.php' => 'What everybody is competing at this week.', 'achievements.php' => 'What you have done, and what is nearly done.', 'plates.php' => 'What hangs behind your name.', 'merits.php' => 'Small bonuses that stay for good.', 'fame.php' => 'How well known you are, and for what.',
    'store.php' => 'Memberships, gold and packs. They keep the game open.', 'purchases.php' => 'What you have bought, and whether it has come.', 'slotsmachine.php' => 'Three reels and a handle.', 'roulette.php' => 'A number, a colour, a small white ball.', 'lucky.php' => 'You do not know what is in it either.',
    'userlist.php' => 'Everybody in the game.', 'usersonline.php' => 'Who is here now.', 'thetwelve.php' => 'Twelve characters an AI plays, and how they get on.', 'search.php' => 'By name, number, level or city.', 'targets.php' => 'People you could beat.', 'gangwars.php' => 'Who is at war, and who is losing.', 'fedjail.php' => 'Who the staff have put away.',
    'notebook.php' => 'Names you mean to come back to.', 'films.php' => 'Fights, played back blow by blow.', 'world.php' => 'Every city on one map, hour by hour.', 'power.php' => 'Who runs the government, the gangs and the big companies.', 'underworld.php' => 'Who has which city, who pays them, and what is said about it.', 'nations.php' => 'How the cities get on with each other, and why.', 'record.php' => 'The best at everything there is to be best at.', 'halloffame.php' => 'The top of the city.', 'history.php' => 'What happened here, and who did it.', 'founders.php' => 'The first hundred, in stone.', 'faith.php' => 'What residents believe, and a seat in one of their chapels.', 'kingmaker.php' => 'Stand behind a resident who is going places.',
    'stafflist.php' => 'Who looks after the place.', 'stats.php' => 'The whole game in numbers.', 'chat.php' => 'Talk to whoever is about.', 'wire.php' => 'What is happening to everybody else.', 'stories.php' => 'Who is rising, who is falling, and whoever you follow.', 'feed.php' => 'What the city is posting.', 'forums.php' => 'Longer talk, and questions.',
    'announcements.php' => 'News from the staff.', 'newspaper.php' => 'Yesterday, as the paper tells it.', 'newspaper.php?see=ads' => 'Wanted, for sale, and personal.', 'press.php' => 'Stories written by players.', 'welcome.php' => 'New here, or glad to help somebody who is.', 'polling.php' => 'Questions put to the players.',
    'friendslist.php' => 'People you trust.', 'blacklist.php' => 'People you do not.', 'preferences.php' => 'Your name, password, picture and sounds.', 'app.php' => 'The bar at the bottom, text size and notifications.', 'apidocs.php' => 'A key for tools of your own.', 'tickets.php' => 'Ask the staff.',
    'preport.php' => 'Tell the staff about somebody.', 'helptutorial.php' => 'How everything works, by topic.', 'gamerules.php' => 'What gets you put out.', 'apply.php' => 'Help run the place.', 'decisions.php' => 'What the staff have decided about you, and why.', 'staff.php' => 'The staff\'s own rooms.',
    'grid.php' => 'The country\'s electricity, live, and a share of it.', 'control.php' => 'Two shifts a day, keeping the lights on.', 'operator.php' => 'The machine that runs the system, and what it asks.', 'lab.php' => 'Racks, models, and people who pay for answers.', 'meter.php' => 'Your power bill, and who sells it to you.',
    'mate.php' => 'Ask it anything about how you are doing.', 'known.php' => 'What they say about you in each city, and who wants a word.', 'block.php' => 'Who lives round about, and who has gone.', 'showroom.php' => 'New cars. Sit in one, drive one, pay by the week.',
];
/** The parts of a city that have no walks in them (engine/mods/Streets.php names the rest, city by city): [name, line]. */
const MCC_PLACE_STREETS = [
    'old' => ['Old Town', 'The houses lean on each other. Some of them have been leaning for longer than there has been a city.'],
    'square' => ['Courthouse Square', 'Wide steps, and people sitting on them who have been told to wait.'],
    'fields' => ['The Fields', 'The end of the tram line. Whatever does not fit in the city ends up here.'],
    'power' => ['The Wires', 'It hums. You stop hearing it after a week, and then one night it stops.'],
];
/** The level a place is first shown at; one that is not here has always been there. */
const MCC_PLACE_LEVELS = [
    'residents.php' => 2, 'known.php' => 2, 'block.php' => 2, 'faith.php' => 2, 'power.php' => 2, 'underworld.php' => 2, 'world.php' => 2, 'casino.php' => 2, 'cardroom.php' => 2, 'taxi.php' => 2, 'landmark.php' => 2, 'under.php' => 2, 'outfit.php' => 2, 'itemmarket.php' => 2, 'museum.php' => 2, 'tip.php' => 2, 'pet.php' => 2,
    'firms.php' => 2, 'weather.php' => 2, 'disaster.php' => 2, 'mate.php' => 2, 'targets.php' => 2, 'slotsmachine.php' => 2, 'roulette.php' => 2, 'lucky.php' => 2, 'hardbench.php' => 2,
    'trade.php' => 3, 'monorail.php' => 3, 'still.php' => 3, 'business.php' => 3, 'turf.php' => 3, 'heist.php' => 3, 'bounties.php' => 3, 'craft.php' => 3, 'works.php' => 3, 'cityhall.php' => 3, 'nations.php' => 3, 'cases.php' => 3, 'track.php' => 3, 'vaults.php' => 3, 'showroom.php' => 3,
    'insider.php' => 3, 'estate.php' => 3, 'cmarket.php' => 3, 'gangwars.php' => 3, 'loanshark.php' => 3, 'notebook.php' => 3, 'films.php' => 3, 'criminal.php?see=name' => 3, 'kingmaker.php' => 3,
    'vehicles.php' => 4, 'follow.php' => 4, 'economy.php' => 4, 'motors.php' => 4, 'stocks.php' => 4, 'invest.php' => 4, 'backroom.php' => 4, 'cinema.php' => 4, 'arms.php' => 4, 'prowl.php' => 4, 'stall.php' => 4, 'auction.php' => 4, 'wanted.php' => 4, 'dirt.php' => 4, 'loft.php' => 4, 'dossier.php' => 4, 'edge.php' => 4,
    'train.php' => 5, 'crypto.php' => 5, 'club.php' => 5, 'funny.php' => 5, 'marriage.php' => 5, 'family.php' => 5, 'court.php' => 5, 'spy.php' => 5, 'convoy.php' => 5, 'grid.php' => 5, 'meter.php' => 5, 'bodyguards.php' => 5, 'crystaltemple.php' => 5, 'cyberbank.php' => 5,
    'port.php' => 6, 'corner.php' => 6, 'score.php' => 6, 'siege.php' => 6, 'crisis.php' => 6, 'operator.php' => 6, 'breakout.php' => 6, 'tenders.php' => 7, 'pacts.php' => 7, 'hunter.php' => 8, 'nightwork.php' => 10, 'con.php' => 12, 'breakin.php' => 12, 'control.php' => 12, 'lab.php' => 12, 'island.php' => 15, 'mastery.php' => 100,
];
const MCC_PIN_MOST = 6;
const MCC_PINS_FIRST = ['criminal.php', 'gym.php', 'streets.php', 'job.php', 'inventory.php', 'missions.php'];

/** Which place an address is: the page, and what is asked of it where that makes it another place. */
function place_key(string $href): string
{
    return isset(MCC_PLACE_LINES[$href]) ? $href : (string)strtok($href, '?#');
}

/** Everywhere there is to go: [key => ['href', 'icon', 'name' (plain), 'line', 'where', 'level']]. Nothing staff have shut. */
function places_all(array $ir): array
{
    return once('places_all', function () use ($ir): array {
        $out = [];
        foreach (city_places($ir) as $d) {
            foreach (array_filter($d['places']) as $href => $p) {
                if (city_shut_page((string)strtok($href, '?')) === '') {
                    $out[place_key($href)] = ['href' => $href, 'icon' => $p['icon'], 'name' => $p['name'], 'line' => $p['line'], 'where' => $d['name']];
                }
            }
        }
        foreach (city_offices($ir) + ['Settings' => [['app.php', 'phone', 'This Phone']]] as $group => $links) {
            foreach ($links as [$href, $icon, $name]) {
                $out[place_key($href)] ??= ['href' => $href, 'icon' => $icon, 'name' => $name, 'line' => MCC_PLACE_LINES[place_key($href)] ?? '', 'where' => $group];
            }
        }
        if (isset($out['purchases.php']) === false && city_page_exists('purchases.php')) {
            $out['purchases.php'] = ['href' => 'purchases.php', 'icon' => 'list', 'name' => 'What You Bought', 'line' => MCC_PLACE_LINES['purchases.php'], 'where' => 'Rewards'];
        }
        foreach ($out as $key => $p) {
            $out[$key]['level'] = place_level($key);
        }
        return $out;
    });
}

function place_level(string $key): int
{
    return MCC_PLACE_LEVELS[$key] ?? 1;
}

/** The level this player has as far as places go: those who were here before the city opened a little at a time, and staff, have all of it. */
function places_level(array $ir): int
{
    global $set;
    return (int)$ir['userid'] <= (int)($set['engine_places_old'] ?? 0) || (int)$ir['user_level'] > 1 ? PHP_INT_MAX : (int)$ir['level'];
}

/** The places that levels $from (not) to $to (included) opened for a player, as places_all() has them. */
function places_new(array $ir, int $from, int $to): array
{
    return places_level($ir) === PHP_INT_MAX ? [] : array_filter(places_all($ir), fn (array $p): bool => $p['level'] > $from && $p['level'] <= $to);
}

/** [key => true] for what is shown to a player whatever their level: what is going on there, and what they have there. $marks: home_marks(). */
function places_theirs(?array $mine, array $marks = []): array
{
    $out = array_fill_keys(array_keys($marks), true);
    foreach ([...($mine['going'] ?? []), ...($mine['yours'] ?? [])] as $l) {
        $out[place_key($l[0])] = true;
    }
    return $out;
}

/** Whether a place is on this player's lists. */
function place_open(string $key, array $ir, array $theirs = []): bool
{
    return place_level($key) <= places_level($ir) || isset($theirs[$key]);
}

/** Which part of the menu a place is in, or ''. */
function place_hub(string $key): string
{
    static $of = null;
    if ($of === null) {
        $of = [];
        foreach (MCC_HUBS as $id => [, , , $groups]) {
            foreach ($groups as $pages) {
                $of += array_fill_keys($pages, $id);
            }
        }
    }
    return $of[$key] ?? $of[(string)strtok($key, '?')] ?? '';
}

/** What a player has pinned, as keys, in their order. $kept: v4_pins.pins, null for somebody who has never chosen. */
function pins_of(?string $kept): array
{
    return $kept === null || $kept === '' ? MCC_PINS_FIRST : ($kept === '-' ? [] : array_slice(array_values(array_unique(explode("\n", $kept))), 0, MCC_PIN_MOST));
}

/** Put a place in the menu, or take it out. What went wrong, or ''. */
function pin_set(array $ir, string $key, bool $on): string
{
    global $db;
    $me = (int)$ir['userid'];
    if (!isset(places_all($ir)[$key])) {
        return 'There is no such place.';
    }
    return $db->transaction(function () use ($db, $me, $key, $on, $ir): string {
        $db->exec("INSERT IGNORE INTO `v4_pins` (`userid`, `pins`) VALUES (?, '')", [$me]);
        $has = pins_of((string)$db->value('SELECT `pins` FROM `v4_pins` WHERE `userid` = ? FOR UPDATE', [$me]));
        $new = array_values(array_diff($has, [$key]));
        if ($on) {
            $away = array_filter($new, fn (string $k): bool => !isset(places_all($ir)[$k]));       // in another city, or shut: it keeps its pin until the room is wanted
            if ($away && count($new) >= MCC_PIN_MOST) {
                unset($new[array_key_first($away)]);
            }
            if (count($new) >= MCC_PIN_MOST) {
                return 'There is room for ' . MCC_PIN_MOST . '. Take one down first.';
            }
            $new[] = $key;
        }
        $db->exec('UPDATE `v4_pins` SET `pins` = ? WHERE `userid` = ?', [$new ? implode("\n", $new) : '-', $me]);
        return '';
    });
}

/** The name a player's own thing gives to its page: [key => HTML]. Only for a page that is all theirs: the exchange is not called after their shares. */
function places_named(?array $mine): array
{
    $out = [];
    foreach ($mine['yours'] ?? [] as $l) {
        if (in_array($l[0], ['yourgang.php', 'business.php', 'club.php', 'island.php', 'loft.php', 'pet.php', 'family.php'], true)) {
            $out[$l[0]] = $l[2];
        }
    }
    return $out;
}

/**
 * What is written beside a place: $marks (home_marks()), and on top of that what is under way there, what a thing of theirs is asking for,
 * rewards that are waiting, and how many other players are here, if any are. $today: the missions too, for the pages that list places. [key => ['text', 'hot']]
 */
function places_marks(array $ir, ?array $mine, array $marks = [], bool $today = false): array
{
    foreach ($mine['going'] ?? [] as $l) {                       // a race that is about to start says so over the races
        if (($l[3] ?? '') !== '') {
            $marks[place_key($l[0])] ??= ['text' => (string)$l[3], 'hot' => !empty($l[4])];
        }
    }
    foreach ($mine['yours'] ?? [] as $l) {
        if (!empty($l[4]) || in_array($l[3] ?? '', ['hungry', 'shut'], true)) {
            $marks[place_key($l[0])] ??= ['text' => (string)$l[3], 'hot' => !empty($l[4])];
        }
    }
    $me = (int)$ir['userid'];
    if (!(once('daily', fn () => daily_status($me, (int)$ir['level']))['claimed'] ?? true)) {
        $marks['daily.php'] ??= ['text' => 'claim', 'hot' => true];
    }
    if (($n = season_waiting($me, once('season', fn () => season_status($me)))) > 0) {
        $marks['season.php'] = ['text' => (string)$n, 'hot' => true];
    }
    if ((int)$ir['new_announcements'] > 0) {
        $marks['announcements.php'] = ['text' => (int)$ir['new_announcements'] . ' new', 'hot' => true];
    }
    if (($today || in_array('usersonline.php', pins_of(once('menu_facts', fn () => null)['pins'] ?? null), true)) && ($n = players_about($me)) > 0) {
        $marks['usersonline.php'] ??= ['text' => "{$n} here", 'hot' => true];
    }
    foreach ($today ? once('missions', fn () => missions_today($me, (int)$ir['level'])) : [] as $m) {      // a mission is never for a place that is not on the list
        if ((int)$m['claimed'] === 0 && (int)$m['progress'] < (int)$m['target'] && isset(MCC_MISSIONS[$m['mission']]['href'])) {
            $marks[place_key(MCC_MISSIONS[$m['mission']]['href'])] ??= ['text' => 'mission', 'hot' => false];
        }
    }
    return $marks;
}

/** What is waiting in each part of the menu: [part => how many things want something now]. */
function hub_counts(?array $mine): array
{
    $out = [];
    foreach ([...($mine['going'] ?? []), ...($mine['yours'] ?? [])] as $l) {
        if (!empty($l[4])) {
            $hub = place_hub(place_key($l[0]));
            $out[$hub] = ($out[$hub] ?? 0) + 1;
        }
    }
    return $out;
}

/**
 * One place in a list: its icon, its name, what it is for, and what is waiting there.
 * $mark: ['text', 'hot'] or null. $named: HTML to call it by instead. $end: what goes after the link (the pin).
 */
function place_row(array $p, ?array $mark = null, string $named = '', string $end = ''): string
{
    return "<li><a href='" . e($p['href']) . "'>" . ui_icon($p['icon'], 22) . '<span><b>' . ($named !== '' ? $named : e($p['name'])) . '</b><small>' . ($named !== '' && $named !== e($p['name']) ? e($p['name']) . '. ' : '') . e($p['line']) . '</small></span>'
        . ($mark !== null ? "<em class='" . ($mark['hot'] ? 'hot' : '') . "'>" . e($mark['text']) . '</em>' : '') . "</a>{$end}</li>";
}

/** The next things the city will show this player, soonest first: [level => [name, ...]], for as many levels as asked. */
function places_ahead(array $ir, array $theirs = [], int $levels = 2): array
{
    $out = [];
    foreach (places_all($ir) as $key => $p) {
        if (!place_open($key, $ir, $theirs) && $p['level'] < 100) {
            $out[$p['level']][] = $p['name'];
        }
    }
    ksort($out);
    return array_slice($out, 0, $levels, true);
}

/** "At level 3: The Races, ..." for the foot of a list, or ''. */
function places_ahead_note(array $ir, array $theirs = []): string
{
    $o = '';
    foreach (places_ahead($ir, $theirs) as $level => $names) {
        $o .= "<li><b>Level {$level}</b><span>" . e(implode(', ', array_slice($names, 0, 6))) . (count($names) > 6 ? ', and ' . (count($names) - 6) . ' more' : '') . '</span></li>';
    }
    return $o === '' ? '' : "<section class='ahead'><h4>Opening next</h4><p class='quiet'>The city shows you a little more each time you go up.</p><ul>{$o}</ul></section>";
}

/** A part of the menu, as the menu prints it. $n: how many things want something there. */
function hub_link(string $id, string $name, string $icon, int $n, bool $on): string
{
    $here = $on && ui_here() === 'hub.php';
    return "<a href='hub.php?at={$id}' class='nav-a" . ($on ? ' on' : '') . ($n > 0 ? ' hot' : '') . "'" . ($here ? " aria-current='page'" : ($on ? " aria-current='true'" : '')) . '>' . ui_icon($icon) . "<span>{$name}</span>"
        . ($n > 0 ? "<em class='nav-badge'>" . min(99, $n) . '</em>' : '') . '</a>';
}
