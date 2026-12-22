<?php
/**
 * What each power will pay for: three jobs by turns, and a fourth when it is about to pick a fight.
 * [name, what it is, [bar, how much], odds, units of money, what goes wrong (jail or hosp, minutes), how it goes, how it goes wrong].
 * {foe} is whoever that power likes least this week, and who will hear about it. Plain text: no HTML.
 */
return [
    'union' => [
        ['The night boat', 'She docks without lights. Forty crates, no manifest, and it all has to be under a roof by five.', ['energy', 12], 85, 5, ['hosp', 15], 'Forty crates, under a roof, by ten to.', 'Thirty-nine crates under a roof, and one on your foot.'],
        ['Lose a tally', 'There is a book in the port office with the wrong numbers in it. They are correct, which is what is wrong with them.', ['brave', 3], 75, 6, ['jail', 20], 'The numbers are all sixes now. It looks quite natural.', 'The clerk had come back for his umbrella.'],
        ['Collect the subs', 'Eleven bars, eleven tins. Somebody at {foe} has been telling them they need not pay.', ['energy', 10], 90, 4, ['hosp', 10], 'Eleven tins, all of them heavy.', 'Ten tins. The eleventh was thrown.'],
        'war' => ['Hold the gate', '{foe} is coming down to the quay with trucks. Somebody has to be standing there when they arrive.', ['energy', 12], 65, 9, ['hosp', 30], 'The trucks stop, think about it, and go home in reverse.', 'The trucks do not stop. You jump last.'],
    ],
    'press' => [
        ['Stand in the rain', 'There is a doorway, and somebody important is going to come out of it with the wrong person.', ['energy', 10], 85, 4, ['hosp', 10], 'Ten past two, under one umbrella. You get both faces.', 'You get one face, close to, and then the pavement.'],
        ['Borrow a letter', 'It is in a desk at {foe}. The Courier only needs it for as long as it takes to read.', ['brave', 3], 70, 6, ['jail', 25], 'You put it back before the ink had noticed.', 'The drawer has a bell in it.'],
        ['Find the cousin', 'Everybody has a cousin who talks. This one has moved twice this month.', ['energy', 12], 90, 4, ['hosp', 10], 'Third floor, over a fish shop. They talk until it gets light.', 'You find him. He has another cousin with him.'],
        'war' => ['Guard the presses', 'Tomorrow\'s front page has {foe} on it. They have heard. Stand in front of the machine until it stops.', ['energy', 12], 65, 9, ['hosp', 30], 'Sixty thousand copies. One of them has your bootprint on.', 'The run stops at nine thousand, and so do you.'],
    ],
    'old' => [
        ['Deliver an apology', 'It is in a long box. Do not open it, and do not wait for an answer.', ['energy', 10], 85, 5, ['hosp', 15], 'They took it at the door and went very pale. You did not wait.', 'They wanted you to wait.'],
        ['Mend a will', 'An old man has changed his mind at the last minute. The Houses would like him to have changed it back.', ['brave', 3], 75, 6, ['jail', 20], 'He signed it in 1911, it turns out, in very fresh ink.', 'The nurse can read upside down.'],
        ['Sit at a card table', 'Lose to the gentleman in grey until he is happy. Then find out why {foe} is paying his bills.', ['energy', 12], 90, 4, ['hosp', 10], 'He is a delightful man, and he told you everything twice.', 'You won a hand by accident. He was not delightful about it.'],
        'war' => ['Leave the gas on', 'There is a warehouse that belongs to {foe}. There is nobody in it on Sundays. It is Sunday somewhere.', ['brave', 5], 60, 9, ['jail', 35], 'You can see it from the bridge. People have stopped to look.', 'It is Sunday, and there is a christening in it.'],
    ],
    'law' => [
        ['Hold a lamp', 'A search, a cellar, and not enough hands. Say what you see. Do not say what you put in your pocket.', ['energy', 10], 90, 4, ['hosp', 10], 'You held the lamp very steady. Nobody asked about the pocket.', 'You held it over the wrong stair.'],
        ['Sit in a cell and listen', 'They need somebody who looks the part to share a bench with somebody who works for {foe}.', ['energy', 12], 80, 6, ['hosp', 20], 'He told you where by midnight and why by two.', 'He knew you. He knew your hat.'],
        ['Walk the beat', 'A constable is ill, or says so. The coat nearly fits.', ['energy', 14], 90, 5, ['hosp', 15], 'Four drunks, one cat, and a lady who asked you the way.', 'A coat like that attracts bottles.'],
        'war' => ['First through the door', 'Nine doors, six o\'clock, all of them belonging to {foe}. They would like somebody who is not on the pension fund.', ['energy', 12], 60, 9, ['hosp', 35], 'It was unlocked. You fell in, but you fell in first.', 'It was not unlocked. Then it was.'],
    ],
    'money' => [
        ['Carry a bag across town', 'It is locked to your wrist. The key is at the other end, and so is the pay.', ['energy', 10], 85, 5, ['hosp', 20], 'It was very heavy, and then it was somebody else\'s.', 'Two people wanted it. One of them had a saw.'],
        ['Value a house', 'Tell the owner it is worth less than they hoped. Look at the ceiling while you say it.', ['brave', 2], 85, 5, ['hosp', 15], 'They sold by teatime. The ceiling was perfectly good.', 'Part of the ceiling came down as you were saying it.'],
        ['Take minutes', 'A meeting that is not happening, about {foe}, needs somebody to not write it down.', ['energy', 12], 90, 4, ['jail', 10], 'You heard nothing, for three hours, in detail.', 'Somebody else was not writing it down as well, and he had a badge.'],
        'war' => ['Change the locks', '{foe} is still inside. The deeds say otherwise. Bring your own ladder.', ['brave', 5], 65, 9, ['jail', 30], 'Fourteen doors, fourteen keys, and a piano on the pavement.', 'Thirteen doors. The fourteenth was opened from the inside.'],
    ],
    'street' => [
        ['Peel', 'Six sacks. There are four thousand people coming and they are already in the road.', ['energy', 12], 95, 3, ['hosp', 5], 'Six sacks. You dream about it.', 'Five and a half sacks, and a thumb.'],
        ['Turn the lights back on', 'The company has cut off two streets for not paying. You will need rubber gloves and no imagination.', ['brave', 3], 75, 5, ['hosp', 25], 'Two streets light up, one window at a time. Somebody cheers.', 'For a moment, you light up.'],
        ['Paper the town', 'Two hundred posters about {foe}. They are quite rude, and they rhyme.', ['energy', 10], 85, 4, ['jail', 15], 'By breakfast people are humming it.', 'One of the walls was a policeman.'],
        'war' => ['Sit down in the road', '{foe} would like to get past. There will be a great many of you, and somebody has to be at the front.', ['energy', 12], 65, 8, ['jail', 25], 'It takes them until dark to find another way round.', 'They find another way round. It is over.'],
    ],
];
