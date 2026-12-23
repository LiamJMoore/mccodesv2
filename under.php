<?php
declare(strict_types=1);
/**
 * LMCodes: the Underground. A descent through the old tunnels: how far do you go before you turn back?
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$said = '';
$carried = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['enter', 'go', 'listen', 'leave', 'abandon', 'chalk', 'keep', 'back', 'thank'], '', $_POST);
    $step = in_int('step', 0, $_POST);
    if (!verify_csrf_code('under', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'enter') {
        $kit = [];
        foreach (array_keys(MCC_UNDER_TOOLS) as $k) {
            if (in_int('take_' . $k, 0, $_POST) === 1) {
                $kit[] = $k;
            }
        }
        $why = under_enter($userid, $kit, in_int('can', 0, $_POST) === 1);
        $said = $why === null ? play_outcome('info', 'Down you go', 'The man at the grating locks it behind you. He says he will hear you knock. He is quite deaf.') : play_outcome('info', 'Not today', $why);
    } elseif ($do === 'keep' || $do === 'back') {
        $r = lost_answer($userid, in_int('bag', 0, $_POST), $do === 'back');
        $said = is_string($r) ? play_outcome('info', 'No such bag', $r) : under_settled($r);
    } elseif ($do === 'thank') {
        $said = lost_thank($userid, in_int('bag', 0, $_POST)) ? play_outcome('win', 'Said', 'They will hear it. Most people down there never do.') : play_outcome('info', 'Said already', 'Once was enough.');
    } else {
        $r = match ($do) {
            'go' => under_go($userid, $step, in_int('way', 99, $_POST)),
            'listen' => under_listen($userid, $step),
            'leave' => under_leave($userid, $step),
            'chalk' => chalk_write($userid, $step, in_str('mark', 8, '', $_POST)),
            default => under_abandon($userid, $step),
        };
        $said = is_string($r) ? play_outcome('info', 'You stay where you are', $r) : under_told($r);
        $carried = is_array($r) && !empty($r['dead']);
    }
    if (function_exists('player_refresh')) {
        player_refresh();
    }
}

/** What was done with somebody else's bag, as an outcome card. */
function under_settled(array $r): string
{
    global $db;
    $name = "<a href='viewuser.php?u={$r['bag']['owner']}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$r['bag']['owner']], 'somebody who has left town')) . '</a>';
    if ($r['did'] === 'keep') {
        $text = ($r['relic'] !== '' ? relic_name($r['relic']) . " is yours. The <a href='museum.php'>museum</a> will not ask." : 'The money is yours.') . ($r['local'] ? " {$name} has stopped looking." : " {$name} has been told who came up with it.");
        return play_outcome('win', 'Finders, keepers', $text, ['money' => $r['money']]);
    }
    $text = $r['local'] ? "{$name} has it back. " . MCC_LOST_LOCAL[random_int(0, count(MCC_LOST_LOCAL) - 1)] : "{$name} has it back, and knows who to thank.";
    return play_outcome('win', 'Handed in', $text . ($r['money'] > 0 ? ($r['bag']['relic'] !== '' ? ' The museum pays you a finder&#039;s fee.' : ' A third of the money is yours. It is the custom.') : ''), ['money' => $r['money']]);
}

/** Where a bag that stayed below is now, in a sentence. $lies is what the water left in it. */
function under_lies(?array $lies): string
{
    return $lies === null ? '' : ' Your name is in the flap, and the water has left ' . ($lies['relic'] !== '' ? relic_name($lies['relic']) : 'the money') . ' in it. For ' . MCC_LOST_DAYS . ' days somebody else may come across it.';
}

