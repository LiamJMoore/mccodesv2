<?php
// The people on the phone: who they are, what they say and what they want doing. How this is written is explained at the top of engine/mods/Phone.php.
return <<<'TXT'
@ dot | Dot Pellew | Night operator at the exchange | rival=doc lv=1 line=Exchange 0
is: Puts through every call in {city} after ten. Has never listened in, and can tell you what was said.
hello: Number, please. No, do not give me one, I have got yours. Dot Pellew, night exchange. I put you through to people, and now and then I put people through to you. Hold the line.
favour: Cross the wires | For a day, any call about you goes to the fire brigade. No chase can start. | There. For a day, anybody who rings the police about you gets the fire brigade in the next county. They are very nice. They will bring a ladder.
sore: I see you have been talking to Marl. I do not mind. I just thought I would let it ring eleven times before I put you through, that is all.
glad: You told me and not Marl. I shall remember that. I remember everything, dear, it is the job.
day: encounters 5 | I have three callers tonight all saying "something is going on" and not one of them saying what. Go and walk about, would you, and see what is going on. | Nothing, then, but a lot of it. That is what I told them. Here is your fee.
day: crimes 4 | There is a man rings the exchange every hour to say how quiet it is. I should like him to be wrong. Just this once. | He rang to say he had been burgled. He sounded so much better for it.
day: walk_downtown 3 | I have a bell on the Downtown board that will not stop. It is a box somewhere, off its hook. Have a walk round for me and put it back. | It has stopped. You have no idea. I can hear myself knit.
week: encounters 20 | I am doing the new directory, and it only has names in it. Names are no use. Spend the week out there and tell me what they are all like. | Page after page of it, and all in your terrible hand. This is the first one anybody will ever read twice.
# Ten past three | encounters 3
Every night, at ten past three, somebody rings a number that is not there. It was taken off the board nine years ago. They let it ring for one minute, and hang up. It is not a crime. It is just that I am the one who hears it. Be out and about for me. See who is near a telephone at that time of night.
+ A bus driver, a nun, and a man with a tuba. No. But you did look, and I am obliged to you. It rang again last night. One minute exactly.
# Pennies | crimes 4
It is a coin box. I can hear the pennies go in. If a few of the boxes on that side of town were to be found broken open one morning, somebody would have to use a different one. I am not suggesting anything. I am an employee of the exchange.
+ He has moved. It is the box at the corner of Tallow Street now. What a dreadful thing to happen to the others. I have written it all down, very slowly, with the wrong date.
# Tallow Street | walk_back 3
Tallow Street is in the Back Streets, behind the coal yard, and nobody goes there who is not from there. Go for a walk or two round that way. Do not talk to him. Just tell me if he looks like a bad man.
+ An old man in a watchman's coat. He dials without looking, you say, and he does not say one word, and he smiles. That is not a bad man, is it? What is it, then?
# Whose patient | fork
Marl knows him. He goes to Marl for his heart. And Marl has rung me, very polite, after eleven months of not paying for the line, to ask that we leave the old man alone. I want his name. You have got it, I think. Who are you going to tell what?
a Give Dot the name | crimes 5 | Arthur Fenn. Fenn. I had a Mrs Fenn on the board. Eighty-one Tallow Street. We disconnected her nine years ago, because she had died. I did it. I pulled the plug out myself.
b Promise Marl to say nothing | encounters 6 | You will not say. Well. I can hear that you know, dear. I have been listening to people not say things for nineteen years. I shall look it up for myself.
# The old switchboard | shop_buy 2
It is his wife's number. He rings it so that he can hear it ring in the house. Only it does not ring in the house. It does not ring anywhere, it is just a noise that I make. I want to put her line back on the board. I need some bits for it. Buy me anything with a wire in it, and do not tell me what it cost.
+ It is ugly, and it buzzes, and there is half a wireless in it, but it lights up. I have put a card under it. FENN. I have not decided what I shall do with it at ten past three.
# Ten past three, again | walk_back 4
Tonight, then. Be about on Tallow Street, will you? In case I have done something unkind. I do not think that I have. But one cannot tell, down a wire.
+a It rang, and I picked it up. I said, "Number, please." There was such a silence. Then he said, "Good evening. No number. I only wanted to hear if there was anybody there." I said that there was. He rings every night now. We do the crossword.
+b It rang, and I picked it up. I said, "Number, please." And he said, "You found me out, then. Marl said that you would, and not to mind." He rings every night now. We do the crossword. I have let Marl off the eleven months.

