<?php
// Street encounters: the Market. How these are written is explained at the top of engine/mods/Streets.php.
return <<<'TXT'
# mk_melon | The melon thief | at=market by=day fig=kid
A boy has gone past you with a melon. A stallholder has gone past you with a stick. Neither of them is built for it and the melon is winning.
> Trip the boy | agility 80 | m0.7 | hp-3
+ The melon survives. The stallholder pays you, looks at the boy, looks at the melon, and buys the boy a smaller one.
- You trip the stallholder. The boy salutes you with the melon.
> Trip the stallholder | agility 82 | x2 f:melon=boy | hp-6
+ He goes into the cabbages. From a rooftop you hear the sound of somebody eating a melon in triumph.
- He was not running at the boy. He was running at you, about something else.
> Pay for the melon | cost:0.3 100 | x3 f:melon=boy
+ The stallholder does not know what to do with his stick. The boy did not see you pay, but a girl on the wall did, and girls on walls tell everybody.

# mk_melon2 | The boy with the melon, taller | at=market,back mem=melon:boy fig=kid
The melon boy is on the corner with a new cap and four smaller boys who call him Mister. "I owe you a melon," he says. "I have not got a melon. I have got something I heard."
> Listen | 100 | m1.3 x1 f:melon=done
+ He knows which back door is never locked on a Tuesday. You are in and out with a cash tin and nobody has even raised a voice.
> Give him a coin and hear the good version | cost:0.3 100 | m2.1 x1 f:melon=done
+ The good version has the name of the dog in it. That is what makes it the good version.

# mk_scales | A pound of something | at=market by=day,dusk fig=cart
A spice seller is weighing out a pinch of red powder that costs more than your coat. She sneezes. For one second there is a small fortune in the air.
> Hold out your hat | agility 63 | m1.8 h2 | hp-3
+ You put your hat back on very carefully, and walk very upright to a man who buys hats like that.
- It goes in your eyes. It is worth a great deal and you wash it out with water from a horse trough.
> Say "bless you" and offer a handkerchief | IQ 72 | m1.2 x1 | m0.3
+ She gives it back to you folded. The fold is red. You are a better person than you were and slightly richer.
- She keeps the handkerchief. It was your good one.
> Tell her about the draught | 100 | m0.6 x1
+ She moves the stall one yard to the left. It has bothered her for eleven years. She presses a coin on you.

# mk_auction | The wrong hand up | at=market by=day lv=2- fig=crowd
You scratch your ear in front of an auctioneer, and it appears you have bought a wardrobe. The room is waiting. It is a large wardrobe.
> Pay up and look inside | cost:0.9 62 | m2.4 x1 | m0.4
+ There is a fur coat in it. There is also a note, which says "for Gerald", but Gerald should have scratched his ear.
- There is a smaller wardrobe in it. You sell the pair for less than one of them.
> Scratch the other ear | IQ 61 | m1.5 | m-0.5
+ The auctioneer takes it for a second bidder, and you are beaten by yourself, and paid for your trouble by the seller, who has never seen such interest.
- You have now also bought a lamp.
> Bow, and walk out backwards | agility 76 | x2 | m-0.3 hp-2
+ People assume you are nobility. Nobody has ever sent the nobility a wardrobe bill.
- You walk out backwards into the lamp.

# mk_knife | The knife grinder's wheel | at=market by=day,dusk lv=2- fig=man
The knife grinder has a queue and one bad wrist. Every blade in the market goes under his stone sooner or later, and he remembers who brought it in, and how dirty.
> Turn the wheel for an hour | labour 74 | m1 x2 | m0.5
+ Sparks, gossip, and a third of the take. He says a certain cleaver has been in three times this week, and it was not for meat.
- You take the edge off a good carving knife and put it on your thumb. He pays you for the half hour before that.
> Have your own seen to | need:weapon 100 | x3 b8
+ He does not ask what it is for. He just takes a little longer over it than he does with the bread knives. You feel braver.
> Buy something nobody came back for | cost:0.9 60 | i:weapon | m0.5
+ "Paid for and never collected," he says. "You would be surprised how often." You would not.
- It has somebody's initials on it, and he is in the queue.

