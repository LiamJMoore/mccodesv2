<?php
declare(strict_types=1);
/**
 * LMCodes: the Kingmakers. Whom you stand behind, what you say about residents, what they owe you and how it ends. The rules are in
 * engine/mods/Kingmaker.php, what is shown in engine/mods/KingmakerView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf_code('kingmaker', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $do = in_choice('do', ['back', 'endorse', 'favour', 'quiet', 'leak', 'call', 'sell'], '', $_POST);
        [$who, $ref] = [in_int('who', 0, $_POST), in_int('ref', 0, $_POST)];
        if ($do === 'back') {
            $why = king_back($ir, $who);
            $said = $why === null ? play_outcome('win', 'You are behind them', 'Nobody has noticed yet. Do something for them, and wait a night.') : play_outcome('info', 'Not today', e($why));
        } elseif ($do === 'sell') {
            $why = king_sell($ir);
            $said = $why === null ? play_outcome('win', 'It is done', 'You were thanked, and counted your fingers afterwards. It will be all round the city by tomorrow.') : play_outcome('info', 'No sale', e($why));
        } elseif ($do === 'call') {
            $got = king_call($ir, in_str('what', 8, '', $_POST), $who, $ref);
            $said = play_outcome($got['ok'] ? 'win' : 'info', $got['ok'] ? 'They paid what they owed' : 'Not like that', e($got['text']));
        } elseif ($do !== '') {
            $why = king_act($ir, $do, $who, $ref);
            $said = $why !== null ? play_outcome('info', 'Not today', e($why)) : play_outcome('win', ['endorse' => 'You have said it', 'favour' => 'Done, and nobody saw', 'quiet' => 'It will be said', 'leak' => 'You did not hear it from yourself'][$do], 'It takes the city a night to make up its mind. You will hear when it lands.', $do === 'favour' ? ['energy' => -king_energy($ir)] : []);
        }
    }
}
$token = request_csrf_code('kingmaker');
$k = king_of($userid);
$c = $k['climber'] > 0 ? king_resident($k['climber']) : null;
$today = king_today($userid);
$cities = city_names();
$shut = king_shut($ir);
$about = in_int('about', 0, $_GET);
$one = $about > 0 && $shut === '' ? king_resident($about) : null;
$city = in_int('city', (int)($one['home'] ?? $c['home'] ?? $ir['location']), $_GET);
$city = isset($cities[$city]) ? $city : (int)array_key_first($cities);
echo "<h3>The Kingmakers</h3><p class='lede'>Every Don, every boss and every tycoon had somebody standing behind them once. It takes no money and no years. It takes picking the right resident, and saying the right thing twice a day. Everybody you can stand behind here is played by the computer. The people you are up against are not.</p>{$said}";
echo $shut !== '' ? "<p class='km-none'>" . e($shut) . '</p>' : '';
if ($about > 0 && $shut === '') {                         // one thing at a time: somebody to talk about, and nothing else
    $seats = king_seats([$k['climber'], $about]);
    $places = king_places([$k['climber'], $about]);
    echo ($one !== null ? king_about($ir, $k, $c, $one, $seats, $places, $today, $token) : "<p class='km-none'>They have left the city.</p>") . "<p class='km-back'><a href='kingmaker.php?city={$city}'>Back to everybody</a></p>" . king_hero($k, $c, $seats, $places, $today);
} else {
    $rows = king_climbers($city, 10);
    $top = $c !== null && $city === (int)$c['home'] ? $rows : [];              // whom the climber may be pointed at: those of their own city, when that is the one looked at
    $seats = king_seats([$k['climber'], ...array_column($rows, 'userid')]);
    echo king_hero($k, $c, $seats, king_places([$k['climber']]), $today, $shut === '') . king_going($userid) . king_ladder($k, $city, $cities, $rows, $seats, $today['said'], $shut === '') . "<div class='km-two'>" . king_debts($k, $c, $top, $token) . king_whispers($k, $city) . '</div>' . king_past($k, $c, $today['said'], $token);
}
$h->endpage();
