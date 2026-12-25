<?php
declare(strict_types=1);

/**
 * LMCodes: the doors of the city's gangs, as gangcentral.php and gangs.php show them. Each gang is a front in its own colours: its sign,
 * the door as it stands (open, letterbox, bolted), the card pinned beside it, and what it is known for.
 */

/** The drawings the doors are made of, once a page. They take their colours from --f (the field) and --m (the mark) of the front they are in. */
function crew_defs(): string
{
    $wall = "<path d='M0 0H96V120H0Z' fill='#0E0E11'/><path d='M0 22H12M20 10H30M0 58H8M84 34H96M88 72H96M0 92H10M70 10H84' stroke='#26262B' stroke-width='3'/>";
    $frame = "<path d='M18 114V20H78V114' fill='none' stroke='#3B3A3C' stroke-width='6'/>";
    $step = "<path d='M8 113H88V120H8Z' fill='#34343A'/>";
    $leaf = "<path d='M21 23H75V113H21Z' style='fill:var(--f)'/><path d='M28 62H45V104H28ZM51 62H68V104H51Z' fill='#000' opacity='.22'/>";
    $lamp = "<path d='M42 8H54L58 14H38Z' style='fill:var(--m)'/>";
    return "<svg width='0' height='0' style='position:absolute' aria-hidden='true'>
<symbol id='door-open' viewBox='0 0 96 120'>{$wall}<path d='M38 14H58L96 112V120H0V112Z' style='fill:var(--m)' opacity='.13'/>{$lamp}<path d='M21 23H75V113H21Z' style='fill:var(--m)'/><path d='M46 113V80C46 73 50 71 53 69C48 66 48 56 55 56S62 66 57 69C60 71 64 73 64 80V113Z' fill='#17130A'/><path d='M49 57L51 51H59L61 57Z' fill='#17130A'/><path d='M21 23L41 31V120L21 113Z' style='fill:var(--f)'/><circle cx='37' cy='74' r='2.500' style='fill:var(--m)'/>{$frame}<path d='M41 113H75L90 120H36Z' style='fill:var(--m)' opacity='.55'/></symbol>
<symbol id='door-ask' viewBox='0 0 96 120'>{$wall}{$lamp}{$leaf}<path d='M30 30H66V50H30Z' style='fill:var(--m)' opacity='.8'/><path d='M48 30V50M30 40H66' stroke='#17130A' stroke-width='2.500'/><path d='M36 77H60V84H36Z' style='fill:var(--m)'/><path d='M39 72L58 69L59 80H40Z' fill='#EFE8D4'/><path d='M36 80H60V84H36Z' style='fill:var(--m)'/><circle cx='70' cy='70' r='2.800' style='fill:var(--m)'/>{$frame}{$step}<path d='M21 111H75V113H21Z' style='fill:var(--m)'/></symbol>
<symbol id='door-shut' viewBox='0 0 96 120'>{$wall}<path d='M42 8H54L58 14H38Z' fill='#34343A'/>{$leaf}<path d='M21 23H75V113H21Z' fill='#000' opacity='.35'/><path d='M12 44L84 36L85 46L13 54ZM12 82L84 90L83 100L11 92Z' fill='#6B5A41'/><path d='M22 47V49M74 41V43M22 86V88M74 93V95' stroke='#1C1710' stroke-width='3' stroke-linecap='round'/>{$frame}{$step}</symbol>
<symbol id='door-none' viewBox='0 0 96 120'>{$wall}<path d='M42 8H54L58 14H38Z' fill='#34343A'/>{$leaf}<path d='M30 30H66V50H30Z' fill='#0E0E11'/><circle cx='70' cy='70' r='2.800' fill='#8B867A'/>{$frame}{$step}</symbol>
<symbol id='door-let' viewBox='0 0 96 120'>{$wall}<path d='M21 23H75V113H21Z' fill='#17171A'/><path d='M27 40H69V72H27Z' fill='#EFE8D4'/><path d='M34 50H62M34 57H62M34 64H50' stroke='#5C5443' stroke-width='3'/>{$frame}{$step}</symbol></svg>";
}

