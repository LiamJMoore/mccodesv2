<?php
// The old hands of the eight trades (engine/mods/Elders.php). Words, not code:
//   = a trade
//   hear: what is said of them before you have met     is: who they are     room: where you find them
//   meet: title | text, prove: the proving job | rule and how many (MCC_ELDER_RULES), proved: when it is done
//   learn1 to learn4: how they teach it | the button | when it works | when it does not | stat | what trouble looks like (the last three only for a way in)
//   note: what you notice | stat | what trouble looks like | when it works | when it does not
//   want, row, need, chair: title | text, and under each   > button | roll | what it does | words | what it does when it goes wrong | words   (wake_apply() in Wake.php)
//   turn: the job for a week | rule and how many     day: what they say when you come in, one for a day     good, seen, jail: about your last job
//   ring: on the telephone     used, thanks, amends, cold, left: what they say then
return <<<'BOOK'
= touch
hear: They say there is a woman at the station who has been waiting for the same train since before the war. Porters tip their caps to her, and then feel for their watches.
is: She took a watch from a king, wore it for a season, and put it back at his funeral. Three fingers of her left hand do not bend: a tram door, and the only time she was ever in a hurry.
room: A gas fire, a rack of timetables nobody has changed, and a carpet bag that is never opened while you look at it.
meet: The waiting room | She does not look up from her knitting. You have a purse in your hand that you had not meant to be holding, and it is yours. She has given it back to you, you realise. "Sit," she says. "Tell me what you did wrong."
> "I let you see me looking for you." | sure | reg:6 | "That was one," she says. "There were four." But she moves her bag so that you can sit.
> "Nothing. You are just very good." | sure | reg:2 | "Flattery," she says to the knitting. "It is what men do instead of practise."
> "I would like that back as well," and hold out your hand for the watch. | sure | reg:4 | She looks at you for the first time. Then your watch is on your wrist, and it is right, which it never was.
prove: "Three," she says. "One after another, and nothing goes wrong with any of them. Little ones. Anybody can lift a wallet once. I want to see you bored." | row 3
proved: She counts the stitches on her needle, and then she counts you. "Take the coat off," she says. "Hang it there. That is your peg."
learn1: She gives you a birdcage to carry through the crowd, with nothing in it. Nobody looks at your hands. They look for the bird. "People can watch one thing," she says. "Give it to them." | Carry something that wants looking at | A child asks what the bird is called. You are past before you have thought of a name. | Somebody knows about birds, and asks why there is none. | IQ | seen
learn2: "Everybody guards the pocket with the money in it," she says. "Then they put what they love in another one, and forget it." You spend an afternoon on a bench doing nothing but seeing pockets. By four o'clock you cannot stop.
learn3: She lets you take her purse, and catches your wrist, and waits. "Now what?" You pull. "No. You say: madam, you have dropped this." She practises it with you until you mean it. | "Excuse me, I think you dropped this." | They thank you. They thank you twice. You have most of nothing, and you are walking. |
learn4: "There were always two of us," she says. "My sister walked ten yards behind. If I felt a draught I gave her everything and went on with empty hands." She has not mentioned a sister before. She does not again. | Pass it to a stranger's coat, and fetch it later | You are searched, politely, and there is nothing. The stranger's coat walks on ahead of you, a little heavier.
note: A ticket pocket, sewn in by hand | agility | seen | There is a ring in it, wrapped in a tram ticket. | The hand that sewed it is resting on it.
note: Something in the lining of the hat | agility | drop | Folded small, and folded by somebody who was afraid. | It unfolds. It is a windy day.
note: The nurse is minding two bags | IQ | seen | One of them belongs to nobody she could name. | She was minding you as well.
want: A favour, and quickly | Minnie wants a photograph. There is only one ever taken of her, and it is in a frame on a policeman's piano. "He is retired," she says. "He thinks I am somebody's aunt."
> Take it from the piano while he makes tea | agility 5 quiet | reg:14 name:true | He makes good tea. You bring her the picture. She looks at the girl in it for some time and puts her on the fire. | reg:4 heat:10 | He comes back for the sugar. You leave with the photograph and without your hat, and she says the hat was no loss.
> Buy it from him, at a silly price | sure | pay:12 reg:9 | He says he never knew who she was, and names a figure that says he always did.
> Tell her it is only a photograph | sure | reg:-6 | "Yes," she says. "It is only the one." She knits three rows before she speaks again.
row: The wrong pocket | "You lifted a purse on platform four," Minnie says. "There was a child's medicine in it. Do not tell me you did not know. You did not look, and that is worse."
> Say that you are sorry, and find the woman | sure | pay:6 reg:10 name:kind deed:gave_back | It takes you two days. The woman does not ask how you came by it. Minnie does not mention it again, and saves you the chair by the fire.
> "You taught me not to look at faces." | sure | reg:-5 name:hard | "I did," she says, after a while. "I was young, and I was wrong, and I had a sister." You are not sure what you have won.
> Say nothing | sure | reg:-1 | She lets you say it for a good long time.
need: She did not take her tea | There is a new man at the station with a new camera. He has been through forty years of paper, and he has understood it. Minnie is sitting where she always sits, with her hands in her lap. "I could still get a train," she says. "I never have."
> Get her out tonight, whatever it costs | sure | pay:35 reg:22 name:true | You buy a ticket, a compartment and a guard. She lifts the guard's whistle on the way past. A month later she is back in the chair, and the man with the camera has been promoted to somewhere cold.
> Take the file off his desk | agility -6 quiet | reg:26 name:true name:quiet | It is under his elbow, and then it is not. She has you tell it twice. | reg:12 heat:26 name:true | You get the file. He gets a very good look at you. "Well," says Minnie, "now there are two of us he cannot find."
> Sell her to him | sure | cash:45 name:sold gone | He counts it into your hand. When you get home your pockets are empty: the money is there, but nothing else is, and there is a tram ticket in each, one way.
chair: The peg by the fire | Minnie has bought a ticket. "The six-fifteen," she says. "I have been looking at it for forty-four years, and I should like to know where it goes." She has left the carpet bag on your chair.
> Carry it to the train for her | sure | reg:10 name:true | She waves from the window like anybody's aunt. In the bag is a king's watch, still going, and a note: "I never put it back. Do not tell." She writes, sometimes, from a place with a sea.
> Ask what is in it first | sure | reg:4 | "Good," says Minnie. It is a king's watch. The six-fifteen goes without her, and she says she only wanted to see if you would ask.
turn: "The conductor on the nine tram has been unkind to my friend. Four little ones off his line, please, and let him wonder." | win 4
turn: "I hear you are getting loud. Two, done slowly, and I want nobody to have seen so much as a sleeve." | clean 2
turn: "They have put in electric light. Bring off five in the daytime, so that they know what it is worth." | light 5
turn: "Five without a slip. My eyes are not good, but I can count." | row 5
day: "Your left shoulder tells people things. Put it down."
day: "I had a pupil who whistled. He is very well known in prison."
day: "Do not run. Nobody has ever remembered somebody who did not run."
day: "That man has checked his pocket three times. He is telling us which one. It is good manners to listen."
day: "Cold hands, dear. They wake up. I keep mine in my sleeves from October."
day: "Somebody took my umbrella on Tuesday. I was so proud."
day: "A crowd is a coat. You put it on. You do not push it."
day: "I dreamed I was caught. It was very restful."
day: "You have eaten. Never work on a full stomach, one gets fond of people."
good: "I heard," she says, and that is all, but there is a biscuit on the saucer.
seen: "They are describing you on platform one," says Minnie. "They have the ears exactly."
jail: "You smell of carbolic," says Minnie. "I have never been inside one. I am told that the soup is brown."
ring: I shall be in the waiting room this evening, dear. Come, and do not bring flowers. It is not that yet.
used: She has you do it to her, twice, and only feels it once. "Mm," says Minnie. It is the best word you have had from her.
thanks: An envelope is in your pocket. You did not see her get up.
amends: She pushes the other chair out with her foot. It is not forgiveness. It is a chair.
cold: She is knitting. There is a bag on your chair, and she does not move it.
left: "You will want your peg back one day," says Minnie. "Somebody else may have a coat on it." She does not look up.

