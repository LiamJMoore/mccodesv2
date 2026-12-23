<?php
// The streets of city 9: a pit, a mill, and a street between them. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | The Staithes | Coal down the chute, into the boats, and into everything else.
= downtown | The Pay Office | One window, open on a Friday, and there is a dent in the sill from elbows.
= market | Snap Street | Bread, dripping, candles. The snow comes down grey and they sell it as pepper.
= strip | The Three Shifts | It is a public house. There is one door for each shift, and it is always somebody's evening.
= yard | The Pit Top | Two wheels turning over your head, and four hundred men on the end of the rope.
= back | The Long Row | Ninety doors on each side. You can hear a cough at number one from number ninety.

@ canary | Dilys Pugh | cage | Looks after the canaries. Has never lost one
@ band | Silver Jenkin | man | Euphonium, and second in the colliery band to nobody
@ shaft | Eleven-Foot Mott | miner | Sinks shafts. Has been down his own since Monday
@ wages | Mr Crabbe | man | Pays out on a Friday, less what he has thought of
@ ferret | Nan Tully | woman | Ferrets, by the hour

# c9_ferret | A ferret down the pay office | at=back,downtown face=ferret nomem=c9ferret fig=woman
Nan Tully has her arm down a grating as far as the shoulder. "He went after a rat," she says. "It is not that he is lost. He is having a look round." There is a rustle a long way in, and something comes up into her hand, and is dropped on the pavement. It is a pay packet. The next thing that comes up is another one.
> Say nothing, and hold the bag | 80 | m1.1 h3 f:c9ferret=bag | m0.6 h4 f:c9ferret=bag
+ Eleven in all. She gives six back to the names on them, and they are for the six who were docked. "Tully," she says, dividing up the rest. "Nan. He bites if you are greedy."
- The twelfth one is still in Mr Crabbe's hand. You can hear him on the end of it, a long way down, shouting.
> Go in after him | agility 62 | m1.2 x1 h2 f:c9ferret=bag | hp-7 f:c9ferret=bag
+ You come out in a cupboard behind the safe. The ferret looks at you as a foreman would, and shows you the way back. You had not known that you could go through a gap like that, and neither had your coat.
- You get stuck. The ferret goes past you, in one direction, and then again in the other.
> Whistle him up with a bit of your dinner | need:food 100 | m0.9 x2 f:c9ferret=bag
+ He comes up your sleeve and round the back of your neck, and has the lot. Nan has never seen him go to anybody. She has to pay up on it, to herself, out of one pocket into the other, and then she thinks again, and pays you.

# c9_ferret2 | Six on a lead | at=any mem=c9ferret:bag face=ferret fig=woman
"Hold these," says Nan Tully, and you are holding six ferrets. "The mill has got rats that have beaten two dogs. They pay by the tail. My knees are no good on that floor." She looks at yours. The six of them are all looking at your trouser legs.
> Tie string round your ankles, and go in | guard 64 | m1.4 x2 f:c9ferret=friend | hp-9 m0.8 f:c9ferret=friend
+ It is like holding on to a river. In an hour there is not a rat left in the building, nor a sandwich. A hundred and nine tails. She pays you for the half, and one over, because she cannot do it with an odd number.
- You had tied the string at one end. There are two ends to a trouser.
> Sell the mill the ferrets | IQ 62 | m1.5 x1 f:c9ferret=friend | m0.5 x1 f:c9ferret=friend
+ They buy all six. They are back at Nan's by suppertime, every one of them, walking in a line. "They always are," says Nan. She has sold them to the mill four times.
- The manager puts his hand in to pick one. You ought to have told him not to be greedy.
> Hold the ferrets while she goes in, knees and all | 100 | m0.8 x2 h-3 f:c9ferret=friend
+ They all go to sleep, in your sleeves. You stand quite still in the grey snow for an hour and a quarter, and you do not think that you have ever been so trusted.

# c9_ferret3 | One of them has had kittens | at=any mem=c9ferret:friend face=ferret fig=woman
Nan Tully opens her coat to show you. There are nine, about as long as a thumb. "They are called kits," she says. "This one has bitten the policeman already. That one is yours, when it is bigger. You need not look like that. It will only be yours in the sense that it knows where you live."
> Take the mother out for an airing | IQ 68 | m1.1 h2 | x1
+ She goes into the back of the Three Shifts and comes out with a watch. Then she goes back in and brings out the chain.
- She goes into the back of the Three Shifts, and is bought a drink, and stays.
> Do her round for her | labour 70 | m1 x1 | hp-5 m0.4
+ Eleven cellars, ninety stairs, forty rats. By the end the other ferrets are walking to heel.
- In the ninth cellar they stop, all together, and will not go on. You go on. They had been quite right.
> Let it bite you, and be done with it | 100 | hp-1 x3 m0.5
+ It hangs on your finger with its eyes shut. "There," says Nan. "Now you are out of the way of it." She gives you something for the finger, and it is a good deal more than a bandage costs.