function crew_options(array $list, string $on): string
{
    $o = '';
    foreach ($list as $k => $v) {
        $o .= "<option value='" . e((string)$k) . "'" . ((string)$k === $on ? ' selected' : '') . '>' . e(is_array($v) ? $v[0] : $v) . '</option>';
    }
    return $o;
}

/** How the door stands, in words: [heading, what it means]. */
function crew_door_words(string $door, bool $full, bool $residents): array
{
    return match (true) {
        $full && $door !== 'shut' => ['Full', 'Every chair is taken'],
        $door === 'open' => ['Door open', 'Walk in'],
        $door === 'ask' => $residents ? ['By letter', 'They read every one'] : ['By letter', 'Ask, and they answer'],
        $door === 'shut' => ['Shut', 'Not taking anybody'],
        default => ['No card', 'You can still ask'],
    };
}

/** What the card asks for, as short phrases (plain text). */
function crew_wants(array $g): array
{
    $level = (int)$g['level'];
    return array_values(array_filter([$level > 1 ? "Level {$level} and up" : 'Any level', isset(MCC_CREW_HOURS[$g['want_hours'] ?? '']) ? MCC_CREW_HOURS[$g['want_hours']][0] : '', isset(MCC_CREW_LANGS[$g['want_lang'] ?? '']) ? MCC_CREW_LANGS[$g['want_lang']] : '']));
}

/** The card pinned beside the door, or a line where one would be. */
function crew_note(array $g, bool $big): string
{
    $charter = $g['charter'] !== null ? resident_charter($g['charter']) : null;
    $door = crew_door($g);
    $say = $charter !== null ? $charter[3] : ($door === '' ? '' : (string)$g['pitch']);
    if ($say === '') {
        return "<p class='note-none'>" . ($door === 'shut' ? 'The boards are up.' : 'Nothing on the door. Knock and see.') . '</p>';
    }
    if ($charter !== null) {                             // where their city asks for more than they do, that is the level that counts, and theirs is not mentioned
        $least = crew_least($g);
        $city = (int)$g['gate'] > (int)$g['level'];
        $say = $city ? ucfirst((string)preg_replace(['/ (Level \d+|Any level)\.$/', '/^Level \d+, and /'], '', $say)) : $say;
        $from = $city ? "From level {$least}, when " . e((string)$g['home']) . ' lets you in' : ($least > 1 && !str_contains($say, 'Level ') ? "From level {$least}" : '');
        return "<p class='note'>" . text_show($say) . ($from !== '' ? "<small><span>{$from}</span></small>" : '') . '</p>';
    }
    $wants = $door === 'shut' ? '' : implode(', ', array_map('e', crew_wants($g)));
    $report = (int)$g['gangID'] === (int)($GLOBALS['ir']['gang'] ?? 0) || $big ? '' : "<a href='gangs.php?action=view&amp;ID={$g['gangID']}#report'>Report</a>";
    return "<p class='note'>" . text_show($say) . ($wants . $report !== '' ? "<small><span>{$wants}</span>{$report}</small>" : '') . '</p>';
}

/**
 * One gang's front. $k is its line from crew_known(); $act is the HTML at the foot. $big for the gang's own page.
 */