= talk
hear: They say there is a colonel at the Grand who has not paid for a dinner in nineteen years, and that the hotel sends him a card at his birthday. Nobody can find the regiment.
is: He has sold the same bridge twice, once to the man who built it. He was in love with one of the widows, and has never said which, and it is the only story of his that he does not finish.
room: White cloth, two glasses, and a third chair that is always kept for somebody who is about to arrive.
meet: The good table | "Ah," says the Colonel, before you have opened your mouth, "there you are at last," and shakes your hand, and tells the waiter it will be the lamb. It is quite a while before you notice that he has no idea who you are.
> Go along with it. You are his nephew | sure | reg:7 | By the cheese you have an aunt, a limp, and shares in tin. "You will do," he says quietly. "Now pay for lunch."
> Tell him the truth | sure | reg:2 | "Oh," he says, disappointed. "Never open with that. One needs somewhere to go."
> Tell him that he owes your father money | sure | reg:5 | He pays you. It is a cheque. It is a beautiful cheque, and he watches with interest to see whether you will try to cash it.
prove: "Do me one properly," says the Colonel. "Not a grab. A piece of theatre: a beginning, a middle, and an end where everybody thanks you. Take all evening, if you want it." | scene 1
proved: "I heard them applaud from here," says the Colonel, who did not, and pours for two. "You may call me sir. Nobody else does, and I miss it."
learn1: "They will tell you what they want in the first minute," he says. "It is the thing they mention, and then laugh." You sit with your back to a couple and listen for an hour. They laugh once. He raises an eyebrow at you, and it is like a bell.
learn2: "The money is on the table. They are smiling. The amateur goes home." He puts on his hat, takes it off again, and turns in the doorway. "And one more thing," he says to nobody, so kindly that you nearly reach for your own wallet. | "And one more thing." | They were already on their feet to see you out. Now they sit down again.
learn3: He has you walk into six rooms where you do not belong, with nothing but a face that says you are late. In the fourth they give you a chair. In the fifth they apologise. | Arrive as somebody they have been waiting for | "At last," they say, and take your coat. | They had been waiting for somebody a good deal taller. | IQ | seen
learn4: "It has gone wrong," he says. "There is a hand on your arm. What do you do?" You start to explain. "No. You are outraged. On HIS behalf. Somebody has made a fool of this poor man, and you will have their name." He is shaking with anger. You apologise to him before you can stop yourself. | "Do you know who I am? Then find somebody who does." | They are writing down your complaint when you leave. They have spelled your name as you gave it.
note: They looked at the clock when you said the price | IQ | seen | They have a train, and no time to be careful. You put the price up. | They have a train, and you are not worth missing it for.
note: There are two sets of initials on that case | IQ | drop | You mention, sadly, a friend with the other ones. They pay you not to go on. | It is his mother's. He would like to hear about this friend.
note: The daughter is doing the sums | guard | seen | You compliment her, and ask what she thinks. She has been waiting for years to be asked. | She thinks you are a crook. She shows her working.
want: The third chair | The Colonel would like you to have dinner with a lady. She is from the bank. "I wrote to her for a year," he says. "She believes that I am dying. I find that I cannot go and be well."
> Go, and tell her he died bravely | IQ 4 kind | reg:14 name:true | She cries, and then she laughs, and gives you a letter to put in with him. He reads it on the terrace, on his own, in his hat. | reg:5 heat:8 | She asks which hospital. You choose one she is on the board of.
> Go, and tell her where he sits | sure | reg:8 name:kind | He does not speak to you for a week. There are three glasses on the table now.
> Tell him to write his own endings | sure | reg:-5 | "I have only ever been good at beginnings," he says, and orders for one.
row: The widow's bond | You took a woman for four hundred at the Grand, and she was the wrong sort: the money was the rent. "We take from people who will be embarrassed," says the Colonel. "Not from people who will be cold. Which part of that was unclear?"
> Pay her rent for the year | sure | pay:9 reg:10 name:kind deed:gave_back | "From a well-wisher," you write. The Colonel corrects the hand. "Well-wishers slope," he says.
> "You did it to three widows." | sure | reg:-4 name:hard | It is very quiet. "Yes," he says. "That is how I know." He leaves before the coffee, and for once he pays.
> Invent a reason | IQ 0 | reg:8 name:bold | It is an excellent reason. There is a cousin in it, and a fire. He knows it is not true, and is moved in spite of himself. | reg:-8 | You are halfway through the cousin when you see his face.
need: Somebody has found the regiment | A real colonel has written to the Grand. There will be a hearing, with a flag. "They will ask me one question," says the Colonel, "and it will be a question that anybody could answer who had been there." His hand is quite steady. The glass in it is empty.
> Give him a war, with papers and witnesses | sure | pay:38 reg:22 name:true | Eleven old soldiers remember him with tears. You have never seen so many medals come out of pawn on one day. The real colonel asks for his autograph.
> Go in his place and be so rude that they forget the question | IQ -6 bold | reg:26 name:true name:bold | You question the flag. By the end the committee is resigning, and the hotel has apologised to everybody. | reg:12 heat:22 name:true | They forget his question. They have several for you.
> Tell the committee what they want to know | sure | cash:45 name:sold gone | They thank you, and pay. On his way out he stops at your table and introduces you to the waiter as his nephew. "He has my eyes," he says.
chair: A dinner that is paid for | The Colonel has settled his bill. All nineteen years of it. The staff are standing in a line. "One ought to do it once," he says, "to see what it feels like. It feels exactly as I had feared." There is a key on the cloth. It is for the table.
> Sit down in his chair | sure | reg:8 name:bold | It is warmer than it looks. He takes the third one, the one for somebody who is about to arrive, and it turns out that that was what it was for.
> Leave the chair, and order for him | sure | reg:10 name:true | "The lamb," you say, "and he will tell you he is expected." He looks at you as if you had given him back the bridge.
turn: "There is a man at the Exchange who boasts that he has never been had. Two pieces, my dear, start to finish. Take your time with him." | scene 2
turn: "You are getting careful. It does not suit the coat. One, and go in at the front, and stay at the front." | bold 1
turn: "The season has started, and we are nobody without an audience. Bring off four." | win 4
turn: "Work by daylight this week. One learns so much from their faces when they can see one's own." | light 4
day: "Never say 'trust me'. Say 'I wouldn't, in your place'."
day: "I was very nearly an honest man once. It rained, and I went home."
day: "The waiter knows. The waiter always knows. I leave him my best stories."
day: "Shoes, my dear. They may forgive the coat. They will look at the shoes."
day: "If they ask for a receipt, give them two."
day: "I have been dead in three newspapers. The notices were kinder than the reviews."
day: "Let a silence alone. They will put money in it."
day: "You were late. Good. It suggests that somebody else wanted you."
good: "Bravo," says the Colonel, and taps the glass with a knife until the next table looks round.
seen: "I hear you have been recognised," says the Colonel. "By the wrong people. It is the difference between fame and notoriety: about six months."
jail: "And how was the country?" says the Colonel, loudly, for the room. "You look rested. They have done something dreadful to your cuffs."
ring: My dear fellow, or whoever this is. Dinner. I shall be the one who is already sitting down. There is a small matter.
used: "I should have believed you myself," says the Colonel, and for a moment looks as if he had.
thanks: He counts it out under the napkin, and tells you a figure that is not the same, for the benefit of the next table.
amends: "Nephew," says the Colonel, and pushes a menu across. So that is what you are again.
cold: He looks up, looks through you, and tells the waiter that the table is taken.
left: "I shall say that you went into the church," says the Colonel. "It explains the coat." He shakes your hand for a little too long.

