<?php
declare(strict_types=1);
/**
 * LMCodes: the museum. What the tunnels gave up, where the rest of it lies, who finished which set first, a board for
 * swapping spares, a desk for trading, and anybody else's cases to walk round.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$tab = in_choice('t', ['trade'], 'cases', $_GET);
$here = $tab === 'trade' ? 'museum.php?t=trade' : 'museum.php';
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['show', 'sell', 'gild', 'offer', 'accept', 'decline', 'withdraw', 'board', 'swap', 'down', 'lend'], '', $_POST);
    $key = in_str('relic', 12, '', $_POST);
    if (!verify_csrf_code('museum', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'show') {
        $r = museum_show($userid, $key);
        if (is_string($r)) {
            $said = play_outcome('info', 'Nothing to hand over', $r);
        } elseif ($r['set'] === '') {
            $said = play_outcome('win', 'On display', relic_name($key) . ' is behind glass now, with a small card that says who brought it in. It says you.');
        } else {
            $said = play_outcome('jackpot', MCC_RELIC_SETS[$r['set']][0] . ': complete', ($r['first'] ? 'Nobody has done that before. Your name goes on the wall, at the top.' : 'Five out of five. There is a plaque with your name on it.') . ' The curator has a fund for this, and does not say where it comes from.', ['money' => $r['money'], 'crystals' => $r['crystals']]);
        }
    } elseif ($do === 'sell') {
        $r = museum_sell($userid, $key);
        $said = is_string($r) ? play_outcome('info', 'No sale', $r) : play_outcome('win', 'Sold to the desk', relic_name($key) . ' goes in a drawer marked ALSO.', ['money' => $r]);
    } elseif ($do === 'gild') {
        $why = museum_gild($userid, in_str('set', 12, '', $_POST));
        $said = $why === null ? play_outcome('win', 'Gilded', 'It catches the light now. That is all it does.', ['crystals' => -MCC_MUSEUM_GILT]) : play_outcome('info', 'Left as it is', $why);
    } elseif ($do === 'lend') {
        $r = museum_lend($userid, in_str('set', 12, '', $_POST));
        $said = is_string($r) ? play_outcome('info', 'Not this time', $r) : play_outcome('win', 'Crated and gone', relic_name($r['relic']) . " leaves with &quot;{$r['show']}&quot; and will not be back. Your plaque has a line about it.", ['money' => $r['money']]);
    } elseif ($do === 'board') {
        $why = board_offer($userid, $key, in_str('want', 12, '', $_POST));
        $said = $why === null ? play_outcome('info', 'On the board', 'It stays up for ' . MCC_BOARD_DAYS . ' days. The first with ' . relic_name(in_str('want', 12, '', $_POST)) . ' to give can take it, and you will hear.') : play_outcome('info', 'Not on the board', $why);
    } elseif ($do === 'swap' || $do === 'down') {
        $why = museum_answer($userid, in_int('offer', 0, $_POST), $do === 'swap' ? 'accept' : 'withdraw');
        $said = $why !== null ? play_outcome('info', 'Nothing changed hands', $why)
            : ($do === 'swap' ? play_outcome('win', 'Swapped', 'Both halves crossed the counter at the same moment. Yours is waiting in <a href=\'museum.php\'>the cases</a>.') : play_outcome('info', 'Taken down', 'The spare was with you all along.'));
    } elseif ($do === 'offer') {
        $why = museum_offer($userid, in_str('to', 60, '', $_POST), $key, in_str('want', 12, '', $_POST), in_int('price', 0, $_POST));
        $said = $why === null ? play_outcome('info', 'Offer sent', 'They have ' . MCC_MUSEUM_OFFER_DAYS . ' days to answer. Nothing changes hands until they do.') : play_outcome('info', 'Not sent', $why);
    } else {
        $why = museum_answer($userid, in_int('offer', 0, $_POST), $do);
        $said = $why !== null ? play_outcome('info', 'Nothing changed hands', $why)
            : ($do === 'accept' ? play_outcome('win', 'Done', 'Both halves crossed the counter at the same moment, which is how the desk likes it.') : play_outcome('info', $do === 'decline' ? 'Declined' : 'Withdrawn', 'Everybody keeps what they had.'));
    }
    if (function_exists('player_refresh')) {
        player_refresh();
    }
}
board_locals();

/** One relic of a swap: picture, name, how rare. */
function museum_half(string $key): string
{
    return "<div class='half'>" . relic_svg($key, 56) . '<b>' . relic_name($key) . '</b>' . relic_grade(MCC_RELICS[$key][1]) . '</div>';
}