function crew_front(array $g, array $k, string $act, string $tag = '', bool $big = false): string
{
    $id = (int)$g['gangID'];
    [$field, $mark] = gang_colours($id);
    $name = gang_plain($g['gangNAME']);
    $residents = $g['charter'] !== null;
    $shown = $residents ? resident_plain($name) : $name;
    $door = crew_door($g);
    [$n, $cap] = [(int)$g['members'], (int)$g['gangCAPACITY']];
    [$word, $means] = crew_door_words($door, crew_full($g), $residents);
    $grade = '<p>' . gang_grade_show((int)$g['grade'] ?: gang_grade((int)$g['gangRESPECT'], (int)$g['won'])) . '</p>';
    $pref = gang_plain($g['gangPREF']);
    $num = fn (string $label, string $value): string => "<div><dt>{$label}</dt><dd>{$value}</dd></div>";
    $h = $big ? 'h3' : 'h4';
    $title = $big ? text_show($shown) : "<a href='gangs.php?action=view&amp;ID={$id}'>" . text_show($shown) . '</a>';
    $led = $g['boss'] !== null ? "Led by <a href='viewuser.php?u={$g['gangPRESIDENT']}'>" . plate_name((int)$g['gangPRESIDENT'], $g['boss']) . '</a>' : 'Nobody in the chair';
    $sign = $big ? '<div><p>' : gang_crest($id, $name, $pref, 60) . "<div><{$h}>{$title}</{$h}><p>";                // on its own page the name is on the banner, over all of this
    return "<article class='front" . ($big ? ' front-big' : '') . "' id='gang-{$id}' style='--f:{$field};--m:{$mark}'><header>{$sign}" . ($pref !== '' && !$residents ? '<b>' . text_show($pref) . '</b> ' : '') . ($residents ? "<b title='Played by the computer. Players can join.'>Residents</b> " : '') . "{$led}{$tag}</p>" . ($residents ? '<p>' . crew_folk($g) . '</p>' : ($big ? '' : $grade)) . "</div></header>
<div class='front-in'><figure><svg viewBox='0 0 96 120' width='96' height='120' aria-hidden='true'><use href='#door-" . ($door === '' ? 'none' : $door) . "'/></svg><figcaption><b>{$word}</b>{$means}</figcaption></figure>
<div class='front-say'>" . crew_note($g, $big) . ($residents && !$k['known'] ? '' : "<p class='known'><b>Known for</b>" . ($k['known'] ? e(implode(' ', $k['known'])) : 'Nothing yet. Somebody has to be first.') . '</p>') . '</div></div>
<dl>' . $num('Respect', number_format((int)$g['gangRESPECT'])) . $num('Members', number_format($n) . '<small>/' . number_format($cap) . '</small>') . $num('Blocks', (string)$k['blocks']) . $num('Wars won', number_format((int)$g['won'])) . "</dl><footer>{$act}</footer></article>";
}

/** Where a residents' gang lives, what level its people are, and how many players are in it: HTML. */
function crew_folk(array $g): string
{
    $n = (int)$g['players'];
    return e((string)($g['home'] ?? 'No fixed address')) . ((int)$g['high'] > 0 ? ', ' . ((int)$g['low'] === (int)$g['high'] ? "level {$g['low']}" : "levels {$g['low']} to {$g['high']}") : '') . ($n > 0 ? '. ' . ($n === 1 ? '1 player' : "{$n} players") . ' in it' : '');
}

/** Residents' gangs in a line each: those that would not have the reader yet, and those there is no need to see in full. $gangless: the reader could join one. */
function crew_lines(array $rows, int $level, bool $gangless): string
{
    $o = "<ul class='crew-lines'>";
    foreach ($rows as $g) {
        $id = (int)$g['gangID'];
        $name = gang_plain($g['gangNAME']);
        $no = $gangless ? crew_closed($g, $level) : '';
        $o .= '<li>' . gang_crest($id, $name, gang_plain($g['gangPREF']), 32) . "<div><a href='gangs.php?action=view&amp;ID={$id}'>" . text_show(resident_plain($name)) . '</a><small>' . crew_folk($g) . '</small></div><span>' . ($no !== '' ? $no : ($gangless ? 'By letter' : "{$g['members']} in it")) . '</span></li>';
    }
    return $o . '</ul>';
}

/** A form of gangcentral.php. Several for the same thing share one token. */
function crew_form(string $do, string $inner, array $hidden = [], string $class = '', string $view = ''): string
{
    static $tokens = [];
    $tokens[$do] ??= request_csrf_code("crew_{$do}");
    return play_form("gangcentral.php?do={$do}" . ($view !== '' ? "&{$view}" : ''), "crew_{$do}", $inner, $hidden, $class, $tokens[$do]);
}

/**
 * What the reader can do at this door. $me: userid, level, gang, 'powers' (null with no gang), 'apps' => [gang => application], 'bids' => [gang => letter],
 * 'left' => [gang => when they left it], 'walked' => doors walked through today. $view keeps the reader's place in the list.
 */
