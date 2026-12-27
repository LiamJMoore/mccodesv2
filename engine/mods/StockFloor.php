<?php
declare(strict_types=1);

/**
 * The trading floor: the drawn chart, and the paper that explains a price after it has moved.
 *
 * The stories are made from prices that are already in the history, and from nothing else: which story is printed for a move
 * depends only on the company, the time and the direction. It knows nothing about the next price, so reading it is no
 * help in guessing one. Prices are made in engine/mods/Stocks.php.
 */
const MCC_STOCK_RANGES = [1 => '24 hours', 3 => '3 days', 7 => 'Week', 30 => 'Month', 90 => 'Quarter', 365 => 'Year'];
/** A move is worth a story when it is at least this many times the company's usual one. */
const MCC_STOCK_STORY = 2.2;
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
    'RIVT' => ['Builds ships, and once, by accident, a bridge.', ['The Admiralty orders two and pays for one.', 'A hull is launched on a Friday and floats all the same.', 'The riveters agree to come back.', 'A shipping line loses a liner and wants it replaced by spring.'],
        ['A ship is launched. It is still going down.', 'The dry dock is found to be neither.', 'Somebody has been selling the rivets.', 'The keel is laid the wrong way round.']],
    'COAL' => ['Digs, and would rather not say how deep.', ['A cold week, and another promised.', 'A new seam is found under the old one.', 'The railway signs for five years.', 'The chimneys on Tallow Street are lit in September.'],
        ['The pit is full of water. The water is warm.', 'A mild spell.', 'An inspector goes down and will not come up until it is safe.', 'The canary resigns.']],
    'CABA' => ['Nine theatres, all of them haunted, two of them officially.', ['The understudy is better.', 'A critic is ejected. The house sells out.', 'The new revue is banned in one city and booked in six.', 'The leading man marries the leading lady, again.'],
        ['The chandelier comes down during the quiet part.', 'The leading man loses his voice in a card game.', 'Opening night. Closing night.', 'The orchestra has been paid in tickets.']],
    'FIZZ' => ['Water from a spring behind the bus depot.', ['A doctor recommends it. He owns the spring.', 'The mixer of choice, according to people who mix.', 'A hot week, and the taps are brown.', 'A liner takes ten thousand bottles.'],
        ['The spring stops. A tap is found to have been turned off.', 'A bottle goes off in a lady\'s handbag.', 'A laboratory asks what the mineral is.', 'The labels are printed upside down and nobody notices for a month.']],
    'TILL' => ['Your money is as safe with them as it is with anybody.', ['The manager is seen smiling. An account is opened.', 'Rates go up. So does the ceiling in the banking hall.', 'They call in a loan from a man who can pay it.', 'A rival closes at noon and does not open again.'],
        ['The night deposit is found to have no bottom.', 'A cashier goes to lunch with the reserve.', 'A queue forms because people see a queue.', 'A director is asked about a yacht, and asks which one.']],
    'SURE' => ['Bets that it will not happen to you.', ['A whole winter without one fire.', 'The premiums go up after a thing that nearly happened.', 'A widow settles.', 'Nobody was in the building.'],
        ['Everybody was insured.', 'The warehouse burns. They had insured the other half too.', 'A man claims for his own funeral, in person.', 'A judge reads the small print aloud.']],
    'TRAM' => ['Gets you there. It has never said when.', ['Petrol is short, and everybody remembers the tram.', 'The fare goes up a penny.', 'The late cars run full.', 'The number nine is on time. A plaque is put up.'],
        ['Leaves on the line.', 'A tram goes to the depot with everybody still on it.', 'The drivers want chairs.', 'A cow.']],
    'WING' => ['Flies to eleven cities, usually the one on the ticket.', ['A film star flies Kestrel and says so.', 'The mail contract is theirs.', 'The new machines arrive with both wings.', 'Fog at the port. Everybody flies.'],
        ['The Tuesday flight lands on Thursday.', 'A pilot is found to be somebody\'s nephew.', 'Fuel goes up. Kestrel does not.', 'A door is reported missing by the people beside it.']],
    'FUEL' => ['Pumps it out of the sea and sells it back to the road.', ['A cold morning, a long road, and one pump on it.', 'A new well comes in, and takes the derrick with it.', 'A strike at the pits.', 'The army fills up.'],
        ['A tanker finds the harbour wall.', 'The new well is a very old water main.', 'Everybody walks for a week, to make a point.', 'The price is read out in parliament, and so is the profit.']],
    'CURE' => ['Nuns founded it. Chemists run it.', ['The cough is cured. The hiccups are new.', 'A trial goes well for nine people out of ten.', 'The hospitals order twice in one week.', 'A patent is granted on something nobody can say.'],
        ['The tenth person writes to the papers.', 'The tonic is withdrawn from everybody but the board.', 'The mice have got out, and they look well.', 'A rival makes the same pill in blue.']],
    'SOAP' => ['The city is dirty. They are not in a hurry.', ['A soot week.', 'The hospitals change their minds about washing.', 'The new one smells of lemons. So does the river.', 'They sponsor a boxer. He comes up clean.'],
        ['A bar is found with something in it.', 'Water rationed on the east side.', 'The tallow is late, and nobody will say what is wrong with it.', 'People say they will wait for the rain.']],
    'PRSS' => ['Prints four newspapers that do not speak to each other.', ['A scandal, with photographs.', 'The other paper prints a retraction. Lamplight prints that.', 'A minister resigns in time for the late edition.', 'Nobody believes a word, and everybody buys one.'],
        ['Paper goes up. Ink goes up. News is free.', 'A libel judge owns a mirror.', 'The presses stop at midnight and a week of crosswords is lost.', 'The man it said was dead has come to the front desk.']],
];

