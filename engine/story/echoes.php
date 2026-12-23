<?php
/*
 * What the city remembers: small remarks on pages that have nothing to do with either story, for players who did something in one.
 * Who hears what, and how often, is in engine/mods/Remembered.php.
 *
 *     @ place                          court, ring, bank, lantern, street, or train:N for getting off in city N
 *     [bout=won] wren | A sentence.    the condition, whose face goes with it (- for nobody's), and the words
 *
 * The conditions are those of the long story (engine/mods/Saga.php), over the choices of both stories and the moments of the first.
 * Where one thing in a story undoes another the line says so: nobody who is dead leans on the ropes, and Mags is not warm to somebody who left.
 * Every line needs one that only somebody who did the thing can meet, so that nobody is told about a chapter they have not read.
 */
return <<<'T'
@ court
[end=give;cal!=free] calloway | Inspector Calloway is at the back, where the police sit. He nods to you. He does not do that for the other accused.
[end=burn;cal!=free] calloway | Inspector Calloway is at the back, with his hat on his knee. "I hear it was a cold night," he says, "the night you had that fire." He leaves it at that.
[end=keep;cal!=free] calloway | Inspector Calloway is at the back. He looks at you as he would look at a bank with the door open.
[page=june;cal!=free,broken] calloway | "June," says Inspector Calloway, going past you in the corridor with a file. It is as near as he comes to wishing anybody luck.
[page=coffee;cal!=free,broken] calloway | Inspector Calloway is at the machine in the corridor. He puts in a nickel. He looks at you, and he puts in another, and hands you the cup.
[cal=promised] calloway | "I can't sit with you," says Inspector Calloway. "You know why." He sits exactly one row behind.
[cal=bought] calloway | Inspector Calloway sees you, and feels for his wallet, and sees you see it. He goes and stands in the corridor.
[cal=free] calloway | There is a man in the public seats without a warrant card. It is Calloway. He has brought sandwiches, and one of them is for you.
[cal=broken] calloway | Inspector Calloway is giving evidence next door. You can hear him through the wall. He gets a date wrong, and nobody but you would know what that means.
[witness=spoke] crane | An old man has left an orange at the desk for you, says the usher. He did not give a name. He had asked whether they would peel it.
[witness=forced] crane | You hear somebody say yes in the next court, several times, quite quickly. You know the voice. You taught him that.
[pardon=signed] sloane | There is a note on your folder in very good ink. The clerk will not say what it says. He has started to call you by your surname, and he gets up when you come in.
[pardon=torn] sloane | The clerk of the court has two halves of a sheet of paper in a glass frame, and will not say how he got them. He is extremely polite to you.

@ ring
[bout=won] wren | They have nailed up a photograph of Wren Tarn with the belt. Somebody has written under it, in chalk, what you said to her. It is one word long.
[bout=won] wren | "You're the one from the Tarn girl's corner," says the man who takes the money. He waits. "What did you *say* to her?" You tell him. He is disappointed. He had hoped for a trick.
[bout=own] wren | They have nailed up a photograph of Wren Tarn with the belt. The man who takes the money tells you about the ninth round. He was not there. You were, and you let him.
[bout=own] wren | Two old men by the ropes are arguing about the ninth. "It was her own idea," says one. "It's never their own idea," says the other. You could settle it.
[bout=thrown] wren | "Sixth round," says the man who takes the money, to nobody, when you come in. "I had a dollar on that girl." He gives you your change one coin at a time.
[bout=thrown] wren | There is a pale square on the boards where a photograph of Wren Tarn used to be. Nobody is standing near it.
[alley=stood;grieve!=dead] grieve | A man with a big coat and mended gloves is leaning by the ropes. He looks at the middle button of your coat, and he touches his hat.
[bag=held] wren | Somebody has chalked a line on the boards, about a yard in front of the wall. It is how far you slid, they say, the first time that you held a bag for the girl with the plaster. New people have to stand on it.
[bag=hit] mags | There is a chalk mark on the floor by the practice bag, an inch long, with your name on it. "She came in and measured it out," says the man with the towels. He means Mags.
[bag=sat] wren | "Mind," says the man with the towels, when you go near the practice bag. He tells that story to everybody. In it you go a good deal further.
[bag=ducked] wren | Two boys are taking it in turns to stand still in front of the practice bag and move at the last moment. It has a name now. It is your name.
[bag=clipped] wren | There is a wet sponge on the hook by the practice bag, with your name over it. You have never asked who keeps it wet.
[wren=safe] wren | There is a letter for you from Wren Tarn, care of the man with the towels. She writes as she hits. You could read it from the back of the paper.
[wren=used] wren | There is an old pair of Wren Tarn's gloves on a hook, and a clock key hanging on the same nail. Nobody can tell you who put it there.
[wren=crossed] wren | There is a hook here with Wren Tarn's name over it, and it is empty. Her towel has been folded and left on yours. It is very clean.

