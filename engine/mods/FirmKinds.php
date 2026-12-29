<?php
declare(strict_types=1);

/**
 * Companies: the kinds, and every number that belongs to one of them. The rules are in FirmDay.php (what a day does to
 * a company, with no database), Business.php (the database, money and people), FirmRig.php (the rig at sea),
 * FirmEvents.php (what comes up), FirmTrade.php (companies dealing with each other), FirmArt.php and FirmView.php
 * (what is seen).
 *
 * `gross` is what a company of size 1 takes on an ordinary day under an ordinary owner; almost every cost is a share
 * of it, so one number moves a whole kind. tools/dev/firms.php plays a year of each kind under three owners.
 *
 * Income to measure against (tools/dev/economy.php, and missions and the daily reward): about $26,000 a day at level 5,
 * $52,000 at 10, $117,000 at 20, $280,000 at 45, for somebody who empties their bars eight times a day. City jobs pay
 * $900 to $2,400 a day to a newcomer and $36,000 at the very top.
 */
const MCC_FIRM_GOODS = [                   // what is bought, made and dealt in. 'base' is an ordinary price, 'move' how far a day can shift it, in tenths of a percent
    'papers' => ['name' => 'Newspapers', 'unit' => 'bundle', 'units' => 'bundles', 'base' => 60, 'move' => 15, 'maker' => 'press'],
    'meat' => ['name' => 'Sausages and buns', 'unit' => 'crate', 'units' => 'crates', 'base' => 50, 'move' => 20],
    'metal' => ['name' => 'Metal', 'unit' => 'ton', 'units' => 'tons', 'base' => 400, 'move' => 28, 'maker' => 'mine'],
    'soap' => ['name' => 'Soap and starch', 'unit' => 'drum', 'units' => 'drums', 'base' => 45, 'move' => 15],
    'paper' => ['name' => 'Paper and ink', 'unit' => 'roll', 'units' => 'rolls', 'base' => 90, 'move' => 18],
    'grain' => ['name' => 'Grain and hops', 'unit' => 'sack', 'units' => 'sacks', 'base' => 35, 'move' => 25],
    'beer' => ['name' => 'Beer', 'unit' => 'barrel', 'units' => 'barrels', 'base' => 120, 'move' => 15, 'maker' => 'brewery'],
    'film' => ['name' => 'Film stock', 'unit' => 'can', 'units' => 'cans', 'base' => 250, 'move' => 15],
    'oil' => ['name' => 'Oil', 'unit' => 'barrel', 'units' => 'barrels', 'base' => 80, 'move' => 38, 'maker' => 'rig'],
];
/** Things with a level rather than a price, about 100, that wander from day to day: what the public wants to see, and what a cargo or a seat fetches. */
const MCC_FIRM_TIDES = ['crime' => 'Crime pictures', 'romance' => 'Romances', 'comedy' => 'Comedies', 'war' => 'War pictures', 'coast' => 'Coast freight', 'channel' => 'Channel freight', 'ocean' => 'Ocean freight',
    'hop' => 'Short hops', 'capital' => 'The capital run', 'overseas' => 'Overseas'];

/**
 * Each kind: class 1 is a company, 2 a giant. `uses` a good for that share of its takings; `makes` one it can sell by contract.
 * `float`: percent of the price that is in the till on the first morning.
 * `posts`: key => [name, the stat that suits it, how much of it is plenty, how many at size 1, a hired hand's wage, a word in a course that helps].
 * `works`: two improvements in three steps each: [name, what it does, effect]. `perk`: what serving there teaches you: [bonus, percent once you know the trade].
 * `shop`: it has a price on the door, so price and advertising matter. `wash`: money can be cleaned through it.
 */