/** What the papers say when a company reads out its figures: when they are good, and when they are not. */
const MCC_SHARE_READINGS = [
    'good' => ['The figures are read out and nobody coughs. The dividend goes up.', 'The chairman reads the total twice, because he was asked to. The dividend goes up.', 'A good quarter. The shareholders get cake. The dividend goes up.'],
    'bad' => ['The chairman reads the figures quickly. The dividend is cut.', 'The accounts are late, thin, and in pencil. The dividend is cut.', 'A bad quarter. There was to have been cake. The dividend is cut.'],
];

/** What happened, in words, from rows of v4_share_news: in the same shape as a story from stock_news(). */
function share_stories(array $rows): array
{
    return array_map(function (array $r): array {
        $n = (int)$r['n'];
        $text = match ($r['kind']) {
            'good', 'bad' => MCC_SHARE_READINGS[$r['kind']][crc32($r['stock'] . $r['at']) % 3] . ' It is now ' . $n / 100 . '% a week.',
            'pays' => 'Dividend day: ' . ($n >= 100 ? '$' . number_format($n / 100, 2) : "{$n} cents") . ' a share, and the price drops by as much.',
            'split' => 'A share had got too dear for most pockets. Each one is cut into two of half the price.',
            'merge' => 'Shares had got too cheap to take seriously. Every two are made into one, and odd ones are paid for.',
            'mark' => 'The millionth parcel is delivered, by hand, with a brass band behind it. A share is worth ' . $n . ' times what it was that morning.',
            'bull' => 'They are calling it a bull market: the board is ' . round(($r['now'] / max(1, $r['was']) - 1) * 100) . '% off its lowest.',
            default => 'They are calling it a bear market: the board is ' . round((1 - $r['now'] / max(1, $r['was'])) * 100) . '% off its highest.',
        };
        return ['at' => (int)$r['at'], 'from' => (int)$r['was'], 'to' => (int)$r['now'], 'pc' => ($r['now'] - $r['was']) / max(1, (int)$r['was']), 'text' => $text];
    }, $rows);
}

/** One company's prices over the last $days, oldest first: [[at, price, volume], ...]. */
function stock_prices(int $stock, int $days): array
{
    global $db;
    if ($days > 7) {                // past a week there is a line a day, each at its close
        return array_map(fn (array $d): array => [($d['day'] + 1) * 86400 > time() ? time() : ($d['day'] + 1) * 86400 - 1, $d['close'], $d['vol']], shares_days($stock, $days));
    }
    return array_map(fn (array $r): array => [(int)$r['at'], (int)$r['price'], (int)$r['vol']], $db->all('SELECT `at`, `price`, `vol` FROM `v3_stock_history` WHERE `stock` = ? AND `at` >= ? ORDER BY `at`', [$stock, time() - $days * 86400]));
}

/**
 * The moves worth a line in the paper, newest first: [['at', 'from', 'to', 'pc', 'text'], ...]. $s is the company's row. The day is cut into
 * six-hour editions, and each prints the largest move in it, once that edition is over.
 */
