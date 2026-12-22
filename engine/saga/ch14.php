<?php
// The Fourth Column, chapter 14: the last. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 14 | The Fourth Column | Zero Halt | city=14 level=97 act=3 thing=hat
is: It is not on the timetable. The train slows, and the lamps go off.

# start | pic=lantern who=mags
[mags=forgiven] Mags has brushed it. She has steamed the crown over the kettle, and put a new ribbon on. She does it up in brown paper, undoes it to look at it, and does it up again. "Tell him the room's let," she says. "Tell him there's always the settee."

[mags=cool] It is outside your door in the morning, where the plate usually is: a hat, in brown paper. There is no note with it. When you pass her on the stairs she says, "Mind how you go," and she holds on to the banister until you have.

[mags=left] The Lantern has not changed. She does not say anything when you come in. She takes the hat down off its peg, and she puts it on the bar between you, and beside it she puts your old key. "In case it rains," says Mags.

You are to find a man whom you have never met, at a station that is not there, and give him his hat back. After that you will have to decide what happens to about six hundred thousand people. It is as well to have something definite to start with.

There are two ways in. There is the night train, when the lamps go off. And there is what lies underneath.
> Take the last train, to the end -> train ; need=city:14 ; in=train :: You took the last train to the end of the line and past it, with a hat in a parcel on your knees.
> Get off early, and walk the last of it underground -> train ; need=city:14+under:3 ; in=under :: You walked the last miles to Zero Halt through the old bores, under the sea wall, with a hat in a parcel under your arm.

# train | pic=halt who=nobody
[in=train] It slows. The lamps go off, one carriage at a time, coming towards you. All round you in the dark there is a sound of people quietly standing up. When the lamps come on again there are nine seats empty, and you are on a platform, watching the red light go away.

[in=under] You come up by an iron ladder through a hatch marked LOST PROPERTY. There is a platform, and a train just pulling out of it, with its lamps coming on again one carriage at a time. There are nine people standing there with their cases, looking at the place where it was.

It is very clean. There is a sea wall and a long low building with one window lit. There is a clock. It is eleven minutes fast.

[fleet!=stays] A long way out on the black water there is a light, and then there are thirty-one.

A porter comes along with a lamp. He has a kind, vague face and nothing written on his cap. "Are we ready?" he says to the nine of them. They seem to be. He gives them each a cup of tea. And there you see it, better than in anything Sloane ever said: they are relieved. Whatever it was, it has happened now. Somebody has got the matter in hand.

"You're not on my list," he says to you.

You show him the hat.

"Oh, thank goodness," says the porter.
> Go in where the light is -> room

# room | pic=reading who=lark
It is bigger inside than it was outside. The drawers go up into the dark, with ladders on rails. Hundreds of green lamps stand in rows, on hundreds of desks, and nearly all of the lamps are out. There is a smell of tea and warm dust.

He is right at the end, under the one lamp that is still lit, writing. He puts up a hand, without looking, to say that he will only be a moment. He finishes the line. He blots it.

You had made him older. He is a thin man, not yet fifty, with ink on his nose. His chair has wheels on it, and there is a rug over his knees.

"It was the left lung," says Emmett Lark. "The alley. It never came up again. I can do about forty yards." Then he sees what you have got. He gets the string undone, and holds the thing by the brim, and turns it round once, and round again. You have seen somebody else do that.

"She's put a new ribbon on it," says Lark.

He does not say anything more for a while, and you look at the drawers.
> Ask him what they asked him in the alley -> alley :: You gave Emmett Lark his hat, and asked him the question that everybody had been wondering about since before you came: what was it that they asked him, in that alley?

# alley | pic=reading who=lark
"What I thought," says Lark. "That was all. A man in good gloves said, *They'd like to know what you think.* And I ran away, thirty yards, and fell over. I'd waited all my life for somebody to ask me that. I thought it must be a trap." He smiles at you. "It was, of course. But it was a sincere one."

There were nine Readers in this room when he came. They were tired. Nobody had ever owned it, he says. Everybody had thought that it was somebody else. There was a founder's chair, and the dust on that was an inch thick. One writes a card because one had a card. When the last of the others left, in the spring four years ago, he waited for whoever it was to come and tell him to stop.