const MCC_FIRMS = [
    'stand' => ['name' => 'Newsstand', 'class' => 1, 'level' => 3, 'price' => 25000, 'float' => 10, 'gross' => 6900, 'uses' => ['papers', 0.40], 'makes' => null, 'fees' => 0.10, 'wear' => 7, 'shop' => true, 'wash' => false,
        'line' => 'A box on a corner. Order the right pile for tomorrow and nothing goes in the river.',
        'posts' => ['seller' => ['Paper seller', 'IQ', 25, 1, 600, 'Shorthand']],
        'works' => ['a' => ['Tobacco and sweets', 'People stop who never read', 'draw'], 'b' => ['Tarpaulin and lock', 'Less goes missing overnight', 'safe']],
        'perk' => ['exp_gain', 3], 'size' => 'Another shutter', 'mishaps' => ['The stand was turned over in the night', 'Rain got into the whole pile']],
    'cart' => ['name' => 'Hot Dog Cart', 'class' => 1, 'level' => 5, 'price' => 45000, 'float' => 8, 'gross' => 5500, 'uses' => ['meat', 0.32], 'makes' => null, 'fees' => 0.08, 'wear' => 9, 'shop' => true, 'wash' => false,
        'line' => 'It has wheels. Being on the right corner on the right day is the whole trade.',
        'posts' => ['cook' => ['Fry cook', 'labour', 60, 1, 700, 'Balance']],
        'works' => ['a' => ['Awning', 'Rain costs you less', 'dry'], 'b' => ['Better grill', 'Less is burnt', 'waste']],
        'perk' => ['hospital_time', 6], 'size' => 'Another cart', 'mishaps' => ['The gas bottle went up', 'A tram and the cart met']],
    'garage' => ['name' => 'Garage', 'class' => 1, 'level' => 8, 'price' => 140000, 'float' => 8, 'gross' => 20500, 'uses' => ['metal', 0.27], 'makes' => null, 'fees' => 0.11, 'wear' => 10, 'shop' => true, 'wash' => false,
        'line' => 'Cars come back if you treat them well, and pay better if you do not. The night work asks no names.',
        'posts' => ['mechanic' => ['Mechanic', 'labour', 300, 2, 1500, 'Engine'], 'desk' => ['Front desk', 'IQ', 40, 1, 1100, 'Bookkeeping']],
        'works' => ['a' => ['Pit and hoist', 'Less scrap', 'waste'], 'b' => ['Back gate', 'The law notices less', 'quiet']],
        'perk' => ['heist_pay', 6], 'size' => 'Another bay', 'mishaps' => ['A jack slipped', 'The paint store caught fire']],
    'laundry' => ['name' => 'Laundry', 'class' => 1, 'level' => 10, 'price' => 220000, 'float' => 8, 'gross' => 27500, 'uses' => ['soap', 0.18], 'makes' => null, 'fees' => 0.13, 'wear' => 16, 'shop' => true, 'wash' => true,
        'line' => 'Sheets, shirts, and other people&#39;s money. The machines wear out; so does the taxman&#39;s patience.',
        'posts' => ['presser' => ['Presser', 'labour', 200, 2, 1700, 'Lifting'], 'books' => ['Bookkeeper', 'IQ', 60, 1, 2300, 'Bookkeeping']],
        'works' => ['a' => ['Cast-iron drums', 'The machines last longer', 'keep'], 'b' => ['Second set of books', 'The taxman finds less', 'quiet']],
        'perk' => ['jail_time', 8], 'size' => 'Another row of machines', 'mishaps' => ['A boiler burst', 'The mangle took a sleeve, and the man in it']],
    'press' => ['name' => 'Printing Press', 'class' => 1, 'level' => 13, 'price' => 380000, 'float' => 10, 'gross' => 46000, 'uses' => ['paper', 0.26], 'makes' => 'papers', 'fees' => 0.11, 'wear' => 11, 'shop' => false, 'wash' => false,
        'line' => 'Every machine has a job on it: papers for the stands, posters, a book, or something nobody signs for.',
        'posts' => ['setter' => ['Typesetter', 'IQ', 80, 2, 2600, 'Shorthand'], 'pressman' => ['Pressman', 'labour', 500, 2, 2400, 'Lifting']],
        'works' => ['a' => ['Paper store', 'Room for more stock', 'store'], 'b' => ['Good rollers', 'Less spoiled paper', 'waste']],
        'perk' => ['exp_gain', 5], 'size' => 'Another press', 'mishaps' => ['A roller seized and tore itself out', 'Ink, everywhere']],
    'brewery' => ['name' => 'Brewery', 'class' => 1, 'level' => 16, 'price' => 600000, 'float' => 22, 'gross' => 69000, 'uses' => ['grain', 0.22], 'makes' => 'beer', 'fees' => 0.10, 'wear' => 9, 'shop' => false, 'wash' => false,
        'line' => 'Ale is quick, stout is better, reserve is best and can still go sour on the last night.',
        'posts' => ['brewer' => ['Brewer', 'IQ', 100, 1, 5200, 'Chemistry'], 'cellar' => ['Cellarman', 'labour', 900, 2, 3000, 'Lifting'], 'dray' => ['Drayman', 'strength', 600, 1, 3000, 'Boxing']],
        'works' => ['a' => ['Cold cellar', 'Batches sour less often', 'safe'], 'b' => ['Barrel yard', 'Room to wait for a price', 'store']],
        'perk' => ['fight_guard', 4], 'size' => 'Another vat', 'mishaps' => ['A vat split its hoops', 'Something had died in the grain']],
    'club' => ['name' => 'Dance Hall', 'class' => 1, 'level' => 20, 'price' => 1000000, 'float' => 10, 'gross' => 112000, 'uses' => ['beer', 0.20], 'makes' => null, 'fees' => 0.11, 'wear' => 12, 'shop' => true, 'wash' => true,
        'line' => 'A room is only as good as who is singing in it, and what night it is.',
        'posts' => ['door' => ['Doorman', 'strength', 1800, 2, 4400, 'Boxing'], 'bar' => ['Barkeep', 'agility', 900, 2, 4000, 'Balance'], 'booker' => ['Booker', 'IQ', 120, 1, 6500, 'Contract']],
        'works' => ['a' => ['Velvet and brass', 'Better people, more of them', 'draw'], 'b' => ['A back way out', 'The law finds an empty room', 'quiet']],
        'perk' => ['mug_pay', 8], 'size' => 'Another room', 'mishaps' => ['A fight took out the bar', 'The ceiling came down during the encore']],
    'trucks' => ['name' => 'Trucking Firm', 'class' => 1, 'level' => 23, 'price' => 1500000, 'float' => 9, 'gross' => 180000, 'uses' => ['oil', 0.21], 'makes' => null, 'fees' => 0.10, 'wear' => 8, 'shop' => false, 'wash' => false,
        'line' => 'Town runs are safe. The night road pays, and has people waiting on it.',
        'posts' => ['driver' => ['Driver', 'agility', 2200, 3, 5600, 'Lifting'], 'fitter' => ['Fitter', 'labour', 1500, 1, 6600, 'Engine'], 'dispatch' => ['Dispatcher', 'IQ', 120, 1, 7000, 'Shorthand']],
        'works' => ['a' => ['A man riding shotgun', 'Fewer trucks stopped on the road', 'safe'], 'b' => ['Own workshop', 'Trucks wear more slowly', 'keep']],
        'perk' => ['crime_pay', 6], 'size' => 'Another truck', 'mishaps' => ['A trailer jack-knifed', 'The yard flooded']],
    'studio' => ['name' => 'Film Studio', 'class' => 1, 'level' => 27, 'price' => 2500000, 'float' => 12, 'gross' => 225000, 'uses' => ['film', 0.08], 'makes' => null, 'fees' => 0.09, 'wear' => 8, 'shop' => false, 'wash' => false,
        'line' => 'You choose a picture today for what the public will want in two weeks.',
        'posts' => ['director' => ['Director', 'IQ', 220, 1, 16000, 'Politics'], 'camera' => ['Camera', 'agility', 1500, 2, 8200, 'Shorthand'], 'sets' => ['Set builder', 'labour', 1800, 2, 6800, 'Rigging']],
        'works' => ['a' => ['Press agent', 'Openings are better attended', 'draw'], 'b' => ['Cutting room', 'Fewer disasters reach the screen', 'safe']],
        'perk' => ['exp_gain', 7], 'size' => 'Another sound stage', 'mishaps' => ['A set burned, not the one that was meant to', 'The negative was left in the sun']],
    'ships' => ['name' => 'Shipping Line', 'class' => 1, 'level' => 31, 'price' => 4000000, 'float' => 16, 'gross' => 365000, 'uses' => ['oil', 0.19], 'makes' => null, 'fees' => 0.10, 'wear' => 7, 'shop' => false, 'wash' => false,
        'line' => 'Send a ship on the right lane, wait a week, and hope the manifest matches the hold.',
        'posts' => ['captain' => ['Captain', 'IQ', 200, 1, 19000, 'Rigging'], 'deck' => ['Deckhand', 'strength', 3000, 4, 8000, 'Rigging'], 'engine' => ['Engineer', 'labour', 2500, 1, 13000, 'Engine']],
        'works' => ['a' => ['Weather office', 'Storms cost less', 'safe'], 'b' => ['False bulkhead', 'Customs finds less', 'quiet']],
        'perk' => ['crime_pay', 8], 'size' => 'Another ship', 'mishaps' => ['A crane dropped its load through a hatch', 'Fire in the warehouse']],
    'mine' => ['name' => 'Mining Company', 'class' => 2, 'level' => 36, 'price' => 8000000, 'float' => 9, 'gross' => 440000, 'uses' => null, 'makes' => 'metal', 'fees' => 0.12, 'wear' => 10, 'shop' => false, 'wash' => false,
        'line' => 'The deeper you go the richer it gets, and the more it wants to come down on you.',
        'posts' => ['miner' => ['Miner', 'strength', 4000, 5, 10500, 'Lifting'], 'assayer' => ['Assayer', 'IQ', 250, 1, 19000, 'Chemistry'], 'timber' => ['Timberman', 'labour', 3000, 2, 11500, 'Rigging']],
        'works' => ['a' => ['Pumps and fans', 'Cave-ins are rarer', 'safe'], 'b' => ['Ore yard', 'Room to wait for a price', 'store']],
        'perk' => ['gym_gain', 6], 'size' => 'Another shaft', 'mishaps' => ['The winding cable parted', 'Water in the lower gallery']],
    'airline' => ['name' => 'Airline', 'class' => 2, 'level' => 40, 'price' => 11000000, 'float' => 9, 'gross' => 590000, 'uses' => ['oil', 0.23], 'makes' => null, 'fees' => 0.10, 'wear' => 8, 'shop' => true, 'wash' => false,
        'line' => 'Every plane needs a route, every route needs a licence, and an empty seat earns nothing twice.',
        'posts' => ['pilot' => ['Pilot', 'agility', 3500, 2, 23000, 'Engine'], 'ground' => ['Ground crew', 'labour', 3000, 3, 11500, 'Engine'], 'cabin' => ['Cabin crew', 'IQ', 120, 2, 10500, 'Anatomy']],
        'works' => ['a' => ['Good hangar', 'Planes need less attention', 'keep'], 'b' => ['Champagne service', 'Fuller planes', 'draw']],
        'perk' => ['job_pay', 12], 'size' => 'Another plane', 'mishaps' => ['A tyre went on landing', 'Birds, and then no engine']],
    'casino' => ['name' => 'Casino', 'class' => 2, 'level' => 45, 'price' => 14000000, 'float' => 12, 'gross' => 455000, 'uses' => ['beer', 0.07], 'makes' => null, 'fees' => 0.14, 'wear' => 9, 'shop' => false, 'wash' => true,
        'line' => 'The house always wins, given long enough and enough in the till to last until then.',
        'posts' => ['dealer' => ['Dealer', 'agility', 3000, 4, 11500, 'Balance'], 'pit' => ['Pit boss', 'IQ', 250, 1, 23000, 'Balance'], 'floor' => ['Floorman', 'guard', 3500, 2, 14500, 'Judo']],
        'works' => ['a' => ['Chandeliers', 'Richer company', 'draw'], 'b' => ['Eye in the ceiling', 'Fewer cheats, fewer bad nights', 'safe']],
        'perk' => ['crime_success', 2], 'size' => 'Another wing', 'mishaps' => ['Somebody was beating the wheel for a month', 'A small fire and a large evacuation']],
    'rig' => ['name' => 'Offshore Oil Rig', 'class' => 2, 'level' => 45, 'price' => 18000000, 'float' => 28, 'gross' => 620000, 'uses' => null, 'makes' => 'oil', 'fees' => 0.11, 'wear' => 13, 'shop' => false, 'wash' => false,
        'line' => 'Buy a guess about the sea bed, bet a fortune on it, and drill.',
        'posts' => ['driller' => ['Driller', 'strength', 5000, 2, 21000, 'Rigging'], 'tool' => ['Toolhand', 'labour', 4000, 4, 12500, 'Lifting'], 'geologist' => ['Geologist', 'IQ', 280, 1, 27000, 'Chemistry'], 'engineer' => ['Engineer', 'labour', 5000, 1, 21000, 'Engine']],
        'works' => ['a' => ['Blowout stack', 'A kick is less often a disaster', 'safe'], 'b' => ['Storage tanks', 'Room to wait for a price', 'store']],
        'perk' => ['gym_gain', 8], 'size' => 'Another well slot', 'mishaps' => ['A compressor failed', 'The crane went over the side']],
];
const MCC_FIRM_SIZE_MAX = 6;
const MCC_FIRM_SIZE_COST = [2 => 40, 3 => 55, 4 => 75, 5 => 100, 6 => 130];     // percent of the opening price, for each size
const MCC_FIRM_SIZE_GAIN = 0.28;           // more trade for each size over 1
const MCC_FIRM_WORK_COST = [1 => 8, 2 => 15, 3 => 26];                         // percent of the opening price, for each step of an improvement
const MCC_FIRM_CLOSE_PERCENT = 50;         // of what was put into building it, when a company is closed down
const MCC_FIRM_STOCK_BACK = 60;            // percent of the day's price for goods left in the store

