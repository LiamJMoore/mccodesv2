<?php
/** LMCodes: motors, for the Marlow Garage. docks.php explains the parts of this file. */
return [
'first' => ["{pal} hands you a broom, takes it away again, and gives you a spanner. There is a very old lady with a very old car, and it is making the sound of a kettle. {pal} says: easy, fair or bold, dear, and mind your fingers whichever.", [
    ["Easy: ask the lady when it started", 'guard', "When she put the kettle in the back. You are both quite embarrassed. She gives you a scone.", "When she bought it, she says, in the old king's time. She tells you about the king.", 'pal+3'],
    ["Fair: take the lid off and look", 'labour', "There is a pipe with a hole in it, just where the noise is. You mend it with a bootlace. It lasts for six years.", "There is a great deal in there. You put the lid back on respectfully.", 'pal+5'],
    ["Bold: give it one good kick", 'strength', "It stops. It has never run so well. {rival} asks you to show him where.", "It stops. {pal} looks at you, and at the lady, and gives you back the broom.", 'pal+4 rival-1']], 'pal'],
'happens' => [
    ["A customer wants his car faster. He has a race on Saturday, and has had two drinks, and it is Wednesday.", [
        ["Give it more air", 'labour', "Two hours with a file. It now makes a noise like tearing cloth, and so does he.", "It has more air. It is mostly in the tyres, on one side."],
        ["Take things out of it", 'strength', "Two doors, one seat and his mother's picnic basket. It goes like a letter.", "You take something out. It was the part that made it stop."],
        ["Move the needle", 'IQ', "You bend it a little to the right. He wins, on Saturday, from sheer belief.", "He is very pleased with it, up to the first corner."]]],
    ["There is a family of hedgehogs in the exhaust of the Lord Mayor's car, and he is due at eleven.", [
        ["Wait for them to come out", 'guard', "At ten to eleven, in single file, smallest last. You shut the bonnet as he comes round the corner.", "They are nocturnal. So, by the end, are you."],
        ["Warm the other end", 'IQ', "A lamp and a saucer. They move house in four minutes and take the straw.", "They like the lamp. They send for relations."],
        ["Fit another pipe", 'labour', "New pipe, old hedgehogs, in a box by the stove. {kid} names them after the gears.", "New pipe. He is delighted, and drives away with them in the back."]]],
    ["A car has come in that has been driven for a year by somebody who thought that the brake was the clutch.", [
        ["Make the brake the clutch", 'IQ', "You cross the rods. He drives out, stops at the kerb for the first time in his life, and gets out to look at it.", "You cross the rods. His wife drives it home."],
        ["Teach him", 'guard', "Twice round the square. He cries out at every corner, and so does the square.", "Twice round the square, and once through the baker's."],
        ["Rebuild the lot", 'labour', "It takes until dark. There was a slice of toast in the gearbox.", "It takes until dark. It now has two brakes, and neither of them is one."]]],
    ["The boss's nephew has locked the keys, his hat and his fiancee in the car.", [
        ["A bit of wire", 'agility', "In at the window, up, and click. She takes the keys, not the hat.", "In at the window. She has it off you, and picks her teeth with it."],
        ["Ask her to open it", 'IQ', "It had not struck him. She says that she would sooner not, at present. She has some questions for him, through the glass.", "She does not open it. She drives away."],
        ["Lift the roof off", 'strength', "Eleven bolts and a shoulder. She stands up like a queen on a float.", "Eleven bolts. It was not that sort of roof."]]],
    ["There is a queue. Everybody in it was first.", [
        ["Do the smallest first", 'IQ', "Four are gone in twenty minutes, and the fifth is so struck by it that he makes tea.", "The smallest one takes all day. They do."],
        ["Look at them until there is an order", 'guard', "You wipe your hands and look along the line. They sort themselves out by the state of their shoes.", "They look back. One of them has brought a list."],
        ["Do two at once", 'agility', "One hand in each, like a pianist. They applaud the last bar.", "One hand in each. You put his part in hers, and it works, and now they have to get married."]]],
    ["Something has gone down the drain, and it was the only one in the country.", [
        ["A magnet on a string", 'IQ', "Up come nine spanners, a medal, and there it is, on the end, like a trout.", "Up comes a magnet. It is somebody else's."],
        ["Arm down to the shoulder", 'labour', "You find it by feel, and something finds you by feel. You let go of that one.", "You find it. You cannot get your arm out while you are holding it, and you will not let go."],
        ["Make another", 'agility', "It takes a file, a doorknob and four hours. It is better than the old one, and has a doorknob's pride.", "You make another. It goes down the drain."]]],
    ["A hearse has broken down outside, on the way, with everybody walking behind it.", [
        ["Mend it on your knees, quietly", 'labour', "Nobody can hear a thing. The widow puts a flower on your toolbox.", "You drop the spanner. It has a very long echo."],
        ["Push", 'strength', "You and five cousins. He would have loved it, they say. He was a mean man, and never paid for petrol.", "It is uphill. There comes a moment when everybody has to choose which way they are going."],
        ["Lend them the breakdown lorry", 'guard', "With the lamp off and a clean sheet. It is agreed to have had great dignity.", "The lamp comes on at the graveside. So does the hoist."]]],
    ["The tyre that you are changing has been shot. There are four holes in it, and they are very neat.", [
        ["Say what big nails there are nowadays", 'guard', "He says yes. He says the roads are shocking. You are given a tip that could buy a road.", "He says what nails. He says it with his hand in his coat."],
        ["Count the rest of the holes", 'IQ', "Seven more, all in the back. He was leaving. You put a plate in there, and he does not ask what it is.", "You count aloud. You had not meant to."],
        ["Have it off and on before he has lit his cigarette", 'agility', "He has the match in his hand still. He says that he could use somebody like you, and you say that he just has.", "You have it on before he has lit his cigarette. It is on backwards."]]],
    ["A gentleman has brought in a car that is not his. You know, because it is yours.", [
        ["Quote him for the work", 'IQ', "You name a price. It is about what a car costs. He leaves it as a deposit.", "He pays it. You have sold him your own car, and mended it."],
        ["Say what a nice car", 'guard', "You say it looking right at him. He agrees, puts the keys down gently, and walks to the tram.", "He offers you a drive in it."],
        ["Drive it home", 'agility', "He waits all day. At six he asks {pal} how much longer, and she tells him.", "You drive it home. It is stolen from there at about four."]]],
    ["The paint has come, and somebody has ordered forty gallons of pink.", [
        ["Paint everything pink", 'labour', "By Friday it is the fashion. By Monday you have to order more.", "By Friday the police have learned to look for pink."],
        ["Mix it with the black", 'IQ', "It makes a colour that nobody has a name for. You charge double, for the name.", "It makes a colour that everybody has a name for."],
        ["Send it back", 'strength', "You carry it back yourself, two at a time, eight streets. They have not the heart to argue.", "You carry it back. There is a hill, and a lid, and a nun."]]],
    ["{boss} has sold the same car to two people, and both of them have come to collect it.", [
        ["Find another one", 'agility', "Out by the back, twice round the block, new plates. Both of them get a bargain.", "Out by the back. You come back with it to find three people."],
        ["Let them talk", 'guard', "They hate each other, and then they hate {boss}, and then they go into business together. There is a garage across the road now.", "They talk. They would like to know where you were when it was sold."],
        ["Cut it in half", 'IQ', "You offer to. The one who cries out is the one who loves it. The other has his money back and a sandwich.", "They both say yes."]]],
    ["The petrol has water in it. There are eleven cars, stopped, in a line, all the way down the hill, like beads.", [
        ["Walk down with a can and a cloth", 'labour', "Eleven times. By the bottom you have been given two dinners and a hat.", "Eleven times. Somebody has put water in the can."],
        ["Blow it through", 'strength', "You have lungs like a horse, says the seventh driver, who sells horses.", "You blow it through. You taste of it until Sunday, and are not allowed near the stove."],
        ["Let them roll", 'IQ', "Brakes off, one by one, and they start themselves on the way down. It looks like magic from the top.", "Brakes off. It looks like something else from the bottom."]]],
    ["A child has brought in a pedal car. One of the pedals has come off. He has eleven pence, in his fist.", [
        ["Do it now, and properly", 'labour', "New pin, drop of oil, polish the lamps. You take a penny, because he would be insulted if you did not.", "New pin, drop of oil. It is the best thing in the shop, and {boss} sells it."],
        ["Show him how to do it himself", 'IQ', "He does it four times, to be sure. He is there again on Saturday, with a friend and a pram.", "He does it. Then he looks round, and asks what is wrong with the lorry."],
        ["Race him to the gate", 'agility', "You lose by a wheel. You tell him that it was the wind, and he says yes, there was a wind.", "You win. You did not mean to. {pal} does not speak to you until he has had a turn on the hoist."]]],
    ["Somebody has welded the wrong half on to the front. It is a very fine weld.", [
        ["Find the owner of the other halves", 'IQ', "He is across town, with a car that is all back. You meet in the middle, and shake hands.", "There were three of them."],
        ["Cut it, and start again", 'labour', "Until midnight, blue sparks, no supper. In the morning there is no seam, not even to the thumb.", "You cut it. You had been told that the wrong half was the one with the seats."],
        ["Tell him that it is a sports model", 'guard', "He walks round it. He takes off his hat. He says that he had always wanted one.", "He walks round it. He asks which end he gets in."]]],
    ["The radio in a customer's car only picks up the police, and it says that they are looking for this garage.", [
        ["Listen to the end", 'guard', "They are looking for it because the inspector's exhaust has gone. You have the kettle on when they come.", "They are looking for it, and they have found it."],
        ["Swap the number on the gate", 'agility', "Two screws. They have a long talk with the undertaker next door.", "Two screws, a ladder and a searchlight."],
        ["Tidy up, very fast", 'strength', "Three engines, a safe and a man called Lou, all under one tarpaulin, and you on top of it, eating an apple.", "You had forgotten that Lou has hay fever."]]],
    ["A car has been left with a note that says: make her sing. There is nothing wrong with it.", [
        ["Tune it until it does", 'labour', "Four hours, and an ear on the block. In the end there is one note, low, like somebody humming in a kitchen.", "Four hours. It says something, but it is not a note."],
        ["Ask who she is", 'IQ', "You had the wrong end of it. She is on the back seat, seven years old, and shy. You find the pitch on the horn.", "You ask, and it is a long story, and he starts to cry before the engine is mentioned."],
        ["Drive it down to the river and open it up", 'agility', "At ninety something happens to the whole car, and to the back of your neck. You bring it back without a word.", "At ninety something comes off. It does sing. It sings all the way down."]]],
],
'forks' => [
    'a' => ['name' => 'Engine room', 'line' => 'Under the bonnet, up to the elbows. You hear what is wrong before they have parked.', 'perk' => ['gym_gain', 1, 'more from the gym'], 'happens' => [
        ["There is an engine on the bench that has beaten everybody. {old} has said that it is alive. He may be right, and it does not like you.", [
            ["Take it down to the last nut", 'labour', "Four hundred parts on a sheet, in order. One is a hair too long. You take off the hair.", "Four hundred parts on a sheet. Then somebody opens the door, and there is a wind."],
            ["Leave it alone for a night", 'guard', "In the morning it starts first time, sulkily, as if it had been going to anyway.", "In the morning it has moved. Nobody says anything."],
            ["Hold it down and turn it by hand", 'strength', "It bites, it spits, it goes. You are both breathing hard.", "It turns you."]]],
        ["A racing man wants an extra ten horses by Sunday, and his mechanic wants you not to find them.", [
            ["Find them on paper first", 'IQ', "There are twelve. You leave him ten and a note about the other two.", "There are twelve on paper. On Sunday there are eight, and some smoke."],
            ["Work through the night while he watches", 'guard', "He nods off at four. By five the horses are in.", "He never blinks. At six he shows you what you did wrong at two."],
            ["Swap the engine for the mechanic's own", 'agility', "He wins, and the mechanic cannot say why he is so angry.", "The mechanic had been going to win with it."]]],
        ["They have brought you the engine from a boat, and would like it to go in a bread van.", [
            ["Move the wheels to suit it", 'labour', "It is the fastest bread in the country, and has to be delivered from the middle of the road.", "It goes in. It will only turn left, and rings a bell."],
            ["Work out what it weighs", 'IQ', "Four vans. You tell him so, and sell him a horse.", "Four vans. You had been right about that, it turns out, as it goes through the floor."],
            ["Lift it in", 'strength', "You and the hoist. The hoist gives up first.", "You and the hoist. The hoist wins on points."]]],
        ["There is a knock, somewhere deep. It is not in any book. It knocks when you do.", [
            ["Knock back", 'guard', "Three. It gives you three. There is a man in the sump, and has been since the border.", "Three. It gives you four."],
            ["Listen through a stick", 'IQ', "Stick in the teeth, eyes shut. There: a loose pin the size of a grain of rice.", "Stick in the teeth. Somebody drops the bonnet."],
            ["Run it until it stops knocking", 'strength', "It stops. It has worn itself round. It was only new.", "It stops. It has all stopped."]]],
    ]],
    'b' => ['name' => 'Body shop', 'line' => 'Paint, panels, plates. A car goes in as one thing and comes out as another, and so does its past.', 'perk' => ['jail_time', 3, 'less time in jail'], 'happens' => [
        ["A lorry has been in a wall, and the driver is due home at six, and his wife can tell.", [
            ["Beat it out from behind", 'strength', "Forty blows with a sandbag. She walks round it twice and goes in to put the potatoes on.", "Forty blows. It is flat now, and it had not been a flat sort of lorry."],
            ["Match the green", 'IQ', "Eleven greens, a bit of old ivy and some tea. You would not find it with a torch.", "You match the green. It was blue."],
            ["Swap the panel with the one on the other side", 'agility', "He drives home in reverse, and tells her that it is the new way in.", "Now it has been in two walls."]]],
        ["Two cars, one set of papers, and a man from the insurance who counts under his breath.", [
            ["Keep one of them moving", 'agility', "Round and round the building, in by the front as he goes out by the back. He writes: one.", "He sits down for a rest. It goes past him nine times."],
            ["Make them into one", 'labour', "By five there is one car. It is nine yards long, and he is fond of it.", "By five there are a half, a half, and a man from the insurance."],
            ["Read him the papers, slowly, twice", 'IQ', "By the end of the second time he has signed them, to make you stop.", "He had wondered about paragraph four."]]],
        ["A plate has to be made that will pass at night, in the rain, at forty miles an hour. It is wanted at once.", [
            ["Cut it from the old sign", 'labour', "Tin is tin. If anybody reads the back it says: eggs.", "Somebody reads the back. It is dark, it is raining, and he would like some eggs."],
            ["Use a number that nobody will stop", 'IQ', "You think of who never pays a fine, and make his. He is saluted all the way to the border.", "You use the chief constable's. He is behind you, wondering."],
            ["Paint it so that it can be read two ways", 'agility', "Upside down it is a doctor. It is the best thing that you have ever done, and you can never tell anybody.", "Upside down it is a rude word, and he is stopped for that."]]],
        ["There is a stain on the back seat, and he would like it to have been wine.", [
            ["Pour some wine on it", 'IQ', "A good red, half a bottle. Now it was. You finish the other half together, not talking.", "White was a mistake."],
            ["New seat", 'labour', "Horsehair, leather, four hundred tacks. The old one goes in the stove, a bit at a time.", "New seat. There was something down the back of the old one, and it is in the stove now."],
            ["Say that you cannot see any stain", 'guard', "You say it twice, looking at him. He says no. He says that he cannot either, now.", "You say it with your hand on it."]]],
    ]],
],
'pieces' => [
    ['A restored fender', "It had been through a shop window. You cannot find where, and neither can the shop."],
    ['An engine from scrap', "Nine wrecks have given something. It starts on the first turn, and purrs, and they would not know each other."],
    ['A book of cars', "Every one that ever came in, what it was, and what it was when it left."],
],
'story' => ['name' => 'The car under the sheet',
    'before' => ['a' => "{who} put the keys in {thief}'s hand, and nothing has gone missing since, because it is all hers. She has not looked under the sheet yet. She has only thought about it.", 'b' => "Since {who}'s time {old} has had the keys, and there is a horse in bay six. He dusts the sheet, on Sundays.", 'c' => "{pal} has run the place since {who} was here. She tells people the truth about their cars. They bring them all the same."],
    'lead' => ['a' => "{thief} has brought in the last of the doors, and is humming.", 'b' => "{old} has been in every night this week with a bucket and a cloth, and will not say what for.", 'c' => "{pal} has taken to reading out the book at lunch, a page at a time, in a very ordinary voice."],
    'parts' => [
        ["At the back, behind the tyres, there is a car under a sheet. {boss} said on the first day that you are never to touch it. Today the sheet has slipped, and there is a headlamp, and somebody has polished it.", [
            ["Pull the sheet up again", 'guard', "You tuck it in. {old} has come up behind you, and nods. He says that she does not like the light.", "You pull the sheet up at the front, and it comes down at the back.", '@b old+3'],
            ["Lift it a little further", 'agility', "Silver, long, not a badge on her anywhere. {thief} says quietly at your ear that there are only four of those in the world.", "You lift it. You have left a thumb on the wing, and {boss} will see it from the door.", '@a thief+3'],
            ["Ask {boss} whose it is", 'guard', "Nobody's. {boss} says it as if it hurt. {pal} looks up from her bench for some time.", "You are given all the exhausts to do. Every one.", '@c']], 'old'],
        ["The car belonged to a driver called Ilse Rautenbach, who won everything there was, and went out one night on the coast road, and was never found. {old} built it for her. {boss} owned it. {pal} was to have ridden with her that night, and had a cold.", [
            ["Ask {old} how fast she went", 'IQ', "He looks at you as if you had asked how deep the sea was. Then he tells you, to the second decimal.", "He tells you. He goes on telling you. It is dark by the time that he has got her out of third gear.", '@b old+6'],
            ["Ask {pal} about the cold", 'guard', "She says that she did not have one. She says that somebody told her to say so. She has gone very white, and she picks up her tools.", "She says that it was a long time ago, dear, and hits her own thumb for the first time in nine years.", '@c pal+4'],
            ["Ask {thief} what it would fetch", 'IQ', "She has a buyer. She has had one for years. She has just never been able to find the engine, she says.", "She names a sum. You have to sit down on a tyre.", '@a thief+4']], 'pal'],
        ["There is no engine in the car. {boss} says that the sea has it. {kid}, who fits anywhere, has been down in the old pit to get a ball, and says that there is a big thing down there in a blanket.", [
            ["Go down and look", 'agility', "Grease, straw, a horse blanket. It has never been in the sea in its life. It has a number on it, and the number has been filed.", "You go down. The ladder does not. {kid} throws you the ball, for company.", '@b kid+4'],
            ["Say nothing to anybody, and board it over", 'labour', "Four planks and a drum of oil. Only then do you see that {thief} has been sitting on the stairs with an apple.", "You are boarding it over when {boss} comes to see what the noise is.", '@a'],
            ["Tell {pal}", 'guard', "She puts her hand flat on the bench. So the car never went, she says. So then what did she go in?", "She says not to tell her any more. An hour later she asks you to tell her the rest.", '@c pal+4']], 'kid'],
        ["A man has come in about a windscreen. He has a stiff leg and a good coat. He asks, as people do ask things while they wait, whether you still have that old silver one. You had never mentioned a colour.", [
            ["Ask how he hurt his leg", 'IQ', "On the coast road, he says, before he has thought about it. He pays for the windscreen, and does not wait for it.", "Falling off a horse. It is quite a good story. {pal} hears him laugh, in the next room, and drops a wheel.", '@c'],
            ["Say that it was sold for scrap", 'guard', "He says what a pity. He leaves a card, in case it should come back. {thief} has the card before the door has shut.", "He says that is odd, because he owns the scrapyard.", '@a thief+3'],
            ["Give the bell for {old}", 'agility', "{old} comes out wiping his hands. They look at each other. {old} says: you have got old, Conrad. He says it very pleasantly.", "You ring for {old}. He takes one look through the glass and goes home, and does not come in for two days.", '@b old+3']], 'old'],
        ["So he was in the car behind, that night. He had money on somebody else. It was the lorry from this garage that Ilse was driving, because her own had been taken to pieces the evening before, to be safe, by people who loved her. {lead}", [
            ["Tell {old} that it was not his fault", 'guard', "It is some time before he can say anything. He says that he only wanted to look at the bearings. He says, will you help me to put her back?", "He says that he knows. It is what he always says, he says, and it has never once worked.", '@b old+8'],
            ["Ask {boss} what Conrad paid", 'guard', "{boss} takes a ledger out from behind the clock. It was one payment. It bought the sign, the hoist and this very desk.", "{boss} asks which of us has never been paid for keeping quiet. {boss} is looking at your wage packet.", '@c'],
            ["Work out what Conrad would pay now", 'IQ', "You and {thief} do it on the back of a bill. There are a lot of noughts. She looks at them rather sadly, and does not say why.", "You work it out. So has he. He has sent a cheque for exactly half of that.", '@a thief+4']], 'old'],
        ["You are putting the engine back. It is done at night, by whoever turns up, and nobody asks who has asked them to. There is one part missing. {thief} has gone red.", [
            ["Hold out your hand", 'guard', "She takes it out of her collar, on a chain. She was nine, she says. Ilse gave it to her. It is the only thing here that she never stole.", "She says that she will have to think. In the morning it is on the bench, in a clean handkerchief.", '@a thief+7'],
            ["Make a new one", 'labour', "Eleven hours. {old} puts it against the light, and against his cheek, and says that you may call him by his first name.", "You spoil three. {old} does the fourth, with your hands, telling them what to do.", '@b old+6'],
            ["Say that it will go without it", 'IQ', "{pal} shakes her head. She says that enough has gone without that. It is she who gets the rest of them to turn out their pockets.", "It goes without it, for a second, and takes your eyebrows.", '@c pal+4']], 'thief'],
        ["There is to be a race on the coast road, the first for twenty years. Conrad has put up the cup for it. He has sent {boss} a card with a flower on it.", [
            ["Enter her", 'guard', "You write the name of the car in the box, and leave the one for the driver. {kid} has stopped breathing.", "They say that it is too late. {old} asks to use their telephone. He is not on it for long, and then it is not too late.", '@b kid+4'],
            ["Send the card back with a page of the ledger in it", 'IQ', "{pal} chooses the page. By that evening there is a car outside with two men in it, and they are policemen, and they are looking at him, and not at you.", "It comes back unopened. {pal} walks over and reads it to him, on his own steps.", '@c pal+5'],
            ["Offer him the car", 'guard', "He says yes at once. {thief} takes him the papers. They are extremely long, and she tells him where to sign.", "He says yes. He would like to come and sit in it. He sits in it for an hour, and you have to stand there.", '@a thief+4']], 'pal'],
        ["It is the morning of the race. The sheet is off, the door is open, and the sun has come all the way to the back of the garage for the first time that anybody can remember. {lead} She will only take one. Somebody has to say who.", [
            ["{kid}, with {old}'s watch", 'agility', "She is gone before the flag is down. She does not win. She beats one car, a big black one, by a mile, on the bend above the sea, and she waves.", "She stalls. Then she does not. By the bend she has everybody but one, and it is not the one that anybody minded about.", '@b@b old+5 kid+7'],
            ["Nobody. Drive her to the courthouse", 'guard', "Through the middle of the town, in bottom gear, with {pal} at the wheel and the ledger on her knee. People come out of shops. Some of the old ones take their hats off.", "She boils over at the bridge. You all push. By the time that you get to the courthouse there are four hundred people pushing.", '@c@c pal+7'],
            ["{thief}, and do not look too hard at the papers", 'IQ', "Conrad pays, in front of the whole of the grandstand, for a car that he never owned, to somebody who takes it round one bend and keeps going.", "She takes it round one bend, and there is a dreadful quiet. She comes back an hour later on foot, with the cheque, and says that it was only the paint.", '@a@a thief+7']], 'kid'],
    ],
    'ends' => [
        'a' => ['thief', 'greedy', "It turns out that {thief} had the papers for more than the car. She had them for the hoist, the pit and the whole of the freehold, and had been carrying them about for a year, wondering whether she was the kind of person who would. {boss} is still over the gate, and is given a very good lunch every day. Everything that she ever took has come back, and has a hook. In the middle there is a silver car with nobody's fingermarks on it, and she polishes it herself.", 'Did not look too hard at the papers.'],
        'b' => ['old', 'dry', "{old} never asks anybody to do anything. He says what she would have done, and it gets done. {boss} was found one morning painting something on the wall by the door: ILSE BUILT HERE, and then crossing it out, and putting DROVE. {old} has the keys, and has never locked anything. {kid} takes the car out on Sundays. In bay six, for reasons that he will not go into, there is now a horse.", 'Gave the wheel to the smallest person there.'],
        'c' => ['pal', 'strict', "Conrad was sent down on a Thursday, and {boss} went to say so to a gravestone with nobody under it, and came back, and gave {pal} the keys without being asked. She has the ledger open on the counter. It is all in there, what was wrong with your car, and what it really cost. You would not think that a garage could be run like that. There is a queue. The car stands by the door with the sheet off, and she says good morning to it.", 'Took the silver one through the middle of the town.'],
    ]],
];
