<?php
declare(strict_types=1);

/**
 * LMCodes: the words of the gunsmith's. Who made a thing, what can be put on it, where it has been, what Perpetua Grist
 * thinks of it, and the eight legends with the trails that lead to them. The rules are in Arms.php.
 *
 * Everything here is made up, and none of it says how anything is built: a part is a name, five numbers and a line.
 */

/** Who made it: [name, what they lean towards, a word about them, the mark they strike (paths on a 24 by 24 tile)]. */
const MCC_ARMS_MAKERS = [
    'hask' => ['Hask and Dunmore', ['stop' => 1, 'quiet' => -1], 'They built bridges until the bridges were finished.', 'M4 18V8h3v4h10V8h3v10h-3v-4H7v4z'],
    'ferrier' => ['Widow Ferrier', ['trust' => 1, 'reach' => -1], 'She outlived three partners and all their opinions.', 'M12 3a9 9 0 0 1 9 9v7h-5v-7a4 4 0 0 0-8 0v7H3v-7a9 9 0 0 1 9-9z'],
    'lamp' => ['The Lamplight Works', ['quiet' => 1, 'stop' => -1], 'Night shift only. Nobody has met the day shift.', 'M9 3h6l3 9-3 5H9l-3-5zM9 19h6v3H9z'],
    'oster' => ['Oster of Canal Row', ['reach' => 1, 'trust' => -1], 'Long arms, short temper, wet cellar.', 'M3 15q4-5 9 0t9 0v4q-5 5-9 0t-9 0zM11 3h2v9h-2z'],
    'pell' => ['Pell and Daughter', ['weight' => -1, 'stop' => -1], 'The daughter does the work. Pell does the talking.', 'M5 21V3h8a5 5 0 0 1 0 10H9v8zM9 6v4h4a2 2 0 0 0 0-4z'],
    'orrin' => ['Saint Orrin\'s Yard', ['weight' => 1, 'trust' => 1], 'Made by monks, or by men who dressed like them.', 'M10 2h4v6h6v4h-6v10h-4V12H4V8h6z'],
    'minch' => ['Abel Minch', ['reach' => 1, 'weight' => 1], 'He made eleven good ones and signed two hundred.', 'M3 20V4h4l5 8 5-8h4v16h-4v-9l-5 7-5-7v9z'],
    'quarry' => ['Quarry Street Forge', ['stop' => 1, 'weight' => 1], 'If it does not work, it can be leaned on.', 'M3 21l5-14h8l5 14h-6v-6H9v6z'],
    'none' => ['No maker\'s mark', [], 'Somebody filed it off. That is a kind of signature.', 'M5 7l14 10M5 12l9 6M10 6l9 6'],
    'grist' => ['Perpetua Grist', ['trust' => 1], 'She does not remember making it, and does not like being asked.', 'M12 2l3 7 7 .500-5.500 4.500L18 22l-6-4.500L6 22l1.500-8L2 9.500 9 9z'],
];

/** How well it is made, by the roll: from => [word, said of it]. */
const MCC_ARMS_GRADES = [0 => ['Rough', 'made in a hurry'], 22 => ['Common', 'one of a great many'], 45 => ['Sound', 'made by somebody who was paid on time'], 66 => ['Fine', 'made by somebody who cared'], 86 => ['Master', 'the one they kept talking about']];

/** The five things a piece can be more or less of: [name, icon, what more of it does for a weapon, the same for armour, words for less and for more]. */
const MCC_ARMS_TRAITS = [
    'reach' => ['Reach', 'crosshair', 'Every blow is a little likelier to land. In a crowded room it gets in the way.', 'Harder to hit you. In a crowded room it gets in the way.', 'short', 'long'],
    'stop' => ['Stopping power', 'fist', 'Heavy blows do more, and armour helps them less.', 'Heavy blows do less to you.', 'soft', 'hard'],
    'quiet' => ['Quiet', 'eye', 'Finds a weak spot more often, most of all after dark. Fights draw less heat.', 'After dark you are harder to hit. Fights draw less heat.', 'loud', 'quiet'],
    'weight' => ['Weight', 'dumbbell', 'Heavy blows do more. Everything lands less often.', 'It slows you: your own blows land less often.', 'light', 'heavy'],
    'trust' => ['Reliability', 'check', 'Fails you less often, and wears more slowly.', 'They find your weak spots less often, and it wears more slowly.', 'moody', 'sure'],
];

