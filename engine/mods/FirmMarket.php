<?php
declare(strict_types=1);

/**
 * What every company shares: the weather, the headlines, the price of goods, what the public wants, and how many others
 * are after the same customers. One row a day in v4_firm_days, the same for everybody, thrown once. The sky and the
 * headline are thrown a few days ahead, so there is a forecast to read; prices only when their day comes.
 */
const MCC_FIRM_SKY = ['clear' => 40, 'cloud' => 25, 'rain' => 20, 'fog' => 8, 'storm' => 7];
const MCC_FIRM_SKY_NAMES = ['clear' => 'Clear', 'cloud' => 'Overcast', 'rain' => 'Rain', 'fog' => 'Fog', 'storm' => 'Storm'];
const MCC_FIRM_FORECAST = 3;               // days ahead that are already decided
const MCC_FIRM_FORECAST_TRUE = 80;         // percent of forecasts that are right
const MCC_FIRM_MARKET = [6, 10, 0.35];      // a market feeds this many companies of a kind, and one more for each so many active players; how sharply more than that bites

/** The day a moment falls in, as a number (days since 1970, by the server's calendar). */
function firm_today(?int $now = null): int
{
    return intdiv((int)strtotime(date('Y-m-d', $now ?? time()) . ' 00:00:00 UTC'), 86400);
}

/** When a day ends: the midnight after it. */
function firm_midnight(int $day): int
{
    return (int)strtotime(gmdate('Y-m-d', ($day + 1) * 86400) . ' 00:00:00');
}

function firm_date(int $day, string $format = 'j M'): string
{
    return gmdate($format, $day * 86400);
}

/** 1 for Monday to 7 for Sunday. */
function firm_dow(int $day): int
{
    return ($day + 3) % 7 + 1;
}

/** What is left for each company when `$n` ordinary-sized ones share a trade: 1 for one alone, falling slowly. */
function firm_crowd(float $n, int $active = 0): float
{
    [$room, $per, $bite] = MCC_FIRM_MARKET;
    $k = $room + intdiv($active, $per);
    return (($k + 1) / ($k + max(1.0, $n))) ** $bite;
}

function firm_throw_sky(): string
{
    $n = random_int(1, 100);
    foreach (MCC_FIRM_SKY as $sky => $share) {
        if (($n -= $share) <= 0) {
            return $sky;
        }
    }
    return 'clear';
}

function firm_throw_news(): int
{
    $n = random_int(1, 100);
    return $n <= 28 ? 0 : ($n <= 80 ? 1 : 2);
}

/** Tomorrow's prices from today's. They wander, and are drawn back to what a thing is worth, which falls when many companies make it. $crowd is maker's kind => firm_crowd(). */
function firm_prices_next(array $p, array $crowd = []): array
{
    $out = [];
    foreach (MCC_FIRM_GOODS as $good => $g) {
        $home = $g['base'] * ($crowd[$g['maker'] ?? ''] ?? 1);
        $was = (float)($p[$good] ?? $home);
        $out[$good] = round(max($g['base'] * 0.4, min($g['base'] * 1.9, $was + ($home - $was) * 0.06 + $was * $g['move'] / 1000 * firm_swing())), 2);
    }
    foreach (MCC_FIRM_TIDES as $tide => $name) {
        $was = (float)($p[$tide] ?? 100);
        $out[$tide] = round(max(55, min(160, $was + (100 - $was) * 0.08 + 5.5 * firm_swing())), 1);
    }
    return $out;
}

/** The shared days from $from to $to (inclusive), made if they are not there yet: day => ['sky', 'news', 'active', 'price']. */
function firm_days(int $from, int $to): array
{
    global $db;
    $read = function () use ($db, $from, $to): array {
        $out = [];
        foreach ($db->all('SELECT `day`, `sky`, `news`, `active`, `prices` FROM `v4_firm_days` WHERE `day` BETWEEN ? AND ? ORDER BY `day`', [$from, $to]) as $r) {
            $out[(int)$r['day']] = ['sky' => $r['sky'], 'news' => (int)$r['news'], 'active' => (int)$r['active'], 'price' => $r['prices'] !== '' ? json_decode($r['prices'], true) : null];
        }
        return $out;
    };
    $days = $read();
    $today = firm_today();
    $last = min($to, $today);
    if (!isset($days[$to]) || ($last >= $from && !isset($days[$last]['price']))) {
        firm_days_make($to);
        $days = $read();
    }
    return $days;
}

