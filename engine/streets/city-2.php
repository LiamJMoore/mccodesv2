<?php
// The streets of city 2: docks, gulls and paperwork. How these are written: engine/mods/Streets.php.
return <<<'TXT'
= docks | Manifest Quay | Nine cranes, four hundred men, and one stamp that they are all waiting for.
= downtown | The Long Room | Forty windows with a clerk at each. Window four is the one that is open.
= market | Gull Row | Fish, rope and tinned things with no labels. The gulls get a tenth.
= strip | Bollard Street | Every bar is named after a ship, and every ship after somebody's mistake.
= yard | The Bond | Warehouses under lock and key. The key is kept in a very worried man.
= back | Net Lofts | Washing, nets, and washing that has been caught in nets.

@ gull | Skipper | gull | A gull. It has been on the wages book since spring
@ bond | Percy Loam | man | Keeper of the bonded store, and of the only key
@ knots | Granny Tarn | woman | Mends nets, and knows what they came up with
@ tally | Ines Coyle | woman | Tally clerk. Counts everything once, aloud
@ stamp | Mr Whitlow | man | Makes rubber stamps for people who have lost theirs

# c2_bond | The only key | at=yard,docks face=bond nomem=c2bond fig=man
A small man is going through his own pockets on the step of a bonded warehouse, for what is plainly not the first time. Behind him are nine floors of other people's brandy. "It was on a string," he says. "I had it on a string so that this could not happen."
> Follow the string | IQ 70 | m0.9 x2 f:c2bond=key | m0.3
+ It goes in at his collar, down his back and into his sock. He sits down. "Loam," he says, holding out a hand that is still shaking. "Percy. You could have waited until I had gone home and followed it by yourself."
- You find the end of the string. It has been chewed. You both look up at the gulls.
> Open the door for him | labour 58 | m1.5 h4 f:c2bond=key | h6
+ It takes you a minute and a half. He is very grateful, and then you can see him start to think about the minute and a half. He pays you for the first feeling before he gets to the second.
- You are half way in when the watch comes past. Percy explains, at length, which makes it worse.
> Sit with him until his relief comes | 100 | m0.5 x2 f:c2bond=key
+ He tells you what is on every floor, for company. By the time the other key comes you could draw it.

# c2_bond2 | Something on the seventh floor | at=any mem=c2bond:key face=bond fig=man
Percy Loam has the key on a chain now, and the chain round his waist twice. He does not look better for it. "I have counted the seventh floor," he says. "There are sixty barrels, and there ought to be fifty-eight. What does one do about too many?"
> Take two away for him | strength 66 | m1.7 h4 f:c2bond=friend | hp-8 m0.6 f:c2bond=friend
+ Down four flights on a rope, in the dark, with Percy whispering "mind the paint". Now the book is right. He looks ten years younger, and you are two barrels better off.
- One of them gets away from you at the third floor. The book will be right anyway, when they have finished mopping.
> Ask who would hide two barrels in a crowd | IQ 62 | m1.6 x2 f:c2bond=friend | x2 f:c2bond=friend
+ Somebody who meant to come back for them. You wait with him. The somebody pays the pair of you a good deal not to have been counting.
- You sit up all night with a lamp and a cat. The cat finds it more rewarding than you do.
> Alter the book | 82 | m0.9 h2 f:c2bond=friend | h5 f:c2bond=friend
+ An eight, with care, is a nought. Percy shuts his eyes while you do it, and opens them a free man.
- He has pressed so hard on the pencil for thirty years that the eight comes through on the next nine pages.

# c2_bond3 | Percy takes the air | at=any mem=c2bond:friend face=bond fig=man
Percy Loam is on a bench by the water with his chain on, eating an egg. "I counted this morning and it was right," he says. "I counted again and it was right again. I do not know what to do with myself."
> Give him something to worry about | IQ 70 | m1.1 x1 | x1
+ "Who counts the cellar?" you say. He goes white, and then he goes to look. There is a cellar. There is a finder's fee for cellars.
- He has thought of the cellar. He has thought of under the cellar.
> Mind the door while he finishes his egg | 74 | m1 h2 | h4
+ It is a big door. A person could stand in it and be asked, by carters, where they would like things put.
- It turns out to be inspection day. You are inspected.
> Share the egg | 100 | hp4 m0.5 x1
+ "You are the only one who has ever been in there and not taken anything," he says. You both chew for a while on whether that is true.

