<?php
/**
 * LMCodes: things that happen on a block somebody holds, and what they can do about it.
 *
 *     id => ['title', 'text', 'when' => condition or '', 'ways' => [[label, cost, effect, what came of it], ...]]
 *
 * In the text, {a} {b} {c} are the three people of the block with their trades ("Ada Plum, the hatter"), {A} {B} {C}
 * their first names, {block} the block and {mob} the mob who want it back.
 *
 * cost     money: in tenths of a day's ordinary takings. energy: in percent of a full bar
 * effect   good: what the block thinks of you. eyes: police attention. till: tenths of a day's takings, straight into it
 *          then: [another id, days]: that one comes round later, whatever else does
 * when     '' any time; 'low' or 'high' by what they think of you; a racket's name; 'later' only when something led to it
 */
return [
    'window' => ['title' => 'A brick, and no note', 'text' => 'Somebody has put a brick through the window of {a}. {A} is sweeping, and looking at you.', 'when' => '', 'ways' => [
        ['Pay for the glass', ['money' => 2], ['good' => 9], 'New glass by noon, with your name on nobody\'s lips and everybody\'s mind.'],
        ['Find out who threw it', ['energy' => 10], ['good' => 6, 'then' => ['brick', 2]], 'A boy of fourteen, with a good arm. You take his address and let him go home.'],
        ['Say it is a dangerous street', [], ['good' => -7, 'till' => 1], '{A} pays a little more this week. {A} does not say good morning.']]],
    'brick' => ['title' => 'The boy with the good arm', 'text' => 'The one who threw the brick is standing outside {b} with his cap in his hands. He wants work.', 'when' => 'later', 'ways' => [
        ['Put him on the corner', ['money' => 1], ['good' => 5, 'eyes' => -6], 'He sees everything and he whistles. Best brick you ever got.'],
        ['Send him to school', [], ['good' => 4], 'He goes. His mother crosses the road to shake your hand.'],
        ['Tell him to hop it', [], ['good' => -3], 'He hops it. He still has the arm.']]],
    'baby' => ['title' => 'It is coming now', 'text' => '{c} is having a baby on the premises and the cab has not come.', 'when' => '', 'ways' => [
        ['Drive to the hospital yourself', ['energy' => 12], ['good' => 11, 'then' => ['christening', 3]], 'You make it with a minute to spare and one wing mirror fewer.'],
        ['Pay a doctor to come here', ['money' => 3], ['good' => 9, 'then' => ['christening', 3]], 'It is a girl. The doctor charges by the pound.'],
        ['Wait outside', [], ['good' => -2], 'It turns out fine, no thanks to you.']]],
    'christening' => ['title' => 'You are expected', 'text' => 'The whole of {block} is at the christening. There is an empty chair, and it has your name on it. They mean the baby does too, more or less.', 'when' => 'later', 'ways' => [
        ['Go, with an envelope', ['money' => 2], ['good' => 12], 'They pass you the baby. The baby is not afraid of you. Nobody is, for an hour.'],
        ['Send flowers', ['money' => 1], ['good' => 4], 'They are put in the good vase.'],
        ['You do not do churches', [], ['good' => -4], 'The chair stays empty all afternoon. People notice a chair.']]],
    'short' => ['title' => 'Short again', 'text' => '{b} is short this week. The third week running. {B} says trade is slow. Trade is not slow.', 'when' => '', 'ways' => [
        ['Let it go', [], ['good' => 6, 'till' => -1], '{B} breathes out. You find out later there is a sick child.'],
        ['Look at the books together', ['energy' => 8], ['good' => 3, 'till' => 1], 'A nephew has been at the till. The nephew is going to sea.'],
        ['Take the clock off the wall', [], ['good' => -9, 'till' => 2], 'It is a good clock. It ticks at you all the way home.']]],
    'student' => ['title' => 'Questions', 'text' => 'A young person with a notebook is asking {a} how much they pay, and to whom. It is for a newspaper, or it is for the police.', 'when' => '', 'ways' => [
        ['Buy them lunch', ['money' => 1], ['eyes' => -4, 'then' => ['column', 2]], 'They eat like it is the first today. You talk about boxing.'],
        ['Walk them to the station', ['energy' => 6], ['eyes' => 5, 'good' => -2], 'They go. They write down the time they went.'],
        ['Leave them to it', [], ['eyes' => 8, 'good' => 1], '{A} says nothing at great length. The notebook fills up anyway.']]],
    'column' => ['title' => 'Page seven', 'text' => 'The one you bought lunch has a column now. Today it is about {block}, and a stranger with good manners.', 'when' => 'later', 'ways' => [
        ['Buy every copy on the block', ['money' => 1], ['eyes' => -8, 'good' => 2], 'The fish has never been so well wrapped.'],
        ['Have it framed', [], ['good' => 6, 'eyes' => 6], 'It hangs behind the counter. Trade is up. So are certain eyebrows.']]],
    'cat' => ['title' => 'The committee is on the roof', 'text' => 'The cat that belongs to everybody is on the roof of {c}, and so is half the street, giving it advice.', 'when' => '', 'ways' => [
        ['Go up and get it', ['energy' => 8], ['good' => 8], 'It bites you in front of forty people. You have never been more popular.'],
        ['Send for the fire brigade', [], ['good' => 3, 'eyes' => 4], 'They come, and they look round while they are here.'],
        ['It will come down', [], ['good' => -1], 'It does, on somebody\'s hat.']]],
    'rival' => ['title' => 'A better offer', 'text' => 'Somebody from the {mob} has been round. They told {a} they would do it for half.', 'when' => '', 'ways' => [
        ['Match it, this week', ['money' => 3], ['good' => 10], '{A} tears up their card while you watch.'],
        ['Remind {A} what half buys', ['energy' => 8], ['good' => -3, 'eyes' => 3], 'You walk {A} past the last street they looked after. It is very quiet.'],
        ['Go and see their man', ['energy' => 14], ['good' => 5, 'eyes' => 6], 'He is surprised to see you. He is more surprised by the end.']]],
    'funeral' => ['title' => 'Black armbands', 'text' => 'Old Mr {b2} has died. He ran the shop before {b}. The street wants to close for the day, and that is your day too.', 'when' => '', 'ways' => [
        ['Close, and walk behind the hearse', ['money' => 2], ['good' => 13], 'Rain, a brass band, and your hat in your hands. Nobody forgets who came.'],
        ['Close until noon', ['money' => 1], ['good' => 5], 'A half day for a whole life. It is something.'],
        ['Business as usual', [], ['good' => -8, 'till' => 2], 'The shutters go up. Somebody spits, not quite at you.']]],
    'inspector' => ['title' => 'Weights and measures', 'text' => 'An inspector is going down {block} with a brass kilogram, and has found that nothing on it weighs what it says.', 'when' => '', 'ways' => [
        ['Give him something for his trouble', ['money' => 2], ['eyes' => -5, 'good' => 5], 'His kilogram turns out to have been wrong all along.'],
        ['Swap his kilogram', ['energy' => 10], ['good' => 9], 'Now everything is honest. The street talks of nothing else for a week.'],
        ['Let him write his tickets', [], ['good' => -4, 'eyes' => 5], 'Eleven tickets. Eleven people who pay you to stop this sort of thing.']]],
    'piano' => ['title' => 'It will not go through the door', 'text' => '{b} has bought a piano. It is stuck in the doorway with {B} on the wrong side of it.', 'when' => '', 'ways' => [
        ['Push', ['energy' => 9], ['good' => 7, 'then' => ['song', 3]], 'It goes through, with some of the door. {B} plays something for you, badly.'],
        ['Take the window out', ['money' => 1], ['good' => 5, 'then' => ['song', 3]], 'In it goes. The glazier next door has a very good day.'],
        ['Take bets', [], ['good' => 1, 'till' => 1, 'eyes' => 2], 'It takes four hours. You had three and a half.']]],
    'song' => ['title' => 'They have written a song', 'text' => 'The piano is in tune now, and {block} has a song about you. It has nine verses. You come out of six of them well.', 'when' => 'later', 'ways' => [
        ['Join in the chorus', [], ['good' => 6, 'eyes' => 3], 'You are flat. Nobody mentions it.'],
        ['Ask them to change the name', [], ['good' => 2, 'eyes' => -4], 'It is about somebody called Reginald now. Everyone knows.']]],
    'runner' => ['title' => 'Light fingers', 'text' => 'One of your own collectors has been keeping a little back from {a}. {A} thought it was the new price.', 'when' => '', 'ways' => [
        ['Pay {A} back, in front of everyone', ['money' => 2], ['good' => 11], 'You count it out on the counter, slowly. The street gets the message. So does the collector.'],
        ['Have a word in private', ['energy' => 5], ['good' => 2], 'It stops. {A} wonders why this week was cheaper.'],
        ['Call it the new price', [], ['good' => -10, 'till' => 2], 'Well. It is now.']]],
    'strike' => ['title' => 'They have had a meeting', 'text' => '{a}, {b} and {c} are standing together, which they never do. They have a piece of paper. It says No.', 'when' => 'low', 'ways' => [
        ['Hear them out, and pay something back', ['money' => 4], ['good' => 18], 'It takes two hours and a pot of tea. The paper goes in the stove.'],
        ['Drop your hat and listen', ['energy' => 12], ['good' => 9], 'You say less than you ever have. It seems to help.'],
        ['Tear it up', [], ['good' => -12, 'till' => 3, 'eyes' => 8], 'They have a copy. Somebody at the precinct has the other one.']]],
    'witness' => ['title' => 'Somebody is being brave', 'text' => '{c} has an appointment at the precinct at four o\'clock, and a clean collar on.', 'when' => 'low', 'ways' => [
        ['Ask what it would take', ['money' => 3], ['good' => 8, 'eyes' => -6], 'It would take a roof that does not leak. It is a small roof.'],
        ['Walk there with them', ['energy' => 10], ['good' => 3, 'eyes' => 2], 'You talk about the weather. At the steps, {C} remembers an errand.'],
        ['Let them talk', [], ['eyes' => 18, 'good' => 1], '{C} talks from four until six.']]],
    'pie' => ['title' => 'On the house', 'text' => '{a} will not take your money and will not let you leave. There is a pie. There is a second pie.', 'when' => 'high', 'ways' => [
        ['Sit down', ['energy' => 4], ['good' => 4, 'eyes' => -4], 'By the second pie you know which car is following you, and whose it is.'],
        ['Take one for the road', [], ['good' => 1, 'till' => 1], 'There is an envelope under the crust. You did not ask for that.']]],
    'tipoff' => ['title' => 'A word in your ear', 'text' => '{b} has a cousin at the precinct, and the cousin has a loose tongue. {B} thought you might like to know what is in the drawer with your name on it.', 'when' => 'high', 'ways' => [
        ['Pay the cousin to lose it', ['money' => 2], ['eyes' => -22], 'It is a very windy day at the precinct.'],
        ['Thank {B}, and be careful', [], ['eyes' => -9, 'good' => 2], 'You change your route and your hat.']]],
    'recipe' => ['title' => 'The competition', 'text' => 'Two shops, one recipe. {a} and {c} are not speaking, and customers are being made to choose.', 'when' => '', 'ways' => [
        ['Be the judge', ['energy' => 5], ['good' => 5, 'then' => ['feud', 2]], 'You give it to {A}, by a crumb. {C} says nothing. {C} says it very clearly.'],
        ['Call it a draw', ['money' => 1], ['good' => 6], 'Two ribbons, both first. Nobody is happy, but they are unhappy together.'],
        ['Stay out of it', [], ['good' => -2], 'It goes on. It has been going on since before you were born.']]],
    'feud' => ['title' => 'It was about the crumb', 'text' => '{c} has not forgiven you for the judging. There is a sign in the window. It is not a nice sign, and it is quite well drawn.', 'when' => 'later', 'ways' => [
        ['Eat there every day for a week', ['money' => 1, 'energy' => 4], ['good' => 8], 'On the fourth day the sign comes down. On the sixth you get a clean fork.'],
        ['Admit you were wrong', [], ['good' => 4], '{A} hears about it by teatime. You cannot win at this.'],
        ['Buy the sign', ['money' => 2], ['good' => 5], 'You hang it at home. It is a fair likeness.']]],
    'flood' => ['title' => 'Water in the cellars', 'text' => 'A main has gone under {block}. There is a foot of water in the cellar of {b}, and it is coming up the stairs.', 'when' => '', 'ways' => [
        ['Get your people on the pumps', ['energy' => 14], ['good' => 12], 'You are wet to the waist until two in the morning. So is everybody, and that is the point.'],
        ['Pay for a plumber who comes', ['money' => 3], ['good' => 8], 'He comes. It is a miracle in overalls.'],
        ['Move your own things out first', [], ['good' => -6], 'Your things are dry. They watched you carry them.']]],
    'dog' => ['title' => 'A dog has decided', 'text' => 'A large yellow dog has taken up a position outside {c} and will not let anyone from the {mob} past. It lets you past.', 'when' => '', 'ways' => [
        ['Feed it', ['money' => 1], ['good' => 6, 'eyes' => -3], 'It accepts a sausage as an advance on wages.'],
        ['Give it a hat', [], ['good' => 4], 'It suits the hat. The street is delighted.']]],
    'lamp' => ['title' => 'Dark since Thursday', 'text' => 'The street lamps are out along {block}. The city says it is on a list. {b} has been followed home twice.', 'when' => '', 'ways' => [
        ['Put lamps up yourself', ['money' => 2], ['good' => 9, 'eyes' => 2], 'The city will find out it has mended them, and take the credit.'],
        ['Walk people home', ['energy' => 9], ['good' => 8], 'Nobody follows anybody home behind you.'],
        ['Dark suits you', [], ['good' => -5, 'eyes' => -6], 'It does. It suits everyone in your line.']]],
    'fair' => ['title' => 'Bunting', 'text' => 'The street wants to have a fair. They need somebody to talk to the band, the police and the man with the donkeys.', 'when' => 'high', 'ways' => [
        ['Do it properly', ['money' => 4], ['good' => 10, 'till' => 3], 'Donkeys, lanterns and a fight that everyone enjoyed. The tills could not be shut.'],
        ['Lend them the lorry', ['energy' => 6], ['good' => 6, 'till' => 1], 'It comes back with ribbons on it. You leave them on.'],
        ['Not this year', [], ['good' => -3], 'They fold the bunting up again, very carefully, where you can see.']]],
    'loan' => ['title' => 'Two hundred, till Friday', 'text' => '{c} needs a loan, will not say why, and will not look at you.', 'when' => '', 'ways' => [
        ['Lend it, and ask nothing', ['money' => 2], ['good' => 5, 'then' => ['friday', 4]], '{C} writes it down on a paper bag and signs the bag.'],
        ['Ask why', ['energy' => 5], ['good' => 3, 'eyes' => -5], 'Somebody at the precinct was asking {C} for money. You know which one, now.'],
        ['You are not a bank', [], ['good' => -4], 'No. A bank would have offered a chair.']]],
    'friday' => ['title' => 'It is Friday', 'text' => 'It is, in fact, the Friday after. {C} is at your elbow with an envelope and a paper bag with a signature on it.', 'when' => 'later', 'ways' => [
        ['Take it, and give the bag back', [], ['good' => 5, 'till' => 3], 'All of it, and a little over. {C} burns the bag in the gutter.'],
        ['Tell {C} to keep it', [], ['good' => 13], '{C} cannot speak. By evening the rest of the street cannot stop.']]],
    'newcop' => ['title' => 'New boots', 'text' => 'There is a new constable on {block}, with new boots and a pencil. The old one is on his holidays, or he is not coming back.', 'when' => '', 'ways' => [
        ['Introduce yourself', ['money' => 2], ['eyes' => -14], 'The boots cost more than a constable makes. He would like another pair.'],
        ['Have {A} introduce you', [], ['eyes' => -5, 'good' => -2], '{A} does it, and does not enjoy it.'],
        ['See what he does', [], ['eyes' => 7], 'He writes. He writes the way other people breathe.']]],
    'card' => ['title' => 'Five aces', 'text' => 'Last night somebody at your table had five aces. There were four other people at the table, and they can count.', 'when' => 'cards', 'ways' => [
        ['Give everyone their stake back', ['money' => 3], ['good' => 8, 'eyes' => -3], 'They will be back tonight. An honest crooked game is hard to find.'],
        ['Throw the one with the aces out', ['energy' => 8], ['good' => 4, 'eyes' => 3], 'Through the door, which was closed. He leaves the sleeve behind.'],
        ['Hire the one with the aces', [], ['good' => -7, 'till' => 4], 'The house does very well for a while.']]],
    'dream' => ['title' => 'Everybody dreamed of a fish', 'text' => 'Half of {block} dreamed about a fish last night, and has put money on seventeen. If it comes up you cannot pay.', 'when' => 'numbers', 'ways' => [
        ['Lay some of it off across town', ['money' => 2], ['good' => 5], 'Seventeen does not come up. You slept, which was worth it.'],
        ['Take it all and hold your breath', [], ['good' => 2, 'till' => 2], 'Four hundred and six. The street curses fish until the weekend.'],
        ['See to it that it is not seventeen', ['energy' => 6], ['good' => -6, 'till' => 4], 'It is sixteen. Everybody looks at you, all at once.']]],
    'sheets' => ['title' => 'Not theirs', 'text' => 'The laundry has sent {b} the wrong bundle. It has a banker\'s shirts in it, and something in the pocket of one of the shirts.', 'when' => 'laundry', 'ways' => [
        ['Send it back, pressed', [], ['good' => 4, 'eyes' => -8], 'The banker sends a note. It says nothing, on very thick paper.'],
        ['See what is in the pocket', [], ['till' => 3, 'eyes' => 5], 'A key, a ticket and rather a lot of money. You keep one of them.']]],
    'singer' => ['title' => 'The singer is late', 'text' => 'Friday night, a full house, no singer. {c} says they used to sing, in a voice that suggests they still do.', 'when' => 'bar', 'ways' => [
        ['Let {C} sing', [], ['good' => 9, 'till' => 1], 'Nobody breathes for three minutes. {C} goes back to work and will not discuss it.'],
        ['Send a car for the singer', ['money' => 2], ['till' => 4, 'eyes' => 2], 'An hour late and worth it. The takings need two hands.'],
        ['Drinks at half price', ['money' => 1], ['good' => 4, 'eyes' => 5], 'Nobody remembers that there was no singer. Nobody remembers anything.']]],
    'whistle' => ['title' => 'The favourite fell over', 'text' => 'The favourite in the last race sat down at the second fence and would not get up. {a} had the rent on it.', 'when' => 'book', 'ways' => [
        ['Give {A} the rent back', ['money' => 2], ['good' => 11], 'It is bad bookmaking and good sense.'],
        ['Offer a free bet', [], ['good' => 3], '{A} picks another horse. It is related to the first one.'],
        ['A bet is a bet', [], ['good' => -6, 'till' => 1], 'It is. {A} takes it well, from a distance.']]],
    'ring' => ['title' => 'Somebody\'s ring', 'text' => 'A ring came over your counter yesterday, and today its owner is at the door with a photograph of it on a hand.', 'when' => 'pawn', 'ways' => [
        ['Give it back', ['money' => 1], ['good' => 10, 'eyes' => -4], 'You lose the price of a ring and gain a street.'],
        ['Sell it back, at cost', [], ['good' => 3, 'till' => 1], 'Fair, more or less. Mostly less.'],
        ['What ring', [], ['good' => -8, 'till' => 3, 'eyes' => 5], 'The photograph is very clear. So is the look.']]],
    'crate' => ['title' => 'The wrong crate', 'text' => 'You have been sent forty crates of left shoes. Somewhere across town, somebody else is opening the right ones.', 'when' => 'crates', 'ways' => [
        ['Find the other half', ['energy' => 10], ['till' => 4, 'good' => 2], 'You meet in a car park at midnight and shake hands like generals.'],
        ['Give them away', [], ['good' => 6], 'It turns out that people will take anything. {block} walks in circles for a month.'],
        ['Sell them as artistic', [], ['good' => -2, 'till' => 2, 'eyes' => 3], 'A gallery takes twelve. You will never understand this town.']]],
    'ghost' => ['title' => 'Payments from nowhere', 'text' => 'There has been an extra envelope in the week\'s collection from {block}, twice now. Nobody will say whose it is.', 'when' => 'protection', 'ways' => [
        ['Leave it where it was found', [], ['good' => 5, 'then' => ['envelope', 3]], 'It is gone in the morning. There is a flower in its place.'],
        ['Bank it', [], ['till' => 3, 'eyes' => 4], 'Money is money. You count it by the window, and see a curtain move.']]],
    'envelope' => ['title' => 'Whose it was', 'text' => 'The envelopes were from {b}, who lost a son to the {mob} years ago, and wants it known which side the street is on.', 'when' => 'later', 'ways' => [
        ['Give it all back and sit a while', ['energy' => 5], ['good' => 14], 'You look at photographs until it is dark. You learn his name.'],
        ['Put a man on the door for good', ['money' => 2], ['good' => 10, 'eyes' => 2], '{B} brings him soup. He has put on weight.']]],
];
