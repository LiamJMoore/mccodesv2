<?php
// The hours there are to sit through at the desk (engine/mods/ControlDesk.php). dem: demand in MW, spread evenly over the hour. wind: what blows, and shines.
// blind: how far the forecast is too hopeful about the wind by the end. at: how far into the hour, 0 to 1. told: everybody knows it is coming.
// rank: the first rank that is given it. from: the time on the clock as it begins, in minutes.
return [
    'tea' => ['name' => 'Teatime', 'rank' => 0, 'from' => 1005, 'dem' => [1690, 1760, 1850, 1930, 1990, 2020, 2030], 'wind' => [260, 255, 250, 250, 245], 'blind' => 20, 'start' => ['sets' => 3, 'water' => 0, 'cable' => 0], 'events' => [['at' => .55, 'kind' => 'load', 'mw' => 70]],
        'brief' => 'Everybody comes home at once and turns everything on. It happens every day, and every day it is a surprise to somebody.',
        'tip' => 'Gas is cheap and slow: it can climb 150 MW in five minutes and no faster. Demand is going to climb for the whole hour. Start before you need it.'],
    'match' => ['name' => 'The cup final', 'rank' => 0, 'from' => 1180, 'dem' => [1800, 1765, 1735, 1710, 1715, 1760, 1790], 'wind' => [240, 235, 230, 240, 235], 'blind' => 15, 'start' => ['sets' => 3, 'water' => 0, 'cable' => 0], 'events' => [['at' => .45, 'kind' => 'kettles', 'mw' => 340, 'told' => 1]],
        'brief' => 'The whole city is watching one television. When the whistle goes, the whole city will stand up and put one kettle on.',
        'tip' => 'Nothing slow can catch a kettle. Have water running with room above it, and have it running before the whistle.'],
    'dawn' => ['name' => 'Getting up', 'rank' => 1, 'from' => 345, 'dem' => [1290, 1340, 1430, 1560, 1690, 1790, 1850], 'wind' => [210, 220, 225, 220, 215], 'blind' => 20, 'start' => ['sets' => 2, 'water' => 0, 'cable' => 0], 'lake' => 230, 'charge' => 38, 'events' => [['at' => .7, 'kind' => 'trip', 'mw' => 0]],
        'brief' => 'At a quarter to six there is nobody up but bakers. By a quarter to seven there are showers, toasters and a tram strike to be angry about.',
        'tip' => 'Two sets will not climb as fast as the city does. The cable takes five minutes to answer, so ask it early. And look at what happens if one of those two sets goes.'],
    'breeze' => ['name' => 'The wind drops', 'rank' => 1, 'from' => 1260, 'dem' => [1790, 1770, 1745, 1715, 1690, 1660, 1630], 'wind' => [480, 470, 400, 290, 190, 150, 140], 'blind' => 90, 'start' => ['sets' => 3, 'water' => 0, 'cable' => 0], 'events' => [['at' => .5, 'kind' => 'lull', 'mw' => 80]],
        'brief' => 'There is a front going through. The weather office says the wind will hold until ten. The weather office is a very nice man with a cold.',
        'tip' => 'The forecast is too hopeful about the wind, and gets honest only as the time comes. Keep more in hand than the sum says.'],
    'sunday' => ['name' => 'A sunny Sunday', 'rank' => 1, 'from' => 765, 'dem' => [1290, 1260, 1230, 1200, 1190, 1200, 1220], 'wind' => [500, 540, 590, 620, 630, 600, 560], 'blind' => -30, 'start' => ['sets' => 1, 'water' => 0, 'cable' => 0], 'lake' => 120, 'charge' => 12, 'events' => [['at' => .6, 'kind' => 'cloud', 'mw' => 170]],
        'brief' => 'Everybody is in the park. There is more sun and wind than anybody knows what to do with, and hardly a thing turning.',
        'tip' => 'Too much is as bad as too little. Pump water uphill, fill the battery, sell down the cable, and hold the wind back last. With so little turning, everything that happens happens faster.'],
    'halls' => ['name' => 'The halls wake up', 'rank' => 2, 'from' => 1330, 'dem' => [1690, 1650, 1600, 1545, 1490, 1430, 1380], 'wind' => [250, 255, 265, 275, 285], 'blind' => 20, 'start' => ['sets' => 2, 'water' => 100, 'cable' => 100], 'events' => [['at' => .3, 'kind' => 'load', 'mw' => 250], ['at' => .66, 'kind' => 'crash', 'mw' => 340]],
        'brief' => 'The halls full of machines have a big job on tonight. They did send a letter. It says "from about ten, unless it does not work".',
        'tip' => 'Machines start all together and stop all together, and nobody rings first. Leave yourself room to go down as well as up.'],
    'frost' => ['name' => 'Hard frost', 'rank' => 2, 'from' => 1020, 'dem' => [1910, 1955, 2000, 2035, 2045, 2020, 1970], 'wind' => [110, 100, 85, 75, 70], 'blind' => 25, 'start' => ['sets' => 3, 'water' => 100, 'cable' => 150], 'lake' => 230, 'charge' => 34, 'events' => [['at' => .5, 'kind' => 'trip', 'mw' => 0]],
        'brief' => 'Minus six, no wind, and dark since four. Everything there is will be wanted, and there is not a great deal more than everything.',
        'tip' => 'Old Florence takes ten minutes to wake and costs a fortune, and tonight is what she is for. Turn-down works twice. Do not spend it all before the peak.'],
    'cable' => ['name' => 'Something on the sea bed', 'rank' => 3, 'from' => 1110, 'dem' => [1960, 1970, 1965, 1950, 1930, 1905, 1880], 'wind' => [200, 195, 200, 205, 200], 'blind' => 20, 'start' => ['sets' => 3, 'water' => 0, 'cable' => 300], 'events' => [['at' => .4, 'kind' => 'cable', 'mw' => 300], ['at' => .8, 'kind' => 'load', 'mw' => 60]],
        'brief' => 'The cable under the Sound is bringing in three hundred, because it is cheap tonight. There is a trawler out there, and it is not answering its radio.',
        'tip' => 'The cable is the largest single thing you have. Look at what would happen if it went, and decide whether cheap is cheap.'],
    'storm' => ['name' => 'Storm night', 'rank' => 3, 'big' => true, 'from' => 1215, 'dem' => [1880, 1900, 1890, 1860, 1840, 1800, 1760, 1720], 'wind' => [430, 490, 540, 560, 520, 470, 440, 430], 'blind' => 40, 'start' => ['sets' => 2, 'water' => 100, 'cable' => 100], 'lake' => 200, 'charge' => 34,
        'events' => [['at' => .15, 'kind' => 'lost', 'mw' => 130], ['at' => .36, 'kind' => 'gust', 'mw' => 210], ['at' => .56, 'kind' => 'cable', 'mw' => 100], ['at' => .76, 'kind' => 'lost', 'mw' => 160]],
        'brief' => 'It has a name, which is never good. Lines will come down and take streets with them, and the big turbines let go when it blows too hard. Nobody goes home until it is through.',
        'tip' => 'When a line comes down you lose the people on it, and you are left with too much. When the turbines let go you have too little. Keep the middle: gas with room both ways, and the battery half full.'],
];
