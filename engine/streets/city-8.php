<?php
// The streets of city 8: bells, bicycles and nine hundred years of arguments. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | The Boathouses | Eight men in each boat, and a ninth to be rude to them.
= downtown | The Old Schools | Nineteen gates. You may use the one that your great-grandfather used.
= market | Bookstall Alley | Set books, second hand, with the answers pencilled in. The answers are second hand too.
= strip | The Mitre | Beer, theology, and a table with a sword mark in it.
= yard | Duello Court | A disputed mark is settled here at eight in the morning. Bring your essay.
= back | Ladder Lane | Every window has a rope under it, for students who are in bed by ten.

@ don | Dr Quintus Fell | gown | Has not finished his lecture. It is the one that he began in the autumn
@ climber | Hattie Marsh | gown | Goes over the roofs, for the exercise
@ essay | Mr Lamb | man | Writes other people's essays, to any mark
@ cyc | The Bursar | bicycle | Counts the bicycles. There is always one too many
@ rower | Tiny Beaumont | woman | Cox. Four foot ten, and can be heard in the next county

# c8_climber | Something on the spire | at=back,downtown face=climber nomem=c8climber fig=gown
A girl in a gown drops off a gutter and lands beside you like a cat. "You did not see me," she says. "Nobody saw me. There is a chamber pot on the top of the chapel spire, and nobody knows how it got there. I have left my shoe up there with it. It has got my name in it. Marsh."
> Go up for the shoe | agility 60 | m1.5 x2 f:c8climber=shoe | hp-12 f:c8climber=shoe
+ It is three hundred feet, and there is a wind. You bring down the shoe, and leave the pot. All of the colleges have already accused each other. She pays you out of the winnings.
- You get as far as a bishop. He is only stone, but he comes away from the wall as though he had been waiting for somebody to ask.
> Tell them it belongs to another college | IQ 66 | m1.2 x1 f:c8climber=shoe | h3
+ You put it about that it is a visiting shoe. By lunch there are three duels, a sermon and a sweepstake, and you hold the sweepstake.
- You tell it to a man on a bench who turns out to be the Dean.
> Lend her one of yours | 100 | m0.5 x2 f:c8climber=shoe
+ She goes hopping off in the dusk in one of hers and one of yours. In the morning yours is on your step, re-soled, with a note in it. "You did not see me," says the note.

# c8_climber2 | Over the roofs to the library | at=any mem=c8climber:shoe face=climber fig=gown
"I need somebody with long arms," says Hattie Marsh, out of a tree. "There is a book in the Old Schools that has been chained up since the fire. They say that it is because it is valuable. I have read the catalogue. It is because it is overdue. Imagine the fine."
> Cut the chain | labour 62 | m1.6 h4 f:c8climber=friend | hp-6 h4 f:c8climber=friend
+ It weighs as much as a calf. Two hundred and six years, at a farthing a day. You take it back over the roof, to the college that it was borrowed from, and they pay you a finder's fee out of pure spite.
- It is not the book that the chain is on. It is what is under the book. You both go very quietly back out through the window, one of you bleeding.
> Look for who borrowed it | IQ 62 | m1.5 x2 f:c8climber=friend | x3 f:c8climber=friend
+ His name is on the slip, and the same name is over the bank. They would very much like it not to be read out.
- It was a Marsh. She sits down on the roof. "Oh," says Hattie. "It is us."
> Read it where it is | 100 | x3 m0.6 h-3 f:c8climber=friend
+ You hold the candle and she turns the pages. It is about bees. It is really very good about bees.

# c8_climber3 | Hattie, on the way home | at=any by=dusk,night,dawn mem=c8climber:friend face=climber fig=gown
A tile comes down and breaks at your feet, and then a voice says "Sorry." Hattie Marsh is upside down from a gargoyle. "It is a good night for it," she says. "You can go from the river to the Mitre without touching the ground now. There is one jump. It is only wide if you look at it."
> Do the jump | agility 58 | m1.5 x1 h2 | hp-11
+ You do not look at it. On the far side is an open skylight, and under that is a professor who believes that nobody could ever get in that way.
- You look at it.
> Take the long way, by the gutters | agility 74 | m0.9 x1 | hp-4
+ You would not believe what people leave in a gutter. It has rolled there, they suppose, and gone. It has only rolled there.
- The long way is long because of the pigeons.
> Leave the window open for her | 100 | m0.6 x1 h-3
+ She comes through at three with a ham. She does not say where she got it, and in the morning you hear that the Bursar has lost one.

