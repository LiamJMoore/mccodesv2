<?php
// What happens on a job done properly (engine/mods/CaperScene.php). Words, not code:
//   = a trade, or `any` for scenes that suit them all
//   @ A way in    | stat | points on the chance | percent more pay | what trouble looks like: drop, seen or hurt | when it works | when it does not
//   # A moment, its text on the lines under it, `fig` what stands there (engine/mods/StreetsArt.php), and
//   > two ways through it, written like a way in. The first is the bold one.
return <<<'BOOK'
= touch
@ Walk close behind | agility | -4 | 7 | seen | You are a coat among coats. | They stop. You do not, quite.
@ Hold the door for them | IQ | 0 | 4 | seen | Thank you, they say, and they mean it. | They hold it for you instead. Now you are in front.
@ Wait for the crush | agility | 6 | 0 | drop | The crowd does half the work. It always asks for less than half. | The crowd takes you the wrong way.
# The other hand
There is a second purse, and it is the one with weight in it. It is also the one with an arm through the strap.
fig woman
> Go for the second purse | agility | -8 | 10 | seen | Two purses. The arm still has its strap. | She looks at your hand, then at you, then at your hand.
> Be happy with the first | agility | 8 | 0 | drop | One is a living. | You count it as you walk, and the wind takes an interest.
# A boy is watching
He is about nine, he has a toffee apple, and he has seen all of it.
fig kid
> Wink, and carry on | IQ | -5 | 8 | seen | He winks back. The trade has a future. | He has a very good pair of lungs.
> Drop him a coin and drift | IQ | 7 | 0 | drop | He bites it. Then he looks the other way, for years. | It rolls. You both go after it. So does everything else you had.
# Gloves
The clasp is stiff. It could be done with the gloves off, by somebody in a hurry.
fig nobody
> Gloves off | agility | -7 | 10 | seen | It opens like a rumour. | You leave a very clear thumb on something shiny.
> Patience | agility | 7 | 0 | hurt | Forty seconds. You age a year for each. | The clasp shuts. On you.
# The whistle
Far end of the platform: a whistle. It could be a train. It could be a sergeant.
fig lamp
> It is a train | guard | -6 | 9 | seen | It is a train. | It was not a train.
> Act as if it is not | guard | 7 | 0 | drop | You read a timetable for a while. It is a good timetable. | You put it all down on a bench and stand next to somebody else.
# Somebody else is working
Same crowd, same coats, quicker hands than yours. They nod.
fig man
> Work ahead of them | agility | -7 | 10 | seen | You leave them the umbrellas. | You both reach for the same watch, and shake hands.
> Ask to split it | IQ | 7 | 0 | drop | Professional courtesy, and they know which coats are empty. | They split it. They have a generous view of half.
# It is chained
The watch comes out of the pocket. So does the chain, and it goes on coming.
fig nobody
> Keep pulling | strength | -6 | 9 | seen | There was a compass on the end. You will never be lost again. | There was a waistcoat on the end, with a man in it.
> Unhook it | agility | 6 | 0 | drop | A little twist to the left. Your grandmother could do it, and did. | You keep the chain. The watch goes back to its owner.

