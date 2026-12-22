<?php
/**
 * The ready-made city, part two: things (the first of them: the rest are in more/). key => [type, name, buy price, sell price, description, extras].
 * A buy price of 0 means it is in no shop: it comes from a crime or the workshop. Extras: 'weapon' and 'armor' are
 * their strength; 'does' is up to three effects, [what, how much], where "50%" is a share of the player's maximum.
 *
 * Prices follow what a player has by then (tools/dev/economy.php prints it). A weapon hits for about 1.5 times its
 * strength between equals and armour takes its own strength off that, so armour is kept to about half the weapon of
 * the same price.
 *
 * Nothing in a shop gives brave, however good the drink: the later crimes would turn it straight back into money.
 */
return [
    'types' => ['food' => 'Food and Drink', 'melee' => 'Blades and Clubs', 'gun' => 'Firearms', 'armour' => 'Armour', 'medical' => 'Medical', 'part' => 'Parts', 'keep' => 'Collectibles',
        'tonic' => 'Favours and Learning', 'gift' => 'Gifts', 'heirloom' => 'Heirlooms'],
    'items' => [
        'doughnut' => ['food', 'Jam Doughnut', 60, 20, 'Baked yesterday, but only just.', ['does' => [['hp', 15], ['energy', 1]]]],
        'coffee' => ['food', 'Black Coffee', 180, 60, 'Two of these and the wallpaper starts taking sides.', ['does' => [['energy', 2]]]],
        'sandwich' => ['food', 'Egg Sandwich', 400, 150, 'It keeps you going, chiefly by reputation.', ['does' => [['energy', 4]]]],
        'cigarettes' => ['food', 'Packet of Cigarettes', 250, 90, 'Something to do with your hands while you wait.', ['does' => [['will', 15]]]],
        'whisky' => ['food', 'Nip of Whisky', 450, 170, 'Everything seems like a better idea. Some of it is.', ['does' => [['will', 32], ['hp', -5]]]],
        'pie' => ['food', 'Steak and Kidney Pie', 750, 300, 'The steak is a matter of opinion.', ['does' => [['energy', 6], ['hp', 20]]]],
        'chocolates' => ['food', 'Box of Chocolates', 900, 350, 'For somebody else. That was the plan.', ['does' => [['will', 60]]]],
        'rum' => ['food', 'Dock Rum', 1300, 500, 'Strong enough to clean an anchor with. It has been.', ['does' => [['hospital', -18], ['hp', -20]]]],
        'steak' => ['food', 'Steak Dinner', 1600, 650, 'With a napkin, and a knife you are asked to give back.', ['does' => [['energy', 12], ['hp', 60]]]],
        'cake' => ['food', 'Cake With a File in It', 1800, 700, 'A light sponge. The middle is a little firm.', ['does' => [['jail', -20]]]],
        'oysters' => ['food', 'Dozen Oysters', 3000, 1200, 'Best not to think about the thirteenth.', ['does' => [['energy', 18], ['will', 40]]]],
        'fizz' => ['food', 'Bottle of Fizz', 5000, 2000, 'It makes a small noise and you make a large decision.', ['does' => [['will', 220], ['energy', 6]]]],

        'plasters' => ['medical', 'Tin of Plasters', 80, 30, 'For small mistakes.', ['does' => [['hp', 30]]]],
        'bandage' => ['medical', 'Roll of Bandage', 300, 110, 'Clean, or near enough.', ['does' => [['hp', '25%']]]],
        'salts' => ['medical', 'Smelling Salts', 700, 260, 'You sit up saying something you will not be told about.', ['does' => [['hospital', -10]]]],
        'bag' => ['medical', 'Doctors Bag', 3800, 1400, 'The doctor has not asked for it back.', ['does' => [['hospital', -30], ['hp', '50%']]]],
        'morphine' => ['medical', 'Morphine', 9000, 3500, 'It still hurts. You just stop taking it personally.', ['does' => [['hospital', -75]]]],
        'penicillin' => ['medical', 'Penicillin', 0, 1200, 'Worth more than gold, and it does not dent.', ['does' => [['hospital', -45], ['hp', '100%']]]],
        'willpower' => ['medical', 'Will Potion', 0, 5000, 'No label. It tastes of the day before an exam.', ['does' => [['will', '100%']]]],

        'bottle' => ['melee', 'Broken Bottle', 90, 20, 'Half of a very short argument.', ['weapon' => 4]],
        'cosh' => ['melee', 'Leather Cosh', 400, 160, 'Fits in a sleeve and says very little.', ['weapon' => 7]],
        'flick' => ['melee', 'Flick Knife', 1400, 600, 'Half of what it does is the noise.', ['weapon' => 10]],
        'bat' => ['melee', 'Baseball Bat', 3800, 1700, 'Nobody round here plays baseball.', ['weapon' => 14]],
        'nailbat' => ['melee', 'Bat With Nails', 0, 2600, 'Somebody looked at a bat and thought it was too subtle.', ['weapon' => 18]],
        'boathook' => ['melee', 'Boathook', 8000, 3600, 'Eight feet of keeping your distance.', ['weapon' => 18]],
        'crowbar' => ['melee', 'Crowbar', 13000, 6000, 'Opens doors, crates and discussions.', ['weapon' => 21]],
        'swordcane' => ['melee', 'Sword Cane', 0, 7000, 'For the walk home.', ['weapon' => 24]],
        'machete' => ['melee', 'Machete', 24000, 11000, 'There is no jungle for a thousand miles. You are not asked.', ['weapon' => 26]],
        'axe' => ['melee', 'Fire Axe', 60000, 27000, 'In case of emergency. You are the emergency.', ['weapon' => 35]],
        'sabre' => ['melee', 'Cavalry Sabre', 210000, 95000, 'It has been in one family since the last time they lost.', ['weapon' => 54]],

        'zip' => ['gun', 'Zip Gun', 17000, 7500, 'A pipe, a nail and an act of faith.', ['weapon' => 23]],
        'snub' => ['gun', 'Snub Revolver', 38000, 17000, 'Not accurate. Neither is the person holding it.', ['weapon' => 30]],
        'silenced' => ['gun', 'Silenced Revolver', 0, 32000, 'It sounds like a book being closed.', ['weapon' => 38]],
        'sawnoff' => ['gun', 'Sawn-off Shotgun', 95000, 43000, 'Shortened for the overcoat trade.', ['weapon' => 41]],
        'service' => ['gun', 'Service Pistol', 150000, 68000, 'Left the army a little before its owner did.', ['weapon' => 47]],
        'backstreet' => ['gun', 'Backstreet Automatic', 0, 90000, 'Four other guns, in agreement.', ['weapon' => 52]],
        'trench' => ['gun', 'Trench Gun', 360000, 160000, 'For clearing a room, a corridor, or a schedule.', ['weapon' => 64]],
        'rifle' => ['gun', 'Hunting Rifle', 800000, 360000, 'The stag never knew. That was the point of the stag.', ['weapon' => 82]],
        'typewriter' => ['gun', 'Chicago Typewriter', 1800000, 800000, 'Ninety words a minute, all of them the same.', ['weapon' => 105]],
        'browning' => ['gun', 'Belt-fed Machine Gun', 4500000, 2000000, 'It comes with its own table.', ['weapon' => 135]],
        'elephant' => ['gun', 'Elephant Gun', 11000000, 5000000, 'There is a bruise in the shape of the last owner.', ['weapon' => 170]],

        'donkey' => ['armour', 'Donkey Jacket', 280, 110, 'Thick, damp and hard to stab in a hurry.', ['armor' => 2]],
        'leather' => ['armour', 'Leather Jacket', 1600, 700, 'It has been in more fights than you have.', ['armor' => 4]],
        'oilskin' => ['armour', 'Double Oilskin', 7000, 3100, 'Blades slide off it. So does rain, some days.', ['armor' => 8]],
        'padded' => ['armour', 'Padded Waistcoat', 20000, 9000, 'You look well fed and hit well padded.', ['armor' => 12]],
        'overcoat' => ['armour', 'Lined Overcoat', 55000, 25000, 'The lining is mostly newspaper and partly steel.', ['armor' => 17]],
        'sewnplate' => ['armour', 'Overcoat With Plates', 0, 38000, 'It hangs badly and it stops a knife.', ['armor' => 22]],
        'stab' => ['armour', 'Foundry Apron', 110000, 50000, 'Made to stop molten iron. Little else is as rude.', ['armor' => 23]],
        'plated' => ['armour', 'Plated Vest', 260000, 115000, 'Sit down slowly.', ['armor' => 30]],
        'flak' => ['armour', 'Flak Vest', 650000, 290000, 'Returned from the war in better order than most.', ['armor' => 40]],
        'ballistic' => ['armour', 'Ballistic Vest', 2200000, 1000000, 'As worn by ministers who say they are not worried.', ['armor' => 56]],
        'bombsuit' => ['armour', 'Bomb Disposal Suit', 7500000, 3400000, 'You cannot run in it. You will not need to.', ['armor' => 78]],

        'nails' => ['part', 'Bag of Nails', 120, 40, 'Three inch. Always one more than you need, and then one less.', []],
        'cloth' => ['part', 'Bolt of Cloth', 300, 110, 'Good wool. Hides a great deal.', []],
        'spirits' => ['part', 'Surgical Spirit', 350, 130, 'Not for drinking, says the label. The label has met people.', []],
        'spring' => ['part', 'Steel Spring', 1200, 300, 'Small, strong and always under something else.', []],
        'tube' => ['part', 'Threaded Tube', 4000, 1700, 'A plumber would not recognise the thread.', []],
        'plate' => ['part', 'Steel Plate', 6000, 2600, 'Cut to a size that happens to be yours.', []],
        'gunparts' => ['part', 'Crate of Gun Parts', 18000, 8000, 'Everything but the instructions.', []],

        'umbrella' => ['keep', 'Good Umbrella', 0, 60, 'Initials on the handle. Not yours.', []],
        'cane' => ['keep', 'Walking Cane', 900, 380, 'Silver band, rubber foot, long memory.', []],
        'lighter' => ['keep', 'Brass Lighter', 0, 150, 'Engraved: to R, for the last time.', []],
        'goldtooth' => ['keep', 'Gold Tooth', 0, 220, 'Somebody will be whistling their esses.', []],
        'carton' => ['keep', 'Carton of Export Cigarettes', 0, 350, 'Not to be sold in this country. Quite.', []],
        'seal' => ['keep', 'Notary Seal', 0, 420, 'Press firmly and it becomes true.', []],
        'silvercase' => ['keep', 'Silver Cigarette Case', 0, 900, 'There is a dent in it the size of a lucky escape.', []],
        'miniature' => ['keep', 'Painted Miniature', 0, 1500, 'A great aunt, disapproving in oils.', []],
        'pearl' => ['keep', 'Single Black Pearl', 0, 2400, 'The rest of the string is looking for it.', []],
        'chip' => ['keep', 'Thousand Dollar Chip', 0, 1000, 'From the Meridian. They will want to know how you came by it.', []],
    ],
    // the workshop: [name, makes, how many, level, fee, needs]
    'recipes' => [
        ['Rolled Bandages', 'bandage', 2, 1, 0, ['cloth' => 1, 'spirits' => 1]],
        ['Bat, Improved', 'nailbat', 1, 3, 800, ['bat' => 1, 'nails' => 4]],
        ['Baking for a Friend', 'cake', 1, 4, 100, ['doughnut' => 3, 'spring' => 1]],
        ['Doctors Bag, Assembled', 'bag', 1, 5, 200, ['bandage' => 3, 'salts' => 2, 'spirits' => 1]],
        ['A Cane With a Secret', 'swordcane', 1, 6, 6000, ['cane' => 1, 'flick' => 2, 'spring' => 2]],
        ['Plates in the Lining', 'sewnplate', 1, 10, 9000, ['overcoat' => 1, 'plate' => 3]],
        ['A Quieter Revolver', 'silenced', 1, 10, 15000, ['snub' => 1, 'tube' => 2, 'spring' => 2]],
        ['Four Guns Into One', 'backstreet', 1, 15, 40000, ['gunparts' => 4, 'spring' => 4, 'tube' => 1]],
    ],
];
