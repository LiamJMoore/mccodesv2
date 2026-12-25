<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: every gang in the city and how its door stands (engine/mods/Crewlist.php has the rules, CrewlistView.php the drawing).
 *   gangcentral.php                the doors: ?who=players|residents &taking=1 &fit=1 &size= &sort= &p=
 *   gangcentral.php?view=letters   for somebody with no gang: applications, invitations, and their name on the list of people looking
 *   gangcentral.php?view=desk      for somebody who takes people in: the card, and that list
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const CREW_FRONTS = 4;                    // residents' gangs shown in full; the rest are a line each
$said = '';
$do = in_str('do', 10, '', $_GET);
$view = in_choice('view', ['letters', 'desk'], '', $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($do, ['walk', 'unask', 'reply', 'look', 'unlook', 'card', 'bid', 'unbid'], true)) {
    $gang = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$userid], 0);
    $no = fn (array $r): string => play_outcome('info', 'No deal', e($r['why']));
    if (!verify_csrf_code("crew_{$do}", in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'walk') {
        $r = crew_walk($userid, in_int('gang', 0, $_POST));
        $said = $r['ok'] ? play_outcome('win', 'You are in', '<b>' . e($r['name']) . "</b> found you a chair. <a href='yourgang.php'>Go in</a>") : $no($r);
    } elseif ($do === 'unask') {
        $r = crew_unask($userid, in_int('app', 0, $_POST));
        $said = $r['ok'] ? play_outcome('info', 'Taken back', 'They have nothing of yours to read. You can ask them again in ' . MCC_CREW_AGAIN['back'] . ' day.') : $no($r);
    } elseif ($do === 'reply') {
        $yes = in_choice('say', ['yes', 'no'], 'no', $_POST) === 'yes';
        $r = crew_reply($userid, in_int('letter', 0, $_POST), $yes);
        $said = !$r['ok'] ? $no($r) : ($yes ? play_outcome('win', 'You are in', '<b>' . e($r['name']) . "</b> kept a chair for you. <a href='yourgang.php'>Go in</a>") : play_outcome('info', 'No, thank you', '<b>' . e($r['name']) . '</b> will hear it from us.'));
    } elseif ($do === 'look') {
        $r = crew_look($userid, in_str('after', 8, 'any', $_POST), in_str('hours', 6, '', $_POST), in_str('lang', 4, '', $_POST));
        $said = $r['ok'] ? play_outcome('info', 'Your name is up', 'Gangs can ask you in for the next ' . MCC_CREW_LOOK_DAYS . ' days.') : $no($r);
    } elseif ($do === 'unlook') {
        $said = crew_unlook($userid) ? play_outcome('info', 'Your name is down', 'Nobody will ask.') : play_outcome('info', 'Not up', 'Your name is not on the list.');
    } elseif ($do === 'card') {
        $said = crew_do_card($gang, $userid);
    } elseif ($do === 'bid') {
        $r = crew_bid($gang, $userid, in_int('who', 0, $_POST));
        $said = $r['ok'] ? play_outcome('info', 'Asked', '<b>' . e($r['name']) . '</b> has ' . MCC_CREW_BID_DAYS . ' days to answer.') : $no($r);
    } else {
        $r = crew_unbid($gang, $userid, in_int('letter', 0, $_POST));
        $said = $r['ok'] ? play_outcome('info', 'Taken back', '<b>' . e($r['name']) . '</b> is not asked any more.') : $no($r);
    }
    $ir['gang'] = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$userid], 0);
}
$mine = (int)$ir['gang'];
$gang = $mine > 0 ? gang_get($mine) : null;
$powers = $gang === null ? null : gang_powers($gang, $userid);
$desk = $powers !== null && gang_can($powers, 'invite');
$letters = $gang === null ? crew_letters($userid) : null;
if (($view === 'desk' && !$desk) || ($view === 'letters' && $letters === null)) {
    $view = '';
}
$waiting = $desk ? (int)$gang['asking'] : ($letters === null ? 0 : count($letters['bids']));
$tab = fn (string $to, string $name, int $n = 0): string => "<a href='gangcentral.php" . ($to !== '' ? "?view={$to}" : '') . "'" . ($to === $view ? " class='on' aria-current='page'" : '') . ">{$name}" . ($n > 0 ? " <span class='tag gold'>{$n}</span>" : '') . '</a>';
echo "<div class='crews'><h3>Gangs</h3>{$said}";
if ($desk || $letters !== null) {
    echo "<nav class='tabs' aria-label='Gangs'>" . $tab('', 'The doors') . ($desk ? $tab('desk', 'Taking people in', $waiting) : $tab('letters', 'Your letters', $waiting)) . '</nav>';
}
$me = ['userid' => $userid, 'level' => (int)$ir['level'], 'gang' => $mine, 'powers' => $powers, 'apps' => array_column($letters['asks'] ?? [], null, 'appGANG'), 'bids' => array_column($letters['bids'] ?? [], null, 'gangID'), 'left' => [], 'walked' => 0];

if ($view === 'letters') {
    echo "<div class='letters'><div>" . crew_letters_view($letters) . '</div>' . crew_look_view($letters['look'], $ir) . '</div></div>';
    $h->endpage();
    exit;
}
if ($view === 'desk') {
    [$rows] = crew_gangs(['id' => $mine], $me['level']);
    $lookers = crew_lookers($userid, $mine, (int)$gang['want_level']);
    $bids = crew_bids($mine);
    people_prime([...array_column($lookers, 'userid'), ...array_column($bids, 'userid'), (int)$gang['gangPRESIDENT']]);
    echo crew_defs() . crew_desk_view($gang, $rows[0], crew_known($rows)[$mine], $lookers, $bids) . '</div>';
    $h->endpage();
    exit;
}

