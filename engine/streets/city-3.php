<?php
// The streets of city 3: the old town, and four hundred years of quiet robbery. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | The Water Stairs | Two hundred steps down to the boats, worn in the middle by people carrying other people's silver.
= downtown | The Four Houses | Four families, four front doors, and a square between them that nobody crosses in a straight line.
= market | Candle Row | Antiques. Some of them were made before lunch.
= strip | Masquers' Lane | Everybody here is somebody else until morning.
= yard | The Old Tilt | They used to joust here. Now they do it without the horses.
= back | The Crooks | Streets so narrow that you can rob the house opposite without getting up.

@ crest | Aldous Verrin | topper | Last of a very old family, and its burglar
@ faker | Bettina Loke | woman | Puts the worm holes in, one at a time
@ guide | Old Sixpence | man | Will show you where it happened, for a coin
@ ghost | The Grey Lady | ghost | Has walked the wall since the siege, except Mondays
@ snuff | Dr Pell | topper | Buys other men's snuff boxes, full

# c3_crest | A gentleman on a drainpipe | at=downtown,back face=crest nomem=c3crest fig=topper
There is a man in evening dress half way up a drainpipe, with a candlestick in his teeth. He takes it out to speak to you. "I should explain," he says. "It is ours. They took it from us in the year of the comet. I am only stealing it back. I wonder if you would mind holding this?"
> Hold it | 100 | m0.7 x2 h2 f:c3crest=held
+ He comes down like a cat and takes it from you with a bow. "Verrin," he says. "The last one, unless you count my aunt." He gives you a silver spoon for your trouble. It has somebody else's crest on it.
> Hold it, and walk off | agility 56 | m1.7 h7 | hp-6 h3 f:c3crest=held
+ You can hear him being civil about it for two streets.
- He is much faster than evening dress ought to allow. "I quite understand," he says, sitting on you. "It is a very good candlestick. Verrin. How do you do?"
> Tell him the watch is coming | IQ 70 | m0.9 x1 h-3 f:c3crest=held | h5
+ He drops into a doorway and you both hold your breath until the boots have gone. He finds that he has some guineas for you. He had not known they were in that house either.
- You tell him so loudly that you are right.

# c3_crest2 | The other candlestick | at=any mem=c3crest:held face=crest fig=topper
"There were two of them, you see," says Aldous Verrin, at your elbow, as if you had been talking all week. "A pair. I cannot sleep. The other one is on the Orsolas' dinner table, and the Orsolas are at dinner. I can do windows. I cannot do conversation."
> Go in by the front and talk | IQ 62 | m1.5 x2 f:c3crest=friend | m0.5 h4 f:c3crest=friend
+ You are a cousin from abroad. You are so dull about it that all nine of them look at their plates. When they look up there is one light fewer, and nobody likes to mention it.
- There is a real cousin from abroad, and he is sitting next to you. Aldous gets the candlestick. You get the cousin.
> Put out the lights | labour 64 | m1.5 h4 f:c3crest=friend | hp-7 h4 f:c3crest=friend
+ The whole square goes dark. In a minute it comes on again, and all four families have lost something. "Force of habit," says Aldous.
- You put out the lights with your hand. You are seen, briefly and very clearly.
> Tell him to steal back the peace instead | 100 | x3 m0.6 h-4 f:c3crest=friend
+ He sits on the step for some time. "Four hundred years," he says. "You know, I have never asked them what we took." He goes and rings the bell. They keep him to supper.

# c3_crest3 | Aldous has been invited | at=any mem=c3crest:friend face=crest fig=topper
Aldous Verrin has a card for a ball, and no gloves without holes in them. "All four Houses under one roof," he says. "The hostess has asked for no stealing before midnight. I do think that is fair. Have you plans?"
> Go in with him at five to twelve | agility 62 | m1.3 h4 | h5 hp-4
+ The clock strikes. There is a sort of rustle, all over the ballroom, like birds settling. You do not do at all badly for a guest.
- On the seventh stroke somebody robs you. By the twelfth you have nothing left but your place in the queue for the coats.
> Lend him your gloves | 100 | m0.7 x1 h-2
+ He sends them back in the morning with something in each finger.
> Take the coats | labour 70 | m1 x1 | m0.4
+ Two hundred coats and nobody has emptied a pocket, because nobody trusts the others enough to say so.
- Two hundred coats, and they all want theirs at once, and they all say that theirs is the good one.

