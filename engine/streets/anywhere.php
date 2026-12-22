<?php
// Street encounters that can happen in any district. How these are written is explained at the top of engine/mods/Streets.php.
return <<<'TXT'
# an_news | The man at the newsstand | at=any nomem=news by=day,dusk fig=cart
The man at the newsstand has one eye, and it is on his papers. He has gone round the back for string. The tin with the day's money in it has not.
> Mind the stall until he is back | 100 | m0.5 x1 h-3 f:news=kind
+ You sell four papers and lie to one bishop. He counts the tin, looks at you with the eye, and gives you a cigarette he had been saving.
> Take the tin | agility 71 | m1.9 h5 f:news=robbed | h5 f:news=robbed
+ It is heavier than it looks, and it rattles all the way down the street.
- It is on a chain. So, it turns out, is a very old bulldog.
> Buy a paper and read the back page | cost:0.1 100 | x2 go:wire.php
+ It says nothing about you. You are almost offended.

# an_news2 | The newsstand, again | at=any mem=news:kind fig=cart
The man at the newsstand sees you coming and folds you a paper before you ask. "Page five," says he, "and stay out of the station end tonight. They have borrowed some constables."
> Read page five | 100 | m1.6 x1 h-6 f:news=friend
+ Page five has a banknote in it. "Found it on the pavement," he says, "the day you minded the tin."
> Ask him what else he sees | 100 | x3 h-10 f:news=friend
+ "With one eye? Everything, but flat." He tells you which plain clothes are worn by whom. You feel a good deal less watched.

# an_news3 | The newsstand, and the bulldog | at=any mem=news:robbed fig=dog
The man at the newsstand has bought a new tin and let the chain out. The bulldog has been told about you. So has everybody who has bought a paper this week.
> Give it back, with interest | cost:1 100 | x4 h-12 f:news=kind
+ He counts it. He is silent for a time. "My dad used to pinch from my granddad's stand," he says. "Page five," and he folds you one.
> Outrun the bulldog | agility 62 | x2 f:news=done | hp-12 f:news=done
+ It is a dog built for standing. You are out of breath and it is out of sight, and the whole business may be considered closed.
- It is a dog built for the first eleven yards. You had needed twelve.
> Buy the bulldog a pie | need:food 100 | x3 f:news=done
+ You and the bulldog have no further quarrel. The man says he is disgusted with the pair of you.

# an_wallet | Dropped by a gentleman | at=any fig=bag
A gentleman ahead of you drops his wallet and walks on. You have done this trick yourself. You look round for the partner, and there is no partner. It appears to be just a wallet.
> Give it back | 100 | m0.6 x1 h-3
+ He is so surprised that he counts it in front of you, and then so ashamed of having counted it that he tips you twice.
> Keep it | 78 | m1.5 h3 | h6 hp-3
+ There is money in it, and a photograph of a horse. You keep the money. You think about the horse all day.
- There was a partner. He was further back than you usually stand.
> Drop yours, and see what he does | IQ 62 | m1.9 h2 | m-0.4
+ He picks it up, runs, and leaves you his. Yours had a tram ticket in it. That is what yours is for.
- He picks it up and runs. For a gentleman he is very quick.

# an_running | Left running | at=any fig=car
There is a car at the kerb with its door open and its engine running. The driver is in a tobacconist's, choosing. He looks like a man who takes his time over a cigar.
> Get in | agility 63 | m2.2 h9 go:motors.php | h7 hp-4
+ You drive it eleven streets to a man who does not ask whose it is, and he gives you what such men give. You had rather liked the seats.
- It is running because it will not start again if it stops. It stops.
> Turn the engine off and take the keys in to him | 100 | m0.5 x2
+ "Good lord," he says, and buys you a cigar. It is a very good cigar. You sell it to a man who thinks so too.
> See what is on the back seat | agility 72 | m1.3 h4 | hp-6 h3
+ One hatbox, one violin case. The hatbox has a hat in it. The violin case, disappointingly, has a violin in it. You get a fair price for both.
- There is a large dog on the back seat. He had been asleep, and had also been the hat.