/** What just happened, as an outcome card. */
function under_told(array $r): string
{
    if ($r['did'] === 'listen') {
        return play_outcome('info', 'You hold still', 'The lamp burns a little lower and the tunnels tell you a little more.');
    }
    if ($r['did'] === 'abandon') {
        return play_outcome('info', 'You let it go', 'Whatever you had found is somebody else&#039;s find now.' . under_lies($r['lies']));
    }
    if ($r['did'] === 'chalk') {
        return play_outcome('info', 'Chalked up', '&quot;' . MCC_CHALK[$r['mark']] . '&quot;, with your name under it. It will last about a week. Any older mark of yours under this city has been rubbed out.');
    }
    if ($r['dead']) {
        $lost = under_bag_words($r['bag']);
        $how = $r['did'] === 'out' ? 'The lamp died, the dark did the rest, and the last knock was one too many.' : MCC_UNDER_DANGERS[$r['danger']][2][random_int(0, 2)];
        return play_outcome('lose', 'Carried out', $how . ' You wake up in a ward.' . ($lost === '' ? ' At least there was nothing in the bag.' : " The bag stayed down there, with {$lost} in it." . under_lies($r['lies'])), ['hospital' => $r['minutes']]);
    }
    if ($r['did'] === 'out') {
        $text = $r['depth'] === 0 ? 'You decide you have seen enough of the first step.' : 'Daylight, or what passes for it. You came back from level ' . $r['depth'] . '.';
        if ($r['short'] > 0) {
            $names = array_map(fn ($k) => $k === 'money' ? 'all the scrap' : relic_name($k), $r['dropped']);
            $text .= " The lamp died {$r['short']} short, and you did the rest on your hands." . ($names ? ' Dropped in the dark: ' . implode(', ', $names) . '.' : '');
        }
        $pics = '';
        $rare = false;
        foreach ($r['relics'] as $k) {
            $rare = $rare || MCC_RELICS[$k][1] === 3;
            $pics .= "<span class='got'>" . relic_svg($k, 56) . relic_name($k) . '</span>';
        }
        if ($pics !== '') {
            $text .= "</p><p class='gots'>{$pics}</p><p>The <a href='museum.php'>museum</a> would like a word.";
        }
        if (!empty($r['bag']['lost'])) {
            $text .= ' The man at the grating is looking at ' . e($r['bag']['lost']['name']) . '&#039;s bag, and then at you.';
        }
        $any = $r['money'] > 0 || $pics !== '' || !empty($r['bag']['lost']);
        return play_outcome($rare ? 'jackpot' : ($any ? 'win' : 'info'), $any ? 'You walk out with it' : 'Out, and empty-handed', $text, ['money' => $r['money']]);
    }
    $lines = [];
    $tone = 'info';
    $title = "Level {$r['depth']}";
    if ($r['danger'] !== '') {
        $lines[] = $r['used'] !== '' ? MCC_UNDER_DANGERS[$r['danger']][3] : MCC_UNDER_DANGERS[$r['danger']][2][random_int(0, 2)];
        if ($r['used'] === '') {
            $lines[] = '<b>' . $r['hurt'] . ' ' . ($r['hurt'] === 1 ? 'knock' : 'knocks') . '.</b> Whatever was in there, you did not stop to look.';
            return play_outcome('lose', MCC_UNDER_DANGERS[$r['danger']][0], implode(' ', $lines));
        }
    }
    $gain = [];
    if ($r['find'] === 'bag') {
        $b = $r['lost'];
        $tone = 'win';
        $title = 'Somebody&#039;s bag';
        $lines[] = MCC_LOST_FOUND[random_int(0, count(MCC_LOST_FOUND) - 1)] . "</p><div class='lost-find'>" . under_bag_svg($b['relic'], 96) . '<p>It says <b>' . e($b['name']) . '</b>. In it: ' . under_lost_words($b) . '.' . ($b['rest'] > 0 ? ' Lying round it was ' . money_formatter($b['rest']) . ' of scrap, which is yours.' : '') . '</p></div><p>Carry it up and decide there.';
    } elseif ($r['find'] === 'scrap') {
        $tone = 'win';
        $title = 'Something worth carrying';
        $lines[] = MCC_UNDER_SCRAP_LINES[random_int(0, count(MCC_UNDER_SCRAP_LINES) - 1)] . ' In the bag: <b>' . money_formatter((int)$r['what']) . '</b>, once it sees daylight.';
    } elseif ($r['find'] === 'relic') {
        [, $grade, $name, $line] = MCC_RELICS[$r['what']];
        $tone = $grade === 3 ? 'jackpot' : 'win';
        $title = $name;
        $lines[] = "{$line} " . relic_grade($grade) . "</p><p class='gots'><span class='got'>" . relic_svg($r['what'], 84) . '</span>';
    } elseif ($r['find'] === 'oil') {
        $title = 'A lamp nobody needs now';
        $lines[] = 'You tip what is left of its oil into yours, and do not look at who was holding it. <b>2 oil.</b>';
    } else {
        $lines[] = MCC_UNDER_NOTHING_LINES[random_int(0, count(MCC_UNDER_NOTHING_LINES) - 1)];
    }
    return play_outcome($tone, $title, implode(' ', $lines), $gain);
}

/** What is in a lost bag: a relic by name, or the money. */
function under_lost_words(array $b): string
{
    return $b['relic'] !== '' ? relic_name($b['relic']) : money_formatter((int)$b['money']);
}

