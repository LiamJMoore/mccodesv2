<?php
declare(strict_types=1);

/**
 * LMCodes: what spy.php looks like. A line-up: the members of a gang stand against the wall with the height marks on it, and the
 * page turns on who could have done it. To a spy it shows who else the traces fit. To the desk it shows everybody, with the facts
 * a trace can be about, and lets them be sat down one by one; it never says who fits, because working that out is the game.
 */

/** A form of the page. All of them share one token. */
function spy_form(string $do, string $inner, array $hidden = [], string $class = ''): string
{
    static $token = null;
    $token ??= request_csrf_code('spy');
    return play_form('spy.php', 'spy', $inner, ['do' => $do] + $hidden, $class, $token);
}

function spy_day(int $from, int $now): int
{
    return intdiv(max(0, $now - $from), 86400) + 1;
}

/** People against the wall. $facts gives the small print for one of them, $class their state ('lit', 'dim', ''); with $press each is a button that sits them down (js/page/spy.js). */
function spy_lineup(array $people, callable $facts, callable $class, bool $press = false, string $key = ''): string
{
    $o = "<ul class='lineup'" . ($press ? " data-lineup='" . e($key) . "'" : '') . '>';
    foreach ($people as $p) {
        $id = (int)$p['userid'];
        $tall = $id * 7 % 19;
        $in = "<span class='sus-face'>" . art_face_img($id, 76) . "<svg viewBox='0 0 120 46' aria-hidden='true'><path d='M4 46C6 22 22 14 44 9L60 20L76 9C98 14 114 22 116 46Z' fill='#26262B'/><path d='M44 9L60 20L76 9L68 34L60 26L52 34Z' fill='#33333A'/></svg></span>"
            . "<span class='plate'><b>" . e((string)$p['username']) . '</b>' . $facts($p) . '</span>';
        $o .= "<li class='" . $class($p) . "' style='--tall:{$tall}px'>" . ($press ? "<button type='button' class='sus' aria-pressed='false' data-who='{$id}'>{$in}</button>" : "<div class='sus'>{$in}</div>") . '</li>';
    }
    return $o . '</ul>';
}

function spy_facts_small(array $p): string
{
    $days = (int)$p['daysingang'];
    return '<small>Level ' . (int)$p['level'] . '</small><small>' . number_format($days) . ($days === 1 ? ' day' : ' days') . ' in</small><small>' . ((int)$p['boss'] ? 'President' : ((int)$p['ranked'] ? 'Has a rank' : 'No rank')) . '</small><small>' . ((int)$p['street'] ? 'Holds a block' : 'No block') . '</small><small>' . e((string)($p['cityname'] ?? 'Travelling')) . '</small>';
}

function spy_letters(array $rows, string $none, bool $give = false): string
{
    if (!$rows) {
        return "<p class='quiet'>{$none}</p>";
    }
    $o = "<ul class='letters'>";
    foreach ($rows as $r) {
        $k = MCC_SPY_KINDS[$r['kind']] ?? ['name' => 'Something overheard', 'icon' => 'chat'];
        $o .= '<li>' . ui_icon($k['icon'], 20) . "<div><b>{$k['name']}</b> <small>" . talk_ago((int)$r['at']) . '</small><p>' . e((string)$r['text']) . '</p>'
            . ($give && (int)$r['quiet'] === 1 ? spy_form('expose', "<button class='ghost'>Give it to the paper</button><small>A quiet treaty stops being quiet. They will wonder how.</small>", ['report' => (int)$r['id']], 'spy-row') : '') . '</div></li>';
    }
    return $o . '</ul>';
}

function spy_notes(array $traces, string $none): string
{
    if (!$traces) {
        return "<p class='quiet'>{$none}</p>";
    }
    $o = "<ol class='notes'>";
    foreach ($traces as $t) {
        $cold = (int)$t['at'] + MCC_SPY_WARM - time();
        $o .= '<li' . ($t['kind'] === 'story' ? " class='back'" : '') . '><p>' . e((string)$t['text']) . '</p><small>' . ucfirst(talk_ago((int)$t['at'])) . '. ' . ($cold < 86400 ? 'Cold by tomorrow' : 'Good for ' . (int)ceil($cold / 86400) . ' more days') . '</small></li>';
    }
    return $o . '</ol>';
}