"And nobody came. So I thought, I'll stop, then. And the *post* came. Two sacks a night." He waves a thin hand at the dark. "They write in, you know. We don't even ask them any more. *Dear Sirs, I have done something, and I wonder whether you would like to hear.* What was I to do? I answered them."

So he had put it all up for sale, and let it be known where. He had put in the card with the breakfast on it. He sat up in a gallery behind a curtain to see who came.

[lot=self,sold] "I did bid for you," he says. "I'm sorry. I'm told it's the done thing."

"I wanted somebody with some wind," says Emmett Lark.
> Ask him what he thinks -> think ; asked_lark=yes ; mercy+1 :: You asked Emmett Lark what he thought. He had to put the rug straight before he could answer.
> Tell him it is over, and to get his coat -> think ; asked_lark=no :: You told Emmett Lark that it was over. He said that he had very much hoped it might be.

# think | pic=reading who=lark
[asked_lark=yes] "I think it's a letter box," says Lark slowly. "I think that's all it ever was. Six hundred thousand people have got something the matter that they can't say to anybody they know. And somebody put up a box. The wickedness is all in what came back." He is out of breath. "I've been working on that for six years," he says. "Thank you."

[asked_lark=no] "It isn't, you see," says Lark. "That's what I found. You can lock the door, and they push it underneath."

There is a noise at the end of the room. It is somebody trying to wipe their feet without being heard.

[pardon=signed] It is Perrin Sloane, with his notebook, and behind him are eleven policemen and a man from the Office of Works with a tape measure. "You gave such good directions," he says. He has stopped, and is looking up at the drawers, and up. His face is perfectly open, like a child's in a cathedral. "*Oh*," says Sloane.

[pardon!=signed] It is Perrin Sloane, by himself, with his shoes in his hand. He has come over the sea wall. "I had to see it," he says. "I haven't brought anyone." He is looking up at the drawers, and up. His face is perfectly open, like a child's in a cathedral.

[cal=free] Behind him in the door is somebody in a brown hat, with a woman in a man's cardigan. "I've just come from telling them about the drawers," says Calloway. "I'm suspended. It's a lovely feeling. I thought I'd come and see what it was all for."

[cal=broken] Behind him in the door is somebody in a brown hat. Calloway has not got a badge on. "They sent me a card," he says. "It said that I need only bring him." He looks as though he has been awake for a year.

"There's a train back at ten to four," says Lark. "It's the last one. I've put the clock fast, so that people don't miss it." He takes the green shade off the lamp. It is much too bright. You can see all of it now, six hundred thousand cards, all of the shoes and the letters and the names. "I can't do it," he says. "I've read them all. I know what every one of them would want, and it isn't the same thing. You've got the key. *You* say."
> Say it -> end_choice

# end_choice | pic=drawers who=lark
You think of Mags looking at your shoes. You think of a shop at two in the morning, and a girl on the ropes. There was a fire somebody had put together out of eleven kindnesses, and a harbour with grass on the ropes. You think about an old man with chalk on his eyebrows, who only wanted to know who was cold.

They are all looking at you. It has gone very quiet. You realise you have been carrying a box of matches since Harrow Cross.
> Burn it -> ashes ; ending=ashes :: At Zero Halt they asked you what to do with six hundred thousand secrets. You struck a match.
[folio=forged,given] > Send it all back: every card to the one it is about -> morning ; ending=morning :: At Zero Halt they asked you what to do with six hundred thousand secrets. You had a key, and Finch, and a great many envelopes. You gave them back.
[quire=forgiven,public mercy>8] > Turn it round: ask the fourth question, and mean it -> coats ; ending=coats :: At Zero Halt they asked you what to do with six hundred thousand secrets. You remembered what an old man had told you. It ran perfectly well in the other direction.
[fleet=sails,chose] > Leave the drawers. Get the people out, tonight, by sea -> ferry ; ending=ferry :: At Zero Halt they asked you what to do with six hundred thousand secrets. You said that you would sooner have the people. You lit a lamp on the sea wall.
[pardon!=torn] > Give it to Sloane. Somebody ought to knock -> register ; ending=register :: At Zero Halt they asked you what to do with six hundred thousand secrets. You gave them to a man who meant well.
> Sit down. Put the shade back on the lamp -> chair ; ending=chair :: At Zero Halt they asked you what to do with six hundred thousand secrets. You sat down at the desk. You only meant to look something up.

