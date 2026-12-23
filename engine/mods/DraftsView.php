<?php
declare(strict_types=1);

/** LMCodes: the pieces of vaults.php: the board, a job, a night, the drafting table and the hall. The rules are in Drafts.php. */

/** Who drew it, as HTML: a player, or one of the city's own. */
function drafts_by(array $d, bool $link = true): string
{
    if ($d['city'] !== null) {
        $p = once('drafts_city_by', fn (): array => array_map(fn (array $c): string => (string)(souls_person($c['by'])['name'] ?? 'The city'), draft_city()));
        return souls_e($p[$d['city']] ?? 'The city');
    }
    $name = people_name((int)$d['userid'], $d['username']);
    return $link && $d['username'] !== null ? "<a href='viewuser.php?u={$d['userid']}'>{$name}</a>" : $name;
}

function drafts_name(array $d): string
{
    return $d['name'] === '' ? 'Untitled' : text_show($d['name']);
}

function drafts_n(int $n, string $one, string $many = ''): string
{
    return number_format($n) . ' ' . ($n === 1 ? $one : ($many === '' ? $one . 's' : $many));
}

function drafts_secs(int $s): string
{
    return $s >= 3600 ? 'over an hour' : intdiv($s, 60) . ':' . sprintf('%02d', $s % 60);
}

/** How it stands, in a few words: nobody yet, or so many of so many. */
function drafts_record(array $d): string
{
    if ((int)$d['people'] === 0) {
        return 'Nobody has tried';
    }
    return (int)$d['beaten'] === 0 ? drafts_n((int)$d['people'], 'has', 'have') . ' tried, none got out' : number_format((int)$d['beaten']) . ' of ' . number_format((int)$d['people']) . ' got out';
}

function drafts_stars(array $d): string
{
    if ((int)$d['votes'] === 0) {
        return '';
    }
    $n = (int)$d['stars'] / (int)$d['votes'];
    return "<span class='v-stars' title='" . drafts_n((int)$d['votes'], 'rating') . "'><b>" . number_format($n, 1) . '</b> ' . ui_icon('star', 14) . "<span class='sr'>out of five, from " . drafts_n((int)$d['votes'], 'player') . '</span></span>';
}

/** A drawing pinned to the board, with the title in the corner the way drawings have it. */
function drafts_sheet(array $d, string $href = ''): string
{
    $plan = drafts_plan($d);
    $done = (int)($d['my_moves'] ?? 0);
    $stamp = $done > 0 ? "<span class='v-stamp done'>Done<small>in {$done}</small></span>" : ($d['state'] === 'out' && (int)$d['beaten'] === 0 && (int)$d['people'] > 0 ? "<span class='v-stamp'>Unbeaten</span>" : '');
    $line = $d['state'] === 'draft' ? (int)$d['points'] . ' of ' . MCC_DRAFT_BUDGET . ' points' : drafts_record($d);
    return "<a class='v-sheet' href='" . ($href === '' ? "vaults.php?job={$d['id']}" : $href) . "'><span class='v-draw'>" . draft_small($plan, 'The plan of ' . html_entity_decode(strip_tags(drafts_name($d)), ENT_QUOTES, 'ISO-8859-1')) . $stamp . "</span><span class='v-plate'><b>" . drafts_name($d) . '</b><small>' . drafts_by($d, false)
        . "</small><span class='v-line'>" . ((int)$d['grade'] > 0 ? '<i>' . MCC_DRAFT_GRADES[(int)$d['grade']] . '</i>' : '') . '<span>' . $line . '</span>' . drafts_stars($d) . '</span></span></a>';
}

