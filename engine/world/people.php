<?php
/**
 * The ready-made city, part four: the challenge bots, the jobs a gang can plan together, and the first words in the
 * newspaper and the forums.
 */
return [
    // [name, city, level, strength, agility, guard, weapon, armour, prize for the first win, gender]. Health follows level as a player's does.
    'bots' => [
        ['Dusty Pete', 1, 1, 7, 7, 7, 'bottle', null, 300, 'Male'],
        ['Nell the Knuckle', 1, 3, 26, 24, 24, 'cosh', 'donkey', 1500, 'Female'],
        ['Stoker Bill', 2, 6, 95, 80, 100, 'bat', 'leather', 6000, 'Male'],
        ['The Quiet Twin', 3, 10, 280, 320, 250, 'crowbar', 'oilskin', 20000, 'Female'],
        ['Foreman Grice', 4, 15, 850, 700, 850, 'snub', 'overcoat', 50000, 'Male'],
        ['Madame Orsini', 3, 20, 1700, 2100, 1600, 'sawnoff', 'stab', 120000, 'Female'],
        ['Captain Ravensworth', 5, 28, 4600, 4600, 4800, 'sabre', 'plated', 300000, 'Male'],
        ['The Champion of Port Meridian', 6, 40, 16000, 15000, 16000, 'typewriter', 'ballistic', 1000000, 'Female'],
    ],
    // [name, members needed, least, most, how it starts, it works, it fails]; {muny} is the takings
    'gang_crimes' => [
        ['Rob the Wages Van', 2, 4000, 12000, 'Friday, ten past nine, the corner where it has to slow down. ', 'It slows down. The gang takes ${muny} and leaves the driver his sandwiches.', 'It does not slow down. You all learn how far a van can see.'],
        ['Take the Jewellers on Old Street', 4, 15000, 40000, 'One in the front asking about rings, one in the alley, two on the roof. ', 'The one asking about rings buys one, for cover. The gang clears ${muny}.', 'The one asking about rings gets engaged. Nobody else got in.'],
        ['Unload the Saltgate Freighter', 7, 40000, 110000, 'She is in for one tide, and the night watch has been sent a cake. ', 'By dawn she is riding four feet higher. ${muny} for the vault.', 'The night watch does not care for cake.'],
        ['The First National', 10, 120000, 300000, 'Ten people, ten watches, one map drawn on the back of a menu. ', 'In at nine, out at nine fourteen. ${muny}, and a very good lunch.', 'Nine watches agree. That is the trouble with ten people.'],
    ],
    'news' => 'THE EVENING COURIER. Rain expected, and a wet street keeps its secrets. The last train was on time and so were several people waiting for it. Police say the matter of the telephone boxes is under control. The telephone boxes were not available for comment.',
    'forums' => [['The Lantern', 'Pull up a stool. Talk about anything.'], ['Lost and Found', 'Buying, selling, swapping, no questions.'], ['Ask Mags', 'New in town? Somebody here has made the same mistake.']],
];
