<?php
// Street encounters: the Back Streets. How these are written is explained at the top of engine/mods/Streets.php.
return <<<'TXT'
# bk_ladder | The locksmith is locked out | at=back fig=man
A man is sitting on his own doorstep under a sign that says LOCKS, KEYS, NO LOCK TOO HARD. He is not looking at the sign. He is hoping that you are not, either.
> Pick it for him | labour 66 | m1.3 x1 | m0.1
+ Eleven seconds. He asks you not to tell anyone, and pays you as if you might.
- You snap a pick in it. He has a word for that. It is a trade word.
> Go in by the window, and leave by it | agility 60 | m2.1 h6 | hp-7 h2
+ You open the door for him from the inside, some time later, with a full coat. He says he had no idea it would take so long.
- There is a dog behind the window. It is a locksmith's dog: small, precise and very hard to open.
> Kick it in | strength 72 | m0.7 x1 h2 | hp-5
+ He looks at the door for a while. "Well," he says, "it is open," and gives you something for the sake of his nerves.
- It is a very good door. He sells it, he says, with a little pride.

# bk_washing | Washing day | at=back by=day fig=window
Nine lines of washing hang across the alley, and on the fourth, between two vests, is a police inspector's dress uniform, still dripping. A woman three floors up is looking the other way as hard as she can.
> Take it, and leave money on the peg | cost:0.4 100 | h-9 x2
+ An inspector's coat, seen from behind at dusk, has a remarkable effect on constables. You wear it for four streets.
> Take the money off the other pegs | agility 63 | m1.7 h5 | hp-5 h3
+ People do hang the oddest things out. You leave the vests.
- The line has a bell on it. The bell has nine husbands on it.
> Call up that it looks like rain | 100 | m0.4 x2
+ In a second the alley is full of arms. She throws you down a coin and an apple, and the uniform goes in last, folded very small.

# bk_chess | Two moves | at=back by=day,dusk fig=pair
Two old men are playing chess on a coal bunker. They have not spoken since a strike neither of them will name. One of them moves a bishop, looks at you, and very slightly raises an eyebrow.
> Look at the rook | IQ 64 | m1.4 x1 | m0.1
+ He sees it. Four moves later they are both shouting, which is the first conversation they have had in eleven years. Both of them pay you.
- It was not the rook. The other man takes his queen, and then your hat.
> Bet on the quiet one | cost:0.5 58 | m1.6 | x1
+ They are both the quiet one. You had meant the one on the left, and so, fortunately, had he.
- They are both the quiet one. You had meant the one on the left.
> Jog the bunker | 100 | x1 h1
+ Every piece falls over. They look at the board, and at you, and at each other. "Again?" says one. It is a start.

# bk_ear | Through the wall | at=back by=night fig=window
The walls here are one brick thick, and through this one two people are arguing about where he has hidden it. He says he has not hidden it. She says it is in the cistern, then.
> Be the plumber | IQ 61 | m2.2 h5 | hp-10 h2
+ You go in, you tut, you go out. It was in the cistern. They are still arguing when you reach the corner, and now they are both right.
- He is the plumber.
> Knock on the wall and shout "It is under the bed" | 68 | m1.2 x1 | hp-4
+ There is a silence, then running feet. While they are under the bed you are in the cistern.
- A voice says "Who is that?" and another says "It is under YOUR bed?" and it all becomes very loud.
> Wish them both goodnight | 100 | x2
+ There is a pause. "Goodnight," says the wall, twice, in two voices. It is the nicest thing anyone has said to you all day.

# bk_alley | A short cut with a man in it | at=back by=dusk,night lv=2- fig=man
The alley is a short cut, and a man with a length of pipe has had the same thought. He would like your money. He says it kindly. He says he is new to this.
> Show him yours | need:weapon 88 | m1.2 h2 x1 | hp-7
+ He looks at his pipe. He looks at yours. He gives you his money, and the pipe, and asks if you know of anything going.
- He is new to it, but he has a run-up.
> Give him some pointers | IQ 64 | m1.4 x1 f:robber=taught | hp-8 m-0.3
+ "Stand in the light," you tell him, "and hold it lower, and you want the money first." He does all three, and you take the pipe off him. He thanks you.
- He is a quick learner.
> Hit him before he finishes the sentence | strength 66 | m1 h4 | hp-12
+ He was only going to say "please". You leave him the tram fare.
- He had finished the sentence. It was a short sentence.

# bk_alley2 | The pipe man has got on | at=back by=dusk,night mem=robber:taught fig=man
It is the man with the pipe. He has a better pipe now. He is standing in the light, holding it low. "Money first," he says, and then he sees who it is. "Oh," he says. "Oh, no. After you."
> Accept a tenth, as his teacher | 100 | m1.8 f:robber=done
+ He has it ready in an envelope marked TEACHER. He has been carrying it for a week, in case.
> Introduce him to a crew | 100 | x3 m0.6 go:heist.php f:robber=done
+ He turns out to have a gift for standing in the light. A crew can always use one of those.

