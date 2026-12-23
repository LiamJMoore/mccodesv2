<?php
/** LMCodes: door work, for the Blue Door Club. docks.php explains the parts of this file. */
return [
'first' => ["{pal} looks you over and turns your collar down. A gentleman is walking up to the rope as if it were not there. She says: easy, fair or bold, and whichever you pick, stand up straight while you do it.", [
    ["Easy: say good evening and do not move", 'guard', "He says good evening. He finds that he has gone round to the end of the queue.", "He says good evening and goes past you. {pal} has him by the hood.", 'pal+3'],
    ["Fair: ask for his name, and look it up", 'IQ', "He is on the list, under Wednesday. It is Thursday. He is very nice about it.", "He is the list. That is, he wrote it. You have learned what the owner's brother looks like.", 'pal+4'],
    ["Bold: put one hand on his chest", 'strength', "He stops, and so does the street. {rival} takes off his glasses to see better.", "He is a boxer, retired, and very kind about it. He shows you how to fall.", 'pal+4 rival-1']], 'pal'],
'happens' => [
    ["A lady has arrived with a leopard on a string. The rule on the wall says: no dogs.", [
        ["Read the rule again", 'IQ', "It says nothing about leopards. She goes in, and has the best table, and all the others.", "It says no dogs. The leopard takes it personally."],
        ["Ask it to wait in the cloakroom", 'guard', "It lies down on the furs. Nobody loses a coat that night.", "It is waiting in the cloakroom. So is {thief}, on top of the wardrobe."],
        ["Take the string", 'strength', "You and it look at each other. You go for a walk round the square, and both of you are better for it.", "It goes for a walk round the square."]]],
    ["A stag party has lost the groom, and has come to see if you have one.", [
        ["Count the feet in the toilets", 'IQ', "Nine feet. He is the odd one. He had been thinking.", "Eight feet. You have interrupted a business meeting."],
        ["Lend them a waiter until morning", 'guard', "He is a great success. He is very nearly married.", "He is married."],
        ["Search the street", 'agility', "He is on the statue. He comes down for you because you asked him quietly.", "He is on the statue. So, in the end, are you."]]],
    ["A small man in a very big coat wants to go in. There seem to be two of them in there, one above the other.", [
        ["Charge him twice", 'IQ', "There is a discussion in the middle of the coat. It pays.", "The top half says that the bottom half is a member."],
        ["Tickle him where he folds", 'agility', "The lower one laughs. They are twelve and thirteen. You buy them both a lemonade and send them home.", "The coat belongs to one very unusual man."],
        ["Lift him in by the collar", 'strength', "You get the top one. The legs walk on into the club and order a drink.", "It rips, and there are three."]]],
    ["The police would like to come in, for a drink. There are six of them, and there are nine people inside who would mind.", [
        ["Seat them by the kitchen", 'IQ', "The kitchen is loud, the gravy is good, and nine people leave by the front with their hats down.", "The kitchen is where the nine have gone."],
        ["Talk to the sergeant about his feet", 'guard', "Policemen will talk about their feet until dawn. By then the room is clean.", "He says that his feet are fine. He asks after yours, and why they are in the way."],
        ["Say that it is a private funeral", 'guard', "They take off their helmets. The band is quick, and plays something slow.", "They ask whose. You say the first name that you think of, and he is sitting there."]]],
    ["The owner's mother is in the queue. She does not hold with being known.", [
        ["Let her wait, like anybody", 'guard', "Forty minutes, in the rain. She tells her son that you are the only honest thing in the building.", "Forty minutes in the rain. She has a cold, and a son."],
        ["Move the queue instead", 'agility', "You bring the rope round. She finds herself at the front of it, and never knows.", "You bring the rope round. It is round her."],
        ["Give her your chair and your umbrella", 'strength', "You hold it over her at arm's length. She tells you about his birth, all of it.", "There is something very strong in her flask. It is you who has to be helped in."]]],
    ["Two men have come from the brewery to take away the beer. Yesterday two men came from the brewery to bring it.", [
        ["Ask them the name of the horse", 'IQ', "Yesterday's knew it. These look at each other, and then at the street, and then leave by it.", "It is a motor lorry. You have made it all rather awkward."],
        ["Help them carry it, back in", 'strength', "In by the side as fast as it goes out by the front. It takes them an hour to notice.", "You carry it to the lorry, by habit."],
        ["Sit down on the last barrel", 'guard', "They try for a time. It goes home without you and without itself.", "They take the barrel as well. You are in the suburbs by the time they stop."]]],
    ["There is a very drunk poet on the step, and he will not stop.", [
        ["Listen to the end", 'guard', "It is about a door. It is about you. You are not able to speak for a minute.", "It has no end. It has thirty-one parts, and he starts again when he loses his place."],
        ["Give him a harder rhyme", 'IQ', "Orange. He goes off into the night, thinking.", "He has one for orange. It cannot be repeated."],
        ["Carry him to the magistrate's step", 'strength', "The magistrate has him in. They were at school together, and both wept.", "The magistrate is at your club."]]],
    ["The lock of the front door has jammed, with everybody on the wrong side of it: the guests are out, and the thieves are in.", [
        ["Take the door off", 'labour', "Six screws, and you lean it on the wall. The thieves pay to go out by it.", "Six screws. It is a heavy door, and it knows whose side it is on."],
        ["Round by the coal hole", 'agility', "You come up in the middle of them, black as the devil. They leave the bag.", "You are in the coal hole. That is as far as it goes."],
        ["Open it from the shoulder", 'strength', "One go. It is in the paper. The word they use is entrance.", "One go. The lock is unhurt."]]],
    ["A famous singer will only come in if nobody looks at her, and a crowd has come to look at her.", [
        ["Turn everybody to face the wall", 'guard', "Two hundred people face the wall. She has never been so happy.", "Two hundred people face the wall, and there is a mirror on it."],
        ["Bring her in as a delivery", 'labour', "In a crate marked gin. She sings one line from inside it, on the way through.", "In a crate marked gin. {thief} takes it for one."],
        ["Point at somebody else", 'IQ', "You shout a name and point. A dentist from the suburbs has the best night of his life.", "You shout her name and point. It is a habit."]]],
    ["Somebody has put a brick through the lamp again. That is four this week. There is a note round this one, and it is quite well written.", [
        ["Write back", 'IQ', "You throw it back round the same brick. By Friday you are corresponding, and the lamp is left alone.", "You correct the spelling. There is a brick through the other lamp."],
        ["Stand in the dark and wait", 'agility', "At four in the morning you catch an arm, and it is the glazier's.", "At four in the morning you catch the brick."],
        ["Put up a bigger lamp", 'labour', "It lights the street from end to end. He is standing there with his arm back, blinking.", "It takes a bigger brick."]]],
    ["The magician has sawn somebody in half, and the applause has stopped, and he has come to find you.", [
        ["Keep people in their seats", 'guard', "You stand in the aisle and smile until she has put herself together. She was looking for a shoe.", "You stand in the aisle and smile. It makes it a good deal worse."],
        ["Look in the box", 'IQ', "There are two of them, there always were, and they have had a quarrel.", "There are two of them. You had thought it was a trick, and so had he."],
        ["Carry both halves off", 'strength', "One under each arm, to the loudest cheer of the season.", "You get them the wrong way round."]]],
    ["You have been on the door for nine hours and your shoes have stopped being on your side.", [
        ["Stand on the other foot", 'guard', "It is a small thing. {pal} says that she lasted eleven years by it.", "It has been talking to the first one."],
        ["Swap shoes with a guest", 'IQ', "He has had some wine and thinks that it is his idea. Yours are walking home to a very good address.", "He has had some wine. His are two sizes smaller, and he has gone."],
        ["Walk it off, round the block", 'agility', "On the far side of the block you find a man putting a ladder up to your own back window.", "You walk it off. Somebody takes your place, and it is a coat stand, and nobody notices."]]],
    ["A guest says that his wife must not be told that he is here. She is behind him, and has asked you the same thing.", [
        ["Seat them on each side of a pillar", 'IQ', "They dance, by accident, at eleven. They go home together, both of them in disguise.", "The pillar is thinner than you remember."],
        ["Say that you have seen nobody", 'guard', "You say it to them both at once, looking between them. They think about it, and begin to laugh.", "You say it to both of them, by name."],
        ["Have the waiter spill the soup", 'agility', "In the confusion each of them goes out by a different window, very grateful.", "It is hot soup. It is your lap."]]],
    ["The card game upstairs has gone quiet. {old} says that there are two sorts of quiet.", [
        ["Knock and ask if they want sandwiches", 'guard', "Everybody breathes out. Something is put away under the table. They do, in fact, want sandwiches.", "They would like to know who told you to knock."],
        ["Listen at the pipe", 'IQ', "One voice, very calm, counting. You turn off the gas from below, and the lights end it.", "The pipe is hot."],
        ["Walk in and sit down", 'strength', "You take the empty chair and put your hands on the table. It is so odd that they deal you in.", "It was not an empty chair. He had only bent down."]]],
    ["A man from the council has come to count the exits. There are four on the plan. You know of nine.", [
        ["Show him four", 'guard', "You walk him past the other five while admiring his umbrella.", "You show him four. He leaves by a fifth."],
        ["Show him all nine", 'IQ', "He has never seen so many. He gives the club a certificate, and nobody has the heart to ask why.", "He asks what the ninth is for. There is a man coming in by it, with a sack."],
        ["Brick one up while he counts the rest", 'labour', "By the time he comes back it has even got a picture on it.", "By the time that he comes back it has you behind it."]]],
    ["It has started to snow, and there is an old man asleep in the doorway who is not going to wake up tomorrow if he stays there.", [
        ["Bring him in by the boiler", 'strength', "He weighs nothing. He sleeps for eleven hours, and in the morning he has polished all the brass.", "He weighs nothing. He comes round and fights you for his spot, and he fights rather well."],
        ["Give him your coat", 'guard', "You do the night in your shirt. {pal} says nothing, and has knitted you something by Friday.", "You do the night in your shirt, and the week in bed."],
        ["Ask who he was", 'IQ', "He built the place. It takes {old} one look. There is a chair by the fire now, with his name on it.", "He says that he was the king of somewhere. He is annoyed that you smile."]]],
],
'forks' => [
    'a' => ['name' => 'Head of the rope', 'line' => 'The front step, the list and the weather. Nobody is in until you say so.', 'perk' => ['mug_pay', 3, 'more from muggings'], 'happens' => [
        ["There are three hundred people outside and room for forty. It has started to push.", [
            ["Give out numbers", 'IQ', "You write them on the backs of menus. People will stand for hours, if they have a number.", "You run out at sixty. They have begun to print their own."],
            ["Hold the rope", 'strength', "You lean. The front row leans. After ten minutes it is all rather friendly.", "The rope holds. The posts do not."],
            ["Start another queue, going nowhere", 'guard', "Two hundred go and stand in it. Some of them say later that it was the best part of the night.", "It goes somewhere. It goes round, and in by the back."]]],
        ["Two bosses who are at war have come on the same night, and neither will go in second.", [
            ["Open both doors", 'agility', "One hand on each handle, like a swan. They go in at the same moment, bowing.", "One of them sticks."],
            ["Say that the other has asked to wait", 'guard', "You say it to both of them. Each goes in feeling like a king, by a different corridor.", "You say it to both of them, and they compare."],
            ["Ask after their mothers", 'IQ', "They are sisters. Nobody had liked to mention it. There is crying, and a table for ten.", "One of them has shot the other's mother."]]],
        ["The list has been copied. There are four people here tonight called Baron von Klee.", [
            ["Let them settle it", 'guard', "You put them in one room. One of them comes out. He is not a baron, but he is certainly somebody.", "They get on very well. They found a society, and it meets on Thursdays."],
            ["Ask them to sign", 'IQ', "Three of them sign with an X. The fourth asks to borrow your pen, and you keep an eye on it.", "All four sign beautifully. You are a pen short."],
            ["Throw out the three tallest", 'strength', "It is only a feeling. It is the right one, and the small one gives you a cigar.", "It is only a feeling. You have thrown out the baron."]]],
        ["Somebody you threw out last month is back, with friends, and with a photograph of you.", [
            ["Compliment the photograph", 'guard', "It is a good one. He says do you think so. He took it himself. They come in, and pay.", "It was taken from behind. So is this."],
            ["Shut the door and count to a hundred", 'IQ', "It is cold, and friends have trams to catch. At eighty there is only one of him.", "At fifty they come round with the brewery's ladder."],
            ["Go down the steps to them", 'strength', "You take the steps one at a time, slowly, doing up your cuffs. By the bottom step the street is empty.", "You take the steps one at a time, and then several."]]],
    ]],
    'b' => ['name' => 'Walks the floor', 'line' => 'Inside, among the tables, being seen exactly as much as is needed.', 'perk' => ['crime_pay', 2, 'more from crimes'], 'happens' => [
        ["Table six has not paid since Tuesday, and has ordered the lobster.", [
            ["Bring the bill under the lobster", 'IQ', "He lifts the lid. He looks at it for some time. The lobster looks at him. He pays.", "He eats the bill."],
            ["Stand beside the table and admire him", 'guard', "You just stand there. By the pudding he has taken off a ring.", "He asks you to sit down. He is very good company, and now it is two lobsters."],
            ["Turn him upside down", 'strength', "Eleven coins, a watch, a train ticket and somebody's teeth. It nearly covers it.", "Out falls a badge."]]],
        ["Somebody is dealing from their own pack at the corner table, and doing it beautifully.", [
            ["Join in, and lose", 'agility', "You lose three hands and see where the queen lives. Then you ask him to roll up his sleeve.", "You lose three hands. You are quite interested by now, and lose a fourth."],
            ["Change the lamp for a brighter one", 'labour', "The cards turn out to be a slightly different blue. Everybody at the table can see it at once.", "In the good light everybody can see everybody's sleeves. It is not only him."],
            ["Offer him a job", 'IQ', "He starts on Monday. He spots the next one in four minutes.", "He starts on Monday. On Tuesday the piano is gone."]]],
        ["The singer has stopped in the middle of the song, and is looking at a man by the door.", [
            ["Stand between them", 'guard', "She looks at the back of your head instead, and sings the rest of it to that.", "You are standing in the light. They take it for part of the act."],
            ["Take him his hat", 'agility', "He finds it in his hand, and himself on the stairs, and you never said a word.", "He takes the hat. He thinks that it is an invitation to stay for the next one."],
            ["Tell the band to go faster", 'IQ', "She has to run after it, and by the time that she has caught it he has gone.", "The band goes faster. It goes without her."]]],
        ["There is a fire in the kitchen. It is a small one. The room must not know, and must not be told that it must not know.", [
            ["Say that the cook is doing something new", 'IQ', "Eleven people order it.", "Eleven people order it, and it has to be made."],
            ["Beat it out with your jacket", 'strength', "Two minutes. You come out in your shirt, and somebody asks you to dance.", "Two minutes. Now it is a small fire with a jacket."],
            ["Move the tables, one at a time, for a better view", 'guard', "They end up by the doors, delighted. It is out by the second song.", "They end up with a better view of it."]]],
    ]],
],
'pieces' => [
    ['The new list', "Every name that ever came up these steps, what they drink, and who they must not sit beside."],
    ['A quiet month', "Thirty nights with nothing in the paper. It is harder to show than a black eye."],
    ['The back stairs', "Nobody has ever known who uses them. You do now, by name and by hour."],
],
'story' => ['name' => 'The chair at the end of the bar',
    'before' => ['a' => "Since {who}'s time {old} sits down when he likes, and the club has never been so quiet. The chair has been dusted. Nobody sits in it.", 'b' => "{who} let {thief} have the keys. It is a warmer place now, and everybody has the wrong coat. The chair is still there.", 'c' => "They say that {who} threw a man out of that chair, and that {boss} has slept better since. It is a different man that they are afraid of now."],
    'lead' => ['a' => "{old} has begun to come in on his night off.", 'b' => "{thief} has been seen reading the lease.", 'c' => "{boss} has had the locks changed, and has given you one of the keys without saying why."],
    'parts' => [
        ["There is a chair at the end of the bar with nobody in it. The room is so full that people are sitting on the piano. You went to move it, and three waiters shouted at once.", [
            ["Leave it, and ask {old} later", 'guard', "He says that it belongs to Mr Solomon. He says it the way that people say the weather is turning.", "He says that he will tell you when you are older, and he is not joking.", '@a old+4'],
            ["Move it", 'strength', "You put a fat man on it. {boss} sees, and has gone the colour of the tablecloth, and then smiles for the first time in a year.", "You put a fat man on it. He gets up again quite quickly, as if it were hot.", '@c'],
            ["Ask {thief} whose coat hangs behind it", 'IQ', "Nobody's. It has hung there for six years. There is eleven thousand in the lining; she has only ever counted it.", "She says what coat. It is the first time that you have ever seen her not look at a coat.", '@b thief+4']], 'old'],
        ["Mr Solomon owns the club, it turns out, in the sense that a cat owns a mouse. Every month {boss} puts an envelope on that chair. This month {boss} has asked you to do it.", [
            ["Put it on the chair", 'guard', "In the morning it has gone. Nobody came in. You were at the door all night, and nobody came in.", "It is on the chair. In the morning it is still there, and now everybody is really frightened.", '@b'],
            ["Count it first", 'IQ', "It is more than the club takes. It has been for a year. {boss} has been selling the furniture, from the back rooms forward.", "You are counting it when {boss} comes back for a scarf.", '@c'],
            ["Give it back, and ask how it began", 'guard', "It began with a broken window, a long time ago, and somebody who offered to see that it did not happen again.", "{boss} puts it on the chair, in front of you, and does not talk to you until Thursday.", '@a']], 'pal'],
        ["{old} has thrown out three governors and one king, and has never thrown out Mr Solomon. Tonight he tells you why. He held the door open for him, the first time. He had been paid to.", [
            ["Tell him that it was a long time ago", 'guard', "He says that it was a quarter past nine. He puts his hand on your shoulder and it stays there for a while.", "He says that is what doors are for: a long time.", '@a old+8'],
            ["Ask what he looks like", 'IQ', "Nobody remembers. Grey, he says. A hat. He says that it frightens him more than anything, not to remember.", "He describes him. He is describing you. He stops, and laughs, and it is a while before you do.", '@c old+3'],
            ["Ask what he was paid", 'guard', "Forty. He has it still, in a tobacco tin. {thief} has stopped polishing the glass that she is polishing.", "He gets up and goes home. {thief} says that you do have a way with people.", '@b old-3']], 'old'],
        ["A new man has been in, three nights running. He sits next to the chair and never on it. He tips {kid} too well, and has asked her what time everybody goes home.", [
            ["Walk her home", 'agility', "He is on the other pavement for two streets, and then there are nine other people on it with him, and they are all from your door.", "He is on the other pavement the whole way. She talks about singing. You do not tell her.", '@a kid+7'],
            ["Sit down in the chair and have a talk with him", 'guard', "You sit in it. Your back goes cold. He is only a boy, up close, and he has been told to say that he is not.", "You sit in it. He finishes his drink, thanks you, and goes to make a telephone call.", '@c'],
            ["Have {thief} go through his coat", 'IQ', "No gun. A list: every door and window, in a neat hand, and there is a line through the coal hole.", "It is a very good coat. She has sold it by the time you ask what was in it.", '@b thief+5']], 'kid'],
        ["The envelope is late. There is no more furniture. Mr Solomon has sent word that he will take the club instead, and that he would like it with the people in it. {lead}", [
            ["Tell the staff, all of them, at once", 'guard', "It is very quiet. Then {pal} rolls up her knitting and asks which nights he likes to come.", "Two of them leave by the window. The rest want to know what you are going to do about it.", '@a pal+4'],
            ["Go through the papers with {boss}", 'IQ', "It is not signed. In six years nobody has ever dared to point that out. {boss} reads it four times and starts to hum.", "It is signed, twice. One of them is {boss}'s own signature, and one is {old}'s.", '@c'],
            ["Let {thief} talk to him", 'guard', "She is gone for a day. She comes back in a different coat, and says that he will wait a week, and do not ask.", "She is gone for a day. She comes back in his car.", '@b thief+6']], 'pal'],
        ["Six years ago somebody broke a window. {pal} has found the glazier who mended it. He remembers it well, because he was paid on the day before it broke.", [
            ["Get it in writing", 'IQ', "He draws you a picture as well. It is the window, the brick, and a man in a hat, and he has a good eye for a face.", "He will not write. He offers to show you with a brick.", '@c'],
            ["Bring him in to tell {old}", 'guard', "{old} listens to the end. He says: then it was all of it a trick, from the beginning. He looks ten years younger, and extremely angry.", "{old} remembers the glazier. It takes three people to hold him.", '@a old+7'],
            ["Ask what else he was paid to break", 'agility', "Eleven windows, one bridge and a marriage. He has kept the receipts. {thief} would like to buy them.", "He looks at your windows, and says that it is funny you should ask.", '@b']], 'pal'],
        ["Mr Solomon has been seen. {kid} saw him. She said good evening to him, as she does to everybody, and he said good evening back, and was so surprised that he dropped his glove.", [
            ["Send the glove back, cleaned", 'guard', "It goes back on a tray with a card from the club. Nobody has ever returned a thing to him before. He does not know what to do about it.", "It goes back. He sends the other one, and there is something in the finger.", '@b'],
            ["Nail it over the door", 'labour', "By midnight the whole street has been past to look at it. It is only a glove. That is what they are saying to each other.", "In the morning there is no glove, and no nail, and no lamp.", '@a pal+3'],
            ["Give it to {boss}", 'IQ', "{boss} tries it on. It is a small glove. There is a long thoughtful silence, and then the sound of a drawer being unlocked.", "{boss} locks it in the drawer. The drawer hums, all night, says {boss}.", '@c']], 'kid'],
        ["He has come. It is a quarter past nine, there is a wet hat, and a small grey man is standing on the step in front of you. Behind you the whole room has stopped. {lead}", [
            ["Step aside for {old}", 'guard', "{old} takes off his jacket and gives it to you to hold. He is very gentle about it. He carries him down the steps in his arms, like a child, and sets him on his feet, and wishes him good night.", "He is seventy, and it takes him two goes and a table. But he does it. He does it himself.", '@a@a old+6'],
            ["Show him to his chair", 'IQ', "He sits. {thief} brings him the coat, and his bill for six years of the chair, by the night. She has added service. He reads it all, and begins to laugh, and cannot stop.", "He sits. {thief} brings him the bill. He looks at it, and at her, and asks if she would ever consider the other side of the business. She says she thought that this was.", '@b@b thief+5'],
            ["Say that he is not on the list", 'guard', "You look at the list. You turn the page. You look at the other side. Behind you a chair is thrown on the fire, and the voice that says good night to him, very clearly, is {boss}'s.", "You say it. He comes in all the same. {boss} is sitting in the chair, with a drink, and asks him what he would like, now that it is taken.", '@c@c']], 'old'],
    ],
    'ends' => [
        'a' => ['old', 'strict', "Nobody ever says that {old} is in charge. He has a chair, though, and it is at the end of the bar, and he sits in it whenever he likes. When he looks at the door the door behaves. {boss} asks him things. The forty in the tobacco tin has gone behind the bar in a frame, with a card in his handwriting that says: first and last. {boss}'s name is still in the lamps. The lamps have been cleaned.", 'Held the jacket while the chair was emptied.'],
        'b' => ['thief', 'greedy', "Mr Solomon and {thief} have come to an arrangement. It is not at all clear who is paying whom. She has the keys, the cloakroom, the lease and his other glove. {boss} is so happy not to be frightened that nobody has mentioned reading it. The club has never made so much money. Coats are lost and better ones are found. She has put you down as an expense, she says, and it is the nicest thing she has ever said to anybody.", 'Presented the bill for the chair.'],
        'c' => ['', 'strict', "{boss} comes in the next evening by the front door, for once, and stands in the middle of the room with a hammer. It is all to be mended. It is to be paid for, too, and there is to be a book. There is a new chair at the end of the bar. It is yours when you are off your feet. {thief} complains that you can see everything now. {boss} says yes, and that is what the lamps are for.", 'Looked for a name on the list and did not find it.'],
    ]],
];
