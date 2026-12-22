<?php
/**
 * More of the ready-made city: things that are used up. Food, medicine, tonics and gifts, in the form items.php explains.
 *
 * Three rules hold these together, and tests/v4/atlas.py checks them:
 * - Nothing in a shop gives brave. Late crimes pay two thousand for each point of it, so a bottle anybody could buy
 *   would print money. Brave comes from crimes, and from the workshop when a crime supplied something for it.
 * - A small thing is cheap for what it does and a big one is dear: a rich player pays to press the button less often.
 * - Names and descriptions carry no quotes or apostrophes, because the staff item form still prints them inside a pair.
 */
return [
    'items' => [
        'tea' => ['food', 'Pot of Tea', 140, 50, 'It has settled more in this city than the courts have.', ['does' => [['will', 10]]]],
        'broth' => ['food', 'Mug of Broth', 480, 180, 'Yesterday it was a chicken. The day before, it was a different chicken.', ['does' => [['energy', 5]]]],
        'thermos' => ['food', 'Flask of Night Coffee', 0, 450, 'Six cups in the dark, with the lid screwed down on them.', ['does' => [['energy', 14]]]],
        'herring' => ['food', 'Smoked Herring', 860, 300, 'Hung over oak for three days. You can be found by it for four.', ['does' => [['energy', 8], ['hp', 40]]]],
        'porridge' => ['food', 'Refectory Porridge', 950, 330, 'The monks give it up for Lent and are happier every year.', ['does' => [['energy', 10]]]],
        'nightcoffee' => ['food', 'Examination Coffee', 1650, 600, 'Students drink it to remember. Lecturers drink it to forget the students.', ['does' => [['energy', 15]]]],
        'stew' => ['food', 'Pit Stew', 2700, 1000, 'Goes down with the shift at six and comes up stronger.', ['does' => [['energy', 20], ['hp', '10%']]]],
        'hamper' => ['food', 'Picnic Hamper', 0, 2400, 'Wicker, gingham, four of everything and nobody to share it with.', ['does' => [['energy', 40], ['will', 100]]]],
        'fondue' => ['food', 'Cheese Over a Small Fire', 6400, 2300, 'A meal that keeps going out while you talk.', ['does' => [['energy', 30], ['will', 60]]]],
        'rations' => ['food', 'Naval Rations', 9500, 3500, 'Packed in the year of the mutiny. No connection was ever proved.', ['does' => [['energy', 38]]]],
        'banquet' => ['food', 'Half a State Banquet', 15000, 5500, 'Seven courses, wheeled out by the back stairs before the speeches.', ['does' => [['energy', 48], ['will', 100]]]],
        'supper' => ['food', 'Supper for the Second', 27000, 10000, 'Laid for the man who holds the coats. He eats well, and he never hurries.', ['does' => [['energy', 65], ['hp', '25%']]]],
        'paste' => ['food', 'Tube of Grey Paste', 62000, 22000, 'Contains everything a body needs. A body was consulted.', ['does' => [['energy', 95]]]],
        'hipflask' => ['food', 'Judge and Jury Flask', 0, 600, 'Silver plate. Whoever filled it had an afternoon to get through.', ['does' => [['brave', 6]]]],
        'gin' => ['food', 'Bathtub Gin', 0, 260, 'You can taste the taps.', ['does' => [['brave', 4], ['hp', -10]]]],
        'absinthe' => ['food', 'Green Absinthe', 0, 1500, 'After the first glass you see things as they are. After the second, you argue with them.', ['does' => [['brave', 14], ['will', -40]]]],
        'brandy' => ['food', 'Confiscated Brandy', 0, 4500, 'Evidence. There were nine bottles when it was sealed.', ['does' => [['brave', 20]]]],
        'champagne' => ['food', 'Regatta Champagne', 0, 9000, 'Meant for the bows of a ship. She went down the slip dry and sulking.', ['does' => [['brave', 30], ['will', 200]]]],
        'laddercake' => ['food', 'Cake With a Ladder in It', 0, 1500, 'Three tiers, and the top one folds out.', ['does' => [['jail', -80]]]],

        'iodine' => ['medical', 'Bottle of Iodine', 160, 55, 'If it stings it is working. If it does not, that is worse news.', ['does' => [['hp', 70]]]],
        'splint' => ['medical', 'Splint and a Stern Word', 1100, 400, 'The splint holds the arm. The word holds you.', ['does' => [['hospital', -15], ['hp', 20]]]],
        'leeches' => ['medical', 'Jar of Leeches', 520, 190, 'They have never lost a patient that they mentioned.', ['does' => [['hospital', -9], ['hp', -15]]]],
        'poultice' => ['medical', 'Lighthouse Poultice', 0, 700, 'A keeper with no doctor and a long winter worked it out by himself.', ['does' => [['hospital', -28], ['hp', '25%']]]],
        'quinine' => ['medical', 'Quinine', 2300, 850, 'Bitter enough to make the fever leave first.', ['does' => [['hospital', -30]]]],
        'stitches' => ['medical', 'Pit Head Suture Kit', 5400, 2000, 'Curved needle, black thread, and a strap to bite on.', ['does' => [['hospital', -50], ['hp', '25%']]]],
        'spa' => ['medical', 'Bottled Mineral Cure', 8000, 3000, 'It smells of matches. The rich have been improving themselves with it since the baths were Roman.', ['does' => [['hp', '100%'], ['will', 150], ['hospital', -25]]]],
        'plasma' => ['medical', 'Bottle of Plasma', 15000, 5600, 'Donated by a sailor who wanted the biscuit.', ['does' => [['hospital', -120], ['hp', '50%']]]],
        'surgeon' => ['medical', 'Surgeon on a Retainer', 25000, 9000, 'He waits by the wall with his sleeves already rolled.', ['does' => [['hospital', -200], ['hp', '100%']]]],

        'skeleton' => ['tonic', 'Skeleton Key', 0, 900, 'Filed out of a bed spring by somebody with plenty of time.', ['does' => [['jail', -35]]]],
        'bribe' => ['tonic', 'Envelope for the Sergeant', 2900, 700, 'No name on it. He would be hurt if there were.', ['does' => [['jail', -35]]]],
        'writ' => ['tonic', 'Writ With a Blank Space', 7000, 2200, 'Stamped, signed and waiting to be told who you are.', ['does' => [['jail', -75]]]],
        'pardon' => ['tonic', 'Signed Pardon', 24000, 8000, 'It forgives everything up to a date. Read the date.', ['does' => [['jail', -240]]]],
        'passport' => ['tonic', 'Passport in a Good Name', 0, 2700, 'Somebody else has a clean record. For a week or two, so do you.', ['does' => [['jail', -200]]]],
        'grammar' => ['tonic', 'Grammar for Gentlemen', 2600, 700, 'Where to put the comma, and whom to blame.', ['does' => [['IQ', 2]]]],
        'atlas' => ['tonic', 'Atlas With the Old Borders', 11000, 4000, 'Half these places have changed hands. The rivers have not noticed.', ['does' => [['IQ', 7]]]],
        'cipher' => ['tonic', 'Cipher Manual', 48000, 17000, 'Read it once and burn it. The ash is in code.', ['does' => [['IQ', 26]]]],
        'dumbbell' => ['tonic', 'Circus Dumbbell', 3400, 1100, 'It says 500 on the side. It is lying, but not by as much as you hoped.', ['does' => [['strength', 60]]]],
        'mouthguard' => ['tonic', 'Lessons From a Punchbag', 3400, 1100, 'Six evenings with a retired heavyweight who no longer feels it.', ['does' => [['guard', 60]]]],
        'dancing' => ['tonic', 'Dancing Pumps', 3400, 1100, 'Patent leather. Every good boxer owned a pair, and nobody asked twice.', ['does' => [['agility', 60]]]],
        'boots' => ['tonic', 'Navvy Boots', 2800, 900, 'They walk to work whether you are in them or not.', ['does' => [['labour', 60]]]],
        'memoirs' => ['tonic', 'Memoirs of a Burglar', 16000, 5000, 'The publisher was robbed on the day it came out.', ['does' => [['crimexp', 250]]]],

        'carnation' => ['gift', 'Red Carnation', 90, 25, 'For a buttonhole, a sweetheart, or a man you have never met who will be holding a newspaper.', ['does' => [['will', 7]]]],
        'goldfish' => ['gift', 'Goldfish in a Jar', 520, 180, 'Won at the fair. It has already forgotten that you were good at something.', ['does' => [['will', 34]]]],
        'bear' => ['gift', 'One Eyed Bear', 760, 270, 'He has seen half of everything.', ['does' => [['will', 50]]]],
        'record' => ['gift', 'Record of a Slow Song', 1150, 400, 'Scratched at the good part, so the good part goes on.', ['does' => [['will', 75]]]],
        'scarf' => ['gift', 'Silk Scarf', 1500, 560, 'It weighs nothing and it is always the thing the witness remembers.', ['does' => [['will', 95]]]],
        'gloves' => ['gift', 'Pair of Kid Gloves', 2200, 850, 'Soft hands. No prints either, but that is not what the card says.', ['does' => [['will', 130]]]],
        'scent' => ['gift', 'Bottle of Scent', 3000, 1100, 'Named after an evening that the maker will not discuss.', ['does' => [['will', 165]]]],
        'roses' => ['gift', 'Hothouse Roses', 4200, 1500, 'Two dozen, in January. Somebody is either forgiven or very worried.', ['does' => [['will', 215]]]],
        'musicbox' => ['gift', 'Music Box', 7500, 3000, 'Wind it twice. The third turn is where the ballerina loses her nerve.', ['does' => [['will', 320]]]],
        'duet' => ['gift', 'Music Box for Two', 0, 8500, 'It plays your song, and then, after a pause, theirs.', ['does' => [['will', 750]]]],
        'ring' => ['gift', 'Ring With a Small Stone', 24000, 13000, 'The stone is small. The question is the usual size.', ['does' => [['will', 700]]]],
        'operabox' => ['gift', 'Key to a Box at the Opera', 48000, 20000, 'Velvet chairs, a good view of the other boxes, and singing.', ['does' => [['will', 1200]]]],
        'necklace' => ['gift', 'Necklace in a Velvet Case', 95000, 52000, 'The case snaps shut like the end of a conversation.', ['does' => [['will', 2000]]]],
        'portrait' => ['gift', 'Portrait in Oils', 170000, 70000, 'He has painted you as you would have been with more sleep.', ['does' => [['will', 3000]]]],
    ],
];
