<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: your gang. What the gang can do is in engine/mods/Gang.php; this page shows it and takes the orders.
 *
 * The addresses are the ones v2 used (?action=members, ?action=staff&act2=vault), so old links still open the right
 * room, and each form posts to the address v2's form did.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');

/** Every order: its key (action, or act2 in the staff room) => [address, token id, who may give it, what carries it out]. */
const YG_ORDERS = [
    'donate2' => ['action=donate2', 'yourgang_donate', 'member', 'yg_do_donate'],
    'leave' => ['action=leave', 'yourgang_leave', 'member', 'yg_do_leave'],
    'kick' => ['action=kick', 'yourgang_kickuser', 'staff', 'yg_do_kick'],
    'apps' => ['action=staff&act2=apps', 'yourgang_staff_apps', 'staff', 'yg_do_apps'],
    'vault' => ['action=staff&act2=vault', 'yourgang_staff_vault', 'staff', 'yg_do_pay'],
    'masspayment' => ['action=staff&act2=masspayment', 'yourgang_staff_masspayment', 'staff', 'yg_do_pay_all'],
    'upgrade' => ['action=staff&act2=upgrade', 'yourgang_staff_capacity', 'staff', 'yg_do_room'],
    'vicepres' => ['action=staff&act2=vicepres', 'gang_staff_vicepres', 'staff', 'yg_do_vice'],
    'crimes' => ['action=staff&act2=crimes', 'yourgang_staff_orgcrimes', 'staff', 'yg_do_job'],
    'pres' => ['action=staff&act2=pres', 'yourgang_staff_president', 'president', 'yg_do_president'],
    'declare' => ['action=staff&act2=declare', 'yourgang_staff_declare', 'president', 'yg_do_declare'],
    'surrender' => ['action=staff&act2=surrender', 'yourgang_staff_surrender', 'president', 'yg_do_surrender'],
    'viewsurrenders' => ['action=staff&act2=viewsurrenders', 'yourgang_staff_acceptsurrender', 'president', 'yg_do_answer'],
    'massmailer' => ['action=staff&act2=massmailer', 'yourgang_staff_massmailer', 'president', 'yg_do_letter'],
    'desc' => ['action=staff&act2=desc', 'yourgang_staff_desc', 'president', 'yg_do_desc'],
    'ament' => ['action=staff&act2=ament', 'yourgang_staff_ament', 'president', 'yg_do_ament'],
    'name' => ['action=staff&act2=name', 'yourgang_staff_name', 'president', 'yg_do_name'],
    'tag' => ['action=staff&act2=tag', 'yourgang_staff_tag', 'president', 'yg_do_tag'],
    'disband' => ['action=staff&act2=disband', 'yourgang_staff_disband', 'president', 'yg_do_disband'],
];
/** Which room each address opens. */
const YG_ROOMS = ['summary' => 'home', 'members' => 'members', 'kick' => 'members', 'leave' => 'members', 'apps' => 'members', 'donate' => 'vault', 'donate2' => 'vault', 'vault' => 'vault', 'masspayment' => 'vault', 'upgrade' => 'vault',
    'warview' => 'war', 'declare' => 'war', 'surrender' => 'war', 'viewsurrenders' => 'war', 'crimes' => 'jobs', 'log' => 'log', 'atklogs' => 'log',
    'staff' => 'run', 'idx' => 'run', 'vicepres' => 'run', 'pres' => 'run', 'massmailer' => 'run', 'desc' => 'run', 'ament' => 'run', 'name' => 'run', 'tag' => 'run', 'disband' => 'run'];

$gang = gang_get((int)$ir['gang']);
if ($gang === null) {
    yg_none();
}
$key = in_str('action', 32, '', $_GET);
if ($key === 'staff') {
    $key = in_str('act2', 32, 'idx', $_GET);
    $key = in_array($key, ['summary', 'members', 'kick', 'leave', 'donate', 'donate2', 'warview', 'log', 'atklogs', 'staff'], true) ? 'idx' : $key;
}
if ($key === 'forums') {
    $forum = gang_forum($gang);
    ob_end_clean();
    header("Location: forums.php?viewforum={$forum}");
    exit;
}

$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset(YG_ORDERS[$key])) {
    [, $token, $need, $do] = YG_ORDERS[$key];
    if (!gang_may(gang_role($gang, $userid), $need)) {
        $said = play_outcome('info', 'Not your call', $need === 'president' ? 'Only the president gives that order.' : 'Only the president and the vice-president give that order.');
    } elseif (!verify_csrf_code($token, in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $said = $do((int)$gang['gangID'], $userid);
        $gang = gang_get((int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$userid], 0));      // as it is now
    }
    if ($gang === null) {
        echo $said;
        yg_none(true);
    }
}

