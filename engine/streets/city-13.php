<?php
// The streets of city 13: a walled city that never got round to abolishing the duel. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | The Water Gate | Where one leaves, quickly, by boat, if one has won against the wrong family.
= downtown | The Hammer Rooms | They sell a sword at two, and at four they sell what was done with it.
= market | Blade Street | Every other door is a cutler. The doors in between are doctors.
= strip | The Bravos' Walk | One keeps to the wall, and one does not look at anybody's hat.
= yard | The Dawn Ground | Sand, raked nightly. There is a bench for the seconds and a table for the breakfast.
= back | Under the Wall | People who have been insulted by experts, and could not afford to notice.

@ young | Lucan de Mora | sword | Has been insulted. Is new to it
@ glove | Madame Severine | woman | Gloves. The left for wearing, and the right for throwing
@ sweep | Old Baptiste | man | Rakes the sand, and finds things in it
@ auction | Mr Crispin Vole | topper | Auctioneer. Can sell you your own hat, and has
@ poet | The Insulter | gown | Is hired by the hour, and is never repeated

# c13_young | Before breakfast | at=yard,back face=young nomem=c13lucan fig=sword
A very young man is walking round and round on the raked sand with a sword that is too long for him. "It is at dawn," says Lucan de Mora. "He said something about my hat. I said something about his sister, and I have never met his sister. I am told that he has done it nine times. Do you know which end one begins with?"
> Teach him one thing | agility 66 | m1.1 x2 f:c13lucan=lived | x2 f:c13lucan=lived
+ You teach him to fall over. He does it beautifully. The other man has never fought anybody who was lying down, and he stands there, and thinks, and at last he puts up his sword and says that honour is satisfied. The family send you a purse.
- You teach him one thing. He does another. He has a scar on his cheek and he could not be happier. All of the girls on the Bravos' Walk have been to look at it.
> Go and see the other man | guard 62 | m1.5 x1 f:c13lucan=lived | hp-10 f:c13lucan=lived
+ He is sitting up with a candle. "They are always so young," he says. "Tell him that it is a good hat." He gives you what he had put by for the doctor.
- He is not in the mood for visitors, and you did not send in a card. It counts as the tenth.
> Find him a hat that nobody could remark on | 100 | m0.7 x2 h-3 f:c13lucan=lived
+ It is grey. It takes you all of the evening. He looks at himself in a window for a long time, and one sees the whole thing drain out of him, right down to the boots.

# c13_young2 | Lucan has been insulted again | at=any mem=c13lucan:lived face=young fig=sword
Lucan de Mora has a moustache, or he is going to have. "I have been thinking about what you told me," he says. "This time it is my uncle. He is sixty, and he has insulted himself. He was drunk, and there was a mirror. He has named a time. Now nobody in the family knows what to do."
> Be the mirror | IQ 62 | m1.7 x2 f:c13lucan=friend | m0.6 x1 f:c13lucan=friend
+ You stand on the other side of a frame in his second-best coat. He bows. You bow. He puts up his hand, and says that he may have been hard on himself, and you say the same. There is not a dry eye in the house.
- You stand on the other side of a frame. He scratches his nose. You do not.
> Stand as his second, against him | guard 62 | m1.6 x1 f:c13lucan=friend | hp-8 m0.7 f:c13lucan=friend
+ He lunges at a pier glass, and he misses. You rule that both of them behaved with courage. He pays both of the seconds, and you are both of the seconds.
- He is very good. He is even better backwards.
> Tell them to give him his breakfast early | 100 | x3 m0.8 f:c13lucan=friend
+ He gets half way through an egg and he forgets what it was all about. "It is what we ought to have been doing for four hundred years," says Lucan. He writes that down. He is going to be somebody.

# c13_young3 | Lucan is buying the breakfast | at=any mem=c13lucan:friend face=young fig=sword
Lucan de Mora is at the table by the Dawn Ground with a white cloth over his knees and a plate for you. It has become the thing to do, to be called out by Lucan, and to be talked out of it over the coffee. "I have got three this morning," he says. "Would you take the one in the green? He means it, and I have only the one pair of hands."
> Take the one in green | agility 62 | m1.4 x1 | hp-9
+ Four passes, and then his button is on the sand, and so is his temper. He looks at the button. He asks if there is any toast.
- He does mean it.
> Take their bets | IQ 66 | m1.2 h1 | m0.3
+ You give ten to one against anybody at all getting hurt. No one in {city} has ever seen odds like that, and they cannot get their purses out quickly enough. Lucan pours the coffee.
- One of them sprains a wrist, with the jam.
> Have the eggs | 100 | hp5 m0.5 x2
+ They are very good eggs. Every so often somebody comes up and apologises to somebody else. The sun gets on to the sand, and it has not got a mark on it.

# c13_glove | The right for throwing | at=market,strip face=glove fig=woman
"One buys the pair," says Madame Severine, "but it is only ever the left that comes back to be cleaned." In the drawer she has nine hundred right-hand gloves, brought in by the street sweepers. Each of them has been in somebody's face. "I should like to match them up," she says. "Only then, you understand, I should know who."
> Match them up for her | IQ 66 | m1.3 x1 f:c13glove=drawer | x2
+ There are two families who have been throwing at one another for years, and it is the same glove, going to and fro. They would both of them give a good deal for nobody to laugh.
- They are all black. After an hour you find that you have been matching up the same one.
> Throw one | 60 | m1.5 h2 f:c13glove=drawer | hp-9
+ You throw it at somebody with a bad conscience, and there are plenty. He turns pale and settles out of court, on the spot, without ever asking what it was about.
- He picks it up, and puts it on. It fits. "At last," he says.
> Buy a left | cost:0.2 100 | m0.7 x2 f:c13glove=drawer
+ She fits it on you, a finger at a time. No one has ever bought just the left. "You are either very peaceable," says Madame Severine, "or you have a great deal of confidence." She gives you the price of the right.

