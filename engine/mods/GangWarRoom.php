<?php
declare(strict_types=1);

/**
 * LMCodes: the war room of yourgang.php, and the list on the gang's front page of what is on tonight.
 *
 * The room answers what somebody in a war wants to know when they open it, in this order: how it stands and how long is
 * left, whom of theirs you can hit this minute, who has done what, and only then the map, the days and the rules. Below that a
 * war is declared, with who is in range said before the button and not after it.
 *
 * Where somebody is comes from seek_rows() and nowhere else: whoever has hidden is "Nobody will say where", also
 * when they are in your own city.
 */
const MCC_WAR_TOLD = 2;                       // wars told in full: a gang at war with ten others has other worries
const MCC_WAR_REACH = [0.5, 2.0, 3];          // a fair fight: from half your level to twice it, and three either way for the low ones
const MCC_WAR_SHOWN = 8;                      // to be hit now, before the rest are folded away
const MCC_WAR_LIST = 14;                      // gangs offered to declare on, nearest in strength first
const MCC_WAR_KINDS = ['fight' => 'Fights', 'night' => 'Nights', 'lorry' => 'Lorries', 'block' => 'Blocks'];

/* ---- whom you can hit ---- */

/** Everybody in these gangs as $ir finds them now: gang => ['now' => rows to be hit this minute, best first, 'not' => the others, each with 'no' => why not]. $done is how often $ir has beaten each for points in the last day. 'me' => whether $ir is in no city themselves. Two queries. */
function war_foes(array $gangs, array $ir, array $done): array
{
    global $db;
    $me = (int)$ir['userid'];
    $level = max(1, (int)$ir['level']);
    $out = array_fill_keys($gangs, ['now' => [], 'not' => []]) + ['me' => false];
    // and whom the two of them have promised to leave alone (dirt_truce())
    $word = $gangs ? array_map('intval', array_column($db->all('SELECT `u`.`userid`, EXISTS (SELECT 1 FROM `v4_dirt_truces` AS `d` WHERE `d`.`a` = LEAST(`u`.`userid`, ?) AND `d`.`b` = GREATEST(`u`.`userid`, ?) AND `d`.`until` > ?) AS `word` FROM `users` AS `u` WHERE `gang` IN (' . implode(', ', array_map('intval', $gangs)) . ') AND `gang` > 0 ORDER BY ABS(CAST(`level` AS SIGNED) - ?), `userid` LIMIT 120', [$me, $me, time(), $level]), 'word', 'userid')) : [];
    if (!$word) {
        return $out;
    }
    [$least, $most, $slack] = MCC_WAR_REACH;
    foreach (seek_rows([...array_keys($word), $me], $me) as $r) {
        $id = (int)$r['userid'];
        if ($id === $me) {
            $out['me'] = (int)$r['away'] === 1;
            continue;
        }
        if (!isset($out[(int)$r['gang']])) {                 // they left between the two questions
            continue;
        }
        $no = match (true) {
            (int)$r['fedjail'] > 0, (int)$r['jail'] > 0 => 'In jail',
            (int)$r['hospital'] > 0 => 'In hospital',
            !$r['known'] => $r['place'],
            (int)$r['location'] !== (int)$ir['location'] => 'In ' . $r['place'],
            (int)$r['hp'] < 5 => 'Out cold',
            $word[$id] === 1 => 'You have given your word',
            ($done[$id] ?? 0) >= MCC_WAR_SAME => 'Beaten ' . MCC_WAR_SAME . ' times today: no more points',
            (int)$r['level'] < $level * $least - $slack => 'Far below you',
            (int)$r['level'] > $level * $most + $slack => 'Far above you',
            default => '',
        };
        $out[(int)$r['gang']][$no === '' ? 'now' : 'not'][] = $r + ['no' => $no];
    }
    return $out;
}

/** Why $ir cannot start a fight themselves just now, or ''. $away: they are on the road, or on their island. */
function war_unfit(array $ir, bool $away): string
{
    return match (true) {
        (int)$ir['hospital'] > 0 => 'You are in hospital. They will keep.',
        (int)$ir['jail'] > 0 => 'You are in jail. They will keep.',
        (int)$ir['hp'] <= 1 => 'You are out cold. Heal first.',
        $away => 'You are out of town, and none of them is with you.',
        $ir['energy'] < $ir['maxenergy'] * MCC_FIGHT_ENERGY => 'A fight takes half your energy bar. You will have that in about ' . fight_rest($ir) . ' minutes.',
        default => '',
    };
}

