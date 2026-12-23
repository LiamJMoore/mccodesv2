<?php
declare(strict_types=1);

/** LMCodes: how blackout.php is put together: the map with its nine doors, what can be done behind each, what has happened, and the nights there have been. */

/** How a district stands, in two words. */
function blackout_state(array $s, int $p): string
{
    $l = $s['l'][$p];
    return $p === $s['b'] ? 'burnt out' : ($p === ($s['f'][0] ?? -1) ? 'on fire' : ($l >= 60 ? 'held by the Lamps' : ($l <= 40 ? 'held by the Dark' : 'nobody has it')));
}

function blackout_sides(int $side): string
{
    return ui_icon(blackout_words()['sides'][$side]['icon'], 18);
}

/** The people in some lines of news or a story, by number: [id => the name as HTML]. Those who asked the paper not to be named are not. */
function blackout_names(array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map(intval(...), $ids))));
    if ($ids === []) {
        return [];
    }
    $hush = courier_hush();
    people_prime($ids);
    $out = [];
    foreach ($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', $ids) as $u) {
        $id = (int)$u['userid'];
        $out[$id] = isset($hush[$id]) ? 'somebody who would rather not say' : plate_name($id, $u['username']);
    }
    return $out;
}

/** A story as it was kept, as HTML paragraphs. */
function blackout_story_html(array $story): string
{
    global $db;
    $all = implode("\n", $story['say']);
    preg_match_all('/\[\[p:(\d+)\]\]/', $all, $p);
    preg_match_all('/\[\[g:(\d+)\]\]/', $all, $g);
    $names = blackout_names($p[1]);
    $gangs = $g[1] ? array_column($db->all('SELECT `gangID`, `gangNAME` FROM `gangs` WHERE `gangID` IN (' . implode(',', array_map(intval(...), $g[1])) . ')'), 'gangNAME', 'gangID') : [];
    $out = '';
    foreach ($story['say'] as $line) {
        $line = preg_replace_callback('/\[\[p:(\d+)\]\]/', fn (array $m): string => $names[(int)$m[1]] ?? 'somebody who has left town', e($line));
        $line = preg_replace_callback('/\[\[g:(\d+)\]\]/', fn (array $m): string => isset($gangs[$m[1]]) ? "<a href='gangs.php?action=view&amp;ID={$m[1]}'>" . e($gangs[$m[1]]) . '</a>' : 'A gang that is no more', $line);
        $out .= "<p>{$line}</p>";
    }
    return $out;
}

/** What went on in the last bells, the newest first. $bells is [bell => how things stood after it]. */
function blackout_log(array $bells, int $starts): string
{
    krsort($bells);
    $ids = [];
    foreach ($bells as $s) {
        foreach ($s['a'] as $a) {
            if ($a[0] === 'p' || $a[0] === 'r') {
                $ids[] = $a[1];
            }
        }
    }
    $names = blackout_names($ids);
    $out = '';
    foreach ($bells as $b => $s) {
        $lines = '';
        foreach ($s['a'] as $a) {
            $at = fn (int $p): string => MCC_BO_PLACES[$p][2];
            [$side, $text] = match ($a[0]) {
                'p' => [$a[4], isset($names[$a[1]]) ? preg_replace('/^somebody/', 'Somebody', $names[$a[1]]) . ' ' . e(blackout_did($a[3], $a[4], $a[2], $a[5], (bool)$a[6])) . " <small>{$at($a[2])}</small>" : ''],
                'r' => [$a[4], isset($names[$a[1]]) ? $names[$a[1]] . ' ' . e(blackout_did($a[3], $a[4], $a[2], $a[5], true)) . " <small>{$at($a[2])}</small>" : ''],
                'c' => [$a[1], e(blackout_captain($a[1], $a[2])[0]) . ' ' . e(sprintf(blackout_words()['band'][$a[1]][$a[4]], blackout_captain($a[1], $a[2])[3], $at($a[3]))) . '.'],
                default => [-1, blackout_turned($a[1], $a[2])],
            };
            $lines .= $text === '' ? '' : ($side < 0 ? "<li class='turned'>{$text}</li>" : "<li class='s{$side}'>" . blackout_sides($side) . "<span>{$text}</span></li>");
        }
        $out .= $lines === '' ? '' : '<section><h5>' . date('H:i', $starts + $b * MCC_BO_BELL) . "</h5><ul>{$lines}</ul></section>";
    }
    return $out === '' ? '<p>Nothing yet. It has only just gone dark.</p>' : $out;
}