$room = YG_ROOMS[$key] ?? 'home';
$role = gang_role($gang, $userid);
if ($role === 'member' && $said === '' && isset(YG_ORDERS[$key]) && YG_ORDERS[$key][2] !== 'member' || $room === 'run' && $role === 'member') {
    $said = $said ?: play_outcome('info', 'That door is locked', 'The back room is for the president and the vice-president.');
    $room = $room === 'run' ? 'home' : $room;
}
$wars = gang_wars((int)$gang['gangID']);
$members = gang_members((int)$gang['gangID']);
$waiting = gang_may($role, 'staff') ? (int)$db->value('SELECT COUNT(*) FROM `applications` WHERE `appGANG` = ?', [(int)$gang['gangID']], 0) : 0;

echo "<div class='yg'>" . yg_head($gang, $role, $members) . yg_tabs($room, $role, $wars, $waiting) . $said;
match ($room) {
    'members' => yg_members($gang, $role, $members, $waiting, $key),
    'vault' => yg_vault($gang, $role, $members),
    'war' => yg_war($gang, $role, $wars),
    'jobs' => yg_jobs($gang, $role, count($members)),
    'log' => yg_log($gang, $key),
    'run' => yg_run($gang, $role, $members),
    default => yg_home($gang, $members, $wars),
};
echo '</div>';
$h->endpage();

/* ---- the frame ---- */

/** The page for a player with no gang: how to get into one. */
function yg_none(bool $just_left = false): never
{
    global $h;
    echo "<section class='stop yg-none'>" . ui_icon('users', 44) . '<h3>' . ($just_left ? 'On your own again' : 'You are not in a gang') . "</h3><p>A gang shares a vault, pulls bigger jobs and holds cities. Ask to join one, or start your own.</p>
<p class='yg-row'><a class='btn' href='gangcentral.php'>Find a gang</a><a class='btn ghost' href='creategang.php'>Start one</a></p></section>";
    $h->endpage();
    exit;
}

/** A form for one of the orders in YG_ORDERS. Several forms for the same order share one token. */
function yg_form(string $order, string $inner, array $hidden = [], string $class = ''): string
{
    static $tokens = [];
    [$address, $id] = YG_ORDERS[$order];
    $tokens[$id] ??= request_csrf_code($id);
    return play_form('yourgang.php?' . $address, $id, $inner, $hidden, $class, $tokens[$id]);
}

/** What to say about an order: the reason if it was refused, or what happened. */
function yg_said(array $r, string $title, string $html, string $tone = 'win', array $gains = []): string
{
    return $r['ok'] ? play_outcome($tone, $title, $html, $gains) : play_outcome('info', 'No deal', e($r['why']));
}

function yg_head(array $g, string $role, array $members): string
{
    $name = gang_plain($g['gangNAME']);
    $tag = gang_plain($g['gangPREF']);
    $here = count(array_filter($members, 'yg_is_here'));
    return "<header class='yg-head'>" . gang_crest((int)$g['gangID'], $name, $tag, 84) . '<div><h3>' . e($name) . ($tag !== '' ? " <span class='yg-tag'>" . e($tag) . '</span>' : '') . "</h3>
<p class='yg-you'>You are " . ['president' => 'the president', 'vice' => 'the vice-president', 'member' => 'a member'][$role] . ". {$here} of " . count($members) . " here now.</p>
<dl class='facts'><div><dt>In the vault</dt><dd>" . money_formatter((int)$g['gangMONEY']) . '</dd></div><div><dt>Crystals</dt><dd>' . number_format((int)$g['gangCRYSTALS']) . '</dd></div><div><dt>Respect</dt><dd>' . number_format((int)$g['gangRESPECT'])
        . '</dd></div><div><dt>Members</dt><dd>' . count($members) . '<small>/' . (int)$g['gangCAPACITY'] . '</small></dd></div></dl></div></header>';
}

function yg_tabs(string $room, string $role, array $wars, int $waiting): string
{
    $offers = count(array_filter($wars, fn (array $w): bool => $w['offered'] !== null));
    $tabs = ['home' => ['yourgang.php', 'Home', ''], 'members' => ['yourgang.php?action=members', 'Members', $waiting > 0 ? "{$waiting} asking" : ''], 'vault' => ['yourgang.php?action=donate', 'Vault', ''],
        'war' => ['yourgang.php?action=warview', 'War', $offers > 0 && $role === 'president' ? 'offer' : (string)(count($wars) ?: '')], 'jobs' => ['yourgang.php?action=crimes', 'Jobs', ''], 'log' => ['yourgang.php?action=log', 'Log', '']];
    if ($role !== 'member') {
        $tabs['run'] = ['yourgang.php?action=staff', 'Back room', ''];
    }
    $out = "<nav class='tabs' aria-label='Gang'>";
    foreach ($tabs as $key => [$href, $label, $note]) {
        $out .= "<a href='{$href}'" . ($key === $room ? " class='on' aria-current='page'" : '') . ">{$label}" . ($note !== '' ? " <span class='tag'>{$note}</span>" : '') . '</a>';
    }
    return $out . "<a href='yourgang.php?action=forums'>Forum</a></nav>";
}

