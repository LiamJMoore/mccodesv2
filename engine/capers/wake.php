<?php
// What a job leaves behind it (engine/mods/Wake.php). Words, not code:
//   # name | title | what kind of job it follows: seen drop hurt leave win, or nothing for one that only comes after another | which trades, or any | what stands in the road (street_figure())
//   its words, one line or more. {name} is a surname, {power} one of the powers of the city ("the Hill", "the Long Table")
//   > what you do | roll | what it does | words | what it does when it goes wrong | words      (rolls and what they do: wake_way(), wake_apply())
// The last way is a sure one: it is what happens when nobody answers.
return <<<'BOOK'
# coat | They saw the coat | seen | any | woman
A woman called {name} has told three shops and a constable about your coat. Not your face. The coat. She has the buttons right.
> Give the coat away tonight, to somebody it fits | agility 5 quiet | heat:-6 name:quiet mark:3/4/they_are_looking_for_a_coat | By morning there is a tall man in it, two streets off, with a very good alibi and a warm back. | heat:4 | He is so pleased that he goes round telling everybody who gave it to him.
> Buy her a better one, and talk about the weather | sure | pay:3 heat:-8 name:purse deed:hushed | She tries it on in the window. "Now you mention it," she says, "it may have been a cape."
> Stand in her shop until she stops | guard 4 hard | heat:-5 name:hard deed:leaned | You do not say a word. You look at the buttons on hers. | heat:9 deed:leaned | She sells you a reel of thread, takes a good long look, and corrects the height.
> Keep the coat. It is a good coat | sure | heat:6 | It is a very good coat. Everybody says so, in detail.

# sketch | A fair likeness | seen | any | man
There is a drawing of you in a barber's window. It is by {name}, who does portraits on the pier, and it is better than you would like.
> Sit for him properly, and swap the two | IQ 5 | heat:-7 name:quiet | He is flattered. The new one goes in the window. It has a squint, and somebody else's chin. | heat:5 | He is an honest man. He does another one, with more shading.
> Buy the drawing | sure | pay:4 heat:-8 name:purse | He asks if you would like it signed.
> Add a moustache after dark | agility 8 bold | heat:-4 name:bold | It suits you. By Friday two men with moustaches have been asked to turn out their pockets. | heat:7 | It is wet paint, and it is on your thumb, and the barber gets up early.
> Leave it there | sure | heat:7 name:seen | People begin to nod to you in the street. They cannot think from where.

# boy | The boy on the wall | seen | any | kid
A boy was sitting on a wall the whole time. He has not told anybody. He is waiting outside your door to talk about why.
> Give him a job. Look-outs sit on walls | sure | pay:2 name:kind mark:4/6/a_boy_on_the_wall | He takes it very seriously. He has a whistle. You did not give him a whistle.
> Tell him what happens to people who do this | IQ 4 kind | name:kind heat:-3 | You tell him about the cell, the smell and the soup. He thinks it over. "I was going to be a pilot anyway," he says. | heat:4 | He writes it all down.
> Frighten him | guard 10 hard | name:hard heat:-3 deed:leaned | He goes. He does not look back. You find that you are still standing there some time later. | name:hard heat:6 | He has four sisters, and they are all bigger than he is.
> Say that you have no idea what he means | sure | heat:5 | "All right," he says, and hops down, and goes to find somebody who has.

# cousin | Somebody's cousin | win seen | touch talk muscle odd | man
The purse belonged to somebody's cousin. The somebody is called {name}, and stands very close, and says that nobody need be unreasonable.
> Give it back, all of it, with an apology | sure | pay:4 name:kind deed:gave_back next:cousin_back/40 | {name} counts it, and is more surprised than you are. "I will remember that," is the last thing you hear. It is hard to tell how it was meant.
> Offer half, and look tired | IQ 5 | pay:2 | Half is less trouble than a fight. You part with less than you had put aside for it. | hp:8 | It turns out that half is an insult where they come from.
> Say that you have cousins too | guard 0 hard | cash:2 name:hard deed:leaned | You have not. But you say it like somebody with a great many. | hp:14 | There are more of them. There were always going to be more of them.
> Keep your head down for a week | sure | heat:4 | They ask about you in all the places where you drink. You are asked, by four landlords, not to come in.

