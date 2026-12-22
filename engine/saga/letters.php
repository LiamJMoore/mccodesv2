<?php
/*
 * The post: letters that arrive days after a chapter is closed, from people the player has met. To edit:
 *
 *     & a name of its own | who writes | after=the chapter that must be closed  days=how long it takes | who gets it
 *
 * The last part is a condition, as in the chapters (empty: everybody). Then the letter, and, if it wants an answer,
 * lines that begin with > as in the chapters, without the arrow. Never change a letter's name once the game is open.
 */
return <<<'T'
& grieve1 | grieve | after=1 days=2 | grieve=fed
Dear Sir or Madam. I am told that is how you start. I have a room now it is over the ironmongers. There is a tap. I mended the ironmongers sign and he said what do I owe you and I did not know what to say so I said a tap. Thank you for the stew. H. Grieve.

& grieve2 | grieve | after=1 days=3 | grieve=beat
There is no letter in the envelope. There are thirty-eight dollars in it, in small notes, and on the back of the envelope, in a round hand: YOU DROPT THIS. You had not dropped it. It was the money from the sack.
> Send it back ; grievepaid=yes ; mercy+1 :: Hollis Grieve sent you thirty-eight dollars that you had stolen from him. You sent it back. It took you three goes to write the note.
> Keep it ; grievepaid=no :: Hollis Grieve sent you thirty-eight dollars that you had stolen from him. You kept it. You have never spent it either.

& grieve3 | grieve | after=1 days=2 | grieve=let
I seen you behind me on the round that night. Four hours in the rain. Nobody has walked me home before. H. Grieve.

& pell1 | pell | after=2 days=3 | pell=covered
Dear Friend, The window has been mended, and the Service has sent a man to ask me whether I would know the thieves again. I said that I should know them anywhere. I have been thinking about that ship. I have written to the Registrar to ask for the names. I ought to have asked nineteen years ago. I find that one can simply ask. Yours faithfully, O. Pell (Miss).

& pell2 | pell | after=2 days=3 | pell=friend
Dear Friend, Evening bag, Tuesday: 212 pieces. Wednesday: 198. I look at every one. I have begun putting the cruellest at the bottom, where the damp gets in. A number have been spoiled. It is not against any regulation that I can discover, and I have written the regulations. Yours faithfully, O. Pell (Miss).

& pell3 | pell | after=2 days=4 | pell=burned
Madam or Sir, I return the enclosed umbrella, which you left in my office. I have taken a position in a tea shop. The clock there is right. I do not know that I shall ever get used to it. I bear no grudge. I did pass it, for nineteen years. O. Pell.
> Write back and say that you are sorry ; pellsorry=yes ; mercy+1 :: You wrote to Miss Pell at the tea shop, and said that you were sorry. She sent the letter back with one spelling corrected. She had kept the envelope.
> Leave it ; pellsorry=no :: Miss Pell sent back your umbrella. You did not write. There was nothing to say, and you did not say it.

& amsel1 | amsel | after=3 days=2 | amsel=safe
Honoured friend, The bell on my door is so loud that a customer has fainted. I have written to the family of the man with the watch. I said what I did. A grandson answered. He is a dentist. He says they had always wondered who it was, and will I look at a carriage clock? I am eighty-one years old and I have been crying in a shop. J. Amsel.

& amsel2 | amsel | after=3 days=2 | amsel=robbed
Sir or Madam, I found a gold watch of mine for sale in the window of another shop. It is engraved. I bought it back. It was the only thing which I minded. I expect that you did not read the back. One should always read the back. J. Amsel.

& wren1 | wren | after=3 days=4 | wren=safe
HELLO. Won on points at Vesper Corn Hall. Won on points at Saltgate. Lost at Cinderford but she was HUGE. Mags says do you eat. Tell her yes even if its a lie. They havent put it in the papers about my mother YET. I look every morning. I thought it would be worse, looking. W. Tarn.

& wren2 | wren | after=3 days=4 | wren=used
Do you still have that ticket? I dont want it. I only want to know where it is. W.
> Tell her that you burned it ; ticket=burned ; mercy+1 :: Wren wrote to ask whether you still had the ticket. You burned it in the grate at the Lantern, and sent her the ashes in an envelope.
> Tell her that you have it safe ; ticket=kept :: Wren wrote to ask whether you still had the ticket. You told her that you had it safe. She did not write back.

& reader1 | nobody | after=4 days=2 | answer=yes
A grey card, typed.
| We were so pleased to have your answer.
| There is no hurry whatever.
| You take your tea without. We have made a note of it.

& reader2 | nobody | after=4 days=2 | answer=no
A grey card, typed.
| Forty-eight point. We had to fetch a larger drawer.
| It has been put on the wall here. Nobody has ever said it to us before.
| Do wrap up. It is going to turn cold.

