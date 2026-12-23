<?php
// The cab drivers: who they are, what they say, and a story of six parts that each of them gets on with while you ride. Read by cab_drivers() in engine/mods/Cabs.php.
//
//   @ key | Name | plate | hours | what they hear about | the gift: kind, amount, hours | what hangs from the mirror | hat, coat and hair colour from behind
//   = one line about them              + and what the gift is, in words
//   ~ manner | liking | what they do   (ask, joke, hush, push: two lines each will do)
//   " when | something they say        (any, first, rain, snow, fog, heat, night, day, hot: the law is looking for you)
//   ! how they start a tip
//   # Title of a part                  then its words; [2a:...] is only said to somebody who gave the first answer in part 2
//   > what you say | liking | what they do
return <<<'TXT'
@ coker | Barnaby Coker | 117 | day,dusk,dawn | ship,train,event | hospital_time 15 6 | fish | cap #6A6C70 #2F4A3B #CBC7BC
= Twenty years a ship's cook. Drives a cab as if there were soup on the back seat.
+ He has told the night sister to expect you. Hospital stays are 15% shorter for 6 hours.
~ ask | 4 | "Twenty-two years at sea," he says, "and I saw the inside of a galley." He tells you about a cabbage. It takes three streets.
~ ask | 4 | He is so pleased to be asked that he misses the turning, and goes round again on his own money.
~ joke | 2 | He laughs at the next corner. He has been thinking it over.
~ joke | 2 | "I had one like that," he says. It is the same one, with a walrus in it.
~ hush | 0 | He hums. It is a hymn, or it is about a girl in Skerrin.
~ hush | 1 | The windows go by. He holds the wheel at ten to two, and once, for a dog, he takes his hat off.
~ push | -3 | "Soup," says Barnaby Coker, "cannot be hurried." The needle does not move.
~ push | -4 | He slows down, very slightly, so that you will know you were heard.
" first | He turns right round in his seat to look at you, which is not ideal. "Coker," he says. "Barnaby. Mind the third spring, it has opinions. Where I go, I go steady."
" any | "Do you know what is wrong with this town?" says Barnaby. "Nobody in it can boil an egg."
" any | "I had the Lord Mayor in here Tuesday," says Barnaby. "He ate a pie. I have never thought so highly of a man."
" rain | "This is not rain," says Barnaby, putting the wiper on. "This is only the air being thorough."
" snow | "Cold hands, warm gearbox," says Barnaby. He has a scarf on that somebody knitted for a taller man.
" fog | Barnaby leans out and listens. "Bakery," he says, and turns left.
" hot | "There were two gentlemen asking for somebody like you," says Barnaby. "I said I only ever notice what people have had for dinner."
! "I still know a few people with wet feet," says Barnaby.
! Barnaby lowers his voice, which makes no difference.
# The suitcase
"See that?" There is a small brown suitcase strapped in the front seat, belted like a passenger. "Lady left it. My first week. She said, wait here, I shall be two minutes." He checks the mirror. "That was nineteen years ago."
> "What is in it?" | 2 | "I have no idea," he says, shocked. "It is not mine."
> "And you waited?" | 4 | "Till it got dark," he says. "And then I thought, well, she knows the number of the cab."
> "I would have sold it" | -2 | He does not answer. At the next lights he checks the strap.
# The two minutes
"I go by the place," says Barnaby. "Every day, about four. Number eleven. It was a dentist's. Then it was hats." [1a:"You asked what was in it. I have been lying awake."][1b:"You asked did I wait. Nobody asks that."] "She had a green coat. She had been crying, but not lately."
> Ask what she said, exactly | 4 | "She said, wait here, I shall be two minutes, and then she said, please." He drives for a bit. "It was the please."
> "Nineteen years of petrol" | 1 | "It is only a small detour," he says. It is not on the way to anything.
# The lock
"It came open," says Barnaby. He is holding the wheel very hard. "I went over the tram lines and it came open by itself. I did not look. I shut my eyes and I shut the case." A pause. "I shut my eyes second."
> "What did you see?" | 3 | "A child's shoes," he says. "New. With the paper still in them."
> "Then you did not see anything" | 4 | "That is right," he says, gratefully. Two streets on he says, "Shoes. Little ones. I did not see them."
> "You ought to give it to the police" | -1 | "They have a room for things like that," he says. "I have seen the room."
# Number eleven
"There was a light on," says Barnaby. "Upstairs, over the hats. I rang. An old boy came down in his socks. I said, green coat, nineteen years. And he said, [3a:and he looked at the shoes,]" He clears his throat. "He said, which one of them are you? Because there was another man came. Every year. Asking."
> "Who was the other man?" | 3 | "He left a card," says Barnaby. "I have it here. I have not turned it over."
> "Turn round and go home" | 1 | "I am sixty-four," he says. "I have turned round and gone home quite a lot."
> Say nothing | 2 | He nods as if you had said it. The suitcase leans into the corner with the two of you.
# The card
"It is a school," says Barnaby. "The card. A schoolmaster in Cinderford. So I rang him. I said, I have a case of yours, I think, or of your wife's." [4a:"You wanted to know who he was."] "And he said, my sister's. And he said, she went out by the back door that day, because the man was coming up the stairs. She got clean away. She got to a boat."
> "And the shoes?" | 4 | "She bought some more," says Barnaby. "She had to. But she always said it, he told me. There was a cab driver who would have waited."
> "So she is alive" | 4 | "She keeps a tea shop," says Barnaby Coker, and has to pull over and look for something in the glove box.
# Two minutes
The front seat is empty. The strap is done up round nothing. "I took it over on Sunday," says Barnaby. "She is grey now. So am I. She opened the door and she looked at the case and she looked at the cab, and do you know what she said?" He is smiling so much that he can hardly steer. "She said, I am so sorry, I have kept you."
> "What did you say?" | 5 | "I said the clock was not running." He pats the dash. "It is half fare for you from now on. You came some of the way."
> "What was the tea like?" | 5 | "Stewed," says Barnaby. "It was perfect." He pats the dash. "Half fare for you, now. For always. You were company."
@ pilar | Pilar Sands | 208 | dusk,night | race,event,train | heist_success 2 6 | flag | bare #38291F #38291F #1C1A20
= Raced for money until the money asked her to lose. Takes corners as if they were expected of her.
+ She draws you the quick way out of anywhere, on your cuff. Heists: +2 points on your chance for 6 hours.
~ ask | 1 | "I used to go round in circles, fast," says Pilar. "Now I go round in circles, and people tell me about their feet."
~ ask | 2 | "Six seasons," she says. "Eleven bones. I kept the cup. It has pencils in it."
~ joke | 3 | One short laugh, and the cab goes round a milk cart on what feels like the door handles.
~ joke | 3 | "That is terrible," says Pilar, delighted. "Tell it again at the lights. If we stop."
~ hush | -1 | She looks at you in the mirror to see whether you have fainted.
~ hush | 0 | She drives. It is like sitting inside somebody else's good idea.
~ push | 5 | "Oh," says Pilar, "I thought you would never say." The seat hits you in the back.
~ push | 4 | She does not reply. She takes off one glove. The city becomes a number of lines.
" first | You are moving before the door shuts. "Pilar," she says. "If you are going to be sick, there is a bag. It is under a bag that somebody else was sick in."
" any | "There is a hill on Tern Street," says Pilar, "where all four wheels come up. I go that way for the post."
" any | "People say, take your time," says Pilar. "It is not mine. It is yours. I am trying to give it back."
" rain | "Wet," says Pilar happily, and lets the back of the cab come round to have a look.
" snow | "In the snow you steer with your hips," she says. You would sooner not have known.
" heat | All four windows are down and so is the roof, which is not that kind of cab.
" night | "They turn half the lights off after midnight," says Pilar. "It is the only polite thing this city does."
" hot | "There is a black car three back," says Pilar. "There was. I do not like people who sit three back."
! "I hear the times," says Pilar. "People still tell me the times."
! Pilar talks straight at the windscreen, at about fifty.
# The cup
There is a photograph tucked in the visor: a low car, mud, a woman with a wreath round her neck and no expression. "The Coast Hundred," says Pilar. "I won it. The next year I was asked to come second."
> "Who asked?" | 3 | "A man called Lisbon," she says. "He asked very nicely. He asked my mechanic, too, and he did not ask him nicely."
> "And did you?" | 4 | "I came in first by a minute and ten," says Pilar. "So you see I am driving a cab."
> "You should have taken the money" | -3 | "Everybody has told me that," she says, "and they have all been sitting where you are."
# The mechanic
"Teo," says Pilar. "He could hear a loose nut through a wall." [1a:"You asked who it was that asked. It was Teo they went to, after."] "They shut his hand in a car door. Now he mends clocks. He says it is the same thing, only that the clocks do not say thank you."
> "Do you see him?" | 4 | "I sit outside," she says. "He knows the engine. He puts the lamp out so that I can go home."
> "And Lisbon?" | 2 | "Has a box at the races," says Pilar. "With a carpet."
# Something under a sheet
She takes you by way of a lock-up, and stops, with the engine running. The door is up a foot. Something low is in there under a sheet. "I have been buying it one piece at a time," says Pilar. "It is not a car yet. It is an argument."
> "What does it still need?" | 4 | "Somebody who can hear it," she says.
> "Is it fast?" | 3 | "It has no wheels," says Pilar, "and it is faster than this."
> "Lisbon will find out" | 1 | "I should hope so," says Pilar. "I have put his name on the side."
# The clock mender
"I took a clock in," says Pilar. "I broke it first, so it would be honest. He looked at it, and he said, this has been hit with a shoe. And then he said, what is she running on, that car of yours, she is lean on the third. He had heard it. From inside the shop, with a hundred clocks going."
> "So he is coming back" | 3 | "He says no," says Pilar. "He has said no every night this week, at the lock-up, holding the lamp."
> "What about his hand?" | 4 | "He says that is what I am for." She drives a whole street at the legal speed. It must be love.
# Asked nicely
"He came to the rank," says Pilar. "Lisbon. In a cream hat. Got in and sat where you are sitting, and said there was a race in the spring, and he would be so happy if I came second." She looks at you in the mirror. "I said I would think about it. I drove him home. I drove him home the quick way."
> "How quick?" | 5 | "He left the hat," says Pilar. It is on the shelf behind you. It is, if you look closely, a little chewed.
> "Come second, and live" | -2 | "I will tell you what coming second is," says Pilar. "It is this."
> "Win it, then" | 4 | "Yes," she says. "It is a relief when somebody just says it."
# The Coast Hundred
There are two photographs in the visor now. In the new one there is more mud, and a man with a bad hand is holding the other end of the wreath. "A minute and twelve," says Pilar. "Two seconds better. I am getting old, it ought to have been five." [5a:The hat has gone from the back shelf. "Teo is wearing it," she says.]
> "And Lisbon?" | 5 | "Sold the box," says Pilar. "It seems that he had a good deal on me to lose." She takes the flag off the meter. "Half, for you. You always did say faster."
> "So why are you still driving a cab?" | 5 | "Because the race is once a year," says Pilar Sands. She pushes the flag half down. "Half, for you. I like the company, and you do not scream."
@ nesh | Erasmus Nesh | 314 | day,dusk,night | shares,race | exp_gain 3 3 | dice | trilby #5E636B #6B5638 #7E8288
= Taught sums at the university until one of them came out. Counts everything. Has a theory about you.
+ He explains something to you, and for once you follow it. +3% EXP for 3 hours.
~ ask | 3 | "Four thousand and nine fares," says Mr Nesh. "One of them was a duke, two were dead, and you are the only one to ask."
~ ask | 3 | He tells you. It has seven parts, and he numbers them aloud.
~ joke | -1 | "Ah," says Mr Nesh. "Yes. That is not actually possible." He explains why.
~ joke | 0 | He counts the words. There were too many before the end.
~ hush | 3 | "Thank you," he says after a while. "I had to carry the nine."
~ hush | 2 | Lamp posts go by. His lips move. He is right about how many there were.
~ push | -1 | "At this speed we stop at two lights," says Mr Nesh. "At yours we stop at six. I have done it on paper."
~ push | 0 | He goes faster by exactly one mile an hour, and shows you the dial.
" first | "Good evening, or whatever it is," he says. "Nesh. You are the ninth today and the third with a hat, or without one. I shall know in a moment what it means."
" any | "One in eleven people leaves an umbrella," says Mr Nesh. "They are not the same ones it is raining on."
" any | "I have been asked to go round the block," says Mr Nesh, "on two hundred and six occasions. It is always the same block."
" rain | "It is raining on forty-one percent of my fares and one hundred percent of my shoes."
" fog | "Fog is a kind of rounding," says Mr Nesh, driving by arithmetic.
" day | "Everybody gets in on the left," says Mr Nesh. "You got in on the left. I offer no opinion."
" hot | "The odds that you are being followed," says Mr Nesh, "have been going up since you got in."
! "I follow the figures," says Mr Nesh. "They are not told to anybody else, but nobody else looks."
! Mr Nesh taps a column in a very small notebook.
# 4,409
"Look at the meter," says Mr Nesh. "The little wheels at the end. Four thousand, four hundred and nine. It stopped on that last night. And on the Tuesday. I have had this meter eleven years, and it has now said that number nine times more than it ought to."
> "Perhaps it is broken" | 1 | "That was my first idea," he says. "I took it apart. It is the only thing in this city that is not."
> "What does it mean?" | 4 | He is silent with joy. "Nobody," says Mr Nesh, "has ever let me get as far as that."
# What else says it
"The number of my old rooms at the university," says Mr Nesh, "was forty-four, on the ninth stair. The dedication in my book is on page four hundred and forty, line nine. I am aware of how this sounds." [1a:"You said it was broken. I checked again. I was up all night. It is not."]
> "Who is the book dedicated to?" | 4 | "Edith," says Mr Nesh, and drives through a red light. He has never done it before. He writes it down.
> "It sounds as if you should sleep" | 0 | "I sleep four hours and forty minutes," he says. "And nine seconds. I had not noticed that until now."
# Edith
"She did the sums," says Mr Nesh. "I ought to say so. The famous one. I wrote it out, and I have a very clear hand, and so they gave me the chair. She said that she did not mind. I believed her. I did not check." [2a:"You asked me about the dedication. I thought that the dedication was enough, you see."]
> "Where is she now?" | 3 | "I do not know," he says. "It is the only number I have ever lost."
> "You could still tell them" | 4 | "I did," says Mr Nesh. "That was the day I left. They thought I was unwell."
> "Everybody steals something" | 1 | "I dare say that is a comfort to you," says Mr Nesh, not unkindly.
# A telephone
"I have been very stupid," says Mr Nesh. "I looked for it in the stars. I looked for it in the Bible. Four four, oh nine." He lets you do it for yourself. "It is an exchange. Highmere, four four oh nine. It is a telephone number. I had it in my hand once, on a slip of paper, when I was thirty."
> "Then ring it" | 4 | "I have worked out what I should say," he says. "It has nineteen parts."
> "The meter cannot know that" | 2 | "No," says Mr Nesh. "But I set the meter. I must have been stopping it there myself. For eleven years, with my own hand, and never noticing. Isn't that interesting. Isn't that awful."
# Nineteen parts
"A child answered," says Mr Nesh. "I said, is there an Edith. And the child shouted Gran, and I hung up. I hung up on part one." [4a:"You said ring it, and I rang it. I want you to know that."] He has gone past your turning. "There is a probability that she would have been glad. I cannot get it above a half."
> "A half is good. People back horses at worse" | 5 | He thinks about that for the length of the river. "They do," he says. "They do, don't they."
> "Write to her" | 3 | "She always did correct my letters," says Mr Nesh. It is a while before you see that he is laughing.
# Part one
The meter says 4,410. It is going round like anything. "She said," says Mr Nesh, "and I give it to you exactly: Erasmus, you took your time. And then she said that there was a mistake in line nine. In the famous one. She had been waiting forty years for somebody to notice." He is alight. "There IS. I have looked. It is wrong. It is so much better than we thought."
> "And the chair?" | 5 | "They have put her name on it," says Mr Nesh. "I went to hold the ladder." He sets the meter. "Half. You will find that it is exact."
> "Are you giving up the cab?" | 5 | "She says that I am underfoot," says Mr Nesh, radiant. "Half fares for you, by the way. I have done it on paper."
@ gaunt | Hester Gaunt | 52 | night,dawn | wanted,crime,event | jail_time 15 6 | key | bun #27262D #2B2A31 #6E6A66
= Thirty years a wardress. The doors of her cab lock from the front.
+ She has a word with the desk. If you end up in a cell, the sentence is 15% shorter for 6 hours.
~ ask | 2 | "I ask the questions," says Hester Gaunt. A minute later she answers yours.
~ ask | 2 | "Thirty years on the wing," she says. "Forty-one escapes, and I knew about thirty-nine."
~ joke | -2 | She looks at you in the mirror until you stop having said it.
~ joke | -1 | "Yes," says Hester Gaunt. "Very good. We used to take their belts away."
~ hush | 3 | You can hear the clock. She seems to be enjoying it.
~ hush | 3 | "Quiet," says Hester Gaunt. "I like that. In there it was never the quiet ones. It was always the quiet ones."
~ push | -2 | "We will get there," says Hester Gaunt, "when we get there." You find that you are sitting up straight.
~ push | -3 | She pulls over. She waits a full minute by the clock. Then she goes on.
" first | The doors lock. All of them, at once. "Habit," says a voice like a cupboard. "Gaunt. Hands where I can see them, and where do you want to go?"
" any | "That one owes me an apology," says Hester Gaunt, of a man on the corner. "So does the one he is with."
" any | "I know that back," she says, slowing down. "He used to sing. Third landing." She lets him cross.
" night | "This is the honest part of the day," says Hester Gaunt. "Everybody who is out is out for a reason."
" rain | "It used to come in on the east side," she says. "We had them move the beds. It was forbidden. I forgot to report myself."
" snow | "They would ask to go out in it," says Hester Gaunt. "I would say no. And then I would leave the door."
" hot | "You have the look," says Hester Gaunt. "Of somebody whose name has been written on a board. I have written enough of them."
! "I still take tea with the desk sergeant," says Hester Gaunt.
! Hester Gaunt speaks without moving anything.
# Thirty-nine
"Forty-one got out in my time," says Hester Gaunt. "I knew about thirty-nine of them. One was a genuine surprise. He had made a duck." She changes gear. "That leaves one."
> "What about the other one?" | 4 | "I left a door open," she says. It is the end of the conversation, and she does not look sorry to have started it.
> "How do you make a duck?" | 1 | "Soap," says Hester Gaunt. "And patience. It could not swim, but by that time we were all looking at it."
# The other one
"Twenty years old," she says. "Rose something. She was in for the husband." [1a:"You asked me. Nobody does, they ask about the duck."] "He had it coming. I saw the photographs. The judge was not shown the photographs, he said that they were unpleasant."
> "So you let her out" | 3 | "I had a cold," says Hester Gaunt. "I was not myself. I went round that night and I forgot a door. I have never had a cold since."
> "They could still lock you up for that" | 1 | "They could," she says. "I know where they would put me. It is a nice room. It gets the morning."
> Say nothing | 4 | "Good," says Hester Gaunt. "That is exactly what I should have said."
# A fare
"I had a fare," says Hester Gaunt. "Monday. A lady. Good gloves. Sat where you are. And she put her hands on her knees without being told, palms up, when I locked the doors." Two streets. "They only teach you that in one place."
> "Was it her?" | 4 | "She would be fifty," says Hester Gaunt. "She had a brooch on, like a duck. No. That is a lie. I wanted to see if you were listening."
> "Did you say anything?" | 3 | "I said, four dollars, please," says Hester Gaunt, "and she gave me a ten, and said that I had been very patient."
# A gentleman
"I have had a gentleman, too," she says. "A detective, retired. Writing his memoirs. He would like to know about a door." [2b:"You said that they could still lock me up. He has a chapter on it."] "He has been very civil. He brought a cake."
> "What did you tell him?" | 3 | "That I had a cold," says Hester Gaunt. "He wrote it down. He has a very sad handwriting."
> "I could talk to him" | 2 | "I dare say that you could," she says. "I have seen how your sort talk to people. Leave him his teeth, he is only bored."
> "Eat the cake" | 4 | "I did," says Hester Gaunt. "I ate it in front of him. All of it. He went quite pale."
# The chapter
"He sent it me," says Hester Gaunt. There are some pages on the front seat, held down by a very large bunch of keys. "He has it all. The door, the date. Her name, now. The street. He says he would not print it without asking me. He is asking me." She stops at a light and does not go when it changes.
> "What do you want to do?" | 4 | "Nobody asked me that in thirty years," says Hester Gaunt. "I had it written on a card what I wanted to do."
> "Burn it" | 2 | "He will have a copy," she says. "I would have."
> "Tell him the truth about the photographs" | 5 | The light goes red, and green again. "Unpleasant," says Hester Gaunt. "Yes. I kept them, you know. I have a very large bunch of keys."
# The unpleasant photographs
"It is out," she says. The book is on the dash. "Page two hundred. It is about a judge. It has the photographs in it. There is a line about a wardress with a cold, and he has got the year wrong, and the name wrong, and the wing." She unlocks the doors. You hear all four go. She has never done it while the wheels were turning. "Somebody sent flowers. No card. In a soap dish."
> "Shaped like a duck?" | 5 | Hester Gaunt laughs. It sounds like a gate that has not been used. "Half fare," she says, when she can. "And you may put your hands where you like."
> "You did right" | 5 | "I did wrong," says Hester Gaunt, "on purpose, once, and it is the only night of it I would have again. Half fare. Do not thank me, I will only put it back up."
@ wilf | Wilf Appley | 9 | day,dawn,dusk | heap,event,ship | gym_gain 4 3 | shoe | cap #7A6644 #A79C84 #8A3420
= Nineteen, and it is his first month. Knows the way to his mother's.
+ He makes you help push. It is the best exercise you have had all week. +4% from the gym for 3 hours.
~ ask | 3 | "It is going really well," says Wilf, mounting the kerb.
~ ask | 4 | "My mum got me the cap," says Wilf. "It is so I look as if I know." He does, from behind.
~ joke | 4 | He laughs so hard that you both have to look for the road.
~ joke | 3 | "I am going to tell that one to everybody," says Wilf. You believe him, and are sorry.
~ hush | 1 | He whispers the names of the streets as they go by. Some of them he gets.
~ hush | 0 | "Sorry," says Wilf, after a bit. He does not say what for. It turns out to be this street.
~ push | -2 | "Right," says Wilf. "Yes. Sorry. Right." You have now been past the same church three times, but faster.
~ push | -2 | He drops the map, and picks it up, and there is a short time when nobody is driving.
" first | "Hello! Sorry. Good evening. Is it?" The cab stalls. "Wilf," says Wilf. "I do know where that is. I know where it is on the map. Do you know where the map is?"
" any | "Is this a one-way street?" says Wilf. "It is only that they are all waving."
" any | "Somebody gave me a tip yesterday," says Wilf. "He said, find another line of work."
" rain | "Is that the wiper," says Wilf, turning on the lights, the horn, and the heater.
" snow | "It is all right," says Wilf, going past your window sideways. "It does this."
" fog | "If you see a kerb," says Wilf, "would you say?"
" night | "I am not supposed to be out this late," says Wilf. "I have not told Mum about nights."
" hot | "There is a policeman waving at us!" says Wilf. "Shall I wave back?" He has waved back.
! "I got lost again," says Wilf, "and I saw something."
! "This might be nothing," says Wilf. "Mum says it is usually nothing."
# The test
There is a book open on the wheel. "It is the Streets," says Wilf. "You have to know them all. Four hundred and six, and which ones you can turn left out of. An old man asks you, in a room, and you have to say it with your eyes shut. I have till the end of the quarter or they have the cab back."
> "How many do you know?" | 3 | "Eleven," says Wilf. "Twelve. This one is new to me, but I like it."
> "I will test you" | 5 | You do. He gets you from the station to the river by way of the sea. But he says it beautifully.
> "They are right to" | -2 | "Yes," says Wilf. His ears go red. "That is what the last one said."
# Shop by shop
"I have got a system," says Wilf. "I do not do the names. I do what it smells of. Bread, bread, fish, left at the soap." [1b:"It is because you tested me. I could smell where I was wrong."] "I am up to sixty."
> "What does this street smell of?" | 4 | He winds down the window. "Trouble," says Wilf. "And onions." He is right on both counts.
> "They will ask you for the names" | 1 | "I know," says Wilf. "I will say it is Fish Street and hope." It is, as it happens, called Fish Street.
# The old man
"I met him," says Wilf. "The one who asks. I did not know that it was him. He got in, and he said, take me home the way you would like to go. So I went by the river, because of the lights. It took an hour." He swallows. "He did not say a word. He gave me the exact money."
> "He liked it" | 4 | "Do you think so?" says Wilf. The cab goes over something. "Do you really think so? What was that?"
> "An hour is a long time" | 1 | "He was asleep for some of it," says Wilf. "I think. I went round again so as not to wake him."
# Mr Appley
"I found out something," says Wilf. He is driving in a straight line, which is how you know that it is serious. "Dad drove a cab. Mum never said. This one. It is the same number, nine. He took the test and he failed it, and he went out for a walk." He does the thing with the gears. "She says that he must have got lost."
> "Is that why you want it?" | 3 | "No," says Wilf. "I just liked the hat. It is why I want it now."
> "You are not him" | 4 | "I have got his ears," says Wilf. "But I have done two hundred and ninety. He only ever got to two hundred."
> "I am sorry" | 3 | "It is all right," says Wilf. "I keep thinking that I will see him. You see everybody, in a cab. I look at all the hats."
# The night before
"It is tomorrow," says Wilf. He has bitten his cap. "Four hundred and six. I know them all. I know them in the bath. I know them with my eyes shut, that is how I hit the milk cart. Ask me one. Ask me a hard one."
> "Station to Courthouse Square, and no left turns" | 5 | He shuts his eyes. You take the wheel. He says it, street by street, in smells, and it is right. It is better than right. It goes by the river.
> "You will be fine. Watch the road" | 4 | "I am watching it," says Wilf. "I can see all of it. That is what is so strange. I can see the whole thing."
# Number nine
There is a brass badge on the cap. It has been polished until the number has nearly gone. "He asked me only one," says Wilf. "He said, son, somebody has gone out for a walk and has not come back. Where would you look?" [3a:"You said that he liked it, the river."] "And I said, by the water, sir. Because of the lights. I would go slow and I would keep the door on the near side open." He sniffs. "He passed me. And then he gave me an address."
> "Your father's?" | 5 | "It is in Carrow," says Wilf. "It smells of coal, apparently. I am going on Sunday. I know the way." He puts half the flag down. "That is for you. It is always going to be."
> "Four hundred and six" | 5 | "Four hundred and seven," says Wilf Appley. "They built one." He puts half the flag down. "Half, for you. You got in when I was rubbish."
@ ismet | Ismet Karaway | 161 | night,dusk | event,wanted,heap | crime_success 1 4 | bird | trilby #6A4A30 #5A3D2A #1C1A20
= Writes for the wireless, or will. Every fare is in it, with the names changed, and not by much.
+ He knows when the constables stop to listen to the serial. Crimes: +1 point on your chance for 4 hours.
~ ask | 3 | "At last," says Ismet Karaway, and tells you. There is a prologue.
~ ask | 2 | "I? I am nobody," he says. "I am a pair of ears with a licence." He waits for you to argue.
~ joke | 3 | "May I have that?" he says, feeling for a pencil. "I shall give it to the butler."
~ joke | 3 | He repeats it aloud in three different voices. The second is the best.
~ hush | -1 | "A silence," says Ismet, moved. "Four seconds. On the air that is a year." He fills it.
~ hush | 1 | He lets you be. You see him in the mirror, deciding who has died.
~ push | 0 | "Faster!" cries Ismet Karaway. "Yes! She cried, faster!" He goes no faster, but it feels like it.
~ push | -1 | "You are in a hurry," he says, "because you are in the second act. Everybody is."
" first | "Do not tell me," he says, looking at you in the mirror. "A long journey. A letter, not sent. No? Never mind. Ismet Karaway. You have a very good entrance, has anybody told you?"
" any | "I had a couple in here who did not speak for two miles," says Ismet. "I got four episodes from it."
" any | "What would you say," says Ismet, "if you came home and found your brother in the wardrobe? No. Take your time. In your own words."
" rain | "Hear that?" says Ismet, of the roof. "We do it with dried peas. It is better with dried peas."
" fog | "You cannot buy this," says Ismet, driving into it with his arms open. You ask him to hold the wheel.
" night | "Eleven o'clock is confessions," says Ismet. "Midnight is lies. After two it is only addresses."
" hot | "You are a fugitive!" says Ismet Karaway softly. He is so happy for you.
! "I would never repeat what I hear in this cab," says Ismet Karaway, and draws breath.
! Ismet Karaway lowers the wireless, for effect.
# The Lamplit Hour
"It is called The Lamplit Hour," says Ismet. "Thirteen parts. There is a countess and she has a secret, and the secret is that she is not one. I have sent it to the station every spring for nine years. They send it back. They are very careful with it. They have even mended a corner."
> "What is wrong with it?" | 2 | "They say that nobody talks like that," says Ismet, stung. "Everybody talks like that. I drive them about."
> "Read me some" | 5 | He does all the voices. You go twice round the gasworks, because the countess will not come down.
> "Nine years is an answer" | -3 | "So is this," says Ismet Karaway, and is dignified for a mile and a half.
# The countess
"She is real," says Ismet. "I may tell you that. [1b:You heard her, you know.] She rang for a cab every Thursday from the Grand. Furs. Such a voice. And I would take her to the laundry in Back Lane, by the side door, and she would take the furs off and give them to the girl, and go in to work."
> "Whose furs were they?" | 3 | "Whoever's had come in that week," says Ismet. "She had a sable once. She was so happy that I drove her round the park."
> "Did you ever say anything?" | 4 | "I opened the door for her," says Ismet. "Every time. My lady, I said. One must be some use."
# Thursdays
"She has not rung for three Thursdays," says Ismet. The wireless is off. You had not known it did that. "I went to the laundry. They let her go. A lady saw her own sable, at the opera, going up the stairs in front of her."
> "Where would a countess go?" | 4 | "Down," says Ismet. "They always go down, in part nine. I wrote it. I wish that I had not."
> "It is only a story" | -1 | "It is a woman called Bette with bad hands and no reference," he says. "But thank you."
# A voice
"I found her!" The cab goes round a policeman. "She was calling out the trains. At the station! I was on the rank. The eleven fifteen for Vesper, she says, calling at all stations, and I tell you a man put down his bag and wept."
> "What did you do?" | 3 | "I bought a ticket to Vesper," says Ismet. "It seemed rude not to. I have been to Vesper. It is all right."
> "Your countess should be on the wireless" | 5 | Ismet Karaway stops the cab. He turns off the engine. He says, "Oh," and then he says it again in a different voice.
# The audition
"They gave us ten minutes," says Ismet. [4b:"It was you who said it. On the wireless, you said, as if it were nothing."] "A young man with a stopwatch. And Bette stood there in her own coat, and read my countess, and the young man forgot to press it. He said, where did you find her? And she said, Thursdays."
> "And your script?" | 3 | "He says that nobody talks like that," says Ismet, "but that he would listen to her read a tram ticket."
> "And you did all the voices" | 4 | "I was the butler," says Ismet modestly. "And the rain."
# On the air
It is on in the cab. It is on in the cab behind, and in every window up the hill, so that you drive through one long sentence without missing a word. It is Bette. She is not a countess, she is telling them all, and nobody in the street is moving. "Part thirteen," whispers Ismet Karaway. "Hush. This is my good bit."
> Listen to the end | 6 | There is a silence. Four seconds. All over the city people are looking at a box. "There," says Ismet. He puts the flag up to half. "For you it will always be half. You were in it, you know. You came in at the second act and shut the door quietly."
> "Which one was I?" | 5 | "The stranger," says Ismet. "In part two. With the interesting hands." He puts the flag up to half. "Half fare for the cast. It is in the contract. I wrote it."
@ minna | Minna Vole | 73 | dusk,night,day | crime,ship,shares | crime_pay 4 3 | bell | scarf #46525F #26344C #5A3A24
= Will take anything anywhere. The boot has a lining, and the lining has a lining.
+ She gives you the name of somebody who pays properly. Crimes pay 4% more for 3 hours.
~ ask | -2 | "Why?" says Minna Vole.
~ ask | -1 | "I drive a cab," says Minna. She lets that settle. "It says so on the side."
~ joke | 2 | "Ha," says Minna. She puts it away somewhere, to sell.
~ joke | 1 | Her shoulders move. It may have been the road.
~ hush | 4 | She looks at you twice, and is satisfied. "You would do," says Minna Vole. She does not say for what.
~ hush | 3 | Nobody speaks. Something in the boot shifts, and neither of you hears it.
~ push | 1 | "Extra," says Minna, and takes you through somebody's yard, and somebody's washing.
~ push | 1 | "I know a way," she says. It has a gate in it. She has the key to the gate.
" first | "Seat on the left," says the driver, before you have sat. "Not that one. There is something in that one." It is some time before she says, "Vole. If anybody asks, I had a beard."
" any | "If a man comes up at the lights and says the word herring," says Minna, "you are my niece."
" any | "It is a good lock, that," says Minna, going by a bank. "It is wasted on them."
" rain | "Nobody searches you in the rain," says Minna Vole fondly.
" fog | "I have waited all month for this," says Minna. She turns off the lights.
" day | "I do not like the daytime," says Minna. "It is like working in a shop window."
" hot | "You have brought company," says Minna Vole, with a look in the mirror. "Next time, wipe your feet."
! "You did not get this from me," says Minna.
! Minna says it to the wing mirror.
# The parcel
Something on the back shelf is ticking. "That is only a clock," says Minna Vole. Then she says, "I expect." It has brown paper on it and an address you cannot read. "Eight months I have had that. I was paid to deliver it, and there is nobody there."
> "Then open it" | 0 | "You do not open them," says Minna. "There are eleven rules, and it is the first nine."
> Do not ask about it | 5 | A mile later, unasked, she says, "It is a child's writing. On the label." You have the feeling that you have passed something.
# No such street
"Bellweather Row," says Minna. "There is no such place. I had the lad Appley smell for it. [1a:You wanted to open it. I thought about that.] I asked at the post office, and the man said there used to be. It is under the reservoir."
> "They sent a clock to a drowned street" | 3 | "Somebody did," says Minna. "Somebody paid in pennies."
> "Then keep it" | -2 | "I have never kept anything that I was carrying," says Minna Vole. "Taken, yes. Not kept."
> Say nothing | 4 | "No," says Minna. "That is what I thought."
# The other end
"So I went back to who gave it me," says Minna. "You are not to do that, either. It is a home. For old ones, up at Aldervane. She is ninety. She writes like that because of her hands. She was born in Bellweather Row, and she gets the days mixed up. She had sent it to her mum."
> "What did you tell her?" | 4 | "That it had got there," says Minna Vole. "That her mum was ever so pleased." She changes gear as if it had wronged her.
> "And the pennies?" | 3 | "There is a tin by her bed," says Minna. "I put them back. If you tell anybody that I will have you drowned."
# Another one
There are three parcels on the shelf. "She was so happy that she sent some more," says Minna Vole, in the voice of a woman who has been robbed by an expert. "A scarf. A cake. This one is a letter. I am up there every Sunday. I am telling her what the weather is like in a street that has got fish in it."
> "What is it like?" | 4 | "Lovely," says Minna shortly. "The Pargeters have painted their door."
> "Tell her the truth" | -1 | "I have told the truth twice," says Minna. "Somebody went to prison both times."
> "Can I send something?" | 5 | She does not answer for a street. Then she passes you a pencil over her shoulder. "Block capitals," says Minna Vole. "Say that you are from number six."
# The reservoir
"It is the dry year," says Minna. "The water is down. I went and had a look." Her boots are white with mud. "You can see the tops. You can see the chapel, and a lamp post. So I took my shoes off." [4c:"You are at number six. It has a good step."] "I put the clock on the wall of number four. Where it was sent. It was still going."
> "Eight months, and delivered" | 5 | "I have never lost one," says Minna Vole. She sniffs. "It is this mud. It gets in your eyes."
> "What will you tell her on Sunday?" | 4 | "That for once," says Minna, "I have some news."
# Sunday
The shelf is empty. "She went in the night," says Minna Vole. "Thursday. No fuss. She had a letter in her hand, and it was one of mine. [2b:You said that I should keep it. The clock.] I did the Pargeters' door in that one." She drives very well, all the way. "The matron gave me the tin. There was a label on it. My name, and Bellweather Row."
> "That is your address, then" | 6 | "Number five," says Minna. "There was one going." She pulls half the flag down, and does not look round. "Half, to neighbours. Do not make anything of it."
> Say nothing, and leave the flag alone | 6 | She pulls half the flag down herself. "Half," says Minna Vole. "For good. You always did know when to shut up."
@ lumb | Mr Lumb | 6 | dawn,day,dusk,night | wanted,shares,heap | fight_guard 3 4 | leaf | bowler #1F1E24 #26252C #8F8B84
= Does not speak. Has a pad of paper on the wheel, and beautiful handwriting.
+ He draws you a man's stance, and an arrow. Defence in fights: +3% for 4 hours.
~ ask | 0 | He considers it for two streets, and writes: YES.
~ ask | 1 | He writes: THIRTY YEARS. Then, at the lights: AND YOURSELF?
~ joke | 3 | The shoulders in front of you shake without a sound. He writes: AGAIN.
~ joke | 3 | He writes HA, tears it off, and passes it back to you. You may keep it.
~ hush | 5 | It is the most peaceful half mile in the city. He raises his hat to it.
~ hush | 4 | Rain or no rain, there is only the tyres. When you look up he is holding a note: THANK YOU.
~ push | -3 | He writes for a long time. It says: NO.
~ push | -2 | He holds up a hand, flat, like a man calming a horse. You are the horse.
" first | The driver does not turn round. He holds up a pad. It says: LUMB. GOOD DAY. He turns over a page: WHERE TO, and has already drawn a small neat box round it.
" any | He holds up: THE LAST GENTLEMAN SANG.
" any | He holds up: DO YOU KNOW YOU HUM? You did not.
" rain | He has drawn a duck, in a hat, and written nothing.
" snow | He has stopped, in the middle of the street, to look at it. After a while he drives on.
" fog | He holds up: I AM ALSO UNABLE TO SEE THIS.
" night | He holds up: IT IS BETTER WHEN THEY ARE ASLEEP. You think that he means the city.
" hot | He holds up: DUCK. It is a moment before you see that it is not the drawing this time.
! Mr Lumb is already writing.
! Mr Lumb passes a note back over his shoulder, folded twice.
# The pad
There are shoeboxes along the back shelf, with dates on them. Every note that he has ever held up is in there, in order. He sees you looking. He holds up: ONE SHOULD KEEP WHAT ONE HAS SAID.
> Ask whether he can speak | 1 | He writes: I COULD. He underlines it, thinks, and crosses out the line.
> Ask to read one | 4 | He nods. It is eleven years old. It says: MADAM, YOUR HAT IS ON FIRE.
> Close the lid for him | 5 | He looks at you in the mirror for a whole street. He writes: MOST PEOPLE LOOK FOR THEMSELVES.
# The first box
He has moved a box to the front. It is older than the others and there is only one note in it. He does not hold it up. He holds up another: I USED TO READ THE NEWS. Then: ON THE WIRELESS. Then: YOU WOULD KNOW THE VOICE.
> "I would like to hear it" | 1 | He shakes his head, and is sorry about it. YOU HAVE, he writes. EVERYBODY HAS.
> "What made you stop?" | 3 | He drives past three turnings that would have done. He writes: ONE BULLETIN.
> Wait | 5 | At the end of the bridge he holds up: THANK YOU. PERHAPS NEXT TIME.
# One bulletin
He has written it out beforehand. It is a full page, and he passes it back and drives while you read. THERE WAS A SHIP. THEY GAVE ME THE LIST OF THE LOST. I READ IT OUT. A HUNDRED AND TWELVE NAMES. I READ IT WELL. IT WAS THE WRONG LIST. THOSE WERE THE ONES WHO HAD BEEN SAVED.
> "It was not your mistake" | 2 | He nods. He writes: IT WAS MY VOICE.
> "How long, before they knew?" | 3 | FOUR HOURS. He turns the page. SOME PEOPLE DID THINGS, IN THE FOUR HOURS.
> Give it back without a word | 4 | He folds it along the folds it has. He touches his hat to you, and you see that his hand is not quite steady.
# The hundred and twelve
The boxes have been moved. There is a list on the dash, ruled in red, with ticks. I DROVE A CAB, he holds up, BECAUSE THEN ONE MEETS PEOPLE. Every tick is somebody on the list. He has been finding them. He has been driving them home, for nothing, without telling them why. There are a hundred and eleven ticks.
> "Who is left?" | 5 | He points. It says: E. LUMB. He watches the road. MY BROTHER, he writes. HE HEARD ME READ IT.
> "Do they know who you are?" | 3 | ONE DID, he writes. HE SAID IT WAS THE BEST NEWS HE EVER HAD. TO BE DEAD, AND NOT. HE SAID HE NEVER MISSED A PUDDING AFTER IT.
# E. Lumb
He has been given an address. You can tell because he has driven you past it. It is a barber's. In the window, with his back to you, there is a man with the same shoulders. Mr Lumb holds up: HE THINKS I THOUGHT HE WAS DEAD, AND READ IT OUT AS IF IT WERE THE WEATHER.
> "Did you see his name coming?" | 5 | He nods. He writes, and it takes him two goes: I READ IT WELL. SO THAT IT WOULD BE DONE PROPERLY. IT WAS ALL I COULD DO FOR HIM.
> "Then tell him so" | 4 | He holds up the pad, and it is blank, and he goes on holding it up, until you see that he is showing you the difficulty.
> "Go in and have a shave" | 3 | He feels his chin. For the first time since you have known him he looks as though he might be about to say something.
# The weather
The pad is in the glove box. Mr Lumb looks at the road, and you look at the back of his neck, which has been shaved, and very well. "It will be fine," says the best voice you have ever heard, "in the west. With some cloud, later, along the coast." He clears his throat. "I thought that I had better start," he says, "with something small."
> "Where have I heard you before?" | 6 | "Nowhere," says Mr Lumb. "That was another fellow." He reaches over and sets the flag at half. "For you," he says, and it is like being given a medal.
> Shut your eyes and listen | 6 | He does the whole coast, port by port, all the way to Zero Halt, and there are no names in it at all. The flag is at half. It will always be at half.
TXT;