= talk
@ As somebody important | IQ | -6 | 9 | seen | Nobody has ever asked for papers from a hat like that. | They ask for papers.
@ As somebody lost | IQ | 1 | 4 | seen | People will tell a lost person anything. | They walk you all the way back to the station.
@ As the man about the drains | labour | 5 | 1 | hurt | Nobody follows a man to the drains. | There is, it turns out, something wrong with the drains.
# A question you did not prepare
They ask after your brother. You were not aware of having one.
fig man
> Give him a career | IQ | -7 | 10 | seen | By the time you finish he is a bishop, and they are proud to know you. | They went to school with him.
> Say you do not speak of him | IQ | 7 | 0 | drop | A hand on the shoulder. A drink. The subject is closed, and so is the drawer. | You are so moved you leave the envelope on the table.
# They want to think about it
They have the pen in their hand. They have put it down again.
fig woman
> Start to leave | guard | -5 | 8 | drop | You have your hat on when they call you back. The price has gone up, and they pay it. | They let you.
> Order another coffee | IQ | 6 | 0 | seen | Nobody has ever said no on a third coffee. | The waiter knows you. He says so.
# The quiet one
There is somebody by the window who has not laughed at anything yet.
fig window
> Play to them | IQ | -8 | 10 | seen | One corner of the mouth. The rest of the room pays for it. | They are from the insurers.
> Turn your chair a little | guard | 7 | 0 | drop | What cannot see cannot say. | You talk to the wall for some time, and the good part goes to the door.
# A better offer
A second mark has been listening, and is getting out a bigger wallet.
fig man
> Run them both | IQ | -9 | 11 | seen | They bid against each other. You very nearly feel something. | They compare notes. They are cousins.
> One thing at a time | IQ | 8 | 0 | drop | The second one gives you a card. You keep it. | The first one feels neglected, and takes some of it back.
# Their lawyer is here
He came about something else. He is staying.
fig man
> Ask for his advice | IQ | -7 | 10 | seen | He gives it. He sends them the bill. | He asks which firm you are with, and then spells it.
> Lower the sum | guard | 7 | 0 | drop | Below a certain figure a lawyer cannot hear. | He gets you down again. He is good at it.
# The band stops
In the quiet, everybody can hear the number you have just said.
fig crowd
> Say it again, louder | guard | -6 | 9 | seen | Now it is an auction. | Somebody writes it down, and puts the time next to it.
> Laugh, and wait | IQ | 6 | 0 | drop | The band comes back in. Nobody is sure what they heard. | You laugh for too long. They round it down.

= locks
@ The skylight | agility | -5 | 8 | hurt | You come down with the rain. | The putty gives, and then the shelf below it.
@ The lock itself | labour | 0 | 4 | seen | Five pins, and an apology for a sixth. | It clicks, but it clicks out loud.
@ The night porter | IQ | 4 | 1 | seen | He has not sat down since six. You bring him a chair. | He has a list. You are not on it.
# A second door
Behind the first one is a newer one. Somebody has been robbed before, and learned.
fig door
> Take it off its hinges | strength | -6 | 9 | hurt | They put the money into the lock. They always do. | It comes off. It comes off onto you.
> Listen to it | labour | 6 | 0 | drop | It tells you everything, in the end. | It tells you to hurry. You leave a bag behind.
# Footsteps
Overhead, slow, in slippers. They stop.
fig window
> Keep working | agility | -7 | 10 | seen | They were for the kettle. | They were for you.
> Stand quite still | guard | 7 | 0 | hurt | You learn what is written on every tin in the pantry. | Your foot goes to sleep. The rest of you follows it down the steps.
# The good drawer
It is a desk like any other, except that the bottom drawer is a dummy.
fig crate
> Find the real one | IQ | -6 | 9 | seen | It is behind the clock. The clock is worth having too. | It rings.
> Take what is on top | agility | 8 | 0 | drop | Pens, stamps, and an envelope that nobody will report. | The inkwell was full. Now the envelope is.
# The dial
Four numbers. People use birthdays. This one has a wife, three children and a dog.
fig nobody
> The dog | IQ | -8 | 10 | seen | It was always going to be the dog. | It was the wife. There is a bell for people who guess the dog.
> Feel for it | labour | 5 | 1 | drop | Three tumblers, one breath, and there it is. | You get it. It takes so long you can carry only half.
# The canary
It sees you. It has a great deal to say about it.
fig window
> Cover the cage | agility | -5 | 8 | seen | Night falls. It believes you. | You cover the lamp as well, by mistake, and it is not that sort of lamp.
> Whistle back | IQ | 6 | 0 | drop | A duet. The house turns over and sleeps on. | It is a long song. You leave out two rooms.
# Wet paint
The whole landing, this afternoon, in cream.
fig door
> Along the banister | agility | -7 | 10 | hurt | You arrive at the bottom before your hat. | You arrive at the bottom before the bottom was ready.
> Shoes in your hand | labour | 7 | 0 | drop | You leave a smaller sort of footprint. It will puzzle them for years. | Shoes in one hand, half the silver in the other, and only two hands.