/** Jobs for the board. $which: all, todo, players, city, new. One query. */
function drafts_board(int $userid, string $which, int $page, int &$pages): array
{
    global $db;
    $each = 12;
    [$where, $order] = match ($which) {
        'todo' => ['AND `m`.`beaten_at` IS NULL OR `d`.`state` = \'out\' AND `m`.`beaten_at` = 0', '`d`.`rank` DESC, `d`.`id`'],
        'players' => ['AND `d`.`city` IS NULL', '`d`.`rank` DESC, `d`.`id` DESC'],
        'city' => ['AND `d`.`city` IS NOT NULL', '`d`.`grade`, `d`.`id`'],
        'new' => ['', '`d`.`out_at` DESC, `d`.`id` DESC'],
        default => ['', '(`m`.`beaten_at` > 0), `d`.`rank` DESC, `d`.`city` IS NOT NULL, `d`.`grade`, `d`.`id` DESC'],
    };
    $rows = $db->all("SELECT `d`.*, `u`.`username`, `m`.`moves` AS `my_moves` FROM `v4_drafts` AS `d` LEFT JOIN `v4_draft_marks` AS `m` ON `m`.`design` = `d`.`id` AND `m`.`userid` = ? LEFT JOIN `users` AS `u` ON `u`.`userid` = `d`.`userid`
        WHERE `d`.`state` = 'out' {$where} ORDER BY {$order} LIMIT " . ($each + 1) . ' OFFSET ' . ($page - 1) * $each, [$userid]);
    $pages = $page + (count($rows) > $each ? 1 : 0);
    return array_slice($rows, 0, $each);
}

/** What the marks mean, and how a night goes: for a night and for a job's page. */
function drafts_rules(bool $open = false): string
{
    $k = fn (string $m, string $w): string => "<li><svg class='v-ic' viewBox='-12 -12 24 24' width='26' height='26' aria-hidden='true'><use href='#vp-{$m}'/></svg><span>{$w}</span></li>";
    return "<details class='v-rules' id='v-rules'" . ($open ? ' open' : '') . '><summary>How a night goes</summary><p>Get in, open the vault, and get out by any green door before ' . MCC_DRAFT_DAWN . ' turns are up. You move, then everybody else does, then they look. Press a square, or draw a line to it from where you stand, and Go walks you there, stopping if anything happens or somebody would probably see you. Nothing is luck: the same moves always end the same way, and what you have seen stays on your copy of the plan.</p><ul>'
        . $k('guard', '<b>Guards</b> see four squares ahead, and three wide from the second. They walk the same round all night. Not through walls, shut doors or the back of their heads.')
        . $k('cam', '<b>Cameras</b> see five, the same way. Some swing.')
        . $k('E', '<b>Street doors</b> are safe. Nobody sees you while you stand in one.')
        . $k('l', '<b>Locks</b> take ' . MCC_DRAFT_PICK . ' turns. Walk into the door until it gives.')
        . $k('s', '<b>Steel</b> opens with the key, or not at all.')
        . $k('V', '<b>The vault</b> takes ' . MCC_DRAFT_CRACK . ' turns, from beside it.')
        . $k('P', '<b>The switch</b> blinds every camera for ' . MCC_DRAFT_DARK . ' turns, once.')
        . $k('t', '<b>Plates</b> ring a bell, and <b>loose boards</b> turn heads. You notice either when you stand next to it.')
        . $k('coin', '<b>Your coin</b>: throw it once. Guards within ' . MCC_DRAFT_EAR . ' steps of where it lands stop and look that way for ' . MCC_DRAFT_HARK . ' turns.')
        . '</ul><p>Being seen, or ringing a bell, is allowed once. The second time you are caught. Walking into a guard is always the end of it.</p></details>';
}

/** Forms in this room use the login's lasting token: a plan may lie on the table for an hour. */
function drafts_form(string $do, string $inner, array $hidden = [], string $class = ''): string
{
    return talk_form('vaults.php', $inner, ['do' => $do] + $hidden, $class);
}

/* ---- a night ---- */

function drafts_night_html(array $n, int $userid): string
{
    ['run' => $r, 'job' => $d, 'plan' => $plan] = $n;
    $mine = (int)$d['userid'] === $userid;
    $back = $mine && $d['state'] === 'draft' ? "vaults.php?edit={$d['id']}" : "vaults.php?job={$d['id']}";
    return "<div class='v-top'><h3><a href='{$back}' aria-label='Back to the plan'>" . ui_icon('list', 20) . '</a> ' . drafts_name($d) . "</h3><p>Drawn by " . drafts_by($d) . '</p></div>'
        . drafts_stage_html($r, $plan, 'vaults.php', 'vaults.php?see=play', 'drafts_form', fn (array $v): string => drafts_ending($r, $d, $v, $mine, $userid));
}

/**
 * The drawing of a night, what is in your hands and the buttons, for vaults.php and for dare.php. $door: where moves are sent, $back: the page a night
 * is read from again, $form: (what to do, what is in it, hidden fields, class) as a form, $ending: the words for a night that is over, from its view.
 */
function drafts_stage_html(array $r, array $plan, string $door, string $back, callable $form, callable $ending): string
{
    $v = drafts_see($r, $plan);
    $on = $r['state'] === 'on';
    $open = array_fill_keys(array_column(array_filter($v['work'], fn (array $w): bool => $plan['map'][$w[0]] === 'l' && $w[1] >= MCC_DRAFT_PICK), 0), true);
    foreach ($v['watch'] as $w) {
        $open += $w['k'] === 'g' ? [$w['at'] => true] : [];
    }
    $svg = draft_svg(draft_floor($plan), ['watch' => $v['watch'], 'me' => [$v['at'], $v['dir']], 'traps' => $v['traps'], 'open' => $open + [$v['at'] => true], 'loot' => $v['loot'], 'pulled' => $v['pulled'],
        'says' => $v['label']]);
    $out = "<div class='v-night' data-door='" . e($door) . "' data-back='" . e($back) . "' data-part='" . ui_file('js/page/vaults-play.js') . "' data-night='" . e((string)json_encode($v)) . "' data-map='" . e(draft_floor($plan)) . "'><div class='v-stage'>{$svg}</div><div class='v-hand'>"
        . "<dl class='v-have'><div class='v-turn'><dt>Turn</dt><dd data-h='t'>{$v['t']}</dd></div>"
        . drafts_have('nerve', 'eye', $v['nerve'] ? 'Not seen' : 'Seen once', $v['nerve'] ? 'ok' : 'bad')
        . drafts_have('loot', 'gem', $v['loot'] ? 'You have it' : 'Vault shut', $v['loot'] ? 'ok' : '')
        . (str_contains($plan['map'], 'K') ? drafts_have('key', 'key', $v['key'] ? 'Key' : 'No key', $v['key'] ? 'ok' : '') : '') . '</dl>'
        . "<p class='v-say' role='status' aria-live='polite'>" . e($v['words']) . '</p>';
    if ($on) {
        $b = fn (string $m, string $label, string $d, string $class): string => "<button type='submit' name='m' value='{$m}' class='ghost {$class}' aria-label='{$label}'><svg viewBox='0 0 24 24' width='24' height='24' aria-hidden='true'><path d='{$d}'/></svg></button>";
        $out .= $form('move', $b('N', 'North', 'M12 5l7 9H5z', 'n') . $b('W', 'West', 'M5 12l9-7v14z', 'w') . $b('.', 'Wait', 'M7 6h3v12H7zM14 6h3v12h-3z', 'o') . $b('E', 'East', 'M19 12l-9 7V5z', 'e') . $b('S', 'South', 'M12 19l-7-9h14z', 's')
                . "<button type='button' class='ghost coin' data-coin aria-pressed='false'" . ($v['coin'] ? '' : ' disabled') . "><svg class='v-ic' viewBox='-7 -7 14 14' width='22' height='22' aria-hidden='true'><use href='#vp-coin'/></svg><span>Coin</span></button>"
                . "<noscript><p>To throw your coin: <button class='ghost' name='m' value='n'>north</button> <button class='ghost' name='m' value='e'>east</button> <button class='ghost' name='m' value='s'>south</button> <button class='ghost' name='m' value='w'>west</button></p></noscript>"
                . "<button type='button' class='ghost lk' data-look hidden>" . ui_icon('eye', 22) . "<span>Look</span></button><button type='button' class='go' data-go hidden><b></b><span>Go</span></button><button type='button' class='ghost rub' data-rub hidden aria-label='Rub out the route'><svg viewBox='0 0 24 24' width='22' height='22' aria-hidden='true'><path d='M5 7l2-2 5 5 5-5 2 2-5 5 5 5-2 2-5-5-5 5-2-2 5-5z'/></svg></button>", ['no' => $r['no'], 'n' => strlen($r['moves'])], 'v-pad')
            . "<p class='v-keys'>Arrow keys to move, space to wait, C and an arrow for the coin. Drag from where you stand to draw a route, or press a square further off, and Enter to go. L to look round, F to feel your way over the plan.</p><p class='v-keys v-touch'>Press a square, or drag a line from where you stand, and then Go.</p><div class='v-under'><label><input type='checkbox' data-trails checked> Rounds you know</label>"
            . $form('leave', "<button class='linkish'>Give up</button>", ['no' => $r['no']]) . "</div><details class='v-report v-ear' id='v-ear'><summary>Look round, in words</summary><div data-ear>" . draft_ear_html($v['ear']) . '</div></details>';
    } else {
        $out .= $ending($v);
    }
    return $out . '</div></div>' . ($on ? drafts_rules() : '');
}

/** One thing in your hands. */
function drafts_have(string $key, string $icon, string $words, string $tone): string
{
    return "<div data-h='{$key}' class='{$tone}'><dt>" . ui_icon($icon, 18) . "</dt><dd>{$words}</dd></div>";
}

/** How a night ended, and what to do next. */
function drafts_ending(array $r, array $d, array $v, bool $mine, int $userid): string
{
    $news = (array)json_decode((string)$r['news'], true);
    $id = (int)$d['id'];
    $t = strlen($r['moves']);
    $again = drafts_form('enter', "<button class='" . ($r['state'] === 'out' ? 'big ghost' : 'big') . "'>" . ($r['state'] === 'out' ? 'Go in again' : 'Try again') . '</button>', ['job' => $id]);
    if ($r['state'] === 'left') {
        return "<div class='v-end'>" . play_outcome('info', 'You walked away', 'What you saw is still on your copy of the plan.') . "<div class='v-go'>{$again}<a class='btn ghost' href='vaults.php'>Back to the board</a></div></div>";
    }
    $film = $d['state'] !== 'out' ? '' : "<a class='btn ghost' href='vaults.php?job={$id}#v-dare'>Dare a friend</a>" . replay_link('draft', (int)$r['no'], 'Make a film');      // it never shows the way through (ReplayDraft.php)
    if ($r['state'] !== 'out') {
        $tip = $t < 12 ? 'Next time, stand in the door for a while and count their steps.' : ($v['loot'] ? 'You had it in your hands. ' : '') . 'What you saw of their rounds is on your copy of the plan now.';
        return "<div class='v-end'>" . play_outcome('lose', 'Caught at ' . draft_square($v['at']), "After {$t} turns. {$tip}") . "<div class='v-go'>{$again}<a class='btn ghost' href='" . ($mine && $d['state'] === 'draft' ? "vaults.php?edit={$id}'>Back to the table" : "vaults.php?job={$id}'>Leave it") . "</a>{$film}</div></div>";
    }
    $say = "{$t} turns, " . drafts_secs((int)$r['secs']) . ($v['nerve'] ? ', and nobody ever knew.' : ', and seen once.');
    $title = isset($news['first']) ? 'The first ever to do it' : (isset($news['moves']) ? 'Out, and nobody has done it in fewer' : (isset($news['secs']) ? 'Out, and nobody has been quicker' : 'Out, clean away'));
    $say .= isset($news['day']) ? ' That was the job of the day.' : '';
    $out = "<div class='v-end'>" . play_outcome(isset($news['first']) ? 'jackpot' : 'win', $title, $say, ['money' => (int)($news['pay'] ?? 0)]);
    if ($mine && $d['state'] === 'draft') {
        return $out . "<p>So it can be done, and you have done it. It can go up.</p><div class='v-go'><a class='btn big' href='vaults.php?edit={$id}'>Back to the table</a></div></div>";
    }
    return $out . ($mine || $d['state'] !== 'out' ? '' : drafts_rating($id, (int)drafts_mark($id, $userid)['stars'])) . "<div class='v-go'><a class='btn big' href='vaults.php?job={$id}'>See how others did</a>{$again}{$film}</div></div>";
}

/** What a player has on a job. */
function drafts_mark(int $id, int $userid): array
{
    global $db;
    return $db->row('SELECT * FROM `v4_draft_marks` WHERE `design` = ? AND `userid` = ?', [$id, $userid]) ?? ['tries' => 0, 'moves' => 0, 'secs' => 0, 'clean' => 0, 'beaten_at' => 0, 'known' => 0, 'traps' => '', 'stars' => 0, 'counts' => 0];
}

function drafts_rating(int $id, int $have): string
{
    $out = '';
    foreach ([1 => 'Poor', 2 => 'Weak', 3 => 'Fair', 4 => 'Good', 5 => 'Superb'] as $n => $word) {
        $out .= "<button name='stars' value='{$n}' class='" . ($n <= $have ? 'on' : '') . "' aria-label='{$n} of 5: {$word}'" . ($n === $have ? " aria-pressed='true'" : '') . '>' . ui_icon('star', 26) . '</button>';
    }
    return drafts_form('rate', "<fieldset><legend>" . ($have ? 'Your rating' : 'Was it a good job?') . "</legend>{$out}</fieldset>", ['job' => $id], 'v-rate');
}

/* ---- one job ---- */

function drafts_job_html(array $d, int $userid): string
{
    global $db;
    $id = (int)$d['id'];
    $plan = drafts_plan($d);
    $mine = (int)$d['userid'] === $userid;
    $m = drafts_mark($id, $userid);
    $did = (int)$m['beaten_at'] > 0;
    $staff = staff_can(MCC_DRAFT_STAFF);
    $s = draft_begin($plan);
    $show = draft_view($plan, $s, $mine ? MCC_DRAFT_DAWN : (int)$m['known'], drafts_traps($plan['map'], $mine ? implode(',', range(0, 167)) : $m['traps']));
    $fell = [];
    if ($mine || $did) {
        foreach ($db->all('SELECT `cell`, `n` FROM `v4_draft_falls` WHERE `design` = ? ORDER BY `n` DESC LIMIT 30', [$id]) as $f) {
            $fell[(int)$f['cell']] = (int)$f['n'];
        }
    }
    $svg = draft_svg(draft_floor($plan), ['watch' => $show['watch'], 'traps' => $show['traps'], 'fell' => $fell, 'says' => 'The plan of the building, as far as you know it. ' . draft_ear_plan(draft_floor($plan), $show['watch'], $show['traps'])]);
    $hidden = strlen(preg_replace('/[^tb]/', '', $plan['map'])) - count($show['traps']);
    $out = "<div class='v-job'><div class='v-stage' data-stage='{$id}' data-map='" . e(draft_floor($plan)) . "'>{$svg}<div class='v-film' hidden><button type='button' class='ghost' data-film-play>Play</button><input type='range' min='0' value='0' aria-label='Turn'><output></output></div></div><div class='v-about'><h3>" . drafts_name($d) . "</h3><p class='v-by'>Drawn by " . drafts_by($d)
        . ($d['state'] === 'out' ? ', ' . talk_ago((int)$d['out_at']) : '') . '</p>' . ($d['note'] !== '' ? "<blockquote>" . text_show($d['note']) . '</blockquote>' : '');
    if ($d['state'] === 'down') {
        $out .= "<p class='v-note'>Staff took this down. " . text_show($d['why']) . '</p>';
    } elseif ($d['state'] === 'gone') {
        $out .= "<p class='v-note'>Whoever drew it has taken it back.</p>";
    }
    if (drafts_may($d, $userid)) {
        $out .= drafts_form('enter', "<button class='big'>" . ($did || $mine ? 'Go in again' : ((int)$m['tries'] > 0 ? 'Try again' : 'Go in')) . '</button>', ['job' => $id], 'v-in');
    }
    $facts = [];
    if ((int)$d['grade'] > 0) {
        $facts['It is'] = MCC_DRAFT_GRADES[(int)$d['grade']];
    }
    $facts['Tried it'] = number_format((int)$d['people']);
    $facts['Got out'] = number_format((int)$d['beaten']);
    $facts['Stars'] = (int)$d['votes'] > 0 ? number_format((int)$d['stars'] / (int)$d['votes'], 1) : '&ndash;';
    if ($did) {
        $facts['Your best'] = $m['moves'] . ' turns';
    }
    $out .= "<dl class='facts'>" . implode('', array_map(fn (string $k, string $v): string => "<div><dt>{$k}</dt><dd>{$v}</dd></div>", array_keys($facts), $facts)) . '</dl>';
    $out .= $hidden > 0 && !$mine ? '<p class="quiet">There ' . ($hidden === 1 ? 'is one thing' : 'are ' . $hidden . ' things') . ' in the floor that you have not found.</p>' : '';
    $out .= $d['proof'] !== '' ? "<p class='quiet'>Whoever drew it got out in " . strlen($d['proof']) . '.</p>' : '';
    if ((int)$d['first_by'] > 0) {
        $out .= "<p>First done by <a href='viewuser.php?u={$d['first_by']}'>" . people_name((int)$d['first_by'], $d['first_name']) . '</a>, ' . talk_ago((int)$d['first_at']) . '.</p>';
    } elseif ((int)$d['people'] > 0) {
        $out .= '<p><b>Nobody has done it yet.</b></p>';
    }
    $top = $db->all('SELECT `m`.`userid`, `m`.`moves`, `m`.`secs`, `m`.`clean`, `u`.`username` FROM `v4_draft_marks` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`design` = ? AND `m`.`moves` > 0 AND `m`.`counts` = 1 ORDER BY `m`.`moves`, `m`.`secs`, `m`.`beaten_at` LIMIT 8', [$id]);
    people_prime(array_column($top, 'userid'));
    if ($top) {
        $rows = '';
        foreach ($top as $i => $t) {
            $rows .= '<li' . ((int)$t['userid'] === $userid ? " class='me'" : '') . '><b>' . ($i + 1) . "</b><a href='viewuser.php?u={$t['userid']}'>" . people_name((int)$t['userid'], $t['username']) . '</a><span>' . $t['moves'] . ' turns</span><small>' . drafts_secs((int)$t['secs']) . ($t['clean'] ? ', never seen' : '') . '</small></li>';
        }
        $out .= "<h4>Fewest turns</h4><ol class='v-list'>{$rows}</ol>";
        if ((int)$d['best_secs'] > 0 && $d['secs_name'] !== null) {
            $out .= "<p class='quiet'>Quickest by the clock: <a href='viewuser.php?u={$d['secs_by']}'>" . people_name((int)$d['secs_by'], $d['secs_name']) . '</a>, ' . drafts_secs((int)$d['best_secs']) . '.</p>';
        }
        if ($did || $mine) {
            $out .= "<p><button type='button' class='ghost' data-part='" . ui_file('js/page/vaults-play.js') . "' data-watch='{$id}'>Watch the best run</button></p>";
        }
    }
    if ($d['state'] === 'out') {
        $out .= dares_html($d, $userid);
    }
    if (!$mine && (int)$m['counts'] > 0 && $d['state'] === 'out') {
        $out .= drafts_rating($id, (int)$m['stars']);
    }
    if ($mine && $d['state'] === 'out') {
        $out .= drafts_crowd_html($d) . drafts_form('drop', "<button class='ghost' data-sure='Take it off the board? Its records go with it.'>Take it down</button>", ['job' => $id]);
    }
    if ($fell) {
        $out .= "<p class='quiet'>The crosses are where people were caught" . ((int)$d['crowd'] > 0 ? ', residents too' : '') . '.</p>';
    }
    if (!$mine && $d['city'] === null && $d['state'] === 'out') {
        $out .= "<details class='v-report' id='v-report'><summary>Report the name or the note</summary>" . drafts_form('report', '<p>Staff read the name and the note as they are now. Whoever drew it is not told who reported it.</p><button class="ghost">Send it to staff</button>', ['job' => $id]) . '</details>';
    }
    if ($staff && $d['city'] === null && in_array($d['state'], ['out', 'down'], true)) {
        $out .= "<div class='v-staff'><h4>Staff</h4>" . ($d['state'] === 'out' ? drafts_form('down', "<label for='v-why'>Why it has to come down</label><input id='v-why' name='why' maxlength='200' required><button class='danger'>Take it off the board</button>", ['job' => $id])
            : drafts_form('up', '<button class="ghost">Put it back</button>', ['job' => $id])) . '</div>';
    }
    return $out . '</div></div>' . drafts_rules((int)$m['tries'] === 0 && !$mine);
}

/** What the residents made of it, for whoever drew it. */
function drafts_crowd_html(array $d): string
{
    if ((int)$d['crowd'] === 0) {
        return (int)$d['crowd_due'] > 0 ? "<p class='quiet'>Residents will be along to have a go. They count for nothing but conversation.</p>" : '';
    }
    $rows = '';
    foreach ((array)json_decode((string)$d['crowd_say'], true) as [$who, $name, $out, $at, $t]) {
        $rows .= "<li><a href='viewuser.php?u=" . (int)$who . "'>" . e((string)$name) . '</a> ' . ($out ? "got out in {$t}" : 'was caught at ' . draft_square((int)$at) . ($t < 12 ? ', almost at once' : '')) . '</li>';
    }
    return '<h4>Residents</h4><p>' . drafts_n((int)$d['crowd'], 'has', 'have') . ' tried it. ' . ((int)$d['crowd_out'] === 0 ? 'None got out.' : drafts_n((int)$d['crowd_out'], 'got out', 'got out') . '.') . " They count towards nothing.</p><ul class='v-crowd'>{$rows}</ul>";
}

/* ---- the drafting table ---- */

function drafts_table_html(int $userid, array $ir): string
{
    global $db;
    $me = drafts_me($userid);
    $rows = $db->all("SELECT `d`.*, NULL AS `username` FROM `v4_drafts` AS `d` WHERE `d`.`userid` = ? AND `d`.`state` <> 'gone' ORDER BY `d`.`state` = 'draft' DESC, `d`.`id` DESC LIMIT 40", [$userid]);
    $title = drafts_title((int)$me['rep']);
    $next = array_values(array_filter(array_keys(MCC_DRAFT_TITLES), fn (int $n): bool => $n > (int)$me['rep']))[0] ?? 0;
    $from = max(array_filter(array_keys(MCC_DRAFT_TITLES), fn (int $n): bool => $n <= max(0, (int)$me['rep'])));
    $level = (int)$ir['level'];
    $out = "<div class='v-me'><div><h4>{$title}</h4><p>" . drafts_n((int)$me['rep'], 'point') . ' of reputation' . ($next ? ', ' . ($next - (int)$me['rep']) . ' to ' . MCC_DRAFT_TITLES[$next] : '') . "</p><span class='bar' style='--v:" . ($next ? (int)round(((int)$me['rep'] - $from) * 100 / ($next - $from)) : 100) . "%'><i></i></span></div>"
        . "<div class='v-purse'>" . ((int)$me['owed'] > 0 ? '<b>' . money_formatter((int)$me['owed']) . '</b><p>left on your table by strangers who tried your jobs</p>' . drafts_form('collect', '<button>Take it</button>') : '<p>When a stranger tries a job of yours they leave ' . money_formatter(drafts_pay('try', $level)) . ' on this table, for the first ' . MCC_DRAFT_PAY_TRIES . ' a day.</p>') . '</div></div>';
    $drafts = array_filter($rows, fn (array $r): bool => $r['state'] === 'draft');
    $up = array_filter($rows, fn (array $r): bool => $r['state'] !== 'draft');
    if ($drafts) {
        $out .= "<h4>On the table</h4><ul class='v-drafts'>";
        foreach ($drafts as $d) {
            $ok = $d['proof'] !== '';
            $out .= '<li>' . "<a class='v-thumb' href='vaults.php?edit={$d['id']}' tabindex='-1' aria-hidden='true'>" . draft_small(drafts_plan($d), 'A drawing') . "</a><div><b>" . drafts_name($d) . '</b><p>' . ($ok ? 'You have done it, in ' . strlen($d['proof']) . ' turns. It can go up.' : 'Not done yet, by you or anybody.') . "</p><div class='v-go'><a class='btn' href='vaults.php?edit={$d['id']}'>Draw</a>"
                . drafts_form('drop', "<button class='ghost' data-sure='Throw this drawing away?'>Throw away</button>", ['job' => $d['id']]) . '</div></div></li>';
        }
        $out .= '</ul>';
    }
    if (count($drafts) < MCC_DRAFT_TABLE) {
        $out .= '<h4>' . ($drafts ? 'Start another' : 'Start a drawing') . "</h4><p class='quiet'>Draw a building, put people in it, do it yourself, and dare the city. You have " . MCC_DRAFT_BUDGET . " points to spend on trouble.</p><div class='v-start'>";
        foreach (drafts_starters() as $k => [$name, $plan]) {
            $out .= drafts_form('new', "<button class='v-pick'><span>" . draft_small($plan, $name) . "</span><b>{$name}</b></button>", ['from' => $k]);
        }
        $out .= '</div>';
    }
    if ($up) {
        $out .= "<h4>On the board</h4><ul class='v-drafts'>";
        foreach ($up as $d) {
            $out .= "<li><a class='v-thumb' href='vaults.php?job={$d['id']}' tabindex='-1' aria-hidden='true'>" . draft_small(drafts_plan($d), 'A drawing') . "</a><div><b><a href='vaults.php?job={$d['id']}'>" . drafts_name($d) . '</a></b><p>' . ($d['state'] === 'down' ? 'Staff took it down: ' . text_show($d['why']) : drafts_record($d) . '. ' . drafts_stars($d))
                . ((int)$d['crowd'] > 0 ? '<br>' . drafts_n((int)$d['crowd'], 'resident') . ' tried, ' . $d['crowd_out'] . ' got out.' : '') . "</p><div class='v-go'><a class='btn ghost' href='vaults.php?job={$d['id']}'>See</a>" . ($d['state'] === 'out' ? drafts_form('new', "<button class='ghost'>Draw from it</button>", ['copy' => $d['id']]) : '') . '</div></div></li>';
        }
        $out .= '</ul>';
    }
    return $out;
}

/** What the browser is told about a plan it has sent: points, what is wrong, and what everybody sees at the start. */
function drafts_check(array $plan, string $proof): array
{
    $sees = [];
    foreach (draft_watch($plan) as [, $round, $reach]) {
        $sees = [...$sees, ...draft_sees($plan['map'], $round[0][0], $round[0][1], $reach)];
    }
    return ['ok' => 1, 'points' => draft_points($plan), 'faults' => draft_faults($plan), 'sees' => array_values(array_unique($sees)), 'proof' => strlen($proof)];
}

/** Everybody's whole round, for watching them walk in the editor: for each turn, [square, looking, squares seen]. */
function drafts_film(array $plan): array
{
    $w = draft_watch($plan);
    $film = [];
    for ($t = 0; $t < 60; $t++) {
        $open = [];
        foreach ($w as [$sort, $round]) {
            $open += $sort === 'g' ? [$round[$t % count($round)][0] => true] : [];
        }
        $film[] = array_map(fn (array $x): array => [...$x[1][$t % count($x[1])], draft_sees($plan['map'], $x[1][$t % count($x[1])][0], $x[1][$t % count($x[1])][1], $x[2], $open)], $w);
    }
    return $film;
}

function drafts_editor_html(array $d): string
{
    $plan = drafts_plan($d);
    $id = (int)$d['id'];
    $c = MCC_DRAFT_COST;
    $tools = [                                // key => [mark, name, points, what it does]
        '#' => ['', 'Wall', 0, 'Press and drag to build. Start on a wall to knock it down.'], 'guard' => ['guard', 'Guard', MCC_DRAFT_COST_GUARD[2], 'Drag along the floor to draw a round. Come back to where you started and they walk in a circle. One press makes somebody who stands still.'],
        'cam' => ['cam', 'Camera', MCC_DRAFT_COST_CAM[0], 'Hangs on a wall. Press it again to turn it.'], 'd' => ['d', 'Door', $c['d'], 'Nobody sees through it while it is shut.'], 'l' => ['l', 'Lock', $c['l'], 'Takes ' . MCC_DRAFT_PICK . ' turns to pick, standing there. Guards have keys.'],
        's' => ['s', 'Steel', $c['s'], 'Opens with the key and nothing else.'], 'K' => ['K', 'Key', 0, 'For the steel. Walk over it to pick it up.'], '=' => ['g', 'Glass', $c['='], 'Stops feet, not eyes.'],
        't' => ['t', 'Plate', $c['t'], 'Rings if somebody steps on it. Nobody sees it until they stand next to it.'], 'b' => ['b', 'Loose board', $c['b'], 'Turns the head of every guard within ' . MCC_DRAFT_EAR . ' steps, if somebody treads on it.'],
        'P' => ['P', 'Switch', 0, 'Blinds the cameras for ' . MCC_DRAFT_DARK . ' turns, once. A kindness.'], 'V' => ['V', 'Vault', 0, 'What they came for.'], 'E' => ['E', 'Way in', 0, 'At the edge of the paper. It is a way out too.'], 'X' => ['X', 'Way out', 0, 'A second door to leave by, if you like.'], '.' => ['fell', 'Rub out', 0, 'Takes away whatever is there.'],
    ];
    $box = '';
    foreach ($tools as $k => [$mark, $name, $cost, $what]) {
        $pic = $mark === '' ? "<rect class='vp-wall' x='-9' y='-9' width='18' height='18'/><rect class='vp-hatch' x='-9' y='-9' width='18' height='18'/><rect class='vp-edge' x='-9' y='-9' width='18' height='18'/>" : "<use href='#vp-{$mark}'/>";
        $box .= "<button type='button' class='v-tool' data-tool='" . e((string)$k) . "' data-what='" . e($what) . "' aria-pressed='" . ($k === '#' ? 'true' : 'false') . "'><svg viewBox='-11 -11 22 22' width='30' height='30' aria-hidden='true'>{$pic}</svg><span>{$name}</span>" . ($cost ? "<small>{$cost}</small>" : '') . '</button>';
    }
    $first = drafts_check($plan, $d['proof']);
    $rules = ['cost' => MCC_DRAFT_COST, 'cam' => MCC_DRAFT_COST_CAM, 'guard' => MCC_DRAFT_COST_GUARD, 'budget' => MCC_DRAFT_BUDGET, 'most' => MCC_DRAFT_MOST];
    return "<div class='v-edit' data-part='" . ui_file('js/page/vaults-table.js') . "' data-edit='{$id}' data-plan='" . e(draft_write($plan)) . "' data-rules='" . e((string)json_encode($rules)) . "' data-check='" . e((string)json_encode($first)) . "' data-tk='" . link_token() . "'><div class='v-stage'><div class='v-paper' tabindex='0' role='application' aria-label='The plan. Arrow keys move a pencil, space uses the tool you hold.' aria-describedby='v-how'>"
        . draft_svg($plan['map'], ['says' => 'The plan you are drawing']) . "</div><p class='sr' role='status' aria-live='polite' data-where></p>"
        . "<div class='v-bar'><button type='button' class='ghost' data-act='undo' disabled>Undo</button><button type='button' class='ghost' data-act='redo' disabled>Redo</button><button type='button' class='ghost' data-act='film'>Watch them walk</button><button type='button' class='ghost' data-act='wipe'>Clear</button></div></div>"
        . "<div class='v-side'><div class='v-budget'><span><b data-points>{$first['points']}</b> of " . MCC_DRAFT_BUDGET . " points</span><span class='bar' style='--v:" . min(100, (int)round($first['points'] * 100 / MCC_DRAFT_BUDGET)) . "%'><i></i></span></div>"
        . "<div class='v-tools' role='group' aria-label='Tools'>{$box}</div><p class='v-what' id='v-how' data-what-is>Press and drag to build. Start on a wall to knock it down.</p><div class='v-picked' data-picked hidden></div>"
        . "<ul class='v-faults' data-faults aria-live='polite'></ul></div>"
        . "<div class='v-words'><div><label for='v-name'>What it is called</label><input id='v-name' data-word='name' type='text' maxlength='" . MCC_DRAFT_NAME . "' value='" . text_show($d['name']) . "' placeholder='The Widow Next Door' autocomplete='off'></div><div><label for='v-note'>A word to whoever tries it</label><textarea id='v-note' data-word='note' rows='2' maxlength='" . MCC_DRAFT_NOTE . "' placeholder='You will not get past the piano.'>" . text_show($d['note']) . '</textarea></div></div>'
        . "<div class='v-up'>" . drafts_form('enter', "<button class='big' data-do-it>Do it yourself</button>", ['job' => $id]) . drafts_form('publish', "<button class='big ghost' data-put-up disabled>Put it up</button>", ['job' => $id]) . "<p data-state>" . '</p></div></div>'
        . '<noscript><p>Drawing needs JavaScript. Playing does not.</p></noscript>';
}

/* ---- the hall ---- */

function drafts_hall_html(int $userid): string
{
    global $db;
    $un = $db->all("SELECT `d`.*, `u`.`username`, `m`.`moves` AS `my_moves` FROM `v4_drafts` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = `d`.`userid` LEFT JOIN `v4_draft_marks` AS `m` ON `m`.`design` = `d`.`id` AND `m`.`userid` = ? WHERE `d`.`state` = 'out' AND `d`.`first_by` = 0 AND `d`.`people` > 0 ORDER BY `d`.`people` DESC, `d`.`tries` DESC, `d`.`id` LIMIT 8", [$userid]);
    $out = "<h4>The unbeaten</h4>";
    if ($un) {
        $out .= "<ol class='v-un'>";
        foreach ($un as $i => $d) {
            $out .= "<li><a class='v-thumb' href='vaults.php?job={$d['id']}' tabindex='-1' aria-hidden='true'>" . draft_small(drafts_plan($d), 'A plan') . "</a><div><b><a href='vaults.php?job={$d['id']}'>" . drafts_name($d) . '</a></b><span>' . drafts_by($d) . '</span></div><strong>' . number_format((int)$d['tries']) . '<small>' . ((int)$d['tries'] === 1 ? 'night' : 'nights') . ', and nobody out</small></strong></li>';
        }
        $out .= '</ol>';
    } else {
        $out .= "<p class='quiet'>Every job that has been tried has been done. Somebody ought to draw a better one.</p>";
    }
    $lists = [['Best at drawing', 'rep', fn (array $r): string => drafts_title((int)$r['rep']), fn (array $r): string => number_format((int)$r['rep']) . ' points'],
        ['Best at getting out', 'beaten', fn (array $r): string => (int)$r['firsts'] > 0 ? drafts_n((int)$r['firsts'], 'time') . ' the first ever' : 'Never the first', fn (array $r): string => drafts_n((int)$r['beaten'], 'job')]];
    $out .= "<div class='v-two'>";
    foreach ($lists as [$name, $by, $under, $right]) {
        $rows = $db->all("SELECT `p`.*, `u`.`username`, `u`.`level` FROM `v4_draft_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`{$by}` > 0 ORDER BY `p`.`{$by}` DESC, `p`.`firsts` DESC, `p`.`userid` LIMIT 10");
        people_prime(array_column($rows, 'userid'));
        $out .= "<section><h4>{$name}</h4>" . ($rows ? "<ol class='v-list'>" . implode('', array_map(fn (array $r, int $i): string => '<li' . ((int)$r['userid'] === $userid ? " class='me'" : '') . '><b>' . ($i + 1) . "</b><a href='viewuser.php?u={$r['userid']}'>" . people_name((int)$r['userid'], $r['username']) . '</a><span>' . $right($r) . '</span><small>' . $under($r) . '</small></li>', $rows, array_keys($rows))) . '</ol>' : "<p class='quiet'>Nobody yet. The first name here could be yours.</p>") . '</section>';
    }
    return $out . '</div>';
}
