<?php
declare(strict_types=1);

/**
 * The map of a city: where every place in the game stands, and the drawing it stands on.
 *
 * Every city has the same nine districts with the same places in them, so a player who knows one knows them all. What
 * differs is worked out from the city's number: which side the water is on, whether it is a river or the coast, where
 * in its district each place stands, and what is built around it. Nothing is stored.
 *
 * city_places() is the one list of places. The Explore page draws it, and the "Go to" box searches it.
 */

/** The page a player holds the map at: units of the drawing, and pixels on a phone (where it is panned sideways). */
const MCC_MAP_W = 960;
const MCC_MAP_H = 924;
const MCC_MAP_CELL = [276, 288];           // a district
const MCC_MAP_SLOT = [92, 87];             // one of the nine lots in it

/** The ground by the time of day; the sky, lamps and moon are in MCC_ART_SKY (engine/Art.php). */
const MCC_MAP_INK = [                      // street, lot, roof, side, water, shore, park, tree, line on the road
    'dawn' => ['#3A3440', '#26222D', '#40394A', '#1B1822', '#35506A', '#6E5A60', '#2B3A34', '#3D5247', '#6D6070'],
    'day' => ['#565D5D', '#3A4142', '#5B6464', '#2A3031', '#4B7384', '#8B8570', '#3F5641', '#567556', '#8A9190'],
    'dusk' => ['#33262C', '#211A20', '#3B2D34', '#171216', '#243447', '#5D3E35', '#25302A', '#35463B', '#65484A'],
    'night' => ['#22252E', '#15171D', '#262A35', '#0E1015', '#0E2338', '#2C3340', '#15241D', '#22382D', '#454A58'],
];

/**
 * The buildings, seen from the street, 64 by 48 with the ground at 48. For each: the walls, the darker parts, what is
 * lit, and what is gold.
 */
