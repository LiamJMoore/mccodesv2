<?php
// The people further up the line: Port Meridian to Aldervane. How these are written is explained at the top of engine/mods/Souls.php.
return <<<'TXT'
@ dinah | Dinah Marchbanks | Dinah | Croupier, table nine | she | city=6 temper=sharp door=mark sweet=solly
is: Has never bet on anything in her life, having seen it done.
stranger: A woman in black sleeves, shuffling a pack of cards with no cards in it
taste: heists+2 crimes+1 races+1 fights+0 votes-1 mug-1 trade+1 bosses+0
loves: Thousand Dollar Chip, Silk Scarf, Single Black Pearl, Naval Rations
hates: Tin of Plasters, Bicycle Chain
ties: imogen+35 solly+20 duke+15 cosimo+10 bill+20
day: 5-13 * * - | The Meridian, staff floor | asleep, with a card under the door
day: 13-17 1-5 * strip | The dealers school | teaching nineteen people how to lose somebody else's money
day: 13-17 67 * docks | The pier | walking to the end of it, and back, and not one step further
day: 0-24 * rain strip | The Meridian, table nine | dealing to eleven wet men and a widow
day: 0-24 * * strip | The Meridian, table nine | dealing
of imogen: "We were at school together. I was thrown out for the cards, she was thrown out for having no fees. She told them that it was for losing to me. She has always had manners."
of solly: "He comes to table nine on a Monday, puts one dollar on red, and tells me that I look tired. It is a dear way of saying it. He could just say it."
of duke: "He played one hand, in thirty years. He held eleven and he stuck. 'I would only be greedy,' he said. I have never got over it."
secret: Dinah Marchbanks can deal any card she likes, and once a year she lets somebody ruined win it all back
msg red: Your friend with the shaking hands was in. Table nine. He won for an hour and then the wheel got tired, and I told him that it was closing. It was half past ten. He has gone home. Do not get used to it.
# first | Cards with no cards | first
Her hands are going, on the bar. She cuts, she riffles, she deals. There is nothing there. "Pick one," says the woman, and fans out the air in front of you. She is not smiling, but it is close by.
> Pick one, and look at it | w+6 t+4 | "Nine of hearts," she says. You had got the nine of hearts. You are quite certain of it. "Marchbanks," she says. "Dinah. Do not ever sit down at my table. I like you."
> "Is it a clean pack?" | w+5 t+4 | "It is the only one in Port Meridian," says the woman. She squares it off and puts it away in her sleeve. "Dinah Marchbanks. You may call me Dinah, when I am not working. So, never."
> "I do not gamble." | w+4 t+5 | She turns right round on her stool, to get a look at you. "Say it again," she says. "Slower." Later on you find that she has paid for your drink. "Dinah," says the note.
# hands | A man at table nine | once t=8
"He has been in for four nights," says Dinah. "Big hands. They shake. He has lost the car, the shop, and what was in the shop. The house sends him sandwiches. When the house sends you sandwiches you want to look at what is left in your pockets." She is counting something, on no cards.
> Go and sit with him | w+5 t+5 msg:red:36 | You lose nine dollars, and learn about his wife. He has not told her. You walk him round the block. When he goes back in he has got his coat on, at any rate.
> "Can you not make him win?" | w+3 t+6 msg:red:36 | "What a thing to say," says Dinah Marchbanks. She looks at you for as long as it takes to turn a card. "What an actionable thing to say."
> "It is his own look-out." | w-2 t+1 | "That is what it says on the wall," says Dinah. "In brass. I polish it."
# once | Once a year | once t=20 after=hands secret
"I could put you down any card you like," says Dinah. "I have been able to since I was nine. I have never done it, not for the house, not for me. If I started I should not know what I was." It is five in the morning, and somebody is hoovering the roulette. "Except for one night in the year. I do not pick the night. Somebody sits down, and I think, oh, it is you."
> "What do they do?" | w+6 t+6 | "They think it is luck," she says. "They go out of here as if God had touched them. Nobody ever comes back. That is how I know that I was right about them."
> "Was it ever Imogen?" | w+6 t+7 | "Twice," says Dinah. "She lost it all again by breakfast. It was a teaspoon and a brooch. I never saw anyone so happy." It is quite a while before she stops smiling.
> "The house would pay to hear that." | w-9 t-10 g+30 | "The house," says Dinah Marchbanks, "sends sandwiches." Next day there is one at your door. It is very well made. You do not eat it.
# pier | The end of the pier | by=day
"Eleven hundred and four," says Dinah. It is how many steps there are to the end. "It is a comfort. It is the only thing in this town that comes out the same every time." The sea is going up and down below, taking everybody's money.
> Count them back with her | w+5 t+3 | "Eleven hundred and five," you say. She stops dead. She makes you go and do it again. It was a child's shoe, on the last plank. You are forgiven, just.
> "What is past the end?" | w+4 t+4 | "I have never liked to ask," says Dinah. She looks for a minute, though. She looks quite hard.
# school | Nineteen hopefuls |
"Never look at their faces," Dinah is saying to the class. "Look at the hands. The face will tell you what he would like to have. The hands will tell you." Nineteen pairs of hands go under nineteen bits of table.
> Put yours on the table | w+5 t+4 | They all look. "Well?" says Dinah. A small girl at the back puts her own hand up. "Been hungry," she says. "Not now, though. Lost something, off that finger." Dinah gives her the first white jacket of the year.
> Sit in, and deal a hand | w+4 t+2 | You turn over your own. It has got two aces of spades in it. Nobody knows how, least of all you. "You will go a long way," says Dinah, "and I should start now."
# round | The odds on the sixth | once did=bout=won,thrown,own
"I do not bet," says Dinah Marchbanks. She is dealing to an empty table. "I keep a book of what I would have done. The night of the Tarn fight I had her down for the sixth." She turns over a card. "Everybody in this town had her down for the sixth. There were only two people who could have known any different, and she was one."
> "Were you right?" | w+3 t+3 | "I am always right about the money," says Dinah. "I am never right about people. It is why I do not bet." She squares up the pack. "I wrote down your face, that night, though. In case it was ever worth something."
> "It was up to her." | w+4 t+4 | "It never is," says Dinah. "In this town?" She looks at the card that she has turned over. She puts it back without showing you. "I should like to think so," she says.
> "What have you got me down for?" | w+4 t+2 | She gets out the book, and finds the page, and looks from it to you. "I would have lost," says Dinah. It seems to have cheered her up.

