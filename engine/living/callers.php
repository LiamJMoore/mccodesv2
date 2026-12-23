<?php
/**
 * People who come back. key => ['from', 'if', 'title', 'text', 'choices'].
 *
 * from: what brings them, a 'seed' in MCC_DEEDS (robbed, mugged, beat, spared, helped, deal), or 'next' for a visit that
 *       only follows from an earlier one, or 'arc' for the end of a storyline.
 * if:   when it may happen: "level>=5 law<=-25 gang !gang mark:kept !mark:kept". A mark is something a choice left behind.
 * A choice is [what you say, what it takes, how it goes, what comes of it, how it goes wrong, what comes of that].
 * What it takes: m-3 (money), give:Item, energy:10, brave:2, needs: gang / skill:key / street>=25 / mark:key, and the odds:
 *       odds:60, and what helps them: +15:gang +10:skill:shoes +10:law>=25 +10:mark:key. No odds means it is certain.
 * What comes of it: m+4 or m-2 (money, in units that grow with level), x+2 (percent of the experience for a level),
 *       law+5 (standing), jail:20, hosp:15 (minutes), item:Name, mark:key, next:scene:3-7 (days), push:food:+0.03.
 *
 * The page works out from this what a choice costs and risks and prints it on the button, so nothing here can hide a
 * danger. {p} is the person's name, {f} their first name, {who} the player it was to do with (npc in `if`: only when that is nobody real), {city} where it happened.
 * Plain text: no HTML.
 */
