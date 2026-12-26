<?php
declare(strict_types=1);

/**
 * LMCodes: what comes over a city by itself (Acts.php), when nobody has asked for it.
 *
 * SELDOM. Once an hour the sky is looked at, all fourteen cities of it, and a number is drawn. It comes to one act in eleven or twelve days over the whole game, some thirty in a year: never while another is on, never
 * while there is water in the streets or something going round, and never within MCC_ACT_SKY_GAP of the last one, whoever that was sent by.
 *
 * WHERE IT FITS. Each kind wants its season and its sky, and both are those the game has already (weather_season(), weather_at()): a fire wants a dry spell, heat or a windy night, a storm wants
 * a storm, a heatwave a hot day in summer, a hard winter snow or five degrees of frost, a bad harvest the autumn, a good year the end of the summer or the autumn, a comet a clear night. The ground and
 * the gold do not look at the sky. So whoever watches the weather can see it coming, more or less, which is as well as anybody can.
 *
 * act_sky_over() says what fits where, act_sky_draw() draws, and neither of them reads or writes anything: they can be asked about any hour of any year (that is how the odds were set). act_sky_step() is
 * the house step. Until the draw has come out it costs no query, and most hours it does not.
 *
 * An administrator can shut it (act_alone_set()). What they send themselves (act_send()) goes on as before.
 */
const MCC_ACT_SKY_EVERY = 3600;            // seconds between two looks
const MCC_ACT_SKY_GAP = 6 * 86400;         // quiet after the last one was over, at least
const MCC_ACT_SKY_LATE = 6;                // hours that were missed and still count: a game that stood still for a week is not owed a disaster
/** kind => chances in ten thousand that it comes, for each hour in which it fits somewhere and nothing stands in the way. */
const MCC_ACT_SKY = ['fire' => 130, 'quake' => 8, 'storm' => 230, 'heat' => 250, 'cold' => 190, 'harvest' => 95, 'gold' => 8, 'comet' => 19, 'good' => 95];
const MCC_ACT_SKY_STRENGTH = [1 => 50, 2 => 43, 3 => 7];
const MCC_ACT_SKY_WEIGHT = [4 => 3, 9 => 2, 99 => 1];      // cities up to this number, and how much likelier: the first few, which every player can get to, as the rare weather has it
const MCC_ACT_SKY_FROST = -4;              // colder than this will do for a hard winter without any snow
const MCC_ACT_SKY_WARM = 22;               // and warmer than this, with a dry day behind it, for a fire
const MCC_ACT_SKY_DRY = [6, 12, 18, 24];   // hours back that are looked at for rain
const MCC_ACT_SKY_NIGHT = [22, 5];         // a windy night is one between these hours

/** Whether they come by themselves. On, until somebody says otherwise. */
function act_alone(): bool
{
    global $set;
    return (string)($set['engine_acts_alone'] ?? '') !== '0';
}

function act_alone_set(bool $on): void
{
    setting_put('engine_acts_alone', $on ? '1' : '0');
}

/* ---- where it fits. No queries in any of this ---- */

/** Whether the wind is up in a city: it lies at the edge of a storm or of cold air coming in, and not yet under it. */
function act_sky_wind(int $city, int $now): bool
{
    if (weather_held($now) !== null) {
        return false;                      // staff have hold of the weather, and there are no fronts
    }
    [$x, $y] = travel_place($city);
    foreach (weather_fronts(intdiv($now, 3600)) as $f) {
        if (in_array($f['kind'], ['storm', 'cold'], true) && hypot($f['x'] - $x, $f['y'] - $y) < 1.15 * $f['reach']) {
            return true;
        }
    }
    return false;
}

/** Whether a city has had a day without rain or snow, and has none now. */
function act_sky_dry(int $city, int $now): bool
{
    foreach ([0, ...MCC_ACT_SKY_DRY] as $back) {
        if (in_array(weather_at($city, $now - $back * 3600)['as'], ['rain', 'storm', 'snow'], true)) {
            return false;
        }
    }
    return true;
}