/* ---- the spy ---- */

function spy_view_asked(array $m, int $now): string
{
    $left = (int)$m['asked'] + MCC_SPY_ASK_DAYS * 86400 - $now;
    return "<section class='brief'><h4>A quiet job</h4><p>" . e(gang_plain($m['home_name'])) . ' would like you to walk out, in front of everybody, and be taken in by <b>' . e(gang_plain($m['target_name'])) . '</b>. Then you write home about what you see.</p><ul class="terms"><li>'
        . ((int)$m['purse'] > 0 ? 'There is a purse of <b>' . money_formatter((int)$m['purse']) . '</b>. You are paid out of it for what you write, and more for each day you last, up to ' . MCC_SPY_LONG . '. If your gang closes first you are paid what you have earned, and the rest is shared out with its vault.' : 'There is no purse. They are asking as a favour.') . '</li><li>You get in the usual way: you apply, and somebody there says yes. You have ' . MCC_SPY_DOOR_DAYS . ' days.</li><li>Your own chair is kept for ' . MCC_SPY_KEPT_DAYS . ' days after you come out, with your days in it and your rank.</li><li>If they find you out you are paid nothing, and it can cost you a fine or an hour in hospital. You lose nothing else.</li></ul>'
        . spy_form('yes', "<button class='big'>Walk out</button>") . spy_form('no', "<button class='ghost'>Say no</button>") . "<p class='quiet'>They want an answer within " . ($left < 7200 ? 'the hour or so' : (int)ceil($left / 3600) . ' hours') . '. Nobody is told why you said no.</p></section>';
}

function spy_view_out(array $m, bool $asked, int $now): string
{
    $left = (int)ceil(((int)$m['went'] + MCC_SPY_DOOR_DAYS * 86400 - $now) / 86400);
    $g = (int)$m['target'];
    return "<section class='brief'><h4>On the step</h4><p>You are nobody's. Now be somebody <b>" . e(gang_plain($m['target_name'])) . "</b> would want.</p><p>" . ($asked ? 'They have your application. All you can do is wait, and look as if you are not.' : "Apply like anybody else. <a class='btn' href='gangs.php?action=view&amp;ID={$g}'>Their door</a>") . "</p><p class='quiet'>If nobody has let you in after {$left} more " . ($left === 1 ? 'day' : 'days') . ', it is off.</p>' . spy_form('out', "<button class='ghost'>Give it up and go home</button>") . '</section>';
}