# cousin_back | {name} again |  | any | man
It is the cousin's somebody. {name} has an envelope, and is holding it by the corner. "You were decent," comes out, with some effort. "There is a door that is left open on Thursdays. I thought of you."
> Take the address | sure | mark:7/3/a_door_left_open cash:1.5 name:true | It is open. It is Thursday. It is almost no fun at all.
> Ask for a name instead, if you should ever need one | IQ 8 kind | heat:-10 name:kind | There is somebody at the Department who owes somebody. You are let off a little of what you did. | heat:-3 | It is a name. It belongs to somebody who retired in the spring.
> Say that you would do it for anybody | sure | name:kind deed:gave_back | "That's what worries me," says {name}.

# dog | They have a dog now | win hurt | locks odd touch | dog
The shop has got a dog. It is a big one, and it was sold to them as fierce. {name}, who is behind the counter, has written its name over the door.
> Bring it something from the butcher, every day for a week | sure | pay:1.5 name:quiet mark:4/6/the_dog_knows_you | By Wednesday it is sitting at your side of the counter. By Friday it is carrying things.
> Find out who sold them the dog | IQ 5 | cash:2 mark:-2/3/a_dog | It is on its third shop. The dealer goes halves with you, sooner than have it known that it is frightened of hats. | mark:-4/5/a_dog | He sells you one.
> Leave the dog to it | sure | mark:-5/5/a_dog | It learns to bark. It is extremely proud.

# ring | Worth more to one person | win drop | touch locks | woman
There was a ring in with the rest. No jeweller would give you lunch for it. There is a card in every window on the street about it, and the writing gets worse as they go along.
> Take it back to her | sure | name:kind deed:gave_back heat:-3 | {name} is about eighty. She puts it on, and shows it to you, as if you had never seen it before. You say that it is lovely.
> Send it back, and ask for a reward | IQ 6 | cash:2.5 name:hard | It comes at once, in an envelope that has held something else. There is a note in it: 'Thank you for your honesty.' | heat:8 | The reward is brought by two constables.
> Post it through her door, and run | agility 14 quiet | name:kind name:quiet | You are at the corner when you hear her. You go home the long way. | heat:3 name:kind | You are seen by a neighbour, putting something INTO a house. She has no idea whom one tells.
> Keep it | sure | name:hard | You wear it for a day. It is too small, and it is never comfortable.

# letters | Not money | win | touch locks pen | door
It is not money. It is letters, tied with green ribbon, and they are from somebody who is on the board of the Hill to somebody who is not his wife. {name} would like them to be nowhere.
> Sell them back to him | IQ 6 | cash:4 name:hard deed:leaned | He pays, and he asks if you read them. "Only the good ones," you say. | cash:0.5 heat:9 | He has a brother-in-law at the Department. It is the only thing that he likes about his wife.
> Give them to her, the one who wrote back | sure | name:kind name:true deed:gave_back | She burns them one at a time, and reads each one first. She gives you a cup of tea and does not ask your name.
> Sell them to the Courier | IQ 9 bold | cash:3 name:bold name:sold | 'HILL MAN IN RIBBON RIDDLE.' You buy two copies. | heat:4 | They know. They have known for years. They are on the board too.
> Put them back in the drawer | sure |  | You think about the green ribbon for longer than you had expected to.