function crew_action(array $g, array $me, string $view = '', bool $page = false): string
{
    $id = (int)$g['gangID'];
    $look = $page ? '' : "<a class='btn ghost' href='gangs.php?action=view&amp;ID={$id}'>Look closer</a>";
    if ((int)$me['gang'] === $id) {
        return "<a class='btn' href='yourgang.php'>Your gang</a>" . ($me['powers'] !== null && gang_can($me['powers'], 'invite') ? "<a class='btn ghost' href='gangcentral.php?view=desk'>Write the card</a>" : '');
    }
    if ((int)$me['gang'] > 0) {
        return $look;
    }
    if (isset($me['bids'][$id])) {
        return "<p>They have asked you in.</p><a class='btn' href='gangcentral.php?view=letters'>Answer them</a>";
    }
    if (isset($me['apps'][$id])) {
        $a = $me['apps'][$id];
        return '<p>They have your application' . ((int)$a['appTIME'] > 0 ? ', sent ' . talk_ago((int)$a['appTIME']) : '') . '.</p>' . crew_form('unask', "<button class='ghost'>Take it back</button>", ['app' => (int)$a['appID']], '', $view);
    }
    $door = crew_door($g);
    $full = crew_full($g);
    $ask = fn (string $class = ''): string => $page ? '' : "<a class='btn {$class}' href='gangs.php?action=view&amp;ID={$id}#ask'>Ask to join</a>";
    if ($door === 'shut') {
        return $look;
    }
    if ((int)$me['level'] < crew_least($g)) {
        return '<p>They want level ' . crew_least($g) . '. You are ' . (int)$me['level'] . ".</p>{$look}";
    }
    if ($full) {
        return '<p>No chair free just now. You can ask, in case they make room.</p>' . $ask('ghost');
    }
    if ($door === 'open') {
        $no = crew_bar($me, $door, (int)$g['level'], (int)($me['left'][$id] ?? 0), (int)$me['walked']);
        return $no === null ? crew_form('walk', '<button>Walk in</button>', ['gang' => $id], '', $view) . $look : '<p>' . e($no) . '</p>' . $ask();
    }
    return $ask() . $look;
}

/** The last front on the street, for somebody with no gang. */
function crew_lot(int $money): string
{
    $short = MCC_GANG_PRICE - $money;
    return "<article class='front front-lot'><header><div><h4>Your name here</h4><p>To let. No questions.</p></div></header><div class='front-in'><figure><svg viewBox='0 0 96 120' width='96' height='120' aria-hidden='true'><use href='#door-let'/></svg></figure>
<div class='front-say'><p>A vault, a crest, a forum of your own and " . MCC_GANG_START_ROOM . ' chairs. ' . money_formatter(MCC_GANG_PRICE) . ', in cash.</p>' . ($short > 0 ? "<p class='known'>You are " . money_formatter($short) . ' short. Somebody else&rsquo;s gang is the quick way to it.</p>' : "<p class='known'>You have it on you.</p>") . "</div></div><footer><a class='btn" . ($short > 0 ? ' ghost' : '') . "' href='creategang.php'>Start a gang</a></footer></article>";
}

/* ---- the card's form, in the gang's back room and at the desk ---- */