/** A lost bag: canvas, a buckle, a label, and what is showing at the top of it. */
function under_bag_svg(string $relic, int $size): string
{
    $in = $relic !== '' ? "<g transform='translate(34 2) scale(.82)'>" . preg_replace('/^<svg[^>]*>|<\/svg>$/', '', relic_svg($relic, 64)) . '</g>'
        : "<path d='M38 40l8-26 30 6-6 24z' fill='#427C60'/><path d='M52 42l2-28 30 2-4 28z' fill='#5C9A7C'/><path d='M62 24h12v10H62z' fill='#EADFC4'/>";
    return "<svg class='satchel' viewBox='0 0 120 120' width='{$size}' height='{$size}' aria-hidden='true'><path d='M24 52Q10 12 60 12t36 40' fill='none' stroke='#5A3B22' stroke-width='6'/>{$in}<path d='M14 48h92l6 62q-52 10-104 0z' fill='#6B5A3C'/><path d='M14 48h92l3 26q-49 14-98 0z' fill='#83704C'/><path d='M54 66h12v24H54z' fill='#5A3B22'/><path d='M52 78h16v12H52z' fill='none' stroke='#DDAE42' stroke-width='3'/><path d='M20 100l14 3M88 104l12-3' stroke='#4B3F2A' stroke-width='3'/><path d='M80 58l26-4 4 20-26 4z' fill='#EADFC4'/><path d='M86 63l15-2M87 69l11-2' stroke='#6B5A3C' stroke-width='2'/></svg>";
}

/** "$1,200 and 2 relics", or '' for an empty bag. */
function under_bag_words(array $bag): string
{
    $n = count($bag['relics']);
    return implode(' and ', array_filter([$bag['money'] > 0 ? money_formatter($bag['money']) : '', $n > 0 ? "{$n} " . ($n === 1 ? 'relic' : 'relics') : '']));
}

/** The mouth of a way on, seen by lamplight. */
function under_mouth(string $kind): string
{
    $wall = '';
    for ($y = 0; $y < 8; $y++) {
        for ($x = ($y % 2) * -14; $x < 220; $x += 29) {
            $wall .= "M{$x} " . ($y * 15) . 'h27v13h-27z';
        }
    }
    $hole = match ($kind) {
        'door' => "<path d='M74 120V24h72v96z' fill='#4A3626'/><path d='M80 120V30h42v90z' fill='#08080A'/><path d='M122 30l20 8v76l-20 6z' fill='#6B4C31'/><path d='M126 52l12 3M126 84l12 1' stroke='#2B1E14' stroke-width='3'/>",
        'stairs' => "<path d='M64 120V34q46-34 92 0v86z' fill='#08080A'/><path d='M68 120v-10h84v10zM76 106v-8h68v8zM84 94v-7h52v7zM91 83v-5h38v5zM97 74v-4h26v4z' fill='#5B554A'/>",
        'pipe' => "<circle cx='110' cy='70' r='50' fill='#5B6165'/><circle cx='110' cy='70' r='42' fill='#08080A'/><path d='M74 92q36 16 72 0-10 20-36 20t-36-20z' fill='#22343A'/><path d='M68 48l-8-5M152 48l8-5M60 80h-9M160 80h9' stroke='#8D969B' stroke-width='4'/>",
        'rail' => "<path d='M34 120V62q76-88 152 0v58z' fill='#5B554A'/><path d='M42 120V66q68-78 136 0v54z' fill='#08080A'/><path d='M86 120l18-46M134 120l-18-46' stroke='#8D969B' stroke-width='3'/><path d='M80 114h60M88 102h44M94 92h32M99 83h22' stroke='#4A3626' stroke-width='4'/>",
        'crawl' => "<path d='M48 120l10-38 26-14 34 4 30-6 24 22 6 32z' fill='#3B3630'/><path d='M60 120l8-30 22-12 28 4 26-5 18 18 4 25z' fill='#08080A'/><path d='M44 120l14-10 10 10zM150 120l12-14 16 14z' fill='#5B554A'/>",
        default => "<path d='M58 120V58q52-62 104 0v62z' fill='#6A5A48'/><path d='M68 120V62q42-48 84 0v58z' fill='#08080A'/><path d='M110 13v17M84 20l6 14M136 20l-6 14' stroke='#2A2520' stroke-width='2'/>",
    };
    return "<svg class='mouth' viewBox='0 0 220 120' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0h220v120H0z' fill='#1B1815'/><path d='{$wall}' fill='#3A322A'/>{$hole}</svg>";
}