# an_flat | Man with a flat tyre | at=any lv=2- by=dusk,night fig=car
A man in evening dress is kicking a flat tyre and calling it by a woman's name. He has a dinner to get to, he says. He is the after-dinner speaker, he says. He has lost his notes as well.
> Change the wheel | labour 73 | m1.2 x1 | m0.3 hp-3
+ Nine minutes, no jack. He gives you what they were going to pay him, and tells you the speech. You would have paid him not to give it.
- You change a wheel. It is not, he points out, that one.
> Drive him there | need:car 100 | m1.7 x1
+ He practises on you all the way. At the door the hotel gives you a speaker's envelope, by mistake, and neither of you likes to make a fuss.
> Sell him a speech | IQ 64 | m1.5 x1 | x1
+ You give him the one about the bishop and the tram. You hear it went very well, and that the bishop laughed.
- You give him the one about the bishop. He is the bishop's brother.

# an_wedding | Short of a best man | at=any by=day fig=crowd
A wedding party is standing outside the registry looking up and down the street. The best man has gone for a walk with the ring, and has now been walking for two hours. The groom looks at your suit, and then at your face, and settles for the suit.
> Stand in | IQ 75 | m1.1 x2 | hp-5
+ You make a speech about a man you met ten minutes ago, and it is agreed that nobody has ever known him better. There is an envelope, and cake.
- You make a speech. There are two families here, and by the end of it there is only one fight.
> Find the best man | agility 65 | m1.4 x1 | x1
+ He is in the third pub. So is the ring, in the till. You bring back the pair of them, and charge by weight.
- He is in none of the first eleven pubs. You are no use to anybody by then, least of all him.
> Sell them a ring | cost:0.3 76 | m1.5 | m0.1
+ It is brass, and it is there, and nobody will ever love a gold one more.
- The best man arrives with the real one just as you have said how rare yours is.

# an_photo | A picture of you | at=any heat=1- by=day fig=man
A street photographer has taken your picture. He holds out a card. "Ready Thursday," he says. Behind you, in the picture he has just taken, is the thing you were hoping nobody would connect you with.
> Buy the plate | cost:0.5 100 | h-9 x1
+ He breaks it for you himself, over his knee, like a man who has been asked before.
> Drop the camera | strength 69 | h-7 x1 m0.4 | h7
+ "Oh dear," you say, twice, once for each half of it. There were some interesting faces on that roll. There was some interest in it, too.
- He has a second camera. It is pointing at you now.
> Ask him to get your better side | 72 | x2 f:photo=yes | h4
+ He moves you a foot to the left, and the trouble slides out of the frame behind your hat. It is really a very good picture.
- "That WAS your better side," he says.

# an_photo2 | Ready Thursday | at=any mem=photo:yes fig=man
The street photographer has your picture in his window. It is a wonderful picture. People stop. A man in a homburg has asked twice who you are, and left a card, because he needs a face for a poster.
> Be the face | 100 | m1.9 h3 f:photo=done
+ You are now the face of a cough mixture. You are eleven feet high by the railway bridge and you look extremely well.
> Have him take it out of the window | 100 | h-10 x1 f:photo=done
+ He sulks, but he does it. The city goes back to not quite remembering what you look like.