function war_foes_show(array $foes, string $unfit): string
{
    $o = "<h4 class='yw-h'>Whom you can hit now</h4>" . ($unfit !== '' ? "<p>{$unfit}</p>" : '');
    if (!$foes['now']) {
        $o .= "<p class='quiet'>None of theirs is where you are, and fit, and near your level.</p>";
    } else {
        $o .= "<ul class='yw-foes'>";
        foreach (array_slice($foes['now'], 0, MCC_WAR_SHOWN) as $r) {
            $o .= '<li>' . art_face_img((int)$r['userid'], 44) . '<span>' . gang_player_link((int)$r['userid'], $r['username']) . "<small>Level {$r['level']}, " . ((int)$r['user_level'] === 0 ? 'resident' : lcfirst(seek_last((int)$r['laston']))) . '</small></span>'
                . ($unfit === '' ? "<a class='btn' href='attack.php?ID={$r['userid']}'>Attack</a>" : '') . '</li>';
        }
        $o .= '</ul>' . (count($foes['now']) > MCC_WAR_SHOWN ? '<p class="quiet">And ' . (count($foes['now']) - MCC_WAR_SHOWN) . ' more here.</p>' : '');
    }
    if ($foes['not']) {
        $o .= '<details><summary>' . yg_plural(count($foes['not']), 'other you cannot', 'others you cannot') . "</summary><ul class='yw-not'>";
        foreach ($foes['not'] as $r) {
            $o .= '<li><span>' . gang_player_link((int)$r['userid'], $r['username']) . " <small>level {$r['level']}</small></span><small>{$r['no']}</small></li>";
        }
        $o .= '</ul></details>';
    }
    return $o;
}

/* ---- who has done what ---- */

/** What somebody's points are made of: "3 wins, a lorry". */
function war_did(array $p): string
{
    $did = $p['wins'] > 0 ? [yg_plural($p['wins'], 'win', 'wins')] : [];
    foreach (['night' => ['a night', 'nights'], 'lorry' => ['a lorry', 'lorries'], 'block' => ['a block', 'blocks']] as $kind => [$one, $many]) {
        if ($p[$kind] > 0) {
            $did[] = $p[$kind] === 1 ? $one : "{$p[$kind]} {$many}";
        }
    }
    return implode(', ', $did);
}

/** Every one of ours with what they have scored, and the best of theirs. */
function war_people(array $story, array $members, array $names): string
{
    global $userid;
    $row = fn (int $id, string $name, array $p): string => '<li' . ($id === (int)$userid ? " class='me'" : '') . '><span>' . gang_player_link($id, $name) . '<small>' . war_did($p) . ($p['run'] > 1 ? ", {$p['run']} without losing" : '') . "</small></span><b>{$p['points']}</b></li>";
    $by = array_column($members, 'username', 'userid');
    $ours = array_filter($story['people'], fn (array $p): bool => $p['ours']);
    $theirs = array_slice(array_filter($story['people'], fn (array $p): bool => !$p['ours']), 0, MCC_WAR_SHOWN, true);
    $list = function (array $people) use ($row, $by, $names): string {
        $o = '';
        foreach ($people as $id => $p) {
            $id = abs((int)$id);
            $name = $by[$id] ?? $names[$id] ?? null;
            $o .= $name !== null ? $row($id, $name, $p) : "<li><span>Somebody who is gone<small>" . war_did($p) . "</small></span><b>{$p['points']}</b></li>";
        }
        return $o;
    };
    $first = $list(array_slice($ours, 0, MCC_WAR_SHOWN, true));
    $more = $list(array_slice($ours, MCC_WAR_SHOWN, null, true));
    $idle = array_filter($by, fn (string $n, int $id): bool => !isset($ours[$id]) && !isset($ours[-$id]), ARRAY_FILTER_USE_BOTH);
    $o = "<div class='yg-war-cols'><div><h4 class='yw-h'>What each of you has done</h4>" . ($first !== '' ? "<ol class='yg-fighters'>{$first}</ol>" : "<p class='quiet'>Nobody has scored yet. The first point is there for the taking.</p>")
        . ($more !== '' ? "<details><summary>The rest</summary><ol class='yg-fighters'>{$more}</ol></details>" : '');
    if ($idle && $ours) {
        $mine = isset($idle[(int)$userid]);
        unset($idle[(int)$userid]);
        $n = count($idle);
        $shown = implode(', ', array_map(fn (int $id): string => gang_player_link($id, $idle[$id]), array_slice(array_keys($idle), 0, 12)));
        $o .= '<p class="quiet">Nothing yet from ' . ($mine ? 'you' . ($n > 0 ? ', ' : '') : '') . $shown . ($n > 12 ? ' and ' . ($n - 12) . ' more' : '') . '.</p>';
    }
    return $o . "</div><div><h4 class='yw-h'>Their best</h4>" . ($theirs ? "<ol class='yg-fighters'>" . $list($theirs) . '</ol>' : "<p class='quiet'>None of them has put a name to anything.</p>") . '</div></div>';
}

