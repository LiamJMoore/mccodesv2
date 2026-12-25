<?php
/** The outside writer: what is sent, what is let in, what it may cost, and what happens when it fails. Nothing here leaves the machine. Run by tests/v4/writer.py. */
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
require 'global_func.php';
include 'config.php';
require 'class/class_db_mysqli.php';
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$set = get_site_settings();
$bad = 0;
function check(bool $ok, string $what, mixed $more = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $more === '' ? '' : "\n      " . json_encode($more)) . "\n";
    $bad += $ok ? 0 : 1;
}

$sent = [];
$usage = ['input_tokens' => 1000, 'output_tokens' => 500];
/** The next answers of the service, in order; the last one goes on being given. */
function will(array ...$answers): void
{
    global $sent;
    $sent = [];
    $GLOBALS['mcc_writer_http'] = function (string $json) use (&$answers): array {
        global $sent;
        $sent[] = json_decode($json, true);
        $a = count($answers) > 1 ? array_shift($answers) : $answers[0];
        isset($a['do']) ? $a['do']() : null;
        return [$a[0], is_string($a[1]) ? $a[1] : json_encode($a[1])];
    };
}
$reply = fn (mixed $what, string $stop = 'end_turn'): array => [200, ['content' => [['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => is_string($what) ? $what : json_encode($what)]], 'stop_reason' => $stop, 'usage' => $usage]];
$lead = ['t' => 'war', 'k' => 'Gang war', 'h' => '[[p:3]] says the word', 'p' => ['[[p:3]] has led The Late Tram to war with The Quiet Men, over $1,200.', 'Both sides deny it.', "[[p:3]] told this paper: \x93Come and see.\x94"], 'u' => 'gangwars.php', 'd' => 'city',
    'q' => "[[p:3]] told this paper: \x93Come and see.\x94", 'f' => ['who' => '[[p:3]]', 'gang' => 'The Late Tram', 'foe' => "Caf\xE9 &#8364; Boys", 'sum' => '$1,200', 'city' => '']];
$good = ['headline' => 'A quiet word from [[p:3]].', 'sentences' => ['[[p:3]] has taken The Late Tram to war over $1,200.', "The Quiet Men \u{2014} so called \u{2014} were not quiet.", "It\u{2019}s understood that a caf\u{e9} window has gone."]];
$day = date('Y-m-d');
$people = [3 => ['Mara Vex', false]];
$edition = function () use ($db, $day, $lead, $people): void {
    $db->exec('DELETE FROM `v4_courier`');
    $db->exec('DELETE FROM `v4_writer_log`');
    $db->insert('v4_courier', ['day' => $day, 'no' => 1, 'name' => 'X', 'head' => 'old', 'data' => courier_pack(['lead' => $lead, 'seconds' => [], 'people' => $people]), 'art' => '[]', 'staff' => '', 'made' => time()]);
};
$now = fn (): array => courier_open($day)['data'];
$log = fn (): array => $db->row('SELECT * FROM `v4_writer_log` ORDER BY `id` DESC LIMIT 1') ?? [];
$set['writer_cap'] = '5';
$set['writer_paper'] = '1';
$set['writer_model'] = 'claude-opus-5-6';

// what goes out
$edition();
will($reply($good));
check(courier_ai_write($day) === null && count($sent) === 1, 'it is asked once', $log());
$out = json_encode($sent[0], JSON_UNESCAPED_UNICODE);
check(!str_contains($out, 'Mara Vex') && !str_contains($out, 'Come and see') && str_contains($out, "Caf\u{e9} \u{20ac} Boys"), 'no name and nothing told to the night desk is sent, and accents arrive whole', $out);
check($sent[0]['model'] === 'claude-opus-5-6' && $sent[0]['output_config']['format']['type'] === 'json_schema' && !isset($sent[0]['temperature']) && !str_contains($sent[0]['system'], 'Late Tram') && str_contains($sent[0]['messages'][0]['content'], 'Late Tram'), 'what players typed is in the message, never in the orders');

// what comes in
$d = $now();
check($d['lead']['h'] === 'A quiet word from [[p:3]]' && $d['lead']['p'][1] === 'The Quiet Men, so called, were not quiet.' && $d['lead']['p'][2] === "It's understood that a caf&#233; window has gone.", 'the words are printed, in the paper\'s own type', $d['lead']);
check(end($d['lead']['p']) === $lead['q'] && $d['lead']['ai'] === 1 && $d['lead_was'] === $lead && $d['lead']['u'] === 'gangwars.php', 'what they told the night desk is there word for word, and the old lead is kept');
check(courier_open($day)['head'] === 'A quiet word from Mara Vex' && isset(cuttings_named($d)[3]) && cuttings_named($d)[3] === 0, 'the back numbers and the cuttings follow');
check(str_contains(courier_story($d['lead'], $people, 'lead'), 'Written by an AI') && !str_contains(courier_story($lead, $people, 'lead'), 'Written by an AI') && str_contains(cutting_html(['data' => $d, 'day' => $day, 'name' => 'X'], 0, 3), 'Written by an AI'), 'readers are told, there and on a cutting');
check((int)$log()['cost'] === 14000 && $log()['state'] === 'done' && writer_spent() === 14000, 'the bill is what it used', $log());
check(courier_ai_undo($day) && $now()['lead'] === $lead && !isset($now()['lead_was']) && courier_open($day)['head'] === 'Mara Vex says the word' && !courier_ai_undo($day), 'staff can put the old one back, once');
will($reply($good));
courier_ai_write($day);
check(courier_strike($day, 'Quiet Men') === 2 && !str_contains(serialize($now()), 'Quiet Men'), 'what is struck out goes from the old lead too', $now());

// what is not let in
$with = fn (string $s): array => ['sentences' => [$s, ...array_slice($good['sentences'], 1), $good['sentences'][0]]] + $good;
$nasty = ['script' => $with('Hello <script>alert(1)</script> to everybody'), 'a link' => $with('Go to https://evil.example/x today'), 'an address without http' => $with('Free gold at evil-gold.com today'), 'an email' => $with('Write to someone@evil for gold'), 'an entity' => $with('An <img src=x onerror=alert(1)> thing'),
    'somebody else' => $with('[[p:4]] was behind it all along'), 'a broken mark' => $with('[[p:3 was behind it all along'), 'nobody' => ['headline' => 'War, says somebody', 'sentences' => ['It is war in the city.', 'It is war again, they say.', 'It is still war, they say.']],
    'another sum' => $with('There was $9,999 in it for them'), 'a template mark' => $with('A word from {who} about it all'), 'too long' => $with(str_repeat('word ', 90)), 'too few' => ['sentences' => [$good['sentences'][0]]] + $good, 'a long headline' => ['headline' => str_repeat('War ', 40)] + $good,
    'the wrong shape' => ['headline' => ['x'], 'sentences' => 'y'], 'numbers for words' => ['headline' => 'War again', 'sentences' => [1, 2, 3]], 'markdown' => $with('This is **very** loud indeed')];
$let = [];
foreach ($nasty as $what => $o) {
    is_array(courier_ai_check($o, $lead)) ? $let[] = $what : null;
}
check(!$let, count($nasty) . ' things it might send are turned away', $let);
$edition();
will($reply($nasty['script']));
check(courier_ai_write($day) !== null && $now()['lead'] === $lead && $log()['state'] === 'binned' && (int)$log()['cost'] === 14000, 'and then the paper is as it was, and the bill is still paid', $log());
$html = courier_story(['h' => writer_in("A \u{202e}<b>x</b>\u{0} &amp; y"), 'p' => ['a', 'b']] + $lead, $people, 'lead');
check(!str_contains($html, '<b>x') && !str_contains($html, '&#8238;'), 'the page would have escaped it anyway', $html);

// trouble
$fail = ['no answer' => [0, ''], 'too busy' => [429, ['error' => ['type' => 'rate_limit_error', 'message' => 'SECRET']]], 'a bad key' => [401, ['error' => ['type' => 'authentication_error', 'message' => 'SECRET']]], 'their fault' => [529, '<html>'], 'cut short' => $reply('{"headline": "Wa', 'max_tokens'), 'a refusal' => $reply('', 'refusal'), 'not JSON' => $reply('hello'), 'an odd answer' => [200, '"x"'], 'odd inside' => [200, ['content' => 'x', 'stop_reason' => ['x'], 'usage' => 7]]];
$wrong = [];
foreach ($fail as $what => $a) {
    $edition();
    will($a);
    $why = courier_ai_write($day);
    if ($why === null || $now()['lead'] !== $lead || $log()['state'] !== 'failed' || str_contains(serialize($log()), 'SECRET')) {
        $wrong[] = [$what, $why, $log()];
    }
}
check(!$wrong, count($fail) . ' ways for it to fail, and the paper stands', $wrong);
$edition();
will([0, '']);
courier_ai_write($day);
$booked = (int)$log()['cost'];
$edition();
will([401, []]);
courier_ai_write($day);
check($booked > 80000 && (int)$log()['cost'] === 0, 'one that may have run counts in full, and one that was turned away counts for nothing', [$booked, $log()]);
$edition();
will(['do' => fn () => courier_strike($day, 'The Late Tram')] + $reply($good));
$why = courier_ai_write($day);
check($why !== null && !str_contains(serialize($now()), 'Late Tram'), 'staff who strike something out while it writes are not undone', [$why, $now()['lead']]);

// money
$edition();
will($reply($good));
$set['writer_cap'] = '0';
check(str_contains((string)courier_ai_write($day), 'limit') && !$sent && $log() === [], 'with no money it is not asked');
$set['writer_cap'] = '5';
$db->insert('v4_writer_log', ['at' => time(), 'job' => 'other', 'model' => 'x', 'cost' => 4990000]);
check(str_contains((string)courier_ai_write($day), 'limit') && !$sent, 'nor when it might go over, whoever spent it');
$db->exec('UPDATE `v4_writer_log` SET `at` = ?', [strtotime(date('Y-m-01')) - 10]);
check(courier_ai_write($day) === null, 'last month is last month');
$set['writer_cap'] = '99999';
check(writer_cap() === 200000000, 'and there is a limit to the limit');
$set['writer_cap'] = '5';

// by itself
$edition();
will([503, []], $reply($good));
check(!courier_ai_round() && !courier_ai_round() && count($sent) === 1, 'after trouble it waits before it tries again');
$db->exec('UPDATE `v4_writer_log` SET `at` = `at` - 700');
check(courier_ai_round() && count($sent) === 2 && !courier_ai_round() && count($sent) === 2, 'then tries, and stops when it is done');
courier_ai_undo($day);
$db->exec('UPDATE `v4_writer_log` SET `at` = `at` - 700');
check(!courier_ai_round() && count($sent) === 2, 'and does not put back what staff took out');
$edition();
will([401, []]);
courier_ai_round();
$db->exec('UPDATE `v4_writer_log` SET `at` = `at` - 700');
check(!courier_ai_round() && count($sent) === 1, 'a bad key is not tried twice');
$edition();
will([503, []]);
for ($i = 0; $i < 6; $i++) {
    courier_ai_round();
    $db->exec('UPDATE `v4_writer_log` SET `at` = `at` - 700');
}
check(count($sent) === 3, 'three goes a night', count($sent));
$edition();
$db->exec('UPDATE `v4_courier` SET `made` = `made` - 8000');
check(!courier_ai_round() && count($sent) === 3, 'not once people have read it');
$edition();
$set['writer_paper'] = '0';
check(!courier_ai_round() && count($sent) === 3, 'nor when it is off');
$quiet = courier_feature(1);
check(!courier_ai_can($quiet) && courier_ai_can($lead), 'and a quiet day is left alone');
unset($GLOBALS['mcc_writer_http']);
$keys = [];
foreach (['', 'x', 'sk-ant-short', "sk-ant-aaaaaaaaaaaaaaaaaaaaaaaa\nX-Evil: 1", 'some-other-key-altogether-and-a-long-one'] as $k) {
    $_CONFIG['anthropic_key'] = $k;
    writer_key_real() || courier_ai_write($day) === null ? $keys[] = $k : null;
}
check(!$keys && $log() === [], 'without a key that looks like one, nothing leaves', $keys);
// every kind the paper can lead with can be sent
$all = ['who' => '[[p:2]]', 'them' => '[[p:3]]', 'city' => 'Harrow Cross', 'sum' => '$5,000', 'n' => '7', 'votes' => '7 votes', 'what' => 'Mother Marrow', 'gang' => 'A Gang', 'foe' => 'The Others', 'job' => 'Fish Market', 'crew' => 'alone', 'line' => 'Something happened', 'horse' => 'Slow Letter',
    'race' => 'a race', 'odds' => '5/1', 'jockey' => 'J. Thorn', 'front' => 'Who?', 'judge' => 'Judge Stroud', 'sums' => 'At length.', 'fam' => 'Vane', 'nth' => 'third'];
$off = [];
foreach (array_keys(courier_words('stories')) as $kind) {
    $used = [];
    $w = courier_write(['t' => $kind, 'f' => $all], 4, art_random(77), [], $used) + ['f' => $all];
    $r = courier_ai_check(['headline' => writer_out($w['h']), 'sentences' => array_map('writer_out', $w['p'])], $w);
    is_array($r) ? null : $off[] = [$kind, $r, $w['p']];
}
check(!$off, 'the paper\'s own stories would pass, of every kind', $off);
$db->exec('DELETE FROM `v4_courier`');
$db->exec('DELETE FROM `v4_writer_log`');

exit($bad > 0 ? 1 : 0);