function crew_card_fields(array $g, string $id): string
{
    $door = crew_door($g + ['charter' => null]) ?: 'ask';
    $o = '<fieldset><legend>The door</legend>';
    foreach (['open' => ['Open', 'Anybody who is what you ask for walks in, spies included'], 'ask' => ['By letter', 'They ask, you answer'], 'shut' => ['Shut', 'Nobody can ask. You can still invite']] as $k => [$name, $about]) {
        $o .= "<label class='yg-tick'><input type='radio' name='door' value='{$k}'" . ($k === $door ? ' checked' : '') . " /><span>{$name}<small>{$about}</small></span></label>";
    }
    return $o . "</fieldset><label for='{$id}-pitch'>One line of yours</label><input type='text' placeholder='Why should they come?' id='{$id}-pitch' name='pitch' value='" . text_show((string)($g['pitch'] ?? '')) . "' maxlength='" . MCC_GANG_PITCH . "' autocomplete='off' />
<label for='{$id}-level'>Least level</label><input type='number' id='{$id}-level' name='level' value='" . max(1, (int)($g['want_level'] ?? 0)) . "' min='1' max='500' inputmode='numeric' />
<label for='{$id}-hours'>When you are about</label><select id='{$id}-hours' name='hours'><option value=''>Any time</option>" . crew_options(array_map(fn (array $h): string => "{$h[0]}, {$h[1]}", MCC_CREW_HOURS), (string)($g['want_hours'] ?? '')) . "</select>
<label for='{$id}-lang'>Language</label><select id='{$id}-lang' name='lang'><option value=''>Any language</option>" . crew_options(MCC_CREW_LANGS, (string)($g['want_lang'] ?? '')) . '</select><button>Pin it up</button>';
}

/** Take the card's form and say what happened. */
function crew_do_card(int $gang, int $me): string
{
    $door = in_choice('door', array_keys(MCC_CREW_DOORS), in_int('open', 0, $_POST) === 1 ? 'ask' : 'shut', $_POST);
    $r = gang_set_card($gang, $me, $door, in_int('level', 0, $_POST), in_str('hours', 6, '', $_POST), in_str('lang', 4, '', $_POST), in_str('pitch', 1000, '', $_POST));
    return !$r['ok'] ? play_outcome('info', 'No deal', e($r['why'])) : play_outcome('info', ['open' => 'The door is open', 'ask' => 'The card is up', 'shut' => 'The door is shut'][$door],
        ['open' => 'Anybody who is what you ask for can walk in.', 'ask' => 'Newcomers will read it, and write to you.', 'shut' => 'Nobody can ask to join until you say so.'][$door]);
}

/* ---- the letters of somebody with no gang ---- */

function crew_letters_view(array $l): string
{
    $o = '';
    if ($l['bids']) {
        $o .= '<h4>They want you</h4><ul class="slips">';
        foreach ($l['bids'] as $b) {
            $id = (int)$b['gangID'];
            [$f, $m] = gang_colours($id);
            $o .= "<li style='--f:{$f};--m:{$m}'>" . gang_crest($id, gang_plain($b['gang_name']), gang_plain($b['gangPREF']), 48) . "<div><b><a href='gangs.php?action=view&amp;ID={$id}'>" . gang_show($b['gang_name']) . '</a></b><small>' . ($b['by_name'] !== null ? 'From ' . e($b['by_name']) . '. ' : '') . 'Good for ' . crew_wait((int)$b['until'] - time()) . ' more.</small></div>'
                . crew_form('reply', "<button name='say' value='yes'>Join them</button><button class='ghost' name='say' value='no'>No, thank you</button>", ['letter' => (int)$b['id']], 'crew-row', 'view=letters') . '</li>';
        }
        $o .= '</ul>';
    }
    $o .= '<h4>Waiting for an answer</h4>';
    if ($l['asks']) {
        $o .= '<ul class="slips">';
        foreach ($l['asks'] as $a) {
            $id = (int)$a['appGANG'];
            [$f, $m] = gang_colours($id);
            $o .= "<li style='--f:{$f};--m:{$m}'>" . gang_crest($id, gang_plain($a['gangNAME']), gang_plain($a['gangPREF']), 48) . "<div><b><a href='gangs.php?action=view&amp;ID={$id}'>" . gang_show($a['gangNAME']) . '</a></b><small>' . ((int)$a['appTIME'] > 0 ? 'Sent ' . talk_ago((int)$a['appTIME']) . '. ' : '') . (resident_named(gang_plain($a['gangNAME'])) ? 'They answer within the half hour.' : 'Their president was here ' . ((int)$a['laston'] > time() - 900 ? 'just now' : talk_ago((int)$a['laston'])) . '.') . '</small><blockquote>' . text_show(text_cut(text_from_html($a['appTEXT']), 160)) . '</blockquote></div>'
                . crew_form('unask', "<button class='ghost'>Take it back</button>", ['app' => (int)$a['appID']], 'crew-row', 'view=letters') . '</li>';
        }
        $o .= '</ul><p class="quiet">' . count($l['asks']) . ' of ' . MCC_CREW_ASKS_OPEN . ' at once.</p>';
    } else {
        $o .= crew_defs() . "<div class='no-post' style='--f:#3A3D45;--m:#8B867A'><svg viewBox='0 0 96 120' width='96' height='120' aria-hidden='true'><use href='#door-ask'/></svg><div><b>Nothing in the post</b><p>You have not asked anybody. A few honest lines through the right door will do it.</p><a class='btn' href='gangcentral.php?taking=1&amp;fit=1'>Who would take you</a></div></div>";
    }
    if ($l['past']) {
        $o .= '<h4>What came of the others</h4><ul class="past">';
        foreach ($l['past'] as $p) {
            $name = $p['gangID'] !== null ? "<a href='gangs.php?action=view&amp;ID={$p['gangID']}'>" . gang_show($p['gang_name']) . '</a>' : gang_show($p['gang_name']);
            [$say, $tone] = crew_outcome($p);
            $o .= "<li><span class='tag {$tone}'>{$say[0]}</span><div><b>{$name}</b> " . talk_when((int)$p['ended'] ?: (int)$p['until']) . "</div><small>{$say[1]}</small></li>";
        }
        $o .= '</ul>';
    }
    return $o;
}

