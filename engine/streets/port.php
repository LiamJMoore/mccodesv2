<?php
// The scenes of a lift, a run and a dive. How these are written is explained at the top of engine/mods/PortWork.php.
return <<<'TXT'
# in_wire | The wire | set=in by=fence
Eight feet of fence, three strands along the top, and one place where the grass is worn flat by people with your idea.
> Up and over where the grass is worn | agility 62 | 0 2
+ You leave the fence a thread off your coat, and it leaves you alone.
- A strand sings when you let go of it. It sings for a long time.
> Cut your own hole behind the coal heap | labour 70 | 1 2
+ Six snips, each as loud as a biscuit. You bend it back after you.
- The seventh snip is holding up more fence than you thought.
> Wait for the crane to swing, and go in its noise | IQ 74 | 0 1
+ It groans round like an old man in bed. You are over before it settles.
- It swings the other way tonight. You wait half an hour on your stomach for nothing.

# in_dog | The dog | set=in by=fence
You are astride the fence when you see the dog. It has seen you for some time. It is being very fair about it.
> Give it your supper | IQ 68 | 0 2
+ Ham. It was going to be a long night without it, and now it will be a long night with a friend.
- It eats the ham. Then it tells everybody about the ham.
> Drop down, look at it, and mean it | guard 58 | 0 3
+ It thinks. It remembers something it has to do behind the boiler house.
- You blink. It was waiting for that.
> Along the top of the fence to the roof | agility 60 | 0 2
+ Forty feet of tightrope with a dog for an audience. It follows you underneath, hoping.
- You get most of the way. The last bit you do on tin.

# in_rail | The siding | set=in by=fence
There is a gap where the railway goes in, and a train of empty wagons creaking through it at the speed of a funeral.
> Walk in beside it, on the dark side | agility 66 | 0 2
+ You are the last mourner. Nobody counts the legs.
- The wagons stop. You do not. There you are, going for a stroll in a railway yard.
> Lie down in a wagon and be delivered | IQ 60 | 0 2
+ It carries you to within ten yards of the quay and stops, like a cab.
- It is not empty. It is full of what horses leave. You make a remark.
> Under the couplings and across | strength 58 | 1 2
+ In one side, out the other, and a smear of grease to remember it by.
- It moves off while you are under. You come out fast, and without your hat.

# in_docket | The docket | set=in by=gate
The man on the gate has your money in one pocket. With the other hand he holds out his palm for the docket, because somebody is watching him.
> Show him a laundry list, firmly | IQ 70 | 0 2
+ "Six shirts," he reads, under his breath, and lets you through as if that were a great deal of shirts.
- He reads it aloud before he can stop himself.
> Say you are from the insurers | IQ 58 | 0 1
+ His face falls. Everybody's does. You are waved in like bad news.
- He has been waiting to speak to somebody from the insurers. He has a list as well.
> Pay whoever is watching, too | IQ 88 cost:0.2 | 0 1
+ It turns out he was only watching to see how it was done.
- He takes it, and goes on watching, with more interest.

# in_shift | The night shift | set=in by=gate
Forty men are going in with their caps down and their tins under their arms. Somebody has given you a cap.
> Go in among them | agility 68 | 0 2
+ You are the ninth man in a row of eight. Nobody can be bothered to count again.
- You are in step. Nobody has been in step on this shift since the war.
> Carry the end of something heavy | strength 64 | 0 1
+ No one has ever stopped a man who was carrying the end of something.
- The man on the other end puts it down to ask who you are.
> Keep the foreman talking | IQ 62 | 0 2
+ You ask about his back. The whole shift files past behind him, and so, in the end, do you.
- You ask about his wife. That was last month's question.

# in_office | The dock office | set=in by=gate
There is a new rule. All visitors sign the book. The book has a lamp over it, and a clerk behind it with all night to spend.
> Sign as the last name but one | IQ 66 | 0 2
+ Mr. J. Pargeter has visited twice tonight. He is a very keen man.
- Mr. J. Pargeter is standing behind you.
> Spill the ink | agility 63 | 1 2
+ An evening's work, going everywhere. He does not look up again for some time.
- It goes on your sleeve. For the rest of the night you will be easy to describe.
> Walk past as if you owned the dock | guard 57 | 0 2
+ He half stands up. He sits down again. He will worry about it at breakfast.
- He knows who owns the dock. She is a good deal shorter.