& reader3 | nobody | after=4 days=3 | answer=silence
A grey card. There is nothing at all on the front of it. You hold it to the light. Somebody has pressed a pencil on it, and thought better of it, and rubbed it out. It might have said *Are you there?*

& ida1 | ida | after=4 days=4 | ida=told,lied
Ten hours' work for ten hours' money, and a guard on the big press. It took nine weeks. We had your name down for a vote of thanks but it was amended, and then the amendment was amended, so you have got a biscuit tin. Lennie made the lid. He's all right. He tells people about the copper himself now, at meetings. He's getting to be a bore about it. Ida Marsh.

& ida2 | ida | after=4 days=5 | ida=silent
Cinderford Remand. I have worked out that there were eleven of them, and that somebody had the cards on the Wednesday. I have been over it, and I can't make the sum come out any other way. I'm not writing to shout. I only wanted it to be written down somewhere that I can count. I. Marsh.
> Go to the magistrate and swear to what you knew ; ida=freed ; mercy+1 :: You went before the magistrate at Cinderford and swore to what you had known on the Wednesday. They let Ida Marsh go at noon. She walked straight past you, and then she came back.
> Burn the letter ; idaburned=yes :: Ida Marsh wrote to you from the cells at Cinderford. She had worked it out. You burned the letter, and it had, of course, already been written down.

& ida3 | ida | after=4 days=4 | ida=late
They held me for two days and let me out. Forty people swore I had never left the bucket line, and one of them was a stranger that nobody has been able to find. I'm told that you've got a burn on your left hand. Come and have some tea. Ida Marsh.

& lisle1 | lisle | after=5 days=3 | lisle=kept
My dear, I wrote to my daughter. She took the first train. She has brought all of her photograph albums and a husband. He plays croquet like a man killing snakes. I have not had a card since. I believe that they simply have no idea what to say to me. Horace sends his regards. Augusta Lisle.

& lisle2 | lisle | after=5 days=3 | lisle=held
As requested, a report for the month. Two bishops. One bankruptcy. I trust that this is satisfactory. I trust that I have not left anything out. If I have left anything out I should be so grateful to be told. A. Lisle.
> Write back: you need not send any more ; lisle=released ; mercy+1 :: Mrs Lisle sent you her report for the month. You read it, and you heard yourself in it. You wrote and told her that she could stop.
> Write back: thank you. Next month as usual ; heldon=yes :: Mrs Lisle sent you her report for the month. You wrote back to say thank you, next month as usual. You were very polite.

& lisle3 | lisle | after=5 days=4 | lisle=opened
A postcard, with a palm tree. *I had thirty-one years of dusting and you ended it in a quarter of an hour. I was furious until about Tuesday. I have taken my own box to the seaside and thrown it off the pier. A small boy fished it out again, and I had to explain to him what bigamy was. A.L.*

& mags1 | mags | after=5 days=5 | box=opened
A white card, in pencil, under the door. *Somebody has been to Highmere. You have started looking at your own shoes. If there's something you want to ask then ask it. If there isn't there's soup. M.*

& bray | nobody | after=6 days=5 | ship=box,late,people
A letter from a Mr and Mrs Bray, in a black edge. *We understand that you were at Skerrin on the night. We only wish to know whether you saw our Constance, and if she had her blue coat on. It was new.*
> Tell them that you saw her, and it was blue ; bray=kind ; mercy+1 :: The parents of Constance Bray wrote to ask if she had her blue coat on. You said that she had, and that it had looked very well. You had never seen her in your life.
> Tell them that you do not know ; bray=true :: The parents of Constance Bray wrote to ask if she had her blue coat on. You told them the truth, that you did not know. They thanked you for it. They said that everybody else had been so certain.

& cello | nobody | after=6 days=6 | ship=people,both
A handbill: *CORN EXCHANGE, SALTGATE. Recital. A. Pruett, violoncello.* Somebody has written across it in green ink: *It is a little out of true since the water. I have been told that it is an improvement. There will be a chair for you in the front, every night, whether you come or not.*

& hale1 | hale | after=7 days=3 | hale=robbed
My dear fellow, or lady, no hard feelings about the wallet! Capital piece of work. I should however be obliged for the lock of hair. It isn't a scandal. It's the dog's. She was a very good dog. B. Hale (Sen.)
> Send back the hair ; halehair=sent ; mercy+1 :: Senator Hale asked if he might have back a lock of hair. It was the dog's. You sent it, by registered post.
> Have it framed ; halehair=kept :: Senator Hale asked if he might have back a lock of hair. It was the dog's. You had it framed.

& wren3 | wren | after=7 days=4 | bout=won,own
Went to see my mother. She SHOUTED. It was brilliant. She has got a really good shout, you can hear it across the water, some ducks took off. Then she made me a sandwich and stood behind my chair while I ate it. She didnt say anything but she had her hand on the back of the chair. W.