# c3_faker | A chair for a king | at=market,back face=faker fig=woman
Bettina Loke is sitting in the gutter outside a workshop, shooting at a new oak chair with a very small gun. "Worm," she says, and reloads. "They always count the holes. I have a duke coming at four and it still looks as if it was born on Tuesday."
> Age it for her | strength 68 | m1 x1 f:c3faker=chair | hp-5 m0.3
+ You drag it down the Water Stairs on a rope and up again. By the top it has been through two wars and a flood. She kisses it, and pays you.
- You drag it down the Water Stairs. It gets away from you, and you age instead.
> Be the duke's rival | IQ 62 | m1.5 h3 f:c3faker=chair | m0.4
+ You come out as he is going in, very angry, saying that you will not be outbid. He pays double without sitting on it.
- The duke has met everybody who could outbid him. There are three of them, and they are all in debt to him.
> Sit in it and look tired | 100 | m0.6 x1 f:c3faker=chair
+ "That is what it wanted," says Bettina. The duke asks if you go with it.

# c3_faker2 | The worm turns | at=any mem=c3faker:chair face=faker fig=pair
Bettina Loke has a customer by the sleeve, and is not letting go, and he has her by the other. "He says that the chair is a fake," she tells you. "I say that of course it is. He says no: it is a fake of one of mine. There is somebody out there faking my fakes."
> Find out who | IQ 60 | m1.6 x1 f:c3faker=done | x2 f:c3faker=done
+ It is her apprentice. He has his own worm. She is so proud that she cannot speak, and gives you his first week's takings.
- You find eleven people doing it. It is a school, really.
> Buy the fake of the fake | cost:0.5 68 | m1.8 f:c3faker=done | m0.3 x1 f:c3faker=done
+ There is a man on Candle Row who collects nothing else.
- He offers you a third one, which you had taken for yours.
> Swear that they are both real | 100 | m0.7 h1 f:c3faker=done
+ You say it in the voice of somebody whose grandmother was sat on them. The customer goes away with two chairs, and so does the truth.

# c3_guide | It was on this very spot | at=yard,downtown,docks face=guide fig=crowd
"It was on this very spot," says Old Sixpence to eleven visitors, "that the Red Count was stabbed." It is a good spot. There is a stain. He sees you looking at the stain, which is wet, and gives you a look like a man holding out a hat.
> Be stabbed on it | guard 70 | m1 x1 | hp-6 m0.5
+ You stagger out of a doorway in a tablecloth and go down on the mark. A lady faints. The hat goes round twice.
- You go down on a railing. It is far more convincing than either of you would have liked.
> Work the edges of the crowd | agility 60 | m1.4 h5 | hp-7 h3
+ Eleven people looking at the ground, with their hands to their mouths. You will never have it so easy.
- One of the eleven is here because his family did the stabbing. He knows about hands.
> Tell them what really happened | IQ 68 | m0.9 x2 | x1
+ You do not know what really happened. It takes you forty minutes. Old Sixpence takes notes, and from then on that is what really happened.
- One of them is a professor. It goes on until the lamps are lit.

# c3_ghost | The Grey Lady's night off | at=yard,docks,strip by=dusk,night,dawn face=ghost fig=ghost
The Grey Lady has walked the old wall every night since the siege. Tonight she is sitting on it with one shoe off, rubbing her foot. "It is the cobbles," she says. "Do not tell them. There is a coach party at ten and I cannot get it back on."
> Walk the wall for her | agility 72 | m1 x1 | hp-6 m0.6
+ In the sheet you feel rather splendid. Somebody screams. You bow, and that is wrong, but they put it in the guide book.
- In the sheet you cannot see the wall. The party on the ground get far closer than they paid for.
> Charge the party for silence | IQ 64 | m1.3 h2 | m0.4
+ "She will only come if nobody breathes," you say, "and breathing is extra." You sell forty people their own breath, and she comes, limping, and it is awful, and they love it.
- They have a small boy with them who says what he can see.
> Rub the other foot | 100 | m0.5 x2
+ "My mother did it before me," she says, "and hers. There was a real one, they say. She never turned up." You both look along the wall for a bit.

# c3_snuff | A pinch of anything | at=market,strip,downtown face=snuff fig=topper
A stout man in a stovepipe hat has nine snuff boxes open on a wall and is sneezing into each in turn. "One of them belonged to a poisoner," says Dr Pell. "The label has come off. I have narrowed it down to six. Have you a strong constitution?"
> Try the enamel one | guard 66 | m1.3 x1 | hp-13
+ It is only pepper. He crosses it off with real gratitude and pays you by the sneeze.
- It is the enamel one. He writes that down, and then he sends for somebody.
> Look at the hinges | IQ 66 | m1.2 x2 | x1
+ Only one was ever opened by somebody in gloves. He is delighted, and he hands you the other eight, in case you should like them.
- You study hinges for an hour, and come away with an interest in hinges.
> Hold his hat and stand upwind | 100 | m0.6 x1
+ He finds it on the next sneeze but one. He is quite all right, he says, going grey. He has taken a little every morning for years.
TXT;
