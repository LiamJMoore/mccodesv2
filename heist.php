<?php
declare(strict_types=1);
/**
 * Engine v4: heists. One page with four faces: the board (pick a job, or a crew that wants hands), the lobby, the job
 * itself and how it went. Which one shows depends on where the player's crew is. The rules are in
 * engine/mods/Heist.php; who is asked, the same crew again and crews without promises in HeistCrew.php, and what they look like in HeistView.php.
 *
 * An action sends the player back here with a redirect, so the header and the sidebar show the money and brave as they
 * are afterwards. heist.php?peek=1 answers with the crew's revision number; js/page/heist.js asks for it every few
 * seconds and loads the page again only when it has changed.
 */
global $db, $ir, $userid, $h;
$nohdr = isset($_GET['peek']);
require_once('globals.php');
heist_sweep();
$me = heist_player($userid);

if ($nohdr) {
    header('Content-Type: application/json');
    echo json_encode(['at' => $me['heist'] . ':' . (int)$db->value('SELECT `rev` FROM `v4_heists` WHERE `id` = ?', [$me['heist']], 0)]);
    exit;
}

/** The page's token. It is kept until it is used or ten minutes old, so a page refreshing itself does not spoil a press made at that moment. */
function heist_token(): string
{
    $t = $_SESSION['csrf_heist'] ?? null;
    return is_array($t) && $t['issued'] > time() - 600 ? $t['token'] : request_csrf_code('heist');
}

function heist_form(string $do, string $inner, array $hidden = [], string $class = ''): string
{
    return play_form('heist.php', 'heist', $inner, ['do' => $do] + $hidden, $class, heist_token());
}

