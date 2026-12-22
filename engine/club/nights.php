<?php
/**
 * LMCodes: what can happen in a night at a player's club. The rules are in engine/mods/ClubNight.php, which reads this:
 *
 *     @ id | when | w=how often  if=what must be true, with ! for what must not
 *     The story, on one line. {act} {door} {bar} {host} {star} {club} {city} {drink} {who} are filled in.
 *     a Label | what it leans on, chance, $cost | what follows if it works | what follows if not
 *     + what happens      - what happens if it does not       (a sure thing has no minus)
 *
 * when: door, show, late, and the special ones: raid, critic, star, deal, echo (comes back days later) and plot (the rival).
 * leans on: door, bar, host (the skill of whoever has that post), act (how well they know you), nerve, charm, name, sure.
 * what follows: b buzz, n standing, c crowd in percent, m money and $ cost in tenths of a unit, s cases, h heat, o the
 *     act's opinion of you, f their fame, l the loyalty of the one it leaned on, g the rival's grudge,
 *     lead:heist, lead:crime, lead:mug, echo:id, trust:who (on the phone).
 */
return <<<'TXT'
@ fur | door | w=3 if=!door:knock
A party of six in borrowed furs says that they know the owner. {door} looks at the furs, and then at you. One of them still has the shop's ticket on it.
a Let them know the owner | charm 70 | b+6 c+4 | b-4 m-5
+ They dance as if the furs were due back at nine, which they are. Half the room thinks that they are somebody.
- They know the owner so well that they never pay for a thing. One of the furs is left in lieu. It is cat.
b Full price, and a smile | door 78 | m+5 | b-5
+ They pay. The one with the ticket pays twice, to stop {door} reading it aloud.
- They leave at the top of their voices, and take a taxi queue of real customers along.
@ soaked | door | w=3 if=!theme:rain
It has come on to rain. The queue is wet through, and shrinking from the back.
a Bring them all in | door 72 | c+12 b+3 | b-6 s-1
+ They steam like horses, buy like sailors, and tell everyone about it.
- There are not enough hooks, and not enough floor. Somebody has hung a coat on somebody.
b Send out hot gin | bar 82 $4 | b+7 n+1 | b+1
+ Nobody has ever been given a drink in that street before. They would queue until Sunday now.
- By the time the tray gets out there, the gin is mostly weather.
c Let the rain choose | sure | c-8 b+2
+ Those who are left really want to come in. It is a smaller room, and a better one.
@ child | door | w=1 if=!known:kid
There is a child of about eleven asleep in the coat rack, under what turns out to be the coat of a magistrate.
a Find a blanket, say nothing | sure | b+1 n+1 echo:kid
+ {host} puts a chair across the doorway of the cloakroom. In the morning the child is gone, and so is a sandwich.
b Send for a constable | sure | b-3 h+2
+ A constable comes, and stays for one, and looks at everybody. The child went out through the window long before.
@ constable | door | w=2 if=heat1
A constable has stopped across the road. He is not doing anything. He is doing it very thoroughly.
a Take him a coffee | charm 74 $2 | h-4 n+1 | h+3
+ He has a sister who sings. By the second cup you have promised to hear her, and he has walked on.
- He writes down the time, the coffee, and the shape of your ears.
b Turn the lamps down | host 80 | b-2 h-2 | b-7
+ From the street it is a dark house with a hum in it. He gets cold and goes.
- From the street it is a dark house. The queue reaches the same conclusion.
c Let him stand there | nerve 58 | b+5 | h+5 b-3
+ The room finds out, and loves it. Nothing sells a drink like a policeman on the wrong side of the glass.
- He is still there at one. By then there are two of him.
@ stag | door | w=3 if=!door:list
Fourteen men from the tannery, one of them getting married in the morning. He has been painted.
a In you come | door 60 | m+12 b+5 | b-9 m-6
+ They drink the rail dry, sing in tune, and carry the groom out feet first at one, as is proper.
- By eleven he is on the table, by half past it is firewood, and the paint has got on everybody.
b Half of them | host 76 | m+6 b+2 | b-5
+ They draw lots on the pavement. The groom loses, and is much relieved.
- The half outside sing to the half inside, through the letter box, all night.
c Not tonight | door 84 | n+1 | b-6 l-1
+ {door} explains it to them one at a time. They go off to spoil somebody else's floor.
- They take it badly. {door} takes it on the chin.
@ twin | door | w=2 if=door:list
Two women are on the step, and they are both on the list, and they are both Mrs Amelia Harcourt.
a Let them both in | host 70 | b+8 n+1 | b-5
+ They were both married to him. By midnight they are at one table, comparing dates, and the room has gone quiet to listen.
- The third Mrs Harcourt arrives at eleven, with him.
b Ask which has the invitation | door 75 | m+4 | b-4
+ One of them has it. The other has a better hat, and pays to come in.
- They both produce it. {door} reads them, and then reads them again, and has to sit down.
@ bribe | door | w=2 if=staff:bribe
The room is filling with people who cannot have paid, and {door}'s second coat is hanging very low on one side.
a Turn out the pockets | nerve 72 | m+9 l-2 | m-5 l-3
+ He hands it over with the air of a man giving to charity. It is a good deal more than you thought.
- There is nothing there but peppermints. He is hurt. You will be paying for that.
b Ask for half | sure | m+4 l+1
+ He counts it out at once. He had it ready. He has worked for people like you before.
@ rope | door | w=3 if=thin
The street is empty. {host} says that a crowd will only stop for a crowd.
a Hire twenty people to queue | host 76 $4 | c+16 b+5 | b-3 n-1
+ They queue so well that forty more get in behind them. You pay off the twenty and keep the forty.
- They are all from the same boarding house, and tell everybody so.
b Prop the doors and play to the street | act 66 | c+12 f+3 | b-4
+ Windows go up all along the row. Then coats are put on over pyjamas.
- What goes up along the row is a bucket.
c A quiet night, then | sure | b+1 o+1
+ Eleven tables, and everybody can hear the words. It has been worse.
@ crush | door | w=3 if=full
They are eight deep on the pavement, and somebody's hat has gone through the window without its owner.
a One out, one in | door 80 | m+4 b+3 | b-3
+ {door} runs it like a lock on a canal. Everybody gets in who can swim.
- They come out of the back, go round, and get in again. You are full of the same forty people.
b Open the cellar for standing | host 60 | m+12 c+8 | b-8 s-1
+ It is dark, it is damp, and by one o'clock it is the only place to be.
- Somebody leans on a tap, and it is some time before anybody mentions it.
c Put the price up, now | nerve 66 | m+12 | b-7 n-1
+ The ones at the front pay so as not to have queued for nothing. That is how most things are sold.
- They remember what it said on the board. One of them has a pencil and puts it right.
@ scalper | door | w=2 if=star2
A boy on the corner is selling tickets to {club}. You do not have tickets.
a Buy the lot, and give him a job | sure $3 | n+2 echo:kid2
+ They are better printed than anything you own. He asks for a cap with a badge.
b Honour them | host 72 | c+10 b+5 | b-4 m-4
+ He sold them for twice your price. Everybody inside feels like a person with a ticket.
- He sold rather a lot of them.
c A word in his ear | door 82 | m+4 | n-1
+ He gives back the money. Most of it. He is very quick.
- The word is overheard, and comes back as three different words.
@ gangmen | door | w=2 if=turf
Four quiet men with the same tailor. This part of {city} answers to somebody, and they have come to see whether you do.
a The good table, on the house | host 80 $6 | b+3 h-2 | b-3
+ They eat, they nod at the band, and one of them straightens a picture on the way out. You will not be troubled.
- They stay until the chairs are on the tables, and nobody else dares to leave first.
b The same as anybody | nerve 60 | n+3 m+4 | b-8 s-2
+ They look at each other. Then one of them laughs, and pays for his coat.
- They pay for their coats. The mirror behind the bar goes at ten past two, and nobody saw it.
@ myturf | door | w=2 if=myturf
Your own people are on the step, in clean shirts. They hold this city, and they have told everybody whose place this is.
a Front row, all of them | door 74 | b+8 n+1 | b-6 m-4
+ They behave. It is unnerving. Strangers buy them drinks to be on the safe side.
- They behave until ten.
b Spread them about the room | host 82 | b+4 h-2 | b-1
+ One to a table, near the walls. You never had a politer crowd.
- It is hard to dance with a man who is counting the exits.

