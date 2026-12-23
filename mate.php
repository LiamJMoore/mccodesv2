<?php
declare(strict_types=1);

/**
 * A machine of your own (LMCodes): pick a case, a colour, a temper and a name, and ask it things.
 *
 * It answers out of the player's own figures and the guide, by rules (engine/mate/). It never does anything for them. Three forms: 'keep' makes it or changes
 * it, 'say' asks it something, 'forget' burns what it was told. mate.php?q= only fills the box in: a link cannot make anybody say anything.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
require_once 'engine/mate/art.php';

$said = '';
$why  = '';
$told = null;
$mate = mate_of($userid);
$open = in_choice('do', ['change'], '', $_GET) === 'change';
$do   = $_SERVER['REQUEST_METHOD'] === 'POST' ? in_choice('do', ['keep', 'say', 'forget'], '', $_POST) : '';
if ($do !== '') {
    $typed = text_clean(in_str('q', 1200, '', $_POST));
    if (!verify_csrf_code('mate', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
        $keep = $typed;                                                                  // what they typed is not thrown away
    } elseif ($do === 'keep') {
        $new = $mate === null;
        $why = mate_keep($userid, in_str('name', 60, '', $_POST), in_str('temper', 12, '', $_POST), in_str('shell', 12, '', $_POST), in_str('colour', 12, '', $_POST));
        $open = $why !== '';
        $mate = mate_of($userid);
        $said = $why !== '' ? play_outcome('info', 'Not yet', e($why)) : ($new ? '' : play_outcome('win', 'Changed', 'It knows what it knew. It is only different about it.'));
    } elseif ($mate !== null && $do === 'say') {
        $why  = (string)mate_ask($ir, $mate, $typed, null, $told);
        $said = $why !== '' ? play_outcome('info', 'It did not catch that', e($why)) : '';
        $keep = $why !== '' ? $typed : '';
    } elseif ($mate !== null && $do === 'forget') {
        if (in_str('sure', 3, '', $_POST) === 'yes') {
            mate_forget($userid);
            $told = null;
            $said = play_outcome('win', 'Burned', 'Everything you said to it and everything it kept. It is looking at you as if you had just walked in.');
            $mate = mate_of($userid);
        } else {
            $said = play_outcome('info', 'Nothing was burned', 'Tick the box first. There is no getting it back.');
        }
        $open = true;
    }
}
$token = request_csrf_code('mate');

/** The choices: case, colour, temper, name. The same for making one and for changing it. */
function mate_choices(?array $m, string $token, string $name): string
{
    require_once 'engine/mate/say.php';
    $is = fn (string $k, string $default): string => in_str($k, 12, '', $_POST) ?: ($m[$k] ?? $default);
    $on = ['shell' => $is('shell', 'wireless'), 'colour' => $is('colour', 'walnut'), 'temper' => $is('temper', 'nan')];
    $pick = fn (string $kind, string $key, string $in): string => "<label class='mt-{$kind}'><input type='radio' name='{$kind}' value='{$key}'" . ($on[$kind] === $key ? ' checked' : '') . " /><span>{$in}</span></label>";
    $out = "<fieldset class='mt-cases'><legend>The case</legend>";
    foreach (MCC_MATE_SHELLS as $k => $n) {
        $out .= $pick('shell', $k, mate_draw($k, ['wireless' => 'calm', 'tin' => 'pleased', 'telly' => 'thinking', 'kettle' => 'cross', 'meter' => 'sorry', 'toaster' => 'smug'][$k]) . "<b>{$n}</b>");
    }
    $out .= "</fieldset><fieldset class='mt-paints'><legend>The colour</legend>";
    foreach (MCC_MATE_COLOURS as $k => [$n, $hex]) {
        $out .= $pick('colour', $k, "<i style='background:{$hex}'></i>{$n}");
    }
    $out .= "</fieldset><fieldset class='mt-tempers'><legend>The temper</legend>";
    foreach (MCC_MATE_TEMPERS as $k => $n) {
        $w = mate_words_of($k);
        $out .= $pick('temper', $k, "<b>{$n}</b><q>" . e($w['try']) . '</q><small>' . e($w['says']) . '</small>');
    }
    return play_form('mate.php', 'mate', $out . "</fieldset><div class='mt-name'><label for='mt-name'>And a name</label><input type='text' id='mt-name' name='name' maxlength='19' required autocomplete='off' value='" . e($name) . "' /><button type='submit' class='big'>" . ($m === null ? 'Switch it on' : 'Change it') . '</button></div>', ['do' => 'keep'], 'mt-make', $token);
}

