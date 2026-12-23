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
    'volta3'    => ['Volta', 'Model Three', 'electric', 2, 48000, 'Silent, quick, and updates itself while you are trying to leave.'],
    'type4'     => ['Kaizen', 'Type Four', 'saloon', 2, 42000, 'The wing is standard. The neighbours\' opinion is an extra.'],
    'adler3'    => ['Adler', '340 Sport', 'saloon', 3, 62000, 'The indicators are believed to work. Nobody has seen it.'],
    'sternc'    => ['Sternwagen', 'C 63 S', 'saloon', 3, 88000, 'Four litres of bad temper in a good suit.'],
    'roninr'    => ['Kaizen', 'Ronin R', 'coupe', 3, 95000, 'Older than its driver, and quicker than anything he has been told about.'],
    'stagv8'    => ['Mustering', 'Stag V8', 'coupe', 3, 58000, 'Leaves every car meet sideways, and some of them on foot.'],
    'warden'    => ['Albion', 'Warden 110', 'suv', 3, 82000, 'Built to cross a continent. Does the school run.'],
    'rs6'       => ['Ansel', 'RS Six Estate', 'estate', 4, 125000, 'Six hundred horses, two dogs and a pushchair. The getaway driver\'s choice.'],
    'rsq8'      => ['Ansel', 'RS-Q Eight', 'suv', 4, 145000, 'Blacked out, bagged out, and never once been off the road on purpose.'],
    'gwagen'    => ['Sternwagen', 'G Wagon 63', 'suv', 4, 185000, 'A brick with a lounge in it. The doors shut like a rifle.'],
    'sovereign' => ['Albion', 'Sovereign Autobiography', 'suv', 4, 160000, 'Smells of new leather and an old boys\' network.'],
    'carrera'   => ['Pfeiffer', 'Nine Eleven S', 'coupe', 4, 165000, 'The same shape for sixty years, because they were right.'],
    'voltap'    => ['Volta', 'Plaid Heart', 'electric', 4, 135000, 'Nought to sixty in the time it takes to regret it.'],
    'toro'      => ['Bramante', 'Toro', 'supercar', 5, 320000, 'Hexagons, scissor doors, and no way at all of arriving quietly.'],
    'uragano'   => ['Bramante', 'Uragano SUV', 'suv', 5, 290000, 'For the man who wanted a supercar and has a car seat to fit.'],
    'cavallo'   => ['Cavallino', 'Otto Rosso', 'supercar', 5, 380000, 'They choose who may buy one. Then they choose the colour.'],
    'phantasm'  => ['Royle', 'Phantasm', 'limousine', 5, 520000, 'An umbrella in each door, and stars in the roof if it rains.'],
    'veloce'    => ['Baptiste', 'Veloce Sixteen', 'hypercar', 5, 3200000, 'Sixteen cylinders, one owner at a time. The tyres cost what a flat does.'],
];