# in_stern | Under the stern | set=in by=water
The hull goes up over you like the side of a street. There is a rope down, and it is there for somebody. It could be you.
> Go up the rope | strength 63 | 0 2
+ Hand over hand, past her name in letters as tall as you are.
- It has a bell on the other end. Somebody thought that was funny, and it is, a bit.
> Up the anchor chain | agility 61 | 0 2
+ Cold links, each the size of a loaf. You come in over the bow like bad weather.
- A foot goes. The chain has a word to say about it, and the hull repeats it.
> Wait for the slops bucket, and see which door | IQ 75 | 0 1
+ A door, a cook, a bucket, and a door left swinging. You have been under worse.
- A door, a cook, a bucket.

# in_launch | The harbour launch | set=in by=water
You are half way over when the harbour launch comes round the end of the mole, with a lamp, in no hurry.
> Ship the oars and lie flat | IQ 66 | 0 2
+ The light goes over you and finds a gull. The gull has nothing to hide.
- The light goes over you, and thinks, and comes back.
> Tie up to a buoy and fish | IQ 72 | 1 2
+ "Any luck?" "None." It is the most honest thing you will say tonight.
- "What with?" they say. You look down at your hands.
> Pull hard for the shadow of the hull | strength 60 | 0 2
+ Twelve strokes, and she closes over you like a door.
- Eleven strokes and a rowlock that wants oil.

# in_steps | The weed steps | set=in by=water
There are stone steps under the quay that nobody uses, because they are green to the ninth one and there is something living on the fourth.
> Go up on hands and knees | agility 67 | 0 2
+ The fourth step lets you by. You do not look at it, and it does not look at you.
- You go up five and down four. The fourth one minds.
> Throw a sack down and walk up it | IQ 73 | 0 1
+ It was a good sack. It dies so that you may be dry.
- The sack slides. It takes you to meet the fourth step.
> Boat your oars under the arch and climb the iron | labour 62 | 0 2
+ Rungs put in by somebody's great-grandfather, for exactly this. He knew what the money was in.
- The third rung stays in your hand, like a present.

# w_kettle | The brazier | set=watch
The watchman has a brazier, a kettle, and a chair with its back to you. The chair is empty.
> Go now, wherever he is | agility 60 | 0 2
+ You are past before the kettle boils. You hear him come back and tell it off.
- He is coming back with the milk. You meet him by the milk.
> Wait until you know | IQ 73 | 0 1
+ He is behind the bales, singing to himself, all of the verses. You go by on the chorus.
- He is behind you, warming his hands. He thinks you have come about the kettle.
> Send your friend to ask him the way | IQ 85 need:mate | 0 1
+ They ask him the way to the fish market, then to the cathedral, then, God help them, how he got into this line of work.
- He tells them the way. It is four words long.

# w_torch | A torch on the deck | set=watch
Somebody is going round with a torch, trying the seals. He does one, writes it down, licks the pencil, and does the next.
> Move when he writes | agility 68 | 0 2
+ Seven seals, seven licks of the pencil, and on the eighth you are on the other side of him.
- He runs out of pencil.
> Get in front of him and be a tarpaulin | guard 61 | 0 3
+ He lifts the torch. He looks straight at you. He writes: "1 tarp., poor."
- He tucks you in.
> Put his lamp out with a thrown bolt | strength 57 | 1 2
+ A crack, a curse, and a man on his knees feeling for the pieces. He will be a while.
- You hit the man. He is much louder than the lamp.

# w_card | The card game | set=watch
Four of the crew are playing cards on a hatch cover. It is your hatch cover, or it is the one next to it.
> Go round by the rail | agility 66 | 0 2
+ Nobody looks up from a hand like that. You see it as you go by, and you almost say something.
- The rail is where they have put the empties.
> Sit down and lose a little to them | IQ 80 cost:0.25 | 0 1
+ You lose with grace, and go to find a drink of water, and are not missed until Thursday.
- You win. Nobody lets you go for a drink of water now.
> Cut the lamp cord | labour 62 | 1 2
+ Dark. Then four voices, each saying that nobody had better move. Nobody does, except you.
- Dark. And then a match, and a hand of cards face up, and all four of them looking at you.

# w_cat | The ship's cat | set=watch
It has walked along beside you since the gangway with its tail straight up. It is delighted with you. It wants to talk about it.
> Pick it up and carry it | agility 74 | 0 1
+ It purrs against your collar like a small motor. You have never been so quiet in your life.
- It does not wish to be carried. It explains this.
> Tread on nothing, look at nothing, walk | guard 64 | 0 2
+ It gets bored a yard before you get caught.
- You do not tread on nothing.
> Shut it in the paint locker | strength 66 | 0 2
+ It finds something in there it likes better than you. You hear the something.
- You shut its opinion in with it, and that comes through the door.

