<?php
declare(strict_types=1);

/**
 * LMCodes: what pacts.php looks like: who stands with whom as a table with everybody seated round it, a treaty as the sheet of
 * paper it is, with its clauses and two seals, and the book of promises.
 */
const MCC_PACT_SEATS = 14;                 // gangs at the table at once
const MCC_PACT_WHY = ['war' => 'No war', 'blocks' => 'Hands off the blocks', 'arms' => 'A call to arms', 'spies' => 'No spies', 'cut' => 'A share of the streets', 'dowry' => 'The dowry', 'word' => 'Their word', 'notice' => 'Fair notice'];

/** A form of the page. All of them share one token. */
function pact_form(string $do, string $inner, array $hidden = [], string $class = ''): string
{
    static $token = null;
    $token ??= request_csrf_code('pacts');
    return play_form('pacts.php', 'pacts', $inner, ['do' => $do] + $hidden, $class, $token);
}

/** A blob of wax with a gang's letters in it. Broken in two once the treaty is. */
function pact_seal(int $gang, string $name, bool $broken = false): string
{
    [$field] = gang_colours($gang);
    $r = art_random($gang * 31 + 7);
    $d = '';
    for ($i = 0; $i < 14; $i++) {
        $a = $i / 14 * 2 * M_PI;
        $rad = 27 + $r(0, 50) / 10;
        $d .= ($i ? 'L' : 'M') . round(34 + cos($a) * $rad, 1) . ' ' . round(34 + sin($a) * $rad, 1);
    }
    return "<svg class='wax" . ($broken ? ' cracked' : '') . "' viewBox='0 0 68 68' width='68' height='68' aria-hidden='true'><path d='{$d}Z' fill='{$field}' stroke='{$field}' stroke-width='5' stroke-linejoin='round'/><circle cx='34' cy='34' r='21' fill='none' stroke='#000' stroke-opacity='.28' stroke-width='2'/><text x='34' y='43' text-anchor='middle' font-family='Big Shoulders,Arial Narrow,sans-serif' font-weight='900' font-size='25' fill='#fff' fill-opacity='.86'>"
        . gang_letters($name, '') . '</text>' . ($broken ? "<path d='M40 -2L30 20L40 32L27 48L36 70' fill='none' stroke='#EDE6D2' stroke-width='4.5'/>" : '') . '</svg>';
}

/**
 * A treaty on paper. $gang is whoever is reading, 0 for a stranger; $under is what goes below it (buttons), as HTML.
 */
function pact_paper(array $p, int $gang, string $under = ''): string
{
    $me = pact_side($p, $gang);
    [$a, $b] = [gang_plain($p['a_name']), gang_plain($p['b_name'])];
    $broken = $p['how'] === 'broken';
    $o = "<article class='paper" . ($broken ? ' torn' : '') . "' id='pact-{$p['id']}'><header><h4>" . e($a) . ' <span>and</span> ' . e($b) . '</h4><p>' . match (true) {
        $p['state'] === 'offer' => 'Offered ' . talk_ago((int)$p['offered']) . ", for {$p['length']} days. Not signed.",
        $p['state'] === 'on' && $p['notice'] !== '' => e($p['notice'] === 'a' ? $a : $b) . ' gave notice. It holds until ' . date('l j F, H:i', (int)$p['ends']) . '.',
        $p['state'] === 'on' => 'Signed ' . date('j F', (int)$p['signed']) . ', and in force until ' . date('l j F, H:i', (int)$p['ends']) . '.',
        default => date('j F', (int)$p['signed']) . ' to ' . date('j F', (int)$p['ended']) . '.',
    } . ((int)$p['hidden'] && $p['state'] !== 'over' ? ' <b>A quiet one: it is nobody else\'s business.</b>' : '') . '</p></header><ol>';
    foreach (pact_terms($p) as $k => $v) {
        $o .= '<li' . ($broken && $p['broke_term'] === $k ? " class='gone'" : '') . '>' . e(pact_clause($p, $k, $v)) . '</li>';
    }
    if ((int)$p['dowry'] > 0) {
        $o .= '<li>' . e(($p['payer'] === 'a' ? $a : $b) . ' gives a dowry of ' . money_formatter((int)$p['dowry']) . '. The city keeps it until the treaty has run, and then it is ' . ($p['payer'] === 'a' ? $b : $a) . '\'s.') . '</li>';
    }
    $cost = intdiv((int)$p['bond'] * (int)$p['penalty'], 100);
    $o .= '<li>' . ((int)$p['bond'] > 0 ? 'Each of us puts up ' . money_formatter((int)$p['bond']) . ', which the city holds. Whoever breaks this loses ' . money_formatter($cost) . ' of it to the other.' : 'There is no bond. Whoever breaks this loses only their name.') . '</li></ol>';
    if ($broken) {
        $o .= '<p class="verdict">Broken by ' . e($p['broke'] === 'a' ? $a : $b) . '.' . ((int)$p['paid'] > 0 ? ' ' . money_formatter((int)$p['paid']) . ($p['broke_term'] === 'spies' ? ' was forfeit.' : ' went across.') : '') . '</p>';
    }
    $signed = $p['state'] !== 'offer';
    return $o . "<div class='seals'>" . pact_seal((int)$p['a'], $a, $broken && $p['broke'] === 'a') . ($signed ? pact_seal((int)$p['b'], $b, $broken && $p['broke'] === 'b') : "<span class='unsealed'>" . ($me === 'b' ? 'Your seal' : 'Their seal') . '</span>') . '</div>' . ($under !== '' ? "<footer>{$under}</footer>" : '') . '</article>';
}

