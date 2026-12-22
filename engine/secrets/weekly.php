<?php
/**
 * What the small case of each week is put together from (secret_compose() in engine/mods/SecretsGrand.php). A case is one frame, one way in, one
 * lock and one way out, and every part leaves the next one its clue, so whatever is drawn can be solved.
 *   frames: [title, who it is about, what they lost, the end]    ins: [at, sign or '', passing line, words]
 *   locks: kind of answer => [[how it is hidden, the words around it], ...]    doors: [page, passing line]
 */
return [
    'frames' => [
        ['The Lodger Upstairs', 'a lodger', 'a violin case', 'There is no violin in it. There is a very well packed lunch. "I just like to be asked," says the lodger.'],
        ['The Baker\'s Alibi', 'a baker', 'an hour', 'The hour was from three to four, and the baker spent it dancing. You find that you are quite able to forget that.'],
        ['A Wreath for Somebody', 'a florist', 'a card off a wreath', 'The card says: not yet. The florist turns pale, laughs, and gives it to the customer who was meant to have it, who has just come in.'],
        ['The Conductor\'s Other Hat', 'a tram conductor', 'a hat', 'It is the hat of a rear admiral. The conductor asks you to say nothing on the number nine. You say nothing. You do salute.'],
        ['The Quiet Twin', 'a pair of twins', 'which one is which', 'They settle it by who remembers you. They both remember you. You leave them to it.'],
        ['The Umbrella Mender', 'an umbrella mender', 'the rain', 'It comes on as you give the thing back. Four hundred umbrellas go up in the street like applause.'],
        ['The Last Dentist', 'a dentist', 'one gold tooth', 'It is in the dentist\'s own mouth, on the left. "That," says the dentist, feeling it with a tongue, "is very embarrassing."'],
        ['The Lighted Tram', 'a night driver', 'a passenger', 'She got off at the wrong stop, thirty years ago, and married the stationmaster. They wave when the tram goes by. He had never known who at.'],
        ['The Model Railway', 'a retired signalman', 'a very small train', 'It was in the tunnel. It had been in the tunnel the whole time, with its lamps out. The signalman looks at that for longer than a toy deserves.'],
        ['The Unsent Telegram', 'a post office clerk', 'a telegram', 'It says YES. It is nine years late. The clerk delivers it anyway, on foot, in the rain, in a clean collar.'],
        ['The Borrowed Parrot', 'a landlady', 'a parrot', 'The parrot has learned the combination of a safe. It has also learned discretion. It winks.'],
        ['The Man of Straw', 'a scarecrow maker', 'a client', 'The client was a scarecrow. It had been standing in the Market for a week, and had been offered two jobs.'],
    ],
    'ins' => [
        ['paper', '', 'LOST, by {who}: {what}. [Reward], if you can keep a straight face.', 'You write to the box number. The answer comes by hand, and the ink is wet.'],
        ['map', 'chalk', '[An arrow in chalk]', 'It points at another, and that at another, and the ninth is on the back of a coat. The coat turns round. It belongs to {who}.'],
        ['map', 'window', '[A light where there was none]', 'It is a signal, and not a good one. You go up. It is {who}, with a candle, a sheet, and no idea what to do next.'],
        ['line', '', 'You are fairly sure that [somebody is following you].', 'You stop. They stop. You turn round, and it is {who}, very much ashamed, who did not like to ask.'],
        ['streets', '', 'Somebody has dropped [a glove], and then, further on, another.', 'You give back both. That was the idea. It is {who}, and there is a trouble that cannot be told to a friend.'],
        ['map', 'kite', '[A kite] with writing on it', 'You read it through opera glasses: HELP, and an address, and SORRY ABOUT THE KITE. At the address is {who}.'],
    ],
    'middles' => ['Somebody is waiting, {when}, in {where}. They saw it go. They will not come to the door in daylight.', 'The trail goes through {where}. Not at any hour, only {when}, when the other fellow is off his guard.', 'Go to {where}, {when}, and look as if you had lost something. That part will be easy.'],
    'locks' => [
        'digits 3' => [['words', 'The witness will not write it down. They say it once, looking at a tram: "{key|words}."'], ['tally', 'The witness cannot write. The witness can cut notches, and has:' . "\n" . '{key|tally}'], ['roman', 'It is on the base of a statue, among the dates, and it is not a date: {key|roman}.']],
        'word' => [['back', 'It is painted on the inside of a window, for somebody indoors to read: {key|back}.'], ['shift', 'It is a schoolroom cipher, every letter moved on by one, so that A is written B: {key|shift}.'], ['morse', 'It is being done with a spoon, on a pipe, long and short:' . "\n" . '{key|morse}'], ['acrostic', 'The witness gives you a shopping list, and tells you to look down it, not along:' . "\n" . '{key|acrostic}']],
        'tune 4' => [['stave', 'All that the witness has is a tune, hummed through a scarf:' . "\n" . '{key|stave}']],
        'person' => [['', 'The witness looks over both shoulders. "Ask for {key}," they say. "Not the others. They all look alike and they are all called something else."']],
    ],
    'asks' => ['digits 3' => 'code', 'word' => 'word', 'tune 4' => 'tune', 'person' => 'pick'],
    'doors' => [
        ['monorail.php', 'In Departures, a left luggage locker is [asking to be opened].'], ['museum.php', 'A museum attendant is [standing in front of something].'], ['gym.php', 'At the gym, a towel is hanging [over a small door].'],
        ['shops.php', 'There is a shop that [was not here on Monday].'], ['auction.php', 'One lot, says the porter, [is not in the catalogue].'], ['bank.php', 'One of the safe deposit boxes is [ticking], in a friendly way.'],
        ['lottery.php', 'The ticket booth has [a back window].'], ['education.php', 'In the school, one desk has [a lid that is locked].'],
    ],
    'hints' => ['Read again what the witness told you. The answer is all there.', 'They told you which door, too: {door}.'],
    // the letters of a hidden word, one line each
    'lines' => [
        'A' => ['Aunt seeks nephew, any', 'Apples, six, bruised'], 'B' => ['Buttons matched while you wait', 'Bacon, streaky'], 'C' => ['Coal shifted, no questions', 'Candles, a dozen'], 'D' => ['Dancing taught by post', 'Darning wool, grey'],
        'E' => ['Elderly lion, house trained', 'Eggs, if honest'], 'F' => ['French spoken, slowly', 'Flour, two pounds'], 'G' => ['Gentleman will stand in for others', 'Gin, for the cake'], 'H' => ['Hats blocked, heads measured', 'Ham, on the bone'],
        'I' => ['Ice, by the block or the yard', 'Ink, blue'], 'K' => ['Kettles soldered', 'Kippers, a pair'], 'L' => ['Ladder, short, will swap for long', 'Lemons, four'], 'M' => ['Mourners supplied, sober', 'Mustard'],
        'N' => ['Night watchman seeks day', 'Nutmeg, one'], 'O' => ['Organ, one lung, seeks player', 'Onions, not the big ones'], 'P' => ['Plumber wanted, urgently, bring boat', 'Pepper'], 'R' => ['Room to let, faces wall', 'Raisins, for the bird'],
        'S' => ['Shoes, left feet only', 'String'], 'T' => ['Tuba for sale, or will exchange for peace', 'Tea, the good one'], 'U' => ['Umbrella frames, no silk', 'Underlay, a yard'], 'V' => ['Violin lessons, neighbours have moved', 'Vinegar'],
        'W' => ['Widow of independent means has changed her mind', 'Walnuts, if in'], 'Y' => ['Yard of ale, half drunk', 'Yeast'],
    ],
    'words' => ['LAMP', 'TRAIN', 'BRIDE', 'CELLAR', 'GHOST', 'PEARL', 'VELVET', 'SILVER', 'MARBLE', 'WINTER', 'COPPER', 'SPARROW', 'HARBOUR', 'LEDGER', 'CANDLE', 'TUNNEL', 'ORCHID', 'STATUE', 'THIMBLE', 'BARREL', 'WALLET', 'MIDNIGHT', 'PILGRIM', 'SCARLET', 'FOUNTAIN', 'WHISPER'],
    'people' => ['Ada Frost', 'Barnaby Stoat', 'Celia Marsh', 'Dorian Ashe', 'Effie Lomax', 'Felix Orme', 'Greta Hobb', 'Humphrey Vane', 'Iris Calloway', 'Jonah Teague', 'Kitty Sorrel', 'Leopold Finch'],
    // what the last operator said, for everybody to put together (secret_wall_words). {n} is this game's own number
    'wall' => 'Position nine. The lamps are out and they have told me to go home. I have one line up and I mean to keep it. There were forty on that train and I stopped it. They walked. I listened to them walk. Nobody ever rang to say thank you because nobody was allowed to know my name. It is Maud. If you can hear me then you are one of theirs, or as good as. Take the number on your own line. Turn it round, last figure first. Add {n} to it. Then ring me back and say what you get. I will be here. I have always been here.',
];
