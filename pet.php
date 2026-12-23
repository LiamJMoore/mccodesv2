<?php
declare(strict_types=1);
/**
 * LMCodes: your pet, and the track behind the gasworks.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const PET_ORDINAL = [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th', 5 => '5th', 6 => '6th'];
const PET_BREED = ['pitbull' => 'All shoulder. Loves everyone it has not met yet.', 'alleycat' => 'Tolerates you. Tolerates nobody else.', 'hawk' => 'Technically not running.', 'ferret' => 'Has already been through your pockets.',
    'greyhound' => 'Asleep twenty hours a day. The other four are something to see.', 'python' => 'Slow to anger. Slow to everything, until it is not.'];
const PET_MOOD = ['glad' => 'is fed, warm and looking for trouble.', 'fine' => 'could eat.', 'hungry' => 'is hungry, and looking at your shoes.'];
const PET_TEMPER = ['fast' => 'quick away', 'sit' => 'happiest behind somebody', 'save' => 'better late than early'];
const PET_USUAL = ['fast' => 'Goes off fast', 'sit' => 'Sits in behind', 'save' => 'Comes late'];
/** 'Likes mud and the middle distance, and is quick away.' */
$nature = fn (string $type): string => isset(MCC_PET_NATURE[$type]) ? 'Likes ' . MCC_PET_GROUNDS[MCC_PET_NATURE[$type]['ground']][1] . ' and ' . MCC_PET_DISTANCES[MCC_PET_NATURE[$type]['dist']][1] . ', and is ' . PET_TEMPER[MCC_PET_NATURE[$type]['way']] . '.' : '';
$pound = function (string $now) use ($userid, $nature): string {
    $out = '';
    foreach (MCC_PET_TYPES as $k => $label) {
        $out .= "<label><input type='radio' name='type' value='{$k}' required" . ($k === $now ? ' checked' : '') . "/><span>" . pet_svg($k, $userid, 1) . '<b>' . e($label) . '</b><small>' . PET_BREED[$k] . "</small><em>{$nature($k)}</em></span></label>";
    }
    return "<fieldset class='pound'><legend class='vh'>Which one</legend>{$out}</fieldset>";
};
$said = '';
$race = '';
$at = in_int('race', -1, $_POST ?: $_GET);
$at = $at > 2 ? -1 : $at;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['adopt', 'feed', 'train', 'race', 'change'], '', $_POST);
    if (!verify_csrf_code('pet', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'adopt') {
        $why = pet_adopt($userid, in_str('type', 20, '', $_POST), in_str('name', 40, '', $_POST));
        $said = $why === null ? play_outcome('jackpot', 'Welcome home', 'It has already picked the best chair.', ['money' => -MCC_PET_PRICE]) : play_outcome('info', 'Not adopted', e(html_entity_decode($why, ENT_QUOTES, 'ISO-8859-1')));
    } elseif ($do === 'feed') {
        $why = pet_feed($userid);
        $said = $why === null ? play_outcome('win', 'Fed', 'The bowl did not touch the floor.', ['money' => -MCC_PET_FEED_PRICE]) : play_outcome('info', 'Not fed', e(html_entity_decode($why, ENT_QUOTES, 'ISO-8859-1')));
    } elseif ($do === 'train') {
        $r = pet_train($userid, null, in_choice('what', ['speed', 'stamina'], '', $_POST));
        $said = is_string($r) ? play_outcome('info', 'No training', e($r)) : play_outcome($r['levelled'] ? 'jackpot' : 'win', $r['levelled'] ? 'Up a level' : 'A good session', "A good session. +{$r['gain']} {$r['stat']}." . ($r['levelled'] ? ' It goes in with a better class of runner now.' : ''), ['energy' => -MCC_PET_TRAIN_ENERGY]);
    } elseif ($do === 'change') {
        $why = pet_change($userid, in_str('type', 20, '', $_POST));
        $said = $why === null ? play_outcome('win', 'You had been reading the label wrong', 'Same name, same bowl, same record. It always was one.') : play_outcome('info', 'No change', e($why));
    } else {
        $before = pet_of($userid);
        $r = pet_race($userid, null, isset($_POST['race']) && $at >= 0 ? $at : null, in_choice('way', array_keys(MCC_PET_WAYS), '', $_POST), in_str('seen', 20, '', $_POST));
        if (is_string($r)) {
            $said = play_outcome('info', 'No race', e(html_entity_decode($r, ENT_QUOTES, 'ISO-8859-1')));
        } else {
            // the race has been run and paid; this is the film of it. Everyone gets home, in the order they came.
            $lanes = [];
            $at = $r['race'];
            foreach ($r['field'] as $i => $f) {
                // whoever went off fast is ahead at the first bend, and whoever saved it is not
                $a = ['fast' => 38, 'sit' => 26, 'save' => 14][$f['way']] + mt_rand(0, 8);
                $lanes[] = "<li" . ($f['you'] ? " class='mine'" : '') . " style='--t:" . round(3.4 + $i * .22 + mt_rand(0, 8) / 100, 2) . "s;--a:{$a}%;--b:" . (int)($a + (84 - 5 * $i - $a) * ($f['way'] === 'save' ? .5 : .75)) . "%'><span class='nm'>" . e($f['name']) . ($f['you'] ? ' (yours)' : '') . "</span><span class='run'>"
                    . pet_svg((string)$f['type'], $f['you'] ? $userid : crc32($f['name']) % 4, $f['you'] ? (int)$before['level'] : 8, 100, $f['you'] ? (int)$before['wins'] : 0, true, 'runner') . "</span><b class='pl'>" . PET_ORDINAL[$i + 1] . '</b></li>';
            }
            shuffle($lanes);
            $net = $r['prize'] - $r['fee'];
            $race = "<section class='track on-{$r['on']['ground']}' data-track><ol>" . implode('', $lanes) . "</ol></section><div class='photo' data-kind='" . ($r['place'] === 1 ? 'jackpot' : ($net >= 0 ? 'win' : 'lose')) . "'>"
                . str_replace('data-outcome=', 'data-result=', play_outcome($r['place'] === 1 ? 'jackpot' : ($net > 0 ? 'win' : 'lose'), $r['place'] === 1 ? 'First past the post' : 'Finished ' . PET_ORDINAL[$r['place']],
                    e(pet_told($r, (string)$before['name'])) . ' Entry ' . money_formatter($r['fee']) . ', prize ' . money_formatter($r['prize']) . '.', ['money' => $net])) . '</div>';
        }
    }
}
$p = pet_of($userid);
$token = request_csrf_code('pet');
$act = fn (string $do, string $label, string $under, bool $can = true, string $class = 'ghost'): string => play_form('pet.php', 'pet', "<button class='{$class}'" . ($can ? '' : ' disabled') . "><b>{$label}</b><small>{$under}</small></button>", ['do' => $do], '', $token);
if ($p === null) {
    echo "<h3>Pets</h3><p class='lede'>Take an animal home, look after it, and race it for money behind the gasworks. You can have one. They differ in what they like to run on, how far, and how.</p>{$said}";
    echo play_form('pet.php', 'pet', $pound('pitbull') . "<div class='adopt'><label for='petname'>Call it</label><input type='text' id='petname' name='name' maxlength='20' required placeholder='A name' autocomplete='off' /><button class='big'>Adopt for " . money_formatter(MCC_PET_PRICE) . '</button></div>', ['do' => 'adopt'], '', $token);
} else {
    $today = date('Y-m-d');
    $runs = pet_runs($userid, $today);
    $raced = $runs['all'];
    $mood = pet_mood($p['full']);
    $xp = min(MCC_PET_XP_PER_LEVEL, (int)$p['xp']);
    $rest = (int)$p['can_train_in'];
    $weak = $p['full'] < 30;
    $train = fn (string $what): string => play_form('pet.php', 'pet', "<button class='ghost'" . (!$weak && $rest === 0 ? '' : ' disabled') . '><b>Train ' . $what . '</b><small>' . ($weak ? 'Too hungry' : ($rest > 0 ? "Resting, <time data-left='{$rest}' data-reload>" . gmdate($rest >= 3600 ? 'G:i:s' : 'i:s', $rest) . '</time>' : MCC_PET_TRAIN_ENERGY . ' energy')) . '</small></button>', ['do' => 'train', 'what' => $what], '', $token);
    echo $race . $said;
    ob_start();
    echo "<section class='kennel'><div class='room'>" . pet_svg((string)$p['type'], $userid, (int)$p['level'], (int)$p['full'], (int)$p['wins'])
        . "<svg class='bowl' viewBox='0 0 60 26' aria-hidden='true'>" . ($p['full'] >= 30 ? "<path d='M10 10q20 -" . ($p['full'] >= 70 ? 16 : 8) . " 40 0z' fill='#8A5A34'/>" : '') . "<path d='M4 9h52l-6 15H10z' fill='#A3322C'/><path d='M4 9h52l-1 3H5z' fill='#C4574F'/></svg></div><div class='about'><h3>" . e($p['name']) . '</h3><p>' . e(MCC_PET_TYPES[$p['type']] ?? 'Animal') . ', ' . ['young' => 'young', 'grown' => 'grown', 'old' => 'an old hand'][pet_age((int)$p['level'])] . '. '
        . e($p['name']) . ' ' . PET_MOOD[$mood] . ' ' . $nature((string)$p['type']) . "</p>
<dl class='facts'><div><dt>Level</dt><dd>{$p['level']}</dd></div><div><dt>Speed</dt><dd>{$p['speed']}</dd></div><div><dt>Stamina</dt><dd>{$p['stamina']}</dd></div><div><dt>Won</dt><dd>{$p['wins']} of {$p['races']}</dd></div></dl>" . ($p['form'] !== '' ? "<p class='form'>Its last races <b>" . implode(' ', str_split((string)$p['form'])) . '</b></p>' : '') . "
<div class='gauge'><span>Fed</span><b>{$p['full']}%</b><i class='bar'><i style='--v:{$p['full']}%;--c:" . ($weak ? 'var(--bad)' : ($p['full'] < 70 ? 'var(--warn)' : 'var(--good)')) . "'></i></i></div>
<div class='gauge'><span>To level " . ($p['level'] + 1) . "</span><b>{$xp} of " . MCC_PET_XP_PER_LEVEL . "</b><i class='bar'><i style='--v:" . (int)round($xp / MCC_PET_XP_PER_LEVEL * 100) . "%'></i></i></div></div></section><div class='do'>"
        . $act('feed', 'Feed', $p['full'] >= 95 ? 'Not hungry' : money_formatter(MCC_PET_FEED_PRICE), $p['full'] < 95, $weak ? '' : 'ghost')
        . $train('speed') . $train('stamina') . "</div><p class='quiet'>A session adds 1 to 3, once an hour. At 70% fed or better it runs a tenth faster; under 30% it will not run at all.</p>";

    $kennel = (string)ob_get_clean();
    // somebody in the middle of racing wants the next race, not the bowl
    echo $race === '' ? $kennel : '';

    // ---- the card
    $card = pet_card($today);
    $open = fn (int $i): bool => $runs[$i] < MCC_PET_RUNS;
    if ($at < 0 || ($_SERVER['REQUEST_METHOD'] === 'POST' && !$open($at))) {
        $like = fn (int $i): int => ($open($i) ? 100 : 0) + array_sum(array_intersect_key(MCC_PET_SUITS, array_flip(pet_suits((string)$p['type'], $card[$i]))));
        $at = array_reduce([0, 1, 2], fn (?int $best, int $i): int => $best === null || $like($i) > $like($best) ? $i : $best);
    }
    echo "<section class='card' id='card'><h4>Behind the gasworks today</h4><nav class='races' aria-label='The three races'>";
    foreach ($card as $i => $c) {
        $suits = pet_suits((string)$p['type'], $c);
        echo "<a href='pet.php?race={$i}#card' class='on-{$c['ground']}'" . ($i === $at ? " aria-current='true'" : '') . '><b>' . MCC_PET_DISTANCES[$c['dist']][0] . '</b><span>' . MCC_PET_GROUNDS[$c['ground']][0] . '</span><small>' . (!$open($i) ? 'Run ' . MCC_PET_RUNS . ' times' : (count($suits) === 2 ? 'Made for it' : ($suits === ['ground'] ? 'Its ground' : ($suits ? 'Its distance' : 'Open')))) . '</small></a>';
    }
    $c = $card[$at];
    $lean = pet_lean((int)$p['speed'], (int)$p['stamina'], $c['dist']);
    $suits = pet_suits((string)$p['type'], $c);
    $mine = array_filter([in_array('ground', $suits, true) ? 'likes the ground' : '', in_array('dist', $suits, true) ? 'likes the distance' : '', $lean >= 1 ? 'the right build for it' : ($lean <= -1 ? 'the wrong build for it' : '')]);
    echo '</nav>';
    if (!$open($at) || $raced >= MCC_PET_RACES_A_DAY) {
        echo "<p class='shut'>" . ($raced >= MCC_PET_RACES_A_DAY ? e($p['name']) . ' has run ' . MCC_PET_RACES_A_DAY . ' races today, and is asleep in the bowl. There is a new card tomorrow.' : e($p['name']) . ' has been in this one ' . MCC_PET_RUNS . ' times today. They want to see somebody else.') . '</p>';
    } else {
        echo "<ol class='track paddock on-{$c['ground']}'>";
        foreach (pet_field($today, $at, $runs[$at]) as $f) {
            echo "<li class='w-{$f['way']}'>" . pet_svg($f['type'], crc32($f['name']) % 4, 8, 100, 0, false, 'waits') . '<b>' . e($f['name']) . '</b><span>' . PET_USUAL[$f['way']] . '</span>' . ($f['good'] >= 105 ? '<i>Fancied</i>' : ($f['good'] <= 91 ? '<i>Outsider</i>' : '')) . '</li>';
        }
        echo "<li class='mine'>" . pet_svg((string)$p['type'], $userid, (int)$p['level'], (int)$p['full'], (int)$p['wins'], false, 'waits') . '<b>' . e($p['name']) . '</b><span>' . ($mine ? ucfirst(implode(', ', $mine)) : 'Waiting for your word') . '</span></li></ol>';
        $ways = '';
        foreach (['fast' => 'Best with nobody else in front', 'sit' => 'Best with one to follow', 'save' => 'Best when two or more go off fast'] as $k => $when) {
            $ways .= "<button name='way' value='{$k}'" . ($weak ? ' disabled' : '') . '><b>' . MCC_PET_WAYS[$k] . "</b><small>{$when}" . ($k === (MCC_PET_NATURE[$p['type']]['way'] ?? '') ? '. Its own way' : '') . '</small></button>';
        }
        echo play_form('pet.php', 'pet', $ways, ['do' => 'race', 'race' => $at, 'seen' => "{$today}:{$at}:{$runs[$at]}"], 'orders', $token)
            . "<p class='quiet'>" . ($weak ? 'It is too hungry to run. ' : '') . money_formatter((int)$p['fee']) . ' to enter. First pays ' . money_formatter((int)($p['fee'] * MCC_PET_PRIZES[1])) . ', second ' . money_formatter((int)($p['fee'] * MCC_PET_PRIZES[2])) . ', third ' . money_formatter((int)($p['fee'] * MCC_PET_PRIZES[3])) . ". {$raced} of " . MCC_PET_RACES_A_DAY . " races run today, {$runs[$at]} of " . MCC_PET_RUNS . ' in this one.</p>';
    }
    $class = pet_class($p);
    echo "<details class='how' id='pethow'><summary>How it is run</summary><p>Speed counts for more in the short race, stamina in the long one, and the middle one wants as much of each: up to " . MCC_PET_LEAN . '% either way. Its own ground is worth ' . MCC_PET_SUITS['ground'] . '%, its own distance ' . MCC_PET_SUITS['dist'] . '%, its own way of running ' . MCC_PET_SUITS['way'] . '%. An order that fits what the others do is worth ' . MCC_PET_PACE . '%, and one that does not can cost as much. The same goes for all six.</p><p>What is written beside a rival is what it usually does, four times in five. The rest is the day they are having, and that is most of it.</p><p>'
        . e($p['name']) . "'s class has about {$class} speed and {$class} stamina" . ($class < 10 + 10 * (int)$p['level'] ? ', which is as far ahead of it as the club allows' : '') . '. Races bring experience, and only training brings legs. The fee stops growing at level ' . MCC_PET_FEE_TOP . '.</p></details></section>';
    echo $race === '' ? '' : $kennel;
    if ((int)$p['swap'] === 1) {
        echo "<details class='how' id='petswap'><summary>Is " . e($p['name']) . ' really ' . ($p['type'] === 'alleycat' ? 'an ' : 'a ') . e(strtolower(MCC_PET_TYPES[$p['type']] ?? 'animal')) . "?</summary><p>You took it in before it mattered which animal you had. So you may change your mind about what it is, once, for nothing. Its name, level, training and record stay.</p>"
            . play_form('pet.php', 'pet', $pound((string)$p['type']) . "<button class='ghost'>That is what it is</button>", ['do' => 'change'], '', $token) . '</details>';
    }
}
echo '<h4>Champions</h4>';
$top = pets_top();
people_prime(array_column($top, 'userid'));
if ($top) {
    echo "<ol class='champs'>";
    foreach ($top as $i => $t) {
        echo "<li><b class='num'>" . ($i + 1) . '</b>' . pet_svg((string)$t['type'], (int)$t['userid'], (int)$t['level'], 100, (int)$t['wins'], false, 'small') . '<div><b>' . e($t['name']) . '</b><small>' . e(MCC_PET_TYPES[$t['type']] ?? '') . ", level {$t['level']}, with <a href='viewuser.php?u={$t['userid']}'>" . people_name((int)$t['userid'], (string)$t['username'])
            . "</a></small></div><span><b>{$t['wins']}</b> of {$t['races']}</span></li>";
    }
    echo '</ol>';
} else {
    echo talk_empty('paw', 'Nobody has raced yet', 'The first animal round the track is the fastest there has ever been.');
}
$h->endpage();