@ solly | Solly Brandt | Solly | Cut man, and corner of last resort | he | city=6 temper=warm door=fight sweet=dinah
is: Has stopped more blood than the infirmary, with a good deal more talking.
stranger: A little man with a bucket, telling a large one that he is doing lovely
taste: fights+2 gym+2 bosses+2 mug-1 crimes+0 heists+0 races+0 cases+0
loves: Roll of Bandage, Smelling Salts, Middleweight Belt, Pot of Tea, Red Carnation
hates: Loaded Glove, Cut Throat Razor
ties: dinah+35 duke+45 ottilie+0 nettie+10 bill-10
day: 2-9 * * - | A room over the Garden | asleep, sitting up, with a towel on his shoulder
day: 9-15 1-5 * yard | The Garden, by day | sewing up gloves, with four needles in his mouth
day: 15-18 * * market | The Market | getting ice, and a story, off the fish man
day: 9-15 67 * docks | The front | on a bench, with a paper bag, for the pigeons
day: 0-24 1 * strip | The Meridian, table nine | putting one dollar on red
day: 0-24 * * yard | The Garden | in the blue corner, whatever colour it is
of duke: "He got up at nine. The referee says ten, and the Duke gets up. I have thought about it every night for thirty years. I never saw a man fall down so tidy."
of dinah: "I go in Mondays. A dollar, red, and I look at her. If I win, I have to go again. If I lose, I have to go again. I think I have a system."
of bill: "She did my shoulder. I asked for a swallow. I got a swallow being sick. She said that was how I looked."
secret: Solly Brandt knows the Duke threw the tenth round, because he saw the girl's doctor paid, and he has never told the man who won
msg bag: Here, your lad with the bad eye, he is in the infirmary, and he can see out of it. I sat with him. He would like to know who told the ref. I said that a bird did.
# first | Doing lovely | first
"You are doing lovely," the little man says to a very large one, who is holding on to a post. "It is nothing. It is a scratch. Do not look down." He sees you. "You! Hold this." It is a towel. There is an ear in it, more or less.
> Hold it, and tell the big man he is winning | w+7 t+5 | "Am I?" says the big man, and he goes out and does it. "Brandt!" the little one shouts at you, over the bell. "Solly! Where have you BEEN?"
> Hold it, and shut your eyes | w+5 t+3 | "That is right," he says kindly. "I still do. You do it by feel." When it is all over he shakes hands with you, and you wish he had washed first. "Solly Brandt."
> "He should stop." | w+4 t+6 | The little man looks at you hard. Then he throws the towel. Both of them shout at him. "You are right," he says that night. "They will thank you when they are fifty. They will not know it. Brandt. Solly."
# eye | The left eye | once t=8
"There is a boy tonight," says Solly. "Twenty. That left eye. I can shut it for him so he will get through the six. I am very good. That is the trouble. If I was no good, they would have to stop it." There are eleven kinds of swab in his box, all in a line.
> Go and have a word with the referee | w+6 t+6 msg:bag:40 | He is a careful man, with a mortgage. You are gentle with him. It is stopped in the second, and the boy cries, and calls everyone he can see out of the other eye a crook.
> "Be a bit worse at it." | w+5 t+5 msg:bag:40 | He looks at his hands. "Forty years," says Solly. He has a swab in there with nothing on it. "Oh dear," he is heard to say, in the second. "Oh dear, oh dear."
# tidy | It was very tidy | once t=20 after=eye secret
"Can I tell you what I saw?" says Solly Brandt. "It was the night of the Meridian fight. I am in the corridor and there is a doctor there, with his hat on, and somebody puts an envelope in his hand. It was Con Rafferty. Holding a bucket! And I think, that is funny, who is ill? And I go back in, and my friend Ambrose is having a lie down, that he does not need." He has wound a bandage round his own hand, quite tight. "The other man still sends me a card. World Champion, it has on it."
> "Let him have it. It did not cost you." | w+6 t+6 | "It cost Ambrose," says Solly. Then he says, "No. Do you know? I do not think he has missed it." It seems to undo something. He puts the swabs away.
> "You could tell the Duke you know." | w+6 t+7 tie:duke+6 | "And say what?" He thinks about it. He goes to a telephone. You hear him ask for Saltgate, and then, "Ambrose? It is me. No. No, nothing. I just rang up," says Solly.
> "That could make a man some money." | w-9 t-9 g+28 | He stands up. It does not make much of a difference. "I have been spat on by better," says Solly Brandt, "and THEN I mopped them." The next time that you are bleeding he is busy.
# tale | The one about the glove |
"So he hits him," says Solly, "and the glove comes off! It goes in the third row! It hits a bishop! And the bishop, he stands up, he has got the glove on, and he" and there he stops, because the man at the door has come in to say that it is time.
> "And he what?" | w+4 t+2 | You ask him the next day, and on the Friday. He has begun to look hunted. "I do not know," says Solly in the end. "I was looking for the ear."
> Finish it for him | w+5 t+2 | You do the bishop, with gestures. He has the whole gymnasium in to listen. The week after you hear him telling it to somebody, and he was there, and so were you.
# pigeon | One in the blue corner | by=day
A pigeon has got a bad wing. It is on the back of the bench, breathing, with its beak open. "You are doing lovely," says Solly to it, out of the side of his mouth. "It is nothing. Do not look down."
> Hold the bird | w+5 t+3 | He does it up with a match and a bit of tape. You can feel its heart going like a watch. It comes back every day until June, he says, and never brings him a thing.
> Fan it with the paper bag | w+4 t+2 | It gets up. It has a look round for the other one. "Seconds OUT!" shouts Solly, and it goes off over the sea wall in one long wobble.
# belt | Cut man | once did=bout=won,own
"I have done eyes for six champions," says Solly Brandt. "Six, and I never saw a kid do what that kid did. I was in the other corner. I should have been working." He has got you by the sleeve. "I stood there with the sponge. My fighter says, Solly, I am bleeding. I say, shush. I am watching."
> "What did you see?" | w+5 t+3 | "She was *listening* to somebody," he says. "In the middle of all that noise. And I look over at her corner, and it is you, and your mouth is shut." He shakes his head. "I have been telling it for months. Nobody believes the part about your mouth."
> "How is your fighter?" | w+4 t+4 | "He has got a fish shop. He was never so happy," says Solly. "He sends me a haddock. You did him a favour. I have not told him who to thank."
> "She did it. I held the towel." | w+5 t+4 | "That is all there is," says Solly. "That is the whole of the job. You would be amazed how many cannot hold the towel."
# sixth | The sixth round | once did=bout=thrown
"I have seen a thousand of them go down," says Solly Brandt. He is wringing out a sponge, and he goes on wringing it after it is dry. "I know what it looks like when a kid is hit. I know what it looks like when a kid has been told." He does not look round. "I do not say anything. I am a cut man. There was not any cut."
> "It was me that told her." | w+3 t+7 | The sponge stops. "I know that," says Solly. "I wanted to see what sort you were." He thinks it over. "You are the sort that is sorry," he says. "I have worked for worse. I have worked for the ones that slept."
> "What happens to them, after?" | w+3 t+4 | "They get up," says Solly. "That is what nobody tells you. They get up, and they are ever so polite to you, for the rest of their lives."
> Hold the bucket for him | w+4 t+3 | You do four fights with him, up and down the steps, and he does not mention it again. At the end he gives you the good towel to dry your hands.