= locks
hear: They say there is a clock shop where every clock is wrong by a different amount, and that the man behind the counter can hear your front door from there.
is: He opened a bank vault in eleven minutes in 1931, looked inside, and closed it. He has never told anybody what was in there. He says that he was asked about the lock.
room: Two hundred clocks, all ticking, and none of them together. After a minute you stop hearing it. That, he says, is lesson nothing.
meet: The clock shop | Ketter puts a small brass padlock on the counter, and beside it a pick. He turns a clock round so that you can see the face. He says nothing at all.
> Take your time, and listen to it first | sure | reg:7 | Four minutes. "Slow," says Ketter. He has not said 'bad'. He puts the lock in a drawer with your name on it, and you had not told him your name.
> Hit it with the clock | sure | reg:-2 | It opens. Ketter looks at the clock for a while. "Two hundred," he says, "and one less."
> Say that it is not locked | sure | reg:5 | It is not. He turns the sign on the door to Closed, with the two of you on the inside.
prove: "Go and look at a place," says Ketter. "Then go again and look. When you are tired of it, go in, and finish it." He picks up his glass. "Most of them can open a door. They have not looked at the door." | looked 1
proved: He stops one clock, and starts it again. "So that I will remember when," says Ketter, and goes back to work. It is some time before you see that he has cleared you half the bench.
learn1: He shuts you in the wardrobe at the back of the shop and serves two customers. "You breathed at the second one," he says when he opens it. You are in there for most of a week, off and on. You come to know the coats. | Stand between the coats until it has gone by | Somebody opens the wardrobe, takes out a jacket, and shuts it. The coats say nothing. Neither do you.
learn2: "Why break in?" says Ketter. "At nine o'clock it is open." You spend a night in a department store behind a rolled carpet. The dark comes on one floor at a time. By ten it is all yours, and the door is a way out. | Be inside before they lock up | They turn the key behind them. You wait for the last step on the stair, and put the lamp on. | There is a man who checks behind the carpets. He checks behind the carpets. | guard | drop
learn3: He gives you a cupboard. You empty it. "And?" he says. You measure it, outside and then in. There is a hand's breadth between the two numbers. After that you cannot look at furniture without counting.
learn4: Ketter opens a drawer, takes one spoon, and closes it. You look for ten minutes, and you cannot tell him how he did it. "Dust," he says. "You must put back the dust." It takes you a month. | Put everything back, down to the dust | In the spring they will look for it, and quarrel about who had it last.
note: The drawer is shorter than the desk | labour | drop | Behind it is another one, the size of a cigar box, and it is not cigars. | It has a spring in it. The spring has been waiting since the war.
note: One book on the shelf has no dust on it | IQ | seen | It is a very dull book, with a square hole in it, and the hole is full. | It is his favourite book. He is coming down to finish it.
note: The clock on the landing has stopped | labour | hurt | It has stopped because there is a bag hanging on the weight. | It starts. It starts with twelve.
want: The other drawer | "I closed it badly," says Ketter. It takes him a while to say the rest. The vault, in 1931. He has been hearing it ever since, in the ear that works. He would like it to be gone back to, and closed.
> Go at night, and do it by ear | labour 4 quiet | reg:14 name:true name:quiet | Half a turn. It sounds like somebody putting down a cup. You tell Ketter, and he stops all of the clocks, and the two of you sit there. | reg:5 heat:10 | You close it. The alarm they have put in since says so to the whole street.
> Pay the bank's own locksmith to do it | sure | pay:12 reg:8 | He thinks that you are mad, and does it. "Half a turn?" says Ketter. "Half a turn," you say.
> Ask him what was inside | sure | reg:-4 | He looks at you as if you had read somebody's letters.
row: Your drawer is open | There is a scratch on a lock on Quay Street, and Ketter has been to see it. He has walked there, on his bad feet. "This is a signature," he says. "It is yours. I taught somebody who writes on walls."
> Go back, and polish it out | agility 6 | reg:12 name:quiet | It takes until four in the morning. He goes to look at that too. | reg:3 heat:8 | You are polishing somebody's front door at four in the morning when they open it.
> "It opened, did it not?" | sure | reg:-6 name:bold | "So does a tin," says Ketter.
> Buy them a better lock | sure | pay:7 reg:8 name:kind deed:gave_back | He chooses it. He fits it himself, and he will not be paid. "Now I should like to see you scratch that," he says.
need: The sign says Closed | The clocks have all been wound and nobody has wound them. Somebody has left a card on the counter: a name with a crest, and a day. They want a vault opened, and they will have his good ear if he says no. "I am seventy-four," says Ketter. "I cannot do eleven minutes."
> Do it for him, and let them think that it was his | labour -6 quiet | reg:26 name:true | Nine minutes. You tell him eleven. He knows what nine sounds like, and says that he is glad it took so long. | reg:12 hp:30 name:true | It takes nineteen, and they are not patient. But it opens, and they leave him alone. He sets your fingers himself.
> Buy them off | sure | pay:38 reg:22 name:true | There is always a price, and it always has a crest on it. Ketter puts the receipt inside a clock, and that clock is never wrong again.
> Tell them where he keeps his tools | sure | cash:45 name:sold gone | When you pass the shop again it is quite silent. It is the only time in your life you have heard two hundred clocks not ticking.
chair: They are all right | You come in, and something is the matter, and it takes a full minute to know what. Every clock in the shop says the same time. "I set them," says Ketter. "I have finished." He gives you a loupe, a key, and a brass padlock that is not locked.
> Set one of them wrong again | sure | reg:10 name:true | Four minutes fast. He listens. Something in his shoulders comes down. "Yes," says Ketter. "Perhaps not quite finished."
> Turn the sign to Open | sure | reg:8 name:bold | The first customer in thirty years wants to know the time. The two of you look at the wall, and Ketter begins to laugh, and he has not had the practice.
turn: "There is a new lock in the city," says Ketter. "American. Go and be introduced. Look first, two of them." | looked 2
turn: "Night work. Four. The day is for people with shops." He considers that. "Other shops." | dark 4
turn: "Two, and nobody is to know until Christmas." It is not a joke. He does not make them. | clean 2
turn: "Six in a row. A clock does not get to be right five times." | row 6
day: "Listen," says Ketter. You listen. "No," he says, and goes on working.
day: "A lock is a question somebody asked once, and went to bed."
day: "Oil. Not too much oil. You would not shout at a horse."
day: "They sell a thing now with numbers on it. I am told that it is the wife's birthday."
day: "Your hands are early today. Sit until they are on time."
day: "There is always a window. I am too old for windows, so there is always a door."
day: "Never take the clock. They will miss it at the next hour. They will miss the silver at Easter."
day: "I had a wife. She could hear me think of coming home."
day: "Two people were here from the insurers. I sold them a clock. It is wrong."
good: Ketter gives one nod. You have seen him give a clock two.
seen: "They saw you," says Ketter. "So you were not looking. If you were looking, you would have seen them see."
jail: "What sort of lock was it?" says Ketter. You tell him about the cell. He listens to all of it, and says that they should have oiled it.
ring: It is Ketter. I do not like this instrument. Come to the shop.
used: He makes you do it once more with his eyes shut. "Now I heard nothing," says Ketter. "That is correct."
thanks: He has already wrapped it in brown paper, and labelled it, in pencil: 'Clock'.
amends: Your half of the bench has been swept. He goes on working, and after a while he hands you a screwdriver without looking.
cold: All of the clocks are ticking. He turns his bad ear towards you, or the good one. You were never told.
left: Ketter takes the drawer with your name on it out of the counter, and looks for somewhere to put it. "I shall leave it unlocked," he says.