/** Where the points came from, both sides, and what is left of the ones that are not fights. $hits is a side of the war's rows. */
function war_sources(array $from, array $hits, int $rules, string $side): string
{
    $o = "<table class='yw-from'><thead><tr><th scope='col'>Points from</th><th scope='col'>You</th><th scope='col'>Them</th></tr></thead><tbody>";
    foreach (MCC_WAR_KINDS as $kind => $label) {
        if (isset(MCC_WAR_SIDE[$kind]) && $rules < 2) {
            continue;
        }
        $o .= "<tr><th scope='row'>{$label}</th><td>" . ($from['us'][$kind] ?? 0) . '</td><td>' . ($from['them'][$kind] ?? 0) . '</td></tr>';
    }
    $o .= '</tbody></table>';
    if ($rules < 2) {
        return $o . "<p class='quiet'>This war began under the old rules, and ends by them: only fights and nights score.</p>";
    }
    $did = array_filter($hits, fn (array $h): bool => $h['side'] === $side && isset(MCC_WAR_SIDE[$h['kind']]));
    $today = array_filter($did, fn (array $h): bool => (int)$h['at'] > time() - 86400);
    $left = min(MCC_WAR_SIDE_MOST - count($did), MCC_WAR_SIDE_DAY - count($today));
    return $o . '<p>' . match (true) {
        count($did) >= MCC_WAR_SIDE_MOST => 'You have had all ' . MCC_WAR_SIDE_MOST . ' lorries and blocks that count. The rest is fighting.',
        $left <= 0 => 'That is ' . MCC_WAR_SIDE_DAY . ' lorries or blocks in a day. The next one counts from ' . date('H:i', min(array_map(fn (array $h): int => (int)$h['at'], array_slice(array_values($today), -MCC_WAR_SIDE_DAY))) + 86400) . '.',
        default => ($left === 1 ? 'One more lorry or block' : 'Two more lorries or blocks') . ' of theirs would score today, ' . MCC_WAR_SIDE['lorry'] . " points each: <a href='convoy.php'>the night roads</a>, <a href='turf.php'>the blocks</a>.",
    } . '</p>';
}

/* ---- the room ---- */

