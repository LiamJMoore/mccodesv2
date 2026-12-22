<?php
// Street encounters: Downtown. How these are written is explained at the top of engine/mods/Streets.php.
return <<<'TXT'
# dt_revolve | The revolving door | at=downtown by=day fig=door
A banker has got his briefcase caught in a revolving door. He is on the inside, the case is halfway, and he is too well dressed to shout.
> Free the case and hand it over | labour 78 | m1 x1 |
+ He thanks you, tips you, and checks the lock, in that order. The order is what you remember.
- The door gives first. It was an expensive door and you were nowhere near it.
> Free the case and keep turning | agility 55 | m2.4 h8 | h6
+ In, round, out. He is still inside when you are across the street.
- You go round four times together, close enough to dance. Then the doorman stops the music.
> Charge the queue for the side entrance | IQ 67 | m1.2 x1 | m0.3
+ There is no side entrance. There is a window, and by the time they are through it they have already paid.
- There is a side entrance. It is clearly marked.

# dt_ledge | The clerk on the fourth floor | at=downtown by=day,dusk fig=window
A clerk is out on a fourth-floor ledge, going after a sheet of paper stuck to a gargoyle. He is not in distress. He is just very conscientious.
> Go up and hold his ankles | strength 70 | m1.3 x1 | hp-6 m0.4
+ He gets his sheet. It is a carbon copy. He has the original in his pocket, and tells you so on the way in.
- You hold one ankle, and the shoe. He is fine. The gargoyle is not.
> Wait underneath for the paper | agility 66 | m1.7 h3 | x1
+ It drifts into your hand like a dove. It is a list of who is being let go on Friday, and at least one of them would like to know early.
- It drifts past you, over the tram lines and into the only puddle downtown.
> Shout that it is nearly five | 100 | m0.4 x1
+ He comes in through the window in about a second. Somebody on the third floor throws you a coin.

# dt_dictate | A letter, dictated | at=downtown by=day fig=man
A lawyer with ink on his cuffs takes you for a messenger and hands you an envelope. "Straight to the court," he says. "And do not read it," he adds, so now you have to.
> Deliver it | 100 | m0.7 x1 h-2
+ The court clerk tips you and stamps your hand by mistake. For a day you are officially evidence.
> Read it, then deliver it to the other side | IQ 62 | m2 h5 f:law=sold | h5
+ The other side pays in new notes and offers you a chair. You have changed the course of justice by about four streets.
- The other side is his wife. It is a very small profession.
> Steam it open and learn something | IQ 74 | x3 go:stocks.php | x1
+ A company is about to have a bad week. It is the sort of thing a person with a broker would like to know.
- You learn that steam and ink do not agree.

# dt_law2 | The lawyer remembers | at=downtown mem=law:sold fig=man
The lawyer with ink on his cuffs falls into step beside you. "You cost me the Pemberton case," he says. "I had been trying to lose it for two years. How much did they pay you?"
> Tell him the truth | 100 | m1.5 f:law=done
+ He pays you the same again, and writes it off as filing.
> Tell him double | IQ 58 | m2.6 f:law=done | m0.4 f:law=done
+ He whistles, and pays it. You both know. That is what makes it a professional relationship.
- He laughs, says he had lunch with them, and gives you his bus fare as a compliment.

# dt_umbrella | Forty black umbrellas | at=downtown by=day,dusk fig=crowd
It is raining, and forty men with identical black umbrellas are waiting for the same tram. One of them has a gold handle and no idea.
> Swap yours for his | agility 68 | m1.6 h4 | h3
+ He gets on the tram with a better memory of the weather than of his umbrella.
- You swap with the wrong man, who swaps with another, and for a while nobody owns anything.
> Tell him, and suggest a safer pocket | IQ 70 | m1.1 x1 | m0.3
+ He shows you which pocket. You had only meant it kindly, but there it was.
- He says it is brass. He says it loudly, to forty people.
> Hold a place in the queue and sell it | 100 | m0.6
+ A man late for his own promotion pays well for eleven feet of pavement.

# dt_statue | The founder's statue | at=downtown fig=man
A man in a good hat is selling the statue of the founder of {city}. He has papers. He has a brochure. He has noticed you reading the brochure.
> Buy it | cost:1 40 | m3 x2 f:statue=own | x1 f:statue=own
+ You sell it on to a couple from out of town before the ink is dry. They have a garden.
- He is gone before you have counted your receipts. Still, you now have papers for a statue.
> Offer to be his satisfied customer | IQ 71 | m1.4 h3 | h4
+ You weep a little as you say what the statue has done for your family. He pays you a fifth, and asks if you have an agent.
- You are too satisfied. It frightens people.
> Tell him you already own it | IQ 60 | m1.6 x1 | m0.1
+ He looks at you for a long moment. Then he apologises, and buys it from you.
- "So does everyone," he says. "Move along, you are blocking the brochure."

