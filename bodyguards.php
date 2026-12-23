<?php
declare(strict_types=1);
/**
 * LMCodes: Bodyguards. The rules are in engine/mods/Minders.php, what can be done in MindersDesk.php, the drawing in MindersView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$now = time();
$level = (int)$ir['level'];
$say = '';
$at = in_int('m', 0, $_GET);
$buy = in_int('buy', 0, $_GET);
$place = max(0, min(MCC_MINDER_HALL - 1, in_int('p', 0, $_GET)));
$tab = isset($_GET['hall']) || isset($_GET['p']) ? 'hall' : '';

if (isset($_POST['do'])) {
    if (!verify_csrf_code('minders', in_str('verf', 64, '', $_POST))) {
        $say = play_expired();
    } else {
        $do = in_choice('do', ['ask', 'hire', 'post', 'pay', 'auto', 'hand', 'bonus', 'talk', 'doctor', 'train', 'fire', 'bribe'], '', $_POST);
        $id = in_int('m', 0, $_POST);
        $spot = in_int('place', -1, $_POST);
        [$post, $shift] = array_pad(explode(':', in_str('where', 16, '?', $_POST), 2), 2, '');
        $r = match ($do) {
            'ask' => minder_ask($userid, $level, $spot, in_str('what', 10, '', $_POST)),
            'hire' => minder_hire($userid, $spot, in_int('day', 0, $_POST)),
            'post' => minder_post($userid, $id, $post, $shift),
            'pay' => minder_pay($userid, $id),
            'auto' => minder_auto($userid, $id, true),
            'hand' => minder_auto($userid, $id, false),
            'bonus' => minder_bonus($userid, $id),
            'talk' => minder_talk($userid, $id, in_str('about', 10, '', $_POST)),
            'doctor' => minder_doctor($userid, $id),
            'train' => minder_train($userid, $id),
            'fire' => minder_let_go($userid, $id),
            'bribe' => minder_bribe($userid, $buy),
            default => 'Nobody understands you.',
        };
        $name = is_array($r) && isset($r['name']) ? e($r['name']) : '';
        $say = is_string($r) ? play_outcome('info', 'No', $r) : match ($do) {
            'ask' => '',
            'hire' => play_outcome('win', "{$name} works for you", 'Now give them somewhere to stand.', ['money' => $r['money']]),
            'post' => play_outcome('win', "{$name} has their orders"),
            'pay' => play_outcome('win', "{$name} is paid", 'Until ' . date('D j M, H:i', $r['until']) . '.', ['money' => $r['money']]),
            'auto' => play_outcome('info', "{$name} will be paid by itself"),
            'hand' => play_outcome('info', "You pay {$name} by hand now"),
            'bonus' => play_outcome('win', 'An envelope', "{$name} counts it, and then looks at you differently.", ['money' => $r['money']]),
            'talk' => play_outcome('info', $name, $r['said']),
            'doctor' => play_outcome('win', 'The doctor has been', "{$name} is back " . date('D H:i', $r['until']) . '.', ['money' => $r['money']]),
            'train' => play_outcome('win', "{$name} is away learning", 'Back ' . date('D H:i', $r['until']) . '. Until then you are without them.', ['money' => $r['money']]),
            'fire' => play_outcome('info', "{$name} is gone", 'They shook your hand, which was more than you expected.'),
            'bribe' => $r['took'] ? play_outcome('win', 'Two weeks\' money', "{$name} looks at it, and then at the time. For a day, for you, they will be looking somewhere else.", ['money' => $r['money']])
                : play_outcome('lose', 'No', "{$name} keeps what you were holding out, for the trouble, and says your name slowly, to be sure of it.", ['money' => $r['money']]),
        };
        if (in_array($do, ['ask', 'hire'], true)) {
            $place = max(0, min(MCC_MINDER_HALL - 1, $spot));
            $tab = 'hall';
        }
        if ($do === 'hire' && is_array($r)) {
            [$tab, $at] = ['', (int)$r['id']];
        } elseif ($id > 0) {
            $at = $id;
        }
        player_refresh();
    }
}
$token = request_csrf_code('minders');
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form('bodyguards.php' . ($buy > 0 ? "?buy={$buy}" : ''), 'minders', $inner, $hidden, $class, $token);

// ---- somebody else's guard
if ($buy > 0) {
    $m = $buy === $userid ? null : minder_beside($buy, $now);
    $whose = $m === null ? '' : e(fight_name($buy));
    if ($m === null) {
        echo "<h3>A word</h3>{$say}<p class='lede'>There is nobody beside them to have a word with. At another hour, perhaps.</p><p><a class='btn ghost' href='attack.php?ID={$buy}'>Back</a></p>";
        $h->endpage();
        exit;
    }
    $price = MCC_MINDER_BRIBE * (int)$m['wage'];
    echo "<h3>A word</h3>{$say}" . minder_sheet($m, '', "<p class='line'>" . MCC_MINDER_TRADES[$m['trade']][1] . " They walk with {$whose}.</p><p>For " . money_formatter($price)
        . ' they might be somewhere else when you come, for a day. Somebody who is well kept will say no, keep a fifth of it, and tell ' . $whose . ' your name. You can ask once a day.</p>'
        . "<div class='deal'>" . $form("<button type='submit' class='big'>Hold out " . money_formatter($price) . '</button>', ['do' => 'bribe']) . "<a class='btn ghost' href='attack.php?ID={$buy}'>Leave it</a></div>");
    $h->endpage();
    exit;
}

$gone = minder_settle($userid, $now);
foreach ($gone as [$name, $why]) {
    $say = play_outcome('lose', e($name) . ' has left', $why === 'money' ? 'A week without wages was a week too many.' : 'They did not say why. You could make a list.') . $say;
}
$staff = minder_staff($userid);
$tab = $tab === '' && !$staff ? 'hall' : $tab;
$bill = array_sum(array_map(fn (array $m): int => (int)$m['wage'], $staff));

echo "<h3>Bodyguards</h3>{$say}";
if ($level < MCC_MINDER_LEVEL) {
    echo "<p class='lede'>People who stand between you and somebody else. They look at you kindly. Come back at level " . MCC_MINDER_LEVEL . '.</p>';
    $h->endpage();
    exit;
}
echo "<nav class='tabs'><a href='bodyguards.php'" . ($tab === '' ? " class='on' aria-current='page'" : '') . '>Your people <b>' . count($staff) . '</b> of ' . MCC_MINDER_STAFF . "</a><a href='bodyguards.php?hall=1'" . ($tab === 'hall' ? " class='on' aria-current='page'" : '') . '>The hiring hall</a></nav>';

if ($tab === 'hall') {
    $hall = minder_hall($userid, $level, $now);
    $queue = minder_queue($userid, $hall);
    echo "<p class='lede'>New faces every day. A guard steps in when somebody comes for you, never when you go for them, and nobody can be awake for more than half of it.</p>";
    echo minder_wall(array_map(fn (array $p, int $i): array => [$p, "bodyguards.php?p={$i}", $p['taken'] ? 'Taken' : money_formatter($p['wage']) . '<br />Grade ' . $p['grade'], 'even', $i === $place, $p['taken']], $queue, array_keys($queue)));
    echo minder_candidate($queue[$place], $hall, $place, $form);
} elseif (!$staff) {
    echo "<p class='lede'>Nobody works for you.</p><p><a class='btn' href='bodyguards.php?hall=1'>The hiring hall</a></p>";
} else {
    $who = null;
    foreach ($staff as $m) {
        $who = (int)$m['id'] === $at || $who === null ? $m : $who;
    }
    echo minder_rota($staff, $now);
    echo minder_wall(array_map(function (array $m) use ($now, $who): array {
        [$words, $tone] = minder_state_words($m, $now);
        return [$m, "bodyguards.php?m={$m['id']}", $words, $tone, $m['id'] === $who['id'], in_array(minder_state($m, $now), ['asleep', 'hurt', 'training', 'unpaid'], true)];
    }, $staff), MCC_MINDER_STAFF - count($staff));
    echo minder_own($who, $now, $form);
    echo "<p class='bill'>The bill is <b>" . money_formatter($bill) . '</b> a week for ' . (count($staff) === 1 ? 'one of them' : 'the ' . count($staff) . ' of them') . '. None of it comes back.</p>';
}
$h->endpage();