/** Inside: how safe, what to write, what was said, and the way out. $d has what the page read: 'members', 'traces', 'reports', 'told', 'hearing', 'blocks'. */
function spy_view_in(array $m, array $d, int $now): string
{
    global $userid;
    $gang = e(gang_plain($m['target_name']));
    $day = spy_day((int)$m['joined'], $now);
    $fits = $d['traces'] ? spy_fits($d['traces'], $d['members']) : [];
    $others = count(array_diff($fits, [$userid]));
    $crowd = array_filter($d['members'], fn (array $x): bool => (int)$x['boss'] === 0);
    $worth = spy_worth($m, $d['hot'] ? 'ran' : 'home', $now);
    $say = !$d['traces'] ? 'Nobody has found a thing. As far as they know there is nothing to look for.' : match (true) {
        $others === 0 => 'It could only be you. If anybody in there can count, they are counting.',
        $others === 1 => 'It is you or one other. Do not leave anything else lying about.',
        default => "It could be you, or any of {$others} others."
    };
    $o = "<div class='inside'><div><section class='wall'><header><h4>Day {$day} in {$gang}</h4><p>{$say}</p></header>"
        . spy_lineup($crowd, fn (array $p): string => (int)$p['userid'] === $userid ? '<small>That is you</small>' : ($d['traces'] ? '<small>' . (in_array((int)$p['userid'], $fits, true) ? 'Could be' : 'Ruled out') . '</small>' : ''), fn (array $p): string => !$d['traces'] || in_array((int)$p['userid'], $fits, true) ? ((int)$p['userid'] === $userid ? 'lit me' : 'lit') : 'dim') . '</section>';
    if ($d['hot']) {
        $o .= "<p class='spy-hot'>" . ui_icon('alert', 22) . "<span><b>The chairs are out, and one is for you.</b> You can <a href='#hearing'>answer them</a>, or be gone before the vote. Leave now and you are paid half.</span></p>";
    }
    if ($d['told'] !== null) {
        $t = $d['told'];
        $o .= "<section class='glass'><h4>Somebody told you something</h4><blockquote>" . e((string)$t['text']) . '</blockquote>' . ((int)$t['asked'] ? '<p>' . ((int)$t['story'] === 0 ? 'You asked around. Everybody has heard it, and heard it the same.' : 'You asked around. Everybody has heard it, and no two of them quite the same.') . '</p>' : '') . "<div class='three'>"
            . spy_form('told', "<button class='ghost' name='way' value='send'><b>Pass it on</b><small>Worth " . MCC_SPY_TOLD . ' points</small></button>', ['id' => (int)$t['id']]) . ((int)$t['asked'] ? '' : spy_form('told', "<button class='ghost' name='way' value='ask'><b>Ask around first</b><small>" . MCC_SPY_ASKING . '% energy, and a trace</small></button>', ['id' => (int)$t['id']])) . spy_form('told', "<button class='ghost' name='way' value='leave'><b>Forget it</b><small>No risk</small></button>", ['id' => (int)$t['id']]) . '</div><p class="quiet">Some stories are told to see where they turn up.</p></section>';
    }
    $o .= "<section><h4>Write home</h4>";
    $wait = (int)$m['report_at'] - $now;
    $lately = [];
    foreach ($d['reports'] as $r) {
        if ((int)$r['at'] > $now - MCC_SPY_STALE) {
            $lately[$r['kind']] = max($lately[$r['kind']] ?? 0, (int)$r['at']);
        }
    }
    $rows = '';
    $first = true;
    foreach (MCC_SPY_KINDS as $k => $v) {
        $old = isset($lately[$k]);
        $none = $k === 'block' && !$d['blocks'];
        $off = $old || $none;
        $extra = '';
        if ($k === 'block' && $d['blocks']) {
            $extra = "<select name='ref' aria-label='Which block'>";
            foreach ($d['blocks'] as $id => $who) {
                $extra .= "<option value='{$id}'>" . e(racket_block((int)$id)['name'] . ', ' . $who) . '</option>';
            }
            $extra .= '</select>';
        }
        $rows .= '<li' . ($off ? " class='off'" : '') . "><label><input type='radio' name='kind' value='{$k}' required" . ($off ? ' disabled' : ($first ? ' checked' : '')) . " />" . ui_icon($v['icon'], 22) . "<span><b>{$v['name']}</b><small>" . ($old ? 'Not news again before ' . date('l', $lately[$k] + MCC_SPY_STALE) : ($none ? 'None of the others holds a block' : $v['line'])) . "</small></span><em>{$v['points']} " . ($v['points'] === 1 ? 'point' : 'points') . '<small>' . ($v['traces'] === 1 ? '1 trace' : "{$v['traces']} traces") . "</small></em></label>{$extra}</li>";
        $first = $first && $off;
    }
    $o .= spy_form('report', "<ul class='kinds'>{$rows}</ul><label class='care'><input type='checkbox' name='careful' value='1' /> <span><b>Take care over it.</b> " . MCC_SPY_ENERGY[1] . '% of your energy in place of ' . MCC_SPY_ENERGY[0] . '%, and one trace fewer</span></label>'
        . ($wait > 0 ? "<p class='wait'>" . ui_icon('clock', 20) . '<span>Two letters in a day is a habit. The next in <b>' . city_clock($wait, true) . '</b></span></p>' : ($first ? "<p class='quiet'>You have written about everything there is. Give it a day or two.</p>" : "<button class='big'>Send the letter</button>")), [], 'write') . '</section>';
    $o .= "<section><h4>What you have left behind</h4>" . spy_notes($d['traces'], 'Not a thing. Your landlady would be proud.') . '</section></div>';
    $long = min(MCC_SPY_LONG, $day - 1);
    $o .= "<aside><section class='exit'><h4>The way out</h4><p class='fig'>" . money_formatter($worth) . '</p><p>is what you would be paid if you left now, for ' . (int)$m['points'] . ((int)$m['points'] === 1 ? ' point' : ' points') . '.' . ((int)$m['home'] > 0 ? ' The purse holds ' . money_formatter((int)$m['purse']) . '.' : ' Mrs Ambler pays cash, in an envelope for buttons.') . '</p>'
        . "<div class='stay'><span class='bar' role='img' aria-label='{$long} of " . MCC_SPY_LONG . " days'><i style='--v:" . (int)round(100 * $long / MCC_SPY_LONG) . "%'></i></span><small>" . ($long < MCC_SPY_LONG ? 'A point is worth more each day until day ' . MCC_SPY_LONG . ', when it has doubled' : 'A point is worth as much as it will ever be. There is no reason to wait') . '</small></div>'
        . spy_form('out', "<button class='" . ($d['hot'] ? 'danger ' : 'ghost ') . "big'>Get out</button>") . "<p class='quiet'>Found out, you get nothing.</p><details><summary>Or stay for good</summary><p>You stop writing. " . ((int)$m['home'] > 0 ? 'The purse goes home without you, and your old chair is given away.' : 'Mrs Ambler crosses you off.') . '</p>' . spy_form('stay', "<button class='ghost'>These are my people now</button>") . '</details></section>'
        . '<section><h4>Sent</h4>' . spy_letters(array_slice($d['reports'], 0, 8), 'Nothing yet. They will be wondering.') . '</section></aside></div>';
    return $o;
}