const MCC_MAP_BUILDINGS = [
    'warehouse' => ['M4 48V25l14-8v8l14-8v8l14-8v8l14-8v31z', 'M10 32h14v16H10zM30 32h24v6H30z', 'M31 33h6v4h-6zM39 33h6v4h-6zM47 33h6v4h-6z', ''],
    'crane' => ['M4 48V36h20v12zM8 35V25h16v10zM26 48V38h16v10zM46 48V8h4v40zM30 8h30v3H30zM46 8l2-6 2 6z', 'M9 37v10M14 37v10M19 37v10M31 39v8M37 39v8M13 26v8M18 26v8', 'M44 13h8v6h-8z', 'M33 11h1.600v13H33zM30 24h8v5h-8z'],
    'garage' => ['M4 48V24l4-6h48l4 6v24z', 'M9 29h20v19H9zM35 29h20v19H35z', 'M11 31h16v4H11zM37 31h16v4H37z', 'M20 11h24v6H20z'],
    'station' => ['M4 48V28Q32 2 60 28v20z', 'M10 48V31Q32 12 54 31v17z', 'M14 34q18-15 36 0v4H14z', 'M18 46v-5q0-2 2-2h24q2 0 2 2v5z'],
    'auction' => ['M8 48V22h48v26zM5 22L32 6l27 16z', 'M27 34h10v14H27z', 'M13 28h8v8h-8zM43 28h8v8h-8z', 'M28 14h8v4h-8zM31 18h2v3h-2z'],
    'factory' => ['M4 48V28l12-7v7l12-7v7h10V6h7v22h15v20z', 'M24 36h12v12H24z', 'M9 33h9v6H9zM44 33h10v6H44z', ''],
    'bank' => ['M4 48v-4h56v4zM7 20v-3L32 3l25 14v3zM11 20h7v24h-7zM23 20h6v24h-6zM35 20h6v24h-6zM46 20h7v24h-7z', 'M18 20h5v24h-5zM29 20h6v24h-6zM41 20h5v24h-5z', 'M30 30h4v14h-4z', 'M32 7a4 4 0 100 8 4 4 0 000-8z'],
    'tower' => ['M18 48V10h28v38zM24 10V4h16v6z', 'M46 48V16l6 4v28z', 'M22 15h5v4h-5zM30 15h5v4h-5zM38 15h4v4h-4zM22 23h5v4h-5zM38 23h4v4h-4zM30 31h5v4h-5zM22 31h5v4h-5zM38 39h4v4h-4zM22 39h5v4h-5z', ''],
    'exchange' => ['M8 48V14h48v34z', 'M12 18h40v14H12z', 'M14 37h7v11h-7zM28 37h8v11h-8zM43 37h7v11h-7z', 'M13.500 29l8-6 7 4 9-8 6 3 7-4v2.500l-7 4-6-3-9 8-7-4-8 6z'],
    'vault' => ['M8 48V12h48v36z', 'M32 18a12 12 0 100 24 12 12 0 000-24z', 'M12 16h5v5h-5zM47 16h5v5h-5z', 'M32 23a7 7 0 100 14 7 7 0 000-14zm0 4a3 3 0 110 6 3 3 0 010-6z'],
    'shop' => ['M8 48V14h48v34z', 'M8 26h48v3H8z', 'M12 31h17v11H12zM35 31h9v17h-9z', 'M8 20h8v7H8zM24 20h8v7h-8zM40 20h8v7h-8z'],
    'office' => ['M10 48V8h20v40zM30 48V20h24v28z', 'M34 40h7v8h-7z', 'M14 13h4v4h-4zM22 13h4v4h-4zM14 21h4v4h-4zM22 29h4v4h-4zM14 37h4v4h-4zM35 25h5v4h-5zM45 25h5v4h-5zM45 33h5v4h-5z', ''],
    'school' => ['M4 48V26h56v22zM22 26V14l10-8 10 8v12z', 'M27 36h10v12H27z', 'M9 31h6v7H9zM17 31h6v7h-6zM41 31h6v7h-6zM49 31h6v7h-6z', 'M32 13a4 4 0 100 8 4 4 0 000-8z'],
    'hospital' => ['M6 48V22h14V8h24v14h14v26z', 'M27 38h10v10H27z', 'M10 27h6v5h-6zM10 37h6v5h-6zM48 27h6v5h-6zM48 37h6v5h-6zM22 28h20v4H22z', 'M29.500 11h5v4h4v5h-4v4h-5v-4h-4v-5h4z'],
    'house' => ['M10 48V26h34v22zM6 27L27 9l21 18zM46 48V32h12v16z', 'M23 36h8v12h-8zM36 10h5v9l-5-4z', 'M14 31h6v6h-6zM34 31h6v6h-6zM49 37h5v5h-5z', ''],
    'stalls' => ['M6 48V28h3v20zM28 48V28h3v20zM34 48V32h3v16zM55 48V32h3v16zM8 40h20v8H8zM36 42h20v6H36z', 'M4 28l4-10h22l4 10z', 'M33 32l3-9h20l4 9z', 'M8 18h5l-3 10H4zM19 18h5l1 10h-6zM40 23h5l-1 9h-6zM51 23h5l4 9h-6z'],
    'gemhouse' => ['M12 48V24h40v24zM8 24h48v-4H8z', 'M26 34h12v14H26z', 'M16 29h7v8h-7zM41 29h7v8h-7z', 'M22 17l4-12h12l4 12z'],
    'chapel' => ['M24 48V28l15-9 15 9v20zM10 48V20l7-13 7 13v28z', 'M35 37h8v11h-8z', 'M15 24h4v7h-4zM39 25a3 3 0 100 6 3 3 0 000-6z', 'M16.200 0h1.600v3H20v1.600h-2.200V9h-1.600V4.600H14V3h2.200z'],
    'booth' => ['M16 48V24h32v24z', 'M20 30h24v9H20z', 'M22 32h20v5H22z', 'M12 24l4-10h32l4 10zM31 6h2v8h-2z'],
    'casino' => ['M4 48V26h42v22zM46 48V4h12v44z', 'M18 36h12v12H18z', 'M7 29h4v3H7zM14 29h4v3h-4zM21 29h4v3h-4zM28 29h4v3h-4zM35 29h4v3h-4zM8 37h6v7H8zM34 37h6v7h-6z', 'M49 8h6v6h-6zM49 17h6v6h-6zM49 26h6v6h-6zM4 23h42v3H4z'],
    'dome' => ['M6 48V28h52v20zM12 28a20 20 0 0140 0z', 'M27 36h10v12H27z', 'M11 33h5v8h-5zM19 33h5v8h-5zM40 33h5v8h-5zM48 33h5v8h-5z', 'M31 3h2v6h-2zM12 26h40v2.500H12z'],
    'temple' => ['M4 48v-8h56v8zM11 40v-8h42v8zM18 32v-8h28v8z', 'M27 36h10v12H27z', 'M29 38h6v10h-6z', 'M32 4l8 9-8 10-8-10z'],
    'gym' => ['M6 48V18h52v30z', 'M27 36h10v12H27z', 'M10 31h12v9H10zM42 31h12v9H42z', 'M14 20h3v9h-3zM18 22h3v5h-3zM21 23.500h22v2H21zM43 22h3v5h-3zM47 20h3v9h-3z'],
    'tent' => ['M6 48l4-20L32 8l22 20 4 20z', 'M32 8l-8 20 1 20h14l1-20z', 'M28 48l4-16 4 16z', 'M31 1h1.500v8H31zM32.500 1h9l-3 2.500 3 2.500h-9z'],
    'kennel' => ['M8 48V28l18-14 18 14v20zM46 48V34h12v14z', 'M20 48V36q6-8 12 0v12z', 'M49 38h6v4h-6z', 'M23 24h6v4h-6z'],
    'prison' => ['M4 48V14h12v10h32V14h12v34zM2 14v-5h16v5zM46 14v-5h16v5z', 'M27 34h10v14H27z', 'M7 19h6v4H7zM51 19h6v4h-6zM20 28h3v5h-3zM41 28h3v5h-3zM7 32h3v5H7zM54 32h3v5h-3z', ''],
    'fortress' => ['M2 48V22h6v-5h6v5h6v-5h6v5h12v-5h6v5h6v-5h6v5h6v26z', 'M24 34q8-9 16 0v14H24z', 'M9 30h3v7H9zM16 30h3v7h-3zM45 30h3v7h-3zM52 30h3v7h-3z', 'M31 6h1.500v16H31zM32.500 6h10v7h-10z'],
    'tenement' => ['M12 48V8h38v40zM10 8V5h42v3z', 'M27 38h8v10h-8zM36 14h11v1.500H36zM36 23h11v1.500H36zM36 32h11v1.500H36z', 'M16 13h6v6h-6zM39 17h6v5h-6zM26 22h6v6h-6zM16 31h6v6h-6z', ''],
    'hideout' => ['M4 48V20h30v28zM36 48V28h24v20z', 'M13 32h12v16H13zM41 34h14v14H41z', 'M8 25h5v4H8zM26 25h5v4h-5z', 'M43 38h10v1.500H43zM43 42h10v1.500H43z'],
    'billboard' => ['M14 48V34h4v14zM46 48V34h4v14zM6 8h52v26H6z', 'M9 11h46v20H9z', 'M12 14h12v14H12zM28 23h22v2H28zM28 27h15v2H28z', 'M28 14h22v5H28z'],
    'club' => ['M6 48V16h52v32z', 'M26 32h12v16H26z', 'M11 34h9v8h-9zM44 34h9v8h-9z', 'M14 20h36v7H14zM30 40h4v8h-4z'],
    'flagpole' => ['M10 48V24h34v24zM8 24v-3h38v3z', 'M23 36h9v12h-9z', 'M14 29h6v6h-6zM35 29h6v6h-6z', 'M52 48V4h2v44zM36 5h16v11H36l4-5.500z'],
];