/** How a letter ended: [[a word, a sentence], the tag's colour]. */
function crew_outcome(array $p): array
{
    $ask = $p['kind'] === 'ask';
    return match (true) {
        $p['kind'] === 'walk' => [['Walked in', 'Their door was open.'], 'good'],
        $p['state'] === 'yes' => [['Yes', $ask ? 'They took you in.' : 'You said yes.'], 'good'],
        $p['state'] === 'no' => [['No', $ask ? (MCC_CREW_NO[$p['why']] ?? MCC_CREW_NO['']) . '.' . ($p['why'] === 'full' ? ' You can ask again whenever you like.' : '') . ($p['why'] !== 'full' && (int)$p['ended'] > time() - MCC_CREW_AGAIN['no'] * 86400 ? ' You can ask again in ' . crew_wait((int)$p['ended'] + MCC_CREW_AGAIN['no'] * 86400 - time()) . '.' : '') : 'You turned them down.'], $ask ? 'bad' : ''],
        $p['state'] === 'back' => [['Taken back', $ask ? 'You changed your mind.' : 'They changed their mind.'], ''],
        $p['state'] === 'gone' => [['Lapsed', $p['gangID'] === null ? 'The gang broke up.' : 'You joined somebody else first.'], ''],
        default => [['Lapsed', 'You never answered.'], ''],
    };
}