= wheels
@ Drive it out the front | guard | -6 | 9 | seen | A wave from the man at the gate. You wave back. | The man at the gate is the owner.
@ Push it as far as the corner | strength | 1 | 4 | hurt | It is heavier than it looks, and it looks heavy. | It rolls. You were in front of it.
@ In overalls, with a clipboard | labour | 5 | 1 | seen | You give somebody a receipt. | They have a question about the clipboard.
# It will not start
It coughs. It thinks about it. A light goes on across the road.
fig window
> Under the bonnet | labour | -5 | 8 | hurt | One wire, one kiss, and it sings. | It starts with your sleeve in it.
> Let it roll down the hill | agility | 6 | 0 | drop | Quiet as a church, and faster. | The doors were not shut. Things fall out all the way down.
# A lorry across the road
The driver is asleep, or is being paid to look it.
fig cart
> Round it, over the pavement | agility | -8 | 10 | hurt | One wheel on the kerb, one in the flowers. | The flowers had a wall in them.
> Blow the horn like you own it | guard | 6 | 0 | seen | He moves. He touches his cap. | He gets out to talk about it.
# Something in the back
It was not in the description. It is ticking, or it is a clock.
fig crate
> Open it | IQ | -7 | 10 | hurt | It is forty clocks. There is a man for clocks. | It is a clock. It has a spring. It had a spring.
> Put it out at the next corner | strength | 7 | 0 | drop | Somebody will be late tomorrow. | You put out the wrong box.
# The bridge
There is a man on the bridge with a lantern and a book.
fig cop
> Do not slow down | guard | -7 | 10 | seen | He writes something down. You read it later: it says milk. | He writes something down. It has six figures in it.
> Ask him the way | IQ | 6 | 0 | drop | He draws you a map. | He insists on helping you turn round. It takes a while, and things shift.
# There is a child asleep in it
On the back seat, under a coat, with a comic.
fig car
> Take them home first | IQ | -6 | 9 | seen | Third house on the left. You are given a biscuit. | Third house on the left has a police helmet on the hallstand.
> Take the next one along | labour | 7 | 0 | drop | Same make, worse colour, nobody in it. | Same make, worse everything.
# Petrol
The needle is on nothing, and has been for a while.
fig cart
> Push | strength | -5 | 8 | hurt | Two hundred yards. You feel every pound of it, and so will the buyer. | Two hundred yards. Your back does a hundred and ninety.
> Borrow some | labour | 6 | 0 | seen | A pipe, a can, and the bank manager's saloon. | You taste it. Then you cough. Then a light goes on.

