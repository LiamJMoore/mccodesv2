<?php
// Street encounters: the Yard. How these are written is explained at the top of engine/mods/Streets.php.
return <<<'TXT'
# yd_wall | Over the prison wall | at=yard fig=bag
A sack comes over the prison wall and lands at your feet. Then a rope comes over. Then, after some discussion on the other side, nothing else does.
> Open the sack | 71 | m1.7 h4 | hp-4 h3
+ Forty mailbags' worth of string, a month's snout, and somebody's savings in a sock. They meant it for a cousin. You are somebody's cousin.
- It is laundry. It has been in the sack since Easter.
> Pull the rope | strength 59 | m1.8 x2 h8 f:wall=out | j3 h6
+ A small man arrives on top of the wall, looks at {city}, and starts to cry. He gives you the address where the rest of it is buried.
- It was tied to a warder. He arrives in a very bad temper and takes you back the way he came.
> Throw it all back and whistle | 100 | h-9 x1
+ A voice says "good lad". It is a warder's voice. He writes your name down on the right side of the book for once.

# yd_wall2 | The small man, in a suit | at=any mem=wall:out fig=man
The small man from the top of the wall has a suit, a moustache and a completely different name. He would like to show you his new shop. It sells locks.
> Buy nothing, and mention the wall | IQ 66 | m2 f:wall=done | m0.8 f:wall=done
+ He opens the till with the expression of a man paying a toll. "You did pull," he says.
- He mentions the rope, and whose hands it burned. You call it even, more or less.
> Ask what he knows about vaults | 100 | x3 go:heist.php f:wall=done
+ He draws you one on the back of a receipt, from memory. He has only ever seen it from the wrong side.
> Wish him luck with the moustache | 100 | m0.9 x2 f:wall=done
+ He is so pleased to be a man people wish luck to that he makes you take a padlock. You sell the padlock.

# yd_bag | The man who hits things | at=yard by=day,dusk fig=man
A heavyweight has worn through three punchbags and is looking for something else to hit. His trainer has seen you, and is smiling at you in a measuring way.
> Hold the pads | guard 66 | m1.3 x2 | hp-13 m0.5
+ You are moved six feet across the floor over the course of an hour. You feel taller. You are paid by the round.
- You are moved six feet in one go.
> Hit him first | strength 47 | m2.4 x2 | hp-17
+ The gym goes quiet. Then the gym buys you a drink, and then the heavyweight does, when he can see which one is you.
- He says it was a good one. He says so from a long way up.
> Bet on the fourth punchbag | cost:0.5 63 | m1.4 | x1
+ It lasts eleven minutes. It was filled with wet sand by a friend of yours, or of anybody's who asks.
- He puts his hand through it, and gets it stuck, and everybody has to pay for the bag.

# yd_dogs | Third dog from the left | at=yard fig=dog
A man is walking nine greyhounds and all of them have seen the same cat. He is now lying down and moving quite quickly.
> Grab the leads | strength 68 | m1.2 x1 | hp-9
+ You and nine dogs come to an understanding outside the tent. He says the third from the left runs on Thursday, and that she likes you.
- You are now also lying down and moving quite quickly.
> Grab the cat | agility 52 | m1.6 x1 | hp-6
+ All nine dogs sit. It is the most respect you have ever been shown.
- The cat has been chased by nine dogs and is not afraid of you.
> Bet the butcher they turn left | 61 | m1.5 | m-0.4
+ They turn left. So does he, though not by choice.
- They go straight on, through the butcher's.

# yd_tent | A challenge from the tent | at=yard by=dusk,night fig=crowd
Outside the battle tent a barker is offering money to anyone who can stay on his feet for one minute with the Vicar. The Vicar is cracking his knuckles one at a time, and giving each a name.
> Stay on your feet | guard 60 | m1.9 x2 | hp-16
+ Fifty-eight, fifty-nine, sixty. You are still up, though you could not say why or where.
- You remember the bell. You remember it as a flavour.
> Ask the Vicar for a blessing | IQ 63 | m1.4 x1 | hp-10
+ He is an actual vicar. He is so moved to be asked that he spends the full minute on it, and the barker has to pay.
- He gives it to you with the left.
> Hold coats | 100 | m0.6 h2
+ It is honest work, up to the elbow. You find one or two things that were weighing them down.

# yd_bail | Short by a little | at=yard by=day fig=woman
A woman is counting coins on the steps of the jail for the third time, in case there are more of them. Her brother's bail is a round number and she has an oval one.
> Make up the difference | cost:0.6 100 | x4 h-6 f:bail=paid
+ The brother comes out blinking. He does not thank you, he just looks at you, for quite a long time, as if learning you by heart.
> Talk to the desk about rounding | IQ 59 | m0.7 x2 f:bail=paid | h3
+ You explain to the desk what the desk's cousin did in June. The number becomes oval too. She makes you take what is left.
- The desk does not round. The desk is all corners.
> Know somebody on the desk | need:quill:2 100 | m1 x2 f:bail=paid
+ "Quill's friend, are you?" says the desk, and loses the paperwork in front of all of you. She kisses the paperwork, and then you.