# an_teller | Madame Zsa of Everywhere | at=any lv=2- fig=woman
A fortune teller has set up on a folding table with a glass float for a crystal ball. She looks into it and says a tall stranger is about to give her money. She looks up. "Well?" she says.
> Pay for a reading | cost:0.3 100 | x2 b10 h-3
+ "You will meet a policeman on a bridge," she says. "Use the other bridge." It is the only sensible advice you have been given all week.
> Tell hers | IQ 66 | m1.2 x1 | m0.1
+ You give her a long journey, a lost relative and a bill. She is in tears by the bill. "How do you do it?" she says, paying.
- You tell her she will come into money. "From who?" she says, and holds out her hand.
> Buy the glass ball | cost:0.6 61 | m1.8 | x1
+ It is off a fishing net. You sell it to a man on the next street as hers, and to a man on the street after that as yours.
- It is off a fishing net. You are the third person today to own it.

# an_ticking | A parcel, ticking | at=any fig=bag
There is a brown paper parcel on a bench, ticking, and a circle of people around it, getting wider. Somebody has gone for a policeman. Nobody has gone for the parcel.
> Pick it up and walk it to the river | guard 70 | m1.4 x2 | hp-9
+ You unwrap it on the embankment. It is a clock. It is quite a good clock. The crowd have had a collection, and you decide not to spoil it.
- You run, trip and land on it. It is a clock. It was quite a good clock. It is now mostly in you.
> Shout "Everybody back" and look at what they left | agility 69 | m1.6 h4 | h4
+ Eleven parasols, two briefcases and a pram. There is nobody in the pram. You check. You are not an animal.
- They all go back. Then they all come back. You have a parasol in each hand.
> Tell them it is somebody's birthday | 100 | x1
+ It is, too. An old man comes along, sees the crowd round his present, and takes his hat off to them all.

# an_pram | Runaway | at=any by=day fig=cart
A pram is coming down the hill by itself, quite fast. Behind it is a nursemaid, screaming, and in front of it is you.
> Stop it with your body | guard 73 | m1.2 x2 | hp-10
+ It has four dozen bottles in it, packed in straw, and not one is broken. The nursemaid stops screaming and starts to count out your share.
- It has four dozen bottles in it. It had.
> Step aside | 100 | x1 m0.2 go:still.php
+ It goes past you, clinking. The nursemaid goes past you, swearing, in a baritone. You pick up what he drops.
> Run alongside and steer | agility 58 | m1.8 h3 | hp-8 h2
+ Left at the chemist, right at the chapel, straight in at the back door of the Lion, where they are holding it open for you. Drinks are had.
- Left at the chemist. Through the chemist.

# an_busker | One song | at=any by=day,dusk fig=man
There is a busker outside the station who only knows one song. He has been playing it since the spring. A shopkeeper beckons you over, and he has a look in his eye, and money in his hand.
> Buy him another song | cost:0.3 100 | m1 x1 f:busker=two
+ You hum him one your mother knew. He gets it in three. The shopkeeper weeps, and pays you, and by evening you can hear people walking in time to it.
> Take his strings | agility 73 | m0.9 h1 | hp-5
+ The street is so quiet that a woman opens a window to find out what is wrong. The shopkeeper pays you by the string.
- He plays it to you, personally, from very close up.
> Tell the shopkeeper the next shop has offered more | IQ 65 | m1.6 | m0.1
+ He pays. You go next door. You do not even need to tell that one the truth, because it has become true.
- The next shop is his as well. He has two shops, one on each side of that song.

# an_busker2 | Two songs | at=any mem=busker:two fig=crowd
The busker outside the station knows two songs now and there is a crowd round him. A man in a fur collar from the gramophone company is asking whose the new one is. The busker, honest to the bone, is pointing at you.
> Take the credit | 100 | m1.8 f:busker=done
+ You sign for it. It was your mother's, and her mother's, and it will now be in every tea room in the country by the summer.
> Say it is his | 100 | x4 m0.4 f:busker=done
+ He looks at you as if you had given him the moon. The man in the collar buys you a drink, on the grounds that he has never seen anyone do that.

