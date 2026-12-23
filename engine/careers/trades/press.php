<?php
/** LMCodes: newspapers, for the Evening Courier. docks.php explains the parts of this file. */
return [
'first' => ["{pal} gives you a pencil, a tram ticket and a pie, in that order, and says that you will need all three. There is an old man downstairs with a story about a goose. She says there are three ways to get a story, and that easy is not the same as wrong.", [
    ["Easy: let him talk, and write it down", 'IQ', "It is a wonderful goose. It is on page five by four o'clock, with your comma in it.", "It takes two hours. The goose is not in it until the end. {pal} says that it is always like that.", 'pal+3'],
    ["Fair: ask him what happened first", 'IQ', "He thinks. He says that nobody has asked him that. You have the whole goose in ten lines.", "What happened first was the war. You get to the goose by supper, and you have eaten the pie.", 'pal+4'],
    ["Bold: go and find the goose", 'agility', "It is on a roof, in a hat, exactly as he said. {rival} has been here for a year and has never had a goose.", "You find the goose. It has read things about itself before, and comes at you.", 'pal+5 rival-1']], 'pal'],
'happens' => [
    ["The Mayor has died. He has rung up to say that he has not. The page is already on the machine.", [
        ["Put in the word nearly", 'IQ', "Mayor nearly dies. It is true of everybody, and he is delighted with it.", "Nearly Mayor dies. There is a man of whom that is true, and he has a brother."],
        ["Stop the machine", 'strength', "You put your weight on the wheel. It stops on the second letter of late.", "You put your weight on the wheel. For a moment you are on the front page."],
        ["Ask him if he is sure", 'guard', "There is a long pause on the line. He says that he has not been feeling very well, now that you mention it.", "He asks for your name. He asks how it is spelt, and he spells it slowly, to somebody else in the room."]]],
    ["A lady writes in every day to say that her neighbour is a spy. Today the neighbour has written in to say that she is one too.", [
        ["Print them side by side", 'IQ', "By evening they are having tea. By the end of the week they are engaged to the same colonel.", "Side by side it reads like a code. Two embassies ring up."],
        ["Go and see the street", 'agility', "There are eleven houses on it, and nine wireless masts.", "They are both at their windows, and now it is you that they write in about."],
        ["Answer both, kindly", 'guard', "You say that every street needs one. They stop. You find that you miss it.", "They were lonely. Now there are four letters a day."]]],
    ["The photographer has fainted at a wedding, and you are holding the camera.", [
        ["Take the cake", 'agility', "It is a very good picture of the cake. The bride's mother orders thirty.", "It is a very good picture of the cake. It is the only one of the wedding."],
        ["Point it at whoever is crying", 'IQ', "It is the best man. It tells the whole story, and people talk of it for a month.", "It is the best man. It tells the whole story, and the groom takes the paper."],
        ["Ask everybody to hold still", 'guard', "Two hundred people hold still for you. You could hear the light.", "They hold still. The horse does not."]]],
    ["The type has been dropped. The whole of page three is on the floor, in the form of letters.", [
        ["Put it back, one by one", 'labour', "Six hundred and four. {old} finds the last one, a comma, in your turn-up.", "You put it back. It is now a poem, and it is about the Minister of Fish."],
        ["Print it from memory", 'IQ', "You had read it twice. It comes out shorter and better.", "You had read it once. It is a recipe, by the end."],
        ["Shovel it in and leave a prize for the solution", 'guard', "Four thousand people send in answers. One of them is what it said.", "Four thousand people send in answers. The best one is about {boss}."]]],
    ["A man comes in to confess to a murder. He has brought his own chair.", [
        ["Ask which one", 'IQ', "He had not thought that there would be a choice. He goes home to look through the back numbers.", "He asks what you have."],
        ["Take it all down", 'labour', "Eleven pages. On the tenth there is a detail that nobody has ever printed. You stop writing, and look at him.", "Eleven pages. He would like them read back, with more feeling."],
        ["Lock the door and send for the sergeant", 'guard', "The sergeant knows him. The sergeant has the chair's twin at the station.", "The sergeant is out, looking for you. Somebody has confessed that you did it."]]],
    ["A headline has to fit in eleven letters. The story is that the bridge is falling down.", [
        ["BRIDGE DOWN", 'IQ', "Ten, and a space to breathe in. {pal} kisses the top of your head.", "It is not down yet. It holds a press conference."],
        ["RIVER RISES", 'guard', "Nobody can say that it is wrong. People come to see, and cross by the ferry.", "The river sends in a correction, through its lawyer. It belongs to somebody."],
        ["MIND THE GAP", 'agility', "Eleven, if you squeeze it, and you squeeze it. It is on teacups within the week.", "You count again when it is printed. It ends in GA."]]],
    ["A parrot has inherited a house, and there are nine relations in the hall who would like to be quoted.", [
        ["Interview the parrot", 'IQ', "It says one thing, again and again. It is the name of the nephew. The police are grateful.", "It asks you who is a pretty boy. You put that you declined to comment."],
        ["Interview all nine", 'labour', "Nine cups of tea, nine stories, and only one of them has a will in it.", "Nine cups of tea. You have to leave before the ninth."],
        ["Go up and look for the other will", 'agility', "It is under the cage. It has been read, and marked, by something with a beak.", "You find it. So has the parrot, and it is still hungry."]]],
    ["The boy who sells the paper on the bridge has lost his voice.", [
        ["Sell them for him", 'guard', "You stand on a box and shout. You find out what the paper sounds like out loud. It needs shorter words.", "You stand on a box and shout. People cross the road to be on the other side of it."],
        ["Write the headline on his back", 'IQ', "He walks up and down. He has sold out by six, and there is a queue to read him.", "It is a cold day, and he puts his coat on."],
        ["Take the lot round by bicycle", 'agility', "Nine hundred doors. You know every dog by name now, and three of them by tooth.", "Nine hundred doors. You are on the four hundredth, and it is tomorrow."]]],
    ["The weather is written by {old}, who looks at his knee. The knee says snow. It is June.", [
        ["Print the knee", 'guard', "It snows. It snows for eleven minutes, on one street, and he walks up and down it with his hat off.", "It is June. Forty people have come to work in furs, and they have come here."],
        ["Print June", 'IQ', "Fine and dry. He does not speak to you, and limps past very slowly, in the sun.", "You print June. You are writing the correction with gloves on."],
        ["Print both", 'IQ', "Fine, knees permitting. It becomes the most trusted line in the paper.", "The farmers send a delegation."]]],
    ["You have been sent to review a play. The seat is behind a pillar.", [
        ["Review the pillar", 'IQ', "You call it the strongest thing on the stage. It is quoted on the posters.", "The pillar's architect is in the house, and would like a word."],
        ["Ask the lady beside you what is happening", 'guard', "She tells you. She is better than the play. She has a column now, on Fridays.", "She tells you. She is asked to leave, and says that she is with you."],
        ["Climb up beside the lamps", 'agility', "From up there you can see that the dead man is asleep. It is the best line in the piece.", "You are given a round of applause, and a bill for the curtain."]]],
    ["Two readers have been matched through the lonely hearts, and are both in the front office, and it is not going well.", [
        ["Swap them with the next two", 'IQ', "By four o'clock everybody has gone off with somebody, and you have a waiting list.", "The next two were happy until they met you."],
        ["Shut them in the lift", 'strength', "It is a slow lift. They come out holding hands and the lift boy.", "It is a slow lift. Both of them write to the paper about it."],
        ["Read them their own letters", 'guard', "You read them out. They had both lied about the same things. They begin to laugh.", "You read them out. You had not noticed that they were both from {thief}."]]],
    ["The ink has not come. There is an edition at five, and eleven gallons of beetroot soup in the canteen.", [
        ["Print it in soup", 'labour', "It is the reddest front page there has ever been. They think that there is a revolution, and it sells like one.", "It is beautiful. Then the dogs come."],
        ["Borrow some from the other paper", 'IQ', "They lend it for a price: one word, on page one. You let them choose it, and they choose sorry.", "They lend you ink. It is the sort that fades by evening."],
        ["Press harder", 'strength', "The last of the barrel, and all of your back. The blind institute writes in to say thank you.", "You press harder. It goes through to the table, which is now the edition."]]],
    ["A politician would like you to print exactly what he said. He would then like to deny it.", [
        ["Print it exactly", 'IQ', "Every er and every um. He has never been so well understood. He resigns on the Friday.", "Every er and every um. He sounds human, and goes up in the polls."],
        ["Print the denial first", 'guard', "He denies it on Monday. On Tuesday everybody wants to know what it was.", "He denies the denial, and you have lost count."],
        ["Ask him to say it again, slower", 'guard', "He begins to hear it himself. He stops, and asks if you have a match, for the page.", "He says it slower. It takes until eight, and it is worse."]]],
    ["The crossword has the same answer eleven times and the answer is HELP.", [
        ["Go and see who sets it", 'agility', "He has been locked in the attic since Tuesday, with a bucket and a dictionary. He is very polite about it.", "You are in the attic now too. The door does that."],
        ["Print it and add a clue", 'IQ', "Twelve down: which floor? The reply comes in the post, by return, from upstairs.", "Nine hundred readers turn up to help. None of them can spell it."],
        ["Take the door down", 'strength', "It had been painted shut. He blinks, says thank you in nine letters, and goes home.", "It is the wrong door. It is {boss}'s bath."]]],
    ["Somebody has sent in a story so good that it cannot be true. {boss} wants it on page one, if it is.", [
        ["Ring everybody in it", 'labour', "Fourteen calls. The fourteenth cries and says yes. It is true, all of it.", "Fourteen calls. They have all rung each other by the ninth."],
        ["Look for the thing that is wrong", 'IQ', "The tide. It could not have been in. You put it gently in the drawer, with the others.", "You find the thing that is wrong. It is you: it was a leap year."],
        ["Put it on page one with a question mark", 'guard', "It is the most expensive question mark in the history of the paper, and it is worth it.", "The question mark falls off in the machine."]]],
    ["You have been given the letters page. There is one letter, it is from a child, and she would like to know if we die.", [
        ["Answer it", 'guard', "It takes all afternoon, and it is four lines long. People cut it out. You see it on a wall, years later.", "It takes all afternoon. You find that you do not know, and say so, and {boss} takes out the last line."],
        ["Ask {old}", 'IQ', "He takes off his glasses. He says: tell her yes, but that there is an awful lot of Tuesday first.", "He takes off his glasses, and is no use to anybody until six.", 'old+4'],
        ["Take her some of the answer in person", 'agility', "She has a cat, a dead one, and a spade. You say a few words. She says that they were quite good.", "She meant frogs. She has a list."]]],
],
'forks' => [
    'a' => ['name' => 'Crime desk', 'line' => 'Wet streets, bad telephones, and people who were never there.', 'perk' => ['crime_success', 1, 'on the chance of a crime'], 'happens' => [
        ["The body has got up and left. There is a chalk line on the pavement, and a sergeant who would like it not to be in the paper.", [
            ["Follow the chalk", 'agility', "It is on his shoes. Four streets, two bars, and there he is, reading about himself in the early edition.", "Four streets, and then it rains."],
            ["Ask the sergeant how tall it was", 'IQ', "He tells you, to be rid of you. It is exactly the height of his brother in law.", "He looks at you, and at the line, and asks you to lie down in it for a moment."],
            ["Lie down in the outline", 'guard', "From down there you can see the window that he fell from, and who is looking out of it.", "The photographer arrives. It is on page one, and your mother rings."]]],
        ["Somebody has rung to say that there will be a robbery at noon. It is five to. They would like the good photographer.", [
            ["Send the good one, and go yourself", 'agility', "You are across the road when it happens. They wave. It is a beautiful piece of work.", "You are across the road. It is happening at the paper."],
            ["Ring the bank", 'guard', "The bank says that it is not true. They say it with their hands up; you can hear it.", "The bank says how kind. It puts its hands up five minutes early, and is laughed at."],
            ["Ask what they want it to say", 'IQ', "They have drafted something. It is not bad. You take out two adjectives, and learn a great deal.", "They want it to say that you were in on it."]]],
        ["You have been given an envelope that proves it. You have not opened it yet, and there are two men on the stairs.", [
            ["Post it to yourself", 'IQ', "It goes down the chute as they come in. It comes back on Thursday with a stamp on it, and a verdict.", "It goes down the chute. It is Friday, and there is no post until you are dead."],
            ["Give it to the cat", 'agility', "In at the collar, out by the window. They search everybody but the cat.", "The cat gives it to them."],
            ["Read it to them", 'guard', "You read it to them, in a clear voice, and it has them in it. They sit down. They had not known what they were for.", "You read it to them. They help you with one of the names."]]],
        ["A gangster would like it known that he is taller than you wrote.", [
            ["Measure him", 'guard', "Against the door, with a pencil. He takes his shoes off. He is not, but he likes how you did it.", "Against the door, with a pencil. He asks if you would like to be measured."],
            ["Print that he was sitting down", 'IQ', "A correction, two lines. He has it framed, and sends a ham.", "Now there are four of them who say that they were sitting down."],
            ["Say that it was {rival}'s piece", 'IQ', "He thinks about it. He says {rival} looks like somebody who would.", "{rival} is behind you. So is his tape measure.", 'rival-4']]],
    ]],
    'b' => ['name' => 'Society page', 'line' => 'Who was there, who was not asked, and what they wore while not saying so.', 'perk' => ['heist_pay', 2, 'more from heists'], 'happens' => [
        ["Two duchesses have come in the same dress. It is your job to say something about it by six.", [
            ["Say that it is a fashion", 'IQ', "By Saturday there are forty of them. Both ladies have sent you a pineapple.", "By Saturday there are forty of them, and both ladies are at home with the curtains drawn."],
            ["Describe their shoes", 'guard', "Eleven lines about shoes. Everybody knows what you mean, and nobody can point to it.", "One of them had none on."],
            ["Spill something on one of them", 'agility', "A little claret, a great deal of apology. She changes into green, and thanks you with one eyebrow.", "It is the wrong one. It is the dress of the hostess, and she is in it."]]],
        ["You are not on the list for the ball of the year. You have your notebook and somebody else's trousers.", [
            ["Go in with the orchestra", 'agility', "You are given a triangle. You play it once, at the right moment, and write down everything.", "You are given a solo."],
            ["Say that you are the cousin", 'guard', "Every family has one. An uncle weeps on you, and tells you about the diamonds.", "The cousin is dead. They had been about to announce it."],
            ["Wait by the coats", 'IQ', "Everybody says what they thought of it while they are putting their arms in. You never needed the ball.", "{thief} is there before you. You cannot both have the good corner."]]],
        ["Lord Pell would like his engagement announced. So would she, and it is not to him.", [
            ["Announce both", 'IQ', "Side by side, no comment. By lunch they have found out, and there are only two people in it, and they are the right two.", "Side by side. He reads as far as his own, and orders the flowers."],
            ["Lose his", 'guard', "It is a very small piece of paper. He says years later that you saved his life.", "He sends another, by hand, on a horse."],
            ["Take her a warning, over the wall", 'agility', "She is packing. She gives you the ring to give him, and one line, and you print the line.", "There are dogs. There is a very good picture of you, going back over."]]],
        ["The hostess has had a death at dinner, and would like you to have left before the fish.", [
            ["Agree that you had", 'guard', "You left before the fish. You were not there when he said the name. She understands you perfectly, and you dine there for years.", "You left before the fish. The police ask who can vouch for that."],
            ["Ask what the fish was", 'IQ', "Turbot. He was allergic to it. Everybody at that table knew, except for the cook.", "It was the fish."],
            ["Stay, and look at the plates", 'agility', "His has been turned round. It is an inch. You draw a little plan of it, on your cuff.", "You look at the plates. Somebody is looking at you looking."]]],
    ]],
],
'pieces' => [
    ['A front page', "One story, all yours, and nobody has been able to find anything wrong with it."],
    ['The dull file', "Eight months of council minutes, read to the end. Somebody had to. There is something in there."],
    ['A map of who talks', "Every barber, porter and maid who will ring this desk before the police."],
],
'story' => ['name' => 'The page that is not printed',
    'before' => ['a' => "They say that {who} stood by the machine until {boss} started it with both hands. You can print anything here now, if you can prove it.", 'b' => "{who} gave a pencil to {kid}, and she runs the desk with it still behind her ear. She is not easily lied to, but people try.", 'c' => "Since {who}'s time it is {rival} who says what goes in. The paper is much better written. It is just that it stops, sometimes, in the middle."],
    'lead' => ['a' => "{boss} has started to sleep at the office, with the lamp on.", 'b' => "{kid} has stopped making the tea. Nobody has liked to ask her.", 'c' => "{rival} has had a drink with somebody, and has come back with a new hat."],
    'parts' => [
        ["Every night {boss} takes one page out before it goes down to the machine, reads it alone, and burns it in the bin. Tonight the bin has gone out, and half the page is still there.", [
            ["Put a match to it", 'guard', "You put a match to it. {boss} is in the doorway, and has been, and says thank you in a voice like paper.", "It will not catch. {boss} comes back for a scarf, and finds you on your knees.", '@a'],
            ["Read it", 'IQ', "It is a list of names and there is a price by each. {rival} looks over your shoulder and says: well, well. He says it quite softly.", "The middle is burnt out of it. {rival} has the middle. He had it already.", '@c'],
            ["Show {kid}, who is there with the tea", 'guard', "She reads it upside down, faster than you. She says that it is the hospital, and that her aunt was in it.", "She drops the tray. It is the hospital, she says, and that is all that she will say.", '@b kid+4']], 'kid'],
        ["It is about the hospital across the river. People go in there for small things and do not come out, and somebody sells what they leave. {boss} has had the story for a year. {boss} says that it is not ready.", [
            ["Offer to make it ready", 'labour', "You are given a drawer, a key and a look. It is a very full drawer.", "You are told that it is not ready, a little louder.", '@a'],
            ["Ask {old} what he knows", 'IQ', "He knows eleven of the names. He set their notices. He says he did think that it was a lot of hernias.", "He says that he only sets it. He says it again, on the stairs, without being asked.", '@b old+3'],
            ["Ask who has told {boss} to wait", 'guard', "{rival} says, for the price of a lunch, that there is a man on the board. Of the hospital, you ask. Of both, he says.", "{rival} eats the lunch.", '@c rival+3']], 'old'],
        ["{thief} has sold something, and will not say what. There is a car outside that has not moved for two days, and it moves when you do.", [
            ["Walk slowly, and wave", 'guard', "By the third day the driver waves back. By the fifth he looks ashamed.", "You wave. He writes that down.", '@a'],
            ["Ask {thief} straight out", 'guard', "Your address. That is all, she says, and gives you half of the money. You are not sure that this helps, and it does.", "She says what car.", '@c thief+3'],
            ["Send {kid} round the back with your notes", 'agility', "In a teapot. They search you twice. They hold the door for her.", "In a teapot. Somebody pours it.", '@b kid+5']], 'thief'],
        ["You have found somebody who came out: a night nurse, with a book of her own. She will give it to you. She will be dead by the time that you print it, she says, and she is quite cheerful about it.", [
            ["Take the book and hide her", 'agility', "She goes up into the attic with the crossword man. They get on. The book goes to {boss}, who reads it standing up.", "You hide her. She goes home for her cat.", '@a'],
            ["Leave the book with her, and copy it", 'labour', "It takes you and {kid} two nights. There are two hundred and six. {kid} does the names, and will not let you help.", "You have got to the hundredth when the candle does. It is enough. It ought not to be.", '@b kid+4'],
            ["Ask what it is worth to the other side", 'IQ', "{rival} finds out for you. It is worth so much that neither of you says anything for the length of a cigarette.", "{rival} finds out. You see that he has not told you all of it.", '@c rival+4']], 'kid'],
        ["The board has written. It is a short letter. It regrets that the paper has lost its way, and would be glad to help it to find another. {lead}", [
            ["Pin it on the wall", 'guard', "By noon there are forty names under it. {boss} stands there and counts them, and goes back in, and shuts the door, and you hear typing.", "By noon somebody has taken it down, and written in the space: careful.", '@a'],
            ["Read it to {kid} and ask her what she would do", 'IQ', "She says: print it. You say that it is a letter. She says yes, and it is a very good one.", "She says that she would like to go home now, please. In the morning she has come back.", '@b'],
            ["Have {rival} draft a nice reply", 'IQ', "It is a masterpiece. It promises everything. They ask who wrote it.", "It is a masterpiece. He has signed it.", '@c rival+4']], 'rival'],
        ["There has been a fire. It was only in one drawer. {old} put it out with his hat, and his hands are in bandages, and he would like to go on with the page.", [
            ["Set it for him", 'agility', "He tells you each letter, and you find it. It is slow. It is the best hour that you have ever spent here.", "He tells you each letter. You keep finding the wrong b. He shuts his eyes and points.", '@b old+7'],
            ["Go to {boss}, and say that it is time", 'guard', "{boss} is looking at the drawer. It was empty. The drawer that they burned was the wrong one. There is a small smile, the first ever recorded.", "{boss} says that it was an accident. There is a silence, in which you both look at {old}'s hat.", '@a old+3'],
            ["Find out who had the key", 'IQ', "There are three. One is on {boss}'s chain, one is in {thief}'s stocking, and {rival} is turning the third one round on his finger, looking at you.", "There are three keys, and one of them is yours.", '@c']], 'old'],
        ["Tomorrow the board will sack {boss}. Everybody knows it. Tonight the paper still belongs to whoever is standing in it.", [
            ["Bring {boss} a coat, a sandwich and the page", 'guard', "It is read through once more, with a pencil. One comma is moved. Then the pencil is put down for good.", "{boss} is asleep at the desk. You put the coat on, over, and wait.", '@a'],
            ["Ask {pal} what she is doing with those chairs", 'strength', "She is putting them against the door. You take the other end of the cupboard. {kid} has gone down to the machine by herself.", "She says that it is for the dusting. She has got the bench up against it, and {old} on the bench.", '@b pal+5'],
            ["Go for a drink with {rival}", 'guard', "He is very reasonable. You could have this desk, he says, and that window. There would only be one page that you did not print.", "He pays. You had not noticed until then that he never pays.", '@c rival+5']], 'pal'],
        ["It is five to midnight, the machine is warm, and the page is lying on the stone with nobody's hand on it. {lead} Somebody has to say yes.", [
            ["Wait for {boss} to say it", 'guard', "There is a minute that you will always remember. Then {boss} takes off the jacket, folds it, and leans on the lever with both hands, and the whole building starts to shake.", "It takes four minutes, not one, and you age in them. Then the building starts to shake.", '@a@a'],
            ["Look at {kid}", 'guard', "She wipes her hands. She says: my aunt was called Rose. Then she pulls the lever, and she has to jump to reach it.", "She looks at you. She says that somebody else should. Nobody else does. She jumps for the lever, and misses, and jumps.", '@b@b kid+6'],
            ["Fold it up, and give it to {rival}", 'guard', "He puts it away inside his coat, on the left. The machine prints the tides. You can hear {pal} going down the stairs, and she does not stop at the bottom.", "He puts it away. He says that you did the right thing. He says it twice, and it is the second one that does the harm.", '@c@c rival+6 pal-10']], 'kid'],
    ],
    'ends' => [
        'a' => ['', 'dry', "It takes nine days. On the tenth there is no hospital, no board, and no man on it. {boss} was sacked at eight in the morning, and put back at noon by the people who had come to do the sacking, because there was a crowd in the street and it was reading. The bin has been filled with sand. {boss} still takes a page out every night, and reads it, and then puts it back.", 'Waited four minutes by a machine.'],
        'b' => ['kid', 'strict', "{boss} says that a person ought to know when a paper has become somebody else's, and keeps the name on the glass, the good chair and Thursdays. {kid} has the desk. She has a box to stand on for the lever. The two hundred and six are printed again every year, on the day, with no headline. She did the names herself. {old} says that she has not got one of them wrong.", 'Looked at the person who made the tea.'],
        'c' => ['rival', 'vain', "The board was very pleased. {rival} has the desk, the window and a pen that somebody gave him. It is a handsome paper now, and everybody takes it. {boss} is thanked in a long paragraph, and goes home, and is still here in the mornings by mistake. {kid} went to the other side of the river to be a nurse. Now and then you see the bin alight, through the glass, and it is {rival}, reading.", 'Gave a page to somebody who asked nicely.'],
    ]],
];
