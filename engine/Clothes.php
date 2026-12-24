<?php
declare(strict_types=1);

/**
 * LMCodes: the clothes people wear, as a list and as drawings for a portrait. No database here: who owns what is in
 * engine/mods/Looks.php, and engine/Figure.php draws the same clothes at full length.
 *
 * A piece is one line: [slot, name, style, [colours], impression, points, where it comes from, price or null, words].
 *  - style and colours decide how it is drawn; to add a piece in a style that exists, add a line.
 *  - impression and points: how the city takes it ('smart', 'flash', 'rough', 'quiet'); see MCC_LOOK_AIRS in Looks.php.
 *  - where: 'free' (everybody has it), 'shop' (any tailor's window), 'city:3' (only that city's), or how it is earned:
 *    'street' (the rail by the door: look_rail()), 'count:fights_won:25' (a counter from engine/Progress.php), 'season:10' (a tier), 'heist', 'found', 'gang', 'inside', 'marriage', 'theme'.
 *  New pieces go at the end: a piece's place in the list is its name in the mirror (person_encode()).
 */
const MCC_CLOTHES_SLOTS = ['hat' => 'Head', 'coat' => 'Coat', 'shirt' => 'Shirt and tie', 'legs' => 'Below', 'shoes' => 'Feet', 'neck' => 'Neck', 'ears' => 'Ears', 'lapel' => 'Lapel', 'mouth' => 'Mouth', 'hand' => 'In the hand'];

