<?php
declare(strict_types=1);

/**
 * What can be believed about whoever is above everybody (engine/mods/Faith.php). None of it is about anything outside the game. For each: what it holds, whom it suits by trade and by
 * temper, and what it makes of things that happen: above nothing they hold to it more, under nothing less. The numbers are small whole ones, see faith_suits() and faith_felt().
 * Things that happen: flood, sick, cured, taxed, eased (a Hall that asks much, or little), squeezed, spared (the old man's cut, high or low), answered, refused, sign, silence (a prayer
 * nobody heard), good, bad (an omen), feast, shame (a preacher found out), feud.
 */
return [
    'owed' => ['name' => 'Everything is owed', 'holds' => 'The old man built the city and lent it out. Whatever goes wrong is the interest.', 'one' => 'a payer', 'many' => 'payers', 'at' => 'counter',
        'trades' => ['books' => 14, 'broker' => 12, 'pawn' => 12, 'organ' => 6, 'watch' => 8, 'tailor' => 5, 'docks' => -6, 'grease' => -5, 'boxer' => -4],
        'tempers' => ['nervy' => 14, 'proud' => 4, 'cold' => 6, 'hot' => -10, 'sly' => -4, 'kind' => 2],
        'feels' => ['flood' => 8, 'sick' => 6, 'cured' => 5, 'taxed' => -2, 'eased' => 2, 'squeezed' => -12, 'spared' => 8, 'answered' => 14, 'refused' => 3, 'sign' => 8, 'silence' => -2, 'good' => 8, 'bad' => 9, 'feast' => 5, 'shame' => -14, 'feud' => 3]],
    'landlord' => ['name' => 'He is only a landlord', 'holds' => 'There is a man, he takes a cut, and he is as far above you as the second floor. Mend your own roof and help next door with theirs.', 'one' => 'a tenant', 'many' => 'tenants', 'at' => 'meeting room',
        'trades' => ['docks' => 14, 'grease' => 12, 'press' => 12, 'butcher' => 6, 'cab' => 8, 'boxer' => 4, 'broker' => -8, 'pawn' => -6, 'organ' => -8],
        'tempers' => ['hot' => 13, 'kind' => 8, 'cold' => 3, 'nervy' => -9, 'proud' => 2, 'sly' => 1],
        'feels' => ['flood' => 6, 'sick' => 3, 'cured' => 3, 'taxed' => 6, 'eased' => -2, 'squeezed' => 14, 'spared' => -6, 'answered' => 6, 'refused' => 5, 'sign' => -5, 'silence' => 4, 'good' => -4, 'bad' => -3, 'feast' => 7, 'shame' => -12, 'feud' => 5]],
    'waits' => ['name' => 'Somebody better is coming', 'holds' => 'Nobody up there yet. There will be, and there will be a train, and you will want to have packed.', 'one' => 'a passenger', 'many' => 'passengers', 'at' => 'waiting room',
        'trades' => ['nurse' => 14, 'organ' => 14, 'watch' => 8, 'cab' => 5, 'tailor' => 6, 'bar' => 5, 'cards' => 6, 'fence' => -8, 'broker' => -6, 'butcher' => -5],
        'tempers' => ['kind' => 13, 'nervy' => 7, 'cold' => 3, 'proud' => -5, 'sly' => -5, 'hot' => 1],
        'feels' => ['flood' => 9, 'sick' => 8, 'cured' => 6, 'taxed' => 4, 'eased' => -2, 'squeezed' => 6, 'spared' => -3, 'answered' => 13, 'refused' => -6, 'sign' => 13, 'silence' => -4, 'good' => 11, 'bad' => 5, 'feast' => 6, 'shame' => -12, 'feud' => -3]],
    'sums' => ['name' => 'Somebody is counting', 'holds' => 'It is all being written down, by somebody with good handwriting, and it will be read out.', 'one' => 'a clerk', 'many' => 'clerks', 'at' => 'reading room',
        'trades' => ['books' => 13, 'press' => 8, 'cards' => 9, 'pawn' => 7, 'watch' => 7, 'fence' => -7, 'bar' => -5],
        'tempers' => ['cold' => 14, 'nervy' => 8, 'proud' => 3, 'sly' => -10, 'hot' => -7, 'kind' => 1],
        'feels' => ['flood' => 3, 'sick' => 3, 'cured' => 3, 'taxed' => 5, 'eased' => 1, 'squeezed' => 4, 'spared' => 2, 'answered' => 10, 'refused' => 6, 'sign' => 9, 'silence' => 1, 'good' => 6, 'bad' => 8, 'feast' => 2, 'shame' => -16, 'feud' => 2]],
    'tide' => ['name' => 'It all comes back', 'holds' => 'The river takes it out and the river brings it in. Leave the door on the latch and do not own a carpet.', 'one' => 'a bather', 'many' => 'bathers', 'at' => 'boathouse',
        'trades' => ['docks' => 13, 'fence' => 11, 'bar' => 8, 'cab' => 6, 'butcher' => 5, 'tailor' => -6, 'books' => -8],
        'tempers' => ['kind' => 7, 'sly' => 9, 'cold' => 5, 'hot' => 2, 'nervy' => -8, 'proud' => -4],
        'feels' => ['flood' => 16, 'sick' => -2, 'cured' => 5, 'taxed' => 1, 'eased' => 1, 'squeezed' => 2, 'spared' => 2, 'answered' => 9, 'refused' => 1, 'sign' => 10, 'silence' => 2, 'good' => 9, 'bad' => 6, 'feast' => 8, 'shame' => -9, 'feud' => -2]],
    'lamp' => ['name' => 'The light is on upstairs', 'holds' => 'Somebody is in. You can see it from the bridge, late, when everybody else has gone to bed. That is enough to be going on with.', 'one' => 'a lamplighter', 'many' => 'lamplighters', 'at' => 'lamp room',
        'trades' => ['watch' => 14, 'nurse' => 9, 'cards' => 8, 'organ' => 7, 'boxer' => 7, 'grease' => -4, 'broker' => -4],
        'tempers' => ['proud' => 12, 'nervy' => 6, 'kind' => 5, 'hot' => 5, 'cold' => -8, 'sly' => -5],
        'feels' => ['flood' => 2, 'sick' => 4, 'cured' => 6, 'taxed' => 2, 'eased' => 1, 'squeezed' => 1, 'spared' => 4, 'answered' => 12, 'refused' => -4, 'sign' => 16, 'silence' => -5, 'good' => 13, 'bad' => 9, 'feast' => 5, 'shame' => -13, 'feud' => 2]],
];
