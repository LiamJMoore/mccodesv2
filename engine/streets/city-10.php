<?php
// The streets of city 10: clean air at a price. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | The Lower Station | Everything comes up on the wire: champagne, coal, coffins, and the post.
= downtown | The Promenade | Two hundred bath chairs, and hardly anybody in them who cannot walk.
= market | Fur Street | It was all alive last week. Some of the hats still look surprised.
= strip | The Thermal Rooms | One is in the water by ten, and in debt by midnight.
= yard | The Lists | Skis, sledges, and a doctor at the bottom who is paid by the leg.
= back | Under the Eaves | Where the nurses live, and the guides, and the men who dig out the guests.

@ guide | Klaus Ambach | man | Mountain guide. Has lost nobody he was paid for in advance
@ patient | Baroness Oriel Vint | chair | Has been dying here since the old king
@ quack | Dr Leopold Sauer | nurse | Will tell you what you have, when he has seen your luggage
@ sledge | Pia | kid | Ices the run at night, and takes bets in the morning
@ goat | The Colonel | goat | A goat. It was here before the hotel

# c10_patient | Dying, on and off | at=downtown,strip face=patient nomem=c10vint fig=chair
A very old lady in a bath chair hooks you by the coat with her stick. "You are not a doctor," says the Baroness Oriel Vint. "Good. My nephews are coming on the four o'clock to see how I am. I am extremely well. I would like to be a good deal worse. Push me somewhere with a draught."
> Teach her a cough | IQ 68 | m1 x2 f:c10vint=cough | m0.6 x1 f:c10vint=cough
+ It comes from the knees. By four o'clock she has a cough that you could sell. All three of the nephews turn up the collars of their coats and ask you, in a corner, how long. They pay by the week, for news.
- She laughs, and that brings on the real one. She is annoyed at how good it is.
> Push her fast | agility 66 | m0.9 x1 f:c10vint=cough | hp-7 f:c10vint=cough
+ Down the Promenade and round the bandstand on two wheels, with her hat off. The nephews see it from the station steps. You have never seen three men so disappointed. "Again," says the Baroness, and tips you.
- You have the brake, and she has the stick. Neither of you had looked at the hill.
> Sit with her until they have gone | 100 | m0.7 x2 f:c10vint=cough
+ She holds your hand and calls you by the wrong name, on purpose, and leaves you a house. When they have gone she takes it back again and gives you some money.

# c10_patient2 | Reading of the will | at=any mem=c10vint:cough face=patient fig=chair
"I have died," says the Baroness, from behind a very large fern. "On Tuesday. It was in the paper. They are reading the will in the winter garden, and I do not want to miss it. You are down as my companion. You are in black. Go in and tell me what their faces do."
> Go in and weep | IQ 64 | m1.4 x2 f:c10vint=friend | m0.7 f:c10vint=friend
+ You weep so well that the solicitor has to stop. She has left everything to a goat. In the uproar each of the nephews offers you something to say that she was not in her right mind. You take all three.
- You catch her eye through the fern. It is no good after that.
> Drive the tumbril | strength 62 | m1.2 h2 f:c10vint=friend | hp-6 m0.6 f:c10vint=friend
+ You push her in through the double doors with a rug over her, in the middle of the silverware. Nobody moves for a very long time. Then she says, "Well?" and the second nephew goes out by the window.
- You take the doors a little fast. She arrives. You arrive afterwards.
> Tell her that one of them cried | 100 | x3 m0.8 f:c10vint=friend
+ She does not say anything. She looks at the snow. "Which?" says the Baroness. You tell her. She comes back to life on the Thursday, and is quite rude to the other two.

# c10_patient3 | The Baroness takes the air | at=any mem=c10vint:friend face=patient fig=chair
The Baroness has got hold of a cigar, and is hiding it in her muff, and the muff has begun to smoke. "Push," she says. "There is a man over there who thinks that I am a rich old lady. I am a rich old lady, but he thinks it in a very particular way. He has a mine to sell."
> Sell him something first | IQ 64 | m1.2 h1 | m0.4
+ You are her doctor. You tell him, sadly, about the air up here, and what it does to a man's lungs if he has ever been down a mine. He takes the four o'clock. He pays you for the consultation.
- He has a very good mine. She has bought some of it by the time you have thought of anything.
> Run him over | agility 66 | m0.9 | hp-4 h2
+ Only gently, and only the foot. A purse goes one way, and a leaflet goes the other. "I am so blind," says the Baroness, putting the purse in her muff.
- He is quick. The bandstand is not.
> Put out the muff | 100 | m0.7 x1
+ It is a very good muff. She gives it to you to sell. She has eleven, and she has set fire to nine.

