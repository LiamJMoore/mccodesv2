<?php
declare(strict_types=1);

/**
 * LMCodes: what is said of friends, of those who went back on it, of the elder's table and of one gang with a whole city (engine/mods/UnderworldTable.php). uw_line('table', ...) picks one and puts the {names} in.
 * It is told what happened and why, and never what is only meant: the lines under why_ are for the owner's room. Under 190 letters with the names in, or the Wire cannot print it. Plain ASCII.
 */
return [
    // two who get on, and two who do not
    'friend' => ['{a} and {b} have been seen at the same christening, on the same side of the aisle.',
        'The people of {a} carried a piano up the stairs for {b}. Nobody dropped it, so it counts.',
        '{a} and {b} have started nodding to each other in the street. In this city that is a wedding.', '{a} and {b} share a table on Thursdays now, and split the bill without a lawyer.',
        'The boss of {a} sent the boss of {b} a ham. It was eaten, which settles it: they are friends.', '{a} and {b} are on good terms. Their neighbours have started counting the spoons.', 'Nobody announced it, but {a} hold the door for {b} these days.'],
    'friend_foe' => ['{a} and {b} have found that they dislike the same people. Friendships have been built on less.', '{a} and {b} are friends now. What they have in common is {c}, and neither can stand them.', 'It took {c} to bring {a} and {b} together. Neither of them has said thank you.'],
    'cool' => ['{a} have returned a casserole dish to {b}, washed. Everybody knows what that means.',
        '{a} and {b} do not sit together any more. Nobody threw anything. It just went cold, like the soup.', 'The Thursdays of {a} and {b} have stopped. Each of them says the other was going to ring.', '{a} and {b} are down to a nod, and the nod is getting shorter.'],
    'foe' => ['{a} sent back the Christmas card from {b}. It was opened first, for the money.',
        'The barber has had to give {a} and {b} different days.',
        '{a} and {b} have stopped borrowing each other\'s ladders. In that line of work it is as good as a letter.',
        '{a} and {b} are not speaking. Their drivers have been told not to wave.', '{b} crossed the road to avoid {a} yesterday. {a} crossed it too.', 'There is bad blood between {a} and {b}, and it is no longer being kept indoors.',
        '{a} have taken the picture with {b} in it down from the wall of the club.', 'Somebody asked {a} about {b} and was shown out by the coat.'],
    'loan' => ['{a} could not make the rent. {b} did, and have not mentioned it since, loudly.', '{b} put {money} in an envelope for {a}, who are having a thin month.', 'A friend in need: {b} found {money} for {a}, and wrote down nothing.'],

    // small things, for the book
    'warm_foe' => ['both of them have had trouble with {c}'], 'warm_kin' => ['their families are related'], 'warm_far' => ['they live too far apart to quarrel'], 'warm_kind' => ['somebody brought soup'], 'warm' => ['a small favour was returned', 'the right wreath came to the right funeral', 'a van was lent, and came back with petrol in it'],
    'cold_city' => ['one city is not big enough for both'], 'cold_kin' => ['their families are not speaking'], 'cold_side' => ['they are friends with {c}'], 'cold_proud' => ['somebody was kept waiting in a corridor'], 'cold' => ['a debt was remembered differently by both sides', 'a remark was made about a hat', 'somebody parked across somebody else\'s gate'],

    // going back on it: what the owner's room reads beforehand...
    'why_want' => ['what they want is in the way of a friend'], 'why_strong' => ['their friends have a whole city, and they would like it back'], 'why_city' => ['there is one city, and their friends are bigger in it'], 'why_bought' => ['{c} have offered them {money} to do it'],
    'why_side' => ['their friends in {c} cannot stand them, and somebody has to be dropped'], 'why_money' => ['their rent is due, and the kitty of their friends is not guarded against friends'], 'why_weak' => ['their friends are going under, and the first one out keeps his shoes'], 'why_other' => ['they have had enough'],
    // ...and what the city reads afterwards
    'turned_want' => ['{a} have gone back on {b}. Friendship was good while it was cheap.', '{a} tore it up with {b} this morning. They had plans, and {b} were standing on them.'],
    'turned_strong' => ['{a} have had enough of standing in the shadow of {b}. It is a big shadow, and they have told it so.',
        '{a} have dropped {b}. They said it was hard to be friends with somebody who owns the pavement.', '{a} walked out on {b}, who have grown so large that there was no room left at the table.'],
    'turned_city' => ['{a} and {b} were friends as long as neither looked at a map. {a} have looked at a map.',
        '{b} came home to find {a} on their corner and the friendship on the doorstep, in a bag.',
        '{a} have turned on {b}. They live round the corner from each other, and that was the trouble.', 'It is over between {a} and {b}: one city, two gangs, and somebody had measured it.'],
    'turned_bought' => ['{b} had a friend until Tuesday. {a} do not say what changed, and have asked the tailor to hurry.',
        '{a} are not friends with {b} any more. Somebody made them see it differently, and they counted it twice.',
        '{a} went back on {b} overnight, and paid for breakfast in new notes.', '{a} have dropped {b}. No reason was given. {a} have, however, bought a car.'],
    'turned_side' => ['{a} have dropped {b}. They had two friends who could not be in one room, and have kept the other.', 'It was {b} or somebody else, and {a} have chosen somebody else. The seating at weddings is easier now.', '{a} and {b} are finished. The company {a} keep these days had asked for the chair.'],
    'turned_money' => ['{a} have gone back on {b}. They were behind with the rent, and it turned out loyalty was not an asset.', '{a} are done with {b}. Being friends was costing them the lunches.'],
    'turned_weak' => ['{b} looked round for {a} and found a warm chair. It has not been a good year to be {b}.',
        '{a} have left {b} to it. {b} have been losing, and {a} say it is catching.', '{a} dropped {b} on the worst day {b} have had this year. The timing has been admired.'],
    'turned_other' => ['{a} have broken with {b}. Asked for a reason, they asked who was asking.',
        'The friendship of {a} and {b} is over. Each of them has kept the photograph, for the darts.',
        '{a} went back on their word to {b}. The paper is in two pieces, and so is the mood.', '{b} have been let down by {a}, who are said to have been looking out of the window for weeks.'],
    'turned_notice' => ['{a} have told {b}, politely and in writing, that they are not friends any more. {b} are having it framed, to throw.', '{a} gave {b} notice, like a lodger. {b} would have preferred a brick.'],
    'turn_off' => ['{a} have thought better of it about {b}'],

    // the elder's table
    'table_call' => ['{who} has been about since before the lamps, and has had enough: {n} gangs are asked to a table in {city}, and to wipe their feet.', '{who} has booked {place} in {city} and asked {n} gangs who are not speaking to come and not speak there.',
        'Word has gone round from {who}: {n} gangs, one table, {place} in {city}. Coats on the hook, and everything in the coats stays there.'],
    'place' => ['the back room of a laundry', 'the room over the barber', 'the cellar of a church that sold the church', 'the function room of a bowls club', 'a cafe that is closed on purpose', 'the kitchen behind the chip shop'],
    'comes_losing' => ['They are losing, and would sit on a nail to have it stop.'], 'comes_kind' => ['They were hoping somebody would ask.'], 'comes_broke' => ['There is supper, and they are behind with the rent.'], 'comes_elder' => ['Nobody says no to {who}. It has been tried.'], 'comes' => ['They will come and listen, they say, and sit near the door.', 'They will come if there is soup.'],
    'stays_winning' => ['They are winning, and see nothing to discuss.'], 'stays_proud' => ['They do not go to tables. Tables come to them.'], 'stays_grudge' => ['Not while {c} are breathing the same air, they said.'], 'stays' => ['They sent a card. It was blank.', 'They are washing their hair, all of them.'],
    'table_no' => ['{a} will not be coming to the table of {who}. {why}', 'A chair at the table of {who} stays empty: {a}. {why}'],
    'table_sit' => ['{n} gangs have hung up their coats at the table of {who}. The floor has been swept, and will be again.',
        '{n} gangs sat down in {place} last night. The door was shut, and {who} had the key.', 'They came: {n} gangs, one table, and {who} at the head of it, cutting the bread so that nobody else had the knife.', '{n} gangs are round the table of {who}. The hat stand has collapsed under what was in the coats.'],
    'table_out' => ['{a} walked out over the terms. They took their hats and, by mistake or not, the sugar.', '{a} have left the table in {city}. The chair is being mended.', '{a} heard the terms read as far as the second line, and then the door was heard.'],
    'table_held' => ['{who} asked for {days} days without a shot, and {names} have said yes, some of them with their teeth together.',
        'It is agreed. No war between {names} for {days} days. {who} made them say it one at a time.', '{names} have shaken hands on {days} quiet days. {who} counted the fingers afterwards.', 'The table held: {names} leave each other alone for {days} days, by the word of {who}.'],
    'table_broke' => ['Nothing came of the table of {who}. They could not agree on where to sit.', 'The table in {city} broke up without a word signed. {who} finished the soup alone.', '{who} has sent everybody home. Some people, {who} said, have to be bored into peace.'],
    'table_empty' => ['{who} laid the table for {n} gangs and nobody worth making peace with came. The bread went to the ducks.', 'The chairs in {place} were empty. {who} waited an hour, for form, and turned the lamp down.'],
    'table_gone' => ['There will be no table in {city}. {who} is not able to come, and nobody else had the key.', 'The table in {city} is off. It needed {who}, and {who} is elsewhere.'],
    'term_quiet' => ['Nobody at this table starts on anybody else at it for {days} days.'], 'term_wars' => ['What is going on between them now stops tonight, and nobody has won.'], 'term_purse' => ['{a} put {money} in the hand of {b}, for the trouble.'], 'term_word' => ['Whoever breaks it answers to everybody who kept it.'],
    'peace' => ['{names} have agreed to leave each other alone for {days} days.', 'It has gone quiet between {names}. It is meant to stay so for {days} days.'],
    'truce_broken' => ['{a} have broken the peace with {b}. Everybody who kept it has made a note.', 'The word {a} gave {b} lasted {span}. The others at that table are pushing back their chairs.', '{a} went for {b} with the peace still on. Nobody will lend them a pen again.'],
    'truce_break' => ['with a promise still warm in the drawer', 'before the ink on the last peace was dry', 'having promised, in front of people, not to'],

    // one gang with a whole city
    'fallen' => ['Ask for the time in {city} and somebody will look at {a} first. It is theirs, and nobody remembers signing anything.',
        '{city} belongs to {a}. The shops pay them, the corners know them, and the others ask before they park.', 'There is one gang in {city} now that matters, and it is {a}. The rest are furniture.', '{a} have {city}, all of it, down to the pigeons. It took weeks, and then it was simply so.'],
    'risen' => ['{city} has changed its mind about {a}. The barber made them wait like anybody else.',
        '{a} have lost their hold on {city}. Shopkeepers are practising the word no.', '{city} is nobody\'s again. {a} still have the hats, and not the corners.', 'It is over for {a} in {city}: people have stopped asking them where to park.'],
    'league' => ['{names} have sat down together about {a} and {city}. They agree on nothing else.', 'Nobody likes {names}, least of all each other, but they have put that aside until {a} are out of {city}.', '{names} have made common cause against {a}. The minutes of the meeting are one word long.'],
    'league_war' => ['because somebody had to be first through the door', 'on behalf of everybody who used to have a corner in {city}', 'to see whether {city} can be opened from outside'],
    'pay' => ['{names} have worked out what it costs to be left alone, and will pay {a} by the week.', 'The others have knuckled under. {names} pay {a} on Mondays or thereabouts, and call it a subscription.'],
    'levy' => ['{a} have had their week from the others: {money}, in envelopes that nobody signed.', 'The collection for {a} came to {money} this week. It is not for charity.', '{money} went round {city} in a biscuit tin and stopped at {a}.'],
    'levy_none' => ['The tin came back to {a} empty this week. Everybody was very sorry about it.', 'Nobody had anything for {a} this week. Several people showed them the linings of their pockets.'],
    'rot' => ['{a} have {city} and nobody left to fight in it, so they have begun on each other.', 'It is lonely at the top of {city}. {a} are arguing about who gets the good office.', '{a} have everything in {city} except a quiet evening. There were raised voices about a car.'],
    'why_rot' => ['a whole city to share out, and nobody can agree on the shares'],
];