# an_beggar | A beggar in very good shoes | at=any fig=man
The beggar on the corner has a tin cup, a blanket and, below the blanket, forty dollars' worth of brogues. He sees you see them. He tucks them in.
> Ask what he is watching | IQ 67 | m1.3 h2 go:heist.php | x1
+ The jeweller's opposite. He has been there a fortnight and could draw you the inside. He sells you the drawing, since his partner has married.
- He was watching you. There is a small amount about you in his notebook, and most of it is about your shoes.
> Give him something | cost:0.2 100 | x3 f:beggar=paid
+ "You are the first today who looked," he says. It is not clear which of his professions is speaking.
> Beg next to him | 74 | m1 | m0.1 hp-2
+ You have the better face for it. He is quite put out. By noon he is giving you a third of his just to move.
- A lady gives you a long talk about work. She has it printed on a card, and gives you that as well.

# an_beggar2 | The shoes come back | at=any mem=beggar:paid fig=man
It is the beggar with the brogues, only now there is a suit above them, and a warrant card in the suit. "Fraud squad," he says. "Relax. You gave me money. Do you know how rare that makes you?"
> Accept a favour | 100 | h-20 x2 f:beggar=done
+ He goes back to his office and loses something with your name on it. It is not everything with your name on it. But it is a start.
> Ask what he had on the jeweller | IQ 64 | m1.9 h3 f:beggar=done | x2 f:beggar=done
+ Nothing he can use. But plenty that you can. He goes off whistling, having closed a case in his own way.
- "Now you are pushing it," he says, but he is smiling, and he buys you a bun.

# an_tourist | Which way to the sights | at=any by=day fig=pair
Two visitors with a map, open upside down, want to know where to find the real {city}. They say it hopefully. They are holding a camera and what looks like all their money.
> Show them round | IQ 78 | m1.1 x1 | m0.4
+ You show them a drain where a duke was drowned and a wall that is lucky to touch. They pay you by the mile. You are nearly sure about the duke.
- You run out of sights quite early, and have to show them where you live.
> Show them the real one | strength 65 | m2 h7 | hp-6 h4
+ They did ask. They will tell this one at dinners for the rest of their lives, and it will get better, and so will you.
- They are a wrestling act, here for the week. The map is upside down because that is how she reads.
> Turn the map the right way up | 100 | x1 m0.3
+ They look at it, and at the street, and at each other. "Oh," they say. They were not supposed to be in this country at all.

# an_teacher | Somebody who taught you | at=any lv=3- by=day,dusk fig=woman
An old woman with a string bag stops you and says your name, all of it, the way nobody has since you were nine. "And what," she says, "are you doing with yourself?"
> Tell her the truth | 100 | x4 h-4
+ She listens to all of it. "Well," she says, "you were always good with your hands." She corrects one thing you said, and pats your arm, and goes for her tram.
> Tell her you are in insurance | IQ 63 | m1 x1 | x2
+ She takes out a policy. She makes you read it to her twice, for the pronunciation.
- "You are not," she says. You are nine years old. "No, miss," you say.
> Carry her bag | 100 | x2 e10
+ It is full of oranges. She gives you one for each street. You had forgotten that you like oranges.

# an_quill | A question from a sergeant | at=any heat=1- lv=2- meet=quill fig=cop
A desk sergeant, a long way from his desk, falls into step beside you. "I have a form here," he says, "with a gap in it the exact shape of you. It is a funny thing about forms. They get wet."
> Ask how much rain he is expecting | cost:0.6 100 | h-15 c:quill
+ "Amos Quill," he says, folding it into a boat. "Precinct nine. I am on most nights. I will telephone you about one or two things that also want losing."
> Fill in the gap with somebody else | IQ 61 | h-10 m0.5 c:quill | h4 c:quill
+ He reads the name you have given him and laughs out loud. It is the inspector's. "Quill," he says. "I shall ring you. I have not laughed since they moved me to days."
- "That is my brother-in-law," he says. "Although." He thinks about it. "Quill. Precinct nine. I will be ringing you."

