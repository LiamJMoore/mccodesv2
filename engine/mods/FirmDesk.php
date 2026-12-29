<?php
declare(strict_types=1);

/**
 * What an owner or a manager can say to a company from its page: the orders for the machines, the dials, answers to
 * whoever is waiting. firm_do() takes one posted form and gives back the card that says what came of it. Everything it
 * calls refuses with a sentence, and nothing it was sent is trusted: the choices are read against the lists here.
 */
const MCC_FIRM_PRICE = [70, 140];          // percent of the ordinary price a door can ask

/** Save the week's orders: the plan, the roster or what each machine is on. */
function firm_orders(array &$f, array $post): array|string
{
    $kind = $f['kind'];
    if (isset(MCC_FIRM_PLANS[$kind])) {
        $f['st']['plan'] = in_choice('plan', array_keys(MCC_FIRM_PLANS[$kind]), $f['st']['plan'], $post);
    }
    if (isset($f['st']['roster'])) {
        $list = array_keys($kind === 'cart' ? MCC_FIRM_PITCHES : MCC_FIRM_ACTS);
        for ($i = 0; $i < 7; $i++) {
            $f['st']['roster'][$i] = in_choice("d{$i}", $list, $f['st']['roster'][$i], $post);
        }
    }
    if ($kind === 'casino') {
        $f['st']['limit'] = in_choice('limit', ['low', 'mid', 'high'], $f['st']['limit'], $post);
    }
    $tasks = array_keys(MCC_FIRM_TASKS[$kind] ?? []);
    foreach ($tasks ? $f['st']['units'] : [] as $i => $m) {
        $go = in_choice("u{$i}", $tasks, '', $post);
        if ($go === '') {
            continue;
        }
        if ($kind === 'airline' && isset(MCC_FIRM_TASKS['airline'][$go]['licence']) && !in_array($go, $f['st']['licences'], true)) {
            return 'You have no licence for ' . strtolower(MCC_FIRM_TASKS['airline'][$go]['name']) . '.';
        }
        switch ($kind) {
            case 'press':
            case 'brewery':
                if (($m['pot'] ?? 0) > 0 && $go !== ($m['next'] ?? $m['t'])) {      // what is started is finished first
                    $m['next'] = $go;
                } elseif (($m['pot'] ?? 0) <= 0 && $go !== $m['t']) {
                    $m = ['t' => $go, 'left' => MCC_FIRM_TASKS[$kind][$go]['days']];
                }
                break;
            case 'studio':
                if ($m['t'] === 'rent') {
                    $m = firm_picture($go, in_choice("b{$i}", array_keys(MCC_FIRM_BUDGETS), 'proper', $post), in_str("g{$i}", 1, '', $post) === '1');
                } elseif (isset($post["set{$i}"])) {
                    $m['again'] = in_str("g{$i}", 1, '', $post) === '1' ? 1 : 0;
                }
                break;
            case 'ships':
                $m['t'] = $go;
                $m['under'] = in_str("g{$i}", 1, '', $post) === '1' ? 1 : 0;
                break;
            case 'mine':
                if ($m['t'] !== $go && !($m['t'] === 'deepen' && (int)$m['left'] > 0 && (int)$m['left'] < 3)) {
                    $m['t'] = $go;
                    $m['left'] = $go === 'deepen' ? 3 : 0;
                }
                break;
            default:
                $m['t'] = $go;
        }
        $f['st']['units'][$i] = $m;
    }
    return [];
}

/** Save the dials. A manager may not touch the insurance. */
function firm_dials(array &$f, array $post, bool $owner): array
{
    if (MCC_FIRMS[$f['kind']]['shop']) {
        $f['price'] = max(MCC_FIRM_PRICE[0], min(MCC_FIRM_PRICE[1], in_int('price', $f['price'], $post)));
        $f['ads'] = max(0, min(3, in_int('ads', $f['ads'], $post)));
    }
    $f['upkeep'] = max(0, min(2, in_int('upkeep', $f['upkeep'], $post)));
    $f['train'] = max(0, min(2, in_int('train', $f['train'], $post)));
    if ($owner) {
        $f['cover'] = max(0, min(2, in_int('cover', $f['cover'], $post)));
    }
    return [];
}