# w_mate | The second mate | set=watch
The second mate is sitting on the very box you came for, with a letter from home, reading it by a cigarette.
> Wait for the end of the letter | IQ 70 | 0 2
+ He folds it, and looks at the water, and goes below to answer it. You feel like a thief, which is reasonable.
- He starts it again from the beginning. He cries a bit. You sneeze.
> Drop something at the other end of the ship | strength 63 | 1 2
+ A shackle, thrown well, comes down on a bell. He goes to see who is on watch. It is him.
- It goes in the sea, politely. He reads on.
> Call his name from the quay | IQ 60 | 0 2
+ "Tom!" There is always a Tom. He leans over the wrong rail for quite some time.
- His name is not Tom. It is the name of the watchman, though.

# w_captain | A pipe in the dark | set=watch
There is a red point of light up on the bridge wing. It brightens, and dims, and brightens. Whoever it is has not moved in ten minutes.
> Cross when it dims | agility 62 | 0 2
+ Four breaths of bad tobacco, and you are across. The fifth is taken looking at an empty deck.
- It does not dim. It has gone out. That is because it has been put down.
> Walk across, whistling, with a bucket | IQ 61 | 0 2
+ No one has ever been suspicious of a man with a bucket.
- "Whose bucket is that?" says the dark.
> Stay under the rail and crawl | strength 72 | 0 1
+ It takes a year. At the end of it you know every rivet, some by name.
- It takes a year, and your knee finds the one loose plate on the ship.

# l_seal | The seal | set=lock
A lead seal on a wire, with a crown on it. Break it, and anybody who looks will know. That may not matter. It may matter in the morning.
> Snap it | strength 76 | 1 2
+ It gives like a tooth. You put it in your pocket, where it goes on being evidence.
- The wire holds and your hand does not. You say one word, and it carries.
> Ease the wire out and put it back after | labour 63 | 0 2
+ It slides out like a splinter. Nobody will ever know, except the person who opens it.
- It comes most of the way. Then the crown falls off and rolls down the deck, for ever.
> Take the door off its hinges instead | IQ 66 | 0 2
+ Four bolts and a door that swings the wrong way. You have always admired people who do not read the instructions.
- The door comes off its hinges. It also comes off you.

# l_padlock | A good padlock | set=lock
It is a serious piece of work, about the weight of a baby. Somebody has oiled it. Somebody loves it.
> Pick it | labour 60 | 0 2
+ One, two, a sulky third, and it falls open in your hand with a sigh.
- The pick stays in it. So now it is a padlock, with a decoration.
> Lever the hasp off the wood | strength 65 | 1 2
+ The padlock is very good. The door it is on is fourteen years old and has been at sea for all of them.
- The wood shrieks. It has been waiting to say that for fourteen years.
> Look for the key where people keep keys | IQ 58 | 0 1
+ On a nail, round the side, under a rag. People are all the same, and you are grateful for it.
- On a nail, round the side, under a rag, is another padlock.

# l_roof | The way in from the top | set=lock
From up here you can see that the door is chained twice. You can also see that nobody has ever thought much about the roof.
> Peel back the tin | strength 61 | 1 2
+ It rolls up like the lid of a sardine can. The sardines are not expecting you.
- It lets go all at once, and hums.
> Undo the vent and go in head first | agility 64 | 0 2
+ It is a tight fit and a short drop, and then it is dark, and it is yours.
- You are in as far as the hips. You stay there and think about your life.
> Work the bolts from the ladder | labour 71 | 0 1
+ Eight of them, finger tight. Whoever loaded this was paid by the hour.
- Seven of them finger tight.

# l_wrong | The door is open already | set=lock
The chain is hanging. The door is open by the width of a hand. You did not do that.
> In, quick, before they come back | agility 60 | 0 3
+ They have been and gone, or been and thought better of it. Either way they held the door for you.
- They have not gone. There is a short talk in the dark, in whispers, all of it bad language.
> Listen first | IQ 74 | 0 1
+ A minute, two. Only the ship, breathing. You go in with your shoulders down.
- A minute, two, and then somebody else's breath, listening back.
> Say "Police" in a tired voice | guard 59 | 1 2
+ Something goes over the far rail in a great hurry. You feel you have done your bit for the harbour.
- "Which precinct?" says a voice. It is not a joke.

# l_number | The numbers have been painted out | set=lock
There are three alike, side by side, and all of the numbers are under fresh grey paint. One of them is the one. You have time for one.
> The one with the wet drip on it | IQ 64 | 0 2
+ Painted last, so painted for a reason. It opens like good news.
- Somebody else has thought of that. It is the painter's, and it has his lunch in it. You start again.
> Rock them, and take the one that shifts | strength 68 | 1 2
+ The first is a wall. The second is a wall. The third moves its weight, like somebody asleep.
- They all shift. They were only standing on each other.
> Scrape a corner with your thumbnail | labour 70 | 0 1
+ A seven under the grey, and you were told a seven.
- A one, or a seven, or a scratch. You do all three doors.