/**
 * Every place in the city, by district: ['docks' => ['name' => ..., 'places' => [href => ['icon', 'name', 'line', 'building']]]].
 * A page that is not installed keeps its lot (so nothing else moves when it opens) but is null.
 */
function city_places(array $ir): array
{
    $mark = landmark_of((int)$ir['location']);                               // the one place no other city has
    $cyber = (int)$ir['location'] === 5;                                     // two places are only in the fifth city
    $out = [
        'docks' => ['The Docks', [
            'trade.php' => ['crate', 'Trading Post', 'Buy here, fly, sell there. Lots by the hour.', 'crane'],
            'port.php' => ['anchor', 'The Port', 'Ships in and out. Some of what is on them is for sale.', 'crane'],
            'train.php' => ['ticket', 'The Night Mail', 'A train worth robbing, or guarding, every two hours.', 'station'],
            'vehicles.php' => ['key', 'Garage and Hangar', 'Your own car or plane: no ticket, quicker journeys.', 'garage'],
            'monorail.php' => ['plane', 'Departures', 'By rail or by air to another city.', 'station'],
            'island.php' => ['anchor', 'Private Island', 'A deed, a launch, and a place of your own.', 'booth'],
            'motors.php' => ['car', 'The Lock-up', 'Lift cars, tune them, race them, find homes for the classics.', 'garage'],
            'hardbench.php' => ['heart', 'The Hard Bench', 'Soup, a box, and a wall of names.', 'chapel'],
            'still.php' => ['barrel', 'The Still', 'Lay down barrels and pick your moment.', 'warehouse'],
        ]],
        'downtown' => ['Downtown', [
            'bank.php' => ['bank', 'City Bank', 'Keep your money safe from muggers.', 'bank'],
            'stocks.php' => ['chart', 'Stock Market', 'Prices move every 15 minutes.', 'exchange'],
            'invest.php' => ['vault', 'Investment Bank', 'Lock money away for interest.', 'vault'],
            'business.php' => ['briefcase', 'Your Company', 'From a newsstand to an oil rig. Build it, staff it, run it.', 'shop'],
            'firms.php' => ['users', 'Companies', 'Every company in the city, and who is hiring.', 'exchange'],
            'job.php' => ['briefcase', 'Your Job', 'A steady wage and a career.', 'office'],
            'education.php' => ['cap', 'Local School', 'A lesson a day, an examination, and a degree.', 'school'],
            'hospital.php' => ['cross', 'Hospital', 'Who is in, and for how long.', 'hospital'],
            // one lot for the two of them: where the Cyber Bank stands, the coin exchange is in the list below the map
            ...($cyber ? ['cyberbank.php' => ['bank', 'Cyber Bank', 'An offshore account.', 'tower']] : ['crypto.php' => ['chart', 'Crypto Exchange', 'Coins that never sleep, and a wallet nobody can see into.', 'tower']]),
        ]],
        'strip' => ['The Strip', [
            'casino.php' => ['dice', 'The Casino', 'Every game, and what the house keeps.', 'casino'],
            'cardroom.php' => ['cards', 'The Card Rooms', 'Poker against other players, for real stakes.', 'casino'],
            'backroom.php' => ['cards', 'The Back Room', 'Blackjack, draw poker and dice.', 'club'],
            'club.php' => ['star', 'Your Club', 'A door, a floor, a band, and your name in lights.', 'club'],
            'taxi.php' => ['car', 'Cab Rank', 'Three cabs, and drivers who talk. Or drive a shift yourself.', 'garage'],
            'lottery.php' => ['ticket', 'Lottery', 'One ticket wins the pot at midnight.', 'booth'],
            'cinema.php' => ['ticket', 'The Picture House', 'The week\'s real deeds on the screen, and a vote for the best.', 'dome'],
            'landmark.php' => [$mark['icon'], $mark['name'], $mark['line'], 'dome'],
            'crystalshop.php' => ['gold', 'Gold Shop', 'Refills, name colours, badges.', 'gemhouse'],
        ]],
        'yard' => ['The Yard', [
            'gym.php' => ['dumbbell', 'Gym', 'Turn energy into strength, agility and guard.', 'gym'],
            'arms.php' => ['hammer', "Grist's", 'Papers, parts and opinions on your weapon.', 'factory'],
            'corner.php' => ['fist', 'The Corner', 'Run a stable of fighters. Fight nights.', 'gym'],
            'under.php' => ['pick', 'The Underground', 'Go down. Come back with something.', 'station'],
            'streets.php' => ['lamp', 'Hit the Streets', 'Walk about. See who you meet.', 'tenement'],
            'outfit.php' => ['users', 'Your Outfit', 'People who run errands for you.', 'hideout'],
            'house.php' => ['home', 'Your House', 'Rooms, furniture, a vault, and who is on the door.', 'house'],
            'prowl.php' => ['key', 'Housebreaking', 'Twelve doors, and a notebook.', 'house'],
            'turf.php' => ['flag', 'Territory', 'Ten blocks, and somebody has every one.', 'flagpole'],
        ]],
        'market' => ['The Market', [
            'shops.php' => ['cart', 'Shops', 'Weapons, armour and supplies.', 'shop'],
            'itemmarket.php' => ['bag', 'Item Market', 'Buy from and sell to other players.', 'warehouse'],
            'cmarket.php' => ['gold', 'Gold Market', 'Gold for cash, player to player.', 'gemhouse'],
            'stall.php' => ['crate', 'Market Stalls', 'Players selling from their own shop fronts.', 'stalls'],
            'auction.php' => ['ticket', 'Auction House', 'Bid on what other players are selling.', 'auction'],
            'pawn.php' => ['ticket', 'The Pawnbroker', 'Money on your things, and other people\'s things for sale.', 'shop'],
            'looks.php' => ['user', 'The Tailor', 'Your face, your clothes, and how people take you.', 'shop'],
            'funny.php' => ['news', 'Funny Money', 'A press in a cellar, and notes that are nearly right.', 'factory'],
            'daily.php' => ['gift', 'Daily Reward', 'Claim every day to build a streak.', 'booth'],
        ]],
        'back' => ['Back Streets', [
            'criminal.php' => ['mask', 'Crimes', 'Spend brave, earn cash and experience.', 'tenement'],
            'heist.php' => ['vault', 'Heists', 'Get a crew together for a bigger job.', 'hideout'],
            'score.php' => ['vault', 'Big Scores', 'One place, one night, days of planning.', 'office'],
            'bounties.php' => ['crosshair', 'Hitlist', 'Players with a price on their head.', 'billboard'],
            'hunter.php' => ['eye', 'The Agency', 'Find people who do not want finding.', 'office'],
            'wanted.php' => ['crosshair', 'Most Wanted', 'The ones the whole city is after.', 'billboard'],
            'loanshark.php' => ['bank', 'Loan Shark', 'Cash now, more back later.', 'hideout'],
            'gangcentral.php' => ['users', 'Gangs', 'Join one, or start your own.', 'club'],
            'siege.php' => ['flag', 'Nights', 'Call a gang out over a precinct.', 'warehouse'],
        ]],
        'old' => ['Old Town', [
            'museum.php' => ['medal', 'Museum', 'What came up from under the city.', 'dome'],
            'marriage.php' => ['heart', 'Marriage', 'A joint account and a shared house.', 'chapel'],
            'crystaltemple.php' => ['gold', 'The Assay Office', 'Trade gold for energy, IQ or cash.', 'temple'],
            'souls.php' => ['chat', 'People You Know', 'Who is about, and what they think of you.', 'club'],
            'residents.php' => ['users', 'Lodging House', 'See who is up, and who has work.', 'tenement'],
            'family.php' => ['tree', 'Your Family', 'A name, a tree, and who comes after you.', 'house'],
            'craft.php' => ['hammer', 'Workshop', 'Turn items into better ones.', 'factory'],
            'con.php' => ['mask', 'The Long Con', 'Be somebody else for a week, for one afternoon.', 'dome'],
            'works.php' => ['hammer', 'Great Works', 'What the city is building together.', 'factory'],
        ]],
        'square' => ['Courthouse Square', [
            'cityhall.php' => ['hall', 'City Hall', 'Vote for the Don, or stand yourself.', 'fortress'],
            'court.php' => ['hall', 'The Courts', 'Your case, the list, and a seat on the jury.', 'fortress'],
            'jail.php' => ['bars', 'Jail', 'Bail someone out, or bust them out.', 'prison'],
            'tenders.php' => ['hammer', 'Tenders', 'What the city wants done, for a price in an envelope.', 'office'],
            'cases.php' => ['eye', 'The Case File', 'One mystery a day. One accusation.', 'office'],
            'dirt.php' => ['eye', 'The Darkroom', 'What you have on people, and what they have on you.', 'office'],
            'spy.php' => ['eye', 'Ambler, Stationer', 'Double agents. She likes to know what people write.', 'shop'],
            'pacts.php' => ['news', 'The Treaty Table', 'Every promise between gangs, and who kept it.', 'chapel'],
            'crisis.php' => ['alert', 'Control Room', 'When the whole city is in trouble.', 'tower'],
        ]],
        'fields' => ['The Fields', [
            'track.php' => ['trophy', 'The Races', 'Five races, every four hours. Own a horse, or back one.', 'stalls'],
            'vaults.php' => ['map', 'The Drafting Room', 'Robberies drawn by players. Get in, get out, draw your own.', 'office'],
            'convoy.php' => ['car', 'The Night Roads', "Send a load through the dark, or wait for somebody else's.", 'garage'],
            'battletent.php' => ['swords', 'Battle Tent', 'Fight the challenge bots for prizes.', 'tent'],
            'nightwork.php' => ['moon', 'Night Work', 'A name that is not yours, and envelopes on the bar.', 'hideout'],
            'tip.php' => ['pick', 'The Tip', 'What other people have thrown away.', 'warehouse'],
            'loft.php' => ['home', 'Your Rooms', 'Furnish it, light the fire, ask people up.', 'house'],
            'pet.php' => ['paw', 'Your Pet', 'Feed it, train it, race it.', 'kennel'],
            'weather.php' => ['cloud', 'Weather Station', 'What tomorrow will bring, and what it changes.', 'tower'],
        ]],
    ];
    foreach ($out as $id => [$name, $places]) {
        foreach ($places as $href => $p) {
            $places[$href] = $p !== null && city_page_exists($href) ? ['icon' => $p[0], 'name' => $p[1], 'line' => $p[2], 'building' => $p[3]] : null;
        }
        $out[$id] = ['name' => $name, 'places' => $places];
    }
    return $out;
}

