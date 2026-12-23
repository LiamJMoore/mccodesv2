<?php
/**
 * LMCodes: residents who want a room: how they live, and what comes up while they live there. The rules are in engine/mods/EstateLodgers.php. {n} is their name,
 * {h} the house.
 *
 * 'habits': key => [kind, what whoever they lodged with before says about them]. The kind sets what they pay and how often they are late.
 * 'matters': key => [kinds it happens with, title, what is said, [[button, what it costs in days of their rent, what comes of it, what happens], ...]].
 *   What comes of it: bond+1 is what they think of the player, stay+3 days on the lease, calm is no more late rent, and leave ends it there. The last answer costs nothing
 *   and is what happens if nobody answers.
 */
return [
'habits' => [
    'slippers' => ['safe', 'Wears slippers from six. Has not been late since the old King died.'],
    'jars' => ['safe', 'Keeps the rent in a jar marked RENT, next to a jar marked OTHER RENT.'],
    'stairs' => ['safe', 'Sweeps the stairs down to the street, and then a little of the street.'],
    'letters' => ['safe', 'Writes to a sister every night. The sister is said to be very bored.'],
    'early' => ['safe', 'Pays on the day before, and then worries that you might not have noticed.'],
    'cooking' => ['steady', 'Cooks for eight. Lives alone. The street has stopped asking and brought plates.'],
    'cornet' => ['steady', 'Plays the cornet until nine, and at one minute past nine you could hear a pin.'],
    'pigeons' => ['steady', 'Has pigeons. "Two," it says here, and then somebody else has written "at first".'],
    'baths' => ['steady', 'Takes long baths and sings in them. The boiler has not been the same, nor has the song.'],
    'cousins' => ['steady', 'Has a cousin to stay now and then. Never the same cousin.'],
    'dance' => ['loud', 'Gives dances. The ceiling below came down in time to the music.'],
    'cards' => ['loud', 'Has friends in for cards. Some of the friends have been there since March.'],
    'drums' => ['loud', 'Is learning the drums. Everybody who shares a wall is learning them too.'],
    'feud' => ['loud', 'Has a quarrel with the people opposite, conducted from the window, with a speaking trumpet.'],
    'trade' => ['loud', 'Does a little business from the house. Callers knock three times. All night.'],
],
'matters' => [
    'tap' => [['safe', 'steady', 'loud'], 'The tap', '{n} would not mention it, but the tap in the kitchen has been dripping since Tuesday, and has started to keep time.', [
        ['Send a plumber', 1, 'bond+1 stay+3', 'He is there for ten minutes. {n} describes them to you for twenty.'],
        ['Send a bucket', 0, '', 'It arrives with a note, "from the owner". {n} puts a plant in it.'],
        ['Let it drip', 0, 'bond-1', 'It is still dripping. It has gone up half a tone.'],
    ]],
    'cat' => [['safe', 'steady'], 'A cat has moved in', '{n} did not bring a cat. There is one, all the same, and it sits in the front window of {h} as if it were on the lease. Is that all right?', [
        ['Put the cat on the lease', 0, 'bond+1', 'The cat signs with a paw. It is a better hand than most.'],
        ['One day of rent off, for the mice', 1, 'bond+2 stay+3', '{n} reads your letter out to it.'],
        ['No cats', 0, 'bond-1', 'The cat moves next door. {n} is seen there a good deal.'],
    ]],
    'paper' => [['safe', 'steady'], 'The front room', '{n} would like to paper the front room, and has a pattern in mind. It has herons on it. There are a great many herons.', [
        ['Pay for the paper', 2, 'bond+2 stay+7', 'It is up by Sunday. You feel that you are being watched, but by something patient.'],
        ['Let them pay for it', 0, 'bond+1', 'They can only run to three walls. The herons all look at the fourth.'],
        ['No herons', 0, 'bond-1', '{n} folds up the pattern, and keeps it.'],
    ]],
    'lamp' => [['safe'], 'The light on the landing', 'The light on the landing has gone, and {n} came up the last flight on hands and knees, so as not to trouble you. They are troubling you now.', [
        ['See to it today', 1, 'bond+1 stay+3', 'You go up yourself. {n} holds the ladder with both hands and one foot.'],
        ['Tell them where the lamps are kept', 0, '', 'They change it, and leave you a receipt for nothing at all.'],
        ['Say that it is good for the knees', 0, 'bond-2', 'There is a silence. Then you hear somebody going up, slowly.'],
    ]],
    'boiler' => [['safe', 'steady', 'loud'], 'The boiler', 'The boiler at {h} has made a noise. {n} does an impression of it for you, twice, and the second one is worse.', [
        ['Have it looked at', 2, 'bond+1 stay+3 calm', 'It had a boot in it. Nobody can say whose.'],
        ['Hit it', 0, '', 'You hit it where one hits them. It thinks it over, and goes on.'],
        ['Say that they all do that', 0, 'bond-1', 'They do not all do that.'],
    ]],
    'piano' => [['steady', 'loud'], 'On the stairs', '{n} has bought a piano, and it has got as far as the second landing. Nobody at {h} has been able to go up or down since noon.', [
        ['Pay four men to shift it', 1, 'bond+2', 'It is in by dark. It is played at once, by all four of them.'],
        ['Take the banister off', 1, 'stay+3', 'It goes by with an inch to spare. The banister goes back, more or less.'],
        ['Leave it where it is', 0, 'bond-1', 'People climb over it. After a while you notice that they do it in tune.'],
    ]],
    'cousin' => [['steady'], 'The cousin', 'There is a cousin of {n}\'s at {h} who has been there for eight days. They have had their post sent on. They called you "the landlord", to your face, as if it were a kind of plant.', [
        ['Buy the cousin a train ticket', 1, 'bond+2 calm', '{n} walks them to the station, and waits to see it go.'],
        ['Tell {n} to see to it', 0, '', 'The cousin goes. A different one comes on Friday.'],
        ['Let them all stay', 0, 'bond+1 late', 'They eat {n} out of house and home. It is your house, but it is their home, and their rent.'],
    ]],
    'pigeon' => [['steady', 'loud'], 'The birds', 'The people next door to {h} have written to you about birds. It is a good letter. It uses the word "relentless" twice.', [
        ['Pay for a loft on the roof', 2, 'bond+2 stay+7', 'The birds approve. Next door write again, and it is shorter.'],
        ['Take next door a pie', 1, '', 'You do not say what sort. They do not write again.'],
        ['File the letter', 0, '', 'You start a file. By the end of the week it is a good thick one.'],
    ]],
    'ceiling' => [['loud'], 'The ceiling', 'There was a dance at {h} last night, and a chandelier has come down. Nobody was under it. {n} says that nobody had asked it to join in.', [
        ['Have it put back', 2, 'bond+1 stay+3', 'It is hung on a chain that would hold a ship. {n} takes that as leave to go on.'],
        ['They can pay for it', 0, 'bond-1 calm', 'They do, in small coins, over a week, out loud.'],
        ['Say nothing', 0, 'late', 'They have another one the next night, to raise the money for it, and lose some.'],
    ]],
    'constable' => [['loud'], 'A caller in uniform', 'A constable has been to {h} about the noise, stayed until three, and gone home without a hat. {n} would like to know what you want done with the hat.', [
        ['Send it back, with something in it', 1, 'bond+1 calm', 'It is the most satisfactory complaint that the constable has ever looked into.'],
        ['Let {n} keep it', 0, 'bond+2', 'It is worn at the next one. So is the constable, very nearly.'],
        ['Tell them to be quiet', 0, 'bond-1 calm', 'They are. You had not known that somebody could be quiet at you.'],
    ]],
    'offer' => [['safe', 'steady'], 'A better address', '{n} has been offered a room in a better street, by somebody who said that yours was "characterful". They have come to tell you, and they are standing there as though you might say something.', [
        ['A day off, to stay', 1, 'bond+1 stay+7', '"I never cared for that street," says {n}, before you have finished.'],
        ['Say that you would be sorry', 0, 'stay+3', 'They go pink. They had hoped that you would be sorry.'],
        ['Wish them luck', 0, 'leave', 'They shake hands. They leave the place so clean that it looks unlived in, which it now is.'],
    ]],
    'callers' => [['loud'], 'Three knocks', 'Somebody has been knocking three times at {h}, and somebody else has started knocking four. {n} asks you, very politely, whether you know what four means.', [
        ['Have a second lock put on', 1, 'bond+2 stay+3', 'It is a good lock. The knocking goes to a house with a worse one.'],
        ['Ask around', 0, 'bond+1', 'It means that somebody cannot count. {n} is very relieved.'],
        ['Say that you know nothing about it', 0, 'late', 'Nor does {n}, by the end of the week, and it has cost them something.'],
    ]],
],
];