# o_foot | Back along the quay | set=out by=foot
You have it under your coat, and the coat was not made with this in mind. Two hundred yards of lamp posts to go.
> Walk like somebody who has had a drink | IQ 67 | 0 2 | drop:1
+ You sing a little. Everybody on a quay at this hour looks the other way from singing.
- Somebody sings along. He wants to walk with you.
> From shadow to shadow | agility 63 | 0 2 | drop:1
+ Nine lamps, nine good dark places between, and the street at the end of them.
- There is somebody in the seventh already, and it is not big enough for two.
> Through the net loft, and out by the chapel | labour 65 | 1 2 | drop:1
+ You come out among the hymn books, smelling of herring. It has happened here before.
- You put your foot in a net. You put the other in, to help it.

# o_whistle | A whistle | set=out by=foot
One long blast from the gate, and running feet. It may not be about you. It would be a mistake to ask.
> Run | agility 58 | 0 3 | drop:1
+ You have never been so fond of a brewery wall. You put it between you and all of that.
- You run very well, towards them.
> Stand still in the doorway of the chandler's | guard 65 | 0 2
+ They go by near enough to touch. One of them has a stitch. You wish him well.
- The chandler opens the door behind you, to see what the noise is.
> Join in, and run after nobody | IQ 60 | 0 2 | drop:1
+ "That way!" you say, with everybody else, and at the corner you stop to tie your shoe.
- It turns out to be a small party, and they would like your name for the report.

# o_van | The van will not start | set=out by=car
You have it all in the back. You turn the key. It coughs, like an audience.
> Again, with the choke out | labour 65 | 1 2
+ It catches with a bang, and then it runs like a sewing machine. The bang is already somebody else's trouble.
- Again. Again. Lamps come on along the row, one after another, like a cinema.
> Let it roll down the slip and drop the clutch | IQ 69 | 0 2 | drop:1
+ Down the cobbles without a sound, and it fires at the bottom as if it had only been asleep.
- It rolls beautifully. You had forgotten about the brakes.
> Push | strength 62 | 0 2
+ Thirty yards, with your cheek on the cold paint. Then the hill does the rest, and you run after it.
- The harbour constable gives you a hand. He looks through the back window while he is doing it.

# o_gate | The barrier is down | set=out by=car
They have dropped the barrier since you came in. There is a man at each end of it, and one of them is stopping a baker's van.
> Straight up to it, with your hat straight | IQ 62 | 0 2
+ "Lisle Brothers," you say, "and late." He has been shouted at by Lisle Brothers. Up it goes.
- "Lisle Brothers finished at six," he says. He is very sorry to be so well informed.
> Out over the rail lines, lights off | agility 61 | 1 2 | drop:1
+ Sleepers. Every tooth in your head counts them. Then a road.
- You leave something behind on the points, and it was not the car's.
> Through the barrier | strength 58 | 2 3
+ Two pieces of barrier, four new scratches, and a baker who will be telling this for years.
- It is not wood. They have had people like you before.

# o_tail | Something behind you | set=out by=car
Two lamps came out of the dock road after you, and they have taken every corner you have.
> Lose them in the market | agility 63 | 0 2 | drop:1
+ Left, left, through the flower men, left. When you come out there is only you, and some petals.
- The market is shut. You had never noticed that it has gates.
> Pull over and let them go by | IQ 67 | 0 2
+ A doctor. He lifts his hat. You sit there until your hands belong to you again.
- They pull over too.
> Drop your friend at the corner with a story | IQ 78 need:mate | 0 1
+ The lamps stop by them. You see their arms going, in the mirror, telling it very well.
- The lamps do not stop for stories.

# o_low | She sits low | set=out by=boat
With all of that in her there is a hand's breadth between the gunwale and the harbour. The harbour is not quite flat.
> Take it gently, close under the wall | labour 66 | 0 2 | drop:1
+ You bring her home the way you would carry soup.
- A small wave, no harm in it, comes aboard to see what you have.
> Straight across, before it gets up | strength 63 | 1 2 | drop:1 hull:5
+ Wet to the elbow and there in four minutes.
- It gets up while you are in the middle.
> Bail, and let the tide take her | IQ 69 | 0 2
+ It takes her where you wanted, in its own time. You arrive very politely.
- It takes her where it takes everything, which is past the harbour police.

