<?php
declare(strict_types=1);

/**
 * LMCodes: what a city calls a player and says to their face (engine/mods/AmongName.php). Plain ASCII, escaped when it is printed. {you}: the player's name, {city}: the city,
 * {did}: the end of a deed's line below, which goes on from "you". A deed is told to nobody but the player who did it.
 */
return [
// what somebody is called: band => lean => [the name for it, one sentence]
'bands' => [
    'nobody' => ['' => ['Nobody yet', 'In {city} you are a coat going past.']],
    'face' => [
        'trust' => ['A friendly face', 'One or two people in {city} nod, and then wonder where they know you from.'],
        'fear' => ['A face to remember', 'One or two people in {city} could pick you out, and hope that nobody asks them to.'],
        'both' => ['A face', 'A few people in {city} have seen you about, and have not made up their minds.']],
    'known' => [
        'trust' => ['Well thought of', 'In {city} they know the name and it does no harm to use it.'],
        'fear' => ['Best left alone', 'In {city} they know the name and lower their voices for it.'],
        'both' => ['Talked about', 'In {city} there are two opinions of you, often in the same family.']],
    'name' => [
        'trust' => ['A name in town', 'In {city} your word is taken where other people\'s money is counted.'],
        'fear' => ['A name to be careful with', 'In {city} the pavement is wider where you walk.'],
        'both' => ['A name both ways', 'In {city} they are glad of you, and count the spoons.']],
    'great' => [
        'trust' => ['One of their own', '{city} would swear you were born there. Two people already have, in court.'],
        'fear' => ['The reason they lock up', 'Children in {city} are told about you when they will not go to sleep.'],
        'both' => ['The name in town', 'Nobody in {city} says your name without looking round, and nobody will hear a word against you.']],
],
// how much of each there is, by band
'trust' => ['nobody' => 'None to speak of', 'face' => 'A little', 'known' => 'A fair bit', 'name' => 'A great deal', 'great' => 'All they have'],
'fear' => ['nobody' => 'None to speak of', 'face' => 'A little', 'known' => 'A fair bit', 'name' => 'A great deal', 'great' => 'All they have'],

// deed => [what it is on the page, how it is told: "you ..."]
'deeds' => [
    'crimes' => ['Small crimes', 'helped yourself to things in broad daylight'], 'mug' => ['Muggings', 'went through somebody\'s pockets while they were still in them'], 'hospitalise' => ['People put in hospital', 'put somebody on the ward and kept the nurses busy'],
    'leave' => ['Fights won, and left at that', 'won a fight and let them keep their wallet'], 'bounties' => ['Prices collected', 'collected the price on somebody\'s head'], 'heists' => ['Heists', 'did a big job and walked home from it'],
    'bosses' => ['Most Wanted taken down', 'took one of the Most Wanted off the street'], 'barrels' => ['Barrels sold', 'sold a barrel nobody went blind from'], 'cars_stolen' => ['Cars stolen', 'drove off in a car that was not yours'],
    'races_won' => ['Races won', 'won a race and paid for the bollard'], 'errands' => ['Errands for your outfit', 'ran errands for people who do not write things down'], 'cases' => ['Cases cracked', 'got to the bottom of a case the police had filed under rain'],
    'votes_cast' => ['Votes cast', 'voted, once, and under your own name'], 'hunts' => ['Fugitives brought in', 'brought in somebody the whole country was looking for'], 'trade_profit' => ['Goods brought in and sold', 'brought in goods and sold them at a price people could say out loud'],
    'ship' => ['Cargo landed', 'got a load in when nobody else would drive'], 'payroll' => ['Wages paid by your company', 'met the whole payroll'], 'sprung' => ['Somebody got out of Blackmoor', 'got a prisoner out of Blackmoor by a way that was not the door'],
    'hid' => ['The wanted let walk', 'looked the other way when somebody needed you to'], 'honest' => ['False notes handed in', 'handed in bad money instead of passing it on'], 'prowl' => ['Houses broken into', 'were seen near a house that was lighter in the morning'],
    'returned' => ['Things put back', 'put something back where it came from'], 'night' => ['Nights fought over a precinct', 'spent a night fighting over somebody else\'s street'], 'stood' => ['Things settled at work', 'stood up for somebody at work'],
    'gave_back' => ['Things put right', 'put something right that you could have left wrong'], 'leaned' => ['Witnesses leaned on', 'had a word with somebody who had seen something, and now has not'], 'conned' => ['Long cons', 'sold somebody a future, and they are still waiting for it'],
    'outran' => ['Police cars lost', 'lost the police in a street with one end'], 'lamps' => ['Lamps kept lit', 'helped to keep the lamps lit'], 'exposed' => ['Your picture in the paper', 'were in the paper, and not on the sports page'],
    'wages' => ['Nights\' wages paid in full', 'paid everybody their wages, in full, on the night'], 'post' => ['Days worked at a post', 'turned up for work and were paid for it'], 'crisis' => ['Work done in a crisis', 'rolled your sleeves up when the city was in trouble'],
    'freed' => ['People got out of a cell', 'got somebody out of a cell'], 'kept' => ['Your word kept', 'did what you said you would'], 'broke' => ['Your word broken', 'gave your word and then wanted it back'],
],

// what a resident says to the player's face: lean => band => lines
'says' => [
    'trust' => [
        'face' => ['I have seen you about. You hold doors. It is noticed.', 'You are the one my neighbour nods at. I thought it was a twitch.', 'I know your face. For once that is not a complaint.'],
        'known' => ['{you}, is it not? They speak well of you. I listened for the catch.', 'You are {you}. The baker gives you the good end of the loaf, and he does not like anybody.', 'Somebody used your name in {city} last night, to get served. It worked.'],
        'name' => ['You are {you}. My landlady has your picture up. She says it keeps the damp out.', '{you}. If you say it is so, then it is so. Is it so?', 'I told them I know you, {you}. Do not make a liar of me, I manage that alone.'],
        'great' => ['{you}! Sit. Whoever is in that chair was just leaving.', 'They would name a street after you, {you}, if there were one left without a stain on it.', 'My mother asks after you, {you}. She does not ask after me.'],
    ],
    'fear' => [
        'face' => ['I have seen you about. I was looking for the other pavement.', 'Do I know you? No. Let us keep that up.', 'You have the kind of face people describe to a sergeant.'],
        'known' => ['You are {you}. I was only saying what a nice evening it was, before.', '{you}. There is nothing in my pockets. I looked when I saw you coming, to save you the trouble.', 'You are {you}. They told me you were taller. I did not argue then either.'],
        'name' => ['You are {you}. My landlady crosses herself. She is not religious.', '{you}. The dogs went quiet two minutes ago. I did wonder.', 'If this is about the money, {you}, I will find some. If it is not, I will find some anyway.'],
        'great' => ['{you}. I had a whole speech for this. It was mostly the word please.', 'They stopped talking when you turned into the street, {you}. All of them. It is a long street.', 'I never saw you, {you}. I have been never seeing you for weeks.'],
    ],
    'both' => [
        'face' => ['I have heard two things about you. I am waiting for a third.', 'You were kind to one of us and hard on another. I am trying to work out which I am.'],
        'known' => ['You are {you}. My brother says one thing about you and his jaw says another.', '{you}. I would lend you my coat, and then I would count the buttons.'],
        'name' => ['You are {you}. Half of {city} owes you a drink and the other half owes you a wide berth.', '{you}. I never know whether to shake your hand or show you mine are empty.'],
        'great' => ['{you}. There are people who would hide you and people who would hide from you. It is the same people.', 'You are {you}. In {city} that is a reference and a threat, and I would like the first.'],
    ],
],
// and now and then by temper instead, from `known` up
'temper' => [
    'fear' => [
        'hot' => ['You are {you}. I am not scared of you. I am standing behind this counter because I like it here.', 'So you are {you}. Go on then. No? No. Good evening.'],
        'proud' => ['{you}. Everybody steps aside for you. I was going that way already.', 'I do not lower my voice for you, {you}. I have a cold.'],
        'cold' => ['{you}. People like you come to an end. I am not in a hurry to see it.'],
        'sly' => ['{you}. I tell people we are friends. It is very good for business. Do not trouble yourself to agree.'],
        'kind' => ['You are {you}. They say dreadful things. Have you eaten?'],
        'nervy' => ['Yes. No. Whatever it was, {you}, yes. I have taken my hat off, look.', '{you}. I was just going. I have been just going since they said you were in town.'],
    ],
    'trust' => [
        'hot' => ['{you}! Somebody ran you down in here on Tuesday. He is drinking through a straw.'],
        'proud' => ['{you}. I do not say this often. Good evening.'],
        'cold' => ['You have been decent for a while now, {you}. I am still watching, but I am sitting down to do it.'],
        'sly' => ['Everybody trusts you, {you}. Do you know what I could do with that?'],
        'kind' => ['There you are, {you}. I kept you the dry chair.'],
        'nervy' => ['It is only you, {you}. Only {you}. You can put the poker down, Mother.'],
    ],
],
// with the deed in it, where it is known
'deed' => [
    'trust' => ['They tell me you {did}. I said that I had always thought so.', 'You are {you}. You {did}. People still bring it up, and not only when you are here.', 'My cousin will not stop telling it, how you {did}. He was not even there.'],
    'fear' => ['They tell me you {did}. I was not told by anybody you need to look for.', 'You are {you}. You {did}. I heard it through a wall, and moved the bed.', 'So it was you who {did}. I say so with respect, and from over here.'],
    'both' => ['They tell me you {did}. Some of them were smiling.', 'You are {you}. You {did}. I have not decided what I think of it, so I think of it often.'],
],
// from somebody who works at the same company as the player
'work' => [
    'trust' => ['{you} works here, I tell them. They come in to look at you. Two of them bought something.', 'With you on the rota nobody asks to see the books, {you}.', 'The till is never short on your days, {you}. We did wonder which of us that was about.'],
    'fear' => ['Nobody has complained since you started here, {you}. Not about anything.', 'They pay on time now, {you}. They see you through the window and they pay on time.', 'You take the chair by the door, {you}. No, we insist. We took a vote.'],
    'both' => ['The customers ask whether you are in today, {you}. I have learned to ask why before I say.', 'It is good to have you here, {you}. It would be worse to have you somewhere else.'],
],
// where they were when they said it, for the street
'street' => ['Outside a shut door, {who} looks up.', '{who} stops in the middle of a sentence that was about you.', '{who} is leaning on a wall, holding most of it up.', '{who} crosses over, having thought about it.'],

// the doors. what they are for, in a line
'doors' => [
    'table' => ['A table kept', 'Known for anything at all, and somebody keeps you a chair for an evening. It rests you.'],
    'tip' => ['A tip', 'Trusted, and somebody tells you a true thing you can use: a place going, a price, a job that is being planned.'],
    'job' => ['A job offer', 'Trusted a great deal, and somebody speaks for you where they work. You start the same minute.'],
    'warning' => ['A warning', 'With a friend in town, you hear of it when somebody is coming for you.'],
],
'table' => [
    'trust' => ['Your chair is by the wall, where the draught is not. Nobody else is to have it tonight.', 'I have put a card on the table. It says RESERVED. I spelled it myself.'],
    'fear' => ['There is a table. There was a party of six at it. They remembered something.', 'Sit wherever you like. You will, so I have put a cloth on it.'],
    'both' => ['I kept you the corner. You can see the door from it, and the door can see you.'],
    'sat' => ['You sat for an hour with your back to a wall and nobody wanted anything. {who} would not hear of money.', 'Soup, a clean glass, and somebody else\'s song. {who} stood by the table until it was finished.', 'You put your feet up. {who} moved the ashtray twice and asked you nothing, which is the whole art of it.'],
],
'tip' => [
    'post' => ['They are short of a pair of hands at {firm}. {post}, {wage} a day at your level. Ask before somebody\'s nephew does.', 'You did not hear it from me, but there is a stool empty at {firm}. {post}. It pays {wage} a day to somebody like you.'],
    'price' => ['Take {good} to {city} just now. It fetches {sell} a crate, and in {home} they let it go for {buy}.', 'They cannot get enough {good} in {city}. {sell} a crate this minute. It is made in {home}, for {buy}.'],
    'till' => ['{gang} mean to have the till out of {firm}. They have told everybody but {firm}.', 'If you have friends at {firm}, tell them to bank early. {gang} have been measuring the window.'],
    'vault' => ['{gang} mean to go down to {firm} and come up with their vault. Bring sandwiches.', 'Somebody sold {gang} a drawing of the cellar under {firm}. It is not even a good drawing.'],
],
'job' => ['I told them about you. {post}, {wage} a day. Say yes and you start now, and nobody makes you wait in the passage.', 'There is a place going as {post}, and I said I knew just the person. {wage} a day. Do not be early, it upsets them.', 'I gave my word for you. {post}, {wage} a day. It is the only one I have, so mind it.'],
'warning' => ['{foe} has been asking what time you get in. I said you never do. It will not hold for ever.', '{foe} was describing you to people last night. It was a very good likeness, down to the hat.', 'You have been good to me, so: {foe} means to have it back out of you. I have said nothing, and I said it to you.'],
];
