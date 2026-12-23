<?php
// The turnings of a chase, by wheel and on foot. How these are written is explained at the top of engine/mods/Chase.php.
return <<<'TXT'
# c_lights | The lights at the crossing | mode=car set=junction
Red ahead, a milk float to the left, and a siren behind you that has just found its second note.
> Go through on the red | agility 58 | 2 -2 | car:pull
+ Four horns, one hat in the road, and a very clean gap between two lorries. The siren has to stop and apologise its way across.
- The gap was one lorry wide. You come out of it backwards, with them looking at you through the windscreen.
> Take the left, round the float | agility 74 | 1 -1 | car:corner
+ You leave him a wing mirror, and he leaves you a pint. The next street is empty.
- He pulls out as you pull in. Sixty bottles go under your wheels, and you waltz.
> Stop, and let them come past you | IQ 55 | 2 -2
+ You pull in, switch off, and look for your cigarettes. They go by at sixty. It takes them a street and a half to think about it.
- They do not come past. They come alongside, and look in.

# c_market | Straight through the market | mode=car set=market
Wednesday. You had forgotten about Wednesday. There are ninety stalls between you and the river, and most of them are fruit.
> Down the middle, hand on the horn | agility 60 | 2 -1 | car:corner
+ They have all done this before. The stalls fold back like a curtain, and come together again behind you, in front of them.
- You are now wearing an awning. You drive by the light that comes through the stripes.
> Ram the fish cart into their path | strength 57 | 2 -2 | car:tough
+ Nobody has ever driven well on haddock.
- It is bolted down. You find out what else is, going round the end of it on two wheels.
> Turn off before the first stall | agility 78 | 1 -1 | car:stop
+ An archway, a yard, a gate that somebody has very kindly left open. You shut it after you, like a good neighbour.
- It is a yard. It has one way in. You use it twice.

# c_bridge | The lifting bridge | mode=car set=bridge
The bell is going, the barrier is coming down, and the bridge has begun to go up, for a very small boat with a very tall mast.
> Go for it | guard 49 | 3 -2 | car:speed
+ There is a second when nobody is holding the car, and you do not enjoy it. Then there is the other side. On theirs, somebody has thrown down his cap.
- You stop with the front wheels on the river. You back off it carefully, with a constable waving you on.
> Swing down on to the towpath | agility 65 | 2 -1 | car:corner
+ It is one inch wider than you are. They try it. They are two inches wider than you are.
- There is a horse on it, who was there first. You both back up for some distance.
> Pay the bridgeman to bring it down behind you | IQ 80 | 1 -1 | cost:1
+ He takes the money without looking up from his paper, and pulls the big lever with his foot.
- He takes the money. He pulls the wrong lever. They get a lovely smooth road.

# c_tram | Between two trams | mode=car set=tram
One tram coming, one tram going, and between them, for about as long as it takes to say so, a car's width of daylight.
> Take the daylight | agility 54 | 2 -2 | car:pull
+ Sparks down both doors. On either side, for a moment, you see a row of faces with their mouths open, like a choir.
- You are not between them for long. You get out of the end like a pip.
> Tuck in behind the slow one | IQ 71 | 1 -1
+ You trundle along on its blind side for half a mile at the speed of old ladies. They go by on the other side, looking everywhere else.
- It stops. That is what trams do. You had been relying on it for something else.
> Throw something at the overhead wire | strength 60 | 2 -1
+ A jack, a flash, and forty tons of tram settles down across the road for the evening.
- It comes back down. It is still your jack, and now it is in your bonnet.

# c_docks | The quay | mode=car set=docks
The road runs out and the quay starts. Cranes, wet cobbles, a ship being loaded, and, now you look, no road at the other end of it either.
> Up the planks and through the warehouse | agility 63 | 2 -1 | car:tough
+ In at one door and out at the other, with a bale of cotton on the roof. They stop to ask the foreman, and he takes his time.
- The other door is a wall. You turn round in there, by touch, among a great deal of china.
> Lights off, in behind the crates | IQ 68 | 1 -1
+ They go up and down twice. A lamp crosses your bonnet and does not stop. You remember to breathe.
- A dog finds you. It is only pleased to see somebody. It is pleased to see them, as well.
> Get out, leave it running, and go on foot | agility 79 | 1 -1 | foot
+ They surround the car with a great deal of care. You are watching them do it, from a gantry, getting your breath.
- You go over the bonnet, a rope and a sleeping sailor. But you are up, and you are running.

