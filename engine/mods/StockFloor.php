<?php
declare(strict_types=1);

/**
 * The trading floor: the drawn chart, and the paper that explains a price after it has moved.
 *
 * The stories are made from prices that are already in the history, and from nothing else: which story is printed for a move
 * depends only on the company, the time and the direction. It knows nothing about the next price, so reading it is no
 * help in guessing one. Prices are made in engine/mods/Stocks.php.
 */
const MCC_STOCK_RANGES = [1 => 'Today', 3 => '3 days', 7 => 'Week'];
/** A move is worth a story when it is at least this share of the company's usual swing. */
const MCC_STOCK_STORY = 0.7;
/** symbol => [what it does, stories for a rise, stories for a fall]. */
const MCC_STOCK_STORIES = [
    'BRIX' => ['Takes apart what other people have finished with.', ['A ship nobody claims is claimed by Brixton.', 'The council pays Brixton to remove a bridge. The bridge is worth more in pieces.', 'Copper is up and so are the railings on Fifth.', 'An inspector visits the yard and finds nothing. Buyers find that encouraging.'],
        ['A crane is repossessed, then dismantled, by Brixton, by mistake.', 'The big magnet is off for repairs.', 'Forty tons of brass turn out to be paint.', 'A customer asks for his car back.']],
    'NEON' => ['Eleven casinos and one very bright street.', ['A coach party stays a second week.', 'The new roulette room opens. The clocks have been taken out.', 'Neon Row announces that the lights will stay on.', 'A minister is seen losing at cards. Business is good.'],
        ['Somebody wins. They are asked not to come back.', 'A power cut lasts nine minutes and costs a fortune.', 'The licensing board wakes up.', 'A dealer is found to have been counting for the other side.']],
    'DOCK' => ['Moves crates and does not ask about them.', ['Two rivals sink the same week. Eastdock moves the cargo.', 'The night shift signs for a year.', 'A new berth opens and is full by lunch.', 'Customs changes its hours. Eastdock had already heard.'],
        ['Fog. Nothing in, nothing out.', 'A strike over the quality of the tea enters its second day.', 'A container is opened by accident, in front of people.', 'One crane driver is ill. There is one crane driver.']],
    'PAWN' => ['Lends on anything that can be carried in.', ['Rent day falls on a Monday. The queue goes round the corner.', 'A wedding season full of doubts.', 'The holiday is over and everyone would like their money back.', 'Golden Pawn opens on Sundays.'],
        ['A window full of rings turns out to be glass.', 'Payday. People buy their things back.', 'The police recognise a clock.', 'A valuer is let go, with his thumb on the scale.']],
    'VLT' => ['Locks, guards and people who stand by doors.', ['A robbery across town. Orders double by the evening.', 'Vault Street wins the contract for the mint.', 'A new lock is shown to the press. The press cannot open it.', 'Three banks change their doors in a week.'],
        ['A vault is opened with a butter knife, at a demonstration.', 'A guard sleeps through his own retirement party.', 'The master key is found. It had not been reported lost.', 'A quiet week for crime is a bad week for doors.']],
    'RUSH' => ['Boys on bicycles, and lately one van.', ['The post is late again. Rush is not.', 'The van is mended.', 'A lawyer sends the same letter to nine hundred people.', 'Rain keeps everyone in and everything delivered.'],
        ['The van is stolen, with the parcels.', 'Every bicycle on Harbour Hill has the same puncture.', 'A courier opens an envelope and buys a house.', 'Rush delivers a week of post to the wrong city.']],
    'IRON' => ['Gyms where nobody smiles.', ['A champion says where he trains.', 'January thinking arrives early.', 'Ironworks buys the building next door to make room for more weights.', 'The fight on Saturday sells out.'],
        ['The champion loses. He changes his mind about where he trains.', 'A ceiling meets a barbell.', 'Members ask for a window.', 'Ironworks is asked what is in the tonic.']],
    'SMOK' => ['Beer, and a smell the whole district knows.', ['A hot week.', 'The rival brewery burns down. Smokestack sends flowers.', 'The dark one wins a medal.', 'The taps run late for the cup final.'],
        ['A rat is found in the vat. It had been there some time.', 'The barley is wet.', 'A temperance march, unusually well attended.', 'The duty on beer goes up at midnight.']],
];