@ freeze | show | w=3 if=temper:nervous
{act} is standing behind the curtain with both hands on it, and is not going to let go.
a Clear the wings, and wait | act 72 | b+8 o+4 f+3 | b-7 o+1
+ Four minutes is a long time. Then one note, on its own, in the dark, and you could have heard a glass being put down.
- Eleven minutes is a very long time. Somebody starts a slow handclap, and it is catching.
b A large brandy | bar 64 | b+6 f+2 | b-4 o-2
+ They go on like a lamb and come off like a lion.
- They go on like a lamb and come off over the front of the stage.
c Go on yourself until they are ready | charm 55 | b+9 n+2 o+3 | b-6 n-1
+ You know one song and half of a joke. It is the half that does it. {act} walks on laughing.
- It turns out that you do not know the song either.
@ clause | show | w=3 if=temper:proud
{act} will not go on. The clause about the lamps says rose, and these are peach.
a Find rose lamps | host 72 $4 | b+6 o+4 | b-4 o-1
+ There is a dentist on Pell Street with exactly the shade. He is in the second row now, next to his lamp.
- They are found at ten to one. The set starts at ten to one.
b Read them the clause about the fee | nerve 62 | b+3 m+4 o-2 | b-8 o-5
+ They read it too. They go on, and sing every word of it at you.
- They have a clause about people who read them clauses.
c Say that this is rose | charm 58 | b+5 o+1 | b-5 o-3
+ It is said with such a straight face that they look again. By the second number everybody can see it.
- They call for the electrician, who is honest.
@ smash | show | w=3 if=temper:wild
{act} has just put something through the piano. It may have been a chair. It went in like a letter.
a Keep playing | act 70 | b+11 f+5 m-5 | b-5 m-10
+ What is left of it sounds better. People will say that they were here, and many of them were not.
- It is a short set after that. It is mostly splinters.
b Bring the curtain down | host 80 | b-2 m-3 | b-8 o-4
+ {host} says a few words about an interval. The piano is taken out in two trips.
- The curtain comes down on {act}, who takes it personally, and then takes it down.
c Send them the bill, on stage | charm 60 | b+7 o+2 m-2 | o-6 b-3
+ It goes out on a tray. They read it aloud, with feeling, and it gets an encore.
- They sign it. They sign it with your name.
@ weep | show | w=3 if=temper:gloomy
{act} is on the fourth song about the same funeral. There are people crying at the good tables.
a Let them cry | bar 74 | b+8 m+5 f+3 | b-6
+ They cry, and they order. {bar} has never sold so many doubles to people with their eyes shut.
- They cry, and they put on their coats.
b Send up a request for something quick | act 66 | b+6 o+1 | b-4 o-3
+ They play it. It is the same song, but it has somewhere to be.
- {act} reads the request, folds it up small, and plays it at half speed.
@ raise | show | w=3 if=temper:sharp
{act} has counted the house, done a sum on a cuff, and would like a word before the second half.
a Pay the difference | sure $8 | b+5 o+4 f+2
+ They go back on as though the money had been put in at the shoulders.
b Show them your own sum | nerve 64 | b+3 o+2 | b-6 o-3
+ You go through it line by line. They find a mistake, in your favour, and shake hands on it.
- They find a mistake in theirs, too. It is bigger.
c Offer a share of the door | host 72 | m-2 b+8 f+3 | m-7 b-1
+ Now they want it full. They go out to the pavement in the interval, and sing it full.
- It was already full.
@ hymn | show | w=3 if=temper:sweet
{act} would like to bring somebody's grandmother up on stage. She is eighty. She says that she used to do this.
a Give her the stage | act 76 | b+10 n+2 f+2 | b-3 o+2
+ She used to do this in a tent, with knives. The whole room stands on its chairs.
- She used to do this very slowly. But nobody would have it said that they did not clap.
b After the set, perhaps | host 80 | b+2 | b-3 o-2
+ She is asleep by then, in the good chair, with somebody's coat on her. It does the room no harm.
- She has a carrying voice, for eighty.
@ strings | show | w=2 if=act
A string goes, and then the lights, and there is {act}, in the dark, with nothing.
a Candles | host 78 | b+9 f+4 | b-3
+ One on every table. {act} does the whole of the second half at a murmur, and nobody goes to the bar, or anywhere.
- There are three candles. It takes a while to find that out in the dark.
b Everybody sings | act 66 | b+8 o+2 | b-6
+ It starts at the back. By the chorus they can hear it at the tram stop.
- It starts at the back and stays there.
c Free drinks until it is mended | bar 88 | b+6 s-2 | b+1 s-3
+ {bar} can do it by feel. The lights come back at midnight, and people boo them.
- It is mended in four minutes. Nobody tells you for an hour.
@ encore | show | w=3 if=act,!thin
They will not let {act} off. It is the third encore, and the licence says midnight.
a Let it run | act 74 | b+10 f+6 h+3 | b-3 h+4
+ It is ten past two. You could not have stopped it with a hose.
- The fourth is one too many. You can always tell, afterwards.
b Lights up, and leave them wanting | host 82 | n+2 f+3 | b-5 o-2
+ They go out into the street humming. That is what a poster is for, and it cost nothing.
- What they wanted was the encore.
@ rivalact | show | w=2 if=act,foe
The one act in the city that {act} cannot abide is at table six, eating olives, loudly.
a Seat them nearer | charm 60 | b+12 f+5 | b-8 o-4
+ {act} plays the whole set at table six. By the end the olives have been put down.
- It is hard to say who threw the first olive. It was not an olive by the end.
b Move them behind the pillar | host 82 | b+3 o+3 | b-3
+ With the pillar in the way they can only be heard to chew. {act} blows you a kiss.
- They can be heard to say what they think of pillars.
c Get them both on stage | nerve 42 | b+18 n+4 f+8 | b-10 o-6
+ They loathe each other in perfect thirds. People will ask you about it for years.
- They loathe each other. The perfect thirds do not come up.
@ gramo | show | w=4 if=noact
There is no act. There is the gramophone, {host}, and nine records, one of which is a lecture on bees.
a Dancing | bar 74 | b+7 m+4 | b-3
+ Nobody has to be polite and listen. They dance until the needle is a nail.
- They have danced to all nine by eleven. The bees get a second hearing.
b Open the floor to anybody | charm 62 | b+9 n+1 echo:discover | b-6
+ A plasterer with a cold sings two songs. Nobody in the room will ever get over it.
- A man does birds. He does all of them.
c Play the bees | nerve 44 | b+12 n+2 | b-7
+ In the dark, with the lamps down, it turns out to be about love. People ask what it was.
- It is about bees.
@ dance | show | w=3 if=room:floor
A couple has the floor to themselves. Nobody told the others to move. The others just stopped.
a Turn a lamp on them | host 78 | b+9 n+1 | b-4
+ They never look up. In the morning you find that they left a shoe, and that it is worn right through.
- They are not married. Or they are, but it is not to each other, and table nine has just stood up.
b Send over a bottle | bar 84 $2 | b+5 l+1 | b+0
+ They drink it standing, foreheads touching, and dance on. Table after table orders the same.
- They do not drink. They thank you, and go home, and take the evening with them.
@ kitchen | show | w=2 if=room:kitchen
There is a smell of burning. It is only the kitchen, says {host}, in the voice of somebody on a burning ship.
a Everybody out of the kitchen | nerve 74 | b+2 | b-6 m-8
+ A pan, a towel, and one eyebrow. You serve it as the special. It sells.
- A pan, a towel, a curtain, and the wall that the curtain was in front of.
b Call it a flambe | charm 62 | b+9 m+5 | b-7 m-6
+ They applaud. Four tables want one. The cook has to set light to it again, on purpose this time.
- They applaud until it reaches the hats.
@ spill | show | w=2 if=staff:looks
Roman has served table two a glass of something blue. There is nothing blue behind that bar.
a Taste it yourself | nerve 62 | b+8 n+1 l+2 | b-5
+ It is wonderful. You will never find out what it was. He has already forgotten.
- You are better by Tuesday.
b Take it back with an apology | host 84 | b+1 | b-3 l-1
+ They get something brown. The blue goes into the drain, and the drain goes quiet.
- She has finished it, and wants another, and has started to see the point of everything.
@ wager | show | w=2 if=tag:rich
Two gentlemen have five hundred each on which of them can stay silent for longer. It is the best table in the house, and it has gone dead.
a Hold the stakes | charm 74 | m+10 b+2 | b-5
+ At midnight they are both still at it. The house has a rule about stakes that are not collected. It is a new rule.
- They sit there. Their wives sit there. It spreads.
b Have the waiter tickle one | bar 58 | b+9 | b-4 m-4
+ The shriek is heard in the street. The loser pays up, and buys for the room out of sheer relief.
- He was the wrong gentleman. He was not in the bet.
@ amateur | show | w=6 if=theme:amateur
Number eleven is a coalman with a saw and a bow. He says that it plays Handel.
a Let him | charm 60 | b+10 n+2 echo:discover | b-5
+ It plays Handel. Large men with black hands look at the ceiling and blink.
- It plays a saw.
b The hook | host 78 | b+7 | b-4 n-1
+ It gets the biggest laugh of the night, and he bows, and wants to know when he can come again.
- The room has taken to him. The room boos the hook.
@ masks | show | w=6 if=theme:masks
At the stroke of twelve the masks come off. There is one more guest than there were tickets, and that one is not taking it off.
a Ask them to dance | charm 64 | b+10 n+2 lead:mug | b-4
+ Whoever it is dances beautifully, and says three things in your ear about a man who carries too much money. Then there is a mask on a chair.
- They dance you as far as the office door and ask, very politely, what is in the safe.
b Lock the doors | door 66 | b+4 h-2 | b-9
+ It is Inspector somebody, in his wife's hat. He would be grateful if this went no further. It will not. Not yet.
- There is nothing like a locked door for finding out who gets nervous. It is everybody.
@ wake | show | w=6 if=theme:wake
The man in the coffin is only the piano tuner, and he was paid to lie still. He has just been recognised by somebody he owes money to.
a Let the wake go on | nerve 62 | b+10 | b-5 m-4
+ The creditor makes a speech. It is very moving. The tuner opens one eye, and is forgiven, up to a point.
- The creditor starts to go through his pockets. It is hard to stay dead with that going on.
b Close the lid | door 80 | b+5 | b-4
+ Six men carry him out at a dignified walk, and then at a run.
- It is a stage coffin. It has no bottom.
@ sailors | show | w=6 if=theme:harbour
The crew of the Marguerite is on table four, and the crew that rammed the Marguerite is on table five.
a A song that they all know | act 66 | b+12 n+1 | b-9 m-6
+ It has forty verses and a stamping part. By the thirtieth they are all from the Marguerite.
- They all know it. They know different words.
b Swap the chairs about | host 72 | b+6 m+4 | b-7
+ Every man finds himself next to an enemy with a full glass. It is hard to keep up.
- Every man finds himself within reach.
@ clothes | show | w=6 if=theme:wrong
A banker in overalls and a docker in tails have been mistaken for each other all night. The docker has just been offered a loan.
a Tell him to take it | charm 62 | b+9 lead:crime | b-3
+ He signs with a flourish. The banker laughs, and tells him where the bank keeps its spare keys, as one toff to another.
- He asks what the interest is. The game is up. He has, it turns out, a very good head for interest.
b Announce it | host 74 | b+8 | b-5 n-1
+ They change hats, to cheers. The docker's is worth more.
- The banker did not know that it was a joke until just now.
@ widows | show | w=4 if=theme:candles
By candlelight, at the corner table, somebody is asking somebody to marry them. It is going slowly. The waiter is standing there with the fish.
a Have the band play very softly | act 74 | b+10 n+1 | b-3
+ She says yes to the tune before he has got to the question. The fish is cold, and nobody will ever mention it.
- They play very softly the song that he was married to the last one to.
b Send the waiter in | bar 70 | b+4 m+4 | b-5
+ It breaks the tension. She laughs, he asks, and they order the pudding as well.
- She takes the fish. She says that she will think about it. She says it to the fish.
@ tab | late | w=3
A regular has run up a tab as long as an arm. He puts his watch on the bar, face down, and does not look at it.
a Push the watch back | sure | m-6 n+2 echo:watch
+ He puts it on again. He cannot get the strap done up, and {bar} does it for him.
b Take the watch | sure | m+7 n-1
+ It is a good watch. It has a name on the back, and it is not his.
c Give him an apron | bar 72 | m+2 l+1 b+3 | m-4 b-2
+ He washes four hundred glasses and sings to every one of them.
- He washes four hundred glasses. You had four hundred and sixty.
@ fight | late | w=4 if=!door:knock
Two men at the bar have stopped shouting. That is how you can tell.
a Send in {door} | door 70 | b+4 | b-7 m-6
+ They are out on the pavement before either of them has chosen a hand. Only one stool has to be buried.
- {door} goes in. A minute later {door} comes out, by the other door, without a sleeve.
b Between them, yourself | nerve 58 | b+8 n+3 | b-6 n-1
+ You say something quietly. Neither of them will ever tell what. They shake hands, and look at the floor.
- You say something quietly. It is the last thing that you say for a good half hour.
c Take bets | charm 62 | b+9 m+8 h+3 | b-8 m-7 h+4
+ It is a good clean fight, and you had the short one at fours.
- It is a good clean fight until everybody has money on it.
@ short | late | w=3 if=staff:till
The drawer is short again. {bar} is polishing a glass that was clean ten minutes ago.
a Ask what the money is for | charm 74 | l+3 n+1 | l-2 m-4
+ You are told. You wish that you had asked earlier. It stops, more or less, and what is left of it you both call wages.
- You are told a story about a horse. It is a different horse from last time.
b Count it out loud | nerve 68 | m+8 l-2 | b-4 l-3
+ By the time you reach the end it is all there. There is even a little over.
- You lose your place. {bar} has not taken either eye off you.
@ mirror | late | w=2
There is a hole in the ladies' room wall. It is an old hole, and it goes through to the building next door, and next door is a pawnbroker.
a Have it bricked up | sure $3 | n+1
+ The bricklayer says that he has bricked it up twice before, for other people.
b Put a lamp to it | nerve 62 | lead:heist h+1 | h+4
+ You can see the back of the safe. More to the point, you can see who else has been to look at it, and what they were carrying.
- You can see an eye.
@ ledger | late | w=2 if=!thin
Somebody has left a ledger under a table. It is not yours. The figures in it are a good deal better than yours.
a Read it | nerve 72 | lead:crime | h+3 n-1
+ Deliveries, dates, and the name of the man who does not check. You put it back. Somebody comes for it, white as a plate.
- You are on page nine when its owner coughs, behind you.
b Hand it in to the bar | sure | n+2 echo:ledger
+ {bar} puts it behind the good bottles. It is asked for within the hour, by three different people. Only one can describe it.
@ taxi | late | w=2
Four in the morning. One customer is left, in a very good coat. He does not seem to have anywhere to be. He does not seem to have been told so.
a Sit down with him | charm 68 | n+2 lead:heist | b-1
+ He was the night manager of a bank for thirty-one years, until Friday. He would like to talk about it. He would like to draw it.
- He would like to talk about his boat.
b Chairs on the tables | host 86 | m+3 | n-1
+ He takes the hint, and leaves a tip that you could rent a room with.
- He takes a chair down again.
c Find him a bed upstairs | sure | n+1 echo:coat
+ He is up before anybody, and has swept the floor. He leaves a card with nothing on it but a number.
@ empties | late | w=2 if=own
A man in the trade has had four of your {drink}. He would like to know where you get it, and he has stopped smiling.
a A cousin in the country | charm 68 | n+2 b+2 | h+5
+ He asks if the cousin has a sister. He takes two bottles for his wife, and pays shop price.
- He knows the country. He knows most of the cousins.
b Offer him a case | bar 78 | s-1 n+3 | s-2 h+2
+ He pours it for his own friends. There is a good deal of asking where it came from, among people worth being asked by.
- He takes the case. He comes back for another, with a colleague.
@ rust | late | w=2 if=rail,!own
There have been remarks about the drink. One of them has been scratched into the bar.
a Good stuff for the last hour | bar 76 $5 | b+7 n+1 | b+1
+ They forgive you by the glass.
- They do not notice. That is the trouble with what they had before.
b Frame it | charm 58 | b+5 n+2 | n-2
+ With a little brass plate. People order it by the name in the insult.
- It gets answered. There is not a lot of bar left to write on by three.
@ jealous | late | w=2 if=act,temper:sharp
A person with a cigar and a fast car would like to talk to {act} about their future, in the yard, with the motor running.
a Go and stand beside them | nerve 66 | o+6 n+1 | o-2 b-3
+ You say nothing. You hold the umbrella. {act} hears the offer out, looks at you, and asks what time tomorrow.
- You say nothing. {act} notices that you say nothing.
b Offer more | sure $9 | o+7
+ It is not the money. It is that you did not even stop to add it up.
c Wish them luck | sure | o-3 n+2 f+4
+ You mean it. They will tell people so, in better rooms than this one.
@ letter | late | w=2 if=act,bond
{act} has written a song. It is about this place. It is about you, and it is not altogether kind.
a Ask to hear it | act 74 | b+9 f+6 o+3 n+3 | o+1 b-2
+ You are the villain, and you get all of the good lines. Nobody will leave until they have heard it again.
- It has no ending yet. {act} looks at you as if you might be going to supply one.
b Ask for the name to be changed | sure | o+1 n+1
+ It now rhymes. You had not thought of that. It rhymes with a great deal.
@ cat | late | w=2 if=!cat
There is a cat on the piano. Nobody brought it. It has eaten a plate of anchovies and is looking at the audience as if they had come about a job.
a It stays | sure | b+3 n+1 cat
+ It is there the next night. It has a side of the piano. There are people who ask for a table on the cat's side.
b It goes | door 48 | b+1 | b+2 l-1
+ {door} carries it out at arm's length. It is back before {door} is.
- {door} has been to the infirmary, and does not want to talk about the cat.
@ snow | late | w=2 if=tag:quiet
It is so quiet by two that you can hear the ice give way in the glasses. Nobody has gone home.
a Lock the door, with everybody inside | charm 70 | b+8 n+2 m+3 | b-4
+ It is not a club any more. It is some people in a room. They will spend years trying to find it again.
- Somebody had a train.
b Last orders | bar 84 | m+4 | b-2
+ They order as if it were a prescription.
- They look at {bar} as if somebody had turned on the ceiling light.
@ payday | late | w=5 if=theme:payday
It is two in the morning on payday, and a man is trying to buy the bar. Not a drink. The bar.
a Sell it to him | charm 66 | m+12 b+4 | b-3 m-3
+ He signs for it on a napkin. You rent it back from him for one drink. He is a landlord now, and buys for his tenants.
- In the morning he comes round with the napkin, his wife, and her brother, who reads.
b Put him in a taxi | door 82 | n+2 | b-3
+ You count what is left of his wages into his shoe, where his wife will look. She writes you a note.
- He has nowhere to go. He has just bought it.

