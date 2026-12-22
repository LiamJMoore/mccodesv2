<?php
// The Fourth Column, chapter 6. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 6 | The Wrong Light | Skerrin | city=7 level=28 act=2 thing=wick
is: Ships go aground at Skerrin more often than the rocks can explain. One is due tonight.

# start | pic=light who=voss
The savings bank at Skerrin is a drawer in the post office. The account is in the name of the lighthouse.

[pell=friend] There is a letter waiting for you poste restante, in a neat hand and three colours of ink. *The Good Intent, forty-one souls, sailed Tuesday,* writes Miss Pell. *Tickets paid for by nobody. All single, all to a halt that is not in my gazetteer. I looked. I went down into the hold and looked at every one of them. They think they have been offered work. O.P.*

[pell=covered] There is a telegram for you at the post office. GOOD INTENT 41 ABOARD SINGLE TICKETS NO DESTINATION STOP AM TOLD ASKING IS NOT MY JOB STOP HAVE ASKED STOP PELL

[pell=burned] In the post office there is a notice, with a drawing of a ship. The Good Intent, forty-one passengers. It says that intending passengers' friends may enquire of the tide clerk at Saltgate. Somebody has inked that out. There is not one at present.

The people of the fourth column do not all stay where they are. Some of them, when they are ready, are sent for. And the boat that is bringing this month's has to come past the Skerrin light in the dark, on a falling glass.

Keeper Voss has had a grey card too. The post office is an honest one, and reads everything.

| Tonight, from one until two. You need only be asleep.
> Get yourself out to the lighthouse -> keeper ; need=city:7

# keeper | pic=light who=voss
He is a great slab of a man with a harpoon over the mantelpiece, and he already has his nightshirt on.

"I'm asleep," says Keeper Voss.

"It's ten to eleven."

"I'm practising." He has not looked at you yet. On the table are a card, a bottle and a photograph of three men in a boat, and two of the men have been cut out with great care. "They don't always hit," he says. "People think they always hit. It's nine times in the year I'm asked to sleep, and four of them went by in clear weather, and I lay up there and thought, good. Good. I never touched them."

"And the other five?"

The wind gets up under the door and lies down again.

"They were insured, some of them," says Voss.
? talk 2 > Tell him there are forty-one people on the boat -> lit ; voss=woke ; mercy+1 :: You told Keeper Voss how many people there were on the Good Intent. He got dressed. It took him a long time to do up his boots. // shutout ; voss=slept :: You told Keeper Voss how many people there were on the Good Intent. He asked you, very quietly, not to have told him that.
? force 2 > Take the key of the lamp room off him -> lit ; voss=beaten :: You took the key of the lamp room off Keeper Voss, who fought like somebody hoping to lose. // shutout ; voss=slept ; hosp=8 :: You tried to take the key of the lamp room off Keeper Voss. He put you out in the rain like a cat.

# shutout | pic=storm who=voss
The door is four inches thick and he is on the other side of it. Somewhere over your head the big lamp turns once more, slower, and stops, and goes out.

It is a surprisingly complete kind of dark.

There is a boat on the shingle. There is a tar barrel by the net shed, and driftwood, and nine boats' worth of old rope. If you cannot have the right light you can make a wrong one in a better place. You have until one o'clock.
> Build the biggest fire Skerrin has ever seen -> wreck ; need=barrel:1|cash:120 ; give=barrel:1|cash:120 ; fire=yes ; heat=6 :: They would not give you the lighthouse at Skerrin, so you made one, out of tar and driftwood and a good deal of strong drink.
? graft 2 > Row out and meet her -> wreck ; rowed=yes :: You rowed out from Skerrin in the dark, to look for a ship that did not know it was looking for you. // wreck ; rowed=no ; hosp=5 :: You rowed out from Skerrin in the dark, and the sea sent you back with a cut head and no oars.

# lit | pic=light who=voss
The lamp comes round like a big slow thought. From the gallery you can see the rocks each time it passes, wet and close together, like teeth. And there is a thing out beyond them that is not a rock, with one green lamp and one red.

[voss=woke] Voss winds the mechanism with his own hands. "It isn't enough," he says. "She's too far in. The master's had a card as well, he must have. He's steering for where they told him." He is crying, and does not seem to know. "Somebody'll have to go and fetch them."

[voss=beaten] Voss sits on the stairs, holding his jaw. "You're too late," he says thickly. "Master'll have had his own card. He'll steer for where he was told to. Light or no light, somebody'd have to go out to them."

It is now a quarter to one.
? graft 1 > Take the boat -> wreck ; rowed=yes ; lamp=yes :: You took the Skerrin boat out with the big lamp going round behind you, and it was the longest half mile you ever rowed. // wreck ; rowed=no ; lamp=yes ; hosp=4 :: You took the Skerrin boat out, and lost an oar, and then the boat. But the light was burning, and they could see what they were about to hit.
> Turn out the village and get lines ashore -> wreck ; rowed=yes ; lamp=yes ; need=gang|crew|cash:100 ; lines=yes :: You turned the whole of Skerrin out of bed, and there were ropes on the shingle before she struck.

# wreck | pic=storm who=voss
The Good Intent goes on at eight minutes past one, not very hard, with a noise like somebody sitting down on a piano.

After that there is no order to it. There is water, and a mast lying down, and faces that come up to the light and go away. They are clerks, and seamstresses, and a man with a cello. They all have their good clothes on. They had been told it was a post with prospects.