/** The lines a set's plaque has gained from lending: the last three shows, and how many there were before them. */
function museum_lent(array $loans): string
{
    $out = '';
    foreach (array_slice($loans, 0, 3) as $l) {
        $out .= '<li>' . date('j M Y', (int)$l['at']) . ': ' . relic_name($l['relic']) . ', to &quot;' . museum_show_of((int)$l['week'])[0] . '&quot;</li>';
    }
    $more = count($loans) - 3;
    return $out === '' ? '' : "<div class='lent'><b>Lent from this case</b><ul>{$out}" . ($more > 0 ? "<li>and {$more} " . ($more === 1 ? 'show' : 'shows') . ' before that</li>' : '') . '</ul></div>';
}

// somebody else's cases: what they have put behind glass, which was always for everybody to see. What they hold loose is their own business
$u = in_int('u', 0, $_GET);
if ($u > 0 && $u !== (int)$userid && $said === '') {
    $them = $db->row('SELECT `userid`, `username`, `user_level` FROM `users` WHERE `userid` = ?', [$u]);
    if ($them === null || (int)$them['user_level'] === 0) {
        page_stop('No such cases', 'Nobody by that name has given the museum anything.', 'medal', 'museum.php', 'Your own cases');
    }
    $theirs = array_filter(relics_of($u), fn (array $r): bool => $r['shown']);
    $mine = relics_of($userid);
    $wall = museum_wall($u);
    $loans = museum_loans($u);
    $name = e($them['username']);
    echo "<h3>The cases of " . plate_name($u, $them['username']) . '</h3>';
    echo "<p class='lede'>" . count($theirs) . ' of ' . count(MCC_RELICS) . ' things behind glass, each with a card that says who brought it in.</p>'
        . "<p class='walked'><a class='btn ghost' href='viewuser.php?u={$u}'>Their profile</a> <a class='btn ghost' href='museum.php'>Your own cases</a></p>";
    $bare = [];
    foreach (MCC_RELIC_SETS as $case_of => [$sname, $line]) {
        $keys = relics_by_set()[$case_of];
        $n = count(array_intersect($keys, array_keys($theirs)));
        if ($n === 0) {
            $bare[] = $sname;
            continue;
        }
        $case = '';
        foreach ($keys as $key) {
            $in = isset($theirs[$key]);
            $have = !$in && ($mine[$key]['qty'] ?? 0) > 0;
            $case .= "<li class='" . ($in ? 'in' : 'gap') . "'><div class='plinth'>" . relic_svg($key, 72, $in) . '</div><b>' . relic_name($key) . '</b>' . relic_grade(MCC_RELICS[$key][1])
                . ($in ? '<p>' . MCC_RELICS[$key][3] . '</p>' : '<small>' . ($have ? 'You hold one' : 'A gap') . '</small>') . '</li>';
        }
        $could = array_values(array_filter($keys, fn (string $k): bool => !isset($theirs[$k]) && ($mine[$k]['qty'] ?? 0) > 0));
        $w = $wall[$case_of];
        $plaque = $w['mine'] === null ? "<b>{$n} of 5</b>"
            : "<div class='brass" . ((int)$w['mine']['gilt'] === 1 ? ' gilt' : '') . "'><b>{$name}</b><span>" . ((int)$w['first']['userid'] === $u ? 'First to finish, ' : 'Finished ') . date('j M Y', (int)$w['mine']['at']) . '</span></div>';
        echo "<section class='case' id='case-{$case_of}'><header><div><h4>{$sname}</h4><p>{$line}</p></div><div class='prize'>{$plaque}</div></header><ul>{$case}</ul>" . museum_lent($loans[$case_of] ?? [])
            . ($could ? "<p class='record'>" . ui_icon('users', 16) . '<span>They have no ' . relic_name($could[0]) . " on show, and you hold one. <a href='museum.php?t=trade&amp;to=" . e(rawurlencode($them['username'])) . "&amp;give={$could[0]}#desk'>Offer them yours</a></span></p>" : '') . '</section>';
    }
    echo $bare ? "<p class='quiet'>Nothing yet in " . implode(', ', $bare) . '.</p>' : '';
    $h->endpage();
    exit;
}