# key | What is this the key to | win drop | locks touch odd | man
There is a key in the bag that fits nothing in the bag. It has a number on it, and the number has been filed off, by somebody who was not very good at filing.
> Try it on every locker at the station | labour 4 quiet | cash:3.5 name:quiet | Forty-one. In it there is a clean shirt, a train ticket, and why he needed them. | heat:5 | At thirty-six a man in a uniform asks if you have lost something. You have now.
> Leave word that you have it, and see who comes | guard 2 bold | cash:2.5 name:bold next:key_man/30 | {name} comes, and pays, and does not look at the key. It is you that gets looked at. | hp:12 | Three people come. One of them brought a spade.
> Drop it down a drain | sure |  | It rings all the way down. That is how you know that it was a good one.

# key_man | The man about the key |  | any | man
{name} is on the same tram as you. It is the third time this week. "You never asked me what it opened," you hear, over the newspaper. "Nobody never asks."
> Ask | sure | name:bold cash:1 | You wish that you had not. You are given a little money not to have. It is a good deal more than it is worth, and much less than you would have wanted.
> Get off at the next stop | agility 12 quiet | name:quiet heat:-3 | You get off, and back on, and off. It is an old one. The tram goes away with a newspaper looking out of it. | heat:4 | You get off. So does the newspaper.
> Look out of the window until your stop | sure |  | At the end of the line there are only the two of you. "Good night," says {name}. You never see that newspaper again.

# honest | An honest constable | seen | any | cop
Constable {name} is outside. New boots, new notebook. "I know it was you," comes at last. "I haven't told the sergeant. I wanted to give you the chance to come in by yourself."
> Go in, and own to something smaller | IQ 4 | heat:-12 name:left | You own to a bicycle. There is a fuss, a form and a fine, and everybody feels a great deal better. | heat:6 | You own to a bicycle. It is the sergeant's bicycle.
> Offer something for the notebook | IQ -6 purse | pay:3 heat:-10 name:purse deed:hushed | You see it happen. New boots cost money. You are not proud of it, and it does work. | pay:3 heat:14 deed:hushed | It goes down in the notebook, with the time, and the word 'attempted'.
> Say that it was somebody else, and say who | sure | heat:-8 name:sold | You give a name. You had not known that you had one ready.
> Shut the door politely | sure | heat:8 | "I'll be back," says the constable, without any malice, and is.

# price | {name} would like a word | seen | any | man
Somebody saw you, and has worked out what it is worth. There is a note under your door with a sum on it, and '{name}' at the bottom. A real name. Nobody has explained to them how this is done.
> Pay it | sure | pay:4 heat:-6 name:purse next:price_again/50 deed:hushed | You are sent a receipt.
> Go round, and explain blackmail to them | IQ 6 kind | heat:-6 name:kind | You go through it together: the unsigned note, the drop, the second letter. By the end of the evening they are quite shaken, and have decided to go on with the violin. | heat:6 | They take notes. The next one is much better.
> Go round, and stand in the hall | guard 6 hard | heat:-7 name:hard deed:leaned | You admire the pictures. You ask which of the children is which. The sum becomes nothing. | heat:8 hp:6 | It is a large family, and it is Sunday.
> Burn the note | sure | heat:6 | There is another by the evening. It has your description on it, and a copy has gone to {power}.

# price_again | A second instalment |  | any | man
There is another note under the door from {name}. 'Dear friend,' it begins. It is about the roof.
> Pay for the roof | sure | pay:3 name:purse heat:-3 | You are sent a photograph of the roof. It is a good roof. You never hear from them again, but every Christmas there is a card.
> Pay, and mark the notes | IQ 6 | pay:3 heat:-12 name:hard | They are spent in a shop that belongs to a friend. {name} is now the one who gets notes under the door. | pay:3 heat:4 | You mark them so well that it is you who are asked where you got them.
> Move the doormat | sure | heat:4 | It is surprising how well that works, for about a week.

