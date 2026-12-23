<?php
declare(strict_types=1);

/**
 * LMCodes: drawing the card rooms (engine/mods/Tables.php). tables_html() is given the public state and one player's own two cards,
 * never the secret; both cardroom.php and cardroom_live.php show the table with it.
 */
const MCC_TABLE_WHY = ['left' => ['You get up', 'Your chips are money again.'], 'broke' => ['You are out of chips', 'It happens to everybody at that table. Some of them admit it.'],
    'away' => ['Your chair was given up', 'You had been gone a while, so the house cashed your chips and put them in your pocket.'], 'hurt' => ['They carried you out', 'Somebody put you in hospital. The house saw to your chips.'],
    'taken' => ['They took you out by the back', 'You are in a cell. The house saw to your chips.'], 'apart' => ['The house asks you to get up', 'It will not deal you in beside somebody at that table today: too much money has gone between you, or you play from the same place.'],
    'enough' => ['The regulars have had enough of you', 'You have won what they are prepared to lose in a day. They will be back tomorrow. You can still play the Nightly, or at a table with two other players.']];
const MCC_TABLE_FAMOUS = ['royal' => 'A royal flush', 'straight' => 'A straight flush', 'beat' => 'A great hand, beaten', 'four' => 'Four of a kind', 'worst' => 'Won with the worst hand in cards', 'pot' => 'The biggest pot of the week'];

/** A card drawn to be read at the size of a thumbnail. null is its back: which card it is has not left the server. */
function tables_card(?int $card, string $class = '', int $n = 0): string
{
    $style = $n > 0 ? " style='--n:{$n}'" : '';
    if ($card === null) {
        return "<svg class='tc back {$class}'{$style} viewBox='0 0 50 70' role='img' aria-label='A card face down'><rect class='p' x='1' y='1' width='48' height='68' rx='5'/><path class='l' d='M25 12l13 23-13 23-13-23zM25 23l7 12-7 12-7-12z'/></svg>";
    }
    $r = $card % 13;
    $suit = array_keys(MCC_BACK_SUITS)[intdiv($card, 13)];
    return "<svg class='tc s-{$suit} {$class}'{$style} viewBox='0 0 50 70' role='img' aria-label='" . MCC_BACK_RANK_NAMES[$r] . " of {$suit}'><rect class='p' x='1' y='1' width='48' height='68' rx='5'/><text x='" . ($r === 9 ? 19 : 15) . "' y='29'>" . MCC_BACK_RANKS[$r]
        . "</text><path transform='translate(18 34) scale(1.2)' d='" . MCC_BACK_SUITS[$suit] . "'/></svg>";
}

function tables_face(array $p, int $size = 44): string
{
    return art_face_img($p['k'] === 'r' ? MCC_REG_FACE + $p['id'] : $p['id'], $size);
}

/** Dollars at a cash table, plain numbers in a tournament. */
function tables_sum(array $s, int $n): string
{
    return (isset($s['cup']) ? '' : '$') . number_format($n);
}

/**
 * The table as one player sees it. $seat is their chair (-1 for somebody watching), $mine their own cards or null, $since the
 * step their page last showed: what is newer than that is dealt, turned or said as they watch. $token is for the forms.
 */