/* ---- the rooms ---- */

function yg_home(array $g, array $members, array $wars): void
{
    $gid = (int)$g['gangID'];
    $words = gang_text($g['gangAMENT']);
    echo "<div class='yg-home'><div><section class='yg-note'><h4>On the wall</h4><p>" . ($words !== '' ? $words : "<span class='quiet'>Nobody has pinned anything up.</span>") . '</p></section>
<h4>Lately</h4>' . yg_events(gang_events($gid, 10)) . "<p><a href='yourgang.php?action=log'>The whole log</a></p></div><aside><h4>In charge</h4><ul class='yg-boss'>";
    $by_id = array_column($members, null, 'userid');
    foreach (['gangPRESIDENT' => 'President', 'gangVICEPRES' => 'Vice-president'] as $column => $word) {
        $who = $column === 'gangVICEPRES' && (int)$g[$column] === (int)$g['gangPRESIDENT'] ? null : ($by_id[(int)$g[$column]] ?? null);
        echo '<li>' . ($who !== null ? art_face_img((int)$who['userid'], 44) . '<span>' . gang_player_link((int)$who['userid'], $who['username']) . "<small>{$word}</small></span>" : "<span>Nobody<small>{$word}</small></span>") . '</li>';
    }
    echo '</ul><h4>War</h4>';
    foreach (array_slice($wars, 0, 4) as $w) {
        echo "<p class='yg-line'>" . gang_crest((int)$w['them']['gangID'], gang_plain($w['them']['gangNAME']), '', 28) . '<span>With ' . gang_link($w['them']) . '</span></p>';
    }
    echo $wars ? "<p><a href='yourgang.php?action=warview'>The war room</a></p>" : "<p class='quiet'>None. Enjoy it.</p>";
    echo '<h4>The next job</h4>' . ((int)$g['gangCRIME'] > 0 && $g['ocNAME'] !== null ? yg_planning($g) : "<p class='quiet'>Nothing planned.</p>");
    $held = [];
    foreach (turf_standings() as $id => $c) {
        if (($c['holder']['gang'] ?? 0) === $gid) {
            $held[] = e($c['name']);
        }
    }
    echo '<h4>Cities you hold</h4><p>' . ($held ? implode(', ', $held) : "<span class='quiet'>None this week.</span>") . " <a href='turf.php'>Territory</a></p></aside></div>";
}

function yg_is_here(array $m): bool
{
    return (int)$m['laston'] >= time() - 900;
}

function yg_seen(int $laston): string
{
    if ($laston >= time() - 900) {
        return "<span class='yg-seen on'>Here now</span>";
    }
    return "<span class='yg-seen'>" . ($laston > 0 ? 'Seen ' . notify_ago($laston) . ' ago' : 'Never seen') . '</span>';
}

function yg_members(array $g, string $role, array $members, int $waiting, string $key): void
{
    $staff = gang_may($role, 'staff');
    if ($staff && ($waiting > 0 || $key === 'apps')) {
        echo '<h4>Asking to join</h4>' . yg_applications($g, count($members));
    }
    echo "<ul class='yg-people'>";
    foreach ($members as $m) {
        $id = (int)$m['userid'];
        $their = gang_role($g, $id);
        $where = (int)$m['hospital'] > 0 ? 'in hospital' : ((int)$m['jail'] > 0 ? 'in jail' : 'in ' . e($m['cityname'] ?? 'the city'));
        $days = (int)$m['daysingang'];
        echo '<li>' . art_face_img($id, 48) . "<div class='yg-who'><b>" . gang_player_link($id, $m['username']) . '</b>' . ($their !== 'member' ? " <span class='tag gold'>" . ($their === 'president' ? 'President' : 'Vice-president') . '</span>' : '')
            . "<small>Level {$m['level']}, {$where}. " . ($days === 0 ? 'Joined today.' : ($days === 1 ? '1 day' : "{$days} days") . ' in the gang.') . '</small></div>' . yg_seen((int)$m['laston']);
        if ($staff && $their !== 'president' && $id !== (int)$GLOBALS['userid']) {
            echo "<details class='yg-kick'><summary>Kick</summary>" . yg_form('kick', '<button class="danger">Throw ' . e($m['username']) . ' out</button>', ['ID' => $id]) . '</details>';
        }
        echo '</li>';
    }
    echo '</ul>';
    echo $role === 'member'
        ? "<details class='yg-leave' id='yg-leave'" . ($key === 'leave' ? ' open' : '') . '><summary>Leave the gang</summary><p>You lose your place and your days in the gang. What you put in the vault stays there.</p>' . yg_form('leave', "<button class='danger' name='submit' value='Yes, leave!'>Leave for good</button>") . '</details>'
        : ($key === 'leave' ? "<p class='quiet'>You hold office, so you cannot walk out. Hand it over in the <a href='yourgang.php?action=staff'>back room</a> first.</p>" : '');
}

