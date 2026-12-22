<?php
// The Fourth Column, chapter 10. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 10 | Nothing Wrong With Them | Aldervane | city=10 level=58 act=3 thing=chart
is: Inspector Calloway has a sister on a mountain. She is not ill. That has never been the difficulty.

# start | pic=lantern who=calloway
You put it to him at the end of the bar, over the one coffee.

[pulled=cal] "Room forty," you say. "Aldervane. Fees paid." It is the first time you have seen him spill anything.

[pulled!=cal] "Mags says to ask about your sister," you say. It is the first time you have seen him spill anything.

[end=give] "You gave me those books," says Calloway, looking at the coffee going across the bar. "You could have done anything with them, and you gave them to me. I sat here till six in the morning reading them. I was looking for my own name, to see if you'd seen it."

[end!=give] "I've a drawer full of you, I told you once," says Calloway, looking at the coffee going across the bar. "I've often thought I ought to have mentioned the other drawers. The empty ones."

Her name is Edith. Eleven years ago she had something the matter with her lungs, and there was a place in the mountains, and it cost more in a week than he made in a month. Then there was a card. He need only mislay something. The next month there was another card.

"She's been well for nine years," says the Inspector. "They write to me every quarter to say how well she is. I've never been able to work out whether that's good news."

He folds his glasses. "I can't go," he says. "If I'm seen on that train the bill comes in. All of it. Eleven drawers." It is an extraordinary thing to be looked at like that by a policeman.
> Say you will fetch her -> road ; cal=promised :: Inspector Calloway asked you for something, without quite using the words. You said that you would fetch his sister.
> Ask what is in it for you -> road ; cal=bought ; cash=40 :: Inspector Calloway asked you for something, without quite using the words. You asked him what it was worth. He had the money with him, in an envelope, counted.

# road | pic=mountain who=edith
Aldervane sits on top of eleven miles of bends. The rich are driven up in autumn, to be told that there is nothing wrong with them, and driven down again in spring, looking rested. The road is shut to everybody else.

It is snowing. There is a barrier across the road, with a lamp on it, and a guard whose fur hat cost more than your first coat.

If you are to bring somebody down again, in a hurry, it had better be in something that can hold the road.
> Take the best car you have up the mountain -> clinic ; need=city:10+car:3 ; lend=car:3 ; road=car :: You drove up to Aldervane in the snow, in a car that had been built for somebody else to be driven in.
> Go up on the supply sledge, under the potatoes -> clinic ; need=city:10+gym:20|city:10+crimes:15 ; road=sledge :: You went up to Aldervane under eight sacks of potatoes. You have not been able to look at one in the same way since.
? nerve 3 > Check in as a patient -> clinic ; need=city:10 ; road=patient :: You checked in to Aldervane as a patient. They found nothing wrong with you, and it cost you a good deal to hear it. // cure ; need=city:10 ; road=patient ; hosp=12 :: You checked in to Aldervane as a patient, and they found something. They were delighted.

# cure | pic=ward who=edith
It is a real thing, apparently, with a long name. They take you off to be packed in wet sheets. Then they lay you out on a balcony, in the snow, in a row with nine other people, one of whom is a duke.

"Is that a bullet, dear, or is it stress?" says the woman on your other side. She has a rug, a pencil behind her ear and a stack of old menus on her knee. You have seen those eyebrows on a policeman.

"I'm looking for Edith Calloway," you say, as well as you can through a thermometer.

"Then I should think they've cured you," she says.
> Ask her inside, where it is warm -> edith

# clinic | pic=ward who=edith
Room forty has a view of four countries and a door that is not locked.

She is about fifty, in a man's cardigan, at a table by the window. She has her brother's eyebrows. She is doing something with a pencil to a very large stack of old menus, and she does not stop.

"If it's the pills," says Edith Calloway, "put them with the others." There is a geranium in the corner. It is the healthiest you have ever seen.
> Say who sent you -> edith

# edith | pic=ward who=edith
"James sent you," she says. "Well. He took his time." She looks you up and down, and she misses nothing. It evidently runs in the family. "Did he tell you I was ill? He is a dear man, and a perfectly dreadful detective. I've been well since the second winter. I've been *staying*."

She turns over a menu. On the back, in tiny writing, there is a list.

"That's a cabinet minister," says Edith. "He talks in his sleep. That's a shipping line. Everybody comes here in the end, you see, and nobody troubles to lower their voice in front of the poor soul in forty. For nine years I've been keeping a file on the people who keep the files. I've got who pays them, and how much, and what it's called in the accounts." She squares up the edges. "They think that I'm his fourth column. I rather think I'm theirs."

"He thinks you're a prisoner."

