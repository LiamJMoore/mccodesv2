<?php
declare(strict_types=1);

/** LMCodes: the president's chair, when somebody else has to mind it: the room in yourgang.php, and the line about it in the others. The rules are in GangChair.php. */

/** A line over the other rooms of the gang while something is going on. $g is from gang_get(). */
function chair_line(array $g, int $me): string
{
    if (($g['chair'] ?? null) === null) {
        return '';
    }
    [$who, $was, $on] = [e((string)$g['chair_who']), e((string)$g['chair_was']), date('l j F', (int)$g['chair_at'])];
    $say = match (true) {
        $g['chair'] === 'told' && $who === '' => "Nobody has seen {$was} since " . date('j F', (int)$g['chair_since']) . ', and nobody is minding the chair.',
        $g['chair'] === 'vote' => "Should {$who} have {$was}&#039;s chair? The gang has until {$on} to say.",
        $g['chair'] === 'won' => "{$who} has the chair for good on {$on}, unless {$was} is back first.",
        default => ((int)$g['gangACTING'] === $me ? 'You are' : "{$who} is") . " minding the chair for {$was}.",
    };
    return "<p class='chair-line'>" . ui_icon('clock', 18) . "<span>{$say} <a href='yourgang.php?action=chair'>" . ($g['chair'] === 'vote' ? 'Have your say' : 'How it goes') . '</a></span></p>';
}

/** The office: the chair under its lamp, with nobody in it, or somebody on the edge of the desk who is only minding it. */
function chair_art(bool $minded): string
{
    $o = "<svg class='chair-art' viewBox='0 0 360 250' role='img' aria-label='" . ($minded ? 'The president&#039;s chair, empty, with somebody minding it from the edge of the desk' : 'The president&#039;s chair, with nobody in it') . "'><rect width='360' height='250' fill='#141216'/>";
    $o .= "<path d='M0 196h360v54H0z' fill='#1D1916'/><path d='M0 196h360' stroke='#33291F' stroke-width='2'/><path d='M0 150h360M60 0v150M150 0v150M240 0v150M330 0v150' stroke='#1C191D' stroke-width='2'/>";
    $o .= "<path d='M166 34 78 214h204L194 34z' fill='#F0C24B' opacity='.09'/><path d='M170 34 116 214h128L190 34z' fill='#F0C24B' opacity='.1'/><ellipse cx='180' cy='214' rx='100' ry='13' fill='#F0C24B' opacity='.12'/><path d='M180 0v18' stroke='#5B5348' stroke-width='3'/><path d='M158 36q3-19 22-19t22 19z' fill='#4F6B57'/><ellipse cx='180' cy='36' rx='13' ry='4' fill='#FFE7A0'/>";
    // a window with the blind down
    $o .= "<path d='M22 40h54v74H22z' fill='#1B2230' stroke='#2F2A28' stroke-width='4'/><path d='M24 52h50M24 63h50M24 74h50M24 85h50M24 96h50' stroke='#33405A' stroke-width='3'/>";
    // the chair: wings, buttons, castors
    $o .= "<path d='M150 96q0-26 30-26t30 26l5 66h-70z' fill='#6B2A22'/><path d='M157 98q1-19 23-19t23 19l3 55h-52z' fill='#8A392E'/><g fill='#5A221B'><circle cx='169' cy='103' r='2.3'/><circle cx='180' cy='98' r='2.3'/><circle cx='191' cy='103' r='2.3'/><circle cx='174' cy='120' r='2.3'/><circle cx='186' cy='120' r='2.3'/><circle cx='169' cy='137' r='2.3'/><circle cx='180' cy='137' r='2.3'/><circle cx='191' cy='137' r='2.3'/></g>";
    $o .= "<path d='M138 158q42-13 84 0l3 17h-90z' fill='#9A4435'/><path d='M133 136q9-6 13 1l1 40h-11zM227 136q-9-6-13 1l-1 40h11z' fill='#5A221B'/><path d='M178 175h4v24h-4zM148 209l31-13 2 0 31 13' fill='none' stroke='#8D8576' stroke-width='4' stroke-linecap='round'/><circle cx='148' cy='212' r='4' fill='#0E0D0F'/><circle cx='212' cy='212' r='4' fill='#0E0D0F'/><circle cx='180' cy='214' r='4' fill='#0E0D0F'/>";
    // a hat on the arm: it is still somebody's
    $o .= "<path d='M208 134q18-6 36 0 3 3-3 4-15 3-30 0-6-1-3-4z' fill='#2B2A2F'/><path d='M215 133q-1-14 11-13 12-1 11 13-11 3-22 0z' fill='#3A393F'/><path d='M215 130q11 3 22 0v3q-11 3-22 0z' fill='#C9A24A'/>";
    // the desk
    $o .= "<path d='M262 150h98v12h-98z' fill='#4A3524'/><path d='M270 162h90v52h-90z' fill='#33251A'/><path d='M282 172h60v16h-60zM282 194h60v14h-60z' fill='#3D2C1E'/><path d='M309 180h7M309 201h7' stroke='#C9A24A' stroke-width='2.5'/>";
    if ($minded) {        // sitting on the edge of it, facing the chair
        $o .= "<path d='M286 98q15-10 27 3l7 49h-39z' fill='#46505C'/><path d='M282 146q-16 1-19 12l-5 48h13l7-36 40-4 1-20z' fill='#343B45'/><path d='M258 204h15l-1 9h-21q0-6 7-9z' fill='#0E0D0F'/><path d='M290 106q-9 19-16 27l-14 6 2 6 19-4 17-23z' fill='#3A424D'/><circle cx='259' cy='142' r='4.5' fill='#C59A78'/><path d='M293 92h9v10h-9z' fill='#B48A69'/><circle cx='297' cy='83' r='11.5' fill='#C59A78'/><path d='M286 81q-1-13 12-13t12 14l-3 7q-2-9-6-11-9 3-15 3z' fill='#26211E'/>";
    } else {
        $o .= "<path d='M286 140h26v10h-26z' fill='#D8D0BC'/><path d='M289 137h26v10h-26z' fill='#EEE7D5'/><path d='M293 141h17M293 144h12' stroke='#8D8576'/>";
    }
    return $o . '</svg>';
}