const MCC_CLOTHES = [
    // ---- what everybody has: enough to look like somebody from the first minute, in every style of dress
    'braces' => ['coat', 'Shirt and braces', 'braces', ['#CFC6B4', '#6B2B2B'], '', 0, 'free', 0, 'Sleeves up. There is work to do.'],
    'suit_black' => ['coat', 'Black suit', 'suit', ['#25242B'], 'smart', 2, 'free', 0, 'Weddings, funerals, and Tuesdays.'],
    'suit_grey' => ['coat', 'Grey suit', 'suit', ['#5F636B'], 'smart', 1, 'free', 0, 'Off the peg, and it knows it.'],
    'work_blue' => ['coat', 'Work jacket', 'work', ['#38516B', '#C9B88F'], 'rough', 2, 'free', 0, 'Four pockets. One has a hole in it.'],
    'trench_sand' => ['coat', 'Trench coat', 'trench', ['#B0935F', '#7E6540'], 'quiet', 2, 'free', 0, 'Belted. It has stood in more doorways than you have.'],
    'jacket_leather' => ['coat', 'Leather jacket', 'leather', ['#38291F', '#A9A9AD'], 'rough', 3, 'free', 0, 'It creaks when you lie.'],
    'dress_black' => ['coat', 'Black day dress', 'dress', ['#29262F', '#E6DCC8'], 'smart', 2, 'free', 0, 'White collar. Nobody remembers the face above it.'],
    'dress_wine' => ['coat', 'Wine day dress', 'dress', ['#6A2233', '#E6DCC8'], 'smart', 1, 'free', 0, 'The colour hides the wine.'],
    'roll_black' => ['coat', 'Black roll-neck', 'roll', ['#24242A'], 'quiet', 2, 'free', 0, 'For reading poems, or for roofs.'],
    'blouse_white' => ['coat', 'White blouse', 'blouse', ['#DDD5C6'], '', 0, 'free', 0, 'With a soft bow at the neck.'],
    'cap_tweed' => ['hat', 'Tweed cap', 'cap', ['#7A6644', '#5B4A30'], 'rough', 1, 'free', 0, 'Comes with an opinion on the horses.'],
    'fedora_grey' => ['hat', 'Grey fedora', 'fedora', ['#5E636B', '#23242A'], 'smart', 1, 'free', 0, 'The hat that every other hat is trying to be.'],
    'fedora_black' => ['hat', 'Black fedora', 'fedora', ['#26252C', '#5D1F26'], 'smart', 1, 'free', 0, 'Pull the brim down and you are nobody.'],
    'cloche_plum' => ['hat', 'Plum cloche', 'cloche', ['#5B2A4A', '#C99A4A'], 'smart', 1, 'free', 0, 'Low over the eyes. You have to lift your chin to look at people, and that is the point.'],
    'beret_black' => ['hat', 'Black beret', 'beret', ['#27262D'], 'quiet', 1, 'free', 0, 'Worn by painters and by people who blow up bridges.'],
    'watch_navy' => ['hat', 'Watch cap', 'watch', ['#2A3A52'], 'rough', 1, 'free', 0, 'Knitted by somebody who worried.'],
    'hijab_slate' => ['hat', 'Slate headscarf, wrapped', 'hijab', ['#46525F'], '', 0, 'free', 0, 'Pinned once, at the side, and it stays.'],
    'hijab_wine' => ['hat', 'Wine headscarf, wrapped', 'hijab', ['#6E2A3A'], '', 0, 'free', 0, 'Good heavy cotton.'],
    'turban_blue' => ['hat', 'Blue turban', 'turban', ['#2D4A78'], '', 0, 'free', 0, 'Six yards, and never the same twice.'],
    'kippah_black' => ['hat', 'Black skullcap', 'kippah', ['#1E1D24', '#8C7440'], '', 0, 'free', 0, 'Small, and always there.'],
    'scarf_red' => ['hat', 'Red kerchief', 'kerchief', ['#A3302F'], 'rough', 1, 'free', 0, 'Knotted under the chin, for motor cars and wind.'],
    'tie_black' => ['shirt', 'White shirt, black tie', 'tie', ['#E4DCCB', '#1F1E24'], 'smart', 1, 'free', 0, ''],
    'tie_red' => ['shirt', 'White shirt, red tie', 'tie', ['#E4DCCB', '#9A2A2C'], 'smart', 1, 'free', 0, ''],
    'open_white' => ['shirt', 'White shirt, open', 'open', ['#E4DCCB'], '', 0, 'free', 0, ''],
    'open_blue' => ['shirt', 'Blue shirt, open', 'open', ['#6C8AA5'], 'rough', 1, 'free', 0, ''],
    'trousers_black' => ['legs', 'Black trousers', 'trousers', ['#25242B'], '', 0, 'free', 0, ''],
    'trousers_grey' => ['legs', 'Grey trousers', 'trousers', ['#5F636B'], '', 0, 'free', 0, ''],
    'wide_brown' => ['legs', 'Wide brown trousers', 'wide', ['#5B4632'], '', 0, 'free', 0, ''],
    'skirt_black' => ['legs', 'Black pencil skirt', 'pencil', ['#25242B'], '', 0, 'free', 0, ''],
    'skirt_grey' => ['legs', 'Grey pleated skirt', 'pleated', ['#5F636B'], '', 0, 'free', 0, ''],
    'oxford_black' => ['shoes', 'Black oxfords', 'oxford', ['#19181C'], '', 0, 'free', 0, ''],
    'heels_black' => ['shoes', 'Black heels', 'heels', ['#19181C'], '', 0, 'free', 0, ''],
    'boots_brown' => ['shoes', 'Brown boots', 'boots', ['#4B3322'], '', 0, 'free', 0, ''],
    'studs_gold' => ['ears', 'Gold studs', 'studs', ['#D9A93A'], '', 0, 'free', 0, ''],
    'hoops_plain' => ['ears', 'Brass hoops', 'hoops', ['#B98A3A'], '', 0, 'free', 0, ''],
    'toothpick' => ['mouth', 'Toothpick', 'pick', ['#D9C08A'], 'rough', 1, 'free', 0, 'You have had it since March.'],

    // ---- any tailor's window
    'suit_navy' => ['coat', 'Navy suit', 'suit', ['#2C3B57'], 'smart', 3, 'shop', 4200, 'Cut for you, or for somebody very like you who never came back for it.'],
    'suit_brown' => ['coat', 'Chocolate suit', 'suit', ['#5A3D2A'], 'smart', 2, 'shop', 3600, 'Your bank manager has the same one.'],
    'pin_navy' => ['coat', 'Navy pinstripe, double-breasted', 'double', ['#2A344C', '#8C97AC'], 'flash', 3, 'shop', 9500, 'The stripes are chalk. The shoulders are not all yours.'],
    'pin_black' => ['coat', 'Black pinstripe, double-breasted', 'double', ['#26252C', '#83808A'], 'flash', 3, 'shop', 12000, 'You could hide a violin in it.'],
    'double_cream' => ['coat', 'Cream double-breasted', 'double', ['#CDBF9D', ''], 'flash', 4, 'shop', 16000, 'It has never met soup.'],
    'over_black' => ['coat', 'Black overcoat', 'over', ['#27262D', '#17161B'], 'quiet', 3, 'shop', 8000, 'Velvet at the collar, and room underneath.'],
    'over_grey' => ['coat', 'Herringbone overcoat', 'over', ['#6B6A69', '#3B3A3D'], 'smart', 3, 'shop', 8800, 'Weighs what a small dog weighs.'],
    'coat_camel' => ['coat', 'Camel coat', 'over', ['#B98A54', '#8D6538'], 'smart', 3, 'shop', 11000, 'Worn over the shoulders by those who have people to open doors.'],
    'trench_black' => ['coat', 'Black trench', 'trench', ['#2B2B31', '#16161A'], 'quiet', 4, 'shop', 13500, 'You were never here, and neither was it.'],
    'vest_brown' => ['coat', 'Tweed waistcoat', 'vest', ['#6B5638', '#D3CAB6'], 'rough', 2, 'shop', 1800, 'Watch pocket. The watch is a separate conversation.'],
    'vest_black' => ['coat', 'Black waistcoat', 'vest', ['#2A2930', '#D3CAB6'], 'smart', 2, 'shop', 2200, 'The croupier look: nothing up either sleeve.'],
    'cardigan_green' => ['coat', 'Bottle-green cardigan', 'cardigan', ['#2F4A3B', '#C8A24A'], 'quiet', 2, 'shop', 1500, 'A person in a cardigan has never once been searched.'],
    'roll_cream' => ['coat', 'Cream fisherman\'s jumper', 'roll', ['#CBBE9E'], 'rough', 2, 'shop', 1900, 'It smells of rope whatever you do.'],
    'dress_green' => ['coat', 'Green silk dress', 'dress', ['#2E5C4A', '#C9A84E'], 'flash', 3, 'shop', 6800, 'It gets to a room a second before you do.'],
    'dress_dots' => ['coat', 'Navy dress with dots', 'dots', ['#27334E', '#E3DAC6'], 'smart', 2, 'shop', 3200, 'Cheerful. Nobody suspects cheerful.'],
    'suit_skirt' => ['coat', 'Fitted jacket, nipped waist', 'fitted', ['#3F3B4B', '#C9A24B'], 'smart', 4, 'shop', 9800, 'Shoulders like a door, waist like a keyhole.'],
    'gown_red' => ['coat', 'Red evening gown', 'gown', ['#A3202E', '#E0565A'], 'flash', 5, 'shop', 24000, 'The band stops. Then it remembers it is being paid.'],
    'dinner_black' => ['coat', 'Dinner jacket', 'dinner', ['#23222A', '#3C3A46'], 'smart', 5, 'shop', 22000, 'Everybody in it looks like the owner or the waiter. Decide which.'],
    'coat_red' => ['coat', 'Red swing coat', 'over', ['#A02B33', '#701B24'], 'flash', 4, 'shop', 14500, 'For people who are not hiding.'],
    'fedora_brown' => ['hat', 'Brown fedora', 'fedora', ['#6A4A30', '#2A1D14'], 'smart', 1, 'shop', 900, 'It has been sat on, once, by somebody important.'],
    'fedora_cream' => ['hat', 'Cream panama', 'fedora', ['#D8C9A3', '#26262C'], 'flash', 2, 'shop', 2600, 'Rolls up into a pocket. Never do it.'],
    'fedora_navy' => ['hat', 'Navy fedora', 'fedora', ['#2F3E5C', '#C8A24A'], 'smart', 2, 'shop', 1700, ''],
    'homburg_black' => ['hat', 'Homburg', 'homburg', ['#28272E', '#3E3B46'], 'smart', 2, 'shop', 3100, 'The brim curls up at the thought of you.'],
    'bowler_black' => ['hat', 'Bowler', 'bowler', ['#26252C', '#48444F'], 'smart', 2, 'shop', 2400, 'Hard as a skull, and meant to be.'],
    'porkpie_brown' => ['hat', 'Pork pie hat', 'porkpie', ['#5E4630', '#C08A3A'], 'flash', 1, 'shop', 1200, 'Plays the piano a little, does not like to talk about it.'],
    'cap_grey' => ['hat', 'Grey flat cap', 'cap', ['#6A6C70', '#4A4C52'], 'rough', 1, 'shop', 600, ''],
    'baker_brown' => ['hat', 'Newspaper cap', 'baker', ['#6E5334', '#4C3822'], 'rough', 2, 'shop', 850, 'Eight panels and a button. Extra, extra.'],
    'beret_red' => ['hat', 'Red beret', 'beret', ['#A02E32'], 'flash', 1, 'shop', 950, ''],
    'cloche_grey' => ['hat', 'Grey cloche', 'cloche', ['#6A6E78', '#A8323A'], 'smart', 1, 'shop', 1400, ''],
    'picture_black' => ['hat', 'Wide-brimmed hat', 'picture', ['#26252D', '#B03038'], 'flash', 3, 'shop', 4600, 'The brim arrives, then the scandal.'],
    'pillbox_black' => ['hat', 'Pillbox with a veil', 'pillbox', ['#27262E', '#C24048'], 'flash', 2, 'shop', 3900, 'You can see out. That is all anybody needs to know.'],
    'boater' => ['hat', 'Straw boater', 'boater', ['#D9BE82', '#8E2A2E'], 'flash', 1, 'shop', 800, 'For rivers.'],
    'tie_blue' => ['shirt', 'Pale blue shirt, navy tie', 'tie', ['#A9BCCB', '#25375A'], 'smart', 1, 'shop', 650, ''],
    'tie_green' => ['shirt', 'Cream shirt, green tie', 'tie', ['#DCCFAE', '#2E5A41'], 'smart', 1, 'shop', 650, ''],
    'tie_gold' => ['shirt', 'Black shirt, gold tie', 'tie', ['#2A2930', '#D0A038'], 'flash', 2, 'shop', 1100, 'Nobody has ever worn this to a christening.'],
    'tie_white' => ['shirt', 'Black shirt, white tie', 'tie', ['#2A2930', '#E6DFD0'], 'flash', 3, 'shop', 1400, 'The photograph on every wall of every police station.'],
    'stripe_red' => ['shirt', 'Striped shirt, red tie', 'striped', ['#D9D2C4', '#9A2A2C', '#5C7490'], 'flash', 1, 'shop', 900, ''],
    'bow_black' => ['shirt', 'Dress shirt, black bow', 'bow', ['#ECE5D6', '#1C1B21'], 'smart', 2, 'shop', 1600, 'Tied by hand. The other kind can be told from the street.'],
    'bow_red' => ['shirt', 'White shirt, red bow', 'bow', ['#E4DCCB', '#A82D33'], 'flash', 1, 'shop', 800, ''],
    'silk_cream' => ['shirt', 'Cream silk, tied', 'silk', ['#DCCDA8'], 'smart', 2, 'shop', 1900, ''],
    'cravat_wine' => ['shirt', 'Shirt and wine cravat', 'silk', ['#7A2738'], 'flash', 2, 'shop', 1500, 'Go on, then.'],
    'under_white' => ['shirt', 'Undershirt', 'under', ['#DAD3C4'], 'rough', 2, 'shop', 150, 'It is hot, or you have stopped caring.'],
    'collarless' => ['shirt', 'Collarless shirt', 'band', ['#C9BDA2'], 'rough', 1, 'shop', 300, ''],
    'trousers_navy' => ['legs', 'Navy trousers', 'trousers', ['#2C3B57'], '', 0, 'shop', 900, ''],
    'trousers_cream' => ['legs', 'Cream trousers', 'trousers', ['#CDBF9D'], 'flash', 1, 'shop', 1400, ''],
    'wide_black' => ['legs', 'Wide black trousers', 'wide', ['#25242B'], 'flash', 1, 'shop', 1200, 'Enough cloth for a small boat.'],
    'wide_cream' => ['legs', 'Wide cream trousers', 'wide', ['#CDBF9D'], 'flash', 1, 'shop', 1500, ''],
    'dungaree' => ['legs', 'Turned-up denims', 'cuffed', ['#38516B'], 'rough', 1, 'shop', 500, ''],
    'skirt_red' => ['legs', 'Red pencil skirt', 'pencil', ['#8E2530'], 'flash', 1, 'shop', 1300, ''],
    'skirt_long' => ['legs', 'Long black skirt', 'long', ['#25242B'], '', 0, 'shop', 1000, ''],
    'breeches' => ['legs', 'Riding breeches', 'breeches', ['#A58C62'], 'smart', 1, 'shop', 1600, 'You have never been on a horse. The horse need not know.'],
    'spats' => ['shoes', 'Black shoes, white spats', 'spats', ['#19181C', '#DDD5C2'], 'flash', 2, 'shop', 2800, 'You cannot run in them. You can make a point of not running.'],
    'twotone' => ['shoes', 'Two-tone shoes', 'spats', ['#5B3420', '#E2D8C0'], 'flash', 1, 'shop', 2100, ''],
    'heels_red' => ['shoes', 'Red heels', 'heels', ['#A3202E'], 'flash', 1, 'shop', 1900, ''],
    'boots_black' => ['shoes', 'Black boots', 'boots', ['#1D1C20'], 'rough', 1, 'shop', 1100, ''],
    'tall_black' => ['shoes', 'Tall black boots', 'tall', ['#1D1C20'], 'rough', 1, 'shop', 2300, ''],
    'pearls' => ['neck', 'String of pearls', 'pearls', ['#E9E0CC'], 'smart', 2, 'shop', 9000, 'Bite one if you doubt it. Not in front of people.'],
    'chain_gold' => ['neck', 'Gold chain', 'chain', ['#DCA938'], 'flash', 2, 'shop', 7500, ''],
    'choker_black' => ['neck', 'Velvet choker', 'choker', ['#1E1C24', '#C9A24B'], 'flash', 1, 'shop', 1700, ''],
    'scarf_white' => ['neck', 'White silk scarf', 'scarf', ['#E6DDCB'], 'flash', 2, 'shop', 2600, 'For openings.'],
    'scarf_wool' => ['neck', 'Red wool scarf', 'scarf', ['#93302F'], '', 0, 'shop', 400, ''],
    'locket' => ['neck', 'Silver locket', 'locket', ['#BFC5CC'], 'quiet', 1, 'shop', 2900, 'You have not put a picture in it.'],
    'studs_pearl' => ['ears', 'Pearl studs', 'studs', ['#EBE2CE'], 'smart', 1, 'shop', 3500, ''],
    'hoops_gold' => ['ears', 'Gold hoops', 'hoops', ['#DCA938'], 'flash', 1, 'shop', 2400, ''],
    'drops_ruby' => ['ears', 'Ruby drops', 'drops', ['#C22738', '#DCA938'], 'flash', 2, 'shop', 14000, 'Glass, probably. You did not ask, and they told you so.'],
    'carnation' => ['lapel', 'White carnation', 'flower', ['#EDE6D8', '#4C6E4A'], 'smart', 1, 'shop', 120, 'For weddings, and for meeting strangers at stations.'],
    'rose' => ['lapel', 'Red rose', 'flower', ['#B3202E', '#4C6E4A'], 'flash', 1, 'shop', 150, ''],
    'square_white' => ['lapel', 'Pocket square', 'square', ['#E6DFD0'], 'smart', 1, 'shop', 200, ''],
    'watch_chain' => ['lapel', 'Watch and chain', 'fob', ['#DCA938'], 'smart', 1, 'shop', 5200, 'Four minutes fast. You like to leave first.'],
    'cigarette' => ['mouth', 'Cigarette', 'cigarette', ['#E8E0CF', '#E8743A'], 'rough', 1, 'shop', 60, 'You are giving up in the new year.'],
    'cigar' => ['mouth', 'Cigar', 'cigar', ['#5E3A22', '#D9A93A'], 'flash', 2, 'shop', 900, 'As long as a story, and nobody interrupts it.'],
    'pipe' => ['mouth', 'Briar pipe', 'pipe', ['#5A3220', '#1C1A1E'], 'quiet', 1, 'shop', 700, 'Mostly it is something to do while you think.'],
    'holder' => ['mouth', 'Cigarette holder', 'holder', ['#1C1A20', '#E8743A'], 'flash', 2, 'shop', 1300, 'Keeps the smoke, and everybody else, at a distance.'],
    'cane' => ['hand', 'Black cane, silver top', 'cane', ['#1E1C22', '#C6CBD1'], 'smart', 2, 'shop', 6000, 'There is nothing wrong with your leg.'],
    'umbrella' => ['hand', 'Rolled umbrella', 'umbrella', ['#22212A', '#8A5A30'], 'smart', 1, 'shop', 800, 'It will rain. It always does.'],
    'paper' => ['hand', 'Folded newspaper', 'paper', ['#D3CAB6'], 'quiet', 1, 'shop', 20, 'Two holes, eye width apart.'],
    'briefcase' => ['hand', 'Briefcase', 'case', ['#5B3A24', '#C49A3E'], 'smart', 1, 'shop', 2700, 'Sandwiches. You always say sandwiches.'],
    'violin' => ['hand', 'Violin case', 'violin', ['#26232A', '#B98A3A'], 'rough', 3, 'shop', 4400, 'You do not play. People have stopped asking.'],

    // ---- one city's tailor only
    'over_harrow' => ['coat', 'Harrow Cross greatcoat', 'over', ['#4C5246', '#2D322A'], 'rough', 3, 'city:1', 9900, 'Army cloth with the badges picked off. You can see where they were.'],
    'pea_navy' => ['coat', 'Saltgate pea coat', 'pea', ['#26344C', '#C6A24C'], 'rough', 4, 'city:2', 7200, 'Anchors on the buttons. Salt in the seams.'],
    'gown_green' => ['coat', 'Vesper cabaret gown', 'gown', ['#1F5A4C', '#D7B45A'], 'flash', 5, 'city:3', 26000, 'Third act. Blue light. Somebody in the front row starts to cry.'],
    'double_teal' => ['coat', 'Vesper drape suit', 'double', ['#1F4E57', '#74A4A8'], 'flash', 5, 'city:3', 21000, 'A size too large everywhere, on purpose, at a price.'],
    'work_ash' => ['coat', 'Cinderford foundry coat', 'work', ['#4B4744', '#B56A34'], 'rough', 4, 'city:4', 5200, 'It has been on fire, and carried on.'],
    'fur_silver' => ['coat', 'Highmere silver fur', 'fur', ['#A9A8AA', '#6F6E76'], 'flash', 6, 'city:5', 68000, 'The animal was called Consequence.'],
    'linen_white' => ['coat', 'Meridian linen suit', 'suit', ['#D9CDB0'], 'flash', 3, 'city:6', 15500, 'Creased by noon. It is how they tell residents from visitors.'],
    'oilskin' => ['coat', 'Skerrin oilskin', 'trench', ['#B8932F', '#7C621C'], 'rough', 4, 'city:7', 8400, 'Yellow, so that they know where to look for you.'],
    'cassock_coat' => ['coat', 'Saint Orrin long coat', 'band', ['#26232D', '#8C2B35'], 'quiet', 5, 'city:8', 23000, 'Buttons to the throat. People begin confessing.'],
    'boiler_red' => ['coat', 'Slagworth boiler suit', 'boiler', ['#8A3B22', '#D8C79C'], 'rough', 5, 'city:9', 9600, 'Somebody has written CLARENCE on it.'],
    'coat_heather' => ['coat', 'Aldervane tweed', 'suit', ['#6E5F6E'], 'smart', 4, 'city:10', 17500, 'The colour of a hill you are not allowed to walk on.'],
    'cape_black' => ['coat', 'Carrow opera cape', 'cape', ['#232129', '#8E1F2C'], 'flash', 6, 'city:11', 42000, 'It swirls. You practised.'],
    'robe_gold' => ['coat', 'Halcyon silk robe', 'robe', ['#8C6A22', '#1F2A3A'], 'flash', 5, 'city:12', 36000, 'Do not get dressed. Let them come to you.'],
    'band_ivory' => ['coat', 'Quillon ivory coat', 'band', ['#D8CCB0', '#B98A2E'], 'smart', 6, 'city:13', 47000, 'Forty buttons, each one done up by someone else.'],
    'parka_zero' => ['coat', 'Zero Halt fur-collared coat', 'fur', ['#3E4C5C', '#C8BBA0'], 'rough', 6, 'city:14', 52000, 'At Zero Halt you do not own a coat. You belong to it.'],
    'ushanka' => ['hat', 'Zero Halt fur hat', 'fur', ['#5A4636', '#8E7356'], 'rough', 2, 'city:14', 8800, 'The flaps come down when the mercury does.'],
    'topper' => ['hat', 'Carrow top hat', 'topper', ['#24232B', '#4B4754'], 'flash', 4, 'city:11', 12500, 'For the first night, and for being seen on the pavement after it.'],
    'captain' => ['hat', 'Saltgate skipper\'s cap', 'peak', ['#E2DAC8', '#1F2A3E', '#D0A43C'], 'rough', 2, 'city:2', 2900, 'You have been asked twice today when the ferry goes.'],
    'stetson' => ['hat', 'Aldervane drover\'s hat', 'stetson', ['#8A6A45', '#3B2A1C'], 'rough', 2, 'city:10', 5400, ''],

    // ---- never for sale: look_how() says how each is come by
    'gloves_out' => ['coat', 'Racetrack check', 'check', ['#8A7A4C', '#4E3B26'], 'flash', 4, 'count:shop_buy:25', null, 'You can hear it from across the street.'],
    'stripes' => ['coat', 'Prison stripes', 'stripes', ['#D3CBBB', '#2C2A33'], 'rough', 5, 'inside', null, 'They let you keep it. They said it was not worth washing.'],
    'gang_coat' => ['coat', 'The gang\'s colours', 'leather', ['#4B1D22', '#D0A43C'], 'rough', 4, 'gang', null, 'Seven days in and somebody throws it across the room at you. You catch it.'],
    'vault_coat' => ['coat', 'Bank messenger\'s uniform', 'uniform', ['#3A2F56', '#D0A43C'], 'quiet', 5, 'heist', null, 'The real messenger is well, and has had a lovely afternoon.'],
    'bell_hop' => ['coat', 'Porter\'s jacket', 'uniform', ['#8E2530', '#D9B24A'], 'quiet', 4, 'found', null, 'Nobody has ever stopped a porter.'],
    'club_white' => ['coat', 'White dinner jacket', 'dinner', ['#DED5C2', '#C6BAA2'], 'flash', 6, 'count:streak:30', null, 'The house sent it, with a card that said "until next time".'],
    'champion' => ['coat', 'Prizefighter\'s robe', 'robe', ['#7E1E2A', '#D9B24A'], 'rough', 5, 'count:fights_won:25', null, 'Your name is on the back, spelt nearly right.'],
    'boss_fur' => ['coat', 'The black fur', 'fur', ['#2B2931', '#4A4652'], 'flash', 7, 'count:level:25', null, 'It was delivered. There was no bill and no name. You know who it is from.'],
    'season_coat' => ['coat', 'Midnight velvet', 'dinner', ['#2B2350', '#4D3F86'], 'flash', 5, 'season:10', null, 'Ten rungs up the month, and dressed for it.'],
    'season_hat' => ['hat', 'Midnight fedora', 'fedora', ['#2B2350', '#C8A24A'], 'flash', 3, 'season:5', null, ''],
    'crown_paper' => ['hat', 'Paper crown', 'crown', ['#D9A93A', '#A3302F'], 'flash', 1, 'found', null, 'From a cracker. You have kept it far too long to take it off now.'],
    'bishop' => ['hat', 'Somebody else\'s bowler', 'bowler', ['#4A5A3E', '#C08A3A'], 'quiet', 2, 'found', null, 'You left a cloakroom with it. It was nicer than yours.'],
    'feather' => ['hat', 'Beaded band and feather', 'feather', ['#C9A24B', '#2E5C4A'], 'flash', 3, 'count:streak:14', null, 'From the wardrobe of a dancer who retired rich.'],
    'tiara' => ['hat', 'The Harbour tiara', 'tiara', ['#DDE3E8', '#7CB6C9'], 'flash', 6, 'heist', null, 'It was reported missing in all four papers. Wear it anyway.'],
    'driver' => ['hat', 'Chauffeur\'s cap', 'peak', ['#25242C', '#17161B', '#C6CBD1'], 'quiet', 2, 'count:cars_stolen:5', null, ''],
    'miner' => ['hat', 'Tunnel lamp helmet', 'lamp', ['#7C6A3E', '#F2D27A'], 'rough', 3, 'found', null, 'The lamp still works. So, somewhere, does the person who dropped it.'],
    'ring_band' => ['neck', 'A ring on a chain', 'locket', ['#E0B13E'], 'smart', 2, 'marriage', null, 'You wear it there for work.'],
    'ribbon_blue' => ['lapel', 'Blue ribbon medal', 'medal', ['#3B5F9C', '#D9B24A'], 'smart', 2, 'count:missions:10', null, 'For services. The citation does not say which.'],
    'ribbon_red' => ['lapel', 'Red ribbon medal', 'medal', ['#9A2A2C', '#D9B24A'], 'rough', 2, 'count:bosses:1', null, 'There were forty of you. It says "sole".'],
    'badge_tin' => ['lapel', 'Tin sheriff\'s star', 'star', ['#C6CBD1'], 'flash', 1, 'found', null, 'From a cereal packet. It has worked twice.'],
    'pin_page' => ['lapel', 'Society Page pin', 'medal', ['#26252D', '#D9A93A'], 'flash', 3, 'theme', null, 'Only given to people whose picture was printed.'],
    'pocketwatch' => ['lapel', 'The stopped watch', 'fob', ['#B9BEC5'], 'quiet', 2, 'count:heists:1', null, 'It stopped at the minute the vault opened.'],
    'lantern' => ['hand', 'Storm lantern', 'lantern', ['#8A3B22', '#F2C96A'], 'rough', 2, 'count:relics:5', null, ''],
    'bouquet' => ['hand', 'Bouquet', 'bouquet', ['#B3303C', '#E6DCC8'], 'flash', 1, 'marriage', null, 'Slightly thrown.'],
    'ledger' => ['hand', 'The black ledger', 'book', ['#1F1E25', '#A8323A'], 'smart', 3, 'count:cases:5', null, 'Everybody in it knows that they are in it.'],
    'gloves_red' => ['hand', 'Boxing gloves', 'gloves', ['#A3302F', '#E6DCC8'], 'rough', 2, 'count:gym:1000', null, 'Over the shoulder, by the laces.'],
    // ---- the High Street: what people really have on. A few of them hang on the rail by the tailor's door each day
    'hood_grey' => ['coat', 'Grey hoodie', 'hood', ['#767A80', '#E6E2D8'], 'quiet', 1, 'street', 1400, 'The cameras have eleven thousand hours of it and not one face.'],
    'hood_black' => ['coat', 'Black hoodie', 'hood', ['#26262C', '#8E8E96'], 'quiet', 2, 'street', 2200, 'Goes to court with you, if your solicitor does not see it first.'],
    'hood_plum' => ['coat', 'Plum hoodie', 'hood', ['#5E2F4E', '#E9C46A'], 'rough', 1, 'street', 1900, 'Borrowed from somebody who has stopped asking.'],
    'puffer_black' => ['coat', 'Black puffer jacket', 'puffer', ['#23242B', '#5A5E69'], 'rough', 2, 'street', 6200, 'You cannot be searched quickly in it.'],
    'puffer_orange' => ['coat', 'Orange puffer jacket', 'puffer', ['#D2672A', '#2A211C'], 'flash', 3, 'street', 7800, 'Visible from orbit. A strange choice, in this line of work.'],
    'gilet_navy' => ['coat', 'Navy padded gilet', 'gilet', ['#2B3A57', '#C9CED6'], 'smart', 1, 'street', 4200, 'Warm in the middle. Says the word "yield" at parties.'],
    'track_green' => ['coat', 'Green tracksuit top', 'track', ['#1F5A46', '#EFE9DA'], 'rough', 2, 'street', 2600, 'For running. Mostly from.'],
    'track_wine' => ['coat', 'Wine velour tracksuit top', 'track', ['#6B2136', '#D9B24A'], 'flash', 2, 'street', 5400, 'Retirement, as understood by people who will never retire.'],
    'bomber_olive' => ['coat', 'Olive bomber jacket', 'bomber', ['#55593A', '#D2672A'], 'rough', 2, 'street', 4800, 'Orange inside, for when you want to be rescued.'],
    'denim_blue' => ['coat', 'Denim jacket', 'work', ['#4A6C92', '#D9A15B'], 'rough', 1, 'street', 3100, 'Older than two of the people you have worn it to meet.'],
    'hivis' => ['coat', 'High-visibility vest', 'hivis', ['#2E3440', '#D8E03A', '#D9DDE0'], 'quiet', 3, 'street', 900, 'Nobody has ever asked a person in one of these what they are doing.'],
    'tee_white' => ['coat', 'White T-shirt', 'tee', ['#E9E5DB', '#B23A34'], '', 0, 'street', 700, 'The print has washed off. Something about a marathon.'],
    'tee_black' => ['coat', 'Black band T-shirt', 'tee', ['#26252B', '#D9B24A'], 'rough', 1, 'street', 900, 'Go on then, name three of their songs.'],
    'shirt_rovers' => ['coat', 'Harrow Rovers shirt', 'kit', ['#7A2230', '#E8C65A'], 'rough', 2, 'street', 2400, 'They have not won since the lights went in. You wear it anyway. That is the whole of it.'],
    'cap_ball' => ['hat', 'Black baseball cap', 'ballcap', ['#24242A', '#C9A24B'], 'quiet', 1, 'street', 800, 'Pulled low, it is worth two false moustaches.'],
    'cap_red' => ['hat', 'Red baseball cap', 'ballcap', ['#A3302F', '#EFE6D0'], 'rough', 1, 'street', 800, 'Free with four tyres.'],
    'bucket_sand' => ['hat', 'Sand bucket hat', 'bucket', ['#BBA77F', '#7E6A45'], 'rough', 1, 'street', 1100, 'It hides the top half of an expression. Usually the honest half.'],
    'phones_white' => ['hat', 'Big white headphones', 'phones', ['#E6E2D8', '#A7A39A'], 'flash', 1, 'street', 6800, 'Nothing is playing. It saves a great deal of conversation.'],
    'hood_up' => ['hat', 'A hood, up', 'hoodup', ['#2B2B32', '#17171B'], 'quiet', 3, 'street', 1600, 'It is not raining. Everybody knows it is not raining.'],
    'jeans_blue' => ['legs', 'Blue jeans', 'jeans', ['#3D5C80', '#D9A15B'], '', 0, 'street', 1500, ''],
    'skinny_black' => ['legs', 'Black skinny jeans', 'skinny', ['#1F1F25'], 'rough', 1, 'street', 1700, 'You will not be climbing anything.'],
    'joggers_grey' => ['legs', 'Grey joggers', 'joggers', ['#777B82', '#E6E2D8'], 'rough', 1, 'street', 1100, 'Nobody has ever jogged in them.'],
    'cargo_olive' => ['legs', 'Olive cargo trousers', 'cargo', ['#565A40'], 'quiet', 1, 'street', 1900, 'Nine pockets. You will lose your keys in eight of them.'],
    'trainers_white' => ['shoes', 'White trainers', 'trainers', ['#E8E4DA', '#9A2A2C'], 'flash', 1, 'street', 3400, 'White for one afternoon.'],
    'trainers_black' => ['shoes', 'Black trainers', 'trainers', ['#26262C', '#D8D4CA'], 'quiet', 1, 'street', 2900, 'No squeak. You pay for the no squeak.'],
    'sliders' => ['shoes', 'Sliders, and socks', 'sliders', ['#2B3A57', '#E6E2D8'], 'rough', 1, 'street', 400, 'You are not planning to run today. It shows.'],
    'buds_white' => ['ears', 'Wireless earphones', 'buds', ['#ECE8DE'], '', 0, 'street', 3200, 'The left one is on a night bus somewhere.'],
    'lanyard' => ['neck', 'A lanyard with a pass', 'lanyard', ['#2F6A8C', '#ECE8DE'], 'quiet', 2, 'street', 600, 'The photograph is of a man called Neil. Nobody has ever looked.'],
    'slingbag' => ['neck', 'Cross-body bag', 'sling', ['#8A4B2C', '#2A211C'], 'rough', 1, 'street', 2300, 'Holds a phone, a charger, and whatever you say it holds.'],
    'vape' => ['mouth', 'A vape', 'vape', ['#6FA8B8', '#E8E0CF'], 'flash', 1, 'street', 500, 'Smells of a fruit that was never picked.'],
    'phone' => ['hand', 'A cracked phone', 'mobile', ['#17181D', '#7FB4C9'], '', 0, 'street', 2600, 'Eleven missed calls. Ten of them are your mother.'],
    'coffee' => ['hand', 'A coffee to go', 'coffee', ['#E6E0D2', '#7A5638'], 'smart', 1, 'street', 300, 'They wrote your name on it. It is not your name.'],
    'tote' => ['hand', 'A canvas tote', 'tote', ['#D3C7A8', '#2F5A43'], 'quiet', 1, 'street', 350, 'From a bookshop that shut. There is no book in it.'],
    'board' => ['hand', 'A skateboard', 'board', ['#7A3F5B', '#D9A15B'], 'rough', 1, 'street', 2100, 'You carry it more than it carries you.'],
];