# washing | On the line | seen hurt | locks odd | woman
You went over a wall and through somebody's washing. You have their sheet. They have your hat. {name} has hung it out with the rest, on the front line, with a peg on each side.
> Climb over, and fetch it | agility 6 bold | name:bold | Three gardens, one hen. The peg is left behind, on principle. | hp:6 heat:3 | It has been hung there for exactly that reason. She is a very good shot with a potato.
> Bring back the sheet, washed and ironed | sure | name:kind heat:-5 deed:gave_back | She looks at the corners. "Who taught you to fold?" she says, and gives you the hat, and an apple.
> Buy a new hat | sure | heat:3 | The old one is still there in the autumn. People give it as a direction.

# doctor | The one who sewed you up | hurt | any | man
{name} is not a doctor any more, and did you a tidy job without any questions. Now there is a question. "You wouldn't have a way of getting morphia? It isn't for me. It isn't, this time."
> Get it for him | agility 4 | name:true cash:1 heat:3 | He holds the bottle for some time. There is a girl in the back room, and she sleeps for the first time in a week. | heat:9 name:true | You get it. You also get a chase, a scolding, and a chemist with a whistle.
> Pay for a real doctor for whoever it is for | sure | pay:4 name:kind name:true deed:gave_back | "Third floor," he says. He cannot look at you. A month later there is a girl on the stair who asks if you are the coat.
> Tell him you cannot | sure |  | "No," he says. "Of course." He looks at your stitches, and says that they are healing well.

# blood | On the step | hurt | locks muscle wheels sea | door
You left some blood on somebody's front step. They have not washed it off. They have put a flowerpot on each side of it, and {name} is charging to see it.
> Pay, and have a look | sure | pay:0.2 name:bold | It is bigger than you remember. There is a story that goes with it. You come out of it rather well.
> Come back at night with a bucket | agility 10 quiet | heat:-6 name:quiet | In the morning {name} finds a very clean step and sixpence. Nobody believes in the blood now, and they had all paid. | heat:4 | There is a queue. There is a queue at NIGHT.
> Let them make a living | sure | heat:4 | By the end of the month there are two flowerpots more, and it is getting larger.

# glove | One glove | drop | any | man
You dropped a glove. It has been handed in, and {name} at the lost property office will let you have it back, if you will only say what the other one looks like.
> Put the other one on the counter | agility 6 bold | heat:-3 name:bold | "That's it," says {name}, and makes you sign for the pair. You sign as the mayor. | heat:7 | "That's it," says {name}, and rings a small bell.
> Send somebody else to say that it is theirs | sure | pay:1 heat:-3 name:purse | It takes him eleven minutes, and he comes out with two umbrellas as well.
> Claim every single glove in the place | IQ 5 | heat:-4 name:quiet cash:1 | A hundred and six, all left. You sell them to a man with a plan. | heat:4 | There is a form for each of them.
> Let it go | sure | heat:5 | They send it round the shops, one hand held up, as if it had a question.

# bag | Your bag has been found | drop | any | kid
The bag that you dropped has turned up. A girl called {name} found it in a hedge. She has not opened it, and she tells you so four times.
> Give her something for finding it | sure | cash:1.5 name:kind | It has been opened, counted, and put back in the wrong order. There is not a cent gone. "It's an awful lot," she says.
> Ask her what she thinks is in it | IQ 8 kind | cash:2.5 name:kind | "Washing," she says at once. You will never meet a better liar. You split it. | cash:1 heat:3 | "Money," she says, "and I told my mum, and she told everybody."
> Say that it is not yours | sure | heat:-2 | She looks at it, and then at you. You do sometimes wonder what became of her. She went to a very good school.

# papers | Somebody else's papers | drop win | pen talk | man
In with the papers are some that you were not after. They are to do with who owns a street, and it is not who the street thinks. {name} on the corner has been paying rent to nobody for nine years.
> Tell the street | sure | name:kind deed:gave_back mark:4/6/friends_on_that_street | There is a party. You are not mentioned. Somebody leaves a cake on your step.
> Tell {power}, for a fee | IQ 6 | cash:4 name:sold | They are very grateful. By Monday there is a new name on every door. | heat:6 | They already know. They would now like to know how you do.
> Start collecting the rent yourself | guard -2 hard | cash:4 name:hard deed:leaned | You only do it the once. They pay. They say 'thank you'. | hp:10 heat:5 | They have been waiting for nine years for somebody to turn up.
> Put them on the fire | sure |  | They burn like any other street.

