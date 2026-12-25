<?php
declare(strict_types=1);

/**
 * The Lock-up: take cars off the street, then sell them, strip them, or keep one and race it.
 *
 * Each part of the day a few cars stand parked in the city, different for each player. Every one has something to
 * notice about its owner, which says whether to go quietly (slow, and dearer in brave) or quickly (hard on the car).
 * A car goes into a bay. The fence pays by the day and by what he is after this week; a stripped car gives parts;
 * a kept car is fitted out with parts and cash. No fitting is simply better: each one gives to one kind of road and
 * takes from another. Every race wears a car, and takes a point off the best condition it can ever be mended to, so a
 * race car lasts a few weeks and then the street has to supply the next one.
 *
 * Races are worked out once, here, from a course that is the same for everybody that day, and shown afterwards. When
 * another player has run the course that day in the same class of car and the same weather, in a time near what the
 * regulars do, their run takes a regular's place on the start line (motors_real). It pays what it always paid. The
 * best times are up for everybody, and a driver hears once if a time of theirs is beaten.
 *
 * There are two kinds of car. The classics are the ones the city always had. The modern ones (ModernCars.php, drawn in
 * MotorsModern.php) come out more as it gets later, add up to what the classics of their class do, and go to the fence for
 * as much: what the showroom asks for one has nothing to do with what a man in a yard gives without papers. One that was
 * bought has papers, and goes back for about a third. Each kind has its own fittings; only modern cars are wrapped and
 * dressed up, which is for looks and costs money. The classics have collectors instead: MotorsClassics.php.
 *
 * One car may be kept for running in (motors_getaway): engine/mods/Chase.php says what it does there.
 *
 * What it is worth: four cars and four races a day, for a player who fits out a car or two and chooses sensibly (half
 * the races won), after entry fees and repairs. Daily missions pay about $3,300 x level a day by comparison.
 *     level 5: about $8,000 a day     level 20: about $18,000     level 50: about $60,000
 * Fittings, paint and bays take some of that back, and a race car has to be replaced after some fifty races.
 */
const MCC_MOTORS_JOBS_A_DAY = 4;           // cars a player may try to lift in a day, whether it works or not
const MCC_MOTORS_SPOTS = 4;                // cars parked in each part of the day
const MCC_MOTORS_BRAVE = ['quick' => [1 => 2, 3, 5, 7, 9], 'quiet' => [1 => 4, 7, 11, 16, 20]];     // by the car's class
const MCC_MOTORS_CHANCE = ['quick' => 58, 'quiet' => 68];       // percent, for a class 1 car and an owner who is nothing special
const MCC_MOTORS_CHANCE_CLASS = 4;         // points off for each class above the first; a point back for every 5 levels, up to 10
const MCC_MOTORS_JAIL_CHANCE = 50;         // of the jobs that go wrong, the percentage that end in a cell
const MCC_MOTORS_JAIL = 6;                 // minutes, plus 4 for each class
const MCC_MOTORS_HOT_HOURS = 12;           // a car is hot this long after it is taken...
const MCC_MOTORS_HOT_PERCENT = 25;         // ...and the fence takes this much off
const MCC_MOTORS_FENCE_PERCENT = 55;       // of the book price, for a car in perfect order on an ordinary day
const MCC_MOTORS_WANT_PERCENT = 30;        // on top, for the bodies he is after this week: two old, two new
const MCC_MOTORS_BAYS = 2;                 // everybody starts with two
const MCC_MOTORS_BAY_PRICE = [3 => 15000, 4 => 50000, 5 => 150000, 6 => 400000];
const MCC_MOTORS_REPAIR = 0.007;           // of the book price, for each point of condition (more than the fence gives back for it)
const MCC_MOTORS_FIT = 0.04;               // of the book price in cash, for a fitting; and 2 parts plus 1 for each class
const MCC_MOTORS_PAINT = 0.05;             // of the book price; a car in a new colour is no longer hot
const MCC_MOTORS_PAINT_PARTS = 1;
const MCC_MOTORS_PAPERS_PERCENT = 35;      // of the price new, for a car bought with papers, in perfect order. Never more than half of what was paid, whatever the week: nobody deals in these for a living
const MCC_MOTORS_MIN_COND = 25;            // below this a car will not make the start line
const MCC_MOTORS_FEE = [1 => 200, 600, 1200, 2200, 3500];       // to enter a street race, by the class of the car
const MCC_MOTORS_PURSE = [1 => 5, 6, 7];   // times the fee for winning, by how hard the course is; second place gets two fees
const MCC_MOTORS_POINTS = [1 => 5, 3, 1, 0];                    // for the weekly board, by place; plus the course's grade for a win
const MCC_MOTORS_PRIZES = [1 => [25000, 10], [15000, 6], [8000, 3]];      // the weekly board: money, gold
const MCC_MOTORS_PRIZE_MIN = 10;           // points needed to be paid
const MCC_MOTORS_STAKE_MIN = 100;
const MCC_MOTORS_STAKE_PER_LEVEL = 2000;   // the most two drivers can race for: this times the lower of their levels
const MCC_MOTORS_CUT_PERCENT = 5;          // of the pot, to the man who holds the money
const MCC_MOTORS_DUEL_HOURS = 24;
const MCC_MOTORS_DUELS_OUT = 3;            // challenges a player may have waiting

const MCC_MOTORS_CLASS_LEVEL = [1 => 1, 3, 12, 28, 45];         // the level at which each class starts to be seen
const MCC_MOTORS_CLASS_STAT = 3;           // added to every figure for each class above the first; rivals get it too
/** The five things a car is good at, and the kind of road that asks for each. */
const MCC_MOTORS_STATS = ['speed' => 'Top speed', 'pull' => 'Pull', 'corner' => 'Cornering', 'stop' => 'Braking', 'tough' => 'Strength'];
const MCC_MOTORS_ROADS = ['straight' => ['Straight', 'speed'], 'climb' => ['Climb', 'pull'], 'bends' => ['Bends', 'corner'], 'hairpins' => ['Hairpins', 'stop'], 'cobbles' => ['Cobbles', 'tough']];
/**
 * name, class, body, book price, then the figures in the order of MCC_MOTORS_STATS. The book is the fence's: what a car
 * without keys, papers or a story goes by. The classics add up to 250. The modern ones (their makers, lines and prices new
 * are in ModernCars.php) add up to MCC_MOTORS_MODERN_SUM, a shade over half a point each, and go by the same book as the
 * classics of their class, so a street full of them is worth to a thief what the street always was.
 */
const MCC_MOTORS_MODERN_SUM = 253;
const MCC_MOTORS_MODELS = [
    'pup' => ['Halloran Pup', 1, 'coupe', 1800, [42, 56, 58, 52, 42]],
    'parcel' => ['Dray Parcel Van', 1, 'van', 2200, [40, 54, 38, 50, 68]],
    'six' => ['Whitlock Six', 1, 'sedan', 2400, [50, 48, 50, 50, 52]],
    'flatbed' => ['Corrigan Hauler', 2, 'pickup', 5200, [44, 64, 40, 44, 58]],
    'estate' => ['Ashby Woodside', 2, 'wagon', 6000, [48, 48, 46, 54, 54]],
    'marlin' => ['Marlin Coupe', 2, 'coupe', 6500, [56, 52, 54, 48, 40]],
    'patrol' => ['Hadley Patrol', 3, 'sedan', 13500, [60, 56, 46, 54, 34]],
    'vesper' => ['Vesper Roadster', 3, 'roadster', 14000, [52, 56, 64, 46, 32]],
    'calloway' => ['Calloway Streamline', 3, 'fastback', 15000, [66, 50, 46, 48, 40]],
    'regent' => ['Stroud Regent', 4, 'limousine', 26000, [62, 44, 38, 50, 56]],
    'nightin' => ['Nightingale 90', 4, 'roadster', 30000, [60, 60, 56, 44, 30]],
    'payroll' => ['Bastion Payroll Van', 4, 'van', 28000, [46, 58, 32, 50, 64]],
    'duquesne' => ['Duquesne Twelve', 5, 'fastback', 48000, [70, 56, 46, 46, 32]],
    'carrow' => ['Carrow Grand Prix', 5, 'roadster', 54000, [58, 58, 64, 46, 24]],
    'embassy' => ['Embassy Eight', 5, 'limousine', 50000, [58, 50, 40, 52, 50]],
    // the modern ones
    'pico' => ['Halloran Pico', 1, 'city', 1900, [36, 50, 60, 58, 49]],
    'jotter' => ['Kestle Jotter Van', 1, 'van', 2200, [42, 56, 40, 50, 65]],
    'hexgti' => ['Volker Hex GTI', 1, 'hatch', 2300, [54, 52, 57, 50, 40]],
    'minx' => ['Morrow Minx Works', 1, 'hatch', 2200, [46, 52, 66, 54, 35]],
    'dogger' => ['Corrigan Dogger 4x4', 2, 'pickup', 5600, [42, 62, 38, 44, 67]],
    'hexr' => ['Volker Hex R', 2, 'hatch', 6200, [54, 58, 56, 50, 35]],
    'volta3' => ['Volta Mark Three', 2, 'electric', 6000, [52, 66, 50, 46, 39]],
    'type4' => ['Kaizen Type Four', 2, 'saloon', 5800, [52, 50, 62, 55, 34]],
    'adler3' => ['Adler 340 Sport', 3, 'saloon', 13800, [58, 52, 58, 50, 35]],
    'sternc' => ['Sternwagen C 66 S', 3, 'saloon', 14600, [64, 60, 46, 50, 33]],
    'roninr' => ['Kaizen Ronin R', 3, 'coupe', 14800, [60, 58, 58, 45, 32]],
    'stagv8' => ['Mustering Stag V8', 3, 'coupe', 13500, [66, 58, 40, 45, 44]],
    'warden' => ['Albion Warden 110', 3, 'suv', 14100, [44, 60, 38, 46, 65]],
    'rs6' => ['Ansel RR Six Estate', 4, 'estate', 28000, [62, 58, 50, 48, 35]],
    'rsq8' => ['Ansel RR-Q Eight', 4, 'suv', 28500, [58, 60, 44, 47, 44]],
    'gwagen' => ['Sternwagen G Brick 66', 4, 'suv', 28600, [50, 58, 36, 46, 63]],
    'sovereign' => ['Albion Sovereign Memoir', 4, 'suv', 27400, [54, 52, 42, 51, 54]],
    'carrera' => ['Pfeiffer Six Eleven S', 4, 'coupe', 28900, [56, 52, 62, 56, 27]],
    'voltap' => ['Volta Tartan Heart', 4, 'electric', 26600, [66, 68, 44, 43, 32]],
    'toro' => ['Bramante Toro', 5, 'supercar', 50000, [64, 58, 60, 48, 23]],
    'uragano' => ['Bramante Uragano SUV', 5, 'suv', 49000, [62, 60, 46, 45, 40]],
    'cavallo' => ['Cavallino Otto Rosso', 5, 'supercar', 51500, [60, 54, 66, 52, 21]],
    'phantasm' => ['Royle Phantasm', 5, 'limousine', 50500, [54, 54, 38, 50, 57]],
    'veloce' => ['Baptiste Veloce Sixteen', 5, 'hypercar', 56000, [76, 64, 48, 43, 22]],
];
const MCC_MOTORS_BODIES = ['coupe' => 'coupes', 'van' => 'vans', 'sedan' => 'saloons', 'pickup' => 'pickups', 'wagon' => 'estates', 'roadster' => 'roadsters', 'fastback' => 'fastbacks', 'limousine' => 'limousines',
    'city' => 'city cars', 'hatch' => 'hot hatches', 'saloon' => 'sports saloons', 'electric' => 'electric cars', 'suv' => 'big SUVs', 'estate' => 'fast estates', 'supercar' => 'supercars', 'hypercar' => 'hypercars'];