/** The room. */
function yc_room(array $y): void
{
    global $db, $userid;
    $g = $y['gang'];
    $gang = (int)$g['gangID'];
    $c = chair_live($gang) ?? $db->row("SELECT * FROM `v4_gang_chair` WHERE `gang` = ? AND `state` IN ('back', 'passed') ORDER BY `id` DESC LIMIT 1", [$gang]);
    if ($c === null) {
        $days = MCC_CHAIR_DAYS;
        echo "<div class='chair'>" . chair_art(false) . "<div><h4>The chair is taken</h4><p>" . ($y['role'] === 'president' ? 'It is yours.' : 'There is nothing to mind.') . " If a president stops coming, the gang does not stop with them.</p></div></div>" . yc_rules() . "<p class='quiet'>A president who opens any page before the {$days['pass']} days are up has the chair again, there and then.</p>";
        return;
    }
    if ($c['live'] === null) {
        yc_account($c, $y);
        return;
    }
    $now = time();
    $at = chair_dates($c);
    [$who, $was] = [e((string)$c['acting_name']), e((string)$c['boss_name'])];
    $mine = (int)$c['acting'] === (int)$userid && $c['state'] !== 'told';
    [$head, $say] = match ($c['state']) {
        'told' => $c['sat'] > 0 || (int)$c['next_at'] <= $now ? ['Nobody is minding it', "There is nobody who was here before, is still about, and has not turned it down. It is asked again every day."]
            : ["Where is {$was}?", "Nobody has seen {$was} since " . date('l j F', (int)$c['since']) . '. Nothing has changed yet. On ' . date('l j F', $at['seat']) . ' somebody minds the chair.'],
        'held' => [$mine ? 'You are minding it' : "{$who} is minding it", "{$was} has been gone since " . date('j F', (int)$c['since']) . ' and is still the president. One visit, and the chair is theirs again.'],
        'vote' => ["Should {$who} keep it?", "{$was} has been gone since " . date('j F', (int)$c['since']) . '. The gang has until ' . date('l j F, H:i', (int)$c['next_at']) . ' to say.'],
        default => [$mine ? 'It is nearly yours' : "It is nearly {$who}&#039;s", "The gang said yes, {$c['yes']} for and {$c['no']} against out of {$c['of']}. On " . date('l j F', (int)$c['next_at']) . " it is done. If {$was} walks in before that, it is not."],
    };
    echo "<div class='chair'>" . chair_art($c['state'] !== 'told') . "<div><h4>{$head}</h4><p>{$say}</p>";
    if ($c['state'] === 'vote') {
        echo yc_vote($c, $y, $now);
    }
    if ($mine) {
        echo "<details class='chair-up'><summary>I cannot do this</summary><p>You get up, and whoever is next sits down. It is not offered to you again.</p>" . yg_form('chair_up', "<button class='ghost'>Get up</button>") . '</details>';
    }
    echo '</div></div>';
    $step = ['told' => 0, 'held' => 1, 'vote' => 2, 'won' => 3][$c['state']];
    $marks = [[(int)$c['told'], 'Everybody was told'], [(int)$c['sat'] ?: $at['seat'], $who !== '' ? "{$who} sat down" : 'Somebody minds it'], [$c['state'] === 'vote' || $c['state'] === 'won' ? $at['count'] - 7 * 86400 : $at['vote'], 'The gang is asked'], [$c['state'] === 'won' ? (int)$c['counted'] : $at['count'], 'It is counted'], [$at['pass'], 'It is for good']];
    if ($c['state'] === 'won') {
        $marks[2][0] = (int)$c['counted'] - 7 * 86400;
    }
    echo "<ol class='chair-road'>";
    foreach ($marks as $i => [$when, $what]) {
        $done = $i <= $step;
        echo '<li class=\'' . ($done ? 'done' : ($i === $step + 1 ? 'next' : '')) . "'><b>" . date('j M', $when) . "</b><span>{$what}</span></li>";
    }
    echo '</ol>';
    $floor = chair_floor($gang);
    if ($floor !== null) {
        echo "<div class='chair-may'><section><h4>What minding it means</h4><p>Taking people in, running operations, building, writing on the wall and paying out.</p></section><section><h4>What it does not</h4><p>No wars, no new ranks or names, no other vice-president, no closing the gang and no handing it over. " . (gang_sum(...$floor) !== '' ? gang_sum(...$floor) . ' of the vault stays where it is: ' . MCC_CHAIR_KEEP . '% of what was in it on the first day. That goes for everybody but the president.' : '') . '</p></section></div>';
    }
    echo yc_rules();
    if ((int)$c['seated'] > 0) {
        echo yc_log($gang, (int)$c['seated'], $now, "Since {$was} went");
    }
}

