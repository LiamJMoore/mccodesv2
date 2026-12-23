<?php
/*
 * Everybody in The Fourth Column. To edit: the first line is
 *
 *     @ key | name | trade | face
 *
 * where the face is a number (the city's own drawing of that number) or a list of features for saga_face() in
 * engine/saga/pictures.php. The lines after it are where they stand with the player: the last one whose condition is
 * met is shown, so put the oldest first. 'ch>=5' means: from the closing of chapter 5.
 */
return <<<'T'
@ mags | Mags Dunmore | Keeps the Lantern | soul:mags
[ch>=0] Lets you the room upstairs. Rent is Friday.
[suspects=yes] Knows more about grey cards than she wants to. Told you not to write back.
[box=opened] Sent in a card on every lodger for twenty-two years. The one that she sent on you was a lie.
[box=shut] You have a box of hers. You have not looked in it.
[mags=forgiven] You know the worst thing she ever did. She knows that you know. There is soup.
[mags=cool] You say good evening on the stairs. She leaves a plate.
[mags=left] You gave the key back. She put on every light in the place.
[ch>=14] The Lantern has a sign that says CLOSED. She turns it round on Sundays, now. There is somebody in the box room.

@ finch | Tobias "Twice" Finch | Copyist, retired, twice | 9023
[ch>=0] Caught twice, married twice, and says things twice when he is nervous.
[ch>=2] Wrote out the harbour books by hand, two sets, and never asked who the second was for.
[ida=silent] Had a cough, the week of the fire. You both know what kind of a cough it was.
[ch>=9] At Slagworth, on approval, with Nora, who was his second wife and still is.
[finch2=hero] Forged the key to the Reading Room in an hour, under his first wife's nose. Remarkable sevens.
[finch2=square] Owned up about a Tuesday, in front of two hundred people.
[ch>=14] Keeps the canteen's books at Slagworth. Just the one set.

@ crane | Aldous Crane | Formerly of the harbour | 9045
[end=burn] An old man with a good table. You burned his books.
[end=give] In prison, where he has views about the cutlery. You put him there.
[end=keep] You dine with him on Thursdays. You have his books. He has never once asked for them.
[witness=vague] Told the committee eleven times that he could not say.
[witness=forced] Told the committee everything, because you leaned on him. He was very good at being leaned on. He had only ever seen it from the other end.
[witness=spoke] Told the committee everything, of his own accord, beginning with the oranges.

@ calloway | Inspector Calloway | Police, more or less | 9067
[ch>=0] Drinks one coffee a night and pays for it. Unusual among policemen.
[suspects_cal=yes] You asked him what his own card had said. He told you to mind how you go, and meant it.
[pulled=cal] Mislaid eleven drawers of evidence to pay for his sister's lungs. You read it in a book.
[cal=promised,bought] Asked you to fetch his sister down off a mountain. It took him eleven years to ask.
[cal=broken] You left his sister where she was. He has stopped counting out the exact change.
[calfound=yes] You left his sister where she was, and then went and sat with him. It was three coffees' worth.
[cal=free] Told them about the drawers himself. Suspended. Sleeps badly, on account of trombones, and will not hear a word against them.

@ grieve | Hollis Grieve | Good gloves | bg=2 skin=1 hair=0 coat=0 hat=brim hatc=0 brow=low mouth=flat extra=stubble
[ch>=1] Used to ask questions in alleys for Aldous Crane. Now he carries cards, at two dollars a time.
[grieve=beat] You left him sitting in the rain, and took his sack.
[grievepaid=yes] You robbed him, and he sent you the rest of the money. You sent it back. You are not quits, exactly.
[grieve=let] You walked him home once, in the rain, forty yards behind.
[grieve=fed] You bought him a dinner. He has a room now, with a tap.
[grieve=friend] Held the gate at Slagworth until everyone was through it. Has bought new gloves.
[grieve=dead] Held the gate at Slagworth. You have his gloves.

@ wren | Wren Tarn | Boxes | bg=3 skin=0 hair=2 coat=4 hat=short brow=high mouth=set extra=plaster
[ch>=3] The girl from the bag. Hits twice as hard as you do.
[wren=safe] You sent her home with nothing. She writes. She presses quite hard.
[wren=used] You sent her into it with a clock under her arm. There is a white line through her lip.
[wren=crossed] You told her what you thought of thieves. She thought that you were the one person who wouldn't.
[bout=thrown] Lay down in the sixth because you told her to. Very polite, since.
[bout=won] Won the belt at Port Meridian. You said one word, and it was the right one.
[bout=own] Won the belt at Port Meridian, in the ninth, for reasons of her own.

@ pell | Miss Ottoline Pell | Tide clerk, Saltgate | bg=1 skin=5 hair=4 coat=2 hat=bun brow=high mouth=small extra=glasses
[ch>=2] Passed a bag for nineteen years and never looked in it.
[pell=covered] You robbed her very thoroughly, to save her having to explain. She has written for the names.
[pell=friend] Looks at every card in the evening bag now, and puts the worst ones where the damp gets in.
[pell=burned] Lost her place over a bag that you took. Works in a tea shop, where the clock is right.
[pellsorry=yes] Lost her place over a bag that you took. You wrote to say so. She corrected the spelling.
[ending=coats] In charge of the post at the Halt. All of it goes out on time, by the one clock.

@ amsel | Josef Amsel | Clocks mended, Vesper | bg=0 skin=0 hair=4 coat=1 hat=bald brow=high mouth=small extra=loupe
[ch>=3] A bad person who was being reminded. His own words.
[amsel=safe] Has put a bell on the door, and written to the family of the man with the watch.
[amsel=robbed] You cleaned him out while he was putting the kettle on. He bought back one watch, and minded only that.