/** Fill in the shared days up to $to. One request does it; whoever else needs them waits for it. Never call it inside a transaction. */
function firm_days_make(int $to): void
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_firm_day', '_', LEFT(MD5(DATABASE()), 16)), 15)") !== 1) {
        return;
    }
    try {
        $db->transaction(function () use ($db, $to) {
            $today = min($to, firm_today());
            $db->exec("UPDATE `v4_firm_days` SET `prices` = '' WHERE `prices` <> '' AND `prices` NOT LIKE '%}'");      // a list that was cut short (see the top of boot.php) is thrown again
            $last = $db->row("SELECT `day`, `prices` FROM `v4_firm_days` WHERE `prices` <> '' ORDER BY `day` DESC LIMIT 1");
            $from = $last === null ? $today - 30 : max((int)$last['day'] + 1, $today - 40);     // a new game gets a month of history, so the charts have something to say
            $price = $last === null ? [] : (json_decode($last['prices'], true) ?: []);
            if ($from <= $today) {
                $active = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` <> 0', [time() - 7 * 86400], 0);
                $crowd = [];
                foreach ($db->all('SELECT `kind`, SUM(`pull`) / 100 AS `n` FROM `v4_firms` WHERE `state` = \'open\' AND `npc` = 0 GROUP BY `kind`') as $r) {
                    $crowd[$r['kind']] = firm_crowd((float)$r['n'], $active);
                }
                for ($d = $from; $d <= $today; $d++) {
                    $price = firm_prices_next($price, $crowd);
                    $db->run("INSERT INTO `v4_firm_days` (`day`, `sky`, `news`, `active`, `prices`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `prices` = IF(`prices` = '', VALUES(`prices`), `prices`), `active` = VALUES(`active`)",
                        [$d, firm_throw_sky(), firm_throw_news(), $active, json_encode($price)]);
                }
            }
            for ($d = $today + 1; $d <= max($to, $today + MCC_FIRM_FORECAST); $d++) {
                $db->run("INSERT IGNORE INTO `v4_firm_days` (`day`, `sky`, `news`, `active`, `prices`) VALUES (?, ?, ?, 0, '')", [$d, firm_throw_sky(), firm_throw_news()]);
            }
        });
    } finally {                                                         // a row somebody holds ends it early when it is residents who ask: the next must not wait for a lock nobody uses
        $db->value("SELECT RELEASE_LOCK(CONCAT('mcc_firm_day', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/** What the forecast says about a day: usually the truth. The same wrong answer for everybody who asks. */
function firm_forecast(int $day, array $truth): array
{
    $h = hash('sha256', 'forecast|' . $day);
    if (hexdec(substr($h, 0, 4)) % 100 < MCC_FIRM_FORECAST_TRUE) {
        return $truth;
    }
    $skies = array_values(array_diff(array_keys(MCC_FIRM_SKY), [$truth['sky']]));
    return ['sky' => $skies[hexdec(substr($h, 4, 4)) % count($skies)], 'news' => ($truth['news'] + 1 + hexdec(substr($h, 8, 2)) % 2) % 3] + $truth;
}

/** The weather over the city today: the city's own, if the game has one (city_weather($city) giving words such as "heavy rain"), or the companies'. */
function firm_sky_now(string $sky, int $city): string
{
    if (function_exists('city_weather')) {
        $w = city_weather($city);
        $w = strtolower(is_array($w) ? (string)($w['key'] ?? $w['kind'] ?? $w['name'] ?? '') : (string)$w);
        foreach (['storm' => 'storm|gale|thunder', 'fog' => 'fog|mist', 'rain' => 'rain|snow|sleet|drizzle', 'cloud' => 'cloud|overcast|grey', 'clear' => 'clear|sun|dry|fair'] as $is => $words) {
            if (preg_match("/{$words}/", $w)) {
                return $is;
            }
        }
    }
    return $sky;
}

/** How crowded a trade was on a day: thrown together once, by whichever company closes its books first, and the same for all of them. Residents' companies are not counted, and with $keep false (when one of those asks) nothing is written down. */
function firm_market(int $day, string $kind, int $active, bool $keep = true): float
{
    global $db;
    $n = $db->value('SELECT `pulls` FROM `v4_firm_market` WHERE `day` = ? AND `kind` = ?', [$day, $kind]);
    if ($n === null) {
        $sum = (int)$db->value("SELECT COALESCE(SUM(`pull`), 0) FROM `v4_firms` WHERE `kind` = ? AND `state` = 'open' AND `npc` = 0", [$kind]);
        if (!$keep) {
            return firm_crowd($sum / 100, $active);
        }
        $db->exec('INSERT IGNORE INTO `v4_firm_market` (`day`, `kind`, `pulls`) VALUES (?, ?, ?)', [$day, $kind, $sum]);
        $n = $db->value('SELECT `pulls` FROM `v4_firm_market` WHERE `day` = ? AND `kind` = ? LOCK IN SHARE MODE', [$day, $kind], $sum);
    }
    return firm_crowd((int)$n / 100, $active);
}
