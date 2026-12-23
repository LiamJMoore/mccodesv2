<?php
declare(strict_types=1);

/** LMCodes: the school as it is shown. Nothing here changes anything; the rules are in School.php, SchoolClass.php, SchoolExam.php and SchoolDegree.php. */
const MCC_SCHOOL_KINDS = [      // what it is called, how it goes, for the page before it begins
    'paper' => ['A written paper', 'Eight questions with three answers each. Six are off the blackboard, and two are sums. You need seven right for a first.'],
    'lock' => ['Four settings', 'Four things to set, each from 1 to 5, and seven tries. After each try you are told how many are right, and how many belong somewhere else. Four tries or fewer is a first.'],
    'bench' => ['The beam', 'Five loads to balance. A load pulls by its weight times how far out it hangs. The beam leans a little by itself as well, and you must work out how much. After the third load they change the beam.'],
    'bout' => ['Ten blows', 'Each blow is given away by a sign, and there are five of each. What a sign means is different every evening, so find out, and remember.'],
    'stand' => ['Eight waves', 'You have not the wind to meet all of them in full. Being a little short is cheap, and being very short is not. The first look at each is right three times in four.'],
    'hill' => ['A load on a hill', 'Eight stretches of hill, with somebody on your back. You have not the wind to meet all of them in full. Being a little short is cheap, and being very short is not. The first look at each is right three times in four.'],
];
const MCC_SCHOOL_SETS = ['quiet' => ['First pin', 'Second pin', 'Third pin', 'Fourth pin'], 'mixing' => ['Water', 'Salts', 'Spirit', 'Flame'], 'sea' => ['Bearing', 'Range', 'Charge', 'Fuse']];
const MCC_SCHOOL_REGARD = [[12, 'Would do you a favour'], [7, 'Thinks well of you'], [3, 'Has begun to like you'], [0, 'Has no opinion yet'], [-3, 'Is not impressed'], [-99, 'Has you down as trouble']];

/** The words for an examination: the one with waves is a hill when it is not the sea. */
function school_kind(string $kind, string $board): array
{
    return MCC_SCHOOL_KINDS[$kind === 'stand' && $board !== 'sea' ? 'hill' : $kind];
}

function school_thinks(int $regard): string
{
    foreach (MCC_SCHOOL_REGARD as [$at, $words]) {
        if ($regard >= $at) {
            return $words;
        }
    }
    return '';
}

/** One of the people at the school, head and shoulders. */
function school_face(string $kind, string $key): string
{
    return "<span class='sch-face' aria-hidden='true'>" . person_svg(school_words('people')[$kind][$key]['face']) . '</span>';
}

/** The front of the class: the teacher before a blackboard with their subject on it. 960 by 330, and a telephone shows the middle 560. */
function school_front(string $teacher, string $board): string
{
    $l = fn (string $d, float $w = 3): string => "<path d='{$d}' stroke-width='{$w}'/>";
    $chalk = match ($board) {
        'law' => $l('M90 70v110M40 92h100M40 92l-22 50h44zM140 92l-22 50h44zM60 184h60') . $l('M200 80h70M200 100h54M200 120h64M200 160h40'),
        'words' => $l('M20 70q20-26 34 0t34 0M20 110q14 20 28 0t28 0 28 0M20 150c30-30 50 26 80-4s30 10 44-6') . $l('M180 60l26 110M180 170l30-110M172 128h50') . $l('M250 80h30M250 104h22M250 128h30'),
        'figures' => $l('M30 50v130M100 50v130M20 74h270M170 50v130') . $l('M46 92h36M46 112h30M46 132h36M46 160h36M116 92h36M116 112h28M116 132h36M190 170v-24M212 170v-44M234 170v-30M256 170v-64'),
        'power' => $l('M30 60l60-14 50 20 60-18 70 22v96l-66 16-54-20-60 18-60-22z') . $l('M90 46l12 60-20 62M140 66l-6 50 16 44M200 48l-14 70 18 60') . $l('M232 104l16 16M248 104l-16 16', 5),
        'body' => $l('M80 60a18 18 0 1 0 .1 0M80 96v54M80 104l-36 26M80 104l36 26M80 150l-22 40M80 150l22 40M62 112h36M64 124h32M66 136h28') . $l('M180 90h20l10-26 16 60 12-34h40') . $l('M190 160h60M220 140v40'),
        'mixing' => $l('M50 60h30M56 60v36l-32 70q-4 14 10 14h62q14 0 10-14L74 96V60M36 140h58') . $l('M180 90l20-12 20 12v24l-20 12-20-12zM220 90l20-12 20 12v24l-20 12M200 126v24M188 150h24'),
        'trades' => $l('M20 180h120M30 180q50-130 100 0M50 180q30-80 60 0M80 92v18M44 132l14 8M116 132l-14 8') . $l('M180 160l40-60 50 60zM170 100l110-6M190 100v24M260 95v24'),
        'sea' => $l('M20 160q16-16 32 0t32 0 32 0 32 0M50 144h70l-14 20H62zM84 144V62l36 66H84') . $l('M230 60a46 46 0 1 0 .1 0M230 74v64M198 106h64M230 74l-8 32 8 32 8-32z'),
        'ring' => $l('M70 60a15 15 0 1 0 .1 0M70 90l-6 50-22 46M64 140l26 44M68 104l34 4 16-20M68 104l-22 20 14 16') . $l('M150 90h50M190 80l12 10-12 10') . $l('M240 60a15 15 0 1 0 .1 0M240 90l8 52 20 44M248 142l-22 44M242 106l-28 6'),
        default => $l('M40 60h70v70q0 30-35 44-35-14-35-44zM75 96a10 10 0 1 0 .1 0M75 114v26') . $l('M170 170V120h12v-14h14v26h14v-18h14v30h14v-12h14v38z') . $l('M170 84h90'),
    };
    $face = person_clean(school_words('people')['teachers'][$teacher]['face']);
    $dark = in_array($teacher, ['pym', 'master'], true);
    $wall = $dark ? '#15171D' : ['law' => '#33403A', 'words' => '#33403A', 'figures' => '#3D3A30', 'power' => '#3A2B2B', 'body' => '#38474A', 'mixing' => '#2E3440', 'trades' => '#403629', 'sea' => '#263B43', 'ring' => '#402A28', 'quiet' => '#24262E'][$board];
    $low = px_mix($wall, '#000000', .35);
    $lit = $dark ? "<path d='M700 330V214h12v116z' fill='#E6DDC4'/><path d='M706 212c-9-12 0-20 0-30 4 10 10 18 0 30z' fill='#F3C04A'/>" : "<path d='M784 34h150v140H784z' fill='#141C24'/><path d='M794 44h60v56h-60zM864 44h60v56h-60zM794 108h60v56h-60zM864 108h60v56h-60z' fill='#7E96A2'/><path d='M794 100l60-26v26zM864 72l60-20v48h-60zM794 164v-20l60-18v38zM864 164v-46l60-8v54z' fill='#5C7480'/>";
    return "<svg class='sch-front' viewBox='0 0 960 330' preserveAspectRatio='xMidYMid slice' aria-hidden='true'><path d='M0 0h960v330H0z' fill='{$wall}'/><path d='M0 236h960v94H0z' fill='{$low}'/>{$lit}"
        . "<path d='M212 18h356v222H212z' fill='#6B4A2E'/><path d='M222 28h336v202H222z' fill='#1D2B27'/><g transform='translate(232 14)' fill='none' stroke='#D9DED2' stroke-linecap='round' stroke-linejoin='round' opacity='.85'>{$chalk}</g><path d='M300 240h60v6h-60zM420 240h26v6h-26z' fill='#E6E6DC'/>"
        . "<g transform='translate(520 0) scale(.69)'>" . person_bust($face, 'sf', true) . '</g>'
        . "<path d='M0 300h960v30H0z' fill='#4A3524'/><path d='M0 296h960v6H0z' fill='#7A5637'/><path d='M250 296v-10h86v10zM256 286v-8h78v8z' fill='#8E3B2B'/><path d='M258 278v-7h70v7z' fill='#C9B98C'/><circle cx='466' cy='284' r='12' fill='#A3473B'/><path d='M466 273q2-7 8-8' stroke='#4A3524' stroke-width='3' fill='none'/></svg>";
}