/** Everybody round a table, and the lines between them. $seats: rows of gangs; $lines: [a, b, kind], kind 'pact', 'quiet', 'war' or 'broken'. */
function pact_map(array $seats, array $lines, int $mine): string
{
    $n = count($seats);
    $at = [];
    foreach (array_values($seats) as $i => $g) {
        $t = M_PI / 2 + 2 * M_PI * $i / max(1, $n);                      // the first of them, yours if you have one, sits nearest
        $at[(int)$g['gangID']] = [round(50 + 39 * cos($t), 2), round(48 + 36 * sin($t), 2)];
    }
    $svg = '';
    $words = [];
    $say = ['pact' => 'have a treaty', 'quiet' => 'have a quiet treaty', 'war' => 'are at war', 'broken' => 'had one, and it was broken'];
    foreach ($lines as [$a, $b, $kind]) {
        if (isset($at[$a], $at[$b])) {
            [$x, $y] = [50 + (($at[$a][0] + $at[$b][0]) / 2 - 50) * 0.45, 48 + (($at[$a][1] + $at[$b][1]) / 2 - 48) * 0.45];
            $svg .= "<path class='l-{$kind}' d='M{$at[$a][0]} {$at[$a][1]}Q" . round($x, 1) . ' ' . round($y, 1) . " {$at[$b][0]} {$at[$b][1]}'/>";
            $words[] = '<li>' . e(gang_plain($seats[$a]['gangNAME']) . ' and ' . gang_plain($seats[$b]['gangNAME']) . ' ' . $say[$kind]) . '</li>';
        }
    }
    $o = "<figure class='table-map'><div class='felt'><svg viewBox='0 0 100 100' preserveAspectRatio='none' aria-hidden='true'><ellipse class='cloth' cx='50' cy='48' rx='30' ry='26'/>{$svg}</svg>";
    foreach ($seats as $id => $g) {
        $name = gang_plain($g['gangNAME']);
        $o .= "<a class='seat" . ($id === $mine ? ' mine' : (resident_named($name) ? '' : ' real')) . "' style='left:{$at[$id][0]}%;top:{$at[$id][1]}%' href='pacts.php?gang={$id}#book'>" . gang_crest($id, $name, gang_plain((string)$g['gangPREF']), 40) . '<span>' . e($name) . '</span></a>';
    }
    return $o . "</div><figcaption><span class='k-pact'>Treaty</span><span class='k-war'>War</span><span class='k-broken'>Broken lately</span>" . (array_filter($lines, fn (array $l): bool => $l[2] === 'quiet') ? "<span class='k-quiet'>Quiet, and known to you</span>" : '') . "</figcaption>" . ($words ? "<ul class='sr-only'>" . implode('', $words) . '</ul>' : '') . '</figure>';
}

/** The residents' gangs that are not at the table, in a line. $gangs: rows. */
function pact_others(array $gangs): string
{
    return !$gangs ? '' : "<p class='pact-others'>Not at the table, and run by residents: " . implode(', ', array_map(fn (array $g): string => "<a href='pacts.php?gang={$g['gangID']}#book'>" . e(resident_plain(gang_plain($g['gangNAME']))) . '</a>', $gangs)) . '.</p>';
}

