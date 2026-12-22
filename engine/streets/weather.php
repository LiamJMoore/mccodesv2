<?php
// LMCodes: street encounters that need a certain sky. How these are written is explained at the top of engine/mods/Streets.php; `wx` is the weather.
return <<<'TXT'
# wx_awning | Everybody under one awning | at=any wx=rain by=day,dusk fig=crowd
Nine people are standing under an awning made for three. Nobody is speaking. The man in the good coat is pressed up against you with his pocket open like a letterbox.
> Post your hand in it | agility 73 | m1.7 h4 | h4 hp-4
+ He apologises to you for the crush. You say not at all.
- Eight people see it. There is nothing else to look at.
> Sell your place to the lady with the hat | 100 | m0.5 x1
+ She pays, and moves in like a tenant. You are wet, and up.
> Wait it out and listen | 100 | x2 h-4
+ By the time it eases you know who is getting divorced, and from which bank.

# wx_gutter | The gutter gives | at=back,market,downtown wx=rain fig=lamp
The rain has washed the whole of the hill down to this one grating, and the grating is full. Something in it is not leaves.
> Roll up your sleeve | 74 | m1.6 | hp-4
+ Coins, a ring, a set of teeth. You put the teeth back.
- It was leaves, and under the leaves it was a rat with a sense of property.
> Pay a boy with a stick | cost:0.3 88 | m1.6 | x1
+ He has done this before. He takes his cut in teeth.
- He has done this before too. You see him go round the corner with it.

# wx_umbrella | Wrong umbrella | at=downtown,strip wx=rain fig=man
A man comes out of a restaurant, takes a black umbrella from a stand of forty black umbrellas, and hurries off. The handle of the one he has left is solid silver. So is the look on the doorman's face.
> Take it with great confidence | IQ 72 | m1.8 h4 | h5 m-0.3
+ "Good night," says the doorman, holding the door of the restaurant you were never in.
- "That will be Judge Harker's," says Judge Harker.
> Run after the man with his umbrella | 100 | m0.6 x1 h-3
+ He gives you a note without breaking step. You never see his face. He never sees the note, which is a large one.

# wx_storm_window | A window goes | at=downtown,market wx=storm fig=window
Thunder. In the middle of it a shop window comes down, all by itself, or so everybody will have to say. The next clap is about four seconds off.
> Be quick between the claps | agility 70 | m2.1 h6 i:any | h7 hp-8
+ In, along the shelf, and out on the thunder. The bell over the door did ring. Nobody will ever know.
- You time it beautifully. The glass does not.
> Stand guard until the owner comes | 100 | m0.7 x1 h-5
+ They come in a nightshirt and gumboots, and they pay you out of the till you were guarding.

# wx_storm_line | A line comes down | at=yard,docks,back wx=storm fig=lamp
A cable has come off its pole and is dancing in the road, spitting. On the far side of it is a delivery van with its doors open and nobody willing to go near it.
> Time the cable and jump | agility 66 | m2.2 h5 | hp-15
+ Over, in, out, over. Your hair will lie down again in a day or so.
- You land on the wrong beat. You can taste your buttons.
> Push it off the road with a plank | strength 74 | m0.9 x2 h-4 | hp-8
+ The street claps. The driver gives you something for the plank.
- Wet planks, it turns out, are not wood in the sense you were hoping.

# wx_fog_line | The blind leading | at=any wx=fog fig=pair
Out of the fog comes a line of eleven people, each with a hand on the shoulder in front. The one at the head has stopped, because they have run out of shoulder. They take you for somebody who knows the way.
> Lead them home, for a coin each | 100 | m0.8 x1 h-3
+ You get ten of them right. The eleventh is asked in for supper by strangers and seems content.
> Lead them, and go along the pockets | agility 71 | m1.9 h5 | h6 hp-6
+ Each of them thinks it was the one behind.
- The one at the back turns out to be a constable who was also lost.