/** Five sheets, so many of them written on. */
function school_notes(int $n): string
{
    return "<span class='sch-notes' role='img' aria-label='{$n} of " . MCC_SCHOOL_NOTES . " pages of notes'>" . str_repeat("<i class='on'></i>", $n) . str_repeat('<i></i>', max(0, MCC_SCHOOL_NOTES - $n)) . '</span>';
}

function school_grade_name(int $grade): string
{
    return MCC_SCHOOL_GRADES[$grade][0] ?? 'No grade';
}

/** The tabs over every page of the school. */
function school_tabs(string $on, array $me, int $now): string
{
    $o = "<nav class='tabs' aria-label='The school'>";
    foreach (['' => 'Courses', 'class' => 'Class', 'exam' => 'Exams', 'degree' => 'Degrees', 'people' => 'People'] as $k => $name) {
        $o .= "<a href='education.php" . ($k === '' ? '' : "?v={$k}") . "'" . ($k === $on ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
    }
    return $o . '</nav>';
}

/** What a course is worth knowing for, under its name in the list: the ability, and the posts in a company that it suits. HTML. */
function school_promise(string $name): string
{
    $o = '';
    foreach (school_teaches($name) as $k) {
        [, , $does, $page] = MCC_KNOW[$k];
        $o .= $does === '' ? '' : "<p class='does'>" . ui_icon('key', 16) . "<span>{$does}. <a href='{$page}'>Where</a></span></p>";
    }
    $posts = [];
    foreach (once('school_posts', function (): array {
        $all = [];
        foreach (MCC_FIRMS as $f) {
            foreach ($f['posts'] as $p) {
                $all[$p[5]][$p[0]] = strtolower($p[0]);
            }
        }
        return $all;
    }) as $word => $who) {
        $posts += stripos($name, (string)$word) !== false ? $who : [];
    }
    return $o . ($posts ? "<p class='does'>" . ui_icon('briefcase', 16) . '<span>Better work in a company as: ' . e(implode(', ', array_slice(array_values($posts), 0, 5))) . (count($posts) > 5 ? ' and others' : '') . '.</span></p>' : '');
}

/** A line under the calendar of the course that is on: whether there is a lesson today, and when the examination is. */
function school_today(array $me, array $course, int $left, int $now): string
{
    $been = ($me['book']['last']['day'] ?? 0) === living_day($now);
    [$t] = school_room($course);
    $who = e(school_words('people')['teachers'][$t]['name']);
    return "<div class='sch-today'><p>" . ($me['barred'] > $now ? 'You are kept out of the building for ' . time_left($me['barred'] - $now) . '. The course goes on.' : ($left <= 1 ? "It is the last day. {$who} is setting out the examination." : ($been ? 'You have been to class today.' : "{$who} is teaching this evening. Come or do not: it finishes on the same day either way, but notes help in the examination.")))
        . "</p><a class='btn' href='education.php?v=" . ($left <= 1 ? "exam&amp;c={$course['crID']}'>The examination" : "class'>" . ($been ? 'The classroom' : 'Go to class')) . '</a></div>';
}

/** For the profile: [label, title, line], or null. Their own marks and degree, and whether they were caught. */
function school_card(array $x): ?array
{
    $n = fn (string $k): int => (int)($x["sch_{$k}"] ?? 0);
    $degree = MCC_SCHOOL_TITLES[$x['sch_degree'] ?? ''] ?? '';
    if ($degree === '' && $n('firsts') + $n('merits') + $n('passes') === 0) {
        return null;
    }
    $marks = [];
    foreach (['firsts' => ['first', 'firsts'], 'merits' => ['merit', 'merits'], 'passes' => ['pass', 'passes']] as $k => $w) {
        $marks[] = $n($k) > 0 ? $n($k) . ' ' . $w[$n($k) === 1 ? 0 : 1] : '';
    }
    $line = implode(', ', array_filter([...$marks, $n('caught') > 0 ? 'caught cheating ' . ($n('caught') === 1 ? 'once' : "{$n('caught')} times") : '']));
    return ['At the local school', $degree !== '' ? $degree : ($n('firsts') > 0 ? 'Took a first' : 'Holds a certificate'), ucfirst($line)];
}
const MCC_SCHOOL_TITLES = ['law' => 'Bachelor of Laws', 'medicine' => 'Licentiate in Medicine', 'works' => 'Master of Works', 'arms' => 'Master at Arms'];

/** What the last press did, from any of the school's own forms. */
function school_said(string $do, array|string|null $r): string
{
    if ($r === null) {
        return play_outcome('info', 'That has been counted', 'You had pressed it already.');
    }
    if (is_string($r)) {
        return play_outcome('info', 'Not now', e($r));
    }
    $p = school_words('people');
    $t = isset($r['teacher']) ? $p['teachers'][$r['teacher']] : null;
    $m = isset($r['mate']) ? $p['mates'][$r['mate']] : null;
    $pages = fn (int $n): string => $n > 0 ? ' You have ' . ($n === 1 ? 'another page' : "{$n} more pages") . ' of notes.' : '';
    $chips = array_map('intval', array_change_key_case($r['extra'] ?? []));
    switch ($do) {
        case 'attend':
            return play_outcome('win', e($r['did']), e($r['came']) . $pages($r['notes']) . ($r['told'] !== null ? "</p><p class='sch-told'><b>" . e($t['name']) . ' tells you something.</b> ' . e($t['past'][$r['told']]) : ''));
        case 'board':
            return play_outcome($r['right'] ? 'win' : 'info', $r['right'] ? 'That is right' : 'No: ' . lcfirst(e($r['answer'])), e($r['why']) . $pages((int)$r['notes']));
        case 'copy':
            return play_outcome('win', 'Copied', 'One more page of notes. They lose nothing by it.');
        case 'hush':
            return isset($r['paid']) ? play_outcome('info', e($m['name']) . ' saw nothing', 'It was a trick of the light.', ['money' => -$r['paid']])
                : ($r['told'] ? play_outcome('lose', e($m['name']) . ' has told', e($t['name']) . ' has heard about it, and the porter has your name. You are kept out for ' . MCC_SCHOOL_TOLD_DAYS . ' days. The mark stands: nobody can prove it.') : play_outcome('info', 'Nothing comes of it', e($m['name']) . ' looks at you for a while, and lets it go. You will not be asked to share a pencil again.'));
        case 'sit':
            return play_outcome('info', 'You may turn over your paper', $r['cost'] > 0 ? 'The caretaker counts it, and says that he has not seen you.' : 'Nobody is to leave before the end.', ['money' => -$r['cost']]);
        case 'peek':
            return isset($r['caught']) ? play_outcome('lose', 'You have been seen', '&ldquo;' . e($t['caught']) . '&rdquo; Your paper is taken away. There is no mark. You are kept out of the school for ' . MCC_SCHOOL_BAR_DAYS . ' days, and it goes on your record for good.' . ($r['how'] === 'neighbour' ? ' ' . e($m['name']) . ' is sent out as well, and does not look at you.' : ''))
                : play_outcome('info', 'You look', e($r['say']));
        case 'move':
            if (!isset($r['mark'])) {
                return play_outcome($r['ok'] ? 'win' : 'lose', $r['ok'] ? 'Yes' : 'No', e($r['say']));
            }
            $g = $r['grade'];
            return play_outcome($g > 0 ? 'win' : 'lose', $g > 0 ? school_grade_name($g) . ', ' . $r['mark'] . ' of 100' : "Failed, {$r['mark']} of 100", e($r['say']) . "</p><p>" . e($t['name'] ?? 'They') . ' writes: &ldquo;' . e($t['marks'][$g] ?? '') . '&rdquo;'
                . (!$r['better'] && $r['best'] > $r['mark'] ? " Your best is still {$r['best']}." : '') . ($g < 3 ? ' You can sit it again tomorrow.' : '') . ($r['hush'] ? " <a href='education.php?v=class'>Somebody is waiting for you in the corridor.</a>" : ''), $chips);
        case 'begin':
            return play_outcome('win', 'Your name is down', 'Fee paid.' . ($r['gone'] !== '' ? ' You have given back the title of ' . e(MCC_SCHOOL_TITLES[$r['gone']]) . '.' : ''), ['money' => -$r['fee']]);
        case 'answer':
            return play_outcome('win', e($r['did']), e($r['came']));
        case 'thesis':
            return play_outcome('info', 'It is agreed', e($r['thesis']) . '. It is counted from now.');
        case 'hand':
            return play_outcome('win', 'You are now ' . e(MCC_SCHOOL_TITLES[$r['degree']]), 'It is in the library, under your name: ' . e($r['title']) . '.');
    }
    return '';
}

/** A form of the school's. */
function school_form(array $me, string $v, string $do, string $inner, array $more = [], string $class = ''): string
{
    return play_form("education.php?v={$v}", 'school', $inner, ['do' => $do, 'seq' => $me['seq']] + $more, $class, once('school_token', fn (): string => request_csrf_code('school')));
}

/** The classroom. $course is the one being sat in on, or null. */
function school_view_class(int $userid, array $me, ?array $course, bool $on, array $papers, array $done, int $now): string
{
    $people = school_words('people');
    $day = living_day($now);
    $o = '';
    if (($h = $me['book']['hush']) !== null) {
        $m = $people['mates'][$h['mate']];
        $o .= "<section class='sch-hush'>" . school_face('mates', $h['mate']) . '<div><h4>' . e($m['name']) . ' saw you</h4><p>&ldquo;In the examination. With the paper. I have not said anything.&rdquo; There is a pause. &ldquo;' . money_formatter($h['ask']) . ' would help me not to.&rdquo;</p><p class="quiet">If you say no they may tell. The better they like you, the less likely it is.</p><div class="sch-row">'
            . school_form($me, 'class', 'hush', '<button>Pay ' . money_formatter($h['ask']) . '</button>', ['pay' => 1]) . school_form($me, 'class', 'hush', "<button class='ghost'>Say no</button>", ['pay' => 0]) . '</div></div></section>';
    }
    if (($shut = school_shut($me, $now)) !== '') {
        return $o . "<section class='stop'>" . ui_icon('lock', 44) . '<h3>Not this week</h3><p>' . e($shut) . "</p><a class='btn' href='education.php'>Your course</a></section>";
    }
    $last = ($me['book']['last']['day'] ?? 0) === $day ? $me['book']['last'] : null;
    if ($last !== null && ($course === null || $last['course'] !== (int)$course['crID'])) {       // today's was another course: that is the room to show
        return $o . "<p class='lede'>You have had your lesson for today, in another room. The next one is tomorrow.</p>" . school_sit_in($done, $papers, 0);
    }
    if ($course === null) {
        return $o . ($done ? "<p class='lede'>You are on no course. You may sit at the back of one that you have finished, for the notes.</p>" . school_sit_in($done, $papers, 0) : "<section class='stop'>" . ui_icon('cap', 44) . "<h3>No class for you yet</h3><p>Enrol on a course, and there is a lesson every day until it is over.</p><a class='btn' href='education.php'>See the courses</a></section>");
    }
    $id = (int)$course['crID'];
    $l = $last ?? school_lesson($userid, $me, $course, $day);
    $t = $people['teachers'][$l['teacher']];
    $p = $papers[$id] ?? ['notes' => 0, 'lessons' => 0, 'last_day' => 0];
    [$what, $ways] = school_scene($l['scene']);
    $regard = (int)($me['book']['t'][$l['teacher']] ?? 0);
    $r = school_random("hello|{$userid}|{$day}");
    $away = $on && $p['lessons'] > 0 && $p['last_day'] < $day - 1;
    $hello = $away ? $t['away'][$r(0, count($t['away']) - 1)] : $t['good'][$r(0, count($t['good']) - 1)];
    $o .= "<article class='sch-class'><header>" . school_front($l['teacher'], school_room($course)[1]) . "</header><div class='sch-lesson'><div class='sch-who'><h3>" . e($course['crNAME']) . '</h3><p>' . e($t['name']) . '. ' . e($t['temper']) . '. ' . e(school_thinks($regard)) . '.</p></div>'
        . "<p class='sch-has'>" . school_notes($p['notes']) . '<span>' . ($p['notes'] === MCC_SCHOOL_NOTES ? 'Your notes are full' : "{$p['notes']} of " . MCC_SCHOOL_NOTES . ' pages of notes') . '</span></p>';
    if ($l['did'] === null) {
        $o .= '<p class="sch-says">&ldquo;' . e($hello) . '&rdquo;</p><p class="sch-what">' . e(school_say($what, $l['teacher'], $l['mate'])) . "</p><div class='sch-ways'>";
        foreach ($l['ways'] as $i => $w) {
            $o .= school_form($me, 'class', 'attend', "<button class='ghost'>" . e(school_say($ways[$w][0], $l['teacher'], $l['mate'])) . '</button>', ['c' => $id, 'way' => $i]);
        }
        $o .= "</div><p class='quiet'>There is no wrong one. People remember what you did.</p>";
    } else {
        [$q, $right, $x, $y, $why] = school_fact($l['fact']);
        $o .= '<p class="sch-what quiet">' . e(school_say($what, $l['teacher'], $l['mate'])) . '</p><h4>On the board</h4><p class="sch-what">' . e($q) . '</p>';
        if ($l['said'] === null) {
            $o .= "<div class='sch-ways'>";
            foreach ($l['answers'] as $i => $a) {
                $o .= school_form($me, 'class', 'board', "<button class='ghost'>" . e([$right, $x, $y][$a]) . '</button>', ['pick' => $i]);
            }
            $o .= '</div>' . ($p['notes'] < MCC_SCHOOL_NOTES ? "<p class='quiet'>Right is another page of notes. It may come up in a written examination.</p>" : "<p class='quiet'>It may come up in a written examination.</p>");
        } else {
            $o .= '<p><b>' . e($right) . '.</b> ' . e($why) . "</p><p class='quiet'>That is all for today. The next lesson is tomorrow.</p>";
        }
    }
    $o .= "</div></article><section class='sch-room'><h4>Who sits with you</h4><ul>";
    foreach (school_mates($userid, $id) as $k) {
        $o .= '<li>' . school_face('mates', $k) . '<div><b>' . e($people['mates'][$k]['name']) . '</b><p>' . e($people['mates'][$k]['line']) . '</p>' . school_mate_word($me, $k, false) . '</div></li>';
    }
    $others = school_others($userid, $id, $now);
    if ($others) {
        perks_of(0, array_column($others, 'userid'));
        people_prime(array_column($others, 'userid'));
        $may = $p['notes'] < MCC_SCHOOL_NOTES && perk_used_today($userid, 'school_copy') === 0;
        foreach ($others as $u) {
            $o .= "<li class='real'><span class='sch-face'>" . art_face_img((int)$u['userid'], 72) . "</span><div><b><a href='viewuser.php?u={$u['userid']}'>" . plate_name((int)$u['userid'], $u['username']) . '</a></b><p>' . ((int)$u['last_day'] === $day ? 'Was in class today' : 'Was in class this week') . ", with {$u['notes']} " . ((int)$u['notes'] === 1 ? 'page' : 'pages') . ' of notes.</p>'
                . ((int)$u['notes'] > $p['notes'] && $may ? school_form($me, 'class', 'copy', "<button class='ghost'>Copy a page</button>", ['c' => $id, 'from' => (int)$u['userid']]) : '') . '</div></li>';
        }
    }
    return $o . '</ul>' . ($others ? "<p class='quiet'>You may copy one page a day from a player who has more than you. It costs them nothing.</p>" : '') . '</section>' . ($on ? '' : school_sit_in($done, $papers, $id));
}

/** Courses that are finished and whose notes are not full. */
function school_sit_in(array $done, array $papers, int $but): string
{
    $o = '';
    foreach ($done as $c) {
        $n = $papers[(int)$c['crID']]['notes'] ?? 0;
        $o .= (int)$c['crID'] !== $but && $n < MCC_SCHOOL_NOTES ? "<li><a href='education.php?v=class&amp;c={$c['crID']}'>" . e($c['crNAME']) . '</a>' . school_notes($n) . '</li>' : '';
    }
    return $o === '' ? '' : "<section class='sch-back'><h4>Sit at the back of another</h4><ul>{$o}</ul></section>";
}

/** Something a classmate has said, once they have made up their mind about the player. */
function school_mate_word(array $me, string $key, bool $over): string
{
    $m = school_words('people')['mates'][$key];
    $n = (int)($me['book']['m'][$key] ?? 0);
    return $n >= MCC_SCHOOL_LIKES ? "<p class='sch-word'>" . ($over ? e($m['good']) : ($key === 'quiet' ? e($m['likes']) : '&ldquo;' . e($m['likes']) . '&rdquo;')) . '</p>' : ($n <= -MCC_SCHOOL_LIKES ? "<p class='sch-word bad'>" . ($over ? e($m['bad']) : 'Has moved their chair.') . '</p>' : '');
}

/** Everybody a player has met here. */
function school_view_people(array $me): string
{
    $people = school_words('people');
    $o = "<p class='lede'>They remember who came, who helped, and who was caught. The better a teacher likes you, the more they will tell you.</p><ul class='sch-staff'>";
    foreach ($people['teachers'] as $k => $t) {
        $met = isset($me['book']['t'][$k]);
        $n = (int)($me['book']['t'][$k] ?? 0);
        $past = '';
        foreach ($t['past'] as $i => $line) {
            $past .= $n >= MCC_SCHOOL_PAST[$i] ? '<p>' . e($line) . '</p>' : '';
        }
        $o .= '<li>' . school_face('teachers', $k) . '<div><h4>' . e($t['name']) . '</h4><p>' . e($t['does']) . '. ' . e($t['line']) . "</p><p class='sch-word" . ($n < 0 ? ' bad' : ($n < MCC_SCHOOL_PAST[0] ? ' dull' : '')) . "'>" . ($met ? e(school_thinks($n)) : 'You have not met') . '</p>' . ($past !== '' ? "<div class='sch-past'>{$past}</div>" : '') . '</div></li>';
    }
    $o .= '</ul>';
    $knew = array_filter($me['book']['m'], fn (int $n): bool => abs($n) >= MCC_SCHOOL_LIKES);
    if ($knew) {
        $o .= "<h4>What became of them</h4><ul class='sch-staff'>";
        foreach ($knew as $k => $n) {
            $o .= isset($people['mates'][$k]) ? '<li>' . school_face('mates', $k) . '<div><h4>' . e($people['mates'][$k]['name']) . '</h4>' . school_mate_word($me, $k, true) . '</div></li>' : '';
        }
        $o .= '</ul>';
    }
    return $o;
}

/** Examinations: the one that is open, the one chosen, or all that could be sat, with the certificates. */
function school_view_exam(int $userid, array $me, array $can, array $papers, int $pick, array $ir, int $now): string
{
    if ($me['book']['x'] !== null) {
        return school_view_sitting($me, $can);
    }
    $day = living_day($now);
    $sat = $papers ? max(array_column($papers, 'sat')) >= $day : false;
    $shut = school_shut($me, $now);
    $o = '';
    if ($pick > 0 && isset($can[$pick])) {
        $c = $can[$pick];
        [$teacher, $board, $kind] = school_room($c);
        $t = school_words('people')['teachers'][$teacher];
        $p = $papers[$pick] ?? ['notes' => 0, 'grade' => 0, 'paid' => 0, 'mark' => 0];
        $extra = school_extra($c, 3, $p['paid']);
        $off = $sat || $shut !== '';
        $o .= "<article class='sch-class'><header>" . school_front($teacher, $board) . "</header><div class='sch-lesson'><div class='sch-who'><h3>" . e($c['crNAME']) . '</h3><p>' . e(school_kind($kind, $board)[0]) . ', set by ' . e($t['name']) . '.</p></div><p>' . e(school_kind($kind, $board)[1]) . "</p><p class='sch-has'>" . school_notes($p['notes']) . '<span>Each page of notes can be looked at once</span></p>'
            . '<p>Pass at 40, merit at 60, first at 80. ' . ($extra ? 'A first is worth ' . e(work_gains(array_combine(array_map(fn (string $s): string => ['strength' => 'crSTR', 'agility' => 'crAGIL', 'guard' => 'crGUARD', 'labour' => 'crLABOUR', 'IQ' => 'crIQ'][$s], array_keys($extra)), $extra) + array_fill_keys(array_keys(MCC_COURSE_GAINS), 0), MCC_COURSE_GAINS)) . ', once.' : 'You have had all that it is worth.') . ' One examination a day, and your best mark is kept.</p>'
            . ($off ? "<p class='quiet'>" . ($shut !== '' ? e($shut) : 'You have sat one today. Come back tomorrow.') . '</p>' : school_form($me, 'exam', 'sit', "<button class='big'>Sit it</button>", ['c' => $pick]));
        if (!$off) {
            $o .= '<details class="sch-sly"><summary>There are other ways</summary><p>Each gives you extra looks that you ought not to have. Any of them may be seen, and then there is no mark, no school for ' . MCC_SCHOOL_BAR_DAYS . ' days, and it stays on your record. Even if the teacher misses it, somebody else may not.</p><ul>';
            foreach (MCC_SCHOOL_CHEATS as $k => [$name, $n, , , $line]) {
                $cost = school_cheat_cost($k, (int)$ir['level']);
                $o .= "<li><div><b>{$name}</b><p>" . e($line) . "</p><p>{$n} extra looks. Each is seen " . school_risk($k, $teacher) . ' times in 100.' . ($cost > 0 ? ' Costs ' . money_formatter($cost) . '.' : '') . '</p></div>' . school_form($me, 'exam', 'sit', "<button class='ghost'>Take it in</button>", ['c' => $pick, 'how' => $k]) . '</li>';
            }
            $o .= '</ul></details>';
        }
        $o .= '</div></article>';
    }
    if (!$can) {
        return "<section class='stop'>" . ui_icon('news', 44) . "<h3>Nothing to sit yet</h3><p>The examination is on the last day of a course, or on any day after it. It is never needed: a course finishes without it.</p><a class='btn' href='education.php'>See the courses</a></section>";
    }
    $o .= $pick > 0 ? '<h4>Your certificates</h4>' : "<p class='lede'>One a day, for any course that you have finished. A better mark replaces a worse one. " . ($sat ? 'You have sat one today.' : '') . '</p>';
    $o .= "<ul class='sch-certs'>";
    foreach ($can as $id => $c) {
        $p = $papers[$id] ?? ['notes' => 0, 'grade' => 0, 'mark' => 0, 'caught' => 0];
        [, $b, $kind] = school_room($c);
        $o .= "<li class='g{$p['grade']}'><a href='education.php?v=exam&amp;c={$id}'><span class='seal'>" . ($p['grade'] > 0 ? $p['mark'] : ui_icon('news', 24)) . '</span><span><b>' . e($c['crNAME']) . '</b><small>' . ($p['grade'] > 0 ? school_grade_name($p['grade']) : ($p['mark'] > 0 ? "Failed, with {$p['mark']}" : 'Not sat')) . '. ' . school_kind($kind, $b)[0] . '.' . ($p['caught'] > 0 ? ' Caught cheating on ' . date('j F Y', $p['caught']) . '.' : '') . '</small></span></a></li>';
    }
    return $o . '</ul>';
}

/** The examination that is open. Nothing that has to be worked out is printed. */
function school_view_sitting(array $me, array $can): string
{
    $s = $me['book']['x'];
    $x = $s['x'];
    [$n, $of] = school_rounds($s['kind'], $x);
    $t = school_words('people')['teachers'][$s['teacher']];
    $say = fn (string $inner, array $more, string $class = ''): string => school_form($me, 'exam', 'move', $inner, $more, $class);
    $o = "<article class='sch-sit k-{$s['kind']}'><header><h3>" . e($can[$s['course']]['crNAME'] ?? 'The examination') . "</h3><p>" . e($t['name']) . ' is at the front. ' . ['paper' => 'Question', 'lock' => 'Try', 'bench' => 'Load', 'bout' => 'Blow', 'stand' => $s['board'] === 'sea' ? 'Wave' : 'Stretch'][$s['kind']] . ' ' . ($n + 1) . " of {$of}.</p><span class='bar' style='--v:" . (int)round($n * 100 / $of) . "%' aria-hidden='true'><i></i></span></header><div class='sch-task'>";
    if ($s['kind'] === 'paper') {
        [$q, $answers] = school_ask($x['qs'][$n]);
        $o .= '<p class="sch-q">' . e($q) . "</p><div class='sch-ways'>";
        foreach ($answers as $i => $a) {
            $out = in_array($i, $x['struck'], true);
            $o .= $out ? "<p class='struck'><s>" . e($a) . '</s> <small>Not this</small></p>' : $say("<button class='ghost'>" . e($a) . '</button>', ['pick' => $i]);
        }
        $o .= "</div><p class='quiet'>{$x['right']} right so far.</p>";
    } elseif ($s['kind'] === 'lock') {
        $names = MCC_SCHOOL_SETS[$s['board']] ?? MCC_SCHOOL_SETS['quiet'];
        $was = $x['log'] ? end($x['log'])[0] : [1, 1, 1, 1];
        $in = "<div class='sch-pins'>";
        foreach ($names as $i => $name) {
            $in .= "<fieldset><legend>{$name}</legend>";
            for ($v = 5; $v >= 1; $v--) {
                $known = in_array($i, $x['open'], true) ? $x['code'][$i] : $was[$i];
                $in .= "<label><input type='radio' name='s{$i}' value='{$v}'" . ($known === $v ? ' checked' : '') . "/><span>{$v}</span></label>";
            }
            $in .= '</fieldset>';
        }
        $o .= $say($in . "</div><button class='big'>Try it</button>", []);
        if ($x['log']) {
            $o .= "<ol class='sch-tries'>";
            foreach ($x['log'] as [$try, $placed, $near]) {
                $o .= '<li><b>' . implode(' ', $try) . "</b><span aria-hidden='true'>" . str_repeat("<i class='on'></i>", $placed) . str_repeat("<i class='near'></i>", $near) . str_repeat('<i></i>', 4 - $placed - $near) . "</span><small>{$placed} right, {$near} elsewhere</small></li>";
            }
            $o .= '</ol>';
        }
    } elseif ($s['kind'] === 'bench') {
        $load = $x['loads'][$n];
        $o .= school_beam($load, $x['log'] ? end($x['log'])[1] : 0) . '<p>On the left hang ' . implode(' and ', array_map(fn (array $l): string => "<b>{$l[1]}</b> at place {$l[0]}", $load['left'])) . ". You are holding <b>{$load['w']}</b>. Where on the right does it go?" . ($n === 3 ? ' <b>This is a new beam, with a lean of its own.</b>' : '') . "</p><div class='sch-hang'>";
        for ($i = 1; $i <= 9; $i++) {
            $o .= $say("<button class='ghost' aria-label='Place {$i}'>{$i}</button>", ['pick' => $i]);
        }
        $o .= '</div>' . ($x['log'] ? "<ol class='sch-tries'>" . implode('', array_map(fn (array $l, int $i): string => '<li><b>Load ' . ($i + 1) . '</b><small>' . ($l[1] === 0 ? 'Level' : 'Down on the ' . ($l[1] > 0 ? 'right' : 'left') . ' by ' . abs($l[1])) . '</small></li>', $x['log'], array_keys($x['log']))) . '</ol>' : '');
    } elseif ($s['kind'] === 'bout') {
        $o .= "<div class='sch-tell'>" . school_face('teachers', $s['teacher']) . '<p class="sch-q">' . MCC_SCHOOL_TELLS[$x['signs'][$n]] . ".</p></div><div class='sch-ways'>";
        foreach (MCC_SCHOOL_BLOWS['ring'] as $i => [$blow, $do]) {
            $o .= $say("<button class='ghost'><span><b>{$do}</b><small>Stops " . lcfirst($blow) . '</small></span></button>', ['pick' => $i]);
        }
        $o .= "</div><p class='quiet'>" . count(array_filter($x['log'], fn (array $l): bool => $l[0] === $l[1])) . ' stopped so far.</p>';
    } else {
        $o .= ($s['board'] === 'sea' ? school_wave($x['looks'][$n]) : school_hill($x['looks'][$n])) . '<p class="sch-q">' . MCC_SCHOOL_WAVES[$x['looks'][$n]][0] . ".</p><dl class='sch-body'><div><dt>Wind left</dt><dd>{$x['wind']}</dd></div><div><dt>Footing</dt><dd>{$x['feet']}</dd></div></dl><div class='sch-ways'>";
        foreach (['Let it come', 'Lean on it', 'Dig in', 'Everything'] as $i => $name) {
            $o .= $say("<button class='ghost'" . ($i > $x['wind'] ? ' disabled' : '') . "><span><b>{$name}</b><small>" . ($i === 0 ? 'No wind' : "{$i} wind") . ', holds ' . ['nothing much', 'a fair one', 'a big one', 'the big one'][$i] . '</small></span></button>', ['pick' => $i]);
        }
        $o .= '</div><p class="quiet">Short by one costs ' . MCC_SCHOOL_KNOCK[1] . ' footing, by two ' . MCC_SCHOOL_KNOCK[2] . ', by three ' . MCC_SCHOOL_KNOCK[3] . '.</p>';
    }
    if (($x['told'] ?? false) !== false) {
        $o .= "<p class='sch-crib'>" . e($x['told']) . '</p>';
    } elseif (!empty($x['open'])) {
        $o .= "<p class='sch-crib'>Known: " . implode(', ', array_map(fn (int $i): string => lcfirst((MCC_SCHOOL_SETS[$s['board']] ?? MCC_SCHOOL_SETS['quiet'])[$i]) . " at {$x['code'][$i]}", $x['open'])) . '.</p>';
    }
    $o .= "</div><footer class='sch-row'>" . school_form($me, 'exam', 'peek', "<button class='ghost'" . ($s['notes'] < 1 ? ' disabled' : '') . '>' . ui_icon('news', 18) . ' Look at your notes</button><small>' . ($s['notes'] === 1 ? '1 page left' : "{$s['notes']} pages left") . '</small>', ['sly' => 0]);
    if ($s['how'] !== '') {
        $o .= school_form($me, 'exam', 'peek', "<button class='ghost'" . ($s['sly'] < 1 ? ' disabled' : '') . '>' . ui_icon('eye', 18) . ' ' . MCC_SCHOOL_CHEATS[$s['how']][0] . "</button><small>{$s['sly']} left. Seen " . school_risk($s['how'], $s['teacher']) . ' times in 100</small>', ['sly' => 1]);
    }
    return $o . '</footer></article>';
}

/** The beam with its loads, tipped the way the last one left it. */
function school_beam(array $load, int $tilt): string
{
    $deg = max(-7, min(7, $tilt));
    $o = '';
    for ($i = 1; $i <= 9; $i++) {
        $o .= "<path d='M" . (400 - $i * 40) . " 66v8M" . (400 + $i * 40) . " 66v8' stroke='#2A1D13' stroke-width='3'/><text x='" . (400 + $i * 40) . "' y='56'>{$i}</text><text x='" . (400 - $i * 40) . "' y='56'>{$i}</text>";
    }
    foreach ($load['left'] as [$at, $w]) {
        $x = 400 - $at * 40;
        $s = 15 + $w * 1.6;
        $o .= "<path d='M{$x} 74v26' stroke='#8C939B' stroke-width='3'/><path d='M" . ($x - $s) . ' ' . (100 + 2 * $s) . 'l5-' . (2 * $s) . 'h' . (2 * $s - 10) . 'l5 ' . (2 * $s) . "z' fill='#596169'/><text class='w' x='{$x}' y='" . (107 + $s) . "'>{$w}</text>";
    }
    return "<svg class='sch-beam' viewBox='0 0 800 200' role='img' aria-label='A beam with places from 1 to 9 on each side'><path d='M400 78l46 116h-92z' fill='#5B4A36'/><path d='M280 192h240v8H280z' fill='#3B3024'/><g transform='rotate({$deg} 400 70)'><path d='M22 62h756v14H22z' fill='#A87C4B'/>{$o}<circle cx='400' cy='69' r='9' fill='#D4AF37'/></g></svg>";
}

/** What is coming, as big as it looks. */
function school_wave(int $size): string
{
    $h = [18, 52, 92, 136][$size];
    $y = 160 - $h;
    return "<svg class='sch-wave' viewBox='0 0 800 180' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0h800v180H0z' fill='#1B2A33'/><path d='M0 126q60-10 120 0t120 0 120 0 120 0 120 0 120 0 120 0v54H0z' fill='#2C4753'/><path d='M150 180Q330 170 420 {$y}q60-14 84 " . (int)($h * .35) . "-34-14-50 6-10 " . (int)($h * .5) . " 90 " . (int)($h * .6) . " 80 14 160 14v20z' fill='#4F8290'/><path d='M420 {$y}q60-14 84 " . (int)($h * .35) . "-34-14-50 6-20 4-34-6z' fill='#DCE7E4'/><path d='M0 158q50-8 100 0t100 0 100 0 100 0 100 0 100 0 100 0 100 0v22H0z' fill='#20343E'/></svg>";
}

/** The next stretch of the hill, as steep as it looks. */
function school_hill(int $size): string
{
    $up = [150, 112, 72, 30][$size];
    return "<svg class='sch-wave' viewBox='0 0 800 180' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0h800v180H0z' fill='#2A3440'/><path d='M0 120l110-60 90 40 130-76 120 70 110-50 240 90v46H0z' fill='#3A4856'/><path d='M0 160h300L520 {$up}h280v150H0z' fill='#6A5A3C'/><path d='M0 160h300L520 {$up}h280v8H524L304 168H0z' fill='#8FA08A'/>"
        . "<g transform='translate(250 104)'><circle cx='14' cy='6' r='7' fill='#E9E3D3'/><path d='M8 14h13l5 20-6 22h-7l3-20-6 8-6 12H-3l8-22z' fill='#E9E3D3'/><path d='M-14 12l24-4 3 12-24 6z' fill='#A3473B'/></g></svg>";
}

/** Degrees: the four, the one under way, the one held, and the library. */
function school_view_degree(int $userid, array $me, array $ir, int $now): string
{
    $all = school_words('degrees');
    $s = $me['book']['study'];
    $done = school_finished($userid);
    $fee = days_share(MCC_SCHOOL_DEGREE_FEE, (int)$ir['level']);
    $day = living_day($now);
    $o = '';
    if ($me['degree'] !== '' && isset($all[$me['degree']])) {
        $d = $all[$me['degree']];
        $o .= "<section class='sch-held'>" . ui_icon('cap', 44) . '<div><h3>' . e($d['title']) . '</h3><p>' . e($d['does']) . ". <a href='{$d['page']}'>Where</a></p><p class='quiet'>Since " . date('j F Y', $me['taken']) . ". It is on <a href='viewuser.php?u={$userid}'>your profile</a>.</p></div></section>";
    }
    if ($s !== null && isset($all[$s['key']])) {
        $d = $all[$s['key']];
        $n = count($s['picks']);
        $wait = $s['next'] - $day;
        $o .= "<article class='sch-class'><header>" . school_front($d['teacher'], ['law' => 'law', 'medicine' => 'body', 'works' => 'trades', 'arms' => 'ring'][$s['key']]) . "</header><div class='sch-lesson'><div class='sch-who'><h3>" . e($d['name']) . '</h3><p>' . ($n < 3 ? 'Evening ' . ($n + 1) . ' of 3' : ($s['thesis'] === null ? 'The thesis is next' : 'Your thesis')) . ', with ' . e(school_words('people')['teachers'][$d['teacher']]['name']) . '.</p></div>';
        if ($wait > 0) {
            $o .= '<p>You have been given something to think about. The next evening is in ' . $wait . ($wait === 1 ? ' day.' : ' days.') . '</p>';
        } elseif ($n < 3) {
            $o .= '<p class="sch-what">' . e($d['weeks'][$n][0]) . "</p><div class='sch-ways'>";
            foreach ($d['weeks'][$n][1] as $i => [$words]) {
                $o .= school_form($me, 'degree', 'answer', "<button class='ghost'>" . e($words) . '</button>', ['pick' => $i]);
            }
            $o .= "</div><p class='quiet'>Your answers become the title of your thesis.</p>";
        } else {
            $o .= '<p class="sch-title">' . e(degree_title($s)) . '</p>';
            if ($s['thesis'] !== null) {
                [$got, $need] = degree_far($userid, $s);
                $t = $d['thesis'][$s['thesis']];
                $o .= '<p>' . e($t[0]) . ". <a href='{$t[3]}'>Go there</a></p><span class='bar' style='--v:" . (int)floor($got * 100 / $need) . "%'><i></i></span><p>{$got} of {$need}.</p>" . school_form($me, 'degree', 'hand', "<button class='big'" . ($got < $need ? ' disabled' : '') . '>Hand it in</button>');
            }
            $o .= '<h4>' . ($s['thesis'] === null ? 'What will you do for it?' : 'Or change your mind, and start counting again') . "</h4><div class='sch-ways'>";
            foreach ($d['thesis'] as $i => $t) {
                $o .= $i === $s['thesis'] ? '' : school_form($me, 'degree', 'thesis', "<button class='ghost'>" . e($t[0]) . '</button>', ['pick' => $i]);
            }
            $o .= '</div>';
        }
        $o .= '</div></article>';
    }
    $o .= ($o === '' ? "<p class='lede'>Finish everything in two subjects and you may take a degree: three evenings a week apart, and then a thesis, which is something you do in the city. It gives you a title and one ability. You can hold one at a time." . ($done < MCC_SCHOOL_DEGREE_NEEDS ? " You have finished {$done} of " . MCC_SCHOOL_DEGREE_NEEDS . ' subjects.' : '') . '</p>' : '<h4>All of them</h4>') . "<ul class='sch-degrees'>";
    foreach ($all as $k => $d) {
        $is = $me['degree'] === $k ? 'You hold this' : (($s['key'] ?? '') === $k ? 'You are doing this' : '');
        $o .= '<li>' . school_face('teachers', $d['teacher']) . '<div><h4>' . e($d['title']) . '</h4><p>' . e($d['line']) . "</p><p class='does'>" . ui_icon('key', 16) . '<span>' . e($d['does']) . '.</span></p></div>'
            . ($is !== '' ? "<span class='had'>{$is}</span>" : ($done < MCC_SCHOOL_DEGREE_NEEDS ? "<span class='quiet'>The fee is " . money_formatter($fee) . '</span>' : school_form($me, 'degree', 'begin', ($me['degree'] !== '' || $s !== null ? "<label class='sch-sure'><input type='checkbox' name='sure' value='1' required /> Give up " . ($me['degree'] !== '' ? 'my title and what it does' : 'the one I am doing') . '</label>' : '') . "<button class='" . ($me['degree'] !== '' || $s !== null ? 'ghost' : '') . "'" . ((int)$ir['money'] < $fee ? ' disabled' : '') . '>Begin, ' . money_formatter($fee) . '</button>', ['key' => $k]))) . '</li>';
    }
    $o .= '</ul><h4>The library</h4>';
    $books = degree_library();
    if (!$books) {
        return $o . "<p class='quiet'>There is one shelf, and it is empty. The first thesis goes on the left.</p>";
    }
    people_prime(array_column($books, 'userid'));
    $read = perk_used_today($userid, 'school_copy') === 0 && (int)$ir['course'] > 0;
    $o .= "<p class='quiet'>Reading one is worth a page of notes for the course you are on: one thing a day, this or a page copied in class.</p><ul class='sch-books'>";
    foreach ($books as $b) {
        $o .= '<li><div><b>' . e($b['title']) . '</b><p>' . plate_name((int)$b['userid'], $b['username']) . ', ' . e(MCC_SCHOOL_TITLES[$b['degree']] ?? '') . ', ' . date('j F Y', (int)$b['at']) . '. ' . ((int)$b['readers'] === 1 ? 'Read once' : 'Read ' . number_format((int)$b['readers']) . ' times') . '.</p></div>'
            . ($read && (int)$b['userid'] !== $userid ? school_form($me, 'degree', 'copy', "<button class='ghost'>Read it</button>", ['c' => (int)$ir['course'], 'book' => (int)$b['id']]) : '') . '</li>';
    }
    return $o . '</ul>';
}