$mine = relics_of($userid);
$offers = museum_offers($userid);
$token = request_csrf_code('museum');
$shown = count(array_filter($mine, fn ($r) => $r['shown']));
$waiting = count(array_filter($offers, fn ($o) => (int)$o['receiver'] === $userid));
$sold = perk_used_today($userid, 'museum_sale');
echo "<h3>The Museum</h3>{$said}<p class='lede'>Everything here came out of <a href='under.php'>the tunnels</a> in somebody&#039;s bag. The museum prefers not to ask whose.</p>
<nav class='tabs' aria-label='Museum'><a href='museum.php'" . ($tab === 'cases' ? " class='on' aria-current='page'" : '') . ">The cases</a><a href='museum.php?t=trade'" . ($tab === 'trade' ? " class='on' aria-current='page'" : '') . '>Swaps and trading' . ($waiting > 0 ? " <span class='tag gold'>{$waiting}</span>" : '') . '</a></nav>';

if ($tab === 'cases') {
    $wall = museum_wall($userid);
    $places = museum_places();
    $gaps = board_gaps($userid);
    $loans = museum_loans($userid);
    $week = museum_week();
    [$show, $showline] = museum_show_of($week);
    $lent = array_sum(array_map(fn (array $l): int => count(array_filter($l, fn (array $x): bool => (int)$x['week'] === $week)), $loans));
    $finished = array_filter($wall, fn ($w) => $w['mine'] !== null);
    // one piece to go comes first, and what is finished comes last
    $order = [];
    foreach (array_keys(MCC_RELIC_SETS) as $i => $case_of) {
        $in = count(array_filter(relics_by_set()[$case_of], fn (string $k): bool => $mine[$k]['shown'] ?? false));
        $order[$case_of] = ($in === 4 ? 0 : ($in === 5 ? 200 : 100)) + $i;
    }
    asort($order);
    echo "<dl class='facts'><div><dt>On display from you</dt><dd>{$shown} of " . count(MCC_RELICS) . '</dd></div><div><dt>Sets finished</dt><dd>' . count(array_filter($wall, fn ($w) => $w['mine'] !== null)) . ' of ' . count(MCC_RELIC_SETS)
        . '</dd></div><div><dt>Spares the desk will buy today</dt><dd>' . max(0, MCC_MUSEUM_SALES - $sold) . "</dd></div></dl>
<p class='quiet'>What you put on display is the museum&#039;s for good. Finish a set and it pays once. Spares can be sold to the desk, or <a href='museum.php?t=trade'>traded</a>.</p>";
    if ($finished) {
        echo "<section class='visiting'><svg viewBox='0 0 120 90' aria-hidden='true'><path d='M8 30h104v52H8z' fill='#6B5A3C'/><path d='M8 30h104v8H8zM8 74h104v8H8zM52 30h12v52H52z' fill='#83704C'/><path d='M14 38l36 34M106 38L68 72' stroke='#83704C' stroke-width='5'/><path d='M20 10h58l10 10-10 10H20z' fill='#DDAE42'/><path d='M28 17h40M28 23h28' stroke='#181204' stroke-width='3'/><path d='M46 8v24' stroke='none'/></svg><div><h4>Visiting this week: {$show}</h4><p>{$showline} It asks for one spare from every set you have finished, pays a quarter over the desk, and keeps it. "
            . ($lent < MCC_SHOW_WEEK ? 'It will take ' . (MCC_SHOW_WEEK - $lent) . ($lent > 0 ? ' more' : '') . ' from you.' : 'It has taken all it will from you. There is another on Monday.') . '</p></div></section>';
    }
    foreach (array_keys($order) as $case_of) {
        [$name, $line, $money, $crystals] = MCC_RELIC_SETS[$case_of];
        $place = $places[$case_of];
        $w = $wall[$case_of];
        $lack = [];
        $first = $w['first'];
        $case = '';
        $done = 0;
        foreach (relics_by_set()[$case_of] as $key) {
            $m = $mine[$key] ?? ['qty' => 0, 'shown' => false];
            [, $grade, $rname, $rline] = MCC_RELICS[$key];
            $done += $m['shown'] ? 1 : 0;
            $act = '';
            if ($m['qty'] > 0 && !$m['shown']) {
                $act .= play_form('museum.php', 'museum', "<button id='show-{$key}' aria-label='Put on display: {$rname}'>Display</button>", ['do' => 'show', 'relic' => $key], '', $token);
            }
            if ($m['qty'] >= ($m['shown'] ? 1 : 2) && $sold < MCC_MUSEUM_SALES) {
                $act .= play_form('museum.php', 'museum', "<button class='ghost' id='sell-{$key}' aria-label='Sell a spare: {$rname}'>Sell " . money_formatter(MCC_MUSEUM_PRICES[$grade]) . '</button>', ['do' => 'sell', 'relic' => $key], '', $token);
            }
            $depth = 0;
            if (!$m['shown'] && $m['qty'] === 0) {
                $depth = museum_depth($key, $place['at'], $place['of'])['level'];
                $lack[$key] = $depth;
            }
            $state = $m['shown'] ? 'On display' . ($m['qty'] > 0 ? ", {$m['qty']} spare" : '') : ($m['qty'] > 0 ? "You hold {$m['qty']}" : ($depth > 1 ? "Level {$depth} or deeper" : 'Any level'));
            $seen = $m['shown'] || $m['qty'] > 0;
            $case .= "<li class='" . ($m['shown'] ? 'in' : ($seen ? 'held' : 'gap')) . "'><div class='plinth'>" . relic_svg($key, 72, $seen) . "</div><b>{$rname}</b>" . relic_grade($grade) . "<small>{$state}</small>" . ($seen ? "<p>{$rline}</p>" : '') . $act . '</li>';
        }
        $record = $first === null ? 'Nobody has finished this one. The wall is bare.'
            : 'First finished by ' . ($first['username'] !== null ? "<a href='viewuser.php?u={$first['userid']}'>" . e($first['username']) . '</a>' : 'somebody who has left town') . ', ' . date('j M Y', (int)$first['at']) . '. ' . ($w['count'] === 1 ? 'Nobody else has yet.' : number_format($w['count']) . ' have finished it.');
        $plaque = '';
        if ($w['mine'] !== null) {
            $gilt = (int)$w['mine']['gilt'] === 1;
            $plaque = "<div class='brass" . ($gilt ? ' gilt' : '') . "'><b>" . e($ir['username']) . '</b><span>' . ((int)$first['userid'] === $userid ? 'First to finish, ' : 'Finished ') . date('j M Y', (int)$w['mine']['at']) . '</span></div>'
                . ($gilt ? '' : play_form('museum.php', 'museum', "<button class='ghost' id='gild-{$case_of}'>Gild it: " . MCC_MUSEUM_GILT . ' gold</button>', ['do' => 'gild', 'set' => $case_of], '', $token));
        }
        // what is missing: where to look for it, and whether somebody has it on the board
        $guide = '';
        if ($lack) {
            $there = $place['city'] === (int)$ir['location'];
            $where = $there ? '<b>' . e($place['name']) . "</b>, and you are in it. <a href='under.php'>Go down</a>"
                : '<b>' . e($place['name']) . '</b>' . ($place['level'] > (int)$ir['level'] ? ", once you are level {$place['level']}" : ". <a href='monorail.php'>Departures</a>");
            if (count($lack) === 1) {
                $k = (string)array_key_first($lack);
                $odd = museum_depth($k, $place['at'], $place['of']);
                $guide = "<p class='lead-to'>" . ui_icon('map', 18) . '<span>' . ($done === 4 ? '<strong>One piece to go: ' : '<strong>Still to find: ') . relic_name($k) . '.</strong> Look under ' . $where . ($there ? ', to' : '. Go to') . " level {$odd['level']} or deeper: about one relic in {$odd['one_in']} there is this one." . (MCC_RELICS[$k][1] === 3 && $place['of'] >= count(MCC_RELIC_SETS) ? ' The bottom always has it.' : '') . '</span></p>';
            } else {
                $guide = "<p class='lead-to'>" . ui_icon('map', 18) . "<span>Likeliest under {$where}</span></p>";
            }
            foreach (array_intersect_key($gaps, $lack) as $k => $g) {
                $guide .= "<p class='lead-to board-has'>" . relic_svg($k, 30) . '<span>' . relic_name($k) . ' is on the swap board' . ($g['can'] !== '' ? ', for your ' . relic_name($g['can']) : ', for ' . relic_name($g['want'])) . ($g['n'] > 1 ? ' and others' : '') . ". <a href='museum.php?t=trade&amp;find={$k}#board'>" . ($g['can'] !== '' ? 'Swap for it' : 'See it') . '</a></span></p>';
            }
        }
        if ($w['mine'] !== null) {
            $ask = museum_ask($case_of, $week);
            $gone = in_array($week, array_map('intval', array_column($loans[$case_of] ?? [], 'week')), true);
            $guide .= museum_lent($loans[$case_of] ?? []);
            if (!$gone && $lent < MCC_SHOW_WEEK) {
                $guide .= "<div class='asks'>" . relic_svg($ask, 40) . "<p>&quot;{$show}&quot; would like a spare <b>" . relic_name($ask) . '</b>.</p>' . (($mine[$ask]['qty'] ?? 0) > 0
                    ? play_form('museum.php', 'museum', "<button id='lend-{$case_of}'>Send it: " . money_formatter(museum_lend_price($ask)) . '</button>', ['do' => 'lend', 'set' => $case_of], '', $token) : '<small>You have none to spare.</small>') . '</div>';
            }
        }
        echo "<section class='case' id='case-{$case_of}'><header><div><h4>{$name}</h4><p>{$line}</p></div><div class='prize'>" . ($plaque !== '' ? $plaque : "<b>{$done} of 5</b><span>Pays " . money_formatter($money) . " and {$crystals} gold</span>") . "</div></header><ul>{$case}</ul>{$guide}<p class='record'>" . ui_icon('trophy', 16) . "<span>{$record}</span></p></section>";
    }
    $h->endpage();
    exit;
}

