<?php
// The Fourth Column, chapter 7. How to read and edit these files: engine/mods/Saga.php, at the top.
return <<<'T'
@ 7 | The Fix | Port Meridian | city=6 level=35 act=2 thing=gloves
is: The girl from the bag has a title fight. Somebody has asked her for something small.

# start | pic=strip who=wren
WREN TARN, say the lights, forty feet up, between a cocktail and a dancing horse. SATURDAY. FOR THE BELT.

[wren=safe] She meets you off the train and hits you on the arm, the same arm. "I've a room with a bath in it," says Wren. "I've got a robe. It's got my name on. They spelled it right." She talks the whole way along the front. She does not stop to breathe until you are at the hotel, and then she shuts the door, stands with her back against it, and takes a grey card out of her sock.

[wren=used] She sends a boy to the station with a note: which hotel, which door. She is taping her own hands when you get there, and does not stop. There is a thin white line through her lip. "I keep that ticket," says Wren. "The one they gave me. I know you've got it. I mean I keep it here." She taps her forehead with a taped finger. Then she takes a grey card out of her sock.

[wren=crossed] You buy a ticket and stand in line like anybody else. She sees you at the weigh-in, over the heads, and it goes across her face like a shutter. But that night somebody knocks on the door of your hotel. "I don't like you," says Wren Tarn. "I want that understood. I haven't got anybody else who'd know what it was." She takes a grey card out of her sock.

| Miss Tarn. The sixth round. You need only lie down.
| We remain, as ever, discreet about the Commodore.
> Ask her what she wants to do -> want ; need=city:6 ; asked=yes
> Tell her what you think she should do -> want ; need=city:6 ; asked=no

# want | pic=ring who=wren
[asked=yes] Nobody has asked her that. You can see it go in. She looks at her hands, as if one of them might know.

[asked=no] She lets you get to the end. "Everybody's got such good ideas," says Wren.

"I want to hit her," she says. "I want to hit her fair and square, in front of everyone, and see which one of us goes down. That's all I ever wanted. It's so *simple* in there. It's the only place I've ever been where nobody wants anything else." She folds the card up small. "And if I do it, they hang my mother. She signed an order once. There were men on a ship. She never told me, *they* did. They told me on my birthday."

It is Wednesday. Down in the bar a stout man in a white dinner jacket is laying money on the sixth round. He is laying a great deal of it. He is Senator Barnaby Hale, he sits on the committee for the Navy, and in the fourth column he would come to about four lines.
> Go and make a friend of the Senator -> hale :: Senator Hale was betting on the sixth round with the money of people who knew. You went downstairs to be liked by him.
> Never mind him. Get her ready for Saturday -> camp ; need=gym:25|fights_won:3 ; camp=yes :: You put on the pads for Wren Tarn, every morning until the Saturday. You could not lift a cup by the end of it.

# hale | pic=strip who=hale
"Boxing," says Senator Hale, "is the last honest thing we have." He has a hand on your shoulder and another on somebody's knee. "Two people in a ring, no secrets. Beautiful. She'll go in six."

He has had so many cards that he is proud of them. He carries them about, it turns out, in a crocodile wallet, along with a lock of hair and an unpaid bill. He is the sort of man who has discovered that if everybody knows something about you, you may as well be comfortable.

The wallet is in his left breast pocket. His nose is in his glass.
? wits 2 > Get him talking about the Commodore -> haled ; hale=talked :: You let Senator Hale tell you what a judge of character he was, and in the course of it he told you what he had on Commodore Tarn. // camp ; hale=wary :: You tried to get Senator Hale talking about the Navy. He stopped laughing, just for a second, and it was like seeing a light go on in an empty house.
? quick 2 > Take the wallet -> haled ; hale=robbed :: You had the crocodile wallet out of the Senator's jacket between one toast and the next. // camp ; hale=wary ; jail=10 :: You had the Senator's wallet, and then the Senator's friends had you. You spent an evening in the cells at Port Meridian, next to a man dressed as a horse.

# haled | pic=cards who=hale
So this is what they have on the Commodore. Fourteen years ago she was ordered to fire on a ship, and she did, and there were people in it. The man who gave the order had been told what was in the hold. He sat on a committee. He is downstairs now, and is buying everyone champagne.

"She thinks it was her," you say to Wren. "She has thought so for fourteen years. It was him."

She does not move for some time.

"Is that on paper?" says Wren.
> It is now -> camp ; paper=yes