/** The line for something that changed on the map. */
function blackout_turned(string $what, int $p): string
{
    $in = MCC_BO_PLACES[max(0, $p)][2];
    $at = MCC_BO_PLACES[max(0, $p)][1];
    return match ($what) {
        'lit' => "There is more light than dark in {$in} now.",
        'dark' => "There is more dark than light in {$in} now.",
        'fuse' => "Too bright by half: the fuses have gone in {$in}.",
        'out' => "The fire in {$in} is out.",
        'lost' => "{$at}: burnt out. Nobody can count on it now.",
        'crown' => "The engineers' cable ends in {$in}. It counts for three.",
        default => e(blackout_words()['middle'][$what][0]) . '.' . ($what === 'fire' ? " There are flames in {$in}." : ''),
    };
}

/** The bells so far as a strip: how much of the city was lit after each, act by act. */
function blackout_ribbon(string $z, int $bell): string
{
    $o = '';
    $d = $l = '';
    foreach ($z === '' ? [] : str_split($z) as $i => $n) {
        $x = $i * 10;
        $n = (int)$n * 4;
        $l .= $n > 0 ? "M{$x} 40v-{$n}h8v{$n}z" : '';
        $d .= $n < 36 ? "M{$x} 2h8v" . (38 - $n - 2) . 'h-8z' : '';
    }
    $now = $bell > 0 && $bell <= MCC_BO_BELLS ? "<path d='M" . (($bell - 1) * 10) . " 2h8v38h-8z' stroke='#F1EDE2' stroke-width='2'/>" : '';
    $acts = '';
    foreach ([MCC_BO_ACTS[1], MCC_BO_ACTS[1] + MCC_BO_ACTS[2]] as $at) {
        $acts .= 'M' . ($at * 10 - 1) . ' 0v44';
    }
    $lit = $z === '' ? 0 : (int)substr($z, -1);
    return "<svg class='bo-ribbon' viewBox='0 0 480 44' preserveAspectRatio='none' role='img' aria-label='" . ($z === '' ? 'No bell has gone yet' : 'After ' . strlen($z) . " bells, {$lit} of nine districts are more lit than not") . "' fill='none'><path d='{$d}' fill='#262A35'/><path d='{$l}' fill='#E3B53A'/>{$now}<path d='{$acts}' stroke='#F1EDE2' stroke-width='1.5'/></svg>";
}

/** Nine squares: a night at the size of a stamp. */
function blackout_stamp(array $l, int $burnt, int $size = 66): string
{
    $o = '';
    foreach ($l as $p => $light) {
        $o .= "<path d='M" . ($p % 3 * 11) . ' ' . (intdiv($p, 3) * 11) . "h10v10h-10z' fill='" . ($p === $burnt ? '#3A1A12' : art_mix('#1B1F29', '#FFD978', (int)$light)) . "'/>";
    }
    return "<svg class='bo-stamp' width='{$size}' height='{$size}' viewBox='0 0 32 32' aria-hidden='true'>{$o}</svg>";
}

