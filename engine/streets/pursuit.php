<?php
// Running somebody down, by wheel, on foot and with your hands. Written as the chase is: see the top of engine/mods/Chase.php. Here you are the one behind.
return <<<'TXT'
# u_bridge | They have gone for the bridge | mode=car set=bridge
A taxi, their hat in the back window, and the bridge bell already ringing.
> Stay on their bumper | agility 60 | 2 -2 | car:speed
+ You go over the join together, near enough to read the licence plate. It is a rude one.
- The barrier drops between you like a full stop.
> Take the lower road and meet them | IQ 63 | 2 -1
+ You come up out of the underpass and there they are, looking the other way for you.
- The lower road is being mended. The man with the flag is proud of his flag.
> Lean on the horn until something gives | strength 70 | 1 -1
+ A dray pulls over to see who has died. They have to brake for the dray.
- Everybody pulls over, very politely, including the car in front of you.

# u_market | Straight through the stalls | mode=car set=market
Their car goes into the market at one end, and there is a noise like a kitchen falling downstairs.
> Follow the damage | agility 62 | 2 -2 | car:corner
+ They have cleared a lovely road for you. There are only the oranges.
- Oranges, it turns out, are a kind of ice.
> Go round by the fish end | IQ 66 | 2 -1
+ They come out covered in lettuce and find you parked across the way, eating a plum.
- The fish end is where the lorries are.
> Shout which way they went | IQ 80 | 1 -1
+ Forty people point. The forty-first throws a cabbage at their windscreen, out of public spirit.
- Forty people point. It is not the same way.

# u_level | The level crossing | mode=car set=rail
The lights are red, the gates are moving, and they have decided that it does not apply to them.
> It does not apply to you either | guard 56 | 3 -2 | car:pull
+ You leave some paint on the gate. You leave rather more of your nerve.
- You stop. Seventy-one wagons go past. You count them. You have the time.
> Get out and go over the footbridge | agility 64 | 2 -1 | foot
+ You come down the far steps as they are trying to turn round in a farm gate.
- They wave from the other side. It is a small wave.
> Radio ahead from the signal box | IQ 74 | 1 -1
+ The signalman knows the constable at the next one, and the constable knows how to park.
- The signalman wants to see a form.

# u_tram | On the wrong side of a tram | mode=car set=tram
They have put a tram between you and them. You can see their feet, more or less, under it.
> Pass it on the inside | agility 58 | 2 -2 | car:pull
+ There is a lamp post, and there is you, and there is room for both of you.
- There is a lamp post.
> Sit behind it and watch the mirrors | IQ 70 | 1 -1
+ They break left too early. You were waiting for early.
- They go right. The mirror was somebody else's.
> Jump the points | strength 63 | 2 -1 | car:tough
+ You kick the lever going past. The tram goes left. They were going left.
- The lever has not moved since the war, and has no plans.

# u_hill | They are going up | mode=car set=hill
The road goes up the hill in hairpins. Their engine is not enjoying it.
> Keep your foot down and wait for the steam | guard 66 | 2 -1 | car:pull
+ It comes in the fourth bend, white and beautiful, out of the front of their car.
- It comes in the fourth bend, out of the front of yours.
> Cut across the grass | agility 57 | 3 -2 | car:tough
+ You arrive on the road above them, sideways, with some of a hedge.
- It was not grass. It was a pond with ideas.
> Drop back until they relax | IQ 72 | 1 -1
+ They pull in to look at the view. You are part of it.
- They do not relax. They have not relaxed in a year.

# u_quay | The end of the quay | mode=car set=docks
There is no more road. They have not noticed. Then they have.
> Box them against the crane | agility 63 | 2 -2 | car:stop
+ Bumper, crane, bumper. Nobody is going anywhere without a tin opener.
- They reverse better than anybody you have ever met.
> Out, and after them over the crates | agility 68 | 2 -1 | foot
+ They have the start and you have the shoes.
- A crate gives. It is full of clocks. You are there for some time, in a way.
> Get the dockers to close up | IQ 70 | 2 -1
+ You say what the reward is. It is remarkable how a rope can come up out of the ground.
- They ask to see your union card.

# u_roof | Over the roofs | mode=foot set=roofs
A skylight, still swinging. Slates, washing, and their coat-tails going round a chimney.
> Jump where they jumped | agility 58 | 2 -2
+ It is only wide in the middle. You land with a handful of somebody's sheets.
- You land one roof lower, in a pigeon loft. They are very surprised. They have eggs.
> Watch the smoke, and cut the corner | IQ 65 | 2 -1
+ They swerve round a chimney that is lit. You had seen that it was lit.
- There is no roof at the corner. You find that out with one foot.
> Take the drainpipe and beat them down | strength 62 | 2 -1
+ They come out of the front door, breathing hard, straight into good evening.
- The drainpipe comes too.

# u_crowd | Into the crowd | mode=foot set=crowd
The late house is coming out, two thousand people in dark coats, and one of them is yours.
> Look for the one who is not talking | IQ 60 | 2 -1
+ Everybody in the world is saying what they thought of the ending. One of them is not.
- A lot of people were not talking. It was that sort of picture.
> Shoulder straight through | strength 64 | 2 -1
+ They part, complaining. Forty feet on somebody looks round to see why. It is them.
- You are thanked, for your trouble, with an umbrella.
> Get up on the railings | agility 72 | 1 -1
+ One hat is going the other way from all the other hats.
- You can see everything. Unfortunately so can they.