function yg_war(array $y): void
{
    global $db, $ir, $userid;
    [$g, $wars] = [$y['gang'], $y['wars']];
    $gid = (int)$g['gangID'];
    $may = gang_can($y['powers'], 'war');
    if (!$wars) {
        echo "<p class='yg-peace'>" . ui_icon('flag', 28) . '<span>You are at war with nobody.</span></p>';
    }
    $told = array_slice($wars, 0, MCC_WAR_TOLD);
    $hits = gang_war_hits(array_column($told, 'id'));
    $stories = $ids = $done = [];
    $mine = array_column($y['members'], 'username', 'userid');
    foreach ($told as $w) {
        $stories[$w['id']] = $s = gang_war_story($hits[$w['id']] ?? [], $w['ours'], true);
        $ours = array_keys(array_filter($s['people'], fn (array $p): bool => $p['ours']));
        $theirs = array_slice(array_keys(array_filter($s['people'], fn (array $p): bool => !$p['ours'])), 0, MCC_WAR_SHOWN);
        array_push($ids, ...array_map('abs', [...$ours, ...$theirs]), ...array_map(fn (array $d): int => (int)($d['best'][0] ?? 0), array_values($s['days'])));
        foreach ($hits[$w['id']] ?? [] as $h) {
            if ((int)$h['winner'] === (int)$userid && $h['kind'] === 'fight' && (int)$h['points'] > 0 && (int)$h['at'] > time() - 86400) {
                $done[(int)$h['loser']] = ($done[(int)$h['loser']] ?? 0) + 1;
            }
        }
    }
    $foes = war_foes(array_map(fn (array $w): int => (int)$w['them']['gangID'], $told), $ir, $done);
    $names = $mine;
    foreach ($foes as $key => $f) {
        $names += $key === 'me' ? [] : array_column([...$f['now'], ...$f['not']], 'username', 'userid');
    }
    $ids = array_diff(array_unique($ids), array_keys($names), [0]);                     // whoever has left since
    $cities = [];
    if ($hits) {                                                                        // and what the cities are called, in the same question
        foreach ($db->all('SELECT 0 AS `who`, `cityid` AS `id`, `cityname` AS `name`, `cityminlevel` AS `n` FROM `cities` UNION ALL SELECT 1, `userid`, `username`, 0 FROM `users` WHERE `userid` IN (' . implode(', ', array_map('intval', $ids ?: [0])) . ') ORDER BY `who`, `n`, `id`') as $r) {
            (int)$r['who'] === 1 ? $names[(int)$r['id']] = $r['name'] : $cities[(int)$r['id']] = $r['name'];
        }
    }
    $unfit = $told ? war_unfit($ir, $foes['me']) : '';
    foreach ($wars as $w) {
        $them = $w['them'];
        $name = gang_plain($them['gangNAME']);
        [$us, $theirs] = [$w['score'], $w['against']];
        $share = $us + $theirs > 0 ? (int)round(100 * $us / ($us + $theirs)) : 50;
        $pot = $w['stake'] * ($w['met'] ? 2 : 1);
        echo "<section class='yg-battle' id='war-{$w['id']}'><div class='yg-sides'><span>" . gang_crest($gid, gang_plain($g['gangNAME']), gang_plain($g['gangPREF']), 52) . '<b>' . number_format($us) . '<small>' . number_format((int)$g['gangRESPECT']) . ' respect</small></b></span><h4>' . gang_link($them)
            . '<small>' . ($w['ours'] ? 'You declared it' : 'They declared it') . ', ' . date('j M Y', $w['since']) . '</small></h4><span><b>' . number_format($theirs) . '<small>' . number_format((int)$them['gangRESPECT']) . ' respect</small></b>' . gang_crest((int)$them['gangID'], $name, '', 52) . "</span></div>
<span class='bar' role='img' aria-label='{$us} points to {$theirs}'><i style='--v:{$share}%'></i></span><p>"
            . ($w['ends'] > 0 ? '<b>' . ($us === $theirs ? 'Level' : ($us > $theirs ? 'You lead by ' . ($us - $theirs) : 'They lead by ' . ($theirs - $us))) . '</b>, with ' . face_left($w['ends']) . ' left. It ends ' . date('l j M, H:i', $w['ends']) . '. ' : 'An old war, with no end set: it lasts until one side gives in or breaks. ')
            . ($pot > 0 ? money_formatter($pot) . ' goes to the winner.' : 'Nothing is staked on it.') . '</p>';
        if ($w['stake'] > 0 && !$w['met'] && !$w['ours'] && $w['since'] > time() - MCC_WAR_MEET_HOURS * 3600) {
            echo $may ? '<p>They put ' . money_formatter($w['stake']) . ' on it. Match it and the winner takes both. Leave it, and theirs is still yours if you win.</p>' . yg_form('meet', '<button>Match ' . money_formatter($w['stake']) . '</button>', ['war' => $w['id']]) : "<p class='quiet'>They put " . money_formatter($w['stake']) . ' on it. Yours has a day to match it.</p>';
        }
        if ($w['offered'] !== null) {
            $words = gang_text($w['offered']['surMSG']);
            echo "<p class='yg-offer'><b>They want to surrender.</b>" . ($words !== '' ? " &ldquo;{$words}&rdquo;" : '') . '</p>';
            echo $may ? yg_form('viewsurrenders', "<button name='what' value='accept'>Accept, and win the war</button><button class='ghost' name='what' value='refuse'>Fight on</button>", ['sur' => (int)$w['offered']['surID']], 'yg-row') : "<p class='quiet'>The president has to answer.</p>";
        }
        if (isset($stories[$w['id']])) {
            $s = $stories[$w['id']];
            echo war_foes_show($foes[(int)$them['gangID']], $unfit) . war_people($s, $y['members'], $names);
            echo "<div class='yg-war-cols'><div>" . war_sources($s['from'], $hits[$w['id']] ?? [], $w['rules'], $w['ours'] ? 'a' : 'b') . '</div><div>' . yg_war_story($s, $cities, $names) . '</div></div>';
        }
        if ($w['sent']) {
            echo "<p class='quiet'>You have offered to surrender. It is up to them.</p>";
        } elseif ($may) {
            echo "<details class='yg-give' id='give-in-{$w['id']}'><summary>Offer to surrender</summary>" . yg_form('surrender', "<label for='msg-{$w['id']}'>A word with it</label><input type='text' id='msg-{$w['id']}' name='msg' maxlength='200' /><button class='danger'>Offer to surrender</button>", ['war' => $w['id']], 'yg-fields') . '</details>';
        }
        echo '</section>';
    }
    yg_war_start($y, $may);
    echo "<details class='yg-give' id='war-rules'><summary>How a war is won</summary><ul class='yg-rules'><li>" . MCC_WAR_DAYS . ' days, and the better score takes it. Level is a draw, and stakes go back.</li><li>Beat one of theirs: ' . MCC_FIGHT_RESPECT['mug'] . ' points for a mugging, ' . MCC_FIGHT_RESPECT['hospitalise'] . ' for the hospital, ' . MCC_FIGHT_RESPECT['leave'] . ' for walking away. Beat off one of their attacks: ' . MCC_WAR_HELD
        . '.</li><li>The same one of you beating the same one of them scores ' . MCC_WAR_SAME . ' times a day at most.</li><li>Have at least ' . MCC_WAR_LORRY . '% of a lorry one of them sent, on the night roads: ' . MCC_WAR_SIDE['lorry'] . '. Take a block from one of them: ' . MCC_WAR_SIDE['block'] . '. Those two together count ' . MCC_WAR_SIDE_DAY . ' times a day and ' . MCC_WAR_SIDE_MOST
        . ' times in a war, and once each for any one of theirs.</li><li>Win a night over a precinct against them: ' . MCC_SIEGE_WAR . '.</li><li>Each fight moves respect too. A gang with none left is finished, there and then.</li><li>If they accept your surrender, they have won.</li><li>Everybody in both gangs is told when a war begins, when the lead changes on its last day, and how it ends.</li></ul></details>';
    echo "<p class='yg-line'><a href='pacts.php'>Treaties</a> <a href='spy.php'>Double agents</a></p>";
    $past = gang_old_wars($gid);
    if ($past) {
        echo "<h4>Wars before</h4><ul class='yg-log'>";
        foreach ($past as $p) {
            echo "<li><span><span class='tag " . ($p['won'] === null ? '' : ($p['won'] ? 'good' : 'bad')) . "'>" . ($p['won'] === null ? ($p['how'] === 'off' ? 'Called off' : 'Draw') : ($p['won'] ? 'Won' : 'Lost')) . '</span> ' . e(gang_plain($p['them'])) . ", {$p['score']} to {$p['against']}" . ($p['how'] === 'surrender' ? ', by surrender' : ($p['how'] === 'broken' ? ', to the end' : '')) . ($p['pot'] > 0 && $p['won'] !== null ? ', for ' . money_formatter($p['pot']) : '') . '</span><small>' . yg_when($p['ended']) . '</small></li>';
        }
        echo '</ul>';
    }
    echo "<p><a href='gangwars.php'>Every war in the city</a> &middot; <a href='yourgang.php?action=atklogs'>Your gang's fights</a></p>";
}