# apprentice | Somebody took notes | win | any | kid
Somebody has been copying you. The same street, the same hour, the same way in. It went badly, and {name}, who is nineteen, is in a cell saying that it was all their own idea.
> Get them out | sure | pay:3 name:true name:kind | "I had the timing right," says {name}. "You did," you say. "You had the wrong street."
> Go and see what they got wrong | IQ 6 | mark:5/5/you_know_the_mistake name:true | You talk through a grating for an hour. It is astonishing what you do without knowing that you do it. | heat:5 | They are so pleased to see you that they use your name.
> Leave them to learn it | sure | name:hard | "Never heard of them," you say. It is what somebody once said about you.

# insurer | {name}, from the insurers | win | locks wheels sea pen | man
The claim is for four times what you took. {name} from the insurers has laid out both lists on your table, side by side, and moved the lamp. "I am not the police," is how it begins. "I dislike them more than you do."
> Sign for what you did take | IQ 4 bold | cash:2.5 name:bold heat:4 | The owner goes to court. You are 'a source'. Your source's fee comes in a plain envelope, less tax. | heat:12 | It turns out to be quite a good way of getting people to sign things.
> Go and see the owner, about the other three quarters | guard 2 hard | cash:4 name:hard deed:leaned | "Three quarters of nothing," he says, and then he says a figure. | heat:8 | He is insured against you too.
> Say that you have never seen either list | sure | heat:2 | "No," says {name}, and folds them up. "It is a nice lamp," you hear, on the way out.

# mourner | The wrong house | win seen | locks | woman
You did a house on Tuesday, and everybody in it was out. They were out at a funeral. {name} has put a notice in the paper. It is not angry. It would only like the photograph.
> Take it back, frame and all | sure | name:kind deed:gave_back heat:-4 | You leave it on the step. When you look back there is nobody there, and the photograph has gone in.
> Take everything back | agility 2 kind | name:kind name:quiet deed:gave_back pay:1 heat:-8 | It takes two trips. You wind the clock. They will talk about it in that family for a hundred years. | name:kind heat:5 | They come home for the second half. You are holding a clock. It takes some explaining, and then they give you ham.
> Turn the page | sure | name:hard | It is in again on Thursday, a little shorter. They charge by the word.

# horn | It keeps doing it | win seen | wheels | car
There is something wrong with the horn. It goes off by itself, at about three in the morning. {name}, whose car it was, has walked the streets for a week in slippers, listening.
> Give it back, and mend the horn | labour 6 kind | name:kind deed:gave_back heat:-6 | He finds it outside in the morning, with a ribbon on the wheel, and quite silent. He says that he cannot sleep now. | name:kind heat:4 | You press the thing that you ought to have cut.
> Sell it tonight, a long way off | IQ 6 | cash:3 name:quiet | "Lovely quiet car," you say. It is two in the afternoon. | cash:0.5 heat:4 | It goes off while he is counting.
> Pull the wires out | sure | mark:-2/4/a_man_in_slippers | It stops. For some reason you still wake up at three.

# lorry | Forty crates of left boots | win drop | wheels sea odd | cart
It is forty crates of boots, and all of them are left. {name} has got the other lorry. Neither of you will say so first.
> Offer to buy the right ones | IQ 4 | cash:4 | You let them name a price, and look at your feet for a while, sadly. | cash:0.5 | They let you name a price, and look at your feet.
> Toss for the lot | IQ -4 bold | cash:5 name:bold | Heads. It is the most beautiful thing that you have ever seen: eleven hundred pairs. | name:bold | Tails. You help them to load.
> Give them to the Long Table | sure | name:kind deed:gave_back | You find out later that there is a street of old soldiers who could use them just as they are. You had not thought of it. They had.
> Dump them | sure | heat:2 | They wash up for a month, one at a time, all along the front.

