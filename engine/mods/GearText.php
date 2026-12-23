<?php
declare(strict_types=1);

/**
 * LMCodes: the words for engine/mods/Gear.php: what is told about things people keep, how worn in they are, and what they are known for.
 */

/** Where a keepsake was before anybody wrote anything down. {city} is one of the cities. */
const MCC_GEAR_PAST = [
    'Left on a train to {city}. Claimed twice, by two different people, neither of them right.',
    'Came with a flat in {city}. So did the damp, but nobody wrote papers for the damp.',
    'Won at cards in {city} from a man who asked for it back and then thought about it.',
    'Spent eleven years in a drawer in {city}. Says it does not want to talk about it.',
    'Was evidence in {city} until the evidence room had its little fire.',
    'Bought by somebody in {city} for their mother, who said thank you and gave it away.',
    'Sat in a lost property office in {city} long enough to be given a birthday.',
    'Part of a set once. The rest of the set is in {city} and they are not on speaking terms.',
    'A widow in {city} threw it out of a window. It was aimed.',
    'Changed hands four times at one wedding in {city}.',
    'Somebody in {city} is still looking for it. Not very hard.',
    'Held a door open in {city} for most of a decade.',
    'Pawned in {city} every winter and collected every spring, until one spring it was not.',
    'Lent to a cousin in {city}. You know how that goes.',
];

/** How worn in a thing is: from so many days of being carried => [the word, what is said of it, the same for what goes in a pocket]. */
const MCC_GEAR_WORN = [
    0 => ['Not worn in', 'It still smells of whoever had it last.', 'It does not know which pocket is its own yet.'],
    3 => ['Settling', 'It has stopped squeaking when you turn round.', 'It has found its pocket.'],
    10 => ['Worn in', 'It bends where you bend.', 'The corners have gone soft.'],
    30 => ['Well worn', 'Anybody else would find it uncomfortable.', 'You reach for it without looking, and it is there.'],
    90 => ['Part of the family', 'It could walk home by itself. It knows the way.', 'You would notice it missing before you noticed your keys.'],
];

/**
 * What a thing is known for, in one line. Each is asked for its measure (gear_fame()), and the one that stands out most is told: from the
 * smallest to the largest, two ways of saying it each. {n} is the number, {money} a sum.
 */
const MCC_GEAR_FAME = [
    'wins' => [
        [5, ['{n} fights won with it about. It is starting to look pleased with itself.', 'It has been there for {n} wins and has not mentioned it once.']],
        [25, ['{n} fights won. People have begun to ask whether you brought it.', 'It has {n} wins behind it. Somebody at the tent keeps count in chalk.']],
        [100, ['{n} wins. There are people who cross the road for it, whoever is holding it.', '{n} fights won, and it still has not learned to be modest.']],
    ],
    'owners' => [
        [2, ['Second hand, and none the worse for it.', 'Somebody had it before. They speak well of it.']],
        [4, ['{n} people have owned it. None of them admits to letting it go.', 'It has had {n} owners and picked up a habit from each.']],
        [8, ['{n} owners. It does not get attached any more.', '{n} people have called it theirs. It has stopped correcting them.']],
    ],
    'best' => [
        [1, ['Went for {money} once, to somebody who knew what they were doing. They say.', 'Once sold for {money}, and both of them walked away smiling.']],
        [3, ['Somebody paid {money} for it, sober, in front of a witness.', '{money}, somebody gave for it. It has been insufferable since.']],
    ],
    'cities' => [
        [3, ['It has seen {n} cities. It liked one of them.', 'Better travelled than most of the people it meets: {n} cities.']],
        [7, ['{n} cities. It could draw the map from memory.', 'It has been through {n} cities and searched in most of them.']],
        [12, ['{n} cities. There is nowhere left to send it.', '{n} cities, and not one stamp in the right place.']],
    ],
    'days' => [
        [10, ['Worn in over {n} days. It has got the measure of whoever has it.', 'Carried for {n} days, and it has stopped looking new in photographs.']],
        [45, ['{n} days on the streets. The streets came off worse.', '{n} days of being carried about. It answers to a cough.']],
        [150, ['{n} days of daily use. Museums have older things in worse company.', '{n} days. It has outlasted two pairs of good shoes and one good intention.']],
    ],
    'legend' => [[1, ['People knew its name before they knew yours.', 'There is a song about it. Nobody will say who wrote the third verse.']]],
    'none' => [[0, ['Nobody has anything to say about it yet. Give it time.', 'It has not done anything yet. It is thinking about it.', 'No reputation to speak of. It is early days.']]],
];

/**
 * What people say when they see somebody: [where: 's' in a shop, 't' in the street, 'b' either; what they see; the words]. What they see is
 * 'y:' a style of engine/Clothes.php, 'p:' one piece, 'a:' how the clothes are taken (MCC_LOOK_AIRS), 'c:' a class of weapon on show
 * (MCC_ARMS_CLASSES), 'k' something kept in the pocket ({thing}), 'n' nobody worth a word. The key is what is written down as heard.
 */