/** Why a kind would come over a city just now, in a few words for the staff page, or '' when it would not. */
function act_sky_why(string $kind, int $city, int $now): string
{
    $w = weather_at($city, $now);
    [$season, $month, $hour, $as] = [weather_season($now), (int)date('n', $now), (int)date('G', $now), $w['as']];
    if ($w['off'] && in_array($kind, ['fire', 'storm', 'heat', 'cold', 'comet'], true)) {
        return '';                         // the weather has been stopped, and these come with it
    }
    $night = $hour >= MCC_ACT_SKY_NIGHT[0] || $hour < MCC_ACT_SKY_NIGHT[1];
    return match ($kind) {
        'fire' => match (true) {
            $as === 'heat' => 'It is hot, and everything is made of wood',
            $as !== 'fog' && $w['temp'] >= MCC_ACT_SKY_WARM && act_sky_dry($city, $now) => 'It is warm, and there has been no rain for a day',
            $night && in_array($as, ['clear', 'cloud'], true) && act_sky_wind($city, $now) => 'It is night, dry and windy',
            default => '',
        },
        'storm' => $as === 'storm' ? 'There is a storm over it' : '',
        'heat' => $season === 2 && $as === 'heat' ? 'It is summer, and there is heat over it' : '',
        'cold' => $season === 0 && ($as === 'snow' || $w['temp'] < MCC_ACT_SKY_FROST) ? ($as === 'snow' ? 'It is winter, and it is snowing' : "It is winter, and {$w['temp']} degrees") : '',
        'harvest' => $season === 3 ? 'It is autumn, and the carts are coming in' : '',
        'good' => $month >= 8 && $month <= 11 && in_array($as, ['clear', 'cloud', 'heat'], true) ? 'It is the end of the year\'s work, and the weather has held' : '',
        'comet' => $night && $as === 'clear' ? 'It is a clear night' : '',
        'quake', 'gold' => 'It can come at any time',
        default => '',
    };
}

/** What fits where in an hour: kind => [city => how much likelier than another]. Something like a third of a millisecond. */
function act_sky_over(int $now): array
{
    $out = [];
    foreach (array_keys(array_intersect_key(MCC_ACT_SKY, MCC_ACTS)) as $kind) {
        foreach (weather_cities() as $city) {
            if (act_sky_why($kind, $city, $now) !== '') {
                foreach (MCC_ACT_SKY_WEIGHT as $upto => $n) {
                    if ($city <= $upto) {
                        break;
                    }
                }
                $out[$kind][$city] = $n;
            }
        }
    }
    return $out;
}

/**
 * The same without what has been lately: no kind twice running, no city twice running, and no city that has not had its rest from that kind. $past: the last ones, newest first,
 * each ['kind', 'city', 'ended'] and `ended` 0 for one that is still on.
 */
function act_sky_left(array $over, array $past, int $now): array
{
    foreach ($past as $i => $p) {
        [$kind, $city, $ended] = [(string)$p['kind'], (int)$p['city'], (int)$p['ended']];
        if ($i === 0) {
            unset($over[$kind]);
            foreach ($over as $k => $_) {
                unset($over[$k][$city]);
            }
        }
        if (isset(MCC_ACTS[$kind]) && ($ended === 0 || $ended + MCC_ACTS[$kind]['rest'] * 86400 > $now)) {
            unset($over[$kind][$city]);
        }
    }
    return array_filter($over);
}

/** When the last one was over long enough ago, as a time: nothing comes before it. One that is on keeps the rest away for as long as it is. */
function act_sky_rested(array $past, int $now): int
{
    $until = 0;
    foreach ($past as $p) {
        $until = max($until, ((int)$p['ended'] ?: $now) + MCC_ACT_SKY_GAP);
    }
    return $until;
}

/** The chance of each kind in so many hours, in one: kind => 0.0 to 1.0. */
function act_sky_chances(array $over, float $hours = 1.0): array
{
    $out = [];
    foreach (array_keys($over) as $kind) {
        $out[$kind] = 1 - (1 - MCC_ACT_SKY[$kind] / 10000) ** $hours;
    }
    return $out;
}

/** One of several by weight: key => weight. */
function act_sky_one(array $of): int|string
{
    $n = random_int(1, max(1, (int)array_sum($of)));
    foreach ($of as $key => $weight) {
        if (($n -= $weight) <= 0) {
            return $key;
        }
    }
    return array_key_last($of);
}

/** Draw: ['kind', 'city', 'strength'], or null, which is what it mostly is. $over: what fits where. */
function act_sky_draw(array $over, float $hours = 1.0): ?array
{
    $n = random_int(0, 999999) / 1000000;
    foreach (act_sky_chances($over, $hours) as $kind => $chance) {
        if (($n -= $chance) < 0) {
            return ['kind' => $kind, 'city' => (int)act_sky_one($over[$kind]), 'strength' => (int)act_sky_one(MCC_ACT_SKY_STRENGTH)];
        }
    }
    return null;
}