function yg_applications(array $g, int $count): string
{
    $out = '';
    foreach (gang_applications((int)$g['gangID']) as $a) {
        $id = (int)$a['userid'];
        $taken = (int)$a['gang'] !== 0;
        $buttons = ($taken ? '' : "<button name='what' value='accept'" . ($count >= (int)$g['gangCAPACITY'] ? ' disabled' : '') . '>Let them in</button>') . "<button class='ghost' name='what' value='decline'>Turn away</button>";
        $out .= '<li>' . art_face_img($id, 48) . "<div class='yg-who'><b>" . gang_player_link($id, $a['username']) . "</b><small>Level {$a['level']}, " . money_formatter((int)$a['money']) . ' in hand. ' . ($taken ? 'Has joined another gang since.' : '') . "</small>
<blockquote>" . (gang_text($a['appTEXT']) ?: "<span class='quiet'>Gave no reason.</span>") . '</blockquote></div>' . yg_form('apps', $buttons, ['app' => (int)$a['appID']], 'yg-row') . '</li>';
    }
    $full = $count >= (int)$g['gangCAPACITY'] ? "<p>The gang is full. <a href='yourgang.php?action=staff&amp;act2=upgrade'>Buy more room</a> before you let anybody in.</p>" : '';
    return $out !== '' ? $full . "<ul class='yg-people yg-asking'>{$out}</ul>" : "<p class='quiet'>Nobody is waiting for an answer.</p>";
}

function yg_vault(array $g, string $role, array $members): void
{
    global $db, $userid;
    $me = $db->row('SELECT `money`, `crystals` FROM `users` WHERE `userid` = ?', [$userid]);
    $sum = fn (string $id): string => "<label for='{$id}-m'>Money</label><input type='text' inputmode='numeric' id='{$id}-m' name='money' placeholder='0' autocomplete='off' />
<label for='{$id}-c'>Crystals</label><input type='text' inputmode='numeric' id='{$id}-c' name='crystals' placeholder='0' autocomplete='off' />";
    echo "<div class='yg-vault'><div class='yg-door'>" . yg_vault_door() . '<p><b>' . money_formatter((int)$g['gangMONEY']) . '</b><span>and ' . number_format((int)$g['gangCRYSTALS']) . " crystals behind the door</span></p></div>
<section><h4>Put something in</h4><p>You carry " . money_formatter((int)$me['money']) . ' and ' . number_format((int)$me['crystals']) . ' crystals. What goes in belongs to the gang.</p>' . yg_form('donate2', $sum('give') . '<button>Donate</button>', [], 'yg-fields') . '</section>';
    if ($role !== 'member') {
        $list = '';
        foreach ($members as $m) {
            $list .= "<option value='{$m['userid']}'>" . e($m['username']) . '</option>';
        }
        $n = count($members);
        echo '<section><h4>Pay a member</h4>' . yg_form('vault', "<label for='pay-who'>To</label><select id='pay-who' name='who'>{$list}</select>" . $sum('pay') . '<button class="ghost">Pay them</button>', [], 'yg-fields') . "</section>
<section><h4>Pay everybody</h4><p>The same to each of the {$n}, you included. If the vault cannot cover all of them, nobody is paid.</p>"
            . yg_form('masspayment', "<label for='all-m'>Each</label><input type='text' inputmode='numeric' id='all-m' name='amt' placeholder='0' autocomplete='off' /><button class='ghost'>Pay all {$n}</button>", [], 'yg-fields') . "</section>
<section><h4>More room</h4><p>The gang holds {$g['gangCAPACITY']}. Each extra place costs " . money_formatter(MCC_GANG_ROOM_PRICE) . ' from the vault.</p>'
            . yg_form('upgrade', "<label for='room-n'>Places</label><input type='number' id='room-n' name='membs' value='1' min='1' max='" . MCC_GANG_ROOM_AT_ONCE . "' /><button class='ghost'>Buy room</button>", [], 'yg-fields') . '</section>';
    }
    echo '</div>';
}

function yg_vault_door(): string
{
    $spokes = '';
    $bolts = '';
    for ($i = 0; $i < 12; $i++) {
        $a = $i * M_PI / 6;
        $bolts .= sprintf("<circle cx='%.1f' cy='%.1f' r='2.6'/>", 60 + 45 * cos($a), 60 + 45 * sin($a));
        $spokes .= $i % 4 === 0 ? sprintf("<path d='M60 60L%.1f %.1f'/>", 60 + 24 * cos($a + .5), 60 + 24 * sin($a + .5)) : '';
    }
    return "<svg viewBox='0 0 120 120' width='120' height='120' aria-hidden='true'><circle cx='60' cy='60' r='57' fill='#26262B' stroke='#3B3A3C' stroke-width='3'/><circle cx='60' cy='60' r='36' fill='#1B1B1F' stroke='#4A484A' stroke-width='2'/><g fill='#5C5956'>{$bolts}</g>
<g stroke='#E3B53A' stroke-width='5' stroke-linecap='round'>{$spokes}</g><circle cx='60' cy='60' r='9' fill='#E3B53A'/></svg>";
}