/** The four tools and the can, drawn small. */
function under_tool_svg(string $k): string
{
    $d = [
        'mask' => "<path d='M12 14q12-10 24 0l2 14q-4 10-14 10T10 28z' fill='#4C5A52'/><circle cx='18' cy='21' r='5' fill='#C9D6CE'/><circle cx='30' cy='21' r='5' fill='#C9D6CE'/><path d='M18 32h12v11H18z' fill='#8D969B'/><path d='M20 35h8M20 39h8' stroke='#2B2B30' stroke-width='1.5'/>",
        'rope' => "<circle cx='22' cy='28' r='14' fill='none' stroke='#C9A66B' stroke-width='4'/><circle cx='22' cy='28' r='8' fill='none' stroke='#9A7B47' stroke-width='4'/><path d='M34 22L40 8M40 8q7 1 4 8M40 8q-7-1-7 6' stroke='#A3ACB2' stroke-width='3' fill='none'/>",
        'boots' => "<path d='M9 6h12v24l6 6v6H9z' fill='#54606B'/><path d='M25 6h12v24l7 6v6H28v-8z' fill='#6B7985'/><path d='M9 39h18v3H9zM28 39h16v3H28z' fill='#23282D'/>",
        'gin' => "<path d='M20 4h8v9l5 6v23H15V19l5-6z' fill='#6FA08B'/><path d='M15 23h18v12H15z' fill='#EADFC4'/><path d='M18 27h12M18 31h8' stroke='#2B2B30' stroke-width='1.6'/><path d='M20 4h8v4h-8z' fill='#B5483F'/>",
        'can' => "<path d='M8 16h28v27H8z' fill='#B5483F'/><path d='M12 16V9h14v7M34 16l9-9' fill='none' stroke='#A3ACB2' stroke-width='3'/><path d='M14 24h16v10H14z' fill='#EADFC4'/><path d='M17 29h10' stroke='#2B2B30' stroke-width='2'/>",
    ][$k];
    return "<svg viewBox='0 0 48 48' width='48' height='48' aria-hidden='true'>{$d}</svg>";
}

$r = under_row($userid);
$left = under_left($r);
$city = (int)$ir['location'];
echo "<h3>The Underground</h3>{$said}";