= wheels
hear: They say that if you leave your engine running behind the tram sheds, a voice under a car will tell you what is wrong with it, and what is wrong with you.
is: She lost the Fennel Street job by four seconds, and can tell you where each of them went. She does not drive for anybody now. She says that it is the insurance, and it is the four seconds.
room: A pit, a lamp on a hook, a radio with one station, and whatever she is mending, which is never the same car as last time and never has plates.
meet: Two boots | There are two boots sticking out from under a car. "Pass me the nine-sixteenths," says one of them. There is a tray with forty spanners in it, and none of them is marked.
> Pass her the right one | sure | reg:5 | She slides out to see who that was. "Lucky," says Roz. "Do it again." You do it again.
> Pass her the car's jack handle, and tell her to come out | sure | reg:6 | There is a silence, and then a laugh like a cold start. "All right," says Roz. "You have got a mouth on you. Can you steer?"
> Ask what is wrong with it | sure | reg:1 | "It belongs to somebody else," says the car. "I am seeing to that."
prove: "Get me one," says Roz. "I do not care what. But you go in fast, and you stay fast, and you do not once take the safe way round. If I wanted careful, I'd buy a bus." | bold 1
proved: She walks round it once and kicks a tyre. "You have burned the clutch," says Roz. "Good. That means that you used it." She throws you a rag, and it is the cleanest thing in the place.
learn1: "Who turns it off?" says Roz. "Why would you turn it off?" She leaves you at a kerb for two hours with the engine running, saying nothing, until you understand that you are not waiting. You are already going. | Leave the engine running, and walk in | You are back in the seat before the bell has finished ringing over the door. | Somebody has been so kind as to turn it off for you. | agility | seen
learn2: She points at the best car that she has ever built. "Walk away from it," says Roz. You laugh. She does not. It takes you all afternoon to get to the corner without looking round. "It's tin," she says when you do. "You are the one they can't get parts for." | Leave it at the kerb with the door open, and walk | They catch the car. It goes quietly. You buy a newspaper, and read about it.
learn3: "Nobody hides a thing where they would have to get dirty," says Roz. "So get dirty." She shows you the spare wheel, the sill, the seat that was put back by somebody in a hurry. You find eleven dollars, a tooth and a love letter. "Keep the letter," she says.
learn4: "Four seconds," says Roz. You have never asked. "The bag was in. The door was shut. And I thought: they are all looking the other way, I could go round again. I didn't, and I should have." She turns the radio up. | Once more round the block | They are all looking at where you were. You come at it from the other side.
note: The spare wheel has never been on the road | strength | drop | There is no wheel in it at all. | It is a wheel. It was holding up everything else.
note: That lorry sits low for an empty one | labour | hurt | A false floor. Somebody went to real trouble, and thank you. | It is low because of the springs. The springs go.
note: The other car has been here all night | IQ | seen | It has the same men in it, asleep, and their wages. | They were not asleep.
want: A road she has not been down | Roz wants a car taken to a cemetery. It was her brother's. It has been under a sheet since he was. "I start it up on Sundays," she says. "I get as far as the gate."
> Drive it there with her beside you | sure | reg:12 name:true | She tells you to change down eleven times. At the gates she says nothing, and gets out, and you wait with the engine running, as you were taught.
> Drive it there as he used to | agility 3 bold | reg:16 name:bold name:true | Nine minutes. You are both screaming. She sits there with it ticking, and wipes her face. "That's how he drove," says Roz. | reg:6 heat:12 | You get there with two constables, a hen, and somebody's washing. "That is ALSO how he drove," says Roz.
> Say you would sooner mend it than drive it | sure | reg:-4 | "Yes," says Roz. "That's what I say." She pulls the sheet back over.
row: Whose car was that | You brought in a green tourer, and Roz has found the doctor's bag in the boot. She has not raised her voice, and you wish that she would. "There are four people on that round who can't get up," she says.
> Drive his round for him until he has it back | sure | reg:12 name:kind deed:gave_back heat:4 | Four stairs, four kettles, and one of them bites. The doctor finds his car at the kerb, cleaner than it was, with the tank full.
> "You never asked whose before." | sure | reg:-5 name:hard | "No," says Roz. "And I buried three crews." She takes the bag back herself. She walks.
> Buy him a better one | sure | pay:10 reg:8 name:purse | It is grey, and it starts every time. "He'll hate it," says Roz, but she has already checked the brakes.
need: She will not get in | The Fennel Street job had a fifth man in it, and he has come out. He thinks that four seconds are worth a life. He is sitting outside the shed in a car that she built. "I could lose him with my eyes shut," says Roz. She is looking at the keys. "I can't get in."
> Put her in the seat, get in beside her, and say 'drive' | guard -5 bold | reg:26 name:true name:bold | She loses him at the second bridge, and does not stop until there is sea. She is four seconds quicker than she was. You both counted. | reg:12 hp:28 name:true | She loses him, and she loses the bridge too. You wake up with a wheel in your lap. She is laughing. "I went ROUND," says Roz.
> Pay him for the four seconds | sure | pay:36 reg:20 name:true | He had worked it out, to the dollar, over eleven years. You do not argue with the arithmetic. She gives you the keys to look after.
> Tell him which door she sleeps behind | sure | cash:45 name:sold gone | The shed is empty when he gets there. So is your garage. She has left you the four tyres, in a neat pile, with the air let out.
chair: The gate is open | There is a car outside the shed with no sheet on it and four new tyres. "I am going to see how far it goes," says Roz. "I might come back for the radio." She has painted something on the wall over the pit. It is your initials, and under them: 'FASTER'.
> Race her to the city limits | sure | reg:10 name:bold | She wins. She does it by a good deal more than four seconds. She leans out and shouts something, and you never do find out what. The cards that she sends have oil on them.
> Tell her that the clutch is going | sure | reg:10 name:true | "It is NOT," says Roz, and has the bonnet up, and it is Tuesday before anybody thinks about leaving.
turn: "Bring me one the hard way," says Roz. "Front door, foot down. I've had a dull week." | bold 1
turn: "Four, after dark. The day shift are getting fat." | dark 4
turn: "Go and do five. I don't want to hear about any of them. If I hear, it doesn't count." | row 5
turn: "Do two properly, start to finish. And listen to the engine, will you? It's trying to tell you something, and it's third gear." | scene 2
day: "Brakes are for people who have changed their mind."
day: "You park like you're sorry."
day: "Don't touch that. Or that. That one's fine, that one is only hot."
day: "The police have a new car. It's a good car. It has a policeman in it, that's what is wrong with it."
day: "I slept in the pit. Best night I've had since the last one."
day: "You hear that? No? Then it's fixed."
day: "I had an offer to drive a duchess. She wanted me to stop at things."
day: "If it's raining, go. They'll all be thinking about their hats."
day: "Pass me the nine-sixteenths. No. No. That's a fork."
good: "Not bad," says Roz, from underneath something. A hand comes out, and there is a beer in it.
seen: "They've got a drawing of you up at the depot," says Roz. "It's got a nicer car than you have."
jail: "You STOPPED," says Roz. "Don't tell me the rest. There is no rest. You stopped."
ring: It's Roz. Come round. Don't park out front.
used: She makes you do it with a glass of water on the dashboard. You spill some. She drinks what is left and says that it will do.
thanks: It is in an oil can, in small notes, and it will smell like that for ever.
amends: "Hold this," says Roz. It is a lamp. You hold it for three hours. Afterwards you seem to be friends.
cold: The boots are there. The radio is up as far as it goes.
left: "Mind the kerb," says Roz. She does not come out from under the car.