if (isset($_POST['do'])) {
    $crew = in_int('crew', 0, $_POST);
    $do = in_str('do', 12, '', $_POST);
    $role = in_str('role', 12, '', $_POST);
    if (!verify_csrf_code('heist', in_str('verf', 64, '', $_POST))) {
        $_SESSION['heist_said'] = play_expired();
    } elseif ($crew !== 0 && $crew !== $me['heist'] && $do !== 'join') {
        $_SESSION['heist_said'] = play_outcome('info', 'Not your crew', 'You are not in that crew any more.');
    } else {
        $why = match ($do) {
            'open' => heist_open($userid, in_str('job', 16, '', $_POST), $role, in_choice('share', ['city', 'gang', 'none'], 'none', $_POST), in_choice('deal', ['even', 'open'], 'even', $_POST)),
            'join' => heist_join($userid, $crew, $role, in_choice('deal', ['even', 'open'], 'even', $_POST)),
            'ask' => heist_ask($userid, $crew, in_int('who', 0, $_POST)),
            'refuse' => crewask_refuse('heist', $userid, in_int('old', 0, $_POST)),
            'again' => heist_again($userid, in_int('old', 0, $_POST), $asked),
            'quietly' => heist_quietly($userid, $crew, in_str('quiet', 6, '', $_POST)),
            'hire' => heist_hire($userid, $crew, $role),
            'kick' => heist_kick($userid, $crew, $role),
            'buy', 'return' => heist_prepare($userid, $crew, in_str('prep', 12, '', $_POST), $do === 'buy'),
            'share' => heist_share($userid, $crew, in_str('share', 8, '', $_POST)),
            'ready' => heist_ready($userid, $crew, true),
            'wait' => heist_ready($userid, $crew, false),
            'leave' => heist_leave($userid, $crew),
            'start' => heist_start($userid, $crew),
            'choose' => heist_choose($userid, $crew, in_int('phase', 0, $_POST), in_str('way', 12, '', $_POST)),
            'bail' => heist_bail($userid, $crew, in_int('phase', 0, $_POST)),
            'close' => $db->exec('UPDATE `v4_heist_players` SET `report` = 0 WHERE `userid` = ?', [$userid]) >= 0 ? null : '',
            default => 'That is not something you can do here.',
        };
        if ($why !== null) {
            $_SESSION['heist_said'] = play_outcome('info', 'No go', $why);
        } elseif ($do === 'ask') {
            $_SESSION['heist_said'] = play_outcome('info', 'Asked', 'They have been told, and the crew waits for them until ' . heist_when(time() + MCC_HEIST_KEEP) . '. You need not sit here.');
        } elseif ($do === 'again' && $asked !== null) {
            $_SESSION['heist_said'] = play_outcome('info', 'The same crew again', $asked ? 'Asked: ' . e(implode(', ', $asked)) . '. The crew waits for them until ' . heist_when(time() + MCC_HEIST_KEEP) . '.' : 'None of them can be asked just now. Look below for who can.');
        }
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: heist.php' . ($do === 'open' && isset(MCC_HEIST_JOBS[in_str('job', 16, '', $_POST)]) ? '?job=' . in_str('job', 16, '', $_POST) : ''), true, 303);
    exit;
}

/** The faces of a crew, one place after another. $side is what stands at the end of each line; $past, where it is known, how many jobs each has done with this player. */
function heist_crew_html(array $c, int $userid, callable $side, array $past = []): string
{
    $out = "<ol class='h-crew'>";
    foreach ($c['crew'] as $role => $m) {
        $r = MCC_HEIST_ROLES[$role];
        $par = number_format(MCC_HEIST_JOBS[$c['job']]['par']);
        if ($m === null) {
            $face = "<span class='h-face'>" . ui_icon($r['icon'], 26) . '</span>';
            $who = "<b class='quiet'>Nobody yet</b><small>{$r['name']}. Wants {$r['word']}, about {$par}</small>";
        } elseif ($m['userid'] === 0) {
            $face = "<span class='h-face'>" . ui_icon('user', 26) . '</span>';
            $who = "<b>Hired hand</b><small>{$r['name']}. " . heist_signed(MCC_HEIST_HAND_SKILL) . ' points, and ' . MCC_HEIST_HAND_CUT[count($c['crew'])] . '% of the split</small>';
        } else {
            $face = art_face_img($m['userid'], 48);
            $who = "<b><a href='viewuser.php?u={$m['userid']}'>" . e($m['name']) . '</a>' . ($m['userid'] === $c['leader'] ? " <span class='tag'>Leader</span>" : '') . "</b><small>{$r['name']}. " . ucfirst($r['word']) . ' ' . number_format((int)$m['stat']) . ' against ' . $par . ': ' . heist_signed($m['skill']) . ' points</small>'
                . ($c['deal'] === 'open' ? "<small class='h-rec'>" . heist_record($m['fair'], $m['ran']) . '</small>' : '') . (($past[$m['userid']] ?? 0) > 0 ? "<small>You have worked together {$past[$m['userid']]} time" . ($past[$m['userid']] === 1 ? '' : 's') . '</small>' : '');
        }
        $out .= '<li' . ($m !== null && $m['userid'] === $userid ? " class='you'" : '') . ">{$face}<div>{$who}</div><div class='h-side'>" . $side($role, $m) . '</div></li>';
    }
    return $out . '</ol>';
}

function heist_signed(int $n): string
{
    return $n === 0 ? '0' : ($n < 0 ? '&minus;' : '+') . abs($n);
}

/** A roll that worked and still ended the job, because it took the heat to the top. */
function heist_too_hot(array $c, array $l): bool
{
    return $c['state'] === 'busted' && $l['ok'] && $l === $c['log'][count($c['log']) - 1];
}

/** What happened in each phase played so far. */
function heist_log_html(array $c): string
{
    $names = array_map(fn ($m) => $m['name'], heist_players($c));
    $out = '';
    foreach ($c['log'] as $l) {
        $p = MCC_HEIST_JOBS[$c['job']]['phases'][$l['phase']] ?? null;
        $w = $p['ways'][$l['way']] ?? null;
        if ($w === null) {
            continue;
        }
        $out .= "<li class='" . ($l['ok'] && !heist_too_hot($c, $l) ? 'ok' : 'bad') . "'>" . ui_icon($l['ok'] && !heist_too_hot($c, $l) ? 'check' : 'alert', 18) . "<div><b>{$p['name']}</b> " . e($names[$l['by']] ?? 'Somebody') . " chose &ldquo;{$w[0]}&rdquo; at {$l['chance']}%. " . (!$l['ok'] ? 'It went wrong.' : (heist_too_hot($c, $l) ? 'It worked, but the heat was too much.' : 'It worked.')) . '</div><small>'
            . ($l['take'] !== 0 ? ($l['take'] < 0 ? '&minus;' : '+') . money_formatter(abs($l['take'])) : '') . ($l['heat'] > 0 ? ($l['take'] !== 0 ? ', ' : '') . "heat +{$l['heat']}" : '') . '</small></li>';
    }
    return $out === '' ? '' : "<ol class='h-log'>{$out}</ol>";
}

function heist_failed(array $c): array
{
    return array_column(array_filter($c['log'], fn ($l) => !$l['ok'] || heist_too_hot($c, $l)), 'phase');
}

/** The card for the last roll, shown to each member once, whoever made the choice. */
function heist_news(array $c): string
{
    $n = count($c['log']);
    $key = "{$c['id']}:{$n}:{$c['state']}";
    if (($n === 0 && $c['state'] === 'running') || ($_SESSION['heist_seen'] ?? '') === $key) {
        return '';
    }
    $_SESSION['heist_seen'] = $key;
    $l = $c['log'][$n - 1] ?? null;
    $w = $l === null ? ['The job'] : MCC_HEIST_JOBS[$c['job']]['phases'][$l['phase']]['ways'][$l['way']];
    if ($c['state'] !== 'running') {
        return '';                      // the report says it all
    }
    $bag = $l['take'] > 0 ? 'The bag is ' . money_formatter($l['take']) . ' heavier. ' : '';
    return $l['ok'] ? play_outcome('win', "{$w[0]}: it works", $bag . "Heat is at {$c['heat']}.") : play_outcome('lose', "{$w[0]}: it goes wrong", ($bag !== '' ? "You grab what you can. {$bag}" : '') . "Heat is up {$l['heat']}, to {$c['heat']}.");
}

/** The way to call the same people together, or to join whoever has. */
function heist_again_html(array $c, int $userid): string
{
    $others = array_diff_key(heist_players($c), [$userid => 1]);
    if (!$others || $c['ended'] < time() - MCC_HEIST_AGAIN * 86400) {
        return '';
    }
    $have = heist_again_open($c['id']);
    if ($have !== null && heist_player($userid)['heist'] === (int)$have['id']) {
        return "<p class='h-again'><a class='btn' href='heist.php'>To your crew</a></p>";
    }
    $names = e(implode(', ', array_column($others, 'name')));
    return heist_form('again', "<button class='big'>" . ($have === null ? 'Same crew again' : 'Join them again') . '</button><small>' . ($have === null ? "Asks {$names} by name. The crew waits a day, so you can all rest first." : e((string)$have['username']) . ' has called the crew back together.') . '</small>', ['old' => $c['id']], 'h-again');
}

/** How it went: for a member, after the end. */
function heist_report(array $c, int $userid, bool $fresh): void
{
    $job = MCC_HEIST_JOBS[$c['job']];
    $mine = heist_players($c)[$userid];
    $last = $c['log'] ? end($c['log']) : null;
    $gains = ['money' => $mine['paid'], 'exp' => $mine['exp'], 'jail' => $mine['jail'], 'hospital' => $mine['hospital']];
    $card = match ($c['state']) {
        'won' => play_outcome('jackpot', 'You got away with it', 'The crew cleared ' . money_formatter($c['take']) . '. This is yours.', $gains),
        'bailed' => play_outcome('info', 'You walked away', $c['take'] > 0 ? 'Half of it stayed behind. The crew left with ' . money_formatter($c['take']) . '.' : 'Nothing in the bags, and nobody in a cell.', $gains),
        default => play_outcome('lose', 'It went wrong', ($last !== null && $last['phase'] < count($job['phases']) - 1 ? 'Too much heat. The street filled with blue lights before you reached the door.' : 'You did not get clear. The money is in an evidence locker.')
            . ($mine['jail'] + $mine['hospital'] === 0 ? ' You slipped away on foot.' : ''), $gains),
    };
    echo "<div class='h-run'><h3>{$job['name']}</h3>" . ($fresh ? heist_breath($c) . $card : str_replace(' data-outcome=', ' data-was=', $card)) . "<div class='h-two'><div>" . heist_plan($c['job'], $c['state'] === 'won' ? count($job['phases']) : ($last['phase'] ?? 0) + ($c['state'] === 'bailed' ? 1 : 0), heist_failed($c)) . heist_log_html($c) . '</div><div>';
    $places = count($c['crew']);
    $split = heist_split($c['take'], $c['outlay'], $places, count(heist_players($c)));
    echo heist_deeds_html($c, $userid) . '<h4>The split</h4>';
    if ($c['take'] > 0) {
        echo "<dl class='h-sum'><div><dt>The take</dt><dd>" . money_formatter($c['take']) . '</dd></div>'
            . ($split['back'] > 0 ? '<div><dt>Costs back to the leader</dt><dd>' . money_formatter($split['back']) . '</dd></div>' : '')
            . ($split['hands'] > 0 ? '<div><dt>Hired hands</dt><dd>' . money_formatter($split['hands']) . '</dd></div>' : '')
            . '<div><dt>' . (heist_deal_on($c) && $c['state'] === 'won' ? 'An even share, had everybody shared' : 'Each player, before bonuses') . '</dt><dd>' . money_formatter($split['each']) . '</dd></div></dl>';
    } elseif ($c['outlay'] > 0) {
        echo '<p class="quiet">Nothing to share. The ' . money_formatter($c['outlay']) . ' spent on the job is gone too.</p>';
    } else {
        echo '<p class="quiet">Nothing to share.</p>';
    }
    echo heist_crew_html($c, $userid, fn ($role, $m) => $m['userid'] === 0 ? '' : ($m['jail'] > 0 ? "<span class='tag bad'>Jail, {$m['jail']} min</span>" : ($m['hospital'] > 0 ? "<span class='tag bad'>Hospital, {$m['hospital']} min</span>" : ($m['paid'] > 0 ? '<b class="h-money">' . money_formatter($m['paid']) . '</b>' : '<span class="tag">Got clear</span>'))));
    echo heist_again_html($c, $userid) . heist_form('close', '<button class="ghost">Back to the board</button>') . '</div></div></div>';
}

$view = in_int('view', 0, $_GET);
if ($view > 0) {
    $c = heist_load($view);
    if ($c === null || !isset(heist_players($c)[$userid]) || $c['ended'] === 0) {
        page_stop('Not your story', 'You were not on that job, or it is not over.', 'vault', 'heist.php', 'Back to heists');
    }
    heist_report($c, $userid, false);
    $h->endpage();
    exit;
}

$said = (string)($_SESSION['heist_said'] ?? '');
unset($_SESSION['heist_said']);
$c = heist_load($me['heist']);

if ($c === null && $me['report'] > 0 && ($r = heist_load($me['report'])) !== null) {
    $fresh = ($_SESSION['heist_seen'] ?? '') !== "{$r['id']}:" . count($r['log']) . ":{$r['state']}";
    heist_news($r);
    echo $said;
    $fresh ? best_tell($userid, 'heist') : null;
    heist_report($r, $userid, $fresh);
    $h->endpage();
    exit;
}

if ($c !== null && $c['state'] === 'running') {
    // ---- on the job
    $job = MCC_HEIST_JOBS[$c['job']];
    $n = $c['phase'];
    $phase = $job['phases'][$n];
    $last = $n === count($job['phases']) - 1;
    $players = heist_players($c);
    $may = heist_deciders($c);
    $mine = in_array($userid, $may, true);
    $lead = $c['crew'][$phase['role']];
    $age = time() - heist_since($c);
    $quiet = heist_quiet_left($c);
    $mine = $mine && $quiet === 0;
    $bonus = heist_bonus($c, $n);
    $mood = $c['heat'] < 25 ? 'Nobody has noticed' : ($c['heat'] < 50 ? 'Somebody made a call' : ($c['heat'] < 75 ? 'Sirens, some way off' : 'They are outside'));
    $news = heist_news($c);
    echo "<div class='h-run' data-heist-live='{$c['id']}:{$c['rev']}'><h3>{$job['name']}</h3>" . ($news === '' ? '' : heist_breath($c)) . $said . $news
        . "<div class='h-stage'>" . heist_plan($c['job'], $n, heist_failed($c)) . "<div class='h-gauges'><div class='h-heat' style='--v:{$c['heat']}%'><span>Heat <b>{$c['heat']}</b></span><i role='img' aria-label='Heat {$c['heat']} of 100'></i><small>{$mood}</small></div>"
        . "<div class='h-take'><span>In the bags</span><b>" . money_formatter($c['take']) . "</b></div></div></div><div class='h-two'><div>" . ($quiet > 0 ? heist_quiet_html($c, $userid, 'heist_form') : '') . '<h4>' . ($n + 1) . ". {$phase['name']}</h4>";
    $role = MCC_HEIST_ROLES[$phase['role']]['name'];
    $wait = $age < MCC_HEIST_WAIT ? MCC_HEIST_WAIT - $age : MCC_HEIST_WAIT_ALL - $age;
    $name = fn (int $id): string => e($players[$id]['name'] ?? 'Somebody');
    if ($quiet > 0) {
        echo "<p class='h-call'>The door waits until everybody has made up their mind. Then " . ($may === [$userid] ? 'you choose' : $name($may[0]) . ' chooses') . ' one of these.</p>';
    } elseif ($mine) {
        echo "<p class='h-call'>" . ($lead['userid'] === $userid ? "{$role} leads here. That is you." : ($lead['userid'] === 0 ? 'A hired hand does this part, so you make the call.' : $name($lead['userid']) . ' leads here but has not chosen. You can.')) . '</p>';
    } else {
        echo "<p class='h-call'><b>" . $name($may[0]) . '</b> is making the call.' . ($wait > 0 ? ' If they do not, it passes on in ' . heist_clock($wait, true) . '.' : '') . '</p>';
    }
    $ways = '';
    foreach ($phase['ways'] as $key => $w) {
        $chance = heist_odds($c, $n, $key);
        if ($last) {
            $means = ($w[5] < 100 ? "You keep {$w[5]}%: " . money_formatter(intdiv($c['take'] * $w[5], 100)) : 'You keep all of it') . '. If it fails you lose the lot, and somebody is caught.';
        } else {
            $pot = heist_stake($c['job']) * $phase['part'] / 100;
            $means = 'Works: ' . money_formatter((int)floor($pot * $w[5] / 100)) . ", heat +{$w[3]}" . ($c['heat'] + $w[3] >= 100 ? ', and that ends the job' : '') . '. Fails: ' . money_formatter((int)floor($pot * MCC_HEIST_FAIL_KEEP / 100)) . ", heat +{$w[4]}" . ($c['heat'] + $w[4] >= 100 ? ', and that ends the job.' : '.');
        }
        $inner = "<span class='h-odds'>{$chance}%</span><span class='h-way'><b>{$w[0]}</b><span>{$w[1]}</span><small>{$means}</small></span>";
        $ways .= $mine ? "<button name='way' value='{$key}' id='way-{$key}'>{$inner}</button>" : "<div class='h-shut'>{$inner}</div>";
    }
    echo $mine ? heist_form('choose', $ways, ['crew' => $c['id'], 'phase' => $n], 'h-ways') : "<div class='h-ways'>{$ways}</div>";
    $prep = heist_prep_points($c['job'], $n, $c['prep']);
    $why = [$lead['skill'] === 0 ? '' : ($lead['userid'] === 0 ? 'hired hand ' : MCC_HEIST_ROLES[$phase['role']]['word'] . ' ') . heist_signed($lead['skill']), $prep > 0 ? "preparation +{$prep}" : '', $bonus > 0 ? "bonuses +{$bonus}" : '', $c['heat'] > 0 ? 'heat ' . heist_signed(-heist_heat_points($c['job'], $n, array_key_first($phase['ways']), $c['heat'])) . ($last ? ' or so' : '') : ''];
    echo "<p class='quiet h-why'>Already counted in those chances: " . (implode(', ', array_filter($why)) ?: 'nothing for or against you') . '.</p>';
    if (heist_can_bail($c, $userid)) {
        echo heist_form('bail', "<button class='ghost'>Walk away with " . money_formatter(intdiv($c['take'] * MCC_HEIST_BAIL_KEEP, 100)) . '</button><small>Half of what is in the bags, for the whole crew. No roll.</small>', ['crew' => $c['id'], 'phase' => $n], 'h-bail');
    }
    echo '</div><div>' . heist_crew_html($c, $userid, fn ($role, $m) => $quiet > 0 && $m['userid'] > 0 ? ($m['quiet'] !== '' ? "<span class='tag good'>Has decided</span>" : "<span class='tag'>Thinking</span>") : ($role === $phase['role'] ? "<span class='tag gold'>On now</span>" : ($m['userid'] > 0 && !$m['free'] ? "<span class='tag bad'>Locked up</span>" : ''))) . heist_log_html($c) . '</div></div></div>';
    $h->endpage();
    exit;
}

if ($c !== null) {
    // ---- the lobby
    $job = MCC_HEIST_JOBS[$c['job']];
    $leads = $c['leader'] === $userid;
    $players = heist_players($c);
    $ready = $players[$userid]['ready'] === 1;
    $all = count(array_filter($c['crew'], fn ($m) => $m !== null && $m['ready'] === 1)) === count($c['crew']);
    $hid = ['crew' => $c['id']];
    $where = ['city' => 'Open to anyone in ' . e(city_name($c['city'])), 'gang' => 'Open to the gang', 'none' => 'Closed to strangers'];
    $past = heist_together($userid, array_keys($players));
    $waits = $c['life'] > MCC_HEIST_LOBBY_LIFE;
    echo "<div data-heist-live='{$c['id']}:{$c['rev']}'><h3>{$job['name']}</h3><p class='lede'>{$job['text']}</p>{$said}" . heist_asked_html(heist_asked($userid), false, 'heist_form') . "<div class='h-two h-lobby'><div>" . heist_plan($c['job'])
        . '<div class="h-stand"><h4>The odds as you stand</h4><ol class="h-phases">';
    foreach ($job['phases'] as $i => $p) {
        $odds = array_map(fn ($k) => heist_odds($c, $i, $k), array_keys($p['ways']));
        $plus = heist_prep_points($c['job'], $i, $c['prep']);
        echo "<li><b>{$p['name']}</b><small>" . MCC_HEIST_ROLES[$p['role']]['name'] . ($p['part'] > 0 ? ', up to ' . money_formatter(intdiv(heist_stake($c['job']) * $p['part'] * max(array_column($p['ways'], 5)), 10000)) : ', the getaway') . ($plus > 0 ? ", preparation +{$plus}" : '') . '</small><span>' . min($odds) . '&ndash;' . max($odds) . '%</span></li>';
    }
    echo '</ol><p class="quiet">Before any heat. The louder the job goes, the lower these fall, the getaway most of all.</p></div></div><div>';
    echo "<div class='h-row'><h4>The crew</h4><span class='quiet'>{$where[$c['share']]}</span></div>" . ($c['deal'] === 'open' ? heist_warning() : '');
    echo heist_crew_html($c, $userid, function ($role, $m) use ($c, $job, $leads, $userid, $hid) {
        if ($m === null) {
            return $leads ? heist_form('hire', "<button class='ghost'>Hire, " . money_formatter($job['fee']) . '</button>', $hid + ['role' => $role]) : "<span class='tag'>Empty</span>";
        }
        $state = $m['userid'] > 0 && !$m['free'] ? "<span class='tag bad'>" . ($m['in_jail'] > 0 ? 'In jail' : 'In hospital') . '</span>' : ($m['ready'] ? "<span class='tag good'>Ready</span>" : "<span class='tag'>Not ready</span>");
        if ($m['free_at'] > time()) {
            $state = "<span class='tag'>Resting " . heist_clock($m['free_at'] - time()) . '</span>';
        }
        return $state . ($leads && $m['userid'] !== $userid ? heist_form('kick', "<button class='ghost' aria-label='Send " . e($m['name']) . ' (' . MCC_HEIST_ROLES[$role]['name'] . ") away'>" . ($m['userid'] === 0 ? 'Send back' : 'Drop') . '</button>', $hid + ['role' => $role]) : '');
    }, $past);
    if ($leads && in_array(null, $c['crew'], true)) {
        echo '<h4>Ask somebody by name</h4>' . crewask_html(array_diff_key(heist_company($c), $players), $c['deal'] === 'open', fn (string $do, string $inner, array $x, string $class): string => heist_form($do, $inner, $hid, $class));
    }
    if ($leads) {
        $opts = '';
        foreach (['city' => 'Anyone in the city', 'gang' => 'My gang', 'none' => 'Nobody'] as $k => $t) {
            $opts .= $k === 'gang' && (int)$ir['gang'] === 0 ? '' : "<option value='{$k}'" . ($c['share'] === $k ? ' selected' : '') . ">{$t}</option>";
        }
        echo heist_form('share', "<label for='h-share'>Who can join</label><select name='share' id='h-share'>{$opts}</select><button class='ghost'>Change</button>", $hid, 'h-line');
    }
    echo '<h4>Preparation</h4><ul class="h-prep">';
    foreach (MCC_HEIST_PREP as $key => $p) {
        $has = in_array($key, $c['prep'], true);
        $price = money_formatter(heist_prep_price($c['job'], $key));
        $on = ['first' => $job['phases'][0]['name'], 'last' => end($job['phases'])['name'], 'middle' => implode(' and ', array_map(fn ($x) => lcfirst($x['name']), array_slice($job['phases'], 1, -1)))][$p['where']];
        echo '<li' . ($has ? " class='has'" : '') . '>' . ui_icon($has ? 'check' : $p['icon'], 22) . "<div><b>{$p['name']}</b><small>{$p['text']} +{$p['points']} points on: " . lcfirst($on) . '.</small></div>'
            . ($leads ? heist_form($has ? 'return' : 'buy', "<button class='ghost'>" . ($has ? 'Hand back' : $price) . '</button>', $hid + ['prep' => $key]) : "<span class='tag" . ($has ? " good'>Bought" : "'>{$price}") . '</span>') . '</li>';
    }
    echo '</ul>' . ($c['outlay'] > 0 ? '<p class="quiet">' . ($leads ? 'You have' : 'The leader has') . ' put in ' . money_formatter($c['outlay']) . '. It comes off the top if the job pays, and is lost if it fails.</p>' : '');
    $hands = count(array_filter($c['crew'], fn ($m) => $m !== null && $m['userid'] === 0));
    echo $waits ? "<p class='h-rest'>" . ui_icon('clock', 20) . '<span>This crew has asked somebody, so it waits until ' . heist_when($c['touched'] + $c['life']) . '. Go and do something else. You will be told when anything changes. &ldquo;Ready&rdquo; holds for ' . intdiv(MCC_HEIST_READY, 60) . ' minutes.</span></p>' : '';
    echo "<div class='h-go'><p>Starting takes <b>{$job['brave']} brave</b> from each player. Then you lie low for " . intdiv(MCC_HEIST_COOLDOWN, 3600) . ' hours, however it goes.</p>';
    if ($leads) {
        echo heist_form('start', "<button class='big'" . ($all ? '' : ' disabled') . '>Start the job</button>', $hid) . ($all ? '' : "<p class='quiet'>" . (in_array(null, $c['crew'], true) ? 'Fill every place first.' : 'Somebody is not ready.') . '</p>');
    } else {
        echo heist_form($ready ? 'wait' : 'ready', $ready ? "<button class='ghost big'>Not ready after all</button>" : "<button class='big'>I am ready</button>", $hid) . ($ready ? "<p class='quiet'>Waiting for " . e($players[$c['leader']]['name']) . ' to start.</p>' : '');
    }
    echo heist_form('leave', "<button class='ghost'>" . (count($players) === 1 ? 'Call it off' : 'Leave the crew') . '</button>', $hid) . '<p class="quiet">' . (count($players) === 1 ? 'You get back everything you have put in.' : ($leads ? 'You get your money back, and somebody else leads.' : '')) . '</p></div></div></div></div>';
    $h->endpage();
    exit;
}

// ---- the board
page_needs_freedom();
$level = (int)$ir['level'];
$pick = in_str('job', 16, '', $_GET);
if (!isset(MCC_HEIST_JOBS[$pick])) {
    foreach (MCC_HEIST_JOBS as $key => $j) {
        $pick = $j['level'] <= $level || $pick === '' ? $key : $pick;
    }
}
$job = MCC_HEIST_JOBS[$pick];
$resting = $me['free_at'] - time();
$bar = heist_open_bar($userid);
$history = heist_history($userid);
echo "<h3>Heists</h3><p class='lede'>Big money, a few hours' planning, and people you have to trust. Take a crew, or hire one. For the famous places, and days of planning, see <a href='score.php'>Big Scores</a>.</p>{$said}" . heist_asked_html(heist_asked($userid), true, 'heist_form') . heist_buried_html($userid);
if ($resting > 0) {
    echo "<p class='h-rest'>" . ui_icon('clock', 20) . '<span>You are lying low for another ' . heist_clock($resting, true) . '. Look the next one over while you wait.</span></p>';
}
echo "<div class='h-board'><section class='h-file' id='file'>" . heist_plan($pick) . "<div class='h-file-in'><h4>{$job['name']}</h4><p>{$job['text']}</p><dl class='facts'><div><dt>In the safe, about</dt><dd>" . money_formatter(heist_stake($pick)) . "</dd></div><div><dt>Brave, each</dt><dd>{$job['brave']}</dd></div><div><dt>Places</dt><dd>" . count($job['phases']) . "</dd></div><div><dt>If caught</dt><dd>{$job['jail']} min</dd></div></dl>";
$roles = '';
foreach ($job['phases'] as $i => $p) {
    $r = MCC_HEIST_ROLES[$p['role']];
    $points = heist_skill((float)$ir[$r['stat']], $job['par']);
    $best = !isset($top) || $points > $top ? $p['role'] : $best;
    $top = max($top ?? -99, $points);
    $roles .= "<label><input type='radio' name='role' value='{$p['role']}' id='role-{$p['role']}' required{CHECK-{$p['role']}} /><span>" . ui_icon($r['icon'], 22) . "<b>{$r['name']}</b><small>" . ($i + 1) . ". {$p['name']}</small><small>Your {$r['word']}: " . heist_signed($points) . ' points</small></span></label>';
}
$roles = preg_replace('/\{CHECK-\w+\}/', '', str_replace('{CHECK-' . $best . '}', ' checked', $roles));
if ($level < $job['level']) {
    echo "<p class='h-rest'>" . ui_icon('lock', 20) . "Nobody will take you on this before level {$job['level']}.</p>";
} elseif ($resting <= 0) {
    echo heist_form('open', "<fieldset class='h-roles'><legend>Your part in it</legend>{$roles}</fieldset><fieldset class='h-deal'><legend>How it is shared</legend><label><input type='radio' name='deal' value='even' checked /><span><b>Evenly</b><small>As always. Nobody can take more.</small></span></label>"
        . "<label><input type='radio' name='deal' value='open'" . ($bar === null ? '' : ' disabled') . ' /><span><b>No promises</b><small>' . ($bar === null ? 'At the last door anybody may run with the bags. Whoever joins is told so.' : 'From level ' . MCC_HEIST_OPEN_LEVEL . ', with a week in the city behind you.') . '</small></span></label></fieldset>'
        . ($bar === null ? "<details class='h-means'><summary>What no promises means</summary>" . heist_terms() . '</details>' : '') . "<div class='h-line'><label for='h-open'>Who can join</label><select name='share' id='h-open'><option value='city'>Anyone in " . e(city_name((int)$ir['location'])) . '</option>'
        . ((int)$ir['gang'] > 0 ? "<option value='gang'>My gang</option>" : '') . "<option value='none'>Nobody, unless I ask them or hire them</option></select><button class='big'>Open a crew</button></div><small>You can ask people by name once it is open.</small>", ['job' => $pick]);
} else {
    echo "<p class='quiet'>It takes " . implode(', ', array_map(fn ($r) => 'a ' . strtolower(MCC_HEIST_ROLES[$r]['name']), heist_places($pick))) . '.</p>';
}
echo "</div></section><nav class='h-jobs' aria-label='Jobs'>";
foreach (MCC_HEIST_JOBS as $key => $j) {
    echo "<a href='heist.php?job={$key}'" . ($key === $pick ? " class='on' aria-current='true'" : '') . "><b>{$j['name']}</b><span>" . money_formatter(heist_stake($key)) . '</span><small>' . ($j['level'] > $level ? ui_icon('lock', 14) . ' ' : '') . "Level {$j['level']}, " . count($j['phases']) . ' places</small></a>';
}
echo '</nav></div><h4>Crews looking for hands</h4>';
$open = heist_open_crews($userid, (int)$ir['location'], (int)$ir['gang'], $level);
if (!$open) {
    echo "<p class='quiet'>Nobody is asking today. Open a crew yourself and they will see it.</p>";
} else {
    echo "<ul class='h-open'>";
    foreach ($open as $o) {
        $j = MCC_HEIST_JOBS[$o['job']];
        $opts = implode('', array_map(fn ($r) => "<button name='role' value='{$r}'" . ($resting > 0 ? ' disabled' : '') . " class='ghost'>" . ui_icon(MCC_HEIST_ROLES[$r]['icon'], 18) . ($o['deal'] === 'open' ? 'No promises: ' : 'Join as ') . strtolower(MCC_HEIST_ROLES[$r]['name']) . '</button>', $o['free']));
        echo '<li>' . art_face_img((int)$o['leader'], 48) . "<div><b>{$j['name']}</b><small>Led by <a href='viewuser.php?u={$o['leader']}'>" . e($o['username']) . "</a>, level {$o['level']}. Stake " . money_formatter(heist_stake($o['job'])) . ($o['share'] === 'gang' ? '. Your gang only' : '') . ($o['deal'] === 'open' ? '. ' . heist_record((int)$o['fair'], (int)$o['ran']) : '') . '</small></div>' . ($o['deal'] === 'open' ? heist_warning() : '')
            . ($o['can'] && ($o['deal'] === 'even' || $bar === null) ? heist_form('join', $opts, ['crew' => $o['id'], 'deal' => $o['deal']]) : "<span class='tag'>From level " . max($j['level'], $o['deal'] === 'open' ? MCC_HEIST_OPEN_LEVEL : 1) . '</span>') . '</li>';
    }
    echo '</ul>';
}
if ($history) {
    echo "<h4>Your record</h4><dl class='facts'><div><dt>Pulled off</dt><dd>" . number_format(progress_get($userid, 'heists')) . '</dd></div><div><dt>Best cut</dt><dd>' . money_formatter($me['best']) . '</dd></div><div><dt>Made from heists</dt><dd>' . money_formatter(progress_get($userid, 'heist_money')) . "</dd></div></dl><ul class='h-past'>";
    foreach ($history as $r) {
        $end = ['won' => ['good', 'Got away'], 'bailed' => ['', 'Walked away'], 'busted' => ['bad', 'Blown']][$r['state']];
        echo "<li><a href='heist.php?view={$r['id']}'>" . (MCC_HEIST_JOBS[$r['job']]['name'] ?? 'An old job') . "</a><span class='tag {$end[0]}'>{$end[1]}</span><small>" . date('j M, H:i', (int)$r['ended']) . '</small><b>' . ((int)$r['paid'] > 0 ? money_formatter((int)$r['paid']) : ((int)$r['jail'] > 0 ? "{$r['jail']} min in jail" : ((int)$r['hospital'] > 0 ? "{$r['hospital']} min in hospital" : 'Nothing'))) . '</b></li>';
    }
    echo '</ul>';
}
$h->endpage();