/* ---- the desk ---- */

/** The hearing that is on, for everybody in the gang. $voted: this player's vote, or null; $traces null where the page shows them already. */
function spy_view_hearing(array $h, ?array $traces, ?int $voted, array $ir): string
{
    $mine = (int)$h['accused'] === (int)$ir['userid'];
    $o = "<section class='hearing' id='hearing'><div class='chair'>" . art_face_img((int)$h['accused'], 120) . "<svg viewBox='0 0 160 60' aria-hidden='true'><path d='M4 60C8 28 30 18 58 11L80 26L102 11C130 18 152 28 156 60Z' fill='#2A2320'/><path d='M58 11L80 26L102 11L92 44L80 34L68 44Z' fill='#3A312C'/></svg></div><div><h4>" . ($mine ? 'They have a chair for you' : 'The chairs are out') . '</h4><p><b>' . e($h['caller_name']) . '</b> says that ' . ($mine ? 'you write' : '<b>' . e($h['name']) . '</b> writes') . ' to somebody outside. If the gang agrees: ' . lcfirst((MCC_SPY_SENTENCES[$h['sentence']] ?? MCC_SPY_SENTENCES['door'])[1]) . '.</p>';
    $o .= isset(MCC_SPY_ANSWERS[$h['answer']]) ? '<blockquote>' . e(MCC_SPY_ANSWERS[$h['answer']][1]) . '</blockquote>' : '';
    $o .= '<p>It is over in <b>' . city_clock((int)$h['ends'] - time(), true) . '</b>, or when everybody has voted. ' . ((int)$h['yes'] + (int)$h['no'] === 0 ? 'Nobody has voted yet.' : (int)$h['yes'] . ' for, ' . (int)$h['no'] . ' against.') . '</p>';
    if ($mine) {
        if ($h['answer'] === '') {
            $o .= "<div class='three'>";
            foreach (MCC_SPY_ANSWERS as $k => $a) {
                $o .= spy_form('answer', "<button class='ghost' name='answer' value='{$k}'><b>{$a[0]}</b><small>&ldquo;" . e($a[1]) . '&rdquo;</small></button>', ['id' => (int)$h['id']]);
            }
            $o .= '</div>';
        }
    } elseif ($voted === null) {
        $o .= "<div class='two'>" . spy_form('vote', "<button name='guilty' value='1'>It was them</button><button class='ghost' name='guilty' value='0'>It was not</button>", ['id' => (int)$h['id']], 'spy-row') . '</div>';
    } else {
        $o .= "<p class='quiet'>You said it was" . ($voted === 1 ? '' : ' not') . ' them.</p>';
    }
    return $o . "<p class='quiet'>Get it wrong and the vault pays them for it.</p></div></section>" . ($traces === null ? '' : '<section><h4>What there is to go on</h4>' . spy_notes($traces, 'Nothing. It has all gone cold.') . '</section>');
}