/** Where a part goes, for each kind of piece. */
const MCC_ARMS_PLACES = ['weapon' => ['front' => 'Front', 'grip' => 'Grip', 'heart' => 'Works'], 'armour' => ['face' => 'Facing', 'core' => 'Filling', 'cut' => 'Cut']];

/** The parts: [name, where, what it changes, price in thousandths of the piece's worth, the regard Grist wants first, a line, keeps the rain off?]. */
const MCC_ARMS_PARTS = [
    'heron' => ['Heron neck', 'front', ['reach' => 2, 'weight' => 1, 'quiet' => -1], 20, 0, 'It arrives before you do.'],
    'stub' => ['Stub nose', 'front', ['reach' => -2, 'weight' => -2, 'quiet' => 1], 15, 0, 'For stairwells, lifts and dinner parties.'],
    'hush' => ['Hush collar', 'front', ['quiet' => 3, 'stop' => -2, 'trust' => -1], 30, 6, 'The neighbours will sleep. So will the edge of it.'],
    'maw' => ['Bellmouth', 'front', ['stop' => 3, 'quiet' => -2, 'reach' => -1], 30, 6, 'Everybody hears it. That is half the point.'],
    'bone' => ['Bone handle', 'grip', ['reach' => 1, 'trust' => 1, 'weight' => 1], 20, 0, 'Fits the hand. Not necessarily yours.'],
    'cord' => ['Sailor\'s cord', 'grip', ['weight' => 1], 15, 0, 'Wound tight and waxed. Rain runs off it.', true],
    'cork' => ['Cork grip', 'grip', ['weight' => -2, 'stop' => -1, 'trust' => 1], 20, 0, 'It floats. You may be glad of that.'],
    'ballast' => ['Ballast', 'grip', ['weight' => 2, 'stop' => 2, 'quiet' => -1], 25, 6, 'Puts a full stop on the end of things.'],
    'plain' => ['Plain works', 'heart', ['trust' => 3, 'stop' => -1], 20, 0, 'Fewer pieces to argue with each other.'],
    'nerve' => ['Nervous works', 'heart', ['reach' => 1, 'quiet' => 1, 'trust' => -2], 25, 0, 'Quick. Sometimes quicker than you.'],
    'hard' => ['Hard heart', 'heart', ['stop' => 2, 'trust' => -2, 'weight' => 1], 30, 6, 'It goes through coats, and moods.'],
    'slow' => ['Slow heart', 'heart', ['quiet' => 2, 'trust' => 1, 'reach' => -2], 30, 14, 'Waits. Waits. There.'],
    'oil' => ['Oilcloth facing', 'face', ['quiet' => -1], 15, 0, 'Rain gives up on it. It creaks.', true],
    'soot' => ['Soot dye', 'face', ['quiet' => 2, 'trust' => -1], 20, 0, 'Nobody has ever described you as black. Only as gone.'],
    'studs' => ['Studded face', 'face', ['stop' => 1, 'trust' => 2, 'quiet' => -2], 25, 6, 'You jingle. It is a friendly warning.'],
    'slate' => ['Slate filling', 'core', ['stop' => 3, 'weight' => 2], 25, 0, 'Like wearing a roof.'],
    'silk' => ['Silk filling', 'core', ['trust' => 2, 'weight' => 1, 'stop' => -1], 30, 6, 'Expensive, and you will never see it.'],
    'gone' => ['Cut away', 'core', ['weight' => -3, 'stop' => -2], 15, 0, 'What is not there cannot slow you down.'],
    'high' => ['High collar', 'cut', ['reach' => 2, 'weight' => 1, 'quiet' => -1], 20, 0, 'Hides the neck, and the expression.'],
    'tailor' => ['Tailored', 'cut', ['weight' => -1, 'reach' => 1, 'trust' => -1], 25, 6, 'It moves when you do. It also tears when you do.'],
    'loose' => ['Loose cut', 'cut', ['quiet' => 1, 'weight' => -1, 'reach' => -1], 15, 0, 'Room for a sandwich, a ledger, a mistake.'],
];

