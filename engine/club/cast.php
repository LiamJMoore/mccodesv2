<?php
/**
 * LMCodes: who there is to book, to hire and to be visited by at a player's club (engine/mods/Club.php).
 *
 * acts:   key => [name, figure, temper, [what they like in a night], what they cannot stand, fame when nobody has helped them, key of the act they cannot share a bill with, line]
 * staff:  key => [name, post, skill 1 to 3, wage in tenths of a unit, quirk, line, what you find out when they have been with you a while]
 * stars:  key => [name, trade, what brings them out, line]
 * The keys are stored with the clubs. Change the words freely, not the keys.
 */
return [
    'acts' => [
        'marrow' => ['Ines Marrow', 'singer', 'gloomy', ['quiet'], 'cheap', 120, 'vera', 'Sings as though the bailiffs are in the next room. They have been.'],
        'moon' => ['The Half Moon Seven', 'band', 'sweet', ['loud', 'cheap'], 'quiet', 60, 'coal', 'There are five of them. It is a sore point.'],
        'pell' => ['Augustin Pell', 'piano', 'proud', ['rich', 'quiet'], 'cheap', 210, 'toller', 'Will not play a piano that another person has leaned on.'],
        'annie' => ['Tin Roof Annie', 'singer', 'wild', ['loud', 'cheap'], 'rich', 90, 'vantage', 'Learned to sing over the rain, and has never turned it down.'],
        'brandt' => ['The Quarrelling Brandts', 'duo', 'wild', ['strange', 'loud'], 'quiet', 70, 'locke', 'Brothers. One song in three gets to the end.'],
        'lazar' => ['Lazar and His Regrets', 'trio', 'gloomy', ['quiet', 'strange'], 'loud', 110, 'saints', 'A trio. He used to have more regrets, but two found work.'],
        'vantage' => ['Dolly Vantage', 'singer', 'sharp', ['rich', 'loud'], 'strange', 260, 'annie', 'Counts the house from the stage, and has never been wrong.'],
        'coal' => ['The Coal Exchange', 'band', 'sharp', ['cheap', 'loud'], 'rich', 80, 'moon', 'Eight colliers with brass. They charge by the lung.'],
        'ash' => ['Whispering Tom Ash', 'singer', 'nervous', ['quiet', 'cheap'], 'loud', 50, 'eels', 'You will have to stop chewing.'],
        'finch' => ['Orla Finch', 'piano', 'nervous', ['quiet', 'strange'], 'cheap', 35, 'pell', 'Nineteen years old. Plays like a widow.'],
        'indiff' => ['The Great Indifferent', 'magic', 'proud', ['strange', 'rich'], 'cheap', 130, 'zita', 'A conjuror who does not mind if you see how it is done.'],
        'saints' => ['The Saints of Slag Lane', 'band', 'sweet', ['loud', 'strange'], 'rich', 75, 'lazar', 'A funeral band. They have lately been asked to do the other thing.'],
        'vera' => ['Vera Nightjar', 'singer', 'proud', ['rich', 'quiet'], 'loud', 320, 'marrow', 'Has a clause about ice, a clause about draughts, and a clause about clauses.'],
        'cobb' => ['Blind Drunk Cobb', 'squeeze', 'wild', ['cheap', 'strange'], 'rich', 45, 'sable', 'Is neither. The accordion is genuine.'],
        'pearl' => ['The Pearl Divers', 'trio', 'sweet', ['strange', 'quiet'], 'cheap', 100, 'swing', 'Three voices, one breath, and a very long note.'],
        'sable' => ['The Sable Four', 'band', 'proud', ['rich', 'strange'], 'cheap', 230, 'cobb', 'Dinner jackets. They will tell you who made them.'],
        'black' => ['Juno Blackwater', 'horn', 'gloomy', ['strange', 'quiet'], 'loud', 150, 'crumb', 'Plays the trumpet facing the wall. The wall has been in tears.'],
        'crumb' => ['Lidia Crumb', 'singer', 'sharp', ['cheap', 'strange'], 'rich', 65, 'black', 'Songs about landlords. Several have attended.'],
        'eels' => ['The Electric Eels of 1911', 'band', 'wild', ['strange', 'loud'], 'quiet', 55, 'ash', 'Founded last spring.'],
        'swing' => ['Father Swing', 'horn', 'sweet', ['loud', 'cheap'], 'strange', 95, 'pearl', 'Was ordained. Was asked to stop.'],
        'locke' => ['The Misses Locke', 'duo', 'nervous', ['rich', 'quiet'], 'loud', 140, 'brandt', 'Harmonies so close that a doctor was once sent for.'],
        'toller' => ['Bram Toller', 'piano', 'gloomy', ['cheap', 'quiet'], 'strange', 40, 'indiff', 'Plays the last tram home, with all of the stops.'],
        'zita' => ['Zita on Thursdays', 'singer', 'sharp', ['strange', 'rich'], 'quiet', 170, 'rook', 'Available all week. It is only a name.'],
        'rook' => ['Rook and Candle', 'duo', 'sweet', ['quiet', 'cheap'], 'loud', 30, 'zita', 'One guitar, one candle, and nothing left over for a match.'],
    ],
    'staff' => [
        'gethin' => ['Gethin Oakes', 'door', 1, 8, 'soft', 'Was a bailiff. Says sorry before he does it.', 'He lets in anybody who looks cold. The room is kinder for it, and slower to pay.'],
        'mags' => ['Mags Tully', 'door', 2, 14, 'memory', 'Never forgets a face, or what it said behind her back.', 'She keeps a book of everybody she has thrown out. It has helped her to spot a policeman.'],
        'bishop' => ['The Bishop', 'door', 3, 22, 'fists', 'Nobody has asked him what of.', 'He goes to evening classes in pastry. Say nothing.'],
        'lenny' => ['Lenny Two-Coats', 'door', 1, 5, 'bribe', 'Cheap. The reason is in the second coat.', 'He takes a little from everybody he lets in. So does everybody he lets in.'],
        'ivo' => ['Ivo Stang', 'door', 2, 12, 'temper', 'Good with trouble. Good at it, too.', 'The trouble he is good with is usually somebody who has looked at him.'],
        'sal' => ['Sal Verrick', 'bar', 1, 7, 'heavy', 'Pours like a friend. Your shelves will notice.', 'Sal cannot leave a glass half empty. The room loves it. The cellar does not.'],
        'concha' => ['Concha Bright', 'bar', 2, 13, 'ears', 'Hears everything from behind the taps.', 'She writes some of it down. She has offered you the good pages.'],
        'aldous' => ['Aldous Finn', 'bar', 3, 21, 'artist', 'Eleven minutes a drink. People wait.', 'He trained as a chemist. He has asked you not to ask.'],
        'peg' => ['Peg Lomax', 'bar', 2, 10, 'till', 'Quick hands. Count the drawer.', 'The drawer is short by the same amount each night. There is a sister in a sanatorium, and it is true.'],
        'roman' => ['Roman Lisle', 'bar', 1, 6, 'looks', 'Half the room comes to look at him. He cannot mix a thing.', 'He cannot read the labels. He has been guessing by colour.'],
        'edie' => ['Edie Sparrow', 'host', 1, 7, 'green', 'Her first job. She has read a book about it.', 'It was the wrong book, but she has nearly finished it.'],
        'castor' => ['Castor Vane', 'host', 3, 24, 'names', 'Knows who people are, and who they were.', 'He was one of them himself, once, under another name. Famous people come to be polite to him.'],
        'hollis' => ['Hollis Dray', 'host', 2, 13, 'steady', 'Used to run a hospital ward. Says that this is similar.', 'Nothing surprises Hollis. The nights that Hollis runs alone go nearly as well as yours.'],
        'minna' => ['Minna Rusk', 'host', 2, 11, 'gossip', 'Tells you everything. Tells everybody everything.', 'If the other side is planning something, Minna will have it by Tuesday. So will they, about you.'],
        'tobit' => ['Tobit Crane', 'host', 1, 4, 'spy', 'Late of The Second Wife. Left on good terms, he says.', 'He never left. He is paid twice, and is good at neither.'],
    ],
    'stars' => [
        'orme' => ['Lavinia Orme', 'of the pictures', 'rich', 'Has died in eleven films and complains about the parts.'],
        'dace' => ['Kid Dace', 'the bantamweight', 'loud', 'Undefeated since they changed the rules about chairs.'],
        'holm' => ['Judge Holm', 'of the high court', 'quiet', 'Is not here. You have not seen him.'],
        'perpet' => ['Perpetua Voss', 'the aviator', 'strange', 'Came down in a field in March and has been telling it ever since.'],
        'gant' => ['Sir Aubrey Gant', 'of Gant\'s Soap', 'cheap', 'Is worth nine million and wants to know what the coat hook costs.'],
        'mirel' => ['Mirelle Sant', 'the novelist', 'quiet', 'Is putting you all in a book. Nobody comes out of it well.'],
        'brode' => ['Alderman Brode', 'of the licensing committee', 'cheap', 'Has a glass in each hand, to keep his hands where you can see them.'],
        'tasker' => ['Whit Tasker', 'the racing driver', 'loud', 'Left the motor running. Left it on the pavement.'],
        'contess' => ['The Contessa Ruy', 'by her own account', 'strange', 'No country has been found that will say so too.'],
        'lomond' => ['Hal Lomond', 'the voice of the wireless', 'rich', 'Everybody turns round when he orders. Nobody knew that he was short.'],
    ],
];