# ashes | pic=end_ashes who=lark
Paper that dry does not burn so much as leave. There is a great soft sound like everybody breathing out. The drawers go up from the bottom, and the brass handles drop off one by one, and roll about on the floor.

[quire=forgiven] You think of Dr Quire, and that it was the kindest thing that anybody ever made. You think that it may have been.

You carry Lark out on your back. It is a good deal more than forty yards. The porter brings the cat. Sloane has to be led away by the hand, and he keeps on looking back, saying, "But who'll *know*?"

[pit!=men] Somewhere in there are the names of people nobody will ever trace now. You have some, in your own writing. It will have to do.

On the ten to four nobody says much. In the grey light people are looking out of the windows of fourteen towns, at a smear of smoke down on the edge of the sky. By breakfast there is nothing on the mat. By the end of the week they have begun to understand that there is not going to be.

You would think there would be dancing. It is quieter than that. In Vesper an old man leaves his door on the latch, on purpose, to see what will happen. A woman tells her husband something over the washing up. "Oh, that," he says. "I know about that."

No one is ever going to find out who did it. You had a card once that could have told them.
> Take Emmett Lark home -> hat

# morning | pic=end_morning who=lark
It takes nineteen days. Finch does the envelopes with both hands. Lark reads out the names from his chair, and he has something to say about each of them, and it is always kind.

[press=took] You set the covering note yourself, on the little flat press from Cinderford, in ten point.
[press=lost] The night desk at the *Courier* sets the covering note. Nib Osgood does it herself, and for once in her life she does not print it as well.

| This is yours. There is no copy.
| Nobody will write to you again.
| We are sorry.

They all go out by the one post. It is known for ever after, on the line, as the Grey Morning. The postmen say that you never heard such a silence. Six hundred thousand people stood in their halls in their stockinged feet, and read the worst thing that anybody knew about them, and it was four lines long.

There is trouble, of course. There are eleven hundred divorces, some duels, and a run on suitcases. Two judges resign and one goes into a monastery. A few people write in to complain that there has been some mistake, and that they are sure they used to be much worse.

And there is a thing nobody had reckoned on. You start to see them, in the frames of mirrors, in hat bands, pinned over the bar. People have kept them. They have crossed things out. In the fourth column, in all sorts of handwriting, they have begun putting in the answers for themselves.
> Take Emmett Lark home -> hat

# coats | pic=end_coats who=quire
"It ran perfectly well in the other direction," you say.

Nobody speaks. Then Lark says, "The first three columns would have to go." He has already got hold of the scissors.

It takes a year to do it. The desks are full again. Miss Pell would not hear of anybody else doing the post. Edith Calloway does the ministries, and she is feared. Two hundred and twelve clerks from Slagworth come up in a body to ask for their old jobs back, at union rates, by a window. Ida Marsh has seen to the window.

[pell=burned] It took you a month to find Miss Pell, and an afternoon to say what you had to. She heard you out. She stamped it.

[quire=forgiven] Dr Quire, who is eighty-eight, goes round and round among the desks in his chalky gown, and he touches things. *A man in Cinderford is cold,* says a card. *A coat in Highmere,* says another. He puts one on top of the other. He has to sit down.

There are three rules, painted on the wall. NOBODY IS OBLIGED. ASK FIRST. BURN AFTER. Perrin Sloane has got a desk by the door, on probation. He goes out himself in the evenings, to knock.

It will go wrong again. Lark says so, quite cheerfully, and you think so too. It is made of people. Some day someone clever will look at those drawers and have an idea. So you have the whole story written down, all fourteen chapters of it, with nothing left out, and you leave it on the desk where the new ones will have to move it before they can sit down.
> Take Emmett Lark home, for his holidays -> hat

# ferry | pic=end_ferry who=tarn
You take the shade off the lamp and you carry it out along the sea wall. You swing it. And out on the black water thirty-one ships, one after another, answer.

[fleet=chose] They come in like people coming downstairs. There is no gun uncovered on any of them. The Commodore is standing in the bows of the first boat with nothing in her hands.

[fleet=sails] They come in as they were told to, in a line, very fine. The Commodore is standing in the bows of the first boat.

It takes until the tide turns: the nine off the train, and the nine from the night before, and everybody back through all the nights, coming out of long low sheds along the wall with cases in their hands. There are four thousand of them. Half have to be asked twice. "But we haven't been told," they say. And Wren Tarn, in her robe, goes along the line and says, "I'm telling you, then. Come *on*. There's soup."