@ raid1 | raid | w=1
The street door goes in at a quarter to one. Whistles, boots, and a voice that has been looking forward to this: nobody is to move.
a Everything down the cellar steps | bar 58 | b-4 s-1 h-8 | b-12 s-4 n-3 h-14
+ By the time they have found the switch it is a temperance meeting with a band. The sergeant takes a leaflet. {bar} wrote it on the way down.
- They find the steps, and what is on them, and what is at the bottom. It goes out to the van in a chain of men, hand to hand.
b Meet them in the hall with an envelope | charm 64 $14 | b-2 h-10 | b-10 s-2 n-2 h-10
+ The inspector has a look round. He says that he has seen all that he needs to see. He has. He counted it.
- He holds it up so that everybody can see it, and puts it in a second envelope, with a number on it.
c Play on | act 46 | b+14 n+5 h-6 | b-14 s-3 n-3 h-12
+ {act} does not miss a bar. One of the constables turns out to have a voice. They stay for the second half.
- The music is taken down in writing, and so are the musicians.
@ raid2 | raid | w=1
{host} has been told by a girl who was told by a tram driver: there are three vans in the next street, with their lamps off, and they are waiting for one o'clock.
a Out through the yard, everybody | host 66 | b-3 n+2 h-10 | b-12 s-3 n-2 h-12
+ At one they come through the door, and find you alone, with a broom. You offer them the broom.
- There is a fourth van. It is in the yard.
b Bottles into the piano | bar 60 | b+3 h-10 | s-5 b-10 h-14
+ Every last one. They ask for a tune. {host} plays one, very carefully, on the top end.
- They ask for a tune.
c Stop the clocks | charm 50 | b+10 n+4 h-8 | b-10 s-3 h-12
+ It is still ten to one when they come in. You show them. They have to go and stand outside, by the law of the land, until it is not.
- One of them has a watch.
@ critic1 | critic | w=1
There is somebody at table three who has not laughed all night and is writing on a cuff. That is Corvin Thripp, of the MonoPaper. He closed the Alhambra with a comma.
a Leave him alone | bar 66 | n+8 b+3 | n-5
+ He is brought what he asks for, when he asks for it, by somebody who does not hover. He underlines something.
- He is so well left alone that nobody takes his order.
b Send over the best you have | host 62 $5 | n+10 | n-7
+ He sends it back. Then he sends for it again. He is seen to loosen a button.
- He writes down what it cost, and what it must have been for.
c Sit down and ask him what is wrong with it | nerve 54 | n+13 | n-8
+ He tells you. It takes an hour. He is right about the chairs. Nobody, he says, has ever asked.
- He tells you. It takes an hour. Then he goes home and tells everybody else.
@ critic2 | critic | w=1
{host} has gone pale. The man complaining about the soup is Corvin Thripp of the MonoPaper, and you do not serve soup.
a Serve soup | bar 52 | n+12 b+3 | n-8
+ From somewhere, in nine minutes, there is soup. It is the best thing that he has eaten in this city. He asks to meet it.
- It is brown, it is hot, and it was, until lately, a gravy.
b Tell him that there is no soup | charm 70 | n+7 | n-5
+ He looks at you for some time. He has been to eleven clubs this week, he says, and has been brought soup in every one.
- He writes: no soup.
@ star1 | star | w=2
The room has gone the wrong kind of quiet. {star} has just sat down at an ordinary table, like a person. {starline}
a Clear the best table | host 72 | n+6 b+6 | n-2 b-5
+ They are moved by inches, without noticing, until they are in the middle of everything. Their being here is all that anybody will remember.
- They are moved. So are the people who were at the best table, and one of those was a bishop.
b Treat them like anybody | bar 68 | n+8 b+3 | b-3
+ {bar} makes them wait their turn. They have not waited their turn since the war. They stay until four.
- They wait their turn. It never quite comes.
c Have {act} play for them | act 62 | n+5 b+9 f+9 | b-4 f-2
+ Halfway through the second number they put down the glass. {act} sees them do it.
- They talk all through it. Everybody stops listening to {act} so as to listen to them.
@ star2 | star | w=2
{star} is at the back door, and would like to come in without being seen. {starline} There is somebody with a camera at the front one.
a In through the kitchen | host 76 | n+5 lead:mug | n-3 b-3
+ They sit in your office with their shoes off and talk about who is in town and what they carry. It is an education.
- In through the kitchen, and out into the middle of the dance floor, with a lampshade on.
b Tip off the camera | charm 66 | n+9 b+4 g+4 | n-5
+ It is the front page: them, you, and a third of your name in lights. They are furious. They ring the paper for a copy.
- It is the front page. You are described as the one with the tray.
@ star3 | star | w=2
{star} has lost something under a table: an earring, a tooth, or a small sum. {starline} Eleven people are already on their knees.
a Lights up, music off | door 74 | n+3 b-3 | n-2 b-8
+ {door} finds it in under a minute, and hands it over in a clean handkerchief. It gets a cheer. It gets a letter, too.
- It is not under the table. What is under the table takes some explaining.
b Find something better | charm 58 | n+8 b+4 | n-3
+ You put your own on the table and say that it must be this. They know that it is not. They wear it home.
- They hold it up to the light. So, in the end, does everybody.

