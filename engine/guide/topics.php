<?php
declare(strict_types=1);

/**
 * The guide's pages. To add one, add an entry; it appears by itself, in the order it stands here.
 *
 *   'key' => [                                 it is helptutorial.php?t=key
 *       'group' => 'Money',                    the heading it goes under (a new one makes a new heading)
 *       'title' => 'Trading', 'icon' => 'crate',        a name from MCC_ICONS in engine/Ui.php
 *       'page'  => 'trade.php',                optional: the page is left out if the game does not have this file
 *       'text'  => ['A paragraph.', 'Another.'],        HTML; the first is set larger
 *       'facts' => ['Fare' => '$1,000'],       optional: numbers worth remembering
 *       'go'    => ['trade.php' => 'Trade'],   buttons at the bottom
 *   ],
 *
 * Take numbers from the constants, as below, and the guide stays true when somebody retunes the game.
 */
$m = fn (int|float $n): string => '$' . number_format((int)$n);
$pc = fn (float $share): string => (int)round($share * 100) . '%';
$c = fn (string $const, mixed $or = 0): mixed => defined($const) ? constant($const) : $or;

return [
    // ---- the basics
    'bars' => ['group' => 'Start here', 'title' => 'Your bars', 'icon' => 'bolt',
        'text' => ['Four bars run your day. They refill by themselves every five minutes, whether you are here or not, so a full bar is a wasted one.',
            '<b>Energy</b> is for the gym, fights and the Most Wanted. <b>Brave</b> is for crimes and heists. <b>Will</b> is how much good training does you, and steadies your hand in a crime; it wears down as you train. <b>Health</b> goes when you lose.',
            'Will has the lowest ceiling of the four, and a better house raises it. That is what houses are for.'],
        'facts' => ['Energy back in' => 'about an hour', 'Brave back in' => 'under an hour', 'Will, each five minutes' => '10 points'], 'go' => ['gym.php' => 'Gym', 'criminal.php' => 'Crimes', 'estate.php' => 'Houses']],
    'levels' => ['group' => 'Start here', 'title' => 'Levels and skills', 'icon' => 'star',
        'text' => ['Crimes and fights give experience. Enough of it and you go up a level on the spot.',
            'Each level adds to your energy, brave and health, opens better crimes and more cities, and gives you one skill point. Points go into three lines: Shadow for crime, Muscle for fighting, Money for everything you sell.',
            'Changed your mind? The first time you take your points back is free.'],
        'facts' => ['Each level' => '+2 energy, +2 brave, +50 health, 1 skill point'], 'go' => ['skills.php' => 'Skills']],
    'crimes' => ['group' => 'Start here', 'title' => 'Crimes', 'icon' => 'mask',
        'text' => ['Pick a crime, spend the brave, see what happens. Your chance is on the card before you commit.',
            'Better crimes cost more brave and need more practice. Anything under about half is a gamble: some of the ones that go wrong end in a cell. A crime you can do nine times in ten is not beneath you.',
            'Repeating a crime builds mastery in it, and mastery pays.'], 'go' => ['criminal.php' => 'Crimes']],
    'gym' => ['group' => 'Start here', 'title' => 'Training', 'icon' => 'dumbbell',
        'text' => ['Energy goes in, stats come out. How much depends on your will at the time, so train when it is full.',
            '<b>Strength</b> is how hard you hit. <b>Agility</b> is how often, and how often they do not. <b>Guard</b> is how little it hurts. <b>Labour</b> and <b>IQ</b> get you jobs, and are worked up by jobs and courses.',
            'One big number loses to three decent ones.'], 'go' => ['gym.php' => 'Gym', 'education.php' => 'Courses']],
    'around' => ['group' => 'Start here', 'title' => 'Getting around', 'icon' => 'search',
        'text' => ['Press <b>/</b> on a keyboard, or Go to in the menu, and type where you want to be. It finds pages, and people too.',
            'The bell holds what happened to you. The Wire is what happened to everybody else. Explore is the city as a map.'], 'go' => ['explore.php' => 'Explore', 'events.php' => 'Events', 'wire.php' => 'The Wire']],

    // ---- trouble
    'fights' => ['group' => 'Trouble', 'title' => 'Fighting', 'icon' => 'fist',
        'text' => ['You go turn by turn: choose a move and a weapon. The other side shows what they are about to do, so there is always something to answer.',
            'You can walk away from a fight at any point. It costs a little experience, less than losing does. Whatever you brought to the fight is what you have until it ends; healing half way through changes nothing.',
            'Win, and it is your choice. <b>Mug</b> them for cash, put them in <b>hospital</b> for hours, or <b>leave</b> them on the steps. Leaving them teaches you the most: it is the one that pays experience.'],
        'facts' => ['Costs' => $pc($c('MCC_FIGHT_ENERGY', .5)) . ' of your energy bar', 'Both of you' => 'in the same city', 'Walking away' => $c('MCC_FIGHT_WALK_EXP', 1) . '% of the next level&#39;s experience'],
        'go' => ['battletent.php' => 'Battle tent', 'usersonline.php' => 'Who is about']],
    'safe' => ['group' => 'Trouble', 'title' => 'Not getting robbed', 'icon' => 'shield',
        'text' => ['Only the money in your pocket can be mugged. Money in the bank cannot, nor can a joint account.',
            'So bank it before you put the kettle on. Wear armour. Train guard as well as strength. And think twice about making enemies in the city you sleep in.'], 'go' => ['bank.php' => 'Bank', 'inventory.php' => 'Inventory']],
    'jail' => ['group' => 'Trouble', 'title' => 'Jail and hospital', 'icon' => 'bars',
        'text' => ['Both are only waiting, counted in minutes. Most of the city is shut to you until you are out.',
            'Somebody else can bust you out of jail, or pay your bail. You can do the same for them: it is good manners, and it pays experience if it comes off. If it does not, you share the cell.'],
        'facts' => ['Bail' => $m($c('MCC_BAIL_PER_LEVEL', 2000)) . ' a level', 'A bust' => $c('MCC_BUST_ENERGY', 10) . ' energy'], 'go' => ['jail.php' => 'Jail', 'hospital.php' => 'Hospital']],
    'inside' => ['group' => 'Trouble', 'title' => 'Doing time', 'icon' => 'bars', 'page' => 'inside.php',
        'text' => ['A sentence comes with some nerve, and everything in the yard costs nerve. Work takes time off. Weights are weights. Cards win smokes, and smokes buy favours.',
            'There is also a spoon, and a wall. Digging takes several sentences and is remembered between them.'], 'go' => ['inside.php' => 'Inside']],
    'bounties' => ['group' => 'Trouble', 'title' => 'Bounties', 'icon' => 'crosshair',
        'text' => ['Put money on somebody&#39;s head and wait. Whoever beats them and mugs or hospitalises them collects it.',
            'You can take a bounty back if nobody has earned it. You do not get the fee back.'],
        'facts' => ['Smallest' => $m($c('MCC_BOUNTY_MIN', 1000)), 'Fee' => $c('MCC_BOUNTY_FEE_PERCENT', 10) . '%'], 'go' => ['bounties.php' => 'Bounties']],

    // ---- bigger jobs
    'heists' => ['group' => 'Bigger jobs', 'title' => 'Heists', 'icon' => 'vault', 'page' => 'heist.php',
        'text' => ['One to four of you, one job, several things to get right in a row. Open a crew, take a role, and fill the rest with players or hired hands. Players are better and cost less.',
            'At each step one of you chooses how. The loud way pays more and draws heat; heat makes everything after it harder, most of all the getaway.',
            'Between steps the crew can walk with half of what they are holding. Half is more than nothing.'],
        'facts' => ['Between heists' => ($c('MCC_HEIST_COOLDOWN', 10800) / 3600) . ' hours', 'First job' => 'level 1'], 'go' => ['heist.php' => 'Heists']],
    'wanted' => ['group' => 'Bigger jobs', 'title' => 'The Most Wanted', 'icon' => 'target', 'page' => 'wanted.php',
        'text' => ['One villain, one health bar, and the whole game hitting it. When they fall the pot is shared by damage, with a part split evenly among everyone who pulled their weight.',
            'Each way of going in uses a different stat, and each works better against some moods than others. The mood changes through the day and the page says what comes next.'],
        'facts' => ['A hit' => $pc($c('MCC_WANTED_ENERGY', .25)) . ' of your energy bar', 'A day' => $c('MCC_WANTED_HITS_A_DAY', 8) . ' hits'], 'go' => ['wanted.php' => 'Most Wanted']],
    'motors' => ['group' => 'Bigger jobs', 'title' => 'Cars and races', 'icon' => 'car', 'page' => 'motors.php',
        'text' => ['Every few hours there are different cars at the kerb. Each has something to notice about its owner, which says whether to go quietly or quickly.',
            'Then sell it, strip it for parts, or keep it and race it. No fitting is simply better: what helps on one road hurts on another. A car you race wears out.'],
        'facts' => ['Tries a day' => $c('MCC_MOTORS_JOBS_A_DAY', 4)], 'go' => ['motors.php' => 'The lock-up']],
    'under' => ['group' => 'Bigger jobs', 'title' => 'The Underground', 'icon' => 'pick', 'page' => 'under.php',
        'text' => ['Go down as far as you dare and come back with what you find. Each way on gives you signs: what you hear, smell and feel on your face. The odds behind them are written up on the page.',
            'Your lamp burns oil both ways. What is in the bag is yours when you walk out, and not a step before.'],
        'facts' => ['Trips a day' => $c('MCC_UNDER_TRIPS', 3), 'Knocks before you are carried out' => $c('MCC_UNDER_KNOCKS', 3)], 'go' => ['under.php' => 'The Underground', 'museum.php' => 'Museum']],
    'cases' => ['group' => 'Bigger jobs', 'title' => 'The case file', 'icon' => 'eye', 'page' => 'cases.php',
        'text' => ['One case a day, the same for everybody. Five suspects have each said where they were. The innocent tell the truth and the culprit does not.',
            'Turn over clues until only one of them fits, then accuse. You accuse once. Fewer clues, better pay.'], 'go' => ['cases.php' => 'Today&#39;s case']],

    // ---- money
    'bank' => ['group' => 'Money', 'title' => 'Keeping money', 'icon' => 'bank',
        'text' => ['Open a bank account as soon as you can afford one. It cannot be mugged, and it grows a little every night.',
            'There is a fee for paying in, with a ceiling on it, so pay in big lumps and not small ones. Bigger banks and fixed terms come later.'],
        'facts' => ['Opening an account' => $m(50000), 'Every night' => '2%', 'Paying in' => '15%, at most ' . $m(3000)], 'go' => ['bank.php' => 'Bank', 'invest.php' => 'Investments']],
    'jobs' => ['group' => 'Money', 'title' => 'Jobs and courses', 'icon' => 'briefcase',
        'text' => ['A job pays every night for doing nothing you will notice. Ranks need labour, IQ or strength, and give some back.',
            'Courses cost money and take days, and leave you with stats for good. You can do both at once, and go on robbing people.'], 'go' => ['job.php' => 'Your job', 'education.php' => 'Courses']],
    'gear' => ['group' => 'Money', 'title' => 'Shops and gear', 'icon' => 'bag',
        'text' => ['Every city has its own shops, and the better things are further away. Buy a weapon first, armour second, and put them on in your inventory. You can carry two weapons and swap between them in a fight.',
            'What you no longer need sells back for less than you paid. Other players may pay more: try the market, a stall of your own, or the auction house. What no shop sells, you may be able to make.'],
        'go' => ['shops.php' => 'Shops', 'itemmarket.php' => 'Market', 'craft.php' => 'Workshop']],
    'travel' => ['group' => 'Money', 'title' => 'Travel and trade', 'icon' => 'plane',
        'text' => ['Leave town from Departures: the train, a seat on a plane, a charter, or whatever you own. Further takes longer and costs more. While you are on your way, most things wait.',
            'Every city makes five things the others want. Prices move through the day, a city that has been sold too much of something pays less for it, and some goods only turn up at certain hours. How much you can carry grows with your level and your vehicle, and customs will only look away so many times a day.'],
        'facts' => ['By train, from' => $m($c('MCC_TRAVEL_FARE', 1000)), 'You can carry' => $c('MCC_TRADE_CARRY_BASE', 10) . ', and one more each level', 'Loads a day' => $c('MCC_TRADE_LOADS_A_DAY', 3) . ', and more as you rise'],
        'go' => ['monorail.php' => 'Departures', 'trade.php' => 'Trade', 'vehicles.php' => 'Garage and hangar']],
    'island' => ['group' => 'Money', 'title' => 'Your own island', 'icon' => 'anchor', 'page' => 'island.php',
        'text' => ['Buy the deed, then build: a jetty, a training ground, a vault, a warehouse, a house with a garden. The training ground helps you in every gym, and more on the island itself.',
            'Nobody can rob the vault, and only you can open it, standing in front of it. Keep up the weekly costs, and have your friends over for a swim.'],
        'facts' => ['The deed' => $m($c('MCC_ISLAND_PRICE', 350000)), 'From' => 'level ' . $c('MCC_ISLAND_LEVEL', 15)], 'go' => ['island.php' => 'The island', 'monorail.php' => 'Departures']],
    'still' => ['group' => 'Money', 'title' => 'The still', 'icon' => 'barrel', 'page' => 'still.php',
        'text' => ['Rent a cellar, lay down a barrel, wait. It gets better, and then it gets worse, and nobody can say to the hour when.',
            'Each city wants a different taste each day. Laying down and selling draw attention, and at midnight attention may knock. The chance is on the page.'],
        'facts' => ['From' => 'level ' . $c('MCC_STILL_LEVEL', 3)], 'go' => ['still.php' => 'The still']],
    'outfit' => ['group' => 'Money', 'title' => 'Your outfit', 'icon' => 'users', 'page' => 'outfit.php',
        'text' => ['People who work for you. Each has a trade, a strength and a flaw. Send them on errands that suit them and collect what they bring back.',
            'They want a day&#39;s wage whether you use them or not. Pay late and they get ideas.'],
        'facts' => ['From' => 'level ' . $c('MCC_OUTFIT_LEVEL', 2)], 'go' => ['outfit.php' => 'Your outfit']],
    'casino' => ['group' => 'Money', 'title' => 'Cards and dice', 'icon' => 'cards', 'page' => 'backroom.php',
        'text' => ['The house has an edge. It is small, it is printed on the page, and it never gets tired.', 'There is a limit to what you can lose in a day, and you can set a lower one. Game money only.'], 'go' => ['backroom.php' => 'The back room']],

    // ---- other people
    'gangs' => ['group' => 'Other people', 'title' => 'Gangs and turf', 'icon' => 'flag',
        'text' => ['A gang has a vault, a forum, jobs it does together and people who come when you call. Ask to join one from its page, or found your own.',
            'Every city is turf. A crime there is worth a point to your gang and a won fight five. The gang ahead holds the city, and on Monday the city pays its holder.'],
        'facts' => ['Founding one' => $m($c('MCC_GANG_PRICE', 500000))], 'go' => ['gangcentral.php' => 'Gangs', 'turf.php' => 'Turf']],
    'cityhall' => ['group' => 'Other people', 'title' => 'City Hall', 'icon' => 'hall', 'page' => 'cityhall.php',
        'text' => ['Every city elects a Don each week. The Don sets a policy that changes things for everybody in the city, takes a cut of street crime for the city fund, and spends the fund on the city.',
            'You have one vote a week, and it counts where you are standing.'],
        'facts' => ['To vote' => 'level ' . $c('MCC_HALL_VOTE_LEVEL', 3), 'To stand' => 'level ' . $c('MCC_HALL_STAND_LEVEL', 5)], 'go' => ['cityhall.php' => 'City Hall']],
    'marriage' => ['group' => 'Other people', 'title' => 'Marriage', 'icon' => 'heart',
        'text' => ['Marry another player and you share an account nobody can mug, and can live in the better of your two houses. You ask, they answer, and there is a ring to pay for.', 'It can be undone. The money is split down the middle.'],
        'facts' => ['A ring' => $m($c('MCC_RING_PRICE', 10000)), 'Undoing it' => $m($c('MCC_DIVORCE_PRICE', 5000))], 'go' => ['marriage.php' => 'Marriage']],
    'home' => ['group' => 'Other people', 'title' => 'Your place', 'icon' => 'home', 'page' => 'home.php',
        'text' => ['The house you own has rooms, and each room takes one thing. A bigger house has more rooms, never enough for everything.',
            'Two rooms share each floor and the wall is thin: something quiet beside something loud works worse. Moving things about is free.'], 'go' => ['home.php' => 'Your place', 'estate.php' => 'Houses']],

    // ---- every day
    'today' => ['group' => 'Every day', 'title' => 'A good ten minutes', 'icon' => 'clock',
        'text' => ['Take the envelope. Look at the missions. Spend your brave, spend your energy, bank the money.',
            'Between them the envelope and the missions are worth about two thirds of what a day of crime is. They are there to point at things, not to live on.',
            'You can hand back one mission a day for another.'], 'go' => ['daily.php' => 'Daily reward', 'missions.php' => 'Missions']],
    'season' => ['group' => 'Every day', 'title' => 'The season pass', 'icon' => 'ticket',
        'text' => ['Almost everything you do moves you along the month&#39;s line, and every stop pays. It starts over on the 1st, so collect before then.',
            'The free side is for everybody. The premium side costs crystals, which you can earn, and pays from the first stop however late you buy it.'],
        'facts' => ['Stops' => MCC_SEASON_TIERS, 'Points to each' => MCC_SEASON_POINTS_PER_TIER, 'Premium' => MCC_SEASON_PREMIUM_PRICE . ' crystals'], 'go' => ['season.php' => 'Season pass']],
    'medals' => ['group' => 'Every day', 'title' => 'Medals, merits, fame', 'icon' => 'medal',
        'text' => ['A medal is for having done a lot of something, or something once. Each pays when you earn it and gives you a merit.',
            'Merits buy small favours that last for good. Fame is a number that says who has heard of you. It buys nothing at all, which is why people want it.'],
        'go' => ['achievements.php' => 'Medals', 'merits.php' => 'Merits', 'fame.php' => 'Fame']],
    'pets' => ['group' => 'Every day', 'title' => 'Pets', 'icon' => 'paw',
        'text' => ['Feed it, train it, race it. A pet that is looked after every day wins a little more than it costs. One that is not, does not.'],
        'facts' => ['To adopt' => $m(MCC_PET_PRICE), 'Races a day' => MCC_PET_RACES_A_DAY], 'go' => ['pet.php' => 'Your pet']],
    'help' => ['group' => 'Every day', 'title' => 'When something is wrong', 'icon' => 'help',
        'text' => ['Broken, missing, or somebody is being vile: open a ticket. Only you and staff can read it.', 'Staff will never ask for your password. Anybody who does is not staff.'], 'go' => ['tickets.php' => 'Support', 'gamerules.php' => 'The rules', 'preport.php' => 'Report a player']],
];