/** The desk: what was found, everybody it could be, a story to tell and a chair to put out. $d: 'traces', 'members', 'stories', 'past', 'hearing', 'gang'. */
function spy_view_desk(array $d, int $now): string
{
    global $userid;
    $crowd = array_filter($d['members'], fn (array $m): bool => (int)$m['boss'] === 0);
    $o = "<section class='desk'><header><h4 id='desk'>Who writes to whom</h4><p>" . ($d['traces'] ? 'Somebody has been careless. Each of these is true of whoever left it. If there are two of them at it, it may not all be the same person.' : 'Nothing has been found this week. Either nobody is writing home, or they are good.') . '</p></header>' . spy_notes($d['traces'], '');
    if ($d['traces'] && $crowd) {
        $o .= "<div class='wall'><header><h4>Who it could be</h4><p>Press somebody to rule them out. Only you see it.</p></header>" . spy_lineup($crowd, 'spy_facts_small', fn (array $p): string => 'lit', true, 'g' . $d['gang']) . '</div>';
    }
    $told = '';
    foreach ($d['stories'] as $s) {
        $told .= '<li><small>' . ucfirst(talk_ago($s['at'])) . '</small><ul>';
        foreach ($s['ways'] as $w => $way) {
            $names = array_map(fn (int $id): string => (string)($d['members'][$id]['username'] ?? 'somebody who has left'), $way['who']);
            $told .= $way['who'] ? '<li' . ($s['back'] === $w ? " class='back'" : '') . '><b>' . e($way['text']) . '</b>' . ($s['back'] === $w ? " <span class='tag bad'>This one turned up</span>" : '') . '<small>Told to ' . e(implode(', ', $names)) . '</small></li>' : '';
        }
        $told .= '</ul></li>';
    }
    $ready = !$d['stories'] || $d['stories'][0]['at'] <= $now - MCC_SPY_STORY_EVERY;
    $o .= "<div class='desk-two'><section><h4>Tell them a story</h4><p>The same story, told three ways. If one of them turns up across town, you know who had heard it like that. A careful one asks around first, and that leaves a trace too.</p>";
    $ears = array_filter($d['members'], fn (array $m): bool => (int)$m['userid'] !== $userid);
    if (count($ears) < 2) {
        $o .= "<p class='quiet'>There is nobody to tell.</p>";
    } elseif (!$ready) {
        $o .= "<p class='quiet'>You told one lately. The next from " . date('l H:i', $d['stories'][0]['at'] + MCC_SPY_STORY_EVERY) . '.</p>';
    } else {
        $in = "<fieldset class='baits'><legend>About</legend>";
        $i = 0;
        foreach (MCC_SPY_BAITS as $k => $b) {
            $in .= "<label><input type='radio' name='bait' value='{$k}'" . ($i++ === 0 ? ' checked' : '') . " /><span><b>{$b['name']}</b><small>" . e(implode(', or ', $b['ways'])) . '</small></span></label>';
        }
        $in .= "</fieldset><fieldset class='ears'><legend>Who hears which</legend>";
        $i = 0;
        foreach (array_slice($ears, 0, 60) as $m) {
            $id = (int)$m['userid'];
            $in .= "<div role='radiogroup' aria-label='" . e((string)$m['username']) . "'><span>" . e((string)$m['username']) . '</span>';
            foreach (['1st', '2nd', '3rd', 'None'] as $w => $word) {
                $in .= "<label><input type='radio' name='who[{$id}]' value='" . ($w === 3 ? 9 : $w) . "'" . ($i % 3 === $w ? ' checked' : '') . " /><span>{$word}</span></label>";
            }
            $in .= '</div>';
            $i++;
        }
        $o .= "<details><summary>Choose who hears what</summary>" . spy_form('plant', $in . '</fieldset><button>Tell it</button><small>' . money_formatter(MCC_SPY_STORY_COST) . ' from the vault for each of them: these things are said over a drink</small>', [], 'plant') . '</details>';
    }
    $o .= ($told !== '' ? "<h5>Told already</h5><ul class='told'>{$told}</ul>" : '') . '</section><section><h4>Put the chairs out</h4>';
    if ($d['hearing'] !== null) {
        $o .= "<p class='quiet'>There is a hearing on. <a href='#hearing'>Everybody has a vote</a>.</p>";
    } elseif (count($d['traces']) < MCC_SPY_CASE) {
        $o .= "<p class='quiet'>You need " . MCC_SPY_CASE . ' traces that are still warm before you can say a name out loud. You have ' . count($d['traces']) . '.</p>';
    } else {
        $list = '';
        foreach ($crowd as $m) {
            $list .= (int)$m['userid'] === $userid ? '' : "<option value='{$m['userid']}'>" . e((string)$m['username']) . '</option>';
        }
        $s = '';
        foreach (MCC_SPY_SENTENCES as $k => $v) {
            $s .= "<label><input type='radio' name='sentence' value='{$k}'" . ($k === 'door' ? ' checked' : '') . " /><span><b>{$v[0]}</b><small>{$v[1]}</small></span></label>";
        }
        $o .= '<p>Say a name. Everybody votes, for a day. Get it wrong and the vault pays them, and you hold your tongue for a week.</p>' . ($list === '' ? '' : spy_form('accuse', "<label for='acc'>It was</label><select id='acc' name='who' required><option value=''>Somebody</option>{$list}</select><fieldset class='baits'><legend>And if it was</legend>{$s}</fieldset><button class='danger'>Call the hearing</button>", [], 'accuse'));
    }
    if ($d['past']) {
        $o .= "<h5>Heard before</h5><ul class='past'>";
        foreach ($d['past'] as $h) {
            $o .= '<li><b>' . e((string)$h['name']) . '</b> <span>' . (['guilty' => 'It was them. They wrote to ' . e(gang_plain($h['sent_by'])), 'wrong' => 'It was not them. Paid ' . money_formatter((int)$h['sum']) . ' for it', 'clear' => 'Let off', 'ran' => 'Did not wait to hear'][$h['state']] ?? '') . "</span> <small>" . date('j M', (int)$h['ends']) . '</small></li>';
        }
        $o .= '</ul>';
    }
    return $o . '</section></div></section>';
}