/** What a place can be told to do every day until told otherwise: [name, what it means, trade, goods used, hands' pay, wear, standing a day, attention a day]. */
const MCC_FIRM_PLANS = [
    'stand' => ['usual' => ['The usual pile', 'Enough for an ordinary day'], 'thin' => ['A thin pile', 'Little is wasted. On a big day you sell out by nine'], 'tall' => ['A tall pile', 'Right for a big headline, wasteful for any other']],
    'garage' => ['honest' => ['Honest work', 'As it says on the bill', 1, 1, 1, 1, 0, 0], 'quick' => ['Quick turnaround', 'More cars, more of them back on Thursday', 1.2, 1.12, 1, 1.4, -5, 0],
        'fine' => ['Do it properly', 'Fewer cars, and everyone hears about it', 0.9, 0.95, 1.05, 0.9, 6, 0], 'night' => ['Work nights', 'Cars with no papers. Good money; the law notices', 1.12, 1.03, 1.15, 1.2, -1, 5]],
    'laundry' => ['day' => ['Open days', 'Shut at six', 1, 1, 1, 1, 0, 0], 'late' => ['Open late', 'More washing, more wages, more wear', 1.12, 1.12, 1.25, 1.5, 0, 0], 'hotel' => ['Hotel sheets', 'Steady and dull. Easy on the machines', 0.93, 0.9, 0.9, 0.7, 1, 0]],
];
const MCC_FIRM_STACK = ['thin' => 0.78, 'usual' => 1.0, 'tall' => 1.36];
const MCC_FIRM_NEWS = [0.78, 1.0, 1.38];    // what a quiet day, an ordinary one and a big headline do to the trade in newspapers
/** Where a cart stands, with how busy it is from Monday to Sunday and in the rain. */
const MCC_FIRM_PITCHES = [
    's' => ['name' => 'Station steps', 'week' => [1.25, 1.2, 1.2, 1.2, 1.15, 0.6, 0.4], 'wet' => 1.0], 'd' => ['name' => 'Dock gate', 'week' => [1.05, 1.1, 1.1, 1.05, 1.1, 0.8, 0.3], 'wet' => 0.9],
    'p' => ['name' => 'The park', 'week' => [0.5, 0.5, 0.6, 0.6, 0.8, 1.6, 1.9], 'wet' => 0.35], 't' => ['name' => 'Theatre row', 'week' => [0.5, 0.6, 0.9, 1.0, 1.5, 1.7, 0.6], 'wet' => 0.75],
];
/** Who plays: how they draw, and what they cost as a share of an ordinary day's takings. */
const MCC_FIRM_ACTS = [
    'b' => ['name' => 'House band', 'draw' => 0.90, 'cost' => 0.05], 's' => ['name' => 'A torch singer', 'draw' => 1.08, 'cost' => 0.13], 'n' => ['name' => 'A name', 'draw' => 1.36, 'cost' => 0.31], 'x' => ['name' => 'Closed', 'draw' => 0, 'cost' => 0],
];
const MCC_FIRM_NIGHTS = [0.5, 0.55, 0.75, 0.95, 1.5, 1.75, 0.8];                 // how a nightclub's week runs, Monday to Sunday
/** Machines, trucks, ships, planes, vats, stages, shafts, tables: each has one of these on it. `days` is how long it takes. The rest is read in FirmDay.php. */
const MCC_FIRM_TASKS = [
    'press' => ['papers' => ['name' => 'Newspapers', 'what' => 'Bundles for your store. Sold by contract, or to the city each night', 'days' => 1, 'pay' => 1.0], 'posters' => ['name' => 'Posters', 'what' => 'Cash each night, but the city only needs so many', 'days' => 1, 'pay' => 1.06],
        'book' => ['name' => 'A book', 'what' => 'Five days, paid at the end, and a tired press can spoil it', 'days' => 5, 'pay' => 1.24], 'coupons' => ['name' => 'Ration coupons', 'what' => 'Very good ones. The law will want to see the plates', 'days' => 1, 'pay' => 1.5]],
    'brewery' => ['ale' => ['name' => 'Ale', 'what' => 'Three days, rarely sour', 'days' => 3, 'pay' => 1.0, 'risk' => 0.4], 'stout' => ['name' => 'Stout', 'what' => 'Five days, worth waiting for', 'days' => 5, 'pay' => 1.13, 'risk' => 0.8],
        'reserve' => ['name' => 'Reserve', 'what' => 'Ten days. The best there is, if it does not turn', 'days' => 10, 'pay' => 1.34, 'risk' => 1.5]],
    'trucks' => ['town' => ['name' => 'Town runs', 'what' => 'Safe, dull, easy on the truck', 'pay' => 0.88, 'wear' => 4, 'risk' => 0], 'coast' => ['name' => 'The coast road', 'what' => 'Better money, worse in bad weather', 'pay' => 1.04, 'wear' => 6, 'risk' => 0.6],
        'night' => ['name' => 'The night road', 'what' => 'Best paid. Somebody may stop you and take the load', 'pay' => 1.2, 'wear' => 8, 'risk' => 4.5], 'yard' => ['name' => 'In the yard', 'what' => 'Being mended. Earns nothing', 'pay' => 0, 'wear' => -45, 'risk' => 0]],
    'studio' => ['crime' => ['name' => 'Crime'], 'romance' => ['name' => 'Romance'], 'comedy' => ['name' => 'Comedy'], 'war' => ['name' => 'War'], 'rent' => ['name' => 'Rented out', 'days' => 1, 'what' => 'Somebody else makes the picture. Small, certain money']],
    'ships' => ['coast' => ['name' => 'Coast lane', 'what' => 'Home in two days', 'days' => 2, 'pay' => 0.95], 'channel' => ['name' => 'Channel lane', 'what' => 'Home in four', 'days' => 4, 'pay' => 1.04], 'ocean' => ['name' => 'Ocean lane', 'what' => 'Home in eight, if the weather lets it', 'days' => 8, 'pay' => 1.16],
        'dock' => ['name' => 'Dry dock', 'what' => 'Two days of hammering', 'days' => 2, 'pay' => 0]],
    'mine' => ['dig' => ['name' => 'Dig', 'what' => 'Bring it up. The props suffer', 'pay' => 1.0], 'prop' => ['name' => 'Prop it up', 'what' => 'Less ore today, a roof tomorrow', 'pay' => 0.45], 'deepen' => ['name' => 'Go deeper', 'what' => 'Three days with nothing to show, then richer rock', 'days' => 3, 'pay' => 0]],
    'airline' => ['hop' => ['name' => 'Short hops', 'what' => 'Hard on the plane, never quite empty', 'pay' => 0.98, 'wear' => 7], 'capital' => ['name' => 'The capital run', 'what' => 'Suits and briefcases, Monday to Friday', 'pay' => 1.08, 'wear' => 5, 'licence' => 4],
        'overseas' => ['name' => 'Overseas', 'what' => 'The best fares and the most fuel', 'pay' => 1.24, 'wear' => 6, 'licence' => 9], 'hangar' => ['name' => 'In the hangar', 'what' => 'Being mended. Earns nothing', 'pay' => 0, 'wear' => -40]],
    'casino' => ['slots' => ['name' => 'Slot machines', 'what' => 'Small and steady. They never have a bad night', 'pay' => 0.9, 'swing' => 0.05], 'cards' => ['name' => 'Card tables', 'what' => 'As good as your dealers', 'pay' => 1.02, 'swing' => 0.35],
        'wheel' => ['name' => 'Roulette', 'what' => 'More money, more often lost', 'pay' => 1.12, 'swing' => 0.8], 'salon' => ['name' => 'The private salon', 'what' => 'Very rich people. One of them will take you for a week&#39;s money', 'pay' => 1.16, 'swing' => 2.0]],
];
/** Every unit's name, by kind: "Truck 2". A picture gets a title instead. */
const MCC_FIRM_UNIT = ['press' => 'Press', 'brewery' => 'Vat', 'trucks' => 'Truck', 'studio' => 'Stage', 'ships' => 'Ship', 'mine' => 'Shaft', 'airline' => 'Plane', 'casino' => 'Room', 'rig' => 'Slot'];
const MCC_FIRM_SHIPS = ['Grey Marian', 'Second Chance', 'The Ferrier', 'Lady Osborne', 'Patience', 'Northern Debt', 'Old Reliable'];
/** What a picture costs a day while it shoots, as a share of the stage's ordinary day; how long it shoots; and what it is worth at the end, in ordinary days. */
const MCC_FIRM_BUDGETS = ['cheap' => ['name' => 'On a shoestring', 'cost' => 0.18, 'days' => 3, 'worth' => 0.95], 'proper' => ['name' => 'Done properly', 'cost' => 0.42, 'days' => 5, 'worth' => 1.30], 'lavish' => ['name' => 'No expense spared', 'cost' => 0.80, 'days' => 8, 'worth' => 1.66]];
const MCC_FIRM_TITLES = ['crime' => ['The Wrong Coat', 'Nine Miles of Rope', 'A Door Left Open', 'Payment in Kind', 'Two Shadows'], 'romance' => ['Late Train to Vesper', 'Her Other Name', 'The Rain Again', 'Letters Not Sent', 'One Glove'],
    'comedy' => ['Uncle Pays Twice', 'The Reluctant Butler', 'Four in a Bath', 'Hold the Horse', 'A Perfect Fool'], 'war' => ['The Far Bank', 'Six Came Back', 'Quiet on the Wire', 'Signal Hill', 'No Moon']];