@ ansel | Ansel Tidy | Ansel | Salvage diver | he | city=7 temper=dry door=counter:keep sweet=morag
is: Has been to the bottom four hundred times, and says it wants a sweep.
stranger: A man in enormous boots, eating an apple through a brass helmet
taste: relics+2 heists+1 barrels+1 fights+0 crimes+0 cars-1 gym+1 trade+1
loves: Bell of the Constance, Reef Doubloon, Dock Rum, Lighthouse Poultice, Fisherman Jersey
hates: Dozen Oysters, Dancing Pumps
ties: morag+20 perpetua-15 lazar+20 jory+15
day: 20-5 * * - | A boat shed with a stove | asleep, in a net
day: 5-14 1-6 * docks | The salvage barge | under it, mostly
day: 14-17 1-6 * market | The Fish Steps | laying it all out on a blanket, to see what it is
day: 5-17 7 * back | The boat shed | darning a rubber suit
day: 0-24 * fog docks | The lighthouse | keeping the keeper company, since there is nothing to see from either end
day: 0-24 * * strip | The Drowned Man | with a hot rum, and a barnacle to show people
of morag: "She has brought four thousand ships in here. I go and see the ones that would not listen."
of perpetua: "I had a crate up, sealed, eighty years on the bottom. She asked me for the form."
of jory: "He lost an anchor. A whole one. He asked would I look, and not to mention it to the Admiral. I have found nine so far."
secret: Ansel Tidy has found the Constance, and all hands, and tells everybody that he is still looking
msg watch: That watch has been cleaned out. It goes. The name is inside it. J. Eddy, from his mother. I do not know what I am meant to do about that. You will have noticed what the pilot is called.
# first | An apple | first
He takes a bite of the apple, and he shuts the little window on it, and chews. He opens it again. "It is for the pressure," says the man in the diving dress. "It is not. I just like to see people look."
> "What is it like down there?" | w+5 t+4 | He gives it thought. "Untidy," he says. "People come up here and they talk about the peace. There is a piano, with a conger eel in it. Tidy. That is my name as well. Ansel."
> Knock on the helmet | w+5 t+2 | It goes like a bell. He sits there until it has stopped. "I have been asking them to do that before I put it ON," he says. "Ansel Tidy."
> Offer to work the pump | w+6 t+6 | It is four hours. If you stop he dies. He mentions that at the start, and then he goes down. When his window comes up again he gives you the core of the apple, as a mark of respect. "Ansel."
# watch | A gentleman's watch | once t=8
There is a blanket with a day's work on it: a boot, a plate, a brass tap, half a doll. "And that," says Ansel. It is a watch, all shell. "I do not sell the watches," he says. "They stop at the time. You see? You would always be knowing what time it was."
> "Have it cleaned." | w+5 t+5 msg:watch:44 | "Then it would go," says Ansel. That had not come to him before. He looks at it for the rest of the evening. "It would just go on. As if nothing had."
> "Put it back." | w+4 t+5 msg:watch:60 | "I thought about that," he says. "I had it in my hand. But I had been down there a good long while by that time, and I thought, well, one of you is coming up."
# constance | Still looking | once t=20 after=watch secret
"They all ask me about the Constance," says Ansel Tidy. "Went down with the pay chest. There is a reward out. I say, still looking!" He looks out at the water, where it is just water. "I found her nine years since. She is stood up straight. They are in there, all of them, sat round. As if somebody had said, wait. I shut the door again." After a minute: "Morag's lad is there. She thinks that he went for the mast."
> "Leave it shut." | w+6 t+7 | "Aye," says Ansel. "I go by, of a Sunday. I give the hull a bit of a knock, so they know that it is only me."
> "Morag would want to know." | w+5 t+6 tie:morag+4 | "Would she?" he says. "I have been asking the bottom of the sea that for nine years. She has got it that it was quick. That is a lot to go and take off somebody." He does not say that he will. But he does not say no.
> "And the pay chest?" | w-8 t-9 g+25 | "It is where it is," says Ansel. He puts the helmet on. He shuts the window, and that is the end of the talk, and there is no apple in there.
# piano | The eel's piano |
"There is a piano down there," says Ansel. "It still goes. You push one down, and you get a sort of a plunk, about a minute after. I go and give it a scale, when I am early." He wonders if you could tell him what that tune is, the one that goes dum, and then up.
> Hum it for him | w+5 t+2 | You try eleven. It is the ninth. He goes over the side with his lips moving. A long while later there is a string of bubbles, and they are, you would swear to it, in time.
> "What does the eel think?" | w+4 t+2 | "He will not have anything modern," says Ansel Tidy.
# boot | Left boot | by=dusk,day
"Why is it always the left?" says Ansel. He has got eleven boots in a row. "I ask myself. There is a sea bed full of ships, and I have never come up with a right. Somewhere there is a man like me, who has got nothing else."
> "Write to him." | w+5 t+2 | He puts it in a bottle. It is a very civil note. In the spring there is a parcel from a place that neither of you can say, and eleven rights in it, and none of them are a pair.
> Take one, and put it on | w+4 t+2 | It fits. You both feel a bit of a chill. "Well," says Ansel. "That is one accounted for," and he strikes it off the list.
# intent | What is down there | once did=ship=people,box,both,late
"I went down to that ship of yours," says Ansel Tidy. He is eating an apple. "The *Good Intent*. She is sitting quite straight. There is a cup on the table in the master's cabin, and it has not fallen over." He looks at the apple. "It is generally the cup that I go home and think about. Not this one. This one I thought, well. They got out."
> "What else is in the cabin?" | w+3 t+3 | "Paper," says Ansel. "It was paper. It is more of a soup." He finishes the core as well. "If it was wanted, it is not wanted now. I do not dive for soup."
> "I think about it as well." | w+5 t+4 | "You were up top," he says. "That is the bad end. Down there it is quiet, and it is all over. It is up top that you have got to choose." He gives you an apple. He has polished it on his boot.
> "Bring up the cup." | w+4 t+2 | "I did," says Ansel. It is in his pocket. It has a blue line round it. He would not mind, he says, if it was you that had a drink out of it. So you do.

@ morag | Morag Eddy | Morag | Harbour pilot | she | city=7 temper=gruff door=room sweet=ansel
is: Brings in the ships that will be told.
stranger: A woman on the sea wall, giving an opinion to a tanker
taste: chases+2 races+1 barrels+1 heists+0 fights+0 crimes-1 gym+1 mug-2
loves: Brass Barometer, Sextant, Smoked Herring, Double Oilskin, Pot of Tea
hates: Bottle of Fizz, Goldfish in a Jar
ties: ansel+25 perpetua+5 jory+10 con+15
day: 21-3 * * - | The pilot's house | asleep, with one ear on the bell buoy
day: 3-12 1-6 * docks | The pilot cutter | going out to meet somebody who thinks that he knows the way
day: 12-16 * * docks | The sea wall | seeing them out again
day: 3-12 7 * yard | The seamen's church | sitting where she can see out
day: 0-24 * fog docks | The end of the mole | ringing the bell by hand
day: 0-24 * * strip | The Drowned Man | by the window, with tea
of ansel: "He thinks I do not know he is working up to something. Nine years he has been working up to it. He brings me a plate. I have forty-one plates."
of perpetua: "She waved through four crates of guns to me once, by the book, because the form was right. It was a lovely form. I would have used it to light the stove."
of jory: "The fleet asked for a pilot. For Friday. I went out there on the Friday, and they gave me lunch. I have gone out every Friday since."
secret: Morag Eddy has known for years where the Constance lies, and has let Ansel think that he is sparing her
msg plate: He has been round. No plate. He sat there. He said, I have something to tell you, and I said, I know, Ansel, I drew you the chart. He had thought that it was the current. We had some tea.
# first | Telling a tanker | first
"PORT!" she is bawling, from the sea wall, at nine thousand tons. "Your OTHER port!" It swings round, as big as a street, very much ashamed of itself. She sees you there. "They have a wheel," she says. "They have a compass. They have me. And they will still go and have a look."
> "PORT!" you shout as well | w+6 t+3 | It goes to port. You feel it all down your back. "Not bad," says the woman. "You will want to get it up from lower down. Eddy. Morag."
> "How do you know where the rocks are?" | w+4 t+5 | "I do not know where the rocks are," she says. "I know where they are not." It takes you a day or two to see that this is the best thing you have been told all year. "Morag Eddy."
> Hold her tea for her | w+5 t+4 | She takes it back when the ship is in. It is stone cold, and she drinks the lot. "Most people talk," she says. "Morag."
# buoy | The bell buoy | once t=8
"Hear it?" says Morag. There is nothing to hear but the water. "No. You do not. It has been stopped since four. It has got weed on, or somebody has had the clapper. There is a grain ship due at six, and he steers by it." She has begun to button up her coat.
> Row out there with her | w+7 t+7 | You hold on to the thing, going up and down like a horse. She hits it with an oar. You hit it with an oar. For two hours the pair of you are a bell, and at the end the grain ship gives one blast, politely, and goes by.
> Light a fire on the mole | w+5 t+4 heat+2 | It is a good one. It is most of a shed. "Whose shed was that?" says Morag, in the glow, when he is in and safe. "Good," she says, when you tell her.
# chart | A line on the chart | once t=20 after=buoy secret
She has a chart on the table, that she has inked herself. There is a small cross on it. There are no soundings, and nothing is written there. "That is my boy," says Morag Eddy. "The Constance. I know this water like you would a stair. I knew inside a week where she must have gone. And Ansel found her. I saw his face." She turns down the lamp. "He has been so careful of me. I have not liked to tell him."
> "Tell him, Morag." | w+6 t+7 msg:plate:50 tie:ansel+10 | "And what will he do with himself, of a Sunday?" she says, very cross. You can hear the clock. "Aye," says Morag, after a time. "Well. He has run out of plates."
> Say nothing. Put your hand on the chart. | w+7 t+7 msg:plate:80 | She lets it stay there. "He was a good hand with a boat," she says. "He would have got her in, if they had let him."
> "Is that where the pay chest is?" | w-10 t-10 g+35 | She rolls up the chart. She has to do it twice. "The tide goes at four," says Morag Eddy. "I should be on it."
# friday | Lunch with the fleet | by=day
"They sail on Friday," says Morag. "They have been sailing on a Friday for eleven years. They pipe me on board, and we have soup and a chop. I say, 'Are we off, then?' And the Admiral looks out of the window. 'Bit of a swell,' says he."
> "What will you do, if they go?" | w+5 t+3 | It has not crossed her mind. You see her look at it. "I should have to find them a way out," she says. "I have only ever learned the way in."
> Go along for the chop | w+4 t+2 | It is a very good chop. "Bit of a swell," you say, looking out, and the Admiral of the Fleet takes your hand in both of his.
# listening | Fog bell | wx=fog
You cannot see her. You hear the bell, and when you are close to it you hear that there is somebody in there talking. "Come on," she says. "Come on, my lamb. A bit over. That is it. Mind the wall." There is no ship. Not that anyone has seen.
> Take the rope from her for an hour | w+6 t+5 | You do not say anything about it, and she does not. "My arm was tired," says Morag. She sits down by you on the stones, and you ring.
> Go away again, softly | w+4 t+5 | "I know that was you," she says to you the next day. "You put your heels down." She gives you a herring, in a page of newspaper. It is a very good herring.
# lamp | The lamp | once did=keeper=stays,gone
"I bring them in past Skerrin in the dark," says Morag Eddy. "Twenty years. There were nine nights in the year when I would put my own hand over my eyes. I knew. We all knew." She has not turned her head from the water. "And then a stranger gets off a boat and says it out loud, in front of the minister."
> "Somebody had to go first." | w+4 t+5 | "Aye," says Morag. "It had to be somebody who could go home after." It is not quite an insult. She thinks about it. "Thank you," she says. She says it like somebody getting a splinter out.
> "Is it bright enough for you now?" | w+4 t+3 | "I can read my own watch by it," says Morag. "At four miles. I tell it, all right, man, I can *see* you."
> "You could have said." | w-2 t+5 | "I could," she says. The pilot boat goes up, and it goes down. "I have a boy who works the ferry," says Morag. "That was on my card." She stays angry with you until the harbour mouth, and there she stops.

