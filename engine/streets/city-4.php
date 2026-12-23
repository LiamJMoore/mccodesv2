<?php
// The streets of city 4: factories, foundries, and air with a taste. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | Clinker Basin | Barges in with ore, barges out with bridges. The water has not been a colour for years.
= downtown | Hooter Square | Six factory whistles, all a minute apart, and nobody will say whose is right.
= market | The Truck | You can buy anything here that can be got out of a gate under a coat.
= strip | Furnace Row | A pint before the shift, a pint after it, and a good deal of singing about the middle.
= yard | Number Two Gate | Where you go to be hired, or to hit whoever was.
= back | Soot Terrace | They wash the steps every morning. It is a sort of argument, and they mean to win it.

@ hen | Mabel Orchard | woman | Forewoman of the button shop, and of most of the street
@ boom | Sparks Donnelly | miner | Blows up chimneys for a living, one at a time
@ clock | Mr Tansley | man | Keeps the gate clock, four minutes fast
@ lodger | The Night Lodger | man | Has the bed when somebody else does not
@ inventor | Theo Glass | gown | Has invented it again

# c4_boom | A chimney, coming down | at=yard,back,docks face=boom nomem=c4boom fig=miner
A man with one eyebrow has laid eleven charges round the foot of a factory chimney and drawn a chalk line where it will fall. Your side of the line has a pram on it, and a cat. "Donnelly," he says. "I have done forty. Forty-one, if you count the one that was not a chimney. Will you shift those people? They think that I am joking."
> Clear the street | strength 72 | m0.9 x2 f:c4boom=saw | hp-5 m0.5 f:c4boom=saw
+ You carry the pram, then the mother, and then the cat, who had a point of view. It comes down along the chalk like a man lying down to sleep. The street cheers, and Donnelly takes off his hat to you.
- You clear all of the street but you. Donnelly digs you out himself. "On the line!" he says. "Did you see? Right on the line."
> Take bets on where it lands | IQ 60 | m1.5 x1 f:c4boom=saw | m-0.4 f:c4boom=saw
+ Everybody bets on the bakery. It is that sort of street. You had looked at the chalk.
- It lands on the chalk, but it bounces.
> Go in while everybody is looking up | agility 58 | m1.5 h6 | hp-9
+ Nine front doors, open, and nobody behind any of them. You have four minutes and a very loud noise to work in.
- You come out of the wrong door at the wrong moment, and for a while you are the same colour as the bricks.

# c4_boom2 | The eyebrow | at=any mem=c4boom:saw face=boom fig=miner
Sparks Donnelly has got the other eyebrow back and is worried about it. "It means that I have been careful," he says. "They have asked me to do the big stack at number six. It has got a church next to it, on both sides. I would like somebody by me who does not talk."
> Pack the charges with him | labour 66 | m1.5 x2 f:c4boom=friend | hp-13 m0.8 f:c4boom=friend
+ It goes straight down inside itself like a telescope. There is a silence, and then in one of the churches somebody starts to play the organ. He pays you half. He is crying, but there is a lot of dust.
- It goes. It goes very well. You had not quite got to where you were going.
> Tell him to make it smaller | IQ 64 | m1.2 x2 f:c4boom=friend | m0.7 f:c4boom=friend
+ "Three small ones," you say, "like stairs." He looks at you for a long time. He has been doing it in one go for thirty years, because of the noise.
- He makes it smaller. It leans. It leans for nine days, and he sits under it on a chair.
> Hold the other end of the wire, and say nothing | 100 | m0.9 x2 f:c4boom=friend
+ He tells you about the one that was not a chimney. You do not say a word. "That is it," he says. "That is just what I wanted."

# c4_boom3 | Donnelly is listening to a wall | at=any mem=c4boom:friend face=boom fig=miner
Sparks Donnelly has his ear to a wall and one finger in the air. "Hollow," he says. "Three foot in. Somebody has bricked up something they did not want, or something they did." He has a small charge about him. He always has.
> Do it his way | guard 64 | m1.3 h3 | hp-9
+ A thump, a cough of dust, and a hole exactly the size of a hat. In it is a wages box from before either of you was born. "Somebody forgot," says Donnelly, "that he had forgotten."
- It is a chimney. It is somebody's chimney, and she was cooking.
> Do it with a chisel | labour 72 | m1 x1 | hp-2
+ It takes an hour. He has to go and stand further off, because the quiet upsets him.
- You find that brick is thicker than a finger.
> Ask the wall's owner | 100 | m0.6 x2
+ She gives you both tea. It is her husband's wine, and he has been looking for it since the wedding. He gives you what he can get up the stairs with.