# an_doc | The vet's surgery | at=any lv=1- meet=doc by=dusk,night fig=door
A brass plate says VETERINARY and the light is on. In the doorway a thin person in a stained waistcoat is sewing up a docker, who is holding the thread. "Next," says the thin person, and looks at how you are standing.
> Be next | 100 | hp20 c:doc
+ "Marl. Doctor, once. Now I am a doctor of anything that comes in." It does not hurt until afterwards. "I will ring you. I can always use someone who heals."
> Hold the lamp for the docker | labour 80 | x2 m0.6 c:doc | hp-2 c:doc
+ "Steady hands," says the thin person. "Marl. If the telephone rings at an unkind hour, it will be me."
- You look at the wrong moment, and wake up on a table meant for greyhounds. "Marl," says a face. "I like you. You fell quietly. I will ring."

# an_blue | Blue lights, wrong street | at=any heat=3- fig=cop
A patrol car comes round the corner slowly with its lamps off. It is not looking for anyone. It is looking for you. There are some dustbins, a church with the door open, and a tram, just moving.
> The tram | agility 71 | h-10 x1 | h8 hp-4
+ You swing up as it takes the bend. The conductor looks at the patrol car, and at you, and rings the bell twice for luck.
- You run beside it for a while, holding on, like a man taking a tram for a walk.
> The church | IQ 73 | h-12 x2 | h5
+ There is a christening. You are in all the pictures. The constable takes off his helmet, waits for a bit, and leaves something on the plate.
- There is a funeral. It is an inspector's. The church is full of them.
> Walk towards it and ask the way | guard 62 | h-15 x3 | h12
+ They give you directions, and a lift part of the way. You talk about how hard it must be to find people.
- "You could not have come at a better time," says the driver.

# an_fan | An admirer | at=any heat=3- lv=4- fig=kid
A youth with a new hat and an old suit is following you, and doing your walk. He has cuttings. "I have got all of yours," he says. "Would you sign the one with the bank?"
> Sign it | 100 | x2 h4 f:fan=yes
+ He blows on the ink. He asks for advice, and you tell him to learn a trade. He writes down "learn a trade". You think he may have taken it the wrong way.
> Sell him the hat you did it in | IQ 74 | m1.4 | x1
+ It is not that hat. But it will be from now on.
- He asks which job, and what the weather was. He knows more about it than you do.
> Send him to stand somewhere else in it | 77 | h-14 x1 | h6
+ He walks off across town, in your walk, with your hat on. All afternoon there are sightings of you by the gasworks.
- He is so good at it that they bring him straight to you, to compare.

# an_fan2 | Your walk, on somebody else | at=any mem=fan:yes heat=1- fig=kid
The youth with the cuttings has done his first job. It was a sweet shop. He has brought you a tenth of it, in a bag, and it is all humbugs, except for the last thing in the bag, which is not.
> Take the last thing | 100 | m1.7 h2 f:fan=done
+ It was behind the humbugs, in the safe. "Was that good?" he says. It was very good. You do not tell him how good. It would only encourage him.
> Give it back and send him home | 100 | x4 h-6 f:fan=done
+ He goes scarlet, and then he goes home. He is a very decent plumber now, and he does your mother's for nothing.

# an_quiet | Protection | at=any lv=10- by=day,dusk fig=man
A shopkeeper comes out and pays you, before you have said a word. He has heard of you. He would like it understood that he has always paid. You have never been in this street in your life.
> Take it | 100 | m1 h3
+ It is easier than explaining. Somewhere there is a man who will have a very confusing Friday.
> Find out who usually takes it | strength 58 | m2.3 h7 | hp-14 h3
+ You are waiting for him on Friday, in the good chair. He looks at you for a bit, and then he puts his hat back on. It is your street now, for a week or so.
- He arrives. Then the rest of him arrives.
> Tell him this one is free | 100 | x3 h-8
+ He does not understand it at all. He locks up early, stands outside for a while, and then tells the whole street, which is worth more.