# witness_tram | The nine tram | seen | touch talk | tram
You were seen by a whole tram. Forty people, and every one of them remembers somebody different. {name}, the conductor, remembers you.
> Ride the nine all week, until you are only a passenger | sure | pay:0.5 heat:-6 name:quiet | By Friday you are 'the one who gets off at the bridge'. By Saturday you could not have done it. You were on the tram.
> Help them all to remember | IQ 6 | heat:-8 name:quiet | You mention a limp to one of them, and a parrot to another. The Department is looking for a very remarkable person. | heat:6 | "No," says {name}. "It was you. You had a transfer."
> Take cabs | sure | heat:5 | You do not see the inside of a tram until spring. Every one of them slows down as it goes past you.

# rival | Your patch | win leave | touch talk muscle | man
Somebody else was working that corner before you were. {name} has been doing it for twenty years, very badly, and has come to say so, in a clean collar.
> Give them their corner back | sure | name:kind name:left mark:-3/4/it_is_their_corner | {name} shakes your hand. They are caught on Monday. They always are. It is what they like about it.
> Work it together | IQ 6 kind | mark:6/5/two_of_you_on_the_corner name:true | They drop things. Everybody looks. You have never known it go so well. | mark:-4/4/two_of_you_on_the_corner heat:3 | They drop things. They drop YOUR things.
> Tell them it is yours now | guard 8 hard | mark:4/5/your_corner name:hard deed:leaned | They take off the clean collar and put it in a pocket. It is a small thing to have done. | hp:9 | They have friends, and twenty years to have made them in.
> Go on as you were | sure |  | You nod to each other. It is quite companionable, in its way.

# leaver | What you left on the table | leave | any | door
You walked out with half of it. {name} went in after you and took the rest, and got eighteen months. There is a letter, with a stamp on it that says it has been read.
> Send something to the family | sure | pay:2.5 name:kind name:true | There is a line on the next letter that has been put in later, very small: 'They said it was from you.'
> Write back, and tell them how you knew | IQ 8 | name:left name:true mark:4/5/you_wrote_it_down | You have to work out how you did. It takes four pages. You keep a copy. | name:left | You cannot say. You only felt a draught. It is not much to send to somebody with eighteen months.
> Put it in a drawer | sure | name:left | You take it out now and then. It is about soup, for the most part.

# halfloaf | The other half | leave | locks pen sea odd | man
You left half of it behind, and it is still there. {name} works in the place, and says that nobody has noticed. "It is just sitting there," you hear. "It's making me ill."
> Go back for it | agility -2 bold | cash:4.5 name:bold | It is just sitting there. | heat:12 hp:5 | So are they.
> Let {name} have it, and take a share | IQ 4 | cash:2 name:left | It is brought to you in a lunch tin, a little at a time, with crusts on the top. | heat:5 | {name} buys a hat with it, on the same day, across the road.
> Say that you are finished with that one | sure | name:left | It is found at the annual count. {name} is made a manager.

# song | They have written a song | win seen | any | crowd
There is a song about you. It is sung at the Anchor on Fridays by {name}, and it is not accurate, and it rhymes your name with 'lame'.
> Pay for another verse | sure | pay:2 name:bold name:purse | In the new one you are six foot tall and you give a horse to a widow. It is a better song.
> Go along, and join in with the chorus | IQ 6 bold | name:bold cash:1 mark:3/4/they_like_you_there | You know all the words by the end. Somebody passes a hat for you, and it is heavier when it comes back. | heat:7 name:seen | Everybody turns round on the word 'lame'.
> Stay away from the Anchor | sure | name:seen | The errand boys have got hold of it.