@ bank
[end=keep] crane | The man with the moustache asks if you would care to go down and see that your green books are comfortable. He has never asked anybody else. He has never asked you what they are.
[end=burn] - | A woman you have never met lets you go in front of her at the counter. You ask her why. "No reason," she says. She holds on to your sleeve a moment longer than that.
[end=give] calloway | The man with the moustache lowers his voice. The police have had one of the boxes opened, he says, and it was empty. "Mislaid," you tell him. He writes that down.
[box=shut;mags!=forgiven,cool,left] mags | You keep a small tin box here, with a name on it that is not yours. The man with the moustache brings it up without being asked, so that you can see it is still shut.
[box=opened] mags | "Nothing else to go in the box?" says the man with the moustache. There is a white pencil line along the edge of the counter. You think about that all the way to the door.
[lisle=held] lisle | It is the first of the month in the queue, somehow, whatever the date is. A small bright voice behind you is asking for an envelope. When you look round it is somebody else.

@ lantern
[mags=forgiven] mags | "Sit down," says Mags. "You're in my light." There is soup. There are two spoons with it, and she takes one of them.
[mags=forgiven] mags | There is a white pencil behind the bar. Mags uses it to do the crossword. She lets you see her do it.
[mags=cool] mags | Mags puts a plate at the end of the bar, where you will have to pass it. She goes and finds something to do in the cellar until you have.
[mags=left] mags | Every light in the Lantern is on. "It's a waste," says Mags. She has your old key on the hook behind her, and she has not let the room.
[drink=coat;mags!=cool,left] mags | "I saw a coat today," says Mags. "It had a lining. I thought, no. The other one was better."
[drink=quiet;mags!=cool,left] mags | Mags fills your glass and does not ask you anything. She does it as other people would shake your hand.
[drink=nothing;mags!=cool,left] mags | "Anything follow you in?" says Mags. She says it whenever you come through the door. It has become a sort of joke.
[stairs=sneeze;ch>=5;mags!=cool,left] mags | There is a clean handkerchief beside your glass. "For the cold," says Mags. It has been a long time, and she has never let go of it.
[stairs=cap;mags!=cool,left] finch | There is a flat cap on the hook, and it would fit a boy of nine. "Yours, I think," says Mags. She has not smiled. You have to put it on before you get a drink.
[stairs=landing;ch>=5;mags!=cool,left] mags | "I was going to say something to you once, on those stairs," Mags tells you. "About three towels. And then you asked me about the gas."
[ending=morning,ashes,ferry] lark | There is a plate being kept warm on the end of the bar, with a white card propped against it. "He'll have it when he's answered," says Mags. You are not meant to read the card. It wants to know about the vicar.
[ending=register] - | There is a leaflet from the National Register on the bar. Mags is using it under a table leg. "It's the right thickness," she says. "I'll say that for it."
[ending=chair] mags | Mags wipes the bar in front of you, and stops. "You knew I was going to say that," she says. She had not said anything.