@ cuthbert | Cuthbert Lyle | Cuthbert | Head porter, Saint Orrin's | he | city=8 temper=grand door=learn sweet=ilse
is: Has let nine thousand clever people in at the gate, and could tell you which of them wiped their feet.
stranger: A man in a bowler hat, not letting a professor in
taste: courses+2 cases+1 fights-1 crimes-1 heists+1 mug-2 votes+0 relics+1
loves: Atlas With the Old Borders, Refectory Porridge, Notary Seal, Key Marked Nine, Pot of Tea
hates: Green Absinthe, Bicycle Chain
ties: ilse+20 pip+45 cosimo+15 fabian+10 tobit+10
day: 23-6 * * - | The lodge, back room | asleep, with the keys on
day: 6-20 1-6 * downtown | The porter's lodge | behind the hatch, being asked the time by philosophers
day: 6-12 7 * market | The Backs | feeding a swan, whom he calls Bursar
day: 12-20 7 * back | The stacks | reading what they have thrown out
day: 0-24 * rain downtown | The porter's lodge | lending out umbrellas, against a signature
day: 0-24 * * strip | The Second Folio | with a half of mild, and a letter from Cinderford
of ilse: "Professor Hartnoll forgets her key. Every evening. There is one in her pocket. I can hear it. I say, 'Again, Professor?' and I let her in."
of pip: "I have never seen his face. He has the best mind on the line, and he is minding a dye works. I send him what the dons leave on the grass."
of cosimo: "We met at a conference, for doors."
secret: Cuthbert Lyle has sat every final paper in the college for twenty years, under other names, and has nine first class degrees
msg post: There is a letter from our friend at the works. It has a poem in it. It has got "hook" in it, and it is by some way the best thing that has come through this gate since I have had the keeping of it.
# first | The time, please | first
"No," says the man in the bowler hat to an old gentleman with egg on his gown. "You are the professor of time, sir, you ought to know what it is." The hatch comes down. It goes up again, for you. "And you are not a member of the college. I can tell, you looked both ways."
> "What did he want?" | w+5 t+3 | "To be let in to his own rooms. I shall do it presently. He has his best ideas on the step." He touches the hat. "Lyle. Head porter."
> Wipe your feet | w+7 t+4 | He watches you do the left, and the right. He takes the hat off, altogether. "In twenty-six years," he says. He has to begin again. "Lyle, Cuthbert Lyle. Will you take a cup of tea?"
> "How does one get to be a member?" | w+4 t+3 | "Ask a question that they cannot answer, and do not be rude about it," says the porter. "I have been turning one away from this gate all morning. Lyle is the name."
# lost | Lost property | once t=8
The shelf goes back a long way. "Umbrellas," says Cuthbert Lyle. "Gowns. A leg. This," and it is a manuscript, tied with a bootlace, "was on the bench. March. It is the answer to a thing they have been at, in there, since the war. It is quite right. He has not come back for it. It has got no name on."
> "Whose writing is it?" | w+5 t+5 | "It is a woman's," he says, "and there are ink rings on it, from a lens." He stops. You both look out at the gate, where the professor of optics is patting her pockets for a key.
> "Send it to Pip." | w+6 t+5 msg:post:60 | He takes that very seriously. It goes by the late train. It comes back inside a week with two mistakes marked, in pencil, with apologies.
# finals | Mr A. N. Other | once t=20 after=lost secret
"You will think it very foolish," says Cuthbert. He has got a box out from under the bed. They are certificates, in nine names. "There is always an empty desk, at finals. Somebody oversleeps. I go in to see to the clock, and I sit down, only to try the chair. Law. Greek. The one about bridges." He squares them up. "They read out the names, on the day. I ring the bell for it. I do like to hear how I got on."
> "Congratulations, Doctor Lyle." | w+8 t+6 | He goes out to look at the gate. He is some time about it. "It has come on to rain," says Cuthbert Lyle when he gets back, wiping his face, under a perfectly clear sky.
> "Which one was the hardest?" | w+6 t+6 | "Theology," he says. "I had to go in there and be sure of things for three hours." He shows you his bridge. It stands up. You both have your tea in the shade of it.
> "The college would be interested in that." | w-8 t-9 g+25 | "I dare say," he says. The hatch comes down. You hear the bolt, and then, through it: "You will find that I am the one who opens the letters."
# swan | Bursar |
"He does not care for you," says Cuthbert, of the swan. "It is not personal, he is that way with everyone who has not brought a grant." It has come up out of the water, and it is looking into your pockets, one after another, with an expression.
> Pay him | w+4 t+2 cost:0.2 | He eats it. "He will be sending you a receipt," says Cuthbert, stepping back smartly. It is on your shoe.
> Stand your ground | w+4 t+2 | It hisses, and you hiss. A rowing eight goes by, and catches a crab. After it is over the swan seems to feel that you could be on a committee.
# question | Asked at the hatch |
"I had one at eleven last night," says Cuthbert. "He knocked. He was as white as a sheet. He said, 'Lyle, what if none of it is about anything?'" He pours the milk in. "He is a great man. He has a statue."
> "What did you tell him?" | w+5 t+4 | "I told him that it was sausages tomorrow," says Cuthbert Lyle, "and he thanked me, and went to bed."
> "Well? What if it is not?" | w+5 t+3 | He stirs, for a good while. "Then somebody," he says, "will still have to see to the gate."
# lecture | A matter of the Doctor | once did=quire=forgiven,public,broken
"I have been asked to keep a chair for Dr Quire," says Cuthbert Lyle, "since before you were born. By the fire. He would sit in it and ask me if I was cold. Every night. I used to say, no, Doctor, thank you." He straightens a key on its hook. "I read about it, you know. What they made out of that. It began with me."
> "What would you have said to him?" | w+5 t+5 | "I would have said yes," says Cuthbert. "It is a stone lodge. I was *perished*. I thought it would be a liberty." He puts another shovel on the fire. He does it with great dignity, and stands in front of it.
> "How is he?" | w+4 t+3 | "He asked me something new on Sunday," says Cuthbert. "He asked me my name. I have been here for thirty-four years. I told him, and he wrote it on his cuff."
> "Are you cold?" | w+7 t+4 | It takes him a moment. He looks behind him, in case it was meant for somebody else. "Yes," says Cuthbert Lyle. "Thank you. I am, rather."