# an_alder | A seat at a table | at=any lv=25- by=dusk,night fig=man
A chauffeur holds a door open and says that the alderman would be glad of a word. The alderman is in the back, with a rug and a decanter. He has a rival, a photograph of the rival, and nobody to be holding it when it is found.
> Hold it | IQ 60 | m2 h6 | h9
+ It is found on Thursday. On Friday there is only one candidate. You are thanked in the way people are thanked by those who hope never to see them again.
- The rival has one of the alderman. It is a much better photograph.
> Sell it to the rival | IQ 63 | m2.1 h4 | hp-9 h3
+ He buys it, frame and all, and gives you one of the alderman's to be going on with. It could go round like this for years.
- The chauffeur is the rival's cousin. This does not make him gentle.
> Drink his decanter and say you will think about it | 100 | x3 b20 m0.4
+ You think about it for four glasses. He gives you something for your time. Everyone feels that politics has been done.

# an_new1 | A newcomer's street | at=any lv=-4 fig=man
A man in a long coat stops you. "New," he says. It is not a question. "I will tell you one thing for nothing. Whatever you have got in your pocket, somebody has already counted it."
> Ask him where to put it, then | 100 | x3 go:bank.php
+ "Somewhere with pillars," he says, and nods towards Downtown. "And train. Nobody counts the pockets of a person with a neck."
> Count his | agility 64 | m1.4 h2 | m0.4 x1
+ He had counted yours, but he had forgotten his own. He is still nodding wisely as you turn the corner.
- He has your hand in his before it is in his coat. "Better," he says, and gives you a coin. "Slower on the way in."

# an_new2 | A room and a radiator | at=any lv=-6 fig=window
There is a card in a window: ROOM, NO QUESTIONS. Underneath, someone has added: SOME QUESTIONS. The landlady is on the step, with a bucket and a radiator that has to go up three floors before her husband gets home from saying that he would do it.
> Carry it up | strength 77 | m1 x1 | hp-6 m0.4
+ She pays you, feeds you, and at the top asks you some questions. You answer about half.
- It comes down three floors, by itself, and out through the front. The husband, coming in, says that he had been meaning to do that.
> Tell her you have a cousin who does radiators | IQ 72 | m0.9 | x1
+ You take a deposit for the cousin. You feel bad about it, so you go and find somebody and tell him he is your cousin.
- "So have I," she says. "He is under it."
> Ask about the room | 100 | x1 e8 go:estate.php
+ It has a bed, a jug and a view of a wall. She lets you sit down in it for a while. It is a perfectly good wall.

# an_river | On the bridge | at=any city=river by=dawn,night fig=man
There is a man at the middle of the bridge, dropping a pocket watch into the river, on a string, and pulling it up again. "It is still going," he says to you. "Every time. I cannot get rid of it."
> Ask whose it is | 100 | x3 m0.3
+ His father's. He tells you all about him, and none of it is to his credit, and by the end of it he has put the watch back in his pocket and is standing up a bit straighter.
> Offer him something for it | cost:0.5 74 | m1.6 x1 | x1
+ He takes the money and laughs. You sell it by breakfast. The buyer says that it seems to be running a little wet.
- He takes the money and lets go of the string. You both lean over and listen. "Still going," he says.
> Cut the string | agility 66 | m1.3 h3 | hp-3
+ It falls the other way, into a barge, and you are waiting for the barge when it ties up.
- You cut something else, and both of you spend a few minutes tying up your hand with string.

