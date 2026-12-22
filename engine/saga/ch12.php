<?php
// The Fourth Column, chapter 12. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 12 | The Fleet Sails | Halcyon Sound | city=12 level=76 act=3 thing=pennant
is: The fleet has been about to sail for eleven years. There are fourteen captains, and each of them has a reason.

# start | pic=fleet who=tarn
There are thirty-one grey ships at Halcyon Sound, with steam up, and grass growing on their mooring ropes.

"We sail on the tide," says the officer at the gate. He says it to everybody. He has said it to his wife, every night, for eleven years, and she still packs his sandwiches.

There is one road in to Zero Halt, and it is the railway, and they turn the lamps off. But there is a back way. If you put a chart beside the map from the end of the line you will see it: the Halt is built on an old sea wall. A ship could lie alongside. A fleet could take off every soul in the place between one tide and the next.

You would think that it might have occurred to a navy. You would think, perhaps, that this was what somebody had paid for.
> Ask for the Commodore -> gate ; need=city:12 :: There were thirty-one ships at Halcyon Sound that had been about to sail for eleven years. You had begun to see what they were for. They were for not coming.

# gate | pic=fleet who=tarn
Commodore Adela Tarn has a cabin like the inside of a drawer. Everything in it is folded. She has her daughter's shoulders, and she looks at you as if you were weather.

[wren=safe] "You're the one who sent her home with nothing," she says. "She writes to me. She writes the way she hits people. I have been told a good deal about you, and some of it was spelled right."

[wren=used] "You had my daughter carry something," she says, "and she came home with her lip cut. She has told me that I am not to mention it. I mention it."

[wren=crossed] "My daughter does not speak of you," she says. "She writes to me every week, and there's a hole in the letters just your size."

[bout=thrown] On the wall is a framed front page: TARN DOWN IN SIX. It is an odd thing for a mother to put up. "She did it to protect me," says the Commodore. "I look at that every morning, before I decide not to do anything."

[bout!=thrown] On the wall is a framed front page, with the ship in it, and the order, and her own name in capitals. "It has been out for a year now," says the Commodore. "Every rating on this station has read it. They still salute. I can't make them stop."

She has four rows of ribbons. She has not taken a ship past the harbour bar since the night when she was told to open fire on one.
> Tell her about Zero Halt, and what a fleet could do there -> captains

# captains | pic=wardroom who=tarn
"There are fourteen captains," says the Commodore. "It needs all of us. That's regulations. And each of us has a card, and none of us has ever said so. I have sat at the head of that table for eleven years. *Do we sail? The glass is low. Do we sail? There's a cough in the engine room.*" She squares off a pencil. "It isn't cowardice. We'd each of us go down with the ship. It is only that nobody could stand to be the one to say *why*."

There is a mess dinner tonight. All fourteen will be at it.

[pell=friend] In your bag is a packet from Miss Pell. She has been through nineteen years of the manifests again, *properly this time*, and there they are, sailing by sailing, in three colours: who stopped which ship, and on what day, and what it had cost.

[pell=covered] There is a telegram in your pocket. FLEET NEVER CLEARED CUSTOMS IN ELEVEN YEARS STOP NOT ONE FORM STOP I WOULD HAVE NOTICED STOP TELL THEM SOMEBODY NOTICED STOP PELL
> Send for something worth drinking, and get one of them to talk first -> dinner ; need=barrel:80 ; give=barrel:80 ; dinner=barrel :: You sent a barrel in to the captains' table at Halcyon Sound. It was the best you had. You have noticed that nobody ever tells the truth on bad drink.
? talk 3 > Stand up at dinner and read them your own card -> dinner ; dinner=card ; mercy+1 :: You stood up at the captains' table at Halcyon Sound and told fourteen strangers the worst thing you had ever done. // silent ; dinner=silent :: You stood up at the captains' table at Halcyon Sound to tell them the worst thing you had ever done, and somebody passed you the salt.
[bout!=thrown wren!=crossed] > Bring in Wren, and let her ask them -> dinner ; dinner=wren :: You brought Wren Tarn in to the captains' table at Halcyon Sound, in her robe. She asked them what they were all so frightened of. She really wanted to know.

# silent | pic=wardroom who=tarn
You can hear the forks. Fourteen people in good uniforms are looking very hard at their peas.

"The glass is low," somebody says at last. "There's a cough in the engine room," says somebody else. And the port comes round to you from the left, and goes away to the right, and you understand how it has been done, every night for eleven years. Nobody had to lift a finger.

