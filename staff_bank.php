<?php
declare(strict_types=1);
/**
 * LMCodes: staff, the Reserve (engine/mods/EconomyBank.php): the rate, the press, the furnace and the rest. What is done here reaches residents and their companies over days, and nobody else.
 * Asking what a lever would do is a plain look (?pull=print&amount=...) and changes nothing. Pulling one is a POST with a token, and what came of it is shown by a page of its own. How it is drawn is in engine/mods/EconomyBankView.php.
 */
global $db, $userid, $h, $set;
require_once('sglobals.php');
staff_need('administrator');
if (isset($_POST['do'])) {
    $said = '';
    if (staff_sent('staff_bank', $said)) {
        $lever = in_choice('lever', array_keys(MCC_ECON_LEVERS), '', $_POST);
        if (in_choice('do', ['pull', 'stop'], '', $_POST) === 'stop') {
            $why = econ_bank_stop(in_int('id', 0, $_POST), (int)$userid);
            $said = $why === null ? play_outcome('win', 'Stopped', 'What it has done stays done, and so does the bill for that. It is under Running now until it is paid.') : staff_error($why);
        } elseif ($lever !== '') {
            $did = econ_bank_pull($lever, $_POST, (int)$userid);
            $said = $did['ok'] ? play_outcome('win', e($did['title']), 'The lever is down. It works a day at a time, and so does the bill.') : staff_error($did['why']);
        }
    }
    $_SESSION['reserve_said'] = [(int)$userid, time(), $said];
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    ob_start();
    echo $said;                                                    // what engine/mods/Press.php keeps, for somebody whose signal goes just now
    header('Location: staff_bank.php', true, 303);
    exit;
}
[$to, $at, $said] = $_SESSION['reserve_said'] ?? [0, 0, ''];
$said = $to === (int)$userid && $at > time() - 120 ? $said : '';
unset($_SESSION['reserve_said']);

$cities = city_names();
$rows = econ_rows();
$bank = econ_bank();

$token = request_csrf_code('staff_bank');

// what was asked about, if anything was
$open = in_choice('pull', array_keys(MCC_ECON_LEVERS), '', $_GET);
$plan = [];
if ($open !== '') {
    [$args, $no] = reserve_typed($open, $_GET);
    $plan = $no === null ? econ_bank_plan($open, $args) : ['why' => $no];
}
$refused = $plan['why'] ?? null;
$ask = $open !== '' && $refused === null;                         // the docket has the page to itself: its sums take queries of their own
$banks = !$ask || in_array($open, ['bailout', 'fail'], true) ? econ_banks() : [];

echo staff_page_head('The Reserve', 'Money is made here, and unmade. Every lever takes days to work, and every one has a bill. Residents and their companies pay it: no player is ever charged.') . $said;
if ($ask) {
    echo reserve_docket($open, $args, $plan, $token);
}

// ---- how things stand
$all = $rows[0] ?? null;
$past = [0 => reserve_past(0, MCC_ECON_KEEP)];
$week = $all === null ? null : ($past[0][(int)$all['day'] - 7] ?? null);
$up = $all === null ? null : reserve_week($past[0], (int)$all['day']);
$upwas = $all === null ? null : reserve_week($past[0], (int)$all['day'] - 7);
$then = fn (string $k): ?float => $week === null ? null : $week[$k] / 10;
$from = fn (string $k): string => $week === null ? '' : 'A week ago: ' . reserve_price((int)$week[$k]);
echo "<section class='rv-board'><h4 class='rv-sr'>How things stand</h4><ul class='rv-dials'>"
    . reserve_dial('inflation', 'Inflation', $up, $up === null ? '' : number_format($up, 1) . '% a week', $upwas, $up === null ? 'It takes a week of prices to know' : 'How fast living gets dearer')
    . reserve_dial('cost', 'Living', $all === null ? null : $all['cost'] / 10, $all === null ? '' : reserve_price((int)$all['cost']), $then('cost'), $from('cost'))
    . reserve_dial('rent', 'Rent', $all === null ? null : $all['rent'] / 10, $all === null ? '' : reserve_price((int)$all['rent']), $then('rent'), $from('rent'))
    . reserve_dial('idle', 'Out of work', $all === null ? null : econ_idle($all), $all === null ? '' : number_format(econ_idle($all), 1) . '%', $week === null ? null : reserve_idle($week) / 10, $week === null ? '' : 'A week ago: ' . reserve_rate(reserve_idle($week)))
    . reserve_dial('calm', 'Trust in money', (float)$bank['calm'], (int)$bank['calm'] . ' of 100', null, 'Quickly lost')
    . "</ul><dl class='rv-sums'><div><dt>The rate</dt><dd>" . reserve_rate((int)$bank['rate']) . '</dd>' . ((int)$bank['want'] !== (int)$bank['rate'] ? '<dd><small>on its way to ' . reserve_rate((int)$bank['want']) . '</small></dd>' : '') . '</div><div><dt>Money there is</dt><dd>' . (($all['money'] ?? 0) > 0 ? worth_short((int)$all['money']) : 'Not counted') . '</dd>' . (($week['money'] ?? 0) > 0 ? '<dd><small>' . worth_short($week['money']) . ' a week ago</small></dd>' : '') . '</div><div><dt>Printed, ever</dt><dd>' . worth_short((int)$bank['printed']) . '</dd></div><div><dt>Burnt, ever</dt><dd>' . worth_short((int)$bank['burnt']) . '</dd></div></dl>' . reserve_whys(econ_rows()[0]['st']['why'] ?? [])
    . ((int)($set['resident_paused'] ?? 0) === 1 || (int)($set['resident_target'] ?? 0) === 0 ? "<p class='rv-off'>The residents are standing still, so no day is worked out and no lever moves. <a href='staff_residents.php'>Set them going</a>.</p>" : ($all === null ? "<p class='rv-off'>The first day has not been counted. It is done a little at a time while the residents are about, and the needles move when it is.</p>" : "<p class='rv-at'>As counted on " . reserve_date((int)$all['day'], 'l j F') . '. The thin needle is a week ago.</p>')) . '</section>';

