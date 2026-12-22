<?php
declare(strict_types=1);

/**
 * The words of the Case File. Plain text, not HTML: the page passes all of it through e().
 *
 * In the lines below {who} is the culprit's trade in this case (thief, forger), {at} a place with its preposition
 * ("in the cellar"), {time} the hour, {A} and {B} surnames. Suspects are "they" throughout. A clue may be as dry as
 * it likes, but the fact in it has to be impossible to misread: the logic hangs on it.
 */

/** Where it happened: [place, four rooms as [name, with its preposition], crimes as [headline, what the culprit is, what happened]] */
const MCC_CASE_PLACES = [
    ['the Grand Alma Hotel', [['the bar', 'in the bar'], ['the kitchens', 'in the kitchens'], ['the roof', 'on the roof'], ['the laundry', 'in the laundry']], [
        ['The Duchess Is Short a Duck', 'thief', 'Somebody has stolen a jade duck from the safe in room 40. The Duchess says it is priceless. The insurers say it is $900.'],
        ['Every Left Shoe', 'thief', 'Guests left their shoes out to be polished. By morning every left one had gone. The manager is calling it a mix-up, loudly.'],
        ['Bad Night for the Pianist', 'saboteur', 'All eighty-eight keys were glued down during the interval. The pianist played on for four minutes before anybody noticed, the pianist included.']]],
    ['the Orpheum Theatre', [['the box office', 'in the box office'], ['the wings', 'in the wings'], ['the gallery', 'in the gallery'], ['the trap room', 'in the trap room']], [
        ['The Real Dagger', 'joker', 'The prop dagger was swapped for a real one. Caesar noticed in time, and gave the best performance of his career getting out of it.'],
        ['Curtain', 'saboteur', 'The curtain came down on Act Three and on the leading man. He is resting. The critics have asked who to thank.'],
        ['The Takings Took a Bow', 'thief', 'Saturday\'s takings left by the stage door in a hatbox. The hatbox has been found, and it is a very nice hatbox.']]],
    ['Pell Street Morgue', [['the front office', 'in the front office'], ['the cold room', 'in the cold room'], ['the garage', 'in the garage'], ['the chapel', 'in the chapel']], [
        ['One Too Many', 'smuggler', 'Eleven customers were signed in last night and there are twelve this morning. The twelfth is made of wax and full of watches.'],
        ['The Late Mr Osk', 'thief', 'Mr Osk was to be buried in his gold teeth. He is now to be buried with his mouth shut.']]],
    ['the Night Ferry', [['the saloon', 'in the saloon'], ['the engine room', 'in the engine room'], ['the car deck', 'on the car deck'], ['the bridge', 'on the bridge']], [
        ['Man Overboard, Apparently', 'thief', 'Somebody shouted "man overboard" and the ship turned round for an hour. Everybody was aboard. The purser\'s cashbox was not.'],
        ['The Captain\'s Other Whisky', 'thief', 'The Captain\'s twelve-year-old whisky has been replaced with tea. He found out at breakfast, which has raised a second question.']]],
    ['the Halloran Museum', [['the east gallery', 'in the east gallery'], ['the tea room', 'in the tea room'], ['the vaults', 'in the vaults'], ['the cloakroom', 'in the cloakroom']], [
        ['The Vase Was Fine', 'vandal', 'A vase that had survived two wars, a flood and a dynasty did not survive Tuesday. Somebody has tried to glue it. Somebody cannot glue.'],
        ['A Better Vermeer', 'forger', 'The Vermeer has been swapped for a copy. Visitors have been saying all week how much brighter it looks.'],
        ['The Mummy Has Moved', 'joker', 'The mummy was found in the director\'s chair with a cigar. The director was asked to comment, and asked which of them was meant.']]],
    ['Costa\'s Racetrack', [['the stables', 'in the stables'], ['the grandstand', 'in the grandstand'], ['the weighing room', 'in the weighing room'], ['the betting hall', 'in the betting hall']], [
        ['The Favourite Took a Nap', 'doper', 'Silver Thursday, favourite in the 3.15, lay down at the second furlong and had to be woken. There were lumps of sugar. They were not only sugar.'],
        ['Horse of a Different Colour', 'painter', 'The winner of the last race went under a hose and came out a different horse. The hose has been thanked for its cooperation.']]],
    ['the Municipal Bathhouse', [['the steam room', 'in the steam room'], ['the boiler house', 'in the boiler house'], ['the pool', 'at the pool'], ['the ticket hall', 'in the ticket hall']], [
        ['Gentlemen, Your Trousers', 'thief', 'Forty pairs of trousers left the changing room without their owners. One of the owners is a judge. He would like this handled gently.'],
        ['The Pool Is Green', 'saboteur', 'The pool turned bright green during the ladies\' final. So did the ladies\' final. It washes off, says the attendant, in about a fortnight.']]],
    ['Bram & Sons, Bakers', [['the shop', 'in the shop'], ['the oven room', 'in the oven room'], ['the flour loft', 'in the flour loft'], ['the yard', 'in the yard']], [
        ['The Wedding Cake Affair', 'vandal', 'Five tiers were delivered with a bite out of the fourth. The dental impression is excellent. The bride is not.'],
        ['Something in the Rye', 'smuggler', 'A customer broke a tooth on a diamond. He has complained about the tooth.'],
        ['The Secret of the Sourdough', 'spy', 'A ninety-year-old recipe was photographed, then left on the counter with the spelling corrected.']]],
    ['the Evening Ledger', [['the newsroom', 'in the newsroom'], ['the press hall', 'in the press hall'], ['the darkroom', 'in the darkroom'], ['the archive', 'in the archive']], [
        ['Mayor Dead, Says Mayor', 'joker', 'The front page announced the death of the Mayor, who read it at breakfast. He has asked for a correction and a copy.'],
        ['The Crossword Confesses', 'blackmailer', 'Seven across was the name of the editor\'s other wife. Twelve down was the address.']]],
    ['Greaves Brewery', [['the cellars', 'in the cellars'], ['the counting house', 'in the counting house'], ['the cooperage', 'in the cooperage'], ['the loading bay', 'on the loading bay']], [
        ['Four Thousand Gallons', 'saboteur', 'Somebody opened the wrong valve and Pump Street had bitter up to the letterboxes. No complaints have been received from Pump Street.'],
        ['The Brewer\'s Gold', 'thief', 'The payroll was hidden in an empty barrel, for safety, among nine hundred other barrels. It was the right one that went.']]],
    ['the Zoological Gardens', [['the reptile house', 'in the reptile house'], ['the ticket booth', 'in the ticket booth'], ['the feed store', 'in the feed store'], ['the bandstand', 'at the bandstand']], [
        ['The Penguin Question', 'thief', 'There should be nineteen penguins. There are eighteen penguins and a boy in a suit, who says he was paid.'],
        ['Who Let the Bear Out', 'saboteur', 'The bear got as far as the tea terrace, ate a seed cake and went home. The cage had been opened with a key.']]],
    ['Union Station', [['the left luggage office', 'in the left luggage office'], ['the signal box', 'in the signal box'], ['platform nine', 'on platform nine'], ['the buffet', 'in the buffet']], [
        ['The 9.40 to Nowhere', 'saboteur', 'The 9.40 was sent into a siding with sixty people aboard and stayed there until Thursday. Two of them are now engaged.'],
        ['The Ticking Suitcase', 'joker', 'A suitcase ticked. The station was cleared, the army was called, and the suitcase was found to contain forty alarm clocks and a note reading WAKE UP.'],
        ['Someone Else\'s Trunk', 'smuggler', 'A trunk marked BOOKS bit a porter.']]],
    ['St Brannock\'s Hospital', [['the dispensary', 'in the dispensary'], ['the boardroom', 'in the boardroom'], ['the wards', 'on the wards'], ['the basement', 'in the basement']], [
        ['The Surgeon\'s Gloves', 'joker', 'Somebody put itching powder in the surgeon\'s gloves. The patient is doing well and has asked not to be told.'],
        ['Take Two Daily', 'thief', 'Nine crates of cough mixture have gone. It is mostly rum. The whole ward is off its sleep.']]],
    ['the Meridian Club', [['the card room', 'in the card room'], ['the library', 'in the library'], ['the wine cellar', 'in the wine cellar'], ['the smoking room', 'in the smoking room']], [
        ['The Fifth Ace', 'cheat', 'A hand was laid down with five aces in it. The Club could forgive the cheating. It was the fifth ace that was careless.'],
        ['The Founder\'s Moustache', 'vandal', 'The founder\'s portrait has been given a moustache. The committee is split, as several members say he always had one.'],
        ['Blackballed', 'blackmailer', 'Every member has received a letter saying "I know". Eleven have resigned. Nobody has asked what.']]],
    ['Harrow & Finch, Auctioneers', [['the saleroom', 'in the saleroom'], ['the strongroom', 'in the strongroom'], ['the packing shed', 'in the packing shed'], ['the valuations desk', 'at the valuations desk']], [
        ['Going, Going', 'thief', 'Lot 41 was sold for $60,000 at 8.55. By nine it had gone, and by five past the buyer had been asked for the money anyway.'],
        ['Provenance', 'forger', 'A letter from Napoleon has been withdrawn. He had thanked somebody for the telephone.']]],
];

