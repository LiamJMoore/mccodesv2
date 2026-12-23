<?php
declare(strict_types=1);

/**
 * Operations, written down: what the eight are, who each one needs, and how its night goes. How they are planned,
 * prepared and played is in Syndicate.php.
 *
 * A night has three moments. Each is [title, what is drawn (SyndicateArt.php), the preparation that helps, the two
 * roles that carry it, what the crew sees, the three ways through it (careful, as planned, bold), and what is said when
 * it goes well, when it goes badly wrong, and when it only nearly does].
 */
const MCC_SYN_ROLES = [                    // role => [who they are, stat, counter their practice comes from, what they do, the preparation they are twice as good at, a word for the stat]
    'brains' => ['Planner', 'IQ', 'heists', 'Knows every step, and settles a split vote.', 'away', 'IQ'],
    'wheels' => ['Driver', 'agility', 'cars_stolen', 'Gets everybody there, and more to the point, back.', 'away', 'agility'],
    'arms' => ['Muscle', 'strength', 'fights_won', 'Lifts what is heavy and moves who is in the way.', 'tools', 'strength'],
    'hands' => ['Fitter', 'labour', 'crafted', 'Opens it, wires it, puts it back together.', 'tools', 'labour'],
    'front' => ['Front', 'guard', 'missions', 'Walks in and talks as if they own the place.', 'scout', 'guard'],
    'eyes' => ['Lookout', 'agility', 'crimes', 'Sees it first and says it quietly.', 'scout', 'agility'],
];
const MCC_SYN_PREP = [                     // strand => [name, what it is, what a turn at it is called]
    'tools' => ['Tools', 'Keys, crates, uniforms, a van that starts', 'Work on the tools'],
    'scout' => ['Scouting', 'Who goes in, who comes out, and when nobody does', 'Go and watch the place'],
    'away' => ['Getaway', 'The road out, the second road out, somewhere to stop', 'Drive the way out'],
];
/** level: of the gang. mult: what the house makes of it, and what it costs. par: the stat at which somebody neither helps nor hurts. */
const MCC_SYN_PLANS = [
    'count' => ['name' => 'The Short Count', 'level' => 1, 'hours' => 12, 'par' => 30, 'mult' => 1.0, 'respect' => 2, 'xp' => 40, 'jail' => 8, 'loot' => 1500, 'crew' => ['front', 'hands'], 'art' => 'market',
        'about' => 'The fish market counts its takings twice: once on the floor, once in the office. Between the two there is a corridor.',
        'beats' => [
            ['The floor', 'street', 'scout', ['front', 'hands'], 'Five in the morning. Wet boards, loud men, and a cash trolley with one bad wheel.', ['Wait for the bell', 'Walk beside the trolley', 'Offer to push it'], 'Nobody looks twice at somebody in a wet apron.', 'The foreman knows every apron on this floor, and not that one.', 'A porter asks who you are. You are the new one, you say. He says he is the new one.'],
            ['The corridor', 'inside', 'tools', ['hands', 'front'], 'Eleven yards between two doors. The boxes go in full. They have to come out looking it.', ['Take from the bottom', 'Swap one box in four', 'Swap the lot'], 'Ice and paper weigh the same as money, near enough.', 'The bottom falls out of a box, and it is one of yours.', 'A box sticks. It takes a minute, and you had half of one.'],
            ['The tide', 'away', 'away', ['front', 'hands'], 'The office will count again in six minutes. The van is behind the smokehouse.', ['Leave with the last lorry', 'Out through the smokehouse', 'Straight across the slip'], 'By the time they are counting, you are two streets away and smell of herring.', 'The van is boxed in by a man selling eels, and he will not be hurried.', 'Somebody shouts. It may not be at you. Nobody waits to find out.'],
        ]],
    'crates' => ['name' => 'Six Crates of Nothing', 'level' => 1, 'hours' => 24, 'par' => 60, 'mult' => 1.0, 'respect' => 3, 'xp' => 60, 'jail' => 10, 'loot' => 3000, 'crew' => ['brains', 'hands', 'eyes'], 'art' => 'depot',
        'about' => 'Six crates of fine china, insured for a great deal, are to be lost in a fire. There is no china. There has to be a fire.',
        'beats' => [
            ['The delivery', 'street', 'scout', ['eyes', 'brains'], 'The depot signs for six crates. The night man likes to read what he signs.', ['Bring them with the evening rush', 'Bring them at ten, with papers', 'Ask him to help unload'], 'He signs. He even writes "heavy" beside it.', 'He asks to see inside one. Just the one.', 'He counts five. You count six. It takes a while to agree.'],
            ['The spark', 'inside', 'tools', ['hands', 'eyes'], 'It must start in one corner, look like the wiring, and leave the building standing.', ['A slow candle', 'The old fuse box', 'The fuse box and the paint shelf'], 'One corner, a lot of smoke, and a wall that will be talked about.', 'It starts in one corner. Then it starts in the other three.', 'It goes out. Somebody has to go back in and be cleverer.'],
            ['The man from the insurance', 'away', 'away', ['brains', 'eyes'], 'He arrives before the ash is cold, with a small brush and a large notebook.', ['Let him find it all himself', 'Walk him round it', 'Ask for more than it was worth'], 'He writes the figure you had in mind, and shakes your hand with a black glove.', 'He holds up a nail. Fine china, he says, is not packed with nails like these.', 'He will need a second visit. He may bring somebody.'],
        ]],
    'choir' => ['name' => 'The Borrowed Choir', 'level' => 2, 'hours' => 24, 'par' => 150, 'mult' => 1.2, 'respect' => 4, 'xp' => 80, 'jail' => 12, 'loot' => 6000, 'crew' => ['wheels', 'front', 'arms'], 'art' => 'border',
        'about' => 'Nobody searches a coach full of people singing. The choir think they have won a competition. The coach has a second floor.',
        'beats' => [
            ['The loading', 'inside', 'tools', ['arms', 'front'], 'Forty singers, forty bags, and twelve long boxes that are not on any list.', ['Load at the depot, before them', 'Load with the bags', 'Have the tenors carry'], 'The boxes are under the floor and the altos are on top of it.', 'A tenor puts his foot through the floor and asks what the boxes are.', 'It will not all go in. Two boxes ride up front with a coat over them.'],
            ['The barrier', 'street', 'scout', ['front', 'wheels'], 'A lamp comes along the windows. A dog comes along behind the lamp.', ['Say nothing, look bored', 'Have them sing', 'Ask the officer for a request'], 'By the second verse he has taken his cap off.', 'The dog has never cared for music, and sits down exactly where it should not.', 'He wants the luggage list. You have one. It is for another choir.'],
            ['The concert', 'away', 'away', ['wheels', 'arms'], 'There is no concert. There is a yard, a lorry, and forty people with sheet music.', ['Find them a church', 'Change lorries while they rehearse', 'Leave them the coach'], 'They sing to an empty church and say it was their best.', 'The conductor has rung the competition. The competition has rung the police.', 'One of them follows the lorry in a taxi, wanting his bag.'],
        ]],
    'water' => ['name' => 'Low Water', 'level' => 4, 'hours' => 36, 'par' => 400, 'mult' => 1.4, 'respect' => 6, 'xp' => 110, 'jail' => 14, 'loot' => 9000, 'crew' => ['hands', 'arms', 'eyes', 'wheels'], 'art' => 'tunnel',
        'about' => 'Twice a year the river drops far enough to show an iron door. Behind it, a tunnel. Above that, the bonded store. The door is open for ninety minutes.',
        'beats' => [
            ['The iron door', 'street', 'tools', ['hands', 'eyes'], 'Mud to the knee and a hinge that last moved for a king.', ['Oil it and wait', 'Cut the bottom hinge', 'A small charge under the mud'], 'It swings as if somebody had been looking after it.', 'It comes off, and falls, and the river carries the noise to everybody.', 'It opens a foot and a half. Everybody breathes in.'],
            ['Under the store', 'inside', 'scout', ['arms', 'hands'], 'A trapdoor with four tons of brandy standing on it. Next to it, a grating with nothing on it at all.', ['The grating, one at a time', 'Shift the brandy', 'Let the brandy down'], 'Hand over hand, case after case, and the watchman overhead turns his radio up.', 'It lets itself down. All four tons, in one go.', 'A case goes. The smell alone could be arrested.'],
            ['The river comes back', 'away', 'away', ['wheels', 'eyes'], 'The water is at the sill. The boat holds six cases. There are nine.', ['Six cases', 'Nine, and row', 'Nine, and one of you swims'], 'The door closes behind you by itself, and will not be seen again until autumn.', 'The boat settles lower, and thinks about it, and goes.', 'A police launch goes by with its lamp out. It may have been doing the same thing.'],
        ]],
    'funeral' => ['name' => 'The Wrong Funeral', 'level' => 6, 'hours' => 48, 'par' => 1000, 'mult' => 1.7, 'respect' => 8, 'xp' => 140, 'jail' => 18, 'loot' => 14000, 'crew' => ['front', 'wheels', 'arms', 'brains'], 'art' => 'chapel',
        'about' => 'An old forger is being buried with his plates, because he asked to be. His family are honest. There is another funeral at the same hour, and it is yours.',
        'beats' => [
            ['Two processions', 'street', 'scout', ['front', 'wheels'], 'Two black cars, two sets of flowers, one gate. The man at the gate has one name on his list.', ['Let them go first', 'Arrive together', 'Ask them to follow you'], 'Everybody bows to everybody. In all the bowing, you go first.', 'His widow gets into your car, and sits down, and takes your hand.', 'The flowers spell the wrong name. You turn them round.'],
            ['The chapel of rest', 'inside', 'tools', ['arms', 'brains'], 'Two boxes side by side, the same wood, the same handles. Four minutes until the organ.', ['Open his, take the plates', 'Change the name plates', 'Change the boxes'], 'He looks as though he would have approved.', 'The organist is early, and has a clear view, and stops.', 'The lid will not go down again. Somebody has to sit on it through a hymn.'],
            ['The long drive', 'away', 'away', ['wheels', 'brains'], 'Nobody overtakes a hearse. It is the best car in the world, until somebody follows it out of respect.', ['Keep to a walking pace', 'Lose them at the bridge', 'Drive it like you stole it'], 'Men take their hats off all the way to the county line.', 'A constable stops the traffic for you. Then he looks at the box, which is moving.', 'Eleven cars have followed you. You have to bury something.'],
        ]],
    'lights' => ['name' => 'Lights Out on Exchange Street', 'level' => 9, 'hours' => 48, 'par' => 2500, 'mult' => 2.0, 'respect' => 10, 'xp' => 170, 'jail' => 22, 'loot' => 20000, 'crew' => ['brains', 'hands', 'eyes', 'arms', 'wheels'], 'art' => 'exchange',
        'about' => 'The brokers settle in paper on the last Friday, and the paper sits in one room overnight. The room is guarded by electricity. The electricity comes from somewhere.',
        'beats' => [
            ['The substation', 'street', 'tools', ['hands', 'eyes'], 'A brick shed with a hum in it, a skull on the door, and eleven streets on the other end.', ['One street at a time', 'All of it, at nine', 'All of it, and the telephones'], 'Exchange Street goes out like a match. Somebody cheers.', 'The hum gets louder. That is not what was meant to happen to the hum.', 'The lights go. Then half of them come back, the wrong half.'],
            ['The settling room', 'inside', 'scout', ['brains', 'arms'], 'Forty desks in the dark and one of them matters. The guards have lamps, and are walking the wrong way. So far.', ['The one desk', 'The desk and the cage', 'Everything with a number on it'], 'Paper is quiet, light, and worth more than the building.', 'A lamp stops, and comes back along the desks, reading the names.', 'It is the right desk, on the wrong floor.'],
            ['The crowd', 'away', 'away', ['wheels', 'eyes'], 'Everybody has come out to look at the dark. Every policeman in the ward has come out to look at them.', ['Go home with the crowd', 'The car, no lamps', 'Drive up and ask what happened'], 'You are eleven streets away when it all comes on again, very prettily.', 'It all comes on again now.', 'Somebody lends you a lantern. It has "Police" on it.'],
        ]],
    'twin' => ['name' => 'The Painted Twin', 'level' => 12, 'hours' => 60, 'par' => 6000, 'mult' => 2.5, 'respect' => 13, 'xp' => 210, 'jail' => 28, 'loot' => 28000, 'crew' => ['hands', 'front', 'eyes', 'brains', 'wheels'], 'art' => 'gallery',
        'about' => 'A picture hangs for three days before the sale. On the first it is real. It would be a pity to interrupt the sale.',
        'beats' => [
            ['The viewing', 'street', 'scout', ['front', 'eyes'], 'Furs, champagne, a rope, and a man whose only work is to look at the people looking.', ['Look at everything else', 'Ask him the price', 'Faint'], 'He describes the frame to you, down to the screws.', 'He remembers you. You sold him the last one.', 'A lady admires your eye for art, and will not leave you alone with it.'],
            ['The change', 'inside', 'tools', ['hands', 'brains'], 'Two canvases, one frame, four screws, and a floor that creaks in B flat.', ['Take the night over it', 'Between two rounds', 'During the round'], 'You step back, and for a moment nobody can say which is which.', 'The paint on one of them comes off on your thumb. Work out which.', 'Three screws. There were four. It is on the floor, somewhere, in the dark.'],
            ['The sale', 'away', 'away', ['wheels', 'front'], 'The hammer is about to fall on the wrong one. You could be gone. You could also be paid twice.', ['Be gone', 'Stay for the hammer', 'Bid against them'], 'Sold, to a gentleman in the second row, who is delighted, and always will be.', 'The gentleman in the second row has brought an expert, and the expert has brought a lamp.', 'You bid, for the look of it. It goes quiet. Somebody else bids. Thank God.'],
        ]],
    'bridge' => ['name' => 'The Long Bridge', 'level' => 16, 'hours' => 72, 'par' => 15000, 'mult' => 3.0, 'respect' => 18, 'xp' => 260, 'jail' => 36, 'loot' => 40000, 'crew' => ['brains', 'wheels', 'arms', 'hands', 'front', 'eyes'], 'art' => 'bridge',
        'about' => 'The mint moves its old coin once a year, by night, over a bridge that opens in the middle. The bridge keeper is ill. You are very sorry to hear it.',
        'beats' => [
            ['The bridge house', 'street', 'scout', ['front', 'eyes'], 'A little room full of levers. The relief man is expected at one. At ten to one, somebody knocks.', ['Be the relief man', 'Be the inspector', 'Be both'], 'He hands you the keys, his sandwiches and the log, which you sign.', 'The real relief man has brought his brother, who is the real inspector.', 'He wants to stay and show you the big lever. He is proud of it.'],
            ['Half open', 'inside', 'tools', ['hands', 'arms'], 'Three lorries on the span. Raise it now and the middle one stands alone, with the river on both sides.', ['Raise it a yard', 'Raise it properly', 'Raise it with you on it'], 'The road stands up. The middle lorry rolls back, gently, into your arms.', 'It goes up. It does not come down. It was not built to be hurried, says the plate.', 'It sticks at a slope. Everybody on it is suddenly polite, and holding on.'],
            ['The barge', 'away', 'away', ['wheels', 'brains'], 'Old coin weighs what it weighs. There is a barge under the span, and a chain hoist, and a tug putting on its lamps upstream.', ['What the hoist will take', 'All of it, in two lifts', 'Drop the lorry'], 'It goes under two more bridges, and on each of them there is a policeman looking the other way, at the first.', 'The chain runs out through somebody\'s gloves, and the river takes its share, which is all of it.', 'You lose a box. It will be found by a boy with a magnet in thirty years.'],
        ]],
];
/** The gang jobs that came with the game. Operations took their place, so they are not offered any more; jobs that staff have written still are. */
const MCC_SYN_OLD = ['Rob the Wages Van', 'Kidnap a Racing Pigeon', 'Take the Jewellers on Old Street', 'Hold Up the Night Tram', 'Steal the Cup Before the Final', 'Unload the Saltgate Freighter', 'Print the Winning Ticket', 'The First National', 'Buy a Jury',
    'The Slagworth Gold Train', 'Take the Grand Hotel for a Weekend', 'Borrow the Fleet'];
/** The night of a job staff wrote: it has a beginning and two ends, and no moments, so it gets these. */
const MCC_SYN_PLAIN = [
    ['The way in', 'street', 'scout', ['front', 'eyes'], 'It looks different at night. It always does.', ['Wait for a better moment', 'Go when you said you would', 'Go now'], 'In, and nobody the wiser.', 'Somebody is wiser at once, and says so, loudly.', 'It takes twice as long as it did in the kitchen.'],
    ['The thing itself', 'inside', 'tools', ['hands', 'arms'], 'There it is. All that is left is to do it.', ['Take what is easy', 'Take what you came for', 'Take that and the rest'], 'It goes like the drawing.', 'It does not go like the drawing.', 'It goes like the drawing, held upside down.'],
    ['The way out', 'away', 'away', ['wheels', 'brains'], 'Getting in was never the hard part.', ['The long way round', 'The way you drove it', 'The way they will not expect'], 'Home before the milk.', 'They did expect it.', 'Twice round the ring road with your hearts in your mouths.'],
];