function yg_war(array $g, string $role, array $wars): void
{
    $mine = (int)$g['gangRESPECT'];
    echo $wars ? '<p class="lede">Every fight your people win against theirs takes respect from them and gives it to you. A gang with none left is finished.</p>' : '';
    foreach ($wars as $w) {
        $them = $w['them'];
        $name = gang_plain($them['gangNAME']);
        $theirs = (int)$them['gangRESPECT'];
        $share = (int)round(100 * max(0, $mine) / max(1, max(0, $mine) + max(0, $theirs)));
        echo "<section class='yg-battle'><div class='yg-sides'><span>" . gang_crest((int)$g['gangID'], gang_plain($g['gangNAME']), gang_plain($g['gangPREF']), 44) . '<b>' . number_format($mine) . '<small>your respect</small></b></span><h4>' . gang_link($them)
            . '<small>' . ($w['ours'] ? 'You declared it' : 'They declared it') . ', ' . date('j M Y', $w['since']) . '</small></h4><span><b>' . number_format($theirs) . '<small>their respect</small></b>' . gang_crest((int)$them['gangID'], $name, '', 44) . "</span></div>
<span class='bar' role='img' aria-label='You hold {$share}% of the respect in this war'><i style='--v:{$share}%'></i></span>";
        if ($w['offered'] !== null) {
            $words = gang_text($w['offered']['surMSG']);
            echo "<p class='yg-offer'><b>They want to surrender.</b>" . ($words !== '' ? " &ldquo;{$words}&rdquo;" : '') . '</p>';
            echo $role === 'president' ? yg_form('viewsurrenders', "<button name='what' value='accept'>Accept, and end the war</button><button class='ghost' name='what' value='refuse'>Fight on</button>", ['sur' => (int)$w['offered']['surID']], 'yg-row') : "<p class='quiet'>The president has to answer.</p>";
        }
        if ($w['sent'] !== null) {
            echo "<p class='quiet'>You have offered to surrender. It is up to them.</p>";
        } elseif ($role === 'president') {
            echo "<details class='yg-give'><summary>Offer to surrender</summary>" . yg_form('surrender', "<label for='msg-{$w['id']}'>A word with it</label><input type='text' id='msg-{$w['id']}' name='msg' maxlength='200' /><button class='danger'>Offer to surrender</button>", ['war' => $w['id']], 'yg-fields') . '</details>';
        }
        echo '</section>';
    }
    if (!$wars) {
        echo "<p class='yg-peace'>" . ui_icon('flag', 28) . '<span>You are at war with nobody.</span></p>';
    }
    if ($role === 'president') {
        $list = '';
        foreach (gang_rivals((int)$g['gangID']) as $r) {
            $list .= "<option value='{$r['gangID']}'>" . e(gang_plain($r['gangNAME'])) . ' (' . number_format((int)$r['gangRESPECT']) . ' respect)</option>';
        }
        echo '<h4>Declare war</h4>' . ($list !== '' ? '<p>It lasts until one side surrenders and the other accepts, or one side has no respect left.</p>' . yg_form('declare', "<label for='war-on'>On</label><select id='war-on' name='gang'>{$list}</select><button class='danger'>Declare war</button>", [], 'yg-fields') : "<p class='quiet'>There is nobody left to declare it on.</p>");
    }
    echo "<p><a href='gangwars.php'>Every war in the city</a> &middot; <a href='yourgang.php?action=atklogs'>Your gang's fights</a></p>";
}

function yg_planning(array $g): string
{
    $left = (int)$g['gangCHOURS'];
    $done = max(0, min(100, (int)round(100 * (MCC_GANG_JOB_HOURS - $left) / MCC_GANG_JOB_HOURS)));
    return '<p><b>' . e(gang_plain($g['ocNAME'])) . '</b>, ' . ($left > 0 ? $left . ($left === 1 ? ' hour' : ' hours') . ' to go' : 'any minute now') . ".</p><span class='bar' role='img' aria-label='{$done}% planned'><i style='--v:{$done}%'></i></span>";
}