function stock_news(array $s, array $prices, int $limit = 6, ?int $now = null): array
{
    $now ??= time();
    $usual = max(1, (int)$s['swing']) * 0.0013 / sqrt(96);              // a usual move, as in SharesModel.php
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
 * $avg is what each of the player's shares cost, or 0. $beside is the index over the same time, drawn from where the price began.
 */
function stock_chart(array $s, array $prices, float $avg, array $news, int $days, array $beside = []): string
{
    if (count($prices) < 2) {
        return "<div class='chart none'><p>There is no history yet. The first line is drawn after two moves of the price, which is half an hour from an empty board.</p></div>";
    }
    $vals = array_column($prices, 1);
    [$low, $high] = [min($vals), max($vals)];
    $other = [];
    if (count($beside) > 1) {
        $scale = $prices[0][1] / max(1, $beside[0][1]);
        $other = array_map(fn (array $b): array => [$b[0], $b[1] * $scale], array_values(array_filter($beside, fn (array $b): bool => $b[0] >= $prices[0][0])));
        [$low, $high] = [min($low, ...array_column($other, 1)), max($high, ...array_column($other, 1))];
    }
    $most = max(1, ...array_map(fn (array $p): int => $p[2] ?? 0, $prices));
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
        $every = $days === 1 ? 21600 : ($days <= 7 ? 86400 : ($days === 30 ? 7 * 86400 : 14 * 86400));
        $said = -99;
        for ($at = (intdiv($t0, $every) + 1) * $every; $at < $t1; $at += $every) {
            if ($x($at) > 30 && $x($at) < $w - $r - 20 && $x($at) - $said > 60) {
                $said = $x($at);
                $grid .= "<path d='M{$x($at)} {$t}V" . ($h - $b) . "' class='g'/><text x='{$x($at)}' y='" . ($h - 8) . "' text-anchor='middle'>" . date($days === 1 ? 'H:i' : ($days <= 7 ? 'D' : 'j M'), $at) . '</text>';
            }
        }
        $line = '';
        $thin = $kind === 'narrow' ? max(1, intdiv(count($prices), 170)) : 1;
        $bars = '';
        $some = max(1, (int)ceil(count($prices) / ($kind === 'narrow' ? 48 : 96)));                  // so many moves to a bar
        $lots = array_chunk($prices, $some);
        $full = max(1, ...array_map(fn (array $c): int => array_sum(array_map(fn (array $p): int => $p[2] ?? 0, $c)), $lots));
        foreach ($most > 1 ? $lots : [] as $k => $c) {
            $tall = round(46 * array_sum(array_map(fn (array $p): int => $p[2] ?? 0, $c)) / $full, 1);
            $wide = ($w - $l - $r) / count($lots);
            $bars .= 'M' . round($l + $wide * $k + .5, 1) . ' ' . ($h - $b) . "v-{$tall}h" . round(max(1, $wide - 1.5), 1) . "v{$tall}z";
        }
        $also = '';
        foreach ($other as $i => [$at, $p]) {
            $also .= $i % $thin === 0 || $i === count($other) - 1 ? "{$x($at)},{$y($p)} " : '';
        }
        foreach ($prices as $i => [$at, $p]) {
            if ($i % $thin !== 0 && $i !== count($prices) - 1) {
                continue;
            }
            $line .= "{$x($at)},{$y($p)} ";
        }
        $marks = '';
        $taken = [];
        foreach ($news as $i => $n) {
            if ($n['at'] >= $t0 && !array_filter($taken, fn (float $o): bool => abs($o - $x($n['at'])) < 19)) {        // no mark on top of another
                $taken[] = $x($n['at']);
                $marks .= "<g class='mark'><path d='M{$x($n['at'])} {$y($n['to'])}V" . ($h - $b) . "'/><circle cx='{$x($n['at'])}' cy='" . ($h - $b) . "' r='9'/><text x='{$x($n['at'])}' y='" . ($h - $b + 4.5) . "' text-anchor='middle'>" . ($i + 1) . '</text></g>';
            }
        }
        $mine = $near ? "<path d='M{$l} {$y($avg)}H" . ($w - $r) . "' class='paid'/><text x='" . ($l + 6) . "' y='" . ($y($avg) - 7) . "' class='paid-t'>You paid " . number_format($avg) . '</text>' : '';
        $area = "{$l}," . ($h - $b) . " {$line}{$x($last[0])}," . ($h - $b);
        $out .= "<svg class='{$kind}' viewBox='0 0 {$w} {$h}' data-box='{$l},{$t}," . ($w - $l - $r) . ',' . ($h - $t - $b) . "' role='img' aria-label='" . e("{$s['name']}: from \${$prices[0][1]} to \${$last[1]}, lowest \${$low}, highest \${$high}") . "'>{$grid}<path d='{$bars}' class='vol'/><polygon points='{$area}' class='area'/>" . ($also !== '' ? "<polyline points='{$also}' class='also'/>" : '') . "{$mine}<polyline points='{$line}' class='line'/>{$marks}
    <circle cx='{$x($last[0])}' cy='{$y($last[1])}' r='5' class='dot'/><g class='tag-now'><rect x='" . ($w - $r + 3) . "' y='" . ($y($last[1]) - 12) . "' width='" . ($r - 6) . "' height='24' rx='4'/><text x='" . ($w - $r / 2) . "' y='" . ($y($last[1]) + 5.5) . "' text-anchor='middle'>" . number_format($last[1]) . "</text></g><g class='read' hidden><path d='M0 {$t}V" . ($h - $b) . "'/><circle r='5'/></g></svg>";
    }
    return "<div class='chart " . ($up ? 'up' : 'down') . "' data-days='{$days}' data-points='" . e((string)json_encode(array_map(fn (array $p): array => [$p[0], $p[1]], $prices))) . "' data-min='{$min}' data-max='{$max}'>{$out}<p class='readout' aria-hidden='true'></p></div>";
}

/** "up 2.1%", with an arrow: never told by colour alone. */
function stock_moved(float $from, float $to): string
{
    $pc = $from > 0 ? round(($to - $from) / $from * 100, 1) : 0;
    return $pc === 0.0 || $pc === 0 ? "<span class='flat'>no change</span>" : ($pc > 0 ? "<span class='up'>&#9650; {$pc}%</span>" : "<span class='down'>&#9660; " . abs($pc) . '%</span>');
}
