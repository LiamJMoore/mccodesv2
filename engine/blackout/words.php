<?php
declare(strict_types=1);

/**
 * LMCodes: the Big Blackout, everything it says that does not belong to one district (engine/mods/Blackout.php; districts are in places.php).
 *
 * "did" phrases come after "You" or somebody's name, so: past tense, and no "your", "their" or "they". In the story {a}, {b}
 * and so on are people, {place} a district, {n} a number. A sentence whose people cannot be found is left out.
 */
return [
    'sides' => [
        ['name' => 'The Lamps', 'short' => 'Lamps', 'icon' => 'lamp', 'who' => 'one of the Lamps', 'aim' => 'Get the city lit again, and keep it lit until the engineers come.', 'why' => 'Somebody has to stand on the corner and hold the thing.'],
        ['name' => 'The Dark', 'short' => 'Dark', 'icon' => 'moon', 'who' => 'one of the Dark', 'aim' => 'Strip it, street by street, and be gone by the time anybody can see.', 'why' => 'A night like this comes twice a month. It would be rude not to.'],
    ],
    /** What there is to do, by side: the button, and what it says went on. The careful ones always come off. */
    'how' => [
        'careful' => [['Go lamp to lamp', 'Certain. Eight points of light, or nine with the works.'], ['Go door to door', 'Certain. Eight points of dark, or nine with the works.']],
        'guard' => [['Stand guard', 'Takes up to %d points off whatever the Dark does here. Adds nothing by itself.'], ['Keep lookout', 'Takes up to %d points off whatever the Lamps do here. Adds nothing by itself.']],
        'look' => [['Look for oil', 'Nothing for the map tonight. A can of oil for a turn that matters.'], ['Look for oil', 'Nothing for the map tonight. A can of oil for a turn that matters.']],
        'water' => [['Fight the fire', 'Both sides are at it. If it is not out before the last act, this district is gone.'], ['Fight the fire', 'Both sides are at it. If it is not out before the last act, this district is gone.']],
    ],
    'did' => [
        'careful' => [
            ['lit one side of the street and then the other', 'went from post to post with a taper and a short ladder', 'filled forty lamps and spilled two', 'got a whole row going and only burned the one finger', 'knocked on doors until there was a candle in every window',
                'walked the tram lines with a can in each hand', 'trimmed wicks until it looked like somewhere people live', 'carried a flame six streets inside a hat', 'put a lantern on every step of a very long flight of steps', 'showed three children how it is done, and was shown how it is done',
                'lit the corner everybody was afraid of', 'did the dull end of the street, which is most of the street', 'found the lamplighter\'s old round and walked it', 'left a light on for somebody, on every corner'],
            ['went down the street trying handles, and enough of them turned', 'emptied one shop properly, and put the chairs back', 'took the bulbs out of forty lamps, and left the lamps', 'worked along the backs of the houses, over the walls', 'cleared a cellar without waking the dog in it',
                'had the lead off a roof and the roof back on', 'pinched out candles down one side of the street and up the other', 'moved eleven things that were not nailed down, and the nails', 'went in with a sack and a clipboard, and nobody asked', 'cut four wires, all of them the right one',
                'put a coat over the last lamp on the corner', 'took the fuses, and nothing else, from a whole street', 'loaded a hand cart in the dark, by the sound', 'left by a window that had been a wall'],
        ],
        'guard' => [
            ['stood on the corner all bell with a lantern, and nobody came', 'saw off two shapes and a wheelbarrow', 'stood where the light ended, and it did not move', 'kept an eye on forty lamps with two eyes', 'said "Can I help you?" nine times, in nine voices',
                'walked the same block until it was a different one', 'sat on the steps with a poker across both knees', 'was looked at from an alley, and looked back'],
            ['whistled once, and a whole street stopped to tie its laces', 'watched the corner and saw every lamp that came round it', 'sent a party of lamplighters to a street that is not there', 'sat on a wall and counted lanterns, out loud, down a drainpipe', 'stood in a doorway being part of it',
                'moved a street sign, and then moved it again', 'kept the alley clear, and quiet, and a little bit wrong', 'held a cat, for cover'],
        ],
        'look' => [
            ['found a can of oil behind a door marked NO OIL', 'drained the heater in a dentist\'s waiting room', 'was given half a can by somebody who did not want it known', 'found oil in the last place, and had looked there first', 'traded a scarf for a can of oil, and has a cold coming',
                'got the oil out of a sign that said OPEN', 'found a crate of lamps, all broken, all full', 'had the oil off a barber, who was using it on people'],
            ['had a can of oil off the back of a cart', 'found the oil by falling over it', 'took the oil from a lamp and left the lamp thinking', 'swapped a good watch for a can of oil. It was not a good watch', 'found oil in the shed where the ladders were',
                'syphoned a fire engine, which is not a thing to be proud of', 'got a can out of a church, and left a note', 'found a can with a name on it, and it was nobody present'],
        ],
        'water' => [
            ['passed buckets from the river until there was more river up here than down there', 'held the hose. The hose held back', 'took a door off its hinges and beat the fire with it', 'went in for a dog and came out with a different dog',
                'stood next to somebody from the other side, and did not mention it', 'got the pump working by hitting it where the last person had hit it', 'wetted down the next roof along, and the one after', 'carried out an old man, and his chair, and his opinion'],
        ],
    ],
    /** People the player may know (engine/souls/): who comes out for which side, how often they go where they say, and what is said of that. */
    'captains' => [
        ['ruth' => [90, 'Goes where she says she will', 'the night shift from number two foundry'], 'con' => [80, 'Nearly always goes where he says', 'the Dockers Local 40'], 'morag' => [90, 'Goes where she says she will', 'six pilots and a rope'], 'blaise' => [55, 'Goes where she is needed, which is not always where she said', 'the night nurses'],
            'edda' => [90, 'Goes where she says she will', 'the soup queue'], 'noor' => [70, 'Mostly goes where she says', 'the signal boxes'], 'cuthbert' => [40, 'Announces one thing and does another, and calls it strategy', 'the college porters'], 'pip' => [55, 'Means to go where he says', 'every night watchman in town'], 'nettie' => [80, 'Nearly always goes where she says', 'the pit canteen']],
        ['tobit' => [70, 'Mostly goes where he says', 'some people with small bags'], 'duke' => [95, 'Has never told a lie in his life. Nobody else has told him to stop', 'the back room of a gymnasium'], 'imogen' => [20, 'Has never once been where she said', 'a party in evening dress'], 'lazar' => [40, 'Tells you one thing and sells you another', 'four men with a van'],
            'dinah' => [55, 'Goes where she says half the time. She will not say which half', 'the table nine crowd'], 'bill' => [80, 'Nearly always goes where she says', 'a dozen sailors, freshly inked'], 'ansel' => [70, 'Mostly goes where he says', 'the salvage crew'], 'isaura' => [90, 'Goes where she says she will', 'the street of the swords'], 'fabian' => [40, 'It is his trade to be somewhere else', 'some gentlemen in gloves']],
    ],
    'band' => [
        ['took %s to %s and lit it from both ends', 'and %s went through %s like a procession', 'and %s spent the bell in %s, and it shows', 'had %s up every pole in %s'],
        ['took %s to %s and came back with more than they went with', 'and %s went through %s, quietly, for them', 'and %s were in %s for a bell. It is lighter by several carts', 'had %s in and out of %s before anybody had found a match'],
    ],
    'act' => [1 => ['The lamps go out', 'Everything went at once. Nobody owns the night yet.'], 2 => ['The long middle', ''], 3 => ['Before it gets light', 'The engineers are on the last cable. What is lit when they finish stays lit.']],
    /** What the first act turns into: by who was ahead at the end of it, and whether they got there by care or by nerve. */
    'middle' => [
        'march' => ['The Procession', 'The lamps got ahead by patience, and people have noticed. They are coming out of their houses with candles and standing in the road.', 'Guards count for %d now instead of %d, on either side.'],
        'surge' => ['The Surge', 'The lamps got ahead by nerve, and the wiring has had about enough. It is all going in at one end and nobody has asked about the other.', 'A district lit past %d blows its fuses and falls back to %d.'],
        'sale' => ['The Auction', 'The dark got ahead without waking anybody. Now it is all being sold, by torchlight, off the back of a cart, and both sides are buying.', 'Looking for oil finds one can more, and a can of oil doubles a turn.'],
        'fire' => ['The Fire', 'The dark got ahead by breaking things, and one of the things was a stove. There are flames in %s. The fire does not care who is on whose side.', 'Nothing else counts in %s until the fire is out. If it is still burning at the last act, the district is gone.'],
    ],
    'ending' => [
        'dawn' => ['The city that would not go out', 'When the engineers threw the switch, nobody noticed.', ['hospital_time' => 8, 'job_pay' => 4], 'Hospital stays 8% shorter, and jobs pay 4% more', 'New lamps on every corner, and people walking home slowly to look at them.'],
        'held' => ['Enough to read by', 'It was not all of the city, and it was not even most of the night, but it was enough.', ['job_pay' => 3], 'Jobs pay 3% more', 'The shops that kept a light on are full, and are hiring.'],
        'even' => ['Half a city', 'Neither side got it. The engineers found it cut down the middle, like a cake at a bad wedding.', ['exp_gain' => 2], 'EXP: +2%', 'Everybody is telling it differently, and there is something to be learned from most of them.'],
        'thin' => ['A few lamps, a long way apart', 'There was light, here and there. You could count it.', ['crime_pay' => 3], 'Crimes pay 3% more', 'There is a good deal of property about with nobody\'s name on it.'],
        'dark' => ['Nobody saw a thing', 'When the engineers threw the switch, there was very little left to light.', ['crime_pay' => 4, 'crime_success' => 1], 'Crimes pay 4% more, and come off a little more often', 'Half the locks in the city have not been put back.'],
    ],
    /** The story, by act. Each list is read down until one fits; the ones with nobody in them always do. */
    'story' => [
        'open' => [
            'It went at {time}: the trams first, then the shop windows, then the street, one side and then the other. {a} was the first to move, in {place}.',
            'At {time} somebody said "Is it me?" and it was not. {a} was out of the door before the last lamp had cooled, and into {place}.',
            'There was a noise like a very large book being shut, and it was {time}, and it was dark. {a} already had a foot in {place}.',
        ],
        'open0' => ['It went at {time}: the trams first, then the shop windows, then the street, one side and then the other.', 'There was a noise like a very large book being shut, and it was {time}, and it was dark.'],
        'first' => [
            'By the end of the first act the Lamps had {l} districts and the Dark had {d}.',
            'Three quarters of an hour in, a man on a roof counted. {l} lit, {d} not. He had to start twice.',
        ],
        'captains' => ['{x} had come out for the Lamps with {xs}. {y} was out for the Dark, with {ys}.', 'The Lamps had {x}, and {xs}. The Dark had {y}, and {ys}, and the better hats.'],
        'march' => ['Then the candles came out. People stood in the road holding them, and it is hard to rob somebody who is singing.'],
        'surge' => ['Then the wiring began to go. It would light up beautifully, and hum, and there would be a bang and a smell of hats. That happened {n} times.'],
        'surge0' => ['Then everybody waited for the wiring to go. It hummed, and it smelled of hats, and it held.'],
        'sale' => ['Then the selling started. Things were bought that night by the people they had been stolen from an hour before, at a fair price, with oil.'],
        'fireout' => ['Then {place} caught fire. The two sides stood and looked at it, and then at each other, and then somebody found a bucket. {a} and {b} were in the line, and nobody asked which of them was on which side. It was out by {time}.', 'Then {place} caught fire. {a} was the first with a bucket. It was out by {time}, and for a minute or two after it nobody could remember what they had been doing.'],
        'fireout0' => ['Then {place} caught fire. The two sides stood and looked at it, and then at each other, and then somebody found a bucket. It was out by {time}.'],
        'firelost' => ['Then {place} caught fire, and there were never enough hands. {a} was still passing buckets when the roof went. You can see the gap from the hill.'],
        'firelost0' => ['Then {place} caught fire, and there were never enough hands. You can see the gap from the hill.'],
        'lamps' => ['{a} did not sit down once. {n} bells out of {of}, most of them in {place}, and a light left on at every one.', 'If the Lamps had a shape that night it was the shape of {a}, seen from behind, on a ladder in {place}. {n} bells out of {of}.'],
        'dark' => ['Nobody saw {a} all night, and everybody was asked. {n} bells out of {of}, and {place} is still counting.', 'There is a list going round of things that are missing, and next to most of it somebody has pencilled {a}. {n} bells out of {of}, mostly in {place}.'],
        'bold' => ['{a} took {n} chances and came out of most of them.', 'The one who should not be let near a ladder again is {a}: {n} chances taken, and not one of them sensible.'],
        'young' => ['{a}, who has hardly been in town long enough to know which way is up, was there for {n} bells of it.', 'Somebody said it was no night for a beginner. {a} was there for {n} bells of it.'],
        'coat' => ['{a} changed sides at the half, and has been bought drinks by neither.', '{a} went into the first act with one lot and came out of it with the other, and says that it was about the hats.'],
        'gang' => ['{gang} came out together, {n} of them, and stayed out.', 'Where {gang} went that night, {n} of them went at once.'],
        'crown' => ['It came down to {place}. The engineers\' cable ends there, so it counted for three. With the last bell going, it was {a} who {did}.'],
        'crown0' => ['It came down to {place}. The engineers\' cable ends there, so it counted for three. Both sides were in it to the last bell.'],
        'end' => ['At {time} the engineers threw the switch. The Lamps had {l}, the Dark had {d}, with {place} counted three times over.'],
        'nobody' => ['Nobody the paper could name was out that night. The city managed it by itself, as it does most things.'],
    ],
    /** What a night is called afterwards. */
    'names' => [
        'firelost' => ['The night {place} burned', 'The night we lost {place}'], 'fireout' => ['The night of the buckets', 'The night {place} nearly went'], 'surge' => ['The night of the bangs', 'The night the wiring sang'],
        'march' => ['The night of the candles', 'The night they sang'], 'sale' => ['The night of the torchlight sale', 'The night everything was for sale'],
        'dawn' => ['The night it stayed light', 'The bright night'], 'dark' => ['The night nobody saw', 'The long black night'], 'even' => ['The night down the middle', 'The half night'],
    ],
    /** What there is to see on the map while nothing is on. */
    'quiet' => ['Every couple of weeks the power goes, all of it, all at once, and for two hours and a half the city belongs to whoever is out in it.'],
];
