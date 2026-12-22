<?php
/**
 * The ready-made city, part one: where things are. Six cities (their skylines come from the number, engine/Art.php:
 * towers, docks, old town, factories, hills, towers), the houses, the shops in each city, the jobs and the courses.
 * Shops name their stock by the keys in items.php. Names carry no quotes, because v2 staff forms print them inside one.
 */
return [
    // number => [name, level needed, description]. City 5 is where the Cyber Bank and Super Slots are.
    'cities' => [
        1 => ['Harrow Cross', 1, 'Where the last train stops. Offices by day, everything else by night, and a bar called the Lantern that has never been seen to close.'],
        2 => ['Saltgate', 3, 'Docks, gulls and paperwork. Whatever the city wants comes in here first, some of it on the manifest.'],
        3 => ['Vesper', 8, 'The old town. Crooked streets, good silver, and families who have been quietly robbing each other for four hundred years.'],
        4 => ['Cinderford', 14, 'Factories and foundries. The air has a taste. People here make things, including things nobody ordered.'],
        5 => ['Highmere', 22, 'Lawns on a hill and gates on the lawns. The money comes here to rest, in banks with no name on the door.'],
        6 => ['Port Meridian', 35, 'The big lights at the end of the line. Casinos, boxing nights, and more senators than the government can account for.'],
    ],
    // [name, price, will]: a house is known by its will, so no two may share one
    'houses' => [
        ['Room Over the Lantern', 0, 100], ['Bedsit by the Gasworks', 12000, 150], ['Railway Flat', 40000, 220], ['Terraced House', 110000, 320], ['Converted Lifeboat', 280000, 450],
        ['Town House in Vesper', 700000, 620], ['Warehouse Loft', 1700000, 850], ['Villa With a Wall', 4200000, 1200], ['Penthouse', 10000000, 1700], ['The Old Crane Estate', 26000000, 2500],
    ],
    // [city, name, description, stock]
    'shops' => [
        [1, 'All Hours Corner Shop', 'Open when you need it, dear when you do.', ['coffee', 'doughnut', 'sandwich', 'cigarettes', 'plasters', 'whisky']],
        [1, 'Pike and Daughter Pawnbrokers', 'Nothing in the window is still wanted by its owner.', ['bottle', 'cosh', 'flick', 'bat', 'donkey', 'leather', 'nails', 'cane']],
        [1, 'Lamb the Chemist', 'Asks no questions. Writes down the answers.', ['plasters', 'bandage', 'salts', 'spirits']],
        [2, 'The Chandlery', 'Rope, oilskins, and a back room.', ['crowbar', 'boathook', 'machete', 'oilskin', 'cloth', 'nails', 'plate']],
        [2, 'Oyster Stall on the Quay', 'Fresh today. Ask which today.', ['pie', 'oysters', 'rum', 'cigarettes', 'coffee']],
        [2, 'Seamens Mission Dispensary', 'Patched, prayed for and back on the boat by six.', ['bandage', 'salts', 'bag', 'spirits']],
        [3, 'Hallam and Sons Gunsmiths', 'By appointment, though nobody will say whose.', ['zip', 'snub', 'sawnoff', 'spring', 'tube']],
        [3, 'Madame Orsini Tailoring', 'Cut to hide what you are carrying.', ['padded', 'overcoat', 'cloth', 'leather']],
        [3, 'Cafe Vesper', 'Small cups, long conversations.', ['coffee', 'steak', 'chocolates', 'cake', 'whisky']],
        [4, 'Works Canteen', 'Hot, brown and plenty of it.', ['pie', 'steak', 'coffee', 'rum']],
        [4, 'Ironmongers Row', 'If it is heavy and has an edge, they have two.', ['axe', 'machete', 'stab', 'plated', 'plate', 'spring', 'tube', 'nails']],
        [4, 'The Night Shift', 'A lathe, a lamp, and no receipts.', ['service', 'trench', 'gunparts', 'spring']],
        [5, 'Field Sports of Highmere', 'For the gentleman who shoots at a distance.', ['sabre', 'rifle', 'trench', 'flak']],
        [5, 'Doctor Ames, by Referral', 'Discretion, and a very clean table.', ['bag', 'morphine', 'salts']],
        [5, 'Ravensworth Fine Foods', 'Everything is in a basket with a ribbon on it.', ['steak', 'oysters', 'chocolates', 'fizz']],
        [6, 'The Armoury at the Meridian', 'Take the lift to the floor that is not numbered.', ['typewriter', 'browning', 'elephant', 'ballistic', 'bombsuit']],
        [6, 'Room Service', 'At any hour, with a silver lid.', ['steak', 'fizz', 'oysters', 'morphine', 'cake']],
    ],
    // [name, who runs it, description, ranks]; a rank is [title, pay a day, then IQ, labour, strength gained a day, then IQ, labour, strength needed]
    'jobs' => [
        ['Harbour Yard', 'Lorna Pike', 'Lifting what comes off the boats. Hard on the back, good for the shoulders.', [['Ballast Shifter', 350, 0, 3, 1, 0, 0, 0], ['Docker', 900, 0, 6, 2, 0, 50, 20], ['Winchman', 2400, 0, 12, 4, 15, 220, 80], ['Gang Foreman', 6500, 1, 25, 8, 30, 900, 300], ['Yard Boss', 16000, 2, 50, 15, 70, 3200, 900], ['Harbour Master', 36000, 3, 90, 25, 140, 9000, 2000]]],
        ['Blue Door Club', 'Eddie Marsh', 'Standing outside a door and deciding who comes in. Mostly it is about how you stand.', [['Glass Collector', 380, 0, 1, 2, 0, 0, 0], ['Doorman', 1000, 0, 2, 6, 0, 10, 60], ['Head Doorman', 2700, 0, 4, 12, 12, 40, 260], ['Floor Manager', 7000, 1, 8, 24, 30, 120, 1000], ['Club Manager', 17000, 2, 15, 45, 80, 300, 3400]]],
        ['Evening Courier', 'Ida Fenn', 'A newspaper. It prints what it can prove and implies the rest.', [['Tea and Errands', 300, 1, 1, 0, 0, 0, 0], ['Copy Runner', 850, 1, 2, 0, 16, 0, 0], ['Crime Reporter', 2300, 2, 3, 0, 35, 0, 0], ['Columnist', 6200, 3, 4, 0, 75, 0, 0], ['Night Editor', 15500, 4, 6, 0, 150, 0, 0], ['Editor', 34000, 5, 8, 0, 290, 0, 0]]],
        ['Marlow Garage', 'Chester Marlow', 'Cars come in one colour and go out another.', [['Sweeper', 360, 0, 2, 1, 0, 12, 0], ['Mechanic', 1100, 1, 7, 1, 18, 80, 20], ['Panel Beater', 3000, 1, 14, 5, 28, 350, 150], ['Chief Mechanic', 7600, 2, 28, 8, 55, 1400, 400], ['Partner', 19000, 3, 50, 12, 120, 4500, 1000]]],
        ['St Brides Infirmary', 'Sister Agnes', 'Long corridors, short staff, and a great many falls down stairs.', [['Porter', 500, 1, 2, 1, 22, 30, 15], ['Orderly', 1500, 1, 4, 2, 40, 100, 50], ['Ambulance Driver', 3900, 2, 8, 4, 70, 300, 150], ['Registrar', 11000, 4, 8, 2, 160, 400, 150], ['Surgeon', 27000, 6, 10, 2, 320, 600, 200]]],
        ['City Hall', 'Percival Stroud', 'Forms, favours, and the forms you fill in to receive a favour.', [['Filing Clerk', 1300, 1, 2, 0, 40, 60, 0], ['Permits Officer', 4200, 2, 4, 0, 90, 150, 0], ['Private Secretary', 12500, 4, 6, 0, 190, 400, 0], ['Fixer', 31000, 6, 10, 4, 360, 1000, 500]]],
    ],
    // [name, cost, days, strength, guard, labour, agility, IQ, description]
    'courses' => [
        ['How to Read a Balance Sheet', 300, 1, 0, 0, 0, 0, 5, 'One evening. By the end of it you will know when a number is lying.'],
        ['Lifting Without Regret', 300, 1, 4, 0, 10, 0, 0, 'Bend the knees. That is most of it, but they make you do it all night.'],
        ['Boxing for Beginners', 900, 2, 15, 5, 0, 8, 0, 'Two nights above a stable. The horses have seen better.'],
        ['Shorthand and Typing', 1500, 3, 0, 0, 5, 0, 12, 'Write down what they say as fast as they regret it.'],
        ['Locks and How They Feel', 3500, 3, 0, 0, 0, 25, 6, 'Taught by a retired locksmith, in the dark, with the radio on.'],
        ['Bookkeeping', 7000, 4, 0, 0, 10, 0, 25, 'Both columns. How to make them agree, and how to stop them.'],
        ['Rigging and Knots', 8000, 4, 20, 0, 60, 10, 0, 'If it holds a crane it will hold anything you are likely to tie up.'],
        ['Judo', 15000, 5, 20, 70, 0, 40, 0, 'The art of letting the other fellow do the work.'],
        ['Engines', 22000, 5, 10, 0, 100, 0, 20, 'What is wrong with it, how to fix it, and how to make it wrong again.'],
        ['Contract Law', 45000, 7, 0, 0, 0, 0, 60, 'Every promise has a back door. This is a map of them.'],
        ['Anatomy', 80000, 8, 0, 100, 0, 0, 60, 'Where everything is, and what happens if it is moved.'],
        ['Fencing', 100000, 8, 140, 0, 0, 180, 0, 'With swords. For the other kind, ask at the pawnbroker.'],
        ['Chemistry After Dark', 180000, 10, 0, 0, 80, 0, 110, 'The college thinks the building is empty. Bring your own goggles.'],
        ['Practical Politics', 450000, 14, 0, 60, 120, 0, 200, 'Who to thank, who to blame, and which hand to keep on the table.'],
    ],
];