# o_lamp | A lamp on the water | set=out by=boat
"Boat there!" It comes from the dark, a good way off, with a lamp swinging over it.
> Say nothing, and drift | guard 62 | 0 2
+ You are a log. You are thinking what a log thinks. The lamp goes to look at another log.
- You are a log with a boat's name painted on it.
> Answer, cheerfully, in the wrong direction | IQ 65 | 0 2
+ Your voice goes off along the wall and is found there. You are not with it.
- Sound is a strange thing over water. It comes straight back with you in it.
> Pull | strength 60 | 1 2 | drop:1
+ They have a bigger boat and three more men, and none of them has your reasons.
- Something goes over the side to lighten her. It was the wrong something.

# s_slip | Off the slip | set=slip
The chocks are out, the hold is full, and there is an old woman on the next bollard who has been mending the same net since you came.
> Bid her good evening | IQ 70 | 0 2
+ "You never saw me," she says, before you can.
- "Going far?" she says. She has a very carrying voice.
> Wait for her to go in | IQ 78 | 1 1
+ She goes in at the half hour, and the tide has not quite gone with her.
- She does not go in. You lose the half hour, and the first of the tide.
> Slide out with the engine off | strength 63 | 0 2 | hull:4
+ The water takes her without a sound. The old woman does not look up. That is how you know that she knows.
- She slides off the slip on to the one rock.

# s_mole | The end of the mole | set=slip
The customs hut is on the end of the mole, with a lit window, and in the window a man with a telescope and a sandwich.
> Go by during the sandwich | agility 67 | 0 2
+ He is a man who gives a sandwich his attention.
- It was the last bite.
> Go by behind the pilot boat | agility 72 | 0 1
+ You tuck in under her quarter, so close you can hear them talking about somebody's sister.
- She stops to pass the time of day with the man in the window.
> Go by with a lamp up and a wave | IQ 60 | 0 2
+ He waves back with the sandwich.
- He waves back. Then he waves you in.

# s_chain | The harbour chain | set=slip
They have put the chain across tonight. It hangs a foot under the water, from the mole to the fort, and there is a slack place in the middle, if you know.
> Take her over the slack | labour 62 | 0 2 | hull:7
+ A long scrape, that you feel in your own back, and you are over.
- You find where the slack is not.
> Pay the chainman to drop an end | IQ 88 cost:0.3 | 0 1
+ The far end goes down with a sigh. He is counting before it hits the mud.
- He drops it. He drops it from a height.
> Follow the mail boat through | agility 64 | 0 2
+ They drop it for the mail. You are, for forty seconds, a letter.
- They drop it for the mail, and they are very quick to pick it up.

# s_engine | She will not start | set=slip
You try her once. You try her twice. The third time something in there laughs.
> Dry the plugs on your shirt | labour 64 | 0 2
+ She takes it as an apology, and starts.
- It was not the plugs. It is a good shirt, though, or it was.
> Tell her what you think of her | strength 61 | 1 2
+ One kick, in a place you both know about. She starts, and says nothing for the rest of the night.
- You hurt your foot, and the harbour learns two new words.
> Pole her out and let the ebb do it | strength 70 | 0 1
+ The tide has never failed to start in its life.
- The ebb has views of its own on where you are going.

# r_rocks | The Needles, or something like them | set=lane by=shore
White water where there ought to be black. The gap is there. You came through it once by daylight, with somebody else steering.
> Through the gap | agility 62 | 0 2 | hull:10
+ Rock on this side, rock on that side, spray in your teeth, and then all the room in the world.
- She finds the edge of it, and you both feel it.
> Outside them, and quickly | guard 66 | 1 2
+ Ten minutes in the open with your back itching. Nobody.
- Ten minutes in the open. Somebody.
> Drop the lead and creep | labour 71 | 0 1
+ Three fathoms. Two. Two. Three. You breathe out on the last one.
- Three fathoms. Two. One. You back out again, and it takes a long time to be this careful twice.

# r_cottage | A light on the cliff | set=lane by=shore
There is a cottage up there, and a lamp has just gone on in it. It might be a baby. It might be the coastguard, and a telephone.
> Stop, and wait for it to go out | IQ 68 | 0 2
+ It was a baby. It is a long feed, and then it is dark.
- It is the coastguard's baby.
> Close in, right under the drop | agility 61 | 0 2 | hull:8
+ You could reach out and pick the sea pinks. Nobody up there can see their own feet.
- So close that you touch it.
> Put your own light up, like honest people | IQ 64 | 1 2
+ A fisherman, going home, late. You can feel them lose interest.
- Honest people do not go home this way.