= pen
@ The full signature | IQ | -6 | 9 | seen | It is better than theirs. Theirs was tired. | They have changed it since the divorce.
@ A clean copy and an old stamp | labour | 1 | 4 | seen | It smells of the right decade. | The stamp is from the right office and the wrong war.
@ Fill in the form properly | IQ | 6 | 0 | drop | Nobody has ever done that before. They wave you through. | There is a second form. It eats part of the first.
# The clerk takes off his glasses
He holds the paper up to the window. He has all the time in the world, and a pension.
fig man
> Complain about the queue | guard | -6 | 9 | seen | He stamps it so that you will go away. | He agrees with you. He fetches his superior, who agrees with you as well.
> Admire his handwriting | IQ | 7 | 0 | drop | Thirty years, and you are the first. | He shows you all of it. You miss the second post.
# One more page
There is space at the end for another nought.
fig nobody
> Add it | IQ | -9 | 11 | seen | It looks lonely without a comma, so you give it a comma. | It is a very good nought. It is one more than there is in the bank.
> Leave it as it is | labour | 8 | 0 | drop | The art is in what you leave out. | The ink runs anyhow, and takes a sum with it.
# The ink is wrong
Theirs is blue-black. Yours is black. By daylight, anybody could see it.
fig window
> Wait for a cloud | guard | -5 | 8 | seen | One comes. You could have kissed it. | It is the sunniest quarter of an hour of the year.
> Do it again in the gentlemen's | labour | 6 | 0 | hurt | Second time is better. It always is. | The door sticks. You go home with a shoulder and half a deed.
# The real one arrives
A messenger comes in with the genuine article, under his arm.
fig man
> Take delivery of it | IQ | -7 | 10 | seen | You sign for it. In his name. In front of him. | He knows who it is for. He says how much you have changed.
> Hold the lift for him | agility | 6 | 0 | drop | It is a slow lift. You see to that. | You are in it too.
# He used to work with him
The man at the desk knew the man on your letterhead. They fished.
fig man
> Say he sends his love | IQ | -8 | 10 | seen | His eyes fill. He stamps everything. | He has been dead since the spring.
> Say you are new | guard | 7 | 0 | drop | So is everybody, he says, these days. | He explains the whole office to you. You miss one of the windows.
# Two seals
You have brought one. There are two circles at the bottom of the page.
fig nobody
> Use the same one upside down | labour | -6 | 9 | seen | Latin looks the same either way up. | A clerk who reads Latin. In this town.
> Fold the page | IQ | 7 | 0 | drop | Nobody unfolds a thing on a Friday. | He unfolds it. He only honours the top half.

= muscle
@ Through the front door | strength | -5 | 8 | hurt | It was open. You take it off anyway. | It was open, and it swings back.
@ Stand there and say nothing | guard | 1 | 4 | seen | They start talking to fill the hole. They get as far as the amount. | They fill the hole with their brother-in-law.
@ Send your card in first | IQ | 5 | 1 | drop | By the time you follow it, the till is open. | By the time you follow it, the till is lighter.
# He has a cleaver
To be fair, he is a butcher. To be exact, he has it by the right end.
fig man
> Take it off him | strength | -8 | 10 | hurt | You put it back on its hook, gently, and he sits down. | He is used to things that weigh more than you.
> Ask what it cost | guard | 6 | 0 | drop | He tells you. Then he hears himself, and puts it down. | More than you thought. It comes off the bill.
# The whole street has come out
Nobody says anything. There are aprons, and there is a rolling pin.
fig crowd
> Say good evening | guard | -6 | 9 | seen | They say it back, one after another, like a very small choir. | Somebody says your name. All of it.
> Finish it inside | strength | 6 | 0 | hurt | With the blind down it takes four minutes. | With the blind down you do not see the step.
# He says he has paid
To somebody else, on Tuesday, for the same thing.
fig man
> Ask who | IQ | -6 | 9 | seen | He tells you who. That is worth more than the envelope, and you get the envelope. | He asks you who. There is a man behind him, writing.
> Then he can pay for Wednesday | strength | 7 | 0 | drop | It has a logic to it. | He pays for Wednesday morning.
# The safe is upstairs
He says so before you ask, which is either fear or something else.
fig door
> Go up first | guard | -7 | 10 | hurt | It was fear. | It was something else.
> Send him up | IQ | 6 | 0 | drop | He comes down with a cash box, and goes back for the other one. | He comes down with some of it.
# He offers you tea
In a good cup. His hands are not shaking at all.
fig man
> Drink it | guard | -7 | 10 | hurt | It is tea. It is really very good tea. | It is nearly all tea.
> Let it go cold | strength | 6 | 0 | drop | You look at each other over it until he goes to the drawer. | He has a second drawer. He does not mention it until you have gone.
# Her son is a boxer
He comes in from the yard with a towel round his neck. He has to turn sideways.
fig pair
> Ask about his footwork | IQ | -6 | 9 | hurt | You hold the towel. He pays you out of the purse. | He shows you his footwork.
> Finish your business quickly | strength | 6 | 0 | drop | You are out before he has his boots off. | You are out before you have counted it, and it is short.

