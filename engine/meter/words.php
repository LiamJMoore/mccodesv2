<?php
declare(strict_types=1);

/**
 * LMCodes: everything the meter says (engine/mods/Meter.php, MeterWire.php and MeterLine.php). Plain text, ASCII; whoever prints it uses e().
 *
 * Lists that go by the week are read by the week's number, so nobody sees the same line two weeks running.
 * The railway and the wire round the meter are told as what they are and what they do to people. There is no method in here, and there must never be any.
 */
return [
    /** Who sells it: name, what they are, the terms in a line, and what they say this week. */
    'firms' => [
        'board' => ['The City Board', 'What you get if you do nothing', 'One price, day and night, and always the dearest one going. No contract.', [
            'Your call is important to us. It is number forty-one.',
            'We have rearranged the letters on the bill for clarity.',
            'Our offices are open on the days they are open.',
            'We would like to thank customers who have not noticed.',
            'The Board has considered your complaint and enjoyed it.',
            'A leaflet is enclosed. It is about the other leaflet.',
            'We are proud to have been here longer than the alternatives.',
            'Please do not staple anything to the inspector.',
            'If you smell burning, our lines open at nine.',
        ]],
        'fix' => ['Harbour & Hearth', 'Maureen, on the telephone', 'A price struck on Monday from what last week cost. Yours for four weeks, whatever the weather does.', [
            'It is Maureen, love. I can do you this price till Sunday, and then it is out of my hands.',
            'I had a man on yesterday who waited for it to come down. He is still waiting. He has a coat on.',
            'You will not save a fortune and you will not lose one. I have been married to a man like that for thirty years.',
            'I would take it, and I am not supposed to say that. I say it to everybody.',
            'My sister is on the clever one with the telephone. She does her ironing by moonlight. I said, Pauline.',
            'If it is windy next week you will say Maureen, you robbed me. If it is not, you will send a card. Nobody sends a card.',
            'I have written your name down in pencil. Say the word and I will find a pen.',
            'It is the same price at three in the morning. I do not ask what people do at three in the morning.',
            'We had a bat in the office on Tuesday. That is nothing to do with your price.',
        ]],
        'night' => ['Owlglass', 'Two prices, and a small brass key', 'Cheap from midnight to seven, dear the rest of the day. It suits people who are up anyway.', [
            'Between midnight and seven the city lies down, and we sell you what it leaves.',
            'A quiet hour costs less to light. We did not invent this. We only noticed.',
            'We are advised to mention that it is dark at night.',
            'A customer writes to say she now meets her husband on the stairs. We offer no view.',
            'Seven o\'clock is seven o\'clock. Please do not write to us about five past.',
            'The key turns by itself. If it turns while you are looking at it, look away.',
            'Our founder slept four hours a night and is much missed by nobody who lived below him.',
            'Set the machine going, and go to bed. That is the whole of our philosophy.',
            'We do not telephone. You would be asleep.',
        ]],
        'grid' => ['Loose Volt', 'An app, with opinions', 'The price the city itself is paying, half hour by half hour, and a bit for them. Lovely in a gale. Less so on a still night in January.', [
            'hey you. it is windy. do a wash. do ALL the washes.',
            'we are legally a company. it says so on the beanbag.',
            'price went under zero on sunday for a bit. we paid people to have baths. best day of our lives.',
            'ok so between five and seven, maybe just sit there.',
            'you can hate us at half six and love us at half three. that is called a relationship.',
            'we do not do phones. we do a small dancing plug. he is called graham.',
            'someone asked if there is a cap. there is a cap. it is on the page. we are not animals.',
            'no wind, no sun, everyone cooking. thoughts and prayers.',
            'our terms are nine words long. you would hate the other two thousand.',
        ]],
    ],
    /** At the head of a bill, by the week. {kettles} and the like are filled in from what was used. */
    'bill' => [
        'Enough to boil {kettles} kettles. It is not suggested that you did.',
        'If one person had pedalled for it, they would have been pedalling for {pedal} days.',
        'About {baths} baths, in a week with seven days in it.',
        'An electric drill could have run on this for {drill} hours. The neighbours say it did.',
        'Read by daylight, in good boots, by a man who was barked at.',
        'This could have pushed a tram {tram} miles. The tram would still have been late.',
        'Read twice. The first time he had it upside down.',
        'Toast: {toast} slices. We only mention it.',
        'You are not the highest on your street. You are not the lowest. We thought you would like to know there is a list.',
        'A lamp left on would take {lamp} years to use this. Have you looked in the cupboard under the stairs?',
    ],
    /** Miss Hester Quorn, of the Board. What she thinks of you, from the best down: [from this trust, in her words]. */
    'quorn' => [
        [50, 'She waves from her bicycle. It is a small wave, and she looks to see who saw.'],
        [20, 'She calls you by your name, and reads your meter without her torch.'],
        [-10, 'She has nothing against you. She has written that down, with the date.'],
        [-40, 'She reads your meter twice, and then she reads you.'],
        [-101, 'There is a drawer with your name on it. She had to have it made.'],
    ],
    /** Her book: what she wrote, by what you did. Three ways for each, so that two in a row are not alike. */
    'book' => [
        'signed' => ['Signed for a supply. Spelled it correctly.', 'New account. Offered me a biscuit. Declined it.', 'Signed. Read it first, which is one in fifty.'],
        'out' => ['Bricks warm. Nothing on them. I looked at the bricks for some time.', 'Meter turning beautifully. New screws. I said so.', 'Nothing found. I found it very quickly.'],
        'found' => ['Wire present. Explanations present. Kept the wire.', 'Gone round the meter in the cellar. Billed for it, and doubled it.', 'I have seen neater, and I have seen the people who did neater.'],
        'own' => ['Told me before I asked. I did not know where to look.', 'Owned up. I had the speech ready and could not use it.', 'Said it plainly and paid for it. Noted.'],
        'offer' => ['Offered me money. I have it here, with the envelope, and the time.', 'An envelope. That is twenty-six, in nineteen years. I keep the envelopes.', 'Tried to buy me. I would have liked to be asked how I was.'],
        'burnt' => ['Fire in the cellar. Nobody hurt. I sat on the step a while after they had gone.', 'It burned. It does, at that sort of joint. I have been to the other kind of house.', 'Smoke at midnight. Everybody out. I counted twice.'],
        'told' => ['Rang me about the railway. Would not leave a name. I know the voice.', 'Told me where they would be. They were not there, because somebody had rung me.', 'A telephone call, late. Some lad is home tonight who might not have been.'],
        'line' => ['Seen on the embankment. I have been to three of those funerals.', 'On the railway, at night, in those shoes.', 'Taken off the line by a constable. I asked him to thank whoever was on duty.'],
        'mend' => ['Carried flasks for the jointers until four. Did not take one for themselves.', 'Held a lamp in the rain. It was a steady lamp.', 'Out with the repair gang. Nobody had asked.'],
        'late' => ['Paid late. Paid, though.', 'Bill settled. It had a ring on it from a cup.', 'Eventually.'],
        'kind' => ['Did right by somebody on the street when it was not cheap.', 'A good answer. I have had the other kind today.', 'I had them down wrong. I have crossed it out with a ruler.'],
        'hard' => ['I asked a fair question and got a door.', 'Laughed. I have written down what at.', 'Could have helped. Had somewhere to be.'],
    ],
    /**
     * She knocks once a week. One of these, in turn, starting somewhere different for each player: [title, what she says, [[answer, trust, percent of a day's work, what comes of it], ...]].
     * Nothing here costs more than one percent of a day, or pays more than half of one.
     */
    'knocks' => [
        ['The lady at number nine', 'She is seventy-eight, on a coin meter, and has been sitting in the dark since Tuesday so as not to be a bother. The Board can do nothing until Monday. Miss Quorn is not asking. She is telling you, on your step, slowly.', [
            ['Put some money in her meter', 9, -0.6, 'The window comes on while you are still on the stairs. She has put her hat on to thank you.'],
            ['Run her a lead from yours, for the week', 6, -0.2, 'Miss Quorn writes nothing. It is against four regulations, and she goes home early.'],
            ['Say it is a shame', -6, 0, 'Miss Quorn says yes, it is. She says it to the pencil.']]],
        ['A smell on the landing', 'A tenant two doors down says her plug is brown and warm, and that it is probably nothing. Miss Quorn has a van coming in three hours. She would like somebody to knock on eleven doors before that.', [
            ['Knock on the doors', 8, 0, 'Ten say thank you. The eleventh was asleep with a heater on, and now is not. The van finds the joint in the wall, black as a boot.'],
            ['Knock on the one door', 4, 0, 'She unplugs it. It comes away with some of the wall. The van does the rest, late.'],
            ['Say it is probably nothing', -9, 0, 'It was nearly nothing. It was a kitchen. Everybody was out of it, by about a minute.']]],
        ['The wrong meter', 'It turns out that you and the baker have been paying each other\'s bills for a month. His was the smaller. He has not noticed. Miss Quorn has.', [
            ['Tell him, and settle up', 9, -0.5, 'He gives you a loaf, and then, after thinking about it, another loaf.'],
            ['Say you will sort it out between you', 2, -0.1, 'You sort out some of it. She sees you do it, and sees where you stop.'],
            ['Say nothing', -8, 0.4, 'You are up on the month. The bread has a look about it.']]],
        ['A boy with a schoolbook', 'He is eleven and wants to know why the lights went dim at teatime. Miss Quorn has explained it twice. He has more questions. She has a bus to catch.', [
            ['Explain it: everybody cooks at once', 6, 0, 'He thinks about it. "So if we all waited five minutes," he says. You tell him there are people paid a good deal to say that.'],
            ['Tell him to ask the machine that runs it', 3, 0, 'He does. They are still talking at nine o\'clock.'],
            ['Tell him it was ghosts', -2, 0, 'He writes it down. His teacher telephones the Board, and the Board telephones Miss Quorn.']]],
        ['Your neighbour\'s fairy lights', 'He has nineteen thousand of them. There is a reindeer. The transformer at the end of the road hums a note that dogs dislike. He says you will take his side.', [
            ['Get him to turn off the reindeer', 6, 0, 'It takes an hour and most of a bottle. The hum goes down by a third, and the dogs go to bed.'],
            ['Take his side', -3, 0, 'It is a very good reindeer. The road goes dark at ten past eight, in time for the good part of the film.'],
            ['Buy him the kind that use a tenth of it', 9, -0.4, 'He puts up ten times as many. It comes to the same, and it is magnificent.']]],
        ['Somebody else\'s wire', 'There is a wire from your landing to the flat upstairs that you did not put there. Your meter has been turning for two houses. They have a new baby. Miss Quorn has seen the wire. She is waiting to see whether you have.', [
            ['Ask her to put them on the hardship list', 10, -0.2, 'There is one. Nobody is told about it. She has the form in her bag, filled in, except for the name.'],
            ['Say you put it there', 5, -0.6, 'She looks at you for a while. "Then you will want it done safely," she says, and sends a man.'],
            ['Have it cut off', -4, 0, 'It is your right. She does it herself, and says so on the stairs, loudly enough.']]],
        ['The survey', 'It has sixty questions. She has done forty houses today and nobody has got past question four. The last one is about how the survey made you feel.', [
            ['Do all sixty', 7, 0, 'Question thirty-one is just a drawing of a plug. She takes the paper from you with both hands.'],
            ['Do the first four', 0, 0, 'You are in excellent company.'],
            ['Say you are out', -4, 0, 'You say it through the letterbox, which she writes down.']]],
        ['The swan', 'A swan has walked into the substation and will not walk out. There is a fence round it with a lightning bolt on, for people. Somebody\'s son is halfway up it, being helpful.', [
            ['Get the boy down, and let the men come', 9, 0, 'They make it dead, and earth it, and only then open the gate. The swan leaves in its own time, like a duchess.'],
            ['Shout at the swan', 1, 0, 'The swan has been shouted at before. The boy comes down to watch, which is the main thing.'],
            ['Take a photograph', -7, 0, 'It is a good photograph. She asks who is in the background of it, and how high up.']]],
        ['A bill for a dead man', 'The Board has written to your late neighbour four times about his arrears. The last letter regrets his attitude. His daughter is reading them on the stairs.', [
            ['Go down to the Board with her', 9, 0, 'It takes a morning. The clerk gets smaller and smaller. At the end of it he stands up, which he need not have.'],
            ['Pay it, so that it stops', 6, -0.7, 'It stops. She never finds out who, though she has an idea, and there is a jar of something on your step.'],
            ['Say that is the Board for you', -3, 0, 'It is. Miss Quorn, who is the Board, does not say anything at all.']]],
        ['Half past five', 'It is still, it is freezing, and everybody has just put the oven on. The city is asking people to wait half an hour. Miss Quorn is going door to door with a bell, which was not her idea.', [
            ['Eat at seven', 5, 0, 'So do some others. Somewhere a man looks at a needle, and the needle stays where it is. Nobody will ever tell you.'],
            ['Take a bell and do the other side of the road', 10, 0, 'You are sworn at in three languages. Eleven ovens go off. It is the most use you have been all week.'],
            ['Turn everything on, to see', -9, 0, 'Nothing happens. You find that disappointing, and she finds that interesting.']]],
        ['A cheaper way', 'A man in the pub sells boxes that you plug in, and they halve your bill. He has a chart. Miss Quorn wants to know who has bought one. There is a small light in it, and nothing else.', [
            ['Tell her where he drinks', 7, 0, 'She goes in for a lemonade. He is gone by the time she has finished it, and so is the chart.'],
            ['Buy one and give it to her', 9, -0.3, 'She opens it on the wall with a coin. "A light," she says. "Well. It does use very little."'],
            ['Go halves with him', -12, 0.5, 'They sell very well. You see one in the window of number nine.']]],
        ['Ten minutes early', 'She has never been early in her life. She would like to sit down, if it is not a trouble. She was at a house this morning. She does not say what sort of house.', [
            ['Put the kettle on and do not ask', 10, 0, 'She drinks it all. "He was nineteen," she says to the cup. Then she reads your meter, very carefully, and thanks you for the tea.'],
            ['Ask what happened', 6, 0, '"Railway," she says. "He thought it was off." She turns her cup round until the handle is where it was.'],
            ['Say you are on your way out', -6, 0, 'She says of course. She is on the wall opposite when you come back.']]],
    ],
    /** Cuddy Frayle, who goes round meters. A different thing each week. */
    'cuddy' => [
        'I worked for the Board eleven years. I left with a clock and seven fingers.',
        'I will say it once, and then I will take your money. My brother did this for a living. I do it for a living because somebody has to tell people about my brother.',
        'It is not the wire that gets you. It is the third month, when you have stopped thinking about the wire.',
        'Quorn? She trained me. Every time I hear a bicycle I tuck my shirt in.',
        'Leave it in a week, you are clever. Leave it in a month, you are lucky. I have met lucky. He has a very neat grave.',
        'You will want it out before you want it out. That is all I know about anything.',
        'Folk think a meter is a clock. It is a witness.',
        'If it smells of fish, it is not fish. Get out of the cellar and stay out of it.',
    ],
    /** Her card, through the hatch. */
    'card' => [
        'Called to read the meter. The barrels are warm and the meter is not. I shall call again. H. Quorn (Miss).',
        'Called at 6.40. Stood in your cellar for ten minutes and used more electricity with my torch than you did. H. Quorn (Miss).',
        'Called to read the meter. It reads what it read last week. So does my book. H. Quorn (Miss).',
    ],
    /** Streets by the railway: [name, homes, what the dark does there]. */
    'streets' => [
        ['Signalman\'s Row', 214, 'The surgery on the corner has thrown away every vaccine in the fridge.'],
        ['Tallow Bank', 176, 'A stairlift stopped between floors with somebody\'s grandfather on it. He says the view is all right.'],
        ['Cutting Side', 90, 'A man who breathes with a machine went to hospital in the back of a bread van, with his son squeezing the bag.'],
        ['Lampblack Terrace', 260, 'The school sent four hundred children home. Some of them had been going to have a hot meal.'],
        ['Coal Drops', 133, 'The pumps stopped, and it had been raining. Eleven front rooms have the river in them.'],
        ['Points Lane', 148, 'The bakery lost the night\'s dough. It rose, and went on rising, and nobody could do a thing.'],
        ['Buffer Street', 301, 'The lift went out with a midwife in it, going up. It was a boy. She heard it through the door.'],
        ['Whistle Hill', 82, 'Eighty-two houses, one gas ring that works, and a queue for it with bowls.'],
        ['The Sidings', 195, 'The crossing lights failed. A constable stood in the road for nine hours with a torch and a loud voice.'],
        ['Fogman\'s Yard', 119, 'Somebody lit the stairs with candles. The fire brigade came for that at two.'],
        ['Ballast Road', 240, 'The hostel had to choose which floor got the generator. They chose the one with the babies.'],
        ['Engine Rents', 167, 'The chemist gave out insulin by torchlight, from a list, until the ice was gone.'],
    ],
    /** What the trains did about it. */
    'trains' => ['The signals fell to red, as they are built to, and {n} trains stood still.', '{n} trains, three hours, and a brass band in the fourth coach.', '{n} trains late, one of them carrying a kidney.', 'Every signal for two miles went red, and {n} trains waited for a man with a flag.'],
    /**
     * A night on the railway: [title, what it is like, hurt (points in 100 more or less), caught, pay (percent more or less)].
     * The people are the Tallow lads, who do this whether or not you come.
     */
    'nights' => [
        ['Rain since noon', 'The bank is running with water and so is everything on it. The Tallow lads are in trainers. One of them is laughing too much.', 9, -4, 0],
        ['Clear, and very cold', 'You can see for a mile, and so can anybody. Breath goes straight up. Somebody has brought a sledge.', 0, 5, 10],
        ['Engineering works', 'There are men with orange coats and a radio four hundred yards down. The lads say that means it is off. It does not mean that.', 6, 8, 25],
        ['Fog', 'You hear trains and do not see them. You hear them late.', 11, -5, 10],
        ['The last train has gone', 'It has. The other one, that is not in the timetable, takes the empty coaches back at ten past two.', 5, 0, 0],
        ['A dog on the bank', 'It belongs to the crossing keeper. It is old, and it is thorough.', -3, 9, 0],
        ['Tam Arkle\'s flowers', 'They are tied to the fence where you go through, and they are fresh. Everybody steps round them. Nobody says anything.', 0, 0, 0],
        ['Somebody has been before you', 'Half of it is gone already, and what is left is hanging. The lads think that is a piece of luck.', 13, -2, -20],
        ['A new boy', 'He is somebody\'s cousin. He is fifteen if he is a day. He has brought sandwiches.', 3, 2, 0],
        ['A drum of it, by the track', 'New cable, not up yet, on a wooden drum the size of a car. No danger from that. It weighs two tons, and it is on a slope.', -6, 6, 30],
    ],
    /** How it went, by what you did and what came of it. */
    'line' => [
        'go' => [
            'won' => ['You came up the bank with a coil on each shoulder and your heart going like a pump. Behind you, all the way down the hill, the windows went out one by one.', 'It was in the van in nine minutes. Nobody spoke until the ring road. Somebody said "Easy," and somebody else told him to shut up.', 'You have the weight of it in your hands still. The scrap man did not look at it. He looked at you, and paid.'],
            'hurt' => ['There was no noise that you remember. There was a white light, and then a ceiling. The nurse says it never touched you. It does not have to. Everybody else ran, except the one who telephoned.', 'You were an arm\'s length off it. An arm\'s length is not enough. You woke up in a corridor with no eyebrows and your boots in a bag, and one of the boots has a hole you could put a thumb through.', 'The doctor drew you a picture of where it went in and where it came out. She said the word lucky, and then she did not say anything for a bit.'],
            'caught' => ['A torch, and then nine torches. The constable was shaking. He said he had thought he was there to collect a body.', 'They had been on the bridge since eleven. They let you get to the fence, so that nobody would run across the line.'],
        ],
        'watch' => [
            'won' => ['You stood at the gate and whistled for nobody. They paid you in notes that smelled of diesel. The street below went dark while you counted.', 'An hour on a wall with your collar up. You saw a fox, two cats, and every light on the hill go out.', 'You kept the van running. You kept looking at the clock on the church, until it stopped.'],
            'hurt' => ['The fence was live. Nobody had thought about the fence. You are in a bed by a window, with both hands wrapped.', 'Something came down that was meant to stay up. You were the one standing near it, being careful.'],
            'caught' => ['You whistled. It was the constable who whistled back.', 'There were two people keeping watch on that road, and the other one had a warrant card.'],
        ],
        'tell' => ['You stood in the call box and said a place and a time and put the receiver down. An hour later there were blue lights all along the bridge, and six lads walking home, swearing, with all their fingers.', 'She did not ask who it was. She said "Thank you," and then, before you could go, "Are you off the line yourself?" You were.', 'Nobody will buy you a drink for it. A street has its lights on. The two facts have been introduced.'],
        'walk' => ['You said you had left something on the stove. They laughed. You could hear them laughing for quite a way.', 'You turned round at the fence. It is the easiest thing in the world, and it takes about a year.', 'You went home and stood in the kitchen with the light on. You turned it off, and on.'],
    ],
    /** Said straight, above the choices. */
    'straight' => ['The wire over a railway carries twenty-five thousand volts. It does not have to be touched: it comes across the gap to you. Most of the people it reaches are killed by it, or carry it for life. "It is off" is what nearly every one of them had been told.',
        'Tam Arkle was nineteen. He was after about sixty dollars\' worth. His mother still pays for his telephone, so that she can ring it.'],
    'mend' => ['You carried flasks along a trench until it got light. A jointer showed you his hands, and then the joint, and you could not have said which was the neater.', 'You held the lamp. That is all you did, for three hours. Try it.', 'They proved it dead, and earthed it, and proved it again. Then one of them said "Right," and a whole street of people you will never meet had their supper.', 'You went door to door with candles and the news that it would be midnight. It was ten to. They cheered as if you had done it.'],
];