/** Somebody's own line on the list of people looking. */
function crew_look_view(?array $look, array $ir): string
{
    $form = fn (string $button): string => crew_form('look', "<label for='look-after'>After</label><select id='look-after' name='after'>" . crew_options(MCC_CREW_AFTER, (string)($look['after'] ?? 'any')) . "</select>
<label for='look-hours'>About, mostly</label><select id='look-hours' name='hours'><option value=''>Any time</option>" . crew_options(array_map(fn (array $h): string => "{$h[0]}, {$h[1]}", MCC_CREW_HOURS), (string)($look['hours'] ?? '')) . "</select>
<label for='look-lang'>Language</label><select id='look-lang' name='lang'><option value=''>Any language</option>" . crew_options(MCC_CREW_LANGS, (string)($look['lang'] ?? '')) . "</select><button>{$button}</button>", [], 'crew-fields', 'view=letters');
    $about = '<p>Gangs with a chair to fill read the list and can ask you in. They see your name, level, city, days here, whether you are about, and what you pick below.</p>';
    if ($look === null) {
        return "<section class='board'><h4>Looking for a gang</h4>{$about}" . $form('Put my name up') . '<p class="quiet">It comes off by itself after ' . MCC_CREW_LOOK_DAYS . ' days, or the moment you join somebody.</p></section>';
    }
    return "<section class='board up'><h4>Your name is up</h4><p class='note'>" . e((string)$ir['username']) . ', level ' . (int)$ir['level'] . '. ' . crew_look_words($look) . '</p><p>It comes off in ' . crew_wait((int)$look['until'] - time()) . '. Nobody has to find out why.</p>' . crew_form('unlook', "<button class='ghost'>Take it down</button>", [], '', 'view=letters')
        . '<details><summary>Change it, or give it another ' . MCC_CREW_LOOK_DAYS . " days</summary>{$form('Save')}</details></section>";
}

function crew_look_words(array $s): string
{
    return 'After ' . lcfirst(MCC_CREW_AFTER[$s['after']] ?? MCC_CREW_AFTER['any']) . '. ' . (isset(MCC_CREW_HOURS[$s['hours']]) ? MCC_CREW_HOURS[$s['hours']][0] : 'About at any time') . '.' . (isset(MCC_CREW_LANGS[$s['lang']]) ? ' ' . MCC_CREW_LANGS[$s['lang']] . '.' : '');
}

/* ---- the desk of somebody who takes people in ---- */

function crew_desk_view(array $g, array $front, array $known, array $lookers, array $bids): string
{
    $asking = (int)$g['asking'];
    $residents = $front['charter'] !== null;
    $o = "<div class='desk'><section><h4>The card on your door</h4>" . ($residents ? "<p class='quiet'>This gang keeps to its charter. The card is not yours to write.</p>" : crew_form('card', crew_card_fields($g, 'desk'), [], 'crew-fields', 'view=desk')) . "</section><section><h4>As they see it</h4>" . crew_front($front, $known, "<a class='btn' href='yourgang.php?action=staff&amp;act2=apps'>" . ($asking === 0 ? 'Applications' : ($asking === 1 ? '1 application to answer' : "{$asking} applications to answer")) . '</a>') . '</section></div>';
    if ($bids) {
        $o .= "<h4 id='out'>Asked, and thinking about it</h4><ul class='people'>";
        foreach ($bids as $b) {
            $o .= people_row($b, "Level {$b['level']}. Has " . crew_wait((int)$b['until'] - time()) . ' to answer.', crew_form('unbid', "<button class='ghost'>Take it back</button>", ['letter' => (int)$b['id']], '', 'view=desk'));
        }
        $o .= '</ul>';
    }
    $o .= "<h4 id='looking'>People looking for a gang</h4>";
    if (!$lookers) {
        return $o . talk_empty('users', 'Nobody on the list tonight', 'Players with no gang can put their names up. When one does, they are here for ' . MCC_CREW_LOOK_DAYS . ' days. A good card brings them to you sooner.</p><p><a class="btn ghost" href="search.php?in=no&amp;seen=week">Players in no gang, seen this week</a>');
    }
    $full = (int)$front['members'] >= (int)$front['gangCAPACITY'];
    $o .= '<p class="quiet">They put themselves here. One invitation each a week, good for ' . MCC_CREW_BID_DAYS . ' days.' . ($full ? " Every chair is taken: <a href='yourgang.php?action=staff&amp;act2=upgrade'>buy more room</a> first." : '') . '</p><ul class="people">';
    $out = array_column($bids, 'userid');
    foreach ($lookers as $s) {
        $id = (int)$s['userid'];
        $right = match (true) {
            in_array($s['userid'], $out) => 'Asked',
            $s['asked'] !== null => "<a href='yourgang.php?action=staff&amp;act2=apps'>Has asked you</a>",
            (int)$s['bid'] > time() - MCC_CREW_BID_AGAIN * 86400 => 'Asked this week',
            $full => 'No room',
            default => crew_form('bid', '<button>Ask them in</button>', ['who' => $id], '', 'view=desk'),
        };
        $days = (int)$s['daysold'];
        $o .= people_row($s, "Level {$s['level']}, in " . e($s['cityname'] ?? 'the city') . ', ' . number_format($days) . ($days === 1 ? ' day here. ' : ' days here. ') . crew_look_words($s) . ' ' . people_status($s), $right);
    }
    return $o . '</ul>';
}