// the swap board: a spare for a relic, with nobody in particular
$find = in_str('find', 12, '', $_GET);
$find = isset(MCC_RELICS[$find]) ? $find : '';
$pins = '';
foreach (board_list($userid, $find) as $o) {
    $need = (int)$o['need'] === 1;
    $only = (int)$o['can'] === 1 && (int)$o['easy'] === 0;
    $pins .= "<li class='pin" . ($need ? ' need' : '') . "'><div class='halves'>" . museum_half($o['give']) . '<span>for</span>' . museum_half($o['want']) . "</div><p class='by'>" . ($need ? "<span class='tag gold'>You need this</span> " : '') . "<a href='viewuser.php?u={$o['sender']}'>" . e($o['username']) . '</a>, ' . notify_ago((int)$o['at']) . "</p><div class='answers'>"
        . ((int)$o['can'] === 1 ? play_form($here, 'museum', "<button id='swap-{$o['id']}'" . ($need ? '' : " class='ghost'") . '>Swap</button>', ['do' => 'swap', 'offer' => $o['id']], '', $token) . ($only ? '<small>Yours is your only one, and not in its case yet.</small>' : '') : '<small>You have none to give for it.</small>') . '</div></li>';
}
$up = '';
foreach (board_mine($userid) as $o) {
    $up .= '<li>' . relic_svg($o['give'], 34) . '<p><b>' . relic_name($o['give']) . '</b> for <b>' . relic_name($o['want']) . '</b><small>' . ((int)$o['gone'] === 1 ? 'The spare has gone, so nobody can see this' : 'Up ' . notify_ago((int)$o['at'])) . '</small></p>' . play_form($here, 'museum', "<button class='ghost' id='down-{$o['id']}'>Take down</button>", ['do' => 'down', 'offer' => $o['id']], '', $token) . '</li>';
}
$spares = '';
foreach (MCC_RELICS as $key => $r) {
    $q = ($mine[$key]['qty'] ?? 0) - (($mine[$key]['shown'] ?? false) ? 0 : 1);
    $spares .= $q > 0 ? "<option value='{$key}'>{$r[2]} (" . MCC_RELIC_GRADES[$r[1]] . ($q > 1 ? ", {$q} spare" : '') . ')</option>' : '';
}
$needs = $others = '';
foreach (relics_by_set() as $case_of => $keys) {
    $n = $o = '';
    foreach ($keys as $key) {
        $opt = "<option value='{$key}'" . ($key === $find ? ' selected' : '') . '>' . relic_name($key) . ' (' . MCC_RELIC_GRADES[MCC_RELICS[$key][1]] . ')</option>';
        ($mine[$key]['shown'] ?? false) || ($mine[$key]['qty'] ?? 0) > 0 ? $o .= $opt : $n .= $opt;
    }
    $needs .= $n;
    $others .= $o;
}
echo "<section class='cork' id='board'><header><h4>The swap board</h4><p>" . ($find !== '' ? 'Only ' . relic_name($find) . ". <a href='museum.php?t=trade#board'>Show the whole board</a>" : 'A spare for a relic, never for money. The first to say yes has it.') . '</p></header>'
    . ($pins !== '' ? "<ul class='pins'>{$pins}</ul>" : "<p class='empty'>" . ($find !== '' ? 'Nobody is offering ' . relic_name($find) . ' now. Ask for it below.' : 'Nothing pinned up. Somebody has to go first.') . '</p>') . '</section>';
