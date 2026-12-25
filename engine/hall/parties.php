<?php
// LMCodes: City Hall's parties, all of residents' making, and what residents like in a policy. engine/mods/HallTable.php and ResidentHall.php explain the rules.
return [
/*
 * The parties. stands: said on the page. runs: the two policies they put on a poster, the dearer first. colour: their mark, on a dark page. trades and tempers:
 * how far each pulls a resident to them; the strongest pull is the party somebody is in. builds: the works their Dons sign for, in order. cut: the share of street
 * crime they are easy with.
 */
'parties' => [
    'rate' => ['name' => 'The Day Rate', 'stands' => 'A day\'s pay, on the day, in the hand. Everything else can be argued about at work.', 'runs' => ['wage', 'school'], 'colour' => '#D8793F', 'builds' => ['cranes', 'legal', 'lamps', 'library', 'gloves'], 'cut' => 3,
        'trades' => ['docks' => 4, 'grease' => 3, 'cab' => 2, 'butcher' => 2, 'nurse' => 2, 'press' => 2, 'tailor' => 2, 'bar' => 1], 'tempers' => ['kind' => 2, 'proud' => 1, 'cold' => 1]],
    'gate' => ['name' => 'The Locked Gate', 'stands' => 'Home by ten, and somebody to write down who was not.', 'runs' => ['curfew', 'school'], 'colour' => '#7FA3C7', 'builds' => ['lamps', 'library', 'legal', 'cranes', 'gloves'], 'cut' => 5,
        'trades' => ['watch' => 4, 'organ' => 4, 'books' => 3, 'tailor' => 2, 'nurse' => 2, 'pawn' => 1, 'press' => 1], 'tempers' => ['nervy' => 3, 'cold' => 2]],
    'door' => ['name' => 'The Back Door', 'stands' => 'Goods in, goods out, and nobody asks to see the paper with the stamp on it.', 'runs' => ['port', 'blind'], 'colour' => '#6FB58A', 'builds' => ['cranes', 'legal', 'library', 'lamps', 'gloves'], 'cut' => 1,
        'trades' => ['fence' => 4, 'broker' => 4, 'pawn' => 4, 'books' => 2, 'cab' => 1, 'cards' => 1], 'tempers' => ['sly' => 3, 'cold' => 1]],
    'bell' => ['name' => 'The Ninth Bell', 'stands' => 'Settle it in the open, with a referee, and shake hands if you still can.', 'runs' => ['fights', 'season'], 'colour' => '#D25C5C', 'builds' => ['gloves', 'lamps', 'cranes', 'legal', 'library'], 'cut' => 3,
        'trades' => ['boxer' => 5, 'butcher' => 3, 'grease' => 3, 'docks' => 3, 'cards' => 2, 'watch' => 1], 'tempers' => ['hot' => 3, 'proud' => 3]],
    'lamp' => ['name' => 'The Low Lamp', 'stands' => 'Nobody was ever improved by a cell, a siren or a bright light.', 'runs' => ['amnesty', 'blind'], 'colour' => '#C9A24A', 'builds' => ['legal', 'lamps', 'library', 'gloves', 'cranes'], 'cut' => 0,
        'trades' => ['bar' => 4, 'cards' => 4, 'press' => 3, 'nurse' => 3, 'cab' => 3, 'organ' => 1], 'tempers' => ['kind' => 2, 'sly' => 2, 'nervy' => 1]],
],
/* How two of them get on, from -2 (would sooner sit on the pavement) to 2. The keys are in the order above. */
'between' => ['rate/gate' => 1, 'rate/door' => -1, 'rate/bell' => 1, 'rate/lamp' => 2, 'gate/door' => 0, 'gate/bell' => -2, 'gate/lamp' => -1, 'door/bell' => 1, 'door/lamp' => 2, 'bell/lamp' => 0],
/* What a temper adds to the cut of a Don who has it, and how many in a hundred of them go back on the poster. */
'cut' => ['hot' => 2, 'cold' => 1, 'sly' => 3, 'proud' => 1, 'kind' => -2, 'nervy' => 0],
'breaks' => ['hot' => 20, 'cold' => 10, 'sly' => 40, 'proud' => 5, 'kind' => 4, 'nervy' => 25],
/* In how many of a thousand days there is a scandal with one in office. */
'scandal' => ['hot' => 45, 'cold' => 15, 'sly' => 60, 'proud' => 30, 'kind' => 12, 'nervy' => 20],
/* What residents make of a policy, by what they do for a living and by how they are made. Nothing said is nothing felt. */
'likes' => [
    'wage' => ['docks' => 3, 'grease' => 3, 'nurse' => 3, 'cab' => 2, 'butcher' => 2, 'press' => 2, 'watch' => 2, 'tailor' => 1, 'bar' => 1, 'broker' => -2, 'cards' => -1, 'kind' => 2, 'proud' => 1],
    'port' => ['fence' => 3, 'broker' => 3, 'pawn' => 2, 'cab' => 1, 'books' => 1, 'docks' => -1, 'watch' => -1, 'sly' => 3, 'cold' => 1],
    'blind' => ['bar' => 3, 'cards' => 3, 'fence' => 2, 'pawn' => 1, 'watch' => -2, 'nurse' => -1, 'sly' => 2, 'hot' => 1],
    'curfew' => ['watch' => 3, 'nurse' => 3, 'organ' => 3, 'tailor' => 2, 'books' => 1, 'bar' => -3, 'cards' => -2, 'cab' => -1, 'nervy' => 3, 'kind' => 1, 'cold' => 1, 'hot' => -1],
    'fights' => ['boxer' => 4, 'butcher' => 2, 'grease' => 2, 'docks' => 1, 'organ' => -2, 'nurse' => -1, 'hot' => 3, 'proud' => 2, 'nervy' => -2],
    'amnesty' => ['bar' => 2, 'cards' => 2, 'press' => 2, 'nurse' => 1, 'cab' => 1, 'watch' => -2, 'kind' => 3, 'nervy' => 1, 'cold' => -1],
    'school' => ['press' => 3, 'organ' => 3, 'books' => 3, 'tailor' => 1, 'nurse' => 1, 'boxer' => -1, 'cold' => 2, 'kind' => 1],
    'season' => ['boxer' => 2, 'cards' => 1, 'fence' => 1, 'watch' => 1, 'nurse' => -2, 'organ' => -1, 'hot' => 2, 'proud' => 2, 'sly' => 1, 'nervy' => -3],
],
/* The crowd a trade is at home with (engine/hall/folk.php), nearest first. */
'crowds' => ['docks' => ['docks', 'homes'], 'bar' => ['night', 'homes'], 'books' => ['letters', 'shops'], 'cab' => ['night', 'docks'], 'tailor' => ['shops', 'homes'], 'grease' => ['docks', 'ring'], 'nurse' => ['homes', 'night'], 'press' => ['letters', 'docks'],
    'watch' => ['docks', 'homes'], 'fence' => ['shops', 'night'], 'cards' => ['night', 'ring'], 'broker' => ['shops', 'letters'], 'pawn' => ['shops', 'homes'], 'boxer' => ['ring', 'homes'], 'butcher' => ['shops', 'ring'], 'organ' => ['letters', 'homes']],
];