/** A company's dials: percent of an ordinary day's takings they cost. */
const MCC_FIRM_ADS = [0 => ['None', 0, 1.0], 1 => ['Handbills', 0.018, 1.05], 2 => ['Posters', 0.04, 1.09], 3 => ['Everywhere', 0.075, 1.13]];
const MCC_FIRM_UPKEEP = [0 => ['Let it go', 0, 380], 1 => ['Keep it running', 0.028, 780], 2 => ['Keep it perfect', 0.055, 960]];
const MCC_FIRM_TRAIN = [0 => ['None', 0, 45], 1 => ['On the job', 0.014, 65], 2 => ['Send them to school', 0.032, 88]];
const MCC_FIRM_COVER = [0 => ['Uninsured', 0, 0], 1 => ['Half covered', 0.009, 55], 2 => ['Fully covered', 0.018, 85]];
/** Cleaning money: what it adds to a day as a share of ordinary takings, and the attention it draws a day. */
const MCC_FIRM_WASH = [0 => ['Clean', 0, 0], 1 => ['A little', 0.035, 3], 2 => ['Regularly', 0.075, 7], 3 => ['Everything they bring', 0.13, 13]];

/** Give a kind by key, or null. */
function firm_kind(string $kind): ?array
{
    return MCC_FIRMS[$kind] ?? null;
}