@ ilse | Professor Ilse Hartnoll | Ilse | Grinds lenses, teaches light | she | city=8 temper=shy door=key sweet=cuthbert
is: Can see the rings of a planet, and not the step.
stranger: A woman with two pairs of glasses on, looking for her glasses
taste: courses+2 relics+2 crimes+0 heists+1 fights-1 cases+2 crafted+2 mug-2
loves: Ground Lens, Sextant, Opera Glasses, Examination Coffee, Globe Missing an Island
hates: Hunting Rifle, Broken Bottle
ties: cuthbert+30 delphine+20 ottilie+15 noor+25 isaura-10
day: 3-10 * * - | Staircase nine | asleep, on a chart
day: 10-13 1-5 * downtown | Lecture room two | explaining the dark to people who have only just got up
day: 13-19 * * back | The grinding room | with a lens, an eighth of an inch from the end of her nose
day: 10-19 7 * market | The bridge | seeing how the light does it
day: 0-24 * clear yard | The observatory | on her back on the floor
day: 0-24 * * downtown | The porter's lodge | locked out
of cuthbert: "I have a key. It is in here somewhere. I do not, I mean, I have not told him. He says 'Again, Professor?' And there is a sort of light on the wall behind him, from the lamp."
of delphine: "I tried to make her a glass. It could not be done. She said, 'Tell me what yellow does instead.' I thought about it for a year, and I wrote it down, and I sent it her."
of noor: "There is somebody up the line who signals to me. Eleven at night, with a lamp. I wrote and said how kind. She wrote back that it was a train."
secret: Professor Hartnoll has a telescope pointed at a place where there is nothing, and there is something there
msg dot: It is back. Four in the morning, the same place. I have checked the glass, I have checked my eye. It is a light. Something has a lamp on. I am going to bed. I shall not sleep. I wanted somebody to have been told.
# first | Both pairs | first
"They were here," says the woman. She has one pair on her nose and one on her hair. She is feeling along a wall. "I am so sorry. Are you a coat? Oh. No. You are somebody."
> Take the ones off her head, and give them to her | w+6 t+3 | "How did you DO that?" she says. She puts them on over the first. She looks into your face, very close to. "Hello," says Professor Ilse Hartnoll. "You have got a blue bit, in the left one."
> Help her to look | w+5 t+5 | You look for a quarter of an hour, in good faith. You find a planet, on a card, that she lost in June. "Ilse Hartnoll," she says, shaking it, and then you, by the hand.
> "I am somebody, yes." | w+4 t+3 | "I thought so," she says, and she is so evidently pleased about it that you go on being pleased yourself, for the length of the street. "I am Ilse. Hartnoll."
# flaw | One bubble | once t=8
"Four years," says Ilse. It is as wide as a dustbin lid. When you look in there it is like looking down a well with a sky in it. "And there is a bubble. There. It is as big as a full stop. I have to begin again. They have said that nobody would ever see." She has her sleeve pulled down over her hand, not to breathe on it.
> "Would you see it?" | w+5 t+6 | "Every night," says Ilse Hartnoll. She nods. She picks up a hammer, and she cannot do it, and you do it for her. Then you make the tea.
> "What does it look like, through the bubble?" | w+6 t+5 | She has not tried that. She puts her eye to it. You wait. "Oh!" says Ilse. "It is all of it upside down, and very small, and there is a RING round it." It is in all of the journals by the spring.
# dark | Something where there is nothing | once t=20 after=flaw secret
"Would you look at something?" says Ilse. "I will not say what I think." It is bitterly cold and you are on your back on the floor, with one eye to the brass. There is the dark. There is the dark, and then in the corner of it there is a very small gold light. It goes out. It comes on. "They told me there is nothing in that part," she says, in the dark. "I have not published. I have only sat here."
> "It is a lamp." | w+7 t+7 msg:dot:50 | "Yes," she says. "I thought that, as well. I thought, somebody has got up." You both wave. It would be nine hundred years before they saw it, and it would be rude not to.
> "It will be a speck on the glass." | w+4 t+5 msg:dot:50 | "I would so much like it to be," says Ilse. "I have cleaned the glass." She cleans it again, for you. You look. You wish that you had not said anything.
> "Who would pay for that?" | w-7 t-7 g+18 | "Pay for it?" says Ilse Hartnoll. She takes a while to come back from there. She puts the cap on the brass. "I had not thought of it as ours," she says.
# step | The step |
She has gone over the step. She does it every day; it is the third one. She is sitting on the grass with nine books round her, quite calm. "I know that it is there," says Ilse. "I can tell you its height to four places. I do not believe in it, I think."
> Paint it white | w+4 t+2 | She stops, and she admires it, and falls over the fourth.
> Sit down on the grass as well | w+6 t+3 | "It is nice here," Ilse says after a minute. "I have often thought so, but one feels obliged to get up." An ant goes by. She knows a surprising amount about it.
# yellow | What yellow does |
"I have to tell somebody what it is like," says Ilse. "Yellow. She has only had eleven days of it. I have put, 'It is what a trumpet does.' I have put, 'It is the inside of being warm.' It is not right, is it? I can tell you its wavelength."
> "It is when somebody has left a lamp on for you." | w+7 t+4 tie:delphine+4 | She writes that down. She does not write anything after it. "I think that I shall just send that," she says.
> "It is a tram." | w+6 t+6 | "How did you know about the tram?" says Ilse, and you look at each other, and it dawns on you both that you each know a thing, and that neither of you is going to say it.