@ street
[grieve=fed] grieve | A man in a big coat steps off the pavement to let you by, and lifts his hat. His gloves have been mended by somebody who cannot sew. He is on his way in to his dinner.
[grieve=beat] grieve | A man in a big coat sees you, and crosses over. He is not afraid of you. He is just tired of getting wet.
[grieve=let] grieve | There is a man in a big coat, forty yards ahead. He looks round. When he sees who it is he slows down, so that you can keep up.
[grieve=friend] grieve | "Evening," says a voice like a drawer closing. New gloves. Hollis Grieve walks with you as far as the corner, on the outside, and does not mention why.
[grieve=dead] grieve | The gloves are in your pocket. You were not going to put them on. It is only that it is cold, and that they were very good gloves.
[alley=button] grieve | You put your hand up to your top button. It is still on. You do that at every alley, and you do not suppose that you will ever stop.
[end=burn] - | Somebody holds a door for you. You have never seen them before. They look as though they had been waiting some time for the chance.
[end=keep] crane | An old man at the window of a restaurant with no prices lifts his cup to you as you go by. You find that you have lifted your hat.
[search=back,stay] - | A shopkeeper is moving everything in his window about an inch to the left. You watch him do it. You would very much like to know who told him.
[blind=cabbage] - | A cat falls off a drainpipe, gets up, and looks round to see who saw. You look the other way. You know how it is.
[left=window] - | There is a laundry van at the kerb with a dent in its roof in the shape of a person. You could lie down in it and it would fit.
[left=straight,crooked] - | There is a picture for sale in a window, a harbour with a clean sky. It is hanging crooked. You go back, and stand there for a while with your hands in your pockets.
[wren=used,crossed] wren | A poster on a wall: TARN, in red letters, and a date that has gone by. Somebody has drawn a clock on it.
[ending=morning] - | The postman says it has been a strange year. All those grey envelopes, and nobody has complained about a single one. "One lady kissed me," he says.
[ending=ashes] - | There is ash on the window sills when the wind is from the north. People have stopped brushing it off. A child has written her name in it.
[ending=register] - | A man in a good suit is going from door to door with a list. He crosses the road when he sees you, and he comes back when you have gone.
[ending=chair] - | A woman drops her purse, and you have told her what was in it before you have picked it up. She thanks you. She walks quite fast.
[ending=ferry] - | Three women go by with the same grey coat on, in the same grey wool. They are laughing so hard that they have to hold each other up.
[ending=coats] - | There is a coat on the railings with a ticket pinned to it. It says TAKE THIS IF YOU ARE COLD. It is written on the back of a grey card.

@ train:2
[pell=covered] pell | The two clocks on the customs house still do not agree. There is a new pane in one of the windows, and a card in it: BROKEN IN THE COURSE OF A VERY THOROUGH ROBBERY. O. PELL.
[pell=friend] pell | A woman in glasses at window two sees you come off the train. She takes a grey card out of the bag, holds it up to the light, and puts it carefully where the damp gets in.
[pellsorry=yes;pell=burned] pell | There is a table laid for you in the window of the tea shop. It has a clock on it, and the clock is right. "You spell it with two m's," says Miss Pell.
[pellsorry!=yes;pell=burned] pell | There is a tea shop by the station with a woman in glasses at the till. She sees you, and she looks at the clock. She gives you the time to the second. She does not give you anything else.

@ train:3
[amsel=safe] amsel | You can hear the bell on Mr Amsel's door from the platform. He has had it made louder. He waves at you with a very small screwdriver.
[amsel=robbed] amsel | There is a clock shop by the station with one watch in the window. It is not for sale. The man behind the glass sees you, and goes in to put the kettle on, and does not come back until you have gone.