"I am. If I walk out of here, they open his drawers, and he goes to jail, where he has put a good many people. So I've sat still. It was the only thing I had to give him." She puts the pencil down. "And now there's you. What is it you were going to do, exactly? Carry me?"
> "What would you like to do?" -> ask ; edith=asked ; mercy+1 :: Edith Calloway wanted to know whether you had been going to carry her. You asked her what she would like to do. It was some time before she could think of the answer.
> "Yes. Get your coat." -> carry ; edith=taken :: Edith Calloway wanted to know whether you had been going to carry her. You said yes, and to get her coat.
> "Stay. You are worth more where you are. Give me the menus." -> stay ; edith=left :: You told Edith Calloway that she was more use where she was. She had thought of that already. She had only hoped that somebody might say something else.

# ask | pic=mountain who=edith
"I'd like to go dancing," says Edith at last. She seems surprised. "I'd like to go somewhere extremely low, and have too much to drink, and be home by three. And then I should like to bring down a government." She has got her boots on already. "They can open James's drawers. I'll write to him tonight and tell him that they're going to. He's a grown man. He can stand up in a court and say what he did. I think it would be the making of him."

She waters the geranium. She takes the menus, all nine years of them, in a hat box.

There are lamps moving about by the barrier. Somebody has counted the patients.
> Go down the mountain -> down

# carry | pic=mountain who=edith
She laughs, but she gets her coat. "Nine years I've been sitting still so as not to be the ruin of him," says Edith, "and along come you with a car." She takes the hat box with the menus in it. She looks back once, from the door, at the four countries.

"He'll go to prison for this, you know," she says. "Did you ask him that? Did he ask you?"

You did not, and he did not. There are lamps moving about by the barrier. Somebody has counted the patients.
> Go down the mountain -> down

# stay | pic=ward who=edith
"Yes," says Edith. "I expect that's right."

She ties up the menus with a bandage and she gives them to you: nine years, a cabinet minister, a shipping line. She comes out as far as the balcony.

"Tell James the food is good," she says. "He worries about the food."

When you look back from the first bend there is one window lit, very high up, and somebody in it, sitting still.
> Tell Calloway -> tellcal

# down | pic=mountain who=edith
It is eleven miles, with the snow coming at you like a crowd. There are three pairs of lamps behind you and there is a barrier in front.

"Left," says Edith, who has been looking at this road from above for eleven years. "Now right. Now I should shut your eyes, if I were you. No, not *you*."
? quick 3 > Drive as she says -> clear ; heat=14 :: You came down Aldervane in the dark at a speed you have never mentioned to anybody, with a middle-aged woman beside you calling out the bends. // ditch ; heat=14 ; hosp=6 ; ditched=yes :: You came down nine of the eleven miles of Aldervane in the dark, and the other two on foot, in a ditch, with Edith Calloway telling you about shipping.
> Slip out quietly instead, on a night when nobody wants you for anything -> clear ; need=cool:1 ; quiet=yes :: You waited for a night when nobody was looking for you, and drove Edith Calloway down off the mountain at eleven miles an hour, with the lamps off.

# ditch | pic=mountain who=edith
"I did say right," says Edith, upside down.

You walk the last of it, in the dark, up to the thighs. She has held on to the hat box. Half way down she begins to laugh, and tells you that this is the most exercise she has had since the old king died. She sings, after that. She knows a surprising number of verses.
> Get her to a train -> clear

# clear | pic=station who=edith
Calloway is on the platform. He had said that he could not be seen on the train. He is not on the train. He has been standing on that platform, it turns out, since Tuesday.

They look at each other. They have the same eyebrows.

"You've got thin," says Edith.

"You've got a hat box," says the Inspector, and that is as far as he can go.

[edith=asked] She tells him what she means to do, there and then, next to the luggage. Every drawer. He listens to it with his hat in his hands. "Yes," says Calloway. "I think I'd sooner. I think I'd sooner, Edie, if it's all the same."

[edith=taken] "They'll open the drawers now," he says to you, over her shoulder. There is nothing in his voice that you could take hold of. "Well. I ought to have asked you what it would cost. I never like to buy a thing without asking." He pays for the tea. It is the exact amount.
> Look at what is in the hat box -> menus ; cal=free

# tellcal | pic=lantern who=calloway
You tell him that she is well. You tell him that the food is good.

"She said that," says Calloway. "About the food." He turns his cup until the handle is pointing at the wall. "She said that when we were children, when there wasn't any."

He puts down the money. It is five cents too much. He looks at it lying there, and leaves it, and goes home.
> Look at what is in the menus -> menus ; cal=broken

# menus | pic=cards who=edith
*Consomme. Trout. A sorbet.* And on the back, in pencil:

| Readg. Rm. a/c, Ministry of Works. Under "Lighthouses, misc."
| Sloane (Undersec.) wishes to PURCHASE. Whole index. Says it is "wasted on criminals."
| Says every citizen should have a card. Says they would feel looked after.

[edith!=left] "That's the one," says Edith. "He was in the next bath. He's got a bill ready to put in front of the house. The National Register. He was terribly pleased with it. He said that nobody would ever be lonely again."

[edith=left] She has underlined it three times. In the margin she has put: *This is the one. Next bath but two. He said that nobody would ever be lonely again.*

So it is for sale, and there is a buyer, and he works in an office with a flag on it.
> Find something respectable to wear to Carrow -> end
T;