You are half way back along the quay when there are steps behind you. It is the smallest captain, the one with the ginger beard, and he has still got his napkin tucked in.

"Mine's a parrot," he says. He is shaking. "It's to do with a parrot. If I say so, will somebody else go next?"
> Take him back in -> dinner

# dinner | pic=wardroom who=tarn
[dinner=barrel] It is about the fourth glass. The oldest of the captains has been telling a story about a storm, and he stops in the middle, puts down his glass with great care, and says, "I left a man behind." Nobody passes the salt.

[dinner=card] You read it out, all three of the full columns, and what you had for breakfast. When you sit down it is so quiet that you can hear the ships. Then the oldest of the captains gets to his feet, slowly, like a gate. "Well, if we're doing that," he says.

[dinner=wren] "Is it all like mine was?" says Wren. "Something you did, and you thought you'd die if they knew? Because they *know*, now, about mine, and I've got to tell you, it's mostly just quieter." There is a long pause. The oldest of the captains gets to his feet. "Young woman," he says, "I left a man behind."

[dinner=silent] "It's about a parrot," says the captain with the ginger beard, in the doorway, very loud. Everybody looks round. Something happens in the oldest captain's face. "Well, I'm damned," he says. "I've been frightened for eleven years, and there was a *parrot*."

After that you could not have stopped them. A debt. A brother. A boy in a lifeboat. A cheque. The one with the best medals never earned them. A captain from the destroyers has a wife in every port, and it turns out it is the same wife, she likes to travel, and he had thought that it sounded bad.

It gets round to the head of the table at about two in the morning.

"I sank the Marigold," says Commodore Tarn. "I had an order. I had a doubt as well. I put the order in the safe, and I have never told a soul about the doubt." She looks along the table at the thirteen faces. "There," she says. "That is all of us. Is there anything else they can do to us?"

They think about it. They are thorough people. There does not seem to be.
> "Then sail." -> order ; fleet=sails :: At two in the morning, at Halcyon Sound, fourteen captains ran out of secrets. You told them to sail.
> "Then don't sail for me. What do you want to do?" -> order2 ; fleet=chose ; mercy+1 :: At two in the morning, at Halcyon Sound, fourteen captains ran out of secrets. You asked them what they wanted to do. The Commodore had to send out for a chart.
> "Then you're no use to them. Or to me. Stay in harbour." -> stay ; fleet=stays :: At two in the morning, at Halcyon Sound, fourteen captains ran out of secrets. You told them to stay where they were. You did not want a navy at the Halt. You wanted to be there first.

# order | pic=fleet who=tarn
They stand up. They were only waiting for somebody to give the word, and you gave it. You are not altogether easy in your mind about how quickly they stood up.

"We sail on the tide," says the officer at the gate. Then he sees the ropes going in, with the grass still on them, and has to hold on to his box.

By sunrise there are thirty-one ships outside the bar. It is seventy miles round to the sea wall, and they mean to lie off it, and wait for a lamp. The Commodore has sent you a pennant, small and grey and rather faded. It is the one you fly to say that you are under way. *Never used,* she writes.
> Follow the trail to Quillon -> end

# order2 | pic=fleet who=tarn
It takes the rest of the night, with the chart held down by cruets. They argue. They bang on the table. Two of the captains have not spoken since the spring of a year that nobody can agree on, and it all comes out, and then that is over too. You fall asleep in a chair. When you wake up somebody has put a flag over you.

"We've voted," says the Commodore. She looks ten years younger, and rather sick. "It was thirteen to one, and the one was only on account of his parrot. We'll take off anybody who wants to come. We won't fire on anybody for any reason. I've put it in writing. It's the first order I ever wrote that I liked."

By sunrise there are thirty-one ships outside the bar. The flag, she tells you, is yours to keep: small and grey, and it means *under way*. It had never been used.
> Follow the trail to Quillon -> end

# stay | pic=wardroom who=tarn
Nobody says anything. One after another they begin folding up their napkins.

"I see," says Commodore Tarn. "Yes. I suppose we've got rather out of the way of being asked." She sees you down to the gate herself. The ropes creak, and the grass has seeds on it.

"We sail on the tide," says the officer.

She gives you a signal pennant, small and grey, that was meant to say *under way*. She has written on the label. *Surplus to requirements.*
> Follow the trail to Quillon -> end
T;
