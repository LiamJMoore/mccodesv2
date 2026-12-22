<?php
// The Fourth Column, chapter 2. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 2 | The Tide Clerk | Saltgate | city=2 level=6 act=1 thing=clock
is: At the customs house there are two clocks. One of them is right.

# start | pic=customs who=finch
"I'm not going," says Finch. "I'm not going." He has his coat on.

He turned up at the station with a sandwich and a false beard, and has since taken off the beard to eat the sandwich. When you showed him the grey card he sat down on somebody's luggage.

"I never saw the place," he says. "I never saw the place. But Crane had me write out the harbour book twice each month, a fair copy and another. One stayed in the safe. The other went in a mailbag to Saltgate, and I used to wonder who it was for. You don't make a fair copy for nobody. You don't mind your sevens for nobody."

[finch=kept] "You gave me a floor once," he adds. "I'm no good in a fight. But I can read anybody's writing, and I can do it back to them."

[finch=told] "We're square, you and me, since the train," he adds. "So this is me being stupid of my own accord."

The fourth column. In Crane's book it was a person. If somebody reads the books of fourteen harbours, or fourteen towns, that is a very long column.
> Go down to Saltgate -> house ; need=city:2 :: Finch had copied the harbour book twice a month for years, and never asked who the second copy was for. You went down to Saltgate to ask for him.

# house | pic=customs who=pell
The customs house has a counter, a stove, a cat, and two clocks side by side on the wall. They disagree by eleven minutes.

"That one's the time," says the woman behind the counter. "The other is for the boats. If a master thinks he's late he fills in the form without reading it." She has ink on her cuff and a cardigan done up one button wrong. A sign says MISS O. PELL. "You have the look of somebody without a form."

You say the word sack.

Miss Pell looks at the clock. Then she looks at the other clock, as though it might be more encouraging.

"There is a bag that comes with the evening tide," she says, "and it isn't on the manifest, and I pass it. I have passed it for nineteen years. I once let a ship through that had people in the hold, you see. I was twenty-three. I didn't look, and I wrote that I had looked. Nobody ever found out except whoever it is that sends me a card on the anniversary."

"What do the cards say?"

"They say thank you," says Miss Pell.
? talk 1 > Tell her what Crane's fourth column was -> trusts ; pelltrust=yes :: You told Miss Pell the truth about the bag, and she wrote you out a form for it. // stiff :: You told Miss Pell the truth about the bag. She heard it out, stamped something, and asked you to leave.
> Say nothing, and come back at night for the bag -> night :: You did not tell Miss Pell what she had been passing for nineteen years. You decided to find out how much of it there was.

# trusts | pic=customs who=pell
She does not cry. She takes off the cardigan, does up the buttons properly, and puts it back on.

"Persons," she says. "In the fourth column. I had supposed it was tea."

She pulls a pad towards her and writes for some time. It is a customs form in triplicate for one bag, contents various, to be examined. The examining officer is you.

"The night watch won't read it," says Miss Pell. "But I'll know it's been done right. The sorting loft is over the boat shed. The watch has a drink at ten, if he has a drink." She considers. "He has not got a drink."
> Go up to the loft -> night

# stiff | pic=customs who=pell
"This office closes at six," says Miss Pell. By the clock for the boats it already is.

She holds the door for you. She is shaking, only slightly, in the way a shelf does when a train goes by underneath. As you pass she says, very low, to your top button: "The loft over the boat shed. I didn't tell you. If they ask I shall say I didn't tell you, and it will be the second lie I have ever told."
> Go up to the loft -> night

# night | pic=quay who=finch
The loft is over the boat shed. Under it, on a box, sits the night watch: a wide man in oilskins, with a lamp, a whistle, and nothing whatever to do until seven in the morning.

"There's him," whispers Finch, "and there's him in the water." He means the reflection. He is counting it to keep calm.

The evening bag has come in. You can see it through the hatch, grey canvas, hanging from a hook like something in a butcher's.
> Make the watchman a present of a barrel -> loft ; need=barrel:50 ; give=barrel:50 ; watch=drunk :: You made the night watch a present of a barrel. He sang until three, and by his own account it was the best night the customs service had ever had.
? quick 1 > Go up the crane and in by the hatch -> loft :: You went up the harbour crane and in by the hatch, with Finch below you saying be careful, be careful. // fall ; heat=8 ; hosp=3 :: You went up the harbour crane, and part of the way down it.
> Do a few jobs along the quay until he is called away -> loft ; need=crimes:8 ; heat=6 :: You gave the night watch so much to look into along the quay that he forgot the one thing he was there to look at.