# u_alley | The alley behind the kitchens | mode=foot set=alley
Bins, steam, a cat, and a wall at the end that is not quite too high.
> Over the wall behind them | agility 61 | 2 -2
+ You come down on the far side in time to hold the gate for them.
- There is glass on the top. You put a hand on it, and then you put it somewhere else.
> Throw a bin lid | strength 60 | 2 -1
+ It goes the length of the alley like a coin, and takes the feet from under them.
- It goes the length of the alley and wakes up a chef.
> Listen | IQ 74 | 1 -1
+ One door has just shut quietly. Nobody shuts a kitchen door quietly.
- You listen. You hear the cat.

# u_tunnel | Down into the subway | mode=foot set=junction
Down the steps three at a time, and the barriers clattering, and a train coming in.
> Through the doors as they shut | agility 57 | 3 -2
+ You lose a button, and gain a carriage with them in the next one.
- They look at you through the glass as it moves. So does everybody.
> Pull the big red handle | IQ 68 | 2 -1
+ It stops half in and half out. They climb down, and you are there to give them a hand.
- It is for the lights.
> Take the stairs to the far platform | guard 66 | 1 -1
+ They got on and got straight off again. It is an old one. You were where it ends.
- They got on. They stayed on.

# u_yard | Across the goods yard | mode=foot set=rail
Forty tracks, no lamps, and wagons that move about by themselves with no noise at all.
> Under the couplings after them | agility 59 | 2 -2
+ You come up black from head to foot, and so do they, a yard away.
- Something shunts. You lie quite flat, and think about your life.
> Run along the wagon tops | guard 62 | 2 -1
+ From up there the whole yard is a map, with one small thing running across it.
- They are not all the same height.
> Whistle like a yard bull | IQ 67 | 2 -1
+ They freeze. Everybody freezes, for that whistle. Eleven people come out with their hands up.
- A yard bull whistles back, and wants a word.

# u_wash | Through somebody's washing | mode=foot set=door
In at a front door, down a passage, past a family at supper.
> Say sorry and keep going | agility 65 | 2 -1
+ The grandmother points with her fork. "That way," she says. "And tell them that they have broken my step."
- They would like to know who you are. All nine of them.
> Go round and wait in the yard | IQ 64 | 2 -2
+ The back door opens, and a head comes out to see whether you are there. You are.
- It is a front door sort of house. You stand in the yard with a goat.
> Kick the side door | strength 67 | 2 -1
+ It opens on them, which was not at all what they had it down for.
- It opens outwards.

# b_table | The table goes over | mode=brawl set=door
Glasses, cards, a lamp. They have a bottle by the neck, and it is not to drink.
> Go in under it | guard 58 | 2 -2
+ It breaks on the wall behind you. You have both their wrists before they have finished being surprised.
- It does not break on the wall behind you.
> Hit first | strength 56 | 2 -2
+ It is a good one. They sit down on nothing, and then on the floor.
- They had been hoping that you would.
> Throw the lamp and duck | agility 67 | 1 -1
+ It is dark, and you knew that it was going to be.
- You throw it at the one person in the room who can catch.

# b_stairs | On the stairs | mode=brawl set=door
They have the top step, and you have the one under it, and there are fourteen more under that.
> Take the ankles | agility 60 | 2 -2
+ They come down past you, all of them, one stair at a time.
- They were waiting for that. You go down past yourself.
> Walk up, slowly, taking it | guard 62 | 2 -1
+ Three, on the arms, on the shoulder, on the arms. On the fourth you are at the top.
- It was going well until the banister.
> Ask what they think the landlady will say | IQ 78 | 1 -1
+ They look down at the carpet. That is all you needed.
- "She will say thank you," they tell you, and take another swing.

# b_corner | In the corner | mode=brawl set=alley
There is no more room behind them. That is when people get good at it.
> Crowd them, no room to swing | strength 60 | 2 -1
+ Chest to chest, nobody can hit anybody. You are simply the heavier argument.
- An elbow does not need room.
> Give them a way out, and shut it | IQ 66 | 2 -2
+ You step left. They go left. The door is on the left, and so is your foot.
- You step left. They go right. That was also a way out.
> Cover up and let them tire | guard 63 | 1 -1
+ They have been living on tea and nerves. It lasts about a minute.
- They have been living on steak, by the feel of it.

# b_chair | With a chair | mode=brawl set=door
They have picked up a chair the way lion-tamers do. You are not sure what that makes you.
> Take hold of it and pull | strength 58 | 2 -2
+ They come with it. People never think to let go.
- They let go.
> Pick up the other chair | guard 61 | 1 -1
+ You stand there, two people with chairs, until one of you starts to laugh. It is not you, so you win.
- Theirs is a better chair.
> Wait for the leg to go | IQ 69 | 2 -1
+ It has been mended with string. You had seen the string.
- It is an excellent chair. They do not make them now.

# b_coat | They have you by the coat | mode=brawl set=alley
Nose to nose. They smell of trains and somebody else's soap.
> Leave them holding the coat | agility 58 | 2 -2
+ You step out of it and round behind. They are still arguing with the sleeves.
- One of your arms has other ideas.
> Head down, and through | strength 63 | 2 -1
+ There is a wall there, and they get to it first.
- There is a wall there, and you get to it first.
> Tell them quietly that somebody is waiting up for you | IQ 80 | 1 -1
+ Nobody is. But the hands come off, just for a second, and a second is what you had asked for.
- "Lucky you," they say.

# b_last | One more | mode=brawl set=junction
You are both leaning on things. Somebody in the doorway is taking bets.
> One good one, from the floor | strength 57 | 3 -2
+ You bring it up from somewhere near the river. It is all over before it lands, really.
- You bring it up from somewhere near the river. They are not there any more.
> Let them come to you | guard 60 | 2 -1
+ They come, and there is nothing in it, and you hold them up so that they do not fall.
- They come, and there is something in it.
> Put your hands down and talk | IQ 76 | 2 -2
+ "Are you not tired?" you say. It turns out that they are.
- You put your hands down.
TXT;