@ booth1 | deal | w=3
Somebody in the back booth has drawn a floor plan on a tablecloth, and does not want the plate back.
a Clear the table yourself | nerve 70 | lead:heist | h+4 b-2
+ You fold the cloth with the drawing on the inside. It goes to a laundry that you own a very small part of.
- A hand comes down on the cloth. It is a large hand, and it knows your name.
b Let the booth for the week | charm 76 | m+9 lead:heist | m+3 h+3
+ They pay in advance, and they pay in talk. You hear which job, and which door, and what the watchman drinks.
- They pay in advance. By Thursday the whole street knows what for.
@ booth2 | deal | w=3
Two people in the back booth are passing an envelope to and fro, and it gets a little fatter each time. They need somebody to hold it. They are both looking at you.
a Hold it | nerve 72 | m+12 n+1 h+2 | m-5 h+5
+ You keep a tenth for the shelf that it sat on. They both say that they never saw you, which is a kind of reference.
- One of them comes back for it. It was the wrong one.
b Find out what it buys | bar 70 | lead:crime | b-3
+ {bar} wipes the next table for ten minutes. It buys a caretaker's night off. Now you know which night.
- They stop talking. They start to look at how clean that table is.
@ booth3 | deal | w=2
The man in the back booth only wants to talk about other people's pockets. He has a list. He was a tailor to half of them.
a Buy the list | sure $5 | lead:mug
+ Who has a false lining, who keeps it in the hat, and who has a brother in the police. It is beautifully handwritten.
b Buy him a drink, and listen | charm 66 | lead:mug n+1 | b-1
+ He gets as far as the letter R. It is enough to be going on with.
- He gets as far as the letter A, and falls in love with somebody at the bar.
@ booth4 | deal | w=2
There is a girl in the back booth with a suitcase, and she wants to sell you what is in it before she has to say what it is.
a Sight unseen | nerve 58 $7 | m+22 | m+0 h+2
+ Candlesticks. Good ones. By noon they are somebody else's candlesticks, and you are a long way ahead.
- Bricks. They are good bricks.
b Ask where she got it | charm 72 | lead:heist | b-2
+ A house with a long drive and an old dog. She got one case out. She says that there were nineteen.
- She looks at the door, and then she is not there. The suitcase is not there either. Nor is your hat.
@ booth5 | deal | w=2 if=known:quill
Sergeant Quill is in the back booth, out of uniform, which somehow makes it worse. He would like to lose a file, and has brought it with him.
a Light the stove | sure $4 | h-12 trust:quill
+ You both watch it go. It was mostly about you. Some of it was very well written.
b Read it first | nerve 60 | h-6 lead:crime | h+4
+ There is a page in it about somebody else's back door. He turns it over for you with one finger, looking at the band.
- He says that he would rather you had not done that. He says so twice, slowly, as if for a pencil.
@ booth6 | deal | w=2 if=known:nib
Nib Osgood is in the back booth with ink on her chin. She has a story that the paper will not print, and two gins in front of her, both of them hers.
a Ask what it is | charm 80 | lead:crime trust:nib | b-1
+ It has names in it, and a warehouse, and the hours that it is not watched. She only wants somebody to be annoyed about it.
- It is about drains. She is right about the drains.
b Give her a better one | charm 64 | n+7 trust:nib | n-2
+ You give her a story about this place. Some of it is true. It runs on Saturday, with a drawing.
- She sees through it at once. She prints that instead.

