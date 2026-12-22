<?php
// Street encounters: the Docks. How these are written is explained at the top of engine/mods/Streets.php.
return <<<'TXT'
# dk_crane | Lunch, from above | at=docks by=dawn,day fig=man
A crane driver has lost his lunch tin off the jib. It hangs on a hook forty feet up, swinging, with his wife's name on it. He is looking at you the way men look at ladders.
> Climb up and get it | agility 66 | m1.1 x1 | hp-9
+ You come down with the tin and most of your dignity. He gives you half his wages and none of the sandwich.
- You get as far as the second girder, and then you get as far as the ground. The gulls get the sandwich.
> Shake the hook loose from the winch | labour 74 | m0.8 |
+ One lever, one jolt, one tin. He says nobody has touched that lever since the accident. He pays before he says it.
- Wrong lever. A ton of flour goes for a swim, and you both agree you were never here.
> Tell him to try the canteen | 100 | m0.3
+ He sighs and gives you the coin he had been saving for the tram. You did not ask. It is that sort of face.

# dk_tide | Something on the tide | at=docks city=coast fig=boat
The tide has brought in a rowing boat with nobody in it. There is a lamp still lit in the bow and a tarpaulin over something square.
> Wade out and lift the tarpaulin | 64 | m2 h5 | hp-6 h4
+ Tinned peaches, forty of them, and no label on any that a customs man would like. You find a buyer before your shoes are dry.
- Under the tarpaulin is a second man, who was asleep, and who has an oar.
> Tow it in and wait for the owner | IQ 72 | m1 x1 |
+ He comes at a run, counts his crates, and pays you not to have counted them as well.
- Three people claim it, two of them loudly. You leave them to it and go home damp.
> Blow out the lamp and push it back | 100 | h-4 x1
+ Whatever it was, it is now the next harbour's problem. You feel oddly tidy about it.

# dk_scale | The honest scale | at=docks by=day fig=man
A coal merchant is weighing sacks on a scale that likes him. His customer, a laundress, is counting out coins and frowning at both of them.
> Lean on the other end of the scale | IQ 70 | m0.9 x1 | h2
+ Four sacks turn out to be three and a half. The laundress splits the difference with you, to the ounce.
- He has a second scale, which says the same as the first. He has thought about this more than you have.
> Ask him what silence weighs | strength 63 | m1.4 h5 | hp-8
+ About as much as a day's takings, it turns out. He does not need the scale for that.
- It weighs about as much as his brother, who was behind the coal.
> Carry her sacks home | 100 | m0.6 x1
+ Four flights. She gives you a coin and a shirt that belonged to a taller man.

# dk_night | Night unloading | at=docks by=night fig=crate
Six men are unloading a ship with no name on the stern. The foreman holds up a hand of fingers, which is either the pay or the number of people who have asked questions.
> Join the line and lift | strength 76 | m1.3 h3 | m0.4 hp-6
+ Two hours, no names, and a fold of notes that smells of fish. You have had worse careers.
- Your back gives out at the ninth crate. They pay you for eight and help you to a bollard.
> Lift one for yourself | agility 52 | m2.6 h8 | hp-12 h4
+ Nobody counts crates in the dark. That is the whole idea of the dark.
- Somebody was counting. He counts your ribs next, and gets to three.
> Ask the foreman when the next one is in | 100 | x1 go:island.php go:trade.php
+ "Thursday," he says. "Or the airfield, if the harbour master is sober." You write down neither.

# dk_diver | The diver's bet | at=docks by=day,dusk fig=man
A diver in a brass helmet is taking bets that he can stay down for ten minutes. His partner works the air pump, and winks at people with money.
> Bet that he can | cost:0.8 58 | m2 |
+ He comes up at eleven with a crab and a grievance. Your side of the crowd is very small and very well paid.
- He comes up at nine, waving cheerfully. The partner is already folding the notes.
> Offer to work the pump | labour 70 | m1.2 x1 | hp-5
+ Honest work with a rhythm to it. He buys the drinks and does not tell you where he keeps the takings, which is a wellington.
- You find his rhythm and lose it again. He surfaces the colour of a plum and expresses himself.
> Watch his partner's hands instead | IQ 65 | m1.5 h3 f:pump=saw | x1
+ There is a second tube. He sees you see it, and buys you, quite cheaply for what you know.
- You watch closely for ten minutes. It turns out they are just good at it.

# dk_pump2 | The partner without a diver | at=docks mem=pump:saw fig=man
The man who worked the air pump is sitting on it. His diver has gone off with the takings, the helmet and, he adds after a while, his sister.
> Tell him where a brass helmet would be pawned | IQ 78 | m1.4 x2 f:pump=done |
+ You find it in the second window you try. He buys it back and buys you supper, and does not mention the sister again.
- Not there, not there, and not there. He thanks you for the walk.
> Be the diver | guard 60 | m1.8 f:pump=done | hp-10 m0.5 f:pump=done
+ Ten minutes is a long time with your eyes shut. You come up to applause and a hat full of money.
- You come up at four minutes, to laughter. Laughter still pays something.
> Leave him the price of a drink | cost:0.2 100 | x2 f:pump=done
+ He says you were the only one who ever looked at his hands.