# c8_essay | To any mark | at=market,strip face=essay fig=man
Mr Lamb has a card table, a bottle of ink and a price list. A third is cheap, a second is dearer. "A first I will not do, not any more," he says. "They ask them questions." There is a very large young man waiting, with a very large fist round some money. "This gentleman's was on courage. I am afraid that I gave him his opponent's."
> Talk the young man round | IQ 64 | m1.2 x1 f:c8essay=lamb | hp-9
+ You tell him that arguing against yourself is called balance. He says it over a few times. He gives you something, and he goes off to be balanced at somebody.
- He says that he has a much shorter argument, and he shows you where it goes.
> Stand between them | guard 64 | m1.3 x1 f:c8essay=lamb | hp-10 m0.5 f:c8essay=lamb
+ He hits you, and nothing happens. It is the first time that this has ever come up. He sits down on the kerb to think, and he would like you to know that he has never thought before, and that it is quite nice.
- He hits you, and it is Mr Lamb who catches you. "Dear, dear," he says. "I would call that a second."
> Write the next one for him | 100 | m0.6 x2 f:c8essay=lamb
+ "Bees," says Mr Lamb, "two sides, and spell it badly." You are pleased with it. It comes back with "See me" on it, and somebody goes to see him.

# c8_essay2 | Marked | at=any mem=c8essay:lamb face=essay fig=pair
Mr Lamb is being held by the elbow by a thin man in a gown. "This," he says, in a small voice, "is the examiner. He has marked my work for nineteen years, under four hundred names. He says that he would know it anywhere. He has come to tell me what he thinks of it."
> Say that it was all yours | 74 | m1.3 x2 f:c8essay=done | h4 x1 f:c8essay=done
+ The examiner looks at you, and he looks at Mr Lamb, who is blushing. "Then I must congratulate you," he says, "on the one about the bees." There is a prize for it. Nobody had ever come to get it.
- He asks you to spell "courage".
> Ask the examiner what he does with the fees | IQ 60 | m1.6 h2 f:c8essay=done | m0.5 f:c8essay=done
+ It gets extremely quiet. It turns out that they had both of them been charging, at either end, for years. You are the only person who has ever stood in the middle.
- He gives them to an orphanage. He has got the receipts, and he shows you all of them.
> Leave them to it | 100 | x2 m0.7 f:c8essay=done
+ They go to the Mitre. When you go by at midnight they are still there. "But the semicolons," the examiner is saying. He has got hold of Mr Lamb's hand.

# c8_don | He has not finished | at=downtown,yard face=don by=day,dusk,dawn fig=crowd
There are eleven students sitting in the road, and Dr Quintus Fell walking up and down in front of them. They turned him out of the hall in November, so that somebody could use it, and he has just carried on. "Which brings me," he says, "to my second point." Somebody at the back begins to cry.
> Ask him a question | IQ 64 | m1.3 x2 | x2
+ He stops. No one has asked him one since he was made a doctor. While he thinks, all of the eleven get up on their hands and knees and crawl away round the corner. They have left you some money under a stone.
- He is so pleased. He takes your arm. It is dark when you get home, and you know a very great deal about salt.
> Ring the bell for the end | agility 66 | m1.1 h2 | hp-5 h2
+ It is a quarter of a mile off, and up a tower. The sound comes over the roofs, and eleven people fall on each other's necks. He gathers up his notes. "We shall go on from there tomorrow," he says.
- You ring it. It is the one for fire.
> Sell cushions | 100 | m0.8 x1
+ You go round three times. He buys one himself.

# c8_cyc | One too many | at=downtown,docks,market face=cyc fig=bicycle
"Four hundred and thirteen," says the Bursar. There are four hundred and twelve bicycles in the college. He has been round three times in his gown with a lantern, and one of them is not one of theirs. "I do not mind being robbed," he says. "One can put that in the book. Where does one put this?"
> Take one away | 74 | m1.1 x1 h2 | h4
+ You ride it out through the gate, and he raises his cap to you. "Four hundred and twelve," he says, with his eyes shut. You sell it in Bookstall Alley. It has a very good bell.
- You take the Dean's. He was on it.
> Find the one that does not belong | IQ 62 | m1.4 x2 | x1
+ It has a false bottom to the basket, and what is in there is a list of who gets which exam paper, and when. You give him his number back. You keep the basket.
- They all belong. It is four hundred and thirteen. It always was. You have not the heart to tell him.
> Write it in the book under "Bequests" | 100 | m0.6 x2
+ He reads it over. He blots it. Something that has been tight in his face since the summer lets go, and he takes you in to luncheon.

# c8_rower | In, out | at=docks,strip,yard face=rower fig=boat
The voice gets to you before the boat does. "In!" it says. "Out! You at the back, whatever you are, that is an oar!" It belongs to Tiny Beaumont, who is sitting in the end of the thing with a rope in each hand. They pull in beside you. One of the eight has fainted. "You," she says. "In."
> Row | strength 64 | m1.3 x2 | hp-8 m0.5
+ Half a mile, against the next college. You do not remember any of it but the voice. You win by a head, and it is hers. They have a dinner for you, and somebody has had money on it.
- Half a mile. You remember all of it.
> Bet against her | cost:0.5 40 | m2.2 | x1
+ They hit the bridge. She tells them what she thinks of them for so long that the other boat stops to listen.
- "I heard that," says Tiny Beaumont, from a hundred yards off, going away.
> Bring the one that fainted round | 100 | m0.6 x1 hp3
+ There is brandy in the boathouse for this. There is quite a lot of brandy in the boathouse. He tells you, when he can speak, that his father owns a bank.
TXT;