/** Fittings: name, what it does to each figure, wear on tyres and engine in percent (100 is ordinary), a line about it. */
const MCC_MOTORS_FITTINGS = [
    'engine' => ['label' => 'Engine', 'options' => [
        'stock' => ['As built', [0, 0, 0, 0, 0], 100, 'What the factory had in mind.'],
        'long' => ['Long gears', [13, -7, 0, 0, -2], 100, 'Slow away, then nothing catches it.'],
        'short' => ['Short gears', [-7, 13, 0, 0, -2], 100, 'Climbs like a cat and runs out of breath.'],
        'blown' => ['Supercharger', [9, 9, -3, -3, -7], 100, 'Quick everywhere it stays in one piece. Double the wear.'],
        'remap' => ['Remap', [8, 8, -2, -4, -5], 130, 'A man with a laptop. More of everything, most of it through the tyres.'],
        'turbo' => ['Big turbo', [16, -8, -3, 0, -1], 100, 'Nothing, nothing, nothing, then the horizon.'],
        'exhaust' => ['Straight pipe', [-4, 12, 0, 0, -4], 100, 'Shoves from low down. They can hear it in the next postcode.'],
        'launch' => ['Launch mode', [-3, 15, -2, -4, -2], 115, 'Leaves the line like a dropped tray. Runs short later on.'],
    ]],
    'tyres' => ['label' => 'Tyres', 'options' => [
        'stock' => ['Road tyres', [0, 0, 0, 0, 0], 100, 'Good enough for church.'],
        'soft' => ['Soft rubber', [0, 2, 13, 3, -13], 145, 'Grips in the wet and in the bends. Gone by breakfast.'],
        'hard' => ['Hard rubber', [4, 0, -10, -4, 13], 70, 'Lasts, and shrugs off cobbles. Skates in the rain.'],
        'slicks' => ['Semi-slicks', [2, -2, 14, 4, -13], 155, 'Road legal, the way the car is yours. Glue in the dry, soap in the wet.'],
        'season' => ['All-seasons', [-3, 0, 4, 3, 0], 85, 'Sensible, and the only thing to be on when it rains.'],
        'runflat' => ['Run-flats', [2, 0, -8, -3, 13], 70, 'Nails, kerbs, cobbles: they carry on. They tell you about it.'],
    ]],
    'brakes' => ['label' => 'Brakes', 'options' => [
        'stock' => ['Small drums', [0, 0, 0, 0, 0], 100, 'They work if you plan ahead.'],
        'big' => ['Big drums', [-4, -4, 2, 13, -2], 100, 'Stops where you point. Heavy to haul about.'],
        'light' => ['Light drums', [5, 7, 2, -9, 0], 100, 'Less to carry. Less to stop with.'],
        'carbon' => ['Carbon brakes', [2, -2, 1, 15, -11], 100, 'Stop like a wall. Squeal like a pig, and do not care for potholes.'],
        'discs' => ['Six-pot steel', [-4, -3, 2, 11, -1], 100, 'Red ones. Heavy, honest, and they look the part at the lights.'],
        'drilled' => ['Drilled discs', [4, 6, 1, -7, 0], 100, 'Mostly holes. The holes weigh nothing.'],
    ]],
    'frame' => ['label' => 'Weight', 'options' => [
        'stock' => ['All the trim', [0, 0, 0, 0, 0], 100, 'Seats, heater, ashtrays.'],
        'gutted' => ['Stripped out', [5, 6, 5, 2, -13], 100, 'One seat and a bucket of bolts saved.'],
        'braced' => ['Braced frame', [-6, -5, 0, -1, 17], 100, 'Takes a beating. Weighs like a safe.'],
        'air' => ['Air suspension', [-3, -4, 0, -1, 13], 100, 'Down for the photographs, up for the cobbles. A compressor to carry.'],
        'coils' => ['Coilovers', [1, 0, 13, 2, -12], 100, 'Low and flat. You will know every drain cover by name.'],
        'bare' => ['Back seats out', [6, 6, 3, 2, -13], 100, 'Two seats and an echo. The dog is not happy.'],
    ]],
];
/** What is made for modern cars, by part; everything else but 'stock' is for the classics. 'launch' is for those that plug in, and 'turbo' and 'exhaust' for those that do not. */
const MCC_MOTORS_MODERN_FITS = ['engine' => ['remap', 'turbo', 'exhaust', 'launch'], 'tyres' => ['slicks', 'season', 'runflat'], 'brakes' => ['carbon', 'discs', 'drilled'], 'frame' => ['air', 'coils', 'bare']];
/** What a modern car says where a classic has drums and ashtrays: part => [label, name, line]. */
const MCC_MOTORS_MODERN_STOCK = ['engine' => ['Engine', 'As built', 'What the factory had in mind, and the insurers.'], 'tyres' => ['Tyres', 'Road tyres', 'Good enough for the school run.'],
    'brakes' => ['Brakes', 'Standard discs', 'They work. The car would rather do it itself.'], 'frame' => ['Ride', 'Standard springs', 'Four seats, nine sockets, one crisp under the mat.']];
const MCC_MOTORS_PAINTS = ['black' => ['Undertaker black', '#26272D'], 'oxblood' => ['Oxblood', '#6E2426'], 'bottle' => ['Bottle green', '#23463A'], 'navy' => ['Harbour blue', '#24405F'], 'cream' => ['Old cream', '#CFC3A2'],
    'dove' => ['Dove grey', '#80858A'], 'tan' => ['Raincoat tan', '#99774C'], 'plum' => ['Plum', '#4D2F4C'], 'teal' => ['Faded teal', '#3F7274'], 'brick' => ['Brick', '#A24C31'],
    'fridge' => ['Fridge white', '#E6E7E3'], 'chalk' => ['Wet chalk', '#A9ACA8'], 'divorce' => ['Divorce grey', '#535860'], 'apology' => ['Apology red', '#B92D2A'], 'cone' => ['Traffic cone', '#DA6A26'],
    'custard' => ['Custard', '#DDB92F'], 'lizard' => ['Lizard', '#5F9A3C'], 'lido' => ['Lido blue', '#3390B8'], 'beetle' => ['Beetle', '#4A4181'], 'salmon' => ['Salmon', '#CC7F86']];
const MCC_MOTORS_OLD_PAINTS = 10;          // the first ten are what classics are found in; modern ones are found in any
const MCC_MOTORS_TRIMS = ['plain' => 'Plain', 'twotone' => 'Two-tone', 'stripe' => 'Gold line', 'number' => 'Race number',
    'satin' => 'Satin wrap', 'blackout' => 'Chrome delete', 'carbon' => 'Carbon roof and bonnet', 'camo' => 'Camouflage wrap', 'fade' => 'Splinter fade', 'livery' => 'Team livery'];
const MCC_MOTORS_WRAPS = ['satin', 'blackout', 'carbon', 'camo', 'fade', 'livery'];               // for modern cars only
/** What can be noticed about an owner: points on a quiet job, points on a quick one, condition of the car, what gives it away. */
const MCC_MOTORS_OWNERS = [
    'asleep' => [12, -14, 0, ['The owner sleeps right above, with the window open.', 'Lamp just went out upstairs. The curtains are thin.']],
    'dog' => [8, -16, 0, ['A dog in the yard behind, off its chain. It has not noticed you.', 'Somebody\'s terrier is dozing on the front step.']],
    'bar' => [-16, 10, 0, ['The bonnet is still warm. The owner is in the bar, one drink in.', 'The driver ran into the chemist and left the hat on the seat.']],
    'beat' => [-14, 5, 0, ['A constable walks past every ten minutes. You could set your watch by it.', 'The police box on the corner has a light on.']],
    'crowd' => [-12, 7, 0, ['The picture house lets out in a quarter of an hour.', 'Night shift ends soon, and this is where they walk.']],
    'dust' => [9, 9, -18, ['A week of dust on the glass. Nobody has moved it.', 'Four parking tickets under the wiper.']],
    'known' => [-9, -9, 16, ['Polished, and no plates. People know whose car this is.', 'Three men in the cafe opposite all look at it a lot.']],
];
/** The same owners, beside a car made this century. */
const MCC_MOTORS_TELLS = [
    'asleep' => ['The app says it is parked. The owner\'s bedroom light says so too.', 'A window is open right above, and somebody up there is snoring in two languages.', 'Charging lead through the letterbox. Whoever is on the other end is asleep.'],
    'dog' => ['The doorbell has a camera. The camera has a dog.', 'A small dog is watching from the parcel shelf of the car behind. It has opinions.', 'Beware of the dog, says the sign. The dog has signed it.'],
    'bar' => ['Hazards on, engine running, owner inside ordering one coffee with eleven instructions.', 'The driver is in the barber\'s, half way through, and cannot run like that.', 'He has gone in for a scratchcard. He is scratching it at the counter.'],
    'beat' => ['Two constables are eating noodles on the wall opposite. They have pudding to come.', 'A patrol car is parked nose out at the corner, doing the crossword.', 'A traffic warden is photographing the one behind, from four sides, with care.'],
    'crowd' => ['The gym empties in ten minutes, and they all park here.', 'Two hundred people are about to come out of a talk about property.', 'A birthday party is filming itself on the steps. You would be in it.'],
    'dust' => ['Somebody has written CLEAN ME in the dust. Somebody else has written SELL ME.', 'A leaf has grown through the wiper. It has a bud on it.', 'Three delivery cards on the windscreen, all for the same parcel.'],
    'known' => ['Private plate, spotless, and it is parked across two spaces. Nobody has said a word to him about it.', 'Four boys are having their photograph taken with it. Politely, from a distance.', 'The cafe has put a cone out to keep the space. The cone has a name on it.'],
];
/** What is said when it is over, by how it went and how it was tried: two of the old ones, and the rest for cars with a start button. */
const MCC_MOTORS_SAID = [
    'won quiet' => ['Not a mark on it that was not there before.', 'You were three streets away before the radio stopped playing somebody else\'s favourites.'],
    'won quick' => ['You broke the lock and bent a few things on the way out.', 'There is glass in your sleeve and a door that will not quite shut. It drives.'],
    'no quiet' => ['Footsteps, before the lock gave. You walked away whistling.', 'A light went on, then another. You read a bus timetable until they went off again.'],
    'no quick' => ['It coughed, stalled and woke somebody. You ran.', 'It moved a yard, and so did you, in opposite directions.'],
    'cell quiet' => ['You were still working the lock when somebody asked what you were doing.', 'A torch came on behind you. It had a sergeant on the other end of it.'],
    'cell quick' => ['The glass went, and so did every window in the street.', 'It started first time. So did the van with the blue lamp on it.'],
];
const MCC_MOTORS_SAID_NOW = [
    'won quiet' => ['It wished you good evening and asked if you wanted the same station as yesterday.', 'The mirrors folded out, the seat slid forward, and it called you Gavin.', 'It has offered to share your journey with a woman called Denise. You declined.', 'It asked you to rate the parking. Five stars. It was not your parking.', 'It has heated the seat for you. Nobody in your life has ever heated a seat for you.'],
    'won quick' => ['The alarm went through all six of its tunes and then, as they do, gave up.', 'You have left some trim behind, and a cup holder. You do not feel you will miss the cup holder.', 'It says a tyre is low, a door is open and your heart rate is high.', 'It bonged at you about the seat belt for a mile. You put it on in the end.', 'It took the bollard with it. The bollard was not in the brochure.'],
    'no quiet' => ['It flashed its lights, folded its mirrors in and would not discuss it.', 'It spoke to you. It said "Please step away", in the voice of somebody\'s aunt.', 'The owner\'s telephone rang upstairs. It was the car.', 'You sat in it for a minute and a half while it installed an update. Then you left.'],
    'no quick' => ['Every light on it came on, and then every light in the street.', 'It rolled two feet and put its own handbrake on. You admired that, running.', 'It reported you to somebody in another country, who was very polite about it.', 'It wanted a finger on the sensor. You had one for it, but not the right one.'],
    'cell quiet' => ['It had locked you in by then. They took their time, and one of them bought crisps.', 'The car had filmed all of it, from eight sides. You come out well in two of them.', 'It drove itself to the kerb, put its hazards on and waited with you.', 'It had rung them itself. It was still on the line when they arrived.'],
    'cell quick' => ['Three people filmed it and one of them was a constable.', 'You got as far as the next speed bump, which is where the constables were eating.', 'You were doing well until it announced an incident, a location and a recommended response.', 'The whole street came out in slippers. One of the slippers had a warrant card.'],
];
/** How likely it is that a parked car is a modern one, in percent, by the part of the day; and those that are only out after dark, or nearly. */
const MCC_MOTORS_MODERN_OUT = ['dawn' => 35, 'day' => 45, 'dusk' => 60, 'night' => 65];
const MCC_MOTORS_LATE = ['roninr', 'stagv8', 'carrera', 'voltap', 'toro', 'cavallo', 'phantasm', 'veloce'];
const MCC_MOTORS_RARE = ['veloce'];        // one of these for every five of another
/** What a dress-up costs, in percent of the price new. Putting it back as it came is free. */
const MCC_MOTORS_LOOKS = ['tint' => ['Glass', 0.4], 'rims' => ['Wheels', 1.5], 'glow' => ['Lamps', 0.5]];
const MCC_MOTORS_PLANS = [
    'hard' => ['Start hard', 'Quicker over the first two sections. Eats the tyres.'],
    'save' => ['Save the tyres', 'Give a little away early and still have grip at the end.'],
    'cut' => ['Risk the shortcut', 'Skip part of a section, or lose more than you stood to gain.'],
];
/** Shortcuts: chance in percent for a car with 50 in the figure it asks for (null: none), how it is described. */
const MCC_MOTORS_CUTS = [
    'gate' => [70, null, 'Through a coal yard. The gate is open most nights.'],
    'alley' => [50, 'corner', 'Down an alley hardly wider than a car.'],
    'site' => [50, 'tough', 'Across a building site, over the planks.'],
    'tram' => [50, 'pull', 'Over the crossing before the last tram.'],
];
const MCC_MOTORS_COURSES = ['straight' => ['Embankment Mile', 'Aerodrome Road', 'Gasworks Straight'], 'climb' => ['Gallows Hill', 'Reservoir Climb', 'Convent Rise'], 'bends' => ['Canal Loop', 'Orchard Bends', 'Racecourse Lane'],
    'hairpins' => ['Tannery Turns', 'Custom House Corners', 'Observatory Steps'], 'cobbles' => ['Fishmarket Run', 'Old Quay Stones', 'Cathedral Close']];