if ($r !== null && $r['live'] === 1) {
    $token = request_csrf_code('under');
    if ($r['city'] !== $city) {
        echo '<p>You left a lamp burning under <b>' . e(city_name($r['city'])) . '</b>, and you are not there. Go back for it, or let it go.</p>'
            . play_form('under.php', 'under', "<button class='danger'>Give up that trip and what is in the bag</button>", ['do' => 'abandon', 'step' => $r['step']], '', $token);
        $h->endpage();
        exit;
    }
    $need = under_way_out($r['depth']);
    $next = $r['depth'] + 1;
    $short = max(0, $need - $r['oil']);
    $energy = (int)$db->value('SELECT `energy` FROM `users` WHERE `userid` = ?', [$userid]);
    $hurt = under_hurt($next);
    // the shaft: every level there is, and what happened on the ones you have seen
    $shaft = '';
    for ($d = 1; $d <= MCC_UNDER_BOTTOM; $d++) {
        $t = $r['trail'][$d - 1] ?? null;
        $what = '';
        $words = $d === MCC_UNDER_BOTTOM ? 'the bottom' : '';
        if ($t !== null) {
            [$icon, $words] = $t[0] !== '' && $t[1] === 0 ? ['cross', MCC_UNDER_DANGERS[$t[0]][0]] : ['none' => ['', 'nothing'], 'scrap' => ['bank', 'scrap'], 'relic' => ['gem', 'a relic'], 'oil' => ['bolt', 'oil'], 'bag' => ['bag', 'a lost bag']][$t[2]];
            $what = $icon === '' ? '&ndash;' : ui_icon($icon, 14);
        }
        $shaft .= "<li class='" . ($t !== null ? 'seen' . ($t[0] !== '' && $t[1] === 0 ? ' hurt' : '') : '') . ($d === $r['depth'] ? ' here' : '') . "'" . ($d === $r['depth'] ? " aria-current='step'" : '') . "><b>{$d}</b><i>{$what}</i><span>{$words}</span></li>";
    }
    $oil = '';
    for ($i = 1; $i <= max($r['oil'], $need); $i++) {
        $oil .= "<i class='" . ($i > $r['oil'] ? 'gone' : ($i <= $need ? 'home' : 'spare')) . "'></i>";
    }
    $knocks = '';
    for ($i = 1; $i <= MCC_UNDER_KNOCKS; $i++) {
        $knocks .= '<i' . ($i <= $r['knocks'] ? " class='on'" : '') . '></i>';
    }
    $kit = $r['kit'] ? implode(', ', array_map(fn ($k) => MCC_UNDER_TOOLS[$k][0], $r['kit'])) : 'Nothing left';
    echo "<div class='down'><ol class='shaft' aria-label='Levels'>{$shaft}</ol><div class='chamber'>
<dl class='gear'><div class='g-oil'><dt>Oil " . ($need > 0 ? "<small>the walk out burns {$need}</small>" : '') . "</dt><dd><b>{$r['oil']}</b><span class='drops' aria-hidden='true'>{$oil}</span></dd></div>
<div><dt>Knocks <small>" . MCC_UNDER_KNOCKS . " and you are out</small></dt><dd><b>{$r['knocks']}</b><span class='knocks' aria-hidden='true'>{$knocks}</span></dd></div>
<div class='g-kit'><dt>In your pockets</dt><dd>{$kit}</dd></div></dl>";
    if ($r['ways']) {
        $level = $r['depth'] === 0 ? 'At the foot of the ladder' : "Level {$r['depth']}";
        $wall = '';
        foreach (chalk_read($r['city'], $r['depth']) as $c) {
            $wall .= '<li><q>' . MCC_CHALK[$c['mark']] . "</q> <a href='viewuser.php?u={$c['userid']}'>" . e($c['username']) . '</a>' . ((int)$c['at'] > 0 ? '<small>, ' . notify_ago((int)$c['at']) . '</small>' : '') . '</li>';
        }
        echo "<h4>{$level}: " . (count($r['ways']) === 2 ? 'two' : 'three') . " ways on</h4><p class='quiet'>Something nasty on the next level costs " . $hurt . ($hurt === 1 ? ' knock' : ' knocks') . ", unless you have the tool for it.</p>" . ($wall !== '' ? "<ul class='chalked' aria-label='Chalked on the wall'>{$wall}</ul>" : '') . "<div class='ways w" . count($r['ways']) . "'>";
        foreach ($r['ways'] as $i => $w) {
            [$pic, $name] = ($w['long'] ? MCC_UNDER_LONG_WAYS : MCC_UNDER_WAYS)[$w['look']];
            $senses = '';
            foreach (MCC_UNDER_SENSES as $sense => [$label]) {
                $senses .= "<span class='sense'><em>{$label}</em> " . ($sense === $w['miss'] && $r['heard'] === 0 ? "<i>You cannot tell</i>" : MCC_UNDER_WORDS[$w['signs'][$sense][0]][1][$w['signs'][$sense][1]]) . '</span>';
            }
            $burn = $w['long'] ? 2 : 1;
            $cannot = $r['oil'] < $burn;
            echo play_form('under.php', 'under', "<button class='way' id='way{$i}'" . ($cannot ? ' disabled' : '') . '>' . under_mouth($pic) . "<span class='way-in'><b>{$name}</b>{$senses}<span class='cost'>" . ($cannot ? 'Not enough oil' : under_energy($next) . " energy, {$burn} oil") . '</span></span></button>',
                ['do' => 'go', 'way' => $i, 'step' => $r['step']], '', $token);
        }
        echo '</div>';
        $free = $r['heard'] === 0 && school_listens((int)$userid) > 0 && perk_used_today((int)$userid, 'school_listen') < school_listens((int)$userid);
        if ($r['heard'] === 0 && ($r['oil'] > 0 || $free)) {
            echo play_form('under.php', 'under', "<button class='ghost' id='listen'>" . ui_icon('sound', 18) . 'Hold still and listen: ' . ($free ? 'no oil, you know these walls' : '1 oil') . '</button><small>Tells you the missing sign for every way here.</small>', ['do' => 'listen', 'step' => $r['step']], 'listen', $token);
        }
        if ($energy < under_energy($next)) {
            echo "<p class='warn'>" . ui_icon('alert', 18) . " You have {$energy} energy and the next step takes " . under_energy($next) . '. The tunnels will wait. The lamp only burns when you move.</p>';
        }
    } else {
        echo '<h4>The bottom</h4><p>There is no further down than this. People have looked.</p>';
    }
    $bag = under_bag_words($r['bag']);
    $pics = '';
    foreach ($r['bag']['relics'] as $k) {
        $pics .= "<span title='" . relic_name($k) . "'>" . relic_svg($k, 40) . '</span>';
    }
    $lost = $r['bag']['lost'] ?? null;
    echo "<section class='bag'><div><h4>The bag</h4><p>" . ($bag === '' ? 'Empty so far.' : "{$bag}. Yours if you walk out.") . '</p>' . ($pics !== '' ? "<div class='bag-in'>{$pics}</div>" : '')
        . ($lost ? "<div class='lost-find'>" . under_bag_svg($lost['relic'], 64) . '<p>And <b>' . e($lost['name']) . '&#039;s bag</b>, with ' . under_lost_words($lost) . ' in it.</p></div>' : '') . '</div>'
        . play_form('under.php', 'under', "<button class='big" . ($short > 0 || !$r['ways'] ? '' : ' ghost') . "' id='leave'>Turn back</button><small>" . ($short > 0 ? "<b>You are {$short} oil short.</b> That is {$short} " . ($short === 1 ? 'thing' : 'things') . " dropped in the dark and {$short} " . ($short === 1 ? 'knock' : 'knocks') . ($r['knocks'] + $short >= MCC_UNDER_KNOCKS ? ', and you will not make it.' : '.')
            : ($need === 0 ? 'The ladder is right behind you.' : "Burns {$need} of your {$r['oil']} oil.")) . '</small>', ['do' => 'leave', 'step' => $r['step']], 'leave', $token) . '</section>';
    if ($r['depth'] > 0) {
        $marks = '';
        foreach (MCC_CHALK as $k => $says) {
            $marks .= "<option value='{$k}'>{$says}</option>";
        }
        echo play_form('under.php', 'under', "<label for='mark'>Chalk something on this wall</label><select name='mark' id='mark'>{$marks}</select><button class='ghost' id='chalk'>Write it</button><small>Whoever comes through level {$r['depth']} this week sees it, with your name.</small>", ['do' => 'chalk', 'step' => $r['step']], 'chalk', $token);
    }
    // the field guide: the real odds at the next level, from the table that places the dangers
    if ($r['ways']) {
        echo "<details id='guide' class='guide'><summary>Field guide: what a sign is worth on level {$next}</summary><p class='quiet'>Each line is the chance of what is there, given that sign and nothing else. Two signs that agree are worth a good deal more than one. Old paper also turns up where relics are.</p>";
        foreach (MCC_UNDER_SENSES as $sense => [$label]) {
            echo "<h5>{$label}</h5><table class='table'><tr><th>Sign</th><th>Clear</th>" . implode('', array_map(fn ($d) => "<th>{$d[0]}</th>", MCC_UNDER_DANGERS)) . '</tr>';
            foreach (array_keys(MCC_UNDER_SIGNS[$sense]) as $sign) {
                $odds = under_reading($sense, $sign, $next, $r['trouble']);
                echo '<tr><td>' . MCC_UNDER_WORDS[$sign][0] . '</td>' . implode('', array_map(fn ($v) => '<td' . ($v === max($odds) ? " class='top'" : '') . ">{$v}%</td>", $odds)) . '</tr>';
            }
            echo '</table>';
        }
        echo '</details>';
    }
    echo '</div></div>';
    $h->endpage();
    exit;
}

