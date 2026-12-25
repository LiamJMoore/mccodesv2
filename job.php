<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: your job. Find one, work a shift, climb the ladder, leave; ?see=record is the book of where you have been. The rules are in
 * engine/mods/Work.php, Careers.php and CareerFolk.php, the drawings in CareersArt.php.
 */
$jobquery = 1;
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
$stat = fn (string $s): string => $s === 'IQ' ? 'iq' : $s;
$do = in_choice('do', ['join', 'promote', 'quit', 'start', 'act', 'offer', 'poach', 'fork', 'piece', 'mate'], '', $_POST);
/** The scene of leaving, and what they wrote about it. */
$parting = fn (?array $b): string => $b === null || $b['scene'] === '' ? '' : e($b['scene']) . ($b['said'] === '' ? '' : ' The reference says: &ldquo;' . e($b['said']) . '&rdquo;' . ($b['ref'] === 0 ? '' : ' It is worth ' . ($b['ref'] > 0 ? '+' : '&minus;') . abs($b['ref']) . ' standing on your first day at the next place.'));
/** "Nell +5, Dov -2", with the names of whoever works there. */
$minds = function (array $likes, array $cast, bool $done = false): string {
    $out = [];
    foreach (array_filter($likes) as $part => $n) {
        $out[] = "<span class='" . ($n > 0 ? 'up' : 'down') . "'>" . e($cast[$part]['short']) . ' ' . ($n > 0 ? '+' : '&minus;') . abs($n) . '</span>';
    }
    return $out ? ($done ? "<p class='minds'>What they make of you: " . implode(', ', $out) . '.</p>' : "<span class='minds'>" . implode(' ', $out) . '</span>') : '';
};
if ($do !== '') {
    $id = (int)$userid;
    if (!verify_csrf_code('job', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'join') {
        $rank = job_join($id, in_int('job', 0, $_POST));
        $said = $rank !== null ? play_outcome('win', 'You are hired', 'You start today, as ' . e($rank['jrNAME']) . '. There is a coat on the hook with somebody else&rsquo;s name in it.')
            : play_outcome('info', 'No deal', 'They will not take you on: the job is gone, you are not up to it yet, they remember you, or you already have one.');
    } elseif ($do === 'quit') {
        $bye = null;
        $said = job_quit($id, $bye) ? play_outcome('info', 'You have quit your job', $parting($bye) . ' What you learned stays with you.') : play_outcome('info', 'Nothing to quit', 'You are already out of work.');
    } elseif ($do === 'start') {
        $r = career_start($id);
        $said = is_string($r) ? play_outcome('info', 'Not now', $r) : '';
    } elseif ($do === 'act') {
        $r = career_act($id, in_int('step', 0, $_POST), in_int('way', 0, $_POST));
        if (is_string($r)) {
            $said = play_outcome('info', 'Too late for that', $r);
        } else {
            $gains = [$stat($r['stat']) => $r['gain']];
            $cast = $r['cast'];
            $said = play_outcome($r['won'] ? 'win' : 'lose', $r['won'] ? 'It comes off' : 'It does not come off', e($r['text']) . $minds($r['likes'], $cast, true), $r['over'] ? [] : $gains);
            if (($r['end'] ?? null) !== null) {
                $said .= play_outcome('jackpot', 'And that is how it ends', e($r['end']['text']));
            }
            if ($r['over']) {
                $all = [];
                foreach ($r['learned'] as $k => $n) {
                    $all[$stat($k)] = $n;
                }
                $said .= play_outcome($r['standing'] > 0 ? 'win' : 'info', $r['mark'], 'Standing ' . ($r['standing'] < 0 ? 'down ' . -$r['standing'] : 'up ' . $r['standing']) . '.' . ($r['covered'] ? ' It was a poor one. ' . e($cast['pal']['short']) . ' has put it down as fair, and will not talk about it.' : '')
                    . ($r['beside'] > 0 ? ' One of that is for working beside somebody, and they have one too.' : '') . ($r['grew'] > 0 ? " Your piece of work is {$r['grew']} better." : ''), ['money' => $r['pay']] + $all);
            }
        }
    } elseif ($do === 'offer') {
        $r = career_offered($id, in_str('take', 3, '', $_POST) === 'yes');
        $said = is_string($r) ? play_outcome('info', 'Too late for that', $r) : match ($r['how']) {
            'no' => play_outcome('info', 'You shake your head', 'They find that they were only asking the way.'), 'paid' => play_outcome('jackpot', 'Nobody saw', e($r['text']), ['money' => $r['pay']]),
            'caught' => play_outcome('lose', 'You were seen', e($r['text']) . ' You keep the job. Your standing is down ' . MCC_CAREER_OFFER_COST . ', and the police have heard.'),
            default => play_outcome('lose', 'You are sacked', e($r['text']) . ' ' . $parting($r['bye']) . ' They will not look at you again for ' . MCC_CAREER_BARRED . ' days. What you learned is still yours.'),
        };
    } elseif ($do === 'poach') {
        $r = career_poached($id, in_str('answer', 4, '', $_POST));
        $said = is_string($r) ? play_outcome('info', 'Too late for that', $r) : match ($r['how']) {
            'go' => play_outcome('win', 'You are ' . e($r['post']) . ' at ' . e($r['firm']) . ' now', $parting($r['bye'])),
            'show' => $r['won'] ? play_outcome('win', 'It lands on the desk', "It is read twice, and put in a drawer, and the drawer is locked. You are asked to sit down, which has not happened before. Standing up {$r['by']}.")
                : play_outcome('lose', 'It lands on the desk', 'It is read once and handed back. You are told that the door is where it always was. Standing down ' . -$r['by'] . '.'),
            default => play_outcome('info', 'You put it in the stove', 'Nobody says anything. There is a biscuit by your cup in the morning.'),
        };
    } elseif ($do === 'fork') {
        $r = career_fork($id, in_str('way', 1, '', $_POST));
        $said = is_string($r) ? play_outcome('info', 'Not now', $r) : play_outcome('win', e($r['name']), "That is what you are here from today. It gives you {$r['perk']}, and it has shifts of its own.");
    } elseif ($do === 'piece') {
        $r = career_piece($id, in_int('piece', 0, $_POST));
        $said = is_string($r) ? play_outcome('info', 'Not now', $r) : play_outcome('info', e($r['name']), 'You start on it in the corner where the light is. It gets better with every shift, and most with a good one.');
    } elseif ($do === 'mate') {
        $kind = in_str('kind', 4, '', $_POST);
        $r = career_for($id, $kind, in_int('who', 0, $_POST));
        $said = $r !== null ? play_outcome('info', 'Not today', $r) : ($kind === 'word' ? play_outcome('win', 'You put in a word', 'You say it in passing, as if it had only just come to you. It is worth ' . MCC_CAREER_WORD[0] . ' points to them the next time that they ask to go up.')
            : play_outcome('win', 'Side by side, then', 'You are down for the same work today. If the shift goes well, it is a point of standing for each of you. They need not be here.'));
    } else {
        $r = career_ask($id, in_str('way', 8, '', $_POST));
        $said = is_string($r) ? play_outcome('info', 'Not yet', $r) : ($r['up']
            ? play_outcome('jackpot', 'You have been promoted', e($r['scene']) . ' You are now ' . e($r['rank']['jrNAME']) . ' on ' . money_formatter((int)$r['rank']['jrPAY']) . ' a day.' . ($r['perk'] !== '' ? " The trade has taught you something: {$r['perk']}." : '') . ($r['fork'] ? ' The work divides here, and you can choose which half of it is yours.' : ''), ['money' => $r['bonus']])
            : play_outcome('lose', 'Not this time', e($r['scene']) . ($r['lost'] > 0 ? " Standing down {$r['lost']}." : '') . ' Ask again tomorrow.'));
    }
    player_refresh();
}
$bonus = bonus_percent((int)$userid, 'job_pay');
$wage = fn (array $r): string => money_formatter((int)$r['jrPAY'] + (int)round((int)$r['jrPAY'] * $bonus / 100));
$needs = function (array $rank) use ($ir): string {
    $out = '';
    foreach (job_needs($rank, $ir) as $n) {
        $out .= "<li class='" . ($n['met'] ? 'met' : 'unmet') . "'>" . ui_icon($n['met'] ? 'check' : 'lock', 15) . number_format($n['need']) . " {$n['name']}" . ($n['met'] ? "<span class='sr'> (you have it)</span>" : ' <em>' . stat_text(max(0.01, ceil(($n['need'] - $n['have']) * 100) / 100)) . ' to go</em>') . '</li>';
    }
    return "<ul class='needs'>" . ($out !== '' ? $out : "<li class='met'>" . ui_icon('check', 15) . 'Nothing asked</li>') . '</ul>';
};
$token = request_csrf_code('job');
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form('job.php', 'job', $inner, $hidden, $class, $token);

if (in_str('see', 8, '', $_GET) === 'record') {
    $me = career_of((int)$userid);
    echo '<h3>Your working life</h3>' . career_record_page((int)$userid, $me);
    $h->endpage();
    exit;
}
if ((int)$ir['job'] === 0) {
    $jobs = job_openings();
    $post = firm_post_of((int)$userid);
    $firm = $post === null ? faces_post($ir) : null;
    $hire = $post !== null ? '' : "<p class='quiet'>Companies hire as well, players&#39; and residents&#39; alike, and a post in one goes with a job in the city. " . ($firm === null ? "<a href='firms.php'>See who is looking</a>."
        : "<a href='firms.php?f={$firm['id']}'>" . gang_show(e($firm['name'])) . '</a> ' . ($firm['wage'] > 0 ? 'would pay you ' . money_formatter($firm['wage']) . ' a day.' : 'has a place free.') . " <a href='firms.php'>See the others</a>.") . '</p>';
    echo '<h3>Find a job</h3>' . $said;
    if (!$jobs) {
        echo "<section class='stop'>" . ui_icon('briefcase', 44) . ($firm === null && $post === null ? '<h3>Nobody is hiring</h3>' : '<h3>The city has no jobs</h3>') . "<p>There are no jobs in the city right now. That has never stopped anyone here from making a living.</p>{$hire}"
            . ((int)$ir['user_level'] === 2 ? "<a class='btn' href='staff_jobs.php?action=newjob'>Create the first job</a>" : "<a class='btn' href='criminal.php'>Try crime</a><p><a href='missions.php'>Missions</a> and the <a href='daily.php'>daily reward</a> pay too.</p>") . '</section>';
        $h->endpage();
        exit;
    }
    $all = [];
    foreach ($db->all('SELECT * FROM `jobranks` ORDER BY `jrPAY`, `jrID`') as $r) {
        $all[(int)$r['jrJOB']][] = $r;
    }
    $known = $past = null;
    foreach ($db->all('SELECT `k`.`job`, `k`.`best`, `c`.`userid`, `c`.`total`, `c`.`left_trade`, `c`.`left_perk`, `c`.`barred`, `c`.`barred_till` FROM (SELECT ? AS `who`) AS `w` LEFT JOIN `v4_career` AS `c` ON `c`.`userid` = `w`.`who` LEFT JOIN `v4_career_known` AS `k` ON `k`.`userid` = `w`.`who`', [$userid]) as $r) {
        $past = $r['userid'] === null ? null : $r;
        $known[$r['job'] ?? 0] = $r['best'];
    }
    $kept = $past === null ? '' : career_perk_text((string)$past['left_trade'], (int)$past['left_perk'], true);
    echo "<p class='lede'>Turn up, do a shift, and get paid twice: a little on the spot and the wage at midnight. What you do at work is what you get better at.</p>"
        . ($kept !== '' ? "<p class='quiet'>From your last trade you still have " . MCC_CAREERS[$past['left_trade']]['knack'] . ": {$kept}.</p>" : '');
    echo $hire;
    $ref = career_reference((int)$userid);
    if ($ref !== null) {
        echo "<aside class='ref'><p>&ldquo;" . e($ref['said']) . '&rdquo;</p><small>' . e($ref['boss'] !== '' ? $ref['boss'] : 'The boss') . ', ' . e($ref['firm']) . '. ' . ((int)$ref['ref'] === 0 ? 'It neither helps you nor hurts you.' : 'It is worth ' . ((int)$ref['ref'] > 0 ? '+' : '&minus;') . abs((int)$ref['ref']) . ' standing on your first day.')
            . " <a href='job.php?see=record'>Your working life</a></small></aside>";
    }
    echo "<ul class='openings'>";
    $list = [];
    foreach ($jobs as $j) {
        $rungs = $all[(int)$j['jID']] ?? [];
        $at = career_entry($rungs, (int)$j['jFIRST'], $ir, (int)($known[$j['jID']] ?? 0));
        $barred = $past !== null && (int)$past['barred'] === (int)$j['jID'] ? (int)$past['barred_till'] - career_day() : 0;
        $list[] = [$j, $rungs, $rungs[$at], $barred <= 0 && job_qualified($rungs[$at], $ir), $barred];
    }
    usort($list, fn (array $a, array $b): int => $b[3] <=> $a[3]);         // those that would take them first; otherwise by pay, as they came
    foreach ($list as [$j, $rungs, $start, $ok, $barred]) {
        $t = career_trade($j, $rungs);
        $boss = career_boss($j);
        $c = MCC_CAREERS[$t];
        $top = career_perk_text($t, career_perk_at(count($rungs) - 1, count($rungs)));
        echo "<li><div class='shop'>" . career_view($t) . "</div><div class='about'><h4>" . e($j['jNAME']) . '</h4><p>' . e($j['jDESC']) . "</p><p class='start'>You start as <b>" . e($start['jrNAME']) . '</b>' . ($boss['name'] !== '' ? ', under ' . e($boss['name']) . ' (' . strtolower(MCC_CAREER_TEMPERS[$boss['temper']][0]) . ')' : '')
            . ". Good for {$c['stats'][0]} and {$c['stats'][1]}." . ($top !== '' ? " At the top: {$top}." : '') . '</p>' . $needs($start)
            . "</div><div class='offer'><b>{$wage($start)}</b><small>a day" . (count($rungs) > 1 ? ', up to ' . $wage(['jrPAY' => $j['top']]) : '') . '</small>'
            . $form('<button' . ($ok ? '' : ' disabled') . '>' . ($ok ? 'Take the job' : ($barred > 0 ? "Sacked: {$barred} " . ($barred === 1 ? 'day' : 'days') : 'Not yet')) . '</button>', ['do' => 'join', 'job' => (int)$j['jID']]) . '</div></li>';
    }
    echo '</ul>';
    $h->endpage();
    exit;
}

$me = career_of((int)$userid);
$leave = fn (string $p): string => "<details class='leave' id='leave'><summary>Leave this job</summary><p>{$p}</p>" . $form("<button class='danger'>Quit</button>", ['do' => 'quit']) . '</details>';
if ($me === null) {
    echo '<h3>Your job</h3>' . $said . "<p class='lede'>The firm has shut its doors, or your post is gone. No more wages will come from it.</p>" . $form('<button>Clear your desk</button>', ['do' => 'quit']);
    $h->endpage();
    exit;
}
$job = $me['j'];
$at = $me['rungs'][$me['at']];
$c = $me['c'];
$boss = career_head($me);
$cast = career_cast($job);
[$temper, $says] = MCC_CAREER_TEMPERS[$boss['temper']];
$standing = (int)$c['standing'];
$gains = work_gains($at, MCC_JOB_GAINS);
$share = career_share(max(1, career_day() + 1 - (int)$c['seen']), $standing);
$perk = career_perk_text($me['trade'], (int)$c['perk']);
$old = $c['left_trade'] !== $me['trade'] || (int)$c['perk'] === 0 ? career_perk_text((string)$c['left_trade'], (int)$c['left_perk'], true) : '';
echo '<h3>' . e($job['jNAME']) . "</h3><section class='work'>" . career_view($me['trade']) . "<div class='boss'><img src='" . art_face_url($boss['face']) . "' width='132' height='132' alt='' /><p><b>" . ($boss['name'] !== '' ? e($boss['name']) : 'The boss') . "</b><small>{$temper}. {$says}</small>" . ($boss['role'] !== '' ? '<small>Has the keys, since you had a hand in it.</small>' : '') . "</p></div></section>{$said}";

$scene = career_scene($me);
$tale = $me['tale'];
$story = career_trade_book($me['trade'])['story'];
if ($scene !== null && isset($scene['poach'])) {
    $p = $scene['poach'];
    echo "<section class='shift'><small>On your way out</small><p class='what'>" . e($scene['text']) . "</p><p class='quiet'>" . e($p['firm']) . ' pays ' . money_formatter($p['pay']) . ' a day. You have ' . money_formatter((int)$at['jrPAY']) . ".</p><div class='ways'>"
        . $form("<button class='way'><b>Go</b><span>You start there at once, with 45 standing and none of what you built here. They will write &ldquo;poached&rdquo; in your book.</span></button>", ['do' => 'poach', 'answer' => 'go'])
        . $form("<button class='way'><b>Show it to " . e($boss['name'] !== '' ? $boss['name'] : 'the boss') . "</b><span class='odds' style='--v:" . MCC_CAREER_POACH_SHOW[0] . "%'><i></i>" . MCC_CAREER_POACH_SHOW[0] . '%</span><span>' . MCC_CAREER_POACH_SHOW[1] . ' standing up if it works, and ' . MCC_CAREER_POACH_SHOW[1] . ' down if it does not.</span></button>', ['do' => 'poach', 'answer' => 'show'])
        . $form("<button class='way'><b>Put it in the stove</b><span>" . e($cast['pal']['short']) . ' +5.</span></button>', ['do' => 'poach', 'answer' => 'no']) . '</div></section>';
} elseif ($scene !== null && isset($scene['offer'])) {
    echo "<section class='shift'><small>On your way out</small><p class='what'>" . e($scene['offer']) . "</p><div class='ways two'>"
        . $form('<button class="way"><b>' . e($scene['take']) . '</b><span>' . money_formatter(max(1, $scene['pay'])) . " now. {$scene['risk']}% that it comes out, and " . ($standing >= MCC_CAREER_OFFER_COST ? 'costs you ' . MCC_CAREER_OFFER_COST . ' standing' : 'you are sacked') . '. Either way the police hear of it.</span>' . $minds($scene['likes'], $cast) . '</button>', ['do' => 'offer', 'take' => 'yes'])
        . $form('<button class="way"><b>Go home</b><span>Nothing happens, which is what you are paid for.</span></button>', ['do' => 'offer', 'take' => 'no']) . '</div></section>';
} elseif ($scene !== null) {
    $step = (int)$c['shift']['step'];
    $key = (string)$scene['key'];
    $kind = ctype_digit($key) ? '' : $key[0];
    $n = $kind === 's' ? (int)substr($key, 1) + 1 : 0;
    $when = $step === 0 ? 'The first hour' : 'Later on';
    if ($kind === 's') {
        $when = "<b class='tale'>" . e($story['name']) . "</b> <span class='parts' role='img' aria-label='Part {$n} of " . MCC_CAREER_TALE[2] . "'>" . implode('', array_map(fn (int $i): string => '<i' . ($i <= $n ? " class='on'" : '') . '></i>', range(1, MCC_CAREER_TALE[2]))) . '</span>';
    } elseif ((int)$c['total'] <= MCC_CAREER_FREE && $me['life']['shifts'] < MCC_CAREER_FREE) {
        $when = 'Shift ' . (int)$c['total'] . ' of your first ' . MCC_CAREER_FREE . ', ' . ($step === 0 ? 'the first hour' : 'later on');
    }
    $face = $cast[$scene['who']] ?? null;
    echo "<section class='shift" . ($face !== null ? ' with' : '') . "'>" . ($face !== null ? "<img class='speaks' src='" . art_face_url($face['face']) . "' width='96' height='96' alt='" . e($face['name']) . "' />" : '') . "<div><small>{$when}</small><p class='what'>" . e($scene['text']) . '</p></div>'
        . ((int)$c['total'] <= MCC_CAREER_FREE ? "<p class='tip'>" . career_tip((int)$c['total'], $step) . '</p>' : '') . "<div class='ways'>";
    foreach ($scene['ways'] as $i => $w) {
        echo $form('<button class="way"><b>' . e($w['do']) . "</b><span class='odds' style='--v:{$w['chance']}%'><i></i>{$w['chance']}%</span><span>" . ucfirst($w['word']) . ". Uses and builds {$w['stat']}.</span>" . $minds($w['likes'], $cast) . '</button>', ['do' => 'act', 'step' => $step, 'way' => $i]);
    }
    echo '</div></section>';
} else {
    $shut = career_shut($me);
    $free = (int)$c['total'] < MCC_CAREER_FREE && (int)$c['shift_day'] >= career_day();
    echo "<section class='shift'>" . ($shut === null
        ? "<p class='what'>" . ($free ? 'They are short of hands, and you are new. You can go straight on.' : (career_tale_due($me) !== null && $me['life']['shifts'] >= MCC_CAREER_FREE ? ($tale === null || (int)$tale['part'] === 0 ? 'Your shift is waiting. So is something else.' : 'Your shift is waiting. There is more to hear about: ' . e(strtolower($story['name'][0]) . substr($story['name'], 1)) . '.') : 'Your shift is waiting.')) . '</p>' . $form("<button class='big'>Start your shift</button>", ['do' => 'start']) . "<p class='quiet'>Two things will happen. How you deal with them decides what you learn, and up to " . money_formatter((int)bonus_apply(intdiv((int)$at['jrPAY'] * 35, 100), (int)$userid, 'job_pay')) . ' on the spot.</p>'
        : "<p class='what'>{$shut}</p>") . '</section>';
}
if ((int)$c['perk'] > 0 && $c['way'] === '' && isset(MCC_CAREER_FORKS[$me['trade']])) {
    echo "<section class='fork'><h4>The work divides here</h4><p>Choose the half that is yours. It has shifts of its own, and holds for as long as you keep this job.</p><div>";
    foreach (career_trade_book($me['trade'])['forks'] as $k => $f) {
        echo $form('<button><b>' . career_fork_name($me['trade'], $k) . '</b><span>' . e(career_words($f['line'], $job)) . '</span><em>' . career_fork_text($me['trade'], $k) . '</em></button>', ['do' => 'fork', 'way' => $k]);
    }
    echo '</div></section>';
}

echo "<div class='post'><div class='badge'><span>" . e($ir['username']) . '</span><b>' . e($at['jrNAME']) . '</b><small>' . ($c['way'] !== '' ? career_fork_name($me['trade'], $c['way']) . '. ' : '') . number_format((int)$c['total']) . ((int)$c['total'] === 1 ? ' shift' : ' shifts') . " worked in this city. <a href='job.php?see=record'>Your record</a></small></div>
<div class='stand'><p><b>Standing</b><span>{$standing} of 100</span></p><span class='gauge' style='--v:{$standing}%'><i></i><em style='left:" . MCC_CAREER_ASK_FROM . "%'></em><em style='left:" . MCC_CAREER_LIKED . "%'></em></span><small>" . MCC_CAREER_ASK_FROM . ' to ask for a promotion. From ' . MCC_CAREER_LIKED . ', ' . MCC_CAREER_LIKED_PAY . "% on the wage.</small></div>
<dl class='facts'><div><dt>at midnight</dt><dd>" . ($share === 0 ? 'Nothing' : money_formatter((int)round(((int)$at['jrPAY'] + (int)round((int)$at['jrPAY'] * $bonus / 100)) * $share / 100))) . '</dd></div>' . ($gains !== '' ? '<div><dt>and with it</dt><dd>+' . $gains . '</dd></div>' : '') . '</dl></div>'
    . ($share < 100 ? "<p class='quiet warn'>" . ($share > 0 ? 'You have not been in for a while, so the wage is halved.' : 'You have not been in for so long that they have stopped paying you.') . ' One shift puts it right.</p>' : '')
    . ($perk !== '' || $old !== '' ? "<p class='quiet'>" . ($perk !== '' ? 'The trade gives you ' . MCC_CAREERS[$me['trade']]['knack'] . ": {$perk}" . ($c['way'] !== '' ? ', and ' . career_fork_text($me['trade'], $c['way']) : '') . '. ' : '') . ($old !== '' ? 'You still have ' . MCC_CAREERS[$c['left_trade']]['knack'] . ": {$old}." : '') . '</p>' : '');

echo "<h4>The people</h4><ul class='bench'>";
foreach ($cast as $part => $p) {
    $n = $me['life']['folk'][$part];
    [$from, $does] = MCC_CAREER_FOLK[$part];
    $sore = $part === 'rival' && $n <= MCC_CAREER_RIVAL_SORE;
    echo "<li><img src='" . art_face_url($p['face']) . "' width='88' height='88' loading='lazy' alt='' /><div><b>" . e($p['name']) . '</b><p>' . e($p['line']) . "</p><span class='gauge' style='--v:{$n}%'><i></i><em style='left:{$from}%'></em></span><small>" . career_feels($n) . ", {$n}. " . ($n >= $from ? "<strong>{$does}.</strong>" : ($sore ? "<strong class='down'>Works against you: his piece is 15 better.</strong>" : "From {$from}: " . strtolower($does[0]) . substr($does, 1) . '.')) . '</small></div></li>';
}
echo '</ul>';
$next = career_next($me);
if ($next['rank'] !== null) {
    $rival = e($cast['rival']['short']);
    $l = $me['life'];
    $bench = "<div class='pieces'><h5>" . ($l['piece'] > 0 ? 'Your piece of work' : 'A piece of work to show') . '</h5>';
    foreach (career_trade_book($me['trade'])['pieces'] as $i => [$what, $about]) {
        if ((int)$l['piece'] === $i + 1) {
            $q = career_rival($me);
            $exact = career_has($me, 'old');
            $bench .= '<p><b>' . e($what) . '.</b> ' . e(career_words($about, $job)) . "</p><dl><dt>Yours</dt><dd><span class='gauge' style='--v:{$l['quality']}%'><i></i></span>{$l['quality']}</dd><dt>{$rival}&rsquo;s</dt><dd><span class='gauge his' style='--v:" . ($exact ? $q : 10 * (int)round($q / 10)) . "%'><i></i></span>" . ($exact ? $q : 'about ' . 10 * (int)round($q / 10)) . '</dd></dl>';
        }
    }
    if ((int)$l['piece'] === 0) {
        $bench .= "<p>{$rival} wants the same post, and is making something. Work on one of these and it gets better with each shift. If it beats his, it adds up to " . MCC_CAREER_SHOWN[1] . ' points when you ask; if it does not, it costs up to ' . -MCC_CAREER_SHOWN[0] . '.</p>';
    }
    $pick = '';
    foreach (career_trade_book($me['trade'])['pieces'] as $i => [$what, $about]) {
        if ((int)$l['piece'] !== $i + 1) {
            $pick .= $form("<button class='ghost'>" . e($what) . '</button><small>' . e(career_words($about, $job)) . '</small>', ['do' => 'piece', 'piece' => $i + 1]);
        }
    }
    $bench .= ((int)$l['piece'] === 0 ? "<div class='pick'>{$pick}</div>" : "<details><summary>Start on another instead</summary><p class='quiet'>What you have done on this one goes in the bin.</p><div class='pick'>{$pick}</div></details>") . '</div>';
    $counts = '';
    foreach ($next['counts'] as [$what, $n]) {
        $counts .= "<li><b class='" . ($n < 0 ? 'down' : 'up') . "'>" . ($n < 0 ? '&minus;' : '+') . abs($n) . "</b> {$what}</li>";
    }
    $counts = $counts === '' ? '' : "<h5>What else counts on the day</h5><ul class='counts'>{$counts}</ul>";
    echo "<section class='climb'><h4>Next: " . e($next['rank']['jrNAME']) . "</h4><p>{$wage($next['rank'])} a day.</p>";
    if ($next['why'] === null) {
        echo "<p>You are ready to ask. " . ($boss['name'] !== '' ? e($boss['name']) : 'The boss') . " looks up.</p><div class='ways'>";
        foreach (MCC_CAREER_ASKS as $k => [$words, $how, , $cost, $with]) {
            echo $form("<button class='way'><b>{$words}</b><span class='odds' style='--v:{$next['ways'][$k]}%'><i></i>{$next['ways'][$k]}%</span><span>{$how} " . ($with !== '' ? "{$with} " : '') . "A no costs {$cost} standing.</span></button>", ['do' => 'promote', 'way' => $k]);
        }
        echo '</div>';
    } else {
        $li = fn (bool $met, string $t): string => "<li class='" . ($met ? 'met' : 'unmet') . "'>" . ui_icon($met ? 'check' : 'lock', 15) . $t . '</li>';
        echo $needs($next['rank']) . "<ul class='needs'>" . $li($next['worked'] >= $next['shifts'], min($next['worked'], $next['shifts']) . " of {$next['shifts']} shifts at this rung") . $li($standing >= MCC_CAREER_ASK_FROM, 'Standing ' . MCC_CAREER_ASK_FROM) . '</ul>'
            . $form("<button class='ghost'>Ask for a promotion</button>", ['do' => 'promote', 'way' => 'record'])
            . ($next['why'] === 'stats' ? "<p class='quiet'>Shifts, the <a href='gym.php'>gym</a> and the <a href='education.php'>school</a> will all help.</p>" : ($next['why'] === 'asked' ? "<p class='quiet'>You asked today. Ask again after midnight.</p>" : ''));
    }
    echo $counts . ((int)$me['life']['shifts'] >= 2 || (int)$c['total'] > MCC_CAREER_FREE ? $bench : '') . '</section>';       // a newcomer has enough to read
} else {
    echo "<p class='quiet'>There is nowhere higher to go here.</p>";
}
$mates = career_mates($me);
if ($mates) {
    $given = career_given((int)$userid);
    $can = $scene === null && ($shut ?? '') === null && !isset($given['with']);
    echo "<h4>Others who work here</h4><p class='quiet'>Work beside one of them, or put in a word: once a day each, and it costs nobody anything.</p><ul class='mates'>";
    foreach ($mates as $m) {
        $name = strip_tags($m['name']);
        echo "<li><p><a href='viewuser.php?u={$m['id']}'>" . e($name) . '</a><small>' . e($m['post']) . ($m['today'] ? ', in today' : '') . '</small></p>'
            . ((int)($given['with'] ?? 0) === $m['id'] ? "<span class='done'>Beside you today</span>" : ($can ? $form("<button class='ghost'>Work beside them</button>", ['do' => 'mate', 'kind' => 'with', 'who' => $m['id']]) : ''))
            . ((int)($given['word'] ?? 0) === $m['id'] ? "<span class='done'>You put in a word</span>" : (!isset($given['word']) && $m['up'] ? $form("<button class='ghost'>Put in a word</button>", ['do' => 'mate', 'kind' => 'word', 'who' => $m['id']]) : '')) . '</li>';
    }
    echo '</ul>';
}
if (function_exists('insider_of') || is_file('insider.php')) {
    echo "<p class='inside'><a href='insider.php'>The insider</a> What a job here lets you know, and what you might do about it.</p>";
}
echo "<h4>The ladder</h4><ol class='ladder'>";
$count = count($me['rungs']);
foreach (array_reverse($me['rungs'], true) as $i => $r) {
    $here = $i === $me['at'];
    $g = work_gains($r, MCC_JOB_GAINS);
    $p = career_perk_at($i, $count) > ($i > 0 ? career_perk_at($i - 1, $count) : 0) ? career_perk_text($me['trade'], career_perk_at($i, $count)) : '';
    echo "<li class='" . ($here ? 'here' : ($i < $me['at'] ? 'below' : 'above')) . "'><div class='rung'><b>" . e($r['jrNAME']) . '</b>' . ($here ? "<span class='tag gold'>You</span>" : '') . "<small>{$wage($r)} a day" . ($g !== '' ? ", +{$g}" : '') . '</small>' . ($p !== '' ? "<small class='perk'>{$p}</small>" : '') . '</div>' . ($i <= $me['at'] ? '' : $needs($r)) . '</li>';
}
echo '</ol>';
$post = firm_post_of((int)$userid);
echo $post !== null ? "<p class='quiet'>You also have a post at <a href='firms.php?t=post'>" . e((string)$post['name']) . '</a>. A job in the city and a post in a company go together: one by day, one by night.' . (firm_turn_waits($post) ? " Something has come up there today. <a href='firms.php?t=post#today'>See to it</a>." : '') . '</p>'
    : "<p class='quiet'>Companies hire, players&#39; and residents&#39; alike. You can hold a post in one as well as this job. <a href='firms.php'>See who is looking</a>.</p>";
$how = career_leaving($me);
$ref = MCC_CAREER_LEFT[$how];
echo $leave(((int)$me['life']['shifts'] < 1 ? 'You have not done a shift here, so nobody would write anything. ' : 'If you went today your book would say &ldquo;' . strtolower($ref[0]) . '&rdquo;' . ($ref[1] === 0 ? '. That neither helps nor hurts at the next place' : ', and that is worth ' . ($ref[1] > 0 ? '+' : '&minus;') . abs($ref[1]) . ' standing on your first day at the next place') . '. ' . ($how === 'well' ? '' : 'Six shifts and 60 standing, and they would see you off properly. '))
    . 'You leave your rank here. If you come back they will take you on one rung below it, and half of what the trade lends you stays with you until another trade gives you something better.');
$h->endpage();