/** The figures over the map: one box for each district. With $pick it is a way in to what can be done there, without it only words. */
function blackout_pins(array $s, array $opt = []): string
{
    [$w, $h] = MCC_BO_MAP;
    $o = '';
    foreach (MCC_BO_PLACES as $p => [, $name]) {
        [$a, $b, $c, $d] = [blackout_at($p, 0, 0), blackout_at($p, 1, 0), blackout_at($p, 1, 1), blackout_at($p, 0, 1)];
        [$x0, $x1, $y0, $y1] = [intdiv($a[0] + $d[0], 2), intdiv($b[0] + $c[0], 2), min($a[1], $b[1]), max($c[1], $d[1])];
        $at = sprintf('left:%.1f%%;top:%.1f%%;width:%.1f%%;height:%.1f%%', 100 * $x0 / $w, 100 * $y0 / $h, 100 * ($x1 - $x0) / $w, 100 * ($y1 - $y0) / $h);
        $burnt = $p === $s['b'];
        $fire = $p === ($s['f'][0] ?? -1);
        $light = (int)round($s['l'][$p]);
        $tags = '';
        foreach ($opt['calls'] ?? [] as $side => [$who, $to]) {
            $tags .= $to === $p ? "<i class='cap c{$side}' title='" . e(blackout_captain($side, $who)[0]) . " says so'>" . blackout_sides($side) . '<span class="sr">' . e(blackout_captain($side, $who)[0]) . ' says so</span></i>' : '';
        }
        $tags .= ($opt['gang'] ?? -1) === $p ? "<i class='cap g' title='The plan of your gang'>" . ui_icon('flag', 16) . "<span class='sr'>The plan of your gang</span></i>" : '';
        $tags .= $p === $s['x'] ? "<i class='x3'>&times;3</i>" : '';
        $move = $s['d'][$p];
        $text = "<b>{$name}</b><span class='bo-n'>" . ($burnt ? 'burnt out' : ($fire ? 'fire, ' . (int)ceil($s['f'][1]) . '%' : "{$light}% lit")) . ($move !== 0 && !$burnt && !$fire ? ' <em class="' . ($move > 0 ? 'up' : 'dn') . '">' . ($move > 0 ? '+' : '&minus;') . abs($move) . '</em>' : '') . '</span>';
        $o .= isset($opt['pick']) ? "<label class='bo-pin' for='bo{$p}' style='{$at}'><span class='bo-tags'>{$tags}</span><span class='bo-name'>{$text}</span></label>" : "<div class='bo-pin' style='{$at}'><span class='bo-tags'>{$tags}</span><span class='bo-name'>{$text}</span></div>";
    }
    return $o;
}

/** What can be done in one district by this player in this bell. $why is a reason nothing can be, as HTML, or ''. */
function blackout_door(array $s, array $n, int $bell, int $p, array $me, array $ir, ?array $plan, array $hands, string $why): string
{
    $w = blackout_words();
    $side = $me['side'];
    [, $name] = MCC_BO_PLACES[$p];
    $fire = $p === ($s['f'][0] ?? -1);
    $light = $s['l'][$p];
    $o = "<section class='bo-door' data-p='{$p}'><header><h4>{$name}</h4><p><b>" . ($fire ? 'on fire' : (int)round($light) . '% lit') . '</b>, ' . blackout_state($s, $p) . '</p></header>';
    if ($p === $s['b']) {
        return $o . '<p>The fire had it. There is nothing here to light, and nothing left to take.</p></section>';
    }
    $says = '';
    foreach ($s['c'] as $who => [$cap, $to]) {
        if ($to === $p) {
            $c = blackout_captain($who, $cap);
            $says .= "<li class='s{$who}'>" . blackout_sides($who) . '<span><b>' . e($c[0]) . '</b> says this is where ' . e($c[3]) . ' will be. <small>' . e($c[2]) . '.</small></span></li>';
        }
    }
    $is = $side === 1 ? 'the Lamps' : 'the Dark';
    $o .= ($says !== '' ? "<ul class='bo-says'>{$says}</ul>" : '') . "<p class='bo-count'>Last bell: {$s['h'][$p][0]} of the Lamps, {$s['h'][$p][1]} of the Dark. In this one so far: <b data-hands='{$p}'>" . ($hands[$p][0] ?? 0) . ' and ' . ($hands[$p][1] ?? 0) . '</b>.</p>';
    $off = $why !== '' ? ' disabled' : '';
    $energy = blackout_cost('careful', (int)$ir['maxenergy']);
    $row = fn (string $how, string $title, string $text, string $cost, string $class = ''): string => "<button name='go' value='{$p}.{$how}' class='{$class}'{$off}><b>{$title}</b><small>{$text}</small><i>{$cost}</i></button>";
    if ($fire) {
        return $o . '<p>' . e($w['how']['water'][$side][1]) . '</p>' . $row('water', $w['how']['water'][$side][0], 'Certain. The fire is at ' . (int)ceil($s['f'][1]) . ' of 100, and grows by 3 a bell.', "{$energy} energy", 'bo-bold') . '</section>';
    }
    [, $there] = blackout_there((int)$n['id'], $bell, $p, $light);
    $odds = blackout_chance($s, (int)$n['id'], $bell, $p, ['side' => $side, 'gang' => $plan !== null && (int)$plan['side'] === $side && (int)$plan['place'] === $p, 'post' => $me['post'] === $p], weather_at((int)$ir['location'])['as']);
    $why2 = implode('', array_map(fn (array $x): string => "<li class='" . ($x[1] > 0 ? 'up' : 'dn') . "'><b>" . ($x[1] > 0 ? '+' : '&minus;') . abs($x[1]) . "</b> {$x[0]}</li>", $odds['why']));
    $held = $ir['hospital'] > 0 || $ir['jail'] > 0;
    $guard = blackout_worth($s, $side, 'guard', false);
    return $o . "<p class='bo-there'>" . e($there[2]) . '</p>'
        . ($held ? '' : $row('bold', e($there[3 + $side][0]), "<strong>{$odds['chance']} in 100.</strong> " . MCC_BO_POWER['bold'] . ' points of ' . ($side === 0 ? 'light' : 'dark') . ' if it comes off. If not, nothing' . (blackout_holds($s, $side, 1) ? '' : ', and you miss a bell') . '.', blackout_cost('bold', (int)$ir['maxbrave']) . ' brave', 'bo-bold')
            . ($why2 !== '' ? "<ul class='bo-why'><li><b>" . MCC_BO_CHANCE . "</b> to begin with</li>{$why2}</ul>" : '')
            . $row('careful', $w['how']['careful'][$side][0], blackout_worth($s, $side, 'careful', false) . ' points of ' . ($side === 0 ? 'light' : 'dark') . ', for certain.', "{$energy} energy"))
        . $row('guard', $w['how']['guard'][$side][0], "Takes up to {$guard} points off whatever {$is} " . ($side === 1 ? 'do' : 'does') . ' here.', "{$energy} energy")
        . (MCC_BO_PLACES[$p][3] !== '' ? "<p class='bo-held'>" . e(MCC_BO_PLACES[$p][3]) . '.</p>' : '') . '</section>';
}