@ quill | Amos Quill | Desk sergeant, precinct nine | rival=nib lv=2 line=Precinct 9
is: Has not solved a crime in eleven years, but he has lost several very neatly.
hello: Sergeant Quill, precinct nine. This is not an official call. If it was an official call there would be a form, and I would have lost it. You seem a sensible sort. I have a few things here that want doing by somebody who was never asked.
favour: Lose the file | Everything they have on you, gone. If you are in a cell, that goes too. | Well, now. I had it here a minute ago. I put my tea down on it, and then I put it down somewhere else. If you happen to be in one of our cells, the door sticks. Push it.
sore: I read the paper this morning. I read it in the lavatory, and that is where I left it. You might tell your friend Osgood that. No, I am not angry. I am filling in a form.
glad: Osgood came by, with a face like a wet Sunday. I gather that she has you to thank. Good. So do I.
day: crimes 5 | Quiet on the desk. Too quiet, the inspector says, and starts looking at the cupboards. Give him something to look at instead. | Lovely. He has been out all day with a magnifying glass. He is so happy.
day: gym 10 | We have a wrestling match against the fire brigade, and I am a constable short. You need not be a constable. You need only be wide. | We lost. But they were not expecting you, and there is a fireman who will not be up a ladder for a while.
day: walk_yard 3 | There is somebody signalling to the prison with a mirror. Have a walk round the Yard and see who it is. If it is a relative of mine, it is nobody. | A woman shaving her husband at a window? Well, I shall be a while thinking of a word for that.
week: crimes 25 | They set us a figure for the week. So many crimes to be looked into. We are well short, and it is making us look honest. Do what you can. | You have done us proud. The commissioner has written to say how worried he is. I may get another sergeant.
# A cupboard with nothing in it | shop_buy 2
They are going to count the evidence room. First time in eleven years. I have a list here of four hundred and six items, and a room with a chair in it. I may have been a little free with things. Buy me a few items. Nothing special. Things that look as if somebody did something with them.
+ Very suspicious, all of them. I have tied labels on. Exhibit A, for "a start". Four hundred and four to go.
# Eleven bicycles | crimes 6
Item thirty-one to forty-one: bicycles, stolen. Now, I could buy bicycles. But then they would not be stolen, would they? They would just be bicycles. I do have some standards. See to it.
+ Three of them have still got people's shopping on. Perfect. I had a man in here this morning to report one, and I was able to tell him that it was already in evidence. He called it a miracle.
# Exhibit F | fights_won 1
Exhibit F is a tooth. Upper left. I will not tell you what became of the first one. I only need a tooth, and I need it to have come out in the ordinary way. You will know what the ordinary way is.
+ I did not ask you to bring the whole row. No, no, it is fine, I shall write "teeth". It looks more thorough.
# The lady with two notebooks | fork
Osgood, from the paper. She has got hold of the list. If she prints it on Friday I am directing traffic on Saturday. She trusts you, I have heard. That is a nice thing to have, that is. You could use it for me, or you could go and use it on me.
a Lead her the wrong way | encounters 7 | She spent two days watching a laundry. You told her that it was a front. It has now BECOME a front, some people saw her outside and got ideas. I may have to arrest them. It is all very irregular.
b Sell her the list | crimes 6 | So it is in the paper. All four hundred and six. The inspector has come down with it in his hand. Do you know what he said? "Good Lord, Quill, is it as MUCH as that?" He thinks we have still got it all.
# Something in a box | travel 1
There is one thing I cannot get here. Item two hundred: one box, sealed, contents not known. Everybody remembers the box. There is a sergeant in another city who has a box like it. We were cadets together. Go anywhere. Say "Quill" to a desk. They all have a box.
+ You did not open it? Good. Neither did I, with the last one. I sold it to a man who did not open it either. I have often wondered.
# The count | crimes 8
It is tonight. I have got four hundred and six items in a van in the yard, and the evidence room is locked, with the inspector's own key. So. I need a police station broken into. By somebody who will put things in it. And I would like a bit of noise on the far side of town, while it is done.
+a Four hundred and nine! He counted it twice. He says that in thirty years he has never known an evidence room to have MORE in it. They are giving me a medal. I shall put it in the cupboard. Osgood came to take the picture. She did not say one word.
+b Four hundred and nine! He held the newspaper in one hand and counted with the other. It is the first time, he says, that a paper has ever got it too low. They are giving me a medal, and Osgood is printing an apology. You did that. I am still not sure how.

