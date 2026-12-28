<?php
declare(strict_types=1);
/**
 * LMCodes: staff, the room of Old Man Harrow (engine/mods/Harrow.php). An administrator has his chair here: what the residents pay him, what he tells the Dons, what he does with the money, and those who have had enough.
 * What it looks like is engine/mods/HarrowView.php. Every act is a function of his own files that asks again under its locks and writes its own line in the staff log; this page only passes on what they say.
 */
global $db, $h, $ir;
require_once('sglobals.php');
staff_need('administrator');
$at = in_choice('at', array_keys(MCC_HARROW_CORNERS), 'fire', $_GET);
$me = (int)$ir['userid'];
$said = '';
if (staff_sent('staff_harrow', $said)) {
    [$title, $why, $done] = ['It is seen to', 'Nothing was asked for.', ''];
    $do = in_choice('do', ['rate', 'order', 'after', 'spend', 'deal', 'plan', 'planoff', 'hcci', 'name', 'askyes', 'askno', 'askall'], '', $_POST);
    if ($do === 'rate') {
        $asks = in_str('rate', 4, '', $_POST);
        $rate = ctype_digit($asks) ? (int)$asks : -1;
        $why = string_alone(fn (): ?string => harrow_set_rate($rate, $me), 'The residents are busy. Try again in a moment.');
        [$title, $done] = ['Word has gone out', $why === null ? "From tonight it is {$rate} in the hundred. They will know by breakfast." : ''];
    } elseif ($do === 'name') {
        $why = harrow_reveal($me, in_str('word', 20, '', $_POST), $me);
        [$title, $done] = ['The sheet is off', 'It is on the Wire already. By tomorrow it will be on the front page.'];
    } elseif ($do !== '') {
        if ($do === 'order') {
            [$kind, $arg] = explode(':', in_str('order', 40, '', $_POST), 2) + ['', ''];
            $r = harrow_order($kind, in_int('city', 0, $_POST), $arg, $me);
            $title = 'It is in the post';
        } elseif ($do === 'after') {
            [$id, $what] = [in_int('order', 0, $_POST), in_str('what', 10, '', $_POST)];
            $r = harrow_order_after($id, $what, $me);
            if ($r['ok'] && $what === 'forget') {               // the others are in the staff log by way of the string or the vault
                staff_log("Old Man Harrow: let a refusal go (order {$id})");
            }
        } elseif ($do === 'plan') {
            $r = harrow_plan(in_str('kind', 12, '', $_POST), array_map(fn (string $k): int => in_int($k, 0, $_POST), ['city' => 'city', 'a' => 'a', 'b' => 'b', 'strength' => 'strength', 'sum' => 'sum']), $me);
        } elseif ($do === 'planoff') {
            $r = harrow_plan_stop(in_int('plan', 0, $_POST));
            $title = 'He has turned round';
        } elseif ($do === 'askall') {
            $r = city_ask_all($me);
            $title = 'The envelopes have gone out';
        } elseif ($do === 'askno') {
            $r = city_ask_answer(in_int('ask', 0, $_POST), 0, $me);
            $title = 'You have said no';
        } elseif ($do === 'askyes') {
            $typed = $_POST['sum'] ?? '';
            $r = is_string($typed) && ctype_digit(trim($typed, ' ')) && (int)$typed > 0 ? city_ask_answer(in_int('ask', 0, $_POST), (int)$typed, $me) : ['ok' => false, 'why' => 'That is not a sum.'];
            $title = 'It has gone over';
        } elseif ($do === 'hcci') {
            $r = hcci_grow(in_int('grade', 0, $_POST), $me);
            $title = 'They have the keys';
        } elseif ($do === 'deal') {
            $r = harrow_plot_deal(in_int('plot', 0, $_POST), in_str('what', 10, '', $_POST), in_int('seat', -1, $_POST), $me);
        } else {
            [$kind, $to, $sum] = [in_str('kind', 10, '', $_POST), in_int('to', 0, $_POST), in_int('sum', 0, $_POST)];
            $typed = $_POST['sum'] ?? null;
            if (is_string($typed) && trim($typed, ' ') === '') { // as much as they can put to use, and no more than may go at once
                $on = harrow_spend_on($kind, $to);
                $sum = $on['why'] !== null ? MCC_HARROW_SPEND_LEAST : min($on['most'], harrow_spend_room()['most'][$kind] ?? 0);
            } elseif (!is_string($typed) || !ctype_digit(trim($typed, ' '))) {
                $sum = 0;                                        // that is not a sum, and harrow_spend_bar() says so
            }
            $r = harrow_spend($kind, $to, $sum, $me);
            $title = 'It has gone over';
        }
        [$why, $done] = $r['ok'] ? [null, $r['said'] ?? $r['line']] : [$r['why'], ''];
    }
    $said = $why === null ? play_outcome('win', $title, e($done)) : play_outcome('info', 'Not tonight', e($why));
}
echo harrow_room($at, $said, text_from_html((string)$ir['username']), request_csrf_code('staff_harrow'));
$h->endpage();