/** The sums, for whoever wants them. */
function blackout_rules(): string
{
    [$a, $b, $c] = [MCC_BO_ACTS[1], MCC_BO_ACTS[2], MCC_BO_ACTS[3]];
    $m = '';
    foreach (blackout_words()['middle'] as $k => [$name, , $rule]) {
        $m .= '<li><b>' . e($name) . '.</b> ' . e(match ($k) {
            'march' => 'The Lamps are ahead, by care. ' . sprintf($rule, MCC_BO_GUARD[1], MCC_BO_GUARD[0]),
            'surge' => 'The Lamps are ahead, by nerve. ' . sprintf($rule, ...MCC_BO_FUSE),
            'sale' => 'The Dark is ahead, by care. ' . $rule,
            'fire' => 'The Dark is ahead, by nerve. ' . sprintf($rule, 'the darkest district'),
        }) . '</li>';
    }
    return "<details class='bo-rules'><summary>How it is added up</summary><div><p>A night is " . MCC_BO_BELLS . ' bells of three minutes, and you have one turn in each. At the bell everything done in it is weighed: what one side put into a district, less what the other side guarded, against how many people were out. So one person moves the map when it is quiet, and it takes many when there are many. Nobody\'s level or strength counts for anything.</p>
        <p>A district that is left alone slides back towards half and half, and a little towards the ones beside it. At 60% lit or more the Lamps hold it, at 40% or less the Dark does.</p>
        <p>Act one is ' . $a . ' bells. Who has more districts at the end of it, and how they got them, decides what act two is, for ' . $b . ' bells:</p><ul>' . $m . "</ul><p>In the last {$c} bells the district that hung most in the balance counts for three. Residents make up the numbers for whichever side is short of players.</p>
        <p>Oil makes a turn worth half as much again. You begin with one can, and can carry " . MCC_BO_OIL[1] . '.</p><p>What you are paid is for turns taken, whoever wins: a whole share is ' . MCC_BO_FULL . ' turns, over both nights together. ' . MCC_BO_REAL . ' turns in a night get you something to keep, with the date on it.</p></div></details>';
}