@ hob | Hob Tarrant | Mechanic, under the arches | rival=kestrel lv=3 line=Arches 12
is: Mends cars and does not discuss it.
hello: Hob. Got a telephone now. Do not like it. Might ring.
favour: Borrow a car | Fresh plates on whatever you drive, and one of Hob's cars for a day: it counts wherever you need wheels. | Blue one. Key is in the shoe. New plates on it. Do not adjust the seat.
sore: Heard. Kestrel. Right.
glad: Heard what you did. Kestrel is a menace. Kettle is on.
day: crimes 4 | Need tyres. Four. Do not say where from. | Five. Good. Always wanted a spare.
day: walk_docks 3 | Smell of petrol by the docks. Somebody is wasting it. Go and look. | Leaky drum. You stopped it. That is a kindness, that is.
day: gym 12 | Engine block to shift Thursday. Get stronger. | You will do. Mind your fingers. Too late. Never mind.
week: walk_docks 12 | Lost a spanner in the docks. Nine-sixteenths. It was my dad's. Take the week. | That is it. That is the one. Sit down. I will make you a sandwich.
# Arms | gym 12
Building something. Heavy. Need another pair of arms, and they need to be better than those ones.
+ Better. Hold this. No. This. Good. That is the front half of it.
# Things that turn | crimes 6
Need a gearbox. And a shaft. And a diff. There is a man who has all three, and a dog. He will say that they are his. They are not his. They were ours.
+ All there. He had painted them green. Eleven years. I am going to go out the back for a minute.
# Where it went in | walk_docks 4
There was a car before this one. My brother Wilf drew it. We built it here, the two of us. Wilf is dead. The car is in the harbour. I do not know quite where. Walk about. Ask the old ones.
+ Off the coal steps. I had always thought that it was further along. Eleven years I have been going to the wrong bit of the wall.
# Who was driving | fork
You will have worked it out. Kestrel was driving. Borrowed it, one night, to impress a crowd. Went off the coal steps. Swam out. Never came round and said. Now somebody tells me Kestrel has been putting money through my letter box every month. Did not know who that was. What are you going to do?
a Make Kestrel pay for the rest of it | crimes 7 | That is a lot of money. That is every farthing. Did you have to be hard about it? You look as if you had to be hard about it. All right. It is paid, then. Funny. Does not weigh any less.
b Bring Kestrel round to say it | encounters 7 | Stood there in the door. Took the hat off. Said it. Took about a minute. Eleven years, and it took about a minute. We had some soup.
# The part nobody makes | travel 1
There is a carburettor. Wilf had it made. Only two in the world. One is in the harbour. The other one is not in this city. Go and see if it is in another one. You will know it. It is the only beautiful thing you will see all day.
+ Look at that. Look at it. He drew that on the back of a hymn sheet. I am all right. It is the dust.
# See if it goes | chases 1
It is finished. It wants trying out. I could take it round the block, but that will not tell me anything. I want to know what it does with somebody behind it. You know the sort of somebody. Get some heat on you, and go and lose them.
+a It went. I could hear it from here. I could hear it the whole way round, and I could hear that there was nobody with it. That was Wilf's car, that was. That is the most I have ever said on the telephone.
+b It went. We stood on the roof, me and Kestrel, and you could hear it right across the town, and nobody anywhere near it. Kestrel shouted. I may have shouted. That was Wilf's car. That is the most I have ever said on the telephone.