function yg_jobs(array $g, string $role, int $count): void
{
    $busy = (int)$g['gangCRIME'] > 0;
    if ($busy && $g['ocNAME'] !== null) {
        echo "<section class='yg-plan'>" . yg_planning($g) . '<p>When the time is up it goes one way or the other, and the take lands in the vault.</p></section>';
    } elseif (!$busy) {
        echo "<p class='lede'>Pick a job, spend " . MCC_GANG_JOB_HOURS . ' hours planning it, and hope. It comes off about half the time, and the take goes in the vault.</p>';
    }
    $rows = '';
    $any = false;
    foreach (gang_jobs() as $j) {
        $can = $count >= (int)$j['ocUSERS'];
        $any = $any || $can;
        $line = '<b>' . e(gang_plain($j['ocNAME'])) . '</b><small>' . ($can ? "Takes {$j['ocUSERS']}" : "Takes {$j['ocUSERS']}, you have {$count}") . '</small><em>' . money_formatter((int)$j['ocMINMONEY']) . ' to ' . money_formatter((int)$j['ocMAXMONEY']) . '</em>';
        $rows .= $role !== 'member' && !$busy ? "<li><label><input type='radio' name='crime' value='{$j['ocID']}' required" . ($can ? '' : ' disabled') . " /><span>{$line}</span></label></li>" : "<li><span>{$line}</span></li>";
    }
    if ($rows === '') {
        echo "<p class='quiet'>Nobody in the city has a job that needs a gang right now.</p>";
    } elseif ($role !== 'member' && !$busy) {
        echo yg_form('crimes', "<ul class='yg-jobs'>{$rows}</ul>" . ($any ? '<button>Start planning</button>' : "<p class='quiet'>You need more people for any of these.</p>"));
    } else {
        echo "<h4>Jobs going</h4><ul class='yg-jobs'>{$rows}</ul>" . ($role === 'member' && !$busy ? "<p class='quiet'>The president or the vice-president picks one.</p>" : '');
    }
    $past = gang_past_jobs((int)$g['gangID']);
    if ($past) {
        echo "<h4>Done before</h4><ul class='yg-log'>";
        foreach ($past as $p) {
            $won = $p['oclRESULT'] === 'success';
            echo "<li><span><a href='oclog.php?ID={$p['oclID']}'>" . e(gang_plain($p['ocCRIMEN'])) . "</a> <span class='tag " . ($won ? 'good' : 'bad') . "'>" . ($won ? 'Made ' . money_formatter((int)$p['oclMONEY']) : 'Fell apart') . '</span></span><small>' . yg_when((int)$p['ocTIME']) . '</small></li>';
        }
        echo '</ul>';
    }
}

function yg_when(int $time): string
{
    $ago = $time < time() - 7 * 86400 ? date('j M Y', $time) : notify_ago($time);
    return "<time datetime='" . date('c', $time) . "' title='" . date('j F Y, H:i', $time) . "'>{$ago}</time>";
}

function yg_events(array $events): string
{
    if (!$events) {
        return "<p class='quiet'>Nothing has happened yet.</p>";
    }
    $out = "<ul class='yg-log'>";
    foreach ($events as $e) {
        $out .= "<li><span>{$e['gevTEXT']}</span><small>" . yg_when((int)$e['gevTIME']) . '</small></li>';
    }
    return $out . '</ul>';
}

function yg_log(array $g, string $key): void
{
    $gid = (int)$g['gangID'];
    $fights = $key === 'atklogs';
    echo "<p class='yg-switch'><a href='yourgang.php?action=log'" . ($fights ? '' : " aria-current='page'") . ">What happened</a><a href='yourgang.php?action=atklogs'" . ($fights ? " aria-current='page'" : '') . '>Who fought whom</a></p>';
    if ($fights) {
        $rows = '';
        foreach (gang_fights($gid) as $f) {
            $won = (int)$f['attacker_gang'] === $gid;
            $rows .= "<li><span><span class='tag " . ($won ? 'good' : 'bad') . "'>" . ($won ? 'Won' : 'Lost') . '</span> ' . gang_player_link((int)$f['attacker'], $f['attackern']) . ' beat ' . gang_player_link((int)$f['attacked'], $f['attackedn']) . '</span><small>' . yg_when((int)$f['time']) . '</small></li>';
        }
        echo $rows !== '' ? "<ul class='yg-log'>{$rows}</ul>" : "<p class='quiet'>Nobody in the gang has been in a fight.</p>";
        return;
    }
    $each = 40;
    $page = max(1, min(500, in_int('p', 1, $_GET)));
    $events = gang_events($gid, $each + 1, ($page - 1) * $each);
    echo yg_events(array_slice($events, 0, $each));
    echo "<p class='yg-row'>" . ($page > 1 ? "<a class='btn ghost' href='yourgang.php?action=log&amp;p=" . ($page - 1) . "'>Newer</a>" : '') . (count($events) > $each ? "<a class='btn ghost' href='yourgang.php?action=log&amp;p=" . ($page + 1) . "'>Older</a>" : '') . '</p>';
}