# reporter | Off the record | win seen | any | man
{name} of the Courier has bought you a drink, and has not taken out a pencil, which is worse. "I have it from two people. I would sooner have it from you."
> Give them somebody bigger | IQ 4 | heat:-8 name:sold cash:1 | It runs on page one, and you are not in it, and a man you have never met has gone abroad. | heat:8 name:seen | You are in the third paragraph. 'Talkative.'
> Give them the truth, and no name | IQ 6 bold | name:bold heat:-3 | 'A PERSON OF THE CITY.' You buy six. It is the only time that you have ever seen it put fairly. | heat:7 | They have changed the name. They have changed it to one that rhymes.
> Buy the next round, and the next | sure | pay:1.5 name:purse heat:-4 | It is a good evening. Neither of you can read what they wrote.
> Finish the drink, and go | sure | heat:4 name:seen | 'Refused to comment, and has a nervous way with peanuts.'

# mother | {name} has come about a son | win | muscle talk sea odd | woman
"He says that he works for you," says Mrs {name}. She has a handbag, and she has put it on your table. "He says that it is importing. He's seventeen." You have never heard of him.
> Find out who he does work for, and get him out of it | guard 4 kind | name:kind name:true deed:gave_back | It is a cellar and four men. You tell them he is yours. He is so ashamed that he goes to sea, and he sends her a parrot. | name:kind hp:12 | You get him out. They do not make it easy. She holds a steak to your eye, and tells you that you are too thin.
> Give him a job, then | sure | pay:2 name:true mark:4/6/an_extra_pair_of_hands | He is dreadful. But he is on time, and he can whistle.
> Say that you have never heard of him | sure |  | "No," she says. "That is what the last one said." She leaves you a jar of something.

# twin | Somebody who looks like you | seen | any | man
They have arrested somebody for it. {name} is your height, has your nose, and was at home with a cold. There is a hearing on Thursday.
> Be seen, on Thursday, somewhere else, doing something | agility 2 bold | name:bold name:kind heat:6 | You rob nobody, very loudly, at eleven o'clock, across the road from the court. They have to let {name} go. You are asked for a second one. | heat:14 name:bold | It works. It works on both of you.
> Pay for the best lawyer in the city | sure | pay:4 name:purse name:kind heat:-3 | It takes her nine minutes. {name} sends you a scarf. You both have a cold now.
> Let it run | sure | heat:-9 name:hard | Four months. You see them afterwards in a shop window. It takes you a moment to know which of you it is.

# museum | In the museum | win | locks pen | cat
It was in a museum, it turns out, before it was in the house. Both of them would like it back. {name} from the museum is crying a little, and has brought gloves for you to wear.
> Give it to the museum | sure | name:kind deed:gave_back | It has a room to itself. There is a card under it, and on the card it says 'Anonymous'. You go to see it on Sundays.
> Sell it to the house | IQ 6 | cash:3.5 | They pay in cash, and do not ask. They have done this before. So, now, have you. | cash:0.5 heat:5 | They would like to know what gloves those are.
> Sell each of them a copy | labour -2 | cash:5 name:bold | They are both delighted. You put the real one on the window sill, and the cat sleeps in it. | heat:11 | They meet. They have a great deal in common.
> Post it to nobody | sure |  | It comes back. It goes on coming back.

# union | Something of the Ropewalk's | win drop | sea wheels muscle | crate
One of those crates belonged to the harbour union, or so it says on the bottom, where nobody looks until afterwards. A man called {name} would like to know what you intend to do.
> Give it back, and say that you did not look | sure | name:left heat:-4 | "Everybody looks," says {name}. But the crate goes home on a cart, and there is a nod in it for you somewhere.
> Give it back empty | IQ 0 bold | cash:4 name:bold | "It was like that," you say. There is a very long silence. Then somebody laughs, and it is him. | cash:1 hp:14 | "It was like that," you say. There is a very long silence.
> Turn the crate the other way up | sure | heat:3 | It is a good trick. It works until somebody lifts one.