# c13_glove2 | A pair | at=any mem=c13glove:drawer face=glove fig=woman
Madame Severine is waiting on the corner with one glove, white and small, in tissue paper. "It has come in," she says. "It was mine. I threw it thirty years ago, and he did not pick it up. He looked at it, and he went away. And now the sweeper has had it from a drain on the Water Gate. It has been darned."
> Find out who darns | IQ 62 | m1.5 x3 f:c13glove=done | x3 f:c13glove=done
+ He is a ferryman. He went back for it that night, and it has been in his coat until last week. You bring him. They stand there. "You dropped this," says Madame Severine, and hits him with it, not hard. There is wedding cake, and an envelope.
- It is a good darn. Forty people in this street can do one like it. You find eleven of them, and they each of them have a story about a glove.
> Sell her the other nine hundred stories | IQ 70 | m1.2 x1 f:c13glove=done | m0.5 f:c13glove=done
+ She writes them all on little tickets. People do not come in for gloves any more, they come in to read the drawer, and they pay at the door.
- She has read this one, she says. It was a different glove.
> Put it back in the drain | 100 | m0.6 x2 h-2 f:c13glove=done
+ You both watch it go round the corner. "Good," says Madame Severine. "He will only have to look for it, now." She has had her hair done, you see.

# c13_sweep | What is in the sand | at=yard,docks face=sweep fig=man
Old Baptiste rakes the Dawn Ground, and then he puts it all through a sieve. "Buttons," he says. "Teeth. A good many teeth. Rings. They bet the ring, and then they do not have the finger." He has a jar for each. He shakes the sieve again, and looks into it, and then he puts his hat over it. "Were you ever in the habit of not seeing things?"
> Never saw a thing | 82 | m1.2 h2 | h3 m0.5
+ It is a stone, and it is as big as a pea, and red. "It was in the hilt," says Baptiste. "He will think that it was in the river." You go and find the kind of jeweller who does not get up from his chair.
- The one who lost it is standing at the back of you, on one leg, going through his pockets.
> Rake the other half | labour 70 | m1.1 x1 | m0.5
+ You find eleven buttons, an eyeglass, and a gentleman who had been told to lie there until it was over. It was over on Sunday. He tips you.
- You rake it the wrong way. He does not say anything. He does all of it again, and yours twice.
> Ask him how many he has seen | 100 | x3 m0.4
+ "Four thousand," says Baptiste. "And I have never seen one settled." He goes on raking. "It comes up very nice, though," he says, looking at it. "For about an hour."

# c13_auction | Going | at=downtown,docks,market face=auction fig=crowd
"What am I bid?" says Mr Crispin Vole, and he is holding up a sword. It killed a duke. Two families are in the front row. One of them wants it because he was theirs, and the other because it was. They are at eleven thousand. Mr Vole has noticed you scratch your ear. "Twelve," he says warmly. "At the back."
> Scratch the other ear | IQ 60 | m1.7 x1 | m-0.6 x1
+ "Thirteen," he says. They both turn round to look at you with hate. You go on scratching until eighteen, and then you stop. Mr Vole gives you a small commission. He says that he does like a person with an itch.
- "Sold!" says Mr Vole.
> Say that it is the wrong sword | 66 | m1.3 h2 | hp-6
+ You had no idea. But Mr Vole has gone quite grey. "It is withdrawn," he says, very fast, and he sees you in the corridor, and he sees to you there.
- They ask you how you would know. It is a fair question, and there are fourteen of them asking it.
> Bid on the lot after | cost:0.4 74 | m1.4 | m0.3
+ It is a box of odds and ends, and nobody is looking. There is a second sword in it, and that one did kill a duke. The label has been on the wrong one since the funeral.
- It is a box of odds. You had hoped that there might be an end.

# c13_poet | Hired by the hour | at=strip,back,downtown face=poet fig=gown
The Insulter is sitting on a step with his head in his hands. "I am dry," he says. "I have a marquis at five. He has paid in advance to be called something that he has never been called, and I have looked at him from all sides. He is just a marquis." He lifts up a ruined face. "What do you see, when you look at a marquis?"
> A candle that nobody has lit | IQ 64 | m1.3 x2 | x1
+ He says it over with his eyes shut. "Oh, that is horrible," says the Insulter. "Oh, that will be with him when he is eighty." He gives you half of his fee, and he takes off his hat to you, and he does not insult you at all.
- He says that is what he called the marquis's father.
> Offer to be insulted, to get him started | guard 70 | m1.1 x1 | hp-5 x1
+ He begins on your shoes. By the time that he has got to your ears there is a crowd, and it is applauding, and you pass round your hat, about which he has just been unforgivable.
- He begins on your mother. You had not known that you were going to do that. Neither had he.
> Go to the marquis, and say nothing at all | 78 | m1 x1 | hp-4
+ You look at him, for a whole minute, and you sigh, and then you go. He has to lie down. He says that it was worth every penny.
- He looks back. They are brought up to it.
TXT;