/** Where it was before you. {city} is a city's name. */
const MCC_ARMS_PAST = [
    'weapon' => ['Left in a cloakroom in {city} by somebody who never came back for the hat either.', 'Belonged to a tram conductor in {city}, who had trouble with one particular passenger.', 'Three lodgers at the same boarding house in {city} each swore it was the fourth lodger\'s.',
        'Won at cards in {city}, lost at cards an hour later, and won again by breakfast.', 'Taken in payment by a dentist in {city}. The tooth is not mentioned.', 'Spent nine years in a piano. The piano was never quite in tune.', 'Found under the seat of the last tram out of {city}, still warm.',
        'Listed in a divorce in {city}. Both sides asked for it. Neither asked for the dog.', 'Carried by a night watchman in {city} who retired with nothing to report.', 'Pulled out of the canal in {city} with a bicycle and a trombone.', 'A magistrate in {city} kept it in a drawer marked Receipts.',
        'Bought new in {city} by somebody who paid cash and gave their name as Smith, twice, with different spellings.', 'It hung over a bar in {city} until the evening somebody took it down.', 'Posted to an address in {city} that had burned down the week before. Returned to nobody.',
        'It has been pawned eleven times in {city}. The tickets are all in the same handwriting.', 'Part of a theatre\'s props in {city}, until the critics came.', 'It crossed the water in a crate marked Prunes.', 'Its last owner in {city} moved to the country for their health.',
        'A barber in {city} used it to settle a question about a horse.', 'Buried in a garden in {city}, dug up by a different family.', 'It was evidence in {city}, until it was not.', 'Somebody in {city} left it to their cat, in writing.'],
    'armour' => ['It hung in a hall in {city} for a winter, and nobody in the house knew whose it was.', 'A ferry captain in {city} wore it for luck, and had some.', 'Swapped in {city} for two hams and an apology.', 'There is a darn over the heart. Whoever did it was in no hurry.', 'A bank guard in {city} wore it to work, and once, briefly, to the bank\'s own vault.',
        'It was left on a bench in {city} with a train ticket in the pocket. One way.', 'Worn to four weddings in {city} and one arrest, on the same afternoon.', 'A tailor in {city} let it out twice and then declined to discuss it.', 'It came back from the cleaner\'s in {city} with somebody else\'s name in the collar.',
        'It belonged to a boxer in {city} who was tired of finding out the hard way.', 'Two sisters in {city} shared it. They were never seen in the same room.', 'A widow in {city} sold it with the words: it did not work.', 'It spent the war in a cupboard in {city}. So did its owner.',
        'Bought off a scarecrow outside {city}. The scarecrow got a better hat out of it.', 'It was painted into a portrait in {city}. The portrait is worth more.', 'A bailiff in {city} wore it under his good manners.', 'It smells faintly of oranges, and nobody in {city} will say why.', 'The lining has a list of names. All but one are crossed out.'],
];

/** What Grist says when a piece is put in front of her: [when, line]. The first kind that fits is used, and the day picks the line. */
const MCC_ARMS_SAYS = [
    'legend' => ['Do not put that down. No. Hold it where I can see it. My mother drew me a picture of that.', 'I have repaired four thousand of these and I have never touched that one. I am not going to start by sneezing.', 'People will come to your door. Some of them will be polite. Watch those.'],
    'wreck' => ['Did you use it to dig? You can say if you used it to dig.', 'I have seen drowned ones in better health. Leave it with me. Leave me, too.', 'This is not wear. This is a confession.', 'You would not treat a mule like this. You would be stopped.'],
    'tired' => ['It is tired. So am I. One of us can be oiled.', 'Another month like the last one and it will start making decisions for itself.', 'Bring it in before it fails you, not after. After, you do not bring it in.'],
    'old' => ['That one knows you by now. Look how it sits.', 'I could offer you a newer one. I would think less of you if you took it.', 'It has done more honest work than most of the council.'],
    'master' => ['Whoever made this went home that evening and did not say a word at dinner.', 'I would be jealous, if I were the kind. I am the kind.', 'Do you know what you have there? No. Good. Keep it that way.'],
    'rough' => ['It was made on a Friday. By a man with a train to catch.', 'There is nothing wrong with it that being somebody else\'s would not fix.', 'An honest piece of rubbish. I have had husbands like that.'],
    'loud' => ['They will hear that in the next parish and ask who died.', 'Subtle. Like a brass band falling down the stairs.', 'If you want people to look, wear a hat.'],
    'quiet' => ['Now that is manners.', 'You could use that in a library. Please do not.', 'It says less than you do. Learn from it.'],
    'heavy' => ['Lift with your knees. Regret with your back.', 'You do not carry that. You come to an arrangement with it.'],
    'light' => ['I have had heavier letters.', 'Good for running. I assume you will be running.'],
    'moody' => ['It will work beautifully right up to the moment you need it.', 'Moody. I would not lend it money.'],
    'bare' => ['Nothing on it at all. Some people like a room without curtains.', 'It is a good plain thing. We could make it a worse, more interesting one.', 'Sit it down there. What do you want it to be when it grows up?'],
    'plain' => ['It will do. That is high praise in this shop.', 'I have no complaint, and I have looked for one.', 'Keep it dry, keep it clean, keep it out of the newspapers.', 'You have made choices. I am not saying what kind.'],
    'none' => ['Bring me something with a story. If it has none, we will start one.', 'I do papers, repairs and opinions. The opinions are free, and worth more.', 'You are letting the draught in. Buy something, or be interesting.', 'Every gun in this city has passed over this counter. Half of them passed twice, going the other way.'],
];