@ ida | Ida Marsh | Steward, Cinderford | bg=5 skin=2 hair=0 coat=1 hat=scarf brow=low mouth=set extra=pencil
[ch>=4] Counts hands. Has never yet miscounted.
[ida=told] You told her all of it, brother included. Nobody died.
[ida=lied] You said there were ten. She knew there were eleven.
[ida=silent] Went to prison for a fire that you knew about on the Wednesday.
[ida=late] You had come for a press. You spent the night on her bucket line instead.
[ida=freed] You let her go to prison, and then went and told a magistrate the truth. She walked past you, and came back.
[ending=coats] Saw to the window.

@ lisle | Mrs Augusta Lisle | A bank at Highmere | bg=4 skin=5 hair=4 coat=4 hat=bun brow=high mouth=smile extra=pearls
[ch>=5] Kept four thousand secrets under an orangery, and dusted them.
[lisle=kept] Has her daughter back, and a son-in-law who plays croquet like a man killing snakes.
[lisle=held] Writes to you on the first of the month, in a small bright voice.
[lisle=released] Used to write to you on the first of the month. You told her that she could stop.
[lisle=opened] At the seaside. Threw her own box off the pier.

@ voss | Keeper Voss | The Skerrin light | bg=1 skin=1 hair=5 coat=2 hat=cap brow=low mouth=flat extra=beard
[ch>=6] Was asked, nine nights in the year, to be asleep.
[keeper=stays] Has not let the lamp go out since. They say you could read by it in the next county.
[keeper=gone] Went on the noon boat. A girl named Morwenna keeps the light now, and does it properly.

@ hale | Senator Barnaby Hale | The last honest thing | bg=2 skin=5 hair=3 coat=0 hat=slick brow=high mouth=smile extra=moustache
[ch>=7] Had so many cards that he was proud of them.
[hale=talked] Told you what he had done to the Commodore, as an example of his judgement.
[hale=robbed] You have his wallet. He would like it known that there are no hard feelings.
[halehair=sent] You gave him back a lock of the dog's hair. He speaks of you, in company, with tears in his eyes.

@ quire | Dr Anselm Quire | Saint Orrin | bg=5 skin=0 hair=4 coat=3 hat=wild brow=high mouth=small extra=glasses
[ch>=8] Wanted to know who was cold. Invented the rest by accident.
[quire=forgiven] Writing down what it was for. Has got as far as Chapter Six.
[quire=public] Gives the lecture every Tuesday, without notes, to a full house. They have stopped throwing things.
[quire=broken] Asked you what one does. You told him.
[ending=coats] Eighty-eight. Goes round the desks at the Halt, touching things.

@ nora | Nora Finch | The canteen, Slagworth Main | bg=0 skin=3 hair=1 coat=4 hat=scarf brow=low mouth=set extra=none
[ch>=9] Counted the plates when nobody else had. Has her husband back, on approval.
[pit=both] Wrote down eleven thousand names in one night, and did the breakfasts.

@ edith | Edith Calloway | Room forty | bg=3 skin=0 hair=1 coat=1 hat=bun brow=low mouth=smile extra=pencil
[ch>=10] Sat still for nine years, and kept a file on the people who keep the files.
[edith=asked] Wanted to go dancing, and then to bring down a government. Is doing them in that order.
[edith=taken] You carried her off a mountain without asking what it would cost. She sends you postcards all the same.
[edith=left] Still up there. There is one window lit.

@ sloane | Perrin Sloane | Undersecretary, Carrow | bg=3 skin=5 hair=0 coat=0 hat=slick brow=high mouth=flat extra=tiepin
[ch>=11] Meant every word. That was what frightened you.
[pardon=signed] You told him the way. He was very nice about it.
[pardon=left] You left him looking at the back of a photograph.
[pardon=torn] You tore it across twice. He had it typed out again, in case.
[ending=register] Head of the National Register. It has a leaflet.
[ending=coats] On probation, by the door. Goes out in the evenings and knocks.

@ tarn | Commodore Adela Tarn | Halcyon Sound | bg=3 skin=0 hair=2 coat=2 hat=naval brow=low mouth=flat extra=ribbons
[ch>=12] Had an order, and a doubt. She put the order in the safe.
[fleet=sails] At sea, because you gave the word.
[fleet=chose] At sea, because they took a vote on it. Thirteen to one. It was the parrot.
[fleet=stays] We sail on the tide, says the officer at the gate.

@ beatrix | Mme Beatrix | Sole auctioneer, Quillon | bg=2 skin=3 hair=0 coat=0 hat=tall brow=high mouth=smile extra=earring
[ch>=13] Was the first Mrs Finch. Can sell anything. Sold him.
[folio=forged] Knew his sevens the moment she saw them, and brought down the hammer.
[folio=given] Found that she had a prior claim.

@ lark | Emmett Lark | The lodger | bg=5 skin=5 hair=2 coat=1 hat=none brow=high mouth=smile extra=ink
[ch>=4] Clever. Lonely. No wind. You have his hat.
[pulled=lark] Never had a line ruled under him. You looked.
[ch>=13] The Reader.
[ch>=14] In the box room, on the settee. By the spring they may try it out loud.
[ending=chair] He writes to you. You have always read it already.
[ending=coats] Works at the Halt, first three columns removed. Home for the holidays.

@ dot | Dot Pellew | Night operator | 0
@ grice | Foreman Grice | Printing, bells and shouting | bg=2 skin=1 hair=5 coat=1 hat=bald brow=low mouth=flat extra=moustache
[ch>=4] Thought that they were just very formal people.
[grice=saved] You held up a ceiling for him. He sends a turkey at Christmas.
@ nobody | Nobody in particular | | 0
T;
