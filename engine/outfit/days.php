<?php
/**
 * LMCodes: the words of the outfit's days (engine/mods/OutfitDay.php). Add to them here.
 *
 * jobs: what a city has going besides the five errands. key (16 letters at most, never changed once used) => [the errand it counts as, its name, the
 *   story, hours, the strength it wants, the flaw that spoils it, why the flaw does, 'wet' when rain or snow makes it harder].
 * asks: what one of them may send word about half way. key => ['of' => the errands it can happen on, 'say' => the word itself ({name}), 'ways' => two answers,
 *   the bold one first: [label, percent on the money, points on the risk, loyalty, who is good at it, who is bad at it, how it is told afterwards],
 *   'left' => how it is told when nobody answered: by somebody bold, by somebody careful. It changes nothing then].
 */
return [
    'jobs' => [
        // collecting
        'brothers' => ['collect', 'A debtor with two brothers', 'He owes four months. The brothers owe nobody anything and would like it to stay that way.', 4, 'steady', 'loud', 'The brothers will hear them on the stairs', ''],
        'widow' => ['collect', 'The late Mr Abbot\'s account', 'He left a debt, a parrot and a widow who can add. She wants it all explained to her, twice.', 4, 'loyal', 'greedy', 'She will see them look at the clock', ''],
        'sundays' => ['collect', 'Eleven small sums', 'Eleven doors on one street, none of them worth much. By the last one they all know you are coming.', 8, 'quick', 'homebody', 'It is a long street, and it ends a long way from home', ''],
        'band' => ['collect', 'A dance band in arrears', 'They will pay when they are paid, and they are paid after the last waltz. Somebody has to sit through it.', 4, 'earner', 'proud', 'They will be asked to hold the tuba', ''],
        // parcels
        'dry' => ['run', 'A parcel that must not get wet', 'Brown paper, no name, and a man who says "dry" three times and then writes it down.', 4, 'steady', 'sticky', 'They will want to know why, and look', 'wet'],
        'ticking' => ['run', 'A parcel with a clock in it', 'It is only a clock. You have been told that it is only a clock.', 1, 'quick', 'loud', 'One of them ticking is enough', ''],
        'cake' => ['run', 'A wedding cake, four tiers', 'There is something in the third tier. The bride does not know. The bride\'s father does.', 4, 'steady', 'greedy', 'It will arrive with three tiers', 'wet'],
        'cases' => ['run', 'Forty cases, no questions', 'Out to the county line and back before it is light. The cases clink.', 8, 'fingers', 'homebody', 'The county line is not near the kitchen', ''],
        // watching
        'window' => ['watch', 'A lit window on the third floor', 'Somebody pays to know when it goes out. They have not said why, and they pay by the hour.', 8, 'loyal', 'homebody', 'By ten they will be watching it from their own bed', ''],
        'bakery' => ['watch', 'A bakery with no flour', 'No deliveries since spring, and a queue every Friday. Somebody would like the queue counted.', 4, 'quick', 'loud', 'The queue will count them back', ''],
        'umbrella' => ['watch', 'The man with two umbrellas', 'He meets a different friend every day and goes home with one umbrella.', 4, 'fingers', 'proud', 'They will not be seen behind a newspaper', 'wet'],
        'dog' => ['watch', 'Whoever is feeding the dog', 'There is a guard dog at the depot that has got fat. Find out who, and whether they do parties.', 1, 'steady', 'sticky', 'It was good ham', ''],
        // palms
        'clerk' => ['palms', 'A clerk with a gambling habit', 'He has the keys to a cabinet and the wrong idea about a horse. Be kind to him.', 4, 'loyal', 'greedy', 'They will ask what he does for change', ''],
        'inspector' => ['palms', 'An inspector who is retiring', 'He wants a clock, a speech and an envelope, and he will want to know who wrote the speech.', 4, 'earner', 'loud', 'The speech was meant to be short', ''],
        'judge' => ['palms', 'Dinner with a magistrate', 'Seven courses. He never talks business before the cheese.', 8, 'steady', 'proud', 'He tells the same story every course, and somebody has to laugh', ''],
        'postman' => ['palms', 'The postman on Mill Row', 'He reads the postcards. He says that it is the only way to stay awake.', 1, 'quick', 'sticky', 'The postman counts his bag', ''],
        // books
        'two' => ['books', 'A shop with two sets of books', 'One for the taxman and one for his wife. They have been mixed up. Nobody dares ask which is which.', 4, 'quick', 'proud', 'They will tell him what they think of his sevens', ''],
        'choir' => ['books', 'The choir fund', 'Nineteen years of jumble sales, and it has to come out right by evensong.', 4, 'loyal', 'sticky', 'There is a tin. It is full, and it is right there', ''],
        'circus' => ['books', 'A circus that leaves tonight', 'Payroll for sixty, eleven of them horses. They would like it done before the tent comes down.', 8, 'earner', 'homebody', 'They will want to be home before the tent is', ''],
        'fire' => ['books', 'Ledgers from a fire', 'The ones that burned need writing again, and the ones that did not need burning.', 4, 'fingers', 'loud', 'It is the sort of thing best not mentioned on the tram', ''],
    ],
    'asks' => [
        'more' => ['of' => ['collect', 'books'], 'say' => 'He has offered me double to go away and come back next month. He means it, and he has it on the table.', 'ways' => [
            ['Take it, and come back tomorrow', 22, 7, 0, ['bruiser', 'loyal'], ['greedy', 'sticky'], 'The double was taken, and the rest of it is still owed.'],
            ['Only what is owed', -4, -4, 2, ['steady', 'fixer'], [], 'You said only what was owed. He looked almost disappointed.']],
            'left' => ['Somebody made an offer. You were not to be found, so {name} took what was owed and a cigar.', 'Somebody made an offer. {name} did not like to say yes without you, and did not.']],
        'police' => ['of' => ['collect', 'run', 'watch'], 'say' => 'There is a constable on the corner. He has tied the same bootlace three times.', 'ways' => [
            ['Walk past and say good evening', 18, 7, 0, ['lookout', 'steady'], ['loud'], 'They said good evening to a constable, and he said it back.'],
            ['Go round by the canal', -6, -5, 1, ['driver'], ['homebody'], 'They went round by the canal. It is longer, and it has ducks.']],
            'left' => ['There was a constable. {name} asked him the time, for something to do.', 'There was a constable. {name} waited in a doorway until he had finished with his boots.']],
        'another' => ['of' => ['run', 'collect'], 'say' => 'There is a second one here, addressed to nobody. The man says that I may as well.', 'ways' => [
            ['Bring it', 24, 8, 0, ['driver', 'fingers'], ['loud', 'greedy'], 'The second one came too. It turned out to be the better of the two.'],
            ['Leave it where it is', 0, -4, 2, ['steady', 'loyal'], ['sticky'], 'The second one was left. Somebody else has it now, and has moved house.']],
            'left' => ['There was a second parcel. {name} carried it as far as the corner and thought about it.', 'There was a second parcel. {name} said that they had not been told about any second parcel.']],
        'hurt' => ['of' => ['collect', 'run', 'watch', 'palms'], 'say' => 'I have turned my ankle on a cellar grating. I can walk on it. I would rather not.', 'ways' => [
            ['Finish it, and I will see you right', 14, 4, -3, ['bruiser', 'loyal'], ['proud', 'homebody'], 'Finished on one good leg. It was mentioned.'],
            ['Do what you can and come home', -10, -5, 6, [], [], 'They came home on one good leg, and will not forget who said to.']],
            'left' => ['There was an ankle. {name} finished on it, and says that it only hurts when anybody asks.', 'There was an ankle. {name} sat down for an hour, and then did not.']],
        'friend' => ['of' => ['watch', 'palms'], 'say' => 'Somebody I was at school with is in here, on the other side of it. They have seen me.', 'ways' => [
            ['Buy them a drink and find out', 20, 6, 0, ['fixer', 'lookout'], ['loud', 'proud'], 'One drink became four, and four became the whole story.'],
            ['Look at the wall until they go', -4, -5, 0, ['steady', 'quick'], [], 'They looked at a wall for an hour. It was a good wall.']],
            'left' => ['An old school friend turned up. {name} waved. It could not be helped.', 'An old school friend turned up. {name} was suddenly very interested in a menu.']],
        'drawer' => ['of' => ['books', 'palms'], 'say' => 'There is a drawer here that nobody has mentioned, and I have found the key to it.', 'ways' => [
            ['Open it', 24, 8, 0, ['bookkeeper', 'fingers'], ['sticky', 'greedy'], 'They opened the drawer. Some of what was in it is yours now.'],
            ['Leave the key where it was', 0, -4, 2, ['loyal', 'steady'], [], 'They left the drawer shut. The owner had put a hair across it.']],
            'left' => ['There was a drawer. {name} rattled it, just to see.', 'There was a drawer. {name} dusted it.']],
        'sums' => ['of' => ['books'], 'say' => 'It comes out nine hundred over. I have done it three times. Nobody here knows but me.', 'ways' => [
            ['Then nobody was ever over', 22, 6, 0, ['bookkeeper', 'earner'], ['sticky', 'loud'], 'The nine hundred was never there. It says so in ink.'],
            ['Tell them, and take the thanks', 6, -4, 1, ['fixer', 'loyal'], ['greedy'], 'They told him about the nine hundred. He wept, and then he tipped.']],
            'left' => ['The sums came out over. {name} did them a fourth time, and they came out right.', 'The sums came out over. {name} wrote a small note in the margin, and signed it with your name.']],
        'weather' => ['of' => ['run', 'watch'], 'say' => 'My feet are wet and there is a cafe across the road with a very good view of the wrong side of the building.', 'ways' => [
            ['Stay where you are', 12, 1, -2, ['loyal', 'lookout'], ['homebody', 'proud'], 'They stayed where they were. So did the water.'],
            ['Have a coffee on me', -5, -4, 5, [], [], 'They had a coffee on you, and a bun, also on you.']],
            'left' => ['It was wet. {name} stood in it, and has kept the socks to show you.', 'It was wet. {name} found an awning, and made a friend of the awning\'s cat.']],
        'child' => ['of' => ['collect', 'palms'], 'say' => 'A little girl has answered the door. She says that they have gone out by the window.', 'ways' => [
            ['Round the back, quickly', 18, 7, 0, ['bruiser', 'quick'], ['loud'], 'They met him coming down the drainpipe. He was very fair about it.'],
            ['Leave a card with her', -6, -4, 2, ['fixer', 'steady'], [], 'She was given a card. He came in the next morning with his hat in his hands.']],
            'left' => ['He had gone out by the window. {name} went out by it as well.', 'He had gone out by the window. {name} waited, because people do come back for their hats.']],
        'rival' => ['of' => ['collect', 'watch', 'run', 'palms'], 'say' => 'Somebody else\'s people are here for the same thing. Two of them. They are being polite so far.', 'ways' => [
            ['We were here first', 20, 9, 1, ['bruiser', 'steady'], ['homebody'], 'They were there first. It was discussed, and then it was agreed.'],
            ['Split it with them', -8, -6, 0, ['fixer', 'bookkeeper'], ['proud'], 'It was split down the middle, by somebody with a very straight eye.']],
            'left' => ['Two others wanted the same thing. {name} was less polite than they were, and quicker.', 'Two others wanted the same thing. {name} let them go first, into the wrong room.']],
        'song' => ['of' => ['palms', 'watch', 'books'], 'say' => 'They want me to stay for supper. There will be singing. I am told that it matters.', 'ways' => [
            ['Stay, and sing', 16, 4, 0, ['fixer', 'loyal'], ['proud', 'homebody'], 'They stayed and sang. The second verse did more than the envelope.'],
            ['Say you have a train', -2, -4, 1, ['quick', 'steady'], [], 'They said that they had a train. There is no train at that hour, and nobody mentioned it.']],
            'left' => ['There was supper, and singing. {name} knows all the words now.', 'There was to be singing. {name} was washing up at the time.']],
        'car' => ['of' => ['run', 'collect'], 'say' => 'The same grey car has been behind me since the bridge. It stops when I stop.', 'ways' => [
            ['Lose it, and carry on', 18, 6, 0, ['driver', 'quick'], ['loud'], 'The grey car was last seen facing the wrong way in a fish market.'],
            ['Stop, and buy a newspaper', -5, -6, 1, ['lookout', 'steady'], [], 'They bought a newspaper. So did the grey car. Then it went home.']],
            'left' => ['There was a grey car. {name} went twice round the square to see if it knew the way.', 'There was a grey car. {name} let it go by, and read its number out to you from a sleeve.']],
    ],
];