@ train:4
[ida=told] ida | There is a new sign up at Grice and Company, and a full bucket on every landing. Somebody is at the window, counting heads as they go in. She gets to you. "And one," calls Ida Marsh.
[ida=lied] ida | A boy called Lennie takes your ticket. His sister is standing behind him, watching him do it. "Count your change," says Ida Marsh. She has her eye on him. She has her eye on you as well.
[ida=silent] ida | A man on the platform tells you all about the fire at Grice and Company, and about who went to prison for it. "And somebody knew," he says. "That's what gets me."
[ida=late] ida | There is a row of buckets along the wall at Grice and Company, painted red. Yours is the ninth. They have put a number on it, and nobody else is allowed to use it.
[ida=freed] ida | Ida Marsh is on the platform with a crowd round her. She sees you and she goes on talking. She does not go on quite so loudly until you are past.

@ train:5
[lisle=kept] lisle | There are hoops on the lawn at the top of the hill. A big slow dog comes all the way down to look at you. It has a label on its collar: IF THIS IS WHO I THINK IT IS, THERE IS CAKE.
[lisle=held] lisle | There is an envelope for you at the station. It is not the first of the month. It says that she had only wanted to be sure of being in time.
[lisle=opened] - | The orangery at the top of the hill has no glass in it. People go up there on Sundays and sit among the trees. Nobody lowers their voice any more, and it is a noisy hill.
[lisle=released] lisle | A lady with pearls is feeding the pigeons. "I've nothing for you," says Mrs Lisle happily. "Isn't it nice? I have nothing for you at all."

@ train:6
[hale=talked,wary] hale | A band is playing on the platform, and it is not for you. Senator Hale shakes your hand all the same. He shakes everybody's hand, and then he counts his fingers.
[hale=robbed] hale | Senator Hale is on the platform. He shakes your hand warmly, and pats his jacket, and then he laughs and pats it again. He has the wallet on a chain.
[bout=won] wren | They have named a sandwich after Wren Tarn at the station buffet. It has everything in it. The man will not take your money.
[bout=own] wren | They have named a sandwich after Wren Tarn at the station buffet. It is supposed to have six things in it. She made them put in nine.
[bout=thrown] wren | A man at the station buffet is telling a story about the sixth round. He sees you, and he starts to talk about the weather.

@ train:7
[ship=people] - | A man on the platform is playing a cello, badly, with the case open for pennies. He gets up when he sees you. He does not stop playing. It is not easy to do both.
[ship=both] - | There is a board at the harbour with the name of every soul who came off the *Good Intent*. Under it somebody has added one that was not on the ship. It is yours.
[ship=box] - | There is a board at the harbour. It has the names from the *Good Intent* on it. You find that you know how many there are without counting, and you do not stop.
[ship=late] - | A diver has brought up a box off the reef. It was full of sand. He offers to sell it to you, and you very nearly say yes.
[keeper=stays] voss | You can see the Skerrin light from the train, an hour before you are there. It is the middle of the day. He says that he likes to be sure.
[keeper=gone] - | The light on Skerrin is the first thing you see. A girl in oilskins is hanging washing off the gallery. She has put a flag up. It is a tea towel.

@ train:8
[quire=forgiven] quire | An old man at the station bookstall is asking whether they have Chapter Seven yet. "You have not written it, Doctor," says the girl. "Ah," says Dr Quire. "No. I thought that it was very quiet about it."
[quire=public] quire | There is a queue all the way from the station to the lecture hall, and it is only Dr Quire. It is a good lecture, they tell you. He gets it wrong in the middle, on purpose, and waits.
[quire=broken] quire | There is one seat on the platform at Saint Orrin that nobody uses. An old man has it. He is not waiting for a train. He asks you, quite politely, what one does.
[reader=duel] - | A very small boy in a gown bows to you on the platform, takes two steps back, and draws a ruler. They have started to do it in their socks.

