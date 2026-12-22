<?php
/** The calendar, the anniversaries and the catching-up curve, which depend on dates and numbers no page can be made to show. Run by tests/v4/kin.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
$set = [];
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$at = fn (string $when): int => (int)strtotime($when);

$wrong = [];
for ($y = 2026; $y < 2036; $y++) {
    $end = 0;
    foreach (array_keys(MCC_YEAR) as $k) {
        $e = year_event($k, $y);
        $days = (int)round(($e['to'] - $e['from']) / 86400);
        if ($e['from'] < $end || $days < 2 || $days > 7 || date('Y', $e['to'] - 1) !== (string)$y || (year_now($e['from'])['id'] ?? '') !== $e['id'] || (year_now($e['to'] - 1)['id'] ?? '') !== $e['id'] || year_now($e['to']) !== null) {
            $wrong[] = $e['id'];
        }
        $end = $e['to'];
        if ($e['from'] > $at("{$y}-01-05") && year_now($e['from'] - 1) !== null) {
            $wrong[] = "before {$e['id']}";
        }
    }
}
check($wrong === [] && count(MCC_YEAR) >= 12, 'for ten years every event starts, runs 2 to 7 days and ends inside its year without touching another', $wrong);
check(count(year_ahead(99, $at('2027-07-26 12:00'))) >= count(MCC_YEAR) && year_ahead(1, $at('2027-07-26 12:00'))[0]['key'] === 'dogdays' && year_ahead(1, $at('2027-12-30'))[0]['id'] === 'firstlight-2028', 'the calendar always has what is next, over New Year too');
$gone = array_filter(array_keys(MCC_YEAR), fn ($k) => array_diff(array_keys(MCC_YEAR[$k]['goals']), array_keys(MCC_YEAR_WORK), array_keys(MCC_PROGRESS)) !== [] || count(MCC_YEAR[$k]['goals']) !== 2
    || array_diff(array_keys(MCC_YEAR[$k]['bonus']), array_keys(MCC_BONUS_KINDS)) !== [] || max(MCC_YEAR[$k]['bonus']) > 10 || year_sky(MCC_YEAR[$k]['sky']) === '' || str_contains(keepsake_svg($k), '#3B3A3C'));
$pages = array_filter(MCC_YEAR_WORK, fn ($w) => !is_file($w[1]));
check($gone === [] && $pages === [], 'every event counts work that exists, bends a rule by 10% or less, and has its own sky and keepsake', [$gone, $pages]);
$e = year_event('masks', 2026);
[$a, $b] = array_values($e['goals']);
check(year_share($e, $a, 0) === 100 && year_share($e, 0, $b) === 100 && year_share($e, $a - 1, 0) < 100 && year_share($e, $a * 9, $b) === 100, 'either kind of work alone is enough, and one short is not');

check(anniversary_last($at('2026-03-10 15:00'), $at('2027-03-09 23:00')) === null && anniversary_last($at('2026-03-10 15:00'), $at('2027-03-10 00:01'))['years'] === 1
    && anniversary_last($at('2020-02-29'), $at('2023-02-28 08:00'))['years'] === 3 && anniversary_last($at('2020-02-29'), $at('2024-02-28 08:00'))['year'] === 2023, 'an anniversary comes on its date, and 29 February is not forgotten in short years');
check(anniversary_pay(999, 30) === [MCC_ANNIVERSARY_PAY * MCC_YEAR_LEVEL, MCC_ANNIVERSARY_CRYSTALS_MOST], 'what a day pays has a top');

$curve = array_map(fn ($n) => catchup_percent($n, 100, MCC_CATCH_EXP), range(0, 200));
$sorted = $curve;
rsort($sorted);
check($curve === $sorted && $curve[0] === MCC_CATCH_EXP && $curve[30] === MCC_CATCH_EXP && $curve[55] > 0 && $curve[55] < MCC_CATCH_EXP && $curve[80] === 0 && $curve[200] === 0, 'the boost only ever falls as a player climbs, and is gone at four fifths of the middle', $curve);
$best = 0;
for ($i = 1; $i <= 100; $i++) {                      // staying low must never be worth more than moving on: the boost never makes the next level cost more in all
    $best = max($best, $curve[$i - 1] - $curve[$i]);
}
check($best <= 2, 'no single level costs more than 2 points of boost', $best);
check(ladder_band(1) === 0 && ladder_band(4) === 0 && ladder_band(5) === 1 && ladder_band(500) === count(MCC_LADDER_BANDS) - 1 && ladder_band_name(1) === 'Levels 5 to 9', 'levels fall in the right bands');
check(date('Y-m-d N', paper_week_start('2026-W52')) === '2026-12-21 1' && paper_week_start("2026-W52' OR 1") === 0 && turf_week(paper_week_start('2027-W01')) === '2027-W01', 'an edition knows its Monday');
$u = ['lastip' => '203.0.113.9', 'lastip_login' => '127.0.0.1', 'lastip_signup' => '', 'email' => 'A.Player+two@Example.com'];
check(kin_marks($u) === ['203.0.113.9', 'aplayer@example.com'], 'an address and a mailbox are recognised through dots, tags and capitals', kin_marks($u));
check(kin_span(7 * 86400) === '7 days' && kin_span(35 * 86400) === '5 weeks' && kin_span(200 * 86400) === '6 months', 'a time away is said in words');
exit($bad ? 1 : 0);
