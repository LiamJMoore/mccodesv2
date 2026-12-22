<?php
// The people of Harrow Cross. How these are written is explained at the top of engine/mods/Souls.php.
return <<<'TXT'
@ mags | Mags Dunmore | Mags | Keeps the bar at the Lantern | she | city=1 temper=dry door=raid sweet=
is: Lets the room upstairs, pours downstairs, and has never been heard to ask a question she did not know the answer to.
stranger: The woman behind the bar at the Lantern
taste: crimes+0 fights-1 heists+1 gym+1 votes+1
loves: Pot of Tea, Red Carnation, Brass Lighter, Record of a Slow Song
hates: Dock Rum, Broken Bottle
ties: nib-15 tobit+35 vesper+20 hob+30 ottilie+25 con+20
day: 3-10 * * - | Upstairs at the Lantern | asleep, and not to be woken by anything smaller than a fire
day: 10-12 6 * market | The Market | buying lemons and arguing about lemons
day: 10-13 7 * back | Tallow Street chapel | in the back pew, for the quiet
day: 10-17 * rain strip | The Lantern | putting pans under the leaks, by pitch
day: 10-17 * * strip | The Lantern | doing the accounts on the back of a beer mat
day: 0-24 * * strip | The Lantern | behind the bar, drying the same glass
of nib: "Osgood has a stool here. She thinks nobody has noticed that she writes on her cuff. I send the cuffs out with the bar towels, and I read them."
of tobit: "Lisle fitted every lock in this building and he still knocks. You can build a whole opinion of a man on that."
of hob: "He came in on the day after his brother went into the harbour, and asked for two glasses. I have never charged him for the second one. He has never mentioned it, and nor have I until now."
of ottilie: "She sits at the end, with her back to nobody. Tips well. Never looks at how a person is, only at how they are going to be."
secret: Mags does not own the Lantern. It was left to a man called Dunmore, she found his papers in a drawer, and there has never been a Mr Dunmore, or for that matter a Mags
msg bucket: The bucket is full of money. Somebody has been putting it in there all week, a note at a time. I have asked everyone, and they all looked at the ceiling. The roof man comes on Thursday. I do not know what you said to people. I am not asking.
# first | A stool at the Lantern | first
The bar is long and most of it is empty. The woman behind it puts a glass in front of you before you have said anything. "You are the one who is new," she says, "or you are the one who is old and has changed coats. Either way there is a tab."
> "New. I would like to stay that way." | w+5 t+3 | "Nobody does," she says. "But it is a nice thought to come in with. Mags."
> "What did I drink last time?" | w+4 t+2 | "Same as this. You made the same face." You have never been here before. You find that you are not certain of it.
> Pay for the glass and say nothing | w+3 t+5 cost:0.2 | She rings it up, and looks at you with something like interest. "Mags," she says, after a time, as if you had asked.
# bucket | Under the leaks | once t=5
There are nine pans on the floor of the Lantern, and each has its own note. "The roof wants four hundred," says Mags. "The man wants it before he will get his ladder out. I have stopped hearing the drips. I hear when one of them is late."
> Ask around for her, quietly | w+5 t+4 msg:bucket:60 | "I did not ask you to," she says. "No," you say. She moves a pan an inch to the left, and the tune improves.
> Offer to go up there yourself | w+4 t+3 | You are up there an hour. You stop two leaks and start one. She renames the pans. "It was a kind thought," she says, looking up through it.
> "Have you tried a bigger bucket?" | w+1 t+1 | "You should go into government," says Mags.
# finch | The room upstairs | once t=12 after=bucket
"There was a lodger before you," says Mags. "And one before him. They all leave something. A hat, a tooth. The last but two left a suitcase, and said he would be ten minutes. That was in March. I did not look at which March." The suitcase is under the bar. It has begun to be used as a step.
> Open it | w-1 t+2 | It is full of beer mats from this bar, one for each night that he was here, with the date on every one, and what you had said to him. What Mags had said to him. She shuts it again. "Well," she says. "And I thought that he was only cheap."
> Leave it shut | w+4 t+5 | "That is what I think, too," she says. "If it is his, it is his. If it is a body, it has been very quiet." She steps up on it, to reach the gin.
> "Ten minutes is not up yet." | w+5 t+3 | She laughs, which you had been told does not happen. It is short, and she looks round to see who did it.
# name | Mr Dunmore | once t=24 after=finch secret
Late. The chairs are on the tables. Mags has poured two, and that is new. "There was a Dunmore," she says. "On paper. The deeds were in a drawer, when I came in here to get out of the rain, nineteen years ago. A bar with nobody in it, and a man's name, and no man. I thought, somebody ought to open up. So I put a D in front of what I had."
> "What was it before?" | w+4 t+6 | "Wet," she says. "It was wet, and it was a Tuesday." She clinks your glass. You will not get nearer than that, and nor will anyone.
> "It is your bar. Ask anybody." | w+7 t+5 | "That is why I never ask anybody," she says. But she goes round and touches the lamps, one at a time, as she puts them out.
> "That is a very good secret. What is it worth?" | w-9 t-8 g+20 | "It is worth what you just spent," says Mags. She takes your glass away. It was not empty.
# lemons | Eleven lemons | 
"Twelve," says Mags, to a paper bag. "I paid for twelve." She tips them out on the bar. Eleven, and they roll in eleven directions. "It is not the lemon. It is that he looked me in the face."
> Go back and get the lemon | w+4 t+2 | He gives you two, and an apology, and asks if she is very angry. "Say yes," says Mags, later. "Always say yes."
> Slip one of your own in, and count again | w+3 t+3 | "Twelve," she counts. She holds the twelfth up to the light. "This one has been in a pocket." She puts it in the best glass on the shelf.
# quiet | A man asleep at table four | by=dusk,night
"He has been there since six," says Mags. "He is not drunk. He came in and asked if it was all right to be somewhere. I said that it was four pence." She has turned the lamp down over table four, and is talking low.
> Put your coat over him | w+5 t+2 | He is gone when you next look. The coat is folded, better than it has ever been folded, and there are four pence on it.
> Look at his boots | w+2 t+4 | Good boots, resoled twice, and walked a long way in one direction. "Yes," says Mags. "I saw. Going, not running. It is a different thing."
> Say that he is bad for business | w-3 | "He is the business," she says. You had not thought of it like that. You do for the rest of the evening.
# order | What they drink |
"Go on," says Mags. "You sit there every night looking as if you know people. The next one through that door. What do they have?" The door opens. It is a priest, in a hurry, with his collar in his hand.
> "Whisky. No water. Then another." | w+3 t+2 | He asks for milk. Then he looks at the milk, and at her, and asks if she would put something in it. "Half marks," says Mags.
> "Nothing. He wants the telephone." | w+4 t+3 | He wants the telephone. Mags looks at you for a while. "You can do Thursdays," she says.
> "The same as he did last week." | w+4 t+1 | "He has never been in here in his life," says Mags loudly, and the priest looks at you both with real love.

