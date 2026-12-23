<?php
// The streets of city 6: the big lights at the end of the line. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | The Marina | Ninety yachts, and a list at the gate of who does not own them any more.
= downtown | Senators' Walk | More senators than the government can account for, all of them just having a stroll.
= market | The Pawn Mile | Watches, rings, trombones. Every window is somebody's bad Friday.
= strip | The Boulevard | Eleven hundred bulbs to the yard. It gets dark at about noon, when they clean them.
= yard | The Weigh-In | Two men stand on a scale, and four hundred others look at the needle.
= back | Stage Door Row | The backs of all the fronts. The chorus smokes here, in feathers.

@ system | Mr Oswin Peck | man | Has a system. Has had it for thirty years
@ bulb | Lottie Vane | woman | Changes the bulbs, all of them, one after another
@ double | Senator Mayhew's double | topper | Is seen in places, so that the Senator is not
@ magic | The Great Zambini | topper | Saws people in half, and is behind with the rent
@ chips | Cricket | kid | Finds chips. Does not say where

# c6_system | A man with a system | at=strip,downtown face=system nomem=c6system fig=man
A man in a shiny suit has a notebook for every year since he was young. "It cannot lose," says Mr Oswin Peck. "I have worked it out to four places. All that it wants is one more night, and a little money that is not mine, because mine has been unlucky."
> Read the notebooks | IQ 66 | m1.1 x2 f:c6system=read | x2 f:c6system=read
+ The system is rubbish. But he has written down every wheel in {city}, every night, for thirty years, and there is one on the Boulevard that leans. You do not tell him which part was the clever part, not yet.
- You read as far as his wedding. It is written in the margin: "Red."
> Put up a little money | cost:0.5 46 | m2.3 x1 f:c6system=read | x1 f:c6system=read
+ It wins. He has to be held up. He writes it down, and his hand shakes so much that he will never be able to read it.
- It was an unlucky sort of money. He is so sorry about it that you end up buying him an egg.
> Buy him the egg to begin with | cost:0.1 100 | m0.6 x2 f:c6system=read
+ He eats it with the notebook propped against the salt. "People do not generally ask me to sit down," he says, and gives you a tip for the third race that has nothing to do with numbers.

# c6_system2 | The wheel that leans | at=any mem=c6system:read face=system fig=man
Mr Peck has got you by the lapel. He has not shaved. "Seventeen," he says. "I went back over it all, because of how you looked at it. It is not the system. It is seventeen, on the fourth wheel at the Regal, and it has been for years. I have been sitting next to it. What do I do?"
> Play it, small, all night | 72 | m1.6 h2 f:c6system=friend | m0.7 h3 f:c6system=friend
+ Small, and then smaller, and never twice running. At six in the morning you walk out into the bulbs being changed, and he has a cup of tea in his hand that he paid for himself.
- They change the wheel at midnight. Somebody at the Regal can count as well. They are nice about it, and they stand rather close.
> Sell it back to the Regal | IQ 62 | m1.7 x1 f:c6system=friend | m0.8 f:c6system=friend
+ They pay for the notebooks, all thirty, by weight. "They read them," he keeps on saying. "They sat down, and they read them."
- They had known about it since the spring. They have left it because of who plays it.
> Tell him to leave it be | 100 | x3 m0.6 f:c6system=friend
+ He looks at the lights for a time. "If I win," says Mr Peck, "I shall have to think of something else to do." He goes on sitting next to it. He looks like a man with something in the bank.

# c6_system3 | Mr Peck is on the bench | at=any mem=c6system:friend face=system fig=man
Mr Peck has a new notebook, and it is for other people. "That one will double up," he says, nodding at a man going by. "That one has done it already. That one is with somebody else's wife's money." He pats the bench. "It is far more interesting than numbers."
> Bet him on the next one | 64 | m1.2 x1 | m-0.4 x1
+ "In," says Mr Peck. "Out," you say, and the man stops with his hand on the door, looks at his shoes, and goes home. "Now why?" he says. He writes it down, and he pays you.
- "In," says Mr Peck. In he goes.
> Follow the one with the wife's money | agility 60 | m1.3 h4 | hp-6 h2
+ He is going to lose it anyway. You are quicker than the wheel, and you have a kinder face.
- So is the husband following him.
> Sit until they change the bulbs | 100 | m0.5 x2 h-3
+ For about four minutes there is a sky. Mr Peck had not written that down before.