# wx_fog_twin | Somebody your size | at=downtown,back,strip wx=fog fig=man
A shape in the fog says, "You're late," and puts an envelope in your hand. Then it says, "You've lost weight."
> Say nothing and walk | IQ 73 | m1.9 h4 | hp-9
+ Four streets on you open it. Somebody your height was going to have a very good week.
- "Say the word, then," says the shape. You guess. It was not that word.
> Say it has the wrong person | 100 | m0.5 x2
+ A long silence. "Good," it says. "That was the word." It pays you for your honesty and is gone.

# wx_fog_horn | Horn, no ship | at=docks wx=fog fig=boat
A horn, close by, and then a lighter bumps the quay with nobody at the wheel. Its rope trails in the water. The horn sounds again from somewhere else and, by the sound of it, in tears.
> Tie her up and lighten her | strength 71 | m2 h5 | hp-8
+ Tinned salmon. You carry off what you can and leave her properly tied, because there are standards.
- She rolls, you slip, and the quay arrives.
> Shout until he finds you | 100 | m0.7 x1 h-3
+ He comes out of the white in a rowing boat, calling her Margaret. He has some money, and you have earned it.

# wx_snow_tracks | One set of footprints | at=back,downtown,yard wx=snow fig=door
Fresh snow, and one line of footprints in it that goes up to a cellar door. None come back. The feet were small and whatever they carried was heavy.
> Follow them in | guard 70 | m2 h4 i:any | hp-11
+ He is asleep on the coal with his boots off and a sack for a pillow. You leave him the boots.
- He was waiting to see who would follow. So was his brother.
> Sweep them away and knock | 100 | m0.6 x2 h-3
+ A small man looks at the clean snow, and at your broom, and pays you what a broom is worth on a night like this.

# wx_snow_man | A snowman with a good hat | at=any wx=snow by=day,dusk fig=kid
Six children have made a snowman and gone in to tea. It has a carrot, two coals, and a silk hat that cost more than the house behind it.
> Swap hats with it | 79 | m1.3 h3 | m-0.3
+ Yours suits it better. You both look like you mean it.
- They were not at tea. They were behind the wall, with ammunition, and they sell you your own hat back.
> Give it your scarf | 100 | x3 h-6
+ A window opens. A grandmother looks at you as though you might after all come to something.

# wx_snow_coal | The coal that did not come | at=yard,back,market wx=snow fig=cart
The coal cart has stuck on the hill with half a ton on it. The horse has made its decision. The coalman is reasoning with it.
> Put your back into the wheel | strength 76 | m1 x2 h-2 | hp-6
+ It goes up all at once. The horse takes the credit.
- It goes down all at once. You were behind it, for reasons that made sense at the time.
> Sell it off the back, there and then | IQ 72 | m1.6 h3 | h4
+ You start an auction. The coalman, who hates the hill more than he loves his employer, goes halves.
- His employer is the second bidder.

# wx_heat_fight | Too hot for this | at=any wx=heat fig=pair
Two cab drivers have got down to discuss who touched whom. Their shirts are off. Both cabs are standing open, both clocks are running, and a crowd has started to bet.
> Take the bets | IQ 73 | m1.7 h3 | m-0.5 hp-5
+ You hold the money, you call the winner, and you are the only one who does not sweat.
- It is a draw. A crowd in this heat does not care for a draw.
> Step in and buy them both a drink | cost:0.3 100 | m0.9 x2 h-4
+ They cry a bit. Everybody has been awake since Thursday. They drive you nowhere, twice, for nothing, and press money on you.

# wx_heat_hydrant | Somebody's opened the hydrant | at=back,market,yard wx=heat by=day,dusk fig=kid
The whole street is in the water, down to the priest. Their clothes are along the railings in a row, neatly folded, with their watches on top.
> Walk along the railings | agility 72 | m1.8 h5 | h5 hp-5
+ You stroll. You could be somebody choosing a tie.
- The priest is faster than he looks, and he has been waiting for a sinner all week.
> Get in | 100 | x3 h-5 e3
+ For ten minutes nobody in the street owes anybody anything.