/** The question, for whoever may answer it. */
function yc_vote(array $c, array $y, int $now): string
{
    global $db, $userid;
    $ids = array_map('intval', array_column($y['members'], 'userid'));
    $rows = $db->all('SELECT `userid`, `gang`, `user_level`, `laston`, `daysingang` FROM `users` WHERE `userid` IN (' . implode(',', $ids ?: [0]) . ')');
    $may = array_column(chair_voices($c, $rows, $now), null, 'userid');
    $said = array_column($db->all('SELECT `userid`, `yes` FROM `v4_gang_chair_says` WHERE `chair` = ?', [(int)$c['id']]), 'yes', 'userid');
    $o = "<p class='quiet'>" . count(array_intersect_key($said, $may)) . ' of the ' . count($may) . ' who were here before have said. It takes more than half of them. Nobody is told who said what.</p>';
    if (!isset($may[(int)$userid])) {
        return $o . "<p>You came after " . e((string)$c['boss_name']) . " went, so this is not yours to say.</p>";
    }
    $mine = $said[(int)$userid] ?? null;
    return $o . yg_form('chair_say', "<button name='yes' value='1'" . ($mine !== null && (int)$mine === 1 ? " class='said' aria-pressed='true'" : '') . ">Yes</button><button name='yes' value='0' class='ghost" . ($mine !== null && (int)$mine === 0 ? " said' aria-pressed='true'" : "'") . '>No</button>', [], 'yg-row chair-ask')
        . ($mine !== null ? "<p class='quiet'>You said " . ((int)$mine === 1 ? 'yes' : 'no') . '. You can change it until it is counted.</p>' : '');
}

