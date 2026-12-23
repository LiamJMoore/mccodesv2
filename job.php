<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: your job. Find one, work a shift, climb the ladder, leave. The rules are in engine/mods/Work.php and Careers.php.
 */
$jobquery = 1;
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
$stat = fn (string $s): string => $s === 'IQ' ? 'iq' : $s;
$do = in_choice('do', ['join', 'promote', 'quit', 'start', 'act', 'offer'], '', $_POST);
if ($do !== '') {
    $id = (int)$userid;
    if (!verify_csrf_code('job', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'join') {
        $rank = job_join($id, in_int('job', 0, $_POST));
        $said = $rank !== null ? play_outcome('win', 'You are hired', 'You start today, as ' . e($rank['jrNAME']) . '. There is a coat on the hook with somebody else&rsquo;s name in it.')
            : play_outcome('info', 'No deal', 'They will not take you on: the job is gone, you are not up to it yet, they remember you, or you already have one.');
    } elseif ($do === 'quit') {
        $said = job_quit($id) ? play_outcome('info', 'You have quit your job', 'Nobody cried. What you learned stays with you.') : play_outcome('info', 'Nothing to quit', 'You are already out of work.');
    } elseif ($do === 'start') {
        $r = career_start($id);
        $said = is_string($r) ? play_outcome('info', 'Not now', $r) : '';
    } elseif ($do === 'act') {
        $r = career_act($id, in_int('step', 0, $_POST), in_int('way', 0, $_POST));
        if (is_string($r)) {
            $said = play_outcome('info', 'Too late for that', $r);
        } else {
            $gains = [$stat($r['stat']) => $r['gain']];
            $said = play_outcome($r['won'] ? 'win' : 'lose', $r['won'] ? 'It comes off' : 'It does not come off', e($r['text']), $r['over'] ? [] : $gains);
            if ($r['over']) {
                $all = [];
                foreach ($r['learned'] as $k => $n) {
                    $all[$stat($k)] = $n;
                }
                $said .= play_outcome($r['standing'] > 0 ? 'win' : 'info', $r['mark'], 'Standing ' . ($r['standing'] < 0 ? 'down ' . -$r['standing'] : 'up ' . $r['standing']) . '.', ['money' => $r['pay']] + $all);
            }
        }
    } elseif ($do === 'offer') {
        $r = career_offered($id, in_str('take', 3, '', $_POST) === 'yes');
        $said = is_string($r) ? play_outcome('info', 'Too late for that', $r) : match ($r['how']) {
            'no' => play_outcome('info', 'You shake your head', 'They find that they were only asking the way.'), 'paid' => play_outcome('jackpot', 'Nobody saw', e($r['text']), ['money' => $r['pay']]),
            'caught' => play_outcome('lose', 'You were seen', e($r['text']) . ' You keep the job. Your standing is down ' . MCC_CAREER_OFFER_COST . '.'),
            default => play_outcome('lose', 'You are sacked', e($r['text']) . ' They will not look at you again for ' . MCC_CAREER_BARRED . ' days. What you learned is still yours.'),
        };
    } else {
        $r = career_ask($id, in_str('way', 8, '', $_POST));
        $said = is_string($r) ? play_outcome('info', 'Not yet', $r) : ($r['up']
            ? play_outcome('jackpot', 'You have been promoted', 'You are now ' . e($r['rank']['jrNAME']) . ' on ' . money_formatter((int)$r['rank']['jrPAY']) . ' a day.' . ($r['perk'] !== '' ? " The trade has taught you something: {$r['perk']}." : ''), ['money' => $r['bonus']])
            : play_outcome('lose', 'Not this time', 'You are told that these things take time, by somebody who is looking at a clock.' . ($r['lost'] > 0 ? " Standing down {$r['lost']}." : '') . ' Ask again tomorrow.'));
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

if ((int)$ir['job'] === 0) {
    $jobs = job_openings();
    echo '<h3>Find a job</h3>' . $said;
    if (!$jobs) {
        echo "<section class='stop'>" . ui_icon('briefcase', 44) . "<h3>Nobody is hiring</h3><p>There are no jobs in the city right now. That has never stopped anyone here from making a living.</p>"
            . ((int)$ir['user_level'] === 2 ? "<a class='btn' href='staff_jobs.php?action=newjob'>Create the first job</a>" : "<a class='btn' href='criminal.php'>Try crime</a><p><a href='missions.php'>Missions</a> and the <a href='daily.php'>daily reward</a> pay too.</p>") . '</section>';
        $h->endpage();
        exit;
    }
    $all = [];
    foreach ($db->all('SELECT * FROM `jobranks` ORDER BY `jrPAY`, `jrID`') as $r) {
        $all[(int)$r['jrJOB']][] = $r;
    }
    $known = array_column($db->all('SELECT `job`, `best` FROM `v4_career_known` WHERE `userid` = ?', [$userid]), 'best', 'job');
    $past = $db->row('SELECT `total`, `left_trade`, `left_perk`, `barred`, `barred_till` FROM `v4_career` WHERE `userid` = ?', [$userid]);
    $kept = $past === null ? '' : career_perk_text((string)$past['left_trade'], (int)$past['left_perk'], true);
    echo "<p class='lede'>Turn up, do a shift, and get paid twice: a little on the spot and the wage at midnight. What you do at work is what you get better at.</p>"
        . ($kept !== '' ? "<p class='quiet'>From your last trade you still have " . MCC_CAREERS[$past['left_trade']]['knack'] . ": {$kept}.</p>" : '') . "<ul class='openings'>";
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
$boss = career_boss($job);
[$temper, $says] = MCC_CAREER_TEMPERS[$boss['temper']];
$standing = (int)$c['standing'];
$gains = work_gains($at, MCC_JOB_GAINS);
$share = career_share(max(1, career_day() + 1 - (int)$c['seen']), $standing);
$perk = career_perk_text($me['trade'], (int)$c['perk']);
$old = $c['left_trade'] !== $me['trade'] || (int)$c['perk'] === 0 ? career_perk_text((string)$c['left_trade'], (int)$c['left_perk'], true) : '';
echo '<h3>' . e($job['jNAME']) . "</h3><section class='work'>" . career_view($me['trade']) . "<div class='boss'><img src='" . art_face_url($boss['face']) . "' width='132' height='132' alt='' /><p><b>" . ($boss['name'] !== '' ? e($boss['name']) : 'The boss') . "</b><small>{$temper}. {$says}</small></p></div></section>{$said}";

$scene = career_scene($me);
if ($scene !== null && isset($scene['offer'])) {
    echo "<section class='shift'><small>On your way out</small><p class='what'>" . e($scene['offer']) . "</p><div class='ways two'>"
        . $form('<button class="way"><b>' . e($scene['take']) . '</b><span>' . money_formatter(max(1, $scene['pay'])) . " now. {$scene['risk']}% that it comes out, and " . ($standing >= MCC_CAREER_OFFER_COST ? 'costs you ' . MCC_CAREER_OFFER_COST . ' standing' : 'you are sacked') . '.</span></button>', ['do' => 'offer', 'take' => 'yes'])
        . $form('<button class="way"><b>Go home</b><span>Nothing happens, which is what you are paid for.</span></button>', ['do' => 'offer', 'take' => 'no']) . '</div></section>';
} elseif ($scene !== null) {
    $step = (int)$c['shift']['step'];
    echo "<section class='shift'><small>" . ($step === 0 ? 'The first hour' : 'Later on') . "</small><p class='what'>" . e($scene['text']) . "</p><div class='ways'>";
    foreach ($scene['ways'] as $i => $w) {
        echo $form('<button class="way"><b>' . e($w['do']) . "</b><span class='odds' style='--v:{$w['chance']}%'><i></i>{$w['chance']}%</span><span>" . ucfirst($w['word']) . ". Uses and builds {$w['stat']}.</span></button>", ['do' => 'act', 'step' => $step, 'way' => $i]);
    }
    echo '</div></section>';
} else {
    $shut = career_shut($me);
    $free = (int)$c['total'] < MCC_CAREER_FREE && (int)$c['shift_day'] >= career_day();
    echo "<section class='shift'>" . ($shut === null
        ? "<p class='what'>" . ($free ? 'They are short of hands, and you are new. You can go straight on.' : 'Your shift is waiting.') . '</p>' . $form("<button class='big'>Start your shift</button>", ['do' => 'start']) . "<p class='quiet'>Two things will happen. How you deal with them decides what you learn, and up to " . money_formatter((int)bonus_apply(intdiv((int)$at['jrPAY'] * 35, 100), (int)$userid, 'job_pay')) . ' on the spot.</p>'
        : "<p class='what'>{$shut}</p>") . '</section>';
}

$next = career_next($me);
echo "<div class='post'><div class='badge'><span>" . e($ir['username']) . '</span><b>' . e($at['jrNAME']) . '</b><small>' . number_format((int)$c['total']) . ((int)$c['total'] === 1 ? ' shift' : ' shifts') . " worked in this city</small></div>
<div class='stand'><p><b>Standing</b><span>{$standing} of 100</span></p><span class='gauge' style='--v:{$standing}%'><i></i><em style='left:" . MCC_CAREER_ASK_FROM . "%'></em><em style='left:" . MCC_CAREER_LIKED . "%'></em></span><small>" . MCC_CAREER_ASK_FROM . ' to ask for a promotion. From ' . MCC_CAREER_LIKED . ', ' . MCC_CAREER_LIKED_PAY . "% on the wage.</small></div>
<dl class='facts'><div><dt>at midnight</dt><dd>" . ($share === 0 ? 'Nothing' : money_formatter((int)round(((int)$at['jrPAY'] + (int)round((int)$at['jrPAY'] * $bonus / 100)) * $share / 100))) . '</dd></div>' . ($gains !== '' ? '<div><dt>and with it</dt><dd>+' . $gains . '</dd></div>' : '') . '</dl></div>'
    . ($share < 100 ? "<p class='quiet warn'>" . ($share > 0 ? 'You have not been in for a while, so the wage is halved.' : 'You have not been in for so long that they have stopped paying you.') . ' One shift puts it right.</p>' : '')
    . ($perk !== '' || $old !== '' ? "<p class='quiet'>" . ($perk !== '' ? 'The trade gives you ' . MCC_CAREERS[$me['trade']]['knack'] . ": {$perk}. " : '') . ($old !== '' ? 'You still have ' . MCC_CAREERS[$c['left_trade']]['knack'] . ": {$old}." : '') . '</p>' : '');

if ($next['rank'] !== null) {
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
    echo '</section>';
} else {
    echo "<p class='quiet'>There is nowhere higher to go here.</p>";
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
echo $post !== null ? "<p class='quiet'>You also have a post at <a href='firms.php?t=post'>" . e((string)$post['name']) . '</a>. A job in the city and a post in a company go together: one by day, one by night.</p>'
    : "<p class='quiet'>Players run companies, and they hire. You can hold a post in one as well as this job. <a href='firms.php'>See who is looking</a>.</p>";
echo $leave('You leave your rank here. If you come back they will take you on one rung below it, and half of what the trade lends you stays with you until another trade gives you something better.');
$h->endpage();