# r_cave | Voices in the cave | set=lane by=shore
You were going to wait for the tide in the cave. The cave is taken. There is a lamp in there, and people arguing about halves.
> Go by on the far side, not breathing | agility 66 | 0 2
+ "It was sixty and forty," says the cave, and you leave it to them.
- They stop arguing. That is much worse.
> Hail them, one trade to another | guard 60 | 0 2
+ They give you the time of the patrol, a pull at a bottle, and their view of halves.
- They have been let down by people lately, and are not in the mood for more.
> Run past at full speed | strength 64 | 1 2 | hull:5
+ By the time they have got to the mouth of it, you are weather.
- Your wake goes in and puts their lamp out. They are coming to discuss it.

# r_ferry | The night ferry | set=lane by=traffic
Lit up like a hotel, with a band on it, and it is coming straight down the channel at you with everybody looking out.
> Cross her bows | agility 59 | 0 2 | hull:6
+ A rush of music, a wall of windows, a woman in green with a glass. Then dark, and you on the right side of it.
- She gives you five short blasts. Everyone aboard comes to that side to look.
> Fall in behind her | IQ 70 | 0 1
+ In her wash nobody would see a battleship. You have the last of the band all the way out.
- Her wash has something in it that takes hold of your screw.
> Dowse your lamp until she is by | guard 64 | 0 2
+ You are a hole in the water. The hotel goes by.
- You are a hole in the water, and the pilot boat behind her finds you with its nose.

# r_buoy | The wrong buoy | set=lane by=traffic
There should be a red light here and there is a green one. Either somebody has moved it, or you are not where you think.
> Trust the chart | IQ 66 | 0 2 | hull:8
+ The paint is new and the chart is old, and the chart is right. Somebody wanted a wreck tonight. Not yours.
- The chart is right about most things.
> Trust your nose | labour 65 | 0 2 | hull:6
+ Mud, tar, the gasworks. You could draw the river from it. You go left.
- Mud, tar, mud. More mud. You are in the mud.
> Ask the barge | IQ 74 | 1 1
+ "Same place it always is," says the barge, disgusted. It is a great help.
- The barge would like to know who is asking.

# r_convoy | Grey ships | set=lane by=traffic
The navy is out. Four of them, in line, without a light between them, and somebody on the first one has a lamp and a question.
> Flash back anything at all | IQ 60 | 0 2
+ You send them the first thing in your head. There is a pause. "GOD SAVE HER," they send back, and go on.
- What you have sent them appears to be a surrender.
> Slow down and let them have the sea | agility 72 | 0 1
+ They have it. They take twenty minutes over it.
- They take twenty minutes over it, and a man on the last one takes down your name.
> Cut through the line | guard 57 | 0 3 | hull:6
+ Between the second and the third, with the grey going by on both sides like a street.
- There is a fifth.

# r_swell | A long swell | set=lane by=open
Out here it does not break. It lifts you up, shows you nothing in every direction, and lowers you down again to think about it.
> Run with it | agility 67 | 0 2 | hull:6
+ She goes down the backs of them like a child on a banister.
- One of them is not like the others.
> Head up into it and keep her steady | strength 65 | 0 2 | hull:4
+ An hour of lifting your own weight, and you have gained two miles and an appetite.
- An hour of it, and you have gained an hour.
> Tie down the cargo and trust her | labour 68 | 0 2 | drop:1
+ Nothing shifts. You did that knot properly, and nobody will ever know.
- Something shifts. Then it is not aboard.

# r_whale | Something large | set=lane by=open
It comes up to starboard, twice the length of you, breathes out like a train, and stays there.
> Stop the engine and be small | guard 63 | 0 1
+ An eye the size of a plate has a look at you, and forgives you, and goes down.
- It likes you. You are late.
> Give it room | agility 66 | 0 2
+ You go half a mile round, with your hat off, which is only manners.
- Half a mile round, and into somebody else's half a mile.
> Follow it | IQ 60 | 0 2
+ It knows where the patrol boat is. It does not care for the patrol boat.
- It goes down in deep water. You look round, and there is no land in any of it.

# r_star | No land, no light | set=lane by=open
The compass says one thing. Your stomach says another. The last time you had a mark to steer by was a quarter of an hour ago.
> Believe the compass | IQ 67 | 0 2
+ It has never been drunk, or in love. You go where it says, and there is the coast, looking surprised.
- There is a load of iron on top of the compass. You put it there.
> Steer by the wind on your cheek | agility 63 | 0 2
+ It was on the left when you started. You keep it on the left. It is not science, but nor are you.
- The wind has been going round. So, therefore, have you.
> Heave to and wait for a break | guard 71 | 1 1
+ One star, for a second and a half. It is enough. It is the right one.
- It gets light first.

