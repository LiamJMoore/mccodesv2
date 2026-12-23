<?php
declare(strict_types=1);

/**
 * LMCodes: the degrees. Plain text. 'weeks' are three evenings a week apart: [what happens, [[what you say, what comes of it, words for the title], ...]].
 * The title of the thesis is "On " and the words of the first answer, then those of the second. The third is about you, and stays on the paper.
 * 'thesis' is the thing to be done in the city: [what it is, the counter it is measured by (MCC_PROGRESS), how many, where].
 */
return [
'law' => ['name' => 'Laws', 'title' => 'Bachelor of Laws', 'short' => 'LL.B.', 'teacher' => 'thrale', 'line' => 'For people who expect to need it.',
    'does' => 'Four errands a day before a trial, and not three', 'page' => 'court.php',
    'weeks' => [
        ['Miss Thrale puts a closed file on the desk. "He did it," she says. "You are for him. Where do you begin?"', [['With what they can prove', '"Good. It is always less than what happened."', 'the difference between doing it and being seen to'], ['With who else was there', '"There is always somebody. It is unkind, and it is allowed."', 'the convenience of other people'], ['With what he had for breakfast', 'She looks at you over the half-moons. "You would be surprised," she says.', 'breakfast, considered as an alibi']]],
        ['You find a paper that would sink him, and nobody else has seen it.', [['Hand it over', '"You would lose," she says. "You would lose standing up. I have seen it done, twice."', 'with some remarks on losing'], ['Put it back where it was', '"I have not heard you say so," she says, and turns the page.', 'with a chapter left out'], ['Ask him about it', '"Yes. It is the only answer that does not decide something for somebody else."', 'with the consent of the guilty']]],
        ['The last evening. "One day you will have a judge who is not well," says Miss Thrale. "He will ask you to write it for him."', [['"I would write it."', 'She is quiet. "So would anybody," she says. "Write it well."', 'Would write it'], ['"I would say so out loud."', '"I have often wondered," says Miss Thrale, "what that would have been like."', 'Would say so'], ['"Who asked you to?"', 'She shuts the file. She does not answer, and she gives you the highest mark in the class.', 'Asked']]],
    ],
    'thesis' => [['Solve three cases, and see how it is done from the other side', 'cases', 3, 'cases.php'], ['Do four jobs for people on the telephone, and read the small print of each', 'phone_jobs', 4, 'phone.php'], ['Bring in two people who ran', 'hunts', 2, 'hunter.php']]],
'medicine' => ['name' => 'Medicine', 'title' => 'Licentiate in Medicine', 'short' => 'L.M.', 'teacher' => 'karr', 'line' => 'The hours are bad, and the company is worse.',
    'does' => 'You can set yourself right in hospital twice a day, and not once', 'page' => 'hospital.php',
    'weeks' => [
        ['The night ward. Three come in together, and there is one of you.', [['The one who is quiet', '"Yes," says the Matron, and has already gone to the second.', 'the silence of the badly hurt'], ['The child', '"The child has a cut knee. I know. Everybody does it once."', 'cut knees, and what they cost'], ['The one with a pistol', '"He goes last," says the Matron. "He always goes last."', 'the order of the queue']]],
        ['A man wakes. He will not walk again, and he asks you whether he will.', [['Tell him', 'He says thank you. He says it as one says it to somebody who has given back a thing that they had borrowed.', 'told plainly'], ['Tell him tomorrow', '"It will be just as true tomorrow," says the Matron. "And he will have slept."', 'told in the morning'], ['Ask him what he does for a living', 'He mends clocks. You both look at his hands, and then he laughs.', 'told by the hands']]],
        ['The Matron gives you the key to the drawer with the thermometers, and says that she is going home for once.', [['Look in the drawer', 'It is there, under the cotton wool, and it has never been loaded. She must have known that night.', 'Looked'], ['Leave it shut', 'In the morning she counts the thermometers, and you, and is satisfied.', 'Did not look'], ['Give it back', '"You do it," you say. "Somebody ought to see you go home." She goes home.', 'Gave it back']]],
    ],
    'thesis' => [['Be good for something at the bench: make ten things', 'crafted', 10, 'craft.php'], ['Stand in a corner for three bouts that your man wins', 'bouts', 3, 'corner.php'], ['Go out among them: twelve encounters on the streets', 'encounters', 12, 'explore.php']]],
'works' => ['name' => 'Engineering', 'title' => 'Master of Works', 'short' => 'M.W.', 'teacher' => 'stroud', 'line' => 'It will stand, or it will not. Nobody can talk it round.',
    'does' => 'Three times a day you can listen in the tunnels without burning oil', 'page' => 'under.php',
    'weeks' => [
        ['Mrs Stroud takes you out to a bridge. She does not say whose it is. "Tell me what is wrong with it," she says.', [['Nothing', '"No," she says, after a time. "This one is all right." She pats it.', 'things that are all right'], ['The steel', 'She turns round quite fast. Then she says that it is a good guess, and it is the end of the lesson.', 'steel, and letters about steel'], ['It is in the wrong place', '"The mayor had a cousin with a field," she says. "They all are."', 'cousins with fields']]],
        ['A builder offers you good money to sign for a wall that you have not seen.', [['Go and see it', 'It is a perfectly good wall. He is offended. She is not.', 'inspected on foot'], ['Do not sign', 'Somebody else signs. You walk on the other side of that street for good.', 'and why I do not walk there'], ['Sign, and ask for more', 'She has you read out the name of a man and a dog, off a card. You had not asked how she came by it.', 'with an apology']]],
        ['There is a small drawing pinned over her desk. It is of the fifth one. It would have been the best of them.', [['"Why keep it?"', '"Because the drawing was right," says Mrs Stroud. It takes her a while to say it.', 'Asked why'], ['Straighten it', 'You put the corner back under the pin. The dog thumps its tail, once.', 'Straightened it'], ['"May I build it?"', 'She laughs, which you have not heard before. Then she looks at you, and stops.', 'Offered to build it']]],
    ],
    'thesis' => [['Bring up two relics from under the city', 'relics', 2, 'under.php'], ['Make twelve things that hold', 'crafted', 12, 'craft.php'], ['Work five days in a company, and see who carries it', 'shifts', 5, 'firms.php']]],
'arms' => ['name' => 'Arms', 'title' => 'Master at Arms', 'short' => 'M.A.', 'teacher' => 'cass', 'line' => 'Three years of learning when not to.',
    'does' => 'Once a day you can walk away from a fight and it costs you no experience', 'page' => 'battletent.php',
    'weeks' => [
        ['Cass has you watch a fight from the cheap seats, and asks when it was over.', [['In the first round', '"When?" "When he looked at his wife." She buys the peanuts.', 'fights that were over before they began'], ['When he fell', '"That was only when everybody else knew," says Cass.', 'falling down'], ['It is not over', 'She looks at the two of them, at the bell, on their stools, already hating it. "No," says Cass.', 'fights that are still going on']]],
        ['A big lad at the gym wants to hit you. He is drunk, and he is crying.', [['Let him', 'He hits you once. Then he sits down, and you sit down. It is quite a good evening.', 'by somebody who sat down'], ['Walk out', '"Hardest one there is," says Cass, who had been behind the door with a bucket.', 'by somebody who walked out'], ['Put him down gently', 'He is asleep before he gets there. You put your coat over him, and never see it again.', 'by somebody who lost a coat']]],
        ['There is a card on her shelf. The post came today, and there is nothing written in it. There never is.', [['"Do you ever answer?"', '"Every year," she says. "I send her a blank one back."', 'Asked'], ['"Who won?"', 'It is a long time before she says "She did." It is the first time that anybody has heard her count it.', 'Asked who won'], ['Say nothing', 'You wrap her hands for her. She lets you.', 'Said nothing']]],
    ],
    'thesis' => [['Win eight fights', 'fights_won', 8, 'battletent.php'], ['Win three bouts from a corner', 'bouts', 3, 'corner.php'], ['Get away from two chases', 'chases', 2, 'chase.php']]],
];