$names = ['Rita', 'Mr Pym', 'Gladys', 'Sprocket', 'Uncle Ferris', 'Doreen', 'Clank', 'Mavis', 'The Colonel', 'Biscuit'];
if ($mate === null) {
    // the colour they pick is on all six at once: css/page/mate.css does that from the button that is down
    echo "<div class='mt-new'><header><h3>A machine of your own</h3><p>There is a shelf at the back of the pawnbroker's with six old machines on it, and nobody has asked for them in years. They are free. Take one home and it will tell you what you can afford, why you lost, who robbed you and what you have forgotten. It will also tell you what it thinks.</p></header>{$said}"
        . mate_choices(null, $token, in_str('name', 60, '', $_POST) ?: $names[$userid % count($names)])
        . "<p class='mt-note'>It is a machine and it says so. It works from your own figures and the guide, by rules. What you type to it stays in the game and no other player sees it. It never does anything for you and never spends anything.</p></div>";
    $h->endpage();
    return;
}

require_once 'engine/mate/say.php';
$now   = time();
$name  = e((string)$mate['name']);
$log   = mate_said($userid, 14);
$told ??= mate_told($userid);
$fresh = $log !== [] && $now - (int)$log[0]['at'] < 1800;                                 // still in the middle of it
$words = mate_words_of((string)$mate['temper']);
$again = [];
$text  = '';
$doors = [];
$mood  = 'calm';
if ($fresh) {
    $last  = $log[0];
    $go    = json_decode((string)$last['go'], true) ?: [];
    $doors = $go['go'] ?? [];
    $again = $go['then'] ?? [];
    $text  = (string)$last['a'];
    $mood  = (string)$last['mood'];
} else {
    // the first words of a visit: a greeting, and what it noticed
    $today = mate_today($ir, $mate, $now);
    $used  = json_decode((string)$mate['used'], true) ?: [];
    $used['hello'] = (int)($used['hello'] ?? 0) + (int)$mate['days'];
    $first = (int)$mate['asks'] === 0;                                                   // the very first words it ever says
    $text  = '<q>' . ($first ? e($words['try']) : mate_line((string)$mate['temper'], 'hello', $userid, $used, mate_called($told) ?: e($words['you']))) . '</q> ' . ($first ? "I am {$name}. I have been reading your papers. " : '') . $today['html'] . ($first ? ' Ask me anything about the city or yourself. Spell it how you like.' : '');
    $doors = $today['go'] !== null ? [$today['go']] : [];
    $mood  = 'pleased';
}
$asks  = mate_asks();
if ($again === []) {
    $often = array_keys(array_filter(mate_often($mate), fn (int $n): bool => $n > 1));
    $again = array_slice(array_values(array_unique([...array_filter($often, fn (string $k): bool => isset($asks[$k])), 'now', 'missing', 'canbuy', 'who', 'you'])), 0, 5);
}
$ctx   = json_decode((string)$mate['ctx'], true) ?: [];
$chips = '';
foreach ($again as $k) {
    $q = mate_offer((string)$k, $fresh ? $ctx : []);
    $chips .= $q === '' ? '' : "<button type='submit' name='q' value='" . e($q) . "'>" . e($q) . '</button>';
}
$links = '';
foreach ($doors as $i => $d) {
    $links .= "<a class='btn" . ($i > 0 ? ' ghost' : '') . "' href='" . e((string)$d[0]) . "'>" . e((string)$d[1]) . '</a>';
}
$stage = mate_stage($mate);
$more  = [3, 10, 30, 100][$stage] ?? 0;
echo "<div class='mt' style='" . mate_vars((string)$mate['colour']) . "'>{$said}<section class='mt-stage'><div class='mt-who'>" . mate_draw((string)$mate['shell'], $mood, '', "{$mate['name']}, looking " . ['calm' => 'at you', 'pleased' => 'pleased', 'cross' => 'cross', 'thinking' => 'thoughtful', 'sorry' => 'sorry', 'smug' => 'smug'][$mood === '' || !in_array($mood, ['calm', 'pleased', 'cross', 'thinking', 'sorry', 'smug'], true) ? 'calm' : $mood])
    . "<h3>{$name}</h3><p>" . MCC_MATE_TEMPERS[$mate['temper']] . '. ' . ['You have only just met.', 'Getting used to you.', 'Knows you.', 'Knows you well.', 'Would know your step anywhere.'][$stage] . "</p></div>"
    . "<div class='mt-talk'>" . ($fresh && (string)$log[0]['q'] !== '' ? "<p class='mt-you'><span class='sr'>You said: </span>" . text_show((string)$log[0]['q']) . '</p>' : '') . "<div class='mt-says' id='mt-says'><p>{$text}</p>" . ($links !== '' ? "<div class='mt-go'>{$links}</div>" : '') . '</div>'
    . play_form('mate.php', 'mate', "<label for='mt-q'>Say something to {$name}</label><div><input type='text' id='mt-q' name='q' maxlength='" . MCC_MATE_SAYS . "' required autocomplete='off' enterkeyhint='send' value='" . text_show($keep ?? text_clean(in_str('q', 300, '', $_GET))) . "' /><button type='submit'>Ask</button></div>", ['do' => 'say'], 'mt-ask', $token)
    . ($chips !== '' ? play_form('mate.php', 'mate', $chips, ['do' => 'say'], 'mt-chips', $token) : '') . '</div></section>';
