<?php
// The Fourth Column, chapter 13. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 13 | Lot Ninety-Nine | Quillon | city=13 level=86 act=3 thing=gavel
is: The Reading Room is selling up. The auctioneer used to be married to Finch. Lot ninety-nine is you.

# start | pic=auction who=finch
"There's a thing I haven't mentioned," says Finch on the train. "There's a thing I haven't mentioned."

You wait.

"I was married twice."

"You tell everybody that."

"I don't tell them *who to*," says Finch miserably.

Quillon is a city with a wall round it. It has never got round to abolishing the duel. There are posters pasted up along the wall, very black and very elegant: IMPORTANT SALE. THE PROPERTY OF A READING ROOM, GIVING UP BUSINESS. FOURTEEN DRAWERS AND THE CONTENTS. BY ORDER, MME BEATRIX, SOLE AUCTIONEER.

"She's a wonderful woman," says Finch. "She can sell anything. She sold *me*. That was the first time I was caught."
> Get into the sale room -> room ; need=city:13 :: The Reading Room was selling up, at auction, in Quillon. The auctioneer turned out to have been the first Mrs Finch.

# room | pic=auction who=beatrix
It is a tennis court, a very old one, with a gallery. There are two hundred gilt chairs in it, and you know some of the people sitting on them.

[pardon=signed] Perrin Sloane is in the front row, with a green notebook. He gives you a little wave.

[pardon!=signed] Perrin Sloane is in the front row, with a cheque book. He looks as if he has not been sleeping. He nods to you, as one does to somebody who was right about something.

[lisle=kept] At the back, in lavender, is Mrs Lisle, with a woman of sixty who has her chin. She has come, she says, in case anybody needs a peach.

[hale=robbed] Senator Hale is there too. He puts a hand over his breast pocket when he sees you.

Madame Beatrix comes in like a change in the weather. She is six feet tall, in black silk, with a gavel. Her eye goes along the rows and stops at a thin man in a flat cap who is attempting to be a pillar.

"Tobias," says Madame Beatrix. "How nice. You owe me a Tuesday."

The first ninety-eight lots are the drawers and the town rolls and the boxes. They go for prices that make people cough. You turn the page of the catalogue.

| LOT 99. A Card. One owner. Three columns complete, the fourth in dispute.
| Harrow Cross, last train. Together with ALL RIGHTS ARISING.

It has not got your name on it. It has got what you had for breakfast.
> Bid for yourself -> bid ; need=cash:400 ; give=cash:400 ; lot=self :: You were lot ninety-nine. You bid for yourself, and got yourself, and thought that you had very likely paid too much.
? wits 3 > Get Finch to do something about lot one hundred instead -> forge ; lot=ignored :: You were lot ninety-nine. You let it go. You wanted lot one hundred, and a word with Finch about his handwriting. // bidwar ; lot=sold :: You were lot ninety-nine. You were so busy with lot one hundred that you missed who bought you.
> Stand up and say that lot ninety-nine is not for sale -> challenge ; lot=challenged :: You were lot ninety-nine. You stood up in the sale room at Quillon and said that you were not for sale. It turns out there is a procedure for that.

# bid | pic=auction who=beatrix
It is a curious thing, to sit there with your hand up and find out what you think you are worth. The Undersecretary goes on for longer than you expected. Somebody up in the gallery, whom you cannot see, goes on longer than he does.

"Sold," says Madame Beatrix. "To the owner." There is a patter of gloves. She leans down as she hands you the card. "Most of them do not bid, you know," she says. "They sit there and watch who does."
> Lot one hundred -> hundred

# bidwar | pic=auction who=beatrix
"Sold," says Madame Beatrix, and you look round too late. There is a chair scraping, and a door in the gallery. All you see is a sleeve.

Somewhere in Quillon there is now a person who owns ALL RIGHTS ARISING. You put your hand in your pocket and find that there is a card there. It is your own. Somebody has bought you, and given you back, and written on it in pencil: *I would sooner ask.* You do not know the writing.
> Lot one hundred -> hundred

# challenge | pic=duel who=beatrix
"The lot objects," says Madame Beatrix, with real pleasure. "How long is it since a lot objected? Bring out the other catalogue."

The other catalogue is a rack of swords. By the custom of Quillon, a lot that disputes the sale may prove its title on the body of the highest bidder, or of anyone whom the bidder may care to name. The highest bidder is up in the gallery behind a curtain. He names the Maestro Valcourt, who has not lost since he was nine.

You may have a second.

[grieve=friend,fed,let] "I'll hold the coats," says a voice like a drawer. Hollis Grieve has come all the way to Quillon in a new pair of gloves. He looks across at the Maestro, and then at the Maestro's feet. "He leads with the left," Grieve tells you. "He thinks that nobody's noticed. I'd go for the knee. I know it isn't polite."

[grieve=beat] A big man has got up in the third row. "I'll stand with them," says Hollis Grieve. He does not look at you. "I owe somebody one for a dinner I never got," he says. You will be a long while working that out.