/** One piece by its key, or null: ['key', 'slot', 'name', 'style', 'col', 'air', 'points', 'from', 'price', 'words']. */
function clothes_piece(string $key): ?array
{
    $c = MCC_CLOTHES[$key] ?? null;
    return $c === null ? null : ['key' => $key, 'slot' => $c[0], 'name' => $c[1], 'style' => $c[2], 'col' => $c[3] + [1 => $c[3][0], 2 => $c[3][0]], 'air' => $c[4], 'points' => $c[5], 'from' => $c[6], 'price' => $c[7], 'words' => $c[8]];
}

/**
 * A hat on a head 80 wide to each side of 240. ['front', 'back' (behind the head), 'hides' (all the hair and the ears),
 * 'shadow' (how far down the face its brim throws a shadow, 0 for none), 'line' (hair above this is under the hat)].
 */
function hat_draw(string $style, array $col, string $u): array
{
    [$c, $b] = $col;
    $d = px_mix($c, MCC_INK, .5);
    $l = px_mix($c, '#FFE9C4', .2);
    $bd = px_mix($b, MCC_INK, .45);
    $r = ['front' => '', 'back' => '', 'hides' => false, 'shadow' => 0, 'line' => 158];
    $turn = fn (float $deg, string $svg): string => "<g transform='rotate({$deg} 240 160)'>{$svg}</g>";
    switch ($style) {
        case 'fedora':
        case 'stetson':
        case 'homburg':
        case 'porkpie':
            $crown = ['fedora' => 'M165 158C158 104 168 58 190 48C208 40 222 58 240 60C260 58 280 40 298 50C320 64 322 112 317 158z', 'stetson' => 'M168 158C166 96 176 44 200 36C216 32 226 52 240 54C254 52 266 32 282 36C306 46 314 98 313 158z',
                'homburg' => 'M166 158C160 100 172 50 198 44C216 40 226 56 240 56C254 56 268 40 286 44C310 52 320 104 315 158z', 'porkpie' => 'M168 158C164 116 166 82 178 76C214 66 268 66 302 76C314 84 317 118 313 158z'][$style];
            $half = ['fedora' => 'M262 58C278 50 288 44 298 50C320 64 322 112 317 158L268 150C276 118 274 88 262 58z', 'stetson' => 'M256 50C264 40 272 33 282 36C306 46 314 98 313 158L268 150C274 116 272 82 256 50z', 'homburg' => 'M258 54C268 44 276 42 286 44C310 52 320 104 315 158L268 150C276 116 272 82 258 54z', 'porkpie' => 'M264 70C282 70 296 73 302 76C314 84 317 118 313 158L268 150C274 122 272 94 264 70z'][$style];
            $brim = ['fedora' => ['M96 178C112 150 176 138 240 138C304 138 370 146 386 172C366 186 318 174 240 172C166 172 122 194 96 178z', 'M250 172C318 174 366 186 386 172C376 156 346 148 310 143C300 156 276 166 250 172z'],
                'stetson' => ['M78 142C96 148 128 142 158 140C206 134 274 134 322 140C352 142 384 148 402 142C392 176 330 176 240 172C150 176 88 176 78 142z', 'M250 172C330 176 392 176 402 142C384 148 352 142 322 140C304 156 280 166 250 172z'],
                'homburg' => ['M116 156C112 146 124 142 132 150C170 140 310 140 348 150C356 142 368 146 364 156C356 178 300 172 240 171C180 172 124 178 116 156z', 'M250 171C300 172 356 178 364 156C368 146 356 142 348 150C338 147 326 145 314 144C300 158 276 167 250 171z'],
                'porkpie' => ['M124 166C136 146 186 142 240 142C294 142 344 146 356 166C340 178 300 171 240 170C180 171 140 178 124 166z', 'M250 170C300 171 340 178 356 166C350 154 334 148 312 145C298 158 276 166 250 170z']][$style];
            $band = 'M164 152C163 142 163 134 164 124C212 112 270 112 317 124C318 134 318 144 317 153C268 138 212 138 164 152z';
            $o = px_path($crown, $c) . px_path($half, $d) . px_line($style === 'porkpie' ? 'M186 92Q240 82 294 92' : 'M222 56Q236 84 232 108', $d, $style === 'porkpie' ? 6 : 9, $style === 'porkpie' ? '' : "opacity='.8'") . px_line('M180 104Q182 74 194 62', $l, 6)
                . px_path($band, $b) . px_path('M270 116C288 117 304 120 317 124C318 134 318 144 317 153C302 147 286 143 270 141z', $bd) . px_path($brim[0], $c) . px_path($brim[1], $d)
                . px_line(['fedora' => 'M104 174C124 154 170 146 214 144', 'stetson' => 'M88 150C108 156 134 150 160 147C178 145 196 143 212 143', 'homburg' => 'M122 156Q124 150 134 156C158 148 188 146 214 146', 'porkpie' => 'M132 164C146 152 182 148 214 147'][$style], $l, 5);
            return ['front' => $turn($style === 'fedora' ? -5 : ($style === 'stetson' ? -2 : -3), $o), 'shadow' => $style === 'homburg' || $style === 'porkpie' ? 196 : 206] + $r;
        case 'bowler':
            return ['front' => $turn(-3, px_path('M166 160C158 86 190 46 240 46C290 46 322 86 314 160z', $c) . px_path('M262 49C300 60 320 100 314 160L268 150C280 112 278 76 262 49z', $d) . px_line('M182 118Q184 78 212 62', $l, 9) . px_path('M165 154C163 144 164 138 164 130C212 118 270 118 316 130L315 155C268 140 212 140 165 154z', $b)
                . px_path('M120 158C116 146 126 142 136 152C176 142 304 142 344 152C354 142 364 146 360 158C348 178 300 171 240 170C180 171 132 178 120 158z', $c) . px_path('M250 170C300 171 348 178 360 158C364 146 354 142 344 152C334 149 324 147 312 146C298 160 276 167 250 170z', $d) . px_line('M128 158C150 148 184 146 212 146', $l, 5)), 'shadow' => 196] + $r;
        case 'topper':
            return ['front' => $turn(-3, px_path('M170 158C176 100 166 40 160 8C200 -4 280 -4 320 8C314 40 304 100 310 158z', $c) . px_path('M270 -1C290 1 308 4 320 8C314 40 304 100 310 158L268 150C276 100 276 40 270 -1z', $d) . px_path('M196 150C200 100 194 50 188 4L204 1C212 50 216 100 212 148z', $l, "opacity='.7'") . px_path('M170 154L172 122C214 112 266 112 308 122L310 155C268 140 212 140 170 154z', $b)
                . px_path('M116 158C112 144 124 142 134 152C176 142 304 142 346 152C356 142 368 144 364 158C352 178 300 171 240 170C180 171 128 178 116 158z', $c) . px_path('M250 170C300 171 352 178 364 158C368 144 356 142 346 152C336 149 324 147 312 146C298 160 276 167 250 170z', $d) . px_line('M124 158C148 148 184 146 212 146', $l, 5)), 'shadow' => 198] + $r;
        case 'boater':
            return ['front' => $turn(-6, px_path('M170 156L172 92C214 84 268 84 310 92L312 156z', $c) . px_path('M272 86C286 87 298 89 310 92L312 156L270 150z', $d) . px_path('M170 150L171 118C214 108 268 108 311 118L312 150C268 138 212 138 170 150z', $b) . px_path('M112 164C120 146 180 142 240 142C300 142 362 146 370 164C340 174 300 170 240 169C180 170 142 174 112 164z', $c) . px_path('M250 169C300 170 340 174 370 164C366 154 344 148 314 145C300 158 276 166 250 169z', $d) . px_line('M182 100Q210 95 236 95M120 162Q150 151 210 149', $l, 5)), 'shadow' => 202] + $r;
        case 'cap':
            return ['front' => px_path('M158 176C142 142 152 100 200 88C256 74 318 88 330 130C334 150 330 166 322 174C274 150 210 150 158 176z', $c) . px_path('M276 84C308 92 330 108 330 130C334 150 330 166 322 174C308 166 292 161 276 158C288 132 288 108 276 84z', $d) . px_line('M172 128Q186 104 226 98M200 88Q196 118 178 152M252 82Q262 112 258 146', $l, 4, "opacity='.7'")
                . px_path('M152 176C180 146 268 140 316 168C312 184 288 178 240 178C196 178 168 192 152 176z', $b) . px_path('M262 178C290 178 312 184 316 168C302 160 286 155 270 152C274 162 270 172 262 178z', px_mix($b, MCC_INK, .5)) . px_line('M160 174Q196 154 244 156', $l, 4), 'shadow' => 200] + $r;
        case 'baker':
            return ['front' => px_path('M154 168C122 158 118 104 160 82C200 56 284 56 322 84C362 108 356 160 326 170C274 148 208 148 154 168z', $c) . px_path('M284 64C300 68 312 76 322 84C362 108 356 160 326 170C312 164 298 160 284 157C300 128 300 96 284 64z', $d) . px_line('M240 60C214 82 196 112 190 154M240 60C244 90 244 120 242 150M240 60C270 84 288 116 294 156M150 104Q168 84 200 74', $l, 4, "opacity='.6'") . "<circle cx='240' cy='60' r='8' fill='{$l}'/>"
                . px_path('M160 172C190 146 280 146 316 170C308 186 284 178 240 178C196 178 172 188 160 172z', $b) . px_path('M262 178C290 179 308 184 316 170C304 162 290 156 274 154C276 164 270 172 262 178z', px_mix($b, MCC_INK, .5)), 'shadow' => 200] + $r;
        case 'beret':
            return ['front' => px_path('M156 172C120 164 116 122 156 100C206 66 306 70 344 106C368 134 346 160 322 168C272 146 206 148 156 172z', $c) . px_path('M296 78C318 84 334 94 344 106C368 134 346 160 322 168C306 160 290 156 274 154C300 134 306 104 296 78z', $d) . px_line('M154 130Q170 104 214 96', $l, 8) . px_line('M246 80l4-18', $c, 7) . px_path('M156 172C206 146 272 146 322 168L321 178C272 156 208 156 158 182z', $d), 'shadow' => 0, 'line' => 162] + $r;
        case 'cloche':
            return ['front' => px_path('M150 204C142 104 176 56 240 56C304 56 338 104 330 200C336 208 330 214 322 208C296 184 268 176 240 178C206 180 184 190 164 214C152 220 144 212 150 204z', $c) . px_path('M264 59C312 70 336 118 330 200C336 208 330 214 322 208C304 192 286 182 268 179C288 140 286 92 264 59z', $d) . px_line('M172 128Q180 86 214 72', $l, 9)
                . px_path('M151 170C178 142 294 134 331 160L331 182C296 160 186 164 150 194z', $b) . px_path('M276 144C298 146 318 151 331 160L331 182C314 172 294 167 274 166z', $bd) . px_path('M160 150q18-20 34-4 16-10 20 8-6 18-24 14-12 10-22 0-12-4-8-18z', px_mix($b, '#FFFFFF', .2)), 'shadow' => 204, 'line' => 176] + $r;
        case 'picture':
            return ['front' => $turn(-9, px_path('M172 150C166 96 190 64 240 62C290 62 314 96 308 150z', $c) . px_path('M262 64C296 74 312 106 308 150L268 146C276 118 274 88 262 64z', $d) . px_path('M170 146C169 136 169 130 170 122C212 110 268 110 309 122L309 146C268 134 212 134 170 146z', $b) . px_path('M44 176C60 132 160 128 240 130C320 130 420 136 438 172C410 200 330 176 240 172C150 172 76 206 44 176z', $c) . px_path('M250 172C334 178 410 200 438 172C430 154 396 144 350 138C336 154 296 166 250 172z', $d) . px_line('M58 172C84 148 150 142 214 140', $l, 6)
                . px_path('M296 134q6-24 26-18 18-8 20 12 12 14-6 20-10 12-22 2-18 0-18-16z', $b)), 'shadow' => 210] + $r;
        case 'pillbox':
            return ['front' => $turn(-7, px_path('M176 134C174 112 174 98 178 88C214 76 266 76 302 88C306 98 306 114 304 134C264 122 216 122 176 134z', $c) . px_path('M268 80C282 82 294 85 302 88C306 98 306 114 304 134C292 130 280 128 268 127z', $d) . px_line('M186 98Q212 90 238 89', $l, 5) . px_path('M288 92q10-18 24-6 16 2 10 18-4 16-20 10-18-4-14-22z', $b)) . "<g fill='none' stroke='#0E0C10' stroke-width='1.8' opacity='.62'><path d='M160 130Q240 104 322 118L332 244Q240 276 150 250z' stroke-width='3'/><path d='M166 150L320 260M160 190L270 264M160 230L210 264M190 124L330 222M230 116L328 182M280 114L326 146M190 264L324 150M150 250L300 114M158 206L250 114M164 160L204 122M240 266L328 190M290 262L330 226'/></g>", 'line' => 118] + $r;
        case 'watch':
            return ['front' => px_path('M160 158C150 92 186 60 240 60C294 60 330 92 320 158z', $c) . px_path('M264 63C308 74 326 110 320 158L270 152C284 122 280 90 264 63z', $d) . px_line('M182 128Q184 90 206 76M212 128Q212 92 226 72M244 128Q246 96 244 72', $l, 5, "opacity='.7'") . px_path('M154 178C152 160 154 148 158 138C208 122 272 122 322 138C326 148 328 160 326 178C272 160 208 160 154 178z', $l) . px_path('M272 128C292 130 308 133 322 138C326 148 328 160 326 178C308 172 290 168 272 166z', $d) . px_line('M176 134v36M198 129v34M220 127v33M242 126v33', $c, 5), 'line' => 164] + $r;
        case 'peak':
            $m = $col[2];
            return ['front' => $turn(-3, px_path('M140 104C156 66 324 66 342 104C346 124 326 136 316 142L164 142C154 136 136 124 140 104z', $c) . px_path('M286 78C314 82 336 92 342 104C346 124 326 136 316 142L274 142C292 122 294 98 286 78z', $d) . px_path('M160 138C206 124 274 124 320 138L320 164C274 148 206 148 160 164z', $b) . px_path('M156 172C186 144 292 142 324 168C318 188 288 178 240 178C192 178 166 190 156 172z', '#141318') . px_line('M172 168Q200 156 246 156', '#6E6B75', 5) . px_line('M164 150Q240 134 316 150', $m, 4) . "<circle cx='240' cy='118' r='14' fill='{$m}'/><circle cx='240' cy='118' r='6' fill='{$bd}'/>" . px_line('M156 104Q176 84 214 80', $l, 6)), 'shadow' => 200] + $r;
        case 'lamp':
            return ['front' => px_path('M154 166C150 96 188 62 240 62C292 62 330 96 326 166z', $c) . px_path('M262 64C306 76 330 112 326 166L272 158C284 126 280 92 262 64z', $d) . px_line('M174 126Q180 90 208 78M240 64v92', $l, 6) . px_path('M136 170C152 150 328 150 344 170C324 182 156 182 136 170z', $d) . "<circle cx='240' cy='112' r='26' fill='#2A2626'/><circle cx='240' cy='112' r='18' fill='{$b}'/><circle cx='236' cy='108' r='8' fill='#FFF6DC'/>", 'shadow' => 192] + $r;
        case 'kerchief':
            return ['back' => px_path('M140 170C128 240 138 300 168 330L312 330C342 300 352 240 340 170z', $d), 'front' => px_path('M240 66C168 66 138 120 142 190C140 250 156 300 190 340L206 352C176 300 164 240 172 190C180 158 204 144 240 142C276 144 300 158 308 190C316 240 304 300 274 352L290 340C324 300 340 250 338 190C342 120 312 66 240 66z', $c) . px_path('M264 69C318 82 342 130 338 190C340 250 324 300 290 340L274 352C304 300 316 240 308 190C302 164 288 152 270 146C284 118 280 92 264 69z', $d) . px_line('M160 180Q160 112 208 86M156 230Q158 270 174 302', $l, 6) . px_path('M206 348Q240 364 274 348L300 392L262 372L240 366L218 372L180 392z', $c) . "<circle cx='240' cy='360' r='13' fill='{$d}'/>", 'hides' => true, 'line' => 150] + $r;
        case 'hijab':
            return ['back' => px_path('M132 200C120 290 140 380 120 440L360 440C340 380 360 290 348 200z', $d), 'front' => px_path('M240 60C158 60 128 128 136 208C130 280 146 340 178 372C206 400 274 400 302 372C334 340 350 280 344 208C352 128 322 60 240 60zM240 130C288 130 312 160 314 210C316 270 296 340 240 354C184 340 164 270 166 210C168 160 192 130 240 130z', $c, "fill-rule='evenodd'") . px_path('M266 63C326 78 350 136 344 208C350 280 334 340 302 372C288 386 268 392 248 392L246 353C296 338 316 270 314 210C312 170 296 144 270 134C284 110 280 84 266 63z', $d) . px_line('M156 196Q152 122 206 84M152 250Q156 310 186 348M176 372Q214 392 250 376M190 124Q214 112 240 112', $l, 6)
                . px_path('M178 372C206 400 274 400 302 372L330 440L150 440z', $c) . px_path('M262 392C278 390 292 382 302 372L330 440L268 440z', $d) . px_line('M190 392Q214 420 206 440', $l, 5), 'hides' => true] + $r;
        case 'turban':
            return ['front' => px_path('M156 188C130 150 140 82 200 56C250 36 320 54 338 108C346 142 336 172 324 188C306 160 276 146 246 136C214 144 176 160 156 188z', $c) . px_path('M284 54C312 64 332 84 338 108C346 142 336 172 324 188C312 170 296 158 278 149C304 122 306 84 284 54z', $d) . px_line('M246 136C210 128 170 112 158 88M246 136C222 110 196 86 180 68M246 136C254 104 272 74 296 60M246 136C280 122 316 112 336 106M160 172C180 150 214 136 246 130', $l, 5), 'line' => 170] + $r;
        case 'kippah':
            return ['front' => px_path('M190 98C196 72 284 72 290 98C268 88 212 88 190 98z', $c) . px_line('M192 97C212 88 268 88 288 97', $b, 4), 'line' => 0] + $r;
        case 'fur':
            $f = 'M150 176L142 150L152 146L140 118L156 114L150 86L172 88L176 66L198 74L212 54L230 68L248 50L262 68L284 56L290 76L312 72L312 92L334 94L326 116L342 124L330 146L340 158L330 178';
            return ['front' => px_path($f . 'C276 152 206 152 150 176z', $c) . px_path('M262 68L284 56L290 76L312 72L312 92L334 94L326 116L342 124L330 146L340 158L330 178C312 168 292 163 272 161C290 130 286 96 262 68z', $d) . px_path('M146 184L150 142C200 122 280 122 330 142L334 184C280 156 200 156 146 184z', $b) . px_path('M276 128C298 131 316 136 330 142L334 184C316 174 296 168 274 166z', $bd) . px_path('M148 170C128 200 130 250 150 278C168 262 172 220 168 180z', $b) . px_path('M332 170C352 200 350 250 330 278C312 262 308 220 312 180z', $bd) . px_line('M172 108Q184 90 204 84', $l, 6), 'shadow' => 190, 'line' => 170] + $r;
        case 'crown':
            return ['front' => $turn(-7, px_path('M168 146L156 66L194 104L214 54L240 98L268 54L288 104L324 66L312 146C268 134 212 134 168 146z', $c) . px_path('M268 54L288 104L324 66L312 146C300 142 286 139 270 138z', $d) . px_path('M168 146L166 130C212 118 268 118 314 130L312 146C268 134 212 134 168 146z', $b) . "<g fill='{$b}'><circle cx='214' cy='92' r='6'/><circle cx='268' cy='92' r='6'/></g>"), 'line' => 126] + $r;
        case 'tiara':
            return ['front' => px_path('M166 150C176 128 190 116 204 110L212 88L222 104L240 66L258 104L268 88L276 110C290 116 304 128 314 150C292 130 266 122 240 122C214 122 188 130 166 150z', $c) . px_path('M258 104L268 88L276 110C290 116 304 128 314 150C300 137 284 129 266 125z', px_mix($c, MCC_INK, .35)) . "<g fill='{$b}'><path d='M240 82l8 14-8 12-8-12z'/><circle cx='212' cy='110' r='5.500'/><circle cx='268' cy='110' r='5.500'/><circle cx='190' cy='124' r='4.500'/><circle cx='290' cy='124' r='4.500'/></g>" . px_line('M240 86v10', '#FFF', 3), 'line' => 0] + $r;
        case 'feather':
            return ['front' => px_path('M158 166C186 138 294 138 322 166L322 184C294 158 186 158 158 184z', $c) . px_path('M272 145C294 148 312 156 322 166L322 184C308 172 290 164 270 161z', px_mix($c, MCC_INK, .45)) . "<g fill='#FFF4D2'><circle cx='180' cy='164' r='4'/><circle cx='198' cy='157' r='4'/><circle cx='218' cy='153' r='4'/><circle cx='240' cy='152' r='4'/></g>" . px_path('M296 154C290 100 306 40 356 10C366 60 350 120 306 160z', $b) . px_path('M320 120C330 80 344 44 356 10C366 60 350 120 306 160z', px_mix($b, MCC_INK, .4)) . px_line('M300 156Q318 90 352 20', px_mix($b, '#FFFFFF', .4), 3) . "<circle cx='300' cy='158' r='12' fill='{$c}'/>", 'line' => 0] + $r;
        case 'ballcap':
            return ['front' => $turn(-3, px_path('M160 164C150 92 188 54 240 54C292 54 330 92 320 164C276 144 206 144 160 164z', $c) . px_path('M264 57C310 68 330 110 320 164C302 156 284 151 268 149C286 118 284 84 264 57z', $d) . px_line('M240 54C226 82 220 112 222 146M182 120Q188 84 216 70', $l, 4, "opacity='.7'") . "<circle cx='240' cy='54' r='7' fill='{$d}'/>"
                . px_path('M214 96h42l6 14-6 18h-42l-6-18z', $b) . px_path('M222 120l8-14 7 9 6-5 6 10z', $c) . px_path('M148 166C164 142 316 142 334 164C350 188 320 204 306 194C268 178 212 178 176 196C158 206 134 190 148 166z', $c) . px_path('M262 148C298 149 326 153 334 164C350 188 320 204 306 194C292 188 280 184 268 183C284 172 280 158 262 148z', $d) . px_line('M156 170Q178 154 226 152', $l, 4)), 'shadow' => 212] + $r;
        case 'bucket':
            return ['front' => $turn(-2, px_path('M170 140C166 88 182 64 206 62L276 62C300 66 314 90 310 140z', $c) . px_path('M264 62L276 62C300 66 314 90 310 140L268 134C278 108 276 82 264 62z', $d) . px_path('M172 122C214 112 266 112 308 122L352 184C340 200 318 184 240 180C162 184 140 200 128 184z', $c) . px_path('M262 115C280 116 296 119 308 122L352 184C340 200 318 188 280 183C282 156 276 132 262 115z', $d)
                . px_line('M170 128Q240 112 310 128', $b, 6) . px_line('M156 152Q240 134 324 152M144 168Q240 150 336 168', $d, 2.5, "opacity='.7'") . px_line('M182 104Q184 76 206 70', $l, 5)), 'shadow' => 206] + $r;
        case 'phones':
            return ['front' => px_line('M146 226C136 100 178 52 240 52C302 52 344 100 334 226', '#0E0C10', 23) . px_line('M146 226C136 100 178 52 240 52', $c, 16) . px_line('M240 52C302 52 344 100 334 226', $d, 16) . px_line('M152 180C148 106 184 62 232 60', $l, 4)
                . "<rect x='124' y='206' width='34' height='74' rx='15' fill='{$c}'/><rect x='148' y='210' width='16' height='66' rx='8' fill='{$b}'/><rect x='322' y='206' width='34' height='74' rx='15' fill='{$d}'/><rect x='316' y='210' width='16' height='66' rx='8' fill='{$bd}'/>", 'line' => 0] + $r;
        case 'hoodup':
            return ['back' => px_path('M126 220C120 300 118 360 150 396L330 396C362 360 360 300 354 220z', $d), 'front' => px_path('M242 34C150 34 112 118 124 214C116 292 126 350 152 392C190 420 290 420 328 392C354 350 364 292 356 214C368 118 330 34 242 34zM240 112C294 112 322 152 322 214C322 282 298 350 240 366C182 350 158 282 158 214C158 152 186 112 240 112z', $c, "fill-rule='evenodd'")
                . px_path('M268 38C336 56 366 126 356 214C364 292 354 350 328 392C306 407 278 413 250 413L246 365C298 350 322 282 322 214C322 160 300 122 260 114C286 92 288 62 268 38z', $d) . px_line('M242 34C214 60 208 84 214 110M144 200C138 126 162 72 204 54', $l, 6) . px_line('M158 226C162 286 182 336 226 358', $b, 7) . px_line('M206 392L200 440M274 392L282 440', '#D8D4CA', 5), 'hides' => true, 'shadow' => 210, 'line' => 176] + $r;
    }
    return ['line' => 0] + $r;
}