/** The people: given names and surnames, dealt separately. */
const MCC_CASE_FIRST = ['Ambrose', 'Billie', 'Cass', 'Dorian', 'Edie', 'Fitz', 'Gus', 'Hollis', 'Ines', 'Jules', 'Kit', 'Lou', 'Maxine', 'Nico', 'Otis', 'Perla', 'Quentin', 'Rory', 'Sal', 'Teddy', 'Ursula', 'Vic', 'Willa', 'Xavier', 'Yves', 'Zelda', 'Bertie', 'Cleo', 'Dot', 'Ernest'];
const MCC_CASE_LAST = ['Abel', 'Brandt', 'Coyle', 'Dray', 'Eames', 'Fosse', 'Garrity', 'Hask', 'Ives', 'Jessop', 'Kemp', 'Lorca', 'Mott', 'Nye', 'Orlov', 'Pike', 'Quill', 'Rusk', 'Strand', 'Tully', 'Underhill', 'Vance', 'Wray', 'Yost', 'Zeller', 'Beck', 'Crane', 'Doyle', 'Finch', 'Gall', 'Hale', 'Knox', 'Lund', 'Marsh', 'Nash', 'Penn', 'Roth', 'Slate', 'Thorne', 'Webb'];
/** [trade, what is known about them] */
const MCC_CASE_JOBS = [
    ['Retired dentist', 'Still looks at your teeth first.'], ['Piano tuner', 'Hears everything. Repeats it a semitone higher.'], ['Notary', 'Has witnessed a great deal, for a fee.'], ['Widow, twice', 'Hopeful.'], ['Bookmaker', 'Offered odds on this conversation.'],
    ['Taxidermist', 'Says you have good bones.'], ['Failed tenor', 'Will not be drawn on why. Will be drawn on everything else.'], ['Locksmith', 'Was already in the room when you arrived.'], ['Minor poet', 'Rhymes when frightened.'], ['Ship\'s cook', 'Eleven years at sea. No ship has said which.'],
    ['Antique dealer', 'Everything is genuine. So is the receipt.'], ['Tax inspector', 'Nobody has spoken to them all evening. They are used to it.'], ['Understudy', 'Waiting for somebody to break something.'], ['Insurance man', 'Handed you a card. Handed the corpse a card.'], ['Beekeeper', 'Unusually calm. Hums.'],
    ['Fortune teller', 'Says they did not see this coming.'], ['Hat check clerk', 'Knows what everyone wore, and what it cost.'], ['Undertaker', 'Off duty. Measured you anyway.'], ['Chess master', 'Has thought about your next three questions.'], ['Debutante', 'For the ninth year running.'],
    ['Lift operator', 'Has had ups and downs, and has made that joke already.'], ['Private secretary', 'Shorthand notes of the whole evening. Will not read them out.'], ['Jockey', 'Left the horse outside.'], ['Colonel', 'Of what, nobody has liked to ask.'], ['Encyclopedia salesman', 'Got as far as M before the police came.'],
    ['Magician', 'Has your watch.'], ['Cartographer', 'Got lost on the way to the interview.'], ['Nightclub singer', 'Smoulders. It may be the ashtray.'], ['Clockmaker', 'Gave the time without being asked, to the second.'], ['Critic', 'Found the crime derivative.'],
    ['Veterinarian', 'Prefers the company they usually keep.'], ['Croupier', 'Slid the statement across the table face down.'], ['Pharmacist', 'Has something for that. Has something for everything.'], ['Ventriloquist', 'Answered all questions. So did the case.'], ['Heiress', 'Pending probate.'], ['Plumber', 'Sucked their teeth and said it would cost you.'],
];
/** How a suspect says where they were. */
const MCC_CASE_CLAIMS = ['{At}. Ask anybody sober.', '{At}, minding my business. It needed minding.', '{At}, alone with my thoughts. We had a quiet evening.', '{At}. I remember it because I wanted to leave.', '{At}, and I resent the pencil.', '{At}. It is not illegal to be {at}.',
    '{At}, looking for the exit.', '{At}. I would tell you why, but you would write it down.', '{At}, the whole time. I have a bad knee.', '{At}, regretting the soup.', '{At}. You can check. I would rather you did not, but you can.', '{At}, being bored by an expert.',
    '{At}. Somebody has to be.', '{At}, waiting for a person who did not come. They never do.', '{At}, and very dull it was.', '{At}. I was counting the ceiling tiles. There are ceiling tiles.', '{At}, asleep, if that helps. It rarely does.', '{At}. My lawyer says to stop there.',
    '{At}, winning an argument. The other party had gone.', '{At}. I heard nothing, and I heard it clearly.', '{At}, avoiding my cousin.', '{At}. Where else would I be? Do not answer that.'];