= sea
@ On the tide, no lights | guard | -5 | 8 | hurt | You find the channel with your elbows. | You find the rocks with everything else.
@ Under a load of fish | strength | 1 | 4 | seen | Nobody looks twice under fish. | There is one who does. He likes fish.
@ With the right flag up | IQ | 5 | 1 | drop | They dip theirs to you. | You have to throw them something to be civil.
# A light on the water
It is moving when you move.
fig boat
> Make for the open | guard | -6 | 9 | hurt | You go where a sensible boat would not. It is a sensible boat. | So does the bilge.
> Cut the engine and drift | agility | 6 | 0 | drop | It passes so near that you can hear their wireless. | You put three crates over the side to sit higher.
# Short-handed
There are eleven crates and one of you, and the tide has a train to catch.
fig crate
> All eleven | strength | -7 | 10 | hurt | Something in your back resigns, but not until you have finished. | Nine. Then you sit down, and stay down.
> The six that matter | IQ | 6 | 0 | drop | You read the labels. It is surprising how few do. | They have changed the labels.
# The customs man is early
He has a torch, a thermos, and a chair he brought from home.
fig cop
> Walk past with a crate | guard | -8 | 10 | seen | He holds the gate for you. | He asks what is in it. You say eggs. He likes eggs.
> Wait for the thermos | guard | 7 | 0 | drop | Everybody has to look down sometime. | It is a very large thermos. The tide does not wait.
# The other buyer
There is a second van on the shingle, with its engine running.
fig man
> Sell to both | IQ | -8 | 10 | seen | One gets the crates and one gets the receipts. | They came together.
> Stand by your word | strength | 7 | 0 | hurt | He counts it out, and there is a little extra, for being boring. | The other one has something to say about it. He says it with an oar.
# Fog
It comes down like a lid. You can hear a bell, and it could be any bell.
fig boat
> Steer for the bell | guard | -6 | 9 | hurt | It is the right bell. | It is on a rock. That is what it is for.
> Wait it out | IQ | 7 | 0 | drop | It lifts at four, and so do you. | The buyer waited until three. His cousin pays less.
# One of the crates is moving
Only a little. Something in there has turned round.
fig crate
> Open it | strength | -7 | 10 | hurt | It is a parrot. It speaks two languages, and both of them are wanted by collectors. | It was not a parrot.
> Put it at the back | agility | 6 | 0 | drop | It settles. Whoever opens it, it will not be you. | It takes a dislike to the crate next to it.

= any
# The dog
It is not barking. It is sitting in the only way out, being enormous.
fig dog
> Walk round it | agility | -6 | 9 | hurt | It is asleep with its eyes open. You know some judges like that. | It was not asleep.
> Give it your sandwich | IQ | 7 | 0 | drop | A friend for life. You had been looking forward to that sandwich. | It wants the bag as well.
# There is more
There is always more. It is in the next room, and the next room has a carpet.
fig bag
> The next room | agility | -8 | 10 | seen | Good carpets keep secrets. | Somebody is on the carpet, reading.
> Not this time | guard | 8 | 0 | drop | You shut the door on it. It costs you something to do that. | You go back for your hat, and forget the smaller bag.
# A key in the wrong place
On a nail, with a label. The label says NOT THIS ONE.
fig nobody
> This one | IQ | -6 | 9 | seen | The best lock in the building is irony. | It meant it.
> The one next to it | labour | 6 | 0 | drop | It opens a cupboard. It is quite a good cupboard. | It opens a cupboard. You were in the cupboard.
# The clock strikes
It is later than the plan said, and the plan was quite clear about it.
fig lamp
> Finish the job | strength | -6 | 9 | seen | You are out on the last stroke, with all of it. | The last stroke is not the clock.
> Take what is packed | agility | 7 | 0 | drop | A plan is a sort of wish. | One strap was not done up.

= odd
@ Quick, before you think about it | agility | -5 | 8 | seen | It is over before your nerves arrive. | You are quick. So is the bad luck.
@ Lean on it | strength | 1 | 4 | hurt | It gives. Most things do. | It leans back.
@ Think it through | IQ | 5 | 1 | drop | It goes the way you drew it. | It goes the way you drew it, but you drew it small.
BOOK;