/** Earrings, hung from ears at the edge of a face $w wide. The far one is in shadow. */
function ears_draw(string $style, array $col, float $w): string
{
    [$c, $b] = $col;
    $x = 240 - $w - 5;
    $y = 240 + $w + 5;
    $d = px_mix($c, MCC_INK, .4);
    return match ($style) {
        'studs' => "<circle cx='{$x}' cy='255' r='7' fill='{$c}'/><circle cx='{$y}' cy='255' r='7' fill='{$d}'/><circle cx='" . ($x - 2) . "' cy='253' r='2.2' fill='#FFF'/>",
        'hoops' => "<g fill='none' stroke-width='6'><circle cx='" . ($x - 1) . "' cy='272' r='17' stroke='{$c}'/><circle cx='" . ($y + 1) . "' cy='272' r='17' stroke='{$d}'/></g>",
        'buds' => px_line("M{$x} 254V280", $c, 9) . "<circle cx='" . ($x + 3) . "' cy='252' r='9' fill='{$c}'/>" . px_line("M{$y} 254V280", $d, 9) . "<circle cx='" . ($y - 3) . "' cy='252' r='9' fill='{$d}'/>",
        'drops' => "<circle cx='{$x}' cy='254' r='5' fill='{$b}'/><circle cx='{$y}' cy='254' r='5' fill='" . px_mix($b, MCC_INK, .4) . "'/>" . px_path("M{$x} 260l10 26-10 14-10-14z", $c) . px_path("M{$y} 260l10 26-10 14-10-14z", $d) . px_path("M{$x} 264l-5 20 5 8z", '#FFF', "opacity='.45'"),
        default => '',
    };
}

