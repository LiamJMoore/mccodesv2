<?php
/**
 * LMCodes: the words of the races. Names of horses are put together from the lists; everybody else is written out.
 * All invented. Text is HTML-safe already (&#39; for an apostrophe).
 */
return [
    'first' => ['Soft', 'Crooked', 'Midnight', 'Copper', 'Velvet', 'Second', 'Borrowed', 'Silver', 'Quiet', 'Loose', 'Harbour', 'Paper', 'Wooden', 'Smoky', 'Broken', 'Lucky', 'Plain', 'Winter', 'Sunday', 'Cold', 'Hollow', 'Rusty', 'Gilded', 'Honest', 'Idle', 'Slow', 'Bitter', 'Burnt', 'Last', 'Blind',
        'Double', 'Marble', 'Lantern', 'Tin', 'Ragged', 'Salt', 'Foggy', 'Black', 'Scarlet', 'Early', 'Careless', 'Stolen', 'Gravel', 'Cellar', 'Patent', 'Whispered', 'Polite', 'Uneasy', 'Corner', 'Dockside', 'Threadbare', 'Humble', 'Restless', 'Unpaid', 'Pewter', 'Tilted', 'Northern', 'Amber', 'Forgotten', 'Brass'],
    'second' => ['Alibi', 'Overcoat', 'Promise', 'Witness', 'Telegram', 'Cufflink', 'Landlady', 'Matches', 'Umbrella', 'Confession', 'Trumpet', 'Ledger', 'Staircase', 'Thimble', 'Verdict', 'Violin', 'Postcard', 'Rumour', 'Penny', 'Widow', 'Handshake', 'Curtain', 'Chaplain', 'Lamplight', 'Ferry', 'Sermon', 'Compass', 'Barricade', 'Whistle', 'Cigar',
        'Typewriter', 'Bannister', 'Elbow', 'Encore', 'Gambit', 'Harpoon', 'Inkwell', 'Juror', 'Kettle', 'Locket', 'Mirror', 'Napkin', 'Orchard', 'Parasol', 'Quarrel', 'Receipt', 'Sparrow', 'Tailor', 'Usher', 'Vagabond', 'Waltz', 'Yardarm', 'Almanac', 'Bookmaker', 'Candle', 'Doorman', 'Epitaph', 'Fiddler', 'Gardener', 'Hatpin'],
    'whole' => ['No Questions', 'Ask My Brother', 'Rain Till Noon', 'Not My Hat', 'Back By Friday', 'Two Sugars', 'Leave The Light On', 'Somebody Knew', 'Mind The Step', 'All Of It', 'Count Again', 'He Fell', 'The Other Glove', 'Nobody Home', 'Out The Window', 'Tell Them Later', 'Half Past Late', 'Wrong Floor',
        'Keep The Change', 'Never On Paper', 'As You Were', 'Under The Stairs', 'My Learned Friend', 'It Was Dark', 'Sign Here', 'Turn The Card', 'Good As New', 'Ring Twice', 'Mother Said', 'Nothing Personal', 'Three Exits', 'Read The Will', 'Same Again', 'Without A Coat', 'Cash In Hand', 'Follow That Cab'],
    // the six families every horse in the city goes back to: name, what they are like, trip (furlongs, added), ground (added), temper, speed
    'lines' => [
        ['Old Lamplighter', 'They handle mud, and they stay when others stop.', 1.5, 1.0, -8, 0],
        ['Brass Monkey', 'Quick, early, and finished by a mile. They hate getting their feet wet.', -2.5, -0.7, 8, 1],
        ['The Magistrate', 'Sound in body and slow to anger. No tricks, no fireworks.', 0.5, 0.0, -18, 0],
        ['Gunpowder Kate', 'All the talent in the world and somebody has to sit on it.', -1.0, 0.2, 22, 2],
        ['Ferryman', 'The softer the better. In a dry summer they earn nothing.', 0.5, 1.4, 0, 0],
        ['Duke of Nowhere', 'They want a long way and a hard road under them.', 2.5, -0.9, -2, 1],
    ],
    // name, their yard, the line on the card, what they are good at (a key of MCC_TRACK_GOOD), two colours and a pattern
    'trainers' => [
        ['Agnes Tolliver', 'Tolliver Gate', 'Has never said more than nine words to a reporter.', 'young', ['#7A1F2B', '#E9DFC7', 'hoops']],
        ['Morris Pike', 'The Gasworks', 'Trains six streets from the river and says the smell keeps them awake.', 'sprint', ['#1F5B4F', '#E3B53A', 'cross']],
        ['Colonel Ashdown', 'Larkrise', 'No regiment has ever admitted to the Colonel. The horses always turn out clean.', 'firm', ['#24406E', '#F1EDE2', 'sash']],
        ['Bettina Crane', 'Low Meadow', 'If it has rained since Tuesday, look for her name.', 'wet', ['#4C7A3A', '#101013', 'halves']],
        ['Silas Oakes', 'Hangman&#39;s Hill', 'Works them up a hill until they enjoy it.', 'stay', ['#5A3A22', '#D8C08A', 'plain']],
        ['The Dunmore Sisters', 'Dunmore', 'Three of them, and they do not agree on anything but feed.', 'mares', ['#8C5AA8', '#F1EDE2', 'spots']],
        ['Ignatius Vell', 'Cloister Yard', 'Took holy orders, then took other orders.', 'nervy', ['#2B2B30', '#B8B2A2', 'cross']],
        ['Percy Longstaff', 'The Paddocks', 'Has a big winner every year and tells you about it for the other fifty weeks.', 'big', ['#B8413B', '#F1EDE2', 'stars']],
        ['Nell Harrigan', 'Tin Bridge', 'Buys what nobody wants and gives it breakfast.', 'old', ['#C46A1E', '#1B2A3A', 'hoops']],
        ['Augustin Reyle', 'Reyle Park', 'Forty boxes, a fountain, and a very good accountant.', 'big', ['#1B2A3A', '#E3B53A', 'sash']],
        ['Dorothy Sparrow', 'Mill End', 'Sends out one a week. One is usually enough.', 'mile', ['#2F7E8C', '#F2CF6B', 'halves']],
        ['Lucky Benedek', 'Under the Arches', 'Wins when it rains, when it pays, and when nobody is looking.', 'wet', ['#101013', '#4CC38A', 'spots']],
    ],
    // name, skill 0 to 4, what they are good at, the line in the book
    'jockeys' => [
        ['Tommy Wren', 4, 'held', 'Sits as still as a church until the last hundred yards.'],
        ['Ada Finch', 4, 'nervy', 'Sings to the bad ones. They like it.'],
        ['Rufus Gale', 3, 'front', 'Goes to the front and dares them.'],
        ['Constance Bright', 3, 'wet', 'Finds the only dry strip on a drowned track.'],
        ['Kit Marlow', 3, 'mile', 'Has a clock where other people have an opinion.'],
        ['Solomon Tuck', 3, 'stay', 'Rides a long race one furlong at a time.'],
        ['Peg Lafferty', 2, 'sprint', 'Out of the gate like somebody called time.'],
        ['Old Jem Crowther', 2, 'young', 'Has taught more two-year-olds than the schools.'],
        ['Hattie Moon', 2, 'front', 'One plan. It is not a secret.'],
        ['Lionel Ash', 2, 'firm', 'Likes to hear the hooves rattle.'],
        ['Wilf Duggan', 1, 'big', 'Ordinary on a Tuesday. Different with a band playing.'],
        ['Edie Sharp', 1, 'held', 'Learning. Learning quickly.'],
        ['Barney Quint', 1, 'wet', 'Cheap, brave, and usually muddy.'],
        ['Fingers Malloy', 0, 'nervy', 'Nobody asks how the name came about.'],
    ],
    // the three who sell what they hear. How often each one tells the truth is dealt anew every racing year
    'lads' => [
        ['Pocket', 'Holds horses at the gate. Fourteen, says sixteen.', ['Saw this one work at five this morning. Nobody else was up.', 'They have not let this one off the bridle in a month. Today they will.', 'My cousin does the box. Said put your shirt on.', 'Ate up every oat and tried to eat the bucket.']],
        ['Mrs Dace', 'Sells tea by the weighing room and hears everything twice.', ['The jockey had no sugar, love. That one is trying.', 'Three owners came for tea. Only one was smiling.', 'I would not say this to everybody. I would, but not for nothing.', 'They were laughing in that yard last night. You do not laugh at a loser.']],
        ['Drainpipe', 'Long, thin, always leaning on something that is about to be locked.', ['I had a look at the plates. Fresh ones. Racing ones.', 'Heard it through a wall, so you know it is honest.', 'The money for this one is coming off a boat at noon.', 'Do not look at me when you go to the window.']],
    ],
    'races' => [
        'handicap' => ['Gasworks Handicap', 'Night Porter Handicap', 'Nine O&#39;Clock Handicap', 'Coalmen&#39;s Handicap', 'Lost Property Handicap', 'Tramway Handicap', 'Pawnbrokers&#39; Handicap', 'Widow&#39;s Mite Handicap', 'Undertakers&#39; Handicap', 'Left Luggage Handicap', 'Fishwives&#39; Handicap', 'Last Orders Handicap'],
        'plate' => ['Harbour Master&#39;s Plate', 'Printers&#39; Plate', 'Lamplighters&#39; Plate', 'Old Bridge Plate', 'Grand Hotel Plate', 'Customs House Plate', 'Orchestra Plate', 'City Engineers&#39; Plate'],
        'maiden' => ['Fresh Start Maiden', 'No Previous Maiden', 'First Offence Maiden', 'Hopeful Maiden', 'Clean Slate Maiden'],
        'juvenile' => ['Shoeshine Juvenile', 'Paper Boys&#39; Juvenile', 'Choirboys&#39; Juvenile', 'Short Trousers Juvenile'],
        'top' => ['Commissioner&#39;s Cup', 'Opera House Stakes', 'Blackwater Gold Cup', 'Long Arm Stakes', 'Chandelier Stakes', 'Four Bridges Cup'],
    ],
    // courses, dealt to the cities in order: the ground's nature (drier or wetter), how stiff the finish is, a line, the outline of the track
    'courses' => [
        ['a sharp left-handed ring behind the tram depot', -0.1, 0, 'Turns tight, and the straight is over before you have found your horse.', 'oval'],
        ['salt meadow, flat as a tray', 0.6, 0, 'The sea is on three sides of it and sometimes on the fourth.', 'long'],
        ['up the hill, round the asylum, and down again', 0.0, 1, 'The last furlong climbs. Horses with nothing left find out here.', 'bend'],
        ['cinders over clay', 0.4, 0, 'Black when it is dry. Blacker when it is not.', 'oval'],
        ['a lawn with a grandstand and opinions', -0.4, 0, 'Drained by the best engineers money could frighten.', 'long'],
        ['along the old sea wall', 0.2, 1, 'A long run home into the wind.', 'bend'],
        ['a bowl cut out of the hill', 0.5, 1, 'Whatever falls on the hill ends up on the track.', 'oval'],
    ],
];
