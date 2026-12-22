<?php
/**
 * The ready-made city, part three: crimes, in the order a player grows into them.
 *
 * [name, brave, cash, chance, minutes in jail, jail reason, how it starts, it works, it fails, caught, extras]
 *
 * 'chance' is the chance of success, in percent, for a player who has only just got enough brave to try. It becomes
 * a formula of the kind staff write (world_formula() in World.php), rising with level, with practice and a little
 * with will. Experience is the cash divided by eight, so cash per brave sets the pace of the whole game: about $50 a
 * brave at level 1, $80 at 10, $150 at 20. Names use letters and spaces only, as the staff pages require.
 */
return [
    'Loose Change' => [
        ['Check the telephone boxes', 1, 48, 80, 2, 'Loitering near a telephone', 'You try the returned coins drawer in every box from the station to the square. ', 'Somebody hung up in a hurry. You collect ${money}.', 'Two buttons and a boiled sweet. You eat the sweet.', 'A constable asks who you were calling. You cannot think of anybody.'],
        ['Empty the wishing well', 1, 58, 68, 3, 'Theft of wishes', 'You roll up one sleeve and look at the water as if you were sad. ', 'You come up with ${money} and a wet elbow. A few people will not be getting ponies.', 'Somebody has been here first. There is a note in the well that says SORRY.', 'You are up to the shoulder when the verger clears his throat.'],
        ['Short change the bus conductor', 2, 108, 72, 4, 'Fare irregularities', 'You pay with a large note, change your mind twice and ask about the weather. ', 'He gets off at the depot ${money} lighter, wondering about the weather.', 'He has done this route for thirty years. He counts it back to you slowly.', 'He rings the bell four times. It turns out that means something.'],
    ],
    'Light Fingers' => [
        ['Pick a pocket on the platform', 2, 122, 64, 5, 'Pickpocketing', 'The ten past six is late and everybody is looking up the line. ', 'A wallet comes away like a page from a calendar. ${money}.', 'You come away with a handkerchief. It has been used.', 'The hand in the pocket is yours. The hand on your wrist is not.'],
        ['Lift a coat from the cafe', 3, 150, 68, 6, 'Leaving in the wrong coat', 'You hang up your bad coat, drink a tea, and put on a better one. ', 'There is ${money} in the lining, and an umbrella comes with it.', 'It does not fit. You put it back, and nobody will ever know how honest you were.', 'The owner is behind you in the queue, in his shirtsleeves.', ['item' => 'umbrella']],
        ['Swap a suitcase at the station', 4, 268, 62, 8, 'Taking the wrong case', 'Same brown leather, same brass corners. You set yours down beside it. ', 'His has ${money} in it. Yours has bricks. He will find it heavier than he remembers.', 'You swap them twice by accident and leave with the bricks.', 'His is ticking. The police are very interested in why you have it.'],
    ],
    'Street Hustle' => [
        ['Run a shell game', 3, 195, 62, 5, 'Running a game of chance without the chance', 'Three walnut shells, one pea, an orange box, and a friend in the crowd who keeps winning. ', 'The pea is in your cuff. The ${money} is in your pocket.', 'A boy of nine finds the pea three times running. The crowd likes him more than you.', 'The friend in the crowd was a policeman. He was very convincing.'],
        ['Sell a watch that stops on Tuesday', 5, 355, 61, 8, 'Selling a watch', 'You open your coat. The lining ticks. ', '${money} for a gold watch. It is a watch. Two of those words were free.', 'He holds it to his ear, then to yours. You both listen to nothing.', 'The buyer is a watchmaker. His brother is a sergeant.'],
        ['Fix a card table', 6, 455, 58, 10, 'Holding a fifth ace', 'A back room, a green lamp, four serious faces and a deck you brought yourself. ', 'You lose the small hands with good grace and win the big one. ${money}.', 'Somebody else has also brought a deck. You break even and part with respect.', 'There are five aces on the table, and everybody is looking at the one from your sleeve.'],
    ],
    'After Hours' => [
        ['Crack the newsagents till', 6, 430, 63, 10, 'Breaking and entering a newsagents', 'The back window has a latch that was old when the shop was new. ', 'The drawer gives ${money} and a small, satisfied ding.', 'He has banked it. You read tomorrows paper and go home.', 'The bell over the door works. You had wondered.', ['item' => 'lighter']],
        ['Strip a parked van', 7, 520, 64, 12, 'Possession of most of a van', 'Four bolts a wheel, two men, one jack and a street with no lamp. ', 'In eleven minutes it is ${money}, on bricks.', 'It belongs to the undertaker. You put the wheels back on, and take your hat off.', 'There was somebody asleep in the back. He is awake now, and shouting.', ['item' => 'spring']],
        ['Burgle a dentist', 9, 680, 62, 14, 'Burglary with rinsing', 'Third floor, frosted glass. The chair looks at you all the way across the room. ', '${money} from the cash box, and a gold tooth from a dish. You do not ask the dish.', 'The safe is full of plaster teeth. They seem to find it funny.', 'You knock over the gas. When you wake up everybody is in uniform.', ['item' => 'goldtooth']],
    ],
    'Motor Trade' => [
        ['Hotwire a saloon', 10, 860, 62, 15, 'Taking a motor car', 'Red to black, brown to earth, and a short prayer to whoever made the choke. ', 'It goes to Marlow Garage blue and leaves grey. Your end is ${money}.', 'It starts, coughs, and dies outside the police station. You walk away whistling.', 'The horn sticks. All the way down the hill, the horn sticks.'],
        ['Move a stolen limousine', 12, 1090, 62, 18, 'Driving a car with a flag on it', 'Forty feet of black paint, and it has to cross town as if it belonged to you. ', 'You are saluted twice. The buyer pays ${money} and asks for the flag.', 'A wedding gets in. You drive them to the church, because what else can you do.', 'It is the mayors. He is in it.'],
        ['Hijack a cigarette lorry', 14, 1230, 60, 20, 'Interfering with the supply of tobacco', 'A plank across the road, a red lamp and a hat that looks official from a distance. ', 'The driver takes his time untying himself. ${money}, and a carton for the road.', 'The lorry is full of cabbages. You wave him on. He offers you a cabbage.', 'There is a second lorry behind it. It is full of excisemen.', ['item' => 'carton']],
    ],
    'Paper' => [
        ['Print theatre tickets', 11, 960, 64, 15, 'Forging an evening out', 'Row F, the stalls, for a play that sold out in March. The ink is still a little wet. ', 'You sell them on the steps for ${money}. The play is not good. You feel less bad.', 'You have printed the wrong night. In fairness, so did the theatre.', 'You sell two to the author.'],
        ['Forge a run of union cards', 15, 1390, 61, 20, 'Forgery', 'Two hundred cards, one kitchen table, and a notary seal that was only resting. ', 'Every one of them gets a day at the docks. ${money}, and you keep the seal.', 'You spell BROTHERHOOD three different ways and burn the lot.', 'The shop steward has card number 114. So do you.', ['item' => 'seal']],
        ['Pass a cheque at a good bank', 17, 1690, 58, 24, 'Uttering a cheque', 'New shoes, old name, and a signature you have practised until it is better than his. ', 'The teller calls you sir and counts out ${money}.', 'The teller calls for the manager. The manager calls for a chair. You call it a day.', 'It is his bank. It is his brother in law. It is, he points out, his pen.'],
    ],
    'Protection' => [
        ['Explain insurance to a butcher', 16, 1500, 65, 20, 'Selling insurance', 'It would be a shame, you say, if something happened to all these sausages. ', 'He agrees that it would. ${money}, in greaseproof paper.', 'He goes on sharpening the knife. You buy two chops and leave.', 'He is already insured, with somebody larger. They send for the police to save time.'],
        ['Collect from the fish market', 18, 1800, 62, 25, 'Demanding money with haddock', 'Five in the morning, forty stalls, and every one of them has an excuse. ', 'Thirty nine excuses and ${money}. The money smells, as money does.', 'They have clubbed together and bought a dog.', 'The ice is slippery. You are arrested lying down.'],
        ['Burn a ledger and not the building', 20, 2150, 60, 28, 'Arson, mostly on purpose', 'Third shelf, green spine. One book, one match, one bucket of sand in case. ', 'It goes up like a rumour. Somebody grateful pays you ${money}.', 'It was the wrong green. Somewhere a recipe collection is gone forever.', 'The bucket was not sand.'],
    ],
    'Contraband' => [
        ['Land crates on the mudflats', 19, 1990, 63, 25, 'Boating without lights', 'No moon, an outgoing tide, and a lamp that shows for one second in every sixty. ', 'Twelve crates ashore, and ${money} from a man who never gives a name.', 'The tide has gone further out than you were told. You wait nine hours with the seagulls.', 'The lamp that answers yours belongs to the coastguard.', ['item' => 'cloth']],
        ['Move penicillin off the books', 22, 2380, 61, 30, 'Theft of medical supplies', 'The hospital counts it on Fridays. This is Thursday. ', 'It ends up where it is needed, by way of ${money}. You keep one back.', 'Sister Agnes is sitting on the crate. She looks as if she has been there some time.', 'It turns out they have started counting it on Thursdays.', ['item' => 'penicillin']],
        ['Run guns under the oysters', 25, 2860, 59, 35, 'Gun running, with lemon', 'Forty barrels. Thirty nine are oysters. You have been told which one and you have forgotten. ', 'It is the ninth. ${money}, and nobody shucks anything they should not.', 'The buyer opens a barrel, eats six and changes his mind.', 'Customs would like a dozen for the table. They choose the ninth.', ['item' => 'tube']],
    ],
    'High Society' => [
        ['Clear the cloakroom at an auction', 24, 2640, 64, 30, 'Handling furs', 'You are wearing white gloves and nobody has ever looked at the face above white gloves. ', 'You leave by the kitchens with ${money} and a silver case that closes like a secret.', 'You are handed so many coats that you cannot get to the pockets. Somebody tips you.', 'Lot forty one is a painting of you. It is only just been finished.', ['item' => 'silvercase']],
        ['Blackmail a councillor', 28, 3480, 60, 40, 'Correspondence', 'One photograph, one envelope, one bench in the park. You feed the ducks. ', 'He sits, sighs and leaves ${money} in a newspaper. He even thanks you for the ducks.', 'He looks at the photograph and asks if he can have a copy.', 'The ducks scatter. There is a detective under the willow and another in the boat.', ['item' => 'miniature']],
        ['Lift the Contessa pearls', 32, 4100, 58, 45, 'Dancing with intent', 'She waltzes. You waltz. There are forty two pearls and one small clasp. ', 'By the last bar they are in your glove. ${money}, one crystal and one black pearl you could not give up.', 'They are paste. She whispers the name of the man who has the real ones, and winks.', 'She has danced with better thieves than you. She holds your hand until they come.', ['item' => 'pearl', 'crystals' => 1]],
    ],
    'The Big Board' => [
        ['Stop the mail train', 36, 5250, 60, 50, 'Delaying the post', 'A glove over the green lamp, a battery on the red. Out in the fields, she starts to slow. ', 'Fourteen sacks over the parapet in three minutes. Your share is ${money}.', 'It is the wrong train. Two hundred trippers wave. You wave back.', 'The fourth sack has a sergeant in it.'],
        ['Empty the casino cage', 41, 6250, 58, 60, 'Winning too much', 'The lights fail for ninety seconds on the first of the month. You know, because you pay for it. ', 'When they come back the cage is short by ${money}. You are at the bar, asking what happened.', 'They have bought a generator.', 'The lights come back at eighty seconds. Everybody is looking at the same thing.', ['item' => 'chip']],
        ['Take the night deposit at Vault Street', 46, 7300, 57, 70, 'Withdrawals', 'Two years to learn the rota, a week to dig, one night to do it. ', 'The door opens like a held breath. ${money}, and two crystals from a box with no number.', 'You come up in the bakery next door. The bread is very good.', 'They let you finish digging. They have sandwiches with them.', ['crystals' => 2]],
        ['Elect a mayor', 50, 8900, 56, 80, 'Democracy', 'Four thousand votes, six graveyards and a very tired man with a fountain pen. ', 'It is a landslide. His Honour is grateful to the sum of ${money}.', 'Your man wins fairly. Nobody owes you anything. It is the worst night of your career.', 'The dead have voted twice. One of them has complained.'],
    ],
];
