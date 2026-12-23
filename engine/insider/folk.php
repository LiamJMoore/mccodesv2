<?php
/**
 * The people around an inside job, and what a post in a player's company lets somebody overhear (engine/mods/Insider.php). Plain text: the page escapes it.
 */
return [
// what turns up in each kind of company: half as useful as something from a job of your own, as nobody tells the new hand everything
'firms' => [
    'stand' => [['tip', 'What a man wrote in the margin', 'He buys the racing page, marks an address on it, and leaves it on the bench for somebody else.'], ['eye', 'The constable\'s free paper', 'He reads it all, standing up, facing the wall.']],
    'cart' => [['tip', 'An order for nine, at midnight', 'Nine sausages to a building that has been empty since June.'], ['eye', 'A patrol with a favourite corner', 'It is wherever the onions are. You decide where the onions are.']],
    'garage' => [['key', 'A spare that nobody collected', 'He sold the car. He did not change the garage.'], ['tip', 'Tyres changed for a rough road', 'There is only one rough road, and only one house at the end of it.']],
    'laundry' => [['coat', 'A uniform with no ticket', 'Starched, pressed, and nobody\'s until Tuesday.'], ['tip', 'A hotel that sent down no sheets', 'A whole floor of it is empty, and somebody is paying for it.']],
    'press' => [['file', 'A proof with a mistake in it', 'The mistake is the date. Somebody was going to swear by that date.'], ['coat', 'Forty invitations, one too many', 'It is a very good card. It says that you are expected.']],
    'brewery' => [['tip', 'A cellar with two doors', 'You roll barrels in by the one. The other has a bank on it.'], ['eye', 'The excise man\'s sample', 'He takes it home. In the morning he is not at his sharpest.']],
    'club' => [['tip', 'Who left, and when, and with whom', 'Three houses with nobody in them. You called the cabs yourself.'], ['coat', 'A coat left for a week', 'It has a warrant card in it. The photograph is mostly hat.']],
    'trucks' => [['tip', 'A load with no weight on the sheet', 'It says furniture. It says do not lean on it.'], ['key', 'The key to a depot that has moved', 'They took the lorries. They left the safe, as it was heavy.']],
    'studio' => [['coat', 'A box of uniforms from the last picture', 'Real cloth. The badges are chocolate, but only close to.'], ['tip', 'A street that will be shut on Thursday', 'For a chase. Nobody will look twice at a second one.']],
    'ships' => [['tip', 'A crate that is not to get wet', 'It stands on deck in the rain while they argue over who signed for it.'], ['eye', 'The pilot who does not look back', 'He says that it is bad luck. You have helped him to think so.']],
    'mine' => [['key', 'A tin of blasting caps', 'Counted by a man who cannot count past nine. There were ten.'], ['tip', 'An old working under the hill', 'The hill has villas on it now. Their cellars have thin floors.']],
    'airline' => [['tip', 'A bag that always flies alone', 'Every second Friday, with a seat of its own. It has never eaten the lunch.'], ['coat', 'A spare captain\'s hat', 'People tell a captain where the bags are.']],
    'casino' => [['tip', 'A winner who will not take a cheque', 'He is walking it home. It is a long way, and he is a slow walker.'], ['file', 'A page of the floor book', 'It has a name on it, and the name was supposed to be in another city.']],
    'rig' => [['tip', 'The supply boat\'s day', 'Six months of wages, one boat, and a skipper who gets seasick.'], ['key', 'A cutting torch, signed for by nobody', 'It opens tins. It is not particular about the size of the tin.']],
],
// those you work beside: the name, the number their face is drawn from, and what you know about them
'men' => [
    ['Cyril Tupper', 78, 'Has nine years in and has never been late. Brings two sandwiches, and gives one away.'], ['Mabel Orchard', 74, 'Is saving for a boat. Has a picture of it in the lid of her lunch tin.'],
    ['Desmond Achebe', 86, 'Sings under his breath. Knows all of the words and none of the tunes.'], ['Win Laidlaw', 102, 'Lost a brother to this place. Has never said which day.'],
    ['Percy Slight', 106, 'Borrows small sums, and pays them back in smaller ones.'], ['Rosa Quintero', 124, 'Sends half of it home. Will show you the photographs.'],
    ['Arnold Beck', 149, 'Retires in the spring. Has been counting on the wall.'], ['Judith Farthing', 88, 'Corrects people. Is usually right, which is what they mind.'],
    ['Little Osman', 131, 'Six foot four. Afraid of the cat.'], ['Dora Penhallow', 90, 'Has an answer for everybody but her landlord.'],
    ['Stanley Voss', 134, 'Was somebody once, somewhere else. Does not say where.'], ['Ivy Marchbanks', 96, 'Reads your tea leaves and is kind about them.'],
    ['Reuben Alder', 148, 'New. Still says good morning to the building.'], ['Kathleen Moy', 99, 'Mends everybody\'s gloves. Will not hear of being paid.'],
    ['Gus Fairweather', 112, 'Bets on dogs, and names them as if they were in the room.'], ['Nadia Prokop', 114, 'Works two jobs, and sleeps standing up at this one.'],
    ['Hubert Lyle', 66, 'Has a bad chest and four children, in that order of worry.'], ['Clara Bone', 94, 'Has asked for a rise every Friday since the war. It has become a friendship.'],
    ['Edwin Sorrel', 118, 'Keeps bees on the roof. Has offered you honey, twice.'], ['Tess Whitlock', 142, 'Laughs before the joke is over, to help it along.'],
    ['Barnaby Crewe', 101, 'Tells the same story about a whale. It gets longer.'], ['Agnes Dunmore', 105, 'Covered for you on your second day and has never brought it up.'],
    ['Solomon Hart', 100, 'Is learning to read, at his age, off the notices.'], ['Peggy Lorne', 158, 'Knows whose birthday it is. It was yours in May. There was cake.'],
],
// what the detective writes about you, by method: the small ones, then the large ones
'marks' => [
    'things' => [['Your hook was empty at noon. At one it was not.', 'You signed for four and handed back four. They were not the same four.', 'There was dust on your sleeve, of a kind that only the back room has.', 'Something was put down an inch to the left. You are left-handed.', 'A drawer that sticks was shut properly. You are the one who knows the trick of it.'],
        ['You were seen carrying something out under a coat, on a warm day.', 'A thing went missing in the hour when only three of you had the key.', 'The missing one turned up in your locker. It may have been a joke.']],
    'people' => [['Two people were asked about you. Both of them said that you are nice, and then thought about it.', 'You laughed at the wrong place in a story about a burglary.', 'Somebody says that you ask a lot of questions, for you.', 'You know the night man\'s first name. Nobody knows his first name.', 'You offered to swap a shift. You have never offered before.'],
        ['Somebody saw you there after hours, and waved. You did not wave back.', 'You told two people two different reasons.', 'A stranger was asked who they had come to see. They said your name, or one like it.']],
    'hours' => [['Your break was fourteen minutes. It is a ten-minute break.', 'You came in early. It was noticed because it was new.', 'You were at the clock before the bell went. Nobody else had moved.', 'Between twenty past and half past, nobody can say where you were.', 'You left last on Monday. And on Tuesday. And today.'],
        ['Your card says six. The gate says ten to seven.', 'Forty minutes, and three people who each thought that you were with one of the others.', 'You were in the building on your day off.']],
    'paper' => [['A form was filled in twice, and both of them have your sevens.', 'You asked for a list that you do not need.', 'Your initials are on a page that you had no reason to turn.', 'Somebody sharpened a pencil over the wrong file. You have a new pencil.', 'There is a ring from a cup on the plan. You take milk.'],
        ['There is a signature that nobody will own to, and it leans the way that yours does.', 'A page was typed after hours, on the machine beside your hook.', 'The visitors\' book has a line that was written with your pen.']],
],
// what is said of the others, whoever it is
'theirs' => ['was seen near it at the wrong time.', 'could not say where they had been.', 'has been spending a little more than usual.', 'was asked, and went red.', 'has the same boots as the print by the door.', 'made a joke about it, too early.', 'used to have the key.', 'asked what would happen to whoever did it.'],
// what comes of having let somebody take the blame. {who} is their name
'back' => [
    'They had nine days in a cell and lost the job. {who} is on your step with a hat in both hands, and does not raise their voice.', 'You see {who} from the tram, sweeping a yard that is not theirs. They see you as well. That evening there is a knock.',
    'There is a parcel. It is the mug you used to drink from at work, washed. {who} is standing across the road, to see you open it.', '{who} has worked it out. It took them three weeks, as they kept thinking that it could not be you.',
    'It is {who}. They say that they only want to know why, and you find that you have practised every answer but that one.', '{who} would like to come in. They have walked, as the tram is a tram fare.',
],
];