/** The map, and the days, folded away. */
function yg_war_story(array $s, array $cities, array $names): string
{
    if (!$s['days']) {
        return "<p class='quiet'>Nobody has drawn blood yet.</p>";
    }
    $who = fn (int $id): string => isset($names[$id]) ? gang_player_link($id, $names[$id]) : 'somebody who is gone';
    [$side, $run] = $s['streak'];
    $o = $side === '' ? '' : '<p>' . ($run > 1 ? ($side === 'us' ? "Your side has won the last {$run} fights." : "They have won the last {$run} fights.") : ($side === 'us' ? 'Your side won the last fight.' : 'They won the last fight.')) . '</p>';
    $o .= '<details open><summary>Day by day</summary>' . "<ol class='yg-days'>";
    $top = max(1, ...array_map(fn (array $d): int => max($d['us'], $d['them']), array_values($s['days'])));
    foreach (array_slice(array_reverse($s['days'], true), 0, 7, true) as $date => $d) {
        $o .= '<li><span>' . date('D j', strtotime($date)) . "</span><span class='yg-pair'><b>{$d['us']}</b><i style='--v:" . round(100 * $d['us'] / $top) . "%'></i><i class='them' style='--v:" . round(100 * $d['them'] / $top) . "%'></i><b>{$d['them']}</b></span>" . ($d['best'] !== null ? '<small>Best: ' . $who((int)$d['best'][0]) . ", {$d['best'][1]}</small>" : '') . '</li>';
    }
    return $o . "</ol></details><details><summary>Where it has been fought</summary><div class='yg-mapbox'>" . gang_war_map($cities, $s['cities']) . "</div><p class='quiet yg-small'>Yours first, then theirs. Gold where you are ahead.</p></details>";
}

/* ---- starting one ---- */