# c_hill | Gallows Hill, going down | mode=car set=hill
It is the steepest street in {city}, it has a bend at the bottom, and your brakes have started to smell like a blacksmith's.
> Take your foot off everything | guard 56 | 2 -2 | car:speed
+ You go round the bend with your eyes shut. When you open them, you seem to be on a different road, and by yourself.
- You take the bend, then a fence, then the washing. You come out dressed as a family of five.
> Nudge the coal lorry's tailgate | strength 62 | 2 -1 | car:tough
+ A ton and a half of best nutty slack goes down the hill behind you, making a noise like applause.
- It nudges you back.
> Turn off into the convent drive | agility 73 | 1 -1 | car:stop
+ A nun closes the gates after you. She does not say one word about it. You find out later that they have taken a vow.
- The drive goes round a fountain and out again. You wave to the sisters, twice.

# c_lane | One car wide | mode=car set=alley
An alley, dustbins on both sides, and a square of street lamp at the end of it. Behind you, the square is filling up with police car.
> Flat out, and mind the bins | agility 66 | 1 -1 | car:speed
+ You hit nine out of ten. They go bouncing back up the alley, like a brass band falling downstairs.
- You hit the tenth. It was the one with something in it.
> Jam the car across it and leg it | strength 76 | 2 -1 | foot car:tough
+ You leave by the window. The car fits that alley like a cork. They will have to go round by the cathedral.
- It goes in at a slant, and they squeeze by with their stomachs held in. You are already running.
> Reverse at them | guard 48 | 3 -2 | car:tough
+ There is a rule in this town that nobody reverses at the police. They have never had to think about it before. They get out of your way while they do.
- They have thought about it before.

# c_level | The level crossing | mode=car set=rail
Gates shut, lamp swinging, and the night goods coming down the line, sixty wagons, in no hurry at all.
> Round the gates | guard 52 | 3 -2 | car:pull
+ You feel it go by in your teeth. Then there are sixty wagons between you, and you count every one.
- The first gate, yes. You sit on the line and look at the lamp getting bigger, and then you go back.
> Run alongside and cross at the next one | agility 62 | 2 -1 | car:speed
+ You and the engine driver look at each other for half a mile. He touches his cap, and lets you have it by a yard.
- The next one is shut as well. It is the same railway.
> Bribe the crossing keeper to say you turned off | IQ 77 | 1 -1 | cost:1
+ "Went that way," you hear him say, in the voice of an honest man. Money well spent.
- "Paid me to say that they went that way," you hear him say. He is an honest man.

# f_roofs | Up the fire escape | mode=foot set=roofs
Six floors of iron stairs, then a wet roof, then nine feet of nothing, then another wet roof. Below you, boots.
> Jump it | agility 56 | 2 -2
+ You land on somebody's tomatoes. Behind you there is a long silence, with a helmet in it.
- You catch the gutter, and the gutter catches you. By the time you are up, so are they.
> Kick the ladder off the wall | strength 63 | 2 -1
+ It goes very slowly, like a drunk being helped into a chair. They will have to use the inside stairs, and it is wash night.
- It has been painted on to the wall by ninety years of landlords.
> Lie flat behind the chimneys | IQ 72 | 1 -1
+ They walk all over that roof. One of them stops, lights a cigarette, and throws the match on your hand. You think about something else.
- It is Mrs Dacre's chimney, and Mrs Dacre is doing kippers. You cough like a sea lion.

# f_cinema | The late picture | mode=foot set=door
The side door of a picture house is open. Inside it is dark, it is full, and on the screen a man with a moustache is also being chased.
> Take a seat and eat somebody's sweets | IQ 70 | 2 -1
+ Their torches go along the rows. The whole house shouts at them to sit down. They are made to pay for tickets.
- The hero turns round and looks straight at you. So does everybody. So do they.
> Straight through, and out behind the screen | agility 69 | 1 -1
+ For a second you are thirty feet tall and in black and white. You get a hand.
- You go through the screen. It is seen, by some, as a comment on the film.
> Shout "Fire" | guard 54 | 2 -2
+ Four hundred people come out by one door, and the law tries to go in by it.
- "Where?" says the usherette. "There," says everyone, pointing at you.