You have your hands on the ladder when somebody screams that there is a strongbox in the master's cabin. The master himself has gone off in the only dinghy, by himself, with a lamp. Through the cabin window you can see it: grey steel, an open book stamped on the lid. That is every card for everybody aboard, and the address they were being sent to. It is what you came for. It is about four yards away, and the ship is going down by the head.
> Leave the box. Get the people off -> people ; ship=people ; mercy+2 :: The address of the Reading Room went down in the master's cabin off Skerrin, four yards from your hand. You were holding on to a man with a cello.
> Get the box. There are other people on the ladder -> boxed ; ship=box :: You went for the box. There were other people on the ladder at Skerrin, and you told yourself they could count.
? quick 2 > Do both -> both ; ship=both ; mercy+2 :: You went for the box and for the people, and got both, and you do not know to this day how it was done. // people2 ; ship=late ; mercy+1 :: You tried to have the box and the people too. You got neither altogether.

# people | pic=shingle who=voss
You get them off. All night it goes on, with the rope burning through your hands and the same six feet of black water, over and over again.

[rowed=no] Two are missing when they count at dawn. One is a girl who had been going to be a librarian. You learn her name. It was Constance Bray.

[rowed!=no] Forty-one, says somebody at dawn, and then says it again, louder, so that it will be true. Forty-one.

The strongbox is under nine fathoms. In the net shed they are drying out clerks in fishermen's jerseys. The man with the cello is sitting on an upturned boat, playing something, to see if it still works. It nearly does.

They all want to know where they were going. All that any of them has is the one word on the ticket: HALT.
> See to Keeper Voss -> after

# people2 | pic=shingle who=voss
It is four yards to the cabin. It takes you as long to come back as it does for a mast to fall.

You have a corner of the lid under your arm when the ship rolls and takes it from you. When you come up there are fewer people on the ladder. You get the rest of them. You get most of the rest of them.

Three are missing at dawn. You have had the leisure to learn their names: Constance Bray, Wilfred Noon, and a boy who had given his age as eighteen. The torn page that you came away with has one word on it. HALT.
> See to Keeper Voss -> after

# boxed | pic=shingle who=voss
It is heavier than it looks. You get it ashore on your back. Behind you on the ladder they do count, as it turns out, and they help each other, and they manage quite a lot of it.

Thirty-four, somebody says at dawn. Nobody says it twice.

In the box there are forty-one cards. There is a map of the line with every station on it, and one beyond the last, drawn in by hand. ZERO HALT. Nobody will ever need to be told that you found it. You notice, all the same, that you have begun making out the seven names in a column.
> See to Keeper Voss -> after

# both | pic=shingle who=voss
You had the box on one shoulder and a seamstress on the other. That is all you could ever tell anybody about it.

Forty-one, says somebody at dawn. In the net shed they are drying out clerks in fishermen's jerseys, and the man with the cello is sitting on a boat and playing something, and not one of them can stop laughing.

In the box are their cards, and you give them back, one at a time, into their hands. Under the cards there is a map of the line, with every station on it, and one beyond the last that has been drawn in by hand. ZERO HALT.
> See to Keeper Voss -> after

# after | pic=light who=voss
He is on the shingle in his nightshirt and boots, picking up hats.

[voss=slept] He let the lamp go out. He has lit it again since, now that it is morning. It goes round and round over his head in the full daylight, and does nobody any good at all.

[voss!=slept] "Five," says Voss. "And this'd have been six." He sets the hats down in a row to dry. There are a great many hats.

The village has come down to look at him. They have known for years, you see, in the way villages know a thing. Nobody has picked up a stone yet. They are waiting to see what you do.
> Say he lit the lamp, and that is what will go in the report -> spare ; keeper=stays ; mercy+1 :: You told Skerrin that Keeper Voss had lit the lamp. It was true, or near enough, and it would have to be true every night from now on.
> Say what he did, all of it, and let them decide -> tell ; keeper=gone :: You told Skerrin what its keeper had done, all five of them. They had known it already. They had been waiting years for somebody to go first.
> Give him the names of the drowned, and say nothing at all -> names ; keeper=stays :: You gave Keeper Voss a list of names and told him where to hang it.

# spare | pic=light who=voss
Nobody says anything. After a while an old woman goes over to him with a blanket and puts it round him, quite roughly, as you would a horse.

"You'll want to trim that wick," she says to him. "It smokes."

He does it there and then. The end that he cuts off he gives to you. It is still warm. "That's the one I let go out," says Voss.
> Ask when the boat goes to Port Meridian -> end

# tell | pic=shingle who=voss
They do not touch him. They only turn round, all of them, and stand with their backs to him. It is an old custom, and it is a small island.

He goes on the noon boat. He takes the harpoon, and leaves the photograph. A girl of fourteen named Morwenna is trimming the lamp when you climb up to see to it. She has been wanting to for years, she says. He never did it right. She gives you the old wick, to throw in the sea. You do not.
> Ask when the boat goes to Port Meridian -> end

# names | pic=light who=voss
He reads the list, and then turns it over in case there are more, and there are. You have put in the other five ships, from the post office wall.

It hangs in the lamp room now, in a frame he made for it. They say that he reads it out loud every night at one o'clock, on account of the time, and that nobody passing Skerrin has ever seen a light so clean.

He sent you the old wick, in a tobacco tin. There was no note with it.
> Ask when the boat goes to Port Meridian -> end
T;