# fall | pic=quay who=finch
The pulley had not been greased since the old king. It says so, at the top of its voice, and you come down in a heap of net.

There is a whistle, and a good deal of running. You are the one on the ground, so nobody thinks to look at the loft, or at the thin man going up the ladder into it saying oh dear, oh dear, all the way to the top.

He is back in ten minutes with the bag inside his coat, green as a bottle. "Don't make me do that again," says Finch. He only says it once. You have never been so impressed with anybody.
> See what he has got -> loft

# loft | pic=cards who=finch
There are four hundred and six of them. Finch lays them out on the boards in rows, by town, because that is the kind of mind he has.

Harrow Cross, Vesper, Cinderford, Highmere. A line of towns, all the way up to a name you do not know. The cards are all grey and all polite.

| Miss V. We would be obliged if you left the side gate on the latch, Tuesday.
| Dr. H. Kindly mislay the second page.
| Mr. Amsel. The door of the shop, Thursday, at two in the morning. It need only be unlocked.

"There's no money in it," says Finch slowly. "Look. Nobody's asked for money. It's all only something small. One leaves a door. One's late. One looks the other way. None of them knows about the rest." He has stopped saying things twice. "It's a machine. It's a machine made of people being a bit ashamed."

Below, the boat clock strikes, eleven minutes early. If this bag does not go up the line tonight they will know in the morning who passed it.
> Take the bag, and break the window so it looks like thieves -> covered ; pell=covered ; mercy+1 ; heat=10 :: You broke the customs house window from outside, robbed it properly, and left Miss Pell with nothing to explain. It cost you a night of police whistles.
> Copy what you can and send the bag on -> copied ; pell=friend ; mercy+1 ; need=cool:1 :: You sat up with Finch and copied four hundred and six cards by hand, and the bag went up the line on time with nobody the wiser.
> Take the bag and go. She has passed worse -> burned ; pell=burned :: You took the bag. Miss Pell had passed worse in nineteen years, you told yourself, and you were nearly at the station before you stopped telling yourself.

# covered | pic=quay who=pell
You do it thoroughly: the window, a drawer or two, the petty cash. You leave the cat, which has slept through it.

In the morning Miss Pell stands in the broken glass with a constable and describes the thieves. There were six, she says. They had moustaches. It is the third lie of her life, and she is getting better at them.

When he has gone she takes the second clock off the wall, the one for the boats, and pushes it across the counter to you.

"I shan't be needing two," says Miss Pell. "I thought I might try just having the one time."
> Put Mr Amsel's card at the top of the pile -> end

# copied | pic=customs who=pell
It takes until five. Finch writes with both hands towards the end, a thing you had taken for a rumour. When the bag is tied up again you would swear nobody had ever opened it.

[pelltrust=yes] Miss Pell has sat up with you and made the tea. "I should like to go on passing it," she says. "If I stop they will only find somebody else who isn't sorry. But I could look, now. I could look, and write to you."

[pelltrust!=yes] Miss Pell comes in at six and finds the pair of you asleep on her floor with the cat. She reads one of the copies. She reads another. "I could look," she says at last. "In future. If I looked, and wrote to you, would that count?"

You say that it would. She takes down the clock that has always been wrong and gives it to you, for want of a medal.
> Put Mr Amsel's card at the top of the pile -> end

# burned | pic=quay who=finch
The first train is a slow one. Finch sits with the bag on his knees and does not eat his other sandwich.

By noon it is all over the harbour that the tide clerk at Saltgate has been relieved of her post. Nineteen years, and not one form out of place. They let her keep the cat.

In the bag, under the cards, you find a clock wrapped in brown paper. She must have put it there before you came. There is a label tied to it in ink, in a very neat hand: FOR WHOEVER LOOKS. THIS ONE IS WRONG, BUT IT IS KIND.
> Put Mr Amsel's card at the top of the pile -> end
T;