function tables_html(array $t, int $seat, ?array $mine, int $since, string $token): string
{
    $s = $t['s'];
    $now = tables_ms();
    $cup = $s['cup'] ?? null;
    $over = $s['next'] === 'deal' && $s['end'] !== null;
    $me = $seat >= 0 ? $s['seats'][$seat] : null;
    $my_turn = $seat >= 0 && $s['turn'] === $seat;
    $new = fn (int $at): bool => $since > 0 && $at > $since;
    $people = count(array_filter($s['seats'], fn ($p): bool => $p !== null && $p['k'] === 'u' && !$p['gone']));
    $form = fn (string $do, string $inner, array $more = [], string $class = '', bool $page = false): string => "<form action='cardroom.php?table={$t['id']}' method='post' " . ($page ? 'data-play' : 'data-act') . " class='{$class}'><input type='hidden' name='verf' value='" . e($token) . "' />"
        . implode('', array_map(fn ($k, $v): string => "<input type='hidden' name='{$k}' value='" . e((string)$v) . "' />", array_keys($more), $more)) . ($do !== '' ? "<input type='hidden' name='do' value='{$do}' />" : '') . $inner . '</form>';
    // how long a browser may wait before asking again
    $due = $t['due'] > 0 ? max(250, $t['due'] - $now + 80) : 6000;
    $wait = min($due, $people > ($seat >= 0 ? 1 : 0) ? 1500 : 6000);

    $o = "<div class='tb r-" . e($t['room']) . "' id='tb' data-id='{$t['id']}' data-step='{$s['step']}' data-wait='{$wait}' data-tn='" . ($my_turn ? $s['tn'] : 0) . "'>";
    $o .= "<div class='tb-top'><h3>" . (isset($cup['title']) ? e($cup['title']) : tables_title($t['room'])) . '</h3><p>';
    if ($cup !== null) {
        $o .= $t['status'] === 'wait' ? 'The door is held for ' . city_clock((int)ceil(($t['due'] - $now) / 1000)) . ' more. Regulars take what chairs are left.'
            : "Blinds <b>{$s['sb']}</b> and <b>{$s['bb']}</b>" . ($t['status'] === 'closed' ? '' : ($cup['level'] < count(MCC_TABLE_LEVELS) - 1 ? ', up in ' . city_clock(max(0, (int)ceil(($s['began'] - $now) / 1000) + MCC_TABLE_EVERY * ($cup['level'] + 1))) : ''))
            . ($cup['kind'] === 'call' ? ($cup['solo'] ? '. For nothing: nobody else came' : (!$cup['pay'] ? '. Nobody came, so it was not dealt' : '. The last of you in takes <b>' . money_formatter($cup['pay'][0]) . '</b>' . (isset($cup['pay'][1]) ? ', the next ' . money_formatter($cup['pay'][1]) : '')))
            : ($cup['pay'] && $cup['kind'] !== 'heat' ? '. First is worth <b>' . money_formatter($cup['pay'][0]) . '</b>' : ($cup['kind'] === 'heat' ? '. First goes to Sunday' : '. First goes on to the next table')));
    } else {
        $o .= 'Blinds <b>' . money_formatter($s['sb']) . '</b> and <b>' . money_formatter($s['bb']) . '</b>. Bring up to ' . money_formatter(MCC_TABLE_ROOMS[$t['room']]['max']);
    }
    $o .= '</p></div>';

    // ---- the felt
    $spot = fn (int $n): int => ($n - max(0, $seat) + MCC_TABLE_SEATS) % MCC_TABLE_SEATS;
    $o .= "<div class='tb-felt' role='group' aria-label='The table'>";
    foreach ($s['seats'] as $n => $p) {
        $at = $spot($n);
        if ($p === null || $p['gone']) {
            $o .= $t['status'] === 'closed' ? '' : "<div class='tb-seat p{$at} empty'><i></i></div>";
        } else {
            $is = $s['turn'] === $n;
            $won = $over ? ($s['end']['won'][$n] ?? 0) : 0;
            $word = $p['away'] ? 'Away' : (['fold' => 'Folds', 'check' => 'Checks', 'call' => 'Calls', 'bet' => 'Bets', 'raise' => 'Raises', 'allin' => 'All in', 'blind' => '', 'muck' => 'Throws them away'][$p['did']] ?? '');
            $word = $won > 0 ? 'Wins ' . tables_sum($s, $won) : ($is && $n !== $seat ? 'Thinking' : $word);
            $cards = '';
            if ($p['in'] && !($p['fold'] && $n !== $seat)) {
                $two = $s['show'][$n] ?? ($n === $seat ? $mine : null);
                if ($p['did'] !== 'muck' || isset($s['show'][$n]) || $n === $seat) {
                    foreach ([0, 1] as $i) {
                        $cards .= tables_card($two[$i] ?? null, $new($s['dealt_at']) ? 'new' : (isset($s['show'][$n]) && $n !== $seat && $new($s['step'] - 1) && $s['next'] !== 'act' ? 'turned' : ''), $i * 6 + $at + 1);
                    }
                }
            }
            $o .= "<div class='tb-seat p{$at}" . ($n === $seat ? ' me' : '') . ($is ? ' on' : '') . ($p['fold'] || $p['away'] ? ' out' : '') . ($won > 0 ? ' won' : '') . (isset($s['show'][$n]) ? ' shown' : '') . "'>"
                . ($cards !== '' ? "<div class='tb-cards'>{$cards}</div>" : '')
                . "<div class='tb-who'>" . tables_face($p) . ($is && $s['clock'] > 0 ? "<svg class='tb-ring' viewBox='0 0 48 48' style='--all:{$s['clock']}ms;--gone:-" . max(0, $s['clock'] - max(0, $s['until'] - $now)) . "ms' aria-hidden='true'><rect x='2' y='2' width='44' height='44' rx='7' pathLength='100'/></svg>" : '')
                . '<p><b>' . e($p['name']) . "</b><span class='tb-chips'>" . ($p['chips'] === 0 && $p['in'] && !$p['fold'] && !$over ? 'All in' : tables_sum($s, $p['chips'])) . '</span>'
                . ($p['k'] === 'r' ? "<small class='cpu'>computer</small>" : ($p['crew'] !== '' && $me !== null && $n !== $seat && $p['crew'] === $me['crew'] ? "<small class='crew'>your gang</small>" : "<small>" . e($p['title'] ?? '') . '</small>')) . '</p></div>'
                . ($word !== '' ? "<span class='tb-did" . ($new($p['did_at']) || $won > 0 ? ' new' : '') . ($p['did'] === 'allin' || $won > 0 ? ' loud' : '') . "'>{$word}</span>" : '')
                . ($p['say'] !== '' && $p['say_at'] > $s['step'] - 4 ? "<q class='tb-say" . ($new($p['say_at']) ? ' new' : '') . "'>" . e($p['say']) . '</q>' : '') . '</div>';
            if ($p['bet'] > 0 && !$over) {
                $o .= "<span class='tb-bet p{$at}" . ($new($p['did_at']) ? ' new' : '') . "'><i></i>" . tables_sum($s, $p['bet']) . '</span>';
            }
        }
        if ($n === $s['btn'] && $s['street'] !== 'idle') {
            $o .= "<span class='tb-btn p{$at}' title='The dealer button' role='img' aria-label='" . ($p !== null ? e($p['name']) . ' has the button' : 'The button is on an empty chair') . "'>D</span>";
        }
    }
    $o .= "<div class='tb-mid'>";
    if ($s['street'] !== 'idle') {
        $o .= "<div class='tb-board' aria-label='The board'>";
        $turned = 0;
        for ($i = 0; $i < 5; $i++) {
            $o .= isset($s['board'][$i]) ? tables_card($s['board'][$i], $new($s['board_at'][$i]) ? 'new' : '', $new($s['board_at'][$i]) ? ++$turned : 0) : "<i class='tb-gap'></i>";
        }
        $pots = !$over && $s['next'] !== 'deal' && array_filter($s['seats'], fn ($p): bool => $p !== null && $p['in'] && !$p['fold'] && $p['chips'] === 0) ? tables_pots($s) : [];
        $o .= "</div><p class='tb-pot'>" . ($over ? tables_sum($s, array_sum(array_column($s['end']['pots'], 'sum'))) . '<small>' . ($s['rake'] > 0 ? 'the house kept ' . money_formatter($s['rake']) : 'the pot') . '</small>'
            : tables_sum($s, tables_pot($s)) . '<small>' . (count($pots) > 1 ? 'main ' . tables_sum($s, $pots[0]['sum']) . ', side ' . implode(' and ', array_map(fn (array $p): string => tables_sum($s, $p['sum']), array_slice($pots, 1))) : 'in the pot') . '</small>') . '</p>';
    } elseif ($t['status'] === 'closed' && $cup !== null) {
        $o .= "<ol class='tb-places'>";
        foreach (array_reverse($cup['out']) as [$name, $k, $id, $place, $prize]) {
            $o .= '<li' . ($me === null && $k === 'u' && $id === (int)($GLOBALS['userid'] ?? 0) ? " class='you'" : '') . '><b>' . e($name) . '</b>' . ($prize > 0 ? ' <span>' . money_formatter($prize) . '</span>' : ($place === 1 && $cup['kind'] !== 'call' ? ' <span>goes on</span>' : '')) . '</li>';
        }
        $o .= '</ol>';
    } else {
        $o .= "<p class='tb-idle'>" . ($t['status'] === 'wait' || $s['next'] === 'deal' ? 'Shuffling' : ($people ? 'Waiting for a third. The house deals to no fewer.' : 'Nobody is playing here.')) . '</p>';
    }
    $o .= '</div></div>';

    // ---- what the player can do
    $o .= "<div class='tb-bar'>";
    if ($my_turn) {
        $l = tables_legal($s, $seat);
        $pot = tables_pot($s) + $l['to_call'];
        $o .= "<p class='tb-ask'>" . ($l['to_call'] > 0 ? tables_sum($s, $l['to_call']) . ' to you' : 'Your move') . '<small>' . ($s['board'] && $mine ? 'You have ' . tables_hand_name(tables_rank([...$mine, ...$s['board']])) : '') . '</small></p>';
        $raise = '';
        if ($l['max'] > 0) {
            $to = fn (float $x): int => max($l['min'], min($l['max'], $s['to'] + (int)round($pot * $x)));
            $word = $s['to'] > 0 ? 'Raise to' : 'Bet';
            if ($l['min'] < $l['max']) {
                $raise = "<div class='tb-size'><div class='tb-sets' hidden>";
                foreach (['Least' => $l['min'], 'Half' => $to(.5), 'Pot' => $to(1), 'All in' => $l['max']] as $k => $v) {
                    $raise .= "<button type='button' class='ghost' data-to='{$v}'>{$k}</button>";
                }
                $raise .= "</div><label for='tb-to'>{$word}</label><input type='range' class='tb-slide' min='{$l['min']}' max='{$l['max']}' step='" . max(1, $s['sb']) . "' value='{$l['min']}' aria-label='{$word}' hidden /><input id='tb-to' type='number' name='to' min='{$l['min']}' max='{$l['max']}' value='{$l['min']}' inputmode='numeric' /></div>";
            } else {
                $raise = "<input type='hidden' name='to' value='{$l['max']}' />";
            }
        }
        $o .= $form('', $raise . "<div class='tb-moves'>" . ($l['to_call'] > 0 ? "<button class='big ghost' name='do' value='fold'>Fold</button><button class='big' name='do' value='call'>" . ($l['call'] === $me['chips'] ? 'All in' : 'Call') . ' <span>' . tables_sum($s, $l['call']) . '</span></button>' : "<button class='big' name='do' value='check'>Check</button>")
            . ($l['max'] > 0 ? "<button class='big ghost' name='do' value='raise' data-raise='" . ($s['to'] > 0 ? 'Raise to' : 'Bet') . "' data-in='" . (isset($s['cup']) ? '' : '$') . "'>" . ($l['min'] === $l['max'] ? 'All in <span>' . tables_sum($s, $l['max']) . '</span>' : ($s['to'] > 0 ? 'Raise' : 'Bet')) . '</button>' : '') . '</div>', ['tn' => $s['tn']], 'tb-act');
    } elseif ($me !== null) {
        $on = $s['turn'] >= 0 ? $s['seats'][$s['turn']]['name'] : '';
        $text = $me['away'] ? 'You are being dealt round.' : ($over ? (isset($s['end']['won'][$seat]) ? 'Yours. ' . tables_sum($s, $s['end']['won'][$seat]) . '.' : ($me['in'] ? ($me['fold'] ? 'You folded.' : 'Not this time.') : 'Next hand, you are in.'))
            : ($t['status'] === 'wait' ? 'You have a chair.' : (!$me['in'] ? 'You are dealt in on the next hand.' : ($on !== '' ? e($on) . ' to act.' : 'Watch the board.'))));
        $o .= "<p class='tb-ask'>{$text}<small>" . ($me['in'] && !$me['fold'] && $s['board'] && $mine ? 'You have ' . tables_hand_name(tables_rank([...$mine, ...$s['board']])) : '') . '</small></p>';
        if ($t['status'] === 'wait' && $cup['kind'] === 'call' && $cup['host'] === $me['id'] && $people > 1) {
            $o .= $form('deal', "<button class='big'>Deal now</button>", [], '', true);
        } elseif ($me['away']) {
            $o .= $form('back', "<button class='big'>Deal me in</button>");
        } elseif ($over && $s['end']['how'] === 'fold' && isset($s['end']['won'][$seat]) && !isset($s['show'][$seat])) {
            $o .= $form('show', "<button class='ghost'>Show them your cards</button>");
        } elseif ($me['in'] && !$me['fold'] && $me['chips'] > 0 && !$over && $t['status'] === 'open') {
            $o .= "<label class='tb-pre' hidden><input type='checkbox' id='tb-pre' value='{$s['hand']}' /><span>Check or fold when it comes to me</span></label>";
        }
    } elseif ($t['status'] !== 'closed') {
        $o .= "<p class='tb-ask'>You are watching.<small>You see what anybody standing here would.</small></p>";
    } else {
        $o .= "<p class='tb-ask'>That table is finished.<small></small></p><a class='btn ghost' href='cardroom.php?t=" . (($cup['kind'] ?? '') === 'call' ? "call'>Call another" : "cups'>Tournaments") . '</a>';
    }
    $o .= '</div>';

    // ---- the talk
    $o .= "<div class='tb-side'><ol class='tb-talk' aria-live='polite'>";
    foreach (array_slice($s['talk'] ?? [], -6) as [$name, $text, $at]) {
        $o .= '<li' . ($name === '' ? " class='fact'" : '') . '>' . ($name !== '' ? '<b>' . e($name) . '</b> ' : '') . e($text) . '</li>';
    }
    $o .= '</ol>';
    if ($me !== null) {
        $says = '';
        foreach (MCC_TABLE_SAYS as $k => $text) {
            $says .= "<button class='ghost' name='say' value='{$k}'>" . e($text) . '</button>';
        }
        $o .= "<details id='tb-says'><summary>Say something</summary>" . $form('say', $says, [], 'tb-says') . '</details>';
        $o .= "<details id='tb-chair'><summary>Your chair</summary><div class='tb-chair'>";
        if ($cup === null) {
            $room = MCC_TABLE_ROOMS[$t['room']]['max'] - $me['chips'];
            $room -= $room % MCC_BACK_STAKE_STEP;
            if ($room >= MCC_BACK_STAKE_MIN && (!$me['in'] || $me['fold'] || $over)) {
                $o .= $form('topup', "<label for='tb-more'>Bring more</label><input id='tb-more' type='number' name='amount' min='" . MCC_BACK_STAKE_MIN . "' max='{$room}' step='" . MCC_BACK_STAKE_STEP . "' value='{$room}' inputmode='numeric' /><button class='ghost'>Add</button>", [], 'tb-topup', true);
            }
            $o .= ($me['away'] ? '' : $form('away', "<button class='ghost'>Deal me round</button>"))
                . $form('leave', "<button class='danger'>Get up with " . money_formatter($me['chips']) . '</button>' . ($me['in'] && !$me['fold'] && !$over && $s['street'] !== 'idle' ? '<small>This folds your hand. What you have put in the pot stays there.</small>' : ''), [], '', true);
        } else {
            $o .= $t['status'] === 'wait' ? $form('leave', "<button class='danger'>Get up and take back your entry</button>", [], '', true) : ($me['away'] ? '' : $form('away', "<button class='ghost'>Deal me round</button>") . '<small>Your blinds still go in. There is no cashing out of a tournament.</small>');
        }
        $o .= '</div></details>';
    }
    return $o . '</div></div>';
}