# c9_canary | The bird has stopped singing | at=yard,back face=canary fig=cage
Everybody at the pit top has stopped talking. Dilys Pugh is holding up a cage, and the canary in it is lying on its back with its feet in the air. Four hundred men are looking at it, and none of them is going to get into the lift. "He does this," says Dilys, not moving her lips. "He does it on a Monday."
> Tell them that it is asleep | IQ 62 | m1.2 x1 f:c9canary=up | m0.3 hp-3
+ "On his back?" says somebody. "He is on nights," you say. There is a long wait, and then someone laughs, and the bird opens one eye. The manager was going to lose a shift. He gives you some of it.
- "Then you go down first," says somebody. You go down first. It is fine down there. It is only four hundred yards of dark.
> Go down and see if the air is good | guard 68 | m1 x2 f:c9canary=up | hp-8 x2
+ You stay at the bottom for ten minutes with a candle, and you come up singing. You had to think of something, and it was that or the hymn. They have a whip-round, in a helmet.
- It is not good. You come up lying down, and they were all quite right, and so was the bird.
> Whistle to him | 76 | m0.9 x2 f:c9canary=up | x1
+ Two notes. He is on his feet and answering before you get to the third. "Well," says Dilys Pugh, "he has never done that for me." There is a pause. "I am not at all sure that I like it."
- It is the crow on the winding house that answers.

# c9_canary2 | A day out for Tenor Pugh | at=any mem=c9canary:up face=canary fig=cage
Dilys Pugh has a clean hat on, and the cage has a clean cloth. "It is the singing at the Institute," she says. "First prize is a clock. The bird from the mill has won it for three years, and they do say that it is two birds. I have to go in by the front. You do not."
> Look under the mill bird's cloth | agility 64 | m1.4 x1 f:c9canary=done | hp-4 h3 f:c9canary=done
+ It is a bird and a boy with a whistle. You take away the whistle. The boy is very good about it. Dilys wins the clock, and cannot stand the tick, so that she sells it, and half of it is yours.
- It is one bird. It is one very large bird. It is not a canary at all.
> Back him with everybody who will take it | cost:0.6 62 | m1.8 f:c9canary=done | m0.4 x1 f:c9canary=done
+ He sings for four minutes without breathing. There are men in there who have not cried since they went down the pit. They are crying now, and they have to pay you as well.
- He looks at the judges, looks at the crowd, and lies down on his back.
> Carry the cage | 100 | m0.7 x2 f:c9canary=done
+ He comes in second. "It is better," Dilys says, on the way home. "He would only have been worse on Mondays." He sings to himself, under the cloth, right along the Long Row, and the doors open one by one.

# c9_band | Second to nobody | at=strip,yard,market face=band fig=man
The colliery band has lost its big drum down the shaft and its cornet to a girl in the mill. "We play in an hour," says Silver Jenkin, from inside a euphonium. "It is for the owner's birthday. I will be honest with you. There are nine of us left, and four are the cymbals."
> Be the drum | strength 70 | m1 x1 | m0.5 hp-3
+ It is a coal scuttle, and you have a boot. You have never felt so much in charge of anything. The owner taps his foot, and he pays by the tap.
- You are a beat behind the whole way. It turns out to be the only thing that anybody liked.
> Play it under the owner's window until he pays you to stop | IQ 66 | m1.2 h2 | hp-4 m0.4
+ Four cymbals. He holds out until the second verse.
- He opens the window. He has a horn of his own. He is awfully good.
> Fish for the drum | labour 62 | m1.2 x1 | hp-5
+ You let down a hook on the end of nine washing lines. It comes up with the drum, and there is something in the drum. It had been somebody's idea of a safe place.
- You get a bite. You all look at one another, and then you cut the line.

# c9_shaft | Down since Monday | at=yard,docks,back face=shaft fig=tub
There is a hole in the road with a rope going into it. "Mott," says the hole. "Eleven-Foot. It is what I charge for. I am at thirty now." There is the sound of a shovel. "I was to stop when I hit water. I have hit a door."
> Go down and open it | strength 62 | m1.5 x1 h2 | hp-9
+ It is the old workings. There is a table laid for four, and the tea is still in the cups, gone hard, and a tin of wages. "I would not sit down," says Mott, but he takes a cup.
- It opens inwards. Then the water comes, since you had asked about water.
> Wind him up, and board it over | labour 72 | m0.9 x2 | hp-4 m0.4
+ He comes up the colour of the road. He looks at the sky and says that it has gone up. He pays you by the foot, for thirty.
- You wind, and you wind. It is a good while before you find out that he has got off.
> Ask him to knock | 100 | m0.6 x2
+ He knocks. You both listen. "They have stopped," says the hole, after a bit. "I think that they are waiting to see what we do."

# c9_wages | Less stoppages | at=downtown,market,strip face=wages fig=door
It is not Friday, but Mr Crabbe has the window up, to clean it. "Lamp oil," he is saying, and he takes away a coin. "Soap. Use of the road." The man in front of him has worked for a week, and he owes them fourpence. Mr Crabbe smiles at you. "And you are?"
> The auditor | IQ 60 | m1.5 h3 | h5
+ You ask to see the soap. He shows you a piece of soap. It is the same piece of soap for nine hundred men. You take away the book, and a good deal else, for examination.
- "I am the auditor," says Mr Crabbe, "on Wednesdays."
> Lean on the sill | strength 62 | m1.2 h4 | hp-8 h3
+ There is a dent in it just the shape of your elbows. You do not say anything. He finds that there has been an error, and it goes back to the spring.
- Behind him there are two men who are kept in the warm for just this.
> Pay the man's fourpence | cost:0.1 100 | x3 m0.7
+ He does not say thank you. But that night there is a knock, and it is the whole of the Long Row, one after the other, with something under a cloth.
TXT;