& wren4 | wren | after=7 days=4 | bout=thrown
Dear Sir or Madam, I am quite well. I have another fight on the ninth. I have been told which round. I hope that this finds you as it leaves me. Yours truly, W. Tarn.
> Go and get her ; bout=own ; wren=safe ; mercy+1 :: Wren sent you a letter with nothing in it, in somebody else's manners. You were on the next train. You said that you had been wrong, and you said it in the ring, in front of people. On the ninth she won.
> Wish her luck ; wrenluck=yes :: Wren sent you a letter with nothing in it, in somebody else's manners. You wished her luck.

& quire1 | quire | after=8 days=4 | quire=forgiven
Chapter Six is proving difficult: it is where the other department comes in. I have found eleven of the original girls. One of them is a bishop's wife now and she still remembers all her people. She asked after a Mr Tolley, of Vesper, who had wanted a pair of spectacles. I said I would find out. I found out! He got them! A. Quire.

& quire2 | quire | after=8 days=4 | quire=broken
A black-edged card from the University of Saint Orrin. *Dr Anselm Quire, in his sleep. No flowers. Donations of warm clothing may be left with the porter.* Somebody has added, in chalk, which has mostly come off: *He asked whether you had been in.*

& nora1 | nora | after=9 days=3 |
He's put on half a stone. He does the canteen accounts, twice. There's eleven of those clerks stopped on here, and they've started a choir, God help us. I asked Toby what it is you do all day, and he said, nobody's ever asked them to do it. I said, that's no answer. He thought about it and he said it was, though. Nora Finch.

& cal1 | calloway | after=10 days=3 | cal=free
I have been before the Superintendent. I took him through all of the drawers myself, in order. He asked me why I had never said. I told him that nobody had ever asked, and he said that it was his impression that I was the police. Edith has taken a flat over a dance hall. I can't sleep for the trombones. I would not have it otherwise. J. Calloway.

& cal2 | calloway | after=10 days=3 | cal=broken
There are three coffees owing at the Lantern in my name. Would you be good enough to see to them? I seem to have got out of the way of it. J.C.
> Pay for them, and go and find him ; calfound=yes ; mercy+1 :: Inspector Calloway had left three coffees unpaid. You paid, and went round, and sat with him. Neither of you said very much. It was three coffees' worth.
> Pay for them ; calfound=no :: Inspector Calloway had left three coffees unpaid. You paid for them. It came to seventy-five cents.

& sloane1 | sloane | after=11 days=3 | pardon=torn,left
I went to see the old woman in Cinderford. I had always just had her as an example. There isn't one. I had made her up. I went from door to door for two days looking for her, and do you know, I found nine. Perrin Sloane.

& sloane2 | sloane | after=11 days=3 | pardon=signed
A note on Ministry paper, very friendly. *So glad to have you on the side of the angels! The Commissioner tells me that he has nothing at all on you. He sounded quite wistful. P.S.* It takes you some time to work out that those are only his initials.

& crane1 | crane | after=11 days=5 | witness=spoke
The oranges here are not good. I have told them so. I have been put in charge of the kitchen garden, on account of my experience in management. A boy in the next cell asked me how one gets on in life. I said that I had no idea. I think it was the first sound advice that I ever gave. A. Crane.

& tarn1 | tarn | after=12 days=3 | fleet=sails,chose
On station off the wall. Fog. Morale indecent. The officer on the gate at Halcyon had to be told eleven times that we had really gone. His wife has stopped the sandwiches. Tell my daughter that I have learned to say it: I am proud of her, over. A. Tarn, Cdre.

& tarn2 | tarn | after=12 days=3 | fleet=stays
We sail on the tide. A. Tarn, Cdre.

& beatrix1 | beatrix | after=13 days=2 |
Darling, One hears that you are going up the line. Do take him a scarf. I sold everything in that room but the man who sat behind the curtain. He asked me what I thought of it all, and I talked for *two hours*. I have had three husbands, and nobody ever listened to me like that. It is quite the most dangerous thing about him. Yours, B.

& lark1 | lark | after=14 days=4 | ending!=chair
I am in the box room, on the settee. She has not said a word about it. She puts a card outside the door every morning, white, in pencil, and it has one question on it. So far I have been asked: whether I take sugar; what I make of the vicar; if I was frightened. I answer on the back. We think that by the spring we might try it out loud. E. Lark.

& lark2 | lark | after=14 days=4 | ending=chair
I hope the chair suits you. There is a trick to the left-hand castor. I hope that you will not mind my writing. I know that you will have read this before it was posted. I only wanted to ask you, because nobody asked me: what do you think? You need not answer at once. The train still stops, at ten to four. I had them leave the clock fast. E. Lark.
T;
