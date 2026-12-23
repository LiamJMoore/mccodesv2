<?php
declare(strict_types=1);

/**
 * The modern cars: what stands in the showroom, and now and then at a kerb. Every maker here is made up.
 *
 * key => [maker, model, body, class, price new, what is said of it]. The key is what v4_motor_cars.model holds.
 * engine/mods/Motors.php gives each its figures and its looks; engine/mods/Showroom.php sells them.
 */
const MCC_MODERN_CARS = [
    'pico'      => ['Halloran', 'Pico', 'city', 1, 9500, 'Four doors, three cylinders, two cup holders. Parks in a sentence.'],
    'jotter'    => ['Kestle', 'Jotter Van', 'van', 1, 14000, 'Says "No tools are kept in this vehicle overnight". They are.'],
    'hexgti'    => ['Volker', 'Hex GTI', 'hatch', 1, 26000, 'Tartan seats. Every one of them has been round a roundabout twice for no reason.'],
    'minx'      => ['Morrow', 'Minx Works', 'hatch', 1, 24000, 'Small, loud and always in the outside lane.'],
    'dogger'    => ['Corrigan', 'Dogger 4x4', 'pickup', 2, 38000, 'A pickup with a snorkel, owned mostly by people who live near a tram stop.'],
    'hexr'      => ['Volker', 'Hex R', 'hatch', 2, 45000, 'Four exhausts and a grey nobody can tell from the road until it is past.'],
    'volta3'    => ['Volta', 'Mark Three', 'electric', 2, 48000, 'Silent, quick, and updates itself while you are trying to leave.'],
    'type4'     => ['Kaizen', 'Type Four', 'saloon', 2, 42000, 'The wing is standard. The neighbours\' opinion is an extra.'],
    'adler3'    => ['Adler', '340 Sport', 'saloon', 3, 62000, 'The indicators are believed to work. Nobody has seen it.'],
    'sternc'    => ['Sternwagen', 'C 66 S', 'saloon', 3, 88000, 'Four litres of bad temper in a good suit.'],
    'roninr'    => ['Kaizen', 'Ronin R', 'coupe', 3, 95000, 'Older than its driver, and quicker than anything he has been told about.'],
    'stagv8'    => ['Mustering', 'Stag V8', 'coupe', 3, 58000, 'Leaves every car meet sideways, and some of them on foot.'],
    'warden'    => ['Albion', 'Warden 110', 'suv', 3, 82000, 'Built to cross a continent. Does the school run.'],
    'rs6'       => ['Ansel', 'RR Six Estate', 'estate', 4, 125000, 'Six hundred horses, two dogs and a pushchair. The getaway driver\'s choice.'],
    'rsq8'      => ['Ansel', 'RR-Q Eight', 'suv', 4, 145000, 'Blacked out, bagged out, and never once been off the road on purpose.'],
    'gwagen'    => ['Sternwagen', 'G Brick 66', 'suv', 4, 185000, 'A brick with a lounge in it. The doors shut like a rifle.'],
    'sovereign' => ['Albion', 'Sovereign Memoir', 'suv', 4, 160000, 'Smells of new leather and an old boys\' network.'],
    'carrera'   => ['Pfeiffer', 'Six Eleven S', 'coupe', 4, 165000, 'The same shape for sixty years, because they were right.'],
    'voltap'    => ['Volta', 'Tartan Heart', 'electric', 4, 135000, 'Nought to sixty in the time it takes to regret it.'],
    'toro'      => ['Bramante', 'Toro', 'supercar', 5, 320000, 'Hexagons, scissor doors, and no way at all of arriving quietly.'],
    'uragano'   => ['Bramante', 'Uragano SUV', 'suv', 5, 290000, 'For the man who wanted a supercar and has a car seat to fit.'],
    'cavallo'   => ['Cavallino', 'Otto Rosso', 'supercar', 5, 380000, 'They choose who may buy one. Then they choose the colour.'],
    'phantasm'  => ['Royle', 'Phantasm', 'limousine', 5, 520000, 'An umbrella in each door, and stars in the roof if it rains.'],
    'veloce'    => ['Baptiste', 'Veloce Sixteen', 'hypercar', 5, 3200000, 'Sixteen cylinders, one owner at a time. The tyres cost what a flat does.'],
];

/** What the brochure says: the engine, horses, seconds to sixty, kilos, and which wheels do the work. For reading: what a car does in a race is in its five figures. */
const MCC_MODERN_SPECS = [
    'pico' => ['1.0 three-cylinder', 72, 14.2, 940, 'front'],
    'jotter' => ['1.5 diesel', 102, 12.9, 1380, 'front'],
    'hexgti' => ['2.0 turbo four', 245, 6.2, 1430, 'front'],
    'minx' => ['2.0 turbo four', 231, 6.4, 1290, 'front'],
    'dogger' => ['2.0 diesel, two turbos', 213, 10.1, 2230, 'all four'],
    'hexr' => ['2.0 turbo four', 333, 4.6, 1520, 'all four'],
    'volta3' => ['Two electric motors', 460, 4.2, 1840, 'all four'],
    'type4' => ['2.0 turbo four', 320, 4.9, 1410, 'all four'],
    'adler3' => ['3.0 straight six', 374, 4.4, 1670, 'rear'],
    'sternc' => ['4.0 V8, two turbos', 510, 3.9, 1730, 'rear'],
    'roninr' => ['3.8 V6, two turbos', 570, 2.9, 1770, 'all four'],
    'stagv8' => ['5.0 V8', 450, 4.6, 1740, 'rear'],
    'warden' => ['3.0 straight six', 400, 5.8, 2280, 'all four'],
    'rs6' => ['4.0 V8, two turbos', 600, 3.6, 2075, 'all four'],
    'rsq8' => ['4.0 V8, two turbos', 600, 3.8, 2315, 'all four'],
    'gwagen' => ['4.0 V8, two turbos', 585, 4.5, 2560, 'all four'],
    'sovereign' => ['4.4 V8, two turbos', 530, 4.6, 2510, 'all four'],
    'carrera' => ['3.0 flat six', 450, 3.5, 1515, 'rear'],
    'voltap' => ['Three electric motors', 1020, 2.1, 2160, 'all four'],
    'toro' => ['5.2 V10', 640, 2.9, 1420, 'all four'],
    'uragano' => ['4.0 V8, two turbos', 650, 3.5, 2200, 'all four'],
    'cavallo' => ['3.9 V8, two turbos', 720, 2.9, 1330, 'rear'],
    'phantasm' => ['6.8 V12', 563, 5.1, 2560, 'rear'],
    'veloce' => ['8.0, sixteen cylinders, four turbos', 1500, 2.4, 1995, 'all four'],
];
