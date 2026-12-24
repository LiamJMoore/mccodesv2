<?php
declare(strict_types=1);

/**
 * The classics: the cars that were at the kerb before anybody plugged one in, and the three people who still want them.
 *
 * Each week each collector is after one classic, in a state of their own: Miss Quillam wants it perfect and as it was built,
 * Barnaby Tusk wants it in the colour the part calls for, and Canon Dibble wants it fitted out for something he will not
 * discuss. They pay well over the fence, and they talk to each other: a player sells to one of them a week. So the choice is
 * which of the three to find a car for, and the work is finding it, waiting for it to cool, and getting it right.
 *
 * What it is worth: a car taken on an ordinary night goes to the fence for about 47 percent of its book. A collector pays
 * MCC_COLLECT[...]['pays'] of it, and getting it ready costs some 12 to 20. That leaves a quarter of one car a week more
 * than the fence would have given: two or three percent on top of what the lock-up earns (tools/dev/wheels_sim.php).
 */
const MCC_COLLECT = [
    'quillam' => ['name' => 'Miss Quillam', 'pays' => 86, 'cond' => 92, 'is' => 'Eleven cars in a barn, under sheets, in order of how much she trusts them.',
        'asks' => ['It must be as it left the factory. She will know. She has the handbook.', 'Nothing added and nothing taken off. She can smell a new gasket.', 'No improvements, please. She has met improvements.', 'Exactly as built. If it squeaks, it should squeak in the original places.'],
        'took' => ['She walked round it twice, put a glove on, and touched one door. "Yes," she said.', 'She counted the money out in an order of her own and asked if you had driven it gently. You said you had.', 'It has a sheet already, with its name on. She had it sewn before you rang.', 'She listened to the engine with her eyes shut. Then she asked you to leave them alone together.', 'She gave it the place by the window. You gather that means something.']],
    'tusk' => ['name' => 'Barnaby Tusk', 'pays' => 80, 'cond' => 72, 'is' => 'Buys cars for films. They are usually the best thing in them.',
        'asks' => ['The part calls for the colour. The part was very clear, and so was the lawyer.', 'It is only on screen for a minute. It will be the minute people talk about.', 'It has to match the leading man\'s eyes, or the other way about.', 'They have shot half of it already, so it has to be this one, and this colour, by Friday.'],
        'took' => ['He framed it with his fingers, sighed, and paid you out of a bag marked CATERING.', 'It gets third billing. The director\'s nephew gets fourth.', 'He says it survives the picture. He said that about the last one, and about the nephew.', 'He wept a little, then asked if you did boats.', 'He wants to know if it can look sadder. You told him to film it in the rain.']],
    'dibble' => ['name' => 'Canon Dibble', 'pays' => 86, 'cond' => 80, 'is' => 'A man of the cloth, and of the third Thursday of the month, about which the bishop has heard nothing.',
        'asks' => ['He says it is for the parish. The parish must be in a hurry.', 'He would like it to go, he said, "with conviction".', 'It is for visiting the sick. Some of them are a very long way off.', 'He asked what it does flat out, and then what it does flat out downhill.'],
        'took' => ['He blessed it, got in, and was gone before the amen.', 'He paid in small notes, all facing the same way. They smelled faintly of candle.', 'He asked whether it had a past. You said it did. He said so did Saint Paul.', 'He would like you to know the collection plate had nothing to do with it. You had not asked.', 'He left the car park sideways, with one hand up in peace.']],
];

/** They deal with people they have heard of, and so does Norris at the showroom: from this level. */
const MCC_COLLECT_LEVEL = 12;

/** What the three are after this week, for this player: [who => ['model', 'paint', 'trim', 'engine', 'cond', 'pays' => money, 'asks' => line], ...]. Always something that is seen at the kerb at their level. */
function motors_briefs(int $userid, int $level, ?string $week = null): array
{
    if ($level < MCC_COLLECT_LEVEL) {
        return [];
    }
    $week ??= turf_week();
    $top = motors_class_for($level);
    $out = [];
    $taken = [];
    foreach (MCC_COLLECT as $who => $c) {
        $r = motors_random("collect|{$userid}|{$week}|{$who}");
        $class = max(1, $top - $r(0, 1));
        $models = array_keys(array_filter(MCC_MOTORS_MODELS, fn (array $m, string $k): bool => $m[1] === $class && !motors_modern($k) && !in_array($k, $taken, true), ARRAY_FILTER_USE_BOTH));
        $model = $taken[] = $models[$r(0, count($models) - 1)];
        $out[$who] = ['model' => $model, 'cond' => $c['cond'], 'asks' => $c['asks'][$r(0, 3)], 'pays' => intdiv(MCC_MOTORS_MODELS[$model][3] * $c['pays'], 100)]
            + ($who === 'tusk' ? ['paint' => array_keys(MCC_MOTORS_PAINTS)[$r(0, MCC_MOTORS_OLD_PAINTS - 1)], 'trim' => ['plain', 'twotone', 'stripe'][$r(0, 2)]] : [])
            + ($who === 'dibble' ? ['engine' => ['long', 'short', 'blown'][$r(0, 2)]] : []);
    }
    return $out;
}