# p_lamp | "Heave to" | set=patrol
The patrol boat was lying with her lamps out, the way you do. Now they are all on. The voice through the trumpet is enjoying itself.
> Open her up | agility 57 | 0 3 | hull:8
+ You had thirty yards and a head start, and she had to get her anchor in. You will buy her builder a drink.
- She was built for this. You were built for herring.
> Turn in under her, too close for the lamp | guard 60 | 0 2 | hull:6
+ You go down her side near enough to read the plate. By the time she has come round, you are an opinion.
- Too close for the lamp is also too close for the boathook.
> Heave to, and offer them breakfast | IQ 63 cost:0.4 | 0 2
+ It is a long night on a small wage. They remember that they were looking for a bigger boat.
- The new officer does not eat breakfast.

# p_shape | A shape on the water | set=patrol
There is something lying across the way out, low and quiet. A rock, if there had ever been a rock there.
> Stop, and watch it | IQ 72 | 0 2
+ After ten minutes it lights a cigarette. You go home round the other side of the island.
- After ten minutes it sees you watching.
> Send a float down with a lamp on it | labour 68 | 1 1
+ The rock starts its engine and goes after your lamp. You wave to it.
- The rock is not a fool. It goes to where the lamp came from.
> Go straight at it | guard 57 | 0 3 | hull:6
+ They had not thought about what they would do then. There is a good deal of shouting, all of it theirs.
- They had thought about it.

# p_fishers | Among the herring fleet | set=patrol
Forty boats, all lit, all fishing, and the patrol going from one to the next with a list.
> Put a net over and fish | labour 65 | 0 2
+ They count you. You are the forty-first of forty. They blame the list.
- You put your net over somebody else's net.
> Tie up to a friend | IQ 67 | 0 2
+ You do not know him. He looks at your boat, and at them, and throws you a rope. "Cousin," he says.
- He looks at your boat, and at them, and discovers that he has never had any cousins.
> Slip out on the dark side of the last one | agility 62 | 0 2
+ There is always one that goes home early.
- There is always one that they are waiting for.

# p_searchlight | The light on the point | set=patrol
It comes round every nineteen seconds, white and flat, and in between there is all the dark that you could ask for. Nineteen seconds of it.
> Count, and go | agility 64 | 0 2
+ Seventeen. Eighteen. You are behind the rock on eighteen.
- It is every nineteen seconds until somebody up there gets curious.
> Drop the mast, and lie in the trough | guard 68 | 0 1
+ The light walks over the tops of the waves and never looks down.
- It looks down.
> Have your friend row the skiff the other way | strength 77 need:mate | 0 1
+ The light finds the skiff, and stays on it. You can see them from here, taking off their hat to it.
- The light finds the skiff, and then wonders what the skiff came off.

# d_beach | Three flashes | set=land
There should be three flashes from the beach. There are two. Then, after a while, one.
> Go in | guard 61 | 0 2 | drop:1
+ His battery is going. He is very embarrassed about it. Eight men up to their waists take it all ashore in five minutes.
- It is not his battery. It is not his lamp. It is not him.
> Lie off until he does it properly | IQ 72 | 1 1
+ Three. You can almost hear the lamp being shaken.
- He gives up on you, and lights his pipe, and everybody can see that.
> Go in at the next cove, on foot, and look | agility 65 | 0 2
+ You come up behind him. It is him. You get to say "boo".
- You come up behind them.

# d_crane | The night crane | set=land
Your agent has borrowed a crane, and a man to work it who has never worked one, and is about to.
> Send it up in one | strength 62 | 1 2 | drop:2
+ It goes up over the rooftops against the sky, turning slowly, and comes down on the wagon like a hat on a peg.
- It goes up. Later, elsewhere, it comes down.
> Carry it up the steps | strength 69 | 0 2
+ Sixty-one steps. You know, because each of you counted them each time.
- On the forty-fourth step you all meet somebody coming down with a dog.
> Work it yourself | labour 64 | 0 2 | drop:1
+ Three levers. You move the third one as if you were stroking a cat.
- There are four levers.

# d_mud | The tide has gone | set=land
You are where you should be, when you should be. The sea is not. There are sixty yards of mud between you and the money.
> Sledge it over on the boards | strength 65 | 0 2 | drop:1
+ You come ashore the colour of the harbour, and so does everybody. Nobody will ever pick you out.
- One of the boards goes on without you.
> Wait for the water | guard 70 | 1 2
+ It comes back. It always does. It is the only one in this business that you can say that of.
- So does somebody else.
> Call the shrimpers over | IQ 82 cost:0.25 | 0 1
+ They have flat feet and flat boats and no questions. It is done before the kettle.
- They have one question.