# dt_statue2 | A buyer for the statue | at=downtown mem=statue:own fig=pair
Two gentlemen from the council are measuring the founder. They would like to move him nine feet to the left, and they understand that you hold the papers.
> Grant permission, for a fee | IQ 74 | m2.2 x1 f:statue=done | f:statue=done h4
+ They pay out of a budget called Miscellaneous. It is the best budget there is.
- They would like to see the papers. They would then like to see a policeman.
> Object, on principle | 100 | m1 x2 f:statue=done
+ You object so well that they pay you to stop. The founder stays where he is, which nobody had really minded.

# dt_lift | Between floors | at=downtown by=day,dusk fig=door
The lift in the Meridian Building has stopped between six and seven with you and a very important man in it. He is sweating through a very important suit.
> Talk to him about anything | IQ 73 | m1.4 x1 | m0.4
+ By the time the thing moves he has told you about his mother, his ulcer and a sum of money. He gives you some of it.
- You choose the subject of cables. It is not a soothing subject.
> Climb out of the hatch | strength 65 | m1.1 x2 | hp-8
+ Up the shaft, in at seven, down the stairs, and press the button. They applaud in the lobby. You charge the building.
- The hatch opens. The lift moves. You learn both facts at about the same time.
> Go through his coat while he prays | agility 57 | m2.2 h6 | h5 hp-3
+ He has a good wallet and a sincere faith. You leave him the faith.
- "Amen," he says, and opens his eyes.

# dt_typists | The typists' strike | at=downtown by=day fig=crowd
Sixty typists have walked out of the insurance building and are sitting on its steps, knitting. Their manager is at the window trying to work a typewriter with one finger.
> Bring them tea | cost:0.3 100 | m0.9 x2
+ You are the hero of the third floor. Someone passes you a note of what the manager's petty cash box is called, and it is called "Biscuits".
> Offer to type for him | labour 58 | m1.7 h2 | hp-7
+ You type one letter, "Dear Sir, I give in", and he signs it before he reads it. Both sides tip you.
- The word is "scab", and it is printed quite well on the back of your coat.
> Take bets on how long he lasts | IQ 68 | m1.5 | m-0.4
+ Eleven minutes. You had said twelve, and nobody had said less.
- He finds the shift key, and with it a new will to live. You pay out.

# dt_clock | The clock that lies | at=downtown lv=4- by=dawn,night fig=nobody
The clock on the exchange is four minutes slow, and only the man who winds it knows. He is up his ladder now, with his key, thinking about four minutes.
> Hold the ladder and hear him out | 100 | x2 go:stocks.php
+ He has been slow on purpose for nine years, for a friend. The friend has a yacht. He has a ladder.
> Suggest five minutes | IQ 64 | m2 h4 | h3
+ He considers it as an artist. The friend's friend sends you something in the morning.
- "Five would be dishonest," he says, and goes home to his bed.
> Take the ladder | strength 61 | m1.3 h5 | hp-6
+ Ladders sell. He is quite safe up there. He has the time.
- He is stronger than he looks. It is all that winding.

# dt_guard | The guard who sleeps | at=downtown by=night lv=5- fig=man
The night guard at a dealer in rare stamps is asleep in a chair outside it, with the keys on his belt and a novel on his face. Chapter nine, by the look of it.
> Lift the keys | agility 52 | m2.8 h10 | j4 h6
+ You are in and out during one long paragraph. You put the keys back. You even move his bookmark on.
- The keys are on a chain, and the chain is on the guard, and the guard is on the third dan.
> Put a blanket on him and note the hours | 100 | x2 go:heist.php
+ Twelve to four, every night, and he has eleven chapters left. It would take a crew. It would be a waste not to.
> Wake him before his captain comes round the corner | 100 | m0.9 h-6
+ He is so grateful that he forgets to ask what you were doing there. He gives you his flask money.

# dt_reporter | The woman with two notebooks | at=downtown lv=6- meet=nib fig=woman
A woman in a man's raincoat has been walking behind you for two streets, writing. When you stop, she stops, and holds out a card with nothing on it but a telephone number.
> Ask what she is writing | 100 | x1 c:nib
+ "You, mostly," she says. "Nell Osgood, night desk. People call me Nib. You look like someone things happen to. Pick up when I ring."
> Ask to see the other notebook | IQ 60 | m0.9 x2 c:nib | c:nib
+ She laughs, and lets you read one line. The line is worth money to a man you know. Nib watches you work that out and writes it down.
- "That one is for things I can prove," she says. "You are in this one. Pick up when I ring."
TXT;