echo "<h4>Put a spare up</h4>" . ($spares === '' ? "<p class='quiet'>You have no spares. A spare is a second one, or any one when yours is in its case.</p>"
    : play_form($here, 'museum', "<label>Your spare<select name='relic'>{$spares}</select></label><label>For<select name='want'>" . ($needs !== '' ? "<optgroup label='You need'>{$needs}</optgroup>" : '') . ($others !== '' ? "<optgroup label='You have'>{$others}</optgroup>" : '') . "</select></label><button id='pin'>Put it up</button>", ['do' => 'board'], 'bid two', $token))
    . ($up !== '' ? "<ul class='up'>{$up}</ul>" : '');

// the trading desk
$in = $out = '';
foreach ($offers as $o) {
    $to_me = (int)$o['receiver'] === $userid;
    $pay = $o['want'] !== '' ? "<div class='half'>" . relic_svg($o['want'], 56) . '<b>' . relic_name($o['want']) . '</b>' . relic_grade(MCC_RELICS[$o['want']][1]) . '</div>' : "<div class='half'><strong>" . money_formatter((int)$o['price']) . '</strong><b>Cash</b></div>';
    $give = "<div class='half'>" . relic_svg($o['give'], 56) . '<b>' . relic_name($o['give']) . '</b>' . relic_grade(MCC_RELICS[$o['give']][1]) . '</div>';
    $who = $to_me ? "<a href='viewuser.php?u={$o['sender']}'>" . e($o['from_name']) . '</a>' : "<a href='viewuser.php?u={$o['receiver']}'>" . e($o['to_name']) . '</a>';
    $can = $o['want'] === '' || ($mine[$o['want']]['qty'] ?? 0) > 0;
    $row = "<li class='swap'><p>" . ($to_me ? "{$who} offers" : "You offered {$who}") . ', ' . notify_ago((int)$o['at']) . "</p><div class='halves'>{$give}<span>for</span>{$pay}</div><div class='answers'>";
    if ($to_me) {
        $row .= ($can ? play_form($here, 'museum', "<button id='yes-{$o['id']}'>Accept</button>", ['do' => 'accept', 'offer' => $o['id']], '', $token) : "<small>You have no loose one to give.</small>")
            . play_form($here, 'museum', "<button class='ghost' id='no-{$o['id']}'>Decline</button>", ['do' => 'decline', 'offer' => $o['id']], '', $token);
        $in .= $row . '</div></li>';
    } else {
        $out .= $row . play_form($here, 'museum', "<button class='ghost' id='back-{$o['id']}'>Withdraw</button>", ['do' => 'withdraw', 'offer' => $o['id']], '', $token) . '</div></li>';
    }
}
echo "<h3 class='desk' id='desk'>The trading desk</h3><p>For dealing with somebody you know by name. One thing for one thing, or for cash. The desk moves both halves at once or neither, so nobody has to go first. Relics on display are not for trading.</p>
<h4>Offers to you</h4>" . ($in !== '' ? "<ul class='swaps'>{$in}</ul>" : "<p class='quiet'>Nobody wants anything of yours just now.</p>");
$have = '';
foreach (MCC_RELICS as $key => $r) {
    $q = $mine[$key]['qty'] ?? 0;
    if ($q > 0) {
        $have .= "<option value='{$key}'" . ($key === in_str('give', 12, '', $_GET) ? ' selected' : '') . ">{$r[2]} (" . MCC_RELIC_GRADES[$r[1]] . ($q > 1 ? ", {$q} held" : '') . ')</option>';
    }
}
echo '<h4>Make an offer</h4>';
if ($have === '') {
    echo "<p class='quiet'>You have nothing loose to trade. <a href='under.php'>There is more where that came from</a>.</p>";
} else {
    $want = "<option value=''>Nothing: I want cash</option>";
    foreach (relics_by_set() as $case_of => $keys) {
        $want .= "<optgroup label='" . MCC_RELIC_SETS[$case_of][0] . "'>";
        foreach ($keys as $key) {
            $want .= "<option value='{$key}'>" . relic_name($key) . (($mine[$key]['shown'] ?? false) || ($mine[$key]['qty'] ?? 0) > 0 ? '' : ' - you need this') . '</option>';
        }
        $want .= '</optgroup>';
    }
    $to = e(in_str('to', 60, '', $_GET));
    echo play_form($here, 'museum', "<label>Who to<input type='text' name='to' value='{$to}' maxlength='60' required autocomplete='off' /></label><label>You give<select name='relic'>{$have}</select></label><label>You want<select name='want'>{$want}</select></label>
<label>Or cash<input type='number' name='price' min='0' max='" . MCC_MUSEUM_MAX_PRICE . "' value='0' inputmode='numeric' /></label><button id='send'>Send the offer</button>", ['do' => 'offer'], 'bid', $token);
}
echo '<h4>Offers you have out</h4>' . ($out !== '' ? "<ul class='swaps'>{$out}</ul>" : "<p class='quiet'>None. You can have " . MCC_MUSEUM_OFFERS . ' out at a time.</p>');
$h->endpage();