/** Something between the lips. */
function mouth_draw(string $style, array $col): string
{
    [$c, $b] = $col;
    $smoke = px_line('M322 300C340 280 316 262 336 240C352 222 330 206 344 184', '#E9E4DA', 5, "opacity='.4'");
    return match ($style) {
        'cigarette' => px_line('M258 312L314 322', '#0E0C10', 13) . px_line('M258 312L310 321.500', $c, 9) . px_line('M313 322L318 323', $b, 9) . $smoke,
        'cigar' => px_line('M256 312L330 326', '#0E0C10', 23) . px_line('M256 312L326 325', $c, 18) . px_line('M276 316L282 317', $b, 18) . px_line('M328 326L332 327', '#C9C2B6', 18) . px_line('M336 316C352 296 328 278 346 254C360 236 344 220 354 200', '#E9E4DA', 7, "opacity='.4'"),
        'pipe' => px_line('M252 312Q290 330 304 344', '#0E0C10', 13) . px_line('M252 312Q290 330 304 344', $b, 8) . px_path('M292 322L330 318Q336 366 312 370Q288 368 292 322z', $c) . px_path('M316 320L330 318Q336 366 312 370Q322 348 316 320z', px_mix($c, MCC_INK, .5)) . px_line('M312 312C328 292 304 276 320 252', '#E9E4DA', 6, "opacity='.35'"),
        'holder' => px_line('M254 311L330 300', $c, 8) . px_line('M330 300L364 295', '#E8E0CF', 9) . px_line('M364 295L369 294', $b, 9) . px_line('M372 286C388 264 364 248 382 224C396 204 376 190 388 168', '#E9E4DA', 5, "opacity='.4'"),
        'vape' => px_line('M256 312L312 322', '#0E0C10', 19) . px_line('M258 312L266 313.500', $b, 11) . px_line('M270 314L310 321', $c, 14) . px_line('M304 320L306 320.500', '#FFF3CF', 8) . "<g fill='#DCE6E8' opacity='.34'><circle cx='346' cy='296' r='25'/><circle cx='378' cy='270' r='33'/><circle cx='352' cy='248' r='26'/><circle cx='394' cy='226' r='24'/><circle cx='362' cy='206' r='19'/></g>",
        'pick' => px_line('M256 311L300 300', '#0E0C10', 7) . px_line('M256 311L299 300.500', $c, 4),
        default => '',
    };
}