/** One company's prices over the last $days, oldest first: [[at, price], ...]. */
function stock_prices(int $stock, int $days): array
{
    global $db;
    return array_map(fn (array $r): array => [(int)$r['at'], (int)$r['price']], $db->all('SELECT `at`, `price` FROM `v3_stock_history` WHERE `stock` = ? AND `at` >= ? ORDER BY `at`', [$stock, time() - $days * 86400]));
}

/**
 * The moves worth a line in the paper, newest first: [['at', 'from', 'to', 'pc', 'text'], ...]. $s is the company's row. The day is cut into
 * six-hour editions, and each prints the largest move in it, once that edition is over.
 */
function stock_news(array $s, array $prices, int $limit = 6, ?int $now = null): array
{
    $now ??= time();
    $usual = max(1, (int)$s['swing']) / 1000;
    $best = [];
    foreach ($prices as $i => [$at, $price]) {
        $edition = intdiv($at, 21600);
        if ($i === 0 || $edition >= intdiv($now, 21600)) {
            continue;                                   // still being written
        }
        $pc = ($price - $prices[$i - 1][1]) / max(1, $prices[$i - 1][1]);
        if (abs($pc) >= $usual * MCC_STOCK_STORY && abs($pc) > abs($best[$edition]['pc'] ?? 0)) {
            $best[$edition] = ['at' => $at, 'from' => $prices[$i - 1][1], 'to' => $price, 'pc' => $pc];
        }
    }
    $stories = MCC_STOCK_STORIES[$s['symbol']] ?? ['', ['Buyers all have the same idea at once.', 'A good word in the right ear.', 'The books are opened, and they balance.'], ['Sellers all have the same idea at once.', 'A bad word in the right ear.', 'The books are opened.']];
    $out = [];
    $told = [];
    ksort($best);
    foreach ($best as $n) {
        $pool = $stories[$n['pc'] > 0 ? 1 : 2];
        for ($k = crc32($s['symbol'] . $n['at']) % count($pool), $i = 1; $i < count($pool) && in_array($pool[$k], $told, true); $i++) {
            $k = ($k + 1) % count($pool);               // not one of the last few again
        }
        $text = $pool[$k];
        $told = array_slice([$text, ...$told], 0, 5);
        $out[] = $n + ['text' => $text];
    }
    return array_slice(array_reverse($out), 0, $limit);
}

/**
 * The chart: the price as a line, the price the player paid as a dashed one, and a numbered mark for every story.
 * $avg is what each of the player's shares cost, or 0.
 */