# c4_hen | The button shop | at=back,market face=hen fig=woman
Sixty women are standing in the road outside the button works with their arms folded, and at the front is Mabel Orchard. "He has docked us a day," she says, "for singing. We sing in three parts, so he has docked it three times. You look like nobody. Would you go in and be nobody for us?"
> Go in and find the wage book | agility 64 | m1 x2 h3 f:c4hen=sang | h5 x1
+ It is under his hat. You come out with it down your trousers, and sixty women sing you to the end of the road, in three parts.
- He finds you in the button bin. It takes two men to get you out, and then there is the matter of your pockets.
> Go in and be somebody | IQ 64 | m1.4 f:c4hen=sang | m0.3
+ You are the inspector of singing. There is a form. He pays the fine in cash, and Mabel Orchard counts out your share like buttons.
- He is the inspector's brother.
> Fold your arms and stand with them | 100 | m0.4 x3 h-3 f:c4hen=sang
+ It gets cold. Somebody passes along a shawl. At ten to six he comes out and says that he may have been hasty, and he has got the money in a bag.

# c4_hen2 | A song about you | at=any mem=c4hen:sang face=hen fig=crowd
You can hear them before you turn the corner. It is the button shop, on its way home, sixty strong, and the song has got your name in it, and what you did, and in the third verse something that you did not do. "We had to have a rhyme," says Mabel Orchard.
> Pass the hat | 70 | m1.4 f:c4hen=done | m0.6 f:c4hen=done
+ It is a very good song. People come out on their steps to pay for another verse, and some of them pay to be in it.
- It is a very good song about not having any money.
> Walk in the middle until the police have gone past | 100 | h-9 m0.5 x1 f:c4hen=done
+ Nobody has ever stopped sixty women from the button shop to ask who that is.
> Ask to have the third verse out | IQ 66 | m1 x2 f:c4hen=done | x1 f:c4hen=done
+ She changes it to the owner's name, and it scans better. He pays you handsomely to have it out again.
- It is everybody's favourite.

# c4_clock | Four minutes fast | at=yard,downtown face=clock fig=man
The clock at number two gate is four minutes fast. Anybody who comes in by the right time is late by this one, and loses a quarter of an hour. Mr Tansley stands under it with his notebook, looking up at it in the way that other men look at a daughter.
> Put it right while he is writing | labour 66 | m1.1 x1 | hp-6 h3
+ Four hundred men come in on time, and one of them comes round afterwards with four hundred thank-yous in a cap.
- You are up the ladder with the minute hand in your teeth when it strikes.
> Put it back an hour | agility 58 | m1.5 h4 | h6
+ The whole shift goes home, comes back, and is early. By the time he has worked it out you have been round the lockers.
- He knows what an hour is. He has got it on him.
> Sell him the right time | IQ 68 | m0.9 x1 | x1
+ "Every other gate," you say, "is five minutes fast." He goes pale. He pays you for the news, and gets out his ladder.
- "It is always the right time here," says Mr Tansley.

# c4_lodger | The bed is still warm | at=back,strip face=lodger fig=man
Two men rent one bed on Soot Terrace. One has it by day and one has it by night, and they have never met. The night one is on the step with his boots in his hand. "He has not got up," he says. "It is ten past. Eight years, and he has never not got up."
> Go up and see | guard 70 | m0.9 x2 | hp-6
+ He has a temperature and a very great deal of money under the mattress, and he is ashamed of both. You fetch the doctor. They shake hands at last, across the bed. Each of them had been paying the whole rent.
- He is well, and big, and he has somebody else's boots on, and he had not expected company.
> Ask what is under the mattress | IQ 62 | m1.4 h2 | m0.3
+ "Mine is on the left," he says, thinking about it. "I had always thought the right was hers." You leave them the left.
- Springs, he says. You had had to ask.
> Give him the price of a bed for the night | cost:0.2 100 | x3 m0.5 h-3
+ He will not take it as a gift. He makes you take his watch, and it turns out to be the other man's.

# c4_inventor | It has been invented | at=market,downtown,strip,docks face=inventor fig=gown
A young man in a scorched coat has something on a trolley under a sheet. "It toasts," says Theo Glass. "On both sides, at once. They told me at the patent office that there was one. They told me that about the zip." He pulls off the sheet. It is six feet long and has a chimney.
> Light it | guard 62 | m1.3 x2 | hp-10
+ It takes a whole loaf. It fires each slice over the tram wires, golden, and people catch them in their hats, and pay for them.
- It takes a whole loaf, a sleeve, and part of a tram stop.
> Sell the chimney | labour 72 | m0.9 | m0.3
+ It is a very good chimney. He had not thought of it as the clever part. He is so struck by this that he forgets to ask for his share.
- You get it off. It was holding up the rest.
> Find him somebody with too much bread | IQ 70 | m1 x1 | x1
+ The canteen at number two does nine hundred breakfasts. They sign for it on the spot, and Theo has to sit down.
- The baker takes one look and asks him how he would like to be toasted on both sides.
TXT;
