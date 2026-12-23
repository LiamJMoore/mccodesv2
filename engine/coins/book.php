<?php
/**
 * The coins, all of them made up. symbol => [name, how much it moves in a day (0.1 is a tenth, on an ordinary day), dollars on its first day, days it can
 * expect to live or 0, colour, face, what people say about it]. The first six open the exchange; the rest wait for a space on the board.
 *
 * A coin that can die overnight goes up a little faster all the time it lives, by exactly what the risk is worth. That is
 * worked out in coin_step(): nothing here can be set so that a coin is a good bet, or a bad one.
 */
return [
    'OSVG' => ['Old Sovereign', 0.025, 2400, 0, '#D9A93B', 'crown', 'The one your bank manager has heard of. It has never done anything exciting, and says so in its brochure.'],
    'LNTN' => ['Lanternlight', 0.06, 310, 0, '#F08A3C', 'lamp', 'Invented by four engineers who no longer speak. Most of the city\'s quiet business is settled in it.'],
    'VLVT' => ['Velvet Hour', 0.10, 46, 0, '#B4527E', 'moon', 'Taken in the better clubs after midnight. Worth less in the morning, like most things there.'],
    'CNDR' => ['Cinderpound', 0.14, 7.2, 0, '#D8503F', 'flame', 'Every so often some of it is burned, on purpose, in front of witnesses. This is supposed to help.'],
    'TOAST' => ['Soggy Toast', 0.18, 0.084, 0, '#C58B52', 'toast', 'Started as a joke about breakfast. The person who made the joke now lives on a boat.'],
    'SHFT' => ['Moonshaft', 0.15, 1.35, 45, '#8E7CE0', 'pit', 'Nobody knows who runs it. The website is one picture of a lift.'],
    'NLMP' => ['Ninth Lamp', 0.11, 18, 0, '#56A8C7', 'lamp', 'There were eight others. People do not like to talk about them.'],
    'CRMP' => ['Crumpet', 0.17, 0.31, 60, '#D9B26A', 'toast', 'It is not Soggy Toast. It would like that understood.'],
    'PCRN' => ['Paper Crown', 0.12, 9.5, 0, '#C94F63', 'crown', 'Whoever holds the most is the king of it until teatime.'],
    'GGLS' => ['Gutterglass', 0.13, 4.4, 50, '#5FB08C', 'drop', 'Made, they say, from other coins that did not work out.'],
    'HRKT' => ['Halfpenny Rocket', 0.18, 0.05, 40, '#E46A3A', 'flame', 'The plan is to go up. There is no second page to the plan.'],
    'FOGB' => ['Fogbank', 0.09, 62, 0, '#8FA3B0', 'wave', 'The books are open to anybody who can find them.'],
    'TINH' => ['Tin Halo', 0.12, 2.6, 55, '#A9B4BD', 'ring', 'A tenth of everything goes to charity. The charity is a cousin.'],
    'EELS' => ['Eel', 0.16, 0.72, 0, '#4E9A86', 'wave', 'Very hard to hold on to.'],
    'LSTO' => ['Last Orders', 0.10, 27, 0, '#B98343', 'drop', 'Only trades with conviction after half past ten.'],
    'WCEM' => ['Wet Cement', 0.08, 88, 0, '#9A958A', 'brick', 'Backed by an actual building, or the start of one.'],
    'SMON' => ['Second Moon', 0.15, 3.3, 45, '#7F8FE8', 'moon', 'For everybody who missed the first one.'],
    'UMBR' => ['Umbrella', 0.07, 140, 0, '#4F6FA8', 'umbrella', 'Goes up when it rains, according to the people who sell it. It does not.'],
];