/** When a maker sells to the city: only at this price or better, and never the last so many. */
function firm_store_rule(array &$f, int $ask, int $floor): array|string
{
    $good = MCC_FIRMS[$f['kind']]['makes'];
    if ($good === null) {
        return 'You do not make anything to sell.';
    }
    $was = [(int)($f['st']['ask'] ?? 0), (int)($f['st']['floor'] ?? 0)];
    $f['st']['ask'] = max(0, min(MCC_FIRM_GOODS[$good]['base'] * 3, $ask));
    $f['st']['floor'] = max(0, min(firm_store_room($f, true), $floor));
    if ($f['st']['ask'] < $was[0] || $f['st']['floor'] < $was[1]) {
        $f['st']['eased'] = (int)($f['st']['eased'] ?? 0) + 1;         // more may go in the nights now: firm_stripped() looks at it when somebody has offered for the place
    }
    return [];
}

/** Answer whoever is waiting. $key is who the page showed: a different question is not answered by accident. */
function firm_answer(array &$f, string $key, int $pick): array|string
{
    $ev = $f['st']['event'] ?? null;
    if ($ev === null || $ev['key'] !== $key || !isset(MCC_FIRM_EVENTS[$key]['picks'][$pick])) {
        return 'They have gone.';
    }
    if (firm_event_most(MCC_FIRM_EVENTS[$key]['picks'][$pick][1], firm_gross($f)) > max(0, $f['till'])) {
        return 'The till cannot pay for that.';
    }
    $was = $f['till'];
    $said = firm_event_apply($f, MCC_FIRM_EVENTS[$key]['picks'][$pick][1]);
    unset($f['moved']);
    $f['st']['event'] = null;
    $f['st']['event_day'] = firm_today();
    firm_book($f['id'], $f['till'] < $was ? ['losses' => $was - $f['till']] : ['other' => $f['till'] - $was]);
    firm_note($f['id'], [MCC_FIRM_EVENTS[$key]['who'] . ': ' . lcfirst(MCC_FIRM_EVENTS[$key]['picks'][$pick][0]) . '. ' . $said]);
    return ['title' => MCC_FIRM_EVENTS[$key]['picks'][$pick][0], 'say' => $said, 'bad' => str_contains($said, 'went wrong')];
}

function firm_licence_price(string $route): int
{
    return intdiv(MCC_FIRMS['airline']['price'] * (MCC_FIRM_TASKS['airline'][$route]['licence'] ?? 0), 100);
}

function firm_licence(array &$f, string $route): array|string
{
    $cost = firm_licence_price($route);
    if ($f['kind'] !== 'airline' || $cost < 1 || in_array($route, $f['st']['licences'], true)) {
        return 'You need no licence for that.';
    }
    if ($f['till'] < $cost) {
        return 'The ministry wants ' . money_formatter($cost) . ' and the till holds ' . money_formatter($f['till']) . '.';
    }
    $f['till'] -= $cost;
    $f['st']['licences'][] = $route;
    firm_book($f['id'], ['built' => $cost]);
    firm_note($f['id'], ['A licence for ' . strtolower(MCC_FIRM_TASKS['airline'][$route]['name']) . '.']);
    return ['name' => MCC_FIRM_TASKS['airline'][$route]['name']];
}