$past = array_slice($log, $fresh ? 1 : 0);
if ($past !== []) {
    $li = fn (array $l): string => '<li>' . ((string)$l['q'] !== '' ? '<b>' . text_show((string)$l['q']) . '</b>' : '') . "<p>{$l['a']}</p></li>";
    echo "<section class='mt-past'><h4>Earlier</h4><ol>" . implode('', array_map($li, array_slice($past, 0, 4))) . '</ol>' . (count($past) > 4 ? "<details><summary>Further back</summary><ol>" . implode('', array_map($li, array_slice($past, 4))) . '</ol></details>' : '') . '</section>';
}
echo "<details class='mt-change' id='change'" . ($open ? ' open' : '') . "><summary>Its name and temper</summary>" . mate_choices($mate, $token, in_str('name', 60, '') !== '' ? in_str('name', 60, '') : (string)$mate['name'])
    . "<div class='mt-forget' id='forget'><h4>Forget it all</h4><p>It keeps the last " . MCC_MATE_KEEP . ' things you said' . ($told !== [] ? ' and ' . count($told) . ' thing' . (count($told) === 1 ? '' : 's') . ' you told it to remember' : '') . '. This burns the lot, and it has to get to know you again from the first day.</p>'
    . play_form('mate.php', 'mate', "<label><input type='checkbox' name='sure' value='yes' /> I am sure</label><button type='submit' class='ghost'>Burn it</button>", ['do' => 'forget'], '', $token) . '</div></details>'
    . "<p class='mt-note'>{$name} is a machine: rules, your own figures and the guide. What you type stays in the game and no other player sees it. It never does anything for you." . ($more > 0 ? " There is more of its story once you have talked on {$more} different days, and so far it is " . (int)$mate['days'] . '.' : '') . '</p></div>';
$h->endpage();
