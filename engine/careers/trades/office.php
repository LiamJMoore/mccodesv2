<?php
/** LMCodes: office work, for City Hall and the Ministry. docks.php explains the parts of this file. */
return [
'first' => ["{pal} gives you a desk with three good legs, a stamp, and a biscuit. There is a man at the window with a form. She says that there is an easy way, a fair way and a bold way to do anything here, and that all of them are in triplicate.", [
    ["Easy: say that you will look into it", 'guard', "He is delighted. Nobody has ever said it to him so nicely. It is what everybody says, {pal} tells you, but not like that.", "He says that he will wait. He has brought a cushion.", 'pal+3'],
    ["Fair: read the form", 'IQ', "He wants leave to keep a duck. It is allowed. It always was. You tell him, and he has to sit down.", "It is about a duck. It is eleven pages about a duck, and the last one is missing.", 'pal+5'],
    ["Bold: stamp it", 'strength', "A good loud one. He owns a bridge now, by the look of it, but he only uses it for the duck.", "A good loud one. That was the biscuit.", 'pal+4 kid+1']], 'pal'],
'happens' => [
    ["The clock in the great hall says twenty past nine. It has said it since the last government. There is a petition about it, and a petition against.", [
        ["Put both petitions in one file", 'IQ', "They cancel out. You can hear it happen. Twenty past nine remains the policy.", "They are signed by the same man. He is in the great hall, waiting to see what time it is."],
        ["Climb up and mend it", 'labour', "There is a nest in it. You move the nest an hour forward. At ten o'clock four hundred people look up.", "It strikes. It has nine years to catch up on."],
        ["Hold a vote", 'guard', "It is carried that it should be right twice a day, and that this is more than can be said for the Chamber.", "It is a tie. The clock has the casting vote."]]],
    ["Somebody has applied to be dead. It would help with the rent. His papers are in order, and he has brought them himself.", [
        ["Ask for one more document", 'IQ', "A note from himself, dated after. He goes away to think about it, and it cheers him up.", "He has it with him. It is very moving."],
        ["Offer him missing", 'guard', "Missing pays nearly as well, and you can still go to the pictures. He shakes your hand for a long time.", "He takes missing. Now his landlord is at the window, and so is he, and you must not say so."],
        ["Take him down to the records and show him the other ones", 'agility', "There are ninety thousand drawers. He runs his hand along them. He says that he had not realised there would be a queue.", "He finds a drawer with his name on. It has been filled in."]]],
    ["All of the lifts have been told to go down, and nobody is sure by whom.", [
        ["Issue one to go up", 'guard', "You write it on the good paper. The lifts stop, think about it, and start to rise.", "You write it. It has to go to the top floor to be signed."],
        ["Take the stairs with the post", 'agility', "Nine floors, two at a time. You have delivered the whole building before it has finished complaining.", "Nine floors. You are on the seventh, and it is Thursday."],
        ["Find who told them", 'IQ', "It is a very old order, about coal. You have it struck out, and somewhere far below a man puts down his shovel and goes home.", "It was you. It was the second thing that you stamped."]]],
    ["A deputation has come about the noise. Another has come about the silence. They have been put in the same room.", [
        ["Introduce them", 'guard', "They move into each other's houses. It takes four days, and a cart.", "It is not very loud, and it is not at all quiet, and it goes on until six."],
        ["Give each the other's paper to answer", 'IQ', "They are extremely reasonable, when it is somebody else's. You just collect them up at five.", "They are far better at it than you are. {boss} has offered them your desk."],
        ["Stand between them with a gong", 'strength', "You hit it once. For the first time they agree about something.", "You hit it once. There are now three deputations."]]],
    ["The regulation says that all ladders must be inspected. The inspector is afraid of ladders. He has told only you.", [
        ["Have them brought down flat", 'labour', "Sixty ladders, along the corridor floor. He walks the length of every one of them, with his chin up.", "Sixty ladders, along the corridor floor. {rival} comes round the corner with the tea."],
        ["Go up, and tell him what you see", 'agility', "He writes it down with his eyes shut. You tell him about the roofs, and the sun on them. He asks for another.", "You go up. It was a ladder that wanted inspecting."],
        ["Find him another regulation", 'IQ', "He does doormats now. He is said to be very severe.", "Cellars. He comes back in ten minutes. He has something else to tell you."]]],
    ["A letter has come from the last war. It asks for a reply by return.", [
        ["Reply", 'guard', "You say that we are sorry for the delay, that we won, and that he may come in now. A very old man rings the bell on Monday.", "You reply. It is still being carried by the same man, and he has only just sat down."],
        ["Ask {old}", 'IQ', "He reads it. He gets his hat. He had been wondering, he says, why nobody had called to say it was over.", "He reads it. He says that he will want a rifle.", 'old+4'],
        ["Go and look at the address", 'agility', "It is a lamp post now. You read it out, there, and take your hat off, and a tram stops.", "It is a lamp post now. There is somebody else already there, with a letter."]]],
    ["It is the last day of the year, and there is eleven thousand left. If it is not spent by midnight there will be less next time.", [
        ["Mend something", 'labour', "The school roof. You are up there with them at a quarter to twelve, holding the lamp.", "You mend something. It turns out to be the wrong side of the river, and they are delighted."],
        ["Buy eleven thousand of something", 'IQ', "Pencils. Every child in the city has one. Nobody asks you why until March, and by then they can all write to thank you.", "Hatstands. They come on the second of January."],
        ["Give it to whoever is in the queue", 'guard', "There are nine of them. You fill in the forms afterwards, backwards. It balances, to the penny.", "There were nine. By eight o'clock it had got round, and it is no longer that sort of queue."]]],
    ["Somebody has been answering the telephone as the Minister. He is very good. People have started to ask for him.", [
        ["Let him go on", 'guard', "Three bills are passed. One of them is about soup. The real one asks who has been so sensible.", "He has declared something on Portugal."],
        ["Ask him who he is", 'IQ', "He cleans the windows. He says that somebody had to pick it up. He does Tuesdays now, officially.", "He asks who you are, and it is in just the right voice, and you find that you are standing up."],
        ["Run down all the corridors to see who is talking", 'agility', "Fourth floor, the broom room, with his feet on a bucket. He hands you the receiver. It is for you.", "Everybody is talking. It is a ministry."]]],
    ["A statue has been delivered. It is of the wrong man, and the band has started.", [
        ["Change the plate", 'labour', "Four screws. He looks down on them just as severely as the other one would have.", "Four screws. His widow is in the front row, and so is the other one."],
        ["Leave the sheet on", 'guard', "You say that it is modern. A critic weeps. People come from abroad to not see it.", "You say that it is modern. Then there is a wind."],
        ["Get up there yourself", 'strength', "Forty minutes, one arm out, in plaster dust. A pigeon is convinced.", "Forty minutes. In the thirty-ninth a small boy says that it is breathing."]]],
    ["Two people have been given the same office. They have both hung up a picture, and they are both of the same aunt.", [
        ["Tell them about the aunt", 'guard', "They are brothers, or were until the will. They hang up one of the pictures, and put a chair under it.", "She is not an aunt, it turns out, and she is on her way up."],
        ["Put a wall down the middle", 'labour', "By five o'clock. Each says that he got the window. There is half a window each.", "By five o'clock, and you are on the inside."],
        ["Toss for it", 'agility', "It lands in the inkwell. They agree that it is what she would have wanted.", "You toss for it. It is your office now."]]],
    ["{boss} would like to know how many people work here. {boss} suspects that it is about half.", [
        ["Count the coats", 'IQ', "A hundred and twelve coats, and ninety hats, and one bicycle clip. You put: enough.", "A hundred and twelve. {thief} has been past before you, and it is fewer now."],
        ["Ring the fire bell", 'guard', "Everybody goes out, and you count them back in. There are nine more than there were, and they all seem to know the way.", "Nobody goes out. It takes a form."],
        ["Look in every room", 'agility', "Two hundred rooms. In one there is a man who asks you who won. You tell him, and he starts to pack.", "Two hundred rooms. You open one, and there is a corridor, and it has two hundred rooms."]]],
    ["A woman would like her street put back. It was there in the morning, she says. There is a road on it now.", [
        ["Find the plan", 'IQ', "It has a thumbprint where her street was. Somebody has had jam. You have it put back by order, and so is she.", "It has a thumbprint where her street was, and it is yours."],
        ["Go and stand on it with her", 'guard', "You both stand there. The rollers come up as far as your shoes, and then they turn round.", "You both stand there. They give you each a lamp, and pay you by the hour."],
        ["Pull up the pegs", 'strength', "All forty, in the dark. In the morning the men look at the field for a while, and go to build it somewhere else.", "All forty. In the morning it is the other end of her street that has gone."]]],
    ["The form for complaining about the form has run out.", [
        ["Print more", 'labour', "Nine hundred, by hand. By the time that the ink is dry only four people can remember why.", "Nine hundred. There is a mistake on it, and you have run out of the form for that."],
        ["Take complaints by word of mouth", 'guard', "You just listen. They do not come back. It turns out to have been the listening.", "You just listen. It is dark. They have brought their mothers."],
        ["Abolish the first form", 'IQ', "You draw a line through it. Something shifts, deep down in the building, like a cat turning over.", "You draw a line through it. You need a form for that."]]],
    ["The Mayor's portrait has blinked. There are three witnesses, and one of them is a bishop.", [
        ["Blink back", 'guard', "There is a pause. The picture lets out its breath, and asks if they have gone.", "The bishop sees you do it. He has begun to write that down too."],
        ["Feel along the frame", 'agility', "There is a catch. There is a stair. At the bottom of it there is {thief}, with a lamp and a very good reason.", "There is a catch. The Mayor's own face comes down on you, and it is oak."],
        ["Move the picture to the other wall", 'strength', "Now there is a hole, with two eyes in it, and everybody can ask it for themselves.", "Behind it is another portrait. It is looking at you as well."]]],
    ["Somebody has asked a simple question at the front desk, and the building does not know what to do.", [
        ["Answer it", 'guard', "Yes, you say. There is a silence on eleven floors. He says thank you, and goes out, and it is Tuesday, and the sun is shining.", "You answer it. He would like that in writing."],
        ["Find out who is allowed to", 'IQ', "It is the Second Under-Clerk for Plain Matters. It is an old post, and it has never been abolished. You look it up. It is you.", "Nobody is. There was somebody. It was thought to be a waste."],
        ["Show him the door that he wants", 'agility', "Along, up, through a cupboard, and there. It is what he had wanted to know. He tells you that he has been asking since he was a boy.", "Along, up and through a cupboard. You have to ask him the way back."]]],
    ["You have been left alone with the big seal, and the sealing wax, and a list of things that would be better if they were true.", [
        ["Seal one", 'guard', "You choose the one about free milk. It has been the law for a month before anybody thinks to ask.", "You choose the one about free milk. There is a cow in the hall."],
        ["Put it back in its box and sit on it", 'strength', "{boss} comes in, looks at you, looks at the box, and gives you a key for something.", "It is hot. You had forgotten about the wax."],
        ["Take an impression", 'agility', "In a bar of soap. You never use it. It is nice to know that it is in the bathroom.", "In a bar of soap. Somebody washes, and is now a county."]]],
],
'forks' => [
    'a' => ['name' => 'Records', 'line' => 'Eleven miles of shelf and one lamp. Whoever knows where it is does not need to be anybody.', 'perk' => ['jail_time', 3, 'less time in jail'], 'happens' => [
        ["A judge would like to see a file that says he is a horse thief. He is prepared to wait for it.", [
            ["Bring him the wrong one", 'IQ', "You bring him the horse's. It speaks well of him. He leaves a hat for you, with something in it.", "You bring him the wrong one. It says that he is worse."],
            ["Say how long it might take", 'guard', "You look at the shelves. You say: a lifetime. He asks whose, and you say that it depends. He goes away quite satisfied.", "You say: a lifetime. He sends for a chair."],
            ["Carry up everything about horses", 'strength', "Four hundredweight. He gets as far as Arab, and has a train to catch.", "Four hundredweight. It is on the top."]]],
        ["Something has been eating the letter R.", [
            ["Follow the crumbs", 'agility', "They go behind the boiler. It is a very small, very learned mouse. You move it to X.", "They go behind the boiler. It is not a mouse. It asks for S."],
            ["Copy out what is left", 'labour', "Rab to Ryt, by the lamp, three nights. {old} comes and holds the ink.", "Rab to Ryt. You are being eaten from the other end.", 'old+4'],
            ["Move R to where P was", 'IQ', "It eats P, which is only politicians. Several careers are saved.", "Now nobody can find Q either."]]],
        ["You have found your own file. It is thicker than you would have thought, and the last page is dated tomorrow.", [
            ["Put it back", 'guard', "You put it back. In the morning you do your tie a bit more carefully than you would have done.", "You put it back. You have put it under somebody else."],
            ["Read tomorrow", 'IQ', "It says that you read it. It says that you were quite right to. There is a tick.", "It says: see over. There is no over."],
            ["Write the day after yourself", 'guard', "You do it in the same hand. You give yourself a very nice day, and you have it.", "You do it in the same hand. It is noticed that you had one."]]],
        ["A fire has started in the Ms, and there is one bucket.", [
            ["Pull down the shelf in front of it", 'strength', "All of L goes over with a sound like the sea. It stops there. Nobody had asked for L since the spring.", "All of L goes over. It was load-bearing."],
            ["Save what matters", 'IQ', "Marriages, not Memoranda. You had always known which, it turns out, and you had never said it aloud.", "You save an armful, and are very proud. It is Memoranda."],
            ["Chain of clerks", 'guard', "Forty people who have never spoken pass one bucket from hand to hand. By the end of it there are two engagements.", "Forty people pass one bucket. Each of them initials it."]]],
    ]],
    'b' => ['name' => 'The corridors', 'line' => 'Nothing here is decided in a room. You are the one they fall in beside.', 'perk' => ['heist_pay', 2, 'more from heists'], 'happens' => [
        ["Somebody important has asked you what people are saying. He has asked it in a very empty corridor.", [
            ["Tell him about the soup", 'guard', "People are saying that the soup is off. He writes it down. By Friday it is on, and you are the reason.", "People are saying that the soup is off. It was his wife's idea, the soup."],
            ["Ask what he has heard", 'IQ', "He tells you. He tells you all of it. By the end of the corridor you know everything and he has thanked you.", "He says that he has heard it was you."],
            ["Walk faster", 'agility', "He is out of breath by the statue. It is the exercise that he wanted, he says, really.", "He walks faster too. You are now both running, and people are saying things."]]],
        ["A vote is at four. It is short by two, and you know where two of them are having lunch.", [
            ["Order them pudding", 'IQ', "The heavy one. They are asleep at four, and the thing falls, and the roof stays on the orphanage.", "The heavy one. They wake up. They are on their way, and they are cross."],
            ["Bring them in, one under each arm", 'strength', "They vote. They could not tell you for what. You set them down again, and they have quite enjoyed it.", "They are on the other side. You had not asked."],
            ["Stop the clock", 'agility', "It has only just been mended. It is five to four for twenty minutes, and nobody will ever say so.", "You stop the clock. Everybody stays to see it start."]]],
        ["Two enemies would both like you to carry a note to the other one. Each has told you not to read it.", [
            ["Carry both, and do not read them", 'guard', "In the end you ask. They both said: lunch? You have a table by the window, for life.", "You carry both. You gave them back their own."],
            ["Read them", 'IQ', "One of them has a trap in it, and the other has an apology. You drop the trap in the fountain.", "They are in code. There is a word that comes up a lot, and it is your name."],
            ["Get them in the same lift", 'agility', "Between four and five, with the lever off. By the time it moves they have a party.", "Between four and five, with you in it."]]],
        ["A minister is about to walk into the wrong room. You know what is in it, and there is a brass plate with your name on it if he does not.", [
            ["Cough", 'guard', "He looks up. You look at the door. He looks at the door. He has a very long memory, and he smiles.", "He says that you should do something about that cough. He opens the door."],
            ["Say that it is locked", 'IQ', "He tries it. You have your foot on the other side. He says that nothing works here, and goes to lunch.", "He has the key."],
            ["Change the numbers", 'agility', "One screw. Six becomes nine. {rival} goes into it instead, whistling, and is not seen until Monday.", "One screw. Six becomes nine, and there are now two nines, and he is a methodical man.", 'rival-3']]],
    ]],
],
'pieces' => [
    ['A memorandum', "One page. It says one thing, and there is nothing on it that could be taken out."],
    ['An empty in-tray', "The first since the building opened. People have come from other floors to look at the wood."],
    ['A list of who owes', "Every favour that was ever done from that desk, for whom, and what they said that they would do."],
],
'story' => ['name' => 'The street that is not on the map',
    'before' => ['a' => "{who} left a wet stamp in {old}'s hand, they say, and he has used it on whatever he liked since. He is very fair. It is most unsettling.", 'b' => "{boss} has done the last hour at window one in person since {who} was here, and says that it is the only part of the day that makes any sense.", 'c' => "Since {who} was here {kid} has had the keys. The notices are in ordinary words. It has caused a great deal of trouble, and all of it was somewhere else before."],
    'lead' => ['a' => "{old} has asked for a new nib. He has not asked for anything since the lamps.", 'b' => "{boss} has begun to go home by way of the river, on foot, and to come in with muddy shoes.", 'c' => "{kid} has started a file of her own. It has a ribbon round it, and she will not say what is in it, and everybody has seen."],
    'parts' => [
        ["A letter has come back marked: no such street. You wrote it yourself, to a Mrs Amory, of number nine, Tanner's Rise, about her pension. You have been there. You have had her cake.", [
            ["Send it again", 'guard', "It comes back again. Somebody has underlined no. {kid} is watching you, and says that Mrs Amory comes to window four, on Mondays, and cries.", "It comes back. So does a note, to ask you to stop.", '@c kid+3'],
            ["Look for it on the big map", 'IQ', "There is a river, and there is the wall of the brewery, and between them there is a clean white space the size of your thumb. {old} coughs.", "You look for so long that {old} has to come and get you. He looks where you are looking, and takes his glasses off.", '@a old+3'],
            ["Mention it to {boss}", 'guard', "{boss} says that there has never been a street there. It is said with great kindness, and very fast.", "You are told not to write to people who do not exist. It only encourages them.", '@b']], 'kid'],
        ["Forty-one houses, a school and a pump. They were taken off the map eleven years ago, by one line in one minute, and since then nobody has had to pave it, light it, or send a doctor. They still pay the rates. It goes to a post box.", [
            ["Ask {old} who drew the map", 'guard', "He did. He was told to leave a space, for a legend. He says that he waited eleven years for them to send him the legend.", "He says that he is only the index. He goes on saying it. His pen has stopped.", '@a old+5'],
            ["Watch the post box", 'agility', "{thief} opens it on the Friday. She sees you. She says that she is only paid to carry, and that it is carried upstairs.", "It rains, and it is Friday, and nobody comes. In the morning it has been emptied.", '@b thief+2'],
            ["Go down there with a notebook", 'guard', "They give you a list. It is a very polite one. At the top, before the doctor, they have put: a lamp, if possible.", "They shut the doors. The last person who came with a notebook was the one who took down the sign.", '@c']], 'old'],
        ["{rival} has seen what you have on your desk. He is sorry to say so, he says, but there is a scheme. There will be a good road there in the spring, and people have bought things. He says that a person can be standing in the right place when a road comes.", [
            ["Ask who has bought what", 'IQ', "He shows you. He is proud of it. {boss}'s name is on it, for a very small piece, and you do not think that {boss} has ever read it.", "He says ah. He says that would be telling. He has told it, by the way that he folded the page.", '@b rival+2'],
            ["Ask what happens to the people", 'guard', "What people, he says. {kid} puts down a teacup, so carefully that all of you turn round.", "He laughs. He says that he will tell that one at dinner.", '@c rival-3 kid+3'],
            ["Say that you will think about it, and copy his map", 'agility', "He has the edges right. Even {old} never had the edges so well. He puts it against the window, over his own, and it fits.", "You are caught halfway down the brewery wall. You say that you were admiring it.", '@a rival+3']], 'rival'],
        ["Mrs Amory is at window four, and it is Monday. {kid} has gone round to the other side of the glass, and sat down next to her. That is not allowed. There is a rule about it, and it has a number.", [
            ["Look the rule up", 'IQ', "It says that no officer shall sit with the public, unless in case of fire. You go and light a very small one, in the tray.", "It says what everybody thought that it said. {boss} is on the stairs.", '@c kid+5'],
            ["Bring two more chairs", 'strength', "One for you, and one for {old}, who has come up from the basement by himself. It is his first time on this floor since the lamps.", "They are bolted to the floor. They bring the floor.", '@a old+4'],
            ["Bring {boss} down to see", 'guard', "{boss} stands on the bottom step for quite a long time. She was my teacher, says {boss}, at last. Miss Amory. She made me stand up and read.", "{boss} stops on the landing. {boss} can see quite well from there, and would sooner not come any further.", '@b']], 'kid'],
        ["There is to be an inquiry into whether there ought to be an inquiry. {lead} You are asked for a paper, on one side, by the morning. It is suggested what it might say.", [
            ["Write what is suggested, so well that nobody could believe it", 'IQ', "It says that nobody lives there, in such lovely words that a committee asks to be driven out to see it.", "It is believed. It is thought to be the finest paper of the year.", '@b'],
            ["Write down the forty-one names, and nothing else", 'guard', "One side. {kid} types it. She asks how you would like to begin, and you say: with number one.", "One side. It is sent back, with a query: is this a joke? {kid} writes on it: no.", '@c kid+4'],
            ["Attach the old map", 'labour', "The one from before. {old} has had it all the time. He has had it inside the clock. It is why it stopped.", "It falls to pieces along the folds. {old} has his tweezers with him.", '@a old+5']], 'old'],
        ["{thief} has come to see you, after hours, and has shut the door. The post box money goes to the scheme. The scheme goes to three gentlemen, and one of them signs her pension. She has the receipts. She has always kept receipts. It is a question of what she is, she says, after this.", [
            ["Say that you never saw her", 'guard', "She leaves them on the chair as if she had forgotten them. It is the first time that she has ever left anything anywhere.", "She leaves. She has left one, out of forty. It is a good one.", '@c thief+6'],
            ["Have {old} enter them in the index", 'IQ', "Once a thing is in the index it cannot be burned, because then there is a gap, and he would have to report the gap. He explains this to her. She is enchanted.", "He enters them, in ink. There is a small spelling mistake, and he starts again. She has a tram.", '@a old+3 thief+4'],
            ["Take her to {boss}", 'guard', "She puts them down one by one, like cards. {boss} looks at the last one, which is the small piece, with the signature, and says: I thought that was a raffle.", "{boss} has gone home. She says that she will not be this brave tomorrow, and she is quite right.", '@b thief+3']], 'thief'],
        ["The three gentlemen have come to lunch. They have asked to see the clerk who writes so well. There is trout. There is an envelope beside your fork, and through the window, a long way down, you can see a white space with some smoke coming out of its chimneys.", [
            ["Open the envelope and count it aloud", 'guard', "You take your time. You ask if anybody would like to check it. {rival} has begun to eat with great concentration.", "You count it aloud. They wait. One of them says: and? You had hoped that it would be more awkward for them than that.", '@c'],
            ["Ask them for directions", 'IQ', "You say that you have to call at Tanner's Rise, on the way home. One of them tells you which tram. Then he stops, with his fork in the air. {boss} has written it on the menu.", "Tanner's what, they say. They are very good at it. {boss} is not, and has knocked over the wine.", '@b'],
            ["Give it to {old}, to file", 'agility', "He comes in with his lamp. He takes it with the tongs. He asks each of them how he spells his name.", "He files it. In the morning he cannot say under what, and he has never, never lost anything before. He looks at you very blandly.", '@a old+5']], 'rival'],
        ["The rollers are at the end of Tanner's Rise. It is seven in the morning. {lead} There is a paper that would stop them, and it needs three things: a map, a stamp and somebody to say that they are allowed. You can see all three from here, and nobody has moved.", [
            ["Give {old} the pen", 'guard', "He unrolls the great map, there, on the roller itself. He draws the street. He draws it house by house, and does the pump, and blows on the ink. It exists, he says. It has my name on it. Then he stamps it with his own hand.", "His hand shakes. The first house is a bit crooked. It is crooked in real life, says Mrs Amory, and he does the other forty like an angel.", '@a@a old+7'],
            ["Look at {boss}", 'guard', "{boss} walks out along the middle of the road in those good shoes, and stands in front of it, and reads out the forty-one names, in a voice that somebody taught at a small school with a pump in the yard. A window opens. She says: louder, dear.", "{boss} looks at the roller, and at you, and at the sky. Then a window goes up, and a very old lady says: stand up straight. {boss} does.", '@b@b'],
            ["Let {kid} talk to the driver", 'guard', "She does not have a paper. She asks him where he lives. He tells her. She asks if it is on the map. It gets very quiet, and he reaches down, and turns it off.", "He says that he only drives it. She says: yes, I only stamp them. They look at each other. It takes a good five minutes. Then he turns it off.", '@c@c kid+7']], 'old'],
    ],
    'ends' => [
        'a' => ['old', 'dry', "It cannot be undone, because it is on the map, and there are nine hundred copies of the map, and he is the only one who knows how to change them. {old} has the keys, a new lamp and a window. {boss} has the title and the carpet, and brings him things to look at. He has found eleven other streets. He put them back in one night. {rival} bought a road that goes through a brewery, and has been asked to pave it.", 'Gave the pen to the man who drew the space.'],
        'b' => ['', 'vain', "It is in all the papers: one clerk, one roller, one very good hat. {boss} has been asked for a photograph, and has given out nine. The three gentlemen are away. There is a lamp in Tanner's Rise, and {boss} went to turn it on, and was told by an old lady at the front to take that hand out of that pocket. The keys have not changed hands. But there is a chair by window four now, on the public side, and on Mondays {boss} sits in it.", 'Looked at {boss} until it was too late not to.'],
        'c' => ['kid', 'strict', "She was sent for, to be dismissed. By the time that she had climbed the stairs there were four hundred people in the hall, and they had all brought a form. She has the keys on the ribbon now. {boss} keeps the office with the carpet, and says that it is really a great relief. The first thing that she did was to answer every letter in the building. It took until the summer. They were nearly all asking for the same thing, she says. They wanted to know if anybody was there.", 'Let the junior ask the question.'],
    ]],
];