# f_market | Under the stalls | mode=foot set=market
The night market is packing up. There is a tunnel about two feet high all the way down the middle, underneath the tables, and it is mostly legs.
> Crawl for it | agility 74 | 1 -1
+ You come out ninety yards away with a cabbage leaf on your head. They are still lifting tablecloths.
- You crawl for ninety yards and come out at a pair of boots. They are very well polished.
> Put on an apron and shout about herrings | IQ 60 | 2 -2
+ They ask you if you have seen yourself. "Two for a dollar," you say. They buy four.
- They ask you what a herring looks like. It is a fair question, and you do not know the answer.
> Overturn the lot | strength 66 | 2 -1
+ It goes like dominoes, all the way to the church. The night market has a lot to say about it, and says it to the law.
- You overturn one. It has its owner behind it. He overturns you.

# f_bath | The municipal baths | mode=foot set=door
You have gone through a door marked MEN and into a fog. There are pale shapes in it, talking about pensions.
> Take off your coat and join the pensions | IQ 66 | 2 -1
+ They come through in full uniform, steaming gently. One of the shapes asks them to shut the door. You have views on pensions by now.
- You took off your coat. It has your name in it, and one of them is reading it out.
> Go out by the boiler room | labour 68 | 2 -1
+ You turn a wheel as you go by, on principle. Behind you the baths go completely white, and somebody begins to blow a whistle, damply.
- You turn a wheel as you go by. It does your side.
> Straight along the edge at a run | agility 61 | 1 -2
+ There is a sign that says not to. They obey it.
- There is a sign that says not to.

# f_crowd | Closing time | mode=foot set=crowd
Four pubs have put four crowds into one square, and it is not at all sure that it likes itself. You are in the middle, and there is a helmet coming in from each corner.
> Start the fight | strength 64 | 2 -1
+ You hit a man who had been hoping for it since Thursday. After that nobody needs you, and you leave by a gap in it.
- You hit the only one who came with his mother.
> Swap hats with somebody your size | agility 70 | 1 -1
+ They catch you eleven yards away. That is, they catch your hat. He tells them all about it, and at some length.
- He likes the hat he has. It was a present, he says. He shouts it.
> Lead them in a song | IQ 53 | 2 -2
+ Two hundred people with their arms round each other are a wall, and it goes right past the law, singing, with you in the bricks.
- You do not know the second verse. Nobody does. In the quiet you can be heard quite clearly.

# f_sewer | A lid in the road | mode=foot set=alley
The manhole is open, with a little striped tent over it and a workman's tea still hot on a box. It is dark down there. It is not, from the smell of it, empty.
> Down, and pull the lid over | labour 65 | 2 -1
+ The boots go over you one at a time. It is quite peaceful. Something brushes against your leg, and you agree not to mention it.
- You get the lid across, and it says CLANG. It can be heard, you suppose, in the next city.
> Put on the workman's jacket and drink the tea | IQ 67 | 2 -2
+ "Which way?" they say. You think about it, in the way of a man paid by the hour. "Who?" you say.
- "Union card," says one of them. You had not known that they checked.
> Over the tent and away | agility 76 | 1 -1
+ You clear it. The first one does not. There is a noise like a dropped piano, and then a long, long pause, and then a splash.
- You do not quite clear it. You run on, for a while, wearing it.

# f_school | The bishop's garden party | mode=foot set=crowd
You have come over a wall and into a garden party. There is a marquee, a string quartet and a bishop, and everybody has a cup of tea except you.
> Take a cup and talk about the roof fund | IQ 69 | 2 -1
+ You are introduced to a countess, a judge and a chief constable. The chief constable sends his own men away, for walking on the lawn.
- You take the bishop's cup. In the silence a violin stops, one string at a time.
> Through the marquee, not using the door | strength 61 | 2 -2
+ It comes down slowly and beautifully, over the quartet and over four constables. They go on playing, both of them.
- It comes down slowly and beautifully, over you.
> Put something in the collection and ask him nicely | guard 78 | 1 -1 | cost:1
+ "Nobody came this way," says the bishop, who has not told a lie since he was ordained. He seems to have enjoyed it.
- "Render unto Caesar," says the bishop, and points.
TXT;