/** How it goes, for anybody who wants to know before it matters. */
function yc_rules(): string
{
    $d = MCC_CHAIR_DAYS;
    return "<details class='chair-rules'><summary>The rules of it</summary><ul><li><b>{$d['told']} days</b> without the president, and everybody is told.</li><li><b>{$d['seat']} days</b>, and somebody minds the chair: the vice-president if they are about, or else whoever has been here longest.</li><li><b>{$d['vote']} days</b>, and the gang is asked. Only people who were here before the president went have a say, accounts that share a door count as one, and whoever was thrown out since counts against.</li><li><b>{$d['count']} days</b>, and it is counted. More than half have to say yes. If most say no, it is somebody else&#039;s turn.</li><li><b>{$d['pass']} days</b>, and the chair changes hands. The old president keeps their place in the gang.</li></ul></details>";
}

/** What the gang wrote down between two moments. */
function yc_log(int $gang, int $from, int $to, string $title): string
{
    global $db;
    $o = '';
    foreach ($db->all('SELECT `gevTIME`, `gevTEXT` FROM `gangevents` WHERE `gevGANG` = ? AND `gevTIME` BETWEEN ? AND ? ORDER BY `gevID` DESC LIMIT 25', [$gang, $from, $to]) as $r) {
        $o .= '<li><time>' . date('j M', (int)$r['gevTIME']) . "</time><span>{$r['gevTEXT']}</span></li>";
    }
    return $o === '' ? '' : "<h4>{$title}</h4><ol class='chair-log'>{$o}</ol><p><a href='yourgang.php?action=log'>All of the log</a></p>";
}

/** Afterwards: what was decided while they were out. */
function yc_account(array $c, array $y): void
{
    [$who, $was, $gone] = [e((string)$c['acting_name']), e((string)$c['boss_name']), max(1, intdiv((int)$c['ended'] - (int)$c['since'], 86400))];
    $me = (int)$GLOBALS['userid'] === (int)$c['boss'];
    [$head, $say] = $c['state'] === 'passed'
        ? [$me ? 'It was yours' : "{$who} has the chair", ($me ? 'You were' : "{$was} was") . " gone {$gone} days. On " . date('l j F', (int)$c['ended']) . " the gang gave the chair to {$who}, {$c['yes']} for and {$c['no']} against out of {$c['of']}. " . ($me ? 'Your place was kept, and they still call you the old boss.' : "{$was} keeps a place here, and is still called the old boss.")]
        : [$me ? 'It is yours again' : "{$was} is back", ($me ? 'You were' : "{$was} was") . " gone {$gone} days, and came back on " . date('l j F', (int)$c['ended']) . '. ' . ((int)$c['seated'] > 0 ? ($who !== '' ? "{$who} minded the chair." : 'The chair was minded for some of it.') : 'Nobody had to mind the chair.')];
    echo "<div class='chair'>" . chair_art(false) . "<div><h4>{$head}</h4><p>{$say}</p></div></div>" . ((int)$c['seated'] > 0 ? yc_log((int)$c['gang'], (int)$c['seated'], (int)$c['ended'], $me ? 'While you were out' : "While {$was} was out") : '') . yc_rules();
}

/** Somebody who had the chair and lost it by being away is still somebody: who that is, for the list of members. */
function chair_old_bosses(int $gang): array
{
    global $db;
    return array_map('intval', array_column($db->all("SELECT DISTINCT `boss` FROM `v4_gang_chair` WHERE `gang` = ? AND `state` = 'passed'", [$gang]), 'boss'));
}

function yc_do_say(int $gang, int $me): string
{
    $r = chair_say($gang, $me, in_int('yes', 0, $_POST) === 1);
    return yg_said($r, 'Heard', 'You said ' . (($r['yes'] ?? false) ? 'yes' : 'no') . '. It is counted on ' . date('l j F', $r['until'] ?? 0) . '.', 'info');
}

function yc_do_up(int $gang, int $me): string
{
    return yg_said(chair_get_up($gang, $me), 'You got up', 'Whoever is next has been asked.', 'info');
}
