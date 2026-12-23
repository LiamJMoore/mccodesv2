<?php
// The streets of city 5: lawns, gates, and money having a rest. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | The Landing | White boats, scrubbed daily, that have never been anywhere.
= downtown | Bankers' Rise | None of the doors has a name on it. If you have to ask, you are to be helped to the tram.
= market | The Arcade | One hat to a window, and no price on the hat.
= strip | The Terrace | Quartets, ices, and people losing their fortunes in a low voice.
= yard | The Kennels | Hounds, hunters, and the men who are paid to be bitten.
= back | The Tradesmen's Side | It is the same hill. It has just been asked to use the other gate.

@ gate | Bertram Hoyle | man | Opens a gate, and once a year shuts one
@ dogs | Miss Pomfret | woman | Walks nine dogs, each worth more than you
@ hedge | Old Clem | man | Cuts hedges into whatever they can afford
@ widow | Mrs Aurelia Banks | woman | Is robbed twice a year, by appointment
@ page | Ferdy | kid | Page at the Belvedere. Carries notes, and has read them

# c5_hedge | A hedge like a swan | at=back,yard face=hedge nomem=c5hedge fig=hedge
An old man up a ladder is cutting a hedge into a swan. Next door has a peacock. Next door but one has just had a stag put in, with antlers. "They said make it bigger," he tells you, from inside the swan. "It is a privet. It is as big as it is." Something in there clinks.
> Hold the ladder and ask what clinked | IQ 66 | m1.1 x2 f:c5hedge=clink | x1 f:c5hedge=clink
+ "That is where they put it when the bailiffs come," says Clem. "Hedges. I cut round a dinner service at number nine for eleven years." He finds you something from the swan's left foot. "They will think that it was a magpie."
- "Shears," says Clem. You both listen to it not being shears.
> Make the swan bigger | agility 66 | m1.1 x1 f:c5hedge=clink | hp-7 f:c5hedge=clink
+ You give it a second neck. The owner is out on the lawn within the minute, in tears. Nobody else on the hill has got two. She has her purse with her.
- You are now part of it. Clem has to cut round you.
> Tell next door what the swan's owner is paying | 100 | m0.8 h1
+ By teatime it has become an auction. You are paid by both sides, and Clem is up two ladders at once.

# c5_hedge2 | Something in the peacock | at=any mem=c5hedge:clink face=hedge fig=hedge
Clem finds you. He has his cap off, so that it is serious. "I was doing the peacock at number four," he says, "and there is a man in it. He has got sandwiches. He says that he is from the bank, and he is counting who comes out with what. He has been in there since Sunday."
> Cut the peacock into something without room for him | labour 64 | m1.4 x1 f:c5hedge=friend | hp-6 x2 f:c5hedge=friend
+ A greyhound. It takes nine minutes. By the end he is standing on a lawn holding a sandwich, and the whole of the hill is looking at him from its windows. They have a collection for you. It is done with great tact.
- He bites. You had not thought that they would bite.
> Buy his notebook | cost:0.4 72 | m1.9 h2 f:c5hedge=friend | x2 f:c5hedge=friend
+ Everything that has gone into a hedge since Sunday, by house, with the times. You and Clem do a little gardening.
- He will not sell. He offers you a sandwich, and he means it kindly. It is a lonely life in a peacock.
> Bring him a cushion | 100 | m0.7 x2 h-6 f:c5hedge=friend
+ "I never saw you," he says, with his eyes full. He never does, either. It is there in his notebook: "Nobody."

# c5_hedge3 | Clem at the end of the day | at=any mem=c5hedge:friend face=hedge fig=hedge
Clem is sitting on his barrow with a pipe that he is not allowed to light on this side of the hill. "They want a ship, at number twelve," he says. "With sails. I said, madam, it is a hedge. She said, make it a hedge that is going somewhere." He moves his feet so that you can get at the barrow.
> Do the rigging | agility 68 | m1.1 x1 | hp-5
+ You are up there until the light goes. When the wind gets up it really does look as if it was going somewhere. She stands and looks at it, and she pays you, and she goes in rather quickly.
- You are up there until the ladder goes.
> Look in the bottom of the barrow | IQ 68 | m1.2 h2 | x1
+ Clippings, clippings, and a fish slice with a crest on it. "Dear me," says Clem, looking at the sky. "Those magpies."
- Clippings. He watches you go through them to the end, with enjoyment.
> Light his pipe for him | 100 | x2 m0.5
+ A window goes up. It goes down again. He smokes it right to the bottom. "There," says Clem. "Seventy years I have wanted to."