/** What has been asked of the gang, and whom it could declare on, with the reasons before the button. */
function yg_war_start(array $y, bool $may): void
{
    $gid = (int)$y['gang']['gangID'];
    $bars = $may ? war_bars($gid) : [];
    foreach ($may ? array_filter(array_column($bars, 'row'), fn (array $r): bool => $r['ask'] !== null && (int)$r['asker'] !== $gid) : war_asked($gid) as $q) {
        echo "<section class='yw-ask'>" . gang_crest((int)$q['gangID'], gang_plain($q['gangNAME']), gang_plain($q['gangPREF']), 44) . '<div><h4>' . gang_link($q) . ' ask for a war</h4><p>' . ($may ? 'Their strength is ' . number_format(max(MCC_WAR_FLOOR, (int)$q['strength'])) . ', and yours is ' . number_format(max(MCC_WAR_FLOOR, (int)$q['mine'])) . '. ' : '') . 'Nothing would be staked on it. ' . ($may ? 'Leave it' : 'If nobody answers') . ', and it lapses ' . date('l, H:i', (int)$q['until']) . '.</p>'
            . ($may ? yg_form('war_answer', "<button name='what' value='yes'>Agree to it</button><button class='ghost' name='what' value='no'>Say no</button>", ['ask' => (int)$q['ask']], 'yg-row') : "<p class='quiet'>Whoever may declare a war has to answer.</p>") . '</div></section>';
    }
    if (!$may) {
        return;
    }
    if (!$bars) {
        echo "<h4>Declare war</h4><p class='quiet'>There is nobody left to declare it on.</p>";
        return;
    }
    $mine = reset($bars)['mine'];
    $near = fn (array $a, array $b): int => abs(log($a['strength'] / $mine)) <=> abs(log($b['strength'] / $mine)) ?: $a['id'] <=> $b['id'];
    $free = array_filter($bars, fn (array $b): bool => $b['why'] === null);
    $not = array_filter($bars, fn (array $b): bool => $b['why'] !== null);
    usort($free, $near);
    usort($not, $near);
    echo "<section class='yw-start' id='declare'><h4>Declare war</h4><p>Your strength is <b>" . number_format($mine) . '</b>: the levels of everybody seen in the last two weeks, added up. You can declare on a gang from ' . number_format(max(MCC_WAR_FLOOR, (int)ceil($mine * MCC_WAR_LEAST))) . ' to ' . number_format((int)floor($mine * MCC_WAR_MOST))
        . ' that is more than two weeks old, and on the same one again two weeks after the last. Residents have to be at least ' . number_format(max(MCC_WAR_FLOOR, (int)ceil($mine * MCC_WAR_LEAST_RESIDENT))) . '.</p>';
    $line = fn (array $b, string $under = ''): string => gang_crest($b['id'], $b['name'], gang_plain($b['row']['gangPREF']), 32) . '<span><b>' . e($b['name']) . '</b><small>' . ($under !== '' ? $under : 'Strength ' . number_format($b['strength']) . ', ' . number_format((int)$b['row']['gangRESPECT']) . ' respect') . ($b['pact'] ? '. You have a treaty with them: this breaks it, and costs your bond' : '') . '</small></span>';
    if ($free) {
        $list = '';
        foreach (array_slice($free, 0, MCC_WAR_LIST) as $b) {
            $list .= "<label class='yw-pick'><input type='radio' name='gang' value='{$b['id']}' required />" . $line($b) . '</label>';
        }
        $rest = '';
        foreach (array_slice($free, MCC_WAR_LIST, 60) as $b) {
            $rest .= "<label class='yw-pick'><input type='radio' name='gang' value='{$b['id']}' required />" . $line($b) . '</label>';
        }
        echo yg_form('declare', "<fieldset class='yw-picks'><legend>On</legend>{$list}" . ($rest !== '' ? "<details><summary>Further from your strength</summary>{$rest}</details>" : '') . "</fieldset><div class='yg-row'><label for='war-stake'>Stake</label><input type='text' inputmode='numeric' id='war-stake' name='stake' placeholder='0' autocomplete='off' /><button class='danger'>Declare war</button></div>")
            . "<p class='quiet yg-small'>It lasts " . MCC_WAR_DAYS . ' days. A stake leaves the vault now and goes to whoever wins. They have a day to match it. Everybody in both gangs is told.</p>';
    } else {
        echo "<p>There is nobody in range just now.</p>";
    }
    if ($not) {
        echo '<details' . ($free ? '' : ' open') . "><summary>Whom you cannot, and why</summary><ul class='yw-bars'>";
        foreach (array_slice($not, 0, 30) as $b) {
            echo '<li>' . $line($b, e($b['why'])) . ($b['row']['ask'] !== null ? "<small class='act'>" . ((int)$b['row']['asker'] === $gid ? 'Asked' : 'Asking you') . '</small>' : ($b['ask'] ? yg_form('war_ask', "<button class='ghost'>Ask them</button>", ['gang' => $b['id']]) : '')) . '</li>';
        }
        echo '</ul>' . (count($not) > 30 ? '<p class="quiet">And ' . (count($not) - 30) . ' further off.</p>' : '') . "<p class='quiet yg-small'>If you ask and they agree, the war begins, with nothing staked on it.</p></details>";
    }
    echo '</section>';
}

function yg_do_war_ask(int $gang, int $me): string
{
    $r = war_ask($gang, $me, in_int('gang', 0, $_POST));
    return yg_said($r, 'They have been asked', e($r['name'] ?? '') . ' have ' . MCC_WAR_ASK_DAYS . ' days to say yes or no.', 'info');
}

function yg_do_war_answer(int $gang, int $me): string
{
    $yes = in_choice('what', ['yes', 'no'], 'no', $_POST) === 'yes';
    $r = war_answer($gang, $me, in_int('ask', 0, $_POST), $yes);
    $name = e($r['name'] ?? '');
    return $yes ? yg_said($r, 'It is war', "You and {$name} have agreed on it. " . MCC_WAR_DAYS . ' days, from now.', 'lose') : yg_said($r, 'Not this time', "{$name} have had their answer.", 'info');
}

/* ---- what is on tonight ---- */