return [
    // ------------------------------------------------------------ somebody you robbed
    'wallet' => ['robbed', '', 'The photograph', 'You took a wallet from {p} a while back. They have found out where you drink. They are not here about the money. There was a photograph behind the notes, and they would like it, if you still have it.', [
        ['Give back the photograph', '', 'They look at it for some time. "You kept it flat," they say, and go.', 'street+4 mark:gave_back next:photo_back:4-9', '', ''],
        ['Sell it to them', '', 'They count the money onto the bar in small notes. It takes a while. You feel every one of them.', 'm+4 street-4 next:photo_bill:5-10', '', ''],
        ['Say you never had it', 'odds:55 +15:skill:shoes', 'They look at your left hand, then at the door. They decide to believe you.', '', 'They knew you would say that. So did their brother, who has been standing behind you.', 'hosp:15 street-3'],
    ]],
    'watchman' => ['robbed', '', 'The night watchman', 'On the night you did a job in {city}, {p} was the one asleep in the chair. They have been let go. They have brought the chair.', [
        ['Pay them a month', 'm-3', '"I was not asleep," they say, folding it away. "I was resting my eyes at you."', 'union+5 street+3 mark:watchman next:watchman_desk:5-9', '', ''],
        ['Write them a reference', 'odds:65 +15:press>=25 +10:level>=10', 'You describe them as alert. It gets them a better post than the last one.', 'union+3 x+1 mark:watchman next:watchman_desk:6-12', 'The new employer telephones the old one, who describes them as asleep. It comes back to you.', 'union-3'],
        ['Tell them to keep the chair', '', 'They set it down facing your window and sit in it until morning.', 'union-4', '', ''],
    ]],
    'witness' => ['robbed', '', 'Good eyesight', '{p} washes windows opposite the place you robbed in {city}. They describe your coat, your hat and which pocket. Their memory, they say, is a thing that comes and goes with the rent.', [
        ['Pay the rent', 'm-2', 'They cannot now recall a coat.', 'street+2 next:witness_again:7-14', '', ''],
        ['Pay it for the year, and shake on it', 'm-5', '"What robbery?" says {p}, and asks after your family.', 'street+5 mark:bought_eyes', '', ''],
        ['Point out how high up they work', 'odds:60 +15:gang +10:old>=25', 'They look at the ladder and see what you mean. It is a quiet conversation after that.', 'street-5 old+3', 'They have already told somebody. The somebody is wearing a uniform.', 'jail:25 law-4'],
    ]],
    'insurer' => ['robbed', 'level>=3', 'Better than new', 'The shop you turned over in {city} belongs to {p}. The insurance paid for twice what you took. They have come to ask whether you are free on Thursday.', [
        ['Rob it again, by appointment', 'brave:3 odds:75 +10:skill:fingers', 'The door is on the latch and there is a sandwich out. You share the difference.', 'm+7 money-4 law-2 next:insurer_man:4-8', 'The company has sent somebody to sit in the dark with a notebook. You leave by the window and it is not open.', 'hosp:20 money-4'],
        ['Decline, and keep quiet about it', '', '"Shame," they say. "You had such a light touch." They leave you a bottle.', 'item:Nip of Whisky', '', ''],
        ['Have a word with the insurers', '', 'They are grateful, in writing. {p} has shut up shop.', 'm+4 money+6 street-3 law+2', '', ''],
    ]],
    'landlady' => ['robbed', '', 'Third stair creaks', 'You hid from the police on a staircase in {city}. {p} lives at the top of it and told them nobody had come in. They would now like some coal carried up.', [
        ['Carry the coal', 'energy:8', 'Four flights, six sacks. There is tea at the top, and a cake older than you are.', 'street+4 x+1 mark:landlady next:landlady_key:5-10', '', ''],
        ['Pay somebody to carry it', 'm-1', '{p} watches the hired boy do it and says nothing, at length.', 'street+1', '', ''],
        ['You owe nobody anything', '', '"No," says {p}. "I see that." The third stair will be louder next time.', 'street-4', '', ''],
    ]],
    'copycat' => ['robbed', 'level>=4', 'Your handwriting', 'Somebody has been robbing chemists in {city} and leaving your name. {p} has traced them to a room over a laundry, and thinks you might want the address before the police do.', [
        ['Buy the address and go round', 'm-1 odds:65 +15:gang +10:skill:hands', 'They are nineteen and have a scrapbook about you. You take the scrapbook.', 'x+2 old+3 mark:copycat next:copycat_wants:4-9', 'They have a scrapbook and a cricket bat.', 'hosp:20'],
        ['Send the police round', '', 'It is the first letter you have ever signed. The Department frames it.', 'law+5 street-3 old-3', '', ''],
        ['Let them build the reputation', '', 'You read about your week in the paper. You have been busy.', 'press+3 law-4 old+2', '', ''],
    ]],
    'dog' => ['robbed', '', 'The guard dog', 'The dog from a yard you robbed in {city} has followed you home. {p}, who owned it, is at the door. The dog is behind your legs.', [
        ['Give the dog back', '', 'It goes, looking over its shoulder. {p} shakes your hand, then remembers who you are.', 'union+3', '', ''],
        ['Buy the dog', 'm-2', 'They count the money. "It bites," says {p}. It has never bitten anybody in its life.', 'street+3 mark:dog next:dog_days:4-9', '', ''],
        ['Say it is a different dog', 'odds:50 +10:skill:shoes', '{p} calls it by name. It looks at the ceiling. A professional.', 'mark:dog next:dog_days:5-10', '{p} calls it by name and it knocks you down getting there. You land on the boot scraper.', 'hosp:10'],
    ]],
    'constable' => ['robbed', '!mark:constable', 'A slow runner', 'The constable who chased you through {city} had you at the corner, and stopped to tie a lace. Now {p} is in your doorway, out of uniform. "My mother is ill," they say. "I am not asking for a present. I am asking for a loan."', [
        ['Lend it', 'm-4', 'They write you a receipt, with a number on it. They really do mean to pay it back.', 'law+5 mark:constable next:constable_pays:6-12', '', ''],
        ['Give it, and say so', 'm-4', '{p} looks at the money as if it had said something. "I will have to think about this."', 'law+7 mark:constable old-2 next:constable_sorry:6-12', '', ''],
        ['Make a note of the badge number', '', 'You do not say what the note is for. {p} does not ask. The next one will not stop to tie anything.', 'law-6 old+4 mark:badge', '', ''],
    ]],
    'pawn' => ['robbed', 'level>=2', 'In the window', '{p} has a pawnshop in {city} and a clock in it that you sold them. The clock\'s owner has walked past twice and slowed down the second time.', [
        ['Buy the clock back', 'm-2', 'You carry it home in a blanket. It strikes thirteen on the bridge and nobody turns round.', 'x+1 old+1', '', ''],
        ['Post it to its owner', 'm-3', 'No note. It is in the paper by Friday, under Miracles.', 'press+4 street+4 mark:gave_back', '', ''],
        ['Tell {f} to change the face', 'odds:60 +15:old>=25', '{f} knows somebody. It is a different clock by morning, and a better one.', 'm+3 old+2', 'The owner made the clock. They know its insides, and now they know yours.', 'jail:20 law-3'],
    ]],
    'marked' => ['robbed', 'law<=-60', 'A quiet lunch', 'Inspector {p} has bought you lunch. Nobody is being arrested. "It costs me four men to follow you about {city}," they say, "and it costs you whatever it costs you. I thought we might both save some money."', [
        ['Pay for lunch, and for the four men', 'm-7', 'They fold the bill inside the money. The car outside your window has gone by evening.', 'law+18 street-3', '', ''],
        ['Give them a name instead', '', 'It is not a good name, but it is a name. You leave without finishing the soup.', 'law+14 old-10 mark:named next:named_back:5-10', '', ''],
        ['Order the most expensive thing and leave', '', 'It is lobster. {p} watches you through the window all the way down the street.', 'law-5 old+5 press+3', '', ''],
    ]],

    // ------------------------------------------------------------ to do with somebody you mugged
    'iou' => ['mugged', '', 'A debt changes hands', 'There was a slip of paper in what you took from {who}. It said they owed {p} a sum by Friday. It is Saturday. {p} takes the view that the debt goes with the pocket.', [
        ['Pay it', 'm-3', '{p} tears the paper into four and gives you one piece, for your records.', 'old+4 money+2', '', ''],
        ['Tell them where to find {who}', '', 'They write it down. "You will not mind if I mention your name," says {p}, not as a question.', 'old+2 street-4', '', ''],
        ['Eat the piece of paper', 'odds:55 +10:skill:skin +15:gang', 'It takes three swallows. {p} has never seen this before and is not sure what the rule is.', 'old-3 x+2', 'It takes three swallows. {p} waits politely, then has you held upside down in case.', 'hosp:15 m-2'],
    ]],
    'ring' => ['mugged', '', 'Engraved', 'The ring you took off {who} has a date inside it. {p} has the other one. They have not told the police. They have told their grandmother, who is outside in a car.', [
        ['Hand it over', '', 'The grandmother nods at you through the glass. You are not sure what you have been spared.', 'street+4 old+3 mark:gave_back', '', ''],
        ['Ask what it is worth to them', '', 'It is worth a good deal. {p} pays it without looking at you, and the car does not leave until you do.', 'm+6 street-5 old-4 next:grandmother:4-8', '', ''],
        ['Say you sold it, and offer to find it', 'energy:8 odds:70 +15:old>=25', 'You make a show of finding it, and take a finder\'s fee. Everybody is satisfied but you.', 'm+3 street+1', 'The grandmother asks to see your other hand. You are wearing it.', 'hosp:20 old-3'],
    ]],
    'cousin' => ['mugged', '', 'Family', '{who} has a cousin. You can tell it is a cousin by the chin, which is about level with your hat. "{p}," they say, by way of introduction, and shut the door behind them.', [
        ['Give back what you took', 'm-3', '{p} counts it, takes off their hat and becomes quite good company.', 'street+3 mark:cousin_paid', '', ''],
        ['Swing first', 'odds:50 +15:skill:hands +10:skill:dirty', 'It is like felling a wardrobe. It is a very satisfying noise.', 'x+3 old+4 street-2 mark:cousin_felled next:cousin_twice:4-8', 'You connect. {p} looks at the place with interest.', 'hosp:35'],
        ['Climb out of the window', 'odds:75 +15:skill:shoes', 'Along the ledge, down the pipe, onto a coal cart. {p} waves.', 'x+1', 'The pipe comes too.', 'hosp:20'],
    ]],
    'quote' => ['mugged', '', 'For the record', '{p} is writing four hundred words for the Courier about street robbery in {city}. They have spoken to {who}. They would like your side, or your picture.', [
        ['Give them a good quote', '', '"I take from the pocket," you say, "and never from the heart." It runs in bold. You are recognised twice on the way home.', 'press+6 law-4', '', ''],
        ['Pay for the other four hundred words', 'm-3', 'The piece comes out as a feature on ducks.', 'press-2 law+3', '', ''],
        ['Take the camera', 'odds:65 +10:skill:fingers', 'There are eleven pictures on it. Ten are of somebody who will pay to have them.', 'm+4 press-7 old+3', 'There is a second camera. There is always a second camera.', 'press-7 law-4'],
    ]],

    // ------------------------------------------------------------ to do with somebody you put in hospital
    'nurse' => ['beat', '', 'The bill', '{p} was on the ward when they brought {who} in. They have come straight from the shift with the bill in one hand. "Somebody is going to pay this," says {f}, "and I have walked four miles past people it was not."', [
        ['Pay the bill', 'm-4', 'They stamp it. They have brought the stamp.', 'street+5 union+2 mark:nurse next:nurse_owes:5-12', '', ''],
        ['Give them supplies for the ward', 'give:Roll of Bandage', '{f} turns it over. "That is one of ours," they say, but they put it in their bag.', 'street+4 push:medicine:-0.02 mark:nurse', '', ''],
        ['Ask how {who} is getting on', '', '"Better than you are," says {f}, and leaves the bill on the table, where it stays.', 'street-3', '', ''],
    ]],
    'hired' => ['beat', 'npc', 'Underpaid', '"{who} hired me to break your arm," says {p}, sitting down. "Then they paid me what an arm was worth before the war. I feel bad about it. I thought I would see what you felt."', [
        ['Pay more', 'm-3', 'They show you the arm they would have picked. It is your good one.', 'old+2', '', ''],
        ['Hire them to go back', 'm-5 odds:80', 'There is a certain symmetry to it. You hear about it from three people by the weekend.', 'old+5 x+2 street-3', 'They keep both fees and leave town. You have to admire the arithmetic.', 'old-1'],
        ['Tell them to pick an arm', 'odds:50 +15:skill:skin +10:gang', 'They look at you for a while. "No," says {p}, "I do not think I will," and they buy the next one.', 'x+3 old+4', 'They pick the good one.', 'hosp:40'],
    ]],
    'promoter' => ['beat', 'level>=3', 'A nice left', '{p} has a hall in {city}, a ring in the hall and nobody in the ring on Saturday. They saw what you did to {who}. "I am not a violent person," they say. "I just sell the tickets."', [
        ['Fight on Saturday', 'energy:15 odds:55 +10:skill:road +10:skill:hands +10:skill:skin', 'Six rounds. You remember four. They lift the arm that works.', 'm+8 x+2 press+3 mark:fighter next:promoter_again:5-10', 'Six rounds. You remember one. {p} says the crowd loved your heart.', 'm+2 hosp:30'],
        ['Lose on Saturday, for money', 'energy:15', 'You go down in the fourth like somebody looking for a coin. {p} pays you in the car.', 'm+7 street-4 old+4 mark:diver next:promoter_dive:5-10', '', ''],
        ['Stay home on Saturday', '', '"You will think about it," says {p}. You do.', '', '', ''],
    ]],
    'kitchen' => ['beat', '', 'Sleeves', 'There is a soup kitchen in {city} and {p} runs it with a wooden spoon. {who} eats there now. "You have good strong arms," says {f}. "I would like to see them do something else."', [
        ['Wash up for an evening', 'energy:10', 'Four hundred bowls. Nobody asks your name. Somebody dries.', 'street+7 x+1 push:food:-0.02 next:kitchen_door:5-10', '', ''],
        ['Send money', 'm-3', 'It arrives, and is turned into onions.', 'street+4', '', ''],
        ['Tell {f} to mind their own soup', '', 'The spoon comes down on the table once. Every dog in the street sits.', 'street-5 old+1', '', ''],
    ]],

    // ------------------------------------------------------------ to do with somebody you beat and walked away from
    'walked' => ['spared', '', 'Word gets about', 'You had {who} on the ground and walked away. {p} saw it from a tram. They have bought you a drink, which has been going on for some time, because they also have a tip and do not know how to bring it up.', [
        ['Drink it and listen', '', 'There is a van. It stops for the lights at the bridge at ten past six. {f} says it as if it were gossip.', 'm+4 x+1', '', ''],
        ['Buy the next one', 'm-1', 'It turns out {f} knows everybody. By closing time so do you.', 'street+5 union+3', '', ''],
        ['Ask who sent them', '', 'Nobody did. {f} is a little hurt. It was only a drink.', 'street-1 law+1', '', ''],
    ]],
    'warned' => ['spared', 'npc', 'Do not go home', '{who} asked {p} to find you. "They said you could have finished it and did not," {f} says, out of breath. "So. There are two men on your stairs. I would not go home until they are bored."', [
        ['Stay out until morning', 'energy:6', 'You sit in an all-night cafe with {f} and a crossword. The men leave at five.', 'street+3 x+1', '', ''],
        ['Go up the back and surprise them', 'odds:60 +15:gang +10:skill:hands', 'They are very surprised. One of them has your spare key, and now you have his wallet.', 'm+5 old-4 x+2', 'There are three.', 'hosp:30'],
        ['Send the Department up the front', '', 'It is the first time you have seen a police car and been pleased.', 'law+4 old-5', '', ''],
    ]],
    'soft' => ['spared', 'level>=5', 'Reputation', '{p} looks after things for the Four Houses. "You left {who} breathing, and people talked," they say. "We were going to offer you something. Now we wonder if you have it in you." They put a name on the table.', [
        ['Give the name a fright', 'brave:4 odds:70 +15:skill:hands +10:gang', 'You do it with a chair and a silence. The name pays up by nightfall.', 'm+6 old+7 street-5', 'The name has a bigger chair.', 'hosp:25 old-2'],
        ['Warn the name', '', 'They pack in ten minutes. They leave you their bicycle, and the Houses leave you a dead fish.', 'street+7 old-7 mark:warned next:name_returns:6-12', '', ''],
        ['Say you are not looking for work', '', '"Nobody is," says {p}. "It looks for you." But they take the paper away.', 'old-1', '', ''],
    ]],
    'foreman' => ['spared', '', 'Temper', '"I need somebody on the gate who can stop," says {p}, a foreman at {city}. "Anybody can start. I saw you with {who}. You stopped." It is one night, there is a strike on, and some of the people coming to the gate are friends of theirs.', [
        ['Stand on the gate', 'energy:10 odds:80 +10:union>=25', 'They shout until two, then somebody brings chestnuts. Nobody is hit. {p} pays you double for it.', 'm+5 union+7 money-4', 'It is quiet until one. You stop everything but the bottle.', 'hosp:15 union+4'],
        ['Open the gate', '', 'You let the trucks in at one o\'clock and look at your shoes. {p} finds out by five past.', 'm+7 money+7 union-10', '', ''],
        ['Not tonight', '', '{p} shrugs. "Then I will ask somebody worse."', '', '', ''],
    ]],
    'apprentice' => ['spared', 'level>=4', 'Lessons', '{p} is about seventeen and has been following you since {city}, badly. "You could have killed {who}," they say. "I want to know how you know when not to."', [
        ['Teach them something', 'energy:10', 'You teach them how to stand, how to fall, and how to leave. They are best at leaving.', 'x+2 street+3 mark:apprentice next:apprentice_job:4-8', '', ''],
        ['Send them home with the fare', 'm-1', 'They take the money and the long way round. You do not see them for a while.', 'street+3', '', ''],
        ['Send them on an errand', '', 'They bring back the envelope and a black eye, and are proud of both.', 'm+4 street-4 old+2 mark:apprentice next:apprentice_job:4-8', '', ''],
    ]],

    // ------------------------------------------------------------ to do with something the law was glad of
    'inspector' => ['helped', '', 'Off the record', 'Inspector {p} would like it noted that nobody is thanking you. They would also like you to look at a list of three addresses in {city} and cough when you see the right one.', [
        ['Cough', '', 'It is a dry sort of cough. {p} offers you a lozenge, wrapped in money.', 'm+5 law+6 old-6', '', ''],
        ['Cough at the wrong one', 'odds:65 +15:law>=25', 'They raid a bridge club. By the time it is sorted out the right address is empty, and grateful.', 'm+6 old+7 law-3', '"That is my sister\'s," says {p}.', 'jail:25 law-6'],
        ['Admire the handwriting', '', '{p} puts the list away. "You are a careful person," they say. It is not quite a compliment.', 'law-1 press+1', '', ''],
    ]],
    'parcel' => ['helped', '', 'No sender', 'There is a parcel on your step. {p}, who carried it, will not say who it is from. "They said you did somebody a good turn. They said you would know which one. They said not to shake it."', [
        ['Open it', 'odds:80', 'Silver, tissue paper, and a card that says only: Quite.', 'm+6 x+1', 'It was somebody else\'s good turn. The somebody else is waiting to see who opens it.', 'hosp:20'],
        ['Hand it in at the station', '', 'It takes three sergeants to open it. They keep the silver and give you the card.', 'law+5', '', ''],
        ['Give it to {f}', '', '{f} has carried parcels for eleven years and never been given one.', 'street+4 union+3', '', ''],
    ]],
    'widow' => ['helped', '', 'Both sides of it', 'The one you helped put away had a family. {p} has come to your door in {city} with a child on each hand. They do not shout. It would be easier if they did.', [
        ['Give them something every month', 'm-4', '{p} takes it. "This does not make us even," they say. You had not thought it did.', 'street+6 old+4', '', ''],
        ['Find {f} some work', 'odds:70 +15:union>=25 +10:gang', 'The Ropewalk needs somebody who can count. {f} can count.', 'union+4 street+4 x+1', 'Nobody will take on the name. {f} knew that before you did.', 'street+1'],
        ['Say it was the law\'s doing', '', '"I know whose doing it was," says {p}. The smaller child looks at you all the way down the stairs.', 'street-5 old-3 next:child:8-14', '', ''],
    ]],
    'informer' => ['helped', 'level>=5', 'A cold morning', '{p} sells the Department what people say in {city}, and thinks you are in the same trade. "There are two buyers for what I have got," says {f}, "and I have only told one of them. Go halves?"', [
        ['Go halves', 'm-2 odds:60 +10:old>=25 +10:law>=25', 'Both buyers pay. Both buyers think they were the only one.', 'm+9 law-2 old-2 mark:informer next:informer_wet:4-8', 'The two buyers have met. They got on.', 'm-2 hosp:15 law-3 old-3'],
        ['Tell the Department about {f}', '', 'They knew. They are pleased to know that you know.', 'law+5 press-2', '', ''],
        ['Tell the Houses about {f}', '', 'They did not know. You wish afterwards that you had asked what they would do.', 'old+8 street-4 mark:told_houses', '', ''],
    ]],
    'clerk' => ['helped', '', 'Lost property', '{p} keeps the evidence room at {city}. Things from your case are to be burned on Friday, and it seems a waste. "I only have to burn the weight," says {f}. "Nobody has ever said of what."', [
        ['Swap it for bricks', 'energy:6 odds:75 +10:skill:shoes', 'The bricks burn very badly. Nobody asks.', 'm+6 law-3', 'Friday comes early, with an inspector.', 'jail:30 law-6'],
        ['Turn it down', '', '{f} burns it all, and stands there watching. "There was a fur," they say.', 'law+2', '', ''],
        ['Report the evidence room', '', '{f} is transferred to traffic. The new clerk counts everything twice.', 'law+5 press+2 street-2', '', ''],
    ]],

    // ------------------------------------------------------------ something you sold, moved or took from a vault
    'short' => ['deal', '', 'Eleven to the dozen', '{p} bought from you in {city} and says it was one short. They have brought the crate. They have also brought somebody to help them carry it, who has not taken their hands out of their pockets.', [
        ['Make up the difference', 'm-2', 'They count it again in front of you. It is right this time. It was right last time.', 'union+3 old+2', '', ''],
        ['Count the crate yourself', 'odds:65 +10:level>=10', 'It is under the straw. {p} finds this very interesting. So does their friend.', 'm+2 x+1', 'There is no straw. There is a trapdoor feeling in your stomach, and then there is the friend.', 'hosp:20 union-2'],
        ['Say that a dozen is eleven here', '', '{p} looks round the room, learns something about the city, and pays you for next time.', 'm+3 old+3 union-4', '', ''],
    ]],
    'taster' => ['deal', '', 'A delicate stomach', 'Somebody drank or wore or drove what you sold in {city}, and is poorly. {p} is their secretary. The somebody sits on the Hill, and {p} would like you to suggest a figure.', [
        ['Suggest a generous one', 'm-5', '{p} writes it down. It appears you have a sense of how things are done.', 'money+8', '', ''],
        ['Suggest a doctor', 'give:Doctors Bag', 'It is wind. The secretary keeps the bag, and the Hill keeps your name.', 'money+10 x+1', '', ''],
        ['Suggest they drink less', '', 'It is repeated at dinner as a joke, then again as a grievance.', 'money-6 street+3 press+2', '', ''],
    ]],
    'customs' => ['deal', 'level>=3', 'Anything to declare', '{p} works for Customs at {city} and has a form. The form says you moved more than you wrote down. "I can lose it," they say, "but I will need help forgetting where I put it."', [
        ['Help them forget', 'm-3', 'They eat it. You had thought they would burn it.', 'law+3 push:favours:+0.02', '', ''],
        ['Pay the duty', 'm-5', 'Nobody has ever done this. {p} has to look up what happens next. There is a certificate.', 'law+6 money+3 x+1', '', ''],
        ['Lose {p}\'s spectacles', 'odds:65 +15:skill:fingers', 'The form is blank as far as they can tell. They thank you for your time.', 'law-2 x+2 union+3', 'They have a second pair. The second pair is on a sergeant.', 'jail:20 law-4'],
    ]],
    'driver' => ['deal', '', 'A third of nothing', '{p} drove for you in {city}, once, in the rain, and says a third was mentioned. You remember saying "a bird". There was a bird. It was on the bonnet.', [
        ['Pay the third', 'm-4', '{f} drives you home. They do not take the corner by the station on all the wheels.', 'union+5 mark:driver next:driver_wheel:4-9', '', ''],
        ['Offer them the next job instead', 'odds:60 +10:gang +10:union>=25', '"Same bird?" says {f}, and laughs, and it is all right.', 'union+2 mark:driver next:driver_wheel:4-9', '{f} takes your hub caps home as a deposit.', 'm-2 union-2'],
        ['There was a bird', '', '"There was," says {f}. You will be walking for a while.', 'union-6', '', ''],
    ]],
    'vault_clerk' => ['deal', 'level>=6', 'The other key', 'The bank has asked who knew about the vault. {p}, who did, has not slept. "They are doing us alphabetically," says {f}. "I am near the middle. I have a sister abroad. I need the boat, or I need something to tell them."', [
        ['Pay for the boat', 'm-5', 'There is a postcard, weeks later. It has a palm tree on it and no message.', 'union+3 street+3 mark:postcard next:postcard:9-14', '', ''],
        ['Give {f} something to tell them', 'odds:70 +15:skill:lawyer', 'It is a wonderful story. It has a limp in it, and a foreign ship.', 'x+2 money-2 press+4', 'They ask {f} to tell it again from the end.', 'jail:35 law-5'],
        ['Tell {f} to stand firm', '', 'They get as far as G.', 'money-3 street-3 law-2', '', ''],
    ]],
    'buyer' => ['deal', '', 'A regular', '{p} liked what you sold them in {city}. They would like more, on a barge, at night, and they will not say who else is on the barge.', [
        ['Go to the barge', 'brave:3 odds:65 +15:gang +10:union>=25', 'A cellist, two bishops and a very good price.', 'm+8 x+1', 'It is the people who used to sell to {p}.', 'hosp:30 m-1'],
        ['Send somebody else to the barge', 'm-1', 'They come back wet, with most of the money, and do not want to talk about it.', 'm+4', '', ''],
        ['Ask to meet somewhere dry', '', '{p} sighs. They pay what it is worth and not a penny over.', 'm+2', '', ''],
    ]],

    // ------------------------------------------------------------ and what came of that
    'photo_back' => ['next', '', 'The other half', '{p}, whose photograph you gave back, has a brother at the harbour office. He has read out a list of ships over supper. It was a long supper, and {f} wrote it down.', [
        ['Use the list yourself', 'energy:6 odds:80 +10:union>=25', 'You are standing on the right quay at the right time with a barrow.', 'm+7 union-2 push:finery:-0.02', 'The right quay, the wrong tide. You save the barrow.', 'hosp:10'],
        ['Pass it to the Ropewalk', '', 'They had the ships. They did not have the times.', 'union+8 street+2', '', ''],
        ['Tell {f} to burn it', '', '{f} looks relieved. The brother has three children.', 'street+5 x+1', '', ''],
    ]],
    'photo_bill' => ['next', '', 'What it cost', 'You sold {p} their own photograph. They have been round every table in {city} telling it, and people have started moving their chairs. {f} is outside now, and so are the chairs.', [
        ['Go out and give the money back', 'm-4', 'It is very quiet. Somebody moves a chair half an inch towards you.', 'street+6', '', ''],
        ['Go out by the kitchen', '', 'The cook watches you go. The cook is one of them.', 'street-3', '', ''],
        ['Buy everybody a drink', 'm-6', 'It is not forgiveness, but it is thirsty work not forgiving somebody.', 'street+9 push:drink:+0.02', '', ''],
    ]],
    'watchman_desk' => ['next', 'mark:watchman', 'A better chair', '{p}, the watchman, sits at the night desk of a private bank now. It has a clock, a lamp and a button. "I shall be resting my eyes on Tuesday," {f} says, "from two until ten past."', [
        ['Come by at two', 'brave:4 odds:75 +10:skill:fingers +10:gang', 'Eight minutes. You leave {f} asleep, or doing it beautifully.', 'm+10 money-6 law-3', '{f} really is asleep. The other watchman is not.', 'jail:35 money-6'],
        ['Tell {f} to keep the job', '', '{f} is quiet for a bit. "It is a very good chair," they say.', 'union+5 money+2 x+1', '', ''],
        ['Sell the hour to somebody else', '', 'The Houses pay by the minute. {f} is let go on Wednesday and does not bring you the chair.', 'm+6 old+5 union-7', '', ''],
    ]],
    'witness_again' => ['next', '!mark:bought_eyes', 'It comes back', '{p}\'s memory has returned. So has the rent. They have remembered the hat now, and a good deal about the pocket.', [
        ['Pay again', 'm-3', '"Same time next month?" says {f}, and you see how it is going to be.', 'street+1 next:witness_again:12-20', '', ''],
        ['Give {f} a proper job', 'm-5', 'A window round in the good part of town. It is remarkable what they do not see up there.', 'street+5 union+2 mark:bought_eyes', '', ''],
        ['Confess to something smaller', '', 'You pay a fine for the hat. There is nothing left to sell, and {f} is quite put out.', 'm-2 law+4', '', ''],
    ]],
    'insurer_man' => ['next', '', 'Twice is a pattern', 'A man from the insurance has a ledger with your two visits in it, side by side. {p} does not work for the police. "The police cost us money," they say. "I would rather you did."', [
        ['Tell them who left the door open', '', 'They close the ledger. The shop closes a week later.', 'm+3 money+6 street-5', '', ''],
        ['Buy the page', 'm-5', 'They cut it out with a ruler. A tidy mind.', 'money+3', '', ''],
        ['Set light to the ledger', 'odds:55 +10:skill:dirty +10:old>=25', 'It goes up like a bad debt. {p} watches eleven years of work turn into a warm room.', 'money-6 old+4 x+2', 'It is fireproof. The curtains are not.', 'hosp:15 jail:15 money-6'],
    ]],
    'landlady_key' => ['next', 'mark:landlady', 'The room at the top', '{p}, on the fourth floor, has a room nobody is using. It has a skylight and a view of both ends of the street. "Third stair creaks," they say. "I have left it."', [
        ['Take the key', '', 'You sleep there twice, and are not found twice.', 'street+3 mark:room x+1', '', ''],
        ['Pay a year of rent on it', 'm-4', 'They put the money in a teapot. "Now it is yours," says {p}, "and I can complain about you."', 'street+7 mark:room', '', ''],
        ['Tell {f} to let it to a family', '', 'There are five of them. One is learning the trumpet. {p} has never been so happy or so cross.', 'street+6 union+2', '', ''],
    ]],
    'copycat_wants' => ['next', 'mark:copycat', 'A partner', 'It is {p}, who used to sign your name on chemists. They have a plan. It is drawn in coloured pencil and it is not bad.', [
        ['Do the plan', 'brave:4 odds:65 +10:skill:eye +10:gang', 'Red pencil was the alarm. Green pencil was the way out. It all goes green.', 'm+9 x+2 law-4', 'Blue pencil turns out to have been the police.', 'jail:30 law-4'],
        ['Correct the plan and send it back', '', 'You mark it out of ten. {f} pins it on the wall, over the bed.', 'x+2 old+2', '', ''],
        ['Tell {f} to use their own name', '', 'They go quiet, then write it down, to see how it looks.', 'street+3 press+2', '', ''],
    ]],
    'dog_days' => ['next', 'mark:dog', 'It has brought something', 'The dog that followed you home was out all night. This morning there is a shoe on the step, and in the shoe there is a roll of notes, and across the street {p} has only one shoe on.', [
        ['Give back the shoe', '', 'You mention the notes. {p} says what notes, in a voice for the benefit of the whole street, and limps off.', 'm+4', '', ''],
        ['Give back the shoe and the notes', '', '{p} gives the dog a sausage and you a card. The card has a crest on it.', 'old+6 x+1', '', ''],
        ['Keep both and shut the door', 'odds:60 +10:skill:shoes', 'They knock for an hour. The dog sleeps through it.', 'm+7 old-5', 'They have a friend with two shoes on.', 'hosp:15 old-3'],
    ]],
    'constable_pays' => ['next', 'mark:constable', 'The receipt', '{p} has come to pay back the loan, all of it, in an envelope. Their mother is better. They are going to be a sergeant. There is something else, and it is taking them a while.', [
        ['Take the money', '', '"Good," says {f}. "Then I do not owe you, and I can say this. Do not be on Quay Street on Thursday."', 'm+5 law+2 x+1', '', ''],
        ['Tell them to keep it', '', 'You watch it go in. A sergeant, on your side of the book. They see it too, and stay a long time at the door.', 'law+4 old+3 mark:owned_sergeant next:sergeant:7-14', '', ''],
        ['Buy the mother some flowers', 'm-1', '{f} writes the card for you. It is spelled very carefully.', 'law+6 street+2', '', ''],
    ]],
    'constable_sorry' => ['next', 'mark:constable', 'A matter of conscience', '{p} has told their inspector about the money. All of it, and where it came from. "I could not think of another way to keep it," says {f}, and gives you a day\'s start.', [
        ['Go and see the inspector together', 'odds:65 +15:law>=25 +10:skill:lawyer', 'The inspector listens, looks at the two of you, and drops the file down behind a radiator.', 'law+9 x+2', 'The inspector listens, and rings a bell.', 'jail:25'],
        ['Take the day\'s start', 'energy:5', 'You spend it on a train and a bench. It has blown over by the time you are back, mostly.', 'law-3', '', ''],
        ['Tell the Courier how well {f} did', '', 'Page two, with a portrait. The Department has to give them a medal.', 'press+6 law+2 street+2', '', ''],
    ]],
    'sergeant' => ['next', 'mark:owned_sergeant', 'What it was for', 'Sergeant {p}, to whom you once gave some money, has been asked to search your rooms tomorrow. They have come tonight. "Tell me what I am going to find," says {f}.', [
        ['Nothing', '', 'They do not find it at some length. It is the cleanest your floor has been.', 'law+5 mark:clean', '', ''],
        ['Something of somebody else\'s', 'odds:70 +10:skill:fingers', 'They find a House signet ring. It is a great surprise to the House.', 'law+8 old-9 x+2', 'It has your thumb on it.', 'jail:30 law-4 old-6'],
        ['That we are quits', '', '{f} lets out a breath they have been holding since the spring.', 'law+3 street+4 x+1', '', ''],
    ]],
    'named_back' => ['next', 'mark:named', 'The name you gave', 'It was {p}. They have been in, been asked, and been let out. They do not know it was you. They are asking everybody, one at a time, in alphabetical order, and are very good at watching faces.', [
        ['Look them in the eye', 'odds:55 +15:skill:shoes +10:old>=25', 'They look a long while. "No," they say, "you would have asked for more."', 'x+2', 'You blink.', 'hosp:35 old-4'],
        ['Tell them', '', 'They nod, and hit you once, for the form of it. "Now I know where you are," says {p}, and somehow that is a kind of credit.', 'hosp:15 old+7', '', ''],
        ['Buy them out of trouble', 'm-5', 'They think you are the only decent person in {city}. It is hard to eat afterwards.', 'old+6 street+1', '', ''],
    ]],
    'grandmother' => ['next', '', 'The car outside', 'It is the grandmother this time. She has sent {p} to carry her bag. You sold her family back a ring. She has thought about it, and she would like to know what you would charge for a set of teeth.', [
        ['Give the money back and apologise', 'm-6', 'She pats your cheek, quite hard. {p} puts the pliers back in the bag.', 'old+7 street+3', '', ''],
        ['Laugh', 'odds:40 +15:skill:skin +15:gang', 'She laughs as well. It goes on a second too long, and then she offers you a job.', 'old+9 x+3', 'She was not joking. You keep most of them.', 'hosp:45 item:Gold Tooth'],
        ['Hide until she has gone', 'energy:8', 'She waits until dark. She has brought knitting.', 'old-4', '', ''],
    ]],
    'cousin_twice' => ['next', 'mark:cousin_felled', 'More family', '{p} was big. This one is bigger, and has brought a chair to stand you on. "Nothing personal," they say. "Mum says somebody has to."', [
        ['Ask to speak to Mum', 'odds:70 +10:street>=25', 'She is four foot ten. You stay for dinner. The big one says grace.', 'street+6 x+1', 'She is four foot ten. The big one holds your coat while she does it.', 'hosp:25'],
        ['Fight this one too', 'odds:35 +15:skill:hands +10:skill:skin +10:skill:dirty', 'It takes the chair, the lamp and most of the evening. The family sends a card.', 'x+4 old+6 mark:family', 'You wake up on the chair.', 'hosp:45'],
        ['Settle it in money', 'm-4', '"Mum will be pleased," they say, and shake your whole arm.', 'street+2', '', ''],
    ]],
    'nurse_owes' => ['next', 'mark:nurse', 'Off the ward', '{p}, the nurse whose bill you paid, has a cupboard key and an opinion of you that is better than it was. "There is a crate that came twice," says {f}. "Nobody will miss the second one. Somebody could use it."', [
        ['Take it to the clinic on the poor side', 'energy:6', 'They have been boiling the same needle since March. Somebody cries, and it is not about you, but still.', 'street+8 push:medicine:-0.04 x+1', '', ''],
        ['Sell it', '', 'It fetches what such things fetch. {f} works out where it went. Nurses count.', 'm+8 street-7 push:medicine:-0.02', '', ''],
        ['Keep a box of it back', '', 'You will be glad of it one day. {f} sees, and allows it.', 'item:Doctors Bag street+2', '', ''],
    ]],
    'promoter_again' => ['next', 'mark:fighter', 'The return', '{p} has printed posters. Your name is spelled wrong but it is large. The other name belongs to somebody who has never been on the floor and does not know what colour it is.', [
        ['Fight', 'energy:20 odds:45 +10:skill:road +10:skill:hands +10:skill:wind +10:skill:skin', 'Eighth round. They look at the floor for some time. It is green.', 'm+12 x+3 press+6 mark:champion', 'Third round. It is green.', 'm+3 hosp:40'],
        ['Pull out, with a doctor\'s note', '', '{p} reads it. "You have a sprained what?" The posters come down.', 'press-3 street-2', '', ''],
        ['Bet on the other one and fight honestly', 'm-4 energy:20 odds:50', 'You do your best, and your best is not enough, and you are rich.', 'm+10 hosp:20 old+3', 'You do your best and you win. It is the most expensive minute of your life.', 'x+3 press+4'],
    ]],
    'promoter_dive' => ['next', 'mark:diver', 'Same again', '{p} liked how you fell over. There are people from the Four Houses who like it too, and want to know if you could do it in the second.', [
        ['The second it is', 'energy:12', 'It is a good fall. Somebody in the cheap seats says so, loudly, and will not stop.', 'm+9 old+5 street-8 press-3', '', ''],
        ['Forget to fall over', 'energy:20 odds:50 +10:skill:hands +10:skill:road', 'You win, in front of four hundred people who had not expected to enjoy themselves.', 'street+10 press+5 old-10 m+4 mark:champion', 'You forget to fall over until somebody reminds you. The Houses are not pleased in either case.', 'hosp:30 old-8 street+3'],
        ['Tell the Courier how it is done', '', 'Page one. {p} has moved to the seaside. Boxing is clean for a fortnight.', 'press+8 old-7 law+3', '', ''],
    ]],
    'kitchen_door' => ['next', '', 'At the back of the kitchen', '{p} has found something under the potatoes. It is oiled, wrapped in a flag and there are thirty of it. "I feed people," says {f}. "Some of my people want to do more than eat. I have got until six to decide, and you know about this kind of thing."', [
        ['Drop them in the harbour', 'energy:8', 'Thirty splashes. {f} counts them under their breath.', 'street+5 law+2 push:arms:+0.03 x+1', '', ''],
        ['Leave them where they are', '', '{f} puts the potatoes back. Neither of you mentions it again, and it is mentioned everywhere.', 'street+7 law-7 money-4', '', ''],
        ['Sell them quietly', 'odds:70 +15:old>=25', 'Somebody\'s uncle takes the lot. The kitchen gets a new stove, and you get the rest.', 'm+9 street-3 push:arms:-0.04', 'Somebody\'s uncle is in the Department.', 'jail:40 law-6 street-3'],
    ]],
    'name_returns' => ['next', 'mark:warned', 'The bicycle', '{p} is the one you told to pack. They have come back for the bicycle. They have done well out of town, and they have not forgotten who came up the stairs.', [
        ['Give back the bicycle', '', 'There is money in the frame. There was all along. {f} gives you half and rides off ringing the bell.', 'm+7 street+3', '', ''],
        ['Ask for a partnership', 'odds:65 +10:level>=15 +10:money>=25', '"I was hoping you would," says {f}. They have brought papers.', 'm+9 money+4 x+1', 'It is a very good business, and it has just been seized.', 'm-2 money-1'],
        ['Tell the Houses {f} is back', '', 'They thank you. The bicycle is yours now.', 'm+3 old+9 street-8', '', ''],
    ]],
    'apprentice_job' => ['next', 'mark:apprentice', 'Ready', '{p}, who used to follow you badly, has got a job of their own planned. It is tonight. They have come to show you how well they have thought it out. They have not thought about the dog.', [
        ['Go with them', 'brave:3 odds:75 +10:mark:dog +10:skill:shoes', 'You do not have to do anything. You stand in the dark and it all goes right without you.', 'm+6 x+2 old+2', 'There are two dogs.', 'hosp:20'],
        ['Mention the dog', '', '{f} goes white, then goes home. They start at the Marlow Garage on Monday.', 'street+4 union+4', '', ''],
        ['Say nothing', '', 'You hear about it. Everybody hears about it. They ask for you from the cell, and it is a long time before they stop.', 'street-6 old+1 mark:let_down', '', ''],
    ]],
    'child' => ['next', '', 'The smaller one', 'It is the child who looked at you on the stairs. They have come alone, across all of {city}, with a tin. "{p}," they say, which is the name of somebody you helped to put away. "That is my dad. How much is he?"', [
        ['Open the tin', 'm-3', 'There are eleven coins and a button in it. You put the rest in while they are looking at the ceiling. Bail is paid by four.', 'street+9 law-1 x+1', '', ''],
        ['Take them home', 'energy:4', 'You carry the tin. They tell you the name of every dog on the way.', 'street+4', '', ''],
        ['Explain how it works', '', 'They listen very carefully to all of it. "That is not fair," they say, and there you both are.', 'law+1 street-2', '', ''],
    ]],
    'informer_wet' => ['next', 'mark:informer', 'Halves', '{p}, who sold the same thing to two buyers with your help, is under your stairs, soaking wet. They have been in the river and did not go in by themselves. "They only know half your name," says {f}. "I thought you would want the other half back."', [
        ['Hide them until it is quiet', 'energy:6 odds:75 +15:mark:room', 'Four days, two of them talkative. They go out in a laundry basket.', 'street+3 x+2 m+4', 'The laundry basket is searched.', 'hosp:25 old-5'],
        ['Pay for a ticket', 'm-3', 'North, one way. {f} gives you a list of what everybody pays the Department. You read it twice, and burn it once.', 'law+3 old-2 x+1', '', ''],
        ['Open the front door and stand aside', '', 'They look at you once as they go past. The people outside say good evening.', 'old+9 street-9 mark:told_houses', '', ''],
    ]],
    'driver_wheel' => ['next', 'mark:driver', 'Something fast', '{p} has borrowed a car. They say it as if there were another word. It has to be in {city} by midnight, there is a road block, and {f} says you are the only one who does not scream.', [
        ['Get in', 'brave:3 odds:70 +15:union>=25 +10:gang', 'You do not scream. You make a sort of long vowel.', 'm+8 x+2 law-4 push:parts:-0.02', 'The road block has moved to where the road is.', 'jail:25 hosp:10 law-4'],
        ['Hold the road block up', '', 'You ask a constable the way to somewhere, for twenty minutes, with a map.', 'm+4 union+4', '', ''],
        ['Take the tram', '', 'You arrive at eleven. {f} arrives at half past, on foot, holding a steering wheel.', 'union-2', '', ''],
    ]],
    'postcard' => ['next', 'mark:postcard', 'Palm tree', 'There is a second postcard from {p}, who you put on a boat. This one has a message. It says the vault had a back, and gives a street, and says you were kind.', [
        ['Look behind the vault', 'brave:5 odds:65 +10:skill:blueprints +10:skill:inside +10:gang', 'There is a door, a stair and a shelf nobody has dusted since the bank was a church.', 'm+13 x+2 money-6', 'There is a door, a stair and a night porter having his tea.', 'jail:35 money-4'],
        ['Sell the street to the Houses', '', 'They pay on the nail and ask no questions, which is how you know what it was worth.', 'm+7 old+5', '', ''],
        ['Pin it on the wall', '', 'It is a nice palm tree.', 'street+2 x+1', '', ''],
    ]],

    // ------------------------------------------------------------ you backed the side that won the month
    'thanks' => ['arc', '', 'You were seen', 'It is over in {city}, and your side has it. {p} has been sent to find the people who turned up. "They said there would be speeches," says {f}. "I said you might rather have it like this," and puts an envelope on the bar.', [
        ['Take the envelope', '', 'It is not a fortune. It is counted out exactly, by somebody who counted you.', 'm+8 x+2', '', ''],
        ['Put it back in the pot', '', '{f} writes your name in a small book, and underlines it.', '{side}+10 street+3', '', ''],
        ['Ask for a word in the right ear instead', '', 'It costs them nothing and is worth more than the envelope. {f} looks at you with new respect.', '{side}+5 law+6', '', ''],
    ]],
];