# dk_customs | A stamp in the wrong place | at=docks lv=3- by=day fig=cop
A customs officer has stamped his own sleeve and is trying to hide it from his superior. Behind him are nineteen trunks and one inspection book, open at a blank page.
> Fill in the book for him | IQ 68 | m1.6 h3 | h5
+ You have a lovely hand. Nineteen trunks of "hats" go through, and the hats send their regards.
- You misspell "manifest". Everyone important arrives at once to look at it.
> Offer him your jacket | need:armour 100 | m0.9 x2 h-5
+ He buttons it to the neck and stands straighter. For the rest of his shift nobody who looks like you will be stopped.
> Point it out to his superior | 80 | m0.6 h-6 | x1
+ The superior is delighted. You have made one friend and one enemy, both in uniform.
- The superior turns round. He has a stamp on his sleeve as well.

# dk_cat | Ship's cat | at=docks fig=cat
A ship's cat is sitting on the gangplank of the Marigold, and the crew will not sail without her. She will not move. The captain is offering money, quietly, because of how it sounds.
> Use your lunch | need:food 100 | m1.5 x1
+ She walks aboard behind your sandwich like a duchess going in to dinner. The Marigold makes the tide.
> Pick her up | agility 48 | m1.3 | hp-7
+ You are fast, she is surprised, and it is over before either of you can think about it.
- You will tell people it was a knife fight.
> Tell the captain she knows something | IQ 71 | m1 x2 f:cat=knew | m0.2
+ He looks at the cat, looks at the sky, and pays you for the advice. He does not sail either.
- He has been at sea for forty years and has heard better ones from the cat.

# dk_cat2 | What the cat knew | at=docks mem=cat:knew fig=boat
The captain of the Marigold crosses the quay to shake your hand. The ship that took his berth and his tide is now a line in the paper. The cat looks smug, but she always did.
> Accept the envelope | 100 | m1.9 f:cat=done
+ It is a good thick envelope. "For the consultation," he says.
> Ask the cat about the next one | 55 | m2.8 f:cat=done | m1 f:cat=done
+ She puts one paw on the third crate from the left. It has a false bottom, and the false bottom has a real one.
- She puts one paw on your shoe and goes to sleep. The captain says that means wait.

# dk_whistle | The five o'clock whistle | at=docks by=dusk fig=crowd
Three hundred men come out of the gate at once with a week's pay on them. Half of them are looking for a drink and the other half are looking for the first half's wives.
> Work the crowd | agility 60 | m1.9 h7 | hp-8 h4
+ Three hundred men, eleven wallets. You have gone before anyone pats a pocket.
- The hand you are holding turns out to belong to a rigger.
> Sell them somebody else's umbrella | IQ 72 | m1 x1 |
+ It starts to rain on the word "umbrella". You could not have paid for that.
- It stops raining on the word "umbrella".
> Walk with them as far as the bridge | 100 | m0.4 x1 h-3
+ In the middle of three hundred caps you are nobody at all. It is quite restful. You find a coin on the bridge.

# dk_eel | Eels, live | at=docks by=dawn,day fig=cart
A barrel of eels has gone over on the cobbles, and the eel man is trying to be in thirty places at once. A tram is coming. The eels are not concerned.
> Scoop them up in your coat | agility 71 | m1 | m0.2 hp-3
+ Twenty-eight of thirty. He pays you in cash, and in eel, and you manage to refuse one of those.
- You now know which end bites. It is both ends, in a sense.
> Stop the tram | guard 66 | m1.3 x1 | hp-10
+ You stand in the road with a hand up, and forty tons of tram decides it has all day.
- The tram stops. Not where you were standing, but near it.
> Sell one to the tram driver | IQ 60 | m1.4 | x1
+ He is late, he is hungry, and now he has an eel. You split it with the eel man, who had not thought of the trams.
- The driver has a wife with views on eels.

# dk_uniform | The wrong uniform | at=docks heat=2- fig=door
A warehouse door is open and a row of harbour police coats hangs on the pegs inside. There is a patrol coming along the quay, and it has your description, or one like it.
> Put one on and salute | IQ 66 | h-12 x2 | h8 hp-4
+ They salute back. The sergeant tells you to keep an eye out for yourself, and you promise him you will.
- You have put on an inspector's. They want to know why the inspector is here, and then who he is.
> Take the lot and sell them | strength 58 | m2.2 h9 | h6
+ Nine coats, nine theatrical gentlemen, no questions. There is a play about you somewhere.
- Nine coats weigh more than you would think. You leave a trail of them all the way to the gate.
> Go in, shut the door and wait | 82 | h-7 | h5
+ The boots go past. You count to a hundred, in case one of them is counting as well.
- The door has a bell on it. Of course it does.

# dk_fog | Two voices in the fog | at=docks by=dawn,night fig=pair
You cannot see your own hands. Two men, quite close, are agreeing a price for something neither of them wants to name. One of them has a cough you would know again.
> Cough back, and wait | IQ 56 | m2.1 h4 | hp-9
+ A package is put into your arms by somebody who thinks you are somebody. You are, but not him.
- There is a password. It is not a cough. The cough was just a cough.
> Shout "Harbour police" | guard 64 | m1.6 h5 | h7
+ Two splashes and a dropped bag. The fog keeps all three secrets.
- "Which division?" says the cough.
> Stand still until they finish | 100 | x2 go:heist.php
+ They were discussing a night watchman and what he drinks. That is worth more than the package, to the right crew.
TXT;