const MCC_CASE_TIMES = ['nine o\'clock', 'half past eight', 'ten to midnight', 'a quarter past ten', 'eleven o\'clock', 'five to nine', 'twenty past seven', 'midnight'];

/**
 * What can be seen or found out about a person. trait => ['name' => heading, 'about' => what a clue on it settles,
 * 'values' => [value => [on the card, "Whoever did it ...", "It was not ...": how a half-witness puts it]],
 * 'from' => [[clue's title, [value => what it says]], ...]]
 */
const MCC_CASE_TRAITS = [
    'hat' => ['name' => 'Hat', 'about' => 'what the {who} wore on their head', 'values' => [
        'homburg' => ['Homburg', 'wore a homburg', 'Not a homburg'], 'cap' => ['Flat cap', 'wore a flat cap', 'Not a flat cap'], 'bare' => ['No hat', 'wore no hat', 'They had a hat on. I could not tell you which']],
        'from' => [
            ['The cloakroom book', ['homburg' => 'One guest left at a run and left one homburg behind, good felt, no name in it. Our {who}\'s, says the attendant, who has already tried it on.', 'cap' => 'The {who} left at a run and left a flat cap on the hook. It smells of horse, or possibly of the attendant.', 'bare' => 'Only one person came and went without checking a hat, because there was no hat. The attendant took it personally. That was the {who}.']],
            ['The shadow on the blind', ['homburg' => 'A neighbour saw the {who} against the blind: a homburg, tilted. She thought it was romantic. She has been told.', 'cap' => 'A neighbour saw the {who} against the blind, in a flat cap. She took it for the plumber and went back to her programme.', 'bare' => 'A neighbour saw the {who} against the blind, bareheaded, hair on end. She drew the curtain, out of respect.']],
            ['The cab driver', ['homburg' => '"Picked up your {who} right outside. Homburg. Kept it on in the cab. That is a two-dollar tip or a guilty conscience, and I did not get two dollars."', 'cap' => '"Your {who}? Flat cap, pulled down. I said nice weather. They said nothing. It was not nice weather."', 'bare' => '"No hat. In this rain. I thought, that is either a poet or your {who}."']]]],
    'coat' => ['name' => 'Coat', 'about' => 'the colour of the {who}\'s coat', 'values' => [
        'grey' => ['Grey', 'had a grey coat', 'Not a grey coat'], 'brown' => ['Brown', 'had a brown coat', 'Not a brown coat'], 'black' => ['Black', 'had a black coat', 'Not a black coat']],
        'from' => [
            ['A thread on the nail', ['grey' => 'A nail in the door frame had got hold of the {who}\'s coat and kept a piece. Grey. The nail is the best officer we have.', 'brown' => 'The {who} went through the door frame too fast and left some coat on it. Brown wool, forty per cent something else.', 'black' => 'The {who}\'s coat caught on a nail and left a thread. Black. The laboratory took four days to say so.']],
            ['The boy selling papers', ['grey' => '"The one who ran? Grey coat. Bought a paper first. Did not wait for change, so I noticed."', 'brown' => '"The one who ran had a brown coat, and one arm out of it. Knocked over my stand. Page four is still in the canal."', 'black' => '"Black coat, the one who ran. Like a priest, if priests ran."']],
            ['The dry cleaner', ['grey' => 'One coat came in at dawn to be cleaned of everything, no questions. Grey. He asked one question. It was the {who}\'s, all right.', 'brown' => 'The {who} left a coat at dawn, paid double and gave the name Smith. Brown. There are nine Smiths this week.', 'black' => 'The {who}\'s coat came in at dawn. It was black before, says the cleaner, and it will be black after, whatever that is on it.']]]],
    'hand' => ['name' => 'Hand', 'about' => 'which hand the {who} uses', 'values' => ['left' => ['Left-handed', 'is left-handed', 'Not a left-hander'], 'right' => ['Right-handed', 'is right-handed', 'Not a right-hander']],
        'from' => [
            ['The doorknob', ['left' => 'The {who}\'s prints are on the knob, and they are from a left hand. So is the smear of jam.', 'right' => 'The {who} opened the door with the right hand and wiped it with the same one, badly.']],
            ['The note', ['left' => 'The {who} left a note. The ink is smudged the way only left-handers smudge it. It says SORRY, which nobody believes.', 'right' => 'The {who} left a note in a neat right-handed slope. Our handwriting man says it shows ambition. He says that about everybody.']],
            ['The matchbook', ['left' => 'Matches torn from the wrong side, the way a left-hander does it. The {who} dropped the book and kept the matches, which was the wrong way round.', 'right' => 'The {who} dropped a matchbook, torn from the right, by the right hand of a right-hander. The expert charged by the hour.']]]],
    'smoke' => ['name' => 'Smokes', 'about' => 'what the {who} smokes, if anything', 'values' => [
        'turkish' => ['Turkish cigarettes', 'smokes Turkish cigarettes', 'Not Turkish cigarettes'], 'pipe' => ['A pipe', 'smokes a pipe', 'Not a pipe'], 'none' => ['Does not smoke', 'does not smoke', 'A smoker of some kind. I could not say what']],
        'from' => [
            ['The ashtray', ['turkish' => 'Three Turkish cigarettes, smoked to the bone. The {who} waited here some time, and had expensive nerves.', 'pipe' => 'A plug of pipe tobacco, knocked out in a hurry. The {who} stopped for a pipe. You have to admire the calm.', 'none' => 'Spotless. The {who} waited here an hour and never lit a thing, on the evidence of a cleaner who would have noticed and minded.']],
            ['The curtains', ['turkish' => 'The {who} hid behind the curtains, which still smell of Turkish tobacco and, faintly, of second thoughts.', 'pipe' => 'The {who} hid behind the curtains with a pipe going. There is a hole in the curtains. There was nearly a fire in the plot.', 'none' => 'The {who} hid behind the curtains. They smell of curtains. A smoker, says the maid, would have left her something to complain about.']],
            ['The kiosk', ['turkish' => 'The kiosk knows the {who} by sight: Turkish cigarettes, twenty a day, never a good morning.', 'pipe' => 'The kiosk sold the {who} an ounce of pipe tobacco on the way in. "Said it was for a long evening."', 'none' => 'The kiosk offered the {who} a light. "Said they had never touched it. Then asked me what time the place emptied."']]]],
    'shoe' => ['name' => 'Shoes', 'about' => 'the size of the {who}\'s shoes', 'values' => ['7' => ['Size 7', 'takes a size 7 shoe', 'Not a size 7'], '9' => ['Size 9', 'takes a size 9 shoe', 'Not a size 9'], '11' => ['Size 11', 'takes a size 11 shoe', 'Not a size 11']],
        'from' => [
            ['The flower bed', ['7' => 'One footprint in the begonias, size 7. The {who}\'s. The begonias are not expected to recover.', '9' => 'One size 9 in the begonias, belonging to the {who}. The gardener wants to know who is paying.', '11' => 'The {who} stood on the begonias in a size 11. There are no longer begonias.']],
            ['The wet cement', ['7' => 'They were laying a new step. The {who} used it. Size 7, clear as a signature.', '9' => 'They were laying a new step and the {who} went straight through it. Size 9. It has set, and is rather good.', '11' => 'They were laying a new step. It now has a size 11 in it, courtesy of the {who}, and will need laying again.']],
            ['The shoeshine', ['7' => '"The {who}? Size 7. I never look at faces. Faces do not get polished."', '9' => '"I did your {who} a shine, going in. Size 9. Coming out they did not stop, which with that mud was a crime by itself."', '11' => '"Size 11, your {who}. I charged for two."']]]],
    'drink' => ['name' => 'Drinks', 'about' => 'what the {who} was drinking', 'values' => ['gin' => ['Gin', 'drinks gin', 'Not gin'], 'rye' => ['Rye', 'drinks rye', 'Not rye'], 'milk' => ['Milk', 'drinks milk', 'Not milk']],
        'from' => [
            ['The glass', ['gin' => 'The {who} finished a gin before starting work. The glass was rinsed. The gin was not the first.', 'rye' => 'The {who} left a glass with a finger of rye in it. Whoever leaves rye has something on their mind.', 'milk' => 'The {who} left a glass on the sill. Milk. The sergeant asked for it to be tested again.']],
            ['The bar tab', ['gin' => 'The {who} ran up a tab and ran out on it. Gin, four, and an olive taken without asking.', 'rye' => 'The {who}\'s tab: rye, rye, rye, matches. Unpaid. The barman considers this the real crime.', 'milk' => 'The {who} never paid the tab. One milk. The barman was too embarrassed to ask.']],
            ['The barman, off the record', ['gin' => '"The one you want drinks gin. Nobody who drinks gin like that is going home to a clean conscience."', 'rye' => '"The one you want drinks rye, no ice, no talk."', 'milk' => '"The one you want drinks milk. I have served murderers with better manners, but none with better bones."']]]],
    'scent' => ['name' => 'Smells of', 'about' => 'what the {who} smells of', 'values' => ['lavender' => ['Lavender', 'smells of lavender', 'Not lavender'], 'oil' => ['Engine oil', 'smells of engine oil', 'Not engine oil'], 'mint' => ['Peppermint', 'smells of peppermint', 'Not peppermint']],
        'from' => [
            ['The bloodhound', ['lavender' => 'Given the {who}\'s glove, the dog went straight to a lavender bush and sat down. Lavender, then. He is a literal dog.', 'oil' => 'Given the {who}\'s glove, the dog led us to a garage and licked a puddle. Engine oil. He is off his dinner.', 'mint' => 'Given the {who}\'s glove, the dog led us two miles to a peppermint stall. Whoever wore it smells of peppermint. The dog has been spoken to.']],
            ['The blind man on the corner', ['lavender' => '"Your {who} went by me at a trot. Lavender. Somebody\'s grandmother, or somebody who robbed one."', 'oil' => '"Your {who} went by me at a trot, smelling of engine oil. I said mind the kerb. They did not mind the kerb."', 'mint' => '"Your {who} went by me at a trot. Peppermint. Indigestion, I thought, or guilt. They take the same thing for it."']],
            ['The handkerchief', ['lavender' => 'The {who} dropped a handkerchief. It smells of lavender and has been ironed. We are dealing with an animal.', 'oil' => 'The {who} dropped a handkerchief. Engine oil, both sides. It could be wrung out and driven home.', 'mint' => 'The {who} dropped a handkerchief full of peppermint crumbs. Evidence has eaten some of the evidence.']]]],
];

