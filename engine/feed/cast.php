<?php
/**
 * LMCodes: who posts on Earwig besides the players (engine/mods/Feed.php). All of them are run by the game, and the page says so.
 *
 * id => [name, what they do, group (folk, shop, power, machine), their city, face, what stands on their page, [the hours they post between]]
 * A face is 'soul' (drawn in SoulsArt.php or PhoneArt.php), or 'own' and the names of signs and machines (drawn in FeedArt.php).
 * A shop's name is read from the city's own list by its number (the last entry), so a shop that staff rename is renamed here as well.
 */
return [
    // ---- people the city already knows
    'mags' => ['Mags Dunmore', 'Keeps the bar at the Lantern', 'folk', 1, 'soul', 'I did not want one of these. The brewery sent it.', [10, 27]],
    'ottilie' => ['Ottilie Crewe', 'City coroner', 'folk', 1, 'soul', 'I look forward to meeting you, but not soon.', [7, 24]],
    'tobit' => ['Tobit Lisle', 'Locksmith', 'folk', 1, 'soul', 'Sorry to post.', [8, 23]],
    'hob' => ['Hob Tarrant', 'Mechanic, under the arches', 'folk', 1, 'soul', 'Cars.', [6, 24]],
    'vesper' => ['Auntie Vesper', 'Rooms to let, long and short', 'folk', 1, 'soul', 'No pets, no trumpets, no gentlemen called Smith.', [6, 23]],
    'nib' => ['Nell "Nib" Osgood', 'Night desk, the evening paper', 'folk', 1, 'soul', 'Everything you say here is on the record. So is what you delete.', [14, 28]],
    'quill' => ['Amos Quill', 'Desk sergeant, precinct nine', 'folk', 1, 'soul', 'Do not report crimes to this account. Or, if it can be helped, to me.', [8, 22]],
    'dot' => ['Dot Pellew', 'Night operator at the exchange', 'folk', 1, 'soul', 'I am not listening. Go on.', [20, 30]],
    'doc' => ['Doc Marl', 'Veterinary surgeon, more or less', 'folk', 1, 'soul', 'If it has four legs I am qualified. If it has two we can talk.', [7, 26]],
    'con' => ['Con Rafferty', 'Secretary, Dockers Local 40', 'folk', 2, 'soul', 'All views are the branch\'s, and were voted on.', [5, 23]],
    'perpetua' => ['Perpetua Shaw', 'Customs, window four', 'folk', 2, 'soul', 'Posts are made in my own time and are correct.', [7, 22]],
    'duke' => ['Ambrose "Duke" Tull', 'Middleweight, retired', 'folk', 2, 'soul', 'Ninety-one fights. I type with one finger, it is the good one.', [6, 22]],
    'lazar' => ['Lazar Binnick', 'Antiques, restored and otherwise', 'folk', 3, 'soul', 'Every piece guaranteed to be a piece.', [9, 24]],
    'delphine' => ['Delphine Arrow', 'Tunes pianos', 'folk', 3, 'soul', 'My phone reads you all aloud. It does voices.', [9, 23]],
    'ruth' => ['Ruth Gannet', 'Forewoman, number two foundry', 'folk', 4, 'soul', 'If I have typed it, I have shouted it first.', [5, 21]],
    'pip' => ['Pip Arkwright', 'Night watchman, and poet', 'folk', 4, 'soul', 'Guarding the works. Working on the guard.', [20, 30]],
    'cosimo' => ['Cosimo Wray', 'Butler, Number One, The Lawns', 'folk', 5, 'soul', 'This account is kept below stairs.', [6, 23]],
    'imogen' => ['Lady Imogen Sallow', 'Of good family, and no money', 'folk', 5, 'soul', 'Selling a few bits. Do ask. Not about the ceiling.', [11, 26]],
    'dinah' => ['Dinah Marchbanks', 'Croupier, table nine', 'folk', 6, 'soul', 'I know what you had. So did your face.', [16, 28]],
    'solly' => ['Solly Brandt', 'Cut man, corner of last resort', 'folk', 6, 'soul', 'Hold still.', [9, 25]],
    'cuthbert' => ['Cuthbert Lyle', 'Head porter, Saint Orrin\'s', 'folk', 8, 'soul', 'The gate shuts at eleven. This account does also.', [6, 23]],
    'bram' => ['Bram Oxley', 'Winding engine man, number four pit', 'folk', 9, 'soul', 'Down at six. Up at two. Both on time.', [5, 21]],
    'nettie' => ['Nettie Sugg', 'Runs the pit canteen', 'folk', 9, 'soul', 'It is hot and there is more of it.', [5, 21]],
    'emil' => ['Emil Fauch', 'Cable car man', 'folk', 10, 'soul', 'Up. Then down. I will let you know if it changes.', [6, 22]],
    'augusta' => ['Augusta Penn', 'Passport Office, room forty', 'folk', 11, 'soul', 'This account has been issued under one of my names.', [7, 22]],
    'noor' => ['Noor Ashby', 'Signal operator, box zero', 'folk', 14, 'soul', 'If you can see this, so can I.', [18, 31]],
    'edda' => ['Edda Cope', 'Keeps the Hard Bench', 'folk', 1, 'soul', 'Soup at noon. Bring a spoon or bring an onion.', [6, 22]],
    // ---- people who came with the telephones
    'bea' => ['Bea Thorncliffe', 'Eighty-four, and online', 'folk', 1, 'own', 'MY GRANDSON SET THIS UP. I DO NOT KNOW WHERE HE PUT THE SMALL LETTERS. LOVE, BEA', [6, 21]],
    'kev' => ['Kev Dunstable', 'Analyst (self appointed)', 'folk', 1, 'own', 'Not advice. If it had been advice it would have been right.', [11, 28]],
    'moira' => ['Moira Pledge', 'Tallow Street Neighbourhood Watch', 'folk', 1, 'own', 'We see you. We have a rota.', [6, 24]],
    'hatch' => ['Cllr Dennis Hatch', 'Ward councillor, Harrow Cross West', 'folk', 1, 'own', 'Listening. Learning. Looking into it.', [8, 21]],
    'jaz' => ['Jaz Bellweather', 'Delivers things on a bicycle', 'folk', 1, 'own', '4.9 stars. It was the stairs, Gerald.', [10, 27]],
    'lexi' => ['Lexi Fontayne', 'Lifestyle', 'folk', 5, 'own', 'She lives a life, in a style. All soup gifted.', [9, 24]],
    'sunny' => ['Sunny Varma', 'Reads the weather', 'folk', 1, 'own', 'I do not make it. I have a letter from my solicitor saying so.', [5, 23]],
    'terry' => ['DJ Terry Plum', 'Weddings, funerals, and once both', 'folk', 1, 'own', 'If you want the Birdie Dance there is a form.', [11, 27]],
    'gaz' => ['Gaz Tranter', 'Man with a van', 'folk', 4, 'own', 'I have got a van. That is the business.', [7, 24]],
    // ---- shops
    'allhours' => ['All Hours Corner Shop', 'Shop', 'shop', 1, 'milk', 'Open when you need it. Dear when you do. The cat is not for sale.', [6, 30], 1],
    'pike' => ['Pike and Daughter Pawnbrokers', 'Shop', 'shop', 1, 'balls', 'Posts by the daughter.', [9, 20], 2],
    'oyster' => ['Oyster Stall on the Quay', 'Shop', 'shop', 2, 'shell', 'Fresh today. Ask which today.', [6, 20], 5],
    'cafe' => ['Cafe Vesper', 'Shop', 'shop', 3, 'cup', 'Small cups. Long conversations. No sockets.', [7, 22], 9],
    'room' => ['Room Service', 'Shop', 'shop', 6, 'bell', 'We are outside your door. We have been for some time.', [0, 24], 17],
    'books' => ['Penhallow Rare Books', 'Shop', 'shop', 3, 'book', 'Cough for service.', [10, 19], 20],
    'windowb' => ['Stores Window B', 'Shop', 'shop', 14, 'hatchb', 'There is no Window A.', [8, 22], 49],
    // ---- the powers
    'union' => ['The Ropewalk', 'The harbour union', 'power', 2, 'union', 'An injury to one is a meeting for all.', [7, 21]],
    'press' => ['The Courier', 'The newspapers', 'power', 6, 'press', 'The truth, by the last edition. This is not the last edition.', [6, 24]],
    'old' => ['The Four Houses', 'The old families', 'power', 3, 'old', 'One does not follow back.', [10, 22]],
    'law' => ['The Department', 'The police', 'power', 1, 'law', 'This account is not monitored. You are.', [8, 21]],
    'money' => ['The Hill', 'City money', 'power', 5, 'money', 'Past performance is why we live up here.', [7, 20]],
    'street' => ['The Long Table', 'The street movement', 'power', 4, 'street', 'Bread first. Then the rest of it. Bring a chair.', [8, 23]],
    // ---- machines
    'bus9' => ['The Number 9 Bus', 'Bus', 'machine', 1, 'bus', 'I come in threes. I am all three.', [5, 25]],
    'lift3' => ['Lift Three', 'Lift, Assurance Building', 'machine', 1, 'lift', 'Going up. It is not a metaphor. I do nine floors.', [6, 23]],
    'vend' => ['Vending Machine, Platform 2', 'Vending machine', 'machine', 1, 'vend', 'Exact change makes me feel seen.', [0, 24]],
    'cam' => ['Speed Camera, Canal Road', 'Speed camera', 'machine', 1, 'cam', 'I took this picture of you because I care. Also, forty-one in a thirty.', [0, 24]],
    'till' => ['Self-Checkout 4', 'Self-checkout', 'machine', 1, 'till', 'Help is coming. It is Brenda.', [7, 23]],
    'fridge' => ['The Fridge at Flat 12', 'Connected fridge', 'machine', 1, 'fridge', 'They connected me to the internet. I have seen things. I was happier with the ham.', [0, 24]],
    'clock' => ['Station Clock', 'Clock', 'machine', 1, 'clock', 'I am right. The trains are an opinion.', [0, 24]],
];