@ nib | Nell "Nib" Osgood | Night desk, the evening paper | rival=quill lv=6 line=News desk
is: Writes everything down twice: once for the paper, and once in case.
hello: Osgood, night desk. You picked up on the second ring, I have made a note of that. Here is how it works. I cannot pay for stories. I can pay for lunch. Some lunches are very expensive.
favour: Front page | A good word in every edition for a day: you earn 10% more EXP. | Page one, below the fold. "Who IS the figure in the long coat?" Everybody will want to have seen you. You will learn a lot about yourself today, and quite a bit of it will be true.
sore: Quill sent me flowers. FLOWERS. So I know whose side you came down on. I am not hurt. I have a column to fill, and I am looking at you.
glad: Quill has not looked up when I walk past in a week. That was you. I have put you down under expenses, as "miracles".
day: encounters 5 | I have eleven inches to fill by midnight, and the only thing I have got is a cat show. Go out there. Come back with something that has not got a ribbon on it. | I have cut the cat show down to four lines. The cats have written in.
day: walk_strip 3 | Someone has been seen on the Strip with somebody. That is all I have got. I need one of the two somebodies. | Both! At the same table! With a THIRD! Oh, I could kiss you, and in this job you never know who would see it.
day: fights_won 1 | The boxing correspondent has gone to be a monk. I need two hundred words on a fight, and I would like it to have actually happened. | "The other party declined to comment and was carried." I have not changed a word.
week: encounters 24 | The Sunday long read. "A Week On Foot." Nobody in this building has been on foot since the lift went in. | They are quoting it in the barber's. I have put your name on it. Not your REAL name. But I have put it on it.
# Dead on Friday | encounters 4
This came with the evening post. It is an obituary, typed, very well done. Cornelius Vail, the hat man. Loved by all, sadly missed, dead on Friday. Today is Monday. I rang him up, and he is having soup. Go out and see who does not like him.
+ Nobody. Nobody dislikes him. They all like the hats. Do you know how rare that is? I have got three pages on this man, and he is the nicest person I have ever heard of. He is hiding something.
# One letter out of line | walk_market 4
The E sits high. It was all typed on the same machine, and the E jumps like a frog. There is a man in the Market who mends typewriters. Have a wander round there until you find him, and take the page.
+ He says that he mended that E himself, twice. It belongs to Vail. To VAIL. So either somebody has borrowed his typewriter, or this is the best-informed murderer that I have ever had.
# The two men outside the factory | fights_won 1
There are two men in a parked car outside Vail's, day and night. They are not hat men. I asked them what they wanted, and they told me, and I cannot print it. You ask them. You have a way of asking.
+ Creditors. So that is it. He owes half a million, to people who do not send reminders. It is not that they want him dead. It is that they want him, and he would so much rather be dead. Wait. Wait a minute.
# The file | fork
Vail went to the police, a year ago. There is a file. It is in Quill's cupboard, and Quill, bless him, wants it burned before anyone asks why he never opened it. I want it on my desk. You are the only person alive who can walk up to that cupboard with either of us.
a Bring Nib the file | crimes 8 | He BEGGED them. There are eleven letters. The last one has a ring on it, from a cup of tea. Well, I am going to print that ring on page one, actual size. No. Not yet. After Friday.
b Help Quill burn it | encounters 7 | There is ash on your cuff. No, it is all right. I knew the man at the desk would get to you first, he has better biscuits. I shall just have to do it the old way, and ask Vail.
# A very quiet hatter | crimes 8
I went and had soup with him. He wrote it. Of course he did. He wants to be dead on Friday, very politely, with no body, and start again somewhere with a small shop and no telephone. All he needs is for the paper to say so. And he needs those two men to be busy elsewhere on Thursday night. Can you be elsewhere, loudly?
+ They were still chasing you when the milk train left. There was a gentleman on it, with no hat. He looked cold, they say, and about nineteen years old.
# Late edition | encounters 6
I have never printed a thing I knew to be untrue. I have it here, set up, on the stone. One word from me. Go for a walk while I think, will you? A long one. Tell me what the hats look like tonight.
+a I ran it. "Loved by all, sadly missed." And beside it I ran the letters, with the tea ring, actual size, and Quill has had to buy a new cupboard, with a lock on it. A parcel has come. No name. It is the best hat that I have ever owned, and the E on the label jumps.
+b I ran it. "Loved by all, sadly missed." I got just one thing wrong, on purpose: I said that the police had done everything they could. Quill rang up. He could not speak. A parcel has come. No name. It is the best hat that I have ever owned, and the E on the label jumps.