/** What is worn under a jacket, seen in the V of it. $n is half the neck. */
function shirt_draw(?array $piece, int $n, string $skin, string $shade): string
{
    $style = $piece['style'] ?? 'tie';
    [$c, $b, $s] = $piece['col'] ?? ['#E4DCCB', '#1F1E24', '#1F1E24'];
    $d = px_mix($c, MCC_INK, .42);
    $v = px_at('ML' . ($n + 10) . ' 366LL' . ($n + 34) . ' 500LR' . ($n + 34) . ' 500LR' . ($n + 10) . ' 366Q240 ' . (394 + $n * .1) . ' L' . ($n + 10) . ' 366Z');
    $half = px_at('M 246 386Q' . (240 + $n * .7) . ' 384 R' . ($n + 10) . ' 366LR' . ($n + 34) . ' 500L 246 500Z');
    $wing = fn (string $f, string $g): string => px_path(px_at('ML' . ($n + 6) . ' 352LL' . ($n + 16) . ' 378LL26 420L 240 392Q' . (240 - $n * .8) . ' 384 L' . ($n + 6) . ' 352Z'), $f) . px_path(px_at('MR' . ($n + 6) . ' 352LR' . ($n + 16) . ' 378LR26 420L 240 392Q' . (240 + $n * .8) . ' 384 R' . ($n + 6) . ' 352Z'), $g);
    $tie = fn (): string => px_path('M226 394L254 394L260 416L247 424L262 500L218 500L233 424L220 416z', $b) . px_path('M242 394L254 394L260 416L247 424L262 500L242 500z', px_mix($b, MCC_INK, .45)) . px_line('M221 416Q240 428 259 416', px_mix($b, MCC_INK, .6), 4);
    return match ($style) {
        'open' => px_path($v, $c) . px_path($half, $d) . px_path(px_at('ML' . ($n + 4) . ' 366L 240 470LR' . ($n + 4) . ' 366Q240 396 L' . ($n + 4) . ' 366Z'), $skin) . px_path(px_at('MR' . ($n + 4) . ' 366L 240 470L 238 388Q' . (240 + $n * .7) . ' 384 R' . ($n + 4) . ' 366Z'), $shade) . px_line('M226 398L240 408', $shade, 4) . $wing($c, $d),
        'bow' => px_path($v, $c) . px_path($half, $d) . $wing($c, $d) . px_line('M240 424V480', px_mix($c, MCC_INK, .25), 3) . "<g fill='#17151B'><circle cx='240' cy='438' r='4'/><circle cx='240' cy='464' r='4'/></g>" . px_path('M240 404L198 384Q190 406 198 428z', $b) . px_path('M240 404L282 384Q290 406 282 428z', px_mix($b, MCC_INK, .4)) . "<rect x='230' y='395' width='20' height='19' rx='5' fill='" . px_mix($b, '#FFFFFF', .14) . "'/>",
        'silk' => px_path($v, px_mix($c, '#FFFFFF', .1)) . px_path($half, $d) . px_path(px_at('ML' . ($n + 10) . ' 354Q240 400 R' . ($n + 10) . ' 354LR' . ($n + 12) . ' 384Q280 414 262 420L 274 500L 206 500L 218 420Q200 414 L' . ($n + 12) . ' 384Z'), $c) . px_path(px_at('M 244 388Q' . (240 + $n * .8) . ' 380 R' . ($n + 10) . ' 354LR' . ($n + 12) . ' 384Q280 414 262 420L 274 500L 246 500Z'), $d) . px_line('M226 414Q240 424 254 414M230 428L224 486', $d, 4),
        'under' => px_path($v, $skin) . px_path($half, $shade) . px_path(px_at('ML' . ($n + 24) . ' 400L 214 440Q240 456 266 440LR' . ($n + 24) . ' 400LR60 500LL60 500Z'), $c) . px_path(px_at('M 246 452Q258 448 266 440LR' . ($n + 24) . ' 400LR60 500L 246 500Z'), $d),
        'band' => px_path($v, $c) . px_path($half, $d) . px_path(px_at('ML' . ($n + 6) . ' 356Q240 394 R' . ($n + 6) . ' 356LR' . ($n + 8) . ' 374Q240 412 L' . ($n + 8) . ' 374Z'), px_mix($c, '#FFFFFF', .12)) . px_line('M240 402V500', $d, 3) . "<g fill='{$d}'><circle cx='234' cy='424' r='4'/><circle cx='234' cy='456' r='4'/></g>",
        'striped' => px_path($v, $c) . px_line('M204 380V500M216 388V500M264 388V500M276 380V500M190 372V500M290 372V500', $s, 4) . px_path($half, MCC_INK, "opacity='.36'") . $wing('#ECE5D6', '#8D867B') . $tie(),
        default => px_path($v, $c) . px_path($half, $d) . $wing($c, $d) . $tie(),
    };
}

/** Neck and lapel pieces. */
function trim_draw(?array $neck, ?array $lapel, int $n): string
{
    $o = '';
    if ($neck !== null) {
        [$c, $b] = $neck['col'];
        $d = px_mix($c, MCC_INK, .42);
        $bead = function (float $a, float $drop, float $r) use ($n, $c, $d): string {
            $s = '';
            for ($i = 0; $i <= 12; $i++) {
                $t = M_PI * $i / 12;
                $x = round(240 - cos($t) * ($n + $a), 1);
                $y = round(366 + sin($t) * $drop, 1);
                $s .= "<circle cx='{$x}' cy='{$y}' r='{$r}' fill='" . ($i > 6 ? $d : $c) . "'/>";
            }
            return $s;
        };
        $o .= match ($neck['style']) {
            'pearls' => $bead(6, 40, 7.5) . $bead(10, 62, 7.5),
            'chain' => px_line(px_at('ML' . ($n + 6) . ' 366Q240 ' . (366 + 96) . ' R' . ($n + 6) . ' 366'), '#0E0C10', 11, "opacity='.5'") . px_line(px_at('ML' . ($n + 6) . ' 366Q240 ' . (366 + 96) . ' R' . ($n + 6) . ' 366'), $c, 7, "stroke-dasharray='10 5'"),
            'choker' => px_path(px_at('ML' . ($n + 1) . ' 344Q240 384 R' . ($n + 1) . ' 344LR' . ($n + 1) . ' 360Q240 400 L' . ($n + 1) . ' 360Z'), $c) . "<circle cx='240' cy='376' r='9' fill='{$b}'/>",
            'lanyard' => px_line(px_at('ML' . ($n + 8) . ' 366L 238 446'), $c, 8) . px_line(px_at('MR' . ($n + 8) . ' 366L 242 446'), $d, 8) . "<rect x='236' y='440' width='8' height='14' fill='#B9BEC5'/><rect x='212' y='452' width='56' height='72' rx='5' fill='{$b}'/><circle cx='230' cy='474' r='9' fill='#4A4650'/>" . px_line('M244 468h16M244 478h12M220 496h40', '#4A4650', 4),
            'sling' => px_line(px_at('ML' . ($n + 40) . ' 384L 322 500'), '#0C0B0D', 17) . px_line(px_at('ML' . ($n + 40) . ' 384L 322 500'), $c, 13) . px_line(px_at('ML' . ($n + 40) . ' 380L 322 496'), $b, 2) . px_path('M228 448l76-14 20 44-92 26q-18-26-4-56z', $c) . px_path('M282 438l22-4 20 44-34 10z', $d) . px_line('M236 462l72-14', $b, 4) . px_line('M250 460l-4 14', '#D9B24A', 4),
            'locket' => px_line(px_at('ML' . ($n + 6) . ' 366Q230 420 240 424Q250 420 R' . ($n + 6) . ' 366'), $c, 4) . "<circle cx='240' cy='434' r='13' fill='{$c}'/><circle cx='240' cy='434' r='6' fill='{$d}'/>",
            'scarf' => px_path(px_at('ML' . ($n + 16) . ' 342Q240 408 R' . ($n + 16) . ' 342LR' . ($n + 26) . ' 382Q240 446 L' . ($n + 26) . ' 382Z'), $c) . px_path(px_at('M 246 392Q' . (240 + $n * .8) . ' 380 R' . ($n + 16) . ' 342LR' . ($n + 26) . ' 382Q270 424 246 424Z'), $d) . px_path('M196 408L226 420L214 500L168 500z', $c) . px_path('M254 420L284 408L306 500L262 500z', $d) . px_line(px_at('ML' . ($n + 12) . ' 362Q' . (240 - 14) . ' 402 240 404'), $d, 4, "opacity='.6'"),
            default => '',
        };
    }
    if ($lapel !== null) {
        [$c, $b] = $lapel['col'];
        $o .= match ($lapel['style']) {
            'flower' => px_line('M158 446l6 26', $b, 6) . "<g fill='{$c}'><circle cx='150' cy='432' r='11'/><circle cx='166' cy='430' r='11'/><circle cx='158' cy='442' r='11'/><circle cx='148' cy='444' r='9'/><circle cx='168' cy='443' r='9'/></g><circle cx='158' cy='437' r='5' fill='" . px_mix($c, MCC_INK, .35) . "'/>",
            'square' => px_path('M128 456l12-20 10 12 12-16 10 24z', $c) . px_path('M150 448l12-16 10 24h-16z', px_mix($c, MCC_INK, .25)),
            'fob' => px_line('M150 440Q176 478 214 462', $c, 6, "stroke-dasharray='8 4'") . "<circle cx='150' cy='440' r='8' fill='{$c}'/>",
            'medal' => px_path('M142 426h30v26l-15 10-15-10z', $c) . px_path('M157 426h15v26l-15 10z', px_mix($c, MCC_INK, .35)) . "<circle cx='157' cy='466' r='13' fill='{$b}'/><circle cx='154' cy='463' r='5' fill='#FFF3CF'/>",
            'star' => px_path('M156 422l8 16 18 2-13 13 3 18-16-9-16 9 3-18-13-13 18-2z', $c) . "<circle cx='156' cy='448' r='7' fill='" . px_mix($c, MCC_INK, .45) . "'/>",
            default => '',
        };
    }
    return $o;
}