/** One posted form, done. Returns the outcome card. */
function firm_do(int $id, int $userid, string $do, array $post): string
{
    $ver = in_int('v', 0, $post);
    $n = max(0, in_int('n', 0, $post));
    $x = max(0, in_int('x', 0, $post));
    $key = in_str('k', 12, '', $post);
    $change = fn (string $may, callable $work): array|string => firm_change($id, $userid, $may, $ver, $work);
    $good = fn (array $r): string => number_format($r['qty']) . ' ' . MCC_FIRM_GOODS[$r['good']][$r['qty'] === 1 ? 'unit' : 'units'];
    $done = fn (string $title, string $html = '', array $gains = [], string $tone = 'win'): string => play_outcome($tone, $title, $html, $gains);
    [$r, $say] = match ($do) {
        'orders' => [$change('plan', fn (&$f) => firm_orders($f, $post)), fn ($r) => $done('Orders given', 'They hold from tonight until you change them.')],
        'dials' => [$change('dials', fn (&$f) => firm_dials($f, $post, $f['owner'] === $userid)), fn ($r) => $done('That is how it will be run', 'It shows from tonight.')],
        'rule' => [$change('stock', fn (&$f) => firm_store_rule($f, $x, $n)), fn ($r) => $done('Understood', 'The store will sell on those terms.')],
        'buy' => [$change('stock', fn (&$f) => firm_buy_goods($f, $n)), fn ($r) => $done('Delivered', $good($r) . ' for ' . money_formatter($r['cost']) . ' from the till.')],
        'sell' => [$change('stock', fn (&$f) => firm_sell_now($f)), fn ($r) => $done('Sold to the city', $good($r) . ', and ' . money_formatter($r['got']) . ' in the till.')],
        'mend' => [$change('mend', fn (&$f) => firm_mend($f)), fn ($r) => $done('Overhauled', money_formatter($r['cost']) . ' from the till, and everything turns again.')],
        'answer' => [$change('answer', fn (&$f) => firm_answer($f, $key, $n)), fn ($r) => $done($r['title'], $r['say'], [], $r['bad'] ? 'lose' : 'info')],
        'put' => [$change('money', fn (&$f) => firm_put($f, $userid, $n)), fn ($r) => $done('In the till', $r['owed'] > 0 ? money_formatter($r['owed']) . ' of it went straight to people you owed wages.' : '', ['money' => $r['money']])],
        'draw' => [$change('money', fn (&$f) => firm_draw($f, $userid, $n)), fn ($r) => $done('Yours', 'Out of the till and into your pocket.', ['money' => $r['money']])],
        'wake' => [$change('money', fn (&$f) => firm_wake($f)), fn ($r) => $done('Shutters up', 'You are open. ' . ($r['due'] > 0 ? money_formatter($r['due']) . ' of old rent was paid.' : 'It starts earning tonight.'))],
        'build' => [$change('build', fn (&$f) => firm_build($f, $key)), fn ($r) => $done($r['name'], money_formatter($r['cost']) . ' from the till. It is there already; go and look.', [], 'jackpot')],
        'licence' => [$change('build', fn (&$f) => firm_licence($f, $key)), fn ($r) => $done('Licensed', $r['name'] . ' is open to you. Put a plane on it.')],
        'hire' => [$change('staff', fn (&$f) => firm_take_on($f, $userid, $n, $x)), fn ($r) => $done('Taken on', 'They start now, at ' . money_formatter($r['wage']) . ' a day.')],
        'drop' => [$change('staff', fn (&$f) => firm_ask_drop($n, 0, $f['id']) ? [] : 'That has been settled already.'), fn ($r) => $done('Struck off', '', [], 'info')],
        'invite' => [$change('staff', fn (&$f) => firm_invite($f, $userid, in_str('who', 25, '', $post), in_str('post', 10, '', $post), $x)), fn ($r) => $done('Asked', e($r['name']) . ' has your terms. It is up to them.')],
        'fire' => [$change('crew', fn (&$f) => firm_crew_change($f, 'fire', $n)), fn ($r) => $done('Gone', e($r['name']) . ' was paid ' . money_formatter($r['paid']) . ' for today.', [], 'info')],
        'thank' => [$change('thank', fn (&$f) => firm_turn_thank($f, $n, $x, $key === 'purse')), fn ($r) => $done('You went over and said so', e($r['name']) . ($r['money'] > 0 ? ' has ' . money_formatter($r['money']) . ' from the till, and' : '') . ' has a star on the card. It will be on it when they next ask somebody for a post, too.')],
        'raise' => [$change('crew', fn (&$f) => firm_crew_change($f, 'raise', $n, $x)), fn ($r) => $done('A raise', e($r['name']) . ' now gets ' . money_formatter($r['wage']) . ' a day.')],
        'sit' => [$change('staff', fn (&$f) => firm_bench_ask($f, $key, $n)), fn ($r) => $done($r['name'], '<b>' . e($r['ask']) . '</b> ' . e($r['say']), [], 'info')],
        'sign' => [$change('staff', fn (&$f) => firm_sign($f, $key, $n === 1)), fn ($r) => $r['no'] ? $done('They have gone', e($r['name']) . ' says that they will think about it, in the way of somebody who has.', [], 'lose') : $done(e($r['name']) . ' starts now', 'At ' . money_formatter($r['wage']) . ' a day. They have asked where to hang their coat.')],
        'hand' => [$change($key === 'talk' || $key === 'rest' ? 'staff' : 'crew', fn (&$f) => firm_hand_do($f, $n, $key, $x)), fn ($r) => $done(e($r['title']), e($r['say']), [], isset($r['bad']) ? 'lose' : 'info')],
        'matter' => [$change('answer', fn (&$f) => firm_matter($f, $key, $n, $x, $f['owner'] === $userid)), fn ($r) => $done(e($r['title']), e($r['say']) . ($r['over'] ? '' : ' There is more tomorrow.'), [], 'info')],
        'write' => [firm_write_to($id, $userid, $ver, $n, $x), fn ($r) => $done('Posted', e($r['name']) . ' will have it in the morning. If they come, they will be on your bench. If they do not, somebody over there now knows your handwriting.', [], 'info')],
        'manager' => [$change('crew', fn (&$f) => firm_crew_change($f, 'manager', $n)), fn ($r) => $done($r['name'] === '' ? 'No manager' : 'A manager', $r['name'] === '' ? 'You look after it yourself.' : e($r['name']) . ' can give the orders. The money stays yours.')],
        'advert' => [$change('crew', function (&$f) use ($post) {
            $f['hiring'] = substr(trim((string)preg_replace('/\s+/', ' ', strip_tags(in_str('text', 160, '', $post)))), 0, 160);
            return ['on' => $f['hiring'] !== ''];
        }), fn ($r) => $done($r['on'] ? 'The card is in the window' : 'The card is down', $r['on'] ? 'People looking for work will see it.' : '')],
        'rename' => [$change('build', function (&$f) use ($post) {
            $name = firm_name(in_str('name', 40, '', $post));
            $f['name'] = $name ?? $f['name'];
            return $name === null ? firm_name_wrong(in_str('name', 40, '', $post)) : [];
        }), fn ($r) => $done('Painted over', 'The new name is on the sign.')],
        'wash' => [$change('crime', function (&$f) use ($n) {
            if (!MCC_FIRMS[$f['kind']]['wash']) {
                return 'Nobody would believe it here.';
            }
            $f['wash'] = min(3, $n);
            return [];
        }), fn ($r) => $done($n > 0 ? 'Word has gone out' : 'Clean', $n > 0 ? 'Other people&#39;s money comes through your till from tonight.' : 'Only honest money from tonight. The attention fades by itself.', [], 'info')],
        'rough' => [$change('crime', fn (&$f) => firm_rough($f, $n === 1)), fn ($r) => $done($r['on'] ? 'You are in it now' : 'Out of it', $r['on'] ? 'Trade is 5% better. Rivals who play the same way can come for you.' : 'Nobody will come for you, and you can go for nobody.', [], 'info')],
        'forsale' => [$change('close', function (&$f) use ($n) {
            $f['ask'] = min(900000000000, $n);
            return ['ask' => $f['ask']];
        }), fn ($r) => $done($r['ask'] > 0 ? 'On the market' : 'Off the market', $r['ask'] > 0 ? 'Asking ' . money_formatter($r['ask']) . '. Whoever offers has to put the money down first.' : 'No more offers. Any that are in can still be refused.', [], 'info')],
        'offer_take' => [$change('close', fn (&$f) => firm_offer_take($f, $userid, $n, $x)), fn ($r) => $done('Signed over', money_formatter($r['price']) . ' for the company and ' . money_formatter($r['till']) . ' from the till.', ['money' => $r['money']], 'jackpot')],
        'offer_no' => [firm_offer_end($n, $userid) ? [] : 'That offer is gone.', fn ($r) => $done('Refused', 'Their money has gone back to them.', [], 'info')],
        'close' => [in_str('sure', 1, '', $post) === '1' ? firm_close($id, $userid, $ver) : 'Tick the box first. This cannot be undone.', fn ($r) => $done('Closed for good', 'Everybody was paid, and the rest is yours.', ['money' => $r['money']], 'info')],
        'deal' => [$change('trade', fn (&$f) => firm_deal_offer($f, $key !== '' ? (int)$key : 0, $n, $x)), fn ($r) => $done('Contract sent', 'To ' . e($r['name']) . ': ' . $good($r) . ' for ' . money_formatter($r['total']) . '. Your side is set aside until they answer, three days at most.')],
        'deal_take' => [firm_deal_take($n, $userid, $x), fn ($r) => $done('Signed', $good($r) . ($r['selling'] ? ' went to ' : ' came from ') . e($r['name']) . ' for ' . money_formatter($r['total']) . '.')],
        'deal_no' => [firm_deal_end($n, $userid) ? [] : 'That contract is not on the table any more.', fn ($r) => $done('Off the table', 'What was set aside for it has gone back.', [], 'info')],
        'hit' => [firm_hit($id, $userid, $ver, $n), fn ($r) => $r['won'] ? $done('Broken glass', e($r['name']) . ' will have a poor few days.') : $done('Seen off', 'They were waiting for your men. It cost ' . money_formatter($r['fine']) . ' to get them back, and the law was told.', [], 'lose')],
        'guard' => [$change('crime', fn (&$f) => firm_guard_offer($f, $n, $x)), fn ($r) => $done('Suggested', e($r['name']) . ' has three days to think about it.', [], 'info')],
        'guard_take' => [firm_guard_take($id, $userid, $n, $x), fn ($r) => $done('A quiet week', e($r['name']) . ' will see that nothing happens to you.', [], 'info')],
        'survey' => [$change('sea', fn (&$f) => rig_survey($f, $n)), fn ($r) => $done('A reading of ' . $r['name'], $r['read'] < 40000 ? 'Next to nothing on the needle. One reading can be wrong.' : 'About ' . number_format($r['read']) . ' barrels, by this one. Another would tell you how far to believe it.', [], 'info')],
        'lease' => [$change('money', fn (&$f) => rig_lease($f, $n)), fn ($r) => $done($r['name'] . ' is yours', money_formatter($r['price']) . ' for the lease. Put a drill in it.')],
        'bid' => [$change('money', fn (&$f) => rig_lease($f, $n, max(1, $x))), fn ($r) => $done('Your envelope is in', money_formatter($r['price']) . ' for ' . $r['name'] . ', held until they are opened ' . date('l \a\t H:i', $r['opens']) . '.')],
        'spud', 'drill', 'kick', 'choke', 'clear', 'plug' => [$change('sea', fn (&$f) => rig_do($f, $do, $n, $key, $x)), fn ($r) => $done(['spud' => 'Drill in place', 'drill' => 'Drilling', 'kick' => ($r['held'] ?? true) ? 'It held' : 'Blowout', 'choke' => 'Valve set', 'clear' => 'Cleared', 'plug' => 'Plugged'][$do], $r['say'], [], ($r['held'] ?? true) ? 'win' : 'lose')],
        default => ['Nobody here knows how to do that.', null],
    };
    return is_string($r) ? play_outcome('info', 'No', $r) : $say($r);
}
