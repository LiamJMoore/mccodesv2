<?php
/**
 * LMCodes: visitors who are the very person it was done to, and what a chase, a stolen car or a house that was broken into brings. Written like
 * engine/living/callers.php, which see. `from` is one of the seeds in MCC_DEEDS: conned, house, returned, sprung, chase, car, and beat, mugged and spared
 * beside the scenes that are there already.
 *
 * More that `if` can say here:
 *   them        it is the person themselves at the door: whoever was conned, lived there, got out, or the resident who was fought. Never a real player
 *   who:gant    and it is this one of them (the key in engine/con/marks.php or engine/yard/folk.php)
 *   met         they have been to the door before. {last} is then the answer they were given, in its own words
 * What is said can be written twice, for somebody who never suspected ('fond') and for somebody who knows what you did ('knew'). The choices are the
 * same, so they are about what this person is like, and not about who knows what.
 * bond+2 in what comes of a choice is what that resident thinks of the player from then on (engine/mods/ResidentLife.php).
 * In a house {who} is the best of what was taken.
 */
return [
    // ------------------------------------------------------------ the twelve people worth conning
    'con_pomfret' => ['conned', 'them who:pomfret', 'What is in the tins', [
        'fond' => 'Sir Barnaby has found you, to say that he does not hold it against you. The two of you were robbed together, as he sees it. But eleven people on Dock Street have had a letter from a lawyer, asking them what is in his tins, and he cannot think who else to turn to.',
        'knew' => 'Sir Barnaby taps his ring on your table, twice, and for once there is no number after it. "I know what you are," he says. "I have told nobody. How would it look?" Then he tells you about eleven people on Dock Street, and a lawyer\'s letter about his tins. He needs a liar, and you are the best that he has met.'], [
        ['Write him an answer', 'energy:6', 'By the end of it the tins are a tradition. He pays you by the page, and asks for more pages.', 'm+5 money+3 street-4', '', ''],
        ['Go to Dock Street and tell them what he pays for silence', '', 'Nine of them were being paid, and two were not. They have hired a hall.', 'street+7 money-5 press+2', '', ''],
        ['Offer to eat a tin in public', 'odds:55 +10:skill:skin +10:level>=15', 'You get through it, in front of a photographer. You will never say what it was.', 'm+8 press+3', 'You get through half of it.', 'hosp:20 press+2'],
    ]],
    'con_vasser' => ['conned', 'them who:vasser', 'Cinder Row', [
        'fond' => 'Mrs Vasser looks at your doorstep as if somebody had left it there. She has forgiven you your bad luck. A ceiling has come down in the twelfth of her forty houses, and the rest have stopped paying until she looks at it. She would like somebody who knows that sort of person to go and speak to them.',
        'knew' => 'Mrs Vasser will not sit. "I was made a fool of by somebody with taste," she says. "I find that I can bear it." What she cannot bear is Cinder Row, where a ceiling has come down, and forty houses have stopped paying until she looks at it. "You talk to people," she says. "Go and talk to those."'], [
        ['Collect the rents for her', 'odds:70 +15:gang', 'They pay. One of them pays in eggs. You bring her the eggs.', 'm+6 money+4 street-7', 'They had been expecting somebody, and they had kept the ceiling to throw.', 'hosp:15 street-3'],
        ['Tell the tenants which bank she uses', '', 'There is a queue outside it on Monday, forty long, and every one of them has a question. The ceiling is up by Thursday.', 'street+8 money-5', '', ''],
        ['Sell her the name of a plasterer', '', 'She pays you for it, and then turns your teaspoon face down.', 'm+3 union+2', '', ''],
    ]],
    'con_braddle' => ['conned', 'them who:braddle', 'A stolen ham', [
        'fond' => 'The Judge winds his watch, which does not go, and says that he is glad to see you none the worse for that wretched business. He gave a man four years once for a stolen ham. The man comes out on Friday, and has written to ask after it. The Judge would sooner that somebody else met him.',
        'knew' => '"I could have you up in front of me by Monday," says the Judge, winding a watch that does not go. "I should have to say why." So he has come about something else. He gave a man four years once for a stolen ham. The man comes out on Friday, and has written to ask after it.'], [
        ['Meet the man at the gate, for a fee', 'energy:5', 'He only wants to know whether it was a good ham. You tell him that it was. He thinks about that all the way to the tram.', 'm+4 law+2 x+1', '', ''],
        ['Meet the man at the gate, with a ham', 'm-2', 'He looks at it for a long time. "I never took the first one," he says.', 'street+7 x+1', '', ''],
        ['Tell the Courier where the first ham went', '', 'It went into the record as evidence, and out of it as supper. They print the recipe.', 'press+7 law-5', '', ''],
    ]],
    'con_odile' => ['conned', 'them who:odile', 'Eight hundred jars', [
        'fond' => 'Madame Crane leaves half a biscuit in your saucer, facing in, and is sorry for you in a general way. Eight hundred jars of her celebrated cream have turned. She remembers you as somebody who could get people to look at something else.',
        'knew' => '"You have a gift," says Madame Crane, who knows what you did, and has left half a biscuit in your saucer. "I have lard." Eight hundred jars of her celebrated cream have turned. She thinks that the two of you might call it quits over them.'], [
        ['Sell it as boot polish', 'odds:70 +10:union>=25 +10:level>=10', 'It is the best boot polish that the docks have ever had. You think it kinder not to tell her how good.', 'm+7 union+2', 'It takes the shine off. Then it takes the boots off.', 'm-2 union-3'],
        ['Write her a new label', 'energy:6', '"As refused by a Queen." It has sold out by Saturday.', 'm+5 press-2', '', ''],
        ['Tell the chemists what is in the jar', '', 'Lard, violets, and a photograph of somebody else. The somebody else calls round to thank you.', 'street+5 press+3 money-3', '', ''],
    ]],
    'con_hobday' => ['conned', 'them who:hobday', 'All of the flour', [
        'fond' => 'Mr Hobday smells the coin that you have given him for the meter, and puts it in his own pocket. He bears you no ill will. He has bought all of the flour again, he says, every sack that there is, and he needs somewhere dry to sit on it until people are hungry.',
        'knew' => 'Mr Hobday looks you over, as he would a melon that had turned out badly. He does not bring up the money. He has bought all of the flour again, every sack that there is, and it has struck him that somebody who could hide a thing from him could hide it from anybody.'], [
        ['Find him a warehouse', '', 'It is dry, and locked, and a long way from anywhere that anybody eats.', 'm+5 money+4 street-6 push:food:+0.03', '', ''],
        ['Find him a warehouse, and give the Mission the address', 'm-1', 'They come with barrows, in the night, singing. They leave him a calendar.', 'street+9 money-6 push:food:-0.03', '', ''],
        ['Cut yourself a slice of bread and say no', '', 'He watches every mouthful. You have never seen a man come so near to understanding something.', 'street+2 x+1', '', ''],
    ]],
    'con_blandish' => ['conned', 'them who:blandish', 'Eleven medals', [
        'fond' => 'The Colonel moves your chair an inch to the left before he sits in it, and calls you a comrade. On Sunday he leads the veterans through the city, with all eleven of his medals on. One of the veterans has a list of who was given what.',
        'knew' => 'The Colonel moves your chair an inch to the left and sits in it. "You are a fraud," he says. "I say so as one soldier to another." On Sunday he leads the veterans through the city, with all eleven of his medals on. One of the veterans has a list of who was given what.'], [
        ['Take the list', 'brave:3 odds:70 +10:skill:fingers +10:skill:shoes', 'It is written on the inside of a cardboard sole. You can see why somebody kept it.', 'm+7 old+2 street-4', 'He is eighty, and he has one good leg. He also has two sticks.', 'hosp:20'],
        ['Stand beside the old man on Sunday', 'energy:4', 'He does not read it out. He only holds it up. By the bandstand the Colonel is wearing two.', 'street+6 press+4 money-2', '', ''],
        ['Sell the Colonel some more medals', '', 'He takes three, and asks whether there is one for patience.', 'm+4', '', ''],
    ]],
    'con_peverell' => ['conned', 'them who:peverell', 'The second spring', [
        'fond' => 'Miss Peverell hums three notes, going down, and says that she has not given it another thought. She sold a village its own water last year. Now the village has found a second spring, somewhere up behind the church, and she would so like to have found it first.',
        'knew' => 'Miss Peverell is not humming. "We always knew a thief when we saw one," she says. "We generally made him an earl." She sold a village its own water last year. The village has found a second spring, and she means to have bought it before they have drawn a map.'], [
        ['Draw her a map to the wrong one', 'energy:5', 'She buys a bog. She will sell that as well, in time, but it will take her a year.', 'm+4 street+4 money-3', '', ''],
        ['Draw her a map to the right one', '', 'She pays at once, which should have told you something.', 'm+6 money+3 street-7', '', ''],
        ['Take the village the price of a lawyer', 'm-3', 'They ask you to stay to supper. The water is very good.', 'street+8 x+1', '', ''],
    ]],
    'con_gant' => ['conned', 'them who:gant', 'The brass handles', [
        'fond' => 'Mr Gant folds your newspaper into a very small box with a lid. He was sorry, he says, about your loss, and he means the both of you. A family has asked to see the handles again, the day after. There is only the one set. It is forty miles off, on somebody else.',
        'knew' => 'Mr Gant folds your newspaper into a very small box, and puts nothing in it. "I bury people," he says. "I had never taken it personally before." But since he is here: a family has asked to see the handles again, the day after. There is only the one set, and it is forty miles off, on somebody else.'], [
        ['Drive all night for the handles', 'energy:10 odds:75 +10:skill:road', 'You are back by eight, and they shine. He pays by the mile.', 'm+7', 'You are back by eight, with the wrong handles. They say PUSH.', 'street-2 m+1'],
        ['Tell the family why he is late', '', 'It gets about. All eleven branches have somebody in them by noon, asking to see the handles.', 'street+6 press+3 money-4', '', ''],
        ['Buy him a second set', 'm-2', 'He holds them to the light. For a moment, you think, he considered leaving them on.', 'money+3 old+3 x+1', '', ''],
    ]],
    'con_felsing' => ['conned', 'them who:felsing', 'There is a station', [
        'fond' => 'The Baron taps his ash into the turn-up of his own trousers, and embraces you as a fellow sufferer. Nine hundred schoolteachers own a railway across a marsh, thanks to him. On Saturday they are coming to ride on it. There is a station. He wonders whether you know anybody with a train.',
        'knew' => 'The Baron taps his ash into the turn-up of his own trousers. "You took my money with such feeling," he says. "I have told everybody that it was the exchange rate." On Saturday nine hundred schoolteachers are coming to ride on a railway that he sold them. There is a station.'], [
        ['Borrow him a train', 'brave:4 odds:65 +10:union>=25 +10:gang', 'It goes forward for eighty yards, and then back, and they sing the whole way.', 'm+8 union-2 money+2', 'It goes forward for eighty yards, and then down.', 'hosp:25 money-2'],
        ['Meet the schoolteachers at the station', '', 'You explain it to them, slowly, on a blackboard. They give him three out of ten.', 'street+5 press+4 money-4', '', ''],
        ['Sell them tea while they wait', '', 'It is a long wait, and they are very good about it.', 'm+4', '', ''],
    ]],
    'con_mortlake' => ['conned', 'them who:mortlake', 'Both hands', [
        'fond' => 'Miss Mortlake throws a pinch of salt over her shoulder, and some of it gets into your eye. She is glad that you came out of it no worse. A gentleman in the provinces has grown hair by her Method, on the palms of both hands. She does not know what one says.',
        'knew' => 'Miss Mortlake throws a pinch of salt over her shoulder, and a second one at you. "I know a rash when I see one," she says, "and I had you in the house." But a gentleman in the provinces has grown hair by her Method, on the palms of both hands, and she needs a letter that says nothing at all, beautifully.'], [
        ['Write to the gentleman', 'energy:6', 'You congratulate him. He orders four more bottles.', 'm+5 street-2', '', ''],
        ['Offer to go through the rest of her post', 'odds:65 +10:skill:eye +10:press>=25', 'There are nine hundred letters, and every one of them itches. The Courier pays by the letter.', 'm+5 press+5 money-4', 'She has salted the envelopes.', 'hosp:15'],
        ['Ask what is in the second bottle', '', 'It is the first bottle.', 'x+2', '', ''],
    ]],
    'con_quince' => ['conned', 'them who:quince', 'Behind the curtain', [
        'fond' => 'Mr Quince knocks on your table with one knuckle, three times, as if you had both come back from the same funeral. The man behind his curtain has a cough. There is a sale on Thursday, and he would pay somebody with a clear voice to stand there instead.',
        'knew' => 'Mr Quince goes round your room, knocking on things with one knuckle, and tells you what they would fetch. "You ran me up," he says. "Nobody has ever run me up." The man behind his curtain has a cough. There is a sale on Thursday, and he finds that he has a certain respect for you.'], [
        ['Stand behind the curtain', 'odds:75 +10:skill:shoes', 'You bid for a stuffed bear eleven times. Somebody else takes it home.', 'm+6 money+2 street-3', 'You are the last to bid. You take home a stuffed bear.', 'm-3'],
        ['Stand behind the curtain, and cough', '', 'A lady gets to keep her grandmother\'s clock. Mr Quince looks at the curtain for the rest of the afternoon.', 'street+6 money-4 x+1', '', ''],
        ['Bid against the curtain', 'm-2 odds:50 +15:level>=15', 'There is something rolled up inside the bear. He had never looked. He will never not look again.', 'm+9', 'There is nothing inside the bear but bear.', 'x+1'],
    ]],
    'con_fanshawe' => ['conned', 'them who:fanshawe', 'Two years on his back', [
        'fond' => 'Mrs Fanshawe tears a corner off your newspaper, writes something on it, and keeps it. She adores bad luck, and you have had such a lot. The man who painted her ceiling has lain down underneath it, and will not get up until he is paid. There are guests at eight.',
        'knew' => 'Mrs Fanshawe tears a corner off your newspaper, writes something on it, and keeps it. "My dear, I have dined out on you," she says. "I leave out the sum." The man who painted her ceiling has lain down underneath it, and will not get up until he is paid. There are guests at eight, and you are so good with people.'], [
        ['Pay the man yourself', 'm-4', 'He gets up, and looks at it from the door. "It wanted another blue," he says, and shakes your hand, and some of the other blue comes off on you.', 'street+8 press+3', '', ''],
        ['Put a rug over him', '', 'The guests say that it is the most daring thing she has ever shown. You are paid a commission.', 'm+4 street-4 money+3', '', ''],
        ['Tell the guests what he is owed', '', 'They pass a hat round, because it will be talked about. There is enough in it for two years on his back, and a little over.', 'm+2 street+4 money-3', '', ''],
    ]],
    // ------------------------------------------------------------ any of the twelve
    'con_photo' => ['conned', 'them', 'In the middle of a sentence', '{p} has had a photograph in the post, with a price on the back. It is of the two of you at a table, and you are in the middle of saying something. "I have come out rather well," says {f}. "You look like somebody else."', [
        ['Pay the price', 'm-3', 'The plate comes by the next post, broken in two. {f} keeps the print.', 'money+5 x+1', '', ''],
        ['Find the photographer', 'energy:6 odds:70 +10:skill:eye', 'There is a whole wall of you. You take down the wall, and what was behind it.', 'm+6 x+1', 'There is a whole wall of you, and there is another camera.', 'law-4 press+2'],
        ['Tell {f} to have it framed', '', 'It goes up in the hall. Nobody who sees it can say who you are, and everybody asks.', 'press+3 street+1', '', ''],
    ]],
    'con_rival' => ['conned', 'them', 'Your own words', 'Somebody has called on {p}, in a good coat, with a very good story. "I thought that I had heard it before," says {f}. It is yours, almost word for word, and whoever is telling it is coming back on Tuesday for a cheque.', [
        ['Be there on Tuesday', 'brave:3 odds:70 +10:gang +10:skill:hands', 'They get as far as the second lie, see you, and leave without their hat. There is money in the hat.', 'm+6 old+2', 'There are two of them. The second one tells your story with a stick.', 'hosp:20'],
        ['Tell {f} how the story ends', '', 'You tell it very well. {f} thanks you, and goes on looking at you for some time after you have stopped.', 'money+6 law+1', '', ''],
        ['Go halves with the other one', '', 'It is the easiest money that you have ever made out of your own words.', 'm+5 money-6 old+2', '', ''],
    ]],
    'con_dinner' => ['conned', 'them', 'Thirteen at table', '{p} is giving a dinner on Friday, and somebody has dropped out. "That leaves thirteen," says {f}. "One of them is a superintendent of police. For some reason I thought of you."', [
        ['Go, and behave', 'energy:4', 'You talk to the superintendent about roses. He shows you a photograph of one.', 'law+6 money+4', '', ''],
        ['Go, and work', 'odds:65 +10:skill:shoes +10:skill:fingers', 'There are thirteen coats in the hall. You leave with the best of twelve of them.', 'm+7 money-6', 'The superintendent has come back for his pipe.', 'jail:25 law-5'],
        ['Send a cake', 'm-1', 'There is a file in it. It is only a nail file. {f} laughs all the way through the fish.', 'money+3 x+1', '', ''],
    ]],
    'con_met' => ['conned', 'them met', 'A sort of habit', 'It is {p} again. When {f} last came to you, your answer was: {last}. They have thought about it since, on and off, and have come to the view that you are a sort of habit. This time it is a cheque, and it has somebody else\'s name on it.', [
        ['Improve the signature', 'odds:65 +10:old>=25 +10:skill:fingers', 'The bank says how nice it is to see such a clear hand.', 'm+6 money-3', 'The bank says how nice it is, and would you mind waiting.', 'jail:20 money-3'],
        ['Tear it up in front of them', '', '{f} watches the pieces come down. "I had rather hoped that you would," they say.', 'money+4 law+1 x+1', '', ''],
        ['Ask whose name it is', '', 'It is a hospital. You both look at it for a bit. {f} puts it on the fire, and it is not your doing, or not all of it.', 'street+5', '', ''],
    ]],

    // ------------------------------------------------------------ somebody who lives where you broke in
    'house_list' => ['house', 'them', 'In case you had meant to ask', '{p} does not accuse anybody. They only say that they are without {who}, and that the end of their road is without you, who had been standing there for most of a week. They have written out a list of everything else in the house, in case you had meant to ask.', [
        ['Give them what it was worth', 'm-4', 'They count it, and write you a receipt, made out to a friend of the house.', 'street+7 mark:gave_back', '', ''],
        ['Read the list', '', '"I put the lock down as well," they say. "It is a new one." You had better know that sort of thing than not.', 'x+2 street-1', '', ''],
        ['Say that you were waiting for a tram', 'odds:60 +15:skill:shoes', 'There is no tram in that road. They think it over, and decide that it explains why you had to wait so long.', 'x+2 street+1', 'There is a constable with them, who was waiting for the same tram.', 'jail:20 law-3'],
    ]],
    'house_lock' => ['house', 'them', 'Good for business', '{p} has had a new lock fitted since they lost {who}. It cost more than what was taken. The man who fitted it left a card, and your address is written on the back. "He says that you are good for business," they say.', [
        ['Go round and try the new lock', 'energy:5 odds:70 +10:skill:fingers', 'Four minutes. They write down how, and pay you what they paid the locksmith.', 'm+6 street+2', 'Eleven minutes, and then next door\'s dog.', 'hosp:15'],
        ['Have a word with the locksmith', '', 'He sends you a tenth of every lock that he sells in the street. It is a nervous street.', 'm+4 street-5', '', ''],
        ['Tell them that the old one was better', '', 'It was. They have it put back.', 'street+2 x+1', '', ''],
    ]],
    'house_fur' => ['house', 'them level>=3', 'There was no fur', '"I told the insurance that I had lost {who}, and a fur," says {p}. "There was no fur." They have not slept. A man is coming on Thursday to look at where the fur used to be.', [
        ['Lend them a fur', 'm-3', 'It was found in the attic after all. The man strokes it, and goes away.', 'street+6 money+2', '', ''],
        ['Come back for the fur', 'brave:3 odds:75 +10:skill:shoes', 'You take nothing, noisily, by the front door. They claim for it, and halve it with you.', 'm+6 money-4', 'The man has come early, to have a good look at the wardrobe. He is in it.', 'jail:20 money-3'],
        ['Tell them to say that it was moths', '', 'He writes down moths. He has written it down before.', 'street+2 x+1', '', ''],
    ]],
    'house_next' => ['house', 'them', 'Next door', '{p} has not come about {who}. That has gone, and they have made their peace with it. They have come about next door, who have been saying ever since that it served them right. "I know that you do not take requests," they say.', [
        ['Take a request', 'brave:3 odds:70 +10:skill:shoes +10:skill:fingers', 'You take one thing: the teapot, over which all of it had been said. There is money in it.', 'm+6 street-2', 'Next door had been expecting you. They have been telling everybody so for weeks.', 'jail:20 street-2'],
        ['Leave a cake on next door\'s step', 'm-1', 'You put {p}\'s name on it. It is open war by Sunday, and extremely polite.', 'street+4 x+1', '', ''],
        ['Stay out of it', '', 'There are worse people than you in that road, and you are glad to have it confirmed.', 'street+1', '', ''],
    ]],
    'house_stair' => ['house', 'them', 'The pipes', '{p} has not slept since. They do not want {who} back. They want to know which stair it was that you stood on, because they heard it, and lay there, and told themselves that it was the pipes.', [
        ['Tell them', '', 'The fifth. They nod. They had it down to the fifth, or the landing.', 'street+4 x+1', '', ''],
        ['Go round and mend it', 'energy:6', 'It takes a wedge and eight minutes. They have a cup of tea ready at the bottom, and then they cannot think why.', 'street+7 x+1', '', ''],
        ['Say that it was the pipes', '', 'They sleep that night. You do not, very much.', 'old+2 street+1', '', ''],
    ]],
    'house_paint' => ['house', 'them level>=6', 'Over the mantelpiece', '{p} has come to tell you that you took {who}, and left the painting. "It was over the mantelpiece," they say. "It has been worth four houses since Tuesday. I wanted to see your face."', [
        ['Show them your face', '', 'They look at it with enormous satisfaction, and give you a cigar.', 'street+3 x+1', '', ''],
        ['Offer to sell it for them', 'odds:70 +10:money>=25 +10:old>=25', 'Four houses, less a doorstep and part of a hall for your trouble.', 'm+6 money+3', 'It has been worth nothing since Wednesday.', 'm-1'],
        ['Come back for it', 'brave:4 odds:55 +10:skill:shoes +10:skill:inside', 'It is over the mantelpiece. So is a note that says "Really?" You take both.', 'm+9 money-3 street-3', 'They are sitting underneath it, with a flask of soup.', 'jail:25 street-2'],
    ]],
    'house_card' => ['house', 'them', 'Nineteen confessions', '{p} put a card in the window, asking for {who} back, and has had to take it down because of the answers. Nineteen people have confessed. One of them was very moving. "None of them was you," they say. "I would have known the spelling."', [
        ['Confess', 'm-2', 'They give you a cup of tea, and the nineteen letters, so that you can see how it ought to be done.', 'street+6 x+1', '', ''],
        ['Ask for the nineteen addresses', '', 'Nineteen people who will say anything at all. The Four Houses have work for every one.', 'm+4 old+4 street-3', '', ''],
        ['Say that you wrote the moving one', 'odds:60 +15:press>=25', 'They want you to know that they cried. They leave you something towards the writing.', 'm+3 x+1 press+2', 'It was from their sister.', 'street-4'],
    ]],
    'house_met' => ['house', 'them met', 'A key, and the rain', 'You know the walk by now. It is {p}. When you last spoke, your answer was: {last}. "I told them at home that you were not so bad," they say. "There was some discussion." They have locked themselves out of their own back door, and they thought of you.', [
        ['Open it for them', 'energy:4', 'Under a minute. They had once timed the locksmith at twenty.', 'm+2 street+5', '', ''],
        ['Tell them about the scullery window', '', '"Everybody seems to know about the scullery window," they say, and climb in by it.', 'street+3 x+1', '', ''],
        ['Open it, and have a look round', 'odds:65 +10:skill:fingers', 'They put the kettle on. You are quicker than the kettle.', 'm+7 street-7', 'They are quicker than the kettle, too.', 'hosp:15 street-6'],
    ]],

    // ------------------------------------------------------------ somebody whose dear thing you gave back
    'back_jar' => ['returned', 'them', 'Nobody wants anything', '{p} has found out who it was that brought back {who}. It has taken them all week. They do not want anything. They have a jar of jam with them, and they stand there holding it, because nobody has ever told them what comes next.', [
        ['Ask them in', 'energy:3', 'They tell you about it, which they had not meant to do. Then they wash up both cups, and go.', 'street+6 x+1', '', ''],
        ['Take the jam', '', 'It is plum. It has gone by Wednesday.', 'street+3 x+1', '', ''],
        ['Say that it was not you', '', '"No," they say. "Of course not." They leave the jam.', 'street+4 old+1', '', ''],
    ]],
    'back_corner' => ['returned', 'them level>=3', 'The house on the corner', 'You brought back {who}, and {p} has told the whole road, and the road has talked it over. There is a house on the corner that has never been kind to anybody. It is empty until Sunday. "Nobody saw me here," they say.', [
        ['Go by the corner', 'brave:3 odds:75 +10:skill:fingers +10:skill:shoes', 'Every curtain in the road is drawn, for once, and on purpose.', 'm+7 street+1', 'They came back on Saturday, to spite everybody.', 'jail:20'],
        ['Say that you have had the best of that road already', '', 'They think about that at the corner, and you see them put a hand up to their hat.', 'street+4 x+1', '', ''],
        ['Tell the house on the corner', '', 'It is worth something to them. You had better not go down that road again in daylight.', 'm+4 money+2 street-7', '', ''],
    ]],

    // ------------------------------------------------------------ somebody you got out of Blackmoor, while they are out
    'out_halfpenny' => ['sprung', 'them who:halfpenny', 'A new issue', 'Halfpenny has come after dark, in a hat that he drew himself. He gives it a few days before it strikes somebody to look in the post offices. He has made you a stamp, by way of thanks. It is worth more than any letter that you could put it on.', [
        ['Sell the stamp', 'odds:75 +10:old>=25', 'Three experts swear to it. One of them weeps.', 'm+6 old+1', 'The fourth expert is the one who caught him the first time.', 'jail:15 law-4'],
        ['Get out the chess board', 'energy:4', 'He has you in eleven moves, and neither of you says a word. It is the best evening, he tells you, that he has had in thirty-one years.', 'x+3 street+2', '', ''],
        ['Put it on a letter to his sister', '', 'It goes through. It was always going to go through.', 'street+4 old+2', '', ''],
    ]],
    'out_vetch' => ['sprung', 'them who:vetch', 'You look pale', 'Mrs Vetch has brought you a cake, and says how pale you are. She is only passing through. She sets it down in front of you with a clean fork. She looks at the cake, and then she looks at you.', [
        ['Eat the cake', 'odds:80 +10:skill:skin', 'It is an excellent cake. She seems the least bit disappointed in you.', 'x+3 old+2', 'It is an excellent cake. They say so on the ward as well, when they have had it looked at.', 'hosp:30'],
        ['Send it to somebody who wants money from you', '', 'The matter does not come up again.', 'm+5 old+3 street-4', '', ''],
        ['Put it on the sill, for later', '', '"Very wise," says Mrs Vetch, and pats your hand. By the weekend something green is growing out of it.', 'street+1 x+1', '', ''],
    ]],
    'out_marlow' => ['sprung', 'them who:marlow', 'Two heads out of the window', 'Marlow is at the kerb in a bread van, with a dog beside him. They both have their heads out of the window. He has a map of every road out of the city, and a van that nobody has ever stopped, and he does not want anything. He only wondered if you had something to move.', [
        ['Load the van', 'odds:80 +10:mark:dog', 'They wave him through four times. The dog looks straight ahead.', 'm+6 union+2 law-2', 'They stop him to buy a loaf.', 'jail:15 law-3'],
        ['Take the day off and see the sea', 'energy:5', 'The dog barks at it until it goes out. Nobody says very much on the way home.', 'x+3 street+1', '', ''],
        ['Buy all of his bread, for Cinder Row', 'm-2', 'He takes it round himself. He says that he had forgotten people came to the door for it.', 'street+7 push:food:-0.02', '', ''],
    ]],
    'out_gussie' => ['sprung', 'them who:gussie', 'By somebody with a pen', 'Gussie Hale has taken your door off to come in, and has put it back again. There is a laundry that she would like, and the owner has said that he will not sell. She wants it put to him again, by somebody with a pen.', [
        ['Write to him', 'energy:5', '"Dear Sir," it begins, and she stands behind whoever delivers it. He signs before the second page.', 'm+4 union+3', '', ''],
        ['Lend her the deposit', 'm-4 odds:85', 'It comes back inside the week. It has been starched.', 'm+8 street+3', 'It goes on starch. She is very sorry about it, and very clean.', 'street+4'],
        ['Have your washing done', '', 'It comes back whiter than it was ever sold. One sock has been corrected.', 'x+1 street+1', '', ''],
    ]],
    'out_tick' => ['sprung', 'them who:tick', 'All the names', 'Tick has read everything between the prison wall and your door, aloud, and is hoarse. There are eleven watches up one sleeve, and four up the other. "I was going to give them back," they say. "I can read the names on them now."', [
        ['Help them to give the watches back', 'energy:8', 'Fifteen doors. Tick reads out every one. At the last of them somebody gives them a bun.', 'street+8 x+1', '', ''],
        ['Buy the watches', 'm-2', 'Tick counts the money, and then reads it.', 'm+6 street-4', '', ''],
        ['Give them a book', 'm-1', 'They open it at the beginning, which they say is new to them.', 'street+4 x+2', '', ''],
    ]],
    'out_deacon' => ['sprung', 'them who:deacon', 'On Saturday, at eleven', 'The Deacon has a collar on, and it suits him. He is to marry two people on Saturday, who both believe that he can. He has told the truth about nearly everything lately, he says, and it has been very restful. "There is only the matter," he says, "of whether I am a clergyman."', [
        ['Find him a real one', 'm-2', 'The real one does the talking. The Deacon cries, and everybody says how well he did it.', 'street+6 x+2', '', ''],
        ['Let him do it', '', 'It is the best wedding that the street has ever had. It may not have been one.', 'street+3 old+2 law-2 x+1', '', ''],
        ['Go round with the plate', '', 'They give generously. He looks at the plate afterwards, and then at you, exactly like a deacon.', 'm+5 street-4', '', ''],
    ]],
    'out_fisk' => ['sprung', 'them who:fisk', 'She did not use the door', 'Nan Fisk is on your window sill, with her bad knee out straight. It will rain by four, she says. There is a skylight on the Hill that she has been thinking about for six years. "I cannot do the drop any more," she says. "You could."', [
        ['Do the drop', 'brave:4 odds:70 +10:skill:shoes +10:skill:inside', 'It is a skylight. She had always wondered. You share it out on the roof, in the rain, at four.', 'm+8 money-5', 'It is not a skylight.', 'hosp:25'],
        ['Walk her up to look at the cathedral', 'energy:5', 'She looks at it from every side. "No," she says in the end. "I should only want to put it back."', 'x+2 street+2', '', ''],
        ['Sell the address to the Four Houses', '', 'You tell her so. She says that it is a fair price for a thing she will never see.', 'm+4 old+4 street-1', '', ''],
    ]],
    'out_pellet' => ['sprung', 'them who:pellet', 'It has not been told', 'Lou Pellet will give you evens that you are glad to see him. He knows of a horse. It is supposed to lose, and nobody has told it. It troubles him. He has never in his life been near an honest race, and he thinks that this might be one by accident.', [
        ['Put something on the horse', 'm-2 odds:60 +10:level>=10', 'Nobody tells it. He pays you in full, which takes him some time, because he has not done it before.', 'm+8', 'It comes in fourth. It ran very honestly.', 'x+1 street+1'],
        ['Tell the bookmakers', '', 'They thank you. The horse stays at home, and eats a hat.', 'm+4 money+2 street-2', '', ''],
        ['Go and watch, with nothing on it', '', 'You both shout yourselves hoarse, for no reason at all. He never knew, he says, that people did that.', 'street+2 x+2', '', ''],
    ]],
    'out_met' => ['sprung', 'them met', 'Out again', '{p} has been back inside since you last did this, and now is out again, and has come to say so. What you said to them then was: {last}. "I tell them about it in there," says {f}. "They do not believe a word." They had the fare to anywhere, and have spent it on flowers.', [
        ['Put the flowers in water', '', 'They last a fortnight. So far as you can hear, so does {f}.', 'street+2 x+2', '', ''],
        ['Give them the fare again', 'm-2', '{f} gets as far as the station, and sends you a platform ticket.', 'old+4 street+4', '', ''],
        ['Ask what they are saying in there', '', 'Who is short, who is sore, and what is being moved on Thursday. You use the Thursday.', 'm+5 law-2', '', ''],
    ]],

    // ------------------------------------------------------------ people the chase went past
    'chase_sheet' => ['chase', '', 'It was a set', 'You went through {p}\'s yard with a police car behind you, and through the washing, and took one of the sheets some way down the road. They have brought you the others. "It was a set," they say.', [
        ['Pay for the sheets', 'm-2', 'They fold the money the way that they fold the sheets, from the corners.', 'street+5 x+1', '', ''],
        ['Take the rest of the round for them', 'energy:7', 'Nine houses, uphill. At the last of them somebody says that you have a trustworthy face, and tips you for it.', 'm+2 street+4 x+1', '', ''],
        ['Say that it was the police who had it', 'odds:60 +15:law<=-25', 'They send the Department the bill. The Department pays it. The driver thinks that it may have been him.', 'x+2 law-2 m+2', 'They have the sheet with them. There is a face on it, and it is not the driver\'s.', 'm-2 street-2'],
    ]],
    'chase_fish' => ['chase', '', 'It is still in there', 'The police car that was behind you in {city} went into {p}\'s fish shop. It is still in there. The Department says that it was your doing and will not pay, and people have begun to come and look at it.', [
        ['Pay for the window', 'm-4', 'They write PAID on the bonnet, in soap, and send you a haddock.', 'street+6 law+2', '', ''],
        ['Charge them to look', '', 'So much to see it, and twice that to sit in it. You get a third.', 'm+5 law-4', '', ''],
        ['Drive it out in the night', 'brave:3 odds:65 +10:skill:road +10:union>=25', 'It starts first time. It will never smell of anything else, but it starts.', 'm+8 law-6 push:parts:-0.02', 'It starts first time. So does the bell on the roof.', 'jail:25 law-4'],
    ]],
    'chase_book' => ['chase', '', 'Eleven to four', '{p} had money on you. There is a book on it, they explain, in a back room in {city}, whenever somebody runs. You came home at eleven to four. They have brought a bottle and a proposal.', [
        ['Run again, on a night that suits them', 'energy:12 odds:65 +10:skill:road +10:skill:wind', 'Twice round the gasworks, and over the footbridge. Somebody cheers from a window.', 'm+8 law-4', 'You slip on the footbridge. The price had been very long, and you see why.', 'jail:20 m+2'],
        ['Be caught, on a night that suits them', '', 'You stop to tie your lace. It is beautifully done.', 'm+7 jail:20 street-2', '', ''],
        ['Open the bottle', '', 'It is with the compliments of the house. The house did very well.', 'street+2 x+1', '', ''],
    ]],
    'chase_left' => ['chase', '', 'Where you turned left', '{p} is the constable who lost you. They have been put on nights, at the reservoir. They have not come to arrest anybody. They only want to know where it was that you turned left.', [
        ['Show them', 'energy:4', 'You walk it together. "There is a door," says {f}, several times. "All that time, there was a door."', 'law+6 x+1', '', ''],
        ['Say that you turned right', '', 'They write it down, and underline it. It is a very deep reservoir, they say, when one gets to know it.', 'law-2 old+3', '', ''],
        ['Sell them somebody slower', '', 'They are off the reservoir by Thursday. So is somebody.', 'm+3 law+4 street-6', '', ''],
    ]],
    'chase_hat' => ['chase', '', 'Try it on', 'You left a hat behind at the second corner. {p} found it, and had it looked at, and then had it asked about. "There is a sergeant," they say, "who would like to try it on people."', [
        ['Buy it back', 'm-2', 'It is not your hat. It is a much better one.', 'x+2 street+1', '', ''],
        ['Say that it is not yours', 'odds:60 +10:skill:shoes', 'They put it on you, and it comes down over your ears. You will never know whose that was.', 'x+2 law+2', 'They put it on you.', 'jail:15 law-2'],
        ['Let the sergeant have it', '', 'He tries it on the whole street. It fits a magistrate.', 'law-2 press+4 street+2', '', ''],
    ]],
    'chase_alley' => ['chase', '', 'Unless running', 'The alley that you got away down belongs to {p}, so far as it belongs to anybody. They have put a sign up since. PRIVATE, it says, and underneath, UNLESS RUNNING. They think that there may be a living in it.', [
        ['Buy a year of it', 'm-3', 'There is a key, and a lamp, and a bucket that will always be in the same place.', 'street+4 mark:alley x+2', '', ''],
        ['Go into business', 'm-2 odds:70 +10:old>=25 +10:gang', 'Eleven customers in the first week. They are all out of breath, and none of them stops to haggle.', 'm+8 law-3', 'Your first customer is in uniform, and is not running.', 'law-4 jail:15'],
        ['Tell them to take the sign down', '', 'They do. It was the best alley in {city}, and now it is again.', 'old+3 x+1', '', ''],
    ]],

    // ------------------------------------------------------------ people whose car it was
    'car_wheel' => ['car', '', 'The spare wheel', '{p} has walked here, and makes a point of saying so. It was their car. They have not come to ask for it. They have brought you the spare wheel, which was in the hall, and has been getting on their nerves.', [
        ['Give them what you got for the car', 'm-4', 'They look at it. "It was never worth that," they say. "The clutch was going." But they take it.', 'street+7 x+1', '', ''],
        ['Take the wheel', '', 'It is a very good wheel. They stand in the road, and watch you roll it in.', 'm+3 street-3', '', ''],
        ['Drive them home', 'energy:4', 'They find fault with your gears all the way. At the kerb they shake your hand.', 'street+4 x+1', '', ''],
    ]],
    'car_boot' => ['car', 'level>=3', 'It was wrapped', '{p} does not mind about the car. They mind about what was in the boot. They will not say what it was. They will only say, twice, that it was wrapped.', [
        ['Say that you never looked', 'odds:65 +10:skill:shoes', 'It is true, which helps. They are so relieved that they pay you for it.', 'm+5', 'It is true. It does not help.', 'hosp:20'],
        ['Say that you looked', '', '"Then you know what it is worth," they say, and pay it. You will wonder about this for years.', 'm+4 old-4', '', ''],
        ['Find out where the car went', 'energy:8', 'It was a cello. The whole time, it was a cello.', 'old+5 x+2', '', ''],
    ]],
    'car_green' => ['car', '', 'Something in dark green', '{p} has a showroom, and there is a gap in it. A gentleman is coming on Friday for something in dark green. "I never ask where they come from," says {f}. "I only ask when."', [
        ['Friday', 'brave:3 odds:70 +10:skill:road +10:skill:fingers', 'It is dark green by Friday. It is still a little tacky.', 'm+7 money-2', 'It belongs to the gentleman.', 'jail:20 money-3'],
        ['Paint the one that they have', 'energy:7', 'The gentleman drives off in it. It is the one that he sold them.', 'm+4 x+1', '', ''],
        ['Say that you do not do Fridays', '', '"Another day, then," says {f}, who has never asked which.', 'law+2', '', ''],
    ]],
    'car_lesson' => ['car', '', 'Mirror', '{p} teaches people to drive. They had just got out of the car to look at a kerb when you got into it. Their pupil, who was still in the back, says that she has never learned so much in an afternoon.', [
        ['Take a few pupils yourself', 'energy:10', 'Six of them, one after another, round the gasworks. The last one asks you what the brake is for.', 'm+5 x+2', '', ''],
        ['Pay for the lesson', 'm-1', 'They sign your book. You did not know that you had a book.', 'street+3 law+2', '', ''],
        ['Say that you cannot drive', '', '"Mirror," they say, sadly, as you pull out.', 'x+1 street-1', '', ''],
    ]],
    'car_doctor' => ['car', '', 'On the way to somebody', '{p} is a doctor. That was their car, and they were on the way to somebody at the time. The somebody is quite all right. It was a girl, and she was born on a tram.', [
        ['Give them the use of a car', 'm-4', 'You hear it go by at all hours. After a while you sleep better for it.', 'street+8 x+1', '', ''],
        ['Send something for the girl', 'm-1', 'They have named her after the tram. She is called Nineteen.', 'street+4 x+1', '', ''],
        ['Say nothing', '', 'They had not expected you to. They leave their card, in case you should ever need it, and you can tell that they mean it.', 'street-3 law-1', '', ''],
    ]],

    // ------------------------------------------------------------ the residents themselves: whom you put in hospital
    'res_stairs' => ['beat', 'them', 'I said that I fell', '{p} has come up your stairs one at a time, holding the rail. "That was you," they say. "They asked me on the ward who it was, and I told them that I fell. I have come to ask what that is worth."', [
        ['Pay what it is worth', 'm-3', 'They put it away without counting. "Down some stairs, I shall say," they tell you. "Several."', 'street+3 law+2 bond+4', '', ''],
        ['Say that you would have told them the same', '', '"I know," says {f}. "That is why I did."', 'old+3 bond+1', '', ''],
        ['Point out that they did fall, in a way', '', '{f} goes down again, one at a time. You can hear every one.', 'street-3 old+1 bond-2', '', ''],
    ]],
    'res_left' => ['beat', 'them', 'Where your left came from', 'It is {p}, and the eye has gone yellow. They have not come to hit you. They would like to see it again, slowly. "I keep going over it in bed," they say, "and I cannot find where your left came from."', [
        ['Show them', 'energy:8', 'It takes an hour. They have it in the end, and you have to sit down.', 'x+3 bond+4', '', ''],
        ['Charge them for the lesson', 'energy:5', 'They pay, and take notes, and shake your hand on it very carefully.', 'm+4 bond+1', '', ''],
        ['Show them at full speed', '', 'They still did not see it.', 'old+2 x+1 bond-3', '', ''],
    ]],
    'res_hall' => ['beat', 'them level>=3', 'They stood still', '{p} would like another go. Not in the street, with kerbs, but in a hall, with a bell, and somebody to hold the coats. "I think that I know what I did wrong," they say. "I stood still."', [
        ['Meet them in the hall', 'energy:12 odds:60 +10:skill:hands +10:skill:skin +10:skill:road', 'Five rounds, and they never stand still. You have it on points. {f} lifts your arm themselves.', 'm+6 x+2 bond+3', 'Five rounds. They do not stand still. You do.', 'hosp:20 m+2 bond+3'],
        ['Buy them a drink instead', 'm-1', '"I would have had you in the sixth," says {f}, with a perfectly straight face.', 'street+3 bond+3', '', ''],
        ['Say that once was enough', '', 'They look relieved, and then they look sorry that it showed.', 'old+1 bond-1', '', ''],
    ]],
    'res_behind' => ['beat', 'them level>=2', 'He has seen my face', '{p} wants somebody to stand behind them on Thursday, looking the way that you looked. There is a man about some money. "You need not do anything," they say. "You did it to me already. He has seen my face."', [
        ['Stand behind them', 'energy:5 odds:80 +10:gang', 'You look at the man. The man looks at {f}\'s eye. He pays.', 'm+5 bond+4', 'The man has somebody standing behind him as well. It is the same idea, only taller.', 'hosp:20 bond+2'],
        ['Lend them your coat', '', 'They wear it with the collar up. It very nearly works.', 'street+3 bond+2', '', ''],
        ['Stand behind the man', '', 'He pays better. {f} looks at you over his shoulder the whole time.', 'm+5 bond-4 street-2', '', ''],
    ]],
    'res_form' => ['beat', 'them met', 'There ought to be a form', '{p} does not knock any more. It has come to blows between you again, as it does, and they have come round about it again, as they do. The last time, your answer was: {last}. "There ought to be a form," they say.', [
        ['Draw one up', 'energy:3', 'There is a box for which eye. You both initial it.', 'x+2 bond+4', '', ''],
        ['Pay for the bandages', 'm-2', '{f} says that it is getting to be a steady job.', 'street+4 bond+3', '', ''],
        ['Say that it was the last time', '', '"Yes," says {f}, kindly, and leaves their gloves on your table.', 'old+1 street+1 bond+1', '', ''],
    ]],

    // ------------------------------------------------------------ the residents themselves: whom you mugged
    'res_ticket' => ['mugged', 'them', 'An old tram ticket', '{p} knows that you have their wallet, and has stopped minding about the money. There was a tram ticket in it, an old one, with a number on the back in pencil. They would pay to have that.', [
        ['Give it back', '', 'They read the number, and put the ticket inside their coat, where the wallet used to be.', 'street+5 bond+4 mark:gave_back', '', ''],
        ['Take the money for it', '', 'It is a very good price, for a tram ticket.', 'm+4 street-3 bond-2', '', ''],
        ['Ring the number', 'odds:55 +10:skill:shoes', 'It is a bookmaker, who takes you for {f}. It seems that {f} has been lucky.', 'm+7 bond-3', 'A woman answers. You find that you have nothing to say. She waits for quite a while.', 'street-2'],
    ]],
    'res_rent' => ['mugged', 'them', 'It was the rent', '"That was the rent," says {p}. They say it the way that somebody says it has come on to rain. They have taken their hat off, and they turn it round, once, by the brim.', [
        ['Put the rent in the hat', 'm-3', '"I had not meant it as a hat," says {f}. They put it back on, and it is a hat again.', 'street+6 bond+5', '', ''],
        ['Find them a night\'s work', 'odds:75 +10:union>=25 +10:gang', 'They carry crates until five, and buy you breakfast out of it.', 'union+3 street+3 x+1 bond+3', 'They carry crates until the foreman hears whose friend they are.', 'union-2 bond+1'],
        ['Say that it has come on to rain', '', 'They look out of the window. So it has.', 'street-4 old+1 bond-2', '', ''],
    ]],
    'res_canal' => ['mugged', 'them level>=3', 'Only fair', '{p} has a suggestion. There is a gentleman who walks home by the canal with a great deal more on him than they ever had. "I am not a vindictive person," they say. "I only think that it ought to be fair."', [
        ['Walk by the canal', 'brave:3 odds:70 +10:skill:dirty +10:skill:shoes', 'You send {f} back what you took from them. It comes back to you, with a note: "No, no. Business."', 'm+7 money-3 bond+2', 'He has a great deal on him. One of the things is a sword stick.', 'hosp:25'],
        ['Tell the gentleman to take the tram', '', 'He tips you like somebody who was never going to miss it.', 'm+3 money+3 bond-1', '', ''],
        ['Say that you are sorry', '', 'They had not been ready for that. They have to go away and think.', 'street+3 bond+3', '', ''],
    ]],
    'res_second' => ['mugged', 'them met', 'The second wallet', '{p} has taken to carrying two wallets: one for them, and one for you. It is the second that they have come about. There has not been much in it lately, and they feel that they are letting you down. When you last talked, your answer was: {last}.', [
        ['Call it off', '', 'You shake on it. They give you the second wallet, to remember them by.', 'street+4 bond+4', '', ''],
        ['Put something in it when they are not looking', 'm-2', 'They find it on the Friday, and go about all day smiling, and looking over their shoulder.', 'street+5 x+1 bond+4', '', ''],
        ['Suggest a bigger wallet', '', 'You had meant it as a joke. They bring one.', 'm+3 street-3 bond-2', '', ''],
    ]],

    // ------------------------------------------------------------ the residents themselves: whom you had on the ground, and let go
    'res_why' => ['spared', 'them', 'Whether I would have been right', 'You had {p} on the ground, and you walked away. They have thought about very little else. "I would have finished it," they say. "I have been trying to work out whether I would have been right."', [
        ['Tell them why', 'energy:3', 'You tell them about somebody that you used to know. It is not a long story. They hold your own door open for you when it is finished.', 'x+3 street+2 bond+4', '', ''],
        ['Say that you were tired', '', 'They laugh until it hurts them, which is quite soon.', 'x+1 bond+3', '', ''],
        ['Say that they owe you', '', 'They nod. It is paid by the end of the week, in full, in small notes.', 'm+4 old+2 bond-1', '', ''],
    ]],
    'res_key' => ['spared', 'them', 'One beating, owed', '{p} owes you a beating, as they see it, and has been carrying it about. What they have to offer instead is a key, the name of a warehouse, and the hours of the man who sits in front of it.', [
        ['Use the key', 'brave:3 odds:75 +10:skill:shoes +10:gang', 'He is asleep by ten, as promised. He has left a blanket out, for whoever comes.', 'm+7 law-2 bond+1', 'He is asleep by ten. The dog works the other shift.', 'hosp:20 bond+1'],
        ['Give them the key back', '', '"Then I still owe you," says {f}, and you can see that it bothers them.', 'union+3 x+1 bond+2', '', ''],
        ['Tell them that you are square', '', 'They stand up a good inch taller. Something has come off their back.', 'street+4 bond+5', '', ''],
    ]],
    'res_stool' => ['spared', 'them', 'In which you are taller', '{p} tells the story well. In it you are taller, and there is thunder. They tell it every night in the same bar in {city}, where there is a stool now that nobody else may sit on. They would like you to come in once, and sit on it.', [
        ['Go and sit on it', 'energy:4', 'Nobody says a word. Somebody puts a glass down in front of you, and will not take money for it.', 'street+5 x+1 bond+4', '', ''],
        ['Go, and tell it your way', 'odds:65 +10:press>=25', 'You let {f} win a little. They go red with pleasure.', 'street+5 x+3 bond+5', 'It turns out that theirs was better.', 'bond+2'],
        ['Ask them to stop telling it', '', 'They stop. The stool stays.', 'law+3 bond+1', '', ''],
    ]],
    'res_cards' => ['spared', 'them met', 'While you are both standing', 'You and {p} have a way of doing this by now. One of you ends up on the ground, and the other goes home. They thought that they would come and see you while you were both standing. The last time, your answer was: {last}. They have brought a pack of cards.', [
        ['Play', 'odds:50', 'You win eleven hands, and a button.', 'm+4 bond+3', 'They win eleven hands, and are unbearable about it.', 'm-2 bond+5'],
        ['Let them win', 'm-1', 'They know. They take it anyway.', 'street+3 bond+6', '', ''],
        ['Put the cards away, and talk', '', 'It is mostly about feet. You had no idea that theirs were so bad.', 'x+2 bond+4', '', ''],
    ]],
];