@ bram | Bram Oxley | Bram | Winding engine man, number four pit | he | city=9 temper=gruff door=work sweet=nettie
is: Lets four hundred men down on a rope every morning, and has never once been late bringing them up.
stranger: A man at a very large lever, not to be spoken to
taste: gym+2 crimes-1 fights+0 mug-2 votes+2 barrels+1 races+0 heists-1
loves: Can of Oil, Pit Stew, Bar of Lead, Half Hunter Watch, Steak and Kidney Pie
hates: Bottle of Fizz, Dancing Pumps
ties: nettie+25 con+40 ruth+25 emil-10
day: 20-4 * * - | Pit Row, number nine | asleep, with his boots facing the door
day: 4-16 1-6 * yard | The winding house | with one hand on the lever, and one eye on the dial
day: 16-18 1-6 * back | The allotments | talking to a leek
day: 4-18 7 * yard | The chapel | singing bass, which you can feel in the pews
day: 0-24 * cold strip | The canteen | by the urn, where Nettie Sugg has saved him a stool
day: 0-24 * * strip | The Miner's Lamp | with his back to the wall and a clear view of the clock
of nettie: "She puts a crust on it. The stew. Nobody else gets a crust. I do not know what I am supposed to say about that. I eat it."
of con: "He came up here in the lockout with nine hundred loaves. He had a cold. He made a speech, and nobody could hear a word of it. Best speech I ever heard."
of emil: "He has got that wire, up the mountain. One wire. I said, what is your factor of safety? He said, I do not look down. I have not been able to eat."
secret: Bram Oxley counts them down and counts them up, and one night in the winter of the flood he counted up one more than he had sent
msg dial: It has been put right. A whole new drum. The manager came down himself, he was very pale. He wanted to know who had told the Inspector. I said that it was a leek.
# first | Not to be spoken to | first
There is a sign. It says THE WINDER IS NOT TO BE SPOKEN TO. The man at the lever has his eye on a dial. A bell goes, twice. He leans, about an inch, and somewhere below you four hundred men drop like a stone. He looks round at last, at you, and at the sign.
> Say nothing | w+6 t+7 | He nods. Eleven minutes. The bell goes. He leans the other way. "That is them down," he says, and he lets a breath go. "Oxley. You can talk now." You find that you have forgotten how.
> Write "Hello" on the wall in chalk | w+6 t+4 | He reads it. He does not smile, but a thing happens to one side of his moustache. When he has got them all down he chalks up, below it, "Bram."
> "Is it heavy?" | w+1 t+1 g+4 | He does not turn round. He puts up one finger, and points at the sign. It is some time before he can bring himself to tell you his name.
# rope | One strand | once t=8
"Nine hundred wires in that," says Bram, "and one has gone. I can feel it, in the handle. There is a tick." You put your hand by his. There is a tick. "They have been told. They have said they are going to have a meeting on it, in the summer." There are four hundred lamps hung up in the lamp room, all with a number on.
> See that the Inspector gets to hear | w+6 t+7 msg:dial:50 | It takes you two stamps and a fib. A small man with a glass comes on the Tuesday, without a word to anyone. He puts his hand on the lever. He goes extremely quiet.
> "Do not let them down." | w+5 t+5 msg:dial:50 | "I would have to stop it," says Bram. "Stop the pit." He looks at his own hand. And in the morning the bell goes, twice, and nothing happens, and there is such a silence over the town that people come out of doors.
# one | Four hundred and one | once t=20 after=rope secret
"I had a bad night, once," says Bram. "The winter of the flood. The water was in the lower road, and I was bringing them up, all night, and I counted. You count. It is all that there is to do. I had put four hundred down." He is holding on to his glass. "I brought up four hundred and one. I have been through it. I saw every face, in the lamp. I just did not know him. He said, 'Thanks, Bram,' and went out by the yard."
> "Did he look all right?" | w+7 t+6 | "He was wet," says Bram Oxley. "He looked right glad." He drinks up. "I have never minded it. I would just as soon have one over."
> "You miscounted." | w+4 t+5 | "That is what I say, too," says Bram. "In the day." It is dark outside. He looks to see that his boots are facing the door.
> Laugh at him | w-7 t-6 g+16 | "Aye," he says. "I thought that somebody would." He puts his cap on. You notice that nobody in the bar has laughed but you, and that four or five of them are looking into their beer.
# leek | The leek |
"Do not stand in her light," says Bram. It is a leek. It is as long as your arm and it is wearing a sort of a collar. "There is a show on Saturday. There is a man at number fourteen who has one that is an inch thicker. He reads to it."
> Sing to it | w+6 t+2 | He is shocked. Then he joins in, underneath. It is a hymn about the sea. On Saturday it has a card on it, saying First, and he has it in his arms like a child.
> Go and see about number fourteen's | w+2 t+2 heat+3 | You come home with soup. "What is this?" says Bram, with the spoon in his mouth, and it dawns on him slowly, and he puts the spoon down. "That," he says, "was not sporting," and he finishes the bowl.
# quiet | A long shift | 
There is a chair in the winding house, now, by the wall. It was not there before. He has not said anything about it. There is a cushion on it, that somebody has been told to sew.
> Sit in it for the shift | w+6 t+5 | The bell goes, and the wheel goes. The light moves over the floor. You do not suppose you have ever done less, or been so tired. "That is them up," says Bram.
> Bring a second one | w+6 t+3 tie:nettie+5 | "Who is that for?" says Bram, very gruff. You say that you could not say. At noon Nettie Sugg comes over with his dinner, and she looks at it, and stays.