/** Who else turns up: how they drive, and which figure they are better at than most. */
const MCC_MOTORS_RIVALS = [['Dutch Loomis', 'hard', 'speed'], ['Sister Agnes', 'save', 'corner'], ['The Postman', 'cut', 'pull'], ['Ivy Kess', 'save', 'stop'], ['Little Cope', 'hard', 'tough'],
    ['Mr. Vane', 'save', 'speed'], ['Nell Arkady', 'cut', 'corner'], ['Boiler Joe', 'hard', 'pull'], ['The Dentist', 'cut', 'tough'], ['Pearl Osgood', 'hard', 'stop']];
const MCC_MOTORS_RIVAL_EDGE = [1 => 1, 5, 9];                   // added to every figure of a rival, by the course's grade
const MCC_MOTORS_REAL_NEAR = [2.8, 1.2];   // percent: a player's run stands in for a regular only if it is no more than this much quicker, or slower, than that regular on an ordinary night. A time that is known is easier to beat than one that is not, so the two together make a race as hard as it was (tools/dev/wheels_sim.php)
const MCC_MOTORS_OPEN_SHOWN = 6;           // challenges to anybody, on the page
const MCC_MOTORS_MACHINE = 0.62;            // how much of a race is the car: at 1 the right car always wins, at 0 it makes no difference
const MCC_MOTORS_RIVAL_RATING = [1 => 950, 1100, 1250];

// ---------------------------------------------------------------- the clock, and numbers worked out from it

/** Numbers that stay the same for a label but cannot be worked out by a player who has read this file. */
function motors_random(string $label): Closure
{
    global $_CONFIG;
    return art_random((int)hexdec(substr(hash_hmac('sha256', 'motors|' . $label, (string)($_CONFIG['code'] ?? '')), 0, 7)));
}

/** The part of the day as a key ("2026-05-02 night"), and when it ends. The small hours belong to the night before. */
function motors_slot(?int $now = null): array
{
    $now ??= time();
    $h = (int)date('G', $now);
    $day = $h < 5 ? strtotime('-1 day', $now) : $now;
    $end = ['dawn' => 8, 'day' => 17, 'dusk' => 21, 'night' => 5][art_phase($now)];
    $ends = (int)strtotime(date('Y-m-d', $h >= 21 ? strtotime('+1 day', $now) : $now) . " {$end}:00:00");
    return ['key' => date('Y-m-d', $day) . ' ' . art_phase($now), 'ends' => $ends];
}

function motors_class_for(int $level): int
{
    $class = 1;
    foreach (MCC_MOTORS_CLASS_LEVEL as $c => $from) {
        $class = $level >= $from ? $c : $class;
    }
    return $class;
}

/** The models of a class that may stand at a kerb at this part of the day, one entry for each chance. */
function motors_parked(int $class, bool $modern, string $phase): array
{
    $out = [];
    foreach (MCC_MOTORS_MODELS as $k => $m) {
        if ($m[1] === $class && $modern === motors_modern($k) && (in_array($phase, ['dusk', 'night'], true) || !in_array($k, MCC_MOTORS_LATE, true))) {
            array_push($out, ...array_fill(0, !$modern || in_array($k, MCC_MOTORS_RARE, true) ? 1 : 5, $k));
        }
    }
    return $out;
}

/** What there is to choose from: MCC_MOTORS_TINTS, MCC_MOTORS_RIMS or MCC_MOTORS_GLOWS. */
function motors_look_card(string $what): array
{
    return ['tint' => MCC_MOTORS_TINTS, 'rims' => MCC_MOTORS_RIMS, 'glow' => MCC_MOTORS_GLOWS][$what] ?? [];
}

/** The fittings made for a car, in the shape of MCC_MOTORS_FITTINGS. */
function motors_fittings(string $model): array
{
    $modern = motors_modern($model);
    $not = !$modern ? [] : (MCC_MOTORS_MODELS[$model][2] === 'electric' ? ['turbo', 'exhaust'] : ['launch']);
    $out = MCC_MOTORS_FITTINGS;
    foreach ($out as $part => $def) {
        $out[$part]['options'] = array_filter($def['options'], fn (string $o): bool => $o === 'stock' || (in_array($o, MCC_MOTORS_MODERN_FITS[$part], true) === $modern && !in_array($o, $not, true)), ARRAY_FILTER_USE_KEY);
        if ($modern) {
            [$out[$part]['label'], $out[$part]['options']['stock'][0], $out[$part]['options']['stock'][3]] = MCC_MOTORS_MODERN_STOCK[$part];
        }
    }
    if ($modern && $not === ['turbo', 'exhaust']) {
        [$out['engine']['label'], $out['engine']['options']['remap'][0], $out['engine']['options']['remap'][3]] = ['Motors', 'Unlocked software', 'It could always do this. They wanted a monthly payment for it.'];
    }
    return $out;
}

/** The finishes a car can be given. */
function motors_trims(string $model): array
{
    return motors_modern($model) ? MCC_MOTORS_TRIMS : array_diff_key(MCC_MOTORS_TRIMS, array_flip(MCC_MOTORS_WRAPS));
}

/** One of a kind of car, in words: "hot hatch". */
function motors_body(string $body): string
{
    return $body === 'hatch' ? 'hot hatch' : rtrim(MCC_MOTORS_BODIES[$body], 's');
}

/** The cars parked where a player is: [1 => ['model', 'paint', 'cond', 'owner', 'line'], ...]. */
function motors_street(int $userid, int $city, int $level, string $slot): array
{
    $out = [];
    $top = motors_class_for($level);
    $phase = substr($slot, 11);
    $phase = isset(MCC_MOTORS_MODERN_OUT[$phase]) ? $phase : 'day';
    for ($spot = 1; $spot <= MCC_MOTORS_SPOTS; $spot++) {
        $r = motors_random("street|{$userid}|{$city}|{$slot}|{$spot}");
        $roll = $r(1, 100);
        $class = max(1, $roll <= 25 ? $top : ($roll <= 65 ? $top - 1 : $top - 2));
        $owner = array_keys(MCC_MOTORS_OWNERS)[$r(0, count(MCC_MOTORS_OWNERS) - 1)];
        $modern = $r(1, 100) <= MCC_MOTORS_MODERN_OUT[$phase];
        $models = motors_parked($class, $modern, $phase);
        $out[$spot] = ['model' => $models[$r(0, count($models) - 1)], 'paint' => array_keys(MCC_MOTORS_PAINTS)[$r(0, ($modern ? count(MCC_MOTORS_PAINTS) : MCC_MOTORS_OLD_PAINTS) - 1)],
            'cond' => max(30, min(98, $r(52, 90) + MCC_MOTORS_OWNERS[$owner][2])), 'owner' => $owner, 'line' => $modern ? MCC_MOTORS_TELLS[$owner][$r(0, 2)] : MCC_MOTORS_OWNERS[$owner][3][$r(0, 1)]];
        if ($modern && $r(1, 100) <= 35) {                       // somebody has spent money on it, and it comes with the car
            $what = array_keys(MCC_MOTORS_LOOKS)[$r(0, 2)];
            $out[$spot][$what] = array_keys(motors_look_card($what))[$r(1, count(motors_look_card($what)) - 1)];
        }
    }
    return $out;
}

/** The chance of taking a parked car, in percent. */
function motors_chance(array $parked, string $how, int $level, int $bonus = 0): int
{
    $class = MCC_MOTORS_MODELS[$parked['model']][1];
    $c = MCC_MOTORS_CHANCE[$how] - MCC_MOTORS_CHANCE_CLASS * ($class - 1) + min(10, intdiv($level, 5)) + MCC_MOTORS_OWNERS[$parked['owner']][$how === 'quiet' ? 0 : 1] + $bonus;
    return max(10, min(92, $c));
}

function motors_cond_word(int $cond): string
{
    return $cond >= 80 ? 'Runs sweetly' : ($cond >= 60 ? 'A few knocks' : ($cond >= 40 ? 'Tired' : ($cond >= MCC_MOTORS_MIN_COND ? 'On its last legs' : 'Will not start')));
}

// ---------------------------------------------------------------- cars

/** Whether a model is one of the modern cars; every other is a classic. */
function motors_modern(string $model): bool
{
    return isset(MCC_MODERN_CARS[$model]);
}