/* ---- the back office, and Mrs Ambler ---- */

/** The way home for one agent, in the hands of whoever sent them. 'promised': when the two gangs signed that there would be no spies, or null. */
function spy_view_recall(array $a, int $now): string
{
    if ($a['state'] === 'over') {
        return '';
    }
    $asked = $a['state'] === 'asked';
    $by = (int)($a['promised'] ?? 0) + MCC_PACT_GRACE;
    return ($a['promised'] === null || $asked ? '' : "<p class='due'>You have signed with these people that there would be no spies. " . ($by > $now ? 'Call this one home before <b>' . date('l H:i', $by) . '</b>. Found out after that, they break the treaty.' : 'If this one is found out now, the treaty is broken, by you.') . '</p>')
        . spy_form('recall', "<button class='ghost'>" . ($asked ? 'Take it back' : 'Call them home') . '</button><small>' . ($asked ? 'The purse goes back in the vault.' : 'They are home at once, and paid for what they have sent.') . '</small>', ['id' => (int)$a['id']], 'spy-row');
}

/** For whoever decides on war: who is out, what they wrote, and a way to send somebody. $d: 'agents', 'letters', 'members', 'targets', 'vault', 'powers'. */
function spy_view_office(array $d, int $now): string
{
    $o = "<section class='office' id='agents'><h4>The back office</h4>";
    foreach ($d['agents'] as $a) {
        $name = e((string)$a['username']);
        $g = e(gang_plain($a['target_name']));
        $o .= "<article class='agent'>" . art_face_img((int)$a['userid'], 64) . "<div><h5>{$name}, for {$g}</h5><p>" . match (in_array($a['how'], ['off', 'lost'], true) ? $a['how'] : $a['state']) {
            'off' => 'Called off. Nobody went.',
            'lost' => 'Has left the city, and will not be writing.',
            'asked' => 'Has been asked, and has not answered.',
            'out' => 'Has walked out, and is waiting on their step.',
            'in' => 'Inside for ' . ((int)$a['joined'] > $now - 86400 ? 'less than a day' : spy_day((int)$a['joined'], $now) . ' days') . '. ' . (int)$a['points'] . ' points in what they have sent.',
            default => ['home' => 'Came out, with nobody the wiser.', 'caught' => 'Was found out.', 'stayed' => 'Stayed there.', 'refused' => 'Said no.', 'lapsed' => 'Never got in.', 'ran' => 'Got out by the window.', 'gone' => 'Was thrown out, and does not know why.', 'folded' => 'Came home when there was nothing left there.', 'void' => 'Was sent home by the people who run the city.'][$a['how']] ?? '',
        } . ((int)$a['purse'] > 0 && $a['state'] !== 'over' ? ' Purse: ' . money_formatter((int)$a['purse']) . '.' : '') . '</p>' . spy_view_recall($a, $now) . (isset($d['letters'][(int)$a['id']]) ? spy_letters($d['letters'][(int)$a['id']], '', true) : ($a['state'] === 'in' ? "<p class='quiet'>Not a word yet.</p>" : '')) . '</div></article>';
    }
    $may = count(array_filter($d['agents'], fn (array $a): bool => $a['state'] !== 'over')) < MCC_SPY_MOST;
    $who = '';
    $n = 0;
    foreach ($d['members'] as $m) {
        if ((int)$m['level'] >= MCC_SPY_LEVEL && !(int)$m['boss'] && !(int)$m['vice'] && (int)$m['user_level'] !== 0 && (int)$m['userid'] !== (int)$d['me']) {
            $who .= "<option value='{$m['userid']}'>" . e((string)$m['username']) . " (level {$m['level']}, purse up to " . money_formatter(days_share(MCC_SPY_PURSE, (int)$m['level'])) . ')</option>';
            $n++;
        }
    }
    $at = '';
    foreach ($d['targets'] as $t) {
        $at .= "<option value='{$t['gangID']}'>" . e(gang_plain($t['gangNAME'])) . ", {$t['size']} members</option>";
    }
    if (!$may) {
        $o .= "<p class='quiet'>You have " . MCC_SPY_MOST . ' out. That is as many as anybody can keep straight.</p>';
    } elseif ($who === '' || $at === '') {
        $o .= "<p class='quiet'>" . ($who === '' ? 'There is nobody here you could send. It takes somebody of level ' . MCC_SPY_LEVEL . ' or more, without an office.' : 'There is no gang big enough to hide in. It takes ' . MCC_SPY_SIZE . ' members.') . '</p>';
    } else {
        $o .= '<details' . ($d['agents'] ? '' : ' open') . "><summary>Send somebody</summary><p>They leave your gang where everybody can see it, and ask to be let in over there. Only the two of you, and whoever else here decides on war, know why.</p>" . spy_form('ask', "<label>Ask<select name='who' required>{$who}</select></label><label>To go into<select name='target' required>{$at}</select></label>"
            . (gang_can($d['powers'], 'vault') ? "<label>A purse<input type='text' inputmode='numeric' name='purse' placeholder='0' autocomplete='off' /></label>" : '') . "<button class='big'>Have a quiet word</button><small>The purse leaves the vault now. They are paid out of it for what they write, and the rest comes back. If your gang closes first, the rest is shared out with the vault.</small>", [], 'send') . '</details>';
    }
    return $o . '</section>';
}