/** The form a treaty is drafted on. $rivals: gangs to offer it to; $vault is what a quarter is taken of. */
function pact_draft_form(array $rivals, int $vault, int $to): string
{
    $most = min(MCC_PACT_BOND_MAX, intdiv(max(0, $vault) * MCC_PACT_SHARE, 100));
    $list = '';
    foreach ($rivals as $g) {
        $list .= "<option value='{$g['gangID']}'" . ((int)$g['gangID'] === $to ? ' selected' : '') . '>' . e(gang_plain($g['gangNAME'])) . '</option>';
    }
    if ($list === '') {
        return "<p class='quiet'>There is nobody to sign with.</p>";
    }
    $tick = fn (string $k): string => "<label class='clause'><input type='checkbox' name='{$k}' value='1' /><span><b>" . MCC_PACT_TERMS[$k][0] . '</b><small>' . e(MCC_PACT_TERMS[$k][1]) . '</small></span></label>';
    $opts = function (string $name, array $all, mixed $on): string {
        $o = "<select name='{$name}' id='pf-{$name}'>";
        foreach ($all as $v => $word) {
            $o .= "<option value='{$v}'" . ((string)$v === (string)$on ? ' selected' : '') . ">{$word}</option>";
        }
        return $o . '</select>';
    };
    return pact_form('offer', "<label for='pf-to'>With</label><select id='pf-to' name='to' required><option value=''>Choose a gang</option>{$list}</select><fieldset><legend>We promise each other</legend>" . $tick('war') . $tick('blocks') . $tick('spies')
        . "<label class='clause pick'><span><b>To come when called</b><small>To be at war with the same people within " . MCC_PACT_CALL_HOURS . ' hours, or break the treaty</small></span>' . $opts('arms', ['' => 'No', 'def' => 'If war is declared on us', 'any' => 'In any war'], '') . "</label><label class='clause pick'><span><b>A share of the streets</b><small>Of what the blocks bring a vault each Monday</small></span>" . $opts('cut', ['0' => 'No', '5' => '5%', '10' => '10%', '20' => '20%'], '0') . $opts('cut_by', ['us' => 'We pay them', 'them' => 'They pay us'], 'us')
        . "</label></fieldset><fieldset class='sums'><legend>And to make sure of it</legend><label for='pf-days'>It lasts" . $opts('days', ['7' => '7 days', '14' => '14 days', '28' => '28 days'], '14') . "</label><label for='pf-bond'>A bond from each of us<input type='text' inputmode='numeric' id='pf-bond' name='bond' placeholder='0' autocomplete='off' /></label><label for='pf-penalty'>Breaking it costs" . $opts('penalty', ['100' => 'All of the bond', '50' => 'Half of it', '25' => 'A quarter of it'], '100')
        . "</label><label for='pf-dowry'>A dowry<input type='text' inputmode='numeric' id='pf-dowry' name='dowry' placeholder='0' autocomplete='off' /></label><label for='pf-dowry_by'>Given by" . $opts('dowry_by', ['us' => 'Us', 'them' => 'Them'], 'us') . "</label></fieldset><p class='quiet'>A bond comes back when the treaty ends. A dowry goes to the other side. What you put up may come to " . money_formatter($most) . " at most, a quarter of your vault, and it leaves when they sign.</p><label class='clause'><input type='checkbox' name='hidden' value='1' /><span><b>Keep it quiet</b><small>Nobody outside sees it until it ends, is broken, or somebody writes home about it</small></span></label><button class='big'>Send it across</button>", [], 'draft');
}

/** What became of a gang's promises. $rows from v4_pact_book, latest first. */
function pact_book_html(array $rows, bool $names): string
{
    $o = "<ol class='book'>";
    foreach ($rows as $r) {
        $kept = (int)$r['kept'] === 1;
        $o .= "<li class='" . ($kept ? 'kept' : 'broke') . "'><time>" . date('j M Y', (int)$r['at']) . "</time><span class='mark'>" . ui_icon($kept ? 'check' : 'alert', 20) . ($kept ? 'Kept' : 'Broken') . '</span><p>' . ($names ? "<a href='pacts.php?gang={$r['gang']}#book'>" . e(gang_plain($r['gang_name'])) . '</a>, to ' : 'To ') . e(gang_plain($r['other_name'])) . '. <b>' . (MCC_PACT_WHY[$r['term']] ?? 'Their word') . '</b>. ' . e($r['note']) . '.</p></li>';
    }
    return $o . '</ol>';
}

/** For a gang's own page (gangs.php): how it keeps its word, in a line, with the way to the book. '' if it has never promised anything. */
function pact_record_line(int $gang, ?array $w = null): string
{
    $w ??= pact_word($gang);
    if ($w['kept'] + $w['broken'] === 0) {
        return "<p class='quiet gang-word'>They have never promised anybody anything. <a href='pacts.php?gang={$gang}'>Treaties</a></p>";
    }
    return "<p class='gang-word'><a href='pacts.php?gang={$gang}#book'>" . number_format($w['kept']) . ($w['kept'] === 1 ? ' promise' : ' promises') . ' kept, ' . number_format($w['broken']) . ' broken</a></p>';
}
