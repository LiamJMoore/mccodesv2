<?php
/**
 * LMCodes: what residents call a gang they found themselves, and what it says over the door. All invented, plain ASCII, escaped when printed.
 * A pattern is a sentence with holes in it: {adj}, {noun} (one of them), {nouns}, {place}, {lot}, {num}, {day}, {trade}, {last} (the founder's own
 * surname) and {city}. resident_gang_name() fills them in, and never gives a name twice.
 */
return [
'patterns' => [
    'The {adj} {nouns}', 'The {adj} {nouns}', 'The {adj} {nouns}', 'The {num} {nouns}', 'The {num} {adj} {nouns}', '{place} {lot}', '{place} {lot}', 'The {place} {nouns}', '{last}\'s {lot}', 'The {last} {lot}', 'The {day} {lot}',
    'The {adj} {lot}', '{noun} and {noun}', 'The {trade} of {place}', '{num} {place}', 'The {day} {nouns}', 'The {noun} {lot}', 'The Other {nouns}', '{last}, {last2} and Sons', 'The Late {nouns}', 'Friends of the {noun}',
],
'adj' => ['Crooked', 'Quiet', 'Tin', 'Damp', 'Patient', 'Second-hand', 'Borrowed', 'Rusty', 'Polite', 'Midnight', 'Velvet', 'Paper', 'Copper', 'Hollow', 'Sleepless', 'Left-handed', 'Unpaid', 'Brass', 'Lucky', 'Sober', 'Grey', 'Ragged', 'Narrow', 'Bent',
    'Smoking', 'Barefoot', 'Winter', 'Idle', 'Salt', 'Forgotten', 'Upstairs', 'Slow', 'Pewter', 'Silent', 'Loose', 'Drowned', 'Wooden', 'Careful', 'Broken', 'Whistling', 'Yellow', 'Iron', 'Threadbare', 'Honest', 'Overdue', 'Spare', 'Tall', 'Chalk',
    'Unsigned', 'Sunday', 'Backstairs', 'Blunt', 'Nameless', 'Gaslit', 'Cold', 'Marble', 'Muddy', 'Wandering', 'Stubborn', 'Thirsty', 'Folded', 'Lead', 'Merry', 'Mended'],
'noun' => ['Lantern', 'Umbrella', 'Magpie', 'Kettle', 'Ledger', 'Bootlace', 'Weathercock', 'Teaspoon', 'Bulldog', 'Barrel', 'Candle', 'Button', 'Hatpin', 'Anvil', 'Heron', 'Parcel', 'Chimney', 'Crowbar', 'Whistle', 'Padlock', 'Lamp-post', 'Herring',
    'Bellows', 'Drainpipe', 'Razor', 'Doorknob', 'Accordion', 'Thimble', 'Ladder', 'Fiddle', 'Jackdaw', 'Pocket Watch', 'Cobble', 'Keyhole', 'Ferret', 'Overcoat', 'Turnstile', 'Bramble', 'Trowel', 'Ratchet', 'Lodger', 'Signalman', 'Card', 'Knuckle',
    'Pigeon', 'Sparrow', 'Gasman', 'Bicycle', 'Tankard', 'Cuff', 'Nightcap', 'Cork', 'Gull', 'Hammer', 'Bandage', 'Sixpence', 'Collar', 'Mongrel', 'Tomcat', 'Badger', 'Poker', 'Bailiff', 'Undertaker', 'Shoehorn'],
'many' => ['Bellows' => 'Bellows', 'Ferret' => 'Ferrets', 'Pocket Watch' => 'Pocket Watches', 'Sixpence' => 'Sixpences', 'Signalman' => 'Signalmen', 'Gasman' => 'Gasmen', 'Herring' => 'Herrings'],
'place' => ['Cooper Street', 'Tanner Row', 'Half Moon Yard', 'Ropewalk', 'Bakehouse Lane', 'Gallery Steps', 'Fishgate', 'North Arches', 'Paradise Court', 'Candle Alley', 'Cable Street', 'Sluice Bridge', 'Gasworks Lane', 'Old Mint', 'Potter\'s Field', 'Canal Side',
    'Wharf Nine', 'Bell Yard', 'Pump Court', 'Ditch Lane', 'Coalhole', 'Vinegar Hill', 'Lockgate', 'Tram Shed', 'Saddler\'s End', 'Foundry Walk', 'Cinder Path', 'Marsh Gate', 'Orchard Row', 'Lower Basin', 'Upper Basin', 'Clock Square', 'Stable Mews', 'Chapel Brow',
    'Weighbridge', 'Pier Two', 'Dogleg Lane', 'Mercy Street', 'Soap Yard', 'Water Lane', 'Back Terrace', 'Fourth Landing', 'Long Shed', 'Timber Dock', 'Rag Market', 'Signal Box', 'Hatter\'s Rents', 'Tollgate', 'Dry Dock', 'Slaughter Lane'],
'lot' => ['Social Club', 'Boys', 'Company', 'Crowd', 'Firm', 'Regulars', 'Outfit', 'Lodge', 'Mob', 'Syndicate', 'Brigade', 'Irregulars', 'Debating Society', 'Relief Fund', 'Rowing Club', 'Concern', 'Family', 'Chapter', 'Committee', 'Allotment Society', 'Benevolent Fund',
    'Watch', 'Crew', 'Darts Team', 'Burial Club', 'Cousins', 'Parliament', 'Union', 'Night School', 'Quartet', 'Tenants', 'Dining Club', 'Table', 'Pack', 'Collection', 'Partnership', 'Lifeboat', 'Reserves', 'Second Team', 'Orchestra'],
'num' => ['Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Eleven', 'Twelve', 'Thirteen', 'Sixteen', 'Nineteen', 'Twenty', 'Thirty', 'Forty', 'Ninety'],
'day' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Half-past Six', 'Small Hours', 'Payday', 'Bank Holiday', 'November', 'Michaelmas', 'Last Tram', 'Low Tide'],
'trade' => ['Locksmiths', 'Drapers', 'Bookbinders', 'Tinkers', 'Coopers', 'Porters', 'Bottle-washers', 'Wig-makers', 'Bargemen', 'Clockmenders', 'Rat-catchers', 'Coalmen', 'Printers', 'Chandlers', 'Gravediggers', 'Pastry Cooks', 'Night Clerks', 'Roofers', 'Tailors', 'Carters'],

// two of these make the founding words
'began' => ['They began with a borrowed table and a room nobody was using.', 'It started as an argument about a raffle, and the raffle is still going on.', 'They used to meet on the stairs. Now they have the whole landing.', 'They say it was founded for charity. It has been very good to them.',
    'Somebody had to look after the street, and nobody else was awake.', 'They were a football team until somebody counted the takings.', 'The rent went up, and a few of the tenants took it personally.', 'It was only going to be for the winter.',
    'They were thrown out of the same public house on the same night, and got talking.', 'They bought the hall for the piano. The piano has gone.', 'There was a vote. Everybody who could be found was in favour.', 'They came to collect a debt and liked the building.'],
'since' => ['They keep minutes, and burn them.', 'New people make the tea until somebody newer comes.', 'There is a rule about hats. Nobody will tell you what it is.', 'They have never missed a funeral, and have caused very few.', 'The books balance. It is best not to lean on them.',
    'They settle things on a Friday, so that everybody has the weekend.', 'The neighbours have no complaints. They have been asked.', 'Everything in the hall is paid for, though not always by them.', 'They pay their debts early and other people\'s late.', 'You will be offered a chair. Take it.',
    'There is a photograph of all of them. One of them has been cut out of it.', 'Nobody shouts. That is how you can tell.'],
'card' => ['Steady hands and a short memory.', 'Turn up on time. That is most of it.', 'Somebody who can lift one end of a wardrobe.', 'Pay your dues, and do not ask what they are for.', 'A clean collar and dirty boots.', 'You will be asked who sent you. Say nobody.', 'Good company, and quiet on the stairs.', 'Bring your own chair.',
    'No singing, no credit, no cousins of the police.', 'We had somebody like you. He was all right.', 'Know the back way out of three places.', 'You will be on the door for a month.'],
];
