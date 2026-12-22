<?php
// The Fourth Column, chapter 1. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 1 | A Card for the Lodger | Harrow Cross | city=1 level=5 act=1 thing=card
is: Three weeks of peace. Then something grey comes under the door.

# start | pic=lantern who=mags
Three weeks go by. In this town that counts as an age of gold.

[end=burn] The grate at the Lantern has been swept. Now and then Mags still finds a flake of ledger behind the bottles, reads whatever is left on it, and puts it in the stove.

[end=give] Aldous Crane is awaiting trial in a cell with a window. He has complained about the cutlery. Calloway has been promoted, and wears it like somebody else's shoes.

[end=keep] On Thursdays you dine with Aldous Crane. He cuts his food very small and tells you which of the waiters steals. The books are in the bank, and you have stopped lying awake about them.

On the Friday a card comes under your door. Mags sends cards under doors, so you pick it up without thinking. Hers are white, though, and in pencil. This one is grey, and it has been typed by somebody who does not make mistakes.

| THE READING ROOM
| Re: Harbour branch, Harrow Cross. Now closed.
| We thank you for your interest in our books.
| Your account has been transferred to this office.
| Balance outstanding: one person.

You turn it over. On the back, in smaller type, is what you had for breakfast.
> Show it to Mags -> mags ; showed=mags :: You showed the grey card to Mags before anybody else.
> Show it to Calloway -> cal ; showed=cal :: You took the grey card to Calloway, who would at least know what to file it under.
> Say nothing, and find whoever carried it up the stairs -> hunt ; showed=nobody :: You told nobody about the grey card. It seemed the sort of thing it wanted you to do, and you did it anyway.

# mags | pic=lantern who=mags
Mags reads it once. She has a good face for a bar: nothing goes across it without paying first. You watch the card go across it.

"Somebody's idea of a joke," she says.

"It knows what I had for breakfast."

"I know what you had for breakfast. I burnt it." She hands the card back by the edges, the way you would hand back a photograph of somebody. "The books are done with. Crane's done with. Put that in the stove and go and earn something."

It is good advice, and it comes half a second too quickly. In all the time you have known her Mags has been slow, dry and correct. She goes down to the cellar to change a barrel that does not need changing.

When you look at the bar there is a wet ring where her glass was, and beside it, just started, another. Mags does not drink before six.
> Let it lie, and find out who delivered the thing -> hunt :: Mags called it a joke, half a second too fast. You let that lie, for now.
? talk 1 > Follow her down and ask again -> told ; suspects=yes :: You followed Mags to the cellar, and she gave you one true thing: do not write back. // hunt ; suspects=yes :: You followed Mags to the cellar and asked again. She told you about barrels for ten minutes. You had never heard her use so many words to say nothing.

# told | pic=lantern who=mags
She is sitting on a crate with the lamp turned down. The barrel is exactly as full as it was.

"I had a card like that," says Mags. "A long time ago. I'm not going to tell you what it said." She looks at the wall. "I'll tell you the one thing I know. Don't write back. They're very polite, and they're very interested, and it's the interest that does it. Nobody else has ever asked you so many questions. You find yourself looking forward to the post."

"Who are they?"

"I never met one. I don't think anybody has." She gets up and dusts her skirt. "The hat upstairs. My lodger's. He wrote back."

That is all. By the time you reach the top of the stairs she is wiping the bar, and it is an ordinary Friday.
> Find out who carried the card -> hunt

# cal | pic=lantern who=calloway
Calloway holds the card to the lamp, sniffs it, and lays it down on a clean saucer.

"No watermark. No postmark. Typed on a machine that's been looked after." He takes a slow mouthful of coffee. "I've seen three of these in twenty-six years. A magistrate had one. A bank manager. A fellow who swept the station. The next week each of them did one odd little thing. The magistrate lost a file. The bank manager went home early. The sweeper left a gate open."

"And then?"

"And then nothing. That's what bothered me. Three small things, and nobody hurt that I could find. But somebody wanted that file and that hour and that gate." He turns his cup until the handle points at you. "Threats I understand. You can arrest a threat. This is just somebody who knows you, asking a favour."

He does not offer to open an inquiry. You notice that, and you notice him noticing.
> Ask what his own card said -> calask ; suspects_cal=yes :: You asked Calloway what his own card had said. He put down the exact change and went home.
> Find out who carried it -> hunt :: Calloway had seen three such cards in twenty-six years. He did not offer to look into the fourth.

# calask | pic=lantern who=calloway
It takes him a while to put his hat on.

"What makes you think I had one?" says Inspector Calloway.

"You didn't ask what it wanted."

He lays the money for the coffee on the bar. It is the exact amount, as always. It occurs to you for the first time that a man might be careful about small debts because of a large one.