@ vesper | Auntie Vesper | Rooms to let, long and short | rival=pym lv=2 line=Lavender House
is: Has had ninety-four lodgers and has never been sent a forwarding address.
hello: Is that you, dear? It is your Auntie Vesper. Are you eating? You sound as though you are standing up. I have a houseful, and there is always some little thing. You will not mind if I ring. The nice ones never mind.
favour: Something in the box room | A useful thing that a lodger left behind. | I had a rummage for you, dear. The gentleman in room six will not be needing it. I have given it a wipe.
sore: Mr Pym sat in my parlour today, dear, and he knew just which chair. I wonder who could have told him that. No, no. I have put you down for the cold side of the house, that is all.
glad: Mr Pym went away with nothing but a scone. You are a good child. I have aired the good room, in case.
day: shop_buy 1 | Pop to the shops for me, dear. Anything. The butcher has been asking why I never buy any meat. | Oh, how thoughtful, I shall leave the bag where he can see it.
day: walk_market 3 | Take the pram round the Market for me. If anyone asks what is in it, it is teething. | Not a peep out of him? He is a good boy. He is forty.
day: crimes 4 | We are out of silver, dear. I do not mean that we have run out. I mean that the ones we have got have all got somebody's name on. | Fish knives! And there we were eating it with our fingers, like the gentry.
week: gym 40 | There is a wardrobe to go up, and a wardrobe to come down, and I do not like to say which is the heavier. Build yourself up for me, dear, take the whole week. | Up it went! You did not even ask me why it was knocking.
# A hat, size seven | shop_buy 2
I have a new gentleman, in room four. He came without any luggage, poor lamb, and only the one name. Would you get him a few things? Nothing that anyone would look at. He does so hate to be looked at.
+ They fit him beautifully. He looked in the glass and said, "Who is that?" "That is just it, dear," I said, "nobody." And he cheered up at once.
# What they say in the Market | walk_market 4
People are talking about me again. It comes round every spring, like the lambs. Ninety-four lodgers and not a postcard. Go and have a listen for me, dear. I should like to know how they think that I do it.
+ Gas! And the one with the pie stall says buttons. BUTTONS? How would one even... No, no. Let them. People do not come looking for somebody that they think is under a patio.
# A letter to nobody | travel 1
There is a letter, dear, that must not be posted from here. Take the train to anywhere you like, and drop it in a box, and come home. You will see that there is nothing on the envelope but a flower. It will get there.
+ And it has. I had a telephone call with nobody on it, just somebody breathing, and a little dog, and the sea. That was room two. She had always wanted a dog.
# Room four | fork
Mr Pym has rung the bell. He is collecting, dear, and it is room four that he wants to collect. He is in my parlour with his gloves on, eating a scone very slowly. He will ask you, on the way out. He asks everybody. He is so polite that they tell him.
a Send him to the wrong house | encounters 6 | Forty miles, you sent him! To a lighthouse! He wrote me a little note to say how much he had enjoyed the stairs. Room four has slept right through the night for the first time.
b Tell him which room | crimes 6 | It was only a scrap of paper that he was owed, it seems. He raised his hat, took it, and left. Room four cried, and then he ate a whole ham. I dare say you knew that. I dare say you did not, dear, and you told him anyway.
# The wardrobe | gym 18
Now, there is something heavy in room four, and it stands against the wall, and tonight I want it to stand six feet to the left. You will need your back. You will not need to say anything, dear, when you see what is behind it.
+ There. A door. Thirty years it has been there, and the passage behind that, and the boat at the end of it. Ninety-four, dear. Every one of them with a hat, and a new name, and a sandwich. I do not do them in. I do them OUT.
# Ninety-five | crimes 8
He goes tonight. The people who are after him are not like Mr Pym, they do not sit down first. They will be watching the house. What I should like is for them to have something a great deal more interesting to watch, on the other side of town. You are so good at being interesting, dear.
+a He has gone. He left me his old name on the pillow, to put with the rest. And, dear, there is a room here with nothing in it but a bed, a hat and a window on the river. I have never let it. It is yours. I do hope that you never want it.
+b He has gone. He asked after you, at the end. He said that he quite understood, and that is more than most would. There is a room here, dear, that I have never let. It has a hat in it. It is yours, and I have forgiven you, but I have counted the spoons.

