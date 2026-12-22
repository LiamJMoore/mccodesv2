<?php
/**
 * LMCodes: the words for the street map. The blocks of each city, the two mobs who start with them, the people who
 * live there and what they say. Cities are taken by number, round and round, so a city staff add has streets as well.
 */
return [
    // ten blocks to a city; short enough to fit on the map
    'blocks' => [
        ['Candle Row', 'Lantern Corner', 'Platform End', 'Tin Street', 'Clerks Walk', 'The Sidings', 'Ribbon Court', 'Coal Drop', 'Parcel Yard', 'Lamb Lane'],
        ['Gull Wharf', 'Customs Row', 'Rope Walk', 'Bonded Lane', 'Eel Steps', 'Manifest St', 'Tar Alley', 'Bollard Row', 'Oyster Court', 'Salt Stairs'],
        ['Silver Court', 'Abbot Lane', 'Crooked Mile', 'Bell Close', 'Ladder Lane', 'Glovers Row', 'Heirloom St', 'Moth Passage', 'Widow Gate', 'Old Assay'],
        ['Furnace Row', 'Clinker St', 'Bessemer Yard', 'Rivet Lane', 'Slag Bank', 'Mill Race', 'Bobbin Court', 'Stoker Row', 'Anvil Place', 'Smut Lane'],
        ['Lawn Terrace', 'Gatehouse Row', 'Trust Street', 'Cedar Mews', 'Footman Lane', 'Fountain Pl', 'Vault Hill', 'Croquet End', 'Polo Yard', 'Quiet Street'],
        ['Neon Parade', 'Ringside', 'Senate Row', 'Dealer Street', 'Encore Lane', 'Palm Court', 'Chorus Alley', 'Marker Lane', 'Stage Door', 'Last Chip'],
        ['Wreckers Row', 'Fog Lane', 'Harpoon St', 'Keepers Walk', 'Blubber Yard', 'Net Loft', 'Foghorn End', 'Salvage St', 'Kipper Lane', 'Lamp Rock'],
        ['Porridge Lane', 'Lens Street', 'Bicycle Row', 'Proctor Gate', 'Chalk Court', 'Bell Tower', 'Viva Lane', 'Cloister End', 'Inkpot Row', 'Sabre Yard'],
        ['Pit Head', 'Grey Street', 'Cage Lane', 'Lamp Room', 'Tally Row', 'Slack Heap', 'Winder St', 'Canary Row', 'Ingot Yard', 'Shift End'],
        ['Cure Terrace', 'Balcony Row', 'Fur Street', 'Tonic Lane', 'Sledge Yard', 'Rest Street', 'Edelweiss Ct', 'Cable Row', 'Thermal End', 'Matron Lane'],
        ['Flag Street', 'Pardon Row', 'Seal Lane', 'Tailors Gate', 'Annex Court', 'Attache Row', 'Recess Lane', 'Blotter St', 'Mandarin Pl', 'Back Door'],
        ['Signal Row', 'Purser Lane', 'Anchor Yard', 'Depth Street', 'Hammock Row', 'Bosun Court', 'Stores Lane', 'Grey Quay', 'Ration Row', 'Flagship End'],
        ['Duel Street', 'Scabbard Row', 'Hilt Lane', 'Wall Walk', 'Second Court', 'Grudge Lane', 'Gavel Row', 'Dawn Field', 'Tourney Yard', 'Crest Street'],
        ['Unlit Row', 'Sector Nine', 'No Street', 'Halt Cutting', 'Redacted Rd', 'Dial Lane', 'Static Court', 'Fence End', 'Paper Street', 'The Loop'],
    ],
    // two to a city: name, short enough for the map; the boss; temper (hot, sly or rich: the move they like best); a line
    'mobs' => [
        [['Lantern Boys', 'Whitey Marsh', 'hot', 'Six brothers and a cousin. They settle everything in the road, before lunch.'], ['The Ticket Lot', 'Mother Grice', 'sly', 'They work the last train. She knows who gets off it and what is in the case.']],
        [['Bilge Crew', 'Barnacle Tom Rudd', 'hot', 'Hooks on their belts, and not for the look of it.'], ['The Manifest', 'Miss Orla Penhallow', 'rich', 'If it is not on her list it did not arrive. If it is, it cost somebody.']],
        [['The Heirs', 'Lucian Dray', 'rich', 'Old money, spent new. He bows before he ruins you.'], ['Gravel Lane Mob', 'Peg Sallow', 'sly', 'Four hundred years of listening at doors.']],
        [['Hot Rivet Gang', 'Big Isa Strand', 'hot', 'They clock on at six and break things until the whistle.'], ['The Foremen', 'Mr Clagg', 'rich', 'Everybody owes Mr Clagg a week. Some of them owe him a year.']],
        [['The Gardeners', 'Percival Snode', 'sly', 'They trim hedges and hear every word said behind them.'], ['Cedar Company', 'Lady Ravel', 'rich', 'She has never raised her voice. She has raised the rent.']],
        [['Ringside Lot', 'Knuckles DeVane', 'hot', 'Eleven wins, nine by knockout, two by agreement.'], ['The Tables', 'Dolores Finch', 'rich', 'The house always wins. She is the house.']],
        [['The Wreckers', 'Old Jonah Crake', 'hot', 'They move the lamp and wait. It works on people too.'], ['Fog Sisters', 'Agnes and Una Mell', 'sly', 'You hear them after they have gone.']],
        [['The Fencing Club', 'Dr Aurel Voss', 'hot', 'Members only. The scar is the membership card.'], ['The Bursary', 'Canon Wick', 'rich', 'A modest fund for worthy causes, all of them his.']],
        [['Black Shift', 'Dai Hollow', 'hot', 'They come up at night and nobody has counted them.'], ['The Tallymen', 'Ruth Cinder', 'sly', 'She keeps two books. You are in the other one.']],
        [['Sable Set', 'Baron Ludo Kress', 'rich', 'Furs, guns and a standing order at every door.'], ['The Night Nurses', 'Sister Clement', 'sly', 'They take your temperature and your wallet.']],
        [['Second Secretaries', 'Hugo Marchbanks', 'sly', 'Nothing they do has ever happened.'], ['The Annex', 'Madam Under-Clerk', 'rich', 'There is a fee. There is a fee for asking about the fee.']],
        [['Shore Leavers', 'Cookie Brandt', 'hot', 'Eleven years ashore and still not tired of it.'], ['The Pursers', 'Commander Ede', 'rich', 'He has the keys to forty warehouses and the morals of none.']],
        [['The Morrows', 'Isolde Morrow', 'hot', 'She will give you the choice of weapons. It has never helped anyone.'], ['The Seconds', 'Quill Tarn', 'sly', 'They carry the message, and change a word on the way.']],
        [['Grey Hats', 'Nobody called Smith', 'sly', 'You will not remember what they looked like. That is the job.'], ['The Loop Line', 'The Conductor', 'rich', 'Tickets, please. No, not that ticket.']],
    ],
    // what a block is made of, with three trades drawn from its list; @ marks a place rather than a person
    'trades' => [
        'parade' => ['hatter', 'tobacconist', 'chemist', 'draper', 'grocer', 'confectioner', '@wireless shop', 'florist'],
        'wharf' => ['ship chandler', 'net mender', '@weighing house', '@cold store', 'cooper', 'rope seller', '@crating yard'],
        'works' => ['locksmith', 'tinsmith', '@print shop', 'boot repairer', 'engraver', 'glazier', 'sign painter'],
        'lights' => ['@box office', '@dance hall', '@piano bar', 'costumier', '@late cafe', '@picture house', '@cloakroom'],
        'tenement' => ['landlady', 'coal merchant', 'midwife', '@corner shop', 'cobbler', '@soup kitchen', '@rent office'],
        'market' => ['fishmonger', 'butcher', '@fruit stall', 'knife grinder', 'egg seller', '@second-hand bookshop', '@tea urn'],
        'offices' => ['notary', '@typing pool', 'insurance man', 'shipping agent', '@lunch counter', 'stationer', 'private detective'],
        'hotel' => ['night porter', 'barber', '@switchboard', '@cocktail lounge', 'florist', '@tea room', 'house doctor'],
        'lanes' => ['clock mender', 'fortune teller', '@antique shop', 'tattooist', '@bird shop', '@pie shop', 'wig maker'],
        'yard' => ['@stables', '@garage', '@cab rank', 'scrap dealer', 'farrier', 'haulier', '@dog kennels'],
    ],
    'first' => ['Ada', 'Bert', 'Clem', 'Dora', 'Enid', 'Felix', 'Greta', 'Harry', 'Ines', 'Jory', 'Kitty', 'Leon', 'Maud', 'Ned', 'Olive', 'Pascoe', 'Queenie', 'Ralph', 'Stella', 'Tobias', 'Ursula', 'Victor', 'Winnie', 'Yusuf', 'Zelda', 'Arlo', 'Blanche', 'Cyril', 'Delia', 'Ernest'],
    'last' => ['Plum', 'Sorrel', 'Hatch', 'Brindle', 'Cope', 'Larkin', 'Moss', 'Pettigrew', 'Osei', 'Rook', 'Silva', 'Tanner', 'Umber', 'Vane', 'Wicks', 'Yarrow', 'Abbasi', 'Bloom', 'Crisp', 'Dunmore', 'Etting', 'Fenn', 'Gant', 'Haddock', 'Iver', 'Joss', 'Katz', 'Lund', 'Mirza', 'Nye'],
    // what they say, from the worst to the best they think of whoever holds the block
    'moods' => [
        ['Shut. Go away.', 'I have nothing left for you to take.', 'I told them everything. I would again.', 'My brother is in the police now. Yes. That one.', 'You will find the till open. I do not bother closing it.', 'Is this what you wanted? An empty street?'],
        ['It is on the counter. Take it and leave.', 'The others say we should talk to somebody.', 'You were not so expensive last month.', 'I am thinking of moving to my sister.', 'I count it twice, so you need not shout.', 'People cross the road when they see your lot.'],
        ['Same as last week, then.', 'I pay, you leave. It works.', 'It could be worse. It was worse.', 'Mind the step. It is not a threat, it is loose.', 'You people are like the weather.', 'Fine. Business is fine. Everything is fine.'],
        ['Good to see you. Really, for once.', 'Nobody has touched the window since you came.', 'I put a chair out for your fellow on the corner.', 'You did right by next door. We noticed.', 'Take a bun. No, take two.', 'There was a van here, looking. I told it nothing.'],
        ['Anything I hear, you hear.', 'My youngest wants to be you. I told them to stay in school.', 'We keep the back door on the latch, in case you need it.', 'They asked the whole street about you. The whole street was asleep.', 'You are family. The kind that pays.', 'If they come for you they come through me. I am seventy-one.'],
    ],
    // what can be seen from the pavement, for each thing a mob might be leaning on
    'signs' => [
        'men' => ['Three of them on a doorstep, and none of them lives there.', 'A big fellow has read the same newspaper since Tuesday.', 'Somebody has moved a sofa on to the pavement, and somebody is in it, with a bat.', 'Every door has a pair of boots outside, with people in them.'],
        'terms' => ['The shops have new awnings. Nobody here could afford awnings.', 'There is a ham in every window and a card with it.', 'The shopkeepers wave at them. They seem to mean it.', 'Rent day has gone past and nobody is crying.'],
        'quiet' => ['The constable goes by, looks at the sky, and goes by again.', 'A patrol car has parked with its back to the street.', 'No noise, no lights, and a police bicycle against the wall.', 'The sergeant comes out of the pub with an envelope.'],
    ],
];
