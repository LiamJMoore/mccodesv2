<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: your pet, and the track behind the gasworks.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const PET_ORDINAL = [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th', 5 => '5th', 6 => '6th'];
const PET_BREED = ['pitbull' => 'All shoulder. Loves everyone it has not met yet.', 'alleycat' => 'Tolerates you. Tolerates nobody else.', 'hawk' => 'Technically not running.', 'ferret' => 'Has already been through your pockets.',
    'greyhound' => 'Asleep twenty hours a day. The other four are something to see.', 'python' => 'Slow to anger. Slow to everything, until it is not.'];
const PET_MOOD = ['glad' => 'is fed, warm and looking for trouble.', 'fine' => 'could eat.', 'hungry' => 'is hungry, and looking at your shoes.'];
$said = '';
$race = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['adopt', 'feed', 'train', 'race'], '', $_POST);
    if (!verify_csrf_code('pet', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'adopt') {
        $why = pet_adopt($userid, in_str('type', 20, '', $_POST), in_str('name', 40, '', $_POST));
        $said = $why === null ? play_outcome('jackpot', 'Welcome home', 'It has already picked the best chair.', ['money' => -MCC_PET_PRICE]) : play_outcome('info', 'Not adopted', e(html_entity_decode($why, ENT_QUOTES, 'ISO-8859-1')));
    } elseif ($do === 'feed') {
        $why = pet_feed($userid);
        $said = $why === null ? play_outcome('win', 'Fed', 'The bowl did not touch the floor.', ['money' => -MCC_PET_FEED_PRICE]) : play_outcome('info', 'Not fed', e(html_entity_decode($why, ENT_QUOTES, 'ISO-8859-1')));
    } elseif ($do === 'train') {
        $r = pet_train($userid);
        $said = is_string($r) ? play_outcome('info', 'No training', e($r)) : play_outcome($r['levelled'] ? 'jackpot' : 'win', $r['levelled'] ? 'Up a level' : 'A good session', "A good session. +{$r['gain']} {$r['stat']}." . ($r['levelled'] ? ' It goes in with a better class of runner now.' : ''), ['energy' => -MCC_PET_TRAIN_ENERGY]);
    } else {
        $before = pet_of($userid);
        $r = pet_race($userid);
        if (is_string($r)) {
            $said = play_outcome('info', 'No race', e(html_entity_decode($r, ENT_QUOTES, 'ISO-8859-1')));
        } else {
            // the race has been run and paid; this is the film of it. Everyone gets home, in the order they came.
            $lanes = [];
            $breeds = array_keys(MCC_PET_TYPES);
            foreach ($r['field'] as $i => $f) {
                $type = $f['you'] ? $before['type'] : $breeds[mt_rand(0, 5)];
                $a = mt_rand(18, 42);
                $lanes[] = "<li" . ($f['you'] ? " class='mine'" : '') . " style='--t:" . round(3.4 + $i * .22 + mt_rand(0, 8) / 100, 2) . "s;--a:{$a}%;--b:" . min(86, $a + mt_rand(20, 44)) . "%'><span class='nm'>" . e($f['name']) . ($f['you'] ? ' (yours)' : '') . "</span><span class='run'>"
                    . pet_svg($type, $f['you'] ? $userid : mt_rand(0, 3), $f['you'] ? (int)$before['level'] : 8, 100, $f['you'] ? (int)$before['wins'] : 0, true, 'runner') . "</span><b class='pl'>" . PET_ORDINAL[$i + 1] . '</b></li>';
            }
            shuffle($lanes);
            $net = $r['prize'] - $r['fee'];
            $race = "<section class='track' data-track><ol>" . implode('', $lanes) . "</ol></section><div class='photo' data-kind='" . ($r['place'] === 1 ? 'jackpot' : ($net >= 0 ? 'win' : 'lose')) . "'>"
                . str_replace('data-outcome=', 'data-result=', play_outcome($r['place'] === 1 ? 'jackpot' : ($net > 0 ? 'win' : 'lose'), $r['place'] === 1 ? 'First past the post' : 'Finished ' . PET_ORDINAL[$r['place']],
                    'Entry ' . money_formatter($r['fee']) . ', prize ' . money_formatter($r['prize']) . '.', ['money' => $net])) . '</div>';
        }
    }
}
$p = pet_of($userid);
$token = request_csrf_code('pet');
$act = fn (string $do, string $label, string $under, bool $can = true, string $class = 'ghost'): string => play_form('pet.php', 'pet', "<button class='{$class}'" . ($can ? '' : ' disabled') . "><b>{$label}</b><small>{$under}</small></button>", ['do' => $do], '', $token);
if ($p === null) {
    echo "<h3>Pets</h3><p class='lede'>Take an animal home, look after it, and race it for money behind the gasworks. You can have one.</p>{$said}";
    $pick = '';
    foreach (MCC_PET_TYPES as $k => $label) {
        $pick .= "<label><input type='radio' name='type' value='{$k}' required" . ($k === 'pitbull' ? ' checked' : '') . "/><span>" . pet_svg($k, $userid, 1) . '<b>' . e($label) . '</b><small>' . PET_BREED[$k] . '</small></span></label>';
    }
    echo play_form('pet.php', 'pet', "<fieldset class='pound'><legend class='vh'>Which one</legend>{$pick}</fieldset><div class='adopt'><label for='petname'>Call it</label><input type='text' id='petname' name='name' maxlength='20' required placeholder='A name' autocomplete='off' /><button class='big'>Adopt for " . money_formatter(MCC_PET_PRICE) . '</button></div>', ['do' => 'adopt'], '', $token);
} else {
    $raced = perk_used_today($userid, 'pet_race');
    $mood = pet_mood($p['full']);
    $xp = min(MCC_PET_XP_PER_LEVEL, (int)$p['xp']);
    $rest = (int)$p['can_train_in'];
    $weak = $p['full'] < 30;
    echo "{$race}{$said}<section class='kennel'><div class='room'>" . pet_svg((string)$p['type'], $userid, (int)$p['level'], (int)$p['full'], (int)$p['wins'])
        . "<svg class='bowl' viewBox='0 0 60 26' aria-hidden='true'>" . ($p['full'] >= 30 ? "<path d='M10 10q20 -" . ($p['full'] >= 70 ? 16 : 8) . " 40 0z' fill='#8A5A34'/>" : '') . "<path d='M4 9h52l-6 15H10z' fill='#A3322C'/><path d='M4 9h52l-1 3H5z' fill='#C4574F'/></svg></div><div class='about'><h3>" . e($p['name']) . '</h3><p>' . e(MCC_PET_TYPES[$p['type']] ?? 'Animal') . ', ' . ['young' => 'young', 'grown' => 'grown', 'old' => 'an old hand'][pet_age((int)$p['level'])] . '. '
        . e($p['name']) . ' ' . PET_MOOD[$mood] . "</p>
<dl class='facts'><div><dt>Level</dt><dd>{$p['level']}</dd></div><div><dt>Speed</dt><dd>{$p['speed']}</dd></div><div><dt>Stamina</dt><dd>{$p['stamina']}</dd></div><div><dt>Won</dt><dd>{$p['wins']} of {$p['races']}</dd></div></dl>
<div class='gauge'><span>Fed</span><b>{$p['full']}%</b><i class='bar'><i style='--v:{$p['full']}%;--c:" . ($weak ? 'var(--bad)' : ($p['full'] < 70 ? 'var(--warn)' : 'var(--good)')) . "'></i></i></div>
<div class='gauge'><span>To level " . ($p['level'] + 1) . "</span><b>{$xp} of " . MCC_PET_XP_PER_LEVEL . "</b><i class='bar'><i style='--v:" . (int)round($xp / MCC_PET_XP_PER_LEVEL * 100) . "%'></i></i></div></div></section><div class='do'>"
        . $act('feed', 'Feed', $p['full'] >= 95 ? 'Not hungry' : money_formatter(MCC_PET_FEED_PRICE), $p['full'] < 95, $weak ? '' : 'ghost')
        . $act('train', 'Train', $weak ? 'Too hungry' : ($rest > 0 ? "Resting, <time data-left='{$rest}' data-reload>" . gmdate($rest >= 3600 ? 'G:i:s' : 'i:s', $rest) . '</time>' : MCC_PET_TRAIN_ENERGY . ' energy'), !$weak && $rest === 0)
        . $act('race', 'Race', $weak ? 'Too hungry' : ($raced >= MCC_PET_RACES_A_DAY ? 'No more today' : money_formatter((int)$p['fee']) . ' to enter'), !$weak && $raced < MCC_PET_RACES_A_DAY, $weak ? 'ghost' : '')
        . "</div><p class='quiet'>Six run. First pays " . money_formatter((int)($p['fee'] * MCC_PET_PRIZES[1])) . ', second ' . money_formatter((int)($p['fee'] * MCC_PET_PRIZES[2])) . ', third ' . money_formatter((int)($p['fee'] * MCC_PET_PRIZES[3])) . ". {$raced} of " . MCC_PET_RACES_A_DAY
        . ' races run today. At 70% fed or better it runs a tenth faster; under 30% it will not run at all.</p>';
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