@ nettie | Nettie Sugg | Nettie | Runs the pit canteen | she | city=9 temper=warm door=table sweet=bram
is: Feeds nine hundred on what they send her for six.
stranger: A woman with a ladle, looking at how thin you are
taste: crimes+0 fights-1 gym+1 barrels+1 votes+1 mug-2 heists+0
loves: Pork Cleaver, Hothouse Roses, One Eyed Bear, Record of a Slow Song, Tin of Plasters
hates: Tube of Grey Paste, Naval Rations
ties: bram+40 ruth+30 solly+10 blaise+25
day: 21-4 * * - | Behind the canteen | asleep, in a warm smell
day: 4-15 1-6 * yard | The canteen | with a ladle, which is also how she votes
day: 15-19 * * market | The Market | getting it for less, by looking disappointed
day: 4-15 7 * back | Her back kitchen | cooking, for a rest
day: 0-24 * * strip | The Miner's Lamp | at the piano, with four chords, using all of them
of bram: "He eats it so nicely. He says, 'That was all right, Nettie.' He goes away and comes back, and he says, 'The crust.' And then he goes."
of ruth: "My cousin. She cast me this pan. You could bath a horse in it, and there was one year when we did."
of blaise: "She is up there, on that mountain, with the rich ones, and they will not eat. I send her a pie, on the milk train. She sends me back the dish, with a grape in it."
secret: Nettie Sugg feeds nineteen men who were killed in the flood year, as far as the company is concerned, and they have been working a seam of their own ever since
msg pans: There has been a cart. Eleven sacks of flour, and a pig. There is no name on it, and the lad says that he was told not to say, and then he described your hat. You want feeding. Sunday. Two o'clock.
# first | You want feeding | first
"Sit," says the woman with the ladle. You had just come in to ask the way. "Look at that wrist. Whose is that? That is a wrist on a bird." There is a bowl in front of you. It would hold a hat.
> Eat it all | w+7 t+4 | It has got a floor to it, about a foot down. When you come up, she is sitting across from you, with her chin on her fist, and there are four more people watching. "There," she says. "Nettie Sugg. Pudding?"
> "I have no money on me." | w+5 t+5 | "Did I ASK?" says the woman. She is really hurt. You eat it. She tells you her name, and that she has put you down in the book under "wrists".
> "What is in it?" | w+3 t+2 | "Dinner," she says. "Nettie." The man next to you whispers that you should never ask her that again, and passes you the bread.
# flour | Six for nine | once t=8
"They send for six hundred," says Nettie, "and I have got nine. I have told the office. 'You must have miscounted, Mrs Sugg.' I have been putting the water in for a month. You can taste it. Bram did not say it was all right on Tuesday." She has been crying, or else it is the onions. There are not any onions.
> See to it, by night | w+6 t+5 heat+5 msg:pans:30 | There is a warehouse, up at the big house, for when the owners come. They never come. It is extraordinary what they have got in there for people who never do.
> Pay the baker | w+6 t+5 cost:3 msg:pans:30 | He tries not to take it. Then he puts nine more in with it, out of his own oven. "Do not tell her," he says. "She would only send me something to eat."
# nineteen | The other sitting | once t=20 after=flour secret
It is one in the morning, and she has got the big pan on. "I might as well show you," says Nettie, "you are so thin, you will fit." They come in by the coal hole. There are nineteen of them, blinking. They take their caps off to her. "They were in the lower road, in the flood year," she says. "The company had paid out on them. It was not going to pay twice. So they are dead. They have got a nice little seam, and a share each, and no foreman. But they will not wash up."
> Dry the dishes | w+7 t+7 | "Obliged," says one of them. He has a voice like a cellar. He looks at you for some time. "That Bram," he says. "Does he still count?" You say that he does.
> "Do their wives know?" | w+6 t+6 | "Who do you think it is that sends them out clean?" says Nettie. "There have been eleven babies. There is a great deal of talk about it, in the chapel. We say that it is the hill air."
> "There would be a reward, from the company." | w-9 t-10 g+30 | It goes quiet. Nineteen men who are dead look up from their plates. "There would," says Nettie Sugg. "Finish your stew. And I want you to have a good think, while you do, about what you are eating."
# song | Four chords | by=dusk,night
"I know all of them," says Nettie, at the piano. She does. She knows them all, and they all go to the same tune. The room comes in at the chorus, wherever it thinks that is.
> Sing | w+5 t+2 | You give them the one about the lighthouse. It has got eleven verses. By the sixth there is a miner on each side of you, holding you up, or being held.
> Turn the pages for her | w+5 t+3 | There is no music. It is a seed catalogue. You turn it over at the end of every line, and she nods, and she is playing from a picture of a marrow.
# horse | The big pan |
"There was a pony got loose," says Nettie. "He came up in the cage, all on his own, stood there like a lord. Ten years he had been down. He had never seen a Wednesday. I had this pan warm." She shows you how big he was. "I washed him. He was WHITE, underneath. Nobody ever knew."
> "Where is he now?" | w+5 t+3 | She takes you out the back. He is in the yard, with a hat on, for the sun. He is eating what looks like somebody's leek.
> "What did Bram say?" | w+5 t+3 | "He said, 'That makes four hundred and two,'" says Nettie. "I do not know what he meant by that. He had to go and sit down."
# two12 | Two hundred and twelve breakfasts | once did=pit=men,books,both
"Nora Finch had this canteen the week that they came up," says Nettie Sugg. "I had gone to my sister's. I come back, and there is a list on the wall of who has an egg and who does not. Clerks! At my tables!" She points with the ladle. There is a mark on the door frame at the height of a man's shoulder. "That is as far as the queue went," she says. "Out there. As far as the wheel."
> "What did they want, when they came up?" | w+5 t+3 | "Marmalade," says Nettie. "Nora says that you could not have got a knife between them for the marmalade. Nine years some of them had been thinking about it."
> "I remember the queue." | w+4 t+5 | "She said that you would not come in and sit down," says Nettie. "She said you stood out by the wheel and counted them." She has put an egg in front of you. You had not asked for an egg.
> "Did they all get one?" | w+5 t+4 | "All that came," says Nettie. She is wiping the same bit of table. "We lay a few over. You always lay a few over."

@ blaise | Sister Blaise | Blaise | Night nurse, the Sanatorium | she | city=10 temper=sharp door=patch sweet=emil
is: Has sat up with nine hundred people who were not ill, and four who were.
stranger: A nurse on a balcony, smoking somebody else's cigar
taste: fights-1 heists+1 mug-2 crimes+0 chases+1 gym+0 races+1 cases+1
loves: Packet of Cigarettes, Box of Chocolates, Half a State Banquet, Bottle of Plasma, Steak and Kidney Pie
hates: Bottled Mineral Cure, Jar of Leeches
ties: emil+20 nettie+30 ottilie+25 augusta+10
day: 8-15 * * - | The nurses' wing | asleep, with a chair under the handle
day: 15-18 * * market | The village | buying things that are forbidden, for people who can afford them
day: 15-20 7 * yard | The ski jump | at the bottom of it, professionally
day: 0-24 * cold back | The boiler room | with her feet on a pipe
day: 0-24 * * downtown | The night desk, third floor | with a lamp, a bell and a very bad novel
of emil: "He brings them up on that wire, white as milk. I say, 'What did you do to them?' He says, 'I told them about the cable.' I have spoken to him about it. I have spoken to him about it every night this winter."
of nettie: "There was a banker here who had not eaten in nine days. I gave him the edge of one of her pies. He cried, and he bought the railway."
of ottilie: "We trained together. She said that she would rather have the quiet ones. I have often wondered what she did about the man in the drawer."
secret: Sister Blaise is not a nurse; she came up as a patient, was told she had a month, and that was eleven winters ago
msg soup: Room nine has eaten. He asked for a second plate, and then he asked for his trousers. He is a new man. He does not remember you, but he keeps on asking the staff who it was that called him an idiot.
# first | Somebody else's cigar | first
"If you are a doctor," says the nurse on the balcony, "this is a thermometer." The cigar is as long as her hand. There is a drop of nine hundred feet past her shoes. She has a look at you. "You are not a doctor. You have got mud on you. Oh, how lovely. Real mud."
> Hold out your boot | w+5 t+3 | She puts one finger on it. "I have not been down since the autumn," she says. "Blaise. It is Sister, when they are listening. What are you ill with? Is it money?"
> "Whose is it?" | w+4 t+4 | "Room four's. He has been told that it will kill him. I am smoking them for him. It is a kindness." She flicks the ash over nine hundred feet. "Sister Blaise."
> "How do I get in without being ill?" | w+4 t+5 | "You give your name in a tired way," she says, "and you look at the view, and sigh." You sigh. "That is a suite, with a balcony," says the nurse. "Blaise. I am on nights."
# nine | Room nine | once t=8
"There is nothing wrong with him," says Blaise. "I have got a chart here as long as a tablecloth. He is thirty. He has got eleven hotels. And he is going to die, about Thursday, because he has made up his mind to it, and nobody that he pays has got the nerve to tell him not to." The bell has gone for room nine, very weakly, twice.
> Go in and tell him he is an idiot | w+7 t+5 msg:soup:28 | "I beg your PARDON?" says room nine. He sits up. It is the first time in a month. You go on for ten minutes. He throws a grape at you, and it is quite a good shot.
> Eat a pie, in front of him | w+6 t+4 msg:soup:28 | It is one of Nettie Sugg's. You do not offer. You just make the sort of noise that one does. "What," says a small voice out of the pillows, at last, "is that?"
# month | A month at most | once t=20 after=nine secret
It is snowing up past the window. She has turned her chair round. "They gave me a month," says Blaise. "I was in room nineteen, with a view. I had come up with one bag. There was a girl on the desk who had gone off with a skier. So the bell went. And nobody came. And I thought, well, I am up." She has got her cap in her lap. "Eleven winters. I do not know the first thing about it. I hold on to their hand and I tell them not to be so silly."
> "Have you ever asked what became of the month?" | w+6 t+6 | "I looked at the X-ray, once," says Blaise. "It was somebody else's. It was a goat, Emil thinks." She laughs until she coughs. Then you both listen, for just a moment, to the cough.
> "You are the best nurse on the line." | w+7 t+6 | "I am the only one who has read the end of that novel," she says. But she sits up straighter. She puts the cap back on, and it takes her three goes to get it right.
> "So they are paying for a fraud." | w-7 t-8 g+20 | "They are paying for a view," says Sister Blaise. "I come free." She rings the bell for the porter, and it is the only time that you ever hear of anybody coming.
# goat | Visiting hours |
There is a goat in the corridor. It has an air of having been sent for. "Every evening," says Blaise. "It goes in to see room four. He is a judge. It gets up on the bed and it looks at him, and in the morning he is a much better man. We do not put it on the bill."
> Show the goat in | w+4 t+2 | "Not guilty," you hear, through the door, after a good long while. The goat comes out. It has had the flowers.
> "What does it want?" | w+5 t+2 | "I think it is his conscience," says Blaise. "He thinks it is a goat. It is the most hopeful case that I have got."
# jump | At the bottom of the jump | by=day,dusk
"Left leg," says Blaise. A man is coming down out of the sky with his arms going round and round. "I say it will be the left. I have a bag here, and a brandy, and a card with my address." There is a soft sort of thud. "There. Now I am going to go over, and be an angel."
> Bet on the right | w+5 t+2 | It is both. You split it. The man says that he saw a light, and a face. "That was me," says Blaise. "Hold still. Is there a Mrs Skier?"
> "Why do they do it?" | w+4 t+3 | "There is a bit in the middle where nobody can ring for them," she says. She does not take her eye off the next. "I should go tomorrow. I would do it in the cap."
# bed | The bed by the window | once did=edith=asked,taken,left
"You are the one who came for Miss Calloway," says Sister Blaise. She has not looked up from the chart. "Room forty. Nine years I did her pillows. There was nothing the matter with her chest. I wrote down that there was, every night, at ten, and I underlined it." The pen goes on. "I should like you to know that I underlined it."
> "Who told you to?" | w+3 t+4 | "Nobody told me," says Sister Blaise. "It was on the chart when I came on. One does not like to be the person who changes a chart." She caps her pen. "I do, now," she says. "I change them all the time. I have sent home eleven."
> "She does not blame you." | w+4 t+3 | "No, she would not," says Sister Blaise. "I would sooner that she did. It is a very inconvenient virtue, in a patient." She blows her nose like a trumpet, and gives you a pill for yours.
> "What is on my chart?" | w+5 t+2 | She does look up. It takes her about a second and a half. "Interferes," says Sister Blaise. "Prognosis good."

