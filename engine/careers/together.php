<?php
/**
 * LMCodes: what happens between people at work, in any trade (engine/mods/Careers.php picks, CareerFolk.php keeps count).
 *
 * A scene is written as in shifts.php, with two things more: every way may end with what the people think of it ('pal+6 rival-4'), and the
 * scene names whose it is, so that their face can be beside it. {pal}, {rival}, {thief}, {old}, {kid}, {boss}, {firm} and {mate} become names.
 * {pal}, {thief} and {kid} are always she, {rival} and {old} always he; {boss} and {mate} may be anybody, so write round them. Plain text.
 */
return [
// the second and third shifts anybody ever works. The first is the trade's own ('first' in trades/)
'first' => [
    ["Your second shift. {old} has been watching you hold the thing the wrong way round for an hour, and has now brought a chair to do it from.", [
        ["Ask him to show you", 'IQ', "He shows you once, slowly. It takes four seconds and will save you ten years.", "He shows you the way it was done before it was invented.", 'old+8'],
        ["Go on until it works", 'labour', "It works. He folds up his chair with something like regret.", "It works for a moment. He asks you to do that part again.", 'old+4'],
        ["Do it his way, twice as fast", 'strength', "He says nothing at all. {pal} tells you later that this is the most he has ever said.", "You do it his way, at your speed, on to his foot.", 'old+5 pal+2']], 'old'],
    ["Third shift. {rival} says that new people always carry his bag. {pal}, behind him, is shaking her head so hard that her hat moves.", [
        ["Say you will carry it tomorrow", 'guard', "Tomorrow is a day he had not thought of. He carries it himself, to be safe.", "He writes it down. He has a little book for it.", 'pal+3'],
        ["Carry it, to the wrong place", 'strength', "It is at the station. He has a ticket to go and get it, and it is a nice day.", "It was the wrong place. It was also where he was going.", 'rival-3 pal+6'],
        ["Hand him yours", 'guard', "He has walked ten yards with it before he sees. {pal} has to sit down.", "He gives it back, and now he has seen what you have for lunch.", 'rival-2 pal+5 kid+4']], 'rival'],
],
'folk' => [
    // ---- the one who covers for you
    ["You are eleven minutes late. The book says you were here at eight, in {pal}'s handwriting.", [
        ["Thank her, and buy the tea", 'guard', "She takes three sugars and never mentions it. That is how it is done.", "You thank her in front of {boss}.", 'pal+5'],
        ["Do her share of the heavy work", 'strength', "By noon you are even, and she has read half a novel.", "By noon you are both behind, and she has to cover for the pair of you.", 'pal+8'],
        ["Tell {boss} yourself", 'guard', "There is a long pause. You are told that eight and eleven past are nearly the same, once.", "There is a long pause. Now {boss} would like to see the rest of the book.", 'pal-6 old+4']], 'pal'],
    ["{pal} has not been in for two days, and has never missed one. {boss} asks where she is, and everybody looks at you.", [
        ["Say she is fetching something", 'agility', "She comes back with something. You will never know how she knew.", "You are asked what. You say a ladder. There are nine ladders here.", 'pal+6'],
        ["Work both your places", 'labour', "Nobody can find a gap. On Thursday there is a pie on your peg.", "There is a gap. You are standing in it, holding two of everything.", 'pal+9'],
        ["Go and see, at noon, and be back by one", 'agility', "Flu, a cat, and a landlord. You deal with two of them.", "You bring back the flu.", 'pal+10']], 'pal'],
    ["It is {pal}'s birthday. She has told nobody, very clearly, several times.", [
        ["A cake, from everybody", 'IQ', "She cries, blames the dust, and eats the corner with your name on it.", "Two cakes. The other is from {rival}, and larger.", 'pal+6 rival+2'],
        ["Let her go home at three", 'labour', "You and {kid} do the last two hours for her. It is the only present she has ever used.", "She will not go. You do the work and she watches, getting older.", 'pal+7 kid+3'],
        ["Get {old} to play the spoons", 'guard', "It is terrible, and there is dancing.", "It is terrible, and there is {boss}.", 'pal+5 old+5']], 'pal'],
    ["{pal} asks to borrow money until Friday. She is looking at the wall behind you when she says it.", [
        ["Ask what it is for", 'IQ', "Her sister's rent. Between you it turns out there is a cheaper sister.", "She says it does not matter. It does, and now you both know it.", 'pal+3'],
        ["Get her a double shift instead", 'guard', "You ask {boss} as if it were for you. She has it by Friday, and has not had to owe it.", "{boss} gives the double shift to {rival}.", 'pal+7 rival+1'],
        ["Empty your pockets, and look at the wall too", 'guard', "It is not much. On Friday it is back on your peg with a button you had lost.", "It is a tram ticket and a button. She takes the button.", 'pal+9']], 'pal'],
    ["Somebody has said that {pal} is too old for the work. It was said near her, on purpose.", [
        ["Ask who holds the record here", 'IQ', "It is on the wall. It is hers, and it is from last month.", "The record is on the wall. It is {old}'s, from the year of the flood.", 'pal+6'],
        ["Lose a race to her", 'agility', "You lose by a yard, honestly. Nobody says it again.", "You win, by accident. It is the quietest lunch in years.", 'pal+7'],
        ["Say it back, about them", 'guard', "It turns out to be true of everybody in the room.", "It was {boss} who said it.", 'pal+9 rival-3']], 'pal'],
    ["{pal} has written a letter to {boss} about everything that is wrong here. It is nine pages, and all of it is right.", [
        ["Help her cut it to one", 'IQ', "Three things, one page. Two of them are mended by the weekend.", "You cut it to one page. It is now a resignation.", 'pal+6'],
        ["Sign it under her", 'guard', "By night there are fourteen names on it, and one hoof.", "There are two names on it. {boss} reads out yours.", 'pal+9 old+3'],
        ["Carry it in, and stand there while it is read", 'guard', "You stand there for all nine pages. It is the standing that does it.", "On page four you are asked to wait outside. On page six, further outside.", 'pal+10 rival-2']], 'pal'],
    ["{pal} says there are two sorts of day here and that this is the other one. Then something heavy falls over in the next room.", [
        ["Look at her, and wait", 'guard', "She counts to three. There is a second one. Then you both go in.", "She was waiting for you.", 'pal+3'],
        ["Go through the door first", 'agility', "{rival} is under it, unhurt, and explaining. You lift; she takes notes.", "You are now in the next room, and so is the third one.", 'pal+5 rival+4'],
        ["Hold up whatever has not fallen yet", 'strength', "You hold it for as long as she needs, and she does not hurry, because she knows you can.", "You hold it. She did not need you to. It was the wall.", 'pal+7']], 'pal'],
    ["{pal} caught a mistake of yours before {boss} did. It is on your peg, wrapped in newspaper, with a bow.", [
        ["Put it right before anybody is in", 'labour', "By eight it never happened. She winks, with some difficulty.", "By eight there are two of them.", 'pal+5'],
        ["Learn how you did it", 'IQ', "It is a thing your left hand does. You have a word with it.", "You do it again, to see. You see.", 'pal+4 kid+2'],
        ["Hang it where the new ones can see it", 'guard', "You tell it as a funny story. Four people come and own up to the same one.", "You tell it as a funny story. {boss} has never heard it before.", 'pal+6 kid+6']], 'pal'],
    // ---- the one after the same rung
    ["{boss} is thanking {rival} for something. It is something you did, on Tuesday, in the rain.", [
        ["Mention the rain", 'agility', "You ask {rival} how he kept dry. He has to think, and then everybody does.", "He tells the rain part too. He tells it better.", 'rival-3'],
        ["Let him have it, and tell him so", 'guard', "He goes red to the hat. He is oddly careful of you for a week.", "He thanks you, warmly, in front of nobody.", 'rival+8'],
        ["Do it again now, in front of everybody", 'labour', "There is a silence. {boss} looks from you to him, and takes the thanks back.", "It was the rain that made it work.", 'rival-6 old+3']], 'rival'],
    ["{rival} has bet the whole room that he can do your job in half the time. He has asked for somebody to hold his jacket.", [
        ["Hold the jacket", 'guard', "He does it in half the time, and half of it falls off. You help him look for it.", "He does it. He wants his jacket back.", 'rival+4'],
        ["Do his, at the same time", 'agility', "You finish together. It is a draw, and by the end you are both laughing.", "It turns out that his job is quite hard.", 'rival+6 kid+3'],
        ["Take the bet, and do it in a quarter", 'strength', "Nobody saw what you did, including you. He pays in coins, to make it last.", "You do a quarter of it, in the time.", 'rival-6 pal+4']], 'rival'],
    ["There is one good set of tools here, and {rival} has it. He has had it since you said you liked it.", [
        ["Praise it until he is sick of it", 'agility', "By noon he has lent it to you, to be rid of the subject.", "By noon he is quite certain that he was right to take it.", 'rival+2'],
        ["Use the bad ones better", 'labour', "It takes twice the sweat. It is also, {old} says loudly, twice the work.", "The bad ones are bad.", 'old+4'],
        ["Take it while he is talking", 'agility', "He talks for a long time. He finds it back in its place at five, clean.", "He was talking about the tools, and looks down.", 'rival-6']], 'rival'],
    ["{rival} is sitting on the back step with a letter. He folds it very small when he sees you.", [
        ["Sit down and say nothing", 'guard', "After a while he says that it is his father. You sit there until the whistle.", "After a while he says that it is his step.", 'rival+9'],
        ["Do his first hour for him", 'labour', "Nobody asks where he is. He comes in at nine and does your last.", "{boss} asks where he is, and you both answer.", 'rival+8'],
        ["Tell him he can have Friday", 'guard', "It was your Friday. He takes it without a word, and comes back with half a cake.", "It was {pal}'s Friday.", 'rival+10 pal-3']], 'rival'],
    ["{rival} has been telling people that you were in jail for something with a goat.", [
        ["Laugh, and ask what the goat got", 'IQ', "By night it is his goat.", "It was a good goat, says {kid}, and pats your arm.", 'rival+2 kid+3'],
        ["Have a word with him, close up", 'strength', "You straighten his tie as you say it. The goat is not heard of again.", "He says it louder, in case the back of the room missed your part.", 'rival-6'],
        ["Say that it is true", 'guard', "You say it quite calmly. People begin to hold doors for you.", "They want to know the goat's name.", 'rival+3 pal+3']], 'rival'],
    ["You and {rival} have been given one job between you, and one of the two has to be the one who says how.", [
        ["Let him, and do it well", 'labour', "It is his idea and your hands. {boss} knows which was which.", "It is his idea.", 'rival+7'],
        ["Do half each and meet in the middle", 'IQ', "The halves meet. You are both so surprised that you shake hands.", "The halves pass each other.", 'rival+5'],
        ["Say how", 'guard', "You say it once. He looks at it from three sides, and gets on with it.", "You say it four times. So does he.", 'rival-5']], 'rival'],
    ["{rival} has made a mistake that you alone have seen. It will be found at noon.", [
        ["Tell him, quietly, at eleven", 'guard', "He is an hour putting it right. He keeps not saying something to you all day.", "He thinks that you did it.", 'rival+9'],
        ["Put it right yourself", 'agility', "It is done before he turns round. {old} saw, and tips his hat.", "It is done as he turns round. It looks bad, with the hammer.", 'rival+5 old+4'],
        ["Go and stand by {boss} at noon", 'IQ', "You say nothing. You are only there, looking helpful, next to it.", "At noon {boss} asks you how long you have known.", 'rival-9 pal-3']], 'rival'],
    ["There is going to be one new rung before the year is out. {rival} tells you this as if it were his birthday.", [
        ["Wish him luck, and mean half of it", 'guard', "He can tell which half. He nods. It is almost a treaty.", "He would like to know which half.", 'rival+5'],
        ["Ask {old} what they look for", 'IQ', "He tells you. It is not what {rival} is polishing.", "He tells you what they looked for in the year of the flood.", 'old+4'],
        ["Say that you know, and who it is for", 'guard', "You do not know. He does not sleep. The work he does tomorrow is dreadful.", "He knows too. He has seen the list, and you have not.", 'rival-7']], 'rival'],
    // ---- the one who helps herself
    ["There are supposed to be a dozen. There are eleven, and {thief} is whistling.", [
        ["Count again, aloud, slowly", 'agility', "By the time you reach eleven there are twelve. She has stopped whistling.", "By the time you reach eleven there are ten.", 'thief-3'],
        ["Say that you must have dropped one", 'guard', "She looks at you for a while. The next day there is an orange on your peg.", "It comes out of your wages, and she still gives you the orange.", 'thief+9'],
        ["Ask her to turn out the bag", 'strength', "There are four in it. She puts them back one at a time, telling you about her mother.", "It is all hers: a comb, a lemon and a very old photograph of a dog.", 'thief-9 old+3']], 'thief'],
    ["{thief} wants you to stand by the back door for five minutes this evening and think about something else.", [
        ["Have a cough instead", 'guard', "A cough can mean anything. She takes it well.", "Your cough brings {boss}, with a remedy.", 'thief-2'],
        ["Think about something else", 'guard', "You think about the sea. It takes five minutes, and there is an envelope with a stamp on it for your collection.", "You think about it so hard that somebody comes to ask what is wrong.", 'thief+9 pal-3'],
        ["Stand by the front one, and be interesting", 'agility', "You juggle. Nobody knew you could, least of all you.", "Everybody goes out by the back, to avoid you.", 'thief+7 kid+3']], 'thief'],
    ["{boss} has set a trap for whoever is taking things: a new lock, a line of flour, and a bell. {thief} is about to go off for her tea.", [
        ["Talk loudly about flour", 'agility', "You talk about bread. She turns round in the doorway and takes up baking.", "You talk loudly about flour, standing in it.", 'thief+7'],
        ["Say nothing", 'guard', "The bell rings at four. It is {rival}, looking for the thief.", "The bell rings at four. She looks at you all the way out and all the way back.", 'thief-6'],
        ["Ring the bell yourself", 'agility', "You say you were testing it. It is agreed to be a good bell, and everybody is warned.", "You are found in flour to the knee, saying that you were testing it.", 'thief+9 rival-2']], 'thief'],
    ["{thief} has brought you a present. It is a good one. It still has somebody's initials on it.", [
        ["Thank her, and say it is the wrong size", 'guard', "She changes it for one with no initials. You had not meant that.", "It is an umbrella.", 'thief+3'],
        ["Give it back to the initials", 'agility', "You leave it where they will find it. They tell everybody that there is still some good in people.", "They come round the corner while you are leaving it.", 'thief-4 pal+4'],
        ["Ask her to teach you how", 'agility', "She is pleased. In one hour you have your own watch four times.", "In one hour she has your watch.", 'thief+8']], 'thief'],
    ["The police are in the office, being given tea. {thief} has gone a colour that you have not seen on her before.", [
        ["Give her your coat and your lunch hour", 'guard', "She goes out as you. You eat her sandwiches. It was about a lost dog.", "It was about a lost dog. She has not brought back the coat.", 'thief+9'],
        ["Go in and ask what they want", 'guard', "A lost dog. You all look for it. She finds it, and is thanked by a sergeant.", "They want to know who you are, to begin with.", 'thief+6'],
        ["Carry the box out past them", 'strength', "You ask one of them to hold the door. He does.", "One of them offers to take the other end.", 'thief+10 old-3']], 'thief'],
    ["The money for {old}'s present has gone out of the tin. {thief} is the first to say how dreadful it is.", [
        ["Pass the tin round again, and watch it", 'IQ', "It comes back with more in it than there was. One of the notes is folded the way she folds them.", "It comes back without the lid.", 'thief-1 old+3'],
        ["Tell her what it was for", 'guard', "She did not know. She sits down. In the morning the tin is full, and so is the drawer beside it.", "She says it again, with her hand on her heart. It is a good heart. It rattles.", 'thief+4 old+5'],
        ["Make the present yourself", 'labour', "It takes you all of lunch and some of your thumb. He keeps it on the shelf over his hook.", "He thanks you, and asks what it does.", 'old+8']], 'thief'],
    ["{thief} says that everybody here takes something. She takes things. {boss} takes the rest. She asks what you take.", [
        ["The wage", 'guard', "She thinks that this is the saddest thing she has ever heard, and buys you a drink.", "She asks how much it is, and laughs until {pal} comes.", 'thief+3 pal+2'],
        ["My time", 'agility', "She looks at you with new respect. It is the only thing here she has not thought of.", "She has your watch out again before you have finished the word.", 'thief+6'],
        ["Notes", 'guard', "There is a silence. Several things find their way back to the shelf that week.", "There is a silence, and your notebook is gone.", 'thief-7 old+3']], 'thief'],
    ["{thief} has been given the keys for the week. It was {boss}'s own idea. She is holding them as if they were hot.", [
        ["Offer to carry them for her", 'guard', "She hands them over with a long breath. Not one thing goes missing, and she cannot stop telling people.", "She says that this is the nicest anybody has ever asked.", 'thief+4'],
        ["Tell her she will be good at it", 'guard', "She is terrible at it, and proud. The spoons are counted twice a day.", "She is good at it. That is how the piano went.", 'thief+8'],
        ["Change the good lock before six", 'labour', "Your screwdriver is still warm when she tries it. She laughs. She would have done the same.", "You have locked yourself in with the good things. She lets you out, after a while.", 'thief-3 pal+3']], 'thief'],
    // ---- the one who has been there since the building
    ["{old} is telling the one about the winter of the two wolves. It has eleven minutes to go, and there is work waiting.", [
        ["Listen, and work", 'labour', "The work is done at the second wolf. He thinks that he has inspired it.", "You put a wolf where a crate should be.", 'old+5'],
        ["Ask what happened to the wolf", 'IQ', "Nobody has ever asked. He stops. He tells you, and it is quite another story.", "There were two wolves. He starts again.", 'old+8'],
        ["Finish it for him", 'guard', "You do the wolves, the ice and the priest. He wipes his eyes. He says you have it right.", "You get the wrong wolf.", 'old+4 kid+3']], 'old'],
    ["{old} cannot see to do the small work any longer, and is doing it anyway, by touch.", [
        ["Move the lamp nearer, without a word", 'agility', "He goes on. A minute later he moves it nearer still.", "He asks who has moved the lamp.", 'old+6'],
        ["Do the small ones after he has gone", 'labour', "In the morning he says that he is getting faster.", "In the morning he says that somebody has been at his work, and it is not up to his standard.", 'old+7 pal+2'],
        ["Ask him to teach you by touch", 'agility', "Eyes shut, his hands over yours. By five you can feel what you used to look for.", "Eyes shut, you hammer something. It is him.", 'old+10']], 'old'],
    ["{boss} has told {old} that he is not needed on Mondays any more. It is Monday. He is here.", [
        ["Give him something to do", 'agility', "You ask him to check yours. He finds a fault, and is happy until evening.", "He finds eleven.", 'old+6'],
        ["Tell {boss} what he does on Mondays", 'guard', "It is a long list and you make up only half of it. He is needed on Mondays.", "{boss} asks to see the half that you made up.", 'old+9'],
        ["Say nothing, and walk him in", 'strength', "You take one arm and {pal} takes the other. {boss} looks at the three of you, and at the clock, and goes back in.", "He does not need walking, he says, and he is right: you do.", 'old+8 pal+4']], 'old'],
    ["{old} has found the mark he cut in the doorpost on his first day. It is at the height of a child.", [
        ["Ask how old he was", 'guard', "Nine. He tells you the rest of it, sitting on the step, and the work goes on round you.", "He does not know. He looks at it for a long time, and then at you, and goes for a walk.", 'old+7'],
        ["Cut yours beside it", 'agility', "Yours is higher up. His is deeper. He lends you the knife he did it with.", "You cut through the post. It turns out that it was holding up a shelf.", 'old+8'],
        ["Stop {boss} painting over it", 'strength', "You stand in front of it until the paint has dried on the brush.", "You are now the same colour as the door.", 'old+9 pal+3']], 'old'],
    ["{old} swears that there is a room here which is not on the plan. {boss} has had enough of the room.", [
        ["Pace it out, inside and out", 'IQ', "There are nine feet that nobody can account for. He sits down and laughs.", "There are nine feet. It is the wall. It is a very good wall.", 'old+7'],
        ["Knock along the wall", 'strength', "One of the knocks is different. Behind it: a chair, a lamp and a calendar.", "One of the knocks knocks back. It is {rival}, on the other side, looking for the room.", 'old+9 rival+2'],
        ["Tell him that you believe him", 'guard', "It was all he wanted. He gives you the key. It is a real key.", "He asks how you can, when you have not even looked.", 'old+5']], 'old'],
    ["The clock over the door has stopped and {old} says that it stopped once before, on the day of the accident. Nobody will walk under it.", [
        ["Walk under it", 'guard', "You walk under it, twice, whistling. By the third time {kid} is behind you.", "You walk under it. A spring comes out, and so does everybody else.", 'old-2 kid+5'],
        ["Mend it", 'labour', "A dead moth in the works. You put it in a matchbox, and he buries it.", "You mend it. It now goes the other way.", 'old+6'],
        ["Ask him about the accident", 'IQ', "He tells you the three names. You wind it together, and it goes.", "He tells you. Nobody does very much work after that.", 'old+8 pal+2']], 'old'],
    ["{old} says he can do the thing that nobody has done since he last did it. He is seventy, and taking off his jacket.", [
        ["Bet on him", 'guard', "He does it. He does it slowly, as if it had been waiting for him. You win a coat.", "He does most of it. You help him look for the rest of his teeth.", 'old+8'],
        ["Stand where he will fall", 'strength', "He does not fall. On the way past he says: I saw you there.", "He falls on {rival}. You were on the wrong side.", 'old+6 rival-2'],
        ["Ask to try it first", 'agility', "You nearly do it. He puts his jacket on again and spends an hour telling you about nearly.", "You do not nearly do it. He puts his jacket over you.", 'old+7']], 'old'],
    ["{old} leaves his dinner on the wall for a cat. There has been no cat for some years. {rival} has been eating it.", [
        ["Bring a cat", 'agility', "It takes an hour, and some skin. He says that it has grown.", "It takes an hour. It is a fox. He says that it has changed.", 'old+10 rival-2'],
        ["Have a word with {rival}", 'guard', "He did not know. He leaves half his own there the next day.", "He says that it was very good, and is it cat?", 'old+4 rival+3'],
        ["Eat with him", 'guard', "He puts out three plates, one of them small. You talk about how the cat is.", "He asks you to move. You are in the cat's place.", 'old+8']], 'old'],
    // ---- the one who started after you
    ["{kid} has done the whole morning's work backwards. It is very neatly done.", [
        ["Help her turn it round", 'labour', "By two it faces the right way, and she has only cried once, and it was you who cried.", "By two it is sideways.", 'kid+7'],
        ["Tell her about yours", 'guard', "You tell her what you did on your second shift. She laughs so much that she does the rest by four.", "You tell her. She had not heard about that. Now everybody has.", 'kid+8 old+2'],
        ["Tell {boss} it is a new way", 'IQ', "{boss} walks round it twice, and asks why we have not always done it so.", "{boss} walks round it twice, and asks for the name of the person whose new way it is.", 'kid+7']], 'kid'],
    ["{kid} has a question. It is a good one, and nobody here has ever been able to answer it.", [
        ["Say that you do not know", 'guard', "She stares. She has never heard a grown person say it. She trusts everything you tell her from then on.", "She asks {rival}, who does not know either, and tells her.", 'kid+7'],
        ["Find out, together", 'IQ', "It takes the whole of lunch and an encyclopaedia with no letter M. The answer is under L.", "It begins with M.", 'kid+9'],
        ["Try it and see", 'strength', "The answer is: about eleven feet.", "The answer is on fire.", 'kid+8 old-2']], 'kid'],
    ["{kid} wants to go home. She does not say so. She has put her coat on to see how it feels.", [
        ["Tell her that it gets better", 'guard', "You say when, and how. She hangs the coat up on the hook next to yours.", "She asks when it got better for you. You are still thinking at five.", 'kid+7'],
        ["Give her the thing she is good at", 'IQ', "You swap. She does yours in an hour, singing, and you find out how bad hers is.", "She was good at it until you told her so.", 'kid+8'],
        ["Do the horrible job for her", 'labour', "Nobody asks why you smell like that. She knows.", "It was the only job here she liked.", 'kid+6 pal+2']], 'kid'],
    ["{rival} has sent {kid} for a left-handed screwdriver. She has been gone for two hours.", [
        ["Go and look for her", 'agility', "You find her four shops away, explaining it to a third manager. You go back together, by way of a cake.", "You pass her on the way. Now you are lost, and she has the screwdriver.", 'kid+7'],
        ["Find him a left-handed job", 'IQ', "It is under the floor, and it is wet. He finds that he is right-handed after all.", "He does it well. He is left-handed.", 'kid+6 rival-5'],
        ["Make one", 'labour', "You bend the handle, and paint an L on it. She brings it in on a cushion. {rival} signs for it.", "You bend the only screwdriver.", 'kid+9 rival-2 old+3']], 'kid'],
    ["{kid} has been doing your job while you were at lunch. She has done it better.", [
        ["Say so", 'guard', "She does not know what to do with her face. You see somebody grow an inch, and it costs you nothing.", "You say so. {boss} was behind you, and agrees.", 'kid+9'],
        ["Ask her to show you", 'IQ', "It is a trick of the wrist. It saves you an hour a day, for ever.", "It is a trick of the wrist, and it is her wrist.", 'kid+8'],
        ["Race her", 'strength', "You win by a nose. It is your nose. She holds the cloth to it.", "She wins, and is so sorry about it that you have to have a sit-down.", 'kid+6']], 'kid'],
    ["{kid} has seen {thief} put something in her bag, and has come to ask you what a person should do.", [
        ["Ask what she thinks", 'IQ', "She thinks for a day. Then she tells {thief} that she saw. It is all back on the shelf by night.", "She thinks that you should do something.", 'kid+6 thief+2'],
        ["Say you will see to it", 'guard', "You see to it. Nobody learns how, and she looks at you a little as if you were a building.", "You say you will. She watches you, all week, not seeing to it.", 'kid+7 thief-3'],
        ["Say that you have seen nothing, and nor has she", 'guard', "She nods slowly. She is better at it than you are. You feel bad until Thursday.", "She says that she has excellent eyesight. She says it to {boss}.", 'thief+8 kid-6']], 'kid'],
    ["{kid} is stuck. She is really stuck, in a real hole, and only her boots are out.", [
        ["Tell her to breathe out", 'IQ', "She breathes out. She comes out. She asks if you could tell anybody it was a rat.", "She breathes out, and goes further in.", 'kid+6'],
        ["Butter", 'agility', "It takes a pound of it, from {old}'s lunch. She squeaks for a week.", "She is now stuck, and you cannot hold her.", 'kid+7 old-1'],
        ["Take the wall away", 'strength', "She walks out through the place where it was, thanking everybody.", "It was {boss}'s wall.", 'kid+9 pal+2']], 'kid'],
    ["It is {kid}'s first pay day. She has it in her hand, and has not been told about the stoppages, the boots or the tin for the Mayor's horse.", [
        ["Walk her to the bank", 'guard', "Straight there, no stopping. {rival} is left standing with the tin.", "The bank is shut for the Mayor's horse.", 'kid+6 rival-1'],
        ["Read her slip through with her", 'IQ', "There are boots on it twice. You have a talk with the office, and she has a third of it back.", "There are boots on it twice. There are two of her feet, the office says.", 'kid+8'],
        ["Tell them what you think of the horse", 'guard', "The tin is never seen again. The horse, it turns out, died in the spring.", "The Mayor is having his boots done in the office.", 'kid+7 old+3']], 'kid'],
],
// a shift done beside another player. {mate} is a real person: nothing here may be about what they are like
'mates' => [
    ["There are two of you on it today: you and {mate}. It is a job for three.", [
        ["Take an end each", 'strength', "You find the same step without counting. It is done by noon.", "You both take the same end."],
        ["Sort out who does what first", 'IQ', "Five minutes of pointing saves you an hour.", "Five minutes of pointing, and now you are both pointing."],
        ["Do two shares, so that it is three", 'labour', "Nobody can say afterwards who did two.", "You both do two. There is one left over."]]],
    ["{mate} throws you something without looking. It is heavy, and it is already in the air.", [
        ["Get under it", 'strength', "You have it. You throw back the next one the same way.", "You are under it."],
        ["Step aside and let it land in the barrow", 'agility', "It rings like a bell. Nobody will believe either of you.", "It lands beside the barrow, and then the barrow goes."],
        ["Catch it with one hand", 'agility', "You say nothing. {mate} says nothing. It is the best moment of the week.", "You say something."]]],
    ["The whistle has gone, and you and {mate} have one thing left to finish. There is nobody here to see it.", [
        ["Finish it", 'labour', "Ten minutes. You turn off the lamp together.", "Forty minutes, and the lamp turns itself off."],
        ["Finish it properly", 'labour', "It is the best one there is, and nobody will ever know. You both do.", "You take it apart to do it properly. It is now tomorrow."],
        ["Finish it, and sign it underneath", 'agility', "Two names, where nobody will look for thirty years.", "You sign it while it is wet."]]],
    ["{boss} wants two volunteers. Everybody else has taken a step back, and that leaves you and {mate}.", [
        ["Look pleased", 'guard', "It is a good job, as it happens. The others look at their feet.", "It is the drains."],
        ["Ask what it is for", 'IQ', "Nobody can say. It is taken off the list, and you are both given tea.", "You are told, at length, by a person with a chart."],
        ["Take two steps forward", 'guard', "{mate} takes them with you. {boss} looks from one to the other, and picks {rival}.", "There is a hole there. That is what it is about."]]],
    ["You and {mate} have both been told, in private, that the other one is in charge.", [
        ["Compare notes", 'IQ', "You laugh for a minute, and then nobody is in charge and it goes very well.", "You compare notes. Neither of you is on them."],
        ["Take the orders nobody is giving", 'labour', "You each do as the other seems to want. {boss} watches from the window, baffled.", "You wait for each other until three."],
        ["Toss a coin", 'agility', "It lands on its edge. You take it as a sign, and share it.", "It rolls down a drain. Now there are two of you after it."]]],
    ["Somebody has to go up and somebody has to hold the ladder. {mate} has looked at you, and then at the ladder.", [
        ["Hold the ladder", 'strength', "It does not move. {mate} does not look down once.", "You sneeze. It is discussed, from up there, for some time."],
        ["Go up", 'agility', "You are up and down before the kettle. You did not look down either.", "You look down."],
        ["Find a second ladder", 'IQ', "You do it from both ends, and shake hands at the top.", "Two ladders, and nobody holding either."]]],
],
// asks at the end of a shift that can come to any trade; as 'offers' in shifts.php, with what the people make of it if it is taken
'offers' => [
    ["{thief} has a friend with a van, and one evening a week when nobody counts. She has thought of you.", "Help load the van", "The van goes. She counts out your half twice, which is once more than usual.", "The friend with the van is asked for his papers. He has yours.", 'thief+8'],
    ["A man who says he is an inspector would like to be shown the way out by the back, with his case, which was lighter when he came.", "Show him the way", "He tips you as if you were a hotel.", "There is a real inspector at the front. They have the same case.", ''],
    ["Somebody will pay for the page of the book with yesterday's names on it.", "Tear out the page", "It comes out along the fold. Yesterday was a quiet day, in the end.", "{old} knows how many pages there were. He numbered them.", 'old-4'],
    ["{rival} has a plan, and it needs two people and no questions. He would sooner it were anybody else.", "Ask no questions", "It works. You do not look at each other for a week.", "It needed one question.", 'rival+7'],
    ["The night watchman's dog has been given a very large bone, and there is another one here for you.", "Take yours", "Something goes over the wall. The dog does not look up, and nor do you.", "The dog finishes early.", ''],
    ["{thief} says that it is not stealing if they were going to throw it away. They were not going to throw it away.", "Carry one end of it", "It is heavier than it looks, and worth more than it weighs.", "They were going to use it at four o'clock.", 'thief+7 pal-3'],
],
// a card under the cup: another firm would have you. {other} is the firm, {post} what you would be there
'poach' => [
    "There is a card under your cup. {other} would have you as {post}, from tomorrow, and nobody would think the worse of you. {pal} has seen it, and is looking hard at something else.",
    "A person you have never met holds the door for you, and falls in beside you. {other} has been watching how you work. There is a chair there with nobody in it: {post}.",
    "{old} has a message, and does not like it. {other} asked him who the good one was. He says that he told them the truth, and that he is sorry. It is for {post}.",
],
'poached' => ["{pal} ties your apron round the lamp outside, where you can see it from the road. {rival} is in your place before you have reached the corner.",
    "{boss} hears it from somebody else, and stands at the window. {kid} runs after you with your cup. It has been washed.",
    "You say it quickly, by the door. {old} shakes your hand twice, once for himself and once for the building. {boss} does not come out."],
'left' => ["{pal} makes a speech. It is four words long, and she cannot finish it. {old} has carved your name on the underside of the bench, with the date, and a boat, or possibly a duck.",
    "They have had a collection. {thief} was in charge of it, and it is all there; she makes you count it. There is a watch. It is your own watch. You had not missed it.",
    "{boss} comes out in a clean collar, looks at the clock, and says that there will always be a hook. {kid} has already put a piece of paper on it that says so."],
'walked' => ["You hang up the coat with somebody else's name in it. {pal} says to look in. Everybody always says it, and one or two do.",
    "Nobody makes a speech. {rival} holds the door, and it is hard to say how he means it.",
    "It is the middle of the day. The work goes on round the place where you were, like water, and then it closes over."],
'cold' => ["{boss} does not look up. Your cap is handed to you by somebody who has been told to hand it to you. Only {pal} says anything, and it is very short.",
    "You leave by the side. {rival} has started to whistle, and nobody tells him not to."],
'sacked' => ["{boss} reads it out from a piece of paper, in front of everybody. {pal} looks at her boots. {kid} looks at you, as if it might be a joke and you would tell her when.",
    "Your things are in a box. It is a small box. {thief} has put an orange in it, and cannot meet your eye, because it should have been her.",
    "It takes a minute and a half. {old} opens the door for you. He says that he was sacked from here twice, and that the second time was his own fault."],
// what is written about somebody: it goes to the next firm
'refs' => [
    'well' => ["Came on time and left on time and was missed in between.", "Give them the heavy end. They will ask for it.", "We had to hire two people, and one of them cries.", "Honest, quick, and kind to the old men. We would have them back tomorrow.", "I have not written one of these before that I meant."],
    'poached' => ["Good enough to be stolen, and was.", "I hope that they are very happy. I hope that it rains on them.", "Will be excellent for you until somebody offers more.", "You have taken the best one. Enjoy the others."],
    'plain' => ["Was employed here. Is not now.", "Did the work, and drank the tea.", "Present on most days, and in most rooms.", "I can confirm the spelling of the name."],
    'cold' => ["You will be lucky to get this person to work for you.", "Never late on pay day.", "I would sooner not say, and would thank you to notice it.", "Left. It improved the light."],
    'sacked' => ["Count the spoons.", "Has light fingers and heavy boots, and used both.", "Left suddenly, by the front door, with some of the back door.", "Do not. That is all. Do not."],
],
// the day itself: how each temper says yes, and how it says no
'day' => [
    'strict' => ['yes' => ["{boss} turns the pages of the book, forwards and then back, and at the end of it takes the cap off a pen.", "You are looked at from the boots up. It stops at the eyes. Start on Monday, you are told, and today is Monday."],
        'no' => ["{boss} finds one line in the book, and puts a finger on it, and leaves it there until you have gone.", "The rules are read to you. You had not known that there were so many. Then the door is held open."]],
    'vain' => ['yes' => ["{boss} says that it was always the plan, and whose plan it was, and that one does so like to be proved right.", "You are told that you remind {boss} of somebody. The mirror is consulted. Yes."],
        'no' => ["{boss} listens with great kindness, to something else.", "You are told a story about how {boss} got on. It has no part in it for you."]],
    'greedy' => ['yes' => ["{boss} does a sum on the blotter, does it again, and says a word. Then you are given the job, before the sum gets worse.", "There is a long sigh, like money leaving. It is yours."],
        'no' => ["{boss} asks what is wrong with what you have, and lists it, with prices.", "The drawer is opened, looked into, and shut again. It says no better than {boss} could."]],
    'dry' => ['yes' => ["{boss} says that the other candidates were a chair and {rival}, and that the chair had the better reference.", "You begin to explain. {boss} lifts one hand. It has been yours since Tuesday. Nobody could find you to say so."],
        'no' => ["{boss} corrects your grammar, agrees with your argument, and says no.", "You are asked whether that was the whole of it. It was. There is a nod, as at a small funeral."]],
],
'beat' => ["{rival} looks at yours for a long time. Then he turns his own to the wall.", "{rival} shakes your hand in front of everybody. It hurts a little, and it is meant to.", "{rival} has already put his coat on. He says that the light was better on yours."],
'lost' => ["{rival} is told the same. You find yourselves on the same step, not talking, sharing a match.", "{rival} was next in the line, and got the same clock and the same face. It is some comfort.", "The two pieces are left side by side on the desk. In the evening somebody has turned them so that they face each other."],
];