# bk_cellar | A light in the cellar | at=back by=night fig=door
There is a grating in the pavement with a light under it, a warm smell, and the clink of glass. A hand comes up through the bars, palm upwards, and waits.
> Put money in it | cost:0.5 74 | m1.4 go:still.php | hp-3
+ It goes down with the money and comes up with a bottle. You sell the bottle to the first cold man you meet, for three times what it cost.
- It comes up with a different bottle. You try some, to be sure, and are blind in one eye until Wednesday. It is a cheap eye, luckily.
> Shake it | IQ 68 | m1 x2 go:still.php | x1
+ It shakes back. A door opens in what you thought was a wall. They have been waiting for somebody with manners to carry six crates.
- It shakes back, and keeps one of your rings.
> Say "Good evening, officer" to nobody, loudly | IQ 60 | m1.9 h3 | hp-8
+ The light goes out. There is a lot of running. The cellar is empty, except for you and what they could not carry.
- The hand comes up again. This time there is a bottle in it, and it is thrown.

# bk_mural | Your face, badly | at=back heat=3- fig=lamp
Somebody has pasted up your description on a lamp post. The drawing underneath gives you a moustache, a scar, and what may be a second chin. A constable is comparing it with everybody who goes past.
> Stand next to it and smile | guard 63 | x3 h-10 | h9
+ He looks at it. He looks at you. "Ugly devil," he says. You agree with him that they want locking up.
- He looks at the chin. Then he looks at your chin.
> Draw glasses on it | agility 72 | h-8 x1 | h5
+ By evening they are stopping every man in {city} with glasses. The optician's is in chaos.
- The pencil squeaks. It is the only sound in the whole street.
> Correct the spelling and move on | 100 | h-3 x1
+ You are wanted for "larsony" no longer. One has standards.

# bk_kitten | Down the drain | at=back fig=kid
A small girl is lying flat on the pavement with her arm down a drain. "He is called Admiral," she says, without looking up. Something in the drain says that he is.
> Lift the cover | strength 74 | x2 m0.5 f:admiral=saved | hp-5
+ Out comes Admiral, black to the eyebrows and furious. The girl pays you with a coin from the drain. There are a great many coins down there.
- It comes up four inches and down on your hand. Admiral, seeing the light go, says something naval.
> Lower a bit of lunch on a string | need:food 100 | x3 f:admiral=saved
+ He comes up on the end of it like a trout. She says you are the cleverest person she knows. She is six, and has met everybody.
> Tell her cats can swim | 100 | x1
+ "He is a rat," she says, and gives you a look which will come back to you at odd moments for years.

# bk_admiral2 | The Admiral's compliments | at=back,market mem=admiral:saved fig=kid
The small girl is on a wall with Admiral on her shoulder. They both have a shine on them. "He finds things," she says. "He found this. We thought you ought to have first look."
> Look | 100 | m1.7 x1 f:admiral=done
+ It is a ring, with a stone in it, and a bit of drain. She drives a hard bargain and you pay it, and you still do very well.
> Ask where he goes at night | IQ 73 | m2.2 h4 f:admiral=done go:under.php | m0.8 f:admiral=done
+ He goes in under the pawnbroker's and comes out behind the counter. You are bigger than he is, but not by as much as you would think, if you breathe out.
- She says that is between her and the Admiral. She sells you a button.

# bk_debt | Wrong name on the list | at=back by=day,dusk lv=2- fig=pair
Two collectors are knocking at a door that you happen to be walking past. The man inside has gone out through the roof. They would like to know if you are him, and one of them has already decided.
> Be him, and pay a tenth | cost:0.4 80 | m1.3 x1 | hp-6
+ They tear up the note. That evening he finds you, in a borrowed hat, and pays you the other nine tenths out of sheer relief.
- It is a tenth of a different debt. The first one is in his mother's name.
> Point at the roof | 72 | m1 h1 | hp-5
+ Off they go. They have left the ledger on the step, with a pencil in it. You do some small corrections and some smaller collections.
- He is not on the roof. He is behind you, and he heard.
> Explain that you are the third collector | IQ 57 | m2 h3 | hp-11
+ "Head office sent me," you say, and make them turn out their pockets for the audit.
- They are head office.

# bk_pym | A very polite man | at=back lv=8- meet=pym fig=man
A thin man in grey gloves is waiting for you, exactly where you had been going to turn. He raises his hat. "Mr Pym," he says. "I collect. No, please, not from you. I should so much dislike it to be from you."
> Ask who he collects for | 100 | x2 c:pym
+ "Oh, I never say," says Mr Pym. "It would only worry them. May I telephone? One meets so few people who arrive when I expect them to."
> Ask what he wants | IQ 58 | m1.2 c:pym | c:pym x1
+ He wants to know what a door sounds like. You tell him which door. He pays you for it in new notes, each one ironed. "I shall telephone," he says.
- "Conversation," says Mr Pym, sadly, "but I see you are busy. I shall telephone." You had not given him the number.

# bk_kestrel | Somebody on the roofs | at=back,downtown by=dusk,night lv=5- meet=kestrel fig=lamp
A slate lands by your foot. Four floors up, a figure is sitting on a gutter with its legs swinging, eating an orange. "You walk like someone who has never looked up," it says. "It is a different town from here."
> Climb up and see | agility 60 | m1.2 x2 c:kestrel | hp-8 c:kestrel
+ It is a different town from there. "Kestrel," says the figure, giving you half the orange. "Used to be The Amazing. I will ring. I shall want somebody who comes up."
- You get as far as the second floor. Somebody catches you by the collar, laughing. "Kestrel," it says. "You came up, though. Most people shout. I will ring you."
> Shout up that you have looked now | 100 | x1 c:kestrel
+ An orange pip hits you square on the hat, from forty feet. "Kestrel," says the voice. "You will do for the ground floor. I will ring."
TXT;