/** What the front page of a gang asks of the tables, in one question: its rooms, the cities it holds, and what is on tonight. */
function war_night_book(int $gid, int $who): array
{
    global $db;
    // the operation, the night and the next lorries to leave, in one question: s_* is the night and r_* the lorries
    return once("tonight_{$gid}_{$who}", fn (): array => $db->row("SELECT (SELECT GROUP_CONCAT(CONCAT(`w`.`room`, ':', `w`.`level`)) FROM `v4_gang_rooms` AS `w` WHERE `w`.`gang` = `z`.`gang`) AS `rooms`,
            (SELECT GROUP_CONCAT(`c`.`cityname` ORDER BY `c`.`cityminlevel` SEPARATOR '|') FROM `v3_turf` AS `t` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`city` WHERE `t`.`week` = ? AND `t`.`gang` = `z`.`gang` AND `t`.`points` >= ?
                AND NOT EXISTS (SELECT 1 FROM `v3_turf` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`week` = `t`.`week` AND `x`.`city` = `t`.`city` AND (`x`.`points` > `t`.`points` OR `x`.`points` = `t`.`points` AND `x`.`gang` < `t`.`gang`))) AS `held`,
            `o`.`id`, `o`.`plan`, `o`.`name`, `o`.`state`, `o`.`at`, (SELECT COUNT(*) FROM `v4_op_crew` AS `c` WHERE `c`.`op` = `o`.`id`) AS `n`, EXISTS (SELECT 1 FROM `v4_op_crew` AS `c` WHERE `c`.`op` = `o`.`id` AND `c`.`userid` = ?) AS `me`,
            `s`.`id` AS `s_id`, `s`.`a` AS `s_a`, `s`.`a_name` AS `s_an`, `s`.`b_name` AS `s_bn`, `s`.`state` AS `s_state`, `s`.`starts` AS `s_starts`, (SELECT COUNT(*) FROM `v4_siege_men` AS `m` WHERE `m`.`siege` = `s`.`id` AND `m`.`side` = IF(`s`.`a` = `z`.`gang`, 'a', 'b')) AS `s_n`,
            EXISTS (SELECT 1 FROM `v4_siege_men` AS `m` WHERE `m`.`siege` = `s`.`id` AND `m`.`userid` = ? AND `m`.`side` = IF(`s`.`a` = `z`.`gang`, 'a', 'b')) AS `s_me`,
            `r`.`id` AS `r_id`, `r`.`plan` AS `r_plan`, `r`.`leaves` AS `r_leaves`, (SELECT COUNT(*) FROM `v4_convoy_crew` AS `v` WHERE `v`.`run` = `r`.`id` AND `v`.`wait` = 0) AS `r_n`, EXISTS (SELECT 1 FROM `v4_convoy_crew` AS `v` WHERE `v`.`run` = `r`.`id` AND `v`.`userid` = ?) AS `r_me`,
            (SELECT COUNT(*) FROM `v4_convoy_runs` AS `x` WHERE `x`.`gang` = `z`.`gang` AND `x`.`state` = 'plan' AND `x`.`share` = 'gang') AS `r_all`
        FROM (SELECT ? AS `gang`) AS `z` LEFT JOIN `v4_gang_ops` AS `o` ON `o`.`gang` = `z`.`gang` AND `o`.`live` = 1 LEFT JOIN `v4_sieges` AS `s` ON `s`.`id` = (SELECT MAX(`x`.`id`) FROM `v4_sieges` AS `x` WHERE `x`.`state` IN ('called', 'on') AND (`x`.`a` = ? OR `x`.`b` = ?))
            LEFT JOIN `v4_convoy_runs` AS `r` ON `r`.`id` = (SELECT `x`.`id` FROM `v4_convoy_runs` AS `x` WHERE `x`.`gang` = ? AND `x`.`state` = 'plan' AND `x`.`share` = 'gang' ORDER BY `x`.`leaves`, `x`.`id` LIMIT 1)", [turf_week(), MCC_TURF_MIN_POINTS, $who, $who, $who, $gid, $gid, $gid, $gid]) ?? []);
}

/** Everything the whole gang can be part of now: rows of ['icon', 'title' => HTML, 'line' => HTML, 'to' => address, 'button', 'hot' => it wants this member]. One query, whatever there is. */
function war_night_rows(array $y): array
{
    global $db, $userid;
    $gid = (int)$y['gang']['gangID'];
    $h = $y['house'];
    $out = [];
    foreach (array_slice($y['wars'], 0, 3) as $w) {
        [$us, $them] = [$w['score'], $w['against']];
        $out[] = ['icon' => 'swords', 'title' => 'War with ' . gang_link($w['them']), 'line' => ($us === $them ? "Level at {$us}" : ($us > $them ? 'You lead by ' . ($us - $them) : 'They lead by ' . ($them - $us))) . ($w['ends'] > 0 ? ', ' . face_left($w['ends']) . ' left' : ''),
            'to' => "yourgang.php?action=warview#war-{$w['id']}", 'button' => 'Whom to hit', 'hot' => $w['ends'] > 0 && $w['ends'] < time() + MCC_WAR_LAST];
    }
    $op = war_night_book($gid, (int)$userid);
    if ($op['s_id'] !== null) {
        $side = (int)$op['s_a'] === $gid ? 'a' : 'b';
        $left = max(0, MCC_SIEGE_FIELD - (int)$op['s_n']);
        $in = (int)$op['s_me'] === 1;
        $name = e(gang_plain($op[$side === 'a' ? 's_bn' : 's_an']));
        $on = $op['s_state'] === 'on' || (int)$op['s_starts'] <= time();                 // whoever is there is there: nobody signs on now
        $out[] = ['icon' => 'shield', 'title' => ($name !== '' ? "A night against {$name}" : 'A night over a precinct'), 'line' => ($on ? 'It is being fought now' : date('l, H:i', (int)$op['s_starts'])) . '. ' . ($in ? 'You are standing. ' : '') . ($on ? yg_plural((int)$op['s_n'], 'of yours is', 'of yours are') . ' there' : ($left > 0 ? yg_plural($left, 'place', 'places') . ' left' : 'No places left')),
            'to' => "siege.php?night={$op['s_id']}", 'button' => $on ? 'Go there' : ($in || $left === 0 ? 'The plan' : 'Stand with them'), 'hot' => $on ? $in : !$in && $left > 0];
    }
    if ($op['r_id'] !== null) {
        $left = max(0, convoy_room_for((json_decode((string)$op['r_plan'], true) ?: [])['cars'] ?? []) - (int)$op['r_n']);
        $in = (int)$op['r_me'] === 1;
        $more = (int)$op['r_all'] - 1;
        $out[] = ['icon' => 'car', 'title' => 'Lorries on the night roads', 'line' => 'Loading until ' . date('H:i', (int)$op['r_leaves']) . '. ' . ($in ? 'You are in. ' : '') . ($left > 0 ? yg_plural($left, 'share', 'shares') . ' left' : 'All shares are taken') . ($more > 0 ? ". And {$more} more loading" : ''),
            'to' => $more > 0 ? 'convoy.php' : "convoy.php?r={$op['r_id']}", 'button' => $in || $left === 0 ? 'Look' : 'Put money on it', 'hot' => !$in && $left > 0];
    }
    if ((int)$y['gang']['gangCRIME'] > 0 && $y['gang']['ocNAME'] !== null) {
        $out[] = ['icon' => 'mask', 'title' => 'The next operation', 'line' => e(gang_plain($y['gang']['ocNAME'])) . ', ' . ((int)$y['gang']['gangCHOURS'] > 0 ? yg_plural((int)$y['gang']['gangCHOURS'], 'hour', 'hours') . ' to go' : 'any minute now'), 'to' => 'yourgang.php?action=crimes', 'button' => 'Look', 'hot' => false];
    }
    $plan = $op['id'] === null ? null : syn_plan($op['plan']);
    if ($plan !== null) {
        $left = max(0, count($plan['crew']) - (int)$op['n']);
        $in = (int)$op['me'] === 1;
        $crew = $op['state'] === 'crew';
        $out[] = ['icon' => 'mask', 'title' => 'Organised crime: ' . e($op['name']), 'line' => ($in ? 'You are in. ' : '') . ['crew' => ($left > 0 ? yg_plural($left, 'place', 'places') . ' left. ' : '') . 'They close in ', 'prep' => 'Getting ready. It happens in ', 'night' => 'Happening now. The crew decides in '][$op['state']] . gang_clock((int)$op['at']),
            'to' => 'yourgang.php?action=crimes', 'button' => $crew && !$in && $left > 0 ? 'Take a place' : ($in && !$crew ? 'Your part' : 'Look'), 'hot' => $crew && !$in && $left > 0 || $in && $op['state'] === 'night'];
    }
    if ($h['t_id'] !== null && ($m = table_book()[$h['t_matter']] ?? null) !== null) {
        $said = $h['my_way'] !== null;
        $out[] = ['icon' => 'megaphone', 'title' => table_text($m[0], (int)$h['t_seed'], $h), 'line' => ($said ? 'You have said your piece. It is settled ' : 'It is on the table, and nobody has heard from you. It is settled ') . date('l, H:i', (int)$h['t_until']), 'to' => 'yourgang.php?action=table', 'button' => $said ? 'Look' : 'Have your say', 'hot' => !$said];
    }
    usort($out, fn (array $a, array $b): int => $b['hot'] <=> $a['hot']);
    return $out;
}

function yg_tonight(array $y): string
{
    $rows = war_night_rows($y);
    $o = "<section class='yw-tonight'><h4>On tonight</h4>";
    if (!$rows) {
        // only what this member has the say to begin; a lorry anybody can send
        $may = array_filter(["<a href='yourgang.php?action=crimes'>plan an operation</a>" => gang_can($y['powers'], 'jobs'), "<a href='convoy.php?see=send'>send a lorry</a>" => true,
            "<a href='siege.php'>call a night</a>" => gang_can($y['powers'], 'war'), "<a href='yourgang.php?action=warview#declare'>find somebody to be at war with</a>" => gang_can($y['powers'], 'war')]);
        $last = array_key_last($may);
        return $o . "<p class='quiet'>Nothing yet. You can " . (count($may) > 1 ? implode(', ', array_slice(array_keys($may), 0, -1)) . ' or ' : '') . $last . '.</p></section>';
    }
    $o .= '<ul>';
    foreach ($rows as $r) {
        $o .= '<li>' . ui_icon($r['icon'], 24) . "<div><b>{$r['title']}</b><small>{$r['line']}</small></div><a class='btn" . ($r['hot'] ? '' : ' ghost') . "' href='{$r['to']}'>{$r['button']}</a></li>";
    }
    return $o . '</ul></section>';
}