# wx_heat_ice | The iceman faints | at=market,strip,downtown wx=heat fig=cart
The iceman has gone down in the road like a dropped coat. Behind him four hundredweight of ice is turning into a puddle at a rate you can hear.
> Get him into the shade | 100 | m0.6 x2 h-4
+ He opens one eye. "Is it all gone?" It is nearly all gone. He pays you with what he would have had to share.
> Drive the cart to the hotel yourself | IQ 75 | m1.7 h4 | h4 m-0.2
+ The kitchen signs for it without looking up. You are out before anybody asks why you are not Alfred.
- Alfred is a favourite in that kitchen. You are not Alfred.

# wx_clear_roof | Up where the washing is | at=back,market wx=clear by=day fig=window
A dry day, and every roof on the street has its sheets out. Behind the third sheet there is a skylight, and the skylight is propped open with a book.
> Go through behind the washing | agility 73 | m1.8 h5 | hp-8 h3
+ You come out again with your coat fuller and the book under your arm. It has a sad ending.
- The wind lifts the sheet. Forty women with pegs in their mouths look at you.
> Take the sheets in for somebody | 100 | m0.5 x1 h-3
+ She did not ask you to. She stands there thinking what you might be after, and tips you to be rid of the question.

# wx_clear_stars | A man with a telescope | at=any wx=clear by=night fig=man
A man on the corner is selling the moon at a coin a look. The queue goes round the block, and he has his back to the box.
> Work the queue for him | 100 | m0.6 x2
+ You tell them to have their coins ready, and to look with the left eye. He says he has never had such an orderly moon.
> Work the box | agility 74 | m1.7 h4 | h5 hp-3
+ He is explaining the seas. You leave by one.
- He turns the telescope round and has a good look at you. "Very small," says he, and calls a constable.

# wx_grey_paint | A grey man on a grey day | at=docks,yard,downtown wx=cloud by=day fig=man
A man in a grey coat is painting a grey wall grey. He has been at the same yard of it since you turned the corner. The ladder goes up past it to a window.
> Ask him what the window is worth | IQ 74 | m1.6 h4 | h4 hp-4
+ "Less for two," he says, and comes down to about the right figure. You hold the ladder and look like the weather.
- "What window?" says he. Behind you somebody else in grey puts down a grey bucket.
> Tell him he has missed a bit | 100 | x2 m0.5
+ He looks. He laughs until he has to sit on the paint. He gives you something for the first laugh in eleven years of this.

# wx_rare_preacher | The end, again | at=any wx=blackfog,redrain,latesun,hollowtide,furnace,fisthail fig=crowd
Look at that sky. A man on a box is telling everybody what it means, and passing round a bucket so that they can leave their money behind where it cannot weigh on them.
> Carry the bucket for him | agility 72 | m2.2 h4 | h5 hp-8
+ Between the front row and the box it gets a good deal lighter. "Blessed are they," he says, looking right at you, "who are quick."
- He may think the world is ending, but he can still count.
> Stand on a box of your own | IQ 70 | m1.9 x2 | x1 m-0.4
+ You say it will all be fine by Tuesday. They like yours better.
- You lose your thread, and then your hat, with the takings in it.

# wx_rare_wonder | Nobody is watching anything else | at=any wx=greenlights,starfall,fishrain,goldwind,glassstorm,whiteout fig=crowd
You will be asked where you were for this. All the shops are open and all the shopkeepers are out in the road, telling each other that they have never seen anything like it.
> Never see anything like it, from behind a counter | agility 74 | m2.1 h5 | h6
+ You were in the tobacconist's. You are sorry to have missed it.
- One tobacconist has seen it before. In ninety-eight, he says, with his hand on your collar.
> Look at it | 100 | x5 h-6 m0.5
+ You look until your neck aches. A stranger gives you half a sandwich and a coin and says they will remember this. So, it seems, will you.
TXT;