/** The card saying how an evening ended, on the page of somebody who has just got up. */
function tables_parting(array $p): string
{
    if ($p['up_why'] === '' || (int)$p['up_at'] < time() - 900 || !isset(MCC_TABLE_WHY[$p['up_why']])) {
        return '';
    }
    [$title, $text] = MCC_TABLE_WHY[$p['up_why']];
    $net = (int)$p['up_net'];
    return play_outcome($net > 0 ? 'win' : ($net < 0 ? 'lose' : 'info'), $title, $text . ' You leave with ' . money_formatter($p['up_got']) . ($net === 0 ? ', which is what you brought.' : ', ' . ($net > 0 ? 'up' : 'down') . ' on what you brought.'), ['money' => $net]);
}

/** A room seen from the street with the wall taken off: the drawing behind its floor in the lobby. */
function tables_room_art(string $room): string
{
    $lamp = fn (int $x, int $h): string => "<path class='wire' d='M{$x} 0V{$h}'/><path class='shade' d='M" . ($x - 24) . ' ' . ($h + 18) . "l14-18h20l14 18z'/><path class='glow' d='M" . ($x - 22) . ' ' . ($h + 18) . "h44l70 " . (150 - $h - 18) . "H" . ($x - 92) . "z'/>";
    $table = fn (int $x): string => "<path class='near' d='M" . ($x - 74) . " 116h148v8H" . ($x - 74) . "zM" . ($x - 58) . ' 124h8v26h-8zM' . ($x + 50) . " 124h8v26h-8z'/><path class='gold' d='M" . ($x - 12) . ' 112h8v4h-8zM' . ($x + 2) . " 110h8v6h-8z'/>";
    $in = [
        'k' => "<path class='far' d='M40 60h90v90H40zM52 72h66v30H52zM150 40h70v14h-70zM156 30h10v10h-10zM174 26h12v14h-12zM194 32h8v8h-8zM700 20h70v70h-70z'/><path class='dim' d='M704 24h29v29h-29zM737 24h29v29h-29zM704 57h29v29h-29zM737 57h29v29h-29z'/><path class='ember' d='M58 78h54v18H58z'/><path class='line' d='M85 60V34q0-14 14-14h20'/>" . $lamp(470, 34) . $table(470),
        'b' => "<path class='far' d='M30 46h150a30 30 0 0130 30v74H30zM232 150V18h20v132zM700 0h22v150h-22zM740 0h14v150h-14z'/><circle class='ember' cx='92' cy='104' r='24'/><path class='line' d='M92 80v48M68 104h48M210 90h40M252 30h448M252 44h448M560 30v-30M600 44V0'/><circle class='dial' cx='160' cy='78' r='15'/><path class='line' d='M160 78l8-9'/>" . $lamp(470, 52) . $table(470),
        'm' => "<path class='drape' d='M0 0h170q-10 70-58 96T80 150H0zM800 0H650q10 70 52 96t34 54h64z'/><path class='line' d='M40 0q8 80-8 150M84 0q8 60-26 110M126 0q4 50-34 90M760 0q-8 80 8 150M716 0q-8 60 26 110'/><path class='far' d='M170 128h480v6H170zM184 134h6v16h-6zM240 134h6v16h-6zM296 134h6v16h-6zM580 134h6v16h-6zM634 134h6v16h-6z'/>" . $lamp(420, 30) . $table(420),
        'v' => "<path class='far' d='M250 0h550v150H250z'/><circle class='near' cx='120' cy='78' r='70'/><circle class='line' cx='120' cy='78' r='58'/><circle class='line' cx='120' cy='78' r='20'/><path class='line' d='M120 58V26M120 98v32M100 78H68M140 78h32M106 64L84 42M134 92l22 22M134 64l22-22M106 92l-22 22'/><path class='dim' d='"
            . implode('', array_map(fn (int $i): string => 'M' . (290 + ($i % 12) * 42) . ' ' . (14 + intdiv($i, 12) * 32) . 'h34v24h-34z', array_diff(range(0, 47), [3, 4, 5, 6, 15, 16, 17, 18, 27, 28, 29, 30, 39, 40, 41, 42]))) . "'/>" . $lamp(478, 26) . $table(478),
    ][$room];
    return "<svg class='room-art' viewBox='0 0 800 150' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>{$in}</svg>";
}

