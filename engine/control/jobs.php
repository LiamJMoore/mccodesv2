<?php
/**
 * Switching jobs (engine/mods/ControlSwitch.php). A drawing 400 wide, with what is on it.
 *
 * nodes: id => what to call it when it is proved dead or earthed ('' for one nobody works on). src: nodes that are live from outside, with where from. load: node => [homes, name].
 * dev: id => [number, kind, node, node, closed, x, y, lying, words]. Kinds: cb a breaker, which opens anything; sw a load switch, which opens load and can be locked;
 * dis a disconnector, which must never be opened on load; tx a transformer, always joined. wire: node => paths. work: the nodes the job is on. points: what has to be open and locked.
 * rank: the first that is given it. ends: said when it is done.
 */
return [
    'oil' => ['name' => 'An oil change', 'place' => 'Tannery Steps', 'rank' => 0, 'kv' => '11 kV',
        'brief' => 'The transformer in the brick hut at Tannery Steps wants its oil changing. It has wanted it since the spring. A hundred and forty homes hang off it, and there is a box in the street that joins them to the next hut along.',
        'tip' => 'A transformer works in both directions. If the street behind it is alive, so is it.',
        'nodes' => ['a' => 'the cable from Lantern Row', 'b' => 'the cable to Ropewalk', 'r' => 'the bar', 'w' => 'the transformer', 'l' => 'the street board', 'k' => 'the cable to the next hut'],
        'src' => ['a' => 'Lantern Row', 'b' => 'Ropewalk', 'k' => 'the next hut'], 'load' => ['l' => [140, 'Tannery Steps']],
        'dev' => ['s1' => ['11', 'sw', 'a', 'r', true, 90, 74, false, 'Ring switch'], 's2' => ['12', 'sw', 'b', 'r', true, 310, 74, false, 'Ring switch'], 's3' => ['13', 'sw', 'r', 'w', true, 200, 172, false, 'Transformer switch'],
            'w1' => ['01', 'cb', 'w', 'l', true, 200, 316, false, 'Low voltage breaker'], 'w2' => ['02', 'sw', 'l', 'k', false, 298, 372, true, 'Street link']],
        'wire' => ['a' => 'M90 20V56', 'b' => 'M310 20V56', 'r' => 'M90 92V124M310 92V124M50 124H350M200 124V154', 'w' => 'M200 190V298', 'l' => 'M200 334V372M130 372H280M130 372V404', 'k' => 'M316 372H376V404'], 'tx' => [[200, 244]],
        'work' => ['w'], 'points' => ['s3', 'w1'], 'keep' => ['w2'], 'high' => 420,
        'does' => 'They drain it, look at what comes out, and do not say anything for a while. Then they put in the new.', 'ends' => 'The old oil was the colour of a priest&rsquo;s hat. The new is the colour of very weak tea.'],
    'breaker' => ['name' => 'A breaker with a cough', 'place' => 'Hangman Lane', 'rank' => 1, 'kv' => '33 kV',
        'brief' => 'Breaker {205} at Hangman Lane is slow to open. That is the one thing a breaker is for. It is on Gallows No. 1. Gallows No. 2 is the bay beside it, looks exactly the same, and must stay on, because it will be feeding everybody.',
        'tip' => 'Read the number, say the number, look at the number again. A disconnector is a gate, not a brake: break the current with the breaker first.',
        'nodes' => ['a' => 'Gallows No. 1, line side', 'x' => 'breaker {205}, line side', 'y' => 'breaker {205}, bar side', 'p' => 'the bar', 'c' => 'Gallows No. 2, line side', 'u' => 'breaker {305}, line side', 'v' => 'breaker {305}, bar side'],
        'src' => ['a' => 'Gallows Road', 'c' => 'Gallows Road'], 'load' => ['p' => [4100, 'the north side']],
        'dev' => ['d3' => ['{203}', 'dis', 'a', 'x', true, 110, 84, false, 'Line disconnector, No. 1'], 'cb' => ['{205}', 'cb', 'x', 'y', true, 110, 172, false, 'Breaker, No. 1'], 'd7' => ['{207}', 'dis', 'y', 'p', true, 110, 260, false, 'Bar disconnector, No. 1'],
            'e3' => ['{303}', 'dis', 'c', 'u', true, 290, 84, false, 'Line disconnector, No. 2'], 'eb' => ['{305}', 'cb', 'u', 'v', true, 290, 172, false, 'Breaker, No. 2'], 'e7' => ['{307}', 'dis', 'v', 'p', true, 290, 260, false, 'Bar disconnector, No. 2']],
        'wire' => ['a' => 'M110 26V66', 'x' => 'M110 102V154', 'y' => 'M110 190V242', 'p' => 'M110 278V322M290 278V322M50 322H350M200 322V366', 'c' => 'M290 26V66', 'u' => 'M290 102V154', 'v' => 'M290 190V242'],
        'work' => ['x', 'y'], 'points' => ['d3', 'd7'], 'also' => ['cb'], 'high' => 392,
        'does' => 'They have the front off. There is a spider in it, who has been there longer than the maintenance records.', 'ends' => 'It opens in a twentieth of a second now. The spider has been given a relay cabinet.'],
    'line' => ['name' => 'A trampoline', 'place' => 'the line to Swan Steps', 'rank' => 1, 'kv' => '33 kV',
        'brief' => 'There is a trampoline on the overhead line to Swan Steps. There is always a trampoline. Both ends feed the line, and in the middle hangs Pike&rsquo;s farm, which has a generator of its own and a farmer who starts it whenever the lights flicker.',
        'tip' => 'Count everything that could make that line live. Then ask who else there is.',
        'nodes' => ['p' => 'the bar at Hangman Lane', 'a' => 'behind breaker {105}', 'w' => 'the line', 'b' => 'behind breaker {405}', 'q' => 'the bar at Swan Steps', 'g' => 'the farm&rsquo;s side'],
        'src' => ['p' => 'Hangman Lane', 'q' => 'Swan Steps', 'g' => 'Pike&rsquo;s generator'], 'load' => ['p' => [2200, 'the lane'], 'q' => [1900, 'the steps'], 'w' => [3, 'three cottages on the line']],
        'dev' => ['c1' => ['{105}', 'cb', 'p', 'a', true, 60, 126, false, 'Breaker, Hangman Lane'], 'd1' => ['{103}', 'dis', 'a', 'w', true, 60, 214, false, 'Line disconnector, Hangman Lane'], 'c2' => ['{405}', 'cb', 'q', 'b', true, 340, 126, false, 'Breaker, Swan Steps'],
            'd2' => ['{403}', 'dis', 'b', 'w', true, 340, 214, false, 'Line disconnector, Swan Steps'], 'd3' => ['{13}', 'sw', 'g', 'w', false, 200, 352, false, 'Pole switch at the farm']],
        'wire' => ['p' => 'M20 84H100M60 84V108', 'a' => 'M60 144V196', 'w' => 'M60 232V268H340V232M200 268V334', 'b' => 'M340 144V196', 'q' => 'M300 84H380M340 84V108', 'g' => 'M200 370V404'], 'shape' => 'trampoline',
        'work' => ['w'], 'points' => ['d1', 'd2', 'd3'], 'also' => ['c1', 'c2'], 'high' => 420,
        'does' => 'A man goes up with a saw and a great deal of rope. A child stands underneath and watches it come down in two halves.', 'ends' => 'The trampoline belongs to number nine. Number nine says it does not.'],
    'bars' => ['name' => 'Washing the main bar', 'place' => 'Marketgate', 'rank' => 4, 'kv' => '132 kV',
        'brief' => 'The insulators over the main bar at Marketgate are black with thirty years of weather, and are to be washed. The main bar feeds half the city. There is a second bar beside it for days like this. Nobody is to notice.',
        'tip' => 'With the coupler closed, the two bars are one bar, and a circuit can step from one to the other on its disconnectors without anything happening at all. With the coupler open, it is another story.',
        'nodes' => ['i' => 'the incomer', 'm' => 'the main bar', 'v' => 'the reserve bar', 'f' => 'the west circuit', 'h' => 'the east circuit', 'c' => 'the coupler'],
        'src' => ['i' => 'the grid'], 'load' => ['f' => [31000, 'the west of the city'], 'h' => [26000, 'the east of the city']],
        'dev' => ['i1' => ['{104}', 'dis', 'i', 'm', true, 70, 160, false, 'Incomer to the main bar'], 'i2' => ['{106}', 'dis', 'i', 'v', false, 70, 268, false, 'Incomer to the reserve bar'], 'f1' => ['{204}', 'dis', 'f', 'm', true, 160, 160, false, 'West to the main bar'], 'f2' => ['{206}', 'dis', 'f', 'v', false, 160, 268, false, 'West to the reserve bar'],
            'h1' => ['{304}', 'dis', 'h', 'm', true, 250, 160, false, 'East to the main bar'], 'h2' => ['{306}', 'dis', 'h', 'v', false, 250, 268, false, 'East to the reserve bar'], 'k1' => ['{904}', 'dis', 'm', 'c', true, 340, 160, false, 'Coupler disconnector, main bar'], 'k' => ['{905}', 'cb', 'c', 'v', false, 340, 268, false, 'Coupler breaker']],
        'wire' => ['m' => 'M30 110H374M70 110V142M160 110V142M250 110V142M340 110V142', 'i' => 'M70 178V250M70 214H34V372', 'f' => 'M160 178V250M160 214H124V372', 'h' => 'M250 178V250M250 214H214V372', 'c' => 'M340 178V250', 'v' => 'M30 318H374M70 286V318M160 286V318M250 286V318M340 286V318'],
        'work' => ['m'], 'points' => ['i1', 'f1', 'h1', 'k1'], 'keep' => ['i2', 'f2', 'h2'], 'also' => ['k'], 'high' => 396,
        'does' => 'Four people with brushes and a hose, up a tower, singing. The insulators turn out to be brown. Nobody alive knew that.', 'ends' => 'Fifty-seven thousand homes were moved from one bar to the other and back, and not one kettle noticed.'],
];