/** What still stands between a car and a brief, in words; an empty list when it is just the thing. Null when it is the wrong car altogether. */
function motors_brief_lacks(string $who, array $brief, array $car, ?int $now = null): ?array
{
    if ($car['model'] !== $brief['model']) {
        return null;
    }
    $lacks = [];
    if ((int)$car['cond'] < $brief['cond']) {
        $lacks[] = (int)$car['ceiling'] < $brief['cond'] ? "it can never be mended to {$brief['cond']}% again" : "mend it to {$brief['cond']}%";
    }
    if (isset($brief['paint']) && ($car['paint'] !== $brief['paint'] || $car['trim'] !== $brief['trim'])) {
        $lacks[] = 'paint it ' . strtolower(MCC_MOTORS_PAINTS[$brief['paint']][0]) . ', ' . strtolower(MCC_MOTORS_TRIMS[$brief['trim']]);
    }
    if (isset($brief['engine']) && $car['engine'] !== $brief['engine']) {
        $lacks[] = 'fit the ' . strtolower(MCC_MOTORS_FITTINGS['engine']['options'][$brief['engine']][0]);
    }
    if ($who === 'quillam' && array_filter(array_keys(MCC_MOTORS_FITTINGS), fn (string $part): bool => $car[$part] !== 'stock')) {
        $lacks[] = 'put it back as it was built';
    }
    if ((int)$car['hot_until'] > ($now ?? time())) {
        $lacks[] = 'wait until nobody is looking for it';
    }
    if ((int)$car['duel'] > 0) {
        $lacks[] = 'get its race over with';
    }
    return $lacks;
}

/** The classic this player has placed this week, or null. */
function motors_placed(int $userid, ?string $week = null): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_motor_placed` WHERE `userid` = ? AND `week` = ?', [$userid, $week ?? turf_week()]);
}

/** Sell a classic to somebody who wants it. $quoted is the price on the page. */
function motors_place_with(int $userid, int $id, string $who, int $quoted): array|string
{
    global $db;
    if (!isset(MCC_COLLECT[$who])) {
        return 'Nobody of that name is buying.';
    }
    return motors_do($userid, function (array $g, array $u) use ($db, $userid, $id, $who, $quoted): array|string {
        $car = motors_car($userid, $id);
        if (is_string($car)) {
            return $car;
        }
        $brief = motors_briefs($userid, (int)$u['level'])[$who] ?? null;
        if ($brief === null) {
            return MCC_COLLECT[$who]['name'] . ' has not heard of you. Come back at level ' . MCC_COLLECT_LEVEL . '.';
        }
        $lacks = motors_brief_lacks($who, $brief, $car);
        if ($lacks === null) {
            return MCC_COLLECT[$who]['name'] . ' is after the ' . MCC_MOTORS_MODELS[$brief['model']][0] . ', and that is not one.';
        }
        if ($lacks) {
            return 'Not yet: ' . implode(', and ', $lacks) . '.';
        }
        if ($brief['pays'] < $quoted) {
            return 'That was last week\'s. It is a new list now.';
        }
        if ($db->exec('INSERT IGNORE INTO `v4_motor_placed` (`userid`, `week`, `who`, `model`, `paid`, `at`) VALUES (?, ?, ?, ?, ?, ?)', [$userid, turf_week(), $who, $car['model'], $brief['pays'], time()]) !== 1) {
            return 'You have placed one this week, and they talk to each other. New list on Monday.';
        }
        motors_gone($id);
        motors_give($userid, $brief['pays'], 'a ' . motors_note($car) . ' for ' . MCC_COLLECT[$who]['name']);
        return ['car' => $car, 'who' => $who, 'price' => $brief['pays'], 'took' => MCC_COLLECT[$who]['took'][random_int(0, 4)]];
    });
}