/* ---- the step ---- */

/** The last ones there were, newest first. */
function act_sky_past(): array
{
    global $db;
    return $db->all('SELECT `kind`, `city`, `ended` FROM `v4_act` ORDER BY `id` DESC LIMIT 40');
}

/** What stands in the way of anything coming by itself, in plain words, or null. Two or three queries: for the staff page, and for the step when a draw has come out. */
function act_sky_shut(int $now): ?string
{
    if (!act_alone()) {
        return 'It is switched off.';
    }
    $past = act_sky_past();
    if (in_array(0, array_map('intval', array_column($past, 'ended')), true)) {
        return 'There is one on.';
    }
    foreach (strings_on(true) as $s) {
        if (in_array($s['kind'], ['flood', 'sick'], true)) {
            return $s['kind'] === 'flood' ? 'There is a city under water.' : 'There is something going round.';
        }
    }
    $rested = act_sky_rested($past, $now);
    return $rested > $now ? 'The last one is not long over. Nothing comes before ' . date('l j F, H:i', $rested) . '.' : null;
}

/** Whether there is any sense in looking. No query. $m: the residents' marks; `actsky_rest` is when the last one will have been over for long enough. */
function act_sky_due(array $m, ?int $now = null): bool
{
    return act_alone() && !acts_known() && (int)($m['actsky_rest'] ?? 0) <= ($now ?? time());
}

/**
 * Draw for the hours since the last look, and when it comes out see whether anything stands in the way, and send it. $send: act_send(), or somebody who only wants to know. What was sent, or null.
 * It is a house step and has the residents' lock, so nobody pulls anything else meanwhile; act_send() asks all of it again under the locks.
 */
function act_sky_step(array &$m = [], ?int $now = null, ?callable $send = null): ?array
{
    $now ??= time();
    $hours = max(1.0, min(MCC_ACT_SKY_LATE, ($now - (int)($m['actsky_at'] ?? $now)) / 3600));
    $m['actsky_at'] = $now;
    $over = act_sky_over($now);
    if (($what = act_sky_draw($over, $hours)) === null) {
        return null;
    }
    $past = act_sky_past();
    if (act_sky_shut($now) !== null) {
        $rested = act_sky_rested($past, $now);
        $m['actsky_rest'] = max((int)($m['actsky_rest'] ?? 0), $rested > $now ? $rested : 0);      // and until then nobody need ask
        return null;
    }
    // it is this kind that comes: over the city that was drawn, or over another it fits when that one has had it lately
    $left = act_sky_left($over, $past, $now)[$what['kind']] ?? [];
    if (!$left) {
        return null;
    }
    $what['city'] = isset($left[$what['city']]) ? $what['city'] : (int)act_sky_one($left);
    $did = ($send ?? act_send(...))($what['kind'], ['city' => $what['city'], 'strength' => $what['strength']]);
    return empty($did['ok']) ? null : $what;
}
resident_house_step('actsky', MCC_ACT_SKY_EVERY, function (array &$m): void {
    act_sky_step($m);
}, act_sky_due(...));

/* ---- what the staff page asks ---- */

/**
 * What is likely now, and where: kind => ['name', 'icon', 'day' => chance in a day if the sky stayed as it is, in percent (0 when it does not fit anywhere), 'cities' => [city => why it fits there]], the
 * likeliest first. What fits is the sky's alone; act_sky_shut() says whether anything stands in the way of all of it. One query, for what has been lately.
 */
function act_sky_odds(int $now): array
{
    $over = act_sky_left(act_sky_over($now), act_sky_past(), $now);
    $day = act_sky_chances($over, 24.0);
    $out = [];
    foreach (array_keys(MCC_ACT_SKY) as $kind) {
        $cities = [];
        foreach (array_keys($over[$kind] ?? []) as $city) {
            $cities[$city] = act_sky_why($kind, $city, $now);
        }
        $out[$kind] = ['name' => MCC_ACTS[$kind]['name'], 'icon' => MCC_ACTS[$kind]['icon'], 'day' => round(100 * ($day[$kind] ?? 0), 1), 'cities' => $cities];
    }
    uasort($out, fn (array $a, array $b): int => $b['day'] <=> $a['day']);
    return $out;
}