# c6_bulb | Bulb nine hundred and four | at=strip,back face=bulb fig=ladder
There is a ladder in the middle of the pavement, and a voice at the top of it. "They go off about as fast as I put them on," says Lottie Vane. "I got to the end once, in March." One of the letters over her has gone out, and THE GRAND PALACE is now quite another sort of place.
> Go up and do the G | agility 68 | m1.1 x1 f:c6bulb=lit | hp-9
+ From up here you can see everybody in {city} who thinks that nobody is looking. You make a note of two of them. Then you do the G.
- It is live. For a moment so are you, more than usual.
> Ask the manager what he will pay to have it back | IQ 66 | m1.2 h2 | m0.4
+ He comes out in his shirtsleeves to look up at it. He goes the colour of the bulbs. He would have paid twice that.
- He says that they have not been so full in years.
> Hold the ladder | 100 | m0.6 x2 f:c6bulb=lit
+ She sings up there. She does not know she does it. At the bottom she gives you a bulb that still works. "They count them out," she says, "but they do not count them in."

# c6_bulb2 | Lottie's letter | at=any mem=c6bulb:lit face=bulb fig=ladder
Lottie Vane comes down two rungs to talk to you. "The big sign at the end goes dark at four, for cleaning," she says. "Ten minutes. I have the switches. Nine senators, a bishop and a prize fighter will be under it, walking home. Is ten minutes any good to you?"
> Ten minutes is a career | agility 58 | m1.8 h6 f:c6bulb=done | hp-8 h4 f:c6bulb=done
+ It goes dark, and there is one long "Oh" from the whole of the Boulevard. When it comes on again the bishop is still smiling at the place where you were.
- You do very well in the dark, up to the prize fighter.
> Have her spell something, for a fee | IQ 66 | m1.5 x1 f:c6bulb=done | m0.6 f:c6bulb=done
+ A gentleman has been trying to ask a lady for six years. It says it for him in letters nine feet high. She says yes to get it to stop. You are paid by both of the mothers.
- It has only the letters that are up there. He proposes to her with THE GRAN.
> Sit up there with her and watch it go dark | 100 | x3 m0.6 h-3 f:c6bulb=done
+ There are stars. Lottie had thought so. She had not liked to say.

# c6_double | Seen in public | at=downtown,docks face=double fig=topper
Senator Mayhew is being photographed on a yacht. Senator Mayhew is also, you happen to know, in a hotel. This one sees you work it out, and comes over with his smile still on. "Eleven years," says the double through it. "I have opened four hospitals. I have not got a name of my own that anybody uses."
> Ask what the hotel is worth | IQ 62 | m1.5 h3 | h4
+ "To me?" he says. "Nothing. To the lady with the camera, now." He turns his good side to it, and gives you the room number without moving his lips.
- It turns out that there are two doubles. You were talking to the one who reports.
> Have him sign something | 68 | m1.2 h2 | x1
+ It is a very good signature. It is better than the Senator's. You have him do it on eleven napkins, and there is a good market for the napkins.
- He signs it with his own name. He has to stop and think how it goes, and you find that you cannot sell it.
> Ask him his name | 100 | x3 m0.5
+ He tells you. He says it again. Then he goes back up the gangplank to be the Senator, and you see that he is doing it a good deal better.

# c6_magic | The other half | at=back,yard,strip face=magic fig=topper
The Great Zambini is on the fire escape with half a lady. "The top half has given notice," he says. "She has gone to a revue. The feet are still under contract, but I open in ten minutes, and I must have a head at the other end of the box." He is looking at your head.
> Get in the box | guard 72 | m1.1 x2 | hp-7 m0.5
+ You wave. The feet at the far end wave. There is a gasp that you can feel through the wood. You and the feet take a bow, at different times.
- He has not done it with somebody of your length.
> Tell the front row how it is done | IQ 62 | m1.2 h1 | m0.3
+ You say that you will tell them, for a consideration, and that they must not look. They pay. They shut their eyes. Zambini says that it is the best trick he has seen in years.
- They know how it is done. They come for the feet.
> Feel in the hat | agility 64 | m1.2 h2 | hp-4
+ Scarves, scarves, a rent demand, scarves, and the takings, where he had thought that no one would look.
- The rabbit has been in there since the matinee, and nobody has asked it how it feels.

# c6_chips | Cricket finds a chip | at=yard,market,docks,strip face=chips fig=kid
"Found it," says a very small person called Cricket, opening a hand. It is a hundred chip from the Regal. The other hand opens. So is that. "They will not cash them for me, because I have to stand on something. You are tall."
> Cash them, and share | 76 | m1.1 x1 | h4 m0.3
+ The cashier looks at the chips, and at you, and pays. Cricket counts it twice, on the kerb, moving both lips, and gives you half and one over, for the tallness.
- The cashier looks at the chips, and at you, and under the desk for a button.
> Find out where he finds them | IQ 64 | m1.3 h2 | x1
+ There is a grating outside the Regal. There is a cuff in the Regal with a hole in it. Nobody has ever added those up but Cricket and, now, you.
- "Finding is finding," says Cricket. You are looked at with pity.
> Give him something to stand on | labour 74 | m0.9 x2 | x2
+ You knock it up out of a fruit box, with a handle. He carries it in under his arm like a man going to the bank. It says LEMONS on it, and so will he, for years.
- One leg is short. Cricket says that it is all right, he will find something to go under it.
TXT;