// at the grating
$L = under_pay_level((int)$ir['level']);
$trouble = under_trouble($city);
$money = (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid]);
$token = request_csrf_code('under');
$book = lost_book($userid, $city);
$bag = $carried ? null : lost_held($userid);
$held = '';
if ($bag !== null) {
    $who = $bag['username'] === null ? 'somebody who has left town' : "<a href='viewuser.php?u={$bag['owner']}'>" . e($bag['username']) . '</a>';
    $local = (int)$bag['user_level'] === 0;
    $share = lost_share($bag);
    $what = under_lost_words(['relic' => $bag['relic'], 'money' => $bag['cut']]);
    $held = "<section class='held' id='held'>" . under_bag_svg($bag['relic'], 132) . "<div><h4>This is not your bag</h4><p>It is {$who}&#039;s. In it: {$what}. The man at the grating can read, and he is waiting.</p><div class='held-do'>"
        . ($bag['username'] === null ? '' : play_form('under.php', 'under', "<button id='give-back'>Hand it back</button><small>" . ($bag['relic'] !== '' ? 'They get the relic. The museum pays you ' . money_formatter($share) : 'They get ' . money_formatter((int)$bag['cut'] - $share) . '. You get ' . money_formatter($share)) . '.</small>', ['do' => 'back', 'bag' => $bag['id']], '', $token))
        . play_form('under.php', 'under', "<button class='ghost' id='keep'>Keep it</button><small>" . "You get {$what}. " . ($bag['username'] === null ? 'Nobody will mind.' : ($local ? 'They will wonder.' : 'They will be told who has it.')) . '</small>', ['do' => 'keep', 'bag' => $bag['id']], '', $token) . '</div></div></section>';
}
echo "<p class='lede'>There are tunnels under " . e(city_name($city)) . ' that are on no map. You keep what you find, if you can find the way back.</p>';
echo "<div class='top'><div class='cut' aria-hidden='true'><svg viewBox='0 0 300 420' preserveAspectRatio='xMidYMin slice'><path d='M0 0h300v420H0z' fill='#1B1815'/><path d='M0 0h300v46H0z' fill='#0E0E11'/><path d='M0 46h300v10H0z' fill='#6A6358'/>
<path d='M18 46V20h36v26zM62 46V8h44v38zM196 46V14h40v32zM244 46V24h48v22z' fill='#26262B'/><path d='M70 16h6v7h-6zM88 28h6v7h-6zM204 22h6v7h-6zM222 32h6v6h-6zM28 30h6v6h-6zM256 32h6v5h-6z' fill='#DDAE42'/>
<path d='M134 46h32v60h-32z' fill='#08080A'/><path d='M138 52v54M162 52v54M138 60h24M138 70h24M138 80h24M138 90h24M138 100h24' stroke='#8F6A26' stroke-width='3'/>
<path d='M60 106h180v44H60z' fill='#08080A'/><path d='M40 150h46v60H40z' fill='#08080A'/><path d='M40 200h150v36H40z' fill='#08080A'/><path d='M216 150h30v110h-30z' fill='#08080A'/><path d='M110 254h136v40H110z' fill='#08080A'/><path d='M150 232h26v26h-26z' fill='#08080A'/><path d='M96 290h40v70H96z' fill='#08080A'/><path d='M30 350h200v44H30z' fill='#08080A'/>
<path d='M40 224q18 7 36 0t36 0 36 0 42 0v12H40z' fill='#2E4E63'/><path d='M66 150l8-14 10 6 12-10 10 18z' fill='#4A4137'/><path d='M120 294l30-6M160 294l34-8' stroke='#7A4B2C' stroke-width='5'/><circle cx='200' cy='372' r='3' fill='#DDAE42'/><circle cx='212' cy='372' r='3' fill='#DDAE42'/><path d='M190 394q2-16 16-16t18 16z' fill='#26262B'/>
<circle cx='150' cy='128' r='22' fill='#DDAE42' opacity='.28'/><path d='M147 120h7v10h-7zM148 117h5' fill='#F2CF6B' stroke='#8F6A26' stroke-width='1.5'/>
<g fill='#A39E92' font-family='Big Shoulders,sans-serif' font-weight='700' font-size='15'><text x='268' y='134'>1</text><text x='268' y='224'>4</text><text x='268' y='280'>7</text><text x='268' y='378'>12</text></g></svg></div>
<div class='pack'>{$held}<section class='trouble'>" . ui_icon('megaphone', 20) . '<p><b>Today: ' . strtolower(MCC_UNDER_DANGERS[$trouble][0]) . '.</b> ' . MCC_UNDER_DANGERS[$trouble][1] . ' Better finds than usual are sitting behind it.</p></section>';
if ($held !== '') {
    echo "<p class='quiet'>He wants an answer before you go down again.</p>";
} elseif ($carried) {
    echo "<p>The grating is locked and you are flat on your back. <a href='hospital.php'>The ward</a></p>";
} elseif ($left < 1) {
    echo "<p class='done'>You have been down " . MCC_UNDER_TRIPS . " times today, and your lungs would like the evening off. The trouble changes at midnight, and so does the count.</p><p><a class='btn' href='museum.php'>See what the museum wants</a></p>";
} else {
    $rows = '';
    foreach (MCC_UNDER_TOOLS as $k => [$name, $answers, $price, $line]) {
        $rows .= "<label class='tool'><input type='checkbox' name='take_{$k}' value='1' data-price='" . ($price * $L) . "' data-tool='1' />" . under_tool_svg($k) . "<span><b>{$name}</b><small>{$line}</small></span><em>" . money_formatter($price * $L) . '</em></label>';
    }
    $rows .= "<label class='tool can'><input type='checkbox' name='can' value='1' data-price='" . (MCC_UNDER_CAN_PRICE * $L) . "' />" . under_tool_svg('can') . '<span><b>Spare can of oil</b><small>' . MCC_UNDER_CAN . ' more oil on top of the ' . MCC_UNDER_OIL . ' in the lamp. Does not take a pocket.</small></span><em>' . money_formatter(MCC_UNDER_CAN_PRICE * $L) . '</em></label>';
    echo '<h4>Two pockets. Pick what goes in them</h4>'
        . play_form('under.php', 'under', "<fieldset class='tools' data-pockets='" . MCC_UNDER_POCKETS . "'><legend class='sr'>Tools</legend>{$rows}</fieldset><div class='go'><button class='big' id='enter' data-fee='" . (MCC_UNDER_FEE * $L) . "'>Go down</button><p><b data-total>" . money_formatter(MCC_UNDER_FEE * $L) . '</b> for the lamp and the man with the key<span data-extra hidden>, and what you have picked</span>.<br /><small>' . "{$left} " . ($left === 1 ? 'trip' : 'trips') . ' left today. You have ' . money_formatter($money) . '.</small></p></div>', ['do' => 'enter'], 'enter', $token);
}
echo '</div></div>';
$rows = '';
foreach ($book['mine'] as $b) {
    $in = $b['relic'] !== '' ? relic_name($b['relic']) : money_formatter((int)$b[in_array($b['state'], ['back', 'kept'], true) ? 'cut' : 'money']);
    $finder = $b['username'] === null ? 'somebody who has left town' : "<a href='viewuser.php?u={$b['finder']}'>" . e($b['username']) . '</a>';
    $stale = (int)$b['at'] <= time() - MCC_LOST_DAYS * 86400;
    [$mark, $says] = match ($b['state']) {
        'back' => ['good', "{$finder} brought it back."],
        'kept' => ['bad', "{$finder} found it, and kept it."],
        'lying' => $stale ? ['', 'Nobody came. The water has it.'] : ['gold', 'Still there, as far as anybody knows.'],
        default => ['gold', 'Somebody has picked it up. Nobody is saying who.'],
    };
    $rows .= '<li>' . under_bag_svg($b['relic'], 52) . "<p><b>{$in}</b><small>" . e(city_name((int)$b['city'])) . ", level {$b['depth']}, " . notify_ago((int)$b['at']) . "</small></p><p class='fate'><span class='tag {$mark}'>" . (['back' => 'Back', 'kept' => 'Gone', 'lying' => $stale ? 'Gone' : 'Lying there'][$b['state']] ?? 'Picked up') . "</span> {$says}</p>"
        . ($b['state'] === 'back' && (int)$b['thanked'] === 0 && $b['username'] !== null ? play_form('under.php', 'under', "<button class='ghost' id='thank-{$b['id']}'>Say thank you</button>", ['do' => 'thank', 'bag' => $b['id']], '', $token) : '') . '</li>';
}
echo "<section class='lost' id='lost'><h4>Lost bags</h4><p>" . ($book['here'] === 0 ? 'Nobody else&#039;s bag is lying under ' . e(city_name($city)) . ' just now, as far as the man at the grating knows.' : ($book['here'] === 1 ? 'Somebody else&#039;s bag is' : number_format($book['here']) . ' bags that are not yours are') . ' lying under ' . e(city_name($city)) . ' with a name inside.')
    . ' Lose yours and it stays where you fell for ' . MCC_LOST_DAYS . ' days. Come across one and you may keep it, or hand it in.' . ($book['back'] > 0 ? " You have handed in <b>{$book['back']}</b>." : '') . '</p>' . ($rows !== '' ? "<ul class='mine'>{$rows}</ul>" : '') . '</section>';