# c10_guide | Paid for in advance | at=yard,back face=guide fig=man
Klaus Ambach is sitting on a coil of rope with nine people tied to it. They have come to go up the mountain. "I have told them that it is not a day for the mountain," he says, "and they have told me what they paid." He looks up at it. It has got a cloud on, like a hat. "I would like it if a stranger were to be frightened, in front of them."
> Come down it, screaming | guard 70 | m0.9 x1 f:c10klaus=roped | hp-6 m0.5 f:c10klaus=roped
+ You run up as far as the first hut and come back down with no hat. You do not say what you saw. All nine are in the Thermal Rooms by eleven, and Klaus gives you a third of the no refunds.
- You go up as far as the first hut, and then you do see something, and you do not have to act.
> Take them up the little hill behind the hotel | IQ 66 | m1.2 x1 f:c10klaus=roped | m0.4
+ In the cloud it goes on for hours. You plant a flag. One of them makes a speech. The band is playing about forty feet away, and they put it down to the altitude.
- The cloud lifts. There is a lady on a terrace, eating an egg, looking at you.
> Cut the rope while he looks the other way | 78 | m0.9 h3 | hp-5
+ They all go quite quietly down the road in their boots, much relieved. There is a very good market for boots.
- You cut the one that was holding you.

# c10_guide2 | Under the snow | at=any mem=c10klaus:roped face=guide fig=man
Klaus Ambach has two shovels and gives you one. "There is a hut under this," he says. "It went on Friday. There is nobody in it. I was in it. I went out for some wood." He starts to dig. After a while he says, "There was a man had asked me to look after a case."
> Dig | strength 64 | m1.5 x1 f:c10klaus=done | hp-7 m0.9 f:c10klaus=done
+ Eleven feet. The stove is still warm. The case is under the bed, and so is a chamois, who has eaten the lock. Klaus looks at what is in it and says that the man will not be coming back, now that he comes to think.
- Eleven feet, and then the other eleven come down on top.
> Send down the goat | 66 | m1.3 x2 f:c10klaus=done | x2 m0.4 f:c10klaus=done
+ The Colonel goes in at the chimney. There is a silence. He comes out of the door, with the case, and he will not let go of it until you have both said thank you.
- The Colonel goes in at the chimney, and he shuts the damper after him. He has always wanted a place of his own.
> Ask him who the man was | 100 | x3 m0.6 h-3 f:c10klaus=done
+ He leans on the shovel. "He paid in advance," says Klaus. "I had not lost anybody till then." You find that you both have your hats off. Then you dig for a bit longer, but in a different way.

# c10_quack | What you have | at=strip,downtown,docks face=quack fig=nurse
"Put out your tongue," says Dr Leopold Sauer, and he looks at your shoes. "Dear me. I am afraid it is nothing very expensive." There are eleven people in the waiting room behind him. All of them have got it, and it comes in three sizes. "I could use an incurable," he says, "in the window."
> Be incurable | guard 74 | m0.9 x1 | hp-6 m0.5
+ You lie there for an hour with your eyes turned up. Then he gives you a spoonful of something, and you get up and walk. He sells forty bottles of it, and it is only the hot spring with a cherry in.
- He gives you the spoonful. It is not only the hot spring.
> Offer the eleven a second opinion | IQ 62 | m1.3 h2 | m0.3
+ You put out your own tongue at them, and tell each of them that they are perfectly well. They are furious. They pay twice as much to be told that you are wrong, and he goes halves.
- They have had second opinions. They collect them. They read them to you.
> Tell him what he has | 100 | m0.5 x2
+ You look at his shoes. "Ah," you say. He goes rather quiet, and asks if you have seen many of these. You let him off with a tonic.

# c10_sledge | Ice on the run | at=yard,back,docks face=sledge fig=sledge
It is steep, it is a mile long, and it has eleven bends, and a girl called Pia has been pouring water on it all night. "Number nine is the good one," she says. "I have done something to number nine." There is a duke at the top, and a crowd at the bottom. "Do you want to bet, or do you want to go down it?"
> Go down it | agility 60 | m1.3 x2 | hp-13
+ You remember the first bend. After that there is a long white noise, and then a duke's cousin is putting money into your hand. You ask Pia what it was she did to number nine. "Which way did you go round it?" she says.
- You find out about number nine.
> Bet on the duke | cost:0.5 54 | m1.5 | x1
+ He is a very bad rider and he weighs a great deal. Nothing on the mountain is going to stop that before the bottom.
- He leaves at number nine. He is seen going past the window of the Thermal Rooms.
> Carry the sledge up for the duke | 100 | m0.8 x1
+ He tips before he goes down, says Pia. They never do it after. You take her point, and carry for six more.

# c10_goat | The Colonel objects | at=market,docks,downtown face=goat fig=goat
There is a goat on the steps of the Grand Hotel, and it will not let anybody in or out. "That is the Colonel," says the porter, from behind a pillar. "It was his mountain. He had a stall just where the lift is. Every so often he comes down and remembers." There is a countess in the snow, in one shoe. He is eating the other.
> Offer him your hat | 84 | m0.8 x2 | hp-6 m0.3
+ He thinks it over. He takes it by the brim, quite politely, and goes off up the road with it. In a hotel that size they have tipped for less.
- He does not want the hat. He wants to know what you mean by it.
> Take him by the horns | strength 60 | m1.2 x1 | hp-10
+ You go round twice, and down the steps, and through a florist's. At the end of it you are the one who is standing up. The Colonel looks at you with an entirely new expression. It lasts for about a minute.
- They find you in the florist's.
> Charge them for the kitchen door | IQ 66 | m1.2 h1 | m0.3
+ You bring the countess in past the soup. She has never seen a kitchen, and she tips the cook, the stove and you.
- He is at the kitchen door as well. No one has ever worked out how he does that.
TXT;