# d_party | A wedding on the quay | set=land
There was to be nobody here. There are ninety, and an accordion. They have seen the boat, and they think that you are the uncle.
> Be the uncle | IQ 64 | 0 2
+ You dance with the bride. Your cargo goes ashore behind the cake. You will always wonder how they are.
- The uncle is here. He looks nothing like you.
> Unload on the dark side while they sing | agility 65 | 0 2 | drop:1
+ There are eleven verses, thank God.
- They know one verse.
> Give them a case, and ask them to help | IQ 80 | 0 1 | drop:1
+ Ninety people, one case, four minutes. It is the best gang you ever had.
- They help themselves.

# v_line | The line goes down | set=down
Nine fathoms, says the lead. You can see the first two. After that it is somebody else's country.
> Straight down the line, hand under hand | guard 64 | 0 2
+ Green, then grey, then black, and then your feet touch a steel roof, as gently as a cat.
- Your ears go at six. You hang there until they have finished with you.
> Take a stone in your arms and drop | strength 60 | 0 2
+ It is all over in a breath and a half. You let go of the stone, and it is a shame, you had got used to it.
- You arrive before your stomach.
> Send the lamp down first and look | IQ 72 | 1 1
+ There it is, on its side, with a conger looking out of the door like a landlady.
- The lamp shows you everything between you and it. You could have done without that.

# v_current | It pulls | set=down
Down at the bottom there is a wind. It is made of water, and it would like you to come out to sea with it.
> Go hand over hand along the wreckage | strength 65 | 0 2
+ A rope, a rail, half a ladder. Somebody has left you a path.
- The half a ladder comes away.
> Drift down on to it from up the tide | IQ 66 | 0 2
+ You let go in the right place, and the sea delivers you to the door.
- You let go nearly in the right place.
> Have your friend hold the line from above | guard 80 need:mate | 0 1
+ You can feel them up there at the other end of it, like a hand on your collar.
- They hold on. They hold on a bit late.

# v_door | The door is underneath | set=down
It has come down with the door in the mud. It lies there like a dog that does not want to go to the vet.
> Dig | labour 66 | 1 2
+ You are a cloud of mud with two boots. Then there is a corner, and a hinge.
- The more you dig, the more the sea puts back. It has more time than you.
> Cut in through the side | labour 61 | 0 2
+ A long bright hole. The air comes out of it, tasting of wherever it was packed.
- The saw goes in, and it stays in.
> Find where the rocks have opened it | agility 68 | 0 2
+ There is always a rock. It has done half an hour's work for you, free.
- You find the rock with your shin.

# u_bends | Slowly | set=up
You know that you should go up slowly. Everything in you except the part that knows it would like to go up now.
> Stop, twice, and count | guard 66 | 0 2
+ You count to three hundred and look at your hands. They are quite blue. They are quite yours.
- You count to three hundred, and then you cannot remember what comes next.
> Go up with the bubbles | agility 60 | 1 2 | drop:1
+ Black, grey, green, gold. You come out to the waist, shouting.
- You are quicker than the bubbles. It is not a thing to win.
> Send the load up first, and hang on the line | strength 69 | 0 2 | drop:1
+ It goes up past the light like a great slow fish. You follow it at your leisure.
- The rope comes down again by itself.

# u_boat | Where is the boat | set=up
You come up in the middle of a good deal of sea, with a full net, and there is nothing on it.
> Shout | strength 63 | 0 2
+ "Behind you," says somebody, kindly, about a yard away.
- A gull answers. You have a talk with it.
> Swim for the marker | agility 64 | 0 2 | drop:1
+ Two hundred strokes. At the end there is a barrel, and you have never loved a barrel so much.
- It is a different marker. It marks something they would like people to keep away from.
> Lie on your back and let the net float you | guard 68 | 1 1
+ The stars, the cold, and after a time a shadow with an engine in it. They have brought soup.
- The stars. The cold. The cold.

# u_rivals | Company | set=up
You put your head out, and there are two boats. One of them is yours. The one that is not has a man in it with a boathook, smiling.
> Come up on the far side of your own | agility 63 | 0 2 | drop:1
+ You are in, and the rope is cut, before he has finished smiling.
- He had thought of that. It is why he was smiling.
> Smile back | guard 60 | 0 2 | drop:1
+ You look at each other for a bit. He remembers that he is only here for the mackerel.
- He has more teeth than you.
> Tell him what is still down there | IQ 65 | 0 1
+ He is over the side before you have finished the sentence. It was a very good sentence.
- He would prefer to hear about what is up here.
TXT;