@ train:9
[pit=men] nora | A man who is selling papers will not sell you one. He gives it to you. So does the next one. There were two hundred and twelve of them, and you had not thought that they would all have jobs by now.
[pit=books] - | There is a wall at the station with names on it, all the way along, and people stand and look for theirs. Someone has left room for the ones who did not come up. It is quite a lot of room.
[pit=both] nora | They have painted the names on the station wall, from one end to the other. Eleven thousand. Somebody is up a ladder, checking the spelling, and she tells you that you are standing in the way of the G's.

@ train:10
[edith=asked] edith | A postcard is waiting for you at the ticket office, with a dance hall on the front. "You did ask," it says, and nothing else. It has been stamped at a ministry.
[edith=taken] edith | You look up at the Sanatorium. One of the windows is dark, and it is wide open. Somebody has hung a man's cardigan out of it by one sleeve, and it is waving at the trains.
[edith=left] edith | You look up. There is one window lit, very high on the mountain. There always is. You turn up your collar, and you do not wave, and then you do.

@ train:11
[pardon=left] sloane | There is a photograph for sale at the station, the usual one, of the Undersecretary at his desk. He is looking at the back of something. You are the only person who knows what is on the front.
[pardon=signed] sloane | Your ticket has been paid for. So has your breakfast. "With the Undersecretary's compliments," says the guard. He is standing very straight.
[pardon=torn] sloane | A man in a tiepin is waiting on the platform with a folder. It has been typed out again. He does not say anything. He only lets you see that he has it with him.
[witness=spoke] crane | A boy has a fruit stall outside the station. It is new. There is a sign on it, in a careful old hand: TAKE ONE. The oranges are peeled.

@ train:12
[fleet=sails] tarn | There is nothing in the Sound but water, and grass floating on it in the shape of ships. A boy has a telescope. He lets you look. It is just more water.
[fleet=chose] tarn | The fleet is out. They hold a vote every morning now, by flags, about what is for breakfast. You can follow it from the platform. It is going to be eggs.
[fleet=stays] tarn | Thirty-one grey ships, exactly as you left them. The grass on the ropes has come into flower. "We sail on the tide," says the officer at the gate, and he looks at his boots.

@ train:13
[duel=won] - | A tailor is waiting for you on the platform with pins in his mouth. The Maestro has sent him again. It seems that a champion's sleeves cannot be left as they are.
[duel=lost] - | A surgeon lifts his hat to you on the platform. He has your scar in his book, he says, on the page facing the Maestro's best work. He would like to know if it still hurts when it rains.
[duel=stood] - | They do it here now with the sword on the floor. It takes all afternoon. An old gentleman on the platform tells you that it is not a sport any more, and that he has never missed a day.
[folio=forged,given] beatrix | Madame Beatrix is seeing a crate on to a train. She gives you two fingers to shake, and she looks at your hand afterwards. "He has better sevens than you," she says.
[folio=stolen] beatrix | "No refunds," says Madame Beatrix, going by in a very tall hat. She has not turned her head. "I only mention it. The gentleman asked."

@ train:14
[ending=ashes] - | The Reading Room has no roof. There is a stove standing in the middle of all that floor, still warm, and people come from a long way off to hold their hands out to it.
[ending=morning] - | Six hundred thousand empty drawers. They are giving them away at the station, one to a person. People grow lettuce in them.
[ending=coats] quire | There is a queue outside the Reading Room, and every person in it is carrying a coat. There is another queue on the other side of the building. That one is not carrying anything yet.
[ending=ferry] - | There is a lamp on the sea wall, and nobody has been told to light it. It is lit every night. You have asked. It is never the same person.
[ending=register] sloane | The Reading Room has a new sign and a waiting room. You take a number. The man at the desk already knows what you have come about. He has a leaflet for it.
[ending=chair] - | They all stand up when you come in. You wish that they would not. Your chair is where you left it, at the end, under the lamp, and it is a little bit warm.
T;