@ kid | echo | w=1
The child from the coat rack is back, with clean hands and a proposal. There is a window at the rear of the Corn Exchange, about so big.
a Listen to the proposal | charm 84 | lead:crime b+2 | b+1
+ It is a very good proposal. You give it to somebody taller. The child will take a sandwich, and ten percent.
- It is a proposal about sandwiches.
b Send for the sister at the convent school | sure $6 | n+4
+ There are tears, and a great many buttons. Months from now a card will come, with every word spelt right.
@ kid2 | echo | w=1
The boy who used to print your tickets is on the door in his cap. He has turned away a man with a forged one. He is outraged. He did not print it.
a Give him the ticket office | sure | n+3 m+4 b+3
+ You did not have a ticket office. You do now. It has a grille.
b Ask who did print it | charm 78 | g-6 n+2 | b-1
+ The Second Wife has been giving them away with other people's drinks. You frame one, and send it to her.
- He says that a craftsman never tells.
@ watch | echo | w=1
The man with the watch is at the bar again. He puts down an envelope: the whole tab, and something over. He has had some luck. He has brought the luck with him, and there are nine of them.
a A round for all of them | bar 84 | m+18 b+5 | m+12
+ They drink your health by name, which means that he had to tell them your name, and what you did.
- They are quiet, steady drinkers. It is a pleasure to add up.
b Tear up the envelope | sure | n+8 b+3
+ He looks at the pieces. It is some time before he can do anything about his face. The room has seen it, and the street will hear.
@ ledger | echo | w=1
The person whose ledger you did not read is in the back booth. They know that you did not. They have gone over it for thumbs.
a Say that you do not know what they mean | charm 84 | lead:heist n+2 | n+2
+ That is the right answer. In return there is a street, a number, and the name of a dog.
- That is the right answer. They finish the drink and leave a very clean note under the glass.
b Say what it is worth to you | nerve 56 | m+16 | n-3 h+3
+ They had put it aside already. It is in small notes, with a band round it.
- They look sorry. They had such hopes of you.
@ coat | echo | w=1
The gentleman in the good coat has come back. It is not a good coat tonight, it is a wonderful one. He bought the street. He would like to know if you would mind having him for a landlord.
a Not at all | sure | m+20 n+2
+ He tears up this month's rent, and asks if he might sweep the floor again some time. He found it restful.
b Ask what he wants for your corner of it | nerve 50 | n+6 m+8 | n-1
+ He wants a table, for as long as he likes it. It is the one by the wall, with the draught.
- He says that everybody asks him that. He does not say it unkindly. He does not say it again.
@ discover | echo | w=1
The one who got up and sang that night has been asked for by name, all week, by people who were not here. Now they are standing in your doorway with a cardboard case.
a Give them ten minutes | charm 76 | b+12 n+4 | b-3
+ They need only seven. {host} forgets to turn the lamps up again. Somebody from the wireless is patting himself for a pencil.
- It was a cold that did it, that first night. They have got over the cold.
b Send them to somebody who can teach | sure $5 | n+4 o+2
+ They go off up the street with your letter. It is not the last that you will hear of them, but it is the last for some time.