/** What Grist would like to see today: [what she says, side or class or '', trait, at least (or at most, if below nought), condition]. */
const MCC_ARMS_EYES = [
    ['Show me something quiet. I have had loud people in since eight.', '', 'quiet', 2, 0],
    ['Show me something sure of itself. The rest of us are not.', '', 'trust', 2, 0],
    ['I am settling a bet. The heaviest thing you own, please.', '', 'weight', 2, 0],
    ['Something light. My wrist is bad and I want to enjoy myself.', '', 'weight', -1, 0],
    ['Show me one that has been looked after. Restore my faith.', '', '', 0, 90],
    ['A weapon with a long arm. I am measuring the new counter.', 'weapon', 'reach', 2, 0],
    ['Armour. Clean. I want to see if anybody in this town owns a brush.', 'armour', '', 0, 80],
    ['Something that hits like bad news.', 'weapon', 'stop', 2, 0],
    ['A coat that would get you past a night porter.', 'armour', 'quiet', 1, 0],
    ['Something short. A thing for a small room and a short talk.', 'weapon', 'reach', -1, 0],
    ['A weapon that has never once let you down.', 'weapon', 'trust', 1, 70],
    ['Armour that would stop a cart.', 'armour', 'stop', 2, 0],
];

/**
 * The people you can be: what you wear decides. 'w' and 'a' are what the weapon and the armour must be (class or shape in 'is',
 * traits at least or, below nought, at most, 'wins', 'cond', 'quality', 'dry'), 'same' the same maker. 'does' are rules, explained in Arms.php.
 */