/** Shoulders in a coat, with what is under it and round it. */
function coat_draw(array $piece, array $p, array $f, string $skin, string $shade, string $u): string
{
    [$c, $b, $x] = $piece['col'];
    $style = $piece['style'];
    $n = $f['neck'];
    $s = $f['sh'];
    $d = px_mix($c, MCC_INK, .5);
    $l = px_mix($c, '#FFE9C4', .22);
    $dd = px_mix($c, MCC_INK, .72);
    $bd = px_mix($b === '' ? $c : $b, MCC_INK, .45);
    $pad = in_array($style, ['double', 'fitted', 'over', 'fur', 'uniform', 'dinner', 'suit', 'check'], true) ? 8 : 0;
    $w = $s + $pad;
    $body = px_at('ML' . ($w + 16) . ' 480CL' . ($w + 14) . ' 442 L' . ($w + 2) . ' ' . (416 - $pad) . ' L' . ($w - 26) . ' ' . (406 - $pad) . 'LL' . ($n + 14) . ' 368Q240 398 R' . ($n + 14) . ' 368LR' . ($w - 26) . ' ' . (406 - $pad) . 'CR' . ($w + 2) . ' ' . (416 - $pad) . ' R' . ($w + 14) . ' 442 R' . ($w + 16) . ' 480Z');
    $dark = "<g clip-path='url(#c{$u})'>" . px_path('M262 360C272 400 258 440 268 480H480V360z', $d) . '</g>';
    $rim = px_line(px_at('ML' . ($w + 8) . ' 446CL' . ($w + 4) . ' ' . (424 - $pad) . ' L' . ($w - 8) . ' ' . (414 - $pad) . ' L' . ($w - 28) . ' ' . (409 - $pad)), $l, 6);
    $def = "<clipPath id='c{$u}'><path d='{$body}'/></clipPath>";
    $two = fn (string $path, string $a, string $z): string => px_path(px_at($path), $a) . px_path(px_at(strtr($path, ['LL' => 'LR', 'ML' => 'MR', 'CL' => 'CR', 'QL' => 'QR', ' L' => ' R'])), $z);      // the same shape on both sides
    $arms = px_line(px_at('ML' . ($s - 24) . ' 480Q' . (240 - $s + 26) . ' 456 L' . ($s - 34) . ' 442'), $d, 5) . px_line(px_at('MR' . ($s - 24) . ' 480Q' . (240 + $s - 26) . ' 456 R' . ($s - 34) . ' 442'), $dd, 5);
    $shirt = clothes_piece($p['wear']['shirt'] ?? '');
    $trim = trim_draw(clothes_piece($p['wear']['neck'] ?? ''), clothes_piece($p['wear']['lapel'] ?? ''), $n);
    $deep = ['work' => 426, 'boiler' => 426, 'cardigan' => 488, 'fur' => 560, 'cape' => 520, 'trench' => 486, 'pea' => 480, 'over' => 496, 'leather' => 494][$style] ?? 500;       // where the coat closes over the shirt
    $def .= "<clipPath id='v{$u}'><path d='" . px_at('ML' . ($n + 30) . ' 330LL' . ($n + 16) . " 384L 236 {$deep}H244LR" . ($n + 16) . ' 384LR' . ($n + 30) . ' 330Z') . "'/></clipPath>";
    $base = $def . px_path($body, $c) . $dark . $rim;
    $under = "<g clip-path='url(#v{$u})'>" . shirt_draw($shirt, $n, $skin, $shade) . '</g>';
    $button = fn (array $at, string $col): string => implode('', array_map(fn (array $a): string => "<circle cx='{$a[0]}' cy='{$a[1]}' r='6.500' fill='{$col}'/>", $at));
    switch ($style) {
        case 'suit':
        case 'check':
        case 'fitted':
            $check = $style === 'check' ? "<g clip-path='url(#c{$u})'>" . px_line('M60 420H420M60 450H420M90 380V480M126 380V480M162 380V480M318 380V480M354 380V480M390 380V480', $b, 6, "opacity='.8'") . px_line('M60 435H420M108 380V480M144 380V480M336 380V480M372 380V480', $l, 2.5) . '</g>' : '';
            return $base . $check . $under . $arms . $two('ML' . ($n + 12) . ' 360LL' . ($n + 44) . ' 398LL' . ($n + 26) . ' 404LL' . ($n + 48) . ' 420LL8 500LL' . ($n + 2) . ' 384Z', $l, $d) . $two('ML' . ($n + 12) . ' 360LL' . ($n + 44) . ' 398LL' . ($n + 26) . ' 404LL' . ($n - 2) . ' 390Z', $c, $dd)
                . px_line(px_at('ML' . ($n + 48) . ' 420LL8 500MR' . ($n + 48) . ' 420LR8 500'), $dd, 4) . ($style === 'fitted' ? $button([[216, 474], [264, 474]], $b) : px_line('M132 452L176 446', $d, 5)) . $trim;
        case 'dinner':
            return $base . $under . $arms . $two('ML' . ($n + 12) . ' 360QL' . ($n + 54) . ' 398 L' . ($n + 44) . ' 430QL30 470 L6 500LL' . ($n + 2) . ' 384Z', px_mix($b, '#FFFFFF', .1), px_mix($b, MCC_INK, .5)) . px_line(px_at('ML' . ($n + 20) . ' 376Q' . (240 - $n - 38) . ' 402 L' . ($n + 30) . ' 430'), px_mix($b, '#FFFFFF', .35), 5) . $trim;
        case 'double':
            $pin = $b === '' ? '' : "<g clip-path='url(#c{$u})'>" . px_line('M76 380V480M98 380V480M120 380V480M142 380V480M164 380V480M186 380V480M294 380V480M316 380V480M338 380V480M360 380V480M382 380V480M404 380V480', $b, 2.4, "opacity='.75'") . '</g>';
            return $base . $pin . $under . $arms . $two('ML' . ($n + 12) . ' 358LL' . ($n + 46) . ' 398LL' . ($n + 72) . ' 394LL' . ($n + 54) . ' 428LL-14 500LL' . ($n + 2) . ' 384Z', $l, $d) . $two('ML' . ($n + 12) . ' 358LL' . ($n + 46) . ' 398LL' . ($n + 26) . ' 404LL' . ($n - 2) . ' 388Z', $c, $dd)
                . px_line(px_at('ML' . ($n + 54) . ' 428LL-14 500MR' . ($n + 54) . ' 428L 246 480'), $dd, 4) . $button([[190, 474], [298, 474]], $b === '' ? '#8A6A34' : $b) . $trim;
        case 'over':
        case 'trench':
        case 'pea':
            $up = $style === 'trench' ? 26 : ($style === 'pea' ? 18 : 6);
            $o = $base . $under . ($shirt === null && $style !== 'over' ? '' : '') . $trim;
            $o .= $two('ML' . ($n + 8) . ' ' . (358 - $up) . 'LL' . ($n + 32) . ' ' . (376 - $up * .7) . 'LL' . ($n + 62) . ' 414LL' . ($n + 40) . ' 418LL' . ($n + 66) . ' 440LL-6 500LL' . ($n - 4) . ' 392Z', $l, $d)
                . $two('ML' . ($n + 8) . ' ' . (358 - $up) . 'LL' . ($n + 32) . ' ' . (376 - $up * .7) . 'LL' . ($n + 62) . ' 414LL' . ($n + 40) . ' 418LL' . ($n - 6) . ' 396Z', $b, $bd) . px_line(px_at('ML' . ($n + 66) . ' 440LL-6 500MR' . ($n + 66) . ' 440L 250 480'), $dd, 4) . $arms;
            if ($style === 'trench') {
                $o .= $two('ML' . ($s - 30) . ' 398LL' . ($s + 4) . ' 412LL' . ($s) . ' 428LL' . ($s - 36) . ' 414Z', $b, $bd) . $button([[240 - $s + 2, 418]], '#2A2118');
            }
            return $o . ($style === 'pea' ? $button([[176, 462], [300, 462]], $b) : ($style === 'trench' ? $button([[178, 468], [298, 468]], '#2A2118') : ''));
        case 'leather':
            return $base . $under . $trim . $arms . $two('ML' . ($n + 10) . ' 346LL' . ($n + 38) . ' 368LL' . ($n + 74) . ' 412LL' . ($n + 42) . ' 416LL' . ($n + 56) . ' 446LL-10 500LL' . ($n - 4) . ' 388Z', $l, $d) . $two('ML' . ($n + 10) . ' 346LL' . ($n + 38) . ' 368LL' . ($n + 74) . ' 412LL' . ($n + 42) . ' 416LL' . ($n - 4) . ' 392Z', px_mix($c, '#FFE9C4', .1), $dd) . px_line('M256 480L286 420', $b, 6, "stroke-dasharray='6 4'") . px_line(px_at('ML' . ($s - 10) . ' 424Q' . (240 - $s + 40) . ' 408 L' . ($s - 54) . ' 412'), px_mix($c, '#FFFFFF', .4), 5) . "<circle cx='" . (240 - $n - 60) . "' cy='408' r='4.500' fill='{$b}'/>";
        case 'vest':
        case 'braces':
            $sc = $style === 'vest' ? $b : $c;
            $sd = px_mix($sc, MCC_INK, .44);
            $o = $def . px_path($body, $sc) . "<g clip-path='url(#c{$u})'>" . px_path('M262 360C272 400 258 440 268 480H480V360z', $sd) . '</g>' . px_line(px_at('ML' . ($s + 8) . ' 446CL' . ($s + 2) . ' 422 L' . ($s - 10) . ' 412 L' . ($s - 30) . ' 408'), px_mix($sc, '#FFFFFF', .4), 5);
            $o .= px_line(px_at('ML' . ($s - 26) . ' 480Q' . (240 - $s + 28) . ' 456 L' . ($s - 34) . ' 440MR' . ($s - 26) . ' 480Q' . (240 + $s - 28) . ' 456 R' . ($s - 34) . ' 440'), $sd, 5);
            $o .= shirt_draw($shirt !== null && in_array($shirt['style'], ['tie', 'bow', 'silk', 'striped'], true) ? ['col' => [$sc] + $shirt['col']] + $shirt : ($shirt ?? ['style' => 'open', 'col' => [$sc, $sc, $sc]]), $n, $skin, $shade);
            return $o . ($style === 'braces' ? $two('ML' . ($n + 26) . ' 376LL' . ($n + 42) . ' 382LL' . ($n + 38) . ' 480LL' . ($n + 18) . ' 480Z', $b, $bd) . "<rect x='" . (240 - $n - 40) . "' y='448' width='20' height='10' fill='#C6A24C'/>"
                : $two('ML' . ($n + 22) . ' 372LL' . ($n + 62) . ' 390QL' . ($n + 46) . ' 436 L' . ($n + 62) . ' 480LL0 480Z', $c, $d) . px_line(px_at('ML' . ($n + 22) . ' 374L 238 478'), $l, 6)) . $trim;
        case 'roll':
            return $base . $arms . $two('ML' . ($n + 9) . ' 336Q' . (240 - $n * .5) . ' 372 240 374L 240 414Q' . (240 - $n) . ' 410 L' . ($n + 16) . ' 380Z', $l, $d) . px_line(px_at('ML' . ($n + 10) . ' 362Q' . (240 - $n * .5) . ' 394 240 396'), $c, 5) . px_line('M206 420V480M184 414V480M162 412V480', $d, 3, "opacity='.6'") . $trim;
        case 'cardigan':
            return $base . $under . $arms . $two('ML' . ($n + 14) . ' 362LL' . ($n + 32) . ' 376L 226 486L 250 500LL' . ($n + 2) . ' 384Z', $l, $dd) . $button([[236, 470]], $b) . px_line('M130 430V480M150 424V480M170 424V480', $d, 3, "opacity='.6'") . $trim;
        case 'work':
        case 'boiler':
            return $base . $under . $arms . $two('ML' . ($n + 10) . ' 354LL' . ($n + 34) . ' 372LL' . ($n + 40) . ' 408L 236 424LL' . ($n - 4) . ' 388Z', $l, $d) . px_line('M240 424V480', $dd, 5) . $two('ML' . ($n + 76) . ' 436LL' . ($n + 24) . ' 436LL' . ($n + 24) . ' 490LL' . ($n + 76) . ' 490Z', $c, $d) . px_line(px_at('ML' . ($n + 76) . ' 438LL' . ($n + 24) . ' 438MR' . ($n + 76) . ' 438LR' . ($n + 24) . ' 438'), $b, 4) . $button([[240, 440], [240, 466]], $b) . ($style === 'boiler' ? px_path(px_at('ML' . ($n + 70) . ' 416h34v14h-34z'), $b) : '') . $trim;
        case 'uniform':
            return $base . $arms . $two('ML' . ($n + 6) . ' 346Q' . (240 - $n * .5) . ' 380 238 382L 238 408Q' . (240 - $n) . ' 402 L' . ($n + 14) . ' 376Z', $c, $d) . px_line(px_at('ML' . ($n + 8) . ' 350Q240 392 R' . ($n + 8) . ' 350'), $b, 5) . px_line('M240 408V480', $dd, 4) . $two('ML' . ($s - 26) . ' 398LL' . ($s + 10) . ' 412LL' . ($s + 8) . ' 430LL' . ($s - 32) . ' 416Z', $b, $bd) . $button([[212, 426], [212, 456], [268, 426], [268, 456]], $b) . px_line('M212 426H268M212 456H268', $b, 4) . $trim;
        case 'band':
            return $base . $arms . $two('ML' . ($n + 6) . ' 348Q' . (240 - $n * .5) . ' 382 238 384L 238 410Q' . (240 - $n) . ' 404 L' . ($n + 14) . ' 378Z', $l, $d) . px_line('M240 384V480', $b, 5) . $button([[240, 422], [240, 444], [240, 466]], $b) . px_line(px_at('ML' . ($n + 8) . ' 352Q' . (240 - $n * .5) . ' 385 238 387'), $b, 4) . $trim;
        case 'fur':
            $tuft = function (int $side, string $col) use ($n): string {
                $o = '';
                foreach ([[16, 352, 26], [38, 366, 30], [58, 388, 32], [66, 418, 32], [58, 448, 32], [40, 474, 30], [24, 392, 28], [34, 420, 30], [20, 446, 28]] as [$a, $y, $r]) {
                    $o .= "<circle cx='" . (240 + $side * ($n + $a)) . "' cy='{$y}' r='{$r}' fill='{$col}'/>";
                }
                return $o;
            };
            return $base . $under . $trim . $tuft(1, $bd) . $tuft(-1, $b) . px_line(px_at('ML' . ($n + 40) . ' 352l-14 -8ML' . ($n + 66) . ' 378l-16 -4ML' . ($n + 80) . ' 408l-16 4ML' . ($n + 50) . ' 392l-16 6ML' . ($n + 60) . ' 440l-16 8ML' . ($n + 30) . ' 420l-14 10'), px_mix($b, '#FFFFFF', .35), 5) . px_line(px_at('MR' . ($n + 40) . ' 400l16 8MR' . ($n + 50) . ' 436l16 6MR' . ($n + 20) . ' 430l14 10'), px_mix($bd, '#FFFFFF', .2), 4);
        case 'robe':
            return $base . px_path(px_at('ML' . ($n + 10) . ' 364L 240 486LR' . ($n + 10) . ' 364Q240 396 L' . ($n + 10) . ' 364Z'), $skin) . px_path(px_at('M 240 486LR' . ($n + 10) . ' 364Q' . (240 + $n * .6) . ' 384 240 384Z'), $shade) . $arms . $two('ML' . ($n + 12) . ' 354LL' . ($n + 46) . ' 380LL' . ($n + 36) . ' 420L 226 500L 254 500LL' . ($n + 2) . ' 380Z', $b, $bd) . $trim;
        case 'hood':
            return $base . $arms . px_path(px_at('ML' . ($n + 10) . ' 346Q240 398 R' . ($n + 10) . ' 346LR' . ($n + 6) . ' 402L' . ' 240 418LL' . ($n + 6) . ' 402Z'), px_mix($c, MCC_INK, .78)) . $two('ML' . ($n + 2) . ' 330CL' . ($n + 30) . ' 326 L' . ($n + 62) . ' 356 L' . ($n + 60) . ' 392CL' . ($n + 44) . ' 424 L20 440 L0 452LL0 412CL' . ($n - 14) . ' 404 L' . ($n + 2) . ' 378 L' . ($n + 2) . ' 330Z', $l, $d)
                . px_line(px_at('ML' . ($n + 34) . ' 350Q' . (240 - $n - 34) . ' 400 L16 432'), $c, 6) . px_line('M222 424L214 484M258 424L268 484', '#0E0C10', 9, "opacity='.45'") . px_line('M222 424L214 476', $b, 6) . px_line('M258 424L268 476', $bd, 6) . $trim;
        case 'puffer':
        case 'gilet':
            $o = $style === 'gilet' ? $def . px_path($body, $b) . "<g clip-path='url(#c{$u})'>" . px_path('M262 360C272 400 258 440 268 480H480V360z', $bd) . '</g>' . $two('ML' . ($n + 12) . ' 366LL' . ($s - 18) . ' 396QL' . ($s - 38) . ' 440 L' . ($s - 22) . ' 480LL0 480LL0 380Z', $c, $d) : $base . $arms;
            $wide = $style === 'gilet' ? $s - 30 : $w + 20;
            $o .= $style === 'gilet' ? '' : "<g clip-path='url(#c{$u})'>";
            $o .= px_line(px_at('ML' . $wide . ' 430Q' . (240 - $wide / 2) . ' 444 240 432ML' . $wide . ' 462Q' . (240 - $wide / 2) . ' 476 240 464'), $d, 6) . px_line(px_at('MR' . $wide . ' 430Q' . (240 + $wide / 2) . ' 444 240 432MR' . $wide . ' 462Q' . (240 + $wide / 2) . ' 476 240 464'), $dd, 6) . px_line(px_at('ML' . ($wide - 14) . ' 440Q' . (240 - $wide / 2) . ' 452 L20 444M' . (240 - $wide + 18) . ' 412Q' . (240 - $wide / 2) . ' 420 L24 414'), $l, 5, "opacity='.7'") . ($style === 'gilet' ? '' : '</g>');
            return $o . $two('ML' . ($n + 6) . ' 326CL' . ($n + 28) . ' 332 L' . ($n + 32) . ' 366 L' . ($n + 24) . ' 392QL' . ($n * .5) . ' 414 L0 418LL0 384QL' . ($n - 6) . ' 372 L' . ($n + 6) . ' 326Z', $l, $d) . px_line(px_at('ML' . ($n + 24) . ' 362Q' . (240 - $n * .5) . ' 398 240 402'), $c, 5) . px_line('M240 384V480', $style === 'gilet' ? '#B9BEC5' : $b, 6) . px_line('M240 390V480', '#0E0C10', 2, "stroke-dasharray='5 4'") . $trim;
        case 'track':
            return $base . $arms . px_line(px_at('ML' . ($s - 38) . ' 404QL' . ($s - 8) . ' 420 L' . ($s - 4) . ' 484'), $b, 9) . px_line(px_at('MR' . ($s - 38) . ' 404QR' . ($s - 8) . ' 420 R' . ($s - 4) . ' 484'), $bd, 9) . $two('ML' . ($n + 6) . ' 336LL' . ($n + 22) . ' 372QL' . ($n * .5) . ' 414 L0 418LL0 388QL' . ($n - 6) . ' 374 L' . ($n + 6) . ' 336Z', $l, $d) . px_line(px_at('ML' . ($n + 16) . ' 358Q' . (240 - $n * .5) . ' 400 240 404Q' . (240 + $n * .5) . ' 400 R' . ($n + 16) . ' 358'), $b, 5)
                . px_line('M240 388V480', $dd, 6) . px_line('M240 388V480', '#C6CBD1', 2.5) . px_path('M236 414h8v18h-8z', '#C6CBD1') . $trim;
        case 'bomber':
            return $base . $arms . px_path(px_at('ML' . ($n + 8) . ' 352Q240 396 R' . ($n + 8) . ' 352L 240 440Z'), px_mix($skin, '#2A2A30', .82)) . $two('ML' . ($n + 6) . ' 342LL' . ($n + 24) . ' 372LL2 470LL-4 470LL' . ($n - 2) . ' 386Z', $b, $bd) . $two('ML' . ($n + 8) . ' 340LL' . ($n + 30) . ' 366LL' . ($n + 22) . ' 402LL' . ($n + 4) . ' 392LL' . ($n - 2) . ' 374Z', $dd, px_mix($dd, MCC_INK, .5))
                . px_line(px_at('ML' . ($n + 12) . ' 348l10 40ML' . ($n + 20) . ' 356l6 34MR' . ($n + 12) . ' 348l-10 40MR' . ($n + 20) . ' 356l-6 34'), $c, 2.5) . px_line(px_at('ML' . ($n + 22) . ' 402L 236 480'), '#C6CBD1', 4) . px_line(px_at('ML' . ($s - 6) . ' 446l22-8'), '#C6CBD1', 4) . $trim;
        case 'hivis':
            return $base . $under . $arms . $two('ML' . ($n + 16) . ' 366LL' . ($n + 62) . ' 392QL' . ($n + 48) . ' 436 L' . ($n + 60) . ' 480LL3 480LL3 446Z', $b, px_mix($b, MCC_INK, .3)) . $two('ML' . ($n + 34) . ' 376LL' . ($n + 52) . ' 386QL' . ($n + 34) . ' 430 L' . ($n + 40) . ' 480LL' . ($n + 20) . ' 480QL' . ($n + 16) . ' 430 L' . ($n + 34) . ' 376Z', $x, px_mix($x, MCC_INK, .35)) . px_line('M240 446V480', $dd, 5) . $trim;
        case 'tee':
        case 'kit':
            $o = $base . ($style === 'kit' ? "<g clip-path='url(#c{$u})'>" . px_path(px_at('ML' . ($s - 30) . ' 380LL' . ($s - 74) . ' 380L 300 520L 350 520Z'), $b) . px_path('M262 440L300 520L360 520L268 410z', $bd) . '</g>' : '') . $arms;
            if ($style === 'kit') {
                return $o . px_path(px_at('ML' . ($n + 8) . ' 358L 240 432LR' . ($n + 8) . ' 358Q240 396 L' . ($n + 8) . ' 358Z'), $skin) . px_path(px_at('M 240 432LR' . ($n + 8) . ' 358Q' . (240 + $n * .6) . ' 384 238 388Z'), $shade) . px_line(px_at('ML' . ($n + 8) . ' 360L 240 432'), $b, 9) . px_line(px_at('MR' . ($n + 8) . ' 360L 240 432'), $bd, 9)
                    . px_path('M296 430h30v20q0 14-15 20-15-6-15-20z', '#E6DCC8') . px_path('M304 438h14v10l-7 10-7-10z', $c) . $trim;
            }
            return $o . px_path(px_at('ML' . ($n + 8) . ' 358Q240 412 R' . ($n + 8) . ' 358Q240 394 L' . ($n + 8) . ' 358Z'), $skin) . px_line(px_at('ML' . ($n + 10) . ' 364Q240 420 R' . ($n + 10) . ' 364'), $d, 9) . "<circle cx='240' cy='474' r='30' fill='{$b}' opacity='.9'/>" . px_path('M222 480l14-30 6 18 12-6-14 34z', $c) . $trim;
        case 'cape':
            return $def . px_path(px_at('ML230 480CL200 420 L' . ($s - 10) . ' 392 L' . ($n + 20) . ' 372LR' . ($n + 20) . ' 372CR' . ($s - 10) . ' 392 R200 420 R230 480Z'), $c) . px_path(px_at('M 266 380LR' . ($n + 20) . ' 372CR' . ($s - 10) . ' 392 R200 420 R230 480L 270 480Z'), $d) . $under . $two('ML' . ($n + 8) . ' 322LL' . ($n + 48) . ' 344LL' . ($n + 40) . ' 396LL20 480LL' . ($n + 4) . ' 396Z', $b, $bd) . $two('ML' . ($n + 48) . ' 344LL' . ($n + 40) . ' 396LL20 480LL' . ($n + 66) . ' 480LL' . ($n + 64) . ' 390Z', $l, $dd) . px_line('M176 480Q168 440 150 416M120 480Q116 446 104 430', $d, 5) . px_line(px_at('ML' . ($n + 4) . ' 398Q240 420 R' . ($n + 4) . ' 398'), '#D0A43C', 6) . $trim;
        case 'stripes':
            return $def . px_path($body, $c) . "<g clip-path='url(#c{$u})'>" . px_line('M40 398Q240 420 440 398M40 426Q240 448 440 426M40 454Q240 476 440 454M40 482Q240 504 440 482', $b, 14) . px_path('M262 360C272 400 258 440 268 480H480V360z', MCC_INK, "opacity='.42'") . '</g>' . px_path(px_at('ML' . ($n + 6) . ' 364L 240 430LR' . ($n + 6) . ' 364Q240 396 L' . ($n + 6) . ' 364Z'), $skin) . px_path(px_at('M 240 430LR' . ($n + 6) . ' 364Q240 396 238 390Z'), $shade) . px_path('M150 440h46v20h-46z', '#ECE5D6') . px_line('M158 450h30', '#2C2A33', 5) . $trim;
        case 'gown':
            $o = $def . px_path($body, $skin) . "<g clip-path='url(#c{$u})'>" . px_path('M262 360C272 400 258 440 268 480H480V360z', $shade) . '</g>' . px_line(px_at('ML' . ($n + 20) . ' 408Q' . (240 - 40) . ' 410 L14 420M' . (240 + 18) . ' 420Q' . (240 + 44) . ' 408 R' . ($n + 24) . ' 406'), px_mix($skin, $shade, .6), 5);
            return $o . px_path(px_at('ML' . ($s - 20) . ' 480LL' . ($s - 34) . ' 448CL' . ($s - 60) . ' 430 L30 430 240 456CR30 430 R' . ($s - 60) . ' 430 R' . ($s - 34) . ' 448LR' . ($s - 20) . ' 480Z'), $c) . px_path(px_at('M 252 448CR40 430 R' . ($s - 60) . ' 430 R' . ($s - 34) . ' 448LR' . ($s - 20) . ' 480L 262 480Z'), $d) . px_line(px_at('ML' . ($s - 36) . ' 450Q' . (240 - $s + 44) . ' 420 L' . ($n + 40) . ' 384MR' . ($s - 36) . ' 450Q' . (240 + $s - 44) . ' 420 R' . ($n + 40) . ' 384'), $c, 8) . px_line(px_at('ML' . ($s - 36) . ' 450CL' . ($s - 60) . ' 432 L30 432 240 458'), $b, 5) . $trim;
        case 'dress':
        case 'dots':
            $dots = '';
            if ($style === 'dots') {
                foreach ([[110, 440], [140, 462], [150, 430], [178, 450], [206, 470], [120, 474], [200, 440], [280, 450], [306, 470], [316, 436], [346, 456], [370, 474], [376, 440]] as [$dx, $dy]) {
                    $dots .= "<circle cx='{$dx}' cy='{$dy}' r='7' fill='" . ($dx > 250 ? $bd : $b) . "'/>";
                }
            }
            return $base . "<g clip-path='url(#c{$u})'>{$dots}</g>" . $arms . px_path(px_at('ML' . ($n + 8) . ' 364L 240 444LR' . ($n + 8) . ' 364Q240 396 L' . ($n + 8) . ' 364Z'), $skin) . px_path(px_at('M 240 444LR' . ($n + 8) . ' 364Q' . (240 + $n * .6) . ' 386 238 388Z'), $shade) . $two('ML' . ($n + 10) . ' 358QL' . ($n + 50) . ' 380 L' . ($n + 44) . ' 420QL' . ($n + 4) . ' 420 L2 448LL' . ($n + 2) . ' 382Z', $b, $bd) . px_line('M240 448V480', $dd, 4) . $trim;
        case 'blouse':
            return $base . $arms . px_path(px_at('ML' . ($n + 8) . ' 352Q240 396 R' . ($n + 8) . ' 352LR' . ($n + 12) . ' 378Q240 418 L' . ($n + 12) . ' 378Z'), $l) . px_path('M240 402Q204 376 182 402Q184 436 240 412z', $l) . px_path('M240 402Q276 376 298 402Q296 436 240 412z', $d) . px_path('M232 410L206 480H236z', $c) . px_path('M248 410L274 480H244z', $d) . px_line('M236 412L212 476', $d, 4) . "<circle cx='240' cy='406' r='12' fill='" . px_mix($c, '#FFFFFF', .3) . "'/>" . $trim;
    }
    return $base . $under . $trim;
}