# an_coast | Salt on the windows | at=any city=coast by=dawn,dusk fig=boat
The wind is off the sea and the whole of {city} smells of rope. A small smack is trying to come in without lights. On the front, a man with a lantern is trying very hard to look like somebody who just enjoys lanterns.
> Take the lantern and bring her in | IQ 65 | m1.8 h4 go:trade.php | hp-5
+ Two long, one short. She slides in, sweet as you like. He tells you he has been doing one long, two short, since midnight.
- Two short, one long. She slides, sweet as you like, on to the only rock for a mile.
> Wait in the dark and help unload | strength 72 | m1.3 h2 | hp-7
+ Tobacco, lace, one very seasick accountant. You carry all three up the steps.
- You carry the accountant first. He expresses his thanks down your back.
> Admire the lantern | 100 | x2
+ "It is a good lantern," he says, close to tears. Nobody has ever asked him about it.

# an_smoke | Shift change | at=any city=factories fig=crowd
The factories are letting out and the sky is the colour of a stove. A foreman is short of three men for the night shift, and is choosing from the crowd by looking at their hands. He stops at yours.
> Do the shift | labour 71 | m1.3 x1 | m0.5 hp-8
+ You make four hundred of something. Nobody tells you what it is. At the end you are given one to keep, along with your money.
- You make eleven of something, and then you make a loud noise and a gap in the wall.
> Sell him your place | 100 | m0.6
+ You find a man in the crowd who wants it more, and introduce them, and are paid by both. You believe this is called management.
> Go round the pay office while he is out here | IQ 57 | m2.5 h8 go:heist.php | h6
+ One window, one clerk, one kettle. While the kettle is boiling you are helping the clerk look for his spectacles, and his cash box.
- One window, one clerk, one very old and very accurate rifle.

# an_own_car | A lift, please | at=any need=car lv=2- fig=woman
You have parked. When you come back there is a woman in the passenger seat with a small suitcase on her knees, looking straight ahead. "The coast road," she says. "And I would be obliged if you did not look behind."
> Drive | agility 68 | m2 x1 h5 | hp-7 h4
+ You do not look behind until the lighthouse. There is nobody there. She opens the suitcase by exactly one inch and pays you out of the gap.
- You look behind. It is a very natural thing to do. It is also what the man on your running board had been waiting for.
> Ask what she has done | 100 | m1 x2
+ "Won," she says. You drive round the block while she thinks about where people go after that. She pays you to have been asked.
> Get in the back and let her drive | 70 | m1.6 x2 | hp-8
+ It is the best driving you have ever seen. She drops you at your own front door and gives you what she would have paid a chauffeur.
- She has never driven before. She tells you this at the second tram.

# an_armour | A bet about a coat | at=any need=armour lv=2- fig=man
A man with a notebook is walking round you. He is in the business, he says. He would like to know if what you have on underneath will do what the maker says, and he is prepared to pay to find out.
> Let him try | guard 72 | m1.5 x1 | hp-12
+ It does. He writes it down. You are asked whether it hurt, on a scale from one to ten, and you say it did not hurt until you breathed in.
- He writes down "elbows".
> Sell him the maker's name | 100 | m0.7
+ He thanks you. A week later the price goes up, and people start asking you if you knew.
> Say you would need to see his first | IQ 68 | m1.4 h2 | x1
+ He opens his coat with some pride. You also see his wallet, his watch and the way out.
- His is a great deal better than yours. You both look at yours for a while.

# an_gang | Somebody's colours | at=any need=gang fig=pair
Two youngsters are painting your gang's sign on a wall. They are not in your gang. They have spelled it wrong. They have also got quite a good likeness of you.
> Correct it and take them on for the day | 100 | m0.8 x2 h2
+ They run messages, watch corners and eat like horses. By dusk you are up on the deal, just.
> Charge them for the use of it | strength 78 | m1.2 h2 | hp-4
+ They pay in small coins and enormous respect.
- They throw the paint. It is your colour, at least.
> Wash it off before the other lot see it | labour 76 | h-8 x2 | h2
+ It takes an hour. When a car full of the other lot goes past, all they see is somebody with a bucket.
- It does not come off. You have now made it three feet wider.
TXT;
