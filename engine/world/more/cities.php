<?php
/**
 * More of the ready-made city: the shops in the eight cities further down the line, a fourth shop or so in each of the
 * first six, the dearer houses, more jobs and more school. In the form places.php explains.
 *
 * Job and course descriptions carry no quotes or apostrophes (the staff forms print them inside a pair); shop
 * descriptions may.
 */
return [
    'shops' => [
        // the first six cities
        [1, 'Station Arcade Kiosk', 'Something for whoever is meeting your train.', ['carnation', 'goldfish', 'bear', 'record', 'chocolates']],
        [2, 'Bonded Salvage Shed', 'Unclaimed, unlabelled, and in one case still ticking.', ['chain', 'gaff', 'flare', 'cork', 'cardigan', 'lead', 'oil', 'hide']],
        [3, 'Penhallow Rare Books', 'The bell over the door was sold years ago. Cough.', ['grammar', 'atlas', 'memoirs', 'record']],
        [4, 'Institute Gymnasium Stores', 'Subsidised by the Foundry, on the principle that a tired man does not organise.', ['dumbbell', 'mouthguard', 'dancing', 'boots', 'splint', 'broth']],
        [5, 'Carrington and Lowe Jewellers', 'They will not ask who it is for, twice.', ['scent', 'musicbox', 'ring', 'watch', 'tiara']],
        [6, 'Stage Door Florist', 'Cards written for the shy, the late and the guilty.', ['roses', 'operabox', 'record', 'gloves']],
        [6, 'The Gentleman in Row K', "He is always in the same seat. He has never seen the end of a show.", ['bribe', 'carbine', 'riotshield', 'despatch']],
        // Skerrin
        [7, 'Wreck and Salvage', "Everything here belonged to somebody who couldn't swim.", ['grapnel', 'harpoon', 'puntgun', 'diving', 'tube', 'plate']],
        [7, 'The Smokehouse', 'You will know it before you see it.', ['herring', 'broth', 'rum', 'tea', 'pie']],
        [7, 'Keepers Dispensary', 'Run by the lighthouse, between ships.', ['leeches', 'iodine', 'splint', 'spirits', 'cloth', 'lead', 'hide']],
        // Saint Orrin
        [8, 'Faculty of Medicine Back Door', 'Knock twice, and have a cough ready.', ['quinine', 'leeches', 'salts', 'bandage', 'spirits', 'bag']],
        [8, 'Instrument Makers Hall', 'Three brothers who agree about nothing over a thousandth of an inch.', ['lens', 'clockwork', 'musicbox', 'violin', 'globe']],
        [8, 'The Refectory', 'Silence is kept during meals. Chewing is discussed afterwards.', ['porridge', 'nightcoffee', 'tea', 'broth']],
        [8, 'University Duelling Society', 'Strictly academic. The infirmary is next door.', ['proctor', 'rapier', 'breastplate', 'fencing', 'atlas']],
        // Slagworth
        [9, 'Colliery Company Store', 'Takes wages in advance, and has done since the pit opened.', ['pitpick', 'sledge', 'pitsuit', 'stew', 'stitches', 'boots']],
        [9, 'Number Two Rolling Mill', "If you can carry it past the gate, it's sold.", ['rivets', 'alloy', 'plate', 'boiler', 'cranehook', 'tube', 'spring']],
        [9, 'The Proving Ground', 'Try before you buy. Stand behind the line. The other line.', ['riotgun', 'waterjack', 'boltrifle', 'gunparts']],
        // Aldervane
        [10, 'Gunroom at the Grand Hotel', 'Trophies on the wall, bills under the door.', ['alpine', 'express', 'rifle']],
        [10, 'Furrier on the Promenade', 'It is always cold enough up here to have an excuse.', ['fur', 'sable', 'scarf', 'gloves', 'silk']],
        [10, 'The Pump Room', "Two glasses before breakfast. Don't ask what is in the spring.", ['spa', 'fondue', 'oysters', 'tea', 'quinine']],
        // Carrow
        [11, 'Ministry Stationers', 'Forms in triplicate, and one copy that never existed.', ['writ', 'pardon', 'cipher', 'atlas']],
        [11, 'Rook Street Outfitters', "They cut for the shoulder, the shoulder holster, and the inquiry.", ['bodyguard', 'embassy', 'minister', 'embassyvest', 'silk']],
        [11, 'Members Dining Room', 'The division bell rings. Nobody puts down a fork.', ['banquet', 'fizz', 'steak', 'plasma']],
        [11, 'Galerie Marchetti', 'Prices on request. If you gasp, it is a different price.', ['portrait', 'necklace', 'egg', 'oldmaster']],
        // Halcyon Sound
        [12, 'Admiralty Disposals', "One careful owner, nine hundred careless sailors.", ['deckgun', 'pompom', 'antitank', 'turret', 'stormcoat']],
        [12, 'Dockyard Machine Shop', 'The lathe is the size of a chapel and is treated with more respect.', ['recoil', 'breech', 'gunparts', 'alloy', 'rivets', 'oil']],
        [12, 'Sick Bay', "Rum for the patient and rum for the doctor. The bandage is extra.", ['plasma', 'stitches', 'morphine', 'rations', 'rum']],
        // Quillon
        [13, 'The Blade Market', 'Held at dawn, out of habit.', ['longsword', 'pair', 'billet', 'goldwire', 'rapier']],
        [13, 'Armourers Close', 'Nineteen generations. The sign has been repainted once.', ['tourney', 'ninesilk', 'breastplate', 'silk']],
        [13, 'The Long Room', 'Going, going, and by nightfall going again.', ['longcase', 'crown', 'necklace', 'violin']],
        [13, 'Table of the Second', "A quiet inn, a hundred paces from the usual place. Fifty, for them.", ['supper', 'surgeon', 'fizz', 'spa']],
        // Zero Halt
        [14, 'Stores Window B', "There's no Window A. You were not told that.", ['repeater', 'fieldgun', 'quietproject', 'greysuit']],
        [14, 'Goods Out', 'Sign here. Not with that name.', ['greyalloy', 'breech', 'cipher', 'gunparts']],
        [14, 'Canteen Three', 'The soup of the day is classified as well.', ['paste', 'nightcoffee', 'surgeon', 'pardon']],
    ],
    // a house is known by its will. They sell for what they cost, so the price is the step up and not the whole bill
    'houses' => [
        ['Canal Lock House', 2700000, 1000], ['Deconsecrated Chapel', 6600000, 1430], ['Observatory on the Hill', 16500000, 2070], ['Sanatorium East Wing', 38000000, 2900],
        ['Embassy of a Country That Moved', 56000000, 3350], ['Decommissioned Cruiser', 82000000, 3850], ['Quillon Keep', 120000000, 4400], ['Hotel With One Guest', 175000000, 5000],
        // the great houses (MCC_GREAT_HOUSE in engine/mods/Estate.php): the same are in engine/schema/554-great-houses.php for a game that is running
        ['Skyline Triplex', 300000000, 5400], ['Cliff House Over the Bay', 500000000, 5800], ['Marble Palace', 900000000, 6200],
        ['Superyacht With a Helicopter', 1500000000, 6600], ['Moated Chateau', 2500000000, 7000], ['Hollow Mountain', 4000000000, 7400],
        ['The Whole Tower', 8000000000, 7900], ['Next Door to Old Man Harrow', 20000000000, 8500],
    ],
    'jobs' => [
        ['Palace Variety Theatre', 'Dolly Vane', 'Eight turns a night, twice on Saturdays. The scenery moves because somebody moves it.', [['Programme Seller', 340, 1, 1, 0, 0, 0, 0], ['Scene Shifter', 950, 1, 5, 2, 0, 40, 30], ['Prompter', 2600, 2, 4, 1, 32, 150, 60], ['Stage Manager', 7200, 3, 9, 3, 65, 600, 200], ['Booking Agent', 18000, 4, 10, 3, 150, 1500, 400], ['Impresario', 42000, 6, 12, 4, 340, 3000, 800]]],
        ['Municipal Morgue', 'Doctor Crane', 'Quiet colleagues, steady hours, and a drawer for everything.', [['Night Porter', 900, 1, 3, 2, 25, 40, 40], ['Mortuary Assistant', 2500, 2, 5, 3, 50, 150, 120], ['Chief Embalmer', 7000, 3, 8, 4, 110, 500, 400], ['Deputy Coroner', 21000, 5, 8, 4, 280, 1200, 900], ['Coroner', 58000, 8, 10, 5, 560, 2500, 2000]]],
        ['Meridian Tables', 'Augustin Rossi', 'The house always wins. Somebody has to stand there and look sorry about it.', [['Card Shuffler', 3200, 2, 2, 2, 70, 100, 200], ['Croupier', 9500, 3, 3, 4, 150, 250, 1000], ['Pit Boss', 26000, 5, 5, 12, 300, 700, 5000], ['Credit Manager', 52000, 7, 6, 20, 520, 1500, 15000], ['Casino Director', 85000, 9, 8, 30, 820, 3000, 35000]]],
        ['Slagworth Colliery', 'Marta Kessel', 'Down at six, up at six. In winter it makes no difference which.', [['Pony Driver', 7500, 0, 25, 12, 0, 1500, 2000], ['Hewer', 18000, 0, 60, 30, 0, 5000, 6000], ['Shot Firer', 39000, 1, 110, 50, 80, 14000, 14000], ['Overman', 70000, 2, 180, 80, 180, 32000, 26000], ['Pit Manager', 115000, 4, 260, 110, 380, 65000, 40000]]],
        ['Halcyon Shipyard', 'Commander Tuke', 'They build them, break them, and sometimes do both to the same one in a week.', [['Rivet Catcher', 24000, 1, 60, 60, 60, 12000, 12000], ['Plater', 52000, 1, 120, 120, 100, 28000, 28000], ['Foreman of the Slip', 95000, 3, 200, 180, 220, 55000, 50000], ['Yard Superintendent', 165000, 5, 320, 260, 480, 95000, 80000]]],
        ['Ministry of Supply', 'Undersecretary Pell', 'Nobody knows what it supplies. The questions are answered on Thursdays, by letter, in the negative.', [['Third Secretary', 30000, 5, 6, 0, 450, 1000, 0], ['Second Secretary', 68000, 8, 8, 0, 800, 2000, 0], ['Private Office', 130000, 12, 10, 4, 1300, 4000, 2000], ['Permanent Secretary', 230000, 18, 12, 6, 2100, 8000, 5000]]],
    ],
    'courses' => [
        ['How to Be Overlooked', 600, 1, 0, 3, 0, 9, 0, 'One evening on standing still. The tutor was there all along.'],
        ['Elementary Card Counting', 5000, 3, 0, 0, 0, 5, 18, 'The pack has fifty two cards. By Thursday you will know where most of them are.'],
        ['Bricklaying', 12000, 4, 30, 20, 80, 0, 0, 'Straight, level and quick. What you wall up is your own affair.'],
        ['Conversational Latin', 32000, 6, 0, 0, 0, 0, 48, 'Nobody has spoken it for a thousand years, so nobody will correct you.'],
        ['Mountain Rescue', 140000, 9, 120, 120, 100, 120, 0, 'How to carry somebody down a cliff, and how to decide who.'],
        ['Ballroom Under Fire', 260000, 10, 0, 200, 0, 350, 0, 'The slow foxtrot, with obstacles. Partners are provided until Wednesday.'],
        ['Structural Engineering', 700000, 12, 0, 0, 500, 0, 160, 'What holds a building up. By subtraction, the other thing.'],
        ['Heavyweight Championship Rounds', 1200000, 12, 15000, 12000, 0, 6000, 0, 'Fifteen threes with a man who used to be somebody and would like to be again.'],
        ['Forensic Accounting', 1800000, 14, 0, 0, 100, 0, 340, 'Where the money went. The final paper is to find the fee you paid for the course.'],
        ['Seamanship and Weather', 2600000, 14, 15000, 12000, 8000, 15000, 40, 'Fourteen days in a small boat. The weather was booked in advance.'],
        ['Deep Pit Work', 4200000, 16, 40000, 25000, 20000, 0, 0, 'Two weeks a mile down. They say that you get used to the dark, and they say it quietly.'],
        ['High Altitude Endurance', 6500000, 18, 20000, 40000, 2000, 50000, 0, 'Run up a mountain. When you can hold a conversation at the top, you may come down.'],
        ['Statecraft', 9000000, 20, 0, 0, 500, 0, 620, 'How to start a war, how to end one, and how to be at lunch for both.'],
        ['Naval Gunnery', 14000000, 20, 100000, 70000, 15000, 40000, 80, 'Hitting a thing you cannot see, from a thing that will not keep still.'],
        ['The Quillon School', 24000000, 25, 120000, 100000, 0, 160000, 0, 'One master, one pupil, one candle. You are finished when you can put it out and not be touched.'],
        ['The Course With No Name', 45000000, 30, 250000, 250000, 50000, 250000, 900, 'It is not in the prospectus. If you are reading this you have passed the entrance paper.'],
    ],
];
