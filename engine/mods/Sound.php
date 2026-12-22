<?php
declare(strict_types=1);

/**
 * LMCodes: what the city sounds like from where the player is standing.
 *
 * All the sound is made in the player's browser (js/sound/engine.js), and only once they turn it on. The server's part
 * is this: one button in the skyline, carrying the few facts the sound is made from. It asks the database nothing.
 *
 *   area   which district the page is in, the same as on the map, so a new place on the map is heard by itself
 *   room   what is around the player: the street, a gym, a bar... A place not listed below is the street outside it
 *   rain   0 to 1, and wind the same
 *
 * Heat and a chase are not sent: js/shell/sound.js reads them from the lamp and the notices already on the page.
 *
 * Another system may change the facts, for instance the weather:
 *     $GLOBALS['mcc_sound_facts'][] = fn (array $facts, array $ir): array => ['rain' => 0.8] + $facts;
 */
const MCC_SOUND_ROOMS = [
    'gym.php' => 'gym', 'battletent.php' => 'gym', 'newspaper.php' => 'press', 'announcements.php' => 'press', 'wire.php' => 'press',
    'slotsmachine.php' => 'casino', 'roulette.php' => 'casino', 'lucky.php' => 'casino', 'lottery.php' => 'casino',
    'backroom.php' => 'bar', 'gangcentral.php' => 'bar', 'yourgang.php' => 'bar', 'outfit.php' => 'bar', 'heist.php' => 'bar', 'loanshark.php' => 'bar', 'chat.php' => 'bar',
    'stocks.php' => 'floor', 'auction.php' => 'crowd', 'shops.php' => 'crowd', 'itemmarket.php' => 'crowd', 'stall.php' => 'crowd',
    'bank.php' => 'hall', 'invest.php' => 'hall', 'cityhall.php' => 'hall', 'museum.php' => 'hall', 'education.php' => 'hall', 'marriage.php' => 'hall', 'crystaltemple.php' => 'hall',
    'jail.php' => 'cells', 'inside.php' => 'cells', 'fedjail.php' => 'cells', 'hospital.php' => 'ward',
    'monorail.php' => 'station', 'under.php' => 'tunnel', 'still.php' => 'still', 'craft.php' => 'works', 'motors.php' => 'works', 'vehicles.php' => 'works',
    'job.php' => 'room', 'business.php' => 'room', 'cases.php' => 'room', 'home.php' => 'room', 'estate.php' => 'room',
];
/** Pages that are nowhere on the map but are still out of doors. Everything else off the map is a room at home. */
const MCC_SOUND_OUTSIDE = ['explore.php', 'chase.php', 'attack.php', 'turf.php', 'heat.php', 'season.php', 'missions.php'];
const MCC_SOUND_RAIN = 30;           // percent of three-hour spells that are wet, when no weather system says otherwise

/** The facts for this page: ['city', 'area', 'room', 'secs', 'rain', 'wind', 'river', 'on']. No query. */
function sound_facts(array $ir, ?int $now = null): array
{
    $now ??= time();
    $page = ui_here();
    $city = (int)$ir['location'];
    $area = '';                                  // off the map: the browser keeps the district the player was last in
    foreach (city_places($ir) as $id => $d) {
        foreach (array_keys($d['places']) as $href) {
            if (strtok((string)$href, '?') === $page) {
                $area = $id;
            }
        }
    }
    if ($page === 'streets.php') {
        $area = in_choice('at', array_keys(MCC_STREETS_DISTRICTS), '');
    }
    $room = MCC_SOUND_ROOMS[$page] ?? ($area !== '' || $page === 'streets.php' || in_array($page, MCC_SOUND_OUTSIDE, true) ? 'street' : 'room');
    $r = art_random($city * 9176 + intdiv($now, 10800));        // the same spell for everybody in the city
    $r(0, 1);
    $wet = $r(1, 100) <= MCC_SOUND_RAIN;
    $facts = ['city' => $city, 'area' => $area, 'room' => $room, 'secs' => $now - (int)strtotime(date('Y-m-d 00:00:00', $now)), 'rain' => $wet ? $r(35, 100) / 100 : 0.0, 'wind' => $r(5, 60) / 100,
        'river' => city_layout($city)['river'], 'on' => (string)(happening_now($now)['key'] ?? '')];
    foreach ($GLOBALS['mcc_sound_facts'] ?? [] as $fn) {
        $facts = $fn($facts, $ir);
    }
    return $facts;
}

/** The one control, in the corner of the skyline. It does nothing without JavaScript, so it stays hidden until there is some. */
function sound_button(array $ir): string
{
    return "<button type='button' class='sound-btn' data-sound hidden aria-haspopup='dialog' data-engine='" . e(ui_file('js/sound/engine.js')) . "' data-facts='" . e((string)json_encode(sound_facts($ir))) . "'>"
        . "<svg class='ic' viewBox='0 0 24 24' width='20' height='20' fill='none' stroke='currentColor' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round' aria-hidden='true'><path d='M4 10v4h4l5 4V6l-5 4z'/><path class='s-on' d='M16 9a4 4 0 010 6M18.5 6.5a8 8 0 010 11'/><path class='s-off' d='M16.5 9.5l5 5M21.5 9.5l-5 5'/></svg><span>Sound</span></button>";
}