= pen
hear: They say that there is a man at desk nineteen in the reading room who signed the city's charter. The city is three hundred years old. Nobody has liked to ask.
is: He forged his own death certificate to get out of a dull marriage, and the pension has been coming ever since. He can see light, and dark, and a bad capital R.
room: A green lamp, a blotter, and nine inks. The librarian brings him tea, though there is a sign, and he wrote the sign.
meet: Desk nineteen | He holds out his hand, and you put yours into it, but he only wants the fingertips. "Ink," says Ledge. "Cheap ink. You have been signing things with a ball pen. Sit, before somebody sees you."
> Sign your name for him | sure | reg:3 | He runs a thumb across the paper. "You press on the way down," he says. "You are afraid that you will not be believed."
> Sign his | sure | reg:7 | He goes over it twice with the thumb. "The L is wrong," says Ledge, and folds it up, and puts it inside his coat. "I shall use this. It is better than mine."
> Say that you use a rubber stamp | sure | reg:-1 | "So does the government," says Ledge. "And look."
prove: "Look before you write," says Ledge. "That is all that there is. Go and see the thing that you mean to do. Then do it, to the end, and do not leave me a blot." | looked 1
proved: He gives you a sheet of paper with nothing on it. It is some time before you find the watermark. It is your face.
learn1: "There is what happened, and there is the copy," says Ledge. "Nobody has ever gone and asked what happened." He shows you how to leave a paper behind you that says that all is as it should be, signed by the person who would have known. | Leave the second copy where they will find it | It says that everything was counted on Friday, and that everything was there. Everybody is very relieved.
learn2: "You will be stopped," says Ledge. "It is a man with a desk, and he is unhappy. He does not want to arrest you. He wants a form." He makes you fill in four hundred. By the end you could fill one in for the weather. | Hand them a form for it | He reads it, and stamps it, and asks you to initial the stamp. You have never seen a man so much at peace.
learn3: He puts out the lamp. "Hold it up to the window," says Ledge. "Everything has something in it that was not meant for you." You had looked at that letter for an hour. There is a second one underneath, pressed through from the page before.
learn4: "I am going to give you the best thing I have," says Ledge, and it is a plain grey card, with a crest, a number, and the words: 'The bearer is expected'. "It does not say by whom. In forty years, not one of them has asked." | Show the grey card at the door | They read it on both sides, and give it back with two hands. | This one can read, and does, and turns it over, and would like to know whom he should telephone. | IQ | seen
note: The date is a Sunday | IQ | seen | Nobody signs anything on a Sunday. They pay you handsomely not to have noticed. | It is a Sunday. He is a clergyman.
note: There is another page pressed into the blotter | IQ | drop | You take the blotter. It is most of a bank account, backwards. | You read it out loud, backwards, and it is your own.
note: The seal has been opened before | labour | seen | So somebody else has read this, and will want to know that you have. | It opens again. This time it does it in front of people.
want: A letter to be delivered | Ledge has written something without being asked to. It is in his own hand, and it is shaking. "It is for my wife," he says. "She has been a widow for thirty years, and I believe that she is good at it. I should like her to have the choice."
> Take it to her, and wait for an answer | IQ 5 kind | reg:14 name:true | She reads it twice. "The R is his," she says. She writes 'Return to sender' on the front, and under it her new address. | reg:6 heat:4 | She reads it twice, and sends for the pension people. You leave by the scullery.
> Mend the writing first, so that it does not shake | sure | reg:-3 name:quiet | It is beautiful. It is not his. He runs his thumb over it, and asks you, gently, for the other one.
> Burn it, and tell him that she was happy | sure | reg:4 name:hard | "Ah," says Ledge. He can smell the smoke on your sleeve. He is quiet all afternoon, and thanks you for the kindness, and does not say which one.
row: One letter wrong | Ledge has a certificate of yours. It has come back to him by a long road. "You have spelled 'guarantee' as you say it," he says. "A clerk of nineteen has lost his place over this. He passed it. He believed you."
> Forge the boy a better place | IQ 3 kind | reg:14 name:kind deed:gave_back | Head clerk, with a stove. Nobody can remember appointing him, and there is the paper. Ledge asks to hear it read out loud. | reg:5 heat:9 | You spell it right. You spell the bank wrong.
> Pay him a year's wages | sure | pay:8 reg:8 name:purse | He writes you a receipt, and Ledge has it framed. 'Garantee.' It seems to be how they teach it.
> "He should have looked." | sure | reg:-6 name:hard | "Yes," says Ledge. "That was what I used to tell my wife."
need: The lamp is out | They have found the pension. A young woman from the ministry has sat down at desk eighteen, with thirty years of receipts, and has been polite. "She has asked me to sign my name," says Ledge. "Only that. I find that I do not know which one it is."
> Sit in his place, and be him | IQ -6 | reg:26 name:true name:quiet | You sign it with a shake in the R. She compares it with thirty years. "Thank you," she says, "I am sorry to have troubled a dead man." You never decide whether she knew. | reg:12 heat:24 name:true | The shake is too good. She smiles at you, and writes for some time. But by then the desk next to you is empty.
> Pay back the thirty years | sure | pay:40 reg:22 name:true | She counts it. She gives you a stamped receipt, and Ledge holds it up to the window. "Genuine," he says. He has gone quite pale.
> Tell her which signature is his | sure | cash:45 name:sold gone | They are kind to him. That is the worst of it. A week later there is an envelope for you. It is a bill, from yourself, in your own hand, for everything that you have.
chair: Desk nineteen | "I can no longer see the lamp," says Ledge. "It makes no difference to the work. It makes a difference to the afternoons." He has filled in a form. It gives you the desk, the inks, the tea and the sign, for life, and it has the crest of the city on it, and it is real. He went and queued.
> Read to him in the afternoons | sure | reg:10 name:true | You read him the city gazette. He corrects it. By spring they are printing it his way.
> Sign it with his name | sure | reg:8 name:bold | He finds the R with his thumb, and laughs until the librarian comes over, points at the sign, sees who it is, and goes away again.
turn: "The ministry has a new paper," says Ledge. "It crackles. Go and look, twice, and then go in." | looked 2
turn: "Three, in office hours. There is nothing so invisible as somebody who is at work." | light 3
turn: "Two with no blots. I will know. I always know, it is about all that I do know." | clean 2
turn: "Five that go through. The fifth is the one they check." | win 5
day: "Read me what it says at the bottom. No. The bottom. Smaller."
day: "They have banned a book. I signed it out for you, it is in your hat."
day: "You have changed your ink. Thank you."
day: "A signature is a man falling downstairs in the same way every time."
day: "Somebody has been making banknotes at home. The duke has eleven fingers. It broke my heart."
day: "I was dead for a while. The post was excellent."
day: "Slowly. Paper remembers being hurried."
day: "The librarian wishes to know if you are real. I have told her that I am looking into it."
day: "Never forge a poet. They will not be paid, and then they will write about it."
good: "They framed it," says Ledge. "I have had it from a clerk. It is hanging behind the man who is looking for you."
seen: "There is a description," says Ledge. "I have seen it. I wrote it, in fact, to be on the safe side. You are six foot four."
jail: "I sent a letter to have you released," says Ledge. "It worked. You will have been out for two days before you got there."
ring: This is a recorded message, and I am recording it now. Ledge. Desk nineteen. When you can.
used: He passes his thumb over what you have done, and stops, and goes back. "Which of these is mine?" says Ledge.
thanks: He gives you a cheque. You look at him. "That one is all right," says Ledge. "I did it at the bank."
amends: There is a second cup on the desk, and a form that says you have been forgiven, in triplicate.
cold: "I am afraid that this desk is taken," says Ledge, to where he thinks you are standing. He is not wrong by an inch.
left: "I shall have you struck off," says Ledge. "It is only a line. You will hardly feel it." He draws it with a ruler.