const MCC_GEAR_SAID = [
    'hood1' => ['s', 'y:hood', 'The security man follows you as far as the biscuits, then sees you look at the price of them and relaxes.'],
    'hood2' => ['t', 'y:hood', 'A woman moves her handbag to the other shoulder, sees you see it, and moves it back.'],
    'up1' => ['s', 'y:hoodup', '&ldquo;Hood down in here, love. The camera has a job to do.&rdquo;'],
    'up2' => ['t', 'y:hoodup', 'Two lads in hoods nod at you. You are apparently a member.'],
    'puff1' => ['b', 'y:puffer', '&ldquo;Is it cold where you come from?&rdquo; says an old man in shirtsleeves.'],
    'puff2' => ['s', 'y:puffer', 'You take down four tins with one elbow and walk on as if it was somebody else.'],
    'gilet1' => ['b', 'y:gilet', 'Somebody asks you about interest rates. It is the gilet.'],
    'track1' => ['t', 'y:track', '&ldquo;Running to or from?&rdquo; says the man at the paper stand.'],
    'track2' => ['s', 'y:track', 'A small boy asks which team. You say reserves.'],
    'bomb1' => ['t', 'y:bomber', 'A man of sixty says he had that jacket. He says it like a eulogy.'],
    'denim1' => ['b', 'p:denim_blue', '&ldquo;Vintage,&rdquo; says a student, meaning you.'],
    'viz1' => ['s', 'y:hivis', 'Three people ask you where the lightbulbs are. You tell them. You seem to know.'],
    'viz2' => ['t', 'y:hivis', 'Somebody asks how long the road will be up. You suck your teeth and say weeks.'],
    'tee1' => ['b', 'y:tee', '&ldquo;I saw them live,&rdquo; says a man at your T-shirt. &ldquo;Before they were bad.&rdquo;'],
    'kit1' => ['b', 'y:kit', '&ldquo;Sunday,&rdquo; says a stranger in the same shirt, and shakes his head. You shake yours.'],
    'kit2' => ['s', 'y:kit', 'The man at the till supports the other lot. Your change arrives one coin at a time.'],
    'cap1' => ['s', 'y:ballcap', '&ldquo;Could you look up at the camera, please?&rdquo; You could. You do not.'],
    'cap2' => ['t', 'y:ballcap', 'A tourist asks you for directions, and thanks you, and goes the other way.'],
    'buck1' => ['b', 'y:bucket', '&ldquo;Festival?&rdquo; asks a girl. &ldquo;No,&rdquo; you say. She looks sorry for you.'],
    'phon1' => ['s', 'y:phones', 'Somebody says your total three times. There is nothing playing. You heard the first one.'],
    'phon2' => ['t', 'y:phones', 'A man with a clipboard sees the headphones and lets you live.'],
    'fed1' => ['t', 'y:fedora', 'A child asks her father if you are in a film. He says not a good one.'],
    'fed2' => ['s', 'y:fedora', '&ldquo;Nice hat,&rdquo; says the till, and you both wait to find out if that was a joke.'],
    'top1' => ['b', 'y:topper', 'Somebody asks who died. It is a fair question.'],
    'stet1' => ['t', 'y:stetson', 'A bus driver touches an imaginary brim at you. You touch the real one.'],
    'fur1' => ['s', 'y:fur', '&ldquo;Is that real?&rdquo; asks the girl on the till, about the coat. Or about you.'],
    'fur2' => ['t', 'y:fur', 'A small dog takes against your coat, on behalf of somebody it knew.'],
    'tren1' => ['t', 'y:trench', 'A man sees the trench coat, stops talking into his phone, and starts talking about the weather.'],
    'tren2' => ['s', 'y:trench', 'The manager comes out to ask if this is about the inspection. You say not today.'],
    'over1' => ['s', 'y:over', '&ldquo;Deep pockets on that,&rdquo; says the shopkeeper. He watches them all the way round.'],
    'din1' => ['b', 'y:dinner', 'Somebody hands you an empty glass. It takes them a moment. You keep the glass.'],
    'cape1' => ['b', 'y:cape', 'The automatic doors close on the cape. Everybody pretends to be looking at the magazines.'],
    'robe1' => ['s', 'y:robe', '&ldquo;Long night?&rdquo; says the till. You are in a dressing gown. There is no short answer.'],
    'gown1' => ['t', 'y:gown', 'A taxi stops without being asked. It is that sort of dress.'],
    'suit1' => ['s', 'a:smart', 'You are called &ldquo;sir or madam&rdquo; in one breath by a boy on his first day.'],
    'suit2' => ['t', 'a:smart', 'Somebody asks if you are a solicitor, and looks as if they need one.'],
    'fla1' => ['t', 'a:flash', 'A lad photographs you for reasons of his own. He says it is ironic.'],
    'fla2' => ['s', 'a:flash', 'The price goes up while you are walking over to it. You can hear the sticker.'],
    'rou1' => ['s', 'a:rough', 'The shopkeeper&rsquo;s brother comes out from the back, just to stand there.'],
    'rou2' => ['t', 'a:rough', 'The pavement in front of you empties, politely, for about forty yards.'],
    'qui1' => ['s', 'a:quiet', 'The man behind you is served first. Then the woman behind him. You are very good at this.'],
    'qui2' => ['t', 'a:quiet', 'Somebody you robbed once says excuse me and walks round you.'],
    'jean1' => ['s', 'y:jeans', '&ldquo;Are they meant to look like that?&rdquo; asks somebody&rsquo;s grandmother. They are.'],
    'skin1' => ['t', 'y:skinny', 'You step up a kerb with care. The jeans have a view on kerbs.'],
    'jog1' => ['b', 'y:joggers', '&ldquo;Day off?&rdquo; You say yes. It is easier than explaining the hours.'],
    'carg1' => ['s', 'y:cargo', 'You go through nine pockets for your wallet. The queue counts along.'],
    'trai1' => ['t', 'p:trainers_white', 'A puddle and a pair of white trainers meet, and only one of them is bothered.'],
    'trai2' => ['b', 'y:trainers', '&ldquo;They do not make those any more,&rdquo; says a boy, who then tells you who does.'],
    'slid1' => ['b', 'y:sliders', 'Somebody looks at your feet, then at the sky, then at your feet.'],
    'spat1' => ['t', 'y:spats', 'An old man looks at your spats and has to sit down for a minute.'],
    'lany1' => ['s', 'y:lanyard', '&ldquo;Oh good, you are here about the freezer,&rdquo; says the manager, to the lanyard.'],
    'lany2' => ['t', 'y:lanyard', 'A security guard reads &ldquo;Neil&rdquo; on your pass and tells you to have a good one, Neil.'],
    'sling1' => ['t', 'y:sling', '&ldquo;Got any going?&rdquo; says a lad to your bag. It holds a phone charger and half a sandwich.'],
    'vape1' => ['s', 'y:vape', 'The smoke alarm considers your cloud of mango, and lets it go.'],
    'cig1' => ['t', 'y:cigar', 'Somebody coughs at your cigar from across the road. Purely in principle.'],
    'coff1' => ['b', 'y:coffee', '&ldquo;Oh, you got one,&rdquo; says a man you have never met, looking at your coffee and then at his hands.'],
    'tote1' => ['s', 'y:tote', '&ldquo;Would you like a bag?&rdquo; You hold up the bag. You are both pleased with you.'],
    'boar1' => ['t', 'y:board', 'Three children ask you to do a trick. You say you are retired.'],
    'mob1' => ['t', 'y:mobile', 'Somebody asks you the time. You look at the crack in your phone and guess.'],
    'viol1' => ['t', 'y:violin', '&ldquo;Give us a tune, then,&rdquo; says the paper seller. You both look at the violin case. He goes back to his papers.'],
    'umb1' => ['s', 'y:umbrella', 'Your umbrella drips on the good carpet. Nobody asks you to stand it anywhere.'],
    'bouq1' => ['t', 'y:bouquet', '&ldquo;What have you done?&rdquo; says a woman, at the flowers.'],
    'club1' => ['s', 'c:club', '&ldquo;Off to a match?&rdquo; says the till, about what is under your coat. You say more or less.'],
    'blad1' => ['t', 'c:long', 'You are advised by a passing cyclist that you are &ldquo;poking out&rdquo;.'],
    'gun1' => ['s', 'c:rifle', 'The shopkeeper looks at the shape under your coat and remembers a discount he cannot, on reflection, offer.'],
    'gun2' => ['t', 'c:heavy', 'You sit down on the bus and the seat beside you, for once, stays free all the way.'],
    'keep1' => ['s', 'k', 'You turn your {thing} over in your fingers while you wait. &ldquo;Is that for sale?&rdquo; asks the till. It is not.'],
    'keep2' => ['t', 'k', 'An old man sees your {thing}, starts to say something about 1961, and thinks better of it.'],
    'keep3' => ['b', 'k', 'You check that your {thing} is still in your pocket. Somebody sees you check.'],
    'none1' => ['s', 'n', '&ldquo;Next,&rdquo; says the till, to the person you are.'],
    'none2' => ['t', 'n', 'Somebody waves at you. You wave back. It was for somebody behind you.'],
    'none3' => ['b', 'n', 'You catch your reflection in a window, and for a second neither of you gives way.'],
];