const MCC_ARMS_PEOPLE = [
    'porter' => ['name' => 'The Night Porter', 'w' => ['quiet' => 3], 'a' => ['quiet' => 2], 'does' => ['heat' => -25, 'heist' => 1, 'heavy' => 1.6],
        'needs' => 'A weapon at quiet 3 and armour at quiet 2.', 'gives' => ['A quarter less heat from fights', '1 point on the chance of a heist'], 'costs' => 'After a heavy blow you take 60% more instead of 40%.', 'line' => 'Somebody held the door. You remember the gloves, not the face.'],
    'second' => ['name' => 'The Duellist', 'w' => ['is' => ['sword', 'sabre', 'sabres', 'rapier', 'swordcane']], 'a' => ['weight' => -1], 'does' => ['edge' => 1.12, 'thick' => 1.2],
        'needs' => 'A sword, sabre, rapier or sword cane, and armour that is light: weight -1 or less.', 'gives' => ['An edge you earn by guarding does 12% more'], 'costs' => 'Critical hits on you do a fifth more.', 'line' => 'There are rules. You wrote to say so, and gave them until morning.'],
    'butcher' => ['name' => 'The Butcher\'s Boy', 'w' => ['is' => ['long', 'club'], 'stop' => 3], 'a' => ['stop' => 1], 'does' => ['heavy' => 1.2, 'guard' => 0.58],
        'needs' => 'A club or a long blade at stopping power 3, and armour at 1 or more.', 'gives' => ['A heavy blow leaves you half as open'], 'costs' => 'Your guard stops 42% instead of half.', 'line' => 'Whistles at work. Always the same four notes.'],
    'door' => ['name' => 'The Doorman', 'w' => ['weight' => 1], 'a' => ['weight' => 3], 'does' => ['guard' => 0.42, 'edge' => 0.93],
        'needs' => 'Armour at weight 3 and a weapon at weight 1.', 'gives' => ['Your guard stops 58% instead of half'], 'costs' => 'An edge you earn does 7% less.', 'line' => 'Not tonight. Not in those shoes. Not you.'],
    'rain' => ['name' => 'The Rainmaker', 'w' => ['dry' => 1], 'a' => ['dry' => 1], 'does' => ['wet' => 1, 'heat' => 10],
        'needs' => 'A weapon and armour that both keep the rain off.', 'gives' => ['In the rain you start every fight with an edge'], 'costs' => 'Fights draw 10% more heat.', 'line' => 'Waits for weather. Has never owned an umbrella.'],
    'regular' => ['name' => 'The Old Regular', 'w' => ['wins' => 25, 'cond' => 60], 'a' => ['cond' => 60], 'does' => ['steady' => 1, 'heat' => 15],
        'needs' => 'A weapon that has won 25 fights, and both pieces at 60 condition or better.', 'gives' => ['A strike that lands on you does not spoil your aim'], 'costs' => 'That weapon is known: fights draw 15% more heat.', 'line' => 'Same stool, same glass, same dent in the same wall.'],
    'caller' => ['name' => 'The Gentleman Caller', 'w' => ['is' => ['hand', 'swordcane'], 'weight' => -1], 'a' => ['is' => ['dinnerjacket', 'suit', 'waistcoat', 'overcoat', 'furcoat', 'raincoat', 'leather', 'padded', 'platecoat']], 'does' => ['mug' => 10, 'thick' => 1.15],
        'needs' => 'A light handgun or a sword cane, and a coat you could wear to dinner.', 'gives' => ['10% more from a mugging'], 'costs' => 'Critical hits on you do 15% more.', 'line' => 'So sorry to disturb you. Would you mind terribly turning out your pockets.'],
    'pair' => ['name' => 'The Matched Pair', 'w' => ['quality' => 60], 'a' => ['quality' => 60], 'same' => true, 'does' => ['hospital' => 10, 'jail' => -5],
        'needs' => 'A weapon and armour by the same maker, both of quality 60 or better.', 'gives' => ['A tenth less time in hospital'], 'costs' => '5% longer in jail: they enjoy keeping you.', 'line' => 'Everything goes with everything. It is unnerving.'],
];

/**
 * The legends. 'shape' is how it is drawn (engine/ItemArt.php), 'does' its own rule, 'steps' the trail:
 *     [title, what Grist or somebody else says, counter, how many, what is said when it is done]
 * The counter 'city' sends you to another city; 'fork' is a choice, with two ways of [label, counter, how many, what is said].
 */