/** How many times size 1 a company of this size trades. */
function firm_scale(int $size): float
{
    return 1 + MCC_FIRM_SIZE_GAIN * (max(1, $size) - 1);
}

/** An ordinary day's takings at a company's size: the yardstick most costs are measured with. */
function firm_gross(array $f): int
{
    return (int)round(MCC_FIRMS[$f['kind']]['gross'] * firm_scale((int)$f['size']));
}

/** The places in a company: post => how many. Every second size adds hands. */
function firm_places(string $kind, int $size): array
{
    return array_map(fn (array $p): int => (int)ceil($p[3] * (1 + ($size - 1) * 0.2)), MCC_FIRMS[$kind]['posts']);
}

/** How many machines, trucks, ships... a company has. */
function firm_units(string $kind, int $size): int
{
    return match ($kind) { 'press', 'brewery', 'trucks', 'airline', 'mine', 'rig' => $size + 1, 'casino' => $size + 2, 'ships' => $size + 1, 'studio' => $size, default => 0 };
}

/** What has gone into building a company up: the opening price, the sizes and the improvements. */
function firm_worth(array $f): int
{
    $k = MCC_FIRMS[$f['kind']];
    $percent = 100;
    for ($i = 2; $i <= (int)$f['size']; $i++) {
        $percent += MCC_FIRM_SIZE_COST[$i];
    }
    foreach (['wa', 'wb'] as $w) {
        for ($i = 1; $i <= (int)$f[$w]; $i++) {
            $percent += MCC_FIRM_WORK_COST[$i];
        }
    }
    return intdiv($k['price'] * $percent, 100) + (is_array($f['st'] ?? null) ? (int)($f['st']['group']['cost'] ?? 0) : 0);          // and all that a group has grown to (RigGroup.php)
}

/** Steps of an improvement with this effect (0 to 3). */
function firm_fit(array $f, string $effect): int
{
    $w = MCC_FIRMS[$f['kind']]['works'];
    return $w['a'][2] === $effect ? (int)$f['wa'] : ($w['b'][2] === $effect ? (int)$f['wb'] : 0);
}