/** Every night there has been, the newest first, with what this player did in it. */
function blackout_past(int $userid, int $page = 1, int $not = 0): string
{
    global $db;
    $each = 12;
    $rows = $db->all("SELECT `b`.`id`, `b`.`starts`, `b`.`ending`, `b`.`people`, `b`.`story`, `p`.`side`, `p`.`turns` FROM `v4_blackouts` AS `b` LEFT JOIN `v4_blackout_people` AS `p` ON `p`.`night` = `b`.`id` AND `p`.`userid` = ?
                      WHERE `b`.`state` = 'over' ORDER BY `b`.`starts` DESC, `b`.`id` DESC LIMIT " . ($each + 1) . ' OFFSET ' . (($page - 1) * $each), [$userid]);
    if ($rows === []) {
        return $page > 1 ? "<p><a href='blackout.php'>Back to the newest</a></p>" : '';
    }
    $o = '';
    foreach (array_slice($rows, 0, $each) as $r) {
        $s = json_decode((string)$r['story'], true);
        $o .= "<li><a href='blackout.php?night={$r['id']}'" . ((int)$r['id'] === $not ? " aria-current='page'" : '') . '>' . blackout_stamp($s['l'], $s['b']) . '<span><b>' . e($s['name']) . '</b><small>' . date('j F Y, H:i', (int)$r['starts']) . '. ' . e(blackout_words()['ending'][$r['ending']][0]) . '.</small><small>'
            . "Lamps {$s['n'][0]}, Dark {$s['n'][1]}. " . ((int)$r['turns'] > 0 ? 'You were ' . blackout_words()['sides'][(int)$r['side']]['who'] . ', for ' . ((int)$r['turns'] === 1 ? 'one bell' : "{$r['turns']} bells") . '.' : ((int)$r['people'] === 0 ? 'Nobody was out.' : ((int)$r['people'] === 1 ? 'One player was out.' : number_format((int)$r['people']) . ' players were out.'))) . '</small></span></a></li>';
    }
    return "<section class='bo-past'><h4>The nights there have been</h4><ol>{$o}</ol>" . ($page > 1 || count($rows) > $each ? "<p class='bo-more'>" . ($page > 1 ? "<a class='btn' href='blackout.php?page=" . ($page - 1) . "'>Newer</a> " : '') . (count($rows) > $each ? "<a class='btn' href='blackout.php?page=" . ($page + 1) . "'>Older</a>" : '') . '</p>' : '') . '</section>';
}

/** One night that is over, told from beginning to end. $n is its row. */
function blackout_told(array $n, int $userid): string
{
    global $db;
    $story = json_decode((string)$n['story'], true);
    $s = blackout_after((int)$n['id'], (int)$n['bell']) ?? [];
    $s = ['l' => $story['l'], 'b' => $story['b'], 'x' => $story['x'], 'f' => null, 'd' => array_fill(0, 9, 0)] + $s;
    $end = blackout_words()['ending'][$n['ending']];
    $me = blackout_mine((int)$n['id'], $userid);
    $o = "<header class='bo-head'><div><h3>" . e($story['name']) . "</h3><p class='bo-sub'>" . date('l j F Y', (int)$n['starts']) . ', ' . date('H:i', (int)$n['starts']) . ' to ' . date('H:i', (int)$n['ends']) . '. ' . e($end[0]) . ".</p></div><p class='bo-score'>" . blackout_score($story['n']) . '</p></header>'
        . "<div class='bo-map'>" . blackout_map($s, (int)$n['id'], true) . blackout_pins($s) . '</div>' . (($s['z'] ?? '') !== '' ? blackout_ribbon($s['z'], 0) : '');
    if ($me !== null && $me['turns'] > 0) {
        $kind = blackout_kind((int)$n['starts'], $me['side'], $n['ending']);
        $kept = $me['turns'] >= MCC_BO_REAL;
        $where = $me['places'] === '' ? 0 : (int)array_search(max($c = array_map(intval(...), explode(',', $me['places']))), $c, true);
        $o .= "<section class='bo-yours'>" . ($kept ? keepsake_svg($kind, 96) : '') . '<div><h4>' . ($kept ? e(blackout_keep_name($kind)) : 'You were there') . '</h4><p>You were ' . blackout_words()['sides'][$me['side']]['who'] . ($me['crossed'] > 0 ? ', in the end' : '') . ', for ' . ($me['turns'] === 1 ? 'one bell, in ' : "{$me['turns']} bells, most of them in ") . MCC_BO_PLACES[$where][2] . '.'
            . ($me['bold'] > 0 ? ($me['bold'] === 1 ? ' You took one chance, and it ' . ($me['miss'] > 0 ? 'did not come off.' : 'came off.') : " You took {$me['bold']} chances, and " . ($me['bold'] === $me['miss'] ? 'none' : (string)($me['bold'] - $me['miss'])) . ' of them came off.') : ' You took no chances at all.')
            . ($me['water'] > 0 ? ' You carried water.' : '') . '</p><p>' . ($me['paid'] === 1 ? ($me['money'] > 0 ? 'Your share was ' . money_formatter($me['money']) . ($me['gold'] > 0 ? " and {$me['gold']} gold" : '') . ', and ' . number_format($me['exp']) . ' EXP on the night.' : 'You had been paid a whole share for the other night.') : 'Your share is on its way.')
            . ($kept ? ' There will never be another of these: it has the date on it. It is on your profile.' : '') . '</p></div></section>';
    }
    $out = $db->all('SELECT `p`.`userid`, `p`.`side`, `p`.`turns`, `u`.`username` FROM `v4_blackout_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`night` = ? AND `p`.`turns` > 0 ORDER BY `p`.`turns` DESC, `p`.`userid` LIMIT 60', [$n['id']]);
    $hush = $out ? courier_hush() : [];
    people_prime(array_map(intval(...), array_column($out, 'userid')));
    $who = ['', ''];
    foreach ($out as $r) {
        $who[(int)$r['side']] .= isset($hush[(int)$r['userid']]) ? '' : '<li>' . plate_name((int)$r['userid'], $r['username']) . " <small>{$r['turns']}</small></li>";
    }
    return $o . "<div class='bo-lower'><section class='bo-story'>" . blackout_story_html($story) . "</section><section class='bo-who'><h4>Who was out</h4>"
        . (($who[0] . $who[1]) === '' ? '<p>Only the people who are always out.</p>' : implode('', array_map(fn (int $i): string => $who[$i] === '' ? '' : '<h5>' . blackout_sides($i) . ' ' . blackout_words()['sides'][$i]['name'] . "</h5><ul>{$who[$i]}</ul>", [0, 1])) . '<p class="bo-note">The number is bells.' . ((int)$n['people'] > 60 ? ' The first 60 of ' . number_format((int)$n['people']) . '.' : '') . '</p>') . '</section></div>';
}

function blackout_score(array $n): string
{
    return "<span class='s0'>" . blackout_sides(0) . "<b>{$n[0]}</b><small>Lamps</small></span><span class='s1'>" . blackout_sides(1) . "<b>{$n[1]}</b><small>Dark</small></span>";
}

/** A district and a side to choose, for a name or a gang's plan. */
function blackout_choose(string $id, string $label, int $side = -1, int $place = -1): string
{
    $o = '';
    foreach (MCC_BO_PLACES as $p => [, $name]) {
        $o .= "<option value='{$p}'" . ($p === $place ? ' selected' : '') . ">{$name}</option>";
    }
    return "<fieldset class='bo-two'><legend>Whose side</legend>" . implode('', array_map(fn (int $i): string => "<label><input type='radio' name='side' value='{$i}' required" . ($i === $side ? ' checked' : '') . '><span>' . blackout_sides($i) . ' ' . blackout_words()['sides'][$i]['name'] . '</span></label>', [0, 1])) . "</fieldset><label class='bo-where' for='{$id}'>{$label}<select id='{$id}' name='place'>{$o}</select></label>";
}

/** For the front page: that one is on, or that one is coming. '' the rest of the time. No query. Nothing calls it until the front page has a place for it. */
function blackout_home(array $ir): string
{
    $n = blackout_next();
    $now = time();
    if ($n === null || $n['ends'] <= $now) {
        return '';
    }
    $on = $n['starts'] <= $now;
    return "<section class='hap" . ($on ? ' on' : '') . "' aria-label='The Big Blackout'><div class='" . ($on ? 'hap-now' : 'hap-next') . "'>" . ui_icon('moon', $on ? 34 : 20) . '<div><h4>' . ($on ? 'The power is out' : 'The power goes ' . date('l \a\t H:i', $n['starts'])) . '</h4><p>'
        . ($on ? 'Everybody is out in it, until ' . date('H:i', $n['ends']) . '.' : 'In ' . city_clock($n['starts'] - $now) . '. Two hours and a half, and the whole city is in it.') . " <a href='blackout.php'>" . ($on ? 'Go out' : 'Get ready') . '</a></p></div></div></section>';
}