@ pym | Mr Pym | Collector | rival=vesper lv=8 line=Unlisted
is: Has never raised his voice, his hand, or the question of who he works for.
hello: Good evening. It is Pym. I do hope that this is not a bad moment. I collect things that are owed, and it is remarkable how much of that is not money. I should be grateful for some help. I should be very grateful, and I am always exact.
favour: A word with a few doors | People are careful to be out for a day: +4 points on the chance of every crime. | I have had a word. Quite a short one. You will find that for a day or so people have left things on the latch, and have gone to stay with their sisters.
sore: Miss Vesper gave me tea today, and told me all that you had done for her. I was so glad to hear it. I have written it down.
glad: I am obliged to you in the matter of Miss Vesper. I do not say so very often. I find it rather agreeable.
day: crimes 6 | There is a small matter of interest owing. Not from you. From the city in general. Would you be so good as to collect it, in the usual coin? | Exact to the penny. You have no notion how restful I find that.
day: walk_back 3 | I am expected tonight in the Back Streets, by several people, and I would so much rather they went on expecting me. If you were to be seen there? | They have all left town. One of them has left his dinner. I turned off the gas.
day: fights_won 1 | There is a gentleman who has told everybody that he does not owe me anything. He has told them loudly. I wonder if you would help him to say it more quietly. | He whispers beautifully. He has asked to be remembered to you.
week: fights_won 4 | I have a short list, and a bad knee. They are not pleasant men. I should not send you to a pleasant man. Would you take the week over it? | Four ticks. I have used the good ink. Do let me see to that eye.
# An umbrella | encounters 4
In the spring of a wet year, a man in this city lent another man an umbrella. It has not been returned. The lender is now ninety. He does not mind about the umbrella. He minds that he was thought a fool for lending it. Find it, please. It will have passed through a good many hands.
+ Eleven owners! And the last had no idea that it was not his. The old gentleman opened it indoors, he laughed so much. I have marked it as paid.
# Thirty-one years overdue | crimes 8
A library book. "The Care of Bees". The borrower has it still, and he keeps it in a bank, behind a door, for reasons that do him no credit. There will be some unpleasantness with locks. The librarian never married, you see. He said that he would bring it back on the Saturday.
+ She has it on the desk in front of her. She has worked out the fine. It comes to a little under nine dollars. She says that she would have let him off it on the Sunday.
# A promise | fights_won 2
Two brothers gave their word to their mother, about a third. They have not kept it. He sleeps under the viaduct. One does not like to be physical, but I have asked them nicely, and I have asked them in writing, and I find that they do not read.
+ They came for him in a car, with a blanket. One of them had a very swollen ear, and was being extremely gentle. Thank you. That has been on my list for some time.
# A scrap of paper | fork
Miss Vesper has a gentleman in one of her rooms, who is carrying something that belongs to a client of mine. It is only a piece of paper. She will not discuss it, she gave me a scone. She has told you which room, I think. I shall not press you. I never press.
a Tell him the room | encounters 7 | Thank you. It was a letter, to a daughter, that he was asked to deliver during the war. He had not been able to face it. I have delivered it now. She had been waiting for nineteen years. One is so often misunderstood.
b Send him to the coast | travel 1 | It was a most interesting lighthouse. The keeper has not had a visitor since the relief boat, and he does owe a man in Tallow Street a bicycle, so it was not a wasted journey. I do see that you meant it kindly. To somebody.
# What a bank owes | heists 1
This one is a sum of money, I am afraid. One cannot always avoid it. A bank kept a widow's house, over a mistake in its own arithmetic. I have shown them the sum. They agree with it, and they regret it. They have it in a vault. I believe you know some people.
+ To the penny. I took what she was owed, and you will of course have seen to the rest. She has her front door back, and she has painted it a most alarming yellow.
# The last on the list | walk_yard 4
There is one more, and it is mine. When I was young, I let a man go to prison for a thing that I had done. He never said. He has a room now, by the Yard, with a view of the wall, since he finds he cannot sleep without it. I have passed his door for thirty years. I wonder if you would walk round there with me, a few times. Until I am able to knock.
+a I knocked. He looked at me for quite a while. "Pym," he said, "you owe me a drink." Only that! We have had it. We are having another on Thursday. My list is empty. I hardly know what to do with my hands. I have taken off the gloves.
+b I knocked. He looked at me for quite a while, and he said, "You took your time. Did you come by way of the coast?" We have had a drink. We are having another on Thursday. My list is empty. I hardly know what to do with my hands. I have taken off the gloves.