# c2_gull | An employee | at=docks,market face=gull fig=gull
A gull the size of a terrier is standing on a crate with its foot on a man's hand. "That is Skipper," says a docker, not moving. "It is on the wages book. It started as a joke. He will not let go until he has been paid, and the pay clerk is off sick."
> Pay it in fish | need:food 100 | m1.2 x1
+ It looks the food over, front and back, as a clerk would look at a banknote. Then it steps off. The hands have a whip-round for you.
> Lift it off | agility 50 | m1.4 x1 | hp-11
+ There is a moment when you are holding it and it has not yet understood. You make very good use of the moment.
- It was only standing on the hand. It takes hold of you.
> Sign for its wages | IQ 68 | m1.3 h2 | hp-5
+ Four weeks, with overtime, and the Sunday rate. Skipper gets a herring out of it. That is more than most of them get from their agents.
- The form says "claimant to make mark". Skipper makes its mark.

# c2_knots | A knot in it | at=back,docks face=knots fig=woman
An old woman is mending a net the length of a street, sitting in the middle like a very calm spider. Somebody has tied a knot in it that she does not know, and she knows them all. "That is not one of ours," says Granny Tarn. "Who ties up a net from the outside?"
> Undo it | agility 68 | m1.1 x1 f:c2knots=undone | hp-2 x1
+ It comes loose in your hands and a small tin drops out, tied into the twine where nobody would feel it. She looks at the tin and then, for longer, at you. "Halves," says Granny Tarn.
- You make it worse, in a way that she has also not seen before. She is rather pleased with it.
> Ask round for who ties knots like that | IQ 60 | m1.4 h3 f:c2knots=undone | hp-7
+ A ship's cook with a missing thumb. He pays well not to be a story, and she gets a new net out of it as well.
- You find him, or his friends do.
> Hold the other end of the net | 100 | m0.6 x1
+ Two hours. She shows you nine knots. One of them is for tying up a man so that he thinks he is getting out.

# c2_knots2 | What the net came up with | at=any mem=c2knots:undone face=knots fig=woman
Granny Tarn beckons you over with one finger, and goes on mending with the other nine. "They hauled off the bar last night," she says. "It was heavy, and they cut it loose, because they are cowards and it was looking at them. I have got the bearings here. In wool."
> Row out and see | strength 62 | m1.9 x1 f:c2knots=done | hp-9 m0.4 f:c2knots=done
+ It is a ship's figurehead with one glass eye and a safe behind it. The eye follows you home. The safe is lighter.
- You find it. Then the tide finds you, and you come home on something that you think was a door.
> Sell the bearings to a diver | IQ 72 | m1.3 f:c2knots=done | m0.6 f:c2knots=done
+ He reads the wool with his thumb and pays without a word. A purl stitch is north, it seems.
- He drops a stitch. He goes down in quite the wrong place and comes up with an anchor.
> Tell her to leave it down there | 100 | x3 m0.4 f:c2knots=done
+ "That is what I thought," she says, and pulls out the row, and winds up the wool. "But I wanted to hear somebody young say it."

# c2_tally | One hundred and six | at=docks,yard,strip face=tally fig=woman
"One hundred and four," says Ines Coyle, as a sack goes past on somebody's shoulder. "One hundred and five." She has not stopped counting for two hours and there is a wasp on her pencil. She looks at you, and at the wasp, and says, "One hundred and six," with a good deal of feeling.
> Deal with the wasp | agility 74 | m0.9 x1 | hp-3 m0.2
+ One flick. "One hundred and seven, thank you, one hundred and eight," says Ines Coyle. At two hundred she stops and pays you properly.
- "One hundred and seven," she says. That was you. You have been counted, and stung.
> Walk past with a sack of your own | 64 | m1.6 h4 | h5
+ "One hundred and seven," she says. You keep walking. As far as the book knows it was always going to your house.
- "One hundred and six and a half," she says, loudly, and forty men look round.
> Count with her while she has a drink of water | 100 | m0.7 x1
+ She drinks it in one go with her eyes on the sacks. "You missed none," she says. It is the nicest thing that she has said to anybody since Easter.

# c2_stamp | Rubber | at=downtown,market,back,strip face=stamp fig=man
There is a tray round his neck like a girl's in a picture house. In it are rubber stamps. PASSED, they say, and PAID, and NOT THIS WINDOW. "Whitlow," he murmurs. "One loses them so easily. Which have you lost, today?"
> PASSED | cost:0.4 66 | m1.8 h4 | h4
+ You go down the quay and pass everything that you like the look of. At three o'clock you pass a van.
- You have it upside down. A customs man reads it aloud with his head on one side.
> NOT THIS WINDOW | cost:0.2 76 | m1.1 x1 | x1
+ You stamp one form, and a queue of ninety people moves to another window. A man at the back of the new queue pays you for having known.
- A clerk stamps you back.
> Ask whose they were | IQ 70 | m0.9 x2 | x1
+ "Window nine retired," he says. "Window two was careless. Window four," and he shivers, "has never lost one." Window two, you find, will pay to have his back.
- He has a stamp for that. It says ENQUIRIES CLOSED.
TXT;