[grieve=dead] You look round for somebody. There is a pair of mended gloves in your pocket. You put them on.
? force 3 > Fight him -> won ; duel=won :: You fought the Maestro Valcourt in Quillon, before two hundred gilt chairs, for the title to yourself. You won. He sent you his tailor. // lostduel ; duel=lost ; hosp=12 :: You fought the Maestro Valcourt in Quillon, before two hundred gilt chairs, for the title to yourself. You lost, and it was very instructive.
? nerve 3 > Do not lift the sword. Stand there, and let him look at you -> stood ; duel=stood ; mercy+1 :: You stood in front of the Maestro Valcourt, with your sword on the floor, until one of you was ashamed. It was him. // lostduel ; duel=lost ; hosp=8 :: You stood in front of the Maestro Valcourt with your sword on the floor. He apologised very handsomely, afterwards, to the surgeon.

# won | pic=duel who=beatrix
It is the knee. He sits down with an expression of great interest.

"The lot is withdrawn," says Madame Beatrix, "having proved that it was never the vendor's." She strikes the gavel, and tears your card across. All the people on the gilt chairs look at the pieces, and you can hear them thinking it, one after another along the rows. *Can you do that? Can one just do that?*
> Lot one hundred -> hundred

# stood | pic=duel who=beatrix
It is a long time to stand. The point of his sword is touching the third button of your coat. He is very good, and it does not shake. It is some time before you realise that he is reading your face, and that he is not used to finding anything there but the one thing.

"I had a card this morning," says the Maestro quietly. "It said that I need only be accurate." He puts up his sword. "I find that I am a little out of practice."

"The lot is withdrawn," says Madame Beatrix. She has to say it twice.
> Lot one hundred -> hundred

# lostduel | pic=duel who=beatrix
It goes in just below the collar bone and comes out again. He has been considerate, they tell you. A less careful man would have spoiled the shirt.

When you can sit up, Madame Beatrix is on the end of the couch, fanning herself with the catalogue. "The buyer has given up his claim," she says. "He came down to look at you while you were out cold. Rather a shabby man. He put your card in your pocket and said that he would sooner *ask*." She raises an eyebrow. "Do stay for the hundredth. It would be such a pity to bleed for nothing."
> Lot one hundred -> hundred

# forge | pic=auction who=finch
"I can't," says Finch. "I can't. It's in the *case*. She'll be *looking* at it. She knows my sevens."

"Can you do it?"

He looks at lot one hundred, on its velvet, under its little lamp. It is a book, thin, bound in grey. A look comes over his face that you have seen on Wren, in a doorway, listening to the crowd.

"Give me till she gets to ninety-nine," says Finch. He says it once.
> Lot one hundred -> hundred ; folio=forged

# hundred | pic=auction who=beatrix
Lot one hundred is the key. It is one thin grey book, and in it is written what every mark on every card means. Without it, the fourteen drawers are only a lot of paper about breakfast.

[folio=forged] It is, at any rate, a thin grey book, in a very careful hand. Finch is sitting beside you, with ink on his cuffs and an expression like a choirboy's. There is something flat and hard under his waistcoat.

"I should tell the room," says Madame Beatrix, "that the vendor makes one condition. The buyer is to collect in person. At the Halt." She lifts the gavel. She looks straight down at Finch, at his cuffs, and at his ears, which have gone red. She has known him for a long time.

[folio=forged] "A very *fine* copy," says Madame Beatrix. "Remarkable sevens." And she sells it, to the Undersecretary, for more money than you have ever heard said aloud.

[folio!=forged] The bidding starts where the last lot finished. You are out of it in under a minute. In two it is only Sloane, and the curtain in the gallery.
[folio=forged] > Get out of Quillon with the real one -> after ; finch2=hero :: Finch forged the key to the whole Reading Room in the time that it took to sell you, with his first wife watching him do it. She let it through. It had remarkable sevens.
[folio!=forged] > Let Sloane have it, and take it off him on the train -> after ; folio=stolen ; heat=16 ; need=crimes:15|gang|crew :: You let the Undersecretary buy the key, and then robbed him of it on the night train. He was asleep, with his mouth open. He looked about twelve.
[folio!=forged] > Let Finch go up and ask her for it -> tuesday ; folio=given ; mercy+1 :: You let Finch go up and ask Madame Beatrix for the key. He took off his cap to do it.

# tuesday | pic=auction who=beatrix
Nobody hears what he says to her. It takes some time. He says it twice, of course. She has the gavel in the air for the whole of it, and two hundred people sit there with their hands half up.

"The lot is withdrawn," says Madame Beatrix. She is looking for a handkerchief. There does not seem to be room for one in the silk. "The auctioneer finds that she has a prior claim."

He comes back with the grey book under his arm. He has lipstick on his ear.

"I told her I was sorry about the Tuesday," says Finch. That is all he will ever tell you.
> Get out of Quillon with it -> after ; finch2=square

# after | pic=roofs who=finch
You read it on the city wall, with your legs hanging over the edge, by the light of somebody's party.

It is only a list of marks and what they mean. A cross is for a debt, and a circle is for a child. But it has been kept up for years by one person after another, and the last of them has put things in the margin. He has a small, quick hand that leans forward as if it were walking into the wind.

| (mark for "lonely"): *Used too often. Everybody is this. Suggest we discontinue.*
| (mark for "no wind"): *I resent this one.*

[pulled=lark] You had known since Saint Orrin that he might be alive. It is a different matter to have his handwriting.

[pulled!=lark] You read it again. Somebody had once asked your landlady's lodger a question in an alley, and he had not had the wind to run from it. She still had his hat.

"He's the Reader," says Finch. "He's not dead. He's the *Reader*." He says it once, and then he says it again. For once it seems about right.
> Go home for the hat -> end
T;