# c5_gate | The wrong side of the gate | at=back,downtown,docks face=gate fig=door
The gate at the top of the hill has a man to open it. "Hoyle," he says, through the bars. "I would let you in, but it is shut." It is the one day of the year that it is shut, he explains, so that it stays theirs. He is on your side of it. He went out for tobacco.
> Go over it and let him in | agility 62 | m1.2 x1 f:c5gate=let | hp-9
+ You drop down on some of the best grass in the world and lift the latch. He takes his cap off to you, and then puts it on, and then has to ask you to leave. He pays you first.
- There are spikes along the top. They are gilded, so you had not thought of them as spikes.
> Charge the carriages for coming the back way | IQ 64 | m1.4 h2 f:c5gate=let | h3
+ There are eleven of them in a queue and they have never seen the Tradesmen's Side. You do them a short tour. Hoyle comes with you as far as the kitchens.
- They do not carry money. It is one of the things about them.
> Share his tobacco until midnight | 100 | m0.6 x2 f:c5gate=let
+ "Thirty-one years," he says. "I have never seen it from here. It is only a gate, is it?"

# c5_gate2 | Hoyle opens the gate | at=any mem=c5gate:let face=gate fig=door
Bertram Hoyle sees you a long way off and has the gate open before you get to it. He has never done that for anybody without a carriage. "Go on," he says. "They are all at the regatta. Half an hour. I have got something in my eye."
> Go up the drive as if it was yours | IQ 64 | m1.8 h4 f:c5gate=done | m0.4 h3 f:c5gate=done
+ A footman takes your hat. A maid brings you tea. When you leave they ask if you would like the silver put in the car.
- "Sir was not expected," says the footman. It is remarkable what they can do to a word.
> Take one thing, and make it small | 84 | m1.2 h1 f:c5gate=done | m0.6 f:c5gate=done
+ Nobody will miss it until the spring. Hoyle looks at the lump in your coat, and at the sky, and shuts the gate after you as softly as a book.
- It is a paperweight. You did say small.
> Stay outside with him | 100 | x3 m0.6 f:c5gate=done
+ He looks at the open gate, and he looks at you. "Well," says Hoyle. "I will be damned." He laughs about it for a week, and he sends you a goose.

# c5_dogs | Nine leads, one hand | at=yard,strip face=dogs fig=dog
Miss Pomfret is walking nine dogs, and they have a ribbon each, and a bank account each. The eighth is called Regent. The eighth has seen the lake. "I must ask you," says Miss Pomfret, going past at some speed, "to stand on something."
> Stand on the leads | guard 68 | m1.1 x1 | hp-8
+ All nine stop. It is like having dropped anchor. She thanks you, breathing hard, on behalf of the estate of the late Lord Sallow, and that is Regent.
- You are standing on the leads. That is why you are now in the lake.
> Whistle for Regent | IQ 64 | m1.1 x1 | x1
+ He comes. The other eight come with him. For one whole minute you are the richest person on the hill, and you are licked by all of it.
- He looks round. He has never been whistled for in his life. He goes and tells his solicitor.
> Run beside her and take three | 100 | m0.7 x1
+ It is a very good walk. At the end of it one of them has settled something on you. It turns out that he is allowed to.

# c5_widow | Robbed by appointment | at=downtown,back,market lv=3- face=widow fig=woman
"You are late," says Mrs Aurelia Banks. She has her hat on, and she is holding a list. "The insurers come on Friday, and I have not been robbed yet. The pearls are on the hall table, and I have left the window. You will break something, will you? The last man was so tidy."
> Rob her as she asks | 78 | m1.2 h4 | m0.6 h5
+ You break a vase. "Not that one," she says, "oh well," and helps you with the other. She has had the pearls copied, of course. She pays you for the time, and it is a good rate.
- The insurers have come on Thursday. They are very interested in the list.
> Rob her as she does not ask | agility 54 | m2 h8 | hp-9 h4
+ Behind the picture, not on the hall table. You leave her the pearls. You break the vase.
- The last man was so tidy because he never got past the dog.
> Hold out for a share of the claim | IQ 66 | m1.3 x1 | m0.5
+ She takes off her glasses to look at you. "At last," says Mrs Banks. "Somebody with a head." You have tea. There is a contract.
- She has a nephew who does it for nothing.

# c5_page | A note for the Colonel | at=strip,market,downtown,docks face=page fig=kid
A page in eleven brass buttons has a silver tray, with a note on it, folded. "It is for the Colonel, from the lady at table six," says Ferdy. "He will say yes. He says yes to table six on Tuesdays. It is Wednesday, though. That is table nine." He chews his lip. "I could be on my break."
> Take the tray in yourself | IQ 66 | m1.2 x1 | m0.3 hp-3
+ You give table six's note to table nine. In the silence that follows, everybody in the room sends you out for something, and they all tip.
- The Colonel reads it, stands up, and asks which of you wrote this. There is a glove in it for you.
> Buy Ferdy's break | cost:0.3 70 | m1.5 h2 | x2
+ You read the whole week's. There is a merger at table two. There is something quite different at table four, and they would both like it to be kept off the tray.
- It is a very short break. He has got as far as "My dear" when they ring for him.
> Fold it so that nobody would know | labour 78 | m0.8 x1 | x1
+ He watches your thumbs. "Oh, that is good," says Ferdy, and tells you which table never counts its change.
- He takes it from you gently and folds it himself. It is a swan.
TXT;