@ poach | plot | w=2 if=staffed
Somebody from The Second Wife has been buying your people's breakfast. It was {who}, two days running, with eggs.
a Raise their wages | sure $8 | l+4
+ {who} tells you about the eggs before you can bring them up. Cosima Thrale is out by two breakfasts.
b Send {who} to accept, and listen | charm 60 | l+1 n+4 g+6 | l-4 n-2
+ {who} worked there for a night and came home with the whole of next month's bill, on the back of a menu.
- {who} accepted, and listened. They liked what they heard. They came back in the end, for the hat, and for more money.
c Say nothing about it | sure | l-3
+ {who} says nothing about it either. The two of you say nothing about it a good deal.
z | 45 | l+0 | l-4 b-6
+ {who} turned the offer down. You only know because {who} told everybody.
- {who} did not come in tonight, and walked back in at eleven, sulking. It had been a trial. It had not gone well.
@ stink | plot | w=2
A man was seen at the back with a crate that ticked, or dripped. The boy who told you is not sure which. He is sure about the smell.
a Two nights in the yard with a lamp | door 74 | n+3 g+5 | b-8
+ They got as far as the coal hole. {door} sent them home by way of their own crate.
- They came in at the front, with tickets. It was in their hats.
b Order a hundred candles and a crate of lemons | host 80 $4 | b+3 | b-5
+ Something went off at ten. Nobody noticed. People asked where you got the lemons.
- It was herring. There are no lemons for herring.
z | 25 | b+0 | b-13 n-2
+ Whatever it was, it was a dud. There is a mark on the coal hole door that will not come off.
- It went off at ten to eleven, under table six. There are people who will never eat fish again.
@ tipoff | plot | w=2
Cosima Thrale had lunch with an inspector. She had the sole. He had seconds, and a sheet of paper, folded small, with your address on it.
a Move the good stock tonight | bar 78 | h-4 n+1 | s-2 h+4
+ They came at eleven and found eleven sorts of lemonade. The inspector asked for a receipt for his time.
- They stopped the cart. It was going very slowly for a cart full of laundry.
b Send the inspector a better lunch | charm 66 $7 | h-6 g+4 | h+5
+ He had the sole again. He found that he could not make out the address after all. It must have got wet.
- He ate it. He wrote that down as well.
z | 30 | h+0 | h+9 b-6
+ He must have lost the paper. He looks like a man who loses paper.
- They stood at the bar all evening with their hats on, asking people how they spelt their names.
@ price | plot | w=2
There is a painted board on the pavement outside The Second Wife: half price, all week, and a drawing of somebody asleep who looks like you.
a Half price here, too | bar 74 | m-8 b+7 | m-12 b+1
+ Hers were watered. People found it out by coming from there to here, in both directions.
- You both had a very full house, and neither of you made a penny. She can stand it for longer.
b Double yours | nerve 56 | m+8 n+5 g+5 | c-14 n-2
+ Nobody had thought of there being a reason. They came to find out what it was.
- Nobody came to find out what it was.
c Hang the drawing over your bar | charm 72 | b+7 n+2 | b-2
+ It is a good likeness. They lifted a glass to it. She has taken the board in.
- It is a good likeness. People kept looking from the one to the other.
z | 40 | b+0 | c-12 b-4
+ It rained on her board. The sleeper has run into the gutter, and nobody could read the price.
- You could hear her place from your step. That is partly because yours was so quiet.
@ rumour | plot | w=2
They are saying in the barber's that somebody died here. It was an oyster, or a draught, or the bill. The Second Wife sent flowers.
a Put the flowers in the window | charm 68 | b+8 n+3 | n-3
+ With a card: to the only customer who ever asked for his money back. There was a queue to read it.
- It looks like a window with funeral flowers in it.
b Produce the dead man | host 66 $3 | n+4 b+3 | b-4 n-1
+ He came on at eleven, in his shroud, and had two suppers. He is available for weddings.
- He was the same dead man that you had for the other thing. He was recognised.
z | 40 | n+0 | n-6 c-8
+ By Thursday it was somebody else's oyster.
- It has a name now, the dead man, and a widow. She was seen looking in through the glass.
@ forger | plot | w=1
There is a great deal of paper about with {club} on it, saying free drinks until midnight. You did not have it printed.
a Honour it | bar 70 $9 | c+18 b+8 n+4 | m-9 b-2
+ They came for nothing and stayed for something. She paid for the printing. You have written to thank her.
- They came for nothing. They were very thorough.
b Change the clocks | nerve 60 | b+9 m+5 | b-7 n-2
+ It was already midnight when they got in. It was midnight for most of the evening. They took it rather well.
- They had brought their own clock. It was a church.
z | 35 | c+6 | b-9 m-7
+ They came, they were told, and about half of them stayed anyway. It was wet out.
- There was a scene on the step, and then in the hall, and then in the paper.
@ dinner | plot | w=1 if=star2
There is a card, in violet ink. Cosima Thrale is dining alone at her own place, and has had a chair put opposite.
a Go | charm 62 | n+6 g-25 lead:heist | n-2 g+4
+ She does not mention the business once. Over the cheese she tells you about a safe, and why she cannot be the one to open it. You are still enemies. It is a better class of enemy.
- You were late, she had started, and you had both dressed for a fight. It was a very good soup.
b Send the chair back, broken | nerve 70 | n+4 g+15 | n-1 g+15
+ She has had it mended, with gold, and has it on show. People are asked to guess.
- It was the wrong chair. It belonged to the restaurant next door.
z | 50 | g+3 | g+10 n-1
+ You did not go. She sent round what you would have had, on a covered plate. It was cold, and it was delicious.
- You did not go, and did not say so. She sat there until eleven. She does not mean to do that again.
TXT;