/** The stationer, who hires people with no gang. $targets are the residents' gangs. */
function spy_view_ambler(array $targets, array $ir, bool $busy): string
{
    $o = "<section class='ambler'><div class='shop'>" . spy_shop_art() . "</div><div><h4>Mrs Ambler, stationer</h4><p>She sells envelopes, ink and blotting paper, and she likes to know what people write on them. If you belong to nobody, she will pay you to join one of the city's older houses and send her a line now and then.</p><p class='quiet'>Residents run these houses. They look for spies too, and they are fairer about it than most: work hard for them, and they will not want it to be you.</p>";
    if ((int)$ir['gang'] > 0) {
        return $o . "<p>You have a gang, so she has only a pencil for you. It takes somebody in your own gang who decides on war to send you anywhere.</p></div></section>";
    }
    if ((int)$ir['level'] < MCC_SPY_LEVEL || $busy) {
        return $o . '<p>' . ($busy ? 'She looks at you, and then at the calendar. A face needs ' . MCC_SPY_REST_DAYS . ' days to be forgotten.' : 'Come back at level ' . MCC_SPY_LEVEL . '. It takes that long to learn to keep a straight face.') . '</p></div></section>';
    }
    $list = '';
    foreach ($targets as $t) {
        if ($t['charter'] !== null) {
            $list .= "<li>" . gang_crest((int)$t['gangID'], gang_plain($t['gangNAME']), '', 40) . '<span><b>' . e(gang_plain($t['gangNAME'])) . "</b><small>{$t['size']} members" . ((int)$t['size'] >= (int)$t['gangCAPACITY'] ? ', and full tonight' : '') . '</small></span>' . spy_form('hire', "<button class='ghost'>Take the job</button>", ['target' => (int)$t['gangID']]) . '</li>';
        }
    }
    return $o . ($list === '' ? "<p>Nothing this week, dear. None of the old houses has enough people in it to hide behind.</p>" : "<ul class='houses'>{$list}</ul>") . '</div></section>';
}