"Mind how you go," he says. And from the door, not turning round: "I mean that. It's not a thing I say."
> Find out who carried the card -> hunt

# hunt | pic=rain who=dot
Somebody walked up two flights of stairs that creak on every step, and did not creak. That is a trade. There cannot be many people in Harrow Cross who follow it.

So you do what you would do about a leak. You wait under it. You stand in doorways, you buy matches from people who sell matches, and you go about your own business at the hours when other people are going about theirs. Grey cards, it turns out, are not so rare. The barber has had one. The woman with the flower stall has had two, and burst into tears when you asked, and gave you a carnation.

None of them will say what theirs wanted. They all say the same thing: it was only something small.
> Work the streets until the messenger shows -> alley ; need=crimes:6|encounters:6 :: You worked the same six streets until you knew who was carrying the cards.
> Lay on a chase and see who runs -> alley ; need=chases:1|races_won:1 ; heat=6 :: You made enough noise to bring half the precinct out, and then watched to see who else was in a hurry.

# alley | pic=alley who=grieve
He is behind the Lantern in the rain, sorting grey cards by street under the lid of a dustbin. A big coat, good gloves. The gloves have been mended since you last saw them, and the coat has been slept in.

"You," says Hollis Grieve, in a voice like a drawer closing. The last time you heard it, it was asking after a page.

[end=burn] "You burned my wages," he says, without heat. "Eleven years of them. Every name in that book was a door I could knock on."

[end=give] "Mr Crane gets three meals a day," he says. "I looked into it. They don't take you unless you've done something they can prove."

[end=keep] "I see you Thursdays," he says. "Through the window. The veal looks good."

He carries cards at two dollars a time, and does not read them. They come up from the customs house at Saltgate with the evening tide. The pay is in the sack with the cards, counted right to the cent. He has never seen who sends it. That is the part that has begun to wake him at night.

He has not run. He is too tired, and it is his only dry spot.
> Take him inside and buy him a dinner -> fed ; grieve=fed ; mercy+1 ; need=cash:20 ; give=cash:20 :: You found Hollis Grieve under a dustbin lid, and bought the man who once came to frighten you a plate of stew.
? force 1 > Take the sack off him -> beat ; grieve=beat ; heat=5 :: You took the sack off Hollis Grieve and left him sitting in the rain. // lost ; grieve=beat ; hosp=4 :: You tried to take the sack off Hollis Grieve, and were reminded what he used to do for a living. He looked sorry about it.
> Let him finish his round, and follow the empty sack -> let ; grieve=let :: You let Hollis Grieve finish his round. He knew you were behind him. He walked slowly, so you could keep up.

# fed | pic=lantern who=grieve
He eats the way a careful man packs. Mags watches from the end of the bar. She brings him bread he has not asked for, and she does not add it to the bill.

"She asks for the sack back at the customs house," says Grieve. "The clerk. Miss Pell. She's frightened of it. She holds it like this." He holds his napkin out, by two corners, at the end of a long arm.

He folds the napkin afterwards. At the door he stops, and the good gloves turn the bad hat round a few times.

"I'd have broken your arm, that night in the alley," he says. "If Mr Crane had said. I'd like you to know I'd have thought about it after."

From Grieve, you think, that may be a kind of oath.
> Look out the times of the Saltgate boat -> end

# beat | pic=alley who=grieve
He goes down against the bins, and sits there, and lets you have it. He could get up. You both know he could get up. The strap comes off his shoulder quite easily.

"Customs house," he says, though you have not asked. "Saltgate. There's a clerk called Pell. You'll want to be nice to her." He wipes his mouth on the mended glove. "I wasn't."

Inside the sack are nineteen grey cards and thirty-eight dollars. You think about the thirty-eight dollars all the way home.
> Look out the times of the Saltgate boat -> end

# lost | pic=alley who=grieve
You wake up on your back with the rain falling into your eyes. He has put your hat over your chest to keep it dry. The sack is gone and so is he.

There is a grey card in your top pocket. It is one of the ones for delivery, and on the back he has written, in the round hand of somebody who left school at ten: CUSTOMS HOUSE. SALTGATE. ASK FOR PELL. DONT HIT HER.

As beatings go it was a civil one, and it told you what you wanted.
> Look out the times of the Saltgate boat -> end

# let | pic=rain who=grieve
He does the barber, the flower stall, the chemist and a house with a brass plate. At each door he stands a moment with the card in his hand, like a man at a grave who did not know the family well.

At four in the morning he puts the empty sack on the Saltgate milk boat, and tips his hat to the dark doorway where you are standing.

"There's a clerk," he says to nobody. "Pell. She looks at the clock a good deal. There's two clocks. I expect that's something." Then he goes off up the hill to wherever it is that he sleeps.
> Look out the times of the Saltgate boat -> end
T;