= muscle
hear: They say there is a woman at the back of the pie shop who once collected a debt from a dead man, and that he apologised.
is: She has hit four people in thirty years, and visits all of them. Her mother kept a shop on a street where people like you came round on Fridays, and she has never said that this is why.
room: A booth that faces the door, two plates, and one other chair, which is lower than hers, and she had it made.
meet: Half a pie | Martha is eating. She points at the low chair with a fork. You sit. She goes on eating, and it is a large pie, and she does not hurry, and you understand that it is not a meal. It is a question.
> Wait until she has finished | sure | reg:6 | Eleven minutes. She puts her knife and fork together. "Most of them start telling me things," says Martha. "Gravy?"
> Eat the other half | sure | reg:5 | Nobody has ever done that. You can hear the cook stop. "Well," says Martha, "you've an appetite," and has them bring another.
> Tell her you can lift the table | sure | reg:-2 | "I expect you can," says Martha kindly. "Where would you put it?"
prove: "Go and ask people for things," says Martha. "Four of them. I don't care how you ask. I care that you come out of the door with it, and not through it." | win 4
proved: She has them bring a chair up from the cellar. It is the same height as hers. "Mind," says Martha, "I've sat on that one, so it's strong."
learn1: "You are going to hit him, aren't you?" says Martha. "I can see it in your neck. Then he'll hit you, and there we'll all be. Put your hands in your pockets. Now tell him that you'll count to ten, and look sorry." You try it on the cook. He pays at six. | Put your hands in your pockets, and count | At eight they find that some of it was in the other drawer after all.
learn2: "The debt is what he owes," says Martha. "The interest is what he's got." She stops in the doorway of a shop, looks slowly round it, and says how nice they have it now. The man goes and gets his other box. | Look round slowly, and say how nice they have it | They follow your eyes round the room, and see it as you do.
learn3: "Never mind who's shouting," says Martha. "Him that's shouting is only frightened of you. Look for who is frightened of HIM." You stand in the corner of six shops, and you say nothing. In the last one it is the boy who sweeps up, and he knows where everything is.
learn4: She takes you out to the yard, and stands you in front of a door. "It'll hurt," says Martha. "It's going to hurt whatever you do, so you may as well be on the other side of it." You try it four times. The fifth time you are looking at the street, and the door is round your neck. | Go straight through them | You are out, and you are standing, and there is less of you than there was.
note: The one in the corner has not said a word | guard | seen | It is his shop. The other one only shouts for him. You talk to the corner. | It is his gun, too.
note: His watch is worth more than he says he has | IQ | hurt | You ask the time. He looks at it, and then at you, and takes it off. | You ask the time. He tells you, and hits you with it.
note: There is a second book under the counter | strength | drop | The one that he shows his wife, and the one that he does not. You take the one that he does not. | He holds on to it. It comes away in halves, and yours is the index.
want: Friday, on her mother's street | There is a new firm collecting on the street where Martha grew up. They are rough, and they come on Fridays. "I can't go," she says. "If I go, I'll go the way I went when I was twenty." She has cut her pie into very small squares.
> Go on Friday, and stand in the first shop | guard 3 hard | reg:16 name:true | Three of them come in. You are eating an apple. They remember that they have to be somewhere, and it turns out to be another city. | reg:8 hp:25 name:true | You are still standing when they leave. It is more or less all that you are doing.
> Pay what the street owes, and have it in writing | sure | pay:13 reg:9 deed:gave_back | They are businessmen, they tell you. You get a receipt from businessmen. Martha has it by heart.
> Tell her that it is only business | sure | reg:-6 name:hard | "That's right, pet," says Martha. "That's just what he used to say to my mam."
row: You broke his hand | It was a baker. "He's a BAKER," says Martha. The whole shop has stopped eating. "Four hundred he owed, and he'd have had it by Christmas. What's he to pay it with now? His feet?"
> Bake for him until it has mended | labour 4 kind | reg:14 name:kind deed:gave_back | Three in the morning, for five weeks. You learn a plait. He pays the debt on Christmas Eve, and the two of you never mention it. | reg:7 hp:10 | You burn yourself every day for five weeks. The bread is worse. But he sees you come.
> Pay the debt yourself | sure | pay:8 reg:7 name:purse | "That's a start," says Martha. She has the pie sent to him. All of it.
> "He swung first." | sure | reg:-5 | "Course he did," says Martha. "You were in his shop."
need: She is not facing the door | It is the first time that you have ever seen her back. "I can't feel this hand," says Martha. "Since Tuesday. There's three lots would like to know that." One of them has just come in and is looking at the menu.
> Sit in her seat, facing the door | guard -5 hard | reg:26 name:true name:hard | He reads the menu for a very long time. "Is the lady well?" he asks. "She's having her pudding," you say. It is all round the city by night that there are two of them now. | reg:12 hp:35 name:true | It takes the cook, the table and most of your ribs. But nobody ever learns which hand it was.
> Buy her a year of quiet, from all three | sure | pay:38 reg:22 name:true | Three envelopes, and three men who say that they always respected her. "They would," says Martha. By the summer she can hold a fork in it.
> Let them know which hand | sure | cash:45 name:sold gone | She visits people whom she has hurt. She does not visit you. On the first Friday of every month someone leaves half a pie on your step, and it is always cold.
chair: The low one | Martha has sent the low chair down to the cellar. "I'm done making people look up," she says. "It's bad for the neck. Mine and all." She pushes the plate with the good half towards you.
> Sit beside her, and face the door together | sure | reg:10 name:true | Nobody in the city has two of those. People come in, and see it, and pay for their pie, and leave the change.
> Fetch the low chair back up, and sit on it | sure | reg:10 name:kind | "You great lump," says Martha. She does not say anything for a while. Then she wants to know what you are laughing at, and you are not laughing either.
turn: "Five calls," says Martha, "and I don't want a cross word from any of them. Well. From you." | win 5
turn: "There's a lad telling people that you're soft. Two, properly, right to the end. And wipe your feet." | scene 2
turn: "After dark, four. Folk are sat down by then. They've had their tea, they're reasonable." | dark 4
turn: "Six, one after another. Folk like to know what day it is." | row 6
day: "Sit down, you're making the place look like a queue."
day: "You've not been eating. You can't frighten folk with your collar loose."
day: "I had a man cry yesterday. I only wished him a good morning. I think that it was how I meant it."
day: "Never threaten a man in front of his dog. The dog'll remember it."
day: "They've made a law about it. It's a good law. I had it read to me."
day: "It's a grand coat, that. Do it up. No. One more. There, now you're bad news."
day: "My mam used to say 'Friday's coming' the way that other folk say 'amen'."
day: "If he's sweating, wait. If he's smiling, wait outside."
day: "Everybody pays. It's only a matter of who, and what in."
good: "He sent a card," says Martha. "Says that you were very civil. I've put it up by the till."
seen: "There's folk saying they saw you," says Martha. "Well, they're meant to. Only not so's they can draw it."
jail: "Did they feed you?" says Martha. "No, they did not. Sit there."
ring: It's Martha, pet. Come and have something to eat. There's nothing the matter. There is a bit.
used: "Show me," says Martha, and you show her, and she does not move at all, and the chair does. "There," she says. "That's it. That's just how it's done."
thanks: It is under the plate, warm, and there is gravy on the top one.
amends: There is a pie in front of the other chair. It has been cut into two, and one of them is bigger.
cold: She is eating. There is only the one plate.
left: "You'll be back when you're hungry," says Martha. She wraps the half pie up for you all the same.