/** A witness who only half saw. {Not} is the third wording above. */
const MCC_CASE_HALF = [['The night porter', '"{Not}," says the night porter of the {who}. "Beyond that, ask my glasses."'], ['The window cleaner', 'He saw the {who} from outside, upside down. "{Not}. That I will swear to. The rest was feet."'],
    ['The sleepwalker', '"{Not}," says the sleepwalker, about the {who}. "I would have remembered. I was only asleep."'], ['The child under the table', 'Aged six, and worth three of the others. "{Not}. And they said a word." This was the {who}.'],
    ['The drunk on the stairs', 'He met the {who} coming down. "There were two of them," he says, "and I will tell you this about both. {Not}."']];

/** How many were in a place: {count} reads "none of your five was", "one of your five was" or "two of your five were". */
const MCC_CASE_COUNTS = ['At {time} {count} {at}. The waiter counted. He always counts; it is people who do not add up.', 'At {time} {count} {at}. There is a photograph. Everyone in it is blinking, but you can count them.', 'By the visitors\' book, {count} {at} at {time}. The book is kept by a man with no imagination, which is what you want in a book.',
    'At {time} {count} {at}. The cat was also there, and has been ruled out.', '"At {time} {count} {at}," says the cleaner. "I know because I had to lift that many pairs of feet."', 'At {time} {count} {at}. This comes from a private detective who was there watching somebody else entirely.',
    'At {time} {count} {at}. The caretaker did his rounds with a clicker. He has a drawer full of numbers and is glad somebody finally asked.', 'At {time} {count} {at}. A sketch artist was bored and drew the room. It is a poor likeness of everybody, but it is the right number of poor likenesses.'];
