<?php
/**
 * The month's storylines. Each sets two powers, 'a' and 'b', against each other in one city ('at' is whose home it is).
 * 'ask' is what a player may do for each side once a day; 'turns' are told on the 11th and the 21st from the side that
 * is ahead; 'ends' are a won, b won, and c when nobody did. What an ending leaves behind:
 *   law    [name, bonus kinds => points, in words]     one of three in force at a time
 *   price  [good, how far]                             for good, in that city
 *   mark   [landmark, in words]                        drawn on that city's skyline (engine/Art.php)
 *   face   'won' or 'lost'                             whose chair changes hands
 * {a} {b} are the powers, {leada} {leadb} their leaders, {city} the place. Plain text: no HTML.
 */
return [
    'strike' => ['title' => 'The Long Strike', 'a' => 'union', 'b' => 'money', 'at' => 'union', 'ask' => ['a' => 'Stand on the picket', 'b' => 'Drive a truck through'],
        'open' => 'A winchman lost a hand at {city} on Tuesday and his wages on Wednesday. By Thursday {a} had the gates shut. {b} says it can wait.',
        'turns' => [
            ['a' => 'The ships are queueing out past the light. {leada} has not raised their voice once.', 'b' => '{b} has found other hands, and buses to bring them in. The windows of the buses have mesh on.'],
            ['a' => 'Even the pilots have come out. {leadb} was heard asking the price of a harbour, in case.', 'b' => 'The strike fund bought its last sack of flour this morning. {leada} is walking the line alone at night.'],
        ],
        'ends' => [
            'a' => ['name' => 'the bell rings at eight', 'text' => '{b} signed at four in the morning. There is a bell at {city} now. When it rings, everybody stops.', 'law' => ['The Eight Hour Bell', ['job_pay' => 6], 'Wages are 6% better'], 'mark' => ['bell', 'The bell tower the strikers paid for']],
            'b' => ['name' => 'the gates open', 'text' => 'The gates opened with nobody standing at them. {b} has cut the port dues and most of the port.', 'price' => ['fuel', -0.07], 'face' => 'lost'],
            'c' => ['name' => 'the barge council', 'text' => 'Nobody won, so they formed a committee. Bread comes in first now, whoever it belongs to.', 'price' => ['food', -0.05]],
        ]],
    'commission' => ['title' => 'The Commission', 'a' => 'law', 'b' => 'old', 'at' => 'law', 'ask' => ['a' => 'Give evidence', 'b' => 'Lose a file'],
        'open' => 'A judge from out of town has taken a floor at {city} and asked for the books, all of them, from both sides of the street. {a} is delighted. {b} is calling its lawyers in the order it trusts them.',
        'turns' => [
            ['a' => 'A bookkeeper has walked in with two suitcases. {leadb} has cancelled a christening.', 'b' => 'Three witnesses remember nothing, and one remembers it charmingly.'],
            ['a' => 'The judge has asked for more chairs. {b} is running out of cousins to send.', 'b' => 'There was a small flood in the records room. Only the Cs got wet.'],
        ],
        'ends' => [
            'a' => ['name' => 'the names are read out', 'text' => 'It took the judge an hour and ten minutes to read the names. {leadb} left the country between M and N.', 'law' => ['The Witness Act', ['exp_gain' => 4], 'Experience is 4% better: people have started explaining things'], 'face' => 'lost'],
            'b' => ['name' => 'a clerical matter', 'text' => 'The Commission found nothing, at length. The judge has bought a boat.', 'law' => ['The Lost Files', ['jail_time' => 8], 'Sentences are 8% shorter: nobody can find the paperwork']],
            'c' => ['name' => 'adjourned', 'text' => 'The Commission has adjourned until a date to be fixed. Several people are working on fixing it.', 'price' => ['favours', -0.06]],
        ]],
    'fire' => ['title' => 'After the Fire', 'a' => 'street', 'b' => 'money', 'at' => 'street', 'ask' => ['a' => 'Carry bricks', 'b' => 'Carry a clipboard'],
        'open' => 'Nine streets of {city} burned in one night. Nobody died, which was the first surprise. The second was that {b} had plans for the ground, and the plans were dated last spring.',
        'turns' => [
            ['a' => '{a} has roofs on two streets already. They are not good roofs, but they are up.', 'b' => 'There is a fence round the nine streets, and a painting of an arcade on the fence.'],
            ['a' => 'Families are moving back in with the plaster wet. {leadb} says it is all quite illegal, from a distance.', 'b' => 'The first shop fronts have gone in. {leada} has thrown something through one of them, and been photographed.'],
        ],
        'ends' => [
            'a' => ['name' => 'the Commons', 'text' => 'Nine streets, one garden and no landlord. They left one burnt wall standing and planted things against it.', 'price' => ['food', -0.07], 'mark' => ['garden', 'The Commons, built back by hand after the fire']],
            'b' => ['name' => 'the Arcade', 'text' => 'The Arcade has forty shops, one clock and a man to move you along.', 'price' => ['finery', -0.08], 'mark' => ['clock', 'The clock over the Arcade, where nine streets were']],
            'c' => ['name' => 'the gap', 'text' => 'Nobody could agree and nobody paid. There are nine streets of nothing in {city}, and people take the pipes.', 'price' => ['parts', -0.07], 'mark' => ['ruin', 'The gap, where nobody could agree what to build']],
        ]],
    'presses' => ['title' => 'The Stopped Presses', 'a' => 'press', 'b' => 'law', 'at' => 'press', 'ask' => ['a' => 'Deliver papers by hand', 'b' => 'Pulp a pallet'],
        'open' => '{a} printed a list of police officers and what each had cost. By lunch {b} had put tape round the presses at {city} and called them a fire risk.',
        'turns' => [
            ['a' => 'The paper is coming out on butcher\'s wrap, a page at a time. It has never sold so well.', 'b' => 'There is a police paper now. It has a puzzle, the weather and a lot of photographs of dogs.'],
            ['a' => 'Somebody at {b} has started sending corrections, with receipts attached.', 'b' => '{leada} slept in a cell and wrote on the wall. {b} has painted the wall.'],
        ],
        'ends' => [
            'a' => ['name' => 'the late final', 'text' => 'The tape came down and the presses went up. {leadb} has taken early retirement, on page one.', 'law' => ['The Open Ledger', ['exp_gain' => 3, 'jail_time' => 3], 'Experience is 3% better and sentences 3% shorter: it is harder to hide a thing'], 'mark' => ['mast', 'The Courier\'s wireless mast, up since the presses ran again'], 'face' => 'lost'],
            'b' => ['name' => 'a quiet edition', 'text' => '{a} is back in print, and very careful. Crime has never looked so low, or done so well.', 'law' => ['The Quiet Act', ['crime_pay' => 6], 'Crimes pay 6% more: nobody reads about them, so nobody locks up']],
            'c' => ['name' => 'two papers', 'text' => 'There are two papers now and neither believes the other. Printers are doing well.', 'price' => ['work', 0.06]],
        ]],
    'heir' => ['title' => 'The Fifth House', 'a' => 'old', 'b' => 'press', 'at' => 'old', 'ask' => ['a' => 'Swear you saw nothing', 'b' => 'Find the birth certificate'],
        'open' => 'A stranger got off the train at {city} with a signet ring, a scar in the right place and a claim to a fifth of everything {a} own. {b} has put the stranger up in a hotel.',
        'turns' => [
            ['a' => 'The ring turns out to be plate. {leada} was very gracious about it, in front of witnesses.', 'b' => 'A midwife has come forward. She is ninety, and remembers the weather.'],
            ['a' => 'The hotel has asked for the room back.', 'b' => 'Two of the Four have started being polite to the stranger at dinner.'],
        ],
        'ends' => [
            'a' => ['name' => 'the train back', 'text' => 'The stranger went home on the late train with a cheque and a black eye. The Houses are four, and closer than they were.', 'price' => ['finery', 0.05], 'law' => ['House Rules', ['heist_pay' => 6], 'Heists pay 6% more: the Houses vouch for the buyers']],
            'b' => ['name' => 'a place at the table', 'text' => 'They have laid a fifth place. The new head of {a} takes sugar, and has questions about the accounts.', 'face' => 'lost', 'mark' => ['lights', 'The Fifth House, lit up every night since the heir moved in']],
            'c' => ['name' => 'an allowance', 'text' => 'The heir gets an allowance and may not say of what. The cellars of {city} were opened to celebrate, and have not been shut.', 'price' => ['drink', -0.07]],
        ]],
    'bridge' => ['title' => 'The Toll Bridge', 'a' => 'money', 'b' => 'union', 'at' => 'money', 'ask' => ['a' => 'Pay the toll loudly', 'b' => 'Row people across'],
        'open' => '{a} has paid for a bridge at {city}, and wants to be paid for it by everybody, every time, in both directions. {b} has eleven boats and a long memory.',
        'turns' => [
            ['a' => 'The first span is up. It is handsome, and there is a booth on it.', 'b' => 'The boats are free on Sundays, and it has been Sunday for a week.'],
            ['a' => 'The ferries have been found unsafe by an inspector with new shoes.', 'b' => 'The booth has been painted shut from the inside. Nobody can say how.'],
        ],
        'ends' => [
            'a' => ['name' => 'exact change only', 'text' => 'The bridge is open. It is lit from end to end and you pay at both.', 'price' => ['fuel', 0.06], 'mark' => ['bridge', 'The toll bridge. The Hill counts the cars'], 'law' => ['The Improvement Rate', ['heist_pay' => 5, 'heist_success' => 1], 'Heists pay 5% more, with a point on the chance: that much coin has to sleep somewhere']],
            'b' => ['name' => 'free passage', 'text' => 'They took the booth off with a crane and left it on the lawn of {leada}. Nobody pays to cross at {city}.', 'price' => ['fuel', -0.06], 'mark' => ['bridge', 'The bridge. There is a bare patch where the toll booth was'], 'face' => 'lost'],
            'c' => ['name' => 'half a bridge', 'text' => 'The money stopped and so did the bridge, a little over half way. Children fish off the end.', 'price' => ['parts', -0.05], 'mark' => ['halfbridge', 'Half a bridge']],
        ]],
    'winter' => ['title' => 'The Short Coal', 'a' => 'street', 'b' => 'old', 'at' => 'old', 'ask' => ['a' => 'Share out sacks', 'b' => 'Guard the yard'],
        'open' => 'There is no coal in {city} and there is a great deal of it in four locked yards belonging to {b}. {a} has done the sum and shown its working.',
        'turns' => [
            ['a' => 'The first yard was opened on Friday. The lock had been oiled beforehand, out of manners.', 'b' => '{b} is selling it by the bucket, and renting out the bucket.'],
            ['a' => 'There is smoke from every chimney on the poor side of {city}. {leadb} can see it from the terrace.', 'b' => 'A queue formed at the yard gate at four in the morning. At nine they were told tomorrow.'],
        ],
        'ends' => [
            'a' => ['name' => 'the open yards', 'text' => 'The yards belong to the streets round them now. Someone weighs it out, and someone else watches the scales.', 'price' => ['fuel', -0.07], 'law' => ['The Hearth Rule', ['hospital_time' => 6], 'Hospital stays are 6% shorter: people go home to a warm room']],
            'b' => ['name' => 'by the bucket', 'text' => 'It turned mild in the end. {b} had sold the lot by then, twice.', 'price' => ['fuel', 0.06], 'face' => 'won'],
            'c' => ['name' => 'furniture', 'text' => 'They burned the pews, then the bandstand. By spring nobody was speaking to anybody, and there was work for every carpenter in {city}.', 'price' => ['work', 0.07], 'mark' => ['ruin', 'What is left of the bandstand']],
        ]],
    'ballot' => ['title' => 'The Honest Ballot', 'a' => 'law', 'b' => 'street', 'at' => 'law', 'ask' => ['a' => 'Check papers at the door', 'b' => 'Bring somebody to vote'],
        'open' => '{b} counted the votes from the last ten elections in {city} and found more of them than people. {a} says it will be looking into the counting.',
        'turns' => [
            ['a' => 'Voters are asked for two papers and a hat. The hat is new.', 'b' => 'They have hired a hall, a brass band and a mathematician.'],
            ['a' => '{leadb} was stopped for walking in a manner. It was the fourth time.', 'b' => 'Two constables have resigned and joined the band.'],
        ],
        'ends' => [
            'a' => ['name' => 'papers, please', 'text' => 'The rules stand. Order has never been so orderly in {city}, and the lamps burn all night to prove it.', 'price' => ['favours', 0.06], 'mark' => ['lights', 'The Department\'s lamps. They have never been switched off'], 'law' => ['The Order of the Lamps', ['fight_guard' => 5], 'Guard in fights is 5% better: it is hard to be crept up on']],
            'b' => ['name' => 'one each', 'text' => 'One person, one vote, one very long night of counting. The mathematician cried.', 'law' => ['One Each', ['crime_success' => 1, 'job_pay' => 3], 'A point on the chance of any crime and wages 3% better: the city likes itself more'], 'face' => 'lost'],
            'c' => ['name' => 'a recount', 'text' => 'They are recounting. They will be recounting for some time.', 'price' => ['work', 0.05]],
        ]],
];