@ ottilie | Ottilie Crewe | Ottilie | City coroner | she | city=1 temper=sharp door=patch sweet=
is: Meets everybody in the end, and is seldom surprised by how they got there.
stranger: A tall woman washing her hands at a public tap, up to the elbow
taste: fights-2 mug-2 heists-1 gym+1 cases+2 chases-1 cars-1 bosses+1
loves: Pair of Kid Gloves, Ground Lens, Flask of Night Coffee, Smelling Salts
hates: Morphine, Broken Bottle
ties: mags+25 nib+20 vesper-20 tobit+10 lazar+10
day: 1-8 * * - | A flat with no pictures in it | asleep, on her back, with her arms folded
day: 8-13 1-5 * downtown | The mortuary steps | taking the air, which she says is wasted on the living
day: 13-18 1-5 * downtown | The coroner's court | waiting to be asked a stupid question by a barrister
day: 8-18 6 * market | The Market | choosing a fish, with more care than the fish expected
day: 8-18 7 * docks | The Docks | on the coal steps, by the ladder, where things come in
day: 18-1 * fog back | Back Streets | walking home the long way, because in fog somebody always falls down the area steps
day: 0-24 * * strip | The Lantern | at the end of the bar, with a small brandy and a large report
of mags: "She looks after the ones who are not dead yet. We compare lists."
of nib: "Miss Osgood asks me how, and when, and with what. She has never once asked me who they were. I tell her anyway. It does not go in."
of vesper: "Ninety-four lodgers, and not one of them has ever been brought to me. That is either a very good house or a very bad one. I am a scientist. I am keeping an open mind."
of tobit: "He let me into a room that had been locked from inside. He stood on the step with his hat off until I had finished. He was the only one that day who did."
secret: Ottilie Crewe has signed for one man who was not dead, and he sends her a postcard with a lighthouse on it every New Year
msg card: A postcard has come. It is not New Year. It says "Fine here. Thank the friend who did not ask." I do not know how he knows. I have put it under the skeleton.
# first | At the tap | first
"Do not shake it," says the tall woman, when you put your hand out. "I have washed, but one always wonders afterwards." She looks at your face, then at your knuckles, then at how you are standing. It is like being measured, and then you see her bag, and know what for.
> "How long have I got?" | w+5 t+3 | "With that liver, forty years. With that expression, about a week." She dries her hands. "Ottilie Crewe. I hope not to see you at work."
> "Rough night?" | w+4 t+4 | "He had a rough night. I had a long one." She thinks about it. "Thank you. People do not ask. Crewe. Ottilie."
> Put your hands in your pockets | w+2 t+3 | "Too late, I have seen them," she says. "The left one wants a splint. Ottilie Crewe. That was free."
# hat | Cause of death | once t=6
She has a hat on the table, in a paper bag. "Fell from a window, says the constable. He fell from a window with his hat on, and it stayed on, and he landed on the other side of the road." She turns it round. "I have to write a word in a box by four o'clock. There is only room for one word."
> "Pushed." | w+3 t+3 | "Thrown," she says. "It has more air in it. But we agree in principle." She writes it very neatly, and presses hard.
> "Whose hat is it?" | w+6 t+4 | She stops. She takes it out of the bag again and turns back the band. It is a size too small, and it has somebody else's name in it. "Oh," says Ottilie Crewe, with great pleasure. "Oh, well done."
> "Does the constable matter to you?" | w+3 t+2 | "He has a wife and a large moustache. No." She writes, and leaves the constable to make of it what he can.
# gloves | Somebody's daughter | once t=14 after=hat
"There is a girl," says Ottilie. "Nineteen. River. No name. I have had her for nine days and I am supposed to have her for seven. If nobody comes there is a number, and a field." She is wearing her outdoor gloves indoors. "I have been telling them the paperwork is lost."
> Go and ask along the river | w+6 t+6 | It takes you a day. A laundry, a room, a landlady with a photograph. You bring back a name on a piece of paper, and she reads it aloud to the drawer, before she does anything else at all.
> Pay for a stone | w+5 t+5 cost:3 | "What shall I put on it?" she says. You tell her: "Somebody's." It is a small stone. She has been seen there on Sundays, being rude to the grass.
> "Lose it for another week." | w+3 t+4 | "I am a public servant," she says. She opens a drawer and drops the file behind it. "How clumsy." The aunt comes on the Thursday.
# lighthouse | A signature | once t=26 after=gloves secret
"I have signed four thousand certificates," says Ottilie, "and one of them was a lie. He was in my drawer. He had been put there to be got rid of. He opened his eyes, and said, 'Please.' There were two men in my corridor, waiting to see the paper." She looks at the brandy. "So I wrote them one. My best handwriting."
> "What happened to him?" | w+5 t+5 msg:card:70 | "He keeps a light, on a rock. He is extremely bored. I get a card." She is nearly smiling. "It is the only one of my patients who has ever written."
> "You would do it again." | w+6 t+6 msg:card:90 | "I look in every drawer twice," she says. "Every morning. You had not asked, and I had not told you."
> "That is perjury." | w-7 t-6 g+15 | "It is," she says. "I looked it up. I also looked up what they were going to do to him. That took longer to read." She finishes the brandy and goes home early.
# fish | The honest fish |
Ottilie has a fish by the gill, and the fishmonger by the eye. "Caught this morning," he tells her. "This animal," says Ottilie, "died on Tuesday, of fright, in a net, and was then dropped. I can tell you which side it landed on."
> "What does the crab say?" | w+4 t+2 | She lifts it to her ear. "It would like a lawyer." The fishmonger has gone rather grey, and she gets the crab at cost.
> Buy the fish off the poor man | w+2 t+1 cost:0.2 | "You are soft," she says, not displeased. "It will be ill before you are, so you will have warning."
# knuckles | Occupational | 
She has got hold of your wrist, and is turning it to the light as if it were not attached to you. "Do you know what kills people in your line? Not knives. Stairs. They run down them in the dark with something heavy." She lets go. "Mind the stairs."
> "What kills people in yours?" | w+5 t+3 | "Being interested," says Ottilie, and looks at you a little longer than she had meant to.
> Promise to use the lift | w+3 t+2 | "Lifts," she says darkly. She will not go on. You take the stairs, slowly, holding the rail.
# court | A stupid question | by=day,dusk
"He asked me," says Ottilie, "whether I could be SURE the man was dead. I had his heart in a jar, on the table, with a label on it. I said that in my view the outlook was poor. They have fined me ten dollars."
> Pay the fine for her | w+4 t+2 cost:0.4 | "I shall frame the receipt," she says, and she does. It hangs where another person would have put a picture.
> "Worth it?" | w+5 t+3 | "I am saving up for the next one," says the coroner of Harrow Cross.