$sets = array_map(fn ($s) => MCC_RELIC_SETS[$s][0], under_city_sets($city));
echo "<div class='about'><section><h4>How it goes</h4><ol class='how'><li>Each level offers two or three ways on, with two signs for each: what you hear, what you smell, what moves the flame. They are honest, and they are not promises.</li>
<li>A step burns 1 oil, a long way 2. The walk out burns one for every two levels. Run short and you do the rest in the dark, dropping things.</li>
<li>Trouble gives you knocks: 1 on the first three levels, 2 from level 4, 3 from level 8. " . MCC_UNDER_KNOCKS . ' and you are carried out, without the bag.</li><li>One find a day at most can be somebody&#039;s lost bag, in place of what would have been there, and worth no more. Never one lost by somebody you live with.</li><li>The right tool gets you past trouble once, and places with trouble in them hold more.</li></ol></section>
<section><h4>Under this city</h4><p>The best place to look for ' . ($sets ? '<b>' . implode('</b>, <b>', $sets) . '</b>' : 'nothing in particular') . ". <a href='museum.php'>The museum</a> has the rest of the list.</p>" . ($r !== null && $r['best'] > 0
    ? "<dl class='facts'><div><dt>Deepest level</dt><dd>{$r['best']}</dd></div><div><dt>Walked out</dt><dd>" . number_format($r['out']) . '</dd></div><div><dt>Carried out</dt><dd>' . number_format($r['lost']) . '</dd></div></dl>' : '') . '</section></div>';
$h->endpage();