const MCC_CASE_COUNTERS = ['Heads', 'A head count', 'Who was where', 'The count'];

/** Two people who are in the clear, whatever else is true. */
const MCC_CASE_PAIRS = [['The nun', '{A} and {B} were each exactly where they say they were. A nun saw them both, on her way through, and nobody has yet had the nerve to doubt her. Neither did it.'], ['The parking ticket', 'Two alibis hold up: {A} and {B}. The traffic warden wrote both their names down at {time}, with pleasure. Neither did it.'],
    ['The bore', 'A man who breeds canaries was going from room to room telling people. At {time} he had been at {A} and then at {B}, and can repeat what they said, which was "really?" Neither of them did it.'], ['The telephone exchange', '{A} and {B} were both on the telephone at {time}. The operator listened to every word, purely by accident, and clears them both.'],
    ['The insurance man\'s notebook', 'He was following {A} and {B} about a pair of unrelated fires. For once that is good news for somebody. Neither of them did this.'], ['The doctor', 'The doctor was treating {A} for a nosebleed at {time}, and {B} had fainted at the sight of it. Neither did it. Neither has ever been so pleased about a nosebleed.']];

/** Height. The last sentence always says it straight. */
const MCC_CASE_TALLER = [['The top shelf', 'The {who} took something down from the top shelf without a chair. {A} would have needed the chair. So: taller than {A}.'], ['The low beam', 'There is a beam in the passage, and there is hair on the beam. {A} walks under it without noticing it is there. The {who} is taller than {A}.'],
    ['The coat rail', 'Whoever borrowed the caretaker\'s jacket split it at the back. He is {A}\'s height to the inch. The {who} is taller than {A}.']];