/** Her window at night: ink, envelopes, and somebody who has been looking at the pens for a long time. */
function spy_shop_art(): string
{
    $o = "<svg viewBox='0 0 320 260' role='img' aria-label='A stationer&#039;s window at night, with somebody outside it'><path fill='#101014' d='M0 0H320V260H0Z'/><path fill='#1E2A2B' d='M18 20H302V232H18Z'/><path fill='#27393A' d='M18 20H302V52H18Z'/><path fill='#E9C46A' d='M34 64H206V186H34Z'/><path fill='#D8AE4C' d='M34 150H206V186H34Z'/><path fill='#16201F' d='M222 64H288V232H222Z'/><path fill='#CFA548' d='M231 74H279V150H231Z'/><path fill='#1E2A2B' d='M117 64H123V186H117Z'/><circle cx='280' cy='176' r='3.5' fill='#E3B53A'/>";
    $o .= "<text x='160' y='43' text-anchor='middle' font-family='Big Shoulders,Arial Narrow,sans-serif' font-weight='900' font-size='20' fill='#E9E1CC'>Ambler, Stationer</text>";
    foreach ([[44, 118, 34, '#F1E8D0'], [50, 108, 34, '#E4D8B8'], [84, 126, 28, '#F1E8D0']] as [$x, $y, $w, $c]) {           // envelopes
        $o .= "<path fill='{$c}' d='M{$x} {$y}h{$w}v22h-{$w}z'/><path fill='none' stroke='#8A6D2E' stroke-width='1.4' d='M{$x} {$y}l" . $w / 2 . " 12l" . $w / 2 . " -12'/>";
    }
    foreach ([[134, '#24465C'], [152, '#7A2E2B'], [170, '#16181D'], [188, '#2F5140']] as [$x, $c]) {                          // bottles of ink
        $o .= "<path fill='{$c}' d='M{$x} 134h11v14h-11z'/><path fill='#3A2F12' d='M" . ($x + 3) . " 129h5v5h-5z'/>";
    }
    return $o . "<path fill='#5B4520' d='M34 148H206V152H34Z'/><path stroke='#5B4520' stroke-width='1.6' d='M136 72v34M146 72v28M156 72v36M166 72v30M176 72v33'/>"
        . "<path fill='#0B0B0D' d='M66 260C64 214 70 186 84 176C78 170 76 162 78 154L66 151L68 146L80 146C81 134 86 128 96 128C106 128 111 134 112 146L124 147L125 152L113 154C115 162 113 170 107 176C122 186 128 214 126 260Z'/><path fill='#24303A' d='M0 232H320V260H0Z' opacity='.55'/></svg>";
}

/** People who were found out lately, whoever they were writing to. */
function spy_view_faces(array $rows): string
{
    if (!$rows) {
        return '';
    }
    $o = "<section class='known'><h4>Faces people remember</h4><ul>";
    foreach ($rows as $r) {
        $o .= '<li>' . art_face_img((int)$r['accused'], 48) . "<span><b>" . gang_player_link((int)$r['accused'], (string)$r['name']) . '</b><small>Found out in ' . e(gang_plain((string)$r['gangNAME'])) . ' on ' . date('j F', (int)$r['ends']) . ', writing to ' . e(gang_plain((string)$r['sent_by'])) . '</small></span></li>';
    }
    return $o . '</ul></section>';
}