# yd_bail2 | The brother | at=any mem=bail:paid fig=man
A man steps out of a doorway. It is the brother, from the jail steps. He still does not say thank you. He says, "Go home by the other street tonight," and opens his coat, so that you can see why.
> Go home by the other street | 100 | m1.2 x2 h-8 f:bail=done
+ There is nothing on the other street except a good envelope, on a wall, with your name on it. You hear something on your usual one.
> Go with him instead | strength 63 | m2.4 h7 f:bail=done | hp-12 m0.8 f:bail=done
+ They had been waiting for you. They had not been waiting for two of you. He insists that you keep what they had on them.
- It turns into the sort of evening you count your teeth after. All there. He counts his as well, and says thank you at last.

# yd_scales | The jockey and the pie | at=yard by=day fig=man
A jockey is standing on a weighing machine in tears. He is a pound over. In his hand is a pie, with one bite out of it, and it is a very good pie.
> Eat the pie for him | 100 | hp8 x1 m0.3
+ You do it slowly, so that he can watch. He says you are a true friend and gives you the price of the pie.
> Saw something off the saddle | labour 64 | m1.6 h3 | h3
+ Nobody weighs a saddle twice. He comes in second, on half of one, and pays you like a winner.
- That was the part that holds on to the horse.
> Lean on the machine from behind | agility 70 | m1.2 h1 | m0.1
+ He goes down a pound, then two. The steward asks him if he is well.
- You push the wrong way. According to the steward he is now a heavyweight.

# yd_train | Somebody is training for something | at=yard by=dawn fig=man
A man in a woollen suit has been running up and down the same flight of steps since before it was light, carrying a safe. It is a small safe. It is still a safe.
> Carry it up once for him | strength 60 | x3 m0.8 b8 | hp-10
+ He nods. It is the nod of a man who has not met anyone else like this. You take the steps at a run the second time, and find you are not afraid of very much.
- You get to the ninth step and then you and the safe get to the first.
> Ask what is in it | IQ 71 | m1.2 go:heist.php | x1
+ "Nothing," he says. "It is the same make as one that has something in it." He looks at your hands. He has been looking for hands.
- "Weights," he says, and passes you again, and again.
> Time him | 100 | m0.4 x1
+ He is four seconds inside it, whatever it is. He gives you a coin, because it is bad luck not to pay the clock.

# yd_ward | The warder's boots | at=yard by=day,dusk heat=1- fig=cop
A warder coming off shift is walking behind you in new boots, which squeak. He does not know that you know he is there, and he has been told to find out where you live.
> Lead him to the river | 78 | h-10 x1 | h4
+ You walk round three sides of the same warehouse. By dusk he is lost, and his boots have stopped squeaking and begun to squelch.
- He was brought up round here. He is waiting for you at the river with a flask.
> Turn round and ask what size they are | IQ 67 | m1 h-6 | h5
+ Tens. You know a man with a cart of tens and no conscience. The warder makes a little on it too, and forgets your street.
- "Nice boots," you say. "Nice face," he says, and gets his pencil out.
> Go to somebody else's home | 100 | h-5 x1
+ You let yourself in, turn on a lamp, and look out of the window at him for a bit. He writes it down. You leave by the back, past a very surprised family.

# yd_pigeon | A pigeon with a message | at=yard fig=kid
A racing pigeon has come down on a wall, too tired for the last mile. There is a ring on its leg, a prize in it, and a boy on a bicycle at the end of the street looking at the sky.
> Carry it home for him | 100 | m0.6 x2
+ He clocks it in as it sits on your sleeve. Third. His whole street comes out to look at you, and somebody's grandmother pays you in half crowns she had been saving.
> Ride it in under your hat | agility 63 | m1.7 h2 | hp-3
+ You take the tram. It wins by eleven minutes, over the best birds in the county. You are asked what you feed it.
- It wakes up on the tram. Everyone on the tram remembers it as a very bad day.
> Read the message | IQ 74 | m1.3 h4 | x1
+ It is not that sort of ring. It is the sort of ring that says which crate and which night. You are there first.
- It says "please return". You feel about an inch high, and return it.

# yd_hob | The arches | at=yard,docks lv=3- meet=hob fig=car
Under the railway arches a pair of boots sticks out from beneath a car. A hand comes out as well, open, and waits. "Nine-sixteenths," says a voice. "And if you say what is a nine-sixteenths, keep walking."
> Pass the nine-sixteenths | labour 82 | m0.8 x1 c:hob | c:hob x1
+ The hand takes it. Some time later the rest of Hob Tarrant comes out. "You did not talk," Hob says. "I will ring you when I want somebody who does not talk."
- "That is a half-inch," says the voice, not unkindly. "Hob Tarrant. You are no mechanic. That is all right. I have got one of those. Pick up when I ring."
> Say nothing and hold the lamp | 100 | x2 c:hob
+ You hold the lamp for forty minutes. "Hob Tarrant," says the voice at the end of it. "Best conversation I have had all year. I will ring you."
TXT;