# camp | pic=ring who=wren
[camp=yes] You hold the pads. She hits them. After three days of it you have nothing to say to each other that cannot be said that way, and it turns out to be nearly everything.

It is Saturday. You can hear it through the dressing room wall, like the sea. She has the robe on. They did spell it right.

[paper=yes] She has a copy of a certain committee's minutes folded into her left boot. Whatever happens, she says, it is going to be there when it does.

[paper!=yes] "If I win, she's finished," says Wren. "If I lose, I am." She holds out her gloves for you to tie. "I can't think in here. You say it. Go on. One word. Whatever you say, I'll do that."

[paper=yes] "I still don't know," she says, and holds out her gloves for you to tie. "I know what I'd like. I don't know what I'm allowed. You say it. One word."

You have the laces in your fingers. The bell goes for the fight before.
> Win -> win ; bout=won :: Wren Tarn asked you for one word before the title fight. You said: win.
> Lie down -> lose ; bout=thrown ; cash=60 :: Wren Tarn asked you for one word before the title fight. You told her to lie down. You had a little money on it by then.
> It isn't mine to say -> own ; bout=own ; mercy+1 :: Wren Tarn asked you for one word before the title fight, and you gave it back to her.

# win | pic=ring who=wren
She wins. It is not pretty. The Champion of Port Meridian has not been told about the arrangement, or has not believed in it, and for five rounds the two of them stand in the light and take each other to pieces, with great attention.

In the sixth there is a moment when Wren's knees bend. The whole house hears it. The Senator stands up. Then the knees straighten, and she hits the Champion once, from somewhere around Harrow Cross, and it is the loudest quiet you were ever in.

[paper=yes] They hold up her arm. She takes a paper out of her boot and reads it into the microphone, all of it, spitting out blood between the clauses. Senator Hale has left by the time she comes to his name. It does not help him.

[paper!=yes] They hold up her arm. By midnight it is in the late edition: the Commodore, the order, the ship. They kept their word. Wren reads it in her robe, with one eye shut, and does not cry until she gets to the photograph. "She'll never speak to me again," she says. "She never did much."
> Take her for something to eat -> late

# lose | pic=ring who=wren
She does it well. You would have to know her. In the sixth round the Champion throws something slow and round and sorry, and Wren Tarn steps into it, and lies down.

They count to ten. She is looking straight up into the lamps with her eyes wide open. You have seen that look: it is Mr Amsel's, it is Miss Pell's. She has joined.

[hale=wary] The Senator raises his glass to you across the ring.

[hale!=wary] There is money for you at the window. There is a good deal of it. The clerk counts it twice.

In the dressing room she puts the gloves in your lap. "You have those," says Wren. "I shan't want them." She is quite polite about it. She has never been polite to you before.
> Take her for something to eat, if she will come -> late

# own | pic=ring who=wren
"No," says Wren slowly. "It isn't, is it."

You do not know what she is going to do. Nor does she. You can see her not knowing for five whole rounds, and then in the sixth her knees bend, and the house breathes in, and she looks down at the canvas as you would look at a bed.

"No," says Wren Tarn again. You are the only person near enough to hear. Then she gets on with it.

It takes until the ninth. They have to help both of them stand up to be told who won.

[paper=yes] Afterwards she reads out what was in her boot. The Senator is stopped at the station in a false beard, and the beard is Finch's old one, and nobody has ever explained that.

[paper!=yes] The late edition has the Commodore on the front page. Wren reads it all the way through. "I'll go and see her," she says. "I'll go and say it was me, that I did it, and why. She can shout. I'd like to hear what it sounds like."
> Take her for something to eat -> late

# late | pic=strip who=wren
There is a place on the front that does fried eggs at two in the morning.

[bout=thrown] She orders, and does not eat. A grey card is waiting under the sauce bottle. It says thank you. She looks at it, and puts it in her sock with the other one.

[bout!=thrown] She has three eggs and part of yours. There is no card under the sauce bottle. You both look. "What'll they do now?" says Wren. "Now it's out? They haven't got anything on me." She puts down her fork. You watch it come to her. "They haven't got *anything*."

She gives you the gloves to look after. They have been signed on the cuff, in pencil, very small, as if she was not sure it was allowed.

The newspaper round the chips has a notice in it: *Saint Orrin. Dr A. Quire will lecture on the Classification of Human Need. All welcome. Nobody comes.*
> Cut it out and keep it -> end
T;