const MCC_CASE_SHORTER = [['The little window', 'The {who} left by the little window. We put {A} through it as an experiment, and it took the fire brigade to end the experiment. The {who} is shorter than {A}.'], ['The peephole', 'There is a nose print under the peephole, on tiptoe. {A} would have had to stoop. The {who} is shorter than {A}.'],
    ['The cupboard', 'The {who} hid in the broom cupboard with the door shut. {A} does not fit. We checked, and there is a form now. The {who} is shorter than {A}.']];

/** Where the culprit really was: a room they have not owned up to. */
const MCC_CASE_ROOMS = [['The mud', 'There is mud on the scene from only one place. Whoever did it was {at} at {time}, and has kept quiet about it.'], ['The lost button', 'A button turned up. It came off the {who} {at}, at {time}. They have told you they were somewhere else. They would.'],
    ['The anonymous letter', 'Cut out of newspapers, with care: YOUR {WHO} WAS {AT} AT {TIME} AND TOLD YOU OTHERWISE. It checks out. The spelling is better than ours.']];

/** Something a suspect says when asked a second time. {S} is the statement. */
const MCC_CASE_SAYS = ['"{S}," says {A}, to the window.', '"{S}," says {A}. "You did not hear it from me." You did.', '{A} looks at the clock, then at you. "{S}."', '"{S}," says {A}, and asks whether there is a reward.', '{A} takes a long time to sit down. "{S}. May I go?"',
    '"{S}. There. I have said it," says {A}, who had plainly been hoping to.', '"{S}," says {A}, buttering something.', '{A} writes it down, folds it, and slides it over. It reads: "{S}."', '"{S}," says {A}. "Everybody knows it. Nobody will say it. This is a very polite building."'];