/** The five figures of a car as it stands, and how fast it goes through tyres (100 is ordinary). */
function motors_stats(array $car): array
{
    [, $class, , , $base] = MCC_MOTORS_MODELS[$car['model']];
    $stats = array_combine(array_keys(MCC_MOTORS_STATS), $base);
    $wear = 100;
    foreach (MCC_MOTORS_FITTINGS as $part => $def) {
        [, $delta, $w] = $def['options'][$car[$part]] ?? $def['options']['stock'];
        $wear = intdiv($wear * $w, 100);
        foreach (array_keys($stats) as $i => $k) {
            $stats[$k] += $delta[$i];
        }
    }
    foreach ($stats as $k => $n) {
        $stats[$k] = $n + MCC_MOTORS_CLASS_STAT * ($class - 1);
    }
    return ['stats' => $stats, 'wear' => $wear];
}

/** The bodies the fence is after this week: two of the eight there have always been, and two of the eight that came with the modern cars. */
function motors_wants(?string $week = null): array
{
    $out = [];
    foreach (array_chunk(array_keys(MCC_MOTORS_BODIES), 8) as $i => $bodies) {
        $r = motors_random('wants|' . ($week ?? turf_week()) . ($i > 0 ? '|new' : ''));
        $a = $r(0, 7);
        array_push($out, $bodies[$a], $bodies[($a + $r(1, 7)) % 8]);
    }
    return $out;
}

/** What the fence pays today, for a body, in percent of his usual price: 85 to 115. */
function motors_market(string $body, ?string $day = null): int
{
    return motors_random('market|' . ($day ?? date('Y-m-d')) . '|' . $body)(85, 115);
}

function motors_price(array $car, ?int $now = null): int
{
    $now ??= time();
    [, , $body, $book] = MCC_MOTORS_MODELS[$car['model']];
    if ((int)($car['papers'] ?? 0) > 0 && motors_modern($car['model'])) {           // it can be sold over a counter, so it is
        return (int)round(MCC_MODERN_CARS[$car['model']][4] * MCC_MOTORS_PAPERS_PERCENT / 100 * (0.3 + 0.7 * (int)$car['cond'] / 100));
    }
    $p = $book * MCC_MOTORS_FENCE_PERCENT / 100 * (0.3 + 0.7 * (int)$car['cond'] / 100) * motors_market($body, date('Y-m-d', $now)) / 100;
    $p *= in_array($body, motors_wants(turf_week($now)), true) ? 1 + MCC_MOTORS_WANT_PERCENT / 100 : 1;
    return (int)round($p * ((int)$car['hot_until'] > $now ? 1 - MCC_MOTORS_HOT_PERCENT / 100 : 1));
}

function motors_fit_cost(array $car): array
{
    [, $class, , $book] = MCC_MOTORS_MODELS[$car['model']];
    return ['money' => (int)round($book * MCC_MOTORS_FIT), 'parts' => 2 + $class];
}

function motors_paint_cost(array $car): int
{
    return (int)round(MCC_MOTORS_MODELS[$car['model']][3] * MCC_MOTORS_PAINT);
}

function motors_repair_cost(array $car): int
{
    return (int)ceil(max(0, (int)$car['ceiling'] - (int)$car['cond']) * MCC_MOTORS_MODELS[$car['model']][3] * MCC_MOTORS_REPAIR);
}

/** Parts in a car: more in a better one, and half of what went into its fittings. */
function motors_strip_parts(array $car): int
{
    $class = MCC_MOTORS_MODELS[$car['model']][1];
    $n = max(1, (int)round((3 + 2 * $class) * (int)$car['cond'] / 100));
    foreach (array_keys(MCC_MOTORS_FITTINGS) as $part) {
        $n += $car[$part] !== 'stock' ? intdiv(2 + $class, 2) : 0;
    }
    return $n;
}

/** A player's row, made the first time it is asked for. */
function motors_garage(int $userid): array
{
    global $db;
    $sql = 'SELECT * FROM `v4_motor_garage` WHERE `userid` = ?';
    $g = $db->row($sql, [$userid]);
    if ($g === null) {
        $db->exec('INSERT IGNORE INTO `v4_motor_garage` (`userid`, `bays`) VALUES (?, ?)', [$userid, MCC_MOTORS_BAYS]);
        $g = $db->row($sql . ' FOR UPDATE', [$userid]);          // made this instant by another of their windows: only a locking read sees that
    }
    return $g;
}

function motors_cars(int $userid): array
{
    global $db;
    return array_column($db->all('SELECT * FROM `v4_motor_cars` WHERE `userid` = ? ORDER BY `id`', [$userid]), null, 'id');
}

/**
 * Everything that changes a lock-up goes through here: the player's garage row and user row are locked first, so two
 * requests from the same player happen one after the other. $work gets (garage, user) and returns an array when it
 * worked, or a sentence saying why not, in which case nothing it did is kept. $with is another player to lock as well.
 */
