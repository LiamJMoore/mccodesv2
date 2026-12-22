<?php
// Every word the darkroom uses. Nobody types anything there: a demand is a line from this list, and so is the answer to it.
// None of the small sins below is anybody's real secret: those belong to engine/souls/, and are told, not photographed.
return [
    // what a character was caught at, one each: the caption under the print
    'souls' => [
        'con' => 'crossing his own picket line, for the soup', 'perpetua' => 'stamping a crate she had not opened, and patting it', 'duke' => 'losing at arm wrestling to a schoolgirl',
        'lazar' => 'ageing a chair with a bicycle chain', 'delphine' => 'putting a piano out of tune, at night, at an address on her own list', 'ruth' => 'asleep at the furnace, sitting bolt upright',
        'pip' => 'holding the ladder for a burglar', 'cosimo' => 'wearing the gentleman\'s other coat, in a queue for chips', 'imogen' => 'selling a teaspoon with a crest on it, one of eleven',
        'augusta' => 'stamping "Refused" on a letter from her own sister', 'barnaby' => 'buying a suit off the peg', 'jory' => 'rowing a bath round the harbour, in full uniform',
        'bill' => 'fainting at the dentist\'s', 'isaura' => 'cutting a sandwich with somebody\'s ancestral sword', 'fabian' => 'practising an apology in a shop window',
        'noor' => 'waving at a train that is not supposed to exist', 'wendell' => 'letting himself in through a window of the building he has every key to', 'mags' => 'watering the good whisky, and apologising to it',
        'ottilie' => 'winning at cards against the night porter, on a table that was not free', 'tobit' => 'locked out', 'nib' => 'writing a letter to her own problem page',
        'hob' => 'getting into a taxi by the wrong door', 'vesper' => 'reading a lodger\'s post over a kettle', 'dinah' => 'dealing herself a fortune on an empty table, and sweeping it up again',
        'solly' => 'betting on the other corner', 'ansel' => 'buying a fish, and wetting his hair', 'morag' => 'running a rowing boat aground, on a pond',
        'cuthbert' => 'walking on the grass', 'ilse' => 'reading her horoscope through a very expensive lens', 'bram' => 'taking the stairs',
        'nettie' => 'opening a tin, and calling it a recipe', 'blaise' => 'smoking on the fire escape in a borrowed halo of light', 'emil' => 'being carried up the mountain, by the cable car, asleep',
    ],
    // what a resident was caught at. Which of these it is goes by the number of the print
    'folk' => ['taking a parcel that was addressed next door', 'moving the lamp in front of somebody else\'s stall', 'counting the collection plate, twice, with one hand', 'coming out of the pawn shop with somebody else\'s trombone',
        'paying a man to lose a dog', 'selling the same bicycle to two people', 'putting a brick back where a brick had not been', 'signing a hotel register with a flourish, and the wrong name', 'letting the air out of the constable\'s tyres',
        'swapping the labels on the good wine', 'drinking with a landlord they had sworn to ruin', 'changing the price on a ticket with a pencil', 'burying something small, and saying a few words', 'at a window, with a list, crossing out a name',
        'shaking hands with both sides', 'climbing down a drainpipe in evening dress'],
    // what is seen on the lookout for the people of the city: vague, plainer, plain
    'sight' => [
        ['Somebody is standing where nobody stands.', 'They look up the street, then down it, then at their shoes. It is a guilty way to look at shoes.', 'There. If you live to be ninety you will not get it better than this.'],
        ['A door opens a hand\'s width, and stays there.', 'A sleeve, and then a face over it, as pleased as a cat.', 'The lamp swings round of its own accord and does you a kindness.'],
        ['Two voices. One of them is saying "Nobody will ever know".', 'You find a gap between the bins. It is not a dignified gap.', 'They turn, quite slowly, into the light, like somebody in a painting.'],
        ['A hat goes by on the other side of a wall. There is somebody under it, going carefully.', 'You take off your shoes and go along your own side.', 'A gap in the wall, one brick wide, and all of it in the middle of the gap.'],
    ],
    'blank' => ['Two cats, and a disagreement between them.', 'A man came out, looked at the moon, and went in again. You have a picture of the moon.', 'Rain on a step, for an hour. It was very well behaved.', 'Somebody was up to something, two streets away. You heard about it from a boy.'],
    'spotted' => ['A bottle rolls away from your foot, down eleven steps, one at a time. When you look up they have gone.', 'The flash goes off by itself. Everybody behaves impeccably from then on.', 'You sneeze. "Bless you," says a voice, and a door shuts.', 'A dog finds you, and is delighted, and says so.'],
    // the opening line of a demand. The holder picks one
    'lines' => ['There is a picture of you. It is a good one. You look busy.', 'I was only admiring the view, and there you were in the middle of it.', 'No names and no unpleasantness. I am sure we both have places to be.', 'I collect photographs. I had no idea I was collecting you.',
        'My aunt says I should give it back. My aunt does not know what it would fetch.', 'This is hardly even a photograph. It is more of a conversation.', 'The paper would spell your name wrong. I would hate that for you.', 'You take a lovely picture. Somebody has.'],
    // how somebody computer-run answers, by temper: [pays, will not]
    'answers' => [
        'dry' => ['"I have paid more for worse portraits." The envelope is exactly right, to the penny.', '"Print it. Use the left side, it is my better one."'],
        'warm' => ['"Oh, you had me worried, I thought it was something serious." The money comes with a slice of cake.', '"No, love," kindly, and shows you the door, and the step.'],
        'gruff' => ['The money is thrown, not handed. It is all there.', '"No." You wait for the rest of the sentence. That was the sentence.'],
        'grand' => ['"One settles one\'s accounts." It arrives on a tray.', '"Publish," with a wave of the hand, "and be bored."'],
        'shy' => ['It is pushed under your door, with a note that says sorry.', 'They go very white, and then, quite quietly, they say no.'],
        'sharp' => ['"Fine. Count it here, I am not having you back." You count it there.', '"I know your face, I know your street, and I know what day your bins go out."'],
    ],
    // under the print in the paper. {n} is the name
    'heads' => ['Seen About Town', 'Our Photographer Was Passing', 'Who Is This, And Why', 'A Likeness', 'Out Late'],
];