/** The back room: things done once in a while. */
function yg_run(array $g, string $role, array $members): void
{
    $people = function (int ...$not) use ($members): string {
        $out = '';
        foreach ($members as $m) {
            $out .= in_array((int)$m['userid'], $not, true) ? '' : "<option value='{$m['userid']}'>" . e($m['username']) . '</option>';
        }
        return $out;
    };
    $names = array_column($members, 'username', 'userid');
    $item = fn (string $title, string $about, string $form): string => "<section><div><h4>{$title}</h4><p>{$about}</p></div>{$form}</section>";
    $area = fn (string $order, string $name, string $label, string $words, int $max, string $button, string $class = 'ghost'): string => yg_form($order, "<label class='yg-hide' for='run-{$name}'>{$label}</label><textarea id='run-{$name}' name='{$name}' rows='4' maxlength='{$max}'>" . e($words) . "</textarea><button class='{$class}'>{$button}</button>");
    $line = fn (string $order, string $name, string $label, string $words, int $max, string $button): string => yg_form($order, "<label class='yg-hide' for='run-{$name}'>{$label}</label><input type='text' id='run-{$name}' name='{$name}' value='" . e($words) . "' maxlength='{$max}' /><button class='ghost'>{$button}</button>", [], 'yg-row');
    $pick = fn (string $order, string $name, string $list, string $button, string $class = 'ghost'): string => $list === '' ? "<p class='quiet'>There is nobody else in the gang.</p>"
        : yg_form($order, "<label class='yg-hide' for='run-{$name}'>Member</label><select id='run-{$name}' name='{$name}'>{$list}</select><button class='{$class}'>{$button}</button>", [], 'yg-row');
    echo "<div class='yg-run'>";
    if ($role === 'president') {
        echo $item('The wall', 'Everybody in the gang sees this first.', $area('ament', 'ament', 'Announcement', gang_plain($g['gangAMENT']), MCC_GANG_TEXT_MAX, 'Pin it up', ''))
            . $item('A letter to everybody', 'Goes to the mailbox of every other member.', $area('massmailer', 'text', 'Letter', '', MCC_GANG_LETTER_MAX - 1, 'Send it'));
    }
    // a president who is also vice-president has nobody in the job: that is how a new gang starts, and how a vice-president is dismissed
    [$boss, $second] = [(int)$g['gangPRESIDENT'], (int)$g['gangVICEPRES']];
    $vice = $second === $boss ? '' : ($names[$second] ?? '');
    $choices = $people($boss, $second) . ($vice !== '' ? "<option value='{$boss}'>Nobody</option>" : '');
    echo $item('Vice-president', ($vice !== '' ? e($vice) . ' has the job.' : 'Nobody has the job.') . ' They can pay from the vault, take people in, throw them out and start jobs.', $pick('vicepres', 'vp', $choices, 'Appoint'));
    if ($role === 'president') {
        echo $item('What people outside read', 'Shown on the gang&#039;s public page, where they ask to join.', $area('desc', 'desc', 'Description', gang_plain($g['gangDESC']), MCC_GANG_TEXT_MAX, 'Save'))
            . $item('Name', 'No two gangs can share one.', $line('name', 'name', 'Name', gang_plain($g['gangNAME']), MCC_GANG_NAME[1], 'Rename'))
            . $item('Tag', 'A few letters, for the crest.', $line('tag', 'tag', 'Tag', gang_plain($g['gangPREF']), MCC_GANG_TAG_MAX, 'Save'))
            . $item('Hand over the gang', 'The new president takes over at once. You cannot take it back.', $pick('pres', 'pres', $people($boss), 'Hand it over', 'danger'))
            . $item('Close the gang', count($members) > 1 ? 'Only when you are the last one in it.' : 'The name, the log and the wars all go. The vault has to be empty.',
                count($members) > 1 ? '' : "<details class='yg-give'><summary>Close it</summary>" . yg_form('disband', "<button class='danger'>Close the gang for good</button>") . '</details>');
    }
    echo '</div>';
}

/* ---- the orders: read the form, give the order, say what happened ---- */

function yg_do_donate(int $gang, int $me): string
{
    $m = gang_amount(in_str('money', 20, '', $_POST));
    $c = gang_amount(in_str('crystals', 20, '', $_POST));
    $r = gang_donate($gang, $me, $m, $c);
    return yg_said($r, 'In the vault', 'You donated ' . gang_sum($m, $c) . ' to the gang.', 'win', ['money' => -$m, 'crystals' => -$c]);
}

function yg_do_leave(int $gang, int $me): string
{
    if (in_str('submit', 20, '', $_POST) !== 'Yes, leave!') {
        return play_outcome('info', 'You stay', 'Nothing has changed.');
    }
    return yg_said(gang_leave($gang, $me), 'You walk', 'You have left the gang.', 'info');
}

function yg_do_kick(int $gang, int $me): string
{
    $r = gang_kick($gang, $me, in_int('ID', 0, $_POST));
    return yg_said($r, 'Out', '<b>' . e($r['name'] ?? '') . '</b> was kicked out of the gang.', 'info');
}

function yg_do_apps(int $gang, int $me): string
{
    $what = in_choice('what', ['accept', 'decline'], '', $_POST);
    if ($what === '') {
        return play_outcome('info', 'Yes or no?', 'Let them in or turn them away.');
    }
    $r = gang_answer_application($gang, $me, in_int('app', 0, $_POST), $what === 'accept');
    $name = e($r['name'] ?? '');
    return $what === 'accept' ? yg_said($r, 'One more', "{$name} is in the gang.") : yg_said($r, 'Turned away', "{$name} has been told no.", 'info');
}