const MCC_ARMS_LEGENDS = [
    'word' => ['name' => 'The Last Word', 'side' => 'weapon', 'class' => 'hand', 'shape' => 'revolver', 'traits' => ['reach' => 1, 'trust' => 2, 'weight' => 1], 'does' => ['open' => 1], 'gives' => 'You start every fight with an edge.',
        'tale' => 'A revolver that ended an argument at the opera before the argument had properly begun. Both parties are said to have apologised.', 'steps' => [
            ['An empty hook', 'There is a hook on my wall with nothing on it. My mother dusted round it for thirty years. Win a fight or two so I know you are not wasting my evening, and I will tell you what hung there.', 'fights_won', 2, 'All right. It was a revolver, and it was called the Last Word, because of what people said after it. Nothing.'],
            ['The prompter', 'The last person to see it was the prompter at the opera. Prompters whisper for a living. Walk about and listen for one.', 'encounters', 5, 'An old voice in a doorway, giving somebody else their line. The prompter remembers: it went out in a cello case.'],
            ['The cello case', 'The cellist kept the case and denies the rest. How do you want to ask?', 'fork', 0, '', ['Buy them dinner and listen', 'shop_buy', 4, 'By the third course the cellist was crying. By the cheese you had an address.'], ['Go through the flat', 'crimes', 6, 'The flat gave up the address. The cellist came home early, and saw your face.']],
            ['The address', 'It is a left-luggage counter, and it is not in this city. Of course it is not.', 'city', 0, 'A clerk, a ledger, a number in violet ink. The locker is empty, but the ledger says who emptied it.'],
            ['The understudy', 'It has been with the understudy all this time. They have waited forty years for somebody to come and be difficult about it. Be difficult.', 'fights_won', 4, 'The understudy took a bow, and pointed at the piano stool.'],
        ]],
    'spoon' => ['name' => 'Mother\'s Spoon', 'side' => 'weapon', 'class' => 'club', 'shape' => 'cosh', 'traits' => ['stop' => 2, 'trust' => 2, 'reach' => -1], 'does' => ['heavy' => 1.15], 'gives' => 'A heavy blow leaves you hardly open at all.',
        'tale' => 'A leather cosh the cook of the Harbour Mission kept by the soup. Forty sailors a night, and never a cross word after the first.', 'steps' => [
            ['The soup kitchen', 'You will think this one is a joke. So did a lot of sailors. Put some weight on that arm first, or you will not be able to lift it.', 'gym', 25, 'Better. Now. The Harbour Mission had a cook, and the cook had a spoon.'],
            ['Forty sailors', 'Half the port was hit with it as young men and they are proud of it. Go and meet some of them.', 'encounters', 6, 'Four of them showed you the same dent. The cook left the Mission the week the soup ran out.'],
            ['The cook\'s nephew', 'The nephew has the cook\'s recipe book, and wants something for it. Or you could simply want it more.', 'fork', 0, '', ['Do the nephew\'s rounds for him', 'crimes', 8, 'He was so pleased that he read you the margin notes himself.'], ['Take the book off him', 'fights_won', 3, 'You have the book. He has a black eye and a cousin at the precinct.']],
            ['Salt', 'Page ninety. "Salt from the other place, never from here." That is not a recipe, that is a direction.', 'city', 0, 'A salt merchant with one good eye. The cook lodged upstairs until the end.'],
            ['Washing up', 'The landlady will let you into the kitchen when you have earned your supper. She has a list of people who have not paid theirs.', 'fights_won', 5, 'It was in the drawer with the other spoons. It had been stirring the tea.'],
        ]],
    'tuesday' => ['name' => 'Tuesday', 'side' => 'weapon', 'class' => 'rifle', 'shape' => 'scoped', 'traits' => ['reach' => 3, 'quiet' => 1, 'weight' => 2, 'trust' => 1], 'does' => ['steady' => 1], 'gives' => 'A strike that lands on you does not spoil your aim.',
        'tale' => 'A long rifle with one line in the register: the day of the week. Every day it was ever used was that one.', 'steps' => [
            ['The register', 'I have the old shop\'s register. One rifle, sold once, brought back once a week for cleaning. Always on a Wednesday. Do something steady for me while I find the page.', 'gym', 30, 'Here. No name. Only "Tuesday", and a pressed flower.'],
            ['The hotel bill', 'Whoever it was took a top-floor room with a view, one night a week. Hotels keep bills. Chambermaids keep everything else.', 'encounters', 6, 'Room 41. The chambermaid was given a flower every Wednesday and never asked.'],
            ['The florist', 'The same florist, for eleven years. She will talk, or her account book will.', 'fork', 0, '', ['Mind the shop while she thinks', 'encounters', 6, 'She closed early and told you everything, including the name of the flower.'], ['Lift the account book', 'crimes', 8, 'The book had a delivery address. She had already telephoned her brother-in-law, who is a sergeant.']],
            ['The delivery', 'Wreaths. All to one cemetery, in one city. Take the train and wear something dark.', 'city', 0, 'Eleven stones, no names, a Tuesday on every one. And a gardener who asked what had kept you.'],
            ['The gardener', 'The gardener wants to know you can finish a thing before handing one over. I said I would vouch for you. Do not make me a liar.', 'fights_won', 5, 'It was in the shed, in a rake\'s place, between two rakes.'],
        ]],
    'organ' => ['name' => 'The Church Organ', 'side' => 'weapon', 'class' => 'heavy', 'shape' => 'tommygun', 'traits' => ['stop' => 3, 'quiet' => -4, 'weight' => 2, 'trust' => 2], 'does' => ['guard' => 0.4], 'gives' => 'Your guard stops 60% instead of half.',
        'tale' => 'It was carried into Saint Orrin\'s in a hymn-book crate and played once. The windows are still being replaced.', 'steps' => [
            ['The hymn-book crate', 'You are too young to remember the noise. I was two streets away and I still hum it. Get yourself noticed, then come back.', 'crimes', 10, 'Yes, I read about you. Crate forty, Saint Orrin\'s, delivered by hand.'],
            ['The choir', 'Every member of that choir left town or bought a house. Find one who did not manage either.', 'encounters', 7, 'The second tenor drives a cab. He says that the organist carried it out under his cassock, walking like a duck.'],
            ['The organist', 'He teaches piano to children now. He is afraid of exactly two things: you, and his landlord.', 'fork', 0, '', ['Pay what he owes, and ask', 'shop_buy', 6, 'He wept on the metronome, and drew you a map.'], ['Be the first thing he is afraid of', 'fights_won', 3, 'He drew the map with a shaking hand. He has since found his courage, and a telephone.']],
            ['The other parish', 'The map is of a crypt. The crypt is a train ride away. I have packed you a sandwich.', 'city', 0, 'A crypt, a verger, a coffin with handles worn bright on one side only.'],
            ['The verger', 'The verger says that it goes to whoever can keep it quiet. He sees the joke. He would still like you to prove it.', 'fights_won', 6, 'The lid slid back. Somebody had left a hymn number on top of it: 41, all verses.'],
        ]],
    'curate' => ['name' => 'The Curate', 'side' => 'weapon', 'class' => 'long', 'shape' => 'swordcane', 'traits' => ['reach' => 2, 'quiet' => 2, 'weight' => -1], 'does' => ['edge' => 1.15], 'gives' => 'An edge you earn by guarding does 15% more.',
        'tale' => 'A walking stick that belonged to a very mild clergyman. Nobody noticed that his parish had no crime until he left it.', 'steps' => [
            ['A mild man', 'There was a parish in this city with no crime for nineteen years. No police, either. They had a curate with a bad leg. Walk where he walked.', 'encounters', 5, 'The older doors still open a crack when they hear a stick on the stones.'],
            ['The bad leg', 'There was nothing wrong with his leg. A doctor signed for it, and the doctor drinks. Win something and buy him one.', 'fights_won', 3, 'The doctor says the curate came once a year, had his pulse taken, and paid for everybody in the waiting room.'],
            ['The housekeeper', 'She has kept his room as he left it. She would let in a friend of his. Were you a friend of his?', 'fork', 0, '', ['Tell her the truth, and help out', 'encounters', 7, 'She made you wipe your feet, and then showed you the empty umbrella stand.'], ['Yes. The very best of friends.', 'crimes', 8, 'You got the room, and a photograph. She wrote to the bishop about you, and the bishop golfs with the chief.']],
            ['The new parish', 'He asked for a transfer to a town with a difficult reputation. Go and see how it is doing.', 'city', 0, 'You could leave a wallet on the pavement here for a week. Somebody has.'],
            ['Evensong', 'He is gone, but he left instructions. "To the next one, once they have learned to be gentle with it." I would show willing, if I were you.', 'fights_won', 5, 'It was in the umbrella stand by the vestry door, where any fool could have picked it up. None did.'],
        ]],
    'needle' => ['name' => 'The Needle', 'side' => 'weapon', 'class' => 'blade', 'shape' => 'scalpel', 'traits' => ['quiet' => 4, 'weight' => -2, 'reach' => -1, 'trust' => 1], 'does' => ['heat' => -40], 'gives' => 'Two fifths less heat from your fights.',
        'tale' => 'A dressmaker\'s blade. She took in half the city\'s waistcoats, and one or two of the men.', 'steps' => [
            ['A dress form', 'I have a dress form in the back with a cut in it you could not fit a hair through. I have been trying to match it for years. Get me a few things to practise on.', 'shop_buy', 5, 'No. Not even close. You need the woman who did it, or what she did it with.'],
            ['The waistcoats', 'She signed her work: one red stitch, inside, on the left. Look at people\'s waistcoats. Nicely.', 'encounters', 6, 'Nine red stitches in one afternoon. Three of them on men who said that they had never owed anybody a penny.'],
            ['The apprentice', 'The apprentice owns the shop now, and has put prices in the window. There is a way to ask, and there is a way to look.', 'fork', 0, '', ['Order a coat and wait for it', 'gym', 25, 'It fits like a rumour. She sewed the address into the hem.'], ['Go in by the skylight', 'crimes', 8, 'Pattern drawer, false bottom, an address. And a dropped glove, which was yours.']],
            ['The fitting', 'It is an hotel, in another city, and a guest who has had the same suite since the king died. The other king.', 'city', 0, 'She looked at your seams for a long time, and said that whoever did them should be stopped.'],
            ['A last alteration', 'She will part with it when it has nothing left to do. She gave me a list. It is short, and in very small writing.', 'fights_won', 5, 'She bit off the thread, wound it round the handle, and gave you the bill.'],
        ]],
    'coat' => ['name' => 'The Unlucky Coat', 'side' => 'armour', 'class' => 'coat', 'shape' => 'overcoat', 'traits' => ['quiet' => 2, 'trust' => 3, 'weight' => 1], 'does' => ['thick' => 0.7], 'gives' => 'Critical hits do 30% less to you.',
        'tale' => 'Nine holes, nine owners, and every one of them died in bed at a great age. They only call it unlucky because they had to give it up.', 'steps' => [
            ['Nine holes', 'Nine people wore it and every one of them was shot at in it. Go and annoy somebody, and tell me whether you would like a coat like that.', 'fights_won', 3, 'I thought so. The mending is mine. I did the sixth hole and the eighth.'],
            ['The seventh owner', 'The seventh is ninety, and plays dominoes with anybody who will lose. Go round the usual places.', 'encounters', 6, 'You lost at dominoes for an hour. The ninth owner, it turns out, was the landlady.'],
            ['The landlady', 'She pawned it, and has regretted it since. She would like the ticket back too. The pawnbroker would like a word about you.', 'fork', 0, '', ['Buy the ticket back for her', 'shop_buy', 6, 'She kissed you on both cheeks and gave you the pawnbroker\'s real address.'], ['Lean on the pawnbroker', 'fights_won', 3, 'The pawnbroker told you. Then he told the insurance company, and they told everybody.']],
            ['The buyer', 'Sold on, to a theatre in another city. They use it for the man who gets murdered in the second act.', 'city', 0, 'He gets up again every night, that actor. Twice on Saturdays. He swears by the coat.'],
            ['The second act', 'They will let you have it when the run ends, and the run ends when nobody else wants the part. See to that.', 'fights_won', 6, 'It fits. It has always fitted, whoever it was. There is room for a tenth hole just under the arm.'],
        ]],
    'bell' => ['name' => 'The Diving Bell', 'side' => 'armour', 'class' => 'plate', 'shape' => 'breastplate', 'traits' => ['stop' => 4, 'weight' => 4, 'trust' => 2, 'quiet' => -2], 'does' => ['brace' => 0.88, 'dry' => 1], 'gives' => 'Heavy blows do 12% less to you, and rain means nothing to it.',
        'tale' => 'A breastplate beaten out of the bell of a sunk ship. On a still night it hums, and so does whoever is wearing it.', 'steps' => [
            ['The salvage man', 'There is one man who has seen the wreck and he will only talk to people with shoulders. Go and get some.', 'gym', 35, 'He says that you will do. He says the ship had two bells, and only one was ever logged.'],
            ['The second bell', 'It was cut up for scrap by somebody who did not know what they had. Somebody else did. Ask along the water.', 'encounters', 7, 'A riveter with no hearing in either ear. He put your hand flat on the table and hummed until you felt it.'],
            ['The riveter\'s price', 'He has the drawing. He wants his apprentice let out of a bad contract. Paper can be bought, or it can burn.', 'fork', 0, '', ['Buy the contract', 'shop_buy', 6, 'The apprentice carried the drawing over in person, wrapped in a clean shirt.'], ['Burn it', 'crimes', 10, 'It burned very well. So did part of the office, and a clerk remembers the smell of your coat.']],
            ['The other harbour', 'It was finished in another port, for a captain who never collected it. You may find that you are the captain.', 'city', 0, 'The yard had it down as "Bell, one, wearable". They were glad of the space.'],
            ['Sea trials', 'You do not buy a thing like that. You show it that you can stand up in it.', 'fights_won', 6, 'It hummed when you put it on. A moment later, so did you.'],
        ]],
];

/** What the choice on a trail brings back after a few days: way => what the player is told. */
const MCC_ARMS_DEBTS = [
    'a' => 'Somebody you were decent to on the trail left a parcel at Grist\'s. She has put it to use: what you are wearing is in perfect order.',
    'b' => 'Somebody you leaned on along the trail has found the courage to talk to the police. They have your description, and it is unkind.',
];

/** The four moves for a claim, and what each beats. */
const MCC_ARMS_HAND = ['s' => ['Strike', 'a', 'spoils a weak spot'], 'h' => ['Heavy', 's', 'goes through a strike'], 'a' => ['Weak spot', 'g', 'goes round a guard'], 'g' => ['Guard', 'h', 'waits out a heavy']];
