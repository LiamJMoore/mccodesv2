<?php
declare(strict_types=1);

/**
 * LMCodes: what the streets are called that residents live in (among_address() in engine/mods/Among.php). Each city takes twenty-four of the first
 * list in a row, from a place of its own in it, and what kind of street it is comes from the second. Plain ASCII, and nobody's real address.
 * Only ever add to the end of 'names' in steps that keep the count above MCC_AMONG_STREETS: changing it renames streets people live in.
 */
return [
    'names' => ['Tallow', 'Copperas', 'Larder', 'Widow', 'Button', 'Pilchard', 'Threadgold', 'Sexton', 'Bellrope', 'Cinder', 'Mangle', 'Ferryman', 'Halfpenny', 'Quince', 'Lantern', 'Osier', 'Gutter', 'Pewter', 'Sorrel', 'Cooper', 'Fiddler',
        'Marrow', 'Drover', 'Tinker', 'Vinegar', 'Hatpin', 'Bramble', 'Kettle', 'Plover', 'Anvil', 'Needle', 'Oyster', 'Chandler', 'Spindle', 'Barrow', 'Mustard', 'Rushlight', 'Dolly', 'Treacle', 'Weir', 'Ropewalk', 'Magpie', 'Starch',
        'Brickfield', 'Lamplighter', 'Dovecote', 'Horseshoe', 'Tenter', 'Coalhole', 'Bishop', 'Almond', 'Saddler', 'Thimble', 'Eel', 'Gooseberry', 'Nightjar', 'Pepper', 'Scullery', 'Turnpike', 'Wicket'],
    'kinds' => ['Street', 'Row', 'Lane', 'Terrace', 'Street', 'Buildings', 'Rise', 'Street', 'Yard', 'Road', 'Court'],
];