# mk_parrot | Evidence, with feathers | at=market fig=cat
A parrot in a cage is saying a six-figure number, a street name and the word "darling", over and over. The stallholder has a cloth over her arm and is asking everyone to be reasonable.
> Buy the parrot | cost:1.2 66 | m3 x1 | x2 m0.4
+ The number is a safe, the street is Orchard Street, and the husband is delighted to have the whole matter back in the family.
- Outside, it never says it again. It says "darling", though, at night, in the dark.
> Write it down and walk on | IQ 70 | m1.4 h4 | x1
+ Orchard Street has one safe and no dog. You feel you should send the bird something.
- You get the number right and the street wrong. Somewhere there is a very confused dentist.
> Teach it a new number | IQ 77 | m0.9 x2 |
+ You give it the police station's. The husband pays, the stallholder pays, and the parrot has never been happier.
- It learns "you give it the police station's", in your voice.

# mk_queue | A queue for something | at=market by=dawn,day fig=crowd
There is a queue of thirty people at a shuttered stall. Nobody knows what it is for, but nobody is leaving. At the front is a woman with a flask, who has clearly done this before.
> Join it and sell your place | 100 | m0.7
+ You get eleven yards in and are bought out by a man who says he just likes to be sure.
> Go round the back and open the stall | IQ 64 | m1.7 h3 | h3
+ You raise the shutter and sell them what is there, which is candles. They go away happy. Nobody asks why candles.
- There is a stallholder in there, asleep. He opens for business, with you as the first item.
> Ask the woman with the flask | 100 | x2 m0.2
+ "Soap," she says. "Tuesday it was soap." It is not Tuesday. She gives you some tea and the number after hers.

# mk_glass | Somebody else's spectacles | at=market fig=woman
An old woman has put her spectacles down on one of ninety stalls. She describes them to you as "round". She describes the reward as "generous", and she looks as if she means it.
> Search all ninety | labour 77 | m1.3 x1 | m0.4
+ Stall seventy-one, on a cheese. She looks at you through them for the first time and says you are not at all what she expected.
- You find nine pairs. None are hers. You are asked to stop finding spectacles.
> Sell her yours | IQ 62 | m1.4 h2 | x1
+ They are window glass, from a job. She says the world has never looked so natural.
- She puts them on, looks at you, and says "I know your mother." You give her the money back.
> Look on top of her head | 100 | m0.8 x1
+ There they are. She pays you the reward and makes you promise never to speak of it, so you will not hear it from me.

# mk_fence | A brooch, going cheap | at=market lv=3- fig=man
A man with a tray of brooches says they fell off a lorry. One of them fell off a countess, and it was in the paper this morning with a picture.
> Buy it for the reward | cost:1 71 | m2.1 h-3 |
+ The countess's man counts the money out with tongs. But he counts it out.
- It is a copy. The countess, it turns out, wears copies as well. Everyone is very embarrassed for everyone.
> Show him the paper | IQ 66 | m1.6 h4 | hp-6
+ He goes the colour of the page and gives you the brooch, the tray, and the lorry's phone number.
- He shows you his brother, who does not read.
> Buy a different one for somebody you like | cost:0.4 100 | x3
+ It is a small tin swallow. It is worth nothing. You keep it in your top pocket and it changes your whole afternoon.

# mk_oven | The baker's side door | at=market by=dawn,night fig=door
It is that hour when the only light on in {city} is a baker's. The side door is open for the heat, and a tray of the good ones is cooling on the sill.
> Take the tray | agility 74 | m0.7 h2 e10 | hp-4
+ You eat two, sell ten, and leave the tray. You are a thief, not a monster.
- It is a hot tray. It is a very hot tray. You put it back with some feeling.
> Knock, and ask if he needs a hand | labour 75 | m0.9 x1 e8 | m0.4 e5
+ He needs two. You knead until sunrise and he pays you in coins that are still warm.
- Yours come out flat. He eats one, out of kindness, looking straight ahead.
> Ask who the other oven is for | IQ 61 | m1.6 h3 go:still.php | hp-3
+ The other oven is not an oven. It has a copper pipe. He would rather you had some money than an opinion.
- "My mother-in-law," he says, not smiling, and closes the door.

# mk_vesper | Room for one more | at=market lv=2- meet=vesper fig=woman
A large lady in lavender is selling, from a pram, one gentleman's walking stick, one gentleman's watch and one gentleman's set of teeth. "Lodgers," she says. "They will go off without their things."
> Buy whatever is at the bottom of the pram | cost:0.4 100 | x1 c:vesper i:any
+ "Auntie Vesper," she says, wrapping it, and taking your hand and your measurements. "You have an honest coat. I will ring you, dear, when somebody leaves something heavy."
> Ask where they go off to | IQ 63 | m1 c:vesper | c:vesper
+ She looks at you with real warmth, and gives you the watch. "Auntie Vesper," she says. "Do pick up when I ring."
- "Out," says Auntie Vesper, very sweetly. "And one always hopes they wrapped up warm. I shall ring you, dear."
TXT;
