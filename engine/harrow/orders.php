<?php
declare(strict_types=1);

/**
 * What the Dons say to Old Man Harrow, and what the city hears of it (engine/mods/HarrowOrders.php). harrow_order_line() picks one and puts the {names} in. 'city' and 'letters' are read by players:
 * they never say who asked, or that anybody did more than wonder. The rest is read in his room and nowhere else. Under 190 letters with the names in. Plain ASCII.
 */
return [
/* What a Don answers. yes: gladly. sour: it is done, and noted. no: politely. loud: not politely. */
'said' => [
    'tax_up' => [
        'yes' => ['{don} has put it up, and called it a contribution towards the cost of collecting it.', '{don} says it is done, and asks if there is anything else the residents would like to pay.'],
        'sour' => ['{don} has put it up. The letter saying so arrived without a stamp.', 'It is up. {don} would like it known that everybody has been looking at them all day.'],
        'no' => ['{don} has looked at the figures and finds that people have only so many pockets.', '{don} regrets that the machine that prints the notices is being repaired, and that there is no machine.'],
        'loud' => ['{don} says you may come and ask them for it yourself, one at a time, with your hat in your hand.', '{don} has sent the note back with the spelling corrected.'],
    ],
    'tax_down' => [
        'yes' => ['{don} has brought it down, and is taking the credit. Leave it to them.', 'It is down. {don} was cheered in the street and went home by the back way to be sure.'],
        'sour' => ['{don} has brought it down, and asks who is going to pay for the lamps.', 'Down it is. {don} counted what was left aloud, to the messenger.'],
        'no' => ['{don} says the fund needs every penny, and moved a cushion over some of it.', '{don} would love to, next year.'],
        'loud' => ['{don} did not get where they are by asking for less.', '{don} read it out at dinner, for the laugh.'],
    ],
    'police' => [
        'yes' => ['{don} had a word with the precinct. The precinct had been wondering when somebody would.', 'The police of {city} are out of bed. {don} says to tell you it was no trouble.'],
        'sour' => ['{don} has sent them round. They would rather not be asked who their friends are for a while.', 'It is done. {don} watched from the window and did not eat.'],
        'no' => ['{don} finds that the police of {city} are all at a christening.', '{don} says those gangs have mothers, and that the mothers vote.'],
        'loud' => ['{don} has told the gangs that somebody asked. They did not say it was you. They did not say it was not.', '{don} says the police of {city} work for {city}, and could hardly keep a straight face.'],
    ],
    'shut' => [
        'yes' => ['{don} has had the gate shut and lost the key in a way that will stand up to questions.', 'Shut. {don} says the hinges had been hoping for it.'],
        'sour' => ['{don} has shut the gate, and is not sleeping on that side of the house.', 'It is shut. {don} would like you to come and listen to it one evening.'],
        'no' => ['{don} says it is a very heavy gate, and that there is a child standing in it.', '{don} has thought about it and has gone to look for more blankets.'],
        'loud' => ['{don} says that whoever wants the gate shut may stand in it.', '{don} has had the note pinned to the gate, so that everybody coming in can read it.'],
    ],
    'open' => [
        'yes' => ['{don} has the gates open and has put the kettle on. The kettle was their own idea.', 'Open. {don} is shaking hands, and counting them afterwards.'],
        'sour' => ['{don} has opened the gates, and has written down everybody who came through.', 'They are open. {don} has moved the silver.'],
        'no' => ['{don} says there is no room, from a room with nobody else in it.', '{don} would open them at once, if it were not for the draught.'],
        'loud' => ['{don} says they can swim to your house.', '{don} has put a second bolt on, and sent you the receipt.'],
    ],
    'policy' => [
        'yes' => ['{don} has changed it, and says the poster was always meant as a joke.', 'It is changed. {don} has already found somebody who says they wanted it.'],
        'sour' => ['{don} has gone back on their word, and wants you to know they had one.', 'Changed. {don} walks past their own poster on the other side of the street.'],
        'no' => ['{don} gave their word about that, and is surprised to find they meant it.', '{don} asks what they should tell the people who voted for the other thing. It is not a question.'],
        'loud' => ['{don} says you are free to stand for election, like anybody else with a face.', '{don} has had the old poster framed.'],
    ],
    'build' => [
        'yes' => ['{don} has signed for it, and is having the ribbon measured.', 'Signed. {don} wonders whether there might be a small plaque.'],
        'sour' => ['{don} has signed for it with your pen, and has kept the pen.', 'It is ordered. {don} says it was next on the list anyway, and showed the messenger a list.'],
        'no' => ['{don} says the fund is for a rainy day, and that this is drizzle.', '{don} has set up a committee, and is all of it.'],
        'loud' => ['{don} says the city will build what the city likes, and has had a bench put up facing the other way.', '{don} asks if you would like it named after you, or would sooner it was finished.'],
    ],
],
/* Nothing came of it, and nobody is to blame. */
'lapsed' => [
    'late' => ['{don} never got round to an answer. After a day it is not an order any more, it is a rumour.', 'No answer came. {don} was asleep, or in bed, or somewhere with a lock on it.'],
    'gone' => ['The office in {city} changed hands before there was an answer. The new one says no note was found in the drawer.', 'Whoever it was meant for does not work there any more.'],
    'bar' => ['{don} was willing. {why}', '{don} went to do it and came back. {why}'],
],
/* On the record, for everybody, when a resident has done it. */
'city' => [
    'tax_up' => ['Residents of {city} are asked for {n}% now. {don} says it came to them in the bath.', '{city} asks its residents for {n}%, up from {was}%. {don} has not said what it is for, and was asked twice.', '{don} has put up what residents of {city} pay, to {n}%. It is said that somebody had a word.'],
    'tax_down' => ['{city} asks for {n}% now, down from {was}%. {don} says they felt generous. Several people have asked if they are well.', '{don} has brought the cut in {city} down to {n}%, and is waiting to be thanked.'],
    'policy' => ['{don} has changed the residents of {city} over to {policy}. The poster said {promise}, and the poster has been taken down.', 'It is {policy} for the residents of {city} now, and not {promise}. {don} says circumstances changed. Nobody has met them.'],
    'build' => ['{don} signed for the {work} in {city}. They say it was their own idea.', '{city} is getting its {work}. {don} signed for it in one sitting.'],
],
/* What a player who is Don finds under the door. They may do it, or light the stove with it. */
'letters' => [
    'tax_down' => 'There was a note under the door of City Hall in {city}. It says that people are tired, and that a Don who asked them for a little less this week would be thought well of by somebody very old.',
    'build' => 'There was a note under the door of City Hall in {city}. It says that an old man walks past there on Thursdays, and that it would be a kindness if there were a {work} to walk past. The fund has the money, it says.',
    'open' => 'There was a note under the door of City Hall in {city}. It says that people from {from} are standing outside in wet shoes, and that somebody very old remembers what that was like. The gate is yours to open.',
    'shut' => 'There was a note under the door of City Hall in {city}. It says that the last bench is taken, and that nobody would think less of a Don who closed the gate for the night. The gate is yours to close.',
],
'letter_end' => 'There is no name on it and nothing in the envelope. Do as you like: nobody will ask.',
/* His own book, when a player did it, for whatever reason of their own. */
'thanks' => ['{don} did it. They would have done it anyway, and it is polite to believe so. Thank you.', 'It has been done in {city}. {don} was not asked twice and will not be paid once. Thank you.'],
/* How a loyalty sounds, from so much up. */
'loyal' => [0 => 'They would sell him for the frame', 25 => 'They have stopped writing back', 45 => 'They pay, and look at the clock', 58 => 'They have always paid', 72 => 'They are his, and glad of it'],
'tempers' => ['kind' => ['They do not like to say no', 6], 'nervy' => ['They have heard what happens to people who say no', 16], 'cold' => ['They have worked out what it costs them', 4], 'hot' => ['They do not care to be told', -8], 'proud' => ['They will not be sent on errands', -18]],
];
