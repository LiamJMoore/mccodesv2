<?php
/** LMCodes: medicine, for the infirmary and the morgue, so nothing here may need a patient to be alive, or not to be. docks.php explains the parts of this file. */
return [
'first' => ["{pal} finds you a white coat with a stain on it that she says is jam. There is a trolley to go to the far end, and one of its wheels has ideas. She says: easy, fair or bold, and if you do not know what to do, look as if you had just done it.", [
    ["Easy: walk in front and open the doors", 'guard', "Eleven doors. People stand aside for you. It is the coat, she says; it does half the work.", "Eleven doors, and one of them is a cupboard. You all go in.", 'pal+3'],
    ["Fair: lean left and let it go straight", 'labour', "You find the angle. It is like walking a large dog that has had bad news.", "You lean left. So does it. You have now met the wall, says {pal}. Everybody does.", 'pal+5'],
    ["Bold: run, and jump on the back", 'agility', "The whole corridor, in one go, like a bobsleigh. {old} opens the last door without looking up.", "The whole corridor. {rival} is at the end of it, holding a tray.", 'pal+4 rival-1']], 'pal'],
'happens' => [
    ["Somebody has sent up a leg with no name on it. It is wooden. It is quite a good one.", [
        ["Ask who is short of one", 'guard', "Nine people look under the sheet to be sure. The ninth says oh, thank goodness.", "Nine people look. There are now four claims."],
        ["Read the maker's name", 'IQ', "Under the foot, in brass. He remembers every leg. He asks if she is still dancing.", "Under the foot it says: other foot."],
        ["Take it round and try it", 'labour', "Eleven beds. You feel like the prince in the story, and so, from her face, does she.", "Eleven beds. It fits a man who has two."]]],
    ["The new machine from abroad has arrived. It has a dial, a pedal, and a card that says: never both.", [
        ["Only the dial", 'IQ', "It hums. It tells you that {rival} has swallowed a button. He had wondered.", "It hums. It goes on humming when it has been unplugged."],
        ["Only the pedal", 'strength', "A light comes on. It is the best light in the building, and they do all the stitching under it.", "The seat goes up. It goes on going up."],
        ["Both", 'guard', "There is a bang, and a smell of oranges. Everybody within ten yards says that they feel wonderful.", "There is a bang. You can all hear the police wireless, in your teeth."]]],
    ["A family has come to say goodbye. They are at the wrong bed. They have been there for an hour, and it is going very well.", [
        ["Let them finish", 'guard', "He had nobody of his own. They say that he was a good father to them, and it is written down.", "They ask what he would like sung. He opens an eye, and says."],
        ["Move the beds", 'strength', "While they are bent over in prayer. Nobody feels a thing, but for one uncle, who had been leaning.", "One wheel squeaks. It squeaks all the way through."],
        ["Whisper it to the eldest", 'IQ', "She thinks about it. She says that it does them all good, and may they come on Thursday for theirs?", "She tells the others. There is a pause, and then they want their flowers back."]]],
    ["The lights have gone out in the middle of something that somebody cannot stop doing.", [
        ["Hold the lamp", 'guard', "Two hours. Your arm goes to sleep and the lamp does not. Nobody says thank you until the next day.", "Two hours. You see what they are doing, at about the first minute, and then you see the floor."],
        ["Find the fuse", 'labour', "It is behind the coal. You mend it with the foil from {old}'s cigarettes.", "It is behind the coal. So is the cat, and she has kittens, and views."],
        ["Bring a car up to the window", 'agility', "Headlamps through the glass, engine running. {rival} says that he has always wanted to be lit like that.", "It is a low window. It is not a slow car."]]],
    ["The clean sheets have not come back. The laundry says that they were collected, by a ghost.", [
        ["Boil the old ones", 'labour', "Sixty, in the soup copper. They have never been so clean, or smelled so much of leek.", "Sixty, in the soup copper. There was soup in it."],
        ["Go and see the ghost", 'agility', "He is fourteen, there are three of him, and they have made a very good tent.", "It is raining, and there is something white at the end of the lane. You decide that it is a goat."],
        ["Borrow some from the hotel", 'guard', "You carry them out past the desk in your white coat. Somebody holds the door for the doctor.", "They have the hotel's name on. A gentleman wakes and rings for his breakfast."]]],
    ["Somebody famous is in the end room under the name of Smith. There are eleven people in the hall, also called Smith, with cameras.", [
        ["Put him in with the measles", 'IQ', "Nobody will go in there. He has it by Tuesday, and says it is the best rest that he has ever had.", "Three of the photographers have had it."],
        ["Give the hall something to look at", 'guard', "You walk {old} down it slowly, with a scarf over his face. He bows. He is in all the papers.", "You walk {old} down it. He stops to be interviewed.", 'old+3'],
        ["Take him out in a laundry basket", 'strength', "He is a big man. You whistle. One of the Smiths gives you a hand down the steps.", "He is a big man, and it is an old basket."]]],
    ["Two doctors disagree. One says that it is the heart and one says the head. They have both taken off their jackets.", [
        ["Ask the person whose it is", 'guard', "It is her feet. Nobody had asked. They put on their jackets, and go off to be friends.", "She would like to hear how it comes out."],
        ["Look it up", 'IQ', "Page nine hundred. It is both, it is rare, and it is named after somebody who had a fight about it.", "Page nine hundred has been torn out. One of them goes red."],
        ["Open the window", 'strength', "It has not been opened since it was painted. The cold comes in, and everybody remembers where they are.", "It has not been opened since it was painted, and now it will not shut, and it is January."]]],
    ["A very small man has swallowed a very large diamond. There is a policeman on each side of him, and a jeweller behind.", [
        ["Porridge, and patience", 'guard', "It is a long night, and you play a lot of cards. It is a flawless stone, and nobody asks to hold it.", "It is a long night. By the morning you have lost your watch to him, and he has swallowed it."],
        ["Tap him and listen", 'IQ', "Left, a bit lower. There. You tell them to the inch, and he says that it tickles.", "You tap him. There is an answer."],
        ["Turn him upside down and shake", 'strength', "One diamond, two rings, and a cufflink that the policeman has been looking for since March.", "One policeman steps in to help. It was his foot."]]],
    ["There is a goat in the corridor, with a label on its neck. The label has a bed number.", [
        ["Take it to the bed", 'guard', "She has not spoken for three weeks. She says: Albert. Then she says a good deal more, and would like some soup.", "It is a mistake for nine. It is nine's lunch now."],
        ["Milk it", 'labour', "It turns out to be useful. There is custard for the whole floor.", "It is not that sort of goat."],
        ["Out by the fire stairs, quickly", 'agility', "Four floors. It goes down ahead of you, and it holds the door.", "Four floors, up. You are both on the roof, and one of you is enjoying it."]]],
    ["{boss} is coming round with visitors, and there is something on the ceiling.", [
        ["Tell them to look at the floor", 'IQ', "It is a very old floor. You make up a king who died on it. They all look down, the whole way.", "They look at the floor. There is some on the floor."],
        ["Up on two beds and a chair, with a cloth", 'agility', "Gone, as the door opens. You are standing there, arranging a flower.", "As the door opens you are the thing on the ceiling."],
        ["Stand under it, and look proud", 'guard', "One of them asks what it is. You say that it is the first one we ever did. They take a photograph.", "It drops."]]],
    ["The night book says that nothing happened. There is a boot in the sink, all of the spoons are tied together, and somebody has shaved {rival}.", [
        ["Ask {rival}", 'guard', "He feels his face. He had not known. He says that perhaps nothing did happen, and that it is best left.", "He feels his face, and then there is a good deal of noise, and he thinks that it was you.", 'rival+2'],
        ["Untie the spoons and work backwards", 'IQ', "It is a rope. It goes to the window. There is one set of bare feet in the flower bed, dancing.", "It is a rope. It goes to the ceiling. You had sooner not have known about the ceiling."],
        ["Put it all right before the day comes in", 'labour', "By seven it is true: nothing happened. You keep the boot.", "By seven you have it straight, but for the boot, and the day has only one on."]]],
    ["They want somebody to hold down the far end while it is reset. There are six men on the near one.", [
        ["Talk to it", 'guard', "You ask about the fishing. There is a click, and nobody has noticed, and you never hear the end of the one about the pike.", "You ask about the fishing. That is how it happened."],
        ["Hold", 'strength', "You hold. When it is done they have to unfasten your fingers one at a time.", "You hold. You go with it, over the six, and take the curtain."],
        ["Count to three, and do it on two", 'IQ', "Nobody ever expects two. It is in its place before the shout has started.", "Everybody has heard about two. They all go on one."]]],
    ["A student has fainted. The one who bent down to help has fainted. There are now eleven in a row, like dominoes.", [
        ["Open the door, and wait", 'guard', "The air gets to the last one first. They come up in order, saying that they had dropped something.", "The air gets to them. There is a twelfth behind the door, and now it has hit him."],
        ["Cold water", 'agility', "One jug, one good swing. Eleven gasps. You are never asked to teach again, and never have such respect.", "It is not water."],
        ["Learn why", 'IQ', "It is the smell from the jar on the end. You read the label, hold your breath, and carry it out at arm's length.", "You read the label. It says do not. You are the twelfth."]]],
    ["You are to tell somebody the worst thing that they will ever hear. {rival} was supposed to do it, and is looking at his shoes.", [
        ["Sit down, and say it plainly", 'guard', "You say it in nine words. Then you stay. It is the staying, {pal} says, that is the work.", "You say it. They thank you. They thank you, and you go and stand in the linen cupboard for a while.", 'pal+3'],
        ["Bring {pal}", 'IQ', "She does not say anything that you could not have. You listen to how she does it, and you will never forget.", "She is with somebody else, saying it. You go in alone after all.", 'pal+3'],
        ["Make {rival} do it, and stand next to him", 'guard', "He does it badly, and then well. In the corridor he puts his hand on the wall. He says thank you to the wall.", "He cannot. He walks out. So it is you, and they have seen his face already.", 'rival+5']]],
    ["The pharmacy has sent nineteen of something that you ordered one of, and it is leeches.", [
        ["Count them back in", 'labour', "Nineteen. You count your fingers as well.", "Eighteen."],
        ["Find something to do with them", 'IQ', "{old} knows. {old} has always known, and nobody has asked him since the war. Eighteen black eyes are gone by noon.", "{old} knows a race that you can have with them. {boss} bets on the wrong one.", 'old+4'],
        ["Swap them for something with the vet", 'guard', "Nineteen leeches, one goose, a roll of good bandage. Nobody ever finds out what he wanted them for.", "The vet gives you his own leeches. He is sick of them."]]],
    ["Somebody in the end bed would like one last thing. It is to hear the sea. It is ninety miles away.", [
        ["Find a shell", 'IQ', "{thief} has one, never mind from where. You hold it there. It is quiet for an hour, except for the sea.", "It is an ashtray. You both decide to hear it anyway.", 'thief+2'],
        ["Do it with a tray and some rice", 'agility', "Backwards and forwards, slowly, behind the curtain. By midnight there are gulls. You did not know that you could do gulls.", "Backwards and forwards. You drop it, and it sounds exactly like a shipwreck."],
        ["Carry the bed down to the van", 'strength', "Ninety miles, with the windows open. You were not here, and nobody saw you go, and there is sand in the wheels for ever.", "You get as far as the river. It is wide, and there are lights on it. It does."]]],
],
'forks' => [
    'a' => ['name' => 'The table', 'line' => 'Bright light, cold hands, and a row of people who pass you things and hold their breath.', 'perk' => ['fight_guard', 1, 'better guard in a fight'], 'happens' => [
        ["There are supposed to be twelve swabs in the dish. There are eleven, and it has all been sewn up.", [
            ["Count the dish again", 'guard', "Twelve. Two had made friends. Everybody in the room starts to breathe.", "Ten."],
            ["Look on the floor first", 'agility', "It is on the sole of {rival}'s shoe. You take it off him with tweezers, and he does not say a word.", "It is on the floor. So are several other things that you had not known were missing."],
            ["Open it up", 'IQ', "Four stitches, one look, there. Nobody would ever have known, and that is why.", "It is not in there. A glove is."]]],
        ["The surgeon's hands have begun to shake. It is very slight. You are the only one near enough to see.", [
            ["Put your hand under his", 'guard', "You say something about the light. He finishes, on your hand, and neither of you ever speaks of it.", "He looks at your hand. He puts down the knife, and goes out, and you are looking at it."],
            ["Drop a tray", 'agility', "By the time it has been picked up he has had a minute with his eyes shut. It is all that he needed.", "By the time that it has been picked up somebody else has seen."],
            ["Take over", 'IQ', "You say: may I? He says that he had been about to suggest it. It is the straightest line that you will ever cut.", "You say: may I? It turns out that yours are shaking too."]]],
        ["What is on the table has been stitched before, by somebody who signs their work.", [
            ["Copy the signature", 'agility', "A small neat bow, at the end. Three weeks later there is a card, with a bow on it, and a fee.", "You copy it. You have got two of the loops wrong, and now it says something."],
            ["Ask {thief} who does a bow", 'IQ', "She knows. She tells you never to be ill in that part of town, unless you really are.", "She does. She does it very well, she says; she used to make hats.", 'thief+3'],
            ["Undo it, and look at what they were hiding", 'labour', "A key, in a twist of oilskin. You put it in your pocket, and the bow back on.", "Something ticks. You put the bow back on."]]],
        ["It is the eleventh of the night, and you cannot feel your feet, and there are four more on the stairs.", [
            ["Do them sitting down", 'labour', "Somebody pushes a stool under you. You never find out who. All four.", "You sit down. You are asleep before your hands are."],
            ["Do the worst one first", 'IQ', "The other three hold his feet, and it cheers them up. All four.", "They all say that they are the worst one."],
            ["Do two at once", 'agility', "One with each hand, like knitting. {pal} says that she saw it, and nobody believes her.", "One with each hand. They are sewn to each other. They have to be asked how close they are."]]],
    ]],
    'b' => ['name' => 'Out on the van', 'line' => 'A bell, a blanket, and a street that you have never heard of, at four in the morning.', 'perk' => ['hospital_time', 3, 'less time in hospital'], 'happens' => [
        ["You have been sent for a man on the third floor. He is on the third floor of a building with two.", [
            ["Go up the scaffolding next door", 'agility', "He is up there with a sandwich and a broken ankle. He is a very honest burglar.", "You go up. It is a nice view. You were wanted in the street behind."],
            ["Shout", 'guard', "A voice says: here. It says it from the chimney. You have him out by breakfast.", "Everybody in the street says: here."],
            ["Ask what they call the first floor", 'IQ', "The cellar. It is a strange house. You find him on the stairs, counting.", "It is that sort of house. They have a great many names for it."]]],
        ["The road is shut, the bridge is up, and the person in the back has started to say goodbye to things.", [
            ["Go by the river path", 'agility', "There is a foot on each side. You do not look at the one on the left.", "There is a foot on one side."],
            ["Get the bridge down", 'strength', "The man says that it will take ten minutes. You take off your jacket. It takes three.", "It comes down. There was a boat."],
            ["Do it here", 'guard', "On the kerb, under a street lamp, with a shopkeeper holding the bottle. Goodbye turns into good heavens.", "On the kerb. It is not enough. You have a hand to hold, though, and you hold it to the end."]]],
        ["Two gangs have rung for you, for the same corner. Each says that theirs is worse.", [
            ["Take one of each", 'guard', "Side by side in the back. They are too sore to fight. By the bridge they are comparing.", "Side by side. They have one good arm each, and it is enough."],
            ["Ask to see them all, in a line", 'IQ', "They line up, bleeding, in order. It is so odd to be asked that nobody shoots.", "They line up. It is by gang. There is a gap in the middle, and you are in it."],
            ["Carry the worst one through the middle", 'strength', "You walk, you do not run, with him over your shoulder. Both sides stop. Somebody takes off his cap.", "Both sides stop. Then somebody sneezes."]]],
        ["The van will not start. There is somebody in it who is in a hurry to be born.", [
            ["Push, both of you", 'strength', "She pushes, you push. It starts on the hill at the same moment as he does.", "It rolls. You had left the doors open. She says to mind the step, and catches up."],
            ["Be the van", 'labour', "The seat, the lamp, the blanket, your sleeves. By the time that the mechanic comes there are three of you, and he faints.", "You do your best. She tells you what to do. It is her fourth."],
            ["Stop a cab", 'agility', "The driver has had six. He turns off his meter, rolls up his trousers, and asks who has the string.", "The driver has had six drinks."]]],
    ]],
],
'pieces' => [
    ['A year of the night book', "Every line of it checked. It is dull, until you see that the same hour comes up again and again."],
    ['A clean floor', "Not one death or fever on it this month that could have been helped."],
    ['A new way with the trolley', "It goes straight. {old} pushed it to the end and back, and had to sit down."],
],
'story' => ['name' => 'Number Forty',
    'before' => ['a' => "{pal} has had the keys since {who} was here, and nobody is only a number now. All the same, there is a new one tonight.", 'b' => "They say that {who} saw what {rival} did with the keys, and shook his hand. It is very clean here. It is as if nobody had ever been ill.", 'c' => "Since {who} left, {boss} signs for every one of them in person, and stays up to do it."],
    'lead' => ['a' => "{pal} has moved her chair to where she can see the door, and is knitting something the size of a man.", 'b' => "{rival} has been asked to dine with a gentleman from the ministry, twice.", 'c' => "{boss} was seen in the cellar at four in the morning, with a candle, counting drawers."],
    'parts' => [
        ["There are thirty-nine in the book tonight. You went round with the lamp, and there are forty. The fortieth has no card, a clean shirt, and somebody has cut the labels out of it.", [
            ["Give him a card", 'guard', "You write Forty on it. {pal} looks over your shoulder and puts Mister in front.", "You write it. In the morning the card has gone, and the pin has been put back in the cushion.", '@a pal+4'],
            ["Tell {boss} that the count is wrong", 'guard', "{boss} takes the lamp from you, goes round, comes back and says: thirty-nine. But the hand with the lamp is not steady.", "{boss} says that it is late, and that you are new, and that both of these will pass.", '@c'],
            ["Look at his hands", 'IQ', "Soft, inky, one nail bitten. {rival} has come up without a sound. He says that you have a good eye, and to be careful where you point it.", "You look at his hands. One of them has hold of your sleeve.", '@b']], 'pal'],
        ["He will not say who he is, or he cannot. There are two men in hats on the bench across the road. {old} says that they were there in the other year too, when there was a number Twelve. Nobody told you about a number Twelve.", [
            ["Ask {old} what happened to Twelve", 'guard', "He was moved, says {old}. He says it as one says that of furniture. He pushed the trolley, he says, and it pulled left all the way.", "He says that he never remembers numbers. He has forty years of them on the inside of his cupboard door.", '@a old+5'],
            ["Draw the curtain, and move the bed", 'strength', "From the end to the middle, between a hernia and a priest. The hats look at the end window, all night.", "It squeaks. One of the hats stands up.", '@c'],
            ["Take them out some tea", 'IQ', "They are cold, and they are only told where to sit. They want to know if you know anybody called {rival}.", "They thank you. They do not drink it. They look at it, and then at you.", '@b']], 'old'],
        ["{thief} is short of something that she always sells. She says that it has all been signed for. By whom, you ask. She turns the book round. It is a doctor who has been dead since the spring. She was at the funeral. She went through the coats.", [
            ["Copy the page", 'labour', "Eleven signatures, eleven nights. On each of them there was somebody with no card.", "You are at the seventh when the lamp goes. When it comes back the page has gone, and there is only {thief}, with her hands out to show you.", '@c'],
            ["Ask {thief} to find out where it goes", 'guard', "It costs you a week of her not speaking to you. It goes up the back stairs. It goes to the room that {rival} has the key to.", "She says that she steals from the dead, and she has some standards.", '@b thief+4'],
            ["Lock up what is left, and give {pal} the key", 'guard', "She puts it on the string with her scissors. {thief} looks at it once, and asks if she may help to count.", "It is on the string with her scissors. In the night the string is cut, with her scissors.", '@a pal+4 thief-3']], 'thief'],
        ["Forty has spoken. It was in the night, and only to {kid}, because she had said good morning to him. He says that he used to write the lists. He says that he is on one now. He would like a pencil.", [
            ["Give him a pencil", 'IQ', "He writes until it gets light. It is names, all names, and he has a beautiful hand. {kid} finds one of them that she knows.", "He looks at it for a long time. He cannot, he says. He asks you to hold it for him, and tells you what to write.", '@a kid+5'],
            ["Send {kid} home, and sit there yourself", 'guard', "She goes at the third time of asking. At four the door opens an inch. It sees you. It shuts.", "She does not go home. In the morning you find her asleep across the doorway, with a bedpan in her hand, like a sword.", '@c kid+3'],
            ["Tell {rival} what he said", 'guard', "{rival} takes off his gloves, one finger at a time. He says that you will go far. It sounds like a place that he has been to.", "{rival} knew. He says that he only wanted to see whether you would say so.", '@b rival+5']], 'kid'],
        ["The ministry has sent a form. It is for the transfer of one patient, no name. {boss} has a pen, and has had it in the air for some time. {lead} The van comes at six.", [
            ["Say that there is no such patient", 'guard', "You say thirty-nine. You say it so calmly that {boss} looks down at the form, and writes: not known here, and blots it.", "You say thirty-nine. {boss} says: yes, but they can count.", '@c'],
            ["Give him the measles", 'IQ', "{pal} does it, with a cochineal beetle and a fine brush. The van driver has three children. He will not go nearer than the gate.", "She does it with a brush. She is so good at it that {kid} faints.", '@a pal+4'],
            ["Have it signed, and let somebody else go in the van", 'agility', "{rival} arranges it. You do not ask who, and there is a sheet over the face, and in the morning there is a drawer that should be full.", "{rival} arranges it. You ask who. He tells you. You wish that you had not.", '@b rival+4']], 'rival'],
        ["{old} has shown you the inside of his cupboard door. There are forty-one numbers on it, in chalk, one for each that he pushed to the back gate. He says he thought that if he did not know their names then he had only moved some numbers.", [
            ["Match them to the pencil list", 'IQ', "It takes the two of you all night. At the end every number has a name but one. He puts his hand over it. It was Twelve. He knew that one.", "It takes all night. There are three left over, and he says them out loud, one, two, three, in case that is of use to anybody.", '@a old+7'],
            ["Take {boss} to look at it", 'guard', "{boss} stands there with a hand on the shelf. I signed for beds, says {boss}. I never asked who was in them. The door is taken off its hinges, and put in the safe.", "{boss} looks at it, and asks {old} to wash it off. {old} says no. In forty years he has never said it before.", '@c old+4'],
            ["Wipe it off, before somebody sees", 'agility', "It takes one cloth. {old} watches. He says thank you, and he never quite looks at you again.", "It takes one cloth. The numbers are still there. He had been going over them for years.", '@b old-8']], 'old'],
        ["It has come out who the dead doctor is. It is {rival}. He was only asked to sign, he says, the first time, and to be quick, and there was a scholarship. He is sitting on the edge of an empty bed, and he looks about nineteen.", [
            ["Tell him to write it down", 'guard', "He writes for two hours. He signs it, and stops, and signs it again, and that time it is his own name.", "He writes one line and tears it up. But it was the right line, and you had read it.", '@a rival+5'],
            ["Say that you will forget it, if he will owe you", 'IQ', "His back straightens. He says that he had hoped you were like that. You had, you find, hoped that you were not.", "He says that everybody he owes is in a hat.", '@b rival+5'],
            ["Send him in to {boss}", 'guard', "He is in there for a long time. You can hear nothing. When he comes out he no longer has his gloves, and he goes and picks up a mop.", "He gets as far as the door, and turns, and there is {boss}, who has heard the whole of it, holding two cups of tea.", '@c']], 'rival'],
        ["It is a quarter to six. There are four hats at the gate now, and a van with no name on it. {lead} Forty is sitting up. He says that he is quite ready to go, if it would save trouble. He has done his own tie.", [
            ["Wake everybody up", 'labour', "Thirty-nine of them, on crutches and trolleys and each other, down the main stairs, and out on to the steps, in their nightshirts. {pal} is at the front with her needles. There are too many to count. That is the idea.", "Eleven of them can walk. It is a very small crowd, on a cold morning. It does not move, though, and it knows all the words of the hymn.", '@a@a pal+6'],
            ["Give {boss} the pencil list, and open the window", 'guard', "{boss} reads out all forty-one names, in full, to the street, in the voice that is used for visiting hours. By the thirtieth there are people on every step. One of the hats has sat down in the road.", "{boss}'s voice goes on the ninth. {old} takes the list. He cannot read very well. He knows them.", '@c@c old+5'],
            ["Hold the back gate for the van", 'strength', "It takes four minutes. He says good morning to you on the way past. In the evening there is a telephone call from the ministry, for {rival}, and he puts his hand over it to say: they are very pleased.", "It takes four minutes, and he will not let go of the pencil. You have it in your pocket. You had it there for weeks.", '@b@b rival+5 kid-10']], 'pal'],
    ],
    'ends' => [
        'a' => ['pal', 'strict', "The van went home empty, and it was in the paper, with a picture: thirty-nine nightshirts, and a woman knitting. {boss} has the name on the door and the good teapot. {pal} has the keys. The first rule is on a card by the entrance, in her square hand: everybody who comes in has a name, and if they have not got one we will find them something. Mister Forty does the books. He has beautiful writing. The door of {old}'s cupboard hangs in the hall with nothing on it but names.", 'Woke everybody up.'],
        'b' => ['rival', 'vain', "There is a new wing. It has {rival}'s name on it, very small, as he asked. He has the keys and a car, and is spoken of. {boss} was given a clock. It has never been so quiet at night, or so clean, and there is always one more bed than there are cards. You have good shoes. {kid} has gone. {old} still pushes the trolley, and when it pulls to the left now he lets it, and it goes round and round.", 'Held a gate open for four minutes.'],
        'c' => ['', 'strict', "They did send somebody to arrest {boss}. He had come in with his mother the winter before, and he looked at the floor, and went away again, and nobody else was sent. All of it is in a glass case now, the form and the pencil. {boss} goes round with the lamp every night, and says each name, and waits until it is answered, or until {pal} answers for it. {rival} has the mop. He is very good with it. He is thinking of starting again from the beginning.", 'Opened a window at a quarter to six.'],
    ]],
];