function yg_do_pay(int $gang, int $me): string
{
    $r = gang_pay($gang, $me, in_int('who', 0, $_POST), gang_amount(in_str('money', 20, '', $_POST)), gang_amount(in_str('crystals', 20, '', $_POST)));
    return yg_said($r, 'Paid', e($r['name'] ?? '') . ' was given ' . ($r['sum'] ?? '') . ' from the vault.');
}

function yg_do_pay_all(int $gang, int $me): string
{
    $each = gang_amount(in_str('amt', 20, '', $_POST));
    $r = gang_pay_all($gang, $me, $each);
    return yg_said($r, 'Pay day', (($r['count'] ?? 0) === 1 ? '1 person was' : ($r['count'] ?? 0) . ' people were') . ' paid ' . money_formatter($each) . ' each, ' . money_formatter($r['total'] ?? 0) . ' in all.');
}

function yg_do_room(int $gang, int $me): string
{
    $n = gang_amount(in_str('membs', 12, '', $_POST));
    $r = gang_buy_room($gang, $me, $n);
    return yg_said($r, 'More room', 'You paid ' . money_formatter($r['cost'] ?? 0) . ' from the vault. The gang now holds ' . ($r['room'] ?? 0) . '.');
}

function yg_do_vice(int $gang, int $me): string
{
    $r = gang_appoint($gang, $me, in_int('vp', 0, $_POST), 'vice');
    return yg_said($r, 'A new second', e($r['name'] ?? '') . ' is vice-president.');
}

function yg_do_president(int $gang, int $me): string
{
    $r = gang_appoint($gang, $me, in_int('pres', 0, $_POST), 'president');
    return yg_said($r, 'The gang changes hands', e($r['name'] ?? '') . ' is president now.', 'info');
}

function yg_do_job(int $gang, int $me): string
{
    $r = gang_start_job($gang, $me, in_int('crime', 0, $_POST));
    return yg_said($r, 'The planning starts', e($r['name'] ?? '') . ' goes down in ' . MCC_GANG_JOB_HOURS . ' hours.');
}

function yg_do_declare(int $gang, int $me): string
{
    $r = gang_declare($gang, $me, in_int('gang', 0, $_POST));
    return yg_said($r, 'It is war', 'You have declared war on ' . e($r['name'] ?? '') . '.', 'lose');
}

function yg_do_surrender(int $gang, int $me): string
{
    $r = gang_offer_surrender($gang, $me, in_int('war', 0, $_POST), in_str('msg', 200, '', $_POST));
    return yg_said($r, 'The white flag', 'You have offered to surrender to ' . e($r['name'] ?? '') . '. The war goes on until they accept.', 'info');
}

function yg_do_answer(int $gang, int $me): string
{
    $accept = in_choice('what', ['accept', 'refuse'], 'accept', $_POST) === 'accept';        // v2's form had no other answer
    $r = gang_answer_surrender($gang, $me, in_int('sur', 0, $_POST), $accept);
    $name = e($r['name'] ?? '');
    return $accept ? yg_said($r, 'The war is over', "You have accepted the surrender from {$name}.") : yg_said($r, 'No mercy', "You refused {$name}. The war goes on.", 'info');
}

function yg_do_letter(int $gang, int $me): string
{
    $r = gang_write_all($gang, $me, in_str('text', 5000, '', $_POST));
    return yg_said($r, 'Sent', 'Your letter went to ' . ($r['count'] ?? 0) . (($r['count'] ?? 0) === 1 ? ' mailbox.' : ' mailboxes.'), 'info');
}

function yg_do_desc(int $gang, int $me): string
{
    return yg_said(gang_write($gang, $me, 'desc', in_str('desc', 65000, '', $_POST)), 'Saved', 'That is what people outside read now.', 'info');
}

function yg_do_ament(int $gang, int $me): string
{
    return yg_said(gang_write($gang, $me, 'ament', in_str('ament', 65000, '', $_POST)), 'Pinned up', 'Everybody in the gang sees it on the way in.', 'info');
}

function yg_do_name(int $gang, int $me): string
{
    return yg_said(gang_rename($gang, $me, in_str('name', 255, '', $_POST)), 'Renamed', 'The gang has a new name.', 'info');
}

function yg_do_tag(int $gang, int $me): string
{
    return yg_said(gang_write($gang, $me, 'tag', in_str('tag', 64, '', $_POST)), 'Saved', 'The gang has a new tag.', 'info');
}

function yg_do_disband(int $gang, int $me): string
{
    $r = gang_disband($gang, $me);
    return yg_said($r, 'Closed', e($r['name'] ?? '') . ' is no more.', 'info');
}