@ kestrel | Kestrel | Works at a height | rival=hob lv=5 line=No fixed address
is: Once the Amazing Kestrel. Still quite good.
hello: It is me! I am up a pole. You can clip on to the line, up here, did you know? You can see your window. You should draw that curtain. I have got some things to steal back, and I want somebody who does not mind getting their knees dirty.
favour: The high road | For a day, better odds when you run: +12 points in every chase, and +6 on any street choice that needs agility. | Right, listen. Every roof in the city, and which gutters will hold. I have chalked an arrow by the good ones. It will rain tomorrow, so you have got a day.
sore: So you went and told Hob! I suppose you had to tell somebody. I am not cross. I am only going to be a bit further up than usual for a while.
glad: You did NOT tell Hob? You are an absolute brick. I have left an orange on your sill. It is four floors up, do not worry about how.
day: gym 12 | You run like a wardrobe! No, I have watched. Go and train, and then do it again, and I will watch again. | A smaller wardrobe! With legs! We are getting somewhere.
day: walk_strip 3 | They have put up a new sign on the Strip and I want to know if it will take my weight. Have a walk round there and give it a look. | Bolted at BOTH ends? Oh, it is going to be a lovely evening.
day: crimes 5 | It is too light to work up here, so you will have to be crooked for both of us today. Go on. I will keep a lookout, and throw something. | I threw an apple. Did you get the apple? I am a terrible lookout, I was watching YOU.
week: crimes 28 | I have bet a steeplejack that you can keep it up for the whole week. He says that nobody from the ground has any stamina. | He has paid up! He paid in pigeons, but he paid. Half of them are yours. I will send them. They will come by themselves.
# Knees | gym 15
There was a circus, once. Mine. Well, I was in it. It went bust, and the bailiffs sold it, a bit at a time, to people who put it on their mantelpieces. I am going to have it all back. But you will have to get up a drainpipe first, and at the moment, darling, I do not think that you would get up a kerb.
+ You got up it! Your face! All right, you are in the circus. You are the bottom half of the horse. Everyone has to start somewhere.
# The bell | crimes 7
Item one: the ringmaster's bell. There is an alderman who calls his butler with it. Item two: the lion's collar. His wife's DOG wears it. Item three: I will not say what they use the trapeze for, but there are towels on it. Go on. I shall do the high ones, and you do the ones with doors.
+ Did you hear that? That is the bell. That is what half past seven used to sound like. I have been up here ringing it, very quietly, under my coat.
# Sawdust | walk_strip 4
The people have all gone, too. The strong man is a doorman, somewhere on the Strip. Madame Olga does hats. The clowns, nobody knows, and to be honest nobody has asked. Go and wander about there. Do not say anything. Just whistle the parade, and see who turns round.
+ SEVEN of them! And the doorman cried? He always cried. He once cried because of an elephant's birthday. We are going to need a bigger roof.
# The steam organ | fork
Now it gets sticky. The organ needs an engine. The only one that ever fitted is under Hob Tarrant's arch, being a car. And Hob and I do not speak, because of something that I once drove into the harbour. You could just take it, there is a skylight. Or you could go in and ask, and take what comes.
a Take it out through the skylight | crimes 7 | We have GOT it! You did not even wake the dog! It is just that there was a photograph tucked in beside it, of Hob and Wilf, and I have been looking at that all morning. I will put it back. The photograph. And some money. Oh, blast.
b Go in and ask Hob | encounters 7 | You ASKED? And Hob said, "Borrow it"? Just like that? "Borrow it, and bring it back dry." I laughed so hard that I nearly came off the town hall. Then I was not laughing. You know how it goes.
# The big top | heists 1
The tent. Two hundred feet of it, red and gold. A shipping firm has got it over a warehouse, to keep the rain off some cash. They think that the cash is what is worth having! Get some people together and have the cash away, and I will have the tent, and by the time anybody looks up they will be able to see stars.
+ They never even reported the tent. There is a man at that firm who has got to stand up in front of a board, and say that somebody has stolen the ceiling.
# One night only | chases 1
Saturday. The roof of the exchange. Everybody is coming, and they have all still got the costumes, and hardly anybody's fits. There is only one trouble. It is quite a noisy thing, a circus. So I will need every policeman in {city} to be chasing somebody else. Get yourself good and hot, and then go and be chased. And WIN, darling.
+a There were nine hundred people on a roof! And not one helmet! Olga went through the hoop. The strong man dropped the horse, and it was the bottom half, so I thought of you. The organ was sweet as a nut, too. I took it back on the Sunday. I knocked. Hob said, "It is dry," and that was all, and I think that it was quite a lot.
+b There were nine hundred people on a roof! And not one helmet! Olga went through the hoop. Hob was in the second row, in a TIE, not smiling, with a face like a lighthouse. After the end, everyone had gone, and Hob was still there, looking at the organ. "Goes well," said Hob. I have had worse reviews.