@ emil | Emil Fauch | Emil | Cable car man, and trapper | he | city=10 temper=dry door=room sweet=blaise
is: Has gone up and down one mountain sixty thousand times, and has not yet arrived.
stranger: A man in a fur hat, talking to a wire
taste: chases+2 races+1 barrels+1 crimes+0 fights+0 trade+1 gym+1 mug-1 heists+1
loves: Cheese Over a Small Fire, Sable Lining, Brass Barometer, Confiscated Brandy, Good Umbrella
hates: Bolt Action Rifle, Bottle of Scent
ties: blaise+25 bram-15 imogen+10 morag+10
day: 22-6 * * - | The top hut | asleep, in nine skins
day: 6-10 * * yard | Up on the pylon | with a can of oil, no gloves, and a song
day: 10-18 1-6 * downtown | The cable car | telling a party of six about the wire
day: 10-18 7 * back | The high wood | letting things out of other people's traps
day: 0-24 * cold back | The top hut | with a fire, and a cheese in front of it
day: 0-24 * * strip | The Marmot | in the corner where the stove is, with a bowl of cherries in something
of blaise: "She says to me, 'Emil, you must not frighten them.' I say to her, 'It is good for the blood.' She laughs. So now I must frighten them every day. You see how it is."
of bram: "He came for a holiday. He got in my car, and he asked me what it was hung from. I told him. He walked down. In shoes."
of imogen: "She stayed one winter, and she never had any money. She paid me with a brooch. I had it looked at. It was better than she knew."
secret: Emil Fauch sees a sixth man in the snow every winter, going along ahead of him, and has learned to follow
msg fox: She came back. The vixen, with the foot. She has got four behind her. She stood on the woodpile and she let me see them. She was looking about, for someone taller. I told her that you were in town.
# first | What it hangs from | first
"This wire," says the man in the fur hat, as the ground goes away, "is as thick as my thumb. This, not that. That one I lost." There are five other people in the car, and none of them is breathing. "It was put up by my uncle. He was, how do you say it? An optimist."
> "What happened to him?" | w+6 t+3 | "He is this lump, here," says the man, and the car goes over it, bump. A lady faints. He looks at you, bright as a robin. "Fauch, Emil. You will have some cheese with me at the top."
> Jump up and down | w+5 t+1 | He looks at you with his mouth open. Then he starts to jump too. "Nobody!" he shouts, over the screaming. "Sixty thousand times! Nobody has EVER! I am Emil!"
> "It seems very well looked after." | w+4 t+5 | He is quite put out. He bends down to your ear. "It is," says the man in the hat, low down. "I am up there every day. Do not tell them. Emil Fauch."
# vixen | A foot in a wire | once t=8
There is blood on the snow, and it goes on ahead, three feet and then a drag. "Not mine," says Emil. "I have not set one in nine years. It is a man from the hotel. He would like a collar." He has seen her, under the fir. All that you can see is two lamps. "She will have my hand off," he says. "That is all right. I am used to it."
> Hold her head, in your coat | w+6 t+7 msg:fox:50 | It is a new coat. It was. Emil has the wire off in a second. She stands there on three and a half feet, and looks from one to the other of you, as if to know you again.
> Go and see the man at the hotel | w+5 t+4 msg:fox:50 | He is a reasonable man, once he is up on the pylon. He says so several times. Emil finds the rest of the traps on his own doorstep in the morning, in a very neat pile.
# sixth | The sixth man | once t=20 after=vixen secret
The snow is coming sideways. You have hold of his belt. "Do you see him?" shouts Emil. There is the lamp, and there is the white. "There! In front!" You are not sure. There might be a sort of thickness in it, about as tall as a man. "He is there each winter!" Emil is shouting, quite cheerfully. "He knows the way! We were five, that time. I was the one that came down. I counted, and there was always six!"
> "Then go where he goes!" | w+6 t+7 | You go where he goes. There is a wall, all at once, and a door in it. Emil shuts it behind you. He opens it again, and puts out a piece of cheese, on a plate.
> "There is nobody there, Emil!" | w+4 t+4 | "No!" he agrees at the top of his voice, and he turns left, where there is no path, and you go after him. In the morning you see where you would have gone if you had kept straight on.
> "And what became of the other four?" | w+3 t+7 | You ask him that indoors, by the fire. He takes some time to cut the cheese. "One was my uncle," says Emil Fauch. "I tell it as a joke. It is very heavy, else. You can see how it would be."
# cheese | Over a small fire |
"You do not eat it," says Emil. "You wait. You are not hungry; you are not even thinking about it. You look out of the window. It gets so that it is nearly insulted." The cheese has put one foot over the edge of the plate. "NOW," he says.
> Wait a second longer | w+5 t+3 | He looks at you, and at the cheese, and at you. You see sweat on him. "NOW," you say. It is the best thing that you have ever had in your mouth. He takes off his hat to you.
> Now | w+4 t+2 | You burn yourself from here to there. So does he. There are tears running down both your faces, and neither of you can put it down.
# stop | Halfway |
The car has stopped, half way. It swings. There is a great deal of nothing underneath, with a cow at the bottom. "It is not broken," says Emil. "It is noon. I have a sandwich, at noon." The bishop has started on a prayer. "He always does this," says Emil to you. "He has a season ticket."
> Share the bishop's prayer | w+4 t+2 | "Amen," says the bishop, wiping his forehead. "Do you know, I never feel it, down in the cathedral?" He gives you half an egg.
> Wave to the cow | w+5 t+2 | You wave. Emil waves. After a little the bishop does. The cow thinks about it. Afterwards, everyone in that car will tell you that she nodded.
TXT;