/** A hand on the wall. */
function tables_famous_html(array $f): string
{
    $d = tables_unpack($f['data']);
    $o = "<article class='wall-hand k-{$f['kind']}'><h4>" . MCC_TABLE_FAMOUS[$f['kind']] . "</h4><div class='wall-board'>" . implode('', array_map(fn (int $c): string => tables_card($c), $d['board'])) . '</div><ul>';
    usort($d['who'], fn (array $a, array $b): int => $b[5] <=> $a[5]);
    foreach (array_slice($d['who'], 0, 3) as [$name, $k, $id, $cards, $hand, $won]) {
        $o .= '<li' . ($won ? " class='won'" : '') . "><span class='two'>" . tables_card($cards[0]) . tables_card($cards[1]) . '</span><span><b>' . ($k === 'u' ? "<a href='viewuser.php?u={$id}'>" . e($name) . '</a>' : e($name)) . '</b><small>' . ucfirst(e($hand)) . ($k === 'r' ? ', computer' : '') . '</small></span></li>';
    }
    return $o . '</ul><p>' . ($d['cup'] ? number_format((int)$f['pot']) . ' in chips' : money_formatter($f['pot'])) . ', ' . tables_title($f['room']) . '<small>' . date('j F', (int)$f['at']) . '</small></p></article>';
}

/** The token for the forms at a table. The page and the live view share one, so a table that redraws itself does not spoil it. */
function tables_token(): string
{
    $has = $_SESSION['csrf_cardroom'] ?? null;
    return is_array($has) && $has['issued'] > time() - 600 ? $has['token'] : request_csrf_code('cardroom');
}

/** The moves made from the table itself, by the page or in the background. Null when done, or why not. */
function tables_post(int $userid, int $id): ?string
{
    if (isset($_POST['say'])) {
        return tables_talk($userid, $id, in_str('say', 12, '', $_POST));
    }
    $do = in_choice('do', ['fold', 'check', 'call', 'raise', 'away', 'back', 'show'], '', $_POST);
    return match ($do) {
        '' => 'That is not a move.',
        'away', 'back' => tables_away($userid, $id, $do === 'away'),
        'show' => tables_show_hand($userid, $id),
        default => tables_move($userid, $id, in_int('tn', 0, $_POST), $do, in_int('to', 0, $_POST)),
    };
}