You never do settle the drawers. When you look round from the boat the one window is still lit. Sloane is in there, or the porter, or whoever comes next. The post will come in tonight, two sacks. You have left the head on the thing, and taken away everybody it was going to eat.

"Somebody will have to go back," says Lark, beside you, with his hat on. The wind is getting under the brim.

"Yes," you say. "But not hungry."

Four thousand people are looking over the rail at a town with its lights on. Somebody has started playing the cello.
> Take Emmett Lark home -> hat

# register | pic=end_register who=sloane
"I'll look after it," says Sloane. There are tears in his eyes. "I do promise."

He does, too. It is all moved to Carrow by the spring, to a new building with a great many windows. There are nice young women on the desk. They have a leaflet. Everybody in the country gets a card, and it is a cheerful yellow, and the fourth column is headed HOW CAN WE HELP?

[cal=free] Calloway puts in for a copy of his own file and reads it on a bench. "It's all here," he says. "They've been very fair." He folds it. "I'd rather have been arrested."

And they do help. You must not leave that out, when you tell it. An old woman in Cinderford has a fall, and there is a knock on the door within the hour. A child gets some shoes. When you see the notices about it they are all quite true.

You were pardoned, or thanked. You are asked to things. There comes a morning in your second winter when a yellow card is lying on the mat. It is beautifully printed, and it was not typed by anybody.

| Good morning! We notice that you have been a little quiet.
| We have taken the liberty of rearranging your Thursday.

You turn it over. It has got what you had for breakfast. It suggests something with more fruit.
> Take Emmett Lark home, while nobody is looking -> hat

# chair | pic=end_chair who=lark
You only mean to look something up.

[answer=yes] There is a desk with a lamp on it. You said yes to it once, in ten point, in a back room in Cinderford, and you told yourself that it was bait. You sit down, and the chair has been set for somebody of your height.

[answer!=yes] There is a desk with a lamp on it. You never did say yes. You are not saying it now. You are only sitting down, because you have been on your feet since Harrow Cross.

They go off for the ten to four. Lark wants to say something, at the door. He holds on to it with one hand, and he looks at you, and in the end he only lifts his hat. You listen to the train. It is really very peaceful.

There are two sacks. The first letter is from a woman in Saltgate who has done something, and wonders whether you would like to hear. You would. It turns out that it is the only thing in the world that you would like. You will be better at it than they were. You will be so careful. You would never ask anybody for anything but something quite small, and only so that some much worse thing should not happen, which you can see from here, and which they can't.

By the spring you know everyone's name. They would be so surprised, you think, to learn how fond of them you are.

Some time in the autumn a name comes up from the harbour branch. Off the last train, says the card, in a hand that you do not know. *Shoes tell you nothing. Hands steady.* You take up your pen. You find that you are smiling. You wonder what they had for breakfast.
> See Emmett Lark to his train, before you begin -> hat

# hat | pic=end_hat who=lark
[ending!=chair] It is raining at Harrow Cross, in the thorough way that it does. The last train puts the two of you down at a quarter to one. The only light on the street belongs to a bar.

[ending=chair] You hear about it afterwards. You hear about everything. At Harrow Cross, in the rain, the last train put down a thin man with a stick, at a quarter to one, by himself.

It is forty yards from the station to the Lantern. He does them one at a time.

[mags=forgiven] She is standing in the door. She must have been standing there every night. Mags looks at his shoes, and then she looks at his hands, and after that she gives up, and just looks at him.

[mags=cool,left] There is somebody behind the bar, wiping a glass. She looks up. She looks at his shoes, out of habit. The glass goes on the floor. It is the first one she has broken in twenty-eight years, and she does not seem to have heard it.

"You've let my room," says Emmett Lark.

"You've lost weight," says Mags.

[ending!=chair] It does not seem to have much to do with you. You go up the two flights of stairs that creak on every step. There is a bed there, and a basin, and a view of a wall. By the door there is a peg with nothing on it. You look at it for a while, and then you hang up your own.
[ending=chair] It does not seem to have much to do with you. You note down the time, and what each of them said. By the door in the upstairs room there will be a peg with nothing on it. You make out a card for the peg.
> Close the book -> end
T;