$who = folk_asked('who', 'all');
$or = $letters !== null ? 'near' : 'respect';
$f = ['taking' => in_int('taking', 0, $_GET) === 1, 'fit' => in_int('fit', 0, $_GET) === 1, 'size' => in_choice('size', array_keys(MCC_CREW_SIZES), '', $_GET), 'sort' => in_choice('sort', array_keys(MCC_CREW_SORTS), $or, $_GET)];
[$rows, $all, $page, $many] = crew_gangs($f + ['npc' => $who === 'residents', 'real' => $who === 'players', 'me' => $letters !== null ? $userid : 0], $me['level'], in_int('p', 1, $_GET));
$keep = array_filter(['taking' => (int)$f['taking'], 'fit' => (int)$f['fit'], 'size' => $f['size'], 'sort' => $f['sort'] === $or ? '' : $f['sort']]);
$sifted = $keep !== [];
if ($letters !== null) {
    $me['left'] = array_filter(array_column($rows, 'left_at', 'gangID'));
    $me['walked'] = $letters['walked'];
}
// the players' gangs in full, and the residents' that would have this reader; the others are a line each, unless they were asked for
$real = array_filter($rows, fn (array $g): bool => $g['charter'] === null);
$fronts = $npc = array_diff_key($rows, $real);
$lines = [];
if ($who === 'all' && !$sifted) {
    $fronts = array_slice(array_filter($npc, fn (array $g): bool => (int)$g['gangID'] === $mine || $letters !== null && crew_closed($g, $me['level']) === ''), 0, CREW_FRONTS, true);
    $lines = array_diff_key($npc, $fronts);
}
people_prime(array_column($real + $fronts, 'gangPRESIDENT'));
$known = crew_known($real + $fronts);
echo '<p class="lede">' . ($letters !== null ? ($letters['bids'] ? "<a href='gangcentral.php?view=letters'>Somebody wants you</a>. Read their letter before you knock on anything." : 'Nobody lasts long alone. Read what is on the door, then knock.') : 'Who else is in town, and how their doors stand.') . '</p>';
$box = fn (string $k, string $name): string => "<label class='chip'><input type='checkbox' name='{$k}' value='1'" . ($f[$k] ? ' checked' : '') . " /><span>{$name}</span></label>";
$to = fn (array $more): string => 'gangcentral.php' . (($q = http_build_query($more)) !== '' ? '?' . $q : '');
echo folk_tabs($who, fn (string $k): string => e($to($keep + ($k === 'all' ? [] : ['who' => $k]))), $many) . "<details class='crew-sift'" . ($sifted ? ' open' : '') . "><summary>Narrow it down</summary><form class='crew-find' action='gangcentral.php' method='get'>" . ($who === 'all' ? '' : "<input type='hidden' name='who' value='{$who}' />") . $box('taking', 'Taking people now') . $box('fit', 'I qualify') . "<div><label for='cf-size'>Size</label><select id='cf-size' name='size'><option value=''>Any size</option>" . crew_options(MCC_CREW_SIZES, $f['size']) . "</select></div><div><label for='cf-sort'>First</label><select id='cf-sort' name='sort'>" . crew_options(MCC_CREW_SORTS, $f['sort']) . "</select></div><button class='ghost'>Show</button></form></details>" . crew_defs();
if (!$rows) {
    echo $sifted ? "<p class='crew-nil'><b>No door like that.</b> <a href='gangcentral.php'>Show them all</a>" . ($letters !== null ? ", or <a href='gangcentral.php?view=letters'>put your own name up</a> and let them come to you.</p>" : '.</p>')
        : ($who === 'players' && $many['residents'] > 0 ? "<p class='crew-nil'><b>No player has a gang yet.</b> The first one gets its pick of the corners.</p>" : "<p class='crew-nil'><b>The street is empty.</b> No gang has a door in this city yet. The first one gets its pick of the corners.</p>");
}
$keep += $who === 'all' ? [] : ['who' => $who];
$front = fn (array $g): string => crew_front($g, $known[(int)$g['gangID']], crew_action($g, $me, http_build_query($keep + ($page > 1 ? ['p' => $page] : []))), (int)$g['gangID'] === $mine ? " <span class='tag gold'>Yours</span>" : '');
$both = $real && $npc;
if ($real) {
    echo ($both ? "<h4 class='crew-by'>Run by players</h4>" : '') . "<div class='street'>" . implode('', array_map($front, $real)) . ($npc || $letters === null ? '' : crew_lot((int)$ir['money'])) . '</div>';
}
if ($npc) {
    echo ($both || $who === 'all' ? "<h4 class='crew-by'>Run by residents</h4>" . ($letters !== null ? "<p class='quiet crew-why'>Played by the computer. One of them gets up when a player wants a chair.</p>" : '') : '') . ($fronts ? "<div class='street'>" . implode('', array_map($front, $fronts)) . ($lines || $letters === null ? '' : crew_lot((int)$ir['money'])) . '</div>' : '')
        . ($lines ? ($fronts ? "<h4 class='crew-by'>The other residents&rsquo; gangs</h4>" : '') . crew_lines($lines, $me['level'], $letters !== null) : '');
}
echo ($letters !== null && ($npc ? $lines || !$fronts : !$real) ? "<div class='street'>" . crew_lot((int)$ir['money']) . '</div>' : '') . talk_pager($page, max(1, (int)ceil($all / MCC_CREW_PAGE)), fn (int $n): string => $to($keep + ['p' => $n])) . '</div>';
$h->endpage();
