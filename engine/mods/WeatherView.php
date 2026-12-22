<?php
declare(strict_types=1);

/** LMCodes: the pieces of page the weather is shown with. The rules are in engine/mods/Weather.php, the skylines in engine/Art.php, the styles in css/world.css. */

/** What is coming down, laid over a drawing. The stylesheet draws it, and moves it only on a wide screen whose owner has not asked for less motion. */
function weather_falling(array $w): string
{
    return in_array($w['as'], ['rain', 'storm', 'snow'], true) ? "<i class='wx-fall' aria-hidden='true'></i>" : '';
}

/** The icon for a sky; a clear one at night has a moon in it. */
function weather_icon(array $w, int $size = 18): string
{
    return ui_icon($w['key'] === 'clear' && $w['phase'] === 'night' ? 'moon' : $w['icon'], $size);
}

function weather_degrees(int $n): string
{
    return ($n < 0 ? '&minus;' : '') . abs($n) . '&deg;';
}

/** The weather in the corner of the skyline, on every page, and the way to the station. */
function weather_chip(array $w): string
{
    return $w['off'] ? '' : "<a class='wx-chip" . ($w['rare'] !== null ? ' rare' : '') . "' href='weather.php'><span class='wx-now'>" . weather_icon($w, 24) . '<b>' . weather_degrees($w['temp']) . "</b></span><span>{$w['name']}</span></a>";
}

/** What the weather changes on a page, for the line under the city's name; '' where it changes nothing. */
function weather_said(array $w, string $page): string
{
    return implode('. ', array_slice(weather_rules($w, $page), 0, 2));
}

/** The sky over a city in one short line, for a list of cities. */
function weather_word(int $city): string
{
    $w = weather_at($city);
    return $w['off'] ? '' : "<span class='wx-word'>" . weather_icon($w, 16) . weather_degrees($w['temp']) . " {$w['name']}</span>";
}

/** The patch of sky a forecast is painted on: the colours a skyline would have in that hour and weather. */
function weather_patch(array $w, int $then): string
{
    $sky = art_sky(art_hour($then), $w['key']);
    return "--top:{$sky[1]};--low:{$sky[2]}";
}

/** The board for one city: the sky every three hours, as this eye sees it. */
function weather_board(int $city, array $eye, int $now, int $cells = 13): string
{
    $o = '';
    $at = $now;
    for ($i = 0; $i < $cells; $i++) {
        $w = weather_forecast($city, $at, $eye, $now);
        $day = $i === 0 ? 'Now' : date('H:i', $at);
        $o .= "<li" . ($w['rare'] !== null ? " class='rare'" : '') . " style='" . weather_patch($w, $at) . "'><b>{$day}</b><small>" . ($i > 0 && date('Y-m-d', $at) !== date('Y-m-d', $now) ? date('l', $at) : ($i > 0 ? 'Today' : '&nbsp;')) . '</small>' . weather_icon($w, 30)
            . '<strong>' . weather_degrees($w['temp']) . "</strong><span>{$w['name']}</span><em>" . ($w['sure'] === 100 ? 'Certain' : "{$w['sure']}% sure") . '</em></li>';
        $at = $i === 0 ? (intdiv($now, 10800) + 1) * 10800 : $at + 10800;
    }
    return "<ol class='board' tabindex='0' aria-label='The next day and a half'>{$o}</ol>";
}

/** The chart that Departures flies over, with the fronts on it as they lie at a moment and the sky over every city. */
function weather_chart(array $cities, int $here, int $seen, int $then, array $eye, int $now): string
{
    [$w, $h] = MCC_CHART;
    $o = '';
    foreach (weather_fronts(intdiv($then, 3600)) as $i => $f) {
        [$x, $y, $r] = [(int)round($f['x']), (int)round($f['y']), (int)round($f['reach'] * 0.72)];
        $o .= "<g class='f-{$f['kind']}'><path d='" . travel_blob([$x, $y], $f['born'] + 3, (int)($r * 0.72), $r) . "'/><path class='way' d='M0-9l16 9-16 9z' transform='translate({$x} {$y}) rotate(" . (int)round(rad2deg(atan2($f['dy'], $f['dx']))) . ")'/></g>";
    }
    $out = "<div class='chart' tabindex='0' role='group' aria-label='Chart of the weather'><div class='chart-in'><svg viewBox='0 0 {$w} {$h}' aria-hidden='true'>" . travel_ground($cities, null) . "<g class='fronts'>{$o}</g></svg>";
    foreach ($cities as $id => $c) {
        $s = weather_forecast($id, $then, $eye, $now);
        $out .= "<a class='spot" . ($c['place'][0] > 760 ? ' west' : '') . ($id === $here ? ' here' : '') . ($id === $seen ? ' on' : '') . ($s['rare'] !== null ? ' rare' : '') . "' style='left:" . round($c['place'][0] / $w * 100, 2) . '%;top:' . round($c['place'][1] / $h * 100, 2) . "%' href='weather.php?c={$id}#board'>" . weather_icon($s, 24)
            . '<span>' . e($c['name']) . '<small>' . weather_degrees($s['temp']) . ' ' . $s['name'] . '</small></span></a>';
    }
    return $out . '</div></div>';
}

/** One rare weather as a stamp for the almanac: its sky, cut from a skyline, or a blank for one not yet seen. */
function weather_stamp(string $key, ?array $mine): string
{
    $r = MCC_WEATHER_RARE[$key];
    $city = $mine !== null ? (int)$mine['city'] : 1;
    return "<li class='" . ($mine !== null ? 'got' : 'not') . "'>" . ($mine !== null ? "<i style=\"background-image:url('" . art_city_url($city, 'dusk', $key) . "')\"></i><b>{$r['name']}</b><small>" . e(city_name($city)) . ', ' . date('j M Y', (int)$mine['first']) . '</small>' : "<i></i><b>Blank page</b><small>" . weather_stamp_hint($r) . '</small>') . '</li>';
}

/** What Maud lets slip about a page nobody has filled in yet. */
function weather_stamp_hint(array $r): string
{
    $m = $r['months'];
    return ($m === [] ? 'Any month' : (in_array(1, $m, true) ? 'The cold months' : 'The warm months')) . ', ' . ($r['from'][0] >= 20 ? 'after dark' : 'by daylight');
}