function stock_chart(array $s, array $prices, float $avg, array $news, int $days): string
{
    if (count($prices) < 2) {
        return "<div class='chart none'><p>There is no history yet. The first line is drawn after two moves of the price, which is half an hour from an empty board.</p></div>";
    }
    $vals = array_column($prices, 1);
    [$low, $high] = [min($vals), max($vals)];
    $near = $avg > 0 && $avg > $low * .7 && $avg < $high * 1.3;            // a price paid far off the chart would flatten the line
    [$min, $max] = $near ? [min($low, $avg), max($high, $avg)] : [$low, $high];
    $pad = max(1, ($max - $min) * .1);
    $min = max(0, $min - $pad);
    $max += $pad;
    // grid lines at round prices
    $step = 10 ** floor(log10(max(1, ($max - $min) / 3)));
    foreach ([1, 2, 5, 10] as $m) {
        if (($max - $min) / ($step * $m) <= 5) {
            $step = max(1, $step * $m);
            break;
        }
    }
    $last = $prices[count($prices) - 1];
    $up = $last[1] >= $prices[0][1];
    $out = '';
    // drawn twice: once wide, and once for a phone, where the wide one's figures would be too small to read
    foreach (['wide' => [760, 330, 4, 64, 22, 30], 'narrow' => [380, 262, 2, 56, 20, 30]] as $kind => [$w, $h, $l, $r, $t, $b]) {
        $t0 = $prices[0][0];
        $t1 = max($t0 + 1, $prices[count($prices) - 1][0]);
        $x = fn (int $at): float => round($l + ($w - $l - $r) * ($at - $t0) / ($t1 - $t0), 1);
        $y = fn (float $p): float => round($t + ($h - $t - $b) * (1 - ($p - $min) / ($max - $min)), 1);
        $grid = '';
        for ($p = ceil($min / $step) * $step; $p <= $max; $p += $step) {
            $grid .= "<path d='M{$l} {$y($p)}H" . ($w - $r) . "' class='g'/>" . (abs($y($p) - $y($last[1])) > 15 ? "<text x='" . ($w - $r + 8) . "' y='" . ($y($p) + 5) . "'>" . number_format($p) . '</text>' : '');
        }
        $every = $days === 1 ? 21600 : 86400;
        $said = -99;
        for ($at = (intdiv($t0, $every) + 1) * $every; $at < $t1; $at += $every) {
            if ($x($at) > 30 && $x($at) < $w - $r - 20 && $x($at) - $said > 60) {
                $said = $x($at);
                $grid .= "<path d='M{$x($at)} {$t}V" . ($h - $b) . "' class='g'/><text x='{$x($at)}' y='" . ($h - 8) . "' text-anchor='middle'>" . date($days === 1 ? 'H:i' : 'D', $at) . '</text>';
            }
        }
        $line = '';
        $thin = $kind === 'narrow' ? max(1, intdiv(count($prices), 170)) : 1;
        foreach ($prices as $i => [$at, $p]) {
            if ($i % $thin !== 0 && $i !== count($prices) - 1) {
                continue;
            }
            $line .= "{$x($at)},{$y($p)} ";
        }
        $marks = '';
        foreach ($news as $i => $n) {
            if ($n['at'] >= $t0) {
                $marks .= "<g class='mark'><path d='M{$x($n['at'])} {$y($n['to'])}V" . ($h - $b) . "'/><circle cx='{$x($n['at'])}' cy='" . ($h - $b) . "' r='9'/><text x='{$x($n['at'])}' y='" . ($h - $b + 4.5) . "' text-anchor='middle'>" . ($i + 1) . '</text></g>';
            }
        }
        $mine = $near ? "<path d='M{$l} {$y($avg)}H" . ($w - $r) . "' class='paid'/><text x='" . ($l + 6) . "' y='" . ($y($avg) - 7) . "' class='paid-t'>You paid " . number_format($avg) . '</text>' : '';
        $area = "{$l}," . ($h - $b) . " {$line}{$x($last[0])}," . ($h - $b);
        $out .= "<svg class='{$kind}' viewBox='0 0 {$w} {$h}' data-box='{$l},{$t}," . ($w - $l - $r) . ',' . ($h - $t - $b) . "' role='img' aria-label='" . e("{$s['name']}: from \${$prices[0][1]} to \${$last[1]}, lowest \${$low}, highest \${$high}") . "'>{$grid}<polygon points='{$area}' class='area'/>{$mine}<polyline points='{$line}' class='line'/>{$marks}
    <circle cx='{$x($last[0])}' cy='{$y($last[1])}' r='5' class='dot'/><g class='tag-now'><rect x='" . ($w - $r + 3) . "' y='" . ($y($last[1]) - 12) . "' width='" . ($r - 6) . "' height='24' rx='4'/><text x='" . ($w - $r / 2) . "' y='" . ($y($last[1]) + 5.5) . "' text-anchor='middle'>" . number_format($last[1]) . "</text></g><g class='read' hidden><path d='M0 {$t}V" . ($h - $b) . "'/><circle r='5'/></g></svg>";
    }
    return "<div class='chart " . ($up ? 'up' : 'down') . "' data-points='" . e((string)json_encode($prices)) . "' data-min='{$min}' data-max='{$max}'>{$out}<p class='readout' aria-hidden='true'></p></div>";
}

/** "up 2.1%", with an arrow: never told by colour alone. */
function stock_moved(float $from, float $to): string
{
    $pc = $from > 0 ? round(($to - $from) / $from * 100, 1) : 0;
    return $pc === 0.0 || $pc === 0 ? "<span class='flat'>no change</span>" : ($pc > 0 ? "<span class='up'>&#9650; {$pc}%</span>" : "<span class='down'>&#9660; " . abs($pc) . '%</span>');
}