# stamp | A stamp upside down | win | pen touch | man
There was a letter in the coat, and the letter is nothing, but {name} at the stamp shop has gone white. The ship is upside down. There are nine of them in the world.
> Sell it to {name} | IQ 5 | cash:3 | You say 'nine hundred' as if you had thought about it. He faints. You take that as a yes. | cash:1 | "Eight in the world," says {name}, "and this." He looks at you with pity, and gives you something for the envelope.
> Post it back to the man whose coat it was | sure | name:kind deed:gave_back | You have to put a stamp on it. You use a different stamp.
> Use it | sure | name:bold | Your electricity bill arrives in perfectly good time.

# neighbour | Through the wall | win hurt seen | any | window
{name} lives through the wall, and has heard you come in at four in the morning for a month. There is a knock. "I don't want to know," you are told. "But could you do it more quietly, and would you look at my tap?"
> Mend the tap | labour 10 kind | name:kind heat:-5 | It takes ten minutes. After that, when people come and ask, {name} has heard you snoring since nine. | name:kind | It takes all day. There is a good deal of water. You are forgiven, in time.
> Have the wall padded | sure | pay:1.5 name:quiet heat:-3 | It is a great improvement. You can no longer hear them being ill, which you had been worrying about.
> Take your shoes off on the stairs | sure |  | The fourth one creaks. It always did. Now you both lie there and wait for it.

# debt | Paid in full | win | muscle | man
He has paid. All of it, a day early. {name} puts it on the table in an old sock, and does not go. "I would like," you hear, "to be asked again next month. It's the only time that anybody comes."
> Call in on Fridays | sure | name:kind mark:3/6/tea_on_Fridays | There is tea. There is a chess board. You lose, week after week, and you begin to suspect that he used to be somebody.
> Lend him something, so that he owes it | IQ 6 purse | pay:0.5 cash:2 name:purse | You put it at ten percent. He argues you up to twelve. | pay:1 name:purse | He leaves town with it. You are very nearly proud.
> Take the sock | sure | name:hard | It is a good sock. It has been darned by somebody who knew how.

# compass | It points at you | win | sea | boat
There is a compass among the things from the boat, and it does not point north. It points at you. {name}, who has been to sea, will not stay in the room with it.
> Follow it backwards | strength 2 | cash:4 | You walk away from yourself for a day and a half. It is a cave, and it is dry, and somebody had forgotten it. | hp:10 | You walk into the sea. It seems quite pleased.
> Give it to {name} to bury | sure | name:kind mark:4/5/a_quiet_sea | It is buried at the low tide mark with a biscuit. You feel foolish, and then for some days you feel extremely well.
> Put it in a drawer | sure |  | You turn the drawer round. In the morning the drawer has turned back.

# bridge | He has bought it twice | win | talk | man
{name} bought a tram shelter from you. He is back. He would like to buy another. He has been charging people to stand in the first one, and is doing very well.
> Sell him another | IQ 8 | cash:3 name:bold | "The one by the park," he says. "It gets the rain." You are not altogether sure who is being had. | heat:7 | He pays with a warrant. He was only a dentist until last month.
> Go in with him | sure | pay:2 mark:5/6/a_shelter_of_your_own next:bridge_back/70 | You shake hands on it. He has a card. The card says 'Shelters'.
> Tell him the truth | sure | name:kind | He takes it well. "But they do pay," he says. You cannot get him to see what is wrong with it, and after a while neither can you.

# bridge_back | Shelters, Incorporated |  | any | crowd
There are eleven of them now, with little lamps. {name} has your share in an envelope, and a proposal about lamp posts.
> Take your share and get out | sure | cash:4 name:left | You read about it in the spring. It was the lamp posts.
> Lamp posts | IQ 0 bold | cash:6 name:bold | People pay to lean on them. You would not have believed it. You get out on the Tuesday, and it falls in on the Wednesday. | heat:8 | The city turns out to own the lamp posts. It is quite firm about it.
> Let it ride | sure | cash:2 | He sends what there is of it. It has a lawyer's letter round it.
BOOK;