@ tobit | Tobit Lisle | Tobit | Locksmith | he | city=1 temper=shy door=key sweet=
is: Can open anything in the city, and knocks.
stranger: A small man on his knees at a keyhole, with his hat beside him
taste: crimes-1 fights-2 heists+2 relics+1 gym+0 races-1 cars+0
loves: Clockwork Movement, Skeleton Key, Music Box, Steel Spring
hates: Crowbar, Sledgehammer
ties: mags+35 hob+25 nib-5 vesper+15 delphine+30 isaura+15
day: 22-7 * * - | A room over his shop | in bed, with eleven locks on the door and the window open
day: 7-10 1-5 * market | A stall in the Market | cutting keys, and not looking at who for
day: 10-17 1-5 * downtown | On somebody's doorstep | on his knees at a keyhole
day: 7-17 7 * yard | The prison wall | listening to them lock up, for the pleasure of it
day: 7-17 6 * back | His shop on Tallow Street | with the insides of a clock spread out on a napkin
day: 0-24 * rain back | His shop on Tallow Street | by the stove, oiling things that did not ask to be oiled
day: 0-24 * * strip | The Lantern | in the corner with a half of stout, facing the door
of mags: "Mrs Dunmore has a very good lock. I put it in. She never uses it. I think that is the bravest thing I know about anybody."
of hob: "We do not talk. We have not talked every Thursday for sixteen years. I look forward to it all week."
of vesper: "She has a door behind a wardrobe. I made that lock. She said it was for the cat. I have thought about that cat a great deal."
of nib: "She asked me whose house I had been at. I said that a lock is like a doctor. She wrote that down as well."
secret: Tobit Lisle spent six years as the Whisper, who emptied eleven safes and always locked them again afterwards
msg clock: The clock is going. I did not do anything new to it, I only sat with it. It struck four, at nine in the morning. I was so pleased that I did not like to correct it.
# first | At a keyhole | first
He does not look up. "Would you hold the lamp?" says the small man at the keyhole. "Not there. There. Thank you. The lady has locked herself out." You hear a voice inside, a man's, asking who is there. "Has locked her husband in," says the small man. "I did not like to say."
> Hold the lamp, and ask nothing | w+4 t+6 | It opens with a sound like a kiss. He puts his hat on so as to be able to take it off to you. "Lisle," he says. "Tobit. You have very steady hands."
> "How do you know that it is her house?" | w+3 t+4 | "I asked her what was in the hall," he says. "She said an umbrella stand, and that she hated it. You cannot make that up." He tells you his name, as if it were a thing you might not want.
> "Could you teach me that?" | w+4 t+2 | He looks at you for the first time. He goes slowly red. "No," says Tobit Lisle. "But it was very nice of you to ask."
# clock | A clock with a bad conscience | once t=5
"It stops at ten to four," says Tobit. "Every night. I have had it apart three times. There is nothing wrong with it. I think that something happened at ten to four." There are two hundred pieces on the napkin, and he knows when you have breathed on one.
> "Ask who had it before." | w+5 t+4 msg:clock:50 | He had not thought of that. He is so used to the thing being the answer. He goes away and comes back. "A widow," he says. "She used to get up at ten to four, to see her husband off to the boats."
> Hand him the pieces, in order | w+5 t+5 msg:clock:50 | It takes until the lamps are lit. You only get one wrong, and he puts it to one side and says it was very like the right one.
> "Sell it to somebody who sleeps." | w+2 t+1 | "Yes," he says, politely. You can see that he will no more do that than sell them the cat.
# glove | The man with the good coat | once t=13 after=clock
A man in a good coat was here, says Tobit. He wants a key cut from a bar of soap with a print in it. "It is a bank lock. I know the maker. I have been told what I will be paid, and also what will happen to my hands." He has them under the table.
> Go and see the man in the coat | w+6 t+7 g-10 | You explain to him about hands. It is a short talk, and he does most of the listening. You come back with the soap. Tobit washes with it, for a week, until there is no bank left.
> "Cut it. A little bit wrong." | w+5 t+6 | He stares. Then he goes to the bench, and is happy for an hour. It will turn once, all the way, and then nothing on this earth will turn it back. They find the man at the bank in the morning, still holding on.
> "Cut it. Take the money." | w-3 t-2 | He does as you say. He puts the money in a drawer, and locks it, and as far as anybody knows he has not opened it since.
# whisper | Eleven safes | once t=25 after=glove secret
"I should like to tell you something, and then not talk about it," says Tobit. "There were eleven. I never broke one. I sat with them until they opened. I took what was in there, and I locked them up again, because you should. The papers called me the Whisper." He is looking at his hat. "I liked it. That is what I wanted to say. I was not hungry, or anything. I liked it."
> "Why did you stop?" | w+5 t+7 | "The twelfth was empty," he says. "But for a note. It said, 'I heard you were good, I only wanted to see.' I thought that if there were two of us, one had better be a locksmith." He puts his hat on.
> Say nothing at all, warmly | w+7 t+7 | You are getting quite good at it. The two of you sit there and do not talk about it until closing. It is one of the better evenings that you have had this year.
> "There is a reward for the Whisper." | w-10 t-10 g+30 | "Four thousand," says Tobit. "It has not gone up. I look, sometimes." He gets off his stool. You hear him try the street door twice, from the outside, to be certain that it is shut.
# cat | Something about the cat |
"May I ask you something?" says Tobit. "If you had a lock, a good one, and there was a cat that could open it. Would you change the lock? Or would you feel that it had earned it?" He has a long scratch on his nose.
> "It has earned it." | w+5 t+2 | "That is what I thought," he says, with great relief, and puts down a second saucer. The cat is called Constable.
> "Put the lock on the fish." | w+4 t+3 | He is struck by this. He goes home to think about it. You hear that the cat had it open by Sunday.
# keys | Four hundred keys |
He has a ring of keys as big as a dinner plate. "Every house I ever did," says Tobit. "They give me back the old one, and I cannot throw them away. They do not open anything now. I know them all, though. Pick one."
> A long thin one | w+4 t+2 | "That was a school. The master lost it on purpose, on the first day of summer. I took a week to cut the new one. It was a nice week for them."
> The smallest | w+4 t+3 | "A diary. She was eleven. She wished me to promise that I had not read it. I had to say that I had not been able to help seeing the first line." He turns it over. "It said, 'Private.'"
> The one with rust on it that is not rust | w+2 t+5 | "Not that one," says Tobit, and you put it back, and he turns the ring so that it is on the far side.
# rain | A draught |  wx=rain
"Do you hear it?" The rain is coming down like gravel, and Tobit has his head on one side. "There is a window open. Three houses along, second floor. It is banging in four-four." He is suffering. "They are away until Friday."
> "Somebody ought to shut it." | w+5 t+4 heat-3 | "One would have to go in," says Tobit. You both consider the ceiling. When you look round he has got his hat. He is back in nine minutes, wet through, and shining like a lamp.
> Hum along with it | w+3 t+1 | He is polite about it. After a while he comes in with the second part, quite well, blushing.
TXT;
