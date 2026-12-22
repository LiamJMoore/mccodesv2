<?php
/**
 * The ready-made city, part four: the challenge bots, the jobs a gang can plan together, and the first words in the
 * newspaper and the forums.
 */
return [
    // [name, city, level, strength, agility, guard, weapon, armour, prize for the first win, gender]. Health follows level as a player's does.
    'bots' => [
        ['Dusty Pete', 1, 1, 7, 7, 7, 'bottle', null, 300, 'Male'],
        ['Tuppence', 1, 2, 14, 14, 13, 'trouserbelt', 'newspapers', 800, 'Female'],
        ['Nell the Knuckle', 1, 3, 26, 24, 24, 'cosh', 'donkey', 1500, 'Female'],
        ['Mackerel Joan', 2, 5, 60, 60, 60, 'chain', 'cardigan', 3500, 'Female'],
        ['Stoker Bill', 2, 6, 95, 80, 100, 'bat', 'leather', 6000, 'Male'],
        ['Father Quill', 3, 8, 175, 190, 170, 'gaff', 'leather', 12000, 'Male'],
        ['The Quiet Twin', 3, 10, 280, 320, 250, 'crowbar', 'oilskin', 20000, 'Female'],
        ['The Upholsterer', 3, 12, 450, 480, 450, 'cleaver', 'padded', 32000, 'Male'],
        ['Foreman Grice', 4, 15, 850, 700, 850, 'snub', 'overcoat', 50000, 'Male'],
        ['Big Dot Slater', 4, 18, 1300, 1100, 1400, 'sledge', 'despatch', 85000, 'Female'],
        ['Madame Orsini', 3, 20, 1700, 2100, 1600, 'sawnoff', 'stab', 120000, 'Female'],
        ['The Croquet Captain', 5, 24, 4000, 4200, 3800, 'blunderbuss', 'stab', 200000, 'Male'],
        ['Captain Ravensworth', 5, 28, 8500, 9000, 8500, 'sabre', 'plated', 300000, 'Male'],
        ['Keeper Voss', 7, 32, 18000, 15000, 19000, 'harpoon', 'diving', 450000, 'Male'],
        ['Nine Count Rossi', 6, 36, 31000, 34000, 29000, 'trench', 'flak', 700000, 'Male'],
        ['The Champion of Port Meridian', 6, 40, 55000, 55000, 52000, 'typewriter', 'ballistic', 1000000, 'Female'],
        ['Proctor Lune', 8, 46, 100000, 115000, 95000, 'proctor', 'breastplate', 1500000, 'Female'],
        ['Auntie Furnace', 9, 54, 220000, 180000, 220000, 'riotgun', 'boiler', 2300000, 'Female'],
        ['The Convalescent', 10, 62, 380000, 380000, 360000, 'alpine', 'fur', 3400000, 'Male'],
        ['The Undersecretary', 11, 70, 600000, 640000, 580000, 'bodyguard', 'minister', 5000000, 'Male'],
        ['Commodore Tarn', 12, 79, 1050000, 900000, 1100000, 'deckgun', 'turret', 7500000, 'Female'],
        ['Maestro Valcourt', 13, 88, 1600000, 1800000, 1500000, 'longsword', 'tourney', 11000000, 'Male'],
        ['The Auctioneer', 13, 94, 2100000, 2100000, 2100000, 'pair', 'ninesilk', 14000000, 'Female'],
        ['Nobody in Particular', 14, 100, 2800000, 3000000, 2800000, 'repeater', 'greysuit', 20000000, 'Male'],
    ],
    // [name, members needed, least, most, how it starts, it works, it fails]; {muny} is the takings
    'gang_crimes' => [
        ['Rob the Wages Van', 2, 4000, 12000, 'Friday, ten past nine, the corner where it has to slow down. ', 'It slows down. The gang takes ${muny} and leaves the driver his sandwiches.', 'It does not slow down. You all learn how far a van can see.'],
        ['Kidnap a Racing Pigeon', 3, 8000, 22000, 'He is worth more than the house he lives in, and three of you have brought corn. ', 'He goes quietly. The owner pays ${muny}, and the bird is home before the money is.', 'He goes quickly. That is what he is famous for.'],
        ['Take the Jewellers on Old Street', 4, 15000, 40000, 'One in the front asking about rings, one in the alley, two on the roof. ', 'The one asking about rings buys one, for cover. The gang clears ${muny}.', 'The one asking about rings gets engaged. Nobody else got in.'],
        ['Hold Up the Night Tram', 5, 22000, 62000, 'One to drive, one to ring the bell, three to go down the aisle with a hat. ', 'Forty passengers and ${muny}. Two of them ask if you do this every Thursday.', 'It is on rails. Nobody had thought about how you would get away.'],
        ['Steal the Cup Before the Final', 6, 32000, 85000, 'It is solid silver, it is in a sports shop window, and it is guarded by a cardboard goalkeeper. ', 'They play for a biscuit tin and nobody in the stands can tell. The gang is ${muny} better off.', 'It is the replica. The real one is at the engraver, having somebody else\'s name put on it.'],
        ['Unload the Saltgate Freighter', 7, 40000, 110000, 'She is in for one tide, and the night watch has been sent a cake. ', 'By dawn she is riding four feet higher. ${muny} for the vault.', 'The night watch does not care for cake.'],
        ['Print the Winning Ticket', 8, 60000, 160000, 'Eight people, one press, and a man at the lottery office who has stopped caring. ', 'A complete stranger wins, and shares ${muny} with seven other complete strangers.', 'The ink runs. The winning number is a small blue lake.'],
        ['The First National', 10, 120000, 300000, 'Ten people, ten watches, one map drawn on the back of a menu. ', 'In at nine, out at nine fourteen. ${muny}, and a very good lunch.', 'Nine watches agree. That is the trouble with ten people.'],
        ['Buy a Jury', 12, 180000, 420000, 'Twelve good men and true. There are twelve of you as well, which makes the seating easy. ', 'Not guilty on all counts, and they apologise to him. ${muny} from a grateful client.', 'Eleven of them stay bought. The twelfth is a schoolteacher, and she has questions.'],
        ['The Slagworth Gold Train', 14, 300000, 700000, 'A mile of trucks, all marked Coal. Thirteen of them are telling the truth. ', 'The fourteenth is very hard to lift. ${muny}, and everybody has a bad back until spring.', 'You empty thirteen trucks. The sun comes up. The fourteenth goes by.'],
        ['Take the Grand Hotel for a Weekend', 17, 500000, 1200000, 'Seventeen new staff start on Friday, with excellent references, from each other. ', 'By Sunday night the only thing left in the safe is the breakfast menu. ${muny}.', 'It is the busiest weekend of the year. By Sunday you are too tired to steal anything, and they offer you all contracts.'],
        ['Borrow the Fleet', 20, 900000, 2200000, 'Twenty people, twenty borrowed uniforms, and a tide that will not wait for paperwork. ', 'She is back at her mooring by Monday with a new coat of paint and an empty hold. ${muny} for the vault.', 'Somebody salutes with the wrong hand. The whole harbour goes quiet.'],
    ],
    'news' => 'THE EVENING COURIER. Rain expected, and a wet street keeps its secrets. The last train was on time and so were several people waiting for it. Police say the matter of the telephone boxes is under control. The telephone boxes were not available for comment.',
    'forums' => [['The Lantern', 'Pull up a stool. Talk about anything.'], ['Lost and Found', 'Buying, selling, swapping, no questions.'], ['Ask Mags', 'New in town? Somebody here has made the same mistake.']],
];