@ doc | Doc Marl | Veterinary surgeon, more or less | rival=dot lv=1 line=Surgery
is: Struck off for being right about something, at the wrong dinner.
hello: Marl. I have got your number from the inside of your jacket. How is it healing? Do not tell me, I shall only worry. I do people, dogs, and one police horse. I am always short of something. Mostly of sleep.
favour: Patch you up | Full health, and out of hospital if you are in it. | Hold still. I said still. There! It will be stiff when it rains, and it will be a bit proud of itself. Now get up off my table, there is a whippet waiting.
sore: Somebody has told the exchange about my little arrangement with the wires. I am ringing you from a call box. In the rain. I only mention it.
glad: The line is still on, so I conclude that you kept your mouth shut. It is a rare thing in a patient.
day: shop_buy 1 | I am out of nearly everything. Buy me something, would you? I have found that there are very few things you cannot use as a splint. | Ah. Well, it is not what I would have chosen, but he can walk on it.
day: walk_yard 3 | There is a boxer round the Yard who should not be boxing. He knows that. Have a look at how he is standing and come and tell me. | On the left foot? Good. Then it has held. I shall send him a bill, and he will send me a rabbit.
day: gym 10 | You are my only patient who has got better. I would like to know how far it goes. Lift some things. | Remarkable. I have written you up. I have nowhere to send it, but I have written you up.
week: gym 45 | I am going to do this properly. A trial. One week, one subject, one very bad pair of scales. You are the subject. | I have made a graph. It goes up. Do you know how long it is since I have had a graph go up?
# House calls | walk_yard 3
I have three patients by the Yard who will not come here, because it says VETERINARY. I tell them that I am quite safe with anything under forty stone. Go round for me. See if they are breathing, and if they have anything they would like to pay me in.
+ Two breathing and one snoring, and a duck. It is a good duck. I had been hoping for cash, but I expect that the duck had been hoping for something, too.
# Catgut | shop_buy 2
I sewed up a man last night with a banjo string. He says that he is in G. I really must have some supplies. Anything. Cloth, spirit, a needle, a hat. You would be astonished at what I have done with a hat.
+ Oh, this is luxury. I have not had two of anything since the hospital. You asked me why they threw me out, or you were about to. Not tonight.
# How it was | gym 14
I need you to be able to carry a big man down two flights. I do not have one yet, but I can feel one coming. While you are at it, I will tell you. There was a surgeon. Sir Hugo Blaine. He had taken out the wrong kidney, and I said so. I said so at his birthday dinner. I dare say it was the cake.
+ You could carry two of him. Sir Hugo sat on the board that struck me off. He was very fair about it. He said that anybody can make a mistake, and he looked at me while he said it.
# Eleven months | fork
Ah. The telephone. I may have run a small wire from the church. Dot Pellew has noticed that the vicar makes a great many calls about ringworm. She would like to know who it is. If I lose this line, then I lose the people who can only ring at four in the morning. But you know Dot. She will ask you straight out.
a Say nothing, and move the wire | encounters 6 | It comes from the police station now. That was you? I said "move it", I did not say "improve it". There was a constable on the line last night, and I talked him through a nosebleed.
b Tell Dot, and ask her nicely | crimes 5 | She came round here. In a hat! She looked at the queue, and she looked at the wire, and she said that she could not possibly have seen it from there. Then she held a basin for two hours. I may have been wrong about Dot.
# The good knives | crimes 7
My instruments are in a glass case, in the front hall of the hospital, with a card that says "The Blaine Collection". They are not a collection. They are mine. They have my initials on them, under the velvet. I would like them back. I have a feeling about this week.
+ Oh, look at you all. Look at you. Somebody has had them polished. They have no idea what they are, do they? They are not for looking at. Right. Boil some water.
# Four in the morning | fights_won 1
I have got a man coming in tonight. Shot. His people are bringing him, and the people who shot him will be along after. I will need twenty minutes with nobody coming through that door. I do not care who he is. I never ask who they are. Be on that door for me. Or be out finding whoever is on their way to it.
+a It was Hugo. SIR Hugo. Over cards, if you please. I had him open on a table meant for greyhounds, and he looked up at me and knew me. "Is it the left one?" he said. I said, "It is this time." He will live. The board has written. I may put "Doctor" on the plate again. I am going to leave the other word, underneath. I have regulars.
+b It was Hugo. SIR Hugo. Dot had rung ahead, so I was scrubbed before he got to the door, and she held the lamp. He looked up and knew me. "Is it the left one?" he said. I said, "It is this time." He will live. The board has written. I may put "Doctor" on the plate again. I am going to leave the other word, underneath. I have regulars.
TXT;