/** What came with the wires: a heading of its own in the menu and on the list of addresses, because the map has no lot left. */
const MCC_POWER_PLACES = ['grid.php' => ['bolt', 'The Grid'], 'control.php' => ['alert', 'Grid Control'], 'operator.php' => ['eye', 'Margin'], 'lab.php' => ['gear', 'The Machine Halls'], 'meter.php' => ['chart', 'The Meter'], 'mate.php' => ['chat', 'Your Machine'], 'showroom.php' => ['car', 'The Showroom']];

/** The rest of the game: pages that are not somewhere you walk to. [group => [[href, icon, name], ...]]. */
function city_offices(array $ir): array
{
    global $set;
    $id = (int)$ir['userid'];
    $groups = [
        'You' => [['index.php', 'home', 'Home'], ['story.php', 'book', 'Story'], ['nature.php', 'user', 'Your Nature'], ['skills.php', 'tree', 'Skills'], ['edge.php', 'chart', 'Your Edge'], ['bodyguards.php', 'shield', 'Your Bodyguards'], ['breakin.php', 'moon', 'After Dark'], ['insider.php', 'eye', 'The Insider'], ['criminal.php?see=name', 'mask', 'The Old Hands'], ['breakout.php', 'key', 'Over the Wall'], ['job.php?see=record', 'briefcase', 'Your Working Life'], ['estate.php', 'home', 'Estate Agent'], ['inventory.php', 'bag', 'Inventory'], ['events.php', 'bell', 'Events'], ['mailbox.php', 'mail', 'Mailbox'], ['phone.php', 'phone', 'Phone'], ['heat.php', 'eye', 'Heat'], ['dossier.php', 'eye', 'The Dossier'], ['firms.php', 'briefcase', 'Companies'], ['ladders.php', 'trophy', 'Ladders'], ['invite.php', 'ticket', 'Bring a Friend'], ['year.php', 'star', 'The Year'], ['blackout.php', 'moon', 'The Big Blackout'],
            (int)$ir['gang'] > 0 ? ['yourgang.php', 'users', 'Your Gang'] : null, (int)$ir['gang'] > 0 ? ['yourgang.php?action=table', 'key', 'Your Gang\'s House'] : null, ["viewuser.php?u={$id}", 'user', 'My Profile'], ['ledger.php', 'list', 'Statement'], ['books.php', 'chart', 'The Books'], ['secrets.php', 'book', 'Your Notebook'], (int)$ir['location'] === 5 ? ['crypto.php', 'chart', 'Crypto Exchange'] : null],
        'Power and machines' => array_map(fn (string $href, array $p): array => [$href, ...$p], array_keys(MCC_POWER_PLACES), MCC_POWER_PLACES),
        'Rewards' => [['mastery.php', 'medal', 'The Masters'], ['missions.php', 'target', 'Missions'], ['season.php', 'star', 'Season Pass'], ['contests.php', 'trophy', 'Contests'], ['achievements.php', 'medal', 'Achievements'], ['plates.php', 'user', 'Nameplates'], ['merits.php', 'star', 'Merits'], ['fame.php', 'trophy', 'Fame'], ['store.php', 'cart', 'Back the game']],
        'At the casino' => [['slotsmachine.php', 'dice', 'Slots'], ['roulette.php', 'dice', 'Roulette'], ['lucky.php', 'gift', 'Lucky Boxes']],
        'People and records' => [['userlist.php', 'list', 'User List'], ['usersonline.php', 'users', 'Users Online'], ['known.php', 'megaphone', 'A Name in Town'], ['block.php', 'home', 'Your Block'], ['economy.php', 'chart', 'The Cost of Living'], cast_on() ? ['thetwelve.php', 'users', 'The Twelve'] : null, ['search.php', 'search', 'Search'], ['targets.php', 'crosshair', 'Targets'], ['gangwars.php', 'swords', 'Gang Wars'], ['disaster.php', 'storm', 'Acts of God'], ['fedjail.php', 'bars', 'Federal Jail'], ['notebook.php', 'book', 'Little Black Book'], ['films.php', 'eye', 'Projection Room'], ['world.php', 'map', 'The World'], ['power.php', 'flag', 'The Pecking Order'], ['nations.php', 'map', 'Foreign Affairs'], ['kingmaker.php', 'user', 'The Kingmakers'], ['faith.php', 'lamp', 'Faiths and Chapels'], ['follow.php', 'mask', 'Follow the Money'], ['underworld.php', 'map', 'The Underworld'], ['record.php', 'trophy', 'Leaderboards'], ['halloffame.php', 'trophy', 'Hall of Fame'], ['history.php', 'book', "The City's Book"], ['founders.php', 'star', "The Founders' Wall"],
            ['stafflist.php', 'shield', ($set['game_name'] ?? 'Game') . ' Staff'], ['stats.php', 'poll', 'Game Stats']],
        'Talk' => [['chat.php', 'chat', 'Chat'], ['wire.php', 'news', 'The Wire'], ['stories.php', 'eye', 'Up and Down'], ['feed.php', 'phone', 'Earwig'], ['forums.php', 'chat', 'Forums'], ['announcements.php', 'megaphone', 'Announcements'], ['newspaper.php', 'news', 'Newspaper'], ['newspaper.php?see=ads', 'news', 'Small Ads'], ['press.php', 'book', 'The City Writes'], ['welcome.php', 'users', 'Newcomers and mentors'], ['polling.php', 'poll', 'Polling Booth'],
            ['friendslist.php', 'heart', 'Friends'], ['blacklist.php', 'ban', 'Black List']],
        'Account and help' => [['preferences.php', 'gear', 'Preferences'], ['apidocs.php', 'key', 'Build something'], ['tickets.php', 'help', 'Support'], ['preport.php', 'alert', 'Player Report'], ['helptutorial.php', 'help', 'Help Tutorial'], ['gamerules.php', 'book', 'Game Rules'], ['apply.php', 'shield', 'Join the staff'], ['decisions.php', 'list', 'Decisions about you'],
            once('is_staff', fn () => is_staff()) ? ['staff.php', 'shield', 'Staff Panel'] : null],
    ];
    return array_map(fn ($links) => array_values(array_filter($links, fn ($l) => $l !== null && city_page_exists($l[0]) && city_shut_page(strtok($l[0], '?')) === '')), $groups);
}