function motors_do(int $userid, callable $work, int $with = 0): array|string
{
    global $db;
    motors_garage($userid);
    $ids = $with > 0 ? [min($userid, $with), max($userid, $with)] : [$userid];
    $said = 'Nothing happened.';
    $db->attempt(function () use ($db, $userid, $ids, $work, &$said) {
        foreach ($ids as $id) {                 // always the lower number first, so two players cannot wait for each other
            $rows[$id] = $db->row('SELECT * FROM `v4_motor_garage` WHERE `userid` = ? FOR UPDATE', [$id]);
        }
        foreach ($ids as $id) {
            $users[$id] = $db->row('SELECT `userid`, `username`, `level`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        }
        if ((int)$users[$userid]['jail'] > 0 || (int)$users[$userid]['hospital'] > 0) {
            $said = 'You are in no position to do that.';
            return false;
        }
        $said = $work($rows[$userid], $users[$userid]);
        return is_array($said);
    });
    return $said;
}

/** One of the player's cars, free to be worked on; or a sentence saying why not. For use inside motors_do(). */
function motors_car(int $userid, int $id): array|string
{
    global $db;
    $car = $db->row('SELECT * FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ? FOR UPDATE', [$id, $userid]);
    if ($car === null) {
        return 'That car is not in your lock-up.';
    }
    if ((int)$car['duel'] > 0) {
        return 'That car is entered in a race. It stays as it is until the race is run or called off.';
    }
    return chase_has($id) ? 'That car has the police behind it at this moment. Lose them first.' : $car;
}

/**
 * Put a new car in a lock-up: perfect, cold and with its papers. The number of the car, or a sentence saying why not.
 * To be called inside motors_do()'s transaction (the garage row is locked there); whoever calls it takes the money.
 */
function motors_new(int $userid, string $model, string $paint, string $trim): int|string
{
    global $db;
    if (!motors_modern($model)) {
        return 'Nobody sells those new.';
    }
    if (!isset(MCC_MOTORS_PAINTS[$paint], motors_trims($model)[$trim])) {
        return 'Choose a colour from the card.';
    }
    motors_garage($userid);
    $bays = (int)$db->value('SELECT `bays` FROM `v4_motor_garage` WHERE `userid` = ? FOR UPDATE', [$userid]) + patron_extra($userid, 'bay');
    if ((int)$db->value('SELECT COUNT(*) FROM `v4_motor_cars` WHERE `userid` = ?', [$userid]) >= $bays) {
        return 'Your lock-up is full. Sell a car, strip one, or rent another bay.';
    }
    return (int)$db->insert('v4_motor_cars', ['userid' => $userid, 'model' => $model, 'paint' => $paint, 'trim' => $trim, 'cond' => 100, 'ceiling' => 100, 'hot_until' => 0, 'papers' => 1, 'taken' => time()]);
}

/** Pick out the car to run in, or none (0). */
function motors_getaway(int $userid, int $id): array|string
{
    global $db;
    return motors_do($userid, function () use ($db, $userid, $id): array|string {
        $car = $id === 0 ? null : $db->row('SELECT * FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ?', [$id, $userid]);
        if ($id !== 0 && $car === null) {
            return 'That car is not in your lock-up.';
        }
        $db->exec('UPDATE `v4_motor_garage` SET `getaway` = ? WHERE `userid` = ?', [$id, $userid]);
        return ['car' => $car];
    });
}

/** What a car is like with the law behind it, in a few words: its best figure and its worst. '' for an ordinary one. */
function motors_run_words(array $car): string
{
    $p = chase_points($car);
    arsort($p);
    $good = ['speed' => 'fast', 'pull' => 'quick away', 'corner' => 'corners well', 'stop' => 'stops well', 'tough' => 'takes a knock'];
    $bad = ['speed' => 'slow', 'pull' => 'slow away', 'corner' => 'corners badly', 'stop' => 'stops badly', 'tough' => 'will not take a knock'];
    $top = (string)array_key_first($p);
    $low = (string)array_key_last($p);
    return implode(', ', array_filter([$p[$top] >= 3 ? $good[$top] : '', $p[$low] <= -3 ? $bad[$low] : '']));
}

function motors_note(array $car): string
{
    return MCC_MOTORS_MODELS[$car['model']][0];
}

/** Try to take a parked car. The array says whether it 'won', and what came of it. */
function motors_lift(int $userid, string $slot, int $city, int $spot, string $model, string $how): array|string
{
    global $db;
    if (!isset(MCC_MOTORS_CHANCE[$how])) {
        return 'Choose how to take it.';
    }
    $bonus = bonus_percent($userid, 'crime_success') + (heat_boon($userid, 's_car') ? 10 : 0);      // a friend who knows where they are left: engine/mods/SoulsDoors.php
    $out = motors_do($userid, function (array $g, array $u) use ($db, $userid, $slot, $city, $spot, $model, $how, $bonus) {
        $now = time();
        $parked = motors_street($userid, (int)$u['location'], (int)$u['level'], $slot)[$spot] ?? null;
        if ($slot !== motors_slot($now)['key'] || $city !== (int)$u['location'] || $parked === null || $parked['model'] !== $model) {
            return 'That car has driven off. The street has changed since you looked.';
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_motor_cars` WHERE `userid` = ?', [$userid]) >= (int)$g['bays'] + patron_extra($userid, 'bay')) {
            return 'Your lock-up is full. Sell a car, strip one, or rent another bay.';
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_motor_jobs` WHERE `userid` = ? AND `day` = ?', [$userid, date('Y-m-d', $now)]) >= MCC_MOTORS_JOBS_A_DAY) {
            return 'You have been seen around too many cars today. Leave it until tomorrow.';
        }
        $class = MCC_MOTORS_MODELS[$model][1];
        $won = random_int(1, 100) <= motors_chance($parked, $how, (int)$u['level'], $bonus);
        if ($db->exec('INSERT IGNORE INTO `v4_motor_jobs` (`userid`, `slot`, `city`, `spot`, `day`, `won`) VALUES (?, ?, ?, ?, ?, ?)', [$userid, $slot, $city, $spot, date('Y-m-d', $now), (int)$won]) !== 1) {
            return 'You have already tried that one.';
        }
        if (!bar_spend($userid, 'brave', MCC_MOTORS_BRAVE[$how][$class])) {
            return 'You do not have the brave for that.';
        }
        if (!$won) {
            $jail = 0;
            if (random_int(1, 100) <= MCC_MOTORS_JAIL_CHANCE) {
                $jail = arrest_minutes(MCC_MOTORS_JAIL + 4 * $class, $userid);
                $db->exec('UPDATE `users` SET `jail` = ?, `jail_reason` = ? WHERE `userid` = ?', [$jail, 'Caught in the front seat of a ' . MCC_MOTORS_MODELS[$model][0], $userid]);
            }
            return ['won' => false, 'jail' => $jail, 'parked' => $parked, 'how' => $how];
        }
        $cond = $how === 'quick' ? max(MCC_MOTORS_MIN_COND, $parked['cond'] - random_int(8, 18)) : $parked['cond'];
        $id = $db->insert('v4_motor_cars', array_intersect_key($parked, MCC_MOTORS_LOOKS) + ['userid' => $userid, 'model' => $model, 'paint' => $parked['paint'], 'cond' => $cond, 'ceiling' => 100, 'hot_until' => $now + MCC_MOTORS_HOT_HOURS * 3600, 'taken' => $now]);
        $exp = (int)pace_apply(max(20, intdiv(MCC_MOTORS_MODELS[$model][3], 100)), $userid);
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
        progress_add($userid, 'cars_stolen');
        return ['won' => true, 'jail' => 0, 'parked' => $parked, 'how' => $how, 'car' => $id, 'cond' => $cond, 'exp' => $exp];
    });
    if (is_array($out)) {
        heat_add($userid, $out['won'] ? 10 : 6, $out['won'] ? 'took a car' : 'were seen at a car that was not yours');
    }
    return $out;
}

/** A line for how a try went: 'won', 'no' or 'cell', then how it was made. */
function motors_said(string $went, string $how, string $model): string
{
    $lines = (motors_modern($model) ? MCC_MOTORS_SAID_NOW : MCC_MOTORS_SAID)["{$went} {$how}"];
    return $lines[random_int(0, count($lines) - 1)];
}

/** Why a car may not go yet, or null: the showroom may still be owed for it. $to is 'money' or 'parts'. */
function motors_tied(int $id, string $to): ?string
{
    return function_exists('showroom_ties') ? showroom_ties($id, $to) : null;
}

/** Take a car off the books, here and at the showroom. For use inside motors_do(). */
function motors_gone(int $id): void
{
    global $db;
    $db->exec('DELETE FROM `v4_motor_cars` WHERE `id` = ?', [$id]);
    if (function_exists('showroom_gone')) {
        showroom_gone($id);
    }
}

/** Sell to the fence. $quoted is the price the player was shown: he does not pay less without asking. */
function motors_sell(int $userid, int $id, int $quoted): array|string
{
    global $db;
    return motors_do($userid, function () use ($db, $userid, $id, $quoted) {
        $car = motors_car($userid, $id);
        if (is_string($car)) {
            return $car;
        }
        if (($why = motors_tied($id, 'money')) !== null) {
            return $why;
        }
        $price = motors_price($car);
        if ($price < $quoted) {
            return 'The fence has changed his mind. It is ' . money_formatter($price) . ' now.';
        }
        motors_gone($id);
        if ($price > 0) {
            $db->exec('UPDATE `users` SET `money` = `money` + ? WHERE `userid` = ?', [$price, $userid]);
            ledger_add($userid, 'money', $price, 'sold a ' . motors_note($car));
        }
        return ['car' => $car, 'price' => $price];
    });
}

function motors_strip(int $userid, int $id): array|string
{
    global $db;
    return motors_do($userid, function () use ($db, $userid, $id) {
        $car = motors_car($userid, $id);
        if (is_string($car)) {
            return $car;
        }
        if (($why = motors_tied($id, 'parts')) !== null) {
            return $why;
        }
        $parts = motors_strip_parts($car);
        motors_gone($id);
        $db->exec('UPDATE `v4_motor_garage` SET `parts` = `parts` + ? WHERE `userid` = ?', [$parts, $userid]);
        return ['car' => $car, 'parts' => $parts];
    });
}

/** Take cash and parts together. For use inside motors_do(). */
function motors_pay(int $userid, int $money, int $parts, string $note): bool
{
    global $db;
    return ($parts === 0 || $db->exec('UPDATE `v4_motor_garage` SET `parts` = `parts` - ? WHERE `userid` = ? AND `parts` >= ?', [$parts, $userid, $parts]) === 1)
        && motors_take($userid, $money, $note);
}

/** wallet_take(), with a line in the ledger that says what for. */
function motors_take(int $userid, int $amount, string $note): bool
{
    global $db;
    if ($db->exec('UPDATE `users` SET `money` = `money` - ? WHERE `userid` = ? AND `money` >= ?', [$amount, $userid, $amount]) !== 1) {
        return $amount === 0;
    }
    ledger_add($userid, 'money', -$amount, $note);
    return true;
}

function motors_give(int $userid, int $amount, string $note): void
{
    global $db;
    if ($amount > 0 && $db->exec('UPDATE `users` SET `money` = `money` + ? WHERE `userid` = ?', [$amount, $userid]) === 1) {
        ledger_add($userid, 'money', $amount, $note);
    }
}

function motors_fit(int $userid, int $id, string $part, string $option): array|string
{
    global $db;
    if (!isset(MCC_MOTORS_FITTINGS[$part]['options'][$option])) {
        return 'Nobody makes that.';
    }
    return motors_do($userid, function () use ($db, $userid, $id, $part, $option) {
        $car = motors_car($userid, $id);
        if (is_string($car)) {
            return $car;
        }
        if ($car[$part] === $option) {
            return 'That is already on the car.';
        }
        if (!isset(motors_fittings($car['model'])[$part]['options'][$option])) {
            return motors_modern($car['model']) ? 'Nothing of the sort will bolt on to that.' : 'It was built before any of that. Leave it its manners.';
        }
        $cost = $option === 'stock' ? ['money' => 0, 'parts' => 0] : motors_fit_cost($car);
        if (!motors_pay($userid, $cost['money'], $cost['parts'], 'fitted out a ' . motors_note($car))) {
            return "That takes {$cost['parts']} parts and " . money_formatter($cost['money']) . '. You are short.';
        }
        $db->exec("UPDATE `v4_motor_cars` SET `{$part}` = ? WHERE `id` = ?", [$option, $id]);      // $part is a key of MCC_MOTORS_FITTINGS
        return ['car' => $car] + $cost;
    });
}

function motors_paint(int $userid, int $id, string $paint, string $trim): array|string
{
    global $db;
    if (!isset(MCC_MOTORS_PAINTS[$paint], MCC_MOTORS_TRIMS[$trim])) {
        return 'Choose a colour from the card.';
    }
    return motors_do($userid, function () use ($db, $userid, $id, $paint, $trim) {
        $car = motors_car($userid, $id);
        if (is_string($car)) {
            return $car;
        }
        if (!isset(motors_trims($car['model'])[$trim])) {
            return 'They will not wrap a classic. They were quite short about it.';
        }
        if ($car['paint'] === $paint && $car['trim'] === $trim) {
            return 'It looks like that already.';
        }
        $cost = motors_paint_cost($car);
        if (!motors_pay($userid, $cost, MCC_MOTORS_PAINT_PARTS, 'painted a ' . motors_note($car))) {
            return 'A respray takes ' . MCC_MOTORS_PAINT_PARTS . ' part and ' . money_formatter($cost) . '. You are short.';
        }
        $hot = $car['paint'] === $paint ? (int)$car['hot_until'] : 0;            // a coat of the same colour fools nobody
        $db->exec('UPDATE `v4_motor_cars` SET `paint` = ?, `trim` = ?, `hot_until` = ? WHERE `id` = ?', [$paint, $trim, $hot, $id]);
        return ['car' => $car, 'money' => $cost, 'cooled' => (int)$car['hot_until'] > time() && $hot === 0];
    });
}

/** What a change of glass, wheels or lamps costs on this car. */
function motors_look_cost(array $car, string $what): int
{
    return (int)round(MCC_MODERN_CARS[$car['model']][4] * MCC_MOTORS_LOOKS[$what][1] / 100);
}

/** Dress a modern car: $want is any of 'tint', 'rims' and 'glow'. What is on it already costs nothing, and nor does going back to how it came. */
function motors_dress(int $userid, int $id, array $want): array|string
{
    global $db;
    $want = array_intersect_key($want, MCC_MOTORS_LOOKS);
    foreach ($want as $what => $option) {
        if (!is_string($option) || !isset(motors_look_card($what)[$option])) {
            return 'They do not stock that.';
        }
    }
    return motors_do($userid, function () use ($db, $userid, $id, $want): array|string {
        $car = motors_car($userid, $id);
        if (is_string($car)) {
            return $car;
        }
        if (!motors_modern($car['model'])) {
            return 'Not on a classic. There are people who would find out.';
        }
        $new = array_filter($want, fn (string $o, string $what): bool => $car[$what] !== $o, ARRAY_FILTER_USE_BOTH);
        if (!$new) {
            return 'It looks like that already.';
        }
        $cost = 0;
        foreach ($new as $what => $o) {
            $cost += $o === array_key_first(motors_look_card($what)) ? 0 : motors_look_cost($car, $what);
        }
        if (!motors_take($userid, $cost, 'dressed up a ' . motors_note($car))) {
            return 'That comes to ' . money_formatter($cost) . '. You are short.';
        }
        $db->exec('UPDATE `v4_motor_cars` SET `' . implode('` = ?, `', array_keys($new)) . '` = ? WHERE `id` = ?', [...array_values($new), $id]);      // the keys are those of MCC_MOTORS_LOOKS
        return ['car' => $new + $car, 'money' => $cost, 'new' => $new];
    });
}

function motors_repair(int $userid, int $id): array|string
{
    global $db;
    return motors_do($userid, function () use ($db, $userid, $id) {
        $car = motors_car($userid, $id);
        if (is_string($car)) {
            return $car;
        }
        $cost = motors_repair_cost($car);
        if ($cost === 0) {
            return 'It is as good as it will ever be.';
        }
        if (!motors_take($userid, $cost, 'mended a ' . motors_note($car))) {
            return 'The mechanic wants ' . money_formatter($cost) . '. You are short.';
        }
        $db->exec('UPDATE `v4_motor_cars` SET `cond` = `ceiling` WHERE `id` = ?', [$id]);
        return ['car' => $car, 'money' => $cost, 'cond' => (int)$car['ceiling']];
    });
}

/** Rent one more bay, for good. $have is the number the player saw, so the same press sent twice buys one. */
function motors_bay(int $userid, int $have): array|string
{
    global $db;
    return motors_do($userid, function (array $g) use ($db, $userid, $have) {
        $next = (int)$g['bays'] + 1;
        if ($have !== (int)$g['bays'] || !isset(MCC_MOTORS_BAY_PRICE[$next])) {
            return isset(MCC_MOTORS_BAY_PRICE[$next]) ? 'You have that bay already.' : 'There are no more bays to rent.';
        }
        if (!motors_take($userid, MCC_MOTORS_BAY_PRICE[$next], "lock-up bay {$next}")) {
            return 'The landlord wants ' . money_formatter(MCC_MOTORS_BAY_PRICE[$next]) . ' up front. You are short.';
        }
        $db->exec('UPDATE `v4_motor_garage` SET `bays` = ? WHERE `userid` = ?', [$next, $userid]);
        return ['money' => MCC_MOTORS_BAY_PRICE[$next], 'bays' => $next];
    });
}

// ---------------------------------------------------------------- courses and races

/** The four courses of a day, the same for everybody: [1 => course, ...]. */
function motors_courses(?string $day = null): array
{
    $day ??= date('Y-m-d');
    return once("motors_courses_{$day}", function () use ($day) {
        $r = motors_random("day|{$day}");
        $themes = array_keys(MCC_MOTORS_COURSES);
        for ($i = count($themes) - 1; $i > 0; $i--) {
            $j = $r(0, $i);
            [$themes[$i], $themes[$j]] = [$themes[$j], $themes[$i]];
        }
        $rain = $r(1, 100) <= 30;
        $who = $r(0, count(MCC_MOTORS_RIVALS) - 1);
        $out = [];
        foreach ([1, 2, 2, 3] as $i => $grade) {
            $theme = $themes[$i];
            $others = array_values(array_diff($themes, [$theme]));
            $roads = [$theme, $theme, $others[$r(0, 3)], $others[$r(0, 3)], $r(1, 100) <= 45 ? $theme : $others[$r(0, 3)]];
            for ($k = 4; $k > 0; $k--) {
                $j = $r(0, $k);
                [$roads[$k], $roads[$j]] = [$roads[$j], $roads[$k]];
            }
            $par = [];
            foreach ($roads as $road) {
                $par[] = $r(14, 24);
            }
            $rivals = [];
            for ($k = 0; $k < 3; $k++) {        // steps of 3 through a list of 10 never bring the same driver twice in one race
                $rivals[] = MCC_MOTORS_RIVALS[($who + $i * 7 + $k * 3) % count(MCC_MOTORS_RIVALS)];
            }
            $out[$i + 1] = ['day' => $day, 'no' => $i + 1, 'name' => MCC_MOTORS_COURSES[$theme][$r(0, 2)], 'theme' => $theme, 'grade' => $grade, 'roads' => $roads, 'par' => $par,
                'grit' => $r(1, 3), 'rain' => $rain, 'cut' => array_keys(MCC_MOTORS_CUTS)[$r(0, count(MCC_MOTORS_CUTS) - 1)], 'cut_at' => $r(1, 4), 'rivals' => $rivals, 'seed' => $r(1, 1000000)];
        }
        return $out;
    });
}

/** The chance of getting through the shortcut, in percent. */
function motors_cut_chance(array $course, array $stats): int
{
    [$base, $stat] = MCC_MOTORS_CUTS[$course['cut']];
    return max(15, min(90, $base + ($stat !== null ? (int)round(($stats[$stat] - 50) * 1.2) : 0) - ($course['rain'] ? 8 : 0)));
}

/** A driver on the start line, from a car. */
function motors_entrant(string $name, array $car, string $plan): array
{
    $s = motors_stats($car);
    return ['name' => $name, 'stats' => $s['stats'], 'wear' => $s['wear'], 'tyres' => $car['tyres'], 'cond' => (int)$car['cond'], 'plan' => $plan, 'car' => array_intersect_key($car, array_flip(['model', 'paint', 'trim', 'tyres', 'cond', 'frame', 'tint', 'rims', 'glow']))];
}

function motors_rivals(array $course, int $class): array
{
    $out = [];
    foreach ($course['rivals'] as [$name, $plan, $good]) {
        $stats = array_fill_keys(array_keys(MCC_MOTORS_STATS), 50 + MCC_MOTORS_CLASS_STAT * ($class - 1) + MCC_MOTORS_RIVAL_EDGE[$course['grade']]);
        $stats[$good] += 6;
        $out[] = ['name' => $name, 'stats' => $stats, 'wear' => 100, 'tyres' => 'stock', 'cond' => 90, 'plan' => $plan];
    }
    return $out;
}

/**
 * Run a race. Returns the entrants in the order given, each with 'times' (one for each section, in hundredths of a
 * second), 'total' and 'cut' ('made', 'missed' or ''). A figure of 50 does a section in its par time; each point
 * above or below is worth about half a percent. Whoever comes with times already is left as they are: they ran earlier.
 * Without $luck it is what each would do on an ordinary night, the same every time.
 */
function motors_run(array $course, array $entrants, bool $luck = true): array
{
    foreach ($entrants as $n => $d) {
        if (isset($d['times'])) {
            continue;
        }
        $form = $luck ? random_int(-60, 60) / 10 : 0;            // some nights are better than others
        $gone = 0.0;                                            // how much the tyres have given up so far
        $eat = [1 => 1.0, 3.2, 6.0][$course['grit']] * $d['wear'] / 100 * ['hard' => 1.6, 'save' => 0.5, 'cut' => 1.0][$d['plan']];
        $times = [];
        $cut = '';
        foreach ($course['roads'] as $i => $road) {
            $v = 50 + ($d['stats'][MCC_MOTORS_ROADS[$road][1]] - 50) * MCC_MOTORS_MACHINE;
            $v = $v * (0.85 + 0.15 * $d['cond'] / 100) + $form + ($luck ? random_int(-80, 80) / 10 : 0) - $gone;
            if ($course['rain'] && in_array($road, ['bends', 'hairpins'], true)) {
                $v -= ['soft' => 1, 'season' => 2, 'runflat' => 11, 'hard' => 14, 'slicks' => 18][$d['tyres']] ?? 8;
            }
            $v += $i < 2 ? ['hard' => 11, 'save' => -2, 'cut' => 0][$d['plan']] : 0;
            $t = $course['par'][$i] * 10000 / (75 + max(5.0, $v) / 2);
            if ($d['plan'] === 'cut' && $i === $course['cut_at']) {
                $chance = motors_cut_chance($course, $d['stats']);
                $cut = $luck ? (random_int(1, 100) <= $chance ? 'made' : 'missed') : '';
                $t *= $luck ? ($cut === 'made' ? 0.80 : 1.28) : (0.80 * $chance + 1.28 * (100 - $chance)) / 100;
            }
            $times[] = (int)round($t);
            $gone += $eat;
        }
        $entrants[$n] += ['times' => $times, 'total' => array_sum($times), 'cut' => $cut];
    }
    return $entrants;
}

/**
 * A player's run from earlier today for the start line, in each of these classes: [class => ['id', 'userid', 'username',
 * 'total', 'run' => its row from motors_keep(), 'spot' => which regular stands aside]]. Only a run in the same weather,
 * and only one as quick as that regular would be, whoever posted it: a friend's slow time never gets on the line. Which
 * of them it is differs from player to player, and nobody chooses.
 */
function motors_real(int $userid, array $course, array $classes): array
{
    global $db;
    $sql = $args = $usual = [];
    foreach ($classes as $class) {
        $usual[$class] = array_column(motors_run($course, motors_rivals($course, $class), false), 'total');
        $near = [];
        array_push($args, $userid, $userid, $userid, $course['day'], $course['no'], (int)$course['rain'], $class);
        foreach ($usual[$class] as $t) {
            $near[] = '`r`.`total` BETWEEN ? AND ?';
            array_push($args, (int)ceil($t * (1 - MCC_MOTORS_REAL_NEAR[0] / 100)), (int)floor($t * (1 + MCC_MOTORS_REAL_NEAR[1] / 100)));
        }
        $args[] = $userid;
        $sql[] = "(SELECT `r`.`id` FROM `v4_motor_races` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` > 0
            WHERE `r`.`userid` <> ? AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = `r`.`userid` AND `bl_ADDED` = ?)
            AND `r`.`day` = ? AND `r`.`course` = ? AND `r`.`rain` = ? AND `r`.`class` = ? AND (" . implode(' OR ', $near) . ') ORDER BY CRC32(CONCAT(`r`.`id`, ?)), `r`.`id` LIMIT 1)';
    }
    $out = [];
    foreach ($sql ? $db->all('SELECT `r`.`id`, `r`.`userid`, `r`.`class`, `r`.`total`, `r`.`run`, `u`.`username` FROM `v4_motor_races` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
        INNER JOIN (' . implode(' UNION ALL ', $sql) . ') AS `one` ON `one`.`id` = `r`.`id`', $args) : [] as $r) {
        $run = motors_own_row((string)$r['run']);
        if ($run === null) {
            continue;
        }
        $class = (int)$r['class'];
        $off = array_map(fn (int $t): int => abs($t - (int)$r['total']), $usual[$class]);
        $out[$class] = ['id' => (int)$r['id'], 'userid' => (int)$r['userid'], 'username' => $r['username'], 'total' => (int)$r['total'], 'run' => $run, 'spot' => (int)array_search(min($off), $off, true)];
    }
    return $out;
}

/** The driver's own line out of what motors_keep() wrote, or null. */
function motors_own_row(string $run): ?array
{
    foreach (json_decode($run, true)['rows'] ?? [] as $row) {
        if ((int)$row[4] === 1 && count($row[1]) === 5 && isset(MCC_MOTORS_MODELS[$row[5]['model'] ?? ''])) {
            return $row;
        }
    }
    return null;
}

/** The best time of a day at a course in each class, in this weather: [class => ['id', 'userid', 'username', 'total', 'run' => as above], ...]. */
function motors_best(array $course): array
{
    global $db;
    $out = [];
    $at = [$course['day'], $course['no'], (int)$course['rain']];
    foreach ($db->all('SELECT `r`.`id`, `r`.`userid`, `r`.`class`, `r`.`total`, `r`.`run`, `u`.`username` FROM `v4_motor_races` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
        INNER JOIN (SELECT `class`, MIN(`total`) AS `total` FROM `v4_motor_races` WHERE `day` = ? AND `course` = ? AND `rain` = ? AND `class` > 0 GROUP BY `class`) AS `b` ON `b`.`class` = `r`.`class` AND `b`.`total` = `r`.`total`
        WHERE `r`.`day` = ? AND `r`.`course` = ? AND `r`.`rain` = ? ORDER BY `r`.`class`, `r`.`id`', [...$at, ...$at]) as $r) {
        $run = motors_own_row((string)$r['run']);
        if ($run !== null) {
            $out[(int)$r['class']] ??= ['id' => (int)$r['id'], 'userid' => (int)$r['userid'], 'username' => $r['username'], 'total' => (int)$r['total'], 'run' => $run];
        }
    }
    return $out;
}

/** Tell a driver that a time of theirs has been beaten. Once for each run, however many beat it, and not at all if they have asked to be left alone. */
function motors_beaten(array $run, string $by, int $by_id, int $total, array $course, string $car): bool
{
    global $db;
    if ($db->exec('UPDATE `v4_motor_races` SET `told` = 1 WHERE `id` = ? AND `told` = 0', [$run['id']]) !== 1 || (int)$db->value('SELECT `hush` FROM `v4_motor_garage` WHERE `userid` = ?', [$run['userid']], 0) === 1) {
        return false;
    }
    event_add($run['userid'], "<a href='viewuser.php?u={$by_id}'>" . e($by) . '</a> beat your time at ' . e($course['name']) . ' by ' . number_format(($run['total'] - $total) / 100, 2) . ' seconds, in a ' . e($car)
        . ". <a href='motors.php?v=race&amp;no={$course['no']}'>Today's times</a>");
    return true;
}

/** Hear about it when a time is beaten, or not. */
function motors_hush(int $userid, bool $hush): array|string
{
    global $db;
    return motors_do($userid, function () use ($db, $userid, $hush): array {
        $db->exec('UPDATE `v4_motor_garage` SET `hush` = ? WHERE `userid` = ?', [(int)$hush, $userid]);
        return ['hush' => $hush];
    });
}

/** A time in hundredths of a second, as 1:42.10. */
function motors_time(int $total): string
{
    return intdiv($total, 6000) . ':' . sprintf('%05.2f', ($total % 6000) / 100);
}

/** What a race takes out of a car: points of condition, and points of the best it can be mended to. */
function motors_race_wear(array $course, array $car, array $ran): array
{
    $stats = motors_stats($car)['stats'];
    $w = random_int(4, 7) + ($ran['plan'] === 'hard' ? 2 : 0) + ($ran['cut'] === 'missed' ? 8 : 0);
    $w += (int)round(count(array_keys($course['roads'], 'cobbles', true)) * max(0, 60 - $stats['tough']) / 15);
    $double = $car['engine'] === 'blown' ? 2 : 1;
    return ['cond' => $w * $double, 'ceiling' => $double];
}

/** Wear a car after a race. For use inside motors_do(). */
function motors_wear(array $car, array $wear): void
{
    global $db;
    $ceiling = max(MCC_MOTORS_MIN_COND, (int)$car['ceiling'] - $wear['ceiling']);
    $db->exec('UPDATE `v4_motor_cars` SET `ceiling` = ?, `cond` = ?, `duel` = 0 WHERE `id` = ?', [$ceiling, min($ceiling, max(0, (int)$car['cond'] - $wear['cond'])), $car['id']]);
}

/** What is kept of a race so it can be shown again: names, times, who took the shortcut, and the number of a player who ran it earlier. */
function motors_keep(array $course, array $ran, int $you): string
{
    $rows = [];
    foreach ($ran as $i => $d) {
        $rows[] = [mb_convert_encoding($d['name'], 'UTF-8', 'ISO-8859-1'), $d['times'], $d['cut'], $d['plan'], $i === $you ? 1 : 0, $d['car'] ?? null, $d['user'] ?? 0];
    }
    return (string)json_encode(['day' => $course['day'], 'no' => $course['no'], 'rows' => $rows]);
}

/** Where a driver came, 1 for first. */
function motors_place(array $ran, int $n): int
{
    return 1 + count(array_filter($ran, fn ($d) => $d['total'] < $ran[$n]['total']));
}

function motors_rate(int $rating, int $against, float $score, int $k): int
{
    return (int)round($k * ($score - 1 / (1 + 10 ** (($against - $rating) / 400))));
}

/** Race one of today's courses, against the regulars and whoever has been before you. Each course once a day. */
function motors_race(int $userid, string $day, int $no, int $car_id, string $plan): array|string
{
    global $db;
    if (!isset(MCC_MOTORS_PLANS[$plan])) {
        return 'Pick a plan first.';
    }
    $out = motors_do($userid, function (array $g, array $u) use ($db, $userid, $day, $no, $car_id, $plan) {
        $course = $day === date('Y-m-d') ? (motors_courses($day)[$no] ?? null) : null;
        if ($course === null) {
            return 'That course was yesterday. Tonight\'s are up now.';
        }
        if (weather_course_shut($course, weather_city_of($userid)) !== '') {
            return $course['grade'] === 3 ? 'They only run that one after dark.' : 'They only run that one by daylight.';
        }
        $course = weather_course($course, weather_city_of($userid));
        $car = motors_car($userid, $car_id);
        if (is_string($car)) {
            return $car;
        }
        if ((int)$car['cond'] < MCC_MOTORS_MIN_COND) {
            return 'That car will not make the start line. Mend it first.';
        }
        $class = MCC_MOTORS_MODELS[$car['model']][1];
        $fee = MCC_MOTORS_FEE[$class];
        $field = motors_rivals($course, $class);
        $real = motors_real($userid, $course, [$class])[$class] ?? null;
        if ($real !== null) {
            [, $times, $cut, $their, , $in] = $real['run'];
            $field[$real['spot']] = ['name' => $real['username'], 'plan' => $their, 'car' => $in, 'user' => $real['userid'], 'times' => $times, 'total' => $real['total'], 'cut' => $cut];
        }
        $best = motors_best($course)[$class] ?? null;
        $ran = motors_run($course, array_merge([motors_entrant('You', $car, $plan)], $field));
        $place = motors_place($ran, 0);
        $paid = $place === 1 ? $fee * MCC_MOTORS_PURSE[$course['grade']] : ($place === 2 ? $fee * 2 : 0);
        $points = MCC_MOTORS_POINTS[$place] + ($place === 1 ? $course['grade'] : 0);
        if ($db->exec('INSERT IGNORE INTO `v4_motor_races` (`userid`, `day`, `course`, `week`, `place`, `points`, `paid`, `run`, `at`, `class`, `rain`, `total`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$userid, $day, $no, turf_week(), $place, $points, $paid, motors_keep($course, $ran, 0), time(), $class, (int)$course['rain'], $ran[0]['total']]) !== 1) {
            return 'You have run that course today. They only give you the one start.';
        }
        $id = (int)$db->prepared_insert_id;
        if (!motors_take($userid, $fee, 'race entry')) {
            return 'It costs ' . money_formatter($fee) . ' to start. You are short.';
        }
        motors_give($userid, $paid, $place === 1 ? 'won at ' . $course['name'] : 'second at ' . $course['name']);
        $wear = motors_race_wear($course, $car, $ran[0]);
        motors_wear($car, $wear);
        $rate = motors_rate((int)$g['rating'], MCC_MOTORS_RIVAL_RATING[$course['grade']], (4 - $place) / 3, 24);
        $db->exec('UPDATE `v4_motor_garage` SET `rating` = GREATEST(100, `rating` + ?), `races` = `races` + 1, `wins` = `wins` + ? WHERE `userid` = ?', [$rate, (int)($place === 1), $userid]);
        $exp = (int)pace_apply($place === 1 ? 20 * $class : ($place === 2 ? 8 * $class : 0), $userid);
        if ($exp > 0) {
            $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
        }
        if ($place === 1) {
            progress_add($userid, 'races_won');
        }
        return ['id' => $id, 'course' => $course, 'ran' => $ran, 'place' => $place, 'paid' => $paid, 'fee' => $fee, 'points' => $points, 'rate' => $rate, 'exp' => $exp, 'wear' => $wear['cond'],
            'real' => $real, 'best' => $best, 'class' => $class, 'car' => motors_note($car), 'who' => $u['username']];
    });
    if (is_array($out)) {
        // the others' rows are touched only now, with nothing of anybody's held
        $mine = $out['ran'][0]['total'];
        if ($out['real'] !== null) {
            $db->exec('UPDATE `v4_motor_races` SET `met` = `met` + 1, `held` = `held` + ? WHERE `id` = ?', [(int)($out['real']['total'] < $mine), $out['real']['id']]);
        }
        foreach (array_filter([$out['real'], $out['best']], fn (?array $r): bool => $r !== null && $r['total'] > $mine) as $r) {
            motors_beaten($r, $out['who'], $userid, $mine, $out['course'], $out['car']);
        }
        heat_add($userid, 5, 'raced through the streets');
    }
    return $out;
}

// ---------------------------------------------------------------- challenges between two players

function motors_stake_max(int $level_a, int $level_b): int
{
    return MCC_MOTORS_STAKE_PER_LEVEL * max(1, min($level_a, $level_b));
}

/** Challenge another player, or anybody (no name). The stake leaves the challenger now and is held until the race, a refusal or the deadline. */
function motors_challenge(int $userid, string $name, string $day, int $no, int $car_id, string $plan, int $stake): array|string
{
    global $db;
    if (!isset(MCC_MOTORS_PLANS[$plan])) {
        return 'Pick a plan first.';
    }
    $to = $name === '' ? ['userid' => 0, 'username' => '', 'level' => PHP_INT_MAX] : $db->row('SELECT `userid`, `username`, `level` FROM `users` WHERE `username` = ? AND (`user_level` > 0 OR EXISTS (SELECT 1 FROM `v4_residents` AS `r` INNER JOIN `v4_motor_cars` AS `c` ON `c`.`userid` = `r`.`userid` WHERE `r`.`userid` = `users`.`userid` AND `r`.`state` = 1))', [$name]);
    if ($to === null) {
        return 'Nobody of that name drives here.';
    }
    if ((int)$to['userid'] === $userid) {
        return 'You would only be letting yourself down.';
    }
    $done = motors_do($userid, function (array $g, array $u) use ($db, $userid, $to, $name, $day, $no, $car_id, $plan, $stake) {
        if (($not = talk_blocks($userid, (int)$to['userid'])) !== null) {
            return $not;
        }
        if ($day !== date('Y-m-d') || !isset(motors_courses($day)[$no])) {
            return 'That course was yesterday. Tonight\'s are up now.';
        }
        $max = motors_stake_max((int)$u['level'], (int)$to['level']);
        if ($stake < MCC_MOTORS_STAKE_MIN || $stake > $max) {
            return ($name === '' ? 'You' : 'You two') . ' can race for anything from ' . money_formatter(MCC_MOTORS_STAKE_MIN) . ' to ' . money_formatter($max) . '.';
        }
        $open = $db->all("SELECT `to_user` FROM `v4_motor_duels` WHERE `from_user` = ? AND `status` = 'open'", [$userid]);
        if (count($open) >= MCC_MOTORS_DUELS_OUT || in_array((int)$to['userid'], array_map('intval', array_column($open, 'to_user')), true)) {
            return count($open) >= MCC_MOTORS_DUELS_OUT ? 'You have ' . MCC_MOTORS_DUELS_OUT . ' challenges out already. Let somebody answer.' : ($name === '' ? 'You have one up for anybody already.' : 'They have one from you already. Let them answer it.');
        }
        $car = motors_car($userid, $car_id);
        if (is_string($car)) {
            return $car;
        }
        if ((int)$car['cond'] < MCC_MOTORS_MIN_COND) {
            return 'That car will not make the start line. Mend it first.';
        }
        if (!motors_take($userid, $stake, 'stake held for a race')) {
            return 'You do not have ' . money_formatter($stake) . ' to put up.';
        }
        $id = $db->insert('v4_motor_duels', ['from_user' => $userid, 'to_user' => (int)$to['userid'], 'day' => $day, 'course' => $no, 'stake' => $stake, 'car' => $car_id, 'plan' => $plan, 'expires' => time() + MCC_MOTORS_DUEL_HOURS * 3600]);
        $db->exec('UPDATE `v4_motor_cars` SET `duel` = ? WHERE `id` = ?', [$id, $car_id]);
        return ['id' => $id, 'to' => $to['username'], 'stake' => $stake, 'who' => $u['username']];
    });
    if (is_array($done) && $name !== '') {
        event_add((int)$to['userid'], '<a href="viewuser.php?u=' . $userid . '">' . e($done['who']) . '</a> wants to race you for ' . money_formatter($stake) . '. <a href="motors.php?v=race&amp;duel=' . $done['id'] . '">See the course</a>');
    }
    return $done;
}

/**
 * Challenges to anybody that this player could take: not their own, not above what the two may race for, and not from somebody one of them has blocked.
 * Players' come first; then residents', nearest in level, which are for small stakes and for one race a day (ResidentRaces.php).
 */
function motors_open(int $userid, int $level): array
{
    global $db;
    $open = $db->all("SELECT `d`.*, `u`.`username` AS `from_name`, `u`.`level`, `u`.`user_level` = 0 AS `resident` FROM `v4_motor_duels` AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`from_user`
        WHERE `d`.`to_user` = 0 AND `d`.`status` = 'open' AND `d`.`expires` > ? AND `d`.`from_user` <> ? AND `d`.`stake` <= IF(`u`.`user_level` = 0, ?, ?)
            AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE (`bl_ADDER` = ? AND `bl_ADDED` = `d`.`from_user`)) AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = `d`.`from_user` AND `bl_ADDED` = ?)
        ORDER BY `u`.`user_level` = 0, IF(`u`.`user_level` = 0, ABS(CAST(`u`.`level` AS SIGNED) - ?), 0), `d`.`id` DESC LIMIT " . MCC_MOTORS_OPEN_SHOWN, [time(), $userid, resident_race_most($level), motors_stake_max($level, PHP_INT_MAX), $userid, $userid, $level]);
    $players = array_values(array_filter($open, fn (array $d): bool => (int)$d['resident'] === 0));
    return count($players) === count($open) || resident_raced($userid) ? $players : array_slice($open, 0, count($players) + MCC_RESIDENT_WALL_SHOWN);
}

/** Give the stake back and free the car. $as is what became of it. For use with the challenger's rows locked. */
function motors_return(array $duel, string $as): bool
{
    global $db;
    if ($db->exec("UPDATE `v4_motor_duels` SET `status` = ?, `closed` = ? WHERE `id` = ? AND `status` = 'open'", [$as, time(), $duel['id']]) !== 1) {
        return false;
    }
    motors_give((int)$duel['from_user'], (int)$duel['stake'], 'stake returned');
    $db->exec('UPDATE `v4_motor_cars` SET `duel` = 0 WHERE `id` = ? AND `duel` = ?', [$duel['car'], $duel['id']]);
    return true;
}

/** Call off your own challenge, or refuse one made to you. */
function motors_decline(int $userid, int $id): array|string
{
    global $db;
    $d = $db->row('SELECT * FROM `v4_motor_duels` WHERE `id` = ? AND (`from_user` = ? OR `to_user` = ?)', [$id, $userid, $userid]);
    if ($d === null) {
        return 'There is no such challenge.';
    }
    $mine = (int)$d['from_user'] === $userid;
    $said = motors_do($userid, fn (array $g, array $u) => motors_return($d, $mine ? 'cancelled' : 'refused') ? ['mine' => $mine, 'stake' => (int)$d['stake'], 'who' => $u['username']] : 'That challenge is over.', $mine ? 0 : (int)$d['from_user']);
    if (is_array($said) && !$mine) {
        event_add((int)$d['from_user'], '<a href="viewuser.php?u=' . $userid . '">' . e($said['who']) . '</a> will not race you. Your ' . money_formatter((int)$d['stake']) . ' is back in your pocket.');
    }
    return $said;
}

/** Accept a challenge: the second stake goes in, the race is run, and the winner is paid, all or none of it. */
function motors_accept(int $userid, int $id, int $car_id, string $plan): array|string
{
    global $db;
    if (!isset(MCC_MOTORS_PLANS[$plan])) {
        return 'Pick a plan first.';
    }
    $d = $db->row('SELECT * FROM `v4_motor_duels` WHERE `id` = ? AND (`to_user` = ? OR (`to_user` = 0 AND `from_user` <> ?))', [$id, $userid, $userid]);
    if ($d === null) {
        return 'There is no such challenge.';
    }
    $them = (int)$d['from_user'];
    if ((int)$d['to_user'] === 0 && accounts_shared([$userid, $them]) !== []) {
        return 'The two of you play from the same device or address. The man who holds the money does not like the look of it.';
    }
    if ((int)$d['to_user'] === 0 && (talk_ignores($userid, $them) || talk_ignores($them, $userid))) {
        return 'Not with them.';
    }
    $said = motors_do($userid, function (array $g, array $u) use ($db, $d, $userid, $them, $id, $car_id, $plan) {
        if ($db->value('SELECT `status` FROM `v4_motor_duels` WHERE `id` = ? FOR UPDATE', [$id]) !== 'open' || (int)$d['expires'] <= time()) {
            return 'That challenge is over.';
        }
        $car = motors_car($userid, $car_id);
        if (is_string($car)) {
            return $car;
        }
        if ((int)$car['cond'] < MCC_MOTORS_MIN_COND) {
            return 'That car will not make the start line. Mend it first.';
        }
        $theirs = $db->row('SELECT * FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ? FOR UPDATE', [$d['car'], $them]);
        $other = $db->row('SELECT `u`.`username`, `u`.`level`, `g`.`rating` FROM `users` AS `u` INNER JOIN `v4_motor_garage` AS `g` ON `g`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$them]);
        if ($theirs === null || $other === null) {
            return 'They never turned up.';
        }
        $stake = (int)$d['stake'];
        if (($npc = resident_named($u['username'])) !== resident_named($other['username'])) {          // the player of the two: one race a day with a resident, whoever asked, and for little
            $not = $npc ? resident_race_refusal($them, (int)$other['level'], $stake, true) : resident_race_refusal($userid, (int)$u['level'], $stake, true);
            if ($not !== null) {
                return $not;
            }
        }
        if ((int)$d['to_user'] === 0 && $stake > motors_stake_max((int)$u['level'], PHP_INT_MAX)) {
            return 'That is more than you may race for yet. ' . money_formatter(motors_stake_max((int)$u['level'], PHP_INT_MAX)) . ' is your limit.';
        }
        if (!motors_take($userid, $stake, 'stake held for a race')) {
            return 'You do not have ' . money_formatter($stake) . ' to match it.';
        }
        $course = weather_course(motors_courses($d['day'])[(int)$d['course']], weather_city_of($userid));
        $ran = motors_run($course, [motors_entrant($u['username'], $car, $plan), motors_entrant($other['username'], $theirs, $d['plan'])]);
        $winner = $ran[0]['total'] === $ran[1]['total'] ? 0 : ($ran[0]['total'] < $ran[1]['total'] ? $userid : $them);
        $paid = 2 * $stake - intdiv(2 * $stake * MCC_MOTORS_CUT_PERCENT, 100);
        if ($winner === 0) {
            motors_give($userid, $stake, 'stake returned');
            motors_give($them, $stake, 'stake returned');
        } else {
            motors_give($winner, $paid, 'won a race');
        }
        $wear = motors_race_wear($course, $car, $ran[0]);
        motors_wear($car, $wear);
        motors_wear($theirs, motors_race_wear($course, $theirs, $ran[1]));
        $rate = 0;
        // two friends racing each other all day move their rating once
        $again = (int)$db->value("SELECT COUNT(*) FROM `v4_motor_duels` WHERE `status` = 'done' AND `closed` >= ? AND ((`from_user` = ? AND `to_user` = ?) OR (`from_user` = ? AND `to_user` = ?))", [strtotime('today'), $userid, $them, $them, $userid]);
        if ($again === 0) {
            $rate = motors_rate((int)$g['rating'], (int)$other['rating'], $winner === 0 ? 0.5 : (float)($winner === $userid), 32);
        }
        foreach ([$userid => $rate, $them => -$rate] as $who => $by) {
            $db->exec('UPDATE `v4_motor_garage` SET `rating` = GREATEST(100, `rating` + ?), `races` = `races` + 1, `wins` = `wins` + ? WHERE `userid` = ?', [$by, (int)($winner === $who), $who]);
        }
        $db->exec("UPDATE `v4_motor_duels` SET `status` = 'done', `to_user` = ?, `winner` = ?, `run` = ?, `closed` = ? WHERE `id` = ?", [$userid, $winner, motors_keep($course, $ran, 0), time(), $id]);
        return ['course' => $course, 'ran' => $ran, 'winner' => $winner, 'paid' => $paid, 'stake' => $stake, 'rate' => $rate, 'who' => $u['username'], 'them' => $other['username'], 'wear' => $wear['cond']];
    }, $them);
    if (is_array($said)) {
        // a race against a friend is not counted towards races_won: missions and achievements should not be for sale
        event_add($them, '<a href="viewuser.php?u=' . $userid . '">' . e($said['who']) . '</a> took your challenge at ' . e($said['course']['name']) . '. '
            . ($said['winner'] === $them ? 'You won ' . money_formatter($said['paid']) . '.' : ($said['winner'] === 0 ? 'A dead heat. Stakes returned.' : 'You lost.')) . ' <a href="motors.php?v=race&amp;duel=' . $id . '">Watch the race</a>');
        if (resident_named($said['them']) && !resident_named($said['who'])) {
            resident_race_ran($userid, $them, $said);
        }
        if ($said['winner'] > 0 && $said['stake'] >= 10000) {
            wire_post('money', $said['winner'], 'won ' . money_formatter($said['paid']) . ' in a street race at ' . $said['course']['name']);
        }
    }
    return $said;
}

/** Give back the stakes of challenges nobody answered in time. Called when anybody opens the page, and by the city's clock; each is returned once. */
function motors_expire(?int $now = null): int
{
    global $db;
    $n = 0;
    foreach ($db->all("SELECT * FROM `v4_motor_duels` WHERE `status` = 'open' AND `expires` <= ? ORDER BY `expires` LIMIT 10", [$now ?? time()]) as $d) {
        $done = $db->attempt(function () use ($db, $d) {
            $db->row('SELECT `userid` FROM `v4_motor_garage` WHERE `userid` = ? FOR UPDATE', [$d['from_user']]);      // the same order of locks as motors_do()
            return motors_return($d, 'expired');
        });
        if ($done) {
            event_add((int)$d['from_user'], 'Your challenge went unanswered. Your ' . money_formatter((int)$d['stake']) . ' is back in your pocket.');
            $n++;
        }
    }
    return $n;
}

// ---------------------------------------------------------------- the weekly board

/** The week's best drivers against the regulars. Without the Twelve (Cast.php): these are the places that are paid. */
function motors_board(?string $week = null, int $limit = 10): array
{
    global $db;
    return $db->all('SELECT `r`.`userid`, `u`.`username`, SUM(`r`.`points`) AS `points`, COUNT(*) AS `races`, SUM(`r`.`place` = 1) AS `wins` FROM `v4_motor_races` AS `r`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`week` = ?' . cast_not_sql('`r`.`userid`') . ' GROUP BY `r`.`userid`, `u`.`username`
        ORDER BY `points` DESC, `wins` DESC, `races`, `r`.`userid` LIMIT ' . max(1, min(50, $limit)), [$week ?? turf_week()]);
}

/** Pay the last week that was raced, if it is over and unpaid. The row for each place can only be written once. */
function motors_settle(?int $now = null): int
{
    global $db;
    $now ??= time();
    $week = (string)$db->value('SELECT MAX(`week`) FROM `v4_motor_races` WHERE `week` < ?', [turf_week($now)], '');
    if ($week === '' || $db->value('SELECT `place` FROM `v4_motor_weeks` WHERE `week` = ? LIMIT 1', [$week]) !== null) {
        return 0;
    }
    $paid = [];
    $db->attempt(function () use ($db, $week, $now, &$paid) {
        if ($db->exec('INSERT IGNORE INTO `v4_motor_weeks` (`week`, `place`) VALUES (?, 0)', [$week]) !== 1) {
            return false;                       // somebody else is paying it
        }
        foreach (motors_board($week, count(MCC_MOTORS_PRIZES)) as $i => $d) {
            [$money, $crystals] = MCC_MOTORS_PRIZES[$i + 1];
            if ((int)$d['points'] < MCC_MOTORS_PRIZE_MIN) {
                break;
            }
            $db->insert('v4_motor_weeks', ['week' => $week, 'place' => $i + 1, 'userid' => (int)$d['userid'], 'points' => (int)$d['points'], 'money' => $money, 'crystals' => $crystals]);
            motors_give((int)$d['userid'], $money, 'weekly drivers\' board');
            wallet_give((int)$d['userid'], 'crystals', $crystals);
            $paid[$i + 1] = (int)$d['userid'];
        }
        $db->exec('DELETE FROM `v4_motor_races` WHERE `week` < ?', [date('o-\WW', strtotime('-6 weeks', $now))]);
        $db->exec('DELETE FROM `v4_motor_jobs` WHERE `day` < ?', [date('Y-m-d', $now - 7 * 86400)]);
        return true;
    });
    foreach ($paid as $place => $who) {
        event_add($who, 'You finished ' . motors_nth($place) . ' on last week\'s drivers\' board: ' . money_formatter(MCC_MOTORS_PRIZES[$place][0]) . ' and ' . MCC_MOTORS_PRIZES[$place][1] . ' gold. <a href="motors.php?v=board">The board</a>');
    }
    if (isset($paid[1])) {
        wire_post('event', $paid[1], 'topped the drivers\' board last week');
    }
    return count($paid);
}

/** Time left as js/play.js writes it when it counts down: 1:02:03, or 2:03. */
function motors_clock(int $s): string
{
    $s = max(0, $s);
    return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
}

/** Time left in words, near enough: "7 hours", "20 minutes". */
function motors_ago(int $s): string
{
    [$n, $w] = $s >= 5400 ? [(int)round($s / 3600), 'hour'] : [max(1, intdiv($s, 60)), 'minute'];
    return "{$n} {$w}" . ($n === 1 ? '' : 's');
}

function motors_nth(int $n): string
{
    return [1 => 'first', 'second', 'third', 'last'][$n] ?? "{$n}th";
}