= sea
hear: They say there is a captain under the ropewalk who knows the tide at any hour of any day, and that he learned it on the night that he was not looking.
is: He sank the Patient Margaret in 1934, for the insurance, in a flat calm. There was a cat aboard. He has asked every sailor since if they have seen a cat. Nobody has dared to laugh.
room: A hull, keel up, with a door sawn into it. A stove, a lamp that swings although nothing is moving, and a saucer of milk by the step.
meet: Under the keel | "Which way is the wind?" says Mabb. There is no window. He is mending a net, and there is a knife in his mouth, so that it takes you a moment to be sure that he spoke.
> Say that you do not know | sure | reg:6 | He takes the knife out. "First one to say so," says Mabb. "All the rest pointed. Two of them are drowned."
> Point | sure | reg:1 | "That's the stove," says Mabb.
> Ask about the milk | sure | reg:4 | He looks at the saucer, and then at the door, and then a good while at you. "In case," says Mabb.
prove: "The sea will always let you take a bit more," says Mabb. "That's how she does it. Go and do a job, and stop when there's still some of it lying there. Walk off from it. Then come and tell me how that feels." | left 1
proved: "Itches, doesn't it?" says Mabb. He moves the net so that half of it is on your knees. "It'll always itch. That's you being alive."
learn1: "They'll come aboard," says Mabb, "and they'll have a dog." He scrubs a hold with you, on your knees, with vinegar and then with fish. By the end of it there has never been anything in there but herring, and there have been people hanged on less than you just washed away. | Swab it down, and leave them a herring | The dog sits down in the middle of it all, and looks at them as if it were their fault.
learn2: He stands on the hard and looks at the water. "There's another hour in that," says Mabb. "I don't like it. I don't do it. But I will show you how it's done, for you will do it whether I do or not, and you'd best do it right." | One more trip out | The water is black, and it is quite flat. You are nearly sure that you can hear a cat.
learn3: "What's she carrying?" says Mabb. You read him the bill. "That's what she SAYS she's carrying. How's she sitting?" You go and look at how forty boats are sitting. There is not one that is telling the truth.
learn4: Mabb puts out the lamp, and does nothing. You wait to be told what it is that you are learning. The tide comes up to the sill, and stands there, and goes away again. It takes six hours. "There," he says. "They've gone home. They always go home." | Put out the light, and wait for the tide | They walk up and down for as long as their boots allow. Then it is only the water, and you.
note: She sits too low for a cargo of cork | labour | drop | There are bars under the ballast, wrapped up in a dead man's shirt. | There is water under the ballast. That is why.
note: The gulls will not go near that crate | IQ | hurt | It is not fish. It has never been fish. It is worth a good deal more than fish. | They know something about it, and now so do you.
note: There is one rope that goes over the side to nothing | strength | seen | It is not nothing. It is six feet down, and it is heavy, and it was somebody's pension. | It is an anchor. You have just weighed it.
want: The Patient Margaret | It is a very low tide, the lowest in twenty years. You can see her masts. "I can't look," says Mabb. "I want someone to go out to her and tell me if the cabin door is open. I shut it. I have thought and thought about it, and I am nearly sure that I shut it."
> Row out, and look | strength 3 | reg:15 name:true | It is open. There are marks, low down, on the outside, and then they stop at the rail. "She got out," you tell him. Mabb nods for a long time. He goes on putting out the milk. | reg:8 hp:22 name:true | You go over twice. You never get there. But you tell him that it was open, and you find out what you look like when you lie to somebody and mean it.
> Tell him that it was open, and stay on the shore | sure | reg:3 name:kind | "You're dry," says Mabb. He thinks about it. "Thank you," he says.
> Tell him to let it lie | sure | reg:-5 | "It does lie," says Mabb. "That's the trouble with it."
row: You went back for it | "They saw your light off the point twice," says Mabb. "Twice! You'd got away with it. You had it in the boat, and you turned round for another crate." He has not lit the stove. "I had a mate like you."
> Give the second crate to the lifeboat men | sure | pay:6 reg:10 name:kind deed:gave_back | They do not ask what is in it. They sell it, and buy a bell. You can hear it from the hull when the wind is north.
> "And I got away with that, too." | sure | reg:-7 name:bold | "So did he," says Mabb. "Thirty-one times."
> Ask him about the mate | IQ 5 | reg:9 | He tells you. It takes all night, and he had not told anybody. In the morning he lights the stove. | reg:-3 | "No," says Mabb. It is the wrong night for it.
need: They are raising her | The insurers have a crane, and a diver, and a long memory. When the Patient Margaret comes up there will be a hole in her, and it was made from the inside. "They'll hang it round my neck," says Mabb. "And so they should. But I'd have liked to go by water."
> Go down before the diver, and make it a rock | labour -6 quiet | reg:26 name:true name:quiet | You bring half a reef with you. The diver writes: 'Struck, forward, at speed.' "At SPEED," says Mabb. He is offended for a week. | reg:12 hp:32 name:true | You run out of air, and you do most of it. The insurers put 'inconclusive'. You have a cough that comes with the tide.
> Buy the diver a boat of his own | sure | pay:40 reg:22 name:true | He has always wanted one. He finds a great deal of mud. He calls the boat 'Inconclusive'.
> Tell the insurers which way the timbers bent | sure | cash:45 name:sold gone | They pay by the plank. The hull below the ropewalk is empty by the evening, and nobody saw him go. There is a saucer on your step now. You have never found out who fills it.
chair: Something at the door | It is raining, and there is a cat in the hull. She is old, and grey, and has walked in as if she had only been round the headland. Mabb has not moved for an hour. "Don't say anything," he says. He has his cap in his hands. There is a tide table on the bench, in his writing, for the next forty years, and it has your name on it.
> Say nothing | sure | reg:10 name:true | You sit there, the three of you, until the lamp stops swinging. It is the only time that it ever does.
> Tell him that it is a different cat | sure | reg:3 name:hard | "I know that," says Mabb. "I am old, I'm not simple. She was a ginger." He gives her the milk.
turn: "I want you to go home early this week," says Mabb. "Twice. With something left on the table. Do it for my nerves." | left 2
turn: "No moon until Thursday. Four, in the dark, and quiet with it." | dark 4
turn: "Two, start to finish. Leave them as clean as you'd leave a hold." | clean 2
turn: "Four of them, one after another. If one goes bad, start again. The sea does." | row 4
day: "Wind's gone round. Don't ask me how I know. My knee's a pig, but it's never been wrong."
day: "You were whistling. Out there. Before you came in. Don't."
day: "A man asked me what the sea's like. I said it's like owing money."
day: "There's a customs boat out, with a new crew on her. You can hear them being sick."
day: "Never name a boat after a woman you're still talking to."
day: "Have a drink. It's rum. It was rum when it started, anyhow."
day: "I dreamed that I was dry. Horrible."
day: "You can't hurry a tide, and you can't bribe it. I've tried the once, and I've tried the other."
day: "Count your crates going out. Everybody counts them coming in."
good: "You came back," says Mabb. He says that every time, and he means it every time.
seen: "They had a light on you," says Mabb. "I saw it from here. I thought, that's a pretty light."
jail: "Dry, was it?" says Mabb. "In the cells? Aye. It would be."
ring: Mabb here. I am holding this thing in both hands. Come down when the tide's out, there's something that wants doing.
used: "That's how it's done," says Mabb. "I'd have waited a bit longer. I'd still be waiting, mind, that's what is the matter with me."
thanks: It is in a tobacco tin, and it is damp, and the notes have been ironed.
amends: He has moved the net again. There is a needle threaded, on your side.
cold: The door in the hull is shut. Behind it somebody is not whistling.
left: "Aye, well," says Mabb. "Tide goes out." He leaves the lamp lit. It is not for you. It might be.