function city_page_exists(string $href): bool
{
    return is_file(dirname(__DIR__) . '/' . strtok($href, '?'));
}

/** Everywhere there is to go, for the "Go to" box: [[href, name, where], ...]. */
function city_links(array $ir): array
{
    $out = [];
    foreach (city_places($ir) as $d) {
        foreach (array_filter($d['places']) as $href => $p) {
            $out[] = [$href, $p['name'], $d['name'] . (place_open(place_key($href), $ir) ? '' : ', from level ' . place_level(place_key($href)))];
        }
    }
    foreach (city_offices($ir) as $group => $links) {
        foreach ($links as $l) {
            $out[] = [$l[0], $l[2], $group];
        }
    }
    return $out;
}

/** The same list for js/shell/palette.js, inside the page. The markup characters are escaped, so nothing in it can end the script tag. */
function city_links_json(array $ir): string
{
    $utf8 = array_map(fn ($l) => array_map(fn ($s) => mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1'), $l), city_links($ir));
    return "<script type='application/json' id='mcc-places'>" . json_encode($utf8, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>';
}

/** Who is in a city, who holds it, in two queries: ['here', 'about' (seen in the last few minutes), 'folk' (residents, who are in neither), 'gang' => null or ['id', 'name', 'points']]. */
function city_state(int $city): array
{
    global $db;
    $n = $db->row('SELECT COUNT(*) AS `here`, COALESCE(SUM(`laston` > ?), 0) AS `about`, (SELECT COUNT(*) FROM `users` AS `x` WHERE `x`.`user_level` = 0 AND `x`.`location` = ?)
        - (SELECT COUNT(*) FROM `challengebots` AS `b` INNER JOIN `users` AS `y` ON `y`.`userid` = `b`.`cb_npcid` WHERE `y`.`user_level` = 0 AND `y`.`location` = ?) AS `folk` FROM `users` WHERE `location` = ? AND `user_level` <> 0' . cast_not_sql('`userid`'), [time() - MCC_ONLINE_SECONDS, $city, $city, $city]);          // `folk` is counted in the key `v8_town`: everybody the computer runs, less the tent's fighters
    // the holder is the top gang with enough influence; a tie goes to the older gang (see turf_standings)
    $g = $db->row('SELECT `t`.`gang`, `t`.`points`, `g`.`gangNAME` FROM `v3_turf` AS `t` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `t`.`gang` WHERE `t`.`city` = ? AND `t`.`week` = ? AND `t`.`points` >= ?
                   ORDER BY `t`.`points` DESC, `t`.`gang` LIMIT 1', [$city, turf_week(), MCC_TURF_MIN_POINTS]);
    return ['here' => (int)$n['here'], 'about' => (int)$n['about'], 'folk' => (int)$n['folk'], 'gang' => $g === null ? null : ['id' => (int)$g['gang'], 'name' => (string)$g['gangNAME'], 'points' => (int)$g['points']]];
}

/** Where things are in a city: which side the water is on, and the corner of each district. */
function city_layout(int $city): array
{
    $river = $city % 2 === 0;
    $flip_x = intdiv($city, 2) % 2 === 1;
    $flip_y = $city % 3 === 2;
    [$w, $h] = MCC_MAP_CELL;
    $cols = $river ? [8, 386, 676] : [96, 386, 676];
    $rows = [14, 318, 622];
    $at = ['docks' => [0, 0], 'downtown' => [1, 0], 'strip' => [2, 0], 'yard' => [0, 1], 'market' => [1, 1], 'back' => [2, 1], 'old' => [0, 2], 'square' => [1, 2], 'fields' => [2, 2]];
    $out = [];
    foreach ($at as $id => [$c, $r]) {
        $out[$id] = [$flip_x ? MCC_MAP_W - $cols[$c] - $w : $cols[$c], $rows[$flip_y ? 2 - $r : $r]];
    }
    return ['river' => $river, 'flip' => $flip_x, 'at' => $out];
}

/** Which of a district's nine lots each of its places stands on: [href => lot], in reading order. */
function city_lots(int $city, string $district, array $hrefs): array
{
    $r = art_random($city * 613 + crc32($district) % 9973);
    $lots = range(0, 8);
    for ($i = 8; $i > 0; $i--) {
        $j = $r(0, $i);
        [$lots[$i], $lots[$j]] = [$lots[$j], $lots[$i]];
    }
    $out = [];
    foreach (array_slice(array_values($hrefs), 0, count($lots)) as $i => $href) {      // a full district leaves the rest off the map: tests/engine.php says when
        $out[$href] = $lots[$i];
    }
    asort($out);
    return $out;
}

/** The top left corner of a lot, in the drawing. */
function city_lot_at(array $corner, int $lot): array
{
    return [$corner[0] + ($lot % 3) * MCC_MAP_SLOT[0], $corner[1] + 27 + intdiv($lot, 3) * MCC_MAP_SLOT[1]];
}

/** The ground: water, streets, lots, parks and the ordinary buildings. $taken: [district => [lot, ...]] where a place stands. */
function city_ground(int $city, array $taken, string $phase, bool $snow = false): string
{
    [$street, $lot, $roof, $side, $water, $shore, $park, $tree, $line] = MCC_MAP_INK[$phase] ?? MCC_MAP_INK['night'];
    if ($snow) {                                                             // it lies on the roofs and the grass, and is trodden off the streets
        [$lot, $roof, $park, $tree] = [art_mix($lot, '#E8EEF4', 16), art_mix($roof, '#E8EEF4', 62), art_mix($park, '#E8EEF4', 46), art_mix($tree, '#E8EEF4', 60)];
    }
    $lamp = (MCC_ART_SKY[$phase] ?? MCC_ART_SKY['night'])[5];
    $lit = $phase === 'day' ? 10 : 45;
    $L = city_layout($city);
    $r = art_random($city * 211 + 29);
    [$W, $H] = [MCC_MAP_W, MCC_MAP_H];
    $x = fn (int $v): int => $L['flip'] ? $W - $v : $v;
    $o = "<svg class='ground' viewBox='0 0 {$W} {$H}' aria-hidden='true' focusable='false'><rect width='{$W}' height='{$H}' fill='{$street}'/>";

    // the water: a coast along one side with piers, or a river with bridges
    $edge = [];
    for ($y = 0; $y < $H + 62; $y += 62) {
        $edge[] = [$r(-9, 9), $y];
    }
    $curve = function (int $base, int $sign) use ($edge, $x): string {
        $d = '';
        foreach ($edge as $i => [$dx, $y]) {
            $px = $x($base + $dx * $sign);
            $d .= $i === 0 ? "{$px} {$y}" : 'S' . $x($base + $dx * $sign) . ' ' . ($y - 25) . " {$px} {$y}";
        }
        return $d;
    };
    if ($L['river']) {
        $back = '';
        foreach (array_reverse($edge) as [$dx, $y]) {
            $back .= 'L' . $x(368 + $dx) . " {$y}";
        }
        $o .= "<path d='M" . $curve(302, 1) . "{$back}z' fill='{$water}' stroke='{$shore}' stroke-width='6' stroke-linejoin='round'/>";
        foreach ([160 + $r(-30, 30), 309, 464 + $r(-30, 30), 613, 770 + $r(-30, 30)] as $k => $y) {
            $t = $k % 2 === 1 ? 14 : 8;
            $o .= "<path d='M" . $x(284) . ' ' . $y . 'H' . $x(388) . "' stroke='{$shore}' stroke-width='" . ($t + 6) . "'/><path d='M" . $x(282) . ' ' . $y . 'H' . $x(390) . "' stroke='{$street}' stroke-width='{$t}'/>";
        }
        $wet = [316, 352];
    } else {
        $o .= '<path d="M' . $curve(80, 1) . 'L' . $x(-10) . " {$H}L" . $x(-10) . " 0z\" fill=\"{$water}\" stroke=\"{$shore}\" stroke-width=\"6\"/>";
        for ($y = $r(40, 70); $y < $H - 40; $y += $r(74, 120)) {
            $len = $r(24, 50);
            $o .= "<path d='M" . $x(84) . " {$y}H" . $x(84 - $len) . "' stroke='{$shore}' stroke-width='7'/>";
            if ($r(0, 2) > 0) {                                              // a boat tied up at the pier
                $bx = $x(84 - $len + ($L['flip'] ? 0 : 6));
                $o .= "<path d='M{$bx} " . ($y + 9) . "h22l5 4l-5 4h-22z' fill='{$roof}'/><path d='M" . ($bx + 6) . ' ' . ($y + 11) . "h7v4h-7z' fill='{$lamp}'/>";
            }
        }
        $wet = [10, 60];
    }
    $waves = '';
    for ($i = 0; $i < 39; $i++) {
        $waves .= 'M' . $x($r($wet[0], $wet[1])) . ' ' . $r(8, $H - 8) . 'q4 -3 8 0t8 0';
    }
    $o .= "<path d='{$waves}' fill='none' stroke='#fff' stroke-opacity='.16' stroke-width='1.6' stroke-linecap='round'/>";

    // the avenues, with their dashes
    $o .= "<path d='M" . $x($L['river'] ? 0 : 92) . ' 310H' . $x($W) . 'M' . $x($L['river'] ? 0 : 92) . ' 614H' . $x($W) . ($L['river'] ? '' : 'M' . $x(379) . " 0V{$H}") . 'M' . $x(669) . " 0V{$H}' stroke='{$line}' stroke-width='1.500' stroke-dasharray='9 9' fill='none'/>";
    // the monorail: in along the middle avenue, round the corner, and out of town
    [$dir, $bend] = [$L['flip'] ? -1 : 1, $r(0, 1) === 1 ? 1 : -1];
    $rail = 'M' . $x(-4) . ' 310H' . $x(637) . 'Q' . $x(669) . ' 310 ' . $x(669) . ' ' . (310 + 32 * $bend) . 'V' . ($bend > 0 ? $H + 4 : -4);
    $tx = $x($r(420, 560));
    $o .= "<path d='{$rail}' fill='none' stroke='#000' stroke-opacity='.35' stroke-width='7' transform='translate(2 4)'/><path d='{$rail}' fill='none' stroke='{$shore}' stroke-width='7'/><path d='{$rail}' fill='none' stroke='{$lot}' stroke-width='2.500'/>"
        . "<path d='M{$tx} 310h" . 58 * $dir . "' stroke='{$lamp}' stroke-width='11' stroke-linecap='round'/><path d='M" . ($tx + 2 * $dir) . ' 310h' . 54 * $dir . "' stroke='{$side}' stroke-width='5' stroke-dasharray='11 3'/>";

    // lots: a place stands on some; the rest are a park or ordinary buildings
    $pads = $parks = $trees = $sides = $roofs = $lights = '';
    foreach ($L['at'] as $id => $corner) {
        $used = $taken[$id] ?? [];
        $free = array_values(array_diff(range(0, 8), $used));
        $green = $free ? $free[$r(0, count($free) - 1)] : -1;
        for ($n = 0; $n < 9; $n++) {
            [$lx, $ly] = city_lot_at($corner, $n);
            [$w, $h] = [MCC_MAP_SLOT[0] - 7, MCC_MAP_SLOT[1] - 7];
            $cut = $r(0, 5);
            if ($n === $green) {
                $parks .= "M{$lx} {$ly}h{$w}v{$h}h-{$w}z";
                for ($i = 0; $i < 13; $i++) {
                    $c = $r(4, 8);
                    $trees .= 'M' . ($lx + $r(9, $w - 9) - $c) . ' ' . ($ly + $r(9, $h - 9)) . "a{$c} {$c} 0 1 0 " . ($c * 2) . " 0a{$c} {$c} 0 1 0 -" . ($c * 2) . ' 0';
                }
                continue;
            }
            $pads .= "M{$lx} {$ly}h{$w}v" . ($h - $cut) . "h-{$w}z";
            if (in_array($n, $used, true)) {
                continue;
            }
            for ($by = $ly + 5; $by < $ly + $h - 26; $by += 25) {            // two or three rows of roofs with their street side below
                for ($bx = $lx + 5; $bx < $lx + $w - 16; $bx += $bw + 4) {
                    $bw = min($r(15, 34), $lx + $w - 5 - $bx);
                    $deep = $r(8, 13);
                    $roofs .= "M{$bx} {$by}h{$bw}v{$deep}h-{$bw}z";
                    $sides .= "M{$bx} " . ($by + $deep) . "h{$bw}v" . (21 - $deep) . "h-{$bw}z";
                    for ($k = $bx + 3; $k < $bx + $bw - 4; $k += 6) {
                        if ($r(1, 100) <= $lit) {
                            $lights .= "M{$k} " . ($by + $deep + 3) . 'h3v3h-3z';
                        }
                    }
                }
            }
        }
    }
    return $o . "<path d='{$pads}' fill='{$lot}'/><path d='{$parks}' fill='{$park}'/><path d='{$trees}' fill='{$tree}'/><path d='{$sides}' fill='{$side}'/><path d='{$roofs}' fill='{$roof}'/><path d='{$lights}' fill='{$lamp}' opacity='.75'/></svg>";
}

function city_building(string $kind): string
{
    [$wall, $dark, $lit, $gold] = MCC_MAP_BUILDINGS[$kind] ?? MCC_MAP_BUILDINGS['tower'];
    return "<svg viewBox='0 0 64 48' width='64' height='48' aria-hidden='true' focusable='false'><path class='b-wall' d='{$wall}'/><path class='b-dark' d='{$dark}'/><path class='b-lit' d='{$lit}'/>" . ($gold !== '' ? "<path class='b-gold' d='{$gold}'/>" : '') . '</svg>';
}

/**
 * The whole map. Each place is an ordinary link, laid over the drawing.
 * $marks: [page => ['text' => 'claim', 'hot' => true]], a word or two shown over the place.
 */
function city_map(array $ir, array $marks = [], ?string $phase = null): string
{
    $city = (int)$ir['location'];
    $phase ??= art_phase();
    $layout = city_layout($city);
    $taken = [];
    $html = '';
    $pc = fn (float $n, int $of): string => rtrim(rtrim(number_format($n / $of * 100, 3, '.', ''), '0'), '.') . '%';
    foreach (city_places($ir) as $id => $d) {
        $corner = $layout['at'][$id];
        $links = '';
        foreach (city_lots($city, $id, array_keys($d['places'])) as $href => $lot) {
            $p = $d['places'][$href];
            if ($p === null) {
                continue;
            }
            $taken[$id][] = $lot;
            [$x, $y] = city_lot_at($corner, $lot);
            $mark = $marks[strtok($href, '?')] ?? null;
            $links .= "<li style='left:" . $pc($x + (MCC_MAP_SLOT[0] - 7) / 2, MCC_MAP_W) . ';top:' . $pc($y, MCC_MAP_H) . "'><a class='place" . ($mark !== null && $mark['hot'] ? ' waiting' : '') . "' href='" . e($href) . "' data-line='" . e($p['line']) . "'>"
                . city_building($p['building']) . '<span>' . e($p['name']) . '</span>' . ($mark !== null ? ' <em>' . e($mark['text']) . '</em>' : '') . '</a></li>';
        }
        $html .= "<section id='d-{$id}' aria-labelledby='n-{$id}'><h4 id='n-{$id}' style='left:" . $pc($corner[0], MCC_MAP_W) . ';top:' . $pc($corner[1], MCC_MAP_H) . "'>" . e($d['name']) . "</h4><ul>{$links}</ul></section>";
    }
    $w = weather_at($city);
    return "<div class='city at-{$phase} wx-{$w['key']} as-{$w['as']}' style='--lit:" . MCC_ART_SKY[$phase][5] . "'>" . city_ground($city, $taken, $phase, $w['as'] === 'snow') . "<i class='wx-air' aria-hidden='true'></i>" . weather_falling($w) . $html . '</div>';
}