if ($ask) {
    echo '<section><h4>Or a different figure</h4>' . reserve_levers([], $open, $_GET, null, $cities, $rows, $banks, true) . "<p><a href='staff_bank.php#levers'>All the levers</a></p></section>";
    $h->endpage();
    exit;
}

$acts = econ_acts(null);
$on = array_filter($acts, fn (array $a): bool => $a['state'] === 'on');
$off = array_slice(array_filter($acts, fn (array $a): bool => $a['state'] !== 'on'), 0, MCC_RESERVE_DESK_PAST);
echo "<nav class='tabs rv-jump' aria-label='On this page'><a href='#now'>Running now</a><a href='#levers'>The levers</a><a href='#houses'>The savings houses</a><a href='#line'>" . MCC_RESERVE_DESK_DAYS . ' days</a>' . ($rows !== [] ? "<a href='#cities'>City by city</a>" : '') . ($off ? "<a href='#before'>Done before</a>" : '') . '</nav>';
echo "<section id='now'><h4>Running now</h4>" . reserve_running($on, $bank, $token) . '</section>';
echo "<section id='levers'><h4>The levers</h4>" . reserve_levers(array_count_values(array_column($on, 'lever')), $open, $_GET, $refused, $cities, $rows, $banks) . '</section>';
echo '<section id="houses"><h4>The savings houses</h4><p class="quiet">Where residents keep what they put by. A shaky one can have a run on it, and one with a run on it can fail.</p>' . reserve_houses($banks) . '</section>';

// ---- the last weeks, in one city or in all of them
$city = isset($cities[$c = in_int('city', 0, $_GET)]) ? $c : 0;
$past += $city > 0 ? [$city => reserve_past($city, MCC_ECON_KEEP)] : [];
$line = array_filter($past[$city], fn (int $day): bool => $day > econ_day() - MCC_RESERVE_DESK_DAYS, ARRAY_FILTER_USE_KEY);
echo "<section id='line'><h4>The last " . MCC_RESERVE_DESK_DAYS . ' days' . ($city > 0 ? ' in ' . e($cities[$city]) : '') . '</h4>' . ($city > 0 ? "<p><a href='staff_bank.php#line'>All the cities together</a></p>" : '');
if (count($line) < 2) {
    echo "<p class='rv-still'>A line needs two days to run between. There " . (count($line) === 1 ? 'is one.' : 'are none yet.') . '</p>';
} else {
    [$marks, $key] = reserve_marks($acts, $city, array_key_first($line), array_key_last($line));
    $col = fn (string $k): array => array_map(fn (array $r): int => $r[$k], $line);
    $money = array_filter($col('money'));
    $say = fn (int $n): string => round($n / 10) . '%';
    echo "<div class='rv-strips'>" . reserve_strip('Living and wages', [['Living', 'a', $col('cost')], ['Wages', 'b', $col('wage')]], $say, $marks, 100, 1000)
        . reserve_strip('Rent', [['Rent', 'a', $col('rent')]], $say, $marks, 100, 1000)
        . reserve_strip('Out of work', [['Out of work', 'a', array_map(reserve_idle(...), $line)]], reserve_rate(...), $marks, 50)
        . (count($money) > 1 ? reserve_strip('Money residents have', [['Money', 'a', $money]], worth_short(...), $marks, intdiv(max($money), 20)) : '') . "</div><p class='quiet'>Living, wages and rent are in percent of the usual, which is the heavy line at 100%.</p>{$key}" . reserve_figures($line);
}
if ($rows !== []) {
    echo "<h4 id='cities'>City by city</h4>" . reserve_cities($rows, $cities, $on, $city);
}
echo '</section>';
if ($off) {
    foreach (array_diff(array_unique(array_map(fn (array $a): int => $a['city'], $off)), array_keys($past)) as $c) {
        $past[$c] = null;
    }
    $past = reserve_towns_past($past);
    echo '<section id="before"><h4>What was done before</h4><p class="quiet">The day before it began, and a week after it ended, or the last day counted if that is sooner. Other things happen in a week too: not all of it need have to do with the lever.</p>' . reserve_record($off, $past) . '</section>';
}
echo "<p class='quiet'>Residents read about all of this as something the Reserve did. Nobody is told who works there. <a href='economy.php'>See it as players do</a>.</p>";
$h->endpage();