= odd
hear: They say that somebody called Sixpence can get you anything except a straight answer, and that they once sold a man his own hat, while he was wearing it, and that he tipped them.
is: Nobody knows how old they are. They were left at the fire station with a note, and the note said 'Back at six'. They still look at the clock at about ten to.
room: One bench, one bag of chestnuts, four pigeons who seem to be in on it, and the whole square to look at.
meet: The bench | "You are sitting on somebody's hat," says Sixpence. You are not. While you are looking they have eaten two of your chestnuts, and you did not have any chestnuts. "So," they say, "what do you DO?"
> "A bit of everything." | sure | reg:7 | "Oh, thank GOD," says Sixpence. "Everybody is a specialist. I knew a man who only did left shoes."
> Name your best trade | sure | reg:1 | "Every day?" says Sixpence, with real horror. "The same one?"
> Ask for the hat | sure | reg:5 | They look at you with respect, and give you a hat. It fits. You see a man across the square feel the top of his head.
prove: "Four things," says Sixpence. "Any four, anywhere, I don't mind. Go and be a nuisance. Come back and tell me the best one, and leave out the bits that make sense." | win 4
proved: They listen to all of it with their feet up on the bench. They ask what the weather was like in the third one. "You'll do," says Sixpence. "You're nobody. I mean it nicely. So am I."
learn1: "Look at THAT," says Sixpence, and you look, and there is nothing there, and they have your scarf on. You spend the day doing it to each other. By four o'clock there are eleven people in the square, all looking at the same piece of sky. | "Good heavens, look at that." | They look. They all look. You have often wondered what it was that they saw.
learn2: "You want to go in," says Sixpence. "So don't. Wait till six people are going in, and be the seventh, and be the one that's annoyed about it." You go to a wedding, a tax inquiry and the opening of a bridge. At the wedding you make a speech. | Go in as the last of somebody else's party | "Seven," says the man on the door, and counts you, and is quite content. | "Six," says the man on the door. He counts again. He has all night. | IQ | seen
learn3: "When you're caught," says Sixpence, "tell them the truth, but begin much too early." They start with their grandmother. An hour later the man who was going to arrest you both has missed his tram, and he asks what happened to the goat. | "It began, officer, with my grandmother." | By the time you get to the goat they have closed the book, and only want to go home. You do not have much, but nobody is counting.
learn4: "Things fall out of people," says Sixpence. "Out of houses, out of the backs of things. It isn't stealing. They're nobody's, for about a minute." They have you sit by them and say 'now' when you see one. The first day, you say it twice. A week later you hardly draw breath.
note: That umbrella does not belong to anybody here | IQ | seen | It has a silver handle, a paid bill rolled up in it, and nobody's name. | It does belong to somebody. They are holding the other end.
note: Somebody has left a door open that is never open | guard | seen | You go in, you come out, and you close it. It seems only polite. | There is a dog in there. That is why it is never open.
note: The boy has dropped a parcel and has not seen | agility | drop | You pick it up. You call after him, quite quietly. | It is eggs. It was eggs.
want: Ten to six | "I need you to sit here for me," says Sixpence. "At about six. Tonight. I have got to be somewhere, and somebody might come." They have never asked for anything before. They are looking hard at a pigeon.
> Sit there until midnight | sure | reg:14 name:true | Nobody comes. At midnight Sixpence is on the other end of the bench, and you did not see them arrive. "Well," they say, "that's that, then. Chestnut?" You do it again the next year.
> Go and find out who wrote the note | IQ 2 kind | reg:16 name:kind name:true | A woman at the laundry. She came back. It was a quarter past, and the firemen had gone out to a fire. You take Sixpence to the door, and you wait on the corner for a very long time. | reg:7 | Three days, and all that you have is a piece of paper and the kind of pencil. Sixpence keeps the piece of paper.
> Say that nobody is coming | sure | reg:-7 name:hard | "I KNOW that," says Sixpence. All four pigeons leave.
row: You have got serious | "You've got a plan," says Sixpence, as if it were a rash. "I saw you. You had a LIST. You used to be fun, you'd steal a ladder, and then see." They have put their bag between you on the bench.
> Steal a ladder, and see | agility 4 bold | reg:14 name:bold | It leads to a roof, a band, two proposals and a goose. Sixpence laughs so much that they have to be lowered. | reg:6 heat:9 | It is a police ladder. But they do laugh.
> Give them the list | sure | reg:8 | They fold it into a boat, and put it on the fountain, and it goes down with everything that you had meant to do on Thursday. It turns out that you did not need to.
> "One of us has to." | sure | reg:-4 | "Does one?" says Sixpence. They look at the clock.
need: The bench is empty | Sixpence owed a favour to everybody, and it turns out that somebody has been going round and buying them up. All of them, on paper. "They OWN me," says Sixpence. They are behind the fountain, and very small. "I've got to do whatever they say. I have never done what anybody said."
> Buy every one of them back | sure | pay:36 reg:22 name:true | A hundred and forty favours. One of them is a haircut. You burn the lot in the chestnut man's brazier, and Sixpence holds your sleeve until it has gone out.
> Call in a favour from every street, all on one day | IQ -5 kind | reg:26 name:true name:kind | It is like a fair. Nobody can move for people who are paying things back. By the evening the paper is worthless, and the man who bought it is on a train, holding somebody's goat. | reg:12 heat:20 name:true | It is a good deal like a riot. But in the middle of it somebody eats the paper.
> Sell them yours as well | sure | cash:45 name:sold gone | "Oh," says Sixpence. It is all that they say. There is a man on the bench now who does left shoes. For the rest of the year every clock you look at says ten to six.
chair: Six o'clock | "I got a job," says Sixpence. You laugh. "No, a real one. At the fire station. They need somebody to sit by the door, in case." They are wearing a uniform coat that very nearly fits. They have left you the bench, and introduced you to the pigeons.
> Walk them there | sure | reg:10 name:true | They look at the big clock over the door and give you their note to look after. It says 'Back at six'. Somebody has crossed it out, and written, in pencil: 'Here'.
> Ask what is really going on | sure | reg:8 name:bold | "Nothing!" says Sixpence. "Isn't it AWFUL?" You have never seen anybody so happy. By the spring there have been no fires, and the engine has been sold twice.
turn: "Bring me four stories," says Sixpence. "Out of four jobs. I'm so bored that I have been counting." | win 4
turn: "I bet you a chestnut that you can't walk away from one," says Sixpence. "Half way. With your hands full. It's the hardest thing in the world, I've seen people cry." | left 1
turn: "Do something stupid, from the start right through to the finish," says Sixpence. "Take your time over it. It ought to be good and stupid." | bold 1
turn: "Do five of them in the daytime," says Sixpence. "I like to be able to watch." | light 5
day: "I've had an idea. No. It's gone. It was about soup."
day: "The mayor was here. He asked for directions. I hope that he likes boats."
day: "You did that one yesterday. I don't care if it works. SOUP works."
day: "I've been thinking about a job. For somebody else."
day: "That pigeon has a bank account. I'm just telling you what he told me."
day: "I got engaged this morning. We've called it off. It was lovely."
day: "If you ever find a glove, look for the person who's putting one hand in their pocket. They've got the other one. Then you've got two."
day: "Somebody paid me back today. I didn't know what to do with my face."
day: "What's the time? No, don't tell me."
good: "And then what?" says Sixpence. You tell them. "And THEN what?" There was nothing after that. They make up the rest, and it is better.
seen: "Everybody saw you!" says Sixpence. "I had four people come and act it out."
jail: "What was it like?" says Sixpence. "Did they give you a number? I got forty-one, once. I've never felt so close to anybody."
ring: Guess who! No. No. NO. Come to the bench, there's a thing. It isn't a bad thing. It's a thing.
used: "You did it wrong," says Sixpence, "and it worked, and I am going to do it like that from now on."
thanks: They pay you in coins, buttons and a very small key. It comes to the right amount. The key is extra.
amends: They have moved the bag. That is all. There are three chestnuts on your side, in a row.
cold: They are at the other end of the bench, with their back to you, telling a pigeon that there is a draught.
left: "Oh, that's all right," says Sixpence brightly. "People do." They look up at the clock.
BOOK;
