<?php
declare(strict_types=1);
/**
 * LMCodes: Perpetua Grist's. Four sides to it: the bench (your pieces, one of them on the baize), who you are in them, the
 * legends, and the wall at home, which other players can look at too (arms.php?wall=ID). The rules are in engine/mods/Arms.php
 * and engine/mods/Legends.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$me = (int)$userid;
$tab = in_choice('tab', ['bench', 'people', 'legends', 'wall'], 'bench', $_GET);
$open = in_int('piece', 0, $_GET);
$visit = in_int('wall', 0, $_GET);
$staff = is_staff() && check_access('manage_users');
$said = '';

if (isset($_POST['do'])) {
    $id = in_int('piece', 0, $_POST);
    $open = $id > 0 ? $id : $open;
    $do = in_str('do', 12, '', $_POST);
    $no = fn (?string $why): string => play_outcome('info', 'Nothing done', e((string)$why));
    $paid = 0;
    if (!verify_csrf_code('arms', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'paper') {
        $got = null;
        $why = arms_paper($me, in_int('item', 0, $_POST), in_choice('from', ['bag', ...MCC_ARMS_SLOTS], 'bag', $_POST), $got);
        if ($why === null) {
            $open = (int)$got;
            $p = arms_get($me, $open);
            [$grade, $line] = arms_grade($p['quality']);
            $said = play_outcome($p['quality'] >= 86 ? 'jackpot' : 'win', "{$grade} work", ucfirst($line) . ', it turns out. ' . ($p['maker'] === 'none' ? 'The maker\'s mark has been filed off.' : 'The mark is ' . e(MCC_ARMS_MAKERS[$p['maker']][0]) . '.'));
        } else {
            $said = $no($why);
        }
    } elseif ($do === 'unpaper') {
        $why = arms_unpaper($me, $id, $paid);
        $open = $why === null ? 0 : $open;
        $said = $why === null ? play_outcome('info', 'Papers torn up', 'It is one of many again, and back on the pile in your bag.', ['money' => -$paid]) : $no($why);
    } elseif ($do === 'wear') {
        $why = arms_wear_it($me, $id, in_choice('slot', MCC_ARMS_SLOTS, '', $_POST));
        $said = $why === null ? play_outcome('win', 'It is on you', '') : $no($why);
    } elseif ($do === 'down') {
        $why = arms_down($me, $id);
        $said = $why === null ? play_outcome('info', 'In your bag', '') : $no($why);
    } elseif ($do === 'fit') {
        $part = in_str('part', 12, '', $_POST);
        $why = arms_fit($me, $id, $part, $paid);
        $said = $why === null ? play_outcome('win', e(MCC_ARMS_PARTS[$part][0]) . ': fitted', $paid > 0 ? 'It belongs to this piece now, on or off.' : '', ['money' => -$paid]) : $no($why);
    } elseif ($do === 'unfit') {
        $why = arms_unfit($me, $id, in_str('where', 8, '', $_POST));
        $said = $why === null ? play_outcome('info', 'Taken off', 'She put it in the drawer with your name on it.') : $no($why);
    } elseif ($do === 'service') {
        $why = arms_service($me, $id, $paid);
        $said = $why === null ? play_outcome('win', 'Good as new', 'She will not tell you what was in it.', ['money' => -$paid]) : $no($why);
    } elseif ($do === 'clean') {
        $why = arms_clean($me, $id);
        $said = $why === null ? play_outcome('win', 'A little better', 'An hour with a rag, and your thoughts.') : $no($why);
    } elseif ($do === 'name') {
        $why = arms_name($me, $id, in_str('name', 200, '', $_POST));
        $said = $why === null ? play_outcome('win', 'So it is called', 'She cut it into the brass without comment.') : $no($why);
    } elseif ($do === 'give') {
        $why = arms_give($me, $id, in_str('who', 40, '', $_POST));
        $open = $why === null ? 0 : $open;
        $said = $why === null ? play_outcome('win', 'It is theirs now', 'The papers go with it. So does everything you did with it.') : $no($why);
    } elseif ($do === 'show') {
        $why = arms_show($me, $id, $paid);
        $said = $why === null ? play_outcome('win', 'That is the one', 'She held it to the lamp for a long time.', ['money' => $paid]) : $no($why);
    } elseif ($do === 'hang') {
        $why = arms_hang($me, $id, in_int('spot', 0, $_POST));
        $said = $why === null ? play_outcome('win', 'Hung up', 'It looks smaller up there. They all do.') : $no($why);
    } elseif ($do === 'sit') {
        $will = 0;
        $why = arms_sit($me, $will);
        $said = $why === null ? play_outcome('win', 'An evening in', 'You went over the old ones. Some of them got better in the telling.', ['will' => $will]) : $no($why);
    } elseif ($do === 'be') {
        $who = in_str('who', 12, '', $_POST);
        $why = arms_be($me, $who);
        $said = $why === null ? play_outcome('win', e(MCC_ARMS_PEOPLE[$who]['name']), 'You look in the glass and somebody else nods.') : $no($why);
    } elseif ($do === 'follow') {
        $why = legend_follow($me, in_str('legend', 12, '', $_POST));
        $said = $why === null ? play_outcome('win', 'She puts the kettle on', 'And begins to talk.') : $no($why);
    } elseif ($do === 'choose') {
        $why = legend_choose($me, in_str('way', 1, '', $_POST));
        $said = $why === null ? play_outcome('info', 'So that is how', 'It will be remembered, one way or the other.') : $no($why);
    } elseif ($do === 'step') {
        $line = '';
        $why = legend_go_on($me, in_int('step', 0, $_POST), $line);
        $said = $why === null ? play_outcome('win', 'You are closer', e($line)) : $no($why);
    } elseif ($do === 'claim' || $do === 'answer') {
        $hand = '';
        for ($n = 1; $n <= 5; $n++) {
            $hand .= in_choice("h{$n}", array_keys(MCC_ARMS_HAND), '', $_POST);
        }
        if ($do === 'claim') {
            $got = false;
            $why = legend_claim($me, in_str('legend', 12, '', $_POST), $hand, $got);
            $said = $why !== null ? $no($why) : ($got ? play_outcome('jackpot', 'It is yours', 'There is one in the whole city, and you are holding it.') : play_outcome('win', 'Your hand is on the table', 'They have a day to answer. You will hear.'));
        } else {
            $claim = 0;
            $now = in_str('now', 1, '', $_POST) === '1';
            $why = legend_answer($me, $hand, $now, $claim);
            $end = $why === null && $claim > 0 ? legend_settle($claim, $me) : '';
            $said = $why !== null ? $no($why) : match ($end) {
                'held' => play_outcome('win', 'You keep it', 'Hand against hand, it stays with you.'),
                'took' => play_outcome('lose', 'It goes to them', 'Hand against hand, fairly. You can claim it back in a week.'),
                default => play_outcome('win', 'Grist has your hand', 'It answers for you, whether you are awake or not.'),
            };
        }
    } elseif ($do === 'letgo') {
        $why = legend_let_go($me, in_str('legend', 12, '', $_POST));
        $said = $why === null ? play_outcome('info', 'It is gone', 'You left it on the counter, and when you looked back there was no counter.') : $no($why);
    } elseif ($do === 'wipe' && $staff) {
        $db->exec("UPDATE `v4_arms` SET `name` = '' WHERE `id` = ?", [$id]);
        $db->exec("DELETE FROM `v4_arms_log` WHERE `piece` = ? AND `what` = 'named'", [$id]);
        stafflog_add('Cleared the name of piece ' . $id);
        $said = play_outcome('info', 'Name cleared', '');
    }
}

$token = request_csrf_code('arms');
$here = 'arms.php' . ($visit > 0 ? "?wall={$visit}" : ($tab !== 'bench' ? "?tab={$tab}" : ''));
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form($here, 'arms', $inner, ['do' => $do] + $more, $class, $token);

// ---- somebody else's wall
if ($visit > 0 && $visit !== $me) {
    $who = $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$visit]);
    if ($who === null) {
        page_stop('Nobody lives there', 'The street has no such number.', 'home', 'home.php', 'Your place');
    }
    $hung = array_filter(arms_list($visit), fn (array $p): bool => $p['place'] === 'wall');
    echo '<h3>' . e($who) . "&rsquo;s wall</h3>{$said}<p class='lede'>" . ($hung ? 'They let you look. Do not touch.' : 'Six hooks and nothing on them yet.') . '</p>'
        . arms_wall($hung, fn (?array $p): string => $p === null ? '' : "<p class='tale'>" . e($p['past']) . '</p>' . ($staff && $p['name'] !== '' ? $form('wipe', "<button class='ghost'>Clear the name</button>", ['piece' => $p['id']]) : ''), $visit)
        . "<p><a class='btn ghost' href='home.php?u={$visit}'>Back to their place</a> <a class='btn ghost' href='arms.php?tab=wall'>Your own wall</a></p>";
    $h->endpage();
    exit;
}
$tab = $visit === $me ? 'wall' : $tab;

$new = arms_meet($me);
$smith = arms_smith($me);
$pieces = arms_list($me);
$level = (int)$ir['level'];
echo '<h3>Grist&rsquo;s</h3>' . $said;
foreach ($new as $who) {
    echo play_outcome('jackpot', 'You are ' . lcfirst(e(MCC_ARMS_PEOPLE[$who]['name'])), e(MCC_ARMS_PEOPLE[$who]['line']) . " <a href='arms.php?tab=people'>What it does</a>");
}
$tabs = '';
foreach (['bench' => 'The bench', 'people' => 'Who you are', 'legends' => 'Legends', 'wall' => 'Your wall'] as $k => $words) {
    $tabs .= "<a href='arms.php" . ($k === 'bench' ? '' : "?tab={$k}") . "'" . ($tab === $k ? " class='on' aria-current='page'" : '') . ">{$words}</a>";
}
$tabs = "<nav class='tabs' aria-label='Grist&rsquo;s'>{$tabs}</nav>";

// ---- the bench
if ($tab === 'bench') {
    $p = $pieces[$open] ?? ($pieces ? reset($pieces) : null);
    $eye = arms_eye();
    $seen = $smith['eye_day'] === date('Y-m-d');
    $fits = $seen ? [] : array_filter($pieces, fn (array $x): bool => arms_eye_fits($eye, $x));
    $wants = "<div class='wants'><h4>What she wants to see today</h4><p>&ldquo;" . e($eye[0]) . '&rdquo;</p>'
        . ($seen ? "<p class='quiet'>You have shown her. She will want something else tomorrow.</p>" : ($fits ? $form('show', "<label class='sr' for='show'>Which one</label><select id='show' name='piece'>" . implode('', array_map(fn (array $x): string => "<option value='{$x['id']}'>" . arms_title($x) . '</option>', $fits)) . '</select><button>Show her, for ' . money_formatter(arms_eye_pay($level)) . '</button>')
            : "<p class='quiet'>Nothing of yours is that. It is worth " . money_formatter(arms_eye_pay($level)) . ' and some of her good opinion.</p>')) . '</div>';
    echo arms_shop(arms_opinion($p, $me), $smith['regard']) . $tabs;
    $plain = arms_plain_list($me, $pieces);
    if ($p !== null) {
        $rack = '';
        foreach ($pieces as $x) {
            $where = ['equip_primary' => 'in your hand', 'equip_secondary' => 'in the other hand', 'equip_armor' => 'on your back', 'wall' => 'on the wall', 'bag' => 'in your bag'][$x['place']] ?? '';
            $rack .= "<li><a href='arms.php?piece={$x['id']}'" . ($x['id'] === $p['id'] ? " class='on' aria-current='true'" : '') . '>' . arms_draw($x, 48) . '<span><b>' . arms_title($x) . "</b><small>{$where}, condition {$x['cond']}</small></span></a></li>";
        }
        [$grade, $gline] = arms_grade($p['quality']);
        $bill = arms_service_price($p, $smith['regard']);
        $legend = $p['legend'] !== null ? MCC_ARMS_LEGENDS[$p['legend']] : null;
        $power = $legend ? arms_curve($level, $p['side']) : (int)$p[$p['side'] === 'weapon' ? 'weapon' : 'armor'];
        echo "<div class='bench'><nav class='rack' aria-label='Your pieces'><ul>{$rack}</ul></nav><div class='left'><section class='baize' aria-label='On the bench'><div class='laid'>" . arms_draw($p, 260, 'big') . "<div class='plate'><b>" . arms_title($p) . '</b><small>'
            . ($legend ? 'There is one' : ($p['name'] !== '' ? e($p['itmname']) : e(MCC_ARMS_CLASSES[$p['class']][0]))) . '</small></div></div>'
            . "<ul class='sockets'>";
        foreach (MCC_ARMS_PLACES[$p['side']] as $where => $words) {
            $on = $p['parts'][$where] ?? '';
            $full = $on === '' && count($p['parts']) >= arms_room($p);
            $list = '';
            foreach (MCC_ARMS_PARTS as $k => $part) {
                if ($part[1] !== $where || $k === $on) {
                    continue;
                }
                $try = $p;
                $try['parts'][$where] = $k;
                $try['fitted'] = implode(',', $try['parts']);
                $fares = arms_fares(arms_piece($try));
                $was = arms_fares($p);
                $best = '';
                foreach ($fares as $place => $n) {
                    $by = $n - $was[$place];
                    if (abs($by) >= 2) {
                        $best .= "<span class='" . ($by > 0 ? 'up' : 'down') . "'>" . lcfirst($place) . ' ' . ($by > 0 ? '+' : '&minus;') . abs($by) . '%</span>';
                    }
                }
                $owned = in_array($k, $p['owns'], true);
                $cost = arms_price($p['worth'], $part[3], 20, $smith['regard']);
                $list .= "<li><b>{$part[0]}</b> <i>" . e($part[5]) . '</i><span class="chg">' . arms_changes($part[2]) . (($part[6] ?? false) ? ', keeps the rain off' : '') . '</span>' . ($best !== '' ? "<span class='bits'>{$best}</span>" : '')
                    . ($full ? "<small>It is too rough for a third part.</small>" : ($owned || $smith['regard'] >= $part[4] ? $form('fit', "<button class='ghost'>" . ($owned ? 'Put it on' : 'Fit it, ' . money_formatter($cost)) . '</button>', ['piece' => $p['id'], 'part' => $k]) : "<small>Under the counter. She has to like you more: {$smith['regard']} of {$part[4]}.</small>")) . '</li>';
            }
            echo "<li class='" . ($on === '' ? 'free' : 'full') . "'><details name='socket'><summary><small>{$words}</small><b>" . ($on !== '' ? MCC_ARMS_PARTS[$on][0] : 'Nothing') . '</b>' . ($on !== '' ? '<em>' . arms_changes(MCC_ARMS_PARTS[$on][2]) . '</em>' : '<em>Choose a part</em>') . "</summary><ul class='drawer'>{$list}</ul></details>"
                . ($on !== '' ? $form('unfit', "<button class='ghost'>Take it off</button>", ['piece' => $p['id'], 'where' => $where]) : '') . '</li>';
        }
        echo '</ul></section>';
        $story = '';
        foreach (arms_story($p['id']) as $l) {
            $story .= '<li>' . arms_story_line($l) . ' <small>' . time_ago((int)$l['at']) . '</small></li>';
        }
        echo "<section class='seen'><h4>What it has seen</h4><p><a href='iteminfo.php?piece={$p['id']}'>Its whole life, and what is cut into it</a></p><p class='tale'>" . e($p['past']) . "</p><ol class='story'>{$story}</ol></section></div>";
        $wear = '';
        if ($p['place'] === 'bag' || in_array($p['place'], MCC_ARMS_SLOTS, true)) {
            foreach ($p['side'] === 'weapon' ? ['equip_primary' => 'Carry it', 'equip_secondary' => 'In the other hand'] : ['equip_armor' => 'Wear it'] as $slot => $words) {
                $wear .= $slot === $p['place'] ? '' : $form('wear', '<button' . ($slot === 'equip_secondary' ? " class='ghost'" : '') . ">{$words}</button>", ['piece' => $p['id'], 'slot' => $slot]);
            }
        }
        $wear .= $p['place'] !== 'bag' ? $form('down', "<button class='ghost'>" . ($p['place'] === 'wall' ? 'Take it down' : 'Put it away') . '</button>', ['piece' => $p['id']]) : '';
        echo "<section class='papers'><p class='made'>" . arms_mark($p['maker']) . '<span>' . ($legend ? e($legend['gives']) : "<b>{$grade}</b>, quality {$p['quality']}. " . e(MCC_ARMS_MAKERS[$p['maker']][0]) . '. ' . e(MCC_ARMS_MAKERS[$p['maker']][2])) . '</span></p>'
            . '<p class="base">' . ($p['side'] === 'weapon' ? 'Power ' : 'Defence ') . number_format($power) . ($legend ? ', and it grows as you do' : ', as every ' . e($p['itmname'])) . '. ' . ($p['wins'] === 1 ? '1 win' : number_format($p['wins']) . ' wins') . ($p['wins'] < MCC_ARMS_OLD ? ', and a point surer at ' . MCC_ARMS_OLD : ', an old friend') . '.</p>'
            . arms_cond_bar($p) . "<div class='do'>{$wear}" . ($bill > 0 ? $form('service', '<button class="ghost">Put it in order, ' . money_formatter($bill) . '</button>', ['piece' => $p['id']]) : '')
            . ($p['cond'] < MCC_ARMS_CLEAN[1] && $smith['clean_day'] !== date('Y-m-d') ? $form('clean', "<button class='ghost'>Clean it yourself, free</button>", ['piece' => $p['id']]) : '') . '</div>'
            . arms_places($p, ['rain' => arms_rain((int)$ir['location']), 'night' => arms_dark((int)$ir['location'])]) . arms_scales($p)
            . "<details class='more'><summary>" . ($legend ? 'Let it go' : 'Name it, give it away, or tear up the papers') . '</summary>'
            . ($legend ? '<p>It goes back to the city, and somebody else finds it. The trail would be to walk again.</p>' . $form('letgo', "<button class='danger'>Let it go</button>", ['legend' => $p['legend']])
                : $form('name', "<label for='nm'>What do you call it?</label><input id='nm' name='name' type='text' maxlength='" . MCC_ARMS_NAME . "' value='" . text_show($p['name']) . "' /><button class='ghost'>Cut it in the brass</button>", ['piece' => $p['id']])
                . ($p['place'] === 'bag' ? $form('give', "<label for='to'>Give it to somebody, by name or number</label><input id='to' name='who' type='text' maxlength='40' required /><button class='ghost'>Give it away</button>", ['piece' => $p['id']])
                    . $form('unpaper', '<p>Without its papers it is one of many again. The parts, the name and the history are gone for good.</p><button class="danger">Tear them up' . ($bill > 0 ? ', and pay ' . money_formatter($bill) . ' for the repairs' : '') . '</button>', ['piece' => $p['id']]) : "<p class='quiet'>To give it away or tear up its papers, put it in your bag.</p>"))
            . '</details></section></div>';
    }
    echo "<div class='under'>{$wants}<div class='unwritten'><h4>No papers</h4>";
    if (!$plain) {
        echo "<p class='quiet'>" . ($pieces ? 'Everything you have to fight with has its papers.' : "Bring her a weapon or a coat. The <a href='shops.php'>shops</a> sell both.") . '</p>';
    } else {
        echo '<p>One of many. With papers it gets a maker, a quality and a history, and takes parts. It is not stronger for it, only its own thing, and it can go back on the pile.</p><ul>';
        foreach (array_slice($plain, 0, 12) as $i) {
            echo '<li>' . item_icon($i, 40) . '<span><b>' . e($i['itmname']) . '</b><small>' . ($i['from'] === 'bag' ? ($i['qty'] > 1 ? number_format((int)$i['qty']) . ' in your bag' : 'in your bag') : 'on you') . '</small></span>'
                . $form('paper', "<button class='ghost'>Papers, " . money_formatter(arms_price(arms_worth($i), MCC_ARMS_PAPERS[0], MCC_ARMS_PAPERS[1], $smith['regard'])) . '</button>', ['item' => $i['itmid'], 'from' => $i['from']]) . '</li>';
        }
        echo '</ul>' . (count($plain) > 12 ? "<p class='quiet'>And " . (count($plain) - 12) . ' more, worth less.</p>' : '');
    }
    echo '</div></div>';
}

// ---- who you are
if ($tab === 'people') {
    $on = arms_worn($me);
    echo $tabs . "<p class='lede'>What you carry and what you wear, together, make somebody of you. Each has a gift and a price. " . count($smith['found']) . ' of ' . count(MCC_ARMS_PEOPLE) . " met.</p><ol class='lineup' aria-label='The line-up'>";
    foreach (MCC_ARMS_PEOPLE as $k => $d) {
        $known = in_array($k, $smith['found'], true);
        echo "<li class='" . ($known ? 'known' : 'dark') . ($on['who'] === $k ? ' you' : '') . "'><a href='#who-{$k}'>" . arms_figure($k, $known) . "<span class='sr'>" . e($d['name']) . ($on['who'] === $k ? ', you now' : '') . '</span></a></li>';
    }
    echo "</ol><div class='cast'>";
    foreach (MCC_ARMS_PEOPLE as $k => $d) {
        $known = in_array($k, $smith['found'], true);
        $can = in_array($k, $on['can'], true);
        echo "<article id='who-{$k}'><h4>" . e($d['name']) . ($on['who'] === $k ? " <span class='tag gold'>you, now</span>" : ($known ? " <span class='tag'>met</span>" : '')) . '</h4>' . ($known ? "<p class='tale'>" . e($d['line']) . '</p>' : '')
            . '<p>' . e($d['needs']) . '</p><ul><li>' . ui_icon('check', 16) . ' ' . implode('. ', array_map('e', $d['gives'])) . '.</li><li>' . ui_icon('alert', 16) . ' ' . e($d['costs']) . '</li></ul>'
            . ($can && $on['who'] !== $k ? $form('be', '<button class="ghost">Be them instead</button>', ['who' => $k]) : '') . '</article>';
    }
    echo '</div>';
}

// ---- the legends
if ($tab === 'legends') {
    $all = legends_all();
    $trail = legend_trail($me);
    $ready = $level >= MCC_ARMS_LEGEND_FROM[0] && $smith['regard'] >= MCC_ARMS_LEGEND_FROM[1];
    $held = null;
    foreach ($all as $k => $l) {
        $held = $l['holder'] === $me ? $k : $held;
    }
    $now = time();
    echo $tabs . "<p class='lede'>Eight things, and one of each. They are no stronger than what somebody of your level carries. They are only better known.</p>";
    $rules = '';
    foreach (MCC_ARMS_HAND as [$name, $beats, $how]) {
        $rules .= "<li><b>{$name}</b> {$how}</li>";
    }
    $rules = "<details class='rules'><summary>How a claim is settled</summary><p>Both sides lay down five moves without seeing the other&rsquo;s. They are turned over in order. More won than lost takes it; level, and it stays where it is. Levels do not count, and nobody has to be awake.</p><ul>{$rules}</ul><p>Grist keeps the stake whoever wins. After a claim the holder has three days&rsquo; peace, and the loser waits a week.</p></details>";
    if ($held !== null) {
        $l = $all[$held];
        $d = MCC_ARMS_LEGENDS[$held];
        $hand_in = legend_hand_ok((string)$l['hand']);
        echo "<section class='table" . ($l['claim'] ? ' hot' : '') . "'><h4>" . ($l['claim'] ? e((string)$l['claimant_name']) . ' has laid a claim to ' . e($d['name']) : 'You hold ' . e($d['name'])) . '</h4><p>'
            . ($l['claim'] ? "Their hand is on the table, face down. The cards are turned in " . clock_left(max(1, $l['due'] - $now)) . ', or as soon as you say.' : ($l['safe'] > $now ? 'Nobody may claim it for another ' . max(1, (int)ceil(($l['safe'] - $now) / 3600)) . ' hours.' : 'Anybody who has walked the trail may claim it.')) . ' '
            . ($hand_in ? 'Grist has your hand:' : 'You have left no hand with Grist. Without one, she draws for you.') . '</p>' . ($hand_in ? legend_cards((string)$l['hand']) : '')
            . $form('answer', legend_hand_form('answer') . '<button>' . ($hand_in ? 'Change the hand' : 'Leave this hand') . '</button>' . ($l['claim'] ? " <button class='danger' name='now' value='1'>Turn them over now</button>" : ''), [], 'handform') . $rules . '</section>';
    } elseif ($trail !== null && $trail['state'] !== 'held') {
        $k = $trail['legend'];
        $d = MCC_ARMS_LEGENDS[$k];
        $l = $all[$k];
        echo "<section class='trail'><h4>" . e($d['name']) . '</h4><ol>';
        foreach ($d['steps'] as $i => $s) {
            $n = $i + 1;
            if ($trail['state'] === 'ready' || $n < $trail['step']) {
                echo "<li class='done'>" . ui_icon('check', 18) . '<div><b>' . e($s[0]) . '</b><p>' . e($s[2] === 'fork' ? $s[$trail['way'] === 'b' ? 6 : 5][3] : $s[4]) . '</p></div></li>';
            } elseif ($n > $trail['step']) {
                echo "<li class='later'><span>{$n}</span><div><b>. . .</b></div></li>";
            } elseif ($trail['opens'] > $now) {
                $left = $trail['opens'] - $now;
                echo "<li class='on'><span>{$n}</span><div><b>Word is on its way</b><p>Grist has asked somebody who will ask somebody. About " . max(1, (int)round($left / 3600)) . ' ' . ($left < 5400 ? 'hour' : 'hours') . '. She will send for you.</p></div></li>';
            } else {
                echo "<li class='on'><span>{$n}</span><div><b>" . e($s[0]) . "</b><p>&ldquo;" . e($s[1]) . '&rdquo;</p>';
                $unit = ['fights_won' => 'fights won', 'encounters' => 'people met on the street', 'crimes' => 'crimes done', 'gym' => 'rounds in the gym', 'shop_buy' => 'things bought in shops'];
                $page = ['fights_won' => ['battletent.php', 'Find a fight'], 'encounters' => ['streets.php', 'Go for a walk'], 'crimes' => ['criminal.php', 'To work'], 'gym' => ['gym.php', 'To the gym'], 'shop_buy' => ['shops.php', 'To the shops']];
                if ($trail['stat'] === 'fork') {
                    echo "<div class='fork'>";
                    foreach (['a' => 5, 'b' => 6] as $way => $x) {
                        echo $form('choose', "<button class='ghost'><b>" . e($s[$x][0]) . "</b><small>{$s[$x][2]} " . $unit[$s[$x][1]] . '. ' . ($way === 'a' ? 'The next word takes a few hours.' : 'The next word comes at once. Somebody will not forget it.') . '</small></button>', ['way' => $way]);
                    }
                    echo '</div>';
                } elseif ($trail['stat'] === 'city') {
                    $there = (int)$ir['location'] === $trail['city'];
                    echo '<p>The city is <b>' . e(city_name($trail['city'])) . '</b>.</p>' . ($there ? $form('step', '<button>Ask around</button>', ['step' => $n]) : "<a class='btn' href='monorail.php'>Book a seat</a>");
                } else {
                    $done = $trail['progress'] >= $trail['target'];
                    echo "<p class='count'><b>" . number_format($trail['progress']) . '</b> of ' . number_format($trail['target']) . ' ' . $unit[$trail['stat']] . "</p><span class='bar' style='--v:" . (int)(100 * $trail['progress'] / max(1, $trail['target'])) . "%'><i></i></span>"
                        . ($done ? $form('step', '<button>Tell Grist</button>', ['step' => $n]) : "<a class='btn ghost' href='{$page[$trail['stat']][0]}'>{$page[$trail['stat']][1]}</a>");
                }
                echo '</div></li>';
            }
        }
        echo '</ol>';
        if ($trail['state'] === 'ready') {
            if ($l['holder'] === 0) {
                echo $form('claim', "<p>Nobody has it. Nobody but you knows where it is.</p><button class='big'>Take it</button>", ['legend' => $k]);
            } elseif ($l['claim'] && $l['claimant'] === $me) {
                echo '<p>Your hand is on the table. ' . e((string)$l['username']) . " has until it is turned, in " . clock_left(max(1, $l['due'] - $now)) . '.</p>';
            } else {
                $wait = max($trail['rest'], $l['safe']) - $now;
                echo '<p><a href="viewuser.php?u=' . $l['holder'] . '">' . e((string)$l['username']) . '</a> has it. '
                    . ($l['claim'] ? 'Somebody else has a claim on the table. Yours can wait.</p>' : ($wait > 0 ? 'You may lay a claim in ' . ($wait > 172800 ? (int)ceil($wait / 86400) . ' days' : max(1, (int)ceil($wait / 3600)) . ' hours') . '.</p>'
                        : 'Lay down five moves. The stake is ' . money_formatter(legend_stake($level)) . ' and you do not see it again.</p>' . $form('claim', legend_hand_form('claim') . '<button>Lay your claim</button>', ['legend' => $k], 'handform')));
            }
            echo $rules;
        }
        echo '</section>';
    } elseif (!$ready) {
        echo "<p class='notyet'>" . ui_icon('lock', 20) . ' <span>Grist talks about these to people of level ' . MCC_ARMS_LEGEND_FROM[0] . " and up whom she has some regard for. You are level {$level}, and her regard is {$smith['regard']} of the " . MCC_ARMS_LEGEND_FROM[1] . ' it takes. Show her what she asks to see, look after your things, and turn up as somebody new.</span></p>';
    }
    echo "<ul class='eight'>";
    foreach (MCC_ARMS_LEGENDS as $k => $d) {
        $l = $all[$k] ?? null;
        $state = $l === null ? '' : ($l['holder'] === $me ? 'You have it' : ($l['holder'] > 0 ? "With <a href='viewuser.php?u={$l['holder']}'>" . e((string)$l['username']) . '</a>' . ($l['claim'] ? '. A claim is on the table' : '') : ($l['piece'] > 0 ? 'Missing again' : 'Nobody living has seen it')));
        echo '<li>' . arms_draw(['shape' => $d['shape'], 'item' => 0], 132) . '<div><h4>' . e($d['name']) . '</h4><p>' . e($d['tale']) . "</p><p class='gives'>" . e($d['gives']) . "</p><p class='with'>{$state}.</p>"
            . ($ready && $held === null && ($trail['legend'] ?? '') !== $k ? $form('follow', "<button class='ghost'>" . ($trail !== null && $trail['state'] !== 'held' ? 'Ask about this instead' : 'Ask about it') . '</button>', ['legend' => $k]) : '') . '</div></li>';
    }
    echo '</ul>';
    $table = legend_table();
    if ($table) {
        echo "<h4>Hands turned over lately</h4><ul class='turned'>";
        foreach ($table as $c) {
            $marks = legend_compare((string)$c['hand'], (string)$c['answer']);
            echo '<li><p><b>' . e(MCC_ARMS_LEGENDS[$c['legend']]['name'] ?? '') . '</b>. ' . e($c['them'] ?? 'Somebody') . ' claimed it from ' . e($c['had'] ?? 'somebody') . ' and ' . ($c['state'] === 'took' ? 'took it' : 'went home') . ', ' . time_ago((int)$c['due']) . '.</p><div><span>' . e($c['them'] ?? 'Somebody') . '</span>' . legend_cards((string)$c['hand'], $marks) . '</div><div><span>' . e($c['had'] ?? 'Somebody') . '</span>' . legend_cards((string)$c['answer'], array_map(fn (int $n): int => -$n, $marks)) . '</div></li>';
        }
        echo '</ul>';
    }
}

// ---- the wall at home
if ($tab === 'wall') {
    $hung = array_filter($pieces, fn (array $p): bool => $p['place'] === 'wall');
    $bag = array_filter($pieces, fn (array $p): bool => $p['place'] === 'bag');
    $friends = count(array_filter($hung, fn (array $p): bool => $p['wins'] >= MCC_ARMS_SIT[1] || $p['legend'] !== null));
    $offer = implode('', array_map(fn (array $p): string => "<option value='{$p['id']}'>" . arms_title($p) . '</option>', $bag));
    echo $tabs . "<p class='lede'>Over the fireplace, at home. What hangs here is retired, for as long as you like, and people who visit can see it.</p>"
        . arms_wall($hung, function (?array $p, int $i) use ($form, $offer): string {
            if ($p !== null) {
                return "<p class='tale'>" . e($p['past']) . '</p>' . $form('down', "<button class='ghost'>Take it down</button>", ['piece' => $p['id']]);
            }
            return $offer === '' ? "<p class='tale'>An empty hook.</p>" : $form('hang', "<label class='sr' for='hook{$i}'>What to hang on hook {$i}</label><select id='hook{$i}' name='piece'>{$offer}</select><button class='ghost'>Hang it</button>", ['spot' => $i]);
        }, $me)
        . "<div class='sit'><p>" . ($friends > 0 ? "An evening with the old ones gives you " . $friends * MCC_ARMS_SIT[0] . '% of your will, once a day.' : 'Something that has won ' . MCC_ARMS_SIT[1] . ' fights before it was hung up is worth an evening: ' . MCC_ARMS_SIT[0] . '% of your will for each, once a day.') . '</p>'
        . ($friends > 0 && $smith['sat_day'] !== date('Y-m-d') ? $form('sit', '<button>Pour one and sit down</button>') : ($friends > 0 ? "<p class='quiet'>You have done that today.</p>" : '')) . "<a class='btn ghost' href='home.php'>The rest of the house</a></div>";
}
$h->endpage();
