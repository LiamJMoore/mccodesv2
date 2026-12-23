<?php
declare(strict_types=1);

/**
 * What anybody can see of a gang at work, on its public page (gangs.php): the wars it is in and how they stand, the wars
 * it has fought, and the roll it is on.
 *
 * All of it is known in the street already: the score and the stake are on gangwars.php, and both sides see who is fighting.
 * What is not shown is what only the war room has: where the fights were, when, who lost them, and any offer to surrender.
 */
const MCC_FACE_WARS = 2;                   // wars told in full; the rest are a line each
const MCC_FACE_BEST = 3;                   // fighters named on each side

/** "3 days 4 hours", for a time that is coming. */
function face_left(int $until): string
{
    $s = max(0, $until - time());
    [$d, $h, $m] = [intdiv($s, 86400), intdiv($s, 3600) % 24, intdiv($s, 60) % 60];
    return $d > 0 ? yg_plural($d, 'day', 'days') . ($h > 0 ? ' ' . yg_plural($h, 'hour', 'hours') : '') : gang_clock($until);
}

/** Who is doing the work in the first of these wars (from gang_wars()): war => ['us' => [player => what they have done], 'them' => ...]. */
function face_best(array $wars): array
{
    $told = array_slice($wars, 0, MCC_FACE_WARS);
    $hits = gang_war_hits(array_column($told, 'id'));
    $best = [];
    foreach ($told as $w) {
        $best[$w['id']] = ['us' => [], 'them' => []];
        foreach (gang_war_story($hits[$w['id']] ?? [], $w['ours'])['people'] as $who => $p) {
            $side = $p['ours'] ? 'us' : 'them';
            if ($p['points'] > 0 && count($best[$w['id']][$side]) < MCC_FACE_BEST) {
                $best[$w['id']][$side][abs((int)$who)] = $p;
            }
        }
    }
    return $best;
}

/** The gang's wars as a scoreboard. $best is from face_best(), $names the names of everybody in it: player => name. Call people_prime() with them first. */
function face_wars(array $g, array $wars, array $best, array $names): string
{
    if (!$wars) {
        return '';
    }
    $gid = (int)$g['gangID'];
    $told = array_slice($wars, 0, MCC_FACE_WARS);
    $fighters = function (array $people) use ($names): string {
        $o = '';
        foreach ($people as $id => $p) {
            $o .= isset($names[$id]) ? '<li>' . art_face_img($id, 32) . "<span><a href='viewuser.php?u={$id}'>" . plate_name($id, $names[$id]) . '</a><small>' . yg_plural($p['points'], 'point', 'points') . ', ' . yg_plural($p['wins'], 'win', 'wins') . '</small></span></li>' : '';
        }
        return $o !== '' ? "<ol>{$o}</ol>" : "<p class='quiet'>Nobody has landed one yet.</p>";
    };
    $o = "<section class='board-war'><h4>" . (count($wars) === 1 ? 'At war' : 'At war with ' . count($wars)) . '</h4>';
    foreach ($told as $w) {
        [$us, $theirs, $them] = [$w['score'], $w['against'], $w['them']];
        $name = gang_plain($them['gangNAME']);
        [$f1, $m1] = gang_colours($gid);
        [$f2, $m2] = gang_colours((int)$them['gangID']);
        $share = $us + $theirs > 0 ? (int)round(100 * $us / ($us + $theirs)) : 50;
        $pot = $w['stake'] * ($w['met'] ? 2 : 1);
        $lead = $us === $theirs ? ($us === 0 ? 'No blood yet' : 'Level') : e($us > $theirs ? gang_plain($g['gangNAME']) : $name) . ' lead by ' . number_format(abs($us - $theirs));
        $o .= "<article class='war-card' style='--f1:{$f1};--m1:{$m1};--f2:{$f2};--m2:{$m2}'><div class='war-top'><span>" . gang_crest($gid, gang_plain($g['gangNAME']), gang_plain($g['gangPREF']), 60) . '<b>' . number_format($us) . "</b></span><p><b>{$lead}</b><small>" . ($w['ends'] > 0 ? face_left($w['ends']) . ' left' : 'No end set') . '</small></p><span><b>' . number_format($theirs) . '</b>' . gang_crest((int)$them['gangID'], $name, gang_plain($them['gangPREF']), 60) . "</span></div>
<span class='war-bar' role='img' aria-label='{$us} points to {$theirs}'><i style='width:{$share}%'></i></span>
<p class='war-names'><span>" . e(gang_plain($g['gangNAME'])) . "</span><a href='gangs.php?action=view&amp;ID={$them['gangID']}'>" . gang_show($them['gangNAME']) . "</a></p>
<div class='war-best'>" . $fighters($best[$w['id']]['us']) . $fighters($best[$w['id']]['them']) . '</div><p class="quiet">' . ($w['ours'] ? 'They declared it.' : 'It was declared on them.') . ' ' . ($pot > 0 ? '<b>' . money_formatter($pot) . '</b> goes to whoever wins.' : 'Nothing is staked on it but the name.') . '</p></article>';
    }
    $more = array_slice($wars, MCC_FACE_WARS);
    if ($more) {
        $o .= "<ul class='war-more'>";
        foreach ($more as $w) {
            $o .= '<li>With ' . gang_link($w['them']) . ', ' . number_format($w['score']) . ' to ' . number_format($w['against']) . '</li>';
        }
        $o .= '</ul>';
    }
    return $o . '</section>';
}

/** Wars that are over. $old is from gang_old_wars(). */
function face_old_wars(array $old): string
{
    if (!$old) {
        return '';
    }
    $o = "<section class='war-old'><h4>Wars they have fought</h4><ul>";
    foreach ($old as $w) {
        $word = $w['won'] === null ? 'Drawn' : ($w['won'] ? 'Won' : 'Lost');
        $o .= "<li><span class='tag" . ($w['won'] === null ? '' : ($w['won'] ? ' good' : ' bad')) . "'>{$word}</span><span>" . gang_show($w['them']) . '<small>' . (['surrender' => 'By surrender, ', 'broken' => 'To the finish, ', 'off' => 'Called off, '][$w['how']] ?? '') . date('j M Y', $w['ended']) . '</small></span><b>' . number_format($w['score']) . '<i>to</i>' . number_format($w['against']) . '</b></li>';
    }
    return $o . '</ul></section>';
}

/** The roll a gang is on, for people outside it, and the longest it has had, as gang_roll_seen() gives them. */
function face_roll(?array $roll, ?array $best): string
{
    $record = $best === null ? '' : ((int)$best['id'] === ($roll['id'] ?? 0) ? 'It is the longest they have had.' : 'Their longest is <b>' . intdiv((int)$best['quarters'], MCC_ROLL_FULL) . '</b>, on ' . date('j M Y', (int)$best['last']) . ((int)$best['people'] > 0 ? ', with ' . yg_plural((int)$best['people'], 'person', 'people') . ' in it.' : '.'));
    if ($roll !== null && $roll['count'] >= 2) {
        return "<section class='face-roll on'><h4>On a roll</h4><p><b class='face-n'>{$roll['count']}</b><span>wins in a row, and " . gang_clock($roll['until']) . " before it goes cold.</span></p>" . ($record !== '' ? "<p>{$record}</p>" : '') . '</section>';
    }
    return $record === '' ? '' : "<section class='face-roll'><h4>On a roll</h4><p>Not just now. {$record}</p></section>";
}
